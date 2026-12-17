<?php

class BillingDefaults {

    public static function ensureReady($database, $companyId = 0, $userId = 1, $overwrite = FALSE) {
        $report = self::seed($database, $userId, $overwrite, $companyId);
        if (intval(isset($report["SUCCESS"]) ? $report["SUCCESS"] : 0) <= 0) {
            $report = self::seed($database, $userId, TRUE, $companyId);
        }

        $readiness = self::defaultSeedReadiness($database);
        if (isset($readiness["COUNTS"]) && is_array($readiness["COUNTS"])) {
            foreach ($readiness["COUNTS"] as $key => $value) {
                $report[$key] = $value;
            }
        }

        if (!empty($readiness["READY"])) {
            self::ensureFreeSubscription($database, intval($companyId), intval($userId));
            $report["SUCCESS"] = 1;
            $report["MASSAGE"] = "BILLING_SETUP_READY";
            $report["ERRORS"] = [];
        } else {
            $report["SUCCESS"] = 0;
            $report["MASSAGE"] = "BILLING_SETUP_FAILED";
            $report["ERRORS"] = isset($readiness["ERRORS"]) && is_array($readiness["ERRORS"]) ? $readiness["ERRORS"] : [];
        }

        return $report;
    }

    public static function ensureTables($database) {
        $report = [
            "SUCCESS" => 0,
            "TABLES_CREATED" => 0,
            "COLUMNS_SYNCED" => 0,
            "MESSAGE" => "TXN_FAILED"
        ];

        try {
            $migrator = new TableMigrator($database);
            $tables = self::billingTables();

            foreach ($tables as $table => $meta) {
                if (!$migrator->tableExists($table)) {
                    $migrator->createTable($table, $meta["columns"]);
                    $report["TABLES_CREATED"] ++;
                }
                $report["COLUMNS_SYNCED"] += intval($migrator->syncColumns($table, $meta["columns"]));

                if (isset($meta["indexes"]) && is_array($meta["indexes"])) {
                    foreach ($meta["indexes"] as $index => $columns) {
                        $migrator->addIndex($table, $index, $columns);
                    }
                }
            }

            $report["SUCCESS"] = 1;
            $report["MESSAGE"] = "TXN_SUCCESS";
        } catch (Exception $e) {
            $report["MESSAGE"] = $e->getMessage();
        }

        return $report;
    }

