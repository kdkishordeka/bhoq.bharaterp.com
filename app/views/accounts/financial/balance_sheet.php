<?php
$report_config = isset($data["report_config"]["DATA_SETS"]) ? json_decode($data["report_config"]["DATA_SETS"], TRUE) : [];
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold text-primary">Balance Sheet</h4>
                    <h6 class="text-muted">Statement of Financial Position as of a specific date</h6>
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
            <div class="col-xl-3 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);">
                    <div class="card-body p-3 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">TOTAL ASSETS</p>
                        <h4 class="text-white mb-0 fw-bold" id="total_assets_card">₹ 0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #e74a3b 0%, #be2617 100%);">
                    <div class="card-body p-3 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">TOTAL LIABILITIES</p>
                        <h4 class="text-white mb-0 fw-bold" id="total_liabilities_card">₹ 0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);">
                    <div class="card-body p-3 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">NET WORTH (EQUITY)</p>
                        <h4 class="text-white mb-0 fw-bold" id="net_worth_card">₹ 0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%);">
                    <div class="card-body p-3 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">CURRENT RATIO</p>
                        <h4 class="text-white mb-0 fw-bold" id="ratio_card">0.00</h4>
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
                            <input type="date" class="form-control bg-light border-0" id="AS_OF_DATE" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button class="btn btn-primary w-100 shadow-sm py-2 fw-bold" onclick="loadBalanceSheet()">
                            <i class="ti ti-refresh-dot me-2"></i>Generate Statement
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Balance Sheet T-Layout -->
        <div class="row g-0 shadow-sm border overflow-hidden bg-white animate-up">
            <!-- Left Side: LIABILITIES -->
            <div class="col-lg-6 border-end">
                <div class="bg-danger-subtle p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-danger"><i class="ti ti-scale me-2"></i>LIABILITIES & EQUITY</h5>
                    <span class="badge bg-danger px-3">CREDIT</span>
                </div>
                <div class="table-responsive" style="min-height: 450px;">
                    <table class="table table-hover bs-table mb-0">
                        <thead>
                            <tr class="bg-light">
                                <th class="ps-4 py-2 small text-uppercase text-muted">Particulars</th>
                                <th class="text-end pe-4 py-2 small text-uppercase text-muted">Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody id="liabilities_rows">
                            <!-- Injected by JS -->
                        </tbody>
                    </table>
                </div>
                <!-- Net Profit Inclusion -->
                <div class="p-4 bg-light-subtle border-top d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-success">Retained Earnings (Net Profit)</span>
                    <span class="fw-bold text-success" id="net_profit_val">₹ 0.00</span>
                </div>
            </div>

            <!-- Right Side: ASSETS -->
            <div class="col-lg-6">
                <div class="bg-primary-subtle p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-primary"><i class="ti ti-briefcase me-2"></i>ASSETS</h5>
                    <span class="badge bg-primary px-3">DEBIT</span>
                </div>
                <div class="table-responsive" style="min-height: 450px;">
                    <table class="table table-hover bs-table mb-0">
                        <thead>
                            <tr class="bg-light">
                                <th class="ps-4 py-2 small text-uppercase text-muted">Particulars</th>
                                <th class="text-end pe-4 py-2 small text-uppercase text-muted">Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody id="assets_rows">
                            <!-- Injected by JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Footer Totals -->
            <div class="col-lg-6 bg-dark py-3">
                <div class="d-flex justify-content-between align-items-center px-4">
                    <h5 class="mb-0 fw-bold text-white">TOTAL LIABILITIES & EQUITY</h5>
                    <h4 class="mb-0 fw-bold text-white" id="total_liabilities_footer">₹ 0.00</h4>
                </div>
            </div>
            <div class="col-lg-6 bg-dark py-3">
                <div class="d-flex justify-content-between align-items-center px-4">
                    <h5 class="mb-0 fw-bold text-white">TOTAL ASSETS</h5>
                    <h4 class="mb-0 fw-bold text-white" id="total_assets_footer">₹ 0.00</h4>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    .bs-table tbody tr { transition: 0.2s; cursor: pointer; }
    .bs-table tbody tr:hover { background-color: rgba(78, 115, 223, 0.05); }
    .animate-up { animation: fadeInUp 0.5s ease-out forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
</style>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let lastApiResponse = null;

    $(document).ready(function() {
        loadBalanceSheet();
    });

    function loadBalanceSheet() {
        $.ajax({
            url: "/api/financial/get_balance_sheet",
            type: "POST",
            data: { END_DATE: $('#AS_OF_DATE').val() },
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
                    renderBS(json.RS, json.METRICS);
                } else {
                    toastr.error(json.MESSAGE);
                }
            }
        });
    }

    function renderBS(data, metrics) {
        let liabilitiesHtml = '';
        let assetsHtml = '';

        data.Liabilities.forEach(row => {
            liabilitiesHtml += `<tr onclick="window.location.href='/ledger/ledger_statement/${row.UUID}'">
                <td class="ps-4 py-3">${row.LEDGER_NAME} <span class="small text-muted d-block">${row.CHILD_GROUP_NAME}</span></td>
                <td class="text-end pe-4 fw-bold">₹ ${formatCurrencySimple(Math.abs(row.BALANCE))}</td>
            </tr>`;
        });

        data.Assets.forEach(row => {
            assetsHtml += `<tr onclick="window.location.href='/ledger/ledger_statement/${row.UUID}'">
                <td class="ps-4 py-3">${row.LEDGER_NAME} <span class="small text-muted d-block">${row.CHILD_GROUP_NAME}</span></td>
                <td class="text-end pe-4 fw-bold">₹ ${formatCurrencySimple(Math.abs(row.BALANCE))}</td>
            </tr>`;
        });

        $('#liabilities_rows').html(liabilitiesHtml || '<tr><td colspan="2" class="text-center py-4">No Liability accounts found</td></tr>');
        $('#assets_rows').html(assetsHtml || '<tr><td colspan="2" class="text-center py-4">No Asset accounts found</td></tr>');

        // Metrics & Totals
        $('#total_assets_card').text('₹ ' + formatCurrencySimple(metrics.TOTAL_ASSETS));
        $('#total_liabilities_card').text('₹ ' + formatCurrencySimple(metrics.TOTAL_LIABILITIES));
        $('#net_worth_card').text('₹ ' + formatCurrencySimple(metrics.TOTAL_ASSETS - (metrics.TOTAL_LIABILITIES - metrics.NET_PROFIT)));
        $('#net_profit_val').text('₹ ' + formatCurrencySimple(metrics.NET_PROFIT));

        $('#total_assets_footer').text('₹ ' + formatCurrencySimple(metrics.TOTAL_ASSETS));
        $('#total_liabilities_footer').text('₹ ' + formatCurrencySimple(metrics.TOTAL_LIABILITIES));

        // Ratio Heuristic
        if(metrics.TOTAL_LIABILITIES > 0) {
            let ratio = (metrics.TOTAL_ASSETS / metrics.TOTAL_LIABILITIES).toFixed(2);
            $('#ratio_card').text(ratio);
        }
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function exportExcel() {
        if(!lastApiResponse) return;
        toastr.info("Analyzing data for Export...");
    }

    function exportPDF() {
        if(!lastApiResponse) return;
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('p', 'pt');
        doc.setFontSize(20);
        doc.text("Balance Sheet", 40, 50);
        doc.save("Balance_Sheet.pdf");
    }
</script>
