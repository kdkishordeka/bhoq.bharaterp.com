<?php require view_path . "/global/head.php"; ?>

<style>
    .system-email .compact-card {
        border: 1px solid #e6e8ec;
        box-shadow: none;
    }
    .system-email .status-box {
        border: 1px solid #edf0f2;
        border-radius: 8px;
        padding: 12px;
        background: #fbfcfd;
    }
</style>

<div class="page-wrapper system-email">
    <div class="content settings-content" style="padding: 0px;">
        <div class="page-header settings-pg-header" style="padding-top: 20px; padding-left: 20px; padding-right: 20px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>System Email</h4>
                    <h6>Central Hostinger SMTP setup for platform emails</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a href="javascript:void(0);" id="refresh_system_email" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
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
                                        <h5 class="mb-0">SMTP Configuration</h5>
                                        <span class="badge bg-light text-dark" id="system_email_status">Loading</span>
                                    </div>
                                    <div class="card-body">
                                        <form id="system_email_form">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <label class="form-label">SMTP Host</label>
                                                    <input type="text" class="form-control" name="SMTP_HOST" id="SMTP_HOST" placeholder="smtp.hostinger.com">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Port</label>
                                                    <input type="number" class="form-control" name="SMTP_PORT" id="SMTP_PORT" placeholder="465">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Encryption</label>
                                                    <select class="form-select" name="SMTP_ENCRYPTION" id="SMTP_ENCRYPTION">
                                                        <option value="SSL">SSL</option>
                                                        <option value="TLS">TLS</option>
                                                        <option value="NONE">None</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6 mt-3">
                                                    <label class="form-label">SMTP Username</label>
                                                    <input type="text" class="form-control" name="SMTP_USERNAME" id="SMTP_USERNAME" placeholder="mail@yourdomain.com">
                                                </div>
                                                <div class="col-md-6 mt-3">
                                                    <label class="form-label">SMTP Password</label>
                                                    <input type="password" class="form-control" name="SMTP_PASSWORD" id="SMTP_PASSWORD" placeholder="Leave blank to keep existing">
                                                </div>
                                                <div class="col-md-6 mt-3">
                                                    <label class="form-label">From Email</label>
                                                    <input type="email" class="form-control" name="FROM_EMAIL" id="FROM_EMAIL" placeholder="mail@yourdomain.com">
                                                </div>
                                                <div class="col-md-6 mt-3">
                                                    <label class="form-label">From Name</label>
                                                    <input type="text" class="form-control" name="FROM_NAME" id="FROM_NAME" placeholder="Your App Name">
                                                </div>
                                                <div class="col-md-12 mt-3">
                                                    <label class="form-label">Reply To</label>
                                                    <input type="email" class="form-control" name="REPLY_TO" id="REPLY_TO" placeholder="support@yourdomain.com">
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                    <div class="card-footer d-flex align-items-center justify-content-end gap-2">
                                        <button class="btn btn-outline-primary" id="test_system_email_btn" type="button">
                                            <i class="ti ti-plug-connected me-1"></i>Test Connection
                                        </button>
                                        <button class="btn btn-primary" id="save_system_email_btn" type="button">
                                            <i class="ti ti-device-floppy me-1"></i>Save Email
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
                                            <div class="text-muted small">SMTP Password</div>
                                            <div class="fw-semibold" id="smtp_password_status">-</div>
                                        </div>
                                        <div class="status-box mb-2">
                                            <div class="text-muted small">Used By</div>
                                            <div class="fw-semibold">Billing reminders and platform notifications</div>
                                        </div>
                                        <div class="status-box">
                                            <label class="form-label">Send Test Email</label>
                                            <div class="input-group">
                                                <input type="email" class="form-control" id="TEST_TO_EMAIL" placeholder="you@domain.com">
                                                <button class="btn btn-outline-primary" id="send_test_email_btn" type="button">
                                                    <i class="ti ti-send"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card compact-card">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <h5 class="mb-0">System Email Outbox</h5>
                                <button class="btn btn-outline-primary btn-sm" id="send_queued_email_btn" type="button">
                                    <i class="ti ti-send me-1"></i>Send Queued
                                </button>
                            </div>
                            <div class="card-body" id="system_email_outbox">
                                <p class="text-muted mb-0">Loading outbox...</p>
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
        loadSystemEmail();
        loadSystemOutbox();
        $(document).on("click", "#refresh_system_email", function () {
            loadSystemEmail();
            loadSystemOutbox();
        });
        $(document).on("click", "#save_system_email_btn", saveSystemEmail);
        $(document).on("click", "#test_system_email_btn", testSystemEmail);
        $(document).on("click", "#send_test_email_btn", sendTestEmail);
        $(document).on("click", "#send_queued_email_btn", sendQueuedEmails);
    });

    function loadSystemEmail() {
        $.ajax({
            url: "/api/system_email/config",
            type: "GET",
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS || 0) < 0) {
                    $("#system_email_status").removeClass().addClass("badge bg-danger").text("Unauthorized");
                    return;
                }
                let rs = json.RS || {};
                $("#SMTP_HOST").val(rs.SMTP_HOST || "");
                $("#SMTP_PORT").val(rs.SMTP_PORT || rs.DEFAULT_SMTP_PORT || "465");
                $("#SMTP_ENCRYPTION").val(rs.SMTP_ENCRYPTION || rs.DEFAULT_SMTP_ENCRYPTION || "SSL");
                $("#SMTP_USERNAME").val(rs.SMTP_USERNAME || "");
                $("#SMTP_PASSWORD").val("");
                $("#FROM_EMAIL").val(rs.FROM_EMAIL || "");
                $("#FROM_NAME").val(rs.FROM_NAME || "");
                $("#REPLY_TO").val(rs.REPLY_TO || "");
                $("#smtp_password_status").text(parseInt(rs.HAS_SMTP_PASSWORD || 0) > 0 ? "Saved" : "Missing");
                $("#system_email_status")
                        .removeClass()
                        .addClass(parseInt(rs.READY || 0) > 0 ? "badge bg-success" : "badge bg-warning")
                        .text(parseInt(rs.READY || 0) > 0 ? "Ready" : "Setup Required");
            }
        });
    }

    function saveSystemEmail() {
        $.ajax({
            url: "/api/system_email/save_config",
            type: "POST",
            data: $("#system_email_form").serialize(),
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS || 0) > 0) {
                    toastr.success("System email saved");
                    loadSystemEmail();
                } else {
                    toastr.error(json.MASSAGE || "Save failed");
                }
            }
        });
    }

    function testSystemEmail() {
        $.ajax({
            url: "/api/system_email/test_connection",
            type: "POST",
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS || 0) > 0) {
                    toastr.success("SMTP connection verified");
                } else {
                    toastr.error(json.MASSAGE || "SMTP test failed");
                }
            },
            error: function () {
                toastr.error("SMTP test failed");
            }
        });
    }

    function sendTestEmail() {
        $.ajax({
            url: "/api/system_email/send_test_email",
            type: "POST",
            data: {TO_EMAIL: $("#TEST_TO_EMAIL").val()},
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS || 0) > 0) {
                    toastr.success("Test email sent");
                } else {
                    toastr.error(json.MASSAGE || "Test email failed");
                }
            }
        });
    }

    function sendQueuedEmails() {
        $.ajax({
            url: "/api/system_email/send_queued",
            type: "POST",
            data: {LIMIT: 10},
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                if (parseInt(json.SUCCESS || 0) > 0) {
                    toastr.success("Queued emails sent");
                } else {
                    toastr.warning(json.MASSAGE || "Some emails failed");
                }
                loadSystemOutbox();
            },
            error: function () {
                toastr.error("Email send failed");
            }
        });
    }

    function loadSystemOutbox() {
        $.ajax({
            url: "/api/system_email/outbox",
            type: "GET",
            headers: apiHeaders(),
            success: function (resp) {
                let json = parseResponse(resp);
                renderOutbox(json.RS || []);
            },
            error: function () {
                $("#system_email_outbox").html('<p class="text-danger mb-0">Unable to load outbox.</p>');
            }
        });
    }

    function renderOutbox(rows) {
        if (!rows || rows.length === 0) {
            $("#system_email_outbox").html('<p class="text-muted mb-0">No system emails queued yet.</p>');
            return;
        }

        let html = rows.map(row => {
            let status = String(row.SEND_STATUS || "QUEUED").toUpperCase();
            let badge = status === "SENT" ? "bg-success" : (status === "FAILED" ? "bg-danger" : "bg-warning");
            return `
                <tr>
                    <td>
                        <div class="fw-semibold">${escapeHtml(row.SUBJECT || "")}</div>
                        <div class="text-muted small">${escapeHtml(row.TO_EMAILS || "")}</div>
                    </td>
                    <td>${escapeHtml(row.RELATED_TYPE || "")}</td>
                    <td><span class="badge ${badge}">${status}</span></td>
                    <td>${formatDateTime(row.QUEUED_ON)}</td>
                    <td>${formatDateTime(row.SENT_ON)}</td>
                    <td class="text-danger small">${escapeHtml(row.LAST_ERROR || "")}</td>
                </tr>
            `;
        }).join("");

        $("#system_email_outbox").html(`
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Email</th>
                            <th>Related</th>
                            <th>Status</th>
                            <th>Queued</th>
                            <th>Sent</th>
                            <th>Error</th>
                        </tr>
                    </thead>
                    <tbody>${html}</tbody>
                </table>
            </div>
        `);
    }

    function parseResponse(resp) {
        return typeof resp === "string" ? JSON.parse(resp) : resp;
    }

    function formatDateTime(value) {
        let seconds = parseInt(value || 0, 10);
        if (!seconds) {
            return "-";
        }
        let date = new Date(seconds * 1000);
        return date.toLocaleString("en-IN");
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
