<?php
$canRunNightAudit = UserSettings::canCreate(UserSettings::HOTEL_NIGHT_AUDIT);
require view_path . "/global/head.php";
?>

<style>
    .audit-kpi-card {
        border: 0;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
    }
    .audit-kpi-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .audit-kpi-value {
        color: #0f172a;
        font-size: 22px;
        font-weight: 800;
    }
    .audit-filter-card {
        border-radius: 8px;
        border: 1px solid #e5e7eb;
    }
    .audit-note {
        color: #64748b;
        font-size: 12px;
    }
    .audit-section-title {
        font-weight: 800;
        margin-bottom: 0;
    }
    .table td, .table th {
        vertical-align: middle;
    }
    @media print {
        .audit-no-print,
        .header,
        .sidebar,
        .page-header .col-auto {
            display: none !important;
        }
        .page-wrapper {
            margin: 0 !important;
            padding: 0 !important;
        }
        .card {
            box-shadow: none !important;
            border: 1px solid #ddd !important;
        }
    }
</style>


<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="row align-items-center">
                <div class="col">
                    <h3 class="fw-bold mb-1">Night Audit</h3>
                    <p class="text-muted mb-0">Daily close check for room rent posting, payments, dues, checkout, and housekeeping.</p>
                </div>
                <div class="col-auto audit-no-print">
                    <button class="btn btn-outline-secondary btn-sm" id="btn_export_audit_csv">
                        <i class="ti ti-file-spreadsheet me-1"></i> Export CSV
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        <i class="ti ti-printer me-1"></i> Print
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="loadNightAuditPreview()">
                        <i class="ti ti-refresh me-1"></i> Refresh
                    </button>
                </div>
            </div>
        </div>

        <?php require view_path . "/hotel/entry/report_print_header.php"; ?>

        <div class="card audit-filter-card  audit-no-print">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Audit Date</label>
                        <input type="date" class="form-control" id="audit_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-dark w-100" onclick="loadNightAuditPreview()">
                            <i class="ti ti-search me-1"></i> Preview Day
                        </button>
                    </div>
                    <?php if ($canRunNightAudit): ?>
                    <div class="col-md-3">
                        <button class="btn btn-success w-100" id="btn-run-audit" onclick="runNightAudit()">
                            <i class="ti ti-player-play me-1"></i> Run Room Rent Posting
                        </button>
                    </div>
                    <?php endif; ?>
                    <div class="col-md-3">
                        <button class="btn btn-outline-secondary w-100" onclick="setAuditToday()">
                            <i class="ti ti-calendar me-1"></i> Today
                        </button>
                    </div>
                </div>
                <div class="audit-note mt-2">Run posting only after checking active rooms. Future audit dates are blocked by the API.</div>
            </div>
        </div>

        <div class="row g-3 ">
            <div class="col-lg-3 col-md-6">
                <div class="card audit-kpi-card">
                    <div class="card-body">
                        <div class="audit-kpi-label">Active Rooms</div>
                        <div class="audit-kpi-value" id="kpi_active_rooms">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card audit-kpi-card">
                    <div class="card-body">
                        <div class="audit-kpi-label">Pending Rent Posting</div>
                        <div class="audit-kpi-value" id="kpi_pending_posting">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card audit-kpi-card">
                    <div class="card-body">
                        <div class="audit-kpi-label">Posted Room Rent</div>
                        <div class="audit-kpi-value" id="kpi_posted_rent">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card audit-kpi-card">
                    <div class="card-body">
                        <div class="audit-kpi-label">Net Collection</div>
                        <div class="audit-kpi-value" id="kpi_net_collection">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card audit-kpi-card">
                    <div class="card-body">
                        <div class="audit-kpi-label">Service Charges</div>
                        <div class="audit-kpi-value" id="kpi_service_charge">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card audit-kpi-card">
                    <div class="card-body">
                        <div class="audit-kpi-label">Pending Dues</div>
                        <div class="audit-kpi-value" id="kpi_pending_due">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card audit-kpi-card">
                    <div class="card-body">
                        <div class="audit-kpi-label">Checkout Pending</div>
                        <div class="audit-kpi-value" id="kpi_checkout_pending">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card audit-kpi-card">
                    <div class="card-body">
                        <div class="audit-kpi-label">Dirty Rooms</div>
                        <div class="audit-kpi-value" id="kpi_dirty_rooms">0</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 ">
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="audit-section-title">Pending Room Rent Posting</h6>
                        <span class="badge bg-warning text-dark" id="pending_post_count">0 item(s)</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Booking</th>
                                        <th>Guest</th>
                                        <th>Room</th>
                                        <th class="text-end">Taxable</th>
                                        <th class="text-end">Tax</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody id="pending_posting_body">
                                    <tr><td colspan="6" class="text-center text-muted py-4">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header">
                        <h6 class="audit-section-title">Checkout Pending</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Booking</th>
                                        <th>Guest</th>
                                        <th>Status</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="checkout_pending_body">
                                    <tr><td colspan="4" class="text-center text-muted py-4">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header">
                        <h6 class="audit-section-title">Pending Dues</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Booking</th>
                                        <th>Guest</th>
                                        <th>Status</th>
                                        <th class="text-end">Due</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="pending_dues_body">
                                    <tr><td colspan="5" class="text-center text-muted py-4">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header">
                        <h6 class="audit-section-title">Housekeeping Attention</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Room</th>
                                        <th>Floor</th>
                                        <th>Status</th>
                                        <th>Last Cleaned</th>
                                    </tr>
                                </thead>
                                <tbody id="dirty_rooms_body">
                                    <tr><td colspan="4" class="text-center text-muted py-4">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
