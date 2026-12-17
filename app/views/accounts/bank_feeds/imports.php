<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>Bank Feed Imports</h4><h6>Upload bank statement CSV files and track import status</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-success" id="import_btn">Import CSV</button></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body p-0"><div class="table-responsive">
                <table class="table datatable"><thead class="thead-light"><tr><th>Sl</th><th>Date</th><th>Account</th><th>File</th><th>Status</th><th>Total</th><th>Imported</th><th>Duplicate</th><th>Failed</th><th>Active</th><th>Balance</th><th>Action</th></tr></thead><tbody></tbody></table>
            </div></div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="importModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Import Bank CSV</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label">Bank Account</label><select class="form-select" id="ACCOUNT_ID"></select></div>
        <div class="alert alert-light border" id="mapping_hint" style="font-size: 13px;"></div>
        <div class="mb-3"><label class="form-label">CSV File</label><input type="file" class="form-control" id="CSV_FILE" accept=".csv,text/csv"></div>
        <div class="border rounded p-2 mb-3" id="preview_panel" style="display: none;">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">Detected CSV Headers</h6>
                <button type="button" class="btn btn-sm btn-outline-primary" id="save_mapping_btn">Save Mapping</button>
            </div>
            <div class="row">
                <div class="col-md-3 mb-2"><label class="form-label">Date</label><select class="form-select form-select-sm map-select" id="MAP_COL_DATE"></select></div>
                <div class="col-md-3 mb-2"><label class="form-label">Description</label><select class="form-select form-select-sm map-select" id="MAP_COL_DESCRIPTION"></select></div>
                <div class="col-md-3 mb-2"><label class="form-label">Reference</label><select class="form-select form-select-sm map-select" id="MAP_COL_REFERENCE"></select></div>
                <div class="col-md-3 mb-2"><label class="form-label">Cheque</label><select class="form-select form-select-sm map-select" id="MAP_COL_CHEQUE"></select></div>
                <div class="col-md-3 mb-2"><label class="form-label">Debit</label><select class="form-select form-select-sm map-select" id="MAP_COL_DEBIT"></select></div>
                <div class="col-md-3 mb-2"><label class="form-label">Credit</label><select class="form-select form-select-sm map-select" id="MAP_COL_CREDIT"></select></div>
                <div class="col-md-3 mb-2"><label class="form-label">Amount</label><select class="form-select form-select-sm map-select" id="MAP_COL_AMOUNT"></select></div>
                <div class="col-md-3 mb-2"><label class="form-label">Dr/Cr Type</label><select class="form-select form-select-sm map-select" id="MAP_COL_TYPE"></select></div>
                <div class="col-md-3 mb-2"><label class="form-label">Balance</label><select class="form-select form-select-sm map-select" id="MAP_COL_BALANCE"></select></div>
            </div>
        </div>
        <div class="border rounded p-2" id="validation_panel" style="display: none;">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">Import Validation</h6>
                <small id="validation_totals"></small>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-md-3"><div class="border rounded p-2"><small>Total Rows</small><h6 id="VAL_TOTAL_ROWS">0</h6></div></div>
                <div class="col-md-3"><div class="border rounded p-2"><small>Ready</small><h6 id="VAL_VALID_ROWS">0</h6></div></div>
                <div class="col-md-3"><div class="border rounded p-2"><small>Duplicates</small><h6 id="VAL_DUPLICATE_ROWS">0</h6></div></div>
                <div class="col-md-3"><div class="border rounded p-2"><small>Failed</small><h6 id="VAL_FAILED_ROWS">0</h6></div></div>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-md-3"><div class="border rounded p-2"><small>Opening</small><h6 id="VAL_OPENING_BALANCE">0.00</h6></div></div>
                <div class="col-md-3"><div class="border rounded p-2"><small>Calculated Closing</small><h6 id="VAL_CALCULATED_CLOSING">0.00</h6></div></div>
                <div class="col-md-3"><div class="border rounded p-2"><small>Statement Closing</small><h6 id="VAL_STATEMENT_CLOSING">0.00</h6></div></div>
                <div class="col-md-3"><div class="border rounded p-2"><small>Balance Status</small><h6 id="VAL_BALANCE_STATUS">-</h6></div></div>
            </div>
            <div class="table-responsive mb-2">
                <table class="table table-sm mb-0"><thead><tr><th>Row</th><th>Date</th><th>Description</th><th>Ref</th><th>Debit</th><th>Credit</th><th>Balance</th></tr></thead><tbody id="validation_sample"></tbody></table>
            </div>
            <div id="validation_errors" style="font-size: 13px;"></div>
        </div>
    </div>
    <div class="modal-footer"><a href="/tally/bank_feed_config" class="btn btn-outline-secondary">Accounts</a><button type="button" class="btn btn-outline-primary" id="preview_btn">Preview Headers</button><button type="button" class="btn btn-outline-info" id="validate_btn">Validate Import</button><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-success" id="upload_btn">Import</button></div>
