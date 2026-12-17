<?php
require view_path . "/global/head.php";

$plans = isset($data["plans"]) ? $data["plans"] : [];
$currentPlan = isset($data["currentPlan"]) ? $data["currentPlan"] : FALSE;
$usage = isset($data["usage"]) ? $data["usage"] : [];
$moduleNames = isset($data["moduleNames"]) ? $data["moduleNames"] : [];
$planDetails = isset($data["planDetails"]) ? $data["planDetails"] : [];
$subscriptionStatus = isset($data["subscriptionStatus"]) ? $data["subscriptionStatus"] : [];
$billingSetup = isset($data["billingSetup"]) && is_array($data["billingSetup"]) ? $data["billingSetup"] : [];
$currentPlanCode = $currentPlan && isset($currentPlan["CODE"]) ? strtoupper($currentPlan["CODE"]) : "FREE";

function billing_format_limit($value) {
    $value = intval($value);
    if ($value < 0) {
        return "Unlimited";
    }
    return number_format($value);
}

function billing_limit_label($key) {
    $labels = [
            Entitlement::LIMIT_SALES_INVOICE_MONTHLY => "Sales invoices/mo",
            Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY => "Purchase invoices/mo",
            Entitlement::LIMIT_PRODUCTS_TOTAL => "Products",
            Entitlement::LIMIT_LEDGERS_TOTAL => "Ledgers/customers",
            Entitlement::LIMIT_USERS_TOTAL => "Users",
            Entitlement::LIMIT_WHATSAPP_MONTHLY => "WhatsApp/mo",
            Entitlement::LIMIT_AI_IMPORT_MONTHLY => "AI imports/mo"
    ];
    return isset($labels[$key]) ? $labels[$key] : ucwords(str_replace("_", " ", $key));
}

function billing_format_date($millis) {
    $millis = intval($millis);
    if ($millis <= 0) {
        return "";
    }
    return date("d-m-Y", intval($millis / 1000));
}

function billing_plan_badge($code) {
    $code = strtoupper(trim($code));
    if ($code === "STARTER") {
        return "Recommended";
    }
    if ($code === "PROFESSIONAL") {
        return "Popular";
    }
    if ($code === "ENTERPRISE") {
        return "Best value";
    }
    return "";
}

function billing_plan_tagline($code) {
    $code = strtoupper(trim($code));
    $taglines = [
            "FREE" => "For trying the software with basic usage.",
            "STARTER" => "For small shops and growing teams.",
            "PROFESSIONAL" => "For teams that need more users, reports and CRM.",
            "ENTERPRISE" => "For businesses that want all features unlocked."
    ];
    return isset($taglines[$code]) ? $taglines[$code] : "Choose this plan to unlock more features.";
}

function billing_plan_bullets($code) {
    $code = strtoupper(trim($code));
    $bullets = [
            "FREE" => ["Basic billing access", "Limited monthly usage", "Good for evaluation"],
            "STARTER" => ["Sales, purchase and inventory", "Useful for daily billing", "More records and users than Free"],
            "PROFESSIONAL" => ["Includes CRM and POS", "Higher monthly limits", "Better for active teams"],
            "ENTERPRISE" => ["All major modules", "Unlimited core usage", "Best for full business operations"]
    ];
    return isset($bullets[$code]) ? $bullets[$code] : ["More usage", "More features", "Easy online payment"];
}
?>

<style>
    .billing-page .usage-card,
    .billing-page .plan-card {
        border: 1px solid #e6e8ec;
        box-shadow: none;
    }
    .billing-page .plan-card {
        transition: border-color .15s ease, transform .15s ease;
    }
    .billing-page .plan-card:hover {
        border-color: #5b6cff;
        transform: translateY(-2px);
    }
    .billing-page .current-plan {
        border-color: #28c76f;
    }
    .billing-page .module-chip {
        display: inline-flex;
        align-items: center;
        margin: 0 6px 6px 0;
        padding: 5px 8px;
        border-radius: 6px;
        background: #f4f6f8;
        color: #344054;
        font-size: 12px;
    }
    .billing-page .price {
        font-size: 30px;
        line-height: 1;
    }
    .billing-page .module-addon-card {
        border: 1px solid #e6e8ec;
        box-shadow: none;
    }
    .billing-page .module-addon-card.active-addon {
        border-color: #28c76f;
        background: #fbfffd;
    }
    .billing-page .plan-badge {
        border-radius: 6px;
        font-size: 11px;
        padding: 4px 7px;
    }
    .billing-page .plan-bullets {
        padding-left: 18px;
        margin-bottom: 14px;
    }
    .billing-page .plan-bullets li {
        margin-bottom: 7px;
    }
    .billing-page .simple-note {
        border: 1px solid #e6e8ec;
        border-radius: 8px;
        background: #fbfcfd;
        padding: 12px 14px;
    }
    .billing-page .billing-section-title {
        margin-top: 22px;
        margin-bottom: 12px;
    }
