<?php
$report_config = isset($data["report_config"]["DATA_SETS"]) ? json_decode($data["report_config"]["DATA_SETS"], TRUE) : [];
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold text-primary">Trading Account</h4>
                    <h6 class="text-muted">Direct business performance and Gross Profit analysis</h6>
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

        <!-- Analytical Widgets -->
        <div class="row">
            <div class="col-xl-4 col-sm-6">
                <div class="card animate-up border-0 shadow-sm" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);">
                    <div class="card-body p-3 text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-white-50 small mb-1 fw-bold">TOTAL REVENUE (CR)</p>
                                <h3 class="text-white mb-0 fw-bold" id="total_cr_card">₹ 0.00</h3>
                            </div>
                            <div class="bg-white-20 p-2 rounded-circle">
                                <i class="ti ti-chart-line text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-sm-6">
                <div class="card animate-up border-0 shadow-sm" style="background: linear-gradient(135deg, #e74a3b 0%, #be2617 100%);">
                    <div class="card-body p-3 text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-white-50 small mb-1 fw-bold">TOTAL DIRECT COST (DR)</p>
                                <h3 class="text-white mb-0 fw-bold" id="total_dr_card">₹ 0.00</h3>
                            </div>
                            <div class="bg-white-20 p-2 rounded-circle">
                                <i class="ti ti-shopping-cart text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-sm-12">
                <div class="card animate-up border-0 shadow-sm" id="gp_card_container" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);">
                    <div class="card-body p-3 text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-white-50 small mb-1 fw-bold">GROSS PROFIT / LOSS</p>
                                <h3 class="text-white mb-0 fw-bold" id="gp_card">₹ 0.00</h3>
                            </div>
                            <div class="bg-white-20 p-2 rounded-circle">
                                <i class="ti ti-trophy text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body py-3">
                <div class="row align-items-center g-3">
                    <div class="col-md-8">
                        <div class="input-group border overflow-hidden shadow-xs">
                            <span class="input-group-text bg-light border-0"><i class="ti ti-calendar text-primary"></i></span>
                            <input type="text" class="form-control bg-light border-0 bookingrange" id="DURATION_DATE" style="min-width: 250px;">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button class="btn btn-primary w-100 shadow-sm py-2 fw-bold" onclick="loadTradingAccount()">
                            <i class="ti ti-chart-pie me-2"></i>Generate Report
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Trading Account T-Shape Layout -->
        <div class="row g-0 shadow-sm border overflow-hidden bg-white">
            <!-- Left Side: DEBIT -->
            <div class="col-lg-6 border-end">
                <div class="bg-danger-subtle p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-danger"><i class="ti ti-minus-vertical me-2"></i>DEBIT (Expenses)</h5>
                    <span class="badge bg-danger px-3">DR</span>
                </div>
                <div class="table-responsive" style="min-height: 400px;">
                    <table class="table table-hover trading-table mb-0">
                        <thead>
                            <tr class="bg-light">
                                <th class="ps-4 py-2 small text-uppercase text-muted">Particulars</th>
                                <th class="text-end pe-4 py-2 small text-uppercase text-muted">Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody id="dr_rows">
                            <!-- Injected by JS -->
                        </tbody>
                    </table>
                </div>
                <!-- Bottom Balancing for Dr -->
                <div id="dr_balancing_container"></div>
            </div>

            <!-- Right Side: CREDIT -->
            <div class="col-lg-6">
                <div class="bg-success-subtle p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-success"><i class="ti ti-plus-vertical me-2"></i>CREDIT (Incomes)</h5>
                    <span class="badge bg-success px-3">CR</span>
                </div>
                <div class="table-responsive" style="min-height: 400px;">
                    <table class="table table-hover trading-table mb-0">
                        <thead>
                            <tr class="bg-light">
                                <th class="ps-4 py-2 small text-uppercase text-muted">Particulars</th>
                                <th class="text-end pe-4 py-2 small text-uppercase text-muted">Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody id="cr_rows">
                            <!-- Injected by JS -->
                        </tbody>
                    </table>
                </div>
                <!-- Bottom Balancing for Cr -->
                <div id="cr_balancing_container"></div>
            </div>

            <!-- Grand Totals Footer -->
            <div class="col-lg-6 bg-light border-end border-top py-3">
                <div class="d-flex justify-content-between align-items-center px-4">
                    <h5 class="mb-0 fw-bold">TOTAL</h5>
                    <h4 class="mb-0 fw-bold" id="total_dr_footer">0.00</h4>
                </div>
            </div>
            <div class="col-lg-6 bg-light border-top py-3">
                <div class="d-flex justify-content-between align-items-center px-4">
                    <h5 class="mb-0 fw-bold">TOTAL</h5>
                    <h4 class="mb-0 fw-bold" id="total_cr_footer">0.00</h4>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    .trading-table tbody tr { transition: all 0.2s; cursor: pointer; }
    .trading-table tbody tr:hover { background-color: rgba(78, 115, 223, 0.05); }
    .bg-white-20 { background: rgba(255, 255, 255, 0.2); }
    .animate-up { animation: fadeInUp 0.5s ease-out forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .balancing-row { background: #fdfdfd; font-weight: 600; border-top: 1px dashed #eee; }
    .text-gp { color: #1cc88a; font-weight: 800; }
    .text-gl { color: #e74a3b; font-weight: 800; }
</style>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let lastApiResponse = null;

    $(document).ready(function() {
        if ($('.bookingrange').length > 0) {
            $('.bookingrange').daterangepicker({
                ranges: {
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                    'This Fiscal Year': [moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1), moment()],
                    'Last Fiscal Year': [moment().month(3).date(1).isAfter(moment()) ? moment().subtract(2, 'year').month(3).date(1) : moment().subtract(1, 'year').month(3).date(1), moment().month(2).endOf('month').isAfter(moment()) ? moment().subtract(1, 'year').month(2).endOf('month') : moment().month(2).endOf('month')]
                },
                startDate: moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1),
                endDate: moment()
            });
        }
        loadTradingAccount();
    });

    function loadTradingAccount() {
        const dateRange = $("#DURATION_DATE").val();
        const dateArray = splitting_the_date_range(dateRange);

        $.ajax({
            url: "/api/financial/get_trading_account",
            type: "POST",
            data: { START_DATE: dateArray[0], END_DATE: dateArray[1] },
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
                    renderTrading(json.RS, json.GROSS_PROFIT);
                } else {
                    toastr.error(json.MESSAGE);
                }
            }
        });
    }

    function renderTrading(rs, grossProfit) {
        let drHtml = '';
        let crHtml = '';

        // --- DEBIT SIDE ---
        // 1. Opening Stock
        drHtml += `<tr class="fw-bold">
            <td class="ps-4 py-3">To Opening Stock</td>
            <td class="text-end pe-4">₹ ${formatCurrencySimple(rs["Opening Stock"])}</td>
        </tr>`;

        // 2. Direct Expenses
        rs["Direct Expenses"].forEach(row => {
            drHtml += `<tr onclick="window.location.href='/ledger/ledger_statement/${row.UUID}'">
                <td class="ps-4 py-2">To ${row.LEDGER_NAME}</td>
                <td class="text-end pe-4">₹ ${formatCurrencySimple(row.VALUE)}</td>
            </tr>`;
        });

        // --- CREDIT SIDE ---
        // 1. Direct Incomes (Sales etc)
        rs["Direct Incomes"].forEach(row => {
            crHtml += `<tr onclick="window.location.href='/ledger/ledger_statement/${row.UUID}'">
                <td class="ps-4 py-2">By ${row.LEDGER_NAME}</td>
                <td class="text-end pe-4">₹ ${formatCurrencySimple(row.VALUE)}</td>
            </tr>`;
        });

        // 2. Closing Stock
        crHtml += `<tr class="fw-bold text-success">
            <td class="ps-4 py-3">By Closing Stock</td>
            <td class="text-end pe-4">₹ ${formatCurrencySimple(rs["Closing Stock"])}</td>
        </tr>`;

        $('#dr_rows').html(drHtml);
        $('#cr_rows').html(crHtml);

        // --- BALANCING ---
        let totalDr = rs.Totals.Dr;
        let totalCr = rs.Totals.Cr;
        let grandTotal = Math.max(totalDr, totalCr);

        let drBalancingHtml = '';
        let crBalancingHtml = '';

        if (grossProfit >= 0) {
            // Gross Profit (on Dr side)
            drBalancingHtml = `
                <div class="p-4 balancing-row d-flex justify-content-between align-items-center">
                    <span class="text-gp fs-3">To Gross Profit c/o</span>
                    <span class="text-gp fs-3">₹ ${formatCurrencySimple(grossProfit)}</span>
                </div>`;
            $('#gp_card').text('₹ ' + formatCurrencySimple(grossProfit));
            $('#gp_card_container').css('background', 'linear-gradient(135deg, #1cc88a 0%, #13855c 100%)');
        } else {
            // Gross Loss (on Cr side)
            crBalancingHtml = `
                <div class="p-4 balancing-row d-flex justify-content-between align-items-center">
                    <span class="text-gl fs-3">By Gross Loss c/o</span>
                    <span class="text-gl fs-3">₹ ${formatCurrencySimple(Math.abs(grossProfit))}</span>
                </div>`;
            $('#gp_card').text('₹ (' + formatCurrencySimple(Math.abs(grossProfit)) + ')');
            $('#gp_card_container').css('background', 'linear-gradient(135deg, #e74a3b 0%, #be2617 100%)');
        }

        $('#dr_balancing_container').html(drBalancingHtml);
        $('#cr_balancing_container').html(crBalancingHtml);

        // Footers
        $('#total_dr_footer').text('₹ ' + formatCurrencySimple(grandTotal));
        $('#total_cr_footer').text('₹ ' + formatCurrencySimple(grandTotal));
        
        // Cards
        $('#total_cr_card').text('₹ ' + formatCurrencySimple(totalCr));
        $('#total_dr_card').text('₹ ' + formatCurrencySimple(totalDr));
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function exportExcel() {
        if (!lastApiResponse) return;
        const wb = XLSX.utils.book_new();
        const wsData = [
            ["Trading Account Report"],
            ["Period:", lastApiResponse.DATE_RANGE.START + " to " + lastApiResponse.DATE_RANGE.END],
            [""],
            ["Debit Side", "Amount", "", "Credit Side", "Amount"],
            ["To Opening Stock", lastApiResponse.RS["Opening Stock"], "", "By Direct Incomes", ""]
        ];
        
        // Complex T-shape export logic could be added here
        // For simplicity, providing a list format in excel
        XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(wsData), "Trading_Account");
        XLSX.writeFile(wb, "Trading_Account.xlsx");
    }

    function exportPDF() {
        if (!lastApiResponse) return;
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('p', 'pt');
        doc.setFontSize(18);
        doc.text("Trading Account", 40, 40);
        doc.save("Trading_Account.pdf");
    }
</script>
