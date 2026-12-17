<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>SMS Outbox</h4><h6>Queue and send SMS through connected provider</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-primary" id="compose_btn">Compose</button></li>
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-success" id="invoice_btn">Queue Invoice</button></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header" style="padding: 10px;"><div class="row align-items-end">
                <div class="col-md-3"><label class="form-label">Status</label><select class="form-select" id="STATUS"><option value="">All</option><option value="QUEUED">Queued</option><option value="SENT">Sent</option><option value="FAILED">Failed</option><option value="DELIVERED">Delivered</option></select></div>
                <div class="col-md-7"><label class="form-label">Search</label><input type="text" class="form-control" id="SEARCH" placeholder="Phone, message, error"></div>
                <div class="col-md-2"><button type="button" class="btn btn-primary w-100" id="filter_btn">Go</button></div>
            </div></div>
            <div class="card-body p-0"><div class="table-responsive">
                <table class="table datatable"><thead class="thead-light"><tr><th>Sl</th><th>Date</th><th>To</th><th>Message</th><th>Status</th><th>Sent</th><th>Error</th><th>Action</th></tr></thead><tbody></tbody></table>
            </div></div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="composeModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Compose SMS</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="row">
        <input type="hidden" id="FORM_ID">
        <div class="col-md-6 mb-3"><label class="form-label">To Number</label><input type="text" class="form-control" id="FORM_TO_NUMBER"></div>
        <div class="col-md-3 mb-3"><label class="form-label">Template Code</label><input type="text" class="form-control" id="FORM_TEMPLATE_CODE"></div>
        <div class="col-md-3 mb-3"><label class="form-label">DLT Template ID</label><input type="text" class="form-control" id="FORM_DLT_TEMPLATE_ID"></div>
        <div class="col-md-12 mb-3"><label class="form-label">Message</label><textarea class="form-control" id="FORM_MESSAGE_TEXT" rows="5"></textarea></div>
    </div></div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-outline-primary" id="queue_btn">Queue</button><button type="button" class="btn btn-primary" id="send_btn">Send</button></div>
</div></div></div>

<div class="modal fade" id="invoiceModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Queue Invoice SMS</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="row">
        <div class="col-md-12 mb-3"><label class="form-label">Voucher Master ID</label><input type="number" class="form-control" id="INV_MASTER_ID"></div>
        <div class="col-md-12 mb-3"><label class="form-label">To Number</label><input type="text" class="form-control" id="INV_TO_NUMBER" placeholder="Blank uses ledger phone"></div>
        <div class="col-md-12 mb-3"><label class="form-label">Message</label><textarea class="form-control" id="INV_MESSAGE_TEXT" rows="4" placeholder="Blank uses invoice default"></textarea></div>
    </div></div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-primary" id="queue_invoice_btn">Queue Invoice</button></div>
