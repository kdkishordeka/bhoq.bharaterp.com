<?php
$current_page = system_settings::getSetting(system_settings::SALE_WINDOW);
$list = $data["row"];
require view_path . "/global/setup_header.php";
?>
<div class="page-wrapper" style="margin: 0px;">
    <div class="content">
        <div class="page-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Sales Windows</h4>
                    <h6>Manage your point of sale display options</h6>
                </div>
            </div>

        </div>
        <div class="pos-footer bg-white p-3 border-top">
            <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between">
                <div>
                    <a href="javascript:history.back();" class="btn btn-light btn-lg rounded-pill d-flex align-items-center" id="back_button" title="Back">
                        <i class="ti ti-arrow-back me-2 fs-4"></i> Back
                    </a>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="javascript:void(0);" class="btn btn-outline-secondary btn-lg rounded-pill d-flex align-items-center" id="transpoter_details" title="Skip">
                        <i class="ti ti-arrow-left me-2 fs-4"></i> Skip
                    </a>
                    <a href="javascript:void(0);" class="btn btn-primary btn-lg rounded-pill d-flex align-items-center" id="shipping_details" title="Save">
                        <i class="ti ti-device-floppy me-2 fs-4"></i> Save
                    </a>
                </div>
            </div>
        </div>
        <!-- /product list -->
        <div class="card">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                    <div class="position-relative input-icon me-3">
                        <span class="input-icon-addon">
                            <i class="ti ti-search"></i>
                        </span>
                        <input type="text" class="form-control" placeholder="Search" id="search-input">
                    </div>
                </div>
            </div>
        </div>
        <!-- Remove scrolling wrapper here -->
        <div>
            <div class="row">
                    <?php foreach ($list as $i) { ?>
                    <div class="col-xxl-6 col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <div class="img-sec w-100 position-relative mb-3">
                                    <a href="javascript:void(0);"><img src="<?= $i["IMAGE"] !== NULL ? $i["IMAGE"] : '/assets/img/sale.png' ?>" class="img-fluid rounded w-100" alt="img"></a>
                                    <div>
                        <?php if ($current_page == $i["PAGE"]) { ?>
                                            <span class="badge badge-success dot-icon"><i class="ti ti-point-filled"></i> Active</span>
                                        <?php } ?>
                                    </div>
                                </div>   
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="d-flex align-items-center">
                                        <span class="me-2 d-flex align-items-center"><i class="ti ti-calendar me-1"></i><?= $i["NAME"] ?></span>
                                        <a href="javascript:void(0);" class="border-start link-default fs-14 fw-normal ps-2 me-2 text-truncate d-inline-flex align-items-center"><img src="/assets/img/users/user-05.jpg" class="avatar avatar-xs rounded-circle me-2 flex-shrink-0" alt="Img"><?= $i["CODE"] ?></a>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <div class="form-check form-check-lg form-switch">
                                            <input class="form-check-input page-switch" type="checkbox" role="switch" id="switch-<?= $i['PAGE'] ?>" data-page="<?= $i['PAGE'] ?>" <?= $current_page == $i["PAGE"] ? 'checked' : '' ?>>
                                        </div>
                                    </div>
                                </div>
                                <h5>
                                    <a href="javascript:void(0);" class="fs-16 text-truncate"><?= $i["DESCRIPTION"] ?></a>
                                </h5>                        
                            </div>
                        </div>
                    </div>
<?php } ?>
            </div>
        </div>
        <!-- /product list -->
    </div>
<?php require view_path . "/global/company_footer.php"; ?>
</div>



<?php require view_path . "/global/footer.php"; ?>
<script>
    $(document).ready(() => {
        sync_window_config_data();
        $('.page-switch').on('change', function () {
            handlePageSwitch($(this));
        });
    });



    function handlePageSwitch($switch) {
        const page = $switch.data('page');
        const status = $switch.is(':checked') ? 1 : 0;

        $.ajax({
            url: '/api/system_setting/update_config',
            method: 'POST',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            data: {
                SETTING_KEY: "SALE_WINDOW",
                SETTING_VALUE: page
            },

            success: function (response) {
                console.log('✅ Page status updated:', response);
                location.reload();
            },
            error: function (xhr, status, error) {
                console.error('❌ Error updating page status:', error);
            }
        });
    }

    const sync_window_config_data = () => {
        $(document).on("click", "#sync_window_config_btn", (e) => {
            e.preventDefault();
            toastr.info("Syncing window config to the server, please wait...", "Processing", {
                closeButton: true,
                tapToDismiss: false,
                timeOut: 0,
                extendedTimeOut: 0
            });
            $.ajax({
                url: '/api/global_database/sync_window_config_data',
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
                        toastr.success("Window config successfully synced to the server!", "Success", {
                            closeButton: true,
                            tapToDismiss: true
                        });
                        location.reload();
                    } else {
                        toastr.error("Failed to sync window config to the server. Please try again.", "Error", {
                            closeButton: true,
                            tapToDismiss: true
                        });
                    }
                },
                error: () => {
                    toastr.clear();
                    toastr.error("An error occurred while syncing the window config. Please try again later.", "Error", {
                        closeButton: true,
                        tapToDismiss: true
                    });
                }
            });
        });
    };
</script>