var CAN_RUN_NIGHT_AUDIT = <?= $canRunNightAudit ? 'true' : 'false' ?>;
var nightAuditData = {
    pendingPostings: [],
    checkoutPending: [],
    pendingDues: [],
    dirtyRooms: [],
    summary: {}
};

function formatAuditMoney(amount) {
    return 'Rs ' + (parseFloat(amount) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeAuditHtml(value) {
    return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function parseAuditResponse(resp) {
    if (typeof resp === 'string') {
        try {
            return JSON.parse(resp);
        } catch (e) {
            return { SUCCESS: 0, MESSAGE: 'Invalid response' };
        }
    }
    return resp || {};
}

function updateNightAuditSummary(summary) {
    summary = summary || {};
    $('#kpi_active_rooms').text(summary.ACTIVE_ROOM_COUNT || 0);
    $('#kpi_pending_posting').text(formatAuditMoney(summary.PENDING_POSTING_TOTAL || 0));
    $('#kpi_posted_rent').text(formatAuditMoney(summary.POSTED_ROOM_RENT_TOTAL || 0));
    $('#kpi_net_collection').text(formatAuditMoney(summary.NET_COLLECTION_TOTAL || 0));
    $('#kpi_service_charge').text(formatAuditMoney(summary.SERVICE_CHARGE_TOTAL || 0));
    $('#kpi_pending_due').text(formatAuditMoney(summary.PENDING_DUE_TOTAL || 0));
    $('#kpi_checkout_pending').text(summary.CHECKOUT_PENDING_COUNT || 0);
    $('#kpi_dirty_rooms').text(summary.DIRTY_ROOM_COUNT || 0);
    $('#pending_post_count').text((summary.PENDING_POSTING_COUNT || 0) + ' item(s)');

    if (!CAN_RUN_NIGHT_AUDIT) {
        $('#btn-run-audit').prop('disabled', true).html('<i class="ti ti-lock me-1"></i> No Permission');
    } else if (parseInt(summary.PENDING_POSTING_COUNT || 0, 10) <= 0) {
        $('#btn-run-audit').prop('disabled', true).html('<i class="ti ti-check me-1"></i> Room Rent Posted');
    } else {
        $('#btn-run-audit').prop('disabled', false).html('<i class="ti ti-player-play me-1"></i> Run Room Rent Posting');
    }
}

function renderPendingPostings(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="6" class="text-center text-success py-4">All room rent charges are posted for this audit date.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            html += '<tr>' +
                '<td><strong>' + escapeAuditHtml(row.BOOKING_CODE || ('#' + (row.BOOKING_ID || ''))) + '</strong></td>' +
                '<td>' + escapeAuditHtml(row.GUEST || '') + '</td>' +
                '<td>' + escapeAuditHtml(row.ROOM || '') + '</td>' +
                '<td class="text-end">' + formatAuditMoney(row.TAXABLE || 0) + '</td>' +
                '<td class="text-end">' + formatAuditMoney(row.TAX || 0) + '</td>' +
                '<td class="text-end fw-bold">' + formatAuditMoney(row.AMOUNT || 0) + '</td>' +
            '</tr>';
        });
    }
    $('#pending_posting_body').html(html);
}