    public static function seed($database, $userId = 1, $overwrite = FALSE, $companyId = 0) {
        $report = [
            "SUCCESS" => 0,
            "MASSAGE" => "TXN_FAILED",
            "OVERWRITE" => $overwrite ? 1 : 0,
            "COMPANY_ID" => intval($companyId),
            "TABLES_CREATED" => 0,
            "COLUMNS_SYNCED" => 0,
            "CATALOG_MODULES_CREATED" => 0,
            "CATALOG_MODULES_UPDATED" => 0,
            "CATALOG_MODULES_SKIPPED" => 0,
            "PLANS_CREATED" => 0,
            "PLANS_UPDATED" => 0,
            "PLANS_SKIPPED" => 0,
            "MODULES_CREATED" => 0,
            "MODULES_UPDATED" => 0,
            "MODULES_SKIPPED" => 0,
            "LIMITS_CREATED" => 0,
            "LIMITS_UPDATED" => 0,
            "LIMITS_SKIPPED" => 0,
            "FREE_SUBSCRIPTION_CREATED" => 0,
            "FREE_SUBSCRIPTION_SKIPPED" => 0,
            "ERRORS" => []
        ];

        try {
            $tableReport = self::ensureTables($database);
            $report["TABLES_CREATED"] = intval($tableReport["TABLES_CREATED"]);
            $report["COLUMNS_SYNCED"] = intval($tableReport["COLUMNS_SYNCED"]);

            if (intval($tableReport["SUCCESS"]) <= 0) {
                $report["MASSAGE"] = $tableReport["MESSAGE"];
                return $report;
            }

            $moduleCatalogResult = self::seedModuleCatalog($database, $userId, $overwrite);
            $planResult = self::seedPlans($database, $userId, $overwrite);
            $moduleResult = self::seedPlanModules($database, $userId, $overwrite);
            $limitResult = self::seedPlanLimits($database, $userId, $overwrite);
            $freeSubscriptionResult = self::ensureFreeSubscription($database, intval($companyId), $userId);

            foreach ($moduleCatalogResult as $key => $value) {
                $report[$key] = $value;
            }
            foreach ($planResult as $key => $value) {
                $report[$key] = $value;
            }
            foreach ($moduleResult as $key => $value) {
                $report[$key] = $value;
            }
            foreach ($limitResult as $key => $value) {
                $report[$key] = $value;
            }
            foreach ($freeSubscriptionResult as $key => $value) {
                $report[$key] = $value;
            }

            $readiness = self::defaultSeedReadiness($database);
            foreach ($readiness["COUNTS"] as $key => $value) {
                $report[$key] = $value;
            }

            if (!$readiness["READY"]) {
                $report["ERRORS"] = array_merge($report["ERRORS"], $readiness["ERRORS"]);
                $report["MASSAGE"] = "DEFAULT_PLAN_SEED_FAILED";
                return $report;
            }

            $report["SUCCESS"] = 1;
            $report["MASSAGE"] = "DEFAULT_PLANS_SEEDED";
        } catch (Exception $e) {
            $report["ERRORS"][] = $e->getMessage();
            $report["MASSAGE"] = "DEFAULT_PLAN_SEED_FAILED";
        }

        return $report;
    }

    public static function defaultSeedReadiness($database) {
        $result = [
            "READY" => FALSE,
            "COUNTS" => [
                "ACTIVE_PLANS" => 0,
                "ACTIVE_PLAN_MODULES" => 0,
                "ACTIVE_PLAN_LIMITS" => 0
            ],
            "ERRORS" => []
        ];

        try {
            $migrator = new TableMigrator($database);
            $db = new DbCompanyLoader($database);
            $requiredTables = [tableName::PLANS, tableName::PLAN_MODULES, tableName::PLAN_LIMITS];
            foreach ($requiredTables as $table) {
                if (!$migrator->tableExists($table)) {
                    $result["ERRORS"][] = "Missing billing table: " . $table;
                    return $result;
                }
            }

            $result["COUNTS"]["ACTIVE_PLANS"] = self::activeRowCount($db, tableName::PLANS);
            $result["COUNTS"]["ACTIVE_PLAN_MODULES"] = self::activeRowCount($db, tableName::PLAN_MODULES);
            $result["COUNTS"]["ACTIVE_PLAN_LIMITS"] = self::activeRowCount($db, tableName::PLAN_LIMITS);

            $plans = self::activeDefaultPlans($db);
            $result["ERRORS"] = array_merge($result["ERRORS"], self::missingDefaultPlans($plans));
            $result["ERRORS"] = array_merge($result["ERRORS"], self::missingDefaultPlanModules($db, $plans));
            $result["ERRORS"] = array_merge($result["ERRORS"], self::missingDefaultPlanLimits($db, $plans));

            $result["READY"] = count($result["ERRORS"]) === 0;
        } catch (Exception $e) {
            $result["ERRORS"][] = $e->getMessage();
        }

        return $result;
    }

    public static function defaultPlans() {
        return [
                ["CODE" => "FREE", "NAME" => "Free", "DESCRIPTION" => "Limited free access for small teams and trials", "MONTHLY_PRICE" => 0, "YEARLY_PRICE" => 0, "DISPLAY_ORDER" => 1],
                ["CODE" => "STARTER", "NAME" => "Starter", "DESCRIPTION" => "Core sales, purchase, inventory and accounting", "MONTHLY_PRICE" => 499, "YEARLY_PRICE" => 4990, "DISPLAY_ORDER" => 2],
                ["CODE" => "PROFESSIONAL", "NAME" => "Professional", "DESCRIPTION" => "Starter plus POS, CRM and advanced reports", "MONTHLY_PRICE" => 999, "YEARLY_PRICE" => 9990, "DISPLAY_ORDER" => 3],
                ["CODE" => "ENTERPRISE", "NAME" => "Enterprise", "DESCRIPTION" => "All modules with advanced controls and add-ons", "MONTHLY_PRICE" => 1999, "YEARLY_PRICE" => 19990, "DISPLAY_ORDER" => 4]
        ];
    }

