<?php

class OpenMarketing {

    const MODULE_DISABLED = "WHATSAPP_MODULE_DISABLED";
    const APP_CODE = "OPENMARKETING";
    const DEFAULT_BASE_URL = "https://openmarketing.in";
    const V3_CREATE_SESSION_PATH = "/api/v3/create-session";
    const V3_SESSION_STATUS_PATH = "/api/v3/session-status/";
    const V3_SEND_MESSAGE_PATH = "/api/v3/send-message";
    const V3_SEND_MEDIA_PATH = "/api/v3/send-media";
    const V3_LOGOUT_SESSION_PATH = "/api/v3/logout-session";
    const V1_TEMPLATES_PATH = "/api/v1/templates";

    private $database;
    private $mobileNo = "";
    private $msg = '';
    private $companyId = "";
    private $companyName = "";
    private $apiKey = "";
    private $fileUrl = '';
    private $templateId = '';
    private $templateVariables = [];
    private $baseUrl = self::DEFAULT_BASE_URL;
    private $countryCode = "91";
    private $idempotencyKey = "";
    private $notificationCategory = "";
    private $invoiceReference = "";
    private $scheduledAt = "";
    private $scheduledLocal = "";
    private $timezone = "";

    public function __construct($companyId = null, $apiKey = null, $database = null) {
        $this->database = $database !== null ? $database : Config::getDatabase();
        $config = $this->loadConfig();

        $this->companyId = $companyId !== null ? trim((string) $companyId) : $config["COMPANY_ID"];
        $this->companyName = $config["COMPANY_NAME"];
        $this->apiKey = $apiKey !== null ? trim((string) $apiKey) : $config["API_KEY"];
        $this->baseUrl = $config["BASE_URL"] !== "" ? $config["BASE_URL"] : self::DEFAULT_BASE_URL;
        $this->countryCode = $config["COUNTRY_CODE"] !== "" ? $config["COUNTRY_CODE"] : "91";
    }

    public static function isModuleEnabled($database) {
        $db = new DbCompanyLoader($database);
        $module = $db->select(["STATUS"], tableName::MODULES)
                ->where(["CODE" => Module::FREE_WHATSAPP, "IS_ACTIVE" => 1])
                ->fetchRow();

        return (int) (isset($module["STATUS"]) ? $module["STATUS"] : 0) === 1;
    }

    public function setMobileNo($mobile) {
        $this->mobileNo = $mobile;
        return $this;
    }

    public function setMessage($message) {
        $this->msg = $message;
        return $this;
    }

    public function setFile($fileUrl) {
        $this->fileUrl = $fileUrl;
        return $this;
    }

    public function setTemplate($templateId, $variables = []) {
        $this->templateId = trim((string) $templateId);
        $this->templateVariables = is_array($variables) ? $variables : [];
        return $this;
    }

    public function setCountryCode($countryCode) {
        $countryCode = preg_replace('/\D+/', '', (string) $countryCode);
        if ($countryCode !== "") {
            $this->countryCode = $countryCode;
        }
        return $this;
    }

    public function setIdempotencyKey($key) {
        $this->idempotencyKey = trim((string) $key);
        return $this;
    }

    public function setNotificationCategory($category) {
        $this->notificationCategory = trim((string) $category);
        return $this;
    }

    public function setInvoiceReference($reference) {
        $this->invoiceReference = trim((string) $reference);
        return $this;
    }

    public function setSchedule($scheduledAt = "", $scheduledLocal = "", $timezone = "") {
        $this->scheduledAt = trim((string) $scheduledAt);
        $this->scheduledLocal = trim((string) $scheduledLocal);
        $this->timezone = trim((string) $timezone);
        return $this;
    }

    public function send() {
        if (!self::isModuleEnabled($this->database)) {
            return $this->failedResponse(self::MODULE_DISABLED);
        }

        $to = $this->formatPhone($this->mobileNo);
        if (!$this->hasGatewayConfig()) {
            return $this->failedResponse("OPENMARKETING_SERVER_CONFIG_REQUIRED");
        }
        if ($to === "") {
            return $this->failedResponse("PHONE_NUMBER_REQUIRED");
        }
        if ($this->templateId === "" && trim((string) $this->msg) === "" && $this->fileUrl === "") {
            return $this->failedResponse("MESSAGE_REQUIRED");
        }

        if ($this->fileUrl !== "") {
            return $this->sendMediaV3($to);
        }

        return $this->sendMessageV3($to);
    }

