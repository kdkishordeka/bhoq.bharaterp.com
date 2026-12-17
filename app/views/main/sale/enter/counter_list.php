<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="    padding-left: 24px; padding-right: 24px; padding-top: 24px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">POS Counter</h4>
                    <h6>Manage your counters</h6>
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
                <a href="javascript:void(0);" class="btn btn-primary" id="add_category_btn"><i class="ti ti-circle-plus me-1"></i>Add New</a>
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
                                <th>Category Name</th>
                                <th style="width: 15px">Supply Name</th>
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

<div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_category_offcanvas">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Create & Update Counter</h3>
            <p class="text-light">Add new counters or modify existing ones easily.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
    <form id="category_form">
        <div class="themecard-body offcanvas-body">
            <div class="mb-3">
                <label class="form-label">Category Name<span class="text-danger ms-1">*</span></label>
                <input type="text" class="form-control" <?= Session::getTextFieldValue("COUNTER_NAME", NULL) ?>>
            </div>
            <div class="mb-3">
                <label class="form-label">Category Code</label>
                <input type="text" class="form-control"  <?= Session::getTextFieldValue("DESCRIPTION", NULL) ?>>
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
                    <label>	Upload Image</label>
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

    $(document).ready(() => {
        setupFormKeyEvents("#category_form");
        load_data();
        add_category_btn_click();
        submit_category_form();
        update_image();
    });

    const submit_category_form = () => {
        $(document).on("click", "#submitbutton", (e) => {
            e.preventDefault();

            if (checkIsEmpty("#COUNTER_NAME")) {
                toastr.error("Category name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (checkIsEmpty("#DESCRIPTION")) {
                toastr.error("Supply type field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            

            $("#submitbutton").prop("disabled", true); // Disable button to prevent multiple submissions

            $.ajax({
                url: "/api/counter/counter_form_submit",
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
                        $("#create_update_category_offcanvas").offcanvas('hide');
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
                    $("#submitbutton").prop("disabled", false); // Re-enable button after request completion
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
            $("#COUNTER_NAME").val(category.COUNTER_NAME);
            $("#DESCRIPTION").val(category.DESCRIPTION);
            $("#ID").val(category.ID);
            $("#create_update_category_offcanvas").offcanvas('show');
        }
    };

    const load_data = () => {
        $.ajax({
            url: "/api/counter/counter_list",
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
                `<div class="d-flex align-items-center">
		<a href="javascript:void(0);">${data.COUNTER_NAME}</a>
		</div>`,
                data.DESCRIPTION,
                status,
                `<td class="text-center">
                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu">
                    <li><a href="javascript:void(0);" class="dropdown-item"><i data-feather="eye" class="info-img"></i> View</a></li>
                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_category_btn_click(${data.ID})"><i data-feather="edit" class="info-img"></i> Edit</a></li>	
                    <li><a href="javascript:void(0);" class="dropdown-item mb-0"><i data-feather="trash-2" class="info-img"></i> Delete</a></li>								
                </ul>
            </td>`
            ];

            table.row.add(newRow).draw().node();
            table.cell(i, 0).nodes().to$().addClass('text-center');
            table.cell(i, 5).nodes().to$().addClass('text-center');
            table.cell(i, 6).nodes().to$().addClass('text-center');
        }

        table.draw();

        // Reinitialize Feather icons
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
                url: '/api/counter/counter_image',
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
</script>