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
                    <h4>Trial Balance</h4>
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
                                        "Ledger Details", "Group/Nature", "Debit", "Credit", "Balance", "CR/DR"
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
                    <h3 class="counters" id="TOTAL_DEBIT">0</h3>
                    <p>Total Debit</p>
                </li>
                <li class="summary-item">
                    <h3 class="counters" id="TOTAL_CREDIT">0</h3>
                    <p>Total Credit</p>
                </li>
                <li class="summary-item">
                    <h3 class="counters" id="DIFFERENCE">0</h3>
                    <p>Difference</p>
                </li>
                <li class="summary-item">
                    <h3 class="counters" id="STATUS" style="font-size: 14px;">-</h3>
                    <p>Status</p>
                </li>
            </ul>
        </div>

        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header">
                <div class="row align-items-end">
                    <div class="col-12 mb-2">
                        <input type="text" class="form-control" id="search" value="" placeholder="Search...">
                    </div>
                    <div class="col-12 mb-2">
                        <div class="input-icon-start position-relative">
                            <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy" readonly>
                            <span class="input-icon-left"><i class="ti ti-calendar"></i></span>
                        </div>
                    </div>
                    <div class="col-12 d-flex justify-content-center">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="hideZeroBalance">
                            <label class="form-check-label small fw-bold text-muted" for="hideZeroBalance">Hide Zero Balances</label>
                        </div>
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

    let col_ledger_detail = config === null ? 1 : parseInt(config[0]);
    let col_group_nature = config === null ? 1 : parseInt(config[1]);
    let col_debit = config === null ? 1 : parseInt(config[2]);
    let col_credit = config === null ? 1 : parseInt(config[3]);
    let col_balance = config === null ? 1 : parseInt(config[4]);
    let col_cr_dr = config === null ? 1 : parseInt(config[5]);

    $(document).ready(() => {
        if ($('.bookingrange').length > 0) {
            $('.bookingrange').daterangepicker({
                ranges: {
                    'Today': [moment(), moment()],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                    'This Fiscal Year': [moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1), moment()],
                    'Last Fiscal Year': [moment().month(3).date(1).isAfter(moment()) ? moment().subtract(2, 'year').month(3).date(1) : moment().subtract(1, 'year').month(3).date(1), moment().month(2).endOf('month').isAfter(moment()) ? moment().subtract(1, 'year').month(2).endOf('month') : moment().month(2).endOf('month')]
                },
                startDate: moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1),
                endDate: moment()
            });
        }

        loadData();
        save_dataset_column();
        changetabledata();

        $('#DURATION_DATE').on('change', function () {
            loadData();
        });

        $('#search').on('keyup', function () {
            updateListContainer();
        });

        $('#hideZeroBalance').on('change', function () {
            updateListContainer();
        });
    });

    const loadData = () => {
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
            url: "/api/ledger/trial_balance",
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
                    updateSummary(data.SUMMARY);
                    updateListContainer();
                } else {
                    masterList = [];
                    updateSummary([]);
                    updateListContainer();
                }
            }
        });
    };

    function updateSummary(summary) {
        // Update the UI cards that exist in your HTML
        $("#TOTAL_DEBIT").text(formatCurrency(summary.TOTAL_DEBIT));
        $("#TOTAL_CREDIT").text(formatCurrency(summary.TOTAL_CREDIT));
        $("#DIFFERENCE").text(formatCurrency(summary.DIFFERENCE));

        const statusEl = $("#STATUS");
        if (summary.IS_BALANCED && masterList.length > 0) {
            statusEl.text("Balanced").css("color", "#1cc88a"); // Green
        } else if (masterList.length > 0) {
            statusEl.text("Out of Balance").css("color", "#e74a3b"); // Red
        } else {
            statusEl.text("-").css("color", "inherit"); // No Data State
        }

        // Trigger counter animation if the library is loaded
        if (typeof $.fn.counterUp === 'function') {
            $('.counters').counterUp({delay: 10, time: 1000});
        }
    }

    function updateListContainer() {
        const container = $("#mobile-list-container");
        const searchTerm = $("#search").val().toLowerCase();
        const hideZero = $("#hideZeroBalance").is(":checked");

        container.empty();

        const filteredList = masterList.filter(row => {
            const matchesSearch = row.LEDGER_NAME && row.LEDGER_NAME.toLowerCase().includes(searchTerm);

            let matchesZeroFilter = true;
            if (hideZero) {
                const debit = parseFloat(row.DEBIT || 0);
                const credit = parseFloat(row.CREDIT || 0);
                const balance = parseFloat(row.BALANCE || 0);

                // Hide if there is no movement AND no remaining balance
                if (debit === 0 && credit === 0 && balance === 0) {
                    matchesZeroFilter = false;
                }
            }

            return matchesSearch && matchesZeroFilter;
        });

        if (filteredList.length === 0) {
            container.append('<div class="empty-state">No ledgers match your search criteria or filter settings.</div>');
            return;
        }

        filteredList.forEach((row, index) => {
            let html = `
            <div class="mobile-list-item">
                <div class="list-item-header">
                    <div class="d-flex align-items-center">
                        <div class="serial-number me-2">#${index + 1}</div>
                        ${col_ledger_detail ? `<div class="item-name">${row.LEDGER_NAME}</div>` : ''}
                    </div>
                </div>
                <div class="list-item-details">
                ${col_group_nature ? `
                    <div class="detail-row">
                        <span class="detail-label">Group/Nature</span>
                        <span class="detail-value">${row.CHILD_GROUP_NAME || '-'}/${row.NATURE || '-'}</span>
                    </div>` : ''}
                ${col_debit ? `
                    <div class="detail-row">
                        <span class="detail-label text-success">Debit</span>
                        <span class="detail-value">${formatCurrency(row.TOTAL_DEBIT)}</span>
                    </div>` : ''}
                ${col_credit ? `
                    <div class="detail-row">
                        <span class="detail-label text-danger">Credit</span>
                        <span class="detail-value">${formatCurrency(row.TOTAL_CREDIT)}</span>
                    </div>` : ''}
                ${col_balance ?
                    `<div class="detail-row">
                        <span class="detail-label">Balance</span>
                        <span class="detail-value fw-bold">${formatCurrency(row.BALANCE)}</span>
                    </div>` : ''}
                ${col_cr_dr ?
                    `<div class="detail-row">
                        <span class="detail-label">Cr/Dr</span>
                        <span class="detail-value fw-bold ${row.CRDR === 'Dr' ? 'text-primary' : 'text-danger'}">${row.CRDR || '-'}</span>
                    </div>` : ''}
                </div>
            </div>`;
            container.append(html);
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
                url: "/api/tbl_config/setdata/<?= ReportConfig::TRIAL_BALANCE ?>",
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
        const dateRange = $("#DURATION_DATE").val();

        const searchTerm = $("#search").val().toLowerCase();
        const hideZero = $("#hideZeroBalance").is(":checked");
        const dataToExport = masterList.filter(row => {
            const matchesSearch = row.LEDGER_NAME && row.LEDGER_NAME.toLowerCase().includes(searchTerm);
            let matchesZeroFilter = true;
            if (hideZero) {
                if (parseFloat(row.DEBIT || 0) === 0 && parseFloat(row.CREDIT || 0) === 0 && parseFloat(row.BALANCE || 0) === 0) {
                    matchesZeroFilter = false;
                }
            }
            return matchesSearch && matchesZeroFilter;
        });

        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('TRIAL BALANCE', doc.internal.pageSize.getWidth() / 2, 12, {align: 'center'});
        doc.setFontSize(10);
        doc.setFont('helvetica', 'normal');
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 18, {align: 'center'});
        doc.setFontSize(9);
        doc.text(`Period: ${dateRange}`, doc.internal.pageSize.getWidth() / 2, 23, {align: 'center'});

        const columns = [{header: 'SL', dataKey: 'sl'}];
        if (col_ledger_detail)
            columns.push({header: 'Ledger Name', dataKey: 'ledger'});
        if (col_group_nature)
            columns.push({header: 'Group/Nature', dataKey: 'group'});
        if (col_debit)
            columns.push({header: 'Debit', dataKey: 'debit'});
        if (col_credit)
            columns.push({header: 'Credit', dataKey: 'credit'});
        if (col_balance)
            columns.push({header: 'Balance', dataKey: 'balance'});
        if (col_cr_dr)
            columns.push({header: 'Cr/Dr', dataKey: 'crdr'});

        const rows = dataToExport.map((row, i) => ({
                sl: i + 1,
                ledger: row.LEDGER_NAME,
                group: `${row.CHILD_GROUP_NAME || '-'}/${row.NATURE || '-'}`,
                debit: parseFloat(row.DEBIT || 0).toLocaleString('en-IN', {minimumFractionDigits: 2}),
                credit: parseFloat(row.CREDIT || 0).toLocaleString('en-IN', {minimumFractionDigits: 2}),
                balance: parseFloat(row.BALANCE || 0).toLocaleString('en-IN', {minimumFractionDigits: 2}),
                crdr: row.CRDR || '-'
            }));

        doc.autoTable({
            columns: columns,
            body: rows,
            startY: 30,
            theme: 'grid',
            styles: {fontSize: 8},
            headStyles: {fillColor: [45, 1, 96]}, // Theme Purple #2D0160
            columnStyles: {
                debit: {halign: 'right'},
                credit: {halign: 'right'},
                balance: {halign: 'right'},
                crdr: {halign: 'center'}
            }
        });

        doc.save(`Trial_Balance_${Date.now()}.pdf`);
    }

    function exportTableToExcel() {
        if (typeof XLSX === 'undefined') {
            toastr.error("Excel Library not loaded. Please include SheetJS (XLSX).");
            return;
        }

        const searchTerm = $("#search").val().toLowerCase();
        const hideZero = $("#hideZeroBalance").is(":checked");

        const dataToExport = masterList.filter(row => {
            const matchesSearch = row.LEDGER_NAME && row.LEDGER_NAME.toLowerCase().includes(searchTerm);
            let matchesZeroFilter = true;
            if (hideZero) {
                if (parseFloat(row.DEBIT || 0) === 0 && parseFloat(row.CREDIT || 0) === 0 && parseFloat(row.BALANCE || 0) === 0) {
                    matchesZeroFilter = false;
                }
            }
            return matchesSearch && matchesZeroFilter;
        });

        const headers = ['SL'];
        if (col_ledger_detail)
            headers.push('Ledger Name');
        if (col_group_nature)
            headers.push('Group/Nature');
        if (col_debit)
            headers.push('Debit');
        if (col_credit)
            headers.push('Credit');
        if (col_balance)
            headers.push('Balance');
        if (col_cr_dr)
            headers.push('Cr/Dr');

        const excelRows = dataToExport.map((row, i) => {
            const rowArr = [i + 1];
            if (col_ledger_detail)
                rowArr.push(row.LEDGER_NAME);
            if (col_group_nature)
                rowArr.push(`${row.CHILD_GROUP_NAME || '-'}/${row.NATURE || '-'}`);
            if (col_debit)
                rowArr.push(parseFloat(row.DEBIT || 0));
            if (col_credit)
                rowArr.push(parseFloat(row.CREDIT || 0));
            if (col_balance)
                rowArr.push(parseFloat(row.BALANCE || 0));
            if (col_cr_dr)
                rowArr.push(row.CRDR || '-');
            return rowArr;
        });

        const worksheetData = [headers, ...excelRows];
        const worksheet = XLSX.utils.aoa_to_sheet(worksheetData);

        const wscols = [{wch: 5}, {wch: 30}, {wch: 25}, {wch: 15}, {wch: 15}, {wch: 15}, {wch: 8}];
        worksheet['!cols'] = wscols;

        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Trial Balance");

        XLSX.writeFile(workbook, `Trial_Balance_${Date.now()}.xlsx`);
    }

    const formatCurrency = (val) => {
        return '₹ ' + parseFloat(val || 0).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    };
</script>