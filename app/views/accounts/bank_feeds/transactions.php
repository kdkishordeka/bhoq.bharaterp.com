<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>Bank Transactions</h4><h6>Imported statement rows ready for matching and reconciliation</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-primary" id="suggest_btn">Suggest Matches</button></li>
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-success" id="bulk_confirm_btn">Bulk Confirm</button></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header" style="padding: 10px;"><div class="row align-items-end">
                <div class="col-md-3"><label class="form-label">Status</label><select class="form-select" id="MATCH_STATUS"><option value="">All</option><option value="UNMATCHED">Unmatched</option><option value="SUGGESTED">Suggested</option><option value="MATCHED">Matched</option><option value="IGNORED">Ignored</option></select></div>
                <div class="col-md-7"><label class="form-label">Search</label><input type="text" class="form-control" id="SEARCH" placeholder="Description, reference, counterparty"></div>
                <div class="col-md-2"><button type="button" class="btn btn-primary w-100" id="filter_btn">Go</button></div>
            </div></div>
            <div class="card-body p-0"><div class="table-responsive">
                <table class="table datatable"><thead class="thead-light"><tr><th>Sl</th><th>Date</th><th>Account</th><th>Description</th><th>Ref</th><th>Debit</th><th>Credit</th><th>Balance</th><th>Status</th><th>Notes</th><th>Action</th></tr></thead><tbody></tbody></table>
            </div></div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="matchModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Manual Match</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" id="MATCH_ID">
        <div class="mb-3"><label class="form-label">Voucher</label><select class="form-control" id="MATCHED_VOUCHER_ID"></select><small class="text-muted">Search by voucher no, bill no, party or narration.</small></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea class="form-control" id="MATCH_NOTES" rows="3"></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-primary" id="save_match_btn">Save Match</button></div>
</div></div></div>

<div class="modal fade" id="voucherModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Create Voucher</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" id="VOUCHER_TXN_ID">
        <div class="mb-3"><label class="form-label">Voucher Type</label><input type="text" class="form-control" id="VOUCHER_TYPE" readonly></div>
        <div class="mb-3"><label class="form-label">Party / Counter Ledger</label><select class="form-control" id="VOUCHER_LEDGER_ID"></select></div>
        <div class="mb-3"><label class="form-label">Bank Ledger</label><select class="form-control" id="VOUCHER_BANK_LEDGER_ID"></select></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea class="form-control" id="VOUCHER_NOTES" rows="3"></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-primary" id="create_voucher_btn">Create</button></div>
