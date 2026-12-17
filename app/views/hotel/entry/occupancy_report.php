<?php require view_path . "/global/head.php"; ?>

<style>
    .occupancy-kpi-card {
        border: 0;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
    }
    .occupancy-kpi-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .occupancy-kpi-value {
        color: #0f172a;
        font-size: 22px;
        font-weight: 800;
    }
    .occupancy-filter-card {
        border-radius: 8px;
        border: 1px solid #e5e7eb;
    }
    .occupancy-note {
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
                    <h3 class="fw-bold mb-1">Room Occupancy Report</h3>
                    <p class="text-muted mb-0">Date-wise occupied, reserved, available rooms, occupancy %, ADR, and RevPAR.</p>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-secondary btn-sm" id="btn_export_occupancy_csv">
                        <i class="ti ti-file-spreadsheet me-1"></i> Export CSV
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        <i class="ti ti-printer me-1"></i> Print
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="loadOccupancyReport()">
                        <i class="ti ti-refresh me-1"></i> Refresh
                    </button>
                </div>
            </div>
        </div>

        <?php require view_path . "/hotel/entry/report_print_header.php"; ?>

        <div class="row g-3 ">
            <div class="col-lg-2 col-md-4">
                <div class="card occupancy-kpi-card">
                    <div class="card-body">
                        <div class="occupancy-kpi-label">Rooms</div>
                        <div class="occupancy-kpi-value" id="kpi_total_rooms">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card occupancy-kpi-card">
                    <div class="card-body">
                        <div class="occupancy-kpi-label">Occupancy</div>
                        <div class="occupancy-kpi-value" id="kpi_occupancy_percent">0%</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card occupancy-kpi-card">
                    <div class="card-body">
                        <div class="occupancy-kpi-label">Sold %</div>
                        <div class="occupancy-kpi-value" id="kpi_sold_percent">0%</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card occupancy-kpi-card">
                    <div class="card-body">
                        <div class="occupancy-kpi-label">Revenue</div>
                        <div class="occupancy-kpi-value" id="kpi_expected_revenue">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card occupancy-kpi-card">
                    <div class="card-body">
                        <div class="occupancy-kpi-label">ADR</div>
                        <div class="occupancy-kpi-value" id="kpi_adr">Rs 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card occupancy-kpi-card">
                    <div class="card-body">
                        <div class="occupancy-kpi-label">RevPAR</div>
                        <div class="occupancy-kpi-value" id="kpi_revpar">Rs 0.00</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card occupancy-filter-card ">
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
                        <button class="btn btn-dark w-100" onclick="loadOccupancyReport()">
                            <i class="ti ti-filter me-1"></i> Apply
                        </button>
                    </div>
                </div>
                <div class="occupancy-note mt-2">Occupancy counts checked-in/occupied/checked-out room nights. Sold % also includes reserved future room nights.</div>
            </div>
        </div>

        <div class="row g-3 ">
            <div class="col-lg-3">
                <div class="card h-100">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold">Current Room Status</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Status</th>
                                        <th class="text-end">Rooms</th>
                                    </tr>
                                </thead>
                                <tbody id="room_status_body">
                                    <tr><td colspan="2" class="text-center text-muted py-3">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-9">
                <div class="card h-100">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold">Date-wise Occupancy</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="occupancy_report_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Date</th>
                                        <th class="text-end">Total</th>
                                        <th class="text-end">Occupied</th>
                                        <th class="text-end">Reserved</th>
                                        <th class="text-end">Available</th>
                                        <th class="text-end">Occ %</th>
                                        <th class="text-end">Sold %</th>
                                        <th class="text-end">Revenue</th>
                                        <th class="text-end">ADR</th>
                                        <th class="text-end">RevPAR</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="11" class="text-center text-muted py-4">Loading occupancy report...</td></tr>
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
var occupancyRows = [];
var roomStatusRows = [];

function formatOccupancyMoney(amount) {
    return 'Rs ' + (parseFloat(amount) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeOccupancyHtml(value) {
    return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function updateOccupancySummary(summary) {
    summary = summary || {};
    $('#kpi_total_rooms').text(summary.total_rooms || 0);
    $('#kpi_occupancy_percent').text((parseFloat(summary.occupancy_percent || 0)).toFixed(2) + '%');
    $('#kpi_sold_percent').text((parseFloat(summary.sold_percent || 0)).toFixed(2) + '%');
    $('#kpi_expected_revenue').text(formatOccupancyMoney(summary.expected_revenue || 0));
    $('#kpi_adr').text(formatOccupancyMoney(summary.adr || 0));
    $('#kpi_revpar').text(formatOccupancyMoney(summary.revpar || 0));
}

function renderRoomStatus(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="2" class="text-center text-muted py-3">No rooms found.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            html += '<tr><td><strong>' + escapeOccupancyHtml(row.STATUS || '') + '</strong></td><td class="text-end">' + (row.ROOM_COUNT || 0) + '</td></tr>';
        });
    }
    $('#room_status_body').html(html);
}

function renderOccupancyRows(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="11" class="text-center text-muted py-4">No occupancy data found.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            html += '<tr>' +
                '<td><strong>' + escapeOccupancyHtml(row.REPORT_DATE || '') + '</strong></td>' +
                '<td class="text-end">' + (row.TOTAL_ROOMS || 0) + '</td>' +
                '<td class="text-end">' + (row.OCCUPIED_ROOMS || 0) + '</td>' +
                '<td class="text-end">' + (row.RESERVED_ROOMS || 0) + '</td>' +
                '<td class="text-end">' + (row.AVAILABLE_ROOMS || 0) + '</td>' +
                '<td class="text-end">' + (parseFloat(row.OCCUPANCY_PERCENT || 0)).toFixed(2) + '%</td>' +
                '<td class="text-end">' + (parseFloat(row.SOLD_PERCENT || 0)).toFixed(2) + '%</td>' +
                '<td class="text-end">' + formatOccupancyMoney(row.EXPECTED_REVENUE || 0) + '</td>' +
                '<td class="text-end">' + formatOccupancyMoney(row.ADR || 0) + '</td>' +
                '<td class="text-end">' + formatOccupancyMoney(row.REVPAR || 0) + '</td>' +
                '<td class="text-center"><a class="btn btn-sm btn-outline-primary hotel-report-actions" href="' + hotelReportBookingsListUrl({ from_date: row.REPORT_DATE || '', to_date: row.REPORT_DATE || '' }) + '">Bookings</a></td>' +
            '</tr>';
        });
    }
    $('#occupancy_report_table tbody').html(html);
}

