<?php

class OpenAuth {

    private static $id;
    private static $uid;
    private static $uuid;
    private static $apiKey;
    private static $channel;
    private static $res;
    private static $rowx;
    private static $company;
    private static $user;
    private static $authCache = [];

    public static function authCompany() {
        return self::authenticate('mid', 'COMPANY_ID');
    }

    public static function authUser() {
        return self::authenticate('mid', 'CONTACT_ID');
    }

    private static function authenticate($idField, $column) {
        $database = Config::getServerDb();
        $auth_database = Config::getAuthDatabase();

        $ok = FALSE;
        $headers = self::getHeaders();
        $cacheKey = self::cacheKey("auth_" . $column, $headers, [$idField, "authorization", "mid", "uid", "channel", "request-on"]);
        if (isset(self::$authCache[$cacheKey])) {
            return self::restoreAuthState($cacheKey);
        }

        self::resetState();

        if (self::hasRequiredHeaders($headers, $idField)) {
            self::$apiKey = self::sanitizeInput(self::bearerToken(self::headerValue($headers, "authorization")));
            self::$id = self::sanitizeInput(self::headerValue($headers, $idField));
            self::$channel = self::sanitizeInput(self::headerValue($headers, "channel"));
            self::$uid = self::sanitizeInput(self::headerValue($headers, "uid", "0"));

            $dbxx = new DbCompanyLoader($auth_database);
            $auth = $dbxx->select(["*"], "AUTHENTICATION")->where([$column => self::$id, "IS_ACTIVE" => 1])->fetchRow();

            if ($auth) {
                self::$company = json_decode($auth["COMPANY"], TRUE);
                self::$user = json_decode($auth["CONTACT"], TRUE);
                self::$rowx = self::$company;

                if ($column === 'COMPANY_ID') {
                    if (!empty($auth["C_AUTH_KEY"])) {
                        $jwt = new JWT($auth["C_AUTH_KEY"]);
                        if ($jwt->isJWTValid(self::$apiKey)) {
                            self::$res = $jwt->decodeToken(self::$apiKey);
                            $ok = self::$res !== null;
                        } else {
                            $ok = self::syncAuthData($column, $auth);
                        }
                    } else {
                        $ok = self::syncAuthData($column, $auth);
                    }
                }
                if ($column === 'CONTACT_ID') {
                    if (!empty($auth["U_AUTH_KEY"])) {
                        $jwt = new JWT($auth["U_AUTH_KEY"]);
                        if ($jwt->isJWTValid(self::$apiKey)) {
                            self::$res = $jwt->decodeToken(self::$apiKey);
                            $ok = self::$res !== null;
                        } else {
                            $ok = self::syncAuthData($column, $auth);
                        }
                    } else {
                        $ok = self::syncAuthData($column, $auth);
                    }
                }
            } else {
                $ok = self::syncAuthData($column);
            }
        } else {
            self::logSecurityEvent('Missing required headers');
        }
        self::rememberAuthState($cacheKey, $ok);
        return $ok;
    }

