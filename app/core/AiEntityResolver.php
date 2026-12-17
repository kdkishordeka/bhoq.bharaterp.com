<?php

class AiEntityResolver {

    private $database;

    public function __construct($database) {
        $this->database = $database;
    }

    public function resolveLedger($question) {
        $term = $this->extractEntityText($question, "ledger");
        if ($term === "") {
            return NULL;
        }

        return $this->resolveLedgerTerm($term);
    }

    public function resolveLedgerTerm($term) {
        $term = $this->cleanEntityText($term, "ledger");
        if ($term === "") {
            return NULL;
        }

        $pdo = new DbCompanyLoader($this->database);
        $like = "%" . $term . "%";
        $prefix = $term . "%";
        $digits = $this->digitsOnly($term);

        if ($digits === "") {
            $sql = "SELECT ID, UUID, LEDGER_NAME, LEDGER_ALIAS, CHILD_GROUP_NAME, PHONE_NO, GSTN, BALANCE,
                           CASE
                               WHEN LEDGER_NAME = ? THEN 100
                               WHEN LEDGER_ALIAS = ? THEN 95
                               WHEN GSTN = ? THEN 90
                               WHEN LEDGER_NAME LIKE ? THEN 80
                               WHEN LEDGER_ALIAS LIKE ? THEN 75
                               WHEN LEDGER_NAME LIKE ? THEN 50
                               WHEN LEDGER_ALIAS LIKE ? THEN 45
                               ELSE 10
                           END AS AI_MATCH_SCORE
                    FROM " . tableName::V_LEDGER_LIST . "
                    WHERE (LEDGER_NAME LIKE ? OR LEDGER_ALIAS LIKE ? OR GSTN LIKE ?)
                    ORDER BY AI_MATCH_SCORE DESC, LEDGER_NAME ASC
                    LIMIT 5";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array($term, $term, $term, $prefix, $prefix, $like, $like, $like, $like, $like));
            return $this->bestRow($stmt->fetchAll(PDO::FETCH_ASSOC), $term);
        }

        $sql = "SELECT ID, UUID, LEDGER_NAME, LEDGER_ALIAS, CHILD_GROUP_NAME, PHONE_NO, GSTN, BALANCE,
                       CASE
                           WHEN LEDGER_NAME = ? THEN 100
                           WHEN LEDGER_ALIAS = ? THEN 95
                           WHEN PHONE_NO = ? THEN 92
                           WHEN GSTN = ? THEN 90
                           WHEN LEDGER_NAME LIKE ? THEN 80
                           WHEN LEDGER_ALIAS LIKE ? THEN 75
                           WHEN PHONE_NO LIKE ? THEN 70
                           WHEN LEDGER_NAME LIKE ? THEN 50
                           WHEN LEDGER_ALIAS LIKE ? THEN 45
                           ELSE 10
                       END AS AI_MATCH_SCORE
                FROM " . tableName::V_LEDGER_LIST . "
                WHERE (LEDGER_NAME LIKE ? OR LEDGER_ALIAS LIKE ? OR PHONE_NO LIKE ? OR GSTN LIKE ?)
                ORDER BY AI_MATCH_SCORE DESC, LEDGER_NAME ASC
                LIMIT 5";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($term, $term, $digits, $term, $prefix, $prefix, "%" . $digits . "%", $like, $like, $like, $like, "%" . $digits . "%", $like));
        return $this->bestRow($stmt->fetchAll(PDO::FETCH_ASSOC), $term);
    }

    public function resolveItem($question) {
        $term = $this->extractEntityText($question, "item");
        if ($term === "") {
            return NULL;
        }

        $pdo = new DbCompanyLoader($this->database);
        $like = "%" . $term . "%";
        $prefix = $term . "%";

        $sql = "SELECT ID, INV_ID, ITEM_CODE, SHORT_CODE, ITEM_NAME, UNIT, CLOSING_STOCK, CLOSING_VALUE,
                       CASE
                           WHEN ITEM_CODE = ? THEN 100
                           WHEN SHORT_CODE = ? THEN 98
                           WHEN ITEM_NAME = ? THEN 96
                           WHEN ITEM_CODE LIKE ? THEN 88
                           WHEN SHORT_CODE LIKE ? THEN 86
                           WHEN ITEM_NAME LIKE ? THEN 80
                           WHEN ITEM_NAME LIKE ? THEN 50
                           ELSE 10
                       END AS AI_MATCH_SCORE
                FROM " . tableName::V_INVENTORY_MASTER . "
                WHERE (ITEM_NAME LIKE ? OR ITEM_CODE LIKE ? OR SHORT_CODE LIKE ?)
                ORDER BY AI_MATCH_SCORE DESC, ITEM_NAME ASC
                LIMIT 5";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($term, $term, $term, $prefix, $prefix, $prefix, $like, $like, $like, $like));
        return $this->bestRow($stmt->fetchAll(PDO::FETCH_ASSOC), $term);
    }

