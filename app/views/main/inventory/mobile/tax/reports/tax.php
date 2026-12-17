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
                    <h4>Tax Configuration</h4>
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
                                        "Name", "Tax Type", "Nature", "VAT",
                                        "GST", "CESS", "Reverse Change", "Status", "Action"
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
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Add Tax" id="add_tax_btn" style="cursor: pointer; background: #2D0160; color: #fff;"><i class="ti ti-plus"></i></a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card-header">
            <div class="row g-2">
                <div class="col-12 mb-2">
                    <input type="text" class="form-control" id="search" placeholder="Search by name...">
                </div>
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
<form id="tax_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_tax_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Tax</h3>
                <p class="text-light">Add new taxes or modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>

        <div class="themecard-body offcanvas-body">
            <div class="mb-3">
                <label class="form-label">Tax Name<span class="text-danger ms-1">*</span></label>
                <input type="text" class="form-control" name="TAX_NAME" id="TAX_NAME">
            </div>

            <div class="mb-3">
                <label class="form-label">Tax Type<span class="text-danger ms-1">*</span></label>
                <select class="form-control" name="TAX_TYPE" id="TAX_TYPE">
                    <option value="GST" selected>GST</option>
                    <option value="VAT">VAT</option>
                    <option value="N/A">N/A</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Taxability<span class="text-danger ms-1">*</span></label>
                <select class="form-control" name="TAXABILITY" id="TAXABILITY">
                    <option value="Taxable" selected>Taxable</option>
                    <option value="Nil Rated">Nil Rated</option>
                    <option value="Exempted">Exempted</option>
                    <option value="N/A">N/A</option>
                </select>
            </div>

            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label">Integrated Tax (%)</label>
                    <input type="text" class="form-control" name="INTEGRATED_TAX" id="INTEGRATED_TAX" placeholder="0.00">
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Central Tax (%)</label>
                    <input type="text" class="form-control" name="CENTRAL_TAX" id="CENTRAL_TAX" placeholder="0.00">
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">State Tax (%)</label>
                    <input type="text" class="form-control" name="STATE_TAX" id="STATE_TAX" placeholder="0.00">
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Cess (%)</label>
                    <input type="text" class="form-control" name="CESS" id="CESS" placeholder="0.00">
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Vat (%)</label>
                    <input type="text" class="form-control" name="VAT" id="VAT" placeholder="0.00">
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Reverse Charge</label>
                    <select class="form-control" name="IS_REVERSE_CHARGE" id="IS_REVERSE_CHARGE">
                        <option value="N" selected>No</option>
                        <option value="Y">Yes</option>
                    </select>
                </div>
            </div>
        </div>

        <input type="hidden" name="ID" id="ID" value="0"/>

        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" data-bs-dismiss="offcanvas" class="btn btn-light close-theme w-100" role="button">
                        <i class="ti ti-x me-1"></i>Close
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="submitbutton" class="btn btn-primary w-100" role="button">
                        <i class="ti ti-check me-1"></i>Submit
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>
<?php require view_path . "/global/footer.php"; ?>

