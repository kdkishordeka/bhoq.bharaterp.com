<?php

require_once __DIR__ . '/GstProfilePassword.php';

/**
 * MyGstCafe Managed E-Way Bill REST API Client (v1.03)
 * Enterprise Integration for National Informatics Centre (NIC) / GSTN E-Way Bill System
 * 
 * Supports all 24 Government E-Way Bill operations across 5 modules:
 * 1. Core E-Way Bill Lifecycle (Generate, Cancel, Reject, Part-B, Transporter, Validity)
 * 2. Multi-Vehicle Consignments (Initiate, Add, Change)
 * 3. Consolidated E-Way Bills & Trip Sheets (Generate, Get, Regenerate)
 * 4. Inquiries & Verification Feeds (By EWB, By Consignor Doc, By Transporter Date/GSTIN/State, Other Party, Rejected)
 * 5. Master Diagnostics & Verification (GSTIN, Transporter, HSN, Error Catalog)
 */
class MyGstCafeEwayClient {

    private $database;
    private $env;
    private $gstin;
    private $username;
    private $password;
    private $customerId;
    private $apiId;
    private $apiSecret;
    private $customerName;
    private $branch;
    private $baseUrl = "https://ewayapi.mygstcafe.com/managed/v1.03/";

    /**
     * Static schema readiness cache to eliminate redundant information_schema queries
     */
    private static $isSchemaChecked = false;

    // Sample GSTIN used when no company GSTIN is configured for the sandbox.
    const SANDBOX_GSTIN = "27AAFCP0535R012";

    public function __construct($database = null, $companyGstin = null) {
        $this->database = $database ?: (class_exists('Config') ? Config::getDatabase() : null);

        // Check E_INVOICE_CREDENTIALS table
        $dbCreds = null;
        if ($this->database && class_exists('DbCompanyLoader') && class_exists('tableName')) {
            try {
                $loader = new DbCompanyLoader($this->database);
                $dbCreds = $loader->select(["*"], tableName::E_INVOICE_CREDENTIALS)->where(["API_ID" => "EWAYBILL"])->fetchRow();
            } catch (Throwable $e) {
                $dbCreds = null;
            }
        }

        // Determine environment: Sandbox or Production
        $envSetting = class_exists('system_settings') ? system_settings::getSetting(system_settings::EWAY_ENVIRONMENT) : null;
        if ($dbCreds && isset($dbCreds['IS_LIVE_ENVIRONMENT'])) {
            $this->env = ($dbCreds['IS_LIVE_ENVIRONMENT'] == 1) ? 'Production' : 'Sandbox';
        } else {
            $this->env = (!empty($envSetting) && strtolower(trim($envSetting)) === 'production') ? 'Production' : 'Sandbox';
        }

        // Resolve credentials
        $rawCustId = ($dbCreds && !empty($dbCreds['CUSTOMER_ID'])) ? $dbCreds['CUSTOMER_ID'] : (class_exists('system_settings') ? system_settings::getSetting(system_settings::EWAY_CUSTOMER_ID) : '');
        $rawApiId = ($dbCreds && !empty($dbCreds['API_KEY'])) ? $dbCreds['API_KEY'] : (($dbCreds && !empty($dbCreds['API_ID']) && $dbCreds['API_ID'] !== 'EWAYBILL') ? $dbCreds['API_ID'] : (class_exists('system_settings') ? system_settings::getSetting(system_settings::EWAY_API_ID) : ''));
        $rawSecret = ($dbCreds && !empty($dbCreds['API_SECRET'])) ? $dbCreds['API_SECRET'] : (class_exists('system_settings') ? system_settings::getSetting(system_settings::EWAY_API_SECRET) : '');
        $rawUser = ($dbCreds && !empty($dbCreds['USERNAME'])) ? $dbCreds['USERNAME'] : (class_exists('system_settings') ? (system_settings::getSetting(system_settings::EWAY_NIC_USERNAME) ?: system_settings::getSetting(system_settings::E_WAY_USERNAME)) : '');
        $rawPass = ($dbCreds && !empty($dbCreds['PASSWORD'])) ? GstProfilePassword::read($dbCreds) : (class_exists('system_settings') ? (system_settings::getSetting(system_settings::EWAY_NIC_PASSWORD) ?: system_settings::getSetting(system_settings::E_WAY_PASSWORD)) : '');

        // Resolve GSTIN
        $com = class_exists('Session') ? Session::getArr(Session::COMPANY_DETAIL) : [];
        $sessionGstin = !empty($com['GSTN']) ? $com['GSTN'] : (!empty($com['GSTIN']) ? $com['GSTIN'] : '');
        $configuredGstin = $companyGstin ?: (($dbCreds && !empty($dbCreds['COMPANY_GSTIN'])) ? $dbCreds['COMPANY_GSTIN'] : (class_exists('system_settings') ? system_settings::getSetting(system_settings::E_WAY_GSTIN) : $sessionGstin));

        // Sandbox environment values apply only when company credentials are absent.
        if ($this->env === 'Sandbox') {
            $this->customerId = trim($rawCustId ?: (string) getenv('DULON_MYGSTCAFE_SANDBOX_CUSTOMER_ID'));
            $this->apiId = trim($rawApiId ?: (string) getenv('DULON_MYGSTCAFE_SANDBOX_API_ID'));
            $this->apiSecret = trim($rawSecret ?: (string) getenv('DULON_MYGSTCAFE_SANDBOX_API_SECRET'));
            $this->username = trim($rawUser ?: (string) getenv('DULON_MYGSTCAFE_SANDBOX_USERNAME'));
            $this->password = trim($rawPass ?: (string) getenv('DULON_MYGSTCAFE_SANDBOX_PASSWORD'));
            if (empty($configuredGstin) || strlen(trim($configuredGstin)) !== 15) {
                $this->gstin = self::SANDBOX_GSTIN;
            } else {
                $this->gstin = strtoupper(trim($configuredGstin));
            }
        } else {
            // Live Production
            $this->customerId = trim($rawCustId);
            $this->apiId = trim($rawApiId);
            $this->apiSecret = trim($rawSecret);
            $this->username = trim($rawUser);
            $this->password = trim($rawPass);
            $this->gstin = strtoupper(trim($configuredGstin));
        }

        // Sanitize CustomerName and Branch (strip any CRLF characters to prevent HTTP Header Injection)
        $rawCustName = !empty($com['COMPANY_NAME']) ? $com['COMPANY_NAME'] : (class_exists('Session') ? Session::getCompanyName() : "BharatERP Client");
        $this->customerName = $this->sanitizeHeaderValue($rawCustName ?: "BharatERP Client", 100);

        $rawBranch = !empty($com['BRANCH_NAME']) ? $com['BRANCH_NAME'] : "Main Branch";
        $this->branch = $this->sanitizeHeaderValue($rawBranch ?: "Main Branch", 50);

        // Ensure database schema is ready once per lifecycle
        $this->ensureSchemaReady();
    }

