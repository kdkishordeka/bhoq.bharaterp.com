<?php

class sms extends Controller {

    private $database = null;
    private $userId = 1;
    private $appCode = "SMS";

    public function config() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $config = $this->getConfig();
        unset($config["API_KEY"]);
        unset($config["AUTH_TOKEN"]);
        $config["HAS_API_KEY"] = $this->getSecret("API_KEY") !== "";
        $config["HAS_AUTH_TOKEN"] = $this->getSecret("AUTH_TOKEN") !== "";
        $config["WEBHOOK_URL"] = (isset($_SERVER["HTTP_HOST"]) ? (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on" ? "https://" : "http://") . $_SERVER["HTTP_HOST"] : "") . "/api/sms/webhook/" . Session::getCompanyUUID();
        echo json_encode($this->response(1, "TXN_SUCCESS", $config));
    }

    public function save_config() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $this->saveSecret("PROVIDER_CODE", strtoupper(trim($this->arr($arr, "PROVIDER_CODE", "CUSTOM"))));
        $this->saveSecret("API_URL", trim($this->arr($arr, "API_URL", "")));
        $this->saveSecret("HTTP_METHOD", strtoupper(trim($this->arr($arr, "HTTP_METHOD", "POST"))));
        if (trim($this->arr($arr, "API_KEY", "")) !== "") {
            $this->saveSecret("API_KEY", $this->arr($arr, "API_KEY", ""));
        }
        if (trim($this->arr($arr, "AUTH_TOKEN", "")) !== "") {
            $this->saveSecret("AUTH_TOKEN", $this->arr($arr, "AUTH_TOKEN", ""));
        }
        $this->saveSecret("AUTH_HEADER", trim($this->arr($arr, "AUTH_HEADER", "Authorization")));
        $this->saveSecret("AUTH_PREFIX", trim($this->arr($arr, "AUTH_PREFIX", "Bearer ")));
        $this->saveSecret("SENDER_ID", trim($this->arr($arr, "SENDER_ID", "")));
        $this->saveSecret("DEFAULT_ROUTE", trim($this->arr($arr, "DEFAULT_ROUTE", "")));
        $this->saveSecret("PARAM_TO", trim($this->arr($arr, "PARAM_TO", "to")));
        $this->saveSecret("PARAM_MESSAGE", trim($this->arr($arr, "PARAM_MESSAGE", "message")));
        $this->saveSecret("PARAM_SENDER", trim($this->arr($arr, "PARAM_SENDER", "sender")));
        $this->saveSecret("PARAM_ROUTE", trim($this->arr($arr, "PARAM_ROUTE", "route")));
        $this->saveSecret("PARAM_DLT", trim($this->arr($arr, "PARAM_DLT", "template_id")));
        $this->saveSecret("SUCCESS_KEY", trim($this->arr($arr, "SUCCESS_KEY", "")));
        $this->saveSecret("SUCCESS_VALUE", trim($this->arr($arr, "SUCCESS_VALUE", "")));
        $this->saveSecret("MESSAGE_ID_KEY", trim($this->arr($arr, "MESSAGE_ID_KEY", "")));
        $this->upsertConnection("INSTALLED", "TOKEN");
        echo json_encode($this->response(1, "TXN_UPDATED"));
    }

