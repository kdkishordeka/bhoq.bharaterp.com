<?php require view_path . "/global/head.php"; ?>

<style>
    .plan-manager .plan-list-item {
        border: 1px solid #e6e8ec;
        border-radius: 8px;
        padding: 12px;
        cursor: pointer;
        margin-bottom: 8px;
        background: #fff;
    }
    .plan-manager .plan-list-item.active {
        border-color: #5b6cff;
        background: #f6f7ff;
    }
    .plan-manager .compact-card {
        border: 1px solid #e6e8ec;
        box-shadow: none;
    }
    .plan-manager .module-row,
    .plan-manager .limit-row {
        border-bottom: 1px solid #edf0f2;
        padding: 10px 0;
    }
    .plan-manager .module-row:last-child,
    .plan-manager .limit-row:last-child {
        border-bottom: 0;
    }
    .plan-manager .module-price {
        max-width: 95px;
    }
</style>

<div class="page-wrapper plan-manager">
    <div class="content settings-content" style="padding: 0px;">
        <div class="page-header settings-pg-header" style="padding-top: 20px; padding-left: 20px; padding-right: 20px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Plan Manager</h4>
                    <h6>Create plans, set limits and control module access</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a href="javascript:void(0);" id="refresh_plans" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-outline-primary me-2" id="seed_default_plans"><i class="ti ti-database-plus me-1"></i>Seed Defaults</a>
                <a href="javascript:void(0);" class="btn btn-outline-secondary me-2" id="seed_default_plans_all"><i class="ti ti-building-store me-1"></i>Sync All Companies</a>
                <a href="javascript:void(0);" class="btn btn-primary" id="add_new_plan"><i class="ti ti-circle-plus me-1"></i>New Plan</a>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-12">
                <div class="settings-wrapper d-flex">
                    <div class="settings-sidebar" id="sidebar2" style="margin-right: 0px; border-radius: 0px;">
                        <div class="sidebar-inner slimscroll">
                            <div id="sidebar-menu5" class="sidebar-menu">
                                <h4 class="fw-bold fs-18 mb-2 pb-2">Settings</h4>
                                <ul>
                            <?php foreach (Menu::getSettingsMenu() as $menu): ?>
                                        <li class="submenu" style="margin-bottom: 2px;">
                                            <a href="javascript:void(0);">
                                                <i data-feather="<?= $menu['icon']; ?>"></i>
                                                <span><?= $menu['label']; ?></span>
                                                <span class="menu-arrow"></span>
                                            </a>
                                            <?php if (!empty($menu['sub_menu'])): ?>
                                                <ul>
                                                    <?php foreach ($menu['sub_menu'] as $sub): ?>
                                                        <li><a href="<?= $sub['url']; ?>"><?= $sub['label']; ?></a></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="flex-fill" style="padding: 0 16px 16px 16px;">
                        <div class="alert alert-warning d-none" id="billing_not_ready">
                            Billing tables are not ready. Run database migration first.
                        </div>

                        <div class="row">
                            <div class="col-xl-3">
                                <div class="card compact-card">
                                    <div class="card-header d-flex align-items-center justify-content-between">
                                        <h5 class="mb-0">Plans</h5>
                                    </div>
                                    <div class="card-body" id="plan_list"></div>
                                </div>
                            </div>

                            <div class="col-xl-9">
                                <div class="card compact-card">
                                    <div class="card-header d-flex align-items-center justify-content-between">
                                        <h5 class="mb-0" id="selected_plan_title">Select a plan</h5>
                                        <button class="btn btn-primary btn-sm" id="save_plan_btn">
                                            <i class="ti ti-device-floppy me-1"></i>Save Plan
                                        </button>
                                    </div>
                                    <div class="card-body">
                                        <form id="plan_form">
                                            <input type="hidden" name="ID" id="PLAN_ID" value="0">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <label class="form-label">Code</label>
                                                    <input type="text" class="form-control" name="CODE" id="CODE">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Name</label>
                                                    <input type="text" class="form-control" name="NAME" id="NAME">
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Monthly</label>
                                                    <input type="number" step="0.01" class="form-control" name="MONTHLY_PRICE" id="MONTHLY_PRICE">
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Yearly</label>
                                                    <input type="number" step="0.01" class="form-control" name="YEARLY_PRICE" id="YEARLY_PRICE">
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Order</label>
                                                    <input type="number" class="form-control" name="DISPLAY_ORDER" id="DISPLAY_ORDER">
                                                </div>
                                                <div class="col-md-8 mt-3">
                                                    <label class="form-label">Description</label>
                                                    <input type="text" class="form-control" name="DESCRIPTION" id="DESCRIPTION">
                                                </div>
                                                <div class="col-md-2 mt-3">
                                                    <label class="form-label">Trial Days</label>
                                                    <input type="number" class="form-control" name="TRIAL_DAYS" id="TRIAL_DAYS">
                                                </div>
                                                <div class="col-md-1 mt-3">
                                                    <label class="form-label">Public</label>
                                                    <select class="form-select" name="IS_PUBLIC" id="IS_PUBLIC">
                                                        <option value="1">Yes</option>
                                                        <option value="0">No</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-1 mt-3">
                                                    <label class="form-label">Active</label>
                                                    <select class="form-select" name="IS_ACTIVE" id="IS_ACTIVE">
                                                        <option value="1">Yes</option>
                                                        <option value="0">No</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <div class="card compact-card">
                                    <div class="card-header d-flex align-items-center justify-content-between">
                                        <h5 class="mb-0">Limit Summary</h5>
                                        <span class="text-muted small">Used after payment and plan activation</span>
                                    </div>
                                    <div class="card-body" id="limit_summary_container">
                                        <p class="text-muted mb-0">Select a plan to view limits.</p>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-xl-5">
                                        <div class="card compact-card">
                                            <div class="card-header">
                                                <h5 class="mb-0">Limits</h5>
                                            </div>
                                            <div class="card-body" id="limit_container"></div>
                                        </div>
                                    </div>
                                    <div class="col-xl-7">
                                        <div class="card compact-card">
                                            <div class="card-header d-flex align-items-center justify-content-between">
                                                <h5 class="mb-0">Modules</h5>
                                                <input type="search" class="form-control form-control-sm" id="module_search" placeholder="Search modules" style="max-width: 220px;">
                                            </div>
                                            <div class="card-body" id="module_container" style="max-height: 540px; overflow:auto;"></div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let plans = [];
    let modules = [];
    let limits = [];
    let planModules = [];
    let selectedPlanId = 0;
    const knownLimits = [
        {key: "sales_invoice_monthly", label: "Sales invoices/month"},
        {key: "purchase_invoice_monthly", label: "Purchase invoices/month"},
        {key: "products_total", label: "Products total"},
        {key: "ledgers_total", label: "Ledgers/customers total"},
        {key: "users_total", label: "Users total"},
        {key: "whatsapp_monthly", label: "WhatsApp/month"},
        {key: "ai_import_monthly", label: "AI imports/month"}
    ];

    const apiHeaders = () => ({
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': '<?= Session::getCompanyId() ?>',
            'uid': '<?= Session::getAppUserId() ?>',
            'channel': 'WEB',
            'request-on': Date.now()
        });

    $(document).ready(function () {
        loadPlans();
        $(document).on("click", "#refresh_plans", loadPlans);
        $(document).on("click", "#seed_default_plans", seedDefaultPlans);
        $(document).on("click", "#seed_default_plans_all", seedDefaultPlansAllCompanies);
        $(document).on("click", "#add_new_plan", newPlan);
        $(document).on("click", ".plan-list-item", function () {
            selectPlan(parseInt($(this).data("id")));
        });
        $(document).on("click", "#save_plan_btn", savePlan);
        $(document).on("change", ".limit-input", function () {
            saveLimit($(this).data("key"), $(this).val());
        });
        $(document).on("change", ".module-toggle, .module-monthly, .module-yearly", function () {
            savePlanModule($(this).closest(".module-row"));
        });
        $(document).on("keyup", "#module_search", renderModules);
    });

    function seedDefaultPlans() {
        if (!confirm("Seed default plans, modules and limits for this company database? Existing rows will not be overwritten.")) {
            return;
        }
        let btn = $("#seed_default_plans");
        btn.addClass("disabled");
        $.ajax({
            url: "/api/billing/seed_default_plans",
            type: "POST",
            data: {OVERWRITE: 0},
            headers: apiHeaders(),
            success: function (resp) {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success(defaultSeedMessage(json));
                    loadPlans();
                } else {
                    toastr.error(json.MASSAGE || "Default seed failed");
                }
            },
            complete: function () {
                btn.removeClass("disabled");
            }
        });
    }

    function seedDefaultPlansAllCompanies() {
        if (!confirm("Seed default plans in every active company database? Existing rows will not be overwritten.")) {
            return;
        }
        let btn = $("#seed_default_plans_all");
        btn.addClass("disabled");
        $.ajax({
            url: "/api/billing/seed_default_plans_all_companies",
            type: "POST",
            data: {OVERWRITE: 0},
            headers: apiHeaders(),
            success: function (resp) {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Seeded " + (json.SEEDED || 0) + " company DB(s), skipped " + (json.SKIPPED || 0) + ", failed " + (json.FAILED || 0));
                    loadPlans();
                } else {
                    toastr.error(json.MASSAGE || "Company seed failed");
                }
            },
            complete: function () {
                btn.removeClass("disabled");
            }
        });
    }

    function defaultSeedMessage(json) {
        let plansCount = parseInt(json.PLANS_CREATED || 0);
        let modulesCount = parseInt(json.MODULES_CREATED || 0);
        let limitsCount = parseInt(json.LIMITS_CREATED || 0);
        let tablesCount = parseInt(json.TABLES_CREATED || 0);
        return "Created " + plansCount + " plans, " + modulesCount + " modules, " + limitsCount + " limits, " + tablesCount + " tables";
    }

    function loadPlans() {
        $.ajax({
            url: "/api/billing/plans",
            type: "GET",
            headers: apiHeaders(),
            success: function (resp) {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                if (json.MASSAGE === "BILLING_TABLES_NOT_READY") {
                    $("#billing_not_ready").removeClass("d-none");
                    return;
                }
                $("#billing_not_ready").addClass("d-none");
                plans = json.PLANS || [];
                modules = json.MODULES || [];
                limits = json.LIMITS || [];
                planModules = json.PLAN_MODULES || [];
                renderPlanList();
                if (selectedPlanId === 0 && plans.length > 0) {
                    selectPlan(parseInt(plans[0].ID));
                } else {
                    selectPlan(selectedPlanId);
                }
            }
        });
    }

    function renderPlanList() {
        $("#plan_list").empty();
        if (plans.length === 0) {
            $("#plan_list").html('<p class="text-muted mb-0">No plans found.</p>');
            return;
        }
        plans.forEach(plan => {
            $("#plan_list").append(`
                <div class="plan-list-item ${parseInt(plan.ID) === selectedPlanId ? 'active' : ''}" data-id="${plan.ID}">
                    <div class="d-flex align-items-center justify-content-between">
                        <strong>${escapeHtml(plan.NAME)}</strong>
                        <span class="badge ${parseInt(plan.IS_ACTIVE) === 1 ? 'bg-success' : 'bg-secondary'}">${parseInt(plan.IS_ACTIVE) === 1 ? 'Active' : 'Off'}</span>
                    </div>
                    <div class="text-muted small">${escapeHtml(plan.CODE)} | Rs. ${parseFloat(plan.MONTHLY_PRICE || 0).toFixed(0)}/mo</div>
                </div>
            `);
        });
    }

    function newPlan() {
        selectedPlanId = 0;
        $("#selected_plan_title").text("New plan");
        $("#plan_form")[0].reset();
        $("#PLAN_ID").val(0);
        $("#IS_PUBLIC").val(1);
        $("#IS_ACTIVE").val(1);
        $("#limit_container").html('<p class="text-muted mb-0">Save the plan before setting limits.</p>');
        $("#module_container").html('<p class="text-muted mb-0">Save the plan before setting modules.</p>');
        renderPlanList();
    }

    function selectPlan(planId) {
        let plan = plans.find(p => parseInt(p.ID) === planId);
        if (!plan) {
            return;
        }
        selectedPlanId = planId;
        $("#selected_plan_title").text(plan.NAME);
        $("#PLAN_ID").val(plan.ID);
        $("#CODE").val(plan.CODE);
        $("#NAME").val(plan.NAME);
        $("#DESCRIPTION").val(plan.DESCRIPTION);
        $("#MONTHLY_PRICE").val(plan.MONTHLY_PRICE);
        $("#YEARLY_PRICE").val(plan.YEARLY_PRICE);
        $("#TRIAL_DAYS").val(plan.TRIAL_DAYS);
        $("#DISPLAY_ORDER").val(plan.DISPLAY_ORDER);
        $("#IS_PUBLIC").val(plan.IS_PUBLIC);
        $("#IS_ACTIVE").val(plan.IS_ACTIVE);
        renderPlanList();
        renderLimits();
        renderLimitSummary();
        renderModules();
    }

    function renderLimits() {
        $("#limit_container").empty();
        knownLimits.forEach(item => {
            let row = limits.find(l => parseInt(l.PLAN_ID) === selectedPlanId && l.LIMIT_KEY === item.key);
            let value = row ? row.LIMIT_VALUE : 0;
            $("#limit_container").append(`
                <div class="limit-row">
                    <label class="form-label mb-1">${item.label}</label>
                    <div class="input-group">
                        <input type="number" class="form-control limit-input" data-key="${item.key}" value="${value}">
                        <span class="input-group-text">-1 = unlimited</span>
                    </div>
                </div>
            `);
        });
    }

    function renderLimitSummary() {
        let plan = plans.find(p => parseInt(p.ID) === selectedPlanId);
        if (!plan) {
            $("#limit_summary_container").html('<p class="text-muted mb-0">Select a plan to view limits.</p>');
            return;
        }

        let rows = knownLimits.map(item => {
            let row = limits.find(l => parseInt(l.PLAN_ID) === selectedPlanId && l.LIMIT_KEY === item.key);
            let value = row ? parseInt(row.LIMIT_VALUE || 0) : 0;
            let badgeClass = value < 0 ? "bg-success" : (value === 0 ? "bg-danger" : "bg-primary");
            let label = value < 0 ? "Unlimited" : value.toLocaleString("en-IN");
            return `
                <div class="col-xl-3 col-md-4 col-sm-6">
                    <div class="border rounded p-2 h-100">
                        <div class="text-muted small">${escapeHtml(item.label)}</div>
                        <span class="badge ${badgeClass}">${label}</span>
                    </div>
                </div>
            `;
        }).join("");

        $("#limit_summary_container").html(`
            <div class="row g-2">${rows}</div>
        `);
    }

    function renderModules() {
        let search = ($("#module_search").val() || "").toLowerCase();
        $("#module_container").empty();
        modules.filter(module => {
            return !search || (module.NAME || "").toLowerCase().includes(search) || String(module.CODE).includes(search);
        }).forEach(module => {
            let row = planModules.find(pm => parseInt(pm.PLAN_ID) === selectedPlanId && parseInt(pm.MODULE_CODE) === parseInt(module.CODE));
            let enabled = row && parseInt(row.IS_ENABLED) === 1;
            let monthly = row ? row.MONTHLY_PRICE : (module.MONTHLY || 0);
            let yearly = row ? row.YEARLY_PRICE : (module.YEARLY || 0);
            $("#module_container").append(`
                <div class="module-row" data-module-code="${module.CODE}">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="flex-fill">
                            <div class="fw-semibold">${escapeHtml(module.NAME)}</div>
                            <div class="text-muted small">Code ${module.CODE}</div>
                        </div>
                        <input type="number" step="0.01" class="form-control form-control-sm module-price module-monthly" value="${monthly}" title="Monthly">
                        <input type="number" step="0.01" class="form-control form-control-sm module-price module-yearly" value="${yearly}" title="Yearly">
                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                            <input type="checkbox" id="module_${module.CODE}" class="check module-toggle" ${enabled ? 'checked' : ''}>
                            <label for="module_${module.CODE}" class="checktoggle"></label>
                        </div>
                    </div>
                </div>
            `);
        });
    }

    function savePlan() {
        $.ajax({
            url: "/api/billing/save_plan",
            type: "POST",
            data: $("#plan_form").serialize(),
            headers: apiHeaders(),
            success: function (resp) {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                if (parseInt(json.SUCCESS) > 0) {
                    selectedPlanId = parseInt(json.SUCCESS);
                    toastr.success("Plan saved");
                    loadPlans();
                } else {
                    toastr.error(json.MASSAGE || "Plan save failed");
                }
            }
        });
    }

    function saveLimit(limitKey, value) {
        if (selectedPlanId <= 0) {
            return;
        }
        $.ajax({
            url: "/api/billing/save_limit",
            type: "POST",
            data: {PLAN_ID: selectedPlanId, LIMIT_KEY: limitKey, LIMIT_VALUE: value},
            headers: apiHeaders(),
            success: function (resp) {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Limit saved");
                    loadPlans();
                } else {
                    toastr.error(json.MASSAGE || "Limit save failed");
                }
            }
        });
    }

    function savePlanModule(row) {
        if (selectedPlanId <= 0) {
            return;
        }
        $.ajax({
            url: "/api/billing/save_plan_module",
            type: "POST",
            data: {
                PLAN_ID: selectedPlanId,
                MODULE_CODE: row.data("module-code"),
                IS_ENABLED: row.find(".module-toggle").is(":checked") ? 1 : 0,
                MONTHLY_PRICE: row.find(".module-monthly").val(),
                YEARLY_PRICE: row.find(".module-yearly").val()
            },
            headers: apiHeaders(),
            success: function (resp) {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Module saved");
                    loadPlans();
                } else {
                    toastr.error(json.MASSAGE || "Module save failed");
                }
            }
        });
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
