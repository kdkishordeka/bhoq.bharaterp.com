<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked ' . ' value="1" ' : ' value="0" ';
}

require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="    padding-left: 24px; padding-right: 24px; padding-top: 24px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">User List</h4>
                    <h6>Manage your user list</h6>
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
                    <a id="sync_user_btn" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="add_new_btn"><i class="ti ti-circle-plus me-1"></i>Add New</a>
            </div>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-added" id="exsting_user_btn"><i class="ti ti-circle-plus me-1"></i>Existing User</a>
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
                                <th style="width: 20px">Sl No</th>
                                <th>User Name </th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th class="text-center">Status</th>
                                <th class="no-sort text-center" style="width: 30px">Action</th>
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
<form id="user_from">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_sidebar" style="min-width: 500px;">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create User</h3>
                <p class="text-light">Add new user or modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 mb-3">
                    <div class="form-group">
                        <label>User Name<samp class="text-danger">*</samp> :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("NAME", NULL) ?> oninput="this.value = this.value.toUpperCase();"/>
                    </div>
                </div>
                <div class="col-6 mb-3">
                    <div class="form-group">
                        <label>Phone No<samp class="text-danger">*</samp> :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("PHONE_NO", NULL) ?> oninput="validate_phone_input(event)" maxlength="10"/>
                    </div>
                </div>
                <div class="col-6 mb-3">
                    <div class="form-group">
                        <label>Email<samp class="text-danger">*</samp> :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("EMAIL", NULL) ?> oninput="this.value = this.value.toLowerCase();"/>
                    </div>
                </div>
                <div class="col-6 mb-3">
                    <div class="form-group">
                        <label>Password<samp class="text-danger">*</samp> :</label>
                        <div class="pass-group">
                            <input type="password" class="form-control" <?= Session::getTextFieldValue("PASSWORD", NULL) ?>/>
                            <span class="fas toggle-password fa-eye"></span>
                        </div>
                    </div>
                </div>
                <div class="col-6 mb-3">
                    <div class="form-group">
                        <label>Confirm Password<samp class="text-danger">*</samp> :</label>
                        <div class="pass-group">
                            <input type="password" class="form-control" id="CONFIRM_PASSWORD"/>
                            <span class="fas toggle-password fa-eye"></span>
                        </div>
                    </div>
                </div>
                <div class="col-12 mb-3">
                    <div class="form-group">
                        <label>Access Role<samp class="text-danger">*</samp> :</label>
                        <select class="form-select" <?= Session::getTextFieldValue("ACCESS", NULL) ?>>
                            <option value="USER">USER</option>
                            <option value="ACCOUNTS">ACCOUNTS</option>
                            <option value="MANAGER">MANAGER</option>
                            <option value="ADMIN">ADMIN</option>
                            <option value="AGENT">AGENT</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <input type="hidden" <?= Session::getTextFieldValue("PARENT_ID", ["PARENT_ID" => Session::getUserId()]) ?>/>
        <input type="hidden" <?= Session::getTextFieldValue("CREATE_BY", ["CREATE_BY" => Session::getUserId()]) ?>/>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset Settings">
                        <i class="ti ti-restore me-1"></i>Reset
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" class="btn btn-primary w-100" id="submit_btn"
                       role="button" aria-label="Submit Selection">
                        <i class="ti ti-check me-1"></i>Submit
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<form id="access_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="update_access" style="min-width: 500px;">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Update user access</h3>
                <p class="text-light">User access modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 mb-3">
                    <div class="form-group">
                        <label>User Name<samp class="text-danger">*</samp> :</label>
                        <input type="text" class="form-control" id="XNAME" name="NAME"/>
                    </div>
                </div>
                <div class="col-6 mb-3">
                    <div class="form-group">
                        <label>Phone No<samp class="text-danger">*</samp> :</label>
                        <input type="text" class="form-control" id="XPHONE" name="PHONE" oninput="validate_phone_input(event)" maxlength="10"/>
                    </div>
                </div>
                <div class="col-6 mb-3">
                    <div class="form-group">
                        <label>Email<samp class="text-danger">*</samp> :</label>
                        <input type="text" class="form-control" id="XEMAIL" name="EMAIL" oninput="this.value = this.value.toLowerCase();"/>
                    </div>
                </div>
                <div class="col-12 mb-3">
                    <div class="form-group">
                        <label>Access Role<samp class="text-danger">*</samp> :</label>
                        <select class="form-select" id="XACCESS" name="ACCESS">
                            <option value="USER">USER</option>
                            <option value="ACCOUNTS">ACCOUNTS</option>
                            <option value="MANAGER">MANAGER</option>
                            <option value="ADMIN">ADMIN</option>
                            <option value="AGENT">AGENT</option>
                        </select>
                    </div>
                </div>
                <div class="col-12 mb-3">
                    <div class="form-group">
                        <label>Status<samp class="text-danger">*</samp> :</label>
                        <select class="form-select" id="IS_ACTIVE" name="IS_ACTIVE">
                            <option value="1">YES</option>
                            <option value="0">NO</option>
                        </select>
                    </div>
                </div>
                <input type="hidden" <?= Session::getTextFieldValue("UUID", NULL) ?>/>
            </div>
        </div>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset Settings">
                        <i class="ti ti-restore me-1"></i>Reset
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="submit_btn_access" class="btn btn-primary w-100" 
                       role="button" aria-label="Submit Selection">
                        <i class="ti ti-check me-1"></i>Submit  <!-- Changed to 'check' icon -->
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<form id="exsting_user_from">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="exsting_user_sidebar" style="min-width: 500px;">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Search existing user</h3>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 mb-3">
                    <div class="form-group">
                        <label class="form-label">Phone No<samp class="text-danger">*</samp> :</label>
                        <input type="text" class="form-control" name="SEARCH_PHONE_NO" id="SEARCH_PHONE_NO" oninput="validate_phone_input(event)" maxlength="10"/>
                    </div>
                </div>
                <div id="div_user_name" class="col-12 mb-3 d-none">
                    <div class="form-group">
                        <label class="form-label">User Name<samp class="text-danger">*</samp> :</label>
                        <input type="text" class="form-control" name="USER_NAME" id="USER_NAME" readonly/>
                    </div>
                </div>
                <div id="div_user_access" class="col-12 mb-3 d-none">
                    <div class="form-group">
                        <label>Access Role<samp class="text-danger">*</samp> :</label>
                        <select class="form-select" <?= Session::getTextFieldValue("USER_ACCESS", NULL) ?>>
                            <option value="USER">USER</option>
                            <option value="ACCOUNTS">ACCOUNTS</option>
                            <option value="MANAGER">MANAGER</option>
                            <option value="ADMIN">ADMIN</option>
                            <option value="AGENT">AGENT</option>
                        </select>
                    </div>
                </div>
                <div id="div_user_otp" class="col-12 mb-3 d-none">
                    <label class="form-label">OTP<samp class="text-danger">*</samp> :</label>
                    <input type="text" class="form-control" name="INPUT_OTP" id="INPUT_OTP" oninput="validate_phone_input(event)" maxlength="6"/>
                </div>
            </div>
        </div>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset Settings">
                        <i class="ti ti-restore me-1"></i>Reset
                    </a>
                </div>
                <div class="col-6">
                    <button type="button" class="btn btn-submit w-100" id="search_existing_user">Search Now</button>
                    <button type="submit" class="btn btn-submit w-100 d-none" id="exsting_user_submit_btn">Submit</button>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Modal: User Godown Mapping Matrix -->
