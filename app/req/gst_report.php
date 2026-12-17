<?php

require_once __DIR__ . '/../core/GstPeriodReport.php';

class gst_report extends Controller {

    private $database = NULL;

    public function period_preview() {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: private, no-store');
        if (!OpenAuth::authCompany()) {
            http_response_code(401);
            echo json_encode(array('SUCCESS' => -1, 'MASSAGE' => 'Sign in again to view the report.'));
            return;
        }

        $type = filter_input(INPUT_POST, 'VCH_TYPE');
        $range = GstPeriodReport::dateRange(filter_input(INPUT_POST, 'START_DATE'), filter_input(INPUT_POST, 'END_DATE'));
        if (!$range || !in_array($type, array('SALE', 'PURCHASE'), true)) {
            http_response_code(400);
            echo json_encode(array('SUCCESS' => 0, 'MASSAGE' => 'Choose a valid report and period.'));
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        try {
            $report = new GstPeriodReport(OpenAuth::getDatabase(), $range);
            $rows = $report->invoices($type);
            $jsonFlags = defined('JSON_INVALID_UTF8_SUBSTITUTE') ? constant('JSON_INVALID_UTF8_SUBSTITUTE') : JSON_PARTIAL_OUTPUT_ON_ERROR;
            $response = json_encode(array('SUCCESS' => 1, 'RS' => $rows), $jsonFlags);
            if ($response === false) {
                throw new RuntimeException(json_last_error_msg());
            }
            echo $response;
        } catch (Exception $exception) {
            error_log('GST period preview failed: ' . $exception->getMessage());
            http_response_code(500);
            echo json_encode(array('SUCCESS' => 0, 'MASSAGE' => 'The GST report could not be loaded. Try again.'));
        }
    }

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
            $arr = filter_input_array(INPUT_POST);
            $startDate = Dates::get_first_millis($arr["START_DATE"]);
            $endDate = Dates::get_last_millis($arr["END_DATE"]);
            $vchType = $arr["VCH_TYPE"];

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                        "INV_VOUCHER_MASTER.ID",
                        "INV_VOUCHER_MASTER.UUID",
                        "INV_VOUCHER_ITEM.VCH_TYPE",
                        "INV_VOUCHER_ITEM.VCH_TYPE",
                        "INV_VOUCHER_ITEM.VCH_NO",
                        "INV_VOUCHER_ITEM.LONGDATE",
                        "INV_VOUCHER_ITEM.LEDGER_ID",
                        "INV_VOUCHER_MASTER.BUYER_GSTN",
                        "INV_VOUCHER_MASTER.LEDGER_NAME",
                        "SUM(INV_VOUCHER_ITEM.ITEM_TOTAL_EXCL_TAX) AS TAXABLE_VALUE",
                        "SUM(INV_VOUCHER_ITEM.TOTAL_CGST_VALUE) AS CGST",
                        "SUM(INV_VOUCHER_ITEM.TOTAL_SGST_VALUE) AS SGST",
                        "SUM(INV_VOUCHER_ITEM.TOTAL_IGST_VALUE) AS IGST",
                        "SUM(INV_VOUCHER_ITEM.TOTAL_CESS_AMOUNT) AS CESS",
                        "SUM(INV_VOUCHER_ITEM.TOTAL_AMOUNT) AS TOTAL_AMOUNT",
                        "SUM(INV_VOUCHER_ITEM.TOTAL_TAX_AMOUNT) AS TOTAL_TAX_AMOUNT"
                            ], tableName::T_INV_VOUCHER)
                    ->innerJoin(tableName::T_INV_VOUCHER_MASTER, "INV_VOUCHER_ITEM.MASTER_ID", "INV_VOUCHER_MASTER.ID")
                    ->filter("( INV_VOUCHER_ITEM.LONGDATE >= ? AND INV_VOUCHER_ITEM.LONGDATE <= ? ) AND ( INV_VOUCHER_ITEM.VCH_TYPE = ? AND INV_VOUCHER_ITEM.IS_ACTIVE = ? )", [$startDate, $endDate, $vchType, 1])
                    ->groupBy("INV_VOUCHER_ITEM.VCH_NO")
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

    public function gst_summary_report() {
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
            $vchType = $arr["VCH_TYPE"];
            $io = $arr["IO"];

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                        "SUM(BILLED_AMOUNT) AS TAXABLE_VALUE",
                        "SUM(CGST_AMOUNT) AS CGST",
                        "SUM(SGST_AMOUNT) AS SGST",
                        "SUM(IGST_AMOUNT) AS IGST",
                        "SUM(CESS_AMOUNT) AS CESS",
                        "SUM(TOTAL_AMOUNT) AS TOTAL_AMOUNT"
                            ], tableName::INV_VOUCHER_ITEM)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND VCH_TYPE = ? AND IO_TYPE = ? AND IS_ACTIVE = ? ", [$startDate, $endDate, $vchType, $io, 1])
                    ->fetchRow();

            if ($rows) {
                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function hsn_summary_report() {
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
            $vchType = $arr["VCH_TYPE"];
            $io = $arr["IO"];

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                        "VCH_TYPE",
                        "HSN_CODE",
                        "ITEM_NAME",
                        "UNIT",
                        "GST_PERCENTAGE",
                        "SUM(QNTY_BILLED) AS TOTAL_QNTY",
                        "SUM(TOTAL_TREAD_DISC_EXCL_TAX) AS TAXABLE_VALUE",
                        "SUM(CGST_AMOUNT) AS CGST",
                        "SUM(SGST_AMOUNT) AS SGST",
                        "SUM(IGST_AMOUNT) AS IGST",
                        "SUM(CESS_AMOUNT) AS CESS",
                        "SUM(TOTAL_TAX) AS TOTAL_TAX"
                            ], tableName::T_INV_VOUCHER)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND VCH_TYPE = ? AND IO_TYPE = ? AND IS_ACTIVE = ?  ", [$startDate, $endDate, $vchType, $io, 1])
                    ->groupBy("HSN_CODE", "GST_PERCENTAGE")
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

    public function item_summary_report() {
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
            $vchType = $arr["VCH_TYPE"];
            $io = $arr["IO"];

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                        "VCH_TYPE",
                        "HSN_CODE",
                        "ITEM_NAME",
                        "UNIT",
                        "GST_PERCENTAGE",
                        "SUM(QNTY_BILLED) AS TOTAL_QNTY",
                        "SUM(DISC_PRICE_EXCL_TAX) AS TAXABLE_VALUE",
                        "SUM(CGST_AMOUNT) AS CGST",
                        "SUM(SGST_AMOUNT) AS SGST",
                        "SUM(IGST_AMOUNT) AS IGST",
                        "SUM(CESS_AMOUNT) AS CESS",
                        "SUM(TOTAL_AMOUNT_INCL_TAX) AS TOTAL_TAX"
                            ], tableName::T_INV_VOUCHER)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND VCH_TYPE = ? AND IO_TYPE = ? AND IS_ACTIVE = ?  ", [$startDate, $endDate, $vchType, $io, 1])
                    ->groupBy("HSN_CODE", "GST_PERCENTAGE")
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

    public function tax_summary_report() {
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
            $vchType = $arr["VCH_TYPE"];

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                        "VCH_TYPE",
                        "TAX_CLASS",
                        "TAX_TYPE",
                        "TAX_PERCENTAGE",
                        "GST_PERCENTAGE",
                        "VAT_TAX_PERCENTAGE",
                        "CESS_PERCENTAGE",
                        "SUM(QNTY_BILLED) AS TOTAL_QNTY",
                        "SUM(TOTAL_AMOUNT) AS TOTAL_VALUE",
                        "SUM(BILLED_AMOUNT) AS TAXABLE_VALUE",
                        "SUM(CGST_AMOUNT) AS CGST",
                        "SUM(SGST_AMOUNT) AS SGST",
                        "SUM(IGST_AMOUNT) AS IGST",
                        "SUM(CESS_AMOUNT) AS CESS",
                        "SUM(TOTAL_TAX_AMOUNT) AS TOTAL_TAX"
                            ], tableName::T_INV_VOUCHER)
                    ->filter("TAX_CLASS > ? AND ( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [0, $startDate, $endDate, $vchType, 1])
                    ->groupBy("TAX_CLASS")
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

    // GST Report for India (Invoice-wise summary)
//    public function gst_report_india() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array();
//        $response["SUCCESS"] = 0;
//        $response["MASSAGE"] = "TXN_FAILED";
//        $response["RS"] = array();
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//            $vchType = $arr["VCH_TYPE"];
//
//            $db = new DbCompanyLoader($this->database);
//            $rows = $db->select([
//                        "VCH_TYPE",
//                        "VCH_NO",
//                        "LONGDATE",
//                        "LEDGER_ID",
//                        "LEDGER_NAME",
//                        "SUM(BILLED_AMOUNT) AS TAXABLE_VALUE",
//                        "SUM(CGST_AMOUNT) AS CGST",
//                        "SUM(SGST_AMOUNT) AS SGST",
//                        "SUM(IGST_AMOUNT) AS IGST",
//                        "SUM(CESS_AMOUNT) AS CESS",
//                        "SUM(TOTAL_AMOUNT) AS TOTAL_AMOUNT",
//                        "SUM(GST_PERCENTAGE) AS GST_RATE"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, $vchType, 1])
//                    ->groupBy("VCH_NO")
//                    ->fetchAll();
//
//            if (count($rows) > 0) {
//                $response["SUCCESS"] = count($rows);
//                $response["MASSAGE"] = "TXN_SUCCESS";
//                $response["RS"] = $rows;
//            }
//        } else {
//            $response["SUCCESS"] = -1;
//            $response["MASSAGE"] = "UNAUTHORIZED";
//        }
//        echo json_encode($response);
//    }
    // GST Portal JSON Export (GSTR-1 format)
//    public function gst_portal_json() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array();
//        $response["SUCCESS"] = 0;
//        $response["MASSAGE"] = "TXN_FAILED";
//        $response["RS"] = array();
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//            $vchType = $arr["VCH_TYPE"];
//
//            $db = new DbCompanyLoader($this->database);
//            $rows = $db->select([
//                        "VCH_TYPE",
//                        "VCH_NO",
//                        "LONGDATE",
//                        "LEDGER_ID",
//                        "LEDGER_NAME",
//                        "BILLED_AMOUNT",
//                        "CGST_AMOUNT",
//                        "SGST_AMOUNT",
//                        "IGST_AMOUNT",
//                        "CESS_AMOUNT",
//                        "GST_PERCENTAGE",
//                        "TOTAL_AMOUNT"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, $vchType, 1])
//                    ->fetchAll();
//
//            // Build GSTR-1 JSON structure
//            $gstr1 = array();
//            foreach ($rows as $row) {
//                $gstr1[] = array(
//                    "inv_no" => $row["VCH_NO"],
//                    "inv_date" => date("d-m-Y", $row["LONGDATE"] / 1000),
//                    "ledger_id" => $row["LEDGER_ID"],
//                    "ledger_name" => $row["LEDGER_NAME"],
//                    "taxable_value" => $row["BILLED_AMOUNT"],
//                    "cgst" => $row["CGST_AMOUNT"],
//                    "sgst" => $row["SGST_AMOUNT"],
//                    "igst" => $row["IGST_AMOUNT"],
//                    "cess" => $row["CESS_AMOUNT"],
//                    "gst_rate" => $row["GST_PERCENTAGE"],
//                    "total_amount" => $row["TOTAL_AMOUNT"]
//                );
//            }
//            $response["SUCCESS"] = 1;
//            $response["MASSAGE"] = "TXN_SUCCESS";
//            $response["RS"] = $gstr1;
//        } else {
//            $response["SUCCESS"] = -1;
//            $response["MASSAGE"] = "UNAUTHORIZED";
//        }
//        header('Content-Type: application/json');
//        echo json_encode($response);
//    }
    // GSTR-3B: Summary return
//    public function gstr_3b() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array();
//        $response["SUCCESS"] = 0;
//        $response["MASSAGE"] = "TXN_FAILED";
//        $response["RS"] = array();
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//
//            $db = new DbCompanyLoader($this->database);
//            // Outward supplies (sales)
//            $outward = $db->select([
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "SALE", 1])
//                    ->fetchRow();
//
//            // Inward supplies (purchases)
//            $inward = $db->select([
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "PURCHASE", 1])
//                    ->fetchRow();
//
//            // ITC available (from purchases)
//            $itc = array(
//                "cgst" => $inward["cgst"] ?? 0,
//                "sgst" => $inward["sgst"] ?? 0,
//                "igst" => $inward["igst"] ?? 0,
//                "cess" => $inward["cess"] ?? 0
//            );
//
//            // Tax payment (outward minus ITC)
//            $tax_payable = array(
//                "cgst" => max(0, ($outward["cgst"] ?? 0) - ($itc["cgst"] ?? 0)),
//                "sgt" => max(0, ($outward["sgt"] ?? 0) - ($itc["sgt"] ?? 0)),
//                "igst" => max(0, ($outward["igst"] ?? 0) - ($itc["igst"] ?? 0)),
//                "cess" => max(0, ($outward["cess"] ?? 0) - ($itc["cess"] ?? 0))
//            );
//
//            $response["SUCCESS"] = 1;
//            $response["MASSAGE"] = "TXN_SUCCESS";
//            $response["RS"] = array(
//                "outward_supplies" => $outward,
//                "inward_supplies" => $inward,
//                "itc_available" => $itc,
//                "tax_payable" => $tax_payable
//            );
//        } else {
//            $response["SUCCESS"] = -1;
//            $response["MASSAGE"] = "UNAUTHORIZED";
//        }
//        echo json_encode($response);
//    }
    // GSTR-4: Composition scheme summary
