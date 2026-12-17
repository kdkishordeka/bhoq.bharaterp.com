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
                    <h4><?=$page_name?> Party Summary</h4>
                    <h6>Manage Your <?=$page_name?> Report</h6>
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
                <div class="col-xl-2  col-lg-6 col-md-4 col-sm-6 col-12">
                    <div class="card color-info bg-primary mb-4">
                        <h3 class="counters">0.00</h3>
                        <p>Total Party</p>
                    </div>
                </div>
                <div class="col-xl-2  col-lg-6 col-md-4 col-sm-6 col-12">
                    <div class="card color-info bg-primary mb-4 text-end">
                        <h3 class="counters">0.00</h3>
                        <p>Total Invoice</p>
                    </div>
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 col-12">
                    <div class="card color-info bg-primary mb-4 text-end">
                        <h3 class="counters">0.00</h3>
                        <p>Item Total</p>
                    </div>
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 col-12">
                    <div class="card color-info bg-primary mb-4 text-end">
                        <h3 class="counters">0.00</h3>
                        <p>Discount</p>
                    </div>
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 col-12">
                    <div class="card color-info bg-primary mb-4 text-end">
                        <h3 class="counters">0.00</h3>
                        <p>Tax Amount</p>
                    </div>
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 col-12">
                    <div class="card color-info bg-primary mb-4 text-end">
                        <h3 class="counters">0.00</h3>
                        <p>Total Amount</p>
                    </div>
                </div>
            </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px; margin-top: -15px;">
            <div class="card-header" style="padding: 10px;">
                <div class="row align-items-end">
                    <div class="col-lg-10">
                        <div class="row">
                            
                            <div class="col-md-3">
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
                                <label class="form-label">Party</label>
                                <select class="form-control" id="PARTY_FILTER">
                                    <option value="">All Parties</option>
                                    <!-- Options will be populated dynamically -->
                                </select>
                            </div>


                            <div class="<?= settings::isGodownEnabled() ? 'col-md-3' : 'col-md-3' ?>">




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
                                                "Party Name",
                                                "Invoice",
                                                "Item",
                                                "Item Total",
                                                "Discount",
                                                "Taxable",
                                                "Tax",
                                                "Total Amount",
                                                "Extra Charged",
                                                "Adjustment",
                                                "Grand Total",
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
                              <?php if (Session::isRreportConfig(0, $report_config)) { ?> <th class="text-center" style="width: 15px">Sl No</th> <?php } ?>
                                <?php if (Session::isRreportConfig(1, $report_config)) { ?> <th>Ladger AC</th> <?php } ?>
                                <?php if (Session::isRreportConfig(2, $report_config)) { ?> <th style="width: 15px">Invoice Count</th> <?php } ?>
                                <?php if (Session::isRreportConfig(3, $report_config)) { ?> <th style="width: 15px">Item Count</th> <?php } ?>
                                <?php if (Session::isRreportConfig(4, $report_config)) { ?> <th class="text-end" style="width: 15px">Item Total</th> <?php } ?>
                                <?php if (Session::isRreportConfig(5, $report_config)) { ?> <th class="text-end" style="width: 15px">Discount</th> <?php } ?>
                                <?php if (Session::isRreportConfig(6, $report_config)) { ?> <th class="text-end" style="width: 15px">Taxable</th> <?php } ?>
                                <?php if (Session::isRreportConfig(7, $report_config)) { ?> <th class="text-end" style="width: 15px">Tax Amount</th> <?php } ?>
                                <?php if (Session::isRreportConfig(8, $report_config)) { ?> <th class="text-end" style="width: 15px">Total Amount</th> <?php } ?>
                                <?php if (Session::isRreportConfig(9, $report_config)) { ?> <th class="text-end" style="width: 15px">Extra Charged</th> <?php } ?>
                                <?php if (Session::isRreportConfig(10, $report_config)) { ?> <th class="text-end" style="width: 15px">Adjustment</th> <?php } ?>
                                <?php if (Session::isRreportConfig(11, $report_config)) { ?> <th class="text-end" style="width: 15px">Grand Total</th> <?php } ?>
                                <?php if (Session::isRreportConfig(12, $report_config)) { ?> <th class="text-center" style="width: 15px">Action</th> <?php } ?>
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
    col_ledger_ac = config === null ? 1 : parseInt(config[1]);
    col_inv_count = config === null ? 1 : parseInt(config[2]);
    col_qnty = config === null ? 1 : parseInt(config[3]);
    col_item_total = config === null ? 1 : parseInt(config[4]);
    col_discount = config === null ? 1 : parseInt(config[5]);
    col_taxable = config === null ? 1 : parseInt(config[6]);
    col_tax_amount = config === null ? 1 : parseInt(config[7]);
    col_total_amount = config === null ? 1 : parseInt(config[8]);
    col_extra_charged = config === null ? 1 : parseInt(config[9]);
    col_adjustment = config === null ? 1 : parseInt(config[10]);
    col_grand_total = config === null ? 1 : parseInt(config[11]);
    col_action = config === null ? 1 : parseInt(config[12]);
    

    let masterList = [];
    let filteredList = [];
    
    
    $(document).ready(() => {
        loadDataByDate();
        changetabledata();
        save_dataset_column();
        setupAutoDateRefresh();

                       
        $('#generate-pdf').click(function () {
            generatePDF();
        });

        $('#generate-excel').click(function () {
            exportTableToExcel();
        });

        $("#REPORT_GODOWN_ID").on("change", function () {
            loadDataByDate();
        });

        $("#PARTY_FILTER").on("change", function () {
            updateDataTable();
        });
        
        $("#search").on("keyup", function () {
            var value = $(this).val().toLowerCase();
            $('.datatable').DataTable().search(value).draw();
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
                url: "/api/tbl_config/setdata/<?=strtoupper(str_replace(' ', '_', $page_name));?>_PARTY_SUMMARY",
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

    const loadDataByDate = () => {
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
            url: "/api/voucher_report/party_summary",
            type: "POST",
            data: {
                START_DATE: array[0],
                END_DATE: array[1],
                VCH_TYPE: "<?=strtoupper(str_replace(' ', ' ', $page_name));?>",
                GODOWN_ID: $('#REPORT_GODOWN_ID').val() || 0
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now(),
                contentType: 'application/json'
            },
            success: (resp) => {
                let data = JSON.parse(resp);
                let success = parseInt(data.SUCCESS);
                if (success > 0) {
                    masterList = data.RS;
                    populatePartyFilter(); // <-- Add this line
                    updateDataTable();
                } else {
                    masterList = [];
                    populatePartyFilter(); // <-- Add this line
                    updateDataTable();
                }
            }
        });
    };

    const updateDataTable = () => {
        let table = $('.datatable').DataTable();
        table.clear();

        // Get selected party from filter
        const selectedParty = $("#PARTY_FILTER").val();

        // Filter masterList by selected party if any
        let filteredList = masterList;
        if (selectedParty) {
            filteredList = masterList.filter(row => row.LEDGER_NAME === selectedParty);
        }

        for (let i = 0; i < filteredList.length; i++) {
            let rowData = filteredList[i];

            let newRow = [];

            if (col_sl === 1)
                newRow.push(i + 1);
            if (col_ledger_ac === 1)
                newRow.push(rowData.LEDGER_NAME);
            if (col_inv_count === 1)
                newRow.push(`<div class="userimgname"><a href="/<?= strtolower(str_replace(' ', '_', $page_name));?>/partywise_invoice/${rowData.LEDGER_ID}">${parseInt(rowData.ID)} Nos</a></div>`);
            if (col_qnty === 1)
                newRow.push(`<div class="userimgname"><a href="/<?= strtolower(str_replace(' ', '_', $page_name));?>/partywise_item/${rowData.LEDGER_ID}">${parseInt(rowData.ITEM_COUNT)} Nos</a></div>`);
            if (col_item_total === 1)
                newRow.push(parseFloat(rowData.SUM_TREAD_DISCOUNT_EXCL_TAX).toFixed(2));
            if (col_discount === 1)
                newRow.push(parseFloat(rowData.CASH_DISC_AMOUNT).toFixed(2));
            
            if (col_taxable === 1)
                newRow.push(parseFloat(rowData.TAXABLE_VALUE).toFixed(2));
            
            if (col_tax_amount === 1)
                newRow.push(parseFloat(rowData.TAX_AMOUNT).toFixed(2));
            
            if (col_total_amount === 1)
                newRow.push(parseFloat(rowData.TOTAL_AMOUNT).toFixed(2));
            
            if (col_extra_charged === 1)
                newRow.push(parseFloat(rowData.EXTRA_CHARGE).toFixed(2));
            
            if (col_adjustment === 1)
                newRow.push(parseFloat(rowData.ADJUSTMENT).toFixed(2));
            
            if (col_grand_total === 1)
                newRow.push(parseFloat(rowData.GRAND_TOTAL).toFixed(2));
            if(col_action === 1)
                newRow.push(`<td class="text-center">
                                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                                </a>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a href="/<?= strtolower(str_replace(' ', '_', $page_name));?>/partywise_invoice/${rowData.LEDGER_ID}" class="dropdown-item"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">Partywise Invoice</a>
                                    </li>
                                    <li>
                                        <a href="/<?= strtolower(str_replace(' ', '_', $page_name));?>/partywise_item/${rowData.LEDGER_ID}" class="dropdown-item"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">Partywise Item</a>
                                    </li>								
                                </ul>
                            </td>`);
            
            table.row.add(newRow).draw().node();
            let colIndex = 0;
            if (col_sl === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-center');
                colIndex++;
            }

            if (col_ledger_ac === 1) {
                colIndex++;
            }

            if (col_qnty === 1) {
                colIndex++;
            }

            if (col_inv_count === 1) {
                colIndex++;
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

            if (col_tax_amount === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_total_amount === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_extra_charged === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_adjustment === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_grand_total === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-end');
                colIndex++;
            }

            if (col_action === 1) {
                table.cell(i, colIndex).nodes().to$().addClass('text-center');
                colIndex++;
            }
        }
        table.draw();
        updateCounters();
    };

    const updateCounters = () => {
        const invoiceCount = masterList.length;
        const totalQnty = masterList.reduce((acc, row) => acc + (parseInt(row.ID) || 0), 0);
        const itemTotal = masterList.reduce((acc, row) => acc + (parseFloat(row.SUM_BILLED_AMOUNT) || 0), 0).toFixed(2);
        const totalDiscount = masterList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_DISC_AMOUNT) || 0), 0).toFixed(2);
        const totalTax = masterList.reduce((acc, row) => acc + (parseFloat(row.TAX_AMOUNT) || 0), 0).toFixed(2);
        const grandTotal = masterList.reduce((acc, row) => acc + (parseFloat(row.GRAND_TOTAL) || 0), 0).toFixed(2);

        const countersData = [
            invoiceCount,
            totalQnty,
            itemTotal,
            totalDiscount,
            totalTax,
            grandTotal
        ];
        $('.counters').each((index, elem) => {
            $(elem).attr('data-count', countersData[index]);
        });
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
        doc.text('<?=strtoupper(str_replace(" ", " ", $page_name));?> PARTY SUMMARY REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(16);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        doc.setFontSize(10);
        doc.text(`Date From: ${fromDate}`, 14, 30);
        doc.text(`Date To: ${toDate}`, doc.internal.pageSize.getWidth() - 14, 30, {align: 'right'});

        const startY = 35;

        // Build columns dynamically based on config
        const columns = [];
        const numericKeys = [
            'INVOICE_COUNT', 'ITEM_COUNT', 'ITEM_TOTAL', 'DISCOUNT', 'TAXABLE', 'TAX_AMOUNT',
            'TOTAL_AMOUNT', 'EXTRA_CHARGED', 'ADJUSTMENT', 'GRAND_TOTAL'
        ];
        if (col_sl) columns.push({header: 'SL NO', dataKey: 'sl_no'});
        if (col_ledger_ac) columns.push({header: 'Ledger A/C', dataKey: 'LEDGER_NAME'});
        if (col_inv_count) columns.push({header: 'Invoice Count', dataKey: 'INVOICE_COUNT'});
        if (col_qnty) columns.push({header: 'Item Count', dataKey: 'ITEM_COUNT'});
        if (col_item_total) columns.push({header: 'Item Total', dataKey: 'ITEM_TOTAL'});
        if (col_discount) columns.push({header: 'Discount', dataKey: 'DISCOUNT'});
        if (col_taxable) columns.push({header: 'Taxable', dataKey: 'TAXABLE'});
        if (col_tax_amount) columns.push({header: 'Tax Amount', dataKey: 'TAX_AMOUNT'});
        if (col_total_amount) columns.push({header: 'Total Amount', dataKey: 'TOTAL_AMOUNT'});
        if (col_extra_charged) columns.push({header: 'Extra Charged', dataKey: 'EXTRA_CHARGED'});
        if (col_adjustment) columns.push({header: 'Adjustment', dataKey: 'ADJUSTMENT'});
        if (col_grand_total) columns.push({header: 'Grand Total', dataKey: 'GRAND_TOTAL'});

        // Get selected party from filter
        const selectedParty = $("#PARTY_FILTER").val();
        let filteredList = masterList;
        if (selectedParty) {
            filteredList = masterList.filter(row => row.LEDGER_NAME === selectedParty);
        }

        // Build row data
        const rows = filteredList.map((item, index) => {
            const row = {};
            if (col_sl) row.sl_no = index + 1;
            if (col_ledger_ac) row.LEDGER_NAME = item.LEDGER_NAME;
            if (col_inv_count) row.INVOICE_COUNT = parseInt(item.ID) || 0;
            if (col_qnty) row.ITEM_COUNT = parseInt(item.ITEM_COUNT) || 0;
            if (col_item_total) row.ITEM_TOTAL = parseFloat(item.SUM_TREAD_DISCOUNT_EXCL_TAX || 0).toFixed(2);
            if (col_discount) row.DISCOUNT = parseFloat(item.CASH_DISC_AMOUNT || 0).toFixed(2);
            if (col_taxable) row.TAXABLE = parseFloat(item.TAXABLE_VALUE || 0).toFixed(2);
            if (col_tax_amount) row.TAX_AMOUNT = parseFloat(item.TAX_AMOUNT || 0).toFixed(2);
            if (col_total_amount) row.TOTAL_AMOUNT = parseFloat(item.TOTAL_AMOUNT || 0).toFixed(2);
            if (col_extra_charged) row.EXTRA_CHARGED = parseFloat(item.EXTRA_CHARGE || 0).toFixed(2);
            if (col_adjustment) row.ADJUSTMENT = parseFloat(item.ADJUSTMENT || 0).toFixed(2);
            if (col_grand_total) row.GRAND_TOTAL = parseFloat(item.GRAND_TOTAL || 0).toFixed(2);
            return row;
        });

        // Compute totals for all visible numeric fields
        const totals = {};
        if (col_inv_count)
            totals.INVOICE_COUNT = filteredList.reduce((a, b) => a + (parseInt(b.ID) || 0), 0);
        if (col_qnty)
            totals.ITEM_COUNT = filteredList.reduce((a, b) => a + (parseInt(b.ITEM_COUNT) || 0), 0);
        if (col_item_total)
            totals.ITEM_TOTAL = filteredList.reduce((a, b) => a + (parseFloat(b.SUM_TREAD_DISCOUNT_EXCL_TAX) || 0), 0).toFixed(2);
        if (col_discount)
            totals.DISCOUNT = filteredList.reduce((a, b) => a + (parseFloat(b.CASH_DISC_AMOUNT) || 0), 0).toFixed(2);
        if (col_taxable)
            totals.TAXABLE = filteredList.reduce((a, b) => a + (parseFloat(b.TAXABLE_VALUE) || 0), 0).toFixed(2);
        if (col_tax_amount)
            totals.TAX_AMOUNT = filteredList.reduce((a, b) => a + (parseFloat(b.TAX_AMOUNT) || 0), 0).toFixed(2);
        if (col_total_amount)
            totals.TOTAL_AMOUNT = filteredList.reduce((a, b) => a + (parseFloat(b.TOTAL_AMOUNT) || 0), 0).toFixed(2);
        if (col_extra_charged)
            totals.EXTRA_CHARGED = filteredList.reduce((a, b) => a + (parseFloat(b.EXTRA_CHARGE) || 0), 0).toFixed(2);
        if (col_adjustment)
            totals.ADJUSTMENT = filteredList.reduce((a, b) => a + (parseFloat(b.ADJUSTMENT) || 0), 0).toFixed(2);
        if (col_grand_total)
            totals.GRAND_TOTAL = filteredList.reduce((a, b) => a + (parseFloat(b.GRAND_TOTAL) || 0), 0).toFixed(2);

        // Build footer row
        const footRow = [];
        columns.forEach(col => {
            switch (col.dataKey) {
                case 'sl_no':
                    footRow.push('Total');
                    break;
                case 'LEDGER_NAME':
                    footRow.push('');
                    break;
                case 'INVOICE_COUNT':
                    footRow.push(totals.INVOICE_COUNT || '');
                    break;
                case 'ITEM_COUNT':
                    footRow.push(totals.ITEM_COUNT || '');
                    break;
                case 'ITEM_TOTAL':
                    footRow.push(totals.ITEM_TOTAL || '');
                    break;
                case 'DISCOUNT':
                    footRow.push(totals.DISCOUNT || '');
                    break;
                case 'TAXABLE':
                    footRow.push(totals.TAXABLE || '');
                    break;
                case 'TAX_AMOUNT':
                    footRow.push(totals.TAX_AMOUNT || '');
                    break;
                case 'TOTAL_AMOUNT':
                    footRow.push(totals.TOTAL_AMOUNT || '');
                    break;
                case 'EXTRA_CHARGED':
                    footRow.push(totals.EXTRA_CHARGED || '');
                    break;
                case 'ADJUSTMENT':
                    footRow.push(totals.ADJUSTMENT || '');
                    break;
                case 'GRAND_TOTAL':
                    footRow.push(totals.GRAND_TOTAL || '');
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

        const fileName = `<?=strtoupper(str_replace(' ', '_', $page_name));?>_PARTY_SUMMARY_REPORT_${fromDate}_to_${toDate}.pdf`;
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
        if (col_ledger_ac) columns.push('Ledger A/C');
        if (col_inv_count) columns.push('Invoice Count');
        if (col_qnty) columns.push('Item Count');
        if (col_item_total) columns.push('Item Total');
        if (col_discount) columns.push('Discount');
        if (col_taxable) columns.push('Taxable');
        if (col_tax_amount) columns.push('Tax Amount');
        if (col_total_amount) columns.push('Total Amount');
        if (col_extra_charged) columns.push('Extra Charged');
        if (col_adjustment) columns.push('Adjustment');
        if (col_grand_total) columns.push('Grand Total');
        if (col_action) columns.push('Action');

        // Get selected party from filter
        const selectedParty = $("#PARTY_FILTER").val();
        let filteredList = masterList;
        if (selectedParty) {
            filteredList = masterList.filter(row => row.LEDGER_NAME === selectedParty);
        }

        // Build row data
        const rows = filteredList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            if (col_sl) row[columns[colIdx++]] = index + 1;
            if (col_ledger_ac) row[columns[colIdx++]] = item.LEDGER_NAME;
            if (col_inv_count) row[columns[colIdx++]] = parseInt(item.ID) || 0;
            if (col_qnty) row[columns[colIdx++]] = parseInt(item.ITEM_COUNT) || 0;
            if (col_item_total) row[columns[colIdx++]] = parseFloat(item.SUM_TREAD_DISCOUNT_EXCL_TAX || 0).toFixed(2);
            if (col_discount) row[columns[colIdx++]] = parseFloat(item.CASH_DISC_AMOUNT || 0).toFixed(2);
            if (col_taxable) row[columns[colIdx++]] = parseFloat(item.TAXABLE_VALUE || 0).toFixed(2);
            if (col_tax_amount) row[columns[colIdx++]] = parseFloat(item.TAX_AMOUNT || 0).toFixed(2);
            if (col_total_amount) row[columns[colIdx++]] = parseFloat(item.TOTAL_AMOUNT || 0).toFixed(2);
            if (col_extra_charged) row[columns[colIdx++]] = parseFloat(item.EXTRA_CHARGE || 0).toFixed(2);
            if (col_adjustment) row[columns[colIdx++]] = parseFloat(item.ADJUSTMENT || 0).toFixed(2);
            if (col_grand_total) row[columns[colIdx++]] = parseFloat(item.GRAND_TOTAL || 0).toFixed(2);
            if (col_action) row[columns[colIdx++]] = ""; // Action column is not exported
            return row;
        });

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});

        // Calculate totals based on config (use filteredList)
        const totals = [];
        let colIdx = 0;
        if (col_sl) totals.push('Total');
        if (col_ledger_ac) totals.push('');
        if (col_inv_count) totals.push(filteredList.reduce((acc, row) => acc + (parseInt(row.ID) || 0), 0));
        if (col_qnty) totals.push(filteredList.reduce((acc, row) => acc + (parseInt(row.ITEM_COUNT) || 0), 0));
        if (col_item_total) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.SUM_TREAD_DISCOUNT_EXCL_TAX) || 0), 0).toFixed(2));
        if (col_discount) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.CASH_DISC_AMOUNT) || 0), 0).toFixed(2));
        if (col_taxable) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.TAXABLE_VALUE) || 0), 0).toFixed(2));
        if (col_tax_amount) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.TAX_AMOUNT) || 0), 0).toFixed(2));
        if (col_total_amount) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_AMOUNT) || 0), 0).toFixed(2));
        if (col_extra_charged) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.EXTRA_CHARGE) || 0), 0).toFixed(2));
        if (col_adjustment) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.ADJUSTMENT) || 0), 0).toFixed(2));
        if (col_grand_total) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.GRAND_TOTAL) || 0), 0).toFixed(2));
        if (col_action) totals.push('');

        // Add total row at the bottom
        XLSX.utils.sheet_add_aoa(worksheet, [totals], {origin: -1});

        // Apply right alignment to numeric columns (for supported viewers)
        columns.forEach((col, idx) => {
            if ([
                'Invoice Count', 'Item Count', 'Item Total', 'Discount', 'Taxable', 'Tax Amount',
                'Total Amount', 'Extra Charged', 'Adjustment', 'Grand Total'
            ].includes(col)) {
                const colLetter = XLSX.utils.encode_col(idx);
                const lastRow = rows.length + 1;
                worksheet[`${colLetter}${lastRow}`] = worksheet[`${colLetter}${lastRow}`] || {};
                worksheet[`${colLetter}${lastRow}`].s = {alignment: {horizontal: "right"}};
            }
        });

        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "<?= $page_name ?> Party Summary");

        const fileName = `<?=strtoupper(str_replace(' ', '_', $page_name));?>_PARTY_SUMMARY_${fromDate}_to_${toDate}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }
    
    
    function populatePartyFilter() {
        const partySet = new Set(masterList.map(row => row.LEDGER_NAME));
        const $partyFilter = $("#PARTY_FILTER");
        $partyFilter.empty().append('<option value="">All Parties</option>');
        Array.from(partySet).sort().forEach(name => {
            $partyFilter.append(`<option value="${name}">${name}</option>`);
        });
    }


    
    
    
 
    const rowClicked = (row) => {
            window.location = "/<?= strtolower(str_replace(' ', '_', $page_name));?>/partywise_invoice/" + row.LEDGER_ID;
    };
    
    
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
