<?php require view_path . "/global/head.php"; ?>

<style>
    .billing-gateway .compact-card {
        border: 1px solid #e6e8ec;
        box-shadow: none;
    }
    .billing-gateway .status-box {
        border: 1px solid #edf0f2;
        border-radius: 8px;
        padding: 12px;
        background: #fbfcfd;
    }
</style>

<div class="page-wrapper billing-gateway">
    <div class="content settings-content" style="padding: 0px;">
        <div class="page-header settings-pg-header" style="padding-top: 20px; padding-left: 20px; padding-right: 20px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Billing Gateway</h4>
                    <h6>Platform Razorpay settings for SaaS subscription payments</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a href="javascript:void(0);" id="refresh_gateway" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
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
                        <div class="row">
                            <div class="col-xl-8">
                                <div class="card compact-card">
                                    <div class="card-header d-flex align-items-center justify-content-between">
                                        <h5 class="mb-0">Razorpay</h5>
                                        <span class="badge bg-light text-dark" id="gateway_status">Loading</span>
                                    </div>
                                    <div class="card-body">
                                        <form id="gateway_form">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <label class="form-label">Mode</label>
                                                    <select class="form-select" name="MODE" id="MODE">
                                                        <option value="TEST">Test</option>
                                                        <option value="LIVE">Live</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-9">
                                                    <label class="form-label">Key ID</label>
                                                    <input type="text" class="form-control" name="KEY_ID" id="KEY_ID" placeholder="rzp_test_xxxxx">
                                                </div>
                                                <div class="col-md-6 mt-3">
                                                    <label class="form-label">Key Secret</label>
                                                    <input type="password" class="form-control" name="KEY_SECRET" id="KEY_SECRET" placeholder="Leave blank to keep existing">
                                                </div>
                                                <div class="col-md-6 mt-3">
                                                    <label class="form-label">Webhook Secret</label>
                                                    <input type="password" class="form-control" name="WEBHOOK_SECRET" id="WEBHOOK_SECRET" placeholder="Leave blank to keep existing">
                                                </div>
                                                <div class="col-md-12 mt-3">
                                                    <label class="form-label">Webhook URL</label>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control" id="WEBHOOK_URL" readonly>
                                                        <button class="btn btn-outline-secondary" id="copy_webhook_url_btn" type="button">
                                                            <i class="ti ti-copy me-1"></i>Copy
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="col-md-4 mt-3">
                                                    <label class="form-label">Invoice Prefix</label>
                                                    <input type="text" class="form-control" name="INVOICE_PREFIX" id="INVOICE_PREFIX" placeholder="INV">
                                                </div>
                                                <div class="col-md-8 mt-3">
                                                    <label class="form-label">Next Invoice No</label>
                                                    <input type="text" class="form-control" id="NEXT_INVOICE_NO" readonly>
                                                </div>
                                                <div class="col-md-4 mt-3">
                                                    <label class="form-label">Tax Label</label>
                                                    <input type="text" class="form-control" name="TAX_LABEL" id="TAX_LABEL" placeholder="GST">
                                                </div>
                                                <div class="col-md-4 mt-3">
                                                    <label class="form-label">Tax Rate %</label>
                                                    <input type="number" step="0.01" min="0" max="100" class="form-control" name="TAX_RATE" id="TAX_RATE" placeholder="18">
                                                </div>
                                                <div class="col-md-4 mt-3">
                                                    <label class="form-label">Supplier GSTIN</label>
                                                    <input type="text" class="form-control" name="SUPPLIER_GSTIN" id="SUPPLIER_GSTIN" placeholder="GSTIN">
                                                </div>
                                                <div class="col-md-12 mt-3">
                                                    <label class="form-label">Supplier Legal Name</label>
                                                    <input type="text" class="form-control" name="SUPPLIER_NAME" id="SUPPLIER_NAME" placeholder="Your company legal name">
                                                </div>
                                                <div class="col-md-12 mt-3">
                                                    <label class="form-label">Supplier Billing Address</label>
                                                    <textarea class="form-control" name="SUPPLIER_ADDRESS" id="SUPPLIER_ADDRESS" rows="2" placeholder="Address printed on SaaS invoices"></textarea>
                                                </div>
                                                <div class="col-md-12 mt-4">
                                                    <hr>
                                                    <h6 class="mb-0">CRM Webhook</h6>
                                                </div>
                                                <div class="col-md-3 mt-3">
                                                    <label class="form-label">Enabled</label>
                                                    <select class="form-select" name="CRM_WEBHOOK_ENABLED" id="CRM_WEBHOOK_ENABLED">
                                                        <option value="0">No</option>
                                                        <option value="1">Yes</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-9 mt-3">
                                                    <label class="form-label">CRM Webhook URL</label>
                                                    <input type="url" class="form-control" name="CRM_WEBHOOK_URL" id="CRM_WEBHOOK_URL" placeholder="https://crm.example.com/webhooks/billing">
                                                </div>
                                                <div class="col-md-12 mt-3">
                                                    <label class="form-label">CRM Webhook Secret</label>
                                                    <input type="password" class="form-control" name="CRM_WEBHOOK_SECRET" id="CRM_WEBHOOK_SECRET" placeholder="Leave blank to keep existing">
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                    <div class="card-footer d-flex align-items-center justify-content-end gap-2">
                                        <button class="btn btn-outline-primary" id="test_gateway_btn" type="button">
                                            <i class="ti ti-plug-connected me-1"></i>Test Connection
                                        </button>
                                        <button class="btn btn-primary" id="save_gateway_btn" type="button">
                                            <i class="ti ti-device-floppy me-1"></i>Save Gateway
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-4">
                                <div class="card compact-card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Status</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="status-box mb-2">
                                            <div class="text-muted small">Key Secret</div>
                                            <div class="fw-semibold" id="key_secret_status">-</div>
                                        </div>
                                        <div class="status-box mb-2">
                                            <div class="text-muted small">Webhook Secret</div>
                                            <div class="fw-semibold" id="webhook_secret_status">-</div>
                                        </div>
                                        <div class="status-box mb-2">
                                            <div class="text-muted small">CRM Webhook</div>
                                            <div class="fw-semibold" id="crm_webhook_status">-</div>
                                        </div>
                                        <div class="status-box">
                                            <div class="text-muted small">Used By</div>
                                            <div class="fw-semibold">/billing/upgrade Pay Now</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card compact-card">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <h5 class="mb-0">Webhook Log</h5>
                                <span class="text-muted small">Latest Razorpay and CRM events</span>
                            </div>
                            <div class="card-body" id="webhook_log_container">
                                <p class="text-muted mb-0">Loading webhook logs...</p>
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
        loadGateway();
        loadWebhookLogs();
        $(document).on("click", "#refresh_gateway", function () {
            loadGateway();
            loadWebhookLogs();
        });
        $(document).on("click", "#save_gateway_btn", saveGateway);
        $(document).on("click", "#test_gateway_btn", testGateway);
        $(document).on("click", "#copy_webhook_url_btn", copyWebhookUrl);
    });

    function loadGateway() {
        $.ajax({
            url: "/api/billing/get_platform_razorpay_config",
            type: "GET",
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS || 0) <= 0) {
                    $("#gateway_status").removeClass().addClass("badge bg-danger").text(json.MASSAGE || "Not ready");
                    return;
                }

                let cfg = json.RS || {};
                $("#MODE").val(cfg.MODE || "TEST");
                $("#KEY_ID").val(cfg.KEY_ID || "");
                $("#KEY_SECRET").val("");
                $("#WEBHOOK_SECRET").val("");
                $("#WEBHOOK_URL").val((window.location.origin || "") + (cfg.WEBHOOK_URL || "/api/billing/razorpay_webhook"));
                $("#INVOICE_PREFIX").val(cfg.INVOICE_PREFIX || "INV");
                $("#NEXT_INVOICE_NO").val(cfg.NEXT_INVOICE_NO || "INV-" + new Date().getFullYear() + "-0001");
                $("#TAX_LABEL").val(cfg.TAX_LABEL || "GST");
                $("#TAX_RATE").val(parseFloat(cfg.TAX_RATE || 0).toFixed(2));
                $("#SUPPLIER_NAME").val(cfg.SUPPLIER_NAME || "");
                $("#SUPPLIER_GSTIN").val(cfg.SUPPLIER_GSTIN || "");
                $("#SUPPLIER_ADDRESS").val(cfg.SUPPLIER_ADDRESS || "");
                $("#CRM_WEBHOOK_ENABLED").val(String(parseInt(cfg.CRM_WEBHOOK_ENABLED || 0) > 0 ? 1 : 0));
                $("#CRM_WEBHOOK_URL").val(cfg.CRM_WEBHOOK_URL || "");
                $("#CRM_WEBHOOK_SECRET").val("");
                $("#key_secret_status").text(parseInt(cfg.HAS_KEY_SECRET || 0) > 0 ? "Saved" : "Missing");
                $("#webhook_secret_status").text(parseInt(cfg.HAS_WEBHOOK_SECRET || 0) > 0 ? "Saved" : "Missing");
                $("#crm_webhook_status").text(parseInt(cfg.CRM_WEBHOOK_ENABLED || 0) > 0 ? (cfg.CRM_WEBHOOK_URL ? "Enabled" : "URL missing") : "Disabled");
                $("#gateway_status")
                        .removeClass()
                        .addClass(parseInt(cfg.READY || 0) > 0 ? "badge bg-success" : "badge bg-warning")
                        .text(parseInt(cfg.READY || 0) > 0 ? "Ready" : "Missing keys");
            },
            error: function () {
                $("#gateway_status").removeClass().addClass("badge bg-danger").text("API error");
            }
        });
    }

    function saveGateway() {
        $.ajax({
            url: "/api/billing/save_platform_razorpay_config",
            type: "POST",
            data: $("#gateway_form").serialize(),
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS || 0) > 0) {
                    toastr.success("Billing gateway saved");
                    loadGateway();
                    loadWebhookLogs();
                } else {
                    toastr.error(json.MASSAGE || "Gateway save failed");
                }
            },
            error: function () {
                toastr.error("Gateway save failed");
            }
        });
    }

    function testGateway() {
        $.ajax({
            url: "/api/billing/test_platform_razorpay_connection",
            type: "POST",
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS || 0) > 0) {
                    toastr.success("Razorpay connection verified");
                } else {
                    let rs = json.RS || {};
                    toastr.error(rs.MESSAGE || json.MASSAGE || "Razorpay connection failed");
                }
            },
            error: function () {
                toastr.error("Razorpay connection failed");
            }
        });
    }

    function copyWebhookUrl() {
        let value = $("#WEBHOOK_URL").val();
        if (!value) {
            return;
        }
        if (navigator.clipboard) {
            navigator.clipboard.writeText(value).then(function () {
                toastr.success("Webhook URL copied");
            });
            return;
        }
        $("#WEBHOOK_URL").trigger("select");
        document.execCommand("copy");
        toastr.success("Webhook URL copied");
    }

    function loadWebhookLogs() {
        $.ajax({
            url: "/api/billing/payment_webhook_events?limit=25",
            type: "GET",
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS || 0) <= 0) {
                    $("#webhook_log_container").html('<p class="text-muted mb-0">Webhook log is not ready yet.</p>');
                    return;
                }
                renderWebhookLogs(json.RS || []);
            },
            error: function () {
                $("#webhook_log_container").html('<p class="text-danger mb-0">Unable to load webhook logs.</p>');
            }
        });
    }

    function renderWebhookLogs(rows) {
        if (!rows || rows.length === 0) {
            $("#webhook_log_container").html('<p class="text-muted mb-0">No webhook callbacks received yet.</p>');
            return;
        }

        let html = rows.map(row => {
            let status = String(row.PROCESS_STATUS || "PENDING").toUpperCase();
            let badge = status === "PROCESSED" ? "bg-success" : (status === "FAILED" ? "bg-danger" : (status === "IGNORED" ? "bg-secondary" : "bg-warning"));
            return `
                <tr>
                    <td>
                        <div class="fw-semibold">${escapeHtml(row.PROVIDER || "-")}</div>
                        <div class="text-muted small">${escapeHtml(row.EVENT_ID || "-")}</div>
                    </td>
                    <td>
                        <div class="fw-semibold">${escapeHtml(row.EVENT_NAME || "-")}</div>
                        <div class="text-muted small">${formatDateTime(row.RECEIVED_ON)}</div>
                    </td>
                    <td>
                        <div>${escapeHtml(row.PROVIDER_ORDER_ID || row.PROVIDER_LINK_ID || "-")}</div>
                        <div class="text-muted small">${escapeHtml(row.PROVIDER_PAYMENT_ID || "-")}</div>
                    </td>
                    <td>
                        <div>Company #${parseInt(row.COMPANY_ID || 0) || "-"}</div>
                        <div class="text-muted small">Invoice #${parseInt(row.BILLING_INVOICE_ID || 0) || "-"}</div>
                    </td>
                    <td><span class="badge ${badge}">${status}</span></td>
                    <td>${escapeHtml(row.MESSAGE || "-")}</td>
                </tr>
            `;
        }).join("");

        $("#webhook_log_container").html(`
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Provider</th>
                            <th>Event</th>
                            <th>Gateway IDs</th>
                            <th>Mapping</th>
                            <th>Status</th>
                            <th>Message</th>
                        </tr>
                    </thead>
                    <tbody>${html}</tbody>
                </table>
            </div>
        `);
    }

    function escapeHtml(value) {
        return String(value || "")
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
    }

    function formatDateTime(value) {
        let n = parseInt(value || 0);
        if (!n) {
            return "-";
        }
        return new Date(n).toLocaleString();
    }

    function parseResponse(resp) {
        return typeof resp === "string" ? JSON.parse(resp) : resp;
    }
</script>
