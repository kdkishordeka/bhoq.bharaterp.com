<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold text-primary">Opening Balance Sheet</h4>
                    <h6 class="text-muted">Statement of initial financial position (Baseline)</h6>
                </div>
            </div>
            <div class="d-flex align-items-center">
                <button class="btn btn-primary d-flex align-items-center px-4 shadow-sm" onclick="window.print()">
                    <i class="ti ti-printer me-2"></i>Print Registry
                </button>
            </div>
        </div>

        <!-- Analytical Widgets -->
        <div class="row g-3 mb-4">
            <div class="col-xl-4 col-md-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);">
                    <div class="card-body p-4 text-white">
                        <p class="text-white-50 small mb-1 fw-bold uppercase">OPENING ASSETS</p>
                        <h2 class="text-white mb-0 fw-bold" id="card_total_assets">₹ 0.00</h2>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-md-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #e74a3b 0%, #be2617 100%);">
                    <div class="card-body p-4 text-white">
                        <p class="text-white-50 small mb-1 fw-bold uppercase">OPENING LIABILITIES</p>
                        <h2 class="text-white mb-0 fw-bold" id="card_total_liabilities">₹ 0.00</h2>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-md-12">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);">
                    <div class="card-body p-4 text-white">
                        <p class="text-white-50 small mb-1 fw-bold uppercase">INITIAL EQUITY (Surplus)</p>
                        <h2 class="text-white mb-0 fw-bold" id="card_initial_equity">₹ 0.00</h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Balance Sheet T-Layout -->
        <div class="row g-0 rounded-4 shadow border overflow-hidden bg-white animate-up">
            <!-- Left Side: LIABILITIES -->
            <div class="col-lg-6 border-end">
                <div class="bg-danger-subtle p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-danger"><i class="ti ti-scale me-2"></i>LIABILITIES & CAPITAL</h5>
                    <span class="badge bg-danger rounded-pill px-3">SOURCE</span>
                </div>
                <div class="table-responsive" style="min-height: 450px;">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4 py-2 small text-uppercase text-muted">Particulars</th>
                                <th class="text-end pe-4 py-2 small text-uppercase text-muted">Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody id="liabilities_rows">
                            <tr><td colspan="2" class="text-center py-5 text-muted small italic">Syncing accounts...</td></tr>
                        </tbody>
                    </table>
                </div>
                <!-- Net Result Inclusion -->
                <div class="p-4 bg-light-subtle border-top d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-success">Opening Retained Earnings</span>
                    <span class="fw-bold text-success fs-5" id="net_profit_val">₹ 0.00</span>
                </div>
                 <div class="bg-dark text-white p-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold uppercase">TOTAL SOURCES</span>
                    <h4 class="mb-0 fw-bold" id="total_liabilities_footer">₹ 0.00</h4>
                </div>
            </div>

            <!-- Right Side: ASSETS -->
            <div class="col-lg-6">
                <div class="bg-primary-subtle p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-primary"><i class="ti ti-briefcase me-2"></i>ASSETS</h5>
                    <span class="badge bg-primary rounded-pill px-3">APPLICATION</span>
                </div>
                <div class="table-responsive" style="min-height: 450px;">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4 py-2 small text-uppercase text-muted">Particulars</th>
                                <th class="text-end pe-4 py-2 small text-uppercase text-muted">Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody id="assets_rows">
                            <tr><td colspan="2" class="text-center py-5 text-muted small italic">Syncing accounts...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="bg-dark text-white p-3 d-flex justify-content-between align-items-center" style="margin-top: 61px;">
                    <span class="fw-bold uppercase">TOTAL ASSETS</span>
                    <h4 class="mb-0 fw-bold" id="total_assets_footer">₹ 0.00</h4>
                </div>
            </div>
        </div>
    </div>
    
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    .animate-up { animation: fadeInUp 0.5s ease-out forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .table-hover tbody tr:hover { cursor: pointer; background-color: rgba(78, 115, 223, 0.03); }
    .italic { font-style: italic; }
</style>

<?php require view_path . "/global/footer.php"; ?>

<script>
    $(document).ready(function() {
        loadOpeningBS();
    });

    function loadOpeningBS() {
        $.ajax({
            url: "/api/financial/get_opening_balance_sheet",
            type: "POST",
            headers: { 'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS == 1) {
                    renderBS(json.RS, json.METRICS);
                }
            }
        });
    }

    function renderBS(data, metrics) {
        let liabilitiesHtml = '';
        let assetsHtml = '';

        data.Liabilities.forEach(row => {
            liabilitiesHtml += `<tr onclick="window.location.href='/ledger/ledger_statement/${row.ID}'">
                <td class="ps-4 py-3">
                    <span class="fw-bold d-block text-dark">${row.LEDGER_NAME}</span>
                    <small class="text-muted extra-small">${row.CHILD_GROUP_NAME}</small>
                </td>
                <td class="text-end pe-4 fw-bold">₹ ${formatCurrencySimple(Math.abs(row.BALANCE))}</td>
            </tr>`;
        });

        data.Assets.forEach(row => {
            assetsHtml += `<tr onclick="window.location.href='/ledger/ledger_statement/${row.ID}'">
                <td class="ps-4 py-3">
                    <span class="fw-bold d-block text-dark">${row.LEDGER_NAME}</span>
                    <small class="text-muted extra-small">${row.CHILD_GROUP_NAME}</small>
                </td>
                <td class="text-end pe-4 fw-bold">₹ ${formatCurrencySimple(Math.abs(row.BALANCE))}</td>
            </tr>`;
        });

        $('#liabilities_rows').html(liabilitiesHtml || '<tr><td colspan="2" class="text-center py-4">No opening liabilities</td></tr>');
        $('#assets_rows').html(assetsHtml || '<tr><td colspan="2" class="text-center py-4">No opening assets</td></tr>');

        // Metrics & Totals
        $('#card_total_assets').text('₹ ' + formatCurrencySimple(metrics.TOTAL_ASSETS));
        $('#card_total_liabilities').text('₹ ' + formatCurrencySimple(metrics.TOTAL_LIABILITIES));
        $('#card_initial_equity').text('₹ ' + formatCurrencySimple(metrics.TOTAL_ASSETS - (metrics.TOTAL_LIABILITIES - metrics.NET_PROFIT)));
        
        $('#net_profit_val').text('₹ ' + formatCurrencySimple(metrics.NET_PROFIT));
        $('#total_assets_footer').text('₹ ' + formatCurrencySimple(metrics.TOTAL_ASSETS));
        $('#total_liabilities_footer').text('₹ ' + formatCurrencySimple(metrics.TOTAL_LIABILITIES));
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
</script>