    private static function syncAuthData($column, $auth = null) {
        $database = Config::getServerDb();
        $auth_database = Config::getAuthDatabase();
        $ok = FALSE;

        if ($column === 'COMPANY_ID') {
            $dbxxx = new DbCompanyLoader($database);
            self::$company = $dbxxx->select([" * "], "COMPANY")->where(["ID" => self::$id])->fetchRow();
            self::$rowx = self::$company;
            if (self::$company) {
                $jwt = new JWT(self::$company["AUTH_KEY"]);
                if ($jwt->isJWTValid(self::$apiKey)) {
                    self::$res = $jwt->decodeToken(self::$apiKey);
                    $ok = self::$res !== null;
                    $dbxxxx = new DbCompanyLoader($database);
                    self::$user = $dbxxxx->select([" * "], "CONTACTS")->where(["ID" => self::$uid])->fetchRow();
                    $columns = array();
                    $columns["COMPANY_ID"] = self::$company["ID"];
                    $columns["COMPANY_UUID"] = self::$company["UUID"];
                    $columns["C_AUTH_KEY"] = self::$company["AUTH_KEY"];
                    $columns["C_APP_KEY"] = self::$company["APP_KEY"];
                    $columns["COMPANY"] = json_encode(self::$company);
                    $columns["CONTACT_ID"] = self::$user ? self::$user["ID"] : 0;
                    $columns["CONTACT_UUID"] = self::$user ? self::$user["UUID"] : 0;
                    $columns["U_AUTH_KEY"] = self::$user ? self::$user["AUTH_KEY"] : "";
                    $columns["U_APP_KEY"] = self::$user ? self::$user["APP_KEY"] : "";
                    $columns["CONTACT"] = self::$user ? json_encode(self::$user) : "";
                    $columns["LAST_UPDATE"] = time();

                    if (self::$company["IS_DATABASE"] > 0) {
                        $save = new DbCompanySave($auth_database);
                        if ($auth) {
                            $save->set_table("AUTHENTICATION")->set_columns($columns)->update(["ID" => $auth["ID"]]);
                        } else {
                            $save->set_table("AUTHENTICATION")->set_columns($columns)->insert();
                        }
                    }
                }
            }
        }
        if ($column === 'CONTACT_ID') {
            $dbxxx = new DbCompanyLoader($database);
            self::$user = $dbxxx->select([" * "], "CONTACTS")->where(["ID" => self::$id])->fetchRow();
            if (self::$user) {
                $jwt = new JWT(self::$user["AUTH_KEY"]);
                if ($jwt->isJWTValid(self::$apiKey)) {
                    self::$res = $jwt->decodeToken(self::$apiKey);
                    $ok = self::$res !== null;
                }
            }
        }
        return $ok;
    }

    public static function apiAuthenticate() {
        $database = Config::getServerDb();

        $ok = FALSE;
        $headers = self::getHeaders();
        $cacheKey = self::cacheKey("api", $headers, ["authorization", "channel", "request-on"]);
        if (isset(self::$authCache[$cacheKey])) {
            return self::restoreAuthState($cacheKey);
        }

        self::resetState();

        if (self::hasRequiredHeadersApi($headers)) {
            self::$apiKey = self::sanitizeInput(self::bearerToken(self::headerValue($headers, "authorization")));
            self::$channel = self::sanitizeInput(self::headerValue($headers, "channel"));
            $requestOn = self::sanitizeInput(self::headerValue($headers, "request-on"));
            $dbx = new DbCompanyLoader($database);
            try {
                self::$company = $dbx->select(["*"], "VIEW_AUTH_LIST")
                        ->filter("APP_KEY = ?", [self::$apiKey])
                        ->fetchRow();
                self::$rowx = self::$company;

                if (self::$company) {
                    $jwt = new JWT(self::$company["AUTH_KEY"]);
                    if ($jwt->isJWTValid(self::$apiKey)) {
                        self::$res = $jwt->decodeToken(self::$apiKey);
                        $ok = self::$res !== null; // Set $ok to true if the token is valid
                    } else {
                        self::logSecurityEvent('Invalid JWT: ID=' . self::$id);
                    }
                } else {
                    self::logSecurityEvent('User not found: ID=' . self::$id);
                }
            } catch (Exception $e) {
                self::logSecurityEvent('Database error: ' . $e->getMessage());
            }
        } else {
            self::logSecurityEvent('Missing required headers');
        }
        self::rememberAuthState($cacheKey, $ok);
        return $ok;
    }

    public static function cronJob($uuid) {
        $database = Config::getServerDb();
        $ok = false; // Ensure $ok is always defined

        try {
            $dbx = new DbCompanyLoader($database);
            self::$company = $dbx->select(["*"], "COMPANY")
                    ->filter("UUID = ?", [$uuid])
                    ->fetchRow();
            self::$rowx = self::$company;

            if (self::$company) {
                $ok = true;
            } else {
                self::logSecurityEvent('User not found: UUID=' . $uuid);
            }
        } catch (Exception $e) {
            self::logSecurityEvent('Database error: ' . $e->getMessage());
        }

        return $ok;
    }

