<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content settings-content">
        <div class="page-header settings-pg-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Settings</h4>
                    <h6>Manage your settings on portal</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="add_new_user_access"><i class="ti ti-circle-plus me-1"></i>NEW</a>
            </div>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="settings-wrapper d-flex">
                    <div class="settings-sidebar" id="sidebar2">
                        <div class="sidebar-inner slimscroll">
                            <div id="sidebar-menu5" class="sidebar-menu">
                                <h4 class="fw-bold fs-18 mb-2 pb-2">Settings</h4>
                                <ul>
                            <?php foreach (Menu::getSettingsMenu() as $menu): ?>
                                        <li class="submenu" style="margin-bottom: 2px;">
                                            <a href="javascript:void(0);">
                                                <i data-feather="<?= $menu['icon']; ?>"></i>
                                                <span><?= $menu['label']; ?></span>
                                                <span class="menu-arrow"></span>
                                            </a>
                                            <?php if (!empty($menu['sub_menu'])): ?>
                                                <ul>
                                                    <?php foreach ($menu['sub_menu'] as $sub): ?>
                                                        <li><a href="<?= $sub['url']; ?>"><?= $sub['label']; ?></a></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="card flex-fill mb-0 w-50">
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
                                                        <th class="text-center" style="width: 20px">Sl No</th>
                                                        <th>Name</th>
                                                        <th class="no-sort" style="width: 30px">Code</th>
                                                        <th class="no-sort" style="width: 30px">Read</th>
                                                        <th class="no-sort" style="width: 30px">Create</th>
                                                        <th class="no-sort" style="width: 30px">Update</th>
                                                        <th class="no-sort" style="width: 30px">Delete</th>
                                                        <th class="no-sort text-center" style="width: 15px;">Action</th>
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
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>

</div>






<div class="sidebar-themesettings offcanvas offcanvas-end" id="user_access_sidebar">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Create & Update Category</h3>
            <p class="text-light">Add new categories or modify existing ones easily.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
        <div class="themecard-body offcanvas-body">
            
            
            
            <form id="user_access_form">
            
                <div class="row">
                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label">Setting Name :</label>
                            <input type="hidden" <?= Session::getTextFieldValue("ID", NULL) ?>/>
                            <input type="text" <?= Session::getTextFieldValue("SETTING_NAME", NULL) ?> class="form-control">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label">Setting Code :</label>
                            <input type="text" <?= Session::getTextFieldValue("CODE", NULL) ?> class="form-control">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label">Description :</label>
                            <textarea class="form-control" <?= Session::getTextFieldValue("SETTING_DESCRIPTION", NULL) ?>></textarea>
                        </div>
                    </div>
                </div>            
                <button type="button" class="btn btn-submit w-100" id="btn_submit">Submit</button>
        </form>
            
        </div>
        
</div>


<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];
    $(document).ready(() => {
        load_data();
        create_sidebar_open();
        submit_user_access_form();
    });

    const create_sidebar_open = () => {
        $(document).on("click", "#add_new_user_access", () => {
            $("#sidebar_title").text("New User Access");
            $("#user_access_form")[0].reset();
            $("#ID").val(0);
            $("#user_access_sidebar").offcanvas('show');
        });
    };

    const load_data = () => {
        $.ajax({
            url: "/api/user_access",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);
                masterList = success > 0 ? json.RS : [];
                updateDataTable();
            }
        });
    };

    const updateDataTable = () => {
        let table = $('.datatable').DataTable();
        table.clear();

        for (let i = 0; i < masterList.length; i++) {
            let row = masterList[i];
            let setting_name = row.SETTING_NAME + '<br>' + row.SETTING_DESCRIPTION;
            let newRow = [
                i + 1,
                setting_name,
                row.CODE,
                `<td><label class="checkboxs"><input type="checkbox" id="IS_READ_${row.ID}" onchange="change_is_status(${row.ID}, 'IS_READ')" ${row.IS_READ > 0 ? 'checked' : ''}><span class="checkmarks"></span></label></td>`,
                `<td><label class="checkboxs"><input type="checkbox" id="IS_CREATE_${row.ID}" onchange="change_is_status(${row.ID}, 'IS_CREATE')" ${row.IS_CREATE > 0 ? 'checked' : ''}><span class="checkmarks"></span></label></td>`,
                `<td><label class="checkboxs"><input type="checkbox" id="IS_UPDATE_${row.ID}" onchange="change_is_status(${row.ID}, 'IS_UPDATE')" ${row.IS_UPDATE > 0 ? 'checked' : ''}><span class="checkmarks"></span></label></td>`,
                `<td><label class="checkboxs"><input type="checkbox" id="IS_DELETE_${row.ID}" onchange="change_is_status(${row.ID}, 'IS_DELETE')" ${row.IS_DELETE > 0 ? 'checked' : ''}><span class="checkmarks"></span></label></td>`,
                `<td>
                    <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item" onclick="edit_btn_click(${row.ID})"><img src="/assets/img/icons/edit.svg" class="me-2" alt="img">Update</a>
                        </li>
                    </ul>
                </td>`
            ];
            table.row.add(newRow).draw().node();
            table.cell(i, 0).nodes().to$().addClass('text-center');
            table.cell(i, 7).nodes().to$().addClass('text-center');
        }
        table.draw();
    };

    const edit_btn_click = (id) => {
        let data = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (data) {
            $("#sidebar_title").text('Update User Access');
            $("#SETTING_NAME").val(data.SETTING_NAME);
            $("#CODE").val(data.CODE);
            $("#SETTING_DESCRIPTION").val(data.SETTING_DESCRIPTION);
            $("#ID").val(data.ID);
            $("#user_access_sidebar").offcanvas('show');
        }
    };

    const submit_user_access_form = () => {
        $(document).on("click", "#btn_submit", (e) => {
            e.preventDefault();

            $("#btn_submit").prop("disabled", true);

            if (checkIsEmpty("#SETTING_NAME")) {
                toastr.error("Setting Name field is required.", "Error!", toast_setting);
                $("#btn_submit").prop("disabled", false); // Re-enable the button
                return;
            }

            if (checkIsEmpty("#CODE")) {
                toastr.error("Setting Code field is required.", "Error!", toast_setting);
                $("#btn_submit").prop("disabled", false); // Re-enable the button
                return;
            }

            $.ajax({
                url: '/api/user_access/save_as',
                type: 'POST',
                data: $("#user_access_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now(),
                    'contentType': 'application/json'
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);

                    if (success > 0) {
                        $("#user_access_form")[0].reset();
                        $("#btn_submit").prop("disabled", true);
                        $("#user_access_sidebar").removeClass('show-settings');
                        load_data();
                        toastr.success("User access form submitted successfully.", "Success!", toast_setting);
                    } else {
                        toastr.error("Failed to submit the form. Please try again.", "Error!", toast_setting);
                        $("#btn_submit").prop("disabled", false); // Re-enable the button
                    }
                },
                error: (xhr, status, error) => {
                    toastr.error("An error occurred while submitting the form. Please try again.", "Error!", toast_setting);
                    $("#btn_submit").prop("disabled", false); // Re-enable the button
                }
            });
        });
    };

    const change_is_status = (id, selector) => {
        let isStatus = $("#" + selector + "_" + id).prop('checked') ? 1 : 0;
        let data = {
            ID: id
        };
        data[selector] = isStatus;

        $.ajax({
            url: "/api/user_access/update",
            type: "POST",
            data: data,
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                console.log(resp);
            }
        });
    };
</script>
