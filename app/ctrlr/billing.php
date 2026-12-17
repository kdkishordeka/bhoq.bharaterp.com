<?php

class billing extends Controller {

    public function upgrade() {
        if (!Session::is_login()) {
            header("Location: /user/signin");
            exit();
        }

        $billingSetup = $this->ensureBillingDefaultsForUpgradePage();
        if (method_exists("Entitlement", "resetCache")) {
            Entitlement::resetCache();
        }

        $plans = Entitlement::getAvailablePlans();
        $currentPlan = Entitlement::getCurrentPlan();
        $usage = Entitlement::getUsageSummary();
        $moduleNames = Entitlement::getModuleNames();
        $subscriptionStatus = Entitlement::getSubscriptionStatus();

        $planDetails = [];
        foreach ($plans as $plan) {
            $limits = Entitlement::getPlanLimitRows($plan["ID"]);
            $modules = Entitlement::getPlanModuleRows($plan["ID"]);

            $planDetails[$plan["ID"]] = [
                    "limits" => $limits,
                    "modules" => $modules
            ];
        }

        $this->load_data("billing/upgrade", [
                "plans" => $plans,
                "currentPlan" => $currentPlan,
                "usage" => $usage,
                "moduleNames" => $moduleNames,
                "subscriptionStatus" => $subscriptionStatus,
                "planDetails" => $planDetails,
                "billingSetup" => $billingSetup
        ]);
    }

    private function ensureBillingDefaultsForUpgradePage() {
        $status = [
                "SUCCESS" => 0,
                "MASSAGE" => "BILLING_SETUP_PENDING",
                "ERRORS" => [],
                "ACTIVE_PLANS" => 0,
                "ACTIVE_PLAN_MODULES" => 0,
                "ACTIVE_PLAN_LIMITS" => 0
        ];

        if (!class_exists("BillingDefaults")) {
            $status["MASSAGE"] = "BILLING_DEFAULTS_NOT_LOADED";
            return $status;
        }

        try {
            $database = Config::getDatabase();
            $companyId = intval(Session::getCompanyId());
            $ready = $this->billingDefaultsReadiness($database);
            $status = array_merge($status, $this->billingSetupStatusFromReadiness($ready));

            if (!empty($ready["READY"])) {
                BillingDefaults::ensureFreeSubscription($database, $companyId, intval(Session::getAppUserId()));
                $status["SUCCESS"] = 1;
                $status["MASSAGE"] = "BILLING_SETUP_READY";
                return $status;
            }

            $seedResult = BillingDefaults::seed($database, intval(Session::getAppUserId()), FALSE, $companyId);
            if (method_exists("Entitlement", "resetCache")) {
                Entitlement::resetCache();
            }
            $ready = $this->billingDefaultsReadiness($database);

            if (empty($ready["READY"])) {
                $seedResult = BillingDefaults::seed($database, intval(Session::getAppUserId()), TRUE, $companyId);
                if (method_exists("Entitlement", "resetCache")) {
                    Entitlement::resetCache();
                }
                $ready = $this->billingDefaultsReadiness($database);
            }

            $status = array_merge($status, $this->billingSetupStatusFromReadiness($ready));
            $status["SEED_RESULT"] = $seedResult;
            if (!empty($ready["READY"])) {
                BillingDefaults::ensureFreeSubscription($database, $companyId, intval(Session::getAppUserId()));
                $status["SUCCESS"] = 1;
                $status["MASSAGE"] = "BILLING_SETUP_READY";
            } else {
                $status["MASSAGE"] = "BILLING_SETUP_FAILED";
            }
        } catch (\Throwable $e) {
            $status["MASSAGE"] = "BILLING_SETUP_FAILED";
            $status["ERRORS"][] = $e->getMessage();
        }

        return $status;
    }

    private function billingDefaultsReady($database) {
        $readiness = $this->billingDefaultsReadiness($database);
        return !empty($readiness["READY"]);
    }

    private function billingDefaultsReadiness($database) {
        try {
            if (class_exists("BillingDefaults") && method_exists("BillingDefaults", "defaultSeedReadiness")) {
                return BillingDefaults::defaultSeedReadiness($database);
            }

            return ["READY" => FALSE, "COUNTS" => [], "ERRORS" => ["Billing setup checker is not available."]];
        } catch (\Throwable $e) {
            return ["READY" => FALSE, "COUNTS" => [], "ERRORS" => [$e->getMessage()]];
        }
    }

