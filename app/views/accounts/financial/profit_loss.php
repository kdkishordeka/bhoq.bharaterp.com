<?php
$report_config = isset($data["report_config"]["DATA_SETS"]) ? json_decode($data["report_config"]["DATA_SETS"], TRUE) : [];
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Profit & Loss Statement</h4>
                    <h6 class="text-muted">Analyze your company's financial performance</h6>
                </div>
            </div>
            <ul class="table-top-head">
            
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" onclick="exportExcel()"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" onclick="exportPDF()"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" onclick="window.print()"><img src="/assets/img/icons/printer.svg" alt="img"></a>
                </li>
            </ul>
        </div>

        <!-- Metric Cards -->
        <div class="row">
            <div class="col-xl-3 col-sm-6 d-flex">
                <div class="card flex-fill border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-left: 4px solid #4e73df !important;" style="margin-bottom: 10px;">
                    <div class="card-body p-3">
                        <p class="text-uppercase small fw-bold text-muted mb-1">Total Revenue</p>
                        <h4 class="mb-0" id="revenue_card">₹ 0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 d-flex">
                <div class="card flex-fill border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-left: 4px solid #1cc88a !important;" style="margin-bottom: 10px;">
                    <div class="card-body p-3">
                        <p class="text-uppercase small fw-bold text-muted mb-1">Gross Profit</p>
                        <h4 class="mb-0 text-success" id="gross_profit_card">₹ 0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 d-flex">
                <div class="card flex-fill border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-left: 4px solid #f6c23e !important;" style="margin-bottom: 10px;">
                    <div class="card-body p-3">
                        <p class="text-uppercase small fw-bold text-muted mb-1">Total Expenses</p>
                        <h4 class="mb-0 text-warning" id="expense_card">₹ 0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 d-flex">
                <div class="card flex-fill border-0 shadow-sm overflow-hidden highlight-card-profit" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%); border-left: 4px solid #224abe !important;" style="margin-bottom: 10px;">
                    <div class="card-body p-3 text-white">
                        <p class="text-white-50 text-uppercase small fw-bold mb-1">Net Profit</p>
                        <h4 class="mb-0 text-white" id="net_profit_card">₹ 0.00</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body">
                <div class="row align-items-end g-3">
                    <div class="col-lg-8 col-md-6">
                        <div class="input-icon-start position-relative">
                            <span class="input-icon-addon"><i class="ti ti-calendar"></i></span>
                            <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="Select Period">
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <button class="btn btn-primary w-100 h-100 py-2 fw-bold" onclick="loadProfitLoss()">
                            <i class="ti ti-filter me-2"></i>Apply Analysis
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statement Section -->
        <div class="row g-0 shadow-sm border overflow-hidden bg-white animate-up">
            <!-- Income Side -->
            <div class="col-lg-6 border-end">
                <div class="card shadow-sm border-0 h-100 animate-up" style="animation-delay: 0.1s"  style="margin-bottom: 10px;">
                    <div class="card-header bg-success-light border-0 py-3">
                        <h5 class="card-title mb-0 text-success fw-bold"><i class="ti ti-chart-arrows-vertical me-2"></i>Trading Account (Credit)</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light-success small text-uppercase fw-bold text-muted">
                                    <tr>
                                        <th class="ps-4 py-2">Income Category</th>
                                        <th class="text-end pe-4 py-2">Amount</th>
                                    </tr>
                                </thead>
                                <tbody id="direct_income_rows">
                                    <tr><td colspan="2" class="text-center py-4">Generating data...</td></tr>
                                </tbody>
                                <tfoot class="bg-light fw-bold border-top-0">
                                    <tr>
                                        <td class="ps-4">Total Direct Income</td>
                                        <td class="text-end pe-4" id="total_direct_income">₹ 0.00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Expense Side -->
            <div class="col-lg-6 border-end">
                <div class="card shadow-sm border-0 h-100 animate-up" style="animation-delay: 0.2s">
                    <div class="card-header bg-danger-light border-0 py-3">
                        <h5 class="card-title mb-0 text-danger fw-bold"><i class="ti ti-chart-arrows-vertical me-2"></i>Trading Account (Debit)</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light-danger small text-uppercase fw-bold text-muted">
                                    <tr>
                                        <th class="ps-4 py-2">Expense Category</th>
                                        <th class="text-end pe-4 py-2">Amount</th>
                                    </tr>
                                </thead>
                                <tbody id="direct_expense_rows">
                                    <tr><td colspan="2" class="text-center py-4">Generating data...</td></tr>
                                </tbody>
                                <tfoot class="bg-light fw-bold border-top-0">
                                    <tr>
                                        <td class="ps-4">Total Direct Expenses</td>
                                        <td class="text-end pe-4" id="total_direct_expense">₹ 0.00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gross Profit Summary -->
            <div class="col-12" style="margin-bottom: 0px;">
                <div class="card border-0 shadow-sm animate-up" style="background: #f8f9fa; border-radius: 12px; animation-delay: 0.3s">
                    <div class="card-body py-3 d-flex justify-content-between align-items-center">
                        <h4 class="mb-0 fw-bold text-dark">GROSS PROFIT</h4>
                        <h3 class="mb-0 fw-bold text-success" id="gross_profit_display">₹ 0.00</h3>
                    </div>
                </div>
            </div>

            <!-- Indirect Income -->
            <div class="col-lg-6 border-end">
                <div class="card shadow-sm border-0 h-100 animate-up" style="animation-delay: 0.4s">
                    <div class="card-header bg-white border-bottom-0 py-3">
                        <h5 class="card-title mb-0 text-info fw-bold">Indirect Income</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <tbody id="indirect_income_rows"></tbody>
                                <tfoot class="bg-light fw-bold">
                                    <tr>
                                        <td class="ps-4">Total Indirect Income</td>
                                        <td class="text-end pe-4" id="total_indirect_income">₹ 0.00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Indirect Expenses -->
            <div class="col-lg-6 border-end">
                <div class="card shadow-sm border-0 h-100 animate-up" style="animation-delay: 0.5s">
                    <div class="card-header bg-white border-bottom-0 py-3">
                        <h5 class="card-title mb-0 text-warning fw-bold">Indirect Expenses</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <tbody id="indirect_expense_rows"></tbody>
                                <tfoot class="bg-light fw-bold">
                                    <tr>
                                        <td class="ps-4">Total Indirect Expenses</td>
                                        <td class="text-end pe-4" id="total_indirect_expense">₹ 0.00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Net Profit Summary -->
            <div class="col-12" style="margin-bottom: 0px;">
                <div class="card border-0 shadow animate-up" style="background: linear-gradient(90deg, #4e73df 0%, #224abe 100%); animation-delay: 0.6s"  style="margin-bottom: 10px;">
                    <div class="card-body py-4 d-flex justify-content-between align-items-center text-white">
                        <div class="d-flex align-items-center">
                            <div class="icon-circle bg-white-20 me-3">
                                <i class="fas fa-trophy text-white fs-20"></i>
                            </div>
                            <div>
                                <h3 class="mb-0 fw-bold">NET PROFIT</h3>
                                <p class="mb-0 text-white-50 small">Final performance for the period</p>
                            </div>
                        </div>
                        <h2 class="mb-0 fw-bold" id="net_profit_display">₹ 0.00</h2>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    .bg-success-light { background: rgba(28, 200, 138, 0.08); }
    .bg-danger-light { background: rgba(231, 74, 59, 0.08); }
    .bg-light-success { background: rgba(28, 200, 138, 0.04); }
    .bg-light-danger { background: rgba(231, 74, 59, 0.04); }
    .icon-circle { width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: rgba(255, 255, 255, 0.2); }
    
    .pl-ledger-link { color: #333; transition: all 0.2s ease; font-weight: 500; font-size: 13.5px; }
    .pl-ledger-link:hover { color: #4e73df !important; transform: translateX(3px); display: inline-block; }

    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(15px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-up { animation: fadeInUp 0.5s ease forwards; }
    
    .highlight-card-profit { transition: transform 0.3s ease, box-shadow 0.3s ease; }
    .highlight-card-profit:hover { transform: scale(1.02); box-shadow: 0 10px 20px rgba(78, 115, 223, 0.2); }
    
    @media print {
        .page-header, .table-top-head, .card-body > .row, .btn-primary { display: none !important; }
        .card { border: 1px solid #ddd !important; box-shadow: none !important; }
        .page-wrapper { margin: 0 !important; padding: 0 !important; }
    }
</style>
<?php require view_path . "/global/footer.php"; ?>

<script>
    let lastApiResponse = null;

    $(document).ready(function() {
        if ($('.bookingrange').length > 0) {
            $('.bookingrange').daterangepicker({
                ranges: {
                    'Today': [moment(), moment()],
                    'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                    'This Fiscal Year': [moment().month(3).startOf('month').isAfter(moment()) ? moment().subtract(1, 'year').month(3).startOf('month') : moment().month(3).startOf('month'), moment()],
                    'Last Fiscal Year': [moment().month(3).startOf('month').isAfter(moment()) ? moment().subtract(2, 'year').month(3).startOf('month') : moment().subtract(1, 'year').month(3).startOf('month'), moment().month(2).endOf('month').isAfter(moment()) ? moment().subtract(1, 'year').month(2).endOf('month') : moment().month(2).endOf('month')]
                },
                startDate: moment().month(3).startOf('month').isAfter(moment()) ? moment().subtract(1, 'year').month(3).startOf('month') : moment().month(3).startOf('month'),
                endDate: moment()
            });
        }
        
        loadProfitLoss();
    });

    function loadProfitLoss() {
        const dateRange = $("#DURATION_DATE").val();
        const dateArray = splitting_the_date_range(dateRange);

        $.ajax({
            url: "/api/financial/get_profit_loss",
            type: "POST",
            data: {
                START_DATE: dateArray[0],
                END_DATE: dateArray[1]
            },
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS == 1) {
                    lastApiResponse = json;
                    renderPL(json.RS, json.METRICS);
                } else {
                    toastr.error(json.MESSAGE);
                }
            }
        });
    }

    function renderPL(data, metrics) {
        renderSection('direct_income_rows', data['Direct Income']);
        renderSection('direct_expense_rows', data['Direct Expenses']);
        renderSection('indirect_income_rows', data['Indirect Income']);
        renderSection('indirect_expense_rows', data['Indirect Expenses']);

        $('#total_direct_income').text(formatCurrencySimple(data['Totals']['Direct Income']));
        $('#total_direct_expense').text(formatCurrencySimple(data['Totals']['Direct Expenses']));
        $('#total_indirect_income').text(formatCurrencySimple(data['Totals']['Indirect Income']));
        $('#total_indirect_expense').text(formatCurrencySimple(data['Totals']['Indirect Expenses']));

        $('#gross_profit_display').text(formatCurrencySimple(metrics.GROSS_PROFIT));
        $('#net_profit_display').text(formatCurrencySimple(metrics.NET_PROFIT));
        
        // Update Metric Cards
        $('#revenue_card').text(formatCurrencySimple(metrics.REVENUE));
        $('#gross_profit_card').text(formatCurrencySimple(metrics.GROSS_PROFIT));
        $('#expense_card').text(formatCurrencySimple(metrics.TOTAL_EXPENSES));
        $('#net_profit_card').text(formatCurrencySimple(metrics.NET_PROFIT));

        // Feedback animations
        $(".card.animate-up").each(function(i) {
            let el = $(this);
            el.removeClass('animate-up');
            void el[0].offsetWidth; // trigger reflow
            el.addClass('animate-up');
        });
    }

    function renderSection(elementId, rows) {
        let html = '';
        if(!rows || rows.length === 0) {
            html = '<tr><td colspan="2" class="text-center py-4 text-muted small">No transactions found in this category</td></tr>';
        } else {
            rows.forEach((row, index) => {
                html += `
                    <tr class="animate-row" style="animation-delay: ${index * 0.03}s">
                        <td class="ps-4">
                            <a href="/ledger/ledger_statement/${row.UUID}" target="_blank" class="pl-ledger-link text-decoration-none">
                                ${row.LEDGER_NAME}
                            </a>
                            <div class="text-muted extra-small">${row.CHILD_GROUP_NAME}</div>
                        </td>
                        <td class="text-end pe-4 fw-bold">₹ ${formatCurrencySimple(Math.abs(row.BALANCE))}</td>
                    </tr>`;
            });
        }
        $('#' + elementId).html(html);
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function exportExcel() {
        if (!lastApiResponse) return toastr.error("No data to export");

        const wb = XLSX.utils.book_new();
        const wsData = [
            ["Profit & Loss Statement"],
            ["Period:", $("#DURATION_DATE").val()],
            ["Exported On:", new Date().toLocaleString()],
            [""],
            ["Particulars", "Amount"],
            ["Direct Income"],
        ];

        lastApiResponse.RS['Direct Income'].forEach(r => wsData.push([r.LEDGER_NAME, Math.abs(r.BALANCE)]));
        wsData.push(["Total Direct Income", lastApiResponse.RS.Totals['Direct Income']], [""]);
        
        wsData.push(["Direct Expenses"]);
        lastApiResponse.RS['Direct Expenses'].forEach(r => wsData.push([r.LEDGER_NAME, Math.abs(r.BALANCE)]));
        wsData.push(["Total Direct Expenses", lastApiResponse.RS.Totals['Direct Expenses']], [""]);
        
        wsData.push(["GROSS PROFIT", lastApiResponse.METRICS.GROSS_PROFIT], [""]);
        
        wsData.push(["Indirect Income"]);
        lastApiResponse.RS['Indirect Income'].forEach(r => wsData.push([r.LEDGER_NAME, Math.abs(r.BALANCE)]));
        wsData.push(["Total Indirect Income", lastApiResponse.RS.Totals['Indirect Income']], [""]);
        
        wsData.push(["Indirect Expenses"]);
        lastApiResponse.RS['Indirect Expenses'].forEach(r => wsData.push([r.LEDGER_NAME, Math.abs(r.BALANCE)]));
        wsData.push(["Total Indirect Expenses", lastApiResponse.RS.Totals['Indirect Expenses']], [""]);
        
        wsData.push(["NET PROFIT", lastApiResponse.METRICS.NET_PROFIT]);

        const ws = XLSX.utils.aoa_to_sheet(wsData);
        XLSX.utils.book_append_sheet(wb, ws, "Profit_Loss");
        XLSX.writeFile(wb, `Profit_Loss_Statement.xlsx`);
    }

    function exportPDF() {
        if (!lastApiResponse) return toastr.error("No data to export");

        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('p', 'pt');
        
        doc.setFontSize(18);
        doc.text("Profit & Loss Statement", 40, 40);
        doc.setFontSize(10);
        doc.text(`Period: ${$("#DURATION_DATE").val()}`, 40, 60);
        doc.text(`Exported On: ${new Date().toLocaleString()}`, 40, 75);

        const tableData = [];
        const rs = lastApiResponse.RS;
        
        // Flatten data for PDF table
        tableData.push([{ content: 'TRADING ACCOUNT', colSpan: 2, styles: { fillColor: [240, 240, 240], fontStyle: 'bold' } }]);
        rs['Direct Income'].forEach(r => tableData.push([r.LEDGER_NAME, formatCurrencySimple(Math.abs(r.BALANCE))]));
        tableData.push([{ content: 'Total Direct Income', styles: { fontStyle: 'bold' } }, { content: formatCurrencySimple(rs.Totals['Direct Income']), styles: { fontStyle: 'bold' } }]);
        
        rs['Direct Expenses'].forEach(r => tableData.push([r.LEDGER_NAME, formatCurrencySimple(Math.abs(r.BALANCE))]));
        tableData.push([{ content: 'Total Direct Expenses', styles: { fontStyle: 'bold' } }, { content: formatCurrencySimple(rs.Totals['Direct Expenses']), styles: { fontStyle: 'bold' } }]);
        
        tableData.push([{ content: 'GROSS PROFIT', styles: { fillColor: [78, 115, 223], textColor: [255, 255, 255], fontStyle: 'bold' } }, { content: formatCurrencySimple(lastApiResponse.METRICS.GROSS_PROFIT), styles: { fillColor: [78, 115, 223], textColor: [255, 255, 255], fontStyle: 'bold' } }]);
        
        tableData.push([{ content: 'PROFIT & LOSS ACCOUNT', colSpan: 2, styles: { fillColor: [240, 240, 240], fontStyle: 'bold' } }]);
        rs['Indirect Income'].forEach(r => tableData.push([r.LEDGER_NAME, formatCurrencySimple(Math.abs(r.BALANCE))]));
        tableData.push([{ content: 'Total Indirect Income', styles: { fontStyle: 'bold' } }, { content: formatCurrencySimple(rs.Totals['Indirect Income']), styles: { fontStyle: 'bold' } }]);
        
        rs['Indirect Expenses'].forEach(r => tableData.push([r.LEDGER_NAME, formatCurrencySimple(Math.abs(r.BALANCE))]));
        tableData.push([{ content: 'Total Indirect Expenses', styles: { fontStyle: 'bold' } }, { content: formatCurrencySimple(rs.Totals['Indirect Expenses']), styles: { fontStyle: 'bold' } }]);
        
        tableData.push([{ content: 'NET PROFIT', styles: { fillColor: [28, 200, 138], textColor: [255, 255, 255], fontStyle: 'bold' } }, { content: formatCurrencySimple(lastApiResponse.METRICS.NET_PROFIT), styles: { fillColor: [28, 200, 138], textColor: [255, 255, 255], fontStyle: 'bold' } }]);

        doc.autoTable({
            head: [['Particulars', 'Amount']],
            body: tableData,
            startY: 95,
            theme: 'grid',
            styles: { fontSize: 9 },
            columnStyles: { 1: { halign: 'right' } }
        });

        doc.save(`Profit_Loss_Statement.pdf`);
    }
</script>
