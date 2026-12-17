<?php require view_path . "/global/head.php"; ?>

<style>
    .guestledger-kpi-card {
        border: 0;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
    }
    .guestledger-kpi-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .guestledger-kpi-value {
        color: #0f172a;
        font-size: 22px;
        font-weight: 800;
    }
    .guestledger-filter-card {
        border-radius: 8px;
        border: 1px solid #e5e7eb;
    }
    .guestledger-note {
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
                    <h3 class="fw-bold mb-1">Guest Ledger Report</h3>
                    <p class="text-muted mb-0">Customer-wise visits, booking value, collection, refund, due, and lifetime value.</p>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-secondary btn-sm" id="btn_export_guestledger_csv">
                        <i class="ti ti-file-spreadsheet me-1"></i> Export CSV
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        <i class="ti ti-printer me-1"></i> Print
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="loadGuestLedgerReport()">
                        <i class="ti ti-refresh me-1"></i> Refresh
                    </button>
                </div>
            </div>
        </div>

        <?php require view_path . "/hotel/entry/report_print_header.php"; ?>

        <div class="row g-3 ">
            <div class="col-lg-2 col-md-4">
                <div class="card guestledger-kpi-card">
                    <div class="card-body">
                        <div class="guestledger-kpi-label">Guests</div>
                        <div class="guestledger-kpi-value" id="kpi_guest_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card guestledger-kpi-card">
                    <div class="card-body">
                        <div class="guestledger-kpi-label">Bookings</div>
                        <div class="guestledger-kpi-value" id="kpi_booking_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card guestledger-kpi-card">
                    <div class="card-body">
                        <div class="guestledger-kpi-label">Booking Value</div>
                        <div class="guestledger-kpi-value" id="kpi_booking_value">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card guestledger-kpi-card">
                    <div class="card-body">
                        <div class="guestledger-kpi-label">Net Paid</div>
                        <div class="guestledger-kpi-value" id="kpi_net_paid_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card guestledger-kpi-card">
                    <div class="card-body">
                        <div class="guestledger-kpi-label">Due</div>
                        <div class="guestledger-kpi-value" id="kpi_due_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card guestledger-kpi-card">
                    <div class="card-body">
                        <div class="guestledger-kpi-label">Refund</div>
                        <div class="guestledger-kpi-value" id="kpi_refund_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card guestledger-filter-card ">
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
                        <label class="form-label">Guest Search</label>
                        <input type="text" class="form-control" id="filter_search_text" placeholder="Name, mobile, email">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Balance</label>
                        <select class="form-control" id="filter_balance_mode">
                            <option value="all">All</option>
                            <option value="due">Due Only</option>
                            <option value="paid">Paid</option>
                            <option value="overpaid">Overpaid</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-dark w-100" onclick="loadGuestLedgerReport()">
                            <i class="ti ti-filter me-1"></i> Apply
                        </button>
                    </div>
                    <div class="col-md-1">
                        <button class="btn btn-outline-secondary w-100" onclick="clearGuestLedgerFilters()">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                </div>
                <div class="guestledger-note mt-2">Totals are calculated live from bookings, room allocations, folio charges, invoices, and payments.</div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="guest_ledger_table">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Guest</th>
                                <th>Contact</th>
                                <th class="text-end">Bookings</th>
                                <th>Visit</th>
                                <th class="text-end">Value</th>
                                <th class="text-end">Received</th>
                                <th class="text-end">Refund</th>
                                <th class="text-end">Net Paid</th>
                                <th class="text-end">Due</th>
                                <th>Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="12" class="text-center text-muted py-4">Loading guest ledger...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
var guestLedgerRows = [];

function formatGuestLedgerMoney(amount) {
    return 'Rs ' + (parseFloat(amount) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeGuestLedgerHtml(value) {
    return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function updateGuestLedgerSummary(summary) {
    summary = summary || {};
    $('#kpi_guest_count').text(summary.guest_count || 0);
    $('#kpi_booking_count').text(summary.booking_count || 0);
    $('#kpi_booking_value').text(formatGuestLedgerMoney(summary.booking_value || 0));
    $('#kpi_net_paid_total').text(formatGuestLedgerMoney(summary.net_paid_total || 0));
    $('#kpi_due_total').text(formatGuestLedgerMoney(summary.due_total || 0));
    $('#kpi_refund_total').text(formatGuestLedgerMoney(summary.refund_total || 0));
}

function renderGuestLedgerRows(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="12" class="text-center text-muted py-4">No guest ledger data found.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            var status = row.REPORT_PAYMENT_STATUS || '';
            var badgeClass = status === 'Paid' ? 'bg-success' : (status === 'Partial' ? 'bg-warning text-dark' : (status === 'Overpaid' ? 'bg-info' : 'bg-danger'));
            var flags = '';
            if (parseInt(row.VIP || 0, 10) === 1) flags += '<span class="badge bg-warning text-dark ms-1">VIP</span>';
            if (parseInt(row.BLACKLISTED || 0, 10) === 1) flags += '<span class="badge bg-danger ms-1">Blocked</span>';
            var searchValue = row.MOBILE_NUMBER || row.CUSTOMER_NAME || '';
            var bookingListUrl = hotelReportBookingsListUrl({ search: searchValue });
            html += '<tr>' +
                '<td>' + (index + 1) + '</td>' +
                '<td><strong>' + escapeGuestLedgerHtml(row.CUSTOMER_NAME || '') + '</strong>' + flags + '<small class="d-block text-muted">' + escapeGuestLedgerHtml(row.COMPANY_NAME || row.CITY || '') + '</small></td>' +
                '<td>' + escapeGuestLedgerHtml(row.MOBILE_NUMBER || '') + '<small class="d-block text-muted">' + escapeGuestLedgerHtml(row.EMAIL || '') + '</small></td>' +
                '<td class="text-end">' + (row.BOOKING_COUNT || 0) + '<small class="d-block text-muted">Out ' + (row.CHECKEDOUT_COUNT || 0) + ' | In ' + (row.INHOUSE_COUNT || 0) + '</small></td>' +
                '<td><small>First: ' + escapeGuestLedgerHtml(row.FIRST_VISIT || '') + '<br>Last: ' + escapeGuestLedgerHtml(row.LAST_VISIT_DATE || '') + '</small></td>' +
                '<td class="text-end fw-bold">' + formatGuestLedgerMoney(row.BOOKING_VALUE || 0) + '<small class="d-block text-muted">Avg ' + formatGuestLedgerMoney(row.AVG_BOOKING_VALUE || 0) + '</small></td>' +
                '<td class="text-end">' + formatGuestLedgerMoney(row.RECEIVED_TOTAL || 0) + '</td>' +
                '<td class="text-end text-danger">' + formatGuestLedgerMoney(row.REFUND_TOTAL || 0) + '</td>' +
                '<td class="text-end">' + formatGuestLedgerMoney(row.NET_PAID_TOTAL || 0) + '</td>' +
                '<td class="text-end fw-bold text-danger">' + formatGuestLedgerMoney(row.DUE_TOTAL || 0) + '</td>' +
                '<td><span class="badge ' + badgeClass + '">' + escapeGuestLedgerHtml(status || '-') + '</span></td>' +
                '<td class="text-center"><a class="btn btn-sm btn-outline-primary hotel-report-actions" href="' + bookingListUrl + '">Bookings</a></td>' +
            '</tr>';
        });
    }
    $('#guest_ledger_table tbody').html(html);
}

function loadGuestLedgerReport() {
    $('#guest_ledger_table tbody').html('<tr><td colspan="12" class="text-center text-muted py-4">Loading guest ledger...</td></tr>');
    $.ajax({
        url: '/api/bookings/guest_ledger_report',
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
            search_text: $('#filter_search_text').val() || '',
            balance_mode: $('#filter_balance_mode').val() || 'all'
        }),
        success: function(res) {
            guestLedgerRows = res && res.RS ? res.RS : [];
            updateGuestLedgerSummary(res ? res.SUMMARY : {});
            renderGuestLedgerRows(guestLedgerRows);
        },
        error: function() {
            guestLedgerRows = [];
            updateGuestLedgerSummary({});
            $('#guest_ledger_table tbody').html('<tr><td colspan="12" class="text-center text-danger py-4">Could not load guest ledger report.</td></tr>');
        }
    });
}

