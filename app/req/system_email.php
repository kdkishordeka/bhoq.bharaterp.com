<?php

class system_email extends Controller {

    private $userId = 1;
    private $companyDatabase;

    public function config() {
        Session::apiHeader();
        if (!$this->auth()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }

        SystemEmail::ensureOutboxTable();
        $config = SystemEmail::publicConfig();
        $config["DEFAULT_SMTP_HOST"] = "smtp.hostinger.com";
        $config["DEFAULT_SMTP_PORT"] = "465";
        $config["DEFAULT_SMTP_ENCRYPTION"] = "SSL";
        echo json_encode($this->response(1, "TXN_SUCCESS", $config));
    }

    public function save_config() {
        Session::apiHeader();
        if (!$this->auth()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }
        SystemEmail::saveConfig($arr);
        SystemEmail::ensureOutboxTable();
        echo json_encode($this->response(1, "TXN_UPDATED", SystemEmail::publicConfig()));
    }

    public function test_connection() {
        Session::apiHeader();
        if (!$this->auth()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }

        $result = SystemEmail::testConnection();
        echo json_encode($this->response(intval($result["SUCCESS"]), $result["MESSAGE"], $this->redactResult($result)));
    }

    public function send_test_email() {
        Session::apiHeader();
        if (!$this->auth()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }
        $to = isset($arr["TO_EMAIL"]) ? trim($arr["TO_EMAIL"]) : "";
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            echo json_encode($this->response(0, "VALID_TEST_EMAIL_REQUIRED"));
            return;
        }

        $subject = "System Email Test";
        $bodyText = "System Email is configured and ready to send through Hostinger SMTP.";
        $bodyHtml = "<p>System Email is configured and ready to send through Hostinger SMTP.</p>";
        $result = SystemEmail::sendMail(SystemEmail::config(), $to, $subject, $bodyText, $bodyHtml);
        echo json_encode($this->response(intval($result["SUCCESS"]), $result["MESSAGE"], $this->redactResult($result)));
    }

    public function outbox() {
        Session::apiHeader();
        if (!$this->auth()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }

        if (!SystemEmail::ensureOutboxTable()) {
            echo json_encode($this->response(0, "SYSTEM_EMAIL_OUTBOX_NOT_READY", []));
            return;
        }

        $rows = (new DbCompanyLoader(Config::getServerDb()))->select([
                    "ID", "TO_EMAILS", "SUBJECT", "RELATED_TYPE", "RELATED_ID",
                    "SEND_STATUS", "LAST_ERROR", "QUEUED_ON", "SENT_ON", "CREATE_ON"
                ], tableName::SYSTEM_EMAIL_OUTBOX)
                ->where(["IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->limit(100)
                ->fetchAll();
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : []));
    }

    public function send_queued() {
        Session::apiHeader();
        if (!$this->auth()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }
        $limit = isset($arr["LIMIT"]) ? intval($arr["LIMIT"]) : 10;
        $recurring = isset($arr["SCOPE"]) && $arr["SCOPE"] === "RECURRING";
        $database = $recurring ? $this->companyDatabase : null;
        $result = SystemEmail::sendQueued($limit, $database, $this->userId, $recurring, !empty($arr["RETRY_FAILED"]));
        echo json_encode($this->response(intval($result["SUCCESS"]), $result["MESSAGE"], $this->redactResult($result)));
    }

    private function auth() {
        $auth = new OpenAuth();
        $ok = $auth->authCompany();
        if ($ok) {
            $this->userId = $auth->getUid();
            $this->companyDatabase = $auth->getDatabase();
        }
        return $ok;
    }

    private function redactResult($result) {
        if (isset($result["LOG"]) && is_array($result["LOG"])) {
            $result["LOG"] = array_slice($result["LOG"], -8);
        }
        if (isset($result["RESULTS"]) && is_array($result["RESULTS"])) {
            foreach ($result["RESULTS"] as $i => $row) {
                if (isset($row["RS"]["LOG"])) {
                    unset($result["RESULTS"][$i]["RS"]["LOG"]);
                }
            }
        }
        return $result;
    }

    private function response($success = 0, $message = "TXN_FAILED", $rs = []) {
        return [
                "SUCCESS" => $success,
                "MASSAGE" => $message,
                "RS" => $rs
        ];
    }

}
