<?php

/**
 * Optional reservation-history persistence owned by the explicit migration.
 */
class RmsReservationStore {

    public static function isAvailable($database) {
        try {
            return (new TableMigrator($database))->tableExists(tableName::RMS_RESERVATIONS);
        } catch (Throwable $exception) {
            return false;
        }
    }

    public static function create($database, $table, $reservation, $pdo = null) {
        if (!self::isAvailable($database)) {
            return 0;
        }

        $table = is_array($table) ? $table : array();
        $reservation = is_array($reservation) ? $reservation : array();
        $pdo = $pdo instanceof PDO ? $pdo : (new TableMigrator($database))->pdo();
        $stmt = $pdo->prepare(
                "INSERT INTO " . tableName::RMS_RESERVATIONS . "
                 (TABLE_ID, TABLE_UUID, RESERVATION_NAME, RESERVATION_PHONE, GUEST_COUNT, RESERVATION_TIME, STATUS, NOTES, CREATE_ON, CREATE_BY, UPDATE_ON, UPDATE_BY, IS_ACTIVE)
                 VALUES (?, ?, ?, ?, ?, ?, 'BOOKED', ?, ?, ?, ?, ?, 1)"
        );
        $now = time();
        $stmt->execute(array(
            intval(isset($table["ID"]) ? $table["ID"] : 0),
            trim(strval(isset($table["UUID"]) ? $table["UUID"] : "")),
            trim(strval(isset($reservation["NAME"]) ? $reservation["NAME"] : "")),
            trim(strval(isset($reservation["PHONE"]) ? $reservation["PHONE"] : "")),
            max(1, intval(isset($reservation["GUESTS"]) ? $reservation["GUESTS"] : 1)),
            intval(isset($reservation["TIME"]) ? $reservation["TIME"] : $now),
            trim(strval(isset($reservation["NOTES"]) ? $reservation["NOTES"] : "")),
            $now,
            intval(isset($reservation["USER_ID"]) ? $reservation["USER_ID"] : 0),
            $now,
            intval(isset($reservation["USER_ID"]) ? $reservation["USER_ID"] : 0)
        ));
        return intval($pdo->lastInsertId());
    }

    public static function cancelLatest($database, $tableId, $userId, $reason = "", $pdo = null) {
        if (!self::isAvailable($database) || intval($tableId) <= 0) {
            return 0;
        }

        $pdo = $pdo instanceof PDO ? $pdo : (new TableMigrator($database))->pdo();
        $find = $pdo->prepare(
                "SELECT ID FROM " . tableName::RMS_RESERVATIONS . "
                 WHERE TABLE_ID = ? AND STATUS IN ('BOOKED', 'CONFIRMED', 'RESERVED') AND IS_ACTIVE = 1
                 ORDER BY ID DESC LIMIT 1"
        );
        $find->execute(array(intval($tableId)));
        $row = $find->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return 0;
        }

        $update = $pdo->prepare(
                "UPDATE " . tableName::RMS_RESERVATIONS . "
                 SET STATUS = 'CANCELLED', NOTES = ?, UPDATE_ON = ?, UPDATE_BY = ?
                 WHERE ID = ? AND IS_ACTIVE = 1"
        );
        $update->execute(array(
            trim(strval($reason)),
            time(),
            intval($userId),
            intval($row["ID"])
        ));
        return $update->rowCount() > 0 ? intval($row["ID"]) : 0;
    }
}
