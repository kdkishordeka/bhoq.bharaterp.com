<?php require view_path . "/global/head.php"; ?>
<style>
    .card-total { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
    .card-total h3 { font-size: 24px; font-weight: 700; margin: 0; }
    .card-total h6 { font-size: 14px; color: #666; margin-bottom: 5px; }
    .text-over { color: #dc3545; font-weight: bold; }
    .text-under { color: #28a745; font-weight: bold; }
</style>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Budget Variance Analysis</h4>
                <h6>Compare Budgets vs Actual Expenses</h6>
            </div>
            <div class="page-btn">
                <a href="/budget" class="btn btn-secondary">Back to List</a>
            </div>
        </div>
        
        <div class="card">
            <div class="card-body">
                <div class="row align-items-end mb-4">
                    <div class="col-md-4">
                        <label>Select Budget</label>
                        <select class="form-control" id="BUDGET_ID">
                            <option value="">Select a Budget...</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100" onclick="loadVariance()">Analyze</button>
                    </div>
                </div>

                <div id="summarySection" class="row d-none">
                    <div class="col-md-4">
                        <div class="card-total text-center">
                            <h6>Total Budget</h6>
                            <h3 id="lbl_t_budget">0.00</h3>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card-total text-center">
                            <h6>Total Actual</h6>
                            <h3 id="lbl_t_actual">0.00</h3>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card-total text-center">
                            <h6>Net Variance</h6>
                            <h3 id="lbl_t_variance">0.00</h3>
                        </div>
                    </div>
                </div>
                
                <div id="chartsSection" class="row d-none mt-4">
                    <div class="col-md-5">
                        <div class="card">
                            <div class="card-header"><h5 class="card-title">Overall Utilization</h5></div>
                            <div class="card-body">
                                <div id="chartUtilization"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="card">
                            <div class="card-header"><h5 class="card-title">Budget vs Actual (Top Allocations)</h5></div>
                            <div class="card-body">
                                <div id="chartBreakdown"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table" id="varianceTable">
                        <thead>
                            <tr>
                                <th>Ledger</th>
                                <th>Cost Center</th>
                                <th class="text-end">Budget Amount</th>
                                <th class="text-end">Actual Used</th>
                                <th class="text-end">Variance</th>
                                <th class="text-center">% Used</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="7" class="text-center">Select a budget to view analysis</td></tr>
                        </tbody>
                    </table>
                </div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    $(document).ready(function() {
        $("#BUDGET_ID").select2();
        loadBudgets();
    });

    function loadBudgets() {
        $.ajax({
            url: '/api/budget/get_budget_list',
            type: 'POST',
            dataType: 'json',
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                if(resp.SUCCESS && resp.data) {
                    let opts = '<option value="">Select a Budget...</option>';
                    resp.data.forEach(b => {
                        opts += `<option value="${b.ID}">${b.NAME} (${b.START} - ${b.END})</option>`;
                    });
                    $("#BUDGET_ID").html(opts).trigger('change');
                }
            }
        });
    }

    var chartUtil = null;
    var chartBreak = null;

    function renderCharts(json) {
        $("#chartsSection").removeClass("d-none");
        let sum = json.summary;
        let rows = json.rows;
        
        // 1. Utilization Donut
        let budgetTotal = parseFloat(sum.total_budget);
        let actualTotal = parseFloat(sum.total_actual);
        let remaining = Math.max(0, budgetTotal - actualTotal);
        /* If Over budget, Remaining is 0. Actual is > Budget. */
        
        let utilSeries = [actualTotal, remaining];
        let utilLabels = ['Used', 'Remaining'];
        let utilColors = ['#EA5455', '#28C76F'];
        
        if(actualTotal > budgetTotal) {
             // If Over, SHOW Over amount?
             // Donut might look weird if Used > Budget (mathematically impossible in pie of budget?).
             // Better: Used vs Budget? No, Pie is usually composition.
             // If Over: Show 100% Red?
             // Or maybe Series: [Budget, Overspend]?
             // Let's stick to simple Used vs Remaining.
             // If remaining is 0, it's all Red.
        }
        
        let utilOptions = {
            series: utilSeries,
            labels: utilLabels,
            colors: utilColors,
            chart: { type: 'donut', height: 350 },
            legend: { position: 'bottom' },
            dataLabels: { enabled: true, formatter: function (val) { return val.toFixed(1) + "%" } },
            plotOptions: { 
                pie: { 
                    donut: { 
                        labels: { 
                            show: true, 
                            total: { 
                                show: true, 
                                label: 'Total Budget', 
                                formatter: () => budgetTotal.toFixed(0) 
                            } 
                        } 
                    } 
                } 
            },
            responsive: [{
              breakpoint: 480,
              options: {
                chart: { width: 200 },
                legend: { position: 'bottom' }
              }
            }]
        };
        
        if(chartUtil) { chartUtil.destroy(); }
        chartUtil = new ApexCharts(document.querySelector("#chartUtilization"), utilOptions);
        chartUtil.render();
        
        // 2. Bar Chart (Top 10 by Amount)
        let sorted = [...rows].sort((a,b) => parseFloat(b.BUDGET) - parseFloat(a.BUDGET)).slice(0, 10);
        
        let cats = sorted.map(r => r.LEDGER);
        let sBudget = sorted.map(r => parseFloat(r.BUDGET));
        let sActual = sorted.map(r => parseFloat(r.ACTUAL));
        
        let breakOptions = {
            series: [{ name: 'Budget', data: sBudget }, { name: 'Actual', data: sActual }],
            chart: { type: 'bar', height: 350 },
            colors: ['#7367F0', '#FF9F43'],
            plotOptions: { bar: { horizontal: false, columnWidth: '55%', endingShape: 'rounded' } },
            dataLabels: { enabled: false },
            stroke: { show: true, width: 2, colors: ['transparent'] },
            xaxis: { categories: cats, labels: { trim: true, rotate: -45 } },
            fill: { opacity: 1 },
            tooltip: { y: { formatter: function (val) { return parseFloat(val).toFixed(2) } } }
        };
        
        if(chartBreak) { chartBreak.destroy(); }
        chartBreak = new ApexCharts(document.querySelector("#chartBreakdown"), breakOptions);
        chartBreak.render();
    }

    function loadVariance() {
        let bid = $("#BUDGET_ID").val();
        if(!bid) { toastr.warning("Please select a budget"); return; }
        
        $.ajax({
            url: "/api/budget/get_budget_variance",
            type: "POST",
            data: { BUDGET_ID: bid },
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
                    let rows = "";
                    let sum = json.summary;
                    
                    $("#lbl_t_budget").text(parseFloat(sum.total_budget).toFixed(2));
                    $("#lbl_t_actual").text(parseFloat(sum.total_actual).toFixed(2));
                    let v = parseFloat(sum.net_variance);
                    $("#lbl_t_variance").text(v.toFixed(2)).addClass(v > 0 ? "text-over" : "text-under");
                    
                    $("#summarySection").removeClass("d-none");
                    renderCharts(json);
                    
                    if(json.rows.length > 0) {
                        json.rows.forEach(r => {
                            let statusClass = r.STATUS == 'OVER' ? 'text-over' : 'text-under';
                            let barColor = r.STATUS == 'OVER' ? 'bg-danger' : 'bg-success';
                            let width = Math.min(parseFloat(r.PCT), 100);
                            
                            rows += `<tr>
                                <td>${r.LEDGER}</td>
                                <td>${r.CC}</td>
                                <td class="text-end fw-bold">${parseFloat(r.BUDGET).toFixed(2)}</td>
                                <td class="text-end">${parseFloat(r.ACTUAL).toFixed(2)}</td>
                                <td class="text-end ${statusClass}">${parseFloat(r.VARIANCE).toFixed(2)}</td>
                                <td class="text-center">
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar ${barColor}" style="width: ${width}%"></div>
                                    </div>
                                    <small>${r.PCT}%</small>
                                </td>
                                <td class="text-center"><span class="badge ${r.STATUS == 'OVER' ? 'bg-lightred' : 'bg-lightgreen'}">${r.STATUS}</span></td>
                            </tr>`;
                        });
                    } else {
                        rows = '<tr><td colspan="7" class="text-center">No Allocations Found</td></tr>';
                    }
                    $("#varianceTable tbody").html(rows);
                } else {
                    toastr.error(json.MSG || "Failed to load data");
                }
            }
        });
    }
</script>