    /**
     * Sanitizes strings for HTTP header values (strips CR, LF, tabs, and trims)
     */
    private function sanitizeHeaderValue($str, $maxLength = 100) {
        $clean = preg_replace('/[\r\n\t]+/', ' ', strval($str));
        $clean = trim(preg_replace('/\s+/', ' ', $clean));
        return substr($clean, 0, $maxLength);
    }

    /**
     * Ensures all database tables and columns for E-Way Bill exist.
     * Guarded with a static flag to run at most once per PHP request.
     */
    public function ensureSchemaReady($force = false) {
        if ((self::$isSchemaChecked && !$force) || !$this->database || !class_exists('TableMigrator') || !class_exists('TableColumns') || !class_exists('tableName')) {
            return;
        }

        try {
            $migrator = new TableMigrator($this->database);

            $masterTable = defined('tableName::T_INV_VOUCHER_MASTER') ? tableName::T_INV_VOUCHER_MASTER : (defined('tableName::INV_VOUCHER_MASTER') ? tableName::INV_VOUCHER_MASTER : 'INV_VOUCHER_MASTER');
            if ($migrator->tableExists($masterTable)) {
                $migrator->syncColumns($masterTable, TableColumns::invVoucherMasterColumns);
            }

            $multiVehicleTable = defined('tableName::T_EWAY_MULTI_VEHICLE') ? tableName::T_EWAY_MULTI_VEHICLE : (defined('tableName::T_INV_EWAY_MULTI_VEHICLE') ? tableName::T_INV_EWAY_MULTI_VEHICLE : 'INV_EWAY_MULTI_VEHICLE');
            if (!$migrator->tableExists($multiVehicleTable)) {
                $migrator->createTable($multiVehicleTable, TableColumns::ewayMultiVehicleColumns, 'ID');
            } else {
                $migrator->syncColumns($multiVehicleTable, TableColumns::ewayMultiVehicleColumns);
            }

            $consolidatedTable = defined('tableName::T_EWAY_CONSOLIDATED') ? tableName::T_EWAY_CONSOLIDATED : (defined('tableName::T_INV_EWAY_CONSOLIDATED') ? tableName::T_INV_EWAY_CONSOLIDATED : 'INV_EWAY_CONSOLIDATED');
            if (!$migrator->tableExists($consolidatedTable)) {
                $migrator->createTable($consolidatedTable, TableColumns::ewayConsolidatedColumns, 'ID');
            } else {
                $migrator->syncColumns($consolidatedTable, TableColumns::ewayConsolidatedColumns);
            }

            $logsTable = defined('tableName::T_EWAY_LOGS') ? tableName::T_EWAY_LOGS : (defined('tableName::T_INV_EWAY_LOGS') ? tableName::T_INV_EWAY_LOGS : 'INV_EWAY_LOGS');
            if (!$migrator->tableExists($logsTable)) {
                $migrator->createTable($logsTable, TableColumns::ewayLogsColumns, 'ID');
            }

            self::$isSchemaChecked = true;
        } catch (Throwable $e) {
            // Silently caught to prevent disrupting API runtime
        }
    }