function clearGuestLedgerFilters() {
    $('#filter_from_date').val('');
    $('#filter_to_date').val('');
    $('#filter_search_text').val('');
    $('#filter_balance_mode').val('all');
    loadGuestLedgerReport();
}

function exportGuestLedgerCsv() {
    var rows = [
        ['Guest', 'Mobile', 'Email', 'Company', 'City', 'Bookings', 'Checked Out', 'In-house', 'Cancelled', 'First Visit', 'Last Visit', 'Booking Value', 'Average Booking', 'Received', 'Refund', 'Net Paid', 'Due', 'Overpaid', 'Payment Status', 'Ledger ID']
    ];
    $.each(guestLedgerRows, function(index, row) {
        rows.push([
            row.CUSTOMER_NAME || '',
            row.MOBILE_NUMBER || '',
            row.EMAIL || '',
            row.COMPANY_NAME || '',
            row.CITY || '',
            row.BOOKING_COUNT || 0,
            row.CHECKEDOUT_COUNT || 0,
            row.INHOUSE_COUNT || 0,
            row.CANCELLED_COUNT || 0,
            row.FIRST_VISIT || '',
            row.LAST_VISIT_DATE || '',
            row.BOOKING_VALUE || 0,
            row.AVG_BOOKING_VALUE || 0,
            row.RECEIVED_TOTAL || 0,
            row.REFUND_TOTAL || 0,
            row.NET_PAID_TOTAL || 0,
            row.DUE_TOTAL || 0,
            row.OVERPAID_TOTAL || 0,
            row.REPORT_PAYMENT_STATUS || '',
            row.LEDGER_ID || 0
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
    link.download = 'guest-ledger-report.csv';
    link.click();
}

$(function() {
    $('#btn_export_guestledger_csv').on('click', exportGuestLedgerCsv);
    loadGuestLedgerReport();
});
</script>
