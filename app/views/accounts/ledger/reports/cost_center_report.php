<?php require view_path . "/global/head.php"; ?>
<style type="text/css">
    @media print {
        .page-header, .no-print { display: none; }
        .card { border: none; }
        .card-body { padding: 0; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #000; padding: 5px; }
    }
</style>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Cost Center Ledger Report</h4>
                <h6>Transactions by Cost Center</h6>
            </div>
            <div class="page-btn">
                <a href="javascript:window.print()" class="btn btn-secondary me-2"><img src="/assets/img/icons/printer.svg" alt="img" class="me-1">Print</a>
            </div>
        </div>
        
        
                
        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">


            <div class="col-xl-4 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="lbl_total_cc">0</h3>
                    <p>Total Projects</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="lbl_total_txn">0</h3>
                    <p>Transactions</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="lbl_total_dr">0</h3>
                    <p>Total Debit</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="lbl_total_cr">0</h3>
                    <p>Total Credit</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="lbl_total_bal">0</h3>
                    <p>Total Balance</p>
                </div>
            </div>
        </div>


        <div class="card">
            <div class="card-body">
                <div class="row no-print">
                    <div class="col-md-3">
                        <label>Cost Center</label>
                        <select class="form-control" id="COST_CENTER_ID">
                            <option value="">Select Cost Center</option>
                            <?php foreach($data['cost_centers'] as $cc) { ?>
                                <option value="<?= $cc['ID'] ?>"><?= $cc['NAME'] ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>Date Range</label>
                        <input type="text" class="form-control bookingrange" id="DATE_RANGE" value="<?= date('01/m/Y') . ' - ' . date('t/m/Y') ?>">
                    </div>
                    <div class="col-md-2">
                        <label>&nbsp;</label>
                        <button class="btn btn-primary w-100" onclick="loadData()">Show Report</button>
                    </div>
                </div>

                <div class="table-responsive mt-4">
                    <table class="table table-striped" id="reportTable">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Voucher No</th>
                                <th>Particulars (Ledger)</th>
                                <th class="text-end">Debit</th>
                                <th class="text-end">Credit</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="3" class="text-end">Total:</td>
                                <td class="text-end" id="totalDr">0.00</td>
                                <td class="text-end" id="totalCr">0.00</td>
                            </tr>
                            <tr class="fw-bold bg-light">
                                <td colspan="3" class="text-end">Net Balance:</td>
                                <td colspan="2" class="text-center" id="netBal">0.00</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    function loadData() {
        let ccId = $("#COST_CENTER_ID").val();
        let dateRange = $("#DATE_RANGE").val();
        
        if(!ccId) { toastr.warning("Select Cost Center"); return; }
        
        // Split Date
        let dates = dateRange.split(" - ");
        
        $.ajax({
            url: "/api/ledger/get_cc_report_data",
            type: "POST",
            data: {COST_CENTER_ID: ccId, START_DATE: dates[0], END_DATE: dates[1]},
            headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
            },
            success: function(resp) {
                let json = JSON.parse(resp);
                let rows = "";
                let tDr = 0, tCr = 0;
                
                if(json.SUCCESS && json.RS) {
                    json.RS.forEach(r => {
                        let dr = parseFloat(r.DEBIT || 0);
                        let cr = parseFloat(r.CREDIT || 0);
                        tDr += dr;
                        tCr += cr;
                        
                        rows += `<tr>
                            <td>${r.DATE_STR}</td>
                            <td>${r.VCH_NO}</td>
                            <td>${r.LEDGER_NAME}</td>
                            <td class="text-end">${dr > 0 ? dr.toFixed(2) : '-'}</td>
                            <td class="text-end">${cr > 0 ? cr.toFixed(2) : '-'}</td>
                        </tr>`;
                    });
                } else {
                    rows = '<tr><td colspan="5" class="text-center">No Data Found</td></tr>';
                }
                
                $("#reportTable tbody").html(rows);
                $("#totalDr").text(tDr.toFixed(2));
                $("#totalCr").text(tCr.toFixed(2));
                
                let net = tDr - tCr;
                let netStr = Math.abs(net).toFixed(2) + (net >= 0 ? ' Dr' : ' Cr');

                // Update Cards
                $("#lbl_total_dr").text(tDr.toFixed(2));
                $("#lbl_total_cr").text(tCr.toFixed(2));
                $("#lbl_total_bal").text(netStr);
                $("#lbl_total_txn").text(tCount);
                $("#lbl_total_cc").text(1);
                
                $("#netBal").text(netStr);
            }
        });
    }
    // Load default
    $(document).ready(function() {
        const urlParams = new URLSearchParams(window.location.search);
        const id = urlParams.get('id');
        const start = urlParams.get('start');
        const end = urlParams.get('end');
        
        if(id) $("#COST_CENTER_ID").val(id);
        if(start && end) $("#DATE_RANGE").val(start + " - " + end);
        
        if(id) loadData();
    });
</script>
