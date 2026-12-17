<?php
$recurringDb = DbManager::pdo(Config::getDatabase());
$recurringGodowns = RecurringInvoiceEngine::godownEnabled($recurringDb)
    ? $recurringDb->query("SELECT ID, GODOWN_NAME FROM " . tableName::INVENTORY_GODOWN . " WHERE IS_ACTIVE = 1 ORDER BY GODOWN_NAME")->fetchAll()
    : null;
?>
<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content container-fluid" style="padding-top: 0; margin-top: 0">
        <!-- Page Header -->
        <div class="page-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Customer Subscriptions</h4>
                    <h6>Manage recurring customer subscriptions, billing cycles, and automated invoicing</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a href="javascript:void(0);" onclick="location.reload();" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn d-flex gap-2">
                <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center" id="run_billing_btn">
                    <i class="ti ti-refresh me-1"></i>Run Due Billing
                </button>
                <a href="/subscriptions/create" class="btn btn-added d-inline-flex align-items-center" id="add_subscription_btn">
                    <i class="ti ti-circle-plus me-1"></i>Create Subscription
                </a>
            </div>
        </div>

        <!-- Metric KPI Cards -->
        <div class="row">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card bg-success-light border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fw-semibold text-uppercase fs-12">Active Subscriptions</span>
                                <h3 class="mb-0 fw-bold mt-1 text-success" id="kpi_active_count">0</h3>
                            </div>
                            <div class="avatar avatar-lg bg-success text-white rounded-circle">
                                <i class="ti ti-user-check fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card bg-info-light border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fw-semibold text-uppercase fs-12">Estimated MRR</span>
                                <h3 class="mb-0 fw-bold mt-1 text-info" id="kpi_mrr">₹0.00</h3>
                            </div>
                            <div class="avatar avatar-lg bg-info text-white rounded-circle">
                                <i class="ti ti-currency-rupee fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card bg-warning-light border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fw-semibold text-uppercase fs-12">Due For Renewal</span>
                                <h3 class="mb-0 fw-bold mt-1 text-warning" id="kpi_due_count">0</h3>
                            </div>
                            <div class="avatar avatar-lg bg-warning text-white rounded-circle">
                                <i class="ti ti-clock-alert fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card bg-danger-light border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fw-semibold text-uppercase fs-12">Paused / Expired</span>
                                <h3 class="mb-0 fw-bold mt-1 text-danger" id="kpi_paused_count">0</h3>
                            </div>
                            <div class="avatar avatar-lg bg-danger text-white rounded-circle">
                                <i class="ti ti-player-pause fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Bar & Table Card -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
                <div class="row align-items-center">
                    <div class="col">
                        <ul class="nav nav-pills card-header-pills" id="statusFilterTabs">
                            <li class="nav-item">
                                <a class="nav-link active" data-status="ALL" href="#">All Subscriptions</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-status="ACTIVE" href="#">Active</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-status="PAUSED" href="#">Paused</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-status="COMPLETED" href="#">Completed</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="subscriptionsTable">
                        <thead class="table-light">
                            <tr>
                                <th># ID</th>
                                <th>Customer / Party</th>
                                <th>Billing Cycle</th>
                                <th>Amount</th>
                                <th>Next Billing Date</th>
                                <th>Auto Dispatch</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="subscriptionsTableBody">
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                    Loading subscriptions...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Create / Edit Subscription -->
<div class="modal fade" id="subscriptionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="modalTitle">Create Subscription Agreement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="subscriptionForm">
                <div class="modal-body p-4">
                    <input type="hidden" name="ID" id="sub_id" value="0">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Customer / Customer Ledger Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="LEDGER_NAME" id="sub_ledger_name" placeholder="e.g. John Doe / ACME Corp" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Billing Frequency <span class="text-danger">*</span></label>
                            <select class="form-select" name="RECURRING_FREQUENCY" id="sub_frequency">
                                <option value="MONTHLY" selected>Monthly</option>
                                <option value="QUARTERLY">Quarterly</option>
                                <option value="SEMIANNUALLY">Semi-Annually</option>
                                <option value="ANNUALLY">Annually</option>
                                <option value="WEEKLY">Weekly</option>
                                <option value="DAILY">Daily</option>
                                <option value="CUSTOM">Custom Days</option>
                            </select>
                        </div>
                        <div class="col-md-6 d-none" id="custom_days_wrapper">
                            <label class="form-label fw-semibold">Custom Days Interval</label>
                            <input type="number" class="form-control" name="RECURRING_CUSTOM_DAYS" id="sub_custom_days" placeholder="e.g. 15">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Recurring Amount (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="NET_AMT" id="sub_net_amt" placeholder="0.00" required>
                        </div>
                        <?php if ($recurringGodowns !== null) { ?>
                            <div class="col-12 mb-3">
                                <label class="form-label" for="sub_godown">Godown</label>
                                <select class="form-select" id="sub_godown" required>
                                    <option value="">Select godown</option>
                                    <?php foreach ($recurringGodowns as $godown) { ?>
                                        <option value="<?= (int) $godown['ID'] ?>"><?= htmlspecialchars($godown['GODOWN_NAME'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        <?php } ?>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="RECURRING_START_DATE" id="sub_start_date" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Next Billing Run Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="RECURRING_NEXT_RUN_DATE" id="sub_next_run_date" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">End Date (Optional)</label>
                            <input type="date" class="form-control" name="RECURRING_END_DATE" id="sub_end_date">
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch mt-4">
                                <input class="form-check-input" type="checkbox" name="RECURRING_AUTO_EMAIL" id="sub_auto_email" value="1" checked>
                                <label class="form-check-label fw-semibold" for="sub_auto_email">Auto Email Invoice</label>
                            </div>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="RECURRING_AUTO_WHATSAPP" id="sub_auto_whatsapp" value="1">
                                <label class="form-check-label fw-semibold" for="sub_auto_whatsapp">Send WhatsApp invoice notification</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Remarks / Contract Description</label>
                            <textarea class="form-control" name="REMARKS" id="sub_remarks" rows="2" placeholder="Add subscription agreement notes..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveSubscriptionBtn">Save Subscription</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Cron Job History -->
<div class="modal fade" id="cronHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Cron Job History</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Duration</th>
                            </tr>
                        </thead>
                        <tbody id="cronHistoryTableBody">
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">
                                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                    Loading history...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    $(document).ready(function () {
        let currentStatus = 'ALL';
        let subscriptionsData = [];
        const recurringGodowns = <?= json_encode($recurringGodowns, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        // Initialize Today's Date in Modal
        let todayStr = new Date().toISOString().split('T')[0];
        $('#sub_start_date').val(todayStr);
        $('#sub_next_run_date').val(todayStr);

        loadSubscriptions();

        // Toggle Custom Days input
        $('#sub_frequency').on('change', function () {
            if ($(this).val() === 'CUSTOM') {
                $('#custom_days_wrapper').removeClass('d-none');
            } else {
                $('#custom_days_wrapper').addClass('d-none');
            }
        });

        // Filter Tabs
        $('#statusFilterTabs .nav-link').on('click', function (e) {
            e.preventDefault();
            $('#statusFilterTabs .nav-link').removeClass('active');
            $(this).addClass('active');
            currentStatus = $(this).data('status');
            filterAndRenderTable();
        });

        function loadSubscriptions() {
            $.ajax({
                url: '/api/subscriptions/lists',
                type: 'GET',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB'
                },
                success: function (resp) {
                    let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0 || json.MASSAGE === 'TXN_SUCCESS') {
                        subscriptionsData = json.RS || [];
                        let summary = calculateSummaryJS(subscriptionsData);
                        renderSummary(summary);
                        filterAndRenderTable();
                    } else {
                        subscriptionsData = [];
                        renderSummary({ACTIVE_COUNT: 0, MRR: 0, DUE_COUNT: 0, PAUSED_COUNT: 0});
                        $('#subscriptionsTableBody').html(`<tr><td colspan="8" class="text-center py-4 text-muted">No subscriptions found.</td></tr>`);
                    }
                },
                error: function () {
                    toastr.error("Failed to load subscriptions data.");
                }
            });
        }

        function calculateSummaryJS(data) {
            let activeCount = 0;
            let mrr = 0.00;
            let dueCount = 0;
            let pausedCount = 0;
            let todayStr = new Date().toISOString().split('T')[0];

            if (Array.isArray(data)) {
                data.forEach(sub => {
                    let status = (sub.RECURRING_STATUS || 'ACTIVE').toUpperCase();
                    let netAmt = parseFloat(sub.NET_AMT || sub.GRAND_TOTAL || sub.TOTAL_AMOUNT || sub.PAYABLE_AMOUNT || 0);
                    let freq = (sub.RECURRING_FREQUENCY || 'MONTHLY').toUpperCase();
                    let customDays = parseInt(sub.RECURRING_CUSTOM_DAYS || 0);

                    if (status === 'ACTIVE') {
                        activeCount++;
                        if (freq === 'DAILY') {
                            mrr += (netAmt * 30);
                        } else if (freq === 'WEEKLY') {
                            mrr += (netAmt * 4.33);
                        } else if (freq === 'BIWEEKLY') {
                            mrr += (netAmt * 2.165);
                        } else if (freq === 'QUARTERLY') {
                            mrr += (netAmt / 3);
                        } else if (freq === 'SEMIANNUALLY') {
                            mrr += (netAmt / 6);
                        } else if (freq === 'ANNUALLY') {
                            mrr += (netAmt / 12);
                        } else if (freq === 'CUSTOM' && customDays > 0) {
                            mrr += ((netAmt * 30) / customDays);
                        } else {
                            mrr += netAmt;
                        }

                        if (sub.RECURRING_NEXT_RUN_DATE && sub.RECURRING_NEXT_RUN_DATE <= todayStr) {
                            dueCount++;
                        }
                    } else if (status === 'PAUSED' || status === 'CANCELLED' || status === 'COMPLETED') {
                        pausedCount++;
                    }
                });
            }

            return {
                ACTIVE_COUNT: activeCount,
                MRR: Math.round(mrr * 100) / 100,
                DUE_COUNT: dueCount,
                PAUSED_COUNT: pausedCount
            };
        }

        function filterAndRenderTable() {
            let filtered = subscriptionsData;
            if (currentStatus !== 'ALL') {
                filtered = subscriptionsData.filter(sub => {
                    let st = (sub.RECURRING_STATUS || 'ACTIVE').toUpperCase();
                    return st === currentStatus;
                });
            }
            renderTable(filtered);
        }

        function renderSummary(summary) {
            $('#kpi_active_count').text(summary.ACTIVE_COUNT || 0);
            $('#kpi_mrr').text('₹' + parseFloat(summary.MRR || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            $('#kpi_due_count').text(summary.DUE_COUNT || 0);
            $('#kpi_paused_count').text(summary.PAUSED_COUNT || 0);
        }

        function renderTable(data) {
            if (!data || data.length === 0) {
                $('#subscriptionsTableBody').html(`<tr><td colspan="8" class="text-center py-4 text-muted">No subscription records found.</td></tr>`);
                return;
            }

            let html = '';
            data.forEach(sub => {
                let status = (sub.RECURRING_STATUS || 'ACTIVE').toUpperCase();
                let statusBadge = '<span class="badge bg-success">ACTIVE</span>';
                if (status === 'PAUSED') {
                    statusBadge = '<span class="badge bg-warning">PAUSED</span>';
                } else if (status === 'CANCELLED') {
                    statusBadge = '<span class="badge bg-danger">CANCELLED</span>';
                } else if (status === 'COMPLETED') {
                    statusBadge = '<span class="badge bg-secondary">COMPLETED</span>';
                }

                let autoDispatch = [];
                if (parseInt(sub.RECURRING_AUTO_EMAIL) === 1)
                    autoDispatch.push('<span class="badge bg-soft-info text-info"><i class="ti ti-mail"></i> Email</span>');
                const whatsAppEnabled = Number(sub.RECURRING_AUTO_WHATSAPP) === 1;
                if (whatsAppEnabled) {
                    autoDispatch.push('<span class="badge bg-soft-success text-success">WhatsApp</span>');
                }
                if (autoDispatch.length === 0)
                    autoDispatch.push('<span class="text-muted fs-12">None</span>');

                let nextRun = sub.RECURRING_NEXT_RUN_DATE ? sub.RECURRING_NEXT_RUN_DATE : 'N/A';
                let amount = parseFloat(sub.NET_AMT || sub.GRAND_TOTAL || 0).toLocaleString('en-IN', {minimumFractionDigits: 2});

                const godownSelect = recurringGodowns === null ? '' : $('<select>', {
                    class: 'form-select form-select-sm mt-1 subscription-godown',
                    'aria-label': 'Godown for subscription ' + Number(sub.ID),
                    'data-id': Number(sub.ID)
                }).append($('<option>', {value: '', text: 'Select godown'}),
                    recurringGodowns.map(godown => $('<option>', {
                        value: Number(godown.ID),
                        text: godown.GODOWN_NAME,
                        selected: Number(godown.ID) === Number(sub.GODOWN_ID)
                    }))).prop('outerHTML');
                html += `
                <tr>
                    <td><strong class="text-dark">#${sub.ID}</strong></td>
                    <td>
                        <div class="fw-semibold text-dark">${sub.LEDGER_NAME || 'Customer #' + (sub.ACID_PARTY || sub.LEDGER_ID)}</div>
                        <div class="fs-12 text-muted">${sub.REMARKS || 'Perpetual contract'}</div>
                    </td>
                    <td><span class="badge bg-light text-dark border">${sub.RECURRING_FREQUENCY || 'MONTHLY'}</span></td>
                    <td class="fw-bold text-dark">₹${amount}</td>
                    <td><span class="text-dark">${nextRun}</span></td>
                    <td>${autoDispatch.join(' ')}</td>
                    <td>${statusBadge}</td>
                    <td class="text-end">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-light dropdown-toggle" type="button"
                                    data-bs-toggle="dropdown" data-bs-config='{"popperConfig":{"strategy":"fixed"}}'
                                    aria-expanded="false">Actions</button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item generate-single-btn" href="#" data-id="${sub.ID}" data-scheduled-date="${sub.RECURRING_NEXT_RUN_DATE || sub.RECURRING_START_DATE || ''}"><i class="ti ti-receipt me-2 text-primary"></i> Generate Due Invoice</a></li>
                                <li><button class="dropdown-item toggle-whatsapp-btn" type="button" data-id="${sub.ID}" data-enabled="${!whatsAppEnabled}">${whatsAppEnabled ? 'Turn off WhatsApp notifications' : 'Turn on WhatsApp notifications'}</button></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item setup-cron-btn" href="#" data-id="${sub.ID}"><i class="ti ti-clock me-2 text-info"></i> ${Number(sub.CRON_JOB_ID) > 0 ? 'Resync Cron Job' : 'Setup Cron Job'}</a></li>
                                ${(sub.CRON_JOB_ID && sub.CRON_JOB_ID !== "0" && sub.CRON_JOB_ID !== 0) ? `<li><a class="dropdown-item job-history-btn" href="#" data-job-id="${sub.CRON_JOB_ID}"><i class="ti ti-history me-2 text-info"></i> Job History</a></li>` : ''}
                                ${status === 'ACTIVE' ? `<li><a class="dropdown-item toggle-status-btn" href="#" data-id="${sub.ID}" data-status="PAUSED"><i class="ti ti-player-pause me-2 text-warning"></i> Pause</a></li>` : ''}
                                ${status === 'PAUSED' ? `<li><a class="dropdown-item toggle-status-btn" href="#" data-id="${sub.ID}" data-status="ACTIVE"><i class="ti ti-player-play me-2 text-success"></i> Resume</a></li>` : ''}
                                ${status !== 'CANCELLED' ? `<li><a class="dropdown-item toggle-status-btn" href="#" data-id="${sub.ID}" data-status="CANCELLED"><i class="ti ti-x me-2 text-danger"></i> Cancel</a></li>` : ''}
                            </ul>
                        </div>
                        ${godownSelect}
                    </td>
                </tr>
            `;
            });

            $('#subscriptionsTableBody').html(html);
        }

        // Save Subscription Form
        $('#subscriptionForm').on('submit', function (e) {
            e.preventDefault();
            let formData = {
                ID: $('#sub_id').val(),
                LEDGER_NAME: $('#sub_ledger_name').val(),
                RECURRING_FREQUENCY: $('#sub_frequency').val(),
                RECURRING_CUSTOM_DAYS: $('#sub_custom_days').val(),
                NET_AMT: $('#sub_net_amt').val(),
                RECURRING_START_DATE: $('#sub_start_date').val(),
                RECURRING_NEXT_RUN_DATE: $('#sub_next_run_date').val(),
                GODOWN_ID: $('#sub_godown').val() || 0,
                RECURRING_END_DATE: $('#sub_end_date').val(),
                RECURRING_AUTO_EMAIL: $('#sub_auto_email').is(':checked') ? 1 : 0,
                RECURRING_AUTO_WHATSAPP: $('#sub_auto_whatsapp').is(':checked') ? 1 : 0,
                REMARKS: $('#sub_remarks').val()
            };

            $.ajax({
                url: '/api/subscriptions/save_as',
                type: 'POST',
                data: JSON.stringify(formData),
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB'
                },
                success: function (resp) {
                    let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success("Subscription saved successfully!");
                        $('#subscriptionModal').modal('hide');
                        $('#subscriptionForm')[0].reset();
                        loadSubscriptions();
                    } else {
                        toastr.error("Failed to save subscription.");
                    }
                },
                error: function () {
                    toastr.error("Error connecting to server.");
                }
            });
        });

        $(document).on('change', '.subscription-godown', function () {
            const field = $(this);
            if (!field.val()) {
                loadSubscriptions();
                return;
            }
            field.prop('disabled', true);
            $.ajax({
                url: '/api/subscriptions/update_godown',
                type: 'POST',
                dataType: 'json',
                data: {ID: field.data('id'), GODOWN_ID: field.val()},
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB'
                },
                success: function (response) {
                    if (!response.SUCCESS) toastr.error('Could not save the subscription godown.');
                },
                error: function () { toastr.error('Could not save the subscription godown.'); },
                complete: loadSubscriptions
            });
        });

        $(document).on('click', '.toggle-whatsapp-btn', function () {
            const button = $(this).prop('disabled', true);
            $.ajax({
                url: '/api/subscriptions/update_whatsapp',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ID: button.data('id'), ENABLED: button.data('enabled')}),
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB'
                },
                success: function (response) {
                    const result = typeof response === 'string' ? JSON.parse(response) : response;
                    if (Number(result.SUCCESS) > 0) {
                        loadSubscriptions();
                    } else {
                        toastr.error('Unable to update WhatsApp notifications.');
                    }
                },
                error: function () {
                    toastr.error('Unable to update WhatsApp notifications.');
                },
                complete: function () {
                    button.prop('disabled', false);
                }
            });
        });

        // Toggle Status
        $(document).on('click', '.toggle-status-btn', function (e) {
            e.preventDefault();
            let id = $(this).data('id');
            let status = $(this).data('status');

            $.ajax({
                url: '/api/subscriptions/update_status',
                type: 'POST',
                data: JSON.stringify({ID: id, STATUS: status}),
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB'
                },
                success: function (resp) {
                    let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success(`Subscription status updated to ${status}!`);
                        loadSubscriptions();
                    } else {
                        toastr.error("Failed to update status.");
                    }
                }
            });
        });

        // Run Billing Now
        $('#run_billing_btn').on('click', function (e) {
            e.preventDefault();
            let $btn = $(this);
            $btn.prop('disabled', true).html('<i class="spinner-border spinner-border-sm me-2"></i> Processing Billing...');

            $.ajax({
                url: '/api/subscriptions/generate_now',
                type: 'POST',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB'
                },
                success: function (resp) {
                    $btn.prop('disabled', false).html('<i class="ti ti-refresh me-1"></i>Run Due Billing');
                    let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                    let count = json.PROCESSED || 0;
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success(`Processed ${count} due subscription invoices.`);
                    } else {
                        toastr.error(`Processed ${count} invoices. ${json.FAILED || 0} failed. ${json.MASSAGE || ''}`);
                    }
                    loadSubscriptions();
                },
                error: function () {
                    $btn.prop('disabled', false).html('<i class="ti ti-refresh me-1"></i>Run Due Billing');
                    toastr.error("Failed to execute billing run.");
                }
            });
        });

        // Generate Bill Now for Single Subscription
        $(document).on('click', '.generate-single-btn', function (e) {
            e.preventDefault();
            let id = $(this).data('id');

            if (!confirm(`Are you sure you want to generate the due invoice for Subscription #${id}?`)) {
                return;
            }

            $.ajax({
                url: '/api/sale_save/generate_recurring_invoice',
                type: 'POST',
                data: {ID: id, SCHEDULED_DATE: $(this).data('scheduled-date') || undefined},
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (resp) {
                    let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        let vchId = json.VOUCHER_ID || json.SUCCESS;
                        let nextDate = json.NEXT_RUN_DATE ? ` Next run date: ${json.NEXT_RUN_DATE}` : '';
                        let action = json.MASSAGE === 'ALREADY_GENERATED' ? 'already exists.' : 'generated.';
                        toastr.success(`Sales Invoice #${vchId} ${action}${nextDate}`);
                        loadSubscriptions();
                    } else {
                        toastr.error(json.MASSAGE || "Failed to generate bill.");
                    }
                },
                error: function () {
                    toastr.error("Error connecting to server for manual bill generation.");
                }
            });
        });

        // Setup Cron Job for Single Subscription
        $(document).on('click', '.setup-cron-btn', function (e) {
            e.preventDefault();
            let id = $(this).data('id');

            if (!confirm(`Are you sure you want to setup a cron job for Subscription #${id}?`)) {
                return;
            }

            $.ajax({
                url: '/api/subscriptions/setup_cron',
                type: 'POST',
                data: JSON.stringify({ID: id}),
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB'
                },
                success: function (resp) {
                    let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success(`Cron job setup successfully for Subscription #${id}!`);
                        loadSubscriptions();
                    } else {
                        if (json.MASSAGE === 'CRON_API_KEY_REQUIRED') {
                            toastr.error('Save your Cron-job.org API key in Business Settings under Recurring Billing.');
                        } else if (Number(json.HTTP_CODE) === 401 || Number(json.HTTP_CODE) === 403) {
                            toastr.error('Cron-job.org rejected the key for this job. Check the saved key and job account.');
                        } else {
                            toastr.error(json.MASSAGE || 'Failed to set up the cron job.');
                        }
                    }
                },
                error: function () {
                    toastr.error("Error connecting to server for cron job setup.");
                }
            });
        });

        // Show Cron Job History
        $(document).on('click', '.job-history-btn', function (e) {
            e.preventDefault();
            let jobId = $(this).data('job-id');
            $('#cronHistoryModal').modal('show');
            $('#cronHistoryTableBody').html(`<tr><td colspan="3" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div> Loading history...</td></tr>`);

            $.ajax({
                url: '/api/subscriptions/cron_history',
                type: 'POST',
                data: JSON.stringify({JOB_ID: jobId}),
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB'
                },
                success: function (resp) {
                    let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        let html = '';
                        if (json.RS && json.RS.length > 0) {
                            json.RS.forEach(item => {
                                let date = new Date(item.date * 1000).toLocaleString();
                                let statusClass = item.status === 1 ? 'bg-success' : 'bg-danger';
                                let statusText = item.statusText || (item.status === 1 ? 'OK' : 'FAILED');
                                html += `<tr>
                                    <td>${date}</td>
                                    <td><span class="badge ${statusClass}">${statusText}</span></td>
                                    <td>${item.duration} ms</td>
                                </tr>`;
                            });
                        } else {
                            html = `<tr><td colspan="3" class="text-center py-4 text-muted">No history found.</td></tr>`;
                        }
                        $('#cronHistoryTableBody').html(html);
                    } else {
                        $('#cronHistoryTableBody').html(`<tr><td colspan="3" class="text-center py-4 text-danger">${json.MASSAGE || "Failed to load history."}</td></tr>`);
                    }
                },
                error: function () {
                    $('#cronHistoryTableBody').html(`<tr><td colspan="3" class="text-center py-4 text-danger">Error connecting to server.</td></tr>`);
                }
            });
        });
    });
</script>
