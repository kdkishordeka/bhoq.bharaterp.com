<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Budget List</h4>
                <h6>Manage your budgets</h6>
            </div>
            <div class="page-btn">
                <a href="/budget/create" class="btn btn-added"><img src="/assets/img/icons/plus.svg" alt="img" class="me-1">Add New Budget</a>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-3 col-sm-6 col-12 d-flex">
                <div class="dash-count">
                    <div class="dash-counts">
                        <h4 id="lbl_count">0</h4>
                        <h5>Active Budgets</h5>
                    </div>
                    <div class="dash-imgs">
                        <i data-feather="file-text"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-12 d-flex">
                <div class="dash-count das1">
                    <div class="dash-counts">
                        <h4 id="lbl_allocated">0.00</h4>
                        <h5>Total Allocated</h5>
                    </div>
                    <div class="dash-imgs">
                        <i data-feather="dollar-sign"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-12 d-flex">
                <div class="dash-count das2">
                    <div class="dash-counts">
                        <h4 id="lbl_spent">0.00</h4>
                        <h5>Total Spent</h5>
                    </div>
                    <div class="dash-imgs">
                        <i data-feather="trending-up"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-12 d-flex">
                <div class="dash-count das3">
                    <div class="dash-counts">
                        <h4 id="lbl_balance">0.00</h4>
                        <h5>Total Balance</h5>
                    </div>
                    <div class="dash-imgs">
                        <i data-feather="pie-chart"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table" id="budgetTable">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Period</th>
                                <th>Allocated</th>
                                <th>Spent</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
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
    $(document).ready(function() {
        $.ajax({
            url: "/api/budget/get_budget_list",
            type: "POST", // Standard
            headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
            },
            success: function(resp) {
                 let json = typeof resp == 'object' ? resp : JSON.parse(resp);
                 let rows = "";
                 
                 if(json.SUCCESS) {
                     if(json.summary) {
                         $("#lbl_count").text(json.summary.count);
                         $("#lbl_allocated").text(json.summary.allocated);
                         $("#lbl_spent").text(json.summary.spent);
                         $("#lbl_balance").text(json.summary.balance);
                     }
                     
                     if(json.data) {
                         json.data.forEach(r => {
                             let statusClass = r.STATUS == 'ACTIVE' ? 'badge-linesuccess' : 'badge-linedanger';
                             let spent = r.SPENT ? r.SPENT : '0.00';
                         
                         rows += `<tr>
                             <td class="productimgname">
                                <a href="javascript:void(0);">${r.NAME}</a>
                             </td>
                             <td>${r.START} - ${r.END}</td>
                             <td>${r.TOTAL}</td>
                             <td>${spent}</td>
                             <td><span class="badges ${statusClass}">${r.STATUS}</span></td>
                             <td class="text-end">
                                <a class="me-3" href="/budget/create?id=${r.ID}">
                                    <img src="/assets/img/icons/edit.svg" alt="img">
                                </a>
                                <a class="me-3 confirm-text" href="javascript:void(0);" onclick="deleteBudget(${r.ID})">
                                    <img src="/assets/img/icons/delete.svg" alt="img">
                                </a>
                             </td>
                         </tr>`;
                         });
                    }
                 } else {
                     rows = '<tr><td colspan="6" class="text-center">No Budgets Found</td></tr>';
                 }
                 
                 $("#budgetTable tbody").html(rows);
                 if(feather) feather.replace();
            }
        });
    });

    function deleteBudget(id) {
        // Simple Confirm or SweetAlert if available. 
        // Using confirm for simplicity unless user has Swal globally.
        // Usually dashboards have Swal.
        if(confirm("Are you sure you want to delete this budget?")) {
            $.ajax({
                url: '/api/budget/delete_budget',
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
                    if(json.SUCCESS) {
                        toastr.success("Budget Deleted");
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        toastr.error("Delete Failed");
                    }
                }
            });
        }
    }
</script>
