<?php
$whatsappEnabled = OpenMarketing::isModuleEnabled(Config::getDatabase());
require view_path . "/global/head.php";
?>

<div class="page-wrapper">
    <div class="content settings-content" style="padding: 0px;">
        <div class="page-header settings-pg-header" style="padding-top: 20px; padding-left: 20px; padding-right: 20px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Connect WhatsApp</h4>
                    <h6>Pair your company WhatsApp by scanning a QR code</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a id="refresh_whatsapp_integration_btn" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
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
                    <?php if (!$whatsappEnabled): ?>
                        <div class="flex-fill p-3">
                            <div class="alert alert-warning mb-0">
                                OpenMarketing is disabled. Enable WhatsApp in <a href="/setting/modules" class="alert-link">Modules</a> to connect.
                            </div>
                        </div>
                    <?php else: ?>
                    <div class="card flex-fill mb-0" style="border-radius: 0px;">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <h4 class="mb-1">WhatsApp connection</h4>
                                <p class="mb-0 text-muted">Connect one WhatsApp account for this company.</p>
                            </div>
                            <span class="badge bg-light text-dark" id="openmarketing_connection_status">Checking...</span>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-light border mb-4">
                                <div class="d-flex align-items-start gap-2">
                                    <i class="ti ti-info-circle fs-20 text-primary"></i>
                                    <div>
                                        <strong>Quick setup</strong>
                                        <p class="mb-0 text-muted">Start pairing, then scan the QR code from WhatsApp on your phone.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-4">
                                <div class="col-xl-5">
                                    <div class="border rounded p-4 h-100">
                                        <span class="badge bg-light text-dark mb-3">STEP 1</span>
                                        <h5 class="mb-2">Start pairing</h5>
                                        <p class="text-muted mb-4">Create or check the WhatsApp session for this company.</p>
                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                                            <span class="small text-muted">Session status</span>
                                            <span class="badge bg-light text-dark" id="openmarketing_session_status">Checking...</span>
                                        </div>
                                        <button type="button" class="btn btn-primary w-100" id="openmarketing_scan_qr_btn">
                                            <i class="ti ti-qrcode me-1"></i> Scan QR Code
                                        </button>
                                        <p class="small text-muted mt-3 mb-0" id="openmarketing_session_message">Checking session status. A missing session will be created automatically.</p>
                                    </div>
                                </div>
                                <div class="col-xl-7">
                                    <div class="border rounded p-4 h-100 text-center">
                                        <span class="badge bg-light text-dark mb-3">STEP 2</span>
                                        <h5 class="mb-2">Scan with WhatsApp</h5>
                                        <p class="text-muted mb-3">On your phone, open WhatsApp → Linked devices → Link a device.</p>
                                        <div id="openmarketing_qr_panel" class="d-none">
                                            <div class="alert alert-warning text-start mb-3">
                                                <strong>QR code ready</strong><br>
                                                Keep this page open while scanning.
                                            </div>
                                            <div id="openmarketing_qr_code" class="openmarketing-qr-code d-inline-flex align-items-center justify-content-center p-3 bg-white border rounded"></div>
                                            <div class="mt-3">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" id="refresh_openmarketing_qr_btn">
                                                    <i class="ti ti-refresh me-1"></i> Refresh QR Code
                                                </button>
                                            </div>
                                        </div>
                                        <div id="openmarketing_qr_empty_state" class="text-muted py-4">
                                            <i class="ti ti-qrcode openmarketing-qr-empty-icon d-block mb-2"></i>
                                            <span>The QR code will appear here.</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php require view_path . "/global/company_footer.php"; ?>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<?php if ($whatsappEnabled): ?>
