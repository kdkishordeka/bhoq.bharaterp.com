<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Fixed Asset Register</h4>
                    <h6>Manage functionality of your fixed assets</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Export to Excel" onclick="exportExcel()"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Print" onclick="window.print()"><img src="/assets/img/icons/printer.svg" alt="img"></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-warning me-2" onclick="open_depreciation_modal()"><i class="ti ti-calculator me-1"></i>Run Depreciation</a>
                <a href="javascript:void(0);" class="btn btn-primary" id="add_asset_btn"><i class="ti ti-circle-plus me-1"></i>Add New Asset</a>
            </div>
        </div>


        <!-- Summary Cards -->
        <div class="row">
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="dash-count">
                    <div class="dash-counts">
                        <h4 id="lbl_asset_count">0</h4>
                        <h5>Total Assets</h5>
                    </div>
                    <div class="dash-imgs">
                        <i data-feather="monitor"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="dash-count das1">
                    <div class="dash-counts">
                        <h4 id="lbl_total_cost">0.00</h4>
                        <h5>Total Cost</h5>
                    </div>
                    <div class="dash-imgs">
                        <i data-feather="shopping-bag"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="dash-count das2">
                    <div class="dash-counts">
                        <h4 id="lbl_total_current">0.00</h4>
                        <h5>Current Value</h5>
                    </div>
                    <div class="dash-imgs">
                        <i data-feather="activity"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="dash-count das3">
                    <div class="dash-counts">
                        <h4 id="lbl_total_dep">0.00</h4>
                        <h5>Total Depreciation</h5>
                    </div>
                    <div class="dash-imgs">
                        <i data-feather="trending-down"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- /Summary Cards -->

        <div class="card" style="margin-bottom: 0px; border-radius: 0px; margin-top: 10px;">
            <div class="card-body p-0">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                </div>
                </div>
                
                
                <div class="table-responsive">
                    <table class="table datatable" id="asset_table">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-center" style="width: 50px">Sl No</th>
                                <th>Asset Name</th>
                                <th>Ledger Account</th>
                                <th>Purchase Date</th>
                                <th class="text-end">Cost</th>
                                <th class="text-center">Rate (%)</th>
                                <th class="text-end">Opening WDV</th>
                                <th class="text-end">Current Value</th>
                                <th class="text-center" style="width: 50px">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="4" class="text-end">Total:</td>
                                <td class="text-end" id="total_cost">0.00</td>
                                <td></td>
                                <td class="text-end" id="total_opening">0.00</td>
                                <td class="text-end" id="total_current">0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<!-- Add/Edit Asset Modal -->
<form id="asset_form">
    <div class="offcanvas offcanvas-end" id="asset_offcanvas" style="width: 50% !important;">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white" id="offcanvas_title">Add New Asset</h3>
                <p class="text-light">Manage your fixed asset details.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="mb-3 col-12">
                    <label class="form-label">Asset Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="ASSET_NAME" id="ASSET_NAME" required>
                </div>
                
                <div class="mb-3 col-12">
                     <label class="form-label">Ledger Account <span class="text-danger">*</span></label>
                     <select class="form-control" name="LEDGER_ID" id="LEDGER_ID" style="width: 100%" required></select>
                </div>

                <div class="mb-3 col-12 col-sm-6">
                    <label class="form-label">Purchase Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" name="PURCHASE_DATE" id="PURCHASE_DATE" required>
                </div>

                <div class="mb-3 col-12 col-sm-6">
                    <label class="form-label">Original Cost <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" class="form-control" name="PURCHASE_COST" id="PURCHASE_COST" required>
                </div>

                <div class="mb-3 col-12 col-sm-6">
                    <label class="form-label">Depreciation Method</label>
                    <select class="form-select" name="DEPRECIATION_METHOD" id="DEPRECIATION_METHOD">
                        <option value="SLM">Straight Line Method (SLM)</option>
                        <option value="WDV">Written Down Value (WDV)</option>
                    </select>
                </div>

                <div class="mb-3 col-12 col-sm-6">
                    <label class="form-label">Depreciation Rate (%) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" class="form-control" name="DEPRECIATION_RATE" id="DEPRECIATION_RATE" value="0.00" required>
                </div>

                <div class="mb-3 col-12 col-sm-6">
                    <label class="form-label">Opening WDV (if migrated)</label>
                    <input type="number" step="0.01" class="form-control" name="OPENING_WDV" id="OPENING_WDV" value="0.00">
                </div>
                
                <div class="mb-3 col-12 col-sm-6">
                    <label class="form-label">Location</label>
                    <input type="text" class="form-control" name="LOCATION" id="LOCATION">
                </div>

                <input type="hidden" name="ID" id="ASSET_ID" value="0">
            </div>
        </div>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <button type="button" class="btn btn-light w-100" data-bs-dismiss="offcanvas">Close</button>
                </div>
                <div class="col-6">
                    <button type="submit" class="btn btn-primary w-100" id="submit_asset_btn">Save Asset</button>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Run Depreciation Modal -->
