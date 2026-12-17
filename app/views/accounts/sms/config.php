<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>SMS Config</h4><h6>Generic HTTP SMS gateway settings for invoices, reminders and alerts</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3"><label class="form-label">Provider Code</label><input type="text" class="form-control" id="PROVIDER_CODE" placeholder="CUSTOM"></div>
                    <div class="col-md-3 mb-3"><label class="form-label">HTTP Method</label><select class="form-select" id="HTTP_METHOD"><option value="POST">POST JSON</option><option value="GET">GET Query</option></select></div>
                    <div class="col-md-6 mb-3"><label class="form-label">API URL</label><input type="text" class="form-control" id="API_URL"></div>
                    <div class="col-md-4 mb-3"><label class="form-label">API Key</label><input type="password" class="form-control" id="API_KEY" placeholder="Leave blank to keep saved"></div>
                    <div class="col-md-4 mb-3"><label class="form-label">Auth Token</label><input type="password" class="form-control" id="AUTH_TOKEN" placeholder="Leave blank to keep saved"></div>
                    <div class="col-md-2 mb-3"><label class="form-label">Auth Header</label><input type="text" class="form-control" id="AUTH_HEADER" value="Authorization"></div>
                    <div class="col-md-2 mb-3"><label class="form-label">Auth Prefix</label><input type="text" class="form-control" id="AUTH_PREFIX" value="Bearer "></div>
                    <div class="col-md-3 mb-3"><label class="form-label">Sender ID</label><input type="text" class="form-control" id="SENDER_ID"></div>
                    <div class="col-md-3 mb-3"><label class="form-label">Route</label><input type="text" class="form-control" id="DEFAULT_ROUTE"></div>
                    <div class="col-md-2 mb-3"><label class="form-label">To Param</label><input type="text" class="form-control" id="PARAM_TO" value="to"></div>
                    <div class="col-md-2 mb-3"><label class="form-label">Msg Param</label><input type="text" class="form-control" id="PARAM_MESSAGE" value="message"></div>
                    <div class="col-md-2 mb-3"><label class="form-label">Sender Param</label><input type="text" class="form-control" id="PARAM_SENDER" value="sender"></div>
                    <div class="col-md-2 mb-3"><label class="form-label">Route Param</label><input type="text" class="form-control" id="PARAM_ROUTE" value="route"></div>
                    <div class="col-md-2 mb-3"><label class="form-label">DLT Param</label><input type="text" class="form-control" id="PARAM_DLT" value="template_id"></div>
                    <div class="col-md-2 mb-3"><label class="form-label">Success Key</label><input type="text" class="form-control" id="SUCCESS_KEY" placeholder="status"></div>
                    <div class="col-md-2 mb-3"><label class="form-label">Success Value</label><input type="text" class="form-control" id="SUCCESS_VALUE" placeholder="success"></div>
                    <div class="col-md-3 mb-3"><label class="form-label">Message ID Key</label><input type="text" class="form-control" id="MESSAGE_ID_KEY" placeholder="data.id"></div>
                    <div class="col-md-12 mb-3"><label class="form-label">Delivery Webhook URL</label><input type="text" class="form-control" id="WEBHOOK_URL" readonly></div>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" id="save_btn">Save</button>
                    <button type="button" class="btn btn-outline-success" id="test_btn">Test Config</button>
                    <a href="/tally/sms_templates" class="btn btn-outline-secondary">Templates</a>
                    <a href="/tally/sms_outbox" class="btn btn-outline-secondary">Outbox</a>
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
        $(document).on("click", "#test_btn", testConfig);
    });
    const loadConfig = () => {
        $.ajax({url: "/api/sms/config", type: "GET", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening SMS"); return; }
            const rs = json.RS || {};
            ["PROVIDER_CODE","API_URL","HTTP_METHOD","AUTH_HEADER","AUTH_PREFIX","SENDER_ID","DEFAULT_ROUTE","PARAM_TO","PARAM_MESSAGE","PARAM_SENDER","PARAM_ROUTE","PARAM_DLT","SUCCESS_KEY","SUCCESS_VALUE","MESSAGE_ID_KEY","WEBHOOK_URL"].forEach((key) => $("#" + key).val(rs[key] || $("#" + key).val() || ''));
        }, error: () => toastr.error("Unable to load SMS config")});
    };
    const saveConfig = () => {
        const data = {};
        ["PROVIDER_CODE","API_URL","HTTP_METHOD","API_KEY","AUTH_TOKEN","AUTH_HEADER","AUTH_PREFIX","SENDER_ID","DEFAULT_ROUTE","PARAM_TO","PARAM_MESSAGE","PARAM_SENDER","PARAM_ROUTE","PARAM_DLT","SUCCESS_KEY","SUCCESS_VALUE","MESSAGE_ID_KEY"].forEach((key) => data[key] = $("#" + key).val());
        $.ajax({url: "/api/sms/save_config", type: "POST", headers: apiHeaders(), data: data, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("SMS config saved"); $("#API_KEY,#AUTH_TOKEN").val(''); loadConfig(); } else { toastr.error(json.MASSAGE || "Unable to save config"); }
        }, error: () => toastr.error("Unable to save SMS config")});
    };
    const testConfig = () => {
        $.ajax({url: "/api/sms/test_connection", type: "POST", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success((json.RS || {}).MESSAGE || "SMS config ready"); } else { toastr.error(json.MASSAGE || "SMS config failed"); }
        }, error: () => toastr.error("SMS config failed")});
    };
</script>
