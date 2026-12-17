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

    .list-item-details { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
    .detail-row { display: flex; flex-direction: column; }
    .detail-label { font-size: 10px; color: #6c757d; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 4px; text-transform: uppercase; }
    .detail-value { font-size: 13px; font-weight: 600; color: #1a1a1a; }

    .status-badge { padding: 2px 8px; border-radius: 4px; font-size: 11px; }
    .status-badge.active { background: #e6f4ea; color: #1e7e34; }
    .status-badge.inactive { background: #fce8e8; color: #d93025; }

    /* Selectize Custom Styling to match screenshot */
    .selectize-control.single .selectize-input {
        border: 1px solid #dee2e6;
        border-radius: 4px;
        padding: 10px 12px;
        background: #fff;
        box-shadow: none !important;
    }

    .selectize-dropdown {
        border: 1px solid #dee2e6 !important;
        border-top: none !important;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05) !important;
        border-radius: 0 0 4px 4px !important;
    }

    .selectize-dropdown .option {
        padding: 10px 12px !important;
        font-size: 14px;
        color: #333;
    }

    .selectize-dropdown .active {
        background-color: #f8f9fa !important;
        color: #2D0160 !important; /* Your theme color */
    }

    .form-label {
        font-size: 14px;
        font-weight: 500;
        color: #333;
        margin-bottom: 8px;
    }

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
                    <h4>Sub Category</h4>
                </div>
                <ul class="table-top-head d-flex list-unstyled mb-0">
                    <li>
                        <a href="javascript:void(0);" onclick="generatePDF()"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                    </li>
                    <li>
                        <a href="javascript:void(0);" onclick="exportTableToExcel()"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                    </li>
                    <li class="layout-hide-box">
                        <a href="javascript:void(0);" class="layout-box"><i data-feather="layout" style="color:#6c757d"></i></a>
                        <form id="table_columns">
                            <div class="layout-drop-item card">
                                <div class="drop-item-head"><h5>Manage Columns</h5></div>
                                <ul id="sortable-columns">
                                    <?php
                                    $columns = ["Sub Category", "Image", "Under", "Supply", "Maintain", "Status", "Action"];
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
                        <a id="add_category_btn" style="cursor: pointer; background: #2D0160; color: #fff;"><i class="ti ti-plus"></i></a></li>
                </ul>
            </div>
        </div>

        <div class="card-header">
            <div class="row g-2">
                <div class="col-12 mb-2"><input type="text" class="form-control" id="search" placeholder="Search by name..."></div>
                <div class="col-6">
                    <select class="form-control" id="CATEGORY_FILTER">
                        <option value="">All Category</option>
                    </select>
                </div>
                <div class="col-6">
                    <select class="form-control" id="STATUS_FILTER">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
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

<form id="category_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_category_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Sub Category</h3>
                <p class="text-light">Manage your sub categories</p>
            </div>
            <a href="javascript:void(0);" class="text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="mb-3">
                <label class="form-label">Category Name <span class="text-danger">*</span></label>
                <select name="P_ID" id="P_ID" class="form-control"></select>
                <input type="hidden" name="P_NAME" id="P_NAME">
            </div>
            <div class="mb-3">
                <label class="form-label">Sub Category Name<span class="text-danger ms-1">*</span></label>
                <input type="text" class="form-control" name="NAME" id="NAME">
            </div>
            <div class="mb-3">
                <label class="form-label">Category Code</label>
                <input type="text" class="form-control" name="CODE" id="CODE">
            </div>
            <div class="mb-3">
                <label class="form-label">Supply Type<span class="text-danger ms-1">*</span></label>
                <select class="form-control" name="SUPPLY_TYPE" id="SUPPLY_TYPE">
                    <option value="GOODS">GOODS</option>
                    <option value="SERVICES">SERVICES</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Maintain Stock<span class="text-danger ms-1">*</span></label>
                <select class="form-control" name="MAINTAIN_STOCK" id="MAINTAIN_STOCK">
                    <option value="YES" selected>Yes</option>
                    <option value="NO">No</option>
                </select>
            </div>
        </div>
        <input type="hidden" name="ID" id="ID" value="0"/>
        <input type="hidden" name="TYPE" id="TYPE" value="SUB CATEGORY"/>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6"><button type="button" data-bs-dismiss="offcanvas" class="btn btn-light w-100">Close</button></div>
                <div class="col-6"><button type="submit" id="submitbutton" class="btn btn-primary w-100">Submit</button></div>
            </div>
        </div>
    </div>
</form>

<div class="sidebar-themesettings offcanvas offcanvas-end" id="upload_image_offcanvas">
    <div class="offcanvas-header d-flex align-items-center justify-content-between" style="background: #1a233a;">
        <div>
            <h3 class="mb-1 text-white" style="font-size: 18px;">Upload Image</h3>
            <p class="text-light" style="font-size: 13px; margin:0;">Update visual representation.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close text-white d-flex align-items-center justify-content-center" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
    <div class="offcanvas-body">
        <label class="form-label" style="font-weight: 600;">Upload Image</label>
        <div class="upload-box">
            <input type="file" name="image_link" id="fileupload" onchange="loadFile(event)" style="display: none;">
            <label for="fileupload" style="cursor: pointer; width: 100%; margin: 0;">
                <img src="/assets/img/download-img.png" class="cloud-icon" alt="Upload">
                <h4>Drag and drop a <span>file to upload</span></h4>
            </label>
        </div>
        <div class="preview-container">
            <button type="button" class="remove-img-btn" onclick="resetPreview()"><i class="ti ti-x"></i></button>
            <div class="text-center">
                <img id="image_pre" src="/assets/img/products/phone-add-2.png" alt="preview">
            </div>
        </div>
    </div>
    <input type="hidden" name="ID" id="IMAGE_ID" value="0"/>
    <div class="p-3 border-top">
        <div class="row gx-2">
            <div class="col-6"><button type="button" class="btn btn-light w-100" onclick="resetPreview()"><i class="ti ti-rotate-clockwise-2 me-1"></i>Reset</button></div>
            <div class="col-6"><button type="button" id="imagesubmitbutton" class="btn btn-primary btn-update-img w-100">Update Image</button></div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let selectizeCategorylist;
    let masterList = [];
    let categoryMasterList = [];
    let currentStatus = 1;
    let config = <?php echo json_encode($report_config); ?>;

    let col_name = config === null ? 1 : parseInt(config[0]);
    let col_image = config === null ? 1 : parseInt(config[1]);
    let col_under = config === null ? 1 : parseInt(config[2]);
    let col_supply_name = config === null ? 1 : parseInt(config[3]);
    let col_maintain = config === null ? 1 : parseInt(config[4]);
    let col_status = config === null ? 1 : parseInt(config[5]);
    let col_action = config === null ? 1 : parseInt(config[6]);

    $(document).ready(() => {
        $('#P_ID').selectize({
            create: false,
            sortField: 'text',
            placeholder: 'Select category',
            onDropdownOpen: function ($dropdown) {
                $dropdown.hide().fadeIn(150);
            }
        });

        selectizeCategorylist = $('#P_ID')[0].selectize;

        setupFormKeyEvents("#category_form", "#submitbutton");
        load_category_list();
        load_data();
        add_category_btn_click();
        submit_category_form();
        setup_status_filter();
        update_image_init();

        $("#search, #CATEGORY_FILTER").on("change keyup", updateDataTable);

        save_dataset_column();
        changetabledata();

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
            // Focus selectize input or fallback
            const focusEl = $("#P_ID-selectized");
            if (focusEl.length > 0) {
                focusEl.focus();
            } else {
                $(this).find('input:visible, select:visible, textarea:visible').first().focus();
            }
        });
    });

    const load_data = () => {
        $.ajax({
            url: "/api/inventory/sub_category_list",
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
                populateFilterDropdowns();
            }
        });
    };

    const updateDataTable = () => {
        const mobileList = $('#mobile-list-container').empty();
        const searchTerm = $("#search").val().toLowerCase();
        const categoryFilter = $("#CATEGORY_FILTER").val();

        const filteredList = masterList.filter(item => {
            const matchesStatus = parseInt(item.IS_ACTIVE) == currentStatus;
            const matchesSearch = item.NAME.toLowerCase().includes(searchTerm);
            const matchesCategory = categoryFilter === "" || item.P_NAME === categoryFilter;
            return matchesStatus && matchesSearch && matchesCategory;
        });

        if (filteredList.length === 0) {
            mobileList.html('<div class="empty-state"><h5>No Results Found</h5></div>');
            return;
        }

        filteredList.forEach((rowData, i) => {
            let isActive = parseInt(rowData.IS_ACTIVE) === 1;
            let statusClass = isActive ? 'active' : 'inactive';
            let statusText = isActive ? 'Active' : 'Inactive';
            let imgSrc = (rowData.IMAGE && rowData.IMAGE !== "") ? rowData.IMAGE : "/assets/img/users/user-08.jpg";

            let statusAction = isActive
                    ? `<li><a href="javascript:void(0);" class="dropdown-item" onclick="deactivate_item(${rowData.ID})"><img src="/assets/img/icons/delete1.svg" class="me-2">Deactivate</a></li>`
                    : `<li><a href="javascript:void(0);" class="dropdown-item" onclick="activate_item(${rowData.ID})"><i class="ti ti-check me-2"></i>Activate</a></li>`;

            let listItem = `
                <li class="mobile-list-item">
                    <div class="list-item-header">
                        <div class="invoice-number">${col_name ? rowData.NAME : ''}</div>
                        ${col_action ? `
                            <div class="list-item-actions dropdown">
                                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown"><i class="fa fa-ellipsis-v"></i></a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_category_btn_click(${rowData.ID})"><img src="/assets/img/icons/edit.svg" class="me-2">Edit</a></li>
                                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_item_image(${rowData.ID})"><i class="ti ti-photo me-2"></i>Update Image</a></li>
                                    ${statusAction}
                                </ul>
                            </div>` : ''}
                    </div>
                    ${col_under ? `<div style="margin-bottom: 10px; font-size: 13px;"><i class="ti ti-folder me-1"></i>Under: ${rowData.P_NAME || 'Primary'}</div>` : ''}
                    <div class="list-item-details">
                        ${col_image ? `
                        <div class="detail-row">
                            <span class="detail-label">Photo</span>
                            <div onclick="update_item_image(${rowData.ID})" style="cursor:pointer;">
                                <img src="${imgSrc}" style="width:32px; height:32px; border-radius:4px; object-fit:cover; border:1px solid #dee2e6;">
                            </div>
                        </div>` : ''}
                        ${col_supply_name ? `<div class="detail-row"><span class="detail-label">Supply</span><span class="detail-value">${rowData.SUPPLY_TYPE || '-'}</span></div>` : ''}
                        ${col_maintain ? `<div class="detail-row"><span class="detail-label">Stock</span><span class="detail-value">${parseInt(rowData.MAINTAIN_STOCK) || rowData.MAINTAIN_STOCK === 'YES' ? 'Yes' : 'No'}</span></div>` : ''}
                        ${col_status ? `<div class="detail-row"><span class="detail-label">Status</span><span class="detail-value"><span class="status-badge ${statusClass}">${statusText}</span></span></div>` : ''}
                    </div>
                </li>`;
            mobileList.append(listItem);
        });
    };

    // --- IMAGE UPLOAD LOGIC ---
    const update_item_image = (id) => {
        let item = masterList.find(i => parseInt(i.ID) === parseInt(id));
        if (item) {
            $("#IMAGE_ID").val(item.ID);
            document.getElementById('image_pre').src = (item.IMAGE && item.IMAGE !== "") ? item.IMAGE : "/assets/img/products/phone-add-2.png";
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
        $("#imagesubmitbutton").on("click", function (e) {
            e.preventDefault();
            let image = $('#image_pre').attr('src');
            let id = $("#IMAGE_ID").val();

            if (image.includes('phone-add-2.png')) {
                toastr.warning("Please upload an image first.");
                return;
            }

            $(this).prop('disabled', true).text("Processing...");
            $.ajax({
                url: '/api/inventory/category_image',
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
                complete: () => $(this).prop('disabled', false).text("Update Image")
            });
        });
    };

    function populateFilterDropdowns() {
        const selectedCategory = $("#CATEGORY_FILTER").val();
        $("#CATEGORY_FILTER").find("option:gt(0)").remove();
        const category = new Set();
        masterList.forEach(item => {
            if (item.P_NAME)
                category.add(item.P_NAME);
        });
        const sortedCategory = [...category].sort();
        sortedCategory.forEach(category => {
            $("#CATEGORY_FILTER").append(`<option value="${category}">${category}</option>`);
        });
        $("#CATEGORY_FILTER").val(selectedCategory);
    }

    const submit_category_form = () => {
        // Use a standard submit event on the form instead of a click on the button
        $("#category_form").on("submit", function (e) {
            e.preventDefault();

            // Validation
            if (checkIsEmpty("#P_ID")) {
                toastr.error("Category name field is required!");
                return;
            }
            if (checkIsEmpty("#NAME")) {
                toastr.error("Sub category name field is required!");
                return;
            }

            const $btn = $("#submitbutton");
            $btn.prop("disabled", true).text("Saving...");

            $.ajax({
                url: "/api/inventory/category_form_submit",
                type: "POST",
                data: $(this).serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': '<?= Session::getUserId() ?>',
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success("Sub-category saved successfully");

                        $("#category_form")[0].reset();
                        $("#ID").val('0');
                        if (selectizeCategorylist)
                            selectizeCategorylist.clear();

                        bootstrap.Offcanvas.getInstance(document.getElementById('create_update_category_offcanvas')).hide();

                        load_data();
                    } else {
                        toastr.error(json.MESSAGE || "Failed to save data");
                    }
                },
                error: () => {
                    toastr.error("Server connection error");
                },
                complete: () => {
                    $btn.prop("disabled", false).text("Submit");
                }
            });
        });
    };

    const load_category_list = () => {
        $.ajax({
            url: "/api/inventory/category_list",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getUserId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                categoryMasterList = parseInt(json.SUCCESS) > 0 ? json.RS : [];
                updateCatgeoryOption();
            }
        });
    };

    const updateCatgeoryOption = () => {
        selectizeCategorylist.clearOptions();
        categoryMasterList.forEach(item => {
            if (item.IS_ACTIVE > 0) {
                selectizeCategorylist.addOption({value: item.ID, text: item.NAME});
            }
        });
    };

    const add_category_btn_click = () => {
        $(document).on("click", "#add_category_btn", () => {
            $("#category_form")[0].reset();
            $("#ID").val('0');
            selectizeCategorylist.clear();
            $(".offcanvas-header h3").text("Create Sub Category");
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
            $("#ID").val(category.ID);
            $(".offcanvas-header h3").text("Update Sub Category");
            $("#create_update_category_offcanvas").offcanvas('show');
        }
    };

    const setup_status_filter = () => {
        $("#STATUS_FILTER").on("change", function () {
            currentStatus = $(this).val();
            updateDataTable();
        });
    };

    const deactivate_item = (id) => {
        Swal.fire({
            title: "Deactivate?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes",
            buttonsStyling: false,
            customClass: {confirmButton: "btn btn-primary", cancelButton: "btn btn-danger ms-2"}
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/inventory/deactivate_category/" + id,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': '<?= Session::getUserId() ?>',
                        'channel': 'WEB',
                        'request-on': Date.now(),
                        'contentType': 'application/json'
                    },
                    success: (resp) => {
                        if (JSON.parse(resp).SUCCESS > 0) {
                            Swal.fire("Done", "", "success");
                            load_data();
                        }
                    }
                });
            }
        });
    };

    const activate_item = (id) => {
        $.ajax({
            url: "/api/inventory/activate_category/" + id,
            type: 'GET',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getUserId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                if (JSON.parse(resp).SUCCESS > 0) {
                    load_data();
                }
            }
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
                url: "/api/tbl_config/setdata/SUB_CATEGORY_LIST",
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
                    let resp = JSON.parse(data);
                    console.log(resp);
                }

            });
        });
    };

    const changetabledata = () => {
        $(document).on("change", ".check", function (e) {
            console.log("clicked");
            var getId = $(this).attr('id');
            if ($(this).prop('checked')) {
                $("#" + getId).val("1");
            } else {
                $("#" + getId).val("0");
            }
        });
    };

    function generatePDF() {
        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('portrait', 'mm', 'a4');

        const companyName = "<?= Session::getCompanyName() ?>";

        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('SUB CATEGORY REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(12);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 22, {align: 'center'});

        const startY = 30;
        const columns = [];

        // Map column visibility to PDF headers
        if (col_name)
            columns.push({header: 'Sub Category Name', dataKey: 'NAME'});
        if (col_under)
            columns.push({header: 'Under Category', dataKey: 'P_NAME'});
        if (col_supply_name)
            columns.push({header: 'Supply Type', dataKey: 'SUPPLY_TYPE'});
        if (col_maintain)
            columns.push({header: 'Maintain Stock', dataKey: 'MAINTAIN_STOCK'});
        if (col_status)
            columns.push({header: 'Status', dataKey: 'STATUS'});

        const rows = masterList.map((item, index) => {
            const row = {};
            if (col_name)
                row.NAME = item.NAME;
            if (col_under)
                row.P_NAME = item.P_NAME || 'Primary';
            if (col_supply_name)
                row.SUPPLY_TYPE = item.SUPPLY_TYPE || '-';
            if (col_maintain)
                row.MAINTAIN_STOCK = item.MAINTAIN_STOCK === 'YES' || parseInt(item.MAINTAIN_STOCK) ? 'Yes' : 'No';
            if (col_status)
                row.STATUS = parseInt(item.IS_ACTIVE) === 1 ? 'Active' : 'Inactive';
            return row;
        });

        doc.autoTable({
            columns: columns,
            body: rows,
            startY: startY,
            styles: {fontSize: 9, cellPadding: 3},
            headStyles: {fillColor: [45, 1, 96], textColor: 255}, // Matches your #2D0160 theme
            margin: {top: 30}
        });

        const fileName = `SUB_CATEGORY_REPORT_${new Date().toISOString().slice(0, 10)}.pdf`;
        doc.save(fileName);
    }

    function exportTableToExcel() {
        const columns = [];

        // Define headers based on visibility
        if (col_sl)
            columns.push('SL NO');
        if (col_name)
            columns.push('Sub Category Name');
        if (col_under)
            columns.push('Under Category');
        if (col_supply_name)
            columns.push('Supply Type');
        if (col_maintain)
            columns.push('Maintain Stock');
        if (col_status)
            columns.push('Status');

        const rows = masterList.map((item, index) => {
            let row = [];
            if (col_sl)
                row.push(index + 1);
            if (col_name)
                row.push(item.NAME);
            if (col_under)
                row.push(item.P_NAME || 'Primary');
            if (col_supply_name)
                row.push(item.SUPPLY_TYPE || '-');
            if (col_maintain)
                row.push(item.MAINTAIN_STOCK === 'YES' || parseInt(item.MAINTAIN_STOCK) ? 'Yes' : 'No');
            if (col_status)
                row.push(parseInt(item.IS_ACTIVE) === 1 ? 'Active' : 'Inactive');
            return row;
        });

        // Create worksheet with the headers and data
        const worksheetData = [columns, ...rows];
        const worksheet = XLSX.utils.aoa_to_sheet(worksheetData);
        const workbook = XLSX.utils.book_new();

        XLSX.utils.book_append_sheet(workbook, worksheet, "Sub Categories");

        const fileName = `SUB_CATEGORY_REPORT_${new Date().toISOString().slice(0, 10)}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }
</script>