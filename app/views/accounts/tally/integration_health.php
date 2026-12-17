<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Integration Health Dashboard</h4>
                    <h6>Failed syncs, stale syncs, webhook errors and pending events across all connectors</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="row g-3 p-3" id="health_summary_cards"></div>
        <div class="px-3 pb-3" id="health_alert"></div>

        <div class="card no-search mx-3" style="border-radius: 0px;">
            <div class="card-header">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="mb-0">Connector Health</h5>
                    <select id="status_filter" class="form-select form-select-sm" style="width: 180px;">
                        <option value="">All Status</option>
                        <option value="ERROR">Error</option>
                        <option value="WARNING">Warning</option>
                        <option value="GOOD">Good</option>
                    </select>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="thead-light">
                            <tr>
                                <th>Connector</th>
                                <th>Status</th>
                                <th>Connection</th>
                                <th>Last Sync</th>
                                <th>Sync</th>
                                <th>Webhook/Event</th>
                                <th>Message</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="connector_health_body"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card no-search mx-3 mt-3" style="border-radius: 0px;">
            <div class="card-header"><h5 class="mb-0">Recent Sync Failures</h5></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="thead-light">
                            <tr>
                                <th>Connector</th>
                                <th>Sync Type</th>
                                <th>Status</th>
                                <th>Failed Rows</th>
                                <th>Message</th>
                                <th>Finished On</th>
                            </tr>
                        </thead>
                        <tbody id="recent_failure_body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let healthPayload = {};
    const apiHeaders = () => ({
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    });
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const toInt = (value) => parseInt(value || 0);
    const fmtDate = (seconds) => {
        seconds = parseInt(seconds || 0);
        return seconds ? new Date(seconds * 1000).toLocaleString() : '-';
    };
    const badge = (status) => {
        status = (status || 'WARNING').toUpperCase();
        let cls = 'bg-warning';
        if (status === 'GOOD' || status === 'CONNECTED') cls = 'bg-success';
        if (status === 'ERROR' || status === 'FAILED') cls = 'bg-danger';
        if (status === 'NOT_INSTALLED' || status === 'DISABLED' || status === 'RESOLVED') cls = 'bg-secondary';
        if (status === 'INSTALLED') cls = 'bg-info';
        return `<span class="badge ${cls}">${safeText(status)}</span>`;
    };

    $(document).ready(() => {
        loadHealth();
        $(document).on("click", "#refresh_report", (e) => {
            e.preventDefault();
            loadHealth();
        });
        $(document).on("change", "#status_filter", () => renderConnectors());
    });

    const loadHealth = () => {
        $.ajax({
            url: "/api/integrations/health",
            type: "GET",
            headers: apiHeaders(),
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
                healthPayload = json.RS || {};
                renderHealth();
            },
            error: () => toastr.error("Unable to load integration health")
        });
    };

    const renderHealth = () => {
        renderSummary();
        renderAlert();
        renderConnectors();
        renderFailures();
    };

    const renderSummary = () => {
        const s = healthPayload.SUMMARY || {};
        const cards = [
            ['Connectors', toInt(s.TOTAL), 'primary'],
            ['Errors', toInt(s.ERROR), toInt(s.ERROR) > 0 ? 'danger' : 'success'],
            ['Warnings', toInt(s.WARNING), toInt(s.WARNING) > 0 ? 'warning' : 'success'],
            ['Failed Syncs', toInt(s.FAILED_SYNCS), toInt(s.FAILED_SYNCS) > 0 ? 'danger' : 'success'],
            ['Webhook Failures', toInt(s.FAILED_WEBHOOKS), toInt(s.FAILED_WEBHOOKS) > 0 ? 'danger' : 'success'],
            ['Stale Syncs', toInt(s.STALE_SYNCS), toInt(s.STALE_SYNCS) > 0 ? 'warning' : 'success']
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
        $("#health_summary_cards").html(html);
    };

    const renderAlert = () => {
        const status = (healthPayload.OVERALL_STATUS || 'WARNING').toUpperCase();
        let cls = 'alert-warning';
        if (status === 'GOOD') cls = 'alert-success';
        if (status === 'ERROR') cls = 'alert-danger';
        $("#health_alert").html(`<div class="alert ${cls} d-flex align-items-center justify-content-between flex-wrap gap-2 mb-0">
            <div><strong>${safeText(status)}</strong> - ${safeText(healthPayload.ALERT_MESSAGE || '')}</div>
            <div class="d-flex gap-2 flex-wrap">
                <a class="btn btn-sm btn-outline-primary" href="/tally/export_health">Tally Export Health</a>
            </div>
        </div>`);
    };

    const renderConnectors = () => {
        const filter = ($("#status_filter").val() || '').toUpperCase();
        const rows = (healthPayload.CONNECTORS || []).filter((row) => !filter || (row.STATUS || '').toUpperCase() === filter);
        let html = '';
        rows.forEach((row) => {
            const syncText = `${toInt(row.FAILED_SYNCS)} failed / ${toInt(row.PENDING_SYNCS)} pending`;
            const eventText = `${toInt(row.FAILED_WEBHOOKS) + toInt(row.FAILED_EVENTS)} failed / ${toInt(row.PENDING_WEBHOOKS) + toInt(row.PENDING_EVENTS)} pending`;
            const healthUrl = row.HEALTH_URL || row.PRIMARY_URL;
            const logsUrl = row.LOGS_URL || row.PRIMARY_URL;
            const configUrl = row.CONFIG_URL;
            html += `<tr>
                <td><strong>${safeText(row.NAME)}</strong><div class="text-muted small">${safeText(row.CODE)} | ${safeText(row.CATEGORY)}</div></td>
                <td>${badge(row.STATUS)}</td>
                <td>${badge(row.CONNECTION_STATUS)}</td>
                <td>${fmtDate(row.LAST_SYNC_ON)}</td>
                <td>${safeText(syncText)}</td>
                <td>${safeText(eventText)}</td>
                <td>${safeText(row.LAST_ERROR || row.MESSAGE)}</td>
                <td>
                    <div class="d-flex gap-1 flex-wrap">
                        ${healthUrl && healthUrl !== configUrl ? `<a class="btn btn-sm btn-outline-primary" href="${safeText(healthUrl)}">Health</a>` : ''}
                        ${logsUrl && logsUrl !== configUrl ? `<a class="btn btn-sm btn-outline-secondary" href="${safeText(logsUrl)}">Logs</a>` : ''}
                        ${configUrl ? `<a class="btn btn-sm btn-outline-secondary" href="${safeText(configUrl)}">Config</a>` : ''}
                    </div>
                </td>
            </tr>`;
        });
        $("#connector_health_body").html(html || '<tr><td colspan="8" class="text-center text-muted">No connectors found.</td></tr>');
    };

    const renderFailures = () => {
        const rows = healthPayload.RECENT_FAILURES || [];
        let html = '';
        rows.forEach((row) => {
            html += `<tr>
                <td>${safeText(row.APP_CODE)}</td>
                <td>${safeText(row.SYNC_TYPE)}</td>
                <td>${badge(row.STATUS)}</td>
                <td>${toInt(row.FAILED_ROWS)}</td>
                <td>${safeText(row.MESSAGE)}</td>
                <td>${fmtDate(row.FINISHED_ON || row.STARTED_ON)}</td>
            </tr>`;
        });
        $("#recent_failure_body").html(html || '<tr><td colspan="6" class="text-center text-muted">No recent sync failures.</td></tr>');
    };
</script>
