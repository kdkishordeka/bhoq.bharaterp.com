<?php

class razorpay extends Controller {

    private $database = null;
    private $userId = 1;
    private $appCode = "RAZORPAY";

    public function create_payment_link() {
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
        $masterId = intval($this->arr($arr, "MASTER_ID", 0));
        if ($masterId <= 0) {
            echo json_encode($this->response(0, "MASTER_ID_REQUIRED"));
            return;
        }

        $invoice = $this->loadInvoice($masterId);
        if (!$invoice) {
            echo json_encode($this->response(0, "INVOICE_NOT_FOUND"));
            return;
        }

        $amount = round(floatval($this->arr($arr, "AMOUNT", 0)), 2);
        if ($amount <= 0) {
            $amount = round(floatval($this->arr($invoice, "OUTSTANDING_BALANCE", 0)), 2);
        }
        if ($amount <= 0) {
            $amount = round(floatval($this->arr($invoice, "GRAND_TOTAL", 0)), 2);
        }
        if ($amount <= 0) {
            echo json_encode($this->response(0, "INVALID_AMOUNT"));
            return;
        }

        $existingLink = $this->existingPaymentLink($masterId);
        if ($existingLink) {
            echo json_encode($this->response(1, "PAYMENT_LINK_EXISTS", [
                "ID" => intval($existingLink["ID"]),
                "PROVIDER_LINK_ID" => $this->arr($existingLink, "PROVIDER_LINK_ID", ""),
                "SHORT_URL" => $this->arr($existingLink, "SHORT_URL", ""),
                "STATUS" => $this->arr($existingLink, "STATUS", ""),
                "REUSED" => 1
            ]));
            return;
        }

        $config = $this->getConfig();
        if ($config["KEY_ID"] === "" || $config["KEY_SECRET"] === "") {
            echo json_encode($this->response(0, "RAZORPAY_KEYS_REQUIRED"));
            return;
        }

        $customer = $this->loadLedger(intval($this->arr($invoice, "LEDGER_ID", 0)));
        $expireDays = max(1, intval($config["PAYMENT_LINK_EXPIRY_DAYS"]));
        $expireBy = time() + ($expireDays * 86400);
        $payload = [
            "amount" => intval(round($amount * 100)),
            "currency" => "INR",
            "accept_partial" => false,
            "expire_by" => $expireBy,
            "reference_id" => $this->arr($invoice, "VCH_NO", "SALE-" . $masterId),
            "description" => "Invoice " . $this->arr($invoice, "VCH_NO", $masterId),
            "customer" => [
                "name" => $this->arr($customer, "LEDGER_NAME", $this->arr($invoice, "LEDGER_NAME", "")),
                "contact" => $this->arr($customer, "PHONE_NO", ""),
                "email" => $this->arr($customer, "EMAIL", "")
            ],
            "notify" => [
                "sms" => false,
                "email" => false
            ],
            "notes" => [
                "erp_master_id" => (string) $masterId,
                "erp_invoice_uuid" => $this->arr($invoice, "UUID", ""),
                "erp_vch_no" => $this->arr($invoice, "VCH_NO", "")
            ]
        ];

        $apiResp = $this->razorpayRequest("POST", "https://api.razorpay.com/v1/payment_links", $payload, $config);
        $responseJson = json_encode($apiResp["RS"]);
        $providerLinkId = $this->arr($apiResp["RS"], "id", "");
        $shortUrl = $this->arr($apiResp["RS"], "short_url", "");
        $status = $apiResp["SUCCESS"] > 0 ? strtoupper($this->arr($apiResp["RS"], "status", "CREATED")) : "ERROR";

        $save = new DbCompanySave($this->database);
        $linkId = $save->set_table(tableName::T_PAYMENT_LINKS)->set_columns([
            "PROVIDER" => "RAZORPAY",
            "PROVIDER_LINK_ID" => $providerLinkId,
            "APP_CODE" => $this->appCode,
            "MASTER_ID" => $masterId,
            "INVOICE_UUID" => $this->arr($invoice, "UUID", ""),
            "VCH_NO" => $this->arr($invoice, "VCH_NO", ""),
            "LEDGER_ID" => intval($this->arr($invoice, "LEDGER_ID", 0)),
            "CUSTOMER_NAME" => $this->arr($customer, "LEDGER_NAME", $this->arr($invoice, "LEDGER_NAME", "")),
            "CUSTOMER_PHONE" => $this->arr($customer, "PHONE_NO", ""),
            "CUSTOMER_EMAIL" => $this->arr($customer, "EMAIL", ""),
            "AMOUNT" => $amount,
            "CURRENCY" => "INR",
            "SHORT_URL" => $shortUrl,
            "STATUS" => $status,
            "EXPIRE_BY" => $expireBy,
            "REQUEST_JSON" => json_encode($payload),
            "RESPONSE_JSON" => $responseJson,
            "LAST_ERROR" => $apiResp["SUCCESS"] > 0 ? "" : $apiResp["MESSAGE"],
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ])->insert();

        if ($apiResp["SUCCESS"] > 0) {
            $this->writeSyncLog("CREATE_PAYMENT_LINK", "SUCCESS", 1, 1, 0, "Payment link created");
            echo json_encode($this->response($linkId, "TXN_SUCCESS", [
                "ID" => $linkId,
                "PROVIDER_LINK_ID" => $providerLinkId,
                "SHORT_URL" => $shortUrl,
                "STATUS" => $status
            ]));
        } else {
            $this->writeSyncLog("CREATE_PAYMENT_LINK", "FAILED", 1, 0, 1, $apiResp["MESSAGE"]);
            echo json_encode($this->response(0, "RAZORPAY_LINK_FAILED", $apiResp));
        }
    }

