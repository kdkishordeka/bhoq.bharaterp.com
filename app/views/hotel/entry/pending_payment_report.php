<?php require view_path . "/global/head.php"; ?>

<style>
    .pending-kpi-card {
        border: 0;
        border-radius: 0px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
        margin-bottom: 10px
    }
    .pending-kpi-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .pending-kpi-value {
        color: #0f172a;
        font-size: 22px;
        font-weight: 800;
    }
    .pending-filter-card {
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        margin-bottom: 10px;
    }
    .pending-note {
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
                    <h3 class="fw-bold mb-1">Pending Payment Report</h3>
                    <p class="text-muted mb-0">Follow up unpaid and partial hotel bookings before money slips away.</p>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-secondary btn-sm" id="btn_export_pending_csv">
                        <i class="ti ti-file-spreadsheet me-1"></i> Export CSV
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        <i class="ti ti-printer me-1"></i> Print
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="loadPendingPaymentReport()">
                        <i class="ti ti-refresh me-1"></i> Refresh
                    </button>
                </div>
            </div>
        </div>

        <?php require view_path . "/hotel/entry/report_print_header.php"; ?>

        <div class="row g-3 ">
            <div class="col-lg-2 col-md-4">
                <div class="card pending-kpi-card">
                    <div class="card-body">
                        <div class="pending-kpi-label">Bookings</div>
                        <div class="pending-kpi-value" id="kpi_booking_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card pending-kpi-card">
                    <div class="card-body">
                        <div class="pending-kpi-label">Due Bookings</div>
                        <div class="pending-kpi-value" id="kpi_due_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card pending-kpi-card">
                    <div class="card-body">
                        <div class="pending-kpi-label">Expected</div>
                        <div class="pending-kpi-value" id="kpi_expected_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card pending-kpi-card">
                    <div class="card-body">
                        <div class="pending-kpi-label">Collected</div>
                        <div class="pending-kpi-value" id="kpi_paid_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card pending-kpi-card">
                    <div class="card-body">
                        <div class="pending-kpi-label">Due Amount</div>
                        <div class="pending-kpi-value" id="kpi_due_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card pending-kpi-card">
                    <div class="card-body">
                        <div class="pending-kpi-label">Overpaid</div>
                        <div class="pending-kpi-value" id="kpi_overpaid_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card pending-filter-card ">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label">From Check-In</label>
                        <input type="date" class="form-control" id="filter_from_date">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">To Check-In</label>
                        <input type="date" class="form-control" id="filter_to_date">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Booking Group</label>
                        <select class="form-control" id="filter_status_group">
                            <option value="all">All Bookings</option>
                            <option value="advance">Advance / Reserved</option>
                            <option value="inhouse">Checked-In / In-house</option>
                            <option value="checkedout">Checked-Out</option>
                            <option value="cancelled">Cancelled / No-show</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Balance</label>
                        <select class="form-control" id="filter_balance_mode">
                            <option value="due">Due Only</option>
                            <option value="all">All</option>
                            <option value="overpaid">Overpaid</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-dark w-100" onclick="loadPendingPaymentReport()">
                            <i class="ti ti-filter me-1"></i> Apply
                        </button>
                    </div>
                    <div class="col-md-1">
                        <button class="btn btn-outline-secondary w-100" onclick="clearPendingFilters()">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                </div>
                <div class="pending-note mt-2">Due is calculated live from booking amount, allocated room amount, folio charges, and folio payments.</div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="pending_payment_table">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Booking</th>
                                <th>Guest</th>
                                <th>Stay</th>
                                <th>Rooms</th>
                                <th>Status</th>
                                <th class="text-end">Expected</th>
                                <th class="text-end">Collected</th>
                                <th class="text-end">Due</th>
                                <th class="text-end">Overpaid</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="11" class="text-center text-muted py-4">Loading pending payments...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
var pendingPaymentRows = [];

function formatPendingMoney(amount) {
    return 'Rs ' + (parseFloat(amount) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapePendingHtml(value) {
    return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function updatePendingSummary(summary) {
    summary = summary || {};
    $('#kpi_booking_count').text(summary.booking_count || 0);
    $('#kpi_due_count').text(summary.due_count || 0);
    $('#kpi_expected_total').text(formatPendingMoney(summary.expected_total || 0));
    $('#kpi_paid_total').text(formatPendingMoney(summary.paid_total || 0));
    $('#kpi_due_total').text(formatPendingMoney(summary.due_total || 0));
    $('#kpi_overpaid_total').text(formatPendingMoney(summary.overpaid_total || 0));
}

function renderPendingRows(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="11" class="text-center text-muted py-4">No pending payments found.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            var due = parseFloat(row.BALANCE_AMOUNT || 0);
            var overpaid = parseFloat(row.OVERPAID_AMOUNT || 0);
            var payStatus = row.REPORT_PAYMENT_STATUS || row.PAYMENT_STATUS || '';
            var badgeClass = payStatus === 'Paid' ? 'bg-success' : (payStatus === 'Partial' ? 'bg-warning text-dark' : (payStatus === 'Overpaid' ? 'bg-info' : 'bg-danger'));
            html += '<tr>' +
                '<td>' + (index + 1) + '</td>' +
                '<td><strong>' + escapePendingHtml(row.BOOKING_CODE || '') + '</strong><small class="d-block text-muted">' + escapePendingHtml(row.BOOKING_SOURCE || 'Walk-in') + '</small></td>' +
                '<td><strong>' + escapePendingHtml(row.CUSTOMER_NAME || '') + '</strong><small class="d-block text-muted">' + escapePendingHtml(row.MOBILE_NUMBER || '') + '</small></td>' +
                '<td><small>' + escapePendingHtml(row.CHECK_IN_DATE || '') + '<br>' + escapePendingHtml(row.CHECK_OUT_DATE || '') + '</small></td>' +
                '<td>' + escapePendingHtml(row.ROOM_NUMBERS || '') + '</td>' +
                '<td><span class="badge bg-light text-dark border">' + escapePendingHtml(row.STATUS || '-') + '</span><small class="d-block mt-1"><span class="badge ' + badgeClass + '">' + escapePendingHtml(payStatus || '-') + '</span></small></td>' +
                '<td class="text-end">' + formatPendingMoney(row.EXPECTED_AMOUNT || 0) + '</td>' +
                '<td class="text-end">' + formatPendingMoney(row.NET_PAID_AMOUNT || 0) + '</td>' +
                '<td class="text-end fw-bold text-danger">' + formatPendingMoney(due) + '</td>' +
                '<td class="text-end">' + formatPendingMoney(overpaid) + '</td>' +
                '<td class="text-center">' + hotelReportBookingActions(row.ID || 0, row.STATUS || '', due > 0) + '</td>' +
            '</tr>';
        });
    }
    $('#pending_payment_table tbody').html(html);
}

function loadPendingPaymentReport() {
    $('#pending_payment_table tbody').html('<tr><td colspan="11" class="text-center text-muted py-4">Loading pending payments...</td></tr>');
    $.ajax({
        url: '/api/bookings/pending_payment_report',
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
            status_group: $('#filter_status_group').val() || 'all',
            balance_mode: $('#filter_balance_mode').val() || 'due'
        }),
        success: function(res) {
            pendingPaymentRows = res && res.RS ? res.RS : [];
            updatePendingSummary(res ? res.SUMMARY : {});
            renderPendingRows(pendingPaymentRows);
        },
        error: function() {
            pendingPaymentRows = [];
            updatePendingSummary({});
            $('#pending_payment_table tbody').html('<tr><td colspan="11" class="text-center text-danger py-4">Could not load pending payment report.</td></tr>');
        }
    });
}

