<?php require view_path . "/global/head.php"; ?>

<style>
    .analytics-card {
        border: none;
        border-radius: 12px;
        transition: all 0.3s ease;
        overflow: hidden;
    }
    .analytics-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
    .stat-icon {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        font-size: 24px;
    }
    .bg-soft-indigo { background: #eef2ff; color: #6366f1; }
    .bg-soft-emerald { background: #ecfdf5; color: #10b981; }
    .bg-soft-amber { background: #fffbeb; color: #f59e0b; }
    .bg-soft-rose { background: #fff1f2; color: #f43f5e; }
    
    .chart-box {
        background: #fff;
        border-radius: 12px;
        padding: 24px;
        height: 100%;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .trend-indicator {
        font-size: 13px;
        padding: 4px 8px;
        border-radius: 20px;
    }
    .trend-up { background: #d1fae5; color: #065f46; }
    .trend-down { background: #fee2e2; color: #991b1b; }
</style>


<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="row align-items-center">
                <div class="col">
                    <h3 class="fw-bold text-slate-800">Hospitality Analytics</h3>
                    <p class="text-muted mb-0">Performance metrics and revenue summary for the current month.</p>
                </div>
                <div class="col-auto">
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                            <i class="ti ti-printer me-1"></i> Print Report
                        </button>
                        <button class="btn btn-primary btn-sm" onclick="fetchRevenueStats()">
                            <i class="ti ti-refresh me-1"></i> Refresh Data
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="card analytics-card shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between ">
                            <div class="stat-icon bg-soft-indigo"><i class="ti ti-cash"></i></div>
                            <span class="trend-indicator trend-up"><i class="ti ti-activity-heartbeat"></i> Live</span>
                        </div>
                        <h6 class="text-muted small text-uppercase fw-bold ls-1 mb-1">Monthly Revenue</h6>
                        <h3 class="fw-bold mb-0" id="stat_monthly_revenue">Rs 0.00</h3>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card analytics-card shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between ">
                            <div class="stat-icon bg-soft-emerald"><i class="ti ti-percentage"></i></div>
                            <span class="trend-indicator trend-up"><i class="ti ti-activity-heartbeat"></i> Live</span>
                        </div>
                        <h6 class="text-muted small text-uppercase fw-bold ls-1 mb-1">Average Occupancy</h6>
                        <h3 class="fw-bold mb-0" id="stat_occupancy_perc">0%</h3>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card analytics-card shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between ">
                            <div class="stat-icon bg-soft-amber"><i class="ti ti-building-hospital"></i></div>
                            <span class="trend-indicator trend-up"><i class="ti ti-activity-heartbeat"></i> Live</span>
                        </div>
                        <h6 class="text-muted small text-uppercase fw-bold ls-1 mb-1">ADR (Avg Daily Rate)</h6>
                        <h3 class="fw-bold mb-0" id="stat_adr">Rs 0.00</h3>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card analytics-card shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between ">
                            <div class="stat-icon bg-soft-rose"><i class="ti ti-chart-bar"></i></div>
                            <span class="trend-indicator trend-up"><i class="ti ti-activity-heartbeat"></i> Live</span>
                        </div>
                        <h6 class="text-muted small text-uppercase fw-bold ls-1 mb-1">RevPAR</h6>
                        <h3 class="fw-bold mb-0" id="stat_revpar">Rs 0.00</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="chart-box shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold mb-0">Revenue Trend</h5>
                        <select class="form-select form-select-sm w-auto" disabled>
                            <option selected>Month to Date</option>
                        </select>
                    </div>
                    <div id="revenueTrendChart"></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="chart-box shadow-sm">
                    <h5 class="fw-bold mb-4">Room Stock Status</h5>
                    <div id="occupancyDonutChart"></div>
                    <div class="mt-4">
                        <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                            <span class="text-muted">Total Rooms</span>
                            <span class="fw-bold" id="lbl_total_rooms">0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                            <span class="text-muted">Currently Occupied</span>
                            <span class="fw-bold text-primary" id="lbl_occupied_rooms">0</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0">Recent High-Value Stays</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="recentStaysTable">
                            <thead class="bg-light">
                                <tr>
                                    <th>Guest Details</th>
                                    <th>Room</th>
                                    <th>Duration</th>
                                    <th>Revenue</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        initCharts();
        fetchRevenueStats();
    });

    let revenueChart, donutChart;

    function initCharts() {
        const revenueOptions = {
            series: [{
                name: 'Revenue',
                data: []
            }],
            chart: {
                height: 350,
                type: 'area',
                toolbar: { show: false },
                zoom: { enabled: false }
            },
            dataLabels: { enabled: false },
            colors: ['#6366f1'],
            stroke: { curve: 'smooth', width: 3 },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.7,
                    opacityTo: 0.1,
                    stops: [0, 90, 100]
                }
            },
            xaxis: {
                categories: []
            },
            yaxis: {
                labels: {
                    formatter: function(val) { return "Rs " + val.toLocaleString(); }
                }
            },
            tooltip: {
                y: { formatter: function(val) { return "Rs " + val.toLocaleString(); } }
            },
            noData: {
                text: 'No revenue posted yet for this month'
            }
        };
        revenueChart = new ApexCharts(document.querySelector("#revenueTrendChart"), revenueOptions);
        revenueChart.render();

        const donutOptions = {
            series: [0, 0],
            chart: {
                id: 'occupancyDonutChart',
                type: 'donut',
                height: 300
            },
            labels: ['Occupied', 'Available'],
            colors: ['#6366f1', '#10b981'],
            legend: {
                position: 'bottom'
            },
            plotOptions: {
                pie: {
                    donut: {
                        size: '70%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Occupied',
                                formatter: function() { return "0%"; }
                            }
                        }
                    }
                }
            },
            noData: {
                text: 'No room inventory data'
            }
        };
        donutChart = new ApexCharts(document.querySelector("#occupancyDonutChart"), donutOptions);
        donutChart.render();
    }

    function fetchRevenueStats() {
        $.ajax({
            url: "/api/room_bookings/get_revenue_stats",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = JSON.parse(resp);
                if (json.SUCCESS && json.STATS) {
                    const s = json.STATS;
                    $('#stat_monthly_revenue').text('Rs ' + s.MONTHLY_REVENUE.toLocaleString('en-IN', {minimumFractionDigits: 2}));
                    $('#stat_occupancy_perc').text(s.OCCUPANCY_PERC + '%');
                    $('#stat_adr').text('Rs ' + s.ADR.toLocaleString('en-IN', {minimumFractionDigits: 2}));
                    $('#stat_revpar').text('Rs ' + s.REVPAR.toLocaleString('en-IN', {minimumFractionDigits: 2}));
                    
                    $('#lbl_total_rooms').text(s.TOTAL_ROOMS);
                    $('#lbl_occupied_rooms').text(s.OCCUPIED_ROOMS);

                    if (revenueChart && s.REVENUE_TREND) {
                        revenueChart.updateOptions({
                            xaxis: {
                                categories: s.REVENUE_TREND.LABELS || []
                            }
                        });
                        revenueChart.updateSeries([{
                            name: 'Revenue',
                            data: s.REVENUE_TREND.SERIES || []
                        }]);
                    }

                    if (donutChart && s.ROOM_STOCK) {
                        donutChart.updateOptions({
                            labels: s.ROOM_STOCK.LABELS || ['Occupied', 'Available'],
                            plotOptions: {
                                pie: {
                                    donut: {
                                        labels: {
                                            total: {
                                                formatter: function() { return s.OCCUPANCY_PERC + '%'; }
                                            }
                                        }
                                    }
                                }
                            }
                        });
                        donutChart.updateSeries(s.ROOM_STOCK.SERIES || [0, 0]);
                    }
                }
            },
            error: function() {
                toastr.error("Failed to load analytics data.");
            }
        });

        loadRecentStays();
    }

    function loadRecentStays() {
        $.ajax({
            url: "/api/room_bookings",
            type: "POST",
            data: JSON.stringify({ length: 5, start: 0, search: {value: ''}, FILTER_TYPE: 'all' }),
            contentType: "application/json",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = JSON.parse(resp);
                let html = '';
                if (json.data && json.data.length > 0) {
                    json.data.forEach(function(item) {
                        const amount = parseFloat(item.TOTAL_AMOUNT) || 0;
                        html += `
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar avatar-sm bg-soft-primary text-primary rounded-circle me-3">${item.CUSTOMER_NAME ? item.CUSTOMER_NAME.charAt(0) : 'G'}</div>
                                        <div>
                                            <div class="fw-bold">${item.CUSTOMER_NAME || 'Guest'}</div>
                                            <small class="text-muted">#${item.BOOKING_CODE || 'NA'}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>Room ${item.ROOM_NUMBER}</td>
                                <td><small class="text-muted">${item.CHECK_IN_DATE} to ${item.CHECK_OUT_DATE}</small></td>
                                <td class="fw-bold text-slate-700">Rs ${amount.toLocaleString()}</td>
                                <td><span class="badge bg-soft-success border-0 px-3">${item.STATUS}</span></td>
                            </tr>
                        `;
                    });
                }
                $('#recentStaysTable tbody').html(html);
            }
        });
    }
</script>