    public static function defaultPlanModules() {
        return [
            "FREE" => [Module::ACCOUNTING, Module::INVOICE, Module::SALES, Module::PURCHASE, Module::INVENTORY, Module::RETURNS, Module::CHALLAN, Module::QUOTATION, Module::LAUNDRY],
            "STARTER" => [Module::ACCOUNTING, Module::INVOICE, Module::SALES, Module::PURCHASE, Module::INVENTORY, Module::RETURNS, Module::CHALLAN, Module::QUOTATION, Module::STOCK_ADJUSTMENT],
            "PROFESSIONAL" => [Module::ACCOUNTING, Module::INVOICE, Module::POS, Module::CRM, Module::SALES, Module::PURCHASE, Module::INVENTORY, Module::RETURNS, Module::ORDER, Module::CHALLAN, Module::TABLE_ORDER, Module::QUOTATION, Module::FREE_WHATSAPP, Module::STOCK_ADJUSTMENT],
            "ENTERPRISE" => [Module::ACCOUNTING, Module::INVOICE, Module::POS, Module::EXPENSES, Module::CRM, Module::SALES, Module::SUBSCRIPTIONS, Module::RENTAL, Module::INVENTORY, Module::MANUFACTURING, Module::PURCHASE, Module::MAINTENANCE, Module::DESK, Module::RETURNS, Module::ORDER, Module::CHALLAN, Module::TABLE_ORDER, Module::QUOTATION, Module::EWAYBILL, Module::EINVOICE, Module::FREE_WHATSAPP, Module::ROOM_BOOKING, Module::OPTICAL, Module::AI_IMAPORT, Module::STOCK_ADJUSTMENT, Module::HR_PAYROLL, Module::LAUNDRY]
        ];
    }

    public static function defaultPlanLimits() {
        return [
            "FREE" => [
                Entitlement::LIMIT_SALES_INVOICE_MONTHLY => 50,
                Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY => 20,
                Entitlement::LIMIT_PRODUCTS_TOTAL => 100,
                Entitlement::LIMIT_LEDGERS_TOTAL => 100,
                Entitlement::LIMIT_USERS_TOTAL => 1,
                Entitlement::LIMIT_WHATSAPP_MONTHLY => 10,
                Entitlement::LIMIT_AI_IMPORT_MONTHLY => 10
            ],
            "STARTER" => [
                Entitlement::LIMIT_SALES_INVOICE_MONTHLY => 500,
                Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY => 250,
                Entitlement::LIMIT_PRODUCTS_TOTAL => 2000,
                Entitlement::LIMIT_LEDGERS_TOTAL => 2000,
                Entitlement::LIMIT_USERS_TOTAL => 3,
                Entitlement::LIMIT_WHATSAPP_MONTHLY => 100,
                Entitlement::LIMIT_AI_IMPORT_MONTHLY => 0
            ],
            "PROFESSIONAL" => [
                Entitlement::LIMIT_SALES_INVOICE_MONTHLY => 3000,
                Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY => 1500,
                Entitlement::LIMIT_PRODUCTS_TOTAL => 10000,
                Entitlement::LIMIT_LEDGERS_TOTAL => 10000,
                Entitlement::LIMIT_USERS_TOTAL => 10,
                Entitlement::LIMIT_WHATSAPP_MONTHLY => 1000,
                Entitlement::LIMIT_AI_IMPORT_MONTHLY => 100
            ],
            "ENTERPRISE" => [
                Entitlement::LIMIT_SALES_INVOICE_MONTHLY => -1,
                Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY => -1,
                Entitlement::LIMIT_PRODUCTS_TOTAL => -1,
                Entitlement::LIMIT_LEDGERS_TOTAL => -1,
                Entitlement::LIMIT_USERS_TOTAL => -1,
                Entitlement::LIMIT_WHATSAPP_MONTHLY => -1,
                Entitlement::LIMIT_AI_IMPORT_MONTHLY => -1
            ]
        ];
    }

