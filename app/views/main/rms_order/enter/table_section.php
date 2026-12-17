<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding-left: 24px; padding-right: 24px; padding-top: 24px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Table Section List</h4>
                    <h6>Manage your Table Section</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="add_section_btn"><i class="ti ti-circle-plus me-1"></i>Add New</a>
            </div>
        </div>
        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                </div>
                <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                    <div class="dropdown">
                        <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
                            Status
                        </a>
                        <ul class="dropdown-menu  dropdown-menu-end p-3">
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item rounded-1">Active</a>
                            </li>
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item rounded-1">Inactive</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-center" style="width: 15px">Sl No</th>
                                <th>Section Name</th>
                                <th class="no-sort text-center" style="width: 15px">Action</th>
                            </tr>
                        </thead>
                        <tbody>							
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<form id="table_section_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="table_section_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Section</h3>
                <p class="text-light">Add new section or modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 col-sm-12">
                    <div class="input-blocks">
                        <label class="form-label">Section Name<span class="text-danger ms-1">*</span></label>
                        <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("TYPE_NAME", NULL) ?>/>
                    </div>
                </div>
                <input type="hidden" id="TYPE_GROUP" name="TYPE_GROUP" value="TABLE_SECTION"/>
                <input type="hidden" id="ID" name="ID" value="0"/>
                <input type="hidden" id="IS_ACTIVE" name="IS_ACTIVE" value="1"/>
            </div>
        </div>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" data-bs-dismiss="offcanvas" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Close">
                        <i class="ti ti-x me-1"></i>Close
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="submitbutton" class="btn btn-primary w-100" 
                       role="button" aria-label="Submit Selection">
                        <i class="ti ti-check me-1"></i>Submit  <!-- Changed to 'check' icon -->
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>
<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];

    $(document).ready(() => {
        load_data();
        submit_section_form();
        setupFormKeyEvents("#table_section_form", "#submitbutton");

        $(document).on("click", "#add_section_btn", () => {
            $("#table_section_form")[0].reset();
            $("#ID").val(0);
            $("#table_section_offcanvas").offcanvas("show");
        });

        $("#table_section_offcanvas").on('shown.bs.offcanvas', function () {
            $("#TYPE_NAME").focus();
        });
    });

    const update_btn_click = (id) => {
        let data = masterList.find((item) => parseInt(item.ID) === parseInt(id));
        if (data) {
            $("#TYPE_NAME").val(data.TYPE_NAME);
            $("#TYPE_GROUP").val(data.TYPE_GROUP);
            $("#ID").val(data.ID);
            $("#table_section_offcanvas").offcanvas("show");
        }
    };

    const submit_section_form = () => {
        $(document).on("click", "#submitbutton", (e) => {
            e.preventDefault();
            if (checkIsEmpty("#TYPE_NAME")) {
                toastr.error("Section name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            $("#submitbutton").prop("disabled", true);
            $.ajax({
                url: "/api/type_list/submit_form",
                type: "POST",
                data: $("#table_section_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        $("#table_section_form")[0].reset();
                        load_data();
                        toastr.success("Section form successfully!", "Success", {closeButton: true, tapToDismiss: false});
                        $("#table_section_offcanvas").offcanvas("hide");
                    }
                },
                complete: () => {
                    $("#submitbutton").prop("disabled", false);
                }
            });
        });
    };

    const load_data = () => {
        $.ajax({
            url: "/api/type_list/load_type_master/TABLE_SECTION",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);
                masterList = success > 0 ? json.RS : [];
                updateDataTable();
            }
        });
    };

    const updateDataTable = () => {
        let table = $(".datatable").DataTable();
        table.clear();

        masterList.forEach((data, index) => {
            let newRow = [
                index + 1,
                data.TYPE_NAME,
                `<a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a href="javascript:void(0);" class="dropdown-item"><i data-feather="eye" class="info-img"></i> View</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_btn_click(${data.ID})"><i data-feather="edit" class="info-img"></i> Edit</a></li>	
                        <li><a href="javascript:void(0);" class="dropdown-item mb-0"><i data-feather="trash-2" class="info-img"></i> Delete</a></li>								
                    </ul>`
            ];
            table.row.add(newRow).draw().node();
            table.cell(index, 0).nodes().to$().addClass('text-center');
            table.cell(index, 2).nodes().to$().addClass('text-center');
        });
        table.draw();
        feather.replace();
    };
</script>