<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
    <!-- Header -->
    <div class="bg-primary p-4 pb-5 rounded-bottom-5 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="text-white fw-bold mb-0">Income & Exp.</h4>
            <div class="bg-white-20 rounded-circle p-2">
                 <i class="ti ti-report-analytics text-white fs-20"></i>
            </div>
        </div>
        
        <!-- Date Selector -->
        <div class="bg-white rounded-pill p-1 d-flex align-items-center shadow-lg mx-auto" style="max-width: 280px;">
            <div class="input-group input-group-sm border-0">
                <span class="input-group-text bg-transparent border-0"><i class="ti ti-calendar text-primary"></i></span>
                <input type="text" class="form-control border-0 bg-transparent bookingrange" id="DURATION_DATE" style="font-size: 12px;">
            </div>
            <button class="btn btn-primary rounded-pill px-3 py-2 btn-sm me-1" onclick="loadStatement()">
                <i class="ti ti-refresh"></i>
            </button>
        </div>
    </div>

    <div class="container-fluid" style="margin-top: -30px;">
        <!-- Net Performance Card -->
        <div class="card border-0 shadow rounded-4 overflow-hidden mb-4" id="net_card_container">
            <div class="card-body p-3 text-white d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-white-50 extra-small fw-bold mb-1 uppercase" id="perf_label">NET PERFORMANCE</div>
                    <h2 class="fw-bold mb-0 text-white" id="card_net_val">₹ 0.00</h2>
                </div>
                <div class="bg-white-20 rounded-circle p-3">
                     <i class="ti ti-building-bank fs-24"></i>
                </div>
            </div>
        </div>

        <!-- Metric Summary -->
        <div class="row g-2 mb-4 text-center">
            <div class="col-6">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-2">
                         <div class="text-success extra-small fw-bold mb-1">TOTAL INCOME</div>
                         <h6 class="fw-bold text-dark mb-0" id="stat_income">₹ 0</h6>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-2">
                         <div class="text-danger extra-small fw-bold mb-1">EXPENDITURE</div>
                         <h6 class="fw-bold text-dark mb-0" id="stat_expenditure">₹ 0</h6>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <ul class="nav nav-pills nav-justified mb-3 bg-white p-1 rounded-pill shadow-sm" id="statementTab" role="tablist">
            <li class="nav-item">
                <button class="nav-link active rounded-pill fw-bold small" id="income-tab" data-bs-toggle="tab" data-bs-target="#income_panel" type="button">Income</button>
            </li>
            <li class="nav-item">
                <button class="nav-link rounded-pill fw-bold small text-danger" id="exp-tab" data-bs-toggle="tab" data-bs-target="#exp_panel" type="button">Expenditure</button>
            </li>
        </ul>

        <div class="tab-content mb-5" id="statementTabContent">
            <!-- Income Panel -->
            <div class="tab-pane fade show active" id="income_panel" role="tabpanel">
                <div class="vstack gap-2" id="income_list">
                     <div class="p-4 text-center text-muted">Analyzing income...</div>
                </div>
            </div>
            <!-- Expenditure Panel -->
            <div class="tab-pane fade" id="exp_panel" role="tabpanel">
                <div class="vstack gap-2" id="exp_list">
                     <div class="p-4 text-center text-muted">Analyzing operational costs...</div>
                </div>
            </div>
        </div>

    </div>
    
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    body { background-color: #f7f9fc !important; }
    .bg-white-20 { background: rgba(255, 255, 255, 0.2); }
    .rounded-bottom-5 { border-bottom-left-radius: 30px !important; border-bottom-right-radius: 30px !important; }
    .bookingrange { font-size: 13px !important; font-weight: 500 !important; color: #333 !important; }
    .extra-small { font-size: 10px; }
    .nav-pills .nav-link { color: #666; transition: 0.3s; }
    .nav-pills .nav-link.active { background-color: #4e73df; color: white !important; }
    .nav-pills .nav-link.active.text-danger { background-color: #e74a3b; }
    .info-card { transition: 0.2s; border-left: 4px solid #eee; }
    .info-card:active { transform: scale(0.98); background: #f0f0f0; }
</style>

<?php require view_path . "/global/footer.php"; ?>

<script>
    $(document).ready(function() {
        if ($('.bookingrange').length > 0) {
            $('.bookingrange').daterangepicker({
                ranges: {
                    'Today': [moment(), moment()],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Fiscal Year': [moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1), moment()]
                },
                startDate: moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1),
                endDate: moment(),
                opens: 'center'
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
        // Summary
        $('#card_net_val').text('₹ ' + formatCurrencySimple(Math.abs(data.Surplus)));
        $('#stat_income').text('₹ ' + formatCurrencySimple(data.TotalIncome));
        $('#stat_expenditure').text('₹ ' + formatCurrencySimple(data.TotalExpenditure));

        if(data.Surplus >= 0) {
            $('#perf_label').text('SURPLUS (Profit)');
            $('#net_card_container').css('background', 'linear-gradient(135deg, #1cc88a 0%, #13855c 100%)');
        } else {
            $('#perf_label').text('DEFICIT (Loss)');
            $('#net_card_container').css('background', 'linear-gradient(135deg, #e74a3b 0%, #be2617 100%)');
        }

        // List Rendering
        renderList('income_list', data.Income, '#1cc88a');
        renderList('exp_list', data.Expenditure, '#e74a3b');
    }

    function renderList(id, list, color) {
        let html = '';
        if(list.length === 0) {
            html = '<div class="p-5 text-center text-muted small">No items recorded in this category</div>';
        } else {
            list.forEach(item => {
                html += `
                    <div class="card info-card border-0 shadow-sm rounded-4 mb-2" style="border-left-color: ${color} !important;" onclick="window.location.href='/ledger/ledger_statement/${item.ID}'">
                        <div class="card-body p-3 d-flex justify-content-between align-items-center">
                            <div class="text-truncate me-2">
                                <h6 class="mb-0 fw-bold text-dark text-truncate">${item.NAME}</h6>
                                <p class="extra-small text-muted mb-0">${item.GROUP}</p>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <span class="fw-bold text-dark small">₹ ${formatCurrencySimple(item.VALUE)}</span>
                            </div>
                        </div>
                    </div>`;
            });
        }
        $('#' + id).html(html);
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
</script>
