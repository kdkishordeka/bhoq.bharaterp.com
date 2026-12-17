<?php

$lgl = $data["ledger_groups"];
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo ReportConfig::isRreportConfig($point, $report_config) ? ' checked ' . ' value="1" ' : ' value="0" ';
}
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Recurring Vouchers</h4>
                    <h6>Manage Automated Journal/Payment Templates</h6>
                </div>
            </div>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" onclick="open_template_sidebar(0)"><i class="ti ti-circle-plus me-1"></i>New Template</a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row">
             <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="dash-count">
                    <div class="dash-counts">
                        <h4 id="card_active_templates">0</h4>
                        <h5>Active Templates</h5>
                    </div>
                    <div class="dash-imgs">
                        <i class="ti ti-template"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="dash-count das1">
                    <div class="dash-counts">
                        <h4 id="card_due_vouchers">0</h4>
                        <h5>Due Vouchers</h5>
                    </div>
                    <div class="dash-imgs">
                        <i class="ti ti-alert-circle"></i>
                    </div>
                </div>
            </div>
             <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="dash-count das2">
                    <div class="dash-counts">
                        <h4 id="card_total_due_amount">0.00</h4>
                        <h5>Total Due Amount (Est)</h5>
                    </div>
                    <div class="dash-imgs">
                        <i class="ti ti-currency-dollar"></i>
                    </div>
                </div>
            </div>
             <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="dash-count das3">
                    <div class="dash-counts">
                        <h4 id="card_next_due_date">-</h4>
                        <h5>Next Due Date</h5>
                    </div>
                    <div class="dash-imgs">
                        <i class="ti ti-calendar-event"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                    <div class="search-set">
                        <div class="search-input">
                            <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                        </div>
                    </div>
                    <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                        <button class="btn btn-success btn-sm me-1" onclick="process_selected()"><i class="ti ti-check me-1"></i>Process Selected</button>
                        <button class="btn btn-warning btn-sm" onclick="skip_selected()"><i class="ti ti-player-skip-forward me-1"></i>Skip Selected</button>


                        <div class="layout-hide-box" style="margin-left: 10px;">
                            <a href="javascript:void(0);" class="me-3 layout-box"><i data-feather="layout" class="feather-search"></i></a>

                            <form id="table_cloumns">
                                <div class="layout-drop-item card">
                                    <div class="drop-item-head">
                                        <h5>Want to manage report?</h5>
                                        <p>Please drag and drop your column to reorder your table and enable see option as you want.</p>
                                    </div>
                                    <ul>
                                        <li>
                                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Serial No</span>
                                                <input type="checkbox" id="option0" name="0" data-column="0" class="check" <?= checked(0, $report_config) ?>>
                                                <label for="option0" class="checktoggle">	</label>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Image</span>
                                                <input type="checkbox" id="option1" name="1" data-column="1" class="check" <?= checked(1, $report_config) ?>>
                                                <label for="option1" class="checktoggle">	</label>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Name</span>
                                                <input type="checkbox" id="option2" name="2" data-column="2" class="check" <?= checked(2, $report_config) ?>>
                                                <label for="option2" class="checktoggle">	</label>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Alias</span>
                                                <input type="checkbox" id="option3" name="3" data-column="3" class="check" <?= checked(3, $report_config) ?>>
                                                <label for="option3" class="checktoggle">	</label>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Group</span>
                                                <input type="checkbox" id="option4" name="4" data-column="4" class="check" <?= checked(4, $report_config) ?>>
                                                <label for="option4" class="checktoggle">	</label>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Debit</span>
                                                <input type="checkbox" id="option5" name="5" data-column="5" class="check" <?= checked(5, $report_config) ?>>
                                                <label for="option5" class="checktoggle">	</label>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Credit</span>
                                                <input type="checkbox" id="option6" name="6" data-column="6" class="check" <?= checked(6, $report_config) ?>>
                                                <label for="option6" class="checktoggle">	</label>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                <span class="status-label"><i data-feather="menu" class="feather-menu"></i>CrDr</span>
                                                <input type="checkbox" id="option7" name="7" data-column="7" class="check" <?= checked(7, $report_config) ?>>
                                                <label for="option7" class="checktoggle">	</label>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Balance</span>
                                                <input type="checkbox" id="option8" name="8" data-column="8" class="check" <?= checked(8, $report_config) ?>>
                                                <label for="option8" class="checktoggle">	</label>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Outstanding</span>
                                                <input type="checkbox" id="option9" name="9" data-column="9" class="check" <?= checked(9, $report_config) ?>>
                                                <label for="option9" class="checktoggle">	</label>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Actions</span>
                                                <input type="checkbox" id="option10" name="10" data-column="10" class="check" <?= checked(10, $report_config) ?>>
                                                <label for="option10" class="checktoggle">	</label>
                                            </div>
                                        </li>
                                        <li>
                                            <button type="submit" class="btn btn-submit w-100" id="btn_column_datasets">Submit</button>
                                        </li>
                                    </ul>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <ul class="nav nav-tabs nav-tabs-solid nav-justified mb-3">
                    <li class="nav-item"><a class="nav-link active" href="javascript:void(0);" onclick="switchTab(this, 'TEMPLATES')">Recurring Templates <span class="badge bg-primary ms-1" id="lbl_active_templates">0</span></a></li>
                    <li class="nav-item"><a class="nav-link" href="javascript:void(0);" onclick="switchTab(this, 'DUE')">Due Vouchers <span class="badge bg-danger ms-1" id="lbl_due_vouchers">0</span></a></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane show active" id="solid-tab1">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="recurring_table">
                                <thead class="thead-light">
                                    <tr id="table_head_row">
                                        <!-- Dynamic Header -->
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                </div> <!-- End Tab Content -->
            </div>
        </div>
    </div>


