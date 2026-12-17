<?php

/**
 * Signed, expiring public QR session tokens.
 *
 * The token intentionally remains compact so it fits the existing
 * RMS_PUBLIC_ORDER_REQUESTS.SESSION_KEY column and old request payload shape.
 */
class RmsPublicSession {

    public static function issue($database, $companyUuid, $tableUuid, $legacySessionKey, $ttlMinutes = 720) {
        $expiresOn = time() + (max(5, min(1440, intval($ttlMinutes))) * 60);
        $sessionId = substr(hash("sha256", trim(strval($legacySessionKey))), 0, 16);
        if ($sessionId === str_repeat("0", 16)) {
            $sessionId = substr(hash("sha256", RmsRequestContext::uuid()), 0, 16);
        }
        $body = "v1." . $expiresOn . "." . $sessionId;
        $signature = self::signature($database, $companyUuid, $tableUuid, $body);
        return $body . "." . $signature;
    }

    public static function verify($database, $companyUuid, $tableUuid, $token) {
        $token = trim(strval($token));
        if (!preg_match("/^v1\\.([0-9]{10})\\.([a-f0-9]{16})\\.([A-Za-z0-9_-]{22})$/", $token, $matches)) {
            return array("OK" => false, "CODE" => "INVALID_PUBLIC_SESSION");
        }

        $expiresOn = intval($matches[1]);
        if ($expiresOn < time()) {
            return array("OK" => false, "CODE" => "PUBLIC_SESSION_EXPIRED");
        }

        $body = "v1." . $matches[1] . "." . $matches[2];
        $expected = self::signature($database, $companyUuid, $tableUuid, $body);
        if (!hash_equals($expected, $matches[3])) {
            return array("OK" => false, "CODE" => "INVALID_PUBLIC_SESSION");
        }

        return array(
            "OK" => true,
            "SESSION_ID" => $matches[2],
            "EXPIRES_ON" => $expiresOn
        );
    }

    private static function signature($database, $companyUuid, $tableUuid, $body) {
        $secret = self::secret($database);
        $message = trim(strval($companyUuid)) . "|" . trim(strval($tableUuid)) . "|" . $body;
        return self::base64Url(substr(hash_hmac("sha256", $message, $secret, true), 0, 16));
    }

    private static function secret($database) {
        $database = is_array($database) ? $database : array();
        $material = trim(strval(isset($database["DB_PASSWORD"]) ? $database["DB_PASSWORD"] : ""));
        $material .= "|" . trim(strval(isset($database["DATABASE_NAME"]) ? $database["DATABASE_NAME"] : ""));
        $material .= "|" . trim(strval(isset($database["HOST_NAME"]) ? $database["HOST_NAME"] : ""));
        return hash("sha256", "dulon-rms-public-session|" . $material, true);
    }

    private static function base64Url($value) {
        return rtrim(strtr(base64_encode($value), "+/", "-_"), "=");
    }
}
