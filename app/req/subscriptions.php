<?php

class subscriptions extends Controller {

    private $database = NULL;
    private $userId = 1;
    private $companyId = 0;
    private $companyUuid = "";

    private function initAuth() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        if ($isAuth) {
            $this->database = $auth->getDatabase();
            $this->companyId = $auth->getId();
            $this->userId = $auth->getUid();
            $this->companyUuid = $auth->getCompanyUuid();
            return true;
        } else if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $this->companyId = Session::getCompanyId();
            $this->userId = Session::getAppUserId();
            $this->companyUuid = Session::getCompanyUUID();
            return true;
        }
        return false;
    }

    public function lists() {
        Session::apiHeader();
        $isAuth = $this->initAuth();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::INV_VOUCHER_MASTER)->where(["VCH_TYPE" => "SUBSCRIPTION", "IS_ACTIVE" => 1])->order("ID", "DESC")->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function save_as() {
        Session::apiHeader();
        $isAuth = $this->initAuth();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            if (empty($arr)) {
                $rawInput = file_get_contents('php://input');
                $arr = json_decode($rawInput, true);
            }

            $id = isset($arr['ID']) ? intval($arr['ID']) : 0;
            $ledgerId = isset($arr['ACID_PARTY']) ? intval($arr['ACID_PARTY']) : (isset($arr['LEDGER_ID']) ? intval($arr['LEDGER_ID']) : 0);
            $ledgerName = isset($arr['LEDGER_NAME']) ? trim($arr['LEDGER_NAME']) : '';
            $frequency = isset($arr['RECURRING_FREQUENCY']) ? trim($arr['RECURRING_FREQUENCY']) : 'MONTHLY';
            $customDays = isset($arr['RECURRING_CUSTOM_DAYS']) ? intval($arr['RECURRING_CUSTOM_DAYS']) : 0;
            $startDate = !empty($arr['RECURRING_START_DATE']) ? trim($arr['RECURRING_START_DATE']) : date('Y-m-d');
            $endDate = !empty($arr['RECURRING_END_DATE']) ? trim($arr['RECURRING_END_DATE']) : null;
            $nextRunDate = !empty($arr['RECURRING_NEXT_RUN_DATE']) ? trim($arr['RECURRING_NEXT_RUN_DATE']) : $startDate;
            $autoEmail = isset($arr['RECURRING_AUTO_EMAIL']) ? intval($arr['RECURRING_AUTO_EMAIL']) : 1;
            $remarks = isset($arr['REMARKS']) ? trim($arr['REMARKS']) : '';

            $taxSupplyType = isset($arr['TAX_SUPPLY_TYPE']) ? trim($arr['TAX_SUPPLY_TYPE']) : 'INTRA';
            $isInterstate = ($taxSupplyType === 'INTER' || $taxSupplyType === 'INTER_STATE') ? 'YES' : 'NO';
            $taxableAmt = isset($arr['TAXABLE_AMT']) ? floatval($arr['TAXABLE_AMT']) : 0.00;
            $taxAmt = isset($arr['TAX_AMT']) ? floatval($arr['TAX_AMT']) : 0.00;
            $cgstVal = isset($arr['CGST_AMT']) ? floatval($arr['CGST_AMT']) : 0.00;
            $sgstVal = isset($arr['SGST_AMT']) ? floatval($arr['SGST_AMT']) : 0.00;
            $igstVal = isset($arr['IGST_AMT']) ? floatval($arr['IGST_AMT']) : 0.00;
            $netAmt = isset($arr['NET_AMT']) ? floatval($arr['NET_AMT']) : 0.00;

            $items = (isset($arr['ITEMS']) && is_array($arr['ITEMS'])) ? $arr['ITEMS'] : array();
            $itemCount = count($items);
            $totalQnty = 0;
            foreach ($items as $itm) {
                $totalQnty += isset($itm['QNTY']) ? floatval($itm['QNTY']) : 1;
            }

            $fyear = date('Y') . '-' . substr(date('Y') + 1, -2);
            if (date('m') < 4) {
                $fyear = (date('Y') - 1) . '-' . substr(date('Y'), -2);
            }

            $masterColumns = array(
                'IS_RECURRING' => 1,
                'VCH_TYPE' => 'SUBSCRIPTION',
                'VCH_GROUP' => 'SALE',
                'PREFIX' => 'SUB',
                'FYEAR' => $fyear,
                'ACID_PARTY' => $ledgerId,
                'LEDGER_ID' => $ledgerId,
                'LEDGER_NAME' => $ledgerName,
                'BUYER_NAME' => $ledgerName,
                'TAX_NAME' => 'GST',
                'SUPPLY_TYPE' => ($isInterstate === 'YES' ? 'INTER_STATE' : 'INTRA_STATE'),
                'IS_INTERSTATE' => $isInterstate,
                'IS_INCLUSIVE_OF_TAX' => 'YES',
                'TAXABLE_VALUE' => $taxableAmt,
                'TAX_AMOUNT' => $taxAmt,
                'TOTAL_CGST_VALUE' => $cgstVal,
                'TOTAL_SGST_VALUE' => $sgstVal,
                'TOTAL_IGST_VALUE' => $igstVal,
                'TOTAL_CESS_VALUE' => 0.00,
                'GRAND_TOTAL' => $netAmt,
                'TOTAL_AMOUNT' => $netAmt,
                'PAYABLE_AMOUNT' => $netAmt,
                'NET_TOTAL_BEFORE_ROUND' => $netAmt,
                'SUM_BILLED_AMOUNT' => $netAmt,
                'SUM_BILLED_AMOUNT_INCL_TAX' => $netAmt,
                'SUM_BILLED_AMOUNT_EXCL_TAX' => $taxableAmt,
                'ITEM_COUNT' => $itemCount,
                'TOTAL_QNTY' => $totalQnty,
                'RECURRING_FREQUENCY' => $frequency,
                'RECURRING_CUSTOM_DAYS' => $customDays,
                'RECURRING_START_DATE' => $startDate,
                'RECURRING_END_DATE' => $endDate,
                'RECURRING_NEXT_RUN_DATE' => $nextRunDate,
                'RECURRING_STATUS' => 'ACTIVE',
                'RECURRING_AUTO_EMAIL' => $autoEmail,
                'NOTES' => $remarks,
                'UPDATE_BY' => $this->userId,
                'UPDATE_ON' => Dates::get_current_millis()
            );

            if (!RecurringInvoiceEngine::validSchedule($startDate, $nextRunDate, $endDate, $frequency, $customDays)) {
                echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'INVALID_RECURRING_SCHEDULE']);
                return;
            }

            $pdo = null;
            try {
                if (array_key_exists('RECURRING_AUTO_WHATSAPP', is_array($arr) ? $arr : [])) {
                    RecurringInvoiceWhatsApp::ensureSettingsColumn($this->database);
                    $requested = (int) ($arr['RECURRING_AUTO_WHATSAPP'] == 1);
                    $moduleEnabled = OpenMarketing::isModuleEnabled($this->database);
                    $masterColumns['RECURRING_AUTO_WHATSAPP'] = $requested && $moduleEnabled ? 1 : 0;
                    $masterColumns['RECURRING_WHATSAPP_COMPANY_UUID'] = $masterColumns['RECURRING_AUTO_WHATSAPP'] ? $this->companyUuid : null;
                }
                $pdo = DbManager::pdo($this->database);
                $pdo->beginTransaction();
                $godownEnabled = RecurringInvoiceEngine::godownEnabled($pdo);
                $godownId = $godownEnabled ? (int) (isset($arr['GODOWN_ID']) ? $arr['GODOWN_ID'] : 0) : 1;
                if ($godownEnabled && !RecurringInvoiceEngine::validGodown($pdo, $godownId)) {
                    $pdo->rollBack();
                    echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'GODOWN_REQUIRED']);
                    return;
                }
                $masterColumns['GODOWN_ID'] = $godownId;
                $saver = new DbCompanySave($this->database, $pdo);

                if ($id > 0) {
                    $table = tableName::INV_VOUCHER_MASTER;
                    $query = $pdo->prepare("SELECT VCH_NO, RECURRING_STATUS, RECURRING_LAST_RUN_DATE FROM $table WHERE ID = ? AND VCH_TYPE = 'SUBSCRIPTION' AND IS_ACTIVE = 1 FOR UPDATE");
                    $query->execute([$id]);
                    $existing = $query->fetch();
                    if (!$existing || (!empty($existing['RECURRING_LAST_RUN_DATE']) && $nextRunDate <= $existing['RECURRING_LAST_RUN_DATE'])) {
                        throw new RuntimeException('Template is unavailable or its next billing date has already run.');
                    }
                    $masterColumns['RECURRING_STATUS'] = $existing['RECURRING_STATUS'];
                    $existingVchNo = $existing['VCH_NO'];
                    if (empty($existingVchNo)) {
                        $existingVchNo = "SUB/" . $fyear . "/" . $id;
                    }
                    $masterColumns['VCH_NO'] = $existingVchNo;
                    if (!$saver->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($masterColumns)->update(["ID" => $id])) {
                        throw new RuntimeException('Template update failed.');
                    }
                    $masterId = $id;
                } else {
                    $masterColumns['CREATE_BY'] = $this->userId;
                    $masterColumns['CREATE_ON'] = Dates::get_current_millis();
                    $masterColumns['LONGDATE'] = time();
                    $masterId = intval($saver->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($masterColumns)->insert());

                    if ($masterId > 0) {
                        $vchNo = "SUB/" . $fyear . "/" . $masterId;
                        if (!$saver->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns([
                            'SL_NO' => $masterId,
                            'VCH_NO' => $vchNo
                        ])->update(["ID" => $masterId])) {
                            throw new RuntimeException('Template number update failed.');
                        }
                    }
                }

                if (!$masterId) {
                    throw new RuntimeException('Template insert failed.');
                }

                if ($items) {
                    // Delete existing items for this template master
                    $query = $pdo->prepare("DELETE FROM " . tableName::INV_VOUCHER_ITEM . " WHERE MASTER_ID = ?");
                    $query->execute([$masterId]);

                    foreach ($items as $item) {
                        $qnty = isset($item['QNTY']) ? floatval($item['QNTY']) : 1.00;
                        $rate = isset($item['RATE']) ? floatval($item['RATE']) : (isset($item['PRICE']) ? floatval($item['PRICE']) : 0.00);
                        $gstPct = isset($item['GST_PERCENTAGE']) ? floatval($item['GST_PERCENTAGE']) : (isset($item['TAX_PERCENTAGE']) ? floatval($item['TAX_PERCENTAGE']) : 0.00);

                        $itemTaxable = isset($item['TAXABLE_AMT']) ? floatval($item['TAXABLE_AMT']) : ($qnty * $rate);
                        $itemTaxAmt = isset($item['TAX_AMT']) ? floatval($item['TAX_AMT']) : ($itemTaxable * ($gstPct / 100));
                        $itemTotal = isset($item['TOTAL_AMOUNT']) ? floatval($item['TOTAL_AMOUNT']) : (isset($item['NET_AMT']) ? floatval($item['NET_AMT']) : ($itemTaxable + $itemTaxAmt));

                        $itemCgst = isset($item['CGST_AMT']) ? floatval($item['CGST_AMT']) : ($isInterstate === 'YES' ? 0.00 : ($itemTaxAmt / 2));
                        $itemSgst = isset($item['SGST_AMT']) ? floatval($item['SGST_AMT']) : ($isInterstate === 'YES' ? 0.00 : ($itemTaxAmt / 2));
                        $itemIgst = isset($item['IGST_AMT']) ? floatval($item['IGST_AMT']) : ($isInterstate === 'YES' ? $itemTaxAmt : 0.00);

                        $itemCode = isset($item['ITEM_CODE']) ? trim($item['ITEM_CODE']) : '';
                        $hsnCode = isset($item['HSN_CODE']) ? trim($item['HSN_CODE']) : '';
                        $unitStr = isset($item['UNIT']) ? trim($item['UNIT']) : 'PCS';
                        $itemNameStr = isset($item['ITEM_NAME']) ? trim($item['ITEM_NAME']) : '';
                        $itemIdVal = isset($item['ITEM_ID']) ? intval($item['ITEM_ID']) : (isset($item['INV_ID']) ? intval($item['INV_ID']) : 0);

                        $itemColumns = array(
                            'MASTER_ID' => $masterId,
                            'GODOWN_ID' => $godownId,
                            'VCH_TYPE' => 'SUBSCRIPTION',
                            'MODULE_TYPE' => 'SALE',
                            'ITEM_ID' => $itemIdVal,
                            'PRICING_ID' => $itemIdVal,
                            'LEDGER_ID' => $ledgerId,
                            'ITEM_CODE' => $itemCode,
                            'ITEM_NAME' => $itemNameStr,
                            'PARTICULARS' => $itemNameStr,
                            'HSN_CODE' => $hsnCode,
                            'UNIT' => $unitStr,
                            'QNTY_UNIT' => $unitStr,
                            'QNTY' => $qnty,
                            'QNTY_BILLED' => $qnty,
                            'PRICE' => $rate,
                            'BASE_PRICE_BEFORE_ALL_DISCOUNT' => $rate,
                            'PRICE_EXCL_TAX' => $rate,
                            'PRICE_INCL_TAX' => ($qnty > 0 ? ($itemTotal / $qnty) : $rate),
                            'TAX_NAME' => 'GST',
                            'GST_PERCENTAGE' => $gstPct,
                            'TAX_PERCENTAGE' => $gstPct,
                            'CGST_AMOUNT' => $itemCgst,
                            'SGST_AMOUNT' => $itemSgst,
                            'IGST_AMOUNT' => $itemIgst,
                            'TOTAL_GST_AMOUNT' => $itemTaxAmt,
                            'TAX_AMOUNT' => $itemTaxAmt,
                            'BILLED_AMOUNT' => $itemTotal,
                            'BILLED_AMOUNT_INCL_TAX' => $itemTotal,
                            'BILLED_AMOUNT_EXCL_TAX' => $itemTaxable,
                            'TOTAL_AMOUNT' => $itemTotal,
                            'TOTAL_AMOUNT_INCL_TAX' => $itemTotal,
                            'TOTAL_AMOUNT_EXCL_TAX' => $itemTaxable,
                            'ITEM_TOTAL' => $itemTotal,
                            'ITEM_TOTAL_INCL_TAX' => $itemTotal,
                            'ITEM_TOTAL_EXCL_TAX' => $itemTaxable,
                            'TOTAL_TAX_AMOUNT' => $itemTaxAmt,
                            'TOTAL_TAX' => $itemTaxAmt,
                            'TOTAL_CGST_VALUE' => $itemCgst,
                            'TOTAL_SGST_VALUE' => $itemSgst,
                            'TOTAL_IGST_VALUE' => $itemIgst,
                            'FYEAR' => $fyear,
                            'CREATE_BY' => $this->userId,
                            'CREATE_ON' => Dates::get_current_millis(),
                            'IS_ACTIVE' => 1
                        );
                        if (!$saver->set_table(tableName::T_INV_VOUCHER)->set_columns($itemColumns)->insert()) {
                            throw new RuntimeException('Template line item insert failed.');
                        }
                    }
                }
                $pdo->commit();
                $response["SUCCESS"] = $masterId;
                $response["MASSAGE"] = "TXN_SUCCESS";
            } catch (Exception $error) {
                if ($pdo && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Subscription save failed: ' . $error->getMessage());
                $response = ['SUCCESS' => 0, 'MASSAGE' => 'TEMPLATE_SAVE_FAILED'];
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function update_status() {
        Session::apiHeader();
        $isAuth = $this->initAuth();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            if (empty($arr)) {
                $rawInput = file_get_contents('php://input');
                $arr = json_decode($rawInput, true);
            }

            $id = isset($arr['ID']) ? intval($arr['ID']) : 0;
            $status = isset($arr['STATUS']) ? strtoupper(trim($arr['STATUS'])) : 'ACTIVE';

            if (!in_array($status, ['ACTIVE', 'PAUSED', 'COMPLETED', 'CANCELLED'], true)) {
                echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'INVALID_RECURRING_STATUS']);
                return;
            }
            if ($id > 0) {
                $saver = new DbCompanySave($this->database);
                $ok = $saver->set_table(tableName::T_INV_VOUCHER_MASTER)
                        ->set_columns([
                            'RECURRING_STATUS' => $status,
                            'UPDATE_BY' => $this->userId,
                            'UPDATE_ON' => Dates::get_current_millis()
                        ])
                        ->update(["ID" => $id, "VCH_TYPE" => "SUBSCRIPTION"]);

                if ($ok > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function update_godown() {
        Session::apiHeader();
        if (!$this->initAuth()) {
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'UNAUTHORIZED']);
            return;
        }
        $id = (int) filter_input(INPUT_POST, 'ID');
        $pdo = DbManager::pdo($this->database);
        $enabled = RecurringInvoiceEngine::godownEnabled($pdo);
        $godown = $enabled ? (int) filter_input(INPUT_POST, 'GODOWN_ID') : 1;
        if ($id <= 0 || ($enabled && !RecurringInvoiceEngine::validGodown($pdo, $godown))) {
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'GODOWN_REQUIRED']);
            return;
        }
        $table = tableName::INV_VOUCHER_MASTER;
        $query = $pdo->prepare("UPDATE $table SET GODOWN_ID = ? WHERE ID = ? AND VCH_TYPE = 'SUBSCRIPTION' AND IS_ACTIVE = 1");
        $query->execute([$godown, $id]);
        echo json_encode(['SUCCESS' => $query->rowCount() ? 1 : 0, 'MASSAGE' => $query->rowCount() ? 'TXN_SUCCESS' : 'SUBSCRIPTION_NOT_UPDATED']);
    }

    public function update_whatsapp() {
        Session::apiHeader();
        if (!$this->initAuth() || !$this->companyUuid) {
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'UNAUTHORIZED']);
            return;
        }

        $request = json_decode(file_get_contents('php://input'), true);
        $id = (int) (isset($request['ID']) ? $request['ID'] : 0);
        $enabled = (isset($request['ENABLED']) ? $request['ENABLED'] : null);
        if ($id <= 0 || !is_bool($enabled)) {
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'INVALID_NOTIFICATION_SETTINGS']);
            return;
        }
        if ($enabled && !OpenMarketing::isModuleEnabled($this->database)) {
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => OpenMarketing::MODULE_DISABLED]);
            return;
        }

        try {
            RecurringInvoiceWhatsApp::ensureSettingsColumn($this->database);
            $table = tableName::INV_VOUCHER_MASTER;
            $pdo = DbManager::pdo($this->database);
            $stmt = $pdo->prepare("UPDATE $table SET RECURRING_AUTO_WHATSAPP = ?, RECURRING_WHATSAPP_COMPANY_UUID = ?
                WHERE ID = ? AND VCH_TYPE = 'SUBSCRIPTION' AND IS_ACTIVE = 1
                  AND (RECURRING_WHATSAPP_COMPANY_UUID IS NULL OR RECURRING_WHATSAPP_COMPANY_UUID = ?)");
            $stmt->execute([(int) $enabled, $enabled ? $this->companyUuid : null, $id, $this->companyUuid]);
            $updated = $stmt->rowCount() > 0;
            echo json_encode(['SUCCESS' => (int) $updated, 'MASSAGE' => $updated ? 'TXN_SUCCESS' : 'SUBSCRIPTION_NOT_UPDATED']);
        } catch (Exception $error) {
            error_log('Recurring WhatsApp settings update failed: ' . $error->getMessage());
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'NOTIFICATION_SETTINGS_FAILED']);
        }
    }

    public function generate_now() {
        Session::apiHeader();
        $isAuth = $this->initAuth();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            try {
                $engine = new RecurringInvoiceEngine($this->database, $this->companyUuid);
                $response = $engine->processDueInvoices();
            } catch (Exception $error) {
                error_log('Recurring invoice batch failed: ' . $error->getMessage());
                $response['MASSAGE'] = 'RECURRING_RUN_FAILED';
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function generate_single() {
        Session::apiHeader();
        $isAuth = $this->initAuth();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            if (empty($arr)) {
                $rawInput = file_get_contents('php://input');
                $arr = json_decode($rawInput, true);
            }

            $id = isset($arr['ID']) ? intval($arr['ID']) : (isset($_REQUEST['id']) ? intval($_REQUEST['id']) : 0);
            if ($id > 0) {
                $engine = new RecurringInvoiceEngine($this->database, $this->companyUuid);
                $result = $engine->processSingleInvoice($id, isset($arr["SCHEDULED_DATE"]) ? $arr["SCHEDULED_DATE"] : null, $this->userId);

                if (isset($result['SUCCESS']) && intval($result['SUCCESS']) > 0) {
                    $response["SUCCESS"] = intval($result['SUCCESS']);
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["VOUCHER_ID"] = intval($result['SUCCESS']);
                    $response["NEXT_RUN_DATE"] = isset($result['NEXT_RUN_DATE']) ? $result['NEXT_RUN_DATE'] : '';
                } else if (isset($result['MASSAGE'])) {
                    $response["MASSAGE"] = $result['MASSAGE'];
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    private function getCronClient() {
        require_once __DIR__ . '/../core/CronJobOrgApi.php';
        $key = CronJobOrgApi::getCompanyKey($this->database, $this->companyUuid);
        return $key !== '' ? new CronJobOrgApi($key) : null;
    }

    public function setup_cron() {
        Session::apiHeader();
        $isAuth = $this->initAuth();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            if (empty($arr)) {
                $rawInput = file_get_contents('php://input');
                $arr = json_decode($rawInput, true);
            }

            $id = isset($arr['ID']) ? intval($arr['ID']) : 0;
            if ($id > 0) {
                // Get subscription details
                $db = new DbCompanyLoader($this->database);
                $sub = $db->select(["*"], tableName::INV_VOUCHER_MASTER)->where(["ID" => $id, "VCH_TYPE" => "SUBSCRIPTION"])->fetchRow();
                if ($sub) {

                    $url = site_link . "/api/sale_save/generate_recurring_invoice_cronjob/" . $this->companyUuid . "/" . $sub["UUID"];
                    $schedule = [
                        "timezone" => "Asia/Kolkata",
                        "expiresAt" => 0,
                        "hours" => [0],
                        "minutes" => [5],
                        "mdays" => [-1],
                        "months" => [-1],
                        "wdays" => [-1]
                    ];
                    $secret = RecurringInvoiceEngine::cronSecret('subscription:' . $this->companyUuid . ':' . $sub['UUID']);
                    if (!is_string($secret) || $secret === '') {
                        echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'CRON_SECRET_REQUIRED']);
                        return;
                    }

                    $existingCronId = isset($sub['CRON_JOB_ID']) ? intval($sub['CRON_JOB_ID']) : 0;

                    $payload = [
                        "job" => [
                            "url" => $url,
                            "enabled" => true,
                            "saveResponses" => true,
                            "title" => "Subscription #" . $id . " - " . (isset($sub['LEDGER_NAME']) ? $sub['LEDGER_NAME'] : 'Customer'),
                            "schedule" => $schedule,
                            "type" => 0,
                            "requestMethod" => 0,
                            "extendedData" => ["headers" => ["X-Recurring-Cron-Secret" => $secret]]
                        ]
                    ];

                    $client = $this->getCronClient();
                    if (!$client) {
                        echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'CRON_API_KEY_REQUIRED']);
                        return;
                    }
                    $result = $existingCronId > 0
                        ? $client->updateJob($existingCronId, $payload['job'])
                        : $client->createJob($payload['job']['title'], $url, $schedule, $payload['job']['extendedData']['headers']);

                    if ($result['SUCCESS']) {
                        $cronData = $result['DATA'];
                        $cronId = $existingCronId;
                        if (isset($cronData['jobId'])) {
                            $cronId = intval($cronData['jobId']);
                        }

                        if ($cronId > 0) {
                            $saver = new DbCompanySave($this->database);
                            $saver->set_table(tableName::T_INV_VOUCHER_MASTER)
                                    ->set_columns(['CRON_JOB_ID' => $cronId, 'CRON_JOB_STATUS' => '1'])
                                    ->update(["ID" => $id]);

                            $response["SUCCESS"] = 1;
                            $response["MASSAGE"] = $existingCronId > 0 ? "CRON_UPDATED" : "CRON_CREATED";
                            $response["CRON_ID"] = $cronId;
                            $response["SCHEDULE"] = $schedule;
                        } else {
                            $response["MASSAGE"] = "CRON_JOB_ID_NOT_FOUND";
                        }
                    } else {
                        $response["MASSAGE"] = "CRON_API_ERROR";
                        $response["HTTP_CODE"] = isset($result["HTTP_CODE"]) ? $result["HTTP_CODE"] : 0;
                    }
                } else {
                    $response["MASSAGE"] = "SUBSCRIPTION_NOT_FOUND";
                }
            } else {
                $response["MASSAGE"] = "INVALID_ID";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function cron_history() {
        Session::apiHeader();
        $isAuth = $this->initAuth();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            if (empty($arr)) {
                $rawInput = file_get_contents('php://input');
                $arr = json_decode($rawInput, true);
            }

            $jobId = isset($arr['JOB_ID']) ? intval($arr['JOB_ID']) : 0;
            if ($jobId > 0) {
                $db = new DbCompanyLoader($this->database);
                $subscription = $db->select(['ID'], tableName::INV_VOUCHER_MASTER)
                        ->where(['CRON_JOB_ID' => $jobId, 'VCH_TYPE' => 'SUBSCRIPTION'])->fetchRow();
                if (!$subscription) {
                    echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'INVALID_JOB_ID']);
                    return;
                }
                $client = $this->getCronClient();
                if (!$client) {
                    echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'CRON_API_KEY_REQUIRED']);
                    return;
                }
                $result = $client->getJobHistory($jobId);
                if ($result['SUCCESS']) {
                    $cronData = $result['DATA'];
                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = [];
                    foreach (isset($cronData['history']) ? $cronData['history'] : [] as $entry) {
                        $response["RS"][] = [
                            'date' => (int) $entry['date'],
                            'status' => (int) $entry['status'],
                            'duration' => (int) $entry['duration']
                        ];
                    }
                } else {
                    $response["MASSAGE"] = "CRON_API_ERROR";
                    $response["HTTP_CODE"] = isset($result["HTTP_CODE"]) ? $result["HTTP_CODE"] : 0;
                }
            } else {
                $response["MASSAGE"] = "INVALID_JOB_ID";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
