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
                    <h4 class="fw-bold">Product Margin List</h4>
                    <h6>Manage your products</h6>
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
                                <th>Expiry <br/> MNF</th>
                                <th>MRP</th>
                                <th>Tax</th>
                                <th>Cost<br/>Cost With Tax</th>
                                <th>Price<br/>Price With Tax</th>
                                <th>Margin %<br/>Margin Amount</th>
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
<?php require view_path . "/global/footer.php"; ?>
<script>

    $(document).ready(async function () {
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
                    {"data": null, "render": (data, type, row, meta) => meta.row + 1},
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
                        "render": function (data, type) {
                            return type === 'display' || type === 'filter' ? (data ? parseFloat(data).toFixed(2) : "") : data;
                        }
                    }, // Price
                    {
                        "data": "TAX_PERCENTAGE",
                        "render": function (data, type) {
                            return type === 'display' || type === 'filter' ? (data ? parseFloat(data).toFixed(2) : "") : data;
                        }
                    }, // Tax
                    {
                        "data": null,
                        "render": (data, type, row) => `${parseFloat(row.COST_WITHOUT_TAX).toFixed(2)}<br/>${parseFloat(row.COST_WITH_TAX).toFixed(2)}`
                    }, // Cost / Cost With Tax
                    {
                        "data": null,
                        "render": (data, type, row) => `${parseFloat(row.PRICE_WITHOUT_TAX).toFixed(2)}<br/>${parseFloat(row.PRICE_WITH_TAX).toFixed(2)}`
                    }, // Price / Price With Tax
                    {
                        "data": null,
                        "render": (data, type, row) => `${parseFloat(row.MIN_MARGIN_P).toFixed(2)}<br/>${parseFloat(row.MIN_MARGIN_A).toFixed(2)}`
                    }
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

            $('#tableSearch input').on('keyup', function () {
                table.search(this.value).draw();
            });
            }
    });
</script>