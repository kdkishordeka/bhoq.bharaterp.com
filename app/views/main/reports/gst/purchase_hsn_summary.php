<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}

require view_path . "/global/head.php";

$page_name = "Sale"
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>HSN <?=$page_name?> Reports</h4>
                    <h6>HSN <?=$page_name?> Reports</h6>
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
        </div>

        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters">0</h3>
                    <p>Total Qnty</p>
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
                            
                            
                            <div class="col-md-3">
                                <label class="form-label">Item</label>
                                <select class="form-control" id="ITEM_FILTER">
                                    <option value="">All Item</option>
                                    <!-- Options will be populated dynamically -->
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">HSN/HSC</label>
                                <select class="form-control" id="HSN_FILTER">
                                    <option value="">All HSN/HSC</option>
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
                                                "HNS code",
                                                "Description",
                                                "UQC",
                                                "Total Qty",
                                                "Taxable",
                                                "IGST",
                                                "CGST",
                                                "SGST",
                                                "CESS",
                                                "Total Tax",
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
                                <th style="width: 100px;">HNS/HSC</th>
                                <th>Item Name</th>
                                <th class="text-end" style="width: 40px;">Unit</th>
                                <th class="text-end" style="width: 80px;">Total Qty</th>
                                <th class="text-end" style="width: 100px;">Tax %</th>
                                <th class="text-end" style="width: 100px;">Taxable Value</th>
                                <th class="text-end" style="width: 100px;">IGST</th>
                                <th class="text-end" style="width: 100px;">CGST</th>
                                <th class="text-end" style="width: 100px;">SGST</th>
                                <th class="text-end" style="width: 100px;">CESS</th>
                                <th class="text-center" style="width: 15px;">Total Amount</th>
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

        $('#generate-excel').click(function () {
            exportTableToExcel();
        });

        $("#search").on("keyup", function () {
            var value = $(this).val().toLowerCase();
            $('.datatable').DataTable().search(value).draw();
        });

        $("#ITEM_FILTER, #HSN_FILTER").on("change", function () {
            updateDataTable();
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
                url: "/api/tbl_config/setdata/<?= strtoupper(str_replace(' ', '_', $page_name)); ?>_HSN_SUMMARY",
                type: 'POST',
                data: $("#table_columns").serialize(),
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': `<?= Session::getUserId() ?>`,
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
            url: "/api/gst_report/hsn_summary_report",
            type: "POST",
            data: {START_DATE: array[0], END_DATE: array[1], VCH_TYPE: "PURCHASE", "IO": "IN"},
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
                    populateItemFilter();
                    populateHSNFilter();
                    updateDataTable();
                } else {
                    masterList = [];
                    populateItemFilter();
                    populateHSNFilter();
                    updateDataTable();
                }
            }
        });
    }

    function populateItemFilter() {
        const itemSet = new Set(masterList.map(row => row.ITEM_NAME));
        const $itemFilter = $("#ITEM_FILTER");
        $itemFilter.empty().append('<option value="">All Item</option>');
        Array.from(itemSet).sort().forEach(name => {
            $itemFilter.append(`<option value="${name}">${name}</option>`);
        });
    }

    function populateHSNFilter() {
        const hsnSet = new Set(masterList.map(row => row.HSN_CODE));
        const $hsnFilter = $("#HSN_FILTER");
        $hsnFilter.empty().append('<option value="">All HSN/HSC</option>');
        Array.from(hsnSet).sort().forEach(code => {
            $hsnFilter.append(`<option value="${code}">${code}</option>`);
        });
    }

    function updateDataTable() {
        let table = $('.datatable').DataTable();
        table.clear();

        const selectedParty = $("#PARTY_FILTER").val();
        const selectedItem = $("#ITEM_FILTER").val();
        const selectedHSN = $("#HSN_FILTER").val();

        let filteredList = masterList;
        if (selectedParty) {
            filteredList = filteredList.filter(row => row.LEDGER_NAME === selectedParty);
        }
        if (selectedItem) {
            filteredList = filteredList.filter(row => row.ITEM_NAME === selectedItem);
        }
        if (selectedHSN) {
            filteredList = filteredList.filter(row => row.HSN_CODE === selectedHSN);
        }

        for (let i = 0; i < filteredList.length; i++) {
            let rowData = filteredList[i];
            let newRow = [
                i + 1,
                rowData.HSN_CODE,
                rowData.ITEM_NAME,
                rowData.UNIT,
                rowData.TOTAL_QNTY,
                rowData.GST_PERCENTAGE,
                parseFloat(rowData.TAXABLE_VALUE).toFixed(2),
                parseFloat(rowData.IGST).toFixed(2),
                parseFloat(rowData.SGST).toFixed(2),
                parseFloat(rowData.CGST).toFixed(2),
                parseFloat(rowData.CESS).toFixed(2),
                parseFloat(rowData.TOTAL_TAX).toFixed(2),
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
            table.cell(i, 10).nodes().to$().addClass('text-end');
            table.cell(i, 11).nodes().to$().addClass('text-end');
            table.cell(i, 12).nodes().to$().addClass('text-center');
        }
        table.draw();

        let totalQnty = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_QNTY) || 0), 0);
        let taxableTotal = filteredList.reduce((acc, row) => acc + (parseFloat(row.TAXABLE_VALUE) || 0), 0);
        let cgstTotal = filteredList.reduce((acc, row) => acc + (parseFloat(row.CGST) || 0), 0);
        let sgstTotal = filteredList.reduce((acc, row) => acc + (parseFloat(row.SGST) || 0), 0);
        let igstTotal = filteredList.reduce((acc, row) => acc + (parseFloat(row.IGST) || 0), 0);
        let cessTotal = filteredList.reduce((acc, row) => acc + (parseFloat(row.CESS) || 0), 0);

        let amounts = [
            totalQnty.toFixed(2),
            taxableTotal.toFixed(2),
            igstTotal.toFixed(2),
            cgstTotal.toFixed(2),
            sgstTotal.toFixed(2),
            cessTotal.toFixed(2)
        ];
        $('.counters').each((index, elem) => $(elem).attr('data-count', amounts[index]));
        countersTimer();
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
        doc.text('HSN <?=strtoupper(str_replace(' ', '_', $page_name));?> SUMMARY REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(14);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        doc.setFontSize(10);
        doc.text(`Date From: ${fromDate}`, 14, 30);
        doc.text(`Date To: ${toDate}`, doc.internal.pageSize.getWidth() - 14, 30, {align: 'right'});

        const startY = 35;

        const columns = [
            {header: 'Sl No', dataKey: 'sl_no'},
            {header: 'HSN code', dataKey: 'HSN_CODE'},
            {header: 'Description', dataKey: 'ITEM_NAME'},
            {header: 'UQC', dataKey: 'UNIT'},
            {header: 'Total Qty', dataKey: 'TOTAL_QNTY'},
            {header: 'Tax %', dataKey: 'GST_PERCENTAGE'},
            {header: 'Taxable Value', dataKey: 'TAXABLE_VALUE'},
            {header: 'IGST', dataKey: 'IGST'},
            {header: 'CGST', dataKey: 'CGST'},
            {header: 'SGST', dataKey: 'SGST'},
            {header: 'CESS', dataKey: 'CESS'},
            {header: 'Total Tax', dataKey: 'TOTAL_TAX'}
        ];

        // Get filtered data as shown in table
        const selectedItem = $("#ITEM_FILTER").val();
        const selectedHSN = $("#HSN_FILTER").val();

        let filteredList = masterList;
        if (selectedItem) {
            filteredList = filteredList.filter(row => row.ITEM_NAME === selectedItem);
        }
        if (selectedHSN) {
            filteredList = filteredList.filter(row => row.HSN_CODE === selectedHSN);
        }

        // Build row data
        const rows = filteredList.map((item, index) => ({
            sl_no: index + 1,
            HSN_CODE: item.HSN_CODE,
            ITEM_NAME: item.ITEM_NAME,
            UNIT: item.UNIT,
            TOTAL_QNTY: parseFloat(item.TOTAL_QNTY || 0).toFixed(2),
            GST_PERCENTAGE: parseFloat(item.GST_PERCENTAGE || 0).toFixed(2),
            TAXABLE_VALUE: parseFloat(item.TAXABLE_VALUE || 0).toFixed(2),
            IGST: parseFloat(item.IGST || 0).toFixed(2),
            CGST: parseFloat(item.CGST || 0).toFixed(2),
            SGST: parseFloat(item.SGST || 0).toFixed(2),
            CESS: parseFloat(item.CESS || 0).toFixed(2),
            TOTAL_TAX: parseFloat(item.TOTAL_TAX || 0).toFixed(2)
        }));

        // Compute totals
        const totals = {
            TOTAL_QNTY: filteredList.reduce((a, b) => a + parseFloat(b.TOTAL_QNTY || 0), 0).toFixed(2),
            TAXABLE_VALUE: filteredList.reduce((a, b) => a + parseFloat(b.TAXABLE_VALUE || 0), 0).toFixed(2),
            IGST: filteredList.reduce((a, b) => a + parseFloat(b.IGST || 0), 0).toFixed(2),
            CGST: filteredList.reduce((a, b) => a + parseFloat(b.CGST || 0), 0).toFixed(2),
            SGST: filteredList.reduce((a, b) => a + parseFloat(b.SGST || 0), 0).toFixed(2),
            CESS: filteredList.reduce((a, b) => a + parseFloat(b.CESS || 0), 0).toFixed(2),
            TOTAL_TAX: filteredList.reduce((a, b) => a + parseFloat(b.TOTAL_TAX || 0), 0).toFixed(2)
        };

        // Build footer row
        const footRow = [
            'Total', '', '', '',
            totals.TOTAL_QNTY,
            '', // Tax %
            totals.TAXABLE_VALUE,
            totals.IGST,
            totals.CGST,
            totals.SGST,
            totals.CESS,
            totals.TOTAL_TAX
        ];

        // Set column styles for right alignment of numeric columns
        const columnStyles = {
            4: {halign: 'right'},
            5: {halign: 'right'},
            6: {halign: 'right'},
            7: {halign: 'right'},
            8: {halign: 'right'},
            9: {halign: 'right'},
            10: {halign: 'right'},
            11: {halign: 'right'}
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

        const fileName = `HSN_<?=strtoupper(str_replace(' ', '_', $page_name));?>_REPORT_${fromDate}_to_${toDate}.pdf`;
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
            'HSN code',
            'Description',
            'UQC',
            'Total Qty',
            'Tax %',
            'Taxable Value',
            'IGST',
            'CGST',
            'SGST',
            'CESS',
            'Total Amount'
        ];

        // Get filtered data as shown in table
        const selectedItem = $("#ITEM_FILTER").val();
        const selectedHSN = $("#HSN_FILTER").val();

        let filteredList = masterList;
        if (selectedItem) {
            filteredList = filteredList.filter(row => row.ITEM_NAME === selectedItem);
        }
        if (selectedHSN) {
            filteredList = filteredList.filter(row => row.HSN_CODE === selectedHSN);
        }

        // Build row data
        const rows = filteredList.map((item, index) => [
            index + 1,
            item.HSN_CODE,
            item.ITEM_NAME,
            item.UNIT,
            parseFloat(item.TOTAL_QNTY || 0).toFixed(2),
            parseFloat(item.GST_PERCENTAGE || 0).toFixed(2),
            parseFloat(item.TAXABLE_VALUE || 0).toFixed(2),
            parseFloat(item.IGST || 0).toFixed(2),
            parseFloat(item.CGST || 0).toFixed(2),
            parseFloat(item.SGST || 0).toFixed(2),
            parseFloat(item.CESS || 0).toFixed(2),
            parseFloat(item.TOTAL_TAX || 0).toFixed(2)
        ]);

        // Calculate totals
        const totals = [
            'Total', '', '', '',
            filteredList.reduce((acc, row) => acc + parseFloat(row.TOTAL_QNTY || 0), 0).toFixed(2),
            '', // Tax % not summed
            filteredList.reduce((acc, row) => acc + parseFloat(row.TAXABLE_VALUE || 0), 0).toFixed(2),
            filteredList.reduce((acc, row) => acc + parseFloat(row.IGST || 0), 0).toFixed(2),
            filteredList.reduce((acc, row) => acc + parseFloat(row.CGST || 0), 0).toFixed(2),
            filteredList.reduce((acc, row) => acc + parseFloat(row.SGST || 0), 0).toFixed(2),
            filteredList.reduce((acc, row) => acc + parseFloat(row.CESS || 0), 0).toFixed(2),
            filteredList.reduce((acc, row) => acc + parseFloat(row.TOTAL_TAX || 0), 0).toFixed(2)
        ];

        // Create worksheet and add data
        const worksheet = XLSX.utils.aoa_to_sheet([columns, ...rows, totals]);
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "HSN <?=strtoupper(str_replace(' ', ' ', $page_name));?> REPORT");

        const fileName = `HSN_<?=strtoupper(str_replace(' ', '_', $page_name));?>_REPORT_${fromDate}_to_${toDate}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }
</script>