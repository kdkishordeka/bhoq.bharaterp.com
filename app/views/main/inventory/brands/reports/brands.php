<?php
$plases = $data["plases"];
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}

require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Brand</h4>
                    <h6>Manage your brands</h6>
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
                <li class="layout-hide-box">
                    <a href="javascript:void(0);" class="layout-box"><i data-feather="layout" style="color:#6c757d"></i></a>
                    <form id="table_columns">
                        <div class="layout-drop-item card">
                            <div class="drop-item-head"><h5>Manage Columns</h5></div>
                            <ul id="sortable-columns">
                                <?php
                                $columns = ["Sl No", "Brand Name", "Country", "Status", "Action"];
                                foreach ($columns as $index => $label) {
                                    ?>
                                    <li class="sortable-item">
                                        <div class="status-toggle d-flex justify-content-between align-items-center">
                                            <span><?= htmlspecialchars($label) ?></span>
                                            <input type="checkbox" id="option<?= $index ?>" name="<?= $index ?>" data-column="<?= $index ?>" class="check" <?= checked($index, $report_config) ?>>
                                            <label for="option<?= $index ?>" class="checktoggle"></label>
                                        </div>
                                    </li>
                                <?php } ?>
                                <li><button type="submit" class="btn btn-submit w-100" id="btn_column_datasets" style="background: #28a745; color: #fff;">Submit</button></li>
                            </ul>
                        </div>
                    </form>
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
                                <?php if (Session::isRreportConfig(0, $report_config)) { ?> <th class="text-center" style="width: 15px">Sl No</th> <?php } ?>
                                <?php if (Session::isRreportConfig(1, $report_config)) { ?> <th>Brand Name</th> <?php } ?>
                                <?php if (Session::isRreportConfig(2, $report_config)) { ?> <th style="width: 25px">Country</th> <?php } ?>
                                <?php if (Session::isRreportConfig(3, $report_config)) { ?> <th class="text-center" style="width: 15px">Status</th> <?php } ?>
                                <?php if (Session::isRreportConfig(4, $report_config)) { ?> <th class="no-sort text-center" style="width: 15px">Action</th> <?php } ?>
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

<form id="brand_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Brand</h3>
                <p class="text-light">Add new brands or modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>

        <div class="themecard-body offcanvas-body">
            <div class="mb-3">
                <label class="form-label">Barnd Name<span class="text-danger ms-1">*</span></label>
                <input type="text" class="form-control" <?= Session::getTextFieldValue("BRAND_NAME", NULL) ?>>
            </div>
            <div class="mb-3">
                <label class="form-label">Description</label>
                <input type="text" class="form-control"  <?= Session::getTextFieldValue("DESCRIPTION", NULL) ?>>
            </div>
            <div class="mb-3">
                <label class="form-label">Country of origin</label>
                <select class="form-control" <?= Session::getTextFieldValue("COUNTRY_OF_ORIGIN", NULL) ?>>
                    <option value="" disabled selected>select country name</option>
                    <?php foreach ($plases as $plase) { ?>
                        <option value="<?= $plase["PLACE_NAME"] ?>" ><?= $plase["PLACE_NAME"] ?></option>
                    <?php }
                    ?>
                </select>
            </div>
        </div>
        <input type="hidden" name="ID" id="ID" value="0"/>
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