</div></div></div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let rows = [];
    let ledgerRows = [];
    let partyLedgerSelect = null;
    let bankLedgerSelect = null;
    let voucherSelect = null;
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const fmtDate = (seconds) => { seconds = parseInt(seconds || 0); return seconds ? new Date(seconds * 1000).toLocaleDateString() : '-'; };
    const voucherUrl = (row) => {
        const id = parseInt(row.MATCHED_VOUCHER_ID || 0);
        if (!id) { return ''; }
        const type = (row.MATCHED_VOUCHER_TYPE || '').toUpperCase();
        const map = {'SALE': 'sale', 'PURCHASE': 'purchase', 'RECEIPT': 'receipt', 'PAYMENT': 'payment'};
        return map[type] ? '/voucher/' + map[type] + '/' + id : '';
    };
    const matchedVoucherLabel = (row) => {
        if (parseInt(row.MATCHED_VOUCHER_ID || 0) <= 0) { return ''; }
        return ((row.MATCHED_VOUCHER_TYPE || 'Voucher') + ' ' + (row.MATCHED_VOUCHER_NO || ('#' + row.MATCHED_VOUCHER_ID))).trim();
    };
    $(document).ready(() => {
        $('.datatable').DataTable({searching: false, paging: true, ordering: true, info: true});
        const params = new URLSearchParams(window.location.search);
        if (params.get('status')) {
            $("#MATCH_STATUS").val(params.get('status'));
        }
        loadLedgers();
        initVoucherSelect();
        loadRows();
        $(document).on("click", "#filter_btn,#refresh_report", loadRows);
        $(document).on("click", "#suggest_btn", suggestMatches);
        $(document).on("click", "#bulk_confirm_btn", bulkConfirmSuggested);
        $(document).on("click", "#save_match_btn", saveManualMatch);
        $(document).on("click", "#create_voucher_btn", createVoucher);
    });
    const loadRows = () => {
        $.ajax({url: "/api/bank_feeds/transactions", type: "POST", headers: apiHeaders(), data: {MATCH_STATUS: $("#MATCH_STATUS").val(), SEARCH: $("#SEARCH").val()}, success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening Bank Feeds"); return; }
            rows = json.RS || [];
            renderTable();
        }, error: () => toastr.error("Unable to load transactions")});
    };
    const loadLedgers = () => {
        $.ajax({url: "/api/bank_feeds/ledgers", type: "POST", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            ledgerRows = json.RS || [];
            initLedgerSelects();
        }, error: () => toastr.error("Unable to load ledgers")});
    };
    const initLedgerSelects = () => {
        const options = ledgerRows.map((row) => ({value: String(row.ID), text: row.LEDGER_NAME + (row.GROUP_NAME ? ' - ' + row.GROUP_NAME : '')}));
        initOneLedgerSelect("#VOUCHER_LEDGER_ID", options);
        initOneLedgerSelect("#VOUCHER_BANK_LEDGER_ID", options);
        partyLedgerSelect = $("#VOUCHER_LEDGER_ID")[0].selectize;
        bankLedgerSelect = $("#VOUCHER_BANK_LEDGER_ID")[0].selectize;
    };
    const initOneLedgerSelect = (selector, options) => {
        if ($(selector)[0].selectize) {
            const select = $(selector)[0].selectize;
            select.clearOptions();
            options.forEach((option) => select.addOption(option));
            select.refreshOptions(false);
            return;
        }
        $(selector).selectize({options: options, valueField: 'value', labelField: 'text', searchField: 'text', create: false});
    };
    const voucherOptionText = (row) => {
        const label = ((row.VCH_TYPE || 'Voucher') + ' ' + (row.VCH_NO || ('#' + row.ID))).trim();
        const party = row.LEDGER_NAME || row.PARTICULARS || '';
        const amount = parseFloat(row.MATCH_AMOUNT || 0).toFixed(2);
        return label + ' | ' + party + ' | ' + amount + ' | ' + fmtDate(row.LONGDATE);
    };
    const loadVoucherOptions = (query, callback) => {
        $.ajax({url: "/api/bank_feeds/search_vouchers", type: "POST", headers: apiHeaders(), data: {SEARCH: query || '', TXN_ID: $("#MATCH_ID").val()}, success: (resp) => {
            const json = JSON.parse(resp);
            const options = (json.RS || []).map((row) => {
                row.ID = String(row.ID);
                row.TEXT = voucherOptionText(row);
                return row;
            });
            callback(options);
        }, error: () => callback()});
    };
    const initVoucherSelect = () => {
        if ($("#MATCHED_VOUCHER_ID")[0].selectize) {
            voucherSelect = $("#MATCHED_VOUCHER_ID")[0].selectize;
            return;
        }
        $("#MATCHED_VOUCHER_ID").selectize({
            valueField: 'ID',
            labelField: 'TEXT',
            searchField: ['TEXT', 'VCH_NO', 'BILL_NO', 'ORDER_NO', 'LEDGER_NAME', 'PARTICULARS'],
            create: false,
            preload: false,
            load: loadVoucherOptions,
            render: {
                option: (item, escape) => '<div><strong>' + escape(((item.VCH_TYPE || 'Voucher') + ' ' + (item.VCH_NO || ('#' + item.ID))).trim()) + '</strong><br><small>' + escape((item.LEDGER_NAME || item.PARTICULARS || '-') + ' | ' + parseFloat(item.MATCH_AMOUNT || 0).toFixed(2) + ' | ' + fmtDate(item.LONGDATE)) + '</small></div>',
                item: (item, escape) => '<div>' + escape(voucherOptionText(item)) + '</div>'
            }
        });
        voucherSelect = $("#MATCHED_VOUCHER_ID")[0].selectize;
    };
    const renderTable = () => {
        const table = $('.datatable').DataTable();
        table.clear();
        rows.forEach((row, index) => {
            const url = voucherUrl(row);
            const openBtn = url ? `<a class="btn btn-sm btn-outline-info me-1" href="${url}" target="_blank">Open</a>` : '';
            const confirmBtn = parseInt(row.MATCHED_VOUCHER_ID || 0) > 0 && row.MATCH_STATUS !== 'MATCHED' ? `<button class="btn btn-sm btn-outline-success me-1" onclick="confirmSuggestedMatch(rows[${index}])">Confirm</button>` : '';
            const createBtn = parseInt(row.MATCHED_VOUCHER_ID || 0) > 0 ? '' : `<button class="btn btn-sm btn-outline-primary me-1" onclick="openCreateVoucher(rows[${index}])">Voucher</button>`;
            const actions = `${openBtn}${confirmBtn}${createBtn}<button class="btn btn-sm btn-outline-success me-1" onclick="openManualMatch(rows[${index}])">Match</button><button class="btn btn-sm btn-outline-warning me-1" onclick="setStatus(${row.ID}, 'IGNORED')">Ignore</button><button class="btn btn-sm btn-outline-secondary" onclick="setStatus(${row.ID}, 'UNMATCHED')">Unmatch</button>`;
            const note = matchedVoucherLabel(row) ? matchedVoucherLabel(row) + '<br><small>' + safeText(row.MATCH_NOTES) + '</small>' : safeText(row.MATCH_NOTES);
            table.row.add([index + 1, fmtDate(row.TXN_DATE), safeText((row.BANK_NAME || '') + ' - ' + (row.ACCOUNT_NAME || '')), safeText(row.DESCRIPTION), safeText(row.REFERENCE_NO), parseFloat(row.DEBIT_AMOUNT || 0).toFixed(2), parseFloat(row.CREDIT_AMOUNT || 0).toFixed(2), parseFloat(row.BALANCE_AMOUNT || 0).toFixed(2), safeText(row.MATCH_STATUS), note, actions]);
        });
        table.draw(false);
    };
    const suggestMatches = () => {
        $("#suggest_btn").prop("disabled", true).text("Checking...");
        $.ajax({url: "/api/bank_feeds/suggest_matches", type: "POST", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                const rs = json.RS || {};
                toastr.success("Suggestions updated: " + (rs.SUGGESTED_ROWS || 0) + " | ERP: " + (rs.VOUCHER_SUGGESTED_ROWS || 0) + " | Rules: " + (rs.RULE_SUGGESTED_ROWS || 0));
                loadRows();
            } else { toastr.error(json.MASSAGE || "Unable to suggest matches"); }
        }, error: () => toastr.error("Unable to suggest matches"), complete: () => $("#suggest_btn").prop("disabled", false).text("Suggest Matches")});
    };
    const bulkConfirmSuggested = () => {
        const count = rows.filter((row) => row.MATCH_STATUS === 'SUGGESTED' && parseInt(row.MATCHED_VOUCHER_ID || 0) > 0).length;
        if (count <= 0) { toastr.info("No suggested voucher matches in current list"); return; }
        if (!confirm("Confirm " + count + " suggested voucher matches?")) { return; }
        $("#bulk_confirm_btn").prop("disabled", true).text("Confirming...");
        $.ajax({url: "/api/bank_feeds/bulk_confirm_suggested", type: "POST", headers: apiHeaders(), data: {MATCH_STATUS: $("#MATCH_STATUS").val(), SEARCH: $("#SEARCH").val()}, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                toastr.success("Bulk confirmed: " + ((json.RS || {}).CONFIRMED_ROWS || 0));
                loadRows();
            } else { toastr.error(json.MASSAGE || "Unable to bulk confirm"); }
        }, error: () => toastr.error("Unable to bulk confirm"), complete: () => $("#bulk_confirm_btn").prop("disabled", false).text("Bulk Confirm")});
    };
    const openManualMatch = (row) => {
        $("#MATCH_ID").val(row.ID || '');
        if (voucherSelect) {
            voucherSelect.clear(true);
            voucherSelect.clearOptions();
            if (parseInt(row.MATCHED_VOUCHER_ID || 0) > 0) {
                const option = {
                    ID: String(row.MATCHED_VOUCHER_ID),
                    VCH_TYPE: row.MATCHED_VOUCHER_TYPE || 'Voucher',
                    VCH_NO: row.MATCHED_VOUCHER_NO || ('#' + row.MATCHED_VOUCHER_ID),
                    LONGDATE: row.TXN_DATE || 0,
                    LEDGER_NAME: row.MATCHED_VOUCHER_PARTICULARS || '',
                    PARTICULARS: row.MATCHED_VOUCHER_PARTICULARS || '',
                    MATCH_AMOUNT: parseFloat(row.CREDIT_AMOUNT || 0) > 0 ? row.CREDIT_AMOUNT : row.DEBIT_AMOUNT
                };
                option.TEXT = voucherOptionText(option);
                voucherSelect.addOption(option);
                voucherSelect.setValue(option.ID, true);
            }
            voucherSelect.load((callback) => loadVoucherOptions('', callback));
        } else {
            $("#MATCHED_VOUCHER_ID").val(row.MATCHED_VOUCHER_ID > 0 ? row.MATCHED_VOUCHER_ID : '');
        }
        $("#MATCH_NOTES").val(row.MATCH_NOTES || '');
        $("#matchModal").modal("show");
    };
    const saveManualMatch = () => {
        $.ajax({url: "/api/bank_feeds/manual_match", type: "POST", headers: apiHeaders(), data: {ID: $("#MATCH_ID").val(), MATCHED_VOUCHER_ID: $("#MATCHED_VOUCHER_ID").val(), MATCH_NOTES: $("#MATCH_NOTES").val()}, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("Transaction matched"); $("#matchModal").modal("hide"); loadRows(); } else { toastr.error(json.MASSAGE || "Unable to match transaction"); }
        }, error: () => toastr.error("Unable to match transaction")});
    };
    const setStatus = (id, status) => {
        $.ajax({url: "/api/bank_feeds/update_transaction_status", type: "POST", headers: apiHeaders(), data: {ID: id, MATCH_STATUS: status, MATCH_NOTES: status === 'IGNORED' ? 'Ignored manually' : ''}, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("Transaction updated"); loadRows(); } else { toastr.error(json.MASSAGE || "Unable to update transaction"); }
        }, error: () => toastr.error("Unable to update transaction")});
    };
    const confirmSuggestedMatch = (row) => {
        $.ajax({url: "/api/bank_feeds/update_transaction_status", type: "POST", headers: apiHeaders(), data: {ID: row.ID, MATCH_STATUS: 'MATCHED', MATCH_NOTES: row.MATCH_NOTES || ('Confirmed match to voucher #' + row.MATCHED_VOUCHER_ID)}, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("Suggested voucher confirmed"); loadRows(); } else { toastr.error(json.MASSAGE || "Unable to confirm match"); }
        }, error: () => toastr.error("Unable to confirm match")});
    };
    const openCreateVoucher = (row) => {
        $("#VOUCHER_TXN_ID").val(row.ID || '');
        $("#VOUCHER_TYPE").val(parseFloat(row.CREDIT_AMOUNT || 0) > 0 ? 'RECEIPT' : 'PAYMENT');
        if (partyLedgerSelect) {
            partyLedgerSelect.setValue('', true);
        } else {
            $("#VOUCHER_LEDGER_ID").val('');
        }
        if (bankLedgerSelect) {
            bankLedgerSelect.setValue(row.BANK_LEDGER_ID ? String(row.BANK_LEDGER_ID) : '', true);
        } else {
            $("#VOUCHER_BANK_LEDGER_ID").val(row.BANK_LEDGER_ID || '');
        }
        $("#VOUCHER_NOTES").val(row.DESCRIPTION || '');
        $("#voucherModal").modal("show");
    };
    const createVoucher = () => {
        $.ajax({url: "/api/bank_feeds/create_voucher", type: "POST", headers: apiHeaders(), data: {ID: $("#VOUCHER_TXN_ID").val(), LEDGER_ID: $("#VOUCHER_LEDGER_ID").val(), BANK_LEDGER_ID: $("#VOUCHER_BANK_LEDGER_ID").val(), NOTES: $("#VOUCHER_NOTES").val()}, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("Voucher created #" + ((json.RS || {}).VOUCHER_ID || '')); $("#voucherModal").modal("hide"); loadRows(); } else { toastr.error(json.MASSAGE || "Unable to create voucher"); }
        }, error: () => toastr.error("Unable to create voucher")});
    };
</script>
