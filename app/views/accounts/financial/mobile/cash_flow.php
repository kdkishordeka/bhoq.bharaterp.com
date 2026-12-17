<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
    <!-- Header -->
    <div class="bg-primary p-4 pb-5 rounded-bottom-5 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="text-white fw-bold mb-0">Cash Flow</h4>
            <div class="bg-white-20 rounded-circle p-2">
                 <i class="ti ti-chart-line text-white fs-20"></i>
            </div>
        </div>
        
        <p class="text-white-50 small mb-4">Indirect method Analysis</p>
        
        <!-- Date Selector -->
        <div class="bg-white rounded-pill p-1 d-flex align-items-center shadow-lg mx-auto" style="max-width: 280px;">
            <div class="input-group input-group-sm border-0">
                <span class="input-group-text bg-transparent border-0"><i class="ti ti-calendar text-primary"></i></span>
                <input type="text" class="form-control border-0 bg-transparent bookingrange" id="DURATION_DATE" style="font-size: 12px;">
            </div>
            <button class="btn btn-primary rounded-pill px-3 py-2 btn-sm me-1" onclick="loadCashFlow()">
                <i class="ti ti-refresh"></i>
            </button>
        </div>
    </div>

    <div class="container-fluid" style="margin-top: -30px;">
        <!-- NET CHANGE CARD -->
        <div class="card border-0 shadow rounded-4 overflow-hidden mb-4" id="net_card_container" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);">
            <div class="card-body p-3 text-white d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-white-50 small fw-bold mb-1">NET CASH FLOW</div>
                    <h2 class="fw-bold mb-0 text-white" id="card_net_increase">₹ 0.00</h2>
                </div>
                <div class="bg-white-20 rounded-circle p-3">
                     <i class="ti ti-rocket fs-24"></i>
                </div>
            </div>
        </div>

        <!-- Activity Sections (Accordion-like or List) -->
        <div class="vstack gap-3 mb-5">
            <!-- Operating -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-primary text-white border-0 py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold"><i class="ti ti-manual-gear me-2"></i>Operating Activities</h6>
                        <span class="badge bg-white-20" id="total_operating">₹ 0.00</span>
                    </div>
                </div>
                <div class="card-body p-0">
                     <div class="list-group list-group-flush rounded-0" id="operating_list">
                         <div class="p-4 text-center text-muted small">Loading...</div>
                     </div>
                </div>
            </div>

            <!-- Investing -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-warning text-dark border-0 py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold"><i class="ti ti-building me-2"></i>Investing Activities</h6>
                        <span class="badge bg-white-20" id="total_investing">₹ 0.00</span>
                    </div>
                </div>
                <div class="card-body p-0">
                     <div class="list-group list-group-flush rounded-0" id="investing_list">
                         <div class="p-4 text-center text-muted small">No data</div>
                     </div>
                </div>
            </div>

            <!-- Financing -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-info text-white border-0 py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold"><i class="ti ti-coin me-2"></i>Financing Activities</h6>
                        <span class="badge bg-white-20" id="total_financing">₹ 0.00</span>
                    </div>
                </div>
                <div class="card-body p-0">
                     <div class="list-group list-group-flush rounded-0" id="financing_list">
                         <div class="p-4 text-center text-muted small">No data</div>
                     </div>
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
    .list-group-item { border-left: none; border-right: none; }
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
                endDate: moment(),
                opens: 'center'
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
                    renderCashFlow(json.RS);
                }
            }
        });
    }

    function renderCashFlow(data) {
        // SUMMARY
        $('#card_net_increase').text('₹ ' + formatCurrencySimple(data.NetIncrease));
        if(data.NetIncrease >= 0) {
            $('#net_card_container').css('background', 'linear-gradient(135deg, #1cc88a 0%, #13855c 100%)');
        } else {
            $('#net_card_container').css('background', 'linear-gradient(135deg, #e74a3b 0%, #be2617 100%)');
        }

        $('#total_operating').text('₹ ' + formatCurrencySimple(data.Operating.Total));
        $('#total_investing').text('₹ ' + formatCurrencySimple(data.Investing.Total));
        $('#total_financing').text('₹ ' + formatCurrencySimple(data.Financing.Total));

        // OPERATING LIST
        let opHtml = `<div class="list-group-item d-flex justify-content-between align-items-center py-3">
            <span class="text-dark fw-bold">Net Profit before Tax</span>
            <span class="fw-bold fs-6">₹ ${formatCurrencySimple(data.Operating.NetProfit)}</span>
        </div>`;
        
        data.Operating.Inflows.forEach(item => {
            opHtml += createMobileRow(item.NAME, item.AMOUNT, true);
        });
        data.Operating.Outflows.forEach(item => {
            opHtml += createMobileRow(item.NAME, item.AMOUNT, false);
        });
        data.Operating.Adjustments.forEach(item => {
             opHtml += createMobileRow(item.NAME, item.AMOUNT, true, true);
        });
        $('#operating_list').html(opHtml);

        // INVESTING LIST
        let invHtml = '';
        data.Investing.Inflows.forEach(item => {
            invHtml += createMobileRow(item.NAME, item.AMOUNT, true);
        });
        data.Investing.Outflows.forEach(item => {
            invHtml += createMobileRow(item.NAME, item.AMOUNT, false);
        });
        $('#investing_list').html(invHtml || '<div class="p-4 text-center text-muted small">No transactions</div>');

        // FINANCING LIST
        let finHtml = '';
        data.Financing.Inflows.forEach(item => {
            finHtml += createMobileRow(item.NAME, item.AMOUNT, true);
        });
        data.Financing.Outflows.forEach(item => {
            finHtml += createMobileRow(item.NAME, item.AMOUNT, false);
        });
        $('#financing_list').html(finHtml || '<div class="p-4 text-center text-muted small">No transactions</div>');
    }

    function createMobileRow(name, val, isPlus, isAdj = false) {
        const color = isPlus ? 'text-success' : 'text-danger';
        const sign = isPlus ? '+' : '-';
        return `
            <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                <div class="text-truncate me-2">
                    <h6 class="mb-0 fw-medium text-dark ${isAdj ? 'fst-italic' : ''}">${name}</h6>
                </div>
                <div class="text-end flex-shrink-0">
                    <span class="fw-bold ${color}">${sign} ₹ ${formatCurrencySimple(Math.abs(val))}</span>
                </div>
            </div>`;
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
</script>
