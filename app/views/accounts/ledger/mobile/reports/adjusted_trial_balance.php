<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
    <!-- Header -->
    <div class="bg-primary p-4 pb-5 rounded-bottom-5 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="text-white fw-bold mb-0">Adjusted T.B.</h4>
            <div class="bg-white-20 rounded-circle p-2">
                 <i class="ti ti-adjustments-alt text-white fs-20"></i>
            </div>
        </div>
        
        <!-- Date Selector -->
        <div class="bg-white rounded-pill p-1 d-flex align-items-center shadow-lg mx-auto" style="max-width: 280px;">
            <div class="input-group input-group-sm border-0">
                <span class="input-group-text bg-transparent border-0"><i class="ti ti-calendar text-primary"></i></span>
                <input type="text" class="form-control border-0 bg-transparent bookingrange" id="DURATION_DATE" style="font-size: 12px;">
            </div>
            <button class="btn btn-primary rounded-pill px-3 py-2 btn-sm me-1" onclick="loadAdjustedTB()">
                <i class="ti ti-refresh"></i>
            </button>
        </div>
    </div>

    <div class="container-fluid" style="margin-top: -30px;">
        <!-- Card Performance Summary -->
        <div class="card border-0 shadow rounded-4 overflow-hidden mb-4" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);">
            <div class="card-body p-3 text-white">
                <div class="row align-items-center">
                    <div class="col-8">
                        <div class="text-white-50 extra-small fw-bold mb-1 uppercase">TOTAL ADJUSTED (DR)</div>
                        <h3 class="fw-bold mb-0 text-white" id="summary_total">₹ 0.00</h3>
                    </div>
                    <div class="col-4 text-end">
                        <div class="bg-white-20 rounded-circle p-3 d-inline-block">
                             <i class="ti ti-checks fs-24"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Metric Grid -->
        <div class="row g-2 mb-4">
            <div class="col-6">
                <div class="card border-0 shadow-sm rounded-4 text-center p-2">
                    <span class="text-muted extra-small uppercase">Unadjusted</span>
                    <h6 class="mb-0 fw-bold" id="stat_unadj">₹ 0</h6>
                </div>
            </div>
            <div class="col-6">
                <div class="card border-0 shadow-sm rounded-4 text-center p-2">
                    <span class="text-primary extra-small uppercase">Adjustments</span>
                    <h6 class="mb-0 fw-bold" id="stat_adj">₹ 0</h6>
                </div>
            </div>
        </div>

        <!-- Ledger Cards -->
        <div class="vstack gap-2" id="tb_list">
             <div class="p-5 text-center text-muted">Analyzing adjustments...</div>
        </div>
    </div>
    
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    body { background-color: #f8fafc !important; }
    .bg-white-20 { background: rgba(255, 255, 255, 0.2); }
    .rounded-bottom-5 { border-bottom-left-radius: 30px !important; border-bottom-right-radius: 30px !important; }
    .extra-small { font-size: 10px; }
    .bookingrange { font-size: 13px !important; font-weight: 500 !important; color: #333 !important; }
    .ledger-card { transition: 0.2s; }
    .ledger-card:active { transform: scale(0.98); background: #f1f5f9; }
    .val-chip { font-size: 11px; padding: 2px 8px; border-radius: 6px; }
</style>

<?php require view_path . "/global/footer.php"; ?>

<script>
    $(document).ready(function() {
        if ($('.bookingrange').length > 0) {
            $('.bookingrange').daterangepicker({
                ranges: { 'This Month': [moment().startOf('month'), moment().endOf('month')], 'Fiscal Year': [moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1), moment()] },
                startDate: moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1),
                endDate: moment(),
                opens: 'center'
            });
        }
        loadAdjustedTB();
    });

    function loadAdjustedTB() {
        const dateRange = $("#DURATION_DATE").val();
        const dates = splitting_the_date_range(dateRange);

        $.ajax({
            url: "/api/ledger/get_adjusted_trial_balance",
            type: "POST",
            data: { START_DATE: dates[0], END_DATE: dates[1] },
            headers: { 'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS == 1) {
                    renderTB(json.RS);
                }
            }
        });
    }

    function renderTB(rows) {
        let html = '';
        let sums = { ud: 0, ad: 0, fd: 0 };

        if(rows.length === 0) {
            html = '<div class="p-5 text-center text-muted small">No adjustments found</div>';
        } else {
            rows.forEach(r => {
                let unadj = r.UNADJ_DR - r.UNADJ_CR;
                let adj = r.ADJ_DR - r.ADJ_CR;
                let final = r.FINAL_DR - r.FINAL_CR;

                html += `
                <div class="card ledger-card border-0 shadow-sm rounded-4 mb-2 overflow-hidden" onclick="window.location.href='/ledger/ledger_statement/${r.ID}'">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="text-truncate" style="max-width: 65%;">
                                <h6 class="mb-0 fw-bold text-dark text-truncate">${r.NAME}</h6>
                                <p class="extra-small text-muted mb-0">${r.GROUP}</p>
                            </div>
                            <div class="text-end ps-2">
                                <span class="fw-bold text-dark">₹ ${formatCur(Math.abs(final))}</span>
                                <span class="extra-small text-muted ms-1">${final >= 0 ? 'Dr' : 'Cr'}</span>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <div class="val-chip bg-light flex-grow-1">
                                <span class="text-muted extra-small d-block">Unadj:</span>
                                <span class="fw-bold">₹ ${formatCur(Math.abs(unadj))}</span>
                            </div>
                            <div class="val-chip bg-primary-subtle flex-grow-1">
                                <span class="text-primary extra-small d-block">Adjust:</span>
                                <span class="fw-bold text-primary">₹ ${formatCur(Math.abs(adj))}</span>
                            </div>
                        </div>
                    </div>
                </div>`;
                
                sums.ud += Math.abs(unadj);
                sums.ad += Math.abs(adj);
                sums.fd += r.FINAL_DR; // Final total for summary
            });
        }

        $('#tb_list').html(html);
        $('#summary_total').text('₹ ' + formatCur(sums.fd));
        $('#stat_unadj').text('₹ ' + formatCur(sums.ud));
        $('#stat_adj').text('₹ ' + formatCur(sums.ad));
    }

    function formatCur(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }
</script>
