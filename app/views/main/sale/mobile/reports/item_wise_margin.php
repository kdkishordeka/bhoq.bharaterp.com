<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}

require view_path . "/global/head_mobile.php";

$page_name = "Sale";

?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="summary-card-wrapper">
            <div class="page-title d-flex justify-content-between align-items-center" style="margin-bottom: 10px;">
                <h4><?=$page_name?> Item Wise Margin</h4>
                <ul class="table-top-head d-flex list-unstyled mb-0">
                    <li class="me-2">
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" id="generate-pdf">
                            <img src="/assets/img/icons/pdf.svg" alt="img">
                        </a>
                    </li>
                    <li class="me-2">
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" id="generate-excel">
                            <img src="/assets/img/icons/excel.svg" alt="img">
                        </a>
                    </li>
                    <li>
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header">
                            <i class="ti ti-chevron-up"></i>
                        </a>
                    </li>
                </ul>
            </div>
            <ul class="summary-list">
                <li class="summary-item">
                    <h3 class="counters" id="TOTAL_LEDGER">0</h3>
                    <p>Total Invoice</p>
                </li>
                <?php if (Session::isRreportConfig(4, $report_config)) { ?>
                    <li class="summary-item">
                        <h3 class="counters" id="TOTAL_DEBIT">0</h3>
                        <p>Item Total</p>
                    </li>
                <?php } ?>

                <?php if (Session::isRreportConfig(5, $report_config)) { ?>
                    <li class="summary-item">
                        <h3 class="counters" id="TOTAL_DISC">0</h3>
                        <p>Discount</p>
                    </li>
                <?php } ?>

                <?php if (Session::isRreportConfig(6, $report_config)) { ?>
                    <li class="summary-item">
                        <h3 class="counters" id="TOTAL_TAXABLE">0</h3>
                        <p>Taxable Amount</p>
                    </li>
                <?php } ?>

                <?php if (Session::isRreportConfig(7, $report_config)) { ?>
                    <li class="summary-item">
                        <h3 class="counters" id="TOTAL_CREDIT">0.00</h3>
                        <p>Tax</p>
                    </li>
                <?php } ?>

                <li class="summary-item">
                    <h3 class="counters" id="TOTAL_MARGIN">0.00</h3>
                    <p>Total Margin</p>
                </li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header">
                <div class="row">
                    <div class="col-md-2 mb-2" style="margin-bottom: 0px;">
                        <label class="form-label d-flex justify-content-between align-items-center">
                            Choose Date
                            <div class="layout-hide-box">
                                <a href="javascript:void(0);" class="layout-box" style="width: 200px; height: 25px;">Customised Column</a>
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
                                                "Invoice Count",
                                                "Qnty",
                                                "Item Total",
                                                "Trade Discount",
                                                "Cash Discount",
                                                "Taxable",
                                                "Tax Amount",
                                                "Total Amount",
                                                "Total Cost",
                                                "Margin",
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
                        </label>
                        <div class="input-icon-start position-relative">
                            <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy" readonly>
                            <span class="input-icon-left">
                                <i class="ti ti-calendar"></i>
                            </span>
                        </div>
                    </div>
                    
                    <div class="col-md-3"  style="margin-bottom: 0px;">
                        <input type="text" class="form-control" id="search" value=""  placeholder="Search">
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <!-- Mobile List View -->
                <div class="mobile-list-view">
                    <ul id="mobile-list-container">
                        <!-- List items will be populated by JavaScript -->
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    let config = <?php echo json_encode($report_config); ?>;
    col_sl = config === null ? 1 : parseInt(config[0]);
    col_item_name = config === null ? 1 : parseInt(config[1]);
    col_invoice_count = config === null ? 1 : parseInt(config[2]);
    col_qnty = config === null ? 1 : parseInt(config[3]);
    col_item_total = config === null ? 1 : parseInt(config[4]);
    col_tread_discount = config === null ? 1 : parseInt(config[5]);
    col_cash_discount = config === null ? 1 : parseInt(config[6]);
    col_taxable = config === null ? 1 : parseInt(config[7]);
    col_tax = config === null ? 1 : parseInt(config[8]);
    col_total_amount = config === null ? 1 : parseInt(config[9]);
    col_total_cost = config === null ? 1 : parseInt(config[10]);
    col_margin = config === null ? 1 : parseInt(config[11]);
    col_action = config === null ? 1 : parseInt(config[12]);
    col_margin_p = 1;

    let masterList = [];
    let filteredList = []; // <-- Add this line
    
    
    $(document).ready(function () {
        loadDataByDate();
        save_dataset_column();
        changetabledata();
        setupAutoDateRefresh();

        $('#generate-pdf').click(function () {
            generatePDF();
        });

        $('#generate-excel').click(function () {
            exportTableToExcel();
        });

        $("#PARTY_FILTER").on("change", function () {
            updateDataTable();
        });

        $("#search").on("keyup", function () {
            var value = $(this).val().toLowerCase();
            filterMobileList(value);
        });

        // Direct click handlers
        $(document).on('click', 'a.action-print', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const uuid = $(this).attr('data-uuid');
            console.log('Print clicked, UUID:', uuid);
            if (uuid) {
                printInvoice(uuid);
            }
            $(this).closest('.dropdown-menu').removeClass('show');
            return false;
        });

        $(document).on('click', 'a.action-edit', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const id = parseInt($(this).attr('data-id'));
            console.log('Edit clicked, ID:', id);
            if (id) {
                editBtnClick(id);
            }
            $(this).closest('.dropdown-menu').removeClass('show');
            return false;
        });

        $(document).on('click', 'a.action-duplicate', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const id = parseInt($(this).attr('data-id'));
            console.log('Duplicate clicked, ID:', id);
            if (id) {
                duplicate(id);
            }
            $(this).closest('.dropdown-menu').removeClass('show');
            return false;
        });

        $(document).on('click', 'a.action-delete', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const id = parseInt($(this).attr('data-id'));
            console.log('Delete clicked, ID:', id);
            if (id) {
                delete_sale_invoice(id);
            }
            $(this).closest('.dropdown-menu').removeClass('show');
            return false;
        });

        // Double-click handler
        $(document).on('dblclick', '.mobile-list-item', function (e) {
            if ($(e.target).closest('.list-item-actions').length) {
                return;
            }
            const id = parseInt($(this).attr('data-id'));
            console.log('Double-click on item, ID:', id);
            const row = masterList.find(item => parseInt(item.ITEM_ID) === id);
            if (row) {
                rowClicked(row);
            }
        });

        $(document).on('shown.bs.dropdown', '.list-item-actions', function () {
            console.log('Dropdown opened');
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

    function filterMobileList(searchValue) {
        const $listItems = $('#mobile-list-container .mobile-list-item');

        if (!searchValue) {
            $listItems.show();
            return;
        }

        $listItems.each(function () {
            const $item = $(this);
            const text = $item.text().toLowerCase();

            if (text.includes(searchValue)) {
                $item.show();
            } else {
                $item.hide();
            }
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
                url: "/api/tbl_config/setdata/<?= strtoupper($page_name) ?>_ITEM_WISE_MARGIN",
                type: 'POST',
                data: $("#table_columns").serialize(),
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getUserId() ?>,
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

    function setupAutoDateRefresh() {
        let debounceTimer;
        $("#DURATION_DATE").on('change input blur', function () {
            const dateRange = $(this).val();
            clearTimeout(debounceTimer);
            if (dateRange && dateRange.includes(' - ')) {
                debounceTimer = setTimeout(function () {
                    console.log('Date range changed, loading data...');
                    loadDataByDate();
                }, 500);
            }
        });

        $("#DURATION_DATE").on('apply.daterangepicker', function (ev, picker) {
            console.log('Date range applied, loading data...');
            loadDataByDate();
        });
    }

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
        const url = '/api/voucher_report/<?= strtolower(str_replace(' ', '_', $page_name));?>_item_wise_margin';
        $.ajax({
            url: url,
            type: "POST",
            data: {START_DATE: array[0], END_DATE: array[1]},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getUserId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                let data = JSON.parse(resp);
                let success = parseInt(data.SUCCESS);
                if (success > 0) {
                    masterList = data.RS;
                    populatePartyFilter();
                    updateDataTable();
                } else {
                    masterList = [];
                    populatePartyFilter();
                    updateDataTable();
                }
            }
        });
    }

    function updateDataTable() {
        // Get selected party from filter
        const selectedParty = $("#PARTY_FILTER").val();

        // Filter masterList by selected party if any

        filteredList = masterList; // <-- Remove 'let' here!
            if (selectedParty) {
                filteredList = masterList.filter(row => row.ITEM_NAME === selectedParty);
            }


        // Clear mobile list view
        const mobileList = $('#mobile-list-container');
        mobileList.empty();

        // Check if no data
        if (filteredList.length === 0) {
            mobileList.html(`
                <div class="empty-state">
                    <i class="ti ti-file-invoice"></i>
                    <h5>No Items Found</h5>
                    <p>Try adjusting your filters or date range</p>
                </div>
            `);
        }

        for (let i = 0; i < filteredList.length; i++) {
            let rowData = filteredList[i];
            let dropdownId = `dropdownMenu${rowData.ITEM_ID}`;

            let listItem = `
        <li class="mobile-list-item" data-id="${rowData.ITEM_ID}">
            <div class="list-item-header">
                
    
                <div class="invoice-number">${col_item_name ? rowData.ITEM_NAME : ''}</div>
    
    
                ${col_action ? `
                    <div class="list-item-actions dropdown">
                        <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true" aria-controls="${dropdownId}">
                            <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" id="${dropdownId}">
                            <li>
                        <a href="/<?= strtolower(str_replace(' ', '_', $page_name));?>/item_details/${rowData.PRICING_ID}" class="dropdown-item">View Details</a>
                    </li>                              
                        </ul>
                    </div>` : ''}
            </div>
            <div class="list-item-details">
                ${col_invoice_count ? `
                <div class="detail-row">
                    <span class="detail-label">Invoice. ${rowData.INVOICE_COUNT || 0}</span>
                    <span class="detail-value">Quantity. ${parseFloat(rowData.QNTY_BILLED || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_item_total ? `
                <div class="detail-row">
                    <span class="detail-label">Item Total</span>
                    <span class="detail-value">₹${parseFloat(rowData.ITEM_TOTAL_EXCL_TAX || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_tread_discount ? `
                <div class="detail-row">
                    <span class="detail-label">Trade Disc</span>
                    <span class="detail-value">₹${parseFloat(rowData.TOTAL_TREAD_DISC || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_cash_discount ? `
                <div class="detail-row">
                    <span class="detail-label">Cash Disc</span>
                    <span class="detail-value">₹${parseFloat(rowData.TOTAL_CASH_DISC_EXCL_TAX || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_taxable ? `
                <div class="detail-row">
                    <span class="detail-label">Taxable</span>
                    <span class="detail-value">₹${parseFloat(rowData.BILLED_AMOUNT_EXCL_TAX || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_tax ? `
                <div class="detail-row">
                    <span class="detail-label">Tax</span>
                    <span class="detail-value">₹${parseFloat(rowData.TOTAL_TAX_AMOUNT || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_total_amount ? `
                <div class="detail-row">
                    <span class="detail-label">Total Amount</span>
                    <span class="detail-value">₹${parseFloat(rowData.TOTAL_AMOUNT_INCL_TAX || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_total_cost ? `
                <div class="detail-row">
                    <span class="detail-label">Total Cost</span>
                    <span class="detail-value">₹${parseFloat(rowData.COST_TOTAL_EXCL_TAX || 0).toFixed(2)}</span>
                </div>` : ''}
                ${col_margin ? `
                <div class="detail-row">
                    <span class="detail-label">Margin ${parseFloat(rowData.ITEM_TOTAL_EXCL_TAX || 0) > 0 
                            ? (parseFloat(rowData.PROFIT_AMOUNT || 0) / parseFloat(rowData.ITEM_TOTAL_EXCL_TAX || 0) * 100).toFixed(2) + '%' 
                            : '0.00%'}</span>
                    <span class="detail-value">₹${parseFloat(rowData.PROFIT_AMOUNT || 0).toFixed(2)} 
                        
                    </span>
                </div>` : ''}
            </div>
        </li>
    `;

            mobileList.append(listItem);
        }

        // Update counters
        let invoiceCount = filteredList.length;
        let totalItem = filteredList.reduce((acc, row) => acc + (parseFloat(row.ITEM_TOTAL_EXCL_TAX) || 0), 0);
        let totalTreadDisc = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_TREAD_DISC) || 0), 0);
        let totalCashDisc = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_CASH_DISC_EXCL_TAX) || 0), 0);
        let totalDisc = totalTreadDisc + totalCashDisc;
        let totalTaxAble = filteredList.reduce((acc, row) => acc + (parseFloat(row.BILLED_AMOUNT_EXCL_TAX) || 0), 0);
        let totalTax = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_TAX_AMOUNT) || 0), 0);
        let totalMargin = filteredList.reduce((acc, row) => acc + (parseFloat(row.PROFIT_AMOUNT) || 0), 0);

        let amounts = [];
        let visibleCounters = [];

        amounts.push(parseInt(invoiceCount));
        visibleCounters.push('#TOTAL_LEDGER');

        if (col_item_total) {
            amounts.push(totalItem.toFixed(2));
            visibleCounters.push('#TOTAL_DEBIT');
        }

        if (col_tread_discount || col_cash_discount) {
            amounts.push(totalDisc.toFixed(2));
            visibleCounters.push('#TOTAL_DISC');
        }

        if (col_taxable) {
            amounts.push(totalTaxAble.toFixed(2));
            visibleCounters.push('#TOTAL_TAXABLE');
        }

        if (col_tax) {
            amounts.push(totalTax.toFixed(2));
            visibleCounters.push('#TOTAL_CREDIT');
        }

        amounts.push(totalMargin.toFixed(2));
        visibleCounters.push('#TOTAL_MARGIN');

        visibleCounters.forEach((selector, index) => {
            $(selector).attr('data-count', amounts[index]);
        });

        countersTimer();
    }

    function populatePartyFilter() {
        const partySet = new Set(masterList.map(row => row.ITEM_NAME));
        const $partyFilter = $("#PARTY_FILTER");
        $partyFilter.empty().append('<option value="">All Items</option>');
        Array.from(partySet).sort().forEach(name => {
            $partyFilter.append(`<option value="${name}">${name}</option>`);
        });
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
        if (col_qnty) columns.push({header: 'Quantity', dataKey: 'QNTY_BILLED'});
        if (col_item_total) columns.push({header: 'Item Total', dataKey: 'ITEM_TOTAL_EXCL_TAX'});
        if (col_tread_discount) columns.push({header: 'Trade Discount', dataKey: 'TOTAL_TREAD_DISC'});
        if (col_cash_discount) columns.push({header: 'Cash Discount', dataKey: 'TOTAL_CASH_DISC_EXCL_TAX'});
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
            if (col_tread_discount) row.TOTAL_TREAD_DISC = parseFloat(item.TOTAL_TREAD_DISC || 0).toFixed(2);
            if (col_cash_discount) row.TOTAL_CASH_DISC_EXCL_TAX = parseFloat(item.TOTAL_CASH_DISC_EXCL_TAX || 0).toFixed(2);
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
        if (col_tread_discount)
            totals.TOTAL_TREAD_DISC = filteredList.reduce((a, b) => a + (parseFloat(b.TOTAL_TREAD_DISC) || 0), 0).toFixed(2);
        if (col_cash_discount)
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
        if (col_qnty) columns.push('Quantity');
        if (col_item_total) columns.push('Item Total');
        if (col_tread_discount) columns.push('Trade Discount');
        if (col_cash_discount) columns.push('Cash Discount');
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
            if (col_tread_discount) row[columns[colIdx++]] = parseFloat(item.TOTAL_TREAD_DISC || 0).toFixed(2);
            if (col_cash_discount) row[columns[colIdx++]] = parseFloat(item.TOTAL_CASH_DISC_EXCL_TAX || 0).toFixed(2);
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
        if (col_tread_discount) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_TREAD_DISC) || 0), 0).toFixed(2));
        if (col_cash_discount) totals.push(filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_CASH_DISC_EXCL_TAX) || 0), 0).toFixed(2));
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
                'Invoice Count', 'Quantity', 'Item Total', 'Trade Discount', 'Cash Discount',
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

</script>