    public function links() {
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

        $arr = filter_input_array(INPUT_GET);
        if (!$arr) {
            $arr = filter_input_array(INPUT_POST);
        }
        $masterId = intval($this->arr($arr, "MASTER_ID", 0));
        $status = strtoupper(trim($this->arr($arr, "STATUS", "")));
        $postStatus = strtoupper(trim($this->arr($arr, "VOUCHER_POST_STATUS", "")));
        $search = trim($this->arr($arr, "SEARCH", ""));
        $fromDate = trim($this->arr($arr, "FROM_DATE", ""));
        $toDate = trim($this->arr($arr, "TO_DATE", ""));

        $where = ["pl.IS_ACTIVE = ?"];
        $params = [1];

        if ($masterId > 0) {
            $where[] = "pl.MASTER_ID = ?";
            $params[] = $masterId;
        }
        if ($status !== "") {
            $where[] = "pl.STATUS = ?";
            $params[] = $status;
        }
        if ($postStatus !== "") {
            $where[] = "pl.VOUCHER_POST_STATUS = ?";
            $params[] = $postStatus;
        }
        if ($search !== "") {
            $where[] = "(pl.VCH_NO LIKE ? OR pl.CUSTOMER_NAME LIKE ? OR pl.CUSTOMER_PHONE LIKE ? OR pl.PROVIDER_LINK_ID LIKE ? OR pl.PROVIDER_PAYMENT_ID LIKE ?)";
            $term = "%" . $search . "%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        if ($fromDate !== "") {
            $fromTime = strtotime($fromDate . " 00:00:00");
            if ($fromTime > 0) {
                $where[] = "pl.CREATE_ON >= ?";
                $params[] = $fromTime;
            }
        }
        if ($toDate !== "") {
            $toTime = strtotime($toDate . " 23:59:59");
            if ($toTime > 0) {
                $where[] = "pl.CREATE_ON <= ?";
                $params[] = $toTime;
            }
        }

        $pdo = new TableMigrator($this->database);
        $select = "pl.*";
        $join = "";
        if ($pdo->tableExists(tableName::T_WHATSAPP_OUTBOX)) {
            $select .= ", wo.STATUS AS WHATSAPP_STATUS, wo.PROVIDER_MESSAGE_ID AS WHATSAPP_MESSAGE_ID, wo.LAST_ERROR AS WHATSAPP_LAST_ERROR, wo.SENT_ON AS WHATSAPP_SENT_ON, wo.DELIVERED_ON AS WHATSAPP_DELIVERED_ON, wo.READ_ON AS WHATSAPP_READ_ON";
            $join = " LEFT JOIN " . tableName::T_WHATSAPP_OUTBOX . " wo ON wo.ID = (SELECT MAX(wi.ID) FROM " . tableName::T_WHATSAPP_OUTBOX . " wi WHERE wi.PAYMENT_LINK_ID = pl.ID AND wi.IS_ACTIVE = 1)";
        }
        $sql = "SELECT " . $select . " FROM " . tableName::T_PAYMENT_LINKS . " pl" . $join . " WHERE " . implode(" AND ", $where) . " ORDER BY pl.ID DESC LIMIT 500";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : []));
    }

    public function retry_post() {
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
        $id = intval($this->arr($arr, "ID", 0));
        if ($id <= 0) {
            echo json_encode($this->response(0, "ID_REQUIRED"));
            return;
        }

        $link = (new DbCompanyLoader($this->database))->select([" * "], tableName::T_PAYMENT_LINKS)
                ->where(["ID" => $id, "IS_ACTIVE" => 1])
                ->fetchRow();
        if (!$link) {
            echo json_encode($this->response(0, "PAYMENT_LINK_NOT_FOUND"));
            return;
        }
        if (strtoupper($link["STATUS"]) !== "PAID") {
            echo json_encode($this->response(0, "PAYMENT_NOT_PAID"));
            return;
        }

        $result = $this->postSaleReceiptForPaymentLink($link["PROVIDER_LINK_ID"], $link["PROVIDER_PAYMENT_ID"], json_decode($link["RESPONSE_JSON"], true));
        $updates = [
            "VOUCHER_POST_STATUS" => $result["STATUS"],
            "LAST_ERROR" => $result["STATUS"] === "POSTED" ? "" : $result["MESSAGE"],
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $auth->getUid()
        ];
        if (intval($result["RECEIPT_VOUCHER_ID"]) > 0) {
            $updates["RECEIPT_VOUCHER_ID"] = intval($result["RECEIPT_VOUCHER_ID"]);
        }
        (new DbCompanySave($this->database))->set_table(tableName::T_PAYMENT_LINKS)->set_columns($updates)->update(["ID" => $id]);

        echo json_encode($this->response($result["STATUS"] === "POSTED" ? 1 : 0, $result["MESSAGE"], $result));
    }

    public function webhook($companyUuid = "") {
        $rawBody = file_get_contents("php://input");
        $payload = json_decode($rawBody, true);
        $eventName = is_array($payload) ? $this->arr($payload, "event", "") : "";
        $eventId = is_array($payload) ? $this->arr($payload, "id", "") : "";
        $signature = $this->headerValue("X-Razorpay-Signature");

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

        $webhookSecret = $this->getSecret("WEBHOOK_SECRET");
        if ($webhookSecret !== "") {
            $expected = hash_hmac("sha256", $rawBody, $webhookSecret);
            if (!hash_equals($expected, $signature)) {
                $this->saveWebhookEvent($eventId, $eventName, "", "", $signature, $rawBody, "INVALID_SIGNATURE", "Signature verification failed");
                http_response_code(400);
                echo json_encode($this->response(0, "INVALID_SIGNATURE"));
                return;
            }
        }

        $linkId = $this->extractPaymentLinkId($payload);
        $paymentId = $this->extractPaymentId($payload);
        $webhookEventId = $this->saveWebhookEvent($eventId, $eventName, $linkId, $paymentId, $signature, $rawBody, "RECEIVED", "");
        $processStatus = "PROCESSED";
        $processMessage = "";

        if ($linkId !== "") {
            $processResult = $this->updateLinkFromWebhook($linkId, $paymentId, $eventName, $payload);
            $processStatus = $processResult["STATUS"];
            $processMessage = $processResult["MESSAGE"];
        } else {
            $processStatus = "IGNORED";
            $processMessage = "PAYMENT_LINK_ID_NOT_FOUND";
        }

        $this->markWebhookEvent($webhookEventId, $processStatus, $processMessage);

        echo json_encode($this->response(1, "TXN_SUCCESS"));
    }

    private function tablesReady() {
        $db = new TableMigrator($this->database);
        return $db->tableExists(tableName::T_INTEGRATION_SECRETS)
                && $db->tableExists(tableName::T_INTEGRATION_SYNC_LOGS)
                && $db->tableExists(tableName::T_PAYMENT_LINKS)
                && $db->tableExists(tableName::T_PAYMENT_WEBHOOK_EVENTS)
                && $db->tableExists(tableName::T_PAYMENT_SETTLEMENTS);
    }

    private function loadInvoice($masterId) {
        $db = new DbCompanyLoader($this->database);
        return $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $masterId, "IS_ACTIVE" => 1])->fetchRow();
    }

    private function loadLedger($ledgerId) {
        if ($ledgerId <= 0) {
            return [];
        }
        $db = new DbCompanyLoader($this->database);
        $row = $db->select([" * "], tableName::T_LEDGER_MASTER)->where(["ID" => $ledgerId])->fetchRow();
        return $row ? $row : [];
    }

    private function existingPaymentLink($masterId) {
        $masterId = intval($masterId);
        if ($masterId <= 0) {
            return false;
        }
        $db = new TableMigrator($this->database);
        $stmt = $db->prepare("SELECT * FROM " . tableName::T_PAYMENT_LINKS . " WHERE MASTER_ID = ? AND PROVIDER = ? AND IS_ACTIVE = 1 AND SHORT_URL <> '' AND STATUS NOT IN ('ERROR','CANCELLED','EXPIRED','PAID') AND (EXPIRE_BY = 0 OR EXPIRE_BY > ?) ORDER BY ID DESC LIMIT 1");
        $stmt->execute([$masterId, "RAZORPAY", time()]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : false;
    }

    private function getConfig() {
        return [
            "KEY_ID" => $this->getSecret("KEY_ID"),
            "KEY_SECRET" => $this->getSecret("KEY_SECRET"),
            "PAYMENT_LINK_EXPIRY_DAYS" => $this->getSecret("PAYMENT_LINK_EXPIRY_DAYS") ?: "7"
        ];
    }

    private function getSecret($key) {
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(["SECRET_VALUE"], tableName::T_INTEGRATION_SECRETS)
                ->where(["APP_CODE" => $this->appCode, "SECRET_KEY" => $key, "IS_ACTIVE" => 1])
                ->fetchRow();
        return $row ? trim($row["SECRET_VALUE"]) : "";
    }

    private function razorpayRequest($method, $url, $payload, $config) {
        if (!function_exists("curl_init")) {
            return ["SUCCESS" => 0, "MESSAGE" => "CURL_NOT_AVAILABLE", "RS" => []];
        }

        $ch = curl_init($url);
        $headers = ["Content-Type: application/json"];
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $config["KEY_ID"] . ":" . $config["KEY_SECRET"]);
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

        $message = is_array($json) && isset($json["error"]["description"]) ? $json["error"]["description"] : "HTTP_" . $httpCode;
        return ["SUCCESS" => 0, "MESSAGE" => $message, "RS" => is_array($json) ? $json : ["RAW" => $body]];
    }

    private function saveWebhookEvent($eventId, $eventName, $linkId, $paymentId, $signature, $rawBody, $status, $message) {
        $save = new DbCompanySave($this->database);
        return $save->set_table(tableName::T_PAYMENT_WEBHOOK_EVENTS)->set_columns([
            "PROVIDER" => "RAZORPAY",
            "EVENT_ID" => $eventId,
            "EVENT_NAME" => $eventName,
            "PROVIDER_LINK_ID" => $linkId,
            "PROVIDER_PAYMENT_ID" => $paymentId,
            "SIGNATURE" => $signature,
            "PAYLOAD_JSON" => $rawBody,
            "PROCESS_STATUS" => $status,
            "MESSAGE" => $message,
            "RECEIVED_ON" => time(),
            "PROCESSED_ON" => 0,
            "IS_ACTIVE" => 1
        ])->insert();
    }

    private function markWebhookEvent($id, $status, $message) {
        if (intval($id) <= 0) {
            return 0;
        }
        $save = new DbCompanySave($this->database);
        return $save->set_table(tableName::T_PAYMENT_WEBHOOK_EVENTS)->set_columns([
            "PROCESS_STATUS" => $status,
            "MESSAGE" => $message,
            "PROCESSED_ON" => time()
        ])->update(["ID" => $id]);
    }

    private function updateLinkFromWebhook($linkId, $paymentId, $eventName, $payload) {
        $status = "WEBHOOK_RECEIVED";
        if ($eventName === "payment_link.paid" || $eventName === "payment.captured") {
            $status = "PAID";
        } elseif ($eventName === "payment.failed") {
            $status = "FAILED";
        } elseif ($eventName === "payment_link.cancelled") {
            $status = "CANCELLED";
        }

        $postStatus = $status === "PAID" ? "READY" : "PENDING";
        $postMessage = "";
        $receiptVoucherId = 0;

        if ($status === "PAID") {
            $postResult = $this->postSaleReceiptForPaymentLink($linkId, $paymentId, $payload);
            $postStatus = $postResult["STATUS"];
            $postMessage = $postResult["MESSAGE"];
            $receiptVoucherId = intval($postResult["RECEIPT_VOUCHER_ID"]);
        }

        $updates = [
            "PROVIDER_PAYMENT_ID" => $paymentId,
            "STATUS" => $status,
            "RESPONSE_JSON" => json_encode($payload),
            "VOUCHER_POST_STATUS" => $postStatus,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => 0
        ];

        if ($receiptVoucherId > 0) {
            $updates["RECEIPT_VOUCHER_ID"] = $receiptVoucherId;
        }
        if ($postMessage !== "") {
            $updates["LAST_ERROR"] = $postStatus === "POSTED" ? "" : $postMessage;
        }

        $save = new DbCompanySave($this->database);
        $save->set_table(tableName::T_PAYMENT_LINKS)->set_columns($updates)->update(["PROVIDER_LINK_ID" => $linkId]);

        return [
            "STATUS" => $postStatus === "ERROR" ? "ERROR" : "PROCESSED",
            "MESSAGE" => $postMessage
        ];
    }

    private function postSaleReceiptForPaymentLink($linkId, $paymentId, $payload) {
        $db = new DbCompanyLoader($this->database);
        $link = $db->select([" * "], tableName::T_PAYMENT_LINKS)
                ->where(["PROVIDER_LINK_ID" => $linkId, "IS_ACTIVE" => 1])
                ->fetchRow();

        if (!$link) {
            return ["STATUS" => "ERROR", "MESSAGE" => "PAYMENT_LINK_NOT_FOUND", "RECEIPT_VOUCHER_ID" => 0];
        }

        if (strtoupper($link["VOUCHER_POST_STATUS"]) === "POSTED" || intval($link["RECEIPT_VOUCHER_ID"]) > 0) {
            return ["STATUS" => "POSTED", "MESSAGE" => "ALREADY_POSTED", "RECEIPT_VOUCHER_ID" => intval($link["RECEIPT_VOUCHER_ID"])];
        }

        $amount = $this->paidAmountFromWebhook($payload);
        if ($amount <= 0) {
            $amount = round(floatval($link["AMOUNT"]), 2);
        }
        if ($amount <= 0) {
            return ["STATUS" => "ERROR", "MESSAGE" => "INVALID_PAYMENT_AMOUNT", "RECEIPT_VOUCHER_ID" => 0];
        }

        if (!class_exists("sale_save")) {
            require_once "app/req/sale_save.php";
        }

        $saleSave = new sale_save();
        $posted = $saleSave->post_razorpay_receipt($this->database, intval($link["MASTER_ID"]), $amount, 0);
        if (intval($posted["SUCCESS"]) > 0) {
            $receiptId = $this->resolveReceiptVoucherId(intval($link["MASTER_ID"]));
            $this->writeSyncLog("POST_RAZORPAY_RECEIPT", "SUCCESS", 1, 1, 0, "Payment " . $paymentId . " posted against invoice " . $link["VCH_NO"]);
            return ["STATUS" => "POSTED", "MESSAGE" => "TXN_SUCCESS", "RECEIPT_VOUCHER_ID" => $receiptId];
        }

        $message = isset($posted["MASSAGE"]) ? $posted["MASSAGE"] : "RECEIPT_POST_FAILED";
        $this->writeSyncLog("POST_RAZORPAY_RECEIPT", "FAILED", 1, 0, 1, $message);
        return ["STATUS" => "ERROR", "MESSAGE" => $message, "RECEIPT_VOUCHER_ID" => 0];
    }

    private function paidAmountFromWebhook($payload) {
        if (!is_array($payload)) {
            return 0;
        }

        $payment = $this->arr($this->arr($this->arr($payload, "payload", []), "payment", []), "entity", []);
        if (is_array($payment) && isset($payment["amount"])) {
            return round(floatval($payment["amount"]) / 100, 2);
        }

        $paymentLink = $this->arr($this->arr($this->arr($payload, "payload", []), "payment_link", []), "entity", []);
        if (is_array($paymentLink) && isset($paymentLink["amount_paid"])) {
            return round(floatval($paymentLink["amount_paid"]) / 100, 2);
        }

        return 0;
    }

    private function resolveReceiptVoucherId($masterId) {
        $row = (new DbCompanyLoader($this->database))
                ->select(["RECEIPT_BANK_VCH_ID"], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $masterId])
                ->fetchRow();
        return $row ? intval($row["RECEIPT_BANK_VCH_ID"]) : 0;
    }

    private function extractPaymentLinkId($payload) {
        if (!is_array($payload)) {
            return "";
        }
        $paymentLink = $this->arr($this->arr($this->arr($payload, "payload", []), "payment_link", []), "entity", []);
        if (is_array($paymentLink) && !empty($paymentLink["id"])) {
            return $paymentLink["id"];
        }
        $payment = $this->arr($this->arr($this->arr($payload, "payload", []), "payment", []), "entity", []);
        if (is_array($payment) && !empty($payment["notes"]["payment_link_id"])) {
            return $payment["notes"]["payment_link_id"];
        }
        if (is_array($payment) && !empty($payment["invoice_id"])) {
            return $payment["invoice_id"];
        }
        return "";
    }

    private function extractPaymentId($payload) {
        if (!is_array($payload)) {
            return "";
        }
        $payment = $this->arr($this->arr($this->arr($payload, "payload", []), "payment", []), "entity", []);
        return is_array($payment) ? $this->arr($payment, "id", "") : "";
    }

    private function writeSyncLog($type, $status, $total, $success, $failed, $message) {
        $save = new DbCompanySave($this->database);
        return $save->set_table(tableName::T_INTEGRATION_SYNC_LOGS)->set_columns([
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
        return [
            "SUCCESS" => $success,
            "MASSAGE" => $message,
            "RS" => $rs
        ];
    }
}
