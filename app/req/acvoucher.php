<?php

class acvoucher extends Controller {

    private $database = null;
    private $userId = 1;

    public function index() {
        
    }

    public function datewise_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $vchType = $arr["VCH_TYPE"];
            $start = Dates::get_first_millis($arr["START_DATE"]);
            $end = Dates::get_last_millis($arr["END_DATE"]);

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::V_AC_VOUCHER)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND VCH_TYPE = ?", [$start, $end, $vchType])
                    ->order("ID", "DESC")
                    ->fetchAll();

            // Fetch Cost Center for each voucher
            $dbCtx = new DbCompanyLoader($this->database);
            foreach ($rows as &$row) {
                // Fetch from any line that has a Cost Center
                $res = $dbCtx->select(["COST_CENTER_ID"], tableName::T_INV_VOUCHER)
                        ->filter("MODULE_ID = ? AND COST_CENTER_ID > 0", [$row['ID']])
                        ->fetchRow();
                $row['COST_CENTER_ID'] = $res ? $res['COST_CENTER_ID'] : 0;
            }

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

    public function get_voucher_details() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["MASTER"] = null;
        $response["ITEMS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $voucherId = $arr["ID"];

            // Fetch Master Record
            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter(" ID = ? ", [$voucherId])
                    ->fetchRow();

            if ($master) {
                // Fetch all item records for this voucher
                $db1 = new DbCompanyLoader($this->database);
                $items = $db1->select([" * "], tableName::T_INV_VOUCHER)
                        ->filter(" MODULE_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = 1 ", [$voucherId, $master["VCH_TYPE"]])
                        ->order("ID", "ASC")
                        ->fetchAll();

                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["MASTER"] = $master;
                $response["ITEMS"] = $items;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function create() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $data = filter_input_array(INPUT_POST);
            $id = $data["ID"];
            unset($data["ID"]);

            // Sanitize decimal fields to avoid "Incorrect decimal value: ''" errors
            $decimalFields = ['TAX_AMOUNT', 'TOTAL_AMOUNT', 'GRAND_TOTAL', 'DISCOUNT_AMOUNT', 'ROUND_OFF', 'EXTRA_CHARGE'];
            foreach ($decimalFields as $field) {
                if (isset($data[$field]) && ($data[$field] === "" || $data[$field] === null)) {
                    $data[$field] = 0;
                }
            }

            // Replace $data["PARTICULARS"] assignment with this:
            $amount = isset($data["TOTAL_AMOUNT"]) ? number_format($data["TOTAL_AMOUNT"], 2) : '0.00';

            switch ($data["VCH_TYPE"]) {
                case "PAYMENT":
                    $data["PARTICULARS"] = "Paid amount ₹{$amount}";
                    break;
                case "RECEIPT":
                    $data["PARTICULARS"] = "Received amount ₹{$amount}";
                    break;
                case "JOURNAL":
                    $data["PARTICULARS"] = "Journal entry of ₹{$amount}";
                    break;
                case "CREDIT NOTE":
                    $data["PARTICULARS"] = "Credit Note issued for ₹{$amount}";
                    break;
                case "DEBIT NOTE":
                    $data["PARTICULARS"] = "Debit Note issued for ₹{$amount}";
                    break;
                case "CONTRA":
                    $data["PARTICULARS"] = "Contra entry of ₹{$amount}";
                    break;
                default:
                    $data["PARTICULARS"] = "Transaction of ₹{$amount}";
            }

            $data["LONGDATE"] = Dates::get_first_millis($data["LONGDATE"]);

            if ($id > 0) {
                $db = new DbCompanySave($this->database);
                $save = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($data)->update(["ID" => $id]);
                if ($save > 0) {
                    if (isset($data['ENTRIES'])) {
                        $this->save_multiline_items($id, $data['ENTRIES']);
                        $response["SUCCESS"] = $save;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                    } else {
                        $lg_update = $this->update_ledger_account($id, $data);
                        if ($lg_update) {
                            $response["SUCCESS"] = $save;
                            $response["MASSAGE"] = "TXN_SUCCESS";
                        }
                    }
                }
            } else {
                $db1 = new DbCompanyLoader($this->database);
                $old = $db1->select([" MAX(SL_NO) AS SL_NO "], tableName::T_INV_VOUCHER_MASTER)
                        ->where(["FYEAR" => $auth->getFy(), "VCH_TYPE" => $data["VCH_TYPE"]])
                        ->fetchRow();
                $data["SL_NO"] = $old["SL_NO"] + 1;
                $data["VCH_NO"] = $auth->getFy() . "/" . $data["SL_NO"];
                $data["FYEAR"] = $auth->getFy();

                $db2 = new DbCompanySave($this->database);
                $success = $db2->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($data)->insert();
                if ($success > 0) {
                    if (isset($data['ENTRIES'])) {
                        $this->save_multiline_items($success, $data['ENTRIES']);
                        $response["SUCCESS"] = $success;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                    } else {
                        $lg_update = $this->update_ledger_account($success, $data);
                        if ($lg_update) {
                            $response["SUCCESS"] = $success;
                            $response["MASSAGE"] = "TXN_SUCCESS";
                        }
                    }
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    private function update_ledger_account($id, $inputData = []) {
        $resp = false;

        // 1. Revert Previous Adjustments (if any)
        $dbOld = new DbCompanyLoader($this->database);
        $oldItems = $dbOld->select(["*"], tableName::T_INV_VOUCHER)
                ->filter("MODULE_ID = ? AND IS_ACTIVE = 1", [$id])
                ->fetchAll();

        $moneySource = null;
        // Determine money source from old items for reversal
        foreach ($oldItems as $it) {
            $ledgerInfo = $dbOld->select(["CHILD_GROUP_ID"], tableName::V_LEDGER_LIST)
                    ->filter("ID = ?", [$it['LEDGER_ID_AC']])
                    ->fetchRow();
            if ($ledgerInfo) {
                if ($ledgerInfo['CHILD_GROUP_ID'] == 16)
                    $moneySource = 'CASH';
                if ($ledgerInfo['CHILD_GROUP_ID'] == 13)
                    $moneySource = 'BANK';
            }
        }

        foreach ($oldItems as $item) {
            if ($item['REF_TYPE'] == 'Agst Ref' && !empty($item['REF_NO'])) {
                // Reverse the balance impact
                $this->adjust_bill_balance($item['LEDGER_ID_AC'], $item['REF_NO'], -1 * floatval($item['BALANCE']), $moneySource);
            }
        }

        // 2. Load Master and Type
        $db = new DbCompanyLoader($this->database);
        $vchMaster = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->filter(" ID = ? ", [$id])
                ->fetchRow();

        if (!empty($inputData)) {
            $vchMaster = array_merge($vchMaster, $inputData);
        }

        $db1 = new DbCompanyLoader($this->database);
        $vchType = $db1->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                ->filter(" CATEGORY_NAME = ? ", [$vchMaster["VCH_TYPE"]])
                ->fetchRow();

        // 3. Soft Delete all items
        $dbDel = new DbCompanySave($this->database);
        $dbDel->set_table(tableName::T_INV_VOUCHER)
                ->set_columns(["IS_ACTIVE" => 0])
                ->update([
                    "MODULE_ID" => $id,
                    "MODULE_TYPE" => $vchType["CATEGORY_NAME"]
        ]);

        $vchMaster["ACID_DR"] = 0;
        $vchMaster["ACID_CR"] = 0;

        // Determine new money source for current transaction
        $newMoneySource = null;
        $dbLedger = new DbCompanyLoader($this->database);

        // Check DR ledger
        $drLedgerInfo = $dbLedger->select(["CHILD_GROUP_ID"], tableName::V_LEDGER_LIST)
                ->filter("ID = ?", [$vchMaster["DR_LEDGER_ID"]])
                ->fetchRow();
        if ($drLedgerInfo) {
            if ($drLedgerInfo['CHILD_GROUP_ID'] == 16)
                $newMoneySource = 'CASH';
            if ($drLedgerInfo['CHILD_GROUP_ID'] == 13)
                $newMoneySource = 'BANK';
        }

        // Check CR ledger (if not already determined by DR)
        if ($newMoneySource === null) {
            $crLedgerInfo = $dbLedger->select(["CHILD_GROUP_ID"], tableName::V_LEDGER_LIST)
                    ->filter("ID = ?", [$vchMaster["CR_LEDGER_ID"]])
                    ->fetchRow();
            if ($crLedgerInfo) {
                if ($crLedgerInfo['CHILD_GROUP_ID'] == 16)
                    $newMoneySource = 'CASH';
                if ($crLedgerInfo['CHILD_GROUP_ID'] == 13)
                    $newMoneySource = 'BANK';
            }
        }

        $dr_data = array();
        //  $dr_data["SL_NO"] = $vchMaster["SL_NO"];
        $dr_data["LONGDATE"] = $vchMaster["LONGDATE"];
        $dr_data["LEDGER_ID_AC"] = $vchMaster["DR_LEDGER_ID"];
        $dr_data["MODULE_TYPE"] = $vchType["CATEGORY_NAME"];
        $dr_data["MODULE_ID"] = $id;
        $dr_data["VOUCHER_GROUP"] = $vchType["ID"];
        $dr_data["VCH_TYPE"] = $vchType["VOUCHER_NAME"];
        $dr_data["VCH_NO"] = $vchMaster["VCH_NO"];
        $dr_data["PARTICULARS"] = $vchMaster["PARTICULARS"];
        $dr_data["DESCRIPTION"] = $vchMaster["NOTES"];
        $dr_data["DEBIT"] = $vchMaster["TOTAL_AMOUNT"];
        $dr_data["CREDIT"] = 0.00;
        $dr_data["CRDR"] = "DR";
        $dr_data["BALANCE"] = $vchMaster["TOTAL_AMOUNT"];
        $dr_data["CREATE_ON"] = time();
        $dr_data["CREATE_BY"] = 0;
        $dr_data["IS_ACTIVE"] = 1;
        // Cost Center Assignment Logic
        if (isset($vchMaster["COST_CENTER_ID"]) && $vchMaster["COST_CENTER_ID"] > 0) {
            $ccType = strtoupper($vchType["CATEGORY_NAME"]);
            // Payment: Dr (Expense)
            if ($ccType !== 'RECEIPT') {
                $dr_data["COST_CENTER_ID"] = $vchMaster["COST_CENTER_ID"];
            }
        }
        if (isset($vchMaster["REF_TYPE"]) && !empty($vchMaster["REF_TYPE"])) {
            $dr_data["REF_TYPE"] = $vchMaster["REF_TYPE"];
            $dr_data["REF_NO"] = $vchMaster["REF_NO"];
            if ($vchMaster["REF_TYPE"] == "New Ref" || $vchMaster["REF_TYPE"] == "Advance") {
                $dr_data["REF_BALANCE_TOTAL"] = $vchMaster["TOTAL_AMOUNT"];
                $dr_data["REF_DUE_DATE"] = $vchMaster["LONGDATE"];
            } else if ($vchMaster["REF_TYPE"] == "Agst Ref") {
                // Apply Adjustment
                $this->adjust_bill_balance($dr_data["LEDGER_ID_AC"], $dr_data["REF_NO"], $dr_data["BALANCE"], $newMoneySource);
            }
        }

        $cr_data = array();
        //   $cr_data["SL_NO"] = $vchMaster["SL_NO"];
        $cr_data["LONGDATE"] = $vchMaster["LONGDATE"];
        $cr_data["LEDGER_ID_AC"] = $vchMaster["CR_LEDGER_ID"];
        $cr_data["MODULE_TYPE"] = $vchType["CATEGORY_NAME"];
        $cr_data["MODULE_ID"] = $id;
        $cr_data["VOUCHER_GROUP"] = $vchType["ID"];
        $cr_data["VCH_TYPE"] = $vchType["VOUCHER_NAME"];
        $cr_data["VCH_NO"] = $vchMaster["VCH_NO"];
        $cr_data["PARTICULARS"] = $vchMaster["PARTICULARS"];
        $cr_data["DESCRIPTION"] = $vchMaster["NOTES"];
        $cr_data["DEBIT"] = 0.00;
        $cr_data["CREDIT"] = $vchMaster["TOTAL_AMOUNT"];
        $cr_data["CRDR"] = "CR";
        $cr_data["BALANCE"] = -$vchMaster["TOTAL_AMOUNT"];
        $cr_data["CREATE_ON"] = time();
        $cr_data["CREATE_BY"] = 0;
        $cr_data["IS_ACTIVE"] = 1;
        // Cost Center for Receipt (Income/Cr)
        if (isset($vchMaster["COST_CENTER_ID"]) && $vchMaster["COST_CENTER_ID"] > 0) {
            $ccType = strtoupper($vchType["CATEGORY_NAME"]);
            if ($ccType === 'RECEIPT' || $ccType === 'JOURNAL') {
                $cr_data["COST_CENTER_ID"] = $vchMaster["COST_CENTER_ID"];
            }
        }
        if (isset($vchMaster["REF_TYPE"]) && !empty($vchMaster["REF_TYPE"])) {
            $cr_data["REF_TYPE"] = $vchMaster["REF_TYPE"];
            $cr_data["REF_NO"] = $vchMaster["REF_NO"];
            if ($vchMaster["REF_TYPE"] == "New Ref" || $vchMaster["REF_TYPE"] == "Advance") {
                $cr_data["REF_BALANCE_TOTAL"] = -1 * $vchMaster["TOTAL_AMOUNT"];
                $cr_data["REF_DUE_DATE"] = $vchMaster["LONGDATE"];
            } else if ($vchMaster["REF_TYPE"] == "Agst Ref") {
                // Apply Adjustment
                $this->adjust_bill_balance($cr_data["LEDGER_ID_AC"], $cr_data["REF_NO"], $cr_data["BALANCE"], $newMoneySource);
            }
        }

        $dr_resp = $this->dr_ledger_ac($vchMaster, $dr_data);
        $cr_resp = $this->cr_ledger_ac($vchMaster, $cr_data);

        if ($dr_resp && $cr_resp) {
            $resp = true;
        }
        return $resp;
    }

    private function adjust_bill_balance($ledgerId, $refNo, $amount, $moneySource = null) {
        $db = new DbCompanyLoader($this->database);
        $bill = $db->select(["ID", "REF_BALANCE_TOTAL", "MASTER_ID"], tableName::T_INV_VOUCHER)
                ->filter("LEDGER_ID_AC = ? AND REF_NO = ? AND (REF_TYPE = 'New Ref' OR REF_TYPE = 'Opening Balance' OR REF_TYPE = 'Advance') AND IS_ACTIVE = 1", [$ledgerId, $refNo])
                ->fetchRow();

        if ($bill) {
            $newBal = floatval($bill["REF_BALANCE_TOTAL"]) + floatval($amount);
            $dbSave = new DbCompanySave($this->database);
            $dbSave->set_table(tableName::T_INV_VOUCHER)
                    ->set_columns(["REF_BALANCE_TOTAL" => $newBal])
                    ->update(["ID" => $bill["ID"]]);

            // Update Master Receipt Columns if Money Source (Cash/Bank) is involved
            if ($moneySource && !empty($bill['MASTER_ID'])) {
                $masterCol = ($moneySource === 'CASH') ? "RECEIPT_TO_CASH" : "RECEIPT_TO_BANK";
                $masterCheck = $db->select(["VCH_TYPE", $masterCol], tableName::T_INV_VOUCHER_MASTER)
                        ->where(["ID" => $bill['MASTER_ID']])
                        ->fetchRow();

                if ($masterCheck && ($masterCheck['VCH_TYPE'] == 'SALE' || $masterCheck['VCH_TYPE'] == 'COUNTER')) {
                    // For Receipts (Amount negative), we want to Increase ReceiptToCash. 
                    // So we subtract Amount (-(-500) = +500).
                    // For Payments (Amount positive), we subtract.
                    $updateVal = floatval($masterCheck[$masterCol]) - floatval($amount);

                    $dbSave->set_table(tableName::T_INV_VOUCHER_MASTER)
                            ->set_columns([$masterCol => $updateVal])
                            ->update(["ID" => $bill['MASTER_ID']]);
                }
            }
        }
    }

    private function save_multiline_items($voucherId, $entriesJson) {
        $entries = json_decode($entriesJson, true);
        if (!$entries || !is_array($entries))
            return false;

        $db = new DbCompanyLoader($this->database);
        $vchMaster = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->filter(" ID = ? ", [$voucherId])
                ->fetchRow();

        $db1 = new DbCompanyLoader($this->database);
        $vchType = $db1->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                ->filter(" CATEGORY_NAME = ? ", [$vchMaster["VCH_TYPE"]])
                ->fetchRow();

        // Delete existing items
        $dbDel = new DbCompanySave($this->database);
        // Note: T_INV_VOUCHER is likely the item table (INV_VOUCHER_ITEM). 
        // We delete by MODULE_ID (Voucher ID) and MODULE_TYPE (Journal/Payment etc).
        $dbDel->set_table(tableName::T_INV_VOUCHER)
                ->set_columns(["IS_ACTIVE" => 0])
                ->update([
                    "MODULE_ID" => $voucherId,
                    "MODULE_TYPE" => $vchType["CATEGORY_NAME"]
        ]);

        $firstDrId = 0;
        $firstCrId = 0;

        foreach ($entries as $e) {
            $itemData = array();
            $itemData["LONGDATE"] = $vchMaster["LONGDATE"];
            $itemData["LEDGER_ID_AC"] = $e['ledger_id'];
            $itemData["MODULE_TYPE"] = $vchType["CATEGORY_NAME"];
            $itemData["MODULE_ID"] = $voucherId;
            $itemData["VOUCHER_GROUP"] = $vchType["ID"];
            $itemData["VCH_TYPE"] = $vchType["VOUCHER_NAME"];
            $itemData["VCH_NO"] = $vchMaster["VCH_NO"];
            $itemData["PARTICULARS"] = $vchMaster["PARTICULARS"];
            $itemData["DESCRIPTION"] = $vchMaster["NOTES"];
            $itemData["CREATE_ON"] = time();
            $itemData["CREATE_BY"] = $this->userId;
            $itemData["IS_ACTIVE"] = 1;

            if ($e['type'] === 'Dr') {
                $itemData["DEBIT"] = $e['amount'];
                $itemData["CREDIT"] = 0.00;
                $itemData["CRDR"] = "DR";
                $itemData["BALANCE"] = $e['amount'];
            } else {
                $itemData["DEBIT"] = 0.00;
                $itemData["CREDIT"] = $e['amount'];
                $itemData["CRDR"] = "CR";
                $itemData["BALANCE"] = -$e['amount'];
            }

            $dbSave = new DbCompanySave($this->database);
            $itemId = $dbSave->set_table(tableName::T_INV_VOUCHER)->set_columns($itemData)->insert();

            if ($e['type'] === 'Dr' && $firstDrId == 0)
                $firstDrId = $itemId;
            if ($e['type'] === 'Cr' && $firstCrId == 0)
                $firstCrId = $itemId;
        }

        // Update Master with first IDs (Legacy support)
        $dbMaster = new DbCompanySave($this->database);
        $dbMaster->set_table(tableName::T_INV_VOUCHER_MASTER)
                ->set_columns(["ACID_DR" => $firstDrId, "ACID_CR" => $firstCrId])
                ->update(["ID" => $voucherId]);

        return true;
    }

    private function dr_ledger_ac($vchMaster, $dr_data) {
        $resp = false;
        if ($vchMaster["ACID_DR"] == 0) {
            $db = new DbCompanySave($this->database);
            $success = $db->set_table(tableName::T_INV_VOUCHER)->set_columns($dr_data)->insert();
            if ($success > 0) {
                $db1 = new DbCompanySave($this->database);
                $save = $db1->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_DR" => $success])->update(["ID" => $vchMaster["ID"]]);
                if ($save > 0) {
                    $resp = true;
                }
            }
        } else {
            $db2 = new DbCompanySave($this->database);
            $update = $db2->set_table(tableName::T_INV_VOUCHER)->set_columns($dr_data)->update(["ID" => $vchMaster["ACID_DR"]]);
            if ($update > 0) {
                $resp = true;
            }
        }
        return $resp;
    }

    private function cr_ledger_ac($vchMaster, $cr_data) {
        $resp = false;
        if ($vchMaster["ACID_CR"] == 0) {
            $db = new DbCompanySave($this->database);
            $success = $db->set_table(tableName::T_INV_VOUCHER)->set_columns($cr_data)->insert();
            if ($success > 0) {
                $db1 = new DbCompanySave($this->database);
                $save = $db1->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_CR" => $success])->update(["ID" => $vchMaster["ID"]]);
                if ($save > 0) {
                    $resp = true;
                }
            }
        } else {
            $db2 = new DbCompanySave($this->database);
            $update = $db2->set_table(tableName::T_INV_VOUCHER)->set_columns($cr_data)->update(["ID" => $vchMaster["ACID_CR"]]);
            if ($update > 0) {
                $resp = true;
            }
        }
        return $resp;
    }

    public function get_day_book() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase(); // Use database from auth
        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []);

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $start = isset($arr['START_DATE']) ? Dates::get_first_millis($arr['START_DATE']) : Dates::get_first_millis(date('Y-m-d'));
            $end = isset($arr['END_DATE']) ? Dates::get_last_millis($arr['END_DATE']) : Dates::get_last_millis(date('Y-m-d'));

            $db = new DbCompanyLoader($this->database);

            // Only fetch ACTIVE vouchers
            $rows = $db->select([
                        "ID",
                        "LONGDATE",
                        "VCH_NO",
                        "VCH_TYPE",
                        "PARTICULARS",
                        "TOTAL_AMOUNT",
                        "NOTES"
                            ], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("LONGDATE >= ? AND LONGDATE <= ? AND IS_ACTIVE = 1", [$start, $end])
                    ->order("LONGDATE", "ASC")
                    ->fetchAll();

            $response["SUCCESS"] = count($rows);
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function get_voucher_register() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []);

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $start = isset($arr['START_DATE']) ? Dates::get_first_millis($arr['START_DATE']) : Dates::get_first_millis(date('Y-m-d'));
            $end = isset($arr['END_DATE']) ? Dates::get_last_millis($arr['END_DATE']) : Dates::get_last_millis(date('Y-m-d'));
            $vchType = isset($arr['VCH_TYPE']) ? $arr['VCH_TYPE'] : 'ALL';

            $db = new DbCompanyLoader($this->database);

            $query = $db->select([
                "ID", "LONGDATE", "VCH_NO", "VCH_TYPE", "PARTICULARS", "TOTAL_AMOUNT", "DESCRIPTION AS NOTE", "MODULE_TYPE", "MODULE_ID"
                    ], tableName::V_INV_VOUCHER_ITEM);

            if ($vchType !== 'ALL') {
                $query->filter("LONGDATE >= ? AND LONGDATE <= ? AND VCH_TYPE = ? AND IS_ACTIVE = 1", [$start, $end, $vchType]);
            } else {
                $query->filter("LONGDATE >= ? AND LONGDATE <= ? AND IS_ACTIVE = 1", [$start, $end]);
            }

            $rows = $query->order("LONGDATE", "ASC")->fetchAll();

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function remove($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);

            // 1. Fetch Items to Revert
            $oldItems = $db->select(["*"], tableName::T_INV_VOUCHER)
                    ->filter("MODULE_ID = ? AND IS_ACTIVE = 1", [$id])
                    ->fetchAll();

            // 2. Identify Money Source
            $moneySource = null;
            foreach ($oldItems as $it) {
                $ledgerInfo = $db->select(["CHILD_GROUP_ID"], tableName::V_LEDGER_LIST)
                        ->filter("ID = ?", [$it['LEDGER_ID_AC']])
                        ->fetchRow();
                if ($ledgerInfo) {
                    if ($ledgerInfo['CHILD_GROUP_ID'] == 16)
                        $moneySource = 'CASH';
                    if ($ledgerInfo['CHILD_GROUP_ID'] == 13)
                        $moneySource = 'BANK';
                }
            }

            // 3. Revert Adjustments
            foreach ($oldItems as $item) {
                if ($item['REF_TYPE'] == 'Agst Ref' && !empty($item['REF_NO'])) {
                    $this->adjust_bill_balance($item['LEDGER_ID_AC'], $item['REF_NO'], -1 * floatval($item['BALANCE']), $moneySource);
                }
            }

            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter(" ID = ? ", [$id])
                    ->fetchRow();

            $data = array();
            $data["UPDATE_ON"] = time();
            $data["UPDATE_BY"] = 1;
            $data["IS_ACTIVE"] = 0;

            if ($vch && $vch["ID"] > 0) {
                $dbSave = new DbCompanySave($this->database);
                $save = $dbSave->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($data)->update(["ID" => $vch["ID"]]);

                // Update Items by Module ID (Covers both Single and Multi-line)
                $dbSave2 = new DbCompanySave($this->database);
                $dbSave2->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update(["MODULE_ID" => $vch["ID"]]);

                if ($save > 0) {
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function receive_webhook_payment() {
        // --- 1. Init Response & Headers ---
        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "VOUCHER_ID" => 0];
        $headers = getallheaders();
        $webhookData = file_get_contents('php://input');

        $logStr = "Time: " . date("Y-m-d H:i:s") . "\nMethod: receive_webhook_payment\nHeaders: " . json_encode($headers) . "\nBody: " . $webhookData . "\n-----------------------\n";
        file_put_contents(__DIR__ . "/webhook_payment_log.txt", $logStr, FILE_APPEND);

        // --- 3. Parse JSON & Validate ---
        $dataArr = json_decode($webhookData, true);
        if (!$dataArr || empty($dataArr)) {
            $response["MESSAGE"] = "INVALID_JSON_PAYLOAD";
            echo json_encode($response);
            exit;
        }

        if (empty($dataArr['COMPANY_UUID'])) {
            $response["MESSAGE"] = "MISSING_COMPANY_UUID";
            echo json_encode($response);
            exit;
        }


        $dbMasterLoader = new DbCompanyLoader(Config::getServerDb());
        $companyRecord = $dbMasterLoader->select(["*"], "COMPANY")
                ->filter("UUID = ?", [$dataArr['COMPANY_UUID']])
                ->fetchRow();

        if (!$companyRecord) {
            $response["MESSAGE"] = "INVALID_COMPANY";
            echo json_encode($response);
            exit;
        }

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($dataArr['COMPANY_UUID']);

        if (!$isAuth) {
            $response["MESSAGE"] = "COMPANY_AUTH_FAILED";
            echo json_encode($response);
            exit;
        }

        $this->database = $auth->getDatabase();
        $dbComp = new DbCompanyLoader($this->database);


        // --- 5. Validate Base Input Amounts ---
        $vchType = !empty($dataArr['VCH_TYPE']) ? strtoupper(trim($dataArr['VCH_TYPE'])) : 'RECEIPT';
        // Only allow certain Voucher Types via this generic webhook for safety
        $allowedVCH = ['RECEIPT', 'PAYMENT', 'JOURNAL'];
        if (!in_array($vchType, $allowedVCH)) {
            $response["MESSAGE"] = "UNSUPPORTED_VCH_TYPE_FOR_WEBHOOK";
            echo json_encode($response);
            exit;
        }

        $amount = isset($dataArr['TOTAL_AMOUNT']) ? number_format((float) $dataArr['TOTAL_AMOUNT'], 2, '.', '') : '0.00';
        if ($amount <= 0) {
            $response["MESSAGE"] = "INVALID_AMOUNT";
            echo json_encode($response);
            exit;
        }

        $notes = !empty($dataArr['NOTES']) ? trim($dataArr['NOTES']) : 'Auto-generated Webhook Payment';
        $vchDate = !empty($dataArr['DATE']) ? Dates::get_first_millis($dataArr['DATE']) : Dates::get_current_millis();

        $dr_ledger = 0;
        $cr_ledger = 0;

        // Helper function to resolve Group ID by Name, or fallback to a default ID
        $getGroupId = function($db, $groupName, $defaultId) {
            if (!empty($groupName)) {
                $g = $db->select(["ID"], tableName::T_LEDGER_GROUP)->filter("GROUP_NAME = ?", [$groupName])->fetchRow();
                if ($g && !empty($g['ID']))
                    return (int) $g['ID'];
            }
            return $defaultId;
        };

        // Helper function to auto-create 0 Opening Balance
        $addZeroOpening = function($dbSave, $ledgerId, $crdr) {
            $inv_voucher = [
                "MASTER_ID" => $ledgerId,
                "MODULE_TYPE" => "LEDGER OPENING",
                "MODULE_ID" => $ledgerId,
                "LEDGER_ID_AC" => $ledgerId,
                "LONGDATE" => 0,
                "VOUCHER_GROUP" => 1,
                "VCH_TYPE" => "OPP. BALANCE",
                "VCH_NO" => $ledgerId,
                "PARTICULARS" => "OPENING BALANCE",
                "DEBIT" => 0.00,
                "CREDIT" => 0.00,
                "BALANCE" => 0.00,
                "CRDR" => $crdr,
                "IS_ACTIVE" => 1,
                "CREATE_ON" => time(),
                "CREATE_BY" => 0
            ];
            $dbSave->set_table(tableName::T_INV_VOUCHER)->set_columns($inv_voucher)->insert();
        };

        // --- 6. CR Ledger Resolution ---
        if (!empty($dataArr['CR_LEDGER_NAME'])) {
            $crLedgerName = trim($dataArr['CR_LEDGER_NAME']);
            $crLedgerCheck = $dbComp->select(["ID"], tableName::T_LEDGER_MASTER)->filter("LEDGER_NAME = ?", [$crLedgerName])->fetchRow();

            if ($crLedgerCheck && !empty($crLedgerCheck['ID'])) {
                $cr_ledger = (int) $crLedgerCheck['ID'];
            } else {
                // Decide Default Group based on Vch Type
                // Receipt = Income defaults to Debtor (25), Payment defaults to Creditor (12)
                $defaultCrGrp = ($vchType == 'RECEIPT') ? 25 : 12;
                $crGroupName = !empty($dataArr['CR_GROUP_NAME']) ? trim($dataArr['CR_GROUP_NAME']) : (($vchType == 'RECEIPT') ? 'Sundry Debtors' : 'Sundry Creditors');

                $groupId = $getGroupId($dbComp, $crGroupName, $defaultCrGrp);

                $newCrData = [
                    "LEDGER_NAME" => $crLedgerName,
                    "CHILD_GROUP_ID" => $groupId,
                    "CREATE_ON" => time(),
                    "CREATE_BY" => 0,
                    "IS_ACTIVE" => 1
                ];

                // Add details if available from webhook
                if (isset($dataArr['CR_PHONE_NO']))
                    $newCrData['PHONE_NO'] = $dataArr['CR_PHONE_NO'];
                if (isset($dataArr['CR_EMAIL']))
                    $newCrData['EMAIL'] = $dataArr['CR_EMAIL'];
                if (isset($dataArr['CR_GSTN']))
                    $newCrData['GSTN'] = $dataArr['CR_GSTN'];
                if (isset($dataArr['CR_ADDRESS']))
                    $newCrData['ADDRESS'] = $dataArr['CR_ADDRESS'];

                $dbSaveLedger = new DbCompanySave($this->database);
                $cr_ledger = $dbSaveLedger->set_table(tableName::T_LEDGER_MASTER)->set_columns($newCrData)->insert();

                // Inject zero opening balance
                if ($cr_ledger > 0) {
                    $addZeroOpening(new DbCompanySave($this->database), $cr_ledger, 'CR');
                }
            }
        } elseif (!empty($dataArr['CR_LEDGER_ID'])) {
            $cr_ledger = (int) $dataArr['CR_LEDGER_ID'];
        }

        // --- 7. DR Ledger Resolution ---
        if (!empty($dataArr['DR_LEDGER_NAME'])) {
            $drLedgerName = trim($dataArr['DR_LEDGER_NAME']);
            $drLedgerCheck = $dbComp->select(["ID"], tableName::T_LEDGER_MASTER)->filter("LEDGER_NAME = ?", [$drLedgerName])->fetchRow();

            if ($drLedgerCheck && !empty($drLedgerCheck['ID'])) {
                $dr_ledger = (int) $drLedgerCheck['ID'];
            } else {
                // Defaults: Receipt usually targets Bank (13) or Cash (16)
                $defaultDrGrp = 13; // default to Bank Acnts
                $drGroupName = !empty($dataArr['DR_GROUP_NAME']) ? trim($dataArr['DR_GROUP_NAME']) : 'Bank Accounts';

                $groupId = $getGroupId($dbComp, $drGroupName, $defaultDrGrp);

                $newDrData = [
                    "LEDGER_NAME" => $drLedgerName,
                    "CHILD_GROUP_ID" => $groupId,
                    "CREATE_ON" => time(),
                    "CREATE_BY" => 0,
                    "IS_ACTIVE" => 1
                ];

                $dbSaveLedger = new DbCompanySave($this->database);
                $dr_ledger = $dbSaveLedger->set_table(tableName::T_LEDGER_MASTER)->set_columns($newDrData)->insert();

                // Inject zero opening balance
                if ($dr_ledger > 0) {
                    $addZeroOpening(new DbCompanySave($this->database), $dr_ledger, 'DR');
                }
            }
        } elseif (!empty($dataArr['DR_LEDGER_ID'])) {
            $dr_ledger = (int) $dataArr['DR_LEDGER_ID'];
        }


        if ($dr_ledger <= 0 || $cr_ledger <= 0) {
            $response["MESSAGE"] = "MISSING_OR_INVALID_LEDGERS";
            echo json_encode($response);
            exit;
        }

        // --- 8. Resolve Auto SL_NO & Financial Year ---
        $oldMaster = $dbComp->select([" MAX(SL_NO) AS SL_NO "], tableName::T_INV_VOUCHER_MASTER)
                ->where(["FYEAR" => $auth->getFy(), "VCH_TYPE" => $vchType])
                ->fetchRow();
        $slNo = ($oldMaster && isset($oldMaster["SL_NO"])) ? $oldMaster["SL_NO"] + 1 : 1;

        // Allow overriding the transaction number/reference if supplied via Webhook
        $webhookRefNo = !empty($dataArr['REF_NO']) ? trim($dataArr['REF_NO']) : null;
        $webhookRefType = !empty($dataArr['REF_TYPE']) ? trim($dataArr['REF_TYPE']) : 'New Ref';

        // --- 9. Build Master Data ---
        $masterData = [
            "VCH_TYPE" => $vchType,
            "LONGDATE" => $vchDate,
            "TOTAL_AMOUNT" => $amount,
            "NOTES" => $notes,
            "DR_LEDGER_ID" => $dr_ledger,
            "CR_LEDGER_ID" => $cr_ledger,
            "PARTICULARS" => "Received amount ₹{$amount} via Webhook",
            "SL_NO" => $slNo,
            "VCH_NO" => $auth->getFy() . "/" . $slNo,
            "FYEAR" => $auth->getFy(),
            "IS_ACTIVE" => 1,
            "CREATE_ON" => time(),
            "CREATE_BY" => 0 // System/Webhook user ID equivalent
        ];

        // Attach references if provided by the webhook (e.g. against sale invoice #)
        if ($webhookRefNo !== null) {
            $masterData["REF_NO"] = $webhookRefNo;
            $masterData["REF_TYPE"] = $webhookRefType;
        }

        // --- 10. Execute Save into T_INV_VOUCHER_MASTER ---
        $dbSaveMaster = new DbCompanySave($this->database);
        $masterId = $dbSaveMaster->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($masterData)->insert();

        if ($masterId > 0) {
            // --- 11. Trigger Full Ledger Multi-line Creation ---
            $lg_update = $this->update_ledger_account($masterId, $masterData);
            if ($lg_update) {
                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "TXN_SUCCESS";
                $response["VOUCHER_ID"] = $masterId;
                $response["VCH_NO"] = $masterData["VCH_NO"];
            } else {
                $response["MESSAGE"] = "LEDGER_UPDATE_FAILED";
                // Revert master if ledgers fail to ensure absolute data consistency 
                $dbRevert = new DbCompanySave($this->database);
                $dbRevert->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["IS_ACTIVE" => 0])->update(["ID" => $masterId]);
            }
        } else {
            $response["MESSAGE"] = "MASTER_INSERT_FAILED";
        }

        echo json_encode($response);
    }

}