    public static function defaultModuleCatalog() {
        return [
                ["CODE" => Module::ACCOUNTING, "NAME" => "Accounting", "CATEGORY" => "Finance"],
                ["CODE" => Module::INVOICE, "NAME" => "Invoice", "CATEGORY" => "Sales"],
                ["CODE" => Module::POS, "NAME" => "POS", "CATEGORY" => "Sales"],
                ["CODE" => Module::EXPENSES, "NAME" => "Expenses", "CATEGORY" => "Finance"],
                ["CODE" => Module::CRM, "NAME" => "CRM", "CATEGORY" => "Sales"],
                ["CODE" => Module::SALES, "NAME" => "Sales", "CATEGORY" => "Sales"],
                ["CODE" => Module::SUBSCRIPTIONS, "NAME" => "Subscriptions", "CATEGORY" => "Sales"],
                ["CODE" => Module::RENTAL, "NAME" => "Rental", "CATEGORY" => "Operations"],
                ["CODE" => Module::INVENTORY, "NAME" => "Inventory", "CATEGORY" => "Inventory"],
                ["CODE" => Module::MANUFACTURING, "NAME" => "Manufacturing", "CATEGORY" => "Operations"],
                ["CODE" => Module::PURCHASE, "NAME" => "Purchase", "CATEGORY" => "Purchase"],
                ["CODE" => Module::MAINTENANCE, "NAME" => "Maintenance", "CATEGORY" => "Operations"],
                ["CODE" => Module::DESK, "NAME" => "Desk", "CATEGORY" => "Support"],
                ["CODE" => Module::RETURNS, "NAME" => "Returns", "CATEGORY" => "Sales"],
                ["CODE" => Module::ORDER, "NAME" => "Order", "CATEGORY" => "Sales"],
                ["CODE" => Module::CHALLAN, "NAME" => "Challan", "CATEGORY" => "Sales"],
                ["CODE" => Module::TABLE_ORDER, "NAME" => "Table Order", "CATEGORY" => "Restaurant"],
                ["CODE" => Module::QUOTATION, "NAME" => "Quotation", "CATEGORY" => "Sales"],
                ["CODE" => Module::EWAYBILL, "NAME" => "E-Way Bill", "CATEGORY" => "Compliance"],
                ["CODE" => Module::EINVOICE, "NAME" => "E-Invoice", "CATEGORY" => "Compliance"],
                ["CODE" => Module::FREE_WHATSAPP, "NAME" => "WhatsApp", "CATEGORY" => "Communication"],
                ["CODE" => Module::ROOM_BOOKING, "NAME" => "Room Booking", "CATEGORY" => "Hotel"],
                ["CODE" => Module::OPTICAL, "NAME" => "Optical", "CATEGORY" => "Industry"],
                ["CODE" => Module::AI_IMAPORT, "NAME" => "AI Import", "CATEGORY" => "AI"],
                ["CODE" => Module::STOCK_ADJUSTMENT, "NAME" => "Stock Adjustment", "CATEGORY" => "Inventory"],
                ["CODE" => Module::HR_PAYROLL, "NAME" => "HR Payroll", "CATEGORY" => "HR"],
                ["CODE" => Module::LAUNDRY, "NAME" => "Laundry", "CATEGORY" => "Operations"]
        ];
    }

