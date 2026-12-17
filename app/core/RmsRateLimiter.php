<?php

/**
 * Database-backed limiter for unauthenticated RMS public endpoints.
 *
 * The limiter is migration-gated: before the explicit RMS migration is
 * applied, it remains disabled and does not create schema during a request.
 */
class RmsRateLimiter {

    public static function allow($database, $scope, $key, $limit = 30, $windowSeconds = 60) {
        $scope = strtoupper(substr(trim(strval($scope)), 0, 40));
        $key = trim(strval($key));
        $limit = max(1, intval($limit));
        $windowSeconds = max(1, intval($windowSeconds));
        if ($scope === "" || $key === "") {
            return array("OK" => true, "ENABLED" => false, "REMAINING" => $limit, "RETRY_AFTER" => 0);
        }

        try {
            $migrator = new TableMigrator($database);
            if (!$migrator->tableExists(tableName::RMS_PUBLIC_RATE_LIMITS)) {
                error_log("RMS public rate limiter table is unavailable");
                return array(
                    "OK" => false,
                    "ENABLED" => false,
                    "REMAINING" => 0,
                    "RETRY_AFTER" => 60,
                    "ERROR_CODE" => "PUBLIC_RATE_LIMIT_UNAVAILABLE"
                );
            }

            $pdo = $migrator->pdo();
            $now = time();
            // Keep this compatible with the live server's older PHP runtime.
            $windowStart = $now - ($now % $windowSeconds);
            $keyHash = hash("sha256", $key);
            $upsert = $pdo->prepare(
                    "INSERT INTO " . tableName::RMS_PUBLIC_RATE_LIMITS . "
                     (SCOPE, KEY_HASH, WINDOW_START, REQUEST_COUNT, LAST_SEEN_ON, IS_ACTIVE)
                     VALUES (?, ?, ?, 1, ?, 1)
                     ON DUPLICATE KEY UPDATE REQUEST_COUNT = REQUEST_COUNT + 1, LAST_SEEN_ON = VALUES(LAST_SEEN_ON)"
            );
            $upsert->execute(array($scope, $keyHash, $windowStart, $now));

            $find = $pdo->prepare(
                    "SELECT REQUEST_COUNT FROM " . tableName::RMS_PUBLIC_RATE_LIMITS . "
                     WHERE SCOPE = ? AND KEY_HASH = ? AND WINDOW_START = ? AND IS_ACTIVE = 1
                     LIMIT 1"
            );
            $find->execute(array($scope, $keyHash, $windowStart));
            $count = intval($find->fetchColumn());
            $retryAfter = max(1, ($windowStart + $windowSeconds) - $now);
            if ($count > $limit) {
                return array(
                    "OK" => false,
                    "ENABLED" => true,
                    "REMAINING" => 0,
                    "RETRY_AFTER" => $retryAfter,
                    "ERROR_CODE" => "PUBLIC_RATE_LIMITED"
                );
            }

            return array(
                "OK" => true,
                "ENABLED" => true,
                "REMAINING" => max(0, $limit - $count),
                "RETRY_AFTER" => $retryAfter
            );
        } catch (Throwable $exception) {
            error_log("RMS public rate limiter unavailable: " . $exception->getMessage());
            return array(
                "OK" => false,
                "ENABLED" => false,
                "REMAINING" => 0,
                "RETRY_AFTER" => 60,
                "ERROR_CODE" => "PUBLIC_RATE_LIMIT_UNAVAILABLE"
            );
        }
    }
}