function renderCheckoutPending(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="4" class="text-center text-success py-4">No checkout pending for this date.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            html += '<tr>' +
                '<td><strong>' + escapeAuditHtml(row.BOOKING_CODE || ('#' + (row.ID || ''))) + '</strong></td>' +
                '<td>' + escapeAuditHtml(row.CUSTOMER_NAME || '') + '</td>' +
                '<td><span class="badge bg-light text-dark border">' + escapeAuditHtml(row.STATUS || '') + '</span></td>' +
                '<td class="text-end">' + hotelReportBookingActions(row.ID || 0, row.STATUS || '', false) + '</td>' +
            '</tr>';
        });
    }
    $('#checkout_pending_body').html(html);
}

function renderPendingDues(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="5" class="text-center text-success py-4">No dues found.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            html += '<tr>' +
                '<td><strong>' + escapeAuditHtml(row.BOOKING_CODE || ('#' + (row.ID || ''))) + '</strong></td>' +
                '<td>' + escapeAuditHtml(row.CUSTOMER_NAME || '') + '</td>' +
                '<td><span class="badge bg-light text-dark border">' + escapeAuditHtml(row.STATUS || '') + '</span></td>' +
                '<td class="text-end fw-bold text-danger">' + formatAuditMoney(row.BALANCE_AMOUNT || 0) + '</td>' +
                '<td class="text-end">' + hotelReportBookingActions(row.ID || 0, row.STATUS || '', true) + '</td>' +
            '</tr>';
        });
    }
    $('#pending_dues_body').html(html);
}

function renderDirtyRooms(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="4" class="text-center text-success py-4">No dirty or checked-out rooms waiting.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            html += '<tr>' +
                '<td><strong>' + escapeAuditHtml(row.ROOM_NUMBER || row.ROOM_NAME || '') + '</strong></td>' +
                '<td>' + escapeAuditHtml(row.FLOOR || '') + '</td>' +
                '<td><span class="badge bg-warning text-dark">' + escapeAuditHtml(row.STATUS || '') + '</span></td>' +
                '<td>' + escapeAuditHtml(row.LAST_CLEANED_AT || '-') + '</td>' +
            '</tr>';
        });
    }
    $('#dirty_rooms_body').html(html);
}

function loadNightAuditPreview() {
    $('#pending_posting_body').html('<tr><td colspan="6" class="text-center text-muted py-4">Loading...</td></tr>');
    $('#checkout_pending_body').html('<tr><td colspan="4" class="text-center text-muted py-4">Loading...</td></tr>');
    $('#pending_dues_body').html('<tr><td colspan="5" class="text-center text-muted py-4">Loading...</td></tr>');
    $('#dirty_rooms_body').html('<tr><td colspan="4" class="text-center text-muted py-4">Loading...</td></tr>');

    $.ajax({
        url: '/api/night_audit/preview',
        type: 'GET',
        dataType: 'json',
        data: { AUDIT_DATE: $('#audit_date').val() || '' },
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(resp) {
            var json = parseAuditResponse(resp);
            if (!json.SUCCESS) {
                toastr.error(json.MESSAGE || 'Could not load night audit.');
                updateNightAuditSummary({});
                renderPendingPostings([]);
                renderCheckoutPending([]);
                renderPendingDues([]);
                renderDirtyRooms([]);
                return;
            }

            nightAuditData.summary = json.SUMMARY || {};
            nightAuditData.pendingPostings = json.PENDING_POSTINGS || [];
            nightAuditData.checkoutPending = json.CHECKOUT_PENDING || [];
            nightAuditData.pendingDues = json.PENDING_DUES || [];
            nightAuditData.dirtyRooms = json.DIRTY_ROOMS || [];

            if (json.DATE) {
                $('#audit_date').val(json.DATE);
            }

            updateNightAuditSummary(nightAuditData.summary);
            renderPendingPostings(nightAuditData.pendingPostings);
            renderCheckoutPending(nightAuditData.checkoutPending);
            renderPendingDues(nightAuditData.pendingDues);
            renderDirtyRooms(nightAuditData.dirtyRooms);
        },
        error: function() {
            toastr.error('Could not load night audit preview.');
            updateNightAuditSummary({});
            renderPendingPostings([]);
            renderCheckoutPending([]);
            renderPendingDues([]);
            renderDirtyRooms([]);
        }
    });
}

