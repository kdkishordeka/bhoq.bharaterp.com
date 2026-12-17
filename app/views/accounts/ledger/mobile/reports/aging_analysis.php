<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper pb-5">
    <!-- Header -->
    <div class="bg-primary p-4 pb-5 rounded-bottom-5 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="text-white fw-bold mb-0">Outstanding</h4>
            <div class="dropdown">
                <button class="btn btn-white-20 rounded-pill btn-sm text-white border-0" type="button" data-bs-toggle="dropdown">
                    <i class="ti ti-dots-vertical"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                    <li><a class="dropdown-item" href="javascript:void(0);" onclick="load_data()"><i class="ti ti-refresh me-2 text-primary"></i>Refresh</a></li>
                    <li><a class="dropdown-item" href="javascript:void(0);" onclick="window.print()"><i class="ti ti-printer me-2 text-dark"></i>Print</a></li>
                </ul>
            </div>
        </div>
        
        <!-- Filter Controls -->
        <div class="bg-white rounded-4 p-3 shadow-lg mx-auto" style="max-width: 320px;">
            <div class="mb-2">
                <select class="form-select border-light rounded-pill small fw-bold" id="group_type" onchange="load_data()">
                    <option value="25" selected>Receivables (Debtors)</option>
                    <option value="26">Payables (Creditors)</option>
                </select>
            </div>
            <div class="input-group input-group-sm border rounded-pill px-2">
                <span class="input-group-text bg-transparent border-0"><i class="ti ti-calendar text-primary"></i></span>
                <input type="date" class="form-control border-0 bg-transparent" id="as_of_date" value="<?= date('Y-m-d') ?>" onchange="load_data()" style="font-size: 13px;">
            </div>
        </div>
    </div>

    <div class="container-fluid" style="margin-top: -30px;">
        <!-- Summary Dashboard -->
        <div class="card border-0 shadow rounded-4 overflow-hidden mb-4" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);">
            <div class="card-body p-3 text-white">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <div class="text-white-50 extra-small fw-bold uppercase">TOTAL OUTSTANDING</div>
                        <h2 class="fw-bold mb-0 text-white" id="card_total_due">₹ 0</h2>
                    </div>
                    <div class="bg-white-20 rounded-circle p-3">
                         <i class="ti ti-wallet fs-24"></i>
                    </div>
                </div>
                <div class="row g-2 text-center border-top border-white-20 pt-3">
                    <div class="col-6 border-end border-white-20">
                        <div class="text-white-50 extra-small uppercase">Not Due</div>
                        <h6 class="fw-bold mb-0" id="card_not_due">₹ 0</h6>
                    </div>
                    <div class="col-6">
                        <div class="text-white-50 extra-small uppercase">Over 90 Days</div>
                        <h6 class="fw-bold mb-0 text-danger-subtle" id="card_90_plus">₹ 0</h6>
                    </div>
                </div>
            </div>
        </div>

        <!-- Aging Search -->
        <div class="mb-3 px-1">
             <div class="input-group input-group-sm rounded-pill bg-white shadow-sm border p-1">
                  <span class="input-group-text bg-transparent border-0 text-muted"><i class="ti ti-search"></i></span>
                  <input type="text" class="form-control border-0 bg-transparent" placeholder="Search party..." id="partySearch" onkeyup="filterParties()">
             </div>
        </div>

        <!-- Parties List -->
        <div id="parties_list" class="vstack gap-2 mb-5">
             <div class="p-5 text-center text-muted">Analyzing balances...</div>
        </div>
    </div>

    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<!-- Bottom Modal for Details -->
