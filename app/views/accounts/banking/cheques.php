<?php
$header = "Cheque Management (PDC)";
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Cheque Management</h4>
                    <h6>Track Post-Dated Cheques (PDC)</h6>
                </div>
            </div>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" onclick="open_pdc_modal(0)"><i class="ti ti-circle-plus me-1"></i>Register Cheque</a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row">
             <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="dash-count">
                    <div class="dash-counts">
                        <h4 id="lbl_total_in">₹0.00</h4>
                        <h5>Total Incoming (Pending)</h5>
                    </div>
                    <div class="dash-imgs">
                        <i class="ti ti-arrow-down-left"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="dash-count das1">
                    <div class="dash-counts">
                        <h4 id="lbl_total_out">₹0.00</h4>
                        <h5>Total Outgoing (Pending)</h5>
                    </div>
                    <div class="dash-imgs">
                        <i class="ti ti-arrow-up-right"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="dash-count das2">
                    <div class="dash-counts">
                        <h4 id="lbl_total_bounced">₹0.00</h4>
                        <h5>Bounced Cheques (Value)</h5>
                    </div>
                    <div class="dash-imgs">
                        <i class="ti ti-alert-triangle"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="dash-count das3">
                    <div class="dash-counts">
                        <h4 id="lbl_due_today">₹0.00</h4>
                        <h5>Due Today</h5>
                    </div>
                    <div class="dash-imgs">
                        <i class="ti ti-calendar-due"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            
            
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <a href="javascript:void(0);" class="btn-searchset"><i class="ti ti-search fs-14"></i></a>
                        <div id="DataTables_Table_0_filter" class="dataTables_filter">
                            <label> <input type="search" class="form-control form-control-sm" placeholder="Search..." aria-controls="DataTables_Table_0"></label>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center">
                    <div class="dropdown me-2">
                        <select class="form-select" id="filter_status" onchange="load_pdcs(currentType)">
                            <option value="ALL">All Status</option>
                            <option value="PENDING">Pending</option>
                            <option value="CLEARED">Cleared</option>
                        </select>
                    </div>
                </div>
            </div>
            
            
            <div class="card-body">
                <ul class="nav nav-tabs nav-tabs-solid nav-justified">
                    <li class="nav-item"><a class="nav-link active" href="javascript:void(0);" onclick="switchTab(this, 'IN')">Incoming (Received)</a></li>
                    <li class="nav-item"><a class="nav-link" href="javascript:void(0);" onclick="switchTab(this, 'OUT')">Outgoing (Issued)</a></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane show active" id="solid-tab1">
                        <div class="table-responsive">
                            <table class="table datatable" id="pdc_table_in">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Cheque No</th>
                                        <th>Bank (Issuing)</th>
                                        <th>Party</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Register PDC Offcanvas -->
<form id="pdc_form">
    <div class="offcanvas offcanvas-end" id="pdc_offcanvas" style="width: 50% !important;">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white" id="offcanvas_title">Register Cheque</h3>
                <p class="text-light">Manage your PDC details.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <input type="hidden" name="ID" id="PDC_ID" value="0">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Type <span class="text-danger">*</span></label>
                    <select class="form-select" name="TYPE" id="TYPE" required onchange="togglePartyLabel()">
                        <option value="IN">Incoming (Received)</option>
                        <option value="OUT">Outgoing (Issued)</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Cheque Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" name="CHQ_DATE" id="CHQ_DATE" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Cheque No <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="CHQ_NO" id="CHQ_NO" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Issuing Bank Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="BANK_NAME" id="BANK_NAME" placeholder="e.g. HDFC Bank" required>
                </div>
                <div class="col-md-12 mb-3">
                    <label class="form-label" id="lbl_party_ledger">Received From (Ledger) <span class="text-danger">*</span></label>
                    <select class="form-control" name="PARTY_LEDGER_ID" id="PARTY_LEDGER_ID" style="width:100%" required></select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Party Name (On Cheque)</label>
                    <input type="text" class="form-control" name="PARTY_NAME" id="PARTY_NAME" placeholder="As written on Cheque">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Amount <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" class="form-control" name="AMOUNT" id="AMOUNT" required>
                </div>
                <div class="col-md-12 mb-3">
                    <label class="form-label">Notes</label>
                    <textarea class="form-control" name="NOTES" id="NOTES" rows="3"></textarea>
                </div>
            </div>
        </div>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <button type="button" class="btn btn-light w-100" data-bs-dismiss="offcanvas">Close</button>
                </div>
                <div class="col-6">
                    <button type="submit" class="btn btn-primary w-100">Save Cheque</button>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Deposit Modal -->
