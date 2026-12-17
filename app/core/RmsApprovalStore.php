<?php

/**
 * Optional append-only manager approval writer.
 */
class RmsApprovalStore {

    public static function record($database, $actionCode, $entityType, $entityId, $reason, $requestedBy, $approvedBy, $status = "APPROVED", $pdo = null) {
        try {
            $migrator = new TableMigrator($database);
            if (!$migrator->tableExists(tableName::RMS_MANAGER_APPROVALS)) {
                return 0;
            }
            $pdo = $pdo instanceof PDO ? $pdo : $migrator->pdo();
            $now = time();
            $stmt = $pdo->prepare(
                    "INSERT INTO " . tableName::RMS_MANAGER_APPROVALS . "
                     (ACTION_CODE, ENTITY_TYPE, ENTITY_ID, REASON, REQUESTED_BY, APPROVED_BY, APPROVED_ON, TRACE_ID, IP_ADDRESS, USER_AGENT, STATUS, CREATE_ON, CREATE_BY, IS_ACTIVE)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
            );
            $stmt->execute(array(
                strtoupper(trim(strval($actionCode))),
                strtoupper(trim(strval($entityType))),
                intval($entityId),
                trim(strval($reason)),
                intval($requestedBy),
                intval($approvedBy),
                $now,
                RmsRequestContext::traceId(),
                RmsRequestContext::ipAddress(),
                RmsRequestContext::userAgent(),
                strtoupper(trim(strval($status))) !== "" ? strtoupper(trim(strval($status))) : "APPROVED",
                $now,
                intval($approvedBy)
            ));
            return intval($pdo->lastInsertId());
        } catch (Throwable $exception) {
            error_log("RMS approval record unavailable: " . $exception->getMessage());
            return 0;
        }
    }

    public static function recordOrThrow($database, $actionCode, $entityType, $entityId, $reason, $requestedBy, $approvedBy, $status = "APPROVED", $pdo = null) {
        $approvalId = self::record($database, $actionCode, $entityType, $entityId, $reason, $requestedBy, $approvedBy, $status, $pdo);
        if (intval($approvalId) <= 0) {
            throw new RuntimeException("RMS_APPROVAL_WRITE_FAILED");
        }
        return intval($approvalId);
    }

}
