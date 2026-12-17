<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Google Sheets Logs</h4>
                    <h6>Track report exports pushed to Google Sheets</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <a href="/tally/google_sheets_health" data-bs-toggle="tooltip" data-bs-placement="top" title="Health"><i class="ti ti-heartbeat"></i></a>
                </li>
                <li class="me-2">
                    <a href="/tally/google_sheets_retry_center" data-bs-toggle="tooltip" data-bs-placement="top" title="Retry Center"><i class="ti ti-rotate-clockwise"></i></a>
                </li>
                <li class="me-2">
                    <a href="/tally/google_sheets_schedule_settings" data-bs-toggle="tooltip" data-bs-placement="top" title="Schedule"><i class="ti ti-calendar-time"></i></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
        </div>

        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header">
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Log Type</label>
                        <select class="form-select" id="SCHEDULED_ONLY">
                            <option value="0">All Logs</option>
                            <option value="1">Scheduled Jobs Only</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" id="STATUS_FILTER">
                            <option value="">All Status</option>
                            <option value="SUCCESS">Success</option>
                            <option value="FAILED">Failed</option>
                            <option value="PARTIAL">Partial</option>
                            <option value="PENDING">Pending</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Sync Type</label>
                        <input type="text" class="form-control" id="SYNC_TYPE_FILTER" placeholder="CRON_EXPORT_STOCK">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-primary w-100" id="filter_btn">Filter</button>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead class="thead-light">
                            <tr>
                                <th>Sl</th>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Spreadsheet</th>
                                <th>Sheet</th>
                                <th>Status</th>
                                <th class="text-end">Rows</th>
                                <th>Message</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let syncLogs = [];

    const apiHeaders = () => ({
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    });

    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const fmtDateTime = (seconds) => {
        seconds = parseInt(seconds || 0);
        if (!seconds) return '';
        return new Date(seconds * 1000).toLocaleString();
    };

    $(document).ready(() => {
        $('.datatable').DataTable({
            searching: false,
            paging: true,
            ordering: true,
            info: true
        });
        loadSyncLogs();
        $(document).on("click", "#refresh_report", (e) => {
            e.preventDefault();
            loadSyncLogs();
        });
        $(document).on("click", "#filter_btn", loadSyncLogs);
        $(document).on("change", "#SCHEDULED_ONLY,#STATUS_FILTER", loadSyncLogs);
    });

    const badge = (status) => {
        status = (status || '').toUpperCase();
        let cls = 'bg-secondary';
        if (status === 'SUCCESS') cls = 'bg-success';
        if (status === 'FAILED' || status === 'ERROR') cls = 'bg-danger';
        if (status === 'PENDING') cls = 'bg-warning';
        return `<span class="badge ${cls}">${safeText(status || '-')}</span>`;
    };

    const loadSyncLogs = () => {
        $.ajax({
            url: "/api/google_sheets/sync_logs",
            type: "GET",
            headers: apiHeaders(),
            data: {
                SCHEDULED_ONLY: $("#SCHEDULED_ONLY").val(),
                STATUS: $("#STATUS_FILTER").val(),
                SYNC_TYPE: $("#SYNC_TYPE_FILTER").val()
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) < 0) {
                    toastr.error("Unauthorized");
                    return;
                }
                if (json.MASSAGE === "MIGRATION_REQUIRED") {
                    toastr.warning("Run database migration before opening this report");
                    return;
                }
                syncLogs = json.RS || [];
                renderTable();
            },
            error: () => toastr.error("Unable to load Google Sheets logs")
        });
    };

    const renderTable = () => {
        const table = $('.datatable').DataTable();
        table.clear();
        syncLogs.forEach((row, index) => {
            table.row.add([
                index + 1,
                fmtDateTime(row.STARTED_ON),
                safeText(row.SYNC_TYPE || ''),
                safeText(row.SPREADSHEET_ID || ''),
                safeText(row.SHEET_NAME || ''),
                badge(row.STATUS),
                `<span class="d-block text-end">${parseInt(row.SUCCESS_ROWS || 0)} / ${parseInt(row.TOTAL_ROWS || 0)}</span>`,
                safeText(row.MESSAGE || '')
            ]);
        });
        table.draw(false);
    };
</script>
