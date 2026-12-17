<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Google Sheets Retry Center</h4>
                    <h6>Replay failed exports and failed or partial imports</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2"><a href="/tally/google_sheets_health" data-bs-toggle="tooltip" title="Health"><i class="ti ti-heartbeat"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_logs" data-bs-toggle="tooltip" title="Logs"><i class="ti ti-list"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_import_history" data-bs-toggle="tooltip" title="Import History"><i class="ti ti-history"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_schedule_settings" data-bs-toggle="tooltip" title="Schedule"><i class="ti ti-calendar-time"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_conflict_queue" data-bs-toggle="tooltip" title="Conflicts"><i class="ti ti-alert-triangle"></i></a></li>
                <li class="me-2"><a data-bs-toggle="tooltip" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="card no-search mx-3 mt-3" style="border-radius: 0px;">
            <div class="card-header">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="mb-0">Export Retries</h5>
                    <span class="badge bg-secondary" id="export_count">0</span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Sheet</th>
                                <th>Status</th>
                                <th class="text-end">Rows</th>
                                <th>Error</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="export_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card no-search mx-3 mt-3 mb-3" style="border-radius: 0px;">
            <div class="card-header">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="mb-0">Import Replays</h5>
                    <span class="badge bg-secondary" id="import_count">0</span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Sheet</th>
                                <th>Status</th>
                                <th class="text-end">Created / Updated / Failed</th>
                                <th>Rollback</th>
                                <th>Message</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="import_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let retryExports = [];
    let retryImports = [];
    const apiHeaders = () => ({
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    });
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const toInt = (value) => parseInt(value || 0);
    const fmtDateTime = (seconds) => {
        seconds = parseInt(seconds || 0);
        return seconds ? new Date(seconds * 1000).toLocaleString() : '-';
    };
    const badge = (status) => {
        status = (status || '-').toUpperCase();
        let cls = 'bg-secondary';
        if (status === 'SUCCESS' || status === 'ROLLED_BACK') cls = 'bg-success';
        if (status === 'PENDING' || status === 'PARTIAL' || status === 'CONFLICT') cls = 'bg-warning';
        if (status === 'FAILED' || status === 'ERROR') cls = 'bg-danger';
        return `<span class="badge ${cls}">${safeText(status)}</span>`;
    };

    $(document).ready(() => {
        loadRetryCenter();
        $(document).on('click', '#refresh_report', (e) => {
            e.preventDefault();
            loadRetryCenter();
        });
        $(document).on('click', '.retry-export', function() { retryExport(toInt($(this).data('index')), this); });
        $(document).on('click', '.replay-import', function() { replayImport(toInt($(this).data('index')), this); });
    });

    const loadRetryCenter = () => {
        $.ajax({
            url: '/api/google_sheets/retry_center',
            type: 'GET',
            headers: apiHeaders(),
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) < 0) { toastr.error('Unauthorized'); return; }
                if (json.MASSAGE === 'MIGRATION_REQUIRED') { toastr.warning('Run database migration before opening retry center'); return; }
                const rs = json.RS || {};
                retryExports = rs.EXPORTS || [];
                retryImports = rs.IMPORTS || [];
                renderExports();
                renderImports();
            },
            error: () => toastr.error('Unable to load retry center')
        });
    };

    const renderExports = () => {
        $('#export_count').text(retryExports.length);
        let html = '';
        retryExports.forEach((row, index) => {
            const disabled = row.RETRY_URL ? '' : 'disabled';
            html += `<tr>
                <td>${fmtDateTime(row.UPDATE_ON || row.CREATE_ON)}</td>
                <td>${safeText(row.EXPORT_TYPE || '')}</td>
                <td>${safeText(row.SHEET_NAME || '')}</td>
                <td>${badge(row.STATUS)}</td>
                <td class="text-end">${toInt(row.ROW_COUNT)}</td>
                <td>${safeText(row.LAST_ERROR || '')}</td>
                <td><button type="button" class="btn btn-sm btn-outline-primary retry-export" data-index="${index}" ${disabled}>Retry Export</button></td>
            </tr>`;
        });
        $('#export_rows').html(html || '<tr><td colspan="7" class="text-center text-muted">No failed exports found.</td></tr>');
    };

    const renderImports = () => {
        $('#import_count').text(retryImports.length);
        let html = '';
        retryImports.forEach((row, index) => {
            const disabled = row.RETRY_URL ? '' : 'disabled';
            html += `<tr>
                <td>${fmtDateTime(row.UPDATE_ON || row.CREATE_ON)}</td>
                <td>${safeText(row.IMPORT_TYPE || '')}</td>
                <td>${safeText(row.SHEET_NAME || '')}</td>
                <td>${badge(row.STATUS)}</td>
                <td class="text-end">${toInt(row.CREATED_ROWS)} / ${toInt(row.UPDATED_ROWS)} / ${toInt(row.FAILED_ROWS)}</td>
                <td>${badge(row.ROLLBACK_STATUS || 'NONE')}</td>
                <td>${safeText(row.MESSAGE || '')}</td>
                <td><button type="button" class="btn btn-sm btn-outline-danger replay-import" data-index="${index}" ${disabled}>Replay Import</button></td>
            </tr>`;
        });
        $('#import_rows').html(html || '<tr><td colspan="8" class="text-center text-muted">No failed or partial imports found.</td></tr>');
    };

    const retryExport = (index, btn) => {
        const row = retryExports[index] || {};
        if (!row.RETRY_URL || !confirm('Retry this Google Sheets export?')) return;
        runReplay(row.RETRY_URL, row.RETRY_PAYLOAD || {}, btn, 'Retry Export', 'Export retry started');
    };

    const replayImport = (index, btn) => {
        const row = retryImports[index] || {};
        if (!row.RETRY_URL || !confirm('Replay this import? This can create a new import batch. Preview/fix sheet rows first if needed.')) return;
        runReplay(row.RETRY_URL, row.RETRY_PAYLOAD || {}, btn, 'Replay Import', 'Import replay started');
    };

    const runReplay = (url, data, btn, label, okMessage) => {
        $(btn).prop('disabled', true).text('Running...');
        $.ajax({
            url: url,
            type: 'POST',
            headers: apiHeaders(),
            data: data,
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success(okMessage);
                    loadRetryCenter();
                } else {
                    toastr.error(json.MASSAGE || 'Replay failed');
                }
            },
            error: () => toastr.error('Replay failed'),
            complete: () => $(btn).prop('disabled', false).text(label)
        });
    };
</script>
