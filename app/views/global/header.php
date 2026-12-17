<!-- Header -->
<div class="header">
    <div class="main-header">
        <!-- Logo -->
        <?php if (isset($navigationSidebarId) || Session::isMobile()) { ?>
            <button type="button" id="mobile_btn" class="mobile_btn border-0 bg-transparent"
                    aria-label="Toggle navigation" aria-controls="<?= isset($navigationSidebarId) ? $navigationSidebarId : "sidebar" ?>" aria-expanded="false">
                <span class="bar-icon" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </span>
            </button>
        <?php } ?>
        <div class="header-left active">
            <a href="/" class="logo logo-normal">
                <img src="/assets/img/logo.png" alt="Img">
            </a>
            <a href="/" class="logo-small">
                <img src="/assets/img/logo.png" alt="Img">
            </a>
        </div>
        <!-- /Logo -->
        <!-- Header Menu -->
        <ul class="nav user-menu">
            <!-- view plan section -->
            <li class="nav-item nav-searchinputs">

            </li>
            <!-- view plan section -->
            <!-- Select Store -->
            <?php
            if (settings::getSetting(settings::GODOWN)) {
                $godownList = Session::LocationList();
                $activeGodownId = Session::getActiveGodownId();
                ?>
                <li class="nav-item dropdown has-arrow main-drop select-store-dropdown">
                    <a href="javascript:void(0);" class="dropdown-toggle nav-link select-store godown-nav-btn"
                       data-bs-toggle="dropdown" aria-expanded="false" title="Switch Active Godown">
                        <span class="user-info d-flex align-items-center">
                            <span class="user-letter d-flex align-items-center justify-content-center godown-icon-badge">
                                <i class="ti ti-building-warehouse fs-16 text-white"></i>
                            </span>
                            <span class="user-detail ms-2 text-start pe-2">
                                <span class="d-block text-white-50 text-uppercase fw-semibold" style="font-size: 9px; letter-spacing: 0.6px; line-height: 1;">Location</span>
                                <span class="user-name fw-bold text-white text-truncate d-block" style="font-size: 13px; max-width: 140px; line-height: 1.2;"><?= htmlspecialchars(Session::getActiveGodownName()); ?></span>
                            </span>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end dropdown-menu-right godown-switcher-dropdown shadow-lg border-0">
                        <div class="dropdown-header d-flex align-items-center justify-content-between py-2 px-3 bg-light border-bottom">
                            <div class="d-flex align-items-center">
                                <span class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle me-2" style="width: 26px; height: 26px;">
                                    <i class="ti ti-building-warehouse fs-14"></i>
                                </span>
                                <div>
                                    <span class="fw-bold text-dark fs-12 text-uppercase d-block" style="letter-spacing: 0.5px; line-height: 1.1;">Switch Location</span>
                                    <small class="text-muted fs-10">Select active warehouse / counter</small>
                                </div>
                            </div>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-11 px-2"><?= count($godownList) ?> <?= count($godownList) == 1 ? 'Location' : 'Locations' ?></span>
                        </div>

    <?php if (count($godownList) > 3) { ?>
                            <div class="p-2 border-bottom bg-white">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light border-end-0 py-1"><i class="ti ti-search text-muted fs-12"></i></span>
                                    <input type="text" class="form-control form-control-sm border-start-0 py-1 godown-search-box" placeholder="Search location..." style="font-size: 12px;">
                                </div>
                            </div>
    <?php } ?>

                        <div class="godown-list-scroll p-2" style="max-height: 290px; overflow-y: auto;">
                            <?php
                            foreach ($godownList as $loc) {
                                $isActive = ($loc['ID'] == $activeGodownId);
                                $locCode = !empty($loc['GODOWN_CODE']) ? $loc['GODOWN_CODE'] : ('# ' . $loc['ID']);
                                $locType = !empty($loc['GODOWN_TYPE']) ? $loc['GODOWN_TYPE'] : 'WAREHOUSE';
                                ?>
                                <a href="javascript:void(0);" class="dropdown-item godown-switcher-item d-flex align-items-center p-2 mb-1 rounded-2 <?= $isActive ? 'godown-item-active' : '' ?>" data-id="<?= $loc['ID'] ?>">
                                    <div class="godown-item-icon d-flex align-items-center justify-content-center me-2 rounded-2 <?= $isActive ? 'bg-primary text-white shadow-sm' : 'bg-light text-muted' ?>" style="width: 36px; height: 36px; min-width: 36px;">
                                        <i class="ti ti-building-warehouse fs-16"></i>
                                    </div>
                                    <div class="flex-grow-1 overflow-hidden me-2">
                                        <div class="d-flex align-items-center">
                                            <span class="godown-name text-truncate fw-semibold fs-13 <?= $isActive ? 'text-primary' : 'text-dark' ?>"><?= htmlspecialchars($loc['GODOWN_NAME']) ?></span>
                                            <?php if (!empty($loc['IS_DEFAULT'])) { ?>
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle fs-10 py-0 px-1 ms-1 rounded-1">Default</span>
        <?php } ?>
                                        </div>
                                        <div class="text-muted fs-11 d-flex align-items-center text-truncate mt-1">
                                            <span class="badge bg-light text-muted border py-0 px-1 me-1 fs-10 font-monospace"><?= htmlspecialchars($locCode) ?></span>
                                            <span class="text-capitalize"><?= htmlspecialchars(strtolower($locType)) ?></span>
                                        </div>
                                    </div>
                                    <div class="ms-auto flex-shrink-0">
        <?php if ($isActive) { ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 fs-11 d-inline-flex align-items-center">
                                                <i class="ti ti-check me-1"></i>Active
                                            </span>
                                        <?php } else { ?>
                                            <span class="godown-switch-btn btn btn-xs btn-outline-secondary rounded-pill px-2 py-0 fs-11 opacity-0">Switch</span>
        <?php } ?>
                                    </div>
                                </a>
    <?php } ?>
                        </div>

    <?php if (Session::isAdmin()) { ?>
                            <div class="dropdown-footer p-2 bg-light border-top">
                                <a href="/inventory/godown_list" class="btn btn-sm btn-white w-100 d-flex align-items-center justify-content-center text-muted fw-semibold border shadow-none hover-primary py-1" style="font-size: 12px;">
                                    <i class="ti ti-settings me-1 fs-13"></i>Manage Warehouses
                                </a>
                            </div>
    <?php } ?>
                    </div>
                </li>
            <?php } else {
                ?>
                <li class="nav-item dropdown has-arrow main-drop select-store-dropdown">
                    <a href="javascript:void(0);" class="dropdown-toggle nav-link select-store"
                       data-bs-toggle="dropdown">
                        <span class="user-info">
                            <span class="user-letter">
                                <?php
                                $companyLogo = system_settings::getSetting(system_settings::COMPANY_LOGO);
                                if (empty($companyLogo)) {
                                    $companyLogo = "/assets/img/store/store-01.png";
                                }
                                ?>
                                <img src="<?= $companyLogo ?>" alt="Store Logo" class="img-fluid">
                            </span>
                            <span class="user-detail">
                                <span class="user-name" style="color: white;"><?= Session::getCompanyName(); ?></span>
                            </span>
                        </span>
                    </a>
                </li>
            <?php }
            ?>
            <!-- /Select Store -->
            <li class="nav-item dropdown link-nav">
                <a href="javascript:void(0);" class="btn btn-primary btn-md d-inline-flex align-items-center" style="border: 1px solid #FFD600 !important;" data-bs-toggle="dropdown">
                    <i class="ti ti-circle-plus me-1"></i>Add New
                </a>
                <div class="dropdown-menu dropdown-xl dropdown-menu-center">
                    <div class="row g-2">
                        <div class="col-md-2">
                            <a href="/inventory/category_list" class="link-item">
                                <span class="link-icon">
                                    <i class="ti ti-brand-codepen"></i>
                                </span>
                                <p>Category</p>
                            </a>
                        </div>
                        <div class="col-md-2">
                            <a href="/inventory/product_list" class="link-item">
                                <span class="link-icon">
                                    <i class="ti ti-square-plus"></i>
                                </span>
                                <p>Product</p>
                            </a>
                        </div>
                        <div class="col-md-2">
                            <a href="/purchase" class="link-item">
                                <span class="link-icon">
                                    <i class="ti ti-shopping-bag"></i>
                                </span>
                                <p>Purchase</p>
                            </a>
                        </div>
                        <div class="col-md-2">
                            <a href="/sale" class="link-item">
                                <span class="link-icon">
                                    <i class="ti ti-shopping-cart"></i>
                                </span>
                                <p>Sale</p>
                            </a>
                        </div>
                        <div class="col-md-2">
                            <a href="/purchase_order" class="link-item">
                                <span class="link-icon">
                                    <i class="ti ti-file-text"></i>
                                </span>
                                <p>P.O</p>
                            </a>
                        </div>
                        <div class="col-md-2">
                            <a href="/sale_return" class="link-item">
                                <span class="link-icon">
                                    <i class="ti ti-rotate-clockwise"></i>
                                </span>
                                <p>Sale Return</p>
                            </a>
                        </div>
                        <div class="col-md-2">
                            <a href="/purchase_return" class="link-item">
                                <span class="link-icon">
                                    <i class="ti ti-copy"></i>
                                </span>
                                <p>Purchase Return</p>
                            </a>
                        </div>
                    </div>
                </div>
            </li>
