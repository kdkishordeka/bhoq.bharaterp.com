<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>Bank Match Rules</h4><h6>Suggest reconciliation matches from bank narration text</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-primary" id="add_btn">Add Rule</button></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body p-0"><div class="table-responsive">
                <table class="table datatable"><thead class="thead-light"><tr><th>Sl</th><th>Name</th><th>Contains</th><th>Ledger</th><th>Voucher</th><th>Action</th><th>Status</th><th>Edit</th></tr></thead><tbody></tbody></table>
            </div></div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="ruleModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Match Rule</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="row">
        <input type="hidden" id="FORM_ID">
        <div class="col-md-12 mb-3"><label class="form-label">Rule Name</label><input type="text" class="form-control" id="RULE_NAME"></div>
        <div class="col-md-12 mb-3"><label class="form-label">Description Contains</label><input type="text" class="form-control" id="MATCH_TEXT"></div>
        <div class="col-md-6 mb-3"><label class="form-label">Ledger</label><select class="form-control" id="LEDGER_ID"></select></div>
        <div class="col-md-6 mb-3"><label class="form-label">Voucher Type</label><select class="form-select" id="VOUCHER_TYPE"><option value="">None</option><option value="RECEIPT">Receipt</option><option value="PAYMENT">Payment</option><option value="CONTRA">Contra</option><option value="JOURNAL">Journal</option></select></div>
        <div class="col-md-6 mb-3"><label class="form-label">Action</label><select class="form-select" id="ACTION_TYPE"><option value="SUGGEST">Suggest</option><option value="CREATE">Create Later</option></select></div>
        <div class="col-md-6 mb-3"><label class="form-label">Status</label><select class="form-select" id="STATUS"><option value="ACTIVE">Active</option><option value="PAUSED">Paused</option></select></div>
    </div></div>
    <div class="modal-footer"><a href="/tally/bank_feed_transactions" class="btn btn-outline-secondary">Transactions</a><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-primary" id="save_btn">Save</button></div>
</div></div></div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let rows = [];
    let ledgerRows = [];
    let ledgerSelect = null;
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    $(document).ready(() => {
        $('.datatable').DataTable({searching: false, paging: true, ordering: true, info: true});
        loadLedgers();
        loadRows();
        $(document).on("click", "#refresh_report", loadRows);
        $(document).on("click", "#add_btn", () => openForm({}));
        $(document).on("click", "#save_btn", saveRule);
    });
    const loadRows = () => {
        $.ajax({url: "/api/bank_feeds/match_rules", type: "GET", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening Bank Feeds"); return; }
            rows = json.RS || [];
            renderTable();
        }, error: () => toastr.error("Unable to load rules")});
    };
    const loadLedgers = () => {
        $.ajax({url: "/api/bank_feeds/ledgers", type: "POST", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            ledgerRows = json.RS || [];
            initLedgerSelect();
        }, error: () => toastr.error("Unable to load ledgers")});
    };
    const initLedgerSelect = () => {
        const options = ledgerRows.map((row) => ({value: String(row.ID), text: row.LEDGER_NAME + (row.GROUP_NAME ? ' - ' + row.GROUP_NAME : '')}));
        if ($("#LEDGER_ID")[0].selectize) {
            ledgerSelect = $("#LEDGER_ID")[0].selectize;
            ledgerSelect.clearOptions();
            options.forEach((option) => ledgerSelect.addOption(option));
            ledgerSelect.refreshOptions(false);
            return;
        }
        $("#LEDGER_ID").selectize({options: options, valueField: 'value', labelField: 'text', searchField: 'text', create: false});
        ledgerSelect = $("#LEDGER_ID")[0].selectize;
    };
    const renderTable = () => {
        const table = $('.datatable').DataTable();
        table.clear();
        rows.forEach((row, index) => table.row.add([index + 1, safeText(row.RULE_NAME), safeText(row.MATCH_TEXT), safeText(row.LEDGER_NAME || row.LEDGER_ID), safeText(row.VOUCHER_TYPE), safeText(row.ACTION_TYPE), safeText(row.STATUS), `<button class="btn btn-sm btn-outline-primary" onclick="openForm(rows[${index}])">Edit</button>`]));
        table.draw(false);
    };
    const openForm = (row) => {
        $("#FORM_ID").val(row.ID || '');
        $("#RULE_NAME").val(row.RULE_NAME || '');
        $("#MATCH_TEXT").val(row.MATCH_TEXT || '');
        if (ledgerSelect) {
            ledgerSelect.setValue(row.LEDGER_ID ? String(row.LEDGER_ID) : '', true);
        } else {
            $("#LEDGER_ID").val(row.LEDGER_ID || '');
        }
        $("#VOUCHER_TYPE").val(row.VOUCHER_TYPE || '');
        $("#ACTION_TYPE").val(row.ACTION_TYPE || 'SUGGEST');
        $("#STATUS").val(row.STATUS || 'ACTIVE');
        $("#ruleModal").modal("show");
    };
    const saveRule = () => {
        $.ajax({url: "/api/bank_feeds/save_match_rule", type: "POST", headers: apiHeaders(), data: {
            ID: $("#FORM_ID").val(),
            RULE_NAME: $("#RULE_NAME").val(),
            MATCH_TEXT: $("#MATCH_TEXT").val(),
            LEDGER_ID: $("#LEDGER_ID").val(),
            VOUCHER_TYPE: $("#VOUCHER_TYPE").val(),
            ACTION_TYPE: $("#ACTION_TYPE").val(),
            STATUS: $("#STATUS").val()
        }, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("Rule saved"); $("#ruleModal").modal("hide"); loadRows(); } else { toastr.error(json.MASSAGE || "Unable to save rule"); }
        }, error: () => toastr.error("Unable to save rule")});
    };
</script>