    public static function apiMiddleware() {
        $headers = self::getHeaders();
        $ok = false;

        if (isset($headers['mid'])) {
            $ok = self::authCompany();
        } elseif (isset($headers['authorization'])) {
            $ok = self::apiAuthenticate();
        }

        if (!$ok) {
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode([
                "SUCCESS" => -1,
                "MASSAGE" => "UNAUTHORIZED",
                "RS" => []
            ]);
            exit();
        }
    }

    public static function routeMiddleware() {
        if (!Session::is_login()) {
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                http_response_code(401);
                echo json_encode(["SUCCESS" => -1, "MASSAGE" => "SESSION_EXPIRED"]);
            } else {
                header("Location: /user/signin");
            }
            exit();
        }
    }

    public static function authMiddleware() {
        $headers = self::getHeaders();
        if (isset($headers['authorization']) || isset($headers['mid'])) {
            self::apiMiddleware();
        } else {
            self::routeMiddleware();
        }
    }

    public static function encrypt($data, $key = authkey) {
        if (!is_string($key) || $key === '') {
            throw new RuntimeException('APP_AUTH_KEY is required to encrypt authentication data.');
        }
        $cipher = "aes-256-cbc";
        $iv_length = openssl_cipher_iv_length($cipher);
        $iv = openssl_random_pseudo_bytes($iv_length);
        $encrypted = openssl_encrypt($data, $cipher, $key, 0, $iv);
        return base64_encode($encrypted . '::' . $iv);
    }

    public static function decrypt($data, $key = authkey) {
        if (!is_string($key) || $key === '') {
            return false;
        }
        $cipher = "aes-256-cbc";
        $decoded = base64_decode($data);
        if (strpos($decoded, '::') !== false) {
            list($encrypted_data, $iv) = explode('::', $decoded, 2);
            return openssl_decrypt($encrypted_data, $cipher, $key, 0, $iv);
        }
        return false;
    }

    public static function getAuthFileName($companyId, $userId) {
        return md5($companyId . "_" . $userId) . ".json";
    }

    public static function authWithJson($companyId, $userId) {
        $storage_dir = "app/storage/auth/";
        $file_name = self::getAuthFileName($companyId, $userId);
        $file_path = $storage_dir . $file_name;

        if (file_exists($file_path)) {
            $encrypted_data = file_get_contents($file_path);
            $decrypted_data = self::decrypt($encrypted_data);
            if ($decrypted_data) {
                $auth_data = json_decode($decrypted_data, true);
                if ($auth_data) {
                    self::$company = json_decode($auth_data["COMPANY"], true);
                    self::$user = json_decode($auth_data["CONTACT"], true);
                    self::$rowx = self::$company;
                    self::$id = $auth_data["COMPANY_ID"];
                    self::$uid = $auth_data["CONTACT_ID"];
                    self::$apiKey = $auth_data["C_APP_KEY"];
                    return true;
                }
            }
        }
        return false;
    }

    public static function getDatabase() {
        $com = self::$rowx;

        if (empty($com) || !is_array($com)) {
            return Config::getGlobalDatabase();
        }

        if (intval(isset($com["IS_DATABASE"]) ? $com["IS_DATABASE"] : 0) == 0) {
            return Config::getGlobalDatabase();
        }

        if (intval($com["IS_DATABASE"]) > 0) {
            $database["DATABASE_NAME"] = $com["DATABASE_NAME"];
            $database["HOST_NAME"] = $com["HOST_NAME"];
            $database["DB_USER_NAME"] = $com["DB_USER_NAME"];
            $database["DB_PASSWORD"] = $com["DB_PASSWORD"];
            return Config::normalizeDatabase($database);
        }

        return Config::getGlobalDatabase();
    }

    public static function getId() {
        return self::$id;
    }

    public static function getUid() {
        return self::$uid;
    }

    public static function getUUID() {
        return self::$uuid;
    }

    public static function getChannel() {
        return self::$channel;
    }

    public static function getApiKey() {
        return self::$apiKey;
    }

    public static function getFy() {
        return isset(self::$rowx["CURRENT_FYEAR"]) ? self::$rowx["CURRENT_FYEAR"] : "2026-27";
    }

    public static function getCompany() {
        return self::$company;
    }

    public static function getCompanyUuid() {
        return isset(self::$company) ? self::$company["UUID"] : self::$rowx["UUID"];
    }

    public static function getUser() {
        return self::$user;
    }

    public static function isAdmin() {
        return TRUE;
    }

    public static function getResult() {
        return self::$rowx;
    }

    private static function hasRequiredHeaders($headers, $idField = 'mid') {
        $requiredHeaders = ['authorization', strtolower($idField), 'channel', 'request-on'];
        foreach ($requiredHeaders as $header) {
            if (!isset($headers[$header])) {
                return FALSE;
            }
        }
        return TRUE;
    }

    private static function hasRequiredHeadersApi($headers) {
        $requiredHeaders = ['authorization', 'channel', 'request-on'];
        foreach ($requiredHeaders as $header) {
            if (!isset($headers[$header])) {
                return FALSE;
            }
        }
        return TRUE;
    }

    private static function sanitizeInput($input) {
        return htmlspecialchars(strip_tags(trim($input)));
    }

    private static function getHeaders() {
        $rawHeaders = [];

        if (function_exists('getallheaders')) {
            $rawHeaders = getallheaders();
        }

        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $header = strtolower(str_replace('_', '-', substr($key, 5)));
                $rawHeaders[$header] = $value;
            }
        }

        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $rawHeaders['authorization'] = $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $rawHeaders['authorization'] = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        $headers = [];
        foreach ($rawHeaders as $key => $value) {
            $headers[strtolower($key)] = $value;
        }

        return $headers;
    }

    private static function headerValue($headers, $key, $default = "") {
        $key = strtolower($key);
        return isset($headers[$key]) ? $headers[$key] : $default;
    }

    private static function bearerToken($value) {
        return preg_replace('/^Bearer\s+/i', '', (string) $value);
    }

    private static function resetState() {
        self::$id = null;
        self::$uid = null;
        self::$uuid = null;
        self::$apiKey = null;
        self::$channel = null;
        self::$res = null;
        self::$rowx = null;
        self::$company = null;
        self::$user = null;
    }

    private static function cacheKey($scope, $headers, $keys) {
        $parts = [$scope];
        foreach ($keys as $key) {
            $parts[] = strtolower($key) . "=" . self::headerValue($headers, $key);
        }
        return md5(implode("|", $parts));
    }

    private static function rememberAuthState($cacheKey, $ok) {
        self::$authCache[$cacheKey] = [
            "ok" => $ok,
            "id" => self::$id,
            "uid" => self::$uid,
            "uuid" => self::$uuid,
            "apiKey" => self::$apiKey,
            "channel" => self::$channel,
            "res" => self::$res,
            "rowx" => self::$rowx,
            "company" => self::$company,
            "user" => self::$user,
        ];
    }

    private static function restoreAuthState($cacheKey) {
        $state = self::$authCache[$cacheKey];
        self::$id = $state["id"];
        self::$uid = $state["uid"];
        self::$uuid = $state["uuid"];
        self::$apiKey = $state["apiKey"];
        self::$channel = $state["channel"];
        self::$res = $state["res"];
        self::$rowx = $state["rowx"];
        self::$company = $state["company"];
        self::$user = $state["user"];
        return $state["ok"];
    }

    private static function logSecurityEvent($message) {
        error_log($message);
    }

    public static function generateSecretKey($length = 32) {
        if (!is_int($length) || $length <= 0) {
            throw new InvalidArgumentException('Length must be a positive integer');
        }

        if (function_exists('random_bytes')) {
            $randomBytes = random_bytes($length);
        } elseif (function_exists('openssl_random_pseudo_bytes')) {
            $randomBytes = openssl_random_pseudo_bytes($length);
        } else {
            throw new Exception('No suitable random byte generator available');
        }

        $secretKey = bin2hex($randomBytes);
        return $secretKey;
    }

}
