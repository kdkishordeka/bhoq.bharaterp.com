<?php
require view_path . "/global/head.php";
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    if ($report_config[$point] == 1 || $report_config == NULL) {
        echo ' checked ' . ' value="1" ';
    } else {
        echo ' value="0" ';
    }
}
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Product Price List</h4>
                    <h6>Manage your products</h6>
                </div>
            </div>
            <ul class="table-top-head">
<!--                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>-->
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="/inventory/bulk_price_update" class="btn btn-primary"><i class="ti ti-circle-plus me-1"></i>bulk price update</a>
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
<!--                    <div class="dropdown me-2">
                        <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center category-filter" data-bs-toggle="dropdown" data-selected="">
                            Category
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-3">
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1">All Category</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1">Computers</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1">Electronics</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1">Shoes</a></li>
                        </ul>
                    </div>
                    <div class="dropdown me-2">
                        <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center brand-filter" data-bs-toggle="dropdown" data-selected="">
                            Brand
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-3">
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1">All Brand</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1">Lenovo</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1">Nike</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item rounded-1">Apple</a></li>
                        </ul>
                    </div>-->
                    <div class="layout-hide-box">
                        <a href="javascript:void(0);" class="me-3 layout-box"><i data-feather="layout" class="feather-search"></i></a>
                        <form id="table_cloumns">
                            <div class="layout-drop-item card">
                                <div class="drop-item-head">
                                    <h5>Want to manage datatable?</h5>
                                    <p>Please drag and drop your column to reorder your table and enable see option as you want.</p>
                                </div>
                                <ul>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Serial No</span>
                                            <input type="checkbox" id="option0" name="0" data-column="0" class="check" <?= checked(0, $report_config) ?>>
                                            <label for="option0" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Image</span>
                                            <input type="checkbox" id="option1" name="1" data-column="1" class="check" <?= checked(1, $report_config) ?>>
                                            <label for="option1" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Name</span>
                                            <input type="checkbox" id="option2" name="2" data-column="2" class="check" <?= checked(2, $report_config) ?>>
                                            <label for="option2" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Code</span>
                                            <input type="checkbox" id="option3" name="3" data-column="3" class="check" <?= checked(3, $report_config) ?>>
                                            <label for="option3" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Category</span>
                                            <input type="checkbox" id="option4" name="4" data-column="4" class="check" <?= checked(4, $report_config) ?>>
                                            <label for="option4" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Sub category</span>
                                            <input type="checkbox" id="option5" name="5" data-column="5" class="check" <?= checked(5, $report_config) ?>>
                                            <label for="option5" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Unit</span>
                                            <input type="checkbox" id="option6" name="6" data-column="6" class="check" <?= checked(6, $report_config) ?>>
                                            <label for="option6" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Price</span>
                                            <input type="checkbox" id="option7" name="7" data-column="7" class="check" <?= checked(7, $report_config) ?>>
                                            <label for="option7" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Closing</span>
                                            <input type="checkbox" id="option8" name="8" data-column="8" class="check" <?= checked(8, $report_config) ?>>
                                            <label for="option8" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Actions</span>
                                            <input type="checkbox" id="option9" name="9" data-column="9" class="check" <?= checked(9, $report_config) ?>>
                                            <label for="option9" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <button type="submit" class="btn btn-submit w-100" id="btn_column_datasets">Submit</button>
                                    </li>
                                </ul>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable1">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 20px;">Sl No </th>
                                <th>Product Name</th>
                                <th>Category <br/> Sub Category</th>
                                <th>Unit</th>
                                <th>Batch</th>
                                <th>MNF <br/> Expiry</th>
                                <th>MRP</th>
                                <th>Tax</th>
                                <th>Cost<br/>Cost With Tax</th>
                                <th>Price<br/>Price With Tax</th>
                                <th class="no-sort" style="width: 20px;">Action</th>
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
<form id="update_price_form">
    <div class="offcanvas offcanvas-end" id="update_item_price_offcanvas" style="max-width: 550px">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Update Price</h3>
                <p class="text-light">Update product ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <?php if (settings::getSetting(settings::GODOWN)) { ?> 
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Warehouse :</label>
                        <select <?= Session::getTextFieldValue("GODOWN_ID", NULL) ?>></select>
                    </div>
                <?php } ?>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">Select Tax :</label>
                    <select <?= Session::getTextFieldValue("TAX_CLASS", NULL) ?>></select>
                </div>
                <?php if (settings::getSetting(settings::BATCH_NO)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Batch No :</label>
                        <input type="text" <?= Session::getTextFieldValue("BATCH_NO", NULL) ?> class="form-control" oninput="this.value = this.value.toUpperCase();"/>
                    </div>
                <?php } ?>
                <?php if (settings::getSetting(settings::BATCH_EXPIRY)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Expiry On :</label>
                        <div class="input-groupicon calender-input">
                            <i data-feather="calendar" class="info-img"></i>
                            <input type="text" class="form-control" <?= Session::getTextFieldValue("EXP_DATE", NULL) ?> 
                                   placeholder="mm-yyyy" pattern="(0[1-9]|1[0-2])-\d{4}" 
                                   inputmode="numeric" title="Please enter in mm-yyyy format">
                        </div>
                    </div>
                <?php } ?>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">MRP :</label>
                    <input type="text" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("MRP_SU", NULL) ?>/>
                </div>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">Margin (%) :</label>
                    <input type="text" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("MIN_MARGIN_P", NULL) ?>/>
                </div>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">Pr. Price (Unit) :</label>
                    <input type="text" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("COST_WITH_TAX", NULL) ?>/>
                </div>
                <?php if (settings::getSetting(settings::MULTI_UNIT)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Pr. Price (Sub unit) :</label>
                        <input type="text" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("COST_WITH_TAX_SU", NULL) ?>/>
                    </div>
                <?php } else { ?>
                    <input type="hidden" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("COST_WITH_TAX_SU", NULL) ?>/>
                <?php } ?>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">Sl. Price (Unit) :</label>
                    <input type="text" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("PRICE_WITH_TAX", NULL) ?>/>
                </div>
                <?php if (settings::getSetting(settings::MULTI_UNIT)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Sl. Price (Sub unit) :</label>
                        <input type="text" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("PRICE_WITH_TAX_SU", NULL) ?>/>
                    </div>    
                <?php } else { ?>
                    <input type="hidden" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("PRICE_WITH_TAX_SU", NULL) ?>/>
                <?php } ?>
            </div>
        </div>
        <input type="hidden" <?= Session::getTextFieldValue("TAX_TYPE", NULL) ?>/>
        <input type="hidden" <?= Session::getTextFieldValue("TAX_CAL_TYPE", NULL) ?>/>
        <input type="hidden" <?= Session::getTextFieldValue("TAX_PERCENTAGE", NULL) ?>/>
        <input type="hidden" <?= Session::getTextFieldValue("GST_PERCENTAGE", NULL) ?>/>
        <input type="hidden" <?= Session::getTextFieldValue("VAT_PERCENTAGE", NULL) ?>/>
        <input type="hidden" <?= Session::getTextFieldValue("CESS_PERCENTAGE", NULL) ?>/>
        <input type="hidden" <?= Session::getTextFieldValue("IS_GST_RCM", NULL) ?>/>
        <input type="hidden" <?= Session::getTextFieldValue("UNIT_CONVERSION", ["UNIT_CONVERSION" => 1]) ?>/>
        <input type="hidden" <?= Session::getTextFieldValue("ID", ["ID" => 0]) ?>/>
        <input type="hidden" <?= Session::getTextFieldValue("INV_ID", ["INV_ID" => 0]) ?>/>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset">
                        <i class="ti ti-restore me-1"></i>Reset
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="pricebutton" class="btn btn-primary w-100" 
                       role="button" aria-label="Submit">
                        <i class="ti ti-check me-1"></i>Submit
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>
<?php require view_path . "/global/footer.php"; ?>
<script>
    let isBatchNo = <?= json_encode(settings::getSetting(settings::BATCH_NO)) ?>;
    let isBatchExpiry = <?= json_encode(settings::getSetting(settings::BATCH_EXPIRY)) ?>;
    let selectizeWarehouse;
    let selectizeTaxClass;
    let _godownList = [];
    let _tax_class_list = [];
    $(document).ready(async function () {
<?php if (settings::getSetting(settings::GODOWN)) { ?>
            $('#GODOWN_ID').selectize(setSelectizeOptions);
            selectizeWarehouse = $('#GODOWN_ID')[0].selectize;
            await load_godown_list();
<?php } ?>
        $('#TAX_CLASS').selectize(setSelectizeOptions);
        selectizeTaxClass = $('#TAX_CLASS')[0].selectize;
        selectizeTaxClass.on("change", (value) => {
            change_tax_class(value);
        });
        await load_tax_class_list();
        setupFormKeyEvents("#update_price_form", "#pricebutton");

        $('.datatable1').parent().addClass('table-responsive');
        if ($('.datatable1').length > 0) {
            let table = $('.datatable1').DataTable({
                "processing": true,
                "serverSide": true,
                "ajax": {
                    "url": "/api/inventory",
                    "type": "POST",
                    "data": function (d) {
                        return JSON.stringify(d);
                    },
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    "contentType": "application/json",
                    "dataType": "json"
                },
                "columns": [
                    {"data": null, "render": (data, type, row, meta) => meta.row + 1}, // Sl No
                    {
                        "data": null,
                        "render": (data, type, row) => `
                    <div class="d-flex align-items-center">
                        <a href="javascript:void(0);" class="avatar avatar-md me-2">
                            <img src="${row.IMAGE ? row.IMAGE : '/assets/img/products/product-02.jpg'}" alt="${row.ITEM_NAME}">
                        </a>
                        <a href="/inventory/inward_outward_details/${row.ID}">${row.ITEM_NAME}<br/>${row.ITEM_CODE}</a>
                    </div>`
                    }, // Product Name
                    {
                        "data": null,
                        "render": (data, type, row) => `${row.GROUP_NAME || ''}<br/>${row.CATEGORY_NAME || ''}`
                    }, // Category / Sub Category
                    {"data": "UNIT", "defaultContent": ""}, // Unit
                    {"data": "BATCH_NO", "defaultContent": ""}, // Batch
                    {
                        "data": null,
                        "render": (data, type, row) => `${safeMillisToMMYYYY(parseInt(row.MFG_DATE))}<br/>${safeMillisToMMYYYY(parseInt(row.EXP_DATE) * 1000)}`
                    }, // Expiry / MNF
                    {
                        "data": "MRP_SU",
                        "className": "text-end",
                        "render": function (data, type) {
                            return type === 'display' || type === 'filter' ? (data ? parseFloat(data).toFixed(2) : "") : data;
                        }
                    }, // Price
                    {
                        "data": "TAX_PERCENTAGE",
                        "className": "text-end",
                        "render": function (data, type) {
                            return type === 'display' || type === 'filter' ? (data ? parseFloat(data).toFixed(2) : "") : data;
                        }
                    }, // Tax
                    {
                        "data": null,
                        "className": "text-end",
                        "render": (data, type, row) => `${parseFloat(row.COST_WITHOUT_TAX).toFixed(2)}<br/>${parseFloat(row.COST_WITH_TAX).toFixed(2)}`
                    }, // Cost / Cost With Tax
                    {
                        "data": null,
                        "className": "text-end",
                        "render": (data, type, row) => `${parseFloat(row.PRICE_WITHOUT_TAX).toFixed(2)}<br/>${parseFloat(row.PRICE_WITH_TAX).toFixed(2)}`
                    }, // Price / Price With Tax
                    {
                        "data": null,
                        "className": "text-center",
                        "orderable": false,
                        "render": (data, type, row) => `
                            <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                                <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a href="/inventory/inward_outward_details/${row.ID}" class="dropdown-item"><i data-feather="eye" class="info-img"></i> Inward Outward</a></li>
                                <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_price_btn_click(${row.ID})"><i data-feather="edit" class="info-img"></i> Update Price</a></li>	
                              ${isBatchNo || isBatchExpiry ? `<li><a href="javascript:void(0);" class="dropdown-item" onclick="create_batch_btn_click(${row.ID})"><i data-feather="edit" class="info-img"></i> Create Batch</a></li>` : ``}	
                                <li><a href="javascript:void(0);" class="dropdown-item mb-0" onclick="deactivate_item(${row.INV_ID}, ${row.ID})"><i data-feather="trash-2" class="info-img"></i> Deactivate Item</a></li>								
                            </ul>`
                    } // Action
                ],

                "sDom": 'fBtlpi',
                "pageLength": 25,
                "ordering": true,
                "bFilter": true,
                "language": {
                    search: ' ',
                    sLengthMenu: 'Row Per Page _MENU_ Entries',
                    searchPlaceholder: "Search Item Name...",
                    info: "_START_ - _END_ of _TOTAL_ items",
                    paginate: {
                        next: '<i class="fa fa-angle-right"></i>',
                        previous: '<i class="fa fa-angle-left"></i>'
                    }
                },
                initComplete: (settings, json) => {
                    $('.dataTables_filter').appendTo('#tableSearch');
                    $('.dataTables_filter').appendTo('.search-input');
                }
            });
            // Add search functionality
            $('#tableSearch input').on('keyup', function () {
                table.search(this.value).draw();
            });
        }
        await submit_price_update_form();

        $("#COST_WITH_TAX").on('keydown', function (e) {
            if (e.keyCode === 13) {
                e.preventDefault();
                let unit_conv = $("#UNIT_CONVERSION").val() === "" ? 1 : parseInt($("#UNIT_CONVERSION").val());
                let margin_p = $("#MIN_MARGIN_P").val() === "" ? 0 : parseFloat($("#MIN_MARGIN_P").val());
                let cost_with_tax = $("#COST_WITH_TAX").val() === "" ? 0 : parseFloat($("#COST_WITH_TAX").val());
                let price_with_tax = cost_with_tax + (cost_with_tax * (margin_p / 100));
                $("#UNIT_CONVERSION").val(unit_conv);
                $("#MIN_MARGIN_P").val(margin_p.toFixed(2));
                $("#COST_WITH_TAX").val(cost_with_tax.toFixed(2));
                $("#PRICE_WITH_TAX").val(price_with_tax.toFixed(2));
                $("#COST_WITH_TAX_SU").val((cost_with_tax / unit_conv).toFixed(2));
                $("#PRICE_WITH_TAX_SU").val((price_with_tax / unit_conv).toFixed(2));
            }
        });
        $("#PRICE_WITH_TAX").on("keydown", (e) => {
            if (e.keyCode === 13) {
                e.preventDefault();
                let unit_conv = $("#UNIT_CONVERSION").val() === "" ? 1 : parseInt($("#UNIT_CONVERSION").val());
                let margin_p = $("#MIN_MARGIN_P").val() === "" ? 0 : parseFloat($("#MIN_MARGIN_P").val());
                let cost_with_tax = $("#COST_WITH_TAX").val() === "" ? 0 : parseFloat($("#COST_WITH_TAX").val());
                let price_with_tax = $("#PRICE_WITH_TAX").val() === "" ? 0 : parseFloat($("#PRICE_WITH_TAX").val());
                if (cost_with_tax > 0 && price_with_tax > cost_with_tax) {
                    margin_p = ((price_with_tax - cost_with_tax) / cost_with_tax) * 100;
                }
                $("#UNIT_CONVERSION").val(unit_conv);
                $("#MIN_MARGIN_P").val(margin_p.toFixed(2));
                $("#COST_WITH_TAX").val(cost_with_tax.toFixed(2));
                $("#PRICE_WITH_TAX").val(price_with_tax.toFixed(2));
                $("#COST_WITH_TAX_SU").val((cost_with_tax / unit_conv).toFixed(2));
                $("#PRICE_WITH_TAX_SU").val((price_with_tax / unit_conv).toFixed(2));
            }
        });
        // Auto-format input as "mm-yyyy"
        $('#EXP_DATE').on('input', function (e) {
            let value = $(this).val().replace(/\D/g, ''); // Remove non-digits
            if (value.length > 2) {
                value = value.substring(0, 2) + '-' + value.substring(2, 6);
            }
            $(this).val(value);
        });

        // Validate on blur (when user leaves the field)
        $('#EXP_DATE').on('blur', function () {
            const value = $(this).val().trim();
            const regex = /^(0[1-9]|1[0-2])-\d{4}$/;

            if (value === "") {

            } else if (!regex.test(value)) {
                toastr.error("Invalid format! Use mm-yyyy (e.g., 05-2025)", {
                    closeButton: true,
                    tapToDismiss: false
                });
            }
        });

        $("#update_item_price_offcanvas").on('shown.bs.offcanvas', function () {
            $("#BATCH_NO").focus();
        });

    });

    const update_price_btn_click = (id) => {
        $.ajax({
            url: "/api/product/get_product_by_id/" + id,
            type: "GET",
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                try {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        let data = json.RS;
                        // Set warehouse dropdown
<?php if (settings::getSetting(settings::GODOWN)) { ?>
                            selectizeWarehouse.setValue(data.GODOWN_ID);
<?php } ?>
                        // Set tax class dropdown
                        selectizeTaxClass.setValue(data.TAX_CLASS);
                        // Set batch information
                        $("#BATCH_NO").val(data.BATCH_NO);
                        $("#EXP_DATE").val(safeMillisToMMYYYY(parseInt(data.EXP_DATE) * 1000));
                        // Set pricing information
                        $("#MRP_SU").val(parseFloat(data.MRP_SU).toFixed(2));
                        $("#MIN_MARGIN_P").val(parseFloat(data.MIN_MARGIN_P).toFixed(2));
                        $("#COST_WITH_TAX").val(parseFloat(data.COST_WITH_TAX).toFixed(2));
                        $("#COST_WITH_TAX_SU").val(parseFloat(data.COST_WITH_TAX_SU).toFixed(2));
                        $("#PRICE_WITH_TAX").val(parseFloat(data.PRICE_WITH_TAX).toFixed(2));
                        $("#PRICE_WITH_TAX_SU").val(parseFloat(data.PRICE_WITH_TAX_SU).toFixed(2));
                        // Set hidden tax fields
                        $("#TAX_TYPE").val(data.TAX_TYPE);
                        $("#TAX_CAL_TYPE").val(data.TAX_CAL_TYPE);
                        $("#TAX_PERCENTAGE").val(data.TAX_PERCENTAGE);
                        $("#GST_PERCENTAGE").val(data.GST_PERCENTAGE);
                        $("#VAT_PERCENTAGE").val(data.VAT_PERCENTAGE);
                        $("#CESS_PERCENTAGE").val(data.CESS_PERCENTAGE);
                        $("#IS_GST_RCM").val(data.IS_GST_RCM);
                        // Set unit conversion and IDs
                        $("#UNIT_CONVERSION").val(data.UNIT_CONVERSION);
                        $("#ID").val(data.ID);
                        $("#INV_ID").val(data.INV_ID);
                        // Show the update form
                        $("#update_item_price_offcanvas").offcanvas("show");
                    } else {
                        toastr.error("Failed to load product data", {closeButton: true, tapToDismiss: false});
                    }
                } catch (error) {
                    console.error("Error processing product data:", error);
                    toastr.error("Error loading product details", {closeButton: true, tapToDismiss: false});
                }
            },
            error: (xhr, status, error) => {
                console.error("AJAX Error:", status, error);
                toastr.error("Failed to fetch product data", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const create_batch_btn_click = (id) => {
        $.ajax({
            url: "/api/product/get_product_by_id/" + id,
            type: "GET",
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                try {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        let data = json.RS;
                        // Set warehouse dropdown
<?php if (settings::getSetting(settings::GODOWN)) { ?>
                            selectizeWarehouse.setValue(data.GODOWN_ID);
<?php } ?>
                        // Set tax class dropdown
                        selectizeTaxClass.setValue(data.TAX_CLASS);
                        // Set pricing information
                        $("#MRP_SU").val(parseFloat(data.MRP_SU).toFixed(2));
                        $("#MIN_MARGIN_P").val(parseFloat(data.MIN_MARGIN_P).toFixed(2));
                        $("#COST_WITH_TAX").val(parseFloat(data.COST_WITH_TAX).toFixed(2));
                        $("#COST_WITH_TAX_SU").val(parseFloat(data.COST_WITH_TAX_SU).toFixed(2));
                        $("#PRICE_WITH_TAX").val(parseFloat(data.PRICE_WITH_TAX).toFixed(2));
                        $("#PRICE_WITH_TAX_SU").val(parseFloat(data.PRICE_WITH_TAX_SU).toFixed(2));
                        // Set hidden tax fields
                        $("#TAX_TYPE").val(data.TAX_TYPE);
                        $("#TAX_CAL_TYPE").val(data.TAX_CAL_TYPE);
                        $("#TAX_PERCENTAGE").val(data.TAX_PERCENTAGE);
                        $("#GST_PERCENTAGE").val(data.GST_PERCENTAGE);
                        $("#VAT_PERCENTAGE").val(data.VAT_PERCENTAGE);
                        $("#CESS_PERCENTAGE").val(data.CESS_PERCENTAGE);
                        $("#IS_GST_RCM").val(data.IS_GST_RCM);
                        // Set unit conversion and IDs
                        $("#UNIT_CONVERSION").val(data.UNIT_CONVERSION);
                        $("#ID").val(0);
                        $("#INV_ID").val(data.INV_ID);
                        $("#BATCH_NO").val("");
                        $("#EXP_DATE").val("");
                        // Show the update form
                        $("#update_item_price_offcanvas").offcanvas("show");
                    } else {
                        toastr.error("Failed to load product data", {closeButton: true, tapToDismiss: false});
                    }
                } catch (error) {
                    console.error("Error processing product data:", error);
                    toastr.error("Error loading product details", {closeButton: true, tapToDismiss: false});
                }
            },
            error: (xhr, status, error) => {
                console.error("AJAX Error:", status, error);
                toastr.error("Failed to fetch product data", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const submit_price_update_form = async () => {
        $(document).on("click", "#pricebutton", async(e) => {
            e.preventDefault();
            try {
                $("#pricebutton").prop("disabled", true).html('<i class="ti ti-loader me-1"></i>Updating...');
                const resp = await $.ajax({
                    url: "/api/product/update_price",
                    type: "POST",
                    data: $("#update_price_form").serialize(),
                    headers: {
                        'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    }
                });
                const json = JSON.parse(resp);
                const success = parseInt(json.SUCCESS);
                if (success > 0) {
                    const table = $('.datatable1').DataTable();
                    table.ajax.reload(null, false);
                    $("#update_item_price_offcanvas").offcanvas("hide");
                    toastr.success("Item price updated successfully!", {closeButton: true, tapToDismiss: false});
                } else {
                    toastr.error(json.MESSAGE || "Failed to update item", {closeButton: true, tapToDismiss: false});
                }
            } catch (error) {
                console.error("Error updating product:", error);
                toastr.error("An error occurred while updating the item", {closeButton: true, tapToDismiss: false});
            } finally {
                $("#pricebutton").prop("disabled", false).html('<i class="ti ti-check me-1"></i>Submit');
            }
        });
    };

    const load_godown_list = async () => {
        try {
            const resp = await $.ajax({
                url: "/api/product/load_godown_list",
                type: "GET",
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            const json = JSON.parse(resp);
            _godownList = parseInt(json.SUCCESS) > 0 ? json.RS : [];
            selectizeWarehouse.clearOptions();
            selectizeWarehouse.addOption(_godownList.map(item => ({
                    value: item.ID,
                    text: item.GODOWN_NAME
                })));
            // Select first row by default if available
            if (_godownList.length > 0) {
                selectizeWarehouse.setValue(_godownList[0].ID);
            } else {
                selectizeWarehouse.clear();
            }
        } catch (error) {
            console.error("Error loading godown list:", error);
        }
    };
    const load_tax_class_list = async () => {
        try {
            const resp = await $.ajax({
                url: "/api/product/load_tax_class_list",
                type: "GET",
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            const json = JSON.parse(resp);
            _tax_class_list = parseInt(json.SUCCESS) > 0 ? json.RS : [];
            selectizeTaxClass.clearOptions();
            selectizeTaxClass.addOption(_tax_class_list.map(item => ({
                    value: item.ID,
                    text: item.TAX_NAME
                })));
            // Select the first category by default if available
            if (_tax_class_list.length > 0) {
                selectizeTaxClass.setValue(_tax_class_list[0].ID);
            } else {
                selectizeTaxClass.clear();
            }
        } catch (error) {
            console.error("Error loading category list:", error);
        }
    };
    const change_tax_class = (value) => {
        let tax = _tax_class_list.find(item => parseInt(item.ID) === parseInt(value));
        if (tax) {
            $("#TAX_TYPE").val(tax.TAX_TYPE);
            $("#TAX_CAL_TYPE").val(tax.TAX_NATURE);
            $("#TAX_PERCENTAGE").val(tax.INTEGRATED_TAX);
            $("#GST_PERCENTAGE").val(tax.INTEGRATED_TAX);
            $("#VAT_PERCENTAGE").val(tax.VAT);
            $("#CESS_PERCENTAGE").val(tax.CESS);
            $("#IS_GST_RCM").val(tax.IS_REVERSE_CHARGE);
        }
    };

    const deactivate_item = (inv_id, p_id) => {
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
                    url: "/api/product/deactivate_item/" + inv_id + "/" + p_id,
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
                                text: "The item has been deactivated.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            const table = $('.datatable1').DataTable();
                            table.ajax.reload(null, false);
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: "There was an issue deactivating the item.",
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
                            text: "There was an issue deactivating the item.",
                            customClass: {
                                confirmButton: "btn btn-success"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "The item is safe :)",
                    icon: "error",
                    customClass: {
                        confirmButton: "btn btn-success"
                    }
                });
            }
        });
    };

</script>