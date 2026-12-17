<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 24px <?= settings::getSetting(settings::SIDEBAR) ? '24px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '24px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Aging Analysis Report</h4>
                    <h6>Track your outstanding receivables and payables</h6>
                    <p class="mb-0 text-muted" id="date_indicator" style="font-size: 12px;">As of Today</p>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" onclick="load_data()"><i class="ti ti-refresh"></i></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Print" onclick="window.print()"><i class="ti ti-printer"></i></a>
                </li>
            </ul>
        </div>

        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '20px 20px 0px 20px' : '10px 0px 0px 0px' ?>">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary">
                        <h3 class="text-white" id="card_total_due">0.00</h3>
                        <p class="text-white">Total Outstanding</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-secondary">
                        <h3 class="text-white" id="card_not_due">0.00</h3>
                        <p class="text-white">Not Due Yet</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-warning">
                        <h3 class="text-white" id="card_0_30">0.00</h3>
                        <p class="text-white">0 - 30 Days</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-danger">
                        <h3 class="text-white" id="card_90_plus">0.00</h3>
                        <p class="text-white">Over 90 Days</p>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="d-flex align-items-center flex-wrap row-gap-3">
                    <div class="me-3">
                        <label class="form-label fw-bold">Report Type</label>
                        <select class="form-select" id="group_type" style="width: 200px;" onchange="load_data()">
                            <option value="25" selected>Receivables (Debtors)</option>
                            <option value="26">Payables (Creditors)</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-bold">As Of Date</label>
                        <input type="date" class="form-control" id="as_of_date" value="<?= date('Y-m-d') ?>" onchange="load_data()">
                    </div>
                </div>
                
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable" id="aging_table">
                        <thead class="thead-light">
                            <tr>
                                <th>Ledger Name</th>
                                <th class="text-end">Total Due</th>
                                <th class="text-end">Not Due</th>
                                <th class="text-end">0-30 Days</th>
                                <th class="text-end">30-60 Days</th>
                                <th class="text-end">60-90 Days</th>
                                <th class="text-end">> 90 Days</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Rows will be populated by JS -->
                        </tbody>
                        <tfoot class="fw-bold bg-light">
                            <tr>
                                <td>TOTAL</td>
                                <td class="text-end" id="tbl_total_due">0.00</td>
                                <td class="text-end" id="tbl_not_due">0.00</td>
                                <td class="text-end" id="tbl_0_30">0.00</td>
                                <td class="text-end" id="tbl_30_60">0.00</td>
                                <td class="text-end" id="tbl_60_90">0.00</td>
                                <td class="text-end" id="tbl_90_plus">0.00</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<!-- Drill Down Bill Details Modal -->
