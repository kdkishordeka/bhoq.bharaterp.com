<?php

class tables extends Controller {

    private $database = null;
    private $userId = 1;

    public function index() {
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
            $this->release_expired_cleaning_tables();
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::TABLES)->where(["IS_ACTIVE" => 1])->order("TABLE_NUMBER", "ASC")->fetchAll();
            $openKotRows = $db->select(array(
                        "TABLE_ID",
                        "COUNT(ID) AS OPEN_KOT_COUNT",
                        "IFNULL(SUM(ITEM_COUNT), 0) AS OPEN_KOT_ITEM_COUNT",
                        "IFNULL(SUM(GRAND_TOTAL), 0) AS OPEN_KOT_AMOUNT",
                        "COALESCE(MIN(CASE WHEN CREATE_ON > 0 THEN CREATE_ON END), MIN(CASE WHEN LONGDATE > 0 THEN LONGDATE END), 0) AS OPEN_KOT_STARTED_ON",
                        "SUM(CASE WHEN KITCHEN_STATUS = 'SENT_TO_KITCHEN' OR KITCHEN_STATUS = '' THEN 1 ELSE 0 END) AS KOT_SENT_COUNT",
                        "SUM(CASE WHEN KITCHEN_STATUS = 'PREPARING' THEN 1 ELSE 0 END) AS KOT_PREPARING_COUNT",
                        "SUM(CASE WHEN KITCHEN_STATUS = 'READY' THEN 1 ELSE 0 END) AS KOT_READY_COUNT",
                        "SUM(CASE WHEN KITCHEN_STATUS = 'SERVED' THEN 1 ELSE 0 END) AS KOT_SERVED_COUNT",
                        "SUM(CASE WHEN KITCHEN_STATUS NOT IN ('READY','SERVED') AND CREATE_ON > 0 AND CREATE_ON <= " . (time() - (20 * 60)) . " THEN 1 ELSE 0 END) AS KOT_LATE_COUNT"
                    ), tableName::INV_VOUCHER_MASTER_ORDER)
                    ->filter("VCH_TYPE = ? AND VCH_STATUS = ? AND IS_ACTIVE = ? AND ITEM_COUNT > ? GROUP BY TABLE_ID", array("KOT", "UNBILLED", 1, 0))
                    ->fetchAll();
            $openKotMap = array();
            $openKotRows = is_array($openKotRows) ? $openKotRows : array();
            foreach ($openKotRows as $kotRow) {
                $openKotMap[intval($kotRow["TABLE_ID"])] = $kotRow;
            }
            $publicOrderMap = $this->pending_public_order_request_map();
            foreach ($rows as $index => $row) {
                $tableId = intval(isset($row["ID"]) ? $row["ID"] : 0);
                $kotSummary = isset($openKotMap[$tableId]) ? $openKotMap[$tableId] : array();
                $qrSummary = isset($publicOrderMap[$tableId]) ? $publicOrderMap[$tableId] : array();
                $rows[$index]["OPEN_KOT_COUNT"] = intval(isset($kotSummary["OPEN_KOT_COUNT"]) ? $kotSummary["OPEN_KOT_COUNT"] : 0);
                $rows[$index]["OPEN_KOT_ITEM_COUNT"] = intval(isset($kotSummary["OPEN_KOT_ITEM_COUNT"]) ? $kotSummary["OPEN_KOT_ITEM_COUNT"] : 0);
                $rows[$index]["OPEN_KOT_AMOUNT"] = floatval(isset($kotSummary["OPEN_KOT_AMOUNT"]) ? $kotSummary["OPEN_KOT_AMOUNT"] : 0);
                $rows[$index]["OPEN_KOT_STARTED_ON"] = intval(isset($kotSummary["OPEN_KOT_STARTED_ON"]) ? $kotSummary["OPEN_KOT_STARTED_ON"] : 0);
                $rows[$index]["KOT_SENT_COUNT"] = intval(isset($kotSummary["KOT_SENT_COUNT"]) ? $kotSummary["KOT_SENT_COUNT"] : 0);
                $rows[$index]["KOT_PREPARING_COUNT"] = intval(isset($kotSummary["KOT_PREPARING_COUNT"]) ? $kotSummary["KOT_PREPARING_COUNT"] : 0);
                $rows[$index]["KOT_READY_COUNT"] = intval(isset($kotSummary["KOT_READY_COUNT"]) ? $kotSummary["KOT_READY_COUNT"] : 0);
                $rows[$index]["KOT_SERVED_COUNT"] = intval(isset($kotSummary["KOT_SERVED_COUNT"]) ? $kotSummary["KOT_SERVED_COUNT"] : 0);
                $rows[$index]["KOT_LATE_COUNT"] = intval(isset($kotSummary["KOT_LATE_COUNT"]) ? $kotSummary["KOT_LATE_COUNT"] : 0);
                $rows[$index]["PENDING_QR_COUNT"] = intval(isset($qrSummary["PENDING_QR_COUNT"]) ? $qrSummary["PENDING_QR_COUNT"] : 0);
                $rows[$index]["QR_ORDER_COUNT"] = intval(isset($qrSummary["QR_ORDER_COUNT"]) ? $qrSummary["QR_ORDER_COUNT"] : 0);
                $rows[$index]["QR_SERVICE_COUNT"] = intval(isset($qrSummary["QR_SERVICE_COUNT"]) ? $qrSummary["QR_SERVICE_COUNT"] : 0);
                $rows[$index]["QR_LATE_COUNT"] = intval(isset($qrSummary["QR_LATE_COUNT"]) ? $qrSummary["QR_LATE_COUNT"] : 0);
                $rows[$index]["CURRENT_INVOICE_NO"] = "";
                $rows[$index]["CURRENT_INVOICE_TOTAL"] = 0;
                $rows[$index]["CURRENT_RECEIPT_TOTAL"] = 0;
                $rows[$index]["CURRENT_DUE_AMOUNT"] = 0;
                $invoiceId = isset($row["CURRENT_ORDER_ID"]) ? intval($row["CURRENT_ORDER_ID"]) : 0;
                if ($invoiceId > 0) {
                    $invoice = $db->select(array("ID", "TABLE_ID", "VCH_NO", "VCH_STATUS", "GRAND_TOTAL",
                                "SERVICE_CHARGE_AMOUNT", "RECEIPT_TOTAL", "OUTSTANDING_BALANCE", "CREATE_ON", "UPDATE_ON"), tableName::T_INV_VOUCHER_MASTER)
                            ->where(array("ID" => $invoiceId, "IS_ACTIVE" => 1))
                            ->fetchRow();
                    if ($invoice && in_array(intval($invoice["TABLE_ID"]), array(0, $tableId), true)) {
                        $due = $this->table_invoice_due($invoice);
                        $rows[$index]["CURRENT_INVOICE_NO"] = $invoice["VCH_NO"];
                        $rows[$index]["CURRENT_INVOICE_TOTAL"] = floatval($invoice["GRAND_TOTAL"]);
                        $rows[$index]["CURRENT_RECEIPT_TOTAL"] = floatval($invoice["RECEIPT_TOTAL"]);
                        $rows[$index]["CURRENT_DUE_AMOUNT"] = $due;
                        $rows[$index]["CURRENT_BILLING_AMOUNT"] = $due > 0 ? $due : floatval($invoice["GRAND_TOTAL"]);
                        $rows[$index]["BILL_PRESENTED_ON"] = !empty($invoice["UPDATE_ON"]) ? $invoice["UPDATE_ON"] : $invoice["CREATE_ON"];
                    }
                }
                $rows[$index]["STATUS"] = $this->dashboard_table_status($rows[$index]);
            }

