<?php
$industrys = $data["industrys"];
$active_industry = industry_settings::getIndustry();

// Industry details mappings for icons, colors, and backgrounds
$industry_meta = [
    'retail' => [
        'icon' => 'fas fa-store',
        'color' => '#6366f1', // Indigo
        'bg' => '#e0e7ff',
    ],
    'retails' => [
        'icon' => 'fas fa-store',
        'color' => '#6366f1', // Indigo
        'bg' => '#e0e7ff',
    ],
    'pharmacy' => [
        'icon' => 'fas fa-pills',
        'color' => '#0d9488', // Teal
        'bg' => '#ccfbf1',
    ],
    'hotel' => [
        'icon' => 'fas fa-hotel',
        'color' => '#ca8a04', // Amber
        'bg' => '#fef9c3',
    ],
    'manufacturing' => [
        'icon' => 'fas fa-industry',
        'color' => '#475569', // Slate
        'bg' => '#f1f5f9',
    ],
    'restaurant' => [
        'icon' => 'fas fa-utensils',
        'color' => '#e11d48', // Rose
        'bg' => '#ffe4e6',
    ],
    'payroll' => [
        'icon' => 'fas fa-money-check-alt',
        'color' => '#059669', // Emerald
        'bg' => '#d1fae5',
    ],
    'optical' => [
        'icon' => 'fas fa-glasses',
        'color' => '#0284c7', // Light Blue
        'bg' => '#e0f2fe',
    ],
    'laundry' => [
        'icon' => 'fas fa-tshirt',
        'color' => '#0891b2', // Cyan
        'bg' => '#cffafe',
    ],
    'other' => [
        'icon' => 'fas fa-cubes',
        'color' => '#8b5cf6', // Violet
        'bg' => '#ede9fe',
    ],
    'all' => [
        'icon' => 'fas fa-cubes',
        'color' => '#8b5cf6', // Violet
        'bg' => '#ede9fe',
    ],
];

require view_path . "/global/head.php";
?>

