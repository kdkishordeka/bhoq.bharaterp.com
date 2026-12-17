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
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="add_new_config"><i class="ti ti-circle-plus me-1"></i>NEW</a>
            </div>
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
                                                        <th>Code</th>
                                                        <th>Zone</th>
                                                        <th>Type</th>
                                                        <th>Lang</th>
                                                        <th>Tax</th>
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
        
            <?php require view_path . "/global/company_footer.php"; ?>

    </div>

</div>






<div class="sidebar-themesettings offcanvas offcanvas-end" id="config_sidebar">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Create & Update Category</h3>
            <p class="text-light">Add new categories or modify existing ones easily.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
        <div class="themecard-body offcanvas-body">
            
            
            <form id="config_form">
                <div class="row">
          



                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label">Place Name :</label>
                            <input type="text" <?= Session::getTextFieldValue("PLACE_NAME", NULL) ?> class="form-control">
                        </div>
                    </div>
                    
                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label">Place Type :</label>
                            <select class="form-select" <?= Session::getTextFieldValue("PLACE_TYPE", NULL) ?>>
                                <option value="Country">Country</option>
                                <option value="City">City</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label">Country Code :</label>
                            <input type="text" <?= Session::getTextFieldValue("COUNTRY_CODE", NULL) ?> class="form-control">
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label">Currency Code :</label>
                            <input type="text" <?= Session::getTextFieldValue("CURRENCY_CODE", NULL) ?> class="form-control">
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label">Time Zone :</label>
                            <input type="text" <?= Session::getTextFieldValue("TIMEZONE", NULL) ?> class="form-control">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label">Status :</label>
                            <select class="form-select" <?= Session::getTextFieldValue("TAX_TYPE", NULL) ?>>
                                <option value="VAT">VAT</option>
                                <option value="GST">GST</option>
                            </select>
                        </div>
                    </div>

                    <input type="hidden" <?= Session::getTextFieldValue("ID", ["ID" => 0]) ?>>
                    <div class="col-12 mt-2">
                        <button type="button" class="btn btn-submit w-100" id="btnSubmit">Submit</button>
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
        //status();
        sidebarConfig("#add_new_config", "#config_sidebar", "#APP");
        submitFrom();
        update_image();

        $("#SETTING_VALUE").on("keydown", (e) => {
            if (e.which === 13) {
                e.preventDefault();
                $("#btnSubmit").trigger('click');
            }
        });

    });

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
                url: "/api/places/save_as",
                type: "POST",
                data: $("#config_form").serialize(),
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
                    if (success > 0) {
                        $("#config_sidebar").removeClass('show-settings');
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
            $("#sidebar_title").text("New Place");
            $(open).offcanvas('show');
            setTimeout(() => {
                $(focus).focus();
            }, 300);
        });
    }

    const editBtnClick = (id) => {
        let data = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (data) {
            $("#config_form")[0].reset();
            $("#sidebar_title").text("Update Place");
            $("#ZONE").val(data.ZONE);
            $("#PLACE_TYPE").val(data.PLACE_TYPE);
            $("#PLACE_NAME").val(data.PLACE_NAME);
            $("#PLACE_CODE").val(data.PLACE_CODE);
            $("#DESCRIPTION").val(data.DESCRIPTION);
            $("#LANGUAGES").val(data.LANGUAGES);
            $("#TAX_TYPE").val(data.TAX_TYPE);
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
                url: "/api/places/edit",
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
                    location.reload();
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
            url: '/api/places',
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
            let newRow = [
                i + 1,
                d.PLACE_NAME,
                d.PLACE_CODE,
                d.ZONE,
                d.PLACE_TYPE,
                d.LANGUAGES,
                d.TAX_TYPE,
                `<td>
                    <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">View</a>
                        </li>
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item" onclick="editBtnClick(${d.ID})"><img src="/assets/img/icons/edit.svg" class="me-2" alt="img">Edit</a>
                        </li>	
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item" onclick="deleteBtnClick(${d.ID})"><img src="/assets/img/icons/delete1.svg" class="me-2" alt="img">Delete</a>
                        </li>								
                    </ul>
                </td>`
            ];
            table.row.add(newRow).draw().node();
            table.cell(i, 0).nodes().to$().addClass('text-center');
        }
        table.draw();
    };

    const update_item_image = (id) => {
        let product = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (product) {
            $("#img_id").val(product.ID);
            var output = document.getElementById('image_pre');
            output.src = product.IMAGE === null || product.IMAGE === "" ? "/assets/img/users/user-08.jpg" : product.IMAGE;
            $("#update_image_sidebar").offcanvas('show');
        }
    };

    var loadFile = function (event) {
        var reader = new FileReader();
        reader.onload = function () {
            var output = document.getElementById('image_pre');
            output.src = reader.result;
            console.log(output);
        };
        reader.readAsDataURL(event.target.files[0]);
    };

    const update_image = () => {
        $("#update_image").off("click").on("click", (e) => {
            e.preventDefault();
            let image = $('#image_pre').attr('src');
            let id = $("#img_id").val();
            if (!image) {
                toastr.warning("Please upload an image before submitting.", {closeButton: true, tapToDismiss: false});
                return;
            }
            $.ajax({
                url: '/api/modules/image',
                type: "POST",
                data: {
                    image: image, ID: id
                },
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now(),
                    'contentType': 'application/json'
                },
                beforeSend: () => {
                    $("#update_image").text("Please Wait...");
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    console.log("Success:", resp);
                    if (success > 0) {
                        toastr.success("Image updated successfully!", {closeButton: true, tapToDismiss: false});
                        $("#update_image_sidebar").offcanvas('hide');
                        $("#update_image").text("Update Image");
                        loadData();
                    } else {
                        toastr.error(json.MASSAGE, {closeButton: true, tapToDismiss: false});
                        $("#update_image_sidebar").offcanvas('hide');
                        $("#update_image").text("Update Image");
                    }
                },
                error: (xhr, status, error) => {
                    console.error("Error:", status, error);
                    toastr.error("An error occurred. Please try again.", {closeButton: true, tapToDismiss: false});
                    $("#update_image_sidebar").offcanvas('hide');
                    $("#update_image").text("Update Image");
                }
            });
        });
    };
</script>