function loadOccupancyReport() {
    $('#occupancy_report_table tbody').html('<tr><td colspan="11" class="text-center text-muted py-4">Loading occupancy report...</td></tr>');
    $('#room_status_body').html('<tr><td colspan="2" class="text-center text-muted py-3">Loading...</td></tr>');
    $.ajax({
        url: '/api/bookings/occupancy_report',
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
            occupancyRows = res && res.RS ? res.RS : [];
            roomStatusRows = res && res.ROOM_STATUS_SUMMARY ? res.ROOM_STATUS_SUMMARY : [];
            updateOccupancySummary(res ? res.SUMMARY : {});
            renderRoomStatus(roomStatusRows);
            renderOccupancyRows(occupancyRows);
        },
        error: function() {
            occupancyRows = [];
            roomStatusRows = [];
            updateOccupancySummary({});
            $('#room_status_body').html('<tr><td colspan="2" class="text-center text-danger py-3">Could not load status.</td></tr>');
            $('#occupancy_report_table tbody').html('<tr><td colspan="11" class="text-center text-danger py-4">Could not load occupancy report.</td></tr>');
        }
    });
}

function exportOccupancyCsv() {
    var rows = [
        ['Date', 'Total Rooms', 'Occupied', 'Reserved', 'Sold', 'Available', 'Occupancy %', 'Sold %', 'Revenue', 'ADR', 'RevPAR']
    ];
    $.each(occupancyRows, function(index, row) {
        rows.push([
            row.REPORT_DATE || '',
            row.TOTAL_ROOMS || 0,
            row.OCCUPIED_ROOMS || 0,
            row.RESERVED_ROOMS || 0,
            row.SOLD_ROOMS || 0,
            row.AVAILABLE_ROOMS || 0,
            row.OCCUPANCY_PERCENT || 0,
            row.SOLD_PERCENT || 0,
            row.EXPECTED_REVENUE || 0,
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
    link.download = 'room-occupancy-report.csv';
    link.click();
}

$(function() {
    $('#btn_export_occupancy_csv').on('click', exportOccupancyCsv);
    loadOccupancyReport();
});
</script>
