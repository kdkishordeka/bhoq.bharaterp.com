<?php require view_path . "/global/head.php"; ?>

<style>
    .collection-kpi-card {
        border: 0;
        border-radius: 0px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
        margin-bottom: 10px;
    }
    .collection-kpi-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .collection-kpi-value {
        color: #0f172a;
        font-size: 22px;
        font-weight: 800;
    }
    .collection-filter-card {
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        margin-bottom: 10px;
    }
    .collection-note {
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
                    <h3 class="fw-bold mb-1">Daily Collection Report</h3>
                    <p class="text-muted mb-0">Cash, UPI, card, bank, refund, and net collection from hotel folios.</p>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-secondary btn-sm" id="btn_export_collection_csv">
                        <i class="ti ti-file-spreadsheet me-1"></i> Export CSV
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        <i class="ti ti-printer me-1"></i> Print
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="loadCollectionReport()">
                        <i class="ti ti-refresh me-1"></i> Refresh
                    </button>
                </div>
            </div>
        </div>

        <?php require view_path . "/hotel/entry/report_print_header.php"; ?>

        <div class="row g-3 ">
            <div class="col-lg-2 col-md-4">
                <div class="card collection-kpi-card">
                    <div class="card-body">
                        <div class="collection-kpi-label">Receipts</div>
                        <div class="collection-kpi-value" id="kpi_payment_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card collection-kpi-card">
                    <div class="card-body">
                        <div class="collection-kpi-label">Received</div>
                        <div class="collection-kpi-value" id="kpi_received_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card collection-kpi-card">
                    <div class="card-body">
                        <div class="collection-kpi-label">Refund</div>
                        <div class="collection-kpi-value" id="kpi_refund_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card collection-kpi-card">
                    <div class="card-body">
                        <div class="collection-kpi-label">Net Collection</div>
                        <div class="collection-kpi-value" id="kpi_net_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card collection-kpi-card">
                    <div class="card-body">
                        <div class="collection-kpi-label">Cash</div>
                        <div class="collection-kpi-value" id="kpi_cash_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card collection-kpi-card">
                    <div class="card-body">
                        <div class="collection-kpi-label">Non-cash</div>
                        <div class="collection-kpi-value" id="kpi_bank_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card collection-filter-card ">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">From Payment Date</label>
                        <input type="date" class="form-control" id="filter_from_date" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">To Payment Date</label>
                        <input type="date" class="form-control" id="filter_to_date" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Payment Mode</label>
                        <select class="form-control" id="filter_payment_mode">
                            <option value="">All Modes</option>
                            <option value="CASH">Cash</option>
                            <option value="UPI">UPI</option>
                            <option value="CARD">Card</option>
                            <option value="BANK">Bank</option>
                            <option value="ONLINE">Online</option>
                            <option value="REFUND_CASH">Refund Cash</option>
                            <option value="REFUND_UPI">Refund UPI</option>
                            <option value="REFUND_CARD">Refund Card</option>
                            <option value="REFUND_BANK">Refund Bank</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-dark w-100" onclick="loadCollectionReport()">
                            <i class="ti ti-filter me-1"></i> Apply
                        </button>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-outline-secondary w-100" onclick="resetCollectionFilters()">
                            <i class="ti ti-calendar me-1"></i> Today
                        </button>
                    </div>
                </div>
                <div class="collection-note mt-2">Rows with old malformed payment dates use entry create date, so legacy payments are still counted.</div>
            </div>
        </div>

        <div class="row g-3 ">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold">Mode Summary</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Mode</th>
                                        <th class="text-end">Received</th>
                                        <th class="text-end">Refund</th>
                                        <th class="text-end">Net</th>
                                    </tr>
                                </thead>
                                <tbody id="mode_summary_body">
                                    <tr><td colspan="4" class="text-center text-muted py-3">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold">Payment Details</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="collection_report_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Date</th>
                                        <th>Booking</th>
                                        <th>Guest</th>
                                        <th>Mode</th>
                                        <th>Reference</th>
                                        <th class="text-end">Amount</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="8" class="text-center text-muted py-4">Loading collection report...</td></tr>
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
var collectionRows = [];
var collectionModeRows = [];

function formatCollectionMoney(amount) {
    return 'Rs ' + (parseFloat(amount) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeCollectionHtml(value) {
    return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function updateCollectionSummary(summary) {
    summary = summary || {};
    $('#kpi_payment_count').text(summary.payment_count || 0);
    $('#kpi_received_total').text(formatCollectionMoney(summary.received_total || 0));
    $('#kpi_refund_total').text(formatCollectionMoney(summary.refund_total || 0));
    $('#kpi_net_total').text(formatCollectionMoney(summary.net_total || 0));
    $('#kpi_cash_total').text(formatCollectionMoney(summary.cash_total || 0));
    $('#kpi_bank_total').text(formatCollectionMoney(summary.bank_total || 0));
}

function renderModeSummary(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="4" class="text-center text-muted py-3">No collection found.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            html += '<tr>' +
                '<td><strong>' + escapeCollectionHtml(row.PAYMENT_MODE || 'OTHER') + '</strong><small class="d-block text-muted">' + (row.PAYMENT_COUNT || 0) + ' receipt(s)</small></td>' +
                '<td class="text-end">' + formatCollectionMoney(row.RECEIVED_TOTAL || 0) + '</td>' +
                '<td class="text-end text-danger">' + formatCollectionMoney(row.REFUND_TOTAL || 0) + '</td>' +
                '<td class="text-end fw-bold">' + formatCollectionMoney(row.NET_TOTAL || 0) + '</td>' +
            '</tr>';
        });
    }
    $('#mode_summary_body').html(html);
}

function renderCollectionRows(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="8" class="text-center text-muted py-4">No payments found for this filter.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            var amount = parseFloat(row.AMOUNT || 0);
            var amountClass = amount < 0 ? 'text-danger' : 'text-success';
            html += '<tr>' +
                '<td>' + (index + 1) + '</td>' +
                '<td>' + escapeCollectionHtml(row.PAYMENT_DATE_DISPLAY || '') + '</td>' +
                '<td><strong>' + escapeCollectionHtml(row.BOOKING_CODE || ('#' + (row.BOOKING_ID || ''))) + '</strong><small class="d-block text-muted">' + escapeCollectionHtml(row.ROOM_NUMBERS || '') + '</small></td>' +
                '<td><strong>' + escapeCollectionHtml(row.CUSTOMER_NAME || '') + '</strong><small class="d-block text-muted">' + escapeCollectionHtml(row.MOBILE_NUMBER || '') + '</small></td>' +
                '<td><span class="badge bg-light text-dark border">' + escapeCollectionHtml(row.PAYMENT_MODE || 'OTHER') + '</span></td>' +
                '<td>' + escapeCollectionHtml(row.REFERENCE_NO || row.NOTES || '') + '</td>' +
                '<td class="text-end fw-bold ' + amountClass + '">' + formatCollectionMoney(amount) + '</td>' +
                '<td class="text-center">' + hotelReportBookingActions(row.BOOKING_ID || 0, row.BOOKING_STATUS || '', false) + '</td>' +
            '</tr>';
        });
    }
    $('#collection_report_table tbody').html(html);
}

