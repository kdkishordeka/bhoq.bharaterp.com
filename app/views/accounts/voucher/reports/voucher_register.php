<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header mb-4 animate-up">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold text-primary">Voucher Register</h4>
                    <h6 class="text-muted">Master log of all accounting transactions</h6>
                </div>
            </div>
            <div class="d-flex align-items-center">
                <div class="dropdown me-3">
                    <button class="btn btn-white btn-sm dropdown-toggle border shadow-sm px-3" type="button" data-bs-toggle="dropdown">
                        <i class="ti ti-download me-2"></i>Export
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end p-2 shadow border-0">
                        <li><a class="dropdown-item rounded" href="javascript:void(0);" onclick="exportExcel()"><i class="ti ti-file-type-xls me-2 text-success"></i>Excel</a></li>
                        <li><a class="dropdown-item rounded" href="javascript:void(0);" onclick="exportPDF()"><i class="ti ti-file-type-pdf me-2 text-danger"></i>PDF</a></li>
                    </ul>
                </div>
                <button class="btn btn-primary btn-sm px-4 shadow-sm" onclick="window.print()">
                    <i class="ti ti-printer me-2"></i>Print
                </button>
            </div>
        </div>

        <!-- Summary Widgets -->
        <div class="row mb-4">
            <div class="col-xl-3 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);">
                    <div class="card-body p-3 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">TOTAL VOUCHERS</p>
                        <h4 class="text-white mb-0 fw-bold" id="total_count">0</h4>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);">
                    <div class="card-body p-3 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">TOTAL CREDIT (CR)</p>
                        <h4 class="text-white mb-0 fw-bold" id="total_cr">₹ 0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #36b9cc 0%, #258391 100%);">
                    <div class="card-body p-3 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">TOTAL DEBIT (DR)</p>
                        <h4 class="text-white mb-0 fw-bold" id="total_dr">₹ 0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card animate-up border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%);">
                    <div class="card-body p-3 text-white">
                        <p class="text-white-50 small mb-1 fw-bold">AVG VALUE</p>
                        <h4 class="text-white mb-0 fw-bold" id="avg_val">₹ 0.00</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body py-3">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label small fw-bold text-muted">Voucher Type</label>
                        <select class="form-select border shadow-xs rounded-pill" id="VCH_TYPE">
                            <option value="ALL">All Vouchers</option>
                            <option value="SALES">Sales Register</option>
                            <option value="PURCHASE">Purchase Register</option>
                            <option value="PAYMENT">Payment Register</option>
                            <option value="RECEIPT">Receipt Register</option>
                            <option value="JOURNAL">Journal Register</option>
                            <option value="CONTRA">Contra Register</option>
                            <option value="CREDIT NOTE">Credit Note Register</option>
                            <option value="DEBIT NOTE">Debit Note Register</option>
                        </select>
                    </div>
                    <div class="col-lg-6 col-md-6">
                        <label class="form-label small fw-bold text-muted">Period Selection</label>
                        <div class="input-group border rounded-pill overflow-hidden shadow-xs">
                            <span class="input-group-text bg-light border-0"><i class="ti ti-calendar text-primary"></i></span>
                            <input type="text" class="form-control bg-light border-0 bookingrange" id="DURATION_DATE">
                        </div>
                    </div>
                    <div class="col-lg-3">
                        <button class="btn btn-primary w-100 rounded-pill shadow-sm py-2 fw-bold" onclick="loadRegister()">
                            <i class="ti ti-search me-2"></i>Filter Register
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Register Table -->
        <div class="card border-0 shadow-sm animate-up">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold"><i class="ti ti-list-details me-2 text-primary"></i>Transaction Entries</h5>
                <div class="search-set mb-0" style="max-width: 250px;">
                    <div class="search-input">
                        <a class="btn btn-searchset"><i class="ti ti-search fs-14"></i></a>
                        <input type="text" class="form-control form-control-sm" placeholder="Search entries..." id="table_search">
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="register_table">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4 border-0 small text-uppercase text-muted fw-bold">Date</th>
                                <th class="border-0 small text-uppercase text-muted fw-bold">Voucher No</th>
                                <th class="border-0 small text-uppercase text-muted fw-bold">Type</th>
                                <th class="border-0 small text-uppercase text-muted fw-bold">Particulars</th>
                                <th class="text-end border-0 small text-uppercase text-muted fw-bold">Amount (₹)</th>
                                <th class="text-center border-0 small text-uppercase text-muted fw-bold">Action</th>
                            </tr>
                        </thead>
                        <tbody id="register_rows">
                            <tr><td colspan="6" class="text-center py-5 text-muted">Generate a report to see entries</td></tr>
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
    .table-hover tbody tr:hover { background-color: rgba(78, 115, 223, 0.04); cursor: pointer; }
    .badge-voucher { font-size: 10px; padding: 4px 10px; border-radius: 50px; font-weight: 700; }
