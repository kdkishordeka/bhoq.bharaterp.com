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

    /* Summary List Grid */
    .summary-list {
        list-style: none; padding: 0; margin: 0;
        display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;
    }

    .summary-item {
        padding: 10px; text-align: center; transition: all 0.2s; min-height: 60px;
        display: flex; background: #2D0160; flex-direction: column;
        justify-content: center; align-items: center; border-radius: 8px;
    }
    .summary-item h3 { font-size: 16px; font-weight: 700; margin: 0 0 6px 0; color: #fff; line-height: 1; }
    .summary-item p { font-size: 10px; margin: 0; color: rgba(255,255,255,0.95); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }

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

    /* Empty State */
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
                    <h4>Colors</h4>
                </div>
                <ul class="table-top-head d-flex list-unstyled mb-0">
                    <li>
                        <a data-bs-toggle="tooltip" title="Pdf" href="javascript:void(0);" onclick="generatePDF()"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                    </li>
                    <li>
                        <a data-bs-toggle="tooltip" title="Excel" href="javascript:void(0);" onclick="exportTableToExcel()"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                    </li>
                    <li class="layout-hide-box">
                        <a href="javascript:void(0);" class="layout-box"><i data-feather="layout" style="color:#6c757d"></i></a>
                        <form id="table_columns">
                            <div class="layout-drop-item card">
                                <div class="drop-item-head"><h5>Manage Columns</h5></div>
                                <ul id="sortable-columns">
                                    <?php
                                    $columns = [
                                        "Color Name", "Status", "Action"
                                    ];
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
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Add Color" id="add_color_btn" style="cursor: pointer; background: #2D0160; color: #fff;"><i class="ti ti-plus"></i></a>
                    </li>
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

<form id="color_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Color</h3>
                <p class="text-light">Add new colors or modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>

        <div class="themecard-body offcanvas-body">
            <div class="mb-3">
                <label class="form-label">Color Name<span class="text-danger ms-1">*</span></label>
                <input type="text" class="form-control"  name="TYPE_NAME" id="TYPE_NAME" >
            </div>
        </div>

        <input type="hidden" name="ID" id="ID" value="0"/>
        <input type="hidden" name="TYPE_GROUP" id="TYPE_GROUP" value="COLOR_LIST"/>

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
    let filteredList = [];
    let currentStatus = 1;

    // Column visibility configurations matching your HTML columns
    let config = <?php echo json_encode($report_config); ?>;
    let col_color_name = config === null ? 1 : parseInt(config[0]);
    let col_status = config === null ? 1 : parseInt(config[1]);
    let col_action = config === null ? 1 : parseInt(config[2]);

    $(document).ready(() => {
        // Map to the actual Add button in the HTML
        $(document).on("click", "#add_color_btn", () => {
            $("#color_form")[0].reset();
            $("#ID").val('0');
            $("#create_update_offcanvas").offcanvas("show");
        });

        $("#create_update_offcanvas").on('shown.bs.offcanvas', () => {
            $("#TYPE_NAME").focus();
        });

        setup_filters();
        submit_color_form();
        load_color_list();
        save_dataset_column();
        changetabledata();
    });

    const setup_filters = () => {
        $("#STATUS_FILTER").on("change", function () {
            currentStatus = parseInt($(this).val());
            apply_filters();
        });

        $("#search").on("input", function () {
            apply_filters();
        });
    };

    const apply_filters = () => {
        let searchTerm = $("#search").val().toLowerCase().trim();

        filteredList = masterList.filter(item => {
            let matchesStatus = parseInt(item.IS_ACTIVE) === currentStatus;
            let matchesSearch = item.TYPE_NAME && item.TYPE_NAME.toLowerCase().includes(searchTerm);
            return matchesStatus && matchesSearch;
        });

        updateDataTable();
    };

    const submit_color_form = () => {
        $(document).on("click", "#submitbutton", (e) => {
            e.preventDefault();

            if ($("#TYPE_NAME").val().trim() === "") {
                toastr.error("Color name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }

            $("#submitbutton").prop("disabled", true);

            $.ajax({
                url: "/api/inventory/submit_color_form",
                type: "POST",
                data: $("#color_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': '<?= Session::getAppUserId() ?>',
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        $("#color_form")[0].reset();
                        $("#create_update_offcanvas").offcanvas('hide');
                        toastr.success("Color submitted successfully!", "Success", {closeButton: true, tapToDismiss: false});
                        load_color_list();
                    } else {
                        toastr.error("Failed to submit color form.", "Error", {closeButton: true, tapToDismiss: false});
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

    const load_color_list = () => {
        $.ajax({
            url: "/api/inventory/load_color_list",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getAppUserId() ?>',
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);
                masterList = success > 0 ? json.RS : [];
                apply_filters();
            }
        });
    };

    const updateDataTable = () => {
        const mobileList = $('#mobile-list-container');
        mobileList.empty();

        if (filteredList.length === 0) {
            mobileList.html(`
                <div class="empty-state">
                    <i class="ti ti-palette" style="font-size: 24px;"></i>
                    <h5>No Records Found</h5>
                    <p>Start by adding your first color</p>
                </div>
            `);
            return;
        }

        filteredList.forEach((rowData, index) => {
            let dropdownId = `dropdownMenu${rowData.ID}`;
            let isActive = parseInt(rowData.IS_ACTIVE) === 1;
            let statusClass = isActive ? 'active' : 'inactive';
            let statusText = isActive ? 'Active' : 'Inactive';

            // All data columns are now aligned in a single horizontal flex row
            let listItem = `
                <li class="mobile-list-item" data-id="${rowData.ID}">
                    <div class="d-flex align-items-center w-100" style="gap: 15px;">
                        

                        ${col_color_name ? `
                        <div style="flex-grow: 1; min-width: 0;">
                            <div class="invoice-number text-truncate" title="${rowData.TYPE_NAME}">
                                ${rowData.TYPE_NAME}
                            </div>
                        </div>` : ''}

                        ${col_status ? `
                        <div style="flex-shrink: 0;">
                            <span class="status-badge ${statusClass}">${statusText}</span>
                        </div>` : ''}

                        ${col_action ? `
                        <div style="flex-shrink: 0;">
                            <div class="list-item-actions dropdown">
                                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="ti ti-dots-vertical" style="font-size: 18px; color: #6c757d;"></i>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end" id="${dropdownId}">
                                    <li>
                                        <a href="javascript:void(0);" class="dropdown-item" onclick="update_btn_click(${rowData.ID})">
                                            <img src="/assets/img/icons/edit.svg" class="me-2" alt="img" style="width:14px;">Edit
                                        </a>
                                    </li>                                
                                    <li>
                                        ${isActive ?
                    `<a href="javascript:void(0);" class="dropdown-item text-danger" onclick="deactivate_item(${rowData.ID})">
                                                <img src="/assets/img/icons/delete1.svg" class="me-2" alt="img" style="width:14px;">Deactivate
                                            </a>` :
                    `<a href="javascript:void(0);" class="dropdown-item text-success" onclick="activate_item(${rowData.ID})">
                                                <i class="ti ti-check me-2"></i>Activate
                                            </a>`
                    }
                                    </li>                                
                                </ul>
                            </div>
                        </div>` : ''}
                        
                    </div>
                </li>
            `;
            mobileList.append(listItem);
        });
    };

    const update_btn_click = (id) => {
        let data = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (data) {
            $("#TYPE_NAME").val(data.TYPE_NAME);
            $("#ID").val(data.ID);
            $("#create_update_offcanvas").offcanvas('show');
        }
    };

    const deactivate_item = (id) => {
        Swal.fire({
            title: "Deactivate Color?",
            text: "This will mark the color as inactive.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes, deactivate!",
            customClass: {confirmButton: "btn btn-primary", cancelButton: "btn btn-danger ml-1"},
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/inventory/deactivate_color/" + id,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': '<?= Session::getAppUserId() ?>',
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    success: (resp) => {
                        if (JSON.parse(resp).SUCCESS > 0) {
                            Swal.fire("Deactivated!", "", "success");
                            load_color_list();
                        }
                    }
                });
            }
        });
    };

    const activate_item = (id) => {
        Swal.fire({
            title: "Activate Color?",
            icon: "question",
            showCancelButton: true,
            confirmButtonText: "Yes, activate!",
            customClass: {confirmButton: "btn btn-primary", cancelButton: "btn btn-danger ml-1"},
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/inventory/activate_color/" + id,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': '<?= Session::getAppUserId() ?>',
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    success: (resp) => {
                        if (JSON.parse(resp).SUCCESS > 0) {
                            Swal.fire("Activated!", "", "success");
                            load_color_list();
                        }
                    }
                });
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
                url: "/api/tbl_config/setdata/COLOR_LIST",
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