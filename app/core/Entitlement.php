<?php

class Entitlement {

    const PLAN_FREE = "FREE";
    const STATUS_ACTIVE = "ACTIVE";
    const STATUS_TRIAL = "TRIAL";

    const LIMIT_SALES_INVOICE_MONTHLY = "sales_invoice_monthly";
    const LIMIT_PURCHASE_INVOICE_MONTHLY = "purchase_invoice_monthly";
    const LIMIT_PRODUCTS_TOTAL = "products_total";
    const LIMIT_LEDGERS_TOTAL = "ledgers_total";
    const LIMIT_USERS_TOTAL = "users_total";
    const LIMIT_WHATSAPP_MONTHLY = "whatsapp_monthly";
    const LIMIT_AI_IMPORT_MONTHLY = "ai_import_monthly";

    private static $plan = NULL;
    private static $activeSubscription = NULL;
    private static $latestSubscription = NULL;
    private static $subscriptionStatus = NULL;
    private static $planModules = NULL;
    private static $moduleAddons = NULL;
    private static $planLimits = NULL;
    private static $tablesReady = NULL;

    private static $freeModules = [
            Module::ACCOUNTING,
            Module::INVOICE,
            Module::SALES,
            Module::PURCHASE,
            Module::INVENTORY,
            Module::RETURNS,
            Module::CHALLAN,
            Module::QUOTATION,
            Module::LAUNDRY
    ];

    private static $freeLimits = [
            self::LIMIT_SALES_INVOICE_MONTHLY => 50,
            self::LIMIT_PURCHASE_INVOICE_MONTHLY => 20,
            self::LIMIT_PRODUCTS_TOTAL => 100,
            self::LIMIT_LEDGERS_TOTAL => 100,
            self::LIMIT_USERS_TOTAL => 1,
            self::LIMIT_WHATSAPP_MONTHLY => 10,
            self::LIMIT_AI_IMPORT_MONTHLY => 0
    ];

    public static function resetCache() {
        self::$plan = NULL;
        self::$activeSubscription = NULL;
        self::$latestSubscription = NULL;
        self::$subscriptionStatus = NULL;
        self::$planModules = NULL;
        self::$moduleAddons = NULL;
        self::$planLimits = NULL;
        self::$tablesReady = NULL;
    }

    public static function hasModule($moduleCode) {
        if (!self::tablesReady()) {
            return TRUE;
        }

        $moduleCode = intval($moduleCode);
        if (in_array($moduleCode, self::$freeModules, TRUE)) {
            return TRUE;
        }

        if (self::hasActiveModuleAddon($moduleCode)) {
            return TRUE;
        }

        $plan = self::getCurrentPlan();
        if ($plan) {
            $modules = self::getPlanModules(intval($plan["ID"]));
            if (count($modules) > 0) {
                return array_key_exists($moduleCode, $modules) && intval($modules[$moduleCode]["IS_ENABLED"]) === 1;
            }
        }

        return FALSE;
    }

    public static function getLimit($limitKey) {
        if (!self::tablesReady()) {
            return -1;
        }

        $plan = self::getCurrentPlan();
        if ($plan) {
            $limits = self::getPlanLimits(intval($plan["ID"]));
            if (array_key_exists($limitKey, $limits)) {
                return intval($limits[$limitKey]["LIMIT_VALUE"]);
            }
            if (count($limits) > 0) {
                return -1;
            }
        }

        return isset(self::$freeLimits[$limitKey]) ? intval(self::$freeLimits[$limitKey]) : 0;
    }

    public static function checkLimit($limitKey, $increment = 1) {
        $limit = self::getLimit($limitKey);
        if ($limit < 0) {
            return TRUE;
        }

        $used = self::getUsage($limitKey);
        return ($used + intval($increment)) <= $limit;
    }

