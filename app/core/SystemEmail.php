<?php

class SystemEmail {

    const APP_CODE = "SYSTEM_EMAIL";

    public static function publicConfig() {
        $config = self::config();
        unset($config["SMTP_PASSWORD"]);
        $config["HAS_SMTP_PASSWORD"] = self::secret("SMTP_PASSWORD") !== "" ? 1 : 0;
        $config["READY"] = self::isReady($config) ? 1 : 0;
        return $config;
    }

    public static function config() {
        return [
                "SMTP_HOST" => self::secret("SMTP_HOST"),
                "SMTP_PORT" => self::secret("SMTP_PORT") ?: "465",
                "SMTP_ENCRYPTION" => self::secret("SMTP_ENCRYPTION") ?: "SSL",
                "SMTP_USERNAME" => self::secret("SMTP_USERNAME"),
                "SMTP_PASSWORD" => self::secret("SMTP_PASSWORD"),
                "FROM_EMAIL" => self::secret("FROM_EMAIL"),
                "FROM_NAME" => self::secret("FROM_NAME") ?: "System Email",
                "REPLY_TO" => self::secret("REPLY_TO")
        ];
    }

    public static function saveConfig($arr) {
        self::ensureSecretTable();
        $fields = ["SMTP_HOST", "SMTP_PORT", "SMTP_ENCRYPTION", "SMTP_USERNAME", "FROM_EMAIL", "FROM_NAME", "REPLY_TO"];
        foreach ($fields as $field) {
            if (isset($arr[$field])) {
                self::saveSecret($field, trim($arr[$field]));
            }
        }
        if (isset($arr["SMTP_PASSWORD"]) && trim($arr["SMTP_PASSWORD"]) !== "") {
            self::saveSecret("SMTP_PASSWORD", trim($arr["SMTP_PASSWORD"]));
        }
        return TRUE;
    }

    public static function ensureOutboxTable($database = NULL) {
        try {
            $target = $database ? $database : Config::getServerDb();
            $tableMigrator = new TableMigrator($target);
            if (!$tableMigrator->tableExists(tableName::SYSTEM_EMAIL_OUTBOX)) {
                $tableMigrator->createTable(tableName::SYSTEM_EMAIL_OUTBOX, TableColumns::systemEmailOutboxColumns);
            }
            $tableMigrator->syncColumns(tableName::SYSTEM_EMAIL_OUTBOX, TableColumns::systemEmailOutboxColumns);
            $tableMigrator->addIndex(tableName::SYSTEM_EMAIL_OUTBOX, "idx_system_email_outbox_status", "SEND_STATUS");
            $tableMigrator->addIndex(tableName::SYSTEM_EMAIL_OUTBOX, "idx_system_email_outbox_related", "RELATED_ID");
            return TRUE;
        } catch (Exception $e) {
            return FALSE;
        }
    }

    public static function queue($data, $userId = 1, $database = NULL) {
        if (!self::ensureOutboxTable($database)) {
            return 0;
        }
        $target = $database ? $database : Config::getServerDb();
        $now = time();
        $save = new DbCompanySave($target);
        $id = $save->set_table(tableName::SYSTEM_EMAIL_OUTBOX)
                ->set_columns([
                    "APP_CODE" => self::APP_CODE,
                    "TO_EMAILS" => isset($data["TO_EMAILS"]) ? trim($data["TO_EMAILS"]) : "",
                    "CC_EMAILS" => isset($data["CC_EMAILS"]) ? trim($data["CC_EMAILS"]) : "",
                    "BCC_EMAILS" => isset($data["BCC_EMAILS"]) ? trim($data["BCC_EMAILS"]) : "",
                    "SUBJECT" => isset($data["SUBJECT"]) ? trim($data["SUBJECT"]) : "",
                    "BODY_HTML" => isset($data["BODY_HTML"]) ? $data["BODY_HTML"] : "",
                    "BODY_TEXT" => isset($data["BODY_TEXT"]) ? $data["BODY_TEXT"] : "",
                    "ATTACHMENT_JSON" => isset($data["ATTACHMENT_JSON"]) ? $data["ATTACHMENT_JSON"] : "",
                    "RELATED_TYPE" => isset($data["RELATED_TYPE"]) ? strtoupper(trim($data["RELATED_TYPE"])) : "",
                    "RELATED_ID" => isset($data["RELATED_ID"]) ? intval($data["RELATED_ID"]) : 0,
                    "SEND_STATUS" => isset($data["SEND_STATUS"]) ? strtoupper(trim($data["SEND_STATUS"])) : "QUEUED",
                    "QUEUED_ON" => $now,
                    "CREATE_ON" => $now,
                    "CREATE_BY" => intval($userId),
                    "UPDATE_ON" => $now,
                    "UPDATE_BY" => intval($userId),
                    "IS_ACTIVE" => 1
                ])->insert();
        return $id > 0 ? intval($id) : 0;
    }

