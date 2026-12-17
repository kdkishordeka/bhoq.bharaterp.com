<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked ' . ' value="1" ' : ' value="0" ';
}

require view_path . "/global/head.php";

$page_name = "Stock Adjustment Out";

?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4><?=$page_name?> Item Summary Report</h4>
                    <h6>Manage Your <?=$page_name?> Item Summary Report</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" id="generate-pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" id="generate-excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
                <li class="">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>

        </div>
        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">

            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="TOTAL_ITEM">0.00</h3>
                    <p>Items</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="TOTAL_ADJUSTMENT">0.00</h3>
                    <p>Adjustments</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="TOTAL_QTY">0.00</h3>
                    <p>Total Qty Out</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="TOTAL_VALUE">0.00</h3>
                    <p>Stock Value</p>
                </div>
            </div>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px; margin-top: -15px;">
            <div class="card-header" style="padding: 10px;">
                <div class="row align-items-end">
                    <div class="col-lg-10">
                        <div class="row">
                            <div class="col-md-4">
                                <label class="form-label">Choose DateÂ </label>
                                <div class="input-icon-start position-relative">
                                    <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy" readonly>
                                    <span class="input-icon-left">
                                        <i class="ti ti-calendar"></i>
                                    </span>
                                </div>
                            </div>


                            <div class="col-md-4">
                                <label class="form-label">Item List</label>
                                <select class="form-control" id="PARTY_FILTER">
                                    <option value="">All Item</option>
                                    <!-- Options will be populated dynamically -->
                                </select>
                            </div>


                            <div class="col-md-3">




                                <label class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" value=""  placeholder="Search">
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-2">
                        <div class="d-flex align-items-end gap-2 justify-content-end">

                            <div class="layout-hide-box">
                                <a href="javascript:void(0);" class="layout-box" style="margin-left: 10px;"><i data-feather="layout" class="feather-search"></i></a>
                                <form id="table_columns">
                                    <div class="layout-drop-item card">
                                        <div class="drop-item-head">
                                            <h5>Want to manage report?</h5>
                                            <p>Please drag and drop your columns to reorder your table and enable/disable visibility as you wish.</p>
                                        </div>
                                        <ul id="sortable-columns">
                                            <?php
                                            $columns = [
                                                "Serial No",
                                                "Item Name",
                                                "Item Code",
                                                "Godown",
                                                "Adjustment Count",
                                                "Total Qty Out",
                                                "Unit",
                                                "Stock Value",
                                                "Average Rate",
                                                "Last Adjustment",
                                                "Action"
                                            ];
                                            foreach ($columns as $index => $label) {
                                                ?>
                                                <li class="sortable-item">
                                                    <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                        <span class="status-label">
                                                            <i data-feather="menu" class="feather-menu"></i> <?= htmlspecialchars($label) ?>
                                                        </span>
                                                        <input type="checkbox" 
                                                               id="option<?= $index ?>" 
                                                               name="<?= $index ?>" 
                                                               data-column="<?= $index ?>" 
                                                               class="check" 
    <?= checked($index, $report_config) ?>>
                                                        <label for="option<?= $index ?>" class="checktoggle"></label>
                                                    </div>
                                                </li>
<?php } ?>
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
                                <?php if (Session::isRreportConfig(0, $report_config)) { ?> <th class="text-center" style="width: 15px;">Sl No</th> <?php } ?>
                                <?php if (Session::isRreportConfig(1, $report_config)) { ?> <th>Item Name</th> <?php } ?>
                                <?php if (Session::isRreportConfig(2, $report_config)) { ?> <th>Item Code</th> <?php } ?>
                                <?php if (Session::isRreportConfig(3, $report_config)) { ?> <th>Godown</th> <?php } ?>
                                <?php if (Session::isRreportConfig(4, $report_config)) { ?> <th class="text-end" style="width: 50px;">Adjustment Count</th> <?php } ?>
                                <?php if (Session::isRreportConfig(5, $report_config)) { ?> <th class="text-end" style="width: 50px;">Total Qty Out</th> <?php } ?>
                                <?php if (Session::isRreportConfig(6, $report_config)) { ?> <th style="width: 50px;">Unit</th> <?php } ?>
                                <?php if (Session::isRreportConfig(7, $report_config)) { ?> <th class="text-end" style="width: 50px;">Stock Value</th> <?php } ?>
                                <?php if (Session::isRreportConfig(8, $report_config)) { ?> <th class="text-end" style="width: 50px;">Average Rate</th> <?php } ?>
                                <?php if (Session::isRreportConfig(9, $report_config)) { ?> <th style="width: 50px;">Last Adjustment</th> <?php } ?>
                                <?php if (Session::isRreportConfig(10, $report_config)) { ?> <th class="text-end" style="width: 50px;">Action</th> <?php } ?>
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
    col_sl = config             === null ? 1 : parseInt(config[0]);
    col_item_name = config      === null ? 1 : parseInt(config[1]);
    col_item_code = config      === null ? 1 : parseInt(config[2]);
    col_godown = config         === null ? 1 : parseInt(config[3]);
    col_adjustment_count = config === null ? 1 : parseInt(config[4]);
    col_total_qty = config      === null ? 1 : parseInt(config[5]);
    col_unit = config           === null ? 1 : parseInt(config[6]);
    col_stock_value = config    === null ? 1 : parseInt(config[7]);
    col_avg_rate = config       === null ? 1 : parseInt(config[8]);
    col_last_adjustment = config === null ? 1 : parseInt(config[9]);
    col_action = config         === null ? 1 : parseInt(config[10]);

    let masterList = [];
    let filteredList = [];

    const num = (value) => parseFloat(value || 0) || 0;
    const stockQty = (row) => num(row.QNTY_BILLED);
    const stockValue = (row) => num(row.STOCK_VALUE || row.COST_TOTAL_EXCL_TAX || row.ITEM_TOTAL_EXCL_TAX || row.TOTAL_AMOUNT_EXCL_TAX || row.TOTAL_AMOUNT);
    const averageRate = (row) => stockQty(row) > 0 ? stockValue(row) / stockQty(row) : 0;
    const lastAdjustmentDate = (row) => num(row.LAST_ADJUSTMENT_ON) > 0 ? millisToDate(num(row.LAST_ADJUSTMENT_ON) * 1000) : "";
    
    $(document).ready(() => {
        load_data_by_date();
        changetabledata();
        save_dataset_column();
        setupAutoDateRefresh();
        
        
        $('#generate-pdf').click(function () {
            generatePDF();
        });

        $('#generate-excel').click(function () {
            exportTableToExcel();
        });

        // Item filter change event
        $("#PARTY_FILTER").on("change", function () {
            filterByItem();
        });

        $("#search").on("keyup", function () {
            var value = $(this).val().toLowerCase();
            $('.datatable').DataTable().search(value).draw();
        });
    });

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
                url: "/api/tbl_config/setdata/<?=strtoupper(str_replace(' ', '_', $page_name));?>_ITEM_SUMMARY",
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
                    let resp = JSON.parse(data);
                    console.log(resp);
                    location.reload();
                },
                error: function (jqXHR, textStatus, errorThrown) {
                    console.error("Error:", textStatus, errorThrown);
                }
            });
        });
    };
    
    
    
    function setupAutoDateRefresh() {
        let debounceTimer;
        $("#DURATION_DATE").on('change input blur', function () {
            const dateRange = $(this).val();
            clearTimeout(debounceTimer);
            if (dateRange && dateRange.includes(' - ')) {
                debounceTimer = setTimeout(function () {
                    console.log('Date range changed, loading data...');
                    load_data_by_date();
                }, 500); // 500ms delay
            }
        });

        $("#DURATION_DATE").on('apply.daterangepicker', function (ev, picker) {
            console.log('Date range applied, loading data...');
            load_data_by_date();
        });
    }

    
    
    function populateItemFilter() {
        const itemFilter = $("#PARTY_FILTER");
        itemFilter.empty();
        itemFilter.append('<option value="">All Items</option>');
        const uniqueItems = [...new Set(masterList.map(item => item.ITEM_NAME))];
        uniqueItems.sort((a, b) => a.localeCompare(b));
        uniqueItems.forEach(itemName => {
            itemFilter.append(`<option value="${itemName}">${itemName}</option>`);
        });
    }

    function filterByItem() {
        const selectedItem = $("#PARTY_FILTER").val();
        if (selectedItem === "") {
            filteredList = [...masterList];
        } else {
            filteredList = masterList.filter(item => item.ITEM_NAME === selectedItem);
        }
        updateDataTable();
    }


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

    const load_data_by_date = () => {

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
            url: "/api/voucher_report/item_summary",
            type: "POST",
            data: {START_DATE: array[0], END_DATE: array[1], VCH_TYPE: "<?=strtoupper(str_replace(' ', ' ', $page_name));?>", IO: "OUT"},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                let data = JSON.parse(resp);
                let success = parseInt(data.SUCCESS);
                if (success > 0) {
                    masterList = data.RS;
                    filteredList = [...masterList];
                    populateItemFilter();
                    updateDataTable();
                } else {
                    masterList = [];
                    filteredList = [];
                    populateItemFilter();
                    updateDataTable();
                }
            }
        });
    };

    const updateDataTable = () => {
        let table = $('.datatable').DataTable();
        table.clear();

        for (let i = 0; i < filteredList.length; i++) {
            let row = filteredList[i];
            let newRow = [];

            if (col_sl === 1)
                newRow.push(i + 1);
            if (col_item_name === 1)
                newRow.push(row.ITEM_NAME || '');
            if (col_item_code === 1)
                newRow.push(row.ITEM_CODE || '');
            if (col_godown === 1)
                newRow.push(row.GODOWN_NAME || '');
            if (col_adjustment_count === 1)
                newRow.push(parseInt(row.INVOICE_COUNT || 0));
            if (col_total_qty === 1)
                newRow.push(stockQty(row).toFixed(2));
            if (col_unit === 1)
                newRow.push(row.UNIT || '');
            if (col_stock_value === 1)
                newRow.push(stockValue(row).toFixed(2));
            if (col_avg_rate === 1)
                newRow.push(averageRate(row).toFixed(2));
            if (col_last_adjustment === 1)
                newRow.push(lastAdjustmentDate(row));
            if (col_action === 1) {
                newRow.push(`<td>
                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a href="/stock_adj_out/item_details/${row.PRICING_ID}" class="dropdown-item"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">View Details</a>
                    </li>								
                </ul>
            </td>`);
            }

            let addedNode = table.row.add(newRow).draw().node();

            $(addedNode).attr('title', `Double-click to view adjustment item details`);
            $(addedNode).on('dblclick', function () {
                window.location = "/stock_adj_out/item_details/" + row.PRICING_ID;
            });

            let colIndex = 0;
            if (col_sl === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-center');
                colIndex++;
            }

            if (col_item_name === 1) {
                colIndex++;
            }

            if (col_item_code === 1) {
                colIndex++;
            }

            if (col_godown === 1) {
                colIndex++;
            }

            if (col_adjustment_count === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_total_qty === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_unit === 1) {
                colIndex++;
            }

            if (col_stock_value === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_avg_rate === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_last_adjustment === 1) {
                colIndex++;
            }

            if (col_action === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-center');
            }
            $(addedNode).tooltip();
        }
        table.draw();
        updateCounters();
    };

    const updateCounters = () => {
        let item_count = filteredList.length;
        let adjustment_count = filteredList.reduce((acc, row) => acc + (parseInt(row.INVOICE_COUNT) || 0), 0);
        let total_qty = filteredList.reduce((acc, row) => acc + stockQty(row), 0);
        let total_value = filteredList.reduce((acc, row) => acc + stockValue(row), 0);

        let amounts = [parseInt(item_count), adjustment_count, total_qty.toFixed(2), total_value.toFixed(2)];
        $('.counters').each((index, elem) => $(elem).attr('data-count', amounts[index] || 0));
        countersTimer();
    };


    function generatePDF() {
        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('landscape', 'mm', 'a4');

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

        const fromDate = array[0];
        const toDate = array[1];
        const companyName = "<?= Session::getCompanyName() ?>";

        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('<?=strtoupper(str_replace(' ', ' ', $page_name));?> ITEM SUMMARY REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(16);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        doc.setFontSize(10);
        doc.text(`Date From: ${fromDate}`, 14, 30);
        doc.text(`Date To: ${toDate}`, doc.internal.pageSize.getWidth() - 14, 30, {align: 'right'});

        const startY = 35;

        const columns = [];
        const numericKeys = ['INVOICE_COUNT', 'QNTY_BILLED', 'STOCK_VALUE', 'AVG_RATE'];
        if (col_sl) columns.push({header: 'SL NO', dataKey: 'sl_no'});
        if (col_item_name) columns.push({header: 'Item Name', dataKey: 'ITEM_NAME'});
        if (col_item_code) columns.push({header: 'Item Code', dataKey: 'ITEM_CODE'});
        if (col_godown) columns.push({header: 'Godown', dataKey: 'GODOWN_NAME'});
        if (col_adjustment_count) columns.push({header: 'Adjustment Count', dataKey: 'INVOICE_COUNT'});
        if (col_total_qty) columns.push({header: 'Total Qty Out', dataKey: 'QNTY_BILLED'});
        if (col_unit) columns.push({header: 'Unit', dataKey: 'UNIT'});
        if (col_stock_value) columns.push({header: 'Stock Value', dataKey: 'STOCK_VALUE'});
        if (col_avg_rate) columns.push({header: 'Average Rate', dataKey: 'AVG_RATE'});
        if (col_last_adjustment) columns.push({header: 'Last Adjustment', dataKey: 'LAST_ADJUSTMENT'});

        const rows = filteredList.map((item, index) => {
            const row = {};
            if (col_sl) row.sl_no = index + 1;
            if (col_item_name) row.ITEM_NAME = item.ITEM_NAME || '';
            if (col_item_code) row.ITEM_CODE = item.ITEM_CODE || '';
            if (col_godown) row.GODOWN_NAME = item.GODOWN_NAME || '';
            if (col_adjustment_count) row.INVOICE_COUNT = parseInt(item.INVOICE_COUNT) || 0;
            if (col_total_qty) row.QNTY_BILLED = stockQty(item).toFixed(2);
            if (col_unit) row.UNIT = item.UNIT || '';
            if (col_stock_value) row.STOCK_VALUE = stockValue(item).toFixed(2);
            if (col_avg_rate) row.AVG_RATE = averageRate(item).toFixed(2);
            if (col_last_adjustment) row.LAST_ADJUSTMENT = lastAdjustmentDate(item);
            return row;
        });

        const totals = {};
        if (col_adjustment_count)
            totals.INVOICE_COUNT = filteredList.reduce((a, b) => a + (parseInt(b.INVOICE_COUNT) || 0), 0);
        if (col_total_qty)
            totals.QNTY_BILLED = filteredList.reduce((a, b) => a + stockQty(b), 0).toFixed(2);
        if (col_stock_value)
            totals.STOCK_VALUE = filteredList.reduce((a, b) => a + stockValue(b), 0).toFixed(2);

        // Build footer row
        const footRow = [];
        columns.forEach(col => {
            switch (col.dataKey) {
                case 'sl_no':
                    footRow.push('Total');
                    break;
                case 'INVOICE_COUNT':
                    footRow.push(totals.INVOICE_COUNT || '');
                    break;
                case 'QNTY_BILLED':
                    footRow.push(totals.QNTY_BILLED || '');
                    break;
                case 'STOCK_VALUE':
                    footRow.push(totals.STOCK_VALUE || '');
                    break;
                default:
                    footRow.push('');
            }
        });

        // Set column styles for right alignment of numeric columns
        const columnStyles = {};
        columns.forEach((col, idx) => {
            if (numericKeys.includes(col.dataKey)) {
                columnStyles[idx] = {halign: 'right'};
            }
        });

        doc.autoTable({
            columns: columns,
            body: rows,
            startY: startY,
            styles: {fontSize: 8, lineWidth: 0.1, lineColor: [0, 0, 0]},
            theme: 'striped',
            headStyles: {fillColor: [221, 221, 221], textColor: 0},
            alternateRowStyles: {fillColor: [245, 245, 245]},
            foot: [footRow],
            footStyles: {fillColor: [245, 245, 245], textColor: 0, fontStyle: 'bold', halign: 'right'},
            columnStyles: columnStyles
        });

        const fileName = `<?=strtoupper(str_replace(' ', '_', $page_name));?>_ITEM_SUMMARY_REPORT_${fromDate}_to_${toDate}.pdf`;
        doc.save(fileName);
    }

    function exportTableToExcel() {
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

        const fromDate = array[0];
        const toDate = array[1];

        const columns = [];
        if (col_sl) columns.push('SL NO');
        if (col_item_name) columns.push('Item Name');
        if (col_item_code) columns.push('Item Code');
        if (col_godown) columns.push('Godown');
        if (col_adjustment_count) columns.push('Adjustment Count');
        if (col_total_qty) columns.push('Total Qty Out');
        if (col_unit) columns.push('Unit');
        if (col_stock_value) columns.push('Stock Value');
        if (col_avg_rate) columns.push('Average Rate');
        if (col_last_adjustment) columns.push('Last Adjustment');
        if (col_action) columns.push('Action');

        const rows = filteredList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            if (col_sl) row[columns[colIdx++]] = index + 1;
            if (col_item_name) row[columns[colIdx++]] = item.ITEM_NAME || '';
            if (col_item_code) row[columns[colIdx++]] = item.ITEM_CODE || '';
            if (col_godown) row[columns[colIdx++]] = item.GODOWN_NAME || '';
            if (col_adjustment_count) row[columns[colIdx++]] = parseInt(item.INVOICE_COUNT) || 0;
            if (col_total_qty) row[columns[colIdx++]] = stockQty(item).toFixed(2);
            if (col_unit) row[columns[colIdx++]] = item.UNIT || '';
            if (col_stock_value) row[columns[colIdx++]] = stockValue(item).toFixed(2);
            if (col_avg_rate) row[columns[colIdx++]] = averageRate(item).toFixed(2);
            if (col_last_adjustment) row[columns[colIdx++]] = lastAdjustmentDate(item);
            if (col_action) row[columns[colIdx++]] = "";
            return row;
        });

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});

        const totals = [];
        if (col_sl) totals.push('Total');
        if (col_item_name) totals.push('');
        if (col_item_code) totals.push('');
        if (col_godown) totals.push('');
        if (col_adjustment_count) totals.push(filteredList.reduce((acc, row) => acc + (parseInt(row.INVOICE_COUNT) || 0), 0));
        if (col_total_qty) totals.push(filteredList.reduce((acc, row) => acc + stockQty(row), 0).toFixed(2));
        if (col_unit) totals.push('');
        if (col_stock_value) totals.push(filteredList.reduce((acc, row) => acc + stockValue(row), 0).toFixed(2));
        if (col_avg_rate) totals.push('');
        if (col_last_adjustment) totals.push('');
        if (col_action) totals.push('');

        // Add total row at the bottom
        XLSX.utils.sheet_add_aoa(worksheet, [totals], {origin: -1});

        // Apply right alignment to numeric columns (for supported viewers)
        columns.forEach((col, idx) => {
            if ([
                'Adjustment Count', 'Total Qty Out', 'Stock Value', 'Average Rate'
            ].includes(col)) {
                const colLetter = XLSX.utils.encode_col(idx);
                const lastRow = rows.length + 1;
                worksheet[`${colLetter}${lastRow}`] = worksheet[`${colLetter}${lastRow}`] || {};
                worksheet[`${colLetter}${lastRow}`].s = {alignment: {horizontal: "right"}};
            }
        });

        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "<?= $page_name ?> Item Summary");

        const fileName = `<?=strtoupper(str_replace(' ', '_', $page_name));?>_ITEM_SUMMARY_${fromDate}_to_${toDate}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }

    const millisToDate = (longDate) => {
        // Check if longDate is a valid number
        if (isNaN(longDate) || typeof longDate !== 'number') {
            return "00-00-0000";
        }

        var date = new Date(longDate);


        // Check if the created date is valid
        if (isNaN(date.getTime())) {
            return "00-00-0000";
        }

        var day = ("0" + date.getDate()).slice(-2);
        var month = ("0" + (date.getMonth() + 1)).slice(-2); // Months are zero-based
        var year = date.getFullYear();

        var formattedDate = day + '-' + month + '-' + year;

        return formattedDate;
    };


</script>

