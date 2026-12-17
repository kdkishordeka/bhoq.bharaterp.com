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
                    <h4>Receipt Against Sale</h4>
                    <h6>Manage your sales report</h6>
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

            <div class="col-xl-4 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters">0.00</h3>
                    <p>Invoices</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0.00</h3>
                    <p>Total Amount</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0.00</h3>
                    <p>Cash</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0.00</h3>
                    <p>Bank</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0.00</h3>
                    <p>Balance</p>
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
                                                "SL No",
                                                "Date",
                                                "Invoice No",
                                                "Party Name",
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
                                <?php if (Session::isRreportConfig(1, $report_config)) { ?> <th style="width: 100px;">Date</th><?php } ?>
                                <?php if (Session::isRreportConfig(2, $report_config)) { ?> <th style="width: 100px;">Invoice No</th><?php } ?>
                                <?php if (Session::isRreportConfig(3, $report_config)) { ?> <th>Party Name</th><?php } ?>
                                <?php if (Session::isRreportConfig(4, $report_config)) { ?> <th class="text-end" style="width: 100px;">Grand Total</th><?php } ?>
                                <?php if (Session::isRreportConfig(5, $report_config)) { ?> <th class="text-end" style="width: 100px;">Cash</th><?php } ?>
                                <?php if (Session::isRreportConfig(6, $report_config)) { ?> <th class="text-end" style="width: 100px;">Bank</th><?php } ?>
                                <?php if (Session::isRreportConfig(7, $report_config)) { ?> <th class="text-end" style="width: 100px;">Balance</th><?php } ?>
                                <?php if (Session::isRreportConfig(8, $report_config)) { ?> <th class="text-center" style="width: 15px;">Action</th><?php } ?>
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
    col_date = config === null ? 1 : parseInt(config[1]);
    col_invoice_no = config === null ? 1 : parseInt(config[2]);
    col_party_name = config === null ? 1 : parseInt(config[3]);
    col_grand_total = config === null ? 1 : parseInt(config[4]);
    col_cash = config === null ? 1 : parseInt(config[5]);
    col_bank = config === null ? 1 : parseInt(config[6]);
    col_balance = config === null ? 1 : parseInt(config[7]);
    col_action = config === null ? 1 : parseInt(config[8]);


    let masterList = [];

    $(document).ready(function () {
        loadDataByDate();
        setupAutoDateRefresh();
        save_dataset_column();
        changetabledata();

        $("#generate_report").on("click", function (e) {
            e.preventDefault();
            loadDataByDate();
        });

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

    function populatePartyFilter() {
        const partySet = new Set(masterList.map(row => row.LEDGER_NAME));
        const $partyFilter = $("#PARTY_FILTER");
        $partyFilter.empty().append('<option value="">All Parties</option>');
        Array.from(partySet).sort().forEach(name => {
            $partyFilter.append(`<option value="${name}">${name}</option>`);
        });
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
                url: "/api/tbl_config/setdata/RECEIPT_AGAINST_SALE",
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
                    window.location.reload();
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
        const url = '/api/voucher_report/datewise_report/';
        $.ajax({
            url: url,
            type: "POST",
            data: {
                START_DATE: array[0],
                END_DATE: array[1],
                VCH_TYPE: "SALE",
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
                    populatePartyFilter(); // <-- Add this line
                    updateDataTable();
                } else {
                    masterList = [];
                    populatePartyFilter(); // <-- Add this line
                    updateDataTable();
                }
            }
        });
    }

    function updateDataTable() {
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
            let date = millisToDate(rowData.LONGDATE * 1000);

            let newRow = [];

            // Dynamically add data to the row based on config
            if (col_sl === 1)
                newRow.push(i + 1);
            if (col_date === 1)
                newRow.push(date);
            if (col_invoice_no === 1)
                newRow.push(rowData.VCH_NO);
            if (col_party_name === 1)
                newRow.push(rowData.LEDGER_NAME);
            if (col_grand_total === 1)
                newRow.push(parseFloat(rowData.GRAND_TOTAL).toFixed(2));
            if (col_cash === 1)
                newRow.push(parseFloat(rowData.RECEIPT_TO_CASH).toFixed(2));
            if (col_bank === 1)
                newRow.push(parseFloat(rowData.RECEIPT_TO_BANK).toFixed(2));

            if (col_balance === 1) {
                const balance = (parseFloat(rowData.GRAND_TOTAL) -
                        (parseFloat(rowData.RECEIPT_TO_CASH) +
                                parseFloat(rowData.RECEIPT_TO_BANK))).toFixed(2);
                newRow.push(balance);
            }
            if (col_action === 1)
                newRow.push(`<td class="text-center">
                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="editBtnClick(${rowData.ID})">View Invoice</a>
                    </li>    
                                                    
                </ul>
            </td>`);

            // Add the new row to the table
            let addedNode = table.row.add(newRow).draw(false).node();
            $(addedNode).attr('title', `Double-click on the invoice you want to edit`);
            $(addedNode).on('dblclick', function () {
                rowClicked(rowData);
            });

            // --- CORRECTED STYLING LOGIC ---
            // Keep track of the current visible column index
            let visibleColumnIndex = 0;

            if (col_sl === 1)
                visibleColumnIndex++;
            if (col_date === 1)
                visibleColumnIndex++;
            if (col_invoice_no === 1)
                visibleColumnIndex++;
            if (col_party_name === 1)
                visibleColumnIndex++;

            // Apply 'text-end' for numeric columns
            if (col_grand_total === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-end');
                visibleColumnIndex++;
            }
            if (col_cash === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-end');
                visibleColumnIndex++;
            }
            if (col_bank === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-end');
                visibleColumnIndex++;
            }
            if (col_balance === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-end');
                visibleColumnIndex++;
            }

            // Apply 'text-center' for the action column
            if (col_action === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-center');
                visibleColumnIndex++;
            }

            $(addedNode).tooltip();
        }

        table.draw(); // Redraw the table once at the end for better

        let invoiceCount = masterList.length; // Count of invoices
        let totalAmount = masterList.reduce((acc, row) => acc + (parseFloat(row.GRAND_TOTAL) || 0), 0);
        let totalCash = masterList.reduce((acc, row) => acc + (parseFloat(row.RECEIPT_TO_CASH) || 0), 0);
        let totalBank = masterList.reduce((acc, row) => acc + (parseFloat(row.RECEIPT_TO_BANK) || 0), 0);
        let totalBalance = totalAmount - (totalCash + totalBank);

        let amounts = [parseInt(invoiceCount), totalAmount.toFixed(2), totalCash.toFixed(2), totalBank.toFixed(2), totalBalance.toFixed(2)];
        $('.counters').each((index, elem) => $(elem).attr('data-count', amounts[index]));
        countersTimer();
    }

    const rowClicked = (row) => {
        if (row.CATEGORY === "SALE") {
            window.location = "/voucher/sale/" + row.ID;
            return;
        }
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
        const companyName = "<?= Session::getCompanyName() ?>";

        // Get date range from input
        const dateRange = $("#DURATION_DATE").val() || "";
        let fromDate = "", toDate = "";
        if (dateRange.includes(" - ")) {
            [fromDate, toDate] = dateRange.split(" - ");
        }

        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('RECEIPT AGAINST SALE REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(16);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        doc.setFontSize(10);
        doc.text(`Date From: ${fromDate}`, 14, 30);
        doc.text(`Date To: ${toDate}`, doc.internal.pageSize.getWidth() - 14, 30, {align: 'right'});

        const startY = 35;

        // Build columns dynamically based on config
        const columns = [];
        if (col_sl) columns.push({header: 'SL NO', dataKey: 'sl_no'});
        if (col_date) columns.push({header: 'Date', dataKey: 'date'});
        if (col_invoice_no) columns.push({header: 'Invoice No', dataKey: 'VCH_NO'});
        if (col_party_name) columns.push({header: 'Party Name', dataKey: 'LEDGER_NAME'});
        if (col_grand_total) columns.push({header: 'Grand Total', dataKey: 'GRAND_TOTAL'});
        if (col_cash) columns.push({header: 'Cash', dataKey: 'RECEIPT_TO_CASH'});
        if (col_bank) columns.push({header: 'Bank', dataKey: 'RECEIPT_TO_BANK'});
        if (col_balance) columns.push({header: 'Balance', dataKey: 'BALANCE'});

        // Prepare rows
        const rows = masterList.map((item, index) => {
            const row = {};
            if (col_sl) row.sl_no = index + 1;
            if (col_date) row.date = new Date(item.LONGDATE * 1000).toLocaleDateString();
            if (col_invoice_no) row.VCH_NO = item.VCH_NO;
            if (col_party_name) row.LEDGER_NAME = item.LEDGER_NAME;
            if (col_grand_total) row.GRAND_TOTAL = parseFloat(item.GRAND_TOTAL || 0).toFixed(2);
            if (col_cash) row.RECEIPT_TO_CASH = parseFloat(item.RECEIPT_TO_CASH || 0).toFixed(2);
            if (col_bank) row.RECEIPT_TO_BANK = parseFloat(item.RECEIPT_TO_BANK || 0).toFixed(2);
            if (col_balance) {
                const balance = (parseFloat(item.GRAND_TOTAL || 0) -
                    ((parseFloat(item.RECEIPT_TO_CASH || 0)) + (parseFloat(item.RECEIPT_TO_BANK || 0)))).toFixed(2);
                row.BALANCE = balance;
            }
            return row;
        });

        // Calculate totals for visible columns
        const totals = {};
        if (col_grand_total)
            totals.GRAND_TOTAL = masterList.reduce((acc, item) => acc + (parseFloat(item.GRAND_TOTAL) || 0), 0).toFixed(2);
        if (col_cash)
            totals.RECEIPT_TO_CASH = masterList.reduce((acc, item) => acc + (parseFloat(item.RECEIPT_TO_CASH) || 0), 0).toFixed(2);
        if (col_bank)
            totals.RECEIPT_TO_BANK = masterList.reduce((acc, item) => acc + (parseFloat(item.RECEIPT_TO_BANK) || 0), 0).toFixed(2);
        if (col_balance)
            totals.BALANCE = masterList.reduce((acc, item) => acc + (parseFloat(item.GRAND_TOTAL || 0) -
                ((parseFloat(item.RECEIPT_TO_CASH || 0)) + (parseFloat(item.RECEIPT_TO_BANK || 0)))), 0).toFixed(2);

        // Build footer row
        const footRow = [];
        columns.forEach((col, idx) => {
            if (col.dataKey === 'sl_no') {
                footRow.push('Total');
            } else if (totals[col.dataKey] !== undefined) {
                footRow.push(totals[col.dataKey]);
            } else {
                footRow.push('');
            }
        });

        // Set column styles for right alignment of numeric columns
        const numericKeys = ['GRAND_TOTAL', 'RECEIPT_TO_CASH', 'RECEIPT_TO_BANK', 'BALANCE'];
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
        // Use date range input for consistency
        const dateRange = $("#DURATION_DATE").val() || "";
        let fromDate = "", toDate = "";
        if (dateRange.includes(" - ")) {
            [fromDate, toDate] = dateRange.split(" - ");
        }

        // Build columns dynamically based on config
        const columns = [];
        if (col_sl) columns.push('SL NO');
        if (col_date) columns.push('Date');
        if (col_invoice_no) columns.push('Invoice No');
        if (col_party_name) columns.push('Party Name');
        if (col_grand_total) columns.push('Grand Total');
        if (col_cash) columns.push('Cash');
        if (col_bank) columns.push('Bank');
        if (col_balance) columns.push('Balance');

        // Build row data
        const rows = masterList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            if (col_sl) row[columns[colIdx++]] = index + 1;
            if (col_date) row[columns[colIdx++]] = new Date(item.LONGDATE * 1000).toLocaleDateString();
            if (col_invoice_no) row[columns[colIdx++]] = item.VCH_NO;
            if (col_party_name) row[columns[colIdx++]] = item.LEDGER_NAME;
            if (col_grand_total) row[columns[colIdx++]] = parseFloat(item.GRAND_TOTAL || 0).toFixed(2);
            if (col_cash) row[columns[colIdx++]] = parseFloat(item.RECEIPT_TO_CASH || 0).toFixed(2);
            if (col_bank) row[columns[colIdx++]] = parseFloat(item.RECEIPT_TO_BANK || 0).toFixed(2);
            if (col_balance) {
                const balance = (parseFloat(item.GRAND_TOTAL || 0) -
                    ((parseFloat(item.RECEIPT_TO_CASH || 0)) + (parseFloat(item.RECEIPT_TO_BANK || 0)))).toFixed(2);
                row[columns[colIdx++]] = balance;
            }
            return row;
        });

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});

        // Calculate totals for visible columns
        const totals = [];
        let colIdx = 0;
        if (col_sl) totals.push('Total');
        if (col_date) totals.push('');
        if (col_invoice_no) totals.push('');
        if (col_party_name) totals.push('');
        if (col_grand_total) totals.push(masterList.reduce((acc, item) => acc + (parseFloat(item.GRAND_TOTAL) || 0), 0).toFixed(2));
        if (col_cash) totals.push(masterList.reduce((acc, item) => acc + (parseFloat(item.RECEIPT_TO_CASH) || 0), 0).toFixed(2));
        if (col_bank) totals.push(masterList.reduce((acc, item) => acc + (parseFloat(item.RECEIPT_TO_BANK) || 0), 0).toFixed(2));
        if (col_balance) totals.push(masterList.reduce((acc, item) => acc + (parseFloat(item.GRAND_TOTAL || 0) -
            ((parseFloat(item.RECEIPT_TO_CASH || 0)) + (parseFloat(item.RECEIPT_TO_BANK || 0)))), 0).toFixed(2));

        // Add footer row with totals
        XLSX.utils.sheet_add_aoa(worksheet, [totals], {origin: -1});

        // Apply right alignment to numeric columns (for supported viewers)
        columns.forEach((col, idx) => {
            if (['Grand Total', 'Cash', 'Bank', 'Balance'].includes(col)) {
                const colLetter = XLSX.utils.encode_col(idx);
                const lastRow = rows.length + 1;
                worksheet[`${colLetter}${lastRow}`] = worksheet[`${colLetter}${lastRow}`] || {};
                worksheet[`${colLetter}${lastRow}`].s = {alignment: {horizontal: "right"}};
            }
        });

        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Receipt Against Sale Report");

        const fileName = `RECEIPT_AGAINST_SALE_REPORT_${fromDate}_to_${toDate}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }


    const printInvoice = (id) => {
        window.open('/print_action/pos_invoice/<?= Session::getCompanyUUID() ?>/' + id, "popupWindow", "width=1000,height=600,scrollbars=yes");
    }

    const pdfInvoice = (id) => {
        window.open('/print_action/invoice_pdf/<?= Session::getCompanyUUID() ?>/' + id, "popupWindow", "width=1000,height=600,scrollbars=yes");
    }

    const delete_sale_invoice = (id) => {
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, delete it!",
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-danger ml-1"
            },
            buttonsStyling: false,
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/sale_save/remove_invoice/" + id, // Updated URL for sale invoice deletion
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now(),
                        contentType: 'application/json'
                    },
                    success: (resp) => {
                        let json = JSON.parse(resp);
                        let success = parseInt(json.SUCCESS);
                        if (success > 0) {
                            Swal.fire({
                                icon: "success",
                                title: "Deleted!",
                                text: "The sale invoice has been deleted.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            loadDataByDate(); // Ensure this function updates the relevant data, possibly related to sale invoices
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: "There was an issue deleting the sale invoice.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                        }
                    },
                    error: function (xhr, status, error) {
                        Swal.fire({
                            icon: "error",
                            title: "Error",
                            text: "There was an issue deleting the sale invoice.",
                            customClass: {
                                confirmButton: "btn btn-success"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "The sale invoice is safe :)",
                    icon: "error",
                    customClass: {
                        confirmButton: "btn btn-success"
                    }
                });
            }
        });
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