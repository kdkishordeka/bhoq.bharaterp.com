<?php

/**
 * Request-scoped metadata for RMS API calls.
 *
 * This class deliberately has no database dependency. It can therefore be
 * used by every RMS endpoint, including validation failures that happen
 * before a company database is available.
 */
class RmsRequestContext {

    private static $context = null;

    public static function begin($endpoint = "", $payload = array()) {
        $headers = self::headers();
        $payload = is_array($payload) ? $payload : array();

        $traceId = self::firstNonEmpty(array(
                    self::headerValue($headers, "x-request-id"),
                    self::headerValue($headers, "x-correlation-id"),
                    self::headerValue($headers, "trace-id")
        ));
        $operationUuid = self::operationFromPayload($payload);

        if ($traceId === "") {
            $traceId = "rms-" . self::randomToken(16);
        }
        if ($operationUuid === "") {
            $operationUuid = self::firstNonEmpty(array(
                        self::headerValue($headers, "idempotency-key"),
                        self::headerValue($headers, "x-operation-uuid")
            ));
        }
        if ($operationUuid === "") {
            $operationUuid = self::uuid();
        }

        self::$context = array(
            "endpoint" => trim(strval($endpoint)),
            "trace_id" => self::safeToken($traceId, 120),
            "operation_uuid" => self::safeToken($operationUuid, 120),
            "started_on" => time()
        );

        return self::$context;
    }

    public static function ensure($endpoint = "", $payload = array()) {
        if (!is_array(self::$context)) {
            return self::begin($endpoint, $payload);
        }

        if (trim(strval($endpoint)) !== "") {
            self::$context["endpoint"] = trim(strval($endpoint));
        }

        return self::$context;
    }

    public static function reset() {
        self::$context = null;
    }

    public static function get($key, $default = null) {
        return is_array(self::$context) && array_key_exists($key, self::$context) ? self::$context[$key] : $default;
    }

    public static function traceId() {
        return strval(self::get("trace_id", ""));
    }

    public static function operationUuid() {
        return strval(self::get("operation_uuid", ""));
    }

    public static function endpoint() {
        return strval(self::get("endpoint", ""));
    }

    public static function ipAddress() {
        return substr(trim(strval(isset($_SERVER["REMOTE_ADDR"]) ? $_SERVER["REMOTE_ADDR"] : "")), 0, 80);
    }

    public static function userAgent() {
        return substr(trim(strval(isset($_SERVER["HTTP_USER_AGENT"]) ? $_SERVER["HTTP_USER_AGENT"] : "")), 0, 1000);
    }

    public static function payloadHash($payload) {
        return hash("sha256", json_encode(self::canonicalize($payload), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public static function uuid() {
        $data = self::randomBytesCompat(16);
        if (strlen($data) === 16) {
            $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
            $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
            return vsprintf("%s%s-%s-%s-%s-%s%s%s", str_split(bin2hex($data), 4));
        }
        return uniqid("rms-", true);
    }

    private static function operationFromPayload($payload) {
        $keys = array("OPERATION_UUID", "operation_uuid", "IDEMPOTENCY_KEY", "idempotency_key");
        foreach ($keys as $key) {
            if (isset($payload[$key]) && trim(strval($payload[$key])) !== "") {
                return self::safeToken($payload[$key], 120);
            }
        }

        if (isset($payload["meta"]) && is_array($payload["meta"])) {
            return self::operationFromPayload($payload["meta"]);
        }

        return "";
    }

    private static function canonicalize($value) {
        if (!is_array($value)) {
            return $value;
        }

        $isList = array_keys($value) === range(0, count($value) - 1);
        if (!$isList) {
            ksort($value);
        }

        foreach ($value as $key => $item) {
            $value[$key] = self::canonicalize($item);
        }

        return $value;
    }

    private static function headers() {
        $headers = array();
        if (function_exists("getallheaders")) {
            $raw = getallheaders();
            if (is_array($raw)) {
                foreach ($raw as $key => $value) {
                    $headers[strtolower(strval($key))] = trim(strval($value));
                }
            }
        }

        foreach ($_SERVER as $key => $value) {
            if (strpos($key, "HTTP_") === 0) {
                $normalized = strtolower(str_replace("_", "-", substr($key, 5)));
                if (!isset($headers[$normalized])) {
                    $headers[$normalized] = trim(strval($value));
                }
            }
        }

        return $headers;
    }

    private static function headerValue($headers, $key) {
        $key = strtolower(trim(strval($key)));
        return isset($headers[$key]) ? trim(strval($headers[$key])) : "";
    }

    private static function firstNonEmpty($values) {
        foreach ($values as $value) {
            if (trim(strval($value)) !== "") {
                return trim(strval($value));
            }
        }
        return "";
    }

    private static function safeToken($value, $maxLength) {
        $value = trim(strval($value));
        $value = preg_replace("/[^A-Za-z0-9._:\-]/", "", $value);
        return substr($value, 0, intval($maxLength));
    }

    private static function randomToken($bytes) {
        $data = self::randomBytesCompat($bytes);
        return strlen($data) > 0 ? bin2hex($data) : str_replace(".", "", uniqid("", true));
    }

    private static function randomBytesCompat($bytes) {
        $bytes = max(1, intval($bytes));
        if (function_exists("random_bytes")) {
            try {
                return random_bytes($bytes);
            } catch (Exception $e) {
                // Fall through to the OpenSSL/legacy compatibility paths.
            }
        }
        if (function_exists("openssl_random_pseudo_bytes")) {
            try {
                $strong = false;
                $data = openssl_random_pseudo_bytes($bytes, $strong);
                if ($data !== false && strlen($data) === $bytes) {
                    return $data;
                }
            } catch (Exception $e) {
                // Fall through to the deterministic-length legacy fallback.
            }
        }

        $data = "";
        while (strlen($data) < $bytes) {
            $data .= sha1(uniqid("rms-", true) . mt_rand(), true);
        }
        return substr($data, 0, $bytes);
    }
}

