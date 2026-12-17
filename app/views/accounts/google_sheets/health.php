<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Google Sheets Health</h4>
                    <h6>Connection, exports, imports, failures and rollback conflicts</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2"><a href="/tally/google_sheets_field_maps" data-bs-toggle="tooltip" title="Field Maps"><i class="ti ti-table"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_logs" data-bs-toggle="tooltip" title="Logs"><i class="ti ti-list"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_import_history" data-bs-toggle="tooltip" title="Import History"><i class="ti ti-history"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_retry_center" data-bs-toggle="tooltip" title="Retry Center"><i class="ti ti-rotate-clockwise"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_schedule_settings" data-bs-toggle="tooltip" title="Schedule"><i class="ti ti-calendar-time"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_conflict_queue" data-bs-toggle="tooltip" title="Conflicts"><i class="ti ti-alert-triangle"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_readiness" data-bs-toggle="tooltip" title="Readiness"><i class="ti ti-list-check"></i></a></li>
                <li class="me-2"><a data-bs-toggle="tooltip" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="px-3 pt-3" id="health_alert"></div>
        <div class="row g-3 p-3" id="summary_cards"></div>

        <div class="row g-3 px-3">
            <div class="col-xl-6">
                <div class="card no-search h-100" style="border-radius: 0px;">
                    <div class="card-header"><h5 class="mb-0">Connection & Sheet Setup</h5></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <tbody id="config_rows"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="card no-search h-100" style="border-radius: 0px;">
                    <div class="card-header"><h5 class="mb-0">Last Activity</h5></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <tbody id="activity_rows"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card no-search mx-3 mt-3" style="border-radius: 0px;">
            <div class="card-header"><h5 class="mb-0">Field Map Coverage</h5></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="thead-light">
                            <tr><th>Type</th><th class="text-end">Maps</th><th class="text-end">Required</th></tr>
                        </thead>
                        <tbody id="field_map_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card no-search mx-3 mt-3" style="border-radius: 0px;">
            <div class="card-header"><h5 class="mb-0">Recent Syncs</h5></div>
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
                                <th>Message</th>
                            </tr>
                        </thead>
                        <tbody id="sync_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card no-search mx-3 mt-3 mb-3" style="border-radius: 0px;">
            <div class="card-header"><h5 class="mb-0">Recent Imports</h5></div>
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
    let healthData = {};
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
    const yesNo = (value) => parseInt(value ? 1 : 0) > 0 ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-danger">No</span>';
    const badge = (status) => {
        status = (status || '-').toUpperCase();
        let cls = 'bg-secondary';
        if (status === 'GOOD' || status === 'SUCCESS' || status === 'CONNECTED' || status === 'ROLLED_BACK') cls = 'bg-success';
        if (status === 'WARNING' || status === 'PENDING' || status === 'PARTIAL' || status === 'CONFLICT') cls = 'bg-warning';
        if (status === 'ERROR' || status === 'FAILED') cls = 'bg-danger';
        if (status === 'INSTALLED') cls = 'bg-info';
        return `<span class="badge ${cls}">${safeText(status)}</span>`;
    };

    $(document).ready(() => {
        loadHealth();
        $(document).on('click', '#refresh_report', (e) => {
            e.preventDefault();
            loadHealth();
        });
    });

    const loadHealth = () => {
        $.ajax({
            url: '/api/google_sheets/health',
            type: 'GET',
            headers: apiHeaders(),
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) < 0) { toastr.error('Unauthorized'); return; }
                if (json.MASSAGE === 'MIGRATION_REQUIRED') { toastr.warning('Run database migration before opening Google Sheets health'); return; }
                healthData = json.RS || {};
                renderHealth();
            },
            error: () => toastr.error('Unable to load Google Sheets health')
        });
    };

    const renderHealth = () => {
        renderAlert();
        renderSummary();
        renderConfig();
        renderActivity();
        renderFieldMaps();
        renderSyncs();
        renderImports();
    };

    const renderAlert = () => {
        const status = (healthData.STATUS || 'WARNING').toUpperCase();
        let cls = 'alert-warning';
        if (status === 'GOOD') cls = 'alert-success';
        if (status === 'ERROR') cls = 'alert-danger';
        $('#health_alert').html(`<div class="alert ${cls} d-flex align-items-center justify-content-between flex-wrap gap-2 mb-0">
            <div><strong>${safeText(status)}</strong> - ${safeText(healthData.MESSAGE || 'Review Google Sheets integration setup')}</div>
            <div class="d-flex gap-2 flex-wrap">
                <a class="btn btn-sm btn-outline-primary" href="/tally/google_sheets_field_maps">Field Maps</a>
                <a class="btn btn-sm btn-outline-primary" href="/tally/google_sheets_import_history">Import History</a>
                <a class="btn btn-sm btn-outline-primary" href="/tally/google_sheets_retry_center">Retry Center</a>
                <a class="btn btn-sm btn-outline-primary" href="/tally/google_sheets_schedule_settings">Schedule</a>
                <a class="btn btn-sm btn-outline-primary" href="/tally/google_sheets_conflict_queue">Conflicts</a>
                <a class="btn btn-sm btn-outline-primary" href="/tally/google_sheets_readiness">Readiness</a>
            </div>
        </div>`);
    };

    const renderSummary = () => {
        const s = healthData.SUMMARY || {};
        const cards = [
            ['Syncs', toInt(s.TOTAL_SYNCS), 'primary'],
            ['Failed Syncs', toInt(s.FAILED_SYNCS), toInt(s.FAILED_SYNCS) > 0 ? 'danger' : 'success'],
            ['Exports', toInt(s.TOTAL_EXPORTS), 'primary'],
            ['Imports', toInt(s.TOTAL_IMPORTS), 'primary'],
            ['Import Failed Rows', toInt(s.IMPORT_FAILED_ROWS), toInt(s.IMPORT_FAILED_ROWS) > 0 ? 'danger' : 'success'],
            ['Rollback Conflicts', toInt(s.ROLLBACK_CONFLICTS), toInt(s.ROLLBACK_CONFLICTS) > 0 ? 'danger' : 'success']
        ];
        let html = '';
        cards.forEach((card) => {
            html += `<div class="col-xl-2 col-md-4 col-sm-6">
                <div class="card h-100" style="border-radius:0px;">
                    <div class="card-body">
                        <div class="text-muted small">${safeText(card[0])}</div>
                        <div class="fs-5 fw-bold text-${card[2]}">${safeText(card[1])}</div>
                    </div>
                </div>
            </div>`;
        });
        $('#summary_cards').html(html);
    };

    const renderConfig = () => {
        const c = healthData.CONFIG || {};
        const conn = healthData.CONNECTION || {};
        const rows = [
            ['Connection', badge(conn.STATUS)],
            ['Auth Type', safeText(conn.AUTH_TYPE || '-')],
            ['Spreadsheet ID', safeText(c.DEFAULT_SPREADSHEET_ID || '-')],
            ['Payment Links Sheet', safeText(c.PAYMENT_LINKS_SHEET_NAME || '-')],
            ['Customers Sheet', safeText(c.CUSTOMERS_SHEET_NAME || '-')],
            ['Items Sheet', safeText(c.ITEMS_SHEET_NAME || '-')],
            ['Stock Sheet', safeText(c.STOCK_SHEET_NAME || '-')],
            ['Import Range', safeText(c.IMPORT_RANGE || '-')],
            ['Client ID', yesNo(c.HAS_CLIENT_ID)],
            ['OAuth Token', yesNo(c.HAS_ACCESS_TOKEN || c.HAS_REFRESH_TOKEN)]
        ];
        $('#config_rows').html(rows.map(row => `<tr><th style="width:220px;">${safeText(row[0])}</th><td>${row[1]}</td></tr>`).join(''));
    };

    const renderActivity = () => {
        const lastSync = healthData.LAST_SYNC || {};
        const lastExport = healthData.LAST_EXPORT || {};
        const lastImport = healthData.LAST_IMPORT || {};
        const rows = [
            ['Last Sync', `${safeText(lastSync.SYNC_TYPE || '-')} ${badge(lastSync.STATUS || '-')}`, fmtDateTime(lastSync.FINISHED_ON || lastSync.STARTED_ON)],
            ['Last Export', `${safeText(lastExport.EXPORT_TYPE || '-')} ${badge(lastExport.STATUS || '-')}`, fmtDateTime(lastExport.EXPORTED_ON || lastExport.CREATE_ON)],
            ['Last Import', `${safeText(lastImport.IMPORT_TYPE || '-')} ${badge(lastImport.STATUS || '-')}`, fmtDateTime(lastImport.CREATE_ON)],
            ['Last Error', safeText((healthData.CONNECTION || {}).LAST_ERROR || '-'), '']
        ];
        let html = '';
        rows.forEach(row => {
            html += `<tr><th style="width:160px;">${safeText(row[0])}</th><td>${row[1]}</td><td class="text-muted">${safeText(row[2])}</td></tr>`;
        });
        $('#activity_rows').html(html);
    };

    const renderFieldMaps = () => {
        const rows = healthData.FIELD_MAPS || [];
        let html = '';
        rows.forEach(row => {
            html += `<tr>
                <td>${safeText(row.EXPORT_TYPE || '')}</td>
                <td class="text-end">${toInt(row.MAPS)}</td>
                <td class="text-end">${toInt(row.REQUIRED_MAPS)}</td>
            </tr>`;
        });
        $('#field_map_rows').html(html || '<tr><td colspan="3" class="text-center text-muted">No field maps configured.</td></tr>');
    };

    const renderSyncs = () => {
        const rows = healthData.RECENT_SYNCS || [];
        let html = '';
        rows.forEach(row => {
            html += `<tr>
                <td>${fmtDateTime(row.FINISHED_ON || row.STARTED_ON)}</td>
                <td>${safeText(row.SYNC_TYPE || '')}</td>
                <td>${safeText(row.SHEET_NAME || '')}</td>
                <td>${badge(row.STATUS)}</td>
                <td class="text-end">${toInt(row.SUCCESS_ROWS)} / ${toInt(row.TOTAL_ROWS)}</td>
                <td>${safeText(row.MESSAGE || '')}</td>
            </tr>`;
        });
        $('#sync_rows').html(html || '<tr><td colspan="6" class="text-center text-muted">No sync logs found.</td></tr>');
    };

    const renderImports = () => {
        const rows = healthData.RECENT_IMPORTS || [];
        let html = '';
        rows.forEach(row => {
            html += `<tr>
                <td>${fmtDateTime(row.CREATE_ON)}</td>
                <td>${safeText(row.IMPORT_TYPE || '')}</td>
                <td>${safeText(row.SHEET_NAME || '')}</td>
                <td>${badge(row.STATUS)}</td>
                <td class="text-end">${toInt(row.CREATED_ROWS)} / ${toInt(row.UPDATED_ROWS)} / ${toInt(row.FAILED_ROWS)}</td>
                <td>${badge(row.ROLLBACK_STATUS || 'NONE')}</td>
                <td>${safeText(row.MESSAGE || '')}</td>
            </tr>`;
        });
        $('#import_rows').html(html || '<tr><td colspan="7" class="text-center text-muted">No import batches found.</td></tr>');
    };
</script>
