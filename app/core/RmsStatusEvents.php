<?php

/**
 * Optional append-only status event writer.
 * Normal requests never create its table; the explicit RMS migration owns it.
 */
class RmsStatusEvents {

    public static function record($database, $entityType, $entityId, $fromStatus, $toStatus, $reason = "", $transactionPdo = null) {
        try {
            $migrator = new TableMigrator($database);
            if (!$migrator->tableExists(tableName::RMS_STATUS_EVENTS)) {
                return 0;
            }

            $pdo = $transactionPdo instanceof PDO ? $transactionPdo : $migrator->pdo();
            $stmt = $pdo->prepare(
                    "INSERT INTO " . tableName::RMS_STATUS_EVENTS . "
                     (ENTITY_TYPE, ENTITY_ID, FROM_STATUS, TO_STATUS, REASON, TRACE_ID, OPERATION_UUID, CREATE_ON, CREATE_BY, IS_ACTIVE)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
            );
            $stmt->execute(array(
                strtoupper(trim(strval($entityType))),
                intval($entityId),
                strtoupper(trim(strval($fromStatus))),
                strtoupper(trim(strval($toStatus))),
                trim(strval($reason)),
                RmsRequestContext::traceId(),
                RmsRequestContext::operationUuid(),
                time(),
                class_exists("OpenAuth") ? intval(OpenAuth::getUid()) : 0
            ));
            return intval($pdo->lastInsertId());
        } catch (Throwable $exception) {
            error_log("RMS status event unavailable: " . $exception->getMessage());
            return 0;
        }
    }

    public static function recordOrThrow($database, $entityType, $entityId, $fromStatus, $toStatus, $reason = "", $transactionPdo = null) {
        $eventId = self::record($database, $entityType, $entityId, $fromStatus, $toStatus, $reason, $transactionPdo);
        if (intval($eventId) <= 0) {
            throw new RuntimeException("RMS_STATUS_EVENT_WRITE_FAILED");
        }
        return intval($eventId);
    }
}