    private function billingSetupStatusFromReadiness($readiness) {
        $counts = isset($readiness["COUNTS"]) && is_array($readiness["COUNTS"]) ? $readiness["COUNTS"] : [];
        return [
                "SUCCESS" => !empty($readiness["READY"]) ? 1 : 0,
                "ERRORS" => isset($readiness["ERRORS"]) && is_array($readiness["ERRORS"]) ? $readiness["ERRORS"] : [],
                "ACTIVE_PLANS" => isset($counts["ACTIVE_PLANS"]) ? intval($counts["ACTIVE_PLANS"]) : 0,
                "ACTIVE_PLAN_MODULES" => isset($counts["ACTIVE_PLAN_MODULES"]) ? intval($counts["ACTIVE_PLAN_MODULES"]) : 0,
                "ACTIVE_PLAN_LIMITS" => isset($counts["ACTIVE_PLAN_LIMITS"]) ? intval($counts["ACTIVE_PLAN_LIMITS"]) : 0
        ];
    }

    public function invoice($invoiceId = 0) {
        if (!Session::is_login()) {
            header("Location: /user/signin");
            exit();
        }

        $data = $this->loadBillingDocumentData(intval($invoiceId), 0);
        if (!$data["invoice"]) {
            header("Location: /billing/upgrade");
            exit();
        }

        $this->load_data("billing/print_invoice", $data);
    }

    public function receipt($paymentId = 0) {
        if (!Session::is_login()) {
            header("Location: /user/signin");
            exit();
        }

        $data = $this->loadBillingDocumentData(0, intval($paymentId));
        if (!$data["invoice"] || !$data["payment"]) {
            header("Location: /billing/upgrade");
            exit();
        }

        $this->load_data("billing/print_receipt", $data);
    }

    private function loadBillingDocumentData($invoiceId, $paymentId) {
        $database = Config::getDatabase();
        $companyId = intval(Session::getCompanyId());
        $db = new DbCompanyLoader($database);

        $payment = FALSE;
        if (intval($paymentId) > 0) {
            $payment = $db->select([" * "], tableName::PAYMENTS)
                    ->where(["ID" => intval($paymentId), "COMPANY_ID" => $companyId, "IS_ACTIVE" => 1])
                    ->fetchRow();
            if ($payment) {
                $invoiceId = intval($payment["BILLING_INVOICE_ID"]);
            }
        }

        $invoice = FALSE;
        if (intval($invoiceId) > 0) {
            $invoice = $db->select([" * "], tableName::BILLING_INVOICES)
                    ->where(["ID" => intval($invoiceId), "COMPANY_ID" => $companyId, "IS_ACTIVE" => 1])
                    ->fetchRow();
        }

        $subscription = FALSE;
        $plan = FALSE;
        $moduleAddon = FALSE;
        $module = FALSE;
        $payments = [];
        if ($invoice) {
            $sourceType = isset($invoice["SOURCE_TYPE"]) ? strtoupper(trim($invoice["SOURCE_TYPE"])) : "PLAN_SUBSCRIPTION";
            if ($sourceType === "MODULE_ADDON") {
                $moduleAddon = $db->select([" * "], tableName::COMPANY_MODULE_SUBSCRIPTIONS)
                        ->where(["ID" => intval($invoice["SOURCE_ID"]), "COMPANY_ID" => $companyId, "IS_ACTIVE" => 1])
                        ->fetchRow();
                if ($moduleAddon) {
                    $module = $db->select([" * "], tableName::MODULES)
                            ->where(["CODE" => intval($moduleAddon["MODULE_CODE"]), "IS_ACTIVE" => 1])
                            ->fetchRow();
                }
            } else {
                $subscription = $db->select([" * "], tableName::COMPANY_SUBSCRIPTIONS)
                        ->where(["ID" => intval($invoice["SUBSCRIPTION_ID"]), "COMPANY_ID" => $companyId, "IS_ACTIVE" => 1])
                        ->fetchRow();
                if ($subscription) {
                    $plan = $db->select([" * "], tableName::PLANS)
                            ->where(["ID" => intval($subscription["PLAN_ID"]), "IS_ACTIVE" => 1])
                            ->fetchRow();
                }
            }
            $payments = $db->select([" * "], tableName::PAYMENTS)
                    ->where(["BILLING_INVOICE_ID" => intval($invoice["ID"]), "COMPANY_ID" => $companyId, "IS_ACTIVE" => 1])
                    ->order("ID", "DESC")
                    ->fetchAll();
            if (!$payment && is_array($payments)) {
                foreach ($payments as $row) {
                    if (strtoupper($row["STATUS"]) === "PAID") {
                        $payment = $row;
                        break;
                    }
                }
            }
        }

        return [
                "company" => Session::getCompany(),
                "invoice" => $invoice,
                "subscription" => $subscription,
                "plan" => $plan,
                "moduleAddon" => $moduleAddon,
                "module" => $module,
                "payment" => $payment,
                "payments" => is_array($payments) ? $payments : []
        ];
    }

}