<style>
    .industry-card-btn {
        background: none;
        border: none;
        padding: 0;
        width: 100%;
        text-align: left;
        outline: none;
    }
    .industry-card {
        cursor: pointer;
        border: 2px solid #eaedf1;
        border-radius: 12px;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
    }
    .industry-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 20px rgba(0, 0, 0, 0.08);
        border-color: rgba(99, 102, 241, 0.3);
    }
    .industry-card.is-active {
        border-color: #6366f1;
        background: #fcfcff;
        box-shadow: 0 10px 25px rgba(99, 102, 241, 0.12);
    }
    .industry-icon-wrapper {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        transition: all 0.3s ease;
        overflow: hidden;
    }
    .industry-card.is-active .industry-icon-wrapper {
        transform: scale(1.05);
    }
    .badge-active {
        background: #eef2ff;
        color: #6366f1;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 50px;
        border: 1px solid rgba(99, 102, 241, 0.15);
    }
    .line-clamp-3 {
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>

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

                    <div class="card flex-fill mb-0" style="border-radius: 0px;">
                        <div class="card-header border-bottom">
                            <h4 class="mb-0">Change Industry</h4>
                        </div>
                        <div class="card-body pb-0">
                            <div class="row" id="card_container">
                                <?php
                                foreach ($industrys as $row) {
                                    $meta = isset($industry_meta[$row['PAGE']]) ? $industry_meta[$row['PAGE']] : [
                                        'icon' => 'fas fa-building',
                                        'color' => '#3b82f6',
                                        'bg' => '#dbeafe',
                                    ];
                                    $isActive = ($row['PAGE'] === $active_industry);
                                    ?>
                                    <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-6 col-sm-12 mb-4">
                                        <button type="button" 
                                                class="industry-card-btn" 
                                                data-page="<?= htmlspecialchars($row['PAGE']) ?>" 
                                                data-name="<?= htmlspecialchars($row['NAME']) ?>"
                                                data-active="<?= $isActive ? 'true' : 'false' ?>">
                                            <div class="card industry-card h-100 <?= $isActive ? 'is-active' : '' ?>">
                                                <div class="card-body p-4 d-flex flex-column">
                                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                                        <div class="industry-icon-wrapper" style="background-color: <?= $meta['bg'] ?>; color: <?= $meta['color'] ?>;">
                                                            <?php if (!empty($row['IMAGE'])): ?>
                                                                <img src="<?= htmlspecialchars($row['IMAGE']) ?>" alt="<?= htmlspecialchars($row['NAME']) ?>" style="width: 100%; height: 100%; object-fit: contain; padding: 4px;">
                                                            <?php else: ?>
                                                                <i class="<?= $meta['icon'] ?>"></i>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if ($isActive): ?>
                                                            <span class="badge-active">
                                                                <i class="fas fa-check-circle me-1"></i> Current
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <h5 class="fw-bold mb-2 text-dark"><?= htmlspecialchars($row['NAME']) ?></h5>
                                                    <p class="text-muted fs-14 line-clamp-3 mb-0 flex-grow-1" title="<?= htmlspecialchars($row['DESCRIPTION']) ?>">
                                                        <?= htmlspecialchars($row['DESCRIPTION']) ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </button>
                                    </div>
                                <?php } ?>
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
    $(document).ready(() => {
        $('#sync_modules_btn').on('click', function () {
            Swal.fire({
                title: 'Syncing Industry Data...',
                text: 'Please wait while we sync the global industry settings.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: "/api/company/sync_industry",
                type: "POST",
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    try {
                        let json = JSON.parse(resp);
                        if (parseInt(json.SUCCESS) > 0) {
                            Swal.fire({
                                title: 'Success!',
                                text: 'Industry data synced successfully.',
                                icon: 'success',
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Failed', json.MASSAGE || 'Failed to sync industry data.', 'error');
                        }
                    } catch (e) {
                        Swal.fire('Error', 'Invalid response from server.', 'error');
                    }
                },
                error: (xhr) => {
                    Swal.fire('Error', 'Request failed: ' + xhr.statusText, 'error');
                }
            });
        });

        $(document).on("click", ".industry-card-btn", function () {
            const $btn = $(this);
            const page = $btn.data("page");
            const name = $btn.data("name");
            const isActive = $btn.data("active") === true;

            if (isActive) {
                toastr.info("⚠️ " + name + " is already your current active industry.");
                return;
            }

            Swal.fire({
                title: 'Switch Industry?',
                html: 'Are you sure you want to switch your active industry to <strong>' + name + '</strong>?<br><br><span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Warning: This will re-initialize your company session and load the active modules and configurations for the new industry.</span>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#6366f1',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, Switch Industry',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Updating Industry...',
                        text: 'Please wait while we update your company settings.',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $.ajax({
                        url: "/api/company/update_industry",
                        type: "POST",
                        data: {INDUSTRY_TYPE: page},
                        headers: {
                            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                            'mid': '<?= Session::getCompanyId() ?>',
                            'uid': <?= Session::getAppUserId() ?>,
                            'channel': 'WEB',
                            'request-on': Date.now()
                        },
                        success: (resp) => {
                            try {
                                let json = JSON.parse(resp);
                                let success = parseInt(json.SUCCESS);
                                if (success > 0) {
                                    Swal.fire({
                                        title: 'Success!',
                                        text: 'Industry updated successfully. Re-initializing...',
                                        icon: 'success',
                                        timer: 1500,
                                        showConfirmButton: false
                                    }).then(() => {
                                        window.location = "/company/processing/" + json.CONTENTS;
                                    });
                                } else {
                                    Swal.fire('Failed', 'Failed to update industry. Please try again.', 'error');
                                }
                            } catch (e) {
                                Swal.fire('Error', 'Invalid response from server.', 'error');
                            }
                        },
                        error: (xhr) => {
                            Swal.fire('Error', 'Request failed: ' + xhr.statusText, 'error');
                        }
                    });
                }
            });
        });
    });
</script>
