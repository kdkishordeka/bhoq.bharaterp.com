<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>Outlook Delivery Analytics</h4><h6>Email delivery, failures, invoice emails, and payment-link impact</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><a href="/tally/outlook_outbox" class="btn btn-sm btn-outline-secondary">Outbox</a></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header" style="padding: 10px;"><div class="row" id="summary_cards"></div></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0"><thead class="thead-light"><tr><th>Error</th><th class="text-end">Count</th></tr></thead><tbody id="errors_body"></tbody></table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const fmtDate = (seconds) => { seconds = parseInt(seconds || 0); return seconds ? new Date(seconds * 1000).toLocaleString() : '-'; };
    const card = (title, value, extra) => `<div class="col-xl-3 col-md-4 col-sm-6 mb-2"><div class="border rounded p-2 h-100"><div class="text-muted small">${safeText(title)}</div><div class="fs-5 fw-bold">${safeText(value)}</div><div class="small">${safeText(extra || '')}</div></div></div>`;
    $(document).ready(() => {
        loadAnalytics();
        $(document).on("click", "#refresh_report", loadAnalytics);
    });
    const loadAnalytics = () => {
        $.ajax({url: "/api/outlook/delivery_analytics", type: "POST", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening Outlook analytics"); return; }
            const rs = json.RS || {};
            const s = rs.SUMMARY || {};
            const inv = rs.INVOICE_EMAILS || {};
            const pay = rs.PAYMENT_LINKS || {};
            $("#summary_cards").html(
                card("Total Emails", parseInt(s.TOTAL || 0), "Sent " + parseInt(s.SENT || 0) + ", Failed " + parseInt(s.FAILED || 0)) +
                card("Failure Rate", (s.FAILURE_RATE || 0) + "%", "Queued " + parseInt(s.QUEUED || 0) + ", Draft " + parseInt(s.DRAFT || 0)) +
                card("Last Sent", fmtDate(s.LAST_SENT_ON), "Latest successful delivery") +
                card("Invoice Emails", parseInt(inv.TOTAL || 0), "Sent " + parseInt(inv.SENT || 0) + ", Failed " + parseInt(inv.FAILED || 0)) +
                card("With Payment Link", parseInt(pay.WITH_PAYMENT_LINK || 0), "Invoice emails linked to Razorpay") +
                card("Paid Links", parseInt(pay.PAID_LINKS || 0), "Paid after email " + parseInt(pay.PAID_AFTER_EMAIL || 0))
            );
            let html = "";
            (rs.TOP_ERRORS || []).forEach((row) => html += `<tr><td>${safeText(row.LAST_ERROR)}</td><td class="text-end">${safeText(row.TOTAL)}</td></tr>`);
            $("#errors_body").html(html || '<tr><td colspan="2" class="text-center text-muted">No failed email errors found.</td></tr>');
        }, error: () => toastr.error("Unable to load Outlook delivery analytics")});
    };
</script>
