<?php require view_path . "/global/head.php"; ?>

<style>
    .hkreport-kpi-card {
        border: 0;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
        margin-bottom: 10px;
    }
    .hkreport-kpi-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .hkreport-kpi-value {
        color: #0f172a;
        font-size: 22px;
        font-weight: 800;
    }
    .hkreport-filter-card {
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        margin-bottom: 10px;
    }
    .hkreport-note {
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
                    <h3 class="fw-bold mb-1">Housekeeping Report</h3>
                    <p class="text-muted mb-0">Room readiness, dirty rooms, last cleaned date, maintenance status, and guest context.</p>
                </div>
                <div class="col-auto">
                    <a class="btn btn-outline-primary btn-sm" href="/hmbooking/housekeeping">
                        <i class="ti ti-brush me-1"></i> Work Screen
                    </a>
                    <button class="btn btn-outline-secondary btn-sm" id="btn_export_hkreport_csv">
                        <i class="ti ti-file-spreadsheet me-1"></i> Export CSV
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        <i class="ti ti-printer me-1"></i> Print
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="loadHousekeepingReport()">
                        <i class="ti ti-refresh me-1"></i> Refresh
                    </button>
                </div>
            </div>
        </div>

        <?php require view_path . "/hotel/entry/report_print_header.php"; ?>

        <div class="row g-3 ">
            <div class="col-lg-2 col-md-4">
                <div class="card hkreport-kpi-card">
                    <div class="card-body">
                        <div class="hkreport-kpi-label">Rooms</div>
                        <div class="hkreport-kpi-value" id="kpi_room_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card hkreport-kpi-card">
                    <div class="card-body">
                        <div class="hkreport-kpi-label">Needs Cleaning</div>
                        <div class="hkreport-kpi-value" id="kpi_needs_cleaning">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card hkreport-kpi-card">
                    <div class="card-body">
                        <div class="hkreport-kpi-label">Dirty</div>
                        <div class="hkreport-kpi-value" id="kpi_dirty_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card hkreport-kpi-card">
                    <div class="card-body">
                        <div class="hkreport-kpi-label">Available</div>
                        <div class="hkreport-kpi-value" id="kpi_available_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card hkreport-kpi-card">
                    <div class="card-body">
                        <div class="hkreport-kpi-label">Occupied</div>
                        <div class="hkreport-kpi-value" id="kpi_occupied_count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <div class="card hkreport-kpi-card">
                    <div class="card-body">
                        <div class="hkreport-kpi-label">Maintenance Due</div>
                        <div class="hkreport-kpi-value" id="kpi_maintenance_due">0</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card hkreport-filter-card ">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select class="form-control" id="filter_status">
                            <option value="">All Status</option>
                            <option value="Dirty">Dirty</option>
                            <option value="CheckedOut">Checked Out</option>
                            <option value="Available">Available</option>
                            <option value="Occupied">Occupied</option>
                            <option value="CheckedIn">Checked In</option>
                            <option value="Reserved">Reserved</option>
                            <option value="Booked">Booked</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Floor</label>
                        <input type="text" class="form-control" id="filter_floor" placeholder="All">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Cleaning Filter</label>
                        <select class="form-control" id="filter_needs_only">
                            <option value="0">All Rooms</option>
                            <option value="1">Needs Cleaning Only</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-dark w-100" onclick="loadHousekeepingReport()">
                            <i class="ti ti-filter me-1"></i> Apply
                        </button>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-outline-secondary w-100" onclick="clearHousekeepingFilters()">
                            <i class="ti ti-x me-1"></i> Clear
                        </button>
                    </div>
                </div>
                <div class="hkreport-note mt-2">Dirty and checked-out rooms are treated as cleaning tasks. Mark clean from the housekeeping work screen.</div>
            </div>
        </div>

        <div class="row g-3 ">
            <div class="col-lg-3">
                <div class="card h-100">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold">Status Summary</h6>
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
                                <tbody id="status_summary_body">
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
                        <h6 class="mb-0 fw-bold">Room Details</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="housekeeping_report_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Room</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Last Cleaned</th>
                                        <th>Maintenance</th>
                                        <th>Booking</th>
                                        <th>Notes</th>
                                        <th>Priority</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="9" class="text-center text-muted py-4">Loading housekeeping report...</td></tr>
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
var housekeepingRows = [];
var housekeepingStatusRows = [];

function escapeHkReportHtml(value) {
    return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function updateHousekeepingSummary(summary) {
    summary = summary || {};
    $('#kpi_room_count').text(summary.room_count || 0);
    $('#kpi_needs_cleaning').text(summary.needs_cleaning_count || 0);
    $('#kpi_dirty_count').text(summary.dirty_count || 0);
    $('#kpi_available_count').text(summary.available_count || 0);
    $('#kpi_occupied_count').text(summary.occupied_count || 0);
    $('#kpi_maintenance_due').text(summary.maintenance_due_count || 0);
}

function renderStatusSummary(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="2" class="text-center text-muted py-3">No rooms found.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            html += '<tr><td><strong>' + escapeHkReportHtml(row.STATUS || '') + '</strong></td><td class="text-end">' + (row.ROOM_COUNT || 0) + '</td></tr>';
        });
    }
    $('#status_summary_body').html(html);
}

