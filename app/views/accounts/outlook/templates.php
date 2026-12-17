<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex"><div class="page-title"><h4>Outlook Templates</h4><h6>Reusable email subjects and message bodies</h6></div></div>
            <ul class="table-top-head">
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-primary" id="add_btn">Add</button></li>
                <li class="me-2"><button type="button" class="btn btn-sm btn-outline-success" id="seed_defaults_btn">Seed Default Templates</button></li>
                <li class="me-2"><a href="/tally/outlook_outbox" class="btn btn-sm btn-outline-secondary">Outbox</a></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body p-0"><div class="table-responsive">
                <table class="table datatable"><thead class="thead-light"><tr><th>Sl</th><th>Code</th><th>Title</th><th>Subject</th><th>Status</th><th>Variables</th><th>Action</th></tr></thead><tbody></tbody></table>
            </div></div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="templateModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Outlook Template</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="row">
        <input type="hidden" id="FORM_ID">
        <div class="col-md-4 mb-3"><label class="form-label">Code</label><input type="text" class="form-control" id="TEMPLATE_CODE" placeholder="INVOICE_REMINDER"></div>
        <div class="col-md-4 mb-3"><label class="form-label">Title</label><input type="text" class="form-control" id="TITLE"></div>
        <div class="col-md-4 mb-3"><label class="form-label">Status</label><select class="form-select" id="STATUS"><option value="ACTIVE">Active</option><option value="INACTIVE">Inactive</option></select></div>
        <div class="col-md-12 mb-3"><label class="form-label">Subject</label><input type="text" class="form-control" id="SUBJECT" placeholder="Invoice {{invoice_no}} from {{company_name}}"></div>
        <div class="col-md-12 mb-3"><label class="form-label">Body</label><textarea class="form-control" id="BODY_TEXT" rows="7" placeholder="Dear {{customer_name}},"></textarea></div>
        <div class="col-md-12 mb-3"><label class="form-label">Variables JSON</label><textarea class="form-control" id="VARIABLES_JSON" rows="3" placeholder='["customer_name","invoice_no","amount","payment_link"]'></textarea></div>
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
        $(document).on("click", "#seed_defaults_btn", seedDefaultTemplates);
        $(document).on("click", "#save_btn", saveTemplate);
    });
    const loadRows = () => {
        $.ajax({url: "/api/outlook/templates", type: "GET", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            if (json.MASSAGE === "MIGRATION_REQUIRED") { toastr.warning("Run database migration before opening Outlook templates"); return; }
            rows = json.RS || [];
            renderTable();
        }, error: () => toastr.error("Unable to load Outlook templates")});
    };
    const renderTable = () => {
        const table = $('.datatable').DataTable();
        table.clear();
        rows.forEach((row, index) => table.row.add([index + 1, safeText(row.TEMPLATE_CODE), safeText(row.TITLE), safeText(row.SUBJECT), safeText(row.STATUS), safeText(row.VARIABLES_JSON), `<button class="btn btn-sm btn-outline-primary" onclick="openForm(rows[${index}])">Edit</button>`]));
        table.draw(false);
    };
    const openForm = (row) => {
        $("#FORM_ID").val(row.ID || '');
        $("#TEMPLATE_CODE").val(row.TEMPLATE_CODE || '');
        $("#TITLE").val(row.TITLE || '');
        $("#STATUS").val(row.STATUS || 'ACTIVE');
        $("#SUBJECT").val(row.SUBJECT || '');
        $("#BODY_TEXT").val(row.BODY_TEXT || '');
        $("#VARIABLES_JSON").val(row.VARIABLES_JSON || '');
        $("#templateModal").modal("show");
    };
    const saveTemplate = () => {
        $.ajax({url: "/api/outlook/save_template", type: "POST", headers: apiHeaders(), data: {ID: $("#FORM_ID").val(), TEMPLATE_CODE: $("#TEMPLATE_CODE").val(), TITLE: $("#TITLE").val(), SUBJECT: $("#SUBJECT").val(), BODY_TEXT: $("#BODY_TEXT").val(), VARIABLES_JSON: $("#VARIABLES_JSON").val(), STATUS: $("#STATUS").val()}, success: (resp) => {
            const json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) { toastr.success("Template saved"); $("#templateModal").modal("hide"); loadRows(); } else { toastr.error(json.MASSAGE || "Unable to save template"); }
        }, error: () => toastr.error("Unable to save template")});
    };
    const seedDefaultTemplates = () => {
        const btn = $("#seed_defaults_btn");
        btn.prop("disabled", true).text("Seeding...");
        $.ajax({url: "/api/outlook/seed_default_templates", type: "POST", headers: apiHeaders(), success: (resp) => {
            const json = JSON.parse(resp);
            const rs = json.RS || {};
            if (parseInt(json.SUCCESS) > 0) {
                toastr.success("Created " + parseInt(rs.CREATED || 0) + ", skipped " + parseInt(rs.SKIPPED || 0));
                loadRows();
            } else {
                toastr.error(json.MASSAGE || "Unable to seed templates");
            }
        }, error: () => toastr.error("Unable to seed templates"), complete: () => btn.prop("disabled", false).text("Seed Default Templates")});
    };
</script>