</div></div></div>

<div class="modal fade" id="duplicateModal" tabindex="-1"><div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Duplicate Rows</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="table-responsive">
            <table class="table table-sm mb-0"><thead><tr><th>Row</th><th>Reason</th><th>Date</th><th>Description</th><th>Ref</th><th>Debit</th><th>Credit</th><th>Existing</th></tr></thead><tbody id="duplicate_rows"></tbody></table>
        </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button></div>
</div></div></div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let rows = [], accounts = [], previewHeaders = [];
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const fmtDate = (seconds) => { seconds = parseInt(seconds || 0); return seconds ? new Date(seconds * 1000).toLocaleString() : '-'; };
    const money = (value) => parseFloat(value || 0).toFixed(2);
    const balanceBadge = (status, difference) => {
        status = status || 'NO_BALANCE_COLUMN';
        if (status === 'BALANCED') { return '<span class="badge bg-success">Balanced</span>'; }
        if (status === 'DIFFERENCE_FOUND') { return '<span class="badge bg-danger">Diff ' + money(difference) + '</span>'; }
        return '<span class="badge bg-secondary">No Balance</span>';
    };
    $(document).ready(() => {
        $('.datatable').DataTable({searching: false, paging: true, ordering: true, info: true});
        loadAccounts();
        loadRows();
        $(document).on("click", "#refresh_report", loadRows);
        $(document).on("click", "#import_btn", openImport);
        $(document).on("click", "#preview_btn", previewHeadersFromCsv);
        $(document).on("click", "#validate_btn", validateImport);
        $(document).on("click", "#save_mapping_btn", saveMapping);
        $(document).on("click", "#upload_btn", importCsv);
        $(document).on("change", "#ACCOUNT_ID", renderMappingHint);
        $(document).on("change", "#CSV_FILE", previewHeadersFromCsv);
    });
    const loadAccounts = () => {
        $.ajax({url: "/api/bank_feeds/accounts", type: "GET", headers: apiHeaders(), success: (resp) => {
            const selectedAccountId = $("#ACCOUNT_ID").val();
            const json = JSON.parse(resp);
            accounts = json.RS || [];
            $("#ACCOUNT_ID").html(accounts.map((a) => `<option value="${a.ID}">${safeText(a.BANK_NAME)} - ${safeText(a.ACCOUNT_NAME)}</option>`).join(''));
            if (selectedAccountId) {
                $("#ACCOUNT_ID").val(selectedAccountId);
            }
            renderMappingHint();
        }});
    };
    const loadRows = () => {
        $.ajax({url: "/api/bank_feeds/imports", type: "GET", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening Bank Feeds"); return; }
            rows = json.RS || [];
            renderTable();
        }, error: () => toastr.error("Unable to load imports")});
    };
    const renderTable = () => {
        const table = $('.datatable').DataTable();
        table.clear();
        rows.forEach((row, index) => {
            const activeRows = parseInt(row.ACTIVE_TXN_ROWS || 0);
            const matchedRows = parseInt(row.MATCHED_TXN_ROWS || 0);
            const duplicateRows = parseInt(row.DUPLICATE_REVIEW_ROWS || 0);
            const canRollback = row.IMPORT_STATUS !== 'ROLLED_BACK' && activeRows > 0;
            const rollbackBtn = canRollback ? `<button type="button" class="btn btn-sm btn-outline-danger" onclick="rollbackImport(rows[${index}], 0)">Rollback</button>` : '';
            const duplicateBtn = duplicateRows > 0 ? `<button type="button" class="btn btn-sm btn-outline-info me-1" onclick="openDuplicates(rows[${index}])">Duplicates</button>` : '';
            const activeLabel = activeRows + (matchedRows > 0 ? ' <small class="text-warning">(' + matchedRows + ' matched)</small>' : '');
            const balance = balanceBadge(row.BALANCE_STATUS, row.BALANCE_DIFFERENCE) + '<br><small>Calc ' + money(row.CALCULATED_CLOSING_BALANCE) + '</small>';
            table.row.add([index + 1, fmtDate(row.CREATE_ON), safeText((row.BANK_NAME || '') + ' - ' + (row.ACCOUNT_NAME || '')), safeText(row.FILE_NAME), safeText(row.IMPORT_STATUS), row.TOTAL_ROWS || 0, row.IMPORTED_ROWS || 0, row.DUPLICATE_ROWS || 0, row.FAILED_ROWS || 0, activeLabel, balance, duplicateBtn + rollbackBtn]);
        });
        table.draw(false);
    };
    const openDuplicates = (row) => {
        $("#duplicate_rows").html('<tr><td colspan="8">Loading...</td></tr>');
        $("#duplicateModal .modal-title").text("Duplicate Rows - " + (row.FILE_NAME || ('Import #' + row.ID)));
        $("#duplicateModal").modal("show");
        $.ajax({url: "/api/bank_feeds/duplicate_rows", type: "POST", headers: apiHeaders(), data: {IMPORT_ID: row.ID}, success: (resp) => {
            const json = JSON.parse(resp);
            const duplicates = json.RS || [];
            if (!duplicates.length) {
                $("#duplicate_rows").html('<tr><td colspan="8">No duplicate rows found.</td></tr>');
                return;
            }
            $("#duplicate_rows").html(duplicates.map((item) => {
                const existing = item.EXISTING_TXN_ID > 0 ? ('#' + item.EXISTING_TXN_ID + (item.EXISTING_REFERENCE_NO ? ' | ' + item.EXISTING_REFERENCE_NO : '')) : '-';
                return '<tr><td>' + safeText(item.ROW_NO) + '</td><td>' + safeText(item.DUPLICATE_REASON) + '</td><td>' + fmtDate(item.TXN_DATE) + '</td><td>' + safeText(item.DESCRIPTION) + '</td><td>' + safeText(item.REFERENCE_NO) + '</td><td>' + parseFloat(item.DEBIT_AMOUNT || 0).toFixed(2) + '</td><td>' + parseFloat(item.CREDIT_AMOUNT || 0).toFixed(2) + '</td><td>' + safeText(existing) + '</td></tr>';
            }).join(''));
        }, error: () => $("#duplicate_rows").html('<tr><td colspan="8">Unable to load duplicate rows.</td></tr>')});
    };
    const rollbackImport = (row, force) => {
        const activeRows = parseInt(row.ACTIVE_TXN_ROWS || 0);
        const matchedRows = parseInt(row.MATCHED_TXN_ROWS || 0);
        let message = "Rollback this import and remove " + activeRows + " imported bank transaction row(s)?";
        if (matchedRows > 0) {
            message += "\n\nThis import has " + matchedRows + " matched/suggested row(s). Existing ERP vouchers will not be deleted, only bank feed rows will be removed.";
        }
        if (!confirm(message)) { return; }
        $.ajax({url: "/api/bank_feeds/rollback_import", type: "POST", headers: apiHeaders(), data: {ID: row.ID, FORCE: force || 0}, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                toastr.success("Import rolled back: " + ((json.RS || {}).ROLLED_BACK_ROWS || 0) + " row(s)");
                loadRows();
                return;
            }
            if (json.MASSAGE === "IMPORT_HAS_MATCHED_ROWS") {
                const rs = json.RS || {};
                if (confirm("This import has " + (rs.MATCHED_ROWS || 0) + " matched/suggested row(s). Rollback anyway?")) {
                    rollbackImport(row, 1);
                }
                return;
            }
            toastr.error(json.MASSAGE || "Unable to rollback import");
        }, error: () => toastr.error("Unable to rollback import")});
    };
    const openImport = () => {
        $("#CSV_FILE").val('');
        $("#preview_panel").hide();
        $("#validation_panel").hide();
        previewHeaders = [];
        renderMappingHint();
        $("#importModal").modal("show");
    };
    const renderMappingHint = () => {
        const account = accounts.find((a) => String(a.ID) === String($("#ACCOUNT_ID").val())) || {};
        const mappings = [
            account.COL_DATE ? 'Date: ' + account.COL_DATE : '',
            account.COL_DESCRIPTION ? 'Description: ' + account.COL_DESCRIPTION : '',
            account.COL_DEBIT ? 'Debit: ' + account.COL_DEBIT : '',
            account.COL_CREDIT ? 'Credit: ' + account.COL_CREDIT : '',
            account.COL_AMOUNT ? 'Amount: ' + account.COL_AMOUNT : '',
            account.COL_TYPE ? 'Type: ' + account.COL_TYPE : '',
            account.COL_BALANCE ? 'Balance: ' + account.COL_BALANCE : ''
        ].filter(Boolean);
        const text = mappings.length ? mappings.join(' | ') : 'No custom mapping. Generic CSV header names will be used.';
        $("#mapping_hint").html('<strong>Format:</strong> ' + safeText(account.IMPORT_FORMAT || 'GENERIC_CSV') + ' &nbsp; <strong>Date:</strong> ' + safeText(account.DATE_FORMAT || 'd-m-Y') + '<br>' + safeText(text));
    };
    const currentAccount = () => accounts.find((a) => String(a.ID) === String($("#ACCOUNT_ID").val())) || {};
    const previewHeadersFromCsv = () => {
        const file = $("#CSV_FILE")[0].files[0];
        if (!file) { return; }
        const form = new FormData();
        form.append("CSV_FILE", file);
        $("#preview_btn").prop("disabled", true).text("Reading...");
        $.ajax({url: "/api/bank_feeds/preview_csv_headers", type: "POST", headers: apiHeaders(), data: form, processData: false, contentType: false, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                previewHeaders = (json.RS || {}).HEADERS || [];
                renderPreviewMapping((json.RS || {}).AUTO_MAP || {});
                $("#preview_panel").show();
            } else {
                toastr.error(json.MASSAGE || "Unable to preview CSV headers");
            }
        }, error: () => toastr.error("Unable to preview CSV headers"), complete: () => $("#preview_btn").prop("disabled", false).text("Preview Headers")});
    };
    const renderPreviewMapping = (autoMap) => {
        const account = currentAccount();
        const keys = ["COL_DATE","COL_DESCRIPTION","COL_REFERENCE","COL_CHEQUE","COL_DEBIT","COL_CREDIT","COL_AMOUNT","COL_TYPE","COL_BALANCE"];
        keys.forEach((key) => {
            const select = $("#MAP_" + key);
            const selected = account[key] || autoMap[key] || "";
            select.empty().append($('<option>').val('').text('Not mapped'));
            previewHeaders.forEach((name) => select.append($('<option>').val(name).text(name)));
            select.val(selected);
        });
    };
    const saveMapping = () => {
        const account = currentAccount();
        if (!account.ID) { toastr.warning("Select bank account first"); return; }
        const data = {
            ID: account.ID,
            BANK_NAME: account.BANK_NAME || '',
            ACCOUNT_NAME: account.ACCOUNT_NAME || '',
            ACCOUNT_NUMBER: account.ACCOUNT_NUMBER || '',
            IFSC_CODE: account.IFSC_CODE || '',
            LEDGER_ID: account.LEDGER_ID || 0,
            IMPORT_FORMAT: account.IMPORT_FORMAT || 'GENERIC_CSV',
            DATE_FORMAT: account.DATE_FORMAT || 'd-m-Y',
            OPENING_BALANCE: account.OPENING_BALANCE || 0,
            STATUS: account.STATUS || 'ACTIVE'
        };
        ["COL_DATE","COL_DESCRIPTION","COL_REFERENCE","COL_CHEQUE","COL_DEBIT","COL_CREDIT","COL_AMOUNT","COL_TYPE","COL_BALANCE"].forEach((key) => data[key] = $("#MAP_" + key).val());
        $("#save_mapping_btn").prop("disabled", true).text("Saving...");
        $.ajax({url: "/api/bank_feeds/save_account", type: "POST", headers: apiHeaders(), data: data, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                toastr.success("CSV mapping saved");
                Object.keys(data).forEach((key) => account[key] = data[key]);
                renderMappingHint();
                loadAccounts();
            } else {
                toastr.error(json.MASSAGE || "Unable to save mapping");
            }
        }, error: () => toastr.error("Unable to save mapping"), complete: () => $("#save_mapping_btn").prop("disabled", false).text("Save Mapping")});
    };
    const validateImport = () => {
        const file = $("#CSV_FILE")[0].files[0];
        if (!$("#ACCOUNT_ID").val()) { toastr.warning("Create/select bank account first"); return; }
        if (!file) { toastr.warning("Choose CSV file"); return; }
        const form = new FormData();
        form.append("ACCOUNT_ID", $("#ACCOUNT_ID").val());
        form.append("CSV_FILE", file);
        $("#validate_btn").prop("disabled", true).text("Validating...");
        $.ajax({url: "/api/bank_feeds/validate_csv_import", type: "POST", headers: apiHeaders(), data: form, processData: false, contentType: false, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                renderValidation(json.RS || {});
                $("#validation_panel").show();
            } else {
                toastr.error(json.MASSAGE || "CSV validation failed");
            }
        }, error: () => toastr.error("CSV validation failed"), complete: () => $("#validate_btn").prop("disabled", false).text("Validate Import")});
    };
    const renderValidation = (rs) => {
        $("#VAL_TOTAL_ROWS").text(rs.TOTAL_ROWS || 0);
        $("#VAL_VALID_ROWS").text(rs.VALID_ROWS || 0);
        $("#VAL_DUPLICATE_ROWS").text(rs.DUPLICATE_ROWS || 0);
        $("#VAL_FAILED_ROWS").text(rs.FAILED_ROWS || 0);
        $("#validation_totals").text("Debit " + money(rs.TOTAL_DEBIT) + " | Credit " + money(rs.TOTAL_CREDIT));
        const balance = rs.BALANCE || {};
        $("#VAL_OPENING_BALANCE").text(money(balance.OPENING_BALANCE));
        $("#VAL_CALCULATED_CLOSING").text(money(balance.CALCULATED_CLOSING_BALANCE));
        $("#VAL_STATEMENT_CLOSING").text(balance.BALANCE_STATUS === 'NO_BALANCE_COLUMN' ? '-' : money(balance.STATEMENT_CLOSING_BALANCE));
        $("#VAL_BALANCE_STATUS").html(balanceBadge(balance.BALANCE_STATUS, balance.BALANCE_DIFFERENCE));
        const samples = rs.SAMPLES || [];
        $("#validation_sample").html(samples.map((row) => '<tr><td>' + row.ROW_NO + '</td><td>' + fmtDate(row.DATE) + '</td><td>' + safeText(row.DESCRIPTION) + '</td><td>' + safeText(row.REFERENCE_NO) + '</td><td>' + money(row.DEBIT_AMOUNT) + '</td><td>' + money(row.CREDIT_AMOUNT) + '</td><td>' + money(row.BALANCE_AMOUNT) + '</td></tr>').join(''));
        const errors = (rs.ERRORS || []).map((row) => 'Row ' + row.ROW_NO + ': ' + row.ERROR);
        const duplicates = (rs.DUPLICATES || []).map((row) => 'Row ' + row.ROW_NO + ': ' + row.REASON);
        const detail = []
            .concat(errors.length ? ['<strong>Errors</strong><br>' + safeText(errors.join("\n")).replace(/\n/g, '<br>')] : [])
            .concat(duplicates.length ? ['<strong>Duplicates</strong><br>' + safeText(duplicates.join("\n")).replace(/\n/g, '<br>')] : []);
        $("#validation_errors").html(detail.join('<hr class="my-2">'));
    };
    const importCsv = () => {
        const file = $("#CSV_FILE")[0].files[0];
        if (!$("#ACCOUNT_ID").val()) { toastr.warning("Create/select bank account first"); return; }
        if (!file) { toastr.warning("Choose CSV file"); return; }
        const form = new FormData();
        form.append("ACCOUNT_ID", $("#ACCOUNT_ID").val());
        form.append("CSV_FILE", file);
        $("#upload_btn").prop("disabled", true).text("Importing...");
        $.ajax({url: "/api/bank_feeds/import_csv", type: "POST", headers: apiHeaders(), data: form, processData: false, contentType: false, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("CSV imported"); $("#importModal").modal("hide"); loadRows(); } else { toastr.error(json.MASSAGE || "CSV import failed"); }
        }, error: () => toastr.error("CSV import failed"), complete: () => $("#upload_btn").prop("disabled", false).text("Import")});
    };
</script>