</div></div></div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let rows = [];
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    const fmtDate = (seconds) => { seconds = parseInt(seconds || 0); return seconds ? new Date(seconds * 1000).toLocaleString() : '-'; };
    const badge = (status) => {
        status = (status || '').toUpperCase();
        let cls = 'bg-secondary';
        if (status === 'SENT' || status === 'DELIVERED') cls = 'bg-success';
        if (status === 'FAILED') cls = 'bg-danger';
        if (status === 'QUEUED') cls = 'bg-warning';
        return `<span class="badge ${cls}">${safeText(status || '-')}</span>`;
    };
    $(document).ready(() => {
        $('.datatable').DataTable({searching: false, paging: true, ordering: true, info: true});
        loadRows();
        $(document).on("click", "#filter_btn,#refresh_report", loadRows);
        $(document).on("click", "#compose_btn", () => openCompose({}));
        $(document).on("click", "#invoice_btn", openInvoiceModal);
        $(document).on("click", "#queue_btn", queueSms);
        $(document).on("click", "#send_btn", sendSms);
        $(document).on("click", "#queue_invoice_btn", queueInvoiceSms);
    });
    const loadRows = () => {
        $.ajax({url: "/api/sms/outbox", type: "POST", headers: apiHeaders(), data: {STATUS: $("#STATUS").val(), SEARCH: $("#SEARCH").val()}, success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening SMS"); return; }
            rows = json.RS || [];
            renderTable();
        }, error: () => toastr.error("Unable to load SMS outbox")});
    };
    const renderTable = () => {
        const table = $('.datatable').DataTable();
        table.clear();
        rows.forEach((row, index) => {
            const action = (row.STATUS || '').toUpperCase() === 'SENT' || (row.STATUS || '').toUpperCase() === 'DELIVERED' ? '-' : `<button class="btn btn-sm btn-outline-primary me-1" onclick="openCompose(rows[${index}])">Edit</button><button class="btn btn-sm btn-outline-success" onclick="sendExisting(${row.ID})">Send</button>`;
            table.row.add([index + 1, fmtDate(row.CREATE_ON), safeText(row.TO_NUMBER || ''), safeText(row.MESSAGE_TEXT || ''), badge(row.STATUS), fmtDate(row.SENT_ON), safeText(row.LAST_ERROR || ''), action]);
        });
        table.draw(false);
    };
    const openCompose = (row) => {
        $("#FORM_ID").val(row.ID || '');
        $("#FORM_TO_NUMBER").val(row.TO_NUMBER || '');
        $("#FORM_TEMPLATE_CODE").val(row.TEMPLATE_CODE || '');
        $("#FORM_DLT_TEMPLATE_ID").val(row.DLT_TEMPLATE_ID || '');
        $("#FORM_MESSAGE_TEXT").val(row.MESSAGE_TEXT || '');
        $("#composeModal").modal("show");
    };
    const formData = () => ({ID: $("#FORM_ID").val(), TO_NUMBER: $("#FORM_TO_NUMBER").val(), TEMPLATE_CODE: $("#FORM_TEMPLATE_CODE").val(), DLT_TEMPLATE_ID: $("#FORM_DLT_TEMPLATE_ID").val(), MESSAGE_TEXT: $("#FORM_MESSAGE_TEXT").val()});
    const queueSms = () => {
        $.ajax({url: "/api/sms/queue_sms", type: "POST", headers: apiHeaders(), data: formData(), success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("SMS queued"); $("#composeModal").modal("hide"); loadRows(); } else { toastr.error(json.MASSAGE || "Unable to queue SMS"); }
        }, error: () => toastr.error("Unable to queue SMS")});
    };
    const sendSms = () => {
        $.ajax({url: "/api/sms/send_outbox", type: "POST", headers: apiHeaders(), data: formData(), success: handleSend, error: () => toastr.error("Unable to send SMS")});
    };
    const sendExisting = (id) => {
        $.ajax({url: "/api/sms/send_outbox", type: "POST", headers: apiHeaders(), data: {ID: id}, success: handleSend, error: () => toastr.error("Unable to send SMS")});
    };
    const handleSend = (resp) => {
        const json = JSON.parse(resp);
        if (parseInt(json.SUCCESS) > 0) { toastr.success("SMS sent"); $("#composeModal").modal("hide"); } else { toastr.error(json.MASSAGE || "Unable to send SMS"); }
        loadRows();
    };
    const openInvoiceModal = () => {
        $("#INV_MASTER_ID,#INV_TO_NUMBER,#INV_MESSAGE_TEXT").val('');
        $("#invoiceModal").modal("show");
    };
    const queueInvoiceSms = () => {
        $.ajax({url: "/api/sms/queue_invoice_sms", type: "POST", headers: apiHeaders(), data: {MASTER_ID: $("#INV_MASTER_ID").val(), TO_NUMBER: $("#INV_TO_NUMBER").val(), MESSAGE_TEXT: $("#INV_MESSAGE_TEXT").val()}, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("Invoice SMS queued"); $("#invoiceModal").modal("hide"); loadRows(); } else { toastr.error(json.MASSAGE || "Unable to queue invoice SMS"); }
        }, error: () => toastr.error("Unable to queue invoice SMS")});
    };
</script>
