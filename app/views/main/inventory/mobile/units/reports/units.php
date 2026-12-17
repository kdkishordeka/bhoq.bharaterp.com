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
        list-style: none;
    }

    .list-item-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #e9ecef; }
    .invoice-number { font-size: 14px; font-weight: 700; color: #1a1a1a; }
    .serial-number { font-size: 12px; color: #6c757d; background: #f8f9fa; padding: 4px 10px; border-radius: 6px; font-weight: 600; }

    .list-item-details { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; cursor: pointer; }
    .detail-row { display: flex; flex-direction: column; }
    .detail-label { font-size: 10px; color: #6c757d; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 4px; text-transform: uppercase; }
    .detail-value { font-size: 13px; font-weight: 600; color: #1a1a1a; }

    .status-badge { padding: 2px 8px; border-radius: 4px; font-size: 11px; }
    .status-badge.active { background: #e6f4ea; color: #1e7e34; }
    .status-badge.inactive { background: #fce8e8; color: #d93025; }

    /* Action Dropdown Styling */
    .action-set { color: #6c757d; padding: 5px; }
    .dropdown-menu { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-radius: 8px; }
    .dropdown-item { font-size: 13px; padding: 8px 15px; display: flex; align-items: center; }
    .dropdown-item img { width: 14px; }

    /* Empty State */
    .empty-state { text-align: center; padding: 48px 24px; color: #6c757d; }
    .empty-state i { font-size: 40px; margin-bottom: 10px; display: block; }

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
                    <h4>Units</h4>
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
                                        "Formal Name", "Unit", "Alt Name", "Conversion",
                                        "Is Simple", "Decimal", "Status", "Action"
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
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Add Units" id="add_unit_btn" style="cursor: pointer; background: #2D0160; color: #fff;"><i class="ti ti-plus"></i></a>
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
                <ul id="mobile-list-container" style="padding: 0;"></ul>
            </div>
        </div>
    </div>
</div>

<form id="unit_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Unit</h3>
                <p class="text-light">Add new units or modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="mb-3">
                <label class="form-label">Formal Name<span class="text-danger ms-1">*</span></label>
                <input type="text" class="form-control" name="FORMAL_NAME" id="FORMAL_NAME">
            </div>
            <div class="row mb-3 gx-2">
                <div class="col-6">
                    <label class="form-label">Unit</label>
                    <input type="text" class="form-control" name="UNIT" id="UNIT">
                </div>
                <div class="col-6">
                    <label class="form-label">Alternative Unit</label>
                    <input type="text" class="form-control" name="ALT_UNIT" id="ALT_UNIT">
                </div>
            </div>
            <div class="row mb-3 gx-2">
                <div class="col-6">
                    <label class="form-label">GST Unit Name</label>
                    <input type="text" class="form-control" name="GST_UNIT_NAME" id="GST_UNIT_NAME">
                </div>
                <div class="col-6">
                    <label class="form-label">Conversion</label>
                    <input type="text" class="form-control" name="CONVERSION" id="CONVERSION">
                </div>
            </div>
            <div class="row mb-3 gx-2">
                <div class="col-6">
                    <label class="form-label">Decimal Scale</label>
                    <input type="text" class="form-control" name="DECIMAL_SCALE" id="DECIMAL_SCALE">
                </div>
                <div class="col-6">
                    <label class="form-label">Is Simple</label>
                    <select class="form-control" name="IS_SIMPLE" id="IS_SIMPLE">
                        <option value="1" selected>YES</option>
                        <option value="0">NO</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Description</label>
                <input type="text" class="form-control" name="DESCRIPTION" id="DESCRIPTION">
            </div>
        </div>

        <input type="hidden" name="ID" id="ID" value="0"/>

        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" data-bs-dismiss="offcanvas" class="btn btn-light close-theme w-100" role="button"><i class="ti ti-x me-1"></i>Close</a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="submitbutton" class="btn btn-primary w-100" role="button"><i class="ti ti-check me-1"></i>Submit</a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];
    let currentStatus = 1;

    let config = <?php echo json_encode($report_config); ?>;

    // Column Visibility flags
    let col_name = config === null ? 1 : parseInt(config[0]);
    let col_unit = config === null ? 1 : parseInt(config[1]);
    let col_alt_name = config === null ? 1 : parseInt(config[2]);
    let col_conversion = config === null ? 1 : parseInt(config[3]);
    let col_is_simple = config === null ? 1 : parseInt(config[4]);
    let col_decimal = config === null ? 1 : parseInt(config[5]);
    let col_status = config === null ? 1 : parseInt(config[6]);
    let col_action = config === null ? 1 : parseInt(config[7]);

    $(document).ready(() => {
        setupFormKeyEvents("#unit_form", "#submitbutton");
        load_data();
        add_new_btn_click();
        submit_unit_form();
        save_dataset_column();
        changetabledata();
        setup_status_filter();
        setup_search();

        $("#create_update_offcanvas").on('shown.bs.offcanvas', function () {
            $("#FORMAL_NAME").focus();
        });

        // Delegate clicks for edit/delete actions in the new list items
        $(document).on("click", ".action-edit", function (e) {
            e.stopPropagation();
            update_btn_click($(this).data("id"));
        });
    });

    const load_data = () => {
        $.ajax({
            url: "/api/inventory/unit_list",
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
        const mobileList = $('#mobile-list-container');
        mobileList.empty();

        const filterText = ($("#search").val() || "").toLowerCase();

        const filteredData = masterList.filter(item => {
            const matchesStatus = parseInt(item.IS_ACTIVE) === parseInt(currentStatus);
            const matchesSearch = (item.FORMAL_NAME || "").toLowerCase().includes(filterText) ||
                    (item.UNIT || "").toLowerCase().includes(filterText);
            return matchesStatus && matchesSearch;
        });

        if (filteredData.length === 0) {
            mobileList.html(`
                <div class="empty-state">
                    <i class="ti ti-category"></i>
                    <h5>No Units Found</h5>
                    <p>Start by adding your first unit</p>
                </div>
        `);
            return;
        }

        filteredData.forEach((rowData, index) => {
            let dropdownId = `dropdownMenu${rowData.ID}`;
            let statusClass = parseInt(rowData.IS_ACTIVE) === 1 ? 'active' : 'inactive';
            let statusText = parseInt(rowData.IS_ACTIVE) === 1 ? 'Active' : 'Inactive';
            let isSimpleText = parseInt(rowData.IS_SIMPLE) === 1 ? 'Yes' : 'No';

            let toggleAction = parseInt(rowData.IS_ACTIVE) === 1
                    ? `<li><a href="javascript:void(0);" class="dropdown-item action-deactivate" onclick="deactivate_item(${rowData.ID})"><img src="/assets/img/icons/delete1.svg" class="me-2">Deactivate</a></li>`
                    : `<li><a href="javascript:void(0);" class="dropdown-item action-activate" onclick="activate_item(${rowData.ID})"><i class="ti ti-check me-2"></i>Activate</a></li>`;

            let listItem = `
                <li class="mobile-list-item" data-id="${rowData.ID}">
                    <div class="list-item-header">
                        <div class="invoice-number">${col_name ? (rowData.FORMAL_NAME || '-') : ''}</div>
                        ${col_action ? `
                        <div class="list-item-actions dropdown">
                            <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true" aria-controls="${dropdownId}">
                                <i class="fa fa-ellipsis-v" aria-hidden="true" style="padding: 5px 10px;"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" id="${dropdownId}">
                                <li>
                                    <a href="javascript:void(0);" class="dropdown-item action-edit" onclick="update_btn_click(${rowData.ID})">
                                        <img src="/assets/img/icons/edit.svg" class="me-2">Edit Unit
                                    </a>
                                </li>                                    
                                ${toggleAction}
                            </ul>
                        </div>` : ''}
                    </div>
                    <div class="list-item-details" onclick="update_btn_click(${rowData.ID})">
                    ${col_unit ? `
                    <div class="detail-row">
                        <span class="detail-label">Unit</span>
                        <span class="detail-value">${rowData.UNIT || '-'}</span>
                    </div>` : ''}
                    ${col_alt_name ? `
                    <div class="detail-row">
                        <span class="detail-label">Alt Name</span>
                        <span class="detail-value">${rowData.ALT_UNIT || '-'}</span>
                    </div>` : ''}
                    ${col_conversion ? `
                    <div class="detail-row">
                        <span class="detail-label">Conversion</span>
                        <span class="detail-value">${rowData.CONVERSION || '-'}</span>
                    </div>` : ''}
                    ${col_is_simple ? `
                    <div class="detail-row">
                        <span class="detail-label">Is Simple</span>
                        <span class="detail-value">${isSimpleText}</span>
                    </div>` : ''}
                    ${col_decimal ? `
                    <div class="detail-row">
                        <span class="detail-label">Decimal</span>
                        <span class="detail-value">${rowData.DECIMAL_SCALE}</span>
                    </div>` : ''}
                    ${col_status ? `
                    <div class="detail-row">
                        <span class="detail-label">Status</span>
                        <span class="detail-value"><span class="status-badge ${statusClass}">${statusText}</span></span>
                    </div>` : ''}
                </div>
            </li>
            `;
            mobileList.append(listItem);
        });
    }

    const setup_search = () => {
        $("#search").on("keyup", function () {
            updateDataTable();
        });
    };

    const setup_status_filter = () => {
        $("#STATUS_FILTER").on("change", function () {
            currentStatus = $(this).val();
            updateDataTable();
        });
    };

    const add_new_btn_click = () => {
        $(document).on("click", "#add_unit_btn", () => {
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

    const submit_unit_form = () => {
        $(document).on("click", "#submitbutton", (e) => {
            e.preventDefault();

            if (!$("#FORMAL_NAME").val()) {
                toastr.error("Formal Name is required");
                return;
            }

            $("#submitbutton").prop("disabled", true);
            $.ajax({
                url: "/api/inventory/unit_form_submit",
                type: "POST",
                data: $("#unit_form").serialize(),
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
                        $("#create_update_offcanvas").offcanvas('hide');
                        toastr.success("Success!");
                        load_data();
                    }
                },
                complete: () => {
                    $("#submitbutton").prop("disabled", false);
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
                    url: "/api/inventory/deactivate_unit/" + id,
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
                url: "/api/tbl_config/setdata/UNIT_LIST",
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
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': '<?= Session::getUserId() ?>',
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

    function generatePDF() {
        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('portrait', 'mm', 'a4');

        const companyName = "<?= Session::getCompanyName() ?>";

        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('UNIT REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(12);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        const startY = 35;
        const columns = [];

        if (col_name)
            columns.push({header: 'Formal Name', dataKey: 'FORMAL_NAME'});
        if (col_unit)
            columns.push({header: 'Unit', dataKey: 'UNIT'});
        if (col_alt_name)
            columns.push({header: 'Alt Unit', dataKey: 'ALT_UNIT'});
        if (col_conversion)
            columns.push({header: 'Conversion', dataKey: 'CONVERSION'});
        if (col_is_simple)
            columns.push({header: 'Is Simple', dataKey: 'IS_SIMPLE'});
        if (col_decimal)
            columns.push({header: 'Decimal', dataKey: 'DECIMAL_SCALE'});
        if (col_status)
            columns.push({header: 'Status', dataKey: 'IS_ACTIVE'});

        const rows = masterList.map((item, index) => {
            const row = {};
            if (col_name)
                row.FORMAL_NAME = item.FORMAL_NAME || '-';
            if (col_unit)
                row.UNIT = item.UNIT || '-';
            if (col_alt_name)
                row.ALT_UNIT = item.ALT_UNIT || '-';
            if (col_conversion)
                row.CONVERSION = item.CONVERSION || '-';
            if (col_is_simple)
                row.IS_SIMPLE = parseInt(item.IS_SIMPLE) === 1 ? 'Yes' : 'No';
            if (col_decimal)
                row.DECIMAL_SCALE = item.DECIMAL_SCALE || '-';
            if (col_status)
                row.IS_ACTIVE = parseInt(item.IS_ACTIVE) === 1 ? 'Active' : 'Inactive';
            return row;
        });

        doc.autoTable({
            columns: columns,
            body: rows,
            startY: startY,
            styles: {fontSize: 8, lineWidth: 0.1, lineColor: [0, 0, 0]},
            theme: 'striped',
            headStyles: {fillColor: [221, 221, 221], textColor: 0},
            alternateRowStyles: {fillColor: [245, 245, 245]}
        });

        const fileName = `UNIT_REPORT_${new Date().toLocaleDateString()}.pdf`;
        doc.save(fileName);
    }

    function exportTableToExcel() {
        const columns = [];
        if (col_name)
            columns.push('Formal Name');
        if (col_unit)
            columns.push('Unit');
        if (col_alt_name)
            columns.push('Alt Unit');
        if (col_conversion)
            columns.push('Conversion');
        if (col_is_simple)
            columns.push('Is Simple');
        if (col_decimal)
            columns.push('Decimal');
        if (col_status)
            columns.push('Status');

        const rows = masterList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            if (col_name)
                row[columns[colIdx++]] = item.FORMAL_NAME || '-';
            if (col_unit)
                row[columns[colIdx++]] = item.UNIT || '-';
            if (col_alt_name)
                row[columns[colIdx++]] = item.ALT_UNIT || '-';
            if (col_conversion)
                row[columns[colIdx++]] = item.CONVERSION || '-';
            if (col_is_simple)
                row[columns[colIdx++]] = parseInt(item.IS_SIMPLE) === 1 ? 'Yes' : 'No';
            if (col_decimal)
                row[columns[colIdx++]] = item.DECIMAL_SCALE || '-';
            if (col_status)
                row[columns[colIdx++]] = parseInt(item.IS_ACTIVE) === 1 ? 'Active' : 'Inactive';
            return row;
        });

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Unit Report");

        const fileName = `UNIT_REPORT_${new Date().toLocaleDateString()}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }
</script>