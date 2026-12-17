<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Tax Configuration</h4>
                    <h6>Manage your tax configuration</h6>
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
                <a href="javascript:void(0);" class="btn btn-primary" id="add_tax_btn"><i class="ti ti-circle-plus me-1"></i>Add New</a>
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
                                <th>Name</th>
                                <th style="width: 15px">Tax Type</th>
                                <th style="width: 15px">Nature</th>
                                <th class="text-end" style="width: 15px">VAT</th>
                                <th class="text-end" style="width: 15px">GST</th>
                                <th class="text-end" style="width: 15px">CESS</th>
                                <th style="width: 15px">Reverse Charge</th>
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

<form id="tax_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Tax</h3>
                <p class="text-light">Add new taxs or modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>    
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12">
                    <div class="mb-3">
                        <label class="form-label">Tax Name :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("TAX_NAME", NULL) ?>>
                    </div>
                </div>
                <div class="col-12">
                    <div class="mb-3">
                        <label class="form-label">Tax Type :</label>
                        <select class="form-control" <?= Session::getTextFieldValue("TAX_TYPE", NULL) ?>>
                            <option value="GST">GST</option>
                            <option value="VAT">VAT</option>
                            <option value="N/A">N/A</option>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="mb-3">
                        <label class="form-label">Taxability :</label>
                        <select class="form-control" <?= Session::getTextFieldValue("TAXABILITY", NULL) ?>>
                            <option value="Taxable">Taxable</option>
                            <option value="Nil Rated">Nil Rated</option>
                            <option value="Exempted">Exempted</option>
                            <option value="N/A">N/A</option>
                        </select>
                    </div>
                </div>
                <div class="col-6">
                    <div class="mb-3">
                        <label class="form-label">Integrated Tax (%) :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("INTEGRATED_TAX", NULL) ?>>
                    </div>
                </div>
                <div class="col-6">
                    <div class="mb-3">
                        <label class="form-label">Central Tax (%) :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("CENTRAL_TAX", NULL) ?>>
                    </div>
                </div>
                <div class="col-6">
                    <div class="mb-3">
                        <label class="form-label">State Tax (%) :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("STATE_TAX", NULL) ?>>
                    </div>
                </div>
                <div class="col-6">
                    <div class="mb-3">
                        <label class="form-label">Cess (%) :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("CESS", NULL) ?>>
                    </div>
                </div>
                <div class="col-6">
                    <div class="mb-3">
                        <label class="form-label">Vat (%) :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("VAT", NULL) ?>>
                    </div>
                </div>
                <div class="col-6">
                    <div class="mb-3">
                        <label class="form-label">Reverse Charge :</label>
                        <select class="form-control" <?= Session::getTextFieldValue("IS_REVERSE_CHARGE", NULL) ?>>
                            <option value="N">NO</option>
                            <option value="Y">YES</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <input type="hidden" name="ID" id="ID" value="0"/>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset Settings">
                        <i class="ti ti-restore me-1"></i>Reset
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
        setupFormKeyEvents("#tax_form", "#submitbutton");
        load_data();
        add_btn_click();
        submit_tax_form();

        $("#create_update_offcanvas").on('shown.bs.offcanvas', function () {
            $("#TAX_NAME").focus();
        });
    });

    const submit_tax_form = () => {
        $(document).on("click", "#submitbutton", (e) => {
            e.preventDefault();

            if (checkIsEmpty("#TAX_NAME")) {
                toastr.error("Tax name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (checkIsEmpty("#TAX_TYPE")) {
                toastr.error("Tax type field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            $("#submitbutton").prop("disabled", true);

            $.ajax({
                url: "/api/inventory/tax_form_submit",
                type: "POST",
                data: $("#tax_form").serialize(),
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
                        $("#tax_form")[0].reset();
                        $("#create_update_offcanvas").offcanvas('hide');
                        toastr.success("Tax submited successfully!", "Success", {closeButton: true, tapToDismiss: false});
                        load_data();
                    } else {
                        toastr.error("Failed to submit tax form.", "Error", {closeButton: true, tapToDismiss: false});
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

    const add_btn_click = () => {
        $(document).on("click", "#add_tax_btn", () => {
            $("#tax_form")[0].reset();
            $("#ID").val('0');
            $("#create_update_offcanvas").offcanvas('show');
        });
    };

    const update_btn_click = (id) => {
        let data = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (data) {
            $("#TAX_NAME").val(data.TAX_NAME);
            $("#TAX_TYPE").val(data.TAX_TYPE);
            $("#TAXABILITY").val(data.TAXABILITY);
            $("#INTEGRATED_TAX").val(data.INTEGRATED_TAX);
            $("#CENTRAL_TAX").val(data.CENTRAL_TAX);
            $("#STATE_TAX").val(data.STATE_TAX);
            $("#CESS").val(data.CESS);
            $("#VAT").val(data.VAT);
            $("#IS_REVERSE_CHARGE").val(data.IS_REVERSE_CHARGE);
            $("#ID").val(data.ID);
            $("#create_update_offcanvas").offcanvas('show');
        }
    };

    const load_data = () => {
        $.ajax({
            url: "/api/inventory/tax_list",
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
            let status = data.IS_ACTIVE > 0
                    ? `<td><span class="badge badge-success d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>Active</span></td>`
                    : `<td><span class="badge badge-danger d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>Inactive</span></td>`;

            let newRow = [
                i + 1,
                data.TAX_NAME,
                data.TAX_TYPE,
                data.TAXABILITY,
                data.VAT,
                data.INTEGRATED_TAX,
                data.CESS,
                data.IS_REVERSE_CHARGE,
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
            table.cell(i, 5).nodes().to$().addClass('text-end');
            table.cell(i, 6).nodes().to$().addClass('text-end');
            table.cell(i, 8).nodes().to$().addClass('text-center');
            table.cell(i, 9).nodes().to$().addClass('text-center');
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
                    url: "/api/inventory/deactivate_tax/" + id,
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
                                text: "The tax class has been deactivated.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            load_data();
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: "There was an issue deactivating the tax class.",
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
                            text: "There was an issue deactivating the tax class.",
                            customClass: {
                                confirmButton: "btn btn-success"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "The tax class is safe :)",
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
            text: "Do you want to activate this tax class?",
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
                    url: "/api/inventory/activate_tax/" + id,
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
                                text: "The tax class has been activated successfully.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            load_data();
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Activation Failed",
                                text: json.MESSAGE || "Failed to activate the tax class.",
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
                            text: "An error occurred while trying to activate the tax class.",
                            customClass: {
                                confirmButton: "btn btn-danger"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "Activation was cancelled. The tax class remains inactive.",
                    icon: "info",
                    customClass: {
                        confirmButton: "btn btn-info"
                    }
                });
            }
        });
    };
</script>