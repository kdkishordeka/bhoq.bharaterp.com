<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Razorpay Payment Links</h4>
                    <h6>Track payment links, payment status, and ERP receipt posting</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <button type="button" class="btn btn-sm btn-outline-success" id="export_google_sheets_btn">Export to Google Sheets</button>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
        </div>

        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="total_links">0</h3>
                    <p>Total Links</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-success mb-4">
                    <h3 class="counters" id="paid_links">0</h3>
                    <p>Paid Links</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-info mb-4 text-end">
                    <h3 class="counters" id="posted_links">0</h3>
                    <p>Receipt Posted</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-warning mb-4 text-end">
                    <h3 class="counters" id="total_amount">0.00</h3>
                    <p>Total Amount</p>
                </div>
            </div>
        </div>

        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px; margin-top: -10px;">
            <div class="card-header" style="padding: 10px;">
                <div class="row align-items-end">
                    <div class="col-md-2">
                        <label class="form-label">From</label>
                        <input type="date" class="form-control" id="FROM_DATE">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">To</label>
                        <input type="date" class="form-control" id="TO_DATE">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Payment Status</label>
                        <select class="form-select" id="STATUS">
                            <option value="">All</option>
                            <option value="CREATED">Created</option>
                            <option value="PAID">Paid</option>
                            <option value="FAILED">Failed</option>
                            <option value="CANCELLED">Cancelled</option>
                            <option value="EXPIRED">Expired</option>
                            <option value="ERROR">Error</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Post Status</label>
                        <select class="form-select" id="VOUCHER_POST_STATUS">
                            <option value="">All</option>
                            <option value="PENDING">Pending</option>
                            <option value="READY">Ready</option>
                            <option value="POSTED">Posted</option>
                            <option value="ERROR">Error</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Search</label>
                        <input type="text" class="form-control" id="SEARCH" placeholder="Invoice, customer, link id, payment id">
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-primary w-100" id="filter_btn">Go</button>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead class="thead-light">
                            <tr>
                                <th>Sl</th>
                                <th>Date</th>
                                <th>Invoice</th>
                                <th>Customer</th>
                                <th class="text-end">Amount</th>
                                <th>Payment Status</th>
                                <th>Post Status</th>
                                <th>WhatsApp</th>
                                <th>Payment ID</th>
                                <th>Link</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let paymentLinks = [];

    const apiHeaders = () => ({
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    });

    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const fmtDate = (seconds) => {
        seconds = parseInt(seconds || 0);
        if (!seconds) return '';
        return new Date(seconds * 1000).toLocaleDateString();
    };
    const money = (value) => parseFloat(value || 0).toFixed(2);

    $(document).ready(() => {
        $('.datatable').DataTable({
            searching: false,
            paging: true,
            ordering: true,
            info: true
        });
        loadPaymentLinks();

        $(document).on("click", "#filter_btn,#refresh_report", (e) => {
            e.preventDefault();
            loadPaymentLinks();
        });

        $(document).on("keyup", "#SEARCH", function (e) {
            if (e.key === "Enter") {
                loadPaymentLinks();
            }
        });

        $(document).on("click", "#export_google_sheets_btn", exportGoogleSheets);
    });

    const loadPaymentLinks = () => {
        $.ajax({
            url: "/api/razorpay/links",
            type: "POST",
            headers: apiHeaders(),
            data: {
                FROM_DATE: $("#FROM_DATE").val(),
                TO_DATE: $("#TO_DATE").val(),
                STATUS: $("#STATUS").val(),
                VOUCHER_POST_STATUS: $("#VOUCHER_POST_STATUS").val(),
                SEARCH: $("#SEARCH").val()
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) < 0) {
                    toastr.error("Unauthorized");
                    return;
                }
                if (json.MASSAGE === "MIGRATION_REQUIRED") {
                    toastr.warning("Run database migration before opening this report");
                    return;
                }
                paymentLinks = json.RS || [];
                renderTable();
                renderSummary();
            },
            error: () => toastr.error("Unable to load payment links")
        });
    };

    const renderSummary = () => {
        $("#total_links").text(paymentLinks.length);
        $("#paid_links").text(paymentLinks.filter(r => (r.STATUS || '').toUpperCase() === 'PAID').length);
        $("#posted_links").text(paymentLinks.filter(r => (r.VOUCHER_POST_STATUS || '').toUpperCase() === 'POSTED').length);
        $("#total_amount").text(money(paymentLinks.reduce((sum, r) => sum + parseFloat(r.AMOUNT || 0), 0)));
    };

    const badge = (status) => {
        status = (status || '').toUpperCase();
        let cls = 'bg-secondary';
        if (status === 'PAID' || status === 'POSTED') cls = 'bg-success';
        if (status === 'ERROR' || status === 'FAILED') cls = 'bg-danger';
        if (status === 'READY' || status === 'CREATED') cls = 'bg-info';
        if (status === 'PENDING') cls = 'bg-warning';
        return `<span class="badge ${cls}">${safeText(status || '-')}</span>`;
    };

    const renderTable = () => {
        const table = $('.datatable').DataTable();
        table.clear();
        paymentLinks.forEach((row, index) => {
            const linkHtml = row.SHORT_URL ? `<a href="${safeText(row.SHORT_URL)}" target="_blank">Open</a>` : '-';
            const retryBtn = ((row.STATUS || '').toUpperCase() === 'PAID' && (row.VOUCHER_POST_STATUS || '').toUpperCase() !== 'POSTED')
                    ? `<button class="btn btn-sm btn-outline-primary" onclick="retryPost(${parseInt(row.ID)})">Retry Post</button>`
                    : '';
            const whatsappBtn = row.SHORT_URL
                    ? `<button class="btn btn-sm btn-outline-success ms-1" onclick="sendWhatsappPaymentLink(${parseInt(row.ID)})">Send WhatsApp</button>`
                    : '';
            table.row.add([
                index + 1,
                fmtDate(row.CREATE_ON),
                safeText(row.VCH_NO || row.MASTER_ID),
                safeText(row.CUSTOMER_NAME || ''),
                `<span class="d-block text-end">${money(row.AMOUNT)}</span>`,
                badge(row.STATUS),
                badge(row.VOUCHER_POST_STATUS),
                badge(row.WHATSAPP_STATUS),
                safeText(row.PROVIDER_PAYMENT_ID || ''),
                linkHtml,
                retryBtn + whatsappBtn
            ]);
        });
        table.draw(false);
    };

    const retryPost = (id) => {
        $.ajax({
            url: "/api/razorpay/retry_post",
            type: "POST",
            headers: apiHeaders(),
            data: {ID: id},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Receipt posted");
                    loadPaymentLinks();
                } else {
                    toastr.error(json.MASSAGE || "Unable to post receipt");
                }
            },
            error: () => toastr.error("Unable to post receipt")
        });
    };

    const sendWhatsappPaymentLink = (id) => {
        $.ajax({
            url: "/api/whatsapp_cloud/send_payment_link",
            type: "POST",
            headers: apiHeaders(),
            data: {PAYMENT_LINK_ID: id},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Payment link sent on WhatsApp");
                } else {
                    toastr.error(json.MASSAGE || "Unable to send WhatsApp message");
                }
            },
            error: () => toastr.error("Unable to send WhatsApp message")
        });
    };

    const exportGoogleSheets = () => {
        $("#export_google_sheets_btn").prop("disabled", true).text("Exporting...");
        $.ajax({
            url: "/api/google_sheets/export_payment_links",
            type: "POST",
            headers: apiHeaders(),
            data: {
                FROM_DATE: $("#FROM_DATE").val(),
                TO_DATE: $("#TO_DATE").val(),
                STATUS: $("#STATUS").val(),
                VOUCHER_POST_STATUS: $("#VOUCHER_POST_STATUS").val(),
                SEARCH: $("#SEARCH").val()
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    const rows = json.RS && json.RS.ROWS ? json.RS.ROWS : 0;
                    toastr.success(rows + " payment links exported to Google Sheets");
                } else {
                    toastr.error(json.MASSAGE || "Unable to export to Google Sheets");
                }
            },
            error: () => toastr.error("Unable to export to Google Sheets"),
            complete: () => $("#export_google_sheets_btn").prop("disabled", false).text("Export to Google Sheets")
        });
    };
</script>
