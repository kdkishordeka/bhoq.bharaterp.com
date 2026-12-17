<?php

class RecurringInvoiceWhatsApp {

    const OUTBOX = 'T_RECURRING_INVOICE_WHATSAPP';
    private $database;
    private $pdo;
    private $companyUuid;

    public function __construct(array $database, $companyUuid = null) {
        $this->database = $database;
        $this->pdo = DbManager::pdo($database);
        $this->companyUuid = $companyUuid ?: null;
    }

    public static function ensureSettingsColumn(array $database) {
        $migrator = new TableMigrator($database);
        $migrator->syncColumns(tableName::INV_VOUCHER_MASTER, [
            'RECURRING_AUTO_WHATSAPP' => TableColumns::recurringVoucherColumns['RECURRING_AUTO_WHATSAPP'],
            'RECURRING_WHATSAPP_COMPANY_UUID' => TableColumns::recurringVoucherColumns['RECURRING_WHATSAPP_COMPANY_UUID']
        ]);
    }

    public function ensureOutbox() {
        $table = self::OUTBOX;
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS $table (
            VOUCHER_ID BIGINT NOT NULL PRIMARY KEY,
            TEMPLATE_ID BIGINT NOT NULL,
            COMPANY_UUID VARCHAR(64) NOT NULL,
            PHONE VARCHAR(30) NOT NULL,
            MESSAGE TEXT NOT NULL,
            STATUS VARCHAR(20) NOT NULL DEFAULT 'QUEUED',
            ATTEMPTS INT NOT NULL DEFAULT 0,
            NEXT_ATTEMPT BIGINT NOT NULL DEFAULT 0,
            KEY recurring_whatsapp_pending (STATUS, NEXT_ATTEMPT),
            KEY recurring_whatsapp_template (TEMPLATE_ID)
        ) ENGINE=InnoDB");
    }

    public function enqueue(array $template, $voucherId) {
        $owner = isset($template['RECURRING_WHATSAPP_COMPANY_UUID']) ? $template['RECURRING_WHATSAPP_COMPANY_UUID'] : '';
        if ($owner === '') {
            return 'NO_GATEWAY_COMPANY';
        }
        $query = $this->pdo->prepare("SELECT PHONE_NO FROM " . tableName::LEDGER_MASTER . " WHERE ID = ?");
        $query->execute([$template['LEDGER_ID']]);
        $phone = trim((string) $query->fetchColumn());
        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) < 8 || strlen($digits) > 15 || !preg_match('/^\+?[\d\s().-]+$/D', $phone)) {
            return 'NO_VALID_RECIPIENT';
        }

        $query = $this->pdo->prepare("SELECT VCH_NO, BILL_DATE, GRAND_TOTAL FROM " . tableName::INV_VOUCHER_MASTER . " WHERE ID = ?");
        $query->execute([$voucherId]);
        $invoice = $query->fetch();
        $message = 'Your recurring invoice ' . $invoice['VCH_NO'] . ', dated ' . $invoice['BILL_DATE']
                . ', has been issued. Invoice total: ' . number_format((float) $invoice['GRAND_TOTAL'], 2, '.', ',') . '.';
        $table = self::OUTBOX;
        $query = $this->pdo->prepare("INSERT INTO $table (VOUCHER_ID, TEMPLATE_ID, COMPANY_UUID, PHONE, MESSAGE) VALUES (?, ?, ?, ?, ?)");
        $query->execute([$voucherId, $template['ID'], $owner, $phone, $message]);
        return 'QUEUED';
    }

    public function sendPending($templateId = null, $voucherId = null) {
        try {
            if (!OpenMarketing::isModuleEnabled($this->database)) {
                return;
            }

            $table = self::OUTBOX;
            if ($voucherId === null && !(new TableMigrator($this->database))->tableExists($table)) {
                return;
            }
            $now = time();
            $params = [$now];
            $sql = "SELECT * FROM $table WHERE STATUS IN ('QUEUED', 'RETRY', 'PROCESSING') AND NEXT_ATTEMPT <= ?";
            if ($this->companyUuid !== null) {
                $sql .= ' AND COMPANY_UUID = ?';
                $params[] = $this->companyUuid;
            }
            if ($templateId !== null) {
                $sql .= ' AND TEMPLATE_ID = ?';
                $params[] = $templateId;
            }
            if ($voucherId !== null) {
                $sql .= ' AND VOUCHER_ID = ?';
                $params[] = $voucherId;
            }
            $query = $this->pdo->prepare($sql . ' ORDER BY NEXT_ATTEMPT, VOUCHER_ID LIMIT 10');
            $query->execute($params);
            foreach ($query->fetchAll() as $row) {
                $this->sendRow($row);
            }
        } catch (Exception $error) {
            error_log('Recurring WhatsApp outbox dispatch failed: ' . $error->getMessage());
        }
    }

    private function sendRow(array $row) {
        $table = self::OUTBOX;
        $id = $row['VOUCHER_ID'];
        $attempt = (int) $row['ATTEMPTS'] + 1;
        $claim = $this->pdo->prepare("UPDATE $table SET STATUS = 'PROCESSING', ATTEMPTS = ?, NEXT_ATTEMPT = ?
            WHERE VOUCHER_ID = ? AND STATUS = ? AND ATTEMPTS = ? AND NEXT_ATTEMPT <= ?");
        $claim->execute([$attempt, time() + 300, $id, $row['STATUS'], $row['ATTEMPTS'], time()]);
        if (!$claim->rowCount()) {
            return;
        }

        $template = $this->pdo->prepare("SELECT ID FROM " . tableName::INV_VOUCHER_MASTER . "
            WHERE ID = ? AND IS_ACTIVE = 1 AND RECURRING_AUTO_WHATSAPP = 1
              AND RECURRING_WHATSAPP_COMPANY_UUID = ?");
        $template->execute([$row['TEMPLATE_ID'], $row['COMPANY_UUID']]);
        if (!$template->fetchColumn()) {
            $cancel = $this->pdo->prepare("UPDATE $table SET STATUS = 'CANCELLED'
                WHERE VOUCHER_ID = ? AND STATUS = 'PROCESSING' AND ATTEMPTS = ?");
            $cancel->execute([$id, $attempt]);
            return;
        }

        $accepted = false;
        try {
            $key = 'recurring-invoice-' . hash('sha256', $this->database['DATABASE_NAME'] . ':' . $id);
            $gateway = new OpenMarketing($row["COMPANY_UUID"], null, $this->database);
            $response = $gateway->setMobileNo($row['PHONE'])->setMessage($row['MESSAGE'])
                    ->setInvoiceReference((string) $id)->setIdempotencyKey($key)->send();
            $accepted = OpenMarketing::isAccepted($response);
        } catch (Exception $error) {
            error_log('Recurring WhatsApp gateway request failed for invoice ' . (int) $id . ': ' . get_class($error));
        }
        $update = $this->pdo->prepare("UPDATE $table SET STATUS = ?, NEXT_ATTEMPT = ?
            WHERE VOUCHER_ID = ? AND STATUS = 'PROCESSING' AND ATTEMPTS = ?");
        $update->execute([$accepted ? 'ACCEPTED' : 'RETRY', $accepted ? 0 : time() + min(86400, 300 * $attempt), $id, $attempt]);
    }
}