    public function test_connection() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $config = $this->getConfig();
        if ($config["API_URL"] === "") {
            echo json_encode($this->response(0, "SMS_CONFIG_REQUIRED"));
            return;
        }
        $this->upsertConnection("CONNECTED", "TOKEN");
        echo json_encode($this->response(1, "TXN_SUCCESS", array("MESSAGE" => "SMS config saved. Send a test SMS from outbox to verify provider response.")));
    }

    public function templates() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_SMS_TEMPLATES . " WHERE IS_ACTIVE = 1 ORDER BY ID DESC LIMIT 500");
        $stmt->execute(array());
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function save_template() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $code = strtoupper(trim($this->arr($arr, "TEMPLATE_CODE", "")));
        $message = trim($this->arr($arr, "MESSAGE_TEXT", ""));
        if ($code === "" || $message === "") {
            echo json_encode($this->response(0, "TEMPLATE_CODE_MESSAGE_REQUIRED"));
            return;
        }
        $data = array(
            "APP_CODE" => $this->appCode,
            "TEMPLATE_CODE" => $code,
            "TITLE" => trim($this->arr($arr, "TITLE", $code)),
            "MESSAGE_TEXT" => $message,
            "VARIABLES_JSON" => $this->arr($arr, "VARIABLES_JSON", ""),
            "DLT_TEMPLATE_ID" => trim($this->arr($arr, "DLT_TEMPLATE_ID", "")),
            "STATUS" => strtoupper(trim($this->arr($arr, "STATUS", "ACTIVE"))),
            "UPDATE_ON" => time(),
            "IS_ACTIVE" => 1
        );
        $id = intval($this->arr($arr, "ID", 0));
        $save = new DbCompanySave($this->database);
        if ($id > 0) {
            $save->set_table(tableName::T_SMS_TEMPLATES)->set_columns($data)->update(array("ID" => $id));
            echo json_encode($this->response($id, "TXN_UPDATED", array("ID" => $id)));
            return;
        }
        $data["CREATE_ON"] = time();
        $id = $save->set_table(tableName::T_SMS_TEMPLATES)->set_columns($data)->insert();
        echo json_encode($this->response($id > 0 ? 1 : 0, $id > 0 ? "TXN_SUCCESS" : "TXN_FAILED", array("ID" => $id)));
    }

    public function outbox() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        if (!$arr) {
            $arr = filter_input_array(INPUT_GET);
        }
        $where = array("IS_ACTIVE = ?");
        $params = array(1);
        $status = strtoupper(trim($this->arr($arr, "STATUS", "")));
        $search = trim($this->arr($arr, "SEARCH", ""));
        if ($status !== "") {
            $where[] = "STATUS = ?";
            $params[] = $status;
        }
        if ($search !== "") {
            $where[] = "(TO_NUMBER LIKE ? OR MESSAGE_TEXT LIKE ? OR LAST_ERROR LIKE ?)";
            $term = "%" . $search . "%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_SMS_OUTBOX . " WHERE " . implode(" AND ", $where) . " ORDER BY ID DESC LIMIT 500");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function queue_sms() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $id = $this->upsertOutbox(filter_input_array(INPUT_POST), "QUEUED");
        echo json_encode($this->response($id > 0 ? 1 : 0, $id > 0 ? "SMS_QUEUED" : "SMS_QUEUE_FAILED", array("ID" => $id)));
    }

    public function send_outbox() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $id = intval($this->arr($arr, "ID", 0));
        if ($id <= 0) {
            $id = $this->upsertOutbox($arr, "QUEUED");
        }
        $result = $this->sendOutboxRow($id);
        echo json_encode($this->response($result["SUCCESS"] > 0 ? 1 : 0, $result["MESSAGE"], $result));
    }

    public function queue_invoice_sms() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $master = $this->voucherMasterById(intval($this->arr($arr, "MASTER_ID", $this->arr($arr, "ID", 0))));
        if (!$master) {
            echo json_encode($this->response(0, "INVOICE_NOT_FOUND"));
            return;
        }
        $ledger = $this->ledgerForVoucher($master);
        $phone = trim($this->arr($arr, "TO_NUMBER", ""));
        if ($phone === "" && $ledger) {
            $phone = trim($this->arr($ledger, "PHONE_NO", $this->arr($ledger, "MOBILE", $this->arr($ledger, "PHONE", ""))));
        }
        $phone = $this->normalizePhone($phone);
        if ($phone === "") {
            echo json_encode($this->response(0, "LEDGER_PHONE_NOT_FOUND"));
            return;
        }
        $company = $auth->getResult();
        $message = trim($this->arr($arr, "MESSAGE_TEXT", ""));
        if ($message === "") {
            $message = $this->invoiceSmsText($master, $ledger, $company);
        }
        $id = $this->upsertOutbox(array(
            "TO_NUMBER" => $phone,
            "MESSAGE_TEXT" => $message,
            "TEMPLATE_CODE" => $this->arr($arr, "TEMPLATE_CODE", "INVOICE"),
            "DLT_TEMPLATE_ID" => $this->arr($arr, "DLT_TEMPLATE_ID", ""),
            "ENTITY_TYPE" => "INVOICE",
            "ENTITY_ID" => intval($master["ID"])
        ), "QUEUED");
        if ($id <= 0) {
            echo json_encode($this->response(0, "SMS_QUEUE_FAILED"));
            return;
        }
        (new DbCompanySave($this->database))->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(array(
            "IS_SMS" => 1,
            "SMS_ON" => time(),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ))->update(array("ID" => intval($master["ID"])));
        $this->writeSyncLog("QUEUE_INVOICE_SMS", "SUCCESS", 1, 1, 0, "Invoice SMS queued");
        echo json_encode($this->response(1, "INVOICE_SMS_QUEUED", array("ID" => $id, "MASTER_ID" => intval($master["ID"]), "TO_NUMBER" => $phone)));
    }

    public function webhook($companyUuid = "") {
        $rawBody = file_get_contents("php://input");
        $payload = json_decode($rawBody, true);
        $auth = new OpenAuth();
        if (!$auth->cronJob($companyUuid)) {
            http_response_code(401);
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            http_response_code(503);
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $messageId = $this->arr($payload, "message_id", $this->arr($payload, "id", ""));
        $status = strtoupper($this->arr($payload, "status", "RECEIVED"));
        $outboxId = intval($this->arr($payload, "outbox_id", 0));
        if ($outboxId <= 0 && $messageId !== "") {
            $row = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_SMS_OUTBOX)->where(array("PROVIDER_MESSAGE_ID" => $messageId, "IS_ACTIVE" => 1))->fetchRow();
            if ($row) {
                $outboxId = intval($row["ID"]);
            }
        }
        $this->saveDeliveryLog($outboxId, $messageId, "WEBHOOK", $status, $rawBody, "");
        if ($outboxId > 0) {
            $updates = array("STATUS" => $status, "UPDATE_ON" => time());
            if ($status === "DELIVERED") {
                $updates["DELIVERED_ON"] = time();
            }
            (new DbCompanySave($this->database))->set_table(tableName::T_SMS_OUTBOX)->set_columns($updates)->update(array("ID" => $outboxId));
        }
        echo json_encode($this->response(1, "TXN_SUCCESS"));
    }

    private function upsertOutbox($arr, $status) {
        if (!is_array($arr)) {
            $arr = array();
        }
        $config = $this->getConfig();
        $id = intval($this->arr($arr, "ID", 0));
        $to = $this->normalizePhone($this->arr($arr, "TO_NUMBER", ""));
        $message = trim($this->arr($arr, "MESSAGE_TEXT", ""));
        if ($to === "" || $message === "") {
            return 0;
        }
        $data = array(
            "APP_CODE" => $this->appCode,
            "PROVIDER_CODE" => $config["PROVIDER_CODE"],
            "TO_NUMBER" => $to,
            "SENDER_ID" => trim($this->arr($arr, "SENDER_ID", $config["SENDER_ID"])),
            "TEMPLATE_CODE" => strtoupper(trim($this->arr($arr, "TEMPLATE_CODE", ""))),
            "DLT_TEMPLATE_ID" => trim($this->arr($arr, "DLT_TEMPLATE_ID", "")),
            "MESSAGE_TEXT" => $message,
            "ENTITY_TYPE" => strtoupper(trim($this->arr($arr, "ENTITY_TYPE", ""))),
            "ENTITY_ID" => intval($this->arr($arr, "ENTITY_ID", 0)),
            "STATUS" => $status,
            "QUEUED_ON" => time(),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );
        $save = new DbCompanySave($this->database);
        if ($id > 0) {
            $row = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_SMS_OUTBOX)->where(array("ID" => $id, "IS_ACTIVE" => 1))->fetchRow();
            if ($row) {
                $save->set_table(tableName::T_SMS_OUTBOX)->set_columns($data)->update(array("ID" => $id));
                return $id;
            }
        }
        $data["CREATE_ON"] = time();
        $data["CREATE_BY"] = $this->userId;
        return $save->set_table(tableName::T_SMS_OUTBOX)->set_columns($data)->insert();
    }

    private function sendOutboxRow($id) {
        $row = (new DbCompanyLoader($this->database))->select(array(" * "), tableName::T_SMS_OUTBOX)->where(array("ID" => intval($id), "IS_ACTIVE" => 1))->fetchRow();
        if (!$row) {
            return array("SUCCESS" => 0, "MESSAGE" => "SMS_NOT_FOUND");
        }
        $config = $this->getConfig();
        if ($config["API_URL"] === "") {
            return array("SUCCESS" => 0, "MESSAGE" => "SMS_CONFIG_REQUIRED", "ID" => intval($id));
        }
        $payload = $this->buildProviderPayload($row, $config);
        $resp = $this->providerRequest($config, $payload);
        $success = $this->providerSuccess($resp, $config);
        $messageId = $this->providerMessageId($resp, $config);
        $status = $success ? "SENT" : "FAILED";
        (new DbCompanySave($this->database))->set_table(tableName::T_SMS_OUTBOX)->set_columns(array(
            "STATUS" => $status,
            "PROVIDER_MESSAGE_ID" => $success ? $messageId : "",
            "REQUEST_JSON" => json_encode($payload),
            "RESPONSE_JSON" => json_encode($this->arr($resp, "RS", array())),
            "LAST_ERROR" => $success ? "" : $resp["MESSAGE"],
            "SENT_ON" => $success ? time() : 0,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ))->update(array("ID" => intval($id)));
        $this->writeSyncLog("SEND_SMS", $success ? "SUCCESS" : "FAILED", 1, $success ? 1 : 0, $success ? 0 : 1, $success ? "SMS sent" : $resp["MESSAGE"]);
        return array("SUCCESS" => $success ? 1 : 0, "MESSAGE" => $success ? "SMS_SENT" : $resp["MESSAGE"], "ID" => intval($id), "PROVIDER_MESSAGE_ID" => $messageId, "RS" => $this->arr($resp, "RS", array()));
    }

    private function buildProviderPayload($row, $config) {
        $payload = array();
        $payload[$config["PARAM_TO"]] = $row["TO_NUMBER"];
        $payload[$config["PARAM_MESSAGE"]] = $row["MESSAGE_TEXT"];
        if ($config["PARAM_SENDER"] !== "" && $row["SENDER_ID"] !== "") {
            $payload[$config["PARAM_SENDER"]] = $row["SENDER_ID"];
        }
        if ($config["PARAM_ROUTE"] !== "" && $config["DEFAULT_ROUTE"] !== "") {
            $payload[$config["PARAM_ROUTE"]] = $config["DEFAULT_ROUTE"];
        }
        if ($config["PARAM_DLT"] !== "" && $row["DLT_TEMPLATE_ID"] !== "") {
            $payload[$config["PARAM_DLT"]] = $row["DLT_TEMPLATE_ID"];
        }
        if ($config["API_KEY"] !== "") {
            $payload["apikey"] = $config["API_KEY"];
        }
        return $payload;
    }

    private function providerRequest($config, $payload) {
        if (!function_exists("curl_init")) {
            return array("SUCCESS" => 0, "MESSAGE" => "CURL_NOT_AVAILABLE", "RS" => array());
        }
        $method = $config["HTTP_METHOD"] === "GET" ? "GET" : "POST";
        $url = $config["API_URL"];
        if ($method === "GET") {
            $url .= (strpos($url, "?") === false ? "?" : "&") . http_build_query($payload);
        }
        $headers = array("Content-Type: application/json");
        if ($config["AUTH_TOKEN"] !== "" && $config["AUTH_HEADER"] !== "") {
            $headers[] = $config["AUTH_HEADER"] . ": " . $config["AUTH_PREFIX"] . $config["AUTH_TOKEN"];
        }
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($method !== "GET") {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
        curl_close($ch);
        if ($errno > 0) {
            return array("SUCCESS" => 0, "MESSAGE" => $error, "RS" => array());
        }
        $json = json_decode($raw, true);
        if ($httpCode >= 200 && $httpCode < 300) {
            return array("SUCCESS" => 1, "MESSAGE" => "TXN_SUCCESS", "RS" => is_array($json) ? $json : array("RAW" => $raw));
        }
        return array("SUCCESS" => 0, "MESSAGE" => "HTTP_" . $httpCode, "RS" => is_array($json) ? $json : array("RAW" => $raw));
    }

    private function providerSuccess($resp, $config) {
        if ($resp["SUCCESS"] <= 0) {
            return false;
        }
        if ($config["SUCCESS_KEY"] === "") {
            return true;
        }
        $value = $this->dotValue($resp["RS"], $config["SUCCESS_KEY"]);
        if ($config["SUCCESS_VALUE"] === "") {
            return trim((string) $value) !== "";
        }
        return strtolower(trim((string) $value)) === strtolower(trim($config["SUCCESS_VALUE"]));
    }

    private function providerMessageId($resp, $config) {
        if ($config["MESSAGE_ID_KEY"] !== "") {
            return trim((string) $this->dotValue($this->arr($resp, "RS", array()), $config["MESSAGE_ID_KEY"]));
        }
        $rs = $this->arr($resp, "RS", array());
        return trim((string) $this->arr($rs, "message_id", $this->arr($rs, "id", "")));
    }

    private function dotValue($arr, $path) {
        $value = $arr;
        foreach (explode(".", $path) as $key) {
            if (is_array($value) && isset($value[$key])) {
                $value = $value[$key];
            } else {
                return "";
            }
        }
        return $value;
    }

    private function voucherMasterById($id) {
        return (new DbCompanyLoader($this->database))->select(array(" * "), tableName::T_INV_VOUCHER_MASTER)->where(array("ID" => intval($id), "IS_ACTIVE" => 1))->fetchRow();
    }

    private function ledgerForVoucher($master) {
        $ledgerId = intval($this->arr($master, "LEDGER_ID", 0));
        if ($ledgerId <= 0) {
            $ledgerId = intval($this->arr($master, "CR_LEDGER_ID", 0));
        }
        if ($ledgerId <= 0) {
            $ledgerId = intval($this->arr($master, "DR_LEDGER_ID", 0));
        }
        if ($ledgerId <= 0) {
            return false;
        }
        return (new DbCompanyLoader($this->database))->select(array(" * "), tableName::T_LEDGER_MASTER)->where(array("ID" => $ledgerId, "IS_ACTIVE" => 1))->fetchRow();
    }

    private function invoiceSmsText($master, $ledger, $company) {
        $name = $ledger ? trim($this->arr($ledger, "LEDGER_NAME", "")) : "Customer";
        if ($name === "") {
            $name = "Customer";
        }
        $companyName = trim($this->arr($company, "COMPANY_NAME", ""));
        if ($companyName === "") {
            $companyName = "Our Team";
        }
        $amount = number_format(floatval($this->arr($master, "GRAND_TOTAL", $this->arr($master, "TOTAL_AMOUNT", 0))), 2);
        return "Dear " . $name . ", invoice " . $this->arr($master, "VCH_NO", "") . " for Rs. " . $amount . " has been generated. Regards, " . $companyName;
    }

    private function normalizePhone($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone) === 10) {
            return "91" . $phone;
        }
        return $phone;
    }

    private function getConfig() {
        return array(
            "PROVIDER_CODE" => $this->getSecret("PROVIDER_CODE") ? $this->getSecret("PROVIDER_CODE") : "CUSTOM",
            "API_URL" => $this->getSecret("API_URL"),
            "HTTP_METHOD" => $this->getSecret("HTTP_METHOD") ? $this->getSecret("HTTP_METHOD") : "POST",
            "API_KEY" => $this->getSecret("API_KEY"),
            "AUTH_TOKEN" => $this->getSecret("AUTH_TOKEN"),
            "AUTH_HEADER" => $this->getSecret("AUTH_HEADER") ? $this->getSecret("AUTH_HEADER") : "Authorization",
            "AUTH_PREFIX" => $this->getSecret("AUTH_PREFIX") ? $this->getSecret("AUTH_PREFIX") : "Bearer ",
            "SENDER_ID" => $this->getSecret("SENDER_ID"),
            "DEFAULT_ROUTE" => $this->getSecret("DEFAULT_ROUTE"),
            "PARAM_TO" => $this->getSecret("PARAM_TO") ? $this->getSecret("PARAM_TO") : "to",
            "PARAM_MESSAGE" => $this->getSecret("PARAM_MESSAGE") ? $this->getSecret("PARAM_MESSAGE") : "message",
            "PARAM_SENDER" => $this->getSecret("PARAM_SENDER") ? $this->getSecret("PARAM_SENDER") : "sender",
            "PARAM_ROUTE" => $this->getSecret("PARAM_ROUTE") ? $this->getSecret("PARAM_ROUTE") : "route",
            "PARAM_DLT" => $this->getSecret("PARAM_DLT") ? $this->getSecret("PARAM_DLT") : "template_id",
            "SUCCESS_KEY" => $this->getSecret("SUCCESS_KEY"),
            "SUCCESS_VALUE" => $this->getSecret("SUCCESS_VALUE"),
            "MESSAGE_ID_KEY" => $this->getSecret("MESSAGE_ID_KEY")
        );
    }

    private function tablesReady() {
        $db = new TableMigrator($this->database);
        return $db->tableExists(tableName::T_INTEGRATION_CONNECTIONS)
                && $db->tableExists(tableName::T_INTEGRATION_SECRETS)
                && $db->tableExists(tableName::T_INTEGRATION_SYNC_LOGS)
                && $db->tableExists(tableName::T_SMS_TEMPLATES)
                && $db->tableExists(tableName::T_SMS_OUTBOX)
                && $db->tableExists(tableName::T_SMS_DELIVERY_LOGS);
    }

    private function getSecret($key) {
        $row = (new DbCompanyLoader($this->database))->select(array("SECRET_VALUE"), tableName::T_INTEGRATION_SECRETS)->where(array("APP_CODE" => $this->appCode, "SECRET_KEY" => $key, "IS_ACTIVE" => 1))->fetchRow();
        return $row ? trim($row["SECRET_VALUE"]) : "";
    }

    private function saveSecret($key, $value) {
        $row = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_INTEGRATION_SECRETS)->where(array("APP_CODE" => $this->appCode, "SECRET_KEY" => $key, "IS_ACTIVE" => 1))->fetchRow();
        $save = new DbCompanySave($this->database);
        if ($row) {
            return $save->set_table(tableName::T_INTEGRATION_SECRETS)->set_columns(array("SECRET_VALUE" => $value, "UPDATE_ON" => time()))->update(array("ID" => $row["ID"]));
        }
        return $save->set_table(tableName::T_INTEGRATION_SECRETS)->set_columns(array("APP_CODE" => $this->appCode, "SECRET_KEY" => $key, "SECRET_VALUE" => $value, "CREATE_ON" => time(), "UPDATE_ON" => time(), "IS_ACTIVE" => 1))->insert();
    }

    private function upsertConnection($status, $authType, $lastError = "") {
        $row = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_INTEGRATION_CONNECTIONS)->where(array("APP_CODE" => $this->appCode, "IS_ACTIVE" => 1))->fetchRow();
        $data = array("STATUS" => $status, "AUTH_TYPE" => $authType, "LAST_ERROR" => $lastError, "UPDATE_ON" => time(), "UPDATE_BY" => $this->userId);
        $save = new DbCompanySave($this->database);
        if ($row) {
            return $save->set_table(tableName::T_INTEGRATION_CONNECTIONS)->set_columns($data)->update(array("ID" => $row["ID"]));
        }
        $data["APP_CODE"] = $this->appCode;
        $data["CREATE_ON"] = time();
        $data["CREATE_BY"] = $this->userId;
        $data["IS_ACTIVE"] = 1;
        return $save->set_table(tableName::T_INTEGRATION_CONNECTIONS)->set_columns($data)->insert();
    }

    private function writeSyncLog($type, $status, $total, $success, $failed, $message) {
        return (new DbCompanySave($this->database))->set_table(tableName::T_INTEGRATION_SYNC_LOGS)->set_columns(array(
            "APP_CODE" => $this->appCode,
            "SYNC_TYPE" => $type,
            "STATUS" => $status,
            "TOTAL_ROWS" => $total,
            "SUCCESS_ROWS" => $success,
            "FAILED_ROWS" => $failed,
            "MESSAGE" => $message,
            "STARTED_ON" => time(),
            "FINISHED_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ))->insert();
    }

    private function saveDeliveryLog($outboxId, $messageId, $type, $status, $payload, $message) {
        return (new DbCompanySave($this->database))->set_table(tableName::T_SMS_DELIVERY_LOGS)->set_columns(array(
            "APP_CODE" => $this->appCode,
            "OUTBOX_ID" => intval($outboxId),
            "PROVIDER_MESSAGE_ID" => $messageId,
            "EVENT_TYPE" => $type,
            "STATUS" => $status,
            "PAYLOAD_JSON" => $payload,
            "MESSAGE" => $message,
            "RECEIVED_ON" => time(),
            "IS_ACTIVE" => 1
        ))->insert();
    }

    private function arr($arr, $key, $default = null) {
        if (is_array($arr) && isset($arr[$key])) {
            return $arr[$key];
        }
        return $default;
    }

    private function response($success = 0, $message = "TXN_FAILED", $rs = array()) {
        return array("SUCCESS" => $success, "MASSAGE" => $message, "RS" => $rs);
    }
}
