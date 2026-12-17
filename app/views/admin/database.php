<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding-left: 24px; padding-right: 24px; padding-top: 24px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Database</h4>
                    <h6>Manage your database</h6>
                </div>
            </div>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" onclick="createDatabase()">
                    <i class="ti ti-database-import me-1"></i>New Database
                </a>
            </div>
        </div>
        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                </div>
                <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                    <div class="dropdown">
                        <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
                            Status
                        </a>
                        <ul class="dropdown-menu  dropdown-menu-end p-3">
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item rounded-1">Active</a>
                            </li>
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item rounded-1">Inactive</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead>
                            <tr>
                                <th>SL NO</th>
                                <th>Host Name<br><small class="text-muted">Db Name</small></th>
                                <th>Db Version<br><small class="text-muted">F-Year</small></th>
                                <th>Company Name<br><small class="text-muted">Company Phone</small></th>
                                <th>Address<br><small class="text-muted">City/State</small></th>
                                <th>Registered<br><small class="text-muted">Valid Till</small></th>
                                <th>Last Active<br><small class="text-muted">Issue On</small></th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<!--- create and update database modal start --->
<div class="modal fade" id="DATABASE_MODAL" tabindex="-1" aria-labelledby="DATABASE_MODAL" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content" style="border: 5px solid #2D0160">
            <div class="modal-header">
                <h5 class="modal-title" id="title_modal">Create Database</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
            </div>
            <form id="database_form">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-6 mb-3">
                            <div class="form-group">
                                <label>Host Name :</label>
                                <input type="text" class="form-control" <?= Session::getTextFieldValue("HOST_NAME", NULL) ?>/>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="form-group">
                                <label>Database Name :</label>
                                <input type="text" class="form-control" <?= Session::getTextFieldValue("DATABASE_NAME", NULL) ?>/>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="form-group">
                                <label>User Name :</label>
                                <input type="text" class="form-control" <?= Session::getTextFieldValue("DB_USER_NAME", NULL) ?>/>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="form-group">
                                <label>Password :</label>
                                <input type="text" class="form-control" <?= Session::getTextFieldValue("DB_PASSWORD", NULL) ?>/>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="form-group">
                                <label>Fiscal Year :</label>
                                <input type="text" class="form-control" <?= Session::getTextFieldValue("FISCAL_YEAR", NULL) ?>/>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="form-group">
                                <label>Database Version :</label>
                                <input type="text" class="form-control" <?= Session::getTextFieldValue("DB_VERSION", NULL) ?>/>
                            </div>
                        </div>
                    </div>
                </div>
                <input type="hidden" <?= Session::getTextFieldValue("ID", NULL) ?>/>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-submit" id="BTN_SUBMIT">Submit</button>
                    <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Close</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!--- create and update  database modal end --->
<!--- cleanup database modal start --->
<div class="modal fade" id="CLEANUP_DATABASE" tabindex="-1" aria-labelledby="CLEANUP_DATABASE" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content" style="border: 5px solid #2D0160">
            <div class="modal-header">
                <h5 class="modal-title">Cleanup Database</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
            </div>
            <div class="modal-body">
                <h4 class="text-center" id="msg">Ready For Clean Database</h4>
                <input type="hidden" id="DB_ID"/>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-submit btn-sm" id="CL_BTN_SUBMIT">Submit</button>
                <button type="button" class="btn btn-cancel btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<!--- update database modal end --->
<!--- assign database modal start --->
<div class="modal fade" id="ASSIGN_DATABASE" tabindex="-1" aria-labelledby="ASSIGN_DATABASE" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content" style="border: 5px solid #2D0160">
            <div class="modal-header">
                <h5 class="modal-title">Assign Database</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
            </div>
            <form id="database_assign_form">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group">
                                <label>Company ID :</label>
                                <input type="text" class="form-control" <?= Session::getTextFieldValue("COMPANY_ID", NULL) ?>/>
                            </div>
                        </div>
                    </div>
                </div>
                <input type="hidden" <?= Session::getTextFieldValue("AS_DB_ID", NULL) ?>/>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-submit btn-sm" id="AD_BTN_SUBMIT">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!--- assign database modal end --->
