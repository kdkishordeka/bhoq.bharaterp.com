<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked ' . ' value="1" ' : ' value="0" ';
}
$ledger = $data["ledger"];

require view_path . "/global/head.php";

$page_name = "Sale";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4><?=$page_name?> party wise invoice</h4>
                    <h6>Party Name : <?= $ledger["LEDGER_NAME"] ?></h6>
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
                        <p>Item Total</p>
                    </div>
                </div>

                <div class="col-xl-2 col-sm-6 col-12">
                    <div class="card color-info bg-primary mb-4 text-end">
                        <h3 class="counters" id="TOTAL_DISCOUNT">0.00</h3>
                        <p>Discount</p>
                    </div>
                </div>

                <div class="col-xl-2 col-sm-6 col-12">
                    <div class="card color-info bg-primary mb-4 text-end">
                        <h3 class="counters" id="TOTAL_DISCOUNT">0.00</h3>
                        <p>Taxable</p>
                    </div>
                </div>

                <div class="col-xl-2 col-sm-6 col-12">
                    <div class="card color-info bg-primary mb-4 text-end">
                        <h3 class="counters" id="TOTAL_TAX">0.00</h3>
                        <p>Tax</p>
                    </div>
                </div>
                <div class="col-xl-2 col-sm-6 col-12">
                    <div class="card color-info bg-primary mb-4 text-end">
                        <h3 class="counters" id="TOTAL_AMOUNT">0.00</h3>
                        <p>Total Amount</p>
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
                                                "Quantity",
                                                "Item Total (Excl Tax)",
                                                "Trade Discunt",
                                                "Cash Discount",
                                                "Taxable",
                                                "Tax",
                                                "Total Amount",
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
                                <?php if (Session::isRreportConfig(0, $report_config)) { ?> <th class="text-center" style="width: 20px">Sl No</th><?php } ?>
                                <?php if (Session::isRreportConfig(1, $report_config)) { ?> <th>Item Name</th><?php } ?>
                                <?php if (Session::isRreportConfig(2, $report_config)) { ?> <th class="text-end" style="width: 100px;">Invoice Count</th><?php } ?>
                                <?php if (Session::isRreportConfig(3, $report_config)) { ?>
                                    <th class="text-end">Bill Qty</th>
                                    <th class="text-end">Free Qty</th>
                                    <th class="text-end">Issued Qty</th>
                                <?php } ?>
                                <?php if (Session::isRreportConfig(4, $report_config)) { ?> <th class="text-end" style="width: 100px;">Item Total</th><?php } ?>
                                <?php if (Session::isRreportConfig(5, $report_config)) { ?> <th class="text-end" style="width: 100px;">Discount</th><?php } ?>
                                <?php if (Session::isRreportConfig(6, $report_config)) { ?> <th class="text-end" style="width: 100px;">Taxable</th><?php } ?>
                                <?php if (Session::isRreportConfig(7, $report_config)) { ?> <th class="text-end" style="width: 100px;">Tax</th><?php } ?>
                                <?php if (Session::isRreportConfig(8, $report_config)) { ?> <th class="text-end" style="width: 100px;">Total Amount</th><?php } ?>
                                <?php if (Session::isRreportConfig(9, $report_config)) { ?> <th class="text-center" style="width: 15px;">Action</th><?php } ?>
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
    col_invoice_count = config === null ? 1 : parseInt(config[2]);
    col_billed_qnty = config === null ? 1 : parseInt(config[3]);
    const saleQuantityColumns = [
        {header: 'Bill Qty', dataKey: 'BILL_QTY'},
        {header: 'Free Qty', dataKey: 'FREE_QTY'},
        {header: 'Issued Qty', dataKey: 'ISSUED_QTY'}
    ];
    const sumSaleQuantity = (dataKey) => Number(masterList.reduce((total, row) => total + (Number(row[dataKey]) || 0), 0).toFixed(12));
    col_item_total = config === null ? 1 : parseInt(config[4]);
    col_discount = config === null ? 1 : parseInt(config[5]);
    col_taxable = config === null ? 1 : parseInt(config[6]);
    col_tax = config === null ? 1 : parseInt(config[7]);
    col_total_amount = config === null ? 1 : parseInt(config[8]);
    col_action = config === null ? 1 : parseInt(config[9]);

    let ledger = <?= json_encode($ledger) ?>;
    let masterList = [];

    $(document).ready(function () {
        loadDataByDate();
        save_dataset_column();
        changetabledata();
        setupAutoDateRefresh();

        $("#REPORT_GODOWN_ID").on("change", function () {
            loadDataByDate();
        });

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
    
    
    

    function setupAutoDateRefresh() {
        let debounceTimer;
        $("#DURATION_DATE").on('change input blur', function () {
            const dateRange = $(this).val();
            clearTimeout(debounceTimer);
            if (dateRange && dateRange.includes(' - ')) {
                debounceTimer = setTimeout(function () {
                    console.log('Date range changed, loading data...');
                    loadDataByDate();
                }, 500); // 500ms delay
            }
        });

        $("#DURATION_DATE").on('apply.daterangepicker', function (ev, picker) {
            console.log('Date range applied, loading data...');
            loadDataByDate();
        });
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
                url: "/api/tbl_config/setdata/<?=strtoupper(str_replace(' ', '_', $page_name));?>_PARTY_WISE_ITEM",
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
        const url = '/api/voucher_report/partywise_item';
        $.ajax({
            url: url,
            type: "POST",
            data: {
                START_DATE: array[0],
                END_DATE: array[1],
                VCH_TYPE: "<?=strtoupper(str_replace(' ', ' ', $page_name));?>",
                LEDGER_ID: ledger.ID,
                IO: "O",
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
    }

    function updateDataTable() {
        let table = $('.datatable').DataTable();
        table.clear();

        // Use filteredList instead of masterList
        for (let i = 0; i < filteredList.length; i++) {
            let row = filteredList[i];
            let newRow = [];

            // Dynamically build the row data
            if (col_sl === 1)
                newRow.push(i + 1);
            if (col_item_name === 1)
                newRow.push(row.ITEM_NAME);
            if (col_invoice_count === 1)
                newRow.push(row.INVOICE_COUNT);
            if (col_billed_qnty === 1)
                newRow.push(...saleQuantityColumns.map(({dataKey}) => Number(row[dataKey]) || 0));
            if (col_item_total === 1)
                newRow.push(parseFloat(row.ITEM_TOTAL_EXCL_TAX).toFixed(2));
            if (col_discount === 1)
                newRow.push(parseFloat(row.TOTAL_DISC_AMOUNT).toFixed(2));
            if (col_taxable === 1)
                newRow.push(parseFloat(row.TOTAL_AMOUNT_EXCL_TAX).toFixed(2));
            if (col_tax === 1)
                newRow.push(parseFloat(row.TOTAL_TAX_AMOUNT).toFixed(2));
            if (col_total_amount === 1)
                newRow.push(parseFloat(row.TOTAL_AMOUNT).toFixed(2));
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
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }            

            if (col_billed_qnty === 1) {
                saleQuantityColumns.forEach(() => {
                    table.cell(i, colIndex++).nodes().to$().addClass('text-end');
                });
            }            

            if (col_item_total === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }            

            if (col_discount === 1) {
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

            if (col_action === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-center');
            }
            
            $(addedNode).tooltip();
        }
        table.draw();
        updateCounters();
    }

    function updateCounters() {
        let invoiceCount = filteredList.length; // Count of invoices
        let totalItem = filteredList.reduce((acc, row) => acc + (parseFloat(row.ITEM_TOTAL_EXCL_TAX) || 0), 0);
        let totalDisc = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_DISC_AMOUNT) || 0), 0);
        let taxable = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_AMOUNT_EXCL_TAX) || 0), 0);
        let totalAdj = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_TAX_AMOUNT) || 0), 0);
        let totalGrand = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_AMOUNT) || 0), 0);

        let amounts = [parseInt(invoiceCount), totalItem.toFixed(2), totalDisc.toFixed(2), taxable.toFixed(2), totalAdj.toFixed(2), totalGrand.toFixed(2)];
        $('.counters').each((index, elem) => $(elem).attr('data-count', amounts[index]));
        countersTimer();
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
        const ledgerName = "<?= $ledger["LEDGER_NAME"] ?>";

        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('<?=strtoupper(str_replace(" ", " ", $page_name));?> REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(14);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        doc.setFontSize(12);
        doc.text(`Ledger: ${ledgerName}`, doc.internal.pageSize.getWidth() / 2, 32, {align: 'center'});

        doc.setFontSize(10);
        doc.text(`Date From: ${fromDate}`, 14, 38);
        doc.text(`Date To: ${toDate}`, doc.internal.pageSize.getWidth() - 14, 38, {align: 'right'});

        const startY = 43;

        // Build columns dynamically based on config
        const columns = [];
        const numericKeys = [
            ...saleQuantityColumns.map(({dataKey}) => dataKey),
            'ITEM_TOTAL_EXCL_TAX', 'TOTAL_DISC_AMOUNT', 'TOTAL_AMOUNT_EXCL_TAX', 'TOTAL_TAX_AMOUNT', 'TOTAL_AMOUNT'
        ];
        if (col_sl) columns.push({header: 'SL NO', dataKey: 'sl_no'});
        if (col_item_name) columns.push({header: 'Item Name', dataKey: 'ITEM_NAME'});
        if (col_invoice_count) columns.push({header: 'Invoice Count', dataKey: 'INVOICE_COUNT'});
        if (col_billed_qnty) columns.push(...saleQuantityColumns);
        if (col_item_total) columns.push({header: 'Item Total', dataKey: 'ITEM_TOTAL_EXCL_TAX'});
        if (col_discount) columns.push({header: 'Discount', dataKey: 'TOTAL_DISC_AMOUNT'});
        if (col_taxable) columns.push({header: 'Taxable', dataKey: 'TOTAL_AMOUNT_EXCL_TAX'});
        if (col_tax) columns.push({header: 'Tax', dataKey: 'TOTAL_TAX_AMOUNT'});
        if (col_total_amount) columns.push({header: 'Total Amount', dataKey: 'TOTAL_AMOUNT'});

        // Build row data
        const rows = masterList.map((item, index) => {
            const row = {};
            if (col_sl) row.sl_no = index + 1;
            if (col_item_name) row.ITEM_NAME = item.ITEM_NAME;
            if (col_invoice_count) row.INVOICE_COUNT = item.INVOICE_COUNT;
            if (col_billed_qnty) saleQuantityColumns.forEach(({dataKey}) => { row[dataKey] = Number(item[dataKey]) || 0; });
            if (col_item_total) row.ITEM_TOTAL_EXCL_TAX = parseFloat(item.ITEM_TOTAL_EXCL_TAX || 0).toFixed(2);
            if (col_discount) row.TOTAL_DISC_AMOUNT = parseFloat(item.TOTAL_DISC_AMOUNT || 0).toFixed(2);
            if (col_taxable) row.TOTAL_AMOUNT_EXCL_TAX = parseFloat(item.TOTAL_AMOUNT_EXCL_TAX || 0).toFixed(2);
            if (col_tax) row.TOTAL_TAX_AMOUNT = parseFloat(item.TOTAL_TAX_AMOUNT || 0).toFixed(2);
            if (col_total_amount) row.TOTAL_AMOUNT = parseFloat(item.TOTAL_AMOUNT || 0).toFixed(2);
            return row;
        });

        // Compute totals for all visible numeric fields
        const totals = {};
        if (col_invoice_count)
            totals.INVOICE_COUNT = masterList.reduce((a, b) => a + (parseInt(b.INVOICE_COUNT) || 0), 0);
        if (col_billed_qnty)
            saleQuantityColumns.forEach(({dataKey}) => { totals[dataKey] = sumSaleQuantity(dataKey); });
        if (col_item_total)
            totals.ITEM_TOTAL_EXCL_TAX = masterList.reduce((a, b) => a + (parseFloat(b.ITEM_TOTAL_EXCL_TAX) || 0), 0).toFixed(2);
        if (col_discount)
            totals.TOTAL_DISC_AMOUNT = masterList.reduce((a, b) => a + (parseFloat(b.TOTAL_DISC_AMOUNT) || 0), 0).toFixed(2);
        if (col_taxable)
            totals.TOTAL_AMOUNT_EXCL_TAX = masterList.reduce((a, b) => a + (parseFloat(b.TOTAL_AMOUNT_EXCL_TAX) || 0), 0).toFixed(2);
        if (col_tax)
            totals.TOTAL_TAX_AMOUNT = masterList.reduce((a, b) => a + (parseFloat(b.TOTAL_TAX_AMOUNT) || 0), 0).toFixed(2);
        if (col_total_amount)
            totals.TOTAL_AMOUNT = masterList.reduce((a, b) => a + (parseFloat(b.TOTAL_AMOUNT) || 0), 0).toFixed(2);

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
                case 'BILL_QTY':
                case 'FREE_QTY':
                case 'ISSUED_QTY':
                    footRow.push(totals[col.dataKey]);
                    break;
                case 'ITEM_TOTAL_EXCL_TAX':
                    footRow.push(totals.ITEM_TOTAL_EXCL_TAX || '');
                    break;
                case 'TOTAL_DISC_AMOUNT':
                    footRow.push(totals.TOTAL_DISC_AMOUNT || '');
                    break;
                case 'TOTAL_AMOUNT_EXCL_TAX':
                    footRow.push(totals.TOTAL_AMOUNT_EXCL_TAX || '');
                    break;
                case 'TOTAL_TAX_AMOUNT':
                    footRow.push(totals.TOTAL_TAX_AMOUNT || '');
                    break;
                case 'TOTAL_AMOUNT':
                    footRow.push(totals.TOTAL_AMOUNT || '');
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

        const fileName = `<?=strtoupper(str_replace(' ', '_', $page_name));?>_REPORT_${fromDate}_to_${toDate}.pdf`;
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
        if (col_billed_qnty) columns.push(...saleQuantityColumns.map(({header}) => header));
        if (col_item_total) columns.push('Item Total');
        if (col_discount) columns.push('Discount');
        if (col_taxable) columns.push('Taxable');
        if (col_tax) columns.push('Tax');
        if (col_total_amount) columns.push('Total Amount');

        // Build row data
        const rows = masterList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            if (col_sl) row[columns[colIdx++]] = index + 1;
            if (col_item_name) row[columns[colIdx++]] = item.ITEM_NAME;
            if (col_invoice_count) row[columns[colIdx++]] = item.INVOICE_COUNT;
            if (col_billed_qnty) {
                saleQuantityColumns.forEach(({dataKey}) => { row[columns[colIdx++]] = Number(item[dataKey]) || 0; });
            }
            if (col_item_total) row[columns[colIdx++]] = parseFloat(item.ITEM_TOTAL_EXCL_TAX || 0).toFixed(2);
            if (col_discount) row[columns[colIdx++]] = parseFloat(item.TOTAL_DISC_AMOUNT || 0).toFixed(2);
            if (col_taxable) row[columns[colIdx++]] = parseFloat(item.TOTAL_AMOUNT_EXCL_TAX || 0).toFixed(2);
            if (col_tax) row[columns[colIdx++]] = parseFloat(item.TOTAL_TAX_AMOUNT || 0).toFixed(2);
            if (col_total_amount) row[columns[colIdx++]] = parseFloat(item.TOTAL_AMOUNT || 0).toFixed(2);
            return row;
        });

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});

        // Calculate totals based on config
        const totals = [];
        let colIdx = 0;
        if (col_sl) totals.push('Total');
        if (col_item_name) totals.push('');
        if (col_invoice_count) totals.push(masterList.reduce((acc, row) => acc + (parseInt(row.INVOICE_COUNT) || 0), 0));
        if (col_billed_qnty) totals.push(...saleQuantityColumns.map(({dataKey}) => sumSaleQuantity(dataKey)));
        if (col_item_total) totals.push(masterList.reduce((acc, row) => acc + (parseFloat(row.ITEM_TOTAL_EXCL_TAX) || 0), 0).toFixed(2));
        if (col_discount) totals.push(masterList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_DISC_AMOUNT) || 0), 0).toFixed(2));
        if (col_taxable) totals.push(masterList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_AMOUNT_EXCL_TAX) || 0), 0).toFixed(2));
        if (col_tax) totals.push(masterList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_TAX_AMOUNT) || 0), 0).toFixed(2));
        if (col_total_amount) totals.push(masterList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_AMOUNT) || 0), 0).toFixed(2));

        // Add total row at the bottom
        XLSX.utils.sheet_add_aoa(worksheet, [totals], {origin: -1});

        // Apply right alignment to numeric columns (for supported viewers)
        columns.forEach((col, idx) => {
            if (['Invoice Count', 'Bill Qty', 'Free Qty', 'Issued Qty', 'Item Total', 'Discount', 'Taxable', 'Tax', 'Total Amount'].includes(col)) {
                const colLetter = XLSX.utils.encode_col(idx);
                const lastRow = rows.length + 1;
                worksheet[`${colLetter}${lastRow}`] = worksheet[`${colLetter}${lastRow}`] || {};
                worksheet[`${colLetter}${lastRow}`].s = {alignment: {horizontal: "right"}};
            }
        });

        // Add ledger name to the header row (above the table)
        XLSX.utils.sheet_add_aoa(worksheet, [
            [`Ledger Name: ${ledger.LEDGER_NAME}`]
        ], {origin: "A1"});

        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "<?= $page_name ?> Report");

        const fileName = `<?=strtoupper(str_replace(' ', '_', $page_name));?>_REPORT_${fromDate}_to_${toDate}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }


</script>