</style>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let lastApiResponse = null;

    $(document).ready(function() {
        if ($('.bookingrange').length > 0) {
            $('.bookingrange').daterangepicker({
                ranges: {
                    'Today': [moment(), moment()],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                    'This Year': [moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1), moment()]
                },
                startDate: moment().startOf('month'),
                endDate: moment()
            });
        }
        loadRegister();

        $("#table_search").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $("#register_rows tr").filter(function() { $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1) });
        });
    });

    function loadRegister() {
        const vchType = $('#VCH_TYPE').val();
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
                    lastApiResponse = json;
                    renderRegister(json.RS);
                } else {
                    toastr.error(json.MESSAGE);
                }
            }
        });
    }

    function renderRegister(data) {
        let html = '';
        let totalVal = 0;
        let drTotal = 0;
        let crTotal = 0;

        if (data.length === 0) {
            html = '<tr><td colspan="6" class="text-center py-5 text-muted">No vouchers found in this period</td></tr>';
        } else {
            data.forEach(row => {
                const amount = parseFloat(row.TOTAL_AMOUNT || 0);
                totalVal += amount;
                
                // Heuristic for Dr/Cr separation (Register usually shows absolute amount, but for summary)
                if(['PAYMENT', 'PURCHASE', 'DEBIT NOTE', 'CONTRA'].includes(row.VCH_TYPE)) drTotal += amount;
                else crTotal += amount;

                let badgeColor = 'bg-secondary';
                if(row.VCH_TYPE === 'SALES') badgeColor = 'bg-success';
                else if(row.VCH_TYPE === 'PURCHASE') badgeColor = 'bg-danger';
                else if(row.VCH_TYPE === 'RECEIPT') badgeColor = 'bg-info';
                else if(row.VCH_TYPE === 'PAYMENT') badgeColor = 'bg-warning';

                html += `
                    <tr onclick="window.location.href='/voucher/view?id=${row.ID}'">
                        <td class="ps-4 py-3 small text-muted">${moment(parseInt(row.LONGDATE)).format('DD-MM-YYYY')}</td>
                        <td class="py-3 fw-bold text-dark">${row.VCH_NO}</td>
                        <td class="py-3"><span class="badge badge-voucher ${badgeColor}">${row.VCH_TYPE}</span></td>
                        <td class="py-3">
                            <span class="fw-bold d-block">${row.PARTICULARS}</span>
                            ${row.NOTES ? `<small class="text-muted text-truncate d-block" style="max-width: 300px;">${row.NOTES}</small>` : ''}
                        </td>
                        <td class="text-end py-3 fw-bold fs-6">₹ ${formatCurrencySimple(amount)}</td>
                        <td class="text-center py-3">
                             <a href="/voucher/view?id=${row.ID}" class="btn btn-sm btn-white text-primary rounded-circle"><i class="ti ti-eye"></i></a>
                        </td>
                    </tr>`;
            });
        }

        $('#register_rows').html(html);

        // Update Cards
        $('#total_count').text(data.length);
        $('#total_dr').text('₹ ' + formatCurrencySimple(drTotal));
        $('#total_cr').text('₹ ' + formatCurrencySimple(crTotal));
        $('#avg_val').text('₹ ' + formatCurrencySimple(data.length > 0 ? (totalVal / data.length) : 0));
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function exportExcel() {
        if(!lastApiResponse) return;
        toastr.info("Analyzing register for spreadsheet export...");
    }

    function exportPDF() {
        if(!lastApiResponse) return;
        toastr.info("Preparing high-quality PDF log...");
    }
</script>