            $counterKots = $db->select(array(
                        "ID", "UUID", "VCH_NO", "DELIVERY_MODE", "ORDER_SOURCE", "ORDER_REFF", 
                        "BUYER_NAME", "BUYER_PHONE_NO", "GRAND_TOTAL", "ITEM_COUNT", "GUEST_COUNT", 
                        "KITCHEN_STATUS", "CREATE_ON", "LONGDATE"
                    ), tableName::INV_VOUCHER_MASTER_ORDER)
                    ->filter("VCH_TYPE = ? AND VCH_STATUS = ? AND IS_ACTIVE = ? AND ITEM_COUNT > ? AND (DELIVERY_MODE = ? OR DELIVERY_MODE = ? OR TABLE_ID = ?)", array("KOT", "UNBILLED", 1, 0, "TAKEAWAY", "DELIVERY", 0))
                    ->order("ID", "DESC")
                    ->fetchAll();
            $counterKots = is_array($counterKots) ? $counterKots : array();
            foreach ($counterKots as $kot) {
                $mode = strtoupper(trim(isset($kot["DELIVERY_MODE"]) ? $kot["DELIVERY_MODE"] : "TAKEAWAY"));
                $modeLabel = $mode === "DELIVERY" ? "Delivery" : "Takeaway";
                $buyer = trim(isset($kot["BUYER_NAME"]) ? $kot["BUYER_NAME"] : "");
                $vchNo = isset($kot["VCH_NO"]) ? $kot["VCH_NO"] : $kot["ID"];
                $displayName = $modeLabel . " #" . $vchNo . ($buyer !== "" ? " (" . $buyer . ")" : "");
                $kitchenStatus = strtoupper(trim(isset($kot["KITCHEN_STATUS"]) ? $kot["KITCHEN_STATUS"] : "SENT_TO_KITCHEN"));
                $createdOn = intval(isset($kot["CREATE_ON"]) ? $kot["CREATE_ON"] : 0);
                $startedOn = $createdOn > 0 ? $createdOn : intval(isset($kot["LONGDATE"]) ? $kot["LONGDATE"] : 0);

                $rows[] = array(
                    "ID" => 0,
                    "ORDER_ID" => intval($kot["ID"]),
                    "UUID" => $kot["UUID"],
                    "VCH_NO" => $vchNo,
                    "TABLE_NAME" => $displayName,
                    "TABLE_NUMBER" => "9900" . intval($kot["ID"]),
                    "SECTION" => "Takeaway & Delivery",
                    "STATUS" => "OCCUPIED",
                    "DELIVERY_MODE" => $mode,
                    "BUYER_NAME" => $buyer,
                    "BUYER_PHONE_NO" => trim(isset($kot["BUYER_PHONE_NO"]) ? $kot["BUYER_PHONE_NO"] : ""),
                    "OPEN_KOT_COUNT" => 1,
                    "OPEN_KOT_ITEM_COUNT" => intval(isset($kot["ITEM_COUNT"]) ? $kot["ITEM_COUNT"] : 0),
                    "OPEN_KOT_AMOUNT" => floatval(isset($kot["GRAND_TOTAL"]) ? $kot["GRAND_TOTAL"] : 0),
                    "CURRENT_BILLING_AMOUNT" => floatval(isset($kot["GRAND_TOTAL"]) ? $kot["GRAND_TOTAL"] : 0),
                    "OPEN_KOT_STARTED_ON" => $startedOn,
                    "CURRENT_SERVICE_START" => $startedOn,
                    "CURRENT_GUEST_COUNT" => intval(isset($kot["GUEST_COUNT"]) ? $kot["GUEST_COUNT"] : 0),
                    "KITCHEN_STATUS" => $kitchenStatus,
                    "KOT_SENT_COUNT" => in_array($kitchenStatus, array("SENT_TO_KITCHEN", "")) ? 1 : 0,
                    "KOT_PREPARING_COUNT" => $kitchenStatus === "PREPARING" ? 1 : 0,
                    "KOT_READY_COUNT" => $kitchenStatus === "READY" ? 1 : 0,
                    "KOT_SERVED_COUNT" => $kitchenStatus === "SERVED" ? 1 : 0,
                    "KOT_LATE_COUNT" => !in_array($kitchenStatus, array("READY", "SERVED")) && intval($kot["CREATE_ON"]) > 0 && intval($kot["CREATE_ON"]) <= (time() - (20 * 60)) ? 1 : 0,
                    "PENDING_QR_COUNT" => 0,
                    "IS_COUNTER_ORDER" => 1,
                    "SEATING_CAPACITY" => 0
                );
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

    private function rms_settings() {
        $settings = array("CLEANING_TIMEOUT_MINUTES" => 5);
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
        $db = new DbCompanyLoader($this->database);
        if ($db->tableExists(tableName::SYSTEM_SETTINGS)) {
            $row = $db->select(array("SETTING_VALUE"), tableName::SYSTEM_SETTINGS)->where(array("SETTING_KEY" => "RMS_SETTINGS"))->fetchRow();
            if ($row && trim($row["SETTING_VALUE"]) !== "") {
                $saved = json_decode($row["SETTING_VALUE"], true);
                if (is_array($saved)) {
                    $settings = array_merge($settings, $saved);
                }
            }
        }
        return $settings;
    }

    private function table_invoice_due($invoice) {
        $status = strtoupper(trim(strval($invoice["VCH_STATUS"])));
        if (in_array($status, array("PAID", "VOID", "CANCELLED", "REFUNDED", "PARTIALLY_REFUNDED"), true)) {
            return 0.0;
        }
        $outstanding = floatval($invoice["OUTSTANDING_BALANCE"]);
        if ($outstanding > 0) {
            return $outstanding;
        }

        // A newly presented bill can still have the default stored balance.
        $total = floatval($invoice["GRAND_TOTAL"]) + floatval($invoice["SERVICE_CHARGE_AMOUNT"]);
        return max(0, round($total - floatval($invoice["RECEIPT_TOTAL"]), 2));
    }

    private function dashboard_table_status($table) {
        $status = strtoupper(trim(strval(isset($table["STATUS"]) ? $table["STATUS"] : "")));
        if ($status !== "") {
            $aliases = array("CHECK_PRESENTED" => "BILL_PRESENTED", "NEEDS_CLEANING" => "CLEANING");
            return isset($aliases[$status]) ? $aliases[$status] : $status;
        }
        if (intval($table["OPEN_KOT_COUNT"]) > 0) {
            return "OCCUPIED";
        }
        if (floatval($table["CURRENT_DUE_AMOUNT"]) > 0) {
            return "BILL_PRESENTED";
        }
        if (!empty($table["RESERVATION_NAME"]) && !empty($table["RESERVATION_TIME"])) {
            return "RESERVED";
        }
        $guestCount = intval(isset($table["CURRENT_GUEST_COUNT"]) ? $table["CURRENT_GUEST_COUNT"] : 0);
        return $guestCount > 0 ? "OCCUPIED" : "AVAILABLE";
    }

    private function release_expired_cleaning_tables() {
        $settings = $this->rms_settings();
        $minutes = intval(isset($settings["CLEANING_TIMEOUT_MINUTES"]) ? $settings["CLEANING_TIMEOUT_MINUTES"] : 0);
        if ($minutes <= 0) {
            return;
        }
        $cutoff = time() - ($minutes * 60);
        $loader = new DbCompanyLoader($this->database);
        $rows = $loader->select(array("ID", "STATUS", "UPDATE_ON"), tableName::TABLES)
                ->filter("IS_ACTIVE = ? AND (STATUS = ? OR STATUS = ?) AND UPDATE_ON > 0 AND UPDATE_ON <= ?", array(1, "CLEANING", "NEEDS_CLEANING", $cutoff))
                ->fetchAll();
        $rows = is_array($rows) ? $rows : array();
        foreach ($rows as $row) {
            (new DbCompanySave($this->database))->set_table(tableName::TABLES)->set_columns(array(
                "STATUS" => "AVAILABLE",
                "CURRENT_BILLING_AMOUNT" => 0,
                "CURRENT_GUEST_COUNT" => 0,
                "CURRENT_ORDER_ID" => "",
                "CURRENT_SERVICE_START" => "",
                "UPDATE_ON" => time(),
                "UPDATE_BY" => intval($this->userId)
            ))->update(array("ID" => intval($row["ID"]), "STATUS" => $row["STATUS"], "UPDATE_ON" => $row["UPDATE_ON"], "IS_ACTIVE" => 1));
        }
    }

    private function pending_public_order_request_map() {
        $map = array();
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(array(
                    "TABLE_ID",
                    "COUNT(ID) AS PENDING_QR_COUNT",
                    "SUM(CASE WHEN REQUEST_TYPE = 'ORDER' THEN 1 ELSE 0 END) AS QR_ORDER_COUNT",
                    "SUM(CASE WHEN REQUEST_TYPE <> 'ORDER' THEN 1 ELSE 0 END) AS QR_SERVICE_COUNT",
                    "SUM(CASE WHEN CREATE_ON > 0 AND CREATE_ON <= " . (time() - (5 * 60)) . " THEN 1 ELSE 0 END) AS QR_LATE_COUNT"
                ), tableName::RMS_PUBLIC_ORDER_REQUESTS)
                ->filter("IS_ACTIVE = ? AND STATUS = ? GROUP BY TABLE_ID", array(1, "PENDING"))
                ->fetchAll();
        $rows = is_array($rows) ? $rows : array();
        foreach ($rows as $row) {
            $map[intval($row["TABLE_ID"])] = $row;
        }
        return $map;
    }

    public function counter_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "TABLES")->fetchAll();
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

    public function counter_form_submit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);

            $arr = filter_input_array(INPUT_POST);
            $db = new DbCompanySave($this->database);
            $id = $arr["ID"];
            unset($arr["ID"]);
            if ($id > 0) {
                $arr["UPDATE_ON"] = time();
                $arr["UPDATE_BY"] = $this->userId;
                $update = $db->set_table("TABLES")->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = time();
                $arr["CREATE_BY"] = $this->userId;
                $save = $db->set_table("TABLES")->set_columns($arr)->insert();
                if ($save > 0) {
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function table_form_submit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);

            $arr = filter_input_array(INPUT_POST);
            $db = new DbCompanySave($this->database);
            $id = $arr["ID"];
            unset($arr["ID"]);
            if ($id > 0) {
                $arr["UPDATE_ON"] = time();
                $arr["UPDATE_BY"] = $this->userId;
                $update = $db->set_table("TABLES")->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = time();
                $arr["CREATE_BY"] = $this->userId;
                $save = $db->set_table("TABLES")->set_columns($arr)->insert();
                if ($save > 0) {
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function counter_image() {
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
            $array["TABLE_NAME"] = "TABLES";
            $array["IMAGE"] = $_POST['image'];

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

}