<div class="modal fade" id="depreciation_modal" tabindex="-1" aria-labelledby="depModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="depModalLabel">Run Depreciation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Depreciate Up To <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="DEP_DATE" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Expense Ledger <span class="text-danger">*</span></label>
                        <select class="form-control" id="DEP_EXPENSE_LEDGER" style="width: 100%"></select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button class="btn btn-primary w-100" onclick="preview_depreciation()">Preview</button>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="dep_preview_table">
                        <thead>
                            <tr>
                                <th>Asset</th>
                                <th class="text-end">Current Book Value</th>
                                <th class="text-end">Dep. Amount</th>
                                <th class="text-end">New Book Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="4" class="text-center">Click Preview to Calculate</td></tr>
                        </tbody>
                        <tfoot>
                             <tr class="fw-bold">
                                 <td class="text-end">Total:</td>
                                 <td class="text-end" id="preview_total_bv">0.00</td>
                                 <td class="text-end text-danger" id="preview_total_dep">0.00</td>
                                 <td class="text-end" id="preview_total_new">0.00</td>
                             </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-success" id="btn_post_dep" disabled onclick="post_depreciation()">Post Journal Entry</button>
            </div>
        </div>
    </div>
</div>

<!-- Disposal Offcanvas -->
<form id="disposal_form">
    <div class="offcanvas offcanvas-end" id="disposal_offcanvas" style="width: 50% !important;">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-danger">
            <div>
                <h3 class="mb-1 text-white">Dispose/Sell Asset</h3>
                <p class="text-white">Process asset sale and book profit/loss.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <input type="hidden" id="DISP_ASSET_ID" name="ID">
            <div class="mb-4 text-center">
                 <h4 class="fw-bold text-primary" id="lbl_disp_asset_name">Asset Name</h4>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Sale Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" name="SALE_DATE" id="DISP_DATE" required value="<?= date('Y-m-d') ?>"> 
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Sale Price <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" class="form-control" name="SALE_PRICE" id="DISP_PRICE" required placeholder="0.00">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Buyer / Bank Ledger <span class="text-danger">*</span></label>
                <select class="form-control" name="BUYER_LEDGER_ID" id="DISP_BUYER_LEDGER" style="width: 100%" required></select>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Profit/Loss Ledger <span class="text-danger">*</span></label>
                <select class="form-control" name="PNL_LEDGER_ID" id="DISP_PNL_LEDGER" style="width: 100%" required></select>
                <small class="text-muted">Select an account to book Gain/Loss on sale.</small>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Depreciation Expense Ledger (Optional)</label>
                <select class="form-control" name="DEP_LEDGER_ID" id="DISP_DEP_LEDGER" style="width: 100%"></select>
                <small class="text-muted">If depreciation is calculated till today, where to book it?</small>
            </div>
            
            <div class="card bg-light border-0 shadow-sm mt-3" id="disp_preview_box" style="display:none;">
                <div class="card-body">
                    <h6 class="fw-bold mb-3 text-secondary">TRANSACTION PREVIEW</h6>
                    <div class="d-flex justify-content-between mb-2"><span>Book Value (Before Sale)</span> <span id="prev_bv" class="fw-bold">0.00</span></div>
                    <div class="d-flex justify-content-between mb-2 text-danger"><span>(-) Depreciation for Period</span> <span id="prev_dep">0.00</span></div>
                    <div class="d-flex justify-content-between mb-2 border-top pt-2"><span>= Net Book Value</span> <span id="prev_nbv" class="fw-bold">0.00</span></div>
                    <div class="d-flex justify-content-between mb-2 text-primary"><span>Sales Proceeds</span> <span id="prev_sale">0.00</span></div>
                    <div class="d-flex justify-content-between mt-3 pt-2 border-top fw-bold" id="prev_pnl_row">
                        <span>NET PROFIT / LOSS</span> 
                        <span id="prev_pnl">0.00</span>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex justify-content-end gap-2">
                 <button type="button" class="btn btn-secondary" data-bs-dismiss="offcanvas">Cancel</button>
                 <button type="button" class="btn btn-danger px-4" id="btn_confirm_disp" onclick="confirm_disposal()"><i class="ti ti-check me-1"></i> Confirm Sale</button>
            </div>
        </div>
    </div>
