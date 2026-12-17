<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}

require view_path . "/global/head_mobile.php";
?>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="summary-card-wrapper">
            <div class="page-title d-flex justify-content-between align-items-center" style="margin-bottom: 10px;">
                <h4>Receipt against Sale Report</h4>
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
                </ul>
            </div>
            <ul class="summary-list">
                <li class="summary-item">
                    <h3 class="counters" id="TOTAL_LEDGER">0</h3>
                    <p>Total Invoice</p>
                </li>
                <?php if (Session::isRreportConfig(3, $report_config)) { ?>
                    <li class="summary-item">
                        <h3 class="counters" id="TOTAL_DEBIT">0</h3>
                        <p>Grand Total</p>
                    </li>
                <?php } ?>

                <?php if (Session::isRreportConfig(4, $report_config)) { ?>
                    <li class="summary-item">
                        <h3 class="counters" id="TOTAL_DISC">0</h3>
                        <p>Cash</p>
                    </li>
                <?php } ?>

                <?php if (Session::isRreportConfig(5, $report_config)) { ?>
                    <li class="summary-item">
                        <h3 class="counters" id="TOTAL_TAXABLE">0</h3>
                        <p>Bank</p>
                    </li>
                <?php } ?>

                <?php if (Session::isRreportConfig(6, $report_config)) { ?>
                    <li class="summary-item">
                        <h3 class="counters" id="TOTAL_CREDIT">0.00</h3>
                        <p>Balance</p>
                    </li>
                <?php } ?>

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
                                                "Date",
                                                "Invoice No",
                                                "Grand Total",
                                                "Cash",
                                                "Bank",
                                                "Balance",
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
    col_sl = config === null ? 1 : parseInt(config[0]);
    col_date = config === null ? 1 : parseInt(config[1]);
    col_invoice_no = config === null ? 1 : parseInt(config[2]);
    col_grand_total = config === null ? 1 : parseInt(config[3]);
    col_cash = config === null ? 1 : parseInt(config[4]);
    col_bank = config === null ? 1 : parseInt(config[5]);
    col_balance = config === null ? 1 : parseInt(config[6]);
    col_action = config === null ? 1 : parseInt(config[7]);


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

        $(document).on('click', 'a.action-edit', function(e) {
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
                url: "/api/tbl_config/setdata/RECEIPT_AGAINST_SALE",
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
        const url = '/api/voucher_report/datewise_report/';
        $.ajax({
            url: url,
            type: "POST",
            data: {START_DATE: array[0], END_DATE: array[1], VCH_TYPE: "SALE"},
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

        const selectedParty = $("#PARTY_FILTER").val();

        let filteredList = masterList;
        if (selectedParty) {
            filteredList = masterList.filter(row => row.LEDGER_NAME === selectedParty);
        }

        const mobileList = $('#mobile-list-container');
        mobileList.empty();

        if (filteredList.length === 0) {
            mobileList.html(`
                <div class="empty-state">
                    <i class="ti ti-file-invoice"></i>
                    <h5>No Invoices Found</h5>
                    <p>Try adjusting your filters or date range</p>
                </div>
            `);
        }


        for (let i = 0; i < filteredList.length; i++) {
            let rowData = filteredList[i];
            let date = formatTimestampToDate(rowData.LONGDATE * 1000);
            let dropdownId = `dropdownMenu${rowData.ID}`;
            
            // Calculate balance
            let grandTotal = parseFloat(rowData.GRAND_TOTAL || 0);
            let cash = parseFloat(rowData.RECEIPT_TO_CASH || 0);
            let bank = parseFloat(rowData.RECEIPT_TO_BANK || 0);
            let balance = grandTotal - cash - bank;

            let listItem = `
        <li class="mobile-list-item" data-id="${rowData.ID}">
            <div class="list-item-header">
                <div class="invoice-number">${rowData.LEDGER_NAME}</div>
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
            <div class="list-item-details">
                ${col_date ? `
                <div class="detail-row">
                    <span class="detail-label">${col_invoice_no ? rowData.VCH_NO : ''}</span>
                    <span class="detail-value">${date}</span>
                </div>` : ''}
                ${col_grand_total ? `
                <div class="detail-row">
                    <span class="detail-label">Grand Total</span>
                    <span class="detail-value">₹${grandTotal.toFixed(2)}</span>
                </div>` : ''}
                ${col_cash ? `
                <div class="detail-row">
                    <span class="detail-label">Cash</span>
                    <span class="detail-value">₹${cash.toFixed(2)}</span>
                </div>` : ''}
                ${col_bank ? `
                <div class="detail-row">
                    <span class="detail-label">Bank</span>
                    <span class="detail-value">₹${bank.toFixed(2)}</span>
                </div>` : ''}
                ${col_balance ? `
                <div class="detail-row">
                    <span class="detail-label">Balance</span>
                    <span class="detail-value grand-total">₹${balance.toFixed(2)}</span>
                </div>` : ''}
            </div>
        </li>
    `;

            mobileList.append(listItem);
        }
        
        // Update counters
        let invoiceCount = filteredList.length;
        let totalGrand = filteredList.reduce((acc, row) => acc + (parseFloat(row.GRAND_TOTAL) || 0), 0);
        let totalCash = filteredList.reduce((acc, row) => acc + (parseFloat(row.RECEIPT_TO_CASH) || 0), 0);
        let totalBank = filteredList.reduce((acc, row) => acc + (parseFloat(row.RECEIPT_TO_BANK) || 0), 0);
        let totalBalance = totalGrand - totalCash - totalBank;

        let amounts = [];
        let visibleCounters = [];

        amounts.push(parseInt(invoiceCount));
        visibleCounters.push('#TOTAL_LEDGER');

        if (col_grand_total) {
            amounts.push(totalGrand.toFixed(2));
            visibleCounters.push('#TOTAL_DEBIT');
        }

        if (col_cash) {
            amounts.push(totalCash.toFixed(2));
            visibleCounters.push('#TOTAL_DISC');
        }

        if (col_bank) {
            amounts.push(totalBank.toFixed(2));
            visibleCounters.push('#TOTAL_TAXABLE');
        }

        if (col_balance) {
            amounts.push(totalBalance.toFixed(2));
            visibleCounters.push('#TOTAL_CREDIT');
        }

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
    
    
    const editBtnClick = (id) => {
        let master = masterList.find(item => parseInt(item.ID) === id);

        if (master.CATEGORY === "COUNTER") {
            window.location = "/voucher/counter_sale/" + master.ID;
            return;
        }
        if (master.CATEGORY === "SALE") {
            window.location = "/voucher/sale/" + master.ID;
            return;
        }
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
        doc.text('RECEIPT AGAINST SALE REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(16);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        doc.setFontSize(10);
        doc.text(`Date From: ${fromDate}`, 14, 30);
        doc.text(`Date To: ${toDate}`, doc.internal.pageSize.getWidth() - 14, 30, {align: 'right'});

        const startY = 35;

        const columns = [];
        const numericKeys = ['GRAND_TOTAL', 'RECEIPT_TO_CASH', 'RECEIPT_TO_BANK', 'BALANCE'];
        
        if (col_sl) columns.push({header: 'SL NO', dataKey: 'sl_no'});
        if (col_date) columns.push({header: 'Date', dataKey: 'date'});
        if (col_invoice_no) columns.push({header: 'Invoice No', dataKey: 'VCH_NO'});
        columns.push({header: 'Ledger A/C', dataKey: 'LEDGER_NAME'});
        if (col_grand_total) columns.push({header: 'Grand Total', dataKey: 'GRAND_TOTAL'});
        if (col_cash) columns.push({header: 'Cash', dataKey: 'RECEIPT_TO_CASH'});
        if (col_bank) columns.push({header: 'Bank', dataKey: 'RECEIPT_TO_BANK'});
        if (col_balance) columns.push({header: 'Balance', dataKey: 'BALANCE'});

        const rows = masterList.map((item, index) => {
            const row = {};
            let grandTotal = parseFloat(item.GRAND_TOTAL || 0);
            let cash = parseFloat(item.RECEIPT_TO_CASH || 0);
            let bank = parseFloat(item.RECEIPT_TO_BANK || 0);
            let balance = grandTotal - cash - bank;
            
            if (col_sl) row.sl_no = index + 1;
            if (col_date) row.date = new Date(item.LONGDATE * 1000).toLocaleDateString();
            if (col_invoice_no) row.VCH_NO = item.VCH_NO;
            row.LEDGER_NAME = item.LEDGER_NAME;
            if (col_grand_total) row.GRAND_TOTAL = grandTotal.toFixed(2);
            if (col_cash) row.RECEIPT_TO_CASH = cash.toFixed(2);
            if (col_bank) row.RECEIPT_TO_BANK = bank.toFixed(2);
            if (col_balance) row.BALANCE = balance.toFixed(2);
            return row;
        });

        const totals = {};
        if (col_grand_total) totals.GRAND_TOTAL = masterList.reduce((a, b) => a + parseFloat(b.GRAND_TOTAL || 0), 0).toFixed(2);
        if (col_cash) totals.RECEIPT_TO_CASH = masterList.reduce((a, b) => a + parseFloat(b.RECEIPT_TO_CASH || 0), 0).toFixed(2);
        if (col_bank) totals.RECEIPT_TO_BANK = masterList.reduce((a, b) => a + parseFloat(b.RECEIPT_TO_BANK || 0), 0).toFixed(2);
        if (col_balance) {
            let totalGrand = parseFloat(totals.GRAND_TOTAL || 0);
            let totalCash = parseFloat(totals.RECEIPT_TO_CASH || 0);
            let totalBank = parseFloat(totals.RECEIPT_TO_BANK || 0);
            totals.BALANCE = (totalGrand - totalCash - totalBank).toFixed(2);
        }

        const footRow = [];
        columns.forEach(col => {
            switch (col.dataKey) {
                case 'sl_no': footRow.push('Total'); break;
                case 'GRAND_TOTAL': footRow.push(totals.GRAND_TOTAL || ''); break;
                case 'RECEIPT_TO_CASH': footRow.push(totals.RECEIPT_TO_CASH || ''); break;
                case 'RECEIPT_TO_BANK': footRow.push(totals.RECEIPT_TO_BANK || ''); break;
                case 'BALANCE': footRow.push(totals.BALANCE || ''); break;
                default: footRow.push('');
            }
        });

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

        const fileName = `RECEIPT_AGAINST_SALE_REPORT_${fromDate}_to_${toDate}.pdf`;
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
        if (col_date) columns.push('Date');
        if (col_invoice_no) columns.push('Invoice No');
        columns.push('Ledger A/C');
        if (col_grand_total) columns.push('Grand Total');
        if (col_cash) columns.push('Cash');
        if (col_bank) columns.push('Bank');
        if (col_balance) columns.push('Balance');

        const rows = masterList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            let grandTotal = parseFloat(item.GRAND_TOTAL || 0);
            let cash = parseFloat(item.RECEIPT_TO_CASH || 0);
            let bank = parseFloat(item.RECEIPT_TO_BANK || 0);
            let balance = grandTotal - cash - bank;
            
            if (col_sl) row[columns[colIdx++]] = index + 1;
            if (col_date) row[columns[colIdx++]] = new Date(item.LONGDATE * 1000).toLocaleDateString();
            if (col_invoice_no) row[columns[colIdx++]] = item.VCH_NO;
            row[columns[colIdx++]] = item.LEDGER_NAME;
            if (col_grand_total) row[columns[colIdx++]] = grandTotal.toFixed(2);
            if (col_cash) row[columns[colIdx++]] = cash.toFixed(2);
            if (col_bank) row[columns[colIdx++]] = bank.toFixed(2);
            if (col_balance) row[columns[colIdx++]] = balance.toFixed(2);
            return row;
        });

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});

        const totals = [];
        if (col_sl) totals.push('Total');
        if (col_date) totals.push('');
        if (col_invoice_no) totals.push('');
        totals.push('');
        if (col_grand_total) totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.GRAND_TOTAL || 0), 0).toFixed(2));
        if (col_cash) totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.RECEIPT_TO_CASH || 0), 0).toFixed(2));
        if (col_bank) totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.RECEIPT_TO_BANK || 0), 0).toFixed(2));
        if (col_balance) {
            let totalGrand = masterList.reduce((acc, row) => acc + parseFloat(row.GRAND_TOTAL || 0), 0);
            let totalCash = masterList.reduce((acc, row) => acc + parseFloat(row.RECEIPT_TO_CASH || 0), 0);
            let totalBank = masterList.reduce((acc, row) => acc + parseFloat(row.RECEIPT_TO_BANK || 0), 0);
            totals.push((totalGrand - totalCash - totalBank).toFixed(2));
        }

        XLSX.utils.sheet_add_aoa(worksheet, [totals], {origin: -1});

        columns.forEach((col, idx) => {
            if (['Grand Total', 'Cash', 'Bank', 'Balance'].includes(col)) {
                const colLetter = XLSX.utils.encode_col(idx);
                const lastRow = rows.length + 1;
                worksheet[`${colLetter}${lastRow}`] = worksheet[`${colLetter}${lastRow}`] || {};
                worksheet[`${colLetter}${lastRow}`].s = {alignment: {horizontal: "right"}};
            }
        });

        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Receipt Against Sale");

        const fileName = `RECEIPT_AGAINST_SALE_REPORT_${fromDate}_to_${toDate}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }

</script>