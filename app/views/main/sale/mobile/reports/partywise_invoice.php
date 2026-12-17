<?php
$ledger_id = $data["ledger_id"]; 
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}
$ledger = $data["ledger"];

require view_path . "/global/head_mobile.php";

$page_name = "Sale";

?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="summary-card-wrapper">
            <div class="page-title d-flex justify-content-between align-items-center" style="margin-bottom: 10px;">
                <h4><?= $ledger["LEDGER_NAME"] ?> : Invoices</h4>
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
                    <h3 class="counters" id="TOTAL_BALANCE">0.00</h3>
                    <p>Grand Total</p>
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
                                                "Sl No",
                                                "Date",
                                                "Invoice No",
                                                "Party Name",
                                                "Item Total",
                                                "Discount",
                                                "Taxable",
                                                "Tax Amount",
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
                        </label>
                        <div class="input-icon-start position-relative">
                            <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy" readonly>
                            <span class="input-icon-left">
                                <i class="ti ti-calendar"></i>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-4 mb-2" style="margin-bottom: 0px;">
                        <select class="form-control" id="PARTY_FILTER">
                            <option value="">All Parties</option>
                            <!-- Options will be populated dynamically -->
                        </select>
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
    let ledger = <?= json_encode($ledger) ?>;
    
    col_sl = config === null ? 1 : parseInt(config[0]);
    col_date = config === null ? 1 : parseInt(config[1]);
    col_invoice_no = config === null ? 1 : parseInt(config[2]);
    col_party_name = config === null ? 1 : parseInt(config[3]);
    col_item_total = config === null ? 1 : parseInt(config[4]);
    col_discount = config === null ? 1 : parseInt(config[5]);
    col_taxable = config === null ? 1 : parseInt(config[6]);
    col_tax = config === null ? 1 : parseInt(config[7]);
    col_total_amount = config === null ? 1 : parseInt(config[8]);
    col_charged_amount = config === null ? 1 : parseInt(config[9]);
    col_adjustment = config === null ? 1 : parseInt(config[10]);
    col_grand_total = config === null ? 1 : parseInt(config[11]);
    col_action = config === null ? 1 : parseInt(config[12]);

    let masterList = [];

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
            const id = parseInt($(this).attr('data-id'));
            console.log('Print clicked, ID:', id);
            if (id) {
                printInvoice(id);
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
                url: "/api/tbl_config/setdata/<?=strtoupper(str_replace(' ', '_', $page_name));?>_PARTY_WISE_INVOICE",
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
    
    const editBtnClick = (id) => {
        let master = masterList.find(item => parseInt(item.ID) === id);

        if (master.CATEGORY === "COUNTER") {
            window.location = "/voucher/counter_sale/" + master.ID;
            return;
        }
        if (master.CATEGORY === "SALE") {
            window.location = "/voucher/<?= strtolower(str_replace(' ', '_', $page_name));?>/" + master.ID;
            return;
        }
    }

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
        
        $.ajax({
            url: "/api/voucher_report/partywise_invoice",
            type: "POST",
            data: {START_DATE: array[0], END_DATE: array[1], LEDGER_ID: ledger.ID, VCH_TYPE: "<?=strtoupper(str_replace(' ', ' ', $page_name));?>"},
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
            },
            error: (xhr, status, error) => {
                console.error('API Error:', error);
                toastr.error("Failed to load data. Please try again.", "Error");
                masterList = [];
                updateDataTable();
            }
        });
    }

    function updateDataTable() {
        // Get selected party from filter
        const selectedParty = $("#PARTY_FILTER").val();

        // Filter masterList by selected party if any
        let filteredList = masterList;
        if (selectedParty) {
            filteredList = masterList.filter(row => row.LEDGER_NAME === selectedParty);
        }

        // Clear mobile list view
        const mobileList = $('#mobile-list-container');
        mobileList.empty();

        // Check if no data
        if (filteredList.length === 0) {
            mobileList.html(`
                <div class="empty-state">
                    <i class="ti ti-file-invoice"></i>
                    <h5>No Invoices Found</h5>
                    <p>Try adjusting your filters or date range</p>
                </div>
            `);
            updateCounters(filteredList);
            return;
        }

        for (let i = 0; i < filteredList.length; i++) {
            let rowData = filteredList[i];
            let date = formatTimestampToDate(rowData.LONGDATE * 1000);
            let dropdownId = `dropdownMenu${rowData.ID}`;

            let listItem = `
        <li class="mobile-list-item" data-id="${rowData.ID}">
            <div class="list-item-header">
                <div class="invoice-number">${col_invoice_no ? rowData.VCH_NO : ''}</div>
                ${col_action ? `
                    <div class="list-item-actions dropdown">
                        <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true" aria-controls="${dropdownId}">
                            <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" id="${dropdownId}">
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item action-edit" data-id="${rowData.ID}">
                                    View Invoice
                                </a>
                            </li>    
                        </ul>
                    </div>` : ''}
            </div>
            ${col_party_name ? `<div class="party-name"><i class="ti ti-user me-1"></i>${rowData.LEDGER_NAME}</div>` : ''}
            <div class="list-item-details">
                ${col_date ? `
                <div class="detail-row">
                    <span class="detail-label">Date</span>
                    <span class="detail-value">${date}</span>
                </div>` : ''}
                ${col_item_total ? `
                <div class="detail-row">
                    <span class="detail-label">Item Total</span>
                    <span class="detail-value">₹${parseFloat(rowData.SUM_TREAD_DISCOUNT_EXCL_TAX).toFixed(2)}</span>
                </div>` : ''}
                ${col_discount ? `
                <div class="detail-row">
                    <span class="detail-label">Discount</span>
                    <span class="detail-value">₹${parseFloat(rowData.CASH_DISC_AMOUNT).toFixed(2)}</span>
                </div>` : ''}
                ${col_taxable ? `
                <div class="detail-row">
                    <span class="detail-label">Taxable</span>
                    <span class="detail-value">₹${parseFloat(rowData.TAXABLE_VALUE).toFixed(2)}</span>
                </div>` : ''}
                ${col_tax ? `
                <div class="detail-row">
                    <span class="detail-label">Tax</span>
                    <span class="detail-value">₹${parseFloat(rowData.TAX_AMOUNT).toFixed(2)}</span>
                </div>` : ''}
                ${col_total_amount ? `
                <div class="detail-row">
                    <span class="detail-label">Total Amount</span>
                    <span class="detail-value">₹${parseFloat(rowData.TOTAL_AMOUNT).toFixed(2)}</span>
                </div>` : ''}
                ${col_charged_amount ? `
                <div class="detail-row">
                    <span class="detail-label">Extra Charge</span>
                    <span class="detail-value">₹${parseFloat(rowData.EXTRA_CHARGE).toFixed(2)}</span>
                </div>` : ''}
                ${col_adjustment ? `
                <div class="detail-row">
                    <span class="detail-label">Adjustment</span>
                    <span class="detail-value">₹${parseFloat(rowData.ADJUSTMENT).toFixed(2)}</span>
                </div>` : ''}
                ${col_grand_total ? `
                <div class="detail-row">
                    <span class="detail-label">Grand Total</span>
                    <span class="detail-value grand-total">₹${parseFloat(rowData.GRAND_TOTAL).toFixed(2)}</span>
                </div>` : ''}
            </div>
        </li>
    `;

            mobileList.append(listItem);
        }

        updateCounters(filteredList);
    }

    function updateCounters(filteredList) {
        // Update counters
        let invoiceCount = filteredList.length;
        let totalItem = filteredList.reduce((acc, row) => acc + (parseFloat(row.SUM_TREAD_DISCOUNT_EXCL_TAX) || 0), 0);
        let totalDisc = filteredList.reduce((acc, row) => acc + (parseFloat(row.CASH_DISC_AMOUNT) || 0), 0);
        let totalTaxAble = filteredList.reduce((acc, row) => acc + (parseFloat(row.TAXABLE_VALUE) || 0), 0);
        let totalAdj = filteredList.reduce((acc, row) => acc + (parseFloat(row.TAX_AMOUNT) || 0), 0);
        let totalGrand = filteredList.reduce((acc, row) => acc + (parseFloat(row.GRAND_TOTAL) || 0), 0);

        let amounts = [];
        let visibleCounters = [];

        amounts.push(parseInt(invoiceCount));
        visibleCounters.push('#TOTAL_LEDGER');

        if (col_item_total) {
            amounts.push(totalItem.toFixed(2));
            visibleCounters.push('#TOTAL_DEBIT');
        }

        if (col_discount) {
            amounts.push(totalDisc.toFixed(2));
            visibleCounters.push('#TOTAL_DISC');
        }

        if (col_taxable) {
            amounts.push(totalTaxAble.toFixed(2));
            visibleCounters.push('#TOTAL_TAXABLE');
        }

        if (col_tax) {
            amounts.push(totalAdj.toFixed(2));
            visibleCounters.push('#TOTAL_CREDIT');
        }

        amounts.push(totalGrand.toFixed(2));
        visibleCounters.push('#TOTAL_BALANCE');

        visibleCounters.forEach((selector, index) => {
            $(selector).attr('data-count', amounts[index]);
        });

        countersTimer();
    }

    function populatePartyFilter() {
        const partySet = new Set(masterList.map(row => row.LEDGER_NAME));
        const $partyFilter = $("#PARTY_FILTER");
        $partyFilter.empty().append('<option value="">All Parties</option>');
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
            'ITEM_TOTAL', 'DISCOUNT_AMOUNT', 'TAXABLE_VALUE', 'TAX_AMOUNT',
            'TOTAL_AMOUNT', 'EXTRA_CHARGE', 'ADJUSTMENT', 'GRAND_TOTAL'
        ];
        if (col_sl) columns.push({header: 'SL NO', dataKey: 'sl_no'});
        if (col_date) columns.push({header: 'Date', dataKey: 'date'});
        if (col_invoice_no) columns.push({header: 'Invoice No', dataKey: 'VCH_NO'});
        if (col_party_name) columns.push({header: 'Ledger A/C', dataKey: 'LEDGER_NAME'});
        if (col_item_total) columns.push({header: 'Item Total', dataKey: 'ITEM_TOTAL'});
        if (col_discount) columns.push({header: 'Discount', dataKey: 'DISCOUNT_AMOUNT'});
        if (col_taxable) columns.push({header: 'Taxable Amt', dataKey: 'TAXABLE_VALUE'});
        if (col_tax) columns.push({header: 'Tax Amt', dataKey: 'TAX_AMOUNT'});
        if (col_total_amount) columns.push({header: 'Total Amount', dataKey: 'TOTAL_AMOUNT'});
        if (col_charged_amount) columns.push({header: 'Extra Charge', dataKey: 'EXTRA_CHARGE'});
        if (col_adjustment) columns.push({header: 'Adjustment', dataKey: 'ADJUSTMENT'});
        if (col_grand_total) columns.push({header: 'Grand Total', dataKey: 'GRAND_TOTAL'});

        // Build row data
        const rows = masterList.map((item, index) => {
            const row = {};
            if (col_sl) row.sl_no = index + 1;
            if (col_date) row.date = new Date(item.LONGDATE * 1000).toLocaleDateString();
            if (col_invoice_no) row.VCH_NO = item.VCH_NO;
            if (col_party_name) row.LEDGER_NAME = item.LEDGER_NAME;
            if (col_item_total) row.ITEM_TOTAL = parseFloat(item.SUM_TREAD_DISCOUNT_EXCL_TAX || item.ITEM_TOTAL || 0).toFixed(2);
            if (col_discount) row.DISCOUNT_AMOUNT = parseFloat(item.CASH_DISC_AMOUNT || item.DISCOUNT_AMOUNT || 0).toFixed(2);
            if (col_taxable) row.TAXABLE_VALUE = parseFloat(item.TAXABLE_VALUE || 0).toFixed(2);
            if (col_tax) row.TAX_AMOUNT = parseFloat(item.TAX_AMOUNT || 0).toFixed(2);
            if (col_total_amount) row.TOTAL_AMOUNT = parseFloat(item.TOTAL_AMOUNT || 0).toFixed(2);
            if (col_charged_amount) row.EXTRA_CHARGE = parseFloat(item.EXTRA_CHARGE || 0).toFixed(2);
            if (col_adjustment) row.ADJUSTMENT = parseFloat(item.ADJUSTMENT || 0).toFixed(2);
            if (col_grand_total) row.GRAND_TOTAL = parseFloat(item.GRAND_TOTAL || 0).toFixed(2);
            return row;
        });

        // Compute totals for all visible numeric fields
        const totals = {};
        if (col_item_total)
            totals.ITEM_TOTAL = masterList.reduce((a, b) => a + parseFloat(b.SUM_TREAD_DISCOUNT_EXCL_TAX || b.ITEM_TOTAL || 0), 0).toFixed(2);
        if (col_discount)
            totals.DISCOUNT_AMOUNT = masterList.reduce((a, b) => a + parseFloat(b.CASH_DISC_AMOUNT || b.DISCOUNT_AMOUNT || 0), 0).toFixed(2);
        if (col_taxable)
            totals.TAXABLE_VALUE = masterList.reduce((a, b) => a + parseFloat(b.TAXABLE_VALUE || 0), 0).toFixed(2);
        if (col_tax)
            totals.TAX_AMOUNT = masterList.reduce((a, b) => a + parseFloat(b.TAX_AMOUNT || 0), 0).toFixed(2);
        if (col_total_amount)
            totals.TOTAL_AMOUNT = masterList.reduce((a, b) => a + parseFloat(b.TOTAL_AMOUNT || 0), 0).toFixed(2);
        if (col_charged_amount)
            totals.EXTRA_CHARGE = masterList.reduce((a, b) => a + parseFloat(b.EXTRA_CHARGE || 0), 0).toFixed(2);
        if (col_adjustment)
            totals.ADJUSTMENT = masterList.reduce((a, b) => a + parseFloat(b.ADJUSTMENT || 0), 0).toFixed(2);
        if (col_grand_total)
            totals.GRAND_TOTAL = masterList.reduce((a, b) => a + parseFloat(b.GRAND_TOTAL || 0), 0).toFixed(2);

        // Build footer row
        const footRow = [];
        columns.forEach(col => {
            switch (col.dataKey) {
                case 'sl_no':
                    footRow.push('Total');
                    break;
                case 'ITEM_TOTAL':
                    footRow.push(totals.ITEM_TOTAL || '');
                    break;
                case 'DISCOUNT_AMOUNT':
                    footRow.push(totals.DISCOUNT_AMOUNT || '');
                    break;
                case 'TAXABLE_VALUE':
                    footRow.push(totals.TAXABLE_VALUE || '');
                    break;
                case 'TAX_AMOUNT':
                    footRow.push(totals.TAX_AMOUNT || '');
                    break;
                case 'TOTAL_AMOUNT':
                    footRow.push(totals.TOTAL_AMOUNT || '');
                    break;
                case 'EXTRA_CHARGE':
                    footRow.push(totals.EXTRA_CHARGE || '');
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
        if (col_date) columns.push('Date');
        if (col_invoice_no) columns.push('Invoice No');
        if (col_party_name) columns.push('Ledger A/C');
        if (col_item_total) columns.push('Item Total');
        if (col_discount) columns.push('Discount');
        if (col_taxable) columns.push('Taxable Amt');
        if (col_tax) columns.push('Tax Amt');
        if (col_total_amount) columns.push('Total Amount');
        if (col_charged_amount) columns.push('Extra Charge');
        if (col_adjustment) columns.push('Adjustment');
        if (col_grand_total) columns.push('Grand Total');

        // Build row data
        const rows = masterList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            if (col_sl) row[columns[colIdx++]] = index + 1;
            if (col_date) row[columns[colIdx++]] = new Date(item.LONGDATE * 1000).toLocaleDateString();
            if (col_invoice_no) row[columns[colIdx++]] = item.VCH_NO;
            if (col_party_name) row[columns[colIdx++]] = item.LEDGER_NAME;
            if (col_item_total) row[columns[colIdx++]] = parseFloat(item.SUM_TREAD_DISCOUNT_EXCL_TAX || item.ITEM_TOTAL || 0).toFixed(2);
            if (col_discount) row[columns[colIdx++]] = parseFloat(item.CASH_DISC_AMOUNT || item.DISCOUNT_AMOUNT || 0).toFixed(2);
            if (col_taxable) row[columns[colIdx++]] = parseFloat(item.TAXABLE_VALUE || 0).toFixed(2);
            if (col_tax) row[columns[colIdx++]] = parseFloat(item.TAX_AMOUNT || 0).toFixed(2);
            if (col_total_amount) row[columns[colIdx++]] = parseFloat(item.TOTAL_AMOUNT || 0).toFixed(2);
            if (col_charged_amount) row[columns[colIdx++]] = parseFloat(item.EXTRA_CHARGE || 0).toFixed(2);
            if (col_adjustment) row[columns[colIdx++]] = parseFloat(item.ADJUSTMENT || 0).toFixed(2);
            if (col_grand_total) row[columns[colIdx++]] = parseFloat(item.GRAND_TOTAL || 0).toFixed(2);
            return row;
        });

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});

        // Calculate totals based on config
        const totals = [];
        let colIdx = 0;
        if (col_sl) totals.push('Total');
        if (col_date) totals.push('');
        if (col_invoice_no) totals.push('');
        if (col_party_name) totals.push('');
        if (col_item_total) totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.SUM_TREAD_DISCOUNT_EXCL_TAX || row.ITEM_TOTAL || 0), 0).toFixed(2));
        if (col_discount) totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.CASH_DISC_AMOUNT || row.DISCOUNT_AMOUNT || 0), 0).toFixed(2));
        if (col_taxable) totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.TAXABLE_VALUE || 0), 0).toFixed(2));
        if (col_tax) totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.TAX_AMOUNT || 0), 0).toFixed(2));
        if (col_total_amount) totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.TOTAL_AMOUNT || 0), 0).toFixed(2));
        if (col_charged_amount) totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.EXTRA_CHARGE || 0), 0).toFixed(2));
        if (col_adjustment) totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.ADJUSTMENT || 0), 0).toFixed(2));
        if (col_grand_total) totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.GRAND_TOTAL || 0), 0).toFixed(2));

        // Add total row at the bottom
        XLSX.utils.sheet_add_aoa(worksheet, [totals], {origin: -1});

        // Apply right alignment to numeric columns (for supported viewers)
        columns.forEach((col, idx) => {
            if (['Item Total', 'Discount', 'Taxable Amt', 'Tax Amt', 'Total Amount', 'Extra Charge', 'Adjustment', 'Grand Total'].includes(col)) {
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