<!--- release database modal start --->
<div class="modal fade" id="RELEASE_DATABASE" tabindex="-1" aria-labelledby="RELEASE_DATABASE" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content" style="border: 5px solid #2D0160">
            <div class="modal-header">
                <h5 class="modal-title">Release Database</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
            </div>
            <form id="database_release_form">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group">
                                <label>Company Name :</label>
                                <input type="text" class="form-control" name="COMPANY_NAME" id="RD_COMPANY_NAME" readonly/>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label>Database Name :</label>
                                <input type="text" class="form-control" name="DATABASE_NAME" id="RD_DATABASE_NAME" readonly/>
                            </div>
                        </div>
                    </div>
                </div>
                <input type="hidden" name="DATABASE_ID" id="RD_DATABASE_ID"/>
                <input type="hidden" name="COMPANY_ID" id="RD_COMPANY_ID"/>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-submit btn-sm" id="RD_BTN_SUBMIT">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!--- release database modal end --->
<!--- database migration modal start --->
<div class="modal fade" id="MIGRATION_MODAL" tabindex="-1" aria-labelledby="MIGRATION_MODAL" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border: 5px solid #2D0160">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-database-cog me-2"></i>Database &amp; RMS Migration Progress</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" id="migration_close_btn"><span aria-hidden="true">×</span></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-12">
                        <div class="alert alert-info" role="alert">
                            <strong>Database:</strong> <span id="migration_db_name"></span>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-12">
                        <h6>Migration Status</h6>
                        <div class="progress" style="height: 25px;">
                            <div id="migration_progress_bar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" 
                                 role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                                <span id="migration_progress_text">0%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-12">
                        <h6>Current Status: <span id="migration_current_status" class="text-primary">Initializing...</span></h6>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <h6>Migration Logs</h6>
                        <div id="migration_log_container" style="max-height: 300px; overflow-y: auto; background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 5px; padding: 15px;">
                            <div id="migration_logs">
                                <p class="text-muted mb-0"><i class="ti ti-info-circle me-1"></i>Waiting to start migration...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="migration_done_btn" style="display: none;">Close</button>
            </div>
        </div>
    </div>
