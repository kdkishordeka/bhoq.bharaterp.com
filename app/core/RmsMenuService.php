<?php

/**
 * Shared RMS menu catalog and resolution service.
 *
 * Inventory products remain canonical for stock, recipes and tax. This
 * service only owns menu membership, presentation and optional menu pricing.
 */
class RmsMenuService {

    const MANAGEMENT_SETTING = "ENABLE_MULTIPLE_MENU_MANAGEMENT";
    const MENU_CATALOG_SCHEMA_VERSION = 12;
    private static $stockTaxModeByConnection;

    public static function isManagementEnabled($database) {
        $db = new DbCompanyLoader($database);
        if (!$db->tableExists(tableName::SYSTEM_SETTINGS)) {
            return false;
        }

        $row = $db->select(array("SETTING_VALUE"), tableName::SYSTEM_SETTINGS)
                ->where(array("SETTING_KEY" => "RMS_SETTINGS"))->fetchRow();
        $settings = json_decode(isset($row["SETTING_VALUE"]) ? $row["SETTING_VALUE"] : "", true);
        return isset($settings[self::MANAGEMENT_SETTING]) && intval($settings[self::MANAGEMENT_SETTING]) > 0;
    }

    public static function requireReady($database) {
        RmsMigrations::requireVersion($database, self::MENU_CATALOG_SCHEMA_VERSION);
    }

    public static function listMenus($database, $includeArchived = false) {
        self::requireReady($database);
        $pdo = (new DbCompanyLoader($database))->pdo();
        $sql = "SELECT m.*, "
                . "(SELECT COUNT(*) FROM " . tableName::RMS_MENU_ITEMS . " mi WHERE mi.MENU_ID = m.ID AND mi.IS_ACTIVE = 1 AND mi.STATUS = 'ACTIVE') AS ITEM_COUNT, "
                . "(SELECT COUNT(*) FROM " . tableName::RMS_MENU_SECTIONS . " ms WHERE ms.MENU_ID = m.ID AND ms.IS_ACTIVE = 1) AS SECTION_COUNT "
                . "FROM " . tableName::RMS_MENUS . " m WHERE m.IS_ACTIVE = 1";
        if (!$includeArchived) {
            $sql .= " AND m.STATUS IN ('ACTIVE', 'PUBLISHED')";
        }
        $sql .= " ORDER BY m.IS_DEFAULT DESC, m.PRIORITY DESC, m.NAME ASC, m.ID ASC";
        $stmt = $pdo->query($sql);
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
        return is_array($rows) ? $rows : array();
    }

