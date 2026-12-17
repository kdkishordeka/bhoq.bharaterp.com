<?php require view_path . "/global/head.php"; ?>

<style>
    .company-subscription-manager .company-list-item {
        border: 1px solid #e6e8ec;
        border-radius: 8px;
        padding: 12px;
        cursor: pointer;
        margin-bottom: 8px;
        background: #fff;
    }
    .company-subscription-manager .company-list-item.active {
        border-color: #5b6cff;
        background: #f6f7ff;
    }
    .company-subscription-manager .renewal-reminder-item {
        border-bottom: 1px solid #edf0f2;
        cursor: pointer;
        padding: 10px 0;
    }
    .company-subscription-manager .renewal-reminder-item:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }
    .company-subscription-manager .compact-card {
        border: 1px solid #e6e8ec;
        box-shadow: none;
    }
    .company-subscription-manager .module-row {
        border-bottom: 1px solid #edf0f2;
        padding: 12px 0;
    }
    .company-subscription-manager .module-row:last-child {
        border-bottom: 0;
    }
    .company-subscription-manager .company-meta {
        display: grid;
        grid-template-columns: repeat(4, minmax(120px, 1fr));
        gap: 10px;
    }
    .company-subscription-manager .meta-box {
        border: 1px solid #edf0f2;
        border-radius: 8px;
        padding: 10px;
        background: #fbfcfd;
    }
    .company-subscription-manager .module-field {
        max-width: 130px;
    }
    .company-subscription-manager .usage-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(150px, 1fr));
        gap: 12px;
    }
    .company-subscription-manager .usage-box {
        border: 1px solid #edf0f2;
        border-radius: 8px;
        padding: 12px;
        background: #fff;
    }
    @media (max-width: 1199px) {
        .company-subscription-manager .company-meta {
            grid-template-columns: repeat(2, minmax(120px, 1fr));
        }
        .company-subscription-manager .usage-grid {
            grid-template-columns: repeat(2, minmax(150px, 1fr));
        }
    }
    @media (max-width: 575px) {
        .company-subscription-manager .company-meta {
            grid-template-columns: 1fr;
        }
        .company-subscription-manager .usage-grid {
            grid-template-columns: 1fr;
        }
        .company-subscription-manager .module-field {
            max-width: none;
        }
    }
</style>

