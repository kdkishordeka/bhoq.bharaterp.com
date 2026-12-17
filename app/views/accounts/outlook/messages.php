<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>Outlook Messages</h4><h6>Synced Microsoft 365 conversations for customer timeline matching</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-primary" id="sync_btn">Sync</button></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header" style="padding: 10px;"><div class="row align-items-end">
                <div class="col-md-10"><label class="form-label">Search</label><input type="text" class="form-control" id="SEARCH" placeholder="From, to, subject, preview, matched email"></div>
                <div class="col-md-2"><button type="button" class="btn btn-primary w-100" id="filter_btn">Go</button></div>
            </div></div>
            <div class="card-body p-0"><div class="table-responsive">
                <table class="table datatable"><thead class="thead-light"><tr><th>Sl</th><th>Date</th><th>From</th><th>To</th><th>Subject</th><th>Preview</th><th>Matched</th></tr></thead><tbody></tbody></table>
            </div></div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let rows = [];
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const fmtDate = (seconds) => { seconds = parseInt(seconds || 0); return seconds ? new Date(seconds * 1000).toLocaleString() : '-'; };
    $(document).ready(() => {
        $('.datatable').DataTable({searching: false, paging: true, ordering: true, info: true});
        loadRows();
        $(document).on("click", "#filter_btn,#refresh_report", loadRows);
        $(document).on("click", "#sync_btn", syncMessages);
    });
    const loadRows = () => {
        $.ajax({url: "/api/outlook/messages", type: "POST", headers: apiHeaders(), data: {SEARCH: $("#SEARCH").val()}, success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening Outlook"); return; }
            rows = json.RS || [];
            renderTable();
        }, error: () => toastr.error("Unable to load Outlook messages")});
    };
    const renderTable = () => {
        const table = $('.datatable').DataTable();
        table.clear();
        rows.forEach((row, index) => {
            table.row.add([index + 1, fmtDate(row.MESSAGE_DATE), safeText(row.FROM_NAME || '') + '<br><small>' + safeText(row.FROM_EMAIL || '') + '</small>', safeText(row.TO_EMAILS || ''), safeText(row.SUBJECT || ''), safeText(row.SNIPPET || ''), safeText(row.MATCHED_EMAIL || '')]);
        });
        table.draw(false);
    };
    const syncMessages = () => {
        $("#sync_btn").prop("disabled", true).text("Syncing...");
        $.ajax({url: "/api/outlook/sync_messages", type: "POST", headers: apiHeaders(), data: {LIMIT: 20}, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("Outlook synced"); loadRows(); } else { toastr.error(json.MASSAGE || "Unable to sync Outlook"); }
        }, error: () => toastr.error("Unable to sync Outlook"), complete: () => $("#sync_btn").prop("disabled", false).text("Sync")});
    };
</script>
