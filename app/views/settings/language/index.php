<?php
$ledgers = $data["ledgers"];
$tittle = "Voucher Setup";
require view_path . "/global/head.php";
$rows = $data["ledgers"];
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
                <a href="javascript:void(0);" class="btn btn-primary" id="add_new_key"><i class="ti ti-circle-plus me-1"></i>NEW KEY</a>
            </div>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="add_new_lang"><i class="ti ti-circle-plus me-1"></i>ADD LANG</a>
            </div>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="reconcile"><i class="ti ti-circle-plus me-1"></i>Reconcile</a>
            </div>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="create_class"><i class="ti ti-circle-plus me-1"></i>Class</a>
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
                                                        <th>Name</th>
                                                        <th>Code</th>
                                                        <th>RTL</th>
                                                        <th>Total</th>
                                                        <th>Status</th>
                                                        <th style="width: 25px;">Action</th>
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






<div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_lenguage_sidebar">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Create & Update Category</h3>
            <p class="text-light">Add new categories or modify existing ones easily.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
        <div class="themecard-body offcanvas-body">
            <form id="create_update_lenguage_form">
                <div class="row">
                    <div class="col-12 mb-3">
                        <div class="form-group">
                            <label class="form-label">Name :</label>
                            <input type="text" <?= Session::getTextFieldValue("NAME", NULL) ?> class="form-control"/>
                        </div>
                    </div>
                    <div class="col-12 mb-3">
                        <div class="form-group">
                            <label class="form-label">Code :</label>
                            <input type="text" <?= Session::getTextFieldValue("CODE", NULL) ?> class="form-control"/>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="form-group">
                            <label class="form-label">RTL ?</label>
                            <select <?= Session::getTextFieldValue("RTL", NULL) ?> class="form-control">
                                <option value="0">No</option>
                                <option value="1">Yes</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="form-group">
                            <label class="form-label">Status :</label>
                            <select <?= Session::getTextFieldValue("STATUS", NULL) ?> class="form-control">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-12 mt-2">
                        <input type="hidden" name="ID" id="ID" value="0"/>
                        <button type="submit" class="btn btn-submit w-100" id="btnSubmit">Submit</button>
                    </div>
                </div>
            </form>
        </div>
        
</div>



<div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_lenguage_sidebar_key">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Create & Update Category</h3>
            <p class="text-light">Add new categories or modify existing ones easily.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
        <div class="themecard-body offcanvas-body">
            <form id="create_update_lenguage_form11">
                <div class="row">
                    <div class="col-12 mb-3">
                        <div class="form-group">
                            <label class="form-label">Key :</label>
                            <input type="text" <?= Session::getTextFieldValue("LANG_KEY", NULL) ?> class="form-control"/>
                        </div>
                    </div>
                    <div class="col-12 mb-3">
                        <div class="form-group">
                            <label class="form-label">Value :</label>
                            <input type="text" <?= Session::getTextFieldValue("VALUE", NULL) ?> class="form-control"/>
                        </div>
                    </div>
                    
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-submit w-100" id="btnSubmitNew">Submit</button>
                    </div>
                </div>
            </form>
        </div>
        
</div>


<div class="sidebar-themesettings offcanvas offcanvas-end" id="update_image_sidebar">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Upload Image</h3>
            <p class="text-light">Add new categories or modify existing ones easily.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
    <div class="themecard-body offcanvas-body">
        <div class="row">
            <div class="col-lg-12">
                <div class="input-blocks image-upload-down">
                    <label>	Upload Image</label>
                    <div class="image-upload download">
                        <input type="file" name="image_link" id="fileupload" onchange="loadFile(event)" multiple>
                        <div class="image-uploads">
                            <img src="/assets/img/download-img.png" alt="img">
                            <h4>Drag and drop a <span>file to upload</span></h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-12" id="imageupload">
                <div class="add-choosen">
                    <div class="phone-img"  style="margin-left: 0px; width: 100%; margin-top: 5px; height: 100%;">
                        <img id="image_pre" src="/assets/img/products/phone-add-2.png" alt="image">
                        <a href="javascript:void(0);"><i data-feather="x" class="x-square-add remove-product"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <input type="hidden" name="ID" id="IMAGE_ID" value="0"/>
    <div class="p-3 pt-0">
        <div class="row gx-3">
            <div class="col-6">
                <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                   role="button" aria-label="Reset Settings">
                    <i class="ti ti-restore me-1"></i>Reset
                </a>
            </div>
            <div class="col-6">
                <a href="javascript:void(0);" id="imagesubmitbutton" class="btn btn-primary w-100" 
                   role="button" aria-label="Submit Selection">
                    Update Image
                </a>
            </div>
        </div>
    </div>
</div>



