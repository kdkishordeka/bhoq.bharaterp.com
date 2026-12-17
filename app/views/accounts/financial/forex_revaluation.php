<?php
require view_path . "/global/head.php";
?>

<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Forex Revaluation</h4>
                <h6>Revalue foreign currency assets and liabilities</h6>
            </div>
        </div>

        <!-- Controls -->
        <div class="card">
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Currency</label>
                        <select class="form-control" id="CURRENCY">
                            <option value="">Select Currency</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">New Exchange Rate</label>
                        <input type="number" step="0.01" class="form-control" id="RATE" placeholder="e.g. 85.50">
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-primary w-100" onclick="preview_reval()">Preview Impact</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Preview Table -->
        <div class="card" id="preview_card" style="display:none;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title">Revaluation Preview</h5>
                
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="reval_table">
                        <thead>
                            <tr>
                                <th>Ledger Name</th>
                                <th class="text-end">FC Balance</th>
                                <th class="text-end">Current Base Bal</th>
                                <th class="text-end">New Base Bal</th>
                                <th class="text-end">Diff (Gain/Loss)</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="4" class="text-end">Total Adjustment:</td>
                                <td class="text-end" id="total_diff">0.00</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <div class="row mt-4 pt-3 border-top">
                    <div class="col-md-5">
                         <label class="form-label fw-bold">Select Account to Book Gain/Loss</label>
                         <select class="form-control" id="PNL_LEDGER_ID" style="width:100%"></select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                         <button class="btn btn-success w-100" onclick="post_revaluation()">Post Adjustment Journal</button>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let revalData = [];

    $(document).ready(function() {
        load_currencies();
        
        $("#PNL_LEDGER_ID").select2({
            placeholder: "Search Ledger (Forex Gain/Loss)",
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
    });

    const load_currencies = () => {
        $.ajax({
            url: "/api/financial/get_forex_currencies",
            type: "POST",
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: (resp) => {
                let json = JSON.parse(resp);
                if(json.SUCCESS) {
                    let opts = '<option value="">Select Currency</option>';
                    json.RS.forEach(c => {
                        opts += `<option value="${c}">${c}</option>`;
                    });
                    $("#CURRENCY").html(opts);
                }
            }
        });
    }

    const preview_reval = () => {
        let curr = $("#CURRENCY").val();
        let rate = $("#RATE").val();
        
        if(!curr || !rate) { toastr.warning("Select Currency and Rate"); return; }
        
        $("#preview_card").slideUp();
        
        $.ajax({
            url: "/api/financial/preview_forex_revaluation",
            type: "POST",
            data: { CURRENCY: curr, RATE: rate },
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: (resp) => {
                let json = JSON.parse(resp);
                if(json.SUCCESS) {
                    revalData = json.RS;
                    if(revalData.length > 0) {
                        let rows = "";
                        let totalDiff = 0;
                        revalData.forEach(r => {
                            let diff = parseFloat(r.DIFF);
                            totalDiff += diff;
                            let color = diff >= 0 ? "text-success" : "text-danger";
                            rows += `<tr>
                                <td>${r.NAME}</td>
                                <td class="text-end">${r.FC_BAL}</td>
                                <td class="text-end">${r.BASE_BAL}</td>
                                <td class="text-end">${r.NEW_BASE_BAL}</td>
                                <td class="text-end fw-bold ${color}">${diff > 0 ? "+" : ""}${r.DIFF}</td>
                            </tr>`;
                        });
                        $("#reval_table tbody").html(rows);
                        $("#total_diff").text(totalDiff.toFixed(2));
                        $("#preview_card").slideDown();
                    } else {
                        toastr.info("No ledgers found with outstanding balance in " + curr);
                    }
                } else {
                    toastr.error(json.MESSAGE);
                }
            }
        });
    }

    const post_revaluation = () => {
        let pnlLedger = $("#PNL_LEDGER_ID").val();
        if(!pnlLedger) { toastr.warning("Select Profit/Loss Ledger"); return; }
        if(revalData.length == 0) return;
        
        if(!confirm("Post Revaluation Journal?")) return;
        
        let data = {
            CURRENCY: $("#CURRENCY").val(),
            RATE: $("#RATE").val(),
            PNL_LEDGER_ID: pnlLedger,
            ITEMS: revalData
        };

        $.ajax({
            url: "/api/financial/post_forex_revaluation",
            type: "POST",
            contentType: "application/json",
            data: JSON.stringify(data),
            headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
            success: (resp) => {
                 let json = JSON.parse(resp);
                 if(json.SUCCESS) {
                     toastr.success(json.MESSAGE);
                     $("#preview_card").slideUp();
                     revalData = [];
                 } else {
                     toastr.error(json.MESSAGE);
                 }
            }
        });
    }
</script>
