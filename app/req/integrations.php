<?php

class integrations extends Controller {

    private const ACTIVE_SYNC_FAILURE_CONDITION = "(STATUS IN ('FAILED','ERROR','PARTIAL') OR FAILED_ROWS > 0) AND COALESCE(STATUS, '') <> 'RESOLVED'";

    private $database = null;
    private $userId = 1;

    public function lists() {
        Session::apiHeader();
        $response = $this->response();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if (!$isAuth) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }

        if (!$this->integrationTablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $this->seedApps();

        $db = new DbCompanyLoader($this->database);
        $rows = $db->setQuery("
            SELECT
                a.*,
                COALESCE(c.STATUS, 'NOT_INSTALLED') AS CONNECTION_STATUS,
                COALESCE(c.AUTH_TYPE, '') AS AUTH_TYPE,
                COALESCE(c.LAST_SYNC_ON, 0) AS LAST_SYNC_ON,
                COALESCE(c.LAST_ERROR, '') AS LAST_ERROR
            FROM " . IntegrationRegistry::APPS_TABLE . " a
            LEFT JOIN " . IntegrationRegistry::CONNECTIONS_TABLE . " c
                ON c.APP_CODE = a.CODE AND c.IS_ACTIVE = 1
            WHERE a.IS_ACTIVE = 1
                AND a.CODE NOT IN ('ACCOUNTING_EXPORT', 'AMAZON', 'FLIPKART', 'SHIPROCKET', 'SHOPIFY', 'TALLY_EXPORT', 'WOOCOMMERCE')
            ORDER BY a.PRIORITY ASC, a.NAME ASC
        ")->fetchAll();

        if (is_array($rows) && count($rows) > 0) {
            foreach ($rows as $index => $row) {
                if (in_array($row["CODE"], [OpenMarketing::APP_CODE, "WHATSAPP_CLOUD"], true)
                        && !OpenMarketing::isModuleEnabled($this->database)) {
                    $rows[$index]["CONNECTION_STATUS"] = "DISABLED";
                    $rows[$index]["MODULE_DISABLED"] = true;
                }
                $rows[$index]["LINKS"] = $this->connectorLinks($row["CODE"]);
            }
            $response = $this->response(count($rows), "TXN_SUCCESS", $rows);
        }

        echo json_encode($response);
    }

    public function health() {
        Session::apiHeader();
        $response = $this->response();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if (!$isAuth) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }

        if (!$this->integrationTablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $this->seedApps();

        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("
            SELECT
                a.CODE, a.NAME, a.CATEGORY, a.PRIORITY, a.IMPLEMENTATION_STATUS,
                COALESCE(c.STATUS, 'NOT_INSTALLED') AS CONNECTION_STATUS,
                COALESCE(c.LAST_SYNC_ON, 0) AS LAST_SYNC_ON,
                COALESCE(c.LAST_ERROR, '') AS LAST_ERROR
            FROM " . IntegrationRegistry::APPS_TABLE . " a
            LEFT JOIN " . IntegrationRegistry::CONNECTIONS_TABLE . " c
                ON c.APP_CODE = a.CODE AND c.IS_ACTIVE = 1
            WHERE a.IS_ACTIVE = 1
            ORDER BY a.PRIORITY ASC, a.NAME ASC
        ");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $summary = [
            "TOTAL" => 0,
            "GOOD" => 0,
            "WARNING" => 0,
            "ERROR" => 0,
            "NOT_INSTALLED" => 0,
            "FAILED_SYNCS" => 0,
            "PENDING_SYNCS" => 0,
            "FAILED_WEBHOOKS" => 0,
            "PENDING_EVENTS" => 0,
            "STALE_SYNCS" => 0
        ];
        $connectors = [];
        foreach ($rows as $row) {
            $health = $this->connectorHealth($pdo, $row);
            $connectors[] = $health;
            $summary["TOTAL"] ++;
            $summary[$health["STATUS"]] ++;
            if ($health["CONNECTION_STATUS"] === "NOT_INSTALLED") {
                $summary["NOT_INSTALLED"] ++;
            }
            $summary["FAILED_SYNCS"] += intval($health["FAILED_SYNCS"]);
            $summary["PENDING_SYNCS"] += intval($health["PENDING_SYNCS"]);
            $summary["FAILED_WEBHOOKS"] += intval($health["FAILED_WEBHOOKS"]);
            $summary["PENDING_EVENTS"] += intval($health["PENDING_EVENTS"]);
            $summary["STALE_SYNCS"] += intval($health["STALE_SYNC"]);
        }

        $overall = "GOOD";
        if ($summary["ERROR"] > 0) {
            $overall = "ERROR";
        } else if ($summary["WARNING"] > 0) {
            $overall = "WARNING";
        }

        $rs = [
            "OVERALL_STATUS" => $overall,
            "ALERT_MESSAGE" => $this->integrationHealthMessage($summary, $overall),
            "SUMMARY" => $summary,
            "CONNECTORS" => $connectors,
            "RECENT_FAILURES" => $this->recentIntegrationFailures($pdo)
        ];

        $response = $this->response(1, "TXN_SUCCESS", $rs);
        echo json_encode($response);
    }

    public function retry_queue() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->integrationTablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $pdo = new TableMigrator($this->database);
        $rows = array_merge(
            $this->failedSyncQueue($pdo),
            $this->failedWebhookQueue($pdo),
            $this->failedEventQueue($pdo),
            $this->failedWhatsAppOutboxQueue($pdo)
        );
        foreach ($rows as $index => $row) {
            $rows[$index] = $this->withRetryPriority($row);
            $rows[$index] = $this->withRetryCooldown($pdo, $rows[$index]);
        }
        usort($rows, function($a, $b) {
            $priorityDiff = intval($b["PRIORITY_SCORE"]) - intval($a["PRIORITY_SCORE"]);
            if ($priorityDiff !== 0) {
                return $priorityDiff;
            }
            return intval($b["SORT_ON"]) - intval($a["SORT_ON"]);
        });
        $rows = array_slice($rows, 0, 500);
        echo json_encode($this->response(count($rows), "TXN_SUCCESS", $rows));
    }

