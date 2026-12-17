<?php

require_once __DIR__ . '/MyGstCafeEwayClient.php';
require_once __DIR__ . '/GstProfilePassword.php';

class mygstcafe {

    const SANDBOX_ENVIRONMENT = 'Sandbox';
    const PRODUCTION_ENVIRONMENT = 'Production';
    const SOURCE = 'API';
    const SANDBOX_HOST = 'testapi.mygstcafe.com';
    const PRODUCTION_HOST = 'api.mygstcafe.com';
    const MANAGED_EWB_HOST = 'ewayapi.mygstcafe.com';

    private $host;
    private $environment;
    private $credentials;
    private $apiHeaders = [];
    private $payload = [];
    private $url = '';

    /** Accepts a company credential row and an optional ASP profile for the same environment. */
    public function __construct($credentials = null, $aspCredentials = null) {
        if ($credentials === null) {
            $credentials = [];
        }
        if (!is_array($credentials) || ($aspCredentials !== null && !is_array($aspCredentials))) {
            throw new InvalidArgumentException('MyGSTCafe company and ASP credentials must be arrays.');
        }
        $credentials['PASSWORD'] = GstProfilePassword::read($credentials);
        $live = isset($credentials['IS_LIVE_ENVIRONMENT']) && in_array($credentials['IS_LIVE_ENVIRONMENT'], [1, '1', true], true);
        $this->environment = $live ? self::PRODUCTION_ENVIRONMENT : self::SANDBOX_ENVIRONMENT;
        $this->host = $live ? self::PRODUCTION_HOST : self::SANDBOX_HOST;

        if ($aspCredentials === null) {
            $configured = self::serverAspCredentials($this->environment);
            // Preserve explicit combined production profiles when no server profile is configured.
            $aspCredentials = implode('', $configured) !== '' ? $configured : $credentials;
        }
        $apiId = $this->credential($aspCredentials, ['API_KEY', 'API_ID']);
        $this->credentials = [
            'GSTIN' => strtoupper($this->credential($credentials, ['COMPANY_GSTIN', 'GSTIN'])),
            'Username' => $this->credential($credentials, ['USERNAME']),
            'Password' => $this->credential($credentials, ['PASSWORD']),
            'CustomerId' => $this->credential($aspCredentials, ['CUSTOMER_ID']),
            'APIId' => in_array(strtoupper($apiId), ['EINVOICE', 'EWAYBILL'], true) ? '' : $apiId,
            'APISecret' => $this->credential($aspCredentials, ['API_SECRET']),
            'CustomerName' => $this->credential($credentials, ['CUSTOMER_NAME']),
            'Branch' => $this->credential($credentials, ['BRANCH']),
        ];
    }

    public function __debugInfo() {
        return ['environment' => $this->environment];
    }

