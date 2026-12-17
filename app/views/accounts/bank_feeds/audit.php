<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>Bank Feed Audit</h4><h6>Import, rollback, voucher, lock and unlock activity</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-success" id="csv_btn">CSV</button></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header" style="padding: 10px;">
                <div class="row align-items-end">
                    <div class="col-md-3"><label class="form-label">Action</label><select class="form-select" id="SYNC_TYPE"><option value="">All Actions</option><option value="IMPORT_BANK_CSV">Import CSV</option><option value="ROLLBACK_BANK_CSV">Rollback CSV</option><option value="CREATE_BANK_VOUCHER">Create Voucher</option><option value="LOCK_BANK_RECONCILIATION">Lock Period</option><option value="UNLOCK_BANK_RECONCILIATION">Unlock Period</option></select></div>
                    <div class="col-md-2"><label class="form-label">Status</label><select class="form-select" id="STATUS"><option value="">All</option><option value="SUCCESS">Success</option><option value="PARTIAL">Partial</option><option value="FAILED">Failed</option></select></div>
                    <div class="col-md-2"><label class="form-label">From</label><input type="date" class="form-control" id="START_DATE"></div>
                    <div class="col-md-2"><label class="form-label">To</label><input type="date" class="form-control" id="END_DATE"></div>
                    <div class="col-md-3"><button type="button" class="btn btn-primary w-100" id="filter_btn">Load Audit</button></div>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-3"><div class="border rounded p-2"><small>Events</small><h5 id="TOTAL_EVENTS">0</h5></div></div>
                    <div class="col-md-3"><div class="border rounded p-2"><small>Total Rows</small><h5 id="TOTAL_ROWS">0</h5></div></div>
                    <div class="col-md-3"><div class="border rounded p-2"><small>Success Rows</small><h5 id="SUCCESS_ROWS">0</h5></div></div>
                    <div class="col-md-3"><div class="border rounded p-2"><small>Failed Rows</small><h5 id="FAILED_ROWS">0</h5></div></div>
                </div>
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead class="thead-light"><tr><th>Sl</th><th>Time</th><th>Action</th><th>Status</th><th>Total</th><th>Success</th><th>Failed</th><th>Message</th><th>User</th><th>Action</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="detailModal" tabindex="-1"><div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Audit Detail</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body" id="detail_body"></div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button></div>
</div></div></div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let rows = [];
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const fmtDate = (seconds) => { seconds = parseInt(seconds || 0); return seconds ? new Date(seconds * 1000).toLocaleString() : '-'; };
    const actionLabel = (type) => ({
        IMPORT_BANK_CSV: 'Import CSV',
        ROLLBACK_BANK_CSV: 'Rollback CSV',
        CREATE_BANK_VOUCHER: 'Create Voucher',
        LOCK_BANK_RECONCILIATION: 'Lock Period',
        UNLOCK_BANK_RECONCILIATION: 'Unlock Period'
    }[type] || type || '');
    $(document).ready(() => {
        $('.datatable').DataTable({searching: true, paging: true, ordering: true, info: true});
        loadRows();
        $(document).on("click", "#filter_btn,#refresh_report", loadRows);
        $(document).on("click", "#csv_btn", downloadCsv);
    });
    const filters = () => ({SYNC_TYPE: $("#SYNC_TYPE").val(), STATUS: $("#STATUS").val(), START_DATE: $("#START_DATE").val(), END_DATE: $("#END_DATE").val()});
    const loadRows = () => {
        $.ajax({url: "/api/bank_feeds/audit_logs", type: "POST", headers: apiHeaders(), data: filters(), success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening Bank Feeds"); return; }
            rows = json.RS || [];
            renderSummary();
            renderTable();
        }, error: () => toastr.error("Unable to load audit")});
    };
    const renderSummary = () => {
        let total = 0, success = 0, failed = 0;
        rows.forEach((row) => {
            total += parseInt(row.TOTAL_ROWS || 0);
            success += parseInt(row.SUCCESS_ROWS || 0);
            failed += parseInt(row.FAILED_ROWS || 0);
        });
        $("#TOTAL_EVENTS").text(rows.length);
        $("#TOTAL_ROWS").text(total);
        $("#SUCCESS_ROWS").text(success);
        $("#FAILED_ROWS").text(failed);
    };
    const renderTable = () => {
        const table = $('.datatable').DataTable();
        table.clear();
        rows.forEach((row, index) => {
            const viewBtn = parseInt(row.REFERENCE_ID || 0) > 0 ? '<button type="button" class="btn btn-sm btn-outline-primary" onclick="openDetail(rows[' + index + '])">View</button>' : '';
            table.row.add([index + 1, fmtDate(row.STARTED_ON), safeText(actionLabel(row.SYNC_TYPE)), safeText(row.STATUS), row.TOTAL_ROWS || 0, row.SUCCESS_ROWS || 0, row.FAILED_ROWS || 0, safeText(row.MESSAGE), safeText(row.CREATE_BY), viewBtn]);
        });
        table.draw(false);
    };
    const openDetail = (row) => {
        $("#detail_body").html("Loading...");
        $("#detailModal .modal-title").text(actionLabel(row.SYNC_TYPE) + " Detail");
        $("#detailModal").modal("show");
        $.ajax({url: "/api/bank_feeds/audit_detail", type: "POST", headers: apiHeaders(), data: {ID: row.ID}, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) <= 0) { $("#detail_body").html(safeText(json.MASSAGE || "Unable to load detail")); return; }
            renderDetail(json.RS || {});
        }, error: () => $("#detail_body").html("Unable to load detail")});
    };
    const renderDetail = (rs) => {
        const log = rs.LOG || {}, ref = rs.REFERENCE || {};
        let html = '<div class="row g-2 mb-3">'
            + '<div class="col-md-3"><div class="border rounded p-2"><small>Action</small><h6>' + safeText(actionLabel(log.SYNC_TYPE)) + '</h6></div></div>'
            + '<div class="col-md-3"><div class="border rounded p-2"><small>Status</small><h6>' + safeText(log.STATUS) + '</h6></div></div>'
            + '<div class="col-md-3"><div class="border rounded p-2"><small>Time</small><h6>' + fmtDate(log.STARTED_ON) + '</h6></div></div>'
            + '<div class="col-md-3"><div class="border rounded p-2"><small>Reference</small><h6>' + safeText((log.REFERENCE_TYPE || '-') + ' #' + (log.REFERENCE_ID || '-')) + '</h6></div></div>'
            + '</div>';
        if (log.REFERENCE_TYPE === 'BANK_IMPORT') {
            html += importDetailHtml(ref, rs.ROWS || [], rs.DUPLICATES || []);
        } else if (log.REFERENCE_TYPE === 'BANK_TRANSACTION') {
            html += transactionDetailHtml(ref);
        } else if (log.REFERENCE_TYPE === 'BANK_LOCK') {
            html += lockDetailHtml(ref);
        } else {
            html += '<div class="alert alert-light border">' + safeText(log.MESSAGE) + '</div>';
        }
        $("#detail_body").html(html);
    };
    const importDetailHtml = (ref, detailRows, duplicates) => {
        let html = '<h6>Import</h6><div class="table-responsive mb-3"><table class="table table-sm"><tbody>'
            + '<tr><th>Account</th><td>' + safeText((ref.BANK_NAME || '') + ' - ' + (ref.ACCOUNT_NAME || '')) + '</td><th>File</th><td>' + safeText(ref.FILE_NAME) + '</td></tr>'
            + '<tr><th>Status</th><td>' + safeText(ref.IMPORT_STATUS) + '</td><th>Balance</th><td>' + safeText(ref.BALANCE_STATUS) + ' | Diff ' + (ref.BALANCE_DIFFERENCE || 0) + '</td></tr>'
            + '<tr><th>Total</th><td>' + safeText(ref.TOTAL_ROWS) + '</td><th>Imported</th><td>' + safeText(ref.IMPORTED_ROWS) + '</td></tr>'
            + '</tbody></table></div>';
        html += '<h6>Imported Rows</h6><div class="table-responsive mb-3"><table class="table table-sm"><thead><tr><th>Row</th><th>Date</th><th>Description</th><th>Ref</th><th>Debit</th><th>Credit</th><th>Status</th></tr></thead><tbody>'
            + detailRows.map((row) => '<tr><td>' + safeText(row.ROW_NO) + '</td><td>' + fmtDate(row.TXN_DATE) + '</td><td>' + safeText(row.DESCRIPTION) + '</td><td>' + safeText(row.REFERENCE_NO) + '</td><td>' + safeText(row.DEBIT_AMOUNT) + '</td><td>' + safeText(row.CREDIT_AMOUNT) + '</td><td>' + safeText(row.MATCH_STATUS) + '</td></tr>').join('')
            + '</tbody></table></div>';
        html += '<h6>Duplicate Rows</h6><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Row</th><th>Reason</th><th>Date</th><th>Description</th><th>Debit</th><th>Credit</th></tr></thead><tbody>'
            + (duplicates.length ? duplicates.map((row) => '<tr><td>' + safeText(row.ROW_NO) + '</td><td>' + safeText(row.DUPLICATE_REASON) + '</td><td>' + fmtDate(row.TXN_DATE) + '</td><td>' + safeText(row.DESCRIPTION) + '</td><td>' + safeText(row.DEBIT_AMOUNT) + '</td><td>' + safeText(row.CREDIT_AMOUNT) + '</td></tr>').join('') : '<tr><td colspan="6">No duplicate rows.</td></tr>')
            + '</tbody></table></div>';
        return html;
    };
    const transactionDetailHtml = (ref) => {
        const voucher = ref.MATCHED_VOUCHER_ID > 0 ? safeText((ref.MATCHED_VOUCHER_TYPE || 'Voucher') + ' ' + (ref.MATCHED_VOUCHER_NO || ('#' + ref.MATCHED_VOUCHER_ID))) : '-';
        return '<h6>Bank Transaction</h6><div class="table-responsive"><table class="table table-sm"><tbody>'
            + '<tr><th>Account</th><td>' + safeText((ref.BANK_NAME || '') + ' - ' + (ref.ACCOUNT_NAME || '')) + '</td><th>Date</th><td>' + fmtDate(ref.TXN_DATE) + '</td></tr>'
            + '<tr><th>Description</th><td colspan="3">' + safeText(ref.DESCRIPTION) + '</td></tr>'
            + '<tr><th>Reference</th><td>' + safeText(ref.REFERENCE_NO) + '</td><th>Voucher</th><td>' + voucher + '</td></tr>'
            + '<tr><th>Debit</th><td>' + safeText(ref.DEBIT_AMOUNT) + '</td><th>Credit</th><td>' + safeText(ref.CREDIT_AMOUNT) + '</td></tr>'
            + '</tbody></table></div>';
    };
    const lockDetailHtml = (ref) => {
        return '<h6>Period Lock</h6><div class="table-responsive"><table class="table table-sm"><tbody>'
            + '<tr><th>Account</th><td>' + safeText((ref.BANK_NAME || '') + ' - ' + (ref.ACCOUNT_NAME || '')) + '</td><th>Status</th><td>' + safeText(ref.LOCK_STATUS) + '</td></tr>'
            + '<tr><th>From</th><td>' + fmtDate(ref.START_DATE) + '</td><th>To</th><td>' + fmtDate(ref.END_DATE) + '</td></tr>'
            + '<tr><th>Closing</th><td>' + safeText(ref.CLOSING_BALANCE) + '</td><th>Locked On</th><td>' + fmtDate(ref.LOCKED_ON) + '</td></tr>'
            + '<tr><th>Notes</th><td colspan="3">' + safeText(ref.NOTES) + '</td></tr>'
            + '<tr><th>Unlock Notes</th><td colspan="3">' + safeText(ref.UNLOCK_NOTES) + '</td></tr>'
            + '</tbody></table></div>';
    };
    const csvCell = (value) => '"' + String(value == null ? '' : value).replace(/"/g, '""') + '"';
    const downloadCsv = () => {
        const header = ['Sl', 'Time', 'Action', 'Status', 'Total', 'Success', 'Failed', 'Message', 'User'];
        const lines = [header.map(csvCell).join(',')];
        rows.forEach((row, index) => lines.push([index + 1, fmtDate(row.STARTED_ON), actionLabel(row.SYNC_TYPE), row.STATUS || '', row.TOTAL_ROWS || 0, row.SUCCESS_ROWS || 0, row.FAILED_ROWS || 0, row.MESSAGE || '', row.CREATE_BY || ''].map(csvCell).join(',')));
        const blob = new Blob([lines.join("\n")], {type: 'text/csv;charset=utf-8;'});
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'BANK_FEED_AUDIT.csv';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };
</script>
