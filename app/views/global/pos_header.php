<!DOCTYPE html>
<html lang="en">
    <head>
        <!-- Meta Tags -->
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Free GST Billing & Accounting Software for small businesses. Billing Software. Accounting Software. GST & more. Download Now. Learn More">
        <meta name="keywords" content="free billing software, best gst accounting software, billing software, gST billing software, billing software for gst, billing software with gst, gst bill software, software for gst billing, gst billing software free download, gst billing software free, free gst billing software, billing software free, gst billing">
        <meta name="author" content="OPENLOGIC">
        <meta name="robots" content="index, follow">
        <title><?= app_name ?> - POS - Point Of Sale</title>
        <!-- Favicon -->
        <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
        <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
        <link rel="shortcut icon" href="/favicon.ico" />
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
        <link rel="manifest" href="/site.webmanifest" />
        <!-- Bootstrap CSS -->
        <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
        <!-- Datetimepicker CSS -->
        <link rel="stylesheet" href="/assets/css/bootstrap-datetimepicker.min.css">
        <!-- animation CSS -->
        <link rel="stylesheet" href="/assets/css/animate.css">
        <!-- Select2 CSS -->
        <link rel="stylesheet" href="/assets/plugins/select2/css/select2.min.css">
        <!-- Datatable CSS -->
        <link rel="stylesheet" href="/assets/css/dataTables.bootstrap5.min.css">
        <!-- Fontawesome CSS -->
        <link rel="stylesheet" href="/assets/plugins/fontawesome/css/fontawesome.min.css">
        <link rel="stylesheet" href="/assets/plugins/fontawesome/css/all.min.css">
        <!-- Daterangepikcer CSS -->
        <link rel="stylesheet" href="/assets/plugins/daterangepicker/daterangepicker.css">
        <!-- Tabler Icon CSS -->
        <link rel="stylesheet" href="/assets/plugins/tabler-icons/tabler-icons.css">
        <!-- Owl Carousel CSS -->
        <link rel="stylesheet" href="/assets/plugins/owlcarousel/owl.carousel.min.css">
        <link rel="stylesheet" href="/assets/plugins/owlcarousel/owl.theme.default.min.css">
        <link rel="stylesheet" href="/assets/css/toastr.min.css">
        <!-- Color Picker Css -->
        <link rel="stylesheet" href="/assets/plugins/@simonwep/pickr/themes/nano.min.css">
        <link href="/assets/css/selectize.min.css" rel="stylesheet">
        <!-- Main CSS -->
        <link rel="stylesheet" href="/assets/css/style.css">
    </head>
    <body class="pos-page">
        <div id="global-loader" >
            <div class="whirly-loader"> </div>
        </div>
        <!-- Main Wrapper -->
        <div class="main-wrapper pos-five">
            <!-- Header -->
            <div class="header pos-header">
                <!-- Logo -->
                <div class="header-left active">
                    <a href="/" class="logo logo-normal">
                        <img src="/assets/img/logo.png"  alt="Img">
                    </a>
                    <a href="index.html" class="logo logo-white">
                        <img src="/assets/img/logo-white.svg"  alt="Img">
                    </a>
                    <a href="index.html" class="logo-small">
                        <img src="/assets/img/logo-small.png"  alt="Img">
                    </a>
                </div>
                <!-- /Logo -->
                <a id="mobile_btn" class="mobile_btn" href="#sidebar">
                    <span class="bar-icon">
                        <span></span>
                        <span></span>
                        <span></span>
                    </span>
                </a>
                <!-- Header Menu -->
                <ul class="nav user-menu">
                    <!-- Search -->
                    <li class="nav-item time-nav">
                        <span id="liveClock" class="bg-teal text-white d-inline-flex align-items-center"><img src="/assets/img/icons/clock-icon.svg" alt="img" class="me-2">09:25:32</span>
                    </li>
                    <!-- /Search -->

                    <li class="nav-item pos-nav">
                        <a href="/<?= isset($dashboard_url) ? $dashboard_url : '' ?>" class="btn btn-purple btn-md d-inline-flex align-items-center">
                            <i class="ti ti-world me-1"></i>Dashboard
                        </a>
                    </li>
                    <?php
                    if (settings::getSetting(settings::GODOWN)) {
                        $userLocs = Session::LocationList();
                        $isSingleOrLocked = count($userLocs) <= 1;
                        $activeGodownId = Session::getActiveGodownId();
                        ?>
                        <li class="nav-item dropdown has-arrow main-drop select-store-dropdown">
                            <a href="javascript:void(0);" class="nav-link select-store godown-nav-btn <?= $isSingleOrLocked ? 'pe-none' : 'dropdown-toggle' ?>"
    <?= $isSingleOrLocked ? '' : 'data-bs-toggle="dropdown" aria-expanded="false"' ?> title="Current Location">
                                <span class="user-info d-flex align-items-center">
                                    <span class="user-letter d-flex align-items-center justify-content-center godown-icon-badge">
                                        <i class="ti <?= $isSingleOrLocked ? 'ti-lock' : 'ti-building-warehouse' ?> fs-16 text-white"></i>
                                    </span>
                                    <span class="user-detail ms-2 text-start pe-2">
                                        <span class="d-block text-white-50 text-uppercase fw-semibold" style="font-size: 9px; letter-spacing: 0.6px; line-height: 1;">Location</span>
                                        <span class="user-name fw-bold text-white text-truncate d-block" style="font-size: 13px; max-width: 140px; line-height: 1.2;"><?= htmlspecialchars(Session::getActiveGodownName()); ?></span>
                                        <?php if ($isSingleOrLocked) { ?>
                                            <span class="badge bg-success-light text-white ms-1" style="font-size: 10px; padding: 2px 5px;">Locked Counter</span>
    <?php } ?>
                                    </span>
                                </span>
                            </a>
    <?php if (!$isSingleOrLocked) { ?>
                                <div class="dropdown-menu dropdown-menu-end dropdown-menu-right godown-switcher-dropdown shadow-lg border-0">
                                    <div class="dropdown-header d-flex align-items-center justify-content-between py-2 px-3 bg-light border-bottom">
                                        <div class="d-flex align-items-center">
                                            <span class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle me-2" style="width: 26px; height: 26px;">
                                                <i class="ti ti-building-warehouse fs-14"></i>
                                            </span>
                                            <div>
                                                <span class="fw-bold text-dark fs-12 text-uppercase d-block" style="letter-spacing: 0.5px; line-height: 1.1;">Switch Location / Counter</span>
                                                <small class="text-muted fs-10">Select active POS counter</small>
                                            </div>
                                        </div>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-11 px-2"><?= count($userLocs) ?> <?= count($userLocs) == 1 ? 'Location' : 'Locations' ?></span>
                                    </div>
        <?php if (count($userLocs) > 3) { ?>
                                        <div class="p-2 border-bottom bg-white">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-light border-end-0 py-1"><i class="ti ti-search text-muted fs-12"></i></span>
                                                <input type="text" class="form-control form-control-sm border-start-0 py-1 godown-search-box" placeholder="Search location..." style="font-size: 12px;">
                                            </div>
                                        </div>
                                        <?php } ?>
                                    <div class="godown-list-scroll p-2" style="max-height: 290px; overflow-y: auto;">
                                        <?php
                                        foreach ($userLocs as $loc) {
                                            $isActive = ($loc['ID'] == $activeGodownId);
                                            $locCode = !empty($loc['GODOWN_CODE']) ? $loc['GODOWN_CODE'] : ('# ' . $loc['ID']);
                                            $locType = !empty($loc['GODOWN_TYPE']) ? $loc['GODOWN_TYPE'] : 'COUNTER';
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
                                </div>
                        <?php } ?>
                        </li>
                    <?php } else {
                        ?>
                        <li class="nav-item dropdown has-arrow main-drop select-store-dropdown">
                            <a href="javascript:void(0);" class="dropdown-toggle nav-link select-store"
                               data-bs-toggle="dropdown">
                                <span class="user-info">
                                    <span class="user-letter">
                                        <img src="<?= empty(system_settings::getSetting(system_settings::COMPANY_LOGO)) ? "/assets/img/store/store-01.png" : system_settings::getSetting(system_settings::COMPANY_LOGO) ?>" alt="Store Logo" class="img-fluid">
                                    </span>
                                    <span class="user-detail">
                                        <span class="user-name" style="color: white;"><?= Session::getCompanyName(); ?></span>
                                    </span>
                                </span>
                            </a>
                        </li>
                    <?php }
                    ?>
                    <li class="nav-item nav-item-box">
                        <a href="javascript:void(0);" id="btnFullscreen" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Maximize" >
                            <i class="ti ti-maximize"></i>
                        </a>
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
                            <div class="profilename">
                                <div class="profileset">
                                    <span class="user-img"><img src="<?= Session::getUserImage() === "''" ? "/assets/img/profiles/avator1.jpg" : Session::getUserImage() ?>" alt="Img">
                                        <span class="status online"></span></span>
                                    <div class="profilesets">
                                        <h6><?= ucwords(strtolower(Session::getUserName())) ?></h6>
                                        <h5><?= Session::getUserAccess() ?></h5>
                                    </div>
                                </div>
                                <hr class="m-0">
                                <a class="dropdown-item" href="profile.html"><i class="me-2" data-feather="user"></i>My
                                    Profile</a>
                                <hr class="m-0">
                                <a class="dropdown-item logout pb-0" href="/user/signout"><img src="/assets/img/icons/log-out.svg" class="me-2" alt="img">Logout</a>
                            </div>
                        </div>
                    </li>
                </ul>
                <!-- /Header Menu -->
                <!-- Mobile Menu -->
                <div class="dropdown mobile-user-menu">
                    <a href="javascript:void(0);" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa fa-ellipsis-v"></i></a>
                    <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item" href="profile.html">My Profile</a>
                        <a class="dropdown-item" href="/user/signout">Logout</a>
                    </div>
                </div>
                <!-- /Mobile Menu -->
            </div>
            <!-- Header -->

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