    public function resolveInvoice($question) {
        $term = $this->extractEntityText($question, "invoice");
        if ($term === "") {
            return NULL;
        }

        $pdo = new DbCompanyLoader($this->database);
        $like = "%" . $term . "%";
        $prefix = $term . "%";

        $sql = "SELECT ID, UUID, VCH_NO, VCH_TYPE, LEDGER_ID, LEDGER_NAME, LONGDATE, GRAND_TOTAL, OUTSTANDING_BALANCE,
                       CASE
                           WHEN VCH_NO = ? THEN 100
                           WHEN UUID = ? THEN 95
                           WHEN VCH_NO LIKE ? THEN 85
                           WHEN LEDGER_NAME LIKE ? THEN 45
                           ELSE 10
                       END AS AI_MATCH_SCORE
                FROM " . tableName::T_INV_VOUCHER_MASTER . "
                WHERE IS_ACTIVE = 1
                  AND (VCH_NO LIKE ? OR UUID = ? OR LEDGER_NAME LIKE ?)
                ORDER BY AI_MATCH_SCORE DESC, LONGDATE DESC, ID DESC
                LIMIT 5";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($term, $term, $prefix, $like, $like, $term, $like));
        return $this->bestRow($stmt->fetchAll(PDO::FETCH_ASSOC), $term);
    }

    public function resolveRoom($question) {
        $term = $this->extractEntityText($question, "room");
        if ($term === "") {
            return NULL;
        }

        $pdo = new DbCompanyLoader($this->database);
        if (!$pdo->tableExists(tableName::T_HOTEL_ROOMS)) {
            return NULL;
        }

        $like = "%" . $term . "%";
        $prefix = $term . "%";
        $sql = "SELECT ID, ROOM_NUMBER, ROOM_NAME, ROOM_ALIAS, TYPE, CATEGORY, FLOOR, STATUS,
                       CASE
                           WHEN ROOM_NUMBER = ? THEN 100
                           WHEN ROOM_ALIAS = ? THEN 90
                           WHEN ROOM_NUMBER LIKE ? THEN 80
                           WHEN ROOM_NAME LIKE ? THEN 60
                           ELSE 10
                       END AS AI_MATCH_SCORE
                FROM " . tableName::T_HOTEL_ROOMS . "
                WHERE IS_ACTIVE = 1
                  AND (ROOM_NUMBER LIKE ? OR ROOM_NAME LIKE ? OR ROOM_ALIAS LIKE ?)
                ORDER BY AI_MATCH_SCORE DESC, ROOM_NUMBER ASC
                LIMIT 5";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($term, $term, $prefix, $like, $like, $like, $like));
        return $this->bestRow($stmt->fetchAll(PDO::FETCH_ASSOC), $term);
    }

    public function resolveEmployee($question) {
        $term = $this->extractEntityText($question, "employee");
        if ($term === "") {
            return NULL;
        }

        $pdo = new DbCompanyLoader($this->database);
        if (!$pdo->tableExists(tableName::T_HR_EMPLOYEES)) {
            return NULL;
        }

        $like = "%" . $term . "%";
        $prefix = $term . "%";
        $digits = $this->digitsOnly($term);
        $sql = "SELECT ID, EMP_CODE, EMP_NAME, PHONE, EMAIL, STATUS,
                       CASE
                           WHEN EMP_CODE = ? THEN 100
                           WHEN EMP_NAME = ? THEN 95
                           WHEN PHONE = ? THEN 90
                           WHEN EMP_CODE LIKE ? THEN 82
                           WHEN EMP_NAME LIKE ? THEN 75
                           WHEN PHONE LIKE ? THEN 65
                           ELSE 10
                       END AS AI_MATCH_SCORE
                FROM " . tableName::T_HR_EMPLOYEES . "
                WHERE IS_ACTIVE = 1
                  AND (EMP_CODE LIKE ? OR EMP_NAME LIKE ? OR PHONE LIKE ? OR EMAIL LIKE ?)
                ORDER BY AI_MATCH_SCORE DESC, EMP_NAME ASC
                LIMIT 5";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($term, $term, $digits, $prefix, $prefix, "%" . $digits . "%", $like, $like, "%" . $digits . "%", $like));
        return $this->bestRow($stmt->fetchAll(PDO::FETCH_ASSOC), $term);
    }

