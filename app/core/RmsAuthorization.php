<?php

/**
 * Server-side RMS permission checks for high-risk actions.
 */
class RmsAuthorization {

    public static function access() {
        if (class_exists("Session") && method_exists("Session", "getUserAccess")) {
            return strtoupper(trim(strval(Session::getUserAccess())));
        }
        return "";
    }

    public static function canManage() {
        return in_array(self::access(), array("ADMIN", "MANAGER", "OWNER"), true);
    }

    /**
     * Resolve a manager/admin PIN without comparing the submitted secret in
     * SQL and without exposing PIN/password fields to callers.
     *
     * Existing installations may still contain a legacy plain PIN/password;
     * RmsSecurity deliberately supports that read path while new settings are
     * stored as password hashes.
     */
    public static function managerByPin($db, $pin) {
        $pin = trim(strval($pin));
        if ($pin === "" || !is_object($db) || !method_exists($db, "select")) {
            return null;
        }

        $rows = $db->select(array("ID", "NAME", "ACCESS", "PIN", "PASSWORD"), tableName::T_USERS)
                ->filter("(ACCESS = ? OR ACCESS = ?) AND IS_ACTIVE = ?", array("MANAGER", "ADMIN", 1))
                ->fetchAll();
        foreach (is_array($rows) ? $rows : array() as $row) {
            $pinValue = isset($row["PIN"]) ? $row["PIN"] : "";
            $passwordValue = isset($row["PASSWORD"]) ? $row["PASSWORD"] : "";
            if (RmsSecurity::verifyManagerPin($pin, $pinValue) || RmsSecurity::verifyManagerPin($pin, $passwordValue)) {
                return array(
                    "ID" => intval(isset($row["ID"]) ? $row["ID"] : 0),
                    "NAME" => isset($row["NAME"]) ? trim(strval($row["NAME"])) : "",
                    "ACCESS" => isset($row["ACCESS"]) ? trim(strval($row["ACCESS"])) : "MANAGER"
                );
            }
        }
        return null;
    }

}