    /** Loads the taxpayer profile for the signed-in company's service, environment and optional GSTIN. */
    public static function forCurrentCompany($service = 'EINVOICE', $environment = self::SANDBOX_ENVIRONMENT, $gstin = null, $branch = null) {
        if (!in_array($service, ['EINVOICE', 'EWAYBILL'], true) || !in_array($environment, [self::SANDBOX_ENVIRONMENT, self::PRODUCTION_ENVIRONMENT], true)) {
            throw new InvalidArgumentException('Select the MyGSTCafe service and environment.');
        }
        if (!Session::is_login() || ($companyId = (int) Session::getCompanyId()) <= 0) {
            throw new RuntimeException('Sign in to a company to load its MyGSTCafe credentials.');
        }

        $filters = ['COMPANY_ID' => $companyId, 'API_ID' => $service, 'IS_LIVE_ENVIRONMENT' => $environment === self::PRODUCTION_ENVIRONMENT ? 1 : 0];
        if ($gstin !== null) {
            if (!is_string($gstin) || !self::isGstin(strtoupper(trim($gstin)))) {
                throw new InvalidArgumentException('Enter a valid 15-character GSTIN for the company profile.');
            }
            $filters['COMPANY_GSTIN'] = strtoupper(trim($gstin));
        }
        $db = new DbCompanyLoader(Config::getDatabase());
        $profiles = $db->select(['COMPANY_ID', 'API_ID', 'COMPANY_GSTIN', 'USERNAME', 'PASSWORD', 'IS_LIVE_ENVIRONMENT'], tableName::E_INVOICE_CREDENTIALS)
            ->where($filters)->limit(2)->fetchAll();
        if (!$profiles) {
            throw new RuntimeException('Save a MyGSTCafe taxpayer profile for this company, service and environment.');
        }
        if (count($profiles) > 1) {
            $message = $gstin === null ? 'Select the GSTIN for the MyGSTCafe taxpayer profile.' : 'More than one MyGSTCafe profile exists for this GSTIN, service and environment.';
            throw new RuntimeException($message);
        }

        $profile = $profiles[0];
        $company = Session::getArr(Session::COMPANY_DETAIL);
        $profile['CUSTOMER_NAME'] = Session::getCompanyName();
        $profile['BRANCH'] = $branch !== null ? $branch : (!empty($company['BRANCH_NAME']) ? $company['BRANCH_NAME'] : 'Main Branch');
        return new static($profile, self::serverAspCredentials($environment));
    }

    public function setHeaders() {
        $this->apiHeaders = ['Content-Type: application/json', 'Accept: application/json', 'Source: ' . self::SOURCE];
        foreach (['GSTIN', 'Username', 'Password', 'CustomerId', 'APIId', 'APISecret'] as $header) {
            $this->apiHeaders[] = $header . ': ' . $this->credentials[$header];
        }
        return $this;
    }

    public function setPayload($payload) {
        $this->payload = $payload;
        return $this;
    }

    public function setUrl($url) {
        $this->url = $url;
        return $this;
    }

    public function callPostApi() {
        $response = $this->sendRequest('POST', $this->url, $this->payload);
        return $response['body'];
    }

    public function callGetApi() {
        $response = $this->sendRequest('GET', $this->url);
        return $response['body'];
    }

    public function generateIrn(array $payload) {
        return $this->request('POST', '/eicore/v1.03/Invoice', $payload);
    }

    public function cancelIrn($irn, $reason, $remarks) {
        return $this->request('POST', '/eicore/v1.03/cancel', [
                    'Irn' => $this->irn($irn),
                    'CnlRsn' => $this->cancelReason($reason),
                    'CnlRem' => $remarks,
        ]);
    }

    public function generateEwayBillByIrn(array $payload) {
        $payload['Irn'] = $this->irn(isset($payload['Irn']) ? $payload['Irn'] : null);
        return $this->request('POST', '/eicore/v1.03/einvewb/ewaybill', $payload);
    }

    public function cancelEwayBill($number, $reason, $remarks) {
        if ((!is_string($number) && !is_int($number)) || !preg_match('/^[1-9][0-9]{11}(?:[0-9]{2})?$/D', (string) $number)) {
            throw new InvalidArgumentException('Enter a valid 12- or 14-digit E-Way Bill number.');
        }
        return $this->request('POST', '/eicore/v1.03/ewayapi', [
                    'ewbNo' => $number + 0,
                    'cancelRsnCode' => (int) $this->cancelReason($reason),
                    'cancelRmrk' => $remarks,
        ]);
    }

    public function getIrnDetails($irn) {
        return $this->request('GET', '/eicore/v1.03/Invoice/IRN/' . $this->irn($irn));
    }

    public function getEwayBillByIrn($irn) {
        return $this->request('GET', '/eiewb/v1.03/ewaybill/' . $this->irn($irn));
    }