//    public function gstr_4() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//
//            $db = new DbCompanyLoader($this->database);
//            // Composition sales summary
//            $sales = $db->select([
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "SALE", 1])
//                    ->fetchRow();
//
//            // Composition purchases summary
//            $purchases = $db->select([
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "PURCHASE", 1])
//                    ->fetchRow();
//
//            // Turnover calculation
//            $turnover = ($sales["taxable_value"] ?? 0) + ($sales["cgst"] ?? 0) + ($sales["sgt"] ?? 0) + ($sales["igst"] ?? 0) + ($sales["cess"] ?? 0);
//
//            $response["SUCCESS"] = 1;
//            $response["MASSAGE"] = "TXN_SUCCESS";
//            $response["RS"] = array(
//                "sales" => $sales,
//                "purchases" => $purchases,
//                "turnover" => $turnover
//            );
//        }
//        echo json_encode($response);
//    }
    // GSTR-5: Non-resident foreign taxpayer summary
//    public function gstr_5() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//
//            $db = new DbCompanyLoader($this->database);
//            // Non-resident taxpayer sales summary
//            $sales = $db->select([
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( MODULE_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "NON_RESIDENT", 1])
//                    ->fetchRow();
//
//            // Non-resident taxpayer purchases summary
//            $purchases = $db->select([
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( MODULE_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "NON_RESIDENT_PURCHASE", 1])
//                    ->fetchRow();
//
//            $response["SUCCESS"] = 1;
//            $response["MASSAGE"] = "TXN_SUCCESS";
//            $response["RS"] = array(
//                "sales" => $sales,
//                "purchases" => $purchases
//            );
//        }
//        echo json_encode($response);
//    }
    // GSTR-5A: OIDAR services summary
