<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>Bank Feed Config</h4><h6>Bank accounts used for CSV statement imports and reconciliation</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-primary" id="add_btn">Add Account</button></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body p-0"><div class="table-responsive">
                <table class="table datatable"><thead class="thead-light"><tr><th>Sl</th><th>Bank</th><th>Account</th><th>Number</th><th>Ledger</th><th>Format</th><th>Status</th><th>Action</th></tr></thead><tbody></tbody></table>
            </div></div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="accountModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Bank Feed Account</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="row">
        <input type="hidden" id="FORM_ID">
        <div class="col-md-4 mb-3"><label class="form-label">Bank Name</label><input type="text" class="form-control" id="BANK_NAME"></div>
        <div class="col-md-4 mb-3"><label class="form-label">Account Name</label><input type="text" class="form-control" id="ACCOUNT_NAME"></div>
        <div class="col-md-4 mb-3"><label class="form-label">Account Number</label><input type="text" class="form-control" id="ACCOUNT_NUMBER"></div>
        <div class="col-md-3 mb-3"><label class="form-label">IFSC</label><input type="text" class="form-control" id="IFSC_CODE"></div>
        <div class="col-md-3 mb-3"><label class="form-label">Bank Ledger</label><select class="form-control" id="LEDGER_ID"></select></div>
        <div class="col-md-3 mb-3"><label class="form-label">CSV Format</label><input type="text" class="form-control" id="IMPORT_FORMAT" value="GENERIC_CSV"></div>
        <div class="col-md-3 mb-3"><label class="form-label">Date Format</label><input type="text" class="form-control" id="DATE_FORMAT" value="d-m-Y"></div>
        <div class="col-md-3 mb-3"><label class="form-label">Opening Balance</label><input type="number" step="0.01" class="form-control" id="OPENING_BALANCE"></div>
        <div class="col-md-12"><hr><h6>CSV Column Mapping</h6></div>
        <div class="col-md-3 mb-3"><label class="form-label">Date Column</label><input type="text" class="form-control" id="COL_DATE" placeholder="Date"></div>
        <div class="col-md-3 mb-3"><label class="form-label">Description Column</label><input type="text" class="form-control" id="COL_DESCRIPTION" placeholder="Narration"></div>
        <div class="col-md-3 mb-3"><label class="form-label">Reference Column</label><input type="text" class="form-control" id="COL_REFERENCE" placeholder="UTR / Reference"></div>
        <div class="col-md-3 mb-3"><label class="form-label">Cheque Column</label><input type="text" class="form-control" id="COL_CHEQUE" placeholder="Cheque No"></div>
        <div class="col-md-3 mb-3"><label class="form-label">Debit Column</label><input type="text" class="form-control" id="COL_DEBIT" placeholder="Withdrawal"></div>
        <div class="col-md-3 mb-3"><label class="form-label">Credit Column</label><input type="text" class="form-control" id="COL_CREDIT" placeholder="Deposit"></div>
        <div class="col-md-3 mb-3"><label class="form-label">Single Amount Column</label><input type="text" class="form-control" id="COL_AMOUNT" placeholder="Amount"></div>
        <div class="col-md-3 mb-3"><label class="form-label">Dr/Cr Type Column</label><input type="text" class="form-control" id="COL_TYPE" placeholder="DR/CR"></div>
        <div class="col-md-3 mb-3"><label class="form-label">Balance Column</label><input type="text" class="form-control" id="COL_BALANCE" placeholder="Balance"></div>
    </div></div>
    <div class="modal-footer"><a href="/tally/bank_feed_imports" class="btn btn-outline-secondary">Imports</a><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-primary" id="save_btn">Save</button></div>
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
        $(document).on("click", "#save_btn", saveAccount);
    });
    const loadRows = () => {
        $.ajax({url: "/api/bank_feeds/accounts", type: "GET", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening Bank Feeds"); return; }
            rows = json.RS || [];
            renderTable();
        }, error: () => toastr.error("Unable to load bank accounts")});
    };
    const loadLedgers = () => {
        $.ajax({url: "/api/bank_feeds/ledgers", type: "POST", headers: apiHeaders(), data: {BANK_ONLY: 1}, success: (resp) => {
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
        rows.forEach((row, index) => table.row.add([index + 1, safeText(row.BANK_NAME), safeText(row.ACCOUNT_NAME), safeText(row.ACCOUNT_NUMBER), safeText(row.LEDGER_NAME || row.LEDGER_ID), safeText(row.IMPORT_FORMAT), safeText(row.STATUS), `<button class="btn btn-sm btn-outline-primary" onclick="openForm(rows[${index}])">Edit</button>`]));
        table.draw(false);
    };
    const openForm = (row) => {
        $("#FORM_ID").val(row.ID || '');
        $("#BANK_NAME").val(row.BANK_NAME || '');
        $("#ACCOUNT_NAME").val(row.ACCOUNT_NAME || '');
        $("#ACCOUNT_NUMBER").val(row.ACCOUNT_NUMBER || '');
        $("#IFSC_CODE").val(row.IFSC_CODE || '');
        if (ledgerSelect) {
            ledgerSelect.setValue(row.LEDGER_ID ? String(row.LEDGER_ID) : '', true);
        } else {
            $("#LEDGER_ID").val(row.LEDGER_ID || '');
        }
        $("#IMPORT_FORMAT").val(row.IMPORT_FORMAT || 'GENERIC_CSV');
        $("#DATE_FORMAT").val(row.DATE_FORMAT || 'd-m-Y');
        $("#OPENING_BALANCE").val(row.OPENING_BALANCE || '');
        $("#COL_DATE").val(row.COL_DATE || '');
        $("#COL_DESCRIPTION").val(row.COL_DESCRIPTION || '');
        $("#COL_REFERENCE").val(row.COL_REFERENCE || '');
        $("#COL_CHEQUE").val(row.COL_CHEQUE || '');
        $("#COL_DEBIT").val(row.COL_DEBIT || '');
        $("#COL_CREDIT").val(row.COL_CREDIT || '');
        $("#COL_AMOUNT").val(row.COL_AMOUNT || '');
        $("#COL_TYPE").val(row.COL_TYPE || '');
        $("#COL_BALANCE").val(row.COL_BALANCE || '');
        $("#accountModal").modal("show");
    };
    const saveAccount = () => {
        const data = {ID: $("#FORM_ID").val(), STATUS: "ACTIVE"};
        ["BANK_NAME","ACCOUNT_NAME","ACCOUNT_NUMBER","IFSC_CODE","LEDGER_ID","IMPORT_FORMAT","DATE_FORMAT","OPENING_BALANCE","COL_DATE","COL_DESCRIPTION","COL_REFERENCE","COL_CHEQUE","COL_DEBIT","COL_CREDIT","COL_AMOUNT","COL_TYPE","COL_BALANCE"].forEach((key) => data[key] = $("#" + key).val());
        $.ajax({url: "/api/bank_feeds/save_account", type: "POST", headers: apiHeaders(), data: data, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("Bank account saved"); $("#accountModal").modal("hide"); loadRows(); } else { toastr.error(json.MASSAGE || "Unable to save account"); }
        }, error: () => toastr.error("Unable to save account")});
    };
</script>
