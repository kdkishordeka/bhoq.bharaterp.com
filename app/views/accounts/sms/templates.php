<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>SMS Templates</h4><h6>Reusable SMS copy with optional DLT template ID</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-primary" id="add_btn">Add</button></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body p-0"><div class="table-responsive">
                <table class="table datatable"><thead class="thead-light"><tr><th>Sl</th><th>Code</th><th>Title</th><th>DLT ID</th><th>Status</th><th>Message</th><th>Action</th></tr></thead><tbody></tbody></table>
            </div></div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="templateModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">SMS Template</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="row">
        <input type="hidden" id="FORM_ID">
        <div class="col-md-4 mb-3"><label class="form-label">Code</label><input type="text" class="form-control" id="TEMPLATE_CODE"></div>
        <div class="col-md-4 mb-3"><label class="form-label">Title</label><input type="text" class="form-control" id="TITLE"></div>
        <div class="col-md-4 mb-3"><label class="form-label">DLT Template ID</label><input type="text" class="form-control" id="DLT_TEMPLATE_ID"></div>
        <div class="col-md-12 mb-3"><label class="form-label">Message</label><textarea class="form-control" id="MESSAGE_TEXT" rows="5"></textarea></div>
    </div></div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-primary" id="save_btn">Save</button></div>
</div></div></div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let rows = [];
    const apiHeaders = () => ({'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()});
    const safeText = (value) => $('<div>').text(value == null ? '' : value).html();
    $(document).ready(() => {
        $('.datatable').DataTable({searching: false, paging: true, ordering: true, info: true});
        loadRows();
        $(document).on("click", "#refresh_report", loadRows);
        $(document).on("click", "#add_btn", () => openForm({}));
        $(document).on("click", "#save_btn", saveTemplate);
    });
    const loadRows = () => {
        $.ajax({url: "/api/sms/templates", type: "GET", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening SMS"); return; }
            rows = json.RS || [];
            renderTable();
        }, error: () => toastr.error("Unable to load SMS templates")});
    };
    const renderTable = () => {
        const table = $('.datatable').DataTable();
        table.clear();
        rows.forEach((row, index) => table.row.add([index + 1, safeText(row.TEMPLATE_CODE), safeText(row.TITLE), safeText(row.DLT_TEMPLATE_ID), safeText(row.STATUS), safeText(row.MESSAGE_TEXT), `<button class="btn btn-sm btn-outline-primary" onclick="openForm(rows[${index}])">Edit</button>`]));
        table.draw(false);
    };
    const openForm = (row) => {
        $("#FORM_ID").val(row.ID || '');
        $("#TEMPLATE_CODE").val(row.TEMPLATE_CODE || '');
        $("#TITLE").val(row.TITLE || '');
        $("#DLT_TEMPLATE_ID").val(row.DLT_TEMPLATE_ID || '');
        $("#MESSAGE_TEXT").val(row.MESSAGE_TEXT || '');
        $("#templateModal").modal("show");
    };
    const saveTemplate = () => {
        $.ajax({url: "/api/sms/save_template", type: "POST", headers: apiHeaders(), data: {ID: $("#FORM_ID").val(), TEMPLATE_CODE: $("#TEMPLATE_CODE").val(), TITLE: $("#TITLE").val(), DLT_TEMPLATE_ID: $("#DLT_TEMPLATE_ID").val(), MESSAGE_TEXT: $("#MESSAGE_TEXT").val(), STATUS: "ACTIVE"}, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("Template saved"); $("#templateModal").modal("hide"); loadRows(); } else { toastr.error(json.MASSAGE || "Unable to save template"); }
        }, error: () => toastr.error("Unable to save template")});
    };
</script>
