<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Google Sheets Import History</h4>
                    <h6>Review import batches, row audit and rollback created rows</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2"><a href="/tally/google_sheets_health" data-bs-toggle="tooltip" title="Health"><i class="ti ti-heartbeat"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_retry_center" data-bs-toggle="tooltip" title="Retry Center"><i class="ti ti-rotate-clockwise"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_schedule_settings" data-bs-toggle="tooltip" title="Schedule"><i class="ti ti-calendar-time"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_conflict_queue" data-bs-toggle="tooltip" title="Conflicts"><i class="ti ti-alert-triangle"></i></a></li>
                <li class="me-2"><a href="/tally/google_sheets_field_maps" data-bs-toggle="tooltip" title="Field Maps"><i class="ti ti-table"></i></a></li>
                <li class="me-2"><a data-bs-toggle="tooltip" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header">
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Import Type</label>
                        <select class="form-select" id="IMPORT_TYPE">
                            <option value="">All</option>
                            <option value="CUSTOMERS">Customers</option>
                            <option value="ITEMS">Items</option>
                            <option value="STOCK">Stock</option>
                        </select>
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
                                <th>Batch</th>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Sheet</th>
                                <th>Status</th>
                                <th class="text-end">Rows</th>
                                <th>Rollback</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card no-search mt-2" style="border-radius: 0px;">
            <div class="card-header">
                <h5 class="mb-0" id="audit_title">Row Audit</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Sheet Row</th>
                                <th>Action</th>
                                <th>Record</th>
                                <th>Status</th>
                                <th>Rollback</th>
                                <th>Error</th>
                                <th>Detail</th>
                            </tr>
                        </thead>
                        <tbody id="audit_rows">
                            <tr><td colspan="7" class="text-center text-muted">Select a batch to view row audit.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="auditDiffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="audit_diff_title">Import Row Detail</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead class="thead-light">
                            <tr><th>Field</th><th>Before</th><th>After</th></tr>
                        </thead>
                        <tbody id="audit_diff_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let importBatches = [];
    let auditRows = [];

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
        $('.datatable').DataTable({searching: false, paging: true, ordering: true, info: true});
        loadImportBatches();
        $(document).on('click', '#refresh_report,#filter_btn', (e) => {
            e.preventDefault();
            loadImportBatches();
        });
        $(document).on('click', '.view-audit', function() { loadImportAudit(parseInt($(this).data('batch') || 0)); });
        $(document).on('click', '.rollback-import-batch', function() { rollbackImportBatch(parseInt($(this).data('batch') || 0), ($(this).data('scope') || 'CREATED').toString().toUpperCase()); });
        $(document).on('click', '.view-diff', function() { showAuditDiff(parseInt($(this).data('id') || 0)); });
    });

    const badge = (status) => {
        status = (status || '').toUpperCase();
        let cls = 'bg-secondary';
        if (status === 'SUCCESS' || status === 'ROLLED_BACK') cls = 'bg-success';
        if (status === 'FAILED' || status === 'ERROR' || status === 'PARTIAL') cls = 'bg-danger';
        if (status === 'PENDING' || status === 'CONFLICT') cls = 'bg-warning';
        return `<span class="badge ${cls}">${safeText(status || '-')}</span>`;
    };

    const loadImportBatches = () => {
        $.ajax({
            url: '/api/google_sheets/import_batches',
            type: 'GET',
            headers: apiHeaders(),
            data: {IMPORT_TYPE: $('#IMPORT_TYPE').val()},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) < 0) { toastr.error('Unauthorized'); return; }
                if (json.MASSAGE === 'MIGRATION_REQUIRED') { toastr.warning('Run database migration before opening import history'); return; }
                importBatches = json.RS || [];
                renderBatches();
            },
            error: () => toastr.error('Unable to load import batches')
        });
    };

    const renderBatches = () => {
        const table = $('.datatable').DataTable();
        table.clear();
        importBatches.forEach(row => {
            const batchId = parseInt(row.ID || 0);
            const created = parseInt(row.CREATED_ROWS || 0);
            const updated = parseInt(row.UPDATED_ROWS || 0);
            const rollback = safeText(row.ROLLBACK_STATUS || 'NONE');
            const rollbackCreatedBtn = created > 0 && rollback !== 'ROLLED_BACK'
                ? `<button type="button" class="btn btn-sm btn-outline-danger rollback-import-batch me-1" data-scope="CREATED" data-batch="${batchId}">Rollback Created</button>`
                : '';
            const rollbackUpdatedBtn = updated > 0 && rollback !== 'ROLLED_BACK'
                ? `<button type="button" class="btn btn-sm btn-outline-warning rollback-import-batch" data-scope="UPDATED" data-batch="${batchId}">Rollback Updates</button>`
                : '';
            table.row.add([
                batchId,
                fmtDateTime(row.CREATE_ON),
                safeText(row.IMPORT_TYPE || ''),
                safeText(row.SHEET_NAME || ''),
                badge(row.STATUS),
                `<span class="d-block text-end">${parseInt(row.CREATED_ROWS || 0)} / ${parseInt(row.UPDATED_ROWS || 0)} / ${parseInt(row.FAILED_ROWS || 0)} / ${parseInt(row.TOTAL_ROWS || 0)}</span>`,
                badge(row.ROLLBACK_STATUS),
                `<button type="button" class="btn btn-sm btn-outline-primary view-audit me-1" data-batch="${batchId}">Audit</button>${rollbackCreatedBtn}${rollbackUpdatedBtn}`
            ]);
        });
        table.draw(false);
    };

    const loadImportAudit = (batchId) => {
        if (!batchId) return;
        $('#audit_title').text('Row Audit - Batch ' + batchId);
        $.ajax({
            url: '/api/google_sheets/import_audit',
            type: 'GET',
            headers: apiHeaders(),
            data: {BATCH_ID: batchId},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0 || Array.isArray(json.RS)) {
                    auditRows = json.RS || [];
                    renderAudit(auditRows);
                } else {
                    toastr.error(json.MASSAGE || 'Unable to load row audit');
                }
            },
            error: () => toastr.error('Unable to load row audit')
        });
    };

    const renderAudit = (rows) => {
        let html = '';
        rows.forEach(row => {
            html += `<tr>
                <td>${parseInt(row.SHEET_ROW || 0)}</td>
                <td>${safeText(row.ACTION || '')}</td>
                <td>${safeText(row.RECORD_TABLE || '')} #${parseInt(row.RECORD_ID || 0)}</td>
                <td>${badge(row.STATUS)}</td>
                <td>${badge(row.ROLLBACK_STATUS)}</td>
                <td>${safeText(row.ERROR_MESSAGE || '')}</td>
                <td><button type="button" class="btn btn-sm btn-outline-primary view-diff" data-id="${parseInt(row.ID || 0)}">Diff</button></td>
            </tr>`;
        });
        $('#audit_rows').html(html || '<tr><td colspan="7" class="text-center text-muted">No audit rows found.</td></tr>');
    };

    const showAuditDiff = (id) => {
        const row = auditRows.find(item => parseInt(item.ID || 0) === id);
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
        $('#audit_diff_title').text('Import Row Detail - Sheet Row ' + parseInt(row.SHEET_ROW || 0));
        $('#audit_diff_rows').html(html || '<tr><td colspan="3" class="text-center text-muted">No JSON detail found.</td></tr>');
        $('#auditDiffModal').modal('show');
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

    const rollbackImportBatch = (batchId, scope) => {
        scope = (scope || 'CREATED').toString().toUpperCase();
        const message = scope === 'UPDATED'
            ? 'Restore updated records from before-import audit JSON? Created rows will not be deactivated.'
            : 'Rollback records created by this import batch? Updated rows will not be reversed.';
        if (!batchId || !confirm(message)) return;
        $.ajax({
            url: '/api/google_sheets/rollback_import_batch',
            type: 'POST',
            headers: apiHeaders(),
            data: {BATCH_ID: batchId, SCOPE: scope},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rs = json.RS || {};
                    toastr.success('Rolled back: ' + parseInt(rs.ROLLED_BACK || 0) + ', Failed: ' + parseInt(rs.FAILED || 0) + ', Conflicts: ' + parseInt(rs.CONFLICTS || 0));
                    loadImportBatches();
                    loadImportAudit(batchId);
                } else {
                    toastr.error(json.MASSAGE || 'Unable to rollback import batch');
                }
            },
            error: () => toastr.error('Unable to rollback import batch')
        });
    };
</script>
