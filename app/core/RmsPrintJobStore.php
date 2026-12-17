<?php

/**
 * Optional print-job queue persistence.
 */
class RmsPrintJobStore {

    public static function isAvailable($database) {
        try {
            return (new TableMigrator($database))->tableExists(tableName::RMS_PRINT_JOBS);
        } catch (Throwable $exception) {
            return false;
        }
    }

    public static function enqueue($database, $docType, $masterId, $itemId = 0, $stationCode = "", $terminalId = "", $operationUuid = "", $userId = 0, $transactionPdo = null) {
        if (!self::isAvailable($database)) {
            return 0;
        }

        try {
            $docType = strtoupper(trim(strval($docType)));
            $stationCode = strtoupper(trim(strval($stationCode)));
            $stationCode = substr($stationCode, 0, 120);
            $terminalId = substr(trim(strval($terminalId)), 0, 120);
            $operationUuid = trim(strval($operationUuid));
            $pdo = $transactionPdo instanceof PDO ? $transactionPdo : (new TableMigrator($database))->pdo();
            if ($operationUuid !== "") {
                $find = $pdo->prepare(
                    "SELECT ID FROM " . tableName::RMS_PRINT_JOBS . "
                     WHERE OPERATION_UUID = ? AND DOC_TYPE = ? AND MASTER_ID = ? AND STATION_CODE = ? AND IS_ACTIVE = 1
                     ORDER BY ID DESC LIMIT 1"
                );
                $find->execute(array($operationUuid, $docType, intval($masterId), $stationCode));
                $existing = $find->fetch(PDO::FETCH_ASSOC);
                if ($existing) {
                    return intval($existing["ID"]);
                }
            }

            $now = time();
            $stmt = $pdo->prepare(
                "INSERT INTO " . tableName::RMS_PRINT_JOBS . "
                 (DOC_TYPE, MASTER_ID, ITEM_ID, STATION_CODE, TERMINAL_ID, STATUS, ATTEMPT_COUNT, NEXT_ATTEMPT_ON, LAST_ERROR, OPERATION_UUID, CREATE_ON, CREATE_BY, UPDATE_ON, UPDATE_BY, IS_ACTIVE)
                 VALUES (?, ?, ?, ?, ?, 'PENDING', 0, ?, '', ?, ?, ?, ?, ?, 1)"
            );
            $stmt->execute(array(
            $docType,
            intval($masterId),
            intval($itemId),
            $stationCode,
            trim(strval($terminalId)),
            $now,
            $operationUuid,
            $now,
            intval($userId),
            $now,
            intval($userId)
            ));
            return intval($pdo->lastInsertId());
        } catch (Throwable $exception) {
            error_log("RMS print job enqueue failed: " . $exception->getMessage());
            return 0;
        }
    }

    public static function pending($database, $limit = 100, $stationCode = "", $terminalId = "") {
        if (!self::isAvailable($database)) {
            return array();
        }
        $pdo = (new TableMigrator($database))->pdo();
        $limit = max(1, min(500, intval($limit)));
        $stationCode = substr(strtoupper(trim(strval($stationCode))), 0, 120);
        $terminalId = substr(trim(strval($terminalId)), 0, 120);
        $sql = "SELECT * FROM " . tableName::RMS_PRINT_JOBS . "
                WHERE IS_ACTIVE = 1 AND STATUS IN ('PENDING', 'FAILED') AND NEXT_ATTEMPT_ON <= ?";
        $params = array(time());
        if ($stationCode !== "") {
            $sql .= " AND STATION_CODE = ?";
            $params[] = $stationCode;
        }
        if ($terminalId !== "") {
            $sql .= " AND (TERMINAL_ID = '' OR TERMINAL_ID = ?)";
            $params[] = $terminalId;
        }
        $sql .= " ORDER BY ID ASC LIMIT " . $limit;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : array();
    }

