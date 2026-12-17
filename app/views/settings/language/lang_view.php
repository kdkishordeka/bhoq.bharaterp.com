<?php
require view_path . "/global/head.php";
$list = $data["list"];
$arry = $data["master"];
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
                <a href="javascript:void(0);" class="btn btn-primary" id="save_file"><i class="ti ti-circle-plus me-1"></i>Generate File</a>
            </div>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="save_data"><i class="ti ti-circle-plus me-1"></i>Save</a>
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

                        <div class="card-body">




                            <form id="lang_data">
                                <?php foreach ($list as $row) { ?>
                                    <div class="mb-3 row">
                                        <label  for="<?= $row["LANG_KEY"]; ?>" class="col-form-label col-md-5"><?php echo htmlspecialchars($row["VALUE"]); ?></label>
                                        <div class="col-md-7">
                                            <input type="text" id="<?= $row["LANG_KEY"]; ?>" name="<?= $row["LANG_KEY"]; ?>" value="<?php echo htmlspecialchars($row["VALUE"]); ?>" class="form-control" required>
                                        </div>
                                    </div>
                                <?php } ?>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php require view_path . "/global/company_footer.php"; ?>

    </div>

</div>







<div class="sidebar-themesettings offcanvas offcanvas-end" id="warehouseadd_sidebar">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Create & Update Category</h3>
            <p class="text-light">Add new categories or modify existing ones easily.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
    <div class="themecard-body offcanvas-body">
        <form id="location_form">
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


            <div class="modal-footer-btn">

                <div class="row">

                    <div class="col-lg-8">
                        <button type="button" class="btn btn-submit" id="btnSubmit" style="width: 100%;">Create</button>
                    </div>
                    <div class="col-lg-4">
                        <button type="button" class="btn btn-cancel sidebar-close me-2"  style="width: 100%;">Cancel</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

</div>







<?php require view_path . "/global/footer.php"; ?>

<script>
    $(document).ready(() => {
        setupFormKeyEvents("#lang_data");
        lenguage_form_submit();

        $("#save_file").on("click", () => {
            generate();
        });
    });

    function generate() {
        $("#save_file").prop("disabled", true);
        $("#loading_indicator").show();

        $.ajax({
            url: "/api/lang/create_j_file/" + "<?= $arry["CODE"] ?>",
            type: "POST",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now(),
                'Content-Type': 'application/json'
            },
            success: (response) => {
                $("#save_file").prop("disabled", false);
                $("#loading_indicator").hide();
                console.log("File generated successfully");
            },
            error: (xhr, status, error) => {
                $("#save_file").prop("disabled", false);
                $("#loading_indicator").hide();
                console.error("Error occurred:", {
                    status: xhr.status,
                    message: error
                });
            }
        });
    }


    const lenguage_form_submit = () => {
        $("#save_data").on("click", (e) => {
            e.preventDefault();


            $.ajax({
                url: "/api/lang/update_language/" + "<?= $arry["CODE"] ?>",
                type: "POST",
                data: $("#lang_data").serialize(),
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
                        $("#create_update_lenguage_form")[0].reset();
                        $("#create_update_lenguage_sidebar").removeClass("show-settings");
                    }
                }
            });

        });
    };
</script>