</form>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let assetList = [];
    let ledgerList = []; 

    $(document).ready(() => {
        // Init Select2
        $("#LEDGER_ID").select2({
            dropdownParent: $("#asset_offcanvas"), 
            placeholder: "Search Ledger...",
            ajax: {
                url: '/api/budget/get_ledgers_list', 
                type: 'POST',
                dataType: 'json',
                delay: 250,
                headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
                data: function (params) { return { q: params.term }; },
                processResults: function (data) { return { results: data.results }; },
                cache: true
            }
        });
        
        $("#DEP_EXPENSE_LEDGER").select2({
            dropdownParent: $("#depreciation_modal"),
            placeholder: "Search Expense Ledger",
            ajax: {
                url: '/api/budget/get_ledgers_list', 
                type: 'POST',
                dataType: 'json',
                delay: 250,
                headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
                data: function (params) { return { q: params.term }; },
                processResults: function (data) { return { results: data.results }; },
                cache: true
            }
        });

        // Disposal Select2s
        const dispSelect2 = {
            placeholder: "Search Ledger",
            dropdownParent: $("#disposal_offcanvas"),
            ajax: {
                url: '/api/budget/get_ledgers_list', 
                type: 'POST',
                dataType: 'json',
                delay: 250,
                headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
                data: function (params) { return { q: params.term }; },
                processResults: function (data) { return { results: data.results }; },
                cache: true
            }
        };
        $("#DISP_BUYER_LEDGER").select2(dispSelect2);
        $("#DISP_PNL_LEDGER").select2(dispSelect2);
        $("#DISP_DEP_LEDGER").select2(dispSelect2);

        load_assets();

        // Keyboard Shortcuts
        $(document).on('keydown', function(e) {
            if(e.altKey && e.key === 'n') { e.preventDefault(); open_asset_modal(0); }
        });
        
        $("#asset_form input").on('keydown', function(e) {
            if(e.key === 'Enter') { e.preventDefault(); save_asset(); }
        });
        
        $("#add_asset_btn").on("click", () => { open_asset_modal(0); });
        
        $("#asset_form").on("submit", (e) => { e.preventDefault(); save_asset(); });
        
        // Preview Calc on Input Change
        $("#DISP_PRICE, #DISP_DATE").on("change", function() {
            preview_disposal_calc();
        });
    });

    const load_assets = () => {
        $.ajax({
            url: "/api/financial/get_fixed_assets",
            type: "GET",
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS) {
                    assetList = json.RS;
                    renderTable();
                } else {
                    assetList = [];
                    renderTable();
                }
            }
        });
    };

    const renderTable = () => {
        let table = $('#asset_table').DataTable();
        table.clear();
        
        let totalCost = 0;
        let totalOpening = 0;
        let totalCurrent = 0;

        assetList.forEach((asset, index) => {
            let cost = parseFloat(asset.PURCHASE_COST || 0);
            let opening = parseFloat(asset.OPENING_WDV || 0);
            let current = parseFloat(asset.CURRENT_VALUE || 0);
            
            totalCost += cost;
            totalOpening += opening;
            totalCurrent += current;

            table.row.add([
                index + 1,
                asset.ASSET_NAME,
                asset.LEDGER_NAME || '-',
                moment(asset.PURCHASE_DATE).format('DD-MM-YYYY'),
                cost.toFixed(2),
                asset.DEPRECIATION_RATE + '% ' + asset.DEPRECIATION_METHOD,
                opening.toFixed(2),
                current.toFixed(2),
                `<a href="javascript:void(0);" onclick="open_asset_modal(${asset.ID})" class="text-primary me-2" title="Edit"><i class="ti ti-edit"></i></a>
                 <a href="javascript:void(0);" onclick="open_disposal_modal(${asset.ID})" class="text-warning me-2" title="Sell/Dispose"><i class="ti ti-shopping-cart-off"></i></a>
                 <a href="javascript:void(0);" onclick="delete_asset(${asset.ID})" class="text-danger" title="Delete"><i class="ti ti-trash"></i></a>`
            ]);
        });
        
        $("#total_cost").text(totalCost.toFixed(2));
        $("#total_opening").text(totalOpening.toFixed(2));
        $("#total_current").text(totalCurrent.toFixed(2));

        $("#lbl_asset_count").text(assetList.length);
        $("#lbl_total_cost").text(totalCost.toFixed(2));
        $("#lbl_total_current").text(totalCurrent.toFixed(2));
        $("#lbl_total_dep").text((totalCost - totalCurrent).toFixed(2));
        
        if(feather) feather.replace();
        table.draw();
        
        let rowCount = table.rows().count();
        if(rowCount > 0){
             $(table.column(0).nodes()).addClass('text-center');
             $(table.column(3).nodes()).addClass('text-center');
             $(table.column(4).nodes()).addClass('text-end');
             $(table.column(5).nodes()).addClass('text-center');
             $(table.column(6).nodes()).addClass('text-end');
             $(table.column(7).nodes()).addClass('text-end');
             $(table.column(8).nodes()).addClass('text-center');
        }
    };

    const open_asset_modal = (id) => {
        $("#asset_form")[0].reset();
        $("#ASSET_ID").val(0);
        $("#offcanvas_title").text("Add New Asset");
        
        if (id > 0) {
            let asset = assetList.find(a => parseInt(a.ID) === parseInt(id));
            if (asset) {
                $("#ASSET_ID").val(asset.ID);
                $("#ASSET_NAME").val(asset.ASSET_NAME);
                let opt = new Option(asset.LEDGER_NAME, asset.LEDGER_ID, true, true);
                $("#LEDGER_ID").append(opt).trigger('change');
                $("#PURCHASE_DATE").val(asset.PURCHASE_DATE);
                $("#PURCHASE_COST").val(asset.PURCHASE_COST);
                $("#DEPRECIATION_METHOD").val(asset.DEPRECIATION_METHOD);
                $("#DEPRECIATION_RATE").val(asset.DEPRECIATION_RATE);
                $("#OPENING_WDV").val(asset.OPENING_WDV);
                $("#LOCATION").val(asset.LOCATION);
                $("#offcanvas_title").text("Edit Asset");
            }
        }
        $("#asset_offcanvas").offcanvas("show");
    };

    const save_asset = () => {
        $("#submit_asset_btn").prop("disabled", true);
        $.ajax({
            url: "/api/financial/save_fixed_asset",
            type: "POST",
            data: $("#asset_form").serialize(),
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS) {
                    toastr.success("Asset saved successfully!");
                    $("#asset_offcanvas").offcanvas("hide");
                    load_assets();
                } else {
                    toastr.error(json.MESSAGE || "Failed to save asset");
                }
            },
            complete: () => {
                $("#submit_asset_btn").prop("disabled", false);
            }
        });
    };
    
    const delete_asset = (id) => {
        if(!confirm("Are you sure you want to delete this asset?")) return;
        $.ajax({
            url: "/api/financial/delete_fixed_asset",
            type: "POST",
            data: {ID: id},
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: (resp) => {
                 let json = JSON.parse(resp);
                 if(json.SUCCESS) { toastr.success("Asset deleted."); load_assets(); } 
                 else { toastr.error("Failed to delete."); }
            }
        });
    }
    
    // --- Depreciation Logic ---
    const open_depreciation_modal = () => {
        $("#depreciation_modal").modal("show");
        $("#btn_post_dep").prop("disabled", true);
        $("#dep_preview_table tbody").html('<tr><td colspan="4" class="text-center">Click Preview to Calculate</td></tr>');
        $("#preview_total_bv").text("0.00");
        $("#preview_total_dep").text("0.00");
        $("#preview_total_new").text("0.00");
    }
    
    let depDataCache = []; 
    
    const preview_depreciation = () => {
        let date = $("#DEP_DATE").val();
        if(!date) { toastr.warning("Select Date"); return; }
        
        $("#dep_preview_table tbody").html('<tr><td colspan="4" class="text-center">Calculating...</td></tr>');
        
        $.ajax({
            url: "/api/financial/preview_depreciation",
            type: "POST",
            data: { DATE: date },
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: (resp) => {
                 let json = typeof resp == 'object' ? resp : JSON.parse(resp);
                 if(json.SUCCESS) {
                     let rows = "";
                     let tBV = 0, tDep = 0, tNew = 0;
                     depDataCache = json.RS; 
                     if(depDataCache.length > 0) {
                         depDataCache.forEach(d => {
                             let bv = parseFloat(d.CURRENT_VALUE);
                             let dep = parseFloat(d.DEP_AMOUNT);
                             let nv = parseFloat(d.NEW_VALUE);
                             tBV += bv; tDep += dep; tNew += nv;
                             rows += `<tr><td>${d.ASSET_NAME}</td><td class="text-end">${bv.toFixed(2)}</td><td class="text-end text-danger">${dep.toFixed(2)}</td><td class="text-end fw-bold">${nv.toFixed(2)}</td></tr>`;
                         });
                         $("#btn_post_dep").prop("disabled", false);
                     } else {
                         rows = '<tr><td colspan="4" class="text-center">No depreciable assets found for this date.</td></tr>';
                         $("#btn_post_dep").prop("disabled", true);
                     }
                     $("#dep_preview_table tbody").html(rows);
                     $("#preview_total_bv").text(tBV.toFixed(2));
                     $("#preview_total_dep").text(tDep.toFixed(2));
                     $("#preview_total_new").text(tNew.toFixed(2));
                 } else {
                     toastr.error(json.MESSAGE || "Calculation Failed");
                 }
            }
        });
    }
    
    const post_depreciation = () => {
        let date = $("#DEP_DATE").val();
        let expLedger = $("#DEP_EXPENSE_LEDGER").val();
        
        if(!expLedger) { toastr.warning("Please select an Expense Ledger (e.g. Depreciation A/c)"); return; }
        if(depDataCache.length == 0) return;
        if(!confirm("This will post a Journal Entry for Total Depreciation of " + $("#preview_total_dep").text() + ". Continue?")) return;
        
        $("#btn_post_dep").prop("disabled", true).text("Posting...");
        
        $.ajax({
            url: "/api/financial/post_depreciation",
            type: "POST",
            contentType: "application/json",
            data: JSON.stringify({ DATE: date, EXPENSE_LEDGER_ID: expLedger, ITEMS: depDataCache }),
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: (resp) => {
                 let json = typeof resp == 'object' ? resp : JSON.parse(resp);
                 if(json.SUCCESS) {
                     toastr.success("Depreciation Posted Successfully! Journal No: " + json.VCH_NO);
                     $("#depreciation_modal").modal("hide");
                     load_assets(); 
                 } else {
                     toastr.error(json.MESSAGE || "Posting Failed");
                 }
                 $("#btn_post_dep").text("Post Journal Entry");
            }
        });
    }

    // --- Disposal Logic ---
    const open_disposal_modal = (id) => {
        let asset = assetList.find(a => parseInt(a.ID) === parseInt(id));
        if(!asset) return;

        $("#disposal_form")[0].reset();
        $("#DISP_ASSET_ID").val(id);
        $("#lbl_disp_asset_name").text(asset.ASSET_NAME + " (Purchased: " + moment(asset.PURCHASE_DATE).format('DD-MM-YYYY') + ")");
        $("#DISP_DATE").val("<?= date('Y-m-d') ?>");
        
        $("#disp_preview_box").hide();
        $("#disposal_offcanvas").offcanvas("show");
        
        // Reset Select2s
        $("#DISP_BUYER_LEDGER").val(null).trigger('change');
        $("#DISP_PNL_LEDGER").val(null).trigger('change');
        $("#DISP_DEP_LEDGER").val(null).trigger('change');
    }

    const preview_disposal_calc = () => {
        let id = $("#DISP_ASSET_ID").val();
        let date = $("#DISP_DATE").val();
        let price = $("#DISP_PRICE").val();

        if(!id || !date || !price) return;

        $.ajax({
            url: "/api/financial/get_disposal_preview",
            type: "POST",
            data: { ID: id, SALE_DATE: date, SALE_PRICE: price },
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: (resp) => {
                 let json = typeof resp == 'object' ? resp : JSON.parse(resp);
                 if(json.SUCCESS) {
                     $("#prev_bv").text(json.RS.BOOK_VALUE_BEFORE);
                     $("#prev_dep").text(json.RS.DEP_TILL_DATE);
                     $("#prev_nbv").text(json.RS.BOOK_VALUE_ON_SALE);
                     $("#prev_sale").text(json.RS.SALE_PRICE);
                     
                     let pnl = parseFloat(json.RS.PNL);
                     $("#prev_pnl").text(Math.abs(pnl).toFixed(2) + (pnl >= 0 ? " (Profit)" : " (Loss)"));
                     if(pnl >= 0) $("#prev_pnl_row").removeClass('text-danger').addClass('text-success');
                     else $("#prev_pnl_row").removeClass('text-success').addClass('text-danger');
                     
                     $("#disp_preview_box").slideDown();
                 }
            }
        });
    }

    const confirm_disposal = () => {
        let data = {
            ID: $("#DISP_ASSET_ID").val(),
            SALE_DATE: $("#DISP_DATE").val(),
            SALE_PRICE: $("#DISP_PRICE").val(),
            BUYER_LEDGER_ID: $("#DISP_BUYER_LEDGER").val(),
            PNL_LEDGER_ID: $("#DISP_PNL_LEDGER").val(),
            DEP_LEDGER_ID: $("#DISP_DEP_LEDGER").val()
        };

        if(!data.ID || !data.SALE_DATE || !data.SALE_PRICE || !data.BUYER_LEDGER_ID || !data.PNL_LEDGER_ID) {
            toastr.warning("Please fill all required fields"); return;
        }

        if(!confirm("Are you sure? This will mark the asset as SOLD and post a Journal Entry. This cannot be undone automatically.")) return;

        $("#btn_confirm_disp").prop("disabled", true).text("Processing...");

        $.ajax({
            url: "/api/financial/dispose_fixed_asset",
            type: "POST",
            contentType: "application/json",
            data: JSON.stringify(data),
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: (resp) => {
                 let json = typeof resp == 'object' ? resp : JSON.parse(resp);
                 if(json.SUCCESS) {
                     toastr.success(json.MESSAGE);
                     $("#disposal_offcanvas").offcanvas("hide");
                     load_assets(); // Asset should disappear or update
                 } else {
                     toastr.error(json.MESSAGE);
                 }
                 $("#btn_confirm_disp").prop("disabled", false).text("Confirm Sale");
            }
        });
    }
</script>