function runNightAudit() {
    if (!CAN_RUN_NIGHT_AUDIT) {
        toastr.warning('You do not have permission for this action.');
        return;
    }
    var date = $('#audit_date').val() || '';
    if (!date) {
        toastr.error('Select audit date first.');
        return;
    }
    if (!confirm('Post room rent charges for ' + date + '?')) {
        return;
    }

    $('#btn-run-audit').prop('disabled', true).html('<i class="ti ti-loader me-1"></i> Processing...');
    $.ajax({
        url: '/api/night_audit/run',
        type: 'POST',
        dataType: 'json',
        data: { AUDIT_DATE: date },
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(resp) {
            var json = parseAuditResponse(resp);
            if (json.SUCCESS) {
                var posted = json.CHARGES_POSTED || json.POSTED_CHARGES || 0;
                toastr.success('Night audit complete. Posted ' + posted + ' room rent charge(s).');
                loadNightAuditPreview();
            } else {
                toastr.error(json.MESSAGE || json.SUB_MESSAGE || 'Night audit failed.');
                loadNightAuditPreview();
            }
        },
        error: function() {
            toastr.error('Night audit request failed.');
            loadNightAuditPreview();
        }
    });
}

function setAuditToday() {
    $('#audit_date').val('<?= date('Y-m-d') ?>');
    loadNightAuditPreview();
}

function exportNightAuditCsv() {
    var rows = [
        ['Section', 'Booking', 'Guest/Room', 'Status', 'Amount']
    ];

    $.each(nightAuditData.pendingPostings || [], function(index, row) {
        rows.push(['Pending Posting', row.BOOKING_CODE || row.BOOKING_ID || '', row.GUEST || row.ROOM || '', 'Pending', row.AMOUNT || 0]);
    });
    $.each(nightAuditData.checkoutPending || [], function(index, row) {
        rows.push(['Checkout Pending', row.BOOKING_CODE || row.ID || '', row.CUSTOMER_NAME || '', row.STATUS || '', row.BALANCE_AMOUNT || 0]);
    });
    $.each(nightAuditData.pendingDues || [], function(index, row) {
        rows.push(['Pending Due', row.BOOKING_CODE || row.ID || '', row.CUSTOMER_NAME || '', row.STATUS || '', row.BALANCE_AMOUNT || 0]);
    });
    $.each(nightAuditData.dirtyRooms || [], function(index, row) {
        rows.push(['Housekeeping', '', row.ROOM_NUMBER || row.ROOM_NAME || '', row.STATUS || '', '']);
    });

    var csv = rows.map(function(cols) {
        return cols.map(function(col) {
            return '"' + String(col).replace(/"/g, '""') + '"';
        }).join(',');
    }).join("\n");

    var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    var link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'night-audit-' + ($('#audit_date').val() || 'today') + '.csv';
    link.click();
}

$(function() {
    $('#btn_export_audit_csv').on('click', exportNightAuditCsv);
    $('#audit_date').on('change', loadNightAuditPreview);
    loadNightAuditPreview();
});
</script>
