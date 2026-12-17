<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
    <!-- Header -->
    <div class="bg-dark p-4 pb-5 rounded-bottom-5 shadow-sm text-center">
        <h4 class="text-white fw-bold mb-1">Opening B/S</h4>
        <p class="text-white-50 small mb-4">Baseline Financial Position</p>
        
        <div class="bg-white-10 rounded-pill p-2 d-inline-flex align-items-center px-4">
             <i class="ti ti-archive text-white me-2"></i>
             <span class="text-white small fw-bold">System Initialization View</span>
        </div>
    </div>

    <div class="container-fluid" style="margin-top: -30px;">
        <!-- Equity Metric -->
        <div class="card border-0 shadow rounded-4 overflow-hidden mb-4" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);">
            <div class="card-body p-3 text-white d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-white-50 extra-small fw-bold mb-1">INITIAL NET WORTH</div>
                    <h2 class="fw-bold mb-0 text-white" id="card_equity">₹ 0.00</h2>
                </div>
                <div class="bg-white-20 rounded-circle p-3">
                     <i class="ti ti-scale fs-24"></i>
                </div>
            </div>
        </div>

        <!-- Asset/Liability Summary -->
        <div class="row g-2 mb-4 text-center">
            <div class="col-6">
                <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-primary border-4">
                    <div class="card-body p-2">
                         <div class="text-primary extra-small fw-bold mb-1 uppercase">ASSETS</div>
                         <h6 class="fw-bold text-dark mb-0" id="stat_assets">₹ 0</h6>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-danger border-4">
                    <div class="card-body p-2">
                         <div class="text-danger extra-small fw-bold mb-1 uppercase">LIABILITIES</div>
                         <h6 class="fw-bold text-dark mb-0" id="stat_liabilities">₹ 0</h6>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Navigation -->
        <ul class="nav nav-pills nav-justified mb-3 bg-white p-1 rounded-pill shadow-sm" id="openingTab" role="tablist">
            <li class="nav-item">
                <button class="nav-link active rounded-pill fw-bold small" id="assets-tab" data-bs-toggle="tab" data-bs-target="#assets_panel" type="button">Assets</button>
            </li>
            <li class="nav-item">
                <button class="nav-link rounded-pill fw-bold small text-danger" id="liab-tab" data-bs-toggle="tab" data-bs-target="#liab_panel" type="button">Liabilities</button>
            </li>
        </ul>

        <div class="tab-content mb-5" id="openingTabContent">
            <div class="tab-pane fade show active" id="assets_panel" role="tabpanel">
                <div class="vstack gap-2" id="assets_list">
                     <div class="p-4 text-center text-muted">Syncing setup assets...</div>
                </div>
            </div>
            <div class="tab-pane fade" id="liab_panel" role="tabpanel">
                <div class="vstack gap-2" id="liabilities_list">
                     <div class="p-4 text-center text-muted">Analyzing starting sources...</div>
                </div>
            </div>
        </div>

    </div>
    
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    body { background-color: #f7f9fc !important; }
    .bg-white-10 { background: rgba(255, 255, 255, 0.1); }
    .bg-white-20 { background: rgba(255, 255, 255, 0.2); }
    .rounded-bottom-5 { border-bottom-left-radius: 30px !important; border-bottom-right-radius: 30px !important; }
    .extra-small { font-size: 10px; }
    .nav-pills .nav-link { color: #666; transition: 0.3s; }
    .nav-pills .nav-link.active { background-color: #4e73df; color: white !important; }
    .nav-pills .nav-link.active.text-danger { background-color: #e74a3b; }
    .info-card { transition: 0.2s; border-radius: 12px; }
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
        // Metrics
        $('#card_equity').text('₹ ' + formatCurrencySimple(metrics.TOTAL_ASSETS - (metrics.TOTAL_LIABILITIES - metrics.NET_PROFIT)));
        $('#stat_assets').text('₹ ' + formatCurrencySimple(metrics.TOTAL_ASSETS));
        $('#stat_liabilities').text('₹ ' + formatCurrencySimple(metrics.TOTAL_LIABILITIES));

        // Lists
        renderList('assets_list', data.Assets, 'primary');
        renderList('liabilities_list', data.Liabilities, 'danger');
    }

    function renderList(id, list, theme) {
        let html = '';
        if(list.length === 0) {
            html = `<div class="p-5 text-center text-muted small">No opening balances recorded</div>`;
        } else {
            list.forEach(item => {
                html += `
                    <div class="card info-card border-0 shadow-sm mb-2" onclick="window.location.href='/ledger/ledger_statement/${item.ID}'">
                        <div class="card-body p-3 d-flex justify-content-between align-items-center">
                            <div class="text-truncate">
                                <h6 class="mb-0 fw-bold text-dark text-truncate">${item.LEDGER_NAME}</h6>
                                <p class="extra-small text-muted mb-0">${item.CHILD_GROUP_NAME}</p>
                            </div>
                            <div class="text-end ps-3">
                                <span class="fw-bold text-${theme} small">₹ ${formatCurrencySimple(Math.abs(item.BALANCE))}</span>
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
