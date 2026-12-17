<?php

final class GstProfilePasswordException extends RuntimeException {}

final class GstProfilePassword {
    const PREFIX = 'gst-profile:';
    const VERSION = 'gst-profile:v1:';
    const KEY_ENVIRONMENT = 'DULON_MYGSTCAFE_PROFILE_KEY';

    public static function seal($password, array $profile) {
        $scope = self::scope($profile);
        list($encryptionKey, $authenticationKey) = self::keys();
        if (function_exists('random_bytes')) {
            $iv = random_bytes(16);
        } else {
            $iv = openssl_random_pseudo_bytes(16, $strong);
            if ($iv === false || !$strong) {
                throw new GstProfilePasswordException('The MyGSTCafe API password could not be protected.');
            }
        }
        $ciphertext = openssl_encrypt($password, 'aes-256-cbc', $encryptionKey, OPENSSL_RAW_DATA, $iv);
        if ($ciphertext === false) {
            throw new GstProfilePasswordException('The MyGSTCafe API password could not be protected.');
        }
        $encrypted = $iv . $ciphertext;
        $mac = hash_hmac('sha256', self::VERSION . $scope . $encrypted, $authenticationKey, true);
        return self::VERSION . base64_encode($mac . $encrypted);
    }

    public static function read(array $profile) {
        $stored = isset($profile['PASSWORD']) ? $profile['PASSWORD'] : '';
        if (!is_string($stored)) {
            throw new GstProfilePasswordException('The MyGSTCafe API password is invalid.');
        }
        if (!self::isProtected($stored)) {
            // Existing profiles remain readable until the next password save.
            return $stored;
        }
        $failure = 'The stored MyGSTCafe API password could not be read. Check the server key or re-enter the password in GST Setup.';
        if (strpos($stored, self::VERSION) !== 0) {
            throw new GstProfilePasswordException($failure);
        }
        $payload = base64_decode(substr($stored, strlen(self::VERSION)), true);
        if ($payload === false || strlen($payload) < 64 || strlen($payload) % 16 !== 0) {
            throw new GstProfilePasswordException($failure);
        }
        $scope = self::scope($profile);
        list($encryptionKey, $authenticationKey) = self::keys();
        $encrypted = substr($payload, 32);
        $mac = hash_hmac('sha256', self::VERSION . $scope . $encrypted, $authenticationKey, true);
        if (!hash_equals($mac, substr($payload, 0, 32))) {
            throw new GstProfilePasswordException($failure);
        }
        $password = openssl_decrypt(substr($encrypted, 16), 'aes-256-cbc', $encryptionKey, OPENSSL_RAW_DATA, substr($encrypted, 0, 16));
        if ($password === false) {
            throw new GstProfilePasswordException($failure);
        }
        return $password;
    }

    public static function isProtected($password) {
        return is_string($password) && strpos($password, self::PREFIX) === 0;
    }

    private static function keys() {
        $configured = getenv(self::KEY_ENVIRONMENT);
        $key = $configured === false ? false : base64_decode($configured, true);
        if ($key === false || strlen($key) !== 32) {
            throw new GstProfilePasswordException('Configure the server MyGSTCafe profile key before saving or reading protected API passwords.');
        }
        if (!function_exists('openssl_encrypt') || !function_exists('openssl_decrypt')) {
            throw new GstProfilePasswordException('Enable PHP OpenSSL to protect MyGSTCafe API passwords.');
        }
        return [hash_hmac('sha256', 'gst-profile:v1:encryption', $key, true), hash_hmac('sha256', 'gst-profile:v1:authentication', $key, true)];
    }

    private static function scope(array $profile) {
        $company = isset($profile['COMPANY_ID']) ? (int)$profile['COMPANY_ID'] : 0;
        $service = isset($profile['API_ID']) ? (string)$profile['API_ID'] : '';
        $environment = isset($profile['IS_LIVE_ENVIRONMENT']) ? (string)$profile['IS_LIVE_ENVIRONMENT'] : '';
        $gstin = isset($profile['COMPANY_GSTIN']) ? strtoupper(trim((string)$profile['COMPANY_GSTIN'])) : '';
        if ($company <= 0 || !in_array($service, ['EINVOICE', 'EWAYBILL'], true)
                || !in_array($environment, ['0', '1'], true) || !preg_match('/^[0-9]{2}[A-Z0-9]{13}$/D', $gstin)) {
            throw new GstProfilePasswordException('The MyGSTCafe API password has an invalid profile scope.');
        }
        return implode(':', [$company, $service, $environment, $gstin]) . ':';
    }
}