    public static function recordUsage($limitKey, $increment = 1) {
        if (!self::tablesReady()) {
            return TRUE;
        }

        $period = self::getCurrentPeriod();
        $companyId = intval(Session::getCompanyId());
        if ($companyId <= 0) {
            return FALSE;
        }

        $db = new DbCompanyLoader(Config::getDatabase());
        $row = $db->select([" * "], tableName::USAGE_COUNTERS)
                ->filter(" COMPANY_ID = ? AND LIMIT_KEY = ? AND PERIOD_MONTH = ? AND PERIOD_YEAR = ? AND IS_ACTIVE = ? ", [
                    $companyId,
                    $limitKey,
                    $period["month"],
                    $period["year"],
                    1
                ])
                ->fetchRow();

        $save = new DbCompanySave(Config::getDatabase());
        if ($row) {
            return $save->set_table(tableName::USAGE_COUNTERS)
                            ->set_columns([
                                "USED_COUNT" => intval($row["USED_COUNT"]) + intval($increment),
                                "UPDATE_ON" => Dates::get_current_millis()
                            ])
                            ->update(["ID" => $row["ID"]]) > 0;
        }

        return $save->set_table(tableName::USAGE_COUNTERS)
                        ->set_columns([
                            "COMPANY_ID" => $companyId,
                            "LIMIT_KEY" => $limitKey,
                            "USED_COUNT" => intval($increment),
                            "PERIOD_MONTH" => $period["month"],
                            "PERIOD_YEAR" => $period["year"],
                            "CREATE_ON" => Dates::get_current_millis(),
                            "IS_ACTIVE" => 1
                        ])
                        ->insert() > 0;
    }

    public static function checkTableLimit($limitKey, $tableName, $where = ["IS_ACTIVE" => 1], $increment = 1) {
        $limit = self::getLimit($limitKey);
        if ($limit < 0) {
            return TRUE;
        }

        $used = self::getTableUsage($tableName, $where);
        return ($used + intval($increment)) <= $limit;
    }

