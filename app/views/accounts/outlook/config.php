<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>Outlook Config</h4><h6>Connect Microsoft Graph for sending invoices and syncing customer emails</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3"><label class="form-label">Tenant ID</label><input type="text" class="form-control" id="TENANT_ID" placeholder="common"></div>
                    <div class="col-md-4 mb-3"><label class="form-label">Client ID</label><input type="text" class="form-control" id="CLIENT_ID"></div>
                    <div class="col-md-4 mb-3"><label class="form-label">Client Secret</label><input type="password" class="form-control" id="CLIENT_SECRET" placeholder="Leave blank to keep saved"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Access Token</label><input type="password" class="form-control" id="ACCESS_TOKEN" placeholder="Leave blank to keep saved"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Refresh Token</label><input type="password" class="form-control" id="REFRESH_TOKEN" placeholder="Leave blank to keep saved"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Sender Email</label><input type="email" class="form-control" id="SENDER_EMAIL"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Sender Name</label><input type="text" class="form-control" id="SENDER_NAME"></div>
                    <div class="col-md-12 mb-3"><label class="form-label">Graph Sync Filter</label><input type="text" class="form-control" id="SYNC_QUERY" placeholder="last_30_days"></div>
                    <div class="col-md-12 mb-3"><label class="form-label">Redirect URL</label><input type="text" class="form-control" id="REDIRECT_URL" readonly></div>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" id="save_btn">Save</button>
                    <button type="button" class="btn btn-outline-success" id="test_btn">Test Connection</button>
                    <a href="/tally/outlook_outbox" class="btn btn-outline-secondary">Outbox</a>
                    <a href="/tally/outlook_messages" class="btn btn-outline-secondary">Messages</a>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    $(document).ready(() => {
        loadConfig();
        $(document).on("click", "#refresh_report", loadConfig);
        $(document).on("click", "#save_btn", saveConfig);
        $(document).on("click", "#test_btn", testConnection);
    });
    const loadConfig = () => {
        $.ajax({url: "/api/outlook/config", type: "GET", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening Outlook"); return; }
            const rs = json.RS || {};
            $("#TENANT_ID").val(rs.TENANT_ID || 'common');
            $("#CLIENT_ID").val(rs.CLIENT_ID || '');
            $("#SENDER_EMAIL").val(rs.SENDER_EMAIL || '');
            $("#SENDER_NAME").val(rs.SENDER_NAME || '');
            $("#SYNC_QUERY").val(rs.SYNC_QUERY || 'last_30_days');
            $("#REDIRECT_URL").val(rs.REDIRECT_URL || '');
        }, error: () => toastr.error("Unable to load Outlook config")});
    };
    const saveConfig = () => {
        $.ajax({url: "/api/outlook/save_config", type: "POST", headers: apiHeaders(), data: {
            TENANT_ID: $("#TENANT_ID").val(),
            CLIENT_ID: $("#CLIENT_ID").val(),
            CLIENT_SECRET: $("#CLIENT_SECRET").val(),
            ACCESS_TOKEN: $("#ACCESS_TOKEN").val(),
            REFRESH_TOKEN: $("#REFRESH_TOKEN").val(),
            SENDER_EMAIL: $("#SENDER_EMAIL").val(),
            SENDER_NAME: $("#SENDER_NAME").val(),
            SYNC_QUERY: $("#SYNC_QUERY").val()
        }, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("Outlook config saved"); $("#CLIENT_SECRET,#ACCESS_TOKEN,#REFRESH_TOKEN").val(''); loadConfig(); } else { toastr.error(json.MASSAGE || "Unable to save config"); }
        }, error: () => toastr.error("Unable to save Outlook config")});
    };
    const testConnection = () => {
        $.ajax({url: "/api/outlook/test_connection", type: "POST", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("Outlook connected: " + ((json.RS || {}).EMAIL || '')); loadConfig(); } else { toastr.error(json.MASSAGE || "Outlook connection failed"); }
        }, error: () => toastr.error("Outlook connection failed")});
    };
</script>
