<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content settings-content" style="padding: 0px;">
        <div class="page-header settings-pg-header" style="padding-top: 20px; padding-left: 20px; padding-right: 20px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Sync Global Database</h4>
                    <h6>Manage your Global Database</h6>
                </div>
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

                    <!-- Additional wrapper div for centering -->
                    <div class="d-flex justify-content-center align-items-center w-100">
                        <div class="card flex-fill mb-0" style="max-width: 600px;">
                            <div class="card-body">
                                <h5 class="card-title">Database Sync</h5>
                                <p class="card-text">Click the button below to synchronize with the global database.</p>

                                <div class="progress mb-3" style="height: 20px; display: none;" id="syncProgressContainer">
                                    <div id="syncProgress" class="progress-bar progress-bar-striped progress-bar-animated" 
                                         role="progressbar" style="width: 100%" 
                                         aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>

                                <button id="syncButton" class="btn btn-primary">
                                    <i class="fas fa-sync-alt me-2"></i> Sync Now
                                </button>

                                <div id="syncStatus" class="mt-3 text-muted"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    $(document).ready(function () {
        $('#syncButton').click(function () {
            $(this).prop('disabled', true);
            $(this).html('<i class="fas fa-spinner fa-spin me-2"></i> Syncing...');

            $('#syncProgressContainer').show();
            $('#syncStatus').text('Synchronization in progress...');

            $.ajax({
                url: "/api/sync_global_database",
                type: "GET",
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
                        $('#syncProgressContainer').hide();
                        $('#syncStatus').text('Synchronization completed successfully!').removeClass('text-muted').addClass('text-success');
                        $('#syncButton').prop('disabled', false).html('<i class="fas fa-sync-alt me-2"></i> Sync Now');
                    }
                }
            });
        });
    });
</script>
