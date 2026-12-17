<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold text-primary">Income & Expenditure Statement</h4>
                    <h6 class="text-muted">Analysis of revenue vs operating costs</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a href="javascript:void(0);" data-bs-toggle="tooltip" title="Download PDF" class="text-danger" onclick="exportPDF()"><i class="fas fa-file-pdf fs-18"></i></a>
                </li>
                <li>
                    <a href="javascript:void(0);" data-bs-toggle="tooltip" title="Download Excel" class="text-success" onclick="exportExcel()"><i class="fas fa-file-excel fs-18"></i></a>
                </li>
                <li>
                    <a href="javascript:void(0);" data-bs-toggle="tooltip" title="Print" class="text-primary" onclick="window.print()"><i class="fas fa-print fs-18"></i></a>
                </li>
            </ul>
        </div>

        <!-- Analytical Widgets -->
        <div class="row g-3 ">
            <div class="col-xl-4 col-md-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);">
                    <div class="card-body p-4 text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-white-50 small mb-1 fw-bold uppercase">TOTAL INCOME</p>
                                <h2 class="text-white mb-0 fw-bold" id="card_total_income">₹ 0.00</h2>
                            </div>
                            <div class="bg-white-20 rounded-circle p-3">
                                <i class="ti ti-arrow-up-right fs-24"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-md-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #e74a3b 0%, #be2617 100%);">
                    <div class="card-body p-4 text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-white-50 small mb-1 fw-bold uppercase">TOTAL EXPENDITURE</p>
                                <h2 class="text-white mb-0 fw-bold" id="card_total_expenditure">₹ 0.00</h2>
                            </div>
                            <div class="bg-white-20 rounded-circle p-3">
                                <i class="ti ti-arrow-down-left fs-24"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-md-12">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" id="net_performance_card" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);">
                    <div class="card-body p-4 text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-white-50 small mb-1 fw-bold uppercase" id="performance_label">SURPLUS</p>
                                <h2 class="text-white mb-0 fw-bold" id="card_net_result">₹ 0.00</h2>
                            </div>
                            <div class="bg-white-20 rounded-circle p-3">
                                <i class="ti ti-chart-dots fs-24"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body py-3">
                <div class="row g-3 align-items-end justify-content-center">
                    <div class="col-lg-10">
                        <div class="input-group border overflow-hidden shadow-xs">
                            <span class="input-group-text bg-light border-0"><i class="ti ti-calendar text-primary"></i></span>
                            <input type="text" class="form-control bg-light border-0 bookingrange" id="DURATION_DATE">
                        </div>
                    </div>
                    <div class="col-lg-2">
                        <button class="btn btn-primary w-100 shadow-sm py-2 fw-bold" onclick="loadStatement()">
                            <i class="ti ti-refresh me-2"></i>Generate
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- T-Shape Statement Container -->
        <div class="row g-0 shadow-sm border overflow-hidden bg-white animate-up">
            <!-- Expenditure Side (Debit) -->
            <div class="col-lg-6 border-end">
                <div class="card border-0 shadow-sm h-100 animate-up">
                    <div class="card-header bg-danger text-white border-0 py-3 ">
                        <h5 class="mb-0 fw-bold"><i class="ti ti-minus me-2"></i>Expenditure</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4 border-0 small text-uppercase text-muted fw-bold">Particulars</th>
                                        <th class="text-end pe-4 border-0 small text-uppercase text-muted fw-bold">Amount (₹)</th>
                                    </tr>
                                </thead>
                                <tbody id="expenditure_rows">
                                    <!-- Dynamic rows -->
                                </tbody>
                                <tfoot class="border-top-2 border-danger mt-2">
                                    <tr id="surplus_row" class="d-none">
                                        <td class="ps-4 py-3 fw-bold text-primary italic">To Surplus (Excess of Income overt Expenditure)</td>
                                        <td class="text-end pe-4 py-3 fw-bold" id="surplus_val">-</td>
                                    </tr>
                                    <tr class="bg-light">
                                        <td class="ps-4 py-3 fw-bold">TOTAL EXPENDITURE</td>
                                        <td class="text-end pe-4 py-3 fw-bold" id="total_exp_balancing">₹ 0.00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Income Side (Credit) -->
            <div class="col-lg-6 border-end">
                <div class="card border-0 shadow-sm h-100 animate-up">
                    <div class="card-header bg-success text-white border-0 py-3 ">
                        <h5 class="mb-0 fw-bold"><i class="ti ti-plus me-2"></i>Income</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4 border-0 small text-uppercase text-muted fw-bold">Particulars</th>
                                        <th class="text-end pe-4 border-0 small text-uppercase text-muted fw-bold">Amount (₹)</th>
                                    </tr>
                                </thead>
                                <tbody id="income_rows">
                                    <!-- Dynamic rows -->
                                </tbody>
                                <tfoot class="border-top-2 border-success mt-2">
                                    <tr id="deficit_row" class="d-none">
                                        <td class="ps-4 py-3 fw-bold text-danger italic">By Deficit (Excess of Expenditure over Income)</td>
                                        <td class="text-end pe-4 py-3 fw-bold" id="deficit_val">-</td>
                                    </tr>
                                    <tr class="bg-light">
                                        <td class="ps-4 py-3 fw-bold">TOTAL INCOME</td>
                                        <td class="text-end pe-4 py-3 fw-bold" id="total_inc_balancing">₹ 0.00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    .bg-white-20 { background: rgba(255, 255, 255, 0.2); }
    .animate-up { animation: fadeInUp 0.5s ease-out forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .table-hover tbody tr:hover { cursor: pointer; background-color: rgba(78, 115, 223, 0.03); }
    .border-top-2 { border-top: 2px solid !important; }
    .italic { font-style: italic; }
</style>

<?php require view_path . "/global/footer.php"; ?>

<script>
    $(document).ready(function() {
        if ($('.bookingrange').length > 0) {
            $('.bookingrange').daterangepicker({
                ranges: {
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                    'Fiscal Year': [moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1), moment()]
                },
                startDate: moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1),
                endDate: moment()
            });
        }
        loadStatement();
    });

    function loadStatement() {
        const dateRange = $("#DURATION_DATE").val();
        const dates = splitting_the_date_range(dateRange);

        $.ajax({
            url: "/api/financial/get_income_expenditure",
            type: "POST",
            data: { START_DATE: dates[0], END_DATE: dates[1] },
            headers: { 'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS == 1) {
                    renderStatement(json.RS);
                }
            }
        });
    }

    function renderStatement(data) {
        // Summary Cards
        $('#card_total_income').text('₹ ' + formatCurrencySimple(data.TotalIncome));
        $('#card_total_expenditure').text('₹ ' + formatCurrencySimple(data.TotalExpenditure));
        $('#card_net_result').text('₹ ' + formatCurrencySimple(Math.abs(data.Surplus)));

        if(data.Surplus >= 0) {
            $('#performance_label').text('SURPLUS (Profit)');
            $('#net_performance_card').css('background', 'linear-gradient(135deg, #1cc88a 0%, #13855c 100%)');
            $('#surplus_row').removeClass('d-none');
            $('#deficit_row').addClass('d-none');
            $('#surplus_val').text('₹ ' + formatCurrencySimple(data.Surplus));
            let finalBal = Math.max(data.TotalIncome, data.TotalExpenditure);
            $('#total_exp_balancing').text('₹ ' + formatCurrencySimple(finalBal));
            $('#total_inc_balancing').text('₹ ' + formatCurrencySimple(finalBal));
        } else {
            $('#performance_label').text('DEFICIT (Loss)');
            $('#net_performance_card').css('background', 'linear-gradient(135deg, #e74a3b 0%, #be2617 100%)');
            $('#deficit_row').removeClass('d-none');
            $('#surplus_row').addClass('d-none');
            $('#deficit_val').text('₹ ' + formatCurrencySimple(Math.abs(data.Surplus)));
            let finalBal = Math.max(data.TotalIncome, data.TotalExpenditure);
            $('#total_exp_balancing').text('₹ ' + formatCurrencySimple(finalBal));
            $('#total_inc_balancing').text('₹ ' + formatCurrencySimple(finalBal));
        }

        // Tables
        let expHtml = '';
        data.Expenditure.forEach(item => {
            expHtml += `<tr onclick="window.location.href='/ledger/ledger_statement/${item.ID}'">
                <td class="ps-4 py-3">
                    <span class="fw-bold d-block">${item.NAME}</span>
                    <small class="text-muted extra-small">${item.GROUP}</small>
                </td>
                <td class="text-end pe-4 py-3 fw-bold">₹ ${formatCurrencySimple(item.VALUE)}</td>
            </tr>`;
        });
        $('#expenditure_rows').html(expHtml || '<tr><td colspan="2" class="text-center py-4 text-muted">No expenditures recorded</td></tr>');

        let incHtml = '';
        data.Income.forEach(item => {
            incHtml += `<tr onclick="window.location.href='/ledger/ledger_statement/${item.ID}'">
                <td class="ps-4 py-3">
                    <span class="fw-bold d-block">${item.NAME}</span>
                    <small class="text-muted extra-small">${item.GROUP}</small>
                </td>
                <td class="text-end pe-4 py-3 fw-bold">₹ ${formatCurrencySimple(item.VALUE)}</td>
            </tr>`;
        });
        $('#income_rows').html(incHtml || '<tr><td colspan="2" class="text-center py-4 text-muted">No income recorded</td></tr>');
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function exportExcel() { toastr.info("Formatting statement for Excel..."); }
    function exportPDF() { toastr.info("Generating high-fidelity PDF..."); }
</script>
