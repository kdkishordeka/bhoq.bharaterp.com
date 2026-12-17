<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Google Sheets Schedule Settings</h4>
                    <h6>Enable automatic export and import jobs with interval controls</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2"><a href="/tally/google_sheets_health" data-bs-toggle="tooltip" title="Health"><i class="ti ti-heartbeat"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_retry_center" data-bs-toggle="tooltip" title="Retry Center"><i class="ti ti-rotate-clockwise"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_field_maps" data-bs-toggle="tooltip" title="Field Maps"><i class="ti ti-table"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_conflict_queue" data-bs-toggle="tooltip" title="Conflicts"><i class="ti ti-alert-triangle"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_readiness" data-bs-toggle="tooltip" title="Readiness"><i class="ti ti-list-check"></i></a></li>
                <li class="me-2"><a data-bs-toggle="tooltip" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="card no-search mx-3 mt-3" style="border-radius: 0px;">
            <div class="card-header">
                <div class="row g-2 align-items-end">
                    <div class="col-md-10">
                        <label class="form-label">Scheduled Sync URL</label>
                        <input type="text" class="form-control" id="CRON_URL" readonly>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-primary w-100" id="save_btn">Save Settings</button>
                    </div>
                </div>
                <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary template-btn" data-type="customer">Customer Template</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary template-btn" data-type="item">Item Template</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary template-btn" data-type="stock">Stock Template</button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Job</th>
                                <th>Type</th>
                                <th style="width:150px;">Enabled</th>
                                <th style="width:180px;">Interval Minutes</th>
                                <th>Last Run</th>
                                <th>Next Due</th>
                                <th style="width:130px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="schedule_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let scheduleJobs = [];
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
        return seconds ? new Date(seconds * 1000).toLocaleString() : '-';
    };
    const badge = (type) => {
        const cls = type === 'IMPORT' ? 'bg-info' : 'bg-primary';
        return `<span class="badge ${cls}">${safeText(type)}</span>`;
    };

    $(document).ready(() => {
        loadScheduleSettings();
        $(document).on('click', '#refresh_report', (e) => {
            e.preventDefault();
            loadScheduleSettings();
        });
        $(document).on('click', '#save_btn', saveScheduleSettings);
        $(document).on('click', '.run-now-btn', function() { runScheduleJob($(this).data('key'), this); });
        $(document).on('click', '.template-btn', function() { createTemplate($(this).data('type'), this); });
    });

    const loadScheduleSettings = () => $.ajax({
        url: '/api/google_sheets/schedule_settings',
        type: 'GET',
        headers: apiHeaders(),
        success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) < 0) { toastr.error('Unauthorized'); return; }
            if (json.MASSAGE === 'MIGRATION_REQUIRED') { toastr.warning('Run database migration before opening schedule settings'); return; }
            const rs = json.RS || {};
            $('#CRON_URL').val(rs.CRON_URL || '');
            scheduleJobs = rs.JOBS || [];
            renderScheduleRows();
        },
        error: () => toastr.error('Unable to load schedule settings')
    });

    const renderScheduleRows = () => {
        let html = '';
        scheduleJobs.forEach((job) => {
            const key = safeText(job.KEY || '');
            html += `<tr>
                <td><strong>${safeText(job.TITLE || '')}</strong><div class="text-muted small">${key}</div></td>
                <td>${badge(job.TYPE || '')}</td>
                <td>
                    <select class="form-select form-select-sm schedule-enabled" data-key="${key}" data-field="${safeText(job.ENABLED_KEY)}">
                        <option value="0" ${String(job.ENABLED) === '1' ? '' : 'selected'}>Disabled</option>
                        <option value="1" ${String(job.ENABLED) === '1' ? 'selected' : ''}>Enabled</option>
                    </select>
                </td>
                <td><input type="number" min="${parseInt(job.MIN_INTERVAL || 1)}" class="form-control form-control-sm schedule-interval" data-key="${key}" data-field="${safeText(job.INTERVAL_KEY)}" value="${parseInt(job.INTERVAL_MIN || 0)}"></td>
                <td>${fmtDateTime(job.LAST_RUN)}</td>
                <td>${String(job.ENABLED) === '1' ? fmtDateTime(job.NEXT_RUN) : '-'}</td>
                <td><button type="button" class="btn btn-sm btn-outline-success run-now-btn" data-key="${key}">Run Now</button></td>
            </tr>`;
        });
        $('#schedule_rows').html(html || '<tr><td colspan="7" class="text-center text-muted">No schedule jobs available.</td></tr>');
    };

    const saveScheduleSettings = () => {
        const data = {};
        $('.schedule-enabled,.schedule-interval').each(function() {
            data[$(this).data('field')] = $(this).val();
        });
        $('#save_btn').prop('disabled', true).text('Saving...');
        $.ajax({
            url: '/api/google_sheets/save_schedule_settings',
            type: 'POST',
            headers: apiHeaders(),
            data: data,
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success('Schedule settings saved');
                    loadScheduleSettings();
                } else {
                    toastr.error(json.MASSAGE || 'Unable to save schedule settings');
                }
            },
            error: () => toastr.error('Unable to save schedule settings'),
            complete: () => $('#save_btn').prop('disabled', false).text('Save Settings')
        });
    };

    const runScheduleJob = (jobKey, btn) => {
        if (!jobKey || !confirm('Run this Google Sheets schedule job now?')) return;
        $(btn).prop('disabled', true).text('Running...');
        $.ajax({
            url: '/api/google_sheets/run_schedule_job',
            type: 'POST',
            headers: apiHeaders(),
            data: {JOB_KEY: jobKey},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Job completed: ' + (rs.MESSAGE || 'TXN_SUCCESS'));
                    loadScheduleSettings();
                } else {
                    toastr.error(json.MASSAGE || 'Job failed');
                }
            },
            error: () => toastr.error('Job failed'),
            complete: () => $(btn).prop('disabled', false).text('Run Now')
        });
    };

    const createTemplate = (type, btn) => {
        const label = $(btn).text();
        const sheetName = templateSheetName(type);
        if (!confirm('Create header-only Google Sheets template: ' + sheetName + '?')) return;
        $(btn).prop('disabled', true).text('Creating...');
        $.ajax({
            url: '/api/google_sheets/create_' + type + '_template',
            type: 'POST',
            headers: apiHeaders(),
            data: {SHEET_NAME: sheetName},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Created template with ' + parseInt(rs.COLUMNS || 0) + ' columns');
                } else {
                    toastr.error(json.MASSAGE || 'Unable to create template');
                }
            },
            error: () => toastr.error('Unable to create template'),
            complete: () => $(btn).prop('disabled', false).text(label)
        });
    };

    const templateSheetName = (type) => {
        if (type === 'customer') return 'Customers Template';
        if (type === 'item') return 'Items Template';
        if (type === 'stock') return 'Stock Template';
        return 'Import Template';
    };
</script>
