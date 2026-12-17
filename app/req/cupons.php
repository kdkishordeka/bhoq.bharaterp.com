<?php

class cupons extends Controller {

    private $database = null;
    private $userId = 1;

    public function index() {
        
    }

    public function coupon_list() {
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
            $rows = $db->select(array(" * "), tableName::T_COUPONS)
                    ->filter(" IS_ACTIVE IN (?, ?) ", array(0, 1))
                    ->order("ID", "DESC")
                    ->fetchAll();

            if (is_array($rows) && count($rows) > 0) {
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

    public function coupon_save() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $response["MASSAGE"] = "INVALID_REQUEST";
            echo json_encode($response);
            return;
        }

        $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
        $code = isset($arr["CODE"]) ? strtoupper(trim($arr["CODE"])) : "";
        if ($code === "") {
            $response["MASSAGE"] = "COUPON_CODE_REQUIRED";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $duplicate = $db->select(array("ID"), tableName::T_COUPONS)
                ->filter(" UPPER(CODE) = ? AND ID != ? AND IS_ACTIVE IN (?, ?) ", array($code, $id, 0, 1))
                ->fetchRow();

        if ($duplicate && intval($duplicate["ID"]) > 0) {
            $response["MASSAGE"] = "COUPON_CODE_ALREADY_EXISTS";
            echo json_encode($response);
            return;
        }

        $columns = array(
            "NAME" => isset($arr["NAME"]) ? trim($arr["NAME"]) : "",
            "CODE" => $code,
            "DESCRIPTION" => isset($arr["DESCRIPTION"]) ? trim($arr["DESCRIPTION"]) : "",
            "DISCOUNT_TYPE" => isset($arr["DISCOUNT_TYPE"]) ? trim($arr["DISCOUNT_TYPE"]) : "PERCENTAGE",
            "DISCOUNT_VALUE" => isset($arr["DISCOUNT_VALUE"]) ? floatval($arr["DISCOUNT_VALUE"]) : 0,
            "START_DATE" => $this->dateToMillis(isset($arr["START_DATE"]) ? $arr["START_DATE"] : ""),
            "END_DATE" => $this->dateToMillis(isset($arr["END_DATE"]) ? $arr["END_DATE"] : ""),
            "MIN_ORDER_AMOUNT" => isset($arr["MIN_ORDER_AMOUNT"]) ? floatval($arr["MIN_ORDER_AMOUNT"]) : 0,
            "MAX_DISCOUNT_AMOUNT" => isset($arr["MAX_DISCOUNT_AMOUNT"]) ? floatval($arr["MAX_DISCOUNT_AMOUNT"]) : 0,
            "USAGE_LIMIT" => isset($arr["USAGE_LIMIT"]) ? intval($arr["USAGE_LIMIT"]) : 1,
            "USAGE_PER_USER" => isset($arr["USAGE_PER_USER"]) ? intval($arr["USAGE_PER_USER"]) : 0,
            "IS_ACTIVE" => isset($arr["IS_ACTIVE"]) ? intval($arr["IS_ACTIVE"]) : 1
        );

        $saveDb = new DbCompanySave($this->database);
        if ($id > 0) {
            $columns["UPDATE_ON"] = Dates::get_current_millis();
            $columns["UPDATE_BY"] = $this->userId;
            $updated = $saveDb->set_table(tableName::T_COUPONS)->set_columns($columns)->update(array("ID" => $id));
            if ($updated > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_UPDATED";
            }
        } else {
            $columns["CREATE_ON"] = Dates::get_current_millis();
            $columns["CREATE_BY"] = $this->userId;
            $save = $saveDb->set_table(tableName::T_COUPONS)->set_columns($columns)->insert();
            if ($save > 0) {
                $response["SUCCESS"] = $save;
                $response["MASSAGE"] = "TXN_INSERTED";
            }
        }

        echo json_encode($response);
    }

    public function remove_coupon($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 0
            );

            $db = new DbCompanySave($this->database);
            $updated = $db->set_table(tableName::T_COUPONS)->set_columns($columns)->update(array("ID" => intval($id)));
            if ($updated > 0) {
                $response["SUCCESS"] = intval($id);
                $response["MASSAGE"] = "TXN_UPDATED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function coupon_usage_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array(
            "TOTAL_USAGE" => 0,
            "TOTAL_DISCOUNT" => 0
        ));

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select(array(" * "), tableName::T_COUPON_USAGE)
                    ->filter(" STATUS = ? ", array(1))
                    ->order("ID", "DESC")
                    ->fetchAll();

            $result = array();
            $totalDiscount = 0;
            foreach ($rows as $row) {
                $coupon = $db->select(array("ID", "NAME", "CODE", "DISCOUNT_TYPE"), tableName::T_COUPONS)
                        ->where(array("ID" => intval($row["COUPON_ID"])))
                        ->fetchRow();
                $invoice = $db->select(array("ID", "VCH_NO", "LEDGER_NAME", "LONGDATE", "GRAND_TOTAL"), tableName::T_INV_VOUCHER_MASTER)
                        ->where(array("ID" => intval($row["INVOICE_ID"])))
                        ->fetchRow();

                $row["COUPON_NAME"] = $coupon ? $coupon["NAME"] : "";
                $row["COUPON_CODE"] = $coupon ? $coupon["CODE"] : "";
                $row["DISCOUNT_TYPE"] = $coupon ? $coupon["DISCOUNT_TYPE"] : "";
                $row["VCH_NO"] = $invoice ? $invoice["VCH_NO"] : "";
                $row["LEDGER_NAME"] = $invoice ? $invoice["LEDGER_NAME"] : "";
                $row["INVOICE_DATE"] = $invoice ? $invoice["LONGDATE"] : 0;
                $row["GRAND_TOTAL"] = $invoice ? $invoice["GRAND_TOTAL"] : 0;
                $totalDiscount += floatval($row["DISCOUNT_APPLIED"]);
                $result[] = $row;
            }

            if (count($result) > 0) {
                $response["SUCCESS"] = count($result);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $result;
            }
            $response["SUMMARY"] = array(
                "TOTAL_USAGE" => count($result),
                "TOTAL_DISCOUNT" => round($totalDiscount, 2)
            );
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    private function dateToMillis($value) {
        $value = trim((string) $value);
        if ($value === "") {
            return 0;
        }

        if (is_numeric($value)) {
            return intval($value);
        }

        $time = strtotime($value);
        if ($time === false) {
            return 0;
        }

        return $time * 1000;
    }
}
