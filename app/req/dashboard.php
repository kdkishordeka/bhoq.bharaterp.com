<?php

class dashboard extends Controller {

    private $database = NULL;

    public function index() {
        
    }
    
    
    public function datewise_today($voucher_type) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $Date       = Dates::get_today_duration();
            $formDate   = $Date[0];
            $toDate     = $Date[1];

            $db = new DbCompanyLoader($database);
            $rows = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$formDate, $toDate, $voucher_type, 1])->order("LONGDATE", "DESC")
                    ->limit(5)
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

    public function count_rows() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        
        
        $arr = filter_input_array(INPUT_POST);
        $formDate = Dates::get_first_millis($arr["START_DATE"]);
        $toDate = Dates::get_last_millis($arr["END_DATE"]);

        
        $data = [];
        if ($isAuth) {
            $data = [];
            $data["CUSTOMERS"] = 0;
            $data["SUPPLIERS"] = 0;
            $data["PURCHASE_INV"] = 0;
            $data["SALE_INV"] = 0;
            $data["SALE_AMOUNT"] = 0;
            $data["INVOICE_DUE"] = 0;
            $data["PROFIT"] = 0;
            $data["PURCHASE_AMOUNT"] = 0;
            $data["CASH_COLLECTION"] = 0;
            $data["BANK_COLLECTION"] = 0;
            $data["EXPENSE"] = 0;
            $data["INCOME"] = 0;


            $db = new DbCompanyLoader($this->database);
            $row = $db->select(["COUNT(ID) AS ID"], tableName::T_LEDGER_MASTER)->filter("CHILD_GROUP_ID = ? AND IS_ACTIVE = ?", [25, 1])->fetchRow();
            if ($row) {$data["SUPPLIERS"] = $row["ID"];}
            
            $db1 = new DbCompanyLoader($this->database);
            $row1 = $db1->select(["COUNT(ID) AS ID"], tableName::T_LEDGER_MASTER)->filter("CHILD_GROUP_ID = ? AND IS_ACTIVE = ?", [26, 1])->fetchRow();
            if ($row1) {$data["CUSTOMERS"] = $row1["ID"];}
            
            $db4 = new DbCompanyLoader($this->database);
            $sale_row = $db4->select(["COUNT(ID) AS TOTAL_INVOICE, SUM(COALESCE(GRAND_TOTAL, 0)) AS GRAND_TOTAL, SUM(SUM_PROFIT_AMOUNT) AS PROFIT, SUM(RECEIPT_TO_CASH) AS RECEIPT_TO_CASH, SUM(RECEIPT_TO_BANK) AS RECEIPT_TO_BANK, SUM(OUTSTANDING_BALANCE) AS OUTSTANDING_BALANCE"], tableName::T_INV_VOUCHER_MASTER)
                    ->filter(" VCH_TYPE = ? AND (LONGDATE >= ? AND LONGDATE <= ? ) AND IS_ACTIVE = ?", [voucherNames::SALE, $formDate, $toDate, 1])
                    ->fetchRow();
            $data["SALE_INV"] = $sale_row["TOTAL_INVOICE"];
            $data["SALE_AMOUNT"] = $sale_row["GRAND_TOTAL"];
            $data["PROFIT"] = $sale_row["PROFIT"];
            $data["CASH_COLLECTION"] = $sale_row["RECEIPT_TO_CASH"];
            $data["BANK_COLLECTION"] = $sale_row["RECEIPT_TO_BANK"];
            $data["INVOICE_DUE"] = $sale_row["OUTSTANDING_BALANCE"];
            
            
            $db5 = new DbCompanyLoader($this->database);
            $purchase_row = $db5->select(["COUNT(ID) AS TOTAL_INVOICE, SUM(COALESCE(GRAND_TOTAL, 0)) AS GRAND_TOTAL, SUM(SUM_PROFIT_AMOUNT) AS PROFIT, SUM(RECEIPT_TO_CASH) AS RECEIPT_TO_CASH, SUM(RECEIPT_TO_BANK) AS RECEIPT_TO_BANK"], tableName::T_INV_VOUCHER_MASTER)
                    ->filter(" VCH_TYPE = ? AND (LONGDATE >= ? AND LONGDATE <= ? ) AND IS_ACTIVE = ?", [voucherNames::PURCHASE, $formDate, $toDate, 1])
                    ->fetchRow();
            $data["PURCHASE_INV"] = $purchase_row["TOTAL_INVOICE"];
            $data["PURCHASE_AMOUNT"] = $purchase_row["GRAND_TOTAL"];
            
            
            $dbcs = new DbCompanyLoader($this->database);
            $rowscs = $dbcs->select([" SUM(CLOSING_VALUE) AS CLOSING_VALUE, COUNT(ID) AS TOTAL_ITEM "], tableName::V_INVENTORY_MASTER)->fetchRow();
            $data["TOTAL_ITEM"]     = $rowscs["TOTAL_ITEM"];
            $data["STOCK_VALUE"]    = $rowscs["CLOSING_VALUE"];
            
            $db6 = new DbCompanyLoader($this->database);
            $row6 = $db6->select(["SUM(COALESCE(DEBIT, 0)) AS DEBIT"], tableName::V_LEDGER_ACCOUNT)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( LEDGER_GROUP = ? AND IS_ACTIVE = ? )", [$formDate, $toDate, 16, 1])
                    ->fetchRow();
            $data["EXPENSE"] = $row6["DEBIT"];
            
            
            $db7 = new DbCompanyLoader($this->database);
            $row7 = $db7->select(["SUM(COALESCE(DEBIT, 0)) AS DEBIT"], tableName::V_LEDGER_ACCOUNT)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( LEDGER_GROUP = ? AND IS_ACTIVE = ? )", [$formDate, $toDate, 13, 1])
                    ->fetchRow();
            $data["INCOME"] = $row7["DEBIT"];
            
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($data);
    }

    public function last_seven_days_sale() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $data = array();
        $data[0] = 0.00;
        $data[1] = 0.00;
        $data[2] = 0.00;
        $data[3] = 0.00;
        $data[4] = 0.00;
        $data[5] = 0.00;
        $data[6] = 0.00;

        if ($isAuth) {
            $last_seven_days = Dates::get_last_seven_days_array();

            $index = 6;
            foreach ($last_seven_days as $day) {

                $start_date = Dates::get_first_millis($day);
                $end_date = Dates::get_last_millis($day);

                $db = new DbCompanyLoader($this->database);
                $row = $db->select(["SUM(COALESCE(GRAND_TOTAL, 0)) AS GRAND_TOTAL"], tableName::T_INV_VOUCHER_MASTER)
                        ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$start_date, $end_date, "SALE", 1])
                        ->fetchRow();

                if ($row["GRAND_TOTAL"]) {
                    $data[$index] = floatval($row["GRAND_TOTAL"]);
                }
                $index--;
            }

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $data;
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            $response["RS"] = $data;
        }
        echo json_encode($response);
    }

    public function last_six_month_sale_purchase() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $sale_array = array();
        $sale_array[0] = 0.00;
        $sale_array[1] = 0.00;
        $sale_array[2] = 0.00;
        $sale_array[3] = 0.00;
        $sale_array[4] = 0.00;
        $sale_array[5] = 0.00;

        $purchase_array = array();
        $purchase_array[0] = 0.00;
        $purchase_array[1] = 0.00;
        $purchase_array[2] = 0.00;
        $purchase_array[3] = 0.00;
        $purchase_array[4] = 0.00;
        $purchase_array[5] = 0.00;

        if ($isAuth) {
            $months = Dates::get_last_six_months_array();
            $index = 5;

            foreach ($months as $month) {
                $start_date = Dates::get_first_millis($month["first_date"]);
                $end_date = Dates::get_last_millis($month["last_date"]);

                $db = new DbCompanyLoader($this->database);
                $sale = $db->select(["SUM(COALESCE(GRAND_TOTAL, 0)) AS GRAND_TOTAL"], tableName::T_INV_VOUCHER_MASTER)
                        ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$start_date, $end_date, "SALE", 1])
                        ->fetchRow();

                $db1 = new DbCompanyLoader($this->database);
                $purchase = $db1->select(["SUM(COALESCE(GRAND_TOTAL, 0)) AS GRAND_TOTAL"], tableName::T_INV_VOUCHER_MASTER)
                        ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$start_date, $end_date, "PURCHASE", 1])
                        ->fetchRow();

                if ($sale["GRAND_TOTAL"]) {
                    $sale_array[$index] = floatval($sale["GRAND_TOTAL"]);
                }
                if ($purchase["GRAND_TOTAL"]) {
                    $purchase_array[$index] = floatval($purchase["GRAND_TOTAL"]);
                }
                $index--;
            }

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = array($sale_array, $purchase_array);
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            $response["RS"] = array($sale_array, $purchase_array);
        }
        echo json_encode($response);
    }

    public function load_last_seven_days_packing() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $master = array();
            $days = Dates::get_last_seven_days_array();

            $db = new DbCompanyLoader($this->database);
            $packing = $db->select(["GROUP_ID", "GROUP_NAME", "PACKING"], tableName::V_INVENTORY_MASTER)
                    ->groupBy("GROUP_ID, GROUP_NAME, PACKING")
                    ->fetchAll();

            foreach ($packing as $pack) {
                $data = array();
                $data[0] = 0;
                $data[1] = 0;
                $data[2] = 0;
                $data[3] = 0;
                $data[4] = 0;
                $data[5] = 0;
                $data[6] = 0;

                $index = 6;

                foreach ($days as $day) {
                    $start_date = Dates::get_first_millis($day);
                    $end_date = Dates::get_last_millis($day);

                    $db = new DbCompanyLoader($this->database);
                    $row = $db->select(["SUM(COALESCE(QNTY_BILLED, 0)) AS QNTY_BILLED"], tableName::V_INV_VOUCHER)
                            ->filter("(ITEM_GROUP_ID = ? AND PACKING = ?) AND (LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$pack["GROUP_ID"], $pack["PACKING"], $start_date, $end_date, "SALE", 1])
                            ->fetchRow();
                    if ($row["QNTY_BILLED"]) {
                        $data[$index] = intval($row["QNTY_BILLED"]);
                    }
                    $index--;
                }
                $pack["data"] = $data;
                array_push($master, $pack);
            }
            if (count($master) > 0) {
                $response["SUCCESS"] = count($master);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $master;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function duration_wise_sale_cat_count($duration) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $dates = explode("-", $duration);
            $start_date = intval($dates[0]);
            $end_date = intval($dates[1]);

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select(["ITEM_CATEGORY_ID, ITEM_CATEGORY_NAME, SUM(COALESCE(QNTY_BILLED, 0)) AS QNTY_BILLED"], tableName::V_INV_VOUCHER)
                    ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$start_date, $end_date, "SALE", 1])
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

    public function duration_wise_sale_grp_count($duration) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $dates = explode("-", $duration);
            $start_date = intval($dates[0]);
            $end_date = intval($dates[1]);

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select(["ITEM_GROUP_ID, ITEM_GROUP_NAME, SUM(COALESCE(QNTY_BILLED, 0)) AS QNTY_BILLED"], tableName::V_INV_VOUCHER)
                    ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$start_date, $end_date, "SALE", 1])
                    ->groupBy("ITEM_GROUP_ID")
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

    public function load_profit_last_tan_days() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $profit_array = array();
            $profit_array["name"] = 'Net Profit';
            $profit_array["data"] = array();

            $item_array = array();
            $item_array["name"] = 'Item Total';
            $item_array["data"] = array();

            $months = Dates::get_last_ten_months_array();

            foreach ($months as $month) {
                $start_date = Dates::get_first_millis($month["first_date"]);
                $end_date = Dates::get_last_millis($month["last_date"]);

                $db = new DbCompanyLoader($this->database);
                $row = $db->select(["SUM(TOTAL_COST) AS TOTAL_COST", "SUM(TOTAL_AMOUNT) AS BILLED_AMOUNT", "SUM(TOTAL_AMOUNT)-SUM(TOTAL_COST) AS PROFIT"], tableName::V_INV_VOUCHER)
                        ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$start_date, $end_date, "SALE", 1])
                        ->fetchRow();
                if ($row["PROFIT"]) {
                    array_push($profit_array["data"], number_format((float) $row["PROFIT"], 2, '.', ''));
                } else {
                    array_push($profit_array["data"], 0.00);
                }
                if ($row["BILLED_AMOUNT"]) {
                    array_push($item_array["data"], number_format((float) $row["BILLED_AMOUNT"], 2, '.', ''));
                } else {
                    array_push($item_array["data"], 0.00);
                }
            }
            $response["SUCCESS"] = 2;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = array($profit_array, $item_array);
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }
    
    
    public function top_selling_products_by_quantity() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 10;
            $formDate = isset($arr["START_DATE"]) ? Dates::get_first_millis($arr["START_DATE"]) : 0;
            $toDate = isset($arr["END_DATE"]) ? Dates::get_last_millis($arr["END_DATE"]) : time() * 1000;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "ITEM_NAME",
                "ITEM_CODE", 
                "SUM(COALESCE(QNTY, 0)) AS total_quantity_sold",
                "COUNT(DISTINCT MASTER_ID) AS number_of_sales",
                "SUM(COALESCE(TOTAL_AMOUNT, 0)) AS total_revenue",
                "AVG(COALESCE(PRICE, 0)) AS average_price",
                "QNTY_UNIT AS unit_of_measure"
            ], "VIEW_INV_VOUCHER_ITEM")
            ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ? AND QNTY > 0", 
                    [$formDate, $toDate, "SALE", 1])
            ->groupBy("ITEM_NAME, ITEM_CODE, QNTY_UNIT")
            ->order("total_quantity_sold", "DESC")
            ->limit($limit)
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

    /**
     * Get Top Selling Products by Revenue
     */
    public function top_selling_products_by_revenue() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 10;
            $formDate = isset($arr["START_DATE"]) ? Dates::get_first_millis($arr["START_DATE"]) : 0;
            $toDate = isset($arr["END_DATE"]) ? Dates::get_last_millis($arr["END_DATE"]) : time() * 1000;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "ITEM_NAME",
                "ITEM_CODE",
                "SUM(COALESCE(TOTAL_AMOUNT, 0)) AS total_revenue",
                "SUM(COALESCE(QNTY, 0)) AS total_quantity_sold",
                "COUNT(DISTINCT MASTER_ID) AS number_of_sales",
                "AVG(COALESCE(PRICE, 0)) AS average_price",
                "SUM(COALESCE(TOTAL_TAX_AMOUNT, 0)) AS total_tax_collected",
                "QNTY_UNIT AS unit_of_measure"
            ], tableName::V_INV_VOUCHER)
            ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ? AND TOTAL_AMOUNT > 0", 
                    [$formDate, $toDate, "SALE", 1])
            ->groupBy("ITEM_NAME, ITEM_CODE, QNTY_UNIT")
            ->order("total_revenue", "DESC")
            ->limit($limit)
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

    /**
     * Get Top Customers by Total Purchase Amount
     */
    public function top_customers_by_revenue() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 10;
            $formDate = isset($arr["START_DATE"]) ? Dates::get_first_millis($arr["START_DATE"]) : 0;
            $toDate = isset($arr["END_DATE"]) ? Dates::get_last_millis($arr["END_DATE"]) : time() * 1000;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "LEDGER_NAME AS customer_name",
                "LEDGER_ID AS customer_id", 
                "COUNT(DISTINCT MASTER_ID) AS total_orders",
                "SUM(COALESCE(TOTAL_AMOUNT, 0)) AS total_purchase_amount",
                "SUM(COALESCE(TOTAL_TAX_AMOUNT, 0)) AS total_tax_paid",
                "AVG(COALESCE(TOTAL_AMOUNT, 0)) AS average_order_value",
                "COUNT(DISTINCT ITEM_ID) AS unique_products_purchased",
                "MAX(LONGDATE) AS last_purchase_date",
                "MIN(LONGDATE) AS first_purchase_date"
            ], "VIEW_INV_VOUCHER_ITEM")
            ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ? AND TOTAL_AMOUNT > 0", 
                    [$formDate, $toDate, "SALE", 1])
            ->groupBy("LEDGER_NAME, LEDGER_ID")
            ->order("total_purchase_amount", "DESC")
            ->limit($limit)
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

    /**
     * Get Top Customers by Order Count
     */
    public function top_customers_by_orders() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 10;
            $formDate = isset($arr["START_DATE"]) ? Dates::get_first_millis($arr["START_DATE"]) : 0;
            $toDate = isset($arr["END_DATE"]) ? Dates::get_last_millis($arr["END_DATE"]) : time() * 1000;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "LEDGER_NAME AS customer_name",
                "LEDGER_ID AS customer_id",
                "COUNT(DISTINCT MASTER_ID) AS total_orders",
                "SUM(COALESCE(TOTAL_AMOUNT, 0)) AS total_purchase_amount",
                "AVG(COALESCE(TOTAL_AMOUNT, 0)) AS average_order_value",
                "COUNT(DISTINCT ITEM_ID) AS unique_products_purchased",
                "SUM(COALESCE(QNTY, 0)) AS total_items_purchased",
                "MAX(LONGDATE) AS last_purchase_date"
            ], tableName::V_INV_VOUCHER)
            ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ?", 
                    [$formDate, $toDate, "SALE", 1])
            ->groupBy("LEDGER_NAME, LEDGER_ID")
            ->order("total_orders", "DESC")
            ->limit($limit)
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

    /**
     * Get Product Performance with Profit Analysis
     */
    public function product_performance_report() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 20;
            $formDate = isset($arr["START_DATE"]) ? Dates::get_first_millis($arr["START_DATE"]) : 0;
            $toDate = isset($arr["END_DATE"]) ? Dates::get_last_millis($arr["END_DATE"]) : time() * 1000;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "ITEM_NAME",
                "ITEM_CODE",
                "HSN_CODE",
                "SUM(COALESCE(QNTY, 0)) AS total_quantity_sold",
                "SUM(COALESCE(TOTAL_AMOUNT, 0)) AS total_revenue",
                "SUM(COALESCE(COST_TOTAL, 0)) AS total_cost",
                "SUM(COALESCE(PROFIT_AMOUNT, 0)) AS gross_profit",
                "COUNT(DISTINCT LEDGER_ID) AS unique_customers",
                "COUNT(DISTINCT MASTER_ID) AS number_of_transactions",
                "AVG(COALESCE(PRICE, 0)) AS average_selling_price",
                "AVG(COALESCE(COST, 0)) AS average_cost_price",
                "SUM(COALESCE(TOTAL_TAX_AMOUNT, 0)) AS total_tax_collected",
                "QNTY_UNIT AS unit_of_measure"
            ], tableName::V_INV_VOUCHER)
            ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ? AND QNTY > 0", 
                    [$formDate, $toDate, "SALE", 1])
            ->groupBy("ITEM_NAME, ITEM_CODE, HSN_CODE, QNTY_UNIT")
            ->order("total_revenue", "DESC")
            ->limit($limit)
            ->fetchAll();

            // Calculate profit margin percentage
            foreach ($rows as &$row) {
                if ($row['total_cost'] > 0) {
                    $row['profit_margin_percentage'] = round((($row['gross_profit'] / $row['total_cost']) * 100), 2);
                } else {
                    $row['profit_margin_percentage'] = 0;
                }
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

    /**
     * Get Customer Loyalty Analysis with Segmentation
     */
    public function customer_loyalty_analysis() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 15;
            $formDate = isset($arr["START_DATE"]) ? Dates::get_first_millis($arr["START_DATE"]) : 0;
            $toDate = isset($arr["END_DATE"]) ? Dates::get_last_millis($arr["END_DATE"]) : time() * 1000;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "LEDGER_NAME AS customer_name",
                "LEDGER_ID AS customer_id",
                "COUNT(DISTINCT MASTER_ID) AS total_orders",
                "SUM(COALESCE(TOTAL_AMOUNT, 0)) AS total_spent",
                "AVG(COALESCE(TOTAL_AMOUNT, 0)) AS average_order_value",
                "COUNT(DISTINCT ITEM_ID) AS product_variety",
                "SUM(COALESCE(QNTY, 0)) AS total_items_bought",
                "MAX(LONGDATE) AS last_purchase_date",
                "MIN(LONGDATE) AS first_purchase_date"
            ], tableName::V_INV_VOUCHER)
            ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ?", 
                    [$formDate, $toDate, "SALE", 1])
            ->groupBy("LEDGER_NAME, LEDGER_ID")
            ->having("total_orders > 0")
            ->order("total_spent", "DESC")
            ->limit($limit)
            ->fetchAll();

            // Add customer segmentation
            foreach ($rows as &$row) {
                $orders = intval($row['total_orders']);
                if ($orders >= 10) {
                    $row['customer_segment'] = 'VIP';
                } elseif ($orders >= 5) {
                    $row['customer_segment'] = 'Regular';
                } elseif ($orders >= 2) {
                    $row['customer_segment'] = 'Occasional';
                } else {
                    $row['customer_segment'] = 'New';
                }

                // Calculate customer lifetime in days
                $first_date = intval($row['first_purchase_date']) / 1000;
                $last_date = intval($row['last_purchase_date']) / 1000;
                $row['customer_lifetime_days'] = round(($last_date - $first_date) / (60 * 60 * 24));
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

    /**
     * Get Top Products Category Sales
     */
    public function top_product_categories() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 10;
            $formDate = isset($arr["START_DATE"]) ? Dates::get_first_millis($arr["START_DATE"]) : 0;
            $toDate = isset($arr["END_DATE"]) ? Dates::get_last_millis($arr["END_DATE"]) : time() * 1000;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "CATEGORY AS category_name",
                "SUM(COALESCE(QNTY, 0)) AS total_quantity_sold",
                "SUM(COALESCE(TOTAL_AMOUNT, 0)) AS total_revenue",
                "COUNT(DISTINCT ITEM_ID) AS unique_products",
                "COUNT(DISTINCT MASTER_ID) AS number_of_sales",
                "AVG(COALESCE(TOTAL_AMOUNT, 0)) AS average_sale_amount"
            ], "VIEW_INV_VOUCHER_ITEM")
            ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ? AND QNTY > 0", 
                    [$formDate, $toDate, "SALE", 1])
            ->groupBy("CATEGORY")
            ->order("total_revenue", "DESC")
            ->limit($limit)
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

    /**
     * Get Sales Summary for Dashboard Cards
     */
    public function sales_summary_cards() {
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
            $formDate = isset($arr["START_DATE"]) ? Dates::get_first_millis($arr["START_DATE"]) : Dates::get_first_millis(date('Y-m-01'));
            $toDate = isset($arr["END_DATE"]) ? Dates::get_last_millis($arr["END_DATE"]) : time() * 1000;

            $data = array();
            $data["TOP_PRODUCT"] = "";
            $data["TOP_CUSTOMER"] = "";
            $data["TOTAL_PRODUCTS_SOLD"] = 0;
            $data["TOTAL_UNIQUE_CUSTOMERS"] = 0;
            $data["BEST_SELLING_CATEGORY"] = "";

            // Get top selling product
            $db1 = new DbCompanyLoader($this->database);
            $topProduct = $db1->select([
                "ITEM_NAME",
                "SUM(COALESCE(QNTY, 0)) AS total_sold"
            ], tableName::V_INV_VOUCHER)
            ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ? AND QNTY > 0", 
                    [$formDate, $toDate, "SALE", 1])
            ->groupBy("ITEM_NAME")
            ->order("total_sold", "DESC")
            ->limit(1)
            ->fetchRow();
            
            if ($topProduct) {
                $data["TOP_PRODUCT"] = $topProduct["ITEM_NAME"];
            }

            // Get top customer
            $db2 = new DbCompanyLoader($this->database);
            $topCustomer = $db2->select([
                "LEDGER_NAME",
                "SUM(COALESCE(TOTAL_AMOUNT, 0)) AS total_amount"
            ], tableName::V_INV_VOUCHER)
            ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ?", 
                    [$formDate, $toDate, "SALE", 1])
            ->groupBy("LEDGER_NAME")
            ->order("total_amount", "DESC")
            ->limit(1)
            ->fetchRow();
            
            if ($topCustomer) {
                $data["TOP_CUSTOMER"] = $topCustomer["LEDGER_NAME"];
            }

            // Get total products sold and unique customers
            $db3 = new DbCompanyLoader($this->database);
            $summary = $db3->select([
                "SUM(COALESCE(QNTY, 0)) AS total_products_sold",
                "COUNT(DISTINCT LEDGER_ID) AS unique_customers"
            ], tableName::V_INV_VOUCHER)
            ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ?", 
                    [$formDate, $toDate, "SALE", 1])
            ->fetchRow();
            
            if ($summary) {
                $data["TOTAL_PRODUCTS_SOLD"] = intval($summary["total_products_sold"]);
                $data["TOTAL_UNIQUE_CUSTOMERS"] = intval($summary["unique_customers"]);
            }

            // Get best selling category
            $db4 = new DbCompanyLoader($this->database);
            $topCategory = $db4->select([
                "CATEGORY",
                "SUM(COALESCE(TOTAL_AMOUNT, 0)) AS category_revenue"
            ], tableName::V_INV_VOUCHER)
            ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ?", 
                    [$formDate, $toDate, "SALE", 1])
            ->groupBy("CATEGORY")
            ->order("category_revenue", "DESC")
            ->limit(1)
            ->fetchRow();
            
            if ($topCategory) {
                $data["BEST_SELLING_CATEGORY"] = $topCategory["CATEGORY"];
            }

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $data;
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    /**
     * Get Item wise sales analysis
     */
    public function item_wise_sales_analysis() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 15;
            $formDate = isset($arr["START_DATE"]) ? Dates::get_first_millis($arr["START_DATE"]) : 0;
            $toDate = isset($arr["END_DATE"]) ? Dates::get_last_millis($arr["END_DATE"]) : time() * 1000;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "ITEM_NAME",
                "ITEM_CODE",
                "SUM(COALESCE(QNTY, 0)) AS total_quantity_sold",
                "SUM(COALESCE(BILLED_AMOUNT, 0)) AS total_billed_amount",
                "SUM(COALESCE(TOTAL_AMOUNT, 0)) AS total_amount",
                "SUM(COALESCE(COST_TOTAL, 0)) AS total_cost",
                "SUM(COALESCE(PROFIT_AMOUNT, 0)) AS total_profit",
                "AVG(COALESCE(MARGIN_PERCENTAGE, 0)) AS avg_margin_percentage",
                "COUNT(DISTINCT LEDGER_ID) AS customer_count",
                "COUNT(DISTINCT MASTER_ID) AS transaction_count",
                "QNTY_UNIT AS unit",
                "AVG(COALESCE(PRICE, 0)) AS avg_price"
            ], tableName::V_INV_VOUCHER)
            ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ?", 
                    [$formDate, $toDate, "SALE", 1])
            ->groupBy("ITEM_NAME, ITEM_CODE, QNTY_UNIT")
            ->order("total_amount", "DESC")
            ->limit($limit)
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

    /**
     * Get Customer wise purchase analysis  
     */
    public function customer_wise_purchase_analysis() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 15;
            $formDate = isset($arr["START_DATE"]) ? Dates::get_first_millis($arr["START_DATE"]) : 0;
            $toDate = isset($arr["END_DATE"]) ? Dates::get_last_millis($arr["END_DATE"]) : time() * 1000;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "LEDGER_NAME AS customer_name",
                "LEDGER_ID AS customer_id",
                "COUNT(DISTINCT MASTER_ID) AS total_transactions",
                "SUM(COALESCE(QNTY, 0)) AS total_items_purchased",
                "SUM(COALESCE(BILLED_AMOUNT, 0)) AS total_billed_amount",
                "SUM(COALESCE(TOTAL_AMOUNT, 0)) AS total_amount",
                "AVG(COALESCE(TOTAL_AMOUNT, 0)) AS avg_transaction_value",
                "COUNT(DISTINCT ITEM_ID) AS unique_items_purchased",
                "MAX(LONGDATE) AS last_purchase_date",
                "MIN(LONGDATE) AS first_purchase_date"
            ], tableName::V_INV_VOUCHER)
            ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ?", 
                    [$formDate, $toDate, "SALE", 1])
            ->groupBy("LEDGER_NAME, LEDGER_ID")
            ->order("total_amount", "DESC")
            ->limit($limit)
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

    
    
    /**
     * Get Low Stock Items based on ROL (Reorder Level)
     */
    public function low_stock_items() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 50;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "ID",
                "INV_ID",
                "ITEM_CODE",
                "ITEM_NAME",
                "GROUP_NAME",
                "CATEGORY_NAME",
                "BRAND_NAME",
                "CLOSING_STOCK",
                "ROL_QNTY",
                "ROL_MAX_QNTY",
                "UNIT",
                "CLOSING_VALUE",
                "MRP",
                "LAST_PURCHASE_PRICE",
                "LAST_SALE_PRICE",
                "GODOWN_ID",
                "HSN_CODE"
            ], "VIEW_INVENTORY_MASTER")
            ->filter("IS_ACTIVE = ? AND MAINTAIN_STOCK = ? AND ROL_QNTY > 0 AND CLOSING_STOCK <= ROL_QNTY", [1, 1])
            ->order("CLOSING_STOCK", "ASC")
            ->limit($limit)
            ->fetchAll();

            if (count($rows) > 0) {
                // Add stock status and urgency level
                foreach ($rows as &$row) {
                    $closing_stock = floatval($row['CLOSING_STOCK']);
                    $rol_qnty = floatval($row['ROL_QNTY']);
                    
                    if ($closing_stock == 0) {
                        $row['stock_status'] = 'OUT_OF_STOCK';
                        $row['urgency_level'] = 'CRITICAL';
                    } elseif ($closing_stock <= ($rol_qnty * 0.5)) {
                        $row['stock_status'] = 'VERY_LOW';
                        $row['urgency_level'] = 'HIGH';
                    } else {
                        $row['stock_status'] = 'LOW';
                        $row['urgency_level'] = 'MEDIUM';
                    }
                    
                    $row['shortage_quantity'] = max(0, $rol_qnty - $closing_stock);
                }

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

    /**
     * Get Out of Stock Items
     */
    public function out_of_stock_items() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 50;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "ID",
                "INV_ID", 
                "ITEM_CODE",
                "ITEM_NAME",
                "GROUP_NAME",
                "CATEGORY_NAME",
                "BRAND_NAME",
                "CLOSING_STOCK",
                "ROL_QNTY",
                "ROL_MAX_QNTY",
                "UNIT",
                "MRP",
                "LAST_PURCHASE_PRICE",
                "LAST_SALE_PRICE",
                "GODOWN_ID",
                "HSN_CODE",
                "UPDATE_ON"
            ], "VIEW_INVENTORY_MASTER")
            ->filter("IS_ACTIVE = ? AND MAINTAIN_STOCK = ? AND CLOSING_STOCK <= 0", [1, 1])
            ->order("UPDATE_ON", "DESC")
            ->limit($limit)
            ->fetchAll();

            if (count($rows) > 0) {
                foreach ($rows as &$row) {
                    $row['stock_status'] = 'OUT_OF_STOCK';
                    $row['urgency_level'] = 'CRITICAL';
                    $row['days_since_update'] = round((time() - ($row['UPDATE_ON'] / 1000)) / (60 * 60 * 24));
                }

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

    /**
     * Get Overstock Items (Above Maximum ROL)
     */
    public function overstock_items() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 50;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "ID",
                "INV_ID",
                "ITEM_CODE", 
                "ITEM_NAME",
                "GROUP_NAME",
                "CATEGORY_NAME",
                "BRAND_NAME",
                "CLOSING_STOCK",
                "ROL_QNTY",
                "ROL_MAX_QNTY",
                "UNIT",
                "CLOSING_VALUE",
                "MRP",
                "LAST_PURCHASE_PRICE",
                "GODOWN_ID"
            ], "VIEW_INVENTORY_MASTER")
            ->filter("IS_ACTIVE = ? AND MAINTAIN_STOCK = ? AND ROL_MAX_QNTY > 0 AND CLOSING_STOCK > ROL_MAX_QNTY", [1, 1])
            ->order("CLOSING_STOCK", "DESC")
            ->limit($limit)
            ->fetchAll();

            if (count($rows) > 0) {
                foreach ($rows as &$row) {
                    $row['stock_status'] = 'OVERSTOCK';
                    $row['excess_quantity'] = floatval($row['CLOSING_STOCK']) - floatval($row['ROL_MAX_QNTY']);
                    $row['excess_value'] = $row['excess_quantity'] * floatval($row['LAST_PURCHASE_PRICE']);
                }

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

    /**
     * Get Stock Summary by Category
     */
    public function stock_summary_by_category() {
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
            $rows = $db->select([
                "CATEGORY_NAME",
                "CATEGORY_ID",
                "COUNT(*) AS total_items",
                "SUM(CASE WHEN CLOSING_STOCK <= 0 THEN 1 ELSE 0 END) AS out_of_stock_items",
                "SUM(CASE WHEN ROL_QNTY > 0 AND CLOSING_STOCK <= ROL_QNTY THEN 1 ELSE 0 END) AS low_stock_items",
                "SUM(CASE WHEN ROL_MAX_QNTY > 0 AND CLOSING_STOCK > ROL_MAX_QNTY THEN 1 ELSE 0 END) AS overstock_items",
                "SUM(COALESCE(CLOSING_STOCK, 0)) AS total_stock_quantity",
                "SUM(COALESCE(CLOSING_VALUE, 0)) AS total_stock_value",
                "AVG(COALESCE(CLOSING_STOCK, 0)) AS avg_stock_per_item"
            ], "VIEW_INVENTORY_MASTER")
            ->filter("IS_ACTIVE = ? AND MAINTAIN_STOCK = ?", [1, 1])
            ->groupBy("CATEGORY_NAME, CATEGORY_ID")
            ->order("total_stock_value", "DESC")
            ->fetchAll();

            if (count($rows) > 0) {
                foreach ($rows as &$row) {
                    $total_items = intval($row['total_items']);
                    $row['out_of_stock_percentage'] = $total_items > 0 ? round((intval($row['out_of_stock_items']) / $total_items) * 100, 2) : 0;
                    $row['low_stock_percentage'] = $total_items > 0 ? round((intval($row['low_stock_items']) / $total_items) * 100, 2) : 0;
                    $row['overstock_percentage'] = $total_items > 0 ? round((intval($row['overstock_items']) / $total_items) * 100, 2) : 0;
                }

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

    /**
     * Get Items Requiring Immediate Reorder
     */
    public function items_requiring_reorder() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 30;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "ID",
                "INV_ID",
                "ITEM_CODE",
                "ITEM_NAME", 
                "GROUP_NAME",
                "CATEGORY_NAME",
                "BRAND_NAME",
                "CLOSING_STOCK",
                "ROL_QNTY",
                "ROL_MAX_QNTY",
                "ROL_DAYS",
                "UNIT",
                "LAST_PURCHASE_PRICE",
                "AVG_PURCHASE_PRICE",
                "HSN_CODE",
                "GODOWN_ID"
            ], "VIEW_INVENTORY_MASTER")
            ->filter("IS_ACTIVE = ? AND MAINTAIN_STOCK = ? AND ROL_QNTY > 0 AND CLOSING_STOCK <= ROL_QNTY", [1, 1])
            ->order("(CLOSING_STOCK / NULLIF(ROL_QNTY, 0))", "ASC")
            ->limit($limit)
            ->fetchAll();

            if (count($rows) > 0) {
                foreach ($rows as &$row) {
                    $closing_stock = floatval($row['CLOSING_STOCK']);
                    $rol_qnty = floatval($row['ROL_QNTY']);
                    $rol_max = floatval($row['ROL_MAX_QNTY']);
                    
                    // Calculate suggested reorder quantity
                    if ($rol_max > 0) {
                        $row['suggested_reorder_qty'] = max(0, $rol_max - $closing_stock);
                    } else {
                        $row['suggested_reorder_qty'] = max(0, $rol_qnty * 2 - $closing_stock);
                    }
                    
                    $row['estimated_cost'] = $row['suggested_reorder_qty'] * floatval($row['LAST_PURCHASE_PRICE']);
                    $row['stock_coverage_percentage'] = $rol_qnty > 0 ? round(($closing_stock / $rol_qnty) * 100, 2) : 0;
                    
                    // Priority based on stock level
                    if ($closing_stock == 0) {
                        $row['reorder_priority'] = 'URGENT';
                    } elseif ($closing_stock <= ($rol_qnty * 0.25)) {
                        $row['reorder_priority'] = 'HIGH';
                    } elseif ($closing_stock <= ($rol_qnty * 0.5)) {
                        $row['reorder_priority'] = 'MEDIUM';
                    } else {
                        $row['reorder_priority'] = 'LOW';
                    }
                }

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

    /**
     * Get Stock Valuation Report
     */
    public function stock_valuation_report() {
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
            $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 100;

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                "ID",
                "INV_ID",
                "ITEM_CODE",
                "ITEM_NAME",
                "GROUP_NAME", 
                "CATEGORY_NAME",
                "CLOSING_STOCK",
                "CLOSING_VALUE",
                "UNIT",
                "COST_WITH_TAX",
                "COST_WITHOUT_TAX",
                "MRP",
                "PRICE_WITH_TAX",
                "LAST_PURCHASE_PRICE",
                "AVG_PURCHASE_PRICE",
                "LAST_SALE_PRICE",
                "AVG_SALE_PRICE"
            ], "VIEW_INVENTORY_MASTER")
            ->filter("IS_ACTIVE = ? AND MAINTAIN_STOCK = ? AND CLOSING_STOCK > 0", [1, 1])
            ->order("CLOSING_VALUE", "DESC")
            ->limit($limit)
            ->fetchAll();

            if (count($rows) > 0) {
                foreach ($rows as &$row) {
                    $closing_stock = floatval($row['CLOSING_STOCK']);
                    $mrp = floatval($row['MRP']);
                    $cost = floatval($row['COST_WITH_TAX']);
                    $sale_price = floatval($row['PRICE_WITH_TAX']);
                    
                    $row['potential_sale_value'] = $closing_stock * $sale_price;
                    $row['mrp_value'] = $closing_stock * $mrp;
                    $row['cost_value'] = $closing_stock * $cost;
                    $row['potential_profit'] = $row['potential_sale_value'] - $row['cost_value'];
                    
                    if ($row['cost_value'] > 0) {
                        $row['profit_margin_percentage'] = round(($row['potential_profit'] / $row['cost_value']) * 100, 2);
                    } else {
                        $row['profit_margin_percentage'] = 0;
                    }
                }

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

    /**
     * Get Stock Movement Summary
     */
    public function stock_movement_summary() {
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
            $rows = $db->select([
                "ID",
                "INV_ID",
                "ITEM_CODE",
                "ITEM_NAME",
                "GROUP_NAME",
                "CATEGORY_NAME",
                "OPENING_STOCK",
                "OPENING_VALUE", 
                "INWARD_STOCK",
                "INWARD_VALUE",
                "OUTWARD_STOCK", 
                "OUTWARD_VALUE",
                "CLOSING_STOCK",
                "CLOSING_VALUE",
                "UNIT",
                "ROL_QNTY"
            ], "VIEW_INVENTORY_MASTER")
            ->filter("IS_ACTIVE = ? AND MAINTAIN_STOCK = ?", [1, 1])
            ->order("OUTWARD_STOCK", "DESC")
            ->limit(50)
            ->fetchAll();

            if (count($rows) > 0) {
                foreach ($rows as &$row) {
                    $opening = floatval($row['OPENING_STOCK']);
                    $inward = floatval($row['INWARD_STOCK']);
                    $outward = floatval($row['OUTWARD_STOCK']);
                    $closing = floatval($row['CLOSING_STOCK']);
                    
                    $row['net_movement'] = $inward - $outward;
                    $row['stock_turnover'] = $opening > 0 ? round($outward / $opening, 2) : 0;
                    
                    if ($outward > 0) {
                        $row['movement_status'] = 'ACTIVE';
                    } elseif ($inward > 0) {
                        $row['movement_status'] = 'RECEIVING_ONLY';
                    } else {
                        $row['movement_status'] = 'NO_MOVEMENT';
                    }
                    
                    // Calculate velocity
                    if ($opening + $inward > 0) {
                        $row['stock_velocity'] = round(($outward / ($opening + $inward)) * 100, 2);
                    } else {
                        $row['stock_velocity'] = 0;
                    }
                }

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

    /**
     * Get Inventory Dashboard Summary
     */
    public function inventory_dashboard_summary() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $data = array();
            $data["TOTAL_ITEMS"] = 0;
            $data["OUT_OF_STOCK_COUNT"] = 0;
            $data["LOW_STOCK_COUNT"] = 0;
            $data["OVERSTOCK_COUNT"] = 0;
            $data["TOTAL_STOCK_VALUE"] = 0;
            $data["ITEMS_NEED_REORDER"] = 0;
            $data["FAST_MOVING_ITEMS"] = 0;
            $data["SLOW_MOVING_ITEMS"] = 0;

            $db = new DbCompanyLoader($this->database);
            $summary = $db->select([
                "COUNT(*) AS total_items",
                "SUM(CASE WHEN CLOSING_STOCK <= 0 THEN 1 ELSE 0 END) AS out_of_stock_count",
                "SUM(CASE WHEN ROL_QNTY > 0 AND CLOSING_STOCK <= ROL_QNTY AND CLOSING_STOCK > 0 THEN 1 ELSE 0 END) AS low_stock_count",
                "SUM(CASE WHEN ROL_MAX_QNTY > 0 AND CLOSING_STOCK > ROL_MAX_QNTY THEN 1 ELSE 0 END) AS overstock_count",
                "SUM(COALESCE(CLOSING_VALUE, 0)) AS total_stock_value",
                "SUM(CASE WHEN ROL_QNTY > 0 AND CLOSING_STOCK <= ROL_QNTY THEN 1 ELSE 0 END) AS items_need_reorder",
                "SUM(CASE WHEN OUTWARD_STOCK >= (OPENING_STOCK * 0.5) AND OUTWARD_STOCK > 0 THEN 1 ELSE 0 END) AS fast_moving_items",
                "SUM(CASE WHEN (OUTWARD_STOCK < (OPENING_STOCK * 0.1) OR OUTWARD_STOCK = 0) AND OPENING_STOCK > 0 THEN 1 ELSE 0 END) AS slow_moving_items"
            ], "VIEW_INVENTORY_MASTER")
            ->filter("IS_ACTIVE = ? AND MAINTAIN_STOCK = ?", [1, 1])
            ->fetchRow();

            if ($summary) {
                $data["TOTAL_ITEMS"] = intval($summary["total_items"]);
                $data["OUT_OF_STOCK_COUNT"] = intval($summary["out_of_stock_count"]);
                $data["LOW_STOCK_COUNT"] = intval($summary["low_stock_count"]);
                $data["OVERSTOCK_COUNT"] = intval($summary["overstock_count"]);
                $data["TOTAL_STOCK_VALUE"] = floatval($summary["total_stock_value"]);
                $data["ITEMS_NEED_REORDER"] = intval($summary["items_need_reorder"]);
                $data["FAST_MOVING_ITEMS"] = intval($summary["fast_moving_items"]);
                $data["SLOW_MOVING_ITEMS"] = intval($summary["slow_moving_items"]);

                // Calculate percentages
                $total = $data["TOTAL_ITEMS"];
                if ($total > 0) {
                    $data["OUT_OF_STOCK_PERCENTAGE"] = round(($data["OUT_OF_STOCK_COUNT"] / $total) * 100, 2);
                    $data["LOW_STOCK_PERCENTAGE"] = round(($data["LOW_STOCK_COUNT"] / $total) * 100, 2);
                    $data["OVERSTOCK_PERCENTAGE"] = round(($data["OVERSTOCK_COUNT"] / $total) * 100, 2);
                    $data["REORDER_PERCENTAGE"] = round(($data["ITEMS_NEED_REORDER"] / $total) * 100, 2);
                } else {
                    $data["OUT_OF_STOCK_PERCENTAGE"] = 0;
                    $data["LOW_STOCK_PERCENTAGE"] = 0;
                    $data["OVERSTOCK_PERCENTAGE"] = 0;
                    $data["REORDER_PERCENTAGE"] = 0;
                }
            }

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $data;
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }
}
