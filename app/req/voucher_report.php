<?php

class voucher_report extends Controller {
    const SUM_ISSUED_QTY = "COALESCE(SUM(CASE WHEN QNTY_SHIPPED > 0 THEN QNTY_SHIPPED ELSE QNTY_BILLED END), 0)";
    private function applyGodownFilter($query, $godownId = 0) {
        if (!settings::isGodownEnabled()) {
            $query->filter("GODOWN_ID = ?", [1]);
        } else if ($godownId > 0) {
            $query->filter("GODOWN_ID = ?", [$godownId]);
        } else {
            try {
                $uId = Session::is_login() ? Session::getUserId() : 0;
                if ($uId > 0 && class_exists('Session') && !Session::isAdmin()) {
                    $locs = Session::LocationList($uId);
                    if (!empty($locs)) {
                        $allowedGids = array_map('intval', array_column($locs, 'ID'));
                        if (!empty($allowedGids)) {
                            $placeholders = implode(',', array_fill(0, count($allowedGids), '?'));
                            $query->filter("GODOWN_ID IN ($placeholders)", $allowedGids);
                        }
                    }
                }
            } catch (\Exception $e) {}
        }
        return $query;
    }


    private $database = NULL;

    public function index() {
        
    }

    public function datewise_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $this->ensure_recurring_schema($database);
            $arr = filter_input_array(INPUT_POST);
            $formDate = Dates::get_first_millis($arr["START_DATE"]);
            $toDate = Dates::get_last_millis($arr["END_DATE"]);

            $godownId = isset($arr["GODOWN_ID"]) ? intval($arr["GODOWN_ID"]) : 0;
            $db = new DbCompanyLoader($database);

