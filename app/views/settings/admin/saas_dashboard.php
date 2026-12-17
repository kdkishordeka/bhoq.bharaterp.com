<?php require view_path . "/global/head.php"; ?>

<style>
    .saas-dashboard .compact-card {
        border: 1px solid #e6e8ec;
        box-shadow: none;
    }
    .saas-dashboard .metric-box {
        border: 1px solid #e6e8ec;
        border-radius: 8px;
        background: #fff;
        padding: 16px;
        height: 100%;
    }
    .saas-dashboard .metric-value {
        font-size: 24px;
        font-weight: 800;
        margin: 4px 0 0;
    }
</style>

<div class="page-wrapper saas-dashboard">
    <div class="content settings-content" style="padding: 0px;">
        <div class="page-header settings-pg-header" style="padding-top: 20px; padding-left: 20px; padding-right: 20px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>SaaS Dashboard</h4>
                    <h6>Subscription revenue, renewals, unpaid invoices and upgrade requests</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a href="javascript:void(0);" id="refresh_dashboard" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-outline-primary" id="rollover_usage_btn"><i class="ti ti-refresh-dot me-1"></i>Rollover Usage</a>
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
                        <div class="row g-3 mb-3" id="metric_container">
                            <div class="col-12">
                                <div class="alert alert-info mb-0">Loading SaaS dashboard...</div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-xl-4">
                                <div class="card compact-card">
                                    <div class="card-header d-flex align-items-center justify-content-between">
                                        <h5 class="mb-0">Expiring Soon</h5>
                                        <span class="text-muted small">Next 7 days</span>
                                    </div>
                                    <div class="card-body" id="expiring_container"></div>
                                </div>
                            </div>
                            <div class="col-xl-4">
                                <div class="card compact-card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Pending Upgrade Requests</h5>
                                    </div>
                                    <div class="card-body" id="requests_container"></div>
                                </div>
                            </div>
                            <div class="col-xl-4">
                                <div class="card compact-card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Unpaid Invoices</h5>
                                    </div>
                                    <div class="card-body" id="invoices_container"></div>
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
    const apiHeaders = () => ({
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': '<?= Session::getCompanyId() ?>',
            'uid': '<?= Session::getAppUserId() ?>',
            'channel': 'WEB',
            'request-on': Date.now()
        });

    $(document).ready(function () {
        loadSaasDashboard();
        $(document).on("click", "#refresh_dashboard", loadSaasDashboard);
        $(document).on("click", "#rollover_usage_btn", rolloverUsageCounters);
    });

    function rolloverUsageCounters() {
        if (!confirm("Create current-month usage counters for all active companies and archive usage older than 24 months?")) {
            return;
        }
        let btn = $("#rollover_usage_btn");
        btn.addClass("disabled");
        $.ajax({
            url: "/api/billing/rollover_usage_counters_all_companies",
            type: "POST",
            data: {
                MONTH: new Date().getMonth() + 1,
                YEAR: new Date().getFullYear(),
                RESET_CURRENT: 0,
                ARCHIVE_OLDER_THAN_MONTHS: 24
            },
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS || 0) > 0) {
                    toastr.success("Usage rollover done. Created " + (json.CREATED || 0) + ", archived " + (json.ARCHIVED || 0));
                    loadSaasDashboard();
                } else {
                    toastr.error(json.MASSAGE || "Usage rollover failed");
                }
            },
            error: function () {
                toastr.error("Usage rollover failed");
            },
            complete: function () {
                btn.removeClass("disabled");
            }
        });
    }

    function loadSaasDashboard() {
        $.ajax({
            url: "/api/billing/saas_dashboard",
            type: "GET",
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS || 0) <= 0) {
                    $("#metric_container").html('<div class="col-12"><div class="alert alert-danger mb-0">' + escapeHtml(json.MASSAGE || "Unable to load dashboard") + '</div></div>');
                    return;
                }
                renderMetrics(json.SUMMARY || {});
                renderExpiring(json.EXPIRING || []);
                renderRequests(json.PENDING_REQUESTS || []);
                renderInvoices(json.UNPAID_INVOICES || []);
            },
            error: function () {
                $("#metric_container").html('<div class="col-12"><div class="alert alert-danger mb-0">Unable to load dashboard.</div></div>');
            }
        });
    }

    function renderMetrics(summary) {
        let metrics = [
            ["MRR", formatMoney(summary.MRR || 0), "Monthly recurring revenue"],
            ["Paid This Month", formatMoney(summary.PAID_THIS_MONTH || 0), "Collected payments"],
            ["Total Companies", formatNumber(summary.TOTAL_COMPANIES || 0), "Active companies"],
            ["Paid", formatNumber(summary.PAID_COMPANIES || 0), "Active paid subscriptions"],
            ["Free", formatNumber(summary.FREE_COMPANIES || 0), "Free/no active plan"],
            ["Trial", formatNumber(summary.TRIAL_COMPANIES || 0), "Trial subscriptions"],
            ["Expired", formatNumber(summary.EXPIRED_COMPANIES || 0), "Expired companies"],
            ["Expiring", formatNumber(summary.EXPIRING_7_DAYS || 0), "Next 7 days"],
            ["Pending", formatNumber(summary.PENDING_REQUESTS || 0), "Upgrade requests"],
            ["Unpaid", formatNumber(summary.UNPAID_INVOICES || 0), "Invoices due"]
        ];

        $("#metric_container").html(metrics.map(item => `
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="metric-box">
                    <div class="text-muted small">${escapeHtml(item[0])}</div>
                    <div class="metric-value">${item[1]}</div>
                    <div class="text-muted small">${escapeHtml(item[2])}</div>
                </div>
            </div>
        `).join(""));
    }

    function renderExpiring(rows) {
        if (rows.length === 0) {
            $("#expiring_container").html('<p class="text-muted mb-0">No companies expiring in the next 7 days.</p>');
            return;
        }
        $("#expiring_container").html(rows.map(row => `
            <div class="border-bottom py-2">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <strong>${escapeHtml(row.COMPANY_NAME || "Company " + row.ID)}</strong>
                    <span class="badge bg-warning">${formatNumber(row.DAYS_LEFT || 0)} day(s)</span>
                </div>
                <div class="text-muted small">${escapeHtml(row.EMAIL || row.PHONE_NO || "-")}</div>
                <div class="text-muted small">Valid till ${formatDate(row.VALID_TILL)}</div>
            </div>
        `).join(""));
    }

    function renderRequests(rows) {
        if (rows.length === 0) {
            $("#requests_container").html('<p class="text-muted mb-0">No pending upgrade requests.</p>');
            return;
        }
        $("#requests_container").html(rows.map(row => `
            <div class="border-bottom py-2">
                <strong>${escapeHtml(row.COMPANY_NAME || "-")}</strong>
                <div class="text-muted small">${escapeHtml(row.PLAN_NAME || "Plan " + row.PLAN_ID)} | ${escapeHtml(row.BILLING_CYCLE || "MONTHLY")}</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span>${formatMoney(row.REQUESTED_AMOUNT || 0)}</span>
                    <a class="btn btn-outline-primary btn-sm" href="/setting/company_subscriptions">Review</a>
                </div>
            </div>
        `).join(""));
    }

    function renderInvoices(rows) {
        if (rows.length === 0) {
            $("#invoices_container").html('<p class="text-muted mb-0">No unpaid invoices.</p>');
            return;
        }
        $("#invoices_container").html(rows.map(row => {
            let due = Math.max(0, parseFloat(row.TOTAL_AMOUNT || 0) - parseFloat(row.PAID_AMOUNT || 0));
            return `
                <div class="border-bottom py-2">
                    <strong>${escapeHtml(row.COMPANY_NAME || "-")}</strong>
                    <div class="text-muted small">${escapeHtml(row.INVOICE_NO || "-")} | ${formatDate(row.INVOICE_DATE)}</div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span>${formatMoney(due)}</span>
                        <span class="badge bg-danger">${escapeHtml(row.STATUS || "UNPAID")}</span>
                    </div>
                </div>
            `;
        }).join(""));
    }

    function parseResponse(resp) {
        return typeof resp === "string" ? JSON.parse(resp) : resp;
    }

    function formatMoney(value) {
        return "Rs. " + parseFloat(value || 0).toFixed(2);
    }

    function formatNumber(value) {
        return new Intl.NumberFormat("en-IN").format(parseInt(value || 0));
    }

    function formatDate(value) {
        let millis = parseInt(value || 0);
        if (!millis) {
            return "-";
        }
        let date = new Date(millis);
        let day = String(date.getDate()).padStart(2, "0");
        let month = String(date.getMonth() + 1).padStart(2, "0");
        return day + "-" + month + "-" + date.getFullYear();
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
