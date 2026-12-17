<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>Bank Feed Dashboard</h4><h6>Import, match and reconcile bank statement transactions</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><a href="/tally/bank_feed_imports" class="btn btn-sm btn-outline-success">Import CSV</a></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="row g-2 px-2" id="summary_cards">
            <div class="col-md-2"><a class="card no-search h-100" href="/tally/bank_feed_transactions"><div class="card-body"><div class="text-muted">Total</div><h3 id="TOTAL_TXNS">0</h3></div></a></div>
            <div class="col-md-2"><a class="card no-search h-100" href="/tally/bank_feed_transactions?status=UNMATCHED"><div class="card-body"><div class="text-muted">Unmatched</div><h3 id="UNMATCHED_ROWS">0</h3></div></a></div>
            <div class="col-md-2"><a class="card no-search h-100" href="/tally/bank_feed_transactions?status=SUGGESTED"><div class="card-body"><div class="text-muted">Suggested</div><h3 id="SUGGESTED_ROWS">0</h3></div></a></div>
            <div class="col-md-2"><a class="card no-search h-100" href="/tally/bank_feed_transactions?status=MATCHED"><div class="card-body"><div class="text-muted">Matched</div><h3 id="MATCHED_ROWS">0</h3></div></a></div>
            <div class="col-md-2"><a class="card no-search h-100" href="/tally/bank_feed_transactions?status=IGNORED"><div class="card-body"><div class="text-muted">Ignored</div><h3 id="IGNORED_ROWS">0</h3></div></a></div>
            <div class="col-md-2"><div class="card no-search h-100"><div class="card-body"><div class="text-muted">Net Flow</div><h3 id="NET_FLOW">0.00</h3></div></div></div>
        </div>

        <div class="row g-2 p-2">
            <div class="col-lg-6">
                <div class="card no-search" style="border-radius: 0px;">
                    <div class="card-header d-flex justify-content-between align-items-center"><h5 class="mb-0">Account Summary</h5><a href="/tally/bank_feed_config" class="btn btn-sm btn-outline-secondary">Accounts</a></div>
                    <div class="card-body p-0"><div class="table-responsive">
                        <table class="table mb-0" id="account_table"><thead class="thead-light"><tr><th>Account</th><th>Total</th><th>Unmatched</th><th>Matched</th><th>Debit</th><th>Credit</th></tr></thead><tbody></tbody></table>
                    </div></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card no-search" style="border-radius: 0px;">
                    <div class="card-header d-flex justify-content-between align-items-center"><h5 class="mb-0">Recent Imports</h5><a href="/tally/bank_feed_imports" class="btn btn-sm btn-outline-secondary">Imports</a></div>
                    <div class="card-body p-0"><div class="table-responsive">
                        <table class="table mb-0" id="import_table"><thead class="thead-light"><tr><th>Date</th><th>Account</th><th>Status</th><th>Total</th><th>Imported</th><th>Failed</th></tr></thead><tbody></tbody></table>
                    </div></div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 px-2 pb-2 flex-wrap">
            <a href="/tally/bank_feed_transactions" class="btn btn-outline-primary">All Transactions</a>
            <a href="/tally/bank_feed_rules" class="btn btn-outline-primary">Match Rules</a>
            <a href="/tally/bank_feed_imports" class="btn btn-outline-success">Import Statement</a>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const fmtMoney = (value) => parseFloat(value || 0).toFixed(2);
    const fmtDate = (seconds) => { seconds = parseInt(seconds || 0); return seconds ? new Date(seconds * 1000).toLocaleString() : '-'; };
    $(document).ready(() => {
        loadDashboard();
        $(document).on("click", "#refresh_report", loadDashboard);
    });
    const loadDashboard = () => {
        $.ajax({url: "/api/bank_feeds/dashboard", type: "GET", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening Bank Feeds"); return; }
            const rs = json.RS || {};
            renderSummary(rs.SUMMARY || {});
            renderAccounts(rs.ACCOUNTS || []);
            renderImports(rs.IMPORTS || []);
        }, error: () => toastr.error("Unable to load bank dashboard")});
    };
    const renderSummary = (s) => {
        $("#TOTAL_TXNS").text(s.TOTAL_TXNS || 0);
        $("#UNMATCHED_ROWS").text(s.UNMATCHED_ROWS || 0);
        $("#SUGGESTED_ROWS").text(s.SUGGESTED_ROWS || 0);
        $("#MATCHED_ROWS").text(s.MATCHED_ROWS || 0);
        $("#IGNORED_ROWS").text(s.IGNORED_ROWS || 0);
        $("#NET_FLOW").text(fmtMoney(parseFloat(s.TOTAL_CREDIT || 0) - parseFloat(s.TOTAL_DEBIT || 0)));
    };
    const renderAccounts = (rows) => {
        const body = $("#account_table tbody").empty();
        rows.forEach((row) => body.append(`<tr><td>${safeText((row.BANK_NAME || '') + ' - ' + (row.ACCOUNT_NAME || ''))}</td><td>${row.TOTAL_TXNS || 0}</td><td>${row.UNMATCHED_ROWS || 0}</td><td>${row.MATCHED_ROWS || 0}</td><td>${fmtMoney(row.TOTAL_DEBIT)}</td><td>${fmtMoney(row.TOTAL_CREDIT)}</td></tr>`));
        if (!rows.length) body.append('<tr><td colspan="6" class="text-center text-muted">No bank feed accounts</td></tr>');
    };
    const renderImports = (rows) => {
        const body = $("#import_table tbody").empty();
        rows.forEach((row) => body.append(`<tr><td>${fmtDate(row.CREATE_ON)}</td><td>${safeText((row.BANK_NAME || '') + ' - ' + (row.ACCOUNT_NAME || ''))}</td><td>${safeText(row.IMPORT_STATUS || '')}</td><td>${row.TOTAL_ROWS || 0}</td><td>${row.IMPORTED_ROWS || 0}</td><td>${row.FAILED_ROWS || 0}</td></tr>`));
        if (!rows.length) body.append('<tr><td colspan="6" class="text-center text-muted">No imports yet</td></tr>');
    };
</script>
