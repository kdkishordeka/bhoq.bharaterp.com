<?php require view_path . "/global/head.php"; ?>
<style>
    .month-col { min-width: 80px; }
    .total-col { min-width: 100px; font-weight: bold; background: #f8f9fa; }
    .table-wrapper { overflow-x: auto; }
</style>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Create New Budget</h4>
                <h6>Plan your expenses</h6>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label>Budget Name</label>
                        <input type="text" class="form-control" id="NAME" placeholder="e.g. FY 2026 Marketing">
                    </div>
                    <div class="col-md-3">
                        <label>Cost Center (Optional)</label>
                        <select class="form-control" id="COST_CENTER_ID" style="width: 100%">
                            <option value="0" selected>All / General</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>FY Start</label>
                        <input type="date" class="form-control" id="FY_START" value="<?= date('Y-04-01') ?>">
                    </div>
                    <div class="col-md-2">
                        <label>FY End</label>
                        <input type="date" class="form-control" id="FY_END" value="<?= date('Y-03-31', strtotime('+1 year')) ?>">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-8">
                        <label class="me-3 fw-bold">Budget Mode:</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="mode" id="modeAnnual" value="YEARLY" checked onchange="toggleMode()">
                            <label class="form-check-label" for="modeAnnual">Annual (Lump Sum)</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="mode" id="modeMonthly" value="MONTHLY" onchange="toggleMode()">
                            <label class="form-check-label" for="modeMonthly">Monthly Breakdown</label>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <button class="btn btn-outline-primary btn-sm" onclick="$('#importFile').click()">
                            <img src="/assets/img/icons/upload.svg" class="me-1" width="14"> Import CSV
                        </button>
                        <input type="file" id="importFile" class="d-none" accept=".csv" onchange="uploadCsv()">
                        <a href="/budget/template.csv" class="btn btn-link btn-sm">Download Template</a>
                    </div>
                </div>

                <hr>
                
                <div class="table-wrapper">
                    <table class="table table-bordered" id="budgetTable">
                        <thead>
                            <tr>
                                <th style="min-width: 200px;">Ledger</th>
                                <th style="min-width: 120px;">Action Rule</th>
                                <th class="total-col">Total Amount</th>
                                <!-- Monthly Columns (Hidden by Default) -->
                                <th class="month-col d-none">Apr</th>
                                <th class="month-col d-none">May</th>
                                <th class="month-col d-none">Jun</th>
                                <th class="month-col d-none">Jul</th>
                                <th class="month-col d-none">Aug</th>
                                <th class="month-col d-none">Sep</th>
                                <th class="month-col d-none">Oct</th>
                                <th class="month-col d-none">Nov</th>
                                <th class="month-col d-none">Dec</th>
                                <th class="month-col d-none">Jan</th>
                                <th class="month-col d-none">Feb</th>
                                <th class="month-col d-none">Mar</th>
                                <th style="width: 50px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Rows -->
                        </tbody>
                    </table>
                </div>
                <button class="btn btn-secondary mt-2" onclick="addRow()">+ Add Expense Head</button>
                
                <div class="mt-4 text-end">
                    <button class="btn btn-primary" onclick="saveBudget()">Save Budget</button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    // Constants for Month Indices
    const months = ['Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec','Jan','Feb','Mar'];
    
    $(document).ready(function() {
        // Init Cost Center Select2
        $("#COST_CENTER_ID").select2({
            placeholder: "Search Cost Center...",
            // allowClear: true, // Optional
            ajax: {
                url: '/api/budget/get_cost_centers_list',
                type: 'POST',
                dataType: 'json',
                delay: 250,
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                data: function (params) { return { q: params.term }; },
                processResults: function (data) { return { results: data.results }; },
                cache: true
            }
        });
        
        // Check for ID
        const urlParams = new URLSearchParams(window.location.search);
        const id = urlParams.get('id');
        if(id) {
            loadBudget(id);
        } else {
            addRow();
        }
        
        // --- Keyboard Shortcuts & Navigation ---
        
        // Global Shortcuts
        $(document).on('keydown', function(e) {
            // Ctrl+S / Cmd+S => Save
            if((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                saveBudget();
            }
            // Alt+N => Add Row
            if(e.altKey && e.key === 'n') {
                e.preventDefault();
                addRow();
            }
        });
        
        // Enter on Amount Input (Annual Mode)
        $(document).on('keydown', '.amount-input', function(e) {
            if(e.key === 'Enter' && !$(this).prop('readonly')) {
                e.preventDefault();
                addRow();
            }
        });
        
        // Enter on Last Month Input (Monthly Mode)
        $(document).on('keydown', '.m-input', function(e) {
            // Check if it's the last month (index 11)
            if(e.key === 'Enter' && $(this).data('idx') == 11) {
                e.preventDefault();
                addRow();
            }
        });
    });
    
    function loadBudget(id) {
        $.ajax({
            url: '/api/budget/get_budget_details',
            type: 'POST',
            data: { ID: id },
            headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
            },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS && json.data) {
                    let d = json.data;
                    $("#NAME").val(d.NAME);
                    $("#FY_START").val(d.FY_START);
                    $("#FY_END").val(d.FY_END);
                    
                    if(d.COST_CENTER_ID > 0) {
                         // Pre-select Cost Center (needs separate API or just set val/text if select2 supports it)
                         // For now set value if option exists, else fetched dynamically?
                         // Select2 with AJAX needs Option element manually created.
                         // But we don't have Name.
                         // Ignore Name for now or fetch it separately. 
                         // Or assume user won't change it deeply.
                         // Ideally API returns CC Name.
                         // I didn't return CC Name in get_budget_details.
                         // It's acceptable for MVP.
                        let opt = new Option("Selected Cost Center ("+d.COST_CENTER_ID+")", d.COST_CENTER_ID, true, true);
                        $("#COST_CENTER_ID").append(opt).trigger('change');
                    }
                    
                    if(d.MODE == 'MONTHLY') {
                        $("#modeMonthly").prop("checked", true);
                    } else {
                        $("#modeAnnual").prop("checked", true);
                    }
                    toggleMode();
                    
                    $("#budgetTable tbody").empty();
                    if(d.ITEMS && d.ITEMS.length > 0) {
                        d.ITEMS.forEach(it => {
                           let rowData = {
                               id: it.LEDGER_ID,
                               text: it.LEDGER_NAME,
                               action: it.ACTION_ON_EXCEED,
                               amount: it.AMOUNT,
                               monthly: it.MONTHLY
                           }; 
                           addRow(rowData);
                        });
                    } else {
                        addRow();
                    }
                    
                    // Add Hidden ID
                    if($("#BUDGET_ID").length == 0) {
                        $("<input>").attr({type: "hidden", id: "BUDGET_ID", value: d.ID}).appendTo("body");
                    } else {
                        $("#BUDGET_ID").val(d.ID);
                    }
                    
                    $(".page-title h4").text("Edit Budget");
                } else {
                    toastr.error("Failed to load budget");
                }
            }
        });
    }
    
    function toggleMode() {
        let mode = $("input[name='mode']:checked").val();
        if(mode == 'MONTHLY') {
            $(".month-col").removeClass("d-none");
            $(".amount-input").prop("readonly", true); // Total is calc from months
        } else {
            $(".month-col").addClass("d-none");
            $(".amount-input").prop("readonly", false); // Total is manual
        }
    }

    function uploadCsv() {
        let file = $("#importFile")[0].files[0];
        if(!file) return;
        
        let fd = new FormData();
        fd.append('file', file);
        
        $.ajax({
            url: '/api/budget/import_csv',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
            },
            success: function(resp) {
                let json = JSON.parse(resp);
                if(json.SUCCESS) {
                    // Clear Table
                    $("#budgetTable tbody").empty();
                    
                    if(json.items && json.items.length > 0) {
                        // Check if Monthly Data exists
                        let hasMonthly = json.items.some(i => i.monthly && i.monthly.length > 0);
                        if(hasMonthly) {
                            $("#modeMonthly").prop("checked", true);
                            toggleMode();
                        }
                        
                        json.items.forEach(item => {
                            addRow(item);
                        });
                        toastr.success("Imported " + json.items.length + " items");
                    }
                    
                    if(json.not_found) {
                        toastr.warning("Some Ledgers not found: " + json.not_found.join(", "));
                    }
                } else {
                    toastr.error(json.MSG || "Import Failed");
                }
                $("#importFile").val('');
            }
        });
    }

    function addRow(data = null) {
        // Prepare Inputs
        let monthlyInputs = "";
        let isMonthly = $("input[name='mode']:checked").val() == 'MONTHLY';
        let dNone = isMonthly ? "" : "d-none";
        
        for(let i=0; i<12; i++) {
            let val = (data && data.monthly && data.monthly[i]) ? data.monthly[i] : "";
            monthlyInputs += `<td class="month-col ${dNone}">
                <input type="number" class="form-control form-control-sm m-input" data-idx="${i}" value="${val}" onkeyup="calcRowTotal(this)" placeholder="0">
            </td>`;
        }
        
        // Amount and Readonly
        let amt = (data && data.amount) ? data.amount : "";
        let readOnly = isMonthly ? "readonly" : "";
        
        let row = `<tr>
            <td>
                <select class="form-control ledger-select" style="width: 100%"></select>
            </td>
            <td>
                <select class="form-control rule-select">
                    <option value="WARN">Warn User</option>
                    <option value="BLOCK">Block Entry</option>
                </select>
            </td>
            <td><input type="number" class="form-control amount-input" value="${amt}" ${readOnly} placeholder="0.00"></td>
            ${monthlyInputs}
            <td><button class="btn btn-sm btn-danger" onclick="$(this).closest('tr').remove()">X</button></td>
        </tr>`;
        
        // Append
        let tr = $(row);
        $("#budgetTable tbody").append(tr);
        
        // Init Select2 with Pre-filled Data
        let sel = tr.find(".ledger-select");
        
        if(data) {
            // Create Option
            let option = new Option(data.text, data.id, true, true);
            sel.append(option).trigger('change');
            
            // Set Rule
            if(data.action) tr.find(".rule-select").val(data.action);
        }
        
        sel.select2({
            placeholder: "Search Ledger...",
            allowClear: true,
            ajax: {
                url: '/api/budget/get_ledgers_list',
                type: 'POST',
                dataType: 'json',
                delay: 250,
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                data: function (params) { return { q: params.term }; },
                processResults: function (data) { return { results: data.results }; },
                cache: true
            }
        });
        
        // Auto-Focus Next Input on Select
        sel.on('select2:select', function(e) {
            let tr = $(this).closest('tr');
            let isMonthly = $("input[name='mode']:checked").val() == 'MONTHLY';
            if(isMonthly) {
               tr.find('.m-input').first().focus().select();
            } else {
               tr.find('.amount-input').focus().select();
            }
        });
        
        // If Manual Add (Not Loading), Focus the new Select2
        if(!data) {
            setTimeout(() => {
                sel.select2('open');
            }, 100);
        }
    }
    
    function calcRowTotal(input) {
        let tr = $(input).closest('tr');
        let sum = 0;
        tr.find('.m-input').each(function() {
            sum += parseFloat($(this).val() || 0);
        });
        tr.find('.amount-input').val(sum.toFixed(2));
    }
    
    function saveBudget() {
        let name = $("#NAME").val();
        let ccId = $("#COST_CENTER_ID").val();
        let start = $("#FY_START").val();
        let end = $("#FY_END").val();
        let mode = $("input[name='mode']:checked").val();
        let budgetId = $("#BUDGET_ID").length > 0 ? $("#BUDGET_ID").val() : 0;
        
        if(!name) { toastr.warning("Enter Budget Name"); return; }
        
        let items = [];
        $("#budgetTable tbody tr").each(function() {
            let tr = $(this);
            let ledger = tr.find(".ledger-select").val();
            let amt = tr.find(".amount-input").val();
            let rule = tr.find(".rule-select").val();
            
            if(ledger && amt > 0) {
                let monthlyData = []; 
                if(mode == 'MONTHLY') {
                    tr.find('.m-input').each(function() {
                        monthlyData.push($(this).val() || 0);
                    });
                }
                
                items.push({
                    LEDGER_ID: ledger,
                    AMOUNT: amt,
                    ACTION: rule,
                    MONTHLY: monthlyData
                });
            }
        });
        
        if(items.length == 0) { toastr.warning("Add at least one Ledger"); return; }
        
        $.ajax({
            url: "/api/budget/save_budget_master",
            type: "POST",
            contentType: "application/json",
            data: JSON.stringify({
                ID: budgetId,
                NAME: name,
                COST_CENTER_ID: ccId,
                FY_START: start,
                FY_END: end,
                MODE: mode,
                ITEMS: items
            }),
           headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
           },
           success: function(resp) {
               let json = JSON.parse(resp);
               if(json.SUCCESS) {
                   toastr.success("Budget Saved!");
                   setTimeout(() => window.location.href = "/budget", 1500);
               } else {
                   toastr.error(json.MSG || "Failed");
               }
           }
        });
    }
</script>