//    public function gstr_5a() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//
//            $db = new DbCompanyLoader($this->database);
//            // OIDAR services summary (assuming MODULE_TYPE = 'OIDAR')
//            $oidar = $db->select([
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( MODULE_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "OIDAR", 1])
//                    ->fetchRow();
//
//            $response["SUCCESS"] = 1;
//            $response["MASSAGE"] = "TXN_SUCCESS";
//            $response["RS"] = $oidar;
//        }
//        echo json_encode($response);
//    }
    // GSTR-6: Input Service Distributor summary
//    public function gstr_6() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//
//            $db = new DbCompanyLoader($this->database);
//            // Input Service Distributor summary (assuming VCH_TYPE = 'ISD')
//            $isd = $db->select([
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "ISD", 1])
//                    ->fetchRow();
//
//            $response["SUCCESS"] = 1;
//            $response["MASSAGE"] = "TXN_SUCCESS";
//            $response["RS"] = $isd;
//        }
//        echo json_encode($response);
//    }
    // GSTR-7: TDS deduction summary
//    public function gstr_7() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//
//            $db = new DbCompanyLoader($this->database);
//            // TDS deduction summary (assuming VCH_TYPE = 'TDS')
//            $tds = $db->select([
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TAX_AMOUNT) AS tds_amount",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "TDS", 1])
//                    ->fetchRow();
//
//            $response["SUCCESS"] = 1;
//            $response["MASSAGE"] = "TXN_SUCCESS";
//            $response["RS"] = $tds;
//        }
//        echo json_encode($response);
//    }
    // GSTR-8: E-commerce operator summary
