<?php

class RecurringInvoiceEngine {

    const RUN_TABLE = 'T_RECURRING_INVOICE_RUNS';
    private $database;
    private $runTableReady = false;
    private $emailOutboxReady;
    private $companyUuid;

    public function __construct($databaseConfig = null, $companyUuid = null) {
        $this->database = $databaseConfig;
        $this->companyUuid = $companyUuid;
    }

    public static function cronSecret($scope = '') {
        $secret = defined('RECURRING_CRON_SECRET') ? RECURRING_CRON_SECRET : getenv('RECURRING_CRON_SECRET');
        if (!is_string($secret) || $secret === '') {
            return '';
        }
        return $scope === '' ? $secret : hash_hmac('sha256', $scope, $secret);
    }

    public static function authorizeCron($providedSecret, $scope = '') {
        $secret = self::cronSecret($scope);
        return $secret !== '' && is_string($providedSecret) && hash_equals($secret, $providedSecret);
    }

    public function processDueInvoices() {
        $pdo = DbManager::pdo($this->database);
        $table = tableName::INV_VOUCHER_MASTER;
        $today = date('Y-m-d');
        $query = $pdo->prepare("SELECT * FROM $table
            WHERE IS_RECURRING = 1 AND IS_ACTIVE = 1 AND RECURRING_STATUS = 'ACTIVE'
              AND (VCH_TYPE = 'SUBSCRIPTION' OR (VCH_NO LIKE 'TMPL/%' AND ORIGINAL_SALE_ID > 0))
              AND COALESCE(RECURRING_NEXT_RUN_DATE, RECURRING_START_DATE, ?) <= ?
            ORDER BY ID");
        $query->execute([$today, $today]);
        $logs = [];
        $processed = 0;
        $failed = 0;
        foreach ($query->fetchAll() as $template) {
            $result = $this->processSingleInvoice($template['ID'], $this->scheduledDate($template));
            $logs[] = ['TEMPLATE_ID' => $template['ID']] + $result;
            $processed += !empty($result['CREATED']) ? 1 : 0;
            $failed += !$result['SUCCESS'] && $result['MASSAGE'] !== 'NOT_DUE_YET' ? 1 : 0;
        }
        $this->dispatchWhatsApp();
        return [
            'SUCCESS' => $failed ? 0 : 1,
            'MASSAGE' => $failed ? 'RECURRING_RUN_FAILED' : ($logs ? 'TXN_SUCCESS' : 'NO_DUE_INVOICES'),
            'PROCESSED' => $processed,
            'FAILED' => $failed,
            'LOGS' => $logs
        ];
    }

    public function processSingleInvoice($templateId, $scheduledDate = null, $userId = 1) {
        $pdo = null;
        $started = false;
        try {
            $pdo = DbManager::pdo($this->database);
            if ($pdo->inTransaction()) {
                throw new RuntimeException('Recurring invoices require a dedicated transaction.');
            }

            $table = tableName::INV_VOUCHER_MASTER;
            $query = $pdo->prepare("SELECT * FROM $table WHERE ID = ?");
            $query->execute([$templateId]);
            $snapshot = $query->fetch();
            if (!$snapshot || !$this->isTemplate($snapshot)) {
                return ['SUCCESS' => 0, 'MASSAGE' => 'TEMPLATE_NOT_FOUND'];
            }
            $scheduledDate = $scheduledDate !== null ? $scheduledDate : $this->scheduledDate($snapshot);
            if (!self::validDate($scheduledDate)) {
                return ['SUCCESS' => 0, 'MASSAGE' => 'INVALID_SCHEDULED_DATE'];
            }
            $this->prepareRunTable($pdo);
            if (!empty($snapshot['RECURRING_AUTO_EMAIL']) && $this->emailOutboxReady === null) {
                $this->emailOutboxReady = class_exists('SystemEmail') && SystemEmail::ensureOutboxTable($this->database);
            }

            $whatsApp = null;
            $whatsAppEnabled = !empty($snapshot['RECURRING_AUTO_WHATSAPP'])
                    && OpenMarketing::isModuleEnabled($this->database);
            if ($whatsAppEnabled) {
                try {
                    $whatsApp = new RecurringInvoiceWhatsApp($this->database, $this->companyUuid);
                    $whatsApp->ensureOutbox();
                } catch (Exception $error) {
                    $whatsApp = null;
                    error_log('Recurring WhatsApp outbox unavailable: ' . $error->getMessage());
                }
            }

            $pdo->beginTransaction();
            $started = true;
            $query = $pdo->prepare("SELECT * FROM $table WHERE ID = ? FOR UPDATE");
            $query->execute([$templateId]);
            $template = $query->fetch();

            $runs = self::RUN_TABLE;
            $query = $pdo->prepare("SELECT VOUCHER_ID FROM $runs WHERE TEMPLATE_ID = ? AND SCHEDULED_DATE = ?");
            $query->execute([$templateId, $scheduledDate]);
            $existingId = (int) $query->fetchColumn();
            if ($existingId) {
                $pdo->commit();
                return ['SUCCESS' => $existingId, 'MASSAGE' => 'ALREADY_GENERATED', 'NEXT_RUN_DATE' => isset($template['RECURRING_NEXT_RUN_DATE']) ? $template['RECURRING_NEXT_RUN_DATE'] : null];
            }

            if (!$template || !$this->isTemplate($template) || !$template['IS_ACTIVE']
                || $template['RECURRING_STATUS'] !== 'ACTIVE') {
                $pdo->rollBack();
                return ['SUCCESS' => 0, 'MASSAGE' => 'TEMPLATE_INACTIVE'];
            }
            if ($scheduledDate !== $this->scheduledDate($template) || $scheduledDate > date('Y-m-d')
                || (!empty($template['RECURRING_START_DATE']) && $scheduledDate < $template['RECURRING_START_DATE'])) {
                $pdo->rollBack();
                return ['SUCCESS' => 0, 'MASSAGE' => 'NOT_DUE_YET'];
            }

            $save = new DbCompanySave($this->database, $pdo);
            if (!empty($template['RECURRING_END_DATE']) && $scheduledDate > $template['RECURRING_END_DATE']) {
                $query = $pdo->prepare("UPDATE $table SET RECURRING_STATUS = 'COMPLETED' WHERE ID = ?");
                $query->execute([$templateId]);
                $pdo->commit();
                return ['SUCCESS' => 0, 'MASSAGE' => 'NOT_DUE_YET'];
            }

            $query = $pdo->prepare("INSERT INTO $runs (TEMPLATE_ID, SCHEDULED_DATE) VALUES (?, ?)");
            $query->execute([$templateId, $scheduledDate]);
            $runId = (int) $pdo->lastInsertId();

            $year = (int) substr($scheduledDate, 0, 4) - (substr($scheduledDate, 5, 2) < '04' ? 1 : 0);
            $financialYear = sprintf('%d-%02d', $year, ($year + 1) % 100);
            $saleType = $pdo->query("SELECT * FROM " . tableName::INV_VOUCHER_TYPES . " WHERE ID = 2")->fetch();
            if (!$saleType || $saleType['VOUCHER_NAME'] !== 'SALE') {
                throw new RuntimeException('Sales voucher type is unavailable.');
            }

            $sequence = $pdo->prepare("SELECT SL_NO FROM $table WHERE FYEAR = ? AND VCH_TYPE = 'SALE'
                ORDER BY SL_NO DESC LIMIT 1 FOR UPDATE");
            $sequence->execute([$financialYear]);
            $serial = (int) $sequence->fetchColumn() + 1;
            $sequence->closeCursor();
            $number = $financialYear . '/' . $serial;
            $godownEnabled = self::godownEnabled($pdo);
            $godownId = $godownEnabled ? (int) $template['GODOWN_ID'] : 1;
            if ($godownEnabled && !self::validGodown($pdo, $godownId)) {
                $pdo->rollBack();
                return ['SUCCESS' => 0, 'MASSAGE' => 'GODOWN_REQUIRED'];
            }
            $billTimestamp = Dates::get_first_millis($scheduledDate);
            $newId = $this->copyVoucher($pdo, $template, [
                'VCH_TYPE' => 'SALE',
                'VCH_GROUP' => voucherGroup::SALE,
                'VCH_NO' => $number,
                'SL_NO' => $serial,
                'PREFIX' => $saleType['VOUCHER_PREFIX'],
                'GODOWN_ID' => $godownId,
                'CATEGORY' => $saleType['CATEGORY_NAME'],
                'FYEAR' => $financialYear,
                'LONGDATE' => $billTimestamp,
                'BILL_DATE' => $scheduledDate,
                'DUE_DATE' => 0,
                'PARENT_RECURRING_VCH_ID' => $templateId
            ], $userId, $godownEnabled);

            require_once __DIR__ . '/../req/sale_save.php';
            $sale = new sale_save();
            $sale->postRecurringInvoice($newId, $this->database, $pdo, $billTimestamp * 1000);
            $anchor = $template['RECURRING_START_DATE'] ?: $scheduledDate;
            $next = self::calculateNextRunDate($scheduledDate, $template['RECURRING_FREQUENCY'],
                $template['RECURRING_CUSTOM_DAYS'], $anchor);
            $status = !empty($template['RECURRING_END_DATE']) && $next > $template['RECURRING_END_DATE'] ? 'COMPLETED' : 'ACTIVE';
            $query = $pdo->prepare("UPDATE $table SET RECURRING_LAST_RUN_DATE = ?, RECURRING_NEXT_RUN_DATE = ?, RECURRING_STATUS = ? WHERE ID = ?");
            $query->execute([$scheduledDate, $next, $status, $templateId]);

            $email = $this->queueEmail($pdo, $save, $template, $this->emailOutboxReady, $newId, $number, $userId);
            $query = $pdo->prepare("UPDATE $runs SET VOUCHER_ID = ?, EMAIL_STATUS = ? WHERE ID = ?");
            $query->execute([$newId, $email, $runId]);
            $whatsAppStatus = empty($template['RECURRING_AUTO_WHATSAPP'])
                    ? 'SKIPPED'
                    : ($whatsAppEnabled ? 'OUTBOX_UNAVAILABLE' : OpenMarketing::MODULE_DISABLED);
            if ($whatsApp && !empty($template['RECURRING_AUTO_WHATSAPP'])) {
                $pdo->exec('SAVEPOINT recurring_whatsapp');
                try {
                    $whatsAppStatus = $whatsApp->enqueue($template, $newId);
                } catch (Exception $error) {
                    $pdo->exec('ROLLBACK TO SAVEPOINT recurring_whatsapp');
                    $whatsAppStatus = 'QUEUE_FAILED';
                    error_log('Recurring WhatsApp queue failed: ' . $error->getMessage());
                }
                $pdo->exec('RELEASE SAVEPOINT recurring_whatsapp');
            }
            $pdo->commit();
            if ($whatsAppStatus === 'QUEUED') {
                $whatsApp->sendPending($templateId, $newId);
            }
            return ['SUCCESS' => $newId, 'CREATED' => true, 'MASSAGE' => 'TXN_SUCCESS',
                'NEXT_RUN_DATE' => $next, 'EMAIL_STATUS' => $email, 'WHATSAPP_STATUS' => $whatsAppStatus];
        } catch (Exception $error) {
            if ($started && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Recurring invoice generation failed for template ' . (int) $templateId . ': ' . $error->getMessage());
            return ['SUCCESS' => 0, 'MASSAGE' => 'RECURRING_RUN_FAILED'];
        }
    }

    public function dispatchWhatsApp($templateId = null) {
        (new RecurringInvoiceWhatsApp($this->database, $this->companyUuid))->sendPending($templateId);
    }

    private function prepareRunTable(PDO $pdo) {
        if ($this->runTableReady) {
            return;
        }
        $runs = self::RUN_TABLE;
        $pdo->exec("CREATE TABLE IF NOT EXISTS $runs (
            ID BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            TEMPLATE_ID BIGINT NOT NULL,
            SCHEDULED_DATE DATE NOT NULL,
            VOUCHER_ID BIGINT DEFAULT NULL,
            EMAIL_STATUS VARCHAR(30) NOT NULL DEFAULT 'SKIPPED',
            CREATED_AT TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY recurring_occurrence (TEMPLATE_ID, SCHEDULED_DATE)
        ) ENGINE=InnoDB");
        $this->runTableReady = true;
    }

    public function createSaleTemplate($saleId, array $settings, $userId) {
        $pdo = DbManager::pdo($this->database);
        $table = tableName::INV_VOUCHER_MASTER;
        $pdo->beginTransaction();
        try {
            $query = $pdo->prepare("SELECT * FROM $table WHERE ID = ? AND VCH_TYPE = 'SALE' AND IS_ACTIVE = 1 FOR UPDATE");
            $query->execute([$saleId]);
            $sale = $query->fetch();
            if (!$sale) {
                throw new RuntimeException('Source sale is unavailable.');
            }

            $query = $pdo->prepare("SELECT ID, RECURRING_LAST_RUN_DATE FROM $table WHERE ORIGINAL_SALE_ID = ? AND IS_ACTIVE = 1 AND VCH_NO LIKE 'TMPL/%' ORDER BY ID LIMIT 1 FOR UPDATE");
            $query->execute([$saleId]);
            $template = $query->fetch();
            $templateId = (int) (isset($template['ID']) ? $template['ID'] : 0);
            if (!empty($template['RECURRING_LAST_RUN_DATE']) && !empty($settings['RECURRING_NEXT_RUN_DATE'])
                && $settings['RECURRING_NEXT_RUN_DATE'] <= $template['RECURRING_LAST_RUN_DATE']) {
                throw new RuntimeException('The next billing date has already run.');
            }
            $save = new DbCompanySave($this->database, $pdo);
            if ($templateId) {
                if (!$save->set_table($table)->set_columns($settings)->update(['ID' => $templateId])) {
                    throw new RuntimeException('Template update failed.');
                }
            } elseif (!empty($settings['IS_RECURRING'])) {
                $templateId = $this->copyVoucher($pdo, $sale, $settings + [
                    'VCH_TYPE' => 'SUBSCRIPTION',
                    'VCH_GROUP' => voucherGroup::SALE,
                    'VCH_NO' => 'TMPL/' . $saleId,
                    'SL_NO' => 0,
                    'ORIGINAL_SALE_ID' => $saleId
                ], $userId);
            }
            $pdo->commit();
            return $templateId;
        } catch (Exception $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }

    private function copyVoucher(PDO $pdo, array $source, array $overrides, $userId, $godownEnabled = false) {
        $sourceId = $source['ID'];
        unset($source['ID'], $source['UUID']);
        $resetFields = ['REF_TYPE', 'REF_ID', 'REF_NO', 'REF_BY', 'REF_DATE', 'REF_AMOUNT',
            'VCH_STATUS', 'STATUS_CHANGE_ON', 'IRN_NO', 'ACK_NO', 'ACK_DATE', 'QR_CODE_STRING',
            'E_INVOICE_STATUS', 'CANCEL_REASON', 'CANCELLED_BY', 'CANCELLED_ON'];
        foreach (array_keys($source) as $key) {
            if (preg_match('/^(ACID_|RECEIPT_|EWAY_BILL_|ONLINE_PAYMENT_)/', $key) || in_array($key, $resetFields, true)) {
                unset($source[$key]);
            }
        }
        if (array_key_exists('RECURRING_AUTO_WHATSAPP', $source)) {
            $source['RECURRING_AUTO_WHATSAPP'] = 0;
            $source['RECURRING_WHATSAPP_COMPANY_UUID'] = null;
        }
        $master = $overrides + [
            'IS_RECURRING' => 0,
            'RECURRING_FREQUENCY' => 'MONTHLY',
            'RECURRING_CUSTOM_DAYS' => 0,
            'RECURRING_START_DATE' => null,
            'RECURRING_END_DATE' => null,
            'RECURRING_LAST_RUN_DATE' => null,
            'RECURRING_NEXT_RUN_DATE' => null,
            'RECURRING_STATUS' => 'PAUSED',
            'RECURRING_AUTO_EMAIL' => 0,
            'PARENT_RECURRING_VCH_ID' => 0,
            'ORIGINAL_SALE_ID' => 0,
            'CRON_JOB_ID' => 0,
            'CRON_JOB_STATUS' => '0',
            'CREATE_ON' => time(),
            'UPDATE_ON' => 0,
            'CREATE_BY' => (int) $userId,
            'UPDATE_BY' => 0,
            'DISCOUNT_LEDGER' => 0,
            'EXTRA_CHARGE_LEDGER' => 0,
            'OUTSTANDING_BALANCE' => 0,
            'GIFT_CARD_ID' => 0,
            'GIFT_CARD_CODE' => '',
            'IS_EMAIL' => 0,
            'EMAIL_ON' => 0
        ] + $source;

        $itemTable = tableName::INV_VOUCHER_ITEM;
        $query = $pdo->prepare("SELECT * FROM $itemTable WHERE MASTER_ID = ? AND IS_ACTIVE = 1");
        $query->execute([$sourceId]);
        $items = $query->fetchAll();
        if (!$items) {
            throw new RuntimeException('Template has no active line items.');
        }
        $save = new DbCompanySave($this->database, $pdo);
        $newId = (int) $save->set_table(tableName::INV_VOUCHER_MASTER)->set_columns($master)->insert();
        if (!$newId) {
            throw new RuntimeException('Voucher insert did not return an ID.');
        }
        $isSale = $master['VCH_TYPE'] === 'SALE';
        if ($isSale) {
            require_once __DIR__ . '/SaleLineQuantities.php';
        }
        $stock = new StockManager($this->database, $userId);
        foreach ($items as $item) {
            if ($isSale) {
                $item['GODOWN_ID'] = $master['GODOWN_ID'];
                $pricing = $pdo->prepare("SELECT INV_ID, BATCH_NO FROM " . tableName::INVENTORY_STOCK_PRICE . " WHERE IS_ACTIVE = 1
                    AND (INV_ID = ? OR (ID = ? AND ? = 0)) ORDER BY (ID = ?) DESC, ID LIMIT 1");
                $itemId = (int) $item['ITEM_ID'];
                $sourcePriceId = (int) $item['PRICING_ID'];
                $pricing->execute([$itemId, $sourcePriceId, $itemId, $sourcePriceId]);
                $sourcePrice = $pricing->fetch();
                $pricing->closeCursor();
                $item['PRICING_ID'] = 0;
                if ($sourcePrice && (int) $sourcePrice['INV_ID'] > 0) {
                    $batch = $item['BATCH_NO'] !== '' && $item['BATCH_NO'] !== null ? $item['BATCH_NO'] : $sourcePrice['BATCH_NO'];
                    $price = $stock->resolveOrCreateStockPrice($sourcePrice['INV_ID'], $master['GODOWN_ID'], $batch, $pdo, $godownEnabled);
                    $item['PRICING_ID'] = $price['ID'];
                    $item['BATCH_NO'] = $price['BATCH_NO'];
                    $stock->deductStock($price['ID'], SaleLineQuantities::issued($item), $pdo);
                }
            }
            unset($item['ID'], $item['UUID']);
            $newItemId = $save->set_table($itemTable)->set_columns([
                'MASTER_ID' => $newId,
                'MODULE_ID' => $newId,
                'MODULE_TYPE' => $master['VCH_TYPE'],
                'VCH_TYPE' => $master['VCH_TYPE'],
                'VOUCHER_GROUP' => $isSale ? voucherGroup::SALE : 0,
                'VCH_NO' => $master['VCH_NO'],
                'CATEGORY' => $master['CATEGORY'],
                'FYEAR' => $master['FYEAR'],
                'LONGDATE' => $master['LONGDATE'],
                'IO_TYPE' => $isSale ? 'O' : '',
                'CREATE_ON' => $master['CREATE_ON'],
                'CREATE_BY' => $master['CREATE_BY'],
                'UPDATE_ON' => 0,
                'UPDATE_BY' => 0
            ] + $item)->insert();
            if (!$newItemId) {
                throw new RuntimeException('Voucher item insert did not return an ID.');
            }
        }
        return $newId;
    }

    private function queueEmail(PDO $pdo, DbCompanySave $save, array $template, $ready, $invoiceId, $number, $userId) {
        if (empty($template['RECURRING_AUTO_EMAIL'])) {
            return 'SKIPPED';
        }
        if (!$ready) {
            return 'OUTBOX_UNAVAILABLE';
        }
        $query = $pdo->prepare("SELECT EMAIL FROM " . tableName::LEDGER_MASTER . " WHERE ID = ?");
        $query->execute([$template['LEDGER_ID']]);
        $recipient = $query->fetchColumn();
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return 'NO_RECIPIENT';
        }

        $pdo->exec('SAVEPOINT recurring_email');
        try {
            $outboxId = $save->set_table(tableName::SYSTEM_EMAIL_OUTBOX)->set_columns([
                'APP_CODE' => 'SYSTEM_EMAIL',
                'TO_EMAILS' => $recipient,
                'CC_EMAILS' => '',
                'BCC_EMAILS' => '',
                'BODY_HTML' => '',
                'SUBJECT' => 'Invoice ' . $number,
                'BODY_TEXT' => 'Your recurring invoice ' . $number . ' has been issued.',
                'RELATED_TYPE' => 'RECURRING_INVOICE',
                'RELATED_ID' => $invoiceId,
                'SEND_STATUS' => 'QUEUED',
                'QUEUED_ON' => time(),
                'CREATE_ON' => time(),
                'CREATE_BY' => (int) $userId,
                'IS_ACTIVE' => 1
            ])->insert();
            return $outboxId ? 'QUEUED' : 'QUEUE_FAILED';
        } catch (PDOException $error) {
            $pdo->exec('ROLLBACK TO SAVEPOINT recurring_email');
            error_log('Recurring invoice email queue failed: ' . $error->getMessage());
            return 'QUEUE_FAILED';
        } finally {
            $pdo->exec('RELEASE SAVEPOINT recurring_email');
        }
    }

    private function isTemplate(array $voucher) {
        return !empty($voucher['IS_RECURRING']) && ($voucher['VCH_TYPE'] === 'SUBSCRIPTION'
            || (!empty($voucher['ORIGINAL_SALE_ID']) && strpos($voucher['VCH_NO'], 'TMPL/') === 0));
    }

    private function scheduledDate(array $template) {
        return ($template['RECURRING_NEXT_RUN_DATE'] ?: $template['RECURRING_START_DATE']) ?: date('Y-m-d');
    }

    private static function validDate($date) {
        return is_string($date) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    public static function godownEnabled(PDO $pdo) {
        $query = $pdo->prepare("SELECT SETTING_VALUE FROM " . tableName::COMPANY_SETTINGS . "
            WHERE CODE = ? AND IS_ACTIVE = 1 ORDER BY ID LIMIT 1");
        $query->execute([settings::GODOWN]);
        return (int) $query->fetchColumn() === 1;
    }

    public static function validGodown(PDO $pdo, $godownId) {
        $query = $pdo->prepare("SELECT ID FROM " . tableName::INVENTORY_GODOWN . " WHERE ID = ? AND IS_ACTIVE = 1");
        $query->execute([$godownId]);
        return (bool) $query->fetchColumn();
    }

    public static function validSchedule($start, $next, $end, $frequency, $customDays) {
        $frequency = strtoupper(trim((string) $frequency));
        return self::validDate($start) && self::validDate($next) && $next >= $start
            && ($end === null || (self::validDate($end) && $end >= $start))
            && in_array($frequency, ['DAILY', 'WEEKLY', 'BIWEEKLY', 'FORTNIGHTLY', 'MONTHLY', 'QUARTERLY', 'SEMIANNUALLY', 'HALF_YEARLY', 'ANNUALLY', 'YEARLY', 'CUSTOM'], true)
            && ($frequency !== 'CUSTOM' || $customDays > 0);
    }

    public static function calculateNextRunDate($currentDate, $frequency, $customDays = 0, $anchorDate = null) {
        $date = new DateTimeImmutable($currentDate);
        $days = ['DAILY' => 1, 'WEEKLY' => 7, 'BIWEEKLY' => 14, 'FORTNIGHTLY' => 14, 'CUSTOM' => max(1, (int) $customDays)];
        $months = ['MONTHLY' => 1, 'QUARTERLY' => 3, 'SEMIANNUALLY' => 6, 'HALF_YEARLY' => 6, 'ANNUALLY' => 12, 'YEARLY' => 12];
        $frequency = strtoupper(trim((string) $frequency));
        if (isset($days[$frequency])) {
            return $date->modify('+' . $days[$frequency] . ' days')->format('Y-m-d');
        }
        $anchor = new DateTimeImmutable($anchorDate ?: $currentDate);
        $target = $date->modify('first day of this month')->modify('+' . (isset($months[$frequency]) ? $months[$frequency] : 1) . ' months');
        return $target->setDate((int) $target->format('Y'), (int) $target->format('m'),
            min((int) $anchor->format('d'), (int) $target->format('t')))->format('Y-m-d');
    }
}
