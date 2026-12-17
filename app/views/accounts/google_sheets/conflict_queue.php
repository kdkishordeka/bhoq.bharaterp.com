<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Google Sheets Conflict Queue</h4>
                    <h6>Review failed import rows, rollback conflicts and pending rollback rows</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2"><a href="/tally/google_sheets_health" data-bs-toggle="tooltip" title="Health"><i class="ti ti-heartbeat"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_import_history" data-bs-toggle="tooltip" title="Import History"><i class="ti ti-history"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_retry_center" data-bs-toggle="tooltip" title="Retry Center"><i class="ti ti-rotate-clockwise"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_readiness" data-bs-toggle="tooltip" title="Readiness"><i class="ti ti-list-check"></i></a></li>
                <li class="me-2"><a data-bs-toggle="tooltip" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header">
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Issue</label>
                        <select class="form-select" id="ISSUE">
                            <option value="ALL">All Issues</option>
                            <option value="FAILED">Failed Import Rows</option>
                            <option value="CONFLICT">Rollback Conflicts</option>
                            <option value="PENDING_ROLLBACK">Pending Rollback</option>
                            <option value="IGNORED">Ignored</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Import Type</label>
                        <select class="form-select" id="IMPORT_TYPE">
                            <option value="">All Types</option>
                            <option value="CUSTOMERS">Customers</option>
                            <option value="ITEMS">Items</option>
                            <option value="STOCK">Stock</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-primary w-100" id="filter_btn">Filter</button>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <button type="button" class="btn btn-outline-primary template-btn" data-type="customer">Customer Template</button>
                        <button type="button" class="btn btn-outline-primary template-btn" data-type="item">Item Template</button>
                        <button type="button" class="btn btn-outline-primary template-btn" data-type="stock">Stock Template</button>
                        <a href="/tally/google_sheets_import_history" class="btn btn-outline-secondary">Import History</a>
                        <a href="/tally/google_sheets_retry_center" class="btn btn-outline-secondary">Retry Center</a>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="thead-light">
                            <tr>
                                <th>Batch</th>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Sheet Row</th>
                                <th>Record</th>
                                <th>Status</th>
                                <th>Rollback</th>
                                <th>Error</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="queue_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="diffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="diff_title">Row Detail</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead class="thead-light"><tr><th>Field</th><th>Before</th><th>After</th></tr></thead>
                        <tbody id="diff_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let queueRows = [];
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
    const badge = (status) => {
        status = (status || '-').toUpperCase();
        let cls = 'bg-secondary';
        if (status === 'SUCCESS' || status === 'ROLLED_BACK') cls = 'bg-success';
        if (status === 'PENDING' || status === 'CONFLICT' || status === 'PARTIAL') cls = 'bg-warning';
        if (status === 'FAILED' || status === 'ERROR') cls = 'bg-danger';
        return `<span class="badge ${cls}">${safeText(status)}</span>`;
    };

    $(document).ready(() => {
        loadQueue();
        $(document).on('click', '#refresh_report,#filter_btn', (e) => {
            e.preventDefault();
            loadQueue();
        });
        $(document).on('change', '#ISSUE,#IMPORT_TYPE', loadQueue);
        $(document).on('click', '.view-diff', function() { showDiff(parseInt($(this).data('id') || 0)); });
        $(document).on('click', '.ignore-row', function() { ignoreRow(parseInt($(this).data('id') || 0)); });
        $(document).on('click', '.rollback-row', function() { rollbackRow(parseInt($(this).data('id') || 0)); });
        $(document).on('click', '.retry-batch', function() { retryBatch(parseInt($(this).data('id') || 0)); });
        $(document).on('click', '.template-btn', function() { createTemplate($(this).data('type'), this); });
    });

    const loadQueue = () => $.ajax({
        url: '/api/google_sheets/conflict_queue',
        type: 'GET',
        headers: apiHeaders(),
        data: {ISSUE: $('#ISSUE').val(), IMPORT_TYPE: $('#IMPORT_TYPE').val()},
        success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) < 0) { toastr.error('Unauthorized'); return; }
            if (json.MASSAGE === 'MIGRATION_REQUIRED') { toastr.warning('Run database migration before opening conflict queue'); return; }
            queueRows = json.RS || [];
            renderQueue();
        },
        error: () => toastr.error('Unable to load conflict queue')
    });

    const renderQueue = () => {
        let html = '';
        queueRows.forEach(row => {
            const batchId = parseInt(row.BATCH_ID || 0);
            const rowId = parseInt(row.ID || 0);
            const canRollback = (row.STATUS || '').toUpperCase() === 'SUCCESS' && (row.ROLLBACK_STATUS || '').toUpperCase() === 'PENDING';
            const canRetry = (row.STATUS || '').toUpperCase() === 'FAILED';
            const canIgnore = (row.ROLLBACK_STATUS || '').toUpperCase() !== 'IGNORED';
            html += `<tr>
                <td>${batchId}</td>
                <td>${fmtDateTime(row.CREATE_ON)}</td>
                <td>${safeText(row.IMPORT_TYPE || '')}<div class="text-muted small">${safeText(row.SHEET_NAME || '')}</div></td>
                <td>${parseInt(row.SHEET_ROW || 0)}</td>
                <td>${safeText(row.RECORD_TABLE || '')} #${parseInt(row.RECORD_ID || 0)}</td>
                <td>${badge(row.STATUS)}</td>
                <td>${badge(row.ROLLBACK_STATUS)}</td>
                <td>${safeText(row.ERROR_MESSAGE || '')}</td>
                <td>
                    <button type="button" class="btn btn-sm btn-outline-primary view-diff me-1 mb-1" data-id="${rowId}">Diff</button>
                    ${canRollback ? `<button type="button" class="btn btn-sm btn-outline-warning rollback-row me-1 mb-1" data-id="${rowId}">Rollback Row</button>` : ''}
                    ${canRetry ? `<button type="button" class="btn btn-sm btn-outline-success retry-batch me-1 mb-1" data-id="${rowId}">Retry Batch</button>` : ''}
                    ${canIgnore ? `<button type="button" class="btn btn-sm btn-outline-dark ignore-row me-1 mb-1" data-id="${rowId}">Ignore</button>` : ''}
                    <a class="btn btn-sm btn-outline-secondary" href="/tally/google_sheets_import_history">Batch</a>
                </td>
            </tr>`;
        });
        $('#queue_rows').html(html || '<tr><td colspan="9" class="text-center text-muted">No conflict queue rows found.</td></tr>');
    };

    const showDiff = (id) => {
        const row = queueRows.find(item => parseInt(item.ID || 0) === id);
        if (!row) return;
        const before = parseJson(row.BEFORE_JSON);
        const after = parseJson(row.AFTER_JSON);
        const keys = uniqueKeys(before, after);
        let html = '';
        keys.forEach(key => {
            const beforeValue = before[key] == null ? '' : before[key];
            const afterValue = after[key] == null ? '' : after[key];
            const changed = String(beforeValue) !== String(afterValue);
            html += `<tr class="${changed ? 'table-warning' : ''}">
                <td>${safeText(key)}</td>
                <td><code>${safeText(beforeValue)}</code></td>
                <td><code>${safeText(afterValue)}</code></td>
            </tr>`;
        });
        $('#diff_title').text('Batch ' + parseInt(row.BATCH_ID || 0) + ' - Sheet Row ' + parseInt(row.SHEET_ROW || 0));
        $('#diff_rows').html(html || '<tr><td colspan="3" class="text-center text-muted">No before/after JSON available.</td></tr>');
        $('#diffModal').modal('show');
    };

    const ignoreRow = (id) => {
        if (!id || !confirm('Mark this row as ignored?')) return;
        $.ajax({
            url: '/api/google_sheets/mark_import_audit_reviewed',
            type: 'POST',
            headers: apiHeaders(),
            data: {ID: id},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success('Row ignored');
                    loadQueue();
                } else {
                    toastr.error(json.MASSAGE || 'Unable to ignore row');
                }
            },
            error: () => toastr.error('Unable to ignore row')
        });
    };

    const rollbackRow = (id) => {
        if (!id || !confirm('Rollback this single imported row?')) return;
        $.ajax({
            url: '/api/google_sheets/rollback_import_audit_row',
            type: 'POST',
            headers: apiHeaders(),
            data: {ID: id},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success('Row rolled back');
                    loadQueue();
                } else {
                    toastr.error(json.MASSAGE || 'Unable to rollback row');
                    loadQueue();
                }
            },
            error: () => toastr.error('Unable to rollback row')
        });
    };

    const retryBatch = (id) => {
        const row = queueRows.find(item => parseInt(item.ID || 0) === id);
        if (!row) return;
        const endpoint = importEndpoint(row.IMPORT_TYPE || '');
        if (!endpoint) { toastr.error('Unsupported import type'); return; }
        if (!confirm('Retry this import batch from Google Sheets?')) return;
        $.ajax({
            url: endpoint,
            type: 'POST',
            headers: apiHeaders(),
            data: {
                SPREADSHEET_ID: row.SPREADSHEET_ID || '',
                SHEET_NAME: row.SHEET_NAME || '',
                RANGE: cellRange(row.RANGE_NAME || '')
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success('Import retried');
                    loadQueue();
                } else {
                    toastr.error(json.MASSAGE || 'Retry failed');
                }
            },
            error: () => toastr.error('Retry failed')
        });
    };

    const importEndpoint = (type) => {
        type = (type || '').toUpperCase();
        if (type === 'CUSTOMERS') return '/api/google_sheets/commit_customers_import';
        if (type === 'ITEMS') return '/api/google_sheets/commit_items_import';
        if (type === 'STOCK') return '/api/google_sheets/commit_stock_import';
        return '';
    };

    const cellRange = (rangeName) => {
        rangeName = (rangeName || '').toString();
        const pos = rangeName.lastIndexOf('!');
        const range = pos >= 0 ? rangeName.substring(pos + 1) : rangeName;
        return range || 'A1:ZZ1000';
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

    const parseJson = (value) => {
        try {
            const parsed = JSON.parse(value || '{}');
            return parsed && typeof parsed === 'object' ? parsed : {};
        } catch (e) {
            return {};
        }
    };

    const uniqueKeys = (before, after) => {
        const found = {};
        Object.keys(before || {}).forEach(key => found[key] = true);
        Object.keys(after || {}).forEach(key => found[key] = true);
        return Object.keys(found).sort();
    };
</script>
