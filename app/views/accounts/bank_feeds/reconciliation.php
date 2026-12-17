<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>Bank Reconciliation Report</h4><h6>Matched, suggested and pending bank feed transactions</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-danger" id="lock_btn">Lock Period</button></li>
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-primary" id="bulk_confirm_btn">Bulk Confirm</button></li>
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-dark" id="export_package_btn">Export Package</button></li>
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-success" id="csv_btn">CSV</button></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header" style="padding: 10px;">
                <div class="row align-items-end">
                    <div class="col-md-3"><label class="form-label">Bank Account</label><select class="form-select" id="ACCOUNT_ID"><option value="">All Accounts</option></select></div>
                    <div class="col-md-2"><label class="form-label">Status</label><select class="form-select" id="MATCH_STATUS"><option value="">All</option><option value="UNMATCHED">Unmatched</option><option value="SUGGESTED">Suggested</option><option value="MATCHED">Matched</option><option value="IGNORED">Ignored</option></select></div>
                    <div class="col-md-2"><label class="form-label">From</label><input type="date" class="form-control" id="START_DATE"></div>
                    <div class="col-md-2"><label class="form-label">To</label><input type="date" class="form-control" id="END_DATE"></div>
                    <div class="col-md-3"><button type="button" class="btn btn-primary w-100" id="filter_btn">Load Report</button></div>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-2"><div class="border rounded p-2"><small>Total</small><h5 id="TOTAL_TXNS">0</h5></div></div>
                    <div class="col-md-2"><div class="border rounded p-2"><small>Debit</small><h5 id="TOTAL_DEBIT">0.00</h5></div></div>
                    <div class="col-md-2"><div class="border rounded p-2"><small>Credit</small><h5 id="TOTAL_CREDIT">0.00</h5></div></div>
                    <div class="col-md-2"><div class="border rounded p-2"><small>Matched</small><h5 id="MATCHED_ROWS">0</h5></div></div>
                    <div class="col-md-2"><div class="border rounded p-2"><small>Suggested</small><h5 id="SUGGESTED_ROWS">0</h5></div></div>
                    <div class="col-md-2"><div class="border rounded p-2"><small>Unmatched</small><h5 id="UNMATCHED_ROWS">0</h5></div></div>
                </div>
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead class="thead-light"><tr><th>Sl</th><th>Date</th><th>Account</th><th>Description</th><th>Ref</th><th>Debit</th><th>Credit</th><th>Status</th><th>Voucher</th><th>Score</th><th>Notes</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <h6>Locked Periods</h6>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0"><thead><tr><th>Account</th><th>From</th><th>To</th><th>Closing</th><th>Status</th><th>Notes</th><th>Action</th></tr></thead><tbody id="lock_rows"></tbody></table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="lockModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Lock Reconciliation Period</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="alert alert-light border" id="lock_summary"></div>
        <div class="mb-3"><label class="form-label">Closing Balance</label><input type="number" step="0.01" class="form-control" id="LOCK_CLOSING_BALANCE"></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea class="form-control" id="LOCK_NOTES" rows="3"></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-danger" id="save_lock_btn">Lock Period</button></div>
</div></div></div>

<div class="modal fade" id="unlockModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Unlock Reconciliation Period</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" id="UNLOCK_ID">
        <div class="alert alert-warning" id="unlock_summary"></div>
        <div class="mb-3"><label class="form-label">Unlock Notes</label><textarea class="form-control" id="UNLOCK_NOTES" rows="3"></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-danger" id="save_unlock_btn">Unlock Period</button></div>
