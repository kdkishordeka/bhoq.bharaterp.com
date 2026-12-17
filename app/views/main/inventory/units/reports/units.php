<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Unit</h4>
                    <h6>Manage your units</h6>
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
                                <th>Formal Name</th>
                                <th>Unit</th>
                                <th>Alt name</th>
                                <th class="text-end" style="width: 15px">Conversion</th>
                                <th class="text-center" style="width: 15px">Is Simple</th>
                                <th class="text-end" style="width: 15px">Decimal</th>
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

<div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_offcanvas">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Create & Update Unit</h3>
            <p class="text-light">Add new units or modify existing ones easily.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
    <form id="unit_form">
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 mb-3">
                    <label class="form-label">Formal Name<span class="text-danger ms-1">*</span></label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("FORMAL_NAME", NULL) ?>>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Unit</label>
                    <input type="text" class="form-control"  <?= Session::getTextFieldValue("UNIT", NULL) ?>>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Alternative Unit</label>
                    <input type="text" class="form-control"  <?= Session::getTextFieldValue("ALT_UNIT", NULL) ?>>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">GST Unit Name</label>
                    <input type="text" class="form-control"  <?= Session::getTextFieldValue("GST_UNIT_NAME", NULL) ?>>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Conversion</label>
                    <input type="text" class="form-control"  <?= Session::getTextFieldValue("CONVERSION", NULL) ?>>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Decimal Scale</label>
                    <input type="text" class="form-control"  <?= Session::getTextFieldValue("DECIMAL_SCALE", NULL) ?>>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Is Simple</label>
                    <select class="form-control" <?= Session::getTextFieldValue("IS_SIMPLE", NULL) ?>>
                        <option value="1" selected>YES</option>
                        <option value="0">NO</option>
                    </select>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label">Description</label>
                    <input type="text" class="form-control"  <?= Session::getTextFieldValue("DESCRIPTION", NULL) ?>>
                </div>
            </div>
        </div>
        <input type="hidden" name="ID" id="ID" value="0"/>
        <div class="p-3 pt-0">
            <div class="d-flex gap-3">
                <a href="javascript:void(0);" id="resetbutton" class="btn btn-light flex-grow-1" 
                   role="button" aria-label="Reset Settings">
                    <i class="ti ti-restore me-1"></i>Reset
                </a>
                <a href="javascript:void(0);" id="submitbutton" class="btn btn-primary flex-grow-1" 
                   role="button" aria-label="Submit Selection">
                    <i class="ti ti-check me-1"></i>Submit
                </a>
            </div>
        </div>
    </form>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];
    let currentStatus = 1;

    $(document).ready(() => {
        setupFormKeyEvents("#unit_form");
        load_data();
        add_new_btn_click();
        submit_unit_form();
        setup_status_filter();

        $("#create_update_offcanvas").on('shown.bs.offcanvas', function () {
            $("#FORMAL_NAME").focus();
        });
    });

    const submit_unit_form = () => {
        $(document).on("click", "#submitbutton", (e) => {
            e.preventDefault();

            if (checkIsEmpty("#FORMAL_NAME")) {
                toastr.error("formal name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (checkIsEmpty("#UNIT")) {
                toastr.error("Unit field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (checkIsEmpty("#ALT_UNIT")) {
                toastr.error("Alternative unit field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }

            $("#submitbutton").prop("disabled", true);

            $.ajax({
                url: "/api/inventory/unit_form_submit",
                type: "POST",
                data: $("#unit_form").serialize(),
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
                        $("#unit_form")[0].reset();
                        $("#create_update_offcanvas").offcanvas('hide');
                        toastr.success("Unit submited successfully!", "Success", {closeButton: true, tapToDismiss: false});
                        load_data();
                    } else {
                        toastr.error("Failed to submit unit form.", "Error", {closeButton: true, tapToDismiss: false});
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

    const add_new_btn_click = () => {
        $(document).on("click", "#add_new_btn", () => {
            $("#unit_form")[0].reset();
            $("#ID").val('0');
            $("#create_update_offcanvas").offcanvas('show');
        });
    };

    const update_btn_click = (id) => {
        let data = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (data) {
            $("#FORMAL_NAME").val(data.FORMAL_NAME);
            $("#UNIT").val(data.UNIT);
            $("#ALT_UNIT").val(data.ALT_UNIT);
            $("#GST_UNIT_NAME").val(data.GST_UNIT_NAME);
            $("#CONVERSION").val(data.CONVERSION);
            $("#DECIMAL_SCALE").val(data.DECIMAL_SCALE);
            $("#IS_SIMPLE").val(data.IS_SIMPLE);
            $("#DESCRIPTION").val(data.DESCRIPTION);
            $("#ID").val(data.ID);
            $("#create_update_offcanvas").offcanvas('show');
        }
    };

    const load_data = () => {
        $.ajax({
            url: "/api/inventory/unit_list",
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

        for (let i = 0; i < masterList.length; i++) {
            let data = masterList[i];
            if (currentStatus == data.IS_ACTIVE) {
                let status = data.IS_ACTIVE > 0
                        ? `<td><span class="badge badge-success d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>Active</span></td>`
                        : `<td><span class="badge badge-danger d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>Inactive</span></td>`;
                let simple = data.IS_SIMPLE > 0
                        ? `<td><span class="badge badge-success d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>Yes</span></td>`
                        : `<td><span class="badge badge-danger d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>No</span></td>`;

                let newRow = [
                    i + 1,
                    data.FORMAL_NAME,
                    data.UNIT,
                    data.ALT_UNIT,
                    data.CONVERSION,
                    simple,
                    data.DECIMAL_SCALE,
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
                table.cell(i, 0).nodes().to$().addClass('text-center');
                table.cell(i, 4).nodes().to$().addClass('text-end');
                table.cell(i, 5).nodes().to$().addClass('text-center');
                table.cell(i, 6).nodes().to$().addClass('text-end');
                table.cell(i, 7).nodes().to$().addClass('text-center');
                table.cell(i, 8).nodes().to$().addClass('text-center');
            }
        }
        table.draw();
        feather.replace();
    };

    const deactivate_item = (id) => {
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, deactivate it!",
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-danger ml-1"
            },
            buttonsStyling: false
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/inventory/deactivate_unit/" + id,
                    type: 'GET',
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
                            Swal.fire({
                                icon: "success",
                                title: "Deleted!",
                                text: "The unit has been deactivated.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            load_data();
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: "There was an issue deactivating the unit.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                        }
                    },
                    error: function (xhr, status, error) {
                        Swal.fire({
                            icon: "error",
                            title: "Error",
                            text: "There was an issue deactivating the unit.",
                            customClass: {
                                confirmButton: "btn btn-success"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "The unit is safe :)",
                    icon: "error",
                    customClass: {
                        confirmButton: "btn btn-success"
                    }
                });
            }
        });
    };

    const activate_item = (id) => {
        Swal.fire({
            title: "Are you sure?",
            text: "Do you want to activate this unit?",
            icon: "question",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, activate it!",
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-danger ml-1"
            },
            buttonsStyling: false
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/inventory/activate_unit/" + id,
                    type: 'GET',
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
                            Swal.fire({
                                icon: "success",
                                title: "Activated!",
                                text: "The unit has been activated successfully.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            load_data();
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Activation Failed",
                                text: json.MESSAGE || "Failed to activate the unit.",
                                customClass: {
                                    confirmButton: "btn btn-danger"
                                }
                            });
                        }
                    },
                    error: function (xhr, status, error) {
                        Swal.fire({
                            icon: "error",
                            title: "Request Failed",
                            text: "An error occurred while trying to activate the unit.",
                            customClass: {
                                confirmButton: "btn btn-danger"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "Activation was cancelled. The unit remains inactive.",
                    icon: "info",
                    customClass: {
                        confirmButton: "btn btn-info"
                    }
                });
            }
        });
    };

    const setup_status_filter = () => {
        $(document).on("click", ".dropdown-item:contains('Active')", function (e) {
            e.preventDefault();
            currentStatus = 1;
            $('.dropdown-toggle:contains("Active"), .dropdown-toggle:contains("Inactive")').text('Active');
            updateDataTable();
        });

        $(document).on("click", ".dropdown-item:contains('Inactive')", function (e) {
            e.preventDefault();
            currentStatus = 0;
            $('.dropdown-toggle:contains("Active"), .dropdown-toggle:contains("Inactive")').text('Inactive');
            updateDataTable();
        });
    };
</script>