</style>

<div class="page-wrapper billing-page">
    <div class="content">
        <div class="page-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Billing & Upgrade</h4>
                    <h6>Choose a plan, make payment, and download receipts</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a href="/setting/modules" data-bs-toggle="tooltip" data-bs-placement="top" title="Modules">
                        <i class="ti ti-apps"></i>
                    </a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header">
                        <i class="ti ti-chevron-up"></i>
                    </a>
                </li>
            </ul>
        </div>

        <?php if (count($plans) === 0): ?>
            <div class="alert alert-warning d-flex align-items-center" role="alert" id="billing_plan_setup_alert">
                <i class="ti ti-alert-triangle me-2"></i>
                <div>
                    <div class="fw-semibold">We are setting up plans for this company automatically.</div>
                    <div>Please refresh once. If this message stays, run database migration for this company or contact support.</div>
                    <?php if (!empty($billingSetup["ERRORS"])): ?>
                        <details class="mt-2">
                            <summary>Setup details</summary>
                            <div class="small mt-1">
                                <?= htmlspecialchars(implode(" | ", array_slice($billingSetup["ERRORS"], 0, 3))) ?>
                            </div>
                        </details>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($subscriptionStatus["IS_EXPIRED"])): ?>
            <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="ti ti-alert-triangle me-2"></i>
                <div>
                    <?= htmlspecialchars($subscriptionStatus["MESSAGE"]) ?>
                    <?php if (!empty($subscriptionStatus["VALID_TILL"])): ?>
                        Expired on <?= htmlspecialchars(billing_format_date($subscriptionStatus["VALID_TILL"])) ?>.
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif (!empty($subscriptionStatus["RENEWAL_REMINDER"])): ?>
            <div class="alert alert-warning d-flex align-items-center" role="alert">
                <i class="ti ti-clock me-2"></i>
                <div>
                    <?= htmlspecialchars(!empty($subscriptionStatus["REMINDER_MESSAGE"]) ? $subscriptionStatus["REMINDER_MESSAGE"] : "Your subscription is close to expiry. Renew now to avoid losing premium access.") ?>
                    <?php if (!empty($subscriptionStatus["VALID_TILL"])): ?>
                        Valid till <?= htmlspecialchars(billing_format_date($subscriptionStatus["VALID_TILL"])) ?>.
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-xl-4 d-flex">
                <div class="card usage-card flex-fill">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <div>
                                <p class="text-muted mb-1">You are using</p>
                                <h3 class="mb-1"><?= htmlspecialchars($currentPlan && isset($currentPlan["NAME"]) ? $currentPlan["NAME"] : "Free") ?> Plan</h3>
                                <p class="text-muted mb-0">
                                    <?= !empty($subscriptionStatus["IS_EXPIRED"]) ? "Your paid plan has ended. You can renew anytime." : "Your account is active." ?>
                                </p>
                            </div>
                            <span class="badge <?= !empty($subscriptionStatus["IS_EXPIRED"]) ? "bg-danger" : "bg-success" ?>"><?= !empty($subscriptionStatus["IS_EXPIRED"]) ? "Renew now" : "Active" ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <?php foreach ($usage as $key => $item): ?>
                <?php
                $limit = intval($item["limit"]);
                $used = intval($item["used"]);
                $percent = intval($item["percent"]);
                $barClass = $percent >= 90 ? "bg-danger" : ($percent >= 70 ? "bg-warning" : "bg-success");
                ?>
                <div class="col-xl-4 col-md-6 d-flex">
                    <div class="card usage-card flex-fill">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h6 class="mb-0"><?= htmlspecialchars($item["label"]) ?></h6>
                                <span class="text-muted"><?= number_format($used) ?> / <?= billing_format_limit($limit) ?></span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar <?= $barClass ?>" style="width: <?= $limit < 0 ? 0 : $percent ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex align-items-center justify-content-between billing-section-title">
            <div>
                <h4 class="mb-1">Choose Your Plan</h4>
                <p class="text-muted mb-0">Pick the plan that fits your business. Invoice and payment are handled automatically.</p>
            </div>
        </div>

        <div class="row" id="billing_plan_cards_container">
            <?php foreach ($plans as $plan): ?>
                <?php
                $planId = intval($plan["ID"]);
                $planCode = strtoupper($plan["CODE"]);
                $isCurrent = $planCode === $currentPlanCode;
                $badgeText = billing_plan_badge($planCode);
                $details = isset($planDetails[$planId]) ? $planDetails[$planId] : ["limits" => [], "modules" => []];
                ?>
                <div class="col-xl-3 col-md-6 d-flex">
                    <div class="card plan-card flex-fill <?= $isCurrent ? "current-plan" : "" ?>">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h4 class="mb-0"><?= htmlspecialchars($plan["NAME"]) ?></h4>
                                <?php if ($isCurrent): ?>
                                    <span class="badge bg-success">Current</span>
                                <?php elseif ($badgeText !== ""): ?>
                                    <span class="badge bg-primary plan-badge"><?= htmlspecialchars($badgeText) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <span class="price fw-bold">Rs. <?= number_format(floatval($plan["MONTHLY_PRICE"]), 0) ?></span>
                                <span class="text-muted">/month</span>
                                <p class="text-muted mt-2 mb-0"><?= htmlspecialchars(billing_plan_tagline($planCode)) ?></p>
                            </div>

                            <ul class="plan-bullets text-muted">
                                <?php foreach (billing_plan_bullets($planCode) as $bullet): ?>
                                    <li><?= htmlspecialchars($bullet) ?></li>
                                <?php endforeach; ?>
                            </ul>

                            <div class="mb-3">
                                <button class="btn btn-link p-0 text-decoration-none" type="button" data-bs-toggle="collapse" data-bs-target="#plan_details_<?= $planId ?>">
                                    View included features
                                </button>
                                <div class="collapse mt-2" id="plan_details_<?= $planId ?>">
                                    <?php foreach ($details["limits"] as $limitRow): ?>
                                        <div class="d-flex align-items-center justify-content-between border-bottom py-2">
                                            <span><?= htmlspecialchars(billing_limit_label($limitRow["LIMIT_KEY"])) ?></span>
                                            <strong><?= billing_format_limit($limitRow["LIMIT_VALUE"]) ?></strong>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="mt-2">
                                        <?php
                                        $shown = 0;
                                        foreach ($details["modules"] as $moduleRow):
                                            if (intval($moduleRow["IS_ENABLED"]) !== 1) {
                                                continue;
                                            }
                                            $moduleCode = intval($moduleRow["MODULE_CODE"]);
                                            $shown++;
                                            if ($shown > 8) {
                                                continue;
                                            }
                                            ?>
                                            <span class="module-chip">
                                                <i class="ti ti-check me-1"></i>
                                                <?= htmlspecialchars(isset($moduleNames[$moduleCode]) ? $moduleNames[$moduleCode] : "Feature") ?>
                                            </span>
                                        <?php endforeach; ?>
                                        <?php if (count($details["modules"]) > 8): ?>
                                            <span class="module-chip">+<?= count($details["modules"]) - 8 ?> more</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-auto">
                                <?php if ($isCurrent): ?>
                                    <button class="btn btn-outline-success w-100" disabled>
                                        <i class="ti ti-check me-1"></i> Your Active Plan
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-primary w-100 upgrade-plan-btn"
                                            data-plan-id="<?= $planId ?>"
                                            data-plan-name="<?= htmlspecialchars($plan["NAME"]) ?>"
                                            data-monthly="<?= floatval($plan["MONTHLY_PRICE"]) ?>"
                                            data-yearly="<?= floatval($plan["YEARLY_PRICE"]) ?>">
                                        <i class="ti ti-credit-card me-1"></i> Continue to Payment
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="simple-note mt-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h6 class="mb-1">Need only one extra feature?</h6>
                <p class="text-muted mb-0">You can add selected features without changing your main plan.</p>
            </div>
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#addon_section">
                View Add-ons
            </button>
        </div>

        <div class="collapse mt-3" id="addon_section">
            <div class="row" id="module_addon_container">
                <div class="col-12">
                    <div class="alert alert-info">Loading add-ons...</div>
                </div>
            </div>
        </div>

        <div class="card usage-card mt-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0">Invoices & Receipts</h5>
                <button class="btn btn-outline-primary btn-sm" id="refresh_billing_btn">
                    <i class="ti ti-refresh me-1"></i>Refresh
                </button>
            </div>
            <div class="card-body" id="my_billing_container">
                <p class="text-muted mb-0">Loading your invoices...</p>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    let myInvoices = [];
    let myPayments = [];
    let billingPlans = [];
    let billingPlanLimits = [];
    let billingPlanModules = [];
    let currentSubscription = {};
    let availableModules = [];
    let moduleSubscriptions = [];
    let razorpayReady = 0;
    const currentPlanCode = "<?= htmlspecialchars($currentPlanCode) ?>";

    const apiHeaders = () => ({
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': '<?= Session::getCompanyId() ?>',
            'uid': '<?= Session::getAppUserId() ?>',
            'channel': 'WEB',
            'request-on': Date.now()
        });

    $(document).ready(function () {
        loadMyBilling();
    });

    $(document).on("click", "#refresh_billing_btn", loadMyBilling);

    $(document).on("click", ".upgrade-plan-btn", function () {
        let planId = $(this).data("plan-id");
        let planName = $(this).data("plan-name");
        let monthly = parseFloat($(this).data("monthly") || 0);
        let yearly = parseFloat($(this).data("yearly") || 0);
        let cycleOptions = {};
        if (monthly > 0) {
            cycleOptions.MONTHLY = "Monthly - " + formatMoney(monthly);
        }
        if (yearly > 0) {
            cycleOptions.YEARLY = "Yearly - " + formatMoney(yearly);
        }
        if (Object.keys(cycleOptions).length === 0) {
            cycleOptions.MONTHLY = "Free";
        }
        Swal.fire({
            icon: "question",
            title: "Review your plan",
            text: "You selected " + planName + ". Choose how you want to pay.",
            input: "radio",
            inputOptions: cycleOptions,
            inputValue: monthly > 0 ? "MONTHLY" : Object.keys(cycleOptions)[0],
            showCancelButton: true,
            confirmButtonText: "Continue to Payment",
            inputValidator: value => !value ? "Please choose a billing cycle" : undefined
        }).then(result => {
            if (!result.isConfirmed) {
                return;
            }
            createPlanCheckoutInvoice(planId, result.value);
        });
    });

    $(document).on("click", ".pay-billing-invoice", function () {
        createRazorpayOrder(parseInt($(this).data("invoice-id")));
    });
    $(document).on("click", ".buy-module-addon", function () {
        buyModuleAddon(parseInt($(this).data("module-code")), $(this).data("cycle"));
    });

    function loadMyBilling() {
        $.ajax({
            url: "/api/billing/my_billing",
            type: "GET",
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (json.MASSAGE === "BILLING_TABLES_NOT_READY") {
                    $("#my_billing_container").html('<p class="text-muted mb-0">Plans are being prepared. Please refresh in a moment or contact support.</p>');
                    $("#module_addon_container").html('<div class="col-12"><p class="text-muted mb-0">Add-ons will appear after plans are ready.</p></div>');
                    return;
                }
                myInvoices = json.INVOICES || [];
                myPayments = json.PAYMENTS || [];
                billingPlans = json.PLANS || [];
                billingPlanLimits = json.PLAN_LIMITS || [];
                billingPlanModules = json.PLAN_MODULES || [];
                currentSubscription = json.CURRENT_SUBSCRIPTION || {};
                availableModules = json.AVAILABLE_MODULES || [];
                moduleSubscriptions = json.MODULE_SUBSCRIPTIONS || [];
                razorpayReady = json.RAZORPAY && parseInt(json.RAZORPAY.READY || 0) === 1 ? 1 : 0;
                renderPlanCards();
                renderMyBilling();
                renderModuleAddons();
            }
        });
    }

    function renderPlanCards() {
        if (!billingPlans || billingPlans.length === 0) {
            return;
        }

        $("#billing_plan_setup_alert").hide();
        $("#billing_plan_cards_container").html(billingPlans.map(plan => {
            let planId = parseInt(plan.ID || 0, 10);
            let planCode = String(plan.CODE || "").toUpperCase();
            let activePlanId = parseInt(currentSubscription.PLAN_ID || 0, 10);
            let isCurrent = activePlanId > 0 ? activePlanId === planId : planCode === currentPlanCode;
            let badgeText = planBadge(planCode);
            let monthly = parseFloat(plan.MONTHLY_PRICE || 0);
            let yearly = parseFloat(plan.YEARLY_PRICE || 0);
            let limits = billingPlanLimits.filter(row => parseInt(row.PLAN_ID || 0, 10) === planId);
            let modules = billingPlanModules.filter(row => parseInt(row.PLAN_ID || 0, 10) === planId && parseInt(row.IS_ENABLED || 0, 10) === 1);
            let detailId = "api_plan_details_" + planId;
            let limitRows = limits.length === 0
                    ? '<div class="text-muted small">Usage limits will appear here.</div>'
                    : limits.map(row => `
                        <div class="d-flex align-items-center justify-content-between border-bottom py-2">
                            <span>${escapeHtml(limitLabel(row.LIMIT_KEY))}</span>
                            <strong>${formatLimit(row.LIMIT_VALUE)}</strong>
                        </div>
                    `).join("");
            let moduleChips = modules.slice(0, 8).map(row => `
                <span class="module-chip">
                    <i class="ti ti-check me-1"></i>
                    ${escapeHtml(moduleName(row.MODULE_CODE))}
                </span>
            `).join("");
            if (modules.length > 8) {
                moduleChips += `<span class="module-chip">+${modules.length - 8} more</span>`;
            }

            return `
                <div class="col-xl-3 col-md-6 d-flex">
                    <div class="card plan-card flex-fill ${isCurrent ? "current-plan" : ""}">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h4 class="mb-0">${escapeHtml(plan.NAME || planCode)}</h4>
                                ${isCurrent ? '<span class="badge bg-success">Current</span>' : (badgeText ? `<span class="badge bg-primary plan-badge">${escapeHtml(badgeText)}</span>` : '')}
                            </div>
                            <div class="mb-3">
                                <span class="price fw-bold">${formatMoney(monthly).replace(".00", "")}</span>
                                <span class="text-muted">/month</span>
                                <p class="text-muted mt-2 mb-0">${escapeHtml(planTagline(planCode))}</p>
                            </div>
                            <ul class="plan-bullets text-muted">
                                ${planBullets(planCode).map(item => `<li>${escapeHtml(item)}</li>`).join("")}
                            </ul>
                            <div class="mb-3">
                                <button class="btn btn-link p-0 text-decoration-none" type="button" data-bs-toggle="collapse" data-bs-target="#${detailId}">
                                    View included features
                                </button>
                                <div class="collapse mt-2" id="${detailId}">
                                    ${limitRows}
                                    <div class="mt-2">${moduleChips || '<span class="text-muted small">Features will appear here.</span>'}</div>
                                </div>
                            </div>
                            <div class="mt-auto">
                                ${isCurrent
                                    ? '<button class="btn btn-outline-success w-100" disabled><i class="ti ti-check me-1"></i> Your Active Plan</button>'
                                    : `<button class="btn btn-primary w-100 upgrade-plan-btn" data-plan-id="${planId}" data-plan-name="${escapeHtml(plan.NAME || planCode)}" data-monthly="${monthly}" data-yearly="${yearly}"><i class="ti ti-credit-card me-1"></i> Continue to Payment</button>`}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join(""));
    }

    function planBadge(code) {
        if (code === "STARTER") return "Recommended";
        if (code === "PROFESSIONAL") return "Popular";
        if (code === "ENTERPRISE") return "Best value";
        return "";
    }

    function planTagline(code) {
        const taglines = {
            FREE: "For trying the software with basic usage.",
            STARTER: "For small shops and growing teams.",
            PROFESSIONAL: "For teams that need more users, reports and CRM.",
            ENTERPRISE: "For businesses that want all features unlocked."
        };
        return taglines[code] || "Choose this plan to unlock more features.";
    }

    function planBullets(code) {
        const bullets = {
            FREE: ["Basic billing access", "Limited monthly usage", "Good for evaluation"],
            STARTER: ["Sales, purchase and inventory", "Useful for daily billing", "More records and users than Free"],
            PROFESSIONAL: ["Includes CRM and POS", "Higher monthly limits", "Better for active teams"],
            ENTERPRISE: ["All major modules", "Unlimited core usage", "Best for full business operations"]
        };
        return bullets[code] || ["More usage", "More features", "Easy online payment"];
    }

    function limitLabel(key) {
        const labels = {
            sales_invoice_monthly: "Sales invoices/mo",
            purchase_invoice_monthly: "Purchase invoices/mo",
            products_total: "Products",
            ledgers_total: "Ledgers/customers",
            users_total: "Users",
            whatsapp_monthly: "WhatsApp/mo",
            ai_import_monthly: "AI imports/mo"
        };
        return labels[key] || String(key || "").replace(/_/g, " ");
    }

    function formatLimit(value) {
        let number = parseInt(value || 0, 10);
        return number < 0 ? "Unlimited" : number.toLocaleString();
    }

    function moduleName(code) {
        let module = (availableModules || []).find(row => parseInt(row.CODE || 0, 10) === parseInt(code || 0, 10));
        return module ? module.NAME : "Feature";
    }

    function renderModuleAddons() {
        if (!availableModules || availableModules.length === 0) {
            $("#module_addon_container").html('<div class="col-12"><p class="text-muted mb-0">No add-ons are available right now.</p></div>');
            return;
        }

        $("#module_addon_container").html(availableModules.map(module => {
            let moduleCode = parseInt(module.CODE || 0);
            let sub = activeModuleSubscription(moduleCode);
            let hasAccess = parseInt(module.HAS_ACCESS || 0) > 0 || !!sub;
            let status = hasAccess ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-light text-dark">Available</span>';
            let monthly = parseFloat(module.MONTHLY || 0);
            let yearly = parseFloat(module.YEARLY || 0);
            let action = hasAccess
                    ? '<button class="btn btn-outline-success w-100" disabled><i class="ti ti-check me-1"></i>Active</button>'
                    : `
                        <div class="d-flex gap-2">
                            ${monthly > 0 ? `<button class="btn btn-primary flex-fill buy-module-addon" data-module-code="${moduleCode}" data-cycle="MONTHLY" type="button"><i class="ti ti-credit-card me-1"></i>Monthly</button>` : ''}
                            ${yearly > 0 ? `<button class="btn btn-outline-primary flex-fill buy-module-addon" data-module-code="${moduleCode}" data-cycle="YEARLY" type="button"><i class="ti ti-calendar me-1"></i>Yearly</button>` : ''}
                        </div>
                    `;
            return `
                <div class="col-xl-3 col-md-6 d-flex">
                    <div class="card module-addon-card flex-fill ${hasAccess ? "active-addon" : ""}">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                <h5 class="mb-0">${escapeHtml(module.NAME || "Module " + moduleCode)}</h5>
                                ${status}
                            </div>
                            <div class="mb-3">
                                ${monthly > 0 ? `<div class="d-flex justify-content-between border-bottom py-2"><span>Monthly</span><strong>${formatMoney(monthly)}</strong></div>` : ''}
                                ${yearly > 0 ? `<div class="d-flex justify-content-between border-bottom py-2"><span>Yearly</span><strong>${formatMoney(yearly)}</strong></div>` : ''}
                                ${sub ? `<div class="text-success small mt-2">Valid till ${formatDate(sub.ENDS_ON)}</div>` : ''}
                            </div>
                            <div class="mt-auto">${action}</div>
                        </div>
                    </div>
                </div>
            `;
        }).join(""));
    }

    function activeModuleSubscription(moduleCode) {
        let now = Date.now();
        return (moduleSubscriptions || []).find(row => {
            let status = String(row.STATUS || "").toUpperCase();
            let endsOn = parseInt(row.ENDS_ON || 0, 10);
            return parseInt(row.MODULE_CODE || 0) === moduleCode
                    && (status === "ACTIVE" || status === "TRIAL")
                    && (endsOn === 0 || endsOn >= now);
        }) || null;
    }

    function buyModuleAddon(moduleCode, cycle) {
        let module = (availableModules || []).find(row => parseInt(row.CODE || 0) === moduleCode);
        if (!module) {
            return;
        }
        Swal.fire({
            icon: "question",
            title: "Add this feature?",
            text: (module.NAME || "Selected feature") + " will be added to your account.",
            showCancelButton: true,
            confirmButtonText: "Continue to Payment"
        }).then(result => {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: "/api/billing/create_module_addon_invoice",
                type: "POST",
                headers: apiHeaders(),
                data: {
                    MODULE_CODE: moduleCode,
                    BILLING_CYCLE: cycle
                },
                success: function (resp) {
                    let json = parseResponse(resp);
                    if (parseInt(json.SUCCESS || 0) <= 0) {
                        toastr.error("Unable to start payment for this add-on");
                        return;
                    }
                    toastr.success("Payment is ready");
                    if (razorpayReady) {
                        createRazorpayOrder(parseInt(json.INVOICE_ID || json.SUCCESS));
                    } else {
                        loadMyBilling();
                    }
                },
                error: function () {
                    toastr.error("Unable to start payment for this add-on");
                }
            });
        });
    }

    function createPlanCheckoutInvoice(planId, cycle) {
        $.ajax({
            url: "/api/billing/create_plan_checkout_invoice",
            type: "POST",
            headers: apiHeaders(),
            data: {
                PLAN_ID: planId,
                BILLING_CYCLE: cycle
            },
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS || 0) <= 0) {
                    toastr.error("Unable to start payment for this plan");
                    return;
                }
                if (json.MASSAGE === "PLAN_ACTIVATED") {
                    showPaymentSuccess("Plan activated", "Your selected plan is now active.");
                    setTimeout(function () {
                        window.location.reload();
                    }, 1200);
                    return;
                }
                toastr.success("Payment is ready");
                if (razorpayReady) {
                    createRazorpayOrder(parseInt(json.INVOICE_ID || json.SUCCESS));
                } else {
                    loadMyBilling();
                }
            },
            error: function () {
                toastr.error("Unable to start payment for this plan");
            }
        });
    }

    function renderMyBilling() {
        let invoiceRows = myInvoices.length === 0 ? '<tr><td colspan="6" class="text-muted">No invoices yet.</td></tr>' : myInvoices.map(invoice => {
            let total = parseFloat(invoice.TOTAL_AMOUNT || 0);
            let paid = parseFloat(invoice.PAID_AMOUNT || 0);
            let due = Math.max(0, total - paid);
            let status = String(invoice.STATUS || "UNPAID").toUpperCase();
            let badge = status === "PAID" ? "bg-success" : (status === "PARTIAL" ? "bg-warning" : "bg-danger");
            let payment = latestPaidPayment(invoice.ID);
            let payAction = due > 0
                    ? (razorpayReady ? `<button class="btn btn-primary btn-sm pay-billing-invoice" data-invoice-id="${invoice.ID}" type="button"><i class="ti ti-credit-card me-1"></i>Pay Now</button>` : '<span class="text-muted small">Online payment unavailable</span>')
                    : '<span class="text-success small">Paid</span>';
            let docAction = `
                <a class="btn btn-outline-secondary btn-sm" href="/billing/invoice/${invoice.ID}" target="_blank"><i class="ti ti-file-invoice me-1"></i>Invoice</a>
                ${payment ? `<a class="btn btn-outline-success btn-sm" href="/billing/receipt/${payment.ID}" target="_blank"><i class="ti ti-receipt me-1"></i>Receipt</a>` : ''}
            `;
            return `
                <tr>
                    <td>
                        <div class="fw-semibold">${escapeHtml(invoice.INVOICE_NO)}</div>
                        <div class="text-muted small">${formatDate(invoice.INVOICE_DATE)}</div>
                    </td>
                    <td>${formatMoney(total)}</td>
                    <td>${formatMoney(paid)}</td>
                    <td>${formatMoney(due)}</td>
                    <td><span class="badge ${badge}">${status}</span></td>
                    <td class="text-end">
                        <div class="d-flex justify-content-end flex-wrap gap-2">${payAction}${docAction}</div>
                    </td>
                </tr>
            `;
        }).join("");

        $("#my_billing_container").html(`
            ${razorpayReady ? '' : '<div class="alert alert-warning mb-3">Online payment is temporarily unavailable. Please contact support.</div>'}
            <div>
                <h6 class="mb-2">Invoices</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Total</th>
                                <th>Paid</th>
                                <th>Due</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>${invoiceRows}</tbody>
                    </table>
                </div>
            </div>
        `);
    }

    function latestPaidPayment(invoiceId) {
        let rows = (myPayments || []).filter(payment => {
            return parseInt(payment.BILLING_INVOICE_ID || 0) === parseInt(invoiceId || 0)
                    && String(payment.STATUS || "").toUpperCase() === "PAID";
        });
        return rows.length > 0 ? rows[0] : null;
    }

    function createRazorpayOrder(invoiceId) {
        if (typeof Razorpay === "undefined") {
            toastr.error("Online payment could not load. Please try again.");
            return;
        }

        $.ajax({
            url: "/api/billing/create_razorpay_order",
            type: "POST",
            headers: apiHeaders(),
            data: {BILLING_INVOICE_ID: invoiceId},
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS) <= 0) {
                    console.error("Razorpay order failed", json);
                    toastr.error(paymentStartMessage(json));
                    return;
                }
                openRazorpayCheckout(json);
            },
            error: function () {
                toastr.error("Online payment could not start. Please try again.");
            }
        });
    }

    function openRazorpayCheckout(order) {
        if (!validRazorpayCheckoutOrder(order)) {
            console.error("Invalid Razorpay checkout order", order);
            toastr.error("Payment could not start because order details are incomplete. Please refresh and try again.");
            return;
        }

        let options = {
            key: order.KEY_ID,
            amount: parseInt(order.AMOUNT_PAISE || 0, 10),
            currency: order.CURRENCY || "INR",
            name: "<?= htmlspecialchars(Session::getCompanyName()) ?>",
            description: "Plan payment " + order.INVOICE_NO,
            order_id: order.ORDER_ID,
            handler: function (response) {
                verifyRazorpayPayment(order.INVOICE_ID, response);
            },
            theme: {
                color: "#5b6cff"
            }
        };
        let checkout = new Razorpay(options);
        checkout.open();
    }

    function validRazorpayCheckoutOrder(order) {
        if (!order) {
            return false;
        }
        let key = String(order.KEY_ID || "");
        let orderId = String(order.ORDER_ID || "");
        let amount = parseInt(order.AMOUNT_PAISE || 0, 10);
        let invoiceId = parseInt(order.INVOICE_ID || 0, 10);
        return key.indexOf("rzp_") === 0 && orderId.indexOf("order_") === 0 && amount > 0 && invoiceId > 0;
    }

    function paymentStartMessage(json) {
        let message = String(json && json.MASSAGE ? json.MASSAGE : "");
        if (message === "RAZORPAY_ORDER_FAILED") {
            return "Razorpay could not create the payment order. Please check Razorpay key/secret.";
        }
        if (message === "RAZORPAY_ORDER_ID_MISSING") {
            return "Razorpay did not return a valid order id. Please try again.";
        }
        if (message === "PAYMENT_RECORD_CREATE_FAILED") {
            return "Payment order was created but could not be saved. Please try again.";
        }
        return "Online payment could not start. Please try again.";
    }

    function verifyRazorpayPayment(invoiceId, response) {
        $.ajax({
            url: "/api/billing/verify_razorpay_payment",
            type: "POST",
            headers: apiHeaders(),
            data: {
                BILLING_INVOICE_ID: invoiceId,
                RAZORPAY_ORDER_ID: response.razorpay_order_id,
                RAZORPAY_PAYMENT_ID: response.razorpay_payment_id,
                RAZORPAY_SIGNATURE: response.razorpay_signature
            },
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    showPaymentSuccess("Payment Successful", "Your plan and billing records have been updated.");
                    setTimeout(function () {
                        window.location.reload();
                    }, 1400);
                } else {
                    console.error("Payment verification failed", json);
                    if (String(json.MASSAGE || "").indexOf("ACTIVATION_FAILED") >= 0) {
                        toastr.error("Payment is captured but plan activation failed. Please contact support.");
                    } else {
                        toastr.error("Payment could not be confirmed. Please contact support if amount was debited.");
                    }
                }
            },
            error: function () {
                toastr.error("Payment could not be confirmed. Please contact support if amount was debited.");
            }
        });
    }

    function showPaymentSuccess(title, message) {
        Swal.fire({
            icon: "success",
            title: title,
            text: message,
            confirmButtonText: "Done"
        });
    }

    function parseResponse(resp) {
        return typeof resp === "string" ? JSON.parse(resp) : resp;
    }

    function formatDate(value) {
        let millis = parseInt(value || 0, 10);
        if (!millis) {
            return "-";
        }
        let date = new Date(millis);
        let day = String(date.getDate()).padStart(2, "0");
        let month = String(date.getMonth() + 1).padStart(2, "0");
        return day + "-" + month + "-" + date.getFullYear();
    }

    function formatMoney(value) {
        return "Rs. " + parseFloat(value || 0).toFixed(2);
    }

    function escapeHtml(value) {
        return String(value || "")
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
    }
</script>
