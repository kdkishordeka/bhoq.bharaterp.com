<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Integration Retry Center</h4>
                    <h6>Failed sync logs, webhook failures and integration events across all connectors</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2"><a href="/tally/integration_health" data-bs-toggle="tooltip" title="Health"><i class="ti ti-heartbeat"></i></a></li>
                <li class="me-2"><a id="refresh_report" data-bs-toggle="tooltip" title="Refresh"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="row g-3 p-3" id="summary_cards"></div>

        <div class="card no-search mx-3" style="border-radius: 0px;">
            <div class="card-header">
                <div class="row g-2 align-items-center">
                    <div class="col-md-3">
                        <select id="SOURCE_FILTER" class="form-select">
                            <option value="">All Sources</option>
                            <option value="SYNC_LOG">Sync Logs</option>
                            <option value="WEBHOOK">Webhooks</option>
                            <option value="EVENT">Events</option>
                            <option value="WHATSAPP_OUTBOX">WhatsApp Outbox</option>
                            <option value="SHOPIFY_WEBHOOK">Shopify Webhooks</option>
                            <option value="FLIPKART_RETRY">Flipkart Retries</option>
                            <option value="SHIPROCKET_RETRY">Shiprocket Retries</option>
                            <option value="AMAZON_INVOICE_DOC">Amazon Invoice Docs</option>
                        </select>
                    </div>
                    <div class="col-md-3"><input id="APP_FILTER" class="form-control" placeholder="Connector code"></div>
                    <div class="col-md-2">
                        <select id="PRIORITY_FILTER" class="form-select">
                            <option value="">All Priority</option>
                            <option value="CRITICAL">Critical</option>
                            <option value="HIGH">High</option>
                            <option value="MEDIUM">Medium</option>
                            <option value="LOW">Low</option>
                        </select>
                    </div>
                    <div class="col-md-2"><button class="btn btn-primary" id="load_btn">Load</button></div>
                </div>
                <div class="row g-2 align-items-center mt-2">
                    <div class="col-md-2"><button class="btn btn-sm btn-danger w-100 bulk-retry-btn" data-priority="CRITICAL">Retry Critical</button></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-warning w-100 bulk-retry-btn" data-priority="HIGH">Retry High</button></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100" id="retry_selected_btn">Retry Selected</button></div>
                    <div class="col-md-6"><span class="text-muted small" id="bulk_retry_status"></span></div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="thead-light"><tr><th><input type="checkbox" id="select_all_retry"></th><th>Priority</th><th>Source</th><th>Connector</th><th>Type</th><th>Status</th><th>Failed</th><th>Message</th><th>Created</th><th>Action</th></tr></thead>
                        <tbody id="queue_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card no-search mx-3 mt-3" style="border-radius: 0px;">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="mb-0">Recent Retry Audit</h5>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-outline-secondary" id="export_audit">Export CSV</button>
                        <button class="btn btn-sm btn-outline-primary" id="refresh_audit">Refresh</button>
                    </div>
                </div>
                <div class="row g-2 align-items-center">
                    <div class="col-lg-2 col-md-4"><input id="AUDIT_APP" class="form-control form-control-sm" placeholder="Connector"></div>
                    <div class="col-lg-2 col-md-4">
                        <select id="AUDIT_STATUS" class="form-select form-select-sm">
                            <option value="">All Status</option>
                            <option value="SUCCESS">Success</option>
                            <option value="FAILED">Failed</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-4"><input id="AUDIT_ACTION" class="form-control form-control-sm" placeholder="Action"></div>
                    <div class="col-lg-2 col-md-4"><input id="AUDIT_FROM" type="date" class="form-control form-control-sm"></div>
                    <div class="col-lg-2 col-md-4"><input id="AUDIT_TO" type="date" class="form-control form-control-sm"></div>
                    <div class="col-lg-2 col-md-4"><button class="btn btn-sm btn-primary w-100" id="apply_audit_filter">Apply</button></div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="row g-3 p-3" id="audit_summary_cards"></div>
                <div class="row g-3 px-3 pb-3">
                    <div class="col-lg-6">
                        <div class="table-responsive border">
                            <table class="table mb-0">
                                <thead class="thead-light"><tr><th>Connector</th><th>Total</th><th>Failed</th><th>Success Rate</th><th>Last Retry</th></tr></thead>
                                <tbody id="audit_connector_rows"></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="table-responsive border">
                            <table class="table mb-0">
                                <thead class="thead-light"><tr><th>Action</th><th>Total</th><th>Failed</th><th>Success Rate</th><th>Top Source</th></tr></thead>
                                <tbody id="audit_action_rows"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="thead-light"><tr><th>Time</th><th>Connector</th><th>Action</th><th>Status</th><th>Reference</th><th>Message</th><th>User</th></tr></thead>
                        <tbody id="audit_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="bulkResultModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bulk_result_title">Bulk Retry Results</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="thead-light"><tr><th>Connector</th><th>Action</th><th>Priority</th><th>Status</th><th>Reference</th><th>Message</th></tr></thead>
                        <tbody id="bulk_result_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="auditDrillModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="audit_drill_title">Retry Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="thead-light"><tr><th>Time</th><th>Connector</th><th>Action</th><th>Status</th><th>Reference</th><th>Message</th><th>User</th></tr></thead>
                        <tbody id="audit_drill_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let queueRows = [];
    let auditRows = [];
    let bulkRetryRunning = false;
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const esc = (value) => $('<div>').text(value == null ? '' : value).html();
    const toInt = (value) => parseInt(value || 0);
    const fmt = (seconds) => { seconds = toInt(seconds); return seconds ? new Date(seconds * 1000).toLocaleString() : '-'; };
    const badge = (status) => {
        status = (status || '').toUpperCase();
        let cls = 'bg-secondary';
        if (status === 'FAILED' || status === 'ERROR') cls = 'bg-danger';
        if (status === 'PARTIAL') cls = 'bg-warning';
        return `<span class="badge ${cls}">${esc(status)}</span>`;
    };
    const priorityBadge = (row) => {
        const label = (row.PRIORITY_LABEL || 'LOW').toUpperCase();
        let cls = 'bg-secondary';
        if (label === 'CRITICAL') cls = 'bg-danger';
        if (label === 'HIGH') cls = 'bg-warning';
        if (label === 'MEDIUM') cls = 'bg-info';
        return `<span class="badge ${cls}" title="${esc(row.PRIORITY_REASON || '')}">${esc(label)}</span>`;
    };
    const cooldownText = (row) => {
        const seconds = toInt(row.COOLDOWN_SECONDS);
        if (seconds <= 0) return '';
        const minutes = Math.ceil(seconds / 60);
        return 'Cooldown ' + minutes + 'm';
    };

    $(document).ready(() => {
        loadQueue();
        loadAudit();
        $(document).on('click', '#refresh_report,#load_btn', loadQueue);
        $(document).on('click', '#refresh_audit,#apply_audit_filter', loadAudit);
        $(document).on('click', '#export_audit', exportAuditCsv);
        $(document).on('click', '.audit-drill', function() {
            showAuditDrill($(this).data('type'), $(this).data('key'));
        });
        $(document).on('click', '.resolve-btn', function() {
            markResolved($(this).data('source'), $(this).data('id'));
        });
        $(document).on('click', '.retry-btn', function() {
            retryRow($(this).data('idx'));
        });
        $(document).on('click', '.bulk-retry-btn', function() {
            bulkRetryByPriority($(this).data('priority'));
        });
        $(document).on('click', '#retry_selected_btn', bulkRetrySelected);
        $(document).on('change', '#select_all_retry', function() {
            $('.retry-select:not(:disabled)').prop('checked', $(this).is(':checked'));
        });
    });

    const loadQueue = () => {
        $.ajax({
            url: '/api/integrations/retry_queue',
            type: 'GET',
            headers: apiHeaders(),
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) < 0) { toastr.error('Unauthorized'); return; }
                if (json.MASSAGE === 'MIGRATION_REQUIRED') { toastr.warning('Run database migration first'); return; }
                queueRows = json.RS || [];
                renderSummary();
                renderRows();
            },
            error: () => toastr.error('Unable to load retry queue')
        });
    };

    const loadAudit = () => {
        $.ajax({
            url: '/api/integrations/retry_audit',
            type: 'GET',
            headers: apiHeaders(),
            data: auditFilters(),
            success: (resp) => {
                const json = JSON.parse(resp);
                auditRows = json.RS || [];
                renderAuditSummary();
                renderAudit();
            },
            error: () => toastr.error('Unable to load retry audit')
        });
    };

    const auditFilters = () => ({
        APP_CODE: ($('#AUDIT_APP').val() || '').toUpperCase(),
        STATUS: ($('#AUDIT_STATUS').val() || '').toUpperCase(),
        ACTION: ($('#AUDIT_ACTION').val() || '').toUpperCase(),
        DATE_FROM: $('#AUDIT_FROM').val() || '',
        DATE_TO: $('#AUDIT_TO').val() || ''
    });

    const filteredRows = () => {
        const source = ($('#SOURCE_FILTER').val() || '').toUpperCase();
        const app = ($('#APP_FILTER').val() || '').toUpperCase();
        const priority = ($('#PRIORITY_FILTER').val() || '').toUpperCase();
        return queueRows.filter((row) => {
            if (source && row.SOURCE !== source) return false;
            if (app && (row.APP_CODE || '').toUpperCase().indexOf(app) < 0) return false;
            if (priority && (row.PRIORITY_LABEL || '').toUpperCase() !== priority) return false;
            return true;
        });
    };

    const renderSummary = () => {
        const total = queueRows.length;
        const sync = queueRows.filter(r => r.SOURCE === 'SYNC_LOG').length;
        const webhook = queueRows.filter(r => r.SOURCE === 'WEBHOOK').length;
        const event = queueRows.filter(r => r.SOURCE === 'EVENT').length;
        const critical = queueRows.filter(r => (r.PRIORITY_LABEL || '').toUpperCase() === 'CRITICAL').length;
        const high = queueRows.filter(r => (r.PRIORITY_LABEL || '').toUpperCase() === 'HIGH').length;
        const failedRows = queueRows.reduce((sum, r) => sum + toInt(r.FAILED_ROWS), 0);
        const cards = [['Total Queue', total, 'primary'], ['Critical', critical, critical ? 'danger' : 'success'], ['High', high, high ? 'warning' : 'success'], ['Sync Logs', sync, 'danger'], ['Webhooks', webhook, 'warning'], ['Events', event, 'warning'], ['Failed Rows', failedRows, failedRows ? 'danger' : 'success']];
        let html = '';
        cards.forEach(card => html += `<div class="col-xl col-md-3 col-sm-6"><div class="card h-100" style="border-radius:0;"><div class="card-body"><div class="text-muted small">${esc(card[0])}</div><div class="fs-5 fw-bold text-${card[2]}">${esc(card[1])}</div></div></div></div>`);
        $('#summary_cards').html(html);
    };

    const renderRows = () => {
        let html = '';
        filteredRows().forEach(row => {
            const key = rowKey(row);
            const canRetry = isRetryAllowed(row);
            html += `<tr>
                <td><input type="checkbox" class="retry-select" value="${esc(key)}" ${canRetry ? '' : 'disabled'}></td>
                <td>${priorityBadge(row)}<br><small class="text-muted">${toInt(row.PRIORITY_SCORE)}</small></td>
                <td>${esc(row.SOURCE)}</td>
                <td>${esc(row.APP_CODE)}</td>
                <td>${esc(row.TYPE)}</td>
                <td>${badge(row.STATUS)}</td>
                <td>${toInt(row.FAILED_ROWS)}</td>
                <td>${esc(row.MESSAGE)}</td>
                <td>${fmt(row.CREATED_ON)}</td>
                <td>
                    <div class="d-flex gap-1 flex-wrap">
                        ${row.OPEN_URL ? `<a class="btn btn-sm btn-outline-primary" href="${esc(row.OPEN_URL)}">Open</a>` : ''}
                        ${retryButton(row)}
                        <button class="btn btn-sm btn-outline-success resolve-btn" data-source="${esc(row.SOURCE)}" data-id="${esc(row.ID)}">Mark Resolved</button>
                    </div>
                </td>
            </tr>`;
        });
        $('#queue_rows').html(html || '<tr><td colspan="10" class="text-center text-muted">No failed integration work found.</td></tr>');
        $('#select_all_retry').prop('checked', false);
    };

    const rowKey = (row) => (row.SOURCE || '') + ':' + toInt(row.ID);
    const isRetryAllowed = (row) => (row.ACTION || '') === 'RETRY' && row.RETRY_URL && toInt(row.RETRY_ALLOWED) !== 0;

    const retryButton = (row) => {
        const idx = queueRows.findIndex(item => item.SOURCE === row.SOURCE && parseInt(item.ID || 0) === parseInt(row.ID || 0));
        if ((row.ACTION || '') === 'RETRY' && row.RETRY_URL && toInt(row.RETRY_ALLOWED) === 0) {
            return `<button class="btn btn-sm btn-outline-secondary" disabled title="${esc(row.COOLDOWN_MESSAGE || '')}">${esc(cooldownText(row) || 'Cooldown')}</button>`;
        }
        if (isRetryAllowed(row)) {
            return `<button class="btn btn-sm btn-primary retry-btn" data-idx="${idx}">${esc(row.RETRY_LABEL || 'Retry')}</button>`;
        }
        return '';
    };

    const renderAudit = () => {
        let html = '';
        auditRows.forEach(row => {
            html += auditRowHtml(row);
        });
        $('#audit_rows').html(html || '<tr><td colspan="7" class="text-center text-muted">No retry audit entries found.</td></tr>');
    };

    const retryAction = (row) => (row.SYNC_TYPE || '').replace('GLOBAL_RETRY_', '') || '-';
    const successRate = (success, total) => total > 0 ? Math.round((success / total) * 100) + '%' : '0%';
    const sourceLabel = (row) => (row.REFERENCE_TYPE || '-') + (row.REFERENCE_ID ? ' #' + row.REFERENCE_ID : '');

    const groupedAudit = (keyFn) => {
        const groups = {};
        auditRows.forEach(row => {
            const key = keyFn(row) || '-';
            if (!groups[key]) {
                groups[key] = {key: key, total: 0, success: 0, failed: 0, last: 0, sources: {}};
            }
            const group = groups[key];
            const status = (row.STATUS || '').toUpperCase();
            const source = sourceLabel(row);
            const time = toInt(row.FINISHED_ON || row.STARTED_ON);
            group.total += 1;
            if (status === 'SUCCESS') group.success += 1;
            if (status === 'FAILED' || status === 'ERROR') group.failed += 1;
            if (time > group.last) group.last = time;
            group.sources[source] = (group.sources[source] || 0) + 1;
        });
        return Object.keys(groups).map(key => groups[key]).sort((a, b) => b.failed - a.failed || b.total - a.total || b.last - a.last);
    };

    const topSource = (group) => {
        let top = '-';
        let count = 0;
        Object.keys(group.sources || {}).forEach(source => {
            if (group.sources[source] > count) {
                top = source;
                count = group.sources[source];
            }
        });
        return top;
    };

    const renderAuditSummary = () => {
        const total = auditRows.length;
        const success = auditRows.filter(row => (row.STATUS || '').toUpperCase() === 'SUCCESS').length;
        const failed = auditRows.filter(row => ['FAILED', 'ERROR'].indexOf((row.STATUS || '').toUpperCase()) >= 0).length;
        const last = auditRows.reduce((max, row) => Math.max(max, toInt(row.FINISHED_ON || row.STARTED_ON)), 0);
        const cards = [['Audit Rows', total, 'primary'], ['Successful', success, 'success'], ['Failed', failed, failed ? 'danger' : 'success'], ['Success Rate', successRate(success, total), failed ? 'warning' : 'success'], ['Last Retry', fmt(last), 'secondary']];
        let cardHtml = '';
        cards.forEach(card => cardHtml += `<div class="col-xl col-md-3 col-sm-6"><div class="border h-100 p-3"><div class="text-muted small">${esc(card[0])}</div><div class="fs-6 fw-bold text-${card[2]}">${esc(card[1])}</div></div></div>`);
        $('#audit_summary_cards').html(cardHtml);

        let connectorHtml = '';
        groupedAudit(row => row.APP_CODE).slice(0, 10).forEach(group => {
            connectorHtml += `<tr class="audit-drill" data-type="connector" data-key="${esc(group.key)}" style="cursor:pointer;"><td>${esc(group.key)}</td><td>${group.total}</td><td>${group.failed}</td><td>${successRate(group.success, group.total)}</td><td>${fmt(group.last)}</td></tr>`;
        });
        $('#audit_connector_rows').html(connectorHtml || '<tr><td colspan="5" class="text-center text-muted">No connector summary found.</td></tr>');

        let actionHtml = '';
        groupedAudit(retryAction).slice(0, 10).forEach(group => {
            actionHtml += `<tr class="audit-drill" data-type="action" data-key="${esc(group.key)}" style="cursor:pointer;"><td>${esc(group.key)}</td><td>${group.total}</td><td>${group.failed}</td><td>${successRate(group.success, group.total)}</td><td>${esc(topSource(group))}</td></tr>`;
        });
        $('#audit_action_rows').html(actionHtml || '<tr><td colspan="5" class="text-center text-muted">No action summary found.</td></tr>');
    };

    const auditRowHtml = (row) => `<tr>
        <td>${fmt(row.FINISHED_ON || row.STARTED_ON)}</td>
        <td>${esc(row.APP_CODE)}</td>
        <td>${esc(retryAction(row))}</td>
        <td>${badge(row.STATUS)}</td>
        <td>${esc(sourceLabel(row))}</td>
        <td>${esc(row.MESSAGE)}</td>
        <td>${esc(row.CREATE_BY)}</td>
    </tr>`;

    const showAuditDrill = (type, key) => {
        key = key == null ? '' : String(key);
        let rows = auditRows.filter(row => type === 'connector' ? (row.APP_CODE || '') === key : retryAction(row) === key);
        const failedRows = rows.filter(row => ['FAILED', 'ERROR'].indexOf((row.STATUS || '').toUpperCase()) >= 0);
        if (failedRows.length > 0) {
            rows = failedRows;
        }
        $('#audit_drill_title').text((type === 'connector' ? 'Connector' : 'Action') + ' Retry Details: ' + key);
        $('#audit_drill_rows').html(rows.map(auditRowHtml).join('') || '<tr><td colspan="7" class="text-center text-muted">No matching retry audit rows found.</td></tr>');
        const modal = new bootstrap.Modal(document.getElementById('auditDrillModal'));
        modal.show();
    };

    const retryRow = (idx) => {
        const row = queueRows[idx] || {};
        if (!row.RETRY_URL) {
            toastr.warning('Retry endpoint not available for this row');
            return;
        }
        if (!isRetryAllowed(row)) {
            toastr.warning(row.COOLDOWN_MESSAGE || 'Retry is temporarily locked');
            return;
        }
        retrySingleRow(row, () => {
            loadQueue();
            loadAudit();
        });
    };

    const retrySingleRow = (row, done) => {
        $.ajax({
            url: row.RETRY_URL,
            type: 'POST',
            headers: apiHeaders(),
            data: row.RETRY_DATA || {ID: row.ID},
            success: (resp) => {
                const json = JSON.parse(resp);
                writeRetryAudit(row, json, done);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success('Retry completed');
                } else {
                    toastr.error(json.MASSAGE || 'Retry failed');
                }
            },
            error: () => {
                writeRetryAudit(row, {SUCCESS: 0, MASSAGE: 'Retry request failed'}, done);
                toastr.error('Retry failed');
            }
        });
    };

    const retryableRows = (rows) => rows.filter(row => isRetryAllowed(row));

    const bulkRetryByPriority = (priority) => {
        const label = (priority || '').toUpperCase();
        const rows = retryableRows(queueRows.filter(row => (row.PRIORITY_LABEL || '').toUpperCase() === label));
        runBulkRetry(rows, label);
    };

    const bulkRetrySelected = () => {
        const selected = {};
        $('.retry-select:checked').each(function() { selected[$(this).val()] = true; });
        const rows = retryableRows(queueRows.filter(row => selected[rowKey(row)]));
        runBulkRetry(rows, 'selected');
    };

    const setBulkState = (running, text) => {
        bulkRetryRunning = running;
        $('.bulk-retry-btn,#retry_selected_btn,.retry-btn').prop('disabled', running);
        $('#bulk_retry_status').text(text || '');
    };

    const runBulkRetry = (rows, label) => {
        if (bulkRetryRunning) {
            toastr.warning('Bulk retry already running');
            return;
        }
        if (!rows.length) {
            toastr.warning('No retryable rows found');
            return;
        }
        if (!confirm('Retry ' + rows.length + ' ' + label + ' row(s)?')) {
            return;
        }
        let success = 0;
        let failed = 0;
        const results = [];
        setBulkState(true, 'Bulk retry running: 0 / ' + rows.length);
        const next = (index) => {
            if (index >= rows.length) {
                setBulkState(false, 'Bulk retry complete. Success: ' + success + ', Failed: ' + failed);
                showBulkResults(label, results, success, failed);
                toastr.success('Bulk retry complete. Success: ' + success + ', Failed: ' + failed);
                loadQueue();
                loadAudit();
                return;
            }
            const row = rows[index];
            $('#bulk_retry_status').text('Bulk retry running: ' + (index + 1) + ' / ' + rows.length + ' (' + (row.RETRY_LABEL || 'Retry') + ')');
            $.ajax({
                url: row.RETRY_URL,
                type: 'POST',
                headers: apiHeaders(),
                data: row.RETRY_DATA || {ID: row.ID},
                success: (resp) => {
                    const json = JSON.parse(resp);
                    const ok = parseInt(json.SUCCESS || 0) > 0;
                    if (ok) success += 1; else failed += 1;
                    results.push({row: row, success: ok, message: json.MASSAGE || (ok ? 'Retry completed' : 'Retry failed')});
                    writeRetryAudit(row, json, () => next(index + 1));
                },
                error: () => {
                    failed += 1;
                    results.push({row: row, success: false, message: 'Retry request failed'});
                    writeRetryAudit(row, {SUCCESS: 0, MASSAGE: 'Retry request failed'}, () => next(index + 1));
                }
            });
        };
        next(0);
    };

    const showBulkResults = (label, results, success, failed) => {
        $('#bulk_result_title').text('Bulk Retry Results: ' + label + ' | Success: ' + success + ' | Failed: ' + failed);
        let html = '';
        results.forEach(item => {
            const row = item.row || {};
            html += `<tr>
                <td>${esc(row.APP_CODE)}</td>
                <td>${esc((row.RETRY_LABEL || 'Retry').replace(/^Retry\s+/i, ''))}</td>
                <td>${priorityBadge(row)}</td>
                <td>${badge(item.success ? 'SUCCESS' : 'FAILED')}</td>
                <td>${esc(row.SOURCE)} #${esc(row.ID)}</td>
                <td>${esc(item.message)}</td>
            </tr>`;
        });
        $('#bulk_result_rows').html(html || '<tr><td colspan="6" class="text-center text-muted">No bulk retry results found.</td></tr>');
        const modal = new bootstrap.Modal(document.getElementById('bulkResultModal'));
        modal.show();
    };

    const writeRetryAudit = (row, json, done) => {
        const label = (row.RETRY_LABEL || 'Retry').replace(/^Retry\s+/i, '');
        $.ajax({
            url: '/api/integrations/retry_audit_log',
            type: 'POST',
            headers: apiHeaders(),
            data: {
                APP_CODE: row.APP_CODE,
                SOURCE: row.SOURCE,
                ID: row.ID,
                ACTION: label,
                SUCCESS: parseInt(json.SUCCESS || 0) > 0 ? 1 : 0,
                MESSAGE: json.MASSAGE || 'Retry completed'
            },
            complete: () => { if (typeof done === 'function') done(); }
        });
    };

    const csvCell = (value) => {
        value = value == null ? '' : String(value);
        return '"' + value.replace(/"/g, '""') + '"';
    };

    const exportAuditCsv = () => {
        if (!auditRows.length) {
            toastr.warning('No audit rows to export');
            return;
        }
        const headers = ['Time', 'Connector', 'Action', 'Status', 'Reference Type', 'Reference ID', 'Message', 'User'];
        const lines = [headers.map(csvCell).join(',')];
        auditRows.forEach(row => {
            lines.push([
                fmt(row.FINISHED_ON || row.STARTED_ON),
                row.APP_CODE || '',
                (row.SYNC_TYPE || '').replace('GLOBAL_RETRY_', ''),
                row.STATUS || '',
                row.REFERENCE_TYPE || '',
                row.REFERENCE_ID || '',
                row.MESSAGE || '',
                row.CREATE_BY || ''
            ].map(csvCell).join(','));
        });
        const blob = new Blob([lines.join('\n')], {type: 'text/csv;charset=utf-8;'});
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'integration_retry_audit.csv';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    };

    const markResolved = (source, id) => {
        if (!confirm('Mark this integration issue as resolved?')) return;
        $.ajax({
            url: '/api/integrations/mark_resolved',
            type: 'POST',
            headers: apiHeaders(),
            data: {SOURCE: source, ID: id},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success('Marked resolved');
                    loadQueue();
                } else {
                    toastr.error(json.MASSAGE || 'Unable to mark resolved');
                }
            },
            error: () => toastr.error('Unable to mark resolved')
        });
    };
</script>
