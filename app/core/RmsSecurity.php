<?php

/**
 * RMS-specific secret handling with backward-compatible verification.
 */
class RmsSecurity {

    public static function hashManagerPin($pin) {
        $pin = trim(strval($pin));
        return $pin === "" ? "" : password_hash($pin, PASSWORD_DEFAULT);
    }

    public static function normalizeStoredManagerPin($stored) {
        $stored = trim(strval($stored));
        // A double-escaped slash can survive JSON decoding in older settings.
        $unescaped = str_replace('\\/', '/', $stored);
        return $unescaped !== $stored && self::isPasswordHash($unescaped) ? $unescaped : $stored;
    }

    public static function verifyManagerPin($pin, $stored) {
        $pin = trim(strval($pin));
        $stored = trim(strval($stored));
        if ($pin === "" || $stored === "") {
            return false;
        }

        if (self::isPasswordHash($stored)) {
            return password_verify($pin, $stored);
        }

        // Existing installations may still contain a plain PIN. Keep reads
        // compatible until the setting is saved again and upgraded.
        return hash_equals($stored, $pin);
    }

    public static function isPasswordHash($value) {
        $value = trim(strval($value));
        if ($value === "") {
            return false;
        }
        $hashInfo = password_get_info($value);
        return isset($hashInfo["algo"]) && $hashInfo["algo"] !== 0;
    }
}
