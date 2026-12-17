<?php

/**
 * StockManager - Core Inventory & Multi-Godown Logistics Engine
 * 
 * Handles stock resolution, auto-provisioning across multiple godowns,
 * row-level ACID locking, and strict enforcement of the Godown Management Setting:
 * - When Godown Management is DISABLED: all operations strictly default GODOWN_ID to 1.
 * - When Godown Management is ENABLED: GODOWN_ID is required and validated.
 */
class StockManager {

    private $database;
    private $userId;

    public function __construct($database, $userId = 1) {
        $this->database = $database;
        $this->userId = intval($userId) > 0 ? intval($userId) : 1;
    }

    /**
     * Internal helper to reliably retrieve a valid PDO connection instance.
     */
    private function getPdo($pdo = null) {
        if ($pdo instanceof PDO) {
            return $pdo;
        }
        if ($this->database instanceof PDO) {
            return $this->database;
        }
        if (is_array($this->database) && class_exists('DbManager') && method_exists('DbManager', 'pdo')) {
            try {
                $conn = DbManager::pdo($this->database);
                if ($conn instanceof PDO) {
                    return $conn;
                }
            } catch (\Throwable $ex) {
                // fallback to DbCompanyLoader
            }
        }
        $dbLoader = new DbCompanyLoader($this->database);
        if (method_exists($dbLoader, 'pdo')) {
            $conn = $dbLoader->pdo();
            if ($conn instanceof PDO) {
                return $conn;
            }
        }
        if (method_exists($dbLoader, 'getPdo')) {
            $conn = $dbLoader->getPdo();
            if ($conn instanceof PDO) {
                return $conn;
            }
        }
        return DbManager::pdo($this->database);
    }

    /**
     * Resolves the effective GODOWN_ID based on project settings:
     * - Disabled (default): always returns 1.
     * - Enabled: returns $providedGodownId, or active session godown, or 1.
     */
    public static function resolveGodownId($providedGodownId = 0) {
        return settings::resolveGodownId($providedGodownId);
    }

    /**
     * Validates if Godown is required and selected:
     * - Disabled: always valid, returns 1.
     * - Enabled: returns positive integer GODOWN_ID, or 0 if required and not chosen.
     */
    public static function validateGodownRequired($providedGodownId = 0) {
        return settings::validateGodownId($providedGodownId);
    }