    /**
     * Pre-flight credential and configuration validation
     */
    public function validateConfig() {
        $errors = [];
        if (empty($this->gstin) || strlen($this->gstin) !== 15) {
            $errors[] = "Valid 15-character GSTIN is required.";
        }
        if (empty($this->username)) {
            $errors[] = "NIC E-Way Bill username is not configured.";
        }
        if (empty($this->password)) {
            $errors[] = "NIC E-Way Bill password is not configured.";
        }
        if (empty($this->customerId)) {
            $errors[] = "MyGSTCafe Customer/ASP ID is not configured.";
        }
        if (empty($this->apiId)) {
            $errors[] = "MyGSTCafe API Key (APIId) is not configured.";
        }
        if (empty($this->apiSecret)) {
            $errors[] = "MyGSTCafe API Secret is not configured.";
        }

        return [
            "VALID" => empty($errors),
            "ERRORS" => $errors,
            "ENVIRONMENT" => $this->env
        ];
    }

    /**
     * Builds the mandatory 10 HTTP headers required for all MyGSTCafe API calls
     */
    private function getHeaders() {
        return [
            "GSTIN: " . $this->gstin,
            "CustomerName: " . $this->customerName,
            "Branch: " . $this->branch,
            "Username: " . $this->username,
            "Password: " . $this->password,
            "CustomerId: " . $this->customerId,
            "APIId: " . $this->apiId,
            "APISecret: " . $this->apiSecret,
            "Source: API",
            "Environment-type: " . $this->env,
            "Content-Type: application/json",
            "Accept: application/json"
        ];
    }

    /**
     * Centralized cURL Execution Engine with Auditing and Hardened Security
     */
    public function request($method, $endpoint, $payload = null) {
        return $this->sendRequest($method, $endpoint, $payload);
    }

    public function generateSandboxDocument($type, array $payload) {
        if (!$this->isSandbox() || !in_array($type, ['invoice', 'ewaybill'], true)) {
            throw new InvalidArgumentException('Sandbox test generation is unavailable.');
        }
        return $this->sendRequest('POST', $type === 'invoice' ? 'Invoice' : 'GenerateEwayBill', $payload, true);
    }