<?php require view_path . "/global/footer.php"; ?>
<script>
    let masterList = [];

    $(document).ready(() => {
        setupFormKeyEvents("#create_update_lenguage_form");
        setupFormKeyEvents("#create_update_lenguage_form11");
        loadLanguageList();
        create_lenguage();
        create_lenguageKey();
        lenguage_form_submitKey();
        lenguage_form_submit();
        Reconcile();
        create_language_file();
    });

    const create_language_file = () => {
        $("#create_class").on("click", () => {
        $.ajax({
            url: "/api/lang/create_language_file",
            type: "GET",
            contentType: 'application/json',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (data) => {
                let resp = JSON.parse(data);
                let success = parseInt(resp.SUCCESS);
                if (success > 0) {
                }
            }
        });
        });
    };

    const Reconcile = () => {
        $("#reconcile").on("click", () => {
        $.ajax({
            url: "/api/lang/reconcile",
            type: "GET",
            contentType: 'application/json',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (data) => {
                let resp = JSON.parse(data);
                let success = parseInt(resp.SUCCESS);
                if (success > 0) {
                }
            }
        });
        });
    };

    const create_lenguageKey = () => {
        $("#add_new_key").on("click", () => {
            $("#create_update_lenguage_form11")[0].reset();
            $("#ID").val(0);
            $("#sidebar_title").val("Create Language");
            $("#create_update_lenguage_sidebar_key").offcanvas('show');
            setTimeout(() => {
                $("#NAME").focus();
            }, 300);
        });
    };

    const create_lenguage = () => {
        $("#add_new_lang").on("click", () => {
            $("#create_update_lenguage_form")[0].reset();
            $("#ID").val(0);
            $("#sidebar_title").val("Create Language");
            $("#create_update_lenguage_sidebar").offcanvas('show');
            setTimeout(() => {
                $("#NAME").focus();
            }, 300);
        });
    };

    const update_lenguage = (id) => {
        let lenguage = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (lenguage) {
            $("#NAME").val(lenguage.NAME);
            $("#CODE").val(lenguage.CODE);
            $("#RTL").val(lenguage.RTL);
            $("#STATUS").val(lenguage.STATUS);
            $("#ID").val(lenguage.ID);
            $("#sidebar_title").val("Update Language");
            $("#create_update_lenguage_sidebar").offcanvas('show');
            setTimeout(() => {
                $("#NAME").focus();
            }, 300);
        }
    };

    const loadLanguageList = () => {
        $.ajax({
            url: "/api/lang/lists",
            type: "GET",
            contentType: 'application/json',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (data) => {
                let resp = JSON.parse(data);
                let success = parseInt(resp.SUCCESS);
                if (success > 0) {
                    masterList = resp.RS; // Store the data in the array
                    updateDataTable(masterList); // Update the DataTable
                }
            }
        });
    };

    const updateDataTable = (data) => {
        let table = $(".datatable").DataTable();
        table.clear();

        data.forEach((d) => {
            table.row.add([
                d.NAME,
                d.CODE,
                d.RTL > 0 ? 'YES' : 'NO',
                d.TOTAL,
                d.STATUS,
                `<td class="text-center">
                    <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item" onclick="update_lenguage(${d.ID})">
                                <img src="/assets/img/icons/edit.svg" class="me-2" alt="img">Update
                            </a>
                        </li>	
                        <li>
                            <a href="/lang/view/${d.CODE}" class="dropdown-item">
                                <img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">Translations
                            </a>
                        </li>								
                    </ul>
                </td>`
            ]);
        });

        table.draw();
    };

    const lenguage_form_submit = () => {
        $("#btnSubmit").on("click", (e) => {
            e.preventDefault();

            if (checkIsEmpty("#NAME")) {
                toastr.error("The Language Name field is required!", "Form submit", toast_setting);
                return;
            }
            if (checkIsEmpty("#CODE")) {
                toastr.error("The Language Name field is required!", "Form submit", toast_setting);
                return;
            }

            $.ajax({
                url: "/api/lang/create_lang",
                type: "POST",
                data: $("#create_update_lenguage_form").serialize(),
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
                        $("#create_update_lenguage_sidebar").offcanvas('hide');
                        loadLanguageList();
                    }
                }
            });

        });
    };

    const lenguage_form_submitKey = () => {
        $("#btnSubmitNew").on("click", (e) => {
            e.preventDefault();

            if (checkIsEmpty("#LANG_KEY")) {
                toastr.error("The Language Name field is required!", "Form submit", toast_setting);
                return;
            }
            if (checkIsEmpty("#VALUE")) {
                toastr.error("The Language Name field is required!", "Form submit", toast_setting);
                return;
            }

            $.ajax({
                url: "/api/lang/add_key",
                type: "POST",
                data: $("#create_update_lenguage_form11").serialize(),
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
                        $("#create_update_lenguage_form11")[0].reset();
                        $("#create_update_lenguage_sidebar").offcanvas('hide');
                        loadLanguageList();
                    }
                }
            });

        });
    };
</script>
