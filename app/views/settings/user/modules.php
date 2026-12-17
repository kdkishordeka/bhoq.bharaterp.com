<?php
require view_path . "/global/head.php";
$master = $data["master"];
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
                    <a id="sync_modules_btn" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>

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
                    <div class="card flex-fill mb-0">
                        <div class="card-header">
                            <div class="d-flex align-items-center justify-content-between">
                                <h4>Manage Module</h4>
                                <div class="search-set">
                                    <div class="search-input">
                                        <a href="javascript:void(0);" class="btn btn-searchset">
                                            <i data-feather="search" class="feather-search"></i>
                                        </a>
                                        <div class="dataTables_filter">
                                            <label>
                                                <input type="search" id="module_search" class="form-control form-control-sm" placeholder="Search modules...">
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body pb-0">
                            <div class="row" id="card_container">
                      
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
    let o = "rtl" === $("html").attr("data-textdirection");

    $(document).ready(() => {
        loadData();
        sync_modules_data();
        
           // Add search functionality
        $(document).on("keyup", "#module_search", function () {
            let searchValue = $(this).val().toLowerCase();
            filterModules(searchValue);
        });

        $(document).on("change", ".check", function () {
            let checkbox = $(this);
            let id = checkbox.attr("id");
            let isChecked = checkbox.is(":checked") ? 1 : 0;

            $.ajax({
                url: "/api/modules/update_status",
                type: "POST",
                data: {ID: id, STATUS: isChecked},
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (response) {
                    console.log("Status updated successfully", response);
                    let statusText = isChecked ? "Active" : "inActive";
                    checkbox.closest(".connected-app-card").find(".connect-btn a").text(statusText);
                },
                error: function (xhr, status, error) {
                    console.error("Error updating status", error);
                    checkbox.prop("checked", !isChecked);
                }
            });
        });


    });

    const sync_modules_data = () => {
        $(document).on("click", "#sync_modules_btn", (e) => {
            e.preventDefault();
            toastr.info("Syncing modules to the server, please wait...", "Processing", {
                closeButton: true,
                tapToDismiss: false,
                timeOut: 0,
                extendedTimeOut: 0
            });
            $.ajax({
                url: '/api/global_database/sync_modules_data',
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
                        toastr.success("Modules successfully synced to the server!", "Success", {
                            closeButton: true,
                            tapToDismiss: true
                        });
                        loadData();
                    } else {
                        toastr.error("Failed to sync modules to the server. Please try again.", "Error", {
                            closeButton: true,
                            tapToDismiss: true
                        });
                    }
                },
                error: () => {
                    toastr.clear();
                    toastr.error("An error occurred while syncing the modules. Please try again later.", "Error", {
                        closeButton: true,
                        tapToDismiss: true
                    });
                }
            });
        });
    };



    const filterModules = (searchTerm) => {
        let filteredList = masterList.filter(module => {
            let name = (module.NAME || '').toLowerCase();
            let description = (module.DESCRIPTION || '').toLowerCase();
            return name.includes(searchTerm) || description.includes(searchTerm);
        });
        updateCardView(filteredList);
    };
    
    const updateCardView = (listToDisplay = masterList) => {
        // Clear existing cards
        $("#card_container").empty();

        if (listToDisplay.length === 0) {
            $("#card_container").append(`
                <div class="col-12 text-center py-5">
                    <p class="text-muted">No modules found</p>
                </div>
            `);
            return;
        }

        for (let i = 0; i < listToDisplay.length; i++) {
            let d = listToDisplay[i];
            let checked = parseInt(d.STATUS) === 1 ? "checked" : "";
            let cardHtml = `
    <div class="col-xxl-4 col-xl-6 col-lg-12 col-md-6 d-flex">
        <div class="card flex-fill">
            <div class="w-100 card-body">
                <div class="d-flex flex-column align-items-start">
                    <div class="d-flex align-items-center justify-content-between w-100 mb-2">
                        <div class="d-flex align-items-center">
                            <span>
                                <img src="${d.IMAGE ? d.IMAGE : '/assets/img/users/user-08.jpg'}" height="50" width="50" alt="Payment">
                            </span>
                        </div>
                        <span class="badge bg-outline-success">${parseInt(d.STATUS) === 1 ? 'Connected' : 'Disconnected'}</span>
                    </div>
                    <p class="mb-3">${d.NAME || 'No description available'}</p>
                    <p class="mb-3">${d.DESCRIPTION || 'No description available'}</p>
                </div>
                <div class="d-flex align-items-center justify-content-between border-top pt-3">
                    <a href="javascript:void(0);" onclick="editBtnClick(${d.ID})" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#payment-connect">
                        <i class="ti ti-tool me-2"></i>View Integration
                    </a>
                    <div class="status-toggle modal-status d-flex justify-content-between align-items-center ms-2">
                        <input type="checkbox" id="${d.ID}" class="check" ${parseInt(d.STATUS) === 1 ? 'checked' : ''}>
                        <label for="${d.ID}" class="checktoggle"></label>
                    </div>
                </div>
            </div>
        </div>
    </div>
`;

$("#card_container").append(cardHtml);
}

        // Re-initialize feather icons if you're using them
        feather.replace();
    };

    // Modified loadData to use updateCardView
    const loadData = () => {
        $.ajax({
            url: '/api/modules/lists',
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
                masterList = (success > 0 && Array.isArray(json.RS)) ? json.RS.filter(m => parseInt(m.IS_ACTIVE) === 1) : [];
                updateCardView(); // Changed from updateDataTable
            }
        });
    };
</script>
