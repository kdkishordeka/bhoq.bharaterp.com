<?php

class report_v1 extends Controller {

    private $database = NULL;

    public function index() {
        
    }

    public function sale_details($uuid) {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($uuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $formDate = Dates::get_first_millis($arr["START_DATE"]);
            $toDate = Dates::get_last_millis($arr["END_DATE"]);

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                        "ID AS id",
                        "VCH_TYPE AS voucher_type",
                        "VCH_NO as voucher_no",
                        "DATE_FORMAT(CONVERT_TZ(FROM_UNIXTIME(LONGDATE), '+00:00', '+05:30'), '%d-%m-%Y') AS voucher_date",
                        "LONGDATE AS longdate",
                        "LEDGER_ID AS ledger_id",
                        "LEDGER_NAME AS ledger_name",
                        "ITEM_COUNT AS item_count",
                        "SUM_ITEM_TOTAL AS item_total",
                        "TAXABLE_VALUE AS taxable_value",
                        "TAX_AMOUNT AS tax_amount",
                        "TOTAL_AMOUNT AS total_amount",
                        "GRAND_TOTAL AS grand_total",
                        "IS_ACTIVE AS status"
                            ], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$formDate, $toDate, "SALE", 1])
                    ->order("SL_NO", "DESC")
                    ->fetchAll();

            for ($index = 0; $index < count($rows); $index++) {
                $row = $rows[$index];
                $rows[$index]['items'] = array();

                $items = $db->select([
                            "PRICING_ID AS id",
                            "ITEM_CODE AS item_code",
                            "ITEM_NAME AS item_NAME",
                            "HSN_CODE AS hsn_code",
                            "GST_PERCENTAGE AS tax_percentage",
                            "UNIT AS unit",
                            "ALT_UNIT AS alt_unit",
                            "UNIT_CONVERSION AS unit_conversion",
                            "MRP AS mrp",
                            "PRICE_INCL_TAX AS price_incl_tax",
                            "PRICE_EXCL_TAX AS price_excl_tax",
                            "QNTY_BILLED AS qnty_billed",
                            "QNTY_UNIT AS qnty_unit",
                            "BILLED_AMOUNT_INCL_TAX AS billed_amount_incl_tax",
                            "BILLED_AMOUNT_EXCL_TAX AS billed_amount_excl_tax",
                            "TOTAL_TAX_AMOUNT AS total_tax_amount",
                            "TOTAL_AMOUNT_INCL_TAX AS total_amount_incl_tax",
                            "TOTAL_AMOUNT_EXCL_TAX AS total_amount_excl_tax",
                            "IS_ACTIVE AS status"
                                ], tableName::T_INV_VOUCHER)
                        ->where(["MASTER_ID" => $row["id"], "MODULE_TYPE" => "SALE", "IS_ACTIVE" => 1])
                        ->fetchAll();
                if (count($items) > 0) {
                    $rows[$index]['items'] = $items;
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

    public function sale_return_details($uuid) {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($uuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $formDate = Dates::get_first_millis($arr["START_DATE"]);
            $toDate = Dates::get_last_millis($arr["END_DATE"]);

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                        "ID AS id",
                        "VCH_TYPE AS voucher_type",
                        "VCH_NO as voucher_no",
                        "DATE_FORMAT(CONVERT_TZ(FROM_UNIXTIME(LONGDATE), '+00:00', '+05:30'), '%d-%m-%Y') AS voucher_date",
                        "LONGDATE AS longdate",
                        "LEDGER_ID AS ledger_id",
                        "LEDGER_NAME AS ledger_name",
                        "ITEM_COUNT AS item_count",
                        "SUM_ITEM_TOTAL AS item_total",
                        "TAXABLE_VALUE AS taxable_value",
                        "TAX_AMOUNT AS tax_amount",
                        "TOTAL_AMOUNT AS total_amount",
                        "GRAND_TOTAL AS grand_total",
                        "IS_ACTIVE AS status"
                            ], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = ? AND IS_ACTIVE = ? )", [$formDate, $toDate, "SALE RETURN", 1])->order("SL_NO", "DESC")
                    ->fetchAll();

            for ($index = 0; $index < count($rows); $index++) {
                $row = $rows[$index];
                $rows[$index]['items'] = array();

                $items = $db->select([
                            "PRICING_ID AS id",
                            "ITEM_CODE AS item_code",
                            "ITEM_NAME AS item_NAME",
                            "HSN_CODE AS hsn_code",
                            "GST_PERCENTAGE AS tax_percentage",
                            "UNIT AS unit",
                            "ALT_UNIT AS alt_unit",
                            "UNIT_CONVERSION AS unit_conversion",
                            "MRP AS mrp",
                            "PRICE_INCL_TAX AS price_incl_tax",
                            "PRICE_EXCL_TAX AS price_excl_tax",
                            "QNTY_BILLED AS qnty_billed",
                            "QNTY_UNIT AS qnty_unit",
                            "BILLED_AMOUNT_INCL_TAX AS billed_amount_incl_tax",
                            "BILLED_AMOUNT_EXCL_TAX AS billed_amount_excl_tax",
                            "TOTAL_TAX_AMOUNT AS total_tax_amount",
                            "TOTAL_AMOUNT_INCL_TAX AS total_amount_incl_tax",
                            "TOTAL_AMOUNT_EXCL_TAX AS total_amount_excl_tax",
                            "IS_ACTIVE AS status"
                                ], tableName::T_INV_VOUCHER)
                        ->where(["MASTER_ID" => $row["id"], "MODULE_TYPE" => "SALE RETURN", "IS_ACTIVE" => 1])
                        ->fetchAll();
                if (count($items) > 0) {
                    $rows[$index]['items'] = $items;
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

}
