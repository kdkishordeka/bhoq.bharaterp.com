
<?php
require view_path . "/global/head.php";
$list = $data["list"];

$type_list = Session::Master_list();
?>

<head>
    <style>
        .truncate {
            max-width: 150px; /* Adjust width as needed */
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
            display: inline-block;
            vertical-align: middle;
        }

        .copy-btn {
            cursor: pointer;
            margin-left: 5px;
            color: #007bff;
        }

        .copy-btn:hover {
            color: #0056b3;
        }
    </style>

</head>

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
                <a href="javascript:void(0);" class="btn btn-primary" id="add_warehouse_btn"><i class="ti ti-circle-plus me-1"></i>NEW</a>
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
                                <th>Name</th>
                                <th>Type</th>
                                <th style="width: 20px;" >Status</th>
                                <th class="no-sort" style="width: 15px;">Action</th>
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
    let location_list = <?php echo json_encode($list); ?>;
    $(document).ready(() => {
        loadList();
        $("#add_warehouse_btn").click(function () {
            create();
        });
    });
    const loadList = () => {
        $.ajax({
            url: "/api/auth",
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
                    location_list = resp.RS; // Store the data in the array
                    updateDataTable(); // Update the DataTable
                }
            }
        });
    };

    function updateDataTable() {
        let table = $(".datatable").DataTable();
        table.clear(); // Clear existing table data before adding new ones.

        location_list.forEach((d) => {
            let appKeyDisplay = d.APP_KEY ? `<span class="truncate" title="${d.APP_KEY}">${d.APP_KEY}</span>` : "-";
            let copyButton = d.APP_KEY ? `<i class="fa fa-copy copy-btn" onclick="copyToClipboard('${d.APP_KEY}')"></i>` : "";

            table.row.add([
                `<div class="userimgname">
                <a href="javascript:void(0);">${d.UUID}</a>
            </div>`,
                `${appKeyDisplay} ${copyButton}`,
                parseInt(d.IS_ACTIVE) === 1 ? "Active" : "Inactive",
                `<div class="text-center">
                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                  <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu">
                  <li>
                    <a href="/?url=bmc_details/details/${d.ID}" class="dropdown-item">
                      View Details
                    </a>
                  </li>
                  <li>
                    <a href="javascript:void(0);" 
                       class="dropdown-item" onclick="updateBtnClick(${d.ID})">
                      Update
                    </a>
                  </li>
                </ul>
            </div>`
            ]);
        });

        table.draw(false);
    }

// Function to copy APP_KEY to clipboard
    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
        }).catch(err => {
            console.error("Failed to copy: ", err);
        });
    }





    const updateBtnClick = (lead_id) => {
        let foundLead = location_list.find(lead => parseInt(lead.ID) === parseInt(lead_id));

        if (foundLead) {
            $("#sidebar_title").text("Update Contact");
            $("#warehouseadd_sidebar").addClass("show-settings");

            // Iterate over all keys in foundLead and set values dynamically
            Object.keys(foundLead).forEach(key => {
                let field = $("#" + key); // Select the input field by ID

                if (field.length > 0) { // Check if the element exists
                    field.val(foundLead[key]); // Set value to the corresponding input
                }
            });

            // Optionally, set focus to the first input field
            $("#TYPE_NAME").focus();
        }
        
        $(document).on("click", "#btnSubmit", function (e) {
            e.preventDefault();
            create();
        });
    };


    function create() {
        $.ajax({
            url: "/api/auth/create",
            type: "POST",
            data: {
                COMPANY_ID: "<?= Session::getCompanyId() ?>"
            },
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (response) => {
                loadList();
            },
            error: (xhr) => {
                console.error("An error occurred. Please try again.");
            }
        });
    }
</script>
