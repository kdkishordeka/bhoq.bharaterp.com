<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
       <div class="content" style="padding: 0px; border-radius: 0px;">
            <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold text-primary">Adjusted Trial Balance</h4>
                    <h6 class="text-muted">Six-column statement of ledger positions and closing adjustments</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" id="generate-excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
            </ul>
        </div>

        <!-- Filters Section -->
        <div class="card" style="margin-bottom: 0px; border-radius: 0px; margin-top: 10px;">
            <div class="card-body py-3">
                <div class="row g-3 align-items-end justify-content-center">
                    <div class="col-lg-8">
                        <div class="input-group border  overflow-hidden shadow-xs">
                            <span class="input-group-text bg-light border-0"><i class="ti ti-calendar text-primary"></i></span>
                            <input type="text" class="form-control bg-light border-0 bookingrange" id="DURATION_DATE">
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <button class="btn btn-primary w-100 shadow-sm py-2 fw-bold" onclick="loadAdjustedTB()">
                            <i class="ti ti-refresh me-2"></i>Generate
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statement Table -->
        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-sticky-header mb-0">
                        <thead class="bg-dark text-white text-center">
                            <tr>
                                <th rowspan="2" class="align-middle text-start ps-4 border-end-white">Ledger Name</th>
                                <th colspan="2" class="border-end-white py-2">Unadjusted Balance</th>
                                <th colspan="2" class="border-end-white py-2 bg-primary text-white">Adjustments (Journal)</th>
                                <th colspan="2" class="py-2">Adjusted Balance</th>
                            </tr>
                            <tr class="small text-uppercase">
                                <th class="py-2 border-end-white" style="width: 120px;">Debit (₹)</th>
                                <th class="py-2 border-end-white" style="width: 120px;">Credit (₹)</th>
                                <th class="py-2 border-end-white bg-primary-dark" style="width: 120px;">Debit (₹)</th>
                                <th class="py-2 border-end-white bg-primary-dark" style="width: 120px;">Credit (₹)</th>
                                <th class="py-2 border-end-white" style="width: 120px;">Debit (₹)</th>
                                <th class="py-2" style="width: 120px;">Credit (₹)</th>
                            </tr>
                        </thead>
                        <tbody id="tb_rows">
                            <tr><td colspan="7" class="text-center py-5 text-muted italic">Analyzing adjustments...</td></tr>
                        </tbody>
                        <tfoot class="bg-light fw-bold text-end fs-6 border-top-2 border-dark">
                            <tr>
                                <td class="text-start ps-4">GRAND TOTAL</td>
                                <td id="total_unadj_dr">-</td>
                                <td id="total_unadj_cr">-</td>
                                <td id="total_adj_dr" class="bg-primary-subtle">-</td>
                                <td id="total_adj_cr" class="bg-primary-subtle">-</td>
                                <td id="total_final_dr">-</td>
                                <td id="total_final_cr">-</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <?php require view_path . "/global/company_footer.php"; ?>
</div>


<?php require view_path . "/global/footer.php"; ?>

<script>
    $(document).ready(function() {
        if ($('.bookingrange').length > 0) {
            $('.bookingrange').daterangepicker({
                ranges: {
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                    'Year to Date': [moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1), moment()]
                },
                startDate: moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1),
                endDate: moment()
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
        let sums = { ud: 0, uc: 0, ad: 0, ac: 0, fd: 0, fc: 0 };

        if(rows.length === 0) {
            html = '<tr><td colspan="7" class="text-center py-5">No ledger activity found for the selected period.</td></tr>';
        } else {
            rows.forEach(r => {
                html += `
                <tr onclick="window.location.href='/ledger/ledger_statement/${r.ID}'">
                    <td class="ps-4">
                        <span class="fw-bold d-block text-dark">${r.NAME}</span>
                        <small class="text-muted extra-small">${r.GROUP}</small>
                    </td>
                    <td class="text-end pe-3">${r.UNADJ_DR > 0 ? formatCur(r.UNADJ_DR) : '-'}</td>
                    <td class="text-end pe-3">${r.UNADJ_CR > 0 ? formatCur(r.UNADJ_CR) : '-'}</td>
                    <td class="text-end pe-3 bg-primary-subtle fw-bold text-primary">${r.ADJ_DR > 0 ? formatCur(r.ADJ_DR) : '-'}</td>
                    <td class="text-end pe-3 bg-primary-subtle fw-bold text-primary">${r.ADJ_CR > 0 ? formatCur(r.ADJ_CR) : '-'}</td>
                    <td class="text-end pe-3 fw-bold">${r.FINAL_DR > 0 ? formatCur(r.FINAL_DR) : '-'}</td>
                    <td class="text-end pe-3 fw-bold">${r.FINAL_CR > 0 ? formatCur(r.FINAL_CR) : '-'}</td>
                </tr>`;
                
                sums.ud += r.UNADJ_DR; sums.uc += r.UNADJ_CR;
                sums.ad += r.ADJ_DR; sums.ac += r.ADJ_CR;
                sums.fd += r.FINAL_DR; sums.fc += r.FINAL_CR;
            });
        }

        $('#tb_rows').html(html);
        $('#total_unadj_dr').text('₹ ' + formatCur(sums.ud));
        $('#total_unadj_cr').text('₹ ' + formatCur(sums.uc));
        $('#total_adj_dr').text('₹ ' + formatCur(sums.ad));
        $('#total_adj_cr').text('₹ ' + formatCur(sums.ac));
        $('#total_final_dr').text('₹ ' + formatCur(sums.fd));
        $('#total_final_cr').text('₹ ' + formatCur(sums.fc));
    }

    function formatCur(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
</script>
