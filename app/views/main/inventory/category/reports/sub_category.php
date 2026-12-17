<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Sub Category</h4>
                    <h6>Manage your sub categories</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="add_category_btn"><i class="ti ti-circle-plus me-1"></i>Add Sub Category</a>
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
                    <div class="layout-hide-box">
                        <a href="javascript:void(0);" class="me-3 layout-box"><i data-feather="layout" class="feather-search"></i></a>
                        <form id="table_cloumns">
                            <div class="layout-drop-item card">
                                <div class="drop-item-head">
                                    <h5>Want to manage report?</h5>
                                    <p>Please drag and drop your column to reorder your table and enable see option as you want.</p>
                                </div>
                                <ul>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Serial No</span>
                                            <input type="checkbox" id="option0" name="0" data-column="0" class="check" checked="">
                                            <label for="option0" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Vch Date</span>
                                            <input type="checkbox" id="option1" name="1" data-column="1" class="check" checked="">
                                            <label for="option1" class="checktoggle">	</label>
                                        </div>
                                    </li>

                                    <li>
                                        <button type="submit" class="btn btn-submit w-100" id="btn_column_datasets">Submit</button>
                                    </li>
                                </ul>
                            </div>
                        </form>
                    </div>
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
                                <th>Category Name</th>
                                <th style="width: 15px">Under</th>
                                <th style="width: 15px">Supply Name</th>
                                <th style="width: 15px">Maintain Stock</th>
                                <th style="width: 15px">Status</th>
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
<div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_category_offcanvas">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Create & Update Sub Category</h3>
            <p class="text-light">Add new sub categories or modify existing ones easily.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
    <form id="category_form">
        <div class="themecard-body offcanvas-body">
            <div class="mb-3">
                <label class="form-label">Category Name<span class="text-danger ms-1">*</span></label>
                <select <?= Session::getTextFieldValue("P_ID", NULL) ?>>

                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Sub Category Name<span class="text-danger ms-1">*</span></label>
                <input type="text" class="form-control" <?= Session::getTextFieldValue("NAME", NULL) ?>>
            </div>
            <div class="mb-3">
                <label class="form-label">Sub Category Code</label>
                <input type="text" class="form-control"  <?= Session::getTextFieldValue("CODE", NULL) ?>>
            </div>
            <div class="mb-3">
                <label class="form-label">Supply Type<span class="text-danger ms-1">*</span></label>
                <select class="form-control" <?= Session::getTextFieldValue("SUPPLY_TYPE", NULL) ?>>
                    <option value="GOODS" selected>GOODS</option>
                    <option value="SERVICES">SERVICES</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Maintain Stock<span class="text-danger ms-1">*</span></label>
                <select class="form-control" <?= Session::getTextFieldValue("MAINTAIN_STOCK", NULL) ?>>
                    <option value="YES" selected>Yes</option>
                    <option value="NO">No</option>
                </select>
            </div>
        </div>
        <input type="hidden" name="ID" id="ID" value="0"/>
        <input type="hidden" name="TYPE" id="TYPE" value="SUB CATEGORY"/>
        <input type="hidden" name="P_NAME" id="P_NAME" value=""/>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" data-bs-dismiss="offcanvas"class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset Settings">
                        <i class="ti ti-x me-1"></i>Close
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="submitbutton" class="btn btn-primary w-100" 
                       role="button" aria-label="Submit Selection">
                        <i class="ti ti-check me-1"></i>Submit
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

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
    let selectizeCategorylist;
    let masterList = [];
    let categoryMasterList = [];
    let currentStatus = 1;

    $(document).ready(() => {
        $('#P_ID').selectize(setSelectizeOptions);
        selectizeCategorylist = $('#P_ID')[0].selectize;
        setupFormKeyEvents("#category_form", "#submitbutton");
        load_category_list();
        load_data();
        add_category_btn_click();
        submit_category_form();
        update_image();
        setup_status_filter();

        selectizeCategorylist.on('change', (value) => {
            let category = categoryMasterList.find(item => parseInt(item.ID) === parseInt(value));
            if (category) {
                $("#P_NAME").val(category.NAME);
                $("#SUPPLY_TYPE").val(category.SUPPLY_TYPE);
                $("#MAINTAIN_STOCK").val(category.MAINTAIN_STOCK);
                $("#NAME").focus();
            }
        });

        $("#create_update_category_offcanvas").on('shown.bs.offcanvas', function () {
            selectizeCategorylist.focus();
        });
    });

    const submit_category_form = () => {
        $(document).on("click", "#submitbutton", (e) => {
            e.preventDefault();

            if (checkIsEmpty("#P_ID")) {
                toastr.error("Category name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }

            if (checkIsEmpty("#NAME")) {
                toastr.error("Sub category name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (checkIsEmpty("#SUPPLY_TYPE")) {
                toastr.error("Supply type field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (checkIsEmpty("#MAINTAIN_STOCK")) {
                toastr.error("Maintain stock field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }

            $("#submitbutton").prop("disabled", true);

            $.ajax({
                url: "/api/inventory/category_form_submit",
                type: "POST",
                data: $("#category_form").serialize(),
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
                        $("#category_form")[0].reset();
                        $("#ID").val('0');
                        $("#P_NAME").val('');
                        selectizeCategorylist.setValue(categoryMasterList[0].ID);
                        selectizeCategorylist.focus();
                        toastr.success("Category added successfully!", "Success", {closeButton: true, tapToDismiss: false});
                        load_data();
                    } else {
                        toastr.error("Failed to submit category form.", "Error", {closeButton: true, tapToDismiss: false});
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

    const add_category_btn_click = () => {
        $(document).on("click", "#add_category_btn", () => {
            $("#category_form")[0].reset();
            $("#ID").val('0');
            $("#create_update_category_offcanvas").offcanvas('show');
        });
    };

    const update_category_btn_click = (id) => {
        let category = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (category) {
            selectizeCategorylist.setValue(category.P_ID);
            $("#NAME").val(category.NAME);
            $("#CODE").val(category.CODE);
            $("#SUPPLY_TYPE").val(category.SUPPLY_TYPE);
            $("#MAINTAIN_STOCK").val(category.MAINTAIN_STOCK);
            $("#IS_ACTIVE").val(category.IS_ACTIVE);
            $("#ID").val(category.ID);
            $("#create_update_category_offcanvas").offcanvas('show');
        }
    };

    const load_category_list = () => {
        $.ajax({
            url: "/api/inventory/category_list",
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
                categoryMasterList = success > 0 ? json.RS : [];
                updateCatgeoryOption();
            }
        });
    };

    const updateCatgeoryOption = () => {
        selectizeCategorylist.clear();
        selectizeCategorylist.clearOptions();
        $.each(categoryMasterList, ((index, item) => {
            if (item.IS_ACTIVE > 0) {
                selectizeCategorylist.addOption({value: item.ID, text: item.NAME});
            }
        }));
        selectizeCategorylist.clear();
    };

    const load_data = () => {
        $.ajax({
            url: "/api/inventory/sub_category_list",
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

                let newRow = [
                    i + 1,
                    `<td><div class="d-flex align-items-center">
                <a onclick="update_item_image(${data.ID})" class="avatar avatar-md me-2">
                <img src="${data.IMAGE === null || data.IMAGE === "" ? "/assets/img/users/user-08.jpg" : data.IMAGE}" alt="product">
                </a>
                <a href="javascript:void(0);">${data.NAME}</a>
                </div></td>`,
                    data.P_NAME,
                    data.SUPPLY_TYPE,
                    data.MAINTAIN_STOCK,
                    status,
                    `<td class="text-center">
                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu">
                    <li><a href="javascript:void(0);" class="dropdown-item"><i data-feather="eye" class="info-img"></i> View</a></li>
                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_category_btn_click(${data.ID})"><i data-feather="edit" class="info-img"></i> Edit</a></li>	
                    <li><a href="javascript:void(0);" class="dropdown-item mb-0" onclick="${data.IS_ACTIVE > 0 ? `deactivate_item(${data.ID})` : `activate_item(${data.ID})`}"><i data-feather="trash-2" class="info-img"></i> ${data.IS_ACTIVE > 0 ? 'Deactivate' : 'Activate'}</a></li>								
                </ul>
            </td>`
                ];

                table.row.add(newRow).draw().node();
                table.cell(i, 0).nodes().to$().addClass('text-center');
                table.cell(i, 6).nodes().to$().addClass('text-center');
                table.cell(i, 7).nodes().to$().addClass('text-center');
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
                url: '/api/inventory/category_image',
                type: "POST",
                data: {
                    image: image, ID: id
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
                    url: "/api/inventory/deactivate_category/" + id,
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
                                text: "The category has been deactivated.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            load_data();
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: "There was an issue deactivating the category.",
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
                            text: "There was an issue deactivating the category.",
                            customClass: {
                                confirmButton: "btn btn-success"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "The category is safe :)",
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
            text: "Do you want to activate this category?",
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
                    url: "/api/inventory/activate_category/" + id,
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
                                text: "The category has been activated successfully.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            load_data(); // Refresh the data
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Activation Failed",
                                text: json.MESSAGE || "Failed to activate the category.",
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
                            text: "An error occurred while trying to activate the category.",
                            customClass: {
                                confirmButton: "btn btn-danger"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "Activation was cancelled. The category remains inactive.",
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