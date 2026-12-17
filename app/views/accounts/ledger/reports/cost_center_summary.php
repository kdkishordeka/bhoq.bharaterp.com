<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Cost Center Summary</h4>
                <h6>Overview of All Projects</h6>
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
                        <label>Date Range</label>
                        <input type="text" class="form-control bookingrange" id="DATE_RANGE" value="<?= date('01/m/Y') . ' - ' . date('t/m/Y') ?>">
                    </div>
                    <div class="col-md-2">
                        <label>&nbsp;</label>
                        <button class="btn btn-primary w-100" onclick="loadData()">Show Summary</button>
                    </div>
                </div>

                <div class="table-responsive mt-4">
                    <table class="table table-striped" id="summaryTable">
                        <thead>
                            <tr>
                                <th>Cost Center Name</th>
                                <th class="text-center">Count</th>
                                <th class="text-end">Total Income</th>
                                <th class="text-end">Total Expense</th>
                                <th class="text-end">Net Profit / (Loss)</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    function loadData() {
        let dateRange = $("#DATE_RANGE").val();
        let dates = dateRange.split(" - ");
        
        $.ajax({
            url: "/api/ledger/get_cc_summary_data",
            type: "POST",
            data: {START_DATE: dates[0], END_DATE: dates[1]},
            headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
            },
            success: function(resp) {
                let json = resp;
                if (typeof resp === "string") {
                     try { json = JSON.parse(resp); } catch(e) {}
                }
                let rows = "";
                let t_dr = 0, t_cr = 0, t_count = 0, t_txn = 0;
                
                if(json.SUCCESS && json.RS && json.RS.length > 0) {
                    t_count = json.RS.length;
                    json.RS.forEach(r => {
                        let name = r.NAME || "Unknown";
                        let inc = parseFloat(r.INCOME || 0);
                        let exp = parseFloat(r.EXPENSE || 0);
                        let profit = parseFloat(r.PROFIT || 0);
                        let cnt = parseInt(r.CNT || 0);
                        
                        t_dr += exp;
                        t_cr += inc;
                        t_txn += cnt;
                        
                        let color = profit >= 0 ? "text-success" : "text-danger";
                        
                        rows += `<tr>
                            <td><a href="/ledger/cost_center_report?id=${r.ID}&start=${dates[0]}&end=${dates[1]}" class="text-primary fw-bold" target="_blank">${name}</a></td>
                            <td class="text-center">${cnt}</td>
                            <td class="text-end text-success">${inc.toFixed(2)}</td>
                            <td class="text-end text-danger">${exp.toFixed(2)}</td>
                            <td class="text-end ${color} fw-bold">${profit.toFixed(2)}</td>
                        </tr>`;
                    });
                } else {
                    rows = '<tr><td colspan="5" class="text-center">No Data Found</td></tr>';
                }
                
                $("#summaryTable tbody").html(rows);
                
                // Update Cards
                $("#lbl_total_cc").text(t_count);
                $("#lbl_total_txn").text(t_txn);
                $("#lbl_total_dr").text(t_dr.toFixed(2));
                $("#lbl_total_cr").text(t_cr.toFixed(2));
                let net = t_cr - t_dr;
                $("#lbl_total_bal").text(net.toFixed(2));
            }
        });
    }
    
    // Load default
    $(document).ready(function() {
        loadData();
    });
</script>