<div class="page-wrapper company-subscription-manager">
    <div class="content settings-content" style="padding: 0px;">
        <div class="page-header settings-pg-header" style="padding-top: 20px; padding-left: 20px; padding-right: 20px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Company Subscriptions</h4>
                    <h6>Assign plans, validity and module add-ons to companies</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a href="javascript:void(0);" id="refresh_companies" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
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
                            Billing tables are not ready in the selected company database. Run database migration for that company first.
                        </div>
                        <div class="alert alert-warning d-none" id="company_db_not_ready">
                            Selected company database is not ready yet.
                        </div>

                        <div class="row">
                            <div class="col-xl-3">
                                <div class="card compact-card">
                                    <div class="card-header d-flex align-items-center justify-content-between">
                                        <h5 class="mb-0">Renewal Reminders</h5>
                                        <button class="btn btn-outline-primary btn-sm" id="queue_billing_email_reminders" type="button">
                                            <i class="ti ti-mail me-1"></i>Queue Emails
                                        </button>
                                    </div>
                                    <div class="card-body" id="renewal_reminder_container">
                                        <p class="text-muted mb-0">Loading reminders...</p>
                                    </div>
                                </div>

                                <div class="card compact-card">
                                    <div class="card-header">
                                        <h5 class="mb-2">Companies</h5>
                                        <input type="search" class="form-control form-control-sm" id="company_search" placeholder="Search company">
                                    </div>
                                    <div class="card-body" id="company_list" style="max-height: 690px; overflow:auto;"></div>
                                </div>
                            </div>

                            <div class="col-xl-9">
                                <div class="card compact-card">
                                    <div class="card-header d-flex align-items-center justify-content-between">
                                        <h5 class="mb-0" id="selected_company_title">Select a company</h5>
                                        <button class="btn btn-primary btn-sm" id="save_subscription_btn" disabled>
                                            <i class="ti ti-device-floppy me-1"></i>Save Subscription
                                        </button>
                                    </div>
                                    <div class="card-body">
                                        <div class="company-meta mb-3" id="company_meta">
                                            <div class="meta-box">
                                                <div class="text-muted small">Plan</div>
                                                <div class="fw-semibold">-</div>
                                            </div>
                                            <div class="meta-box">
                                                <div class="text-muted small">Valid Till</div>
                                                <div class="fw-semibold">-</div>
                                            </div>
                                            <div class="meta-box">
                                                <div class="text-muted small">Licensed</div>
                                                <div class="fw-semibold">-</div>
                                            </div>
                                            <div class="meta-box">
                                                <div class="text-muted small">Database</div>
                                                <div class="fw-semibold">-</div>
                                            </div>
                                        </div>

                                        <form id="subscription_form">
                                            <input type="hidden" name="COMPANY_ID" id="COMPANY_ID" value="0">
                                            <input type="hidden" name="ID" id="SUBSCRIPTION_ID" value="0">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <label class="form-label">Plan</label>
                                                    <select class="form-select" name="PLAN_ID" id="PLAN_ID"></select>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Cycle</label>
                                                    <select class="form-select" name="BILLING_CYCLE" id="BILLING_CYCLE">
                                                        <option value="MONTHLY">Monthly</option>
                                                        <option value="QUARTERLY">Quarterly</option>
                                                        <option value="YEARLY">Yearly</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Status</label>
                                                    <select class="form-select" name="STATUS" id="STATUS">
                                                        <option value="ACTIVE">Active</option>
                                                        <option value="TRIAL">Trial</option>
                                                        <option value="PENDING_PAYMENT">Pending Payment</option>
                                                        <option value="SCHEDULED">Scheduled</option>
                                                        <option value="EXPIRED">Expired</option>
                                                        <option value="CANCELLED">Cancelled</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Starts On</label>
                                                    <input type="date" class="form-control" name="STARTS_ON" id="STARTS_ON">
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Ends On</label>
                                                    <input type="date" class="form-control" name="ENDS_ON" id="ENDS_ON">
                                                </div>
                                                <div class="col-md-1">
                                                    <label class="form-label">Amount</label>
                                                    <input type="number" step="0.01" class="form-control" name="AMOUNT" id="AMOUNT">
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <div class="card compact-card">
                                    <div class="card-header d-flex align-items-center justify-content-between">
                                        <h5 class="mb-0">Billing Invoices</h5>
                                        <span class="text-muted small">Manual payment tracking</span>
                                    </div>
                                    <div class="card-body" id="invoice_container">
                                        <p class="text-muted mb-0">Select a company to view invoices.</p>
                                    </div>
                                </div>

                                <div class="card compact-card">
                                    <div class="card-header d-flex align-items-center justify-content-between">
                                        <h5 class="mb-0">Usage Dashboard</h5>
                                        <span class="text-muted small" id="usage_period_label">Current month</span>
                                    </div>
                                    <div class="card-body">
                                        <div class="usage-grid" id="usage_container">
                                            <p class="text-muted mb-0">Select a company to view usage.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="card compact-card">
                                    <div class="card-header d-flex align-items-center justify-content-between">
                                        <h5 class="mb-0">Module Add-ons</h5>
                                        <input type="search" class="form-control form-control-sm" id="module_search" placeholder="Search modules" style="max-width: 220px;">
                                    </div>
                                    <div class="card-body" id="module_container">
                                        <p class="text-muted mb-0">Select a company to manage add-ons.</p>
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
    let companies = [];
    let plans = [];
    let modules = [];
    let moduleSubscriptions = [];
    let usage = {};
    let invoices = [];
    let payments = [];
    let renewalReminders = [];
    let selectedCompanyId = 0;
    let selectedCompany = {};

    const apiHeaders = () => ({
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': '<?= Session::getCompanyId() ?>',
            'uid': '<?= Session::getAppUserId() ?>',
            'channel': 'WEB',
            'request-on': Date.now()
        });

    $(document).ready(function () {
        loadCompanies();
        loadRenewalReminders();
        $(document).on("click", "#refresh_companies", function () {
            loadCompanies();
            loadRenewalReminders();
        });
        $(document).on("click", "#queue_billing_email_reminders", queueBillingEmailReminders);
        $(document).on("keyup", "#company_search", renderCompanyList);
        $(document).on("keyup", "#module_search", renderModules);
        $(document).on("click", ".company-list-item", function () {
            selectCompany(parseInt($(this).data("id")));
        });
        $(document).on("click", ".renewal-reminder-item", function () {
            selectCompany(parseInt($(this).data("id")));
        });
        $(document).on("click", "#save_subscription_btn", saveCompanySubscription);
        $(document).on("click", ".save-module-subscription", function () {
            saveModuleSubscription($(this).closest(".module-row"));
        });
        $(document).on("click", ".mark-invoice-paid", function () {
            markInvoicePaid(parseInt($(this).data("invoice-id")));
        });
        $(document).on("change", "#PLAN_ID, #BILLING_CYCLE", applyPlanAmount);
    });

    function loadCompanies() {
        $.ajax({
            url: "/api/billing/companies",
            type: "GET",
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                companies = json.RS || [];
                renderCompanyList();
                if (selectedCompanyId > 0) {
                    selectCompany(selectedCompanyId);
                }
            }
        });
    }

    function loadRenewalReminders() {
        $.ajax({
            url: "/api/billing/renewal_reminders",
            type: "GET",
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                renewalReminders = json.RS || [];
                renderRenewalReminders();
                renderCompanyList();
            },
            error: function () {
                $("#renewal_reminder_container").html('<p class="text-danger mb-0">Unable to load renewal reminders.</p>');
            }
        });
    }

    function queueBillingEmailReminders() {
        Swal.fire({
            icon: "question",
            title: "Queue billing emails?",
            text: "Trial, expiry, unpaid invoice, payment failed, and payment success reminders will be queued in System Email Outbox.",
            showCancelButton: true,
            confirmButtonText: "Queue Emails"
        }).then(result => {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: "/api/billing/queue_billing_email_reminders",
                type: "POST",
                data: {TYPE: "ALL"},
                headers: apiHeaders(),
                success: function (resp) {
                    let json = parseResponse(resp);
                    if (parseInt(json.SUCCESS || 0) > 0) {
                        toastr.success("Queued " + parseInt(json.QUEUED || 0) + " email reminder(s)");
                    } else {
                        toastr.error(json.MASSAGE || "Email queue failed");
                    }
                },
                error: function () {
                    toastr.error("Email queue failed");
                }
            });
        });
    }

    function renderRenewalReminders() {
        $("#renewal_reminder_container").empty();
        if (!renewalReminders || renewalReminders.length === 0) {
            $("#renewal_reminder_container").html('<p class="text-muted mb-0">No recent expired or upcoming renewals.</p>');
            return;
        }

        renewalReminders.slice(0, 8).forEach(item => {
            let status = String(item.REMINDER_STATUS || "DUE_SOON").toUpperCase();
            let badgeClass = status === "EXPIRED" ? "bg-danger" : (status === "DUE_TODAY" ? "bg-danger" : "bg-warning");
            let label = status === "EXPIRED" ? "Expired" : (status === "DUE_TODAY" ? "Today" : item.DAYS_LEFT + " day(s)");
            $("#renewal_reminder_container").append(`
                <div class="renewal-reminder-item" data-id="${item.ID}">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <strong>${escapeHtml(item.COMPANY_NAME || "Company " + item.ID)}</strong>
                        <span class="badge ${badgeClass}">${label}</span>
                    </div>
                    <div class="text-muted small">${escapeHtml(item.EMAIL || item.PHONE_NO || "-")}</div>
                    <div class="text-muted small">Valid: ${formatDate(item.VALID_TILL) || "-"}</div>
                </div>
            `);
        });
    }

    function renderCompanyList() {
        let search = ($("#company_search").val() || "").toLowerCase();
        let rows = companies.filter(company => {
            let haystack = [
                company.COMPANY_NAME,
                company.EMAIL,
                company.PHONE_NO,
                company.DATABASE_NAME
            ].join(" ").toLowerCase();
            return !search || haystack.includes(search);
        });

        $("#company_list").empty();
        if (rows.length === 0) {
            $("#company_list").html('<p class="text-muted mb-0">No companies found.</p>');
            return;
        }

        rows.forEach(company => {
            let isActive = parseInt(company.IS_ACTIVE || 0) === 1;
            let validTill = formatDate(company.VALID_TILL);
            let badges = `
                <span class="badge ${isActive ? 'bg-success' : 'bg-secondary'}">${isActive ? 'Active' : 'Off'}</span>
                ${renewalBadge(company)}
            `;
            $("#company_list").append(`
                <div class="company-list-item ${parseInt(company.ID) === selectedCompanyId ? 'active' : ''}" data-id="${company.ID}">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <strong>${escapeHtml(company.COMPANY_NAME || "Company " + company.ID)}</strong>
                        <div class="d-flex align-items-center gap-1 flex-wrap justify-content-end">${badges}</div>
                    </div>
                    <div class="text-muted small">${escapeHtml(company.EMAIL || company.PHONE_NO || "-")}</div>
                    <div class="text-muted small">Valid: ${validTill || "-"}</div>
                </div>
            `);
        });
    }

    function selectCompany(companyId) {
        selectedCompanyId = companyId;
        selectedCompany = companies.find(c => parseInt(c.ID) === companyId) || {};
        renderCompanyList();
        resetCompanyDetail();

        $.ajax({
            url: "/api/billing/company_subscription/" + companyId,
            type: "GET",
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                $("#billing_not_ready").toggleClass("d-none", json.MASSAGE !== "BILLING_TABLES_NOT_READY");
                $("#company_db_not_ready").toggleClass("d-none", json.MASSAGE !== "COMPANY_DATABASE_NOT_READY");
                if (json.MASSAGE !== "TXN_SUCCESS") {
                    $("#selected_company_title").text(selectedCompany.COMPANY_NAME || "Selected company");
                    renderCompanyMeta();
                    $("#invoice_container").html('<p class="text-muted mb-0">No invoice data available for this company.</p>');
                    $("#usage_container").html('<p class="text-muted mb-0">No usage data available for this company.</p>');
                    $("#module_container").html('<p class="text-muted mb-0">No subscription data available for this company.</p>');
                    return;
                }

                selectedCompany = json.COMPANY || selectedCompany;
                plans = json.PLANS || [];
                modules = json.MODULES || [];
                moduleSubscriptions = json.MODULE_SUBSCRIPTIONS || [];
                usage = json.USAGE || {};
                invoices = json.INVOICES || [];
                payments = json.PAYMENTS || [];
                $("#selected_company_title").text(selectedCompany.COMPANY_NAME || "Selected company");
                $("#save_subscription_btn").prop("disabled", false);
                renderCompanyMeta();
                renderPlanOptions();
                fillSubscription(json.SUBSCRIPTIONS || []);
                renderInvoices();
                renderUsage();
                renderModules();
            }
        });
    }

    function resetCompanyDetail() {
        $("#save_subscription_btn").prop("disabled", true);
        $("#COMPANY_ID").val(selectedCompanyId);
        $("#SUBSCRIPTION_ID").val(0);
        $("#PLAN_ID").empty();
        $("#BILLING_CYCLE").val("MONTHLY");
        $("#STATUS").val("ACTIVE");
        $("#STARTS_ON").val(formatInputDate(Date.now()));
        $("#ENDS_ON").val(formatInputDate(addDays(Date.now(), 30)));
        $("#AMOUNT").val(0);
        usage = {};
        invoices = [];
        payments = [];
        $("#invoice_container").html('<p class="text-muted mb-0">Loading invoices...</p>');
        $("#usage_container").html('<p class="text-muted mb-0">Loading usage...</p>');
        $("#module_container").html('<p class="text-muted mb-0">Loading modules...</p>');
    }

    function renderCompanyMeta() {
        let planName = "-";
        let plan = plans.find(p => parseInt(p.ID) === parseInt(selectedCompany.PLAN_ID || 0));
        if (plan) {
            planName = plan.NAME;
        } else if (selectedCompany.PLAN_ID) {
            planName = "Plan #" + selectedCompany.PLAN_ID;
        }

        $("#company_meta").html(`
            <div class="meta-box">
                <div class="text-muted small">Plan</div>
                <div class="fw-semibold">${escapeHtml(planName)}</div>
            </div>
            <div class="meta-box">
                <div class="text-muted small">Valid Till</div>
                <div class="fw-semibold">${formatDate(selectedCompany.VALID_TILL) || "-"}</div>
            </div>
            <div class="meta-box">
                <div class="text-muted small">Licensed</div>
                <div class="fw-semibold">${escapeHtml(selectedCompany.IS_LICENCED || "-")}</div>
            </div>
            <div class="meta-box">
                <div class="text-muted small">Database</div>
                <div class="fw-semibold">${escapeHtml(selectedCompany.DATABASE_NAME || "-")}</div>
            </div>
        `);
    }

    function renderPlanOptions() {
        $("#PLAN_ID").empty();
        if (plans.length === 0) {
            $("#PLAN_ID").append('<option value="">No plans found</option>');
            return;
        }
        plans.forEach(plan => {
            $("#PLAN_ID").append(`<option value="${plan.ID}">${escapeHtml(plan.NAME)} - Rs. ${parseFloat(plan.MONTHLY_PRICE || 0).toFixed(0)}/mo</option>`);
        });
    }

    function fillSubscription(subscriptions) {
        let active = subscriptions.find(s => s.STATUS === "ACTIVE")
                || subscriptions.find(s => s.STATUS === "TRIAL")
                || subscriptions.find(s => s.STATUS === "PENDING_PAYMENT")
                || subscriptions.find(s => s.STATUS === "SCHEDULED")
                || subscriptions[0]
                || {};
        $("#COMPANY_ID").val(selectedCompanyId);
        $("#SUBSCRIPTION_ID").val(active.ID || 0);
        $("#PLAN_ID").val(active.PLAN_ID || selectedCompany.PLAN_ID || (plans[0] ? plans[0].ID : ""));
        $("#BILLING_CYCLE").val(active.BILLING_CYCLE || "MONTHLY");
        $("#STATUS").val(active.STATUS || "ACTIVE");
        $("#STARTS_ON").val(formatInputDate(active.STARTS_ON || Date.now()));
        $("#ENDS_ON").val(formatInputDate(active.ENDS_ON || selectedCompany.VALID_TILL || addDays(Date.now(), 30)));
        $("#AMOUNT").val(active.AMOUNT || 0);
        if (!active.ID) {
            applyPlanAmount();
        }
    }

    function applyPlanAmount() {
        let plan = plans.find(p => parseInt(p.ID) === parseInt($("#PLAN_ID").val() || 0));
        if (!plan) {
            return;
        }
        let cycle = $("#BILLING_CYCLE").val();
        let amount = cycle === "YEARLY" ? plan.YEARLY_PRICE : plan.MONTHLY_PRICE;
        if (cycle === "QUARTERLY") {
            amount = parseFloat(plan.MONTHLY_PRICE || 0) * 3;
        }
        $("#AMOUNT").val(parseFloat(amount || 0).toFixed(2));
    }

    function renderUsage() {
        let keys = Object.keys(usage || {});
        $("#usage_container").empty();
        if (keys.length === 0) {
            $("#usage_container").html('<p class="text-muted mb-0">No usage found.</p>');
            return;
        }

        keys.forEach(key => {
            let item = usage[key] || {};
            let used = parseInt(item.used || 0);
            let limit = parseInt(item.limit || 0);
            let percent = parseInt(item.percent || 0);
            let barClass = percent >= 90 ? "bg-danger" : (percent >= 70 ? "bg-warning" : "bg-success");
            let width = limit < 0 ? 0 : percent;
            $("#usage_container").append(`
                <div class="usage-box">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <div class="fw-semibold">${escapeHtml(item.label || key)}</div>
                        <span class="badge ${barClass}">${limit < 0 ? "Open" : percent + "%"}</span>
                    </div>
                    <div class="text-muted small mb-2">${formatNumber(used)} / ${formatLimit(limit)}</div>
                    <div class="progress" style="height: 7px;">
                        <div class="progress-bar ${barClass}" style="width: ${width}%"></div>
                    </div>
                </div>
            `);
        });
    }

    function renderInvoices() {
        $("#invoice_container").empty();
        if (!invoices || invoices.length === 0) {
            $("#invoice_container").html('<p class="text-muted mb-0">No billing invoices yet. Saving a paid plan subscription will create one.</p>');
            return;
        }

        let rows = invoices.map(invoice => {
            let total = parseFloat(invoice.TOTAL_AMOUNT || 0);
            let paid = parseFloat(invoice.PAID_AMOUNT || 0);
            let due = Math.max(0, total - paid);
            let status = String(invoice.STATUS || "UNPAID").toUpperCase();
            let badge = status === "PAID" ? "bg-success" : (status === "PARTIAL" ? "bg-warning" : "bg-danger");
            let action = due > 0 ? `<button class="btn btn-outline-success btn-sm mark-invoice-paid" data-invoice-id="${invoice.ID}" type="button"><i class="ti ti-cash me-1"></i>Mark Paid</button>` : '<span class="text-success small">Paid</span>';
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
                    <td class="text-end">${action}</td>
                </tr>
            `;
        }).join("");

        $("#invoice_container").html(`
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
                    <tbody>${rows}</tbody>
                </table>
            </div>
        `);
    }

    function renderModules() {
        let search = ($("#module_search").val() || "").toLowerCase();
        let rows = modules.filter(module => {
            return !search || (module.NAME || "").toLowerCase().includes(search) || String(module.CODE).includes(search);
        });

        $("#module_container").empty();
        if (rows.length === 0) {
            $("#module_container").html('<p class="text-muted mb-0">No modules found.</p>');
            return;
        }

        rows.forEach(module => {
            let sub = moduleSubscriptions.find(item => parseInt(item.MODULE_CODE) === parseInt(module.CODE)) || {};
            let enabled = parseInt(sub.IS_ACTIVE || 0) === 1 && (sub.STATUS || "ACTIVE") === "ACTIVE";
            $("#module_container").append(`
                <div class="module-row" data-module-code="${module.CODE}">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="flex-fill" style="min-width: 180px;">
                            <div class="fw-semibold">${escapeHtml(module.NAME)}</div>
                            <div class="text-muted small">Code ${module.CODE}</div>
                        </div>
                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                            <input type="checkbox" id="module_${module.CODE}" class="check module-enabled" ${enabled ? 'checked' : ''}>
                            <label for="module_${module.CODE}" class="checktoggle"></label>
                        </div>
                        <select class="form-select form-select-sm module-field module-cycle">
                            <option value="MONTHLY" ${(sub.BILLING_CYCLE || "MONTHLY") === "MONTHLY" ? 'selected' : ''}>Monthly</option>
                            <option value="QUARTERLY" ${sub.BILLING_CYCLE === "QUARTERLY" ? 'selected' : ''}>Quarterly</option>
                            <option value="YEARLY" ${sub.BILLING_CYCLE === "YEARLY" ? 'selected' : ''}>Yearly</option>
                        </select>
                        <select class="form-select form-select-sm module-field module-status">
                            <option value="ACTIVE" ${(sub.STATUS || "ACTIVE") === "ACTIVE" ? 'selected' : ''}>Active</option>
                            <option value="TRIAL" ${sub.STATUS === "TRIAL" ? 'selected' : ''}>Trial</option>
                            <option value="EXPIRED" ${sub.STATUS === "EXPIRED" ? 'selected' : ''}>Expired</option>
                            <option value="CANCELLED" ${sub.STATUS === "CANCELLED" ? 'selected' : ''}>Cancelled</option>
                        </select>
                        <input type="date" class="form-control form-control-sm module-field module-starts" value="${formatInputDate(sub.STARTS_ON || Date.now())}">
                        <input type="date" class="form-control form-control-sm module-field module-ends" value="${formatInputDate(sub.ENDS_ON || selectedCompany.VALID_TILL || addDays(Date.now(), 30))}">
                        <input type="number" step="0.01" class="form-control form-control-sm module-field module-amount" value="${parseFloat(sub.AMOUNT || module.MONTHLY || 0).toFixed(2)}">
                        <button class="btn btn-outline-primary btn-sm save-module-subscription" type="button">
                            <i class="ti ti-device-floppy me-1"></i>Save
                        </button>
                    </div>
                </div>
            `);
        });
    }

    function saveCompanySubscription() {
        if (selectedCompanyId <= 0) {
            return;
        }

        $.ajax({
            url: "/api/billing/save_company_subscription",
            type: "POST",
            data: $("#subscription_form").serialize(),
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Subscription saved");
                    loadCompanies();
                    loadRenewalReminders();
                    selectCompany(selectedCompanyId);
                } else {
                    toastr.error(json.MASSAGE || "Subscription save failed");
                }
            }
        });
    }

    function saveModuleSubscription(row) {
        if (selectedCompanyId <= 0) {
            return;
        }

        $.ajax({
            url: "/api/billing/save_company_module_subscription",
            type: "POST",
            data: {
                COMPANY_ID: selectedCompanyId,
                MODULE_CODE: row.data("module-code"),
                IS_ENABLED: row.find(".module-enabled").is(":checked") ? 1 : 0,
                BILLING_CYCLE: row.find(".module-cycle").val(),
                STATUS: row.find(".module-status").val(),
                STARTS_ON: row.find(".module-starts").val(),
                ENDS_ON: row.find(".module-ends").val(),
                AMOUNT: row.find(".module-amount").val()
            },
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Module subscription saved");
                    selectCompany(selectedCompanyId);
                } else {
                    toastr.error(json.MASSAGE || "Module subscription save failed");
                }
            }
        });
    }

    function markInvoicePaid(invoiceId) {
        let invoice = invoices.find(item => parseInt(item.ID) === invoiceId);
        if (!invoice) {
            return;
        }

        let total = parseFloat(invoice.TOTAL_AMOUNT || 0);
        let paid = parseFloat(invoice.PAID_AMOUNT || 0);
        let due = Math.max(0, total - paid);
        if (due <= 0) {
            toastr.info("Invoice is already paid");
            return;
        }

        Swal.fire({
            icon: "question",
            title: "Mark invoice paid?",
            html: `
                <div class="text-start">
                    <p class="mb-2">This will record a manual payment of Rs. ${due.toFixed(2)} and activate the related subscription.</p>
                    <label class="form-label">Payment reference</label>
                    <input type="text" class="form-control" id="manual_payment_reference" placeholder="Bank UTR / UPI ref / receipt no">
                    <label class="form-label mt-2">Note</label>
                    <textarea class="form-control" id="manual_payment_note" rows="2" placeholder="Optional admin note"></textarea>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: "Mark Paid",
            preConfirm: () => ({
                    reference: ($("#manual_payment_reference").val() || "").trim(),
                    note: ($("#manual_payment_note").val() || "").trim()
                })
        }).then(result => {
            if (!result.isConfirmed) {
                return;
            }

            let manualInfo = result.value || {};
            $.ajax({
                url: "/api/billing/save_billing_payment",
                type: "POST",
                data: {
                    COMPANY_ID: selectedCompanyId,
                    BILLING_INVOICE_ID: invoiceId,
                    AMOUNT: due,
                    GATEWAY: "MANUAL",
                    GATEWAY_ORDER_ID: manualInfo.reference || "",
                    STATUS: "PAID",
                    RAW_RESPONSE: JSON.stringify({
                        source: "ADMIN_RECONCILIATION",
                        reference: manualInfo.reference || "",
                        note: manualInfo.note || ""
                    })
                },
                headers: apiHeaders(),
                success: function (resp) {
                    let json = parseResponse(resp);
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success(parseInt(json.SUBSCRIPTION_ACTIVATED || 0) > 0 ? "Payment recorded and subscription activated" : "Payment recorded");
                        selectCompany(selectedCompanyId);
                    } else {
                        toastr.error(json.MASSAGE || "Payment save failed");
                    }
                }
            });
        });
    }

    function parseResponse(resp) {
        return typeof resp === "string" ? JSON.parse(resp) : resp;
    }

    function addDays(value, days) {
        return parseInt(value, 10) + (days * 24 * 60 * 60 * 1000);
    }

    function formatInputDate(value) {
        let millis = parseInt(value || 0, 10);
        if (!millis) {
            return "";
        }
        let date = new Date(millis);
        let month = String(date.getMonth() + 1).padStart(2, "0");
        let day = String(date.getDate()).padStart(2, "0");
        return date.getFullYear() + "-" + month + "-" + day;
    }

    function formatDate(value) {
        let input = formatInputDate(value);
        if (!input) {
            return "";
        }
        let parts = input.split("-");
        return parts[2] + "-" + parts[1] + "-" + parts[0];
    }

    function renewalBadge(company) {
        let validTill = parseInt(company.VALID_TILL || 0, 10);
        if (!validTill) {
            return "";
        }

        let day = 24 * 60 * 60 * 1000;
        let now = Date.now();
        if (validTill < now) {
            return '<span class="badge bg-danger">Expired</span>';
        }

        let daysLeft = Math.max(0, Math.ceil((validTill - now) / day));
        if (daysLeft > 7) {
            return "";
        }
        if (daysLeft === 0) {
            return '<span class="badge bg-danger">Today</span>';
        }
        return `<span class="badge bg-warning">${daysLeft} day(s)</span>`;
    }

    function formatLimit(value) {
        value = parseInt(value || 0);
        if (value < 0) {
            return "Unlimited";
        }
        return formatNumber(value);
    }

    function formatMoney(value) {
        return "Rs. " + parseFloat(value || 0).toFixed(2);
    }

    function formatNumber(value) {
        return new Intl.NumberFormat("en-IN").format(parseInt(value || 0));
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