<form id="template_form">
    <div class="offcanvas offcanvas-end" id="template_offcanvas" style="width: 50% !important;">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white" id="offcanvas_title">New Template</h3>
                <p class="text-light">Configure recurring voucher details.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <input type="hidden" name="ID" id="TEMPLATE_ID" value="0">
            <div class="row">
                <div class="col-md-12 mb-3">
                    <label class="form-label">Template Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="TEMPLATE_NAME" id="TEMPLATE_NAME" placeholder="e.g. Monthly Rent" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Frequency <span class="text-danger">*</span></label>
                    <select class="form-select" name="FREQUENCY" id="FREQUENCY" required>
                        <option value="MONTHLY">Monthly</option>
                        <option value="WEEKLY">Weekly</option>
                        <option value="QUARTERLY">Quarterly</option>
                        <option value="YEARLY">Yearly</option>
                        <option value="DAILY">Daily</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Next Due Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" name="NEXT_DUEDATE" id="NEXT_DUEDATE" required>
                </div>
                
                <h6 class="mb-3 mt-2 text-primary">Voucher Details</h6>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Voucher Type <span class="text-danger">*</span></label>
                    <select class="form-select" name="VCH_TYPE" id="VCH_TYPE" required>
                        <option value="JOURNAL">Journal Voucher</option>
                        <option value="PAYMENT">Payment Voucher</option>
                        <option value="RECEIPT">Receipt Voucher</option>
                    </select>
                </div>
                 <div class="col-md-6 mb-3">
                    <label class="form-label">Amount <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" class="form-control" name="AMOUNT" id="AMOUNT" required>
                </div>
                
                <div class="col-md-12 mb-3">
                    <label class="form-label">Debit Ledger <span class="text-danger">*</span></label>
                    <select class="form-control" name="DR_LEDGER_ID" id="DR_LEDGER_ID" style="width:100%" required></select>
                </div>
                <div class="col-md-12 mb-3">
                    <label class="form-label">Credit Ledger <span class="text-danger">*</span></label>
                    <select class="form-control" name="CR_LEDGER_ID" id="CR_LEDGER_ID" style="width:100%" required></select>
                </div>
                
                <div class="col-md-12 mb-3">
                    <label class="form-label">Narration</label>
                    <textarea class="form-control" name="NARRATION" id="NARRATION" rows="2"></textarea>
                    <small class="text-muted">Use {MONTH} or {YEAR} placeholders for dynamic narration.</small>
                </div>
                
                 <div class="col-md-12 mb-3 form-check form-switch ms-3">
                    <input class="form-check-input" type="checkbox" id="IS_ACTIVE" name="IS_ACTIVE" checked value="1">
                    <label class="form-check-label" for="IS_ACTIVE">Active</label>
                </div>
            </div>
        </div>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <button type="button" class="btn btn-light w-100" data-bs-dismiss="offcanvas">Close</button>
                </div>
                <div class="col-6">
                    <button type="submit" class="btn btn-primary w-100">Save Template</button>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let currentTab = 'TEMPLATES';
    let templateList = [];
    let dueList = [];

    $(document).ready(function() {
        // Init Select2
        $("#DR_LEDGER_ID, #CR_LEDGER_ID").select2({
            dropdownParent: $("#template_offcanvas"),
            placeholder: "Select Ledger...",
            ajax: {
                url: '/api/budget/get_ledgers_list', 
                type: 'POST',
                dataType: 'json',
                delay: 250,
                headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
                data: function (params) { return { q: params.term }; },
                processResults: function (data) { return { results: data.results }; }
            }
        });
        
        load_data('TEMPLATES');
        
        $("#template_form").on("submit", function(e) {
            e.preventDefault();
            // Handle Checkbox value manually if needed, or serialize handles it if checked
            // But if unchecked, IS_ACTIVE is missing. Fix:
            let data = $(this).serializeArray();
            if(!$("#IS_ACTIVE").is(":checked")) {
                data.push({name: "IS_ACTIVE", value: 0});
            }
            
            $.ajax({
                url: "/api/financial/save_recurring_template",
                type: "POST",
                data: data,
                headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
                success: function(resp) {
                    let json = JSON.parse(resp);
                    if(json.SUCCESS) {
                        toastr.success(json.MESSAGE);
                        $("#template_offcanvas").offcanvas("hide");
                        load_data('TEMPLATES');
                    } else {
                        toastr.error(json.MESSAGE);
                    }
                }
            });
        });
    });
    
    function switchTab(el, tab) {
        $(".nav-tabs .nav-link").removeClass("active");
        $(el).addClass("active");
        load_data(tab);
    }
    
    function load_data(tab) {
        currentTab = tab;
        $("#bulk_actions").hide();
        

        $("#recurring_table tbody").html('<tr><td colspan="8" class="text-center">Loading...</td></tr>');
        
        let url = (tab === 'TEMPLATES') ? "/api/financial/get_recurring_templates" : "/api/financial/get_due_recurring_vouchers";
        
        // Header Setup
        let head = "";
        if(tab === 'TEMPLATES') {
            head = `<th>Name</th><th>Freq</th><th>Next Due</th><th>Type</th><th>Amount</th><th>Status</th><th>Action</th>`;
        } else {
             head = `<th style="width:30px;"><input type="checkbox" id="chk_all" onchange="$('.chk_voucher').prop('checked', this.checked)"></th><th>Name</th><th>Freq</th><th>Due Date</th><th>Type</th><th>Amount</th><th>Narration</th><th style="width:15px;">Action</th>`;
             $("#bulk_actions").show();
        }
        $("#table_head_row").html(head);
        
        $.ajax({
            url: url,
            type: "POST",
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                // Race Condition Check
                if(tab !== currentTab) return;
                
                try {
                    let json = JSON.parse(resp);
                    let rows = "";
                    let list = json.RS || [];
                    
                    if(tab === 'TEMPLATES') {
                        let active = list.filter(function(x) { return x.IS_ACTIVE == 1; });
                        let activeCount = active.length;
                        $("#lbl_active_templates").text(activeCount);
                        $("#card_active_templates").text(activeCount);
                        
                        // Calculate Due Metrics from Templates
                        let today = new Date().toISOString().split('T')[0];
                        let dueItems = active.filter(x => x.NEXT_DUEDATE <= today);
                        $("#card_due_vouchers").text(dueItems.length);
                        
                        let totalDue = dueItems.reduce((sum, x) => sum + parseFloat(x.AMOUNT || 0), 0);
                        $("#card_total_due_amount").text(totalDue.toFixed(2));
                        
                        if(active.length > 0) {
                             let sorted = active.sort((a,b) => new Date(a.NEXT_DUEDATE) - new Date(b.NEXT_DUEDATE));
                             $("#card_next_due_date").text(sorted[0].NEXT_DUEDATE);
                        }
                    }

                    if(tab === 'DUE') {
                         $("#lbl_due_vouchers").text(list.length);
                         $("#card_due_vouchers").text(list.length);
                         let totalDue = list.reduce((sum, x) => sum + parseFloat(x.AMOUNT || 0), 0);
                         $("#card_total_due_amount").text(totalDue.toFixed(2));
                         
                         dueList = list;
                    } else {
                         templateList = list;
                    }
    
                    if(list.length === 0) {
                         // Empty list - DataTables handles "No data" automatically
                         rows = "";
                    } else {
                        list.forEach(item => {
                            let amt = parseFloat(item.AMOUNT || 0).toFixed(2);
                            let actions = "";
                            
                            if(tab === 'TEMPLATES') {
                                let st = (item.IS_ACTIVE == 1) ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>';
                                actions = `
                                    <a href="javascript:void(0);" onclick="open_template_sidebar(${item.ID})" class="me-2"><i class="ti ti-pencil text-primary"></i></a>
                                    <a href="javascript:void(0);" onclick="delete_template(${item.ID})"><i class="ti ti-trash text-danger"></i></a>
                                `;
                                rows += `<tr>
                                    <td>${item.TEMPLATE_NAME || '-'}</td>
                                    <td>${item.FREQUENCY || '-'}</td>
                                    <td>${item.NEXT_DUEDATE || '-'}</td>
                                    <td>${item.VCH_TYPE || '-'}</td>
                                    <td>${amt}</td>
                                    <td>${st}</td>
                                    <td>${actions}</td>
                                </tr>`;
                            } else {
                                // Due Vouchers - Editable Amount & Checkbox
                                actions = `
                                    <button class="btn btn-sm btn-primary me-1" onclick="skip_voucher(${item.ID})" title="Skip"><i class="ti ti-player-skip-forward"></i></button>
                                    <button class="btn btn-sm btn-success" onclick="process_voucher(${item.ID})"><i class="ti ti-check"></i></button>
                                `;
                                rows += `<tr>
                                    <td><input type="checkbox" class="chk_voucher" value="${item.ID}"></td>
                                    <td>${item.TEMPLATE_NAME || '-'}</td>
                                    <td>${item.FREQUENCY || '-'}</td>
                                    <td class="text-danger fw-bold">${item.NEXT_DUEDATE || '-'}</td>
                                    <td>${item.VCH_TYPE || '-'}</td>
                                    <td><input type="number" step="0.01" class="form-control form-control-sm" id="amt_${item.ID}" value="${amt}" style="width: 100px;" onkeydown="if(event.key==='Enter') process_voucher(${item.ID})"></td>
                                    <td>${item.NARRATION || ''}</td>
                                    <td>${actions}</td>
                                </tr>`;
                            }
                        });
                    }
                    
                    $("#recurring_table tbody").html(rows);

                    
                } catch(e) {
                    $("#recurring_table tbody").html('<tr><td colspan="8" class="text-center text-danger">Error rendering data: ' + e.message + '</td></tr>');
                }
            }
        });
    }
    
    // Keyboard Shortcuts
    document.addEventListener('keydown', function(e) {
        // Alt + N : New Template
        if (e.altKey && e.key === 'n') {
            e.preventDefault();
            open_template_sidebar(0);
        }
        // Alt + 1 : Templates Tab
        if (e.altKey && e.key === '1') {
            switchTab($('.nav-link')[0], 'TEMPLATES');
        }
        // Alt + 2 : Due Vouchers Tab
        if (e.altKey && e.key === '2') {
            switchTab($('.nav-link')[1], 'DUE');
        }
    });

    function open_template_sidebar(id) {
        $("#template_form")[0].reset();
        $("#TEMPLATE_ID").val(0);
        $("#offcanvas_title").text("New Template");
        $("#IS_ACTIVE").prop("checked", true);
        
        if(id > 0) {
            // Edit logic in JS using templateList cache
             let t = templateList.find(x => x.ID == id);
             if(t) {
                 $("#TEMPLATE_ID").val(t.ID);
                 $("#TEMPLATE_NAME").val(t.TEMPLATE_NAME);
                 $("#FREQUENCY").val(t.FREQUENCY);
                 $("#NEXT_DUEDATE").val(t.NEXT_DUEDATE);
                 $("#VCH_TYPE").val(t.VCH_TYPE);
                 $("#AMOUNT").val(t.AMOUNT);
                 $("#NARRATION").val(t.NARRATION);
                 $("#IS_ACTIVE").prop("checked", t.IS_ACTIVE == 1);
                 
                 // Prepop Select2
                 let drOpt = new Option(t.DR_LEDGER_NAME || t.DR_LEDGER_ID, t.DR_LEDGER_ID, true, true);
                 $("#DR_LEDGER_ID").append(drOpt).trigger('change');
                 
                 let crOpt = new Option(t.CR_LEDGER_NAME || t.CR_LEDGER_ID, t.CR_LEDGER_ID, true, true);
                 $("#CR_LEDGER_ID").append(crOpt).trigger('change');
                 
                 $("#offcanvas_title").text("Edit Template");
             }
        }
        $("#template_offcanvas").offcanvas("show");
        
        // Auto-Focus
        setTimeout(() => { $("#TEMPLATE_NAME").focus(); }, 300);
    }
    

    function delete_template(id) {
         if(!confirm("Delete this template?")) return;
         $.ajax({
             url: "/api/financial/delete_recurring_template",
             type: "POST",
             data: { ID: id },
             headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
             success: function(r) { load_data('TEMPLATES'); }
         });
    }

    function process_voucher(id) {
        let amount = $("#amt_" + id).val();
        if(!amount || amount <= 0) {
            toastr.warning("Please enter a valid amount");
            return;
        }

        if(!confirm("Process this recurring voucher for " + amount + "?")) return;
        
        $.ajax({
            url: "/api/financial/process_recurring_voucher",
            type: "POST",
            data: { ID: id, OVERRIDE_AMOUNT: amount },
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS) {
                    toastr.success(json.MESSAGE);
                    load_data('DUE');
                } else {
                    toastr.error(json.MESSAGE);
                }
            }
        });
    }
    
    function skip_voucher(id) {
         if(!confirm("Skip this occurrence? due date will advance.")) return;
         $.ajax({
             url: "/api/financial/skip_recurring_voucher",
             type: "POST",
             data: { ID: id },
             headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
             success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS) {
                    toastr.success(json.MESSAGE);
                    load_data('DUE');
                } else {
                    toastr.error(json.MESSAGE);
                }
             }
         });
    }

    // Bulk Functions
    async function process_selected() {
        let ids = [];
        $('.chk_voucher:checked').each(function() { ids.push($(this).val()); });
        if(ids.length === 0) { toastr.warning("Select check items"); return; }
        
        if(!confirm("Process " + ids.length + " vouchers?")) return;
        
        let successCount = 0;
        for(let id of ids) {
            let amt = $("#amt_" + id).val();
            // Call API sequentially (await)
            await new Promise(resolve => {
                $.ajax({
                    url: "/api/financial/process_recurring_voucher",
                    type: "POST",
                    data: { ID: id, OVERRIDE_AMOUNT: amt },
                    headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
                    success: function(r) { 
                        try { if(JSON.parse(r).SUCCESS) successCount++; } catch(e){}
                        resolve(); 
                    },
                    error: function() { resolve(); }
                });
            });
        }
        toastr.success("Processed " + successCount + " vouchers.");
        load_data('DUE');
    }

    async function skip_selected() {
        let ids = [];
        $('.chk_voucher:checked').each(function() { ids.push($(this).val()); });
        if(ids.length === 0) { toastr.warning("Select check items"); return; }
        
        if(!confirm("Skip " + ids.length + " vouchers?")) return;
        
        let successCount = 0;
        for(let id of ids) {
             await new Promise(resolve => {
                $.ajax({
                    url: "/api/financial/skip_recurring_voucher",
                    type: "POST",
                    data: { ID: id },
                    headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
                    success: function(r) { 
                        try { if(JSON.parse(r).SUCCESS) successCount++; } catch(e){}
                        resolve(); 
                    },
                    error: function() { resolve(); }
                });
            });
        }
        toastr.success("Skipped " + successCount + " vouchers.");
        load_data('DUE');
    }
</script>
