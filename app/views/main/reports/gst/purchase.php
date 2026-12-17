<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}

require view_path . "/global/head.php";
$page_name = "Purchase";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>GST Reports <?= $page_name ?></h4>
                    <h6>GST Reports <?= $page_name ?></h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" id="generate-pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li class="">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" id="generate-excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
            </ul>
            <div class="page-btn">
                <a id="reconcileBtn" href="javascript:void(0);" class="btn btn-primary" onclick="reconcile_data()"><i class="ti ti-refresh me-1"></i>Reconcile Data</a>
            </div>
        </div>
        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters">0</h3>
                    <p>Invoices</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0</h3>
                    <p>Taxable Total</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0</h3>
                    <p>IGST Total</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0</h3>
                    <p>CGST Total</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0.00</h3>
                    <p>SGST Total</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0.00</h3>
                    <p>CESS Total</p>
                </div>
            </div>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px; margin-top: -15px;">
            <div class="card-header">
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

                            <div class="col-md-4">
                                <label class="form-label">Party</label>
                                <select class="form-control" id="PARTY_FILTER">
                                    <option value="">All Parties</option>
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
                                                "Date",
                                                "Invoice No",
                                                "Party Name",
                                                "Taxable",
                                                "IGST",
                                                "CGST",
                                                "SGST",
                                                "CESS",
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
                                <th style="width: 20px">Sl No</th>
                                <th style="width: 100px;">Date</th>
                                <th style="width: 100px;">Invoice No</th>
                                <th>Party Name</th>
                                <th class="text-end" style="width: 100px;">Taxable</th>
                                <th class="text-end" style="width: 100px;">IGST</th>
                                <th class="text-end" style="width: 100px;">CGST</th>
                                <th class="text-end" style="width: 100px;">SGST</th>
                                <th class="text-end" style="width: 100px;">CESS</th>
                                <th class="text-end" style="width: 100px;">Total Tax</th>
                                <th class="text-center" style="width: 15px;">Action</th>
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
    let masterList = [];

    $(document).ready(function () {
        loadDataByDate();
        save_dataset_column();
        changetabledata();
        setupAutoDateRefresh();

        $('#generate-pdf').click(function () {
            generatePDF();
        });

        $("#PARTY_FILTER").on("change", function () {
            updateDataTable();
        });

        $('#generate-excel').click(function () {
            exportTableToExcel();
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
                url: "/api/tbl_config/setdata/<?= strtoupper(str_replace(' ', '_', $page_name)); ?>_GST_REPORT",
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

    const reconcile_data = () => {
        const btn = $("#reconcileBtn");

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

        btn.prop("disabled", true).addClass("disabled");
        toastr.info("Reconciling... Please wait", "Processing", {closeButton: true, tapToDismiss: false});

        $.ajax({
            url: "/api/gst_report/reconcile_data",
            type: "POST",
            data: {START_DATE: array[0], END_DATE: array[1], VCH_TYPE: "PURCHASE", IO: "IN"},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': <?= Session::getUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);

                if (success > 0) {
                    toastr.success("Reconciliation completed successfully!", "Success", {closeButton: true, tapToDismiss: false});
                    loadDataByDate();
                } else {
                    toastr.warning("No data found to reconcile.", "Info", {closeButton: true, tapToDismiss: false});
                }
            },
            error: () => {
                toastr.error("Something went wrong. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
            },
            complete: () => {
                btn.prop("disabled", false).removeClass("disabled");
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
            url: "/api/gst_report",
            type: "POST",
            data: {START_DATE: array[0], END_DATE: array[1], VCH_TYPE: "PURCHASE", IO: "IN"},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': <?= Session::getUserId() ?>,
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
            let newRow = [
                i + 1,
                formatTimestampToDate(rowData.LONGDATE * 1000),
                rowData.VCH_NO,
                rowData.LEDGER_NAME,
                parseFloat(rowData.TAXABLE_VALUE).toFixed(2),
                parseFloat(rowData.IGST).toFixed(2),
                parseFloat(rowData.CGST).toFixed(2),
                parseFloat(rowData.SGST).toFixed(2),
                parseFloat(rowData.CESS).toFixed(2),
                parseFloat(rowData.TOTAL_TAX_AMOUNT).toFixed(2),
                `<a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="printInvoice('${rowData.UUID}')"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">Print Invoice</a>
                    </li>
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="pdfInvoice('${rowData.UUID}')"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">Print Invoice</a>
                    </li>
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="editBtnClick(${rowData.ID})"><img src="/assets/img/icons/edit.svg" class="me-2" alt="img">Edit Invoice</a>
                    </li>    
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="duplicate(${rowData.ID})"><img src="/assets/img/icons/delete1.svg" class="me-2" alt="img">Duplicate It</a>
                    </li>                                
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="delete_invoice(${rowData.ID})"><img src="/assets/img/icons/delete1.svg" class="me-2" alt="img">Delete</a>
                    </li>                                
                </ul>`
            ];
            table.row.add(newRow).draw().node();
            table.cell(i, 4).nodes().to$().addClass('text-end');
            table.cell(i, 5).nodes().to$().addClass('text-end');
            table.cell(i, 6).nodes().to$().addClass('text-end');
            table.cell(i, 7).nodes().to$().addClass('text-end');
            table.cell(i, 8).nodes().to$().addClass('text-end');
            table.cell(i, 9).nodes().to$().addClass('text-end');
            table.cell(i, 10).nodes().to$().addClass('text-center');
        }
        table.draw();

        let invoiceCount = filteredList.length;
        let taxableTotal = filteredList.reduce((acc, row) => acc + (parseFloat(row.TAXABLE_VALUE) || 0), 0);
        let igstTotal = filteredList.reduce((acc, row) => acc + (parseFloat(row.IGST) || 0), 0);
        let cgstTotal = filteredList.reduce((acc, row) => acc + (parseFloat(row.CGST) || 0), 0);
        let sgstTotal = filteredList.reduce((acc, row) => acc + (parseFloat(row.SGST) || 0), 0);
        let cessTotal = filteredList.reduce((acc, row) => acc + (parseFloat(row.CESS) || 0), 0);

        let amounts = [
            parseInt(invoiceCount),
            taxableTotal.toFixed(2),
            igstTotal.toFixed(2),
            cgstTotal.toFixed(2),
            sgstTotal.toFixed(2),
            cessTotal.toFixed(2)
        ];
        $('.counters').each((index, elem) => $(elem).attr('data-count', amounts[index]));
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

        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('GST SALE REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(16);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        doc.setFontSize(10);
        doc.text(`Date From: ${fromDate}`, 14, 30);
        doc.text(`Date To: ${toDate}`, doc.internal.pageSize.getWidth() - 14, 30, {align: 'right'});

        const startY = 35;

        // GST Sale columns
        const columns = [
            {header: 'Sl No', dataKey: 'sl_no'},
            {header: 'Date', dataKey: 'date'},
            {header: 'Invoice No', dataKey: 'VCH_NO'},
            {header: 'Party Name', dataKey: 'LEDGER_NAME'},
            {header: 'Taxable', dataKey: 'TAXABLE_VALUE'},
            {header: 'IGST', dataKey: 'IGST'},
            {header: 'CGST', dataKey: 'CGST'},
            {header: 'SGST', dataKey: 'SGST'},
            {header: 'CESS', dataKey: 'CESS'},
            {header: 'Total Amount', dataKey: 'TOTAL_AMOUNT'}
        ];

        // Build row data
        const rows = masterList.map((item, index) => ({
                sl_no: index + 1,
                date: formatTimestampToDate(item.LONGDATE * 1000),
                VCH_NO: item.VCH_NO,
                LEDGER_NAME: item.LEDGER_NAME,
                TAXABLE_VALUE: parseFloat(item.TAXABLE_VALUE || 0).toFixed(2),
                IGST: parseFloat(item.IGST || 0).toFixed(2),
                CGST: parseFloat(item.CGST || 0).toFixed(2),
                SGST: parseFloat(item.SGST || 0).toFixed(2),
                CESS: parseFloat(item.CESS || 0).toFixed(2),
                TOTAL_AMOUNT: parseFloat(item.TOTAL_AMOUNT || 0).toFixed(2)
            }));

        // Compute totals
        const totals = {
            TAXABLE_VALUE: masterList.reduce((a, b) => a + parseFloat(b.TAXABLE_VALUE || 0), 0).toFixed(2),
            IGST: masterList.reduce((a, b) => a + parseFloat(b.IGST || 0), 0).toFixed(2),
            CGST: masterList.reduce((a, b) => a + parseFloat(b.CGST || 0), 0).toFixed(2),
            SGST: masterList.reduce((a, b) => a + parseFloat(b.SGST || 0), 0).toFixed(2),
            CESS: masterList.reduce((a, b) => a + parseFloat(b.CESS || 0), 0).toFixed(2),
            TOTAL_AMOUNT: masterList.reduce((a, b) => a + parseFloat(b.TOTAL_AMOUNT || 0), 0).toFixed(2)
        };

        // Build footer row
        const footRow = [
            'Total', '', '', '',
            totals.TAXABLE_VALUE,
            totals.IGST,
            totals.CGST,
            totals.SGST,
            totals.CESS,
            totals.TOTAL_AMOUNT
        ];

        // Set column styles for right alignment of numeric columns
        const columnStyles = {
            4: {halign: 'right'},
            5: {halign: 'right'},
            6: {halign: 'right'},
            7: {halign: 'right'},
            8: {halign: 'right'},
            9: {halign: 'right'}
        };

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

        const fileName = `GST_<?= strtoupper(str_replace(' ', '_', $page_name)); ?>_REPORT_${fromDate}_to_${toDate}.pdf`;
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

        const columns = [
            'Sl No',
            'Date',
            'Invoice No',
            'Party Name',
            'Taxable',
            'IGST',
            'CGST',
            'SGST',
            'CESS',
            'Total Amount'
        ];

        // Build row data
        const rows = masterList.map((item, index) => ({
                'Sl No': index + 1,
                'Date': formatTimestampToDate(item.LONGDATE * 1000),
                'Invoice No': item.VCH_NO,
                'Party Name': item.LEDGER_NAME,
                'Taxable': parseFloat(item.TAXABLE_VALUE || 0).toFixed(2),
                'IGST': parseFloat(item.IGST || 0).toFixed(2),
                'CGST': parseFloat(item.CGST || 0).toFixed(2),
                'SGST': parseFloat(item.SGST || 0).toFixed(2),
                'CESS': parseFloat(item.CESS || 0).toFixed(2),
                'Total Amount': parseFloat(item.TOTAL_AMOUNT || 0).toFixed(2)
            }));

        // Calculate totals
        const totals = [
            'Total', '', '', '',
            masterList.reduce((acc, row) => acc + parseFloat(row.TAXABLE_VALUE || 0), 0).toFixed(2),
            masterList.reduce((acc, row) => acc + parseFloat(row.IGST || 0), 0).toFixed(2),
            masterList.reduce((acc, row) => acc + parseFloat(row.CGST || 0), 0).toFixed(2),
            masterList.reduce((acc, row) => acc + parseFloat(row.SGST || 0), 0).toFixed(2),
            masterList.reduce((acc, row) => acc + parseFloat(row.CESS || 0), 0).toFixed(2),
            masterList.reduce((acc, row) => acc + parseFloat(row.TOTAL_AMOUNT || 0), 0).toFixed(2)
        ];

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});
        XLSX.utils.sheet_add_aoa(worksheet, [totals], {origin: -1});

        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "GST <?= $page_name; ?> Report");

        const fileName = `GST_<?= strtoupper(str_replace(' ', '_', $page_name)); ?>_REPORT_${fromDate}_to_${toDate}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }
</script>
