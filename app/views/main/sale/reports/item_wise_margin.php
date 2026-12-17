<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked ' . ' value="1" ' : ' value="0" ';
}

require view_path . "/global/head.php";

$page_name = "Sale";

?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4><?=$page_name?> Item Wise Margin Datewise Report</h4>
                    <h6>Manage Your <?=$page_name?> Item Wise Margin Report</h6>
                    <div class="alert alert-info" style="margin-top: 10px; padding: 8px 12px; font-size: 13px; border-radius: 4px;">
                        <i class="fa fa-info-circle"></i> <strong>Note:</strong> Margin Amount = Taxable Amount - Cost Amount
                    </div>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" id="generate-pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" id="generate-excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>

        </div>
        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">

            <div class="col-xl-2 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="TOTAL_ITEM">0.00</h3>
                    <p>Items</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="ITEM_TOTAL">0.00</h3>
                    <p>Taxable</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="TOTAL_DISCOUNT">0.00</h3>
                    <p>Tax</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="TOTAL_TAX">0.00</h3>
                    <p>Total Amount</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="TOTAL_AMOUNT">0.00</h3>
                    <p>Cost</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="TOTAL_MARGIN">0.00</h3>
                    <p>Total Margin</p>
                </div>
            </div>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px; margin-top: -15px;">
            <div class="card-header" style="padding: 10px;">
                <div class="row align-items-end">
                    <div class="col-lg-10">
                        <div class="row">
                            <div class="<?= settings::isGodownEnabled() ? 'col-md-3' : 'col-md-4' ?>">
                                <label class="form-label">Choose Date </label>
                                <div class="input-icon-start position-relative">
                                    <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy" readonly>
                                    <span class="input-icon-left">
                                        <i class="ti ti-calendar"></i>
                                    </span>
                                </div>
                            </div>
                            <?php if (settings::isGodownEnabled()) { ?>
                            <div class="col-md-3">
                                <label class="form-label">Location / Godown</label>
                                <select class="form-control" id="REPORT_GODOWN_ID">
                                    <option value="0">All Locations</option>
                                    <?php foreach (Session::LocationList() as $loc) { ?>
                                        <option value="<?= $loc['ID'] ?>" <?= ($loc['ID'] == Session::getActiveGodownId()) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($loc['GODOWN_NAME']) ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                            <?php } ?>

                            <div class="<?= settings::isGodownEnabled() ? 'col-md-3' : 'col-md-4' ?>">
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
                                                "Item name",
                                                "Invoice Count",
                                                "Issued Qty",
                                                "Item Total",
                                                "Trade Discunt",
                                                "Cash Discount",
                                                "Taxable",
                                                "Tax",
                                                "Total Amount",
                                                "Total Cost",
                                                "Margin",
                                                "Margin %",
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
                                <?php if (Session::isRreportConfig(2, $report_config)) { ?> <th class="text-end" style="width: 50px;">Invoice Count</th> <?php } ?>
                                <?php if (Session::isRreportConfig(3, $report_config)) { ?> <th class="text-end" style="width: 50px;">Issued Qty</th> <?php } ?>
                                <?php if (Session::isRreportConfig(4, $report_config)) { ?> <th class="text-end" style="width: 50px;">Item Total</th> <?php } ?>
                                <?php if (Session::isRreportConfig(5, $report_config)) { ?> <th class="text-end" style="width: 50px;">Trade Discount</th> <?php } ?>
                                <?php if (Session::isRreportConfig(6, $report_config)) { ?> <th class="text-end" style="width: 50px;">Cash Discount</th> <?php } ?>
                                <?php if (Session::isRreportConfig(8, $report_config)) { ?> <th class="text-end" style="width: 50px;">Taxable</th> <?php } ?>
                                <?php if (Session::isRreportConfig(7, $report_config)) { ?> <th class="text-end" style="width: 50px;">Tax</th> <?php } ?>
                                <?php if (Session::isRreportConfig(9, $report_config)) { ?> <th class="text-end" style="width: 50px;">Total Amount</th> <?php } ?>
                                <?php if (Session::isRreportConfig(10, $report_config)) { ?> <th class="text-end" style="width: 50px;">Total Cost</th> <?php } ?>
                                <?php if (Session::isRreportConfig(11, $report_config)) { ?> <th class="text-end" style="width: 50px;">Margin</th> <?php } ?>
                                <?php if (Session::isRreportConfig(12, $report_config)) { ?> <th class="text-end" style="width: 50px;">Margin %</th> <?php } ?>
                                <?php if (Session::isRreportConfig(13, $report_config)) { ?> <th class="text-end" style="width: 50px;">Action</th> <?php } ?>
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
    col_invoice_count = config  === null ? 1 : parseInt(config[2]);
    col_qnty = config           === null ? 1 : parseInt(config[3]);
    col_item_total = config     === null ? 1 : parseInt(config[4]);
    col_discountt = config      === null ? 1 : parseInt(config[5]);
    col_discountc = config      === null ? 1 : parseInt(config[6]);
    col_tax = config            === null ? 1 : parseInt(config[7]);
    col_taxable = config        === null ? 1 : parseInt(config[8]);
    col_total_amount = config   === null ? 1 : parseInt(config[9]);
    col_total_cost = config     === null ? 1 : parseInt(config[10]);
    col_margin = config         === null ? 1 : parseInt(config[11]);
    col_margin_p = config       === null ? 1 : parseInt(config[12]);
    col_action = config         === null ? 1 : parseInt(config[13]);

    let masterList = [];
    let filteredList = [];
    
    $(document).ready(() => {
        $("#generate_report").on("click", function (e) {
            e.preventDefault();
            load_data_by_date();
        });
        load_data_by_date();
        changetabledata();
        save_dataset_column();
        setupAutoDateRefresh();

        $("#REPORT_GODOWN_ID").on("change", function () {
            load_data_by_date();
        });

        // Item filter change event
        $("#PARTY_FILTER").on("change", function () {
            filterByItem();
        });
        
               
        $('#generate-pdf').click(function () {
            generatePDF();
        });

        $('#generate-excel').click(function () {
            exportTableToExcel();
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
                url: "/api/tbl_config/setdata/<?=strtoupper(str_replace(' ', '_', $page_name));?>_ITEM_WISE_MARGIN",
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

    
    
    
        // Function to populate item dropdown from masterList
    function populateItemFilter() {
        const itemFilter = $("#PARTY_FILTER");
        itemFilter.empty();
        itemFilter.append('<option value="">All Items</option>');

        // Get unique items from masterList
        const uniqueItems = [...new Set(masterList.map(item => item.ITEM_NAME))];

        // Sort items alphabetically
        uniqueItems.sort((a, b) => a.localeCompare(b));

        // Populate dropdown
        uniqueItems.forEach(itemName => {
            itemFilter.append(`<option value="${itemName}">${itemName}</option>`);
        });
    }

    // Function to filter data by selected item
    function filterByItem() {
        const selectedItem = $("#PARTY_FILTER").val();

        if (selectedItem === "") {
            // Show all items
            filteredList = [...masterList];
        } else {
            // Filter by selected item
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
            url: "/api/voucher_report/sale_item_wise_margin",
            type: "POST",
            data: {
                START_DATE: array[0],
                END_DATE: array[1],
                GODOWN_ID: $('#REPORT_GODOWN_ID').val() || 0
            },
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

        // Use filteredList instead of masterList
        for (let i = 0; i < filteredList.length; i++) {
            let row = filteredList[i];
            let newRow = [];
            
            


            if (col_sl === 1)
                newRow.push(i + 1);
            if (col_item_name === 1)
                newRow.push(row.ITEM_NAME);
            if (col_invoice_count === 1)
                newRow.push(parseInt(row.INVOICE_COUNT));
            if (col_qnty === 1)
                newRow.push(Number(row.ISSUED_QTY) || 0);
            if (col_item_total === 1)
                newRow.push(parseFloat(row.ITEM_TOTAL_EXCL_TAX).toFixed(2));
            if (col_discountt === 1)
                newRow.push(parseFloat(row.TOTAL_TREAD_DISC).toFixed(2));
            if (col_discountc === 1)
                newRow.push(parseFloat(row.TOTAL_CASH_DISC).toFixed(2));
            if (col_taxable === 1)
                newRow.push(parseFloat(row.TOTAL_CASH_DISC_EXCL_TAX).toFixed(2));
            if (col_tax === 1)
                newRow.push(parseFloat(row.TOTAL_TAX_AMOUNT).toFixed(2));
            if (col_total_amount === 1)
                newRow.push(parseFloat(row.TOTAL_AMOUNT_INCL_TAX).toFixed(2));
            if (col_total_cost === 1)
                newRow.push(parseFloat(row.COST_TOTAL_EXCL_TAX).toFixed(2));
            if (col_margin === 1)
                newRow.push(parseFloat(row.PROFIT_AMOUNT).toFixed(2));
            let marginPercent = 0;
            if (col_margin_p === 1)
            if (parseFloat(row.COST_TOTAL_EXCL_TAX) > 0) {
                marginPercent = (parseFloat(row.PROFIT_AMOUNT) / parseFloat(row.COST_TOTAL_EXCL_TAX)) * 100;
            }
            newRow.push(marginPercent.toFixed(2) + "%");
            if (col_action === 1) {
                newRow.push(`<td>
                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a href="/<?= strtolower(str_replace(' ', '_', $page_name));?>/item_details/${row.PRICING_ID}" class="dropdown-item"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">View Details</a>
                    </li>								
                </ul>
            </td>`);
            }

            let addedNode = table.row.add(newRow).draw().node();

            $(addedNode).attr('title', `Double-click on the view details`);
            $(addedNode).on('dblclick', function () {
                window.location = "/<?= strtolower(str_replace(' ', '_', $page_name));?>/item_details/" + row.PRICING_ID;
            });

            let colIndex = 0;
            if (col_sl === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-center');
                colIndex++;
            }

            if (col_item_name === 1) {
                colIndex++;
            }

            if (col_invoice_count === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-center');
                colIndex++;
            }

            if (col_qnty === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_item_total === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }


            if (col_discountt === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_discountc === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }
            
            
            if (col_taxable === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }
            
            if (col_tax === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_total_amount === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_total_cost === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_margin === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }
            if (col_margin_p === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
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
        let item_total = filteredList.reduce((acc, row) => acc + (parseFloat(row.ITEM_TOTAL_EXCL_TAX) || 0), 0);
        let tdiscount_total = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_TREAD_DISC) || 0), 0);
        let cdiscount_total = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_CASH_DISC) || 0), 0);
        let discount_total = tdiscount_total+cdiscount_total;
        let tax_able = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_CASH_DISC_EXCL_TAX) || 0), 0);
        let tax_total = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_TAX_AMOUNT) || 0), 0);
        let total_amount = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_AMOUNT) || 0), 0);
        let total_cost = filteredList.reduce((acc, row) => acc + (parseFloat(row.COST_TOTAL_EXCL_TAX) || 0), 0);
        let total_margin = filteredList.reduce((acc, row) => acc + (parseFloat(row.PROFIT_AMOUNT) || 0), 0);

        let amounts = [parseInt(item_count), tax_able.toFixed(2), tax_total.toFixed(2), total_amount.toFixed(2), total_cost.toFixed(2), total_margin.toFixed(2)];
        $('.counters').each((index, elem) => $(elem).attr('data-count', amounts[index]));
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
        doc.text('<?=strtoupper(str_replace(' ', ' ', $page_name));?> ITEM WISE MARGIN REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(16);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        doc.setFontSize(10);
        doc.text(`Date From: ${fromDate}`, 14, 30);
        doc.text(`Date To: ${toDate}`, doc.internal.pageSize.getWidth() - 14, 30, {align: 'right'});

        const startY = 35;

        // Build columns dynamically based on config
        const columns = [];
        const numericKeys = [
            'INVOICE_COUNT', 'QNTY_BILLED', 'ITEM_TOTAL_EXCL_TAX', 'TOTAL_TREAD_DISC',
            'TOTAL_CASH_DISC_EXCL_TAX', 'BILLED_AMOUNT_EXCL_TAX', 'TOTAL_TAX_AMOUNT',
            'TOTAL_AMOUNT_INCL_TAX', 'COST_TOTAL_EXCL_TAX', 'PROFIT_AMOUNT', 'MARGIN_PERCENT'
        ];
        if (col_sl) columns.push({header: 'SL NO', dataKey: 'sl_no'});
        if (col_item_name) columns.push({header: 'Item Name', dataKey: 'ITEM_NAME'});
        if (col_invoice_count) columns.push({header: 'Invoice Count', dataKey: 'INVOICE_COUNT'});
        if (col_qnty) columns.push({header: 'Issued Qty', dataKey: 'QNTY_BILLED'});
        if (col_item_total) columns.push({header: 'Item Total', dataKey: 'ITEM_TOTAL_EXCL_TAX'});
        if (col_discountt) columns.push({header: 'Trade Discount', dataKey: 'TOTAL_TREAD_DISC'});
        if (col_discountc) columns.push({header: 'Cash Discount', dataKey: 'TOTAL_CASH_DISC_EXCL_TAX'});
        if (col_taxable) columns.push({header: 'Taxable', dataKey: 'BILLED_AMOUNT_EXCL_TAX'});
        if (col_tax) columns.push({header: 'Tax', dataKey: 'TOTAL_TAX_AMOUNT'});
        if (col_total_amount) columns.push({header: 'Total Amount', dataKey: 'TOTAL_AMOUNT_INCL_TAX'});
        if (col_total_cost) columns.push({header: 'Total Cost', dataKey: 'COST_TOTAL_EXCL_TAX'});
        if (col_margin) columns.push({header: 'Margin', dataKey: 'PROFIT_AMOUNT'});
        if (col_margin_p) columns.push({header: 'Margin %', dataKey: 'MARGIN_PERCENT'});

        // Build row data
        const rows = filteredList.map((item, index) => {
            const row = {};
            if (col_sl) row.sl_no = index + 1;
            if (col_item_name) row.ITEM_NAME = item.ITEM_NAME;
            if (col_invoice_count) row.INVOICE_COUNT = parseInt(item.INVOICE_COUNT) || 0;
            if (col_qnty) row.QNTY_BILLED = parseFloat(item.QNTY_BILLED || 0).toFixed(2);
            if (col_item_total) row.ITEM_TOTAL_EXCL_TAX = parseFloat(item.ITEM_TOTAL_EXCL_TAX || 0).toFixed(2);
            if (col_discountt) row.TOTAL_TREAD_DISC = parseFloat(item.TOTAL_TREAD_DISC || 0).toFixed(2);
            if (col_discountc) row.TOTAL_CASH_DISC_EXCL_TAX = parseFloat(item.TOTAL_CASH_DISC_EXCL_TAX || 0).toFixed(2);
            if (col_taxable) row.BILLED_AMOUNT_EXCL_TAX = parseFloat(item.BILLED_AMOUNT_EXCL_TAX || 0).toFixed(2);
            if (col_tax) row.TOTAL_TAX_AMOUNT = parseFloat(item.TOTAL_TAX_AMOUNT || 0).toFixed(2);
            if (col_total_amount) row.TOTAL_AMOUNT_INCL_TAX = parseFloat(item.TOTAL_AMOUNT_INCL_TAX || 0).toFixed(2);
            if (col_total_cost) row.COST_TOTAL_EXCL_TAX = parseFloat(item.COST_TOTAL_EXCL_TAX || 0).toFixed(2);
            if (col_margin) row.PROFIT_AMOUNT = parseFloat(item.PROFIT_AMOUNT || 0).toFixed(2);
            if (col_margin_p) {
                let marginPercent = 0;
                if (parseFloat(item.COST_TOTAL_EXCL_TAX) > 0) {
                    marginPercent = (parseFloat(item.PROFIT_AMOUNT) / parseFloat(item.COST_TOTAL_EXCL_TAX)) * 100;
                }
                row.MARGIN_PERCENT = marginPercent.toFixed(2) + "%";
            }
            return row;
        });

        // Compute totals for all visible numeric fields
        const totals = {};
        if (col_invoice_count)
            totals.INVOICE_COUNT = filteredList.reduce((a, b) => a + (parseInt(b.INVOICE_COUNT) || 0), 0);
        if (col_qnty)
            totals.QNTY_BILLED = filteredList.reduce((a, b) => a + (parseFloat(b.QNTY_BILLED) || 0), 0).toFixed(2);
        if (col_item_total)
            totals.ITEM_TOTAL_EXCL_TAX = filteredList.reduce((a, b) => a + (parseFloat(b.ITEM_TOTAL_EXCL_TAX) || 0), 0).toFixed(2);
        if (col_discountt)
            totals.TOTAL_TREAD_DISC = filteredList.reduce((a, b) => a + (parseFloat(b.TOTAL_TREAD_DISC) || 0), 0).toFixed(2);
        if (col_discountc)
            totals.TOTAL_CASH_DISC_EXCL_TAX = filteredList.reduce((a, b) => a + (parseFloat(b.TOTAL_CASH_DISC_EXCL_TAX) || 0), 0).toFixed(2);
        if (col_taxable)
            totals.BILLED_AMOUNT_EXCL_TAX = filteredList.reduce((a, b) => a + (parseFloat(b.BILLED_AMOUNT_EXCL_TAX) || 0), 0).toFixed(2);
        if (col_tax)
            totals.TOTAL_TAX_AMOUNT = filteredList.reduce((a, b) => a + (parseFloat(b.TOTAL_TAX_AMOUNT) || 0), 0).toFixed(2);
        if (col_total_amount)
            totals.TOTAL_AMOUNT_INCL_TAX = filteredList.reduce((a, b) => a + (parseFloat(b.TOTAL_AMOUNT_INCL_TAX) || 0), 0).toFixed(2);
        if (col_total_cost)
            totals.COST_TOTAL_EXCL_TAX = filteredList.reduce((a, b) => a + (parseFloat(b.COST_TOTAL_EXCL_TAX) || 0), 0).toFixed(2);
        if (col_margin)
            totals.PROFIT_AMOUNT = filteredList.reduce((a, b) => a + (parseFloat(b.PROFIT_AMOUNT) || 0), 0).toFixed(2);
        // Margin % total is not meaningful as a sum, so leave blank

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
                case 'ITEM_TOTAL_EXCL_TAX':
                    footRow.push(totals.ITEM_TOTAL_EXCL_TAX || '');
                    break;
                case 'TOTAL_TREAD_DISC':
                    footRow.push(totals.TOTAL_TREAD_DISC || '');
                    break;
                case 'TOTAL_CASH_DISC_EXCL_TAX':
                    footRow.push(totals.TOTAL_CASH_DISC_EXCL_TAX || '');
                    break;
                case 'BILLED_AMOUNT_EXCL_TAX':
                    footRow.push(totals.BILLED_AMOUNT_EXCL_TAX || '');
                    break;
                case 'TOTAL_TAX_AMOUNT':
                    footRow.push(totals.TOTAL_TAX_AMOUNT || '');
                    break;
                case 'TOTAL_AMOUNT_INCL_TAX':
                    footRow.push(totals.TOTAL_AMOUNT_INCL_TAX || '');
                    break;
                case 'COST_TOTAL_EXCL_TAX':
                    footRow.push(totals.COST_TOTAL_EXCL_TAX || '');
                    break;
                case 'PROFIT_AMOUNT':
                    footRow.push(totals.PROFIT_AMOUNT || '');
                    break;
                case 'MARGIN_PERCENT':
                    footRow.push('');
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

        const fileName = `<?=strtoupper(str_replace(' ', '_', $page_name));?>_ITEM_WISE_MARGIN_REPORT_${fromDate}_to_${toDate}.pdf`;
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

        // Build columns dynamically based on config
        const columns = [];
        if (col_sl) columns.push('SL NO');
        if (col_item_name) columns.push('Item Name');
        if (col_invoice_count) columns.push('Invoice Count');
        if (col_qnty) columns.push('Issued Qty');
        if (col_item_total) columns.push('Item Total');
        if (col_discountt) columns.push('Trade Discount');
        if (col_discountc) columns.push('Cash Discount');
        if (col_taxable) columns.push('Taxable');
        if (col_tax) columns.push('Tax');
        if (col_total_amount) columns.push('Total Amount');
        if (col_total_cost) columns.push('Total Cost');
        if (col_margin) columns.push('Margin');
        if (col_margin_p) columns.push('Margin %');
        if (col_action) columns.push('Action');

        // Build row data from filteredList (not masterList)
        const rows = filteredList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            if (col_sl) row[columns[colIdx++]] = index + 1;
            if (col_item_name) row[columns[colIdx++]] = item.ITEM_NAME;
            if (col_invoice_count) row[columns[colIdx++]] = parseInt(item.INVOICE_COUNT) || 0;
            if (col_qnty) row[columns[colIdx++]] = parseFloat(item.QNTY_BILLED || 0).toFixed(2);
            if (col_item_total) row[columns[colIdx++]] = parseFloat(item.ITEM_TOTAL_EXCL_TAX || 0).toFixed(2);
            if (col_discountt) row[columns[colIdx++]] = parseFloat(item.TOTAL_TREAD_DISC || 0).toFixed(2);
            if (col_discountc) row[columns[colIdx++]] = parseFloat(item.TOTAL_CASH_DISC_EXCL_TAX || 0).toFixed(2);
            if (col_taxable) row[columns[colIdx++]] = parseFloat(item.BILLED_AMOUNT_EXCL_TAX || 0).toFixed(2);
            if (col_tax) row[columns[colIdx++]] = parseFloat(item.TOTAL_TAX_AMOUNT || 0).toFixed(2);
            if (col_total_amount) row[columns[colIdx++]] = parseFloat(item.TOTAL_AMOUNT_INCL_TAX || 0).toFixed(2);
            if (col_total_cost) row[columns[colIdx++]] = parseFloat(item.COST_TOTAL_EXCL_TAX || 0).toFixed(2);
            if (col_margin) row[columns[colIdx++]] = parseFloat(item.PROFIT_AMOUNT || 0).toFixed(2);
            if (col_margin_p) {
                let marginPercent = 0;
                if (parseFloat(item.COST_TOTAL_EXCL_TAX) > 0) {
                    marginPercent = (parseFloat(item.PROFIT_AMOUNT) / parseFloat(item.COST_TOTAL_EXCL_TAX)) * 100;
                }
                row[columns[colIdx++]] = marginPercent.toFixed(2) + "%";
            }
            if (col_action) row[columns[colIdx++]] = ""; // Action column is not exported
            return row;
        });

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});

        // Calculate totals based on config (use filteredList)
        const totals = [];
        let colIdx = 0;
        if (col_sl) totals.push('Total');
        if (col_item_name) totals.push('');
        if (col_invoice_count) totals.push(filteredList.reduce((acc, row) => acc + (parseInt(row.INVOICE_COUNT) || 0), 0));
        if (col_qnty) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.QNTY_BILLED) || 0), 0).toFixed(2));
        if (col_item_total) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.ITEM_TOTAL_EXCL_TAX) || 0), 0).toFixed(2));
        if (col_discountt) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_TREAD_DISC) || 0), 0).toFixed(2));
        if (col_discountc) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_CASH_DISC_EXCL_TAX) || 0), 0).toFixed(2));
        if (col_taxable) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.BILLED_AMOUNT_EXCL_TAX) || 0), 0).toFixed(2));
        if (col_tax) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_TAX_AMOUNT) || 0), 0).toFixed(2));
        if (col_total_amount) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_AMOUNT_INCL_TAX) || 0), 0).toFixed(2));
        if (col_total_cost) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.COST_TOTAL_EXCL_TAX) || 0), 0).toFixed(2));
        if (col_margin) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.PROFIT_AMOUNT) || 0), 0).toFixed(2));
        if (col_margin_p) totals.push('');
        if (col_action) totals.push('');

        // Add total row at the bottom
        XLSX.utils.sheet_add_aoa(worksheet, [totals], {origin: -1});

        // Apply right alignment to numeric columns (for supported viewers)
        columns.forEach((col, idx) => {
            if ([
                'Invoice Count', 'Issued Qty', 'Item Total', 'Trade Discount', 'Cash Discount',
                'Taxable', 'Tax', 'Total Amount', 'Total Cost', 'Margin'
            ].includes(col)) {
                const colLetter = XLSX.utils.encode_col(idx);
                const lastRow = rows.length + 1;
                worksheet[`${colLetter}${lastRow}`] = worksheet[`${colLetter}${lastRow}`] || {};
                worksheet[`${colLetter}${lastRow}`].s = {alignment: {horizontal: "right"}};
            }
        });

        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "<?= $page_name ?> Item Wise Margin");

        const fileName = `<?=strtoupper(str_replace(' ', '_', $page_name));?>_ITEM_WISE_MARGIN_${fromDate}_to_${toDate}.xlsx`;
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
