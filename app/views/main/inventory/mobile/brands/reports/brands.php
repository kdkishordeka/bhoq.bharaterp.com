<?php
$plases = $data["plases"];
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

    .empty-state { text-align: center; padding: 48px 24px; color: #6c757d; }

    /* --- NEW IMAGE UPLOAD STYLING (MATCHING SCREENSHOT) --- */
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
                    <h4>Brands</h4>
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
                                    $columns = ["Brand Name", "Logo", "Country", "Status", "Action"];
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
                    <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Add Brand" id="add_brand_btn" style="cursor: pointer; background: #2D0160; color: #fff;"><i class="ti ti-plus"></i></a></li>
                </ul>
            </div>
        </div>

        <div class="card-header">
            <div class="row g-2">
                <div class="col-12 mb-2"><input type="text" class="form-control" id="search_filter" placeholder="Search by name..."></div>
                <div class="col-12 mb-2">
                    <select class="form-control" id="STATUS_FILTER">
                        <option value="1">ACTIVE</option>
                        <option value="0">INACTIVE</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="mobile-list-view">
                <ul id="mobile-list-container" class="p-0"></ul>
            </div>
        </div>
    </div>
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
                <label class="form-label">Brand Name<span class="text-danger ms-1">*</span></label>
                <input type="text" class="form-control" name="BRAND_NAME" id="BRAND_NAME">
            </div>
            <div class="mb-3">
                <label class="form-label">Description</label>
                <input type="text" class="form-control" name="DESCRIPTION" id="DESCRIPTION">
            </div>
            <div class="mb-3">
                <label class="form-label">Country of Origin</label>
                <select class="form-control" name="COUNTRY_OF_ORIGIN" id="COUNTRY_OF_ORIGIN">
                    <option value="" disabled selected>Select Country Name</option>
                    <?php foreach ($plases as $plase) { ?>
                        <option value="<?= $plase["PLACE_NAME"] ?>" ><?= $plase["PLACE_NAME"] ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>
        <input type="hidden" name="ID" id="ID" value="0"/>
        <div class="p-3 pt-0">
            <div class="d-flex gap-2">
                <button type="button" id="resetbutton" class="btn btn-light w-100"><i class="ti ti-restore me-1"></i>Reset</button>
                <button type="submit" id="submitbutton" class="btn btn-primary w-100"><i class="ti ti-check me-1"></i>Submit</button>
            </div>
        </div>
    </div>
</form>

<div class="sidebar-themesettings offcanvas offcanvas-end" id="upload_image_offcanvas">
    <div class="offcanvas-header d-flex align-items-center justify-content-between" style="background: #1a233a;">
        <div>
            <h3 class="mb-1 text-white" style="font-size: 18px;">Upload Image</h3>
            <p class="text-light" style="font-size: 13px; margin:0;">Add new categories or modify existing ones easily.</p>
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
            <div class="col-6">
                <button type="button" class="btn btn-light w-100" onclick="resetPreview()">
                    <i class="ti ti-rotate-clockwise-2 me-1"></i>Reset
                </button>
            </div>
            <div class="col-6">
                <button type="button" id="imagesubmitbutton" class="btn btn-primary btn-update-img w-100">
                    Update Image
                </button>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];
    let currentStatus = 1;
    let searchTerm = "";

    let config = <?php echo json_encode($report_config); ?>;

    let col_name = config === null ? 1 : parseInt(config[0]);
    let col_image = config === null ? 1 : parseInt(config[1]);
    let col_country = config === null ? 1 : parseInt(config[2]);
    let col_status = config === null ? 1 : parseInt(config[3]);
    let col_action = config === null ? 1 : parseInt(config[4]);

    $(document).ready(() => {
        setupFormKeyEvents("#brand_form", "#submitbutton");
        load_data();
        add_btn_click();
        submit_brand_form();
        setup_status_filter();
        update_image_init();
        save_dataset_column();
        changetabledata();

        $("#search_filter").on("keyup", function () {
            searchTerm = $(this).val().toLowerCase();
            updateDataTable();
        });

        $("#resetbutton").click(function () {
            $("#brand_form")[0].reset();
            $("#ID").val('0');
        });

        // Robust focus logic for Create/Update Brand Offcanvas
        $("#create_update_offcanvas").on('shown.bs.offcanvas', function () {
            const focusEl = $("#BRAND_NAME");
            if (focusEl.length > 0) {
                focusEl.focus();
            } else {
                $(this).find('input:visible, select:visible, textarea:visible').first().focus();
            }
        });
    });

    const load_data = () => {
        $.ajax({
            url: "/api/inventory/brand_list",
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
        const filteredList = masterList.filter(item => {
            const matchesStatus = parseInt(item.IS_ACTIVE) === parseInt(currentStatus);
            const matchesSearch = item.BRAND_NAME.toLowerCase().includes(searchTerm);
            return matchesStatus && matchesSearch;
        });

        if (filteredList.length === 0) {
            mobileList.html('<div class="empty-state"><h5>No Brands Found</h5></div>');
            return;
        }

        filteredList.forEach((rowData, i) => {
            let statusClass = parseInt(rowData.IS_ACTIVE) === 1 ? 'active' : 'inactive';
            let statusText = parseInt(rowData.IS_ACTIVE) === 1 ? 'Active' : 'Inactive';
            let imgSrc = (rowData.IMAGE && rowData.IMAGE !== "") ? rowData.IMAGE : "/assets/img/users/user-08.jpg";

            let listItem = `
                <li class="mobile-list-item">
                    <div class="list-item-header">
                        <div class="invoice-number">${col_name ? rowData.BRAND_NAME : ''}</div>
                        ${col_action ? `
                            <div class="list-item-actions dropdown">
                                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown"><i class="fa fa-ellipsis-v"></i></a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_btn_click(${rowData.ID})"><img src="/assets/img/icons/edit.svg" class="me-2" style="width:14px;">Edit Brand</a></li>
                                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_item_image(${rowData.ID})"><i class="ti ti-photo me-2"></i>Update Logo</a></li>
                                    <li>
                                        ${parseInt(rowData.IS_ACTIVE) === 1 ?
                    `<a href="javascript:void(0);" class="dropdown-item" onclick="deactivate_item(${rowData.ID})"><img src="/assets/img/icons/delete1.svg" class="me-2" style="width:14px;">Deactivate</a>` :
                    `<a href="javascript:void(0);" class="dropdown-item" onclick="activate_item(${rowData.ID})"><i class="ti ti-check me-2"></i>Activate</a>`
                    }
                                    </li>
                                </ul>
                            </div>` : ''}
                    </div>
                    <div class="list-item-details">
                        ${col_image ? `
                        <div class="detail-row">
                            <span class="detail-label">Logo</span>
                            <div onclick="update_item_image(${rowData.ID})" style="cursor:pointer;">
                                <img src="${imgSrc}" style="width:32px; height:32px; border-radius:4px; object-fit:cover; border:1px solid #dee2e6;">
                            </div>
                        </div>` : ''}
                        ${col_country ? `<div class="detail-row"><span class="detail-label">Country</span><span class="detail-value">${rowData.COUNTRY_OF_ORIGIN || '-'}</span></div>` : ''}
                        ${col_status ? `<div class="detail-row"><span class="detail-label">Status</span><span class="detail-value"><span class="status-badge ${statusClass}">${statusText}</span></span></div>` : ''}
                    </div>
                </li>`;
            mobileList.append(listItem);
        });
    }

    const update_item_image = (id) => {
        let brand = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (brand) {
            $("#IMAGE_ID").val(brand.ID);
            var output = document.getElementById('image_pre');
            output.src = (brand.IMAGE && brand.IMAGE !== "") ? brand.IMAGE : "/assets/img/products/phone-add-2.png";
            $("#upload_image_offcanvas").offcanvas('show');
        }
    };

    var loadFile = function (event) {
        var reader = new FileReader();
        reader.onload = function () {
            document.getElementById('image_pre').src = reader.result;
        };
        if (event.target.files[0])
            reader.readAsDataURL(event.target.files[0]);
    };

    const resetPreview = () => {
        document.getElementById('fileupload').value = "";
        document.getElementById('image_pre').src = "/assets/img/products/phone-add-2.png";
    };

    const update_image_init = () => {
        $("#imagesubmitbutton").off("click").on("click", function (e) {
            e.preventDefault();
            let image = $('#image_pre').attr('src');
            let id = $("#IMAGE_ID").val();

            if (image.includes('phone-add-2.png')) {
                toastr.warning("Please upload an image first.");
                return;
            }

            $(this).prop('disabled', true).text("Uploading...");

            $.ajax({
                url: '/api/inventory/brand_image',
                type: "POST",
                data: {
                    IMAGE: image, // Key matches PHP requirement
                    ID: id
                },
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
                        toastr.success("Logo updated successfully!");
                        $("#upload_image_offcanvas").offcanvas('hide');
                        load_data();
                    } else {
                        toastr.error(json.MASSAGE || "Format Error");
                    }
                },
                error: () => toastr.error("Connection failed"),
                complete: () => $(this).prop('disabled', false).text("Update Logo")
            });
        });
    };

    /* --- Brand Form Logic --- */

    const submit_brand_form = () => {
        $(document).on("submit", "#brand_form", (e) => {
            e.preventDefault();

            if (checkIsEmpty("#BRAND_NAME")) {
                toastr.error("Brand name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }

            $("#submitbutton").prop("disabled", true).text("Submitting...");
            $.ajax({
                url: "/api/inventory/submit_brand_form",
                type: "POST",
                data: $("#brand_form").serialize(),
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
                        toastr.success("Brand saved!");
                        $("#create_update_offcanvas").offcanvas('hide');
                        load_data();
                    }
                },
                complete: () => $("#submitbutton").prop("disabled", false).text("Submit")
            });
        });
    };

    const add_btn_click = () => {
        $("#add_brand_btn").click(() => {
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

    const setup_status_filter = () => {
        $("#STATUS_FILTER").on("change", function () {
            currentStatus = $(this).val();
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

    function generatePDF() {
        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('portrait', 'mm', 'a4');
        const companyName = "<?= Session::getCompanyName() ?>";
        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('BRAND REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});
        doc.setFontSize(12);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 22, {align: 'center'});
        const columns = [];
        if (col_name)
            columns.push({header: 'Brand Name', dataKey: 'BRAND_NAME'});
        if (col_country)
            columns.push({header: 'Country', dataKey: 'COUNTRY_OF_ORIGIN'});
        if (col_status)
            columns.push({header: 'Status', dataKey: 'STATUS'});
        const rows = masterList.map((item, index) => {
            const row = {};
            if (col_name)
                row.BRAND_NAME = item.BRAND_NAME;
            if (col_country)
                row.COUNTRY_OF_ORIGIN = item.COUNTRY_OF_ORIGIN || '-';
            if (col_status)
                row.STATUS = parseInt(item.IS_ACTIVE) === 1 ? 'Active' : 'Inactive';
            return row;
        });
        doc.autoTable({
            columns: columns, body: rows, startY: 30,
            styles: {fontSize: 9, cellPadding: 3},
            headStyles: {fillColor: [45, 1, 96], textColor: 255},
            margin: {top: 30}
        });
        doc.save(`BRAND_REPORT_${new Date().toISOString().slice(0, 10)}.pdf`);
    }

    function exportTableToExcel() {
        const columns = [];
        if (col_name)
            columns.push('Brand Name');
        if (col_country)
            columns.push('Country');
        if (col_status)
            columns.push('Status');
        const rows = masterList.map((item, index) => {
            let row = [];
            if (col_name)
                row.push(item.BRAND_NAME);
            if (col_country)
                row.push(item.COUNTRY_OF_ORIGIN || '-');
            if (col_status)
                row.push(parseInt(item.IS_ACTIVE) === 1 ? 'Active' : 'Inactive');
            return row;
        });
        const worksheet = XLSX.utils.aoa_to_sheet([columns, ...rows]);
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Brands");
        XLSX.writeFile(workbook, `BRAND_REPORT_${new Date().toISOString().slice(0, 10)}.xlsx`);
    }
</script>