    public function getIrnByDocument($type, $number, $date) {
        $parsedDate = false;
        if (is_string($date) && preg_match('~^[0-9]{2}/[0-9]{2}/[0-9]{4}$~D', $date)) {
            $parsedDate = DateTimeImmutable::createFromFormat('!d/m/Y', $date, new DateTimeZone('Asia/Kolkata'));
        }
        if (!in_array($type, ['INV', 'CRN', 'DBN'], true) || !is_string($number) || !preg_match('~^[A-Za-z0-9/-]{1,16}$~D', $number) || !$parsedDate || $parsedDate->format('d/m/Y') !== $date) {
            throw new InvalidArgumentException('Enter a valid document type, number and DD/MM/YYYY date.');
        }
        $query = http_build_query(['docType' => $type, 'docNumber' => $number, 'docDate' => $date], '', '&', PHP_QUERY_RFC3986);
        return $this->request('GET', '/eicore/v1.03/invoice/irnbydocdetails?' . $query);
    }

    public function getGstinDetails($gstin, $managedEwayBill = false) {
        $gstin = is_string($gstin) ? strtoupper(trim($gstin)) : '';
        if (!self::isGstin($gstin)) {
            throw new InvalidArgumentException('Enter a valid 15-character GSTIN.');
        }
        if ($managedEwayBill) {
            return $this->request('GET', 'https://' . self::MANAGED_EWB_HOST . '/managed/v1.03/Master/GetGSTINDetails?gstin=' . $gstin);
        }
        return $this->request('GET', '/eivital/v1.03/Master/gstin/' . $gstin);
    }

    public function generateEwayBill(array $payload) {
        return $this->request('POST', 'https://' . self::MANAGED_EWB_HOST . '/managed/v1.03/GenerateEwayBill', $payload);
    }

    public function getManagedEwayBill($number) {
        return $this->request('GET', 'https://' . self::MANAGED_EWB_HOST . '/managed/v1.03/GetEwayBill?ewbNo=' . rawurlencode($number));
    }

    public function getManagedEwayBillByDocument($number, $type) {
        $query = 'docNo=' . rawurlencode($number) . '&docType=' . rawurlencode($type);
        return $this->request('GET', 'https://' . self::MANAGED_EWB_HOST . '/managed/v1.03/GetEwayBillGeneratedByConsigner?' . $query);
    }

    public function cancelManagedEwayBill(array $payload) {
        return $this->request('POST', 'https://' . self::MANAGED_EWB_HOST . '/managed/v1.03/CancelEwayBill', $payload);
    }

    public function updateManagedEwayBillPartB(array $payload) {
        return $this->request('POST', 'https://' . self::MANAGED_EWB_HOST . '/managed/v1.03/UpdatePartB', $payload);
    }

    public function updateManagedEwayBillTransporter(array $payload) {
        return $this->request('POST', 'https://' . self::MANAGED_EWB_HOST . '/managed/v1.03/UpdateTransporter', ['action' => 'UPDATETRANSPORTER'] + $payload);
    }

    public function extendManagedEwayBillValidity(array $payload) {
        return $this->request('POST', 'https://' . self::MANAGED_EWB_HOST . '/managed/v1.03/ExtendValidity', ['action' => 'EXTENDVALIDITY'] + $payload);
    }