    /**
     * Resolves the INVENTORY_STOCK_PRICE record for a specific Item + Godown + Batch.
     * Automatically provisions a cloned record from the master template if not found.
     * 
     * @param int $invId Item ID (INV_ID)
     * @param int $godownId Target Godown ID
     * @param string $batchNo Batch Number
     * @param PDO|null $pdo Optional existing PDO instance
     * @return array The resolved/created INVENTORY_STOCK_PRICE row
     * @throws Exception If Godown is required but missing, or item master is not found
     */
    public function resolveOrCreateStockPrice($invId, $godownId = 0, $batchNo = '', $pdo = null, $godownEnabled = null) {
        $pdo = $this->getPdo($pdo);

        $invId = intval($invId);
        $batchNo = trim((string) $batchNo);

        $godownEnabled = $godownEnabled === null ? settings::isGodownEnabled() : $godownEnabled;
        if (!$godownEnabled) {
            $godownId = 1;
        } else {
            $godownId = intval($godownId);
            if ($godownId <= 0) {
                if (class_exists('Session') && method_exists('Session', 'getActiveGodownId')) {
                    $godownId = Session::getActiveGodownId();
                }
            }
            if ($godownId <= 0) {
                throw new Exception("GODOWN_REQUIRED");
            }
        }

        // 1. Check existing record for this (INV_ID, GODOWN_ID, BATCH_NO)
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INVENTORY_STOCK_PRICE . " 
                               WHERE INV_ID = ? AND GODOWN_ID = ? AND BATCH_NO = ? AND IS_ACTIVE = 1 
                               ORDER BY ID ASC LIMIT 1");
        $stmt->execute([$invId, $godownId, $batchNo]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && isset($row["ID"])) {
            return $row;
        }

        // 2. Provision new record cloned from existing item template
        $stmtMaster = $pdo->prepare("SELECT * FROM " . tableName::T_INVENTORY_STOCK_PRICE . " 
                                     WHERE INV_ID = ? AND IS_ACTIVE = 1 ORDER BY ID ASC LIMIT 1");
        $stmtMaster->execute([$invId]);
        $template = $stmtMaster->fetch(PDO::FETCH_ASSOC);

        if (!$template) {
            throw new Exception("INVENTORY_MASTER_PRICING_NOT_FOUND_FOR_ITEM_" . $invId);
        }

        unset($template["ID"], $template["UUID"]);
        $template["GODOWN_ID"] = $godownId;
        $template["BATCH_NO"] = $batchNo;
        $template["OPENING_STOCK"] = 0;
        $template["OPENING_VALUE"] = 0;
        $template["INWARD_STOCK"] = 0;
        $template["INWARD_VALUE"] = 0;
        $template["OUTWARD_STOCK"] = 0;
        $template["OUTWARD_VALUE"] = 0;
        $template["CLOSING_STOCK"] = 0;
        $template["CLOSING_VALUE"] = 0;
        $template["CREATE_ON"] = Dates::get_current_millis();
        $template["CREATE_BY"] = $this->userId;
        $template["UPDATE_ON"] = Dates::get_current_millis();
        $template["UPDATE_BY"] = $this->userId;

        $columns = array_keys($template);
        $placeholders = array_fill(0, count($columns), "?");
        $insertSql = "INSERT INTO " . tableName::T_INVENTORY_STOCK_PRICE . " 
                      (" . implode(", ", $columns) . ") VALUES (" . implode(", ", $placeholders) . ")";
        $insertStmt = $pdo->prepare($insertSql);
        $insertStmt->execute(array_values($template));
        $newId = intval($pdo->lastInsertId());

        $template["ID"] = $newId;
        return $template;
    }

    /**
     * Row-locked safe stock deduction for Sales, Delivery Challans, Transfers Out.
     */
    public function deductStock($pricingId, $qty, $pdo = null, $allowNegative = true) {
        $qty = floatval($qty);
        if ($qty <= 0) {
            return true;
        }

        $pdo = $this->getPdo($pdo);

        $stmt = $pdo->prepare("SELECT ID, GODOWN_ID, CLOSING_STOCK, OUTWARD_STOCK, PRICE_WITHOUT_TAX_SU, COST_WITHOUT_TAX_SU 
                               FROM " . tableName::T_INVENTORY_STOCK_PRICE . " WHERE ID = ? FOR UPDATE");
        $stmt->execute([intval($pricingId)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new Exception("STOCK_RECORD_NOT_FOUND_FOR_PRICING_" . $pricingId);
        }

        $currentClosing = floatval($row["CLOSING_STOCK"]);
        if (!$allowNegative && ($currentClosing - $qty) < 0) {
            throw new Exception("INSUFFICIENT_STOCK_IN_GODOWN");
        }

        $newOutward = floatval($row["OUTWARD_STOCK"]) + $qty;
        $newClosing = $currentClosing - $qty;
        $price = floatval($row["PRICE_WITHOUT_TAX_SU"]);
        $cost = floatval($row["COST_WITHOUT_TAX_SU"]);

        $updateStmt = $pdo->prepare("UPDATE " . tableName::T_INVENTORY_STOCK_PRICE . " 
                                     SET OUTWARD_STOCK = ?, OUTWARD_VALUE = ?, CLOSING_STOCK = ?, CLOSING_VALUE = ?, 
                                         UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
        $updateStmt->execute([
            $newOutward,
            $newOutward * $price,
            $newClosing,
            $newClosing * $cost,
            Dates::get_current_millis(),
            $this->userId,
            intval($pricingId)
        ]);

        return true;
    }

    /**
     * Row-locked safe stock addition for Purchases, Returns, Inward Transfers.
     */
    public function addStock($pricingId, $qty, $unitCost = 0, $pdo = null) {
        $qty = floatval($qty);
        $unitCost = floatval($unitCost);
        if ($qty <= 0) {
            return true;
        }

        $pdo = $this->getPdo($pdo);

        $stmt = $pdo->prepare("SELECT ID, CLOSING_STOCK, INWARD_STOCK, COST_WITHOUT_TAX_SU, PRICE_WITHOUT_TAX_SU 
                               FROM " . tableName::T_INVENTORY_STOCK_PRICE . " WHERE ID = ? FOR UPDATE");
        $stmt->execute([intval($pricingId)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new Exception("STOCK_RECORD_NOT_FOUND_FOR_PRICING_" . $pricingId);
        }

        $newInward = floatval($row["INWARD_STOCK"]) + $qty;
        $newClosing = floatval($row["CLOSING_STOCK"]) + $qty;
        $effCost = ($unitCost > 0) ? $unitCost : floatval($row["COST_WITHOUT_TAX_SU"]);
        $price = floatval($row["PRICE_WITHOUT_TAX_SU"]);

        $updateStmt = $pdo->prepare("UPDATE " . tableName::T_INVENTORY_STOCK_PRICE . " 
                                     SET INWARD_STOCK = ?, INWARD_VALUE = ?, CLOSING_STOCK = ?, CLOSING_VALUE = ?, 
                                         COST_WITHOUT_TAX_SU = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
        $updateStmt->execute([
            $newInward,
            $newInward * $price,
            $newClosing,
            $newClosing * $effCost,
            $effCost,
            Dates::get_current_millis(),
            $this->userId,
            intval($pricingId)
        ]);

        return true;
    }

    /**
     * Reverts a previous stock deduction (e.g. Sale item deleted or cancelled).
     */
    public function revertStockDeduction($pricingId, $qty, $pdo = null) {
        $qty = floatval($qty);
        if ($qty <= 0) {
            return true;
        }

        $pdo = $this->getPdo($pdo);

        $stmt = $pdo->prepare("SELECT ID, CLOSING_STOCK, OUTWARD_STOCK, PRICE_WITHOUT_TAX_SU, COST_WITHOUT_TAX_SU 
                               FROM " . tableName::T_INVENTORY_STOCK_PRICE . " WHERE ID = ? FOR UPDATE");
        $stmt->execute([intval($pricingId)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return false;
        }

        $newOutward = max(0, floatval($row["OUTWARD_STOCK"]) - $qty);
        $newClosing = floatval($row["CLOSING_STOCK"]) + $qty;
        $price = floatval($row["PRICE_WITHOUT_TAX_SU"]);
        $cost = floatval($row["COST_WITHOUT_TAX_SU"]);

        $updateStmt = $pdo->prepare("UPDATE " . tableName::T_INVENTORY_STOCK_PRICE . " 
                                     SET OUTWARD_STOCK = ?, OUTWARD_VALUE = ?, CLOSING_STOCK = ?, CLOSING_VALUE = ?, 
                                         UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
        $updateStmt->execute([
            $newOutward,
            $newOutward * $price,
            $newClosing,
            $newClosing * $cost,
            Dates::get_current_millis(),
            $this->userId,
            intval($pricingId)
        ]);

        return true;
    }

    /**
     * Reverts a previous stock addition (e.g. Purchase item deleted or cancelled).
     */
    public function revertStockAddition($pricingId, $qty, $pdo = null) {
        $qty = floatval($qty);
        if ($qty <= 0) {
            return true;
        }

        $pdo = $this->getPdo($pdo);

        $stmt = $pdo->prepare("SELECT ID, CLOSING_STOCK, INWARD_STOCK, COST_WITHOUT_TAX_SU, PRICE_WITHOUT_TAX_SU 
                               FROM " . tableName::T_INVENTORY_STOCK_PRICE . " WHERE ID = ? FOR UPDATE");
        $stmt->execute([intval($pricingId)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return false;
        }

        $newInward = max(0, floatval($row["INWARD_STOCK"]) - $qty);
        $newClosing = floatval($row["CLOSING_STOCK"]) - $qty;
        $price = floatval($row["PRICE_WITHOUT_TAX_SU"]);
        $cost = floatval($row["COST_WITHOUT_TAX_SU"]);

        $updateStmt = $pdo->prepare("UPDATE " . tableName::T_INVENTORY_STOCK_PRICE . " 
                                     SET INWARD_STOCK = ?, INWARD_VALUE = ?, CLOSING_STOCK = ?, CLOSING_VALUE = ?, 
                                         UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
        $updateStmt->execute([
            $newInward,
            $newInward * $price,
            $newClosing,
            $newClosing * $cost,
            Dates::get_current_millis(),
            $this->userId,
            intval($pricingId)
        ]);

        return true;
    }

    /**
     * Returns default Godown ID (Main Location = 1).
     */
    public function getDefaultGodownId($pdo = null) {
        $pdo = $this->getPdo($pdo);
        try {
            $stmt = $pdo->query("SELECT ID FROM " . tableName::T_INVENTORY_GODOWN . " WHERE IS_DEFAULT = 1 AND IS_ACTIVE = 1 LIMIT 1");
            $id = $stmt ? $stmt->fetchColumn() : null;
            return $id ? intval($id) : 1;
        } catch (\Throwable $e) {
            return 1;
        }
    }

}