//    public function gstr_8() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//
//            $db = new DbCompanyLoader($this->database);
//            // E-commerce operator summary (assuming MODULE_TYPE = 'ECOMMERCE')
//            $ecom = $db->select([
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TAX_AMOUNT) AS tcs_amount",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( MODULE_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "ECOMMERCE", 1])
//                    ->fetchRow();
//
//            $response["SUCCESS"] = 1;
//            $response["MASSAGE"] = "TXN_SUCCESS";
//            $response["RS"] = $ecom;
//        }
//        echo json_encode($response);
//    }
    // GSTR-9: Annual consolidated summary
//    public function gstr_9() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//
//            $db = new DbCompanyLoader($this->database);
//
//            // Annual summary for all voucher types
//            $annual = $db->select([
//                        "VCH_TYPE",
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( IS_ACTIVE = ? )", [$startDate, $endDate, 1])
//                    ->groupBy("VCH_TYPE")
//                    ->fetchAll();
//
//            $response["SUCCESS"] = count($annual);
//            $response["MASSAGE"] = "TXN_SUCCESS";
//            $response["RS"] = $annual;
//        }
//        echo json_encode($response);
//    }
    // GSTR-10: Final return on cancellation
//    public function gstr_10() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//
//            $db = new DbCompanyLoader($this->database);
//
//            // Final return summary for cancelled vouchers (assuming VCH_TYPE = 'CANCELLED')
//            $cancelled = $db->select([
//                        "VCH_TYPE",
//                        "VCH_NO",
//                        "LONGDATE",
//                        "LEDGER_ID",
//                        "LEDGER_NAME",
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "CANCELLED", 1])
//                    ->groupBy("VCH_NO")
//                    ->fetchAll();
//
//            $response["SUCCESS"] = count($cancelled);
//            $response["MASSAGE"] = "TXN_SUCCESS";
//            $response["RS"] = $cancelled;
//        } else {
//            $response["SUCCESS"] = -1;
//            $response["MASSAGE"] = "UNAUTHORIZED";
//        }
//        echo json_encode($response);
//    }
    // GSTR-11: UIN refund claim
