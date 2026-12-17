<?php require view_path . "/global/head.php"; ?>

<style>
    .cancel-kpi-card {
        border: 0;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
    }
    .cancel-kpi-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .cancel-kpi-value {
        color: #0f172a;
        font-size: 22px;
        font-weight: 800;
    }
    .cancel-filter-card {
        border-radius: 8px;
        border: 1px solid #e5e7eb;
    }
    .cancel-note {
        color: #64748b;
        font-size: 12px;
    }
    .table td, .table th {
        vertical-align: middle;
    }
</style>


<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="row align-items-center">
                <div class="col">
                    <h3 class="fw-bold mb-1">Cancellation / No-show Report</h3>
                    <p class="text-muted mb-0">Track lost bookings, no-show charges, sources, and cancellation reasons.</p>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-secondary btn-sm" id="btn_export_cancel_csv">
                        <i class="ti ti-file-spreadsheet me-1"></i> Export CSV
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        <i class="ti ti-printer me-1"></i> Print
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="loadCancellationReport()">
                        <i class="ti ti-refresh me-1"></i> Refresh
                    </button>
                </div>
            </div>
        </div>

        <?php require view_path . "/hotel/entry/report_print_header.php"; ?>

        <div class="row g-3 ">
            <div class="col-lg-2 col-md-4">
                <div class="card cancel-kpi-card">
                    <div class="card-body">
                        <div class="cancel-kpi-label">Total</div>
                        <div class="cancel-kpi-value" id="kpi_total_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card cancel-kpi-card">
                    <div class="card-body">
                        <div class="cancel-kpi-label">Cancelled</div>
                        <div class="cancel-kpi-value" id="kpi_cancelled_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card cancel-kpi-card">
                    <div class="card-body">
                        <div class="cancel-kpi-label">No-show</div>
                        <div class="cancel-kpi-value" id="kpi_no_show_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card cancel-kpi-card">
                    <div class="card-body">
                        <div class="cancel-kpi-label">Expected</div>
                        <div class="cancel-kpi-value" id="kpi_expected_value">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card cancel-kpi-card">
                    <div class="card-body">
                        <div class="cancel-kpi-label">Collected</div>
                        <div class="cancel-kpi-value" id="kpi_net_collection">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card cancel-kpi-card">
                    <div class="card-body">
                        <div class="cancel-kpi-label">Est. Loss</div>
                        <div class="cancel-kpi-value" id="kpi_lost_value">Rs 0.00</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card cancel-filter-card ">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">From Event Date</label>
                        <input type="date" class="form-control" id="filter_from_date">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">To Event Date</label>
                        <input type="date" class="form-control" id="filter_to_date">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select class="form-control" id="filter_status">
                            <option value="">All</option>
                            <option value="Cancelled">Cancelled</option>
                            <option value="NoShow">No-show</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-dark w-100" onclick="loadCancellationReport()">
                            <i class="ti ti-filter me-1"></i> Apply
                        </button>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-outline-secondary w-100" onclick="clearCancellationFilters()">
                            <i class="ti ti-x me-1"></i> Clear
                        </button>
                    </div>
                </div>
                <div class="cancel-note mt-2">Event date uses the latest booking update date. Reason text is cleaned from the saved audit trail.</div>
            </div>
        </div>

        <div class="row g-3 ">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold">Reason Summary</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Reason</th>
                                        <th class="text-end">Count</th>
                                        <th class="text-end">Loss</th>
                                    </tr>
                                </thead>
                                <tbody id="reason_summary_body">
                                    <tr><td colspan="3" class="text-center text-muted py-3">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold">Booking Details</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="cancellation_report_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Event</th>
                                        <th>Booking</th>
                                        <th>Guest</th>
                                        <th>Stay</th>
                                        <th>Reason</th>
                                        <th class="text-end">Expected</th>
                                        <th class="text-end">Collected</th>
                                        <th class="text-end">Loss</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="10" class="text-center text-muted py-4">Loading cancellation report...</td></tr>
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
var cancellationRows = [];
var cancellationReasonRows = [];

function formatCancelMoney(amount) {
    return 'Rs ' + (parseFloat(amount) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeCancelHtml(value) {
    return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function updateCancellationSummary(summary) {
    summary = summary || {};
    $('#kpi_total_count').text(summary.total_count || 0);
    $('#kpi_cancelled_count').text(summary.cancelled_count || 0);
    $('#kpi_no_show_count').text(summary.no_show_count || 0);
    $('#kpi_expected_value').text(formatCancelMoney(summary.expected_value || 0));
    $('#kpi_net_collection').text(formatCancelMoney(summary.net_collection || 0));
    $('#kpi_lost_value').text(formatCancelMoney(summary.lost_value || 0));
}

function renderReasonSummary(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="3" class="text-center text-muted py-3">No reasons found.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            html += '<tr>' +
                '<td><strong>' + escapeCancelHtml(row.REASON_TEXT || '') + '</strong><small class="d-block text-muted">Cancel ' + (row.CANCELLED_COUNT || 0) + ' | No-show ' + (row.NO_SHOW_COUNT || 0) + '</small></td>' +
                '<td class="text-end">' + (row.TOTAL_COUNT || 0) + '</td>' +
                '<td class="text-end">' + formatCancelMoney(row.LOST_VALUE || 0) + '</td>' +
            '</tr>';
        });
    }
    $('#reason_summary_body').html(html);
}