    public function retry_audit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->integrationTablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_GET);
        $appCode = strtoupper(trim($this->arr($arr, "APP_CODE", "")));
        $status = strtoupper(trim($this->arr($arr, "STATUS", "")));
        $action = strtoupper(trim($this->arr($arr, "ACTION", "")));
        $dateFrom = trim($this->arr($arr, "DATE_FROM", ""));
        $dateTo = trim($this->arr($arr, "DATE_TO", ""));

        $where = array("SYNC_TYPE LIKE 'GLOBAL_RETRY_%'");
        $params = array();
        if ($appCode !== "") {
            $where[] = "APP_CODE LIKE ?";
            $params[] = "%" . $appCode . "%";
        }
        if ($status !== "") {
            $where[] = "STATUS = ?";
            $params[] = $status;
        }
        if ($action !== "") {
            $action = preg_replace("/[^A-Z0-9_]+/", "_", $action);
            $action = trim($action, "_");
            if ($action !== "") {
                $where[] = "SYNC_TYPE = ?";
                $params[] = "GLOBAL_RETRY_" . $action;
            }
        }
        if ($dateFrom !== "") {
            $fromTs = strtotime($dateFrom . " 00:00:00");
            if ($fromTs !== false) {
                $where[] = "FINISHED_ON >= ?";
                $params[] = $fromTs;
            }
        }
        if ($dateTo !== "") {
            $toTs = strtotime($dateTo . " 23:59:59");
            if ($toTs !== false) {
                $where[] = "FINISHED_ON <= ?";
                $params[] = $toTs;
            }
        }

        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("
            SELECT ID, APP_CODE, SYNC_TYPE, STATUS, TOTAL_ROWS, SUCCESS_ROWS, FAILED_ROWS, REFERENCE_TYPE, REFERENCE_ID, MESSAGE, STARTED_ON, FINISHED_ON, CREATE_BY
            FROM " . IntegrationRegistry::SYNC_LOGS_TABLE . "
            WHERE " . implode(" AND ", $where) . "
            ORDER BY ID DESC
            LIMIT 500
        ");
        $stmt->execute($params);
        echo json_encode($this->response(1, "TXN_SUCCESS", $stmt->fetchAll(PDO::FETCH_ASSOC)));
    }

    public function retry_audit_log() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->integrationTablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $appCode = strtoupper(trim($this->arr($arr, "APP_CODE", "")));
        $source = strtoupper(trim($this->arr($arr, "SOURCE", "")));
        $referenceId = intval($this->arr($arr, "ID", 0));
        $action = strtoupper(trim($this->arr($arr, "ACTION", "RETRY")));
        $success = intval($this->arr($arr, "SUCCESS", 0)) > 0;
        $message = trim($this->arr($arr, "MESSAGE", ""));
        if ($appCode === "" || $referenceId <= 0) {
            echo json_encode($this->response(0, "APP_CODE_AND_ID_REQUIRED"));
            return;
        }
        $action = preg_replace("/[^A-Z0-9_]+/", "_", $action);
        $action = trim($action, "_");
        if ($action === "") {
            $action = "RETRY";
        }
        if (strlen($action) > 60) {
            $action = substr($action, 0, 60);
        }
        $syncType = "GLOBAL_RETRY_" . $action;
        $status = $success ? "SUCCESS" : "FAILED";
        $now = time();
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("
            INSERT INTO " . IntegrationRegistry::SYNC_LOGS_TABLE . "
            (APP_CODE, SYNC_TYPE, STATUS, TOTAL_ROWS, SUCCESS_ROWS, FAILED_ROWS, REFERENCE_TYPE, REFERENCE_ID, MESSAGE, STARTED_ON, FINISHED_ON, CREATE_BY)
            VALUES (?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute(array(
            $appCode,
            $syncType,
            $status,
            $success ? 1 : 0,
            $success ? 0 : 1,
            $source,
            $referenceId,
            $message,
            $now,
            $now,
            $this->userId
        ));
        echo json_encode($this->response(1, "TXN_CREATED", array("ID" => intval($pdo->lastInsertId()))));
    }

    public function mark_resolved() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->integrationTablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $source = strtoupper(trim($this->arr($arr, "SOURCE", "")));
        $id = intval($this->arr($arr, "ID", 0));
        $note = trim($this->arr($arr, "NOTE", "Resolved from global integration retry center"));
        if ($id <= 0) {
            echo json_encode($this->response(0, "ID_REQUIRED"));
            return;
        }
        $pdo = new TableMigrator($this->database);
        if ($source === "SYNC_LOG") {
            $stmt = $pdo->prepare("UPDATE " . IntegrationRegistry::SYNC_LOGS_TABLE . " SET STATUS = 'RESOLVED', MESSAGE = CONCAT(COALESCE(MESSAGE,''), ' | ', ?) WHERE ID = ?");
            $stmt->execute(array($note, $id));
            echo json_encode($this->response($stmt->rowCount() > 0 ? 1 : 0, $stmt->rowCount() > 0 ? "TXN_UPDATED" : "TXN_FAILED"));
            return;
        }
        if ($source === "WEBHOOK") {
            $stmt = $pdo->prepare("UPDATE " . IntegrationRegistry::WEBHOOKS_TABLE . " SET PROCESS_STATUS = 'RESOLVED' WHERE ID = ?");
            $stmt->execute(array($id));
            echo json_encode($this->response($stmt->rowCount() > 0 ? 1 : 0, $stmt->rowCount() > 0 ? "TXN_UPDATED" : "TXN_FAILED"));
            return;
        }
        if ($source === "EVENT") {
            $stmt = $pdo->prepare("UPDATE " . IntegrationRegistry::EVENTS_TABLE . " SET STATUS = 'RESOLVED', MESSAGE = CONCAT(COALESCE(MESSAGE,''), ' | ', ?), PROCESS_ON = ? WHERE ID = ?");
            $stmt->execute(array($note, time(), $id));
            echo json_encode($this->response($stmt->rowCount() > 0 ? 1 : 0, $stmt->rowCount() > 0 ? "TXN_UPDATED" : "TXN_FAILED"));
            return;
        }
        if ($source === "WHATSAPP_OUTBOX" && $pdo->tableExists(tableName::T_WHATSAPP_OUTBOX)) {
            $stmt = $pdo->prepare("UPDATE " . tableName::T_WHATSAPP_OUTBOX . " SET STATUS = 'RESOLVED', LAST_ERROR = CONCAT(COALESCE(LAST_ERROR,''), ' | ', ?), UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
            $stmt->execute(array($note, time(), $this->userId, $id));
            echo json_encode($this->response($stmt->rowCount() > 0 ? 1 : 0, $stmt->rowCount() > 0 ? "TXN_UPDATED" : "TXN_FAILED"));
            return;
        }
        echo json_encode($this->response(0, "SOURCE_INVALID"));
    }

    public function openmarketing_config() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!OpenMarketing::isModuleEnabled($this->database)) {
            echo json_encode($this->response(0, OpenMarketing::MODULE_DISABLED));
            return;
        }

        if (!$this->integrationTablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $config = $this->getOpenMarketingConfig();
        echo json_encode($this->response(1, "TXN_SUCCESS", $config));
    }

    public function openmarketing_save_config() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!OpenMarketing::isModuleEnabled($this->database)) {
            echo json_encode($this->response(0, OpenMarketing::MODULE_DISABLED));
            return;
        }

        if (!$this->integrationTablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $countryCode = preg_replace('/\D+/', '', (string) $this->arr($arr, "COUNTRY_CODE", "91"));

        if ($countryCode === "" || strlen($countryCode) > 4) {
            echo json_encode($this->response(0, "OPENMARKETING_COUNTRY_CODE_INVALID"));
            return;
        }

        $this->saveIntegrationSecret("OPENMARKETING", "COUNTRY_CODE", $countryCode);
        $this->upsertIntegrationConnection("OPENMARKETING", "INSTALLED", "SERVER_CONFIGURED");

        echo json_encode($this->response(1, "TXN_UPDATED"));
    }

    public function openmarketing_test_connection() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!OpenMarketing::isModuleEnabled($this->database)) {
            echo json_encode($this->response(0, OpenMarketing::MODULE_DISABLED));
            return;
        }

        if (!$this->integrationTablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $config = $this->getOpenMarketingConfig();
        $client = new OpenMarketing(null, null, $this->database);
        $client->setCountryCode($config["COUNTRY_CODE"]);
        $result = $client->testConnection();
        if (!empty($result["ok"])) {
            $this->upsertIntegrationConnection("OPENMARKETING", "CONNECTED", "SERVER_CONFIGURED");
            echo json_encode($this->response(1, "TXN_SUCCESS", [
                        "MESSAGE" => $result["message"],
                        "HTTP_STATUS" => $result["http_status"]
            ]));
            return;
        }

        $message = isset($result["message"]) ? $result["message"] : "OPENMARKETING_CONNECTION_FAILED";
        $this->upsertIntegrationConnection("OPENMARKETING", "ERROR", $message);
        echo json_encode($this->response(0, "CONNECTION_FAILED", [
                    "MESSAGE" => $message,
                    "HTTP_STATUS" => isset($result["http_status"]) ? $result["http_status"] : 0
        ]));
    }

    public function openmarketing_session_status() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!OpenMarketing::isModuleEnabled($this->database)) {
            echo json_encode($this->response(0, OpenMarketing::MODULE_DISABLED));
            return;
        }

        if (!$this->integrationTablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $config = $this->getOpenMarketingConfig();
        $client = new OpenMarketing(null, null, $this->database);
        $summary = $this->openMarketingV3Summary($client->sessionStatus());
        if (!$summary["OK"]) {
            echo json_encode($this->response(0, "OPENMARKETING_SESSION_STATUS_FAILED", $summary));
            return;
        }
        $this->recordOpenMarketingConnection($summary);
        echo json_encode($this->response(1, "TXN_SUCCESS", $summary));
    }

    public function openmarketing_create_session() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!OpenMarketing::isModuleEnabled($this->database)) {
            echo json_encode($this->response(0, OpenMarketing::MODULE_DISABLED));
            return;
        }

        if (!$this->integrationTablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $config = $this->getOpenMarketingConfig();
        $client = new OpenMarketing(null, null, $this->database);
        $summary = $this->openMarketingV3Summary($client->createSession());
        if (!$summary["OK"]) {
            echo json_encode($this->response(0, "OPENMARKETING_SESSION_CREATE_FAILED", $summary));
            return;
        }
        $this->recordOpenMarketingConnection($summary);
        echo json_encode($this->response(1, "TXN_SUCCESS", $summary));
    }

    public function openmarketing_logout_session() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!OpenMarketing::isModuleEnabled($this->database)) {
            echo json_encode($this->response(0, OpenMarketing::MODULE_DISABLED));
            return;
        }

        if (!$this->integrationTablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $client = new OpenMarketing(null, null, $this->database);
        $result = $client->logoutSession();
        $summary = $this->openMarketingV3Summary($result);
        if (!$summary["OK"]) {
            echo json_encode($this->response(0, "OPENMARKETING_SESSION_LOGOUT_FAILED", $summary));
            return;
        }
        $this->upsertIntegrationConnection("OPENMARKETING", "INSTALLED", "SERVER_CONFIGURED");
        echo json_encode($this->response(1, "TXN_SUCCESS", $summary));
    }

    private function integrationTablesReady() {
        $db = new TableMigrator($this->database);
        return $db->tableExists(IntegrationRegistry::APPS_TABLE) && $db->tableExists(IntegrationRegistry::CONNECTIONS_TABLE) && $db->tableExists(IntegrationRegistry::WEBHOOKS_TABLE) && $db->tableExists(IntegrationRegistry::SYNC_LOGS_TABLE) && $db->tableExists(IntegrationRegistry::FIELD_MAPS_TABLE) && $db->tableExists(IntegrationRegistry::EVENTS_TABLE) && $db->tableExists(IntegrationRegistry::SECRETS_TABLE);
    }

    private function seedApps() {
        $pdo = new TableMigrator($this->database);
        foreach (IntegrationRegistry::catalog() as $app) {
            $stmt = $pdo->prepare("SELECT ID FROM " . IntegrationRegistry::APPS_TABLE . " WHERE CODE = ? LIMIT 1");
            $stmt->execute([$app["CODE"]]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $stmt = $pdo->prepare("
                    UPDATE " . IntegrationRegistry::APPS_TABLE . "
                    SET NAME = ?, CATEGORY = ?, PRIORITY = ?, ICON = ?, DESCRIPTION = ?, FEATURES = ?, IMPLEMENTATION_STATUS = ?, UPDATE_ON = ?, IS_ACTIVE = 1
                    WHERE CODE = ?
                ");
                $stmt->execute([
                    $app["NAME"], $app["CATEGORY"], $app["PRIORITY"], $app["ICON"],
                    $app["DESCRIPTION"], $app["FEATURES"], $app["IMPLEMENTATION_STATUS"],
                    time(), $app["CODE"]
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO " . IntegrationRegistry::APPS_TABLE . "
                        (CODE, NAME, CATEGORY, PRIORITY, ICON, DESCRIPTION, FEATURES, IMPLEMENTATION_STATUS, CREATE_ON, UPDATE_ON, IS_ACTIVE)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
                ");
                $stmt->execute([
                    $app["CODE"], $app["NAME"], $app["CATEGORY"], $app["PRIORITY"], $app["ICON"],
                    $app["DESCRIPTION"], $app["FEATURES"], $app["IMPLEMENTATION_STATUS"],
                    time(), time()
                ]);
            }
        }
    }

    private function connectorLinks($code) {
        $code = strtoupper(trim($code));
        $links = [
            "PRIMARY_LABEL" => "Open",
            "PRIMARY_URL" => "",
            "CONFIG_URL" => "",
            "HEALTH_URL" => "",
            "LOGS_URL" => "",
            "REPORTS" => []
        ];

        switch ($code) {
            case "RAZORPAY":
                $links["PRIMARY_LABEL"] = "Payment Links";
                $links["PRIMARY_URL"] = "/tally/razorpay_links";
                $links["REPORTS"] = [
                        ["LABEL" => "Payment Links", "URL" => "/tally/razorpay_links"]
                ];
                break;
            case "WHATSAPP_CLOUD":
                $links["PRIMARY_LABEL"] = "Outbox";
                $links["PRIMARY_URL"] = "/tally/whatsapp_cloud_outbox";
                $links["HEALTH_URL"] = "/tally/whatsapp_cloud_health";
                $links["LOGS_URL"] = "/tally/whatsapp_cloud_webhooks";
                $links["REPORTS"] = [
                        ["LABEL" => "Health", "URL" => "/tally/whatsapp_cloud_health"],
                        ["LABEL" => "Templates", "URL" => "/tally/whatsapp_cloud_templates"],
                        ["LABEL" => "Outbox", "URL" => "/tally/whatsapp_cloud_outbox"],
                        ["LABEL" => "Inbox", "URL" => "/tally/whatsapp_cloud_inbox"],
                        ["LABEL" => "Delivery Analytics", "URL" => "/tally/whatsapp_cloud_delivery_analytics"],
                        ["LABEL" => "Webhooks", "URL" => "/tally/whatsapp_cloud_webhooks"]
                ];
                break;
            case "OPENMARKETING":
                $links["PRIMARY_LABEL"] = "Configure";
                $links["PRIMARY_URL"] = "/setting/whatsapp_integrations";
                $links["CONFIG_URL"] = "/setting/whatsapp_integrations";
                break;
            case "SMS":
                $links["PRIMARY_LABEL"] = "Outbox";
                $links["PRIMARY_URL"] = "/tally/sms_outbox";
                $links["CONFIG_URL"] = "/tally/sms_config";
                $links["LOGS_URL"] = "/tally/sms_outbox";
                $links["REPORTS"] = [
                        ["LABEL" => "Templates", "URL" => "/tally/sms_templates"],
                        ["LABEL" => "Outbox", "URL" => "/tally/sms_outbox"]
                ];
                break;
            case "GOOGLE_SHEETS":
                $links["PRIMARY_LABEL"] = "Sync Logs";
                $links["PRIMARY_URL"] = "/tally/google_sheets_logs";
                $links["LOGS_URL"] = "/tally/google_sheets_logs";
                $links["REPORTS"] = [
                        ["LABEL" => "Google Sheets Logs", "URL" => "/tally/google_sheets_logs"],
                        ["LABEL" => "Field Maps", "URL" => "/tally/google_sheets_field_maps"]
                ];
                break;
            case "GMAIL":
                $links["PRIMARY_LABEL"] = "Outbox";
                $links["PRIMARY_URL"] = "/tally/gmail_outbox";
                $links["CONFIG_URL"] = "/tally/gmail_config";
                $links["HEALTH_URL"] = "/tally/gmail_health";
                $links["LOGS_URL"] = "/tally/gmail_messages";
                $links["REPORTS"] = [
                        ["LABEL" => "Health", "URL" => "/tally/gmail_health"],
                        ["LABEL" => "Templates", "URL" => "/tally/gmail_templates"],
                        ["LABEL" => "Delivery Analytics", "URL" => "/tally/gmail_delivery_analytics"],
                        ["LABEL" => "Outbox", "URL" => "/tally/gmail_outbox"],
                        ["LABEL" => "Messages", "URL" => "/tally/gmail_messages"]
                ];
                break;
            case "OUTLOOK":
                $links["PRIMARY_LABEL"] = "Outbox";
                $links["PRIMARY_URL"] = "/tally/outlook_outbox";
                $links["CONFIG_URL"] = "/tally/outlook_config";
                $links["HEALTH_URL"] = "/tally/outlook_health";
                $links["LOGS_URL"] = "/tally/outlook_messages";
                $links["REPORTS"] = [
                        ["LABEL" => "Health", "URL" => "/tally/outlook_health"],
                        ["LABEL" => "Templates", "URL" => "/tally/outlook_templates"],
                        ["LABEL" => "Delivery Analytics", "URL" => "/tally/outlook_delivery_analytics"],
                        ["LABEL" => "Outbox", "URL" => "/tally/outlook_outbox"],
                        ["LABEL" => "Messages", "URL" => "/tally/outlook_messages"]
                ];
                break;
            case "BANK_FEEDS":
                $links["PRIMARY_LABEL"] = "Dashboard";
                $links["PRIMARY_URL"] = "/tally/bank_feed_dashboard";
                $links["CONFIG_URL"] = "/tally/bank_feed_config";
                $links["HEALTH_URL"] = "/tally/bank_feed_reconciliation";
                $links["LOGS_URL"] = "/tally/bank_feed_audit";
                $links["REPORTS"] = [
                        ["LABEL" => "Imports", "URL" => "/tally/bank_feed_imports"],
                        ["LABEL" => "Transactions", "URL" => "/tally/bank_feed_transactions"],
                        ["LABEL" => "Reconciliation", "URL" => "/tally/bank_feed_reconciliation"],
                        ["LABEL" => "Rules", "URL" => "/tally/bank_feed_rules"],
                        ["LABEL" => "Audit", "URL" => "/tally/bank_feed_audit"]
                ];
                break;
        }

        return $links;
    }

    private function connectorHealth($pdo, $row) {
        $code = $row["CODE"];
        $lastSync = max(intval($row["LAST_SYNC_ON"]), $this->scalarSql($pdo, "SELECT MAX(FINISHED_ON) FROM " . IntegrationRegistry::SYNC_LOGS_TABLE . " WHERE APP_CODE = ?", [$code]));
        $failedSyncs = $this->scalarSql(
                $pdo,
                "SELECT COUNT(*) FROM " . IntegrationRegistry::SYNC_LOGS_TABLE . " WHERE APP_CODE = ? AND " . self::ACTIVE_SYNC_FAILURE_CONDITION,
                [$code]
        );
        $pendingSyncs = $this->scalarSql($pdo, "SELECT COUNT(*) FROM " . IntegrationRegistry::SYNC_LOGS_TABLE . " WHERE APP_CODE = ? AND STATUS IN ('PENDING','RUNNING','QUEUED')", [$code]);
        $failedWebhooks = $this->scalarSql($pdo, "SELECT COUNT(*) FROM " . IntegrationRegistry::WEBHOOKS_TABLE . " WHERE APP_CODE = ? AND PROCESS_STATUS IN ('FAILED','ERROR') AND IS_ACTIVE = 1", [$code]);
        $pendingWebhooks = $this->scalarSql($pdo, "SELECT COUNT(*) FROM " . IntegrationRegistry::WEBHOOKS_TABLE . " WHERE APP_CODE = ? AND PROCESS_STATUS IN ('PENDING','RECEIVED') AND IS_ACTIVE = 1", [$code]);
        $failedEvents = $this->scalarSql($pdo, "SELECT COUNT(*) FROM " . IntegrationRegistry::EVENTS_TABLE . " WHERE APP_CODE = ? AND STATUS IN ('FAILED','ERROR')", [$code]);
        $pendingEvents = $this->scalarSql($pdo, "SELECT COUNT(*) FROM " . IntegrationRegistry::EVENTS_TABLE . " WHERE APP_CODE = ? AND STATUS IN ('PENDING','QUEUED','RUNNING')", [$code]);
        $connectionStatus = strtoupper(trim($row["CONNECTION_STATUS"]));
        $lastError = trim((string) $row["LAST_ERROR"]);
        $staleSync = 0;
        if ($lastSync > 0 && $lastSync < (time() - (24 * 60 * 60))) {
            $staleSync = 1;
        }

        $status = "GOOD";
        $message = "No integration issues found.";
        if ($connectionStatus === "ERROR" || $failedSyncs > 0 || $failedWebhooks > 0 || $failedEvents > 0 || $lastError !== "") {
            $status = "ERROR";
            $message = "Connector needs attention: failed sync, webhook, event or connection error found.";
        } else if ($connectionStatus === "NOT_INSTALLED") {
            $status = "WARNING";
            $message = "Connector is not installed yet.";
        } else if ($connectionStatus === "DISABLED") {
            $status = "WARNING";
            $message = "Connector is disabled.";
        } else if ($pendingSyncs > 0 || $pendingWebhooks > 0 || $pendingEvents > 0 || $staleSync > 0) {
            $status = "WARNING";
            $message = "Connector has pending work or a stale last sync.";
        }

        $links = $this->connectorLinks($code);
        return [
            "CODE" => $code,
            "NAME" => $row["NAME"],
            "CATEGORY" => $row["CATEGORY"],
            "IMPLEMENTATION_STATUS" => $row["IMPLEMENTATION_STATUS"],
            "CONNECTION_STATUS" => $connectionStatus,
            "STATUS" => $status,
            "MESSAGE" => $message,
            "LAST_SYNC_ON" => $lastSync,
            "LAST_ERROR" => $lastError,
            "FAILED_SYNCS" => intval($failedSyncs),
            "PENDING_SYNCS" => intval($pendingSyncs),
            "FAILED_WEBHOOKS" => intval($failedWebhooks),
            "PENDING_WEBHOOKS" => intval($pendingWebhooks),
            "FAILED_EVENTS" => intval($failedEvents),
            "PENDING_EVENTS" => intval($pendingEvents),
            "STALE_SYNC" => intval($staleSync),
            "PRIMARY_URL" => $links["PRIMARY_URL"],
            "HEALTH_URL" => $links["HEALTH_URL"] !== "" ? $links["HEALTH_URL"] : $links["PRIMARY_URL"],
            "LOGS_URL" => $links["LOGS_URL"] !== "" ? $links["LOGS_URL"] : $links["PRIMARY_URL"],
            "CONFIG_URL" => $links["CONFIG_URL"]
        ];
    }

    private function integrationHealthMessage($summary, $overall) {
        if ($overall === "ERROR") {
            return $summary["ERROR"] . " connector(s) have failed syncs, webhook failures, event failures or connection errors.";
        }
        if ($overall === "WARNING") {
            return $summary["WARNING"] . " connector(s) are pending install, disabled, stale or waiting for queued work.";
        }
        return "All installed connector health checks are clear.";
    }

    private function recentIntegrationFailures($pdo) {
        $stmt = $pdo->prepare("
            SELECT APP_CODE, SYNC_TYPE, STATUS, FAILED_ROWS, MESSAGE, STARTED_ON, FINISHED_ON
            FROM " . IntegrationRegistry::SYNC_LOGS_TABLE . "
            WHERE STATUS IN ('FAILED','ERROR','PARTIAL','RESOLVED') OR FAILED_ROWS > 0
            ORDER BY ID DESC
            LIMIT 25
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function failedSyncQueue($pdo) {
        $stmt = $pdo->prepare("
            SELECT ID, APP_CODE, SYNC_TYPE, STATUS, FAILED_ROWS, MESSAGE, STARTED_ON, FINISHED_ON
            FROM " . IntegrationRegistry::SYNC_LOGS_TABLE . "
            WHERE " . self::ACTIVE_SYNC_FAILURE_CONDITION . "
                AND SYNC_TYPE NOT LIKE 'GLOBAL_RETRY_%'
            ORDER BY ID DESC
            LIMIT 300
        ");
        $stmt->execute();
        $rows = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $links = $this->connectorLinks($row["APP_CODE"]);
            $rows[] = array(
                "SOURCE" => "SYNC_LOG",
                "ID" => intval($row["ID"]),
                "APP_CODE" => $row["APP_CODE"],
                "TYPE" => $row["SYNC_TYPE"],
                "STATUS" => $row["STATUS"],
                "FAILED_ROWS" => intval($row["FAILED_ROWS"]),
                "MESSAGE" => $row["MESSAGE"],
                "CREATED_ON" => intval($row["FINISHED_ON"]) > 0 ? intval($row["FINISHED_ON"]) : intval($row["STARTED_ON"]),
                "SORT_ON" => intval($row["FINISHED_ON"]) > 0 ? intval($row["FINISHED_ON"]) : intval($row["STARTED_ON"]),
                "OPEN_URL" => $links["LOGS_URL"] !== "" ? $links["LOGS_URL"] : $links["PRIMARY_URL"],
                "ACTION" => "MARK_RESOLVED",
                "RETRY_URL" => "",
                "RETRY_DATA" => array()
            );
        }
        return $rows;
    }

    private function failedWebhookQueue($pdo) {
        $stmt = $pdo->prepare("
            SELECT ID, APP_CODE, EVENT_NAME, PROCESS_STATUS, RECEIVED_ON, PROCESSED_ON
            FROM " . IntegrationRegistry::WEBHOOKS_TABLE . "
            WHERE PROCESS_STATUS IN ('FAILED','ERROR') AND IS_ACTIVE = 1
            ORDER BY ID DESC
            LIMIT 100
        ");
        $stmt->execute();
        $rows = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $links = $this->connectorLinks($row["APP_CODE"]);
            $rows[] = array(
                "SOURCE" => "WEBHOOK",
                "ID" => intval($row["ID"]),
                "APP_CODE" => $row["APP_CODE"],
                "TYPE" => $row["EVENT_NAME"],
                "STATUS" => $row["PROCESS_STATUS"],
                "FAILED_ROWS" => 1,
                "MESSAGE" => "Webhook processing failed",
                "CREATED_ON" => intval($row["PROCESSED_ON"]) > 0 ? intval($row["PROCESSED_ON"]) : intval($row["RECEIVED_ON"]),
                "SORT_ON" => intval($row["PROCESSED_ON"]) > 0 ? intval($row["PROCESSED_ON"]) : intval($row["RECEIVED_ON"]),
                "OPEN_URL" => $links["LOGS_URL"] !== "" ? $links["LOGS_URL"] : $links["PRIMARY_URL"],
                "ACTION" => "MARK_RESOLVED",
                "RETRY_URL" => "",
                "RETRY_DATA" => array()
            );
        }
        return $rows;
    }

    private function failedEventQueue($pdo) {
        $stmt = $pdo->prepare("
            SELECT ID, APP_CODE, EVENT_TYPE, ENTITY_TYPE, ENTITY_ID, STATUS, MESSAGE, CREATE_ON, PROCESS_ON
            FROM " . IntegrationRegistry::EVENTS_TABLE . "
            WHERE STATUS IN ('FAILED','ERROR')
            ORDER BY ID DESC
            LIMIT 100
        ");
        $stmt->execute();
        $rows = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $links = $this->connectorLinks($row["APP_CODE"]);
            $rows[] = array(
                "SOURCE" => "EVENT",
                "ID" => intval($row["ID"]),
                "APP_CODE" => $row["APP_CODE"],
                "TYPE" => trim($row["EVENT_TYPE"] . " " . $row["ENTITY_TYPE"] . "#" . $row["ENTITY_ID"]),
                "STATUS" => $row["STATUS"],
                "FAILED_ROWS" => 1,
                "MESSAGE" => $row["MESSAGE"],
                "CREATED_ON" => intval($row["PROCESS_ON"]) > 0 ? intval($row["PROCESS_ON"]) : intval($row["CREATE_ON"]),
                "SORT_ON" => intval($row["PROCESS_ON"]) > 0 ? intval($row["PROCESS_ON"]) : intval($row["CREATE_ON"]),
                "OPEN_URL" => $links["LOGS_URL"] !== "" ? $links["LOGS_URL"] : $links["PRIMARY_URL"],
                "ACTION" => "MARK_RESOLVED",
                "RETRY_URL" => "",
                "RETRY_DATA" => array()
            );
        }
        return $rows;
    }

    private function failedWhatsAppOutboxQueue($pdo) {
        if (!$pdo->tableExists(tableName::T_WHATSAPP_OUTBOX)) {
            return array();
        }
        $stmt = $pdo->prepare("
            SELECT ID, TO_NUMBER, TEMPLATE_NAME, STATUS, LAST_ERROR, CREATE_ON, UPDATE_ON
            FROM " . tableName::T_WHATSAPP_OUTBOX . "
            WHERE STATUS IN ('FAILED','ERROR') AND IS_ACTIVE = 1
            ORDER BY ID DESC
            LIMIT 100
        ");
        $stmt->execute();
        $rows = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rows[] = array(
                "SOURCE" => "WHATSAPP_OUTBOX",
                "ID" => intval($row["ID"]),
                "APP_CODE" => "WHATSAPP_CLOUD",
                "TYPE" => "SEND_TEMPLATE " . $row["TEMPLATE_NAME"],
                "STATUS" => $row["STATUS"],
                "FAILED_ROWS" => 1,
                "MESSAGE" => trim($row["TO_NUMBER"] . " " . $row["LAST_ERROR"]),
                "CREATED_ON" => intval($row["UPDATE_ON"]) > 0 ? intval($row["UPDATE_ON"]) : intval($row["CREATE_ON"]),
                "SORT_ON" => intval($row["UPDATE_ON"]) > 0 ? intval($row["UPDATE_ON"]) : intval($row["CREATE_ON"]),
                "OPEN_URL" => "/tally/whatsapp_cloud_outbox",
                "ACTION" => "RETRY",
                "RETRY_URL" => "/api/whatsapp_cloud/retry_outbox",
                "RETRY_DATA" => array("ID" => intval($row["ID"]))
            );
        }
        return $rows;
    }

    private function withRetryPriority($row) {
        $score = 0;
        $reasons = array();
        $appCode = strtoupper(trim($this->arr($row, "APP_CODE", "")));
        $source = strtoupper(trim($this->arr($row, "SOURCE", "")));
        $status = strtoupper(trim($this->arr($row, "STATUS", "")));
        $type = strtoupper(trim($this->arr($row, "TYPE", "")));
        $failedRows = intval($this->arr($row, "FAILED_ROWS", 0));
        $sortOn = intval($this->arr($row, "SORT_ON", $this->arr($row, "CREATED_ON", 0)));
        $ageHours = $sortOn > 0 ? floor((time() - $sortOn) / 3600) : 0;

        if (in_array($appCode, array("RAZORPAY", "SHIPROCKET", "WHATSAPP_CLOUD", "WHATSAPP", "AMAZON", "SHOPIFY", "FLIPKART"))) {
            $score += 30;
            $reasons[] = "customer-facing connector";
        }
        if (in_array($source, array("WHATSAPP_OUTBOX", "SHIPROCKET_RETRY", "AMAZON_INVOICE_DOC"))) {
            $score += 20;
            $reasons[] = "operational retry";
        }
        if ($status === "FAILED" || $status === "ERROR") {
            $score += 20;
            $reasons[] = "failed status";
        } else if ($status === "PARTIAL") {
            $score += 12;
            $reasons[] = "partial failure";
        }
        if ($failedRows >= 50) {
            $score += 25;
            $reasons[] = "50+ failed rows";
        } else if ($failedRows >= 10) {
            $score += 15;
            $reasons[] = "10+ failed rows";
        } else if ($failedRows > 0) {
            $score += 5;
            $reasons[] = "failed rows";
        }
        if ($ageHours >= 48) {
            $score += 25;
            $reasons[] = "older than 48 hours";
        } else if ($ageHours >= 24) {
            $score += 15;
            $reasons[] = "older than 24 hours";
        } else if ($ageHours >= 6) {
            $score += 8;
            $reasons[] = "older than 6 hours";
        }
        if (strpos($type, "PAYMENT") !== false || strpos($type, "SHIPMENT") !== false || strpos($type, "INVOICE") !== false || strpos($type, "OUTBOX") !== false) {
            $score += 10;
            $reasons[] = "business-critical action";
        }

        $label = "LOW";
        if ($score >= 75) {
            $label = "CRITICAL";
        } else if ($score >= 50) {
            $label = "HIGH";
        } else if ($score >= 25) {
            $label = "MEDIUM";
        }
        $row["PRIORITY_SCORE"] = $score;
        $row["PRIORITY_LABEL"] = $label;
        $row["PRIORITY_REASON"] = implode(", ", array_slice($reasons, 0, 4));
        return $row;
    }

    private function withRetryCooldown($pdo, $row) {
        $cooldownSeconds = 600;
        $row["RETRY_ALLOWED"] = 1;
        $row["COOLDOWN_UNTIL"] = 0;
        $row["COOLDOWN_SECONDS"] = 0;
        $row["COOLDOWN_MESSAGE"] = "";
        if (strtoupper(trim($this->arr($row, "ACTION", ""))) !== "RETRY" || trim($this->arr($row, "RETRY_URL", "")) === "") {
            return $row;
        }
        $action = strtoupper(trim(str_replace("Retry", "", $this->arr($row, "RETRY_LABEL", "RETRY"))));
        $action = preg_replace("/[^A-Z0-9_]+/", "_", $action);
        $action = trim($action, "_");
        if ($action === "") {
            $action = "RETRY";
        }
        $stmt = $pdo->prepare("
            SELECT MAX(FINISHED_ON)
            FROM " . IntegrationRegistry::SYNC_LOGS_TABLE . "
            WHERE SYNC_TYPE = ?
                AND REFERENCE_TYPE = ?
                AND REFERENCE_ID = ?
        ");
        $stmt->execute(array(
            "GLOBAL_RETRY_" . $action,
            strtoupper(trim($this->arr($row, "SOURCE", ""))),
            intval($this->arr($row, "ID", 0))
        ));
        $lastRetry = intval($stmt->fetchColumn());
        $cooldownUntil = $lastRetry + $cooldownSeconds;
        if ($lastRetry > 0 && $cooldownUntil > time()) {
            $row["RETRY_ALLOWED"] = 0;
            $row["COOLDOWN_UNTIL"] = $cooldownUntil;
            $row["COOLDOWN_SECONDS"] = $cooldownUntil - time();
            $row["COOLDOWN_MESSAGE"] = "Retry locked until " . date("Y-m-d H:i:s", $cooldownUntil);
        }
        return $row;
    }

    private function getOpenMarketingConfig() {
        $config = [
            "COMPANY_ID" => class_exists("Session") && method_exists("Session", "getCompanyUUID") ? trim((string) Session::getCompanyUUID()) : "",
            "COMPANY_NAME" => class_exists("Session") && method_exists("Session", "getCompanyName") ? trim((string) Session::getCompanyName()) : "",
            "BASE_URL" => defined("OPENMARKETING_BASE_URL") ? OPENMARKETING_BASE_URL : OpenMarketing::DEFAULT_BASE_URL,
            "COUNTRY_CODE" => $this->getIntegrationSecret("OPENMARKETING", "COUNTRY_CODE")
        ];

        if ($config["COMPANY_ID"] === "" && class_exists("OpenAuth") && method_exists("OpenAuth", "getId")) {
            $config["COMPANY_ID"] = trim((string) OpenAuth::getId());
        }

        if ($config["COUNTRY_CODE"] === "") {
            $config["COUNTRY_CODE"] = "91";
        }

        return $config;
    }

    private function openMarketingV3Summary($result) {
        $httpStatus = isset($result["http_status"]) ? (int) $result["http_status"] : 0;
        $providerSuccess = isset($result["success"]) ? $result["success"] === true : ($httpStatus >= 200 && $httpStatus < 300);
        $data = isset($result["data"]) && is_array($result["data"]) ? $result["data"] : [];
        $message = "OpenMarketing session checked";
        if (isset($result["message"]) && is_scalar($result["message"])) {
            $message = trim((string) $result["message"]);
        } else if (isset($result["error"]) && is_scalar($result["error"])) {
            $message = trim((string) $result["error"]);
        }

        $exists = null;
        if (array_key_exists("exists", $data)) {
            $exists = (bool) $data["exists"];
        }
        $connected = null;
        if (array_key_exists("connected", $data)) {
            $connected = (bool) $data["connected"];
        } else if (array_key_exists("runtime_connected", $data)) {
            $connected = (bool) $data["runtime_connected"];
        }
        $pairing = array_key_exists("pairing", $data) ? (bool) $data["pairing"] : null;
        $status = "";
        foreach (["status", "session_status", "runtime_status", "state"] as $key) {
            if (isset($data[$key]) && is_scalar($data[$key])) {
                $status = trim((string) $data[$key]);
                if ($status !== "") {
                    break;
                }
            }
        }

        $qrValue = "";
        foreach ([$data, $result] as $source) {
            if (isset($source["qrcode"]) && is_scalar($source["qrcode"])) {
                $qrValue = trim((string) $source["qrcode"]);
                if ($qrValue !== "") {
                    break;
                }
            }
        }

        $summary = [
            "OK" => $providerSuccess && $httpStatus >= 200 && $httpStatus < 300,
            "MESSAGE" => $message,
            "HTTP_STATUS" => $httpStatus,
            "EXISTS" => $exists,
            "CONNECTED" => $connected,
            "PAIRING" => $pairing,
            "STATUS" => $status,
            "HAS_QR" => $qrValue !== ""
        ];

        if ($qrValue !== "") {
            if (preg_match('/^data:image\/(png|jpe?g|webp);base64,[a-z0-9+\/\r\n=]+$/i', $qrValue)) {
                $summary["QR_IMAGE"] = $qrValue;
            } else if (preg_match('/^https:\/\//i', $qrValue)) {
                $summary["QR_IMAGE"] = $qrValue;
            } else {
                $summary["QR_HTML"] = $this->openMarketingQrHtml($qrValue);
            }
        }

        return $summary;
    }

    private function openMarketingQrHtml($value) {
        if (strlen($value) > 2000) {
            return "";
        }
        $qrClass = __DIR__ . "/../core/mpdf/qrcode/qrcode.class.php";
        if (!class_exists("QRcode") && is_file($qrClass)) {
            require_once $qrClass;
        }
        if (!class_exists("QRcode")) {
            return "";
        }

        ob_start();
        try {
            $qrcode = new QRcode($value, "M");
            $qrcode->disableBorder();
            $qrcode->displayHTML();
            return ob_get_clean();
        } catch (Exception $e) {
            ob_end_clean();
            return "";
        }
    }

    private function getIntegrationSecret($appCode, $secretKey) {
        if (!$this->database) {
            return "";
        }
        try {
            $row = (new DbCompanyLoader($this->database))->select(["SECRET_VALUE"], IntegrationRegistry::SECRETS_TABLE)
                    ->where(["APP_CODE" => $appCode, "SECRET_KEY" => $secretKey, "IS_ACTIVE" => 1])
                    ->fetchRow();
            return $row ? trim((string) $row["SECRET_VALUE"]) : "";
        } catch (Exception $e) {
            return "";
        }
    }

    private function saveIntegrationSecret($appCode, $secretKey, $secretValue) {
        $row = (new DbCompanyLoader($this->database))->select(["ID"], IntegrationRegistry::SECRETS_TABLE)
                ->where(["APP_CODE" => $appCode, "SECRET_KEY" => $secretKey, "IS_ACTIVE" => 1])
                ->fetchRow();
        $save = new DbCompanySave($this->database);
        if ($row) {
            return $save->set_table(IntegrationRegistry::SECRETS_TABLE)
                            ->set_columns(["SECRET_VALUE" => $secretValue, "UPDATE_ON" => time(), "IS_ACTIVE" => 1])
                            ->update(["ID" => $row["ID"]]);
        }
        return $save->set_table(IntegrationRegistry::SECRETS_TABLE)
                        ->set_columns([
                            "APP_CODE" => $appCode,
                            "SECRET_KEY" => $secretKey,
                            "SECRET_VALUE" => $secretValue,
                            "CREATE_ON" => time(),
                            "UPDATE_ON" => time(),
                            "IS_ACTIVE" => 1
                        ])->insert();
    }

    private function recordOpenMarketingConnection($summary) {
        if ($summary["CONNECTED"] === true) {
            $this->upsertIntegrationConnection(OpenMarketing::APP_CODE, "CONNECTED", "SERVER_CONFIGURED");
        }
    }

    private function upsertIntegrationConnection($appCode, $status, $authType, $lastError = "") {
        $pdo = new TableMigrator($this->database);
        $lockName = 'integration:' . substr(hash('sha256', $this->database["DATABASE_NAME"] . ':' . $appCode), 0, 48);
        if ($this->scalarSql($pdo, 'SELECT GET_LOCK(?, 2)', [$lockName]) !== 1) {
            return false;
        }

        try {
            $row = (new DbCompanyLoader($this->database))->select(["ID"], IntegrationRegistry::CONNECTIONS_TABLE)
                    ->where(["APP_CODE" => $appCode, "IS_ACTIVE" => 1])
                    ->fetchRow();
            $data = [
                "STATUS" => $status,
                "AUTH_TYPE" => $authType,
                "LAST_ERROR" => $lastError,
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId
            ];
            $save = new DbCompanySave($this->database);
            if ($row) {
                return $save->set_table(IntegrationRegistry::CONNECTIONS_TABLE)
                                ->set_columns($data)
                                ->update(["ID" => $row["ID"]]);
            }
            $data["APP_CODE"] = $appCode;
            $data["CREATE_ON"] = $data["UPDATE_ON"];
            $data["CREATE_BY"] = $this->userId;
            $data["IS_ACTIVE"] = 1;
            return $save->set_table(IntegrationRegistry::CONNECTIONS_TABLE)->set_columns($data)->insert();
        } finally {
            $this->scalarSql($pdo, 'SELECT RELEASE_LOCK(?)', [$lockName]);
        }
    }

    private function scalarSql($pdo, $sql, $params = array()) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return intval($stmt->fetchColumn());
    }

    private function arr($arr, $key, $default = null) {
        return is_array($arr) && isset($arr[$key]) ? $arr[$key] : $default;
    }

    private function response($success = 0, $message = "TXN_FAILED", $rs = array()) {
        return [
            "SUCCESS" => $success,
            "MASSAGE" => $message,
            "RS" => $rs
        ];
    }

}
