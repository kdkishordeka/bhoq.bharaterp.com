<?php
require view_path . "/global/head.php";
$type_list = Session::getTypeList("MASTER_TYPE");
?>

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
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="add_new_type"><i class="ti ti-circle-plus me-1"></i>NEW</a>
            </div>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="settings-wrapper d-flex">
                    <div class="settings-sidebar" id="sidebar2" style="margin-right: 0px; border-radius: 0px;">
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
                    <div class="card flex-fill mb-0 w-50" style="border-radius: 0px;">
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
                                            <th>UUID</th>
                                            <th>Name</th>
                                            <th>Type</th>
                                            <th style="width: 30px;" >Status</th>
                                            <th class="no-sort" style="width: 20px;">Action</th>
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






<div class="sidebar-themesettings offcanvas offcanvas-end" id="type_add_sidebar">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white" id="sidebar_title">Create & Update Category</h3>
            <p class="text-light">Add new categories or modify existing ones easily.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
    <div class="themecard-body offcanvas-body">
        <form id="location_form">
            <div class="modal-title-head">
                <h6><span><i data-feather="info" class="feather-edit"></i></span>Master Info</h6>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="hidden" <?= Session::getTextFieldValue("ID", NULL) ?>>
                        <input type="text" <?= Session::getTextFieldValue("TYPE_NAME", NULL) ?> class="form-control">
                    </div>
                </div>




                <div class="col-lg-12">
                    <div class="mb-3">
                        <label class="form-label">Type</label>


                        <select class="form-control" <?= Session::getTextFieldValue("TYPE_GROUP", NULL) ?>>
                            <option value="MASTER_TYPE" selected>MASTER_TYPE</option>
                            <?php
                            foreach ($type_list as $r) {
                                ?>
                                <option value="<?= $r['TYPE_NAME']; ?>"><?= $r['TYPE_NAME']; ?></option>
<?php } ?>
                        </select>
                    </div>
                </div>





            </div>



            <div class="row">

                <div class="col-lg-12">
                    <button type="button" class="btn btn-submit" id="btnSubmit" style="width: 100%;">Create</button>
                </div>

            </div>
        </form>


    </div>

</div>





<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];
    let o = "rtl" === $("html").attr("data-textdirection");

    $(document).ready(() => {
        setupFormKeyEvents("#config_form");
        loadData();
        status();
        sidebarConfig("#add_new_type", "#type_add_sidebar", "#TYPE_NAME");
        $(document).on("click", "#btnSubmit", function (e) {
            e.preventDefault();
            create();
        });


    });

    function create() {
        $.ajax({
            url: "/api/master/create",
            type: "POST",
            data: $("#location_form").serialize(),
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now(),
                contentType: 'application/json'
            },
            success: (response) => {
                $("#type_add_sidebar").offcanvas('hide');
              //  location.reload();
            },
            error: (xhr) => {
                console.error("An error occurred. Please try again.");
            }
        });
    }

    function sidebarConfig(action, open, focus) {
        $(action).on("click", function (e) {
            e.preventDefault();
            $(open).offcanvas('show');
            $(focus).focus();
        });


    }



    const updateBtnClick = (lead_id) => {
        let foundLead = masterList.find(lead => parseInt(lead.ID) === parseInt(lead_id));

        if (foundLead) {
            $("#sidebar_title").text("Update Contact");
            $("#type_add_sidebar").offcanvas('show');
            Object.keys(foundLead).forEach(key => {
                let field = $("#" + key); // Select the input field by ID

                if (field.length > 0) { // Check if the element exists
                    field.val(foundLead[key]); // Set value to the corresponding input
                }
            });

            $("#TYPE_NAME").focus();
        }

    };

    const status = () => {
        $(document).on("click", ".check", function () {
            let id = $(this).attr('id');
            let isActive = $(this).prop('checked') ? 1 : 0;

            console.log(`ID: ${id}, isActive: ${isActive}`);

            $.ajax({
                url: "/api/master/edit",
                type: "POST",
                data: {
                    ID: id,
                    SETTING_VALUE: isActive
                },
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now(),
                    contentType: 'application/json'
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
            url: '/api/master',
            type: 'GET',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now(),
                contentType: 'application/json'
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
            let checked = parseInt(d.IS_ACTIVE) === 1 ? "checked" : "";
            let newRow = [
                `<a href="/setting/master/${d.UUID}">${d.UUID}</a>`,
                d.TYPE_GROUP,
                d.TYPE_NAME,
                `<td>
                    <div class="status-toggle d-flex justify-content-evenly align-items-center">
                        <input type="checkbox" id="${d.ID}" class="check" ${checked}>
                        <label for="${d.ID}" id="${d.ID}" class="checktoggle">checkbox</label>
                    </div>
                </td>`,
                `<td>
                    <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">View</a>
                        </li>
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item" onclick="updateBtnClick(${d.ID})"><img src="/assets/img/icons/edit.svg" class="me-2" alt="img">Edit</a>
                        </li>	
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item" onclick="deleteBtnClick(${d.ID})"><img src="/assets/img/icons/delete1.svg" class="me-2" alt="img">Delete</a>
                        </li>								
                    </ul>
                </td>`
            ];
            table.row.add(newRow).draw().node();
            table.cell(i, 4).nodes().to$().addClass('text-center');
        }
        table.draw();
    };
</script>