    public function extractEntityText($question, $type = "") {
        if (preg_match('/"([^"]+)"/', $question, $m)) {
            return $this->cleanEntityText($m[1], $type);
        }
        if (preg_match("/'([^']+)'/", $question, $m)) {
            return $this->cleanEntityText($m[1], $type);
        }

        $q = trim($question);
        $patterns = $this->patterns($type);
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $q, $m)) {
                return $this->cleanEntityText($m[1], $type);
            }
        }

        $digits = $this->digitsOnly($q);
        if ($digits !== "" && strlen($digits) >= 6) {
            return $digits;
        }

        return "";
    }

    public function cleanEntityText($text, $type = "") {
        $text = trim($text);
        $text = preg_replace('/\b(today|yesterday|tomorrow|this month|this week|last 7 days|last month|show|dikhao|please|details?|summary|status)\b/i', ' ', $text);
        $text = preg_replace('/\b(ledger|statement|stock|movement|item|product|invoice|bill|voucher|number|no|room|employee|staff|of|for|ka|ki|ke)\b/i', ' ', $text);
        $text = preg_replace('/[#:,]/', ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }

    private function patterns($type) {
        if ($type === "ledger") {
            return array(
                '/(?:ledger|statement)\s+(?:of|for)\s+(.+)$/i',
                '/(.+?)\s+ka\s+ledger/i',
                '/(?:customer|supplier|party)\s+(.+)$/i',
                '/(?:of|for)\s+(.+)$/i'
            );
        }

        if ($type === "item") {
            return array(
                '/(?:stock movement|item movement|movement)\s+(?:of|for)\s+(.+)$/i',
                '/(?:item|product|barcode)\s+(?:of|for)?\s*(.+)$/i',
                '/(?:of|for)\s+(.+)$/i'
            );
        }

        if ($type === "invoice") {
            return array(
                '/(?:invoice|bill|voucher)\s*(?:no|number|#)?\s+(.+)$/i',
                '/(?:details?|status)\s+(?:of|for)\s+(?:invoice|bill|voucher)?\s*(.+)$/i',
                '/(?:of|for)\s+(.+)$/i'
            );
        }

        if ($type === "room") {
            return array(
                '/(?:room)\s*(?:no|number|#)?\s+(.+)$/i',
                '/(?:status|booking)\s+(?:of|for)\s+room\s+(.+)$/i'
            );
        }

        if ($type === "employee") {
            return array(
                '/(?:employee|staff)\s+(?:of|for)?\s*(.+)$/i',
                '/(?:attendance|salary|leave)\s+(?:of|for)\s+(.+)$/i'
            );
        }

        return array('/(?:of|for)\s+(.+)$/i');
    }

    private function bestRow($rows, $term) {
        if (!is_array($rows) || count($rows) === 0) {
            return NULL;
        }

        $row = $rows[0];
        $row["AI_MATCH_TERM"] = $term;
        $row["AI_MATCH_COUNT"] = count($rows);
        if (count($rows) > 1) {
            $row["AI_ALT_MATCHES"] = array_slice($rows, 1, 4);
        }
        return $row;
    }

    /**
     * Resolve Supplier / Vendor for Purchase Invoices with high precision
     */
    public function resolveSupplierWithScore($name, $gstin = '', $phone = '') {
        $gstin = strtoupper(trim((string)$gstin));
        $name = trim((string)$name);
        $phone = $this->digitsOnly(trim((string)$phone));

        $pdo = new DbCompanyLoader($this->database);

        // 1. Exact GSTIN match (Confidence 100)
        if ($gstin !== "" && preg_match('/^[0-9]{2}[A-Z0-9]{13}$/', $gstin)) {
            $sql = "SELECT ID, UUID, LEDGER_NAME, LEDGER_ALIAS, CHILD_GROUP_NAME, PHONE_NO, GSTN, STATE_CODE, ADDRESS, BALANCE 
                    FROM " . tableName::V_LEDGER_LIST . " 
                    WHERE UPPER(GSTN) = ? LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$gstin]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return [
                    "MATCHED" => true,
                    "LEDGER" => $row,
                    "SCORE" => 100,
                    "MATCH_TYPE" => "GSTIN",
                    "MATCH_TEXT" => "Exact GSTIN matched (" . $gstin . ")"
                ];
            }
        }

        // 2. Exact Phone Match (Confidence 95)
        if ($phone !== "" && strlen($phone) >= 10) {
            $sql = "SELECT ID, UUID, LEDGER_NAME, LEDGER_ALIAS, CHILD_GROUP_NAME, PHONE_NO, GSTN, STATE_CODE, ADDRESS, BALANCE 
                    FROM " . tableName::V_LEDGER_LIST . " 
                    WHERE (PHONE_NO LIKE ? OR PHONE_NO = ?) LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(["%" . substr($phone, -10), $phone]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return [
                    "MATCHED" => true,
                    "LEDGER" => $row,
                    "SCORE" => 95,
                    "MATCH_TYPE" => "PHONE",
                    "MATCH_TEXT" => "Phone number matched"
                ];
            }
        }

        // 3. Exact Name Match (Confidence 90)
        if ($name !== "") {
            $sql = "SELECT ID, UUID, LEDGER_NAME, LEDGER_ALIAS, CHILD_GROUP_NAME, PHONE_NO, GSTN, STATE_CODE, ADDRESS, BALANCE 
                    FROM " . tableName::V_LEDGER_LIST . " 
                    WHERE (LOWER(LEDGER_NAME) = LOWER(?) OR LOWER(LEDGER_ALIAS) = LOWER(?)) LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $name]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return [
                    "MATCHED" => true,
                    "LEDGER" => $row,
                    "SCORE" => 90,
                    "MATCH_TYPE" => "EXACT_NAME",
                    "MATCH_TEXT" => "Exact ledger name matched"
                ];
            }

            // 4. Fuzzy Name Match (Confidence 50-85)
            $cleanTerm = $this->cleanEntityText($name, "ledger");
            if ($cleanTerm !== "") {
                $sql = "SELECT ID, UUID, LEDGER_NAME, LEDGER_ALIAS, CHILD_GROUP_NAME, PHONE_NO, GSTN, STATE_CODE, ADDRESS, BALANCE,
                               CASE 
                                   WHEN LEDGER_NAME LIKE ? THEN 85
                                   WHEN LEDGER_ALIAS LIKE ? THEN 80
                                   WHEN LEDGER_NAME LIKE ? THEN 65
                                   ELSE 50
                               END AS AI_MATCH_SCORE
                        FROM " . tableName::V_LEDGER_LIST . "
                        WHERE (LEDGER_NAME LIKE ? OR LEDGER_ALIAS LIKE ?)
                        ORDER BY AI_MATCH_SCORE DESC, LEDGER_NAME ASC LIMIT 3";
                $stmt = $pdo->prepare($sql);
                $prefix = $cleanTerm . "%";
                $like = "%" . $cleanTerm . "%";
                $stmt->execute([$prefix, $prefix, $like, $like, $like]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (count($rows) > 0) {
                    return [
                        "MATCHED" => true,
                        "LEDGER" => $rows[0],
                        "SCORE" => intval($rows[0]["AI_MATCH_SCORE"]),
                        "MATCH_TYPE" => "FUZZY_NAME",
                        "MATCH_TEXT" => "Fuzzy matched (" . $rows[0]["AI_MATCH_SCORE"] . "%)",
                        "ALTERNATIVES" => array_slice($rows, 1)
                    ];
                }
            }
        }

        return [
            "MATCHED" => false,
            "LEDGER" => null,
            "SCORE" => 0,
            "MATCH_TYPE" => "NONE",
            "MATCH_TEXT" => "New Supplier (No existing ledger found)"
        ];
    }

    /**
     * Resolve Invoice Line Item against ERP Inventory with Self-Learning Mapping
     */
    public function resolveItemWithScore($vendorItemName, $itemCode = '', $hsnCode = '', $vendorLedgerId = 0) {
        $vendorItemName = trim((string)$vendorItemName);
        $itemCode = trim((string)$itemCode);
        $hsnCode = trim((string)$hsnCode);
        $vendorLedgerId = intval($vendorLedgerId);

        $pdo = new DbCompanyLoader($this->database);

        // 1. Check Self-Learning ITEM_VENDOR_MAPPING table
        if ($vendorLedgerId > 0 && $vendorItemName !== "") {
            $this->ensureVendorMappingTableExists();
            try {
                $sql = "SELECT m.INVENTORY_ITEM_ID, v.* 
                        FROM " . tableName::ITEM_VENDOR_MAPPING . " m
                        JOIN " . tableName::V_INVENTORY_MASTER . " v ON m.INVENTORY_ITEM_ID = v.ID
                        WHERE m.VENDOR_LEDGER_ID = ? AND LOWER(m.VENDOR_ITEM_NAME) = LOWER(?) AND m.IS_ACTIVE = 1
                        LIMIT 1";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$vendorLedgerId, $vendorItemName]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    return [
                        "MATCHED" => true,
                        "ITEM" => $row,
                        "SCORE" => 100,
                        "MATCH_TYPE" => "MAPPED_LEARNED",
                        "MATCH_TEXT" => "Learned Vendor Mapping (100%)",
                        "IS_NEW" => false
                    ];
                }
            } catch (Exception $e) {
                // Ignore table query error and proceed to master search
            }
        }

        // 2. Barcode or Item Code Exact Match (Confidence 98)
        // Guard against invoice row serial numbers (e.g. 1, 2, 3...) being treated as barcodes/SKUs
        $isLineSerial = (ctype_digit($itemCode) && intval($itemCode) >= 1 && intval($itemCode) <= 99 && strlen($itemCode) <= 2);
        if ($itemCode !== "" && !$isLineSerial) {
            $sql = "SELECT * FROM " . tableName::V_INVENTORY_MASTER . " 
                    WHERE (ITEM_CODE = ? OR SHORT_CODE = ?) LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$itemCode, $itemCode]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return [
                    "MATCHED" => true,
                    "ITEM" => $row,
                    "SCORE" => 98,
                    "MATCH_TYPE" => "CODE_MATCH",
                    "MATCH_TEXT" => "Item Code / Barcode Matched",
                    "IS_NEW" => false
                ];
            }
        }

        // 3. Exact Item Name Match (Confidence 95)
        if ($vendorItemName !== "") {
            $sql = "SELECT * FROM " . tableName::V_INVENTORY_MASTER . " 
                    WHERE LOWER(ITEM_NAME) = LOWER(?) LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$vendorItemName]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return [
                    "MATCHED" => true,
                    "ITEM" => $row,
                    "SCORE" => 95,
                    "MATCH_TYPE" => "EXACT_NAME",
                    "MATCH_TEXT" => "Exact Item Name Matched",
                    "IS_NEW" => false
                ];
            }

            // 4. Clean Token & HSN Fuzzy Match
            $cleanName = preg_replace('/[^\w\s]/', ' ', $vendorItemName);
            $words = array_filter(explode(' ', $cleanName), function($w) { return strlen($w) >= 3; });
            $firstWord = reset($words);

            if ($firstWord) {
                $sql = "SELECT ID, INV_ID, ITEM_CODE, SHORT_CODE, ITEM_NAME, UNIT, HSN_CODE, PRICE_WITHOUT_TAX, MRP, CLOSING_STOCK,
                               CASE 
                                   WHEN ITEM_NAME LIKE ? THEN 85
                                   WHEN ITEM_NAME LIKE ? THEN 70
                                   WHEN HSN_CODE = ? AND HSN_CODE != '' THEN 65
                                   ELSE 50
                               END AS AI_MATCH_SCORE
                        FROM " . tableName::V_INVENTORY_MASTER . "
                        WHERE (ITEM_NAME LIKE ? OR (HSN_CODE = ? AND HSN_CODE != ''))
                        ORDER BY AI_MATCH_SCORE DESC, ITEM_NAME ASC LIMIT 4";
                $stmt = $pdo->prepare($sql);
                $prefix = $firstWord . "%";
                $like = "%" . $firstWord . "%";
                $stmt->execute([$prefix, $like, $hsnCode, $like, $hsnCode]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (count($rows) > 0 && intval($rows[0]["AI_MATCH_SCORE"]) >= 65) {
                    return [
                        "MATCHED" => true,
                        "ITEM" => $rows[0],
                        "SCORE" => intval($rows[0]["AI_MATCH_SCORE"]),
                        "MATCH_TYPE" => "FUZZY",
                        "MATCH_TEXT" => "Suggested Match (" . $rows[0]["AI_MATCH_SCORE"] . "%)",
                        "IS_NEW" => false,
                        "ALTERNATIVES" => array_slice($rows, 1)
                    ];
                }
            }
        }

        // 5. New Item
        return [
            "MATCHED" => false,
            "ITEM" => null,
            "SCORE" => 0,
            "MATCH_TYPE" => "NEW",
            "MATCH_TEXT" => "New Product (Will create in inventory)",
            "IS_NEW" => true
        ];
    }

    /**
     * Store accountant mapping so future bills learn automatically
     */
    public function saveVendorItemMapping($vendorLedgerId, $vendorItemName, $inventoryItemId, $hsnCode = '') {
        $vendorLedgerId = intval($vendorLedgerId);
        $inventoryItemId = intval($inventoryItemId);
        $vendorItemName = trim((string)$vendorItemName);

        if ($vendorLedgerId <= 0 || $inventoryItemId <= 0 || $vendorItemName === "") {
            return false;
        }

        $this->ensureVendorMappingTableExists();
        $pdo = new DbCompanyLoader($this->database);

        try {
            $checkSql = "SELECT ID FROM " . tableName::ITEM_VENDOR_MAPPING . " 
                         WHERE VENDOR_LEDGER_ID = ? AND LOWER(VENDOR_ITEM_NAME) = LOWER(?) LIMIT 1";
            $stmt = $pdo->prepare($checkSql);
            $stmt->execute([$vendorLedgerId, $vendorItemName]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            $save = new DbCompanySave($this->database);
            $mappingData = [
                "VENDOR_LEDGER_ID" => $vendorLedgerId,
                "VENDOR_ITEM_NAME" => $vendorItemName,
                "INVENTORY_ITEM_ID" => $inventoryItemId,
                "HSN_CODE" => $hsnCode,
                "CONFIDENCE" => 100,
                "UPDATE_ON" => time(),
                "IS_ACTIVE" => 1
            ];

            if ($existing && isset($existing["ID"])) {
                return $save->set_table(tableName::ITEM_VENDOR_MAPPING)->set_columns($mappingData)->update(["ID" => $existing["ID"]]);
            } else {
                $mappingData["CREATE_ON"] = time();
                $mappingData["CREATE_BY"] = 1;
                return $save->set_table(tableName::ITEM_VENDOR_MAPPING)->set_columns($mappingData)->insert();
            }
        } catch (Exception $e) {
            return false;
        }
    }

    private function ensureVendorMappingTableExists() {
        try {
            $pdo = new DbCompanyLoader($this->database);
            $sql = "CREATE TABLE IF NOT EXISTS `" . tableName::ITEM_VENDOR_MAPPING . "` (
                `ID` BIGINT(20) NOT NULL AUTO_INCREMENT,
                `UUID` VARCHAR(64) DEFAULT NULL,
                `VENDOR_LEDGER_ID` BIGINT(20) NOT NULL DEFAULT 0,
                `VENDOR_ITEM_NAME` VARCHAR(255) NOT NULL DEFAULT '',
                `INVENTORY_ITEM_ID` BIGINT(20) NOT NULL DEFAULT 0,
                `HSN_CODE` VARCHAR(20) DEFAULT '',
                `CONFIDENCE` INT(11) DEFAULT 100,
                `CREATE_BY` BIGINT(20) NOT NULL DEFAULT 0,
                `CREATE_ON` BIGINT(20) DEFAULT 0,
                `UPDATE_ON` BIGINT(20) DEFAULT 0,
                `UPDATE_BY` BIGINT(20) NOT NULL DEFAULT 0,
                `IS_ACTIVE` INT(2) NOT NULL DEFAULT 1,
                PRIMARY KEY (`ID`),
                KEY `idx_vendor_item` (`VENDOR_LEDGER_ID`, `VENDOR_ITEM_NAME`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
        } catch (Exception $e) {
        }
    }

    private function digitsOnly($text) {
        return preg_replace('/\D+/', '', $text);
    }
}

?>
