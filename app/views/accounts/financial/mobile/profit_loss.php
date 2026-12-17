<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
    <!-- Header -->
    <div class="bg-primary p-4 pb-5 rounded-bottom-5 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="text-white fw-bold mb-0">Profit & Loss</h4>
            <div class="bg-white-20 rounded-circle p-2">
                 <i class="ti ti-heart-rate-monitor text-white fs-20"></i>
            </div>
        </div>
        
        <!-- Date Selector -->
        <div class="bg-white rounded-pill p-1 d-flex align-items-center shadow-lg mx-auto" style="max-width: 280px;">
            <div class="input-group input-group-sm border-0">
                <span class="input-group-text bg-transparent border-0"><i class="ti ti-calendar text-primary"></i></span>
                <input type="text" class="form-control border-0 bg-transparent bookingrange" id="DURATION_DATE" style="font-size: 12px;">
            </div>
            <button class="btn btn-primary rounded-pill px-3 py-2 btn-sm me-1" onclick="loadProfitLoss()">
                <i class="ti ti-refresh"></i>
            </button>
        </div>
    </div>

    <div class="container-fluid" style="margin-top: -30px;">
        <!-- Summary Dashboard -->
        <div class="row g-2 mb-4">
            <div class="col-6">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3">
                        <div class="text-muted extra-small fw-bold mb-1">TOTAL REVENUE</div>
                        <h6 class="fw-bold mb-0 text-primary" id="card_revenue">₹ 0.00</h6>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3">
                        <div class="text-muted extra-small fw-bold mb-1">TOTAL EXPENSES</div>
                        <h6 class="fw-bold mb-0 text-danger" id="card_expense">₹ 0.00</h6>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card border-0 shadow-lg rounded-4 overflow-hidden" id="net_card_container" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);">
                    <div class="card-body p-3 text-white d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 small fw-bold mb-1 uppercase">NET PERFORMANCE</div>
                            <h3 class="fw-bold mb-0 text-white" id="card_net_profit">₹ 0.00</h3>
                        </div>
                        <div class="bg-white-20 rounded-circle p-3">
                             <i class="ti ti-trending-up fs-24"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 1: Trading (Gross Profit) -->
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center px-1 mb-2">
                <h6 class="fw-bold text-dark mb-0">Trading Summary</h6>
                <span class="badge bg-success-transparent rounded-pill" id="gross_profit_val">GP: ₹ 0.00</span>
            </div>
             <div class="card border-0 shadow-sm rounded-4 vstack">
                 <div class="p-3 border-bottom d-flex justify-content-between align-items-center" onclick="toggleDetails('direct_income')">
                     <span class="fw-bold"><i class="ti ti-arrow-down-left text-success me-2"></i>Direct Incomes</span>
                     <i class="ti ti-chevron-down"></i>
                 </div>
                 <div id="direct_income_list" class="bg-light-subtle d-none"></div>

                 <div class="p-3 border-bottom d-flex justify-content-between align-items-center" onclick="toggleDetails('direct_expense')">
                     <span class="fw-bold"><i class="ti ti-arrow-up-right text-danger me-2"></i>Direct Expenses</span>
                     <i class="ti ti-chevron-down"></i>
                 </div>
                 <div id="direct_expense_list" class="bg-light-subtle d-none"></div>
             </div>
        </div>

        <!-- Section 2: Indirect (Net Profit) -->
        <div class="mb-5">
            <div class="d-flex justify-content-between align-items-center px-1 mb-2">
                <h6 class="fw-bold text-dark mb-0">Indirect Items</h6>
            </div>
             <div class="card border-0 shadow-sm rounded-4 vstack">
                 <div class="p-3 border-bottom d-flex justify-content-between align-items-center" onclick="toggleDetails('indirect_income')">
                     <span class="fw-bold"><i class="ti ti-circle-plus text-info me-2"></i>Indirect Incomes</span>
                     <i class="ti ti-chevron-down"></i>
                 </div>
                 <div id="indirect_income_list" class="bg-light-subtle d-none"></div>

                 <div class="p-3 border-bottom d-flex justify-content-between align-items-center" onclick="toggleDetails('indirect_expense')">
                     <span class="fw-bold"><i class="ti ti-circle-minus text-warning me-2"></i>Indirect Expenses</span>
                     <i class="ti ti-chevron-down"></i>
                 </div>
                 <div id="indirect_expense_list" class="bg-light-subtle d-none"></div>
             </div>
        </div>
    </div>
    
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    body { background-color: #f7f9fc !important; }
    .bg-white-20 { background: rgba(255, 255, 255, 0.2); }
    .rounded-bottom-5 { border-bottom-left-radius: 30px !important; border-bottom-right-radius: 30px !important; }
    .extra-small { font-size: 10px; }
    .bookingrange { font-size: 13px !important; font-weight: 500 !important; color: #333 !important; }
    .bg-light-subtle { background-color: #fefefe; }
    .detail-row { border-bottom: 1px solid #f0f0f0; transition: 0.2s; }
    .detail-row:active { background: #eee; }
</style>

<?php require view_path . "/global/footer.php"; ?>

<script>
    $(document).ready(function() {
        if ($('.bookingrange').length > 0) {
            $('.bookingrange').daterangepicker({
                ranges: {
                    'Today': [moment(), moment()],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                    'Fiscal Year': [moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1), moment()]
                },
                startDate: moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1),
                endDate: moment(),
                opens: 'center'
            });
        }
        loadProfitLoss();
    });

    function toggleDetails(id) {
        $('#' + id + '_list').toggleClass('d-none');
    }

    function loadProfitLoss() {
        const dateRange = $("#DURATION_DATE").val();
        const dates = splitting_the_date_range(dateRange);

        $.ajax({
            url: "/api/financial/get_profit_loss",
            type: "POST",
            data: { START_DATE: dates[0], END_DATE: dates[1] },
            headers: { 'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS == 1) {
                    renderPL(json.RS, json.METRICS);
                }
            }
        });
    }

    function renderPL(data, metrics) {
        // SUMMARY
        $('#card_revenue').text('₹ ' + formatCurrencySimple(metrics.TOTAL_REVENUE));
        $('#card_expense').text('₹ ' + formatCurrencySimple(metrics.TOTAL_EXPENSES));
        $('#card_net_profit').text('₹ ' + formatCurrencySimple(Math.abs(metrics.NET_PROFIT)));
        $('#gross_profit_val').text('GP: ₹ ' + formatCurrencySimple(metrics.GROSS_PROFIT));
        
        if(metrics.NET_PROFIT >= 0) {
             $('#net_card_container').css('background', 'linear-gradient(135deg, #4e73df 0%, #224abe 100%)');
             $('#card_net_profit').parent().find('.text-white-50').text('NET PROFIT');
        } else {
             $('#net_card_container').css('background', 'linear-gradient(135deg, #e74a3b 0%, #be2617 100%)');
             $('#card_net_profit').parent().find('.text-white-50').text('NET LOSS');
        }

        // LISTS
        renderList('direct_income', data.DirectIncome);
        renderList('direct_expense', data.DirectExpense);
        renderList('indirect_income', data.IndirectIncome);
        renderList('indirect_expense', data.IndirectExpense);
    }

    function renderList(id, list) {
        let html = '';
        list.forEach(item => {
            html += `
                <div class="p-3 detail-row d-flex justify-content-between align-items-center" onclick="window.location.href='/ledger/ledger_statement/${item.UUID}'">
                    <div class="text-truncate me-2">
                        <span class="small fw-bold text-dark">${item.LEDGER_NAME}</span>
                        <p class="extra-small text-muted mb-0">${item.CHILD_GROUP_NAME}</p>
                    </div>
                    <span class="fw-bold small">₹ ${formatCurrencySimple(item.VALUE)}</span>
                </div>`;
        });
        $('#' + id + '_list').html(html || '<div class="p-3 text-center text-muted extra-small">No records found</div>');
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
</script>