</div></div></div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let reportRows = [], lockRows = [];
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const fmtMoney = (value) => parseFloat(value || 0).toFixed(2);
    const fmtDate = (seconds) => { seconds = parseInt(seconds || 0); return seconds ? new Date(seconds * 1000).toLocaleDateString() : '-'; };
    const voucherUrl = (row) => {
        const id = parseInt(row.MATCHED_VOUCHER_ID || 0);
        if (!id) { return ''; }
        const map = {'SALE': 'sale', 'PURCHASE': 'purchase', 'RECEIPT': 'receipt', 'PAYMENT': 'payment'};
        const type = (row.MATCHED_VOUCHER_TYPE || '').toUpperCase();
        return map[type] ? '/voucher/' + map[type] + '/' + id : '';
    };
    const voucherLabel = (row) => {
        if (parseInt(row.MATCHED_VOUCHER_ID || 0) <= 0) { return ''; }
        return ((row.MATCHED_VOUCHER_TYPE || 'Voucher') + ' ' + (row.MATCHED_VOUCHER_NO || ('#' + row.MATCHED_VOUCHER_ID))).trim();
    };
    $(document).ready(() => {
        $('.datatable').DataTable({searching: true, paging: true, ordering: true, info: true});
        loadAccounts();
        loadReport();
        loadLocks();
        $(document).on("click", "#filter_btn,#refresh_report", loadReport);
        $(document).on("click", "#bulk_confirm_btn", bulkConfirmSuggested);
        $(document).on("click", "#csv_btn", downloadCsv);
        $(document).on("click", "#export_package_btn", exportPackage);
        $(document).on("click", "#lock_btn", openLockModal);
        $(document).on("click", "#save_lock_btn", saveLock);
        $(document).on("click", "#save_unlock_btn", saveUnlock);
        $(document).on("change", "#ACCOUNT_ID", loadLocks);
    });
    const loadAccounts = () => {
        $.ajax({url: "/api/bank_feeds/accounts", type: "POST", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            const rows = json.RS || [];
            rows.forEach((row) => $("#ACCOUNT_ID").append('<option value="' + row.ID + '">' + safeText(row.BANK_NAME + ' - ' + row.ACCOUNT_NAME) + '</option>'));
        }});
    };
    const filters = () => ({ACCOUNT_ID: $("#ACCOUNT_ID").val(), MATCH_STATUS: $("#MATCH_STATUS").val(), START_DATE: $("#START_DATE").val(), END_DATE: $("#END_DATE").val()});
    const loadReport = () => {
        $.ajax({url: "/api/bank_feeds/reconciliation_report", type: "POST", headers: apiHeaders(), data: filters(), success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening Bank Feeds"); return; }
            if (parseInt(json.SUCCESS) <= 0) { toastr.error(json.MASSAGE || "Unable to load report"); return; }
            const rs = json.RS || {};
            reportRows = rs.ROWS || [];
            renderSummary(rs.SUMMARY || {});
            renderTable();
            loadLocks();
        }, error: () => toastr.error("Unable to load report")});
    };
    const loadLocks = () => {
        $.ajax({url: "/api/bank_feeds/locks", type: "POST", headers: apiHeaders(), data: {ACCOUNT_ID: $("#ACCOUNT_ID").val()}, success: (resp) => {
            const json = JSON.parse(resp);
            lockRows = json.RS || [];
            renderLocks();
        }});
    };
    const renderSummary = (summary) => {
        $("#TOTAL_TXNS").text(summary.TOTAL_TXNS || 0);
        $("#TOTAL_DEBIT").text(fmtMoney(summary.TOTAL_DEBIT));
        $("#TOTAL_CREDIT").text(fmtMoney(summary.TOTAL_CREDIT));
        $("#MATCHED_ROWS").text(summary.MATCHED_ROWS || 0);
        $("#SUGGESTED_ROWS").text(summary.SUGGESTED_ROWS || 0);
        $("#UNMATCHED_ROWS").text(summary.UNMATCHED_ROWS || 0);
    };
    const renderTable = () => {
        const table = $('.datatable').DataTable();
        table.clear();
        reportRows.forEach((row, index) => {
            const url = voucherUrl(row);
            const voucher = url ? '<a href="' + url + '" target="_blank">' + safeText(voucherLabel(row)) + '</a>' : safeText(voucherLabel(row));
            table.row.add([index + 1, fmtDate(row.TXN_DATE), safeText((row.BANK_NAME || '') + ' - ' + (row.ACCOUNT_NAME || '')), safeText(row.DESCRIPTION), safeText(row.REFERENCE_NO), fmtMoney(row.DEBIT_AMOUNT), fmtMoney(row.CREDIT_AMOUNT), safeText(row.MATCH_STATUS), voucher, fmtMoney(row.MATCH_SCORE), safeText(row.MATCH_NOTES)]);
        });
        table.draw(false);
    };
    const renderLocks = () => {
        if (!lockRows.length) {
            $("#lock_rows").html('<tr><td colspan="7">No locked periods.</td></tr>');
            return;
        }
        $("#lock_rows").html(lockRows.map((row, index) => {
            const status = row.LOCK_STATUS === 'LOCKED' ? '<span class="badge bg-danger">LOCKED</span>' : '<span class="badge bg-secondary">UNLOCKED</span>';
            const notes = safeText(row.NOTES) + (row.UNLOCK_NOTES ? '<br><small>Unlock: ' + safeText(row.UNLOCK_NOTES) + '</small>' : '');
            const action = row.LOCK_STATUS === 'LOCKED' ? '<button type="button" class="btn btn-sm btn-outline-warning" onclick="openUnlockModal(lockRows[' + index + '])">Unlock</button>' : '';
            return '<tr><td>' + safeText((row.BANK_NAME || '') + ' - ' + (row.ACCOUNT_NAME || '')) + '</td><td>' + fmtDate(row.START_DATE) + '</td><td>' + fmtDate(row.END_DATE) + '</td><td>' + fmtMoney(row.CLOSING_BALANCE) + '</td><td>' + status + '</td><td>' + notes + '</td><td>' + action + '</td></tr>';
        }).join(''));
    };
    const openLockModal = () => {
        if (!$("#ACCOUNT_ID").val()) { toastr.warning("Select one bank account before locking"); return; }
        if (!$("#START_DATE").val() || !$("#END_DATE").val()) { toastr.warning("Select from and to date before locking"); return; }
        const summary = {
            total: parseInt($("#TOTAL_TXNS").text() || 0),
            matched: parseInt($("#MATCHED_ROWS").text() || 0),
            suggested: parseInt($("#SUGGESTED_ROWS").text() || 0),
            unmatched: parseInt($("#UNMATCHED_ROWS").text() || 0),
            debit: parseFloat($("#TOTAL_DEBIT").text() || 0),
            credit: parseFloat($("#TOTAL_CREDIT").text() || 0)
        };
        $("#LOCK_CLOSING_BALANCE").val(fmtMoney(summary.credit - summary.debit));
        $("#LOCK_NOTES").val('');
        $("#lock_summary").html('Rows: <strong>' + summary.total + '</strong> | Matched: <strong>' + summary.matched + '</strong> | Suggested: <strong>' + summary.suggested + '</strong> | Unmatched: <strong>' + summary.unmatched + '</strong><br>Only fully matched periods can be locked.');
        $("#lockModal").modal("show");
    };
    const saveLock = () => {
        $("#save_lock_btn").prop("disabled", true).text("Locking...");
        $.ajax({url: "/api/bank_feeds/create_lock", type: "POST", headers: apiHeaders(), data: {ACCOUNT_ID: $("#ACCOUNT_ID").val(), START_DATE: $("#START_DATE").val(), END_DATE: $("#END_DATE").val(), CLOSING_BALANCE: $("#LOCK_CLOSING_BALANCE").val(), NOTES: $("#LOCK_NOTES").val()}, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                toastr.success("Reconciliation period locked");
                $("#lockModal").modal("hide");
                loadLocks();
                return;
            }
            if (json.MASSAGE === "PERIOD_HAS_PENDING_ROWS") { toastr.error("Cannot lock: period still has unmatched or suggested rows"); return; }
            if (json.MASSAGE === "PERIOD_ALREADY_LOCKED") { toastr.warning("This period overlaps an existing lock"); return; }
            toastr.error(json.MASSAGE || "Unable to lock period");
        }, error: () => toastr.error("Unable to lock period"), complete: () => $("#save_lock_btn").prop("disabled", false).text("Lock Period")});
    };
    const openUnlockModal = (row) => {
        $("#UNLOCK_ID").val(row.ID || '');
        $("#UNLOCK_NOTES").val('');
        $("#unlock_summary").html('Unlock <strong>' + safeText((row.BANK_NAME || '') + ' - ' + (row.ACCOUNT_NAME || '')) + '</strong><br>' + fmtDate(row.START_DATE) + ' to ' + fmtDate(row.END_DATE) + '<br>After unlock, transactions in this period can be changed again.');
        $("#unlockModal").modal("show");
    };
    const saveUnlock = () => {
        if (!$("#UNLOCK_NOTES").val()) { toastr.warning("Enter unlock notes"); return; }
        if (!confirm("Unlock this reconciliation period?")) { return; }
        $("#save_unlock_btn").prop("disabled", true).text("Unlocking...");
        $.ajax({url: "/api/bank_feeds/unlock_lock", type: "POST", headers: apiHeaders(), data: {ID: $("#UNLOCK_ID").val(), UNLOCK_NOTES: $("#UNLOCK_NOTES").val()}, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                toastr.success("Reconciliation period unlocked");
                $("#unlockModal").modal("hide");
                loadLocks();
                return;
            }
            toastr.error(json.MASSAGE || "Unable to unlock period");
        }, error: () => toastr.error("Unable to unlock period"), complete: () => $("#save_unlock_btn").prop("disabled", false).text("Unlock Period")});
    };
    const csvCell = (value) => '"' + String(value == null ? '' : value).replace(/"/g, '""') + '"';
    const downloadCsvFile = (name, headers, dataRows) => {
        const lines = [headers.map(csvCell).join(',')];
        dataRows.forEach((row) => lines.push(headers.map((header) => csvCell(row[header])).join(',')));
        const blob = new Blob([lines.join("\n")], {type: 'text/csv;charset=utf-8;'});
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = name;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };
    const packagePrefix = () => {
        const account = $("#ACCOUNT_ID option:selected").text().replace(/[^a-z0-9]+/gi, '_').replace(/^_+|_+$/g, '') || 'ALL_ACCOUNTS';
        const from = $("#START_DATE").val() || 'START';
        const to = $("#END_DATE").val() || 'END';
        return 'BANK_FEED_RECON_' + account + '_' + from + '_' + to;
    };
    const packageRows = (rows, dateFields) => (rows || []).map((row) => {
        const copy = Object.assign({}, row);
        dateFields.forEach((field) => copy[field] = fmtDate(copy[field]));
        return copy;
    });
    const exportPackage = () => {
        $("#export_package_btn").prop("disabled", true).text("Preparing...");
        $.ajax({url: "/api/bank_feeds/export_package", type: "POST", headers: apiHeaders(), data: filters(), success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) <= 0) { toastr.error(json.MASSAGE || "Unable to export package"); return; }
            const rs = json.RS || {};
            const prefix = packagePrefix();
            const files = [
                {name: prefix + '_reconciliation.csv', headers: ['ID','TXN_DATE','BANK_NAME','ACCOUNT_NAME','DESCRIPTION','REFERENCE_NO','CHEQUE_NO','DEBIT_AMOUNT','CREDIT_AMOUNT','BALANCE_AMOUNT','MATCH_STATUS','MATCH_SCORE','MATCH_NOTES','MATCHED_VOUCHER_TYPE','MATCHED_VOUCHER_NO'], rows: packageRows(rs.RECONCILIATION, ['TXN_DATE'])},
                {name: prefix + '_imports.csv', headers: ['ID','CREATE_ON','BANK_NAME','ACCOUNT_NAME','FILE_NAME','IMPORT_STATUS','TOTAL_ROWS','IMPORTED_ROWS','DUPLICATE_ROWS','FAILED_ROWS','BALANCE_STATUS','BALANCE_DIFFERENCE','CALCULATED_CLOSING_BALANCE','STATEMENT_CLOSING_BALANCE'], rows: packageRows(rs.IMPORTS, ['CREATE_ON'])},
                {name: prefix + '_duplicates.csv', headers: ['ID','ROW_NO','TXN_DATE','BANK_NAME','ACCOUNT_NAME','FILE_NAME','DUPLICATE_REASON','DESCRIPTION','REFERENCE_NO','DEBIT_AMOUNT','CREDIT_AMOUNT','EXISTING_TXN_ID'], rows: packageRows(rs.DUPLICATES, ['TXN_DATE'])},
                {name: prefix + '_audit.csv', headers: ['ID','STARTED_ON','SYNC_TYPE','STATUS','TOTAL_ROWS','SUCCESS_ROWS','FAILED_ROWS','REFERENCE_TYPE','REFERENCE_ID','MESSAGE','CREATE_BY'], rows: packageRows(rs.AUDIT, ['STARTED_ON'])},
                {name: prefix + '_locks.csv', headers: ['ID','BANK_NAME','ACCOUNT_NAME','START_DATE','END_DATE','CLOSING_BALANCE','LOCK_STATUS','NOTES','LOCKED_ON','LOCKED_BY','UNLOCKED_ON','UNLOCKED_BY','UNLOCK_NOTES'], rows: packageRows(rs.LOCKS, ['START_DATE','END_DATE','LOCKED_ON','UNLOCKED_ON'])}
            ];
            files.forEach((file, index) => setTimeout(() => downloadCsvFile(file.name, file.headers, file.rows), index * 300));
            toastr.success("Export package prepared: " + files.length + " CSV files");
        }, error: () => toastr.error("Unable to export package"), complete: () => $("#export_package_btn").prop("disabled", false).text("Export Package")});
    };
    const bulkConfirmSuggested = () => {
        const count = reportRows.filter((row) => row.MATCH_STATUS === 'SUGGESTED' && parseInt(row.MATCHED_VOUCHER_ID || 0) > 0).length;
        if (count <= 0) { toastr.info("No suggested voucher matches in current report"); return; }
        if (!confirm("Confirm " + count + " suggested voucher matches from this report filter?")) { return; }
        $("#bulk_confirm_btn").prop("disabled", true).text("Confirming...");
        $.ajax({url: "/api/bank_feeds/bulk_confirm_suggested", type: "POST", headers: apiHeaders(), data: filters(), success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                toastr.success("Bulk confirmed: " + ((json.RS || {}).CONFIRMED_ROWS || 0));
                loadReport();
            } else { toastr.error(json.MASSAGE || "Unable to bulk confirm"); }
        }, error: () => toastr.error("Unable to bulk confirm"), complete: () => $("#bulk_confirm_btn").prop("disabled", false).text("Bulk Confirm")});
    };
    const downloadCsv = () => {
        const header = ['Sl', 'Date', 'Account', 'Description', 'Reference', 'Debit', 'Credit', 'Status', 'Voucher', 'Score', 'Notes'];
        const lines = [header.map(csvCell).join(',')];
        reportRows.forEach((row, index) => {
            lines.push([
                index + 1,
                fmtDate(row.TXN_DATE),
                (row.BANK_NAME || '') + ' - ' + (row.ACCOUNT_NAME || ''),
                row.DESCRIPTION || '',
                row.REFERENCE_NO || '',
                fmtMoney(row.DEBIT_AMOUNT),
                fmtMoney(row.CREDIT_AMOUNT),
                row.MATCH_STATUS || '',
                voucherLabel(row),
                fmtMoney(row.MATCH_SCORE),
                row.MATCH_NOTES || ''
            ].map(csvCell).join(','));
        });
        const blob = new Blob([lines.join("\n")], {type: 'text/csv;charset=utf-8;'});
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'BANK_RECONCILIATION_REPORT.csv';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };
</script>
