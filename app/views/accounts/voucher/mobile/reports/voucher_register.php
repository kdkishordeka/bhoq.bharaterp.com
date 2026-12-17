<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
    <!-- Header -->
    <div class="bg-primary p-4 pb-5 rounded-bottom-5 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="text-white fw-bold mb-0">Voucher Register</h4>
            <div class="bg-white-20 rounded-circle p-2">
                 <i class="ti ti-history text-white fs-20"></i>
            </div>
        </div>
        
        <!-- Voucher Type Selector -->
        <div class="mb-3">
            <select class="form-select border-0 rounded-pill shadow-lg py-2 px-3 fw-bold text-primary" id="VCH_TYPE" onchange="loadRegister()">
                <option value="ALL">All Vouchers</option>
                <option value="SALES">Sales Register</option>
                <option value="PURCHASE">Purchase Register</option>
                <option value="PAYMENT">Payment Register</option>
                <option value="RECEIPT">Receipt Register</option>
                <option value="JOURNAL">Journal Register</option>
                <option value="CONTRA">Contra Register</option>
                <option value="CREDIT NOTE">Credit Note</option>
                <option value="DEBIT NOTE">Debit Note</option>
            </select>
        </div>

        <!-- Date Range -->
        <div class="bg-white rounded-pill p-1 d-flex align-items-center shadow-lg mx-auto" style="max-width: 320px;">
            <div class="input-group input-group-sm border-0">
                <span class="input-group-text bg-transparent border-0"><i class="ti ti-calendar text-primary"></i></span>
                <input type="text" class="form-control border-0 bg-transparent bookingrange" id="DURATION_DATE" style="font-size: 11px;">
            </div>
            <button class="btn btn-primary rounded-pill px-3 py-2 btn-sm me-1" onclick="loadRegister()">
                <i class="ti ti-filter"></i>
            </button>
        </div>
    </div>

    <div class="container-fluid" style="margin-top: -30px;">
        <!-- Metrics -->
        <div class="row g-2 mb-4">
            <div class="col-4">
                <div class="card border-0 shadow-sm rounded-4 h-100 p-2 text-center bg-white">
                    <p class="text-muted extra-small fw-bold mb-1">TOTAL</p>
                    <h6 class="fw-bold mb-0 text-primary" id="total_count">0</h6>
                </div>
            </div>
            <div class="col-8">
                <div class="card border-0 shadow-sm rounded-4 h-100 p-2 bg-white">
                    <div class="d-flex justify-content-between">
                         <div class="text-start">
                             <p class="text-muted extra-small fw-bold mb-1">AGGREGATE VALUE</p>
                             <h6 class="fw-bold mb-0 text-success" id="total_amount">₹ 0.00</h6>
                         </div>
                         <div class="bg-light rounded-circle p-2">
                             <i class="ti ti-report-money text-primary"></i>
                         </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3 px-1">
            <h6 class="fw-bold mb-0 text-dark">Voucher Entries</h6>
            <span class="badge bg-light text-muted rounded-pill border" id="vch_type_label">ALL</span>
        </div>

        <!-- Search -->
        <div class="mb-3 px-1">
             <div class="input-group bg-white rounded-pill shadow-sm border p-1">
                 <span class="input-group-text bg-transparent border-0"><i class="ti ti-search text-muted"></i></span>
                 <input type="text" class="form-control border-0 bg-transparent" placeholder="Search by name or number..." id="mobile_search" style="font-size: 13px;">
             </div>
        </div>

        <!-- Ledger List -->
        <div id="register_list" class="vstack gap-3 mb-5">
             <div class="p-5 text-center text-muted">Awaiting parameters...</div>
        </div>

    </div>
    
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    body { background-color: #f7f9fc !important; }
    .bg-white-20 { background: rgba(255, 255, 255, 0.2); }
    .rounded-bottom-5 { border-bottom-left-radius: 30px !important; border-bottom-right-radius: 30px !important; }
    .extra-small { font-size: 10px; }
    .bookingrange { font-size: 12px !important; font-weight: 600 !important; color: #333 !important; }
    .vch-card { border: none; transition: 0.2s; position: relative; overflow: hidden; }
    .vch-card:active { transform: scale(0.98); background: #f0f0f0; }
    .vch-type-indicator { position: absolute; left: 0; top: 0; bottom: 0; width: 4px; }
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
                startDate: moment().startOf('month'),
                endDate: moment(),
                opens: 'center'
            });
        }
        loadRegister();

        $("#mobile_search").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $(".vch-card").filter(function() { $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1) });
        });
    });

    function loadRegister() {
        const vchType = $('#VCH_TYPE').val();
        $('#vch_type_label').text(vchType);
        
        const dateRange = $("#DURATION_DATE").val();
        const dates = splitting_the_date_range(dateRange);

        $.ajax({
            url: "/api/acvoucher/get_voucher_register",
            type: "POST",
            data: { VCH_TYPE: vchType, START_DATE: dates[0], END_DATE: dates[1] },
            headers: { 'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS >= 0) {
                    renderRegister(json.RS);
                }
            }
        });
    }

    function renderRegister(data) {
        let html = '';
        let totalVal = 0;

        if (data.length === 0) {
            html = '<div class="p-5 text-center text-muted small">No transactions found for these filters</div>';
        } else {
            data.forEach(row => {
                const amount = parseFloat(row.TOTAL_AMOUNT || 0);
                totalVal += amount;
                const date = moment(parseInt(row.LONGDATE)).format('DD MMM, YYYY');

                let sideColor = '#6c757d'; // Default
                if(row.VCH_TYPE === 'SALES') sideColor = '#1cc88a';
                else if(row.VCH_TYPE === 'PURCHASE') sideColor = '#e74a3b';
                else if(row.VCH_TYPE === 'RECEIPT') sideColor = '#36b9cc';
                else if(row.VCH_TYPE === 'PAYMENT') sideColor = '#f6c23e';

                html += `
                    <div class="card vch-card rounded-4 shadow-sm" onclick="window.location.href='/voucher/view?id=${row.ID}'">
                        <div class="vch-type-indicator" style="background-color: ${sideColor}"></div>
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="mb-1">
                                        <span class="badge bg-light text-dark fw-bold border">${row.VCH_TYPE}</span>
                                        <span class="text-muted extra-small ms-2">${date}</span>
                                    </div>
                                    <h6 class="mb-0 fw-bold text-dark text-truncate" style="max-width: 200px;">${row.PARTICULARS}</h6>
                                    <p class="text-muted extra-small mb-0">Ref: ${row.VCH_NO}</p>
                                </div>
                                <div class="text-end">
                                    <h6 class="mb-0 fw-bold text-dark">₹ ${formatCurrencySimple(amount)}</h6>
                                    <i class="ti ti-chevron-right text-muted small"></i>
                                </div>
                            </div>
                        </div>
                    </div>`;
            });
        }

        $('#register_list').html(html);
        $('#total_count').text(data.length);
        $('#total_amount').text('₹ ' + formatCurrencySimple(totalVal));
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
</script>
