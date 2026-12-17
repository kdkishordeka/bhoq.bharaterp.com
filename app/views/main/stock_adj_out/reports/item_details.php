<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}

$item = $data["item"];
$page_name = "Stock Adjustment Out";
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4><?= $page_name ?> Item Details Report</h4>
                    <h6>Item Name : <b><?= htmlspecialchars($item["ITEM_NAME"]) ?></b></h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" id="generate-pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a></li>
                <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" id="generate-excel"><img src="/assets/img/icons/excel.svg" alt="img"></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">
            <div class="col-xl-3 col-lg-6 col-md-4 col-sm-6 col-12"><div class="card color-info bg-primary mb-4 text-end"><h3 class="counters">0</h3><p>Vouchers</p></div></div>
            <div class="col-xl-3 col-lg-6 col-md-4 col-sm-6 col-12"><div class="card color-info bg-primary mb-4 text-end"><h3 class="counters">0.00</h3><p>Total Qty Out</p></div></div>
            <div class="col-xl-3 col-lg-6 col-md-4 col-sm-6 col-12"><div class="card color-info bg-primary mb-4 text-end"><h3 class="counters">0.00</h3><p>Stock Value</p></div></div>
            <div class="col-xl-3 col-lg-6 col-md-4 col-sm-6 col-12"><div class="card color-info bg-primary mb-4 text-end"><h3 class="counters">0.00</h3><p>Average Rate</p></div></div>
        </div>

        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px; margin-top: -15px;">
            <div class="card-header" style="padding: 10px;">
                <div class="row align-items-end">
                    <div class="col-lg-10">
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label">Choose Date</label>
                                <div class="input-icon-start position-relative">
                                    <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy" readonly>
                                    <span class="input-icon-left"><i class="ti ti-calendar"></i></span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Ledger</label>
                                <select class="form-control" id="LEDGER_FILTER"><option value="">All Ledgers</option></select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" placeholder="Search">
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
                                            $columns = ["Serial No", "Date", "Voucher No", "Ledger", "Godown", "Qty Out", "Unit", "Rate", "Stock Value", "Remarks", "Created On", "Action"];
                                            foreach ($columns as $index => $label) {
                                                ?>
                                                <li class="sortable-item">
                                                    <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                        <span class="status-label"><i data-feather="menu" class="feather-menu"></i> <?= htmlspecialchars($label) ?></span>
                                                        <input type="checkbox" id="option<?= $index ?>" name="<?= $index ?>" data-column="<?= $index ?>" class="check" <?= checked($index, $report_config) ?>>
                                                        <label for="option<?= $index ?>" class="checktoggle"></label>
                                                    </div>
                                                </li>
                                            <?php } ?>
                                            <li><button type="submit" class="btn btn-submit w-100" id="btn_column_datasets">Submit</button></li>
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
                        <thead class="thead-light"><tr>
                            <?php if (Session::isRreportConfig(0, $report_config)) { ?><th class="text-center">Sl No</th><?php } ?>
                            <?php if (Session::isRreportConfig(1, $report_config)) { ?><th>Date</th><?php } ?>
                            <?php if (Session::isRreportConfig(2, $report_config)) { ?><th>Voucher No</th><?php } ?>
                            <?php if (Session::isRreportConfig(3, $report_config)) { ?><th>Ledger</th><?php } ?>
                            <?php if (Session::isRreportConfig(4, $report_config)) { ?><th>Godown</th><?php } ?>
                            <?php if (Session::isRreportConfig(5, $report_config)) { ?><th class="text-end">Qty Out</th><?php } ?>
                            <?php if (Session::isRreportConfig(6, $report_config)) { ?><th>Unit</th><?php } ?>
                            <?php if (Session::isRreportConfig(7, $report_config)) { ?><th class="text-end">Rate</th><?php } ?>
                            <?php if (Session::isRreportConfig(8, $report_config)) { ?><th class="text-end">Stock Value</th><?php } ?>
                            <?php if (Session::isRreportConfig(9, $report_config)) { ?><th>Remarks</th><?php } ?>
                            <?php if (Session::isRreportConfig(10, $report_config)) { ?><th>Created On</th><?php } ?>
                            <?php if (Session::isRreportConfig(11, $report_config)) { ?><th class="text-center">Action</th><?php } ?>
                        </tr></thead>
                        <tbody></tbody>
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
    col_vch_no = config === null ? 1 : parseInt(config[2]);
    col_ledger = config === null ? 1 : parseInt(config[3]);
    col_godown = config === null ? 1 : parseInt(config[4]);
    col_qty = config === null ? 1 : parseInt(config[5]);
    col_unit = config === null ? 1 : parseInt(config[6]);
    col_rate = config === null ? 1 : parseInt(config[7]);
    col_stock_value = config === null ? 1 : parseInt(config[8]);
    col_remarks = config === null ? 1 : parseInt(config[9]);
    col_created_on = config === null ? 1 : parseInt(config[10]);
    col_action = config === null ? 1 : parseInt(config[11]);

    let master = <?= json_encode($item) ?>;
    let masterList = [];
    let filteredList = [];
    const num = (value) => parseFloat(value || 0) || 0;
    const qtyOut = (row) => num(row.QNTY_BILLED || row.QNTY);
    const stockValue = (row) => num(row.COST_TOTAL_EXCL_TAX || row.TOTAL_AMOUNT_EXCL_TAX || row.TOTAL_AMOUNT || row.ITEM_TOTAL_EXCL_TAX);
    const rateValue = (row) => qtyOut(row) > 0 ? stockValue(row) / qtyOut(row) : num(row.COST_EXCL_TAX || row.PRICE_EXCL_TAX || row.PRICE);
    const remarksValue = (row) => row.MASTER_NOTES || row.DESCRIPTION || '';

    $(document).ready(() => {
        load_data_by_date();
        changetabledata();
        save_dataset_column();
        setupAutoDateRefresh();
        $('#generate-pdf').click(generatePDF);
        $('#generate-excel').click(exportTableToExcel);
        $('#LEDGER_FILTER').on('change', updateDataTable);
        $('#search').on('keyup', function () { $('.datatable').DataTable().search($(this).val().toLowerCase()).draw(); });
    });

    function setupAutoDateRefresh() {
        let debounceTimer;
        $('#DURATION_DATE').on('change input blur', function () {
            const dateRange = $(this).val();
            clearTimeout(debounceTimer);
            if (dateRange && dateRange.includes(' - ')) debounceTimer = setTimeout(load_data_by_date, 500);
        });
        $('#DURATION_DATE').on('apply.daterangepicker', load_data_by_date);
    }

    const changetabledata = () => {
        $(document).on('change', '.check', function () { $('#' + $(this).attr('id')).val($(this).prop('checked') ? '1' : '0'); });
    };

    function populateLedgerFilter() {
        const ledgerSet = new Set(masterList.map(row => row.LEDGER_NAME || '').filter(Boolean));
        const $filter = $('#LEDGER_FILTER');
        $filter.empty().append('<option value="">All Ledgers</option>');
        Array.from(ledgerSet).sort().forEach(name => $filter.append(`<option value="${name}">${name}</option>`));
    }

    const save_dataset_column = () => {
        $(document).on('click', '#btn_column_datasets', function (e) {
            e.preventDefault();
            $('input[type=checkbox]').each(function () { if (!$(this).is(':checked')) $(this).after($('<input type="hidden" />').attr('name', this.name).val(0)); });
            $.ajax({
                url: '/api/tbl_config/setdata/<?= strtoupper(str_replace(' ', '_', $page_name));?>_ITEM_DETAILS',
                type: 'POST',
                data: $('#table_columns').serialize(),
                headers: {'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()},
                datatype: 'json',
                success: function () { location.reload(); }
            });
        });
    };

    const load_data_by_date = () => {
        const dateRange = $('#DURATION_DATE').val();
        if (!dateRange) { toastr.warning('Please enter a date range!', 'Form validation', {closeButton: true, tapToDismiss: false}); return; }
        const array = splitting_the_date_range(dateRange);
        if (!array) { toastr.warning('Invalid date range. Please enter a valid date range in the format MM/DD/YYYY - MM/DD/YYYY.', 'Form validation', {closeButton: true, tapToDismiss: false}); return; }
        $.ajax({
            url: '/api/voucher_report/item_wise_invoice_summary',
            type: 'POST',
            data: {PRICING_ID: master.ID, START_DATE: array[0], END_DATE: array[1], VCH_TYPE: '<?= strtoupper(str_replace(' ', ' ', $page_name));?>'},
            headers: {'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now(), 'contentType': 'application/json'},
            success: (resp) => {
                let data = JSON.parse(resp);
                masterList = parseInt(data.SUCCESS) > 0 ? data.RS : [];
                populateLedgerFilter();
                updateDataTable();
            }
        });
    };

    const rowAction = (row) => `<td class="text-center"><a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></a><ul class="dropdown-menu"><li><a href="javascript:void(0);" class="dropdown-item" onclick="editBtnClick(${row.MASTER_ID})"><img src="/assets/img/icons/edit.svg" class="me-2" alt="img">View Voucher</a></li></ul></td>`;

    const updateDataTable = () => {
        let table = $('.datatable').DataTable();
        table.clear();
        const selectedLedger = $('#LEDGER_FILTER').val();
        filteredList = selectedLedger ? masterList.filter(row => row.LEDGER_NAME === selectedLedger) : [...masterList];

        for (let i = 0; i < filteredList.length; i++) {
            let row = filteredList[i];
            let newRow = [];
            if (col_sl) newRow.push(i + 1);
            if (col_date) newRow.push(millisToDate(num(row.LONGDATE) * 1000));
            if (col_vch_no) newRow.push(row.VCH_NO || '');
            if (col_ledger) newRow.push(row.LEDGER_NAME || '');
            if (col_godown) newRow.push(row.GODOWN_NAME || '');
            if (col_qty) newRow.push(qtyOut(row).toFixed(2));
            if (col_unit) newRow.push(row.UNIT || row.QNTY_UNIT || '');
            if (col_rate) newRow.push(rateValue(row).toFixed(2));
            if (col_stock_value) newRow.push(stockValue(row).toFixed(2));
            if (col_remarks) newRow.push(remarksValue(row));
            if (col_created_on) newRow.push(millisToDate(num(row.CREATE_ON) * 1000));
            if (col_action) newRow.push(rowAction(row));
            let addedNode = table.row.add(newRow).draw().node();
            $(addedNode).attr('title', 'Double-click to view voucher');
            $(addedNode).on('dblclick', function () { window.location = '/voucher/<?= strtolower(str_replace(' ', '_', $page_name));?>/' + row.MASTER_ID; });
            applyAlignment(table, i);
        }
        table.draw();
        updateCounters();
    };

    function applyAlignment(table, rowIndex) {
        let colIndex = 0;
        const advance = () => colIndex++;
        if (col_sl) { table.cell(rowIndex, colIndex).nodes().to$().addClass('text-center'); advance(); }
        if (col_date) advance();
        if (col_vch_no) advance();
        if (col_ledger) advance();
        if (col_godown) advance();
        if (col_qty) { table.cell(rowIndex, colIndex).nodes().to$().addClass('text-end'); advance(); }
        if (col_unit) advance();
        if (col_rate) { table.cell(rowIndex, colIndex).nodes().to$().addClass('text-end'); advance(); }
        if (col_stock_value) { table.cell(rowIndex, colIndex).nodes().to$().addClass('text-end'); advance(); }
        if (col_remarks) advance();
        if (col_created_on) advance();
        if (col_action) table.cell(rowIndex, colIndex).nodes().to$().addClass('text-center');
    }

    const updateCounters = () => {
        let vouchers = filteredList.length;
        let totalQty = filteredList.reduce((acc, row) => acc + qtyOut(row), 0);
        let totalValue = filteredList.reduce((acc, row) => acc + stockValue(row), 0);
        let avgRate = totalQty > 0 ? totalValue / totalQty : 0;
        let amounts = [vouchers, totalQty.toFixed(2), totalValue.toFixed(2), avgRate.toFixed(2)];
        $('.counters').each((index, elem) => $(elem).attr('data-count', amounts[index] || 0));
        countersTimer();
    };

    const exportColumns = () => {
        const columns = [];
        if (col_sl) columns.push({header: 'SL NO', dataKey: 'sl_no'});
        if (col_date) columns.push({header: 'Date', dataKey: 'date'});
        if (col_vch_no) columns.push({header: 'Voucher No', dataKey: 'VCH_NO'});
        if (col_ledger) columns.push({header: 'Ledger', dataKey: 'LEDGER_NAME'});
        if (col_godown) columns.push({header: 'Godown', dataKey: 'GODOWN_NAME'});
        if (col_qty) columns.push({header: 'Qty Out', dataKey: 'QTY_OUT'});
        if (col_unit) columns.push({header: 'Unit', dataKey: 'UNIT'});
        if (col_rate) columns.push({header: 'Rate', dataKey: 'RATE'});
        if (col_stock_value) columns.push({header: 'Stock Value', dataKey: 'STOCK_VALUE'});
        if (col_remarks) columns.push({header: 'Remarks', dataKey: 'REMARKS'});
        if (col_created_on) columns.push({header: 'Created On', dataKey: 'CREATE_ON'});
        return columns;
    };

    const exportRows = () => filteredList.map((item, index) => {
        const row = {};
        if (col_sl) row.sl_no = index + 1;
        if (col_date) row.date = millisToDate(num(item.LONGDATE) * 1000);
        if (col_vch_no) row.VCH_NO = item.VCH_NO || '';
        if (col_ledger) row.LEDGER_NAME = item.LEDGER_NAME || '';
        if (col_godown) row.GODOWN_NAME = item.GODOWN_NAME || '';
        if (col_qty) row.QTY_OUT = qtyOut(item).toFixed(2);
        if (col_unit) row.UNIT = item.UNIT || item.QNTY_UNIT || '';
        if (col_rate) row.RATE = rateValue(item).toFixed(2);
        if (col_stock_value) row.STOCK_VALUE = stockValue(item).toFixed(2);
        if (col_remarks) row.REMARKS = remarksValue(item);
        if (col_created_on) row.CREATE_ON = millisToDate(num(item.CREATE_ON) * 1000);
        return row;
    });

    function generatePDF() {
        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('landscape', 'mm', 'a4');
        const dateRange = $('#DURATION_DATE').val();
        const array = splitting_the_date_range(dateRange);
        if (!array) { toastr.warning('Please enter a valid date range!', 'Form validation', {closeButton: true, tapToDismiss: false}); return; }
        const companyName = '<?= Session::getCompanyName() ?>';
        const itemName = '<?= addslashes($item["ITEM_NAME"]) ?>';
        doc.setFontSize(16); doc.setFont('helvetica', 'bold');
        doc.text('<?= strtoupper($page_name) ?> ITEM DETAILS REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});
        doc.setFontSize(14); doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});
        doc.setFontSize(11); doc.text(`Item: ${itemName}`, doc.internal.pageSize.getWidth() / 2, 31, {align: 'center'});
        doc.setFontSize(10); doc.text(`Date From: ${array[0]}`, 14, 38); doc.text(`Date To: ${array[1]}`, doc.internal.pageSize.getWidth() - 14, 38, {align: 'right'});
        const columns = exportColumns();
        const numericKeys = ['QTY_OUT', 'RATE', 'STOCK_VALUE'];
        const columnStyles = {};
        columns.forEach((col, idx) => { if (numericKeys.includes(col.dataKey)) columnStyles[idx] = {halign: 'right'}; });
        const totals = [];
        columns.forEach(col => {
            if (col.dataKey === 'sl_no') totals.push('Total');
            else if (col.dataKey === 'QTY_OUT') totals.push(filteredList.reduce((a, b) => a + qtyOut(b), 0).toFixed(2));
            else if (col.dataKey === 'STOCK_VALUE') totals.push(filteredList.reduce((a, b) => a + stockValue(b), 0).toFixed(2));
            else totals.push('');
        });
        doc.autoTable({columns: columns, body: exportRows(), startY: 43, styles: {fontSize: 8, lineWidth: 0.1, lineColor: [0, 0, 0]}, theme: 'striped', headStyles: {fillColor: [221, 221, 221], textColor: 0}, foot: [totals], footStyles: {fillColor: [245, 245, 245], textColor: 0, fontStyle: 'bold'}, columnStyles: columnStyles});
        doc.save(`<?= strtoupper(str_replace(' ', '_', $page_name));?>_ITEM_DETAILS_${array[0]}_to_${array[1]}.pdf`);
    }

    function exportTableToExcel() {
        const dateRange = $('#DURATION_DATE').val();
        const array = splitting_the_date_range(dateRange);
        if (!array) { toastr.warning('Please enter a valid date range!', 'Form validation', {closeButton: true, tapToDismiss: false}); return; }
        const columns = exportColumns().map(col => col.header);
        const rows = exportRows().map(row => {
            const out = {};
            exportColumns().forEach(col => out[col.header] = row[col.dataKey] || '');
            return out;
        });
        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});
        const totals = [];
        columns.forEach(col => {
            if (col === 'SL NO') totals.push('Total');
            else if (col === 'Qty Out') totals.push(filteredList.reduce((acc, row) => acc + qtyOut(row), 0).toFixed(2));
            else if (col === 'Stock Value') totals.push(filteredList.reduce((acc, row) => acc + stockValue(row), 0).toFixed(2));
            else totals.push('');
        });
        XLSX.utils.sheet_add_aoa(worksheet, [totals], {origin: -1});
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, '<?= $page_name ?> Item Details');
        XLSX.writeFile(workbook, `<?= strtoupper(str_replace(' ', '_', $page_name));?>_ITEM_DETAILS_${array[0]}_to_${array[1]}.xlsx`);
    }

    const editBtnClick = (id) => { window.location = '/voucher/<?= strtolower(str_replace(' ', '_', $page_name));?>/' + id; };

    const millisToDate = (longDate) => {
        if (isNaN(longDate) || typeof longDate !== 'number') return '00-00-0000';
        var date = new Date(longDate);
        if (isNaN(date.getTime())) return '00-00-0000';
        var day = ('0' + date.getDate()).slice(-2);
        var month = ('0' + (date.getMonth() + 1)).slice(-2);
        var year = date.getFullYear();
        return day + '-' + month + '-' + year;
    };
</script>