    public static function getMenu($database, $menuId = 0, $uuid = "") {
        self::requireReady($database);
        $pdo = (new DbCompanyLoader($database))->pdo();
        if (intval($menuId) > 0) {
            $stmt = $pdo->prepare("SELECT * FROM " . tableName::RMS_MENUS . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1");
            $stmt->execute(array(intval($menuId)));
        } else {
            $stmt = $pdo->prepare("SELECT * FROM " . tableName::RMS_MENUS . " WHERE UUID = ? AND IS_ACTIVE = 1 LIMIT 1");
            $stmt->execute(array(trim(strval($uuid))));
        }
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : null;
    }

    public static function resolveMenuForNewOrder($database, $menuId = 0, $serviceMode = "RESTAURANT", $deliveryMode = "DINE_IN") {
        if (intval($menuId) > 0 && !self::isManagementEnabled($database)) {
            $menuId = 0;
        }
        return self::resolveMenu($database, $menuId, $serviceMode, $deliveryMode);
    }

    public static function resolveMenu($database, $menuId = 0, $serviceMode = "RESTAURANT", $deliveryMode = "DINE_IN") {
        self::requireReady($database);
        $menuId = intval($menuId);
        $pdo = (new DbCompanyLoader($database))->pdo();
        if ($menuId > 0) {
            $menu = self::getMenu($database, $menuId);
            if (!$menu || !in_array(strtoupper(trim($menu["STATUS"])), array("ACTIVE", "PUBLISHED"), true)) {
                throw new RuntimeException("MENU_NOT_ACTIVE");
            }
            return $menu;
        }

        $menu = self::defaultMenu($pdo);
        if (!$menu) {
            throw new RuntimeException("MENU_NOT_CONFIGURED");
        }
        return $menu;
    }

    public static function resolveDishMenu($database, $menuId) {
        if (intval($menuId) > 0 && self::isManagementEnabled($database)) {
            return self::resolveMenu($database, $menuId);
        }
        if (!RmsMigrations::isApplied($database, self::MENU_CATALOG_SCHEMA_VERSION)) {
            return null;
        }
        $db = new DbCompanyLoader($database);
        if (!$db->tableExists(tableName::RMS_MENUS) || !$db->tableExists(tableName::RMS_MENU_ITEMS)) {
            return null;
        }
        return self::defaultMenu($db->pdo());
    }

    private static function defaultMenu($pdo) {
        $stmt = $pdo->query(
                "SELECT * FROM " . tableName::RMS_MENUS
                . " WHERE IS_ACTIVE = 1 AND STATUS IN ('ACTIVE', 'PUBLISHED')"
                . " ORDER BY IS_DEFAULT DESC, PRIORITY DESC, ID ASC LIMIT 1"
        );
        $menu = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
        return $menu ? $menu : null;
    }

    public static function attachDish($database, $userId, $menuId, $pricingId) {
        $pdo = (new DbCompanyLoader($database))->pdo();
        $existing = $pdo->prepare("SELECT ID FROM " . tableName::RMS_MENU_ITEMS . " WHERE MENU_ID = ? AND PRICING_ID = ? LIMIT 1");
        $existing->execute(array(intval($menuId), intval($pricingId)));
        if ($existing->fetchColumn() !== false) {
            return;
        }
        if (!self::saveItem($database, $userId, array("MENU_ID" => $menuId, "PRICING_ID" => $pricingId))) {
            throw new RuntimeException("MENU_ITEM_SAVE_FAILED");
        }
    }

    public static function getInventoryItems($database) {
        $items = self::selectProducts($database)
                ->where(["v.IS_ACTIVE" => 1])->order("v.ITEM_NAME, v.ID", "ASC")->fetchAll();
        return is_array($items) ? $items : array();
    }

    public static function getProduct($database, $pricingId) {
        $product = self::selectProducts($database)
                ->where(["v.ID" => intval($pricingId), "v.IS_ACTIVE" => 1])->fetchRow();
        return $product ? $product : null;
    }

    private static function selectProducts($database) {
        $db = new DbCompanyLoader($database);
        if (self::stockPriceHasTaxMode($db->pdo())) {
            return $db->select(array("v.*", "p.TAX_CAL_TYPE AS TAX_CAL_TYPE"), tableName::V_INVENTORY_MASTER . " v")
                    ->innerJoin(tableName::T_INVENTORY_STOCK_PRICE . " p", "p.ID", "v.ID");
        }
        return $db->select(array("v.*"), tableName::V_INVENTORY_MASTER . " v");
    }

    private static function stockPriceHasTaxMode($pdo) {
        if (self::$stockTaxModeByConnection === null) {
            self::$stockTaxModeByConnection = new SplObjectStorage();
        }
        if (!self::$stockTaxModeByConnection->contains($pdo)) {
            // Older stock-price schemas lack this field and their inventory view can still be used.
            try {
                $hasTaxMode = $pdo->query("SELECT TAX_CAL_TYPE FROM " . tableName::T_INVENTORY_STOCK_PRICE . " WHERE 1 = 0") !== false;
            } catch (PDOException $exception) {
                $hasTaxMode = false;
            }
            self::$stockTaxModeByConnection[$pdo] = $hasTaxMode;
        }
        return self::$stockTaxModeByConnection[$pdo];
    }

    public static function getMenuItems($database, $menuId, $includeInactive = false) {
        self::requireReady($database);
        $menuId = intval($menuId);
        if ($menuId <= 0) {
            return array();
        }
        $pdo = (new DbCompanyLoader($database))->pdo();
        $hasTaxMode = self::stockPriceHasTaxMode($pdo);
        $taxModeColumn = $hasTaxMode ? "p.TAX_CAL_TYPE AS TAX_CAL_TYPE, " : "";
        $stockPriceJoin = $hasTaxMode ? "INNER JOIN " . tableName::T_INVENTORY_STOCK_PRICE . " p ON p.ID = v.ID " : "";
        $sql = "SELECT v.*, " . $taxModeColumn . "mi.ID AS RMS_MENU_ITEM_ID, mi.MENU_ID AS RMS_MENU_ID, "
                . "mi.SECTION_ID AS RMS_MENU_SECTION_ID, mi.DISPLAY_NAME AS RMS_MENU_DISPLAY_NAME, "
                . "mi.DISPLAY_DESCRIPTION AS RMS_MENU_DISPLAY_DESCRIPTION, mi.PRICE_MODE AS RMS_MENU_PRICE_MODE, "
                . "mi.PRICE_OVERRIDE AS RMS_MENU_PRICE_OVERRIDE, mi.KITCHEN_STATION AS RMS_MENU_KITCHEN_STATION, "
                . "mi.IS_FEATURED AS RMS_MENU_FEATURED, mi.SORT_ORDER AS RMS_MENU_SORT_ORDER, "
                . "m.NAME AS RMS_MENU_NAME, ms.NAME AS RMS_MENU_SECTION_NAME "
                . "FROM " . tableName::RMS_MENU_ITEMS . " mi "
                . "INNER JOIN " . tableName::V_INVENTORY_MASTER . " v ON v.ID = mi.PRICING_ID AND v.IS_ACTIVE = 1 "
                . $stockPriceJoin
                . "INNER JOIN " . tableName::RMS_MENUS . " m ON m.ID = mi.MENU_ID AND m.IS_ACTIVE = 1 "
                . "LEFT JOIN " . tableName::RMS_MENU_SECTIONS . " ms ON ms.ID = mi.SECTION_ID AND ms.IS_ACTIVE = 1 "
                . "WHERE mi.MENU_ID = ?";
        if (!$includeInactive) {
            $sql .= " AND mi.IS_ACTIVE = 1 AND mi.STATUS = 'ACTIVE'";
        }
        $sql .= " ORDER BY mi.SORT_ORDER ASC, COALESCE(ms.SORT_ORDER, 0) ASC, v.ITEM_NAME ASC, mi.ID ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($menuId));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $rows = is_array($rows) ? $rows : array();
        foreach ($rows as &$row) {
            $displayName = trim(strval(isset($row["RMS_MENU_DISPLAY_NAME"]) ? $row["RMS_MENU_DISPLAY_NAME"] : ""));
            $row["RMS_MENU_ITEM_NAME"] = $displayName !== "" ? $displayName : (isset($row["ITEM_NAME"]) ? $row["ITEM_NAME"] : "");
            $row["RMS_MENU_PRICE_OVERRIDE"] = floatval(isset($row["RMS_MENU_PRICE_OVERRIDE"]) ? $row["RMS_MENU_PRICE_OVERRIDE"] : 0);
            if ($displayName !== "") {
                $row["ITEM_NAME"] = $displayName;
            }
            if (trim(strval(isset($row["RMS_MENU_DISPLAY_DESCRIPTION"]) ? $row["RMS_MENU_DISPLAY_DESCRIPTION"] : "")) !== "") {
                $row["DESCRIPTION"] = $row["RMS_MENU_DISPLAY_DESCRIPTION"];
            }
            if (strtoupper(trim(strval(isset($row["RMS_MENU_PRICE_MODE"]) ? $row["RMS_MENU_PRICE_MODE"] : "INHERIT"))) === "FIXED"
                    && floatval($row["RMS_MENU_PRICE_OVERRIDE"]) > 0) {
                $row["PRICE_WITH_TAX_SU"] = $row["RMS_MENU_PRICE_OVERRIDE"];
                $row["PRICE_WITH_TAX"] = $row["RMS_MENU_PRICE_OVERRIDE"];
                $row["PRICE_INCL_TAX"] = $row["RMS_MENU_PRICE_OVERRIDE"];
                $row["RMS_MENU_PRICE"] = $row["RMS_MENU_PRICE_OVERRIDE"];
            }
        }
        unset($row);
        return $rows;
    }

    public static function findMenuItem($database, $menuId, $pricingId) {
        self::requireReady($database);
        $pdo = (new DbCompanyLoader($database))->pdo();
        $stmt = $pdo->prepare(
                "SELECT mi.*, m.NAME AS RMS_MENU_NAME, ms.NAME AS RMS_MENU_SECTION_NAME "
                . "FROM " . tableName::RMS_MENU_ITEMS . " mi "
                . "INNER JOIN " . tableName::RMS_MENUS . " m ON m.ID = mi.MENU_ID AND m.IS_ACTIVE = 1 "
                . "LEFT JOIN " . tableName::RMS_MENU_SECTIONS . " ms ON ms.ID = mi.SECTION_ID AND ms.IS_ACTIVE = 1 "
                . "WHERE mi.MENU_ID = ? AND mi.PRICING_ID = ? AND mi.IS_ACTIVE = 1 AND mi.STATUS = 'ACTIVE' LIMIT 1"
        );
        $stmt->execute(array(intval($menuId), intval($pricingId)));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : null;
    }

    public static function getSections($database, $menuId, $includeInactive = false) {
        self::requireReady($database);
        $pdo = (new DbCompanyLoader($database))->pdo();
        $sql = "SELECT * FROM " . tableName::RMS_MENU_SECTIONS . " WHERE MENU_ID = ?";
        if (!$includeInactive) {
            $sql .= " AND IS_ACTIVE = 1";
        }
        $sql .= " ORDER BY SORT_ORDER ASC, NAME ASC, ID ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array(intval($menuId)));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : array();
    }

    public static function saveMenu($database, $userId, $payload) {
        self::requireReady($database);
        $payload = is_array($payload) ? $payload : array();
        $id = intval(isset($payload["ID"]) ? $payload["ID"] : 0);
        $code = strtoupper(trim(strval(isset($payload["CODE"]) ? $payload["CODE"] : "")));
        $code = preg_replace('/[^A-Z0-9_-]/', '', $code);
        $name = trim(strval(isset($payload["NAME"]) ? $payload["NAME"] : ""));
        if ($code === "" || $name === "") {
            throw new InvalidArgumentException("MENU_CODE_AND_NAME_REQUIRED");
        }
        if (strlen($code) > 50) {
            $code = substr($code, 0, 50);
        }
        if (strlen($name) > 150) {
            $name = substr($name, 0, 150);
        }
        $status = strtoupper(trim(strval(isset($payload["STATUS"]) ? $payload["STATUS"] : "DRAFT")));
        if (!in_array($status, array("DRAFT", "PUBLISHED", "ACTIVE", "PAUSED", "ARCHIVED"), true)) {
            throw new InvalidArgumentException("INVALID_MENU_STATUS");
        }
        $isDefault = !empty($payload["IS_DEFAULT"]) ? 1 : 0;
        if ($isDefault && $status === "DRAFT") {
            $status = "ACTIVE";
        }
        $channels = self::jsonList(isset($payload["CHANNELS"]) ? $payload["CHANNELS"] : (isset($payload["CHANNELS_JSON"]) ? $payload["CHANNELS_JSON"] : array()));
        $serviceModes = self::jsonList(isset($payload["SERVICE_MODES"]) ? $payload["SERVICE_MODES"] : (isset($payload["SERVICE_MODES_JSON"]) ? $payload["SERVICE_MODES_JSON"] : array()));
        $now = time();
        $pdo = (new DbCompanyLoader($database))->pdo();
        $pdo->beginTransaction();
        try {
            if ($isDefault) {
                $pdo->exec("UPDATE " . tableName::RMS_MENUS . " SET IS_DEFAULT = 0, UPDATE_ON = " . intval($now) . ", UPDATE_BY = " . intval($userId) . " WHERE IS_ACTIVE = 1");
            }
            $columns = array(
                "CODE" => $code,
                "NAME" => $name,
                "DESCRIPTION" => trim(strval(isset($payload["DESCRIPTION"]) ? $payload["DESCRIPTION"] : "")),
                "MENU_TYPE" => strtoupper(trim(strval(isset($payload["MENU_TYPE"]) ? $payload["MENU_TYPE"] : "GENERAL"))),
                "STATUS" => $status,
                "IS_DEFAULT" => $isDefault,
                "PRIORITY" => intval(isset($payload["PRIORITY"]) ? $payload["PRIORITY"] : 0),
                "GODOWN_ID" => intval(isset($payload["GODOWN_ID"]) ? $payload["GODOWN_ID"] : 0),
                "CHANNELS_JSON" => json_encode($channels),
                "SERVICE_MODES_JSON" => json_encode($serviceModes),
                "EFFECTIVE_FROM" => intval(isset($payload["EFFECTIVE_FROM"]) ? $payload["EFFECTIVE_FROM"] : 0),
                "EFFECTIVE_TO" => intval(isset($payload["EFFECTIVE_TO"]) ? $payload["EFFECTIVE_TO"] : 0),
                "UPDATE_ON" => $now,
                "UPDATE_BY" => intval($userId)
            );
            if ($id > 0) {
                $set = array();
                $values = array();
                foreach ($columns as $key => $value) {
                    $set[] = $key . " = ?";
                    $values[] = $value;
                }
                $values[] = $id;
                $stmt = $pdo->prepare("UPDATE " . tableName::RMS_MENUS . " SET " . implode(", ", $set) . " WHERE ID = ? AND IS_ACTIVE = 1");
                $stmt->execute($values);
            } else {
                $columns["CREATE_ON"] = $now;
                $columns["CREATE_BY"] = intval($userId);
                $columns["IS_ACTIVE"] = 1;
                $fields = array_keys($columns);
                $stmt = $pdo->prepare("INSERT INTO " . tableName::RMS_MENUS . " (" . implode(",", $fields) . ") VALUES (" . implode(",", array_fill(0, count($fields), "?")) . ")");
                $stmt->execute(array_values($columns));
                $id = intval($pdo->lastInsertId());
            }
            if ($id <= 0) {
                throw new RuntimeException("MENU_SAVE_FAILED");
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return self::getMenu($database, $id);
    }

    public static function saveSection($database, $userId, $payload) {
        self::requireReady($database);
        $payload = is_array($payload) ? $payload : array();
        $id = intval(isset($payload["ID"]) ? $payload["ID"] : 0);
        $menuId = intval(isset($payload["MENU_ID"]) ? $payload["MENU_ID"] : 0);
        $name = trim(strval(isset($payload["NAME"]) ? $payload["NAME"] : ""));
        if ($menuId <= 0 || $name === "") {
            throw new InvalidArgumentException("MENU_SECTION_REQUIRED");
        }
        if (!self::getMenu($database, $menuId)) {
            throw new InvalidArgumentException("MENU_NOT_FOUND");
        }
        $pdo = (new DbCompanyLoader($database))->pdo();
        $now = time();
        $code = strtoupper(trim(strval(isset($payload["CODE"]) ? $payload["CODE"] : $name)));
        $code = preg_replace('/[^A-Z0-9_-]/', '', $code);
        if ($code === "") {
            $code = "SECTION-" . $now;
        }
        $values = array($code, $name, trim(strval(isset($payload["DESCRIPTION"]) ? $payload["DESCRIPTION"] : "")), intval(isset($payload["SORT_ORDER"]) ? $payload["SORT_ORDER"] : 0), $now, intval($userId));
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE " . tableName::RMS_MENU_SECTIONS . " SET CODE = ?, NAME = ?, DESCRIPTION = ?, SORT_ORDER = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND MENU_ID = ? AND IS_ACTIVE = 1");
            $stmt->execute(array_merge($values, array($id, $menuId)));
        } else {
            $stmt = $pdo->prepare("INSERT INTO " . tableName::RMS_MENU_SECTIONS . " (MENU_ID, CODE, NAME, DESCRIPTION, SORT_ORDER, CREATE_ON, CREATE_BY, UPDATE_ON, UPDATE_BY, IS_ACTIVE) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute(array($menuId, $code, $name, $values[2], $values[3], $now, intval($userId), $now, intval($userId)));
            $id = intval($pdo->lastInsertId());
        }
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::RMS_MENU_SECTIONS . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1");
        $stmt->execute(array($id));
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function saveItem($database, $userId, $payload) {
        self::requireReady($database);
        $payload = is_array($payload) ? $payload : array();
        $id = intval(isset($payload["ID"]) ? $payload["ID"] : 0);
        $menuId = intval(isset($payload["MENU_ID"]) ? $payload["MENU_ID"] : 0);
        $pricingId = intval(isset($payload["PRICING_ID"]) ? $payload["PRICING_ID"] : 0);
        if ($menuId <= 0 || $pricingId <= 0 || !self::getMenu($database, $menuId)) {
            throw new InvalidArgumentException("MENU_ITEM_REQUIRED");
        }
        $pdo = (new DbCompanyLoader($database))->pdo();
        $productStmt = $pdo->prepare("SELECT ID, INV_ID, ITEM_NAME FROM " . tableName::V_INVENTORY_MASTER . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1");
        $productStmt->execute(array($pricingId));
        $product = $productStmt->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            throw new InvalidArgumentException("PRODUCT_NOT_FOUND");
        }
        $sectionId = intval(isset($payload["SECTION_ID"]) ? $payload["SECTION_ID"] : 0);
        if ($sectionId > 0) {
            $sectionStmt = $pdo->prepare("SELECT ID FROM " . tableName::RMS_MENU_SECTIONS . " WHERE ID = ? AND MENU_ID = ? AND IS_ACTIVE = 1 LIMIT 1");
            $sectionStmt->execute(array($sectionId, $menuId));
            if (!$sectionStmt->fetch(PDO::FETCH_ASSOC)) {
                throw new InvalidArgumentException("MENU_SECTION_NOT_FOUND");
            }
        }
        $priceMode = strtoupper(trim(strval(isset($payload["PRICE_MODE"]) ? $payload["PRICE_MODE"] : "INHERIT")));
        if (!in_array($priceMode, array("INHERIT", "FIXED"), true)) {
            $priceMode = "INHERIT";
        }
        $priceOverride = max(0, floatval(isset($payload["PRICE_OVERRIDE"]) ? $payload["PRICE_OVERRIDE"] : 0));
        if ($priceMode === "FIXED" && $priceOverride <= 0) {
            throw new InvalidArgumentException("MENU_PRICE_REQUIRED");
        }
        $displayName = trim(strval(isset($payload["DISPLAY_NAME"]) ? $payload["DISPLAY_NAME"] : ""));
        $now = time();
        $fields = array(
            "SECTION_ID" => $sectionId,
            "DISPLAY_NAME" => $displayName,
            "DISPLAY_DESCRIPTION" => trim(strval(isset($payload["DISPLAY_DESCRIPTION"]) ? $payload["DISPLAY_DESCRIPTION"] : "")),
            "PRICE_MODE" => $priceMode,
            "PRICE_OVERRIDE" => $priceOverride,
            "KITCHEN_STATION" => strtoupper(trim(strval(isset($payload["KITCHEN_STATION"]) ? $payload["KITCHEN_STATION"] : ""))),
            "IS_FEATURED" => !empty($payload["IS_FEATURED"]) ? 1 : 0,
            "SORT_ORDER" => intval(isset($payload["SORT_ORDER"]) ? $payload["SORT_ORDER"] : 0),
            "STATUS" => "ACTIVE",
            "UPDATE_ON" => $now,
            "UPDATE_BY" => intval($userId),
            "IS_ACTIVE" => 1
        );
        if ($id <= 0) {
            $existingStmt = $pdo->prepare("SELECT ID FROM " . tableName::RMS_MENU_ITEMS . " WHERE MENU_ID = ? AND PRICING_ID = ? LIMIT 1");
            $existingStmt->execute(array($menuId, $pricingId));
            $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);
            $id = $existing ? intval($existing["ID"]) : 0;
        }
        if ($id > 0) {
            $set = array();
            $values = array();
            foreach ($fields as $key => $value) {
                $set[] = $key . " = ?";
                $values[] = $value;
            }
            $values[] = $id;
            $values[] = $menuId;
            $stmt = $pdo->prepare("UPDATE " . tableName::RMS_MENU_ITEMS . " SET " . implode(",", $set) . " WHERE ID = ? AND MENU_ID = ?");
            $stmt->execute($values);
        } else {
            $insert = array(
                "MENU_ID" => $menuId,
                "ITEM_ID" => intval($product["INV_ID"]),
                "PRICING_ID" => $pricingId
            ) + $fields;
            $keys = array_keys($insert);
            $stmt = $pdo->prepare("INSERT INTO " . tableName::RMS_MENU_ITEMS . " (" . implode(",", $keys) . ") VALUES (" . implode(",", array_fill(0, count($keys), "?")) . ")");
            $stmt->execute(array_values($insert));
            $id = intval($pdo->lastInsertId());
        }
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::RMS_MENU_ITEMS . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1");
        $stmt->execute(array($id));
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function removeItem($database, $userId, $menuItemId) {
        self::requireReady($database);
        $pdo = (new DbCompanyLoader($database))->pdo();
        $stmt = $pdo->prepare("UPDATE " . tableName::RMS_MENU_ITEMS . " SET IS_ACTIVE = 0, STATUS = 'ARCHIVED', UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND IS_ACTIVE = 1");
        $stmt->execute(array(time(), intval($userId), intval($menuItemId)));
        return $stmt->rowCount() > 0;
    }

    public static function setStatus($database, $userId, $menuId, $status) {
        self::requireReady($database);
        $status = strtoupper(trim(strval($status)));
        if (!in_array($status, array("DRAFT", "PUBLISHED", "ACTIVE", "PAUSED", "ARCHIVED"), true)) {
            throw new InvalidArgumentException("INVALID_MENU_STATUS");
        }
        $pdo = (new DbCompanyLoader($database))->pdo();
        if ($status === "ACTIVE" || $status === "PUBLISHED") {
            $stmt = $pdo->prepare("UPDATE " . tableName::RMS_MENUS . " SET STATUS = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND IS_ACTIVE = 1");
        } else {
            $stmt = $pdo->prepare("UPDATE " . tableName::RMS_MENUS . " SET STATUS = ?, IS_DEFAULT = 0, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND IS_ACTIVE = 1");
        }
        $stmt->execute(array($status, time(), intval($userId), intval($menuId)));
        return self::getMenu($database, $menuId);
    }

    private static function jsonList($value) {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : preg_split('/\s*,\s*/', trim($value), -1, PREG_SPLIT_NO_EMPTY);
        }
        if (!is_array($value)) {
            $value = array();
        }
        $result = array();
        foreach ($value as $entry) {
            $entry = strtoupper(trim(strval($entry)));
            if ($entry !== "" && !in_array($entry, $result, true)) {
                $result[] = $entry;
            }
        }
        return $result;
    }
}
