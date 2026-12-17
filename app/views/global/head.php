<?php
$useVerticalNavigation = Session::isMobile() || Session::isTablet() || settings::getSetting(settings::SIDEBAR);
$navigationSidebarId = $useVerticalNavigation ? "sidebar" : "horizontal-menu";
?>
<!DOCTYPE html>
<html lang="en" data-layout-mode="light_mode" data-theme="light" data-sidebar="light" data-color="primary" data-topbar="white" data-layout="<?= $useVerticalNavigation ? "default" : "horizontal" ?>">
    <head>
        <!-- Meta Tags -->
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Free GST Billing & Accounting Software for small businesses. Billing Software. Accounting Software. GST & more. Download Now. Learn More">
        <meta name="keywords" content="free billing software, best gst accounting software, billing software, gST billing software, billing software for gst, billing software with gst, gst bill software, software for gst billing, gst billing software free download, gst billing software free, free gst billing software, billing software free, gst billing">
        <meta name="author" content="OPENLOGIC">
        <meta name="robots" content="index, follow">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="theme-color" content="#007bff">
        <title><?= htmlspecialchars(isset($pageTitle) ? $pageTitle : 'Best Accounting Software for Small Businesses', ENT_QUOTES, 'UTF-8') ?> | <?= app_name ?></title>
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
        <!-- Feathericon CSS -->
        <link rel="stylesheet" href="/assets/css/feather.css">
        <!-- Summernote CSS -->
        <link rel="stylesheet" href="/assets/plugins/summernote/summernote-bs4.min.css">
        <!-- Select2 CSS -->
        <link rel="stylesheet" href="/assets/plugins/select2/css/select2.min.css">
        <!-- Bootstrap Tagsinput CSS -->
        <link rel="stylesheet" href="/assets/plugins/bootstrap-tagsinput/bootstrap-tagsinput.css">
        <!-- Daterangepikcer CSS -->
        <link rel="stylesheet" href="/assets/plugins/daterangepicker/daterangepicker.css">
        <!-- Tabler Icon CSS -->
        <link rel="stylesheet" href="/assets/plugins/tabler-icons/tabler-icons.css">
        <!-- Datatable CSS -->
        <link rel="stylesheet" href="/assets/css/dataTables.bootstrap5.min.css">
        <!-- Fontawesome CSS -->
        <link rel="stylesheet" href="/assets/plugins/fontawesome/css/fontawesome.min.css">
        <link rel="stylesheet" href="/assets/plugins/fontawesome/css/all.min.css">
        <!-- toastr CSS -->
        <link rel="stylesheet" href="/assets/css/toastr.min.css">
        <!-- Color Picker Css -->
        <link rel="stylesheet" href="/assets/plugins/@simonwep/pickr/themes/nano.min.css">
        <!-- Main CSS -->
        <link href="/assets/css/selectize.min.css" rel="stylesheet">
        <link rel="stylesheet" href="/assets/css/fullcalendar.min.css">
        <link rel="stylesheet" href="/assets/css/style.css">
        <link rel="stylesheet" href="/assets/css/sidebar-upgrade.css">
        <link rel="stylesheet" href="/assets/css/command-bar.css">
        <?php if (isset($pageStylesheet)) { ?>
            <link rel="stylesheet" href="<?= htmlspecialchars($pageStylesheet, ENT_QUOTES, 'UTF-8') ?>">
        <?php } ?>
    </head>
    <body class="<?= $useVerticalNavigation ? "" : "menu-horizontal" ?>">
        <div id="global-loader">
            <div class="whirly-loader"> </div>
        </div>
        <!-- Main Wrapper -->
        <div class="main-wrapper">
            <!-- Header -->
            <?php require view_path . "/global/header.php"; ?>
            <!-- /Header -->
            <?php
            $sidebarFile = $useVerticalNavigation ? "sidebar.php" : "horizontal_sidebar.php";
            require view_path . "/global/restaurant/" . $sidebarFile;
            ?>
            <?php require view_path . "/global/command_bar.php"; ?>