<div class="sidebar-themesettings offcanvas offcanvas-end" id="upload_image_offcanvas">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Upload Image</h3>
            <p class="text-light">Add new categories or modify existing ones easily.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
    <div class="themecard-body offcanvas-body">
        <div class="row">
            <div class="col-lg-12">
                <div class="input-blocks image-upload-down">
                    <label>Upload Image</label>
                    <div class="image-upload download">
                        <input type="file" name="image_link" id="fileupload" onchange="loadFile(event)" multiple>
                        <div class="image-uploads">
                            <img src="/assets/img/download-img.png" alt="img">
                            <h4>Drag and drop a <span>file to upload</span></h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-12" id="imageupload">
                <div class="add-choosen">
                    <div class="phone-img"  style="margin-left: 0px; width: 100%; margin-top: 5px; height: 100%;">
                        <img id="image_pre" src="/assets/img/products/phone-add-2.png" alt="image">
                        <a href="javascript:void(0);"><i data-feather="x" class="x-square-add remove-product"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <input type="hidden" name="ID" id="IMAGE_ID" value="0"/>
    <div class="p-3 pt-0">
        <div class="row gx-3">
            <div class="col-6">
                <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                   role="button" aria-label="Reset Settings">
                    <i class="ti ti-restore me-1"></i>Reset
                </a>
            </div>
            <div class="col-6">
                <a href="javascript:void(0);" id="imagesubmitbutton" class="btn btn-primary w-100" 
                   role="button" aria-label="Submit Selection">
                    Update Image
                </a>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];
    let currentStatus = 1;

    $(document).ready(() => {
        setupFormKeyEvents("#brand_form", "#submitbutton");
        load_data();
        add_btn_click();
        submit_brand_form();
        update_image();
        setup_status_filter();
        save_dataset_column();
        changetabledata();

        $("#create_update_offcanvas").on('shown.bs.offcanvas', function () {
            $("#BRAND_NAME").focus();
        });
    });

    const submit_brand_form = () => {
        $(document).on("click", "#submitbutton", (e) => {
            e.preventDefault();

            if (checkIsEmpty("#BRAND_NAME")) {
                toastr.error("Brand name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }

            $("#submitbutton").prop("disabled", true);

            $.ajax({
                url: "/api/inventory/submit_brand_form",
                type: "POST",
                data: $("#brand_form").serialize(),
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
                        $("#brand_form")[0].reset();
                        $("#create_update_offcanvas").offcanvas('hide');
                        toastr.success("Brand submited successfully!", "Success", {closeButton: true, tapToDismiss: false});
                        load_data();
                    } else {
                        toastr.error("Failed to submit brand form.", "Error", {closeButton: true, tapToDismiss: false});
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
        $(document).on("click", "#add_new_btn", () => {
            $("#brand_form")[0].reset();
            $("#ID").val('0');
            $("#create_update_offcanvas").offcanvas('show');
        });
    };

    const update_btn_click = (id) => {
        let data = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (data) {
            $("#BRAND_NAME").val(data.BRAND_NAME);
            $("#DESCRIPTION").val(data.DESCRIPTION);
            $("#COUNTRY_OF_ORIGIN").val(data.COUNTRY_OF_ORIGIN);
            $("#ID").val(data.ID);
            $("#create_update_offcanvas").offcanvas('show');
        }
    };

    const load_data = () => {
        $.ajax({
            url: "/api/inventory/brand_list",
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

                let newRow = [];
                let colIndex = 0;
                if (<?= Session::isRreportConfig(0, $report_config) ? 1 : 0 ?>) {
                    newRow.push(i + 1);
                    colIndex++;
                }
                if (<?= Session::isRreportConfig(1, $report_config) ? 1 : 0 ?>) {
                    newRow.push(`<div class="d-flex align-items-center">
                        <a onclick="update_item_image(${data.ID})" class="avatar avatar-md me-2">
                        <img src="${data.IMAGE === null || data.IMAGE === "" ? "/assets/img/users/user-08.jpg" : data.IMAGE}" alt="product">
                        </a>
                        <a href="javascript:void(0);">${data.BRAND_NAME}</a>
                        </div>`);
                    colIndex++;
                }
                if (<?= Session::isRreportConfig(2, $report_config) ? 1 : 0 ?>) {
                    newRow.push(data.COUNTRY_OF_ORIGIN);
                    colIndex++;
                }
                if (<?= Session::isRreportConfig(3, $report_config) ? 1 : 0 ?>) {
                    newRow.push(status);
                    colIndex++;
                }
                if (<?= Session::isRreportConfig(4, $report_config) ? 1 : 0 ?>) {
                    newRow.push(`<td class="text-center">
                        <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                            <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="javascript:void(0);" class="dropdown-item"><i data-feather="eye" class="info-img"></i> View</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_btn_click(${data.ID})"><i data-feather="edit" class="info-img"></i> Edit</a></li>	
                            <li><a href="javascript:void(0);" class="dropdown-item mb-0" onclick="${data.IS_ACTIVE > 0 ? `deactivate_item(${data.ID})` : `activate_item(${data.ID})`}"><i data-feather="trash-2" class="info-img"></i> ${data.IS_ACTIVE > 0 ? 'Deactivate' : 'Activate'}</a></li>								
                        </ul>
                    </td>`);
                }

                table.row.add(newRow).draw().node();
            }
        }

        table.draw();
        feather.replace();
    };

    const update_item_image = (id) => {
        let product = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (product) {
            $("#IMAGE_ID").val(product.ID);
            var output = document.getElementById('image_pre');
            output.src = product.IMAGE === null || product.IMAGE === "" ? "/assets/img/users/user-08.jpg" : product.IMAGE;
            $("#upload_image_offcanvas").offcanvas('show');
        }
    };

    var loadFile = function (event) {
        var reader = new FileReader();
        reader.onload = function () {
            var output = document.getElementById('image_pre');
            output.src = reader.result;
            console.log(output);
        };
        reader.readAsDataURL(event.target.files[0]);
    };

    const update_image = () => {
        $("#imagesubmitbutton").off("click").on("click", (e) => {
            e.preventDefault();
            let image = $('#image_pre').attr('src');
            let id = $("#IMAGE_ID").val();
            if (!image) {
                toastr.warning("Please upload an image before submitting.", {closeButton: true, tapToDismiss: false});
                return;
            }
            $.ajax({
                url: '/api/inventory/brand_image',
                type: "POST",
                data: {
                    IMAGE: image, ID: id
                },
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now(),
                    'contentType': 'application/json'
                },
                beforeSend: () => {
                    $("#imagesubmitbutton").text("Please Wait...");
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    console.log("Success:", resp);
                    if (success > 0) {
                        toastr.success("Image updated successfully!", {closeButton: true, tapToDismiss: false});
                        $("#upload_image_offcanvas").offcanvas('hide');
                        $("#imagesubmitbutton").text("Update Image");
                        load_data();
                    } else {
                        toastr.error(json.MASSAGE, {closeButton: true, tapToDismiss: false});
                        $("#upload_image_offcanvas").offcanvas('hide');
                        $("#imagesubmitbutton").text("Update Image");
                    }
                },
                error: (xhr, status, error) => {
                    console.error("Error:", status, error);
                    toastr.error("An error occurred. Please try again.", {closeButton: true, tapToDismiss: false});
                    $("#upload_image_offcanvas").offcanvas('hide');
                    $("#imagesubmitbutton").text("Update Image");
                }
            });
        });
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
                    url: "/api/inventory/deactivate_brand/" + id,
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
                                text: "The brand has been deactivated.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            load_data();
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: "There was an issue deactivating the brand.",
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
                            text: "There was an issue deactivating the brand.",
                            customClass: {
                                confirmButton: "btn btn-success"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "The brand is safe :)",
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
            text: "Do you want to activate this brand?",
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
                    url: "/api/inventory/activate_brand/" + id,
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
                                text: "The brand has been activated successfully.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            load_data();
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Activation Failed",
                                text: json.MESSAGE || "Failed to activate the brand.",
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
                            text: "An error occurred while trying to activate the brand.",
                            customClass: {
                                confirmButton: "btn btn-danger"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "Activation was cancelled. The brand remains inactive.",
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

    const save_dataset_column = () => {
        $(document).on("click", "#btn_column_datasets", function (e) {
            e.preventDefault();
            var checkboxes = $("input[type=checkbox]");
            checkboxes.each(function () {
                if (!$(this).is(':checked')) {
                    $(this).after($('<input type="hidden" />').attr('name', this.name).val(0));
                }
            });

            $.ajax({
                url: "/api/tbl_config/setdata/BRAND_LIST",
                type: 'POST',
                data: $("#table_columns").serialize(),
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                datatype: "json",
                success: function (data) {
                    window.location.reload();
                }
            });
        });
    };

    const changetabledata = () => {
        $(document).on("change", ".check", function (e) {
            var getId = $(this).attr('id');
            if ($(this).prop('checked')) {
                $("#" + getId).val("1");
            } else {
                $("#" + getId).val("0");
            }
        });
    };
</script>