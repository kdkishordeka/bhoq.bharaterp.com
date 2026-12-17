<?php

class ledger extends Controller {

    private $database = null;
    private $userId = 1;

    public function index() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::V_LEDGER_LIST)->fetchAll();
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

    public function trial_balance() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TX_FAILED";
        $response["RS"] = array();
        $response["SUMMARY"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);

            // Date range parameters
            $startDate = isset($arr["START_DATE"]) ? Dates::get_first_millis($arr["START_DATE"]) : 0;
            $endDate = isset($arr["END_DATE"]) ? Dates::get_last_millis($arr["END_DATE"]) : Dates::get_last_millis(date('Y-m-d'));

            $db = new DbCompanyLoader($this->database);

            // 1. Get all ledgers with metadata
            $allLedgers = $db->select([
                        "ID", "UUID", "LEDGER_NAME", "LEDGER_ALIAS",
                        "CHILD_GROUP_ID", "CHILD_GROUP_NAME",
                        "PARENT_GROUP_ID", "PARENT_GROUP_NAME", "NATURE"
                            ], tableName::V_LEDGER_LIST)->fetchAll();

            $ledgerIds = array_column($allLedgers, 'ID');
            $idPlaceholder = empty($ledgerIds) ? "0" : implode(',', $ledgerIds);

            // 2. Optimized Fetch Opening Balances (Aggregated)
            $openingRows = $db->select([
                        "LEDGER_ID_AC",
                        "SUM(DEBIT) AS OPENING_DR",
                        "SUM(CREDIT) AS OPENING_CR"
                            ], tableName::V_LEDGER_ACCOUNT)
                    ->filter("LONGDATE < ? AND IS_ACTIVE = ?", [$startDate, 1])
                    ->groupBy("LEDGER_ID_AC")
                    ->fetchAll();

            $openingMap = [];
            if ($openingRows) {
                foreach ($openingRows as $row) {
                    $openingMap[$row['LEDGER_ID_AC']] = $row;
                }
            }

            // 3. Optimized Fetch Period Transactions (Aggregated)
            $periodRows = $db->select([
                        "LEDGER_ID_AC",
                        "SUM(DEBIT) AS PERIOD_DR",
                        "SUM(CREDIT) AS PERIOD_CR"
                            ], tableName::V_LEDGER_ACCOUNT)
                    ->filter("LONGDATE >= ? AND LONGDATE <= ? AND IS_ACTIVE = ?", [$startDate, $endDate, 1])
                    ->groupBy("LEDGER_ID_AC")
                    ->fetchAll();

            $periodMap = [];
            if ($periodRows) {
                foreach ($periodRows as $row) {
                    $periodMap[$row['LEDGER_ID_AC']] = $row;
                }
            }

            // 4. Consolidate Data
            $finalRows = array();
            $totalDebit = 0;
            $totalCredit = 0;

            foreach ($allLedgers as $ledger) {
                $lid = $ledger['ID'];

                $op = isset($openingMap[$lid]) ? $openingMap[$lid] : ['OPENING_DR' => 0, 'OPENING_CR' => 0];
                $pd = isset($periodMap[$lid]) ? $periodMap[$lid] : ['PERIOD_DR' => 0, 'PERIOD_CR' => 0];

                $openingBal = floatval($op['OPENING_DR']) - floatval($op['OPENING_CR']);
                $pDr = floatval($pd['PERIOD_DR']);
                $pCr = floatval($pd['PERIOD_CR']);
                $closingBal = $openingBal + $pDr - $pCr;

                // Skip zero movement if needed - usually trial balance shows everything or filtered
                if ($openingBal == 0 && $pDr == 0 && $pCr == 0)
                    continue;

                $ledger['OPENING_BALANCE'] = round($openingBal, 2);
                $ledger['TOTAL_DEBIT'] = round($pDr, 2);
                $ledger['TOTAL_CREDIT'] = round($pCr, 2);
                $ledger['BALANCE'] = round(abs($closingBal), 2);
                $ledger['CRDR'] = $closingBal >= 0 ? 'Dr' : 'Cr';

                $totalDebit += $pDr;
                $totalCredit += $pCr;
                $finalRows[] = $ledger;
            }

            // Summary
            $response["SUMMARY"] = array(
                'TOTAL_LEDGERS' => count($finalRows),
                'TOTAL_DEBIT' => round($totalDebit, 2),
                'TOTAL_CREDIT' => round($totalCredit, 2),
                'DIFFERENCE' => round(abs($totalDebit - $totalCredit), 2),
                'IS_BALANCED' => abs($totalDebit - $totalCredit) < 0.01,
                'DATE_RANGE' => array(
                    'START_DATE' => $startDate > 0 ? date('d-m-Y', $startDate) : 'Beginning',
                    'END_DATE' => $endDate < 2147483647 ? date('d-m-Y', $endDate) : 'Present'
                )
            );

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TX_SUCCESS";
            $response["RS"] = $finalRows;
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function get_group_trial_balance() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $response["SUMMARY"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $startDate = isset($arr['START_DATE']) ? Dates::get_first_millis($arr['START_DATE']) : 0;
            $endDate = isset($arr['END_DATE']) ? Dates::get_last_millis($arr['END_DATE']) : Dates::get_last_millis(date('Y-m-d'));

            $db = new DbCompanyLoader($this->database);

            // 1. Get all ledgers with their group info
            $ledgers = $db->select([
                        "ID",
                        "CHILD_GROUP_ID",
                        "CHILD_GROUP_NAME",
                        "PARENT_GROUP_NAME",
                        "NATURE"
                            ], tableName::V_LEDGER_LIST)->fetchAll();

            // 2. Fetch all transaction summaries for the period
            $movements = $db->select([
                        "LEDGER_ID_AC",
                        "SUM(DEBIT) AS PERIOD_DR",
                        "SUM(CREDIT) AS PERIOD_CR"
                            ], tableName::V_LEDGER_ACCOUNT)
                    ->filter("LONGDATE >= ? AND LONGDATE <= ? AND IS_ACTIVE = ?", [$startDate, $endDate, 1])
                    ->groupBy("LEDGER_ID_AC")
                    ->fetchAll();

            $movementMap = array();
            if ($movements) {
                foreach ($movements as $m) {
                    $movementMap[$m['LEDGER_ID_AC']] = $m;
                }
            }

            // 3. Aggregate by Child Group
            $groups = array();
            $totalDebit = 0;
            $totalCredit = 0;

            foreach ($ledgers as $ledger) {
                $lid = $ledger['ID'];
                $gid = $ledger['CHILD_GROUP_ID'];

                if (!isset($movementMap[$lid]))
                    continue;

                $m = $movementMap[$lid];
                $dr = floatval($m['PERIOD_DR']);
                $cr = floatval($m['PERIOD_CR']);

                if ($dr == 0 && $cr == 0)
                    continue;

                if (!isset($groups[$gid])) {
                    $groups[$gid] = array(
                        'CHILD_GROUP_ID' => $gid,
                        'CHILD_GROUP_NAME' => $ledger['CHILD_GROUP_NAME'],
                        'PARENT_GROUP_NAME' => $ledger['PARENT_GROUP_NAME'],
                        'NATURE' => $ledger['NATURE'],
                        'DEBIT' => 0,
                        'CREDIT' => 0
                    );
                }

                $groups[$gid]['DEBIT'] += $dr;
                $groups[$gid]['CREDIT'] += $cr;
                $totalDebit += $dr;
                $totalCredit += $cr;
            }

            // 4. Final Formatting
            $rows = array();
            foreach ($groups as $g) {
                $bal = $g['DEBIT'] - $g['CREDIT'];
                $g['BALANCE'] = abs($bal);
                $g['CRDR'] = $bal >= 0 ? 'Dr' : 'Cr';
                $rows[] = $g;
            }

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
            $response["SUMMARY"] = [
                "TOTAL_DEBIT" => $totalDebit,
                "TOTAL_CREDIT" => $totalCredit,
                "DIFFERENCE" => abs($totalDebit - $totalCredit),
                "IS_BALANCED" => abs($totalDebit - $totalCredit) < 0.01,
                "DATE_RANGE" => array(
                    "START_DATE" => $startDate > 0 ? date('d-m-Y', $startDate) : "Beginning",
                    "END_DATE" => $endDate < 2147483647 ? date('d-m-Y', $endDate) : "Present"
                )
            ];
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function debtor_and_creditor() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::V_LEDGER_LIST)
                    ->filter("( CHILD_GROUP_ID = ? OR CHILD_GROUP_ID = ? )", [25, 26])
                    ->fetchAll();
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

    public function getLedgerById($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], "VIEW_LEDGER_LIST")
                    ->where(["ID" => $id])
                    ->fetchRow();

            if ($row) {
                $response["SUCCESS"] = $row["ID"];
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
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
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = intval($arr["ID"]);
            unset($arr["ID"]);
            $opening = isset($arr["OPENING_BALANCE"]) ? $arr["OPENING_BALANCE"] : 0;
            unset($arr["OPENING_BALANCE"]);
            $crdr = isset($arr["CRDR"]) ? $arr["CRDR"] : "CR";
            unset($arr["CRDR"]);

            $arr["OPENING_BALANCE"] = $crdr === "CR" ? $opening * -1 : $opening;

            if ($id > 0) {
                $arr["UPDATE_ON"] = Dates::get_current_millis();
                $arr["UPDATE_BY"] = $this->userId;
                $db = new DbCompanySave($this->database);
                $up = $db->set_table(tableName::T_LEDGER_MASTER)->set_columns($arr)->update(["ID" => $id]);
                if ($up > 0) {
                    $this->create_update_opening(["ID" => $id, "OPENING_BALANCE" => $opening, "CRDR" => $crdr]);
                    $response["SUCCESS"] = $up;
                    $response["MASSAGE"] = "TXN_UPDATE";
                }
            } else {
                AccessGuard::requireModule(Module::ACCOUNTING);
                AccessGuard::requireTableLimit(Entitlement::LIMIT_LEDGERS_TOTAL, tableName::T_LEDGER_MASTER);

                $arr["CREATE_ON"] = Dates::get_current_millis();
                $arr["CREATE_BY"] = $this->userId;
                $db = new DbCompanySave($this->database);
                $sv = $db->set_table(tableName::T_LEDGER_MASTER)->set_columns($arr)->insert();
                if ($sv > 0) {
                    $this->create_update_opening(["ID" => $sv, "OPENING_BALANCE" => $opening, "CRDR" => $crdr]);
                    $response["SUCCESS"] = $sv;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function create_update_opening($arr) {
        Session::apiHeader();
        $db = new DbCompanyLoader($this->database);
        $data = $db->select(["ID"], tableName::T_INV_VOUCHER)->where(["MASTER_ID" => $arr["ID"], "MODULE_TYPE" => "LEDGER OPENING", "LEDGER_ID_AC" => $arr["ID"], "VCH_TYPE" => "OPP. BALANCE"])->fetchRow();

        $inv_voucher = array();
        $inv_voucher["MASTER_ID"] = $arr["ID"];
        $inv_voucher["MODULE_TYPE"] = "LEDGER OPENING";
        $inv_voucher["MODULE_ID"] = $arr["ID"];
        $inv_voucher["LEDGER_ID_AC"] = $arr["ID"];
        $inv_voucher["LONGDATE"] = 0;
        $inv_voucher["VOUCHER_GROUP"] = 1;
        $inv_voucher["VCH_TYPE"] = "OPP. BALANCE";
        $inv_voucher["VCH_NO"] = $arr["ID"];
        $inv_voucher["PARTICULARS"] = "OPENING BALANCE";
        if ($arr["CRDR"] === "DR") {
            $inv_voucher["CREDIT"] = 0;
            $inv_voucher["DEBIT"] = $arr["OPENING_BALANCE"];
            $inv_voucher["BALANCE"] = $arr["OPENING_BALANCE"];
        }
        if ($arr["CRDR"] === "CR") {
            $inv_voucher["DEBIT"] = 0;
            $inv_voucher["CREDIT"] = $arr["OPENING_BALANCE"];
            $inv_voucher["BALANCE"] = $arr["OPENING_BALANCE"] * -1;
            ;
        }
        $inv_voucher["CRDR"] = $arr["CRDR"];
        $inv_voucher["IS_ACTIVE"] = 1;

        $db_save = new DbCompanySave($this->database);
        if ($data) {
            $inv_voucher["UPDATE_ON"] = Dates::get_current_millis();
            $inv_voucher["UPDATE_BY"] = $this->userId;
            $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($inv_voucher)->update(["ID" => $data["ID"]]);
        } else {
            $inv_voucher["CREATE_ON"] = Dates::get_current_millis();
            $inv_voucher["CREATE_BY"] = $this->userId;
            $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($inv_voucher)->insert();
        }
    }

    public function ledger_image() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $array = array();
            $array["ID"] = $_POST["ID"];
            $array["COM_ID"] = $auth->getId();
            $array["COL_NAME"] = "IMAGE";
            $array["TABLE_NAME"] = tableName::T_LEDGER_MASTER;
            $array["IMAGE"] = $_POST['IMAGE'];

            $iu = new Image_Upload($array);
            $result = $iu->upload();
            if (intval($result["STATUS"]) > 0) {
                $db = new DbCompanySave($this->database);
                $ok = $db->set_table($array["TABLE_NAME"])->set_columns([$array["COL_NAME"] => $result["DATA"]])->update(["ID" => $array["ID"]]);
                if ($ok > 0) {
                    $response["SUCCESS"] = $result["STATUS"];
                    $response["MASSAGE"] = $result["DATA"];
                }
            } else {
                $response["SUCCESS"] = $result["STATUS"];
                $response["MASSAGE"] = $result["DATA"];
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function ledger_statement() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);

            $start = Dates::get_first_millis($arr["START_DATE"]);
            $end = Dates::get_last_millis($arr["END_DATE"]);
            $ledgerId = intval($arr["LEDGER_ID"]);

            $db = new DbCompanyLoader($this->database);
            $openingBalance = $db->select([
                        "ID",
                        "LONGDATE",
                        "PARTICULARS",
                        "MODULE_TYPE",
                        "MODULE_ID",
                        "VCH_TYPE",
                        "VOUCHER_GROUP",
                        "VCH_NO",
                        "LEDGER_ID_AC AS LEDGER_ID",
                        "LEDGER_NAME",
                        "LEDGER_ALIAS",
                        "PARENT_GROUP_ID",
                        "LEDGER_GROUP",
                        "NATURE",
                        "SUM(DEBIT) AS DEBIT",
                        "SUM(CREDIT) AS CREDIT",
                        "CRDR",
                        "BALANCE",
                        "IS_ACTIVE"
                            ], tableName::V_LEDGER_ACCOUNT)
                    ->filter("( LONGDATE < ? AND LEDGER_ID_AC = ? ) AND IS_ACTIVE = ?", [$start, $ledgerId, 1])
                    ->fetchRow();

            $transactions = $db->select([
                        "ID",
                        "LONGDATE",
                        "PARTICULARS",
                        "MODULE_TYPE",
                        "MODULE_ID",
                        "VCH_TYPE",
                        "VOUCHER_GROUP",
                        "VCH_NO",
                        "LEDGER_ID_AC AS LEDGER_ID",
                        "LEDGER_NAME",
                        "LEDGER_ALIAS",
                        "PARENT_GROUP_ID",
                        "LEDGER_GROUP",
                        "NATURE",
                        "DEBIT",
                        "CREDIT",
                        "CRDR",
                        "BALANCE",
                        "IS_ACTIVE"
                            ], tableName::V_LEDGER_ACCOUNT)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( LEDGER_ID_AC = ? AND IS_ACTIVE = ? )", [$start, $end, $ledgerId, 1])
                    ->fetchAll();

            $ledgerEntries = array();
            $runningBalance = floatval(isset($openingBalance['DEBIT']) ? $openingBalance['DEBIT'] : 0) - floatval(isset($openingBalance['CREDIT']) ? $openingBalance['CREDIT'] : 0);
            
            if (!is_array($openingBalance)) {
                $openingBalance = array();
            }
            
            // Replace any existing null values with empty strings
            foreach ($openingBalance as $key => $value) {
                if ($value === null) {
                    $openingBalance[$key] = "";
                }
            }
            
            // Set defaults for numeric fields
            $openingBalance["DEBIT"] = isset($openingBalance["DEBIT"]) && $openingBalance["DEBIT"] !== "" ? $openingBalance["DEBIT"] : "0.00";
            $openingBalance["CREDIT"] = isset($openingBalance["CREDIT"]) && $openingBalance["CREDIT"] !== "" ? $openingBalance["CREDIT"] : "0.00";
            
            // Set required opening balance fields
            $openingBalance["ID"] = 0;
            $openingBalance["SL_NO"] = 0;
            $openingBalance["LONGDATE"] = $start;
            $openingBalance["PARTICULARS"] = "OPENING BALANCE ON " . date('d-m-Y', $start);
            $openingBalance["VOUCHER_TYPE"] = "OPP. BALANCE";
            $openingBalance["VOUCHER_GROUP"] = 1;
            $openingBalance["VOUCHER_NO"] = "N/A";
            $openingBalance["BALANCE"] = $runningBalance;
            $openingBalance["CRDR"] = ($runningBalance >= 0) ? 'Dr' : 'Cr';
            
            // Ensure all expected fields exist and are not null
            $expected_fields = ["MODULE_TYPE", "MODULE_ID", "VCH_TYPE", "VCH_NO", "LEDGER_ID", "LEDGER_NAME", "LEDGER_ALIAS", "PARENT_GROUP_ID", "LEDGER_GROUP", "NATURE", "IS_ACTIVE"];
            foreach ($expected_fields as $field) {
                if (!isset($openingBalance[$field])) {
                    $openingBalance[$field] = "";
                }
            }
            
            array_push($ledgerEntries, $openingBalance);

            foreach ($transactions as $transaction) {
                $debit = floatval($transaction['DEBIT']);
                $credit = floatval($transaction['CREDIT']);
                $runningBalance += $debit;
                $runningBalance -= $credit;

                $transaction["BALANCE"] = $runningBalance;
                $transaction["CRDR"] = ($runningBalance >= 0) ? 'Dr' : 'Cr';
                array_push($ledgerEntries, $transaction);
            }

            if (count($ledgerEntries) > 0) {
                $response["SUCCESS"] = count($ledgerEntries);
                $response["MESSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $ledgerEntries;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    private function auto_opening_add($id) {
        $arr = array();
        $arr["MASTER_ID"] = $id;
        $arr["MODULE_TYPE"] = "LEDGER OPENING";
        $arr["MODULE_ID"] = $id;
        $arr["LEDGER_ID_AC"] = $id;
        $arr["LONGDATE"] = 0;
        $arr["VOUCHER_GROUP"] = 1;
        $arr["VCH_TYPE"] = "OPP. BALANCE";
        $arr["VCH_NO"] = $id;
        $arr["PARTICULARS"] = "OPENING BALANCE";
        $arr["DEBIT"] = 0.00;
        $arr["CREDIT"] = 0.00;
        $arr["CRDR"] = "CR";
        $arr["BALANCE"] = 0.00;
        $arr["CREATE_ON"] = Dates::get_current_millis();
        $arr["CREATE_BY"] = $this->userId;

        $db = new DbCompanySave($this->database);
        $db->set_table(tableName::T_INV_VOUCHER)->set_columns($arr)->insert();
    }

    public function get_opening_by_ledger_id($ledger_id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], tableName::INV_VOUCHER_ITEM)
                    ->filter("( LEDGER_ID_AC = ? AND VOUCHER_GROUP = ? ) AND IS_ACTIVE = ?", [$ledger_id, 1, 1])
                    ->fetchRow();
            if ($row) {
                $response["SUCCESS"] = $row["ID"];
                $response["MESSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function update_opening_balance() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $data = array(
                "MASTER_ID" => $arr["LEDGER_ID"],
                "MODULE_TYPE" => "LEDGER OPENING",
                "MODULE_ID" => $arr["LEDGER_ID"],
                "LONGDATE" => 0,
                "LEDGER_ID_AC" => $arr["LEDGER_ID"],
                "VOUCHER_GROUP" => 1,
                "VCH_TYPE" => "OPP. BALANCE",
                "VCH_NO" => $arr["LEDGER_ID"],
                "PARTICULARS" => "OPENING BALANCE",
                "DEBIT" => $arr["DEBIT"],
                "CREDIT" => $arr["CREDIT"],
                "CRDR" => $arr["CRDR"]
            );
            if ($arr["CRDR"] === "CR") {
                $data["BALANCE"] = $arr["CREDIT"] * -1;
            }

            if ($arr["CRDR"] === "DR") {
                $data["BALANCE"] = $arr["DEBIT"];
            }
            $db = new DbCompanySave($this->database);
            $save = 0;
            if ($arr["ID"] > 0) {
                $save = $db->set_table(tableName::INV_VOUCHER_ITEM)->set_columns($data)->update(["ID" => $arr["ID"]]);
            } else {
                $save = $db->set_table(tableName::INV_VOUCHER_ITEM)->set_columns($data)->insert();
            }
            if ($save > 0) {
                $response["SUCCESS"] = $save;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function get_aging_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $response["SUMMARY"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);

            // Defaults
            $groupId = isset($arr["GROUP_ID"]) ? intval($arr["GROUP_ID"]) : 25; // Default to Sundry Debtors
            $asOfDateVal = isset($arr["AS_OF_DATE"]) ? $arr["AS_OF_DATE"] : date('Y-m-d');
            $asOfDateMillis = Dates::get_last_millis($asOfDateVal);

            // Calculate Day Intervals in Millis
            // 1 Day = 86400s (Since system uses Seconds despite 'Millis' name)
            $dayMillis = 86400;

            $db = new DbCompanyLoader($this->database);

            // Query Outstanding Bills
            // Logic: Fetch items that are 'New Ref' or 'Opening Balance' AND have REF_BALANCE_TOTAL != 0
            // Also filter by specific Group (Debtors or Creditors)
            // Note: We join LEDGER_MASTER to check the GROUP_ID

            $cols = [
                "V.ID",
                "V.LONGDATE",
                "V.REF_DUE_DATE",
                "V.VCH_NO",
                "V.REF_TYPE",
                "V.REF_BALANCE_TOTAL",
                "V.LEDGER_ID_AC",
                "L.LEDGER_NAME",
                "L.LEDGER_ALIAS",
                "L.PHONE_NO",
                "L.CHILD_GROUP_ID"
            ];

            $rows = $db->select($cols, tableName::T_INV_VOUCHER . " V")
                    ->innerJoin(tableName::T_LEDGER_MASTER . " L", "L.ID", "V.LEDGER_ID_AC")
                    ->filter("L.CHILD_GROUP_ID = ? AND V.REF_BALANCE_TOTAL != 0 AND (V.REF_TYPE = 'New Ref' OR V.REF_TYPE = 'Opening Balance') AND V.IS_ACTIVE = ?", [$groupId, 1])
                    ->fetchAll();

            // Process rows for bucketing
            $totals = [
                "TOTAL_DUE" => 0,
                "NOT_DUE" => 0,
                "DAYS_0_30" => 0,
                "DAYS_30_60" => 0,
                "DAYS_60_90" => 0,
                "DAYS_90_PLUS" => 0
            ];

            $ledgerMap = [];

            foreach ($rows as $row) {
                $ledgerId = $row['LEDGER_ID_AC'];
                $amount = floatval($row['REF_BALANCE_TOTAL']);

                // Safety check: Fix negative zeros or tiny floating point errors
                if (abs($amount) < 0.01)
                    continue;

                // Determine Due Date
                // If REF_DUE_DATE is 0 or null, use Transaction Date (LONGDATE)
                $dueDate = ($row['REF_DUE_DATE'] && $row['REF_DUE_DATE'] > 0) ? $row['REF_DUE_DATE'] : $row['LONGDATE'];

                // Calculate Age in Days
                // Age = AsOfDate - DueDate
                $diffMillis = $asOfDateMillis - $dueDate;
                $daysOverdue = floor($diffMillis / $dayMillis);

                // Initialize Ledger Entry if not exists
                if (!isset($ledgerMap[$ledgerId])) {
                    $ledgerMap[$ledgerId] = [
                        "LEDGER_ID" => $ledgerId,
                        "LEDGER_NAME" => $row['LEDGER_NAME'],
                        "PHONE" => $row['PHONE_NO'],
                        "TOTAL_DUE" => 0,
                        "NOT_DUE" => 0,
                        "DAYS_0_30" => 0,
                        "DAYS_30_60" => 0,
                        "DAYS_60_90" => 0,
                        "DAYS_90_PLUS" => 0
                    ];
                }

                // Accumulate Amounts (Absolute value)
                $absAmount = abs($amount);

                $ledgerMap[$ledgerId]["TOTAL_DUE"] += $absAmount;
                $totals["TOTAL_DUE"] += $absAmount;

                if ($daysOverdue < 0) {
                    $ledgerMap[$ledgerId]["NOT_DUE"] += $absAmount;
                    $totals["NOT_DUE"] += $absAmount;
                } elseif ($daysOverdue <= 30) {
                    $ledgerMap[$ledgerId]["DAYS_0_30"] += $absAmount;
                    $totals["DAYS_0_30"] += $absAmount;
                } elseif ($daysOverdue <= 60) {
                    $ledgerMap[$ledgerId]["DAYS_30_60"] += $absAmount;
                    $totals["DAYS_30_60"] += $absAmount;
                } elseif ($daysOverdue <= 90) {
                    $ledgerMap[$ledgerId]["DAYS_60_90"] += $absAmount;
                    $totals["DAYS_60_90"] += $absAmount;
                } else {
                    $ledgerMap[$ledgerId]["DAYS_90_PLUS"] += $absAmount;
                    $totals["DAYS_90_PLUS"] += $absAmount;
                }
            }

            // Convert Map to List
            $response["RS"] = array_values($ledgerMap);
            $response["SUMMARY"] = $totals;
            $response["SUCCESS"] = count($ledgerMap);
            $response["MESSAGE"] = "TXN_SUCCESS";
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function get_outstanding_bills($ledgerId = 0) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase(); // Use database from auth
        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []);

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $ledgerId = isset($arr['LEDGER_ID']) ? intval($arr['LEDGER_ID']) : $ledgerId;
            $asOfDateVal = isset($arr['AS_OF_DATE']) ? $arr['AS_OF_DATE'] : date('Y-m-d');
            $asOfDateMillis = Dates::get_last_millis($asOfDateVal);
            $dayMillis = 86400;

            if ($ledgerId > 0) {
                $db = new DbCompanyLoader($this->database);

                $cols = [
                    "V.ID",
                    "V.VCH_NO",
                    "V.LONGDATE",
                    "V.REF_DUE_DATE",
                    "V.REF_TYPE",
                    "V.PARTICULARS",
                    "V.REF_BALANCE_TOTAL"
                ];

                $bills = $db->select($cols, tableName::T_INV_VOUCHER . " V")
                        ->filter("V.LEDGER_ID_AC = ? AND V.REF_BALANCE_TOTAL != 0 AND (V.REF_TYPE = 'New Ref' OR V.REF_TYPE = 'Advance' OR V.REF_TYPE = 'Opening Balance') AND IS_ACTIVE = ? ", [$ledgerId, 1])
                        ->order("V.REF_DUE_DATE", "ASC")
                        ->fetchAll();

                foreach ($bills as &$bill) {
                    $dueDateVal = $bill['REF_DUE_DATE'];
                    if (!is_numeric($dueDateVal) && !empty($dueDateVal)) {
                        $dueDateVal = Dates::get_last_millis($dueDateVal);
                    }
                    $dueDate = ($dueDateVal > 0) ? $dueDateVal : $bill['LONGDATE'];
                    $diffMillis = $asOfDateMillis - $dueDate;
                    $bill['DAYS_OVERDUE'] = floor($diffMillis / $dayMillis);
                    $bill['IS_OVERDUE'] = $bill['DAYS_OVERDUE'] > 0;
                }

                $response["SUCCESS"] = count($bills);
                $response["MESSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $bills;
            } else {
                $response["MESSAGE"] = "INVALID_LEDGER_ID";
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function get_group_summary() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $groupIds = isset($arr['GROUP_IDS']) ? $arr['GROUP_IDS'] : array();
            $startDate = isset($arr['START_DATE']) ? Dates::get_first_millis($arr['START_DATE']) : 0;
            $endDate = isset($arr['END_DATE']) ? Dates::get_last_millis($arr['END_DATE']) : Dates::get_last_millis(date('Y-m-d'));

            if (empty($groupIds)) {
                $response["MESSAGE"] = "NO_GROUPS_SELECTED";
                echo json_encode($response);
                return;
            }

            $db = new DbCompanyLoader($this->database);

            // 1. Get Group Names for labels
            $ids_placeholder = implode(',', array_fill(0, count($groupIds), '?'));
            $groupList = $db->select(["GROUP_NAME"], tableName::T_LEDGER_GROUP)
                    ->filter("ID IN ($ids_placeholder)", $groupIds)
                    ->fetchAll();

            $groupNames = array();
            foreach ($groupList as $g) {
                $groupNames[] = $g['GROUP_NAME'];
            }

            // 2. Fetch all ledgers in these groups
            $ledgers = $db->select([
                        "ID", "UUID", "LEDGER_NAME", "LEDGER_ALIAS", "CHILD_GROUP_NAME"
                            ], tableName::V_LEDGER_LIST)
                    ->filter("( CHILD_GROUP_ID IN ($ids_placeholder) OR PARENT_GROUP_ID IN ($ids_placeholder) ) ", array_merge($groupIds, $groupIds))
                    ->fetchAll();

            $rows = array();
            $totalOpening = 0;
            $totalDebit = 0;
            $totalCredit = 0;

            foreach ($ledgers as $ledger) {
                $ledgerId = $ledger['ID'];

                // Opening Balance
                $opening = $db->select([
                            "COALESCE(SUM(DEBIT), 0) AS OPENING_DR",
                            "COALESCE(SUM(CREDIT), 0) AS OPENING_CR"
                                ], tableName::V_LEDGER_ACCOUNT)
                        ->filter("LEDGER_ID_AC = ? AND LONGDATE < ? ", [$ledgerId, $startDate])
                        ->fetchRow();

                // Transactions
                $period = $db->select([
                            "COALESCE(SUM(DEBIT), 0) AS PERIOD_DR",
                            "COALESCE(SUM(CREDIT), 0) AS PERIOD_CR"
                                ], tableName::V_LEDGER_ACCOUNT)
                        ->filter("LEDGER_ID_AC = ? AND LONGDATE >= ? AND LONGDATE <= ? ", [$ledgerId, $startDate, $endDate])
                        ->fetchRow();

                $opDr = isset($opening['OPENING_DR']) ? floatval($opening['OPENING_DR']) : 0;
                $opCr = isset($opening['OPENING_CR']) ? floatval($opening['OPENING_CR']) : 0;
                $pDr = isset($period['PERIOD_DR']) ? floatval($period['PERIOD_DR']) : 0;
                $pCr = isset($period['PERIOD_CR']) ? floatval($period['PERIOD_CR']) : 0;

                $openingBal = $opDr - $opCr;
                $closingBal = $openingBal + $pDr - $pCr;

                if ($openingBal == 0 && $pDr == 0 && $pCr == 0)
                    continue;

                $ledger['OPENING'] = $openingBal;
                $ledger['DEBIT'] = $pDr;
                $ledger['CREDIT'] = $pCr;
                $ledger['CLOSING'] = $closingBal;

                $totalOpening += $openingBal;
                $totalDebit += $pDr;
                $totalCredit += $pCr;

                $rows[] = $ledger;
            }

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
            $response["GROUP_NAME"] = implode(', ', $groupNames);
            $response["SUMMARY"] = array(
                "TOTAL_OPENING" => $totalOpening,
                "TOTAL_DEBIT" => $totalDebit,
                "TOTAL_CREDIT" => $totalCredit,
                "TOTAL_CLOSING" => $totalOpening + $totalDebit - $totalCredit
            );
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function group_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_LEDGER_GROUP)->where(["IS_ACTIVE" => 1])->fetchAll();
            if (count($rows)) {
                $response["SUCCESS"] = count($rows);
                $response["MESSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function get_adjusted_trial_balance() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []);

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $startDate = isset($arr['START_DATE']) ? Dates::get_first_millis($arr['START_DATE']) : 0;
            $endDate = isset($arr['END_DATE']) ? Dates::get_last_millis($arr['END_DATE']) : Dates::get_last_millis(date('Y-m-d'));

            $db = new DbCompanyLoader($this->database);

            $allLedgers = $db->select([
                        "ID", "LEDGER_NAME", "CHILD_GROUP_NAME", "NATURE"
                            ], tableName::V_LEDGER_LIST)->fetchAll();

            $unadjustedRows = $db->select([
                        "LEDGER_ID_AC",
                        "SUM(DEBIT) AS DR",
                        "SUM(CREDIT) AS CR"
                            ], tableName::V_LEDGER_ACCOUNT)
                    ->filter("LONGDATE <= ? AND VCH_TYPE != 'JOURNAL' AND IS_ACTIVE = 1", [$endDate])
                    ->groupBy("LEDGER_ID_AC")
                    ->fetchAll();

            $adjustmentRows = $db->select([
                        "LEDGER_ID_AC",
                        "SUM(DEBIT) AS ADJ_DR",
                        "SUM(CREDIT) AS ADJ_CR"
                            ], tableName::V_LEDGER_ACCOUNT)
                    ->filter("LONGDATE >= ? AND LONGDATE <= ? AND VCH_TYPE = 'JOURNAL' AND IS_ACTIVE = 1", [$startDate, $endDate])
                    ->groupBy("LEDGER_ID_AC")
                    ->fetchAll();

            $unadjustedMap = [];
            foreach ($unadjustedRows as $r) {
                $unadjustedMap[$r['LEDGER_ID_AC']] = $r;
            }

            $adjustmentMap = [];
            foreach ($adjustmentRows as $r) {
                $adjustmentMap[$r['LEDGER_ID_AC']] = $r;
            }

            $final = [];
            foreach ($allLedgers as $l) {
                $lid = $l['ID'];
                $unadj = isset($unadjustedMap[$lid]) ? $unadjustedMap[$lid] : ['DR' => 0, 'CR' => 0];
                $adj = isset($adjustmentMap[$lid]) ? $adjustmentMap[$lid] : ['ADJ_DR' => 0, 'ADJ_CR' => 0];

                $unadjDr = floatval($unadj['DR']);
                $unadjCr = floatval($unadj['CR']);
                $adjDr = floatval($adj['ADJ_DR']);
                $adjCr = floatval($adj['ADJ_CR']);

                $unadjNet = $unadjDr - $unadjCr;
                $finalNet = $unadjNet + $adjDr - $adjCr;

                if ($unadjDr == 0 && $unadjCr == 0 && $adjDr == 0 && $adjCr == 0)
                    continue;

                $final[] = [
                    "ID" => $lid,
                    "NAME" => $l['LEDGER_NAME'],
                    "GROUP" => $l['CHILD_GROUP_NAME'],
                    "UNADJ_DR" => $unadjNet > 0 ? $unadjNet : 0,
                    "UNADJ_CR" => $unadjNet < 0 ? abs($unadjNet) : 0,
                    "ADJ_DR" => $adjDr,
                    "ADJ_CR" => $adjCr,
                    "FINAL_DR" => $finalNet > 0 ? $finalNet : 0,
                    "FINAL_CR" => $finalNet < 0 ? abs($finalNet) : 0
                ];
            }

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $final;
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function send_reminder() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED");

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $ledgerId = isset($arr['LEDGER_ID']) ? intval($arr['LEDGER_ID']) : 0;

            if ($ledgerId > 0) {
                $db = new DbCompanyLoader($this->database);
                $ledger = $db->select(["LEDGER_NAME", "EMAIL"], tableName::T_LEDGER_MASTER)->where(["ID" => $ledgerId])->fetchRow();
                $company = $db->select(["COMPANY_NAME"], tableName::T_COMPANY)->fetchRow();

                if (!$ledger || empty($ledger['EMAIL'])) {
                    $response["MESSAGE"] = "LEDGER_EMAIL_NOT_FOUND";
                    echo json_encode($response);
                    return;
                }

                $bills = $db->select(["VCH_NO", "LONGDATE", "REF_BALANCE_TOTAL"], tableName::T_INV_VOUCHER)
                        ->filter("LEDGER_ID_AC = ? AND REF_BALANCE_TOTAL != 0 AND (REF_TYPE = 'New Ref' OR REF_TYPE = 'Opening Balance') AND IS_ACTIVE = ?", [$ledgerId, 1])
                        ->fetchAll();

                if (empty($bills)) {
                    $response["MESSAGE"] = "NO_OUTSTANDING_BILLS";
                    echo json_encode($response);
                    return;
                }

                $totalDue = 0;
                foreach ($bills as $b) {
                    $totalDue += abs(floatval($b['REF_BALANCE_TOTAL']));
                }

                $mailer = new EmailApi();
                $subject = "Payment Reminder: " . $company['COMPANY_NAME'];
                $html = EmailApi::getReminderTemplate($company['COMPANY_NAME'], $ledger['LEDGER_NAME'], $totalDue, $bills);

                if ($mailer->setTo($ledger['EMAIL'])->setSubject($subject)->setMessage($html)->send()) {
                    $response["SUCCESS"] = 1;
                    $response["MESSAGE"] = "REMINDER_SENT_SUCCESS";
                } else {
                    $response["MESSAGE"] = "MAIL_SERVER_ERROR";
                }
            } else {
                $response["MESSAGE"] = "INVALID_LEDGER_ID";
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function delete() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if ($auth->authCompany()) {
            $id = filter_input(INPUT_POST, 'ID');
            if ($id) {
                // Check for transactions first?
                // For now, attempted delete.
                $db = new DbCompanySave($auth->getDatabase());
                try {
                    $res = $db->set_table(tableName::T_LEDGER_MASTER)->delete(["ID" => $id]);
                    echo json_encode(["SUCCESS" => 1, "MESSAGE" => "Ledger Deleted Successfully"]);
                } catch (Exception $e) {
                    echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Failed to delete. Likely has transactions."]);
                }
            } else {
                echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Invalid ID"]);
            }
        } else
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
    }

    public function update_credit_limit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        if ($isAuth) {
            $id = filter_input(INPUT_POST, 'ID');
            $limit = filter_input(INPUT_POST, 'CREDIT_LIMIT');
            if ($id) {
                $db = new DbCompanySave($this->database);
                $res = $db->set_table(tableName::T_LEDGER_MASTER)
                        ->set_columns(["CREDIT_LIMIT" => $limit])
                        ->update(["ID" => $id]);
                echo json_encode(["SUCCESS" => $res, "MESSAGE" => $res ? "Credit Limit Updated" : "Update Failed"]);
            } else
                echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Invalid Data"]);
        } else
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
    }

    public function save_cost_center() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED");

        if ($isAuth) {
            $db = new DbCompanySave($this->database);
            $arr = filter_input_array(INPUT_POST);
            $id = intval($arr['ID']);
            $data = ["NAME" => $arr['NAME'], "CODE" => isset($arr['CODE']) ? $arr['CODE'] : ""];

            if ($id > 0) {
                $res = $db->set_table(tableName::COST_CENTER_MASTER)->set_columns($data)->update(["ID" => $id]);
                if ($res) {
                    $response["SUCCESS"] = 1;
                    $response["MESSAGE"] = "Updated Successfully";
                }
            } else {
                $data["IS_ACTIVE"] = 1;
                $res = $db->set_table(tableName::COST_CENTER_MASTER)->set_columns($data)->insert();
                if ($res) {
                    $response["SUCCESS"] = 1;
                    $response["MESSAGE"] = "Created Successfully";
                }
            }
        }
        echo json_encode($response);
    }

    public function get_cost_centers_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $auth->authCompany();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select(["*"], tableName::COST_CENTER_MASTER)->filter("IS_ACTIVE = ?", [1])->fetchAll();


            echo json_encode(["SUCCESS" => 1, "RS" => $rows]);
        } else
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
    }

    public function delete_cost_center() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if ($isAuth) {
            $id = filter_input(INPUT_POST, 'ID');
            $db = new DbCompanySave($this->database);
            $res = $db->set_table(tableName::COST_CENTER_MASTER)->set_columns(["IS_ACTIVE" => 0])->update(["ID" => $id]);
            echo json_encode(["SUCCESS" => $res ? 1 : 0]);
        } else
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
    }

    public function get_cc_report_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $ccId = filter_input(INPUT_POST, 'COST_CENTER_ID');
            $start = Dates::get_first_millis(filter_input(INPUT_POST, 'START_DATE'));
            $end = Dates::get_last_millis(filter_input(INPUT_POST, 'END_DATE'));

            $rows = $db->select(["*"], tableName::T_INV_VOUCHER)
                    ->filter("COST_CENTER_ID = ? AND LONGDATE >= ? AND LONGDATE <= ? AND IS_ACTIVE = 1", [$ccId, $start, $end])
                    ->order("LONGDATE", "ASC")
                    ->fetchAll();

            if (count($rows) > 0) {
                $db2 = new DbCompanyLoader($this->database);
                $ledgers = $db2->select(["ID", "LEDGER_NAME"], tableName::T_LEDGER_MASTER)->fetchAll();
                $lMap = [];
                foreach ($ledgers as $l)
                    $lMap[$l['ID']] = $l['LEDGER_NAME'];

                foreach ($rows as &$r) {
                    $r['LEDGER_NAME'] = isset($lMap[$r['LEDGER_ID_AC']]) ? $lMap[$r['LEDGER_ID_AC']] : "Unknown";
                    $r['DATE_STR'] = date("d-m-Y", $r['LONGDATE']);
                }
            }
            echo json_encode(["SUCCESS" => 1, "RS" => $rows]);
        } else
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
    }

    public function get_cc_summary_data() {
        Session::apiHeader();
        $auth = new OpenAuth();

        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $start = Dates::get_first_millis(filter_input(INPUT_POST, 'START_DATE'));
            $end = Dates::get_last_millis(filter_input(INPUT_POST, 'END_DATE'));

            // Get All Active Cost Centers
            $ccs = $db->select(["ID", "NAME"], tableName::COST_CENTER_MASTER)->filter("IS_ACTIVE = ?", [1])->fetchAll();

            $summary = [];
            $dbSum = new DbCompanyLoader($this->database);

            foreach ($ccs as $cc) {
                $sums = $dbSum->select(["SUM(DEBIT) as DR", "SUM(CREDIT) as CR", "COUNT(ID) as CNT"], tableName::T_INV_VOUCHER)
                        ->filter("COST_CENTER_ID = ? AND LONGDATE >= ? AND LONGDATE <= ? AND IS_ACTIVE = 1", [$cc['ID'], $start, $end])
                        ->fetchRow();

                if ($sums) {
                    $sums = array_change_key_case($sums, CASE_UPPER);
                    $dr = isset($sums['DR']) ? floatval($sums['DR']) : 0;
                    $cr = isset($sums['CR']) ? floatval($sums['CR']) : 0;
                    $cnt = isset($sums['CNT']) ? intval($sums['CNT']) : 0;
                } else {
                    $dr = 0;
                    $cr = 0;
                    $cnt = 0;
                }

                if ($dr == 0 && $cr == 0)
                    continue;

                $summary[] = [
                    "ID" => $cc['ID'],
                    "NAME" => $cc['NAME'],
                    "EXPENSE" => $dr,
                    "INCOME" => $cr,
                    "PROFIT" => $cr - $dr,
                    "CNT" => $cnt
                ];
            }

            echo json_encode(["SUCCESS" => 1, "RS" => $summary]);
        }
    }

    public function import_csv() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];

        if ($isAuth) {
            if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] == 0) {
                $file = $_FILES['import_file']['tmp_name'];
                $handle = fopen($file, "r");
                if ($handle) {
                    $db = new DbCompanyLoader($this->database);

                    // Cache Groups
                    $groups = $db->select(["ID", "GROUP_NAME"], tableName::T_LEDGER_GROUP)->fetchAll();
                    $groupMap = [];
                    foreach ($groups as $g) {
                        $groupMap[strtoupper(trim($g['GROUP_NAME']))] = $g['ID'];
                    }

                    // Cache existing Ledgers to avoid duplicates
                    $existingLedgers = $db->select(["LEDGER_NAME"], tableName::T_LEDGER_MASTER)->fetchAll();
                    $existingMap = [];
                    foreach ($existingLedgers as $l) {
                        $existingMap[strtoupper(trim($l['LEDGER_NAME']))] = true;
                    }

                    $row = 0;
                    $successCount = 0;
                    $errors = [];

                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        $row++;
                        if ($row == 1)
                            continue; // Skip Header



                            
// Columns: 0:Name, 1:Alias, 2:Group, 3:OpBal, 4:CrDr, 5:Phone, 6:Email, 7:Address, 8:City, 9:State, 10:Zip, 11:GSTN, 12:PAN, 13:CreditLimit
                        $name = trim($data[0]);
                        if (empty($name))
                            continue;

                        if (isset($existingMap[strtoupper($name)])) {
                            // $errors[] = "Row $row: Ledger '$name' already exists.";
                            continue;
                        }

                        $groupName = strtoupper(trim($data[2]));
                        $groupId = isset($groupMap[$groupName]) ? $groupMap[$groupName] : 0;

                        if ($groupId == 0) {
                            $errors[] = "Row $row: Group '$groupName' not found.";
                            continue;
                        }

                        $opBal = floatval($data[3]);
                        $crdr = strtoupper(trim($data[4]));
                        if (!in_array($crdr, ['DR', 'CR']))
                            $crdr = 'DR'; // Default

                        $saveData = [
                            "LEDGER_NAME" => $name,
                            "LEDGER_ALIAS" => trim($data[1]),
                            "CHILD_GROUP_ID" => $groupId,
                            "PHONE_NO" => trim($data[5]),
                            "EMAIL" => trim($data[6]),
                            "ADDRESS" => trim($data[7]),
                            "CITY" => trim($data[8]),
                            "STATE" => trim($data[9]),
                            "ZIP" => trim($data[10]),
                            "GSTN" => trim($data[11]),
                            "PAN_IT_NO" => trim($data[12]),
                            "CREDIT_LIMIT" => floatval($data[13]),
                            "OPENING_BALANCE" => ($crdr == 'CR' ? -1 * $opBal : $opBal),
                            "IS_ACTIVE" => 1,
                            "CREATE_ON" => Dates::get_current_millis(),
                            "CREATE_BY" => $this->userId
                        ];

                        // Insert
                        $dbSave = new DbCompanySave($this->database);
                        $newId = $dbSave->set_table(tableName::T_LEDGER_MASTER)->set_columns($saveData)->insert();

                        if ($newId > 0) {
                            $successCount++;
                            // Create Opening Balance Entry
                            if ($opBal > 0) {
                                $this->create_update_opening([
                                    "ID" => $newId,
                                    "OPENING_BALANCE" => $opBal,
                                    "CRDR" => $crdr
                                ]);
                            }
                        } else {
                            $errors[] = "Row $row: Failed to insert ledger '$name'.";
                        }
                    }
                    fclose($handle);

                    if ($successCount > 0) {
                        $response["SUCCESS"] = $successCount;
                        $response["MESSAGE"] = "Successfully imported $successCount ledgers.";
                        if (count($errors) > 0) {
                            $response["MESSAGE"] .= " Some rows failed.";
                        }
                    } else {
                        $response["MESSAGE"] = "No ledgers imported. " . (empty($errors) ? "" : "Errors: " . implode(", ", $errors));
                    }
                } else {
                    $response["MESSAGE"] = "Failed to open file.";
                }
            } else {
                $response["MESSAGE"] = "Invalid file upload.";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
