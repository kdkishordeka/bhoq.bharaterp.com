<?php require view_path . "/global/head.php"; ?>

<div class="page-wrapper">
    <div class="content settings-content" style="padding: 0px;">
        <div class="page-header settings-pg-header" style="padding-top: 20px; padding-left: 20px; padding-right: 20px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Settings</h4>
                    <h6>Manage your settings on portal</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="sync_company_settings_data"><i class="ti ti-refresh"></i></a>
                </li>
            </ul>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="settings-wrapper d-flex">
                    <div class="settings-sidebar" id="sidebar2" style="margin-right: 0px;">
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
                                            <th class="text-center" style="width: 15px;">Sl No</th>
                                            <th>Name</th>
                                            <th>APP</th>
                                            <th class="no-sort text-center" style="width: 30px;">Status</th>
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
        <?php require view_path . "/global/company_footer.php"; ?>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>

<script>
    let masterList = [];
    let moduleMaster = <?= json_encode(Session::getModuleList()) ?>;
    let o = "rtl" === $("html").attr("data-textdirection");

    $(document).ready(() => {
        setupFormKeyEvents("#config_form");
        loadData();
        status();
        sidebarConfig("#add_new_config", "#config_sidebar", "#APP");
        submitFrom();

        $("#SETTING_VALUE").on("keydown", (e) => {
            if (e.which === 13) {
                e.preventDefault();
                $("#btnSubmit").trigger('click');
            }
        });

        $("#MODULE_ID").on("change", () => {
            change_module_id();
        });
        sync_company_settings_data();
    });

    const change_module_id = () => {
        let module_id = $("#MODULE_ID").val();
        let data = moduleMaster.find(item => item.UUID === module_id);
        if (data) {
            $("#MODULE_NAME").val(data.NAME);
        }
    };

    const submitFrom = () => {
        $("#btnSubmit").on("click", (e) => {
            e.preventDefault();
            if (checkIsEmpty("#CODE")) {
                toastr.success("I do not think that word means what you think it means.", "Inconceivable!", {closeButton: !0, tapToDismiss: !1, positionClass: 'toast-top-center', rtl: o});
                return;
            }
            if (checkIsEmpty("#SETTING_NAME")) {
                toastr.success("I do not think that word means what you think it means.", "Inconceivable!", {closeButton: !0, tapToDismiss: !1, positionClass: 'toast-top-center', rtl: o});
                return;
            }
            $.ajax({
                url: "/api/company_settings/save_as",
                type: "POST",
                data: $("#config_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        $("#config_sidebar").offcanvas('hide');
                        loadData();
                    }
                }
            });

        });
    };

    function sidebarConfig(action, open, focus) {
        $(action).on("click", function (e) {
            e.preventDefault();
            $("#config_form")[0].reset();
            $("#ID").val(0);
            $("#sidebar_title").text("New Config");
            $(open).offcanvas('show');
            $("#sidebar_title").text("Create Configuration");
            setTimeout(() => {
                $(focus).focus();
            }, 300);
        });
    }

    const editBtnClick = (id) => {
        let data = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (data) {
            $("#config_form")[0].reset();
            $("#sidebar_title").text("Update Configurations");
            $("#APP").val(data.APP);
            $("#MODULE_NAME").val(data.MODULE_NAME);
            $("#MODULE_ID").val(data.MODULE_ID);
            $("#CODE").val(data.CODE);
            $("#SETTING_NAME").val(data.SETTING_NAME);
            $("#SETTING_DESCRIPTION").val(data.SETTING_DESCRIPTION);
            $("#SETTING_VALUE").val(data.SETTING_VALUE);
            $("#ID").val(data.ID);
            $("#config_sidebar").offcanvas('show');
            setTimeout(() => {
                $("#APP").focus();
            }, 300);
        }
    };

    const status = () => {
        $(document).on("click", ".check", function () {
            let id = $(this).attr('id');
            let isActive = $(this).prop('checked') ? 1 : 0;

            console.log(`ID: ${id}, isActive: ${isActive}`);

            $.ajax({
                url: "/api/company_settings/save_as",
                type: "POST",
                data: {
                    ID: id,
                    SETTING_VALUE: isActive
                },
                datatype: 'json',
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    console.log(`Response: ${resp}`);
                    try {
                        let json = JSON.parse(resp);
                        console.log(`Parsed JSON: ${json}`);

                        let success = parseInt(json.SUCCESS);
                        console.log(`Success: ${success}`);

                        if (success > 0) {
                            loadData();
                            console.log('Reloading page...');
                        }
                    } catch (e) {
                        console.error('Error parsing JSON response:', e);
                    }
                },
                error: (jqXHR, textStatus, errorThrown) => {
                    console.error(`AJAX Error: ${textStatus}`, errorThrown);
                }
            });
        });
    };

    const loadData = () => {
        $.ajax({
            url: '/api/company_settings/company',
            type: 'GET',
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
            let setting_name = d.SETTING_NAME + '<br>' + d.SETTING_DESCRIPTION;
            let checked = parseInt(d.SETTING_VALUE) === 1 ? "checked" : "";
            let newRow = [
                i + 1,
                setting_name,
                `${d.MODULE_NAME}`,
                `<td>
                    <div class="status-toggle d-flex justify-content-evenly align-items-center">
                        <input type="checkbox" id="${d.ID}" class="check" ${checked}>
                        <label for="${d.ID}" id="${d.ID}" class="checktoggle">checkbox</label>
                    </div>
                </td>`
            ];
            table.row.add(newRow).draw().node();
            table.cell(i, 0).nodes().to$().addClass('text-center');
            table.cell(i, 4).nodes().to$().addClass('text-center');
            table.cell(i, 5).nodes().to$().addClass('text-center');
        }
        table.draw();
    };

    const sync_company_settings_data = () => {
        $(document).on("click", "#sync_company_settings_data", (e) => {
            e.preventDefault();
            toastr.info("Synchronizing company settings with the server, please wait...", "Processing", {
                closeButton: true,
                tapToDismiss: false,
                timeOut: 0,
                extendedTimeOut: 0
            });

            $.ajax({
                url: '/api/global_database/sync_company_settings_data',
                type: 'GET',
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
                        toastr.success("Company settings successfully synchronized!", "Success", {
                            closeButton: true,
                            tapToDismiss: true,
                            timeOut: 3000
                        });
                        loadData();
                    } else {
                        toastr.error("Failed to synchronize company settings. Please try again.", "Error", {
                            closeButton: true,
                            tapToDismiss: true,
                            timeOut: 5000
                        });
                    }
                },
                error: () => {
                    toastr.clear();
                    toastr.error("An error occurred while syncing company settings. Please try again later.", "Error", {
                        closeButton: true,
                        tapToDismiss: true,
                        timeOut: 5000
                    });
                }
            });
        });
    };
</script>