<div class="modal fade" id="billsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content border-0 rounded-top-5">
            <div class="modal-header border-0 bg-light-subtle rounded-top-5 py-3">
                <div class="w-100 text-center">
                    <div class="bg-gray-300 rounded-pill mx-auto mb-3" style="width: 40px; height: 5px;"></div>
                    <h5 class="modal-title fw-bold" id="modal_ledger_name">Ledger Name</h5>
                    <p class="extra-small text-muted mb-0">Outstanding Bill Registry</p>
                </div>
                <button type="button" class="btn-close d-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" style="max-height: 70vh; overflow-y: auto;">
                 <div class="vstack gap-0" id="bills_list">
                      <!-- Bills Injected Here -->
                 </div>
            </div>
            <div class="modal-footer border-0 p-3 bg-light vstack gap-2">
                 <div class="d-flex justify-content-between w-100 align-items-center">
                      <span class="text-muted small">Total Due:</span>
                      <h5 class="fw-bold text-dark mb-0" id="modal_total_due">₹ 0</h5>
                 </div>
                 <button type="button" class="btn btn-primary w-100 rounded-pill py-3 shadow" id="btn_send_email" onclick="sendEmailReminder()">
                    <i class="ti ti-mail me-2"></i>Send Email Reminder
                 </button>
                 <button type="button" class="btn btn-outline-secondary w-100 rounded-pill py-2" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
    body { background-color: #f7f9fc !important; }
    .bg-white-20 { background: rgba(255, 255, 255, 0.2); }
    .bg-white-10 { background: rgba(255, 255, 255, 0.1); }
    .rounded-bottom-5 { border-bottom-left-radius: 30px !important; border-bottom-right-radius: 30px !important; }
    .rounded-top-5 { border-top-left-radius: 25px !important; border-top-right-radius: 25px !important; }
    .extra-small { font-size: 10px; }
    .uppercase { text-transform: uppercase; }
    .party-card { transition: 0.2s; border-radius: 12px; }
    .party-card:active { transform: scale(0.98); background: #f0f0f0; }
    .aging-pill { font-size: 10px; padding: 2px 8px; border-radius: 6px; font-weight: 600; }
    .bg-gray-300 { background-color: #dee2e6; }
    .bill-item { border-bottom: 1px solid #f0f0f0; padding: 15px; }
</style>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let allParties = [];

    $(document).ready(() => {
        load_data();
    });

    const load_data = () => {
        const groupId = $('#group_type').val();
        const asOfDate = $('#as_of_date').val();

        $.ajax({
            url: "/api/ledger/get_aging_report",
            type: "POST",
            data: { GROUP_ID: groupId, AS_OF_DATE: asOfDate },
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS >= 0) {
                    allParties = json.RS;
                    renderParties(allParties);
                    updateSummary(json.SUMMARY);
                }
            }
        });
    };

    const updateSummary = (summary) => {
        $('#card_total_due').text('₹ ' + formatMoney(summary.TOTAL_DUE));
        $('#card_not_due').text('₹ ' + formatMoney(summary.NOT_DUE));
        $('#card_90_plus').text('₹ ' + formatMoney(summary.DAYS_90_PLUS));
    };

    const renderParties = (data) => {
        let html = '';
        if (data.length === 0) {
            html = '<div class="p-5 text-center text-muted small">No outstanding matches found.</div>';
        } else {
            data.forEach(p => {
                html += `
                <div class="card party-card border-0 shadow-sm mb-2" onclick="showBills(${p.LEDGER_ID}, '${p.LEDGER_NAME.replace(/'/g, "\\'")}')">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                             <div class="text-truncate" style="max-width: 70%;">
                                  <h6 class="mb-0 fw-bold text-dark text-truncate">${p.LEDGER_NAME}</h6>
                                  <a href="tel:${p.PHONE}" class="extra-small text-primary text-decoration-none" onclick="event.stopPropagation()">${p.PHONE || 'No contact'}</a>
                             </div>
                             <div class="text-end">
                                  <span class="fw-bold text-dark">₹ ${formatMoney(p.TOTAL_DUE)}</span>
                             </div>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                             <div class="aging-pill bg-light text-muted">0-30: ₹ ${formatMoney(p.DAYS_0_30)}</div>
                             ${p.DAYS_90_PLUS > 0 ? `<div class="aging-pill bg-danger-subtle text-danger">90+: ₹ ${formatCurShort(p.DAYS_90_PLUS)}</div>` : ''}
                        </div>
                    </div>
                </div>`;
            });
        }
        $('#parties_list').html(html);
    };

    const showBills = (ledgerId, ledgerName) => {
        $('#billsModal').attr('data-ledger-id', ledgerId); // Store for email
        $('#modal_ledger_name').text(ledgerName);
        $('#bills_list').html('<div class="p-5 text-center text-muted">Loading bills...</div>');
        $('#modal_total_due').text('₹ 0');
        
        const myModal = new bootstrap.Modal(document.getElementById('billsModal'));
        myModal.show();
        
        $.ajax({
            url: "/api/ledger/get_outstanding_bills",
            type: "POST",
            data: { LEDGER_ID: ledgerId, AS_OF_DATE: $('#as_of_date').val() },
            headers: { 'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS > 0) {
                    renderBills(json.RS);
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
            headers: { 'Authorization': `Bearer <?= Session::getAppKey() ?>`, 'mid': `<?= Session::getCompanyId() ?>`, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS == 1) {
                    toastr.success("Reminder sent!");
                } else {
                    toastr.error(json.MESSAGE);
                }
                btn.prop('disabled', false).html('<i class="ti ti-mail me-2"></i>Send Email Reminder');
            },
            error: () => {
                toastr.error("Network error.");
                btn.prop('disabled', false).html('<i class="ti ti-mail me-2"></i>Send Email Reminder');
            }
        });
    };

    const renderBills = (bills) => {
        let html = '';
        let total = 0;
        bills.forEach(b => {
            let amt = Math.abs(parseFloat(b.REF_BALANCE_TOTAL));
            total += amt;
            let date = moment(parseInt(b.LONGDATE)).format('DD MMM');
            let color = b.DAYS_OVERDUE > 60 ? 'text-danger' : (b.DAYS_OVERDUE > 0 ? 'text-warning' : 'text-success');

            html += `
            <div class="bill-item d-flex justify-content-between align-items-center">
                 <div>
                      <span class="fw-bold d-block text-dark small">${b.VCH_NO}</span>
                      <small class="text-muted extra-small">${date} • ${b.REF_TYPE}</small>
                 </div>
                 <div class="text-end">
                      <span class="fw-bold d-block small">₹ ${formatMoney(amt)}</span>
                      <span class="extra-small ${color} fw-bold">${b.DAYS_OVERDUE} Days</span>
                 </div>
            </div>`;
        });
        $('#bills_list').html(html);
        $('#modal_total_due').text('₹ ' + formatMoney(total));
    };

    const filterParties = () => {
        const query = $('#partySearch').val().toLowerCase();
        const filtered = allParties.filter(p => p.LEDGER_NAME.toLowerCase().includes(query));
        renderParties(filtered);
    };

    const formatMoney = (val) => {
        return parseFloat(val).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    };

    const formatCurShort = (val) => {
        if(val >= 100000) return (val/100000).toFixed(1) + 'L';
        if(val >= 1000) return (val/1000).toFixed(1) + 'K';
        return val;
    };
</script>