    public static function sendTextAlert($phone, $message, $database = null) {
        $phone = trim((string) $phone);
        $message = trim((string) $message);
        if ($phone === "" || $message === "") {
            return false;
        }

        if ($database === null && class_exists("OpenAuth")
                && method_exists("OpenAuth", "getResult")
                && method_exists("OpenAuth", "getDatabase")
                && is_array(OpenAuth::getResult())
                && !empty(OpenAuth::getResult())) {
            $database = OpenAuth::getDatabase();
        }

        try {
            $response = (new self(null, null, $database))
                    ->setMobileNo($phone)
                    ->setMessage($message)
                    ->send();
            return self::isAccepted($response);
        } catch (Throwable $e) {
            error_log("OpenMarketing WhatsApp alert failed: " . $e->getMessage());
            return false;
        }
    }

    public function testConnection() {
        if (!self::isModuleEnabled($this->database)) {
            return ["ok" => false, "message" => self::MODULE_DISABLED, "http_status" => 0];
        }

        if (!$this->hasGatewayConfig()) {
            return ["ok" => false, "message" => "OPENMARKETING_SERVER_CONFIG_REQUIRED"];
        }

        $url = $this->apiOrigin() . "/api/v1/accounts/" . rawurlencode($this->companyId);
        $decoded = $this->request($url, "GET", null, $this->authHeaders());
        $httpStatus = isset($decoded["http_status"]) ? (int) $decoded["http_status"] : 0;
        $providerMessage = $this->responseMessage($decoded);

        if (isset($decoded["transport_error"]) && $decoded["transport_error"]) {
            return ["ok" => false, "message" => $providerMessage, "http_status" => $httpStatus];
        }
        if ($httpStatus === 401) {
            $message = "OpenMarketing API key is invalid, expired, or revoked";
        } else if ($httpStatus === 403) {
            $message = "OpenMarketing API key is not authorized for this company";
        } else if ($httpStatus === 404) {
            $message = "OpenMarketing company ID was not found";
        } else {
            $message = $providerMessage !== "" ? $providerMessage : "OPENMARKETING_CONNECTION_FAILED";
        }
        return [
            "ok" => $httpStatus >= 200 && $httpStatus < 300,
            "message" => $httpStatus >= 200 && $httpStatus < 300 ? "OpenMarketing credentials verified" : $message,
            "http_status" => $httpStatus,
            "response" => is_array($decoded) ? $decoded : []
        ];
    }

    public function sessionStatus() {
        if (!self::isModuleEnabled($this->database)) {
            return ["success" => false, "message" => self::MODULE_DISABLED, "http_status" => 0];
        }

        if (!$this->hasGatewayConfig()) {
            return ["success" => false, "message" => "OPENMARKETING_SERVER_CONFIG_REQUIRED", "http_status" => 0];
        }

        $url = $this->apiOrigin() . self::V3_SESSION_STATUS_PATH . rawurlencode($this->companyId);
        return $this->request($url, "GET", null, $this->authHeaders());
    }

    public function createSession() {
        if (!self::isModuleEnabled($this->database)) {
            return ["success" => false, "message" => self::MODULE_DISABLED, "http_status" => 0];
        }

        if (!$this->hasGatewayConfig()) {
            return ["success" => false, "message" => "OPENMARKETING_SERVER_CONFIG_REQUIRED", "http_status" => 0];
        }

        $payload = json_encode([
            "sessionId" => $this->companyId,
            "display_name" => $this->companyName
        ]);
        if ($payload === false) {
            return ["success" => false, "message" => "OPENMARKETING_PAYLOAD_INVALID", "http_status" => 0];
        }

        $headers = $this->authHeaders();
        $headers[] = "Content-Type: application/json";
        return $this->request($this->apiOrigin() . self::V3_CREATE_SESSION_PATH, "POST", $payload, $headers);
    }

    public function logoutSession() {
        if (!self::isModuleEnabled($this->database)) {
            return ["success" => false, "message" => self::MODULE_DISABLED, "http_status" => 0];
        }

        if (!$this->hasGatewayConfig()) {
            return ["success" => false, "message" => "OPENMARKETING_SERVER_CONFIG_REQUIRED", "http_status" => 0];
        }

        $payload = json_encode(["sessionId" => $this->companyId]);
        if ($payload === false) {
            return ["success" => false, "message" => "OPENMARKETING_PAYLOAD_INVALID", "http_status" => 0];
        }

        $headers = $this->authHeaders();
        $headers[] = "Content-Type: application/json";
        return $this->request($this->apiOrigin() . self::V3_LOGOUT_SESSION_PATH, "POST", $payload, $headers);
    }