<div class="modal fade" id="modal_user_godowns" tabindex="-1" aria-labelledby="modal_user_godowns_title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-0">
            <!-- Header -->
            <div class="modal-header border-bottom py-3 px-4 bg-white d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-3 me-3" style="width: 44px; height: 44px; min-width: 44px;">
                        <i class="ti ti-shield-lock fs-22"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modal_user_godowns_title">
                            Warehouse & Godown Access
                        </h5>
                        <p class="text-muted fs-12 mb-0">
                            Configure permissions for: <span id="godown_modal_user_name" class="fw-bold text-primary"></span>
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center">
                    <span id="godown_modal_count_badge" class="badge bg-light text-primary border border-primary-subtle rounded-pill fs-11 px-3 py-1 me-2 d-none d-sm-inline-block">
                        0 Locations
                    </span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <!-- Context Info Notice -->
            <div class="alert alert-soft-primary d-flex align-items-center mb-0 border-0 rounded-0 py-2 px-4 fs-12 text-muted">
                <i class="ti ti-info-circle fs-16 text-primary me-2 flex-shrink-0"></i>
                <div>
                    Define specific warehouse permissions for this user. Toggling <strong>Bill</strong> permits sales/POS transactions, while <strong>Default</strong> sets their initial active warehouse upon login.
                </div>
            </div>

            <!-- Toolbar & Presets -->
            <div class="bg-light border-bottom py-2 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center" style="max-width: 250px;">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 py-1"><i class="ti ti-search text-muted fs-12"></i></span>
                        <input type="text" id="godown_modal_search" class="form-control border-start-0 py-1" placeholder="Filter warehouse..." style="font-size: 12px;">
                    </div>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-1">
                    <span class="text-muted fs-11 me-1 text-uppercase fw-semibold" style="letter-spacing: 0.5px;">Presets:</span>
                    <button type="button" class="btn btn-xs btn-outline-success rounded-pill px-2 py-1 fs-11" onclick="applyGodownPreset('all')">
                        <i class="ti ti-check me-1"></i>Grant All
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 fs-11" onclick="applyGodownPreset('cashier')">
                        <i class="ti ti-device-laptop me-1"></i>Cashier Only
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-info rounded-pill px-2 py-1 fs-11" onclick="applyGodownPreset('view')">
                        <i class="ti ti-eye me-1"></i>View Only
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 fs-11" onclick="applyGodownPreset('clear')">
                        <i class="ti ti-x me-1"></i>Clear All
                    </button>
                </div>
            </div>

            <!-- Table Body -->
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table_godown_permissions">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 45px;">#</th>
                                <th style="min-width: 200px;">Warehouse / Godown</th>
                                <th class="text-center" style="width: 85px;">
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="d-flex align-items-center fs-11"><i class="ti ti-eye text-info me-1"></i>View</span>
                                        <div class="form-check form-switch m-0 mt-1">
                                            <input type="checkbox" class="form-check-input" id="toggle_all_view" title="Toggle All View" style="cursor: pointer; width: 2em; height: 1em;">
                                        </div>
                                    </div>
                                </th>
                                <th class="text-center" style="width: 85px;">
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="d-flex align-items-center fs-11"><i class="ti ti-shopping-cart text-success me-1"></i>Bill</span>
                                        <div class="form-check form-switch m-0 mt-1">
                                            <input type="checkbox" class="form-check-input" id="toggle_all_bill" title="Toggle All Bill" style="cursor: pointer; width: 2em; height: 1em;">
                                        </div>
                                    </div>
                                </th>
                                <th class="text-center" style="width: 90px;">
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="d-flex align-items-center fs-11"><i class="ti ti-arrows-left-right text-warning me-1"></i>Transfer</span>
                                        <div class="form-check form-switch m-0 mt-1">
                                            <input type="checkbox" class="form-check-input" id="toggle_all_transfer" title="Toggle All Transfer" style="cursor: pointer; width: 2em; height: 1em;">
                                        </div>
                                    </div>
                                </th>
                                <th class="text-center" style="width: 85px;">
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="d-flex align-items-center fs-11"><i class="ti ti-adjustments text-danger me-1"></i>Adjust</span>
                                        <div class="form-check form-switch m-0 mt-1">
                                            <input type="checkbox" class="form-check-input" id="toggle_all_adjust" title="Toggle All Adjust" style="cursor: pointer; width: 2em; height: 1em;">
                                        </div>
                                    </div>
                                </th>
                                <th class="text-center" style="width: 85px;">
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="d-flex align-items-center fs-11"><i class="ti ti-star text-warning me-1"></i>Default</span>
                                        <span class="text-muted fs-10 mt-1">Initial</span>
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody id="modal_godown_list_body">
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer bg-white border-top py-3 px-4 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center text-muted fs-12">
                    <i class="ti ti-shield-check text-success fs-16 me-1"></i>
                    <span id="godown_summary_text">0 locations configured</span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-white border px-3 btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary btn-sm px-4 shadow-sm" id="btn_save_user_godowns" onclick="save_user_godowns()">
                        <i class="ti ti-device-floppy me-1"></i>Save Permissions
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Godown Permissions Modal UI */
    #modal_user_godowns .modal-content {
        border-radius: 14px;
        border: none;
        box-shadow: 0 20px 60px rgba(15, 23, 42, 0.18);
        overflow: hidden;
    }
    #modal_user_godowns .modal-header {
        background: #ffffff;
        border-bottom: 1px solid #eef2f6;
        padding: 16px 20px;
    }
    #modal_user_godowns .modal-body {
        background: #ffffff;
    }
    #modal_user_godowns .table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid #e2e8f0;
        padding: 10px 12px;
    }
    #modal_user_godowns .table tbody td {
        padding: 10px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    #modal_user_godowns .table tbody tr:hover {
        background-color: #f8fafc;
    }
    #modal_user_godowns .table tbody tr.row-is-default {
        background-color: #f6f8ff;
    }
    .godown-perm-switch .form-check-input {
        width: 2.2em;
        height: 1.15em;
        cursor: pointer;
    }
    .godown-perm-switch .form-check-input:checked {
        background-color: #7367f0;
        border-color: #7367f0;
    }
    .godown-radio-default .form-check-input {
        width: 1.25em;
        height: 1.25em;
        cursor: pointer;
    }
    .godown-radio-default .form-check-input:checked {
        background-color: #ff9f43;
        border-color: #ff9f43;
    }
    .alert-soft-primary {
        background-color: #f0f4ff;
        color: #3b5998;
    }
    .btn-xs {
        padding: 2px 8px;
        font-size: 11px;
        line-height: 1.4;
    }
