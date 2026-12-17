<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>Outlook Outbox</h4><h6>Queue and send ERP emails through connected Microsoft 365 mailbox</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-primary" id="compose_btn">Compose</button></li>
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-success" id="invoice_btn">Queue Invoice</button></li>
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-warning" id="retry_failed_btn">Retry Failed</button></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header" style="padding: 10px;"><div class="row align-items-end">
                <div class="col-md-3"><label class="form-label">Status</label><select class="form-select" id="SEND_STATUS"><option value="">All</option><option value="QUEUED">Queued</option><option value="SENT">Sent</option><option value="FAILED">Failed</option><option value="DRAFT">Draft</option></select></div>
                <div class="col-md-7"><label class="form-label">Search</label><input type="text" class="form-control" id="SEARCH" placeholder="Email, subject, error"></div>
                <div class="col-md-2"><button type="button" class="btn btn-primary w-100" id="filter_btn">Go</button></div>
            </div></div>
            <div class="card-body p-0"><div class="table-responsive">
                <table class="table datatable"><thead class="thead-light"><tr><th>Sl</th><th>Date</th><th>To</th><th>Subject</th><th>Status</th><th>Payment</th><th>Sent</th><th>Error</th><th>Action</th></tr></thead><tbody></tbody></table>
            </div></div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="composeModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Compose Outlook</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="row">
        <input type="hidden" id="FORM_ID">
        <div class="col-md-12 mb-3"><label class="form-label">Template</label><select class="form-select" id="FORM_TEMPLATE"><option value="">Select template</option></select></div>
        <div class="col-md-12 mb-3"><label class="form-label">To</label><input type="text" class="form-control" id="FORM_TO_EMAILS"></div>
        <div class="col-md-6 mb-3"><label class="form-label">Cc</label><input type="text" class="form-control" id="FORM_CC_EMAILS"></div>
        <div class="col-md-6 mb-3"><label class="form-label">Bcc</label><input type="text" class="form-control" id="FORM_BCC_EMAILS"></div>
        <div class="col-md-12 mb-3"><label class="form-label">Subject</label><input type="text" class="form-control" id="FORM_SUBJECT"></div>
        <div class="col-md-12 mb-3"><label class="form-label">Message</label><textarea class="form-control" id="FORM_BODY_TEXT" rows="7"></textarea></div>
    </div></div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-outline-primary" id="queue_btn">Queue</button><button type="button" class="btn btn-primary" id="send_btn">Send</button></div>
</div></div></div>

<div class="modal fade" id="invoiceModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Queue Invoice Email</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="row">
        <div class="col-md-12 mb-3"><label class="form-label">Template</label><select class="form-select" id="INV_TEMPLATE"><option value="">Select template</option></select></div>
        <div class="col-md-12 mb-3"><label class="form-label">Voucher Master ID</label><input type="number" class="form-control" id="INV_MASTER_ID"></div>
        <div class="col-md-12 mb-3"><button type="button" class="btn btn-sm btn-outline-info" id="check_payment_link_btn">Check Payment Link</button><div id="payment_link_status" class="mt-2"></div></div>
        <div class="col-md-12 mb-3"><label class="form-label">To Email</label><input type="email" class="form-control" id="INV_TO_EMAILS" placeholder="Blank uses ledger email"></div>
        <div class="col-md-12 mb-3"><label class="form-label">Subject</label><input type="text" class="form-control" id="INV_SUBJECT" placeholder="Blank uses invoice number"></div>
        <div class="col-md-12 mb-3"><label class="form-label">Message</label><textarea class="form-control" id="INV_BODY_TEXT" rows="6" placeholder="Blank uses default invoice email body"></textarea></div>
    </div></div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-outline-success" id="create_payment_link_btn">Create Razorpay Link</button><button type="button" class="btn btn-primary" id="queue_invoice_btn">Queue Invoice</button></div>
