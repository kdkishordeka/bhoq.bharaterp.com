<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Size List</h4>
                    <h6>Manage your size</h6>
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
                <a href="javascript:void(0);" class="btn btn-primary" id="add_new_btn"><i class="ti ti-circle-plus me-1"></i>Add New</a>
            </div>
        </div>
        <!-- /product list -->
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
                            Active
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
                                <th>Size Name</th>
                                <th class="text-center" style="width: 15px">Status</th>
                                <th class="no-sort text-center" style="width: 15px">Action</th>
                            </tr>
                        </thead>
                        <tbody>							
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <!-- /product list -->
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<form id="size_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Size</h3>
                <p class="text-light">Add new sizes or modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="mb-3">
                <label class="form-label">Size Name<span class="text-danger ms-1">*</span></label>
                <input type="text" class="form-control" <?= Session::getTextFieldValue("TYPE_NAME", NULL) ?>>
            </div>
        </div>
        <input type="hidden" name="ID" id="ID" value="0"/>
        <input type="hidden" name="TYPE_GROUP" id="TYPE_GROUP" value="SIZE_LIST"/>
        <div class="p-3 pt-0">
            <div class="d-flex gap-2">
                <button type="button" id="resetbutton" class="btn btn-light w-100" 
                        aria-label="Reset Settings">
                    <i class="ti ti-restore me-1"></i>Reset
                </button>
                <button type="submit" id="submitbutton" class="btn btn-primary w-100" 
                        aria-label="Submit Selection">
                    <i class="ti ti-check me-1"></i>Submit
                </button>
            </div>
        </div>
    </div>
</form>
<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];

    $(document).ready(() => {
        $(document).on("click", "#add_new_btn", () => {
            $("#create_update_offcanvas").offcanvas("show");
        });

        $("#create_update_offcanvas").on('shown.bs.offcanvas', () => {
            $("#TYPE_NAME").focus();
        });

        submit_size_form();
        load_size_list();
    });

    const submit_size_form = () => {
        $(document).on("click", "#submitbutton", (e) => {
            e.preventDefault();

            if (checkIsEmpty("#TYPE_NAME")) {
                toastr.error("Color name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }

            $("#submitbutton").prop("disabled", true);

            $.ajax({
                url: "/api/inventory/submit_size_form",
                type: "POST",
                data: $("#size_form").serialize(),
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
                        $("#size_form")[0].reset();
                        $("#create_update_offcanvas").offcanvas('hide');
                        toastr.success("Size submited successfully!", "Success", {closeButton: true, tapToDismiss: false});
                        load_size_list();
                    } else {
                        toastr.error("Failed to submit size form.", "Error", {closeButton: true, tapToDismiss: false});
                    }
                },
                error: () => {
                    toastr.error("An error occurred while submitting the form.", "Error", {closeButton: true, tapToDismiss: false});
                },
                complete: () => {
                    $("#submitbutton").prop("disabled", false);
                }
            });
        });
    };

    const load_size_list = () => {
        $.ajax({
            url: "/api/inventory/load_size_list",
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
            let status = data.IS_ACTIVE > 0
                    ? `<td><span class="badge badge-success d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>Active</span></td>`
                    : `<td><span class="badge badge-danger d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>Inactive</span></td>`;
            let newRow = [
                index + 1,
                data.TYPE_NAME,
                status,
                `<td class="text-center">
                    <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a href="javascript:void(0);" class="dropdown-item"><i data-feather="eye" class="info-img"></i> View</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_btn_click(${data.ID})"><i data-feather="edit" class="info-img"></i> Edit</a></li>	
                        <li><a href="javascript:void(0);" class="dropdown-item mb-0" onclick="${data.IS_ACTIVE > 0 ? `deactivate_item(${data.ID})` : `activate_item(${data.ID})`}"><i data-feather="trash-2" class="info-img"></i> ${data.IS_ACTIVE > 0 ? 'Deactivate' : 'Activate'}</a></li>								
                    </ul>
                </td>`
            ];
            table.row.add(newRow).draw().node();
            table.cell(index, 0).nodes().to$().addClass('text-center');
            table.cell(index, 2).nodes().to$().addClass('text-center');
            table.cell(index, 3).nodes().to$().addClass('text-center');
        });

        table.draw();
        feather.replace();
    };
</script>