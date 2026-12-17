<?php

class gmail extends Controller {

    private $database = null;
    private $userId = 1;
    private $appCode = "GMAIL";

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
        unset($config["CLIENT_SECRET"]);
        unset($config["ACCESS_TOKEN"]);
        unset($config["REFRESH_TOKEN"]);
        $config["HAS_CLIENT_SECRET"] = $this->getSecret("CLIENT_SECRET") !== "";
        $config["HAS_ACCESS_TOKEN"] = $this->getSecret("ACCESS_TOKEN") !== "";
        $config["HAS_REFRESH_TOKEN"] = $this->getSecret("REFRESH_TOKEN") !== "";
        $config["REDIRECT_URL"] = (isset($_SERVER["HTTP_HOST"]) ? (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on" ? "https://" : "http://") . $_SERVER["HTTP_HOST"] : "") . "/tally/gmail_config";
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
        $this->saveSecret("CLIENT_ID", $this->arr($arr, "CLIENT_ID", ""));
        if (trim($this->arr($arr, "CLIENT_SECRET", "")) !== "") {
            $this->saveSecret("CLIENT_SECRET", $this->arr($arr, "CLIENT_SECRET", ""));
        }
        if (trim($this->arr($arr, "ACCESS_TOKEN", "")) !== "") {
            $this->saveSecret("ACCESS_TOKEN", $this->arr($arr, "ACCESS_TOKEN", ""));
        }
        if (trim($this->arr($arr, "REFRESH_TOKEN", "")) !== "") {
            $this->saveSecret("REFRESH_TOKEN", $this->arr($arr, "REFRESH_TOKEN", ""));
        }
        $this->saveSecret("SENDER_EMAIL", $this->arr($arr, "SENDER_EMAIL", ""));
        $this->saveSecret("SENDER_NAME", $this->arr($arr, "SENDER_NAME", ""));
        $this->saveSecret("SYNC_QUERY", $this->arr($arr, "SYNC_QUERY", "newer_than:30d"));
        $this->upsertConnection("INSTALLED", "OAUTH2");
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
        $token = $this->validAccessToken();
        if ($token === "") {
            echo json_encode($this->response(0, "GMAIL_TOKEN_REQUIRED"));
            return;
        }
        $resp = $this->gmailRequest("GET", "https://gmail.googleapis.com/gmail/v1/users/me/profile", null, $token);
        if ($resp["SUCCESS"] > 0) {
            $email = $this->arr($resp["RS"], "emailAddress", "");
            if ($email !== "") {
                $this->saveSecret("SENDER_EMAIL", $email);
            }
            $this->upsertConnection("CONNECTED", "OAUTH2");
            echo json_encode($this->response(1, "TXN_SUCCESS", array("EMAIL" => $email, "MESSAGES_TOTAL" => $this->arr($resp["RS"], "messagesTotal", 0))));
        } else {
            $this->upsertConnection("ERROR", "OAUTH2", $resp["MESSAGE"]);
            echo json_encode($this->response(0, "CONNECTION_FAILED", $resp));
        }
    }

    public function health() {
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
        $connection = (new DbCompanyLoader($this->database))->select(array(" * "), tableName::T_INTEGRATION_CONNECTIONS)
                ->where(array("APP_CODE" => $this->appCode, "IS_ACTIVE" => 1))->fetchRow();
        $pdo = new TableMigrator($this->database);
        $outbox = $this->fetchOne($pdo, "SELECT COUNT(*) AS TOTAL, SUM(CASE WHEN SEND_STATUS = 'QUEUED' THEN 1 ELSE 0 END) AS QUEUED, SUM(CASE WHEN SEND_STATUS = 'DRAFT' THEN 1 ELSE 0 END) AS DRAFT, SUM(CASE WHEN SEND_STATUS = 'FAILED' THEN 1 ELSE 0 END) AS FAILED, SUM(CASE WHEN SEND_STATUS = 'SENT' THEN 1 ELSE 0 END) AS SENT, MAX(SENT_ON) AS LAST_SENT_ON FROM " . tableName::T_GMAIL_OUTBOX . " WHERE IS_ACTIVE = 1");
        $messages = $this->fetchOne($pdo, "SELECT COUNT(*) AS TOTAL, MAX(MESSAGE_DATE) AS LAST_MESSAGE_ON FROM " . tableName::T_GMAIL_MESSAGES . " WHERE IS_ACTIVE = 1");
        $logs = $this->fetchOne($pdo, "SELECT COUNT(*) AS TOTAL, SUM(CASE WHEN STATUS IN ('FAILED','PARTIAL','ERROR') THEN 1 ELSE 0 END) AS FAILED, MAX(FINISHED_ON) AS LAST_FINISHED_ON FROM " . tableName::T_GMAIL_SYNC_LOGS . " WHERE IS_ACTIVE = 1");
        $templates = $this->fetchOne($pdo, "SELECT COUNT(*) AS TOTAL FROM " . tableName::T_EMAIL_TEMPLATES . " WHERE APP_CODE = ? AND IS_ACTIVE = 1", array($this->appCode));
        $checks = array(
            $this->healthCheck("Configuration", trim($config["CLIENT_ID"]) !== "" && trim($config["CLIENT_SECRET"]) !== "", trim($config["CLIENT_ID"]) !== "" ? "OAuth client configured" : "Client ID missing"),
            $this->healthCheck("Token", trim($config["ACCESS_TOKEN"]) !== "" || trim($config["REFRESH_TOKEN"]) !== "", trim($config["REFRESH_TOKEN"]) !== "" ? "Refresh token available" : "Access/refresh token missing"),
            $this->healthCheck("Connection", $connection && $this->arr($connection, "STATUS", "") === "CONNECTED", $connection ? $this->arr($connection, "STATUS", "") : "NOT_INSTALLED", $connection ? $this->arr($connection, "LAST_ERROR", "") : ""),
            $this->healthCheck("Outbox Failures", intval($this->arr($outbox, "FAILED", 0)) <= 0, intval($this->arr($outbox, "FAILED", 0)) . " failed emails"),
            $this->healthCheck("Sync Logs", intval($this->arr($logs, "FAILED", 0)) <= 0, intval($this->arr($logs, "FAILED", 0)) . " failed/partial logs")
        );
        $overall = "READY";
        foreach ($checks as $check) {
            if ($check["STATUS"] === "FAIL") {
                $overall = "NEEDS_ATTENTION";
                break;
            }
        }
        echo json_encode($this->response(1, "TXN_SUCCESS", array(
            "OVERALL_STATUS" => $overall,
            "CHECKS" => $checks,
            "CONNECTION" => $connection ? $connection : array(),
            "OUTBOX" => $outbox,
            "MESSAGES" => $messages,
            "SYNC_LOGS" => $logs,
            "TEMPLATES" => $templates,
            "CONFIG" => array("SENDER_EMAIL" => $config["SENDER_EMAIL"], "SYNC_QUERY" => $config["SYNC_QUERY"])
        )));
    }

    public function delivery_analytics() {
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
        $summary = $this->fetchOne($pdo, "SELECT COUNT(*) AS TOTAL, SUM(CASE WHEN SEND_STATUS = 'QUEUED' THEN 1 ELSE 0 END) AS QUEUED, SUM(CASE WHEN SEND_STATUS = 'DRAFT' THEN 1 ELSE 0 END) AS DRAFT, SUM(CASE WHEN SEND_STATUS = 'FAILED' THEN 1 ELSE 0 END) AS FAILED, SUM(CASE WHEN SEND_STATUS = 'SENT' THEN 1 ELSE 0 END) AS SENT, MAX(SENT_ON) AS LAST_SENT_ON FROM " . tableName::T_GMAIL_OUTBOX . " WHERE IS_ACTIVE = 1");
        $invoice = $this->fetchOne($pdo, "SELECT COUNT(*) AS TOTAL, SUM(CASE WHEN SEND_STATUS = 'SENT' THEN 1 ELSE 0 END) AS SENT, SUM(CASE WHEN SEND_STATUS = 'FAILED' THEN 1 ELSE 0 END) AS FAILED FROM " . tableName::T_GMAIL_OUTBOX . " WHERE IS_ACTIVE = 1 AND RELATED_TYPE = 'INVOICE'");
        $topErrors = $this->fetchAllRows($pdo, "SELECT LAST_ERROR, COUNT(*) AS TOTAL FROM " . tableName::T_GMAIL_OUTBOX . " WHERE IS_ACTIVE = 1 AND SEND_STATUS = 'FAILED' AND LAST_ERROR <> '' GROUP BY LAST_ERROR ORDER BY TOTAL DESC LIMIT 10");
        $payment = array("WITH_PAYMENT_LINK" => 0, "PAID_AFTER_EMAIL" => 0, "PAID_LINKS" => 0);
        if ($pdo->tableExists(tableName::T_PAYMENT_LINKS)) {
            $payment = $this->fetchOne($pdo, "SELECT COUNT(DISTINCT o.ID) AS WITH_PAYMENT_LINK, SUM(CASE WHEN pl.STATUS = 'PAID' THEN 1 ELSE 0 END) AS PAID_LINKS, SUM(CASE WHEN pl.STATUS = 'PAID' AND o.CREATE_ON > 0 AND pl.UPDATE_ON >= o.CREATE_ON THEN 1 ELSE 0 END) AS PAID_AFTER_EMAIL FROM " . tableName::T_GMAIL_OUTBOX . " o INNER JOIN " . tableName::T_PAYMENT_LINKS . " pl ON pl.MASTER_ID = o.RELATED_ID AND pl.IS_ACTIVE = 1 AND pl.PROVIDER = 'RAZORPAY' WHERE o.IS_ACTIVE = 1 AND o.RELATED_TYPE = 'INVOICE'");
        }
        $total = max(0, intval($this->arr($summary, "TOTAL", 0)));
        $failed = max(0, intval($this->arr($summary, "FAILED", 0)));
        $summary["FAILURE_RATE"] = $total > 0 ? round(($failed / $total) * 100, 2) : 0;
        echo json_encode($this->response(1, "TXN_SUCCESS", array(
            "SUMMARY" => $summary,
            "INVOICE_EMAILS" => $invoice,
            "PAYMENT_LINKS" => $payment,
            "TOP_ERRORS" => $topErrors
        )));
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
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_EMAIL_TEMPLATES . " WHERE APP_CODE = ? AND IS_ACTIVE = 1 ORDER BY ID DESC LIMIT 500");
        $stmt->execute(array($this->appCode));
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
        $subject = trim($this->arr($arr, "SUBJECT", ""));
        $bodyText = trim($this->arr($arr, "BODY_TEXT", ""));
        $bodyHtml = trim($this->arr($arr, "BODY_HTML", ""));
        if ($code === "" || $subject === "" || ($bodyText === "" && $bodyHtml === "")) {
            echo json_encode($this->response(0, "EMAIL_TEMPLATE_REQUIRED"));
            return;
        }
        $data = array(
            "APP_CODE" => $this->appCode,
            "TEMPLATE_CODE" => $code,
            "TITLE" => trim($this->arr($arr, "TITLE", $code)),
            "SUBJECT" => $subject,
            "BODY_HTML" => $bodyHtml,
            "BODY_TEXT" => $bodyText,
            "VARIABLES_JSON" => $this->arr($arr, "VARIABLES_JSON", ""),
            "STATUS" => strtoupper(trim($this->arr($arr, "STATUS", "ACTIVE"))),
            "UPDATE_ON" => time(),
            "IS_ACTIVE" => 1
        );
        $id = intval($this->arr($arr, "ID", 0));
        $save = new DbCompanySave($this->database);
        if ($id > 0) {
            $save->set_table(tableName::T_EMAIL_TEMPLATES)->set_columns($data)->update(array("ID" => $id, "APP_CODE" => $this->appCode));
            echo json_encode($this->response($id, "TXN_UPDATED", array("ID" => $id)));
            return;
        }
        $data["CREATE_ON"] = time();
        $id = $save->set_table(tableName::T_EMAIL_TEMPLATES)->set_columns($data)->insert();
        echo json_encode($this->response($id > 0 ? 1 : 0, $id > 0 ? "TXN_SUCCESS" : "TXN_FAILED", array("ID" => $id)));
    }

