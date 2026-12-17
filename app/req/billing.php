<?php

class billing extends Controller {

    private $database = NULL;
    private $userId = 1;
    private $platformBillingAppCode = "SAAS_RAZORPAY";
    private $billingEmailAppCode = "SYSTEM_EMAIL";
    private $lastBillingSetup = [];

    public function plans() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = [
                "SUCCESS" => 0,
                "MASSAGE" => "TXN_FAILED",
                "PLANS" => [],
                "MODULES" => [],
                "LIMITS" => [],
                "PLAN_MODULES" => []
        ];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        if (!$this->billing_tables_ready()) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $plans = $db->select([" * "], tableName::PLANS)->order("DISPLAY_ORDER", "ASC")->fetchAll();
        $modules = $db->select(["ID", "CODE", "NAME", "MONTHLY", "YEARLY", "STATUS"], tableName::MODULES)
                ->where(["IS_ACTIVE" => 1])
                ->order("CODE", "ASC")
                ->fetchAll();
        $limits = $db->select([" * "], tableName::PLAN_LIMITS)->where(["IS_ACTIVE" => 1])->fetchAll();
        $planModules = $db->select([" * "], tableName::PLAN_MODULES)->where(["IS_ACTIVE" => 1])->fetchAll();

        $response["SUCCESS"] = count($plans);
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["PLANS"] = is_array($plans) ? $plans : [];
        $response["MODULES"] = is_array($modules) ? $modules : [];
        $response["LIMITS"] = is_array($limits) ? $limits : [];
        $response["PLAN_MODULES"] = is_array($planModules) ? $planModules : [];
        echo json_encode($response);
    }

    public function seed_default_plans() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $overwrite = isset($arr["OVERWRITE"]) && intval($arr["OVERWRITE"]) === 1;
        $response = BillingDefaults::seed($this->database, $this->userId, $overwrite, intval($auth->getId()));
        echo json_encode($response);
    }

    public function seed_default_plans_for_company() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $companyId = isset($arr["COMPANY_ID"]) ? intval($arr["COMPANY_ID"]) : 0;
        $target = $this->get_company_database($companyId);
        if (!$target["database"]) {
            $response["MASSAGE"] = "COMPANY_DATABASE_NOT_READY";
            echo json_encode($response);
            return;
        }

        $overwrite = isset($arr["OVERWRITE"]) && intval($arr["OVERWRITE"]) === 1;
        $response = BillingDefaults::seed($target["database"], $this->userId, $overwrite, $companyId);
        $response["COMPANY_ID"] = $companyId;
        $response["COMPANY_NAME"] = isset($target["company"]["COMPANY_NAME"]) ? $target["company"]["COMPANY_NAME"] : "";
        echo json_encode($response);
    }

    public function seed_default_plans_all_companies() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->userId = $auth->getUid();

        $response = [
                "SUCCESS" => 0,
                "MASSAGE" => "TXN_FAILED",
                "TOTAL" => 0,
                "SEEDED" => 0,
                "SKIPPED" => 0,
                "FAILED" => 0,
                "RS" => []
        ];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }
        $overwrite = isset($arr["OVERWRITE"]) && intval($arr["OVERWRITE"]) === 1;

        $serverDb = new DbCompanyLoader(Config::getServerDb());
        $companies = $serverDb->select([
                    "ID", "COMPANY_NAME", "IS_DATABASE", "DATABASE_NAME", "HOST_NAME", "DB_USER_NAME", "DB_PASSWORD"
                ], tableName::SV_T_COMPANY)
                ->filter(" APP_NAME = ? AND IS_ACTIVE = ? ", [Config::APP_NAME, 1])
                ->order("ID", "DESC")
                ->fetchAll();

        if (is_array($companies)) {
            foreach ($companies as $company) {
                $response["TOTAL"]++;

                if (intval($company["IS_DATABASE"]) <= 0 || empty($company["DATABASE_NAME"])) {
                    $response["SKIPPED"]++;
                    $response["RS"][] = [
                            "COMPANY_ID" => intval($company["ID"]),
                            "COMPANY_NAME" => $company["COMPANY_NAME"],
                            "SUCCESS" => 0,
                            "MASSAGE" => "COMPANY_DATABASE_NOT_READY"
                    ];
                    continue;
                }

                $database = [
                        "HOST_NAME" => $company["HOST_NAME"],
                        "DATABASE_NAME" => $company["DATABASE_NAME"],
                        "DB_USER_NAME" => $company["DB_USER_NAME"],
                        "DB_PASSWORD" => $company["DB_PASSWORD"]
                ];

                $seedResult = BillingDefaults::seed($database, $this->userId, $overwrite, intval($company["ID"]));
                $seedResult["COMPANY_ID"] = intval($company["ID"]);
                $seedResult["COMPANY_NAME"] = $company["COMPANY_NAME"];

                if (intval($seedResult["SUCCESS"]) > 0) {
                    $response["SEEDED"]++;
                } else {
                    $response["FAILED"]++;
                }
                $response["RS"][] = $seedResult;
            }
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "DEFAULT_PLANS_SEEDED_FOR_COMPANIES";
        echo json_encode($response);
    }

    public function save_plan() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        if (!$this->billing_tables_ready()) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
        unset($arr["ID"]);

        $columns = [
                "CODE" => isset($arr["CODE"]) ? strtoupper(trim($arr["CODE"])) : "",
                "NAME" => isset($arr["NAME"]) ? trim($arr["NAME"]) : "",
                "DESCRIPTION" => isset($arr["DESCRIPTION"]) ? trim($arr["DESCRIPTION"]) : "",
                "MONTHLY_PRICE" => isset($arr["MONTHLY_PRICE"]) ? floatval($arr["MONTHLY_PRICE"]) : 0,
                "YEARLY_PRICE" => isset($arr["YEARLY_PRICE"]) ? floatval($arr["YEARLY_PRICE"]) : 0,
                "TRIAL_DAYS" => isset($arr["TRIAL_DAYS"]) ? intval($arr["TRIAL_DAYS"]) : 0,
                "IS_PUBLIC" => isset($arr["IS_PUBLIC"]) ? intval($arr["IS_PUBLIC"]) : 1,
                "DISPLAY_ORDER" => isset($arr["DISPLAY_ORDER"]) ? intval($arr["DISPLAY_ORDER"]) : 0,
                "IS_ACTIVE" => isset($arr["IS_ACTIVE"]) ? intval($arr["IS_ACTIVE"]) : 1
        ];

        if ($columns["CODE"] === "" || $columns["NAME"] === "") {
            $response["MASSAGE"] = "PLAN_CODE_NAME_REQUIRED";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanySave($this->database);
        if ($id > 0) {
            $columns["UPDATE_ON"] = Dates::get_current_millis();
            $columns["UPDATE_BY"] = $this->userId;
            $ok = $db->set_table(tableName::PLANS)->set_columns($columns)->update(["ID" => $id]);
            if ($ok > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_UPDATED";
            }
        } else {
            $check = new DbCompanyLoader($this->database);
            $exists = $check->select(["ID"], tableName::PLANS)->where(["CODE" => $columns["CODE"]])->fetchRow();
            if ($exists) {
                $response["MASSAGE"] = "PLAN_CODE_EXISTS";
                echo json_encode($response);
                return;
            }
            $columns["CREATE_ON"] = Dates::get_current_millis();
            $columns["CREATE_BY"] = $this->userId;
            $save = $db->set_table(tableName::PLANS)->set_columns($columns)->insert();
            if ($save > 0) {
                $response["SUCCESS"] = $save;
                $response["MASSAGE"] = "TXN_INSERTED";
            }
        }

        echo json_encode($response);
    }

    public function save_limit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        if (!$this->billing_tables_ready()) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $planId = isset($arr["PLAN_ID"]) ? intval($arr["PLAN_ID"]) : 0;
        $limitKey = isset($arr["LIMIT_KEY"]) ? trim($arr["LIMIT_KEY"]) : "";
        if ($planId <= 0 || $limitKey === "") {
            $response["MASSAGE"] = "PLAN_LIMIT_REQUIRED";
            echo json_encode($response);
            return;
        }

        $columns = [
                "PLAN_ID" => $planId,
                "LIMIT_KEY" => $limitKey,
                "LIMIT_VALUE" => isset($arr["LIMIT_VALUE"]) ? intval($arr["LIMIT_VALUE"]) : 0,
                "DESCRIPTION" => isset($arr["DESCRIPTION"]) ? trim($arr["DESCRIPTION"]) : "",
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
        ];

        $db = new DbCompanyLoader($this->database);
        $exists = $db->select(["ID"], tableName::PLAN_LIMITS)
                ->where(["PLAN_ID" => $planId, "LIMIT_KEY" => $limitKey])
                ->fetchRow();

        $save = new DbCompanySave($this->database);
        if ($exists) {
            $ok = $save->set_table(tableName::PLAN_LIMITS)->set_columns($columns)->update(["ID" => $exists["ID"]]);
            if ($ok > 0) {
                $response["SUCCESS"] = $exists["ID"];
                $response["MASSAGE"] = "TXN_UPDATED";
            }
        } else {
            $columns["CREATE_ON"] = Dates::get_current_millis();
            $columns["CREATE_BY"] = $this->userId;
            $id = $save->set_table(tableName::PLAN_LIMITS)->set_columns($columns)->insert();
            if ($id > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_INSERTED";
            }
        }

        echo json_encode($response);
    }

    public function save_plan_module() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        if (!$this->billing_tables_ready()) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $planId = isset($arr["PLAN_ID"]) ? intval($arr["PLAN_ID"]) : 0;
        $moduleCode = isset($arr["MODULE_CODE"]) ? intval($arr["MODULE_CODE"]) : 0;
        if ($planId <= 0 || $moduleCode <= 0) {
            $response["MASSAGE"] = "PLAN_MODULE_REQUIRED";
            echo json_encode($response);
            return;
        }

        $columns = [
                "PLAN_ID" => $planId,
                "MODULE_CODE" => $moduleCode,
                "IS_ENABLED" => isset($arr["IS_ENABLED"]) ? intval($arr["IS_ENABLED"]) : 0,
                "MONTHLY_PRICE" => isset($arr["MONTHLY_PRICE"]) ? floatval($arr["MONTHLY_PRICE"]) : 0,
                "YEARLY_PRICE" => isset($arr["YEARLY_PRICE"]) ? floatval($arr["YEARLY_PRICE"]) : 0,
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
        ];

        $db = new DbCompanyLoader($this->database);
        $exists = $db->select(["ID"], tableName::PLAN_MODULES)
                ->where(["PLAN_ID" => $planId, "MODULE_CODE" => $moduleCode])
                ->fetchRow();

        $save = new DbCompanySave($this->database);
        if ($exists) {
            $ok = $save->set_table(tableName::PLAN_MODULES)->set_columns($columns)->update(["ID" => $exists["ID"]]);
            if ($ok > 0) {
                $response["SUCCESS"] = $exists["ID"];
                $response["MASSAGE"] = "TXN_UPDATED";
            }
        } else {
            $columns["CREATE_ON"] = Dates::get_current_millis();
            $columns["CREATE_BY"] = $this->userId;
            $id = $save->set_table(tableName::PLAN_MODULES)->set_columns($columns)->insert();
            if ($id > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_INSERTED";
            }
        }

        echo json_encode($response);
    }

    public function companies() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader(Config::getServerDb());
        $rows = $db->select([
                    "ID", "UUID", "APP_NAME", "COMPANY_NAME", "EMAIL", "PHONE_NO",
                    "IS_DATABASE", "DATABASE_NAME", "VALID_TILL", "PLAN_ID", "IS_LICENCED",
                    "LAST_ACTIVE", "REGISTER_ON", "IS_ACTIVE"
                ], tableName::SV_T_COMPANY)
                ->filter(" APP_NAME = ? ", [Config::APP_NAME])
                ->order("ID", "DESC")
                ->fetchAll();

        $response["SUCCESS"] = is_array($rows) ? count($rows) : 0;
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["RS"] = is_array($rows) ? $rows : [];
        echo json_encode($response);
    }

    public function renewal_reminders() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $now = Dates::get_current_millis();
        $day = 24 * 60 * 60 * 1000;
        $expiredSince = $now - (30 * $day);
        $reminderTill = $now + (7 * $day);

        $db = new DbCompanyLoader(Config::getServerDb());
        $rows = $db->select([
                    "ID", "COMPANY_NAME", "EMAIL", "PHONE_NO", "DATABASE_NAME",
                    "VALID_TILL", "PLAN_ID", "IS_ACTIVE"
                ], tableName::SV_T_COMPANY)
                ->filter(" APP_NAME = ? AND IS_ACTIVE = ? AND VALID_TILL >= ? AND VALID_TILL <= ? ", [Config::APP_NAME, 1, $expiredSince, $reminderTill])
                ->order("VALID_TILL", "ASC")
                ->limit(50)
                ->fetchAll();

        $reminders = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $validTill = intval($row["VALID_TILL"]);
                $daysLeft = $validTill < $now ? -1 * max(1, intval(ceil(($now - $validTill) / $day))) : max(0, intval(ceil(($validTill - $now) / $day)));
                $status = "DUE_SOON";
                $level = $daysLeft;
                if ($validTill < $now) {
                    $status = "EXPIRED";
                    $level = 0;
                } elseif ($daysLeft === 0) {
                    $status = "DUE_TODAY";
                }

                $row["DAYS_LEFT"] = $daysLeft;
                $row["REMINDER_LEVEL"] = $level;
                $row["REMINDER_STATUS"] = $status;
                $row["MESSAGE"] = $this->renewal_reminder_message($row);
                $reminders[] = $row;
            }
        }

        $response["SUCCESS"] = count($reminders);
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $reminders;
        echo json_encode($response);
    }

    public function billing_email_reminders() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if (!$isAuth) {
            echo json_encode($this->response_with_rs(-1, "UNAUTHORIZED", []));
            return;
        }

        $candidates = $this->billing_email_reminder_candidates("ALL");
        $queued = [];
        if ($this->ensure_billing_email_outbox()) {
            $queuedRows = (new DbCompanyLoader(Config::getServerDb()))->select([" * "], tableName::SYSTEM_EMAIL_OUTBOX)
                    ->filter(" RELATED_TYPE LIKE ? AND IS_ACTIVE = ? ", ["SAAS_BILLING_%", 1])
                    ->order("ID", "DESC")
                    ->limit(25)
                    ->fetchAll();
            $queued = is_array($queuedRows) ? $queuedRows : [];
        }

        echo json_encode($this->response_with_rs(1, "TXN_SUCCESS", [
            "CANDIDATES" => $candidates,
            "QUEUED" => $queued
        ]));
    }

    public function queue_billing_email_reminders() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = [
                "SUCCESS" => 0,
                "MASSAGE" => "TXN_FAILED",
                "QUEUED" => 0,
                "SKIPPED" => 0,
                "RS" => []
        ];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        if (!$this->ensure_billing_email_outbox()) {
            $response["MASSAGE"] = "SYSTEM_EMAIL_OUTBOX_NOT_READY";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }
        $type = isset($arr["TYPE"]) ? strtoupper(trim($arr["TYPE"])) : "ALL";
        $candidates = $this->billing_email_reminder_candidates($type);
        foreach ($candidates as $candidate) {
            $id = $this->queue_billing_email_candidate($candidate);
            if ($id > 0) {
                $response["QUEUED"]++;
                $candidate["OUTBOX_ID"] = $id;
                $response["RS"][] = $candidate;
            } else {
                $response["SKIPPED"]++;
            }
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "EMAIL_REMINDERS_QUEUED";
        echo json_encode($response);
    }

    public function saas_dashboard() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();

        $response = [
                "SUCCESS" => 0,
                "MASSAGE" => "TXN_FAILED",
                "SUMMARY" => [],
                "EXPIRING" => [],
                "UNPAID_INVOICES" => []
        ];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $now = Dates::get_current_millis();
        $day = 24 * 60 * 60 * 1000;
        $nextSeven = $now + (7 * $day);
        $summary = [
                "TOTAL_COMPANIES" => 0,
                "FREE_COMPANIES" => 0,
                "PAID_COMPANIES" => 0,
                "TRIAL_COMPANIES" => 0,
                "EXPIRED_COMPANIES" => 0,
                "EXPIRING_7_DAYS" => 0,
                "UNPAID_INVOICES" => 0,
                "MRR" => 0,
                "PAID_THIS_MONTH" => 0
        ];

        $serverDb = new DbCompanyLoader(Config::getServerDb());
        $companies = $serverDb->select([
                    "ID", "COMPANY_NAME", "EMAIL", "PHONE_NO", "IS_DATABASE", "DATABASE_NAME",
                    "HOST_NAME", "DB_USER_NAME", "DB_PASSWORD", "VALID_TILL", "PLAN_ID", "IS_ACTIVE"
                ], tableName::SV_T_COMPANY)
                ->filter(" APP_NAME = ? AND IS_ACTIVE = ? ", [Config::APP_NAME, 1])
                ->order("ID", "DESC")
                ->fetchAll();

        $expiring = [];
        $unpaidInvoices = [];
        $monthStart = strtotime(date("Y-m-01 00:00:00")) * 1000;
        $monthEnd = strtotime(date("Y-m-t 23:59:59")) * 1000;

        if (is_array($companies)) {
            $summary["TOTAL_COMPANIES"] = count($companies);
            foreach ($companies as $company) {
                $validTill = intval($company["VALID_TILL"]);
                if ($validTill > 0 && $validTill < $now) {
                    $summary["EXPIRED_COMPANIES"]++;
                }
                if ($validTill >= $now && $validTill <= $nextSeven) {
                    $summary["EXPIRING_7_DAYS"]++;
                    $company["DAYS_LEFT"] = max(0, intval(ceil(($validTill - $now) / $day)));
                    $expiring[] = $company;
                }

                if (intval($company["IS_DATABASE"]) <= 0 || empty($company["DATABASE_NAME"])) {
                    $summary["FREE_COMPANIES"]++;
                    continue;
                }

                $database = [
                        "HOST_NAME" => $company["HOST_NAME"],
                        "DATABASE_NAME" => $company["DATABASE_NAME"],
                        "DB_USER_NAME" => $company["DB_USER_NAME"],
                        "DB_PASSWORD" => $company["DB_PASSWORD"]
                ];

                if (!$this->billing_tables_ready_for($database)) {
                    $summary["FREE_COMPANIES"]++;
                    continue;
                }

                $companyDb = new DbCompanyLoader($database);
                $subscription = $companyDb->select([" * "], tableName::COMPANY_SUBSCRIPTIONS)
                        ->filter(" COMPANY_ID = ? AND STATUS IN (?, ?) AND IS_ACTIVE = ? AND (ENDS_ON = ? OR ENDS_ON >= ?) ", [
                            intval($company["ID"]),
                            Entitlement::STATUS_ACTIVE,
                            Entitlement::STATUS_TRIAL,
                            1,
                            0,
                            $now
                        ])
                        ->order("ID", "DESC")
                        ->fetchRow();

                if ($subscription && intval($subscription["PLAN_ID"]) > 0) {
                    $plan = $companyDb->select(["CODE"], tableName::PLANS)
                            ->where(["ID" => intval($subscription["PLAN_ID"])])
                            ->fetchRow();
                    $planCode = $plan && isset($plan["CODE"]) ? strtoupper(trim($plan["CODE"])) : "";
                    if (strtoupper($subscription["STATUS"]) === Entitlement::STATUS_TRIAL) {
                        $summary["TRIAL_COMPANIES"]++;
                    } elseif ($planCode === Entitlement::PLAN_FREE || floatval($subscription["AMOUNT"]) <= 0) {
                        $summary["FREE_COMPANIES"]++;
                    } else {
                        $summary["PAID_COMPANIES"]++;
                        $summary["MRR"] += $this->monthly_recurring_amount($subscription);
                    }
                } else {
                    $summary["FREE_COMPANIES"]++;
                }

                $invoices = $companyDb->select([" * "], tableName::BILLING_INVOICES)
                        ->filter(" COMPANY_ID = ? AND STATUS IN (?, ?) AND IS_ACTIVE = ? ", [intval($company["ID"]), "UNPAID", "PARTIAL", 1])
                        ->order("ID", "DESC")
                        ->fetchAll();
                if (is_array($invoices)) {
                    foreach ($invoices as $invoice) {
                        $summary["UNPAID_INVOICES"]++;
                        $invoice["COMPANY_NAME"] = $company["COMPANY_NAME"];
                        $unpaidInvoices[] = $invoice;
                    }
                }

                $paidRows = $companyDb->select(["SUM(AMOUNT) AS TOTAL"], tableName::PAYMENTS)
                        ->filter(" COMPANY_ID = ? AND STATUS = ? AND IS_ACTIVE = ? AND PAYMENT_ON >= ? AND PAYMENT_ON <= ? ", [
                            intval($company["ID"]),
                            "PAID",
                            1,
                            $monthStart,
                            $monthEnd
                        ])
                        ->fetchRow();
                if ($paidRows && $paidRows["TOTAL"] !== NULL) {
                    $summary["PAID_THIS_MONTH"] += floatval($paidRows["TOTAL"]);
                }
            }
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["SUMMARY"] = $summary;
        $response["EXPIRING"] = array_slice($expiring, 0, 10);
        $response["UNPAID_INVOICES"] = array_slice($unpaidInvoices, 0, 10);
        echo json_encode($response);
    }

    public function company_subscription($companyId) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();

        $response = [
                "SUCCESS" => 0,
                "MASSAGE" => "TXN_FAILED",
                "COMPANY" => [],
                "PLANS" => [],
                "SUBSCRIPTIONS" => [],
                "MODULES" => [],
                "MODULE_SUBSCRIPTIONS" => [],
                "USAGE" => [],
                "INVOICES" => [],
                "PAYMENTS" => []
        ];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $target = $this->get_company_database(intval($companyId));
        if (!$target["company"]) {
            $response["MASSAGE"] = "COMPANY_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $response["COMPANY"] = $target["company"];
        if (!$target["database"]) {
            $response["MASSAGE"] = "COMPANY_DATABASE_NOT_READY";
            echo json_encode($response);
            return;
        }

        if (!$this->billing_tables_ready_for($target["database"])) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($target["database"]);
        $plans = $db->select([" * "], tableName::PLANS)->where(["IS_ACTIVE" => 1])->order("DISPLAY_ORDER", "ASC")->fetchAll();
        $subscriptions = $db->select([" * "], tableName::COMPANY_SUBSCRIPTIONS)
                ->where(["COMPANY_ID" => intval($companyId), "IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->fetchAll();
        $modules = $db->select(["CODE", "NAME", "MONTHLY", "YEARLY"], tableName::MODULES)
                ->where(["IS_ACTIVE" => 1])
                ->order("CODE", "ASC")
                ->fetchAll();
        $moduleSubscriptions = $db->select([" * "], tableName::COMPANY_MODULE_SUBSCRIPTIONS)
                ->where(["COMPANY_ID" => intval($companyId), "IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->fetchAll();
        $invoices = $db->select([" * "], tableName::BILLING_INVOICES)
                ->where(["COMPANY_ID" => intval($companyId), "IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->fetchAll();
        $payments = $db->select([" * "], tableName::PAYMENTS)
                ->where(["COMPANY_ID" => intval($companyId), "IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->fetchAll();
        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["PLANS"] = is_array($plans) ? $plans : [];
        $response["SUBSCRIPTIONS"] = is_array($subscriptions) ? $subscriptions : [];
        $response["MODULES"] = is_array($modules) ? $modules : [];
        $response["MODULE_SUBSCRIPTIONS"] = is_array($moduleSubscriptions) ? $moduleSubscriptions : [];
        $response["USAGE"] = $this->get_company_usage_summary($target["database"], intval($companyId), $target["company"]);
        $response["INVOICES"] = is_array($invoices) ? $invoices : [];
        $response["PAYMENTS"] = is_array($payments) ? $payments : [];
        echo json_encode($response);
    }

    public function create_upgrade_request() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $response["MASSAGE"] = "PLAN_CHANGE_REQUESTS_DISABLED";
        echo json_encode($response);
        return;
    }

    public function create_plan_checkout_invoice() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $companyId = intval($auth->getId());
        if (!$this->billing_tables_ready_for($this->database, $companyId)) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            $response["BILLING_SETUP"] = $this->lastBillingSetup;
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $planId = isset($arr["PLAN_ID"]) ? intval($arr["PLAN_ID"]) : 0;
        $billingCycle = isset($arr["BILLING_CYCLE"]) ? strtoupper(trim($arr["BILLING_CYCLE"])) : "MONTHLY";
        if ($companyId <= 0 || $planId <= 0) {
            $response["MASSAGE"] = "PLAN_REQUIRED";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $plan = $db->select([" * "], tableName::PLANS)
                ->where(["ID" => $planId, "IS_ACTIVE" => 1])
                ->fetchRow();
        if (!$plan) {
            $response["MASSAGE"] = "PLAN_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $amount = $this->plan_amount_for_cycle($plan, $billingCycle);

        if (!$this->ensure_company_billing_invoice_columns($this->database)) {
            $response["MASSAGE"] = "BILLING_INVOICE_SCHEMA_NOT_READY";
            $response["BILLING_SETUP"] = $this->lastBillingSetup;
            echo json_encode($response);
            return;
        }

        $pending = $db->select([" * "], tableName::COMPANY_SUBSCRIPTIONS)
                ->where(["COMPANY_ID" => $companyId, "PLAN_ID" => $planId, "BILLING_CYCLE" => $billingCycle, "STATUS" => "PENDING_PAYMENT", "IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->fetchRow();

        if ($pending) {
            $invoice = $db->select([" * "], tableName::BILLING_INVOICES)
                    ->where(["COMPANY_ID" => $companyId, "SOURCE_TYPE" => "PLAN_SUBSCRIPTION", "SOURCE_ID" => intval($pending["ID"]), "IS_ACTIVE" => 1])
                    ->order("ID", "DESC")
                    ->fetchRow();
            if ($invoice && strtoupper($invoice["STATUS"]) !== "PAID") {
                $response["SUCCESS"] = intval($invoice["ID"]);
                $response["MASSAGE"] = "PLAN_INVOICE_EXISTS";
                $response["INVOICE_ID"] = intval($invoice["ID"]);
                $response["SUBSCRIPTION_ID"] = intval($pending["ID"]);
                echo json_encode($response);
                return;
            }
        }

        $startsOn = Dates::get_current_millis();
        $endsOn = $this->end_date_for_cycle($billingCycle, $startsOn);
        $subscriptionStatus = $amount > 0 ? "PENDING_PAYMENT" : "ACTIVE";
        $subscriptionColumns = [
                "COMPANY_ID" => $companyId,
                "PLAN_ID" => $planId,
                "BILLING_CYCLE" => $billingCycle,
                "STATUS" => $subscriptionStatus,
                "STARTS_ON" => $startsOn,
                "ENDS_ON" => $endsOn,
                "AMOUNT" => $amount,
                "CREATE_BY" => $this->userId,
                "CREATE_ON" => Dates::get_current_millis(),
                "IS_ACTIVE" => 1
        ];

        if ($subscriptionStatus === "ACTIVE") {
            $this->deactivate_company_subscriptions($this->database, $companyId);
        }

        $save = new DbCompanySave($this->database);
        $subscriptionId = intval($save->set_table(tableName::COMPANY_SUBSCRIPTIONS)->set_columns($subscriptionColumns)->insert());
        if ($subscriptionId <= 0) {
            $response["MASSAGE"] = "SUBSCRIPTION_CREATE_FAILED";
            echo json_encode($response);
            return;
        }

        if ($subscriptionStatus === "ACTIVE") {
            $this->sync_company_plan_to_server($companyId, $planId, $endsOn);
            $response["SUCCESS"] = $subscriptionId;
            $response["MASSAGE"] = "PLAN_ACTIVATED";
            $response["SUBSCRIPTION_ID"] = $subscriptionId;
            echo json_encode($response);
            return;
        }

        $invoiceId = $this->create_or_update_subscription_invoice($this->database, $companyId, $subscriptionId, $subscriptionColumns);
        if ($invoiceId <= 0) {
            $response["MASSAGE"] = "PLAN_INVOICE_CREATE_FAILED";
            echo json_encode($response);
            return;
        }

        $response["SUCCESS"] = $invoiceId;
        $response["MASSAGE"] = "PLAN_INVOICE_CREATED";
        $response["INVOICE_ID"] = $invoiceId;
        $response["SUBSCRIPTION_ID"] = $subscriptionId;
        echo json_encode($response);
    }

    public function approve_upgrade_request() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $response["MASSAGE"] = "PLAN_CHANGE_REQUESTS_DISABLED";
        echo json_encode($response);
        return;
    }

    public function reject_upgrade_request() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $response["MASSAGE"] = "PLAN_CHANGE_REQUESTS_DISABLED";
        echo json_encode($response);
        return;
    }

    public function apply_scheduled_plan_changes() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->userId = $auth->getUid();

        $response = [
                "SUCCESS" => 0,
                "MASSAGE" => "TXN_FAILED",
                "APPLIED" => 0,
                "SKIPPED" => 0,
                "RS" => []
        ];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $serverDb = new DbCompanyLoader(Config::getServerDb());
        $companies = $serverDb->select([
                    "ID", "COMPANY_NAME", "IS_DATABASE", "DATABASE_NAME", "HOST_NAME", "DB_USER_NAME", "DB_PASSWORD"
                ], tableName::SV_T_COMPANY)
                ->filter(" APP_NAME = ? AND IS_ACTIVE = ? ", [Config::APP_NAME, 1])
                ->fetchAll();

        $now = Dates::get_current_millis();
        if (is_array($companies)) {
            foreach ($companies as $company) {
                if (intval($company["IS_DATABASE"]) <= 0 || empty($company["DATABASE_NAME"])) {
                    $response["SKIPPED"]++;
                    continue;
                }

                $database = [
                        "HOST_NAME" => $company["HOST_NAME"],
                        "DATABASE_NAME" => $company["DATABASE_NAME"],
                        "DB_USER_NAME" => $company["DB_USER_NAME"],
                        "DB_PASSWORD" => $company["DB_PASSWORD"]
                ];
                if (!$this->billing_tables_ready_for($database)) {
                    $response["SKIPPED"]++;
                    continue;
                }

                $db = new DbCompanyLoader($database);
                $rows = $db->select([" * "], tableName::COMPANY_SUBSCRIPTIONS)
                        ->filter(" COMPANY_ID = ? AND STATUS = ? AND IS_ACTIVE = ? AND STARTS_ON <= ? ", [
                            intval($company["ID"]),
                            "SCHEDULED",
                            1,
                            $now
                        ])
                        ->order("STARTS_ON", "ASC")
                        ->fetchAll();
                if (!is_array($rows)) {
                    continue;
                }

                foreach ($rows as $row) {
                    $this->deactivate_company_subscriptions($database, intval($company["ID"]), intval($row["ID"]));
                    $save = new DbCompanySave($database);
                    $ok = $save->set_table(tableName::COMPANY_SUBSCRIPTIONS)
                            ->set_columns([
                                "STATUS" => "ACTIVE",
                                "UPDATE_BY" => $this->userId,
                                "UPDATE_ON" => Dates::get_current_millis(),
                                "IS_ACTIVE" => 1
                            ])
                            ->update(["ID" => intval($row["ID"])]);
                    if ($ok > 0) {
                        $row["STATUS"] = "ACTIVE";
                        $invoiceId = $this->create_or_update_subscription_invoice($database, intval($company["ID"]), intval($row["ID"]), $row);
                        $this->sync_company_plan_to_server(intval($company["ID"]), intval($row["PLAN_ID"]), intval($row["ENDS_ON"]));
                        $response["APPLIED"]++;
                        $response["RS"][] = [
                                "COMPANY_ID" => intval($company["ID"]),
                                "COMPANY_NAME" => $company["COMPANY_NAME"],
                                "SUBSCRIPTION_ID" => intval($row["ID"]),
                                "PLAN_ID" => intval($row["PLAN_ID"]),
                                "INVOICE_ID" => $invoiceId
                        ];
                    }
                }
            }
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_SUCCESS";
        echo json_encode($response);
    }

    public function rollover_usage_counters() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $companyId = intval($auth->getId());
        if (!$this->billing_tables_ready_for($this->database, $companyId)) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            $response["BILLING_SETUP"] = $this->lastBillingSetup;
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $month = isset($arr["MONTH"]) ? intval($arr["MONTH"]) : intval(date("n"));
        $year = isset($arr["YEAR"]) ? intval($arr["YEAR"]) : intval(date("Y"));
        $resetCurrent = isset($arr["RESET_CURRENT"]) && intval($arr["RESET_CURRENT"]) === 1;
        $archiveOlderThanMonths = isset($arr["ARCHIVE_OLDER_THAN_MONTHS"]) ? intval($arr["ARCHIVE_OLDER_THAN_MONTHS"]) : 0;

        $response = $this->rollover_usage_counters_for_database($this->database, intval($auth->getId()), $month, $year, $resetCurrent, $archiveOlderThanMonths);
        echo json_encode($response);
    }

    public function rollover_usage_counters_for_company() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $companyId = isset($arr["COMPANY_ID"]) ? intval($arr["COMPANY_ID"]) : 0;
        $target = $this->get_company_database($companyId);
        if (!$target["database"]) {
            $response["MASSAGE"] = "COMPANY_DATABASE_NOT_READY";
            echo json_encode($response);
            return;
        }

        if (!$this->billing_tables_ready_for($target["database"])) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            echo json_encode($response);
            return;
        }

        $month = isset($arr["MONTH"]) ? intval($arr["MONTH"]) : intval(date("n"));
        $year = isset($arr["YEAR"]) ? intval($arr["YEAR"]) : intval(date("Y"));
        $resetCurrent = isset($arr["RESET_CURRENT"]) && intval($arr["RESET_CURRENT"]) === 1;
        $archiveOlderThanMonths = isset($arr["ARCHIVE_OLDER_THAN_MONTHS"]) ? intval($arr["ARCHIVE_OLDER_THAN_MONTHS"]) : 0;

        $response = $this->rollover_usage_counters_for_database($target["database"], $companyId, $month, $year, $resetCurrent, $archiveOlderThanMonths);
        $response["COMPANY_NAME"] = isset($target["company"]["COMPANY_NAME"]) ? $target["company"]["COMPANY_NAME"] : "";
        echo json_encode($response);
    }

    public function rollover_usage_counters_all_companies() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->userId = $auth->getUid();

        $response = [
                "SUCCESS" => 0,
                "MASSAGE" => "TXN_FAILED",
                "TOTAL" => 0,
                "ROLLED" => 0,
                "SKIPPED" => 0,
                "FAILED" => 0,
                "CREATED" => 0,
                "RESET" => 0,
                "ARCHIVED" => 0,
                "RS" => []
        ];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }
        $month = isset($arr["MONTH"]) ? intval($arr["MONTH"]) : intval(date("n"));
        $year = isset($arr["YEAR"]) ? intval($arr["YEAR"]) : intval(date("Y"));
        $resetCurrent = isset($arr["RESET_CURRENT"]) && intval($arr["RESET_CURRENT"]) === 1;
        $archiveOlderThanMonths = isset($arr["ARCHIVE_OLDER_THAN_MONTHS"]) ? intval($arr["ARCHIVE_OLDER_THAN_MONTHS"]) : 24;

        $serverDb = new DbCompanyLoader(Config::getServerDb());
        $companies = $serverDb->select([
                    "ID", "COMPANY_NAME", "IS_DATABASE", "DATABASE_NAME", "HOST_NAME", "DB_USER_NAME", "DB_PASSWORD"
                ], tableName::SV_T_COMPANY)
                ->filter(" APP_NAME = ? AND IS_ACTIVE = ? ", [Config::APP_NAME, 1])
                ->order("ID", "DESC")
                ->fetchAll();

        if (is_array($companies)) {
            foreach ($companies as $company) {
                $response["TOTAL"]++;
                if (intval($company["IS_DATABASE"]) <= 0 || empty($company["DATABASE_NAME"])) {
                    $response["SKIPPED"]++;
                    continue;
                }

                $database = [
                        "HOST_NAME" => $company["HOST_NAME"],
                        "DATABASE_NAME" => $company["DATABASE_NAME"],
                        "DB_USER_NAME" => $company["DB_USER_NAME"],
                        "DB_PASSWORD" => $company["DB_PASSWORD"]
                ];

                if (!$this->billing_tables_ready_for($database)) {
                    $response["SKIPPED"]++;
                    continue;
                }

                $result = $this->rollover_usage_counters_for_database($database, intval($company["ID"]), $month, $year, $resetCurrent, $archiveOlderThanMonths);
                $result["COMPANY_NAME"] = $company["COMPANY_NAME"];
                if (intval($result["SUCCESS"]) > 0) {
                    $response["ROLLED"]++;
                    $response["CREATED"] += intval($result["CREATED"]);
                    $response["RESET"] += intval($result["RESET"]);
                    $response["ARCHIVED"] += intval($result["ARCHIVED"]);
                } else {
                    $response["FAILED"]++;
                }
                $response["RS"][] = $result;
            }
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "USAGE_ROLLOVER_DONE";
        echo json_encode($response);
    }

    public function save_company_subscription() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $companyId = isset($arr["COMPANY_ID"]) ? intval($arr["COMPANY_ID"]) : 0;
        $target = $this->get_company_database($companyId);
        if (!$target["database"]) {
            $response["MASSAGE"] = "COMPANY_DATABASE_NOT_READY";
            echo json_encode($response);
            return;
        }

        if (!$this->billing_tables_ready_for($target["database"])) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            echo json_encode($response);
            return;
        }

        $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
        $planId = isset($arr["PLAN_ID"]) ? intval($arr["PLAN_ID"]) : 0;
        if ($companyId <= 0 || $planId <= 0) {
            $response["MASSAGE"] = "COMPANY_PLAN_REQUIRED";
            echo json_encode($response);
            return;
        }

        $columns = [
                "COMPANY_ID" => $companyId,
                "PLAN_ID" => $planId,
                "BILLING_CYCLE" => isset($arr["BILLING_CYCLE"]) ? strtoupper(trim($arr["BILLING_CYCLE"])) : "MONTHLY",
                "STATUS" => isset($arr["STATUS"]) ? strtoupper(trim($arr["STATUS"])) : "ACTIVE",
                "STARTS_ON" => $this->date_to_millis(isset($arr["STARTS_ON"]) ? $arr["STARTS_ON"] : ""),
                "ENDS_ON" => $this->date_to_millis(isset($arr["ENDS_ON"]) ? $arr["ENDS_ON"] : ""),
                "AMOUNT" => isset($arr["AMOUNT"]) ? floatval($arr["AMOUNT"]) : 0,
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
        ];

        $save = new DbCompanySave($target["database"]);
        if ($id > 0) {
            if ($columns["STATUS"] === "ACTIVE") {
                $this->deactivate_company_subscriptions($target["database"], $companyId, $id);
            }
            $ok = $save->set_table(tableName::COMPANY_SUBSCRIPTIONS)->set_columns($columns)->update(["ID" => $id]);
            if ($ok > 0) {
                if ($columns["STATUS"] === "ACTIVE") {
                    $this->sync_company_plan_to_server($companyId, $planId, $columns["ENDS_ON"]);
                }
                $invoiceId = $this->create_or_update_subscription_invoice($target["database"], $companyId, $id, $columns);
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_UPDATED";
                $response["INVOICE_ID"] = $invoiceId;
            }
        } else {
            if ($columns["STATUS"] === "ACTIVE") {
                $this->deactivate_company_subscriptions($target["database"], $companyId);
            }
            $columns["CREATE_ON"] = Dates::get_current_millis();
            $columns["CREATE_BY"] = $this->userId;
            $newId = $save->set_table(tableName::COMPANY_SUBSCRIPTIONS)->set_columns($columns)->insert();
            if ($newId > 0) {
                if ($columns["STATUS"] === "ACTIVE") {
                    $this->sync_company_plan_to_server($companyId, $planId, $columns["ENDS_ON"]);
                }
                $invoiceId = $this->create_or_update_subscription_invoice($target["database"], $companyId, $newId, $columns);
                $response["SUCCESS"] = $newId;
                $response["MASSAGE"] = "TXN_INSERTED";
                $response["INVOICE_ID"] = $invoiceId;
            }
        }

        echo json_encode($response);
    }

    public function save_billing_payment() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $companyId = isset($arr["COMPANY_ID"]) ? intval($arr["COMPANY_ID"]) : 0;
        $invoiceId = isset($arr["BILLING_INVOICE_ID"]) ? intval($arr["BILLING_INVOICE_ID"]) : 0;
        $target = $this->get_company_database($companyId);
        if (!$target["database"]) {
            $response["MASSAGE"] = "COMPANY_DATABASE_NOT_READY";
            echo json_encode($response);
            return;
        }

        if (!$this->billing_tables_ready_for($target["database"])) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            echo json_encode($response);
            return;
        }

        if ($companyId <= 0 || $invoiceId <= 0) {
            $response["MASSAGE"] = "COMPANY_INVOICE_REQUIRED";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($target["database"]);
        $invoice = $db->select([" * "], tableName::BILLING_INVOICES)
                ->where(["ID" => $invoiceId, "COMPANY_ID" => $companyId, "IS_ACTIVE" => 1])
                ->fetchRow();
        if (!$invoice) {
            $response["MASSAGE"] = "INVOICE_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $dueAmount = max(0, floatval($invoice["TOTAL_AMOUNT"]) - floatval($invoice["PAID_AMOUNT"]));
        if ($dueAmount <= 0) {
            $response["MASSAGE"] = "INVOICE_ALREADY_PAID";
            echo json_encode($response);
            return;
        }

        $amount = isset($arr["AMOUNT"]) ? floatval($arr["AMOUNT"]) : 0;
        if ($amount <= 0) {
            $amount = $dueAmount;
        }
        if ($amount > $dueAmount) {
            $amount = $dueAmount;
        }

        if ($amount <= 0) {
            $response["MASSAGE"] = "PAYMENT_AMOUNT_REQUIRED";
            echo json_encode($response);
            return;
        }

        $paymentColumns = [
                "COMPANY_ID" => $companyId,
                "BILLING_INVOICE_ID" => $invoiceId,
                "GATEWAY" => isset($arr["GATEWAY"]) ? strtoupper(trim($arr["GATEWAY"])) : "MANUAL",
                "GATEWAY_ORDER_ID" => isset($arr["GATEWAY_ORDER_ID"]) ? trim($arr["GATEWAY_ORDER_ID"]) : "",
                "GATEWAY_PAYMENT_ID" => isset($arr["GATEWAY_PAYMENT_ID"]) ? trim($arr["GATEWAY_PAYMENT_ID"]) : "",
                "AMOUNT" => $amount,
                "STATUS" => isset($arr["STATUS"]) ? strtoupper(trim($arr["STATUS"])) : "PAID",
                "PAYMENT_ON" => Dates::get_current_millis(),
                "RAW_RESPONSE" => isset($arr["RAW_RESPONSE"]) ? $arr["RAW_RESPONSE"] : "",
                "CREATE_BY" => $this->userId,
                "CREATE_ON" => Dates::get_current_millis(),
                "IS_ACTIVE" => 1
        ];

        $save = new DbCompanySave($target["database"]);
        $paymentId = $save->set_table(tableName::PAYMENTS)->set_columns($paymentColumns)->insert();
        if ($paymentId > 0) {
            $this->refresh_invoice_payment_status($target["database"], $invoiceId);
            $activated = $this->activate_paid_invoice_subscription($target["database"], $invoiceId);
            $response["SUCCESS"] = $paymentId;
            $response["MASSAGE"] = "TXN_INSERTED";
            $response["SUBSCRIPTION_ACTIVATED"] = $activated ? 1 : 0;
        }

        echo json_encode($response);
    }

    public function my_billing() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = [
                "SUCCESS" => 0,
                "MASSAGE" => "TXN_FAILED",
                "INVOICES" => [],
                "PAYMENTS" => [],
                "PLANS" => [],
                "PLAN_LIMITS" => [],
                "PLAN_MODULES" => [],
                "CURRENT_SUBSCRIPTION" => [],
                "AVAILABLE_MODULES" => [],
                "MODULE_SUBSCRIPTIONS" => [],
                "RAZORPAY" => ["KEY_ID" => "", "READY" => 0]
        ];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $companyId = intval($auth->getId());
        if (!$this->billing_tables_ready_for($this->database, $companyId)) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            $response["BILLING_SETUP"] = $this->lastBillingSetup;
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $this->auto_activate_paid_billing_items($this->database, $companyId);
        if (method_exists("Entitlement", "resetCache")) {
            Entitlement::resetCache();
        }
        $invoices = $db->select([" * "], tableName::BILLING_INVOICES)
                ->where(["COMPANY_ID" => $companyId, "IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->fetchAll();
        $payments = $db->select([" * "], tableName::PAYMENTS)
                ->where(["COMPANY_ID" => $companyId, "IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->fetchAll();
        $plans = $db->select([" * "], tableName::PLANS)
                ->where(["IS_ACTIVE" => 1])
                ->order("DISPLAY_ORDER", "ASC")
                ->fetchAll();
        $planLimits = $db->select([" * "], tableName::PLAN_LIMITS)
                ->where(["IS_ACTIVE" => 1])
                ->fetchAll();
        $planModules = $db->select([" * "], tableName::PLAN_MODULES)
                ->where(["IS_ACTIVE" => 1])
                ->fetchAll();
        $modules = $db->select(["CODE", "NAME", "MONTHLY", "YEARLY", "STATUS"], tableName::MODULES)
                ->where(["IS_ACTIVE" => 1])
                ->order("NAME", "ASC")
                ->fetchAll();
        $moduleSubscriptions = $db->select([" * "], tableName::COMPANY_MODULE_SUBSCRIPTIONS)
                ->where(["COMPANY_ID" => $companyId, "IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->fetchAll();
        $currentSubscription = $this->current_company_subscription($this->database, $companyId);

        $availableModules = [];
        if (is_array($modules)) {
            foreach ($modules as $module) {
                $module["HAS_ACCESS"] = Entitlement::hasModule(intval($module["CODE"])) ? 1 : 0;
                $module["MONTHLY"] = floatval($module["MONTHLY"]);
                $module["YEARLY"] = floatval($module["YEARLY"]);
                if ($module["MONTHLY"] > 0 || $module["YEARLY"] > 0) {
                    $availableModules[] = $module;
                }
            }
        }

        $config = $this->platform_razorpay_config_data();
        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["INVOICES"] = is_array($invoices) ? $invoices : [];
        $response["PAYMENTS"] = is_array($payments) ? $payments : [];
        $response["PLANS"] = is_array($plans) ? $plans : [];
        $response["PLAN_LIMITS"] = is_array($planLimits) ? $planLimits : [];
        $response["PLAN_MODULES"] = is_array($planModules) ? $planModules : [];
        $response["CURRENT_SUBSCRIPTION"] = $currentSubscription ? $currentSubscription : [];
        $response["AVAILABLE_MODULES"] = $availableModules;
        $response["MODULE_SUBSCRIPTIONS"] = is_array($moduleSubscriptions) ? $moduleSubscriptions : [];
        $response["RAZORPAY"] = [
                "KEY_ID" => $config["KEY_ID"],
                "READY" => $config["KEY_ID"] !== "" && $config["KEY_SECRET"] !== "" ? 1 : 0
        ];
        echo json_encode($response);
    }

    public function create_module_addon_invoice() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $companyId = intval($auth->getId());
        if (!$this->billing_tables_ready_for($this->database, $companyId)) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            $response["BILLING_SETUP"] = $this->lastBillingSetup;
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $companyId = intval($auth->getId());
        $moduleCode = isset($arr["MODULE_CODE"]) ? intval($arr["MODULE_CODE"]) : 0;
        $billingCycle = isset($arr["BILLING_CYCLE"]) ? strtoupper(trim($arr["BILLING_CYCLE"])) : "MONTHLY";
        if ($companyId <= 0 || $moduleCode <= 0) {
            $response["MASSAGE"] = "MODULE_REQUIRED";
            echo json_encode($response);
            return;
        }

        if (Entitlement::hasModule($moduleCode)) {
            $response["MASSAGE"] = "MODULE_ALREADY_ACTIVE";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $module = $db->select([" * "], tableName::MODULES)
                ->where(["CODE" => $moduleCode, "IS_ACTIVE" => 1])
                ->fetchRow();
        if (!$module) {
            $response["MASSAGE"] = "MODULE_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $amount = $this->module_amount_for_cycle($module, $billingCycle);
        if ($amount <= 0) {
            $response["MASSAGE"] = "MODULE_PRICE_NOT_CONFIGURED";
            echo json_encode($response);
            return;
        }

        $activeAddon = $db->select(["ID"], tableName::COMPANY_MODULE_SUBSCRIPTIONS)
                ->filter(" COMPANY_ID = ? AND MODULE_CODE = ? AND STATUS IN (?, ?) AND IS_ACTIVE = ? AND (ENDS_ON = ? OR ENDS_ON >= ?) ", [
                    $companyId,
                    $moduleCode,
                    Entitlement::STATUS_ACTIVE,
                    Entitlement::STATUS_TRIAL,
                    1,
                    0,
                    Dates::get_current_millis()
                ])
                ->fetchRow();
        if ($activeAddon) {
            $response["MASSAGE"] = "MODULE_ALREADY_ACTIVE";
            echo json_encode($response);
            return;
        }

        $pendingAddon = $db->select([" * "], tableName::COMPANY_MODULE_SUBSCRIPTIONS)
                ->where(["COMPANY_ID" => $companyId, "MODULE_CODE" => $moduleCode, "STATUS" => "PENDING_PAYMENT", "IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->fetchRow();

        $startsOn = Dates::get_current_millis();
        $endsOn = $this->end_date_for_cycle($billingCycle, $startsOn);
        $columns = [
                "COMPANY_ID" => $companyId,
                "MODULE_CODE" => $moduleCode,
                "BILLING_CYCLE" => $billingCycle,
                "STATUS" => "PENDING_PAYMENT",
                "STARTS_ON" => $startsOn,
                "ENDS_ON" => $endsOn,
                "AMOUNT" => $amount,
                "UPDATE_BY" => $this->userId,
                "UPDATE_ON" => Dates::get_current_millis(),
                "IS_ACTIVE" => 1
        ];

        $save = new DbCompanySave($this->database);
        if ($pendingAddon) {
            $addonId = intval($pendingAddon["ID"]);
            $save->set_table(tableName::COMPANY_MODULE_SUBSCRIPTIONS)->set_columns($columns)->update(["ID" => $addonId]);
        } else {
            $columns["CREATE_BY"] = $this->userId;
            $columns["CREATE_ON"] = Dates::get_current_millis();
            $addonId = intval($save->set_table(tableName::COMPANY_MODULE_SUBSCRIPTIONS)->set_columns($columns)->insert());
        }

        if ($addonId <= 0) {
            $response["MASSAGE"] = "MODULE_ADDON_CREATE_FAILED";
            echo json_encode($response);
            return;
        }

        $invoiceId = $this->create_or_update_module_addon_invoice($this->database, $companyId, $addonId, $columns);
        if ($invoiceId <= 0) {
            $response["MASSAGE"] = "MODULE_INVOICE_CREATE_FAILED";
            echo json_encode($response);
            return;
        }

        $response["SUCCESS"] = $invoiceId;
        $response["MASSAGE"] = "MODULE_INVOICE_CREATED";
        $response["INVOICE_ID"] = $invoiceId;
        $response["MODULE_ADDON_ID"] = $addonId;
        echo json_encode($response);
    }

    public function get_platform_razorpay_config() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        if (!$this->ensure_platform_secret_table()) {
            $response["MASSAGE"] = "PLATFORM_SECRET_TABLE_NOT_READY";
            echo json_encode($response);
            return;
        }

        $config = $this->platform_razorpay_config_data();
        unset($config["KEY_SECRET"]);
        unset($config["WEBHOOK_SECRET"]);
        $config["HAS_KEY_SECRET"] = $this->platform_billing_secret("KEY_SECRET") !== "" ? 1 : 0;
        $config["HAS_WEBHOOK_SECRET"] = $this->platform_billing_secret("WEBHOOK_SECRET") !== "" ? 1 : 0;
        $config["WEBHOOK_URL"] = "/api/billing/razorpay_webhook";
        $invoicePrefix = $this->platform_invoice_prefix();
        $invoiceYear = date("Y");
        $lastSequence = intval($this->platform_system_setting("SAAS_BILLING_INVOICE_SEQ_" . $invoiceYear));
        $currentDatabase = $auth->getDatabase();
        if (is_array($currentDatabase)) {
            $lastSequence = max($lastSequence, $this->max_existing_platform_invoice_sequence($currentDatabase, $invoicePrefix, $invoiceYear));
        }
        $config["INVOICE_PREFIX"] = $invoicePrefix;
        $config["INVOICE_YEAR"] = $invoiceYear;
        $config["LAST_INVOICE_SEQUENCE"] = $lastSequence;
        $config["NEXT_INVOICE_NO"] = $invoicePrefix . "-" . $invoiceYear . "-" . str_pad($lastSequence + 1, 4, "0", STR_PAD_LEFT);
        $config["TAX_LABEL"] = $this->platform_system_setting("SAAS_BILLING_TAX_LABEL") ?: "GST";
        $config["TAX_RATE"] = floatval($this->platform_system_setting("SAAS_BILLING_TAX_RATE"));
        $config["SUPPLIER_NAME"] = $this->platform_system_setting("SAAS_BILLING_SUPPLIER_NAME");
        $config["SUPPLIER_GSTIN"] = $this->platform_system_setting("SAAS_BILLING_SUPPLIER_GSTIN");
        $config["SUPPLIER_ADDRESS"] = $this->platform_system_setting("SAAS_BILLING_SUPPLIER_ADDRESS");
        $config["CRM_WEBHOOK_ENABLED"] = intval($this->platform_system_setting("SAAS_BILLING_CRM_WEBHOOK_ENABLED"));
        $config["CRM_WEBHOOK_URL"] = $this->platform_system_setting("SAAS_BILLING_CRM_WEBHOOK_URL");
        $config["HAS_CRM_WEBHOOK_SECRET"] = $this->platform_billing_secret("CRM_WEBHOOK_SECRET") !== "" ? 1 : 0;

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $config;
        echo json_encode($response);
    }

    public function save_platform_razorpay_config() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        if (!$this->ensure_platform_secret_table()) {
            $response["MASSAGE"] = "PLATFORM_SECRET_TABLE_NOT_READY";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $this->save_platform_billing_secret("MODE", isset($arr["MODE"]) ? strtoupper(trim($arr["MODE"])) : "TEST");
        $this->save_platform_billing_secret("KEY_ID", isset($arr["KEY_ID"]) ? trim($arr["KEY_ID"]) : "");
        if (isset($arr["KEY_SECRET"]) && trim($arr["KEY_SECRET"]) !== "") {
            $this->save_platform_billing_secret("KEY_SECRET", trim($arr["KEY_SECRET"]));
        }
        if (isset($arr["WEBHOOK_SECRET"]) && trim($arr["WEBHOOK_SECRET"]) !== "") {
            $this->save_platform_billing_secret("WEBHOOK_SECRET", trim($arr["WEBHOOK_SECRET"]));
        }
        if (isset($arr["INVOICE_PREFIX"])) {
            $invoicePrefix = strtoupper(trim($arr["INVOICE_PREFIX"]));
            $invoicePrefix = preg_replace("/[^A-Z0-9-]/", "", $invoicePrefix);
            $this->save_platform_system_setting("SAAS_BILLING_INVOICE_PREFIX", $invoicePrefix === "" ? "INV" : substr($invoicePrefix, 0, 20));
        }
        if (isset($arr["TAX_LABEL"])) {
            $taxLabel = strtoupper(trim($arr["TAX_LABEL"]));
            $taxLabel = preg_replace("/[^A-Z0-9 %.-]/", "", $taxLabel);
            $this->save_platform_system_setting("SAAS_BILLING_TAX_LABEL", $taxLabel === "" ? "GST" : substr($taxLabel, 0, 80));
        }
        if (isset($arr["TAX_RATE"])) {
            $taxRate = floatval($arr["TAX_RATE"]);
            if ($taxRate < 0) {
                $taxRate = 0;
            }
            if ($taxRate > 100) {
                $taxRate = 100;
            }
            $this->save_platform_system_setting("SAAS_BILLING_TAX_RATE", (string) $taxRate);
        }
        if (isset($arr["SUPPLIER_NAME"])) {
            $this->save_platform_system_setting("SAAS_BILLING_SUPPLIER_NAME", trim($arr["SUPPLIER_NAME"]));
        }
        if (isset($arr["SUPPLIER_GSTIN"])) {
            $this->save_platform_system_setting("SAAS_BILLING_SUPPLIER_GSTIN", strtoupper(trim($arr["SUPPLIER_GSTIN"])));
        }
        if (isset($arr["SUPPLIER_ADDRESS"])) {
            $this->save_platform_system_setting("SAAS_BILLING_SUPPLIER_ADDRESS", trim($arr["SUPPLIER_ADDRESS"]));
        }
        if (isset($arr["CRM_WEBHOOK_ENABLED"])) {
            $this->save_platform_system_setting("SAAS_BILLING_CRM_WEBHOOK_ENABLED", intval($arr["CRM_WEBHOOK_ENABLED"]) > 0 ? "1" : "0");
        }
        if (isset($arr["CRM_WEBHOOK_URL"])) {
            $crmWebhookUrl = trim($arr["CRM_WEBHOOK_URL"]);
            if ($crmWebhookUrl !== "" && !filter_var($crmWebhookUrl, FILTER_VALIDATE_URL)) {
                $response["MASSAGE"] = "CRM_WEBHOOK_URL_INVALID";
                echo json_encode($response);
                return;
            }
            if ($crmWebhookUrl !== "" && !preg_match("/^https?:\/\//i", $crmWebhookUrl)) {
                $response["MASSAGE"] = "CRM_WEBHOOK_URL_HTTP_REQUIRED";
                echo json_encode($response);
                return;
            }
            $this->save_platform_system_setting("SAAS_BILLING_CRM_WEBHOOK_URL", $crmWebhookUrl);
        }
        if (isset($arr["CRM_WEBHOOK_SECRET"]) && trim($arr["CRM_WEBHOOK_SECRET"]) !== "") {
            $this->save_platform_billing_secret("CRM_WEBHOOK_SECRET", trim($arr["CRM_WEBHOOK_SECRET"]));
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_UPDATED";
        echo json_encode($response);
    }

    public function test_platform_razorpay_connection() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();

        if (!$isAuth) {
            echo json_encode($this->response_with_rs(-1, "UNAUTHORIZED", []));
            return;
        }

        $config = $this->platform_razorpay_config_data();
        if ($config["KEY_ID"] === "" || $config["KEY_SECRET"] === "") {
            echo json_encode($this->response_with_rs(0, "RAZORPAY_KEYS_REQUIRED", []));
            return;
        }

        $apiResp = $this->razorpay_request("GET", "https://api.razorpay.com/v1/payments?count=1", NULL, $config);
        echo json_encode($this->response_with_rs($apiResp["SUCCESS"] > 0 ? 1 : 0, $apiResp["SUCCESS"] > 0 ? "TXN_SUCCESS" : "CONNECTION_FAILED", $apiResp));
    }

    public function payment_webhook_events() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();

        if (!$isAuth) {
            echo json_encode($this->response_with_rs(-1, "UNAUTHORIZED", []));
            return;
        }

        if (!$this->ensure_platform_webhook_events_table()) {
            echo json_encode($this->response_with_rs(0, "WEBHOOK_LOG_TABLE_NOT_READY", []));
            return;
        }

        $limit = isset($_GET["limit"]) ? intval($_GET["limit"]) : 25;
        if ($limit <= 0 || $limit > 100) {
            $limit = 25;
        }

        $db = new DbCompanyLoader(Config::getServerDb());
        $rows = $db->select([" * "], tableName::PAYMENT_WEBHOOK_EVENTS)
                ->where(["IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->limit($limit)
                ->fetchAll();

        echo json_encode($this->response_with_rs(1, "TXN_SUCCESS", is_array($rows) ? $rows : []));
    }

    public function create_razorpay_order() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $companyId = intval($auth->getId());
        if (!$this->billing_tables_ready_for($this->database, $companyId)) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            $response["BILLING_SETUP"] = $this->lastBillingSetup;
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $invoiceId = isset($arr["BILLING_INVOICE_ID"]) ? intval($arr["BILLING_INVOICE_ID"]) : 0;
        $invoice = $this->load_billing_invoice($this->database, $companyId, $invoiceId);
        if (!$invoice) {
            $response["MASSAGE"] = "INVOICE_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $amount = max(0, floatval($invoice["TOTAL_AMOUNT"]) - floatval($invoice["PAID_AMOUNT"]));
        if ($amount <= 0) {
            $response["MASSAGE"] = "INVOICE_ALREADY_PAID";
            echo json_encode($response);
            return;
        }

        $config = $this->platform_razorpay_config_data();
        if ($config["KEY_ID"] === "" || $config["KEY_SECRET"] === "") {
            $response["MASSAGE"] = "RAZORPAY_KEYS_REQUIRED";
            echo json_encode($response);
            return;
        }

        $pendingOrder = $this->reusable_pending_razorpay_order($this->database, $companyId, $invoiceId, $amount);
        if ($pendingOrder) {
            echo json_encode([
                    "SUCCESS" => 1,
                    "MASSAGE" => "TXN_SUCCESS",
                    "REUSED_ORDER" => 1,
                    "PAYMENT_ID" => intval($pendingOrder["ID"]),
                    "KEY_ID" => $config["KEY_ID"],
                    "ORDER_ID" => $pendingOrder["GATEWAY_ORDER_ID"],
                    "AMOUNT" => $amount,
                    "AMOUNT_PAISE" => intval(round($amount * 100)),
                    "CURRENCY" => "INR",
                    "INVOICE_ID" => $invoiceId,
                    "INVOICE_NO" => $invoice["INVOICE_NO"]
            ]);
            return;
        }

        $payload = [
                "amount" => intval(round($amount * 100)),
                "currency" => "INR",
                "receipt" => $invoice["INVOICE_NO"],
                "payment_capture" => 1,
                "notes" => [
                        "billing_invoice_id" => (string) $invoiceId,
                        "company_id" => (string) $companyId,
                        "invoice_no" => $invoice["INVOICE_NO"],
                        "source_type" => isset($invoice["SOURCE_TYPE"]) ? $invoice["SOURCE_TYPE"] : "PLAN_SUBSCRIPTION",
                        "source_id" => isset($invoice["SOURCE_ID"]) ? (string) $invoice["SOURCE_ID"] : (string) $invoice["SUBSCRIPTION_ID"]
                ]
        ];
        $apiResp = $this->razorpay_request("POST", "https://api.razorpay.com/v1/orders", $payload, $config);
        if ($apiResp["SUCCESS"] <= 0) {
            echo json_encode($this->response_with_rs(0, "RAZORPAY_ORDER_FAILED", $apiResp));
            return;
        }

        $orderId = isset($apiResp["RS"]["id"]) ? $apiResp["RS"]["id"] : "";
        if (!$this->valid_razorpay_order_id($orderId)) {
            echo json_encode($this->response_with_rs(0, "RAZORPAY_ORDER_ID_MISSING", $apiResp));
            return;
        }

        $save = new DbCompanySave($this->database);
        $paymentId = $save->set_table(tableName::PAYMENTS)->set_columns([
            "COMPANY_ID" => $companyId,
            "BILLING_INVOICE_ID" => $invoiceId,
            "GATEWAY" => "RAZORPAY",
            "GATEWAY_ORDER_ID" => $orderId,
            "GATEWAY_PAYMENT_ID" => "",
            "AMOUNT" => $amount,
            "STATUS" => "PENDING",
            "PAYMENT_ON" => 0,
            "RAW_RESPONSE" => json_encode($apiResp["RS"]),
            "CREATE_BY" => $this->userId,
            "CREATE_ON" => Dates::get_current_millis(),
            "IS_ACTIVE" => 1
        ])->insert();
        if (intval($paymentId) <= 0) {
            echo json_encode($this->response_with_rs(0, "PAYMENT_RECORD_CREATE_FAILED", $apiResp));
            return;
        }

        echo json_encode([
                "SUCCESS" => 1,
                "MASSAGE" => "TXN_SUCCESS",
                "REUSED_ORDER" => 0,
                "PAYMENT_ID" => intval($paymentId),
                "KEY_ID" => $config["KEY_ID"],
                "ORDER_ID" => $orderId,
                "AMOUNT" => $amount,
                "AMOUNT_PAISE" => intval(round($amount * 100)),
                "CURRENCY" => "INR",
                "INVOICE_ID" => $invoiceId,
                "INVOICE_NO" => $invoice["INVOICE_NO"]
        ]);
    }

    private function reusable_pending_razorpay_order($database, $companyId, $invoiceId, $amount) {
        $db = new DbCompanyLoader($database);
        $rows = $db->select([" * "], tableName::PAYMENTS)
                ->where([
                    "COMPANY_ID" => intval($companyId),
                    "BILLING_INVOICE_ID" => intval($invoiceId),
                    "GATEWAY" => "RAZORPAY",
                    "STATUS" => "PENDING",
                    "IS_ACTIVE" => 1
                ])
                ->order("ID", "DESC")
                ->fetchAll();

        if (!is_array($rows)) {
            return FALSE;
        }

        $now = Dates::get_current_millis();
        $reuseWindow = 24 * 60 * 60 * 1000;
        $save = new DbCompanySave($database);
        foreach ($rows as $row) {
            $orderId = isset($row["GATEWAY_ORDER_ID"]) ? trim($row["GATEWAY_ORDER_ID"]) : "";
            $rowAmount = isset($row["AMOUNT"]) ? floatval($row["AMOUNT"]) : 0;
            $createdOn = isset($row["CREATE_ON"]) ? intval($row["CREATE_ON"]) : 0;

            if (!$this->valid_razorpay_order_id($orderId) || abs($rowAmount - floatval($amount)) > 0.01 || $createdOn <= 0 || ($now - $createdOn) > $reuseWindow) {
                $save->set_table(tableName::PAYMENTS)
                        ->set_columns([
                            "STATUS" => "EXPIRED",
                            "UPDATE_BY" => $this->userId,
                            "UPDATE_ON" => $now
                        ])
                        ->update(["ID" => intval($row["ID"])]);
                continue;
            }

            return $row;
        }

        return FALSE;
    }

    private function valid_razorpay_order_id($orderId) {
        $orderId = trim($orderId);
        return $orderId !== "" && strpos($orderId, "order_") === 0;
    }

    public function verify_razorpay_payment() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        if (!$this->billing_tables_ready_for($this->database)) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $companyId = intval($auth->getId());
        $invoiceId = isset($arr["BILLING_INVOICE_ID"]) ? intval($arr["BILLING_INVOICE_ID"]) : 0;
        $orderId = isset($arr["RAZORPAY_ORDER_ID"]) ? trim($arr["RAZORPAY_ORDER_ID"]) : "";
        $paymentId = isset($arr["RAZORPAY_PAYMENT_ID"]) ? trim($arr["RAZORPAY_PAYMENT_ID"]) : "";
        $signature = isset($arr["RAZORPAY_SIGNATURE"]) ? trim($arr["RAZORPAY_SIGNATURE"]) : "";

        if ($invoiceId <= 0 || $orderId === "" || $paymentId === "" || $signature === "") {
            $response["MASSAGE"] = "PAYMENT_VERIFICATION_REQUIRED";
            echo json_encode($response);
            return;
        }

        $invoice = $this->load_billing_invoice($this->database, $companyId, $invoiceId);
        if (!$invoice) {
            $response["MASSAGE"] = "INVOICE_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $alreadyPaid = $db->select(["ID"], tableName::PAYMENTS)
                ->where(["GATEWAY" => "RAZORPAY", "GATEWAY_ORDER_ID" => $orderId, "GATEWAY_PAYMENT_ID" => $paymentId, "STATUS" => "PAID", "IS_ACTIVE" => 1])
                ->fetchRow();
        if ($alreadyPaid) {
            $this->refresh_invoice_payment_status($this->database, $invoiceId);
            $activated = $this->activate_paid_invoice_subscription($this->database, $invoiceId);
            if (!$activated) {
                $response["MASSAGE"] = "PAYMENT_PAID_PLAN_ACTIVATION_FAILED";
                $response["PAYMENT_ID"] = intval($alreadyPaid["ID"]);
                echo json_encode($response);
                return;
            }
            $response["SUCCESS"] = intval($alreadyPaid["ID"]);
            $response["MASSAGE"] = "PAYMENT_ALREADY_VERIFIED";
            $response["PLAN_ACTIVATED"] = 1;
            echo json_encode($response);
            return;
        }

        $config = $this->platform_razorpay_config_data();
        if ($config["KEY_SECRET"] === "") {
            $response["MASSAGE"] = "RAZORPAY_KEYS_REQUIRED";
            echo json_encode($response);
            return;
        }

        $expected = hash_hmac("sha256", $orderId . "|" . $paymentId, $config["KEY_SECRET"]);
        if (!hash_equals($expected, $signature)) {
            $response["MASSAGE"] = "INVALID_RAZORPAY_SIGNATURE";
            echo json_encode($response);
            return;
        }

        $amount = max(0, floatval($invoice["TOTAL_AMOUNT"]) - floatval($invoice["PAID_AMOUNT"]));
        if ($amount <= 0) {
            $activated = $this->activate_paid_invoice_subscription($this->database, $invoiceId);
            if (!$activated) {
                $response["MASSAGE"] = "INVOICE_PAID_PLAN_ACTIVATION_FAILED";
                echo json_encode($response);
                return;
            }
            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "INVOICE_ALREADY_PAID";
            $response["PLAN_ACTIVATED"] = 1;
            echo json_encode($response);
            return;
        }
        $paymentColumns = [
                "COMPANY_ID" => $companyId,
                "BILLING_INVOICE_ID" => $invoiceId,
                "GATEWAY" => "RAZORPAY",
                "GATEWAY_ORDER_ID" => $orderId,
                "GATEWAY_PAYMENT_ID" => $paymentId,
                "AMOUNT" => $amount,
                "STATUS" => "PAID",
                "PAYMENT_ON" => Dates::get_current_millis(),
                "RAW_RESPONSE" => json_encode($arr),
                "UPDATE_BY" => $this->userId,
                "UPDATE_ON" => Dates::get_current_millis(),
                "IS_ACTIVE" => 1
        ];

        $existing = $db->select(["ID"], tableName::PAYMENTS)
                ->where(["GATEWAY" => "RAZORPAY", "GATEWAY_ORDER_ID" => $orderId, "IS_ACTIVE" => 1])
                ->fetchRow();

        $save = new DbCompanySave($this->database);
        if ($existing) {
            $ok = $save->set_table(tableName::PAYMENTS)->set_columns($paymentColumns)->update(["ID" => $existing["ID"]]);
            $paymentRowId = $ok > 0 ? intval($existing["ID"]) : 0;
        } else {
            $paymentColumns["CREATE_BY"] = $this->userId;
            $paymentColumns["CREATE_ON"] = Dates::get_current_millis();
            $paymentRowId = $save->set_table(tableName::PAYMENTS)->set_columns($paymentColumns)->insert();
        }

        if ($paymentRowId > 0) {
            $this->refresh_invoice_payment_status($this->database, $invoiceId);
            $activated = $this->activate_paid_invoice_subscription($this->database, $invoiceId);
            if ($activated) {
                $response["SUCCESS"] = $paymentRowId;
                $response["MASSAGE"] = "PAYMENT_VERIFIED";
                $response["PLAN_ACTIVATED"] = 1;
            } else {
                $response["MASSAGE"] = "PAYMENT_VERIFIED_PLAN_ACTIVATION_FAILED";
                $response["PAYMENT_ID"] = $paymentRowId;
                $response["PLAN_ACTIVATED"] = 0;
            }
        }

        echo json_encode($response);
    }

    private function record_razorpay_payment($database, $companyId, $invoiceId, $orderId, $paymentId, $amount, $status, $rawPayload) {
        $db = new DbCompanyLoader($database);
        $existing = $db->select(["ID"], tableName::PAYMENTS)
                ->where(["GATEWAY" => "RAZORPAY", "GATEWAY_ORDER_ID" => $orderId, "IS_ACTIVE" => 1])
                ->fetchRow();

        $columns = [
                "COMPANY_ID" => intval($companyId),
                "BILLING_INVOICE_ID" => intval($invoiceId),
                "GATEWAY" => "RAZORPAY",
                "GATEWAY_ORDER_ID" => $orderId,
                "GATEWAY_PAYMENT_ID" => $paymentId,
                "AMOUNT" => floatval($amount),
                "STATUS" => strtoupper($status),
                "PAYMENT_ON" => strtoupper($status) === "PAID" ? Dates::get_current_millis() : 0,
                "RAW_RESPONSE" => json_encode($rawPayload),
                "UPDATE_BY" => $this->userId,
                "UPDATE_ON" => Dates::get_current_millis(),
                "IS_ACTIVE" => 1
        ];

        $save = new DbCompanySave($database);
        if ($existing) {
            $ok = $save->set_table(tableName::PAYMENTS)->set_columns($columns)->update(["ID" => $existing["ID"]]);
            return $ok > 0 ? intval($existing["ID"]) : 0;
        }

        $columns["CREATE_BY"] = $this->userId;
        $columns["CREATE_ON"] = Dates::get_current_millis();
        return intval($save->set_table(tableName::PAYMENTS)->set_columns($columns)->insert());
    }

    public function razorpay_webhook() {
        Session::apiHeader();

        $rawBody = file_get_contents("php://input");
        $headers = function_exists("getallheaders") ? getallheaders() : [];
        $signature = $this->header_value($headers, "X-Razorpay-Signature");
        $config = $this->platform_razorpay_config_data();
        $payload = json_decode($rawBody, TRUE);
        $event = is_array($payload) && isset($payload["event"]) ? $payload["event"] : "";
        $payment = is_array($payload) ? $this->nested_value($payload, ["payload", "payment", "entity"], []) : [];
        $order = is_array($payload) ? $this->nested_value($payload, ["payload", "order", "entity"], []) : [];
        $orderId = isset($order["id"]) ? $order["id"] : (isset($payment["order_id"]) ? $payment["order_id"] : "");
        $paymentId = isset($payment["id"]) ? $payment["id"] : "";
        $eventId = isset($payload["id"]) ? $payload["id"] : ($paymentId !== "" ? $paymentId : $orderId);
        $webhookLogId = $this->log_platform_webhook_event($event, $eventId, $orderId, $paymentId, $signature, $rawBody, "RECEIVED", "Webhook received");

        if ($config["WEBHOOK_SECRET"] !== "") {
            $expected = hash_hmac("sha256", $rawBody, $config["WEBHOOK_SECRET"]);
            if ($signature === "" || !hash_equals($expected, $signature)) {
                $this->update_platform_webhook_event($webhookLogId, "FAILED", "Invalid webhook signature");
                http_response_code(400);
                echo json_encode(["SUCCESS" => 0, "MASSAGE" => "INVALID_WEBHOOK_SIGNATURE"]);
                return;
            }
        }

        if (!is_array($payload)) {
            $this->update_platform_webhook_event($webhookLogId, "FAILED", "Invalid webhook payload");
            http_response_code(400);
            echo json_encode(["SUCCESS" => 0, "MASSAGE" => "INVALID_WEBHOOK_PAYLOAD"]);
            return;
        }

        if (!in_array($event, ["payment.captured", "payment.failed", "order.paid"], TRUE)) {
            $this->update_platform_webhook_event($webhookLogId, "IGNORED", "Webhook event ignored");
            echo json_encode(["SUCCESS" => 1, "MASSAGE" => "WEBHOOK_IGNORED"]);
            return;
        }

        $notes = is_array($this->nested_value($order, ["notes"], [])) ? $this->nested_value($order, ["notes"], []) : [];
        if (empty($notes) && is_array($this->nested_value($payment, ["notes"], []))) {
            $notes = $this->nested_value($payment, ["notes"], []);
        }

        $companyId = isset($notes["company_id"]) ? intval($notes["company_id"]) : 0;
        $invoiceId = isset($notes["billing_invoice_id"]) ? intval($notes["billing_invoice_id"]) : 0;

        if (($companyId <= 0 || $invoiceId <= 0) && $orderId !== "") {
            $orderDetails = $this->razorpay_request("GET", "https://api.razorpay.com/v1/orders/" . rawurlencode($orderId), NULL, $config);
            if ($orderDetails["SUCCESS"] > 0 && isset($orderDetails["RS"]["notes"]) && is_array($orderDetails["RS"]["notes"])) {
                $companyId = isset($orderDetails["RS"]["notes"]["company_id"]) ? intval($orderDetails["RS"]["notes"]["company_id"]) : $companyId;
                $invoiceId = isset($orderDetails["RS"]["notes"]["billing_invoice_id"]) ? intval($orderDetails["RS"]["notes"]["billing_invoice_id"]) : $invoiceId;
            }
        }

        if ($companyId <= 0 || $invoiceId <= 0 || $orderId === "") {
            $this->update_platform_webhook_event($webhookLogId, "UNMAPPED", "Webhook could not be mapped to company invoice", $companyId, $invoiceId, $orderId, $paymentId, $event, $eventId);
            echo json_encode(["SUCCESS" => 1, "MASSAGE" => "WEBHOOK_UNMAPPED"]);
            return;
        }

        $this->update_platform_webhook_event($webhookLogId, "MAPPED", "Webhook mapped to invoice", $companyId, $invoiceId, $orderId, $paymentId, $event, $eventId);
        $target = $this->get_company_database($companyId);
        if (!$target["database"] || !$this->billing_tables_ready_for($target["database"])) {
            $this->update_platform_webhook_event($webhookLogId, "FAILED", "Company billing tables not ready", $companyId, $invoiceId, $orderId, $paymentId, $event, $eventId);
            echo json_encode(["SUCCESS" => 1, "MASSAGE" => "COMPANY_BILLING_NOT_READY"]);
            return;
        }

        $status = $event === "payment.failed" ? "FAILED" : "PAID";
        $amount = isset($payment["amount"]) ? round(floatval($payment["amount"]) / 100, 2) : 0;
        if ($amount <= 0) {
            $invoice = $this->load_billing_invoice($target["database"], $companyId, $invoiceId);
            $amount = $invoice ? max(0, floatval($invoice["TOTAL_AMOUNT"]) - floatval($invoice["PAID_AMOUNT"])) : 0;
        }

        $paymentRowId = $this->record_razorpay_payment($target["database"], $companyId, $invoiceId, $orderId, $paymentId, $amount, $status, $payload);
        if ($status === "PAID" && $paymentRowId > 0) {
            $this->refresh_invoice_payment_status($target["database"], $invoiceId);
            $this->activate_paid_invoice_subscription($target["database"], $invoiceId);
        }

        $this->update_platform_webhook_event($webhookLogId, "PROCESSED", "Webhook processed with payment status " . $status, $companyId, $invoiceId, $orderId, $paymentId, $event, $eventId);
        echo json_encode(["SUCCESS" => 1, "MASSAGE" => "WEBHOOK_PROCESSED", "PAYMENT_ID" => $paymentRowId]);
    }

    public function save_company_module_subscription() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $arr = [];
        }

        $companyId = isset($arr["COMPANY_ID"]) ? intval($arr["COMPANY_ID"]) : 0;
        $moduleCode = isset($arr["MODULE_CODE"]) ? intval($arr["MODULE_CODE"]) : 0;
        $target = $this->get_company_database($companyId);
        if (!$target["database"]) {
            $response["MASSAGE"] = "COMPANY_DATABASE_NOT_READY";
            echo json_encode($response);
            return;
        }

        if (!$this->billing_tables_ready_for($target["database"])) {
            $response["MASSAGE"] = "BILLING_TABLES_NOT_READY";
            echo json_encode($response);
            return;
        }

        if ($companyId <= 0 || $moduleCode <= 0) {
            $response["MASSAGE"] = "COMPANY_MODULE_REQUIRED";
            echo json_encode($response);
            return;
        }

        $columns = [
                "COMPANY_ID" => $companyId,
                "MODULE_CODE" => $moduleCode,
                "BILLING_CYCLE" => isset($arr["BILLING_CYCLE"]) ? strtoupper(trim($arr["BILLING_CYCLE"])) : "MONTHLY",
                "STATUS" => isset($arr["STATUS"]) ? strtoupper(trim($arr["STATUS"])) : "ACTIVE",
                "STARTS_ON" => $this->date_to_millis(isset($arr["STARTS_ON"]) ? $arr["STARTS_ON"] : ""),
                "ENDS_ON" => $this->date_to_millis(isset($arr["ENDS_ON"]) ? $arr["ENDS_ON"] : ""),
                "AMOUNT" => isset($arr["AMOUNT"]) ? floatval($arr["AMOUNT"]) : 0,
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => isset($arr["IS_ENABLED"]) && intval($arr["IS_ENABLED"]) === 0 ? 0 : 1
        ];

        $db = new DbCompanyLoader($target["database"]);
        $exists = $db->select(["ID"], tableName::COMPANY_MODULE_SUBSCRIPTIONS)
                ->where(["COMPANY_ID" => $companyId, "MODULE_CODE" => $moduleCode])
                ->fetchRow();

        $save = new DbCompanySave($target["database"]);
        if ($exists) {
            $ok = $save->set_table(tableName::COMPANY_MODULE_SUBSCRIPTIONS)->set_columns($columns)->update(["ID" => $exists["ID"]]);
            if ($ok > 0) {
                $response["SUCCESS"] = $exists["ID"];
                $response["MASSAGE"] = "TXN_UPDATED";
            }
        } else {
            $columns["CREATE_ON"] = Dates::get_current_millis();
            $columns["CREATE_BY"] = $this->userId;
            $newId = $save->set_table(tableName::COMPANY_MODULE_SUBSCRIPTIONS)->set_columns($columns)->insert();
            if ($newId > 0) {
                $response["SUCCESS"] = $newId;
                $response["MASSAGE"] = "TXN_INSERTED";
            }
        }

        echo json_encode($response);
    }

    private function billing_tables_ready() {
        try {
            $companyId = intval(Session::getCompanyId());
            if (class_exists("BillingDefaults")) {
                $tableReport = BillingDefaults::ensureTables($this->database);
                if (intval(isset($tableReport["SUCCESS"]) ? $tableReport["SUCCESS"] : 0) <= 0) {
                    $this->lastBillingSetup = [
                            "SUCCESS" => 0,
                            "MASSAGE" => "BILLING_TABLE_SYNC_FAILED",
                            "ERRORS" => [isset($tableReport["MESSAGE"]) ? $tableReport["MESSAGE"] : "Billing tables could not be prepared."]
                    ];
                    return FALSE;
                }
            }
            if (!$this->ensure_company_billing_invoice_columns($this->database)) {
                return FALSE;
            }

            $ready = $this->billing_seed_ready($this->database, FALSE);
            if (!$ready && class_exists("BillingDefaults")) {
                if (method_exists("BillingDefaults", "ensureReady")) {
                    $this->lastBillingSetup = BillingDefaults::ensureReady($this->database, $companyId, $this->userId);
                } else {
                    $this->lastBillingSetup = BillingDefaults::seed($this->database, $this->userId, TRUE, $companyId);
                }
                $ready = $this->billing_seed_ready($this->database, FALSE);
            }
            return $ready;
        } catch (\Throwable $e) {
            $this->lastBillingSetup = ["SUCCESS" => 0, "MASSAGE" => "BILLING_SETUP_FAILED", "ERRORS" => [$e->getMessage()]];
            return FALSE;
        }
    }

    private function billing_tables_ready_for($database, $companyId = 0) {
        try {
            if (class_exists("BillingDefaults")) {
                $tableReport = BillingDefaults::ensureTables($database);
                if (intval(isset($tableReport["SUCCESS"]) ? $tableReport["SUCCESS"] : 0) <= 0) {
                    $this->lastBillingSetup = [
                            "SUCCESS" => 0,
                            "MASSAGE" => "BILLING_TABLE_SYNC_FAILED",
                            "ERRORS" => [isset($tableReport["MESSAGE"]) ? $tableReport["MESSAGE"] : "Billing tables could not be prepared."]
                    ];
                    return FALSE;
                }
            }
            if (!$this->ensure_company_billing_invoice_columns($database)) {
                return FALSE;
            }

            $ready = $this->billing_seed_ready($database, TRUE);
            if (!$ready && class_exists("BillingDefaults")) {
                if (method_exists("BillingDefaults", "ensureReady")) {
                    $this->lastBillingSetup = BillingDefaults::ensureReady($database, intval($companyId), $this->userId);
                } else {
                    $this->lastBillingSetup = BillingDefaults::seed($database, $this->userId, TRUE, intval($companyId));
                }
                $ready = $this->billing_seed_ready($database, TRUE);
            }
            return $ready;
        } catch (\Throwable $e) {
            $this->lastBillingSetup = ["SUCCESS" => 0, "MASSAGE" => "BILLING_SETUP_FAILED", "ERRORS" => [$e->getMessage()]];
            return FALSE;
        }
    }

    private function billing_seed_ready($database, $full = TRUE) {
        $migrator = new TableMigrator($database);
        $db = new DbCompanyLoader($database);
        $tables = [
                tableName::PLANS,
                tableName::PLAN_MODULES,
                tableName::PLAN_LIMITS
        ];
        if ($full) {
            $tables = array_merge($tables, [
                    tableName::COMPANY_SUBSCRIPTIONS,
                    tableName::COMPANY_MODULE_SUBSCRIPTIONS,
                    tableName::USAGE_COUNTERS,
                    tableName::BILLING_INVOICES,
                    tableName::PAYMENTS,
                    tableName::UPGRADE_REQUESTS
            ]);
        }

        foreach ($tables as $table) {
            if (!$migrator->tableExists($table)) {
                $this->lastBillingSetup = [
                        "SUCCESS" => 0,
                        "MASSAGE" => "BILLING_TABLE_MISSING",
                        "ERRORS" => ["Missing billing table: " . $table]
                ];
                return FALSE;
            }
        }

        if (class_exists("BillingDefaults") && method_exists("BillingDefaults", "defaultSeedReadiness")) {
            $readiness = BillingDefaults::defaultSeedReadiness($database);
            $this->lastBillingSetup = [
                    "SUCCESS" => !empty($readiness["READY"]) ? 1 : 0,
                    "MASSAGE" => !empty($readiness["READY"]) ? "BILLING_SETUP_READY" : "BILLING_SETUP_FAILED",
                    "COUNTS" => isset($readiness["COUNTS"]) ? $readiness["COUNTS"] : [],
                    "ERRORS" => isset($readiness["ERRORS"]) ? $readiness["ERRORS"] : []
            ];
            return !empty($readiness["READY"]);
        }

        foreach ([tableName::PLANS, tableName::PLAN_MODULES, tableName::PLAN_LIMITS] as $table) {
            $row = $db->select(["COUNT(*) AS TOTAL"], $table)->where(["IS_ACTIVE" => 1])->fetchRow();
            if (!$row || intval($row["TOTAL"]) <= 0) {
                return FALSE;
            }
        }

        return TRUE;
    }

    private function get_company_database($companyId) {
        $result = ["company" => NULL, "database" => NULL];
        if (intval($companyId) <= 0) {
            return $result;
        }

        $db = new DbCompanyLoader(Config::getServerDb());
        $company = $db->select([" * "], tableName::SV_T_COMPANY)->where(["ID" => intval($companyId)])->fetchRow();
        if (!$company) {
            return $result;
        }

        $result["company"] = $company;
        if (intval($company["IS_DATABASE"]) > 0 && !empty($company["DATABASE_NAME"])) {
            $result["database"] = [
                    "HOST_NAME" => $company["HOST_NAME"],
                    "DATABASE_NAME" => $company["DATABASE_NAME"],
                    "DB_USER_NAME" => $company["DB_USER_NAME"],
                    "DB_PASSWORD" => $company["DB_PASSWORD"]
            ];
        }

        return $result;
    }

    private function date_to_millis($date) {
        if (empty($date)) {
            return 0;
        }

        if (is_numeric($date)) {
            return intval($date);
        }

        $time = strtotime($date . " 23:59:59");
        if ($time === FALSE) {
            return 0;
        }

        return $time * 1000;
    }

    private function renewal_reminder_message($company) {
        $name = isset($company["COMPANY_NAME"]) && !empty($company["COMPANY_NAME"]) ? $company["COMPANY_NAME"] : "Company";
        $daysLeft = isset($company["DAYS_LEFT"]) ? intval($company["DAYS_LEFT"]) : 0;
        $status = isset($company["REMINDER_STATUS"]) ? strtoupper($company["REMINDER_STATUS"]) : "DUE_SOON";

        if ($status === "EXPIRED") {
            return $name . " subscription has expired.";
        }
        if ($status === "DUE_TODAY") {
            return $name . " subscription expires today.";
        }
        return $name . " subscription expires in " . $daysLeft . " day(s).";
    }

    private function billing_email_reminder_candidates($type = "ALL") {
        $type = strtoupper(trim($type));
        $now = Dates::get_current_millis();
        $day = 24 * 60 * 60 * 1000;
        $nextSeven = $now + (7 * $day);
        $lastSeven = $now - (7 * $day);
        $candidates = [];

        $db = new DbCompanyLoader(Config::getServerDb());
        $companies = $db->select([
                    "ID", "COMPANY_NAME", "EMAIL", "PHONE_NO", "IS_DATABASE", "DATABASE_NAME",
                    "HOST_NAME", "DB_USER_NAME", "DB_PASSWORD", "VALID_TILL", "PLAN_ID", "IS_ACTIVE"
                ], tableName::SV_T_COMPANY)
                ->filter(" APP_NAME = ? AND IS_ACTIVE = ? ", [Config::APP_NAME, 1])
                ->order("ID", "DESC")
                ->fetchAll();

        if (!is_array($companies)) {
            return [];
        }

        foreach ($companies as $company) {
            $email = trim(isset($company["EMAIL"]) ? $company["EMAIL"] : "");
            if ($email === "") {
                continue;
            }

            $validTill = intval($company["VALID_TILL"]);
            if (($type === "ALL" || $type === "EXPIRY") && $validTill > 0 && $validTill <= $nextSeven) {
                $status = $validTill < $now ? "EXPIRED" : ($validTill <= $now + $day ? "DUE_TODAY" : "DUE_SOON");
                $daysLeft = $validTill < $now ? -1 * max(1, intval(ceil(($now - $validTill) / $day))) : max(0, intval(ceil(($validTill - $now) / $day)));
                $candidates[] = $this->billing_email_candidate("SAAS_BILLING_EXPIRY", intval($company["ID"]), $company, [
                    "STATUS" => $status,
                    "DAYS_LEFT" => $daysLeft,
                    "VALID_TILL" => $validTill
                ]);
            }

            if (intval($company["IS_DATABASE"]) <= 0 || empty($company["DATABASE_NAME"])) {
                continue;
            }

            $database = [
                    "HOST_NAME" => $company["HOST_NAME"],
                    "DATABASE_NAME" => $company["DATABASE_NAME"],
                    "DB_USER_NAME" => $company["DB_USER_NAME"],
                    "DB_PASSWORD" => $company["DB_PASSWORD"]
            ];
            if (!$this->billing_tables_ready_for($database)) {
                continue;
            }

            $companyDb = new DbCompanyLoader($database);
            if ($type === "ALL" || $type === "TRIAL") {
                $trialRows = $companyDb->select([" * "], tableName::COMPANY_SUBSCRIPTIONS)
                        ->filter(" COMPANY_ID = ? AND STATUS = ? AND IS_ACTIVE = ? AND ENDS_ON > ? AND ENDS_ON <= ? ", [
                            intval($company["ID"]),
                            Entitlement::STATUS_TRIAL,
                            1,
                            $now,
                            $nextSeven
                        ])
                        ->order("ENDS_ON", "ASC")
                        ->fetchAll();
                if (is_array($trialRows)) {
                    foreach ($trialRows as $trial) {
                        $candidates[] = $this->billing_email_candidate("SAAS_BILLING_TRIAL_ENDING", intval($trial["ID"]), $company, [
                            "ENDS_ON" => intval($trial["ENDS_ON"]),
                            "DAYS_LEFT" => max(0, intval(ceil((intval($trial["ENDS_ON"]) - $now) / $day)))
                        ]);
                    }
                }
            }

            if ($type === "ALL" || $type === "UNPAID") {
                $invoiceRows = $companyDb->select([" * "], tableName::BILLING_INVOICES)
                        ->filter(" COMPANY_ID = ? AND STATUS IN (?, ?) AND IS_ACTIVE = ? AND DUE_DATE <= ? ", [
                            intval($company["ID"]),
                            "UNPAID",
                            "PARTIAL",
                            1,
                            $nextSeven
                        ])
                        ->order("DUE_DATE", "ASC")
                        ->fetchAll();
                if (is_array($invoiceRows)) {
                    foreach ($invoiceRows as $invoice) {
                        $candidates[] = $this->billing_email_candidate("SAAS_BILLING_INVOICE_UNPAID", intval($invoice["ID"]), $company, [
                            "INVOICE_NO" => $invoice["INVOICE_NO"],
                            "DUE_DATE" => intval($invoice["DUE_DATE"]),
                            "TOTAL_AMOUNT" => floatval($invoice["TOTAL_AMOUNT"]),
                            "PAID_AMOUNT" => floatval($invoice["PAID_AMOUNT"]),
                            "BALANCE_AMOUNT" => max(0, floatval($invoice["TOTAL_AMOUNT"]) - floatval($invoice["PAID_AMOUNT"]))
                        ]);
                    }
                }
            }

            if ($type === "ALL" || $type === "PAYMENT_FAILED" || $type === "PAYMENT_SUCCESS") {
                $statuses = $type === "PAYMENT_FAILED" ? ["FAILED"] : ($type === "PAYMENT_SUCCESS" ? ["PAID"] : ["FAILED", "PAID"]);
                foreach ($statuses as $status) {
                    $paymentRows = $companyDb->select([" * "], tableName::PAYMENTS)
                            ->filter(" COMPANY_ID = ? AND STATUS = ? AND IS_ACTIVE = ? AND CREATE_ON >= ? ", [
                                intval($company["ID"]),
                                $status,
                                1,
                                $lastSeven
                            ])
                            ->order("ID", "DESC")
                            ->limit(20)
                            ->fetchAll();
                    if (!is_array($paymentRows)) {
                        continue;
                    }
                    foreach ($paymentRows as $payment) {
                        $candidates[] = $this->billing_email_candidate($status === "PAID" ? "SAAS_BILLING_PAYMENT_SUCCESS" : "SAAS_BILLING_PAYMENT_FAILED", intval($payment["ID"]), $company, [
                            "AMOUNT" => floatval($payment["AMOUNT"]),
                            "GATEWAY" => $payment["GATEWAY"],
                            "GATEWAY_PAYMENT_ID" => $payment["GATEWAY_PAYMENT_ID"],
                            "PAYMENT_ON" => intval($payment["PAYMENT_ON"])
                        ]);
                    }
                }
            }

            if (count($candidates) >= 100) {
                break;
            }
        }

        return array_slice($candidates, 0, 100);
    }

    private function billing_email_candidate($type, $relatedId, $company, $context = []) {
        $companyName = isset($company["COMPANY_NAME"]) && trim($company["COMPANY_NAME"]) !== "" ? trim($company["COMPANY_NAME"]) : "Customer";
        $context["COMPANY_ID"] = intval($company["ID"]);
        $context["COMPANY_NAME"] = $companyName;
        $context["EMAIL"] = trim($company["EMAIL"]);
        $context = $this->billing_email_template_context($context);
        $fallbackSubject = $this->billing_email_subject($type, $context);
        $fallbackBody = $this->billing_email_body($type, $context);
        $template = SystemEmail::renderTemplate($type, $context, $fallbackSubject, $fallbackBody);

        return [
                "TYPE" => $type,
                "RELATED_ID" => intval($relatedId),
                "COMPANY_ID" => intval($company["ID"]),
                "COMPANY_NAME" => $companyName,
                "TO_EMAILS" => trim($company["EMAIL"]),
                "SUBJECT" => $template["SUBJECT"],
                "BODY_TEXT" => $template["BODY_TEXT"],
                "BODY_HTML" => isset($template["BODY_HTML"]) ? $template["BODY_HTML"] : "",
                "CONTEXT" => $context
        ];
    }

    private function billing_email_template_context($context) {
        $billingUrl = $this->platform_system_setting("SAAS_BILLING_PUBLIC_URL");
        if ($billingUrl === "") {
            $billingUrl = "/billing/upgrade";
        }
        $context["BILLING_URL"] = $billingUrl;
        foreach (["VALID_TILL", "ENDS_ON", "DUE_DATE", "PAYMENT_ON"] as $key) {
            if (isset($context[$key])) {
                $context[$key . "_DATE"] = $this->millis_to_display_date($context[$key]);
            }
        }
        foreach (["AMOUNT", "TOTAL_AMOUNT", "PAID_AMOUNT", "BALANCE_AMOUNT", "REQUESTED_AMOUNT"] as $key) {
            if (isset($context[$key])) {
                $context[$key . "_DISPLAY"] = number_format(floatval($context[$key]), 2);
            }
        }
        return $context;
    }

    private function billing_email_subject($type, $context) {
        $companyName = $context["COMPANY_NAME"];
        if ($type === "SAAS_BILLING_TRIAL_ENDING") {
            return "Your trial is ending soon";
        }
        if ($type === "SAAS_BILLING_INVOICE_UNPAID") {
            return "Payment reminder for invoice " . $context["INVOICE_NO"];
        }
        if ($type === "SAAS_BILLING_PAYMENT_FAILED") {
            return "Payment failed for your subscription";
        }
        if ($type === "SAAS_BILLING_PAYMENT_SUCCESS") {
            return "Payment received successfully";
        }
        return "Subscription reminder for " . $companyName;
    }

    private function billing_email_body($type, $context) {
        $name = $context["COMPANY_NAME"];
        $billingUrl = $this->platform_system_setting("SAAS_BILLING_PUBLIC_URL");
        if ($billingUrl === "") {
            $billingUrl = "/billing/upgrade";
        }

        if ($type === "SAAS_BILLING_TRIAL_ENDING") {
            return "Hello " . $name . ",\n\nYour trial will end on " . $this->millis_to_display_date($context["ENDS_ON"]) . ". Please choose a paid plan to continue uninterrupted access.\n\nBilling page: " . $billingUrl . "\n\nThank you.";
        }
        if ($type === "SAAS_BILLING_INVOICE_UNPAID") {
            return "Hello " . $name . ",\n\nInvoice " . $context["INVOICE_NO"] . " has a balance of Rs. " . number_format(floatval($context["BALANCE_AMOUNT"]), 2) . ". Due date: " . $this->millis_to_display_date($context["DUE_DATE"]) . ".\n\nPlease complete payment from your billing page: " . $billingUrl . "\n\nThank you.";
        }
        if ($type === "SAAS_BILLING_PAYMENT_FAILED") {
            return "Hello " . $name . ",\n\nYour subscription payment of Rs. " . number_format(floatval($context["AMOUNT"]), 2) . " could not be completed. Please retry from your billing page.\n\nBilling page: " . $billingUrl . "\n\nThank you.";
        }
        if ($type === "SAAS_BILLING_PAYMENT_SUCCESS") {
            return "Hello " . $name . ",\n\nWe received your subscription payment of Rs. " . number_format(floatval($context["AMOUNT"]), 2) . ". Your billing record has been updated.\n\nThank you.";
        }

        $status = isset($context["STATUS"]) ? strtoupper($context["STATUS"]) : "DUE_SOON";
        if ($status === "EXPIRED") {
            return "Hello " . $name . ",\n\nYour subscription expired on " . $this->millis_to_display_date($context["VALID_TILL"]) . ". Please renew to restore full access.\n\nBilling page: " . $billingUrl . "\n\nThank you.";
        }
        return "Hello " . $name . ",\n\nYour subscription will expire on " . $this->millis_to_display_date($context["VALID_TILL"]) . ". Please renew before expiry to avoid interruption.\n\nBilling page: " . $billingUrl . "\n\nThank you.";
    }

    private function ensure_billing_email_outbox() {
        return SystemEmail::ensureOutboxTable();
    }

    private function queue_billing_email_candidate($candidate) {
        if (empty($candidate["TO_EMAILS"]) || empty($candidate["SUBJECT"])) {
            return 0;
        }

        $mailDatabase = Config::getServerDb();
        $db = new DbCompanyLoader($mailDatabase);
        $exists = $db->select(["ID"], tableName::SYSTEM_EMAIL_OUTBOX)
                ->filter(" RELATED_TYPE = ? AND RELATED_ID = ? AND TO_EMAILS = ? AND SEND_STATUS IN (?, ?, ?) AND IS_ACTIVE = ? ", [
                    $candidate["TYPE"],
                    intval($candidate["RELATED_ID"]),
                    $candidate["TO_EMAILS"],
                    "QUEUED",
                    "DRAFT",
                    "SENT",
                    1
                ])
                ->fetchRow();
        if ($exists) {
            return 0;
        }

        return SystemEmail::queue([
                    "APP_CODE" => $this->billingEmailAppCode,
                    "TO_EMAILS" => $candidate["TO_EMAILS"],
                    "SUBJECT" => $candidate["SUBJECT"],
                    "BODY_HTML" => isset($candidate["BODY_HTML"]) && trim($candidate["BODY_HTML"]) !== "" ? $candidate["BODY_HTML"] : nl2br(htmlspecialchars($candidate["BODY_TEXT"])),
                    "BODY_TEXT" => $candidate["BODY_TEXT"],
                    "ATTACHMENT_JSON" => json_encode(["CONTEXT" => $candidate["CONTEXT"]]),
                    "RELATED_TYPE" => $candidate["TYPE"],
                    "RELATED_ID" => intval($candidate["RELATED_ID"]),
                    "SEND_STATUS" => "QUEUED"
                        ], $this->userId);
    }

    private function millis_to_display_date($millis) {
        $millis = intval($millis);
        if ($millis <= 0) {
            return "-";
        }
        return date("d-m-Y", intval($millis / 1000));
    }

    private function plan_amount_for_cycle($plan, $billingCycle) {
        $billingCycle = strtoupper($billingCycle);
        if ($billingCycle === "YEARLY") {
            return floatval($plan["YEARLY_PRICE"]);
        }
        if ($billingCycle === "QUARTERLY") {
            return floatval($plan["MONTHLY_PRICE"]) * 3;
        }
        return floatval($plan["MONTHLY_PRICE"]);
    }

    private function module_amount_for_cycle($module, $billingCycle) {
        $billingCycle = strtoupper($billingCycle);
        if ($billingCycle === "YEARLY") {
            return floatval($module["YEARLY"]);
        }
        if ($billingCycle === "QUARTERLY") {
            return floatval($module["MONTHLY"]) * 3;
        }
        return floatval($module["MONTHLY"]);
    }

    private function monthly_recurring_amount($subscription) {
        $amount = floatval($subscription["AMOUNT"]);
        $cycle = strtoupper(isset($subscription["BILLING_CYCLE"]) ? $subscription["BILLING_CYCLE"] : "MONTHLY");
        if ($cycle === "YEARLY") {
            return $amount / 12;
        }
        if ($cycle === "QUARTERLY") {
            return $amount / 3;
        }
        return $amount;
    }

    private function current_company_subscription($database, $companyId) {
        $db = new DbCompanyLoader($database);
        return $db->select([" * "], tableName::COMPANY_SUBSCRIPTIONS)
                ->filter(" COMPANY_ID = ? AND STATUS IN (?, ?) AND IS_ACTIVE = ? AND (ENDS_ON = ? OR ENDS_ON >= ?) ", [
                    intval($companyId),
                    Entitlement::STATUS_ACTIVE,
                    Entitlement::STATUS_TRIAL,
                    1,
                    0,
                    Dates::get_current_millis()
                ])
                ->order("ID", "DESC")
                ->fetchRow();
    }

    private function classify_plan_change($currentSubscription, $requestedAmount, $requestedCycle) {
        if (!$currentSubscription) {
            return "UPGRADE";
        }

        $currentMrr = $this->monthly_recurring_amount($currentSubscription);
        $requestedMrr = $this->monthly_recurring_amount([
                "AMOUNT" => floatval($requestedAmount),
                "BILLING_CYCLE" => $requestedCycle
        ]);

        if ($requestedMrr + 0.01 < $currentMrr) {
            return "DOWNGRADE";
        }
        if ($requestedMrr > $currentMrr + 0.01) {
            return "UPGRADE";
        }
        return "PLAN_CHANGE";
    }

    private function plan_change_admin_note($changeType, $subscriptionStatus, $effectiveOn, $adminNote = "") {
        $message = $changeType . " approved.";
        if ($subscriptionStatus === "SCHEDULED") {
            $message = $changeType . " scheduled from " . date("d-m-Y", intval($effectiveOn) / 1000) . ".";
        } elseif ($subscriptionStatus === "PENDING_PAYMENT") {
            $message = $changeType . " approved. Plan activates after payment.";
        }

        $adminNote = trim($adminNote);
        return $adminNote === "" ? $message : $message . " " . $adminNote;
    }

    private function end_date_for_cycle($billingCycle, $startsOn) {
        $days = 30;
        $billingCycle = strtoupper($billingCycle);
        if ($billingCycle === "QUARTERLY") {
            $days = 90;
        } elseif ($billingCycle === "YEARLY") {
            $days = 365;
        }
        return intval($startsOn) + ($days * 24 * 60 * 60 * 1000);
    }

    private function get_company_usage_summary($database, $companyId, $company) {
        $limits = [
                Entitlement::LIMIT_SALES_INVOICE_MONTHLY => [
                        "label" => "Sales invoices this month",
                        "used" => $this->get_usage_count_for($database, $companyId, Entitlement::LIMIT_SALES_INVOICE_MONTHLY)
                ],
                Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY => [
                        "label" => "Purchase invoices this month",
                        "used" => $this->get_usage_count_for($database, $companyId, Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY)
                ],
                Entitlement::LIMIT_PRODUCTS_TOTAL => [
                        "label" => "Products",
                        "used" => $this->get_table_usage_for($database, tableName::T_INVENTORY_MASTER)
                ],
                Entitlement::LIMIT_LEDGERS_TOTAL => [
                        "label" => "Ledgers and customers",
                        "used" => $this->get_table_usage_for($database, tableName::T_LEDGER_MASTER)
                ],
                Entitlement::LIMIT_USERS_TOTAL => [
                        "label" => "Users",
                        "used" => $this->get_table_usage_for($database, tableName::T_USERS)
                ],
                Entitlement::LIMIT_WHATSAPP_MONTHLY => [
                        "label" => "WhatsApp messages this month",
                        "used" => $this->get_usage_count_for($database, $companyId, Entitlement::LIMIT_WHATSAPP_MONTHLY)
                ],
                Entitlement::LIMIT_AI_IMPORT_MONTHLY => [
                        "label" => "AI imports this month",
                        "used" => $this->get_usage_count_for($database, $companyId, Entitlement::LIMIT_AI_IMPORT_MONTHLY)
                ]
        ];

        $planId = $this->get_active_plan_id_for($database, $companyId, $company);
        $planLimits = $this->get_plan_limits_for($database, $planId);
        $freeLimits = $this->get_free_limits();
        foreach ($limits as $key => $row) {
            if (array_key_exists($key, $planLimits)) {
                $limits[$key]["limit"] = intval($planLimits[$key]);
            } else {
                $limits[$key]["limit"] = $planId > 0 && count($planLimits) > 0 ? -1 : (isset($freeLimits[$key]) ? intval($freeLimits[$key]) : 0);
            }
            $limits[$key]["percent"] = $this->usage_percent($row["used"], $limits[$key]["limit"]);
        }

        return $limits;
    }

    private function rollover_usage_counters_for_database($database, $companyId, $month, $year, $resetCurrent = FALSE, $archiveOlderThanMonths = 0) {
        $month = intval($month);
        $year = intval($year);
        if ($month < 1 || $month > 12 || $year < 2000) {
            return [
                    "SUCCESS" => 0,
                    "MASSAGE" => "INVALID_USAGE_PERIOD",
                    "COMPANY_ID" => intval($companyId),
                    "MONTH" => $month,
                    "YEAR" => $year,
                    "CREATED" => 0,
                    "RESET" => 0,
                    "ARCHIVED" => 0
            ];
        }

        $result = [
                "SUCCESS" => 0,
                "MASSAGE" => "TXN_FAILED",
                "COMPANY_ID" => intval($companyId),
                "MONTH" => $month,
                "YEAR" => $year,
                "CREATED" => 0,
                "RESET" => 0,
                "ARCHIVED" => 0
        ];

        try {
            if (class_exists("BillingDefaults")) {
                BillingDefaults::seed($database, $this->userId, FALSE, intval($companyId));
            }

            $db = new DbCompanyLoader($database);
            if (!$db->tableExists(tableName::USAGE_COUNTERS)) {
                $result["MASSAGE"] = "USAGE_COUNTERS_NOT_READY";
                return $result;
            }

            $save = new DbCompanySave($database);
            foreach ($this->monthly_usage_keys() as $limitKey) {
                $row = $db->select(["ID"], tableName::USAGE_COUNTERS)
                        ->filter(" COMPANY_ID = ? AND LIMIT_KEY = ? AND PERIOD_MONTH = ? AND PERIOD_YEAR = ? AND IS_ACTIVE = ? ", [
                            intval($companyId),
                            $limitKey,
                            $month,
                            $year,
                            1
                        ])
                        ->fetchRow();

                if ($row) {
                    if ($resetCurrent) {
                        $save->set_table(tableName::USAGE_COUNTERS)
                                ->set_columns([
                                    "USED_COUNT" => 0,
                                    "UPDATE_BY" => $this->userId,
                                    "UPDATE_ON" => Dates::get_current_millis()
                                ])
                                ->update(["ID" => intval($row["ID"])]);
                        $result["RESET"]++;
                    }
                    continue;
                }

                $insertId = $save->set_table(tableName::USAGE_COUNTERS)
                        ->set_columns([
                            "COMPANY_ID" => intval($companyId),
                            "LIMIT_KEY" => $limitKey,
                            "USED_COUNT" => 0,
                            "PERIOD_MONTH" => $month,
                            "PERIOD_YEAR" => $year,
                            "CREATE_BY" => $this->userId,
                            "CREATE_ON" => Dates::get_current_millis(),
                            "IS_ACTIVE" => 1
                        ])
                        ->insert();
                if (intval($insertId) > 0) {
                    $result["CREATED"]++;
                }
            }

            $result["ARCHIVED"] = $this->archive_old_usage_counters($database, intval($companyId), $month, $year, intval($archiveOlderThanMonths));
            $result["SUCCESS"] = 1;
            $result["MASSAGE"] = "USAGE_ROLLOVER_DONE";
        } catch (Exception $e) {
            $result["MASSAGE"] = "USAGE_ROLLOVER_FAILED: " . $e->getMessage();
        }

        return $result;
    }

    private function monthly_usage_keys() {
        return [
                Entitlement::LIMIT_SALES_INVOICE_MONTHLY,
                Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY,
                Entitlement::LIMIT_WHATSAPP_MONTHLY,
                Entitlement::LIMIT_AI_IMPORT_MONTHLY
        ];
    }

    private function archive_old_usage_counters($database, $companyId, $month, $year, $archiveOlderThanMonths) {
        if (intval($archiveOlderThanMonths) <= 0) {
            return 0;
        }

        $cutoffSerial = (intval($year) * 12 + intval($month)) - intval($archiveOlderThanMonths);
        $db = new DbCompanyLoader($database);
        $rows = $db->select(["ID", "PERIOD_MONTH", "PERIOD_YEAR"], tableName::USAGE_COUNTERS)
                ->where(["COMPANY_ID" => intval($companyId), "IS_ACTIVE" => 1])
                ->fetchAll();
        if (!is_array($rows)) {
            return 0;
        }

        $archived = 0;
        $save = new DbCompanySave($database);
        foreach ($rows as $row) {
            $periodSerial = intval($row["PERIOD_YEAR"]) * 12 + intval($row["PERIOD_MONTH"]);
            if ($periodSerial >= $cutoffSerial) {
                continue;
            }

            $ok = $save->set_table(tableName::USAGE_COUNTERS)
                    ->set_columns([
                        "IS_ACTIVE" => 0,
                        "UPDATE_BY" => $this->userId,
                        "UPDATE_ON" => Dates::get_current_millis()
                    ])
                    ->update(["ID" => intval($row["ID"])]);
            if ($ok > 0) {
                $archived++;
            }
        }

        return $archived;
    }

    private function get_active_plan_id_for($database, $companyId, $company) {
        $now = Dates::get_current_millis();
        $db = new DbCompanyLoader($database);
        $subscription = $db->select(["PLAN_ID"], tableName::COMPANY_SUBSCRIPTIONS)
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

        if ($subscription && intval($subscription["PLAN_ID"]) > 0) {
            return intval($subscription["PLAN_ID"]);
        }

        $validTill = isset($company["VALID_TILL"]) ? intval($company["VALID_TILL"]) : 0;
        if (isset($company["PLAN_ID"]) && intval($company["PLAN_ID"]) > 0 && ($validTill === 0 || $validTill >= $now)) {
            return intval($company["PLAN_ID"]);
        }

        $freePlan = $db->select(["ID"], tableName::PLANS)
                ->filter(" CODE = ? AND IS_ACTIVE = ? ", [Entitlement::PLAN_FREE, 1])
                ->fetchRow();
        return $freePlan ? intval($freePlan["ID"]) : 0;
    }

    private function get_plan_limits_for($database, $planId) {
        $limits = [];
        if (intval($planId) <= 0) {
            return $limits;
        }

        $db = new DbCompanyLoader($database);
        $rows = $db->select(["LIMIT_KEY", "LIMIT_VALUE"], tableName::PLAN_LIMITS)
                ->where(["PLAN_ID" => intval($planId), "IS_ACTIVE" => 1])
                ->fetchAll();
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $limits[$row["LIMIT_KEY"]] = intval($row["LIMIT_VALUE"]);
            }
        }
        return $limits;
    }

    private function get_usage_count_for($database, $companyId, $limitKey) {
        try {
            $db = new DbCompanyLoader($database);
            if (!$db->tableExists(tableName::USAGE_COUNTERS)) {
                return 0;
            }

            $row = $db->select(["USED_COUNT"], tableName::USAGE_COUNTERS)
                    ->filter(" COMPANY_ID = ? AND LIMIT_KEY = ? AND PERIOD_MONTH = ? AND PERIOD_YEAR = ? AND IS_ACTIVE = ? ", [
                        intval($companyId),
                        $limitKey,
                        intval(date("n")),
                        intval(date("Y")),
                        1
                    ])
                    ->fetchRow();
            return $row ? intval($row["USED_COUNT"]) : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    private function get_table_usage_for($database, $tableName) {
        try {
            $db = new DbCompanyLoader($database);
            if (!$db->tableExists($tableName)) {
                return 0;
            }

            $row = $db->count("*", $tableName)->where(["IS_ACTIVE" => 1])->fetchRow();
            return $row ? intval($row["TOTAL"]) : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    private function get_free_limits() {
        return [
                Entitlement::LIMIT_SALES_INVOICE_MONTHLY => 50,
                Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY => 20,
                Entitlement::LIMIT_PRODUCTS_TOTAL => 100,
                Entitlement::LIMIT_LEDGERS_TOTAL => 100,
                Entitlement::LIMIT_USERS_TOTAL => 1,
                Entitlement::LIMIT_WHATSAPP_MONTHLY => 10,
                Entitlement::LIMIT_AI_IMPORT_MONTHLY => 0
        ];
    }

    private function usage_percent($used, $limit) {
        if (intval($limit) < 0) {
            return 0;
        }
        if (intval($limit) === 0) {
            return intval($used) > 0 ? 100 : 0;
        }
        return min(100, round((intval($used) / intval($limit)) * 100));
    }

    private function load_billing_invoice($database, $companyId, $invoiceId) {
        if (intval($invoiceId) <= 0) {
            return FALSE;
        }
        $db = new DbCompanyLoader($database);
        return $db->select([" * "], tableName::BILLING_INVOICES)
                ->where(["ID" => intval($invoiceId), "COMPANY_ID" => intval($companyId), "IS_ACTIVE" => 1])
                ->fetchRow();
    }

    private function billing_razorpay_config($database) {
        return [
                "KEY_ID" => $this->billing_secret($database, "KEY_ID"),
                "KEY_SECRET" => $this->billing_secret($database, "KEY_SECRET")
        ];
    }

    private function platform_razorpay_config_data() {
        $keyId = $this->platform_billing_secret("KEY_ID");
        $keySecret = $this->platform_billing_secret("KEY_SECRET");
        return [
                "MODE" => $this->platform_billing_secret("MODE") ?: "TEST",
                "KEY_ID" => $keyId,
                "KEY_SECRET" => $keySecret,
                "WEBHOOK_SECRET" => $this->platform_billing_secret("WEBHOOK_SECRET"),
                "READY" => $keyId !== "" && $keySecret !== "" ? 1 : 0
        ];
    }

    private function platform_billing_secret($key) {
        try {
            if (!$this->ensure_platform_secret_table()) {
                return "";
            }
            $db = new DbCompanyLoader(Config::getServerDb());
            $row = $db->select(["SECRET_VALUE"], tableName::INTEGRATION_SECRETS)
                    ->where(["APP_CODE" => $this->platformBillingAppCode, "SECRET_KEY" => $key, "IS_ACTIVE" => 1])
                    ->fetchRow();
            return $row ? trim($row["SECRET_VALUE"]) : "";
        } catch (Exception $e) {
            return "";
        }
    }

    private function save_platform_billing_secret($key, $value) {
        $db = new DbCompanyLoader(Config::getServerDb());
        $row = $db->select(["ID"], tableName::INTEGRATION_SECRETS)
                ->where(["APP_CODE" => $this->platformBillingAppCode, "SECRET_KEY" => $key, "IS_ACTIVE" => 1])
                ->fetchRow();
        $save = new DbCompanySave(Config::getServerDb());
        if ($row) {
            return $save->set_table(tableName::INTEGRATION_SECRETS)
                            ->set_columns(["SECRET_VALUE" => $value, "UPDATE_ON" => Dates::get_current_millis()])
                            ->update(["ID" => $row["ID"]]);
        }

        return $save->set_table(tableName::INTEGRATION_SECRETS)
                        ->set_columns([
                            "APP_CODE" => $this->platformBillingAppCode,
                            "SECRET_KEY" => $key,
                            "SECRET_VALUE" => $value,
                            "CREATE_ON" => Dates::get_current_millis(),
                            "UPDATE_ON" => Dates::get_current_millis(),
                            "IS_ACTIVE" => 1
                        ])->insert();
    }

    private function ensure_platform_secret_table() {
        try {
            $tableMigrator = new TableMigrator(Config::getServerDb());
            if (!$tableMigrator->tableExists(tableName::INTEGRATION_SECRETS)) {
                $tableMigrator->createTable(tableName::INTEGRATION_SECRETS, TableColumns::integrationSecretsColumns);
            }
            $tableMigrator->syncColumns(tableName::INTEGRATION_SECRETS, TableColumns::integrationSecretsColumns);
            $tableMigrator->addIndex(tableName::INTEGRATION_SECRETS, "idx_platform_integration_secrets_app", "APP_CODE");
            return TRUE;
        } catch (Exception $e) {
            return FALSE;
        }
    }

    private function ensure_platform_webhook_events_table() {
        try {
            $tableMigrator = new TableMigrator(Config::getServerDb());
            if (!$tableMigrator->tableExists(tableName::PAYMENT_WEBHOOK_EVENTS)) {
                $tableMigrator->createTable(tableName::PAYMENT_WEBHOOK_EVENTS, TableColumns::paymentWebhookEventsColumns);
            }
            $tableMigrator->syncColumns(tableName::PAYMENT_WEBHOOK_EVENTS, TableColumns::paymentWebhookEventsColumns);
            $tableMigrator->addIndex(tableName::PAYMENT_WEBHOOK_EVENTS, "idx_platform_payment_webhook_provider", "PROVIDER");
            $tableMigrator->addIndex(tableName::PAYMENT_WEBHOOK_EVENTS, "idx_platform_payment_webhook_company", "COMPANY_ID");
            $tableMigrator->addIndex(tableName::PAYMENT_WEBHOOK_EVENTS, "idx_platform_payment_webhook_status", "PROCESS_STATUS");
            return TRUE;
        } catch (Exception $e) {
            return FALSE;
        }
    }

    private function log_platform_webhook_event($eventName, $eventId, $orderId, $paymentId, $signature, $payloadJson, $status, $message) {
        try {
            if (!$this->ensure_platform_webhook_events_table()) {
                return 0;
            }

            $save = new DbCompanySave(Config::getServerDb());
            $id = $save->set_table(tableName::PAYMENT_WEBHOOK_EVENTS)
                    ->set_columns([
                        "PROVIDER" => "RAZORPAY",
                        "EVENT_ID" => trim($eventId),
                        "EVENT_NAME" => trim($eventName),
                        "PROVIDER_LINK_ID" => trim($orderId),
                        "PROVIDER_ORDER_ID" => trim($orderId),
                        "PROVIDER_PAYMENT_ID" => trim($paymentId),
                        "SIGNATURE" => trim($signature),
                        "PAYLOAD_JSON" => $payloadJson,
                        "PROCESS_STATUS" => trim($status),
                        "MESSAGE" => trim($message),
                        "RECEIVED_ON" => Dates::get_current_millis(),
                        "PROCESSED_ON" => 0,
                        "IS_ACTIVE" => 1
                    ])->insert();
            return $id > 0 ? intval($id) : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    private function update_platform_webhook_event($logId, $status, $message, $companyId = 0, $invoiceId = 0, $orderId = "", $paymentId = "", $eventName = "", $eventId = "") {
        try {
            if (intval($logId) <= 0) {
                return FALSE;
            }

            $columns = [
                    "COMPANY_ID" => intval($companyId),
                    "BILLING_INVOICE_ID" => intval($invoiceId),
                    "PROCESS_STATUS" => trim($status),
                    "MESSAGE" => trim($message),
                    "PROCESSED_ON" => Dates::get_current_millis()
            ];
            if ($orderId !== "") {
                $columns["PROVIDER_LINK_ID"] = trim($orderId);
                $columns["PROVIDER_ORDER_ID"] = trim($orderId);
            }
            if ($paymentId !== "") {
                $columns["PROVIDER_PAYMENT_ID"] = trim($paymentId);
            }
            if ($eventName !== "") {
                $columns["EVENT_NAME"] = trim($eventName);
            }
            if ($eventId !== "") {
                $columns["EVENT_ID"] = trim($eventId);
            }

            $save = new DbCompanySave(Config::getServerDb());
            return $save->set_table(tableName::PAYMENT_WEBHOOK_EVENTS)->set_columns($columns)->update(["ID" => intval($logId)]) > 0;
        } catch (Exception $e) {
            return FALSE;
        }
    }

    private function send_paid_invoice_to_crm($database, $invoiceId) {
        try {
            if (intval($this->platform_system_setting("SAAS_BILLING_CRM_WEBHOOK_ENABLED")) <= 0) {
                return ["SUCCESS" => 0, "MASSAGE" => "CRM_WEBHOOK_DISABLED"];
            }

            $url = trim($this->platform_system_setting("SAAS_BILLING_CRM_WEBHOOK_URL"));
            if ($url === "") {
                return ["SUCCESS" => 0, "MASSAGE" => "CRM_WEBHOOK_URL_MISSING"];
            }

            if (!$this->ensure_platform_webhook_events_table()) {
                return ["SUCCESS" => 0, "MASSAGE" => "WEBHOOK_LOG_TABLE_NOT_READY"];
            }

            $db = new DbCompanyLoader($database);
            $invoice = $db->select([" * "], tableName::BILLING_INVOICES)
                    ->where(["ID" => intval($invoiceId), "IS_ACTIVE" => 1])
                    ->fetchRow();
            if (!$invoice || strtoupper($invoice["STATUS"]) !== "PAID") {
                return ["SUCCESS" => 0, "MASSAGE" => "INVOICE_NOT_PAID"];
            }
            if ($this->paid_invoice_already_sent_to_crm($invoiceId, intval($invoice["COMPANY_ID"]))) {
                return ["SUCCESS" => 1, "MASSAGE" => "CRM_WEBHOOK_ALREADY_SENT"];
            }

            $payload = $this->paid_invoice_crm_payload($database, $invoice);
            $body = json_encode($payload, JSON_UNESCAPED_SLASHES);
            if ($body === FALSE) {
                return ["SUCCESS" => 0, "MASSAGE" => "CRM_PAYLOAD_ENCODE_FAILED"];
            }

            $secret = $this->platform_billing_secret("CRM_WEBHOOK_SECRET");
            $signature = $secret !== "" ? hash_hmac("sha256", $body, $secret) : "";
            $latestPayment = isset($payload["latest_payment"]) && is_array($payload["latest_payment"]) ? $payload["latest_payment"] : [];
            $eventId = "CRM-INVOICE-PAID-" . intval($invoice["COMPANY_ID"]) . "-" . intval($invoiceId);
            $headers = [
                    "Content-Type: application/json",
                    "X-Billing-Event: billing.invoice.paid",
                    "X-Billing-Invoice-Id: " . intval($invoiceId),
                    "X-Billing-Company-Id: " . intval($invoice["COMPANY_ID"])
            ];
            if ($signature !== "") {
                $headers[] = "X-Billing-Signature: " . $signature;
            }

            $result = $this->post_json_to_crm_webhook($url, $body, $headers);
            $httpCode = intval($result["HTTP_CODE"]);
            $ok = $result["SUCCESS"] > 0 && $httpCode >= 200 && $httpCode < 300;
            $message = $ok ? "CRM webhook HTTP " . $httpCode : trim($result["MESSAGE"] . " HTTP " . $httpCode);
            $this->log_outbound_crm_webhook_event(
                    intval($invoice["COMPANY_ID"]),
                    intval($invoiceId),
                    $eventId,
                    $body,
                    $ok ? "PROCESSED" : "FAILED",
                    $message,
                    $signature,
                    isset($latestPayment["GATEWAY_ORDER_ID"]) ? $latestPayment["GATEWAY_ORDER_ID"] : "",
                    isset($latestPayment["GATEWAY_PAYMENT_ID"]) ? $latestPayment["GATEWAY_PAYMENT_ID"] : ""
            );

            return ["SUCCESS" => $ok ? 1 : 0, "MASSAGE" => $ok ? "CRM_WEBHOOK_SENT" : "CRM_WEBHOOK_FAILED", "RS" => $result];
        } catch (Exception $e) {
            return ["SUCCESS" => 0, "MASSAGE" => "CRM_WEBHOOK_EXCEPTION"];
        }
    }

    private function paid_invoice_already_sent_to_crm($invoiceId, $companyId) {
        try {
            $db = new DbCompanyLoader(Config::getServerDb());
            $row = $db->select(["ID"], tableName::PAYMENT_WEBHOOK_EVENTS)
                    ->where([
                        "PROVIDER" => "CRM_OUTBOUND",
                        "COMPANY_ID" => intval($companyId),
                        "BILLING_INVOICE_ID" => intval($invoiceId),
                        "EVENT_NAME" => "billing.invoice.paid",
                        "PROCESS_STATUS" => "PROCESSED",
                        "IS_ACTIVE" => 1
                    ])
                    ->fetchRow();
            return $row ? TRUE : FALSE;
        } catch (Exception $e) {
            return FALSE;
        }
    }

    private function paid_invoice_crm_payload($database, $invoice) {
        $db = new DbCompanyLoader($database);
        $companyId = intval($invoice["COMPANY_ID"]);
        $target = $this->get_company_database($companyId);
        $payments = $db->select([" * "], tableName::PAYMENTS)
                ->where(["BILLING_INVOICE_ID" => intval($invoice["ID"]), "COMPANY_ID" => $companyId, "IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->fetchAll();
        if (!is_array($payments)) {
            $payments = [];
        }

        $latestPaid = [];
        foreach ($payments as $payment) {
            if (strtoupper($payment["STATUS"]) === "PAID") {
                $latestPaid = $payment;
                break;
            }
        }

        $subscription = [];
        $plan = [];
        if (intval($invoice["SUBSCRIPTION_ID"]) > 0) {
            $subscription = $db->select([" * "], tableName::COMPANY_SUBSCRIPTIONS)
                    ->where(["ID" => intval($invoice["SUBSCRIPTION_ID"]), "COMPANY_ID" => $companyId, "IS_ACTIVE" => 1])
                    ->fetchRow();
            if ($subscription) {
                $plan = $db->select([" * "], tableName::PLANS)
                        ->where(["ID" => intval($subscription["PLAN_ID"]), "IS_ACTIVE" => 1])
                        ->fetchRow();
            }
        }

        $moduleAddon = [];
        $module = [];
        if (strtoupper(isset($invoice["SOURCE_TYPE"]) ? $invoice["SOURCE_TYPE"] : "") === "MODULE_ADDON") {
            $moduleAddon = $db->select([" * "], tableName::COMPANY_MODULE_SUBSCRIPTIONS)
                    ->where(["ID" => intval($invoice["SOURCE_ID"]), "COMPANY_ID" => $companyId, "IS_ACTIVE" => 1])
                    ->fetchRow();
            if ($moduleAddon) {
                $module = $db->select([" * "], tableName::MODULES)
                        ->where(["CODE" => intval($moduleAddon["MODULE_CODE"]), "IS_ACTIVE" => 1])
                        ->fetchRow();
            }
        }

        return [
                "event" => "billing.invoice.paid",
                "sent_on" => Dates::get_current_millis(),
                "company" => $this->safe_company_for_crm($target["company"]),
                "invoice" => $invoice,
                "payments" => $payments,
                "latest_payment" => $latestPaid ? $latestPaid : NULL,
                "subscription" => $subscription ? $subscription : NULL,
                "plan" => $plan ? $plan : NULL,
                "module_addon" => $moduleAddon ? $moduleAddon : NULL,
                "module" => $module ? $module : NULL,
                "links" => [
                        "invoice_url" => $this->absolute_billing_url("/billing/invoice/" . intval($invoice["ID"])),
                        "receipt_url" => $latestPaid ? $this->absolute_billing_url("/billing/receipt/" . intval($latestPaid["ID"])) : ""
                ]
        ];
    }

    private function safe_company_for_crm($company) {
        if (!is_array($company)) {
            return NULL;
        }

        $allowed = [
                "ID", "UUID", "COMPANY_NAME", "CONTACT_PERSON", "EMAIL", "PHONE_NO", "MOBILE_NO",
                "GSTIN", "GST_NO", "ADDRESS", "CITY", "STATE", "COUNTRY", "PINCODE",
                "PLAN_ID", "VALID_TILL", "IS_LICENCED"
        ];
        $safe = [];
        foreach ($allowed as $key) {
            if (array_key_exists($key, $company)) {
                $safe[$key] = $company[$key];
            }
        }
        return $safe;
    }

    private function post_json_to_crm_webhook($url, $body, $headers) {
        if (!function_exists("curl_init")) {
            return ["SUCCESS" => 0, "HTTP_CODE" => 0, "MESSAGE" => "CURL_NOT_AVAILABLE", "BODY" => ""];
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $responseBody = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
        curl_close($ch);

        if ($errno) {
            return ["SUCCESS" => 0, "HTTP_CODE" => $httpCode, "MESSAGE" => $error, "BODY" => $responseBody];
        }
        return ["SUCCESS" => 1, "HTTP_CODE" => $httpCode, "MESSAGE" => "OK", "BODY" => $responseBody];
    }

    private function log_outbound_crm_webhook_event($companyId, $invoiceId, $eventId, $payloadJson, $status, $message, $signature = "", $orderId = "", $paymentId = "") {
        try {
            if (!$this->ensure_platform_webhook_events_table()) {
                return 0;
            }

            $save = new DbCompanySave(Config::getServerDb());
            $id = $save->set_table(tableName::PAYMENT_WEBHOOK_EVENTS)
                    ->set_columns([
                        "PROVIDER" => "CRM_OUTBOUND",
                        "COMPANY_ID" => intval($companyId),
                        "BILLING_INVOICE_ID" => intval($invoiceId),
                        "EVENT_ID" => trim($eventId),
                        "EVENT_NAME" => "billing.invoice.paid",
                        "PROVIDER_LINK_ID" => trim($orderId),
                        "PROVIDER_ORDER_ID" => trim($orderId),
                        "PROVIDER_PAYMENT_ID" => trim($paymentId),
                        "SIGNATURE" => trim($signature),
                        "PAYLOAD_JSON" => $payloadJson,
                        "PROCESS_STATUS" => trim($status),
                        "MESSAGE" => trim($message),
                        "RECEIVED_ON" => Dates::get_current_millis(),
                        "PROCESSED_ON" => Dates::get_current_millis(),
                        "IS_ACTIVE" => 1
                    ])->insert();
            return $id > 0 ? intval($id) : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    private function absolute_billing_url($path) {
        $base = trim($this->platform_system_setting("SAAS_BILLING_PUBLIC_URL"));
        if ($base !== "") {
            $base = preg_replace("#/billing/upgrade/?$#i", "", $base);
        }
        if ($base === "" && isset($_SERVER["HTTP_HOST"])) {
            $scheme = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
            $base = $scheme . "://" . $_SERVER["HTTP_HOST"];
        }
        if ($base === "") {
            return $path;
        }
        return rtrim($base, "/") . "/" . ltrim($path, "/");
    }

    private function billing_secret($database, $key) {
        try {
            $db = new DbCompanyLoader($database);
            if (!$db->tableExists(tableName::T_INTEGRATION_SECRETS)) {
                return "";
            }
            $row = $db->select(["SECRET_VALUE"], tableName::T_INTEGRATION_SECRETS)
                    ->where(["APP_CODE" => "RAZORPAY", "SECRET_KEY" => $key, "IS_ACTIVE" => 1])
                    ->fetchRow();
            return $row ? trim($row["SECRET_VALUE"]) : "";
        } catch (Exception $e) {
            return "";
        }
    }

    private function razorpay_request($method, $url, $payload, $config) {
        if (!function_exists("curl_init")) {
            return ["SUCCESS" => 0, "MESSAGE" => "CURL_NOT_AVAILABLE", "RS" => []];
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_USERPWD, $config["KEY_ID"] . ":" . $config["KEY_SECRET"]);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($payload !== NULL) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
        curl_close($ch);

        if ($errno > 0) {
            return ["SUCCESS" => 0, "MESSAGE" => $error, "RS" => []];
        }

        $json = json_decode($body, TRUE);
        if ($httpCode >= 200 && $httpCode < 300) {
            return ["SUCCESS" => 1, "MESSAGE" => "TXN_SUCCESS", "RS" => is_array($json) ? $json : ["RAW" => $body]];
        }

        $message = is_array($json) && isset($json["error"]["description"]) ? $json["error"]["description"] : "HTTP_" . $httpCode;
        return ["SUCCESS" => 0, "MESSAGE" => $message, "RS" => is_array($json) ? $json : ["RAW" => $body]];
    }

    private function response_with_rs($success, $message, $rs = []) {
        return [
                "SUCCESS" => $success,
                "MASSAGE" => $message,
                "RS" => $rs
        ];
    }

    private function create_or_update_subscription_invoice($database, $companyId, $subscriptionId, $subscriptionColumns) {
        $amount = isset($subscriptionColumns["AMOUNT"]) ? floatval($subscriptionColumns["AMOUNT"]) : 0;
        if ($amount <= 0) {
            return 0;
        }

        $status = isset($subscriptionColumns["STATUS"]) ? strtoupper($subscriptionColumns["STATUS"]) : "ACTIVE";
        if (!in_array($status, ["ACTIVE", "TRIAL", "PENDING_PAYMENT"], TRUE)) {
            return 0;
        }

        $this->ensure_company_billing_invoice_columns($database);
        $tax = $this->platform_billing_tax_snapshot($amount, $companyId);
        $db = new DbCompanyLoader($database);
        $invoice = $db->select([" * "], tableName::BILLING_INVOICES)
                ->where(["COMPANY_ID" => intval($companyId), "SUBSCRIPTION_ID" => intval($subscriptionId), "IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->fetchRow();

        $columns = [
                "COMPANY_ID" => intval($companyId),
                "SUBSCRIPTION_ID" => intval($subscriptionId),
                "SOURCE_TYPE" => "PLAN_SUBSCRIPTION",
                "SOURCE_ID" => intval($subscriptionId),
                "INVOICE_DATE" => Dates::get_current_millis(),
                "DUE_DATE" => isset($subscriptionColumns["STARTS_ON"]) ? intval($subscriptionColumns["STARTS_ON"]) : Dates::get_current_millis(),
                "SUBTOTAL" => $amount,
                "TAX_LABEL" => $tax["TAX_LABEL"],
                "TAX_RATE" => $tax["TAX_RATE"],
                "TAX_AMOUNT" => $tax["TAX_AMOUNT"],
                "TOTAL_AMOUNT" => $tax["TOTAL_AMOUNT"],
                "SUPPLIER_NAME" => $tax["SUPPLIER_NAME"],
                "SUPPLIER_GSTIN" => $tax["SUPPLIER_GSTIN"],
                "SUPPLIER_ADDRESS" => $tax["SUPPLIER_ADDRESS"],
                "CUSTOMER_GSTIN" => $tax["CUSTOMER_GSTIN"],
                "CUSTOMER_ADDRESS" => $tax["CUSTOMER_ADDRESS"],
                "UPDATE_BY" => $this->userId,
                "UPDATE_ON" => Dates::get_current_millis(),
                "IS_ACTIVE" => 1
        ];

        $save = new DbCompanySave($database);
        if ($invoice) {
            if (strtoupper($invoice["STATUS"]) === "PAID") {
                return intval($invoice["ID"]);
            }

            $columns["STATUS"] = floatval($invoice["PAID_AMOUNT"]) > 0 ? "PARTIAL" : "UNPAID";
            $ok = $save->set_table(tableName::BILLING_INVOICES)->set_columns($columns)->update(["ID" => $invoice["ID"]]);
            return $ok > 0 ? intval($invoice["ID"]) : 0;
        }

        $columns["INVOICE_NO"] = $this->next_billing_invoice_no($database, $companyId);
        $columns["PAID_AMOUNT"] = 0;
        $columns["STATUS"] = "UNPAID";
        $columns["CREATE_BY"] = $this->userId;
        $columns["CREATE_ON"] = Dates::get_current_millis();

        $invoiceId = $save->set_table(tableName::BILLING_INVOICES)->set_columns($columns)->insert();
        return $invoiceId > 0 ? intval($invoiceId) : 0;
    }

    private function create_or_update_module_addon_invoice($database, $companyId, $moduleAddonId, $moduleColumns) {
        $amount = isset($moduleColumns["AMOUNT"]) ? floatval($moduleColumns["AMOUNT"]) : 0;
        if ($amount <= 0) {
            return 0;
        }

        $this->ensure_company_billing_invoice_columns($database);
        $db = new DbCompanyLoader($database);
        $invoice = $db->select([" * "], tableName::BILLING_INVOICES)
                ->where(["COMPANY_ID" => intval($companyId), "SOURCE_TYPE" => "MODULE_ADDON", "SOURCE_ID" => intval($moduleAddonId), "IS_ACTIVE" => 1])
                ->order("ID", "DESC")
                ->fetchRow();

        $tax = $this->platform_billing_tax_snapshot($amount, $companyId);
        $columns = [
                "COMPANY_ID" => intval($companyId),
                "SUBSCRIPTION_ID" => 0,
                "SOURCE_TYPE" => "MODULE_ADDON",
                "SOURCE_ID" => intval($moduleAddonId),
                "INVOICE_DATE" => Dates::get_current_millis(),
                "DUE_DATE" => isset($moduleColumns["STARTS_ON"]) ? intval($moduleColumns["STARTS_ON"]) : Dates::get_current_millis(),
                "SUBTOTAL" => $amount,
                "TAX_LABEL" => $tax["TAX_LABEL"],
                "TAX_RATE" => $tax["TAX_RATE"],
                "TAX_AMOUNT" => $tax["TAX_AMOUNT"],
                "TOTAL_AMOUNT" => $tax["TOTAL_AMOUNT"],
                "SUPPLIER_NAME" => $tax["SUPPLIER_NAME"],
                "SUPPLIER_GSTIN" => $tax["SUPPLIER_GSTIN"],
                "SUPPLIER_ADDRESS" => $tax["SUPPLIER_ADDRESS"],
                "CUSTOMER_GSTIN" => $tax["CUSTOMER_GSTIN"],
                "CUSTOMER_ADDRESS" => $tax["CUSTOMER_ADDRESS"],
                "UPDATE_BY" => $this->userId,
                "UPDATE_ON" => Dates::get_current_millis(),
                "IS_ACTIVE" => 1
        ];

        $save = new DbCompanySave($database);
        if ($invoice) {
            if (strtoupper($invoice["STATUS"]) === "PAID") {
                return intval($invoice["ID"]);
            }
            $columns["STATUS"] = floatval($invoice["PAID_AMOUNT"]) > 0 ? "PARTIAL" : "UNPAID";
            $ok = $save->set_table(tableName::BILLING_INVOICES)->set_columns($columns)->update(["ID" => $invoice["ID"]]);
            return $ok > 0 ? intval($invoice["ID"]) : 0;
        }

        $columns["INVOICE_NO"] = $this->next_billing_invoice_no($database, $companyId);
        $columns["PAID_AMOUNT"] = 0;
        $columns["STATUS"] = "UNPAID";
        $columns["CREATE_BY"] = $this->userId;
        $columns["CREATE_ON"] = Dates::get_current_millis();
        $invoiceId = $save->set_table(tableName::BILLING_INVOICES)->set_columns($columns)->insert();
        return $invoiceId > 0 ? intval($invoiceId) : 0;
    }

    private function ensure_company_billing_invoice_columns($database) {
        try {
            $tableMigrator = new TableMigrator($database);
            if (!$tableMigrator->tableExists(tableName::BILLING_INVOICES)) {
                $tableMigrator->createTable(tableName::BILLING_INVOICES, TableColumns::billingInvoicesColumns);
            }
            $this->sync_billing_invoice_runtime_columns($tableMigrator);
            $columns = $tableMigrator->getColumns(tableName::BILLING_INVOICES);
            $missing = [];
            foreach (array_keys($this->billing_invoice_runtime_columns()) as $column) {
                if (!in_array($column, $columns, TRUE)) {
                    $missing[] = $column;
                }
            }
            if (count($missing) > 0) {
                $this->lastBillingSetup = [
                        "SUCCESS" => 0,
                        "MASSAGE" => "BILLING_INVOICE_SCHEMA_NOT_READY",
                        "ERRORS" => ["Missing billing invoice columns: " . implode("/", $missing)]
                ];
                return FALSE;
            }
            return TRUE;
        } catch (Exception $e) {
            $this->lastBillingSetup = [
                    "SUCCESS" => 0,
                    "MASSAGE" => "BILLING_INVOICE_SCHEMA_NOT_READY",
                    "ERRORS" => [$e->getMessage()]
            ];
            return FALSE;
        }
    }

    private function sync_billing_invoice_runtime_columns($tableMigrator) {
        $columns = $tableMigrator->getColumns(tableName::BILLING_INVOICES);
        foreach ($this->billing_invoice_runtime_columns() as $column => $definition) {
            if (!in_array($column, $columns, TRUE)) {
                $tableMigrator->exec("ALTER TABLE `" . tableName::BILLING_INVOICES . "` ADD `" . $column . "` " . $definition);
                $columns[] = $column;
            }
        }
    }

    private function billing_invoice_runtime_columns() {
        return [
                "COMPANY_ID" => "BIGINT(20) NOT NULL DEFAULT 0",
                "SUBSCRIPTION_ID" => "BIGINT(20) NOT NULL DEFAULT 0",
                "SOURCE_TYPE" => "VARCHAR(40) NOT NULL DEFAULT 'PLAN_SUBSCRIPTION'",
                "SOURCE_ID" => "BIGINT(20) NOT NULL DEFAULT 0",
                "INVOICE_NO" => "VARCHAR(60) NOT NULL DEFAULT ''",
                "INVOICE_DATE" => "BIGINT(20) DEFAULT 0",
                "DUE_DATE" => "BIGINT(20) DEFAULT 0",
                "SUBTOTAL" => "DECIMAL(13,2) NOT NULL DEFAULT 0.00",
                "TAX_LABEL" => "VARCHAR(80) NOT NULL DEFAULT 'GST'",
                "TAX_RATE" => "DECIMAL(8,2) NOT NULL DEFAULT 0.00",
                "TAX_AMOUNT" => "DECIMAL(13,2) NOT NULL DEFAULT 0.00",
                "TOTAL_AMOUNT" => "DECIMAL(13,2) NOT NULL DEFAULT 0.00",
                "PAID_AMOUNT" => "DECIMAL(13,2) NOT NULL DEFAULT 0.00",
                "SUPPLIER_NAME" => "TEXT NULL",
                "SUPPLIER_GSTIN" => "VARCHAR(30) NOT NULL DEFAULT ''",
                "SUPPLIER_ADDRESS" => "TEXT NULL",
                "CUSTOMER_GSTIN" => "VARCHAR(30) NOT NULL DEFAULT ''",
                "CUSTOMER_ADDRESS" => "TEXT NULL",
                "STATUS" => "VARCHAR(30) NOT NULL DEFAULT 'UNPAID'",
                "CREATE_BY" => "BIGINT(20) DEFAULT 0",
                "CREATE_ON" => "BIGINT(20) DEFAULT 0",
                "UPDATE_BY" => "BIGINT(20) DEFAULT 0",
                "UPDATE_ON" => "BIGINT(20) DEFAULT 0",
                "IS_ACTIVE" => "INT(2) NOT NULL DEFAULT 1"
        ];
    }

    private function platform_billing_tax_snapshot($subtotal, $companyId = 0) {
        $taxLabel = $this->platform_system_setting("SAAS_BILLING_TAX_LABEL") ?: "GST";
        $taxRate = floatval($this->platform_system_setting("SAAS_BILLING_TAX_RATE"));
        if ($taxRate < 0) {
            $taxRate = 0;
        }
        if ($taxRate > 100) {
            $taxRate = 100;
        }

        $subtotal = round(floatval($subtotal), 2);
        $taxAmount = round(($subtotal * $taxRate) / 100, 2);
        $company = $companyId > 0 ? $this->get_company_database($companyId)["company"] : [];

        return [
                "TAX_LABEL" => $taxLabel,
                "TAX_RATE" => $taxRate,
                "TAX_AMOUNT" => $taxAmount,
                "TOTAL_AMOUNT" => round($subtotal + $taxAmount, 2),
                "SUPPLIER_NAME" => $this->platform_system_setting("SAAS_BILLING_SUPPLIER_NAME"),
                "SUPPLIER_GSTIN" => $this->platform_system_setting("SAAS_BILLING_SUPPLIER_GSTIN"),
                "SUPPLIER_ADDRESS" => $this->platform_system_setting("SAAS_BILLING_SUPPLIER_ADDRESS"),
                "CUSTOMER_GSTIN" => isset($company["GSTIN"]) ? trim($company["GSTIN"]) : (isset($company["GSTN"]) ? trim($company["GSTN"]) : ""),
                "CUSTOMER_ADDRESS" => $this->company_billing_address($company)
        ];
    }

    private function company_billing_address($company) {
        if (!is_array($company)) {
            return "";
        }
        $parts = [];
        foreach (["ADDRESS", "LANDMARK", "CITY", "STATE", "COUNTRY"] as $key) {
            if (isset($company[$key]) && trim($company[$key]) !== "") {
                $parts[] = trim($company[$key]);
            }
        }
        return implode(", ", $parts);
    }

    private function next_billing_invoice_no($database, $companyId) {
        $year = date("Y");
        $prefix = $this->platform_invoice_prefix();
        $next = $this->next_platform_invoice_sequence($database, $prefix, $year);
        return $prefix . "-" . $year . "-" . str_pad($next, 4, "0", STR_PAD_LEFT);
    }

    private function platform_invoice_prefix() {
        $prefix = $this->platform_system_setting("SAAS_BILLING_INVOICE_PREFIX");
        $prefix = strtoupper(trim($prefix));
        if ($prefix === "") {
            $prefix = "INV";
        }
        $prefix = preg_replace("/[^A-Z0-9-]/", "", $prefix);
        return $prefix === "" ? "INV" : substr($prefix, 0, 20);
    }

    private function next_platform_invoice_sequence($currentDatabase, $prefix, $year) {
        $key = "SAAS_BILLING_INVOICE_SEQ_" . $year;
        $last = intval($this->platform_system_setting($key));
        if ($last <= 0) {
            $last = $this->max_existing_platform_invoice_sequence($currentDatabase, $prefix, $year);
        }

        $next = $last + 1;
        $this->save_platform_system_setting($key, (string) $next);
        return $next;
    }

    private function max_existing_platform_invoice_sequence($currentDatabase, $prefix, $year) {
        $max = $this->max_invoice_sequence_in_database($currentDatabase, $prefix, $year);

        try {
            $serverDb = new DbCompanyLoader(Config::getServerDb());
            $companies = $serverDb->select([
                        "IS_DATABASE", "DATABASE_NAME", "HOST_NAME", "DB_USER_NAME", "DB_PASSWORD"
                    ], tableName::SV_T_COMPANY)
                    ->filter(" APP_NAME = ? AND IS_ACTIVE = ? ", [Config::APP_NAME, 1])
                    ->fetchAll();

            if (!is_array($companies)) {
                return $max;
            }

            foreach ($companies as $company) {
                if (intval($company["IS_DATABASE"]) <= 0 || empty($company["DATABASE_NAME"])) {
                    continue;
                }

                $database = [
                        "HOST_NAME" => $company["HOST_NAME"],
                        "DATABASE_NAME" => $company["DATABASE_NAME"],
                        "DB_USER_NAME" => $company["DB_USER_NAME"],
                        "DB_PASSWORD" => $company["DB_PASSWORD"]
                ];
                $max = max($max, $this->max_invoice_sequence_in_database($database, $prefix, $year));
            }
        } catch (Exception $e) {
            return $max;
        }

        return $max;
    }

    private function max_invoice_sequence_in_database($database, $prefix, $year) {
        try {
            $db = new DbCompanyLoader($database);
            if (!$db->tableExists(tableName::BILLING_INVOICES)) {
                return 0;
            }

            $like = $prefix . "-" . $year . "-%";
            $rows = $db->select(["INVOICE_NO"], tableName::BILLING_INVOICES)
                    ->filter(" INVOICE_NO LIKE ? AND IS_ACTIVE = ? ", [$like, 1])
                    ->fetchAll();
            if (!is_array($rows)) {
                return 0;
            }

            $max = 0;
            $pattern = "/^" . preg_quote($prefix, "/") . "-" . preg_quote($year, "/") . "-([0-9]+)$/";
            foreach ($rows as $row) {
                $invoiceNo = isset($row["INVOICE_NO"]) ? trim($row["INVOICE_NO"]) : "";
                if (preg_match($pattern, $invoiceNo, $matches)) {
                    $max = max($max, intval($matches[1]));
                }
            }
            return $max;
        } catch (Exception $e) {
            return 0;
        }
    }

    private function platform_system_setting($key) {
        try {
            if (!$this->ensure_platform_system_settings_table()) {
                return "";
            }
            $db = new DbCompanyLoader(Config::getServerDb());
            $row = $db->select(["SETTING_VALUE"], tableName::SYSTEM_SETTINGS)
                    ->where(["SETTING_KEY" => $key])
                    ->fetchRow();
            return $row ? trim($row["SETTING_VALUE"]) : "";
        } catch (Exception $e) {
            return "";
        }
    }

    private function save_platform_system_setting($key, $value) {
        if (!$this->ensure_platform_system_settings_table()) {
            return FALSE;
        }

        $db = new DbCompanyLoader(Config::getServerDb());
        $row = $db->select(["ID"], tableName::SYSTEM_SETTINGS)
                ->where(["SETTING_KEY" => $key])
                ->fetchRow();
        $save = new DbCompanySave(Config::getServerDb());
        if ($row) {
            return $save->set_table(tableName::SYSTEM_SETTINGS)
                            ->set_columns([
                                "SETTING_VALUE" => $value,
                                "UPDATE_BY" => $this->userId,
                                "UPDATE_ON" => Dates::get_current_millis()
                            ])
                            ->update(["ID" => $row["ID"]]);
        }

        return $save->set_table(tableName::SYSTEM_SETTINGS)
                        ->set_columns([
                            "SETTING_KEY" => $key,
                            "SETTING_VALUE" => $value,
                            "UPDATE_BY" => $this->userId,
                            "UPDATE_ON" => Dates::get_current_millis()
                        ])->insert();
    }

    private function ensure_platform_system_settings_table() {
        try {
            $tableMigrator = new TableMigrator(Config::getServerDb());
            if (!$tableMigrator->tableExists(tableName::SYSTEM_SETTINGS)) {
                $tableMigrator->createTable(tableName::SYSTEM_SETTINGS, TableColumns::systemSettingsColumns);
            }
            $tableMigrator->syncColumns(tableName::SYSTEM_SETTINGS, TableColumns::systemSettingsColumns);
            return TRUE;
        } catch (Exception $e) {
            return FALSE;
        }
    }

    private function refresh_invoice_payment_status($database, $invoiceId) {
        $db = new DbCompanyLoader($database);
        $invoice = $db->select([" * "], tableName::BILLING_INVOICES)
                ->where(["ID" => intval($invoiceId), "IS_ACTIVE" => 1])
                ->fetchRow();
        if (!$invoice) {
            return;
        }

        $row = $db->select(["SUM(AMOUNT) AS PAID_AMOUNT"], tableName::PAYMENTS)
                ->where(["BILLING_INVOICE_ID" => intval($invoiceId), "STATUS" => "PAID", "IS_ACTIVE" => 1])
                ->fetchRow();
        $paidAmount = $row && $row["PAID_AMOUNT"] !== NULL ? floatval($row["PAID_AMOUNT"]) : 0;
        $totalAmount = floatval($invoice["TOTAL_AMOUNT"]);
        $status = "UNPAID";
        if ($paidAmount >= $totalAmount && $totalAmount > 0) {
            $status = "PAID";
        } elseif ($paidAmount > 0) {
            $status = "PARTIAL";
        }

        $save = new DbCompanySave($database);
        $save->set_table(tableName::BILLING_INVOICES)
                ->set_columns([
                    "PAID_AMOUNT" => $paidAmount,
                    "STATUS" => $status,
                    "UPDATE_BY" => $this->userId,
                    "UPDATE_ON" => Dates::get_current_millis()
                ])
                ->update(["ID" => intval($invoiceId)]);
    }

    private function activate_paid_invoice_subscription($database, $invoiceId) {
        $this->ensure_company_billing_invoice_columns($database);
        $db = new DbCompanyLoader($database);
        $invoice = $db->select([" * "], tableName::BILLING_INVOICES)
                ->where(["ID" => intval($invoiceId), "IS_ACTIVE" => 1])
                ->fetchRow();
        if (!$invoice || strtoupper($invoice["STATUS"]) !== "PAID") {
            return FALSE;
        }

        $sourceType = isset($invoice["SOURCE_TYPE"]) ? strtoupper(trim($invoice["SOURCE_TYPE"])) : "PLAN_SUBSCRIPTION";
        if ($sourceType === "MODULE_ADDON") {
            $moduleAddonId = intval(isset($invoice["SOURCE_ID"]) ? $invoice["SOURCE_ID"] : 0);
            if ($moduleAddonId <= 0) {
                return FALSE;
            }

            $moduleAddon = $db->select([" * "], tableName::COMPANY_MODULE_SUBSCRIPTIONS)
                    ->where(["ID" => $moduleAddonId, "COMPANY_ID" => intval($invoice["COMPANY_ID"]), "IS_ACTIVE" => 1])
                    ->fetchRow();
            if (!$moduleAddon) {
                return FALSE;
            }

            $ok = (new DbCompanySave($database))->set_table(tableName::COMPANY_MODULE_SUBSCRIPTIONS)
                    ->set_columns([
                        "STATUS" => "ACTIVE",
                        "UPDATE_BY" => $this->userId,
                        "UPDATE_ON" => Dates::get_current_millis(),
                        "IS_ACTIVE" => 1
                    ])
                    ->update(["ID" => $moduleAddonId]) > 0;
            if ($ok || strtoupper($moduleAddon["STATUS"]) === "ACTIVE") {
                $this->send_paid_invoice_to_crm($database, $invoiceId);
                return TRUE;
            }
            return FALSE;
        }

        $subscriptionId = intval(isset($invoice["SUBSCRIPTION_ID"]) ? $invoice["SUBSCRIPTION_ID"] : 0);
        if ($subscriptionId <= 0 && $sourceType === "PLAN_SUBSCRIPTION") {
            $subscriptionId = intval(isset($invoice["SOURCE_ID"]) ? $invoice["SOURCE_ID"] : 0);
        }
        if ($subscriptionId <= 0) {
            return FALSE;
        }

        $subscription = $db->select([" * "], tableName::COMPANY_SUBSCRIPTIONS)
                ->where(["ID" => $subscriptionId, "COMPANY_ID" => intval($invoice["COMPANY_ID"]), "IS_ACTIVE" => 1])
                ->fetchRow();
        if (!$subscription) {
            return FALSE;
        }

        $this->deactivate_company_subscriptions($database, intval($invoice["COMPANY_ID"]), $subscriptionId);
        $save = new DbCompanySave($database);
        $ok = $save->set_table(tableName::COMPANY_SUBSCRIPTIONS)
                ->set_columns([
                    "STATUS" => "ACTIVE",
                    "UPDATE_BY" => $this->userId,
                    "UPDATE_ON" => Dates::get_current_millis(),
                    "IS_ACTIVE" => 1
                ])
                ->update(["ID" => $subscriptionId]) > 0;

        if (!$ok) {
            $activeSubscription = $db->select(["ID"], tableName::COMPANY_SUBSCRIPTIONS)
                    ->where(["ID" => $subscriptionId, "COMPANY_ID" => intval($invoice["COMPANY_ID"]), "STATUS" => "ACTIVE", "IS_ACTIVE" => 1])
                    ->fetchRow();
            if (!$activeSubscription) {
                return FALSE;
            }
        }

        $this->sync_company_plan_to_server(intval($invoice["COMPANY_ID"]), intval($subscription["PLAN_ID"]), intval($subscription["ENDS_ON"]));
        $this->send_paid_invoice_to_crm($database, $invoiceId);
        return TRUE;
    }

    private function auto_activate_paid_billing_items($database, $companyId) {
        try {
            $this->ensure_company_billing_invoice_columns($database);
            $db = new DbCompanyLoader($database);
            $invoiceIds = [];

            $paidPayments = $db->select(["BILLING_INVOICE_ID"], tableName::PAYMENTS)
                    ->where(["COMPANY_ID" => intval($companyId), "STATUS" => "PAID", "IS_ACTIVE" => 1])
                    ->order("ID", "DESC")
                    ->limit(50)
                    ->fetchAll();
            if (is_array($paidPayments)) {
                foreach ($paidPayments as $payment) {
                    $invoiceId = intval($payment["BILLING_INVOICE_ID"]);
                    if ($invoiceId > 0) {
                        $invoiceIds[$invoiceId] = TRUE;
                    }
                }
            }

            $paidInvoices = $db->select(["ID"], tableName::BILLING_INVOICES)
                    ->where(["COMPANY_ID" => intval($companyId), "STATUS" => "PAID", "IS_ACTIVE" => 1])
                    ->order("ID", "DESC")
                    ->limit(20)
                    ->fetchAll();
            if (is_array($paidInvoices)) {
                foreach ($paidInvoices as $invoice) {
                    $invoiceId = intval($invoice["ID"]);
                    if ($invoiceId > 0) {
                        $invoiceIds[$invoiceId] = TRUE;
                    }
                }
            }

            if (count($invoiceIds) === 0) {
                return;
            }

            foreach (array_keys($invoiceIds) as $invoiceId) {
                $this->refresh_invoice_payment_status($database, intval($invoiceId));
                $this->activate_paid_invoice_subscription($database, intval($invoiceId));
            }
        } catch (Exception $e) {
            
        }
    }

    private function header_value($headers, $name) {
        foreach ($headers as $key => $value) {
            if (strtolower($key) === strtolower($name)) {
                return trim($value);
            }
        }
        return "";
    }

    private function nested_value($arr, $path, $default = NULL) {
        $value = $arr;
        foreach ($path as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return $default;
            }
            $value = $value[$key];
        }
        return $value;
    }

    private function deactivate_company_subscriptions($database, $companyId, $exceptId = 0) {
        $db = new DbCompanyLoader($database);
        $rows = $db->select(["ID"], tableName::COMPANY_SUBSCRIPTIONS)
                ->where(["COMPANY_ID" => intval($companyId), "IS_ACTIVE" => 1])
                ->fetchAll();
        if (!is_array($rows)) {
            return;
        }

        foreach ($rows as $row) {
            if (intval($exceptId) > 0 && intval($row["ID"]) === intval($exceptId)) {
                continue;
            }
            $save = new DbCompanySave($database);
            $save->set_table(tableName::COMPANY_SUBSCRIPTIONS)
                    ->set_columns([
                        "STATUS" => "CANCELLED",
                        "IS_ACTIVE" => 0,
                        "CANCELLED_ON" => Dates::get_current_millis(),
                        "UPDATE_ON" => Dates::get_current_millis(),
                        "UPDATE_BY" => $this->userId
                    ])
                    ->update(["ID" => $row["ID"]]);
        }
    }

    private function sync_company_plan_to_server($companyId, $planId, $validTill) {
        try {
            $save = new DbCompanySave(Config::getServerDb());
            $save->set_table(tableName::SV_T_COMPANY)
                    ->set_columns([
                        "PLAN_ID" => intval($planId),
                        "VALID_TILL" => intval($validTill),
                        "IS_LICENCED" => "Y"
                    ])
                    ->update(["ID" => intval($companyId)]);
        } catch (Exception $e) {
            
        }
    }

}
