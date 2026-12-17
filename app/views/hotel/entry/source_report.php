<?php require view_path . "/global/head.php"; ?>

<style>
    .source-kpi-card {
        border: 0;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
    }
    .source-kpi-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .source-kpi-value {
        color: #0f172a;
        font-size: 22px;
        font-weight: 800;
    }
    .source-filter-card {
        border-radius: 8px;
        border: 1px solid #e5e7eb;
    }
    .source-note {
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
                    <h3 class="fw-bold mb-1">Booking Source Report</h3>
                    <p class="text-muted mb-0">Compare Walk-in, direct, agent, and online booking performance.</p>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-secondary btn-sm" id="btn_export_source_csv">
                        <i class="ti ti-file-spreadsheet me-1"></i> Export CSV
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        <i class="ti ti-printer me-1"></i> Print
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="loadSourceReport()">
                        <i class="ti ti-refresh me-1"></i> Refresh
                    </button>
                </div>
            </div>
        </div>

        <?php require view_path . "/hotel/entry/report_print_header.php"; ?>

        <div class="row g-3 ">
            <div class="col-lg-2 col-md-4">
                <div class="card source-kpi-card">
                    <div class="card-body">
                        <div class="source-kpi-label">Sources</div>
                        <div class="source-kpi-value" id="kpi_source_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card source-kpi-card">
                    <div class="card-body">
                        <div class="source-kpi-label">Bookings</div>
                        <div class="source-kpi-value" id="kpi_booking_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card source-kpi-card">
                    <div class="card-body">
                        <div class="source-kpi-label">Expected</div>
                        <div class="source-kpi-value" id="kpi_expected_value">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card source-kpi-card">
                    <div class="card-body">
                        <div class="source-kpi-label">Collection</div>
                        <div class="source-kpi-value" id="kpi_collection_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card source-kpi-card">
                    <div class="card-body">
                        <div class="source-kpi-label">Balance</div>
                        <div class="source-kpi-value" id="kpi_balance_total">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card source-kpi-card">
                    <div class="card-body">
                        <div class="source-kpi-label">Cancel / No-show</div>
                        <div class="source-kpi-value" id="kpi_lost_count">0</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card source-filter-card ">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">From Check-In Date</label>
                        <input type="date" class="form-control" id="filter_from_date">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">To Check-In Date</label>
                        <input type="date" class="form-control" id="filter_to_date">
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-dark w-100" onclick="loadSourceReport()">
                            <i class="ti ti-filter me-1"></i> Apply Filter
                        </button>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-outline-secondary w-100" onclick="clearSourceFilters()">
                            <i class="ti ti-x me-1"></i> Clear
                        </button>
                    </div>
                </div>
                <div class="source-note mt-2">Expected value uses booking total, room allocation total, or folio posting, whichever is available.</div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="source_report_table">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Source</th>
                                <th class="text-end">Bookings</th>
                                <th class="text-end">Open</th>
                                <th class="text-end">In-house</th>
                                <th class="text-end">Checked Out</th>
                                <th class="text-end">Cancel / No-show</th>
                                <th class="text-end">Expected</th>
                                <th class="text-end">Posted</th>
                                <th class="text-end">Invoiced</th>
                                <th class="text-end">Collection</th>
                                <th class="text-end">Balance</th>
                                <th class="text-end">Cancel %</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="14" class="text-center text-muted py-4">Loading source report...</td>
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
var sourceReportRows = [];

function formatSourceMoney(amount) {
    return 'Rs ' + (parseFloat(amount) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeSourceHtml(value) {
    return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function updateSourceSummary(summary) {
    summary = summary || {};
    $('#kpi_source_count').text(summary.source_count || 0);
    $('#kpi_booking_count').text(summary.booking_count || 0);
    $('#kpi_expected_value').text(formatSourceMoney(summary.expected_value || 0));
    $('#kpi_collection_total').text(formatSourceMoney(summary.collection_total || 0));
    $('#kpi_balance_total').text(formatSourceMoney(summary.balance_total || 0));
    $('#kpi_lost_count').text((parseInt(summary.cancelled_count || 0, 10) + parseInt(summary.no_show_count || 0, 10)));
}

function renderSourceRows(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="14" class="text-center text-muted py-4">No booking source data found for this date range.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            var lostCount = (parseInt(row.CANCELLED_COUNT || 0, 10) + parseInt(row.NO_SHOW_COUNT || 0, 10));
            var listUrl = hotelReportBookingsListUrl({
                search: row.BOOKING_SOURCE || '',
                from_date: $('#filter_from_date').val() || '',
                to_date: $('#filter_to_date').val() || ''
            });
            html += '<tr>' +
                '<td>' + (index + 1) + '</td>' +
                '<td><strong>' + escapeSourceHtml(row.BOOKING_SOURCE || 'Walk-in') + '</strong></td>' +
                '<td class="text-end">' + (row.BOOKING_COUNT || 0) + '</td>' +
                '<td class="text-end">' + (row.OPEN_COUNT || 0) + '</td>' +
                '<td class="text-end">' + (row.INHOUSE_COUNT || 0) + '</td>' +
                '<td class="text-end">' + (row.CHECKEDOUT_COUNT || 0) + '</td>' +
                '<td class="text-end">' + lostCount + '</td>' +
                '<td class="text-end">' + formatSourceMoney(row.EXPECTED_VALUE || 0) + '</td>' +
                '<td class="text-end">' + formatSourceMoney(row.POSTED_REVENUE || 0) + '</td>' +
                '<td class="text-end">' + formatSourceMoney(row.INVOICED_REVENUE || 0) + '</td>' +
                '<td class="text-end">' + formatSourceMoney(row.NET_COLLECTION || 0) + '</td>' +
                '<td class="text-end">' + formatSourceMoney(row.BALANCE_TOTAL || 0) + '</td>' +
                '<td class="text-end">' + (parseFloat(row.CANCEL_RATE || 0)).toFixed(2) + '%</td>' +
                '<td class="text-center"><a class="btn btn-sm btn-outline-primary hotel-report-actions" href="' + listUrl + '">Bookings</a></td>' +
            '</tr>';
        });
    }
    $('#source_report_table tbody').html(html);
}

function loadSourceReport() {
    $('#source_report_table tbody').html('<tr><td colspan="14" class="text-center text-muted py-4">Loading source report...</td></tr>');
    $.ajax({
        url: '/api/bookings/source_report',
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
            to_date: $('#filter_to_date').val() || ''
        }),
        success: function(res) {
            sourceReportRows = res && res.RS ? res.RS : [];
            updateSourceSummary(res ? res.SUMMARY : {});
            renderSourceRows(sourceReportRows);
        },
        error: function() {
            sourceReportRows = [];
            updateSourceSummary({});
            $('#source_report_table tbody').html('<tr><td colspan="14" class="text-center text-danger py-4">Could not load source report.</td></tr>');
        }
    });
}

