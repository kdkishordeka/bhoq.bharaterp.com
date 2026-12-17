<?php

class AccessGuard {

    public static function requireLogin() {
        if (Session::is_login()) {
            return TRUE;
        }

        if (self::isApiRequest()) {
            if (class_exists('OpenAuth') && !empty(OpenAuth::getResult())) {
                return TRUE;
            }

            self::deny([
                    "SUCCESS" => -1,
                    "MASSAGE" => "SESSION_EXPIRED",
                    "LOGIN_REQUIRED" => 1,
                    "LOGIN_URL" => "/user/signin"
            ]);
        }

        header("Location: /user/signin");
        exit();
    }

    public static function requireModule($moduleCode) {
        self::requireLogin();

        if (Entitlement::hasModule($moduleCode)) {
            return TRUE;
        }

        self::deny([
                "SUCCESS" => 0,
                "MASSAGE" => "MODULE_UPGRADE_REQUIRED",
                "UPGRADE_REQUIRED" => 1,
                "MODULE_CODE" => intval($moduleCode),
                "UPGRADE_URL" => "/billing/upgrade"
        ] + self::subscriptionContext());
        return FALSE;
    }

    public static function requireLimit($limitKey, $increment = 1) {
        self::requireLogin();

        if (Entitlement::checkLimit($limitKey, $increment)) {
            return TRUE;
        }

        $response = Entitlement::limitExceededResponse($limitKey);
        $response["MASSAGE"] = "PLAN_LIMIT_REACHED";
        $response["UPGRADE_URL"] = "/billing/upgrade";
        $response = $response + self::subscriptionContext();
        self::deny($response);
        return FALSE;
    }

    public static function requireTableLimit($limitKey, $tableName, $where = ["IS_ACTIVE" => 1], $increment = 1) {
        self::requireLogin();

        if (Entitlement::checkTableLimit($limitKey, $tableName, $where, $increment)) {
            return TRUE;
        }

        $response = Entitlement::limitExceededResponse($limitKey, Entitlement::getTableUsage($tableName, $where));
        $response["MASSAGE"] = "PLAN_LIMIT_REACHED";
        $response["UPGRADE_URL"] = "/billing/upgrade";
        $response = $response + self::subscriptionContext();
        self::deny($response);
        return FALSE;
    }

    private static function subscriptionContext() {
        $status = Entitlement::getSubscriptionStatus();
        if (empty($status["IS_EXPIRED"])) {
            return [];
        }

        return [
                "SUBSCRIPTION_EXPIRED" => 1,
                "VALID_TILL" => isset($status["VALID_TILL"]) ? intval($status["VALID_TILL"]) : 0,
                "EXPIRY_MESSAGE" => isset($status["MESSAGE"]) ? $status["MESSAGE"] : "Subscription expired."
        ];
    }

    private static function deny($response) {
        if (self::isApiRequest()) {
            header("Content-Type: application/json");
            echo json_encode($response);
        } else {
            header("Location: /billing/upgrade");
        }
        exit();
    }

    private static function isApiRequest() {
        $headers = function_exists("getallheaders") ? getallheaders() : [];
        if (isset($_GET["q"])) {
            return TRUE;
        }
        if (isset($headers["Authorization"]) || isset($headers["mid"])) {
            return TRUE;
        }
        if (isset($_SERVER["HTTP_X_REQUESTED_WITH"]) && strtolower($_SERVER["HTTP_X_REQUESTED_WITH"]) === "xmlhttprequest") {
            return TRUE;
        }
        return FALSE;
    }