//    public function gstr_11() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//
//            $db = new DbCompanyLoader($this->database);
//            // UIN refund claim summary (assuming MODULE_TYPE = 'UIN')
//            $uin = $db->select([
//                        "VCH_TYPE",
//                        "VCH_NO",
//                        "LONGDATE",
//                        "LEDGER_ID",
//                        "LEDGER_NAME",
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( MODULE_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "UIN", 1])
//                    ->groupBy("VCH_NO")
//                    ->fetchAll();
//
//            $response["SUCCESS"] = count($uin);
//            $response["MASSAGE"] = "TXN_SUCCESS";
//            $response["RS"] = $uin;
//        } else {
//            $response["SUCCESS"] = -1;
//            $response["MASSAGE"] = "UNAUTHORIZED";
//        }
//        echo json_encode($response);
//    }
    // CMP-08: Composition taxpayer quarterly summary
//    public function cmp_08() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//
//            $db = new DbCompanyLoader($this->database);
//            // CMP-08 summary for composition taxpayers (assuming VCH_TYPE = 'SALE' and 'PURCHASE')
//            $sales = $db->select([
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "SALE", 1])
//                    ->fetchRow();
//
//            $purchases = $db->select([
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$startDate, $endDate, "PURCHASE", 1])
//                    ->fetchRow();
//
//            // Turnover calculation
//            $turnover = ($sales["taxable_value"] ?? 0) + ($sales["cgst"] ?? 0) + ($sales["sgt"] ?? 0) + ($sales["igst"] ?? 0) + ($sales["cess"] ?? 0);
//
//            $response["SUCCESS"] = 1;
//            $response["MASSAGE"] = "TXN_SUCCESS";
//            $response["RS"] = array(
//                "sales" => $sales,
//                "purchases" => $purchases,
//                "turnover" => $turnover
//            );
//        } else {
//            $response["SUCCESS"] = -1;
//            $response["MASSAGE"] = "UNAUTHORIZED";
//        }
//        echo json_encode($response);
//    }
    // ITC-04: Job work movement summary
