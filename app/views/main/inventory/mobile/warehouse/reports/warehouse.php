<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}

require view_path . "/global/head_mobile.php";
?>
<style>
    /* Base Mobile-First Styles */
    * { box-sizing: border-box; }
    body { -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }
    .page-wrapper { min-height: 100vh; background: #f5f7fa; }

    /* Summary Card Wrapper */
    .summary-card-wrapper {
        background: #fff;
        padding: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        border: 1px solid #e9ecef;
    }

    .page-title { margin-bottom: 10px; }
    .page-title h4 { font-size: 18px; font-weight: 700; margin: 0 0 4px 0; color: #1a1a1a; }

    .table-top-head { display: flex; list-style: none; padding: 0; margin: 0; gap: 8px; }
    .table-top-head li a {
        width: 32px; height: 32px; background: #f8f9fa; border-radius: 6px;
        display: flex; align-items: center; justify-content: center; transition: all 0.2s;
    }
    .table-top-head li a:active { background: #e9ecef; transform: scale(0.95); }
    .table-top-head li a img { width: 16px; height: 16px; }

    /* Filter Card */
    .card-header { background: #fff; border-bottom: 1px solid #e9ecef; padding: 10px !important; }
    .card-header .form-control { height: 44px; border-radius: 8px; border: 1px solid #dee2e6; font-size: 14px; padding: 0 12px; }

    /* List View Styles */
    .mobile-list-view { display: block; width: 100%; }
    .mobile-list-item { 
        background: #fff; padding: 10px; 
        box-shadow: 0 2px 8px rgba(0,0,0,0.08); 
        border-top: 3px solid #2D0160; 
        margin-bottom: 4px; 
    }

    .list-item-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #e9ecef; }
    .invoice-number { font-size: 14px; font-weight: 700; color: #1a1a1a; }
    .serial-number { font-size: 12px; color: #6c757d; background: #f8f9fa; padding: 4px 10px; border-radius: 6px; font-weight: 600; }

    .list-item-details { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .detail-row { display: flex; flex-direction: column; }
    .detail-label { font-size: 10px; color: #6c757d; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 4px; text-transform: uppercase; }
    .detail-value { font-size: 13px; font-weight: 600; color: #1a1a1a; }

    .status-badge { padding: 2px 8px; border-radius: 4px; font-size: 11px; }
    .status-badge.active { background: #e6f4ea; color: #1e7e34; }
    .status-badge.inactive { background: #fce8e8; color: #d93025; }

    /* --- NEW IMAGE UPLOAD STYLING --- */
    .upload-box {
        border: 2px dashed #d1d5db;
        border-radius: 8px;
        padding: 30px 10px;
        text-align: center;
        background: #fff;
        margin-bottom: 20px;
        transition: border-color 0.3s;
    }
    .upload-box:hover { border-color: #2D0160; }
    .upload-box img.cloud-icon { width: 60px; margin-bottom: 10px; }
    .upload-box h4 { font-size: 16px; color: #888; margin: 0; }
    .upload-box h4 span { color: #2D0160; font-weight: 600; }

    .preview-container {
        background: #fff;
        border-radius: 12px;
        padding: 10px;
        position: relative;
        border: 1px solid #eee;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    #image_pre {
        width: 100%;
        max-width: 300px;
        aspect-ratio: 1/1;
        object-fit: contain;
        background: #eee;
        border-radius: 8px;
        display: block;
        margin: 0 auto;
    }
    .remove-img-btn {
        position: absolute;
        top: 15px;
        right: 15px;
        background: #ff4d4f;
        color: white;
        border-radius: 4px;
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        border: none;
        z-index: 10;
    }
    .btn-update-img { background: #2D0160 !important; border-color: #2D0160 !important; color: #fff !important; }

    .empty-state { text-align: center; padding: 48px 24px; color: #6c757d; }

    @media (min-width: 768px) {
        .list-item-details { grid-template-columns: repeat(6, 1fr); }
    }
    
    @media (max-width: 767.98px) {
        .layout-drop-item {
            width: 310px !important;
            right: -10px !important;
            max-height: 70vh !important;
            padding: 15px !important;
        }
        .layout-drop-item .drop-item-head {
            margin-bottom: 10px !important;
            padding-bottom: 10px !important;
        }
        .layout-drop-item ul li {
            margin-bottom: 10px !important;
        }
    }
</style>
<div class="page-wrapper">
    <div class="content" style="padding: 0px;">
        <div class="summary-card-wrapper">
            <div class="d-flex justify-content-between align-items-center" style="margin-bottom: 10px;">
                <div class="page-title">
                    <h4>Warehouse</h4>
                </div>
                <ul class="table-top-head d-flex list-unstyled mb-0">
                    <li><a data-bs-toggle="tooltip" title="Pdf" href="javascript:void(0);" onclick="generatePDF()"><img src="/assets/img/icons/pdf.svg" alt="img"></a></li>
                    <li><a data-bs-toggle="tooltip" title="Excel" href="javascript:void(0);" onclick="exportTableToExcel()"><img src="/assets/img/icons/excel.svg" alt="img"></a></li>
                    <li class="layout-hide-box">
                        <a href="javascript:void(0);" class="layout-box"><i data-feather="layout" style="color:#6c757d"></i></a>
                        <form id="table_columns">
                            <div class="layout-drop-item card">
                                <div class="drop-item-head"><h5>Manage Columns</h5></div>
                                <ul id="sortable-columns">
                                    <?php
                                    $columns = ["Warehouse Name", "Image", "Address", "Contact Person", "Contact No.", "Status", "Action"];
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
                    <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Add Warehouse" id="add_warehouse_btn" style="cursor: pointer; background: #2D0160; color: #fff;"><i class="ti ti-plus"></i></a></li>
                </ul>
            </div>
        </div>

        <div class="card-header">
            <div class="row g-2">
                <div class="col-12 mb-2"><input type="text" class="form-control" id="search" placeholder="Search by name..."></div>
                <div class="col-12 mb-2">
                    <select class="form-control" id="STATUS_FILTER">
                        <option value="1" selected>ACTIVE</option>
                        <option value="0">INACTIVE</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="mobile-list-view">
                <ul id="mobile-list-container"></ul>
            </div>
        </div>
    </div>
</div>

<div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_warehouse_offcanvas">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Create & Update Warehouse</h3>
            <p class="text-light">Add new warehouses or modify existing ones easily.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
    <form id="warehouse_form">
        <div class="themecard-body offcanvas-body">
            <div class="mb-3">
                <label class="form-label">Warehouse Name<span class="text-danger ms-1">*</span> :</label>
                <input type="text" class="form-control" <?= Session::getTextFieldValue("GODOWN_NAME", NULL) ?>>
            </div>
            <div class="mb-3">
                <label class="form-label">Description :</label>
                <input type="text" class="form-control"  <?= Session::getTextFieldValue("DESCRIPTION", NULL) ?>>
            </div>
            <div class="mb-3">
                <label class="form-label">Address :</label>
                <input type="text" class="form-control"  <?= Session::getTextFieldValue("ADDRESS", NULL) ?>>
            </div>
            <div class="mb-3">
                <label class="form-label">Contact Person :</label>
                <input type="text" class="form-control"  <?= Session::getTextFieldValue("CONTACT_PERSON", NULL) ?>>
            </div>
            <div class="mb-3">
                <label class="form-label">Contact No :</label>
                <input type="text" class="form-control"  <?= Session::getTextFieldValue("CONTACT_NUMBER", NULL) ?>>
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
    let currentStatus = 1;
    let config = <?php echo json_encode($report_config); ?>;

    let col_name = config === null ? 1 : parseInt(config[0]);
    let col_image = config === null ? 1 : parseInt(config[1]);
    let col_address = config === null ? 1 : parseInt(config[2]);
    let col_contact_name = config === null ? 1 : parseInt(config[3]);
    let col_contact_no = config === null ? 1 : parseInt(config[4]);
    let col_status = config === null ? 1 : parseInt(config[5]);
    let col_action = config === null ? 1 : parseInt(config[6]);

    $(document).ready(() => {
        if (typeof setupFormKeyEvents === 'function') {
            setupFormKeyEvents("#warehouse_form", "#submitbutton");
        }
        load_data();
        add_warehouse_btn_click();
        submit_warehouse_form();
        setup_status_filter();
        update_image_init();

        // Robust focus logic for Create/Update Warehouse Offcanvas
        $("#create_update_warehouse_offcanvas").on('shown.bs.offcanvas', function () {
            const focusEl = $("#GODOWN_NAME");
            if (focusEl.length > 0) {
                focusEl.focus();
            } else {
                $(this).find('input:visible, select:visible, textarea:visible').first().focus();
            }
        });
    });

    const load_data = () => {
        $.ajax({
            url: "/api/inventory/warehouse_list",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getUserId() ?>',
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                masterList = parseInt(json.SUCCESS) > 0 ? json.RS : [];
                updateDataTable();
            }
        });
    };

    function updateDataTable() {
        const mobileList = $('#mobile-list-container').empty();
        let searchTerm = $("#search").val().toLowerCase();
        let statusFilter = parseInt($("#STATUS_FILTER").val());

        let filteredList = masterList.filter(data => {
            let matchesStatus = (statusFilter === parseInt(data.IS_ACTIVE));
            let matchesSearch = !searchTerm ||
                    (data.GODOWN_NAME && data.GODOWN_NAME.toLowerCase().includes(searchTerm)) ||
                    (data.CONTACT_PERSON && data.CONTACT_PERSON.toLowerCase().includes(searchTerm));
            return matchesStatus && matchesSearch;
        });

        if (filteredList.length === 0) {
            mobileList.html('<div class="empty-state"><h5>No Warehouses Found</h5></div>');
            return;
        }

        filteredList.forEach((rowData, index) => {
            let isActive = parseInt(rowData.IS_ACTIVE) === 1;
            let statusClass = isActive ? 'active' : 'inactive';
            let statusText = isActive ? 'Active' : 'Inactive';
            let imgSrc = (rowData.IMAGE && rowData.IMAGE !== "") ? rowData.IMAGE : "/assets/img/users/user-08.jpg";

            let toggleAction = isActive
                    ? `<li><a href="javascript:void(0);" class="dropdown-item action-deactivate" onclick="deactivate_item(${rowData.ID})"><img src="/assets/img/icons/delete1.svg" class="me-2">Deactivate</a></li>`
                    : `<li><a href="javascript:void(0);" class="dropdown-item action-activate" onclick="activate_item(${rowData.ID})"><i class="ti ti-check me-2"></i>Activate</a></li>`;

            let listItem = `
                <li class="mobile-list-item" data-id="${rowData.ID}">
                    <div class="list-item-header">
                        <div class="invoice-number">${col_name ? rowData.GODOWN_NAME : ''}</div>
                        ${col_action ? `
                            <div class="list-item-actions dropdown">
                                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown"><i class="fa fa-ellipsis-v"></i></a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a href="javascript:void(0);" class="dropdown-item action-edit" onclick="update_warehouse_btn_click(${rowData.ID})"><img src="/assets/img/icons/edit.svg" class="me-2">Edit</a></li>
                                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_item_image(${rowData.ID})"><i class="ti ti-photo me-2"></i>Update Image</a></li>
                                    ${toggleAction}
                                </ul>
                            </div>` : ''}
                    </div>
                    <div class="list-item-details">
                        ${col_image ? `
                        <div class="detail-row">
                            <span class="detail-label">Photo</span>
                            <div class="list-item-image" style="cursor:pointer;" onclick="update_item_image(${rowData.ID})">
                                <img src="${imgSrc}" alt="wh" style="width:32px; height:32px; border-radius:4px; object-fit:cover; border:1px solid #dee2e6;">
                            </div>
                        </div>` : ''}
                        ${col_address ?
                    `<div class="detail-row">
                            <span class="detail-label">Address</span>
                            <span class="detail-value">${rowData.ADDRESS || '-'}</span>
                        </div>` : ''}
                        ${col_contact_name ?
                    `<div class="detail-row">
                            <span class="detail-label">Name</span>
                            <span class="detail-value">${rowData.CONTACT_PERSON || '-'}</span>
                        </div>` : ''}
                        ${col_contact_no ?
                    `<div class="detail-row">
                            <span class="detail-label">Contact</span>
                            <span class="detail-value">${rowData.CONTACT_NUMBER || '-'}</span>
                        </div>` : ''}
                        ${col_status ?
                    `<div class="detail-row">
                            <span class="detail-label">Status</span>
                            <span class="detail-value"><span class="status-badge ${statusClass}">${statusText}</span></span>
                        </div>` : ''}
                    </div>
                </li>`;
            mobileList.append(listItem);
        });
    }

    const update_item_image = (id) => {
        let wh = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (wh) {
            $("#IMAGE_ID").val(wh.ID);
            document.getElementById('image_pre').src = (wh.IMAGE === null || wh.IMAGE === "") ? "/assets/img/products/phone-add-2.png" : wh.IMAGE;
            $("#upload_image_offcanvas").offcanvas('show');
        }
    };

    var loadFile = function (event) {
        var reader = new FileReader();
        reader.onload = function () {
            document.getElementById('image_pre').src = reader.result;
        };
        reader.readAsDataURL(event.target.files[0]);
    };

    const resetPreview = () => {
        document.getElementById('fileupload').value = "";
        document.getElementById('image_pre').src = "/assets/img/products/phone-add-2.png";
    };

    const update_image_init = () => {
        $("#imagesubmitbutton").on("click", (e) => {
            e.preventDefault();
            let image = $('#image_pre').attr('src');
            let id = $("#IMAGE_ID").val();

            if (!image || image.includes('phone-add-2.png')) {
                toastr.warning("Please upload an image first.");
                return;
            }

            $("#imagesubmitbutton").text("Processing...").prop('disabled', true);
            $.ajax({
                url: '/api/inventory/warehouse_image',
                type: "POST",
                data: {image: image, ID: id},
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': '<?= Session::getUserId() ?>',
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success("Image updated successfully!");
                        $("#upload_image_offcanvas").offcanvas('hide');
                        load_data();
                    }
                },
                complete: () => $("#imagesubmitbutton").text("Update Image").prop('disabled', false)
            });
        });
    };

    const submit_warehouse_form = () => {
        $(document).on("click", "#submitbutton", (e) => {
            e.preventDefault();
            if (typeof checkIsEmpty === 'function' && checkIsEmpty("#GODOWN_NAME")) {
                toastr.error("Warehouse name is required!");
                return;
            }
            $("#submitbutton").prop("disabled", true);
            $.ajax({
                url: "/api/inventory/warehouse_form_submit",
                type: "POST",
                data: $("#warehouse_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': '<?= Session::getUserId() ?>',
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    if (parseInt(JSON.parse(resp).SUCCESS) > 0) {
                        $("#create_update_warehouse_offcanvas").offcanvas('hide');
                        toastr.success("Success!");
                        load_data();
                    }
                },
                complete: () => $("#submitbutton").prop("disabled", false)
            });
        });
    };

    const add_warehouse_btn_click = () => {
        $(document).on("click", "#add_warehouse_btn", () => {
            $("#warehouse_form")[0].reset();
            $("#ID").val('0');
            $("#create_update_warehouse_offcanvas").offcanvas('show');
        });
    };

    const update_warehouse_btn_click = (id) => {
        let warehouse = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (warehouse) {
            $("#GODOWN_NAME").val(warehouse.GODOWN_NAME);
            $("#DESCRIPTION").val(warehouse.DESCRIPTION);
            $("#ADDRESS").val(warehouse.ADDRESS);
            $("#CONTACT_PERSON").val(warehouse.CONTACT_PERSON);
            $("#CONTACT_NUMBER").val(warehouse.CONTACT_NUMBER);
            $("#ID").val(warehouse.ID);
            $("#create_update_warehouse_offcanvas").offcanvas('show');
        }
    };

    const setup_status_filter = () => {
        $("#STATUS_FILTER, #search").on("change keyup input", updateDataTable);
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
            customClass: {confirmButton: "btn btn-primary", cancelButton: "btn btn-danger ml-1"},
            buttonsStyling: false
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/inventory/deactivate_warehouse/" + id,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': '<?= Session::getUserId() ?>',
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    success: (resp) => {
                        let json = JSON.parse(resp);
                        let success = parseInt(json.SUCCESS);
                        if (success > 0) {
                            Swal.fire({icon: "success", title: "Deleted!", text: "The warehouse has been deactivated.", customClass: {confirmButton: "btn btn-success"}});
                            load_data();
                        } else {
                            Swal.fire({icon: "error", title: "Error", text: "There was an issue deactivating the warehouse.", customClass: {confirmButton: "btn btn-success"}});
                        }
                    },
                    error: function () {
                        Swal.fire({icon: "error", title: "Error", text: "There was an issue deactivating the warehouse.", customClass: {confirmButton: "btn btn-success"}});
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({title: "Cancelled", text: "The warehouse is safe :)", icon: "error", customClass: {confirmButton: "btn btn-success"}});
            }
        });
    };

    const activate_item = (id) => {
        Swal.fire({
            title: "Are you sure?",
            text: "Do you want to activate this warehouse?",
            icon: "question",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, activate it!",
            customClass: {confirmButton: "btn btn-primary", cancelButton: "btn btn-danger ml-1"},
            buttonsStyling: false
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/inventory/activate_warehouse/" + id,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': '<?= Session::getUserId() ?>',
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    success: (resp) => {
                        let json = JSON.parse(resp);
                        let success = parseInt(json.SUCCESS);
                        if (success > 0) {
                            Swal.fire({icon: "success", title: "Activated!", text: "The warehouse has been activated successfully.", customClass: {confirmButton: "btn btn-success"}});
                            load_data();
                        } else {
                            Swal.fire({icon: "error", title: "Activation Failed", text: json.MESSAGE || "Failed to activate the warehouse.", customClass: {confirmButton: "btn btn-danger"}});
                        }
                    },
                    error: function () {
                        Swal.fire({icon: "error", title: "Request Failed", text: "An error occurred while trying to activate the warehouse.", customClass: {confirmButton: "btn btn-danger"}});
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({title: "Cancelled", text: "Activation was cancelled. The warehouse remains inactive.", icon: "info", customClass: {confirmButton: "btn btn-info"}});
            }
        });
    };

    function generatePDF() {
        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('portrait', 'mm', 'a4');

        const companyName = "<?= Session::getCompanyName() ?>";

        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('WAREHOUSE REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(16);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        doc.setFontSize(10);
        doc.text(`Generated on: ${new Date().toLocaleDateString()}`, 14, 30);

        const startY = 35;
        const columns = [];

        if (col_name)
            columns.push({header: 'Warehouse Name', dataKey: 'GODOWN_NAME'});
        if (col_address)
            columns.push({header: 'Address', dataKey: 'ADDRESS'});
        if (col_contact_name)
            columns.push({header: 'Contact Person', dataKey: 'CONTACT_PERSON'});
        if (col_contact_no)
            columns.push({header: 'Contact No.', dataKey: 'CONTACT_NUMBER'});
        if (col_status)
            columns.push({header: 'Status', dataKey: 'IS_ACTIVE'});

        const rows = masterList.map((item, index) => {
            const row = {};
            if (col_name)
                row.GODOWN_NAME = item.GODOWN_NAME || '-';
            if (col_address)
                row.ADDRESS = item.ADDRESS || '-';
            if (col_contact_name)
                row.CONTACT_PERSON = item.CONTACT_PERSON || '-';
            if (col_contact_no)
                row.CONTACT_NUMBER = item.CONTACT_NUMBER || '-';
            if (col_status)
                row.IS_ACTIVE = parseInt(item.IS_ACTIVE) === 1 ? 'Active' : 'Inactive';
            return row;
        });

        // Calculate column widths based on content
        const columnStyles = {};
        if (col_address) {
            // Make address column wider
            const addressColIndex = columns.findIndex(col => col.dataKey === 'ADDRESS');
            if (addressColIndex !== -1) {
                columnStyles[addressColIndex] = {cellWidth: 'auto'};
            }
        }

        doc.autoTable({
            columns: columns,
            body: rows,
            startY: startY,
            styles: {
                fontSize: 8,
                lineWidth: 0.1,
                lineColor: [0, 0, 0],
                cellPadding: 2
            },
            theme: 'striped',
            headStyles: {
                fillColor: [45, 1, 96], // #2D0160
                textColor: 255,
                fontStyle: 'bold'
            },
            alternateRowStyles: {fillColor: [245, 245, 245]},
            columnStyles: columnStyles
        });

        // Add footer with total count
        const finalY = doc.lastAutoTable.finalY || startY;
        doc.setFontSize(10);
        doc.setFont('helvetica', 'bold');
        doc.text(`Total Warehouses: ${masterList.length}`, 14, finalY + 10);

        const fileName = `WAREHOUSE_REPORT_${new Date().toISOString().split('T')[0]}.pdf`;
        doc.save(fileName);
    }

    function exportTableToExcel() {
        const columns = [];
        if (col_name)
            columns.push('Warehouse Name');
        if (col_address)
            columns.push('Address');
        if (col_contact_name)
            columns.push('Contact Person');
        if (col_contact_no)
            columns.push('Contact No.');
        if (col_status)
            columns.push('Status');

        const rows = masterList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            if (col_name)
                row[columns[colIdx++]] = item.GODOWN_NAME || '-';
            if (col_address)
                row[columns[colIdx++]] = item.ADDRESS || '-';
            if (col_contact_name)
                row[columns[colIdx++]] = item.CONTACT_PERSON || '-';
            if (col_contact_no)
                row[columns[colIdx++]] = item.CONTACT_NUMBER || '-';
            if (col_status)
                row[columns[colIdx++]] = parseInt(item.IS_ACTIVE) === 1 ? 'Active' : 'Inactive';
            return row;
        });

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});

        // Set column widths
        const columnWidths = [];
        if (col_sl)
            columnWidths.push({wch: 8});
        if (col_name)
            columnWidths.push({wch: 25});
        if (col_address)
            columnWidths.push({wch: 35});
        if (col_contact_name)
            columnWidths.push({wch: 20});
        if (col_contact_no)
            columnWidths.push({wch: 15});
        if (col_status)
            columnWidths.push({wch: 10});

        worksheet['!cols'] = columnWidths;

        // Add summary row at the bottom
        const summaryRow = [];
        if (col_sl)
            summaryRow.push(`Total: ${masterList.length}`);
        if (col_name)
            summaryRow.push('');
        if (col_address)
            summaryRow.push('');
        if (col_contact_name)
            summaryRow.push('');
        if (col_contact_no)
            summaryRow.push('');
        if (col_status)
            summaryRow.push('');

        XLSX.utils.sheet_add_aoa(worksheet, [summaryRow], {origin: -1});

        // Style the header row (make it bold)
        const range = XLSX.utils.decode_range(worksheet['!ref']);
        for (let C = range.s.c; C <= range.e.c; ++C) {
            const address = XLSX.utils.encode_col(C) + "1";
            if (!worksheet[address])
                continue;
            if (!worksheet[address].s)
                worksheet[address].s = {};
            worksheet[address].s.font = {bold: true};
            worksheet[address].s.fill = {fgColor: {rgb: "2D0160"}};
        }

        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Warehouse Report");

        workbook.Props = {
            Title: "Warehouse Report",
            Subject: "Warehouse List",
            Author: "<?= Session::getCompanyName() ?>",
            CreatedDate: new Date()
        };

        const fileName = `WAREHOUSE_REPORT_${new Date().toISOString().split('T')[0]}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }
</script>