    private function sendRequest($method, $endpoint, $payload, $sandboxTest = false) {
        $validation = $this->validateConfig();
        if (!$validation['VALID']) {
            $errMsg = $this->env . " E-Way Bill Configuration Error: " . implode(" ", $validation['ERRORS']);
            $this->logTransaction($endpoint, null, $payload, null, 400, 0, $errMsg, 0);
            return [
                "SUCCESS" => 0,
                "HTTP_STATUS" => 400,
                "STATUS_CODE" => 0,
                "DATA" => null,
                "ALERT" => null,
                "ERROR" => $errMsg,
                "RAW" => ["status_cd" => 0, "error" => $errMsg]
            ];
        }

        $url = $sandboxTest && $endpoint === 'Invoice'
            ? 'https://testapi.mygstcafe.com/eicore/v1.03/Invoice'
            : $this->baseUrl . ltrim($endpoint, '/');
        $startTime = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $this->getHeaders());
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
        curl_setopt($ch, CURLOPT_TIMEOUT, 45);
        curl_setopt($ch, CURLOPT_ENCODING, ""); // Handles gzip, deflate automatically
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);

        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($payload !== null) {
                // JSON_UNESCAPED_SLASHES prevents converting / into \/ in Indian addresses
                $jsonPayload = is_array($payload) ? json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : $payload;
                curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
            }
        }

        $rawResponse = curl_exec($ch);
        $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        curl_close($ch);

        $execTimeMs = round((microtime(true) - $startTime) * 1000);
        $json = json_decode($rawResponse, true);

        if ($sandboxTest) {
            return $this->parseSandboxResponse($endpoint, $json, $rawResponse, $curlError, $httpStatus);
        }

        // Determine Success
        $isSuccess = false;
        $responseData = null;
        $alertMsg = null;
        $statusCd = 0;

        if ($httpStatus == 200 && is_array($json)) {
            $hasSuccessCode = false;
            if (isset($json['status_cd']) && (intval($json['status_cd']) === 1 || strval($json['status_cd']) === "1")) {
                $hasSuccessCode = true;
            } elseif (isset($json['status']) && (intval($json['status']) === 1 || strval($json['status']) === "1" || strtolower(strval($json['status'])) === "success")) {
                $hasSuccessCode = true;
            } elseif (isset($json['results']['status']) && strtolower(strval($json['results']['status'])) === "success") {
                $hasSuccessCode = true;
            } elseif (isset($json[0]) && is_array($json[0])) {
                $hasSuccessCode = true;
            }

            if ($hasSuccessCode) {
                $isSuccess = true;
                $statusCd = 1;
                $responseData = isset($json['response_data']) ? $json['response_data'] : (isset($json['data']) ? $json['data'] : (isset($json['results']['message']) ? $json['results']['message'] : $json));
                if (isset($json['response_data']['alert'])) {
                    $alertMsg = $json['response_data']['alert'];
                } elseif (isset($json['alert'])) {
                    $alertMsg = $json['alert'];
                }
            }
        }

        $parsedError = $isSuccess ? null : $this->parseErrors($json, $rawResponse, $curlError, $httpStatus);

        // Extract EWB No for logging index if available
        $ewbNo = null;
        if (is_array($payload) && isset($payload['ewbNo'])) {
            $ewbNo = strval($payload['ewbNo']);
        } elseif (is_array($responseData) && isset($responseData['ewayBillNo'])) {
            $ewbNo = strval($responseData['ewayBillNo']);
        }

        $this->logTransaction($endpoint, $ewbNo, $payload, $rawResponse, $httpStatus, $statusCd, $parsedError, $execTimeMs);

        return [
            "SUCCESS" => $isSuccess ? 1 : 0,
            "HTTP_STATUS" => $httpStatus,
            "STATUS_CODE" => $statusCd,
            "DATA" => $responseData,
            "ALERT" => $alertMsg,
            "ERROR" => $isSuccess ? null : $parsedError,
            "RAW" => $json ?: $rawResponse
        ];
    }

    /**
     * Enhanced error parsing capturing error codes and descriptors
     */
    private function parseSandboxResponse($endpoint, $json, $raw, $curlError, $httpStatus) {
        if (is_string($json)) {
            $raw = $json;
            $json = json_decode($json, true);
        }
        $record = is_array($json) ? array_change_key_case($json, CASE_LOWER) : [];
        $errors = [];
        $data = [];
        foreach ([$record, isset($record['results']) ? $record['results'] : []] as $layer) {
            if (!is_array($layer)) {
                continue;
            }
            $layer = array_change_key_case($layer, CASE_LOWER);
            $data += $layer;
            foreach (['response_data', 'data', 'message'] as $field) {
                if (!isset($layer[$field])) {
                    continue;
                }
                $nested = is_string($layer[$field]) ? json_decode($layer[$field], true) : $layer[$field];
                if (is_array($nested)) {
                    $data += array_change_key_case($nested, CASE_LOWER);
                }
            }
            foreach (['errordetails', 'error_details', 'errors', 'error', 'errormessage', 'error_message', 'error_description', 'status_desc', 'message'] as $field) {
                if (isset($layer[$field])) {
                    $this->collectSandboxErrors($layer[$field], $errors);
                }
            }
        }
        $keys = $endpoint === 'Invoice'
            ? ['irn' => 'Irn', 'ackno' => 'AckNo', 'ackdt' => 'AckDt']
            : ['ewbno' => 'EwbNo', 'ewaybillno' => 'EwbNo', 'ewbdt' => 'EwbDt', 'ewaybilldate' => 'EwbDt',
                'ewbvalidtill' => 'EwbValidTill', 'validupto' => 'EwbValidTill'];
        $details = [];
        foreach ($keys as $key => $label) {
            if (isset($data[$key]) && is_scalar($data[$key])) {
                $details[$label] = (string) $data[$key];
            }
        }
        $identifier = $endpoint === 'Invoice' ? 'Irn' : 'EwbNo';
        $status = isset($data['status_cd']) ? $data['status_cd'] : (isset($data['status']) ? $data['status'] : null);
        $rejected = $status !== null && in_array(strtolower((string) $status), ['0', 'false', 'failed', 'failure', 'error', 'rejected'], true);
        $success = $httpStatus >= 200 && $httpStatus < 300 && !$rejected && !empty($details[$identifier]);
        if ($curlError) {
            $message = 'Gateway connection failed: ' . $curlError;
        } elseif ($errors) {
            $message = implode(' | ', array_unique($errors));
        } elseif (!$record) {
            $message = trim((string) $raw) === '' ? 'Gateway returned an empty response.'
                : (stripos(ltrim((string) $raw), '<') === 0 ? 'Gateway returned HTML instead of JSON.' : (string) $raw);
        } else {
            $message = 'Gateway response did not confirm generation. Response fields: ' . implode(', ', array_keys($record));
        }
        foreach ([$this->password, $this->apiSecret, $this->apiId, $this->username, $this->customerId] as $secret) {
            if (is_string($secret) && $secret !== '') {
                $message = str_replace($secret, '[redacted]', $message);
            }
        }
        return ['SUCCESS' => $success ? 1 : 0, 'HTTP_STATUS' => $httpStatus, 'DATA' => $success ? $details : [],
            'ERROR' => $success ? null : substr($message, 0, 800)];
    }

    private function collectSandboxErrors($value, array &$errors) {
        if (is_string($value) && trim($value) !== '') {
            $errors[] = trim($value);
        } elseif (is_array($value)) {
            $entry = array_change_key_case($value, CASE_LOWER);
            foreach (['errormessage', 'error_message', 'errordesc', 'error_desc', 'message'] as $field) {
                if (isset($entry[$field]) && is_string($entry[$field])) {
                    $code = isset($entry['errorcode']) ? $entry['errorcode'] : (isset($entry['error_code']) ? $entry['error_code'] : '');
                    $errors[] = ($code === '' ? '' : '[' . $code . '] ') . $entry[$field];
                    return;
                }
            }
            foreach ($value as $key => $child) {
                if (is_int($key) || in_array(strtolower($key), ['error', 'errors', 'errordetails'], true)) {
                    $this->collectSandboxErrors($child, $errors);
                }
            }
        }
    }

    private function parseErrors($json, $raw, $curlErr, $httpCode) {
        if (!empty($curlErr)) {
            return "cURL Network Error: " . $curlErr;
        }

        if (is_array($json)) {
            // Case 1: "error" array of objects or strings
            if (isset($json['error'])) {
                if (is_array($json['error'])) {
                    $errs = [];
                    foreach ($json['error'] as $e) {
                        if (is_array($e)) {
                            $code = isset($e['errorCode']) ? "[" . $e['errorCode'] . "] " : (isset($e['error_code']) ? "[" . $e['error_code'] . "] " : "");
                            $desc = isset($e['errorMessage']) ? $e['errorMessage'] : (isset($e['errorDesc']) ? $e['errorDesc'] : (isset($e['error_desc']) ? $e['error_desc'] : json_encode($e)));
                            $errs[] = $code . $desc;
                        } elseif (is_string($e)) {
                            $errs[] = $e;
                        }
                    }
                    if (!empty($errs)) {
                        return implode("; ", $errs);
                    }
                } elseif (is_string($json['error'])) {
                    return $json['error'];
                }
            }

            // Case 2: "errors" plural array
            if (isset($json['errors']) && is_array($json['errors'])) {
                $errs = [];
                foreach ($json['errors'] as $e) {
                    $errs[] = is_array($e) ? (isset($e['message']) ? $e['message'] : json_encode($e)) : strval($e);
                }
                if (!empty($errs))
                    return implode("; ", $errs);
            }

            // Case 3: Standard error fields
            if (isset($json['error_description']))
                return $json['error_description'];
            if (isset($json['status_desc']))
                return $json['status_desc'];
            if (isset($json['message']))
                return is_array($json['message']) ? json_encode($json['message']) : $json['message'];
            if (isset($json['results']['message']))
                return is_array($json['results']['message']) ? json_encode($json['results']['message']) : $json['results']['message'];
        }

        if ($httpCode !== 200 && $httpCode > 0) {
            return "Government Server returned HTTP status " . $httpCode . (!empty($raw) ? ": " . substr(strip_tags($raw), 0, 150) : "");
        }

        return "Unknown or invalid response from E-Way portal";
    }

    /**
     * Audit logger for all outbound government transactions
     */
    private function logTransaction($action, $ewbNo, $req, $resp, $httpCode, $statusCd, $errorMsg, $duration) {
        if (!$this->database || !class_exists('DbCompanySave') || !class_exists('tableName')) {
            return;
        }

        try {
            $logsTable = defined('tableName::T_EWAY_LOGS') ? tableName::T_EWAY_LOGS : (defined('tableName::T_INV_EWAY_LOGS') ? tableName::T_INV_EWAY_LOGS : 'INV_EWAY_LOGS');

            $userId = 1;
            if (class_exists('Session') && method_exists('Session', 'getAppUserId')) {
                $userId = Session::getAppUserId() ?: 1;
            }

            $reqStr = is_array($req) ? json_encode($req, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : strval($req);
            $respStr = is_array($resp) ? json_encode($resp, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : strval($resp);

            $db = new DbCompanySave($this->database);
            $db->set_table($logsTable)->set_columns([
                "ACTION" => substr($action, 0, 50),
                "EWB_NO" => $ewbNo ? substr($ewbNo, 0, 20) : null,
                "HTTP_STATUS" => intval($httpCode),
                "STATUS_CODE" => intval($statusCd),
                "REQUEST_PAYLOAD" => substr($reqStr, 0, 50000),
                "RESPONSE_PAYLOAD" => substr($respStr, 0, 50000),
                "ERROR_MESSAGE" => $errorMsg ? substr($errorMsg, 0, 500) : null,
                "EXEC_TIME_MS" => intval($duration),
                "CREATE_ON" => time(),
                "CREATE_BY" => $userId
            ])->insert();
        } catch (Throwable $e) {
            // Non-blocking logging failure
        }
    }

    /**
     * Normalizes an E-Way Bill number to clean digits (prevents float precision errors)
     */
    public function normalizeEwbNo($ewbNo) {
        $clean = preg_replace('/[^0-9]/', '', strval($ewbNo));
        if (PHP_INT_SIZE >= 8 && is_numeric($clean)) {
            return (int) $clean;
        }
        return $clean;
    }

    /**
     * Normalizes dates to Government mandated dd/mm/yyyy format
     */
    public function normalizeDate($date) {
        if (empty($date)) {
            return date('d/m/Y');
        }
        $dateStr = trim(strval($date));
        // Check if YYYY-MM-DD
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $dateStr, $m)) {
            return $m[3] . '/' . $m[2] . '/' . $m[1];
        }
        // Check if timestamp
        if (is_numeric($dateStr) && strlen($dateStr) >= 9) {
            return date('d/m/Y', intval($dateStr));
        }
        return $dateStr;
    }

    /**
     * Normalizes 2-digit state code (e.g. 9 -> "09")
     */
    public function normalizeStateCode($stateCode) {
        $clean = intval(preg_replace('/[^0-9]/', '', strval($stateCode)));
        return str_pad(strval($clean), 2, '0', STR_PAD_LEFT);
    }

    // =========================================================================
    // Module 1: Core E-Way Bill Lifecycle APIs
    // =========================================================================

    /**
     * 1. Generate E-Way Bill (POST /GenerateEwayBill)
     */
    public function generateEwayBill(array $payload) {
        return $this->request('POST', 'GenerateEwayBill', $payload);
    }

    /**
     * 2. Cancel E-Way Bill (POST /CancelEwayBill)
     * Reasons: 1=Duplicate, 2=Order Cancelled, 3=Data Entry Mistake, 4=Others
     */
    public function cancelEwayBill($ewbNo, $reasonCode = 2, $remarks = "Order Cancelled") {
        $cleanEwb = $this->normalizeEwbNo($ewbNo);
        $payload = [
            "ewbNo" => $cleanEwb,
            "cancelRsnCode" => intval($reasonCode),
            "cancelRmrk" => substr(trim($remarks), 0, 50)
        ];
        return $this->request('POST', 'CancelEwayBill', $payload);
    }

    /**
     * 3. Reject E-Way Bill (POST /RejectEwayBill)
     */
    public function rejectEwayBill($ewbNo) {
        $cleanEwb = $this->normalizeEwbNo($ewbNo);
        $payload = [
            "ewbNo" => $cleanEwb
        ];
        return $this->request('POST', 'RejectEwayBill', $payload);
    }

    /**
     * 4. Update Part B (Vehicle / TransDoc Details) (POST /UpdatePartB)
     */
    public function updatePartB(array $payload) {
        if (isset($payload['ewbNo'])) {
            $payload['ewbNo'] = $this->normalizeEwbNo($payload['ewbNo']);
        }
        return $this->request('POST', 'UpdatePartB', $payload);
    }

    /**
     * 5. Update Transporter (POST /UpdateTransporter)
     */
    public function updateTransporter($ewbNo, $transporterId) {
        $cleanEwb = preg_replace('/[^0-9]/', '', strval($ewbNo));
        $payload = [
            "action" => "UPDATETRANSPORTER",
            "ewbNo" => strval($cleanEwb),
            "transporterId" => strtoupper(trim($transporterId))
        ];
        return $this->request('POST', 'UpdateTransporter', $payload);
    }

    /**
     * Compatibility alias for controller: updateTransporterId
     */
    public function updateTransporterId($ewbNo, $transporterId, $transporterName = '') {
        return $this->updateTransporter($ewbNo, $transporterId);
    }

    /**
     * 6. Extend Validity (POST /ExtendValidity)
     */
    public function extendValidity(array $payload) {
        if (!isset($payload['action'])) {
            $payload['action'] = "EXTENDVALIDITY";
        }
        if (isset($payload['ewbNo'])) {
            $payload['ewbNo'] = $this->normalizeEwbNo($payload['ewbNo']);
        }
        return $this->request('POST', 'ExtendValidity', $payload);
    }

    // =========================================================================
    // Module 2: Multi-Vehicle Consignment Movement
    // =========================================================================

    /**
     * 7. Initiate Multi Vehicle (POST /InitiateMultiVehicle)
     */
    public function initiateMultiVehicle(array $payload) {
        if (!isset($payload['action'])) {
            $payload['action'] = "REGENTRIPSHEET";
        }
        if (isset($payload['ewbNo'])) {
            $payload['ewbNo'] = $this->normalizeEwbNo($payload['ewbNo']);
        }
        return $this->request('POST', 'InitiateMultiVehicle', $payload);
    }

    /**
     * Compatibility alias for controller: initiateMultiVehicleMovement
     */
    public function initiateMultiVehicleMovement(array $payload) {
        return $this->initiateMultiVehicle($payload);
    }

    /**
     * 8. Add Multi Vehicle (POST /AddMultivehicle)
     */
    public function addMultiVehicle(array $payload) {
        if (!isset($payload['action'])) {
            $payload['action'] = "REGENTRIPSHEET";
        }
        if (isset($payload['ewbNo'])) {
            $payload['ewbNo'] = $this->normalizeEwbNo($payload['ewbNo']);
        }
        return $this->request('POST', 'AddMultivehicle', $payload);
    }

    /**
     * Compatibility alias for controller: addMultiVehicleDetails
     */
    public function addMultiVehicleDetails(array $payload) {
        return $this->addMultiVehicle($payload);
    }

    /**
     * 9. Change Multi Vehicle (POST /ChangeMultiVehicle)
     */
    public function changeMultiVehicle(array $payload) {
        if (!isset($payload['action'])) {
            $payload['action'] = "REGENTRIPSHEET";
        }
        if (isset($payload['ewbNo'])) {
            $payload['ewbNo'] = $this->normalizeEwbNo($payload['ewbNo']);
        }
        return $this->request('POST', 'ChangeMultiVehicle', $payload);
    }

    /**
     * Compatibility aliases for controller
     */
    public function changeMultiVehicleDetails(array $payload) {
        return $this->changeMultiVehicle($payload);
    }

    public function changeMultiVehicleMovement(array $payload) {
        return $this->changeMultiVehicle($payload);
    }

    // =========================================================================
    // Module 3: Consolidated E-Way Bill / Trip Sheet
    // =========================================================================

    /**
     * 10. Generate Consolidated E-Way Bill (POST /GenerateConsolidatedEway)
     */
    public function generateConsolidatedEway(array $payload) {
        return $this->request('POST', 'GenerateConsolidatedEway', $payload);
    }

    /**
     * Compatibility alias for controller: generateConsolidatedEwayBill
     */
    public function generateConsolidatedEwayBill(array $payload) {
        return $this->generateConsolidatedEway($payload);
    }

    /**
     * 11. Get Consolidated E-Way Bill (Trip Sheet) (GET /GetTripSheet?tripSheetNo={no})
     */
    public function getTripSheet($tripSheetNo) {
        $cleanTrip = preg_replace('/[^0-9]/', '', strval($tripSheetNo));
        return $this->request('GET', 'GetTripSheet?tripSheetNo=' . urlencode($cleanTrip));
    }

    /**
     * Compatibility alias for getTripSheet
     */
    public function getConsolidatedEwayBill($tripSheetNo) {
        return $this->getTripSheet($tripSheetNo);
    }

    /**
     * 12. Regenerate Consolidated E-Way Bill (POST /RegenerateConsolidatedEwayBill)
     */
    public function regenerateConsolidatedEway(array $payload) {
        if (!isset($payload['action'])) {
            $payload['action'] = "REGENTRIPSHEET";
        }
        return $this->request('POST', 'RegenerateConsolidatedEwayBill', $payload);
    }

    /**
     * Compatibility alias for controller: regenerateConsolidatedEwayBill
     */
    public function regenerateConsolidatedEwayBill(array $payload) {
        return $this->regenerateConsolidatedEway($payload);
    }

    // =========================================================================
    // Module 4: Inquiries & Verification Feeds
    // =========================================================================

    /**
     * 13. Get E-Way Bill Details (GET /GetEwayBill?ewbNo={no})
     */
    public function getEwayBill($ewbNo) {
        $cleanEwb = preg_replace('/[^0-9]/', '', strval($ewbNo));
        return $this->request('GET', 'GetEwayBill?ewbNo=' . urlencode($cleanEwb));
    }

    /**
     * Compatibility alias for controller: getEwayBillByNumber
     */
    public function getEwayBillByNumber($ewbNo) {
        return $this->getEwayBill($ewbNo);
    }

    /**
     * 14. Get EWB Generated by Consigner (GET /GetEwayBillGeneratedByConsigner?docNo={no}&docType={type})
     */
    public function getEwayBillGeneratedByConsigner($docNo, $docType = "INV") {
        $cleanDoc = trim(strval($docNo));
        $cleanType = strtoupper(trim(strval($docType))) ?: "INV";
        return $this->request('GET', 'GetEwayBillGeneratedByConsigner?docNo=' . urlencode($cleanDoc) . '&docType=' . urlencode($cleanType));
    }

    /**
     * 15. Get E-Way Bills for Transporter by Date (GET /GetEwayBillsForTransporter?date={dd/mm/yyyy})
     */
    public function getEwayBillsForTransporter($date) {
        $formattedDate = $this->normalizeDate($date);
        return $this->request('GET', 'GetEwayBillsForTransporter?date=' . urlencode($formattedDate));
    }

    /**
     * 16. Get E-Way Bills for Transporter by GSTIN and Date (GET /GetEwayBillsForTransporterByGstin)
     */
    public function getEwayBillsForTransporterByGstin($date, $genGstin) {
        $formattedDate = $this->normalizeDate($date);
        $cleanGstin = strtoupper(trim(strval($genGstin)));
        return $this->request('GET', 'GetEwayBillsForTransporterByGstin?date=' . urlencode($formattedDate) . '&Gen_gstin=' . urlencode($cleanGstin));
    }

    /**
     * 17. Get E-Way Bills for Transporter by State Code (GET /GetEwayBillsForTransporterByState)
     */
    public function getEwayBillsForTransporterByState($date, $stateCode) {
        $formattedDate = $this->normalizeDate($date);
        $cleanState = $this->normalizeStateCode($stateCode);
        return $this->request('GET', 'GetEwayBillsForTransporterByState?date=' . urlencode($formattedDate) . '&stateCode=' . urlencode($cleanState));
    }

    /**
     * 18. Get E-Way Bills of Other Party (Inward Consignments) (GET /GetEwayBillsofOtherParty?date={date})
     */
    public function getEwayBillsOfOtherParty($date) {
        $formattedDate = $this->normalizeDate($date);
        return $this->request('GET', 'GetEwayBillsofOtherParty?date=' . urlencode($formattedDate));
    }

    /**
     * 19. Get E-Way Bills Rejected by Others (GET /GetEwayBillsRejectedByOthers?date={date})
     */
    public function getEwayBillsRejectedByOthers($date) {
        $formattedDate = $this->normalizeDate($date);
        return $this->request('GET', 'GetEwayBillsRejectedByOthers?date=' . urlencode($formattedDate));
    }

    // =========================================================================
    // Module 5: Master Data, Verification & Error Codes
    // =========================================================================

    /**
     * 20. Get GSTIN Details & Blocked Status (GET /Master/GetGSTINDetails?gstin={gstin})
     */
    public function getGstinDetails($gstin) {
        $cleanGstin = strtoupper(trim(strval($gstin)));
        return $this->request('GET', 'Master/GetGSTINDetails?gstin=' . urlencode($cleanGstin));
    }

    /**
     * 21. Get Transporter Details (GET /Master/GetTransporterDetails?gstin={gstin})
     */
    public function getTransporterDetails($gstin) {
        $cleanGstin = strtoupper(trim(strval($gstin)));
        return $this->request('GET', 'Master/GetTransporterDetails?gstin=' . urlencode($cleanGstin));
    }

    /**
     * 22. Get HSN Details and Rates (GET /Master/GetHsnDetailsByHsnCode?hsncode={hsn})
     */
    public function getHsnDetails($hsnCode) {
        $cleanHsn = preg_replace('/[^0-9]/', '', strval($hsnCode));
        return $this->request('GET', 'Master/GetHsnDetailsByHsnCode?hsncode=' . urlencode($cleanHsn));
    }

    /**
     * 23. Get Master Error List (GET /Master/GetErrorList)
     */
    public function getErrorList() {
        return $this->request('GET', 'Master/GetErrorList');
    }

    // =========================================================================
    // Getters, Setters & Security Masking
    // =========================================================================

    public function getEnvironment() {
        return $this->env;
    }

    public function isProduction() {
        return strtolower($this->env) === 'production';
    }

    public function isSandbox() {
        return strtolower($this->env) === 'sandbox';
    }

    public function setEnvironment($env) {
        $cleanEnv = ucfirst(strtolower(trim($env)));
        if (in_array($cleanEnv, ['Sandbox', 'Production'])) {
            $this->env = $cleanEnv;
        }
        return $this;
    }

    public function getGstin() {
        return $this->gstin;
    }

    public function setGstin($gstin) {
        $this->gstin = strtoupper(trim($gstin));
        return $this;
    }

    public function getUsername() {
        return $this->username;
    }

    public function getCustomerId() {
        return $this->customerId;
    }

    public function getApiId() {
        return $this->apiId;
    }

    public function getBaseUrl() {
        return $this->baseUrl;
    }

    /**
     * Security: Mask sensitive credentials when dumping or logging client instance
     */
    public function __debugInfo() {
        return [
            'env' => $this->env,
            'gstin' => $this->gstin,
            'username' => $this->username,
            'customerId' => $this->customerId,
            'apiId' => substr($this->apiId, 0, 6) . '...',
            'password' => '********',
            'apiSecret' => '********',
            'customerName' => $this->customerName,
            'branch' => $this->branch,
            'baseUrl' => $this->baseUrl
        ];
    }

}