<?php if (Module::getStatus(Module::POS)) { ?>

                <li class="nav-item pos-nav">
                    <a href="/order/dashboard" class="btn btn-dark btn-md d-inline-flex align-items-center">
                        <i class="ti ti-device-laptop me-1"></i>POS
                    </a>
                </li>
<?php } ?>

            <li class="nav-item nav-item-box">
                <a href="javascript:void(0);" id="btnFullscreen">
                    <i class="ti ti-maximize"></i>
                </a>
            </li>

            <li class="nav-item nav-item-box">
                <a href="/company/business_settings"><i class="ti ti-settings"></i></a>
            </li>
            <li class="nav-item dropdown has-arrow main-drop profile-nav">
                <a href="javascript:void(0);" class="nav-link userset" data-bs-toggle="dropdown">
                    <span class="user-info p-0">
                        <span class="user-letter">
                            <img src="<?= Session::getUserImage() === "''" ? "/assets/img/profiles/avator1.jpg" : Session::getUserImage() ?>" alt="Img" class="img-fluid">
                        </span>
                    </span>
                </a>
                <div class="dropdown-menu menu-drop-user">
                    <div class="profileset d-flex align-items-center">
                        <span class="user-img me-2">
                            <img src="<?= Session::getUserImage() === "''" ? "/assets/img/profiles/avator1.jpg" : Session::getUserImage() ?>" alt="Img">
                        </span>
                        <div>
                            <h6 class="fw-medium"><?= ucwords(strtolower(Session::getUserName())) ?></h6>
                            <p><?= Session::getUserAccess() ?></p>
                        </div>
                    </div>
                    <a class="dropdown-item" href="profile.html"><i class="ti ti-user-circle me-2"></i>MyProfile</a>
                    <hr class="my-2">
                    <a class="dropdown-item logout pb-0" href="/user/signout"><i class="ti ti-logout me-2"></i>Logout</a>
                </div>
            </li>
        </ul>
        <!-- /Header Menu -->

        <!-- Mobile Menu -->
        <div class="dropdown mobile-user-menu">
            <a href="javascript:void(0);" class="nav-link dropdown-toggle" data-bs-toggle="dropdown"
               aria-expanded="false"><i class="fa fa-ellipsis-v"></i></a>
            <div class="dropdown-menu dropdown-menu-right">
                <a class="dropdown-item" href="profile.html">My Profile</a>
                <a class="dropdown-item" href="/user/signout">Logout</a>
            </div>
        </div>
        <!-- /Mobile Menu -->
    </div>
