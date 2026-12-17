<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="    padding-left: 24px; padding-right: 24px; padding-top: 24px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Company</h4>
                    <h6>Manage your Company</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn d-flex gap-2">
                <a href="javascript:void(0);" class="btn btn-primary" onclick="send_bulk_reminder()" id="send_bulk_reminder_btn">
                    <i class="ti ti-brand-whatsapp me-1"></i>Send Bulk Reminder
                </a>
                <a href="javascript:void(0);" class="btn btn-primary" onclick="update_all_database()">
                    <i class="ti ti-database-import me-1"></i>Update Database
                </a>
            </div>
        </div>
        <!-- /product list -->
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
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 15px;">SL NO</th>
                                <th>COMPANY NAME</th>
                                <th>EMAIL/PHONE NO</th>
                                <th>REGISTERED<br>VALID TILL</th>
                                <th>LAST ACTIVE</th>
                                <th>ADDRESS</th>
                                <th>MODE</th>
                                <th>DB Status</th>
                                <th style="width: 15px; text-align: center">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>							
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <!-- /product list -->
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<form id="company_details_form">
    <div class="offcanvas offcanvas-end" id="company_details_offcanvas" style="max-width: 550px">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Update Company Details</h3>
                <p class="text-light">Company details modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 mb-3">
                    <label class="form-label">Company Name :</label>
                    <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("COMPANY_NAME", NULL) ?>/>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label">Company Tagline :</label>
                    <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("TAG_LINE", NULL) ?>/>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">Phone :</label>
                    <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("PHONE_NO", NULL) ?>/>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">Email :</label>
                    <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("EMAIL", NULL) ?>/>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label">Address :</label>
                    <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("ADDRESS", NULL) ?>/>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">City :</label>
                    <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("CITY", NULL) ?>/>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">State :</label>
                    <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("STATE", NULL) ?>/>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">Country :</label>
                    <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("COUNTRY", NULL) ?>/>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">Zip :</label>
                    <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("ZIP", NULL) ?>/>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">Owner Name :</label>
                    <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("OWNER_NAME", NULL) ?>/>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">Owner Phone :</label>
                    <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("OWNER_PHONE", NULL) ?>/>
                </div>
            </div>
        </div>
        <input type="hidden" name="ID" id="COMPANY_ID">
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset Settings">
                        <i class="ti ti-restore me-1"></i>Reset
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="submit_details_button" class="btn btn-primary w-100" 
                       role="button" aria-label="Submit Selection">
                        <i class="ti ti-check me-1"></i>Submit
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<form id="company_database_form">
    <div class="offcanvas offcanvas-end" id="company_database_offcanvas" style="max-width: 550px">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Update Company Database</h3>
                <p class="text-light">Company details modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 mb-3">
                    <label class="form-label">Databse Mode :</label>
                    <select class="form-control" <?= Session::getTextFieldValue("IS_DATABASE", NULL) ?>>
                        <option value="0">Test Mode</option>
                        <option value="1">Live Mode</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">Host Name :</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("HOST_NAME", NULL) ?>/>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">Database Name :</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("DATABASE_NAME", NULL) ?>/>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">User Name :</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("DB_USER_NAME", NULL) ?>/>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">Password :</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("DB_PASSWORD", NULL) ?>/>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">Fiscal Year :</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("FISCAL_YEAR", NULL) ?>/>
                </div>
                <div class="col-12 col-sm-6 mb-3">
                    <label class="form-label">Database Version :</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("DB_VERSION", NULL) ?>/>
                </div>
            </div>
        </div>
        <input type="hidden" name="ID" id="DB_ID">
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset Settings">
                        <i class="ti ti-restore me-1"></i>Reset
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="submit_database_button" class="btn btn-primary w-100" 
                       role="button" aria-label="Submit Selection">
                        <i class="ti ti-check me-1"></i>Submit
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<!--- cleanup database modal start --->
<div class="modal fade" id="CLEANUP_DATABASE" tabindex="-1" aria-labelledby="CLEANUP_DATABASE" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content" style="border: 5px solid #2D0160">
            <div class="modal-header">
                <h5 class="modal-title">Cleanup Database</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
            </div>
            <div class="modal-body">
                <div id="alert-message" class="alert" style="display: none;"></div> <!-- Alert message area -->
                <div class="progress" style="margin-top: 10px;">
                    <div id="progress-bar" class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <input type="hidden" id="CL_ID"/>
                <input type="hidden" id="CL_APP_KEY"/>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-submit btn-sm" id="CL_BTN_SUBMIT">Submit</button>
                <button type="button" class="btn btn-cancel btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<!--- update database modal end --->