    public function seed_default_templates() {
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
        echo json_encode($this->response(1, "TXN_SUCCESS", $this->seedDefaultTemplates()));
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
          $where = array("o.IS_ACTIVE = ?");
          $params = array(1);
        $status = strtoupper(trim($this->arr($arr, "SEND_STATUS", "")));
        $search = trim($this->arr($arr, "SEARCH", ""));
          if ($status !== "") {
              $where[] = "o.SEND_STATUS = ?";
              $params[] = $status;
          }
          if ($search !== "") {
              $where[] = "(o.TO_EMAILS LIKE ? OR o.SUBJECT LIKE ? OR o.LAST_ERROR LIKE ?)";
              $term = "%" . $search . "%";
              $params[] = $term;
              $params[] = $term;
              $params[] = $term;
          }
          $pdo = new TableMigrator($this->database);
          $select = "o.*";
          $join = "";
          if ($pdo->tableExists(tableName::T_PAYMENT_LINKS)) {
              $select .= ", pl.STATUS AS PAYMENT_STATUS, pl.SHORT_URL AS PAYMENT_SHORT_URL, pl.PROVIDER_LINK_ID AS PAYMENT_PROVIDER_LINK_ID, pl.EXPIRE_BY AS PAYMENT_EXPIRE_BY";
              $join = " LEFT JOIN " . tableName::T_PAYMENT_LINKS . " pl ON pl.ID = (SELECT MAX(pi.ID) FROM " . tableName::T_PAYMENT_LINKS . " pi WHERE pi.MASTER_ID = o.RELATED_ID AND pi.PROVIDER = 'RAZORPAY' AND pi.IS_ACTIVE = 1)";
          }
          $stmt = $pdo->prepare("SELECT " . $select . " FROM " . tableName::T_GMAIL_OUTBOX . " o" . $join . " WHERE " . implode(" AND ", $where) . " ORDER BY o.ID DESC LIMIT 500");
          $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function queue_email() {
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
        $id = $this->upsertOutbox($arr, "QUEUED");
        echo json_encode($this->response($id > 0 ? 1 : 0, $id > 0 ? "EMAIL_QUEUED" : "EMAIL_QUEUE_FAILED", array("ID" => $id)));
    }

    public function queue_invoice_email() {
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
        $masterId = intval($this->arr($arr, "MASTER_ID", $this->arr($arr, "ID", 0)));
        $master = $this->voucherMasterById($masterId);
        if (!$master) {
            echo json_encode($this->response(0, "INVOICE_NOT_FOUND"));
            return;
        }
        $ledger = $this->ledgerForVoucher($master);
        $email = trim($this->arr($arr, "TO_EMAILS", ""));
        if ($email === "" && $ledger) {
            $email = trim($this->arr($ledger, "EMAIL", ""));
        }
        if ($email === "") {
            echo json_encode($this->response(0, "LEDGER_EMAIL_NOT_FOUND"));
            return;
        }
        $company = $auth->getResult();
        $invoiceUrl = $this->invoicePdfUrl($master, $company);
          $subject = trim($this->arr($arr, "SUBJECT", ""));
          if ($subject === "") {
              $subject = "Invoice " . $this->arr($master, "VCH_NO", "");
          }
          $body = trim($this->arr($arr, "BODY_TEXT", ""));
          if ($body === "") {
             $body = $this->invoiceEmailBody($master, $ledger, $company, $invoiceUrl);
          }
          $paymentLink = $this->paymentLinkForInvoice(intval($master["ID"]));
          $vars = $this->invoiceTemplateVars($master, $ledger, $company, $invoiceUrl, $paymentLink);
          $subject = $this->renderTemplateText($subject, $vars);
          $body = $this->renderTemplateText($body, $vars);
          $attachment = array(
              array(
                  "TYPE" => "INVOICE_PDF_URL",
                "MASTER_ID" => intval($master["ID"]),
                "VCH_NO" => $this->arr($master, "VCH_NO", ""),
                "URL" => $invoiceUrl
            )
        );
        $id = $this->upsertOutbox(array(
            "TO_EMAILS" => $email,
            "CC_EMAILS" => $this->arr($arr, "CC_EMAILS", ""),
            "BCC_EMAILS" => $this->arr($arr, "BCC_EMAILS", ""),
            "SUBJECT" => $subject,
            "BODY_TEXT" => $body,
            "ATTACHMENT_JSON" => json_encode($attachment),
            "RELATED_TYPE" => "INVOICE",
            "RELATED_ID" => intval($master["ID"])
        ), "QUEUED");
        if ($id <= 0) {
            echo json_encode($this->response(0, "EMAIL_QUEUE_FAILED"));
            return;
        }
        (new DbCompanySave($this->database))->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(array(
            "IS_EMAIL" => 1,
            "EMAIL_ON" => time(),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ))->update(array("ID" => intval($master["ID"])));
        $this->writeSyncLog("QUEUE_INVOICE_EMAIL", "SUCCESS", 1, 1, 0, "Invoice email queued", time());
        echo json_encode($this->response(1, "INVOICE_EMAIL_QUEUED", array("ID" => $id, "MASTER_ID" => intval($master["ID"]), "TO_EMAILS" => $email, "INVOICE_URL" => $invoiceUrl)));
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

    public function retry_failed_outbox() {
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
        $limit = max(1, min(25, intval($this->arr($arr, "LIMIT", 10))));
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT ID FROM " . tableName::T_GMAIL_OUTBOX . " WHERE IS_ACTIVE = 1 AND SEND_STATUS = 'FAILED' ORDER BY ID ASC LIMIT " . intval($limit));
        $stmt->execute(array());
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $success = 0;
        $failed = 0;
        $results = array();
        foreach ($rows as $row) {
            $result = $this->sendOutboxRow(intval($row["ID"]));
            if ($result["SUCCESS"] > 0) {
                $success++;
            } else {
                $failed++;
            }
            $results[] = $result;
        }
        echo json_encode($this->response($failed > 0 ? 0 : 1, $failed > 0 ? "RETRY_PARTIAL" : "TXN_SUCCESS", array("TOTAL" => count($rows), "SUCCESS_ROWS" => $success, "FAILED_ROWS" => $failed, "RESULTS" => $results)));
    }

    public function messages() {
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
        $search = trim($this->arr($arr, "SEARCH", ""));
        if ($search !== "") {
            $where[] = "(FROM_EMAIL LIKE ? OR TO_EMAILS LIKE ? OR SUBJECT LIKE ? OR SNIPPET LIKE ? OR MATCHED_EMAIL LIKE ?)";
            $term = "%" . $search . "%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_GMAIL_MESSAGES . " WHERE " . implode(" AND ", $where) . " ORDER BY MESSAGE_DATE DESC, ID DESC LIMIT 500");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function sync_messages() {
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
        $query = trim($this->arr($arr, "QUERY", $this->getSecret("SYNC_QUERY")));
        if ($query === "") {
            $query = "newer_than:30d";
        }
        $limit = max(1, min(50, intval($this->arr($arr, "LIMIT", 20))));
        $token = $this->validAccessToken();
        if ($token === "") {
            echo json_encode($this->response(0, "GMAIL_TOKEN_REQUIRED"));
            return;
        }
        $started = time();
        $url = "https://gmail.googleapis.com/gmail/v1/users/me/messages?q=" . rawurlencode($query) . "&maxResults=" . intval($limit);
        $resp = $this->gmailRequest("GET", $url, null, $token);
        if ($resp["SUCCESS"] <= 0) {
            $this->writeSyncLog("SYNC_MESSAGES", "FAILED", 0, 0, 1, $resp["MESSAGE"], $started);
            echo json_encode($this->response(0, "GMAIL_SYNC_FAILED", $resp));
            return;
        }
        $messages = $this->arr($resp["RS"], "messages", array());
        if (!is_array($messages)) {
            $messages = array();
        }
        $success = 0;
        $failed = 0;
        foreach ($messages as $message) {
            $messageId = trim($this->arr($message, "id", ""));
            if ($messageId === "") {
                continue;
            }
            $detail = $this->gmailRequest("GET", "https://gmail.googleapis.com/gmail/v1/users/me/messages/" . rawurlencode($messageId) . "?format=metadata&metadataHeaders=From&metadataHeaders=To&metadataHeaders=Cc&metadataHeaders=Subject&metadataHeaders=Date", null, $token);
            if ($detail["SUCCESS"] > 0 && $this->saveGmailMessage($detail["RS"])) {
                $success++;
            } else {
                $failed++;
            }
        }
        $this->writeSyncLog("SYNC_MESSAGES", $failed > 0 ? "PARTIAL" : "SUCCESS", count($messages), $success, $failed, "Gmail messages synced", $started);
        echo json_encode($this->response(1, "TXN_SUCCESS", array("TOTAL" => count($messages), "SUCCESS_ROWS" => $success, "FAILED_ROWS" => $failed)));
    }

    private function upsertOutbox($arr, $status) {
        if (!is_array($arr)) {
            $arr = array();
        }
        $id = intval($this->arr($arr, "ID", 0));
        $to = trim($this->arr($arr, "TO_EMAILS", ""));
        $subject = trim($this->arr($arr, "SUBJECT", ""));
        if ($to === "" || $subject === "") {
            return 0;
        }
        $data = array(
            "APP_CODE" => $this->appCode,
            "TO_EMAILS" => $to,
            "CC_EMAILS" => trim($this->arr($arr, "CC_EMAILS", "")),
            "BCC_EMAILS" => trim($this->arr($arr, "BCC_EMAILS", "")),
            "SUBJECT" => $subject,
            "BODY_HTML" => $this->arr($arr, "BODY_HTML", ""),
            "BODY_TEXT" => $this->arr($arr, "BODY_TEXT", ""),
            "ATTACHMENT_JSON" => $this->arr($arr, "ATTACHMENT_JSON", ""),
            "RELATED_TYPE" => strtoupper(trim($this->arr($arr, "RELATED_TYPE", ""))),
            "RELATED_ID" => intval($this->arr($arr, "RELATED_ID", 0)),
            "SEND_STATUS" => $status,
            "QUEUED_ON" => time(),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );
        $save = new DbCompanySave($this->database);
        if ($id > 0) {
            $row = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_GMAIL_OUTBOX)->where(array("ID" => $id, "IS_ACTIVE" => 1))->fetchRow();
            if ($row) {
                $save->set_table(tableName::T_GMAIL_OUTBOX)->set_columns($data)->update(array("ID" => $id));
                return $id;
            }
        }
        $data["CREATE_ON"] = time();
        $data["CREATE_BY"] = $this->userId;
        return $save->set_table(tableName::T_GMAIL_OUTBOX)->set_columns($data)->insert();
    }

    private function sendOutboxRow($id) {
        $row = (new DbCompanyLoader($this->database))->select(array(" * "), tableName::T_GMAIL_OUTBOX)->where(array("ID" => intval($id), "IS_ACTIVE" => 1))->fetchRow();
        if (!$row) {
            return array("SUCCESS" => 0, "MESSAGE" => "EMAIL_NOT_FOUND");
        }
        $token = $this->validAccessToken();
        if ($token === "") {
            return array("SUCCESS" => 0, "MESSAGE" => "GMAIL_TOKEN_REQUIRED", "ID" => intval($id));
        }
        $raw = $this->buildMimeMessage($row);
        $payload = array("raw" => $this->base64UrlEncode($raw));
        $started = time();
        $resp = $this->gmailRequest("POST", "https://gmail.googleapis.com/gmail/v1/users/me/messages/send", $payload, $token);
        $status = $resp["SUCCESS"] > 0 ? "SENT" : "FAILED";
        (new DbCompanySave($this->database))->set_table(tableName::T_GMAIL_OUTBOX)->set_columns(array(
            "SEND_STATUS" => $status,
            "GMAIL_MESSAGE_ID" => $resp["SUCCESS"] > 0 ? $this->arr($resp["RS"], "id", "") : "",
            "REQUEST_JSON" => json_encode(array("TO_EMAILS" => $row["TO_EMAILS"], "SUBJECT" => $row["SUBJECT"])),
            "RESPONSE_JSON" => json_encode($this->arr($resp, "RS", array())),
            "LAST_ERROR" => $resp["SUCCESS"] > 0 ? "" : $resp["MESSAGE"],
            "SENT_ON" => $resp["SUCCESS"] > 0 ? time() : 0,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ))->update(array("ID" => intval($id)));
        $this->writeSyncLog("SEND_EMAIL", $resp["SUCCESS"] > 0 ? "SUCCESS" : "FAILED", 1, $resp["SUCCESS"] > 0 ? 1 : 0, $resp["SUCCESS"] > 0 ? 0 : 1, $resp["SUCCESS"] > 0 ? "Gmail email sent" : $resp["MESSAGE"], $started);
        return array("SUCCESS" => $resp["SUCCESS"] > 0 ? 1 : 0, "MESSAGE" => $resp["SUCCESS"] > 0 ? "EMAIL_SENT" : $resp["MESSAGE"], "ID" => intval($id), "RS" => $this->arr($resp, "RS", array()));
    }

    private function saveGmailMessage($message) {
        $messageId = trim($this->arr($message, "id", ""));
        if ($messageId === "") {
            return false;
        }
        $headers = $this->messageHeaders($this->arr($this->arr($message, "payload", array()), "headers", array()));
        $from = $this->parseEmailHeader($this->arr($headers, "from", ""));
        $to = $this->arr($headers, "to", "");
        $date = $this->parseMailDate($this->arr($headers, "date", ""));
        $matchedEmail = $from["EMAIL"] !== "" ? $from["EMAIL"] : $this->firstEmail($to);
        $data = array(
            "APP_CODE" => $this->appCode,
            "GMAIL_MESSAGE_ID" => $messageId,
            "THREAD_ID" => $this->arr($message, "threadId", ""),
            "DIRECTION" => "INBOUND",
            "FROM_EMAIL" => $from["EMAIL"],
            "FROM_NAME" => $from["NAME"],
            "TO_EMAILS" => $to,
            "CC_EMAILS" => $this->arr($headers, "cc", ""),
            "SUBJECT" => $this->arr($headers, "subject", ""),
            "SNIPPET" => $this->arr($message, "snippet", ""),
            "LABELS" => implode(",", $this->arr($message, "labelIds", array())),
            "MATCHED_EMAIL" => $matchedEmail,
            "MESSAGE_DATE" => $date,
            "RAW_JSON" => json_encode($message),
            "UPDATE_ON" => time(),
            "IS_ACTIVE" => 1
        );
        $row = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_GMAIL_MESSAGES)->where(array("GMAIL_MESSAGE_ID" => $messageId, "IS_ACTIVE" => 1))->fetchRow();
        $save = new DbCompanySave($this->database);
        if ($row) {
            return $save->set_table(tableName::T_GMAIL_MESSAGES)->set_columns($data)->update(array("ID" => $row["ID"]));
        }
        $data["CREATE_ON"] = time();
        return $save->set_table(tableName::T_GMAIL_MESSAGES)->set_columns($data)->insert();
    }

    private function voucherMasterById($id) {
        return (new DbCompanyLoader($this->database))->select(array(" * "), tableName::T_INV_VOUCHER_MASTER)
                ->where(array("ID" => intval($id), "IS_ACTIVE" => 1))
                ->fetchRow();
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
        return (new DbCompanyLoader($this->database))->select(array(" * "), tableName::T_LEDGER_MASTER)
                ->where(array("ID" => $ledgerId, "IS_ACTIVE" => 1))
                ->fetchRow();
    }

    private function invoicePdfUrl($master, $company) {
        $companyUuid = trim($this->arr($company, "UUID", ""));
        if ($companyUuid === "") {
            $companyUuid = Session::getCompanyUUID();
        }
        $path = "/print_action/invoice_pdf/" . rawurlencode($companyUuid) . "/" . rawurlencode($this->arr($master, "UUID", "")) . "/A4";
        $host = isset($_SERVER["HTTP_HOST"]) ? $_SERVER["HTTP_HOST"] : "";
        if ($host === "") {
            return $path;
        }
        $scheme = isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on" ? "https://" : "http://";
        return $scheme . $host . $path;
    }

      private function invoiceEmailBody($master, $ledger, $company, $invoiceUrl) {
          $ledgerName = $ledger ? trim($this->arr($ledger, "LEDGER_NAME", "")) : trim($this->arr($master, "LEDGER_NAME", ""));
        if ($ledgerName === "") {
            $ledgerName = "Customer";
        }
        $companyName = trim($this->arr($company, "COMPANY_NAME", ""));
        if ($companyName === "") {
            $companyName = "Our Team";
        }
        $amount = floatval($this->arr($master, "GRAND_TOTAL", $this->arr($master, "TOTAL_AMOUNT", 0)));
        $dateText = intval($this->arr($master, "LONGDATE", 0)) > 0 ? date("Y-m-d", intval($this->arr($master, "LONGDATE", 0))) : date("Y-m-d");
        return "Dear " . $ledgerName . ",\n\n"
                . "Please find your invoice details below.\n\n"
                . "Invoice No: " . $this->arr($master, "VCH_NO", "") . "\n"
                . "Invoice Date: " . $dateText . "\n"
                . "Amount: " . number_format($amount, 2) . "\n\n"
                  . "Download / view invoice:\n" . $invoiceUrl . "\n\n"
                  . "Regards,\n" . $companyName;
      }

      private function invoiceTemplateVars($master, $ledger, $company, $invoiceUrl, $paymentLink = "") {
          $ledgerName = $ledger ? trim($this->arr($ledger, "LEDGER_NAME", "")) : trim($this->arr($master, "LEDGER_NAME", ""));
          if ($ledgerName === "") {
              $ledgerName = "Customer";
          }
          $companyName = trim($this->arr($company, "COMPANY_NAME", ""));
          if ($companyName === "") {
              $companyName = "Our Team";
          }
          $amount = floatval($this->arr($master, "GRAND_TOTAL", $this->arr($master, "TOTAL_AMOUNT", 0)));
          $date = intval($this->arr($master, "LONGDATE", 0));
          $dateText = $date > 0 ? date("Y-m-d", $date) : date("Y-m-d");
          $email = $ledger ? trim($this->arr($ledger, "EMAIL", "")) : "";
          if (trim($paymentLink) === "") {
              $paymentLink = $invoiceUrl;
          }
          return array(
              "master_id" => intval($this->arr($master, "ID", 0)),
              "customer_name" => $ledgerName,
              "ledger_name" => $ledgerName,
              "customer_email" => $email,
              "invoice_no" => $this->arr($master, "VCH_NO", ""),
              "voucher_no" => $this->arr($master, "VCH_NO", ""),
              "invoice_date" => $dateText,
              "amount" => number_format($amount, 2),
              "company_name" => $companyName,
              "invoice_url" => $invoiceUrl,
              "payment_link" => $paymentLink,
              "razorpay_payment_link" => $paymentLink
          );
      }

      private function paymentLinkForInvoice($masterId) {
          $masterId = intval($masterId);
          if ($masterId <= 0) {
              return "";
          }
          $db = new TableMigrator($this->database);
          if (!$db->tableExists(tableName::T_PAYMENT_LINKS)) {
              return "";
          }
          $stmt = $db->prepare("SELECT SHORT_URL FROM " . tableName::T_PAYMENT_LINKS . " WHERE MASTER_ID = ? AND PROVIDER = ? AND IS_ACTIVE = 1 AND SHORT_URL <> '' AND STATUS NOT IN ('ERROR','CANCELLED','EXPIRED') ORDER BY ID DESC LIMIT 1");
          $stmt->execute(array($masterId, "RAZORPAY"));
          $row = $stmt->fetch(PDO::FETCH_ASSOC);
          return $row ? trim($this->arr($row, "SHORT_URL", "")) : "";
      }

      private function renderTemplateText($text, $vars) {
          if (trim($text) === "" || !is_array($vars)) {
              return $text;
          }
          foreach ($vars as $key => $value) {
              $text = str_replace("{{" . $key . "}}", $value, $text);
              $text = str_replace("{{ " . $key . " }}", $value, $text);
          }
          return $text;
      }
  
      private function getConfig() {
        return array(
            "CLIENT_ID" => $this->getSecret("CLIENT_ID"),
            "CLIENT_SECRET" => $this->getSecret("CLIENT_SECRET"),
            "ACCESS_TOKEN" => $this->getSecret("ACCESS_TOKEN"),
            "REFRESH_TOKEN" => $this->getSecret("REFRESH_TOKEN"),
            "SENDER_EMAIL" => $this->getSecret("SENDER_EMAIL"),
            "SENDER_NAME" => $this->getSecret("SENDER_NAME"),
            "SYNC_QUERY" => $this->getSecret("SYNC_QUERY") ? $this->getSecret("SYNC_QUERY") : "newer_than:30d"
        );
    }

    private function tablesReady() {
        $db = new TableMigrator($this->database);
        return $db->tableExists(tableName::T_INTEGRATION_CONNECTIONS)
                  && $db->tableExists(tableName::T_INTEGRATION_SECRETS)
                  && $db->tableExists(tableName::T_GMAIL_MESSAGES)
                  && $db->tableExists(tableName::T_GMAIL_OUTBOX)
                  && $db->tableExists(tableName::T_GMAIL_SYNC_LOGS)
                  && $db->tableExists(tableName::T_EMAIL_TEMPLATES);
      }

    private function validAccessToken() {
        $token = $this->getSecret("ACCESS_TOKEN");
        if ($token !== "") {
            return $token;
        }
        return $this->refreshAccessToken();
    }

    private function refreshAccessToken() {
        $config = $this->getConfig();
        if ($config["CLIENT_ID"] === "" || $config["CLIENT_SECRET"] === "" || $config["REFRESH_TOKEN"] === "") {
            return "";
        }
        $payload = http_build_query(array(
            "client_id" => $config["CLIENT_ID"],
            "client_secret" => $config["CLIENT_SECRET"],
            "refresh_token" => $config["REFRESH_TOKEN"],
            "grant_type" => "refresh_token"
        ));
        $resp = $this->httpRequest("POST", "https://oauth2.googleapis.com/token", $payload, array("Content-Type: application/x-www-form-urlencoded"));
        if ($resp["SUCCESS"] > 0 && isset($resp["RS"]["access_token"])) {
            $this->saveSecret("ACCESS_TOKEN", $resp["RS"]["access_token"]);
            return $resp["RS"]["access_token"];
        }
        return "";
    }

    private function gmailRequest($method, $url, $payload, $token) {
        $body = $payload === null ? null : json_encode($payload);
        $resp = $this->httpRequest($method, $url, $body, array("Content-Type: application/json", "Authorization: Bearer " . $token));
        if ($resp["SUCCESS"] <= 0 && $resp["MESSAGE"] === "HTTP_401" && $this->getSecret("REFRESH_TOKEN") !== "") {
            $newToken = $this->refreshAccessToken();
            if ($newToken !== "" && $newToken !== $token) {
                return $this->httpRequest($method, $url, $body, array("Content-Type: application/json", "Authorization: Bearer " . $newToken));
            }
        }
        return $resp;
    }

    private function httpRequest($method, $url, $body, $headers) {
        if (!function_exists("curl_init")) {
            return array("SUCCESS" => 0, "MESSAGE" => "CURL_NOT_AVAILABLE", "RS" => array());
        }
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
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
        $message = is_array($json) && isset($json["error"]["message"]) ? $json["error"]["message"] : "HTTP_" . $httpCode;
        return array("SUCCESS" => 0, "MESSAGE" => $message, "RS" => is_array($json) ? $json : array("RAW" => $raw));
    }

    private function buildMimeMessage($row) {
        $config = $this->getConfig();
        $from = trim($config["SENDER_EMAIL"]);
        if ($from === "") {
            $from = "me";
        }
        if (trim($config["SENDER_NAME"]) !== "" && $from !== "me") {
            $from = $this->mimeHeader($config["SENDER_NAME"]) . " <" . $from . ">";
        }
        $body = trim($this->arr($row, "BODY_TEXT", "")) !== "" ? $this->arr($row, "BODY_TEXT", "") : strip_tags($this->arr($row, "BODY_HTML", ""));
        $lines = array(
            "From: " . $from,
            "To: " . $this->arr($row, "TO_EMAILS", ""),
            "Subject: " . $this->mimeHeader($this->arr($row, "SUBJECT", "")),
            "MIME-Version: 1.0",
            "Content-Type: text/plain; charset=UTF-8",
            "",
            $body
        );
        if (trim($this->arr($row, "CC_EMAILS", "")) !== "") {
            array_splice($lines, 2, 0, "Cc: " . $this->arr($row, "CC_EMAILS", ""));
        }
        if (trim($this->arr($row, "BCC_EMAILS", "")) !== "") {
            array_splice($lines, 2, 0, "Bcc: " . $this->arr($row, "BCC_EMAILS", ""));
        }
        return implode("\r\n", $lines);
    }

    private function base64UrlEncode($value) {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function mimeHeader($value) {
        return "=?UTF-8?B?" . base64_encode($value) . "?=";
    }

    private function messageHeaders($headers) {
        $out = array();
        if (!is_array($headers)) {
            return $out;
        }
        foreach ($headers as $header) {
            $name = strtolower(trim($this->arr($header, "name", "")));
            if ($name !== "") {
                $out[$name] = $this->arr($header, "value", "");
            }
        }
        return $out;
    }

    private function parseEmailHeader($value) {
        $email = $this->firstEmail($value);
        $name = trim(preg_replace('/<[^>]+>/', '', $value));
        $name = trim($name, " \t\n\r\0\x0B\"");
        return array("EMAIL" => $email, "NAME" => $name);
    }

    private function firstEmail($value) {
        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $value, $m)) {
            return strtolower($m[0]);
        }
        return "";
    }

