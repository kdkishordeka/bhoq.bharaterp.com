<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>Outlook Health</h4><h6>Connection, delivery, sync, and retry status</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><a href="/tally/outlook_config" class="btn btn-sm btn-outline-primary">Config</a></li>
                <li class="me-2"><a href="/tally/outlook_outbox" class="btn btn-sm btn-outline-secondary">Outbox</a></li>
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-warning" id="retry_failed_btn">Retry Failed</button></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header" style="padding: 10px;">
                <div class="row" id="summary_cards"></div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0"><thead class="thead-light"><tr><th>Check</th><th>Status</th><th>Message</th><th>Detail</th></tr></thead><tbody id="checks_body"></tbody></table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const fmtDate = (seconds) => { seconds = parseInt(seconds || 0); return seconds ? new Date(seconds * 1000).toLocaleString() : '-'; };
    const badge = (status) => {
        status = (status || '').toUpperCase();
        let cls = status === 'PASS' || status === 'READY' || status === 'CONNECTED' ? 'bg-success' : 'bg-danger';
        return `<span class="badge ${cls}">${safeText(status || '-')}</span>`;
    };
    $(document).ready(() => {
        loadHealth();
        $(document).on("click", "#refresh_report", loadHealth);
        $(document).on("click", "#retry_failed_btn", retryFailed);
    });
    const card = (title, value, extra) => `<div class="col-md-3 mb-2"><div class="border rounded p-2 h-100"><div class="text-muted small">${safeText(title)}</div><div class="fs-5 fw-bold">${safeText(value)}</div><div class="small">${safeText(extra || '')}</div></div></div>`;
    const loadHealth = () => {
        $.ajax({url: "/api/outlook/health", type: "POST", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening Outlook health"); return; }
            const rs = json.RS || {};
            const outbox = rs.OUTBOX || {};
            const messages = rs.MESSAGES || {};
            const logs = rs.SYNC_LOGS || {};
            const templates = rs.TEMPLATES || {};
            $("#summary_cards").html(
                card("Overall", rs.OVERALL_STATUS || "-", "Sender: " + ((rs.CONFIG || {}).SENDER_EMAIL || "-")) +
                card("Outbox", "Failed " + parseInt(outbox.FAILED || 0), "Queued " + parseInt(outbox.QUEUED || 0) + ", Sent " + parseInt(outbox.SENT || 0)) +
                card("Templates", parseInt(templates.TOTAL || 0), "Reusable email copy") +
                card("Messages", parseInt(messages.TOTAL || 0), "Last: " + fmtDate(messages.LAST_MESSAGE_ON)) +
                card("Sync Logs", "Failed " + parseInt(logs.FAILED || 0), "Last: " + fmtDate(logs.LAST_FINISHED_ON))
            );
            const checks = rs.CHECKS || [];
            let html = "";
            checks.forEach((row) => {
                html += `<tr><td>${safeText(row.NAME)}</td><td>${badge(row.STATUS)}</td><td>${safeText(row.MESSAGE)}</td><td>${safeText(row.DETAIL)}</td></tr>`;
            });
            $("#checks_body").html(html);
        }, error: () => toastr.error("Unable to load Outlook health")});
    };
    const retryFailed = () => {
        const btn = $("#retry_failed_btn");
        btn.prop("disabled", true).text("Retrying...");
        $.ajax({url: "/api/outlook/retry_failed_outbox", type: "POST", headers: apiHeaders(), data: {LIMIT: 10}, success: (resp) => {
            const json = JSON.parse(resp);
            const rs = json.RS || {};
            if (parseInt(rs.TOTAL || 0) <= 0) {
                toastr.info("No failed Outlook emails to retry");
            } else if (parseInt(rs.FAILED_ROWS || 0) > 0) {
                toastr.warning("Retried " + rs.TOTAL + ", sent " + rs.SUCCESS_ROWS + ", failed " + rs.FAILED_ROWS);
            } else {
                toastr.success("Retried and sent " + rs.SUCCESS_ROWS + " failed emails");
            }
            loadHealth();
        }, error: () => toastr.error("Unable to retry failed emails"), complete: () => btn.prop("disabled", false).text("Retry Failed")});
    };
</script>
