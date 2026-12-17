<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}

require view_path . "/global/head_mobile.php";
?>

<style>
    /* Base Mobile-First Styles */
    * { box-sizing: border-box; }
    body { -webkit-font-smoothing: antialiased; background: #f5f7fa; }

    /* Summary Section */
    .summary-card-wrapper { background: #fff; padding: 15px; border-bottom: 1px solid #e9ecef; }
    .page-title h4 { font-size: 18px; font-weight: 700; margin: 0; color: #1a1a1a; }

    /* Tab Navigation */
    .tab-nav { display: flex; background: #eee; border-radius: 8px; padding: 4px; margin: 15px 0; }
    .tab-btn { flex: 1; text-align: center; padding: 10px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 13px; transition: 0.3s; }
    .tab-btn.active { background: #2D0160; color: #fff; }
    .badge-count { font-size: 10px; background: rgba(0,0,0,0.1); padding: 2px 6px; border-radius: 10px; margin-left: 5px; }
    .tab-btn.active .badge-count { background: rgba(255,255,255,0.2); }

    /* Summary Grid */
    .summary-list { list-style: none; padding: 0; margin: 0; display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .summary-item { 
        padding: 12px; text-align: center; background: #2D0160; border-radius: 8px; 
        display: flex; flex-direction: column; justify-content: center; align-items: center; 
    }
    .summary-item h3 { font-size: 16px; font-weight: 700; margin: 0 0 4px 0; color: #fff; }
    .summary-item p { font-size: 10px; margin: 0; color: rgba(255,255,255,0.8); text-transform: uppercase; font-weight: 600; }

    /* Filters */
    .filter-section { background: #fff; padding: 15px; border-bottom: 1px solid #e9ecef; }
    .form-control { height: 40px; border-radius: 8px; font-size: 14px; margin-bottom: 10px; }

    /* List View */
    .mobile-list-item { 
        background: #fff; padding: 15px; border-top: 3px solid #2D0160; 
        margin-bottom: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    .list-item-header { display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #f0f0f0; }
    .item-name { font-size: 14px; font-weight: 700; color: #1a1a1a; }
    .serial-number { font-size: 11px; color: #6c757d; background: #f8f9fa; padding: 2px 8px; border-radius: 4px; }

    .list-item-details { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
    .detail-row { display: flex; flex-direction: column; }
    .detail-label { font-size: 9px; color: #888; font-weight: 700; text-transform: uppercase; margin-bottom: 2px; }
    .detail-value { font-size: 12px; font-weight: 600; color: #333; }

    .empty-state { text-align: center; padding: 40px; color: #999; }

    @media (min-width: 768px) {
        .summary-list { grid-template-columns: repeat(4, 1fr); }
        .list-item-details { grid-template-columns: repeat(6, 1fr); }
    }
</style>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="summary-card-wrapper">
            <div class="d-flex justify-content-between align-items-center" style="margin-bottom: 10px;">
                <div class="page-title">
                    <h4>Day Book</h4>
                </div>
                <ul class="table-top-head d-flex list-unstyled mb-0">
                    <li>
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" href="javascript:void(0);" onclick="generatePDF()">
                            <img src="/assets/img/icons/pdf.svg" alt="img">
                        </a>
                    </li>
                    <li>
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" href="javascript:void(0);" onclick="exportTableToExcel()">
                            <img src="/assets/img/icons/excel.svg" alt="img">
                        </a>
                    </li>
                    <li class="layout-hide-box">
                        <a href="javascript:void(0);" class="layout-box">
                            <i data-feather="layout" class="feather-search" style="color:#6c757d"></i>
                        </a>
                        <form id="table_columns">
                            <div class="layout-drop-item card">
                                <div class="drop-item-head">
                                    <h5>Manage Columns</h5>
                                    <p>Toggle column visibility.</p>
                                </div>
                                <ul id="sortable-columns">
                                    <?php
                                    $columns = [
                                        "Date", "Particulars", "Vch Type", "Vch No", "Debit Amount", "Credit Amount", "Action"
                                    ];
                                    foreach ($columns as $index => $label) {
                                        ?>
                                        <li class="sortable-item">
                                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                <span class="status-label">
                                                    <i data-feather="menu" class="feather-menu"></i> <?= htmlspecialchars($label) ?>
                                                </span>
                                                <input type="checkbox" id="option<?= $index ?>" name="<?= $index ?>" data-column="<?= $index ?>" class="check" <?= checked($index, $report_config) ?>>
                                                <label for="option<?= $index ?>" class="checktoggle"></label>
                                            </div>
                                        </li>
                                    <?php } ?>
                                    <li><button type="submit" class="btn btn-submit w-100" id="btn_column_datasets">Submit</button></li>
                                </ul>
                            </div>
                        </form>
                    </li>
                </ul>
            </div>
            <ul class="summary-list">
                <li class="summary-item">
                    <h3 class="counters" id="TOTAL_VOUCHER">0</h3>
                    <p>Total Vouchers</p>
                </li>
                <li class="summary-item">
                    <h3 class="counters" id="TOTAL_VALUE">0</h3>
                    <p>Total Value</p>
                </li>
            </ul>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header">
                <div class="row align-items-end">
                    <div class="col-12 mb-2">
                        <input type="text" class="form-control" id="search" value="" placeholder="Search...">
                    </div>
                    <div class="col-6 mb-2">
                        <input type="date" class="form-control" id="START_DATE">
                    </div>
                    <div class="col-6 mb-2">
                        <input type="date" class="form-control" id="END_DATE">
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="mobile-list-view">
                <ul id="mobile-list-container"></ul>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];
    let config = <?php echo json_encode($report_config); ?>;

    let col_date = config === null ? 1 : parseInt(config[0]);
    let col_particulars = config === null ? 1 : parseInt(config[1]);
    let col_vch_type = config === null ? 1 : parseInt(config[2]);
    let col_vch_no = config === null ? 1 : parseInt(config[3]);
    let col_debit_amount = config === null ? 1 : parseInt(config[4]);
    let col_credit_amount = config === null ? 1 : parseInt(config[5]);
    let col_action = config === null ? 1 : parseInt(config[6]);

    $(document).ready(() => {
        var today = new Date();
        var fyStart = today.getMonth() >= 3
                ? new Date(today.getFullYear(), 3, 1)
                : new Date(today.getFullYear() - 1, 3, 1);

        document.getElementById('START_DATE').value = fyStart.toISOString().slice(0, 10);
        document.getElementById('END_DATE').value = today.toISOString().slice(0, 10);

        loadData();
        save_dataset_column();
        changetabledata();

        $('#START_DATE, #END_DATE').on('change', function () {
            loadData();
        });

        $('#search').on('keyup', function () {
            updateListContainer();
        });
    });

    const loadData = () => {
        $.ajax({
            url: "/api/acvoucher/get_day_book",
            type: "POST",
            data: {
                START_DATE: $('#START_DATE').val(),
                END_DATE: $('#END_DATE').val()
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getUserId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                let data = typeof resp === 'string' ? JSON.parse(resp) : resp;
                let success = parseInt(data.SUCCESS);
                if (success > 0) {
                    masterList = data.RS || [];
                } else {
                    masterList = [];
                }
                updateListContainer();
            },
            error: () => toastr.error("Failed to load Day Book data.")
        });
    };

    const updateSummary = (dataList) => {
        let totalVal = 0;
        dataList.forEach(row => {
            totalVal += parseFloat(row.TOTAL_AMOUNT || 0);
        });

        $('#TOTAL_VOUCHER').text(dataList.length);
        $('#TOTAL_VALUE').text('₹ ' + totalVal.toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }));
    };

    function updateListContainer() {
        const container = $("#mobile-list-container");
        const searchTerm = $("#search").val().toLowerCase();

        container.empty();

        const formatCurrency = (val) => {
            return '₹ ' + parseFloat(val || 0).toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        };

        const filteredList = masterList.filter(row => {
            const particulars = (row.PARTICULARS || '').toLowerCase();
            const vchNo = (row.VCH_NO || '').toLowerCase();
            const vchType = (row.VCH_TYPE || '').toLowerCase();

            return particulars.includes(searchTerm) ||
                    vchNo.includes(searchTerm) ||
                    vchType.includes(searchTerm);
        });

        updateSummary(filteredList);

        if (filteredList.length === 0) {
            container.html('<div class="empty-state">No vouchers match your search criteria or date range.</div>');
            return;
        }

        let htmlRows = [];

        filteredList.forEach((row, index) => {
            const amount = parseFloat(row.TOTAL_AMOUNT || 0);
            const type = (row.VCH_TYPE || '').toUpperCase();

            let dr = 0, cr = 0;
            const drTypes = ['PAYMENT', 'PURCHASE', 'DEBIT NOTE'];
            if (drTypes.includes(type)) {
                dr = amount;
            } else {
                cr = amount;
            }

            htmlRows.push(`
            <div class="mobile-list-item">
                <div class="list-item-header">
                    <div class="d-flex align-items-center">
                        <div class="serial-number me-2">#${index + 1}</div>
                        ${col_vch_no ? `<div class="item-name">${row.VCH_NO || '-'}</div>` : ''}
                    </div>
                    ${col_action ? `
                    <div class="list-item-actions dropdown">
                        <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a href="/voucher/view?id=${row.ID}" class="dropdown-item">
                                    <i class="ti ti-eye"></i> View Voucher
                                </a>
                            </li>
                        </ul>
                    </div>` : ''}
                </div>
                <div class="list-item-details">
                ${col_particulars ? `
                    <div class="detail-row" style="grid-column: 1 / -1; flex-direction: row; gap: 8px; align-items: center; border-bottom: 1px dashed #eee; padding-bottom: 8px; margin-bottom: 4px;">
                        <span class="detail-label" style="margin-bottom: 0;">Particulars:</span>
                        <span class="detail-value">${row.PARTICULARS || '-'}</span>
                    </div>` : ''}
                ${col_date ? `
                    <div class="detail-row">
                        <span class="detail-label">Date</span>
                        <span class="detail-value">${formatTimestampToDate(row.LONGDATE * 1000)}</span>
                    </div>` : ''}
                ${col_vch_type ? `
                    <div class="detail-row">
                        <span class="detail-label">Vch Type</span>
                        <span class="detail-value">${type}</span>
                    </div>` : ''}
                ${(col_debit_amount && dr > 0) ? `
                    <div class="detail-row">
                        <span class="detail-label text-danger">Debit</span>
                        <span class="detail-value">${formatCurrency(dr)}</span>
                    </div>` : ''}
                ${(col_credit_amount && cr > 0) ? `
                    <div class="detail-row">
                        <span class="detail-label text-success">Credit</span>
                        <span class="detail-value">${formatCurrency(cr)}</span>
                    </div>` : ''}
                </div>
            </div>`);
        });

        container.html(htmlRows.join(''));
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
                url: "/api/tbl_config/setdata/<?= ReportConfig::DAY_BOOK ?>",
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
                }
            });
        });
    };

    const changetabledata = () => {
        $(document).on("change", ".check", function (e) {
            var getId = $(this).attr('id');
            if ($(this).prop('checked')) {
                $("#" + getId).val("1");
            } else {
                $("#" + getId).val("0");
            }
        });
    };

    function generatePDF() {
        if (typeof window.jspdf === 'undefined') {
            toastr.error("PDF Library not loaded. Please include jsPDF and jsPDF-AutoTable.");
            return;
        }

        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('portrait', 'mm', 'a4');
        const companyName = "<?= Session::getCompanyName() ?>";
        const startDate = $("#START_DATE").val();
        const endDate = $("#END_DATE").val();

        const searchTerm = $("#search").val().toLowerCase();
        const dataToExport = masterList.filter(row => {
            const particulars = (row.PARTICULARS || '').toLowerCase();
            const vchNo = (row.VCH_NO || '').toLowerCase();
            const vchType = (row.VCH_TYPE || '').toLowerCase();

            return particulars.includes(searchTerm) ||
                    vchNo.includes(searchTerm) ||
                    vchType.includes(searchTerm);
        });

        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('DAY BOOK', doc.internal.pageSize.getWidth() / 2, 12, {align: 'center'});
        doc.setFontSize(10);
        doc.setFont('helvetica', 'normal');
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 18, {align: 'center'});
        doc.setFontSize(9);
        doc.text(`Period: ${startDate} to ${endDate}`, doc.internal.pageSize.getWidth() / 2, 23, {align: 'center'});

        const columns = [{header: 'SL', dataKey: 'sl'}];
        if (col_date)
            columns.push({header: 'Date', dataKey: 'date'});
        if (col_particulars)
            columns.push({header: 'Particulars', dataKey: 'particulars'});
        if (col_vch_type)
            columns.push({header: 'Vch Type', dataKey: 'vch_type'});
        if (col_vch_no)
            columns.push({header: 'Vch No', dataKey: 'vch_no'});
        if (col_debit_amount)
            columns.push({header: 'Debit Amount', dataKey: 'debit'});
        if (col_credit_amount)
            columns.push({header: 'Credit Amount', dataKey: 'credit'});

        const rows = dataToExport.map((row, i) => {
            const amount = parseFloat(row.TOTAL_AMOUNT || 0);
            const type = (row.VCH_TYPE || '').toUpperCase();

            let dr = 0, cr = 0;
            const drTypes = ['PAYMENT', 'PURCHASE', 'DEBIT NOTE'];
            if (drTypes.includes(type)) {
                dr = amount;
            } else {
                cr = amount;
            }

            const dateStr = new Date(row.LONGDATE * 1000).toLocaleDateString('en-GB');

            return {
                sl: i + 1,
                date: dateStr,
                particulars: row.PARTICULARS || '-',
                vch_type: type,
                vch_no: row.VCH_NO || '-',
                debit: dr > 0 ? dr.toLocaleString('en-IN', {minimumFractionDigits: 2}) : '',
                credit: cr > 0 ? cr.toLocaleString('en-IN', {minimumFractionDigits: 2}) : ''
            };
        });

        doc.autoTable({
            columns: columns,
            body: rows,
            startY: 30,
            theme: 'grid',
            styles: {fontSize: 8},
            headStyles: {fillColor: [45, 1, 96]},
            columnStyles: {
                debit: {halign: 'right'},
                credit: {halign: 'right'}
            }
        });

        doc.save(`Day_Book_${Date.now()}.pdf`);
    }

    function exportTableToExcel() {
        if (typeof XLSX === 'undefined') {
            toastr.error("Excel Library not loaded. Please include SheetJS (XLSX).");
            return;
        }

        const searchTerm = $("#search").val().toLowerCase();

        const dataToExport = masterList.filter(row => {
            const particulars = (row.PARTICULARS || '').toLowerCase();
            const vchNo = (row.VCH_NO || '').toLowerCase();
            const vchType = (row.VCH_TYPE || '').toLowerCase();

            return particulars.includes(searchTerm) ||
                    vchNo.includes(searchTerm) ||
                    vchType.includes(searchTerm);
        });

        const headers = ['SL'];
        if (col_date)
            headers.push('Date');
        if (col_particulars)
            headers.push('Particulars');
        if (col_vch_type)
            headers.push('Vch Type');
        if (col_vch_no)
            headers.push('Vch No');
        if (col_debit_amount)
            headers.push('Debit Amount');
        if (col_credit_amount)
            headers.push('Credit Amount');

        const excelRows = dataToExport.map((row, i) => {
            const amount = parseFloat(row.TOTAL_AMOUNT || 0);
            const type = (row.VCH_TYPE || '').toUpperCase();

            let dr = 0, cr = 0;
            const drTypes = ['PAYMENT', 'PURCHASE', 'DEBIT NOTE'];
            if (drTypes.includes(type)) {
                dr = amount;
            } else {
                cr = amount;
            }

            const dateStr = new Date(row.LONGDATE * 1000).toLocaleDateString('en-GB');
            const rowArr = [i + 1];

            if (col_date)
                rowArr.push(dateStr);
            if (col_particulars)
                rowArr.push(row.PARTICULARS || '-');
            if (col_vch_type)
                rowArr.push(type);
            if (col_vch_no)
                rowArr.push(row.VCH_NO || '-');

            if (col_debit_amount)
                rowArr.push(dr > 0 ? dr : '');
            if (col_credit_amount)
                rowArr.push(cr > 0 ? cr : '');

            return rowArr;
        });

        const worksheetData = [headers, ...excelRows];
        const worksheet = XLSX.utils.aoa_to_sheet(worksheetData);

        const wscols = [{wch: 5}, {wch: 12}, {wch: 40}, {wch: 15}, {wch: 15}, {wch: 15}, {wch: 15}];
        worksheet['!cols'] = wscols;

        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Day Book");

        XLSX.writeFile(workbook, `Day_Book_${Date.now()}.xlsx`);
    }
</script>