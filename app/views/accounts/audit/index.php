<?php
$page_name = "Smart Audit";

require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Smart Audit AI</h4>
                <h6>Automated Health Check for your Accounting Data</h6>
            </div>
            <div class="page-btn">
                <button class="btn btn-primary" onclick="runAudit()" id="runBtn">
                    <i class="fa fa-refresh me-2"></i> Run Full Audit
                </button>
            </div>
        </div>

        <!-- Score Section -->
        <div class="row">
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="card bg-comman w-100">
                    <div class="card-body">
                        <div class="db-widgets d-flex justify-content-between align-items-center">
                            <div class="db-info">
                                <h6>Data Health Score</h6>
                                <h3 id="healthScore">...</h3>
                            </div>
                            <div class="db-icon">
                                <img src="/assets/img/icons/dash2.svg" alt="img">
                            </div>
                        </div>
                        <div class="progress mt-3">
                            <div class="progress-bar" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" id="healthBar"></div>
                        </div>
                    </div>
                </div>
            </div>
             <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="card bg-comman w-100">
                    <div class="card-body">
                        <div class="db-widgets d-flex justify-content-between align-items-center">
                            <div class="db-info">
                                <h6>Issues Found</h6>
                                <h3 id="issueCount">0</h3>
                            </div>
                            <div class="db-icon">
                                <img src="/assets/img/icons/dash3.svg" alt="img">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Issues List -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Audit Log</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped" id="auditTable">
                        <thead class="thead-light">
                            <tr>
                                <th>Severity</th>
                                <th>Issue Type</th>
                                <th>Description</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="auditBody">
                            <tr><td colspan="4" class="text-center p-5 text-muted">Click 'Run Full Audit' to analyze your data</td></tr>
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
        // runAudit(); // Auto run on load? Better wait for user.
    });

    function runAudit() {
        if ($.fn.DataTable.isDataTable('#auditTable')) {
            $('#auditTable').DataTable().destroy();
        }

        $("#runBtn").prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-2"></i> Scanning...');
        $("#auditBody").html('<tr><td colspan="4" class="text-center p-5"><div class="spinner-border text-primary" role="status"></div><div class="mt-2">AI is analyzing your transactions...</div></td></tr>');

        $.ajax({
            url: '/api/audit/run_full_audit',
            type: 'GET',
             headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = JSON.parse(resp);
                $("#runBtn").prop('disabled', false).html('<i class="fa fa-refresh me-2"></i> Run Full Audit');
                
                if(json.SUCCESS) {
                    renderResults(json.RS);
                } else {
                    toastr.error("Audit Failed");
                }
            },
            error: function() {
                $("#runBtn").prop('disabled', false).html('<i class="fa fa-refresh me-2"></i> Run Full Audit');
                toastr.error("Network Error");
            }
        });
    }

    function renderResults(data) {
        const issues = data.ISSUES;
        const score = data.SCORE;

        // Animate Score
        $("#healthScore").text(score + "%");
        $("#healthBar").css('width', score + "%");
        if(score >= 80) $("#healthBar").addClass('bg-success').removeClass('bg-warning bg-danger');
        else if(score >= 50) $("#healthBar").addClass('bg-warning').removeClass('bg-success bg-danger');
        else $("#healthBar").addClass('bg-danger').removeClass('bg-success bg-warning');

        $("#issueCount").text(issues.length);

        let html = '';
        if(issues.length === 0) {
            html = `<tr><td colspan="4" class="text-center p-5 text-success">
                        <i class="fa fa-check-circle fa-3x mb-3"></i><br>
                        <h4>Your Books are Clean!</h4>
                        <p>No anomalies detected.</p>
                    </td></tr>`;
        } else {
            issues.forEach(issue => {
                let badgeClass = issue.SEVERITY === 'HIGH' ? 'bg-danger' : (issue.SEVERITY === 'MEDIUM' ? 'bg-warning' : 'bg-info');
                html += `
                    <tr>
                        <td><span class="badge ${badgeClass}">${issue.SEVERITY}</span></td>
                        <td>${issue.TYPE}</td>
                        <td>${issue.MSG}</td>
                        <td>
                            <a href="javascript:void(0);" onclick="fixIssue('${issue.TYPE}', '${issue.IDS}')" class="btn btn-sm btn-outline-primary">
                                <i class="fa fa-wrench me-1"></i> Review
                            </a>
                        </td>
                    </tr>
                `;
            });
        }
        $("#auditBody").html(html);

    }

    function fixIssue(type, ids) {
        // Logic to redirect based on type or ID
        // Since IDs are usually single, direct to Voucher View
        // Or if IDs is a csv list, maybe a list view?
        // For now, assume simplified ID usage.
        
        let idArray = ids.split(',');
        let firstId = idArray[0];

        // Currently we don't have easy routes for "View Voucher by ID" without knowing Type.
        // But the backend knows.
        // For now, we can try to guess or use a generic viewer?
        // Or just toastr "Please manually check Voucher ID: " + ids;
        
        // Better: The Audit API returned Type implicitly in MSG. 
        // Ideally backend should return specific ROUTE.
        // But let's check generic logic.
        
        // If Duplicate: IDs has minimal 2 IDs.
        // If Profitability: 1 ID.
        
        // I'll assume standard voucher edit path: /voucher/sale/{id} etc.
        // But we don't know Type here easily in JS unless stored.
        // Let's add Type detection in backend or MSG analysis.
        // Quick Hack: Extract "VCH_NO" pattern?
        
        toastr.info("Please review Voucher ID: " + ids);
    }
</script>
