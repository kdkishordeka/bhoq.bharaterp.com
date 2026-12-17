<?php

class whatsapp_cloud extends Controller {

    private $database = null;
    private $userId = 1;
    private $appCode = "WHATSAPP_CLOUD";
    private $graphVersion = "v20.0";

    public function health() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->moduleEnabled()) {
            echo json_encode($this->response(0, OpenMarketing::MODULE_DISABLED));
            return;
        }
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $pdo = new TableMigrator($this->database);
        $config = $this->getConfig();
        $metrics = [
            "TEMPLATES" => $this->scalarSql($pdo, "SELECT COUNT(*) FROM " . tableName::T_WHATSAPP_TEMPLATES . " WHERE IS_ACTIVE = 1"),
            "OUTBOX_TOTAL" => $this->scalarSql($pdo, "SELECT COUNT(*) FROM " . tableName::T_WHATSAPP_OUTBOX . " WHERE IS_ACTIVE = 1"),
            "OUTBOX_FAILED" => $this->scalarSql($pdo, "SELECT COUNT(*) FROM " . tableName::T_WHATSAPP_OUTBOX . " WHERE STATUS IN ('FAILED','ERROR') AND IS_ACTIVE = 1"),
            "OUTBOX_PENDING" => $this->scalarSql($pdo, "SELECT COUNT(*) FROM " . tableName::T_WHATSAPP_OUTBOX . " WHERE STATUS IN ('QUEUED','PENDING') AND IS_ACTIVE = 1"),
            "DELIVERED" => $this->scalarSql($pdo, "SELECT COUNT(*) FROM " . tableName::T_WHATSAPP_OUTBOX . " WHERE STATUS = 'DELIVERED' AND IS_ACTIVE = 1"),
            "READ_COUNT" => $this->scalarSql($pdo, "SELECT COUNT(*) FROM " . tableName::T_WHATSAPP_OUTBOX . " WHERE STATUS = 'READ' AND IS_ACTIVE = 1"),
            "WEBHOOK_FAILED" => $this->scalarSql($pdo, "SELECT COUNT(*) FROM " . tableName::T_WHATSAPP_WEBHOOK_EVENTS . " WHERE PROCESS_STATUS IN ('FAILED','ERROR') AND IS_ACTIVE = 1"),
            "WEBHOOK_RECEIVED" => $this->scalarSql($pdo, "SELECT COUNT(*) FROM " . tableName::T_WHATSAPP_WEBHOOK_EVENTS . " WHERE IS_ACTIVE = 1"),
            "LAST_WEBHOOK_ON" => $this->scalarSql($pdo, "SELECT MAX(RECEIVED_ON) FROM " . tableName::T_WHATSAPP_WEBHOOK_EVENTS . " WHERE IS_ACTIVE = 1"),
            "LAST_SENT_ON" => $this->scalarSql($pdo, "SELECT MAX(SENT_ON) FROM " . tableName::T_WHATSAPP_OUTBOX . " WHERE IS_ACTIVE = 1")
        ];

        $checks = [];
        $checks[] = $this->healthRow("Config", "Phone Number ID and access token", ($config["PHONE_NUMBER_ID"] !== "" && $config["ACCESS_TOKEN"] !== "") ? "GOOD" : "ERROR", ($config["PHONE_NUMBER_ID"] !== "" && $config["ACCESS_TOKEN"] !== "") ? "WhatsApp Cloud credentials saved" : "Phone Number ID or access token missing", "", 0);
        $checks[] = $this->healthRow("Webhook Verify Token", "Meta webhook verification", $config["VERIFY_TOKEN"] !== "" ? "GOOD" : "WARNING", $config["VERIFY_TOKEN"] !== "" ? "Verify token is available" : "Webhook verify token is missing", "", 0);
        $checks[] = $this->healthRow("Templates", "Reusable template names", $metrics["TEMPLATES"] > 0 ? "GOOD" : "WARNING", $metrics["TEMPLATES"] . " template(s) configured", "/tally/whatsapp_cloud_templates", $metrics["TEMPLATES"]);
        $checks[] = $this->healthRow("Outbox Failures", "Failed WhatsApp sends", $metrics["OUTBOX_FAILED"] > 0 ? "ERROR" : "GOOD", $metrics["OUTBOX_FAILED"] . " failed message(s)", "/tally/whatsapp_cloud_outbox", $metrics["OUTBOX_FAILED"]);
        $checks[] = $this->healthRow("Webhook Failures", "Failed webhook processing", $metrics["WEBHOOK_FAILED"] > 0 ? "ERROR" : "GOOD", $metrics["WEBHOOK_FAILED"] . " failed webhook event(s)", "/tally/whatsapp_cloud_webhooks", $metrics["WEBHOOK_FAILED"]);

        $overall = "GOOD";
        foreach ($checks as $check) {
            if ($check["STATUS"] === "ERROR") {
                $overall = "ERROR";
                break;
            }
            if ($check["STATUS"] === "WARNING") {
                $overall = "WARNING";
            }
        }

        echo json_encode($this->response(1, "TXN_SUCCESS", [
            "OVERALL_STATUS" => $overall,
            "METRICS" => $metrics,
            "CHECKS" => $checks
        ]));
    }

    public function templates() {
        Session::apiHeader();
        if (!$this->authApi()) {
            return;
        }
        $rows = (new DbCompanyLoader($this->database))->select([" * "], tableName::T_WHATSAPP_TEMPLATES)
                ->where(["IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->fetchAll();
        echo json_encode($this->response(count($rows), "TXN_SUCCESS", $rows));
    }

    public function save_template() {
        Session::apiHeader();
        if (!$this->authApi(true)) {
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $id = intval($this->arr($arr, "ID", 0));
        $name = trim($this->arr($arr, "TEMPLATE_NAME", ""));
        if ($name === "") {
            echo json_encode($this->response(0, "TEMPLATE_NAME_REQUIRED"));
            return;
        }
        $data = [
            "APP_CODE" => $this->appCode,
            "TEMPLATE_NAME" => $name,
            "LANGUAGE_CODE" => trim($this->arr($arr, "LANGUAGE_CODE", "en_US")),
            "CATEGORY" => trim($this->arr($arr, "CATEGORY", "")),
            "DESCRIPTION" => trim($this->arr($arr, "DESCRIPTION", "")),
            "VARIABLES_JSON" => trim($this->arr($arr, "VARIABLES_JSON", "")),
            "STATUS" => trim($this->arr($arr, "STATUS", "ACTIVE")),
            "UPDATE_ON" => time(),
            "IS_ACTIVE" => 1
        ];
        $save = new DbCompanySave($this->database);
        if ($id > 0) {
            $ok = $save->set_table(tableName::T_WHATSAPP_TEMPLATES)->set_columns($data)->update(["ID" => $id]);
            echo json_encode($this->response($ok ? $id : 0, $ok ? "TXN_UPDATED" : "TXN_FAILED"));
            return;
        }
        $data["CREATE_ON"] = time();
        $newId = $save->set_table(tableName::T_WHATSAPP_TEMPLATES)->set_columns($data)->insert();
        echo json_encode($this->response($newId, $newId ? "TXN_INSERTED" : "TXN_FAILED"));
    }

    public function outbox() {
        Session::apiHeader();
        if (!$this->authApi()) {
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $status = strtoupper(trim($this->arr($arr, "STATUS", "")));
        $search = trim($this->arr($arr, "SEARCH", ""));
        $where = ["IS_ACTIVE = 1"];
        $params = [];
        if ($status !== "") {
            $where[] = "STATUS = ?";
            $params[] = $status;
        }
        if ($search !== "") {
            $where[] = "(TO_NUMBER LIKE ? OR TEMPLATE_NAME LIKE ? OR PROVIDER_MESSAGE_ID LIKE ? OR LAST_ERROR LIKE ?)";
            $like = "%" . $search . "%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_WHATSAPP_OUTBOX . " WHERE " . implode(" AND ", $where) . " ORDER BY ID DESC LIMIT 500");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(count($rows), "TXN_SUCCESS", $rows));
    }

    public function webhook_events() {
        Session::apiHeader();
        if (!$this->authApi()) {
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $status = strtoupper(trim($this->arr($arr, "PROCESS_STATUS", "")));
        $where = ["IS_ACTIVE = 1"];
        $params = [];
        if ($status !== "") {
            $where[] = "PROCESS_STATUS = ?";
            $params[] = $status;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_WHATSAPP_WEBHOOK_EVENTS . " WHERE " . implode(" AND ", $where) . " ORDER BY ID DESC LIMIT 500");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(count($rows), "TXN_SUCCESS", $rows));
    }

    public function inbox() {
        Session::apiHeader();
        if (!$this->authApi()) {
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $search = trim($this->arr($arr, "SEARCH", ""));
        $where = ["EVENT_TYPE = 'MESSAGE'", "IS_ACTIVE = 1"];
        $params = [];
        if ($search !== "") {
            $where[] = "(FROM_NUMBER LIKE ? OR PROVIDER_MESSAGE_ID LIKE ? OR MESSAGE LIKE ?)";
            $like = "%" . $search . "%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_WHATSAPP_WEBHOOK_EVENTS . " WHERE " . implode(" AND ", $where) . " ORDER BY RECEIVED_ON DESC LIMIT 500");
        $stmt->execute($params);
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $threads = [];
        foreach ($events as $event) {
            $from = trim($event["FROM_NUMBER"]);
            if ($from === "") {
                $from = "UNKNOWN";
            }
            if (!isset($threads[$from])) {
                $threads[$from] = [
                    "FROM_NUMBER" => $from,
                    "LATEST_MESSAGE" => "",
                    "LATEST_STATUS" => "",
                    "LATEST_RECEIVED_ON" => 0,
                    "MESSAGE_COUNT" => 0,
                    "EVENTS" => []
                ];
            }
            $messageText = $this->webhookMessageText($event["PAYLOAD_JSON"], $event["PROVIDER_MESSAGE_ID"]);
            $event["MESSAGE_TEXT"] = $messageText;
            $threads[$from]["MESSAGE_COUNT"]++;
            $threads[$from]["EVENTS"][] = $event;
            if (intval($event["RECEIVED_ON"]) >= intval($threads[$from]["LATEST_RECEIVED_ON"])) {
                $threads[$from]["LATEST_MESSAGE"] = $messageText;
                $threads[$from]["LATEST_STATUS"] = $event["STATUS"];
                $threads[$from]["LATEST_RECEIVED_ON"] = intval($event["RECEIVED_ON"]);
            }
        }
        usort($threads, function($a, $b) {
            return intval($b["LATEST_RECEIVED_ON"]) - intval($a["LATEST_RECEIVED_ON"]);
        });
        echo json_encode($this->response(count($threads), "TXN_SUCCESS", array_values($threads)));
    }

    public function delivery_analytics() {
        Session::apiHeader();
        if (!$this->authApi()) {
            return;
        }
        $pdo = new TableMigrator($this->database);
        $summary = $this->fetchRowSql($pdo, "
            SELECT
                COUNT(*) AS TOTAL,
                SUM(CASE WHEN STATUS = 'SENT' THEN 1 ELSE 0 END) AS SENT,
                SUM(CASE WHEN STATUS = 'DELIVERED' THEN 1 ELSE 0 END) AS DELIVERED,
                SUM(CASE WHEN STATUS = 'READ' THEN 1 ELSE 0 END) AS READ_COUNT,
                SUM(CASE WHEN STATUS IN ('FAILED','ERROR') THEN 1 ELSE 0 END) AS FAILED,
                SUM(CASE WHEN STATUS IN ('QUEUED','PENDING') THEN 1 ELSE 0 END) AS QUEUED
            FROM " . tableName::T_WHATSAPP_OUTBOX . "
            WHERE IS_ACTIVE = 1
        ");
        $templateRows = $this->fetchAllSql($pdo, "
            SELECT
                TEMPLATE_NAME,
                COUNT(*) AS TOTAL,
                SUM(CASE WHEN STATUS = 'SENT' THEN 1 ELSE 0 END) AS SENT,
                SUM(CASE WHEN STATUS = 'DELIVERED' THEN 1 ELSE 0 END) AS DELIVERED,
                SUM(CASE WHEN STATUS = 'READ' THEN 1 ELSE 0 END) AS READ_COUNT,
                SUM(CASE WHEN STATUS IN ('FAILED','ERROR') THEN 1 ELSE 0 END) AS FAILED
            FROM " . tableName::T_WHATSAPP_OUTBOX . "
            WHERE IS_ACTIVE = 1
            GROUP BY TEMPLATE_NAME
            ORDER BY TOTAL DESC, TEMPLATE_NAME ASC
        ");
        $failureRows = $this->fetchAllSql($pdo, "
            SELECT LAST_ERROR, COUNT(*) AS TOTAL
            FROM " . tableName::T_WHATSAPP_OUTBOX . "
            WHERE STATUS IN ('FAILED','ERROR') AND IS_ACTIVE = 1
            GROUP BY LAST_ERROR
            ORDER BY TOTAL DESC
            LIMIT 25
        ");
        $recentRows = $this->fetchAllSql($pdo, "
            SELECT ID, TO_NUMBER, TEMPLATE_NAME, STATUS, PROVIDER_MESSAGE_ID, LAST_ERROR, SENT_ON, DELIVERED_ON, READ_ON, CREATE_ON
            FROM " . tableName::T_WHATSAPP_OUTBOX . "
            WHERE IS_ACTIVE = 1
            ORDER BY ID DESC
            LIMIT 100
        ");
        echo json_encode($this->response(1, "TXN_SUCCESS", [
            "SUMMARY" => $this->withRates($summary),
            "BY_TEMPLATE" => $this->withRowRates($templateRows),
            "FAILURES" => $failureRows,
            "RECENT" => $recentRows
        ]));
    }

    public function retry_outbox() {
        Session::apiHeader();
        if (!$this->authApi(true)) {
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $id = intval($this->arr($arr, "ID", 0));
        $row = (new DbCompanyLoader($this->database))->select([" * "], tableName::T_WHATSAPP_OUTBOX)
                ->where(["ID" => $id, "IS_ACTIVE" => 1])
                ->fetchRow();
        if (!$row) {
            echo json_encode($this->response(0, "OUTBOX_NOT_FOUND"));
            return;
        }
        $config = $this->getConfig();
        if ($config["PHONE_NUMBER_ID"] === "" || $config["ACCESS_TOKEN"] === "") {
            echo json_encode($this->response(0, "WHATSAPP_CONFIG_REQUIRED"));
            return;
        }
        $payload = json_decode($row["REQUEST_JSON"], true);
        if (!is_array($payload)) {
            echo json_encode($this->response(0, "REQUEST_JSON_INVALID"));
            return;
        }
        $url = "https://graph.facebook.com/" . $this->graphVersion . "/" . rawurlencode($config["PHONE_NUMBER_ID"]) . "/messages";
        $resp = $this->graphRequest("POST", $url, $payload, $config["ACCESS_TOKEN"]);
        $messageId = isset($resp["RS"]["messages"][0]["id"]) ? $resp["RS"]["messages"][0]["id"] : "";
        $status = $resp["SUCCESS"] > 0 ? "SENT" : "FAILED";
        (new DbCompanySave($this->database))->set_table(tableName::T_WHATSAPP_OUTBOX)->set_columns([
            "PROVIDER_MESSAGE_ID" => $messageId,
            "STATUS" => $status,
            "RESPONSE_JSON" => json_encode($resp["RS"]),
            "LAST_ERROR" => $resp["SUCCESS"] > 0 ? "" : $resp["MESSAGE"],
            "SENT_ON" => $resp["SUCCESS"] > 0 ? time() : 0,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ])->update(["ID" => $id]);
        $this->writeSyncLog("RETRY_WHATSAPP_OUTBOX", $resp["SUCCESS"] > 0 ? "SUCCESS" : "FAILED", 1, $resp["SUCCESS"] > 0 ? 1 : 0, $resp["SUCCESS"] > 0 ? 0 : 1, $resp["MESSAGE"]);
        echo json_encode($this->response($resp["SUCCESS"] > 0 ? 1 : 0, $resp["SUCCESS"] > 0 ? "TXN_SUCCESS" : "WHATSAPP_SEND_FAILED", $resp));
    }

    public function send_template() {
        Session::apiHeader();
        if (!$this->authApi(true)) {
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $to = $this->normalizePhone($this->arr($arr, "TO_NUMBER", ""));
        $templateName = trim($this->arr($arr, "TEMPLATE_NAME", ""));
        $languageCode = trim($this->arr($arr, "LANGUAGE_CODE", "en_US"));
        $paramsJson = trim($this->arr($arr, "PARAMS_JSON", "[]"));
        if ($to === "") {
            echo json_encode($this->response(0, "TO_NUMBER_REQUIRED"));
            return;
        }
        if ($templateName === "") {
            echo json_encode($this->response(0, "TEMPLATE_NAME_REQUIRED"));
            return;
        }
        $params = json_decode($paramsJson, true);
        if (!is_array($params)) {
            echo json_encode($this->response(0, "PARAMS_JSON_INVALID"));
            return;
        }
        $config = $this->getConfig();
        if ($config["PHONE_NUMBER_ID"] === "" || $config["ACCESS_TOKEN"] === "") {
            echo json_encode($this->response(0, "WHATSAPP_CONFIG_REQUIRED"));
            return;
        }

        $payload = $this->templatePayload($to, $templateName, $languageCode === "" ? "en_US" : $languageCode, $params);
        $url = "https://graph.facebook.com/" . $this->graphVersion . "/" . rawurlencode($config["PHONE_NUMBER_ID"]) . "/messages";
        $resp = $this->graphRequest("POST", $url, $payload, $config["ACCESS_TOKEN"]);
        $messageId = isset($resp["RS"]["messages"][0]["id"]) ? $resp["RS"]["messages"][0]["id"] : "";
        $status = $resp["SUCCESS"] > 0 ? "SENT" : "FAILED";

        $outboxId = (new DbCompanySave($this->database))->set_table(tableName::T_WHATSAPP_OUTBOX)->set_columns([
            "APP_CODE" => $this->appCode,
            "TO_NUMBER" => $to,
            "TEMPLATE_NAME" => $templateName,
            "LANGUAGE_CODE" => $languageCode === "" ? "en_US" : $languageCode,
            "MESSAGE_TYPE" => "template",
            "ENTITY_TYPE" => trim($this->arr($arr, "ENTITY_TYPE", "MANUAL")),
            "ENTITY_ID" => intval($this->arr($arr, "ENTITY_ID", 0)),
            "PAYMENT_LINK_ID" => intval($this->arr($arr, "PAYMENT_LINK_ID", 0)),
            "PROVIDER_MESSAGE_ID" => $messageId,
            "STATUS" => $status,
            "REQUEST_JSON" => json_encode($payload),
            "RESPONSE_JSON" => json_encode($resp["RS"]),
            "LAST_ERROR" => $resp["SUCCESS"] > 0 ? "" : $resp["MESSAGE"],
            "SENT_ON" => $resp["SUCCESS"] > 0 ? time() : 0,
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ])->insert();

        $this->writeSyncLog("SEND_WHATSAPP_TEMPLATE", $resp["SUCCESS"] > 0 ? "SUCCESS" : "FAILED", 1, $resp["SUCCESS"] > 0 ? 1 : 0, $resp["SUCCESS"] > 0 ? 0 : 1, $resp["SUCCESS"] > 0 ? "WhatsApp template sent" : $resp["MESSAGE"]);
        echo json_encode($this->response($resp["SUCCESS"] > 0 ? $outboxId : 0, $resp["SUCCESS"] > 0 ? "TXN_SUCCESS" : "WHATSAPP_SEND_FAILED", ["OUTBOX_ID" => $outboxId, "MESSAGE_ID" => $messageId, "GRAPH" => $resp["RS"], "ERROR" => $resp["MESSAGE"]]));
    }

    public function send_payment_link() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->moduleEnabled()) {
            echo json_encode($this->response(0, OpenMarketing::MODULE_DISABLED));
            return;
        }
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $paymentLinkId = intval($this->arr($arr, "PAYMENT_LINK_ID", 0));
        if ($paymentLinkId <= 0) {
            echo json_encode($this->response(0, "PAYMENT_LINK_ID_REQUIRED"));
            return;
        }

        $link = (new DbCompanyLoader($this->database))->select([" * "], tableName::T_PAYMENT_LINKS)
                ->where(["ID" => $paymentLinkId, "IS_ACTIVE" => 1])
                ->fetchRow();
        if (!$link) {
            echo json_encode($this->response(0, "PAYMENT_LINK_NOT_FOUND"));
            return;
        }

        $config = $this->getConfig();
        if ($config["PHONE_NUMBER_ID"] === "" || $config["ACCESS_TOKEN"] === "" || $config["PAYMENT_LINK_TEMPLATE"] === "") {
            echo json_encode($this->response(0, "WHATSAPP_CONFIG_REQUIRED"));
            return;
        }

        $to = trim($this->arr($arr, "TO_NUMBER", ""));
        if ($to === "") {
            $to = trim($link["CUSTOMER_PHONE"]);
        }
        $to = $this->normalizePhone($to);
        if ($to === "") {
            echo json_encode($this->response(0, "CUSTOMER_PHONE_REQUIRED"));
            return;
        }

        $params = [
            $link["CUSTOMER_NAME"] ?: "Customer",
            $link["VCH_NO"] ?: (string) $link["MASTER_ID"],
            number_format(floatval($link["AMOUNT"]), 2, ".", ""),
            $link["SHORT_URL"]
        ];
        $payload = $this->templatePayload($to, $config["PAYMENT_LINK_TEMPLATE"], $config["LANGUAGE_CODE"], $params);
        $url = "https://graph.facebook.com/" . $this->graphVersion . "/" . rawurlencode($config["PHONE_NUMBER_ID"]) . "/messages";
        $resp = $this->graphRequest("POST", $url, $payload, $config["ACCESS_TOKEN"]);

        $messageId = "";
        if (isset($resp["RS"]["messages"][0]["id"])) {
            $messageId = $resp["RS"]["messages"][0]["id"];
        }
        $status = $resp["SUCCESS"] > 0 ? "SENT" : "FAILED";

        $outboxId = (new DbCompanySave($this->database))->set_table(tableName::T_WHATSAPP_OUTBOX)->set_columns([
            "APP_CODE" => $this->appCode,
            "TO_NUMBER" => $to,
            "TEMPLATE_NAME" => $config["PAYMENT_LINK_TEMPLATE"],
            "LANGUAGE_CODE" => $config["LANGUAGE_CODE"],
            "MESSAGE_TYPE" => "template",
            "ENTITY_TYPE" => "PAYMENT_LINK",
            "ENTITY_ID" => intval($link["MASTER_ID"]),
            "PAYMENT_LINK_ID" => $paymentLinkId,
            "PROVIDER_MESSAGE_ID" => $messageId,
            "STATUS" => $status,
            "REQUEST_JSON" => json_encode($payload),
            "RESPONSE_JSON" => json_encode($resp["RS"]),
            "LAST_ERROR" => $resp["SUCCESS"] > 0 ? "" : $resp["MESSAGE"],
            "SENT_ON" => $resp["SUCCESS"] > 0 ? time() : 0,
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ])->insert();

        if ($resp["SUCCESS"] > 0) {
            $this->writeSyncLog("SEND_PAYMENT_LINK_WHATSAPP", "SUCCESS", 1, 1, 0, "WhatsApp sent for payment link " . $paymentLinkId);
            echo json_encode($this->response($outboxId, "TXN_SUCCESS", ["OUTBOX_ID" => $outboxId, "MESSAGE_ID" => $messageId]));
        } else {
            $this->writeSyncLog("SEND_PAYMENT_LINK_WHATSAPP", "FAILED", 1, 0, 1, $resp["MESSAGE"]);
            echo json_encode($this->response(0, "WHATSAPP_SEND_FAILED", $resp));
        }
    }

    public function webhook($companyUuid = "") {
        if ($_SERVER["REQUEST_METHOD"] === "GET") {
            $mode = isset($_GET["hub_mode"]) ? $_GET["hub_mode"] : (isset($_GET["hub.mode"]) ? $_GET["hub.mode"] : "");
            $token = isset($_GET["hub_verify_token"]) ? $_GET["hub_verify_token"] : (isset($_GET["hub.verify_token"]) ? $_GET["hub.verify_token"] : "");
            $challenge = isset($_GET["hub_challenge"]) ? $_GET["hub_challenge"] : (isset($_GET["hub.challenge"]) ? $_GET["hub.challenge"] : "");
            $auth = new OpenAuth();
            if (!$auth->cronJob($companyUuid)) {
                http_response_code(401);
                echo "UNAUTHORIZED";
                return;
            }
            $this->database = $auth->getDatabase();
            if (!$this->moduleEnabled()) {
                http_response_code(403);
                echo OpenMarketing::MODULE_DISABLED;
                return;
            }
            if ($mode === "subscribe" && hash_equals($this->getSecret("VERIFY_TOKEN"), $token)) {
                echo $challenge;
                return;
            }
            http_response_code(403);
            echo "VERIFY_FAILED";
            return;
        }

        $rawBody = file_get_contents("php://input");
        $payload = json_decode($rawBody, true);
        $auth = new OpenAuth();
        if (!$auth->cronJob($companyUuid)) {
            http_response_code(401);
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->moduleEnabled()) {
            http_response_code(403);
            echo json_encode($this->response(0, OpenMarketing::MODULE_DISABLED));
            return;
        }
        if (!$this->tablesReady()) {
            http_response_code(503);
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $signature = $this->headerValue("X-Hub-Signature-256");
        $appSecret = $this->getSecret("APP_SECRET");
        if ($appSecret !== "" && $signature !== "") {
            $expected = "sha256=" . hash_hmac("sha256", $rawBody, $appSecret);
            if (!hash_equals($expected, $signature)) {
                http_response_code(400);
                echo json_encode($this->response(0, "INVALID_SIGNATURE"));
                return;
            }
        }

        $processed = $this->processWebhookPayload($payload, $rawBody);
        echo json_encode($this->response($processed, "TXN_SUCCESS"));
    }

    private function processWebhookPayload($payload, $rawBody) {
        $count = 0;
        if (!is_array($payload) || empty($payload["entry"])) {
            return 0;
        }
        foreach ($payload["entry"] as $entry) {
            foreach ($this->arr($entry, "changes", []) as $change) {
                $value = $this->arr($change, "value", []);
                foreach ($this->arr($value, "statuses", []) as $statusRow) {
                    $messageId = $this->arr($statusRow, "id", "");
                    $status = strtoupper($this->arr($statusRow, "status", "RECEIVED"));
                    $this->saveWebhookEvent("STATUS", $messageId, "", $status, $rawBody, "PROCESSED", "");
                    $this->updateOutboxStatus($messageId, $status);
                    $count++;
                }
                foreach ($this->arr($value, "messages", []) as $messageRow) {
                    $messageId = $this->arr($messageRow, "id", "");
                    $from = $this->arr($messageRow, "from", "");
                    $this->saveWebhookEvent("MESSAGE", $messageId, $from, "RECEIVED", $rawBody, "PROCESSED", "");
                    $count++;
                }
            }
        }
        return $count;
    }

    private function updateOutboxStatus($messageId, $status) {
        if ($messageId === "") {
            return 0;
        }
        $updates = ["STATUS" => $status, "UPDATE_ON" => time()];
        if ($status === "DELIVERED") {
            $updates["DELIVERED_ON"] = time();
        }
        if ($status === "READ") {
            $updates["READ_ON"] = time();
        }
        return (new DbCompanySave($this->database))->set_table(tableName::T_WHATSAPP_OUTBOX)->set_columns($updates)->update(["PROVIDER_MESSAGE_ID" => $messageId]);
    }

    private function saveWebhookEvent($type, $messageId, $from, $status, $rawBody, $processStatus, $message) {
        return (new DbCompanySave($this->database))->set_table(tableName::T_WHATSAPP_WEBHOOK_EVENTS)->set_columns([
            "APP_CODE" => $this->appCode,
            "EVENT_TYPE" => $type,
            "PROVIDER_MESSAGE_ID" => $messageId,
            "FROM_NUMBER" => $from,
            "STATUS" => $status,
            "PAYLOAD_JSON" => $rawBody,
            "PROCESS_STATUS" => $processStatus,
            "MESSAGE" => $message,
            "RECEIVED_ON" => time(),
            "PROCESSED_ON" => time(),
            "IS_ACTIVE" => 1
        ])->insert();
    }

    private function templatePayload($to, $templateName, $languageCode, $params) {
        $parameters = [];
        foreach ($params as $param) {
            $parameters[] = ["type" => "text", "text" => (string) $param];
        }
        return [
            "messaging_product" => "whatsapp",
            "to" => $to,
            "type" => "template",
            "template" => [
                "name" => $templateName,
                "language" => ["code" => $languageCode],
                "components" => [
                    [
                        "type" => "body",
                        "parameters" => $parameters
                    ]
                ]
            ]
        ];
    }

    private function getConfig() {
        return [
            "PHONE_NUMBER_ID" => $this->getSecret("PHONE_NUMBER_ID"),
            "ACCESS_TOKEN" => $this->getSecret("ACCESS_TOKEN"),
            "VERIFY_TOKEN" => $this->getSecret("VERIFY_TOKEN"),
            "PAYMENT_LINK_TEMPLATE" => $this->getSecret("PAYMENT_LINK_TEMPLATE"),
            "LANGUAGE_CODE" => $this->getSecret("LANGUAGE_CODE") ?: "en_US"
        ];
    }

    private function tablesReady() {
        $db = new TableMigrator($this->database);
        return $db->tableExists(tableName::T_INTEGRATION_SECRETS)
                && $db->tableExists(tableName::T_INTEGRATION_SYNC_LOGS)
                && $db->tableExists(tableName::T_PAYMENT_LINKS)
                && $db->tableExists(tableName::T_WHATSAPP_TEMPLATES)
                && $db->tableExists(tableName::T_WHATSAPP_OUTBOX)
                && $db->tableExists(tableName::T_WHATSAPP_WEBHOOK_EVENTS);
    }

    private function moduleEnabled() {
        return OpenMarketing::isModuleEnabled($this->database);
    }

    private function authApi($withUser = false) {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return false;
        }
        $this->database = $auth->getDatabase();
        if (!$this->moduleEnabled()) {
            echo json_encode($this->response(0, OpenMarketing::MODULE_DISABLED));
            return false;
        }
        if ($withUser) {
            $this->userId = $auth->getUid();
        }
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return false;
        }
        return true;
    }

    private function healthRow($title, $subtitle, $status, $message, $url, $count) {
        return [
            "TITLE" => $title,
            "SUBTITLE" => $subtitle,
            "STATUS" => $status,
            "MESSAGE" => $message,
            "URL" => $url,
            "COUNT" => intval($count)
        ];
    }

    private function scalarSql($pdo, $sql, $params = array()) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return intval($stmt->fetchColumn());
    }

    private function fetchRowSql($pdo, $sql, $params = array()) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : array();
    }

    private function fetchAllSql($pdo, $sql, $params = array()) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function withRates($row) {
        $total = intval($this->arr($row, "TOTAL", 0));
        $delivered = intval($this->arr($row, "DELIVERED", 0)) + intval($this->arr($row, "READ_COUNT", 0));
        $read = intval($this->arr($row, "READ_COUNT", 0));
        $row["DELIVERY_RATE"] = $total > 0 ? round(($delivered / $total) * 100, 2) : 0;
        $row["READ_RATE"] = $total > 0 ? round(($read / $total) * 100, 2) : 0;
        return $row;
    }

    private function withRowRates($rows) {
        foreach ($rows as $i => $row) {
            $rows[$i] = $this->withRates($row);
        }
        return $rows;
    }

    private function webhookMessageText($rawJson, $messageId = "") {
        $payload = json_decode($rawJson, true);
        if (!is_array($payload)) {
            return "";
        }
        foreach ($this->arr($payload, "entry", []) as $entry) {
            foreach ($this->arr($entry, "changes", []) as $change) {
                $value = $this->arr($change, "value", []);
                foreach ($this->arr($value, "messages", []) as $message) {
                    if ($messageId !== "" && $this->arr($message, "id", "") !== $messageId) {
                        continue;
                    }
                    $type = $this->arr($message, "type", "");
                    if ($type === "text") {
                        return $this->arr($this->arr($message, "text", []), "body", "");
                    }
                    if ($type === "button") {
                        return $this->arr($this->arr($message, "button", []), "text", "");
                    }
                    if ($type === "interactive") {
                        $interactive = $this->arr($message, "interactive", []);
                        return $this->arr($this->arr($interactive, "button_reply", []), "title", $this->arr($this->arr($interactive, "list_reply", []), "title", "Interactive reply"));
                    }
                    return strtoupper($type) . " message";
                }
            }
        }
        return "";
    }

    private function graphRequest($method, $url, $payload, $token) {
        if (!function_exists("curl_init")) {
            return ["SUCCESS" => 0, "MESSAGE" => "CURL_NOT_AVAILABLE", "RS" => []];
        }
        $ch = curl_init($url);
        $headers = ["Content-Type: application/json", "Authorization: Bearer " . $token];
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
        curl_close($ch);
        if ($errno > 0) {
            return ["SUCCESS" => 0, "MESSAGE" => $error, "RS" => []];
        }
        $json = json_decode($body, true);
        if ($httpCode >= 200 && $httpCode < 300) {
            return ["SUCCESS" => 1, "MESSAGE" => "TXN_SUCCESS", "RS" => is_array($json) ? $json : ["RAW" => $body]];
        }
        $message = is_array($json) && isset($json["error"]["message"]) ? $json["error"]["message"] : "HTTP_" . $httpCode;
        return ["SUCCESS" => 0, "MESSAGE" => $message, "RS" => is_array($json) ? $json : ["RAW" => $body]];
    }

    private function getSecret($key) {
        $row = (new DbCompanyLoader($this->database))->select(["SECRET_VALUE"], tableName::T_INTEGRATION_SECRETS)
                ->where(["APP_CODE" => $this->appCode, "SECRET_KEY" => $key, "IS_ACTIVE" => 1])
                ->fetchRow();
        return $row ? trim($row["SECRET_VALUE"]) : "";
    }

    private function writeSyncLog($type, $status, $total, $success, $failed, $message) {
        return (new DbCompanySave($this->database))->set_table(tableName::T_INTEGRATION_SYNC_LOGS)->set_columns([
            "APP_CODE" => $this->appCode,
            "SYNC_TYPE" => $type,
            "STATUS" => $status,
            "TOTAL_ROWS" => $total,
            "SUCCESS_ROWS" => $success,
            "FAILED_ROWS" => $failed,
            "MESSAGE" => $message,
            "STARTED_ON" => time(),
            "FINISHED_ON" => time(),
            "CREATE_BY" => $this->userId
        ])->insert();
    }

    private function normalizePhone($phone) {
        return preg_replace('/\D+/', '', $phone);
    }

    private function headerValue($key) {
        $headers = function_exists("getallheaders") ? getallheaders() : [];
        foreach ($headers as $name => $value) {
            if (strtolower($name) === strtolower($key)) {
                return $value;
            }
        }
        $serverKey = "HTTP_" . strtoupper(str_replace("-", "_", $key));
        return isset($_SERVER[$serverKey]) ? $_SERVER[$serverKey] : "";
    }

    private function arr($arr, $key, $default = null) {
        return is_array($arr) && isset($arr[$key]) ? $arr[$key] : $default;
    }

    private function response($success = 0, $message = "TXN_FAILED", $rs = array()) {
        return ["SUCCESS" => $success, "MASSAGE" => $message, "RS" => $rs];
    }
}