<!--- blk database update modal start --->
<div class="modal fade" id="BLK_DATABASE_UPDATE" tabindex="-1" aria-labelledby="BLK_DATABASE_UPDATE" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content" style="border: 5px solid #2D0160">
            <div class="modal-header">
                <h5 class="modal-title">Database Update All</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
            </div>
            <div class="modal-body">
                <div id="alert-message-up" class="alert alert-primary fade text-center" role="alert">
                </div>
                <div class="progress" style="margin-top: 10px;">
                    <div id="progress-bar-up-db" class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-submit btn-sm w-100" id="DATABASE_UPDATE_BTN" disabled>Submit</button>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    let current_db_version = <?= DB_VERSION ?>;
    let company_list = [];
    let update_required_company = [];

    $(document).ready(() => {
        setupFormKeyEvents("#company_details_form", "#submit_details_button");
        setupFormKeyEvents("#company_database_form", "#submit_database_button");
        submit_company_details_form();
        submit_company_database_form();

        loadData();

        cleanup_btn_submit();
        upgrade_database_all();

        $(document).on("click", "#BTN_SUBMIT", (e) => {
            e.preventDefault();
            if (checkIsEmpty("#HOST_NAME")) {
                toastr.warning("The host name is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (checkIsEmpty("#DATABASE_NAME")) {
                toastr.warning("The database name is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (checkIsEmpty("#DB_USER_NAME")) {
                toastr.warning("The database user name is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (checkIsEmpty("#DB_PASSWORD")) {
                toastr.warning("The database password is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (checkIsEmpty("#FISCAL_YEAR")) {
                toastr.warning("The fiscal year is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (checkIsEmpty("#DB_VERSION")) {
                toastr.warning("The database version is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            $.ajax({
                url: '/api/admin/company_database_update',
                type: 'POST',
                data: $("#database_update_form").serialize(),
                datatype: 'json',
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        toastr.success("The database was successfully updated.", "Form Submit", {closeButton: true, tapToDismiss: false});
                        $("#UPDATE_DATABASE").modal('hide');
                        loadData();
                    }
                }
            });
        });
    });

    const cleanup_btn_submit = () => {
        $(document).on("click", "#CL_BTN_SUBMIT", async function (e) {
            e.preventDefault();
            const $button = $(this);
            $button.prop('disabled', true);

            $('#alert-message').hide().removeClass('alert-success alert-danger alert-info alert-warning').text('').show();
            $('#progress-bar').css('width', '0%').attr('aria-valuenow', 0).removeClass('bg-success bg-danger').addClass('bg-primary');

            try {
                const url = '/api/database_migrator/cleanup_database';
                const headers = {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                };

                const response = await fetch(url, {
                    method: 'GET',
                    headers: headers
                });

                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.statusText);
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

                                if (json.SUCCESS === -1) {
                                    $('#alert-message').addClass('alert-danger').text('Error: ' + (json.MESSAGE || 'Unauthorized'));
                                    toastr.error(json.MESSAGE || 'Unauthorized');
                                    await reader.cancel();
                                    return;
                                }

                                if (json.SUCCESS === 0) {
                                    $('#alert-message').addClass('alert-warning').text('Step Warning: ' + (json.ERROR || json.MESSAGE));
                                } else if (json.MESSAGE) {
                                    $('#alert-message').removeClass('alert-success alert-danger alert-info alert-warning').addClass('alert-info').text(json.MESSAGE);
                                    if (json.PROGRESS !== undefined) {
                                        $('#progress-bar').css('width', json.PROGRESS + '%').attr('aria-valuenow', json.PROGRESS);
                                    }
                                    if (json.DONE) {
                                        $('#alert-message').removeClass('alert-info alert-warning').addClass('alert-success').text(json.MESSAGE);
                                        $('#progress-bar').removeClass('bg-primary').addClass('bg-success');
                                        toastr.success("Database cleanup and migration completed successfully!", "Success");
                                        await reader.cancel();
                                        return;
                                    }
                                }
                            } catch (e) {
                                console.error("Error parsing JSON from stream:", e, jsonStr);
                            }
                        }
                    }
                }
            } catch (error) {
                console.error(`Request failed: ${error.message}`);
                $('#alert-message').addClass('alert-danger').text(`Error: ${error.message}`);
                toastr.error(`An error occurred while processing your request: ${error.message}`, "Error");
                $('#progress-bar').addClass('bg-danger');
            } finally {
                $button.prop('disabled', false);
            }
        });
    };


    // Define create_tables async function
    const create_tables = async () => {
        // Clear previous messages
        $('#alert-message').hide().removeClass('alert-success alert-danger').text('');

        try {
            const url = '/api/global_database/create_update_table'; // Replace with actual URL
            const response = await fetch(url, {
                method: 'POST', // Changed to POST
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now(),
                    'Content-Type': 'application/json' // Ensure proper content type
                }
            });

            if (!response.ok) {
                throw new Error('Network response was not ok ' + response.statusText);
            }

            const respJson = await response.json();
            let success = parseInt(respJson.SUCCESS);

            if (success > 0) {
                await create_views(); // Assuming this function is defined elsewhere
                console.log('Tables created successfully');
                $('#alert-message').addClass('alert-success').text('Tables were successfully created.').show();
            } else {
                console.error('Failed to create tables');
                $('#alert-message').addClass('alert-danger').text('Failed to create tables. Please try again later.').show();
            }
        } catch (error) {
            console.error(`AJAX request failed: ${error.responseText || error.message}`);
            toastr.error(`An error occurred while processing your request: ${error.responseText || error.message}`, "Error", {closeButton: true, tapToDismiss: false});
        }
    };

    // Define create_views async function
    const create_views = async () => {
        // Clear previous messages
        $('#alert-message').hide().removeClass('alert-success alert-danger').text('');

        try {
            const url = '/api/global_database/create_view_table'; // Replace with actual URL
            const response = await fetch(url, {
                method: 'POST', // Changed to POST
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now(),
                    'Content-Type': 'application/json' // Ensure proper content type
                }
            });

            if (!response.ok) {
                throw new Error('Network response was not ok ' + response.statusText);
            }

            const respJson = await response.json();
            let success = parseInt(respJson.SUCCESS);

            if (success > 0) {
                await setDefaultData(); // Assuming this function is defined elsewhere
                console.log('View tables created successfully');
                $('#alert-message').addClass('alert-success').text('View tables were successfully created.').show();
            } else {
                console.error('Failed to create view tables');
                $('#alert-message').addClass('alert-danger').text('Failed to create view tables. Please try again later.').show();
            }
        } catch (error) {
            console.error(`AJAX request failed: ${error.responseText || error.message}`);
            toastr.error(`An error occurred while processing your request: ${error.responseText || error.message}`, "Error", {closeButton: true, tapToDismiss: false});
        }
    };

    const setDefaultData = async () => {
        updateProgressBar(0);
        let index = 0;
        let progress = 100 / 20;

        await sync_company_default_data();
        index += progress;
        updateProgressBar(index);


        await sync_company_settings_data();
        index += progress;
        updateProgressBar(index);


        await sync_counter_pos_data();
        index += progress;
        updateProgressBar(index);


        await sync_industry_config_data();
        index += progress;
        updateProgressBar(index);


        await sync_inventory_brands_data();
        index += progress;
        updateProgressBar(index);


        await sync_inventory_category_data();
        index += progress;
        updateProgressBar(index);


        await sync_inventory_godown_data();
        index += progress;
        updateProgressBar(index);


        await sync_inventory_types_data();
        index += progress;
        updateProgressBar(index);


        await sync_inventory_units_data();
        index += progress;
        updateProgressBar(index);


        await sync_languages_data();
        index += progress;
        updateProgressBar(index);


        await sync_ledger_group_data();
        index += progress;
        updateProgressBar(index);


        await sync_ledger_master_data();
        index += progress;
        updateProgressBar(index);

        await sync_inv_voucher_types_data();
        index += progress;
        updateProgressBar(index);

        await sync_modules_data();
        index += progress;
        updateProgressBar(index);


        await sync_palce_list_data();
        index += progress;
        updateProgressBar(index);


        await sync_report_config_data();
        index += progress;
        updateProgressBar(index);


        await sync_statutory_master_data();
        index += progress;
        updateProgressBar(index);


        await sync_type_list_data();
        index += progress;
        updateProgressBar(index);

        await sync_user_settings_data();
        index += progress;
        updateProgressBar(index);

        await sync_window_config_data();
        index += progress;
        updateProgressBar(index);

        await sync_invoice_config_data();
        index += progress;
        updateProgressBar(index);

        await sync_invoice_settings_data();
        index += progress;
        updateProgressBar(index);

        await sync_system_settings_data();
        index += progress;
        updateProgressBar(index);

        await db_upgrade();
    };

    const sync_company_default_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_company_default_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_company_settings_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_company_settings_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_counter_pos_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_counter_pos_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_industry_config_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_industry_config_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_inventory_brands_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_inventory_brands_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_inventory_category_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_inventory_category_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_inventory_godown_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_inventory_godown_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_inventory_types_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_inventory_types_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_inventory_units_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_inventory_units_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_inv_voucher_types_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_inv_voucher_types_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_languages_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_languages_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_ledger_group_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_ledger_group_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_ledger_master_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_ledger_master_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_modules_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_modules_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_palce_list_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_palce_list_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_report_config_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_report_config_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_statutory_master_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_statutory_master_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_type_list_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_type_list_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_user_settings_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_user_settings_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_invoice_settings_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_invoice_settings_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_system_settings_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_system_settings_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_window_config_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_window_config_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Company default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const sync_invoice_config_data = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/sync_invoice_config_data',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                showAlert('Success', 'Invoice default data has been inserted successfully.', 'success');
            } else {
                showAlert('Info', 'No company default data available.', 'info');
            }
        } catch (error) {
            showAlert('Error', 'Failed to sync company default data. Please try again later.', 'error');
        }
    };

    const create_default_data = async () => {
        // Clear previous messages
        $('#alert-message').hide().removeClass('alert-success alert-danger').text('');

        try {
            const url = '/api/global_database/create_default_data'; // Replace with actual URL
            const response = await fetch(url, {
                method: 'POST', // Changed to POST
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now(),
                    'Content-Type': 'application/json' // Ensure proper content type
                }
            });

            if (!response.ok) {
                throw new Error('Network response was not ok ' + response.statusText);
            }

            const respJson = await response.json();
            let success = parseInt(respJson.SUCCESS);

            if (success > 0) {
                await db_upgrade();
                console.log('Default data created successfully');
                $('#alert-message').addClass('alert-success').text('Default data was successfully created.').show();
            } else {
                console.error('Failed to create default data');
                $('#alert-message').addClass('alert-danger').text('Failed to create default data. Please try again later.').show();
            }
        } catch (error) {
            console.error(`AJAX request failed: ${error.responseText || error.message}`);
            toastr.error(`An error occurred while processing your request: ${error.responseText || error.message}`, "Error", {closeButton: true, tapToDismiss: false});
        }
    };

    const db_upgrade = async () => {
        try {
            const resp = await $.ajax({
                url: '/api/global_database/db_upgrade',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + $("#CL_APP_KEY").val(),
                    'mid': $("#CL_ID").val(),
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now(),
                    'contentType': 'application/json'
                }
            });
            let json = JSON.parse(resp);
            let success = json.SUCCESS;

            if (success > 0) {
                $("#CLEANUP_DATABASE").modal('hide');
                loadData();
                console.log('Database upgrade successfully');
                $('#alert-message').addClass('alert-success').text('The database was successfully upgraded.').show();
            } else {
                console.error('Failed to create default data');
                $('#alert-message').addClass('alert-danger').text('Failed to upgrade the database. Please try again later.').show();
            }
        } catch (error) {
            console.error(`AJAX request failed: ${error.responseText || error.message}`);
            toastr.error(`An error occurred while processing your request: ${error.responseText || error.message}`, "Error", {closeButton: true, tapToDismiss: false});
        }
    };

    const loadData = () => {
        $.ajax({
            url: '/api/admin/company',
            type: 'GET',
            success: (resp) => {
                try {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        updateDataTable(json.RS);
                        company_list = json.RS;
                    } else {
                        updateDataTable([]);
                        company_list = [];
                    }
                } catch (error) {
                    console.error('Error parsing JSON response:', error);
                    updateDataTable([]);
                    company_list = [];
                }
            },
            error: (jqXHR, textStatus, errorThrown) => {
                console.error('AJAX request failed:', textStatus, errorThrown);
                updateDataTable([]);
                company_list = [];
            }
        });
    };

    const updateDataTable = (data) => {
        let table = $(".datatable").DataTable();
        table.clear();

        const rows = data.map((d, i) => {
            let display = parseInt(d.IS_DATABASE) === 0 ? 'style="display: none"' : '';
            let mode = parseInt(d.IS_DATABASE) === 0
                    ? '<span class="bg-lightred badges">Test</span>'
                    : '<span class="bg-lightgreen badges">Live</span>';

            let dbStatus = parseInt(d.IS_DATABASE) === 0
                    ? ''
                    : parseInt(d.DB_VERSION) === current_db_version
                    ? '<span class="bg-lightgreen badges">Updated</span>'
                    : '<span class="bg-lightred badges">Update Required</span>';

            let registered = parseInt(d.REGISTER_ON) > 0 ? formatTimestampToDate(parseInt(d.REGISTER_ON)) : "-";
            let validTill = parseInt(d.VALID_TILL) > 0 ? formatTimestampToDate(parseInt(d.VALID_TILL)) : "-";
            let lastActive = parseInt(d.LAST_ACTIVE) > 0 ? formatTimestampToDate(parseInt(d.LAST_ACTIVE)) : "-";
            
            let addressTruncated = d.ADDRESS !== null && d.ADDRESS.length > 30 ? d.ADDRESS.substring(0, 30) + '...' : d.ADDRESS;

            return [
                i + 1,
                `${d.COMPANY_NAME}<br>${d.UUID}`,
                `${d.EMAIL}<br>${d.PHONE_NO}`,
                `${registered}<br>${validTill}`,
                lastActive,
                `${addressTruncated}<br>${d.CITY}, ${d.STATE}`,
                mode,
                dbStatus,
                `<td class="text-center">
                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu">
                    <li><a href="javascript:void(0);" class="dropdown-item"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">View Details</a></li>
                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_company_details_btn(${d.ID})"><img src="/assets/img/icons/edit.svg" class="me-2" alt="img">Update Company</a></li>
                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_database_btn(${d.ID})"><img src="/assets/img/icons/dollar-square.svg" class="me-2" alt="img">Update Database</a></li>
                    <li ${display}><a href="javascript:void(0);" class="dropdown-item" onclick="cleanup_database_model(${d.ID})"><img src="/assets/img/icons/dollar-square.svg" class="me-2" alt="img">Cleanup Database</a></li>
                    <li><a href="javascript:void(0);" class="dropdown-item confirm-text"><img src="/assets/img/icons/delete1.svg" class="me-2" alt="img">Delete</a></li>
                </ul>
            </td>`
            ];
        });

        table.rows.add(rows).draw();
    };

    const cleanup_database_model = (id) => {
        let comp = company_list.find(company => parseInt(company.ID) === id);
        if (comp) {
            $("#CL_ID").val(comp.ID);
            $("#CL_APP_KEY").val(comp.APP_KEY);
            $("#CLEANUP_DATABASE").modal('show');
        }
    };

    const update_all_database = () => {
        update_required_company = [];

        for (let i = 0; i < company_list.length; i++) {
            let company = company_list[i];

            if (parseInt(company.IS_DATABASE) > 0 && parseInt(company.DB_VERSION) !== parseInt(current_db_version)) {
                update_required_company.push(company);
            }
        }
        $("#alert-message-up").addClass('show');
        $("#alert-message-up").html(`<strong>Total Company : ${update_required_company.length}</strong>`);
        $("#BLK_DATABASE_UPDATE").modal("show");
        if (update_required_company.length > 0) {
            $("#DATABASE_UPDATE_BTN").prop('disabled', false);
        }
    };

    const upgrade_database_all = async () => {
        $(document).on("click", "#DATABASE_UPDATE_BTN", async () => {
            if (!Array.isArray(update_required_company) || update_required_company.length === 0) {
                console.error("No companies to update.");
                return;
            }

            const incPer = 100 / update_required_company.length;
            let prog = 0;
            updateProgressBar(0);
            for (const company of update_required_company) {
                try {
                    await upgrade_database(company);
                    prog += incPer;
                    updateProgressBar(prog);
                } catch (error) {
                    console.error(`Failed to update database for company ${company}:`, error);
                }
            }
            console.log("All database updates complete.");
            $("#DATABASE_UPDATE_BTN").prop('disabled', true);
            loadData();
        });
    };

    const upgrade_database = async (company) => {
        try {
            $("#alert-message-up").html(`<strong>Company Name : ${company.COMPANY_NAME}</strong>`);

            const load_tables = await $.ajax({
                url: '/api/global_database/get_table_list',
                type: 'GET',
                headers: {
                    'Authorization': `Bearer ${company.APP_KEY}`,
                    'mid': `${company.ID}`,
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            let t_json = JSON.parse(load_tables);
            let success = parseInt(t_json.SUCCESS);

            if (success > 0) {
                let table_list = t_json.RS;
                for (let i = 0; i < table_list.length; i++) {
                    await setTable(company, table_list[i]);
                }
            }

            const load_views = await $.ajax({
                url: '/api/global_database/get_view_table_list',
                type: 'GET',
                headers: {
                    'Authorization': `Bearer ${company.APP_KEY}`,
                    'mid': `${company.ID}`,
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            let v_json = JSON.parse(load_views);
            let v_success = parseInt(v_json.SUCCESS);
            if (v_success > 0) {
                let view_list = v_json.RS;
                for (var i = 0; i < view_list.length; i++) {
                    await setViewTables(company, view_list[i]);
                }
            }

            await createSyncFunction(company, 'sync_company_settings_data', 'company settings data');
            await createSyncFunction(company, 'sync_counter_pos_data', 'counter POS data');
            await createSyncFunction(company, 'sync_industry_config_data', 'industry config data');
            await createSyncFunction(company, 'sync_inventory_brands_data', 'inventory brands data');
            await createSyncFunction(company, 'sync_inventory_category_data', 'inventory category data');
            await createSyncFunction(company, 'sync_inventory_godown_data', 'inventory godown data');
            await createSyncFunction(company, 'sync_inventory_types_data', 'inventory types data');
            await createSyncFunction(company, 'sync_inventory_units_data', 'inventory units data');
            await createSyncFunction(company, 'sync_languages_data', 'languages data');
            await createSyncFunction(company, 'sync_ledger_group_data', 'ledger group data');
            await createSyncFunction(company, 'sync_ledger_master_data', 'ledger master data');
            await createSyncFunction(company, 'sync_inv_voucher_types_data', 'inventory voucher types data');
            await createSyncFunction(company, 'sync_modules_data', 'modules data');
            await createSyncFunction(company, 'sync_palce_list_data', 'place list data');
            await createSyncFunction(company, 'sync_report_config_data', 'report config data');
            await createSyncFunction(company, 'sync_statutory_master_data', 'statutory master data');
            await createSyncFunction(company, 'sync_type_list_data', 'type list data');
            await createSyncFunction(company, 'sync_user_settings_data', 'user settings data');
            await createSyncFunction(company, 'sync_window_config_data', 'window config data');
            await createSyncFunction(company, 'sync_invoice_config_data', 'invoice config data');
            await createSyncFunction(company, 'sync_user_list_data', 'user list data');
            await createSyncFunction(company, 'sync_invoice_settings_data', 'invoice settings data');
            await createSyncFunction(company, 'sync_system_settings_data', 'system settings data');

            const db_upgrade = await $.ajax({
                url: '/api/global_database/db_upgrade',
                type: 'GET',
                headers: {
                    'Authorization': `Bearer ${company.APP_KEY}`,
                    'mid': `${company.ID}`,
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

        } catch (e) {

        }
    };

    const setTable = async (company, table_name) => {
        try {
            await $.ajax({
                url: '/api/global_database/set_table/' + table_name,
                type: 'GET',
                headers: {
                    'Authorization': `Bearer ${company.APP_KEY}`,
                    'mid': `${company.ID}`,
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
        } catch (error) {
            console.error('Error processing table:', table_name, error);
            throw error;
        }
    };

    const setViewTables = async (company, view_name) => {
        try {
            await $.ajax({
                url: '/api/global_database/set_view_table/' + view_name,
                type: 'GET',
                headers: {
                    'Authorization': `Bearer ${company.APP_KEY}`,
                    'mid': `${company.ID}`,
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
        } catch (error) {
            console.error('Error processing view table:', view_name, error);
            throw error;
        }
    };

    const createSyncFunction = async (company, endpoint, operationName) => {
        try {
            const resp = await $.ajax({
                url: `/api/global_database/${endpoint}`,
                type: 'GET',
                headers: {
                    'Authorization': `Bearer ${company.APP_KEY}`,
                    'mid': `${company.ID}`,
                    'uid': 0,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            let json = JSON.parse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                console.log(`${operationName} success`);
            } else {
                console.log(`${operationName} success zero`);
            }
        } catch (error) {
            console.error(`Error syncing ${operationName}:`, error);
            throw error;
        }
    };

    const showAlert = (headline, message, type) => {
        let html = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
                                <strong>${headline}</strong> ${message}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                                `;
        $("#massage").html(html);
    };

    const updateProgressBar = (progress) => {
        var $progressBar = $('#progress-bar-up-db');
        $progressBar.css('width', progress + '%');
        $progressBar.attr('aria-valuenow', progress);
        $progressBar.text(progress.toFixed(2) + '%');
    };

    const update_database_btn = (id) => {
        let comp = company_list.find(company => parseInt(company.ID) === id);
        if (comp) {
            $("#IS_DATABASE").val(comp.IS_DATABASE);
            $("#HOST_NAME").val(comp.HOST_NAME);
            $("#DATABASE_NAME").val(comp.DATABASE_NAME);
            $("#DB_USER_NAME").val(comp.DB_USER_NAME);
            $("#DB_PASSWORD").val(comp.DB_PASSWORD);
            $("#FISCAL_YEAR").val(comp.FISCAL_YEAR);
            $("#DB_VERSION").val(comp.DB_VERSION);
            $("#DB_ID").val(comp.ID);
            $("#company_database_offcanvas").offcanvas("show");
        }
    };

    const update_company_details_btn = (id) => {
        let comp = company_list.find(company => parseInt(company.ID) === id);

        if (comp) {
            $("#COMPANY_ID").val(comp.ID);
            $("#COMPANY_NAME").val(comp.COMPANY_NAME);
            $("#TAG_LINE").val(comp.TAG_LINE);
            $("#PHONE_NO").val(comp.PHONE_NO);
            $("#EMAIL").val(comp.EMAIL);
            $("#ADDRESS").val(comp.ADDRESS);
            $("#CITY").val(comp.CITY);
            $("#STATE").val(comp.STATE);
            $("#COUNTRY").val(comp.COUNTRY);
            $("#ZIP").val(comp.ZIP);
            $("#OWNER_NAME").val(comp.OWNER_NAME);
            $("#OWNER_PHONE").val(comp.OWNER_PHONE);
            $("#company_details_offcanvas").offcanvas("show");
        }
    };

    const submit_company_details_form = () => {
        $(document).on("click", "#submit_details_button", (e) => {
            e.preventDefault();

            const submitBtn = $("#submit_details_button");
            submitBtn.prop("disabled", true);

            if (checkIsEmpty("#COMPANY_NAME")) {
                toastr.warning("The company name is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
                submitBtn.prop("disabled", false);
                return;
            }

            $.ajax({
                url: "/api/admin/submit_company_details_form",
                type: "POST",
                data: $("#company_details_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getUserAppKey() ?>',
                    'mid': '<?= Session::getUserId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);

                    if (success > 0) {
                        toastr.success("Company details submitted successfully!", "Success", {closeButton: true, tapToDismiss: false});
                        $("#company_details_form")[0].reset();
                        $("#company_details_offcanvas").offcanvas("hide");
                        loadData();
                    } else {
                        if (success < 0) {
                            toastr.error("You are not authorized to perform this action.", "Unauthorized", {closeButton: true, tapToDismiss: false});
                        } else {
                            toastr.error("Failed to submit company details. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                        }
                    }
                },
                error: (xhr, status, error) => {
                    if (xhr.status === 401) {
                        toastr.error("Session expired. Please login again.", "Unauthorized", {closeButton: true, tapToDismiss: false});
                    } else {
                        toastr.error("An error occurred while submitting the form. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                    }
                },
                complete: () => {
                    submitBtn.prop("disabled", false);
                }
            });
        });
    };

    const submit_company_database_form = () => {
        $(document).on("click", "#submit_database_button", (e) => {
            e.preventDefault();
            const submitBtn = $("#submit_database_button");
            submitBtn.prop("disabled", true);

            if (checkIsEmpty("#HOST_NAME")) {
                toastr.warning("The host name is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
                submitBtn.prop("disabled", false);
                return;
            }

            if (checkIsEmpty("#DATABASE_NAME")) {
                toastr.warning("The database name is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
                submitBtn.prop("disabled", false);
                return;
            }

            if (checkIsEmpty("#DB_USER_NAME")) {
                toastr.warning("The user name is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
                submitBtn.prop("disabled", false);
                return;
            }

            if (checkIsEmpty("#DB_PASSWORD")) {
                toastr.warning("The password is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
                submitBtn.prop("disabled", false);
                return;
            }

            $.ajax({
                url: "/api/admin/submit_company_details_form",
                type: "POST",
                data: $("#company_database_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getUserAppKey() ?>',
                    'mid': '<?= Session::getUserId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);

                    if (success > 0) {
                        toastr.success("Company database submitted successfully!", "Success", {closeButton: true, tapToDismiss: false});
                        $("#company_database_form")[0].reset();
                        $("#company_database_offcanvas").offcanvas("hide");
                        loadData();
                    } else {
                        if (success < 0) {
                            toastr.error("You are not authorized to perform this action.", "Unauthorized", {closeButton: true, tapToDismiss: false});
                        } else {
                            toastr.error("Failed to submit company database. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                        }
                    }
                },
                error: (xhr, status, error) => {
                    if (xhr.status === 401) {
                        toastr.error("Session expired. Please login again.", "Unauthorized", {closeButton: true, tapToDismiss: false});
                    } else {
                        toastr.error("An error occurred while submitting the form. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                    }
                },
                complete: () => {
                    submitBtn.prop("disabled", false);
                }
            });
        });
    };

    const send_bulk_reminder = () => {
        const btn = $("#send_bulk_reminder_btn");
        const originalHtml = btn.html();
        btn.html('<i class="fa fa-spinner fa-spin me-1"></i>Sending...');
        btn.prop("disabled", true);
        
        $.ajax({
            url: "/api/admin/send_bulk_reminder",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getUserAppKey() ?>',
                'mid': '<?= Session::getUserId() ?>',
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success(json.MASSAGE, "Success", {closeButton: true, tapToDismiss: false});
                } else if (parseInt(json.SUCCESS) < 0) {
                    toastr.error(json.MASSAGE, "Unauthorized", {closeButton: true, tapToDismiss: false});
                } else {
                    toastr.error(json.MASSAGE, "Error", {closeButton: true, tapToDismiss: false});
                }
            },
            error: (xhr, status, error) => {
                toastr.error("Failed to send reminders.", "Error", {closeButton: true, tapToDismiss: false});
            },
            complete: () => {
                btn.html(originalHtml);
                btn.prop("disabled", false);
            }
        });
    };
</script>