function loadCollectionReport() {
    $('#collection_report_table tbody').html('<tr><td colspan="8" class="text-center text-muted py-4">Loading collection report...</td></tr>');
    $('#mode_summary_body').html('<tr><td colspan="4" class="text-center text-muted py-3">Loading...</td></tr>');
    $.ajax({
        url: '/api/bookings/collection_report',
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
            payment_mode: $('#filter_payment_mode').val() || ''
        }),
        success: function(res) {
            collectionRows = res && res.RS ? res.RS : [];
            collectionModeRows = res && res.MODE_SUMMARY ? res.MODE_SUMMARY : [];
            updateCollectionSummary(res ? res.SUMMARY : {});
            renderModeSummary(collectionModeRows);
            renderCollectionRows(collectionRows);
        },
        error: function() {
            collectionRows = [];
            collectionModeRows = [];
            updateCollectionSummary({});
            $('#mode_summary_body').html('<tr><td colspan="4" class="text-center text-danger py-3">Could not load summary.</td></tr>');
            $('#collection_report_table tbody').html('<tr><td colspan="8" class="text-center text-danger py-4">Could not load collection report.</td></tr>');
        }
    });
}

function resetCollectionFilters() {
    var today = '<?= date('Y-m-d') ?>';
    $('#filter_from_date').val(today);
    $('#filter_to_date').val(today);
    $('#filter_payment_mode').val('');
    loadCollectionReport();
}

function exportCollectionCsv() {
    var rows = [
        ['Date', 'Booking', 'Guest', 'Mobile', 'Rooms', 'Mode', 'Reference', 'Notes', 'Amount']
    ];
    $.each(collectionRows, function(index, row) {
        rows.push([
            row.PAYMENT_DATE_DISPLAY || '',
            row.BOOKING_CODE || row.BOOKING_ID || '',
            row.CUSTOMER_NAME || '',
            row.MOBILE_NUMBER || '',
            row.ROOM_NUMBERS || '',
            row.PAYMENT_MODE || '',
            row.REFERENCE_NO || '',
            row.NOTES || '',
            row.AMOUNT || 0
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
    link.download = 'daily-collection-report.csv';
    link.click();
}

$(function() {
    $('#btn_export_collection_csv').on('click', exportCollectionCsv);
    loadCollectionReport();
});
</script>