    /**
     * Checks if a user has permission to access a specific godown for an action:
     * Actions: CAN_VIEW, CAN_BILL, CAN_TRANSFER, CAN_ADJUST
     */
    public static function canUserAccessGodown($userId, $godownId, $action = 'CAN_BILL', $database = null, $strict = false) {
        if (class_exists('settings') && !settings::isGodownEnabled()) {
            return TRUE;
        }
        $godownId = intval($godownId);
        if ($godownId <= 0) {
            return FALSE;
        }
        $userId = intval($userId);
        if ($userId <= 0) {
            $userId = class_exists('Session') ? intval(Session::getUserId()) : 1;
        }
        if (class_exists('Session') && Session::isAdmin()) {
            return TRUE;
        }

        try {
            if ($database === null && class_exists('Config')) {
                $database = Config::getDatabase();
            }
            if ($database === null) {
                return !$strict;
            }
            $pdo = null;
            if (class_exists('DbManager') && method_exists('DbManager', 'pdo')) {
                try {
                    $pdo = DbManager::pdo($database);
                } catch (\Exception $ex) {
                } catch (\Throwable $ex) {}
            }
            if (!$pdo) {
                $dbLoader = new DbCompanyLoader($database);
                $pdo = method_exists($dbLoader, 'getPdo') ? $dbLoader->getPdo() : $dbLoader->pdo();
            }
            if (!($pdo instanceof PDO)) {
                return !$strict;
            }

            if (!$strict) {
                self::ensureUserGodownMappingTable($pdo);
            }

            $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_USER_GODOWN_MAPPING . " WHERE USER_ID = ?");
            $stmt->execute([$userId]);
            $mappings = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // If user has no specific mappings configured, default access is allowed
            if (empty($mappings)) {
                return TRUE;
            }

            $actCol = strtoupper(trim($action));
            foreach ($mappings as $m) {
                if (intval($m["GODOWN_ID"]) === $godownId) {
                    if (isset($m[$actCol])) {
                        return intval($m[$actCol]) === 1;
                    }
                    return intval($m["CAN_VIEW"]) === 1;
                }
            }
            return FALSE;
        } catch (\Exception $e) {
            return !$strict;
        } catch (\Throwable $e) {
            return !$strict;
        }
    }

    public static function requireGodownAccess($userId, $godownId, $action = 'CAN_BILL', $database = null) {
        if (self::canUserAccessGodown($userId, $godownId, $action, $database)) {
            return TRUE;
        }
        self::deny([
            "SUCCESS" => -1,
            "MASSAGE" => "UNAUTHORIZED_GODOWN_ACCESS",
            "GODOWN_ID" => intval($godownId),
            "ACTION" => $action
        ]);
        return FALSE;
    }

    public static function ensureUserGodownMappingTable($pdo) {
        if (!($pdo instanceof PDO)) {
            return;
        }
        $sql = "CREATE TABLE IF NOT EXISTS `USER_GODOWN_MAPPING` (
            `ID` BIGINT(20) NOT NULL AUTO_INCREMENT,
            `UUID` VARCHAR(36) NOT NULL DEFAULT '',
            `USER_ID` BIGINT(20) NOT NULL,
            `GODOWN_ID` BIGINT(20) NOT NULL,
            `CAN_VIEW` TINYINT(1) NOT NULL DEFAULT 1,
            `CAN_BILL` TINYINT(1) NOT NULL DEFAULT 1,
            `CAN_TRANSFER` TINYINT(1) NOT NULL DEFAULT 0,
            `CAN_ADJUST` TINYINT(1) NOT NULL DEFAULT 0,
            `IS_DEFAULT` TINYINT(1) NOT NULL DEFAULT 0,
            `CREATE_ON` BIGINT(20) DEFAULT 0,
            `CREATE_BY` BIGINT(20) DEFAULT 0,
            PRIMARY KEY (`ID`),
            UNIQUE KEY `uq_user_godown` (`USER_ID`, `GODOWN_ID`),
            INDEX `idx_user_godown_lookup` (`USER_ID`, `CAN_BILL`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        try {
            $pdo->exec($sql);
        } catch (\Throwable $ex) {}

        self::ensureGodownColumns($pdo);
    }

    public static function ensureGodownColumns($pdo) {
        if (!($pdo instanceof PDO)) {
            return;
        }
        try {
            $cols = [];
            $stmt = $pdo->query("SHOW COLUMNS FROM " . tableName::T_INVENTORY_GODOWN);
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $cols[strtoupper($row['Field'])] = true;
                }
            }
            if (!isset($cols['GODOWN_CODE'])) {
                $pdo->exec("ALTER TABLE `" . tableName::T_INVENTORY_GODOWN . "` ADD COLUMN `GODOWN_CODE` VARCHAR(30) NOT NULL DEFAULT '' AFTER `GODOWN_NAME`");
            }
            if (!isset($cols['GODOWN_TYPE'])) {
                $pdo->exec("ALTER TABLE `" . tableName::T_INVENTORY_GODOWN . "` ADD COLUMN `GODOWN_TYPE` VARCHAR(30) NOT NULL DEFAULT 'WAREHOUSE' AFTER `GODOWN_CODE`");
            }
            if (!isset($cols['IS_DEFAULT'])) {
                $pdo->exec("ALTER TABLE `" . tableName::T_INVENTORY_GODOWN . "` ADD COLUMN `IS_DEFAULT` TINYINT(1) NOT NULL DEFAULT 0 AFTER `GODOWN_TYPE`");
            }
            if (!isset($cols['GSTIN'])) {
                $pdo->exec("ALTER TABLE `" . tableName::T_INVENTORY_GODOWN . "` ADD COLUMN `GSTIN` VARCHAR(15) DEFAULT '' AFTER `EMAIL`");
            }
            if (!isset($cols['STATE_CODE'])) {
                $pdo->exec("ALTER TABLE `" . tableName::T_INVENTORY_GODOWN . "` ADD COLUMN `STATE_CODE` VARCHAR(2) DEFAULT '' AFTER `GSTIN`");
            }
            if (!isset($cols['ALLOW_NEGATIVE_STOCK'])) {
                $pdo->exec("ALTER TABLE `" . tableName::T_INVENTORY_GODOWN . "` ADD COLUMN `ALLOW_NEGATIVE_STOCK` TINYINT(1) NOT NULL DEFAULT 0");
            }
        } catch (\Throwable $ex) {}
    }

}
