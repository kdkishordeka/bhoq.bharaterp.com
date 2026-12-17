<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
    <!-- Header -->
    <div class="bg-primary p-4 pb-5 rounded-bottom-5 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="text-white fw-bold mb-0">Cash / Bank Book</h4>
            <div class="bg-white-20 rounded-circle p-2">
                 <i class="ti ti-wallet text-white fs-20"></i>
            </div>
        </div>
        
        <!-- Account Selector -->
        <div class="mb-3">
            <select class="form-select border-0 rounded-pill shadow-lg py-2 px-3 fw-bold text-primary" id="LEDGER_ID" onchange="loadCashBook()">
                <option value="">Loading accounts...</option>
            </select>
        </div>

        <!-- Date Range -->
        <div class="bg-white rounded-pill p-1 d-flex align-items-center shadow-lg">
            <div class="input-group input-group-sm border-0">
                <span class="input-group-text bg-transparent border-0"><i class="ti ti-calendar text-primary"></i></span>
                <input type="text" class="form-control border-0 bg-transparent bookingrange" id="DURATION_DATE">
            </div>
            <button class="btn btn-primary rounded-pill px-3 py-2 btn-sm me-1" onclick="loadCashBook()">
                <i class="ti ti-refresh"></i>
            </button>
        </div>
    </div>

    <div class="container-fluid" style="margin-top: -30px;">
        <!-- Metrics (Horizontal Scrollable) -->
        <div class="d-flex overflow-auto pb-3 gap-2 no-scrollbar">
             <div class="card border-0 shadow-sm rounded-4 flex-shrink-0" style="min-width: 140px; background: #4e73df;">
                <div class="card-body p-3">
                    <p class="text-white-50 small fw-bold mb-1">OPENING</p>
                    <h6 class="text-white fw-bold mb-0" id="opening_bal_card">₹ 0.00</h6>
                </div>
            </div>
            <div class="card border-0 shadow-sm rounded-4 flex-shrink-0" style="min-width: 140px; background: #1cc88a;">
                <div class="card-body p-3">
                    <p class="text-white-50 small fw-bold mb-1">RECEIPTS (+)</p>
                    <h6 class="text-white fw-bold mb-0" id="receipts_card">₹ 0.00</h6>
                </div>
            </div>
             <div class="card border-0 shadow-sm rounded-4 flex-shrink-0" style="min-width: 140px; background: #e74a3b;">
                <div class="card-body p-3">
                    <p class="text-white-50 small fw-bold mb-1">PAYMENTS (-)</p>
                    <h6 class="text-white fw-bold mb-0" id="payments_card">₹ 0.00</h6>
                </div>
            </div>
             <div class="card border-0 shadow-sm rounded-4 flex-shrink-0" style="min-width: 140px; background: #36b9cc;">
                <div class="card-body p-3">
                    <p class="text-white-50 small fw-bold mb-1">CLOSING</p>
                    <h6 class="text-white fw-bold mb-0" id="closing_bal_card">₹ 0.00</h6>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3 mt-2 px-1">
            <h6 class="fw-bold mb-0 text-dark">Recent Transactions</h6>
            <div class="bg-white rounded-pill px-2 py-1 shadow-sm border small d-flex align-items-center">
                 <i class="ti ti-search text-muted me-1"></i>
                 <input type="text" class="border-0 bg-transparent" placeholder="Search..." id="mobile_search" style="font-size: 11px; width: 60px;">
            </div>
        </div>

        <!-- Transaction List -->
        <div id="transaction_list" class="vstack gap-3 mb-5">
             <div class="p-5 text-center text-muted">Select an account to start</div>
        </div>
    </div>
    
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    body { background-color: #f7f9fc !important; }
    .bg-white-20 { background: rgba(255, 255, 255, 0.2); }
    .rounded-bottom-5 { border-bottom-left-radius: 30px !important; border-bottom-right-radius: 30px !important; }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .txn-card { border: none; transition: 0.2s; }
    .txn-card:active { background: #f0f0f0; transform: scale(0.98); }
    .bookingrange { font-size: 12px !important; font-weight: 600 !important; color: #333 !important; }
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
                startDate: moment().startOf('month'),
                endDate: moment(),
                opens: 'center'
            });
        }
        loadLedgers();

        $("#mobile_search").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $(".txn-card").filter(function() { $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1) });
        });
    });

    function loadLedgers() {
        $.ajax({
            url: "/api/financial/get_cash_bank_ledgers",
            type: "POST",
            headers: { 'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB' },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS == 1) {
                    let html = '<option value="">-- Select Cash/Bank --</option>';
                    json.RS.forEach(l => {
                        html += `<option value="${l.ID}">${l.LEDGER_NAME}</option>`;
                    });
                    $('#LEDGER_ID').html(html);
                }
            }
        });
    }

    function loadCashBook() {
        const lid = $('#LEDGER_ID').val();
        if(!lid) return;

        const dateRange = $("#DURATION_DATE").val();
        const dates = splitting_the_date_range(dateRange);

        $.ajax({
            url: "/api/financial/get_cash_book",
            type: "POST",
            data: { LEDGER_ID: lid, START_DATE: dates[0], END_DATE: dates[1] },
            headers: { 'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS == 1) {
                    renderCashBook(json);
                }
            }
        });
    }

    function renderCashBook(json) {
        let html = '';
        let runningBal = json.OPENING_BALANCE;

        if (json.RS.length === 0) {
            html = '<div class="p-5 text-center text-muted small">No transactions found for this period</div>';
        } else {
            json.RS.forEach(row => {
                const dr = parseFloat(row.DEBIT);
                const cr = parseFloat(row.CREDIT);
                runningBal += (dr - cr);
                const date = moment(parseInt(row.LONGDATE)).format('DD MMM');
                const isReceipt = dr > 0;

                html += `
                    <div class="card txn-card rounded-4 shadow-sm" onclick="window.location.href='/voucher/view?id=${row.MODULE_ID}'">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle p-2 me-3 ${isReceipt ? 'bg-success-transparent text-success' : 'bg-danger-transparent text-danger'}" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                                        <i class="ti ti-${isReceipt ? 'arrow-down-left' : 'arrow-up-right'} fs-18"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-bold text-dark text-truncate" style="max-width: 150px;">${row.PARTICULARS}</h6>
                                        <p class="text-muted small mb-0">${date} • ${row.VCH_TYPE} #${row.VCH_NO}</p>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <h6 class="mb-0 fw-bold ${isReceipt ? 'text-success' : 'text-danger'}">${isReceipt ? '+ ' : '- '} ₹ ${formatCurrencySimple(Math.max(dr, cr))}</h6>
                                    <p class="text-muted extra-small mb-0" style="font-size: 10px;">Bal: ₹ ${formatCurrencySimple(runningBal)}</p>
                                </div>
                            </div>
                        </div>
                    </div>`;
            });
        }

        $('#transaction_list').html(html);

        // Update Cards
        $('#opening_bal_card').text('₹ ' + formatCurrencySimple(json.OPENING_BALANCE));
        $('#receipts_card').text('₹ ' + formatCurrencySimple(json.SUMMARY.TOTAL_RECEIPTS));
        $('#payments_card').text('₹ ' + formatCurrencySimple(json.SUMMARY.TOTAL_PAYMENTS));
        $('#closing_bal_card').text('₹ ' + formatCurrencySimple(json.SUMMARY.CLOSING_BALANCE));
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
</script>
