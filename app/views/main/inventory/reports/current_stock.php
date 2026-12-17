<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked ' . ' value="1" ' : ' value="0" ';
}

require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Inventory Current Stock</h4>
                    <h6>Track and Manage Your Inventory Efficiently</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" id="btnRefresh" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="btnUpdateStock"><i class="ti ti-circle-plus me-1"></i>Update Opening Stock</a>
            </div>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="btnUpdateCrStock"><i class="ti ti-circle-plus me-1"></i>Update Current Stock</a>
            </div>
        </div>

        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">
            <div class="col-xl-4 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters">0</h3>
                    <p>Total Item</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0</h3>
                    <p>Opening</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0</h3>
                    <p>Inward</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0</h3>
                    <p>Outward</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0.00</h3>
                    <p>Closing</p>
                </div>
            </div>
        </div>
        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                </div>
                <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                                        <?php if (settings::isGodownEnabled()) { ?>
                        <div class="me-2" style="min-width: 180px;">
                            <select id="REPORT_GODOWN_ID" class="form-select form-select-sm">
                                <option value="0">All Godowns (Consolidated)</option>
                                <?php foreach (Session::LocationList() as $loc) { 
                                    $sel = ($loc['ID'] == Session::getActiveGodownId()) ? "selected" : "";
                                    ?>
                                    <option value="<?= $loc['ID'] ?>" <?= $sel ?>><?= htmlspecialchars($loc['GODOWN_NAME']) ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    <?php } ?>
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
                                            <input type="checkbox" id="option1" name="0" data-column="0" class="check" <?= checked(0, $report_config) ?>>
                                            <label for="option1" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Item Name</span>
                                            <input type="checkbox" id="option2" name="1" data-column="1" class="check" <?= checked(1, $report_config) ?>>
                                            <label for="option2" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Item Barcode</span>
                                            <input type="checkbox" id="option3" name="2" data-column="2" class="check" <?= checked(2, $report_config) ?>>
                                            <label for="option3" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Category</span>
                                            <input type="checkbox" id="option4" name="3" data-column="3" class="check" <?= checked(3, $report_config) ?>>
                                            <label for="option4" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Sub Category</span>
                                            <input type="checkbox" id="option5" name="4" data-column="4" class="check" <?= checked(4, $report_config) ?>>
                                            <label for="option5" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Unit</span>
                                            <input type="checkbox" id="option6" name="5" data-column="5" class="check" <?= checked(5, $report_config) ?>>
                                            <label for="option6" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Alt Unit</span>
                                            <input type="checkbox" id="option7" name="6" data-column="6" class="check" <?= checked(6, $report_config) ?>>
                                            <label for="option7" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Opening Stock</span>
                                            <input type="checkbox" id="option8" name="7" data-column="7" class="check" <?= checked(7, $report_config) ?>>
                                            <label for="option8" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Inward stock</span>
                                            <input type="checkbox" id="option10" name="9" data-column="9" class="check" <?= checked(9, $report_config) ?>>
                                            <label for="option10" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Outward Stock</span>
                                            <input type="checkbox" id="option12" name="11" data-column="11" class="check" <?= checked(11, $report_config) ?>>
                                            <label for="option12" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Closing Stock</span>
                                            <input type="checkbox" id="option14" name="13" data-column="13" class="check" <?= checked(13, $report_config) ?>>
                                            <label for="option15" class="checktoggle">	</label>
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
                <table class="table datatable_custom">
                    <thead class="thead-light">
                        <tr>
                            <?php if (Session::isRreportConfig(0, $report_config)) { ?> <th style="width: 20px">Sl No</th><?php } ?>
                            <?php if (Session::isRreportConfig(1, $report_config)) { ?> <th>Item Name</th><?php } ?>
                            <?php if (Session::isRreportConfig(2, $report_config)) { ?> <th style="width: 100px;">Category</th><?php } ?>
                            <?php if (Session::isRreportConfig(3, $report_config)) { ?> <th style="width: 100px;">Sub Category</th><?php } ?>
                            <?php if (Session::isRreportConfig(4, $report_config)) { ?> <th class="text-end" style="width: 100px;">Opening Stock</th><?php } ?>
                            <?php if (Session::isRreportConfig(5, $report_config)) { ?> <th class="text-end" style="width: 100px;">Inward stock</th><?php } ?>
                            <?php if (Session::isRreportConfig(6, $report_config)) { ?> <th class="text-center" style="width: 15px;">Outward Stock</th><?php } ?>
                            <?php if (Session::isRreportConfig(7, $report_config)) { ?> <th class="text-center" style="width: 15px;">Closing Stock</th><?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>

<script>
    const cfg = <?= json_encode($report_config); ?>;
    let isUpdateOpening = false;
    let isUpdateClosing = false;

    const pick = (i) => {
        if (!cfg)
            return true;
        return parseInt(cfg[i], 10) === 1;
    };

    const col_sl = pick(0);
    const col_name = pick(1);
    const col_category = pick(2);
    const col_subcategory = pick(3);
    const col_opening_stock = pick(4);
    const col_inward_stock = pick(5);
    const col_outward_stock = pick(6);
    const col_closing_stock = pick(7);

    const columns = [];
    const colDataNames = [];

    if (col_sl) {
        columns.push({data: null, className: "text-center", render: (d, t, r, m) => m.row + m.settings._iDisplayStart + 1});
        colDataNames.push(null);
    }
    if (col_name) {
        columns.push({data: "ITEM_NAME", defaultContent: ""});
        colDataNames.push("ITEM_NAME");
    }
    if (col_category) {
        columns.push({data: "GROUP_NAME", defaultContent: ""});
        colDataNames.push("GROUP_NAME");
    }
    if (col_subcategory) {
        columns.push({data: "CATEGORY_NAME", defaultContent: ""});
        colDataNames.push("CATEGORY_NAME");
    }
    if (col_opening_stock) {
        columns.push({
            data: "OPENING_STOCK",
            className: "text-end",
            render: (data, type, row, meta) => {
                if (isUpdateOpening) {
                    const uc = parseInt(row.UNIT_CONVERSION || 1, 10);
                    if (uc > 1) {
                        const total = parseInt(data || 0, 10);
                        const mainQty = Math.floor(total / uc);
                        const altQty = total % uc;
                        return `<input type="text" class="form-control form-control-sm unit-input text-end" data-index="${meta.row}" data-type="main" value="${mainQty}" style="width:60px;display:inline-block;margin-right:4px;">` +
                                `<input type="text" class="form-control form-control-sm unit-input text-end" data-index="${meta.row}" data-type="alt" value="${altQty}" style="width:60px;display:inline-block;">`;
                    } else {
                        return `<input type="text" class="form-control form-control-sm unit-input text-end" data-index="${meta.row}" data-type="alt" value="${data || 0}" style="width:100px;">`;
                    }
                } else {
                    return formatStock(data, row);
                }
            },
            defaultContent: ""
        });
        colDataNames.push("OPENING_STOCK");
    }
    if (col_inward_stock) {
        columns.push({
            data: "INWARD_STOCK",
            className: "text-end",
            render: (data, type, row) => formatStock(data, row),
            defaultContent: ""
        });
        colDataNames.push("INWARD_STOCK");
    }
    if (col_outward_stock) {
        columns.push({
            data: "OUTWARD_STOCK",
            className: "text-end",
            render: (data, type, row) => formatStock(data, row),
            defaultContent: ""
        });
        colDataNames.push("OUTWARD_STOCK");
    }
    if (col_closing_stock) {
        columns.push({
            data: "CLOSING_STOCK",
            className: "text-end",
            render: (data, type, row, meta) => {
                if (isUpdateClosing) {
                    const uc = row.UNIT_CONVERSION || 1;
                    if (uc > 1) {
                        const total = data || 0;
                        const mainQty = Math.floor(total / uc);
                        const altQty = total % uc;
                        return `<input type="text" class="form-control form-control-sm unit-input-cl text-end" data-index="${meta.row}" data-type="main" value="${mainQty}" style="width:60px;display:inline-block;margin-right:4px;">` +
                                `<input type="text" class="form-control form-control-sm unit-input-cl text-end" data-index="${meta.row}" data-type="alt" value="${altQty}" style="width:60px;display:inline-block;">`;
                    } else {
                        return `<input type="text" class="form-control form-control-sm unit-input-cl text-end" data-index="${meta.row}" data-type="alt" value="${data || 0}" style="width:100px;">`;
                    }
                } else {
                    return formatStock(data, row);
                }
            },
            defaultContent: ""
        });
        colDataNames.push("CLOSING_STOCK");
    }

    let masterList = [];
    let table;              // ✅ single shared instance
    let colIndex = {};

    $(document).ready(function () {
        table = $('.datatable_custom').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "/api/inventory_reports/current_stock",
                type: "POST",
                data: function (d) {
                    if ($('#REPORT_GODOWN_ID').length) {
                        d.GODOWN_ID = parseInt($('#REPORT_GODOWN_ID').val()) || 0;
                    }
                    return JSON.stringify(d);
                },
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                contentType: "application/json",
                dataType: "json",
                dataSrc: function (json) {
                    let amounts = json.total_count;
                    $('.counters').each((index, elem) => $(elem).attr('data-count', amounts[index]));
                    countersTimer();
                    masterList = json.data || [];
                    return json.data;
                }
            },
            columns,
            sDom: 'fBtlpi',
            pageLength: 25,
            ordering: true,
            bFilter: true,
            language: {
                search: ' ',
                sLengthMenu: 'Row Per Page _MENU_ Entries',
                searchPlaceholder: "Search Item Name...",
                info: "_START_ - _END_ of _TOTAL_ items",
                paginate: {
                    next: '<i class="fa fa-angle-right"></i>',
                    previous: '<i class="fa fa-angle-left"></i>'
                }
            },
            initComplete: () => {
                $('.dataTables_filter').appendTo('.search-input');
            }
        });

        // optional: bind to the actual DataTables search box
        $('.dataTables_filter input').on('keyup', function () {
            table.search(this.value).draw();
        });


        const computeColumnIndexes = () => {
            colIndex = {};
            for (let i = 0; i < colDataNames.length; i++) {
                if (colDataNames[i])
                    colIndex[colDataNames[i]] = i;
            }
        };
        window.computeColumnIndexes = computeColumnIndexes;

        // Enter handlers unchanged...
        $(document).on('keydown', '.unit-input', function (e) {
            if (e.key !== 'Enter')
                return;
            e.preventDefault();
            const index = $(this).data('index');
            let data = masterList[index];
            let inward_stock = parseInt(data.INWARD_STOCK);
            let outward_stock = parseInt(data.OUTWARD_STOCK);
            let uc = data.UNIT_CONVERSION || 1;
            let mainQty = 0, altQty = 0;

            if (uc > 1) {
                mainQty = parseInt($(`.unit-input[data-index="${index}"][data-type="main"]`).val()) || 0;
                altQty = parseInt($(`.unit-input[data-index="${index}"][data-type="alt"]`).val()) || 0;
            } else {
                altQty = parseInt($(this).val()) || 0;
            }

            let opening_stock = (mainQty * uc) + altQty;
            let closing_stock = opening_stock + inward_stock - outward_stock;

            masterList[index].OPENING_STOCK = opening_stock;
            masterList[index].OPENING_VALUE = opening_stock * parseFloat(data.COST_WITHOUT_TAX_SU || 0);
            masterList[index].CLOSING_STOCK = closing_stock;
            masterList[index].CLOSING_VALUE = closing_stock * parseFloat(data.COST_WITHOUT_TAX_SU || 0);

            updateOpeningStockToServer(masterList[index]);

            computeColumnIndexes();
            const closingColIdx = colIndex["CLOSING_STOCK"];
            console.log(closingColIdx);

            if (closingColIdx !== undefined) {
                table.cell(index, closingColIdx).data(closing_stock).invalidate();
            }


            const $inputs = $('.unit-input');
            const currentIndex = $inputs.index(this);
            if (currentIndex !== -1 && currentIndex + 1 < $inputs.length) {
                $inputs.eq(currentIndex + 1).select().focus();
            }
        });

        $(document).on('keydown', '.unit-input-cl', function (e) {
            if (e.key !== 'Enter')
                return;
            e.preventDefault();
            const index = $(this).data('index');
            const uc = masterList[index].UNIT_CONVERSION || 1;
            let mainQty = 0, altQty = 0;
            if (uc > 1) {
                mainQty = parseInt($(`.unit-input-cl[data-index="${index}"][data-type="main"]`).val()) || 0;
                altQty = parseInt($(`.unit-input-cl[data-index="${index}"][data-type="alt"]`).val()) || 0;
            } else {
                altQty = parseInt($(this).val()) || 0;
            }
            masterList[index].CLOSING_STOCK = (mainQty * uc) + altQty;
            const data = masterList[index];
            data.OPENING_STOCK = (parseInt(data.CLOSING_STOCK || 0, 10) - parseInt(data.INWARD_STOCK || 0, 10) + parseInt(data.OUTWARD_STOCK || 0, 10));

            updateOpeningStockToServer(masterList[index]);

            computeColumnIndexes();
            const openingColIdx = colIndex["OPENING_STOCK"];
            if (openingColIdx !== undefined) {
                table.cell(index, openingColIdx).data(data.OPENING_STOCK).invalidate();
            }

            const $inputs = $('.unit-input-cl');
            const currentIndex = $inputs.index(this);
            if (currentIndex !== -1 && currentIndex + 1 < $inputs.length) {
                $inputs.eq(currentIndex + 1).select().focus();
            }
        });
    });

    const updateOpeningStockToServer = (item) => {
        if (!item || !item.ID)
            return;
        const update_data = {
            ID: item.ID,
            OPENING_STOCK: item.OPENING_STOCK,
            OPENING_VALUE: parseFloat(item.OPENING_STOCK || 0) * parseFloat(item.COST_WITHOUT_TAX_SU || 0),
            INWARD_STOCK: item.INWARD_STOCK,
            INWARD_VALUE: item.INWARD_VALUE,
            OUTWARD_STOCK: item.OUTWARD_STOCK,
            OUTWARD_VALUE: item.OUTWARD_VALUE,
            CLOSING_STOCK: item.CLOSING_STOCK,
            CLOSING_VALUE: parseFloat(item.CLOSING_STOCK || 0) * parseFloat(item.COST_WITHOUT_TAX_SU || 0)
        };
        $.ajax({
            url: "/api/product/update_opening_stock",
            type: "POST",
            data: update_data,
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => console.log('update success', resp),
            error: (xhr, status, err) => console.error('update error', status, err)
        });
    };

    // --- Toggle edit modes & redraw ---
    const refreshMode = () => {
        // Re-render cells using current flags (no server hit)
        table.rows().invalidate().draw(false); // keep current page

        // Optional: visually indicate active mode
        $('#btnUpdateStock')
                .toggleClass('btn-warning', isUpdateOpening)
                .toggleClass('btn-primary', !isUpdateOpening);
        $('#btnUpdateCrStock')
                .toggleClass('btn-warning', isUpdateClosing)
                .toggleClass('btn-primary', !isUpdateClosing);
    };

    $('#btnUpdateStock').on('click', function () {
        if ($('#REPORT_GODOWN_ID').length && parseInt($('#REPORT_GODOWN_ID').val()) === 0) {
            toastr.warning("Please select a specific Godown to update stock. Updates cannot be performed in Consolidated All-Godowns mode.", "Select Godown", {closeButton: true, tapToDismiss: false});
            return;
        }
        // Opening mode toggles; Closing mode must be off
        isUpdateOpening = !isUpdateOpening;
        if (isUpdateOpening)
            isUpdateClosing = false;
        refreshMode();
    });

    $('#btnUpdateCrStock').on('click', function () {
        if ($('#REPORT_GODOWN_ID').length && parseInt($('#REPORT_GODOWN_ID').val()) === 0) {
            toastr.warning("Please select a specific Godown to update stock. Updates cannot be performed in Consolidated All-Godowns mode.", "Select Godown", {closeButton: true, tapToDismiss: false});
            return;
        }
        // Closing mode toggles; Opening mode must be off
        isUpdateClosing = !isUpdateClosing;
        if (isUpdateClosing)
            isUpdateOpening = false;
        refreshMode();
    });

// Optional: hard reload from server on refresh icon
    $('#btnRefresh').on('click', function () {
        table.ajax.reload(null, false); // keep page
    });

    $(document).on('change', '#REPORT_GODOWN_ID', function () {
        if (table) {
            table.ajax.reload();
        }
    });

</script>