<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header mb-4 animate-up">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold text-primary">Journal Register</h4>
                    <h6 class="text-muted">Adjustment and Internal Transfer Log</h6>
                </div>
            </div>
            <div class="d-flex align-items-center">
                <button class="btn btn-primary btn-sm px-4 shadow-sm" onclick="window.print()">
                    <i class="ti ti-printer me-2"></i>Print Register
                </button>
            </div>
        </div>

        <!-- Summary Widgets -->
        <div class="row mb-4">
            <div class="col-xl-4 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);">
                    <div class="card-body p-4 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">TOTAL JOURNALS</p>
                        <h3 class="text-white mb-0 fw-bold" id="total_count">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);">
                    <div class="card-body p-4 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">AGGREGATE VALUE</p>
                        <h3 class="text-white mb-0 fw-bold" id="total_val">₹ 0.00</h3>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-sm-12">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%);">
                    <div class="card-body p-4 text-white text-center">
                         <p class="text-white-50 small mb-1 fw-bold">PERIOD</p>
                         <h5 class="text-white mb-0 fw-bold" id="period_label">Selected Range</h5>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body py-3">
                <div class="row g-3 align-items-end justify-content-center">
                    <div class="col-lg-7 col-md-6">
                        <label class="form-label small fw-bold text-muted">Select Date Range</label>
                        <div class="input-group border rounded-pill overflow-hidden shadow-xs">
                            <span class="input-group-text bg-light border-0"><i class="ti ti-calendar text-primary"></i></span>
                            <input type="text" class="form-control bg-light border-0 bookingrange" id="DURATION_DATE">
                        </div>
                    </div>
                    <div class="col-lg-3">
                        <button class="btn btn-primary w-100 rounded-pill shadow-sm py-2 fw-bold" onclick="loadJournalRegister()">
                            <i class="ti ti-refresh me-2"></i>Sync Register
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Register Table -->
        <div class="card border-0 shadow-sm animate-up">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold"><i class="ti ti-book me-2 text-primary"></i>Journal Entries</h5>
                <div class="search-set mb-0" style="max-width: 250px;">
                    <div class="search-input">
                        <a class="btn btn-searchset"><i class="ti ti-search fs-14"></i></a>
                        <input type="text" class="form-control form-control-sm" placeholder="Search..." id="table_search">
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0" id="journal_table">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4 border-0 small text-uppercase text-muted fw-bold">Vch Info</th>
                                <th class="border-0 small text-uppercase text-muted fw-bold">Ledger Details</th>
                                <th class="text-end border-0 small text-uppercase text-muted fw-bold">Debit (DR)</th>
                                <th class="text-end border-0 small text-uppercase text-muted fw-bold">Credit (CR)</th>
                                <th class="ps-4 border-0 small text-uppercase text-muted fw-bold">Narration / Source</th>
                            </tr>
                        </thead>
                        <tbody id="journal_rows">
                            <tr><td colspan="5" class="text-center py-5 text-muted">Awaiting analysis...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    .animate-up { animation: fadeInUp 0.5s ease-out forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .vch-group-header { background-color: #f8f9fc; border-top: 2px solid #eaecf4; }
    .ledger-row td { padding-top: 10px; padding-bottom: 10px; border-bottom: 1px dashed #eff2f7; }
    .ledger-row:last-child td { border-bottom: none; }
    .vch-meta { font-size: 11px; color: #858796; }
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
                startDate: moment().startOf('month'),
                endDate: moment()
            });
        }
        loadJournalRegister();

        $("#table_search").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $("#journal_rows tr").filter(function() { $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1) });
        });
    });

    function loadJournalRegister() {
        const dateRange = $("#DURATION_DATE").val();
        $('#period_label').text(dateRange);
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
                } else {
                    toastr.error(json.MESSAGE);
                }
            }
        });
    }

    function renderJournalRegister(data) {
        let html = '';
        let totalVal = 0;
        let vchCount = 0;

        // Group by Voucher ID
        const grouped = data.reduce((acc, row) => {
            if (!acc[row.ID]) acc[row.ID] = { master: row, items: [] };
            acc[row.ID].items.push(row);
            return acc;
        }, {});

        const vchIds = Object.keys(grouped);
        vchCount = vchIds.length;

        if (vchIds.length === 0) {
            html = '<tr><td colspan="5" class="text-center py-5 text-muted">No journal entries found in this period</td></tr>';
        } else {
            vchIds.forEach(id => {
                const vch = grouped[id];
                const master = vch.master;
                const date = moment(parseInt(master.LONGDATE)).format('DD-MM-YYYY');
                let vchTotal = 0;

                // Voucher Header
                html += `
                    <tr class="vch-group-header" onclick="window.location.href='/voucher/view?id=${master.ID}'">
                        <td class="ps-4 py-2">
                            <span class="fw-bold text-primary">${master.VCH_NO}</span>
                            <div class="vch-meta">${date}</div>
                        </td>
                        <td colspan="3" class="py-2 text-muted small">
                             <i class="ti ti-info-circle me-1"></i>Voucher Audit Log
                        </td>
                        <td class="text-end pe-4 py-2">
                             <a href="/voucher/view?id=${master.ID}" class="btn btn-sm btn-light-primary rounded-circle"><i class="ti ti-eye"></i></a>
                        </td>
                    </tr>`;

                // Item Rows
                vch.items.forEach(item => {
                    const dr = parseFloat(item.DEBIT || 0);
                    const cr = parseFloat(item.CREDIT || 0);
                    if(dr > 0) vchTotal += dr;

                    html += `
                        <tr class="ledger-row">
                            <td class="ps-4"></td>
                            <td>
                                <span class="fw-bold text-dark">${item.PARTICULARS}</span>
                                <div class="vch-meta">Adjustment / Entry</div>
                            </td>
                            <td class="text-end fw-bold text-success">${dr > 0 ? '₹ ' + formatCurrencySimple(dr) : ''}</td>
                            <td class="text-end fw-bold text-danger">${cr > 0 ? '₹ ' + formatCurrencySimple(cr) : ''}</td>
                            <td class="ps-4">
                                <span class="small text-muted">${item.NOTE || ''}</span>
                                ${item.MODULE_TYPE ? `<div class="vch-meta">Ref: ${item.MODULE_TYPE}</div>` : ''}
                            </td>
                        </tr>`;
                });
                
                totalVal += vchTotal;
            });
        }

        $('#journal_rows').html(html);
        $('#total_count').text(vchCount);
        $('#total_val').text('₹ ' + formatCurrencySimple(totalVal));
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
</script>