    public static function sendQueued($limit = 10, $database = NULL, $userId = 1, $recurringOnly = false, $retryFailed = false) {
        if (!self::ensureOutboxTable($database)) {
            return ["SUCCESS" => 0, "MESSAGE" => "SYSTEM_EMAIL_OUTBOX_NOT_READY", "RESULTS" => []];
        }
        $limit = max(1, min(50, intval($limit)));
        $target = $database ? $database : Config::getServerDb();
        $db = new DbCompanyLoader($target);
        $status = $recurringOnly && $retryFailed ? "FAILED" : "QUEUED";
        $filters = ["SEND_STATUS" => $status, "IS_ACTIVE" => 1];
        if ($recurringOnly) {
            $filters["RELATED_TYPE"] = "RECURRING_INVOICE";
        }
        $rows = $db->select(["ID"], tableName::SYSTEM_EMAIL_OUTBOX)
                ->where($filters)->order("ID", "ASC")->limit($limit)->fetchAll();

        $results = [];
        $success = 0;
        $failed = 0;
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $id = (int) $row["ID"];
                if ($recurringOnly) {
                    $claim = (new DbCompanySave($target))->set_table(tableName::SYSTEM_EMAIL_OUTBOX)
                            ->set_columns(["SEND_STATUS" => "SENDING", "UPDATE_ON" => time()])
                            ->update_temp(["ID" => $id] + $filters);
                    if (empty($claim["affected_rows"])) {
                        continue;
                    }
                }
                try {
                    $result = self::sendOutboxRow($id, $target, $userId);
                } catch (Exception $error) {
                    if (!$recurringOnly) {
                        throw $error;
                    }
                    error_log('Recurring email delivery failed: ' . $error->getMessage());
                    (new DbCompanySave($target))->set_table(tableName::SYSTEM_EMAIL_OUTBOX)
                            ->set_columns(["SEND_STATUS" => "FAILED", "LAST_ERROR" => "Delivery failed"])
                            ->update(["ID" => $id, "SEND_STATUS" => "SENDING"]);
                    $result = ["SUCCESS" => 0, "MESSAGE" => "DELIVERY_FAILED", "ID" => $id];
                }
                $results[] = $result;
                if ($result["SUCCESS"] > 0) {
                    $success++;
                } else {
                    $failed++;
                }
            }
        }

        return [
                "SUCCESS" => $failed > 0 ? 0 : 1,
                "MESSAGE" => $failed > 0 ? "EMAIL_SEND_PARTIAL" : "TXN_SUCCESS",
                "TOTAL" => is_array($rows) ? count($rows) : 0,
                "SUCCESS_ROWS" => $success,
                "FAILED_ROWS" => $failed,
                "RESULTS" => $results
        ];
    }

    public static function sendOutboxRow($id, $database = NULL, $userId = 1) {
        $target = $database ? $database : Config::getServerDb();
        $db = new DbCompanyLoader($target);
        $row = $db->select([" * "], tableName::SYSTEM_EMAIL_OUTBOX)
                ->where(["ID" => intval($id), "IS_ACTIVE" => 1])
                ->fetchRow();
        if (!$row) {
            return ["SUCCESS" => 0, "MESSAGE" => "EMAIL_NOT_FOUND", "ID" => intval($id)];
        }

        $config = self::config();
        $result = self::sendMail($config, $row["TO_EMAILS"], $row["SUBJECT"], $row["BODY_TEXT"], $row["BODY_HTML"], $row["CC_EMAILS"], $row["BCC_EMAILS"]);
        $status = $result["SUCCESS"] > 0 ? "SENT" : "FAILED";
        (new DbCompanySave($target))->set_table(tableName::SYSTEM_EMAIL_OUTBOX)
                ->set_columns([
                    "SEND_STATUS" => $status,
                    "MESSAGE_ID" => isset($result["MESSAGE_ID"]) ? $result["MESSAGE_ID"] : "",
                    "REQUEST_JSON" => json_encode(["TO_EMAILS" => $row["TO_EMAILS"], "SUBJECT" => $row["SUBJECT"]]),
                    "RESPONSE_JSON" => json_encode($result),
                    "LAST_ERROR" => $result["SUCCESS"] > 0 ? "" : $result["MESSAGE"],
                    "SENT_ON" => $result["SUCCESS"] > 0 ? time() : 0,
                    "UPDATE_ON" => time(),
                    "UPDATE_BY" => intval($userId)
                ])
                ->update(["ID" => intval($id)]);

        return ["SUCCESS" => $result["SUCCESS"], "MESSAGE" => $result["MESSAGE"], "ID" => intval($id), "RS" => $result];
    }

    public static function testConnection() {
        $config = self::config();
        if (!self::isReady($config)) {
            return ["SUCCESS" => 0, "MESSAGE" => "SYSTEM_EMAIL_CONFIG_REQUIRED"];
        }
        return self::smtpConversation($config, NULL, TRUE);
    }

    public static function sendMail($config, $to, $subject, $bodyText, $bodyHtml = "", $cc = "", $bcc = "") {
        if (!self::isReady($config)) {
            return ["SUCCESS" => 0, "MESSAGE" => "SYSTEM_EMAIL_CONFIG_REQUIRED"];
        }
        if (trim($to) === "") {
            return ["SUCCESS" => 0, "MESSAGE" => "EMAIL_TO_REQUIRED"];
        }

        $messageId = "<" . uniqid("sysmail.", TRUE) . "@" . preg_replace("/^.*@/", "", $config["FROM_EMAIL"]) . ">";
        $mime = self::buildMime($config, $to, $subject, $bodyText, $bodyHtml, $cc, $messageId);
        $recipients = self::emailList($to . "," . $cc . "," . $bcc);
        if (count($recipients) === 0) {
            return ["SUCCESS" => 0, "MESSAGE" => "VALID_EMAIL_TO_REQUIRED"];
        }
        $result = self::smtpConversation($config, [
            "TO" => $recipients,
            "MIME" => $mime
        ], FALSE);
        $result["MESSAGE_ID"] = $result["SUCCESS"] > 0 ? $messageId : "";
        return $result;
    }

    private static function smtpConversation($config, $mail = NULL, $testOnly = FALSE) {
        $host = trim($config["SMTP_HOST"]);
        $port = intval($config["SMTP_PORT"]);
        $encryption = strtoupper(trim($config["SMTP_ENCRYPTION"]));
        $remote = $encryption === "SSL" ? "ssl://" . $host : $host;
        $errno = 0;
        $errstr = "";
        $fp = @fsockopen($remote, $port, $errno, $errstr, 20);
        if (!$fp) {
            return ["SUCCESS" => 0, "MESSAGE" => "SMTP_CONNECT_FAILED: " . $errstr];
        }
        stream_set_timeout($fp, 20);

        $log = [];
        $read = function () use ($fp, &$log) {
            $response = "";
            while (($line = fgets($fp, 515)) !== FALSE) {
                $response .= $line;
                if (strlen($line) >= 4 && substr($line, 3, 1) === " ") {
                    break;
                }
            }
            $log[] = trim($response);
            return $response;
        };
        $write = function ($command) use ($fp, &$log) {
            $log[] = "> " . preg_replace("/AUTH PLAIN .*/", "AUTH PLAIN ***", trim($command));
            fwrite($fp, $command . "\r\n");
        };
        $expect = function ($codes) use ($read) {
            $response = $read();
            $code = intval(substr($response, 0, 3));
            return in_array($code, $codes, TRUE) ? ["OK" => TRUE, "RESPONSE" => $response] : ["OK" => FALSE, "RESPONSE" => $response];
        };

        $hello = gethostname() ?: "localhost";
        if (!$expect([220])["OK"]) {
            fclose($fp);
            return ["SUCCESS" => 0, "MESSAGE" => "SMTP_GREETING_FAILED", "LOG" => $log];
        }
        $write("EHLO " . $hello);
        if (!$expect([250])["OK"]) {
            fclose($fp);
            return ["SUCCESS" => 0, "MESSAGE" => "SMTP_EHLO_FAILED", "LOG" => $log];
        }
        if ($encryption === "TLS") {
            $write("STARTTLS");
            if (!$expect([220])["OK"] || !stream_socket_enable_crypto($fp, TRUE, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($fp);
                return ["SUCCESS" => 0, "MESSAGE" => "SMTP_TLS_FAILED", "LOG" => $log];
            }
            $write("EHLO " . $hello);
            if (!$expect([250])["OK"]) {
                fclose($fp);
                return ["SUCCESS" => 0, "MESSAGE" => "SMTP_EHLO_TLS_FAILED", "LOG" => $log];
            }
        }

        $auth = base64_encode("\0" . $config["SMTP_USERNAME"] . "\0" . $config["SMTP_PASSWORD"]);
        $write("AUTH PLAIN " . $auth);
        if (!$expect([235])["OK"]) {
            fclose($fp);
            return ["SUCCESS" => 0, "MESSAGE" => "SMTP_AUTH_FAILED", "LOG" => $log];
        }
        if ($testOnly) {
            $write("QUIT");
            $read();
            fclose($fp);
            return ["SUCCESS" => 1, "MESSAGE" => "SMTP_CONNECTION_VERIFIED", "LOG" => $log];
        }

        $write("MAIL FROM:<" . self::cleanEmail($config["FROM_EMAIL"]) . ">");
        if (!$expect([250])["OK"]) {
            fclose($fp);
            return ["SUCCESS" => 0, "MESSAGE" => "SMTP_MAIL_FROM_FAILED", "LOG" => $log];
        }
        foreach ($mail["TO"] as $toEmail) {
            $write("RCPT TO:<" . $toEmail . ">");
            if (!$expect([250, 251])["OK"]) {
                fclose($fp);
                return ["SUCCESS" => 0, "MESSAGE" => "SMTP_RCPT_FAILED", "LOG" => $log];
            }
        }
        $write("DATA");
        if (!$expect([354])["OK"]) {
            fclose($fp);
            return ["SUCCESS" => 0, "MESSAGE" => "SMTP_DATA_FAILED", "LOG" => $log];
        }
        fwrite($fp, str_replace("\n.", "\n..", $mail["MIME"]) . "\r\n.\r\n");
        if (!$expect([250])["OK"]) {
            fclose($fp);
            return ["SUCCESS" => 0, "MESSAGE" => "SMTP_SEND_FAILED", "LOG" => $log];
        }
        $write("QUIT");
        $read();
        fclose($fp);
        return ["SUCCESS" => 1, "MESSAGE" => "EMAIL_SENT", "LOG" => $log];
    }

    private static function buildMime($config, $to, $subject, $bodyText, $bodyHtml, $cc, $messageId) {
        $from = self::headerAddress($config["FROM_EMAIL"], $config["FROM_NAME"]);
        $headers = [
                "From: " . $from,
                "To: " . self::headerText($to),
                trim($cc) !== "" ? "Cc: " . self::headerText($cc) : "",
                "Subject: " . self::encodeHeader(self::headerText($subject)),
                "Message-ID: " . $messageId,
                "Date: " . date("r"),
                "MIME-Version: 1.0"
        ];
        if (trim($config["REPLY_TO"]) !== "") {
            $headers[] = "Reply-To: " . self::headerText(self::cleanEmail($config["REPLY_TO"]));
        }

        if (trim($bodyHtml) !== "") {
            $boundary = "b" . md5(uniqid("", TRUE));
            $headers[] = "Content-Type: multipart/alternative; boundary=\"" . $boundary . "\"";
            return implode("\r\n", array_filter($headers)) . "\r\n\r\n"
                    . "--" . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n" . $bodyText . "\r\n"
                    . "--" . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n" . $bodyHtml . "\r\n"
                    . "--" . $boundary . "--";
        }

        $headers[] = "Content-Type: text/plain; charset=UTF-8";
        $headers[] = "Content-Transfer-Encoding: 8bit";
        return implode("\r\n", array_filter($headers)) . "\r\n\r\n" . $bodyText;
    }

    private static function emailList($value) {
        $emails = [];
        foreach (preg_split("/[,;]/", $value) as $part) {
            $email = self::cleanEmail($part);
            if ($email !== "" && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $emails[] = $email;
            }
        }
        return array_values(array_unique($emails));
    }

    private static function cleanEmail($value) {
        if (preg_match("/<([^>]+)>/", $value, $m)) {
            $value = $m[1];
        }
        return trim($value);
    }

    private static function headerAddress($email, $name) {
        $email = self::cleanEmail($email);
        $name = self::headerText($name);
        if ($name === "") {
            return "<" . $email . ">";
        }
        return self::encodeHeader($name) . " <" . $email . ">";
    }

    private static function headerText($value) {
        return trim(str_replace(["\r", "\n"], " ", $value));
    }

    private static function encodeHeader($value) {
        return "=?UTF-8?B?" . base64_encode($value) . "?=";
    }

    private static function isReady($config) {
        return trim($config["SMTP_HOST"]) !== ""
                && intval($config["SMTP_PORT"]) > 0
                && trim($config["SMTP_USERNAME"]) !== ""
                && trim($config["SMTP_PASSWORD"]) !== ""
                && filter_var(trim($config["FROM_EMAIL"]), FILTER_VALIDATE_EMAIL);
    }

    private static function ensureSecretTable() {
        $tableMigrator = new TableMigrator(Config::getServerDb());
        if (!$tableMigrator->tableExists(tableName::INTEGRATION_SECRETS)) {
            $tableMigrator->createTable(tableName::INTEGRATION_SECRETS, TableColumns::integrationSecretsColumns);
        }
        $tableMigrator->syncColumns(tableName::INTEGRATION_SECRETS, TableColumns::integrationSecretsColumns);
        return TRUE;
    }

    private static function secret($key) {
        try {
            self::ensureSecretTable();
            $db = new DbCompanyLoader(Config::getServerDb());
            $row = $db->select(["SECRET_VALUE"], tableName::INTEGRATION_SECRETS)
                    ->where(["APP_CODE" => self::APP_CODE, "SECRET_KEY" => $key, "IS_ACTIVE" => 1])
                    ->fetchRow();
            return $row ? trim($row["SECRET_VALUE"]) : "";
        } catch (Exception $e) {
            return "";
        }
    }

    private static function saveSecret($key, $value) {
        self::ensureSecretTable();
        $db = new DbCompanyLoader(Config::getServerDb());
        $row = $db->select(["ID"], tableName::INTEGRATION_SECRETS)
                ->where(["APP_CODE" => self::APP_CODE, "SECRET_KEY" => $key, "IS_ACTIVE" => 1])
                ->fetchRow();
        $save = new DbCompanySave(Config::getServerDb());
        if ($row) {
            return $save->set_table(tableName::INTEGRATION_SECRETS)
                            ->set_columns(["SECRET_VALUE" => $value, "UPDATE_ON" => Dates::get_current_millis()])
                            ->update(["ID" => $row["ID"]]);
        }
        return $save->set_table(tableName::INTEGRATION_SECRETS)
                        ->set_columns([
                            "APP_CODE" => self::APP_CODE,
                            "SECRET_KEY" => $key,
                            "SECRET_VALUE" => $value,
                            "CREATE_ON" => Dates::get_current_millis(),
                            "UPDATE_ON" => Dates::get_current_millis(),
                            "IS_ACTIVE" => 1
                        ])->insert();
    }

}