</div>
<!--- database migration modal end --->
<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];
    $(document).ready(() => {
        loadData();
        cleanupDb();
        cu_database();
        assignDatabase();
        releaseDatabase();
    });

    const releaseDatabase = () => {
        $(document).on("click", "#RD_BTN_SUBMIT", (e) => {
            e.preventDefault();
            $('#RD_BTN_SUBMIT').prop('disabled', false);
            $.ajax({
                url: "/api/admin/release_database",
                type: "POST",
                data: $("#database_release_form").serialize(),
                datatype: "json",
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        loadData();
                        $('#RD_BTN_SUBMIT').prop('disabled', false);
                        $("#database_release_form")[0].reset();
                        $("#RELEASE_DATABASE").modal('hide');
                        toastr.success("Database Release successful!", "Form submit", {closeButton: true, tapToDismiss: false});
                    }
                }
            });
        });
    };

    const assignDatabase = () => {
        $(document).on("click", "#AD_BTN_SUBMIT", (e) => {
            e.preventDefault();
            if (checkIsEmpty("#COMPANY_ID")) {
                toastr.warning("Comapny id are required!", "Form validation", {closeButton: !0, tapToDismiss: !1});
                return;
            }
            $('#AD_BTN_SUBMIT').prop('disabled', true);
            $.ajax({
                url: '/api/admin/assign_database_company',
                type: 'POST',
                data: $('#database_assign_form').serialize(),
                datatype: 'json',
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = json.SUCCESS;
                    if (success > 0) {
                        loadData();
                        $('#AD_BTN_SUBMIT').prop('disabled', false);
                        $("#database_assign_form")[0].reset();
                        $("#ASSIGN_DATABASE").modal('hide');
                        toastr.success("Database Assign successful!", "Form submit", {closeButton: true, tapToDismiss: false});
                    }
                }
            });
        });
    };

    const createDatabase = () => {
        $("#title_modal").text("Create Database");
        $("#ID").val("0");
        $("#database_form")[0].reset();
        $("#DATABASE_MODAL").modal('show');
    };

    const release_modal = (id) => {
        let data = masterList.find(item => parseInt(item.ID) === parseInt(id));
        $("#database_release_form")[0].reset();
        $("#RD_COMPANY_NAME").val(data.COMPANY_NAME);
        $("#RD_DATABASE_NAME").val(data.DATABASE_NAME);
        $("#RD_DATABASE_ID").val(data.ID);
        $("#RD_COMPANY_ID").val(data.COMPANY_ID);
        $("#RELEASE_DATABASE").modal('show');
    };

    const update_database_model = (id) => {
        let data = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (data) {
            $("#title_modal").text("Update Database");
            $("#database_form")[0].reset();
            $("#HOST_NAME").val(data.HOST_NAME);
            $("#DATABASE_NAME").val(data.DATABASE_NAME);
            $("#DB_USER_NAME").val(data.DB_USER_NAME);
            $("#DB_PASSWORD").val(data.DB_PASSWORD);
            $("#FISCAL_YEAR").val(data.FISCAL_YEAR);
            $("#DB_VERSION").val(data.DB_VERSION);
            $("#ID").val(data.ID);
            $("#DATABASE_MODAL").modal('show');
        }
    };

    const adModal = (id) => {
        $("#AS_DB_ID").val(id);
        $("#ASSIGN_DATABASE").modal('show');
    };

    const cu_database = () => {
        $(document).on("click", "#BTN_SUBMIT", (e) => {
            e.preventDefault();
            if (checkIsEmpty("#HOST_NAME")) {
                toastr.warning("Host name are required!", "Form validation", {closeButton: !0, tapToDismiss: !1});
                return;
            }
            if (checkIsEmpty("#DATABASE_NAME")) {
                toastr.warning("Database name are required!", "Form validation", {closeButton: !0, tapToDismiss: !1});
                return;
            }
            if (checkIsEmpty("#DB_USER_NAME")) {
                toastr.warning("Database user name are required!", "Form validation", {closeButton: !0, tapToDismiss: !1});
                return;
            }
            if (checkIsEmpty("#DB_PASSWORD")) {
                toastr.warning("Database password are required!", "Form validation", {closeButton: !0, tapToDismiss: !1});
                return;
            }
            if (checkIsEmpty("#FISCAL_YEAR")) {
                toastr.warning("Fiscal year are required!", "Form validation", {closeButton: !0, tapToDismiss: !1});
                return;
            }
            if (checkIsEmpty("#DB_VERSION")) {
                toastr.warning("Databse version are required!", "Form validation", {closeButton: !0, tapToDismiss: !1});
                return;
            }
            $('#BTN_SUBMIT').prop('disabled', true);

            $.ajax({
                url: "/api/admin/create_database",
                type: "POST",
                data: $("#database_form").serialize(),
                datatype: "json",
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        loadData();
                        $('#BTN_SUBMIT').prop('disabled', false);
                        $("#database_form")[0].reset();
                        $("#DATABASE_MODAL").modal('hide');
                        toastr.success("Database updated successful!", "Form submit", {closeButton: true, tapToDismiss: false});
                    }
                }
            });
        });
    };

    const cleanup_database_model = (id) => {
        $("#msg").text("Ready For Clean Database");
        $("#DB_ID").val(id);
        $("#CLEANUP_DATABASE").modal("show");
    };

    const loadData = () => {
        $.ajax({
            url: "/api/admin/database",
            type: "GET",
            success: (resp) => {
                let json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);
                masterList = success > 0 ? json.RS : [];
                updateDataTable();
            }
        });
    };

    const updateDataTable = () => {
        let table = $(".datatable").DataTable();
        table.clear();

        for (let i = 0; i < masterList.length; i++) {
            let d = masterList[i];
            let date = formatTimestampToDate(parseInt(d.ISSUE_BY));
            let display = parseInt(d.ISSUE_BY) > 0 ? 'style="display: none"' : '';
            let sdisplay = parseInt(d.COMPANY_ID) > 0 ? 'style="display: none"' : '';
            let rdisplay = parseInt(d.COMPANY_ID) > 0 ? '' : 'style="display: none"';
            let issdisplay = parseInt(d.COMPANY_ID) > 0 ? 'style="display: none"' : '';

            let registered = parseInt(d.REGISTER_ON) > 0 ? formatTimestampToDate(parseInt(d.REGISTER_ON)) : "-";
            let validTill = parseInt(d.VALID_TILL) > 0 ? formatTimestampToDate(parseInt(d.VALID_TILL)) : "-";
            let lastActive = parseInt(d.LAST_ACTIVE) > 0 ? formatTimestampToDate(parseInt(d.LAST_ACTIVE)) : "-";
            let issue_on = date === "01-01-1970" ? d.ISSUE_BY : date;

            let fullAddress = `${d.ADDRESS}`;
            let cityState = `${d.CITY}, ${d.STATE}`;

            let newRow = [
                i + 1,
                `<b>${d.HOST_NAME}</b><br><small class="text-muted">${d.DATABASE_NAME}</small>`,
                `<b>${d.DB_VERSION}</b><br><small class="text-muted">${d.FISCAL_YEAR}</small>`,
                `<b>${d.COMPANY_NAME}</b><br><small class="text-muted">${d.PHONE_NO}</small>`,
                `<div style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${fullAddress}">${fullAddress}</div><small class="text-muted">${cityState}</small>`,
                `${registered}<br><small class="text-muted">${validTill}</small>`,
                `${lastActive}<br><small class="text-muted">${issue_on}</small>`,
                `<td class="text-center">
                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">View Details</a>
                    </li>
                    <li ${sdisplay}>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="update_database_model(${d.ID})"><img src="/assets/img/icons/edit.svg" class="me-2" alt="img">Update Database</a>
                    </li>		
                    <li ${display}>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="cleanup_database_model(${d.ID})"><img src="/assets/img/icons/dollar-square.svg" class="me-2" alt="img">Cleanup Database</a>
                    </li>	
                    <li ${sdisplay}>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="adModal(${d.ID})"><img src="/assets/img/icons/dollar-square.svg" class="me-2" alt="img">Assign Database</a>
                    </li>	
                    <li ${rdisplay}>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="release_modal(${d.ID})"><img src="/assets/img/icons/dollar-square.svg" class="me-2" alt="img">Release Database</a>
                    </li>	
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="database_migrator(${d.ID})"><img src="/assets/img/icons/dollar-square.svg" class="me-2" alt="img">Database &amp; RMS Migrator</a>
                    </li>
                    <li ${issdisplay}>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="ready_issue(${d.ID})"><img src="/assets/img/icons/dollar-square.svg" class="me-2" alt="img">Ready Issue</a>
                    </li>               
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item confirm-text"><img src="/assets/img/icons/delete1.svg" class="me-2" alt="img">Delete</a>
                    </li>								
                </ul>
            </td>`
            ];
            table.row.add(newRow).draw().node();
            table.cell(i, 7).nodes().to$().addClass('text-center');
        }
        table.draw();
    };

    const cleanupDb = async () => {
        $(document).on("click", "#CL_BTN_SUBMIT", async (e) => {
            e.preventDefault();
            if (checkIsEmpty("#DB_ID")) {
                return;
            }

            $('#CL_BTN_SUBMIT').prop('disabled', true); // Disable the button
            $("#msg").text("Please wait, the database is being cleaned...");

            try {
                const resp = await $.ajax({
                    url: "/api/admin/admin_db_cleanup/" + $("#DB_ID").val(),
                    type: "GET"
                });
                const json = JSON.parse(resp);
                const success = parseInt(json.SUCCESS);
                if (success > 0) {
                    $("#msg").text("Database cleaning completed successfully.");
                    await create_views();
                } else {
                    $("#msg").text("Database cleaning failed. Please try again.");
                    $('#CL_BTN_SUBMIT').prop('disabled', false); // Re-enable the button on failure
                }
            } catch (error) {
                console.error('Error during database cleanup:', error);
                $("#msg").text("An error occurred during database cleanup. Please try again.");
                $('#CL_BTN_SUBMIT').prop('disabled', false); // Re-enable the button on error
            }
        });
    }

    const create_views = async () => {
        $("#msg").text("Please wait, views are being created...");

        try {
            const resp = await $.ajax({
                url: '/api/admin/create_view_table/' + $("#DB_ID").val(),
                type: 'GET'
            });
            const json = JSON.parse(resp);
            const success = parseInt(json.SUCCESS);
            if (success > 0) {
                $("#msg").text("Views creation completed successfully.");
                await create_defaults();
            } else {
                $("#msg").text("Views creation failed. Please try again.");
                $('#CL_BTN_SUBMIT').prop('disabled', false); // Re-enable the button on failure
            }
        } catch (error) {
            console.error('Error during creating views:', error);
            $("#msg").text("An error occurred during views creation. Please try again.");
            $('#CL_BTN_SUBMIT').prop('disabled', false); // Re-enable the button on error
        }
    }

    const create_defaults = async () => {
        $("#msg").text("Please wait, default data is being created...");

        try {
            const resp = await $.ajax({
                url: '/api/admin/create_default_data/' + $("#DB_ID").val(),
                type: 'GET'
            });
            const json = JSON.parse(resp);
            const success = parseInt(json.SUCCESS);
            if (success > 0) {
                $("#msg").text("Default data creation completed successfully.");
                await dbIssueBy($("#DB_ID").val());
                $("#CLEANUP_DATABASE").modal('hide');
            } else {
                $("#msg").text("Default data creation failed. Please try again.");
            }
        } catch (error) {
            console.error('Error during creating default data:', error);
            $("#msg").text("An error occurred during default data creation. Please try again.");
        } finally {
            $('#CL_BTN_SUBMIT').prop('disabled', false); // Re-enable the button
        }
    }

    const dbIssueBy = async ($id) => {
        try {
            const resp = await $.ajax({
                url: '/api/admin/db_issue_by/' + $id,
                type: 'GET'
            });
            const json = JSON.parse(resp);
            const success = parseInt(json.SUCCESS);
            if (success > 0) {
                loadData();
            }
        } catch (error) {
            console.error('Error during update issue by:', error);
        }

    }

    const ready_issue = async (id) => {
        let data = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (!data) {
            toastr.error("Database not found!", "Error", {closeButton: true, tapToDismiss: false});
            return;
        }

        // Confirm action
        if (!confirm(`Are you sure you want to mark database "${data.DATABASE_NAME}" as ready for issue?`)) {
            return;
        }

        try {
            const resp = await $.ajax({
                url: '/api/admin/ready_issue/' + id,
                type: 'GET'
            });
            const json = JSON.parse(resp);
            const success = parseInt(json.SUCCESS);

            if (success > 0) {
                toastr.success("Database marked as ready for issue successfully!", "Success", {closeButton: true, tapToDismiss: false});
                loadData();
            } else {
                toastr.error(json.MASSAGE || "Failed to mark database as ready for issue", "Error", {closeButton: true, tapToDismiss: false});
            }
        } catch (error) {
            console.error('Error during ready issue:', error);
            toastr.error("An error occurred while marking database as ready for issue", "Error", {closeButton: true, tapToDismiss: false});
        }
    }

    const database_migrator = async (id) => {
        let data = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (!data) {
            toastr.error("Database not found!", "Error", {closeButton: true, tapToDismiss: false});
            return;
        }

        // Show modal and initialize UI
        $('#migration_db_name').text(data.DATABASE_NAME);
        $('#migration_current_status').text('Initializing...').removeClass('text-success text-danger').addClass('text-primary');
        $('#migration_progress_bar').css('width', '0%').attr('aria-valuenow', 0).removeClass('bg-success bg-danger bg-warning').addClass('bg-primary');
        $('#migration_progress_text').text('0%');
        $('#migration_logs').html('<p class="text-muted mb-0"><i class="ti ti-info-circle me-1"></i>Connecting to migration stream...</p>');
        $('#migration_close_btn').hide();
        $('#migration_done_btn').hide();
        $('#MIGRATION_MODAL').modal('show');

        // Helper function to add log entry
        const addLog = (message, type = 'info') => {
            const icons = {'info': 'ti-info-circle', 'success': 'ti-circle-check', 'error': 'ti-alert-circle', 'warning': 'ti-alert-triangle'};
            const colors = {'info': 'text-primary', 'success': 'text-success', 'error': 'text-danger', 'warning': 'text-warning'};
            const timestamp = new Date().toLocaleTimeString();
            const logEntry = `<p class="mb-1 ${colors[type]}"><small class="text-muted">[${timestamp}]</small> <i class="${icons[type]} me-1"></i>${message}</p>`;
            $('#migration_logs').append(logEntry);
            $('#migration_log_container').scrollTop($('#migration_log_container')[0].scrollHeight);
        };

        // Helper function to update progress
        const updateProgress = (percent, status) => {
            $('#migration_progress_bar').css('width', percent + '%').attr('aria-valuenow', percent);
            $('#migration_progress_text').text(percent + '%');
            $('#migration_current_status').text(status);
        };

        const handleMigrationEvent = (json) => {
            if (json.SUCCESS === -1) {
                addLog('Error: ' + (json.MESSAGE || 'Unauthorized'), 'error');
                updateProgress(0, 'Failed: Unauthorized');
                $('#migration_progress_bar').addClass('bg-danger');
                return false; // Stop processing
            }

            if (json.SUCCESS === 0) {
                addLog('Step Error: ' + (json.ERROR || json.MESSAGE), 'warning');
            } else if (json.MESSAGE) {
                if (json.PROGRESS !== undefined) {
                    updateProgress(json.PROGRESS, json.MESSAGE);
                }
                if (json.DONE) {
                    addLog(json.MESSAGE, 'success');
                    $('#migration_progress_bar').removeClass('bg-primary').addClass('bg-success');
                    $('#migration_current_status').addClass('text-success');
                    $('#migration_close_btn').show();
                    $('#migration_done_btn').show();
                    toastr.success("Database migration completed successfully!", "Success");
                    return false; // Stop processing
                } else if (json.ITEM_INDEX) {
                    if (json.ITEM_INDEX % 5 === 0 || json.ITEM_INDEX === 1) {
                        addLog(json.MESSAGE, 'info');
                    }
                }
            }
            return true; // Continue processing
        };

        const formData = new FormData();
        formData.append('HOST_NAME', data.HOST_NAME);
        formData.append('DATABASE_NAME', data.DATABASE_NAME);
        formData.append('DB_PASSWORD', data.DB_PASSWORD);
        formData.append('DB_USER_NAME', data.DB_USER_NAME);

        try {
            const response = await fetch('/api/database_migrator', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const reader = response.body.getReader();
            const decoder = new TextDecoder();
            let partialData = '';

            while (true) {
                const {done, value} = await reader.read();
                if (done)
                    break;

                const chunk = decoder.decode(value, {stream: true});
                partialData += chunk;

                const lines = partialData.split('\n\n');
                partialData = lines.pop();

                for (const line of lines) {
                    if (line.trim().startsWith('data: ')) {
                        const jsonStr = line.trim().substring(6);
                        try {
                            const json = JSON.parse(jsonStr);
                            if (handleMigrationEvent(json) === false) {
                                await reader.cancel();
                                break;
                            }
                        } catch (e) {
                            console.error("Error parsing JSON from stream:", e, jsonStr);
                        }
                    }
                }
            }
        } catch (error) {
            console.error("Migration Error:", error);
            addLog('Stream connection failed: ' + error.message, 'error');
            updateProgress(100, 'Connection Lost');
            $('#migration_progress_bar').addClass('bg-danger');
            $('#migration_close_btn').show();
            $('#migration_done_btn').show();
            toastr.error("Database migration failed", "Error");
        }
    };
</script>