    private static function billingTables() {
        return [
            tableName::MODULES => [
                "columns" => TableColumns::modulesColumns,
                "indexes" => ["idx_modules_code" => "CODE"]
            ],
            tableName::PLANS => [
                "columns" => TableColumns::plansColumns,
                "indexes" => ["idx_plans_code" => "CODE"]
            ],
            tableName::PLAN_MODULES => [
                "columns" => TableColumns::planModulesColumns,
                "indexes" => [
                    "idx_plan_modules_plan" => "PLAN_ID",
                    "idx_plan_modules_module" => "MODULE_CODE"
                ]
            ],
            tableName::PLAN_LIMITS => [
                "columns" => TableColumns::planLimitsColumns,
                "indexes" => ["idx_plan_limits_plan" => "PLAN_ID"]
            ],
            tableName::COMPANY_SUBSCRIPTIONS => [
                "columns" => TableColumns::companySubscriptionsColumns,
                "indexes" => ["idx_company_subscriptions_company" => "COMPANY_ID"]
            ],
            tableName::COMPANY_MODULE_SUBSCRIPTIONS => [
                "columns" => TableColumns::companyModuleSubscriptionsColumns,
                "indexes" => [
                    "idx_company_module_subscriptions_company" => "COMPANY_ID",
                    "idx_company_module_subscriptions_module" => "MODULE_CODE"
                ]
            ],
            tableName::USAGE_COUNTERS => [
                "columns" => TableColumns::usageCountersColumns,
                "indexes" => ["idx_usage_counters_company_key_period" => "COMPANY_ID, LIMIT_KEY, PERIOD_MONTH, PERIOD_YEAR"]
            ],
            tableName::BILLING_INVOICES => [
                "columns" => TableColumns::billingInvoicesColumns,
                "indexes" => ["idx_billing_invoices_company" => "COMPANY_ID"]
            ],
            tableName::PAYMENTS => [
                "columns" => TableColumns::paymentsColumns,
                "indexes" => [
                    "idx_payments_company" => "COMPANY_ID",
                    "idx_payments_invoice" => "BILLING_INVOICE_ID"
                ]
            ],
            tableName::UPGRADE_REQUESTS => [
                "columns" => TableColumns::upgradeRequestsColumns,
                "indexes" => ["idx_upgrade_requests_company_status" => "COMPANY_ID, STATUS"]
            ]
        ];
    }

    private static function activeRowCount($db, $table) {
        $row = $db->select(["COUNT(*) AS TOTAL"], $table)
                ->where(["IS_ACTIVE" => 1])
                ->fetchRow();
        return $row ? intval($row["TOTAL"]) : 0;
    }