function clearSourceFilters() {
    $('#filter_from_date').val('');
    $('#filter_to_date').val('');
    loadSourceReport();
}

function exportSourceCsv() {
    var rows = [
        ['Source', 'Bookings', 'Open', 'In-house', 'Checked Out', 'Cancelled', 'No-show', 'Expected', 'Posted', 'Invoiced', 'Collection', 'Balance', 'Cancel %']
    ];
    $.each(sourceReportRows, function(index, row) {
        rows.push([
            row.BOOKING_SOURCE || 'Walk-in',
            row.BOOKING_COUNT || 0,
            row.OPEN_COUNT || 0,
            row.INHOUSE_COUNT || 0,
            row.CHECKEDOUT_COUNT || 0,
            row.CANCELLED_COUNT || 0,
            row.NO_SHOW_COUNT || 0,
            row.EXPECTED_VALUE || 0,
            row.POSTED_REVENUE || 0,
            row.INVOICED_REVENUE || 0,
            row.NET_COLLECTION || 0,
            row.BALANCE_TOTAL || 0,
            row.CANCEL_RATE || 0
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
    link.download = 'booking-source-report.csv';
    link.click();
}

$(function() {
    $('#btn_export_source_csv').on('click', exportSourceCsv);
    loadSourceReport();
});
</script>
