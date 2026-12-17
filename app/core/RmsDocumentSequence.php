<?php

/**
 * Transaction-scoped document number allocator for RMS masters.
 *
 * The migration-backed sequence row is the concurrency-safe path. A legacy
 * MAX(SL_NO) fallback is retained only until the explicit migration has been
 * applied, so older installations fail soft during rollout.
 */
class RmsDocumentSequence {

    public static function next($pdo, $fyear, $vchGroup, $userId = 0) {
        if (!($pdo instanceof PDO)) {
            throw new InvalidArgumentException("RMS document sequence requires PDO.");
        }
        if (!$pdo->inTransaction()) {
            throw new RuntimeException("RMS document sequence must run inside a transaction.");
        }

        $tableReady = true;
        try {
            $pdo->query("SELECT ID FROM " . tableName::RMS_DOCUMENT_SEQUENCES . " LIMIT 1");
        } catch (Throwable $exception) {
            $tableReady = false;
        }

        if (!$tableReady) {
            $legacy = $pdo->prepare(
                    "SELECT COALESCE(MAX(SL_NO), 0) AS SL_NO
                     FROM INV_VOUCHER_MASTER
                     WHERE FYEAR = ? AND VCH_GROUP = ?
                     FOR UPDATE"
            );
            $legacy->execute(array(trim(strval($fyear)), intval($vchGroup)));
            $row = $legacy->fetch(PDO::FETCH_ASSOC);
            return intval(isset($row["SL_NO"]) ? $row["SL_NO"] : 0) + 1;
        }

        $now = time();
        $insert = $pdo->prepare(
                "INSERT INTO " . tableName::RMS_DOCUMENT_SEQUENCES . "
                 (FYEAR, VCH_GROUP, NEXT_SL_NO, UPDATE_ON, UPDATE_BY, IS_ACTIVE)
                 VALUES (?, ?, 0, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE ID = ID"
        );
        if (!$insert->execute(array(trim(strval($fyear)), intval($vchGroup), $now, intval($userId)))) {
            throw new RuntimeException("DOCUMENT_SEQUENCE_CREATE_FAILED");
        }

        $lock = $pdo->prepare(
                "SELECT ID, NEXT_SL_NO FROM " . tableName::RMS_DOCUMENT_SEQUENCES . "
                 WHERE FYEAR = ? AND VCH_GROUP = ? AND IS_ACTIVE = 1
                 FOR UPDATE"
        );
        $lock->execute(array(trim(strval($fyear)), intval($vchGroup)));
        $row = $lock->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException("DOCUMENT_SEQUENCE_NOT_FOUND");
        }

        $next = intval($row["NEXT_SL_NO"]) + 1;
        $update = $pdo->prepare(
                "UPDATE " . tableName::RMS_DOCUMENT_SEQUENCES . "
                 SET NEXT_SL_NO = ?, UPDATE_ON = ?, UPDATE_BY = ?
                 WHERE ID = ? AND IS_ACTIVE = 1"
        );
        if (!$update->execute(array($next, $now, intval($userId), intval($row["ID"])))) {
            throw new RuntimeException("DOCUMENT_SEQUENCE_UPDATE_FAILED");
        }
        return $next;
    }

}