    private static function activeDefaultPlans($db) {
        $plans = [];
        $rows = $db->select(["ID", "CODE"], tableName::PLANS)
                ->where(["IS_ACTIVE" => 1])
                ->fetchAll();
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $plans[strtoupper(trim($row["CODE"]))] = intval($row["ID"]);
            }
        }
        return $plans;
    }

    private static function missingDefaultPlans($plans) {
        $errors = [];
        foreach (self::defaultPlans() as $plan) {
            $code = strtoupper(trim($plan["CODE"]));
            if (!isset($plans[$code]) || intval($plans[$code]) <= 0) {
                $errors[] = "Default plan missing or inactive: " . $code;
            }
        }
        return $errors;
    }

    private static function missingDefaultPlanModules($db, $plans) {
        $errors = [];
        $missing = [];
        foreach (self::defaultPlanModules() as $planCode => $modules) {
            $planCode = strtoupper(trim($planCode));
            if (!isset($plans[$planCode])) {
                continue;
            }

            $rows = $db->select(["MODULE_CODE"], tableName::PLAN_MODULES)
                    ->where(["PLAN_ID" => intval($plans[$planCode]), "IS_ACTIVE" => 1, "IS_ENABLED" => 1])
                    ->fetchAll();
            $enabled = [];
            if (is_array($rows)) {
                foreach ($rows as $row) {
                    $enabled[intval($row["MODULE_CODE"])] = TRUE;
                }
            }

            foreach ($modules as $moduleCode) {
                if (!isset($enabled[intval($moduleCode)])) {
                    $missing[] = $planCode . ":" . intval($moduleCode);
                }
            }
        }

        if (count($missing) > 0) {
            $errors[] = self::summarizeMissing("Default plan module missing", $missing);
        }
        return $errors;
    }

    private static function missingDefaultPlanLimits($db, $plans) {
        $errors = [];
        $missing = [];
        foreach (self::defaultPlanLimits() as $planCode => $limits) {
            $planCode = strtoupper(trim($planCode));
            if (!isset($plans[$planCode])) {
                continue;
            }

            $rows = $db->select(["LIMIT_KEY"], tableName::PLAN_LIMITS)
                    ->where(["PLAN_ID" => intval($plans[$planCode]), "IS_ACTIVE" => 1])
                    ->fetchAll();
            $activeLimits = [];
            if (is_array($rows)) {
                foreach ($rows as $row) {
                    $activeLimits[$row["LIMIT_KEY"]] = TRUE;
                }
            }

            foreach ($limits as $limitKey => $limitValue) {
                if (!isset($activeLimits[$limitKey])) {
                    $missing[] = $planCode . ":" . $limitKey;
                }
            }
        }

        if (count($missing) > 0) {
            $errors[] = self::summarizeMissing("Default plan limit missing", $missing);
        }
        return $errors;
    }

    private static function summarizeMissing($label, $missing) {
        $sample = array_slice($missing, 0, 10);
        $message = $label . ": " . implode(", ", $sample);
        if (count($missing) > count($sample)) {
            $message .= " and " . (count($missing) - count($sample)) . " more";
        }
        return $message;
    }

    private static function seedModuleCatalog($database, $userId, $overwrite) {
        $result = ["CATALOG_MODULES_CREATED" => 0, "CATALOG_MODULES_UPDATED" => 0, "CATALOG_MODULES_SKIPPED" => 0];
        $loader = new DbCompanyLoader($database);
        $save = new DbCompanySave($database);

        foreach (self::defaultModuleCatalog() as $module) {
            $code = intval($module["CODE"]);
            $exists = $loader->select(["ID", "IS_ACTIVE", "STATUS"], tableName::MODULES)->where(["CODE" => $code])->fetchRow();
            $columns = [
                "CATEGORY" => $module["CATEGORY"],
                "CODE" => $code,
                "NAME" => $module["NAME"],
                "DESCRIPTION" => "",
                "IS_ACTIVE" => 1
            ];

            if ($exists) {
                if ($overwrite || intval($exists["IS_ACTIVE"]) <= 0 || intval($exists["STATUS"]) <= 0) {
                    $columns["UPDATE_ON"] = Dates::get_current_millis();
                    $columns["UPDATE_BY"] = $userId;
                    $save->set_table(tableName::MODULES)->set_columns($columns)->update(["ID" => intval($exists["ID"])]);
                    $result["CATALOG_MODULES_UPDATED"] ++;
                } else {
                    $result["CATALOG_MODULES_SKIPPED"] ++;
                }
                continue;
            }

            $columns["CREATE_ON"] = Dates::get_current_millis();
            $columns["CREATE_BY"] = $userId;
            $newId = $save->set_table(tableName::MODULES)->set_columns($columns)->insert();
            if (intval($newId) > 0) {
                $result["CATALOG_MODULES_CREATED"] ++;
            }
        }

        return $result;
    }

    private static function seedPlans($database, $userId, $overwrite) {
        $result = ["PLANS_CREATED" => 0, "PLANS_UPDATED" => 0, "PLANS_SKIPPED" => 0];
        $loader = new DbCompanyLoader($database);
        $save = new DbCompanySave($database);

        foreach (self::defaultPlans() as $plan) {
            $code = strtoupper(trim($plan["CODE"]));
            $exists = $loader->select(["ID", "IS_ACTIVE", "IS_PUBLIC"], tableName::PLANS)->where(["CODE" => $code])->fetchRow();

            $columns = $plan;
            $columns["CODE"] = $code;
            $columns["IS_PUBLIC"] = 1;
            $columns["IS_ACTIVE"] = 1;

            if ($exists) {
                if ($overwrite || intval($exists["IS_ACTIVE"]) <= 0 || intval($exists["IS_PUBLIC"]) <= 0) {
                    $columns["UPDATE_ON"] = Dates::get_current_millis();
                    $columns["UPDATE_BY"] = $userId;
                    $save->set_table(tableName::PLANS)->set_columns($columns)->update(["ID" => intval($exists["ID"])]);
                    $result["PLANS_UPDATED"] ++;
                } else {
                    $result["PLANS_SKIPPED"] ++;
                }
                continue;
            }

            $columns["CREATE_ON"] = Dates::get_current_millis();
            $columns["CREATE_BY"] = $userId;
            $newId = $save->set_table(tableName::PLANS)->set_columns($columns)->insert();
            if (intval($newId) > 0) {
                $result["PLANS_CREATED"] ++;
            }
        }

        return $result;
    }

    private static function seedPlanModules($database, $userId, $overwrite) {
        $result = ["MODULES_CREATED" => 0, "MODULES_UPDATED" => 0, "MODULES_SKIPPED" => 0];
        $loader = new DbCompanyLoader($database);
        $plans = $loader->select(["ID", "CODE"], tableName::PLANS)->where(["IS_ACTIVE" => 1])->fetchAll();
        if (!is_array($plans)) {
            return $result;
        }

        $save = new DbCompanySave($database);
        $moduleMap = self::defaultPlanModules();
        foreach ($plans as $plan) {
            $code = strtoupper(trim($plan["CODE"]));
            if (!isset($moduleMap[$code])) {
                continue;
            }

            foreach ($moduleMap[$code] as $moduleCode) {
                $exists = $loader->select(["ID", "IS_ACTIVE", "IS_ENABLED"], tableName::PLAN_MODULES)
                        ->where(["PLAN_ID" => intval($plan["ID"]), "MODULE_CODE" => intval($moduleCode)])
                        ->fetchRow();

                $columns = [
                    "PLAN_ID" => intval($plan["ID"]),
                    "MODULE_CODE" => intval($moduleCode),
                    "IS_ENABLED" => 1,
                    "IS_ACTIVE" => 1
                ];

                if ($exists) {
                    if ($overwrite || intval($exists["IS_ACTIVE"]) <= 0 || intval($exists["IS_ENABLED"]) <= 0) {
                        $columns["UPDATE_ON"] = Dates::get_current_millis();
                        $columns["UPDATE_BY"] = $userId;
                        $save->set_table(tableName::PLAN_MODULES)->set_columns($columns)->update(["ID" => intval($exists["ID"])]);
                        $result["MODULES_UPDATED"] ++;
                    } else {
                        $result["MODULES_SKIPPED"] ++;
                    }
                    continue;
                }

                $columns["CREATE_ON"] = Dates::get_current_millis();
                $columns["CREATE_BY"] = $userId;
                $newId = $save->set_table(tableName::PLAN_MODULES)->set_columns($columns)->insert();
                if (intval($newId) > 0) {
                    $result["MODULES_CREATED"] ++;
                }
            }
        }

        return $result;
    }

    public static function ensureFreeSubscription($database, $companyId, $userId = 1) {
        $result = ["FREE_SUBSCRIPTION_CREATED" => 0, "FREE_SUBSCRIPTION_SKIPPED" => 0];
        if (intval($companyId) <= 0) {
            $result["FREE_SUBSCRIPTION_SKIPPED"] = 1;
            return $result;
        }

        $loader = new DbCompanyLoader($database);
        $now = Dates::get_current_millis();
        $current = $loader->select(["ID"], tableName::COMPANY_SUBSCRIPTIONS)
                ->filter(" COMPANY_ID = ? AND STATUS IN (?, ?) AND IS_ACTIVE = ? AND (ENDS_ON = ? OR ENDS_ON >= ?) ", [
                    intval($companyId),
                    Entitlement::STATUS_ACTIVE,
                    Entitlement::STATUS_TRIAL,
                    1,
                    0,
                    $now
                ])
                ->order("ID", "DESC")
                ->fetchRow();
        if ($current) {
            $result["FREE_SUBSCRIPTION_SKIPPED"] = 1;
            return $result;
        }

        $freePlan = $loader->select(["ID"], tableName::PLANS)
                ->where(["CODE" => Entitlement::PLAN_FREE, "IS_ACTIVE" => 1])
                ->fetchRow();
        if (!$freePlan) {
            $result["FREE_SUBSCRIPTION_SKIPPED"] = 1;
            return $result;
        }

        $newId = (new DbCompanySave($database))->set_table(tableName::COMPANY_SUBSCRIPTIONS)
                ->set_columns([
                    "COMPANY_ID" => intval($companyId),
                    "PLAN_ID" => intval($freePlan["ID"]),
                    "BILLING_CYCLE" => "MONTHLY",
                    "STATUS" => Entitlement::STATUS_ACTIVE,
                    "STARTS_ON" => $now,
                    "ENDS_ON" => 0,
                    "AMOUNT" => 0,
                    "CREATE_BY" => intval($userId),
                    "CREATE_ON" => $now,
                    "IS_ACTIVE" => 1
                ])
                ->insert();

        if (intval($newId) > 0) {
            $result["FREE_SUBSCRIPTION_CREATED"] = 1;
        } else {
            $result["FREE_SUBSCRIPTION_SKIPPED"] = 1;
        }

        return $result;
    }

    private static function seedPlanLimits($database, $userId, $overwrite) {
        $result = ["LIMITS_CREATED" => 0, "LIMITS_UPDATED" => 0, "LIMITS_SKIPPED" => 0];
        $loader = new DbCompanyLoader($database);
        $plans = $loader->select(["ID", "CODE"], tableName::PLANS)->where(["IS_ACTIVE" => 1])->fetchAll();
        if (!is_array($plans)) {
            return $result;
        }

        $save = new DbCompanySave($database);
        $limitMap = self::defaultPlanLimits();
        foreach ($plans as $plan) {
            $code = strtoupper(trim($plan["CODE"]));
            if (!isset($limitMap[$code])) {
                continue;
            }

            foreach ($limitMap[$code] as $limitKey => $limitValue) {
                $exists = $loader->select(["ID", "IS_ACTIVE"], tableName::PLAN_LIMITS)
                        ->where(["PLAN_ID" => intval($plan["ID"]), "LIMIT_KEY" => $limitKey])
                        ->fetchRow();

                $columns = [
                    "PLAN_ID" => intval($plan["ID"]),
                    "LIMIT_KEY" => $limitKey,
                    "LIMIT_VALUE" => intval($limitValue),
                    "DESCRIPTION" => "",
                    "IS_ACTIVE" => 1
                ];

                if ($exists) {
                    if ($overwrite || intval($exists["IS_ACTIVE"]) <= 0) {
                        $columns["UPDATE_ON"] = Dates::get_current_millis();
                        $columns["UPDATE_BY"] = $userId;
                        $save->set_table(tableName::PLAN_LIMITS)->set_columns($columns)->update(["ID" => intval($exists["ID"])]);
                        $result["LIMITS_UPDATED"] ++;
                    } else {
                        $result["LIMITS_SKIPPED"] ++;
                    }
                    continue;
                }

                $columns["CREATE_ON"] = Dates::get_current_millis();
                $columns["CREATE_BY"] = $userId;
                $newId = $save->set_table(tableName::PLAN_LIMITS)->set_columns($columns)->insert();
                if (intval($newId) > 0) {
                    $result["LIMITS_CREATED"] ++;
                }
            }
        }

        return $result;
    }

}