    public static function getTableUsage($tableName, $where = ["IS_ACTIVE" => 1]) {
        try {
            $db = new DbCompanyLoader(Config::getDatabase());
            $query = $db->count("*", $tableName);
            if (is_array($where) && count($where) > 0) {
                $query->where($where);
            }
            $row = $query->fetchRow();
            return $row ? intval($row["TOTAL"]) : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    public static function getAvailablePlans() {
        if (!self::tablesReady()) {
            return [];
        }

        $db = new DbCompanyLoader(Config::getDatabase());
        $rows = $db->select([" * "], tableName::PLANS)
                ->where(["IS_ACTIVE" => 1])
                ->order("DISPLAY_ORDER", "ASC")
                ->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    public static function getUsageSummary() {
        $limits = [
                self::LIMIT_SALES_INVOICE_MONTHLY => [
                        "label" => "Sales invoices this month",
                        "used" => self::getUsage(self::LIMIT_SALES_INVOICE_MONTHLY)
                ],
                self::LIMIT_PURCHASE_INVOICE_MONTHLY => [
                        "label" => "Purchase invoices this month",
                        "used" => self::getUsage(self::LIMIT_PURCHASE_INVOICE_MONTHLY)
                ],
                self::LIMIT_PRODUCTS_TOTAL => [
                        "label" => "Products",
                        "used" => self::getTableUsage(tableName::T_INVENTORY_MASTER)
                ],
                self::LIMIT_LEDGERS_TOTAL => [
                        "label" => "Ledgers and customers",
                        "used" => self::getTableUsage(tableName::T_LEDGER_MASTER)
                ],
                self::LIMIT_USERS_TOTAL => [
                        "label" => "Users",
                        "used" => self::getTableUsage(tableName::T_USERS)
                ],
                self::LIMIT_WHATSAPP_MONTHLY => [
                        "label" => "WhatsApp messages this month",
                        "used" => self::getUsage(self::LIMIT_WHATSAPP_MONTHLY)
                ],
                self::LIMIT_AI_IMPORT_MONTHLY => [
                        "label" => "AI imports this month",
                        "used" => self::getUsage(self::LIMIT_AI_IMPORT_MONTHLY)
                ]
        ];

        foreach ($limits as $key => $limit) {
            $limits[$key]["limit"] = self::getLimit($key);
            $limits[$key]["percent"] = self::usagePercent($limit["used"], $limits[$key]["limit"]);
        }

        return $limits;
    }

    public static function getSubscriptionStatus() {
        if (self::$subscriptionStatus !== NULL) {
            return self::$subscriptionStatus;
        }

        self::$subscriptionStatus = [
                "HAS_BILLING" => self::tablesReady() ? 1 : 0,
                "IS_ACTIVE" => 0,
                "IS_TRIAL" => 0,
                "IS_EXPIRED" => 0,
                "STATUS" => "FREE",
                "PLAN_ID" => 0,
                "VALID_TILL" => 0,
                "DAYS_LEFT" => 0,
                "RENEWAL_REMINDER" => 0,
                "REMINDER_LEVEL" => 0,
                "REMINDER_MESSAGE" => "",
                "MESSAGE" => ""
        ];

        if (!self::tablesReady()) {
            self::$subscriptionStatus["STATUS"] = "UNKNOWN";
            self::$subscriptionStatus["MESSAGE"] = "Billing tables are not ready.";
            return self::$subscriptionStatus;
        }

        $now = Dates::get_current_millis();
        $activeSubscription = self::getActiveSubscription();
        if ($activeSubscription) {
            $endsOn = intval($activeSubscription["ENDS_ON"]);
            self::$subscriptionStatus["IS_ACTIVE"] = 1;
            self::$subscriptionStatus["IS_TRIAL"] = strtoupper($activeSubscription["STATUS"]) === self::STATUS_TRIAL ? 1 : 0;
            self::$subscriptionStatus["STATUS"] = strtoupper($activeSubscription["STATUS"]);
            self::$subscriptionStatus["PLAN_ID"] = intval($activeSubscription["PLAN_ID"]);
            self::$subscriptionStatus["VALID_TILL"] = $endsOn;
            self::$subscriptionStatus["DAYS_LEFT"] = self::daysLeft($endsOn, $now);

            if (self::isFreePlanId(intval($activeSubscription["PLAN_ID"]))) {
                $expiredPremium = self::getLatestExpiredPremiumSubscription($now);
                if ($expiredPremium) {
                    self::$subscriptionStatus["IS_EXPIRED"] = 1;
                    self::$subscriptionStatus["STATUS"] = "EXPIRED";
                    self::$subscriptionStatus["EXPIRED_PLAN_ID"] = intval($expiredPremium["PLAN_ID"]);
                    self::$subscriptionStatus["VALID_TILL"] = intval($expiredPremium["ENDS_ON"]);
                    self::$subscriptionStatus["DAYS_LEFT"] = self::daysLeft(intval($expiredPremium["ENDS_ON"]), $now);
                    self::$subscriptionStatus["MESSAGE"] = "Your premium subscription has expired. Access is now limited to the Free plan.";
                    return self::$subscriptionStatus;
                }
            }

            self::applyRenewalReminder();
            return self::$subscriptionStatus;
        }

        $latestSubscription = self::getLatestExpiredPremiumSubscription($now);
        if ($latestSubscription) {
            self::$subscriptionStatus["IS_EXPIRED"] = 1;
            self::$subscriptionStatus["STATUS"] = "EXPIRED";
            self::$subscriptionStatus["EXPIRED_PLAN_ID"] = intval($latestSubscription["PLAN_ID"]);
            self::$subscriptionStatus["VALID_TILL"] = intval($latestSubscription["ENDS_ON"]);
            self::$subscriptionStatus["MESSAGE"] = "Your premium subscription has expired. Access is now limited to the Free plan.";
            return self::$subscriptionStatus;
        }

        $company = Session::getCompany();
        $validTill = isset($company["VALID_TILL"]) ? intval($company["VALID_TILL"]) : 0;
        if ($validTill > 0 && $validTill < $now) {
            self::$subscriptionStatus["IS_EXPIRED"] = 1;
            self::$subscriptionStatus["STATUS"] = "EXPIRED";
            self::$subscriptionStatus["PLAN_ID"] = isset($company["PLAN_ID"]) ? intval($company["PLAN_ID"]) : 0;
            self::$subscriptionStatus["VALID_TILL"] = $validTill;
            self::$subscriptionStatus["MESSAGE"] = "Your subscription has expired. You are currently on the Free plan.";
        }

        return self::$subscriptionStatus;
    }

    private static function applyRenewalReminder() {
        $daysLeft = intval(self::$subscriptionStatus["DAYS_LEFT"]);
        if ($daysLeft < 0 || $daysLeft > 7) {
            return;
        }

        self::$subscriptionStatus["RENEWAL_REMINDER"] = 1;
        self::$subscriptionStatus["REMINDER_LEVEL"] = $daysLeft;
        $label = !empty(self::$subscriptionStatus["IS_TRIAL"]) ? "trial" : "subscription";
        if ($daysLeft === 0) {
            self::$subscriptionStatus["REMINDER_MESSAGE"] = "Your " . $label . " expires today. Renew now to avoid losing premium access.";
            return;
        }

        self::$subscriptionStatus["REMINDER_MESSAGE"] = "Your " . $label . " expires in " . $daysLeft . " day(s). Renew now to avoid losing premium access.";
    }

    public static function getPlanLimitRows($planId) {
        if (!self::tablesReady()) {
            return [];
        }

        $db = new DbCompanyLoader(Config::getDatabase());
        $rows = $db->select([" * "], tableName::PLAN_LIMITS)
                ->filter(" PLAN_ID = ? AND IS_ACTIVE = ? ", [intval($planId), 1])
                ->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    public static function getPlanModuleRows($planId) {
        if (!self::tablesReady()) {
            return [];
        }

        $db = new DbCompanyLoader(Config::getDatabase());
        $rows = $db->select([" * "], tableName::PLAN_MODULES)
                ->filter(" PLAN_ID = ? AND IS_ACTIVE = ? ", [intval($planId), 1])
                ->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    public static function getModuleNames() {
        $modules = [];
        try {
            $db = new DbCompanyLoader(Config::getDatabase());
            $rows = $db->select(["CODE", "NAME"], tableName::MODULES)->where(["IS_ACTIVE" => 1])->fetchAll();
            if (is_array($rows)) {
                foreach ($rows as $row) {
                    $modules[intval($row["CODE"])] = $row["NAME"];
                }
            }
        } catch (Exception $e) {
            
        }
        return $modules;
    }

    public static function limitExceededResponse($limitKey, $usedValue = NULL) {
        return [
                "SUCCESS" => 0,
                "MASSAGE" => "FREE_PLAN_LIMIT_REACHED",
                "UPGRADE_REQUIRED" => 1,
                "LIMIT_KEY" => $limitKey,
                "LIMIT_VALUE" => self::getLimit($limitKey),
                "USED_VALUE" => $usedValue === NULL ? self::getUsage($limitKey) : intval($usedValue)
        ];
    }

    public static function getUsage($limitKey) {
        if (!self::tablesReady()) {
            return 0;
        }

        $period = self::getCurrentPeriod();
        $companyId = intval(Session::getCompanyId());
        if ($companyId <= 0) {
            return 0;
        }

        $db = new DbCompanyLoader(Config::getDatabase());
        $row = $db->select(["USED_COUNT"], tableName::USAGE_COUNTERS)
                ->filter(" COMPANY_ID = ? AND LIMIT_KEY = ? AND PERIOD_MONTH = ? AND PERIOD_YEAR = ? AND IS_ACTIVE = ? ", [
                    $companyId,
                    $limitKey,
                    $period["month"],
                    $period["year"],
                    1
                ])
                ->fetchRow();

        return $row ? intval($row["USED_COUNT"]) : 0;
    }

    public static function getCurrentPlan() {
        if (self::$plan !== NULL) {
            return self::$plan;
        }

        self::$plan = FALSE;
        $companyId = intval(Session::getCompanyId());
        if ($companyId <= 0) {
            return self::$plan;
        }

        $db = new DbCompanyLoader(Config::getDatabase());
        $subscription = self::getActiveSubscription();

        if ($subscription) {
            $plan = $db->select([" * "], tableName::PLANS)
                    ->filter(" ID = ? AND IS_ACTIVE = ? ", [intval($subscription["PLAN_ID"]), 1])
                    ->fetchRow();
            if ($plan) {
                self::$plan = $plan;
                return self::$plan;
            }
        }

        $company = Session::getCompany();
        if (isset($company["PLAN_ID"]) && intval($company["PLAN_ID"]) > 0 && self::isCompanyPlanStillValid($company)) {
            $plan = $db->select([" * "], tableName::PLANS)
                    ->filter(" ID = ? AND IS_ACTIVE = ? ", [intval($company["PLAN_ID"]), 1])
                    ->fetchRow();
            if ($plan) {
                self::$plan = $plan;
                return self::$plan;
            }
        }

        $freePlan = $db->select([" * "], tableName::PLANS)
                ->filter(" CODE = ? AND IS_ACTIVE = ? ", [self::PLAN_FREE, 1])
                ->fetchRow();
        self::$plan = $freePlan ? $freePlan : FALSE;
        return self::$plan;
    }

    private static function getPlanModules($planId) {
        if (self::$planModules !== NULL) {
            return self::$planModules;
        }

        self::$planModules = [];
        if ($planId <= 0) {
            return self::$planModules;
        }

        $db = new DbCompanyLoader(Config::getDatabase());
        $rows = $db->select([" * "], tableName::PLAN_MODULES)
                ->filter(" PLAN_ID = ? AND IS_ACTIVE = ? ", [$planId, 1])
                ->fetchAll();

        if (is_array($rows)) {
            foreach ($rows as $row) {
                self::$planModules[intval($row["MODULE_CODE"])] = $row;
            }
        }

        return self::$planModules;
    }

    private static function getPlanLimits($planId) {
        if (self::$planLimits !== NULL) {
            return self::$planLimits;
        }

        self::$planLimits = [];
        if ($planId <= 0) {
            return self::$planLimits;
        }

        $db = new DbCompanyLoader(Config::getDatabase());
        $rows = $db->select([" * "], tableName::PLAN_LIMITS)
                ->filter(" PLAN_ID = ? AND IS_ACTIVE = ? ", [$planId, 1])
                ->fetchAll();

        if (is_array($rows)) {
            foreach ($rows as $row) {
                self::$planLimits[$row["LIMIT_KEY"]] = $row;
            }
        }

        return self::$planLimits;
    }

    private static function hasActiveModuleAddon($moduleCode) {
        if (self::$moduleAddons === NULL) {
            self::$moduleAddons = [];
            $companyId = intval(Session::getCompanyId());
            if ($companyId <= 0) {
                return FALSE;
            }

            $now = Dates::get_current_millis();
            $db = new DbCompanyLoader(Config::getDatabase());
            $rows = $db->select([" * "], tableName::COMPANY_MODULE_SUBSCRIPTIONS)
                    ->filter(" COMPANY_ID = ? AND STATUS IN (?, ?) AND IS_ACTIVE = ? AND (ENDS_ON = ? OR ENDS_ON >= ?) ", [
                        $companyId,
                        self::STATUS_ACTIVE,
                        self::STATUS_TRIAL,
                        1,
                        0,
                        $now
                    ])
                    ->fetchAll();

            if (is_array($rows)) {
                foreach ($rows as $row) {
                    self::$moduleAddons[intval($row["MODULE_CODE"])] = $row;
                }
            }
        }

        return array_key_exists(intval($moduleCode), self::$moduleAddons);
    }

    private static function getActiveSubscription() {
        if (self::$activeSubscription !== NULL) {
            return self::$activeSubscription;
        }

        self::$activeSubscription = FALSE;
        if (!self::tablesReady()) {
            return self::$activeSubscription;
        }

        $companyId = intval(Session::getCompanyId());
        if ($companyId <= 0) {
            return self::$activeSubscription;
        }

        $now = Dates::get_current_millis();
        $db = new DbCompanyLoader(Config::getDatabase());
        $subscription = $db->select([" * "], tableName::COMPANY_SUBSCRIPTIONS)
                ->filter(" COMPANY_ID = ? AND STATUS IN (?, ?) AND IS_ACTIVE = ? AND (ENDS_ON = ? OR ENDS_ON >= ?) ", [
                    $companyId,
                    self::STATUS_ACTIVE,
                    self::STATUS_TRIAL,
                    1,
                    0,
                    $now
                ])
                ->order("ID", "DESC")
                ->fetchRow();

        self::$activeSubscription = $subscription ? $subscription : FALSE;
        return self::$activeSubscription;
    }

    private static function getLatestSubscription() {
        if (self::$latestSubscription !== NULL) {
            return self::$latestSubscription;
        }

        self::$latestSubscription = FALSE;
        if (!self::tablesReady()) {
            return self::$latestSubscription;
        }

        $companyId = intval(Session::getCompanyId());
        if ($companyId <= 0) {
            return self::$latestSubscription;
        }

        $db = new DbCompanyLoader(Config::getDatabase());
        $subscription = $db->select([" * "], tableName::COMPANY_SUBSCRIPTIONS)
                ->filter(" COMPANY_ID = ? AND STATUS IN (?, ?) ", [
                    $companyId,
                    self::STATUS_ACTIVE,
                    self::STATUS_TRIAL
                ])
                ->order("ID", "DESC")
                ->fetchRow();

        self::$latestSubscription = $subscription ? $subscription : FALSE;
        return self::$latestSubscription;
    }

    private static function getLatestExpiredPremiumSubscription($now) {
        if (!self::tablesReady()) {
            return FALSE;
        }

        $companyId = intval(Session::getCompanyId());
        if ($companyId <= 0) {
            return FALSE;
        }

        $freePlanId = self::getFreePlanId();
        $db = new DbCompanyLoader(Config::getDatabase());
        $subscription = $db->select([" * "], tableName::COMPANY_SUBSCRIPTIONS)
                ->filter(" COMPANY_ID = ? AND STATUS IN (?, ?) AND IS_ACTIVE = ? AND ENDS_ON > ? AND ENDS_ON < ? AND PLAN_ID != ? ", [
                    $companyId,
                    self::STATUS_ACTIVE,
                    self::STATUS_TRIAL,
                    1,
                    0,
                    intval($now),
                    intval($freePlanId)
                ])
                ->order("ENDS_ON", "DESC")
                ->fetchRow();

        return $subscription ? $subscription : FALSE;
    }

    private static function isFreePlanId($planId) {
        $freePlanId = self::getFreePlanId();
        return intval($freePlanId) > 0 && intval($planId) === intval($freePlanId);
    }

    private static function getFreePlanId() {
        try {
            if (!self::tablesReady()) {
                return 0;
            }
            $db = new DbCompanyLoader(Config::getDatabase());
            $row = $db->select(["ID"], tableName::PLANS)
                    ->where(["CODE" => self::PLAN_FREE, "IS_ACTIVE" => 1])
                    ->fetchRow();
            return $row ? intval($row["ID"]) : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    private static function isCompanyPlanStillValid($company) {
        $validTill = isset($company["VALID_TILL"]) ? intval($company["VALID_TILL"]) : 0;
        return $validTill === 0 || $validTill >= Dates::get_current_millis();
    }

    private static function isSubscriptionExpired($subscription, $now) {
        $endsOn = isset($subscription["ENDS_ON"]) ? intval($subscription["ENDS_ON"]) : 0;
        return $endsOn > 0 && $endsOn < intval($now);
    }

    private static function daysLeft($endsOn, $now) {
        $endsOn = intval($endsOn);
        if ($endsOn <= 0) {
            return -1;
        }
        return max(0, intval(ceil(($endsOn - intval($now)) / (24 * 60 * 60 * 1000))));
    }

    private static function tablesReady() {
        if (self::$tablesReady !== NULL) {
            return self::$tablesReady;
        }

        try {
            $database = Config::getDatabase();
            $db = new DbCompanyLoader($database);
            self::$tablesReady = self::requiredBillingTablesReady($db);

            if ((!self::$tablesReady || !self::defaultPlansReady($db)) && class_exists("BillingDefaults")) {
                BillingDefaults::seed($database, intval(Session::getAppUserId()), FALSE, intval(Session::getCompanyId()));
                $db = new DbCompanyLoader($database);
                self::$tablesReady = self::requiredBillingTablesReady($db) && self::defaultPlansReady($db);
                if (!self::$tablesReady) {
                    BillingDefaults::seed($database, intval(Session::getAppUserId()), TRUE, intval(Session::getCompanyId()));
                    $db = new DbCompanyLoader($database);
                    self::$tablesReady = self::requiredBillingTablesReady($db) && self::defaultPlansReady($db);
                }
            }

            if (self::$tablesReady && class_exists("BillingDefaults")) {
                BillingDefaults::ensureFreeSubscription($database, intval(Session::getCompanyId()), intval(Session::getAppUserId()));
            }
        } catch (Exception $e) {
            self::$tablesReady = FALSE;
        }

        return self::$tablesReady;
    }

    private static function requiredBillingTablesReady($db) {
        return $db->tableExists(tableName::PLANS)
                && $db->tableExists(tableName::PLAN_MODULES)
                && $db->tableExists(tableName::PLAN_LIMITS)
                && $db->tableExists(tableName::COMPANY_SUBSCRIPTIONS)
                && $db->tableExists(tableName::COMPANY_MODULE_SUBSCRIPTIONS)
                && $db->tableExists(tableName::USAGE_COUNTERS)
                && $db->tableExists(tableName::BILLING_INVOICES)
                && $db->tableExists(tableName::PAYMENTS)
                && $db->tableExists(tableName::UPGRADE_REQUESTS);
    }

    private static function defaultPlansReady($db) {
        try {
            if (class_exists("BillingDefaults") && method_exists("BillingDefaults", "defaultSeedReadiness")) {
                $database = Config::getDatabase();
                $readiness = BillingDefaults::defaultSeedReadiness($database);
                return !empty($readiness["READY"]);
            }

            foreach ([tableName::PLANS, tableName::PLAN_MODULES, tableName::PLAN_LIMITS] as $table) {
                if (!$db->tableExists($table)) {
                    return FALSE;
                }
                $row = $db->select(["COUNT(*) AS TOTAL"], $table)
                        ->where(["IS_ACTIVE" => 1])
                        ->fetchRow();
                if (!$row || intval($row["TOTAL"]) <= 0) {
                    return FALSE;
                }
            }

            return TRUE;
        } catch (Exception $e) {
            return FALSE;
        }
    }

    private static function getCurrentPeriod() {
        return [
                "month" => intval(date("n")),
                "year" => intval(date("Y"))
        ];
    }

    private static function usagePercent($used, $limit) {
        if (intval($limit) < 0) {
            return 0;
        }
        if (intval($limit) === 0) {
            return intval($used) > 0 ? 100 : 0;
        }
        return min(100, round((intval($used) / intval($limit)) * 100));
    }

}