<script>
    let masterList = [];

    let config = <?php echo json_encode($report_config); ?>;

    col_name = config === null ? 1 : parseInt(config[0]);
    col_type = config === null ? 1 : parseInt(config[1]);
    col_nature = config === null ? 1 : parseInt(config[2]);
    col_vat = config === null ? 1 : parseInt(config[3]);
    col_gst = config === null ? 1 : parseInt(config[4]);
    col_cess = config === null ? 1 : parseInt(config[5]);
    col_reverse_change = config === null ? 1 : parseInt(config[6]);
    col_status = config === null ? 1 : parseInt(config[7]);
    col_action = config === null ? 1 : parseInt(config[8]);

    $(document).ready(() => {
        setupFormKeyEvents("#tax_form", "#submitbutton");
        load_data();
        add_btn_click();
        submit_tax_form();
        setup_status_filter();
        setup_search();
        save_dataset_column();
        changetabledata();

        $("#create_update_tax_offcanvas").on('shown.bs.offcanvas', function () {
            $("#TAX_NAME").focus();
        });

        $(document).on("click", ".action-edit", function () {
            let id = $(this).data("id");
            update_btn_click(id);
        });

        $(document).on("click", ".action-delete", function () {
            let id = $(this).data("id");
            deactivate_item(id);
        });
    });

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

    const submit_tax_form = () => {
        $(document).on("click", "#submitbutton", (e) => {
            e.preventDefault();

            if (typeof checkIsEmpty === "function") {
                if (checkIsEmpty("#TAX_NAME")) {
                    toastr.error("Tax name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                    return;
                }
                if (checkIsEmpty("#TAX_TYPE")) {
                    toastr.error("Tax type field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                    return;
                }
            } else {
                if ($("#TAX_NAME").val().trim() === "") {
                    toastr.error("Tax name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                    return;
                }
            }

            $("#submitbutton").prop("disabled", true);

            $.ajax({
                url: "/api/inventory/tax_form_submit",
                type: "POST",
                data: $("#tax_form").serialize(),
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
                        $("#tax_form")[0].reset();
                        $("#create_update_tax_offcanvas").offcanvas('hide');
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
            $("#create_update_tax_offcanvas").offcanvas('show');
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
            $("#create_update_tax_offcanvas").offcanvas('show');
        }
    };

    const load_data = () => {
        $.ajax({
            url: "/api/inventory/tax_list",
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
                updateDataTable();
            }
        });
    };

    function updateDataTable() {
        const mobileList = $('#mobile-list-container');
        mobileList.empty();

        const statusFilter = $("#STATUS_FILTER").val();
        const searchQuery = $("#search").val().toLowerCase().trim();

        const filteredList = masterList.filter(item => {
            const matchStatus = parseInt(item.IS_ACTIVE) === parseInt(statusFilter);
            const matchSearch = item.TAX_NAME ? item.TAX_NAME.toLowerCase().includes(searchQuery) : false;
            return matchStatus && matchSearch;
        });

        if (filteredList.length === 0) {
            mobileList.html(`
                <div class="empty-state">
                    <i class="ti ti-category"></i>
                    <h5>No Taxes Found</h5>
                    <p>No records match your filter criteria.</p>
                </div>
            `);
            return;
        }

        filteredList.forEach((rowData, index) => {
            let dropdownId = `dropdownMenu${rowData.ID}`;
            let statusClass = parseInt(rowData.IS_ACTIVE) === 1 ? 'active' : 'inactive';
            let statusText = parseInt(rowData.IS_ACTIVE) === 1 ? 'Active' : 'Inactive';

            // Dynamic toggle action for Activate / Deactivate
            let toggleAction = parseInt(rowData.IS_ACTIVE) === 1
                    ? `<li><a href="javascript:void(0);" class="dropdown-item action-deactivate" onclick="deactivate_item(${rowData.ID})"><img src="/assets/img/icons/delete1.svg" class="me-2" alt="img">Deactivate</a></li>`
                    : `<li><a href="javascript:void(0);" class="dropdown-item action-activate" onclick="activate_item(${rowData.ID})"><i class="ti ti-check me-2"></i>Activate</a></li>`;

            let listItem = `
            <li class="mobile-list-item" data-id="${rowData.ID}">
                <div class="list-item-header">
                    <div class="invoice-number">${col_name ? (rowData.TAX_NAME || '-') : ''}</div>
                    ${col_action ? `
                        <div class="list-item-actions dropdown">
                            <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true" aria-controls="${dropdownId}">
                                <i class="fa fa-ellipsis-v" aria-hidden="true" style="padding: 5px 10px;"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" id="${dropdownId}">
                                <li>
                                    <a href="javascript:void(0);" class="dropdown-item action-edit" onclick="update_btn_click(${rowData.ID})">
                                        <img src="/assets/img/icons/edit.svg" class="me-2" alt="img">Edit Tax
                                    </a>
                                </li>                                
                                ${toggleAction}
                            </ul>
                        </div>` : ''}
                </div>
                <div class="list-item-details" style="cursor: pointer;" onclick="update_btn_click(${rowData.ID})">
                ${col_type ? `
                <div class="detail-row">
                    <span class="detail-label">Tax Type</span>
                    <span class="detail-value">${rowData.TAX_TYPE || '-'}</span>
                </div>` : ''}
                ${col_nature ? `
                <div class="detail-row">
                    <span class="detail-label">Nature</span>
                    <span class="detail-value">${rowData.TAXABILITY}</span>
                </div>` : ''}
                ${col_vat ? `
                <div class="detail-row">
                    <span class="detail-label">VAT</span>
                    <span class="detail-value">${rowData.VAT}</span>
                </div>` : ''}
                ${col_gst ? `
                <div class="detail-row">
                    <span class="detail-label">GST</span>
                    <span class="detail-value">${rowData.INTEGRATED_TAX}</span>
                </div>` : ''}
                ${col_cess ? `
                <div class="detail-row">
                    <span class="detail-label">CESS</span>
                    <span class="detail-value">${rowData.CESS}</span>
                </div>` : ''}
                ${col_reverse_change ? `
                <div class="detail-row">
                    <span class="detail-label">Reverse Change</span>
                    <span class="detail-value">${rowData.IS_REVERSE_CHARGE}</span>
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
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': '<?= Session::getAppUserId() ?>',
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
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': '<?= Session::getAppUserId() ?>',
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

    function generatePDF() {
        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('portrait', 'mm', 'a4');
        const companyName = "<?= Session::getCompanyName() ?>";

        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('TAX REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(12);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 23, {align: 'center'});

        const startY = 35;
        const columns = [];

        if (col_name)
            columns.push({header: 'Tax Name', dataKey: 'TAX_NAME'});
        if (col_type)
            columns.push({header: 'Tax Type', dataKey: 'TAX_TYPE'});
        if (col_nature)
            columns.push({header: 'Nature', dataKey: 'TAXABILITY'});
        if (col_vat)
            columns.push({header: 'VAT', dataKey: 'VAT'});
        if (col_gst)
            columns.push({header: 'GST', dataKey: 'INTEGRATED_TAX'});
        if (col_cess)
            columns.push({header: 'CESS', dataKey: 'CESS'});
        if (col_reverse_change)
            columns.push({header: 'Reverse Charge', dataKey: 'IS_REVERSE_CHARGE'});
        if (col_status)
            columns.push({header: 'Status', dataKey: 'IS_ACTIVE'});

        const rows = masterList.map((item, index) => {
            const row = {};
            if (col_name)
                row.TAX_NAME = item.TAX_NAME || '-';
            if (col_type)
                row.TAX_TYPE = item.TAX_TYPE || '-';
            if (col_nature)
                row.TAXABILITY = item.TAXABILITY || '-';
            if (col_vat)
                row.VAT = item.VAT || '-';
            if (col_gst)
                row.INTEGRATED_TAX = item.INTEGRATED_TAX || '-';
            if (col_cess)
                row.CESS = item.CESS || '-';
            if (col_reverse_change)
                row.IS_REVERSE_CHARGE = parseInt(item.IS_REVERSE_CHARGE);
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
            headStyles: {fillColor: [230, 230, 230], textColor: 0},
            alternateRowStyles: {fillColor: [248, 248, 248]}
        });

        const fileName = `TAX_REPORT_${new Date().toLocaleDateString()}.pdf`;
        doc.save(fileName);
    }

    function exportTableToExcel() {
        const columns = [];
        if (col_name)
            columns.push('Tax Name');
        if (col_type)
            columns.push('Tax Type');
        if (col_nature)
            columns.push('Nature');
        if (col_vat)
            columns.push('VAT');
        if (col_gst)
            columns.push('GST');
        if (col_cess)
            columns.push('CESS');
        if (col_reverse_change)
            columns.push('Reverse Charge');
        if (col_status)
            columns.push('Status');

        const rows = masterList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            if (col_name)
                row[columns[colIdx++]] = item.TAX_NAME || '-';
            if (col_type)
                row[columns[colIdx++]] = item.TAX_TYPE || '-';
            if (col_nature)
                row[columns[colIdx++]] = item.TAXABILITY || '-';
            if (col_vat)
                row[columns[colIdx++]] = item.VAT || '-';
            if (col_gst)
                row[columns[colIdx++]] = item.INTEGRATED_TAX || '-';
            if (col_cess)
                row[columns[colIdx++]] = item.CESS || '-';
            if (col_reverse_change)
                row[columns[colIdx++]] = parseInt(item.IS_REVERSE_CHARGE);
            if (col_status)
                row[columns[colIdx++]] = parseInt(item.IS_ACTIVE) === 1 ? 'Active' : 'Inactive';
            return row;
        });

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Tax Report");

        const fileName = `TAX_REPORT_${new Date().toLocaleDateString()}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }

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
                url: "/api/tbl_config/setdata/TAX_LIST",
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