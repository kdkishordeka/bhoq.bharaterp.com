<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold text-primary">Cash / Bank Book</h4>
                    <h6 class="text-muted">Detailed register of liquid asset movements</h6>
                </div>
            </div>
            <ul class="table-top-head">
            
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" onclick="exportExcel()"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" onclick="exportPDF()"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" onclick="window.print()"><img src="/assets/img/icons/printer.svg" alt="img"></a>
                </li>
            </ul>
        </div>

        <!-- Analytical Widgets -->
        <!-- Analytical Widgets -->
        <div class="row sales-cards">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary">
                    <h3 class="counter-value opening_bal_card">₹ 0.00</h3>
                    <p>Opening Balance</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-success">
                    <h3 class="counter-value receipts_card">₹ 0.00</h3>
                    <p>Total Receipts (+)</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-danger">
                    <h3 class="counter-value payments_card">₹ 0.00</h3>
                    <p>Total Payments (-)</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-info">
                    <h3 class="counter-value closing_bal_card">₹ 0.00</h3>
                    <p>Closing Balance</p>
                </div>
            </div>
        </div>


        <!-- Register Table -->
        <div class="card" style="margin-bottom: 0px; border-radius: 0px; margin-top: -15px;">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">                
                    <div class="row">
                        <div class="col-4">
                            <label class="form-label small fw-bold text-muted">Select Cash / Bank Account</label>
                            <select class="form-select border shadow-xs" id="LEDGER_ID">
                                <option value="">Loading accounts...</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-bold text-muted">Period Selection</label>
                            <div class="input-group border overflow-hidden shadow-xs">
                                <span class="input-group-text bg-light border-0"><i class="ti ti-calendar text-primary"></i></span>
                                <input type="text" class="form-control bg-light border-0 bookingrange" id="DURATION_DATE">
                            </div>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-bold text-muted">Period Selection</label>
                            
                <div class="search-set mb-0" style="max-width: 250px;">
                    <div class="search-input">
                        <input type="text" class="form-control form-control" placeholder="Search entries..." id="table_search">
                    </div>
                </div>
                        </div>
                    </div>
                
                
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="cashbook_table">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4 border-0 small text-uppercase text-muted fw-bold">Date</th>
                                <th class="border-0 small text-uppercase text-muted fw-bold">Particulars</th>
                                <th class="border-0 small text-uppercase text-muted fw-bold">Voucher Details</th>
                                <th class="text-end border-0 small text-uppercase text-muted fw-bold">Receipts (+)</th>
                                <th class="text-end border-0 small text-uppercase text-muted fw-bold">Payments (-)</th>
                                <th class="text-end pe-4 border-0 small text-uppercase text-muted fw-bold">Running Balance</th>
                            </tr>
                        </thead>
                        <tbody id="cb_rows">
                            <tr><td colspan="6" class="text-center py-5 text-muted">Select an account to start</td></tr>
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
    .bg-white-20 { background: rgba(255, 255, 255, 0.2); }
    .table-hover tbody tr:hover { background-color: rgba(78, 115, 223, 0.04); cursor: pointer; }
    .text-payment { color: #e74a3b; font-weight: 600; }
    .voucher-link { font-size: 11px; text-decoration: none; color: #4e73df; }
    .voucher-link:hover { text-decoration: underline; }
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
                    'This Fiscal Year': [moment().month(3).date(1).isAfter(moment()) ? moment().subtract(1, 'year').month(3).date(1) : moment().month(3).date(1), moment()],
                    'Last Fiscal Year': [moment().month(3).date(1).isAfter(moment()) ? moment().subtract(2, 'year').month(3).date(1) : moment().subtract(1, 'year').month(3).date(1), moment().month(2).endOf('month').isAfter(moment()) ? moment().subtract(1, 'year').month(2).endOf('month') : moment().month(2).endOf('month')]
                },
                startDate: moment().startOf('month'),
                endDate: moment()
            });
        }
        
        loadLedgers();
        
        // Auto-Update Events
        $('#LEDGER_ID').on('change', loadCashBook);
        $('#DURATION_DATE').on('change', loadCashBook);
        $('.bookingrange').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY') + ' - ' + picker.endDate.format('DD-MM-YYYY'));
            loadCashBook();
        });

        $("#table_search").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $("#cb_rows tr").filter(function() { $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1) });
        });
    });

    function loadLedgers() {
        $.ajax({
            url: "/api/financial/get_cash_bank_ledgers",
            type: "POST",
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS == 1) {
                    let html = '<option value="">-- Choose Cash/Bank Account --</option>';
                    json.RS.forEach(l => {
                        html += `<option value="${l.ID}">${l.LEDGER_NAME} (${l.CHILD_GROUP_NAME})</option>`;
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

        // Loading State
        $('#cb_rows').html('<tr><td colspan="6" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><br>Loading transactions...</td></tr>');

        $.ajax({
            url: "/api/financial/get_cash_book",
            type: "POST",
            data: { LEDGER_ID: lid, START_DATE: dates[0], END_DATE: dates[1] },
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS == 1) {
                    lastApiResponse = json;
                    renderCashBook(json);
                } else {
                    $('#cb_rows').html(`<tr><td colspan="6" class="text-center py-4 text-danger">${json.MESSAGE}</td></tr>`);
                    toastr.error(json.MESSAGE);
                }
            }
        });
    }

    function renderCashBook(json) {
        let html = '';
        let runningBal = json.OPENING_BALANCE;

        // Opening Row
        html += `
            <tr class="bg-light-subtle fw-bold">
                <td class="ps-4">${moment(json.SUMMARY.START_DATE).format('DD-MM-YYYY') || '-'}</td>
                <td colspan="4">OPENING BALANCE</td>
                <td class="text-end pe-4 fw-bold">₹ ${formatCurrencySimple(runningBal)}</td>
            </tr>`;

        if (json.RS.length === 0) {
            html += `<tr><td colspan="6" class="text-center py-4 text-muted">No transactions in this period</td></tr>`;
        } else {
            json.RS.forEach(row => {
                const dr = parseFloat(row.DEBIT);
                const cr = parseFloat(row.CREDIT);
                runningBal += (dr - cr);

                html += `
                    <tr>
                        <td class="">${moment(parseInt(row.LONGDATE) * 1000).format('DD-MM-YYYY')}</td>
                        <td class="py-3">
                            <span class="fw-bold text-dark">${row.PARTICULARS}</span>
                        </td>
                        <td class="py-3">
                            <span class="badge bg-soft-secondary text-secondary">${row.VCH_TYPE}</span>
                            <br>
                            <a href="/voucher/view?id=${row.MODULE_ID}" class="voucher-link">#${row.VCH_NO}</a>
                        </td>
                        <td class="text-end text-receipt">${dr > 0 ? '₹ ' + formatCurrencySimple(dr) : '-'}</td>
                        <td class="text-end text-payment">${cr > 0 ? '₹ ' + formatCurrencySimple(cr) : '-'}</td>
                        <td class="text-end pe-4 fw-bold">₹ ${formatCurrencySimple(runningBal)}</td>
                    </tr>`;
            });
        }

        $('#cb_rows').html(html);

        // Update Cards (using classes)
        $('.opening_bal_card').text('₹ ' + formatCurrencySimple(json.OPENING_BALANCE));
        $('.receipts_card').text('₹ ' + formatCurrencySimple(json.SUMMARY.TOTAL_RECEIPTS));
        $('.payments_card').text('₹ ' + formatCurrencySimple(json.SUMMARY.TOTAL_PAYMENTS));
        $('.closing_bal_card').text('₹ ' + formatCurrencySimple(json.SUMMARY.CLOSING_BALANCE));
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function exportExcel() {
        if(!lastApiResponse) return;
        toastr.info("Generating Excel...");
        // Logic similar to Trading Account
    }

    function exportPDF() {
        if(!lastApiResponse) return;
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('p', 'pt');
        doc.setFontSize(18);
        doc.text("Cash / Bank Book", 40, 40);
        doc.save("Cash_Book.pdf");
    }
</script>