<div class="modal fade" id="billsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title">Outstanding Bills: <span id="modal_ledger_name" class="fw-bold"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Ref No</th>
                                <th>Due Date</th>
                                <th class="text-center">Age (Days)</th>
                                <th class="text-end">Balance</th>
                            </tr>
                        </thead>
                        <tbody id="bills_table_body">
                            <!-- Populated by JS -->
                        </tbody>
                        <tfoot class="fw-bold border-top">
                            <tr>
                                <td colspan="4" class="text-end">Total Outstanding:</td>
                                <td class="text-end" id="modal_total_due">0.00</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <div>
                     <button type="button" class="btn btn-primary d-flex align-items-center" id="btn_send_email" onclick="sendEmailReminder()">
                        <i class="ti ti-mail me-2"></i>Send Email Reminder
                    </button>
                </div>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    $(document).ready(() => {
        load_data();
    });

    const load_data = () => {
        const groupId = $('#group_type').val();
        const asOfDate = $('#as_of_date').val();
        
        $('#date_indicator').text(`As of ${moment(asOfDate).format('DD MMM YYYY')}`);

        $.ajax({
            url: "/api/ledger/get_aging_report",
            type: "POST",
            data: {
                GROUP_ID: groupId,
                AS_OF_DATE: asOfDate
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS >= 0) {
                    renderTable(json.RS);
                    updateSummary(json.SUMMARY);
                } else {
                    toastr.error(json.MESSAGE, "Error");
                }
            },
            error: (err) => {
                console.error(err);
                toastr.error("Failed to fetch data", "Error");
            }
        });
    };

    const renderTable = (data) => {
        if ($.fn.DataTable.isDataTable('.datatable')) {
            $('.datatable').DataTable().destroy();
        }

        let html = '';
        if (data.length === 0) {
            html = '<tr><td colspan="7" class="text-center">No outstanding bills found.</td></tr>';
        } else {
            data.forEach(row => {
                // Make name clickable
                html += `<tr>
                    <td>
                        <a href="javascript:void(0);" onclick="showBills(${row.LEDGER_ID}, '${row.LEDGER_NAME}')" class="text-primary fw-bold" title="Click to view details">
                            ${row.LEDGER_NAME}
                        </a>
                        ${row.PHONE ? `<br><small class="text-muted"><i class="ti ti-phone me-1"></i>${row.PHONE}</small>` : ''}
                    </td>
                    <td class="text-end fw-bold">${formatMoney(row.TOTAL_DUE)}</td>
                    <td class="text-end text-success">${formatMoney(row.NOT_DUE)}</td>
                    <td class="text-end">${formatMoney(row.DAYS_0_30)}</td>
                    <td class="text-end">${formatMoney(row.DAYS_30_60)}</td>
                    <td class="text-end text-warning">${formatMoney(row.DAYS_60_90)}</td>
                    <td class="text-end text-danger fw-bold">${formatMoney(row.DAYS_90_PLUS)}</td>
                </tr>`;
            });
        }
        
        $('.datatable tbody').html(html);

    };
    
    // Drill Down Function
    const showBills = (ledgerId, ledgerName) => {
        $('#billsModal').attr('data-ledger-id', ledgerId); // Store for email
        $('#modal_ledger_name').text(ledgerName);
        $('#bills_table_body').html('<tr><td colspan="5" class="text-center">Loading...</td></tr>');
        $('#modal_total_due').text('0.00');
        new bootstrap.Modal(document.getElementById('billsModal')).show();
        
        const asOfDate = $('#as_of_date').val();

        $.ajax({
            url: "/api/ledger/get_outstanding_bills",
            type: "POST",
            data: { LEDGER_ID: ledgerId, AS_OF_DATE: asOfDate },
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS > 0) {
                    renderBills(json.RS);
                } else {
                    $('#bills_table_body').html('<tr><td colspan="5" class="text-center text-muted">No details found</td></tr>');
                }
            }
        });
    };

    const sendEmailReminder = () => {
        const ledgerId = $('#billsModal').attr('data-ledger-id');
        const btn = $('#btn_send_email');
        
        btn.prop('disabled', true).html('<i class="ti ti-loader rotate me-2"></i>Sending...');

        $.ajax({
            url: "/api/ledger/send_reminder",
            type: "POST",
            data: { LEDGER_ID: ledgerId },
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS == 1) {
                    toastr.success("Reminder email has been sent successfully!");
                } else {
                    if(json.MESSAGE == 'LEDGER_EMAIL_NOT_FOUND') {
                        toastr.warning("Customer email address is not configured in Ledger Master.");
                    } else {
                        toastr.error("Failed to send reminder. " + json.MESSAGE);
                    }
                }
                btn.prop('disabled', false).html('<i class="ti ti-mail me-2"></i>Send Email Reminder');
            },
            error: () => {
                toastr.error("Network error while sending email.");
                btn.prop('disabled', false).html('<i class="ti ti-mail me-2"></i>Send Email Reminder');
            }
        });
    };
    
    const renderBills = (bills) => {
        let html = '';
        let total = 0;
        
        bills.forEach(bill => {
            let amount = parseFloat(bill.REF_BALANCE_TOTAL);
            total += Math.abs(amount);
            
            let badgeClass = 'bg-success-transparent';
            if(bill.DAYS_OVERDUE > 90) badgeClass = 'bg-danger-transparent text-danger';
            else if(bill.DAYS_OVERDUE > 60) badgeClass = 'bg-warning-transparent text-warning';
            else if(bill.DAYS_OVERDUE > 30) badgeClass = 'bg-info-transparent text-info';
            
            // Format Dates
            let date = moment(parseInt(bill.LONGDATE)).format('DD-MM-YYYY');
            let dueDate = bill.REF_DUE_DATE > 0 ? moment(parseInt(bill.REF_DUE_DATE)).format('DD-MM-YYYY') : '-';
            
            html += `<tr>
                <td>${date}</td>
                <td><span class="text-dark fw-medium">${bill.VCH_NO}</span><br><small class="text-muted">${bill.REF_TYPE}</small></td>
                <td>${dueDate}</td>
                <td class="text-center">
                    <span class="badge ${badgeClass} border">${bill.DAYS_OVERDUE} Days</span>
                </td>
                <td class="text-end fw-bold">${formatMoney(Math.abs(amount))}</td>
            </tr>`;
        });
        
        $('#bills_table_body').html(html);
        $('#modal_total_due').text(formatMoney(total));
    };

    const updateSummary = (summary) => {
        // Cards
        $('#card_total_due').text(formatCurrency(summary.TOTAL_DUE));
        $('#card_not_due').text(formatCurrency(summary.NOT_DUE));
        $('#card_0_30').text(formatCurrency(summary.DAYS_0_30));
        $('#card_90_plus').text(formatCurrency(summary.DAYS_90_PLUS));

        // Footer
        $('#tbl_total_due').text(formatMoney(summary.TOTAL_DUE));
        $('#tbl_not_due').text(formatMoney(summary.NOT_DUE));
        $('#tbl_0_30').text(formatMoney(summary.DAYS_0_30));
        $('#tbl_30_60').text(formatMoney(summary.DAYS_30_60));
        $('#tbl_60_90').text(formatMoney(summary.DAYS_60_90));
        $('#tbl_90_plus').text(formatMoney(summary.DAYS_90_PLUS));
    };

    const formatMoney = (amount) => {
        return parseFloat(amount).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    };
    
    const formatCurrency = (amount) => {
        return '₹ ' + formatMoney(amount);
    };
</script>