function clearPendingFilters() {
    $('#filter_from_date').val('');
    $('#filter_to_date').val('');
    $('#filter_status_group').val('all');
    $('#filter_balance_mode').val('due');
    loadPendingPaymentReport();
}

function exportPendingCsv() {
    var rows = [
        ['Booking', 'Source', 'Guest', 'Mobile', 'Check In', 'Check Out', 'Rooms', 'Booking Status', 'Payment Status', 'Expected', 'Collected', 'Due', 'Overpaid', 'Posted', 'Invoiced']
    ];
    $.each(pendingPaymentRows, function(index, row) {
        rows.push([
            row.BOOKING_CODE || '',
            row.BOOKING_SOURCE || '',
            row.CUSTOMER_NAME || '',
            row.MOBILE_NUMBER || '',
            row.CHECK_IN_DATE || '',
            row.CHECK_OUT_DATE || '',
            row.ROOM_NUMBERS || '',
            row.STATUS || '',
            row.REPORT_PAYMENT_STATUS || row.PAYMENT_STATUS || '',
            row.EXPECTED_AMOUNT || 0,
            row.NET_PAID_AMOUNT || 0,
            row.BALANCE_AMOUNT || 0,
            row.OVERPAID_AMOUNT || 0,
            row.POSTED_REVENUE || 0,
            row.INVOICED_REVENUE || 0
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
    link.download = 'pending-payment-report.csv';
    link.click();
}

$(function() {
    $('#btn_export_pending_csv').on('click', exportPendingCsv);
    loadPendingPaymentReport();
});
</script>