    public function getTemplates() {
        if (!self::isModuleEnabled($this->database)) {
            return $this->failedResponse(self::MODULE_DISABLED);
        }

        if (!$this->hasGatewayConfig()) {
            return $this->failedResponse("OPENMARKETING_SERVER_CONFIG_REQUIRED");
        }

        $url = $this->apiOrigin() . self::V1_TEMPLATES_PATH . "?company_id=" . rawurlencode($this->companyId);
        return $this->request($url, "GET", null, $this->authHeaders());
    }

    public function getJob($jobId) {
        if (!self::isModuleEnabled($this->database)) {
            return $this->failedResponse(self::MODULE_DISABLED);
        }

        $jobId = trim((string) $jobId);
        if (!$this->hasGatewayConfig()) {
            return $this->failedResponse("OPENMARKETING_SERVER_CONFIG_REQUIRED");
        }
        if ($jobId === "") {
            return $this->failedResponse("JOB_ID_REQUIRED");
        }

        $url = $this->apiOrigin() . "/api/v1/jobs/" . rawurlencode($jobId);
        return $this->request($url, "GET", null, $this->authHeaders());
    }

    public static function isAccepted($response) {
        return is_array($response) && ((isset($response['ok']) && $response['ok'] === true) || (isset($response['status']) && ($response['status'] === 'Success' || $response['status'] === 'queued' || $response['status'] === 'processing')) || (isset($response['success']) && $response['success'] === true) || (isset($response['message_status']) && $response['message_status'] === 'Success'));
    }

    public function shareDocument($company_name, $share_link) {
        $massage = "*Dear valued customer*,\n\nWe hope this message finds you well. We are delighted to inform you that your recent purchase with *{$company_name}* has been processed successfully, and an invoice has been generated for your reference. You can download your invoice by clicking on the link below:\n\n📥 *Download Invoice: {$share_link}*\n\nPlease keep this invoice for your records. We are always here to help and provide any necessary information.\n\nWe sincerely appreciate your business and look forward to serving you again in the future.\n\nThank you for choosing {$company_name}. Have a wonderful day!\n\nBest regards,\nCustomer Service Team\n{$company_name}";
        $this->msg = $massage;
        return $this;
    }

    private function loadConfig() {
        $companyId = "";
        if (class_exists("Session") && method_exists("Session", "getCompanyUUID")) {
            $companyId = trim((string) Session::getCompanyUUID());
        }
        if ($companyId === "" && class_exists("Session") && method_exists("Session", "getCompanyId")) {
            $companyId = trim((string) Session::getCompanyId());
        }
        if ($companyId === "" && class_exists("OpenAuth") && method_exists("OpenAuth", "getCompanyUuid")) {
            $companyId = trim((string) OpenAuth::getCompanyUuid());
        }
        if ($companyId === "" && class_exists("OpenAuth") && method_exists("OpenAuth", "getId")) {
            $companyId = trim((string) OpenAuth::getId());
        }
        if ($companyId === "") {
            $companyId = $this->getEnvironmentValue("OPENMARKETING_COMPANY_ID");
        }

        $companyName = class_exists("Session") && method_exists("Session", "getCompanyName")
                ? trim((string) Session::getCompanyName())
                : "";
        if ($companyName === "" && class_exists("OpenAuth") && method_exists("OpenAuth", "getCompany")) {
            $company = OpenAuth::getCompany();
            if (is_array($company)) {
                $companyName = trim((string) (isset($company["COMPANY_NAME"]) ? $company["COMPANY_NAME"] : (isset($company["NAME"]) ? $company["NAME"] : "")));
            }
        }

        $config = [
            "COMPANY_ID" => $companyId,
            "COMPANY_NAME" => $companyName !== "" ? $companyName : $this->getEnvironmentValue("OPENMARKETING_DISPLAY_NAME"),
            "API_KEY" => defined("OPENMARKETING_API_KEY") ? OPENMARKETING_API_KEY : $this->getEnvironmentValue("OPENMARKETING_API_KEY"),
            "BASE_URL" => defined("OPENMARKETING_BASE_URL") ? OPENMARKETING_BASE_URL : self::DEFAULT_BASE_URL,
            "COUNTRY_CODE" => $this->getEnvironmentValue("OPENMARKETING_COUNTRY_CODE")
        ];

        if (class_exists("Config") && class_exists("DbCompanyLoader") && class_exists("tableName")) {
            try {
                $db = new DbCompanyLoader($this->database);
                $rows = $db->select(["SECRET_KEY", "SECRET_VALUE"], tableName::T_INTEGRATION_SECRETS)
                        ->where(["APP_CODE" => self::APP_CODE, "IS_ACTIVE" => 1])
                        ->fetchAll();
                foreach ($rows as $row) {
                    $key = trim((string) $row["SECRET_KEY"]);
                    if ($key === "COUNTRY_CODE") {
                        if ($config[$key] === "") {
                            $config[$key] = trim((string) $row["SECRET_VALUE"]);
                        }
                    }
                }
            } catch (Exception $e) {
                // Environment values remain available when the company secret table is unavailable.
            }
        }
        if ($config["COUNTRY_CODE"] === "") {
            $config["COUNTRY_CODE"] = "91";
        }

        return $config;
    }