<div class="modal fade" id="deposit_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Deposit / Clear Cheque</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="DEP_PDC_ID">
                <p>Depositing Cheque: <strong id="DEP_INFO"></strong></p>
                
                <div class="mb-3">
                    <label class="form-label">Deposit Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="DEP_DATE" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" id="lbl_dep_bank">Deposit To Bank Account <span class="text-danger">*</span></label>
                    <select class="form-control" id="DEPOSIT_BANK_ID" style="width:100%"></select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" onclick="confirm_deposit()">Confirm Deposit</button>
            </div>
        </div>
    </div>
</div>

<!-- Bounce Modal -->
<div class="modal fade" id="bounce_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bounce / Cancel Cheque</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="BNC_PDC_ID">
                <p>Bouncing Cheque: <strong id="BNC_INFO"></strong></p>
                
                <div class="mb-3">
                    <label class="form-label">Bounce Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="BNC_DATE" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Bounce Charges (If any)</label>
                    <input type="number" step="0.01" class="form-control" id="BNC_CHARGES" value="0">
                    <small class="text-muted">Amount to be debited to Party</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Income/Charge Ledger (Credit)</label>
                    <select class="form-control" id="BNC_LEDGER_ID" style="width:100%"></select>
                    <small class="text-muted">Select 'Bank Charges' or 'Other Income'</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" onclick="confirm_bounce()">Confirm Bounce</button>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let currentType = 'IN';
    let pdcList = [];
    
    $(document).ready(function() {
        // Init Select2
        $("#BNC_LEDGER_ID").select2({
            dropdownParent: $("#bounce_modal"),
            placeholder: "Select Charge Ledger...",
            ajax: {
                url: '/api/budget/get_ledgers_list', 
                type: 'POST',
                dataType: 'json',
                delay: 250,
                headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
                data: function (params) { return { q: params.term }; }, 
                processResults: function (data) { return { results: data.results }; }
            }
        });

        $("#PARTY_LEDGER_ID").select2({
            dropdownParent: $("#pdc_offcanvas"),
            placeholder: "Select Party...",
            ajax: {
                url: '/api/budget/get_ledgers_list', 
                type: 'POST',
                dataType: 'json',
                delay: 250,
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                data: function (params) { return { q: params.term }; },
                processResults: function (data) { return { results: data.results }; }
            }
        });
        
        $("#DEPOSIT_BANK_ID").select2({
            dropdownParent: $("#deposit_modal"),
            placeholder: "Select Bank Account...",
            ajax: {
                url: '/api/budget/get_ledgers_list', 
                type: 'POST',
                dataType: 'json',
                delay: 250,
                headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
                data: function (params) { return { q: params.term, group: 'Bank Accounts' }; }, 
                processResults: function (data) { return { results: data.results }; }
            }
        });

        load_pdcs('IN');
        load_stats();
        
        // Form Submit
        $("#pdc_form").on("submit", function(e) {
            e.preventDefault();
            let fd = new FormData(this);
            $.ajax({
                url: "/api/banking/save_pdc",
                type: "POST",
                data: fd,
                contentType: false, processData: false,
                headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
                success: function(resp) {
                    let json = JSON.parse(resp);
                    if(json.SUCCESS) {
                        toastr.success(json.MESSAGE);
                        $("#pdc_offcanvas").offcanvas("hide");
                        load_pdcs(currentType);
                    } else {
                        toastr.error(json.MESSAGE);
                    }
                }
            });
        });
    });
    
    function togglePartyLabel() {
        let type = $("#TYPE").val();
        if(type === 'IN') $("#lbl_party_ledger").html('Received From (Ledger) <span class="text-danger">*</span>');
        else $("#lbl_party_ledger").html('Pay To (Ledger) <span class="text-danger">*</span>');
    }
    
    function open_pdc_modal(id) {
        $("#pdc_form")[0].reset();
        $("#PDC_ID").val(0);
        $("#TYPE").val(currentType);
        $("#offcanvas_title").text("Register Cheque");
        togglePartyLabel();
        
        if(id > 0) {
            // Fetch logic or find in local list handled in edit_pdc
        }
        
        $("#pdc_offcanvas").offcanvas("show");
    }

    function switchTab(el, type) {
        $(".nav-tabs .nav-link").removeClass("active");
        $(el).addClass("active");
        load_pdcs(type);
    }

    function load_pdcs(type) {
        currentType = type;
        let status = $("#filter_status").val();
        
        if($.fn.DataTable.isDataTable('#pdc_table_in')) {
            $('#pdc_table_in').DataTable().destroy();
        }
        
        $("#pdc_table_in tbody").html('<tr><td colspan="7" class="text-center">Loading...</td></tr>');
        
        $.ajax({
            url: "/api/banking/get_pdc_list",
            type: "POST",
            data: { TYPE: type, STATUS: status },
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                let rows = "";
                pdcList = json.RS || [];
                
                let pendingTotal = 0;
                
                pdcList.forEach(p => {
                    let stBadge = p.STATUS === 'PENDING' ? '<span class="badge bg-warning">Pending</span>' : '<span class="badge bg-success">Cleared</span>';
                    
                    if(p.STATUS === 'PENDING') pendingTotal += parseFloat(p.AMOUNT);
                    
                    let actions = '';
                    if(p.STATUS === 'PENDING') {
                        // Deposit, Edit, Delete
                        actions = `
                        <div class="d-flex align-items-center">
                            <a class="me-2" href="javascript:void(0);" onclick="open_deposit_modal(${p.ID})" title="Deposit" data-bs-toggle="tooltip"><i class="ti ti-building-bank text-success fs-18"></i></a>
                            <a class="me-2" href="javascript:void(0);" onclick="open_bounce_modal(${p.ID})" title="Bounce/Cancel" data-bs-toggle="tooltip"><i class="ti ti-circle-x text-warning fs-18"></i></a>
                            <a class="me-2" href="javascript:void(0);" onclick="edit_pdc(${p.ID})" title="Edit" data-bs-toggle="tooltip"><i class="ti ti-pencil text-primary fs-18"></i></a>
                            <a class="me-2" href="javascript:void(0);" onclick="delete_pdc(${p.ID})" title="Delete" data-bs-toggle="tooltip"><i class="ti ti-trash text-danger fs-18"></i></a>
                        </div>`;
                    } else if(p.STATUS === 'BOUNCED') {
                        actions = `<small class="text-danger">Bounced</small>`;
                    } else {
                        actions = `<small class="text-muted">Voucher: ${p.VOUCHER_ID || '-'}</small>`;
                    }
                    
                    rows += `<tr>
                        <td>${p.CHQ_DATE}</td>
                        <td>${p.CHQ_NO}</td>
                        <td>${p.BANK_NAME}</td>
                        <td>${p.PARTY_LEDGER_NAME_ACTUAL || p.PARTY_NAME}</td>
                        <td>${parseFloat(p.AMOUNT).toFixed(2)}</td>
                        <td>${stBadge}</td>
                        <td>${actions}</td>
                    </tr>`;
                });
                
                $("#pdc_table_in tbody").html(rows);
                
                // Re-init DataTable with search binding
                let table = $('#pdc_table_in').DataTable({
                    "bFilter": true,
                    "sDom": 't<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>', // Hide default search box, use custom
                    "ordering": true,
                    "language": {
                        search: ' ',
                        searchPlaceholder: "Search",
                        info: "_START_ - _END_ of _TOTAL_",
                        paginate: {
                            next: ' <i class=" fa fa-angle-right"></i>',
                            previous: '<i class="fa fa-angle-left"></i> '
                        },
                    }
                });

                // Bind Custom Search
                $('.search-input input').on('keyup', function () {
                    table.search(this.value).draw();
                });
                
                // Update Badges
                // Update Badges will be handled by load_stats()
            }
        });
    }

    function edit_pdc(id) {
        let p = pdcList.find(x => x.ID == id);
        if(!p) return;
        
        $("#PDC_ID").val(p.ID);
        $("#TYPE").val(p.TYPE);
        togglePartyLabel();
        
        $("#CHQ_DATE").val(p.CHQ_DATE);
        $("#CHQ_NO").val(p.CHQ_NO);
        $("#BANK_NAME").val(p.BANK_NAME);
        
        // Ledger Select2 Pre-population
        let newOption = new Option(p.PARTY_LEDGER_NAME_ACTUAL || p.PARTY_NAME, p.PARTY_LEDGER_ID, true, true);
        $('#PARTY_LEDGER_ID').append(newOption).trigger('change');
        
        $("#PARTY_NAME").val(p.PARTY_NAME);
        $("#AMOUNT").val(p.AMOUNT);
        $("#NOTES").val(p.NOTES);
        
        $("#offcanvas_title").text("Edit Cheque");
        $("#pdc_offcanvas").offcanvas("show");
    }

    function delete_pdc(id) {
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes, delete it!",
            customClass: {
                confirmButton: "btn btn-primary me-3",
                cancelButton: "btn btn-label-secondary"
            },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/banking/delete_pdc",
                    type: "POST",
                    data: { ID: id },
                    headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
                    success: function(resp) {
                        let json = JSON.parse(resp);
                        if(json.SUCCESS) {
                            Swal.fire({
                                icon: "success",
                                title: "Deleted!",
                                text: "The cheque has been deleted.",
                                customClass: { confirmButton: "btn btn-success" }
                            });
                            load_pdcs(currentType);
                        } else {
                            toastr.error(json.MESSAGE);
                        }
                    }
                });
            }
        });
    }
    
    function open_deposit_modal(id) {
        let p = pdcList.find(x => x.ID == id);
        if(!p) return;
        
        $("#DEP_PDC_ID").val(id);
        $("#DEP_INFO").text(`${p.CHQ_NO} - ${p.AMOUNT}`);
        $("#DEP_DATE").val(new Date().toISOString().split('T')[0]);
        
        let lbl = currentType === 'IN' ? 'Deposit To Bank Account <span class="text-danger">*</span>' : 'Pay From Bank Account <span class="text-danger">*</span>';
        $("#lbl_dep_bank").html(lbl);
        
        $("#deposit_modal").modal("show");
    }
    
    function confirm_deposit() {
        let id = $("#DEP_PDC_ID").val();
        let bank = $("#DEPOSIT_BANK_ID").val();
        let date = $("#DEP_DATE").val();
        
        if(!bank) { toastr.warning("Select Bank"); return; }
        
        $.ajax({
            url: "/api/banking/deposit_pdc",
            type: "POST",
            data: { ID: id, DEPOSIT_BANK_ID: bank, DATE: date },
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS) {
                    toastr.success(json.MESSAGE);
                    $("#deposit_modal").modal("hide");
                    load_pdcs(currentType);
                } else {
                    toastr.error(json.MESSAGE);
                }
            }
        });
    }
    function open_bounce_modal(id) {
        let p = pdcList.find(x => x.ID == id);
        if(!p) return;
        
        $("#BNC_PDC_ID").val(id);
        $("#BNC_INFO").text(`${p.CHQ_NO} - ${p.AMOUNT}`);
        $("#BNC_CHARGES").val(0);
        $("#bounce_modal").modal("show");
    }

    function confirm_bounce() {
        let id = $("#BNC_PDC_ID").val();
        let date = $("#BNC_DATE").val();
        let charges = $("#BNC_CHARGES").val();
        let ledger = $("#BNC_LEDGER_ID").val();
        
        if (charges > 0 && !ledger) {
            toastr.warning("Please select a ledger for the charges.");
            return;
        }

        $.ajax({
            url: "/api/banking/bounce_pdc",
            type: "POST",
            data: { ID: id, DATE: date, CHARGES: charges, LEDGER_ID: ledger },
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS) {
                    toastr.success(json.MESSAGE);
                    $("#bounce_modal").modal("hide");
                    load_pdcs(currentType);
                    load_stats();
                } else {
                    toastr.error(json.MESSAGE);
                }
            }
        });
    }
    
    function load_stats() {
        $.ajax({
            url: "/api/banking/get_pdc_stats",
            type: "GET",
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS) {
                    $("#lbl_total_in").text('₹' + json.STATS.TOTAL_IN);
                    $("#lbl_total_out").text('₹' + json.STATS.TOTAL_OUT);
                    $("#lbl_total_bounced").text('₹' + json.STATS.TOTAL_BOUNCED);
                    $("#lbl_due_today").text('₹' + json.STATS.TOTAL_DUE);
                }
            }
        });
    }
</script>