</div></div></div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let rows = [];
    let templates = [];
    let invoicePaymentStatus = '';
    let invoicePaymentUrl = '';
    let invoicePaymentCheckTimer = null;
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const fmtDate = (seconds) => { seconds = parseInt(seconds || 0); return seconds ? new Date(seconds * 1000).toLocaleString() : '-'; };
    const badge = (status) => {
        status = (status || '').toUpperCase();
        let cls = 'bg-secondary';
        if (status === 'SENT') cls = 'bg-success';
        if (status === 'FAILED') cls = 'bg-danger';
        if (status === 'QUEUED' || status === 'DRAFT') cls = 'bg-warning';
        return `<span class="badge ${cls}">${safeText(status || '-')}</span>`;
    };
    const paymentBadge = (row) => {
        if ((row.RELATED_TYPE || '').toUpperCase() !== 'INVOICE') {
            return '-';
        }
        let status = (row.PAYMENT_STATUS || '').toUpperCase();
        if (!status) {
            status = 'NO LINK';
        }
        let cls = 'bg-secondary';
        if (status === 'PAID') cls = 'bg-success';
        if (status === 'CREATED' || status === 'ISSUED') cls = 'bg-info';
        if (status === 'EXPIRED' || status === 'CANCELLED' || status === 'ERROR') cls = 'bg-danger';
        let html = `<span class="badge ${cls}">${safeText(status)}</span>`;
        if (row.PAYMENT_SHORT_URL) {
            html += `<br><a href="${safeText(row.PAYMENT_SHORT_URL)}" target="_blank">Open</a>`;
        }
        return html;
    };
    $(document).ready(() => {
        $('.datatable').DataTable({searching: false, paging: true, ordering: true, info: true});
        loadRows();
        loadTemplates();
        $(document).on("click", "#filter_btn,#refresh_report", loadRows);
        $(document).on("click", "#compose_btn", () => openCompose({}));
        $(document).on("click", "#invoice_btn", openInvoiceModal);
        $(document).on("click", "#queue_invoice_btn", queueInvoiceEmail);
        $(document).on("click", "#create_payment_link_btn", createInvoicePaymentLink);
        $(document).on("click", "#check_payment_link_btn", checkInvoicePaymentLink);
        $(document).on("click", "#copy_payment_link_btn", copyInvoicePaymentLink);
        $(document).on("keyup change", "#INV_MASTER_ID", scheduleInvoicePaymentLinkCheck);
        $(document).on("click", "#queue_btn", queueEmail);
        $(document).on("click", "#send_btn", sendEmail);
        $(document).on("click", "#retry_failed_btn", retryFailed);
        $(document).on("change", "#FORM_TEMPLATE", applyTemplate);
        $(document).on("change", "#INV_TEMPLATE", applyInvoiceTemplate);
    });
    const loadRows = () => {
        $.ajax({url: "/api/outlook/outbox", type: "POST", headers: apiHeaders(), data: {SEND_STATUS: $("#SEND_STATUS").val(), SEARCH: $("#SEARCH").val()}, success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening Outlook"); return; }
            rows = json.RS || [];
            renderTable();
        }, error: () => toastr.error("Unable to load Outlook outbox")});
    };
    const loadTemplates = () => {
        $.ajax({url: "/api/outlook/templates", type: "GET", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            templates = (json.RS || []).filter((row) => (row.STATUS || '').toUpperCase() === 'ACTIVE');
            let html = '<option value="">Select template</option>';
            templates.forEach((row, index) => html += `<option value="${index}">${safeText(row.TEMPLATE_CODE)} - ${safeText(row.TITLE || row.SUBJECT)}</option>`);
            $("#FORM_TEMPLATE").html(html);
            $("#INV_TEMPLATE").html(html);
        }, error: () => {}});
    };
    const renderTable = () => {
        const table = $('.datatable').DataTable();
        table.clear();
        rows.forEach((row, index) => {
            const action = (row.SEND_STATUS || '').toUpperCase() === 'SENT' ? '-' : `<button class="btn btn-sm btn-outline-primary me-1" onclick="openCompose(rows[${index}])">Edit</button><button class="btn btn-sm btn-outline-success" onclick="sendExisting(${row.ID})">Send</button>`;
            table.row.add([index + 1, fmtDate(row.CREATE_ON), safeText(row.TO_EMAILS || ''), safeText(row.SUBJECT || ''), badge(row.SEND_STATUS), paymentBadge(row), fmtDate(row.SENT_ON), safeText(row.LAST_ERROR || ''), action]);
        });
        table.draw(false);
    };
    const openCompose = (row) => {
        $("#FORM_ID").val(row.ID || '');
        $("#FORM_TEMPLATE").val('');
        $("#FORM_TO_EMAILS").val(row.TO_EMAILS || '');
        $("#FORM_CC_EMAILS").val(row.CC_EMAILS || '');
        $("#FORM_BCC_EMAILS").val(row.BCC_EMAILS || '');
        $("#FORM_SUBJECT").val(row.SUBJECT || '');
        $("#FORM_BODY_TEXT").val(row.BODY_TEXT || '');
        $("#composeModal").modal("show");
    };
    const applyTemplate = () => {
        const index = $("#FORM_TEMPLATE").val();
        if (index === '' || !templates[index]) {
            return;
        }
        const template = templates[index];
        $("#FORM_SUBJECT").val(template.SUBJECT || '');
        $("#FORM_BODY_TEXT").val(template.BODY_TEXT || '');
    };
    const formData = () => ({ID: $("#FORM_ID").val(), TO_EMAILS: $("#FORM_TO_EMAILS").val(), CC_EMAILS: $("#FORM_CC_EMAILS").val(), BCC_EMAILS: $("#FORM_BCC_EMAILS").val(), SUBJECT: $("#FORM_SUBJECT").val(), BODY_TEXT: $("#FORM_BODY_TEXT").val()});
    const queueEmail = () => {
        $.ajax({url: "/api/outlook/queue_email", type: "POST", headers: apiHeaders(), data: formData(), success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("Email queued"); $("#composeModal").modal("hide"); loadRows(); } else { toastr.error(json.MASSAGE || "Unable to queue email"); }
        }, error: () => toastr.error("Unable to queue email")});
    };
    const sendEmail = () => {
        $.ajax({url: "/api/outlook/send_outbox", type: "POST", headers: apiHeaders(), data: formData(), success: handleSend, error: () => toastr.error("Unable to send email")});
    };
    const sendExisting = (id) => {
        $.ajax({url: "/api/outlook/send_outbox", type: "POST", headers: apiHeaders(), data: {ID: id}, success: handleSend, error: () => toastr.error("Unable to send email")});
    };
    const handleSend = (resp) => {
        const json = JSON.parse(resp);
        if (parseInt(json.SUCCESS) > 0) { toastr.success("Email sent"); $("#composeModal").modal("hide"); } else { toastr.error(json.MASSAGE || "Unable to send email"); }
        loadRows();
    };
    const retryFailed = () => {
        const btn = $("#retry_failed_btn");
        btn.prop("disabled", true).text("Retrying...");
        $.ajax({url: "/api/outlook/retry_failed_outbox", type: "POST", headers: apiHeaders(), data: {LIMIT: 10}, success: (resp) => {
            const json = JSON.parse(resp);
            const rs = json.RS || {};
            if (parseInt(rs.TOTAL || 0) <= 0) {
                toastr.info("No failed Outlook emails to retry");
            } else if (parseInt(rs.FAILED_ROWS || 0) > 0) {
                toastr.warning("Retried " + rs.TOTAL + ", sent " + rs.SUCCESS_ROWS + ", failed " + rs.FAILED_ROWS);
            } else {
                toastr.success("Retried and sent " + rs.SUCCESS_ROWS + " failed emails");
            }
            loadRows();
        }, error: () => toastr.error("Unable to retry failed emails"), complete: () => btn.prop("disabled", false).text("Retry Failed")});
    };
    const openInvoiceModal = () => {
        $("#INV_TEMPLATE,#INV_MASTER_ID,#INV_TO_EMAILS,#INV_SUBJECT,#INV_BODY_TEXT").val('');
        invoicePaymentStatus = '';
        invoicePaymentUrl = '';
        $("#payment_link_status").html('');
        $("#invoiceModal").modal("show");
    };
    const applyInvoiceTemplate = () => {
        const index = $("#INV_TEMPLATE").val();
        if (index === '' || !templates[index]) {
            return;
        }
        const template = templates[index];
        $("#INV_SUBJECT").val(template.SUBJECT || '');
        $("#INV_BODY_TEXT").val(template.BODY_TEXT || '');
    };
    const queueInvoiceEmail = () => {
        if (invoicePaymentStatus === 'PAID' && !confirm("This invoice payment link is already paid. Queue email anyway?")) {
            return;
        }
        $.ajax({url: "/api/outlook/queue_invoice_email", type: "POST", headers: apiHeaders(), data: {
            MASTER_ID: $("#INV_MASTER_ID").val(),
            TO_EMAILS: $("#INV_TO_EMAILS").val(),
            SUBJECT: $("#INV_SUBJECT").val(),
            BODY_TEXT: $("#INV_BODY_TEXT").val()
        }, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                toastr.success("Invoice email queued");
                $("#invoiceModal").modal("hide");
                loadRows();
            } else {
                toastr.error(json.MASSAGE || "Unable to queue invoice email");
            }
        }, error: () => toastr.error("Unable to queue invoice email")});
    };
    const renderPaymentLinkStatus = (row) => {
        if (!row) {
            invoicePaymentStatus = '';
            invoicePaymentUrl = '';
            $("#payment_link_status").html('<div class="alert alert-warning mb-0 py-2">No Razorpay payment link found for this invoice.</div>');
            return;
        }
        invoicePaymentStatus = (row.STATUS || '').toUpperCase();
        invoicePaymentUrl = row.SHORT_URL || '';
        let cls = 'alert-info';
        if (invoicePaymentStatus === 'PAID') cls = 'alert-success';
        if (invoicePaymentStatus === 'ERROR' || invoicePaymentStatus === 'EXPIRED' || invoicePaymentStatus === 'CANCELLED') cls = 'alert-danger';
        const link = invoicePaymentUrl ? `<div class="mt-1"><a href="${safeText(invoicePaymentUrl)}" target="_blank" class="alert-link">${safeText(invoicePaymentUrl)}</a> <button type="button" class="btn btn-sm btn-outline-secondary ms-2" id="copy_payment_link_btn">Copy</button></div>` : '';
        $("#payment_link_status").html(`<div class="alert ${cls} mb-0 py-2">Razorpay status: <strong>${safeText(invoicePaymentStatus || '-')}</strong>${link}</div>`);
    };
    const checkInvoicePaymentLink = () => {
        const masterId = $("#INV_MASTER_ID").val();
        if (!masterId) {
            toastr.warning("Enter Voucher Master ID first");
            return;
        }
        $("#payment_link_status").html('<div class="alert alert-info mb-0 py-2">Checking payment link...</div>');
        $.ajax({url: "/api/razorpay/links", type: "POST", headers: apiHeaders(), data: {MASTER_ID: masterId}, success: (resp) => {
            const json = JSON.parse(resp);
            const rows = json.RS || [];
            renderPaymentLinkStatus(rows.length ? rows[0] : null);
        }, error: () => toastr.error("Unable to check payment link")});
    };
    const scheduleInvoicePaymentLinkCheck = () => {
        clearTimeout(invoicePaymentCheckTimer);
        invoicePaymentStatus = '';
        $("#payment_link_status").html('');
        if (!$("#INV_MASTER_ID").val()) {
            return;
        }
        invoicePaymentCheckTimer = setTimeout(checkInvoicePaymentLink, 700);
    };
    const copyInvoicePaymentLink = () => {
        if (!invoicePaymentUrl) {
            toastr.warning("No payment link to copy");
            return;
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(invoicePaymentUrl).then(() => toastr.success("Payment link copied"), () => toastr.error("Unable to copy link"));
        } else {
            const tmp = $("<input>");
            $("body").append(tmp);
            tmp.val(invoicePaymentUrl).select();
            document.execCommand("copy");
            tmp.remove();
            toastr.success("Payment link copied");
        }
    };
    const createInvoicePaymentLink = () => {
        const masterId = $("#INV_MASTER_ID").val();
        if (!masterId) {
            toastr.warning("Enter Voucher Master ID first");
            return;
        }
        const btn = $("#create_payment_link_btn");
        btn.prop("disabled", true).text("Creating...");
        $.ajax({url: "/api/razorpay/create_payment_link", type: "POST", headers: apiHeaders(), data: {MASTER_ID: masterId}, success: (resp) => {
            const json = JSON.parse(resp);
            const rs = json.RS || {};
            if (parseInt(json.SUCCESS) > 0) {
                toastr.success(parseInt(rs.REUSED || 0) > 0 ? "Existing Razorpay link found" : "Razorpay link created");
                renderPaymentLinkStatus(rs);
                if (rs.SHORT_URL && $("#INV_BODY_TEXT").val().indexOf("{{payment_link}}") < 0) {
                    $("#INV_BODY_TEXT").val(($("#INV_BODY_TEXT").val() || "") + "\n\nPayment Link:\n{{payment_link}}");
                }
            } else {
                toastr.error(json.MASSAGE || "Unable to create Razorpay link");
            }
        }, error: () => toastr.error("Unable to create Razorpay link"), complete: () => btn.prop("disabled", false).text("Create Razorpay Link")});
    };
</script>
