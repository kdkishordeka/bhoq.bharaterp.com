<?php

/**
 * Explicit RMS migration runner. Normal RMS requests never run migrations;
 * the protected database-migration stream may invoke this runner explicitly.
 */
class RmsMigrations {

    const CURRENT_VERSION = 13;
    const OPERATIONS_VERSION = 5;
    const REFUND_ACCOUNTING_VERSION = 9;
    const MENU_CATALOG_VERSION = 12;

    public static function isApplied($database, $version) {
        try {
            $version = intval($version);
            if ($version <= 0) {
                return true;
            }
            $migrator = new TableMigrator($database);
            if (!$migrator->tableExists(tableName::RMS_SCHEMA_MIGRATIONS)) {
                return false;
            }
            $stmt = $migrator->pdo()->prepare(
                    "SELECT DISTINCT VERSION_NO FROM " . tableName::RMS_SCHEMA_MIGRATIONS . "
                     WHERE VERSION_NO BETWEEN 1 AND ? AND IS_ACTIVE = 1"
            );
            $stmt->execute(array($version));
            $versions = array();
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $appliedVersion) {
                $versions[intval($appliedVersion)] = true;
            }
            return self::hasCompleteVersionSequence($versions, $version);
        } catch (Exception $exception) {
            return false;
        } catch (Throwable $exception) {
            return false;
        }
    }

    public static function hasCompleteVersionSequence($versions, $targetVersion) {
        $targetVersion = intval($targetVersion);
        if ($targetVersion <= 0) {
            return true;
        }
        $versionMap = array();
        $versions = is_array($versions) ? $versions : array();
        $keys = array_keys($versions);
        $isList = count($keys) > 0 && $keys === range(0, count($keys) - 1);
        foreach ($versions as $key => $value) {
            $version = $isList ? intval($value) : intval($key);
            if ($version > 0) {
                $versionMap[$version] = true;
            }
        }
        for ($version = 1; $version <= $targetVersion; $version++) {
            if (!isset($versionMap[$version])) {
                return false;
            }
        }
        return true;
    }

    public static function requireVersion($database, $version = self::CURRENT_VERSION) {
        if (!self::isApplied($database, intval($version))) {
            throw new RuntimeException("RMS_MIGRATION_REQUIRED");
        }
        return true;
    }

    public static function apply($database, $targetVersion = null) {
        $targetVersion = $targetVersion === null ? self::CURRENT_VERSION : intval($targetVersion);
        $targetVersion = min(self::CURRENT_VERSION, max(0, $targetVersion));
        $migrator = new TableMigrator($database);
        self::ensureMigrationTable($migrator);

        $applied = self::appliedVersions($migrator->pdo());
        $results = array();
        for ($version = 1; $version <= $targetVersion; $version++) {
            if (isset($applied[$version])) {
                $status = $version === self::MENU_CATALOG_VERSION && self::repairMenuVoucherColumns($migrator) > 0 ? "REPAIRED" : "SKIPPED";
                $results[] = array("VERSION" => $version, "STATUS" => $status, "NAME" => self::migrationName($version));
                continue;
            }

            self::applyVersion($migrator, $version);
            $stmt = $migrator->pdo()->prepare("INSERT INTO " . tableName::RMS_SCHEMA_MIGRATIONS . " (VERSION_NO, MIGRATION_KEY, APPLIED_ON, APPLIED_BY, IS_ACTIVE) VALUES (?, ?, ?, ?, 1)");
            $stmt->execute(array($version, self::migrationName($version), time(), self::actorId()));
            $results[] = array("VERSION" => $version, "STATUS" => "APPLIED", "NAME" => self::migrationName($version));
        }

        return array("CURRENT_VERSION" => self::CURRENT_VERSION, "TARGET_VERSION" => $targetVersion, "RESULTS" => $results);
    }

    public static function status($database) {
        $migrator = new TableMigrator($database);
        if (!$migrator->tableExists(tableName::RMS_SCHEMA_MIGRATIONS)) {
            return array("CURRENT_VERSION" => 0, "MIGRATIONS_TABLE" => "MISSING", "COMPLETE_SEQUENCE" => false, "APPLIED" => array());
        }
        $applied = self::appliedVersions($migrator->pdo());
        $current = count($applied) > 0 ? max(array_keys($applied)) : 0;
        return array(
            "CURRENT_VERSION" => $current,
            "MIGRATIONS_TABLE" => "READY",
            "COMPLETE_SEQUENCE" => self::hasCompleteVersionSequence($applied, self::CURRENT_VERSION),
            "TARGET_VERSION" => self::CURRENT_VERSION,
            "APPLIED" => $applied
        );
    }

    private static function ensureMigrationTable($migrator) {
        if (!$migrator->tableExists(tableName::RMS_SCHEMA_MIGRATIONS)) {
            $migrator->createTable(tableName::RMS_SCHEMA_MIGRATIONS, TableColumns::rmsSchemaMigrationsColumns);
        }
        $migrator->syncColumns(tableName::RMS_SCHEMA_MIGRATIONS, TableColumns::rmsSchemaMigrationsColumns);
        $migrator->addUniqueIndex(tableName::RMS_SCHEMA_MIGRATIONS, "UX_RMS_SCHEMA_MIGRATIONS_VERSION", "`VERSION_NO`");
    }

    private static function appliedVersions($pdo) {
        $stmt = $pdo->query("SELECT VERSION_NO FROM " . tableName::RMS_SCHEMA_MIGRATIONS . " WHERE IS_ACTIVE = 1");
        $versions = array();
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $version) {
            $versions[intval($version)] = true;
        }
        return $versions;
    }

    private static function repairMenuVoucherColumns($migrator) {
        $menuColumns = array_flip(array("RMS_MENU_ID", "RMS_MENU_NAME", "RMS_MENU_ITEM_ID", "RMS_MENU_SECTION_ID", "RMS_MENU_ITEM_NAME", "RMS_MENU_PRICE"));
        $voucherTables = array(
            tableName::INV_VOUCHER_MASTER_ORDER => TableColumns::invVoucherMasterOrderColumns,
            tableName::INV_VOUCHER_ITEM_ORDER => TableColumns::invVoucherItemOrderColumns,
            tableName::T_INV_VOUCHER_MASTER => TableColumns::invVoucherMasterColumns,
            tableName::T_INV_VOUCHER_ITEM => TableColumns::invVoucherItemColumns
        );
        $added = 0;
        foreach ($voucherTables as $table => $columns) {
            if ($migrator->tableExists($table)) {
                $added += $migrator->syncColumns($table, array_intersect_key($columns, $menuColumns));
            }
        }
        return $added;
    }

    private static function repairOrderMasterInsertSchema($migrator) {
        $table = tableName::INV_VOUCHER_MASTER_ORDER;
        if (!$migrator->tableExists($table)) {
            return;
        }

        $pdo = $migrator->pdo();
        $columns = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        $columns = array_change_key_case(array_column($columns, null, "Field"), CASE_UPPER);
        $id = isset($columns["ID"]) ? $columns["ID"] : null;
        if (!$id || !preg_match('/^(?:tinyint|smallint|mediumint|int|bigint)(?:\(\d+\))?(?: unsigned)?$/i', $id["Type"])) {
            throw new RuntimeException("Cannot repair $table without an integer ID column.");
        }

        $primary = $pdo->query("SHOW INDEX FROM `$table` WHERE Key_name = 'PRIMARY'")->fetchAll(PDO::FETCH_ASSOC);
        if ($primary && array_map('strtoupper', array_column($primary, "Column_name")) !== array("ID")) {
            throw new RuntimeException("Cannot repair $table because its primary key uses columns other than ID.");
        }

        $changes = array();
        if (!$primary) {
            $changes[] = "ADD PRIMARY KEY (`ID`)";
        }
        if (stripos($id["Extra"], "auto_increment") === false) {
            if ($pdo->query("SELECT 1 FROM `$table` WHERE `ID` IS NULL OR `ID` <= 0 LIMIT 1")->fetchColumn()) {
                throw new RuntimeException("Cannot enable generated IDs for $table while it contains nonpositive or NULL IDs.");
            }
            $changes[] = "MODIFY `ID` " . $id["Type"] . " NOT NULL AUTO_INCREMENT";
        }
        foreach (array("GODOWN_NAME", "COUNTER_NAME") as $name) {
            if (isset($columns[$name]) && $columns[$name]["Null"] === "NO" && $columns[$name]["Default"] === null) {
                $changes[] = "ALTER COLUMN `$name` SET DEFAULT ''";
            }
        }
        if (!$changes) {
            return;
        }

        $alter = "ALTER TABLE `$table` " . implode(", ", $changes);
        try {
            $pdo->exec($alter);
        } catch (PDOException $exception) {
            if (!isset($exception->errorInfo[1]) || intval($exception->errorInfo[1]) !== 1118
                    || !$pdo->query("SELECT @@SESSION.innodb_strict_mode")->fetchColumn()) {
                throw $exception;
            }

            // The repair does not widen the row. Allow the existing table definition
            // on this connection while InnoDB rebuilds it to add the primary key.
            $pdo->exec("SET SESSION innodb_strict_mode = OFF");
            try {
                $pdo->exec($alter);
            } finally {
                $pdo->exec("SET SESSION innodb_strict_mode = ON");
            }
        }
    }

    private static function applyVersion($migrator, $version) {
        if ($version === 1) {
            $tables = array(
                tableName::RMS_OPERATION_KEYS => TableColumns::rmsOperationKeysColumns,
                tableName::RMS_STATUS_EVENTS => TableColumns::rmsStatusEventsColumns,
                tableName::RMS_MANAGER_APPROVALS => TableColumns::rmsManagerApprovalsColumns,
                tableName::RMS_RESERVATIONS => TableColumns::rmsReservationsColumns,
                tableName::RMS_PRINT_JOBS => TableColumns::rmsPrintJobsColumns,
                tableName::RMS_DAY_CLOSURES => TableColumns::rmsDayClosuresColumns
            );

            foreach ($tables as $table => $columns) {
                if (!$migrator->tableExists($table)) {
                    $migrator->createTable($table, $columns);
                }
                $migrator->syncColumns($table, $columns);
            }

            $migrator->addUniqueIndex(tableName::RMS_OPERATION_KEYS, "UX_RMS_OPERATION_KEYS", "`COMPANY_ID`, `OPERATION_UUID`, `ENDPOINT`");
            $migrator->addIndex(tableName::RMS_OPERATION_KEYS, "IX_RMS_OPERATION_KEYS_EXPIRES", "`EXPIRES_ON`, `IS_ACTIVE`");
            $migrator->addIndex(tableName::RMS_STATUS_EVENTS, "IX_RMS_STATUS_EVENTS_ENTITY", "`ENTITY_TYPE`, `ENTITY_ID`, `CREATE_ON`");
            $migrator->addIndex(tableName::RMS_RESERVATIONS, "IX_RMS_RESERVATIONS_TABLE_TIME", "`TABLE_ID`, `RESERVATION_TIME`, `STATUS`");
            $migrator->addIndex(tableName::RMS_PRINT_JOBS, "IX_RMS_PRINT_JOBS_STATUS", "`STATUS`, `NEXT_ATTEMPT_ON`");
            $migrator->addUniqueIndex(tableName::RMS_DAY_CLOSURES, "UX_RMS_DAY_CLOSURES_DATE", "`CLOSE_DATE`");
            return;
        }

        if ($version === 2) {
            $table = tableName::RMS_PUBLIC_RATE_LIMITS;
            if (!$migrator->tableExists($table)) {
                $migrator->createTable($table, TableColumns::rmsPublicRateLimitsColumns);
            }
            $migrator->syncColumns($table, TableColumns::rmsPublicRateLimitsColumns);
            $migrator->addUniqueIndex($table, "UX_RMS_PUBLIC_RATE_LIMITS_WINDOW", "`SCOPE`, `KEY_HASH`, `WINDOW_START`");
            $migrator->addIndex($table, "IX_RMS_PUBLIC_RATE_LIMITS_EXPIRE", "`WINDOW_START`, `LAST_SEEN_ON`");
            return;
        }

        if ($version === 3) {
            $tables = array(
                tableName::PRODUCTION_BOM_MASTER => TableColumns::productionBomMasterColumns,
                tableName::PRODUCTION_BOM_ITEMS => TableColumns::productionBomItemsColumns,
                tableName::T_RMS_RECIPE_STOCK_MOVEMENTS => TableColumns::rmsRecipeStockMovementsColumns,
                tableName::T_COUPONS => TableColumns::couponsColumns,
                tableName::T_COUPON_USAGE => TableColumns::couponUsageColumns
            );

            foreach ($tables as $table => $columns) {
                if (!$migrator->tableExists($table)) {
                    $migrator->createTable($table, $columns);
                }
                $migrator->syncColumns($table, $columns);
            }

            $migrator->addIndex(tableName::T_RMS_RECIPE_STOCK_MOVEMENTS, "IX_RMS_RECIPE_MOVEMENTS_SALE", "`SALE_MASTER_ID`, `DIRECTION`, `IS_ACTIVE`, `IS_REVERSED`");
            $migrator->addIndex(tableName::T_RMS_RECIPE_STOCK_MOVEMENTS, "IX_RMS_RECIPE_MOVEMENTS_STOCK", "`STOCK_PRICE_ID`, `IS_REVERSED`, `IS_ACTIVE`");
            $migrator->addIndex(tableName::T_COUPON_USAGE, "IX_RMS_COUPON_USAGE_COUPON", "`COUPON_ID`, `STATUS`");
            $migrator->addIndex(tableName::T_COUPON_USAGE, "IX_RMS_COUPON_USAGE_CLIENT", "`CLIENT_ID`, `STATUS`");
            $migrator->addIndex(tableName::T_COUPON_USAGE, "IX_RMS_COUPON_USAGE_INVOICE", "`INVOICE_ID`, `STATUS`");
            return;
        }

        if ($version === 4) {
            $table = tableName::RMS_DOCUMENT_SEQUENCES;
            if (!$migrator->tableExists($table)) {
                $migrator->createTable($table, TableColumns::rmsDocumentSequencesColumns);
            }
            $migrator->syncColumns($table, TableColumns::rmsDocumentSequencesColumns);
            $migrator->addUniqueIndex($table, "UX_RMS_DOCUMENT_SEQUENCES_KEY", "`FYEAR`, `VCH_GROUP`");
            $migrator->addIndex($table, "IX_RMS_DOCUMENT_SEQUENCES_ACTIVE", "`IS_ACTIVE`, `FYEAR`");
            return;
        }

        if ($version === self::OPERATIONS_VERSION) {
            $tables = array(
                tableName::RMS_TABLE_CHANGE_LOGS => TableColumns::rmsTableChangeLogsColumns,
                tableName::RMS_PRINT_AUDIT => TableColumns::rmsPrintAuditColumns,
                tableName::RMS_CUSTOMER_FEEDBACK => TableColumns::rmsCustomerFeedbackColumns,
                tableName::RMS_PUBLIC_ORDER_REQUESTS => TableColumns::rmsPublicOrderRequestsColumns,
                tableName::RMS_ITEM_AVAILABILITY => TableColumns::rmsItemAvailabilityColumns,
                tableName::RMS_EXPENSES => TableColumns::rmsExpensesColumns,
                tableName::T_RMS_WASTAGE_ENTRIES => TableColumns::rmsWastageEntriesColumns,
                tableName::RMS_PAID_ADDONS => TableColumns::rmsPaidAddonsColumns,
                tableName::RMS_PRICE_RULES => TableColumns::rmsPriceRulesColumns,
                tableName::RMS_PRICING_SCHEMES => TableColumns::rmsPricingSchemesColumns,
                tableName::RMS_PRICING_SCHEME_RULES => TableColumns::rmsPricingSchemeRulesColumns,
                tableName::RMS_KITCHEN_STATIONS => TableColumns::rmsKitchenStationsColumns,
                tableName::CUSTOMER_GROUPS => TableColumns::customerGroupsColumns
            );

            foreach ($tables as $table => $columns) {
                if (!$migrator->tableExists($table)) {
                    $migrator->createTable($table, $columns);
                }
                $migrator->syncColumns($table, $columns);
            }

            $legacyTables = array(
                tableName::TABLES => TableColumns::tablesColumns,
                tableName::INV_VOUCHER_MASTER_ORDER => TableColumns::invVoucherMasterOrderColumns,
                tableName::INV_VOUCHER_ITEM_ORDER => TableColumns::invVoucherItemOrderColumns,
                tableName::T_INV_VOUCHER_MASTER => TableColumns::invVoucherMasterColumns,
                tableName::T_INV_VOUCHER_ITEM => TableColumns::invVoucherItemColumns,
                tableName::SYSTEM_SETTINGS => TableColumns::systemSettingsColumns
            );
            foreach ($legacyTables as $table => $columns) {
                if ($migrator->tableExists($table)) {
                    $migrator->syncColumns($table, $columns);
                }
            }
            if ($migrator->tableExists(tableName::TABLES)) {
                $updateOnType = strtolower(strval($migrator->getColumnType(tableName::TABLES, "UPDATE_ON")));
                if (in_array($updateOnType, array("timestamp", "datetime"), true)) {
                    $migrator->modifyColumn(tableName::TABLES, "UPDATE_ON", "BIGINT(20) DEFAULT 0");
                }
            }

            $legacyIndexes = array(
                tableName::INV_VOUCHER_MASTER_ORDER => array(
                    // Legacy installations use inconsistent definitions for
                    // VCH_STATUS. Keep these indexes on stable numeric fields
                    // so migration works across old MySQL schemas.
                    array("IX_RMS_ORDER_TABLE_STATUS", "`TABLE_ID`, `IS_ACTIVE`"),
                    array("IX_RMS_ORDER_TYPE_STATUS", "`IS_ACTIVE`, `CREATE_ON`"),
                    array("IX_RMS_ORDER_CREATED_ACTIVE", "`CREATE_ON`, `IS_ACTIVE`")
                ),
                tableName::INV_VOUCHER_ITEM_ORDER => array(
                    array("IX_RMS_ORDER_ITEM_MASTER_ACTIVE", "`MASTER_ID`, `IS_ACTIVE`"),
                    array("IX_RMS_ORDER_ITEM_KITCHEN_STATUS", "`KITCHEN_STATUS`, `IS_ACTIVE`"),
                    array("IX_RMS_ORDER_ITEM_STATION_STATUS", "`KITCHEN_STATION`, `KITCHEN_STATUS`, `IS_ACTIVE`")
                ),
                tableName::T_INV_VOUCHER_MASTER => array(
                    array("IX_RMS_SALE_DATE_TYPE_ACTIVE", "`LONGDATE`, `IS_ACTIVE`"),
                    array("IX_RMS_SALE_STATUS_ACTIVE", "`IS_ACTIVE`, `LONGDATE`")
                ),
                tableName::TABLES => array(
                    array("IX_RMS_TABLE_STATUS_ACTIVE", "`STATUS`, `IS_ACTIVE`"),
                    array("IX_RMS_TABLE_UUID", "`UUID`")
                )
            );
            foreach ($legacyIndexes as $table => $indexes) {
                if (!$migrator->tableExists($table)) {
                    continue;
                }
                foreach ($indexes as $index) {
                    $migrator->addIndex($table, $index[0], $index[1]);
                }
            }

            $migrator->addIndex(tableName::RMS_PUBLIC_ORDER_REQUESTS, "IX_RMS_PUBLIC_REQUESTS_STATUS", "`STATUS`, `TABLE_ID`, `CREATE_ON`");
            $migrator->addIndex(tableName::RMS_ITEM_AVAILABILITY, "IX_RMS_ITEM_AVAILABILITY_ACTIVE", "`PRICING_ID`, `STATUS`, `IS_ACTIVE`");
            $migrator->addIndex(tableName::RMS_PRINT_AUDIT, "IX_RMS_PRINT_AUDIT_MASTER", "`MASTER_ID`, `DOC_TYPE`, `PRINTED_ON`");
            $migrator->addIndex(tableName::RMS_TABLE_CHANGE_LOGS, "IX_RMS_TABLE_CHANGE_LOGS_TIME", "`CREATE_ON`, `FROM_TABLE_ID`, `TO_TABLE_ID`");
            $migrator->addIndex(tableName::T_RMS_WASTAGE_ENTRIES, "IX_RMS_WASTAGE_ACTIVE_DATE", "`WASTAGE_DATE`, `IS_REVERSED`, `IS_ACTIVE`");
            $migrator->addIndex(tableName::RMS_EXPENSES, "IX_RMS_EXPENSES_DATE", "`EXPENSE_DATE`, `IS_ACTIVE`");
            $migrator->addIndex(tableName::RMS_KITCHEN_STATIONS, "IX_RMS_KITCHEN_STATIONS_ACTIVE", "`STATION_CODE`, `IS_ACTIVE`");
            return;
        }

        if ($version === 6) {
            $table = tableName::RMS_REFUNDS;
            if (!$migrator->tableExists($table)) {
                $migrator->createTable($table, TableColumns::rmsRefundsColumns);
            }
            $migrator->syncColumns($table, TableColumns::rmsRefundsColumns);
            $migrator->addUniqueIndex($table, "UX_RMS_REFUNDS_INVOICE", "`INVOICE_ID`");
            $migrator->addUniqueIndex($table, "UX_RMS_REFUNDS_REFERENCE", "`REFUND_REFERENCE`");
            $migrator->addIndex($table, "IX_RMS_REFUNDS_DATE_MODE", "`REFUNDED_ON`, `REFUND_MODE`, `STATUS`, `IS_ACTIVE`");
            return;
        }

        if ($version === 7) {
            $table = tableName::RMS_MANAGER_APPROVALS;
            if (!$migrator->tableExists($table)) {
                $migrator->createTable($table, TableColumns::rmsManagerApprovalsColumns);
            }
            $migrator->syncColumns($table, TableColumns::rmsManagerApprovalsColumns);
            $migrator->addIndex($table, "IX_RMS_MANAGER_APPROVALS_ACTION_TIME", "`ACTION_CODE`, `APPROVED_ON`, `IS_ACTIVE`");
            $migrator->addIndex($table, "IX_RMS_MANAGER_APPROVALS_ENTITY_TIME", "`ENTITY_TYPE`, `ENTITY_ID`, `APPROVED_ON`");
            return;
        }

        if ($version === 8) {
            $tables = array(
                tableName::RMS_REFUNDS => TableColumns::rmsRefundsColumns,
                tableName::RMS_REFUND_ITEMS => TableColumns::rmsRefundItemsColumns
            );
            foreach ($tables as $table => $columns) {
                if (!$migrator->tableExists($table)) {
                    $migrator->createTable($table, $columns);
                }
                $migrator->syncColumns($table, $columns);
            }
            $migrator->dropIndex(tableName::RMS_REFUNDS, "UX_RMS_REFUNDS_INVOICE");
            $migrator->addIndex(tableName::RMS_REFUNDS, "IX_RMS_REFUNDS_INVOICE_STATUS", "`INVOICE_ID`, `STATUS`, `IS_ACTIVE`");
            $migrator->addIndex(tableName::RMS_REFUND_ITEMS, "IX_RMS_REFUND_ITEMS_REFUND", "`REFUND_ID`, `IS_ACTIVE`");
            $migrator->addIndex(tableName::RMS_REFUND_ITEMS, "IX_RMS_REFUND_ITEMS_INVOICE", "`INVOICE_ID`, `INVOICE_ITEM_ID`, `IS_ACTIVE`");
            return;
        }

        if ($version === self::REFUND_ACCOUNTING_VERSION) {
            $table = tableName::RMS_REFUNDS;
            if (!$migrator->tableExists($table)) {
                $migrator->createTable($table, TableColumns::rmsRefundsColumns);
            }
            $migrator->syncColumns($table, TableColumns::rmsRefundsColumns);
            $legacyAccounting = $migrator->pdo()->prepare(
                    "UPDATE " . $table . "
                     SET ACCOUNTING_STATUS = 'LEGACY'
                     WHERE STATUS = 'COMPLETED'
                       AND ACCOUNTING_VOUCHER_ID = 0
                       AND ACCOUNTING_STATUS = 'PENDING'"
            );
            $legacyAccounting->execute();
            $migrator->addIndex($table, "IX_RMS_REFUNDS_ACCOUNTING", "`ACCOUNTING_STATUS`, `ACCOUNTING_VOUCHER_ID`, `IS_ACTIVE`");
            return;
        }

        // Version 10 repairs the core RMS tables for installations where an
        // earlier migration stream recorded its version marker but one or
        // more operational tables were later removed or skipped. This is
        // intentionally additive and safe to run on an already-live schema.
        if ($version === 10) {
            $tables = array(
                tableName::RMS_OPERATION_KEYS => TableColumns::rmsOperationKeysColumns,
                tableName::RMS_STATUS_EVENTS => TableColumns::rmsStatusEventsColumns,
                tableName::RMS_MANAGER_APPROVALS => TableColumns::rmsManagerApprovalsColumns,
                tableName::RMS_RESERVATIONS => TableColumns::rmsReservationsColumns,
                tableName::RMS_PRINT_JOBS => TableColumns::rmsPrintJobsColumns,
                tableName::RMS_DAY_CLOSURES => TableColumns::rmsDayClosuresColumns
            );

            foreach ($tables as $table => $columns) {
                if (!$migrator->tableExists($table)) {
                    $migrator->createTable($table, $columns);
                }
                $migrator->syncColumns($table, $columns);
            }

            $migrator->addUniqueIndex(tableName::RMS_OPERATION_KEYS, "UX_RMS_OPERATION_KEYS", "`COMPANY_ID`, `OPERATION_UUID`, `ENDPOINT`");
            $migrator->addIndex(tableName::RMS_OPERATION_KEYS, "IX_RMS_OPERATION_KEYS_EXPIRES", "`EXPIRES_ON`, `IS_ACTIVE`");
            $migrator->addIndex(tableName::RMS_STATUS_EVENTS, "IX_RMS_STATUS_EVENTS_ENTITY", "`ENTITY_TYPE`, `ENTITY_ID`, `CREATE_ON`");
            $migrator->addIndex(tableName::RMS_RESERVATIONS, "IX_RMS_RESERVATIONS_TABLE_TIME", "`TABLE_ID`, `RESERVATION_TIME`, `STATUS`");
            $migrator->addIndex(tableName::RMS_PRINT_JOBS, "IX_RMS_PRINT_JOBS_STATUS", "`STATUS`, `NEXT_ATTEMPT_ON`");
            $migrator->addUniqueIndex(tableName::RMS_DAY_CLOSURES, "UX_RMS_DAY_CLOSURES_DATE", "`CLOSE_DATE`");
            return;
        }

        // Version 11 links a restaurant KOT to an occupied hotel room. The
        // bridge keeps the existing RMS order tables intact while making
        // room-service posting idempotent and auditable.
        if ($version === 11) {
            $table = tableName::HOTEL_FOOD_ORDERS;
            if (!$migrator->tableExists($table)) {
                $migrator->createTable($table, TableColumns::hotelFoodOrdersColumns);
            }
            $migrator->syncColumns($table, TableColumns::hotelFoodOrdersColumns);
            $migrator->addUniqueIndex($table, "UX_HOTEL_FOOD_ORDERS_KOT", "`KOT_MASTER_ID`");
            $migrator->addIndex($table, "IX_HOTEL_FOOD_ORDERS_BOOKING", "`BOOKING_ID`, `BOOKING_ROOM_ID`, `STATUS`");
            $migrator->addIndex($table, "IX_HOTEL_FOOD_ORDERS_STATUS", "`STATUS`, `IS_ACTIVE`, `CREATE_ON`");
            return;
        }

        // Version 12 introduces menu definitions and menu-to-inventory
        // mappings. Existing inventory remains the source of truth for stock,
        // recipes and tax; the legacy menu is backfilled as the default menu.
        if ($version === self::MENU_CATALOG_VERSION) {
            $tables = array(
                tableName::RMS_MENUS => TableColumns::rmsMenusColumns,
                tableName::RMS_MENU_SECTIONS => TableColumns::rmsMenuSectionsColumns,
                tableName::RMS_MENU_ITEMS => TableColumns::rmsMenuItemsColumns
            );
            foreach ($tables as $table => $columns) {
                if (!$migrator->tableExists($table)) {
                    $migrator->createTable($table, $columns);
                }
                $migrator->syncColumns($table, $columns);
            }

            $migrator->addUniqueIndex(tableName::RMS_MENUS, "UX_RMS_MENUS_CODE", "`CODE`");
            $migrator->addIndex(tableName::RMS_MENUS, "IX_RMS_MENUS_STATUS", "`STATUS`, `IS_DEFAULT`, `PRIORITY`");
            $migrator->addIndex(tableName::RMS_MENU_SECTIONS, "IX_RMS_MENU_SECTIONS_MENU", "`MENU_ID`, `IS_ACTIVE`, `SORT_ORDER`");
            $migrator->addUniqueIndex(tableName::RMS_MENU_ITEMS, "UX_RMS_MENU_ITEMS_PRODUCT", "`MENU_ID`, `PRICING_ID`");
            $migrator->addIndex(tableName::RMS_MENU_ITEMS, "IX_RMS_MENU_ITEMS_MENU_STATUS", "`MENU_ID`, `STATUS`, `IS_ACTIVE`, `SORT_ORDER`");

            $legacyTables = array(
                tableName::INV_VOUCHER_MASTER_ORDER => TableColumns::invVoucherMasterOrderColumns,
                tableName::INV_VOUCHER_ITEM_ORDER => TableColumns::invVoucherItemOrderColumns,
                tableName::T_INV_VOUCHER_MASTER => TableColumns::invVoucherMasterColumns,
                tableName::T_INV_VOUCHER_ITEM => TableColumns::invVoucherItemColumns
            );
            foreach ($legacyTables as $table => $columns) {
                if ($migrator->tableExists($table)) {
                    $migrator->syncColumns($table, $columns);
                }
            }

            $pdo = $migrator->pdo();
            $legacyMenu = $pdo->query(
                    "SELECT ID FROM " . tableName::RMS_MENUS . " WHERE CODE = 'LEGACY' AND IS_ACTIVE = 1 ORDER BY ID ASC LIMIT 1"
            )->fetch(PDO::FETCH_ASSOC);
            if (!$legacyMenu) {
                $insert = $pdo->prepare(
                        "INSERT INTO " . tableName::RMS_MENUS . "
                         (CODE, NAME, DESCRIPTION, MENU_TYPE, STATUS, IS_DEFAULT, PRIORITY, CREATE_ON, CREATE_BY, UPDATE_ON, UPDATE_BY, IS_ACTIVE)
                         VALUES ('LEGACY', 'Main Menu', 'Migrated from the existing RMS inventory catalog', 'GENERAL', 'ACTIVE', 1, 0, ?, ?, ?, ?, 1)"
                );
                $now = time();
                $actor = self::actorId();
                $insert->execute(array($now, $actor, $now, $actor));
                $legacyMenu = array("ID" => $pdo->lastInsertId());
            }

            $legacyMenuId = intval(isset($legacyMenu["ID"]) ? $legacyMenu["ID"] : 0);
            if ($legacyMenuId > 0 && $migrator->tableExists(tableName::V_INVENTORY_MASTER)) {
                $backfill = $pdo->prepare(
                        "INSERT INTO " . tableName::RMS_MENU_ITEMS . "
                         (MENU_ID, ITEM_ID, PRICING_ID, SECTION_ID, DISPLAY_NAME, PRICE_MODE, PRICE_OVERRIDE, SORT_ORDER, STATUS, CREATE_ON, CREATE_BY, UPDATE_ON, UPDATE_BY, IS_ACTIVE)
                         SELECT ?, COALESCE(v.INV_ID, 0), v.ID, 0, '', 'INHERIT', 0, v.ID, 'ACTIVE', ?, ?, ?, ?, 1
                         FROM " . tableName::V_INVENTORY_MASTER . " v
                         WHERE v.IS_ACTIVE = 1
                           AND NOT EXISTS (
                               SELECT 1 FROM " . tableName::RMS_MENU_ITEMS . " mi
                               WHERE mi.MENU_ID = ? AND mi.PRICING_ID = v.ID
                           )"
                );
                $now = time();
                $actor = self::actorId();
                $backfill->execute(array($legacyMenuId, $now, $actor, $now, $actor, $legacyMenuId));
            }
            return;
        }

        if ($version === 13) {
            self::repairOrderMasterInsertSchema($migrator);
            return;
        }

        throw new RuntimeException("Unknown RMS migration version: " . intval($version));
    }

    private static function migrationName($version) {
        if (intval($version) === 1) {
            return "rms_safety_foundation";
        }
        if (intval($version) === 2) {
            return "rms_public_rate_limits";
        }
        if (intval($version) === 3) {
            return "rms_inventory_coupon_foundation";
        }
        if (intval($version) === 4) {
            return "rms_document_sequences";
        }
        if (intval($version) === 5) {
            return "rms_request_schema_foundation";
        }
        if (intval($version) === 6) {
            return "rms_refund_ledger";
        }
        if (intval($version) === 7) {
            return "rms_approval_context";
        }
        if (intval($version) === 8) {
            return "rms_item_return_ledger";
        }
        if (intval($version) === 9) {
            return "rms_return_voucher_accounting";
        }
        if (intval($version) === 10) {
            return "rms_core_table_repair";
        }
        if (intval($version) === 11) {
            return "hotel_food_order_bridge";
        }
        if (intval($version) === 12) {
            return "rms_multiple_menu_catalog";
        }
        if (intval($version) === 13) {
            return "rms_order_master_generated_id";
        }
        return "unknown";
    }

    private static function actorId() {
        return class_exists("OpenAuth") ? intval(OpenAuth::getUid()) : 0;
    }
}

