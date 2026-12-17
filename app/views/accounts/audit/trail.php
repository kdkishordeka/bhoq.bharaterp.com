<?php
$page_name = "Global Audit Trail";
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Audit Trail Logs</h4>
                <h6>Track all changes in the system (MCA Compliant)</h6>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-2 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Start Date</label>
                            <input type="date" class="form-control" id="startDate" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="col-lg-2 col-sm-6 col-12">
                        <div class="form-group">
                            <label>End Date</label>
                            <input type="date" class="form-control" id="endDate" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="col-lg-2 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Action Type</label>
                            <select class="select" id="actionType">
                                <option value="">All Actions</option>
                                <option value="CREATE">Create</option>
                                <option value="UPDATE">Update</option>
                                <option value="DELETE">Delete</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-2 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Table Name</label>
                            <input type="text" class="form-control" id="tableName" placeholder="e.g. VOUCHER">
                        </div>
                    </div>
                    <div class="col-lg-2 col-sm-6 col-12">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button class="btn btn-primary w-100" onclick="loadLogs()">
                                <i class="fa fa-search me-2"></i> Search
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Logs Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped" id="logsTable">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Table</th>
                                <th>Row ID</th>
                                <th>Description</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody id="logsBody">
                            <tr><td colspan="7" class="text-center">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Change Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr class="bg-light">
                                <th style="width: 20%;">Field Name</th>
                                <th style="width: 40%;">Old Value</th>
                                <th style="width: 40%;">New Value</th>
                            </tr>
                        </thead>
                        <tbody id="comparisonBody">
                            <!-- Rows will be injected here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    $(document).ready(function() {
        loadLogs();
    });

    function loadLogs() {
        let start = $("#startDate").val();
        let end = $("#endDate").val();
        let action = $("#actionType").val();
        let table = $("#tableName").val();

        $("#logsBody").html('<tr><td colspan="7" class="text-center"><div class="spinner-border text-primary" role="status"></div></td></tr>');

        $.ajax({
            url: '/api/audit/get_trail_logs',
            type: 'POST',
            data: JSON.stringify({ start: start, end: end, action: action, table: table }),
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
                    renderLogs(json.RS);
                } else {
                    $("#logsBody").html('<tr><td colspan="7" class="text-center text-danger">Failed to load logs</td></tr>');
                }
            },
            error: function() {
                $("#logsBody").html('<tr><td colspan="7" class="text-center text-danger">Network Error</td></tr>');
            }
        });
    }

    function renderLogs(logs) {
        if(logs.length === 0) {
            $("#logsBody").html('<tr><td colspan="7" class="text-center">No logs found for this period</td></tr>');
            return;
        }

        let html = '';
        logs.forEach(log => {
            let badgeInfo = log.ACTION === 'DELETE' ? 'bg-danger' : (log.ACTION === 'CREATE' ? 'bg-success' : 'bg-info');
            
            // Format Timestamp
            let date = new Date(log.CREATE_ON * 1000).toLocaleString();
            
            // Encode log object safely for HTML attribute
            let logStr = encodeURIComponent(JSON.stringify(log));

            html += `
                <tr>
                    <td>${date}</td>
                    <td>${log.USER_NAME || 'System'}</td>
                    <td><span class="badge ${badgeInfo}">${log.ACTION}</span></td>
                    <td>${log.TABLE_NAME}</td>
                    <td>${log.ROW_ID}</td>
                    <td>${log.DESCRIPTION}</td>
                    <td>
                        <button class="btn btn-sm btn-secondary" onclick="showDetails('${logStr}')">
                            <i class="fa fa-eye"></i> View
                        </button>
                    </td>
                </tr>
            `;
        });
        $("#logsBody").html(html);
    }

    function showDetails(logStr) {
        let log = JSON.parse(decodeURIComponent(logStr));
        let oldVal = log.OLD_VALUE ? JSON.parse(log.OLD_VALUE) : {};
        let newVal = log.NEW_VALUE ? JSON.parse(log.NEW_VALUE) : {};
        
        let allKeys = new Set([...Object.keys(oldVal), ...Object.keys(newVal)]);
        let html = '';

        allKeys.forEach(key => {
            let v1 = oldVal[key];
            let v2 = newVal[key];

            // Helper to normalize values for comparison
            const normalize = (val) => {
                if (val === null || val === undefined) return "0";
                let s = String(val).trim();
                // Treat empty, N/A, and various zero formats as "0"
                if (s === "" || s.toUpperCase() === "N/A") return "0";
                // Check if it is a number and is zero (handles 0.00, 0.000000)
                if (!isNaN(s) && parseFloat(s) === 0) return "0";
                return s;
            };

            let n1 = normalize(v1);
            let n2 = normalize(v2);

            // Helper to format for display (max 2 decimals for numbers)
            const formatDisplay = (val) => {
                if (val === undefined || val === null) return '<span class="text-muted">N/A</span>';
                if (!isNaN(val) && String(val).indexOf('.') !== -1) {
                    return parseFloat(val).toFixed(2);
                }
                return val;
            };

            if (n1 !== n2) {
                // Highlight difference
                html += `
                    <tr>
                        <td class="fw-bold">${key}</td>
                        <td class="text-danger bg-light-danger">${formatDisplay(v1)}</td>
                        <td class="text-success bg-light-success">${formatDisplay(v2)}</td>
                    </tr>
                `;
            }
        });

        if (html === '') {
             html = '<tr><td colspan="3" class="text-center">No Changes Found (Identical Snapshots)</td></tr>';
        }

        if (allKeys.size === 0) {
             html = '<tr><td colspan="3" class="text-center">No Data Available</td></tr>';
        }

        $("#comparisonBody").html(html);
        $("#detailsModal").modal('show');
    }
</script>