    /**
     * Claim a bounded batch for a printer worker. Claims are represented by
     * STATUS=PROCESSING and UPDATE_ON as a short lease so a crashed worker
     * does not permanently hide a job from the queue.
     */
    public static function claimPending($database, $limit = 10, $stationCode = "", $workerId = 0, $leaseSeconds = 300, $terminalId = "") {
        if (!self::isAvailable($database)) {
            return array();
        }

        try {
            $pdo = (new TableMigrator($database))->pdo();
            $limit = max(1, min(100, intval($limit)));
            $stationCode = substr(strtoupper(trim(strval($stationCode))), 0, 120);
            $workerId = intval($workerId);
            $terminalId = substr(trim(strval($terminalId)), 0, 120);
            $now = time();
            $staleBefore = $now - max(60, min(3600, intval($leaseSeconds)));

            return RmsTransaction::run($pdo, function ($pdo) use ($limit, $stationCode, $workerId, $now, $staleBefore, $terminalId) {
                $sql = "SELECT * FROM " . tableName::RMS_PRINT_JOBS . "
                        WHERE IS_ACTIVE = 1
                          AND ((STATUS IN ('PENDING', 'FAILED') AND NEXT_ATTEMPT_ON <= ?)
                               OR (STATUS = 'PROCESSING' AND UPDATE_ON <= ?))";
                $params = array($now, $staleBefore);
                if ($stationCode !== "") {
                    $sql .= " AND STATION_CODE = ?";
                    $params[] = $stationCode;
                }
                if ($terminalId !== "") {
                    $sql .= " AND (TERMINAL_ID = '' OR TERMINAL_ID = ?)";
                    $params[] = $terminalId;
                }
                $sql .= " ORDER BY ID ASC LIMIT " . $limit . " FOR UPDATE";
                $lock = $pdo->prepare($sql);
                $lock->execute($params);
                $rows = $lock->fetchAll(PDO::FETCH_ASSOC);
                if (!is_array($rows) || count($rows) === 0) {
                    return array();
                }

                $claim = $pdo->prepare(
                        "UPDATE " . tableName::RMS_PRINT_JOBS . "
                         SET STATUS = 'PROCESSING', LAST_ERROR = '', UPDATE_ON = ?, UPDATE_BY = ?
                         WHERE ID = ? AND IS_ACTIVE = 1"
                );
                $claimed = array();
                foreach ($rows as $row) {
                    if (!$claim->execute(array($now, $workerId, intval($row["ID"])))) {
                        throw new RuntimeException("PRINT_JOB_CLAIM_FAILED");
                    }
                    $row["STATUS"] = "PROCESSING";
                    $row["UPDATE_ON"] = $now;
                    $row["UPDATE_BY"] = $workerId;
                    $row["CLAIM_LEASE_UNTIL"] = $now + max(60, min(3600, intval($leaseSeconds)));
                    $claimed[] = $row;
                }
                return $claimed;
            });
        } catch (Throwable $exception) {
            error_log("RMS print job claim failed: " . $exception->getMessage());
            return array();
        }
    }

    public static function markAttempt($database, $jobId, $success, $error = "", $userId = 0, $terminalId = "") {
        if (!self::isAvailable($database) || intval($jobId) <= 0) {
            return false;
        }
        $pdo = (new TableMigrator($database))->pdo();
        $status = $success ? "SENT" : "FAILED";
        $nextAttempt = $success ? 0 : time() + 60;
        $terminalId = substr(trim(strval($terminalId)), 0, 120);
        $stmt = $pdo->prepare(
                "UPDATE " . tableName::RMS_PRINT_JOBS . "
                 SET STATUS = ?, ATTEMPT_COUNT = ATTEMPT_COUNT + 1, NEXT_ATTEMPT_ON = ?, LAST_ERROR = ?, UPDATE_ON = ?, UPDATE_BY = ?
                 WHERE ID = ? AND IS_ACTIVE = 1
                   AND STATUS = 'PROCESSING' AND UPDATE_BY = ?
                   AND UPDATE_ON > ?
                   AND (TERMINAL_ID = '' OR TERMINAL_ID = ?)"
        );
        $now = time();
        if (!$stmt->execute(array($status, $nextAttempt, trim(strval($error)), $now, intval($userId), intval($jobId), intval($userId), $now - 300, trim(strval($terminalId))))) {
            return false;
        }
        return $stmt->rowCount() > 0;
    }

    public static function retry($database, $jobId, $reason, $userId = 0) {
        if (!self::isAvailable($database) || intval($jobId) <= 0 || trim(strval($reason)) === "") {
            return array("SUCCESS" => 0, "MESSAGE" => "PRINT_RETRY_REASON_REQUIRED");
        }

        try {
            $pdo = (new TableMigrator($database))->pdo();
            return RmsTransaction::runResponse($pdo, function ($pdo) use ($jobId, $reason, $userId) {
                $now = time();
                $lock = $pdo->prepare(
                        "SELECT ID, STATUS FROM " . tableName::RMS_PRINT_JOBS . " WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE"
                );
                $lock->execute(array(intval($jobId)));
                $job = $lock->fetch(PDO::FETCH_ASSOC);
                if (!$job) {
                    return array("SUCCESS" => 0, "MESSAGE" => "PRINT_JOB_NOT_FOUND");
                }

                $update = $pdo->prepare(
                        "UPDATE " . tableName::RMS_PRINT_JOBS . "
                         SET STATUS = 'PENDING', NEXT_ATTEMPT_ON = ?, LAST_ERROR = ?, UPDATE_ON = ?, UPDATE_BY = ?
                         WHERE ID = ? AND IS_ACTIVE = 1"
                );
                $update->execute(array($now, "Manual retry: " . trim(strval($reason)), $now, intval($userId), intval($jobId)));
                if ($update->rowCount() <= 0) {
                    return array("SUCCESS" => 0, "MESSAGE" => "PRINT_RETRY_FAILED");
                }
                return array("SUCCESS" => intval($jobId), "MESSAGE" => "PRINT_RETRY_QUEUED");
            });
        } catch (Throwable $exception) {
            error_log("RMS print job retry failed: " . $exception->getMessage());
            return array("SUCCESS" => 0, "MESSAGE" => "PRINT_RETRY_FAILED");
        }
    }
}