//    public function itc_04() {
//        Session::apiHeader();
//        $auth = new OpenAuth();
//        $isAuth = $auth->authCompany();
//        $this->database = $auth->getDatabase();
//        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
//
//        if ($isAuth) {
//            $arr = filter_input_array(INPUT_POST);
//            $startDate = Dates::get_first_millis($arr["START_DATE"]);
//            $endDate = Dates::get_last_millis($arr["END_DATE"]);
//
//            $db = new DbCompanyLoader($this->database);
//
//            // Job work movement summary (assuming MODULE_TYPE = 'JOB_WORK')
//            $jobwork = $db->select([
//                        "VCH_TYPE",
//                        "VCH_NO",
//                        "LONGDATE",
//                        "LEDGER_ID",
//                        "LEDGER_NAME",
//                        "ITEM_ID",
//                        "ITEM_NAME",
//                        "SUM(QNTY) AS total_quantity_sent",
//                        "SUM(QNTY_SHIPPED) AS total_quantity_received",
//                        "SUM(BILLED_AMOUNT) AS taxable_value",
//                        "SUM(CGST_AMOUNT) AS cgst",
//                        "SUM(SGST_AMOUNT) AS sgst",
//                        "SUM(IGST_AMOUNT) AS igst",
//                        "SUM(CESS_AMOUNT) AS cess",
//                        "SUM(TOTAL_AMOUNT) AS total_amount"
//                            ], tableName::INV_VOUCHER_ITEM)
//                    ->filter("(LONGDATE >= ? AND LONGDATE <= ?) AND (MODULE_TYPE = ? AND IS_ACTIVE = ?)", [$startDate, $endDate, "JOB_WORK", 1])
//                    ->groupBy("VCH_NO, ITEM_ID")
//                    ->fetchAll();
//
//            $response["SUCCESS"] = count($jobwork);
//            $response["MASSAGE"] = "TXN_SUCCESS";
//            $response["RS"] = $jobwork;
//        } else {
//            $response["SUCCESS"] = -1;
//            $response["MASSAGE"] = "UNAUTHORIZED";
//        }
//        echo json_encode($response);
//    }

    public function reconcile_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        if ($isAuth) {
            $company = $auth->getResult();
            $state = $company["STATE"];
            if (empty($state)) {
                $response["SUCCESS"] = -2;
                $response["MASSAGE"] = "COMPANY STATE EMPTY";
                echo json_encode($response);
                return;
            }
            $type = filter_input(INPUT_POST, 'VCH_TYPE');
            $from = preg_replace('#^(\d{2})/(\d{2})/(\d{4})$#D', '$3-$1-$2', (string) filter_input(INPUT_POST, 'START_DATE'));
            $to = preg_replace('#^(\d{2})/(\d{2})/(\d{4})$#D', '$3-$1-$2', (string) filter_input(INPUT_POST, 'END_DATE'));
            $range = GstPeriodReport::dateRange($from, $to);
            if (!$range || !in_array($type, array('SALE', 'PURCHASE'), true)) {
                http_response_code(400);
                echo json_encode($response);
                return;
            }

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select(["ID", "VCH_TYPE", "LEDGER_ID", "LEDGER_NAME", "IS_INTERSTATE", "GST_PLACE_OF_SUPPLY", "TAXABLE_VALUE", "TAX_AMOUNT", "TOTAL_CGST_VALUE", "TOTAL_SGST_VALUE", "TOTAL_IGST_VALUE", "TOTAL_CESS_VALUE"], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", array($range[0], $range[1], $type, 1))
                    ->fetchAll();
            if ($rows === null) {
                http_response_code(500);
                echo json_encode($response);
                return;
            }
            
            $save = new DbCompanySave($this->database);
            $count = 0;
            foreach ($rows as $row) {
                $ledger = $db->select([" * "], "VIEW_LEDGER_LIST")
                        ->where(["ID" => $row["LEDGER_ID"]])
                        ->fetchRow();
                $buyerState = $ledger["STATE_CODE"];
                $sellerState = system_settings::getSetting(system_settings::STATE_CODE);

                if (strlen($buyerState) == 2 && strlen($sellerState) == 2 && $buyerState !== $sellerState) {
                    $columns = array();
                    $columns["IS_INTERSTATE"] = "Y";
                    $columns["GST_PLACE_OF_SUPPLY"] = $ledger["STATE"];
                    $columns["TOTAL_CGST_VALUE"] = 0;
                    $columns["TOTAL_SGST_VALUE"] = 0;
                    $columns["TOTAL_IGST_VALUE"] = floatval($row["TAX_AMOUNT"]);
                    $columns["UPDATE_ON"] = time();
                    $columns["UPDATE_BY"] = $auth->getUid();
                    $update = $save->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($columns)->update(["ID" => $row["ID"]]);
                    if ($update > 0) {
                        $items = $db->select(["ID", "TOTAL_TAX", "CGST_AMOUNT", "SGST_AMOUNT", "IGST_AMOUNT", "TOTAL_TAX_AMOUNT", "TOTAL_CGST_VALUE", "TOTAL_SGST_VALUE", "TOTAL_IGST_VALUE", "TOTAL_GST_AMOUNT"], tableName::T_INV_VOUCHER)
                                ->where(["MASTER_ID" => $row["ID"], "MODULE_TYPE" => $row["VCH_TYPE"], "IS_ACTIVE" => 1])
                                ->fetchAll();
                        foreach ($items as $item) {


                            $columns = array();
                            $columns["LEDGER_NAME"] = $row["LEDGER_NAME"];
                            $columns["CGST_AMOUNT"] = 0;
                            $columns["SGST_AMOUNT"] = 0;
                            $columns["IGST_AMOUNT"] = floatval($item["TOTAL_TAX"]);
                            $columns["TOTAL_CGST_VALUE"] = 0;
                            $columns["TOTAL_SGST_VALUE"] = 0;
                            $columns["TOTAL_IGST_VALUE"] = floatval($item["TOTAL_TAX"]);
                            $columns["TOTAL_GST_AMOUNT"] = floatval($item["TOTAL_TAX"]);
                            $columns["UPDATE_ON"] = time();
                            $columns["UPDATE_BY"] = $auth->getUid();

                            $save->set_table(tableName::T_INV_VOUCHER)->set_columns($columns)->update(["ID" => $item["ID"]]);
                        }
                        $count++;
                    }
                } else {
                    $columns = array();
                    $columns["IS_INTERSTATE"] = "N";
                    $columns["GST_PLACE_OF_SUPPLY"] = $ledger["STATE"] == "" ? $state : $ledger["STATE"];
                    $columns["TOTAL_CGST_VALUE"] = floatval($row["TAX_AMOUNT"]) / 2;
                    $columns["TOTAL_SGST_VALUE"] = floatval($row["TAX_AMOUNT"]) / 2;
                    $columns["TOTAL_IGST_VALUE"] = 0;
                    $columns["UPDATE_ON"] = time();
                    $columns["UPDATE_BY"] = $auth->getUid();
                    $update = $save->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($columns)->update(["ID" => $row["ID"]]);
                    if ($update > 0) {
                        $items = $db->select(["ID", "TOTAL_TAX", "CGST_AMOUNT", "SGST_AMOUNT", "IGST_AMOUNT", "TOTAL_TAX_AMOUNT", "TOTAL_CGST_VALUE", "TOTAL_SGST_VALUE", "TOTAL_IGST_VALUE", "TOTAL_GST_AMOUNT"], tableName::T_INV_VOUCHER)
                                ->where(["MASTER_ID" => $row["ID"], "MODULE_TYPE" => $row["VCH_TYPE"], "IS_ACTIVE" => 1])
                                ->fetchAll();
                        foreach ($items as $item) {
                            $columns = array();
                            $columns["LEDGER_NAME"] = $row["LEDGER_NAME"];
                            $columns["CGST_AMOUNT"] = floatval($item["TOTAL_TAX"]) / 2;
                            $columns["SGST_AMOUNT"] = floatval($item["TOTAL_TAX"]) / 2;
                            $columns["IGST_AMOUNT"] = 0;
                            $columns["TOTAL_CGST_VALUE"] = floatval($item["TOTAL_TAX"]) / 2;
                            $columns["TOTAL_SGST_VALUE"] = floatval($item["TOTAL_TAX"]) / 2;
                            $columns["TOTAL_IGST_VALUE"] = 0;
                            $columns["TOTAL_GST_AMOUNT"] = floatval($item["TOTAL_TAX"]);
                            $columns["UPDATE_ON"] = time();
                            $columns["UPDATE_BY"] = $auth->getUid();

                            $save->set_table(tableName::T_INV_VOUCHER)->set_columns($columns)->update(["ID" => $item["ID"]]);
                        }
                        $count++;
                    }
                }
            }
            if ($count == count($rows)) {
                $response["SUCCESS"] = $count;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
