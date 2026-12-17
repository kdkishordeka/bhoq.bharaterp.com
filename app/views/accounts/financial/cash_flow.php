<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold text-primary">Cash Flow Statement</h4>
                    <h6 class="text-muted">Indirect Method - Analysis of Cash Sources and Uses</h6>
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
        <div class="row g-3">
            <div class="col-xl-3 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);">
                    <div class="card-body p-3 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">OPERATING ACTIVITIES</p>
                        <h4 class="text-white mb-0 fw-bold" id="card_operating">₹ 0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%);">
                    <div class="card-body p-3 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">INVESTING ACTIVITIES</p>
                        <h4 class="text-white mb-0 fw-bold" id="card_investing">₹ 0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #36b9cc 0%, #258391 100%);">
                    <div class="card-body p-3 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">FINANCING ACTIVITIES</p>
                        <h4 class="text-white mb-0 fw-bold" id="card_financing">₹ 0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);">
                    <div class="card-body p-3 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">NET CASH INCREASE</p>
                        <h4 class="text-white mb-0 fw-bold" id="card_net_increase">₹ 0.00</h4>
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
                            <input type="text" class="form-control bg-light border-0 bookingrange" id="DURATION_DATE">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button class="btn btn-primary w-100 shadow-sm py-2 fw-bold" onclick="loadCashFlow()">
                            <i class="ti ti-rotate me-2"></i>Generate Analysis
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statement Content -->
        <div class="card border-0 shadow-sm animate-up overflow-hidden" style="border-radius: 0px;">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 cf-table">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4 py-3 small text-uppercase text-muted border-0">Particulars</th>
                                <th class="text-end pe-4 py-3 small text-uppercase text-muted border-0">Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- OPERATING -->
                            <tr class="activity-header bg-primary-subtle fw-bold">
                                <td colspan="2" class="ps-3"><i class="ti ti-manual-gear me-2"></i>A. Cash Flow from Operating Activities</td>
                            </tr>
                            <tr>
                                <td class="ps-5 py-3">Net Profit / (Loss) before Tax</td>
                                <td class="text-end pe-4 fw-bold" id="txt_net_profit">₹ 0.00</td>
                            </tr>
                            <tr class="bg-light-subtle"><td colspan="2" class="ps-5 py-1 small text-muted text-uppercase fw-bold">Non-Cash Adjustments</td></tr>
                            <tbody id="operating_adjustments"></tbody>
                            <tr class="bg-light-subtle"><td colspan="2" class="ps-5 py-1 small text-muted text-uppercase fw-bold">Working Capital Changes</td></tr>
                            <tbody id="operating_wc_changes"></tbody>
                            <tr class="fw-bold border-top border-2">
                                <td class="ps-4 py-3 text-primary">Net Cash Flow from Operating Activities</td>
                                <td class="text-end pe-4 text-primary" id="total_operating">₹ 0.00</td>
                            </tr>

                            <!-- INVESTING -->
                            <tr class="activity-header bg-warning-subtle fw-bold">
                                <td colspan="2" class="ps-3"><i class="ti ti-building me-2"></i>B. Cash Flow from Investing Activities</td>
                            </tr>
                            <tbody id="investing_rows"></tbody>
                            <tr class="fw-bold border-top border-2">
                                <td class="ps-4 py-3 text-warning">Net Cash Flow from Investing Activities</td>
                                <td class="text-end pe-4 text-warning" id="total_investing">₹ 0.00</td>
                            </tr>

                            <!-- FINANCING -->
                            <tr class="activity-header bg-info-subtle fw-bold">
                                <td colspan="2" class="ps-3"><i class="ti ti-coin me-2"></i>C. Cash Flow from Financing Activities</td>
                            </tr>
                            <tbody id="financing_rows"></tbody>
                            <tr class="fw-bold border-top border-2">
                                <td class="ps-4 py-3 text-info">Net Cash Flow from Financing Activities</td>
                                <td class="text-end pe-4 text-info" id="total_financing">₹ 0.00</td>
                            </tr>

                            <!-- GRAND TOTAL -->
                            <tr class="bg-dark text-white fw-bold">
                                <td class="ps-4 py-4">NET INCREASE / (DECREASE) IN CASH & EQUIVALENTS (A+B+C)</td>
                                <td class="text-end fs-4" id="total_net_increase">₹ 0.00</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    .activity-header { font-size: 1.1rem; }
    .cf-table tbody tr td { border-color: #eee; }
    .animate-up { animation: fadeInUp 0.5s ease-out forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .text-success-plus { color: #1cc88a; }
    .text-danger-minus { color: #e74a3b; }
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
        loadCashFlow();
    });

    function loadCashFlow() {
        const dateRange = $("#DURATION_DATE").val();
        const dates = splitting_the_date_range(dateRange);

        $.ajax({
            url: "/api/financial/get_cash_flow_statement",
            type: "POST",
            data: { START_DATE: dates[0], END_DATE: dates[1] },
            headers: { 'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS == 1) {
                    lastApiResponse = json;
                    renderCashFlow(json.RS);
                } else {
                    toastr.error(json.MESSAGE);
                }
            }
        });
    }

    function renderCashFlow(data) {
        // Cards
        $('#card_operating').text('₹ ' + formatCurrencySimple(data.Operating.Total));
        $('#card_investing').text('₹ ' + formatCurrencySimple(data.Investing.Total));
        $('#card_financing').text('₹ ' + formatCurrencySimple(data.Financing.Total));
        $('#card_net_increase').text('₹ ' + formatCurrencySimple(data.NetIncrease));

        $('#txt_net_profit').text('₹ ' + formatCurrencySimple(data.Operating.NetProfit));

        // Operating Adjustments
        let adjHtml = '';
        if(data.Operating.Adjustments.length > 0) {
            data.Operating.Adjustments.forEach(item => {
                adjHtml += `<tr><td class="ps-5 py-2 text-muted fst-italic">${item.NAME}</td><td class="text-end pe-4 text-success-plus">+ ${formatCurrencySimple(item.AMOUNT)}</td></tr>`;
            });
        } else {
            adjHtml = `<tr><td colspan="2" class="ps-5 py-1 text-muted small">No adjustments</td></tr>`;
        }
        $('#operating_adjustments').html(adjHtml);

        // WC Changes
        let wcHtml = '';
        data.Operating.Inflows.forEach(item => {
            wcHtml += `<tr><td class="ps-5 py-2">${item.NAME}</td><td class="text-end pe-4 text-success-plus">+ ${formatCurrencySimple(item.AMOUNT)}</td></tr>`;
        });
        data.Operating.Outflows.forEach(item => {
            wcHtml += `<tr><td class="ps-5 py-2">${item.NAME}</td><td class="text-end pe-4 text-danger-minus">- ${formatCurrencySimple(Math.abs(item.AMOUNT))}</td></tr>`;
        });
        $('#operating_wc_changes').html(wcHtml || '<tr><td colspan="2" class="ps-5 py-1 text-muted small">No changes</td></tr>');
        $('#total_operating').text('₹ ' + formatCurrencySimple(data.Operating.Total));

        // Investing
        let invHtml = '';
        data.Investing.Inflows.forEach(item => {
            invHtml += `<tr><td class="ps-5 py-3">${item.NAME}</td><td class="text-end pe-4 text-success-plus">+ ${formatCurrencySimple(item.AMOUNT)}</td></tr>`;
        });
        data.Investing.Outflows.forEach(item => {
            invHtml += `<tr><td class="ps-5 py-3">${item.NAME}</td><td class="text-end pe-4 text-danger-minus">- ${formatCurrencySimple(Math.abs(item.AMOUNT))}</td></tr>`;
        });
        $('#investing_rows').html(invHtml || '<tr><td colspan="2" class="ps-5 py-4 text-muted">No investing transactions</td></tr>');
        $('#total_investing').text('₹ ' + formatCurrencySimple(data.Investing.Total));

        // Financing
        let finHtml = '';
        data.Financing.Inflows.forEach(item => {
            finHtml += `<tr><td class="ps-5 py-3">${item.NAME}</td><td class="text-end pe-4 text-success-plus">+ ${formatCurrencySimple(item.AMOUNT)}</td></tr>`;
        });
        data.Financing.Outflows.forEach(item => {
            finHtml += `<tr><td class="ps-5 py-3">${item.NAME}</td><td class="text-end pe-4 text-danger-minus">- ${formatCurrencySimple(Math.abs(item.AMOUNT))}</td></tr>`;
        });
        $('#financing_rows').html(finHtml || '<tr><td colspan="2" class="ps-5 py-4 text-muted">No financing transactions</td></tr>');
        $('#total_financing').text('₹ ' + formatCurrencySimple(data.Financing.Total));

        $('#total_net_increase').text('₹ ' + formatCurrencySimple(data.NetIncrease));
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function exportExcel() {
        toastr.info("Exporting Cash Flow Analysis...");
    }

    function exportPDF() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('p', 'pt');
        doc.setFontSize(20);
        doc.text("Cash Flow Statement", 40, 50);
        doc.save("Cash_Flow.pdf");
    }
</script>