            $query = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$formDate, $toDate, $arr["VCH_TYPE"], 1]);
            $this->applyGodownFilter($query, $godownId);
            $rows = $query->order("SL_NO", "DESC")->fetchAll();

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

    public function item_summary() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $startDate = Dates::get_first_millis($arr["START_DATE"]);
            $endDate = Dates::get_last_millis($arr["END_DATE"]);
            $vch_type = $arr["VCH_TYPE"];
            $io_type = $arr["IO"];
            $godownId = isset($arr["GODOWN_ID"]) ? intval($arr["GODOWN_ID"]) : 0;
            $db = new DbCompanyLoader($database);
            $query = $db->select(["VCH_TYPE",
                        "ITEM_ID",
                        "ITEM_NAME",
                        "PRICING_ID",
                        "PACKING",
                        "UNIT",
                        "ALT_UNIT",
                        "UNIT_CONVERSION",
                        "MRP",
                        "PRICE",
                        "TAX_PERCENTAGE",
                        "PRICE_INCL_TAX",
                        "PRICE_EXCL_TAX",
                        "COST",
                        "COST_INCL_TAX",
                        "COST_EXCL_TAX",
                        "COUNT(ID) AS INVOICE_COUNT",
                        self::SUM_ISSUED_QTY . " AS QNTY_BILLED",
                        "COALESCE(SUM(QNTY_BILLED), 0) AS BILL_QTY",
                        "COALESCE(SUM(QNTY_UNBILLED), 0) AS FREE_QTY",
                        self::SUM_ISSUED_QTY . " AS ISSUED_QTY",
                        "COALESCE(SUM(BILLED_AMOUNT),0) AS BILLED_AMOUNT",
                        "COALESCE(SUM(BILLED_AMOUNT_INCL_TAX),0) AS BILLED_AMOUNT_INCL_TAX",
                        "COALESCE(SUM(BILLED_AMOUNT_EXCL_TAX),0) AS BILLED_AMOUNT_EXCL_TAX",
                        "COALESCE(SUM(TOTAL_TREAD_DISC),0) AS TOTAL_TREAD_DISC",
                        "COALESCE(SUM(TOTAL_TREAD_DISC_INCL_TAX),0) AS TOTAL_TREAD_DISC_INCL_TAX",
                        "COALESCE(SUM(TOTAL_TREAD_DISC_EXCL_TAX),0) AS TOTAL_TREAD_DISC_EXCL_TAX",
                        "COALESCE(SUM(TOTAL_CASH_DISC),0) AS TOTAL_CASH_DISC",
                        "COALESCE(SUM(TOTAL_CASH_DISC_INCL_TAX),0) AS TOTAL_CASH_DISC_INCL_TAX",
                        "COALESCE(SUM(TOTAL_CASH_DISC_EXCL_TAX),0) AS TOTAL_CASH_DISC_EXCL_TAX",
                        "COALESCE(SUM(TOTAL_DISC_AMOUNT),0) AS TOTAL_DISC_AMOUNT",
                        "COALESCE(SUM(ITEM_TOTAL),0) AS ITEM_TOTAL",
                        "COALESCE(SUM(ITEM_TOTAL_INCL_TAX),0) AS ITEM_TOTAL_INCL_TAX",
                        "COALESCE(SUM(ITEM_TOTAL_EXCL_TAX),0) AS ITEM_TOTAL_EXCL_TAX",
                        "COALESCE(SUM(TOTAL_TAX_AMOUNT),0) AS TOTAL_TAX_AMOUNT",
                        "COALESCE(SUM(TOTAL_AMOUNT),0) AS TOTAL_AMOUNT",
                        "COALESCE(SUM(TOTAL_AMOUNT_INCL_TAX),0) AS TOTAL_AMOUNT_INCL_TAX",
                        "COALESCE(SUM(TOTAL_AMOUNT_EXCL_TAX),0) AS TOTAL_AMOUNT_EXCL_TAX"
                            ], tableName::T_INV_VOUCHER)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IO_TYPE = ? AND IS_ACTIVE = ?)", [$startDate, $endDate, $vch_type, $io_type, 1]);
            $this->applyGodownFilter($query, $godownId);
            $rows = $query->groupBy("PRICING_ID")->fetchAll();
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

    public function item_wise_invoice_summary() {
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
            $startDate = Dates::get_first_millis($arr["START_DATE"]);
            $endDate = Dates::get_last_millis($arr["END_DATE"]);

            $godownId = isset($arr["GODOWN_ID"]) ? intval($arr["GODOWN_ID"]) : 0;
            $db = new DbCompanyLoader($this->database);
            $query = $db->select([" * "], tableName::V_INV_VOUCHER_ITEM)
                    ->filter("( VCH_TYPE = ? AND PRICING_ID = ? ) AND ( LONGDATE >= ? AND LONGDATE <= ? ) AND IS_ACTIVE = ?", [$arr["VCH_TYPE"], $arr["PRICING_ID"], $startDate, $endDate, 1]);
            $this->applyGodownFilter($query, $godownId);
            $rows = $query->fetchAll();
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

    public function party_summary() {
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
            $startDate = Dates::get_first_millis($arr["START_DATE"]);
            $endDate = Dates::get_last_millis($arr["END_DATE"]);

            $godownId = isset($arr["GODOWN_ID"]) ? intval($arr["GODOWN_ID"]) : 0;
            $db = new DbCompanyLoader($this->database);
            $query = $db->select(["LEDGER_ID",
                        "LEDGER_NAME",
                        "COUNT(ID) AS ID",
                        "SUM(ITEM_COUNT) AS ITEM_COUNT",
                        "SUM(SUM_TREAD_DISCOUNT_EXCL_TAX) AS SUM_TREAD_DISCOUNT_EXCL_TAX",
                        "SUM(CASH_DISC_AMOUNT) AS CASH_DISC_AMOUNT",
                        "SUM(TAXABLE_VALUE) AS TAXABLE_VALUE",
                        "SUM(TAX_AMOUNT) AS TAX_AMOUNT",
                        "SUM(TOTAL_AMOUNT) AS TOTAL_AMOUNT",
                        "SUM(EXTRA_CHARGE) AS EXTRA_CHARGE",
                        "SUM(ADJUSTMENT) AS ADJUSTMENT",
                        "SUM(GRAND_TOTAL) AS GRAND_TOTAL"], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( VCH_TYPE = ? AND IS_ACTIVE = ? ) AND (LONGDATE >= ? AND LONGDATE <= ? )", [$arr["VCH_TYPE"], 1, $startDate, $endDate]);
            $this->applyGodownFilter($query, $godownId);
            $rows = $query->groupBy("LEDGER_ID")->fetchAll();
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

    public function ml_summary($vchType, $form_date, $to_date) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $formDate = Dates::get_first_millis($form_date);
        $toDate = Dates::get_last_millis($to_date);
        $arr = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($database);
            $rows = $db->select(["ITEM_GROUP_ID", "ITEM_GROUP_NAME", "PACKING", "COALESCE(SUM(CASE WHEN QNTY_SHIPPED > 0 THEN QNTY_SHIPPED ELSE QNTY_BILLED END),0) AS QNTY_BILLED"], tableName::V_INV_VOUCHER)
                    ->filter(" VCH_TYPE = ? AND (LONGDATE >= ? AND LONGDATE <= ? )", [$vchType, $formDate, $toDate])
                    ->groupBy("PACKING, ITEM_GROUP_ID")
                    ->fetchAll();

            $db1 = new DbCompanyLoader($database);
            $packings = $db1->select(["PACKING"], tableName::V_INV_VOUCHER)
                    ->filter(" VCH_TYPE = ? AND (LONGDATE >= ? AND LONGDATE <= ? )", [$vchType, $formDate, $toDate])
                    ->groupBy("PACKING")
                    ->fetchAll();

            $grps = Session::Group_list();

            foreach ($packings as $packing) {
                $pkgs = $packing["PACKING"];
                $packingData = array();
                $packingData["PACKING"] = $pkgs;

                foreach ($grps as $grp) {
                    $packingData[$grp["GROUP_NAME"]] = 0;
                    foreach ($rows as $row) {
                        if ($pkgs == $row["PACKING"]) {
                            if ($grp["ID"] == $row["ITEM_GROUP_ID"]) {
                                $packingData[$grp["GROUP_NAME"]] = $row["QNTY_BILLED"];
                            }
                        }
                    }
                }
                array_push($arr, $packingData);
            }
            if ($arr) {
                $response["SUCCESS"] = count($arr);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $arr;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function category_summary($vchType, $form_date, $to_date) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $formDate = Dates::get_first_millis($form_date);
        $toDate = Dates::get_last_millis($to_date);

        if ($isAuth) {
            $db = new DbCompanyLoader($database);
            $rows = $db->select(["ITEM_CATEGORY_ID", "ITEM_CATEGORY_NAME", "VCH_TYPE", "COALESCE(SUM(CASE WHEN QNTY_SHIPPED > 0 THEN QNTY_SHIPPED ELSE QNTY_BILLED END),0) AS QNTY_BILLED", "SUM(BILLED_AMOUNT) AS BILLED_AMOUNT", "SUM(DISC_AMOUNT) AS DISC_AMOUNT", "SUM(TAX_AMOUNT) AS TAX_AMOUNT", "SUM(TOTAL_AMOUNT) AS TOTAL_AMOUNT"], tableName::V_INV_VOUCHER)
                    ->filter("( VCH_TYPE = ? AND IS_ACTIVE = ? ) AND (LONGDATE >= ? AND LONGDATE <= ? )", [$vchType, 1, $formDate, $toDate])
                    ->groupBy("ITEM_CATEGORY_ID")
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

    public function itemwise_profit($vchType, $form_date, $to_date) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $formDate = Dates::get_first_millis($form_date);
        $toDate = Dates::get_last_millis($to_date);

        if ($isAuth) {
            $godownId = isset($arr["GODOWN_ID"]) ? intval($arr["GODOWN_ID"]) : 0;
            $db = new DbCompanyLoader($database);
            $query = $db->select(["VCH_TYPE", "ITEM_ID", "PRICING_ID", "NAME", "MRP", "PACKING", "SUB_UNIT_VALUE", "COALESCE(SUM(CASE WHEN QNTY_SHIPPED > 0 THEN QNTY_SHIPPED ELSE QNTY_BILLED END),0) AS QNTY_BILLED", "SUM(TOTAL_COST) AS TOTAL_COST", "SUM(TOTAL_AMOUNT) AS BILLED_AMOUNT", "SUM(TOTAL_AMOUNT)-SUM(TOTAL_COST) AS PROFIT"], tableName::V_INV_VOUCHER)
                    ->filter("( VCH_TYPE = ? AND IS_ACTIVE = ? ) AND ( LONGDATE >= ? AND LONGDATE <= ? )", [$vchType, 1, $formDate, $toDate])
                    ->groupBy("ITEM_ID")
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

    public function itemIOById() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $jsonData = file_get_contents("php://input");
        $arr = json_decode($jsonData, true);
        $id = $arr["INV_ID"];
        $formDate = Dates::get_first_millis($arr["FROM_DATE"]);
        $toDate = Dates::get_last_millis($arr["TO_DATE"]);

        if ($isAuth) {
            $db = new DbCompanyLoader($database);
            $rows = $db->select(["ID", "VCH_TYPE", "LONGDATE", "MASTER_ID", "VOUCHER_NO", "LEDGER_ID", "ITEM_ID", "IO_TYPE", "QNTY_BILLED", "BILLED_AMOUNT", "CATEGORY", "LEDGER_NAME"], tableName::V_INV_VOUCHER)
                    ->filter("( PRICING_ID = ? AND IS_ACTIVE = ? ) AND ( LONGDATE >= ? AND LONGDATE <= ? )", [$id, 1, $formDate, $toDate])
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

    public function getInvVch($invId, $data) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $formDate = Dates::get_first_millis($data);

        if ($isAuth) {
            $db = new DbCompanyLoader($database);
            $stocks = $db->select(["IO_TYPE", "COALESCE(SUM(CASE WHEN QNTY_SHIPPED > 0 THEN QNTY_SHIPPED ELSE QNTY_BILLED END),0) AS QNTY_BILLED"], tableName::V_INV_VOUCHER)
                    ->filter("( ITEM_ID = ? AND IS_ACTIVE = ? ) AND LONGDATE < ? ", [$invId, 1, $formDate])
                    ->groupBy("IO_TYPE")
                    ->fetchAll();

            if (count($stocks) > 0) {
                $response["SUCCESS"] = count($stocks);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $stocks;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function reconcile_stock($p_id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $db = new DbCompanyLoader($database);
            $row = $db->select([" * "], tableName::V_INVENTORY_MASTER)->where(["ID" => $p_id])->fetchRow();
            if ($row) {
                $arr = array();
                $arr["OPENING_STOCK"] = $row["OPENING_STOCK"];
                $arr["OPENING_VALUE"] = $row["OPENING_VALUE"];
                $arr["INWARD_STOCK"] = 0;
                $arr["INWARD_VALUE"] = 0;
                $arr["OUTWARD_STOCK"] = 0;
                $arr["OUTWARD_VALUE"] = 0;
                $arr["LOST_STOCK"] = 0;
                $arr["LOST_VALUE"] = 0;
                $arr["CLOSING_STOCK"] = 0;
                $arr["CLOSING_VALUE"] = 0;

                $db1 = new DbCompanyLoader($database);
                $io = $db1->select(["PRICING_ID", "IO_TYPE", "COALESCE(SUM(CASE WHEN QNTY_SHIPPED > 0 THEN QNTY_SHIPPED ELSE QNTY_BILLED END),0) AS QNTY_BILLED", "SUM(TOTAL_AMOUNT) AS TOTAL_AMOUNT"], tableName::T_INV_VOUCHER)
                        ->filter("PRICING_ID = ? AND IS_ACTIVE = ?", [$row["ID"], 1])
                        ->groupBy("IO_TYPE")
                        ->fetchAll();
                foreach ($io as $stock) {
                    if ($stock["IO_TYPE"] === "IN") {
                        $arr["INWARD_STOCK"] = $stock["QNTY_BILLED"];
                        $arr["INWARD_VALUE"] = $stock["TOTAL_AMOUNT"];
                    }
                    if ($stock["IO_TYPE"] === "O") {
                        $arr["OUTWARD_STOCK"] = $stock["QNTY_BILLED"];
                        $arr["OUTWARD_VALUE"] = $stock["TOTAL_AMOUNT"];
                    }
                    if ($stock["IO_TYPE"] === "TL") {
                        $arr["LOST_STOCK"] = $stock["QNTY_BILLED"];
                        $arr["LOST_VALUE"] = $stock["TOTAL_AMOUNT"];
                    }
                }
                $arr["CLOSING_STOCK"] = $arr["OPENING_STOCK"] + $arr["INWARD_STOCK"] - $arr["OUTWARD_STOCK"] - $arr["LOST_STOCK"];
                $arr["CLOSING_VALUE"] = $arr["CLOSING_STOCK"] * ($row["COST_WITH_TAX"] / $row["SUB_UNIT_VALUE"]);

                $db2 = new DbCompanySave($database);
                $up = $db2->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($arr)->update(["ID" => $row["ID"]]);
                if ($up > 0) {
                    $response["SUCCESS"] = $row["ID"];
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function settlement_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $arr = array();
        $arr["ITEM_TOTAL"] = 0.00;
        $arr["DISCOUNT_AMOUNT"] = 0.00;
        $arr["ADJUSTMENT_AMOUNT"] = 0.00;
        $arr["COUNTER_SALE"] = 0.00;
        $arr["SALE_AMOUNT"] = 0.00;
        $arr["SALE_RETURN"] = 0.00;
        $arr["CASH_RECEIPT"] = 0.00;
        $arr["BACK_RECEIPT"] = 0.00;
        $arr["TOTAL_SALE_BTLS"] = 0;
        $arr["SIZE_BTLS"] = array();


        if ($isAuth) {
            $date = filter_input(INPUT_POST, "DATE");
            $send_msg = filter_input(INPUT_POST, "SEND_MSG");
            $formDate = Dates::get_first_millis($date);
            $toDate = Dates::get_last_millis($date);

            try {
                $db4 = new DbCompanyLoader($this->database);
                $row4 = $db4->select(["SUM(COALESCE(ITEM_TOTAL, 0)) AS ITEM_TOTAL, SUM(COALESCE(ITEM_DISCOUNT, 0)) AS ITEM_DISCOUNT, SUM(COALESCE(DISCOUNT_AMOUNT, 0)) AS DISCOUNT_AMOUNT, SUM(COALESCE(ADJUSTMENT, 0)) AS ADJUSTMENT, SUM(COALESCE(GRAND_TOTAL, 0)) AS GRAND_TOTAL"], tableName::T_INV_VOUCHER_MASTER)
                        ->filter("( VCH_TYPE = ? AND CATEGORY = ? ) AND (LONGDATE >= ? AND LONGDATE <= ? ) AND IS_ACTIVE = ?", ["SALE", "COUNTER", $formDate, $toDate, 1])
                        ->fetchRow();
                if ($row4) {
                    $arr["ITEM_TOTAL"] += floatval($row4["ITEM_TOTAL"]);
                    $arr["DISCOUNT_AMOUNT"] += floatval($row4["ITEM_DISCOUNT"]) + floatval($row4["DISCOUNT_AMOUNT"]);
                    $arr["ADJUSTMENT_AMOUNT"] += floatval($row4["ADJUSTMENT"]);
                    $arr["COUNTER_SALE"] = floatval($row4["GRAND_TOTAL"]);
                }
            } catch (Exception $e) {
                error_log("Error fetching counter sale: " . $e->getMessage());
            }

            try {
                $db5 = new DbCompanyLoader($this->database);
                $row5 = $db5->select(["SUM(COALESCE(ITEM_TOTAL, 0)) AS ITEM_TOTAL, SUM(COALESCE(ITEM_DISCOUNT, 0)) AS ITEM_DISCOUNT, SUM(COALESCE(DISCOUNT_AMOUNT, 0)) AS DISCOUNT_AMOUNT, SUM(COALESCE(ADJUSTMENT, 0)) AS ADJUSTMENT, SUM(COALESCE(GRAND_TOTAL, 0)) AS GRAND_TOTAL"], tableName::T_INV_VOUCHER_MASTER)
                        ->filter("( VCH_TYPE = ? AND CATEGORY = ? ) AND (LONGDATE >= ? AND LONGDATE <= ? ) AND IS_ACTIVE = ?", ["SALE", "SALE", $formDate, $toDate, 1])
                        ->fetchRow();
                if ($row5) {
                    $arr["ITEM_TOTAL"] += floatval($row5["ITEM_TOTAL"]);
                    $arr["DISCOUNT_AMOUNT"] += floatval($row5["ITEM_DISCOUNT"]) + floatval($row5["DISCOUNT_AMOUNT"]);
                    $arr["ADJUSTMENT_AMOUNT"] += floatval($row5["ADJUSTMENT"]);
                    $arr["SALE_AMOUNT"] = floatval($row5["GRAND_TOTAL"]);
                }
            } catch (Exception $e) {
                error_log("Error fetching sale amount: " . $e->getMessage());
            }

            try {
                $db9 = new DbCompanyLoader($this->database);
                $row9 = $db9->select(["SUM(COALESCE(GRAND_TOTAL, 0)) AS GRAND_TOTAL"], tableName::T_INV_VOUCHER_MASTER)
                        ->filter("( VCH_TYPE = ? AND CATEGORY = ? ) AND (LONGDATE >= ? AND LONGDATE <= ? ) AND IS_ACTIVE = ?", ["SALE RETURN", "SALE RETURN", $formDate, $toDate, 1])
                        ->fetchRow();
                if ($row9["GRAND_TOTAL"]) {
                    $arr["SALE_RETURN"] = $row9["GRAND_TOTAL"];
                }
            } catch (Exception $e) {
                error_log("Error fetching sale return: " . $e->getMessage());
            }

            try {
                $db6 = new DbCompanyLoader($this->database);
                $row6 = $db6->select(["SUM(COALESCE(DEBIT, 0)) AS DEBIT"], tableName::V_LEDGER_ACCOUNT)
                        ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( LEDGER_GROUP = ? AND IS_ACTIVE = ? )", [$formDate, $toDate, 16, 1])
                        ->fetchRow();
                if ($row6["DEBIT"]) {
                    $arr["CASH_RECEIPT"] = $row6["DEBIT"];
                }
            } catch (Exception $e) {
                error_log("Error fetching cash receipt: " . $e->getMessage());
            }

            try {
                $db7 = new DbCompanyLoader($this->database);
                $row7 = $db7->select(["SUM(COALESCE(DEBIT, 0)) AS DEBIT"], tableName::V_LEDGER_ACCOUNT)
                        ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( LEDGER_GROUP = ? AND IS_ACTIVE = ? )", [$formDate, $toDate, 13, 1])
                        ->fetchRow();
                if ($row7["DEBIT"]) {
                    $arr["BACK_RECEIPT"] = $row7["DEBIT"];
                }
            } catch (Exception $e) {
                error_log("Error fetching back receipt: " . $e->getMessage());
            }

            try {
                $db8 = new DbCompanyLoader($this->database);
                $row8 = $db8->select(["COALESCE(SUM(CASE WHEN QNTY_SHIPPED > 0 THEN QNTY_SHIPPED ELSE QNTY_BILLED END),0) AS QNTY_BILLED"], tableName::V_INV_VOUCHER)
                        ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND VCH_TYPE = ?", [$formDate, $toDate, "SALE"])
                        ->fetchRow();
                if ($row8["QNTY_BILLED"]) {
                    $arr["TOTAL_SALE_BTLS"] = $row8["QNTY_BILLED"];
                }
            } catch (Exception $e) {
                error_log("Error fetching total sale bottles: " . $e->getMessage());
            }
            try {
                $db10 = new DbCompanyLoader($this->database);


                $rows = $db10->setQuery('SELECT VCH_TYPE, PACKING, ITEM_GROUP_NAME, COALESCE(SUM(CASE WHEN QNTY_SHIPPED > 0 THEN QNTY_SHIPPED ELSE QNTY_BILLED END),0) AS QNTY_BILLED FROM VIEW_INV_VOUCHER WHERE VCH_TYPE = "SALE" AND ( LONGDATE >= ' . $formDate . ' AND LONGDATE <= ' . $toDate . ' ) GROUP BY PACKING, ITEM_GROUP_NAME ORDER BY ITEM_GROUP_NAME ASC, PACKING DESC')
                        ->fetchAll();

                if (count($rows) > 0) {
                    $arr["SIZE_BTLS"] = $rows;
                }
            } catch (Exception $e) {
                error_log("Error fetching parking wise sale: " . $e->getMessage());
            }

            if ($send_msg === "YES" && OpenMarketing::isModuleEnabled($this->database)) {
                try {
                    $arr["DATE"] = $date;
                    $mobile = filter_input(INPUT_POST, "MOBILE");
                    $wp = new WhatsApp($mobile);
                    $wp->settlement($arr)->sendMsg();
                } catch (Exception $e) {
                    error_log("Error whatsapp msg: " . $e->getMessage());
                }
            }


            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $arr;
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function tax_details() {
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
            $vch_type = $arr["VCH_TYPE"];
            $start_date = Dates::get_first_millis($arr["START_DATE"]);
            $end_date = Dates::get_last_millis($arr["END_DATE"]);

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select(["ID", "VCH_TYPE", "VOUCHER_NO", "LONGDATE", "LEDGER_NAME", "ORDER_NO", "ORDER_DATE", "ITEM_QNTY", "ADV_LEVY", "FEES", "VAT"], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ?)", [$start_date, $end_date, $vch_type, 1])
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

    public function tcs_summary() {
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
            $vch_type = $arr["VCH_TYPE"];
            $start_date = Dates::get_first_millis($arr["START_DATE"]);
            $end_date = Dates::get_last_millis($arr["END_DATE"]);

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select(["ID", "VCH_TYPE", "VOUCHER_NO", "LONGDATE", "LEDGER_NAME", "ORDER_NO", "ORDER_DATE", "ITEM_QNTY", "TOTAL_AMOUNT_BILLED", "TCS", "TCSP", "GRAND_TOTAL"], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ?)", [$start_date, $end_date, $vch_type, 1])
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

    public function rebate_datewise() {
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
            $start_date = Dates::get_first_millis($arr["START_DATE"]);
            $end_date = Dates::get_last_millis($arr["END_DATE"]);
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select(["ID", "VCH_TYPE", "VOUCHER_NO", "LONGDATE", "LEDGER_NAME", "ORDER_NO", "ORDER_DATE", "ITEM_QNTY", "GRAND_TOTAL", "REBATE_AMOUNT"], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ?)", [$start_date, $end_date, "PURCHASE", 1])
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

    public function rebate_partywise() {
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
            $start_date = Dates::get_first_millis($arr["START_DATE"]);
            $end_date = Dates::get_last_millis($arr["END_DATE"]);
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select(["COUNT(ID) AS ID", "LEDGER_ID", "LEDGER_NAME", "COALESCE(SUM(ITEM_QNTY),0) AS ITEM_QNTY", "COALESCE(SUM(GRAND_TOTAL),0) AS GRAND_TOTAL", "COALESCE(SUM(REBATE_AMOUNT),0) AS REBATE_AMOUNT",], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ?)", [$start_date, $end_date, "PURCHASE", 1])
                    ->groupBy("LEDGER_ID")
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

    public function sale_item_wise_margin() {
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
            $start_date = Dates::get_first_millis($arr["START_DATE"]);
            $end_date = Dates::get_last_millis($arr["END_DATE"]);

            $godownId = isset($arr["GODOWN_ID"]) ? intval($arr["GODOWN_ID"]) : 0;
            $db = new DbCompanyLoader($this->database);
            $query = $db->select(["VCH_TYPE",
                        "ITEM_ID",
                        "ITEM_NAME",
                        "PRICING_ID",
                        "PACKING",
                        "UNIT",
                        "ALT_UNIT",
                        "UNIT_CONVERSION",
                        "MRP",
                        "PRICE",
                        "PRICE_INCL_TAX",
                        "PRICE_EXCL_TAX",
                        "COST",
                        "COST_INCL_TAX",
                        "COST_EXCL_TAX",
                        "COUNT(ID) AS INVOICE_COUNT",
                        self::SUM_ISSUED_QTY . " AS QNTY_BILLED",
                        "COALESCE(SUM(QNTY_BILLED), 0) AS BILL_QTY",
                        "COALESCE(SUM(QNTY_UNBILLED), 0) AS FREE_QTY",
                        self::SUM_ISSUED_QTY . " AS ISSUED_QTY",
                        "COALESCE(SUM(BILLED_AMOUNT),0) AS BILLED_AMOUNT",
                        "COALESCE(SUM(BILLED_AMOUNT_INCL_TAX),0) AS BILLED_AMOUNT_INCL_TAX",
                        "COALESCE(SUM(BILLED_AMOUNT_EXCL_TAX),0) AS BILLED_AMOUNT_EXCL_TAX",
                        "COALESCE(SUM(TOTAL_TREAD_DISC),0) AS TOTAL_TREAD_DISC",
                        "COALESCE(SUM(TOTAL_TREAD_DISC_INCL_TAX),0) AS TOTAL_TREAD_DISC_INCL_TAX",
                        "COALESCE(SUM(TOTAL_TREAD_DISC_EXCL_TAX),0) AS TOTAL_TREAD_DISC_EXCL_TAX",
                        "COALESCE(SUM(TOTAL_CASH_DISC),0) AS TOTAL_CASH_DISC",
                        "COALESCE(SUM(TOTAL_CASH_DISC_INCL_TAX),0) AS TOTAL_CASH_DISC_INCL_TAX",
                        "COALESCE(SUM(TOTAL_CASH_DISC_EXCL_TAX),0) AS TOTAL_CASH_DISC_EXCL_TAX",
                        "COALESCE(SUM(TOTAL_DISC_AMOUNT),0) AS TOTAL_DISC_AMOUNT",
                        "COALESCE(SUM(ITEM_TOTAL),0) AS ITEM_TOTAL",
                        "COALESCE(SUM(ITEM_TOTAL_INCL_TAX),0) AS ITEM_TOTAL_INCL_TAX",
                        "COALESCE(SUM(ITEM_TOTAL_EXCL_TAX),0) AS ITEM_TOTAL_EXCL_TAX",
                        "COALESCE(SUM(TOTAL_TAX_AMOUNT),0) AS TOTAL_TAX_AMOUNT",
                        "COALESCE(SUM(TOTAL_AMOUNT),0) AS TOTAL_AMOUNT",
                        "COALESCE(SUM(TOTAL_AMOUNT_INCL_TAX),0) AS TOTAL_AMOUNT_INCL_TAX",
                        "COALESCE(SUM(TOTAL_AMOUNT_EXCL_TAX),0) AS TOTAL_AMOUNT_EXCL_TAX",
                        "COALESCE(SUM(COST_TOTAL),0) AS COST_TOTAL",
                        "COALESCE(SUM(COST_TOTAL_INCL_TAX),0) AS COST_TOTAL_INCL_TAX",
                        "COALESCE(SUM(COST_TOTAL_EXCL_TAX),0) AS COST_TOTAL_EXCL_TAX",
                        "COALESCE(SUM(PROFIT_AMOUNT),0) AS PROFIT_AMOUNT"
                            ], tableName::T_INV_VOUCHER)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND PRICING_ID != ? ) AND ( IO_TYPE <> ? AND IS_ACTIVE = ?)", [$start_date, $end_date, "SALE", 0, "N/A", 1]);
            $this->applyGodownFilter($query, $godownId);
            $rows = $query->groupBy("PRICING_ID")->fetchAll();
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

    public function partywise_invoice() {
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
            $formDate = Dates::get_first_millis($arr["START_DATE"]);
            $toDate = Dates::get_last_millis($arr["END_DATE"]);

            $godownId = isset($arr["GODOWN_ID"]) ? intval($arr["GODOWN_ID"]) : 0;
            $db = new DbCompanyLoader($this->database);
            $query = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("LEDGER_ID = ? AND ( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$arr["LEDGER_ID"], $formDate, $toDate, $arr["VCH_TYPE"], 1]);
            $this->applyGodownFilter($query, $godownId);
            $rows = $query->order("LONGDATE", "DESC")->fetchAll();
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

    public function partywise_item() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $startDate = Dates::get_first_millis($arr["START_DATE"]);
            $endDate = Dates::get_last_millis($arr["END_DATE"]);

            $db = new DbCompanyLoader($database);
            $rows = $db->select(["VCH_TYPE",
                        "ITEM_ID",
                        "ITEM_NAME",
                        "PRICING_ID",
                        "PACKING",
                        "UNIT",
                        "ALT_UNIT",
                        "UNIT_CONVERSION",
                        "MRP",
                        "PRICE",
                        "PRICE_INCL_TAX",
                        "PRICE_EXCL_TAX",
                        "COST",
                        "COST_INCL_TAX",
                        "COST_EXCL_TAX",
                        "COUNT(ID) AS INVOICE_COUNT",
                        self::SUM_ISSUED_QTY . " AS QNTY_BILLED",
                        "COALESCE(SUM(QNTY_BILLED), 0) AS BILL_QTY",
                        "COALESCE(SUM(QNTY_UNBILLED), 0) AS FREE_QTY",
                        self::SUM_ISSUED_QTY . " AS ISSUED_QTY",
                        "COALESCE(SUM(BILLED_AMOUNT),0) AS BILLED_AMOUNT",
                        "COALESCE(SUM(BILLED_AMOUNT_INCL_TAX),0) AS BILLED_AMOUNT_INCL_TAX",
                        "COALESCE(SUM(BILLED_AMOUNT_EXCL_TAX),0) AS BILLED_AMOUNT_EXCL_TAX",
                        "COALESCE(SUM(TOTAL_TREAD_DISC),0) AS TOTAL_TREAD_DISC",
                        "COALESCE(SUM(TOTAL_TREAD_DISC_INCL_TAX),0) AS TOTAL_TREAD_DISC_INCL_TAX",
                        "COALESCE(SUM(TOTAL_TREAD_DISC_EXCL_TAX),0) AS TOTAL_TREAD_DISC_EXCL_TAX",
                        "COALESCE(SUM(TOTAL_CASH_DISC),0) AS TOTAL_CASH_DISC",
                        "COALESCE(SUM(TOTAL_CASH_DISC_INCL_TAX),0) AS TOTAL_CASH_DISC_INCL_TAX",
                        "COALESCE(SUM(TOTAL_CASH_DISC_EXCL_TAX),0) AS TOTAL_CASH_DISC_EXCL_TAX",
                        "COALESCE(SUM(TOTAL_DISC_AMOUNT),0) AS TOTAL_DISC_AMOUNT",
                        "COALESCE(SUM(ITEM_TOTAL),0) AS ITEM_TOTAL",
                        "COALESCE(SUM(ITEM_TOTAL_INCL_TAX),0) AS ITEM_TOTAL_INCL_TAX",
                        "COALESCE(SUM(ITEM_TOTAL_EXCL_TAX),0) AS ITEM_TOTAL_EXCL_TAX",
                        "COALESCE(SUM(TOTAL_TAX_AMOUNT),0) AS TOTAL_TAX_AMOUNT",
                        "COALESCE(SUM(TOTAL_AMOUNT),0) AS TOTAL_AMOUNT",
                        "COALESCE(SUM(TOTAL_AMOUNT_INCL_TAX),0) AS TOTAL_AMOUNT_INCL_TAX",
                        "COALESCE(SUM(TOTAL_AMOUNT_EXCL_TAX),0) AS TOTAL_AMOUNT_EXCL_TAX",
                        "COALESCE(SUM(COST_TOTAL),0) AS COST_TOTAL",
                        "COALESCE(SUM(COST_TOTAL_INCL_TAX),0) AS COST_TOTAL_INCL_TAX",
                        "COALESCE(SUM(COST_TOTAL_EXCL_TAX),0) AS COST_TOTAL_EXCL_TAX",
                        "COALESCE(SUM(PROFIT_AMOUNT),0) AS PROFIT_AMOUNT"
                            ], tableName::T_INV_VOUCHER)
                    ->filter("LEDGER_ID = ? AND ( LONGDATE >= ? AND LONGDATE <= ? ) AND VCH_TYPE = ? AND IO_TYPE = ? AND IS_ACTIVE = ? ", [$arr["LEDGER_ID"], $startDate, $endDate, $arr["VCH_TYPE"], $arr["IO"], 1]);
            $this->applyGodownFilter($query, $godownId);
            $rows = $query->groupBy("PRICING_ID")->fetchAll();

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

    public function load_previous_invoices() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( VCH_TYPE = ? AND IS_ACTIVE = ? ) AND ID != ? ", ["SALE", 1, $arr["ID"]])
                    ->order("ID", "DESC")
                    ->limit(10)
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

    public function ensure_recurring_schema($database = null) {
        if (empty($database)) {
            $database = $this->database;
        }
        if (empty($database)) {
            return;
        }
        try {
            $migrator = new TableMigrator($database);
            $table = tableName::T_INV_VOUCHER_MASTER;
            $columns = TableColumns::recurringVoucherColumns;
            $migrator->syncColumns($table, $columns);
        } catch (Exception $e) {
            // Ignore if schema already synced
        }
    }

}
