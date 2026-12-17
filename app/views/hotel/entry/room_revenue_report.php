<?php require view_path . "/global/head.php"; ?>

<style>
    .roomrev-kpi-card {
        border: 0;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
    }
    .roomrev-kpi-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .roomrev-kpi-value {
        color: #0f172a;
        font-size: 22px;
        font-weight: 800;
    }
    .roomrev-filter-card {
        border-radius: 8px;
        border: 1px solid #e5e7eb;
    }
    .roomrev-note {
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
                    <h3 class="fw-bold mb-1">Room Revenue Report</h3>
                    <p class="text-muted mb-0">Room-wise and category-wise earning, sold room nights, ADR, and RevPAR.</p>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-secondary btn-sm" id="btn_export_roomrev_csv">
                        <i class="ti ti-file-spreadsheet me-1"></i> Export CSV
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        <i class="ti ti-printer me-1"></i> Print
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="loadRoomRevenueReport()">
                        <i class="ti ti-refresh me-1"></i> Refresh
                    </button>
                </div>
            </div>
        </div>

        <?php require view_path . "/hotel/entry/report_print_header.php"; ?>

        <div class="row g-3 ">
            <div class="col-lg-2 col-md-4">
                <div class="card roomrev-kpi-card">
                    <div class="card-body">
                        <div class="roomrev-kpi-label">Rooms</div>
                        <div class="roomrev-kpi-value" id="kpi_room_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card roomrev-kpi-card">
                    <div class="card-body">
                        <div class="roomrev-kpi-label">Bookings</div>
                        <div class="roomrev-kpi-value" id="kpi_booking_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card roomrev-kpi-card">
                    <div class="card-body">
                        <div class="roomrev-kpi-label">Room Nights</div>
                        <div class="roomrev-kpi-value" id="kpi_sold_nights">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card roomrev-kpi-card">
                    <div class="card-body">
                        <div class="roomrev-kpi-label">Revenue</div>
                        <div class="roomrev-kpi-value" id="kpi_room_revenue">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card roomrev-kpi-card">
                    <div class="card-body">
                        <div class="roomrev-kpi-label">ADR</div>
                        <div class="roomrev-kpi-value" id="kpi_adr">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card roomrev-kpi-card">
                    <div class="card-body">
                        <div class="roomrev-kpi-label">RevPAR</div>
                        <div class="roomrev-kpi-value" id="kpi_revpar">Rs 0.00</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card roomrev-filter-card ">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">From Date</label>
                        <input type="date" class="form-control" id="filter_from_date" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">To Date</label>
                        <input type="date" class="form-control" id="filter_to_date" value="<?= date('Y-m-d', strtotime('+6 days')) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Room Type</label>
                        <input type="text" class="form-control" id="filter_room_type" placeholder="All">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Category</label>
                        <input type="text" class="form-control" id="filter_category" placeholder="All">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-dark w-100" onclick="loadRoomRevenueReport()">
                            <i class="ti ti-filter me-1"></i> Apply
                        </button>
                    </div>
                </div>
                <div class="roomrev-note mt-2">Revenue is prorated by overlapping room nights inside the selected date range.</div>
            </div>
        </div>

        <div class="row g-3 ">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold">Category Summary</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Category</th>
                                        <th class="text-end">Nights</th>
                                        <th class="text-end">Revenue</th>
                                    </tr>
                                </thead>
                                <tbody id="category_summary_body">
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
                        <h6 class="mb-0 fw-bold">Room-wise Revenue</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="room_revenue_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Room</th>
                                        <th>Type</th>
                                        <th>Category</th>
                                        <th class="text-end">Bookings</th>
                                        <th class="text-end">Sold Nights</th>
                                        <th class="text-end">Sold %</th>
                                        <th class="text-end">Revenue</th>
                                        <th class="text-end">ADR</th>
                                        <th class="text-end">RevPAR</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="10" class="text-center text-muted py-4">Loading room revenue...</td></tr>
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
var roomRevenueRows = [];
var categoryRows = [];

function formatRoomRevMoney(amount) {
    return 'Rs ' + (parseFloat(amount) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeRoomRevHtml(value) {
    return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function updateRoomRevSummary(summary) {
    summary = summary || {};
    $('#kpi_room_count').text(summary.room_count || 0);
    $('#kpi_booking_count').text(summary.booking_count || 0);
    $('#kpi_sold_nights').text(summary.sold_room_nights || 0);
    $('#kpi_room_revenue').text(formatRoomRevMoney(summary.room_revenue || 0));
    $('#kpi_adr').text(formatRoomRevMoney(summary.adr || 0));
    $('#kpi_revpar').text(formatRoomRevMoney(summary.revpar || 0));
}

function renderCategoryRows(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="3" class="text-center text-muted py-3">No category revenue found.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            html += '<tr>' +
                '<td><strong>' + escapeRoomRevHtml(row.CATEGORY || '') + '</strong><small class="d-block text-muted">' + (row.ROOM_COUNT || 0) + ' room(s) | ADR ' + formatRoomRevMoney(row.ADR || 0) + '</small></td>' +
                '<td class="text-end">' + (row.SOLD_ROOM_NIGHTS || 0) + '</td>' +
                '<td class="text-end fw-bold">' + formatRoomRevMoney(row.ROOM_REVENUE || 0) + '</td>' +
            '</tr>';
        });
    }
    $('#category_summary_body').html(html);
}

function renderRoomRevenueRows(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="10" class="text-center text-muted py-4">No room revenue found.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            html += '<tr>' +
                '<td><strong>' + escapeRoomRevHtml(row.ROOM_NUMBER || '') + '</strong><small class="d-block text-muted">' + escapeRoomRevHtml(row.CURRENT_STATUS || '') + '</small></td>' +
                '<td>' + escapeRoomRevHtml(row.ROOM_TYPE || '') + '</td>' +
                '<td>' + escapeRoomRevHtml(row.CATEGORY || '') + '</td>' +
                '<td class="text-end">' + (row.BOOKING_COUNT || 0) + '</td>' +
                '<td class="text-end">' + (row.SOLD_ROOM_NIGHTS || 0) + '</td>' +
                '<td class="text-end">' + (parseFloat(row.SOLD_PERCENT || 0)).toFixed(2) + '%</td>' +
                '<td class="text-end fw-bold">' + formatRoomRevMoney(row.ROOM_REVENUE || 0) + '</td>' +
                '<td class="text-end">' + formatRoomRevMoney(row.ADR || 0) + '</td>' +
                '<td class="text-end">' + formatRoomRevMoney(row.REVPAR || 0) + '</td>' +
                '<td class="text-center"><a class="btn btn-sm btn-outline-primary hotel-report-actions" href="' + hotelReportBookingsListUrl({ search: row.ROOM_NUMBER || '', from_date: $('#filter_from_date').val() || '', to_date: $('#filter_to_date').val() || '' }) + '">Bookings</a></td>' +
            '</tr>';
        });
    }
    $('#room_revenue_table tbody').html(html);
}

