<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
    <!-- Header -->
    <div class="bg-primary p-4 pb-5 rounded-bottom-5 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="text-white fw-bold mb-0">Trading Account</h4>
            <div class="bg-white-20 rounded-circle p-2">
                 <i class="ti ti-chart-bar text-white fs-20"></i>
            </div>
        </div>
        
        <p class="text-white-50 small mb-4">Analyze your core business performance</p>
        
        <!-- Date Selector -->
        <div class="bg-white rounded-pill p-1 d-flex align-items-center shadow-lg">
            <div class="input-group input-group-sm border-0">
                <span class="input-group-text bg-transparent border-0"><i class="ti ti-calendar text-primary"></i></span>
                <input type="text" class="form-control border-0 bg-transparent bookingrange" id="DURATION_DATE">
            </div>
            <button class="btn btn-primary rounded-pill px-3 py-2 btn-sm me-1" onclick="loadTradingAccount()">
                <i class="ti ti-filter"></i>
            </button>
        </div>
    </div>

    <div class="container-fluid" style="margin-top: -30px;">
        <!-- Summary Dashboard (Scrollable horizontally or Stacked) -->
        <div class="row g-2 mb-4">
            <div class="col-6">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                    <div class="card-body p-3">
                        <div class="text-muted small fw-bold mb-1">REVENUE</div>
                        <h5 class="fw-bold mb-0 text-primary" id="revenue_card">₹ 0.00</h5>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                    <div class="card-body p-3">
                        <div class="text-muted small fw-bold mb-1">DIRECT COST</div>
                        <h5 class="fw-bold mb-0 text-danger" id="cost_card">₹ 0.00</h5>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card border-0 shadow rounded-4 overflow-hidden" id="gp_card_container" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);">
                    <div class="card-body p-3 text-white d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 small fw-bold mb-1">GROSS PROFIT</div>
                            <h3 class="fw-bold mb-0 text-white" id="gp_card_val">₹ 0.00</h3>
                        </div>
                        <div class="bg-white-20 rounded-circle p-3">
                             <i class="ti ti-trophy fs-24"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Details List -->
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center px-1 mb-2">
                <h6 class="fw-bold text-dark mb-0">Direct Incomes (+)</h6>
                <span class="badge bg-success-transparent rounded-pill" id="count_inc">0 ledgers</span>
            </div>
            <div id="income_list" class="vstack gap-2">
                <!-- Data here -->
            </div>
        </div>

        <div class="mb-5">
            <div class="d-flex justify-content-between align-items-center px-1 mb-2">
                <h6 class="fw-bold text-dark mb-0">Direct Expenses (-)</h6>
                <span class="badge bg-danger-transparent rounded-pill" id="count_exp">0 ledgers</span>
            </div>
            <div id="expense_list" class="vstack gap-2">
                <!-- Data here -->
            </div>
        </div>
    </div>
    
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    body { background-color: #f7f9fc !important; }
    .bg-white-20 { background: rgba(255, 255, 255, 0.2); }
    .rounded-bottom-5 { border-bottom-left-radius: 30px !important; border-bottom-right-radius: 30px !important; }
    .ledger-card { background: #fff; transition: transform 0.2s; border: none; }
    .ledger-card:active { transform: scale(0.97); background: #f0f0f0; }
    .bookingrange { font-size: 13px !important; font-weight: 500 !important; color: #333 !important; }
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
                    'This Fiscal Year': [moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1), moment()]
                },
                startDate: moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1),
                endDate: moment(),
                opens: 'center'
            });
        }
        loadTradingAccount();
    });

    function loadTradingAccount() {
        const dateRange = $("#DURATION_DATE").val();
        const dates = splitting_the_date_range(dateRange);

        $.ajax({
            url: "/api/financial/get_trading_account",
            type: "POST",
            data: { START_DATE: dates[0], END_DATE: dates[1] },
            headers: { 'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS == 1) {
                    renderTradingAccount(json.RS, json.GROSS_PROFIT);
                }
            }
        });
    }

    function renderTradingAccount(data, gp) {
        // SUMMARY
        $('#revenue_card').text('₹ ' + formatCurrencySimple(data.Totals.Cr));
        $('#cost_card').text('₹ ' + formatCurrencySimple(data.Totals.Dr));
        $('#gp_card_val').text('₹ ' + formatCurrencySimple(Math.abs(gp)));
        
        if(gp >= 0) {
            $('#gp_card_container').css('background', 'linear-gradient(135deg, #1cc88a 0%, #13855c 100%)');
            $('#gp_card_val').parent().find('.text-white-50').text('GROSS PROFIT');
        } else {
            $('#gp_card_container').css('background', 'linear-gradient(135deg, #e74a3b 0%, #be2617 100%)');
            $('#gp_card_val').parent().find('.text-white-50').text('GROSS LOSS (Overdraft)');
        }

        // INCOME LIST
        let incHtml = '';
        // Opening Stock technically on Dr side, but let's show Closing stock on Cr side or separately?
        // Traditional Trading Account: Dr (Opening + Purchases + Direct Exp) | Cr (Sales + Direct Inc + Closing Stock)
        
        // Add Closing Stock to Income list for vertical representation
        if(data["Closing Stock"] > 0) {
            incHtml += createMobileRow("Closing Stock", data["Closing Stock"], "Stock in Hand", "bg-info");
        }

        data["Direct Incomes"].forEach(row => {
            incHtml += createMobileRow(row.LEDGER_NAME, row.VALUE, row.CHILD_GROUP_NAME, "bg-success", row.UUID);
        });
        $('#income_list').html(incHtml || '<div class="p-3 text-center text-muted small">No direct income recorded</div>');
        $('#count_inc').text((data["Direct Incomes"].length + (data["Closing Stock"] > 0 ? 1 : 0)) + ' items');

        // EXPENSE LIST
        let expHtml = '';
        if(data["Opening Stock"] > 0) {
            expHtml += createMobileRow("Opening Stock", data["Opening Stock"], "Stock at Start", "bg-secondary");
        }

        data["Direct Expenses"].forEach(row => {
            expHtml += createMobileRow(row.LEDGER_NAME, row.VALUE, row.CHILD_GROUP_NAME, "bg-danger", row.UUID);
        });
        $('#expense_list').html(expHtml || '<div class="p-3 text-center text-muted small">No direct expenses recorded</div>');
        $('#count_exp').text((data["Direct Expenses"].length + (data["Opening Stock"] > 0 ? 1 : 0)) + ' items');
    }

    function createMobileRow(name, val, group, colorClass, uuid = null) {
        const clickUrl = uuid ? `onclick="window.location.href='/ledger/ledger_statement/${uuid}'"` : '';
        return `
            <div class="card ledger-card rounded-4 shadow-sm" ${clickUrl}>
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <div class="${colorClass} text-white rounded-circle p-2 me-3" style="width: 38px; height: 38px; display: flex; align-items: center; justify-content: center;">
                                <i class="ti ti-receipt fs-16"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark">${name}</h6>
                                <p class="text-muted small mb-0">${group}</p>
                            </div>
                        </div>
                        <div class="text-end">
                            <h6 class="mb-0 fw-bold">₹ ${formatCurrencySimple(val)}</h6>
                        </div>
                    </div>
                </div>
            </div>`;
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
</script>