</style>
<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];

    $(document).ready(() => {
        $(".toggle-password").click(function () {
            let input = $(this).siblings("input");
            let icon = $(this);

            if (input.attr("type") === "password") {
                input.attr("type", "text");
                icon.removeClass("fa-eye-slash").addClass("fa-eye");
            } else {
                input.attr("type", "password");
                icon.removeClass("fa-eye").addClass("fa-eye-slash");
            }
        });

        setupFormKeyEvents("#user_from");
        insertData();
        createUser();
        user_form_submit();
        load_data_list();
        sync_user_btn_click();
        exsting_user_btn_click();
        search_existing_user_submit();
        exsting_user_submit();
        access();
    });

    const exsting_user_btn_click = () => {
        $(document).on("click", "#exsting_user_btn", () => {
            $("#SEARCH_PHONE_NO").prop("readonly", false);
            $("#div_user_name").addClass('d-none');
            $("#div_user_access").addClass('d-none');
            $("#div_user_otp").addClass('d-none');
            $("#exsting_user_submit_btn").addClass('d-none');
            $("#exsting_user_sidebar").offcanvas('show');
            $("#exsting_user_from")[0].reset();
            $("#USER_ID").val('0');
            $("#search_existing_user").removeClass('d-none');
        });
    };

    const search_existing_user_submit = () => {
        $(document).on("click", "#search_existing_user", (e) => {
            e.preventDefault();
            let $btn = $("#search_existing_user");
            let phoneNo = $("#SEARCH_PHONE_NO").val().trim();

            if (checkIsEmpty("#SEARCH_PHONE_NO")) {
                toastr.error("Phone number field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (phoneNo.length !== 10) {
                $("#SEARCH_PHONE_NO").focus();
                toastr.error("Please enter a valid phone number!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }

            $btn.prop("disabled", true).text("Searching...");

            $.ajax({
                url: "/api/crm_users/search_existing_user",
                type: "POST",
                data: {PHONE_NO: phoneNo},
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let response = JSON.parse(resp);
                    if (response.SUCCESS === -3) {
                        toastr.warning("This user is already assigned to this company.", "User Exists", {closeButton: true, tapToDismiss: false});
                    } else if (response.SUCCESS === -2) {
                        toastr.error("This phone number is not registered.", "Not Found", {closeButton: true, tapToDismiss: false});
                    } else if (response.SUCCESS === -1) {
                        toastr.error("Unauthorized access!", "Error", {closeButton: true, tapToDismiss: false});
                    } else if (response.SUCCESS > 0) {
                        toastr.success("OTP sent successfully! Please check your phone.", "OTP Sent", {closeButton: true, tapToDismiss: false});
                        $("#SEARCH_PHONE_NO").prop("readonly", true);
                        $("#div_user_name").removeClass('d-none');
                        $("#div_user_access").removeClass('d-none');
                        $("#div_user_otp").removeClass('d-none');
                        $("#exsting_user_submit_btn").removeClass('d-none');
                        $("#search_existing_user").addClass('d-none');
                        $("#USER_NAME").val(response.RS.NAME);
                        $("#USER_ACCESS").val('ADMIN');
                        $("#USER_ID").val(response.RS.ID);
                    } else {
                        toastr.error("Transaction failed. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                    }
                },
                error: () => {
                    toastr.error("An error occurred. Please try again later.", "Request Failed", {closeButton: true, tapToDismiss: false});
                },
                complete: () => {
                    $btn.prop("disabled", false).text("Search User");
                }
            });
        });
    };

    const exsting_user_submit = () => {
        $(document).on("click", "#exsting_user_submit_btn", (e) => {
            e.preventDefault();
            if (checkIsEmpty("#INPUT_OTP")) {
                toastr.error("OTP field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                return;
            }
            $.ajax({
                url: "/api/crm_users/exsting_user_submit",
                type: "POST",
                data: $("#exsting_user_from").serialize(),
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        $("#sync_user_btn").trigger('click');
                        $("#exsting_user_sidebar").offcanvas('hide');
                        toastr.success("Exiting user form submited!", "Success", {closeButton: true, tapToDismiss: false});
                    } else {
                        toastr.error("OTP Not Valid!", "Error", {closeButton: true, tapToDismiss: false});
                    }
                }
            });
        });
    };

    const user_form_submit = () => {
        $(document).on("click", "#submit_btn", (e) => {
            e.preventDefault();

            let $submitBtn = $("#submit_btn");
            $submitBtn.prop("disabled", true); // Disable button on click

            if (checkIsEmpty("#NAME")) {
                toastr.warning("User name field is required!", "Form validation", {closeButton: true, tapToDismiss: false});
                $submitBtn.prop("disabled", false);
                return;
            }
            if (checkIsEmpty("#PHONE_NO")) {
                toastr.warning("Phone number field is required!", "Form validation", {closeButton: true, tapToDismiss: false});
                $submitBtn.prop("disabled", false);
                return;
            }
            if (checkIsEmpty("#EMAIL")) {
                toastr.warning("Email field is required!", "Form validation", {closeButton: true, tapToDismiss: false});
                $submitBtn.prop("disabled", false);
                return;
            }
            if (checkIsEmpty("#PASSWORD")) {
                toastr.warning("Password field is required!", "Form validation", {closeButton: true, tapToDismiss: false});
                $submitBtn.prop("disabled", false);
                return;
            }
            if (checkIsEmpty("#CONFIRM_PASSWORD")) {
                toastr.warning("Confirm password field is required!", "Form validation", {closeButton: true, tapToDismiss: false});
                $submitBtn.prop("disabled", false);
                return;
            }
            if ($("#PASSWORD").val() !== $("#CONFIRM_PASSWORD").val()) {
                toastr.warning("Passwords do not match!", "Form validation", {closeButton: true, tapToDismiss: false});
                $submitBtn.prop("disabled", false);
                return;
            }

            $.ajax({
                url: "/api/crm_users/user_form_submit",
                type: "POST",
                data: $("#user_from").serialize(),
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);

                    if (success > 0) {
                        let message = json.MESSAGE || "User form submitted successfully!";
                        toastr.success(message, "Success", {closeButton: true, tapToDismiss: false});
                        $('#sync_user_btn').trigger('click');
                        $("#user_from")[0].reset();
                        $("#create_update_sidebar").offcanvas('hide');
                    } else {
                        switch (success) {
                            case - 1:
                                toastr.error("Unauthorized access! Please log in again.", "Error", {closeButton: true, tapToDismiss: false});
                                break;
                            case - 2:
                                toastr.warning("This phone number already exists!", "Form validation", {closeButton: true, tapToDismiss: false});
                                break;
                            case - 3:
                                toastr.warning("This email address already exists!", "Form validation", {closeButton: true, tapToDismiss: false});
                                break;
                            case - 4:
                                toastr.warning("Both phone number and email address already exist!", "Form validation", {closeButton: true, tapToDismiss: false});
                                break;
                            default:
                                toastr.error("An unknown error occurred. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                                break;
                        }
                    }
                },
                error: () => {
                    toastr.error("Server error! Please try again later.", "Error", {closeButton: true, tapToDismiss: false});
                },
                complete: () => {
                    $submitBtn.prop("disabled", false);
                }
            });
        });
    };

    const access = () => {
        $(document).on("click", "#submit_btn_access", (e) => {
            e.preventDefault();

            let $submitBtn = $("#submit_btn_access");
            $submitBtn.prop("disabled", true); // Disable button on click


            $.ajax({
                url: "/api/user/update",
                type: "POST",
                data: $("#access_form").serialize(),
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);

                    if (success > 0) {
                        let message = json.MESSAGE || "User form submitted successfully!";
                        toastr.success(message, "Success", {closeButton: true, tapToDismiss: false});
                        $("#access_form")[0].reset();
                        $("#update_access").offcanvas('hide');
                        load_data_list();
                    }
                },
                error: () => {
                    toastr.error("Server error! Please try again later.", "Error", {closeButton: true, tapToDismiss: false});
                },
                complete: () => {
                    $submitBtn.prop("disabled", false); // Re-enable button after request
                }
            });
        });
    };

    const report_config_sync = (id) => {
        let data = masterList.find(item => parseInt(item.CONTACT_ID) === parseInt(id));
        if (data) {
            toastr.info("Syncing report config to the server, please wait...", "Processing", {
                closeButton: true,
                tapToDismiss: false,
                timeOut: 0,
                extendedTimeOut: 0
            });
            $.ajax({
                url: "/api/crm_users/report_config_sync/" + id,
                type: "GET",
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    toastr.clear();
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        toastr.success("Report config successfully synced to the server!", "Success", {
                            closeButton: true,
                            tapToDismiss: true
                        });
                    } else {
                        toastr.error("Failed to sync report config to the server. Please try again.", "Error", {
                            closeButton: true,
                            tapToDismiss: true
                        });
                    }
                },
                error: () => {
                    toastr.clear();
                    toastr.error("An error occurred while syncing the report config. Please try again later.", "Error", {
                        closeButton: true,
                        tapToDismiss: true
                    });
                }
            });
        }
    };

    const reset_auth_key = (uuid) => {
        Swal.fire({
            title: 'Are you sure?',
            text: "This will invalidate the user's active login sessions immediately!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, reset it!'
        }).then((result) => {
            if (result.isConfirmed) {
                toastr.info("Resetting user login...", "Processing", {closeButton: true, tapToDismiss: false, timeOut: 0, extendedTimeOut: 0});
                $.ajax({
                    url: "/api/crm_users/reset_auth_key/" + uuid,
                    type: "GET",
                    headers: {
                        'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                        'mid': `<?= Session::getCompanyId() ?>`,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    success: (resp) => {
                        toastr.clear();
                        let json = JSON.parse(resp);
                        if (parseInt(json.SUCCESS) > 0) {
                            toastr.success(json.MASSAGE, "Success", {closeButton: true, tapToDismiss: true});
                        } else {
                            toastr.error(json.MASSAGE, "Error", {closeButton: true, tapToDismiss: true});
                        }
                    },
                    error: () => {
                        toastr.clear();
                        toastr.error("An error occurred while resetting the login. Please try again later.", "Error", {closeButton: true, tapToDismiss: true});
                    }
                });
            }
        });
    };

    const sync_user_btn_click = () => {
        $(document).on("click", "#sync_user_btn", (e) => {
            e.preventDefault();

            toastr.info("Syncing user to the server, please wait...", "Processing", {
                closeButton: true,
                tapToDismiss: false,
                timeOut: 0,
                extendedTimeOut: 0
            });

            $.ajax({
                url: "/api/crm_users/sync_user_to_server",
                type: "GET",
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                datatype: "json",
                success: (resp) => {
                    toastr.clear();

                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);

                    if (success > 0) {
                        toastr.success("User successfully synced to the server!", "Success", {
                            closeButton: true,
                            tapToDismiss: true
                        });
                        load_data_list();
                    } else {
                        toastr.error("Failed to sync user to the server. Please try again.", "Error", {
                            closeButton: true,
                            tapToDismiss: true
                        });
                    }
                },
                error: () => {
                    toastr.clear();
                    toastr.error("An error occurred while syncing the user. Please try again later.", "Error", {
                        closeButton: true,
                        tapToDismiss: true
                    });
                }
            });
        });
    };

    const load_data_list = () => {
        $.ajax({
            url: "/api/crm_users/all",
            type: "GET",
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            datatype: "json",
            success: (resp) => {
                let json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);
                masterList = success > 0 ? json.RS : [];
                update_data_table();
            }
        });
    };

    const update_data_table = () => {
        let table = $(".datatable").DataTable();
        table.clear();
        for (let i = 0; i < masterList.length; i++) {
            let data = masterList[i];
            let newRow = [];
            newRow.push(i + 1);
            priorityColor = 'bg-outline-success'
            switch (data.IS_ACTIVE) {
                case '0':
                    priorityColor = 'bg-outline-danger';
                    break;
                case '1':
                    priorityColor = 'bg-outline-success';
                    break;
            }
            statusLabel = 'Active'
            switch (data.IS_ACTIVE) {
                case '0':
                    statusLabel = 'inActive';
                    break;
                case '1':
                    statusLabel = 'Active';
                    break;
            }
            newRow.push(`<div class="userimgname">
                <a href="javascript:void(0);" class="product-img" onclick="update_item_image(${data.ID})">
                <img src="${data.IMAGE && data.IMAGE !== "''" ? data.IMAGE : '/assets/img/users/user-08.jpg'}" alt="product"></a>
                <a href="javascript:void(0);">${data.NAME}</a></div>`);
            newRow.push(data.PHONE);
            newRow.push(data.EMAIL);
            newRow.push(data.ACCESS);
            newRow.push(`<p class="badge ${priorityColor} badge-lg me-2 mb-0"><i class="fas fa-circle"></i> ${statusLabel}</p>`);
            newRow.push(`<td class="text-center">
                    <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a href="#" class="dropdown-item"><i class="fas fa-eye me-2"></i>View Details</a>
                        </li>
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item" onclick="updateAccess(${data.ID})"><i class="fas fa-edit me-2"></i>Manage User</a>
                        </li>
                        <li>
                            <a href="/user/permission/${data.UUID}" class="dropdown-item"><i class="fas fa-key me-2"></i>User Permissions</a>
                        </li>
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item" onclick="open_user_godowns(${data.CONTACT_ID || data.ID}, '${escape(data.NAME)}')">
                                <i class="fas fa-warehouse me-2 text-primary"></i>Godown Access
                            </a>
                        </li>
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item" onclick="report_config_sync(${data.CONTACT_ID})"><i class="fas fa-sync-alt me-2"></i>Sync Reports</a>
                        </li>
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item" onclick="reset_auth_key('${data.UUID}')"><i class="fas fa-redo-alt me-2"></i>Reset Session</a>
                        </li>
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item confirm-text"><i class="fas fa-trash-alt me-2 text-danger"></i>Delete User</a>
                        </li>								
                    </ul>
                </td>`);
            table.row.add(newRow).draw().node();
            table.cell(i, 5).nodes().to$().addClass('text-center');
        }
        table.draw();
    };

    const updateAccess = (id) => {
        console.log("Current leadList:", masterList); // Debug
        if (!Array.isArray(masterList)) {
            console.error("leadList is not an array:", masterList);
            Swal.fire({
                icon: "error",
                title: "Error",
                text: "No leads available. Please search for a lead first."
            });
            return;
        }

        let lead = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (lead) {
            $("#XNAME").val(lead.NAME);
            $("#XPHONE").val(lead.PHONE);
            $("#XEMAIL").val(lead.EMAIL);
            $("#XACCESS").val(lead.ACCESS);
            $("#IS_ACTIVE").val(lead.IS_ACTIVE);
            $("#UUID").val(lead.UUID);
            $("#update_access").offcanvas('show');
        } else {
            console.error("Lead not found for ID:", id);
            Swal.fire({
                icon: "error",
                title: "Lead Not Found",
                text: "The selected lead could not be found."
            });
        }
    };

    const createUser = () => {
        $(document).on("click", "#add_new_btn", () => {
            //$("#sidebar_title").text("Create User");
            $("#user_from")[0].reset();
            $("#create_update_sidebar").offcanvas('show');
        });
    };

    const insertData = async () => {
        $(document).on("click", "#btnSubmit", async (e) => {
            e.preventDefault();
            if (checkIsEmpty("#NAME")) {
                toastr.warning("User name field is required!", "Form validation", {closeButton: !0, tapToDismiss: !1});
                return;
            }
            if (checkIsEmpty("#PHONE_NO")) {
                toastr.warning("Phone no field is required!", "Form validation", {closeButton: !0, tapToDismiss: !1});
                return;
            } else {
                let phone = await validatePhone($("#PHONE_NO").val());
                if (phone) {
                    try {
                        const resp = await $.ajax({
                            url: "/api/user/phoneExist/",
                            type: "POST",
                            data: {PHONE_NO: $("#PHONE_NO").val()},
                            datatype: "json"
                        });
                        let data = JSON.parse(resp);
                        let success = parseInt(data.SUCCESS);
                        if (success) {
                            toastr.warning("Phone no already exists!", "Form validation", {closeButton: true, tapToDismiss: false});
                            $("#PHONE_NO").focus();
                            return;
                        }
                    } catch (error) {
                        console.error("Error checking email existence:", error);
                    }
                } else {
                    toastr.warning("Please enter a valid Indian phone number!", "Form validation", {closeButton: true, tapToDismiss: false});
                    $("#PHONE_NO").focus();
                    return;
                }
            }
            if (checkIsEmpty("#EMAIL")) {
                toastr.warning("Email field is required!", "Form validation", {closeButton: !0, tapToDismiss: !1});
                return;
            } else {
                let email = await validateEmail($("#EMAIL").val());
                if (email) {
                    try {
                        const resp = await $.ajax({
                            url: "/api/user/emailExist/",
                            type: "POST",
                            data: {EMAIL: $("#EMAIL").val()},
                            datatype: "json"
                        });
                        let data = JSON.parse(resp);
                        let success = parseInt(data.SUCCESS);
                        if (success) {
                            toastr.warning("Email already exists!", "Form validation", {closeButton: true, tapToDismiss: false});
                            $("#EMAIL").focus();
                            return;
                        }
                    } catch (error) {
                        console.error("Error checking email existence:", error);
                    }
                } else {
                    toastr.warning("Please enter a valid email address!", "Form validation", {closeButton: true, tapToDismiss: false});
                    $("#EMAIL").focus();
                    return;
                }
            }
            if (checkIsEmpty("#PASSWORD")) {
                toastr.warning("Password field is required !", "Form validation", {closeButton: !0, tapToDismiss: !1});
                return;
            }
            if (checkIsEmpty("#CONFIRM_PASSWORD")) {
                toastr.warning("Confirm password field is required !", "Form validation", {closeButton: !0, tapToDismiss: !1});
                return;
            }
            if ($("#PASSWORD").val() != $("#CONFIRM_PASSWORD").val()) {
                toastr.warning("Confirm password field is required !", "Form validation", {closeButton: !0, tapToDismiss: !1});
                return;
            }
            try {
                const resp = await $.ajax({
                    url: "/api/user/create",
                    type: "POST",
                    data: $("#user_from").serialize(),
                    headers: {
                        'Authorization': 'Bearer <?= Session::getUserAppKey() ?>',
                        'mid': '<?= Session::getUserId() ?>',
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now(),
                        'contentType': 'application/json'
                    }
                });
                let json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);
                if (success > 0) {
                    toastr.success("Create user successful!", "Form validation", {closeButton: true, tapToDismiss: false});
                    $("#user_create")[0].reset();
                    $("#add_user").modal("hide");
                    load_data_list();
                } else {
                    console.error("Server responded with an error:", json);
                    toastr.error("Failed to create user. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
                }
            } catch (error) {
                console.error("Error creating user:", error);
                toastr.error("An unexpected error occurred. Please try again.", "Error", {closeButton: true, tapToDismiss: false});
            }
        });
    };


    let currentGodownUserId = 0;

    const updateGodownSummary = () => {
        let total = $("#modal_godown_list_body tr.godown-perm-row").length;
        let granted = 0;
        $("#modal_godown_list_body tr.godown-perm-row").each(function () {
            let hasAny = $(this).find(".chk-can-view:checked, .chk-can-bill:checked, .chk-can-transfer:checked, .chk-can-adjust:checked").length > 0;
            if (hasAny)
                granted++;
        });
        $("#godown_modal_count_badge").text(total + (total === 1 ? " Location" : " Locations")).removeClass("d-none");
        $("#godown_summary_text").html(`<strong>${granted}</strong> of ${total} locations granted`);

        if (total > 0) {
            $("#toggle_all_view").prop("checked", $("#modal_godown_list_body .chk-can-view:checked").length === total);
            $("#toggle_all_bill").prop("checked", $("#modal_godown_list_body .chk-can-bill:checked").length === total);
            $("#toggle_all_transfer").prop("checked", $("#modal_godown_list_body .chk-can-transfer:checked").length === total);
            $("#toggle_all_adjust").prop("checked", $("#modal_godown_list_body .chk-can-adjust:checked").length === total);
        }
    };

    const applyGodownPreset = (preset) => {
        let $rows = $("#modal_godown_list_body tr.godown-perm-row");
        if (!$rows.length)
            return;

        if (preset === "all") {
            $rows.find(".chk-can-view, .chk-can-bill, .chk-can-transfer, .chk-can-adjust").prop("checked", true);
        } else if (preset === "cashier") {
            $rows.find(".chk-can-view, .chk-can-bill").prop("checked", true);
            $rows.find(".chk-can-transfer, .chk-can-adjust").prop("checked", false);
        } else if (preset === "view") {
            $rows.find(".chk-can-view").prop("checked", true);
            $rows.find(".chk-can-bill, .chk-can-transfer, .chk-can-adjust").prop("checked", false);
        } else if (preset === "clear") {
            $rows.find(".chk-can-view, .chk-can-bill, .chk-can-transfer, .chk-can-adjust").prop("checked", false);
        }
        updateGodownSummary();
    };

    const open_user_godowns = (userId, userName) => {
        currentGodownUserId = userId;
        $("#godown_modal_user_name").text(unescape(userName));
        $("#godown_modal_search").val("");
        $("#toggle_all_view, #toggle_all_bill, #toggle_all_transfer, #toggle_all_adjust").prop("checked", false);
        $("#modal_godown_list_body").html('<tr><td colspan="7" class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Loading warehouse permissions...</td></tr>');
        $("#modal_user_godowns").modal("show");

        $.ajax({
            url: "/api/inventory/get_user_godowns",
            type: "POST",
            data: {TARGET_USER_ID: userId},
            headers: {
                'Authorization': 'Bearer <?= Session::getUserAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB'
            },
            success: (resp) => {
                try {
                    let json = JSON.parse(resp);
                    if (parseInt(json.SUCCESS) > 0 && Array.isArray(json.RS)) {
                        let rows = "";
                        json.RS.forEach((g, idx) => {
                            let isDefault = (g.IS_DEFAULT == 1);
                            let canView = (g.CAN_VIEW == 1);
                            let canBill = (g.CAN_BILL == 1);
                            let canTransfer = (g.CAN_TRANSFER == 1);
                            let canAdjust = (g.CAN_ADJUST == 1);
                            let gCode = g.GODOWN_CODE ? g.GODOWN_CODE : ('#' + g.GODOWN_ID);
                            let gType = (g.GODOWN_TYPE || 'WAREHOUSE').toUpperCase();

                            rows += `
                                <tr data-godown-id="${g.GODOWN_ID}" class="godown-perm-row ${isDefault ? 'row-is-default' : ''}">
                                    <td class="text-center text-muted fw-semibold">${idx + 1}</td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="d-inline-flex align-items-center justify-content-center ${isDefault ? 'bg-primary text-white shadow-sm' : 'bg-light text-muted'} rounded-2 me-2" style="width: 36px; height: 36px; min-width: 36px;">
                                                <i class="ti ti-building-warehouse fs-16"></i>
                                            </div>
                                            <div>
                                                <div class="d-flex align-items-center">
                                                    <span class="fw-bold text-dark fs-13 godown-row-name">${g.GODOWN_NAME}</span>
                                                    ${isDefault ? '<span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill fs-10 px-2 py-0 ms-1"><i class="ti ti-star me-1"></i>Default</span>' : ''}
                                                </div>
                                                <div class="text-muted fs-11 mt-1 d-flex align-items-center">
                                                    <span class="badge bg-light text-muted border font-monospace py-0 px-1 me-1 fs-10">${gCode}</span>
                                                    <span class="text-capitalize">${gType.toLowerCase()}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="form-check form-switch d-inline-block godown-perm-switch m-0">
                                            <input type="checkbox" class="form-check-input chk-can-view" ${canView ? 'checked' : ''} title="Can view stock and reports">
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="form-check form-switch d-inline-block godown-perm-switch m-0">
                                            <input type="checkbox" class="form-check-input chk-can-bill" ${canBill ? 'checked' : ''} title="Can bill in Sales and POS">
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="form-check form-switch d-inline-block godown-perm-switch m-0">
                                            <input type="checkbox" class="form-check-input chk-can-transfer" ${canTransfer ? 'checked' : ''} title="Can dispatch and receive transfers">
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="form-check form-switch d-inline-block godown-perm-switch m-0">
                                            <input type="checkbox" class="form-check-input chk-can-adjust" ${canAdjust ? 'checked' : ''} title="Can adjust physical inventory">
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="form-check d-inline-block godown-radio-default m-0">
                                            <input type="radio" name="default_godown_radio" class="form-check-input rdo-is-default" ${isDefault ? 'checked' : ''} title="Set as initial login warehouse">
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                        $("#modal_godown_list_body").html(rows);
                        updateGodownSummary();
                    } else {
                        $("#modal_godown_list_body").html('<tr><td colspan="7" class="text-center text-danger py-4"><i class="ti ti-alert-triangle me-1"></i>Failed to load godowns: ' + (json.MESSAGE || 'Error') + '</td></tr>');
                    }
                } catch (e) {
                    $("#modal_godown_list_body").html('<tr><td colspan="7" class="text-center text-danger py-4"><i class="ti ti-alert-triangle me-1"></i>Error loading godown access</td></tr>');
                }
            },
            error: () => {
                $("#modal_godown_list_body").html('<tr><td colspan="7" class="text-center text-danger py-4"><i class="ti ti-wifi-off me-1"></i>Network error loading godown access</td></tr>');
            }
        });
    };

    $(document).on("change", "#toggle_all_view", function () {
        let chk = $(this).is(":checked");
        $("#modal_godown_list_body .chk-can-view").prop("checked", chk);
        updateGodownSummary();
    });

    $(document).on("change", "#toggle_all_bill", function () {
        let chk = $(this).is(":checked");
        $("#modal_godown_list_body .chk-can-bill").prop("checked", chk);
        updateGodownSummary();
    });

    $(document).on("change", "#toggle_all_transfer", function () {
        let chk = $(this).is(":checked");
        $("#modal_godown_list_body .chk-can-transfer").prop("checked", chk);
        updateGodownSummary();
    });

    $(document).on("change", "#toggle_all_adjust", function () {
        let chk = $(this).is(":checked");
        $("#modal_godown_list_body .chk-can-adjust").prop("checked", chk);
        updateGodownSummary();
    });

    $(document).on("change", ".chk-can-view, .chk-can-bill, .chk-can-transfer, .chk-can-adjust", function () {
        updateGodownSummary();
    });

    $(document).on("change", ".rdo-is-default", function () {
        $("#modal_godown_list_body tr.godown-perm-row").removeClass("row-is-default");
        let $row = $(this).closest("tr");
        $row.addClass("row-is-default");
        // Ensure default godown has View and Bill enabled
        $row.find(".chk-can-view").prop("checked", true);
        $row.find(".chk-can-bill").prop("checked", true);
        updateGodownSummary();
    });

    $(document).on("keyup", "#godown_modal_search", function () {
        let q = $(this).val().toLowerCase().trim();
        $("#modal_godown_list_body tr.godown-perm-row").each(function () {
            let name = $(this).find(".godown-row-name").text().toLowerCase();
            let code = $(this).find(".font-monospace").text().toLowerCase();
            $(this).toggle(name.indexOf(q) > -1 || code.indexOf(q) > -1);
        });
    });

    const save_user_godowns = () => {
        if (!currentGodownUserId)
            return;
        let mappings = [];
        $("#modal_godown_list_body tr.godown-perm-row").each(function () {
            let gid = $(this).data("godown-id");
            if (gid) {
                mappings.push({
                    GODOWN_ID: gid,
                    CAN_VIEW: $(this).find(".chk-can-view").is(":checked") ? 1 : 0,
                    CAN_BILL: $(this).find(".chk-can-bill").is(":checked") ? 1 : 0,
                    CAN_TRANSFER: $(this).find(".chk-can-transfer").is(":checked") ? 1 : 0,
                    CAN_ADJUST: $(this).find(".chk-can-adjust").is(":checked") ? 1 : 0,
                    IS_DEFAULT: $(this).find(".rdo-is-default").is(":checked") ? 1 : 0
                });
            }
        });

        let btn = $("#btn_save_user_godowns");
        btn.prop("disabled", true).html('<i class="ti ti-loader animate-spin me-1"></i>Saving...');

        $.ajax({
            url: "/api/inventory/save_user_godowns",
            type: "POST",
            data: {
                TARGET_USER_ID: currentGodownUserId,
                MAPPINGS: JSON.stringify(mappings)
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getUserAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB'
            },
            success: (resp) => {
                btn.prop("disabled", false).html('<i class="ti ti-device-floppy me-1"></i>Save Permissions');
                try {
                    let json = JSON.parse(resp);
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success("Godown access permissions updated successfully!", "Success", {closeButton: true, tapToDismiss: false});
                        $("#modal_user_godowns").modal("hide");
                    } else {
                        toastr.error(json.MESSAGE || "Failed to update permissions", "Error", {closeButton: true, tapToDismiss: false});
                    }
                } catch (e) {
                    toastr.error("Unexpected error saving permissions", "Error", {closeButton: true, tapToDismiss: false});
                }
            },
            error: () => {
                btn.prop("disabled", false).html('<i class="ti ti-device-floppy me-1"></i>Save Permissions');
                toastr.error("Network error while saving godown permissions", "Error", {closeButton: true, tapToDismiss: false});
            }
        });
    };

</script>
