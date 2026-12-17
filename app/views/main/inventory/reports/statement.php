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
                    <h4>Inventory Statement</h4>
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
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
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
            <div class="card-header">
                <div class="row align-items-end">
                    <div class="col-lg-10">
                        <div class="row">
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <div class="search-set">
                                        <div class="search-input">
                                            <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <div class="input-icon-start position-relative">
                                        <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd-mm-yyyy - dd-mm-yyyy" readonly>
                                        <span class="input-icon-left">
                                            <i class="ti ti-calendar"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-2">
                        <div class="mb-3 d-flex align-items-start gap-2">
                            <button class="btn btn-primary w-100" id="generate_report">Generate Report</button>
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
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Opening Value</span>
                                                    <input type="checkbox" id="option9" name="8" data-column="8" class="check" <?= checked(8, $report_config) ?>>
                                                    <label for="option9" class="checktoggle">	</label>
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
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Inward Value</span>
                                                    <input type="checkbox" id="option11" name="10" data-column="10" class="check" <?= checked(10, $report_config) ?>>
                                                    <label for="option11" class="checktoggle">	</label>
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
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Outward Value</span>
                                                    <input type="checkbox" id="option13" name="12" data-column="12" class="check" <?= checked(12, $report_config) ?>>
                                                    <label for="option13" class="checktoggle">	</label>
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
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Closing Value</span>
                                                    <input type="checkbox" id="option15" name="14" data-column="14" class="check" <?= checked(14, $report_config) ?>>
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
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead class="thead-light">
                            <tr>
                                <?php if (Session::isRreportConfig(0, $report_config)) { ?> <th style="width: 20px">Sl No</th><?php } ?>
                                <?php if (Session::isRreportConfig(1, $report_config)) { ?> <th>Item Name</th><?php } ?>
                                <?php if (Session::isRreportConfig(2, $report_config)) { ?> <th style="width: 100px;">Item Barcode</th><?php } ?>
                                <?php if (Session::isRreportConfig(3, $report_config)) { ?> <th style="width: 100px;">Category</th><?php } ?>
                                <?php if (Session::isRreportConfig(4, $report_config)) { ?> <th style="width: 100px;">Sub Category</th><?php } ?>
                                <?php if (Session::isRreportConfig(5, $report_config)) { ?> <th style="width: 100px;">Unit</th><?php } ?>
                                <?php if (Session::isRreportConfig(6, $report_config)) { ?> <th style="width: 100px;">Alt Unit</th><?php } ?>
                                <?php if (Session::isRreportConfig(7, $report_config)) { ?> <th class="text-end" style="width: 100px;">Opening Stock</th><?php } ?>
                                <?php if (Session::isRreportConfig(8, $report_config)) { ?> <th class="text-end" style="width: 100px;">Opening Value</th><?php } ?>
                                <?php if (Session::isRreportConfig(9, $report_config)) { ?> <th class="text-end" style="width: 100px;">Inward stock</th><?php } ?>
                                <?php if (Session::isRreportConfig(10, $report_config)) { ?> <th class="text-end" style="width: 100px;">Inward Value</th><?php } ?>
                                <?php if (Session::isRreportConfig(11, $report_config)) { ?> <th class="text-center" style="width: 15px;">Outward Stock</th><?php } ?>
                                <?php if (Session::isRreportConfig(12, $report_config)) { ?> <th class="text-center" style="width: 15px;">Outward Value</th><?php } ?>
                                <?php if (Session::isRreportConfig(13, $report_config)) { ?> <th class="text-center" style="width: 15px;">Closing Stock</th><?php } ?>
                                <?php if (Session::isRreportConfig(14, $report_config)) { ?> <th class="text-center" style="width: 15px;">Closing Value</th><?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>

    let config = <?php echo json_encode($report_config); ?>;
    col_sl = config === null ? 1 : parseInt(config[0]);
    col_item_name = config === null ? 1 : parseInt(config[1]);
    col_item_barcode = config === null ? 1 : parseInt(config[2]);
    col_category = config === null ? 1 : parseInt(config[3]);
    col_sub_category = config === null ? 1 : parseInt(config[4]);
    col_unit = config === null ? 1 : parseInt(config[5]);
    col_alt_unit = config === null ? 1 : parseInt(config[6]);
    col_opening_stock = config === null ? 1 : parseInt(config[7]);
    col_opening_value = config === null ? 1 : parseInt(config[8]);
    col_inward_stock = config === null ? 1 : parseInt(config[9]);
    col_inward_value = config === null ? 1 : parseInt(config[10]);
    col_outward_stock = config === null ? 1 : parseInt(config[11]);
    col_outward_value = config === null ? 1 : parseInt(config[12]);
    col_closing_stock = config === null ? 1 : parseInt(config[13]);
    col_closing_value = config === null ? 1 : parseInt(config[14]);

    let masterList = [];

    $(document).ready(function () {
        loadDataByDate();
        save_dataset_column();
        changetabledata();

        $("#generate_report").on("click", function (e) {
            e.preventDefault();
            loadDataByDate();
        });
    });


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
                url: "/api/tbl_config/setdata/SALE_DATEWISE",
                type: 'POST',
                data: $("#table_cloumns").serialize(),
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                datatype: "json",
                success: function (data) {
                    let resp = JSON.parse(data);
                    console.log(resp);
                }
            });
        });
    };


    function loadDataByDate() {
        const dateRange = $("#DURATION_DATE").val();
        if (!dateRange) {
            toastr.warning("Please enter a date range!", "Form validation", {closeButton: true, tapToDismiss: false});
            return;
        }
        const array = splitting_the_date_range(dateRange);
        if (!array) {
            toastr.warning("Invalid date range. Please enter a valid date range in the format MM/DD/YYYY - MM/DD/YYYY.", "Form validation", {closeButton: true, tapToDismiss: false});
            return;
        }
        $.ajax({
            url: "/api/inventory_reports/inventory_statement",
            type: "POST",
            data: {START_DATE: array[0], END_DATE: array[1]},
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
    }

    const updateDataTable = () => {
        let table = $('.datatable').DataTable();
        table.clear();

        for (let i = 0; i < masterList.length; i++) {
            let data = masterList[i];
            let newRow = [
                i + 1,
                data.ITEM_NAME,
                data.ITEM_CODE,
                data.GROUP_NAME,
                data.CATEGORY_NAME,
                data.UNIT,
                data.ALT_UNIT,
                data.OPENING_STOCK + ' ' + data.ALT_UNIT,
                (parseFloat(data.OPENING_STOCK) * parseFloat(data.PRICE_WITH_TAX_SU)).toFixed(2),
                data.INWARD_STOCK + ' ' + data.ALT_UNIT,
                parseFloat(data.INWARD_VALUE).toFixed(2),
                data.OUTWARD_STOCK + ' ' + data.ALT_UNIT,
                parseFloat(data.OUTWARD_VALUE).toFixed(2),
                data.CLOSING_STOCK + ' ' + data.ALT_UNIT,
                (parseFloat(data.CLOSING_STOCK) * parseFloat(data.PRICE_WITH_TAX_SU)).toFixed(2)
            ];

            table.row.add(newRow).draw().node();
            table.cell(i, 0).nodes().to$().addClass('text-center');
            table.cell(i, 7).nodes().to$().addClass('text-end');
            table.cell(i, 8).nodes().to$().addClass('text-end');
            table.cell(i, 9).nodes().to$().addClass('text-end');
            table.cell(i, 10).nodes().to$().addClass('text-end');
            table.cell(i, 11).nodes().to$().addClass('text-end');
            table.cell(i, 12).nodes().to$().addClass('text-end');
            table.cell(i, 13).nodes().to$().addClass('text-end');
            table.cell(i, 14).nodes().to$().addClass('text-end');
        }
        table.draw();
        updateCounters();
    };


    const updateCounters = () => {
        let item_count = masterList.length;
        let opening_stock = masterList.reduce((acc, row) => acc + (parseInt(row.OPENING_STOCK) || 0), 0);
        let inward_stock = masterList.reduce((acc, row) => acc + (parseInt(row.INWARD_STOCK) || 0), 0);
        let outward_stock = masterList.reduce((acc, row) => acc + (parseInt(row.OUTWARD_STOCK) || 0), 0);
        let closing_stock = masterList.reduce((acc, row) => acc + (parseInt(row.CLOSING_STOCK) || 0), 0);
        let amounts = [item_count, opening_stock, inward_stock, outward_stock, closing_stock];
        $('.counters').each((index, elem) => $(elem).attr('data-count', amounts[index]));
        countersTimer();
    };
</script>