</div>
<!-- /Header -->

<style>
    /* Godown Switcher UI Enhancements */
    .select-store-dropdown .godown-nav-btn {
        background: rgba(255, 255, 255, 0.12) !important;
        border: 1px solid rgba(255, 255, 255, 0.22) !important;
        border-radius: 8px !important;
        padding: 5px 12px !important;
        transition: all 0.2s ease-in-out;
    }
    .select-store-dropdown .godown-nav-btn:hover,
    .select-store-dropdown .godown-nav-btn:focus,
    .select-store-dropdown.show .godown-nav-btn {
        background: rgba(255, 255, 255, 0.2) !important;
        border-color: rgba(255, 255, 255, 0.38) !important;
    }
    .select-store-dropdown .godown-icon-badge {
        background: rgba(255, 255, 255, 0.18);
        border-radius: 6px;
        width: 32px;
        height: 32px;
    }
    .godown-switcher-dropdown {
        min-width: 330px !important;
        max-width: 380px !important;
        border-radius: 12px !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14), 0 4px 12px rgba(15, 23, 42, 0.06) !important;
        padding: 0 !important;
        margin-top: 8px !important;
        overflow: hidden;
        z-index: 1055;
    }
    .godown-switcher-dropdown .dropdown-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 10px 14px;
    }
    .godown-switcher-item {
        border: 1px solid transparent !important;
        background: transparent;
        color: #1e293b !important;
        text-decoration: none;
        transition: all 0.15s ease-in-out;
        cursor: pointer;
    }
    .godown-switcher-item:hover {
        background: #f8fafc !important;
        border-color: #e2e8f0 !important;
    }
    .godown-switcher-item:hover .godown-switch-btn {
        opacity: 1 !important;
    }
    .godown-switcher-item.godown-item-active {
        background: #f4f2ff !important;
        border-color: #dcd5ff !important;
    }
    .godown-switcher-item.godown-item-active:hover {
        background: #eeeaff !important;
    }
    .godown-list-scroll::-webkit-scrollbar {
        width: 5px;
    }
    .godown-list-scroll::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }
    .godown-list-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .bg-primary-subtle {
        background-color: rgba(115, 103, 240, 0.12) !important;
    }
    .border-primary-subtle {
        border-color: rgba(115, 103, 240, 0.25) !important;
    }
    .bg-success-subtle {
        background-color: rgba(40, 199, 111, 0.12) !important;
    }
    .border-success-subtle {
        border-color: rgba(40, 199, 111, 0.25) !important;
    }
    .bg-secondary-subtle {
        background-color: rgba(108, 117, 125, 0.12) !important;
    }
    .border-secondary-subtle {
        border-color: rgba(108, 117, 125, 0.25) !important;
    }
</style>