    private function sendMessageV3($to) {
        $payload = [
            "sessionId" => $this->companyId,
            "to" => $to
        ];

        if ($this->templateId !== "") {
            $payload["template_id"] = $this->templateId;
            $payload["variables"] = $this->templateVariables;
        } else {
            $payload["message"] = (string) $this->msg;
        }

        $this->addScheduleFields($payload);
        $json = json_encode($payload);
        if ($json === false) {
            return $this->failedResponse("OPENMARKETING_PAYLOAD_INVALID");
        }

        $headers = $this->authHeaders();
        $headers[] = "Content-Type: application/json";
        return $this->request($this->apiOrigin() . self::V3_SEND_MESSAGE_PATH, "POST", $json, $headers);
    }

    private function sendMediaV3($to) {
        $upload = $this->resolveUploadFile($this->fileUrl);
        if (!$upload["ok"]) {
            return $this->failedResponse($upload["message"]);
        }

        if (function_exists("curl_file_create")) {
            $file = curl_file_create($upload["path"], $upload["mime"], $upload["name"]);
        } else {
            $file = new CURLFile($upload["path"], $upload["mime"], $upload["name"]);
        }

        $postFields = [
            "sessionId" => $this->companyId,
            "to" => $to,
            "file" => $file
        ];
        if (trim((string) $this->msg) !== "") {
            $postFields["message"] = (string) $this->msg;
        }
        if ($this->templateId !== "") {
            $postFields["template_id"] = $this->templateId;
            $postFields["variables"] = json_encode($this->templateVariables);
        }
        $this->addScheduleFields($postFields);

        $result = $this->request($this->apiOrigin() . self::V3_SEND_MEDIA_PATH, "POST", $postFields, $this->authHeaders());
        if ($upload["temporary"] && is_file($upload["path"])) {
            @unlink($upload["path"]);
        }
        return $result;
    }

    private function addScheduleFields(&$payload) {
        if ($this->scheduledAt !== "") {
            $payload["scheduled_at"] = $this->scheduledAt;
        } else if ($this->scheduledLocal !== "") {
            $payload["scheduled_local"] = $this->scheduledLocal;
            if ($this->timezone !== "") {
                $payload["timezone"] = $this->timezone;
            }
        }
        if ($this->idempotencyKey !== "") {
            $payload["idempotency_key"] = $this->idempotencyKey;
        }
        if ($this->invoiceReference !== "") {
            $payload["invoice_reference"] = $this->invoiceReference;
        }
    }

    private function authHeaders() {
        $headers = [
            "X-API-Key: " . $this->apiKey,
            "Accept: application/json"
        ];
        if ($this->idempotencyKey !== "") {
            $headers[] = "Idempotency-Key: " . $this->idempotencyKey;
        }
        if ($this->notificationCategory !== "") {
            $headers[] = "X-Notification-Category: " . $this->notificationCategory;
        }
        return $headers;
    }

    private function hasGatewayConfig() {
        return $this->companyId !== "" && $this->apiKey !== "";
    }

    private function request($url, $method, $postFields, $headers) {
        $curl = curl_init($url);
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ];
        if ($postFields !== null) {
            $options[CURLOPT_POSTFIELDS] = $postFields;
        }
        curl_setopt_array($curl, $options);