function loadRoomRevenueReport() {
    $('#room_revenue_table tbody').html('<tr><td colspan="10" class="text-center text-muted py-4">Loading room revenue...</td></tr>');
    $('#category_summary_body').html('<tr><td colspan="3" class="text-center text-muted py-3">Loading...</td></tr>');
    $.ajax({
        url: '/api/bookings/room_revenue_report',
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
            room_type: $('#filter_room_type').val() || '',
            category: $('#filter_category').val() || ''
        }),
        success: function(res) {
            roomRevenueRows = res && res.RS ? res.RS : [];
            categoryRows = res && res.CATEGORY_SUMMARY ? res.CATEGORY_SUMMARY : [];
            updateRoomRevSummary(res ? res.SUMMARY : {});
            renderCategoryRows(categoryRows);
            renderRoomRevenueRows(roomRevenueRows);
        },
        error: function() {
            roomRevenueRows = [];
            categoryRows = [];
            updateRoomRevSummary({});
            $('#category_summary_body').html('<tr><td colspan="3" class="text-center text-danger py-3">Could not load category summary.</td></tr>');
            $('#room_revenue_table tbody').html('<tr><td colspan="10" class="text-center text-danger py-4">Could not load room revenue.</td></tr>');
        }
    });
}

function exportRoomRevenueCsv() {
    var rows = [
        ['Room', 'Type', 'Category', 'Current Status', 'Bookings', 'Sold Nights', 'Occupied Nights', 'Reserved Nights', 'Sold %', 'Revenue', 'ADR', 'RevPAR']
    ];
    $.each(roomRevenueRows, function(index, row) {
        rows.push([
            row.ROOM_NUMBER || '',
            row.ROOM_TYPE || '',
            row.CATEGORY || '',
            row.CURRENT_STATUS || '',
            row.BOOKING_COUNT || 0,
            row.SOLD_ROOM_NIGHTS || 0,
            row.OCCUPIED_ROOM_NIGHTS || 0,
            row.RESERVED_ROOM_NIGHTS || 0,
            row.SOLD_PERCENT || 0,
            row.ROOM_REVENUE || 0,
            row.ADR || 0,
            row.REVPAR || 0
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
    link.download = 'room-revenue-report.csv';
    link.click();
}

$(function() {
    $('#btn_export_roomrev_csv').on('click', exportRoomRevenueCsv);
    loadRoomRevenueReport();
});
</script>