function renderCancellationRows(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="10" class="text-center text-muted py-4">No cancellation or no-show data found.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            var badgeClass = row.EVENT_TYPE === 'NoShow' ? 'bg-warning text-dark' : 'bg-danger';
            html += '<tr>' +
                '<td>' + (index + 1) + '</td>' +
                '<td><span class="badge ' + badgeClass + '">' + escapeCancelHtml(row.EVENT_TYPE || '') + '</span><small class="d-block text-muted">' + escapeCancelHtml(row.EVENT_DATE || '') + '</small></td>' +
                '<td><strong>' + escapeCancelHtml(row.BOOKING_CODE || '') + '</strong><small class="d-block text-muted">' + escapeCancelHtml(row.BOOKING_SOURCE || 'Walk-in') + ' | ' + escapeCancelHtml(row.ROOM_NUMBERS || '') + '</small></td>' +
                '<td><strong>' + escapeCancelHtml(row.CUSTOMER_NAME || '') + '</strong><small class="d-block text-muted">' + escapeCancelHtml(row.MOBILE_NUMBER || '') + '</small></td>' +
                '<td><small>' + escapeCancelHtml(row.CHECK_IN_DATE || '') + '<br>' + escapeCancelHtml(row.CHECK_OUT_DATE || '') + '</small></td>' +
                '<td>' + escapeCancelHtml(row.REASON_TEXT || '') + '<small class="d-block text-muted">' + escapeCancelHtml(row.CANCELLED_BY_NAME || '') + '</small></td>' +
                '<td class="text-end">' + formatCancelMoney(row.EXPECTED_VALUE || 0) + '</td>' +
                '<td class="text-end">' + formatCancelMoney(row.NET_COLLECTION || 0) + '</td>' +
                '<td class="text-end fw-bold text-danger">' + formatCancelMoney(row.LOST_VALUE || 0) + '</td>' +
                '<td class="text-center">' + hotelReportBookingActions(row.ID || 0, row.STATUS || '', false) + '</td>' +
            '</tr>';
        });
    }
    $('#cancellation_report_table tbody').html(html);
}

function loadCancellationReport() {
    $('#cancellation_report_table tbody').html('<tr><td colspan="10" class="text-center text-muted py-4">Loading cancellation report...</td></tr>');
    $('#reason_summary_body').html('<tr><td colspan="3" class="text-center text-muted py-3">Loading...</td></tr>');
    $.ajax({
        url: '/api/bookings/cancellation_report',
        type: 'POST',
        contentType: 'application/json',
        dataType: 'json',
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        data: JSON.stringify({
            from_date: $('#filter_from_date').val() || '',
            to_date: $('#filter_to_date').val() || '',
            status: $('#filter_status').val() || ''
        }),
        success: function(res) {
            cancellationRows = res && res.RS ? res.RS : [];
            cancellationReasonRows = res && res.REASON_SUMMARY ? res.REASON_SUMMARY : [];
            updateCancellationSummary(res ? res.SUMMARY : {});
            renderReasonSummary(cancellationReasonRows);
            renderCancellationRows(cancellationRows);
        },
        error: function() {
            cancellationRows = [];
            cancellationReasonRows = [];
            updateCancellationSummary({});
            $('#reason_summary_body').html('<tr><td colspan="3" class="text-center text-danger py-3">Could not load summary.</td></tr>');
            $('#cancellation_report_table tbody').html('<tr><td colspan="10" class="text-center text-danger py-4">Could not load cancellation report.</td></tr>');
        }
    });
}

function clearCancellationFilters() {
    $('#filter_from_date').val('');
    $('#filter_to_date').val('');
    $('#filter_status').val('');
    loadCancellationReport();
}

function exportCancellationCsv() {
    var rows = [
        ['Event Date', 'Type', 'Booking', 'Source', 'Guest', 'Mobile', 'Rooms', 'Check In', 'Check Out', 'Reason', 'Cancelled By', 'Expected', 'Collected', 'Loss', 'No-show Charge']
    ];
    $.each(cancellationRows, function(index, row) {
        rows.push([
            row.EVENT_DATE || '',
            row.EVENT_TYPE || '',
            row.BOOKING_CODE || '',
            row.BOOKING_SOURCE || '',
            row.CUSTOMER_NAME || '',
            row.MOBILE_NUMBER || '',
            row.ROOM_NUMBERS || '',
            row.CHECK_IN_DATE || '',
            row.CHECK_OUT_DATE || '',
            row.REASON_TEXT || '',
            row.CANCELLED_BY_NAME || '',
            row.EXPECTED_VALUE || 0,
            row.NET_COLLECTION || 0,
            row.LOST_VALUE || 0,
            row.NO_SHOW_CHARGE || 0
        ]);
    });

    var csv = rows.map(function(cols) {
        return cols.map(function(col) {
            return '"' + String(col).replace(/"/g, '""') + '"';
        }).join(',');
    }).join("\n");

    var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    var link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'cancellation-no-show-report.csv';
    link.click();
}

$(function() {
    $('#btn_export_cancel_csv').on('click', exportCancellationCsv);
    loadCancellationReport();
});
</script>