        $response = curl_exec($curl);
        $curlError = curl_error($curl);
        $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($curlError !== "") {
            return [
                "ok" => false,
                "message" => $curlError,
                "http_status" => $httpStatus,
                "transport_error" => true
            ];
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            return $this->failedResponse("INVALID_OPENMARKETING_RESPONSE", $httpStatus);
        }
        $decoded["http_status"] = $httpStatus;
        if ($httpStatus < 200 || $httpStatus >= 300) {
            if (!isset($decoded["ok"])) {
                $decoded["ok"] = false;
            }
            if (!isset($decoded["status"])) {
                $decoded["status"] = "Failed";
            }
        }
        return $decoded;
    }

    private function responseMessage($response) {
        if (!is_array($response)) {
            return "OPENMARKETING_CONNECTION_FAILED";
        }
        if (isset($response["message"]) && is_scalar($response["message"])) {
            return trim((string) $response["message"]);
        }
        if (isset($response["error"]) && is_scalar($response["error"])) {
            return trim((string) $response["error"]);
        }
        return "OPENMARKETING_CONNECTION_FAILED";
    }

    private function resolveUploadFile($source) {
        $source = trim((string) $source);
        if ($source === "") {
            return ["ok" => false, "message" => "DOCUMENT_REQUIRED"];
        }
        if (is_file($source) && is_readable($source)) {
            return [
                "ok" => true,
                "path" => $source,
                "temporary" => false,
                "name" => basename($source),
                "mime" => $this->detectMimeType($source, "application/octet-stream")
            ];
        }
        if (!preg_match('/^https:\/\//i', $source)) {
            return ["ok" => false, "message" => "DOCUMENT_FILE_NOT_READABLE"];
        }

        $parts = parse_url($source);
        if (!is_array($parts) || empty($parts["host"])) {
            return ["ok" => false, "message" => "DOCUMENT_URL_INVALID"];
        }

        $tempPath = tempnam(sys_get_temp_dir(), "openmarketing_");
        if ($tempPath === false) {
            return ["ok" => false, "message" => "DOCUMENT_TEMP_FILE_FAILED"];
        }
        $handle = fopen($tempPath, "wb");
        if ($handle === false) {
            @unlink($tempPath);
            return ["ok" => false, "message" => "DOCUMENT_TEMP_FILE_FAILED"];
        }

        $curl = curl_init($source);
        curl_setopt_array($curl, [
            CURLOPT_FILE => $handle,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ]);
        curl_exec($curl);
        $curlError = curl_error($curl);
        $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $contentType = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
        curl_close($curl);
        fclose($handle);

        if ($curlError !== "" || $httpStatus < 200 || $httpStatus >= 300 || !is_readable($tempPath) || filesize($tempPath) < 1) {
            @unlink($tempPath);
            return ["ok" => false, "message" => $curlError !== "" ? $curlError : "DOCUMENT_DOWNLOAD_FAILED"];
        }

        $path = isset($parts["path"]) ? $parts["path"] : "";
        $name = basename($path);
        if ($name === "" || $name === "." || $name === "/") {
            $name = "document";
        }
        $mime = $this->detectMimeType($tempPath, $contentType);
        return [
            "ok" => true,
            "path" => $tempPath,
            "temporary" => true,
            "name" => $name,
            "mime" => $mime
        ];
    }

    private function detectMimeType($path, $fallback) {
        $fallback = trim((string) $fallback);
        if (strpos($fallback, ";") !== false) {
            $fallback = trim(substr($fallback, 0, strpos($fallback, ";")));
        }
        if (function_exists("finfo_open")) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $path);
                finfo_close($finfo);
                if (is_string($mime) && $mime !== "") {
                    return $mime;
                }
            }
        }
        return $fallback !== "" ? $fallback : "application/octet-stream";
    }

    private function formatPhone($phone) {
        $international = strpos(ltrim((string) $phone), '+') === 0;
        $phone = preg_replace('/\D+/', '', (string) $phone);
        $countryCode = preg_replace('/\D+/', '', (string) $this->countryCode);
        if ($phone === "") {
            return "";
        }
        if (!$international && $countryCode !== "" && strpos($phone, $countryCode) !== 0) {
            $phone = $countryCode . $phone;
        }
        return $phone;
    }

    private function apiOrigin() {
        $parts = parse_url($this->baseUrl);
        if (!is_array($parts) || empty($parts["scheme"]) || empty($parts["host"])) {
            return defined("OPENMARKETING_BASE_URL") ? OPENMARKETING_BASE_URL : self::DEFAULT_BASE_URL;
        }
        return $parts["scheme"] . "://" . $parts["host"] . (isset($parts["port"]) ? ":" . $parts["port"] : "");
    }

    private function failedResponse($message, $httpStatus = 0) {
        return [
            "status" => "Failed",
            "message" => $message,
            "http_status" => (int) $httpStatus
        ];
    }

    private function getEnvironmentValue($name) {
        if (isset($_SERVER[$name]) && $_SERVER[$name] !== "") {
            return trim((string) $_SERVER[$name]);
        }
        if (isset($_ENV[$name]) && $_ENV[$name] !== "") {
            return trim((string) $_ENV[$name]);
        }
        $value = getenv($name);
        return $value === false ? "" : trim((string) $value);
    }

}
