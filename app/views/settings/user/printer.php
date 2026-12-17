<?php require view_path . "/global/head.php"; ?>
<style>
    .printer-settings-page .card-header { border-bottom: 1px solid #e8edf3; }
    .printer-settings-page .setup-step {
        display: flex;
        align-items: center;
        gap: .65rem;
        min-height: 48px;
        padding: .65rem .8rem;
        border: 1px solid #e9eef5;
        border-radius: .6rem;
        background: #fbfcfe;
    }
    .printer-settings-page .setup-step-number {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        flex: 0 0 28px;
        border-radius: 50%;
        background: #eaf2ff;
        color: #2563eb;
        font-weight: 700;
        font-size: 13px;
    }
    .printer-settings-page .form-label { margin-bottom: .4rem; }
    .printer-settings-page .form-text { line-height: 1.4; }
    .printer-settings-page .printer-action-bar { background: #fbfcfe; border-radius: .6rem; }
    .printer-settings-page .printer-action-bar .btn { white-space: nowrap; }
    @media (max-width: 767.98px) {
        .printer-settings-page .printer-action-bar { align-items: stretch !important; flex-direction: column; }
        .printer-settings-page .printer-action-bar > div { flex-wrap: wrap; }
        .printer-settings-page .printer-action-bar .btn { flex: 1 1 auto; }
    }
</style>
<div class="page-wrapper printer-settings-page">
    <div class="content settings-content" style="padding: 0px;">
        <div class="page-header settings-pg-header" style="padding-top: 20px; padding-left: 20px; padding-right: 20px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Printer Setup</h4>
                    <h6>Choose how this terminal prints receipts and kitchen tickets</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" onclick="location.reload();"><i class="ti ti-refresh"></i></a>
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

                    <div class="card flex-fill mb-0 w-75 p-3" style="border-radius: 0px; overflow-y: auto;">
                        
                        <!-- Local Terminal / Station Printer Configuration -->
                        <div class="card border mb-4">
                            <div class="card-header bg-light d-flex align-items-center justify-content-between">
                                <div>
                                    <h5 class="mb-0"><i class="ti ti-device-desktop me-2 text-primary"></i>Set up this terminal</h5>
                                    <small class="text-muted">These settings apply only to this computer, tablet, or phone.</small>
                                </div>
                                <span id="client-os-badge" class="badge bg-dark fs-12">Detecting Device...</span>
                            </div>
                            <div class="card-body">
                                <div class="row g-2 mb-4">
                                    <div class="col-md-4">
                                        <div class="setup-step">
                                            <span class="setup-step-number">1</span>
                                            <div><strong class="d-block">Choose connection</strong><small class="text-muted">Select how the printer is connected.</small></div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="setup-step">
                                            <span class="setup-step-number">2</span>
                                            <div><strong class="d-block">Save settings</strong><small class="text-muted">Keep the choice on this terminal.</small></div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="setup-step">
                                            <span class="setup-step-number">3</span>
                                            <div><strong class="d-block">Test print</strong><small class="text-muted">Confirm the printer is ready.</small></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Default Printer Auto-Pair Live Status Banner -->
                                <div class="p-3 mb-3 rounded-2 d-flex flex-wrap align-items-center justify-content-between border gap-2" id="default-printer-status-bar" style="background: #f8fafc;">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="badge bg-secondary p-2 fs-12" id="default-printer-indicator">
                                            <i class="ti ti-loader animate-spin me-1"></i>Checking...
                                        </span>
                                        <div>
                                            <div class="fs-14 fw-bold text-dark" id="default-printer-label">Default Printer: Checking auto-pair status...</div>
                                            <small class="text-muted" id="default-printer-subtext">Automatic pairing on document ready (zero clicks needed)</small>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-refresh-autopair" title="Re-scan and pair default hardware printer">
                                            <i class="ti ti-refresh me-1"></i>Auto-Pair Now
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" id="btn-forget-default-printer" title="Clear saved default printer" style="display:none;">
                                            <i class="ti ti-x me-1"></i>Forget Default
                                        </button>
                                    </div>
                                </div>

                                <form id="terminal-printer-form">
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Connection method</label>
                                            <select class="form-select" id="terminal-interface">
                                                <option value="auto">Automatic (recommended)</option>
                                                <option value="local_agent">Windows printer — silent printing</option>
                                                <option value="usb">USB thermal printer — direct</option>
                                                <option value="bluetooth">Bluetooth Low Energy (BLE) printer</option>
                                                <option value="bluetooth_classic">Bluetooth Classic (SPP) printer</option>
                                                <option value="network">Network / LAN thermal printer</option>
                                                <option value="browser">Browser print dialog</option>
                                            </select>
                                            <div class="form-text" id="interface-help-text">The system will use an authorized printer and fall back to the browser dialog when needed.</div>
                                        </div>

                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Paper roll width</label>
                                            <select class="form-select" id="terminal-paper-width">
                                                <option value="80mm">80mm / 3 Inch (48 Columns - Standard POS)</option>
                                                <option value="58mm">58mm / 2 Inch (32 Columns - Mobile / Portable)</option>
                                            </select>
                                        </div>

                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Copies per print</label>
                                            <input type="number" class="form-control" id="terminal-copies" min="1" max="5" value="1">
                                        </div>

                                        <!-- Network Specific Configuration (Shown when network selected) -->
                                        <div class="col-md-6 network-fields" style="display: none;">
                                            <label class="form-label fw-bold">Printer IP Address</label>
                                            <input type="text" class="form-control" id="terminal-ip" placeholder="e.g. 192.168.1.200">
                                        </div>

                                        <!-- Windows spooler / local agent configuration -->
                                        <div class="col-md-6 local-agent-fields" style="display: none;">
                                            <label class="form-label fw-bold">Windows Printer Name</label>
                                            <input type="text" class="form-control" id="terminal-windows-printer" placeholder="Exact Windows printer name; blank = default printer">
                                            <div class="form-text">Use the name shown in Windows Settings &gt; Printers &amp; scanners.</div>
                                        </div>

                                        <div class="col-md-6 local-agent-fields" style="display: none;">
                                            <label class="form-label fw-bold">Dulon Print Agent URL</label>
                                            <input type="text" class="form-control" id="terminal-agent-url" value="http://127.0.0.1:8182" placeholder="http://127.0.0.1:8182">
                                            <div class="form-text">The local agent must be running on this PC.</div>
                                        </div>

                                        <div class="col-md-6 network-fields" style="display: none;">
                                            <label class="form-label fw-bold">Printer Port</label>
                                            <input type="number" class="form-control" id="terminal-port" value="9100">
                                        </div>

                                        <!-- Options -->
                                        <div class="col-md-12">
                                            <div class="d-flex flex-wrap gap-4 mt-2">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="terminal-cut" checked>
                                                    <label class="form-check-label" for="terminal-cut">Auto Cut Paper (GS V)</label>
                                                </div>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="terminal-upi" checked>
                                                    <label class="form-check-label" for="terminal-upi">Print Dynamic UPI QR Code</label>
                                                </div>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="terminal-autoprint" checked>
                                                    <label class="form-check-label" for="terminal-autoprint">Auto-Print On Checkout Complete</label>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Authenticated RMS print queue worker -->
                                        <div class="col-md-12 pt-3 border-top">
                                            <div class="d-flex flex-wrap align-items-end gap-3">
                                                <div class="form-check form-switch mb-2">
                                                    <input class="form-check-input" type="checkbox" id="terminal-queue-worker">
                                                    <label class="form-check-label fw-bold" for="terminal-queue-worker">Run RMS print queue while this page is open</label>
                                                </div>
                                                <div>
                                                    <label class="form-label mb-1 small">Station (blank = all)</label>
                                                    <input type="text" class="form-control form-control-sm" id="terminal-print-station" maxlength="32" placeholder="KITCHEN">
                                                </div>
                                                <div>
                                                    <label class="form-label mb-1 small">Poll seconds</label>
                                                    <input type="number" class="form-control form-control-sm" id="terminal-worker-interval" min="2" max="60" value="5" style="width:90px;">
                                                </div>
                                                <div>
                                                    <label class="form-label mb-1 small">Terminal ID</label>
                                                    <input type="text" class="form-control form-control-sm" id="terminal-worker-id" maxlength="120" style="min-width:180px;">
                                                </div>
                                                <div class="small text-muted mb-2" id="terminal-worker-status">Queue worker stopped</div>
                                            </div>
                                            <div class="form-text">Claims only jobs assigned to this terminal or unassigned jobs. Keep this page open on the print terminal while the worker is enabled.</div>
                                        </div>

                                        <div class="col-md-12 pt-3 border-top d-flex gap-2 justify-content-between align-items-center printer-action-bar">
                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-outline-success" id="btn-check-connection">
                                                    <i class="ti ti-plug-connected me-1"></i>Check Connection
                                                </button>
                                                <button type="button" class="btn btn-outline-primary" id="btn-test-print">
                                                    <i class="ti ti-printer me-1"></i>Test Print Slip
                                                </button>
                                                <button type="button" class="btn btn-outline-warning" id="btn-test-kot">
                                                    <i class="ti ti-receipt me-1"></i>Test KOT Print
                                                </button>
                                                <button type="button" class="btn btn-outline-info" id="btn-reconnect-usb" style="display:none;">
                                                    <i class="ti ti-usb me-1"></i>Connect USB / OTG Printer
                                                </button>
                                                <button type="button" class="btn btn-outline-primary" id="btn-reconnect-bt" style="display:none;">
                                                    <i class="ti ti-bluetooth me-1"></i>Connect BLE Printer
                                                </button>
                                                <button type="button" class="btn btn-outline-primary" id="btn-reconnect-bt-classic" style="display:none;">
                                                    <i class="ti ti-bluetooth me-1"></i>Connect Classic Printer
                                                </button>
                                            </div>
                                            <button type="button" class="btn btn-success" id="btn-save-terminal">
                                                <i class="ti ti-device-floppy me-1"></i>Save Terminal Settings
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Central / Shared / Kitchen Network Printers Table -->
                        <div class="card border">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <div>
                                    <h5 class="mb-0"><i class="ti ti-network me-2 text-primary"></i>Central & Kitchen Network Printers (LAN/Wi-Fi)</h5>
                                    <small class="text-muted">Configured network printers for kitchen order tickets (KOT), bar counters, and multi-terminal printing</small>
                                </div>
                                <button type="button" class="btn btn-primary" id="btn-add-printer">
                                    <i class="ti ti-circle-plus me-1"></i>Add Printer
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover border" id="printers-table">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>Printer Name</th>
                                                <th>Type / Target</th>
                                                <th>Interface</th>
                                                <th>IP / Socket</th>
                                                <th>Paper</th>
                                                <th>Cut</th>
                                                <th>Status</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="printers-list-body">
                                            <tr>
                                                <td colspan="8" class="text-center py-4 text-muted">
                                                    <div class="spinner-border spinner-border-sm me-2 text-primary" role="status"></div>
                                                    Loading configured printers...
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add / Edit Printer Modal -->
<div class="modal fade" id="add-printer-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-1" id="modal-printer-title">Add Printer</h5>
                    <div class="small text-muted" id="modal-printer-help">Add a printer for a POS counter, kitchen, bar, or delivery station.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="printer-form" novalidate>
                    <input type="hidden" id="modal_printer_id" value="0">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Printer Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="modal_printer_name" maxlength="150" placeholder="e.g. Kitchen Printer 1" required>
                        <div class="form-text">Use a clear name that staff can recognize.</div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Printer Code</label>
                            <input type="text" class="form-control" id="modal_printer_code" maxlength="50" placeholder="Auto-generated if left blank">
                            <div class="form-text">Optional internal code.</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Target Station</label>
                            <select class="form-select" id="modal_target_module">
                                <option value="POS">POS Billing Counter</option>
                                <option value="KITCHEN">Kitchen Order Ticket (KOT)</option>
                                <option value="BAR">Bar Counter</option>
                                <option value="DELIVERY">Delivery Counter</option>
                                <option value="ALL">All Orders</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Connection Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="modal_interface">
                                <option value="NETWORK">Network LAN / Wi-Fi (TCP 9100)</option>
                                <option value="USB">USB / OTG Direct</option>
                                <option value="BLUETOOTH">Bluetooth Wireless Direct</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Paper Width</label>
                            <select class="form-select" id="modal_paper_width">
                                <option value="80">80mm (48 Columns)</option>
                                <option value="58">58mm (32 Columns)</option>
                            </select>
                        </div>
                    </div>
                    <div class="alert alert-info py-2 mb-3" id="modal-interface-help">
                        <i class="ti ti-info-circle me-1"></i>Network printers need a reachable IP address or host name and TCP port.
                    </div>
                    <div class="row modal-network-row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-bold">IP Address / Host <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="modal_ip_address" maxlength="253" placeholder="192.168.1.100 or printer.local">
                            <div class="form-text">Example: 192.168.1.100 or printer.local</div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Port</label>
                            <input type="number" class="form-control" id="modal_port" value="9100" min="1" max="65535" inputmode="numeric">
                            <div class="form-text">Most thermal printers use 9100.</div>
                        </div>
                    </div>
                    <div class="d-flex gap-3 mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="modal_auto_cut" checked>
                            <label class="form-check-label" for="modal_auto_cut">Auto Cut</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="modal_is_default">
                            <label class="form-check-label" for="modal_is_default">Default</label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="btn-save-modal-printer">Save Printer</button>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/company_footer.php"; ?>
<?php require view_path . "/global/footer.php"; ?>

<!-- Native Printer Subsystem Scripts -->
<script src="/assets/js/printer/EscPosBuilder.js?v=3.6"></script>
<script src="/assets/js/printer/drivers/WebUsbDriver.js?v=3.2"></script>
<script src="/assets/js/printer/drivers/WebBluetoothDriver.js?v=3.2"></script>
<script src="/assets/js/printer/drivers/WebSerialDriver.js?v=3.4"></script>
<script src="/assets/js/printer/drivers/NetworkSocketDriver.js?v=3.2"></script>
<script src="/assets/js/printer/drivers/LocalAgentDriver.js?v=3.5"></script>
<script src="/assets/js/printer/NativePrinter.js?v=3.9"></script>
<script src="/assets/js/printer/RmsPrintWorker.js?v=1.1"></script>

<script>
$(document).ready(function() {
    // 1. Detect and display client device info
    const isAndroid = NativePrinter.isAndroid();
    const isPC = NativePrinter.isPC();
    let osLabel = isAndroid ? "Android Device" : (isPC ? "Desktop PC (Windows/Mac/Linux)" : "Browser Client");
    $('#client-os-badge').text(osLabel);

    // 2. Load Local Terminal Settings
    const terminalConfig = NativePrinter.getSettings();
    $('#terminal-interface').val(terminalConfig.interface || 'auto');
    $('#terminal-paper-width').val(terminalConfig.paperWidth || '80mm');
    $('#terminal-copies').val(terminalConfig.copies || 1);
    $('#terminal-cut').prop('checked', terminalConfig.cutPaper !== false);
    $('#terminal-upi').prop('checked', terminalConfig.printUpiQr !== false);
    $('#terminal-autoprint').prop('checked', terminalConfig.autoPrint !== false);
    $('#terminal-ip').val(terminalConfig.networkIp || '');
    $('#terminal-port').val(terminalConfig.networkPort || 9100);
    $('#terminal-windows-printer').val(terminalConfig.windowsPrinterName || '');
    $('#terminal-agent-url').val(terminalConfig.localAgentUrl || 'http://127.0.0.1:8182');

    const rmsHeaders = () => ({
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    });
    window.RMS_HEADERS = rmsHeaders;

    const PrintWorker = window.RmsPrintWorker;
    const workerAvailable = typeof PrintWorker === 'function';
    const workerTerminalId = String(terminalConfig.printWorkerTerminalId || (workerAvailable ? PrintWorker.getTerminalId() : '')).slice(0, 120);
    $('#terminal-queue-worker').prop('checked', terminalConfig.printQueueWorkerEnabled === true);
    $('#terminal-print-station').val(terminalConfig.printWorkerStation || '');
    $('#terminal-worker-interval').val(Math.max(2, Math.min(60, Math.round((parseInt(terminalConfig.printWorkerIntervalMs, 10) || 5000) / 1000))));
    $('#terminal-worker-id').val(workerTerminalId);

    const workerStatus = (details) => {
        const state = details && details.state ? details.state : 'STOPPED';
        const suffix = details && details.lastError ? ': ' + details.lastError : '';
        $('#terminal-worker-status').text('Queue worker ' + state.toLowerCase() + suffix);
    };
    const printWorker = workerAvailable ? new PrintWorker({
        stationCode: $('#terminal-print-station').val(),
        terminalId: workerTerminalId,
        intervalMs: (parseInt($('#terminal-worker-interval').val(), 10) || 5) * 1000,
        printer: NativePrinter,
        onState: workerStatus,
        onJob: (details) => {
            if (details.status === 'SENT') {
                toastr.success('Print job #' + details.job.ID + ' completed.', 'Print Queue');
            } else if (details.status === 'FAILED') {
                toastr.error('Print job #' + details.job.ID + ' failed: ' + (details.error || 'Unknown error'), 'Print Queue');
            }
        }
    }) : null;

    const syncPrintWorker = (startIfEnabled) => {
        if (!printWorker) return;
        const terminalId = ($('#terminal-worker-id').val() || workerTerminalId).toString().trim().slice(0, 120);
        const intervalSeconds = Math.max(2, Math.min(60, parseInt($('#terminal-worker-interval').val(), 10) || 5));
        printWorker.configure({
            stationCode: $('#terminal-print-station').val(),
            terminalId: terminalId,
            intervalMs: intervalSeconds * 1000
        });
        if (startIfEnabled && $('#terminal-queue-worker').is(':checked')) printWorker.start();
        else if (!$('#terminal-queue-worker').is(':checked')) printWorker.stop();
    };

    if (printWorker) {
        window.rmsPrintWorker = printWorker;
        $('#terminal-queue-worker').on('change', function () {
            syncPrintWorker($(this).is(':checked'));
        });
        if (terminalConfig.printQueueWorkerEnabled === true) syncPrintWorker(true);
    } else {
        $('#terminal-queue-worker, #terminal-print-station, #terminal-worker-interval, #terminal-worker-id').prop('disabled', true);
        $('#terminal-worker-status').text('Print queue script could not load. Reload this page to retry.');
    }

    const updateInterfaceUI = () => {
        const selected = $('#terminal-interface').val();
        $('#btn-reconnect-bt-classic').toggle(selected === 'bluetooth_classic');
        if (selected === 'network') {
            $('.network-fields').show();
            $('.local-agent-fields').hide();
            $('#btn-reconnect-usb').hide();
            $('#btn-reconnect-bt').hide();
            $('#interface-help-text').text("Prints directly or via relay to printer LAN IP on port 9100.");
        } else if (selected === 'usb') {
            $('.network-fields').hide();
            $('.local-agent-fields').hide();
            $('#btn-reconnect-usb').show();
            $('#btn-reconnect-bt').hide();
            $('#interface-help-text').text("Direct USB / USB-OTG in-browser connection (Chromium WebUSB / WebSerial). No external app required.");
        } else if (selected === 'bluetooth') {
            $('.network-fields').hide();
            $('.local-agent-fields').hide();
            $('#btn-reconnect-usb').hide();
            $('#btn-reconnect-bt').show();
            $('#interface-help-text').text('Use this mode for a BLE printer. For a paired Bluetooth Classic printer that is missing from this picker, select Bluetooth Classic (SPP).');
        } else if (selected === 'bluetooth_classic') {
            $('.network-fields').hide();
            $('.local-agent-fields').hide();
            $('#btn-reconnect-usb').hide();
            $('#btn-reconnect-bt').hide();
            $('#interface-help-text').text('Pair your SPP printer in device settings, then click Connect Classic Printer in Chrome and save the terminal settings.');
        } else if (selected === 'auto') {
            $('.network-fields').hide();
            $('.local-agent-fields').hide();
            $('#btn-reconnect-usb').show();
            $('#btn-reconnect-bt').show();
            $('#interface-help-text').text(NativePrinter.getAndroidBridge()
                ? "Uses the printer configured in the Android POS app."
                : 'Detects authorized BLE or USB printers. For Bluetooth Classic printers, select Bluetooth Classic (SPP).');
        } else if (selected === 'local_agent') {
            $('.network-fields').hide();
            $('.local-agent-fields').show();
            $('#btn-reconnect-usb').hide();
            $('#btn-reconnect-bt').hide();
            $('#interface-help-text').text("Prints silently through the installed Windows printer driver using the local Dulon Print Agent.");
        } else {
            $('.network-fields').hide();
            $('.local-agent-fields').hide();
            $('#btn-reconnect-usb').hide();
            $('#btn-reconnect-bt').hide();
            $('#interface-help-text').text("Opens standard browser print dialog window.");
        }
    };
    $('#terminal-interface').on('change', updateInterfaceUI);
    updateInterfaceUI();

    // 3. Save Local Terminal Settings
    $('#btn-save-terminal').on('click', function() {
        const newSettings = {
            interface: $('#terminal-interface').val(),
            paperWidth: $('#terminal-paper-width').val(),
            copies: parseInt($('#terminal-copies').val(), 10) || 1,
            cutPaper: $('#terminal-cut').is(':checked'),
            printUpiQr: $('#terminal-upi').is(':checked'),
            autoPrint: $('#terminal-autoprint').is(':checked'),
            networkIp: $('#terminal-ip').val().trim(),
            networkPort: parseInt($('#terminal-port').val(), 10) || 9100,
            windowsPrinterName: $('#terminal-windows-printer').val().trim(),
            localAgentUrl: $('#terminal-agent-url').val().trim() || 'http://127.0.0.1:8182'
        };
        if (printWorker) {
            Object.assign(newSettings, {
                printQueueWorkerEnabled: $('#terminal-queue-worker').is(':checked'),
                printWorkerStation: $('#terminal-print-station').val().trim().toUpperCase(),
                printWorkerIntervalMs: Math.max(2000, Math.min(60000, (parseInt($('#terminal-worker-interval').val(), 10) || 5) * 1000)),
                printWorkerTerminalId: ($('#terminal-worker-id').val() || workerTerminalId).trim().slice(0, 120)
            });
        }
        NativePrinter.saveSettings(newSettings);
        syncPrintWorker(newSettings.printQueueWorkerEnabled);
        toastr.success("Terminal printer configuration saved to this device!", "Settings Saved");
    });

    // 4. Test Print
    $('#btn-test-print').on('click', async function() {
        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Printing...');
        try {
            const currentInterface = $('#terminal-interface').val();
            const res = await NativePrinter.testPrint({ interface: currentInterface });
            if (res && res.success) {
                toastr.success("Test receipt successfully printed!", "Print OK");
            } else if (res && res.fallback) {
                NativePrinter.showPrinterNotConnectedAlert("Thermal printer is not connected or not paired. (Browser fallback requested)");
            } else {
                NativePrinter.showPrinterNotConnectedAlert((res && res.error) || "Print failed");
            }
        } catch (err) {
            NativePrinter.showPrinterNotConnectedAlert(err);
        } finally {
            $btn.prop('disabled', false).html('<i class="ti ti-printer me-1"></i>Test Print Slip');
        }
    });

    // 4b. Test Restaurant KOT Print
    $('#btn-test-kot').on('click', async function() {
        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Printing KOT...');
        try {
            toastr.info("Sending diagnostic sample KOT with buzzer beep...", "KOT Hardware Test");
            const currentInterface = $('#terminal-interface').val();
            const sampleKot = {
                company: {
                    COMPANY_NAME: "BHARAT RESTAURANT",
                    ADDRESS: "Food Court, Central Plaza"
                },
                master: {
                    VCH_NO: "KOT-DEMO-01",
                    TABLE_NAME: "T-04 (Indoor)",
                    WAITER_NAME: "Sunil Waiter",
                    DELIVERY_MODE: "DINE-IN",
                    GUEST_COUNT: 4,
                    NOTES: "Serve drinks first, less spicy on Tikka",
                    LONGDATE: Math.floor(Date.now() / 1000)
                },
                table: { TABLE_NAME: "T-04" },
                waiter: { NAME: "Sunil Waiter" },
                items: [
                    { ITEM_NAME: "Paneer Tikka", QNTY_BILLED: 2, KITCHEN_STATION: "TANDOOR", DESCRIPTION: "Less spicy, extra mint chutney" },
                    { ITEM_NAME: "Butter Naan", QNTY_BILLED: 4, KITCHEN_STATION: "TANDOOR" },
                    { ITEM_NAME: "Dal Makhani", QNTY_BILLED: 1, KITCHEN_STATION: "KITCHEN" },
                    { ITEM_NAME: "Cold Coffee", QNTY_BILLED: 2, KITCHEN_STATION: "BAR", DESCRIPTION: "With ice cream" }
                ]
            };

            const res = await NativePrinter.printKot(sampleKot, { interface: currentInterface }, {
                onFallback: () => {
                    NativePrinter.showPrinterNotConnectedAlert("Thermal printer is not connected for KOT test. (Browser fallback triggered)");
                },
                onError: (err) => {
                    NativePrinter.showPrinterNotConnectedAlert(err);
                }
            });
            if (res && res.success) {
                toastr.success("Sample Restaurant KOT printed successfully with buzzer beep & cut!", "KOT Test OK");
            } else if (res && res.fallback) {
                NativePrinter.showPrinterNotConnectedAlert("Thermal printer is not connected for KOT test.");
            }
        } catch (err) {
            NativePrinter.showPrinterNotConnectedAlert(err);
        } finally {
            $btn.prop('disabled', false).html('<i class="ti ti-receipt me-1"></i>Test KOT Print');
        }
    });

    // 4c. Check Printer Connection Health
    $('#btn-check-connection').on('click', async function() {
        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Checking...');
        try {
            const status = await NativePrinter.checkConnection();
            if (status.connected) {
                toastr.success(status.message, "Printer Connected", { closeButton: true, timeOut: 5000 });
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Printer Connected',
                        text: status.message,
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#00ab55'
                    });
                }
            } else {
                NativePrinter.showPrinterNotConnectedAlert(status.message);
            }
        } catch (err) {
            NativePrinter.showPrinterNotConnectedAlert(err);
        } finally {
            $btn.prop('disabled', false).html('<i class="ti ti-plug-connected me-1"></i>Check Connection');
        }
    });

    // 5. USB Device Picker
    $('#btn-reconnect-usb').on('click', async function() {
        try {
            const dev = await NativePrinter.requestUsbDevice();
            if (dev) {
                toastr.success("USB / OTG Thermal Printer selected and paired successfully!", "USB Connected");
            }
        } catch (err) {
            if (err && err.name !== 'NotFoundError') {
                toastr.error(err.message || err, "USB Selection Error");
            }
        }
    });

    // 5b. Bluetooth Device Picker
    $('#btn-reconnect-bt').on('click', async function() {
        try {
            const dev = await NativePrinter.requestBluetoothDevice();
            if (dev) {
                toastr.success("Bluetooth Printer '" + (dev.name || 'Printer') + "' paired successfully!", "Bluetooth Connected");
            }
        } catch (err) {
            if (err && err.name !== 'NotFoundError') {
                toastr.error(err.message || err, "Bluetooth Pairing Error");
            }
        }
    });

    $('#btn-reconnect-bt-classic').on('click', async function() {
        try {
            await NativePrinter.requestBluetoothClassicDevice();
            toastr.success('Printer authorized. Save Terminal Settings and use Test Print Slip to verify it.', 'Bluetooth Classic');
        } catch (err) {
            const message = err.name === 'NotFoundError'
                ? 'If the picker is empty, check that the printer is powered on and paired in device settings, and supports Bluetooth SPP.'
                : err.message;
            toastr.warning(message, 'Bluetooth Classic');
        }
    });

    // 5c. Default Printer Status Bar & Auto-Pair Handler
    function updateDefaultPrinterStatusBar(detail) {
        if (!detail) {
            const def = NativePrinter.getDefaultPrinter();
            if (def && def.name) {
                detail = { connected: true, name: def.name, type: def.type };
            }
        }

        if (detail && detail.connected) {
            if (detail.type === 'BROWSER') {
                $('#default-printer-indicator').removeClass('bg-secondary bg-danger bg-success').addClass('bg-warning text-dark')
                    .html('<i class="ti ti-printer me-1"></i>Browser Dialog');
                $('#default-printer-label').text('Default Printer: Standard Browser Print Dialog');
                $('#default-printer-subtext').text('Prints using system browser print preview window');
                $('#btn-forget-default-printer').hide();
            } else {
                const classic = detail.type === 'BLUETOOTH_CLASSIC';
                $('#default-printer-indicator').removeClass('bg-secondary bg-danger bg-warning text-dark').addClass('bg-success')
                    .html('<i class="ti ti-check me-1"></i>' + (classic ? 'Authorized in Chrome' : 'Connected (Auto-Paired)'));
                $('#default-printer-label').text('Default Printer: ' + (detail.name || 'Thermal Printer') + ' [' + detail.type + ']');
                $('#default-printer-subtext').text(classic ? 'Use Test Print Slip to verify the printer connection.' : 'Paired silently on document ready — Instant 0ms hardware printing active');
                $('#btn-forget-default-printer').show();
            }
        } else {
            $('#default-printer-indicator').removeClass('bg-secondary bg-success bg-warning text-dark').addClass('bg-danger')
                .html('<i class="ti ti-plug-connected-x me-1"></i>Disconnected / Unpaired');
            $('#default-printer-label').text('Default Printer: No hardware printer paired');
            $('#default-printer-subtext').text('Plug in USB-OTG cable or click Connect buttons below to authorize hardware');
            $('#btn-forget-default-printer').hide();
        }
    }

    // Listen for custom auto-pair events
    window.addEventListener('dulon:printer:ready', function(e) {
        updateDefaultPrinterStatusBar(e.detail);
    });

    window.addEventListener('dulon:printer:disconnected', function(e) {
        updateDefaultPrinterStatusBar({ connected: false });
    });

    window.addEventListener('dulon:printer:default_changed', function(e) {
        updateDefaultPrinterStatusBar(e.detail);
    });

    // Check status immediately
    NativePrinter.initAutoConnect().then(function(res) {
        updateDefaultPrinterStatusBar(res);
    });

    // Manual Re-scan
    $('#btn-refresh-autopair').on('click', async function() {
        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Scanning...');
        try {
            const res = await NativePrinter.initAutoConnect();
            updateDefaultPrinterStatusBar(res);
            if (res && res.connected) {
                toastr.success("Default printer paired: " + (res.name || res.type), "Auto-Pair Complete");
            } else {
                toastr.info("No authorized hardware printer found. Connect via USB or Bluetooth below.", "Auto-Pair");
            }
        } catch (e) {
            toastr.error(e.message || e, "Auto-Pair Error");
        } finally {
            $btn.prop('disabled', false).html('<i class="ti ti-refresh me-1"></i>Auto-Pair Now');
        }
    });

    // Forget Default Printer
    $('#btn-forget-default-printer').on('click', function() {
        if (!confirm("Are you sure you want to forget and clear the default printer pairing?")) return;
        try {
            localStorage.removeItem('dulon_default_printer');
            localStorage.removeItem('dulon_default_usb_printer');
            localStorage.removeItem('dulon_default_bluetooth_printer');
            localStorage.removeItem('dulon_bluetooth_printer_name');
            localStorage.removeItem('dulon_default_serial_printer');
        } catch (e) {}
        NativePrinter.defaultPrinter = null;
        NativePrinter.isReady = false;
        NativePrinter.connectionState = 'DISCONNECTED';
        updateDefaultPrinterStatusBar({ connected: false });
        toastr.info("Default printer pairing removed from this browser.", "Cleared");
    });

    // 6. Load Network & Central Printers from Database
    let configuredPrinters = [];
    let modalSaveInProgress = false;
    const interfaceLabels = {
        NETWORK: 'Network LAN / Wi-Fi',
        USB: 'USB / OTG Direct',
        BLUETOOTH: 'Bluetooth Direct'
    };

    const loadPrintersList = () => {
        $.ajax({
            url: '/api/printer_settings/list_printers',
            type: 'GET',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getAppUserId() ?>'
            },
            success: function(resp) {
                let data = typeof resp === 'string' ? JSON.parse(resp) : resp;
                let list = (data && data.RS) ? data.RS : [];
                configuredPrinters = Array.isArray(list) ? list : [];
                renderPrintersTable(list);
            },
            error: function(xhr) {
                configuredPrinters = [];
                $('#printers-list-body').html('<tr><td colspan="8" class="text-center text-danger py-4">Failed to load printers list from server</td></tr>');
            }
        });
    };

    const renderPrintersTable = (list) => {
        if (!list || list.length === 0) {
            $('#printers-list-body').html('<tr><td colspan="8" class="text-center text-muted py-4">No printers configured yet. Click "Add Printer" to add one.</td></tr>');
            return;
        }

        let html = '';
        list.forEach(p => {
            const interfaceType = String(p.INTERFACE || 'NETWORK').toUpperCase();
            const isNetwork = interfaceType === 'NETWORK';
            const ip = String(p.IP_ADDRESS || '').trim();
            const port = parseInt(p.PORT, 10) || 9100;
            const isDef = parseInt(p.IS_DEFAULT, 10) === 1 ? '<span class="badge bg-success ms-1">Default</span>' : '';
            const location = isNetwork
                ? (ip ? '<code>' + escapeHtml(ip) + ':' + port + '</code>' : '<span class="text-danger">Host not set</span>')
                : '<span class="text-muted">Direct connection</span>';
            const testButton = isNetwork && ip
                ? `<button class="btn btn-sm btn-outline-primary me-1 btn-test-row" data-id="${parseInt(p.ID, 10) || 0}" title="Send test print"><i class="ti ti-printer"></i></button>`
                : '';
            html += `<tr>
                <td><strong>${escapeHtml(p.PRINTER_NAME || 'Unnamed printer')}</strong> ${isDef}<br><small class="text-muted">${escapeHtml(p.PRINTER_CODE || 'No code')}</small></td>
                <td><span class="badge bg-info-transparent text-info">${escapeHtml(p.TARGET_MODULE || 'POS')}</span></td>
                <td><span class="badge bg-dark">${escapeHtml(interfaceLabels[interfaceType] || interfaceType)}</span></td>
                <td>${location}</td>
                <td>${parseInt(p.PAPER_WIDTH, 10) === 58 ? 58 : 80} mm</td>
                <td>
                    <span class="badge ${p.AUTO_CUT === 'YES' ? 'bg-success-transparent text-success' : 'bg-secondary-transparent text-secondary'}">${p.AUTO_CUT === 'YES' ? 'Auto cut' : 'No cut'}</span>
                </td>
                <td><span class="badge bg-success-transparent text-success">Active</span></td>
                <td class="text-end">
                    ${testButton}
                    <button class="btn btn-sm btn-outline-secondary me-1 btn-edit-row" data-id="${parseInt(p.ID, 10) || 0}" title="Edit printer">
                        <i class="ti ti-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger btn-delete-row" data-id="${parseInt(p.ID, 10) || 0}" title="Remove printer">
                        <i class="ti ti-trash"></i>
                    </button>
                </td>
            </tr>`;
        });
        $('#printers-list-body').html(html);
    };

    const escapeHtml = (text) => {
        if (!text) return '';
        return String(text).replace(/[&<>"']/g, function(m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    };

    loadPrintersList();

    // 8. Add / edit printer modal
    const makePrinterCode = (name) => {
        const code = String(name || '').toUpperCase().replace(/[^A-Z0-9]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 50);
        return code || 'PRINTER';
    };

    const updatePrinterInterfaceFields = () => {
        const type = String($('#modal_interface').val() || 'NETWORK').toUpperCase();
        const isNetwork = type === 'NETWORK';
        $('.modal-network-row').toggle(isNetwork);
        $('#modal_ip_address').prop('required', isNetwork);
        $('#modal_port').prop('required', isNetwork);
        if (isNetwork) {
            $('#modal-interface-help').removeClass('alert-secondary').addClass('alert-info')
                .html('<i class="ti ti-info-circle me-1"></i>Network printers need a reachable IP address or host name and TCP port.');
        } else if (type === 'USB') {
            $('#modal-interface-help').removeClass('alert-info').addClass('alert-secondary')
                .html('<i class="ti ti-usb me-1"></i>USB / OTG printers are selected on the terminal. IP address and port are not needed.');
            $('#modal_ip_address').val('');
            $('#modal_port').val('9100');
        } else {
            $('#modal-interface-help').removeClass('alert-info').addClass('alert-secondary')
                .html('<i class="ti ti-bluetooth me-1"></i>Bluetooth printers are paired on the terminal. IP address and port are not needed.');
            $('#modal_ip_address').val('');
            $('#modal_port').val('9100');
        }
    };

    const resetPrinterModal = () => {
        $('#printer-form')[0].reset();
        $('#modal_printer_id').val('0');
        $('#modal_printer_title').text('Add Printer');
        $('#modal-printer-help').text('Add a printer for a POS counter, kitchen, bar, or delivery station.');
        $('#btn-save-modal-printer').html('<i class="ti ti-device-floppy me-1"></i>Save Printer');
        $('#modal_printer_code').val('');
        $('#modal_port').val('9100');
        $('#modal_auto_cut').prop('checked', true);
        $('#modal_is_default').prop('checked', false);
        updatePrinterInterfaceFields();
    };

    const openEditPrinterModal = (id) => {
        const printer = configuredPrinters.find(p => String(p.ID) === String(id));
        if (!printer) {
            toastr.error('Printer details are no longer available. Refresh the list and try again.', 'Edit Printer');
            return;
        }
        const type = String(printer.INTERFACE || printer.CONNECTION_TYPE || 'NETWORK').toUpperCase();
        $('#modal_printer_id').val(printer.ID || 0);
        $('#modal_printer_name').val(printer.PRINTER_NAME || '');
        $('#modal_printer_code').val(printer.PRINTER_CODE || '');
        $('#modal_target_module').val(String(printer.TARGET_MODULE || 'POS').toUpperCase());
        $('#modal_interface').val(['NETWORK', 'USB', 'BLUETOOTH'].includes(type) ? type : 'NETWORK');
        $('#modal_paper_width').val(parseInt(printer.PAPER_WIDTH, 10) === 58 ? '58' : '80');
        $('#modal_ip_address').val(printer.IP_ADDRESS || '');
        $('#modal_port').val(parseInt(printer.PORT, 10) || 9100);
        $('#modal_auto_cut').prop('checked', printer.AUTO_CUT === 'YES' || parseInt(printer.AUTO_CUT, 10) === 1);
        $('#modal_is_default').prop('checked', parseInt(printer.IS_DEFAULT, 10) === 1);
        $('#modal_printer_title').text('Edit Printer');
        $('#modal-printer-help').text('Update the printer connection or station assignment.');
        $('#btn-save-modal-printer').html('<i class="ti ti-device-floppy me-1"></i>Update Printer');
        updatePrinterInterfaceFields();
        $('#add-printer-modal').modal('show');
    };

    const printerMessage = (message) => {
        const messages = {
            PRINTER_NAME_REQUIRED: 'Enter a printer name.',
            PRINTER_NAME_TOO_LONG: 'Printer name must be 150 characters or fewer.',
            PRINTER_CODE_TOO_LONG: 'Printer code must be 50 characters or fewer.',
            INVALID_TARGET_MODULE: 'Choose a valid target station.',
            INVALID_CONNECTION_TYPE: 'Choose a valid connection type.',
            NETWORK_HOST_REQUIRED: 'Enter the network printer IP address or host name.',
            INVALID_NETWORK_HOST: 'Enter a valid IP address or host name.',
            INVALID_PORT: 'Port must be a number between 1 and 65535.',
            PRINTER_ALREADY_EXISTS: 'A printer with this name already exists for that station.',
            INVALID_ID: 'The selected printer is no longer available.',
            UNAUTHORIZED: 'Your session has expired. Please sign in again.'
        };
        return messages[String(message || '').trim()] || message || 'Unable to save printer.';
    };

    const validPrinterHost = (host) => {
        if (!host || /\s/.test(host) || host.length > 253) return false;
        const ipv4 = /^(?:(?:25[0-5]|2[0-4]\d|1?\d?\d)(?:\.|$)){4}$/.test(host);
        const hostname = /^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/i.test(host);
        return ipv4 || hostname;
    };

    $('#btn-add-printer').on('click', function() {
        resetPrinterModal();
        $('#add-printer-modal').modal('show');
    });
    $('#modal_interface').on('change', updatePrinterInterfaceFields);
    $(document).on('click', '.btn-edit-row', function() {
        openEditPrinterModal($(this).data('id'));
    });

    $('#printer-form').on('submit', function(event) {
        event.preventDefault();
        if (modalSaveInProgress) return;

        const id = parseInt($('#modal_printer_id').val(), 10) || 0;
        const name = String($('#modal_printer_name').val() || '').trim();
        const code = String($('#modal_printer_code').val() || '').trim().toUpperCase();
        const target = String($('#modal_target_module').val() || '').toUpperCase();
        const interfaceType = String($('#modal_interface').val() || '').toUpperCase();
        const width = parseInt($('#modal_paper_width').val(), 10);
        const ip = String($('#modal_ip_address').val() || '').trim();
        const portText = String($('#modal_port').val() || '').trim();
        const port = parseInt(portText, 10);
        const allowedTargets = ['POS', 'KITCHEN', 'BAR', 'DELIVERY', 'ALL'];
        const allowedInterfaces = ['NETWORK', 'USB', 'BLUETOOTH'];

        if (!name) return toastr.error('Enter a printer name.', 'Validation Error');
        if (name.length > 150) return toastr.error('Printer name must be 150 characters or fewer.', 'Validation Error');
        if (code.length > 50) return toastr.error('Printer code must be 50 characters or fewer.', 'Validation Error');
        if (!allowedTargets.includes(target)) return toastr.error('Choose a valid target station.', 'Validation Error');
        if (!allowedInterfaces.includes(interfaceType)) return toastr.error('Choose a valid connection type.', 'Validation Error');
        if (![58, 80].includes(width)) return toastr.error('Choose a valid paper width.', 'Validation Error');
        if (interfaceType === 'NETWORK') {
            if (!ip) return toastr.error('Enter the network printer IP address or host name.', 'Validation Error');
            if (!validPrinterHost(ip)) return toastr.error('Enter a valid IP address or host name.', 'Validation Error');
            if (!/^\d+$/.test(portText) || port < 1 || port > 65535) return toastr.error('Port must be a number between 1 and 65535.', 'Validation Error');
        }

        const duplicate = configuredPrinters.some(p => {
            return String(p.ID) !== String(id)
                && String(p.PRINTER_NAME || '').trim().toLowerCase() === name.toLowerCase()
                && String(p.TARGET_MODULE || 'POS').toUpperCase() === target;
        });
        if (duplicate) return toastr.error('A printer with this name already exists for that station.', 'Duplicate Printer');

        const printerCode = code || makePrinterCode(name);
        const payload = {
            ID: id,
            PRINTER_NAME: name,
            PRINTER_CODE: printerCode,
            TARGET_MODULE: target,
            INTERFACE: interfaceType,
            PAPER_WIDTH: width,
            IP_ADDRESS: interfaceType === 'NETWORK' ? ip : '',
            PORT: interfaceType === 'NETWORK' ? port : 9100,
            AUTO_CUT: $('#modal_auto_cut').is(':checked') ? 'YES' : 'NO',
            IS_DEFAULT: $('#modal_is_default').is(':checked') ? 1 : 0
        };

        modalSaveInProgress = true;
        const $saveButton = $('#btn-save-modal-printer');
        $saveButton.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');
        $.ajax({
            url: '/api/printer_settings/save',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(payload),
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getAppUserId() ?>'
            },
            success: function(resp) {
                let data;
                try { data = typeof resp === 'string' ? JSON.parse(resp) : resp; } catch (e) { data = null; }
                if (data && data.SUCCESS) {
                    toastr.success(id > 0 ? 'Printer updated successfully.' : 'Printer added successfully.', 'Printer');
                    $('#add-printer-modal').modal('hide');
                    resetPrinterModal();
                    loadPrintersList();
                } else {
                    toastr.error(printerMessage(data && data.MASSAGE), 'Unable to save printer');
                }
            },
            error: function(xhr) {
                let data;
                try { data = JSON.parse(xhr.responseText || '{}'); } catch (e) { data = null; }
                toastr.error(printerMessage(data && data.MASSAGE) || 'Server error saving printer.', 'Unable to save printer');
            },
            complete: function() {
                modalSaveInProgress = false;
                $saveButton.prop('disabled', false).html(id > 0 ? '<i class="ti ti-device-floppy me-1"></i>Update Printer' : '<i class="ti ti-device-floppy me-1"></i>Save Printer');
            }
        });
    });

    // 9. Delete Printer
    $(document).on('click', '.btn-delete-row', function() {
        const id = $(this).data('id');
        if (!confirm("Are you sure you want to remove this printer?")) return;

        $.ajax({
            url: '/api/printer_settings/delete',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ ID: id }),
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getAppUserId() ?>'
            },
            success: function(resp) {
                let data;
                try { data = typeof resp === 'string' ? JSON.parse(resp) : resp; } catch (e) { data = null; }
                if (data && data.SUCCESS) {
                    toastr.success("Printer removed", "Deleted");
                    loadPrintersList();
                } else {
                    toastr.error(printerMessage(data && data.MASSAGE) || "Error deleting printer", "Delete Failed");
                }
            },
            error: function(xhr) {
                let data;
                try { data = JSON.parse(xhr.responseText || '{}'); } catch (e) { data = null; }
                toastr.error(printerMessage(data && data.MASSAGE) || "Error deleting printer", "Delete Failed");
            }
        });
    });

    // 10. Test Network Printer from row
    $(document).on('click', '.btn-test-row', function() {
        const id = $(this).data('id');
        const printer = configuredPrinters.find(p => String(p.ID) === String(id));
        const ip = printer ? String(printer.IP_ADDRESS || '').trim() : '';
        const port = printer ? (parseInt(printer.PORT, 10) || 9100) : 9100;
        if (!ip) {
            toastr.error("Printer has no IP address configured", "Test Failed");
            return;
        }

        toastr.info("Sending test slip to " + ip + ":" + port + "...", "Network Print");

        const testBuilder = new EscPosBuilder({ paperWidth: parseInt(printer && printer.PAPER_WIDTH, 10) === 58 ? '58mm' : '80mm' });
        testBuilder.init()
            .align('center')
            .bold(true).doubleSize().textLine("LAN PRINTER TEST").normalSize().bold(false)
            .feed(1)
            .textLine("IP: " + ip + " Port: " + port)
            .textLine("Time: " + new Date().toLocaleString())
            .feed(2)
            .cut(true);

        const base64Data = btoa(String.fromCharCode.apply(null, testBuilder.getBuffer()));

        $.ajax({
            url: '/api/printer_relay/print_raw',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                ip: ip,
                port: port,
                data_base64: base64Data
            }),
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getAppUserId() ?>'
            },
            success: function(resp) {
                let data = typeof resp === 'string' ? JSON.parse(resp) : resp;
                if (data && data.SUCCESS) {
                    toastr.success("Socket connection succeeded! Receipt printed.", "Network Test OK");
                } else {
                    toastr.error((data && data.MASSAGE) || "Socket connection failed", "Socket Error");
                }
            },
            error: function(xhr) {
                toastr.error("Relay error: " + xhr.responseText, "Socket Error");
            }
        });
    });
});
</script>