    protected function transport($method, $url, array $headers, $body) {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Enable PHP cURL to use the MyGSTCafe API.');
        }
        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('The MyGSTCafe connection could not be initialized.');
        }
        try {
            curl_setopt_array($curl, [
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            if ($method === 'POST') {
                curl_setopt($curl, CURLOPT_POST, true);
                curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
            }
            $responseBody = curl_exec($curl);
            return [
                'body' => $responseBody,
                'http_status' => (int) curl_getinfo($curl, CURLINFO_HTTP_CODE),
                'transport_error' => curl_errno($curl),
            ];
        } finally {
            curl_close($curl);
        }
    }

    private function request($method, $url, $payload = null) {
        $response = $this->sendRequest($method, $url, $payload);
        $managed = parse_url($url, PHP_URL_HOST) === self::MANAGED_EWB_HOST;
        $decoded = is_string($response['body']) ? json_decode($response['body'], true, 48, JSON_BIGINT_AS_STRING) : null;
        $status = null;
        $data = null;
        $info = null;
        $details = null;
        $uncertain = false;
        if (is_array($decoded)) {
            $envelope = array_change_key_case($decoded, CASE_LOWER);
            $status = isset($envelope['status_cd']) ? $envelope['status_cd'] : (isset($envelope['status']) ? $envelope['status'] : null);
            $data = isset($envelope['response_data']) ? $envelope['response_data'] : (isset($envelope['data']) ? $envelope['data'] : null);
            $data = $this->normalizeData($data);
            $info = isset($envelope['infodtls']) ? $envelope['infodtls'] : null;
            if (!$managed) {
                foreach (['error', 'errors', 'errordetails', 'error_details', 'error_message', 'status_desc', 'message'] as $key) {
                    if (!empty($envelope[$key])) {
                        $details = $envelope[$key];
                        break;
                    }
                }
            }
        }

        $success = $response['http_status'] >= 200 && $response['http_status'] < 300 && !$response['transport_error'] && (in_array($status, [1, '1'], true) || (is_string($status) && strcasecmp($status, 'success') === 0));
        $error = null;
        if ($response['transport_error'] || $response['body'] === false) {
            $error = 'The MyGSTCafe response was interrupted. Check the document status before resubmitting.';
        } elseif (!$success) {
            if ($managed && is_array($decoded)) {
                list($error, $uncertain) = $this->rejectionDetails($envelope, $data);
            }
            if (!$error) {
                if ($response['http_status'] < 200 || $response['http_status'] >= 300) {
                    $error = 'MyGSTCafe returned HTTP ' . $response['http_status'] . '.';
                } elseif (!is_array($decoded)) {
                    $error = 'MyGSTCafe returned an invalid JSON response.';
                } elseif ($managed) {
                    $error = 'MyGSTCafe rejected the request without a validation message.';
                } else {
                    $error = is_string($details) ? $details : 'MyGSTCafe did not confirm the request.';
                }
            }
        }
        return [
            'SUCCESS' => $success ? 1 : 0,
            'HTTP_STATUS' => $response['http_status'],
            'TRANSPORT_ERROR' => $response['transport_error'],
            'STATUS_CODE' => $status,
            'DATA' => $data,
            'INFO' => $info,
            'ERROR' => $error,
            'ERROR_DETAILS' => $success ? null : $details,
            'UNCERTAIN_ERROR' => $uncertain,
        ];
    }

    private function rejectionDetails(array $envelope, $data) {
        $entries = [];
        $remaining = 50;
        self::collectProviderErrors($envelope, $entries, $remaining);
        if (is_array($data)) {
            self::collectProviderErrors($data, $entries, $remaining);
        }
        $messages = [];
        $uncertain = false;
        $codeMessages = [
            '210' => 'Check the supplier PIN code.',
            '214' => 'Check the consignee PIN code.',
            '437' => 'Enter the dispatch state code that matches the dispatch PIN.',
            '641' => 'Use bill-to state code 99 for the SEZ buyer and keep the actual delivery state.',
            '720' => 'Generate the e-way bill from the registered invoice IRN.',
            '856' => 'Generate the e-way bill from the registered invoice IRN.',
        ];
        $secrets = array_filter(array_intersect_key($this->credentials, array_flip(['Username', 'Password', 'CustomerId', 'APIId', 'APISecret'])), function ($value) {
            return $value !== '';
        });
        $redactions = array_fill_keys(array_values($secrets), '[redacted]');
        foreach ($entries as list($code, $message, $field)) {
            if (in_array($code, ['118', '604', '813', '2150', '2172', '4002'], true) ||
                preg_match('/^\[?(?:118|604|813)\b|\b(?:2150|2172|4002)\b|duplicat|already (?:been\s+)?(?:generat|register)|time[ -]?out|timed\s*out|try (?:again later|after)/i', $message)) {
                $uncertain = true;
            }
            if ($message === '' && $code !== '') {
                $message = isset($codeMessages[$code]) ? $codeMessages[$code] : 'MyGSTCafe rejected the request.';
            }
            // An error description may echo request headers or a raw response body.
            if ($message === '' || strlen($message) > 400 ||
                preg_match('/[<>{}\x00-\x08\x0e-\x1f\x7f]|(?:password|authorization|token|(?:api|client)[ _-]*(?:id|key|secret))["\x27]?\s*[:=]/i', $message)) {
                continue;
            }
            $formatted = ($code === '' ? '' : '[' . $code . '] ') . ($field === '' ? '' : $field . ': ') . $message;
            $formatted = strtr($formatted, $redactions);
            if (!in_array($formatted, $messages, true) && strlen(implode(' | ', array_merge($messages, [$formatted]))) <= 400) {
                $messages[] = $formatted;
            }
        }
        return [implode(' | ', $messages), $uncertain];
    }

    private static function collectProviderErrors($value, array &$entries, &$remaining, $depth = 0, $fieldMap = false) {
        if ($depth > 6 || $remaining-- <= 0) {
            return;
        }
        if (is_string($value) || is_int($value)) {
            $value = trim((string)$value);
            $nested = $value !== '' && strlen($value) <= 8000 && in_array($value[0], ['{', '['], true) ? json_decode($value, true, 12) : null;
            if (is_array($nested)) {
                self::collectProviderErrors($nested, $entries, $remaining, $depth + 1, $fieldMap);
            } elseif ($value !== '') {
                $entries[] = preg_match('/^[0-9]{2,5}$/D', $value) ? [$value, '', ''] : ['', $value, ''];
            }
            return;
        }
        if (!is_array($value)) {
            return;
        }
        $entry = array_change_key_case($value, CASE_LOWER);
        $code = '';
        foreach (['errorcode', 'error_code', 'code'] as $key) {
            if (isset($entry[$key]) && (is_int($entry[$key]) || is_string($entry[$key])) && preg_match('/^[0-9]{2,5}$/D', (string)$entry[$key])) {
                $code = (string)$entry[$key];
                break;
            }
        }
        $message = '';
        foreach (['errormessage', 'error_message', 'errordesc', 'error_desc', 'error_description', 'status_desc', 'message', 'detail'] as $key) {
            if (!empty($entry[$key]) && is_string($entry[$key])) {
                $message = trim($entry[$key]);
                break;
            }
        }
        foreach (array_slice($value, 0, 25, true) as $key => $child) {
            $name = is_string($key) ? strtolower($key) : '';
            if (is_int($key) || in_array($name, ['error', 'errors', 'errordetails', 'error_details', 'results'], true) ||
                ($name === 'message' && is_array($child))) {
                self::collectProviderErrors($child, $entries, $remaining, $depth + 1, $name === 'errors');
            } elseif ($fieldMap && is_array($child) && isset($child[0]) && is_string($child[0]) &&
                preg_match('/^[a-zA-Z][a-zA-Z0-9_.\[\]-]{0,63}$/D', $key) &&
                !preg_match('/request|response|headers?|authoriz|password|username|token|secret|apikey/i', $key)) {
                $entries[] = ['', trim($child[0]), $key];
            }
        }
        if ($message !== '' || $code !== '') {
            $entries[] = [$code, $message, ''];
        }
    }

    private function sendRequest($method, $url, $payload = null) {
        $url = $this->resolveUrl($url);
        if (!self::isGstin($this->credentials['GSTIN'])) {
            throw new InvalidArgumentException('Configure the MyGSTCafe GSTIN for this environment.');
        }
        if (!$this->apiHeaders) {
            $this->setHeaders();
        }
        foreach (['Username', 'Password', 'CustomerId', 'APIId', 'APISecret'] as $header) {
            if ($this->credentials[$header] === '') {
                throw new InvalidArgumentException('Configure the MyGSTCafe ' . $header . ' for this environment.');
            }
        }

        $parts = parse_url($url);
        $managed = strtolower($parts['host']) === self::MANAGED_EWB_HOST;
        $headers = $this->apiHeaders;
        if ($managed || strcasecmp($parts['path'], '/eicore/v1.03/Invoice') === 0) {
            foreach (['CustomerName', 'Branch'] as $header) {
                if ($this->credentials[$header] !== '') {
                    $headers[] = $header . ': ' . $this->credentials[$header];
                } elseif ($managed) {
                    throw new InvalidArgumentException('Configure the MyGSTCafe ' . $header . ' for the managed E-Way Bill API.');
                }
            }
            $headers[] = 'Environment-type: ' . $this->environment;
        }

        $body = null;
        if ($method === 'POST') {
            $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($body === false) {
                throw new InvalidArgumentException('The MyGSTCafe request could not be encoded as JSON.');
            }
        }
        return $this->transport($method, $url, $headers, $body);
    }

    private function resolveUrl($url) {
        if (!is_string($url) || $url === '' || preg_match('/[\x00-\x20\x7f]/', $url) || strpos($url, '\\') !== false) {
            throw new InvalidArgumentException('Set a valid MyGSTCafe API URL.');
        }
        if ($url[0] === '/' && substr($url, 0, 2) !== '//') {
            $url = 'https://' . $this->host . $url;
        }
        $parts = parse_url($url);
        if (!isset($parts['scheme'], $parts['host'], $parts['path']) || strtolower($parts['scheme']) !== 'https' || !in_array(strtolower($parts['host']), [$this->host, self::MANAGED_EWB_HOST], true) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment']) || (isset($parts['port']) && $parts['port'] !== 443)) {
            throw new InvalidArgumentException('Use an HTTPS MyGSTCafe API URL for the configured environment.');
        }
        return $url;
    }

    private function normalizeData($data) {
        if (is_string($data)) {
            $decoded = json_decode($data, true, 48, JSON_BIGINT_AS_STRING);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
        if (!is_array($data)) {
            return $data;
        }
        $keys = ['ackno' => 'AckNo', 'irn' => 'Irn', 'ewbno' => 'EwbNo', 'ewaybillno' => 'EwbNo',
            'signedqrcode' => 'SignedQRCode', 'canceldate' => 'CancelDate'];
        foreach ($data as $key => $value) {
            $lower = strtolower($key);
            if (isset($keys[$lower]) && (is_string($value) || is_int($value))) {
                $data[$key] = (string) $value;
                $canonical = $keys[$lower];
                if (!isset($data[$canonical]) || $canonical === $key) {
                    $data[$canonical] = (string) $value;
                }
            }
        }
        return $data;
    }

    private function credential(array $credentials, array $keys) {
        foreach ($keys as $key) {
            if (!isset($credentials[$key])) {
                continue;
            }
            $value = $credentials[$key];
            if ((!is_string($value) && !is_int($value)) || preg_match('/[\x00-\x1f\x7f]/', (string) $value)) {
                throw new InvalidArgumentException('Invalid MyGSTCafe credential field ' . $key . '.');
            }
            if (trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }
        return '';
    }

    private static function serverAspCredentials($environment) {
        $prefix = 'DULON_MYGSTCAFE_' . strtoupper($environment) . '_';
        return [
            'CUSTOMER_ID' => (string) getenv($prefix . 'CUSTOMER_ID'),
            'API_ID' => (string) getenv($prefix . 'API_ID'),
            'API_SECRET' => (string) getenv($prefix . 'API_SECRET'),
        ];
    }

    private function irn($irn) {
        if (!is_string($irn) || !preg_match('/^[a-f0-9]{64}$/Di', $irn)) {
            throw new InvalidArgumentException('Enter a valid 64-character IRN.');
        }
        return strtolower($irn);
    }

    private function cancelReason($reason) {
        if ((!is_int($reason) && !is_string($reason)) || !preg_match('/^[1-4]$/D', (string) $reason)) {
            throw new InvalidArgumentException('Select a valid cancellation reason code.');
        }
        return (string) $reason;
    }

    private static function isGstin($gstin) {
        return preg_match('/^[0-9]{2}[A-Z0-9]{13}$/D', $gstin) === 1;
    }

}
