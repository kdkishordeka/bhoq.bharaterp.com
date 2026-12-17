<?php
require view_path . "/global/head_mobile.php";
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}

$item = $data["item"];
$page_name = "Stock Adjustment Out";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="summary-card-wrapper">
            <div class="page-title d-flex justify-content-between align-items-center" style="margin-bottom: 10px;">
                <h4><b><?= htmlspecialchars($item["ITEM_NAME"]) ?></b> <?= $page_name ?> Details</h4>
                <ul class="table-top-head d-flex list-unstyled mb-0">
                    <li class="me-2"><a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" id="generate-pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a></li>
                    <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" id="generate-excel"><img src="/assets/img/icons/excel.svg" alt="img"></a></li>
                </ul>
            </div>
            <ul class="summary-list">
                <li class="summary-item"><h3 class="counters" id="TOTAL_VOUCHER">0</h3><p>Vouchers</p></li>
                <li class="summary-item"><h3 class="counters" id="TOTAL_QTY">0</h3><p>Total Qty Out</p></li>
                <li class="summary-item"><h3 class="counters" id="TOTAL_VALUE">0.00</h3><p>Stock Value</p></li>
                <li class="summary-item"><h3 class="counters" id="AVG_RATE">0.00</h3><p>Average Rate</p></li>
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
                        </label>
                        <div class="input-icon-start position-relative">
                            <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy" readonly>
                            <span class="input-icon-left"><i class="ti ti-calendar"></i></span>
                        </div>
                    </div>
                    <div class="col-md-4"><select class="form-control" id="LEDGER_FILTER"><option value="">All Ledgers</option></select></div>
                    <div class="col-md-3" style="margin-bottom: 0px;"><input type="text" class="form-control" id="search" placeholder="Search"></div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="mobile-list-view"><ul id="mobile-list-container"></ul></div>
            </div>
        </div>
    </div>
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

    $(document).ready(function () {
        loadDataByDate();
        save_dataset_column();
        changetabledata();
        setupAutoDateRefresh();
        $('#generate-pdf').click(generatePDF);
        $('#generate-excel').click(exportTableToExcel);
        $('#LEDGER_FILTER').on('change', updateDataTable);
        $('#search').on('keyup', function () { filterMobileList($(this).val().toLowerCase()); });
    });

    const changetabledata = () => {
        $(document).on('change', '.check', function () { $('#' + $(this).attr('id')).val($(this).prop('checked') ? '1' : '0'); });
    };

    function filterMobileList(searchValue) {
        const $items = $('#mobile-list-container .mobile-list-item');
        if (!searchValue) { $items.show(); return; }
        $items.each(function () { $(this).toggle($(this).text().toLowerCase().includes(searchValue)); });
    }

    const save_dataset_column = () => {
        $(document).on('click', '#btn_column_datasets', function (e) {
            e.preventDefault();
            $('input[type=checkbox]').each(function () { if (!$(this).is(':checked')) $(this).after($('<input type="hidden" />').attr('name', this.name).val(0)); });
            $.ajax({
                url: '/api/tbl_config/setdata/<?= strtoupper(str_replace(' ', '_', $page_name));?>_ITEM_DETAILS',
                type: 'POST',
                data: $('#table_columns').serialize(),
                headers: {'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getUserId() ?>, 'channel': 'WEB', 'request-on': Date.now()},
                datatype: 'json',
                success: function () { window.location.reload(); }
            });
        });
    };

    function setupAutoDateRefresh() {
        let debounceTimer;
        $('#DURATION_DATE').on('change input blur', function () {
            const dateRange = $(this).val();
            clearTimeout(debounceTimer);
            if (dateRange && dateRange.includes(' - ')) debounceTimer = setTimeout(loadDataByDate, 500);
        });
        $('#DURATION_DATE').on('apply.daterangepicker', loadDataByDate);
    }

    function loadDataByDate() {
        const dateRange = $('#DURATION_DATE').val();
        if (!dateRange) { toastr.warning('Please enter a date range!', 'Form validation', {closeButton: true, tapToDismiss: false}); return; }
        const array = splitting_the_date_range(dateRange);
        if (!array) { toastr.warning('Invalid date range. Please enter a valid date range in the format MM/DD/YYYY - MM/DD/YYYY.', 'Form validation', {closeButton: true, tapToDismiss: false}); return; }
        $.ajax({
            url: '/api/voucher_report/item_wise_invoice_summary',
            type: 'POST',
            data: {PRICING_ID: master.ID, START_DATE: array[0], END_DATE: array[1], VCH_TYPE: '<?= strtoupper(str_replace(' ', ' ', $page_name));?>'},
            headers: {'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': '<?= Session::getUserId() ?>', 'channel': 'WEB', 'request-on': Date.now(), 'contentType': 'application/json'},
            success: (resp) => {
                let data = JSON.parse(resp);
                masterList = parseInt(data.SUCCESS) > 0 ? data.RS : [];
                populateLedgerFilter();
                updateDataTable();
            }
        });
    }

    function populateLedgerFilter() {
        const ledgerSet = new Set(masterList.map(row => row.LEDGER_NAME || '').filter(Boolean));
        const filter = $('#LEDGER_FILTER');
        filter.empty().append('<option value="">All Ledgers</option>');
        Array.from(ledgerSet).sort().forEach(name => filter.append(`<option value="${name}">${name}</option>`));
    }

    function updateDataTable() {
        const selectedLedger = $('#LEDGER_FILTER').val();
        filteredList = selectedLedger ? masterList.filter(row => row.LEDGER_NAME === selectedLedger) : [...masterList];
        const mobileList = $('#mobile-list-container');
        mobileList.empty();
        if (filteredList.length === 0) {
            mobileList.html('<div class="empty-state"><i class="ti ti-file-invoice"></i><h5>No Vouchers Found</h5><p>Try adjusting your filters or date range</p></div>');
        }

        for (let i = 0; i < filteredList.length; i++) {
            let row = filteredList[i];
            let dropdownId = `dropdownMenu${row.ID}`;
            let listItem = `
                <li class="mobile-list-item" data-id="${row.ID}">
                    <div class="list-item-header">
                        <div class="invoice-number">${col_vch_no ? row.VCH_NO || '' : ''}</div>
                        ${col_action ? `<div class="list-item-actions dropdown"><a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" aria-controls="${dropdownId}"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></a><ul class="dropdown-menu dropdown-menu-end" id="${dropdownId}"><li><a href="javascript:void(0);" class="dropdown-item" onclick="editBtnClick(${row.MASTER_ID})"><img src="/assets/img/icons/edit.svg" class="me-2" alt="img">View Voucher</a></li></ul></div>` : ''}
                    </div>
                    <div class="list-item-details">
                        ${col_date ? `<div class="detail-row"><span class="detail-label">Date</span><span class="detail-value">${millisToDate(num(row.LONGDATE) * 1000)}</span></div>` : ''}
                        ${col_ledger ? `<div class="detail-row"><span class="detail-label">Ledger</span><span class="detail-value">${row.LEDGER_NAME || '-'}</span></div>` : ''}
                        ${col_godown ? `<div class="detail-row"><span class="detail-label">Godown</span><span class="detail-value">${row.GODOWN_NAME || '-'}</span></div>` : ''}
                        ${col_qty ? `<div class="detail-row"><span class="detail-label">Qty Out</span><span class="detail-value">${qtyOut(row).toFixed(2)}</span></div>` : ''}
                        ${col_unit ? `<div class="detail-row"><span class="detail-label">Unit</span><span class="detail-value">${row.UNIT || row.QNTY_UNIT || '-'}</span></div>` : ''}
                        ${col_rate ? `<div class="detail-row"><span class="detail-label">Rate</span><span class="detail-value"><?= Session::getCurrencySymble() ?>${rateValue(row).toFixed(2)}</span></div>` : ''}
                        ${col_stock_value ? `<div class="detail-row"><span class="detail-label">Stock Value</span><span class="detail-value grand-total"><?= Session::getCurrencySymble() ?>${stockValue(row).toFixed(2)}</span></div>` : ''}
                        ${col_remarks ? `<div class="detail-row"><span class="detail-label">Remarks</span><span class="detail-value">${remarksValue(row) || '-'}</span></div>` : ''}
                        ${col_created_on ? `<div class="detail-row"><span class="detail-label">Created On</span><span class="detail-value">${millisToDate(num(row.CREATE_ON) * 1000)}</span></div>` : ''}
                    </div>
                </li>`;
            mobileList.append(listItem);
        }
        updateCounters();
    }

    const updateCounters = () => {
        let vouchers = filteredList.length;
        let totalQty = filteredList.reduce((acc, row) => acc + qtyOut(row), 0);
        let totalValue = filteredList.reduce((acc, row) => acc + stockValue(row), 0);
        let avgRate = totalQty > 0 ? totalValue / totalQty : 0;
        $('#TOTAL_VOUCHER').attr('data-count', vouchers);
        $('#TOTAL_QTY').attr('data-count', totalQty.toFixed(2));
        $('#TOTAL_VALUE').attr('data-count', totalValue.toFixed(2));
        $('#AVG_RATE').attr('data-count', avgRate.toFixed(2));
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
        const array = splitting_the_date_range($('#DURATION_DATE').val());
        if (!array) { toastr.warning('Please enter a valid date range!', 'Form validation', {closeButton: true, tapToDismiss: false}); return; }
        const columns = exportColumns();
        const numericKeys = ['QTY_OUT', 'RATE', 'STOCK_VALUE'];
        const columnStyles = {};
        columns.forEach((col, idx) => { if (numericKeys.includes(col.dataKey)) columnStyles[idx] = {halign: 'right'}; });
        doc.setFontSize(16); doc.setFont('helvetica', 'bold');
        doc.text('<?= strtoupper($page_name) ?> ITEM DETAILS REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});
        doc.setFontSize(11); doc.text('Item: <?= addslashes($item["ITEM_NAME"]) ?>', doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});
        doc.autoTable({columns: columns, body: exportRows(), startY: 32, styles: {fontSize: 8, lineWidth: 0.1, lineColor: [0, 0, 0]}, theme: 'striped', headStyles: {fillColor: [221, 221, 221], textColor: 0}, columnStyles: columnStyles});
        doc.save(`<?= strtoupper(str_replace(' ', '_', $page_name));?>_ITEM_DETAILS_${array[0]}_to_${array[1]}.pdf`);
    }

    function exportTableToExcel() {
        const array = splitting_the_date_range($('#DURATION_DATE').val());
        if (!array) { toastr.warning('Please enter a valid date range!', 'Form validation', {closeButton: true, tapToDismiss: false}); return; }
        const columns = exportColumns().map(col => col.header);
        const rows = exportRows().map(row => {
            const out = {};
            exportColumns().forEach(col => out[col.header] = row[col.dataKey] || '');
            return out;
        });
        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, '<?= $page_name ?> Details');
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