    private function parseMailDate($value) {
        $ts = strtotime($value);
        return $ts > 0 ? $ts : time();
    }

    private function getSecret($key) {
        $row = (new DbCompanyLoader($this->database))->select(array("SECRET_VALUE"), tableName::T_INTEGRATION_SECRETS)
                ->where(array("APP_CODE" => $this->appCode, "SECRET_KEY" => $key, "IS_ACTIVE" => 1))
                ->fetchRow();
        return $row ? trim($row["SECRET_VALUE"]) : "";
    }

    private function saveSecret($key, $value) {
        $row = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_INTEGRATION_SECRETS)
                ->where(array("APP_CODE" => $this->appCode, "SECRET_KEY" => $key, "IS_ACTIVE" => 1))
                ->fetchRow();
        $save = new DbCompanySave($this->database);
        if ($row) {
            return $save->set_table(tableName::T_INTEGRATION_SECRETS)->set_columns(array("SECRET_VALUE" => $value, "UPDATE_ON" => time()))->update(array("ID" => $row["ID"]));
        }
        return $save->set_table(tableName::T_INTEGRATION_SECRETS)->set_columns(array(
            "APP_CODE" => $this->appCode,
            "SECRET_KEY" => $key,
            "SECRET_VALUE" => $value,
            "CREATE_ON" => time(),
            "UPDATE_ON" => time(),
            "IS_ACTIVE" => 1
        ))->insert();
    }

    private function upsertConnection($status, $authType, $lastError = "") {
        $row = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_INTEGRATION_CONNECTIONS)
                ->where(array("APP_CODE" => $this->appCode, "IS_ACTIVE" => 1))->fetchRow();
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

    private function writeSyncLog($type, $status, $total, $success, $failed, $message, $started) {
        return (new DbCompanySave($this->database))->set_table(tableName::T_GMAIL_SYNC_LOGS)->set_columns(array(
            "APP_CODE" => $this->appCode,
            "SYNC_TYPE" => $type,
            "STATUS" => $status,
            "TOTAL_ROWS" => $total,
            "SUCCESS_ROWS" => $success,
            "FAILED_ROWS" => $failed,
            "MESSAGE" => $message,
            "STARTED_ON" => $started,
            "FINISHED_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ))->insert();
    }

    private function fetchOne($pdo, $sql, $params = array()) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : array();
    }

    private function fetchAllRows($pdo, $sql, $params = array()) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : array();
    }

    private function seedDefaultTemplates() {
        $templates = $this->defaultEmailTemplates();
        $save = new DbCompanySave($this->database);
        $created = 0;
        $skipped = 0;
        foreach ($templates as $template) {
            $row = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_EMAIL_TEMPLATES)
                    ->where(array("APP_CODE" => $this->appCode, "TEMPLATE_CODE" => $template["TEMPLATE_CODE"], "IS_ACTIVE" => 1))
                    ->fetchRow();
            if ($row) {
                $skipped++;
                continue;
            }
            $template["APP_CODE"] = $this->appCode;
            $template["CREATE_ON"] = time();
            $template["UPDATE_ON"] = time();
            $template["IS_ACTIVE"] = 1;
            $id = $save->set_table(tableName::T_EMAIL_TEMPLATES)->set_columns($template)->insert();
            if ($id > 0) {
                $created++;
            }
        }
        return array("CREATED" => $created, "SKIPPED" => $skipped, "TOTAL" => count($templates));
    }

    private function defaultEmailTemplates() {
        $variables = '["customer_name","invoice_no","invoice_date","amount","company_name","payment_link","invoice_url"]';
        return array(
            array(
                "TEMPLATE_CODE" => "INVOICE_WITH_PAYMENT_LINK",
                "TITLE" => "Invoice With Payment Link",
                "SUBJECT" => "Invoice {{invoice_no}} from {{company_name}}",
                "BODY_TEXT" => "Dear {{customer_name}},\n\nPlease find invoice {{invoice_no}} dated {{invoice_date}} for {{amount}}.\n\nYou can pay online here:\n{{payment_link}}\n\nInvoice copy:\n{{invoice_url}}\n\nRegards,\n{{company_name}}",
                "BODY_HTML" => "",
                "VARIABLES_JSON" => $variables,
                "STATUS" => "ACTIVE"
            ),
            array(
                "TEMPLATE_CODE" => "PAYMENT_REMINDER",
                "TITLE" => "Payment Reminder",
                "SUBJECT" => "Payment reminder for invoice {{invoice_no}}",
                "BODY_TEXT" => "Dear {{customer_name}},\n\nThis is a gentle reminder that invoice {{invoice_no}} dated {{invoice_date}} for {{amount}} is pending.\n\nPayment link:\n{{payment_link}}\n\nRegards,\n{{company_name}}",
                "BODY_HTML" => "",
                "VARIABLES_JSON" => $variables,
                "STATUS" => "ACTIVE"
            ),
            array(
                "TEMPLATE_CODE" => "PAYMENT_RECEIVED_THANK_YOU",
                "TITLE" => "Payment Received Thank You",
                "SUBJECT" => "Payment received for invoice {{invoice_no}}",
                "BODY_TEXT" => "Dear {{customer_name}},\n\nThank you. We have received payment for invoice {{invoice_no}}.\n\nInvoice copy:\n{{invoice_url}}\n\nRegards,\n{{company_name}}",
                "BODY_HTML" => "",
                "VARIABLES_JSON" => $variables,
                "STATUS" => "ACTIVE"
            ),
            array(
                "TEMPLATE_CODE" => "OVERDUE_INVOICE_REMINDER",
                "TITLE" => "Overdue Invoice Reminder",
                "SUBJECT" => "Overdue invoice {{invoice_no}}",
                "BODY_TEXT" => "Dear {{customer_name}},\n\nInvoice {{invoice_no}} dated {{invoice_date}} for {{amount}} is overdue.\n\nPlease complete payment here:\n{{payment_link}}\n\nRegards,\n{{company_name}}",
                "BODY_HTML" => "",
                "VARIABLES_JSON" => $variables,
                "STATUS" => "ACTIVE"
            )
        );
    }

    private function healthCheck($name, $ok, $message, $detail = "") {
        return array(
            "NAME" => $name,
            "STATUS" => $ok ? "PASS" : "FAIL",
            "MESSAGE" => $message,
            "DETAIL" => $detail
        );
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
