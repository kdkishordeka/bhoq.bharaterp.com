<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
    <!-- Header -->
    <div class="bg-dark p-4 pb-5 rounded-bottom-5 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="text-white fw-bold mb-0">Journal Register</h4>
            <div class="bg-white-10 rounded-circle p-2">
                 <i class="ti ti-books text-white fs-20"></i>
            </div>
        </div>
        
        <!-- Action Summary -->
        <div class="d-flex gap-2 mb-4">
             <div class="flex-fill bg-white-10 p-2 rounded-4 text-center">
                 <div class="text-white-50 extra-small fw-bold">TOTAL</div>
                 <div class="text-white fw-bold" id="total_count">0</div>
             </div>
             <div class="flex-fill bg-white-10 p-2 rounded-4 text-center">
                 <div class="text-white-50 extra-small fw-bold">VALUE</div>
                 <div class="text-white fw-bold" id="total_val">₹ 0</div>
             </div>
        </div>

        <!-- Date Range -->
        <div class="bg-white rounded-pill p-1 d-flex align-items-center shadow-lg mx-auto" style="max-width: 320px;">
            <div class="input-group input-group-sm border-0">
                <span class="input-group-text bg-transparent border-0"><i class="ti ti-calendar text-primary"></i></span>
                <input type="text" class="form-control border-0 bg-transparent bookingrange" id="DURATION_DATE" style="font-size: 11px;">
            </div>
            <button class="btn btn-primary rounded-pill px-3 py-2 btn-sm me-1" onclick="loadJournalRegister()">
                <i class="ti ti-refresh"></i>
            </button>
        </div>
    </div>

    <div class="container-fluid" style="margin-top: -30px;">
        
        <div class="d-flex justify-content-between align-items-center mb-3 px-1">
            <h6 class="fw-bold mb-0 text-dark">Journal Entries</h6>
            <i class="ti ti-adjustments-horizontal text-primary"></i>
        </div>

        <!-- Search -->
        <div class="mb-3 px-1">
             <div class="input-group bg-white rounded-pill shadow-sm border p-1">
                 <span class="input-group-text bg-transparent border-0"><i class="ti ti-search text-muted"></i></span>
                 <input type="text" class="form-control border-0 bg-transparent" placeholder="Search by number or ledger..." id="mobile_search" style="font-size: 13px;">
             </div>
        </div>

        <!-- Journal List -->
        <div id="journal_list" class="vstack gap-3 mb-5">
             <div class="p-5 text-center text-muted">Syncing register...</div>
        </div>

    </div>
    
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    body { background-color: #f7f9fc !important; }
    .bg-white-10 { background: rgba(255, 255, 255, 0.1); }
    .rounded-bottom-5 { border-bottom-left-radius: 30px !important; border-bottom-right-radius: 30px !important; }
    .extra-small { font-size: 10px; }
    .bookingrange { font-size: 12px !important; font-weight: 600 !important; color: #333 !important; }
    .journal-card { border: none; overflow: hidden; }
    .journal-line { border-bottom: 1px solid #f0f0f0; padding: 10px 0; }
    .journal-line:last-child { border-bottom: none; }
    .type-dr { border-left: 3px solid #1cc88a; padding-left: 10px; }
    .type-cr { border-left: 3px solid #e74a3b; padding-left: 10px; }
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
        loadJournalRegister();

        $("#mobile_search").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $(".journal-card").filter(function() { $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1) });
        });
    });

    function loadJournalRegister() {
        const dateRange = $("#DURATION_DATE").val();
        const dates = splitting_the_date_range(dateRange);

        $.ajax({
            url: "/api/acvoucher/get_voucher_register",
            type: "POST",
            data: { VCH_TYPE: 'JOURNAL', START_DATE: dates[0], END_DATE: dates[1] },
            headers: { 'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS >= 0) {
                    renderJournalRegister(json.RS);
                }
            }
        });
    }

    function renderJournalRegister(data) {
        let html = '';
        let totalVal = 0;

        // Group by Voucher ID
        const grouped = data.reduce((acc, row) => {
            if (!acc[row.ID]) acc[row.ID] = { master: row, items: [] };
            acc[row.ID].items.push(row);
            return acc;
        }, {});

        const vchIds = Object.keys(grouped);

        if (vchIds.length === 0) {
            html = '<div class="p-5 text-center text-muted small">No journals found for this period</div>';
        } else {
            vchIds.forEach(id => {
                const vch = grouped[id];
                const master = vch.master;
                const date = moment(parseInt(master.LONGDATE)).format('DD MMM');
                let vchTotal = 0;
                
                let itemsHtml = '';
                vch.items.forEach(item => {
                    const dr = parseFloat(item.DEBIT || 0);
                    const cr = parseFloat(item.CREDIT || 0);
                    const isDr = dr > 0;
                    if(isDr) vchTotal += dr;

                    itemsHtml += `
                        <div class="journal-line ${isDr ? 'type-dr' : 'type-cr'}">
                             <div class="d-flex justify-content-between align-items-center">
                                 <div>
                                     <h6 class="mb-0 fw-bold small text-dark">${item.PARTICULARS}</h6>
                                     <p class="extra-small text-muted mb-0">${isDr ? 'Debited' : 'Credited'}</p>
                                 </div>
                                 <span class="fw-bold small ${isDr ? 'text-success' : 'text-danger'}">₹ ${formatCurrencySimple(isDr ? dr : cr)}</span>
                             </div>
                        </div>`;
                });

                html += `
                    <div class="card journal-card rounded-4 shadow-sm border-0 mb-3" onclick="window.location.href='/voucher/view?id=${master.ID}'">
                        <div class="card-header bg-light-subtle py-2 px-3 border-0 d-flex justify-content-between align-items-center">
                             <span class="badge bg-dark text-white rounded-pill extra-small">${master.VCH_NO}</span>
                             <span class="text-muted extra-small fw-bold">${date}</span>
                        </div>
                        <div class="card-body p-3 pt-0">
                            ${itemsHtml}
                            ${master.NOTE ? `<div class="mt-2 p-2 bg-light rounded-3 extra-small text-muted italic"><i class="ti ti-quote me-1"></i>${master.NOTE}</div>` : ''}
                        </div>
                    </div>`;
                
                totalVal += vchTotal;
            });
        }

        $('#journal_list').html(html);
        $('#total_count').text(vchIds.length);
        $('#total_val').text('₹ ' + formatCurrencySimple(totalVal));
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
</script>
