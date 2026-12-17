<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Cost Center Management</h4>
                <h6>Create and Manage Cost Centers (Projects/Locations)</h6>
            </div>
            <div class="page-btn">
                <a class="btn btn-added" data-bs-toggle="offcanvas" href="#offcanvas_add"><img src="/assets/img/icons/plus.svg" alt="img" class="me-1">Add New Cost Center</a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table datatable" id="ccTable">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Code</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Offcanvas -->
<div class="sidebar-themesettings offcanvas offcanvas-end" tabindex="-1" id="offcanvas_add">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <h3 class="mb-1 text-white">Add/Edit Cost Center</h3>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
    <div class="offcanvas-body">
        <form id="ccForm">
            <input type="hidden" name="ID" id="ID" value="0">
            <div class="mb-3">
                <label class="form-label">Cost Center Name</label>
                <input type="text" class="form-control" name="NAME" id="NAME" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Code (Optional)</label>
                <input type="text" class="form-control" name="CODE" id="CODE">
            </div>
            <button type="submit" class="btn btn-primary w-100">Save</button>
        </form>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    function loadData() {
        $.ajax({
            url: "/api/ledger/get_cost_centers_list",
            type: "GET",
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
                if(json.SUCCESS) {
                     json.RS.forEach(r => {
                         let code = (r.CODE && r.CODE !== 'null') ? r.CODE : '';
                         rows += `<tr>
                            <td>${r.NAME}</td>
                            <td>${code}</td>
                            <td>
                                <a class="me-3" href="javascript:void(0);" onclick="editCC(${r.ID}, '${r.NAME}', '${code}')"><img src="/assets/img/icons/edit.svg" alt="img"></a>
                                <a class="confirm-text" href="javascript:void(0);" onclick="deleteCC(${r.ID})"><img src="/assets/img/icons/delete.svg" alt="img"></a>
                            </td>
                         </tr>`;
                     });
                }
                if ($.fn.DataTable.isDataTable('#ccTable')) {
                    $('#ccTable').DataTable().destroy();
                }
                $("#ccTable tbody").html(rows);
                $('#ccTable').DataTable();
            }
        });
    }

    $("#ccForm").submit(function(e) {
        e.preventDefault();
        $.ajax({
            url: "/api/ledger/save_cost_center",
            type: "POST",
            data: $(this).serialize(),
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
                    toastr.success(json.MESSAGE);
                    // Close offcanvas safely
                    var offcanvasElement = document.getElementById('offcanvas_add');
                    var offcanvasInstance = bootstrap.Offcanvas.getInstance(offcanvasElement);
                    if (offcanvasInstance) {
                        offcanvasInstance.hide();
                    }
                    $("#ccForm")[0].reset();
                    $("#ID").val(0);
                    loadData();
                } else {
                    toastr.error("Failed");
                }
            }
        });
    });

    window.editCC = function(id, name, code) {
        $("#ID").val(id);
        $("#NAME").val(name);
        $("#CODE").val(code);
        new bootstrap.Offcanvas(document.getElementById('offcanvas_add')).show();
    }
    
    window.deleteCC = function(id) {
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, delete it!"
        }).then((result) => {
            if (result.isConfirmed) {
                 $.ajax({
                    url: "/api/ledger/delete_cost_center",
                    type: "POST",
                    data: {ID: id},
                    headers: {
                        'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                        'mid': `<?= Session::getCompanyId() ?>`,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    success: function(resp) {
                        loadData();
                        toastr.success("Deleted");
                    }
                 });
            }
        });
    }

    $(document).ready(function() {
        loadData();
    });
</script>