function renderHousekeepingRows(rows) {
    var html = '';
    if (!rows.length) {
        html = '<tr><td colspan="9" class="text-center text-muted py-4">No rooms found for this filter.</td></tr>';
    } else {
        $.each(rows, function(index, row) {
            var status = row.STATUS || '';
            var badgeClass = status === 'Dirty' ? 'bg-danger' : (status === 'Available' ? 'bg-success' : (status === 'CheckedOut' ? 'bg-warning text-dark' : 'bg-info'));
            var priorityClass = row.HOUSEKEEPING_PRIORITY === 'High' ? 'bg-danger' : (row.HOUSEKEEPING_PRIORITY === 'Medium' ? 'bg-warning text-dark' : 'bg-light text-dark border');
            var bookingText = row.BOOKING_ID > 0 ? '<strong>' + escapeHkReportHtml(row.BOOKING_CODE || ('#' + row.BOOKING_ID)) + '</strong><small class="d-block text-muted">' + escapeHkReportHtml(row.CUSTOMER_NAME || '') + '</small>' : '<span class="text-muted">-</span>';
            var cleanedText = row.LAST_CLEANED_AT ? escapeHkReportHtml(row.LAST_CLEANED_AT) + '<small class="d-block text-muted">' + escapeHkReportHtml(row.HOURS_SINCE_CLEANED || 0) + ' hr ago</small>' : '<span class="text-danger">Never cleaned</span>';
            var maintenanceText = row.LAST_MAINTENANCE_AT ? escapeHkReportHtml(row.LAST_MAINTENANCE_AT) : '<span class="text-muted">Not recorded</span>';
            html += '<tr>' +
                '<td><strong>' + escapeHkReportHtml(row.ROOM_NUMBER || '') + '</strong><small class="d-block text-muted">Floor ' + escapeHkReportHtml(row.FLOOR || '') + '</small></td>' +
                '<td>' + escapeHkReportHtml(row.TYPE || '') + '<small class="d-block text-muted">' + escapeHkReportHtml(row.CATEGORY || '') + '</small></td>' +
                '<td><span class="badge ' + badgeClass + '">' + escapeHkReportHtml(status) + '</span></td>' +
                '<td>' + cleanedText + '</td>' +
                '<td>' + maintenanceText + '</td>' +
                '<td>' + bookingText + '</td>' +
                '<td>' + escapeHkReportHtml(row.HOUSEKEEPING_NOTES || row.NOTES || '') + '</td>' +
                '<td><span class="badge ' + priorityClass + '">' + escapeHkReportHtml(row.HOUSEKEEPING_PRIORITY || '') + '</span></td>' +
                '<td class="text-center">' + hotelReportBookingActions(row.BOOKING_ID || 0, '', false) + '</td>' +
            '</tr>';
        });
    }
    $('#housekeeping_report_table tbody').html(html);
}

function loadHousekeepingReport() {
    $('#housekeeping_report_table tbody').html('<tr><td colspan="9" class="text-center text-muted py-4">Loading housekeeping report...</td></tr>');
    $('#status_summary_body').html('<tr><td colspan="2" class="text-center text-muted py-3">Loading...</td></tr>');
    $.ajax({
        url: '/api/bookings/housekeeping_report',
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
            status: $('#filter_status').val() || '',
            floor: $('#filter_floor').val() || '',
            needs_only: $('#filter_needs_only').val() || 0
        }),
        success: function(res) {
            housekeepingRows = res && res.RS ? res.RS : [];
            housekeepingStatusRows = res && res.STATUS_SUMMARY ? res.STATUS_SUMMARY : [];
            updateHousekeepingSummary(res ? res.SUMMARY : {});
            renderStatusSummary(housekeepingStatusRows);
            renderHousekeepingRows(housekeepingRows);
        },
        error: function() {
            housekeepingRows = [];
            housekeepingStatusRows = [];
            updateHousekeepingSummary({});
            $('#status_summary_body').html('<tr><td colspan="2" class="text-center text-danger py-3">Could not load summary.</td></tr>');
            $('#housekeeping_report_table tbody').html('<tr><td colspan="9" class="text-center text-danger py-4">Could not load housekeeping report.</td></tr>');
        }
    });
}

function clearHousekeepingFilters() {
    $('#filter_status').val('');
    $('#filter_floor').val('');
    $('#filter_needs_only').val('0');
    loadHousekeepingReport();
}

function exportHousekeepingCsv() {
    var rows = [
        ['Room', 'Floor', 'Type', 'Category', 'Status', 'Last Cleaned', 'Hours Since Cleaned', 'Maintenance', 'Needs Cleaning', 'Priority', 'Booking', 'Guest', 'Notes']
    ];
    $.each(housekeepingRows, function(index, row) {
        rows.push([
            row.ROOM_NUMBER || '',
            row.FLOOR || '',
            row.TYPE || '',
            row.CATEGORY || '',
            row.STATUS || '',
            row.LAST_CLEANED_AT || '',
            row.HOURS_SINCE_CLEANED || '',
            row.LAST_MAINTENANCE_AT || '',
            row.NEEDS_CLEANING || 0,
            row.HOUSEKEEPING_PRIORITY || '',
            row.BOOKING_CODE || '',
            row.CUSTOMER_NAME || '',
            row.HOUSEKEEPING_NOTES || row.NOTES || ''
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
    link.download = 'housekeeping-report.csv';
    link.click();
}

$(function() {
    $('#btn_export_hkreport_csv').on('click', exportHousekeepingCsv);
    loadHousekeepingReport();
});
</script>
