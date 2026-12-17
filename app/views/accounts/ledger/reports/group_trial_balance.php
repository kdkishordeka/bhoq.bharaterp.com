<?php
$report_config = isset($data["report_config"]["DATA_SETS"]) ? json_decode($data["report_config"]["DATA_SETS"], TRUE) : [];
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold text-primary">Group Trial Balance</h4>
                    <h6>Consolidated financial summary by ledger groups</h6>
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

        <!-- Metric Cards -->
        <div class="row">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card animate-up border-0 shadow-sm" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-white-50 small mb-1 fw-bold">TOTAL DEBIT</p>
                                <h3 class="text-white mb-0 fw-bold" id="total_debit_card">₹ 0.00</h3>
                            </div>
                            <div class="bg-white-20 p-2 rounded-circle">
                                <i class="ti ti-arrow-up-right text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card animate-up border-0 shadow-sm" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-white-50 small mb-1 fw-bold">TOTAL CREDIT</p>
                                <h3 class="text-white mb-0 fw-bold" id="total_credit_card">₹ 0.00</h3>
                            </div>
                            <div class="bg-white-20 p-2 rounded-circle">
                                <i class="ti ti-arrow-down-left text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card animate-up border-0 shadow-sm" id="diff_card_container" style="background: linear-gradient(135deg, #36b9cc 0%, #258391 100%);">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-white-50 small mb-1 fw-bold">DIFFERENCE</p>
                                <h3 class="text-white mb-0 fw-bold" id="diff_card">₹ 0.00</h3>
                            </div>
                            <div class="bg-white-20 p-2 rounded-circle">
                                <i class="ti ti-scale text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card animate-up border-0 shadow-sm" id="status_card_container" style="background: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%);">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-white-50 small mb-1 fw-bold">STATUS</p>
                                <h3 class="text-white mb-0 fw-bold" id="status_card">Checking...</h3>
                            </div>
                            <div class="bg-white-20 p-2 rounded-circle">
                                <i class="ti ti-shield-check text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 0px; border-radius: 0px; margin-top: -15px;">
            <div class="card-header bg-white border-bottom py-3">
                <div class="row align-items-center">
                    <div class="col">
                        <div class="input-group input-group-sm" style="max-width: 300px;">
                            <span class="input-group-text bg-light border-end-0"><i class="ti ti-calendar"></i></span>
                            <input type="text" class="form-control bg-light border-start-0 bookingrange" id="DURATION_DATE">
                        </div>
                    </div>
                    
                    <div class="col-auto">
                        <button class="btn btn-light btn-sm" onclick="loadGroupTrialBalance()">
                            <i class="ti ti-refresh me-1"></i>Reload
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="group_tb_table">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4 border-0 small text-uppercase text-muted fw-bold">Group Name</th>
                                <th class="border-0 small text-uppercase text-muted fw-bold">Nature</th>
                                <th class="text-end border-0 small text-uppercase text-muted fw-bold">Debit (₹)</th>
                                <th class="text-end border-0 small text-uppercase text-muted fw-bold">Credit (₹)</th>
                                <th class="text-end border-0 small text-uppercase text-muted fw-bold">Balance (₹)</th>
                                <th class="text-center pe-4 border-0 small text-uppercase text-muted fw-bold">Cr/Dr</th>
                            </tr>
                        </thead>
                        <tbody id="trial_balance_rows">
                            <!-- Rows will be injected here -->
                        </tbody>
                        <tfoot class="bg-light fw-bold border-top-2">
                            <tr>
                                <td colspan="2" class="ps-4">GRAND TOTAL</td>
                                <td class="text-end text-primary" id="footer_total_debit">0.00</td>
                                <td class="text-end text-success" id="footer_total_credit">0.00</td>
                                <td class="text-end text-dark" id="footer_total_diff">0.00</td>
                                <td class="text-center pe-4" id="footer_status">-</td>
                            </tr>
                        </tfoot>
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
    .animate-row { opacity: 0; animation: fadeInRight 0.3s ease-out forwards; }
    @keyframes fadeInRight { from { opacity: 0; transform: translateX(-10px); } to { opacity: 1; transform: translateX(0); } }
    .bg-white-20 { background: rgba(255, 255, 255, 0.2); }
    .extra-small { font-size: 10px; }
    .border-top-2 { border-top: 2px solid #e3e6f0 !important; }
    .table-hover tbody tr:hover { background-color: rgba(78, 115, 223, 0.03); transition: background 0.2s; }
</style>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let lastApiResponse = null;

    $(document).ready(function() {
        if ($('.bookingrange').length > 0) {
            $('.bookingrange').daterangepicker({
                ranges: {
                    'Today': [moment(), moment()],
                    'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                    'This Fiscal Year': [moment().month(3).startOf('month').isAfter(moment()) ? moment().subtract(1, 'year').month(3).startOf('month') : moment().month(3).startOf('month'), moment()],
                    'Last Fiscal Year': [moment().month(3).startOf('month').isAfter(moment()) ? moment().subtract(2, 'year').month(3).startOf('month') : moment().subtract(1, 'year').month(3).startOf('month'), moment().month(2).endOf('month').isAfter(moment()) ? moment().subtract(1, 'year').month(2).endOf('month') : moment().month(2).endOf('month')]
                },
                startDate: moment().month(3).startOf('month').isAfter(moment()) ? moment().subtract(1, 'year').month(3).startOf('month') : moment().month(3).startOf('month'),
                endDate: moment()
            });
        }
        
        loadGroupTrialBalance();
    });

    function loadGroupTrialBalance() {
        const dateRange = $("#DURATION_DATE").val();
        const dateArray = splitting_the_date_range(dateRange);

        $.ajax({
            url: "/api/ledger/get_group_trial_balance",
            type: "POST",
            data: {
                START_DATE: dateArray[0],
                END_DATE: dateArray[1]
            },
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
                    renderGTB(json.RS, json.SUMMARY);
                } else {
                    toastr.error(json.MESSAGE);
                }
            }
        });
    }

    function renderGTB(data, summary) {
        let html = '';
        if(!data || data.length === 0) {
            html = '<tr><td colspan="6" class="text-center py-5 text-muted small">No financial movements found for the selected period</td></tr>';
        } else {
            data.forEach((row, index) => {
                html += `
                    <tr class="animate-row" style="animation-delay: ${index * 0.03}s">
                        <td class="ps-4 py-3">
                            <span class="fw-bold text-dark">${row.CHILD_GROUP_NAME}</span>
                            <div class="text-muted extra-small">${row.PARENT_GROUP_NAME}</div>
                        </td>
                        <td class="py-3">
                            <span class="badge ${getNatureBadge(row.NATURE)}">${row.NATURE}</span>
                        </td>
                        <td class="text-end py-3 fw-bold">₹ ${formatCurrencySimple(row.DEBIT)}</td>
                        <td class="text-end py-3 fw-bold text-success">₹ ${formatCurrencySimple(row.CREDIT)}</td>
                        <td class="text-end py-3 fw-bold text-dark">₹ ${formatCurrencySimple(row.BALANCE)}</td>
                        <td class="text-center pe-4 py-3">
                            <span class="small fw-bold ${row.CRDR === 'Dr' ? 'text-primary' : 'text-danger'}">${row.CRDR}</span>
                        </td>
                    </tr>`;
            });
        }
        $('#trial_balance_rows').html(html);

        // Update Summaries
        $('#total_debit_card').text('₹ ' + formatCurrencySimple(summary.TOTAL_DEBIT));
        $('#total_credit_card').text('₹ ' + formatCurrencySimple(summary.TOTAL_CREDIT));
        $('#diff_card').text('₹ ' + formatCurrencySimple(summary.DIFFERENCE));
        
        const isBalanced = summary.IS_BALANCED;
        const statusCard = $('#status_card');
        const statusCardContainer = $('#status_card_container');
        
        if (isBalanced) {
            statusCard.text('Balanced');
            statusCardContainer.css('background', 'linear-gradient(135deg, #1cc88a 0%, #13855c 100%)');
        } else {
            statusCard.text('Out of Balance');
            statusCardContainer.css('background', 'linear-gradient(135deg, #e74a3b 0%, #be2617 100%)');
        }

        // Update Footer
        $('#footer_total_debit').text(formatCurrencySimple(summary.TOTAL_DEBIT));
        $('#footer_total_credit').text(formatCurrencySimple(summary.TOTAL_CREDIT));
        $('#footer_total_diff').text(formatCurrencySimple(summary.DIFFERENCE));
        $('#footer_status').html(isBalanced ? '<i class="ti ti-check text-success"></i>' : '<i class="ti ti-alert-triangle text-danger"></i>');
    }

    function getNatureBadge(nature) {
        nature = nature.toUpperCase();
        if(nature.includes('ASSET')) return 'bg-soft-primary text-primary';
        if(nature.includes('LIABILIT')) return 'bg-soft-danger text-danger';
        if(nature.includes('INCOME')) return 'bg-soft-success text-success';
        if(nature.includes('EXPENSE')) return 'bg-soft-warning text-warning';
        return 'bg-soft-secondary text-secondary';
    }

    function formatCurrencySimple(val) {
        return parseFloat(val).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function exportExcel() {
        if (!lastApiResponse) return toastr.error("No data to export");

        const wb = XLSX.utils.book_new();
        const wsData = [
            ["Group Trial Balance"],
            ["Period:", $("#DURATION_DATE").val()],
            ["Exported On:", new Date().toLocaleString()],
            [""],
            ["Group Name", "Parent Group", "Nature", "Debit", "Credit", "Balance", "Cr/Dr"]
        ];

        lastApiResponse.RS.forEach(r => wsData.push([
            r.CHILD_GROUP_NAME, 
            r.PARENT_GROUP_NAME, 
            r.NATURE, 
            r.DEBIT, 
            r.CREDIT, 
            r.BALANCE, 
            r.CRDR
        ]));

        wsData.push([""], ["GRAND TOTAL", "", "", lastApiResponse.SUMMARY.TOTAL_DEBIT, lastApiResponse.SUMMARY.TOTAL_CREDIT, lastApiResponse.SUMMARY.DIFFERENCE, ""]);

        const ws = XLSX.utils.aoa_to_sheet(wsData);
        XLSX.utils.book_append_sheet(wb, ws, "Group_Trial_Balance");
        XLSX.writeFile(wb, `Group_Trial_Balance.xlsx`);
    }

    function exportPDF() {
        if (!lastApiResponse) return toastr.error("No data to export");

        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('p', 'pt');
        
        doc.setFontSize(18);
        doc.text("Group Trial Balance", 40, 40);
        doc.setFontSize(10);
        doc.text(`Period: ${$("#DURATION_DATE").val()}`, 40, 60);
        doc.text(`Exported On: ${new Date().toLocaleString()}`, 40, 75);

        const tableData = lastApiResponse.RS.map(r => [
            r.CHILD_GROUP_NAME,
            r.NATURE,
            formatCurrencySimple(r.DEBIT),
            formatCurrencySimple(r.CREDIT),
            formatCurrencySimple(r.BALANCE),
            r.CRDR
        ]);

        tableData.push([{ content: 'GRAND TOTAL', colSpan: 2, styles: { fontStyle: 'bold', fillColor: [240, 240, 240] } }, 
                       { content: formatCurrencySimple(lastApiResponse.SUMMARY.TOTAL_DEBIT), styles: { fontStyle: 'bold', fillColor: [240, 240, 240] } }, 
                       { content: formatCurrencySimple(lastApiResponse.SUMMARY.TOTAL_CREDIT), styles: { fontStyle: 'bold', fillColor: [240, 240, 240] } },
                       { content: formatCurrencySimple(lastApiResponse.SUMMARY.DIFFERENCE), styles: { fontStyle: 'bold', fillColor: [240, 240, 240] } },
                       { content: lastApiResponse.SUMMARY.IS_BALANCED ? 'Balanced' : 'Difference', styles: { fontStyle: 'bold', fillColor: [240, 240, 240] } }]);

        doc.autoTable({
            head: [['Group Name', 'Nature', 'Debit', 'Credit', 'Balance', 'Cr/Dr']],
            body: tableData,
            startY: 95,
            theme: 'grid',
            styles: { fontSize: 8 },
            columnStyles: { 2: { halign: 'right' }, 3: { halign: 'right' }, 4: { halign: 'right' }, 5: { halign: 'center' } }
        });

        doc.save(`Group_Trial_Balance.pdf`);
    }
</script>