<script>
    const whatsappIntegrationHeaders = () => ({
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    });

    const parseWhatsappIntegrationResponse = (response) => {
        if (typeof response === "string") {
            return JSON.parse(response);
        }
        return response;
    };

    const setWhatsappConnectionStatus = (status) => {
        const normalized = (status || "NOT_INSTALLED").toUpperCase();
        const badge = $("#openmarketing_connection_status");
        const className = normalized === "CONNECTED" ? "bg-success" : (normalized === "ERROR" ? "bg-danger" : (normalized === "INSTALLED" ? "bg-info" : "bg-secondary"));
        badge.removeClass("bg-success bg-danger bg-info bg-secondary bg-light text-dark").addClass(className).text(normalized.replace(/_/g, " "));
    };

    let hasLiveWhatsappConnectionStatus = false;

    const setWhatsappLiveConnectionStatus = (summary) => {
        let status;
        if (summary.CONNECTED === true) {
            status = "CONNECTED";
        } else if (summary.EXISTS === false) {
            status = "NOT_INSTALLED";
        } else if (summary.EXISTS === true || summary.PAIRING === true || summary.HAS_QR) {
            status = "INSTALLED";
        } else {
            return;
        }
        hasLiveWhatsappConnectionStatus = true;
        setWhatsappConnectionStatus(status);
    };

    const renderOpenMarketingQr = (summary) => {
        const panel = $("#openmarketing_qr_panel");
        const target = $("#openmarketing_qr_code");
        const emptyState = $("#openmarketing_qr_empty_state");
        target.empty();
        if (!summary || !summary.HAS_QR) {
            panel.addClass("d-none");
            emptyState.removeClass("d-none");
            return;
        }
        if (summary.QR_IMAGE) {
            $("<img>", {
                src: summary.QR_IMAGE,
                alt: "OpenMarketing WhatsApp pairing QR code"
            }).appendTo(target);
        } else if (summary.QR_HTML) {
            target.html(summary.QR_HTML);
        }
        if (target.children().length > 0) {
            panel.removeClass("d-none");
            emptyState.addClass("d-none");
        } else {
            panel.addClass("d-none");
            emptyState.removeClass("d-none");
        }
    };

    const setWhatsappSessionStatus = (summary, fallbackStatus = "ERROR") => {
        const badge = $("#openmarketing_session_status");
        const message = summary && summary.MESSAGE ? summary.MESSAGE : "OpenMarketing session status unavailable";
        const status = summary && summary.CONNECTED === true ? "CONNECTED" : (summary && summary.PAIRING === true ? "PAIRING REQUIRED" : (summary && summary.EXISTS === false ? "NOT CREATED" : (summary && summary.STATUS ? String(summary.STATUS).toUpperCase() : fallbackStatus)));
        const className = status === "CONNECTED" ? "bg-success" : (status === "PAIRING REQUIRED" ? "bg-warning text-dark" : (status === "NOT CREATED" ? "bg-secondary" : "bg-danger"));
        badge.removeClass("bg-success bg-danger bg-warning bg-secondary bg-light text-dark").addClass(className).text(status.replace(/_/g, " "));
        renderOpenMarketingQr(summary);
        $("#openmarketing_session_message").text(summary && summary.HAS_QR ? message + " QR pairing is required in OpenMarketing." : message);
    };

    let openmarketingSessionCreateAttempted = false;

    const createWhatsappOpenMarketingSession = () => {
        if (openmarketingSessionCreateAttempted) {
            return;
        }
        openmarketingSessionCreateAttempted = true;
        $("#openmarketing_session_status").removeClass("bg-light text-dark").addClass("bg-info").text("CREATING...");
        $("#openmarketing_session_message").text("Creating the OpenMarketing compatibility session...");
        $.ajax({
            url: "/api/integrations/openmarketing_create_session",
            type: "POST",
            headers: whatsappIntegrationHeaders(),
            success: (response) => {
                const json = parseWhatsappIntegrationResponse(response);
                const summary = json.RS || {};
                if (parseInt(json.SUCCESS) > 0) {
                    setWhatsappLiveConnectionStatus(summary);
                    setWhatsappSessionStatus(summary, "CREATED");
                } else {
                    setWhatsappSessionStatus(summary, "ERROR");
                    toastr.error(summary.MESSAGE || json.MASSAGE || "Unable to create OpenMarketing session");
                }
            },
            error: () => {
                setWhatsappSessionStatus({MESSAGE: "Unable to create OpenMarketing session"}, "ERROR");
                toastr.error("Unable to create OpenMarketing session");
            }
        });
    };

    const loadWhatsappOpenMarketingSession = () => {
        $.ajax({
            url: "/api/integrations/openmarketing_session_status",
            type: "GET",
            headers: whatsappIntegrationHeaders(),
            success: (response) => {
                const json = parseWhatsappIntegrationResponse(response);
                const summary = json.RS || {};
                const sessionLoaded = parseInt(json.SUCCESS) > 0;
                if (summary.HTTP_STATUS === 404 || (sessionLoaded && summary.EXISTS === false)) {
                    const missingSession = {...summary, EXISTS: false};
                    setWhatsappLiveConnectionStatus(missingSession);
                    setWhatsappSessionStatus(missingSession, "NOT CREATED");
                    createWhatsappOpenMarketingSession();
                } else if (sessionLoaded) {
                    setWhatsappLiveConnectionStatus(summary);
                    setWhatsappSessionStatus(summary, "READY");
                } else {
                    setWhatsappSessionStatus(summary, "ERROR");
                    if (summary.HTTP_STATUS === 401 || summary.HTTP_STATUS === 403) {
                        toastr.error(summary.MESSAGE || "Unable to access the WhatsApp session");
                    }
                }
            },
            error: () => setWhatsappSessionStatus({MESSAGE: "Unable to check OpenMarketing session status"}, "ERROR")
        });
    };

    const loadWhatsappConnectionStatus = () => {
        $.ajax({
            url: "/api/integrations/lists",
            type: "GET",
            headers: whatsappIntegrationHeaders(),
            success: (response) => {
                const json = parseWhatsappIntegrationResponse(response);
                if (parseInt(json.SUCCESS) > 0 && !hasLiveWhatsappConnectionStatus) {
                    const connector = (json.RS || []).find((item) => item.CODE === "OPENMARKETING");
                    setWhatsappConnectionStatus(connector ? connector.CONNECTION_STATUS : "NOT_INSTALLED");
                }
            }
        });
    };

    $(document).ready(() => {
        loadWhatsappConnectionStatus();
        loadWhatsappOpenMarketingSession();
        $("#refresh_whatsapp_integration_btn").on("click", (event) => {
            event.preventDefault();
            loadWhatsappConnectionStatus();
            openmarketingSessionCreateAttempted = false;
            loadWhatsappOpenMarketingSession();
        });
        const requestOpenMarketingQr = () => {
            openmarketingSessionCreateAttempted = false;
            createWhatsappOpenMarketingSession();
        };
        $("#openmarketing_scan_qr_btn, #refresh_openmarketing_qr_btn").on("click", requestOpenMarketingQr);
    });
</script>

<style>
    .openmarketing-qr-empty-icon { font-size: 48px; opacity: .35; }
    .openmarketing-qr-code table.qr { border-collapse: collapse; }
    .openmarketing-qr-code table.qr td { width: 5px; height: 5px; padding: 0; font-size: 0; }
    .openmarketing-qr-code table.qr td.on { background: #000; }
    .openmarketing-qr-code table.qr td.off { background: #fff; }
    .openmarketing-qr-code img { max-width: 280px; width: 100%; height: auto; image-rendering: pixelated; }
</style>
<?php endif; ?>
