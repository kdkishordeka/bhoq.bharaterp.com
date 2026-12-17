<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
    <!-- Header -->
    <div class="bg-primary p-4 pb-5 rounded-bottom-5 shadow-sm text-center">
        <h4 class="text-white fw-bold mb-1">Balance Sheet</h4>
        <p class="text-white-50 small mb-4">Financial position as of date</p>
        
        <!-- Date Selector -->
        <div class="bg-white rounded-pill p-1 d-flex align-items-center shadow-lg mx-auto" style="max-width: 280px;">
            <div class="input-group input-group-sm border-0">
                <span class="input-group-text bg-transparent border-0"><i class="ti ti-calendar text-primary"></i></span>
                <input type="date" class="form-control border-0 bg-transparent fw-bold" id="AS_OF_DATE" value="<?= date('Y-m-d') ?>" style="font-size: 13px;">
            </div>
            <button class="btn btn-primary rounded-pill px-3 py-2 btn-sm me-1" onclick="loadBalanceSheet()">
                <i class="ti ti-refresh"></i>
            </button>
        </div>
    </div>

    <div class="container-fluid" style="margin-top: -30px;">
        <!-- Summary Cards -->
        <div class="row g-2 mb-4">
            <div class="col-6">
                <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                    <div class="card-body p-3 text-center">
                        <div class="text-muted extra-small fw-bold mb-1" style="font-size: 10px;">TOTAL ASSETS</div>
                        <h6 class="fw-bold mb-0 text-primary" id="card_assets">₹ 0.00</h6>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                    <div class="card-body p-3 text-center">
                        <div class="text-muted extra-small fw-bold mb-1" style="font-size: 10px;">TOTAL LIABILITIES</div>
                        <h6 class="fw-bold mb-0 text-danger" id="card_liabilities">₹ 0.00</h6>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-body p-3 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted extra-small fw-bold mb-1" style="font-size: 10px;">NET WORTH (EQUITY)</div>
                            <h4 class="fw-bold mb-0 text-success" id="card_equity">₹ 0.00</h4>
                        </div>
                        <div class="bg-success-transparent rounded-pill px-3 py-1 small fw-bold text-success animate-pulse" id="ratio_indicator">Ratio: 1.0</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs Navigation (iOS Style) -->
        <div class="bg-light p-1 rounded-pill d-flex mb-4 shadow-sm border">
            <button class="btn btn-white rounded-pill flex-fill fw-bold py-2 tab-btn active" id="tab_liabilities" onclick="switchTab('liabilities')">Liabilities</button>
            <button class="btn btn-transparent rounded-pill flex-fill fw-bold py-2 tab-btn text-muted" id="tab_assets" onclick="switchTab('assets')">Assets</button>
        </div>

        <!-- Lists -->
        <div id="bs_content" class="vstack gap-2 mb-5">
             <!-- Data Injected -->
        </div>

    </div>
    
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    body { background-color: #f7f9fc !important; }
    .rounded-bottom-5 { border-bottom-left-radius: 30px !important; border-bottom-right-radius: 30px !important; }
    .tab-btn.active { background: #fff !important; color: var(--bs-primary) !important; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    .extra-small { font-size: 11px; }
    .bs-card { transition: 0.2s; border: none; }
    .bs-card:active { background: #f0f0f0; }
    
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }
    .animate-pulse { animation: pulse 2s infinite; }
</style>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let lastData = null;
    let currentTab = 'liabilities';

    $(document).ready(function() {
        loadBalanceSheet();
    });

    function loadBalanceSheet() {
        $.ajax({
            url: "/api/financial/get_balance_sheet",
            type: "POST",
            data: { END_DATE: $('#AS_OF_DATE').val() },
            headers: { 'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS == 1) {
                    lastData = json;
                    renderBS();
                }
            }
        });
    }

    function switchTab(tab) {
        currentTab = tab;
        $('.tab-btn').removeClass('active text-muted').addClass('text-muted');
        $('#tab_' + tab).addClass('active').removeClass('text-muted');
        renderBSList();
    }

    function renderBS() {
        if(!lastData) return;
        const metrics = lastData.METRICS;
        
        $('#card_assets').text('₹ ' + formatCurrencySimple(metrics.TOTAL_ASSETS));
        $('#card_liabilities').text('₹ ' + formatCurrencySimple(metrics.TOTAL_LIABILITIES));
        $('#card_equity').text('₹ ' + formatCurrencySimple(metrics.TOTAL_ASSETS - (metrics.TOTAL_LIABILITIES - metrics.NET_PROFIT)));

        if(metrics.TOTAL_LIABILITIES > 0) {
            $('#ratio_indicator').text('Ratio: ' + (metrics.TOTAL_ASSETS / metrics.TOTAL_LIABILITIES).toFixed(2));
        }

        renderBSList();
    }

    function renderBSList() {
        if(!lastData) return;
        let html = '';
        const list = currentTab === 'assets' ? lastData.RS.Assets : lastData.RS.Liabilities;

        if(currentTab === 'liabilities') {
             // Add P&L row for liabilities
             html += createBSRow("Retained Earnings (P&L)", lastData.METRICS.NET_PROFIT, "Accumulated Profit", "bg-success");
        }

        list.forEach(row => {
            html += createBSRow(row.LEDGER_NAME, Math.abs(row.BALANCE), row.CHILD_GROUP_NAME, currentTab === 'assets' ? "bg-primary" : "bg-danger", row.UUID);
        });

        $('#bs_content').html(html || '<div class="p-5 text-center text-muted">No accounts found</div>');
    }

    function createBSRow(name, val, group, colorClass, uuid = null) {
        const click = uuid ? `onclick="window.location.href='/ledger/ledger_statement/${uuid}'"` : '';
        return `
            <div class="card bs-card rounded-4 shadow-sm" ${click}>
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <div class="${colorClass} text-white rounded-4 p-2 me-3" style="width: 38px; height: 38px; display: flex; align-items: center; justify-content: center;">
                                <i class="ti ti-layers-intersect fs-16"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark text-truncate" style="max-width: 150px;">${name}</h6>
                                <p class="text-muted extra-small mb-0">${group}</p>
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
