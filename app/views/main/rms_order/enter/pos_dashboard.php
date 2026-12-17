<?php
$table_sections = Session::getTypeList("TABLE_SECTION");
$sectionIcons = array(
    '/\b(vip|private)\b/i' => 'ti-crown',
    '/\b(bar|pub)\b/i' => 'ti-glass',
    '/\b(garden|patio|outdoors?)\b/i' => 'ti-trees',
    '/\b(terrace|rooftop|balcony)\b/i' => 'ti-sun',
    '/\b(lounge|sofa)\b/i' => 'ti-sofa',
    '/\b(family|banquet)\b/i' => 'ti-users',
    '/\b(a\s*\/?\s*c|air[- ]conditioned)\b/i' => 'ti-air-conditioning',
);
$products = isset($data["products"]) && is_array($data["products"]) ? $data["products"] : array();
require view_path . "/global/pos_header.php";
?>
<link rel="stylesheet" href="/assets/css/rms-module.css">
<style>
    #table_section_tab_wrap .rms-section-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: #f1eaf8;
        color: #2d0160;
        font-size: 20px;
        line-height: 1;
    }
    #table_section_tab_wrap li.active .rms-section-icon {
        background: #2d0160;
        color: #fff;
    }
    #online_order_sidebar.rms-online-offcanvas {
        --online-accent: #452184;
        --online-text: #201634;
        --online-muted: #5f586c;
        --online-border: #e5deef;
        --online-gutter: clamp(12px, 2.4vw, 24px);
        width: min(1180px, 100vw) !important;
    }
    #online_order_sidebar .offcanvas-body {
        background: #f7f5fa;
        padding: var(--online-gutter);
    }
    .rms-online-header {
        background: #fff;
        border-bottom: 1px solid var(--online-border);
        border-top: 4px solid var(--online-accent);
        padding: 14px var(--online-gutter);
        flex: 0 0 auto;
    }
    .rms-online-heading,
    .rms-online-toolbar {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .rms-online-heading {
        flex-wrap: nowrap;
        justify-content: space-between;
        margin-bottom: 10px;
    }
    .rms-online-heading .btn {
        flex-shrink: 0;
    }
    .rms-online-heading h4 {
        color: var(--online-text);
        font-size: clamp(18px, 2.6vw, 24px);
        margin: 0;
    }
    .rms-online-toolbar label,
    .rms-online-filters .form-label {
        color: var(--online-muted);
        font-size: 12px;
        font-weight: 600;
        margin: 0;
    }
    .rms-online-date {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .rms-online-date input {
        width: auto;
        min-width: 132px;
    }
    .rms-online-refresh-status {
        color: var(--online-muted);
        font-size: 12px;
        font-variant-numeric: tabular-nums;
        margin-inline-start: auto;
    }
    .rms-online-header .btn,
    .rms-online-toolbar .form-control,
    .rms-online-filters :is(.form-control, .form-select, .btn) {
        min-height: 36px;
    }
    .rms-online-metrics {
        display: grid;
        gap: 1px;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        background: var(--online-border);
        border: 1px solid var(--online-border);
        border-radius: 10px;
        margin-bottom: 16px;
        overflow: hidden;
    }
    .rms-online-metric {
        background: #fff;
        padding: 9px 12px;
    }
    .rms-online-metric span {
        color: var(--online-muted);
        display: block;
        font-size: 12px;
        font-weight: 600;
    }
    .rms-online-metric strong {
        color: var(--online-text);
        display: block;
        font-size: clamp(16px, 2.2vw, 21px);
        font-variant-numeric: tabular-nums;
        line-height: 1.3;
        margin-top: 2px;
        overflow-wrap: anywhere;
    }
    #online_metric_late_qr { color: #a61b29; }
    #online_metric_ready { color: #196348; }
    #online_metric_today_total { color: var(--online-accent); }
    .rms-online-card {
        background: #fff;
        border: 1px solid var(--online-border);
        border-radius: 10px;
    }
    .rms-online-tabs {
        border-bottom: 1px solid var(--online-border);
        gap: 8px;
        padding-inline: 12px;
    }
    .rms-online-tabs .nav-link {
        border: 0;
        border-bottom: 3px solid transparent;
        border-radius: 0;
        color: var(--online-muted);
        font-weight: 600;
        min-height: 44px;
        padding: 8px 10px;
    }
    .rms-online-tabs .nav-link:hover {
        color: var(--online-accent);
    }
    .rms-online-tabs .nav-link.active {
        border-bottom-color: var(--online-accent);
        color: var(--online-accent);
    }
    .rms-online-panel {
        padding: clamp(10px, 1.8vw, 18px);
    }
    .rms-online-shortcuts {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        margin-bottom: 12px;
    }
    .rms-online-shortcuts .btn {
        min-height: 34px;
    }
    .rms-online-shortcuts [data-qr-summary][aria-pressed="true"] {
        background: #eee6f8;
        border-color: var(--online-accent);
        color: var(--online-accent);
    }
    .rms-online-export {
        margin-inline-start: auto;
    }
    .rms-online-filters {
        display: grid;
        grid-template-columns: minmax(0, 1.8fr) repeat(3, minmax(0, 1fr)) auto;
        align-items: end;
        gap: 8px;
        margin-bottom: 12px;
    }
    .rms-online-filters .form-label {
        display: block;
        margin-bottom: 4px;
    }
    .rms-online-filter-options {
        display: contents;
    }
    .rms-online-results :is(th, td) {
        padding: 9px 8px;
        vertical-align: middle;
    }
    .rms-online-results td {
        color: var(--online-text);
        font-weight: 500;
    }
    .rms-online-results .badge.bg-warning {
        color: #292009;
    }
    .rms-online-results th {
        background: #f5f1fa;
        color: var(--online-text);
        font-size: 12px;
        font-weight: 700;
    }
    .rms-online-results td:is(.rms-online-empty, .dataTables_empty) {
        padding: 24px 10px;
        color: var(--online-muted);
    }
    .rms-online-pagination {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 6px 12px;
        padding-top: 8px;
    }
    .rms-online-pagination .pagination {
        flex-wrap: wrap;
        gap: 2px;
    }
    .rms-online-results .dataTables_info {
        color: var(--online-muted);
        font-size: 12px;
    }
    .rms-online-action-row .btn {
        min-height: 38px;
        white-space: nowrap;
    }
    .rms-online-action-row .action-set {
        align-items: center;
        display: inline-flex;
        justify-content: center;
        min-width: 36px;
        min-height: 38px;
    }
    @media (max-width: 767px) {
        .rms-online-tabs {
            display: grid;
            grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr);
            padding-inline: 6px;
        }
        .rms-online-tabs .nav-link {
            width: 100%;
            padding-inline: 4px;
            font-size: 13px;
        }
        .rms-online-metrics {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        .rms-online-filters {
            grid-template-columns: minmax(0, 1fr) auto;
        }
        .rms-online-filter-options {
            display: none;
            grid-column: 1 / -1;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: end;
            gap: 8px;
            padding: 8px 0;
        }
        .rms-online-filter-options.show {
            display: grid;
        }
        .rms-online-results {
            overflow: visible;
        }
        .rms-online-results .table {
            margin-bottom: 0;
        }
        .rms-online-results thead {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip-path: inset(50%);
        }
        .rms-online-results tbody {
            display: grid;
            gap: 8px;
        }
        .rms-online-results tbody tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            border: 1px solid var(--online-border);
            border-radius: 8px;
            padding: 10px;
        }
        .rms-online-results tbody td {
            border: 0;
            padding: 0;
            white-space: normal;
            overflow-wrap: anywhere;
        }
        .rms-online-results tbody td[data-label] {
            text-align: start !important;
        }
        .rms-online-results td[data-label="Amount"] .text-end {
            text-align: start !important;
        }
        .rms-online-results td[data-label]::before {
            content: attr(data-label);
            display: block;
            color: var(--online-muted);
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 2px;
        }
        .rms-online-results td[data-label="Sl No"] {
            display: none;
        }
        .rms-online-results td:is([data-label="Items"], [data-label="Action"], .rms-online-empty, .dataTables_empty) {
            grid-column: 1 / -1;
        }
        .rms-online-results td[data-label="Action"] {
            border-top: 1px solid var(--online-border);
            padding-top: 8px;
        }
        .rms-online-results td[data-label="Action"]::before {
            content: none;
        }
        .rms-online-action-row {
            justify-content: flex-start !important;
            flex-wrap: wrap;
        }
    }
    @media (max-width: 575px) {
        .rms-online-toolbar {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
        }
        .rms-online-toolbar .btn,
        .rms-online-heading .btn,
        .rms-online-shortcuts .btn,
        .rms-online-filters :is(.form-control, .form-select, .btn),
        .rms-online-action-row :is(.btn, .action-set) {
            min-height: 44px;
        }
        .rms-online-refresh-status {
            margin-inline-start: 0;
        }
    }
    .rms-dashboard-report-band {
        background: rgba(255, 255, 255, 0.95);
        border: none;
        border-radius: 12px;
        margin-bottom: 24px;
        padding: 20px;
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
    }
    .rms-dashboard-report-head {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        justify-content: space-between;
        margin-bottom: 16px;
    }
    .rms-dashboard-report-grid {
        display: grid;
        gap: 16px;
        grid-template-columns: repeat(6, minmax(0, 1fr));
    }
    .rms-dashboard-report-widget {
        background: #fff;
        border: 1px solid #f1f5f9;
        border-radius: 12px;
        min-height: 88px;
        padding: 16px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .rms-dashboard-report-widget:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 12px -3px rgba(0, 0, 0, 0.05);
    }
    .rms-dashboard-report-widget span {
        color: #64748b;
        display: block;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }
    .rms-dashboard-report-widget strong {
        color: #0f172a;
        display: block;
        font-size: 24px;
        font-weight: 800;
        line-height: 1.2;
        margin-top: 8px;
        word-break: break-word;
    }
    .rms-dashboard-report-widget small {
        color: #64748b;
        display: block;
        margin-top: 6px;
        font-weight: 500;
    }
    #unbilled_order_sidebar.rms-unbilled-offcanvas {
        width: min(1180px, 94vw);
        border-left: none;
        box-shadow: -10px 0 30px rgba(0, 0, 0, 0.1);
    }
    #unbilled_order_sidebar .offcanvas-body {
        background: #f8fafc;
    }
    .rms-unbilled-header {
        align-items: center;
        background: linear-gradient(135deg, #1F123F 0%, #3a2273 100%);
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(31, 18, 63, 0.15);
        color: #fff;
        display: flex;
        gap: 16px;
        justify-content: space-between;
        margin-bottom: 20px;
        padding: 20px 24px;
    }
    .rms-unbilled-header .small,
    .rms-unbilled-header .text-muted {
        color: rgba(255, 255, 255, .8) !important;
        font-weight: 500;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        font-size: 11px;
    }
    .rms-unbilled-header h4 {
        font-weight: 800;
        letter-spacing: -0.5px;
    }
    .rms-unbilled-actions {
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(229, 231, 235, 0.5);
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.02);
        margin-bottom: 20px;
        padding: 16px;
        position: sticky;
        top: 0;
        z-index: 5;
    }
    .rms-unbilled-actions .btn {
        min-height: 42px;
        white-space: nowrap;
        font-weight: 600;
        border-radius: 8px;
        transition: all 0.2s ease;
    }
    .rms-unbilled-actions .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .rms-unbilled-metrics {
        display: grid;
        gap: 16px;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        margin-bottom: 24px;
    }
    .rms-unbilled-metric {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 20px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        position: relative;
        overflow: hidden;
    }
    .rms-unbilled-metric::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: #3a2273;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    .rms-unbilled-metric:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 20px rgba(0,0,0,0.06);
        border-color: #cbd5e1;
    }
    .rms-unbilled-metric:hover::before {
        opacity: 1;
    }
    .rms-unbilled-metric span {
        color: #64748b;
        display: block;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }
    .rms-unbilled-metric strong {
        color: #0f172a;
        display: block;
        font-size: 24px;
        font-weight: 800;
        line-height: 1.2;
        margin-top: 8px;
    }
    .rms-unbilled-card {
        background: #fff;
        border: none;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        overflow: hidden;
    }
    #unbilled_order_sidebar .card {
        background: #fff;
        border: none;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        overflow: hidden;
    }
    #unbilled_order_sidebar .card-header {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(8px);
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        margin-bottom: 16px !important;
        padding: 16px !important;
        position: sticky;
        top: 0;
        z-index: 5;
        box-shadow: 0 4px 6px rgba(0,0,0,0.02);
    }
    #unbilled_order_sidebar .search-set {
        display: none;
    }
    #unbilled_order_sidebar .table-dropdown {
        gap: 12px;
        width: 100%;
    }
    #unbilled_order_sidebar .table-dropdown > .btn {
        margin-top: 0 !important;
        width: auto !important;
        font-weight: 600;
        border-radius: 8px;
        transition: all 0.2s ease;
    }
    #unbilled_order_sidebar .table-dropdown > .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(13, 110, 253, 0.2);
    }
    #unbilled_order_sidebar .table-dropdown > .border {
        margin-top: 0 !important;
        width: 100%;
        border-color: #e2e8f0 !important;
        background-color: #f8fafc !important;
        border-radius: 10px !important;
    }
    #manage_unbilled_order_table {
        border-collapse: separate;
        border-spacing: 0;
    }
    #manage_unbilled_order_table thead th {
        background: #f1f5f9;
        color: #475569;
        font-weight: 600;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 14px 16px;
        border-bottom: 2px solid #e2e8f0;
    }
    #manage_unbilled_order_table tbody tr {
        transition: background-color 0.2s ease;
    }
    #manage_unbilled_order_table tbody tr:hover {
        background-color: #f8fafc;
    }
    #manage_unbilled_order_table td {
        vertical-align: middle;
        padding: 16px;
        color: #334155;
        font-weight: 500;
        border-bottom: 1px solid #e2e8f0;
    }
    @media (max-width: 991px) {
        #unbilled_order_sidebar.rms-unbilled-offcanvas {
            width: 100vw;
        }
        #unbilled_order_sidebar .content {
            padding: 12px;
        }
        .rms-unbilled-metrics {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .rms-dashboard-report-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 575px) {
        .rms-unbilled-header {
            align-items: stretch;
            flex-direction: column;
        }
        .rms-unbilled-actions .btn {
            width: 100%;
        }
        #unbilled_order_sidebar .table-dropdown > .btn {
            width: 100% !important;
        }
        .rms-dashboard-report-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
<div class="page-wrapper pos-pg-wrapper ms-0">
    <div class="content pos-design p-0">
        <div class="row pos-wrapper">
            <!-- Products -->
            <div class="col-12 d-flex">
                <div class="pos-categories tabs_wrapper p-0 flex-fill">
                    <div class="content-wrap">
                        <div class="tab-wrap">
                            <ul class="tabs owl-carousel pos-category5" id="table_section_tab_wrap">
                                <li id="all" class="active">
                                    <i class="ti ti-layout-grid rms-section-icon" aria-hidden="true"></i>
                                    <h6><a href="javascript:void(0);">All</a></h6>
                                </li>
                                <?php
                                foreach ($table_sections as $i) {
                                    $sectionName = $i["TYPE_NAME"];
                                    $id = preg_replace('/[^a-z0-9]/', '', strtolower($sectionName));
                                    $icon = 'ti-table';
                                    if (preg_match('/^(?:section[\s_-]*)?([0-9])$/i', trim($sectionName), $number)) {
                                        $icon = 'ti-square-rounded-number-' . $number[1];
                                    } else {
                                        foreach ($sectionIcons as $pattern => $sectionIcon) {
                                            if (preg_match($pattern, $sectionName)) {
                                                $icon = $sectionIcon;
                                                break;
                                            }
                                        }
                                    }
                                    ?>
                                    <li id="<?= $id ?>">
                                        <i class="ti <?= $icon ?> rms-section-icon" aria-hidden="true"></i>
                                        <h6><a href="javascript:void(0);"><?= htmlspecialchars($sectionName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></h6>
                                    </li>
                                <?php } ?>
                            </ul>
                        </div>
                        <div class="tab-content-wrap">
                            <div class="d-flex align-items-center justify-content-between flex-wrap mb-2">
                                <div class="mb-3">
                                    <h5 class="mb-1">Welcome,  <?= Session::getUserName() ?></h5>
                                    <p><?= date("d-m-Y") ?></p>
                                </div>
                                <div class="d-flex align-items-center flex-wrap mb-2 gap-2">
                                    <div class="input-icon-start position-relative mb-2">
                                        <span class="input-icon-addon">
                                            <i class="ti ti-search"></i>
                                        </span>
                                        <input type="text" class="form-control form-control" id="dashboard_table_search" placeholder="Search table, status, guest" autocomplete="off">
                                    </div>
                                    <div class="btn-group flex-wrap mb-2" id="dashboard_status_filters" role="group" aria-label="Table status filters">
                                        <button type="button" class="btn btn-sm btn-outline-dark rms-outline-button active" data-status="ALL" aria-pressed="true">All <span class="badge bg-light text-dark ms-1" data-count="ALL">0</span></button>
                                        <button type="button" class="btn btn-sm btn-outline-success rms-outline-button" data-status="AVAILABLE" aria-pressed="false">Available <span class="badge bg-light text-dark ms-1" data-count="AVAILABLE">0</span></button>
                                        <button type="button" class="btn btn-sm btn-outline-warning rms-outline-button" data-status="OCCUPIED" aria-pressed="false">Occupied <span class="badge bg-light text-dark ms-1" data-count="OCCUPIED">0</span></button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rms-outline-button" data-status="RESERVED" aria-pressed="false">Reserved <span class="badge bg-light text-dark ms-1" data-count="RESERVED">0</span></button>
                                        <button type="button" class="btn btn-sm btn-outline-danger rms-outline-button" data-status="BILL_PRESENTED" aria-pressed="false">Bill <span class="badge bg-light text-dark ms-1" data-count="BILL_PRESENTED">0</span></button>
                                        <button type="button" class="btn btn-sm btn-outline-info rms-outline-button" data-status="CLEANING" aria-pressed="false">Cleaning <span class="badge bg-light text-dark ms-1" data-count="CLEANING">0</span></button>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary mb-2" id="dashboard_table_refresh_btn" title="Refresh tables">
                                        <i class="ti ti-refresh"></i>
                                    </button>
                                    <span class="small text-muted mb-2" id="dashboard_table_refresh_label">Tables refresh: 30s</span>
                                </div>
                            </div>
                            <div class="rms-dashboard-report-band">
                                <div class="rms-dashboard-report-head">
                                    <div>
                                        <h6 class="fw-bold mb-1">Today Report Snapshot</h6>
                                        <div class="small text-muted" id="dashboard_report_snapshot_note">Live summary from restaurant reports</div>
                                    </div>
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="dashboard_report_refresh_btn"><i class="ti ti-refresh me-1"></i>Refresh</button>
                                        <a href="/order/reports" class="btn btn-sm btn-outline-success"><i class="ti ti-report-analytics me-1"></i>Open Reports</a>
                                    </div>
                                </div>
                                <div class="rms-dashboard-report-grid">
                                    <a href="/order/reports/sales" class="rms-dashboard-report-widget text-decoration-none">
                                        <span>Today Sale</span>
                                        <strong id="dash_report_sale">Rs. 0.00</strong>
                                        <small id="dash_report_invoice_count">0 bills</small>
                                    </a>
                                    <a href="/order/reports/payments" class="rms-dashboard-report-widget text-decoration-none">
                                        <span>Collection</span>
                                        <strong id="dash_report_collection">Rs. 0.00</strong>
                                        <small id="dash_report_cash_bank">Cash/Bank ready</small>
                                    </a>
                                    <a href="/order/reports/day_close" class="rms-dashboard-report-widget text-decoration-none">
                                        <span>Open KOT</span>
                                        <strong id="dash_report_open_kot">0</strong>
                                        <small id="dash_report_open_table">0 open tables</small>
                                    </a>
                                    <a href="/order/kitchen_display" class="rms-dashboard-report-widget text-decoration-none">
                                        <span>Kitchen Queue</span>
                                        <strong id="dash_report_kitchen_pending">0</strong>
                                        <small id="dash_report_kitchen_items">0 items pending</small>
                                    </a>
                                    <a href="/order/reports/payments" class="rms-dashboard-report-widget text-decoration-none">
                                        <span>Due Amount</span>
                                        <strong id="dash_report_due">Rs. 0.00</strong>
                                        <small id="dash_report_due_bills">0 due bills</small>
                                    </a>
                                    <a href="/order/reports/items" class="rms-dashboard-report-widget text-decoration-none">
                                        <span>Top Item</span>
                                        <strong id="dash_report_top_item">-</strong>
                                        <small id="dash_report_top_item_sale">Rs. 0.00</small>
                                    </a>
                                </div>
                            </div>
                            <div class="pos-products">
                                <div class="tabs_container">
                                    <div  class="tab_content active" data-tab="all">
                                        <div class="row g-3" id="all_table_tab">

                                        </div>
                                    </div>
                                    <?php
                                    foreach ($table_sections as $i) {
                                        $id = preg_replace('/[^a-z0-9]/', '', strtolower($i["TYPE_NAME"]));
                                        ?>
                                        <div  class="tab_content" data-tab="<?= $id ?>">
                                            <div class="row g-3" id="<?= $id ?>_table_tab">

                                            </div>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- /Products -->
        </div>

        <div class="pos-footer bg-white p-3 border-top">
            <div class="d-flex align-items-center justify-content-center flex-wrap gap-2">
                <a href="javascript:void(0);" class="btn btn-warning d-inline-flex align-items-center justify-content-center" id="online_order_btn"><i class="ti ti-truck-delivery me-2"></i>Online Orders</a>
                <a href="/order/create?mode=TAKEAWAY" class="btn btn-primary d-inline-flex align-items-center justify-content-center"><i class="ti ti-shopping-bag me-2"></i>Takeaway Order</a>
                <a href="/order/create?mode=DELIVERY" class="btn btn-info d-inline-flex align-items-center justify-content-center text-white"><i class="ti ti-truck-delivery me-2"></i>Delivery Order</a>
                <a href="/order/reports" class="btn btn-success d-inline-flex align-items-center justify-content-center"><i class="ti ti-report-analytics me-2"></i>Reports</a>
                <a href="/order/control" class="btn btn-dark d-inline-flex align-items-center justify-content-center"><i class="ti ti-layout-dashboard me-2"></i>Control Center</a>
                <div class="dropdown">
                    <button type="button" class="btn btn-outline-primary dropdown-toggle" id="rms_management_menu" data-bs-toggle="dropdown" aria-expanded="false"><i class="ti ti-settings me-2" aria-hidden="true"></i>Manage</button>
                    <ul class="dropdown-menu" aria-labelledby="rms_management_menu">
                        <li><button type="button" class="dropdown-item" data-rms-management="tables" aria-controls="rms_manage_tables">Manage Tables</button></li>
                        <li><button type="button" class="dropdown-item" data-rms-management="users" aria-controls="rms_manage_users">Users / Waiters</button></li>
                        <li><button type="button" class="dropdown-item" data-rms-management="kitchen_stations" aria-controls="rms_manage_kitchen_stations">Kitchen Stations</button></li>
                        <li><button type="button" class="dropdown-item" id="manage_rms_settings_btn" aria-controls="rms_settings_sidebar">RMS Settings</button></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
<!-- /Main Wrapper -->
<!-- unbilled order master -->
<div class="offcanvas offcanvas-end em-payrol-add rms-unbilled-offcanvas" tabindex="-1" id="unbilled_order_sidebar">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="rms-unbilled-header">
                    <div>
                        <div class="small text-muted">Unbilled order list</div>
                        <h4 class="mb-0 text-white" id="unbilled_table_title">Table</h4>
                        <div class="small" id="unbilled_table_subtitle">Select KOTs to generate invoice</div>
                    </div>
                    <div>
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="offcanvas"><i class="ti ti-arrow-left me-1"></i>Dashboard</button>
                    </div>
                </div>
                <div class="rms-unbilled-metrics">
                    <div class="rms-unbilled-metric">
                        <span>KOT</span>
                        <strong id="unbilled_metric_kot">0</strong>
                    </div>
                    <div class="rms-unbilled-metric">
                        <span>Items</span>
                        <strong id="unbilled_metric_items">0</strong>
                    </div>
                    <div class="rms-unbilled-metric">
                        <span>Amount</span>
                        <strong id="unbilled_metric_amount">₹0.00</strong>
                    </div>
                    <div class="rms-unbilled-metric">
                        <span>Selected</span>
                        <strong id="unbilled_metric_selected">₹0.00</strong>
                    </div>
                </div>
                <div class="card mb-0">
                    <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3" style="padding: 0px; margin-bottom: 10px;">
                        <div class="search-set">
                            <div class="search-input">
                                <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                            </div>
                        </div>
                        <input type="hidden" id="table_id" value="0"/>
                        <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                            <button class="btn btn-primary w-100" id="btn_generate_invoice">Generate Invoice</button>
                            <button class="btn btn-outline-primary w-100 mt-2" id="btn_generate_person_invoice">Person-wise Invoice</button>
                            <div class="border rounded bg-light p-2 w-100 mt-2">
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <span class="small fw-semibold">Split Selection</span>
                                    <span class="badge bg-dark" id="split_selected_summary">0 items | ₹0.00</span>
                                </div>
                                <div class="d-flex flex-wrap gap-1 mt-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary flex-fill" id="split_select_all_items"><i class="ti ti-checks me-1"></i>All Items</button>
                                    <button type="button" class="btn btn-sm btn-outline-info flex-fill" id="split_by_covers_btn"><i class="ti ti-users me-1"></i>By Covers</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" id="split_clear_items"><i class="ti ti-x me-1"></i>Clear</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body" style="padding: 0px;">
                        <div class="p-3 border-bottom">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div>
                                    <div class="fw-semibold">KOT details</div>
                                    <div class="small text-muted">Click any KOT row to view items and split quantity.</div>
                                </div>
                                <span class="badge bg-light text-dark" id="unbilled_kot_count_badge">0 KOT</span>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table datatable border" id="manage_unbilled_order_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="text-center no-sort" style="width: 36px"><input type="checkbox" id="select_all_kot_orders"></th>
                                        <th class="text-center">Sl No</th>
                                        <th>Date</th>
                                        <th>Vch Type</th>
                                        <th>Vch No</th>
                                        <th>Kitchen</th>
                                        <th class="text-end">Items</th>
                                        <th class="text-end">Amount</th>
                                        <th class="text-center no-sort">Action</th>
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
</div>
<!-- unbilled order master -->
<!-- view bill and payment receipt -->
<style>
    #view_bill_receipt_sidebar {
        width: min(600px, 100vw) !important;
    }
    #view_bill_receipt_sidebar .offcanvas-body {
        background: #f6f7fb;
    }
    .rms-checkout-header {
        position: sticky;
        top: 0;
        z-index: 5;
        background: #fff;
        border-bottom: 1px solid #e9edf5;
        padding: 16px 18px;
    }
    .rms-checkout-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }
    .rms-checkout-summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }
    .rms-summary-tile {
        border: 1px solid #edf0f5;
        border-radius: 8px;
        padding: 10px 12px;
        background: #fafbfe;
    }
    .rms-summary-tile span {
        display: block;
        color: #6c757d;
        font-size: 12px;
        line-height: 1.2;
    }
    .rms-summary-tile strong {
        display: block;
        color: #202124;
        font-size: 18px;
        line-height: 1.25;
        margin-top: 4px;
    }
    .rms-checkout-tabs {
        position: sticky;
        top: 128px;
        z-index: 4;
        background: #fff;
        border-bottom: 1px solid #e9edf5;
        padding: 0 18px;
    }
    .rms-checkout-tabs .nav-link {
        border: 0;
        border-bottom: 3px solid transparent;
        color: #5f6470;
        font-weight: 600;
        padding: 12px 10px;
    }
    .rms-checkout-tabs .nav-link.active {
        border-bottom-color: #0d6efd;
        color: #0d6efd;
        background: transparent;
    }
    .rms-checkout-content {
        padding: 16px 18px 92px;
    }
    .rms-panel {
        border: 1px solid #e9edf5;
        border-radius: 8px;
        background: #fff;
        padding: 14px;
        margin-bottom: 14px;
    }
    .rms-panel-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 12px;
    }
    .rms-panel-title h6 {
        margin: 0;
        font-weight: 700;
    }
    .rms-total-list {
        margin: 0;
    }
    .rms-total-list .rms-total-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 8px 0;
        border-bottom: 1px solid #edf0f5;
    }
    .rms-total-list .rms-total-row:last-child {
        border-bottom: 0;
    }
    .rms-total-list .rms-total-grand {
        font-size: 17px;
        font-weight: 700;
    }
    .rms-checkout-footer {
        position: sticky;
        bottom: 0;
        z-index: 5;
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        padding: 12px 18px;
        border-top: 1px solid #e9edf5;
        background: #fff;
        box-shadow: 0 -8px 22px rgba(15, 23, 42, 0.08);
    }
    .rms-checkout-footer .btn {
        width: 100%;
        min-width: 0;
        min-height: 42px;
        white-space: normal;
        line-height: 1.2;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    @media (max-width: 767px) {
        .rms-checkout-summary,
        .rms-checkout-footer {
            grid-template-columns: 1fr;
        }
        .rms-checkout-tabs {
            top: 214px;
            overflow-x: auto;
        }
        .rms-checkout-tabs .nav {
            flex-wrap: nowrap;
        }
    }
</style>
<div class="offcanvas offcanvas-end em-payrol-add rms-checkout-sidebar" tabindex="-1" id="view_bill_receipt_sidebar">
    <div class="offcanvas-body p-0">
        <div class="rms-checkout">
            <div class="rms-checkout-header">
                <div class="rms-checkout-title">
                    <div>
                        <h4 class="mb-1">Checkout</h4>
                        <div class="text-muted small">
                            Invoice <span class="fw-semibold" id="invoice_no"></span>
                            <span class="mx-1">|</span>
                            <span id="invoice_date"></span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="printCurrentBill()"><i class="ti ti-printer me-1"></i>Print</button>
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></button>
                    </div>
                </div>
                <div class="rms-checkout-summary">
                    <div class="rms-summary-tile">
                        <span>Billed Amount</span>
                        <strong id="invoice_billed_status">0.00</strong>
                    </div>
                    <div class="rms-summary-tile">
                        <span>Discount Amount</span>
                        <strong class="text-danger" id="invoice_discount_status">0.00</strong>
                    </div>
                    <div class="rms-summary-tile">
                        <span>Payable Amount</span>
                        <strong class="text-success" id="invoice_payable_status">0.00</strong>
                    </div>
                </div>
            </div>

            <div class="rms-checkout-tabs">
                <ul class="nav nav-tabs" id="bill_checkout_tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#bill_payment_tab" type="button" role="tab"><i class="ti ti-credit-card me-1"></i>Payment</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#bill_items_tab" type="button" role="tab"><i class="ti ti-receipt me-1"></i>Bill</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#bill_customer_tab" type="button" role="tab"><i class="ti ti-user me-1"></i>Customer</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#bill_adjust_tab" type="button" role="tab"><i class="ti ti-discount-2 me-1"></i>Adjustments</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#bill_feedback_tab" type="button" role="tab"><i class="ti ti-message-star me-1"></i>Feedback</button>
                    </li>
                </ul>
            </div>

            <div class="tab-content rms-checkout-content">
                <div class="tab-pane fade show active" id="bill_payment_tab" role="tabpanel">
                    <div class="rms-panel border-primary mb-3">
                        <div class="rms-panel-title mb-2">
                            <h6 class="text-primary"><i class="fas fa-bolt text-warning me-1"></i> Quick Details</h6>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6 mb-1">
                                <label class="form-label small text-muted fw-bold mb-1">Phone No</label>
                                <div class="input-group">
                                    <input type="text" class="form-control border-primary" id="customer_phone_input" placeholder="Phone number">
                                    <button class="btn btn-outline-primary" type="button" id="load_customer_history_btn"><i class="fas fa-search"></i></button>
                                </div>
                            </div>
                            <div class="col-md-6 mb-1">
                                <label class="form-label small text-muted fw-bold mb-1">Customer Name</label>
                                <input type="text" class="form-control border-primary" id="customer_name_input" placeholder="Customer name">
                            </div>

                            <div class="col-md-6 mb-1">
                                <label class="form-label small text-muted fw-bold mb-1">Discount %</label>
                                <input type="number" class="form-control border-primary" id="discount_percent" value="0">
                            </div>
                            <div class="col-md-6 mb-1">
                                <label class="form-label small text-muted fw-bold mb-1">Discount Amount</label>
                                <input type="number" class="form-control border-primary" id="discount_amount" value="0">
                            </div>
                        </div>
                    </div>
                    <div class="rms-panel">
                        <div class="rms-panel-title">
                            <h6>Collect Payment</h6>
                            <span class="badge bg-light text-dark">Payment</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mb-3" id="payment_quick_actions">
                            <button type="button" class="btn btn-sm btn-primary" data-payment-action="cash_full">Full Cash</button>
                            <button type="button" class="btn btn-sm btn-outline-info" data-payment-action="bank_full">Full Bank / Card / UPI</button>
                            <button type="button" class="btn btn-sm btn-outline-success" data-payment-action="gift_full">Full Wallet</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-payment-action="split_equal">Split 50/50</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-payment-action="clear">Clear</button>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Cash</label>
                                <input type="number" class="form-control" id="receipt_cash_input" value="0.00">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Bank / Card / UPI</label>
                                <input type="number" class="form-control" id="receipt_bank_input" value="0.00">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Wallet / Gift Card</label>
                                <input type="number" class="form-control" id="receipt_gift_card_input" value="0.00">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Wallet / Gift Code</label>
                                <input type="text" class="form-control" id="gift_card_code_input" placeholder="Optional">
                            </div>
                        </div>
                        <div class="row g-2 mt-1">
                            <div class="col-md-4">
                                <div class="rms-summary-tile">
                                    <span>Total Paid</span>
                                    <strong id="receipt_total_display">0.00</strong>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="rms-summary-tile">
                                    <span>Due</span>
                                    <strong class="text-danger" id="receipt_due_display">0.00</strong>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="rms-summary-tile">
                                    <span>Change</span>
                                    <strong class="text-success" id="receipt_change_display">0.00</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="rms-panel" id="online_payment_context_box" style="display:none;">
                        <div class="rms-panel-title">
                            <h6>Online Order</h6>
                        </div>
                        <div class="rms-total-list small">
                            <div class="rms-total-row"><span>Online Source</span><strong id="bill_online_source">-</strong></div>
                            <div class="rms-total-row"><span>Order Ref</span><strong id="bill_online_ref">-</strong></div>
                            <div class="rms-total-row"><span>Payment</span><strong id="bill_online_payment">-</strong></div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="bill_items_tab" role="tabpanel">
                    <div class="rms-panel border-primary mb-3">
                        <div class="rms-panel-title mb-2">
                            <h6 class="text-primary"><i class="ti ti-tags text-indigo me-1"></i> Pricing Scheme</h6>
                            <span class="badge bg-light text-muted fw-normal" id="scheme_auto_tag_items">Manual / Custom</span>
                        </div>
                        <div class="row g-2 align-items-center">
                            <div class="col-md-7">
                                <select class="form-select border-primary fw-semibold" id="checkout_pricing_scheme_id_items">
                                    <option value="0">-- Standard / Custom Discount --</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <button type="button" class="btn btn-primary w-100 fw-semibold" id="apply_pricing_scheme_btn">
                                    <i class="ti ti-check me-1"></i> Apply Scheme
                                </button>
                            </div>
                            <div class="col-12">
                                <div id="checkout_scheme_info_badge_items" class="mt-1.5 p-2 rounded-3 bg-indigo-subtle text-indigo border border-indigo-subtle small d-none">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <strong id="checkout_scheme_badge_title_items">Scheme Active</strong>
                                        <span class="badge bg-indigo text-white px-2 py-0.5" id="checkout_scheme_badge_code_items">SCH-CODE</span>
                                    </div>
                                    <div id="checkout_scheme_info_text_items" class="text-secondary small">Discount calculated per item matrix.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="rms-panel">
                        <div class="rms-panel-title">
                            <h6>Billed Items</h6>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle border" id="billed_items_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="text-center">Sl No</th>
                                        <th>Item Name</th>
                                        <th>Qnty</th>
                                        <th class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- jQuery will inject items here -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="rms-panel">
                        <div class="rms-panel-title">
                            <h6>Total Summary</h6>
                        </div>
                        <div class="rms-total-list">
                            <div class="rms-total-row"><span>Subtotal</span><strong id="bill_subtotal">0.00</strong></div>
                            <div class="rms-total-row"><span>Total Tax</span><strong id="bill_tax">0.00</strong></div>
                            <div class="rms-total-row rms-total-grand"><span>Grand Total</span><strong id="bill_grand_total">0.00</strong></div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="bill_customer_tab" role="tabpanel">
                    <div class="alert alert-info py-2 px-3 mb-3 small border-0 bg-light text-muted">
                        <i class="fas fa-info-circle me-1 text-primary"></i> Customer Name and Phone Number have been moved to the <b>Payment</b> tab for quicker checkout.
                    </div>
                    <div class="rms-panel d-none" id="customer_history_box">
                        <div class="rms-panel-title">
                            <h6>Customer History</h6>
                            <span class="badge bg-primary" id="customer_history_visits">0 visits</span>
                        </div>
                        <div class="row g-2 small mb-2">
                            <div class="col-6">
                                <span class="text-muted">Name</span>
                                <div class="fw-semibold" id="customer_history_name">-</div>
                            </div>
                            <div class="col-6">
                                <span class="text-muted">Total Spend</span>
                                <div class="fw-semibold" id="customer_history_spend">0.00</div>
                            </div>
                            <div class="col-6">
                                <span class="text-muted">Avg Bill</span>
                                <div class="fw-semibold" id="customer_history_avg">0.00</div>
                            </div>
                            <div class="col-6">
                                <span class="text-muted">Last Visit</span>
                                <div class="fw-semibold" id="customer_history_last">-</div>
                            </div>
                            <div class="col-6">
                                <span class="text-muted">Loyalty Points</span>
                                <div class="fw-semibold" id="customer_history_loyalty_points">0</div>
                            </div>
                            <div class="col-6">
                                <span class="text-muted">Loyalty Tier</span>
                                <div class="fw-semibold" id="customer_history_loyalty_tier">-</div>
                            </div>
                        </div>
                        <div class="small fw-semibold mb-1">Favorite Items</div>
                        <div class="small mb-2" id="customer_history_items">No item history.</div>
                        <div class="small fw-semibold mb-1">Recent Bills</div>
                        <div class="small mb-2" id="customer_history_invoices">No previous bills.</div>
                        <div class="small fw-semibold mb-1">Feedback</div>
                        <div class="small" id="customer_history_feedback">No feedback yet.</div>
                    </div>
                </div>

                <div class="tab-pane fade" id="bill_adjust_tab" role="tabpanel">
                    <div class="alert alert-info py-2 px-3 mb-3 small border-0 bg-light text-muted">
                        <i class="fas fa-info-circle me-1 text-primary"></i> Discount % and Amount have been moved to the <b>Payment</b> tab for quicker checkout.
                    </div>
                    <div class="rms-panel">
                        <div class="rms-panel-title">
                            <h6>Coupon</h6>
                            <span class="badge bg-success d-none" id="coupon_applied_badge">Applied</span>
                        </div>
                        <div class="input-group mb-2">
                            <input type="text" class="form-control text-uppercase" id="coupon_code_input" placeholder="Coupon code">
                            <button class="btn btn-outline-primary" type="button" id="apply_coupon_btn">Apply</button>
                            <button class="btn btn-outline-danger" type="button" id="remove_coupon_btn">Remove</button>
                        </div>
                        <div class="rms-total-list small">
                            <div class="rms-total-row"><span>Coupon Discount</span><strong class="text-danger" id="coupon_discount_display">0.00</strong></div>
                            <div class="small text-muted pt-2" id="coupon_status_text">No coupon applied.</div>
                        </div>
                    </div>
                    <div class="rms-panel">
                        <div class="rms-panel-title">
                            <h6>Tip / Service Charge</h6>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Service Charge %</label>
                                <input type="number" class="form-control" id="service_charge_percent" value="0">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Service Charge Amount</label>
                                <input type="number" class="form-control" id="service_charge_amount" value="0.00">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Tip Amount</label>
                                <input type="number" class="form-control" id="tip_amount_input" value="0.00">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Tip Mode</label>
                                <select class="form-select" id="tip_payment_mode">
                                    <option value="CASH">Cash</option>
                                    <option value="BANK">Bank / Card</option>
                                    <option value="UPI">UPI</option>
                                    <option value="WALLET">Wallet</option>
                                    <option value="OTHER">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="bill_feedback_tab" role="tabpanel">
                    <div class="rms-panel">
                        <div class="rms-panel-title">
                            <h6>Customer Feedback</h6>
                            <span class="badge bg-success d-none" id="feedback_saved_badge">Saved</span>
                        </div>
                        <input type="hidden" id="feedback_id" value="">
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Overall Rating</label>
                                <select class="form-select" id="feedback_rating">
                                    <option value="0">Select</option>
                                    <option value="5">5 - Excellent</option>
                                    <option value="4">4 - Good</option>
                                    <option value="3">3 - Average</option>
                                    <option value="2">2 - Poor</option>
                                    <option value="1">1 - Bad</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Type</label>
                                <select class="form-select" id="feedback_type">
                                    <option value="GENERAL">General</option>
                                    <option value="COMPLIMENT">Compliment</option>
                                    <option value="COMPLAINT">Complaint</option>
                                    <option value="SUGGESTION">Suggestion</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Food</label>
                                <input type="number" min="0" max="5" class="form-control" id="feedback_food_rating" value="0">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Service</label>
                                <input type="number" min="0" max="5" class="form-control" id="feedback_service_rating" value="0">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Ambience</label>
                                <input type="number" min="0" max="5" class="form-control" id="feedback_ambience_rating" value="0">
                            </div>
                            <div class="col-12 mb-2">
                                <label class="form-label">Comment</label>
                                <textarea class="form-control" id="feedback_note" rows="3" placeholder="Optional customer note"></textarea>
                            </div>
                            <div class="col-md-7 mb-2">
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" value="1" id="feedback_follow_up_required">
                                    <label class="form-check-label" for="feedback_follow_up_required">Follow-up required</label>
                                </div>
                            </div>
                            <div class="col-md-5 mb-2">
                                <select class="form-select" id="feedback_follow_up_status">
                                    <option value="OPEN">Open</option>
                                    <option value="CONTACTED">Contacted</option>
                                    <option value="CLOSED">Closed</option>
                                </select>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-primary w-100" id="save_feedback_btn">Save Feedback</button>
                    </div>
                </div>
            </div>
            <div class="rms-checkout-footer">
                <button class="btn btn-outline-warning" id="refund_bill_btn"><i class="ti ti-receipt-refund me-1"></i>Refund / Return</button>
                <button class="btn btn-outline-danger" id="void_bill_btn"><i class="ti ti-ban me-1"></i>Void Bill</button>
                <button class="btn btn-outline-secondary" id="print_bill_sidebar_btn" onclick="printCurrentBill()"><i class="ti ti-printer me-1"></i>Print</button>
                <button class="btn btn-primary" id="submit_bill_receipt"><i class="ti ti-check me-1"></i>Submit Bill & Payment</button>
            </div>
        </div>
    </div>
</div>
<!-- view bill and payment receipt -->
<?php require view_path . "/main/rms_order/enter/rms_management_sidebars.php"; ?>
<?php require view_path . "/main/rms_order/enter/rms_settings_sidebar.php"; ?>

<!-- Online Orders -->
<div class="offcanvas offcanvas-end em-payrol-add rms-online-offcanvas" tabindex="-1" id="online_order_sidebar" aria-labelledby="online_order_title">
    <header class="rms-online-header">
        <div class="rms-online-heading">
            <h4 id="online_order_title">Online / Delivery Orders</h4>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="offcanvas"><i class="ti ti-arrow-left me-1" aria-hidden="true"></i>Dashboard</button>
        </div>
        <div class="rms-online-toolbar">
            <div class="rms-online-date">
                <label for="online_order_date">Order date</label>
                <input type="date" class="form-control form-control-sm" id="online_order_date" value="<?= date("Y-m-d") ?>"/>
            </div>
            <button type="button" class="btn btn-sm btn-primary" id="online_order_refresh_btn"><i class="ti ti-refresh me-1" aria-hidden="true"></i>Refresh</button>
            <span class="rms-online-refresh-status" id="qr_auto_refresh_label">QR refresh in 20s</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="qr_auto_refresh_toggle_btn" title="Pause QR auto-refresh"><i class="ti ti-player-pause me-1" aria-hidden="true"></i>Pause</button>
        </div>
    </header>
    <div class="offcanvas-body">

        <div class="rms-online-metrics">
            <div class="rms-online-metric"><span>Pending QR</span><strong id="online_metric_pending_qr">0</strong></div>
            <div class="rms-online-metric"><span>Late QR</span><strong id="online_metric_late_qr">0</strong></div>
            <div class="rms-online-metric"><span>Preparing</span><strong id="online_metric_preparing">0</strong></div>
            <div class="rms-online-metric"><span>Ready</span><strong id="online_metric_ready">0</strong></div>
            <div class="rms-online-metric"><span>Dispatched</span><strong id="online_metric_dispatched">0</strong></div>
            <div class="rms-online-metric"><span>Order total</span><strong id="online_metric_today_total">Rs. 0.00</strong></div>
        </div>

        <div class="rms-online-card">
            <ul class="nav nav-tabs rms-online-tabs" id="online_order_tabs" role="tablist" aria-label="Order desk">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="qr_requests_tab_btn" data-bs-toggle="tab" data-bs-target="#qr_requests_tab" type="button" role="tab" aria-controls="qr_requests_tab" aria-selected="true">QR Requests <span class="badge bg-primary ms-1" id="public_order_pending_count">0 Pending</span></button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="online_orders_tab_btn" data-bs-toggle="tab" data-bs-target="#online_orders_tab" type="button" role="tab" aria-controls="online_orders_tab" aria-selected="false">Online Orders</button>
                </li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="qr_requests_tab" role="tabpanel" aria-labelledby="qr_requests_tab_btn">
                    <div class="rms-online-panel">
                        <div class="rms-online-filters">
                            <div>
                                <label class="form-label" for="qr_request_search">Search QR requests</label>
                                <input type="search" class="form-control form-control-sm" id="qr_request_search" placeholder="Token, table, customer or item">
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary d-md-none rms-online-filter-toggle" aria-expanded="false" aria-controls="qr_request_filters"><i class="ti ti-filter me-1" aria-hidden="true"></i>Filters</button>
                            <div class="rms-online-filter-options" id="qr_request_filters">
                                <div>
                                    <label class="form-label" for="qr_request_status_filter">Status</label>
                                    <select class="form-select form-select-sm" id="qr_request_status_filter">
                                        <option value="ALL">All statuses</option>
                                        <option value="PENDING">Pending</option>
                                        <option value="APPROVED">Done</option>
                                        <option value="REJECTED">Rejected</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label" for="qr_request_type_filter">Type</label>
                                    <select class="form-select form-select-sm" id="qr_request_type_filter">
                                        <option value="ALL">All Types</option>
                                        <option value="ORDER">Order</option>
                                        <option value="CALL_WAITER">Call Waiter</option>
                                        <option value="BILL_REQUEST">Bill Request</option>
                                        <option value="FEEDBACK">Feedback</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label" for="qr_request_urgency_filter">Urgency</label>
                                    <select class="form-select form-select-sm" id="qr_request_urgency_filter">
                                        <option value="ALL">All Requests</option>
                                        <option value="LATE">Late Only</option>
                                    </select>
                                </div>
                                <div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary w-100" id="qr_request_filter_reset_btn"><i class="ti ti-filter-off me-1" aria-hidden="true"></i>Reset filters</button>
                                </div>
                            </div>
                        </div>
                        <div class="rms-online-shortcuts" id="qr_request_summary_badges" role="group" aria-label="QR request shortcuts">
                            <button type="button" class="btn btn-sm btn-outline-warning text-dark" data-qr-summary="PENDING">Pending <strong id="qr_count_pending">0</strong></button>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-qr-summary="LATE">Late <strong id="qr_count_late">0</strong></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-qr-summary="ORDER">Orders <strong id="qr_count_order">0</strong></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-qr-summary="CALL_WAITER">Waiter <strong id="qr_count_waiter">0</strong></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-qr-summary="BILL_REQUEST">Bill <strong id="qr_count_bill">0</strong></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-qr-summary="FEEDBACK">Feedback <strong id="qr_count_feedback">0</strong></button>
                            <button type="button" class="btn btn-sm btn-outline-primary rms-online-export" id="qr_request_export_btn"><i class="ti ti-download me-1" aria-hidden="true"></i>Export CSV</button>
                        </div>
                        <div class="table-responsive rms-online-results">
                            <table class="table table-sm mb-0" id="public_order_request_table" role="table" aria-label="QR customer requests">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Request</th>
                                        <th>Table</th>
                                        <th>Customer</th>
                                        <th>Items</th>
                                        <th class="text-end">Amount</th>
                                        <th>Status</th>
                                        <th class="text-center no-sort">Action</th>
                                    </tr>
                                </thead>
                                <tbody><tr><td colspan="7" class="text-center rms-online-empty">Loading QR requests…</td></tr></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="online_orders_tab" role="tabpanel" aria-labelledby="online_orders_tab_btn">
                    <div class="rms-online-panel">
                        <div class="rms-online-shortcuts" id="online_status_filters" role="group" aria-label="Fulfillment status">
                            <button type="button" class="btn btn-sm btn-outline-dark rms-outline-button active" data-status="ALL" aria-pressed="true">All <span class="badge bg-light text-dark ms-1" id="online_count_all">0</span></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rms-outline-button" data-status="ACCEPTED" aria-pressed="false">Accepted <span class="badge bg-secondary ms-1" id="online_count_accepted">0</span></button>
                            <button type="button" class="btn btn-sm btn-outline-warning rms-outline-button" data-status="PREPARING" aria-pressed="false">Preparing <span class="badge bg-warning ms-1" id="online_count_preparing">0</span></button>
                            <button type="button" class="btn btn-sm btn-outline-info rms-outline-button" data-status="READY" aria-pressed="false">Ready <span class="badge bg-info ms-1" id="online_count_ready">0</span></button>
                            <button type="button" class="btn btn-sm btn-outline-primary rms-outline-button" data-status="DISPATCHED" aria-pressed="false">Dispatched <span class="badge bg-primary ms-1" id="online_count_dispatched">0</span></button>
                            <button type="button" class="btn btn-sm btn-outline-success rms-outline-button" data-status="DELIVERED" aria-pressed="false">Delivered <span class="badge bg-success ms-1" id="online_count_delivered">0</span></button>
                        </div>
                        <div class="rms-online-filters">
                            <div>
                                <label class="form-label" for="online_order_search">Search online orders</label>
                                <input type="search" class="form-control form-control-sm" id="online_order_search" placeholder="KOT, customer, phone or reference">
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary d-md-none rms-online-filter-toggle" aria-expanded="false" aria-controls="online_order_filters"><i class="ti ti-filter me-1" aria-hidden="true"></i>Filters</button>
                            <div class="rms-online-filter-options" id="online_order_filters">
                                <div>
                                    <label class="form-label" for="online_mode_filter">Mode</label>
                                    <select class="form-select form-select-sm" id="online_mode_filter">
                                        <option value="ALL">All Modes</option>
                                        <option value="DELIVERY">Delivery</option>
                                        <option value="TAKEAWAY">Takeaway</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label" for="online_source_filter">Source</label>
                                    <select class="form-select form-select-sm" id="online_source_filter">
                                        <option value="ALL">All Sources</option>
                                        <option value="Direct">Direct</option>
                                        <option value="Phone">Phone</option>
                                        <option value="Website">Website</option>
                                        <option value="Swiggy">Swiggy</option>
                                        <option value="Zomato">Zomato</option>
                                        <option value="WhatsApp">WhatsApp</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label" for="online_payment_filter">Payment</label>
                                    <select class="form-select form-select-sm" id="online_payment_filter">
                                        <option value="ALL">All Payments</option>
                                        <option value="PAID">Paid</option>
                                        <option value="COD">COD</option>
                                        <option value="UNPAID">Unpaid</option>
                                        <option value="PARTIAL">Partial</option>
                                    </select>
                                </div>
                                <div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary w-100" id="online_filter_reset_btn"><i class="ti ti-filter-off me-1" aria-hidden="true"></i>Reset filters</button>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive rms-online-results">
                            <table class="table table-sm mb-0" id="online_order_datatable" role="table" aria-label="Online orders">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="text-center">Sl No</th>
                                        <th>Time</th>
                                        <th>KOT</th>
                                        <th>Mode</th>
                                        <th>Customer</th>
                                        <th>Items</th>
                                        <th class="text-end">Amount</th>
                                        <th>Kitchen</th>
                                        <th>Fulfillment</th>
                                        <th>Rider</th>
                                        <th class="text-center no-sort">Action</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="/assets/js/jquery-3.7.1.min.js"></script>
<!-- Feather Icon JS -->
<script src="/assets/js/feather.min.js"></script>
<!-- Slimscroll JS -->
<script src="/assets/js/jquery.slimscroll.min.js"></script>
<!-- Bootstrap Core JS -->
<script src="/assets/js/bootstrap.bundle.min.js"></script>
<!-- Chart JS -->
<script src="/assets/plugins/apexchart/apexcharts.min.js"></script>
<script src="/assets/plugins/apexchart/chart-data.js"></script>
<!-- Datatable JS -->
<script src="/assets/js/jquery.dataTables.min.js"></script>
<script src="/assets/js/dataTables.bootstrap5.min.js"></script>
<!-- Daterangepikcer JS -->
<script src="/assets/js/moment.min.js"></script>
<script src="/assets/plugins/daterangepicker/daterangepicker.js"></script>
<!-- Owl JS -->
<script src="/assets/plugins/owlcarousel/owl.carousel.min.js"></script>
<!-- Sweetalert 2 -->
<script src="/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="/assets/plugins/sweetalert/sweetalerts.min.js"></script>
<!-- Select2 JS -->
<script src="/assets/plugins/select2/js/select2.min.js"></script>
<!-- Sticky-sidebar -->
<script src="/assets/plugins/theia-sticky-sidebar/ResizeSensor.js"></script>
<script src="/assets/plugins/theia-sticky-sidebar/theia-sticky-sidebar.js"></script>
<!-- Color Picker JS -->
<script src="/assets/plugins/@simonwep/pickr/pickr.es5.min.js"></script>
<!-- Custom JS -->
<script src="/assets/js/toastr.min.js"></script>
<script src="/assets/js/theme-colorpicker.js"></script>
<script src="/assets/js/calculator.js"></script>
<script src="/assets/js/selectize.min.js"></script>
<script src="/assets/js/script.js"></script>
<!-- Native Thermal Printer Engine (Zero 3rd-Party Apps: WebUSB, WebBluetooth, WebSerial Direct) -->
<script src="/assets/js/printer/EscPosBuilder.js?v=3.6"></script>
<script src="/assets/js/printer/drivers/WebUsbDriver.js?v=3.2"></script>
<script src="/assets/js/printer/drivers/WebBluetoothDriver.js?v=3.2"></script>
<script src="/assets/js/printer/drivers/WebSerialDriver.js?v=3.4"></script>
<script src="/assets/js/printer/drivers/NetworkSocketDriver.js?v=3.2"></script>
<script src="/assets/js/printer/drivers/LocalAgentDriver.js?v=3.5"></script>
<script src="/assets/js/printer/NativePrinter.js?v=3.9"></script>
<script src="/assets/js/rms-management.js?v=3"></script>
<script src="/assets/js/rms-settings.js?v=2"></script>
<script src="/assets/js/rms-tax.js?v=2"></script>
<script src="/assets/js/rms-order-time.js"></script>

<script>
    <?php
    $rmsComData = Session::getCompany();
    $rmsComData = is_array($rmsComData) ? $rmsComData : [];
    $rmsComName = isset($rmsComData['COMPANY_NAME']) ? $rmsComData['COMPANY_NAME'] : Session::getCompanyName();
    $rmsComAddr = isset($rmsComData['ADDRESS']) ? $rmsComData['ADDRESS'] : (method_exists('Session', 'getCompanyAddress') ? Session::getCompanyAddress() : '');
    $rmsComPhone = isset($rmsComData['PHONE']) ? $rmsComData['PHONE'] : (isset($rmsComData['MOBILE']) ? $rmsComData['MOBILE'] : (method_exists('Session', 'getCompanyPhone') ? Session::getCompanyPhone() : ''));
    $rmsComGst = isset($rmsComData['GSTIN']) ? $rmsComData['GSTIN'] : (isset($rmsComData['GST_NO']) ? $rmsComData['GST_NO'] : (method_exists('Session', 'getCompanyGstNo') ? Session::getCompanyGstNo() : ''));
    $rmsComUpi = (class_exists('invoice_settings') && defined('invoice_settings::UPI_ID')) ? invoice_settings::getSetting(invoice_settings::UPI_ID) : '';
    ?>
    window.RMS_COMPANY_DATA = {
        COMPANY_NAME: <?= json_encode($rmsComName ?: 'BHARAT RESTAURANT') ?>,
        ADDRESS: <?= json_encode($rmsComAddr) ?>,
        PHONE: <?= json_encode($rmsComPhone) ?>,
        GSTIN: <?= json_encode($rmsComGst) ?>,
        UPI_ID: <?= json_encode($rmsComUpi) ?>
    };
                    const rmsTimeZone = <?= json_encode(date_default_timezone_get()) ?>;
                    let table_sections = <?= json_encode($table_sections) ?>;
                    let productMaster = <?= json_encode($products) ?>;
                    let tableMaster = [];
                    let recipeMappings = [];
                    let recipeSearch = "";
                    let recipeRawRows = [];
                    let recipeStockMovements = [];
                    let recipeProfitRows = [];
                    let recipeProfitSearch = "";
                    let recipeProfitRisk = "ALL";
                    let rmsWastageRows = [];
                    let purchaseReorderRows = [];
                    let purchaseReorderSearch = "";
                    let purchaseReorderStatus = "ALL";
                    let rmsSettings = {};
                    let onlineOrders = [];
                    let publicOrderRequests = [];
                    let publicOrderSeenPendingIds = {};
                    let publicOrderAlertReady = false;
                    let publicOrderPollBusy = false;
                    let publicOrderAutoRefreshPaused = false;
                    let publicOrderAutoRefreshSeconds = 20;
                    let publicOrderAutoRefreshRemaining = 20;
                    let publicOrderSoundContext = null;
                    let publicOrderStatusFilter = "ALL";
                    let publicOrderTypeFilter = "ALL";
                    let publicOrderUrgencyFilter = "ALL";
                    let publicOrderSearchText = "";
                    let onlineStatusFilter = "ALL";
                    let onlineModeFilter = "ALL";
                    let onlineSourceFilter = "ALL";
                    let onlinePaymentFilter = "ALL";
                    let onlineSearchText = "";
                    let unbilled_list = [];
                    let currentBillMaster = null;
                    let pricingPreviewTotals = null;
                    let dashboardActionBusy = false;
                    let dashboardStatusFilter = "ALL";
                    let dashboardSearchText = "";
                    let dashboardDeepLinkHandled = false;
                    let tablePollBusy = false;
                    let tableAutoRefreshSeconds = 30;
                    let tableAutoRefreshRemaining = 30;
                    let customerHistoryTimer = null;

                    $(document).ready(() => {
                        document.addEventListener('focusin', (e) => {
                            if (e.target.closest('.swal2-container') !== null) {
                                e.stopImmediatePropagation();
                            }
                        });
                        setInterval(updateClock, 1000);
                        load_table_master();
                        load_dashboard_report_widgets();
                        load_public_order_requests();
                        setInterval(tickPublicOrderAutoRefresh, 1000);
                        updateTableAutoRefreshLabel();
                        setInterval(tickTableAutoRefresh, 1000);
                        RmsManagement.init({headers: rmsHeaders, onTablesSaved: () => load_table_master(true)});
                        RmsSettings.init({
                            headers: rmsHeaders,
                            onChange: settings => { rmsSettings = settings; },
                            onSave: populateOrdersTable
                        });
                        $(document).on("click", "#online_order_btn", () => {
                            openPublicOrderSidebar();
                        });
                        <?php if (!empty($data["openMobileOnlineOrders"])) { ?>
                        $("#online_order_sidebar").on("hidden.bs.offcanvas", () => {
                            window.location.replace("/order/dashboard");
                        });
                        <?php } ?>
                        $(document).on("click", "#online_order_refresh_btn", () => {
                            load_online_orders();
                            load_public_order_requests();
                        });
                        $(document).on("shown.bs.tab", "#online_orders_tab_btn", () => {
                            if ($.fn.DataTable.isDataTable("#online_order_datatable")) {
                                $("#online_order_datatable").DataTable().columns.adjust();
                            }
                        });
                        $(".rms-online-filter-toggle").on("click", function () {
                            const filters = $(document.getElementById(this.getAttribute("aria-controls")));
                            $(this).attr("aria-expanded", String(filters.toggleClass("show").hasClass("show")));
                        });
                        $(document).on("change", "#online_order_date", () => {
                            load_online_orders();
                            load_public_order_requests();
                        });
                        $(document).on("change", "#qr_request_status_filter", function () {
                            publicOrderStatusFilter = $(this).val() || "ALL";
                            render_public_order_requests();
                        });
                        $(document).on("change", "#qr_request_type_filter", function () {
                            publicOrderTypeFilter = $(this).val() || "ALL";
                            render_public_order_requests();
                        });
                        $(document).on("change", "#qr_request_urgency_filter", function () {
                            publicOrderUrgencyFilter = $(this).val() || "ALL";
                            render_public_order_requests();
                        });
                        $(document).on("input", "#qr_request_search", function () {
                            publicOrderSearchText = normalizeOnlineSearch($(this).val());
                            render_public_order_requests();
                        });
                        $(document).on("keydown", "#qr_request_search", function (e) {
                            if (e.key === "Escape") {
                                $(this).val("");
                                publicOrderSearchText = "";
                                render_public_order_requests();
                            }
                        });
                        $(document).on("click", "#qr_request_summary_badges [data-qr-summary]", function () {
                            applyQrSummaryFilter($(this).data("qr-summary"));
                        });
                        $(document).on("click", "#qr_request_export_btn", exportPublicOrderRequestsCsv);
                        $(document).on("click", "#qr_auto_refresh_toggle_btn", togglePublicOrderAutoRefresh);
                        $(document).on("click", "#qr_request_filter_reset_btn", function () {
                            publicOrderStatusFilter = "ALL";
                            publicOrderTypeFilter = "ALL";
                            publicOrderUrgencyFilter = "ALL";
                            publicOrderSearchText = "";
                            $("#qr_request_status_filter,#qr_request_type_filter,#qr_request_urgency_filter").val("ALL");
                            $("#qr_request_search").val("");
                            render_public_order_requests();
                        });
                        $(document).on("click", "#online_status_filters button", function () {
                            onlineStatusFilter = $(this).data("status") || "ALL";
                            setOnlineStatusFilterActive();
                            render_online_orders();
                        });
                        $(document).on("change", "#online_mode_filter", function () {
                            onlineModeFilter = $(this).val() || "ALL";
                            render_online_orders();
                        });
                        $(document).on("change", "#online_source_filter", function () {
                            onlineSourceFilter = $(this).val() || "ALL";
                            render_online_orders();
                        });
                        $(document).on("change", "#online_payment_filter", function () {
                            onlinePaymentFilter = $(this).val() || "ALL";
                            render_online_orders();
                        });
                        $(document).on("input", "#online_order_search", function () {
                            onlineSearchText = normalizeOnlineSearch($(this).val());
                            render_online_orders();
                        });
                        $(document).on("keydown", "#online_order_search", function (e) {
                            if (e.key === "Escape") {
                                $(this).val("");
                                onlineSearchText = "";
                                render_online_orders();
                            }
                        });
                        $(document).on("click", "#online_filter_reset_btn", function () {
                            onlineStatusFilter = "ALL";
                            onlineModeFilter = "ALL";
                            onlineSourceFilter = "ALL";
                            onlinePaymentFilter = "ALL";
                            onlineSearchText = "";
                            $("#online_mode_filter").val("ALL");
                            $("#online_source_filter").val("ALL");
                            $("#online_payment_filter").val("ALL");
                            $("#online_order_search").val("");
                            setOnlineStatusFilterActive();
                            render_online_orders();
                        });
                        kot_orders_convert_sale();
                        person_wise_invoice();
                        split_bill_quick_actions();
                        submit_bill_receipt();
                        void_bill();
                        refund_bill();
                        $(document).on("click", "#load_customer_history_btn", () => load_customer_history(false));
                        $(document).on("input", "#customer_phone_input", () => {
                            clearTimeout(customerHistoryTimer);
                            customerHistoryTimer = setTimeout(() => load_customer_history(true), 600);
                        });
                        $(document).on("click", "#save_feedback_btn", () => save_customer_feedback(false));
                        $(document).on("input change", "#feedback_rating, #feedback_food_rating, #feedback_service_rating, #feedback_ambience_rating, #feedback_type, #feedback_note, #feedback_follow_up_required, #feedback_follow_up_status", () => {
                            $("#feedback_saved_badge").addClass("d-none");
                        });
                        $(document).on("input", "#dashboard_table_search", function () {
                            dashboardSearchText = normalizeDashboardSearch($(this).val());
                            all_table_tab_setup();
                        });
                        $(document).on("keydown", "#dashboard_table_search", function (e) {
                            if (e.key === "Escape") {
                                $(this).val("");
                                dashboardSearchText = "";
                                all_table_tab_setup();
                            }
                        });
                        $(document).on("click", "#dashboard_status_filters button", function () {
                            dashboardStatusFilter = $(this).data("status") || "ALL";
                            setDashboardStatusFilterActive();
                            all_table_tab_setup();
                        });
                        $(document).on("change", "#select_all_kot_orders", function () {
                            $(".kot-order-select").prop("checked", $(this).prop("checked"));
                        });
                        $(document).on("change", ".kot-order-select", function () {
                            const total = $(".kot-order-select").length;
                            const checked = $(".kot-order-select:checked").length;
                            $("#select_all_kot_orders").prop("checked", total > 0 && total === checked);
                        });
                        $(document).on("click", "#reset_dashboard_table_filters", function () {
                            dashboardStatusFilter = "ALL";
                            dashboardSearchText = "";
                            $("#dashboard_table_search").val("");
                            setDashboardStatusFilterActive();
                            activateDashboardSectionTab("all");
                            all_table_tab_setup();
                        });
                        $(document).on("click", "#dashboard_table_refresh_btn", function () {
                            load_table_master(true);
                            load_dashboard_report_widgets();
                        });
                        $(document).on("click", "#dashboard_report_refresh_btn", load_dashboard_report_widgets);

                        const getTradeDiscountedSubtotal = () => {
                            const subtotal = parseFloat($("#bill_subtotal").text()) || 0;
                            if (subtotal > 0)
                                return subtotal;
                            return getBilledAmount();
                        };

                        const getCashDiscountBaseAmount = () => {
                            const calcMode = (rmsSettings && rmsSettings.CASH_DISCOUNT_CALCULATION_MODE ? rmsSettings.CASH_DISCOUNT_CALCULATION_MODE : "AFTER_TAX").toString().toUpperCase();
                            if (calcMode === "BEFORE_TAX") {
                                return getTradeDiscountedSubtotal();
                            } else {
                                const subtotal = parseFloat($("#bill_subtotal").text()) || 0;
                                const tax = parseFloat($("#bill_tax").text()) || 0;
                                if (subtotal > 0)
                                    return subtotal + tax;
                                return getBilledAmount();
                            }
                        };

                        // When discount % changes → recalc cash discount & grand total on trade-discounted subtotal or total after tax
                        $(document).off("input change", "#discount_percent").on("input change", "#discount_percent", function () {
                            const percent = parseFloat($(this).val()) || 0;
                            const baseAmount = getCashDiscountBaseAmount();
                            const discountAmount = (baseAmount * percent) / 100;
                            $("#discount_amount").val(discountAmount.toFixed(2));
                            recalculatePaymentSummary();
                        });

                        // When discount amount is changed manually → update % and grand total on trade-discounted subtotal or total after tax
                        $(document).off("input change", "#discount_amount").on("input change", "#discount_amount", function () {
                            const amount = parseFloat($(this).val()) || 0;
                            const baseAmount = getCashDiscountBaseAmount();
                            const percent = baseAmount > 0 ? ((amount / baseAmount) * 100) : 0;
                            $("#discount_percent").val(percent.toFixed(2));
                            recalculatePaymentSummary();
                        });

// When cash or bank changes → update total paid
                        $(document).on("input", "#service_charge_percent", function () {
                            const percent = parseFloat($(this).val()) || 0;
                            const billTotal = currentPaymentGrandTotal();
                            $("#service_charge_amount").val(((billTotal * percent) / 100).toFixed(2));
                            updateReceiptSummary();
                        });

                        $(document).on("input", "#service_charge_amount", function () {
                            const amount = parseFloat($(this).val()) || 0;
                            const billTotal = currentPaymentGrandTotal();
                            const percent = billTotal > 0 ? (amount / billTotal) * 100 : 0;
                            $("#service_charge_percent").val(percent.toFixed(2));
                            updateReceiptSummary();
                        });

                        $(document).on("input", "#receipt_cash_input, #receipt_bank_input, #receipt_gift_card_input, #tip_amount_input, #tip_payment_mode", function () {
                            updateReceiptSummary();
                        });
                        $(document).on("click", "#apply_coupon_btn", apply_rms_coupon);
                        $(document).on("click", "#remove_coupon_btn", remove_rms_coupon);
                        $(document).on("click", "#payment_quick_actions button", function () {
                            applyPaymentQuickAction($(this).data("payment-action"));
                        });
                        handleDashboardToolDeepLink();
                    });

                    const handleDashboardToolDeepLink = () => {
                        const params = new URLSearchParams(window.location.search || "");
                        const rawTool = (params.get("tool") || window.location.hash.replace("#", "") || "").toString().trim().toLowerCase();
                        if (!rawTool || dashboardDeepLinkHandled) {
                            return;
                        }
                        const recipeToolRoutes = {
                            recipes: "/order/recipes",
                            stock_audit: "/order/recipes#stock_audit",
                            recipe_profit: "/order/recipes#profit",
                            wastage: "/order/recipes#wastage",
                            purchase_plan: "/order/recipes#purchase"
                        };
                        if (recipeToolRoutes[rawTool]) {
                            dashboardDeepLinkHandled = true;
                            window.location.href = recipeToolRoutes[rawTool];
                            return;
                        }
                        if (rawTool === "availability" || rawTool === "item_availability") {
                            dashboardDeepLinkHandled = true;
                            window.location.href = "/order/item_availability";
                            return;
                        }
                        if (rawTool === "price_rules" || rawTool === "price_rule") {
                            dashboardDeepLinkHandled = true;
                            window.location.href = "/order/price_rules";
                            return;
                        }
                        if (RmsManagement.open(rawTool)) {
                            dashboardDeepLinkHandled = true;
                            return;
                        }
                        const toolMap = {
                            settings: "#manage_rms_settings_btn",
                            online_orders: "#online_order_btn"
                        };
                        const target = toolMap[rawTool];
                        if (!target || $(target).length === 0) {
                            return;
                        }
                        dashboardDeepLinkHandled = true;
                        setTimeout(() => $(target).trigger("click"), 300);
                    };

                    const currentPaymentGrandTotal = () => {
                        return parseFloat($("#bill_grand_total").text()) || 0;
                    };

                    const recalculatePaymentSummary = () => {
                        if (!currentBillMaster) {
                            return;
                        }
                        const discount = Math.max(0, parseFloat($("#discount_amount").val()) || 0);
                        const oldRequiredTotal = currentSettlementTotal();
                        const grandTotal = RmsTax.invoiceTotalAfterDiscount(pricingPreviewTotals || currentBillMaster, discount, rmsSettings);
                        $("#bill_grand_total").text(grandTotal.toFixed(2));
                        recalculateServiceCharge(grandTotal);

                        const newRequiredTotal = currentSettlementTotal();
                        const currentCash = parseFloat($("#receipt_cash_input").val()) || 0;
                        const currentBank = parseFloat($("#receipt_bank_input").val()) || 0;
                        const currentGift = parseFloat($("#receipt_gift_card_input").val()) || 0;

                        if (currentCash > 0 && currentBank === 0 && currentGift === 0 && Math.abs(currentCash - oldRequiredTotal) < 0.01) {
                            $("#receipt_cash_input").val(newRequiredTotal.toFixed(2));
                        } else if (currentBank > 0 && currentCash === 0 && currentGift === 0 && Math.abs(currentBank - oldRequiredTotal) < 0.01) {
                            $("#receipt_bank_input").val(newRequiredTotal.toFixed(2));
                        } else if (currentGift > 0 && currentCash === 0 && currentBank === 0 && Math.abs(currentGift - oldRequiredTotal) < 0.01) {
                            $("#receipt_gift_card_input").val(newRequiredTotal.toFixed(2));
                        }

                        updateReceiptSummary();
                    };

                    const getBilledAmount = () => {
                        if (typeof currentBillMaster !== "undefined" && currentBillMaster) {
                            const billed = parseFloat(currentBillMaster.SUM_BILLED_AMOUNT || currentBillMaster.SUM_BILLED_AMOUNT_INCL_TAX || 0);
                            if (billed > 0)
                                return billed;
                        }
                        const subtotal = parseFloat($("#bill_subtotal").text()) || 0;
                        const tax = parseFloat($("#bill_tax").text()) || 0;
                        return subtotal + tax;
                    };

                    const updateReceiptSummary = () => {
                        const cash = Math.max(0, parseFloat($("#receipt_cash_input").val()) || 0);
                        const bank = Math.max(0, parseFloat($("#receipt_bank_input").val()) || 0);
                        const giftCard = Math.max(0, parseFloat($("#receipt_gift_card_input").val()) || 0);
                        const paid = RmsTax.roundValue(cash + bank + giftCard, 2);
                        const billedAmount = getBilledAmount();
                        const discount = Math.max(0, parseFloat($("#discount_amount").val()) || 0);
                        const couponDiscount = Math.max(0, parseFloat($("#coupon_discount_display").text()) || 0);

                        let tradeDiscount = 0;
                        if (typeof currentBillItems !== "undefined" && Array.isArray(currentBillItems)) {
                            tradeDiscount = currentBillItems.reduce((acc, item) => acc + (parseFloat(item.TOTAL_TREAD_DISC || item._scheme_discount || 0) || 0), 0);
                        }

                        const totalDiscount = tradeDiscount + discount + couponDiscount;
                        const payableAmount = currentSettlementTotal();
                        const due = Math.max(0, payableAmount - paid);
                        const change = Math.max(0, paid - payableAmount);

                        $("#receipt_total_display").text(paid.toFixed(2));
                        $("#receipt_due_display").text(due.toFixed(2));
                        $("#receipt_change_display").text(change.toFixed(2));

                        $("#invoice_billed_status").text(billedAmount.toFixed(2));
                        $("#invoice_discount_status").text(totalDiscount.toFixed(2));
                        $("#invoice_payable_status").text(payableAmount.toFixed(2));

                        $("#submit_bill_receipt").toggleClass("btn-primary", due > 0).toggleClass("btn-success", due <= 0 && paid > 0);
                    };

                    const setReceiptAmounts = (cash, bank, giftCard = 0) => {
                        $("#receipt_cash_input").val(Math.max(0, cash).toFixed(2));
                        $("#receipt_bank_input").val(Math.max(0, bank).toFixed(2));
                        $("#receipt_gift_card_input").val(Math.max(0, giftCard).toFixed(2));
                        updateReceiptSummary();
                    };

                    const applyPaymentQuickAction = (action) => {
                        const grandTotal = currentSettlementTotal();
                        switch (action) {
                            case "cash_full":
                                setReceiptAmounts(grandTotal, 0, 0);
                                break;
                            case "bank_full":
                                setReceiptAmounts(0, grandTotal, 0);
                                break;
                            case "gift_full":
                                setReceiptAmounts(0, 0, grandTotal);
                                break;
                            case "split_equal":
                                const cash = Math.floor((grandTotal / 2) * 100) / 100;
                                setReceiptAmounts(cash, grandTotal - cash, 0);
                                break;
                            case "clear":
                                setReceiptAmounts(0, 0, 0);
                                break;
                        }
                    };

                    const normalizedOnlinePaymentStatus = (master) => {
                        return (master && master.ONLINE_PAYMENT_STATUS ? master.ONLINE_PAYMENT_STATUS : "").toString().toUpperCase();
                    };

                    const normalizedOnlinePaymentMode = (master) => {
                        return (master && master.ONLINE_PAYMENT_MODE ? master.ONLINE_PAYMENT_MODE : "").toString().toUpperCase();
                    };

                    const currentSettlementTotal = () => {
                        const serviceCharge = Math.max(0, parseFloat($("#service_charge_amount").val()) || 0);
                        return RmsTax.roundValue(currentPaymentGrandTotal() + serviceCharge, 2);
                    };

                    const recalculateServiceCharge = (grandTotal) => {
                        const percent = parseFloat($("#service_charge_percent").val()) || 0;
                        if (percent > 0) {
                            $("#service_charge_amount").val(RmsTax.roundValue(grandTotal * percent / 100, 2).toFixed(2));
                        }
                    };

                    const applyOnlinePaymentPreset = (master) => {
                        const status = normalizedOnlinePaymentStatus(master);
                        const mode = normalizedOnlinePaymentMode(master);
                        if (status !== "PAID") {
                            return;
                        }
                        const existingPaid = (parseFloat(master.RECEIPT_TO_CASH || 0) || 0) + (parseFloat(master.RECEIPT_TO_BANK || 0) || 0) + (parseFloat(master.RECEIPT_TO_GIFT_CARD || 0) || 0);
                        if (existingPaid > 0) {
                            return;
                        }
                        const total = currentSettlementTotal();
                        if (mode === "CASH") {
                            setReceiptAmounts(total, 0, 0);
                        } else if (mode === "WALLET") {
                            setReceiptAmounts(0, 0, total);
                            $("#gift_card_code_input").val(master.ONLINE_PAYMENT_REFERENCE || "");
                        } else {
                            setReceiptAmounts(0, total, 0);
                        }
                        toastr.info("Online paid order amount auto-filled from " + (master.ONLINE_PAYMENT_MODE || "online payment") + ".", "Payment", {closeButton: true, tapToDismiss: false});
                    };

                    const applyDefaultPaymentMode = (master) => {
                        const existingPaid = (parseFloat(master.RECEIPT_TO_CASH || 0) || 0) + (parseFloat(master.RECEIPT_TO_BANK || 0) || 0) + (parseFloat(master.RECEIPT_TO_GIFT_CARD || 0) || 0);
                        if (existingPaid > 0 || normalizedOnlinePaymentStatus(master) === "PAID") {
                            return;
                        }
                        const total = currentSettlementTotal();
                        if (total <= 0) {
                            return;
                        }
                        if ((rmsSettings.DEFAULT_PAYMENT_MODE || "CASH").toString().toUpperCase() === "CASH") {
                            setReceiptAmounts(total, 0, 0);
                        } else {
                            setReceiptAmounts(0, total, 0);
                        }
                    };

                    const updateOnlinePaymentContextBox = (master) => {
                        const hasOnlineContext = master && ((master.DELIVERY_MODE || "").toString().toUpperCase() !== "DINE_IN") && (
                                (master.ORDER_SOURCE || "") !== "" ||
                                (master.ORDER_REFF || "") !== "" ||
                                (master.ONLINE_PAYMENT_STATUS || "") !== ""
                                );
                        $("#online_payment_context_box").toggle(!!hasOnlineContext);
                        if (!hasOnlineContext) {
                            return;
                        }
                        const paymentText = [
                            master.ONLINE_PAYMENT_STATUS || "UNPAID",
                            master.ONLINE_PAYMENT_MODE || "",
                            master.ONLINE_PAYMENT_REFERENCE || ""
                        ].filter(value => value !== "").join(" / ");
                        $("#bill_online_source").text(master.ORDER_SOURCE || "Direct");
                        $("#bill_online_ref").text(master.ORDER_REFF || "-");
                        $("#bill_online_payment").text(paymentText || "-");
                    };

                    const hasOpenDashboardOverlay = () => {
                        return $(".modal.show, .offcanvas.show").length > 0;
                    };

                    const updateTableAutoRefreshLabel = () => {
                        if (dashboardActionBusy || hasOpenDashboardOverlay()) {
                            $("#dashboard_table_refresh_label").text("Tables refresh: Paused");
                            return;
                        }
                        $("#dashboard_table_refresh_label").text("Tables refresh: " + tableAutoRefreshRemaining + "s");
                    };

                    const resetTableAutoRefreshCountdown = () => {
                        tableAutoRefreshRemaining = tableAutoRefreshSeconds;
                        updateTableAutoRefreshLabel();
                    };

                    const tickTableAutoRefresh = () => {
                        if (dashboardActionBusy || hasOpenDashboardOverlay()) {
                            updateTableAutoRefreshLabel();
                            return;
                        }
                        tableAutoRefreshRemaining = Math.max(0, tableAutoRefreshRemaining - 1);
                        updateTableAutoRefreshLabel();
                        if (tableAutoRefreshRemaining <= 0) {
                            load_table_master();
                        }
                    };

                    const load_table_master = (force = false) => {
                        console.log('table poll start');
                        if (tablePollBusy) {
                            console.log('table poll busy');
                            return;
                        }
                        if (!force && (dashboardActionBusy || hasOpenDashboardOverlay())) {
                            console.log('dashboard not ready');
                            updateTableAutoRefreshLabel();
                            return;
                        }
                        tablePollBusy = true;
                        $("#dashboard_table_refresh_btn").prop("disabled", true).find("i").addClass("ti-spin");
                        $.ajax({
                            url: "/api/tables",
                            type: "GET",
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = JSON.parse(resp);
                                let success = parseInt(json.SUCCESS);
                                tableMaster = success > 0 ? json.RS : [];
                                all_table_tab_setup();
                                handleDashboardDeepLink();
                            },
                            complete: () => {
                                tablePollBusy = false;
                                $("#dashboard_table_refresh_btn").prop("disabled", false).find("i").removeClass("ti-spin");
                                resetTableAutoRefreshCountdown();
                            }
                        });
                    };

                    const handleDashboardDeepLink = () => {
                        if (dashboardDeepLinkHandled) {
                            return;
                        }
                        const params = new URLSearchParams(window.location.search);
                        const tableId = parseInt(params.get("table_id") || 0);
                        const action = (params.get("action") || "view").toLowerCase();
                        if (tableId <= 0) {
                            return;
                        }
                        dashboardDeepLinkHandled = true;
                        const table = tableMaster.find(item => parseInt(item.ID) === tableId);
                        if (!table) {
                            toastr.error("Table not found.", "Dashboard", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        if (action === "order" && table.UUID) {
                            window.location.href = "/order/create/" + table.UUID;
                            return;
                        }
                        if ((action === "bill" || action === "payment") && parseInt(table.CURRENT_ORDER_ID || 0) > 0) {
                            processPayment(table.CURRENT_ORDER_ID);
                            return;
                        }
                        viewRoomDetails(tableId);
                        if (action === "bill") {
                            toastr.info("Select the KOTs and click Generate Invoice.", "Billing", {closeButton: true, tapToDismiss: false});
                        }
                    };

                    const normalizeDashboardSearch = (value) => {
                        return (value || "").toString().toLowerCase().replace(/\s+/g, " ").trim();
                    };

                    const normalizeTableStatus = (status) => {
                        const value = (status || "").toString().toUpperCase().trim();
                        return value === "NEEDS_CLEANING" ? "CLEANING" : value;
                    };

                    const tableSearchText = (table) => {
                        const status = normalizeTableStatus(table.STATUS);
                        return normalizeDashboardSearch([
                            table.TABLE_NAME,
                            table.TABLE_NUMBER,
                            table.SECTION,
                            status,
                            status.split("_").join(" "),
                            table.RESERVATION_NAME,
                            table.RESERVATION_PHONE,
                            table.RESERVATION_NOTES,
                            table.CURRENT_ORDER_ID,
                            table.CURRENT_BILLING_AMOUNT,
                            table.CURRENT_INVOICE_NO,
                            table.CURRENT_DUE_AMOUNT
                        ].join(" "));
                    };

                    const tableMatchesDashboardFilters = (table, sectionName = "") => {
                        const statusOk = dashboardStatusFilter === "ALL" || normalizeTableStatus(table.STATUS) === dashboardStatusFilter;
                        const sectionOk = sectionName === "" || table.SECTION === sectionName;
                        const searchOk = dashboardSearchText === "" || dashboardSearchText.split(" ").every(term => tableSearchText(table).indexOf(term) >= 0);
                        return statusOk && sectionOk && searchOk;
                    };

                    const sortDashboardTables = (tables) => {
                        return [...tables].sort((a, b) => {
                            if (a.SECTION < b.SECTION)
                                return -1;
                            if (a.SECTION > b.SECTION)
                                return 1;
                            const aNo = parseInt(a.TABLE_NUMBER || 0);
                            const bNo = parseInt(b.TABLE_NUMBER || 0);
                            if (aNo !== bNo)
                                return aNo - bNo;
                            return (a.TABLE_NAME || "").localeCompare(b.TABLE_NAME || "");
                        });
                    };

                    const dashboardEmptyMessage = () => {
                        let detail = "No tables found";
                        if (dashboardStatusFilter !== "ALL" || dashboardSearchText !== "") {
                            detail = "No tables match the selected filter";
                        }
                        return `
            <div class="col-12 text-center py-5">
                <h5 class="text-muted">${detail}</h5>
            </div>
        `;
                    };

                    const renderDashboardTableRows = (container, tables) => {
                        container.empty();
                        if (tables.length === 0) {
                            container.append(dashboardEmptyMessage());
                            return;
                        }
                        tables.forEach((table) => {
                            container.append(generateTableCard(table));
                        });
                    };

                    const setDashboardStatusFilterActive = () => {
                        $("#dashboard_status_filters button").each(function () {
                            const button = $(this);
                            const status = button.data("status") || "ALL";
                            const active = status === dashboardStatusFilter;
                            button.toggleClass("active", active).attr("aria-pressed", String(active));
                        });
                    };

                    const updateDashboardStatusCounts = () => {
                        const counts = {
                            "ALL": tableMaster.length,
                            "AVAILABLE": 0,
                            "OCCUPIED": 0,
                            "RESERVED": 0,
                            "BILL_PRESENTED": 0,
                            "CLEANING": 0
                        };
                        tableMaster.forEach((table) => {
                            const status = normalizeTableStatus(table.STATUS);
                            if (typeof counts[status] !== "undefined") {
                                counts[status]++;
                            }
                        });
                        Object.keys(counts).forEach((status) => {
                            $('[data-count="' + status + '"]').text(counts[status]);
                        });
                    };

                    const activateDashboardSectionTab = (tabId) => {
                        $(".tabs_wrapper ul.tabs li, .tabs_wrapper .tabs_container .tab_content").removeClass("active");
                        $('.tabs_wrapper ul.tabs li[id="' + tabId + '"], .tabs_wrapper .tabs_container .tab_content[data-tab="' + tabId + '"]').addClass("active");
                    };

                    const all_table_tab_setup = () => {
                        let table_tab = $("#all_table_tab");
                        updateDashboardStatusCounts();
                        setDashboardStatusFilterActive();

                        if (tableMaster.length === 0) {
                            renderDashboardTableRows(table_tab, []);
                            return;
                        }

                        renderDashboardTableRows(table_tab, sortDashboardTables(tableMaster.filter(table => tableMatchesDashboardFilters(table))));

                        Object.values(table_sections).forEach(section => {
                            const sectionId = section.TYPE_NAME.toLowerCase().replace(/[^a-z0-9]/g, '');
                            const sectionName = section.TYPE_NAME;
                            let table_tab_section = $(`#${sectionId}_table_tab`);
                            let filter_data = sortDashboardTables(tableMaster.filter(table => tableMatchesDashboardFilters(table, sectionName)));
                            renderDashboardTableRows(table_tab_section, filter_data);
                        });
                    };

                    const generateTableCard = (table) => {
                        const normalizedStatus = normalizeTableStatus(table.STATUS);
                        let primaryButton = '';
                        let moreActions = [];
                        let reservationInfo = '';
                        let billInfo = buildBillInfo(table);
                        let serviceInfo = buildServiceInfo(table);
                        const isCounterOrder = parseInt(table.IS_COUNTER_ORDER || 0, 10) === 1;
                        let qrBadge = buildTableQrBadge(table);
                        const addMoreAction = (label, iconClass, onclick, textClass = "") => {
                            moreActions.push(`
                <li>
                    <button type="button" class="dropdown-item ${textClass}" onclick="${onclick}">
                        <i class="${iconClass} me-2"></i>${label}
                    </button>
                </li>
            `);
                        };

                        // Determine buttons based on status
                        switch (normalizedStatus) {
                            case "AVAILABLE":
                                primaryButton = `<button class="btn btn-sm btn-primary flex-fill" onclick="orderNow('${table.UUID}')">
                                <i class="fa fa-shopping-cart me-1"></i> Order
                            </button>`;
                                addMoreAction("Book", "fa fa-check", `bookNow('${table.UUID}', this)`);
                                break;
                            case "RESERVED":
                                primaryButton = `<button class="btn btn-sm btn-primary flex-fill" onclick="orderNow('${table.UUID}')">
                                <i class="fa fa-shopping-cart me-1"></i> Order
                            </button>`;
                                addMoreAction("Release Booking", "fa fa-times", `releaseBooking('${table.UUID}', this)`);
                                reservationInfo = buildReservationInfo(table);
                                break;
                            case "OCCUPIED":
                                primaryButton = `<button class="btn btn-sm btn-info flex-fill" onclick="viewRoomDetails('${table.ID}')">
                                <i class="fa fa-info-circle me-1"></i> View Orders
                            </button>`;
                                if (!isCounterOrder) {
                                    addMoreAction("Generate & Print Bill", "fa fa-print", `generateAndPrintBillFromTable('${table.ID}', this)`);
                                    addMoreAction("Change Table", "fa fa-exchange-alt", `changeTable('${table.UUID}', this)`);
                                    addMoreAction("Merge Table", "fa fa-compress-arrows-alt", `mergeTable('${table.UUID}', this)`);
                                }
                                break;
                            case "BILL_PRESENTED":
                                primaryButton = `<button class="btn btn-sm btn-danger flex-fill" onclick="processPayment('${table.CURRENT_ORDER_ID}')">
                                <i class="fa fa-credit-card me-1"></i> Payment
                            </button>`;
                                addMoreAction("Print Bill", "fa fa-print", `printBill('${table.CURRENT_ORDER_ID}')`);
                                addMoreAction("View Bill", "fa fa-eye", `processPayment('${table.CURRENT_ORDER_ID}')`);
                                break;
                            case "CLEANING":
                                primaryButton = `<button class="btn btn-sm btn-warning flex-fill" onclick="markCleaned('${table.UUID}', this)">
                                <i class="fa fa-broom me-1"></i> Mark Available
                            </button>`;
                                break;
                            default:
                                primaryButton = `<button class="btn btn-sm btn-primary flex-fill" onclick="orderNow('${table.UUID}')">
                                <i class="fa fa-shopping-cart me-1"></i> Order
                            </button>`;
                        }

                        if (table.UUID && !isCounterOrder) {
                            addMoreAction("Customer QR", "ti ti-qrcode", `showMobileOrderQr('${table.UUID}', '${escapeJs(table.TABLE_NAME || table.TABLE_NUMBER || "Table")}')`);
                        }

                        const counterOrderId = parseInt(table.ORDER_ID || 0, 10);
                        const cardActionButtons = isCounterOrder && normalizedStatus === "OCCUPIED" ? `
            <div class="d-flex gap-2 w-100">
                <button type="button" class="btn btn-sm btn-info flex-fill" onclick="viewRoomDetails('${table.ID}', '${counterOrderId}')">
                    <i class="fa fa-info-circle me-1"></i>View Orders
                </button>
                <button type="button" class="btn btn-sm btn-primary flex-fill" onclick="generateAndPrintBillFromTable('${table.ID}', this, '${counterOrderId}')">
                    <i class="fa fa-print me-1"></i>Generate &amp; Print
                </button>
            </div>` : primaryButton;
                        const occupiedTableButtons = !isCounterOrder && normalizedStatus === "OCCUPIED" ? `
            <div class="d-flex gap-2 w-100">
                <button type="button" class="btn btn-sm btn-info flex-fill" onclick="viewRoomDetails('${table.ID}')">
                    <i class="fa fa-info-circle me-1"></i>View Orders
                </button>
                <button type="button" class="btn btn-sm btn-primary flex-fill" onclick="orderNow('${table.UUID}')">
                    <i class="fa fa-shopping-cart me-1"></i>Add Order
                </button>
            </div>` : cardActionButtons;

                        const moreMenu = moreActions.length > 0 ? `
            <div class="dropdown">
                <button type="button" class="btn btn-sm btn-outline-secondary px-2" data-bs-toggle="dropdown" aria-expanded="false" title="More actions">
                    <i class="ti ti-dots-vertical"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    ${moreActions.join("")}
                </ul>
            </div>
        ` : "";


                        return `
        <div class="col-sm-6 col-md-6 col-lg-6 col-xl-4 col-xxl-3">
            <div class="product-info card mb-0 p-3">

                <h6 class="cat-name text-primary mb-1">
                    ${table.SECTION}
                </h6>

                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                    <h5 class="product-name fw-bold mb-0">${table.TABLE_NAME}</h5>
                    ${qrBadge}
                </div>

                <div class="d-flex align-items-center justify-content-between price mb-2">
                    <p class="text-gray-9 mb-0 fw-semibold">${normalizedStatus === "BILL_PRESENTED" ? "Due " : ""}Rs. ${table.CURRENT_BILLING_AMOUNT ? parseFloat(table.CURRENT_BILLING_AMOUNT).toFixed(2) : '0.00'}</p>
                    <span class="badge text-white ${getStatusBadgeClass(normalizedStatus)}">
                        ${normalizedStatus.split('_').join(' ')}
                    </span>
                </div>

                ${reservationInfo}
                ${serviceInfo}
                ${billInfo}

                <div class="d-flex justify-content-between gap-2">
                    ${occupiedTableButtons}
                    ${isCounterOrder ? "" : moreMenu}
                </div>
            </div>
        </div>`;
                    };

                    const showMobileOrderQr = (uuid, tableName) => {
                        const url = window.location.origin + "/order/public_order/<?= Session::getCompanyUUID() ?>/" + uuid;
                        const qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=" + encodeURIComponent(url);
                        Swal.fire({
                            title: "Customer QR - " + escapeHtml(tableName),
                            html: `
                <div class="text-center">
                    <img src="${qrUrl}" alt="Customer order QR" style="width:220px;height:220px;max-width:100%;" class="border rounded p-2 bg-white mb-3">
                    <input class="form-control form-control-sm text-center" id="mobile_order_qr_link" value="${escapeHtml(url)}" readonly>
                    <div class="text-muted small mt-2">Customer scans this link and staff approves before KOT.</div>
                </div>
            `,
                            showCancelButton: true,
                            confirmButtonText: "Open",
                            cancelButtonText: "Close",
                            showDenyButton: true,
                            denyButtonText: "Copy Link"
                        }).then(result => {
                            if (result.isConfirmed) {
                                window.open(url, "_blank");
                            } else if (result.isDenied) {
                                navigator.clipboard.writeText(url).then(() => toastr.success("Customer QR link copied.", "QR Order", {closeButton: true, tapToDismiss: false}));
                            }
                        });
                    };

                    const buildTableQrBadge = (table) => {
                        const pendingCount = parseInt(table.PENDING_QR_COUNT || 0);
                        if (pendingCount <= 0) {
                            return "";
                        }
                        const lateCount = parseInt(table.QR_LATE_COUNT || 0);
                        const orderCount = parseInt(table.QR_ORDER_COUNT || 0);
                        const serviceCount = parseInt(table.QR_SERVICE_COUNT || 0);
                        const badgeClass = lateCount > 0 ? "bg-danger" : "bg-primary";
                        const title = [
                            pendingCount + " pending QR",
                            orderCount > 0 ? orderCount + " order" : "",
                            serviceCount > 0 ? serviceCount + " service" : "",
                            lateCount > 0 ? lateCount + " late" : ""
                        ].filter(Boolean).join(" | ");
                        const tableLabel = table.TABLE_NAME || table.TABLE_NUMBER || "Table";
                        return `
            <button type="button" class="badge border-0 ${badgeClass}" title="${escapeHtml(title)}" onclick="openQrRequestsForTable('${escapeJs(tableLabel)}')">
                <i class="ti ti-qrcode me-1"></i>QR ${pendingCount}
            </button>
        `;
                    };

                    const openQrRequestsForTable = (tableLabel) => {
                        publicOrderStatusFilter = "PENDING";
                        publicOrderTypeFilter = "ALL";
                        publicOrderUrgencyFilter = "ALL";
                        publicOrderSearchText = normalizeOnlineSearch(tableLabel || "");
                        $("#qr_request_status_filter").val(publicOrderStatusFilter);
                        $("#qr_request_type_filter").val(publicOrderTypeFilter);
                        $("#qr_request_urgency_filter").val(publicOrderUrgencyFilter);
                        $("#qr_request_search").val(tableLabel || "");
                        $("#online_order_sidebar").offcanvas('show');
                        load_online_orders();
                        load_public_order_requests();
                    };

                    const buildServiceInfo = (table) => {
                        if (normalizeTableStatus(table.STATUS) !== "OCCUPIED") {
                            return "";
                        }
                        const guestCount = parseInt(table.CURRENT_GUEST_COUNT || 0);
                        const kotCount = parseInt(table.OPEN_KOT_COUNT || 0);
                        const itemCount = parseInt(table.OPEN_KOT_ITEM_COUNT || 0);
                        const startedOn = kotCount > 0 ? RmsOrderTime.timestamp(table.OPEN_KOT_STARTED_ON) : dashboardTimestamp(table.CURRENT_SERVICE_START);
                        const runningTime = formatRunningDuration(startedOn);
                        const started = RmsOrderTime.format(startedOn, rmsTimeZone);
                        const startedLabel = kotCount > 0 ? "First open KOT" : "Service started";
                        const lateKotCount = parseInt(table.KOT_LATE_COUNT || 0);
                        const readyCount = parseInt(table.KOT_READY_COUNT || 0);
                        const lateClass = lateKotCount > 0 ? "border-danger bg-light" : (readyCount > 0 ? "border-info bg-light" : (isLongRunningTable(startedOn) ? "border-warning bg-warning-transparent" : "bg-light"));
                        const kitchenBadges = buildTableKitchenBadges(table);
                        return `
            <div class="small mb-2 border rounded p-2 ${lateClass}">
                <div class="d-flex justify-content-between gap-2">
                    <span class="fw-semibold">${kotCount} KOT</span>
                    <span class="fw-semibold">${itemCount} items</span>
                </div>
                <div class="d-flex justify-content-between gap-2 text-muted">
                    <span><i class="ti ti-users me-1"></i>${guestCount > 0 ? guestCount + " covers" : "No covers"}</span>
                    ${startedOn > 0 ? `<span><i class="ti ti-clock me-1"></i>${escapeHtml(runningTime)}</span>` : ""}
                </div>
                ${kitchenBadges}
                ${startedOn > 0 ? `<div class="text-muted text-truncate" title="${escapeHtml(started)}">${startedLabel} ${escapeHtml(started)}</div>` : ""}
            </div>
        `;
                    };

                    const buildTableKitchenBadges = (table) => {
                        const badges = [
                            {count: parseInt(table.KOT_SENT_COUNT || 0), label: "Sent", cls: "bg-secondary"},
                            {count: parseInt(table.KOT_PREPARING_COUNT || 0), label: "Preparing", cls: "bg-warning text-dark"},
                            {count: parseInt(table.KOT_READY_COUNT || 0), label: "Ready", cls: "bg-info text-dark"},
                            {count: parseInt(table.KOT_SERVED_COUNT || 0), label: "Served", cls: "bg-success"},
                            {count: parseInt(table.KOT_LATE_COUNT || 0), label: "Late", cls: "bg-danger"}
                        ].filter(item => item.count > 0);
                        if (badges.length === 0) {
                            return "";
                        }
                        return `
            <div class="d-flex flex-wrap gap-1 mt-2">
                ${badges.map(item => `<span class="badge ${item.cls}">${item.count} ${escapeHtml(item.label)}</span>`).join("")}
            </div>
        `;
                    };

                    const buildBillInfo = (table) => {
                        if (normalizeTableStatus(table.STATUS) !== "BILL_PRESENTED") {
                            return "";
                        }
                        const invoiceNo = table.CURRENT_INVOICE_NO || (table.CURRENT_ORDER_ID ? "Invoice #" + table.CURRENT_ORDER_ID : "Invoice");
                        const total = parseFloat(table.CURRENT_INVOICE_TOTAL || table.CURRENT_BILLING_AMOUNT || 0);
                        const paid = parseFloat(table.CURRENT_RECEIPT_TOTAL || 0);
                        const due = parseFloat(table.CURRENT_DUE_AMOUNT || table.CURRENT_BILLING_AMOUNT || 0);
                        const pendingSource = table.BILL_PRESENTED_ON || table.CURRENT_SERVICE_START || table.UPDATE_ON;
                        const pendingMinutes = dashboardAgeMinutes(pendingSource);
                        const pendingText = pendingMinutes <= 0 ? "Just now" : formatRunningDuration(pendingSource);
                        const pendingClass = pendingMinutes >= 30 ? "border-danger bg-light" : (pendingMinutes >= 15 ? "border-warning bg-warning-transparent" : "bg-light");
                        const pendingBadge = pendingMinutes >= 30 ? `<span class="badge bg-danger">Follow up</span>` : (pendingMinutes >= 15 ? `<span class="badge bg-warning text-dark">Waiting</span>` : "");
                        return `
            <div class="small mb-2 border rounded p-2 ${pendingClass}">
                <div class="d-flex justify-content-between">
                    <span class="fw-semibold">${escapeHtml(invoiceNo)}</span>
                    <span class="fw-semibold">Due Rs. ${due.toFixed(2)}</span>
                </div>
                <div class="d-flex justify-content-between text-muted">
                    <span>Total Rs. ${total.toFixed(2)}</span>
                    <span>Paid Rs. ${paid.toFixed(2)}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <span class="${pendingMinutes >= 15 ? "text-danger fw-semibold" : "text-muted"}"><i class="ti ti-clock me-1"></i>Pending ${escapeHtml(pendingText)}</span>
                    ${pendingBadge}
                </div>
            </div>
        `;
                    };

                    const buildReservationInfo = (table) => {
                        let name = table.RESERVATION_NAME || "Reserved";
                        let phone = table.RESERVATION_PHONE ? ` | ${table.RESERVATION_PHONE}` : "";
                        let guestCount = parseInt(table.RESERVATION_GUEST_COUNT || table.CURRENT_GUEST_COUNT || 0);
                        let guests = guestCount > 0 ? ` | ${guestCount} guests` : "";
                        let time = formatReservationTime(table.RESERVATION_TIME || table.CURRENT_SERVICE_START);
                        let notes = table.RESERVATION_NOTES ? `<div class="text-muted text-truncate">${escapeHtml(table.RESERVATION_NOTES)}</div>` : "";

                        return `
            <div class="small mb-2">
                <div class="fw-semibold text-dark">${escapeHtml(name)}${escapeHtml(phone)}${escapeHtml(guests)}</div>
                <div class="text-muted">${escapeHtml(time)}</div>
                ${notes}
            </div>
        `;
                    };

                    // Helper functions for status styling
                    function getStatusBadgeClass(status) {
                        switch (status) {
                            case "AVAILABLE":
                                return "bg-success";
                            case "OCCUPIED":
                                return "bg-warning";
                            case "RESERVED":
                                return "bg-secondary";
                            case "BILL_PRESENTED":
                                return "bg-danger";
                            case "CLEANING":
                                return "bg-info";
                            default:
                                return "bg-secondary";
                        }
                    }

                    // Function to filter tables by section
                    const filterTablesBySection = (sectionName) => {
                        return tableMaster.filter(table => table.SECTION === sectionName);
                    };

                    const orderNow = (uuid) => {
                        window.location = "/order/create/" + uuid;
                        return;
                    };

                    const rmsHeaders = () => ({
                            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                            'mid': <?= Session::getCompanyId() ?>,
                            'uid': <?= Session::getAppUserId() ?>,
                            'channel': 'WEB',
                            'request-on': Date.now()
                        });
                    window.RMS_HEADERS = rmsHeaders;

                    const load_dashboard_report_widgets = () => {
                        const today = dashboardReportToday();
                        $("#dashboard_report_refresh_btn").prop("disabled", true).find("i").addClass("ti-spin");
                        $("#dashboard_report_snapshot_note").text("Loading report snapshot...");
                        Promise.all([
                            dashboardReportRequest("/api/rms_order/day_closing_report", {from: today, to: today}),
                            dashboardReportRequest("/api/rms_order/advanced_restaurant_report", {from: today, to: today}),
                            dashboardReportRequest("/api/rms_order/kitchen_orders", {})
                        ]).then((results) => {
                            renderDashboardReportWidgets(results[0] || {}, results[1] || {}, results[2] || {});
                            $("#dashboard_report_snapshot_note").text("Today | " + new Date().toLocaleTimeString([], {hour: "2-digit", minute: "2-digit"}));
                        }).catch(() => {
                            $("#dashboard_report_snapshot_note").text("Unable to load report snapshot");
                        }).finally(() => {
                            $("#dashboard_report_refresh_btn").prop("disabled", false).find("i").removeClass("ti-spin");
                        });
                    };

                    const dashboardReportRequest = (url, data) => new Promise((resolve) => {
                            $.ajax({
                                url: url,
                                type: "GET",
                                data: data || {},
                                headers: rmsHeaders(),
                                success: (resp) => {
                                    try {
                                        const json = parseApiResponse(resp);
                                        resolve(parseInt(json.SUCCESS || 0) > 0 ? json : {});
                                    } catch (e) {
                                        resolve({});
                                    }
                                },
                                error: () => resolve({})
                            });
                        });

                    const renderDashboardReportWidgets = (dayClose, advanced, kitchen) => {
                        const summary = dayClose.SUMMARY || {};
                        const invoices = Array.isArray(dayClose.INVOICES) ? dayClose.INVOICES : [];
                        const dueBills = invoices.filter(row => parseFloat(row.OUTSTANDING_BALANCE || 0) > 0);
                        const kitchenRows = Array.isArray(kitchen.RS) ? kitchen.RS : [];
                        const kitchenItems = kitchenRows.reduce((total, order) => {
                            const items = Array.isArray(order.ITEMS) ? order.ITEMS : [];
                            return total + items.filter(item => !dashboardKitchenDoneStatus(item.KITCHEN_STATUS || order.KITCHEN_STATUS)).length;
                        }, 0);
                        const topItems = Array.isArray(advanced.ITEM_PERFORMANCE) ? advanced.ITEM_PERFORMANCE : [];
                        const topItem = topItems.length ? topItems.slice().sort((a, b) => parseFloat(b.SALE_TOTAL || 0) - parseFloat(a.SALE_TOTAL || 0))[0] : {};

                        $("#dash_report_sale").text(dashboardMoney(summary.SALE_TOTAL || 0));
                        $("#dash_report_invoice_count").text((summary.INVOICE_COUNT || 0) + " bills");
                        $("#dash_report_collection").text(dashboardMoney(summary.RECEIPT_TOTAL || 0));
                        $("#dash_report_cash_bank").text("Cash " + dashboardMoney(summary.CASH_TOTAL || 0) + " | Bank " + dashboardMoney(summary.BANK_TOTAL || 0));
                        $("#dash_report_open_kot").text(summary.OPEN_KOT_COUNT || 0);
                        $("#dash_report_open_table").text((summary.OPEN_TABLE_COUNT || 0) + " open tables");
                        $("#dash_report_kitchen_pending").text(kitchenRows.length);
                        $("#dash_report_kitchen_items").text(kitchenItems + " items pending");
                        $("#dash_report_due").text(dashboardMoney(summary.OUTSTANDING_TOTAL || 0));
                        $("#dash_report_due_bills").text(dueBills.length + " due bills");
                        $("#dash_report_top_item").text(topItem.ITEM_NAME || "-");
                        $("#dash_report_top_item_sale").text((topItem.QNTY ? parseFloat(topItem.QNTY).toFixed(2) + " qty | " : "") + dashboardMoney(topItem.SALE_TOTAL || 0));
                    };

                    const dashboardKitchenDoneStatus = (status) => {
                        status = (status || "").toString().toUpperCase();
                        return ["READY", "SERVED", "DELIVERED", "BILLED", "CANCELLED"].indexOf(status) >= 0;
                    };

                    const dashboardMoney = (amount) => "Rs. " + parseFloat(amount || 0).toLocaleString("en-IN", {minimumFractionDigits: 2, maximumFractionDigits: 2});

                    const dashboardReportToday = () => {
                        const date = new Date();
                        const year = date.getFullYear();
                        const month = String(date.getMonth() + 1).padStart(2, "0");
                        const day = String(date.getDate()).padStart(2, "0");
                        return year + "-" + month + "-" + day;
                    };

                    const parseApiResponse = (resp) => {
                        return typeof resp === "string" ? JSON.parse(resp) : resp;
                    };

                    const escapeHtml = (value) => {
                        return $("<div>").text(value || "").html();
                    };

                    const debounce = (fn, wait = 250) => {
                        let timer = null;
                        return (...args) => {
                            clearTimeout(timer);
                            timer = setTimeout(() => fn.apply(null, args), wait);
                        };
                    };

                    const escapeJs = (value) => {
                        return (value || "").toString().replace(/\\/g, "\\\\").replace(/'/g, "\\'").replace(/\r/g, "\\r").replace(/\n/g, "\\n");
                    };

                    const defaultReservationDateTime = () => {
                        let date = new Date();
                        date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
                        return date.toISOString().slice(0, 16);
                    };

                    const dashboardTimestamp = (value) => {
                        if (!value)
                            return 0;
                        if (typeof value === "string" && value.includes("-")) {
                            const parsed = Date.parse(value.replace(/-/g, "/"));
                            if (!isNaN(parsed)) {
                                return Math.floor(parsed / 1000);
                            }
                        }
                        let timestamp = parseInt(value || 0);
                        if (timestamp > 9999999999) {
                            timestamp = Math.floor(timestamp / 1000);
                        }
                        return timestamp > 0 ? timestamp : 0;
                    };

                    const formatReservationTime = (value) => {
                        const timestamp = dashboardTimestamp(value);
                        if (timestamp <= 0) {
                            return "-";
                        }
                        return new Date(timestamp * 1000).toLocaleString();
                    };

                    const formatRunningDuration = (value) => {
                        const timestamp = dashboardTimestamp(value);
                        if (timestamp <= 0) {
                            return "-";
                        }
                        const minutes = Math.max(0, Math.floor((Date.now() / 1000 - timestamp) / 60));
                        if (minutes < 60) {
                            return minutes + " min";
                        }
                        const hours = Math.floor(minutes / 60);
                        const rest = minutes % 60;
                        return rest > 0 ? hours + "h " + rest + "m" : hours + "h";
                    };

                    const dashboardAgeMinutes = (value) => {
                        const timestamp = dashboardTimestamp(value);
                        return timestamp > 0 ? Math.max(0, Math.floor((Date.now() / 1000 - timestamp) / 60)) : 0;
                    };

                    const isLongRunningTable = (value) => {
                        const timestamp = dashboardTimestamp(value);
                        return dashboardAgeMinutes(timestamp) >= 90;
                    };

                    const setDashboardActionBusy = (isBusy) => {
                        dashboardActionBusy = isBusy;
                        $("#all_table_tab button, .tab_content button, #manage_unbilled_order_table a.dropdown-item, #online_order_datatable button, #online_order_datatable a.dropdown-item, #public_order_request_table button")
                                .toggleClass("disabled", isBusy)
                                .attr("aria-disabled", isBusy ? "true" : "false")
                                .css("pointer-events", isBusy ? "none" : "");
                    };

                    const setActionButtonLoading = (button, isLoading, text) => {
                        if (!button) {
                            return;
                        }
                        let btn = $(button);
                        if (isLoading) {
                            if (!btn.data("original-html")) {
                                btn.data("original-html", btn.html());
                            }
                            btn.prop("disabled", true).addClass("disabled");
                            btn.html(`<span class="spinner-border spinner-border-sm me-1"></span>${text}`);
                        } else {
                            btn.prop("disabled", false).removeClass("disabled");
                            if (btn.data("original-html")) {
                                btn.html(btn.data("original-html"));
                                btn.removeData("original-html");
                            }
                        }
                    };

                    const postTableAction = (url, data, successMessage, button, loadingText = "Saving...") => {
                        if (dashboardActionBusy) {
                            return;
                        }
                        setDashboardActionBusy(true);
                        setActionButtonLoading(button, true, loadingText);
                        $.ajax({
                            url: url,
                            type: "POST",
                            data: data,
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                let success = parseInt(json.SUCCESS);
                                if (success > 0) {
                                    load_table_master();
                                    toastr.success(successMessage, "Success", {closeButton: true, tapToDismiss: false});
                                } else {
                                    toastr.error(json.SUB_MESSAGE || json.MESSAGE || json.MASSAGE || "Action failed!", "Failed", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            error: () => {
                                toastr.error("Action failed!", "Failed", {closeButton: true, tapToDismiss: false});
                            },
                            complete: () => {
                                setActionButtonLoading(button, false);
                                setDashboardActionBusy(false);
                            }
                        });
                    };

                    const bookNow = (uuid, button) => {
                        if (dashboardActionBusy) {
                            return;
                        }
                        Swal.fire({
                            title: "Book table",
                            html: `
                <input type="text" class="form-control mb-2" id="booking_customer_name" placeholder="Customer name">
                <input type="text" class="form-control mb-2" id="booking_customer_phone" placeholder="Phone number">
                <div class="row g-2 mb-2">
                    <div class="col-7">
                        <input type="datetime-local" class="form-control" id="booking_time" value="${defaultReservationDateTime()}">
                    </div>
                    <div class="col-5">
                        <input type="number" class="form-control" id="booking_guest_count" min="1" placeholder="Guests">
                    </div>
                </div>
                <textarea class="form-control" id="booking_notes" rows="3" placeholder="Notes"></textarea>
            `,
                            showCancelButton: true,
                            confirmButtonText: "Book",
                            cancelButtonText: "Cancel",
                            preConfirm: () => {
                                let name = $("#booking_customer_name").val().trim();
                                if (!name) {
                                    Swal.showValidationMessage("Customer name is required");
                                    return false;
                                }
                                return {
                                    RESERVATION_NAME: name,
                                    RESERVATION_PHONE: $("#booking_customer_phone").val().trim(),
                                    RESERVATION_TIME: $("#booking_time").val(),
                                    RESERVATION_GUEST_COUNT: parseInt($("#booking_guest_count").val()) || 0,
                                    RESERVATION_NOTES: $("#booking_notes").val().trim()
                                };
                            }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                postTableAction("/api/rms_order/table_book", Object.assign({TABLE_UUID: uuid}, result.value), "Table booked successfully!", button, "Booking...");
                            }
                        });
                    };

                    const releaseBooking = (uuid, button) => {
                        if (dashboardActionBusy) {
                            return;
                        }
                        Swal.fire({
                            title: "Release this booking?",
                            icon: "question",
                            showCancelButton: true,
                            confirmButtonText: "Release",
                            cancelButtonText: "Cancel"
                        }).then((result) => {
                            if (result.isConfirmed) {
                                postTableAction("/api/rms_order/table_release_booking", {TABLE_UUID: uuid}, "Booking released successfully!", button, "Releasing...");
                            }
                        });
                    };

                    const markCleaned = (uuid, button) => {
                        if (dashboardActionBusy) {
                            return;
                        }
                        Swal.fire({
                            title: "Mark table as clean?",
                            icon: "question",
                            showCancelButton: true,
                            confirmButtonText: "Clear",
                            cancelButtonText: "Cancel"
                        }).then((result) => {
                            if (result.isConfirmed) {
                                postTableAction("/api/rms_order/table_mark_cleaned", {TABLE_UUID: uuid}, "Table marked available!", button, "Clearing...");
                            }
                        });
                    };

                    const changeTable = (uuid, button) => {
                        if (dashboardActionBusy) {
                            return;
                        }
                        let sourceTable = tableMaster.find(table => table.UUID === uuid);
                        let availableTables = tableMaster.filter(table => table.UUID !== uuid && normalizeTableStatus(table.STATUS) === "AVAILABLE");

                        if (!sourceTable) {
                            toastr.error("Source table not found!", "Change Table", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        if (availableTables.length === 0) {
                            toastr.error("No available table found!", "Change Table", {closeButton: true, tapToDismiss: false});
                            return;
                        }

                        let options = availableTables.map(table => {
                            let section = table.SECTION ? `${table.SECTION} - ` : "";
                            return `<option value="${escapeHtml(table.UUID)}">${escapeHtml(section + table.TABLE_NAME)}</option>`;
                        }).join("");

                        Swal.fire({
                            title: "Change table",
                            html: `
                <select class="form-select mb-2" id="change_table_target">${options}</select>
                <textarea class="form-control" id="change_table_reason" rows="3" placeholder="Reason / note"></textarea>
            `,
                            showCancelButton: true,
                            confirmButtonText: "Change",
                            cancelButtonText: "Cancel",
                            preConfirm: () => {
                                let target = $("#change_table_target").val();
                                if (!target) {
                                    Swal.showValidationMessage("Select target table");
                                }
                                return {
                                    target: target,
                                    reason: $("#change_table_reason").val()
                                };
                            }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                requestManagerApproval("Approve table change", parseInt(rmsSettings.MANAGER_ONLY_TABLE_MERGE_SPLIT || 0) > 0).then(pin => {
                                    if (pin === null) {
                                        return;
                                    }
                                    postTableAction("/api/rms_order/table_change", {
                                        FROM_TABLE_UUID: uuid,
                                        TO_TABLE_UUID: result.value.target,
                                        REASON: result.value.reason,
                                        MANAGER_PIN: pin || ""
                                    }, "Table changed successfully!", button, "Changing...");
                                });
                            }
                        });
                    };

                    const mergeTable = (uuid, button) => {
                        if (dashboardActionBusy) {
                            return;
                        }
                        let sourceTable = tableMaster.find(table => table.UUID === uuid);
                        let occupiedTables = tableMaster.filter(table => table.UUID !== uuid && normalizeTableStatus(table.STATUS) === "OCCUPIED");

                        if (!sourceTable) {
                            toastr.error("Source table not found!", "Merge Table", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        if (occupiedTables.length === 0) {
                            toastr.error("No occupied target table found!", "Merge Table", {closeButton: true, tapToDismiss: false});
                            return;
                        }

                        let options = occupiedTables.map(table => {
                            let section = table.SECTION ? `${table.SECTION} - ` : "";
                            let amount = table.CURRENT_BILLING_AMOUNT ? ` | Rs. ${parseFloat(table.CURRENT_BILLING_AMOUNT).toFixed(2)}` : "";
                            return `<option value="${escapeHtml(table.UUID)}">${escapeHtml(section + table.TABLE_NAME + amount)}</option>`;
                        }).join("");

                        Swal.fire({
                            title: "Merge table",
                            html: `
                <p class="text-muted mb-2">All active KOT from ${escapeHtml(sourceTable.TABLE_NAME)} will move into the selected occupied table.</p>
                <select class="form-select mb-2" id="merge_table_target">${options}</select>
                <textarea class="form-control" id="merge_table_reason" rows="3" placeholder="Reason / note"></textarea>
            `,
                            icon: "warning",
                            showCancelButton: true,
                            confirmButtonText: "Merge",
                            cancelButtonText: "Cancel",
                            preConfirm: () => {
                                let target = $("#merge_table_target").val();
                                if (!target) {
                                    Swal.showValidationMessage("Select target table");
                                }
                                return {
                                    target: target,
                                    reason: $("#merge_table_reason").val()
                                };
                            }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                requestManagerApproval("Approve table merge", parseInt(rmsSettings.MANAGER_ONLY_TABLE_MERGE_SPLIT || 0) > 0).then(pin => {
                                    if (pin === null) {
                                        return;
                                    }
                                    postTableAction("/api/rms_order/table_merge", {
                                        FROM_TABLE_UUID: uuid,
                                        TO_TABLE_UUID: result.value.target,
                                        REASON: result.value.reason,
                                        MANAGER_PIN: pin || ""
                                    }, "Tables merged successfully!", button, "Merging...");
                                });
                            }
                        });
                    };

                    const updateClock = () => {
                        const now = new Date();
                        const time = now.toLocaleTimeString('en-US', {hour12: false});
                        $('#liveClock').html('<img src="/assets/img/icons/clock-icon.svg" alt="img" class="me-2">' + time);
                    };

                    const normalizeTimelineTime = (value) => {
                        let timestamp = parseInt(value || 0);
                        if (timestamp > 9999999999) {
                            timestamp = Math.floor(timestamp / 1000);
                        }
                        return timestamp > 0 ? timestamp : 0;
                    };

                    const formatTimelineTime = (value) => RmsOrderTime.format(normalizeTimelineTime(value), rmsTimeZone);

                    const addTimelineEvent = (events, time, title, detail, badge = "Info") => {
                        const timestamp = normalizeTimelineTime(time);
                        if (timestamp <= 0 && !title) {
                            return;
                        }
                        events.push({
                            time: timestamp,
                            title: title,
                            detail: detail || "",
                            badge: badge
                        });
                    };

                    const buildBaseTimelineEvents = (tableId) => {
                        const events = [];
                        const table = tableMaster.find(item => parseInt(item.ID) === parseInt(tableId));

                        if (table) {
                            const tableStatus = normalizeTableStatus(table.STATUS);
                            addTimelineEvent(events, table.UPDATE_ON || table.CURRENT_SERVICE_START, "Current status", (table.TABLE_NAME || "Table") + " is " + tableStatus.split("_").join(" "), tableStatus || "Status");
                            if (table.RESERVATION_NAME || tableStatus === "RESERVED") {
                                addTimelineEvent(events, table.RESERVATION_CREATE_ON || table.UPDATE_ON, "Table reserved", [table.RESERVATION_NAME, table.RESERVATION_PHONE, table.RESERVATION_GUEST_COUNT ? table.RESERVATION_GUEST_COUNT + " guests" : ""].filter(Boolean).join(" | "), "Reserved");
                            }
                            if (parseInt(table.RESERVATION_TIME || 0) > 0) {
                                addTimelineEvent(events, table.RESERVATION_TIME, "Reservation time", table.RESERVATION_NAME || table.TABLE_NAME, "Booking");
                            }
                            if (tableStatus === "BILL_PRESENTED") {
                                addTimelineEvent(events, table.UPDATE_ON, "Bill presented", "Invoice is waiting for payment", "Bill");
                            }
                            if (tableStatus === "CLEANING") {
                                addTimelineEvent(events, table.UPDATE_ON, "Payment completed", "Table moved to cleaning", "Paid");
                            }
                        }

                        unbilled_list.forEach((order) => {
                            const amount = parseFloat(order.GRAND_TOTAL || 0).toFixed(2);
                            const kitchenStatus = order.KITCHEN_STATUS || "SENT_TO_KITCHEN";
                            const createdOn = RmsOrderTime.createdOn(order);
                            addTimelineEvent(events, createdOn, "KOT created", (order.VCH_NO || "KOT") + " | " + (order.ITEM_COUNT || 0) + " items | Rs. " + amount, "KOT");
                            addTimelineEvent(events, order.KITCHEN_STATUS_ON || order.UPDATE_ON || order.CREATE_ON || order.LONGDATE, "Kitchen status", (order.VCH_NO || "KOT") + " is " + kitchenStatusLabel(kitchenStatus), kitchenStatusLabel(kitchenStatus));
                            if (normalizeTimelineTime(order.UPDATE_ON) > createdOn) {
                                addTimelineEvent(events, order.UPDATE_ON, "KOT updated", order.VCH_NO || "KOT", "Update");
                            }
                        });

                        return events;
                    };

                    const renderTableTimeline = (tableId, changeLogs = []) => {
                        const events = buildBaseTimelineEvents(tableId);
                        changeLogs.forEach((log) => {
                            const changeType = (log.CHANGE_TYPE || "CHANGE").toString().toUpperCase();
                            const detail = [
                                (log.FROM_TABLE_NAME || "") + " to " + (log.TO_TABLE_NAME || ""),
                                log.ORDER_NOS ? "Orders: " + log.ORDER_NOS : "",
                                log.REASON || ""
                            ].filter(Boolean).join(" | ");
                            addTimelineEvent(events, log.CREATE_ON, changeType === "MERGE" ? "Tables merged" : "Table changed", detail, changeType === "MERGE" ? "Merge" : "Change");
                        });

                        events.sort((a, b) => b.time - a.time);
                        $("#table_timeline_count").text(events.length);

                        const list = $("#table_timeline_list");
                        list.empty();
                        if (events.length === 0) {
                            list.append('<div class="text-muted text-center py-3">No timeline activity found</div>');
                            return;
                        }

                        events.forEach((event) => {
                            list.append(`
                <div class="list-group-item px-0">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-semibold">${escapeHtml(event.title)}</div>
                            <div class="small text-muted">${escapeHtml(event.detail)}</div>
                            <div class="small text-muted">${escapeHtml(formatTimelineTime(event.time))}</div>
                        </div>
                        <span class="badge bg-light text-dark">${escapeHtml(event.badge)}</span>
                    </div>
                </div>
            `);
                        });
                    };

                    const loadTableTimeline = (tableId) => {
                        renderTableTimeline(tableId);
                        $.ajax({
                            url: "/api/rms_order/table_change_logs/" + tableId,
                            type: "GET",
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                let logs = parseInt(json.SUCCESS) > 0 ? json.RS : [];
                                renderTableTimeline(tableId, logs);
                            },
                            error: () => {
                                renderTableTimeline(tableId);
                            }
                        });
                    };

                    const viewRoomDetails = (id, orderId = 0) => {
                        orderId = parseInt(orderId || 0, 10);
                        let requestUrl = "/api/rms_order/get_unbilled_order_by_table/" + id;
                        if (orderId > 0) {
                            requestUrl += "?order_id=" + encodeURIComponent(orderId);
                        }
                        $.ajax({
                            url: requestUrl,
                            type: "GET",
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = JSON.parse(resp);
                                let success = parseInt(json.SUCCESS);
                                $("#table_id").val(id);
                                unbilled_list = success > 0 ? json.RS : [];
                                unbilled_list.sort((a, b) => RmsOrderTime.createdOn(b) - RmsOrderTime.createdOn(a));
                                populateOrdersTable();
                                $("#unbilled_order_sidebar").offcanvas("show");
                            }
                        });
                    };

                    const generateAndPrintBillFromTable = (tableId, button, orderId = 0) => {
                        if (dashboardActionBusy) {
                            return;
                        }
                        tableId = parseInt(tableId || 0);
                        orderId = parseInt(orderId || 0, 10);
                        if (tableId <= 0 && orderId <= 0) {
                            toastr.error("Table is not selected.", "Billing", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        const table = tableMaster.find(row => parseInt(row.ID) === tableId);
                        if (table && parseInt(table.CURRENT_ORDER_ID || 0) > 0) {
                            printBill(table.CURRENT_ORDER_ID);
                            processPayment(table.CURRENT_ORDER_ID);
                            return;
                        }

                        setDashboardActionBusy(true);
                        setActionButtonLoading(button, true, "Generating...");
                        let orderUrl = "/api/rms_order/get_unbilled_order_by_table/" + tableId;
                        if (orderId > 0) {
                            orderUrl += "?order_id=" + encodeURIComponent(orderId);
                        }
                        $.ajax({
                            url: orderUrl,
                            type: "GET",
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                let orders = parseInt(json.SUCCESS || 0) > 0 ? (json.RS || []) : [];
                                if (orders.length === 0) {
                                    setDashboardActionBusy(false);
                                    setActionButtonLoading(button, false);
                                    toastr.error("No unbilled KOT found for this table.", "Billing", {closeButton: true, tapToDismiss: false});
                                    return;
                                }
                                if (parseInt(rmsSettings.ALLOW_BILL_WITHOUT_KOT_READY || 1) <= 0) {
                                    const notReady = orders.filter(order => ["READY", "SERVED"].indexOf((order.KITCHEN_STATUS || "SENT_TO_KITCHEN").toString().toUpperCase()) < 0);
                                    if (notReady.length > 0) {
                                        setDashboardActionBusy(false);
                                        setActionButtonLoading(button, false);
                                        toastr.error("Kitchen has not marked all KOTs ready.", "Billing Blocked", {closeButton: true, tapToDismiss: false});
                                        return;
                                    }
                                }
                                let orderIds = {};
                                orders.forEach((order, index) => {
                                    orderIds[index] = order.ID;
                                });
                                $.ajax({
                                    url: "/api/rms_sale_save/kot_orders_convert_sale",
                                    type: "POST",
                                    data: {table_id: tableId, order_ids: orderIds},
                                    headers: rmsHeaders(),
                                    success: (convertResp) => {
                                        let convertJson = parseApiResponse(convertResp);
                                        let invoiceId = parseInt(convertJson.SUCCESS || 0);
                                        if (invoiceId > 0) {
                                            load_table_master(true);
                                            toastr.success("Invoice generated. Opening print.", "Billing", {closeButton: true, tapToDismiss: false});
                                            auditAndOpenPrint({DOC_TYPE: "BILL", ID: invoiceId}, "Bill #" + invoiceId);
                                            processPayment(invoiceId);
                                            return;
                                        }
                                        if ((convertJson.MESSAGE || convertJson.MASSAGE) === "INGREDIENT_STOCK_SHORT") {
                                            showIngredientShortagePopup(convertJson, "Invoice ingredient short");
                                            return;
                                        }
                                        toastr.error(convertJson.MESSAGE || convertJson.MASSAGE || "Invoice generation failed.", "Billing", {closeButton: true, tapToDismiss: false});
                                    },
                                    error: () => {
                                        toastr.error("Invoice generation failed.", "Billing", {closeButton: true, tapToDismiss: false});
                                    },
                                    complete: () => {
                                        setDashboardActionBusy(false);
                                        setActionButtonLoading(button, false);
                                    }
                                });
                            },
                            error: () => {
                                setDashboardActionBusy(false);
                                setActionButtonLoading(button, false);
                                toastr.error("Unable to load table KOTs.", "Billing", {closeButton: true, tapToDismiss: false});
                            },
                            complete: () => {
                                if (!dashboardActionBusy) {
                                    setActionButtonLoading(button, false);
                                }
                            }
                        });
                    };

                    const kitchenStatusLabel = (status) => {
                        const labels = {
                            "SENT_TO_KITCHEN": "Sent to Kitchen",
                            "PREPARING": "Preparing",
                            "READY": "Ready",
                            "SERVED": "Served"
                        };
                        return labels[status] || "Sent to Kitchen";
                    };

                    const kitchenStatusBadge = (status) => {
                        const classes = {
                            "SENT_TO_KITCHEN": "bg-secondary",
                            "PREPARING": "bg-warning",
                            "READY": "bg-info",
                            "SERVED": "bg-success"
                        };
                        return `<span class="badge text-white ${classes[status] || "bg-secondary"}">${kitchenStatusLabel(status)}</span>`;
                    };

                    const courseLabel = (course) => {
                        const labels = {STARTER: "Starter", MAIN: "Main", DESSERT: "Dessert", DRINKS: "Drinks", SIDE: "Side", PARCEL: "Parcel"};
                        course = (course || "MAIN").toString().trim().toUpperCase();
                        return labels[course] || "Main";
                    };

                    const courseBadge = (course) => {
                        return `<span class="badge bg-light text-dark">${escapeHtml(courseLabel(course))}</span>`;
                    };

                    const courseFireBar = (order) => {
                        if ((rmsSettings.COURSE_FIRE_MODE || "ALL").toString().toUpperCase() !== "COURSE") {
                            return "";
                        }
                        const courses = [...new Set((order.ITEMS || []).map(item => (item.COURSE_NAME || "MAIN").toString().toUpperCase()))];
                        if (courses.length === 0) {
                            return "";
                        }
                        return `<div class="d-flex flex-wrap gap-2 mb-2">${courses.map(course => `<button type="button" class="btn btn-sm btn-outline-primary" onclick="fireCourse(${parseInt(order.ID)}, '${escapeHtml(course)}', event, this)"><i class="fas fa-fire me-1"></i>Fire ${escapeHtml(courseLabel(course))}</button>`).join("")}</div>`;
                    };

                    const fireCourse = (orderId, course, event, button) => {
                        if (event) {
                            event.stopPropagation();
                        }
                        const order = unbilled_list.find(row => parseInt(row.ID) === parseInt(orderId));
                        const items = order ? (order.ITEMS || []).filter(item => (item.COURSE_NAME || "MAIN").toString().toUpperCase() === course.toString().toUpperCase()) : [];
                        if (items.length === 0) {
                            toastr.error("No item found for this course.", "Course Fire", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        setActionButtonLoading(button, true, "Firing...");
                        let completed = 0;
                        let failed = 0;
                        items.forEach(item => {
                            $.ajax({
                                url: "/api/rms_order/order_item_kitchen_status_update",
                                type: "POST",
                                data: {ITEM_ID: item.ID, KITCHEN_STATUS: "PREPARING"},
                                headers: rmsHeaders(),
                                success: (resp) => {
                                    const json = parseApiResponse(resp);
                                    if (parseInt(json.SUCCESS) > 0) {
                                        const payload = json.RS || {};
                                        const updatedItem = payload.ITEM || {};
                                        const orderIndex = unbilled_list.findIndex(row => parseInt(row.ID) === parseInt(updatedItem.MASTER_ID));
                                        if (orderIndex >= 0) {
                                            const itemIndex = (unbilled_list[orderIndex].ITEMS || []).findIndex(row => parseInt(row.ID) === parseInt(updatedItem.ID));
                                            if (itemIndex >= 0) {
                                                unbilled_list[orderIndex].ITEMS[itemIndex] = Object.assign({}, unbilled_list[orderIndex].ITEMS[itemIndex], updatedItem);
                                            }
                                            unbilled_list[orderIndex] = Object.assign({}, unbilled_list[orderIndex], payload.MASTER || {});
                                        }
                                    } else {
                                        failed++;
                                    }
                                },
                                error: () => failed++,
                                complete: () => {
                                    completed++;
                                    if (completed >= items.length) {
                                        setActionButtonLoading(button, false);
                                        populateOrdersTable();
                                        if (failed > 0) {
                                            toastr.warning("Some course items could not be fired.", "Course Fire", {closeButton: true, tapToDismiss: false});
                                        } else {
                                            toastr.success(courseLabel(course) + " course fired.", "Course Fire", {closeButton: true, tapToDismiss: false});
                                        }
                                    }
                                }
                            });
                        });
                    };

                    const updateKitchenStatus = (uuid, status, event, button) => {
                        if (event) {
                            event.stopPropagation();
                        }
                        if (dashboardActionBusy) {
                            return;
                        }
                        setDashboardActionBusy(true);
                        setActionButtonLoading(button, true, "Updating...");
                        $.ajax({
                            url: "/api/rms_order/order_kitchen_status_update",
                            type: "POST",
                            data: {UUID: uuid, KITCHEN_STATUS: status},
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                let success = parseInt(json.SUCCESS);
                                if (success > 0) {
                                    const index = unbilled_list.findIndex(order => order.UUID === uuid);
                                    if (index >= 0) {
                                        const items = unbilled_list[index].ITEMS || [];
                                        unbilled_list[index] = Object.assign({}, unbilled_list[index], json.RS || {});
                                        unbilled_list[index].ITEMS = items;
                                    }
                                    populateOrdersTable();
                                    toastr.success("Kitchen status updated to " + kitchenStatusLabel(status) + ".", "KOT", {closeButton: true, tapToDismiss: false});
                                } else {
                                    toastr.error(json.MESSAGE || json.MASSAGE || "Kitchen status update failed!", "KOT", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            error: () => {
                                toastr.error("Kitchen status update failed!", "KOT", {closeButton: true, tapToDismiss: false});
                            },
                            complete: () => {
                                setActionButtonLoading(button, false);
                                setDashboardActionBusy(false);
                            }
                        });
                    };

                    const updateKitchenItemStatus = (itemId, status, event, button) => {
                        if (event) {
                            event.stopPropagation();
                        }
                        if (dashboardActionBusy) {
                            return;
                        }
                        setDashboardActionBusy(true);
                        setActionButtonLoading(button, true, "Updating...");
                        $.ajax({
                            url: "/api/rms_order/order_item_kitchen_status_update",
                            type: "POST",
                            data: {ITEM_ID: itemId, KITCHEN_STATUS: status},
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                if (parseInt(json.SUCCESS) > 0) {
                                    const payload = json.RS || {};
                                    const updatedItem = payload.ITEM || {};
                                    const updatedMaster = payload.MASTER || {};
                                    const orderIndex = unbilled_list.findIndex(order => parseInt(order.ID) === parseInt(updatedItem.MASTER_ID));
                                    if (orderIndex >= 0) {
                                        const itemIndex = (unbilled_list[orderIndex].ITEMS || []).findIndex(item => parseInt(item.ID) === parseInt(updatedItem.ID));
                                        if (itemIndex >= 0) {
                                            unbilled_list[orderIndex].ITEMS[itemIndex] = Object.assign({}, unbilled_list[orderIndex].ITEMS[itemIndex], updatedItem);
                                        }
                                        unbilled_list[orderIndex] = Object.assign({}, unbilled_list[orderIndex], updatedMaster);
                                    }
                                    populateOrdersTable();
                                    toastr.success("Item kitchen status updated to " + kitchenStatusLabel(status) + ".", "KOT", {closeButton: true, tapToDismiss: false});
                                } else {
                                    toastr.error(json.MESSAGE || json.MASSAGE || "Item status update failed!", "KOT", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            error: () => {
                                toastr.error("Item status update failed!", "KOT", {closeButton: true, tapToDismiss: false});
                            },
                            complete: () => {
                                setActionButtonLoading(button, false);
                                setDashboardActionBusy(false);
                            }
                        });
                    };

                    const moneyText = (amount) => "₹" + parseFloat(amount || 0).toFixed(2);

                    const updateUnbilledSidebarSummary = () => {
                        const tableId = parseInt($("#table_id").val() || 0);
                        const table = tableMaster.find(row => parseInt(row.ID) === tableId) || {};
                        const tableName = table.TABLE_NAME || table.TABLE_NUMBER || (tableId > 0 ? "Table #" + tableId : "Table");
                        const section = table.SECTION ? " - " + table.SECTION : "";
                        const kotCount = unbilled_list.length;
                        const itemCount = unbilled_list.reduce((sum, order) => sum + parseFloat(order.ITEM_COUNT || 0), 0);
                        const amount = unbilled_list.reduce((sum, order) => sum + parseFloat(order.GRAND_TOTAL || 0), 0);
                        $("#unbilled_table_title").text(tableName);
                        $("#unbilled_table_subtitle").text(kotCount + " KOT" + (kotCount === 1 ? "" : "s") + section);
                        $("#unbilled_metric_kot").text(kotCount);
                        $("#unbilled_metric_items").text(itemCount);
                        $("#unbilled_metric_amount").text(moneyText(amount));
                        $("#unbilled_metric_selected").text(moneyText(0));
                        $("#unbilled_kot_count_badge").text(kotCount + " KOT" + (kotCount === 1 ? "" : "s"));
                    };

                    function populateOrdersTable() {
                        const tbody = $('#manage_unbilled_order_table tbody');
                        tbody.empty();
                        updateUnbilledSidebarSummary();

                        if (unbilled_list.length === 0) {
                            tbody.append(`
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">No unbilled orders found</td>
                </tr>
            `);
                            return;
                        }
                        $("#select_all_kot_orders").prop("checked", false);

                        $.each(unbilled_list, function (index, order) {
                            const kitchenStatus = order.KITCHEN_STATUS || "SENT_TO_KITCHEN";
                                    const allowEdit = parseInt(rmsSettings.ALLOW_EDIT_AFTER_KOT_SENT ?? 1) > 0;
                                    const allowDelete = parseInt(rmsSettings.ALLOW_ITEM_DELETE_AFTER_KOT_SENT ?? 1) > 0;
                            // Create main order row
                            const row = $('<tr>').addClass('order-header').html(`
            <td class="text-center"><input type="checkbox" class="kot-order-select" value="${order.ID}"></td>
            <td class="text-center">${index + 1}</td>
            <td>${RmsOrderTime.format(RmsOrderTime.createdOn(order), rmsTimeZone)}</td>
            <td>${order.VCH_TYPE}</td>
            <td>${order.VCH_NO}</td>
            <td>${kitchenStatusBadge(kitchenStatus)}</td>
            <td class="text-end">${order.ITEM_COUNT}</td>
            <td class="text-end">₹${parseFloat(order.GRAND_TOTAL).toFixed(2)}</td>
            <td class="text-center">
                <div class="action-menu">
                    <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'>
                        <i class="fas fa-ellipsis-v"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="print_kot('${order.UUID}')"><i class="fas fa-print me-2"></i>Print KOT</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenStatus('${order.UUID}', 'SENT_TO_KITCHEN', event, this)"><i class="fas fa-paper-plane me-2"></i>Sent to Kitchen</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenStatus('${order.UUID}', 'PREPARING', event, this)"><i class="fas fa-fire me-2"></i>Preparing</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenStatus('${order.UUID}', 'READY', event, this)"><i class="fas fa-bell me-2"></i>Ready</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenStatus('${order.UUID}', 'SERVED', event, this)"><i class="fas fa-check me-2"></i>Served</a></li>
                        ${allowEdit ? `<li><a href="/order/update/${order.UUID}" class="dropdown-item"><i class="fas fa-edit me-2"></i>Update Order</a></li>` : ''}
                        ${allowDelete ? `<li><a href="javascript:void(0);" class="dropdown-item" onclick="cancelOrder('${order.UUID}', event, this)"><i class="fas fa-trash-alt me-2"></i>Delete Order</a></li>` : ''}
                    </ul>
                </div>
            </td>
        `);

                            // Create order details row
                            const detailsRow = $('<tr>').addClass('order-details-row').html(`
            <td colspan="9">
                <div class="order-content">
                    ${courseFireBar(order)}
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th class="text-center">Bill</th>
                                    <th>Item Name</th>
                                    <th class="text-center">Course</th>
                                    <th class="text-center">Quantity</th>
                                    <th class="text-center">Split Qty</th>
                                    <th class="text-center">Kitchen</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${order.ITEMS.map(item => `
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" class="kot-item-select" value="${item.ID}" data-max-qty="${parseFloat(item.QNTY_BILLED || item.QNTY || 0)}" data-item-total="${parseFloat(item.ITEM_TOTAL || item.TOTAL_AMOUNT || 0)}">
                                        </td>
                                        <td>
                                            <div>${escapeHtml(item.ITEM_NAME)}</div>
                                            ${item.DESCRIPTION ? `<div class="small text-muted">${escapeHtml(item.DESCRIPTION).replace(/\n/g, "<br>")}</div>` : ``}
                                        </td>
                                        <td class="text-center">${courseBadge(item.COURSE_NAME)}</td>
                                        <td class="text-center">
                                            <div class="d-inline-flex align-items-center justify-content-center gap-2">
                                                ${allowDelete ? `<button type="button" class="btn btn-sm btn-outline-warning rms-outline-button p-0 lh-1 d-flex align-items-center justify-content-center" onclick="decreaseKotItemQty(${item.ID}, ${parseFloat(item.QNTY_BILLED || item.QNTY || 0)}, event, this)" title="Decrease Qty" style="width: 22px; height: 22px;"><i class="fas fa-minus" style="font-size: 10px;"></i></button>` : ''}
                                                <span class="fw-bold" style="min-width: 30px;">${item.QNTY_BILLED} ${item.UNIT}</span>
                                                ${allowEdit ? `<button type="button" class="btn btn-sm btn-outline-success rms-outline-button p-0 lh-1 d-flex align-items-center justify-content-center" onclick="increaseKotItemQty('${order.UUID}', ${item.ID}, ${parseFloat(item.QNTY_BILLED || item.QNTY || 0)}, event, this)" title="Increase Qty" style="width: 22px; height: 22px;"><i class="fas fa-plus" style="font-size: 10px;"></i></button>` : ''}
                                            </div>
                                            ${allowDelete ? `
                                            <div class="mt-1">
                                                <a href="javascript:void(0);" class="small text-danger text-decoration-none" onclick="cancelKotItem(${item.ID}, event, this)"><i class="fas fa-times me-1"></i>Cancel</a>
                                            </div>
                                            ` : ''}
                                        </td>
                                        <td class="text-center">
                                            <input type="number" class="form-control form-control-sm text-center kot-item-split-qty" value="${parseFloat(item.QNTY_BILLED || item.QNTY || 0)}" min="0.001" max="${parseFloat(item.QNTY_BILLED || item.QNTY || 0)}" step="0.001" data-item-id="${item.ID}" data-original-total="${parseFloat(item.ITEM_TOTAL || item.TOTAL_AMOUNT || 0)}">
                                        </td>
                                        <td class="text-center">
                                            ${kitchenStatusBadge(item.KITCHEN_STATUS || kitchenStatus)}
                                            <div class="dropdown mt-1">
                                                <a href="javascript:void(0);" class="small dropdown-toggle text-decoration-none" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'>Actions</a>
                                                <ul class="dropdown-menu shadow">
                                                    <li><h6 class="dropdown-header">Kitchen Status</h6></li>
                                                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenItemStatus(${item.ID}, 'SENT_TO_KITCHEN', event, this)">Sent to Kitchen</a></li>
                                                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenItemStatus(${item.ID}, 'PREPARING', event, this)">Preparing</a></li>
                                                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenItemStatus(${item.ID}, 'READY', event, this)">Ready</a></li>
                                                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenItemStatus(${item.ID}, 'SERVED', event, this)">Served</a></li>
                                                </ul>
                                            </div>
                                        </td>
                                        <td class="text-end">₹${parseFloat(item.PRICE).toFixed(2)}</td>
                                        <td class="text-end">₹${parseFloat(item.ITEM_TOTAL).toFixed(2)}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            </td>
        `);

                            // Append rows to table
                            tbody.append(row);
                            tbody.append(detailsRow);

                            // Add click event to toggle order details
                            row.on('click', function () {
                                $(this).next().find('.order-content').toggleClass('active');
                            });
                            row.find('.kot-order-select').on('click', function (event) {
                                event.stopPropagation();
                            });
                            detailsRow.find('.kot-item-select, .kot-item-split-qty, .dropdown').on('click change', function (event) {
                                event.stopPropagation();
                            });
                            detailsRow.find('.kot-item-select, .kot-item-split-qty').on('change input', refreshSplitSelectionSummary);
                            row.find('.action-menu').on('click', function (event) {
                                event.stopPropagation();
                            });
                        });
                        refreshSplitSelectionSummary();
                        $("#unbilled_order_sidebar").offcanvas("show");
                    }

                    const cancelOrder = (uuid, event, button) => {
                        if (event) {
                            event.stopPropagation();
                        }
                        if (dashboardActionBusy) {
                            return;
                        }

                        let requireReason = parseInt(rmsSettings.REQUIRE_REASON_FOR_VOID_CANCEL_DISCOUNT_PRICE_OVERRIDE || 0) > 0;
                        Swal.fire({
                            title: "Cancel this KOT?",
                            html: `
                <p class="text-muted mb-2">This will remove the unbilled order from the table.</p>
                <textarea class="form-control" id="kot_cancel_reason" rows="3" placeholder="Cancel reason ${requireReason ? '(Required)' : '(Optional)'}"></textarea>
            `,
                            icon: "warning",
                            showCancelButton: true,
                            confirmButtonText: "Cancel KOT",
                            cancelButtonText: "Keep Order",
                            confirmButtonColor: "#d33",
                            preConfirm: () => {
                                let reason = $("#kot_cancel_reason").val().trim();
                                if (requireReason && !reason) {
                                    Swal.showValidationMessage("Cancel reason is required");
                                    return false;
                                }
                                return reason;
                            }
                        }).then((result) => {
                            if (!result.isConfirmed) {
                                return;
                            }

                            requestManagerApproval("Approve KOT cancellation").then(pin => {
                                if (pin === null) {
                                    return;
                                }
                                setDashboardActionBusy(true);
                                setActionButtonLoading(button, true, "Cancelling...");
                                $.ajax({
                                    url: "/api/rms_order/order_cancel",
                                    type: "POST",
                                    data: {UUID: uuid, CANCEL_REASON: result.value, MANAGER_PIN: pin || ""},
                                    headers: rmsHeaders(),
                                    success: (resp) => {
                                        let json = parseApiResponse(resp);
                                        let success = parseInt(json.SUCCESS);
                                        if (success > 0) {
                                            let tableId = parseInt($("#table_id").val()) || 0;
                                            unbilled_list = unbilled_list.filter(order => order.UUID !== uuid);
                                            populateOrdersTable();
                                            load_table_master();
                                            if (tableId > 0) {
                                                viewRoomDetails(tableId);
                                            }
                                            toastr.success("KOT cancelled successfully!", "Success", {closeButton: true, tapToDismiss: false});
                                            let cancelPrintUrl = json.CANCELLATION_PRINT_URL || json.PRINT_URL;
                                            if (!cancelPrintUrl && uuid) {
                                                cancelPrintUrl = "/print_action/kot/<?= Session::getCompanyUUID() ?>/" + encodeURIComponent(uuid) + "?cancelled=1";
                                            }
                                            printCancellationKot(json, cancelPrintUrl);
                                        } else {
                                            toastr.error(json.MESSAGE || json.MASSAGE || "KOT cancel failed!", "Failed", {closeButton: true, tapToDismiss: false});
                                        }
                                    },
                                    error: () => {
                                        toastr.error("KOT cancel failed!", "Failed", {closeButton: true, tapToDismiss: false});
                                    },
                                    complete: () => {
                                        setActionButtonLoading(button, false);
                                        setDashboardActionBusy(false);
                                    }
                                });
                            });
                        });
                    };

                    const increaseKotItemQty = (uuid, itemId, originalQty, event, button) => {
                        if (event) {
                            event.stopPropagation();
                        }
                        if (dashboardActionBusy) {
                            return;
                        }
                        if (!itemId) {
                            window.location.href = '/order/update/' + uuid;
                            return;
                        }

                        Swal.fire({
                            title: "Increase Item Quantity?",
                            html: `
                <div class="text-start">
                    <div class="bg-light border rounded px-3 py-2 mb-3 d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-secondary">Current Quantity:</span>
                        <span class="fw-bolder fs-4 text-dark">${originalQty}</span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted small text-uppercase" for="kot_item_increase_qty">Quantity to Add <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fas fa-plus-circle text-success"></i></span>
                            <input type="number" id="kot_item_increase_qty" class="form-control form-control-lg" min="0.001" step="1" value="1" placeholder="Enter quantity to add">
                        </div>
                    </div>
                </div>
            `,
                            icon: "question",
                            showCancelButton: true,
                            confirmButtonText: "Increase Qty & Print KOT",
                            cancelButtonText: "Close",
                            confirmButtonColor: "#28a745",
                            preConfirm: () => {
                                let qtyToAdd = parseFloat($("#kot_item_increase_qty").val() || 0);
                                if (qtyToAdd <= 0) {
                                    Swal.showValidationMessage("Quantity to add must be greater than <b>0</b>");
                                    return false;
                                }
                                return {qtyToAdd};
                            }
                        }).then((result) => {
                            if (!result.isConfirmed) {
                                return;
                            }

                            requestManagerApproval("Approve Item Quantity Increase").then(pin => {
                                if (pin === null) {
                                    return;
                                }
                                setDashboardActionBusy(true);
                                setActionButtonLoading(button, true, "Updating...");
                                $.ajax({
                                    url: "/api/rms_order/order_item_increase",
                                    type: "POST",
                                    data: {ID: itemId, ADD_QNTY: result.value.qtyToAdd, MANAGER_PIN: pin || ""},
                                    headers: rmsHeaders(),
                                    success: (resp) => {
                                        let json = parseApiResponse(resp);
                                        let success = parseInt(json.SUCCESS);
                                        if (success > 0) {
                                            let tableId = parseInt($("#table_id").val()) || 0;
                                            const payload = json.RS || {};
                                            if (payload.ID) {
                                                const orderIndex = unbilled_list.findIndex(order => parseInt(order.ID) === parseInt(payload.ID));
                                                if (orderIndex >= 0) {
                                                    const oldItems = unbilled_list[orderIndex].ITEMS || [];
                                                    unbilled_list[orderIndex] = Object.assign({}, unbilled_list[orderIndex], payload);
                                                    const itemIndex = oldItems.findIndex(i => parseInt(i.ID) === parseInt(itemId));
                                                    if (itemIndex >= 0) {
                                                        oldItems[itemIndex].QNTY_BILLED = (parseFloat(oldItems[itemIndex].QNTY_BILLED || 0) + result.value.qtyToAdd);
                                                        oldItems[itemIndex].ITEM_TOTAL = (parseFloat(oldItems[itemIndex].PRICE || 0) * oldItems[itemIndex].QNTY_BILLED);
                                                    }
                                                    unbilled_list[orderIndex].ITEMS = oldItems;
                                                }
                                            }
                                            if (tableId > 0) {
                                                viewRoomDetails(tableId);
                                            }
                                            populateOrdersTable();
                                            load_table_master();
                                            toastr.success("Item quantity increased successfully!", "Success", {closeButton: true, tapToDismiss: false});
                                            let printUrl = json.KOT_PRINT_URL || json.PRINT_URL || ("/print_action/kot/<?= Session::getCompanyUUID() ?>/" + encodeURIComponent(uuid));
                                            const openBrowserWindow = () => {
                                                window.open(printUrl, "kotPrint" + Date.now(), "width=1000,height=600,scrollbars=yes");
                                            };
                                            if (window.NativePrinter && NativePrinter.isConfiguredForHardware() && json.PRINT_DATA) {
                                                NativePrinter.printKot(json.PRINT_DATA, {}).then(res => {
                                                    if (res && res.success) {
                                                        toastr.success("KOT printed successfully via " + (res.method || "Thermal Printer") + "!", "Printer");
                                                    } else if (res && res.fallback) {
                                                        openBrowserWindow();
                                                    }
                                                }).catch((err) => {
                                                    NativePrinter.showPrinterNotConnectedAlert(err);
                                                    openBrowserWindow();
                                                });
                                            } else {
                                                openBrowserWindow();
                                            }
                                        } else {
                                            toastr.error(json.MESSAGE || json.MASSAGE || "Item quantity increase failed!", "Failed", {closeButton: true, tapToDismiss: false});
                                        }
                                    },
                                    error: () => {
                                        toastr.error("Item quantity increase failed!", "Failed", {closeButton: true, tapToDismiss: false});
                                    },
                                    complete: () => {
                                        setActionButtonLoading(button, false);
                                        setDashboardActionBusy(false);
                                    }
                                });
                            });
                        });
                    };

                    const decreaseKotItemQty = (itemId, originalQty, event, button) => {
                        if (event) {
                            event.stopPropagation();
                        }
                        if (dashboardActionBusy) {
                            return;
                        }

                        let requireReason = parseInt(rmsSettings.REQUIRE_REASON_FOR_VOID_CANCEL_DISCOUNT_PRICE_OVERRIDE || 0) > 0;
                        Swal.fire({
                            title: "Decrease Item Quantity?",
                            html: `
                <div class="text-start">
                    <div class="bg-light border rounded px-3 py-2 mb-3 d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-secondary">Original Quantity:</span>
                        <span class="fw-bolder fs-4 text-dark">${originalQty}</span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted small text-uppercase" for="kot_item_decrease_qty">Quantity to Remove <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fas fa-minus-circle text-warning"></i></span>
                            <input type="number" id="kot_item_decrease_qty" class="form-control form-control-lg" min="0.001" max="${originalQty}" step="0.001" placeholder="Enter quantity">
                        </div>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-bold text-muted small text-uppercase" for="kot_item_decrease_reason">Reason ${requireReason ? '<span class="text-danger">*</span>' : '<span class="text-muted fw-normal">(Optional)</span>'}</label>
                        <textarea class="form-control" id="kot_item_decrease_reason" rows="2" placeholder="Briefly explain why..."></textarea>
                    </div>
                </div>
            `,
                            icon: "warning",
                            showCancelButton: true,
                            confirmButtonText: "Decrease Qty",
                            cancelButtonText: "Close",
                            confirmButtonColor: "#f39c12",
                            preConfirm: () => {
                                let qtyToRemove = parseFloat($("#kot_item_decrease_qty").val() || 0);
                                let reason = $("#kot_item_decrease_reason").val().trim();
                                if (qtyToRemove <= 0) {
                                    Swal.showValidationMessage("Quantity to remove must be greater than <b>0</b>");
                                    return false;
                                }
                                if (qtyToRemove > originalQty) {
                                    Swal.showValidationMessage(`Input Quantity <b class="text-danger fs-6 px-1">(${qtyToRemove})</b> cannot exceed Original Quantity <b class="text-dark fs-6 px-1">(${originalQty})</b>`);
                                    return false;
                                }
                                if (requireReason && !reason) {
                                    Swal.showValidationMessage("A reason is required to decrease quantity");
                                    return false;
                                }
                                return {qtyToRemove, reason};
                            }
                        }).then((result) => {
                            if (!result.isConfirmed) {
                                return;
                            }

                            requestManagerApproval("Approve Item Quantity Decrease").then(pin => {
                                if (pin === null) {
                                    return;
                                }
                                setDashboardActionBusy(true);
                                setActionButtonLoading(button, true, "Updating...");
                                $.ajax({
                                    url: "/api/rms_order/order_item_remove",
                                    type: "POST",
                                    data: {ID: itemId, CANCEL_QNTY: result.value.qtyToRemove, CANCEL_REASON: result.value.reason, MANAGER_PIN: pin || ""},
                                    headers: rmsHeaders(),
                                    success: (resp) => {
                                        let json = parseApiResponse(resp);
                                        let success = parseInt(json.SUCCESS);
                                        if (success > 0) {
                                            let tableId = parseInt($("#table_id").val()) || 0;
                                            const payload = json.RS || {};
                                            const updatedItem = payload.ITEM || {};
                                            const updatedMaster = payload.MASTER || {};

                                            // Handle both partial decrease and full removal depending on what API returns
                                            if (updatedMaster.ID) {
                                                const orderIndex = unbilled_list.findIndex(order => parseInt(order.ID) === parseInt(updatedMaster.ID));
                                                if (orderIndex >= 0) {
                                                    const items = unbilled_list[orderIndex].ITEMS || [];
                                                    unbilled_list[orderIndex] = Object.assign({}, unbilled_list[orderIndex], updatedMaster);

                                                    if (updatedItem.ID && parseFloat(updatedItem.QNTY_BILLED || 0) > 0) {
                                                        // Item still exists but with reduced qty
                                                        const itemIndex = items.findIndex(i => parseInt(i.ID) === parseInt(updatedItem.ID));
                                                        if (itemIndex >= 0) {
                                                            items[itemIndex] = Object.assign({}, items[itemIndex], updatedItem);
                                                        }
                                                        unbilled_list[orderIndex].ITEMS = items;
                                                    } else {
                                                        // Item was fully removed
                                                        unbilled_list[orderIndex].ITEMS = items.filter(i => parseInt(i.ID) !== itemId);
                                                    }

                                                    // Remove order if no items left
                                                    if (unbilled_list[orderIndex].ITEMS.length === 0) {
                                                        unbilled_list.splice(orderIndex, 1);
                                                    }
                                                }
                                            } else {
                                                // Fallback if API response format is unexpected
                                                if (tableId > 0) {
                                                    viewRoomDetails(tableId);
                                                }
                                            }

                                            populateOrdersTable();
                                            load_table_master();
                                            toastr.success("Item quantity decreased successfully!", "Success", {closeButton: true, tapToDismiss: false});
                                            let cancelPrintUrl = json.CANCELLATION_PRINT_URL || json.PRINT_URL;
                                            if (!cancelPrintUrl && updatedMaster && updatedMaster.UUID) {
                                                cancelPrintUrl = "/print_action/kot/<?= Session::getCompanyUUID() ?>/" + encodeURIComponent(updatedMaster.UUID) + "?cancelled=1&item_id=" + itemId;
                                            }
                                            printCancellationKot(json, cancelPrintUrl);
                                        } else {
                                            toastr.error(json.MESSAGE || json.MASSAGE || "Item quantity decrease failed!", "Failed", {closeButton: true, tapToDismiss: false});
                                        }
                                    },
                                    error: () => {
                                        toastr.error("Item quantity decrease failed!", "Failed", {closeButton: true, tapToDismiss: false});
                                    },
                                    complete: () => {
                                        setActionButtonLoading(button, false);
                                        setDashboardActionBusy(false);
                                    }
                                });
                            });
                        });
                    };

                    const cancelKotItem = (itemId, event, button) => {
                        if (event) {
                            event.stopPropagation();
                        }
                        if (dashboardActionBusy) {
                            return;
                        }

                        let requireReason = parseInt(rmsSettings.REQUIRE_REASON_FOR_VOID_CANCEL_DISCOUNT_PRICE_OVERRIDE || 0) > 0;
                        Swal.fire({
                            title: "Cancel this Item?",
                            html: `
                <p class="text-muted mb-2">This will completely remove the item from the KOT.</p>
                <textarea class="form-control" id="kot_item_cancel_reason" rows="3" placeholder="Cancel reason ${requireReason ? '(Required)' : '(Optional)'}"></textarea>
            `,
                            icon: "warning",
                            showCancelButton: true,
                            confirmButtonText: "Cancel Item",
                            cancelButtonText: "Keep Item",
                            confirmButtonColor: "#d33",
                            preConfirm: () => {
                                let reason = $("#kot_item_cancel_reason").val().trim();
                                if (requireReason && !reason) {
                                    Swal.showValidationMessage("Cancel reason is required");
                                    return false;
                                }
                                return reason;
                            }
                        }).then((result) => {
                            if (!result.isConfirmed) {
                                return;
                            }

                            requestManagerApproval("Approve Item cancellation").then(pin => {
                                if (pin === null) {
                                    return;
                                }
                                setDashboardActionBusy(true);
                                setActionButtonLoading(button, true, "Cancelling...");
                                $.ajax({
                                    url: "/api/rms_order/order_item_remove",
                                    type: "POST",
                                    data: {ID: itemId, CANCEL_REASON: result.value, MANAGER_PIN: pin || ""},
                                    headers: rmsHeaders(),
                                    success: (resp) => {
                                        let json = parseApiResponse(resp);
                                        let success = parseInt(json.SUCCESS);
                                        if (success > 0) {
                                            let tableId = parseInt($("#table_id").val()) || 0;
                                            const payload = json.RS || {};
                                            const updatedMaster = payload.MASTER || {};

                                            // Handle UI updates based on API response
                                            if (updatedMaster.ID) {
                                                const orderIndex = unbilled_list.findIndex(order => parseInt(order.ID) === parseInt(updatedMaster.ID));
                                                if (orderIndex >= 0) {
                                                    const items = unbilled_list[orderIndex].ITEMS || [];
                                                    unbilled_list[orderIndex] = Object.assign({}, unbilled_list[orderIndex], updatedMaster);

                                                    // Fully removed
                                                    unbilled_list[orderIndex].ITEMS = items.filter(i => parseInt(i.ID) !== itemId);

                                                    // Remove order if no items left
                                                    if (unbilled_list[orderIndex].ITEMS.length === 0) {
                                                        unbilled_list.splice(orderIndex, 1);
                                                    }
                                                }
                                            } else {
                                                // Fallback if API response format is unexpected
                                                if (tableId > 0) {
                                                    viewRoomDetails(tableId);
                                                }
                                            }

                                            populateOrdersTable();
                                            load_table_master();
                                            toastr.success("Item cancelled successfully!", "Success", {closeButton: true, tapToDismiss: false});
                                            let cancelPrintUrl = json.CANCELLATION_PRINT_URL || json.PRINT_URL;
                                            if (!cancelPrintUrl && updatedMaster && updatedMaster.UUID) {
                                                cancelPrintUrl = "/print_action/kot/<?= Session::getCompanyUUID() ?>/" + encodeURIComponent(updatedMaster.UUID) + "?cancelled=1&item_id=" + itemId;
                                            }
                                            printCancellationKot(json, cancelPrintUrl);
                                        } else {
                                            toastr.error(json.MESSAGE || json.MASSAGE || "Item cancel failed!", "Failed", {closeButton: true, tapToDismiss: false});
                                        }
                                    },
                                    error: () => {
                                        toastr.error("Item cancel failed!", "Failed", {closeButton: true, tapToDismiss: false});
                                    },
                                    complete: () => {
                                        setActionButtonLoading(button, false);
                                        setDashboardActionBusy(false);
                                    }
                                });
                            });
                        });
                    };

                    const onlineStatusLabel = (status) => {
                        const labels = {
                            "ACCEPTED": "Accepted",
                            "PREPARING": "Preparing",
                            "READY": "Ready",
                            "DISPATCHED": "Dispatched",
                            "DELIVERED": "Delivered"
                        };
                        return labels[(status || "ACCEPTED").toString().toUpperCase()] || "Accepted";
                    };

                    const onlineStatusBadge = (status) => {
                        const normalized = (status || "ACCEPTED").toString().toUpperCase();
                        const classes = {
                            "ACCEPTED": "bg-secondary",
                            "PREPARING": "bg-warning",
                            "READY": "bg-info",
                            "DISPATCHED": "bg-primary",
                            "DELIVERED": "bg-success"
                        };
                        return `<span class="badge text-white ${classes[normalized] || "bg-secondary"}">${onlineStatusLabel(normalized)}</span>`;
                    };

                    const onlineModeLabel = (mode) => {
                        const normalized = (mode || "DELIVERY").toString().toUpperCase();
                        if (normalized === "TAKEAWAY" || normalized === "TAKE_AWAY") {
                            return "Takeaway";
                        }
                        return normalized === "DELIVERY" ? "Delivery" : "Online";
                    };

                    const onlineOrderTime = (timestamp) => {
                        timestamp = parseInt(timestamp || 0);
                        return timestamp > 0 ? new Date(timestamp * 1000).toLocaleTimeString([], {hour: "2-digit", minute: "2-digit"}) : "-";
                    };

                    const onlineExpectedReadyBadge = (order) => {
                        const expected = parseInt(order.EXPECTED_READY_ON || 0);
                        if (expected <= 0) {
                            return "";
                        }
                        const status = (order.FULFILLMENT_STATUS || "ACCEPTED").toString().toUpperCase();
                        const terminalStatuses = ["DISPATCHED", "DELIVERED"];
                        const now = Math.floor(Date.now() / 1000);
                        if (now > expected && terminalStatuses.indexOf(status) < 0) {
                            const lateMinutes = Math.max(1, Math.ceil((now - expected) / 60));
                            return `<div class="small text-danger fw-semibold">Late by ${lateMinutes} min</div>`;
                        }
                        return `<div class="small text-muted">Ready ${onlineOrderTime(expected)}</div>`;
                    };

                    const onlineOrderAmount = (order) => {
                        return parseFloat(order.GRAND_TOTAL || order.TOTAL_AMOUNT || order.TOTAL_AMOUNT_INCL_TAX || 0).toFixed(2);
                    };

                    const onlineOrderChargeInfo = (order) => {
                        const charge = parseFloat(order.EXTRA_CHARGE || 0);
                        if (charge <= 0) {
                            return "";
                        }
                        return `<div class="small text-muted">${escapeHtml(order.EXTRA_CHARGE_HEAD || "Delivery Charge")}: Rs. ${charge.toFixed(2)}</div>`;
                    };

                    const onlinePaymentBadge = (order) => {
                        const status = (order.ONLINE_PAYMENT_STATUS || "UNPAID").toString().toUpperCase();
                        const classes = {
                            "PAID": "bg-success",
                            "PARTIAL": "bg-warning",
                            "COD": "bg-info",
                            "UNPAID": "bg-secondary"
                        };
                        const mode = order.ONLINE_PAYMENT_MODE ? ` / ${escapeHtml(order.ONLINE_PAYMENT_MODE)}` : "";
                        const ref = order.ONLINE_PAYMENT_REFERENCE ? `<div class="small text-muted">${escapeHtml(order.ONLINE_PAYMENT_REFERENCE)}</div>` : "";
                        return `<span class="badge text-white ${classes[status] || "bg-secondary"}">${escapeHtml(status)}${mode}</span>${ref}`;
                    };

                    const onlineActionJsValue = (value) => {
                        return (value || "").toString().replace(/\\/g, "\\\\").replace(/'/g, "\\'");
                    };

                    const printOnlineOrderToken = (uuid) => {
                        if (!uuid) {
                            return;
                        }
                        const openFallback = () => {
                            window.open("/print_action/order_token/<?= Session::getCompanyUUID() ?>/" + encodeURIComponent(uuid), "tokenWindow" + Date.now(), "width=420,height=620,scrollbars=yes");
                        };
                        if (window.NativePrinter && NativePrinter.isConfiguredForHardware()) {
                            NativePrinter.fetchAndPrintRms('TOKEN', uuid, {}).then(res => {
                                if (res && res.success) {
                                    toastr.success("Order token printed successfully via " + (res.method || "Thermal Printer") + "!", "Printer");
                                } else if (res && res.fallback) {
                                    openFallback();
                                }
                            }).catch((err) => {
                                NativePrinter.showPrinterNotConnectedAlert(err);
                                openFallback();
                            });
                        } else {
                            openFallback();
                        }
                    };

                    const normalizeOnlineSearch = (value) => {
                        return (value || "").toString().toLowerCase().replace(/\s+/g, " ").trim();
                    };

                    const onlineOrderSearchHaystack = (order) => {
                        const items = (order.ITEMS || []).map(item => item.ITEM_NAME || "").join(" ");
                        return normalizeOnlineSearch([
                            order.VCH_NO || "",
                            order.ORDER_REFF || "",
                            order.ORDER_SOURCE || "",
                            order.BUYER_NAME || "",
                            order.BUYER_PHONE_NO || "",
                            order.DELIVERY_ADDRESS || "",
                            order.RIDER_NAME || "",
                            order.RIDER_PHONE || "",
                            order.ONLINE_PAYMENT_REFERENCE || "",
                            items
                        ].join(" "));
                    };

                    const onlineOrderMatchesFilters = (order) => {
                        const status = (order.FULFILLMENT_STATUS || "ACCEPTED").toString().toUpperCase();
                        const mode = (order.DELIVERY_MODE || "").toString().toUpperCase().replace("_", "");
                        const source = (order.ORDER_SOURCE || "Direct").toString().toUpperCase();
                        const payment = (order.ONLINE_PAYMENT_STATUS || "UNPAID").toString().toUpperCase();
                        if (onlineStatusFilter !== "ALL" && status !== onlineStatusFilter) {
                            return false;
                        }
                        if (onlineModeFilter !== "ALL" && mode !== onlineModeFilter.replace("_", "")) {
                            return false;
                        }
                        if (onlineSourceFilter !== "ALL" && source !== onlineSourceFilter.toString().toUpperCase()) {
                            return false;
                        }
                        if (onlinePaymentFilter !== "ALL" && payment !== onlinePaymentFilter) {
                            return false;
                        }
                        if (onlineSearchText !== "" && onlineOrderSearchHaystack(order).indexOf(onlineSearchText) < 0) {
                            return false;
                        }
                        return true;
                    };

                    const isOnlineOrderLate = (order) => {
                        const expected = parseInt(order.EXPECTED_READY_ON || 0);
                        const status = (order.FULFILLMENT_STATUS || "ACCEPTED").toString().toUpperCase();
                        return expected > 0 && Math.floor(Date.now() / 1000) > expected && ["DISPATCHED", "DELIVERED"].indexOf(status) < 0;
                    };

                    const onlineOrderStatuses = () => ["ACCEPTED", "PREPARING", "READY", "DISPATCHED", "DELIVERED"];

                    const nextOnlineStatus = (status) => {
                        const statuses = onlineOrderStatuses();
                        const index = statuses.indexOf((status || "ACCEPTED").toString().toUpperCase());
                        return index >= 0 && index < statuses.length - 1 ? statuses[index + 1] : "";
                    };

                    const formatDateTimeLocalFromTimestamp = (timestamp) => {
                        timestamp = parseInt(timestamp || 0);
                        if (timestamp <= 0) {
                            return "";
                        }
                        let date = new Date(timestamp * 1000);
                        date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
                        return date.toISOString().slice(0, 16);
                    };

                    const onlineOrderTable = () => {
                        const table = $("#online_order_datatable");
                        if ($.fn.DataTable.isDataTable(table[0])) {
                            return table.DataTable();
                        }
                        const columnLabels = table.find("thead th").map((_, heading) => heading.textContent.trim()).get();
                        return table.DataTable({
                            dom: 't<"rms-online-pagination"ip>',
                            ordering: false,
                            autoWidth: false,
                            pageLength: 10,
                            language: {emptyTable: "No online orders for this date"},
                            columnDefs: [{
                                targets: "_all",
                                createdCell: (cell, data, row, rowIndex, columnIndex) => {
                                    cell.dataset.label = columnLabels[columnIndex];
                                }
                            }]
                        });
                    };

                    const setOnlineStatusFilterActive = () => {
                        $("#online_status_filters button").removeClass("active").attr("aria-pressed", "false");
                        $(`#online_status_filters button[data-status="${onlineStatusFilter}"]`).addClass("active").attr("aria-pressed", "true");
                    };

                    const updateOnlineOrderCounts = () => {
                        const counts = {ALL: onlineOrders.length};
                        let orderTotal = 0;
                        onlineOrderStatuses().forEach(status => counts[status] = 0);
                        onlineOrders.forEach(order => {
                            const status = (order.FULFILLMENT_STATUS || "ACCEPTED").toString().toUpperCase();
                            counts[status] = (counts[status] || 0) + 1;
                            orderTotal += parseFloat(onlineOrderAmount(order) || 0);
                        });
                        $("#online_count_all").text(counts.ALL || 0);
                        $("#online_count_accepted").text(counts.ACCEPTED || 0);
                        $("#online_count_preparing").text(counts.PREPARING || 0);
                        $("#online_count_ready").text(counts.READY || 0);
                        $("#online_count_dispatched").text(counts.DISPATCHED || 0);
                        $("#online_count_delivered").text(counts.DELIVERED || 0);
                        $("#online_metric_preparing").text(counts.PREPARING || 0);
                        $("#online_metric_ready").text(counts.READY || 0);
                        $("#online_metric_dispatched").text(counts.DISPATCHED || 0);
                        $("#online_metric_today_total").text("Rs. " + orderTotal.toLocaleString("en-IN", {minimumFractionDigits: 2, maximumFractionDigits: 2}));
                    };

                    const publicRequestStatusBadge = (status) => {
                        status = (status || "PENDING").toString().toUpperCase();
                        const cls = status === "APPROVED" ? "bg-success" : (status === "REJECTED" ? "bg-danger" : "bg-warning");
                        return `<span class="badge ${cls}">${escapeHtml(status)}</span>`;
                    };
                    const publicRequestTypeBadge = (row) => {
                        const type = (row.REQUEST_TYPE || "ORDER").toString().toUpperCase();
                        const labels = {
                            ORDER: "Order",
                            CALL_WAITER: "Call Waiter",
                            BILL_REQUEST: "Bill Request",
                            FEEDBACK: "Feedback"
                        };
                        const classes = {
                            ORDER: "bg-primary",
                            CALL_WAITER: "bg-info",
                            BILL_REQUEST: "bg-success",
                            FEEDBACK: "bg-warning"
                        };
                        return `<span class="badge ${classes[type] || "bg-secondary"}">${escapeHtml(row.REQUEST_TYPE_LABEL || labels[type] || type)}</span>`;
                    };
                    const publicRequestTypeLabel = (row) => {
                        const labels = {
                            ORDER: "QR Order",
                            CALL_WAITER: "Call Waiter",
                            BILL_REQUEST: "Bill Request",
                            FEEDBACK: "Feedback"
                        };
                        const type = (row.REQUEST_TYPE || "ORDER").toString().toUpperCase();
                        return row.REQUEST_TYPE_LABEL || labels[type] || type;
                    };
                    const publicRequestAgeMinutes = (row) => {
                        const created = parseInt(row.CREATE_ON || 0);
                        return created > 0 ? Math.max(0, Math.floor((Date.now() / 1000 - created) / 60)) : 0;
                    };
                    const publicRequestSlaMinutes = (row) => {
                        const type = (row.REQUEST_TYPE || "ORDER").toString().toUpperCase();
                        const sla = {
                            CALL_WAITER: 2,
                            BILL_REQUEST: 3,
                            ORDER: 5,
                            FEEDBACK: 10
                        };
                        return sla[type] || 5;
                    };
                    const publicRequestIsLate = (row) => {
                        const status = (row.STATUS || "PENDING").toString().toUpperCase();
                        return status === "PENDING" && publicRequestAgeMinutes(row) >= publicRequestSlaMinutes(row);
                    };
                    const publicRequestAgeBadge = (row) => {
                        const age = publicRequestAgeMinutes(row);
                        const late = publicRequestIsLate(row);
                        return `<div class="small ${late ? "text-danger fw-semibold" : "text-muted"}">${age <= 0 ? "Just now" : age + " min"}${late ? ' <span class="badge bg-danger">Late</span>' : ""}</div>`;
                    };
                    const publicRequestSearchHaystack = (row) => {
                        const items = (row.ITEMS || []).map(item => [item.ITEM_NAME || "", item.DESCRIPTION || ""].join(" ")).join(" ");
                        return normalizeOnlineSearch([
                            row.TOKEN_NO || "",
                            row.TABLE_NAME || "",
                            row.CUSTOMER_NAME || "",
                            row.CUSTOMER_PHONE || "",
                            row.REQUEST_TYPE || "",
                            row.REQUEST_TYPE_LABEL || "",
                            row.NOTES || "",
                            row.ACTION_NOTE || "",
                            row.REJECT_REASON || "",
                            row.KOT_VCH_NO || "",
                            items
                        ].join(" "));
                    };
                    const publicRequestMatchesFilters = (row) => {
                        const status = (row.STATUS || "PENDING").toString().toUpperCase();
                        const type = (row.REQUEST_TYPE || "ORDER").toString().toUpperCase();
                        if (publicOrderStatusFilter !== "ALL" && status !== publicOrderStatusFilter) {
                            return false;
                        }
                        if (publicOrderTypeFilter !== "ALL" && type !== publicOrderTypeFilter) {
                            return false;
                        }
                        if (publicOrderUrgencyFilter === "LATE" && !publicRequestIsLate(row)) {
                            return false;
                        }
                        if (publicOrderSearchText !== "" && publicRequestSearchHaystack(row).indexOf(publicOrderSearchText) < 0) {
                            return false;
                        }
                        return true;
                    };
                    const publicOrderRequestById = (id) => {
                        id = parseInt(id || 0);
                        return publicOrderRequests.find(row => parseInt(row.ID || 0) === id) || null;
                    };
                    const publicRequestItemsDetailHtml = (row) => {
                        const items = Array.isArray(row.ITEMS) ? row.ITEMS : [];
                        if (items.length === 0) {
                            return `<div class="text-muted border rounded p-2">No items</div>`;
                        }
                        const rows = items.map(item => {
                            const qty = parseFloat(item.QNTY || item.QNTY_BILLED || 0);
                            const price = parseFloat(item.PRICE || 0);
                            const amount = parseFloat(item.TOTAL_AMOUNT || (qty * price) || 0);
                            const note = item.DESCRIPTION ? `<div class="small text-muted">${escapeHtml(item.DESCRIPTION).replace(/\n/g, "<br>")}</div>` : "";
                            return `<tr>
                <td><div class="fw-semibold">${escapeHtml(item.ITEM_NAME || "-")}</div>${note}</td>
                <td class="text-end">${qty}</td>
                <td class="text-end">Rs. ${amount.toFixed(2)}</td>
            </tr>`;
                        }).join("");
                        return `<div class="table-responsive"><table class="table table-sm border mb-0"><thead><tr><th>Item</th><th class="text-end">Qty</th><th class="text-end">Amount</th></tr></thead><tbody>${rows}</tbody></table></div>`;
                    };
                    const publicRequestPrintSlip = (id) => {
                        const row = publicOrderRequestById(id);
                        if (!row) {
                            toastr.error("QR request not found.", "QR Orders", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        const items = Array.isArray(row.ITEMS) ? row.ITEMS : [];
                        const itemRows = items.length > 0 ? items.map(item => {
                            const qty = parseFloat(item.QNTY || item.QNTY_BILLED || 0);
                            const amount = parseFloat(item.TOTAL_AMOUNT || (qty * parseFloat(item.PRICE || 0)) || 0);
                            const note = item.DESCRIPTION ? `<div class="muted">${escapeHtml(item.DESCRIPTION).replace(/\n/g, "<br>")}</div>` : "";
                            return `<tr><td>${escapeHtml(item.ITEM_NAME || "-")}${note}</td><td class="right">${qty}</td><td class="right">${amount.toFixed(2)}</td></tr>`;
                        }).join("") : `<tr><td colspan="3" class="muted">No items</td></tr>`;
                        const status = (row.STATUS || "PENDING").toString().toUpperCase();
                        const html = `
            <html>
                <head>
                    <title>${escapeHtml(row.TOKEN_NO || "QR Request")}</title>
                    <style>
                        body { font-family: Arial, sans-serif; width: 280px; margin: 0; padding: 12px; color: #111; }
                        h3 { margin: 0 0 8px; text-align: center; }
                        .line { border-top: 1px dashed #999; margin: 8px 0; }
                        .row { display: flex; justify-content: space-between; gap: 8px; margin: 3px 0; }
                        .muted { color: #555; font-size: 11px; }
                        table { width: 100%; border-collapse: collapse; font-size: 12px; }
                        th, td { padding: 3px 0; border-bottom: 1px dashed #ddd; vertical-align: top; }
                        .right { text-align: right; }
                    </style>
                </head>
                <body>
                    <h3>${escapeHtml(row.TOKEN_NO || ("QR-" + row.ID))}</h3>
                    <div class="row"><strong>Type</strong><span>${escapeHtml(row.REQUEST_TYPE_LABEL || row.REQUEST_TYPE || "Order")}</span></div>
                    <div class="row"><strong>Status</strong><span>${escapeHtml(status)}</span></div>
                    <div class="row"><strong>Table</strong><span>${escapeHtml(row.TABLE_NAME || "-")}</span></div>
                    <div class="row"><strong>Customer</strong><span>${escapeHtml(row.CUSTOMER_NAME || "Customer")}</span></div>
                    <div class="row"><strong>Phone</strong><span>${escapeHtml(row.CUSTOMER_PHONE || "-")}</span></div>
                    <div class="row"><strong>Time</strong><span>${escapeHtml(onlineOrderTime(row.CREATE_ON))}</span></div>
                    <div class="line"></div>
                    <table><thead><tr><th>Item</th><th class="right">Qty</th><th class="right">Amt</th></tr></thead><tbody>${itemRows}</tbody></table>
                    ${row.NOTES ? `<div class="line"></div><div><strong>Note</strong><div>${escapeHtml(row.NOTES).replace(/\n/g, "<br>")}</div></div>` : ""}
                    ${row.ACTION_NOTE ? `<div class="line"></div><div><strong>Action</strong><div>${escapeHtml(row.ACTION_NOTE).replace(/\n/g, "<br>")}</div></div>` : ""}
                    ${row.REJECT_REASON ? `<div class="line"></div><div><strong>Reject</strong><div>${escapeHtml(row.REJECT_REASON).replace(/\n/g, "<br>")}</div></div>` : ""}
                    <div class="line"></div>
                </body>
            </html>
        `;
                        const printWindow = window.open("", "qrRequestPrint" + Date.now(), "width=360,height=640,scrollbars=yes");
                        if (!printWindow) {
                            toastr.error("Popup blocked. Allow popups to print QR slip.", "QR Orders", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        printWindow.document.open();
                        printWindow.document.write(html);
                        printWindow.document.close();
                        printWindow.focus();
                        setTimeout(() => printWindow.print(), 300);
                    };
                    const csvValue = (value) => {
                        value = (value || "").toString().replace(/\r?\n/g, " ");
                        return `"${value.replace(/"/g, '""')}"`;
                    };
                    const exportPublicOrderRequestsCsv = () => {
                        if (!Array.isArray(publicOrderRequests) || publicOrderRequests.length === 0) {
                            toastr.info("No QR requests to export.", "QR Orders", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        const headers = ["Token", "Time", "Type", "Table", "Customer", "Phone", "Status", "Age Min", "Late", "Items", "Total", "Notes", "Action Note", "Reject Reason", "KOT"];
                        const rows = publicOrderRequests.map(row => {
                            const items = (row.ITEMS || []).map(item => `${item.ITEM_NAME || "-"} x ${parseFloat(item.QNTY || item.QNTY_BILLED || 0)}${item.DESCRIPTION ? " (" + item.DESCRIPTION + ")" : ""}`).join("; ");
                            return [
                                row.TOKEN_NO || ("QR-" + row.ID),
                                onlineOrderTime(row.CREATE_ON),
                                row.REQUEST_TYPE_LABEL || row.REQUEST_TYPE || "Order",
                                row.TABLE_NAME || "",
                                row.CUSTOMER_NAME || "",
                                row.CUSTOMER_PHONE || "",
                                row.STATUS || "PENDING",
                                publicRequestAgeMinutes(row),
                                publicRequestIsLate(row) ? "YES" : "NO",
                                items,
                                parseFloat(row.TOTAL_AMOUNT || 0).toFixed(2),
                                row.NOTES || "",
                                row.ACTION_NOTE || "",
                                row.REJECT_REASON || "",
                                row.KOT_VCH_NO || ""
                            ].map(csvValue).join(",");
                        });
                        const csv = [headers.map(csvValue).join(",")].concat(rows).join("\n");
                        const blob = new Blob([csv], {type: "text/csv;charset=utf-8;"});
                        const url = URL.createObjectURL(blob);
                        const link = document.createElement("a");
                        link.href = url;
                        link.download = "qr_requests_" + ($("#online_order_date").val() || "today") + ".csv";
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);
                        URL.revokeObjectURL(url);
                    };
                    const showPublicOrderRequestDetails = (id) => {
                        const row = publicOrderRequestById(id);
                        if (!row) {
                            toastr.error("QR request not found.", "QR Orders", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        const status = (row.STATUS || "PENDING").toString().toUpperCase();
                        const requestType = (row.REQUEST_TYPE || "ORDER").toString().toUpperCase();
                        const pendingActions = status === "PENDING" ? `
            <div class="d-flex justify-content-end gap-2 mt-3">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="qr_detail_print_btn">Print</button>
                <button type="button" class="btn btn-sm btn-success" id="qr_detail_approve_btn">${requestType === "ORDER" ? "Approve" : "Mark Done"}</button>
                <button type="button" class="btn btn-sm btn-outline-danger" id="qr_detail_reject_btn">Reject</button>
            </div>` : `<div class="d-flex justify-content-end gap-2 mt-3"><button type="button" class="btn btn-sm btn-outline-secondary" id="qr_detail_print_btn">Print</button></div>`;
                        const actionNote = row.ACTION_NOTE ? `<div class="small text-success mt-2"><strong>Action:</strong> ${escapeHtml(row.ACTION_NOTE).replace(/\n/g, "<br>")}</div>` : "";
                        const rejectNote = row.REJECT_REASON ? `<div class="small text-danger mt-2"><strong>Reject:</strong> ${escapeHtml(row.REJECT_REASON).replace(/\n/g, "<br>")}</div>` : "";
                        Swal.fire({
                            title: escapeHtml(row.TOKEN_NO || ("QR-" + row.ID)),
                            width: 820,
                            showConfirmButton: false,
                            showCloseButton: true,
                            html: `
                <div class="text-start">
                    <div class="row g-2 mb-3">
                        <div class="col-md-4"><div class="small text-muted">Type</div>${publicRequestTypeBadge(row)}</div>
                        <div class="col-md-4"><div class="small text-muted">Status</div>${publicRequestStatusBadge(status)}</div>
                        <div class="col-md-4"><div class="small text-muted">Age</div>${publicRequestAgeBadge(row)}</div>
                        <div class="col-md-4"><div class="small text-muted">Table</div><div class="fw-semibold">${escapeHtml(row.TABLE_NAME || "-")}</div></div>
                        <div class="col-md-4"><div class="small text-muted">Customer</div><div class="fw-semibold">${escapeHtml(row.CUSTOMER_NAME || "Customer")}</div></div>
                        <div class="col-md-4"><div class="small text-muted">Phone</div><div class="fw-semibold">${escapeHtml(row.CUSTOMER_PHONE || "-")}</div></div>
                    </div>
                    ${publicRequestItemsDetailHtml(row)}
                    ${row.NOTES ? `<div class="mt-3"><div class="small text-muted">Customer note</div><div>${escapeHtml(row.NOTES).replace(/\n/g, "<br>")}</div></div>` : ""}
                    ${actionNote}${rejectNote}
                    ${pendingActions}
                </div>
            `,
                            didOpen: () => {
                                $("#qr_detail_print_btn").on("click", function () {
                                    publicRequestPrintSlip(parseInt(row.ID));
                                });
                                $("#qr_detail_approve_btn").on("click", function () {
                                    Swal.close();
                                    approvePublicOrderRequest(parseInt(row.ID), this, requestType);
                                });
                                $("#qr_detail_reject_btn").on("click", function () {
                                    Swal.close();
                                    rejectPublicOrderRequest(parseInt(row.ID), this);
                                });
                            }
                        });
                    };
                    const updatePublicRequestSummaryBadges = () => {
                        const counts = {
                            PENDING: 0,
                            LATE: 0,
                            ORDER: 0,
                            CALL_WAITER: 0,
                            BILL_REQUEST: 0,
                            FEEDBACK: 0
                        };
                        publicOrderRequests.forEach(row => {
                            const status = (row.STATUS || "PENDING").toString().toUpperCase();
                            const type = (row.REQUEST_TYPE || "ORDER").toString().toUpperCase();
                            if (status === "PENDING") {
                                counts.PENDING += 1;
                            }
                            if (publicRequestIsLate(row)) {
                                counts.LATE += 1;
                            }
                            if (counts.hasOwnProperty(type)) {
                                counts[type] += 1;
                            }
                        });
                        $("#qr_count_pending").text(counts.PENDING);
                        $("#qr_count_late").text(counts.LATE);
                        $("#qr_count_order").text(counts.ORDER);
                        $("#qr_count_waiter").text(counts.CALL_WAITER);
                        $("#qr_count_bill").text(counts.BILL_REQUEST);
                        $("#qr_count_feedback").text(counts.FEEDBACK);
                        $("#online_metric_pending_qr").text(counts.PENDING);
                        $("#online_metric_late_qr").text(counts.LATE);
                        let activeSummary = "";
                        if (publicOrderStatusFilter === "PENDING" && publicOrderTypeFilter === "ALL") {
                            activeSummary = publicOrderUrgencyFilter === "LATE" ? "LATE" : "PENDING";
                        } else if (publicOrderStatusFilter === "ALL" && publicOrderUrgencyFilter === "ALL") {
                            activeSummary = publicOrderTypeFilter;
                        }
                        $("#qr_request_summary_badges [data-qr-summary]").each(function () {
                            $(this).attr("aria-pressed", String($(this).data("qr-summary") === activeSummary));
                        });
                    };
                    const applyQrSummaryFilter = (summary) => {
                        summary = (summary || "").toString().toUpperCase();
                        publicOrderSearchText = "";
                        $("#qr_request_search").val("");
                        if (summary === "PENDING") {
                            publicOrderStatusFilter = "PENDING";
                            publicOrderTypeFilter = "ALL";
                            publicOrderUrgencyFilter = "ALL";
                        } else if (summary === "LATE") {
                            publicOrderStatusFilter = "PENDING";
                            publicOrderTypeFilter = "ALL";
                            publicOrderUrgencyFilter = "LATE";
                        } else if (["ORDER", "CALL_WAITER", "BILL_REQUEST", "FEEDBACK"].includes(summary)) {
                            publicOrderStatusFilter = "ALL";
                            publicOrderTypeFilter = summary;
                            publicOrderUrgencyFilter = "ALL";
                        }
                        $("#qr_request_status_filter").val(publicOrderStatusFilter);
                        $("#qr_request_type_filter").val(publicOrderTypeFilter);
                        $("#qr_request_urgency_filter").val(publicOrderUrgencyFilter);
                        render_public_order_requests();
                    };
                    const updatePublicOrderMainBadge = (pending) => {
                        const button = $("#online_order_btn");
                        let badge = button.find(".qr-live-badge");
                        if (pending > 0 && badge.length === 0) {
                            button.append(' <span class="badge bg-danger ms-1 qr-live-badge">0</span>');
                            badge = button.find(".qr-live-badge");
                        }
                        if (pending > 0) {
                            badge.text(pending);
                        } else {
                            badge.remove();
                        }
                    };
                    const syncTableQrCountsFromRequests = () => {
                        if (!Array.isArray(tableMaster) || tableMaster.length === 0) {
                            return;
                        }
                        const counts = {};
                        publicOrderRequests.forEach(row => {
                            const status = (row.STATUS || "PENDING").toString().toUpperCase();
                            const tableId = parseInt(row.TABLE_ID || 0);
                            if (status !== "PENDING" || tableId <= 0) {
                                return;
                            }
                            if (!counts[tableId]) {
                                counts[tableId] = {PENDING_QR_COUNT: 0, QR_ORDER_COUNT: 0, QR_SERVICE_COUNT: 0, QR_LATE_COUNT: 0};
                            }
                            counts[tableId].PENDING_QR_COUNT += 1;
                            if ((row.REQUEST_TYPE || "ORDER").toString().toUpperCase() === "ORDER") {
                                counts[tableId].QR_ORDER_COUNT += 1;
                            } else {
                                counts[tableId].QR_SERVICE_COUNT += 1;
                            }
                            if (publicRequestIsLate(row)) {
                                counts[tableId].QR_LATE_COUNT += 1;
                            }
                        });
                        tableMaster = tableMaster.map(table => {
                            const tableId = parseInt(table.ID || 0);
                            const summary = counts[tableId] || {PENDING_QR_COUNT: 0, QR_ORDER_COUNT: 0, QR_SERVICE_COUNT: 0, QR_LATE_COUNT: 0};
                            return Object.assign({}, table, summary);
                        });
                        all_table_tab_setup();
                    };
                    const playPublicOrderAlertSound = () => {
                        try {
                            const AudioContext = window.AudioContext || window.webkitAudioContext;
                            if (!AudioContext) {
                                return;
                            }
                            publicOrderSoundContext = publicOrderSoundContext || new AudioContext();
                            if (publicOrderSoundContext.state === "suspended") {
                                publicOrderSoundContext.resume();
                            }
                            const oscillator = publicOrderSoundContext.createOscillator();
                            const gain = publicOrderSoundContext.createGain();
                            oscillator.type = "sine";
                            oscillator.frequency.value = 880;
                            gain.gain.setValueAtTime(0.0001, publicOrderSoundContext.currentTime);
                            gain.gain.exponentialRampToValueAtTime(0.18, publicOrderSoundContext.currentTime + 0.02);
                            gain.gain.exponentialRampToValueAtTime(0.0001, publicOrderSoundContext.currentTime + 0.38);
                            oscillator.connect(gain);
                            gain.connect(publicOrderSoundContext.destination);
                            oscillator.start();
                            oscillator.stop(publicOrderSoundContext.currentTime + 0.4);
                        } catch (e) {
                            // Browser sound permissions can block background audio; visual alerts still work.
                        }
                    };
                    const openPublicOrderSidebar = () => {
                        $("#online_order_sidebar").offcanvas('show');
                        load_online_orders();
                        load_public_order_requests();
                    };
                    const notifyNewPublicOrderRequests = (newRows) => {
                        if (!Array.isArray(newRows) || newRows.length === 0) {
                            return;
                        }
                        playPublicOrderAlertSound();
                        const first = newRows[0];
                        const extra = newRows.length > 1 ? " +" + (newRows.length - 1) + " more" : "";
                        const title = publicRequestTypeLabel(first) + extra;
                        const message = (first.TABLE_NAME || "Table") + " - " + (first.CUSTOMER_NAME || "Customer");
                        toastr.warning(message, title, {
                            closeButton: true,
                            tapToDismiss: false,
                            timeOut: 12000,
                            extendedTimeOut: 5000,
                            onclick: openPublicOrderSidebar
                        });
                    };
                    const detectNewPublicOrderRequests = (rows) => {
                        rows = Array.isArray(rows) ? rows : [];
                        const pendingRows = rows.filter(row => (row.STATUS || "PENDING").toString().toUpperCase() === "PENDING");
                        const currentPendingIds = {};
                        const newRows = [];
                        pendingRows.forEach(row => {
                            const id = parseInt(row.ID || 0);
                            if (id <= 0) {
                                return;
                            }
                            currentPendingIds[id] = true;
                            if (publicOrderAlertReady && !publicOrderSeenPendingIds[id]) {
                                newRows.push(row);
                            }
                        });
                        publicOrderSeenPendingIds = currentPendingIds;
                        if (!publicOrderAlertReady) {
                            publicOrderAlertReady = true;
                            return;
                        }
                        notifyNewPublicOrderRequests(newRows);
                    };
                    const updatePublicOrderAutoRefreshLabel = () => {
                        $("#qr_auto_refresh_label").text(publicOrderAutoRefreshPaused ? "QR refresh paused" : "QR refresh in " + publicOrderAutoRefreshRemaining + "s");
                    };
                    const resetPublicOrderAutoRefreshCountdown = () => {
                        publicOrderAutoRefreshRemaining = publicOrderAutoRefreshSeconds;
                        updatePublicOrderAutoRefreshLabel();
                    };
                    const togglePublicOrderAutoRefresh = () => {
                        publicOrderAutoRefreshPaused = !publicOrderAutoRefreshPaused;
                        const action = publicOrderAutoRefreshPaused ? "Resume" : "Pause";
                        const icon = publicOrderAutoRefreshPaused ? "play" : "pause";
                        $("#qr_auto_refresh_toggle_btn")
                            .attr("title", action + " QR auto-refresh")
                            .html(`<i class="ti ti-player-${icon} me-1" aria-hidden="true"></i>${action}`);
                        if (!publicOrderAutoRefreshPaused) {
                            resetPublicOrderAutoRefreshCountdown();
                        } else {
                            updatePublicOrderAutoRefreshLabel();
                        }
                    };
                    const tickPublicOrderAutoRefresh = () => {
                        if (publicOrderAutoRefreshPaused) {
                            return;
                        }
                        publicOrderAutoRefreshRemaining = Math.max(0, publicOrderAutoRefreshRemaining - 1);
                        updatePublicOrderAutoRefreshLabel();
                        if (publicOrderAutoRefreshRemaining <= 0) {
                            resetPublicOrderAutoRefreshCountdown();
                            load_public_order_requests();
                        }
                    };

                    const load_public_order_requests = () => {
                        if (publicOrderPollBusy) {
                            return;
                        }
                        publicOrderPollBusy = true;
                        $.ajax({
                            url: "/api/rms_order/public_order_requests",
                            type: "GET",
                            data: {
                                from: $("#online_order_date").val(),
                                to: $("#online_order_date").val()
                            },
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                if (parseInt(json.SUCCESS) > 0) {
                                    detectNewPublicOrderRequests(json.RS || []);
                                    publicOrderRequests = json.RS || [];
                                    syncTableQrCountsFromRequests();
                                    render_public_order_requests();
                                } else {
                                    detectNewPublicOrderRequests([]);
                                    publicOrderRequests = [];
                                    syncTableQrCountsFromRequests();
                                    render_public_order_requests();
                                }
                            },
                            error: () => {
                                publicOrderRequests = [];
                                syncTableQrCountsFromRequests();
                                render_public_order_requests();
                                toastr.error("QR request list failed!", "QR Orders", {closeButton: true, tapToDismiss: false});
                            },
                            complete: () => {
                                publicOrderPollBusy = false;
                                resetPublicOrderAutoRefreshCountdown();
                            }
                        });
                    };

                    const render_public_order_requests = () => {
                        const tbody = $("#public_order_request_table tbody");
                        tbody.empty();
                        const pending = publicOrderRequests.filter(row => (row.STATUS || "PENDING").toString().toUpperCase() === "PENDING").length;
                        $("#public_order_pending_count").text(pending + " Pending");
                        updatePublicOrderMainBadge(pending);
                        updatePublicRequestSummaryBadges();
                        if (publicOrderRequests.length === 0) {
                            tbody.html(`<tr><td colspan="7" class="text-center rms-online-empty">No QR requests for this date</td></tr>`);
                            return;
                        }
                        const visibleRequests = publicOrderRequests.filter(publicRequestMatchesFilters);
                        if (visibleRequests.length === 0) {
                            tbody.html(`<tr><td colspan="7" class="text-center rms-online-empty">No QR requests match these filters</td></tr>`);
                            return;
                        }
                        const sortedRequests = visibleRequests.slice().sort((a, b) => {
                            const aPending = (a.STATUS || "PENDING").toString().toUpperCase() === "PENDING" ? 1 : 0;
                            const bPending = (b.STATUS || "PENDING").toString().toUpperCase() === "PENDING" ? 1 : 0;
                            if (aPending !== bPending) {
                                return bPending - aPending;
                            }
                            const aLate = publicRequestIsLate(a) ? 1 : 0;
                            const bLate = publicRequestIsLate(b) ? 1 : 0;
                            if (aLate !== bLate) {
                                return bLate - aLate;
                            }
                            return parseInt(b.CREATE_ON || 0) - parseInt(a.CREATE_ON || 0);
                        });
                        sortedRequests.forEach(row => {
                            const items = row.ITEMS || [];
                            const itemHtml = items.length > 0 ? items.slice(0, 3).map(item => `<div>${escapeHtml(item.ITEM_NAME)} <span class="text-muted">x${parseFloat(item.QNTY || 0)}</span></div>`).join("") : `<span class="text-muted">No items</span>`;
                            const moreItems = items.length > 3 ? `<div class="small text-muted">+${items.length - 3} more</div>` : "";
                            const status = (row.STATUS || "PENDING").toString().toUpperCase();
                            const requestType = (row.REQUEST_TYPE || "ORDER").toString().toUpperCase();
                            const approveText = requestType === "ORDER" ? "Approve" : "Mark Done";
                            const actionNote = row.ACTION_NOTE ? `<div class="small text-success">Action: ${escapeHtml(row.ACTION_NOTE)}</div>` : "";
                            const rejectNote = row.REJECT_REASON && status === "REJECTED" ? `<div class="small text-danger">Reject: ${escapeHtml(row.REJECT_REASON)}</div>` : "";
                            const detailHtml = (requestType === "ORDER" ? `${itemHtml}${moreItems}` : escapeHtml(publicRequestTypeLabel(row))) + actionNote + rejectNote;
                            const late = publicRequestIsLate(row);
                            const actions = status === "PENDING" ? `
                <div class="d-flex align-items-center justify-content-center gap-2 rms-online-action-row">
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="showPublicOrderRequestDetails(${parseInt(row.ID)})">View</button>
                    <button type="button" class="btn btn-sm btn-success" onclick="approvePublicOrderRequest(${parseInt(row.ID)}, this, '${escapeHtml(requestType)}')">${approveText}</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="rejectPublicOrderRequest(${parseInt(row.ID)}, this)">Reject</button>
                </div>` : `<div class="d-flex align-items-center justify-content-center gap-2 rms-online-action-row"><button type="button" class="btn btn-sm btn-outline-primary" onclick="showPublicOrderRequestDetails(${parseInt(row.ID)})">View</button>${row.KOT_VCH_NO ? `<span class="small text-muted">${escapeHtml(row.KOT_VCH_NO)}</span>` : ``}</div>`;
                            tbody.append(`
                <tr class="${late ? "table-danger" : ""}">
                    <td data-label="Request">${escapeHtml(row.TOKEN_NO || ("QR-" + row.ID))}<div class="small text-muted">${onlineOrderTime(row.CREATE_ON)}</div>${publicRequestAgeBadge(row)}<div class="mt-1">${publicRequestTypeBadge(row)}</div></td>
                    <td data-label="Table">${escapeHtml(row.TABLE_NAME || "-")}</td>
                    <td data-label="Customer">${escapeHtml(row.CUSTOMER_NAME || "Customer")}<div class="small text-muted">${escapeHtml(row.CUSTOMER_PHONE || "")}</div></td>
                    <td data-label="Items">${detailHtml}${row.NOTES ? `<div class="small text-muted">${escapeHtml(row.NOTES)}</div>` : ``}</td>
                    <td data-label="Amount" class="text-end">Rs. ${parseFloat(row.TOTAL_AMOUNT || 0).toFixed(2)}</td>
                    <td data-label="Status">${publicRequestStatusBadge(status)}</td>
                    <td data-label="Action" class="text-center">${actions}</td>
                </tr>
            `);
                        });
                    };

                    const approvePublicOrderRequest = (id, button, requestType = "ORDER") => {
                        if (dashboardActionBusy) {
                            return;
                        }
                        requestType = (requestType || "ORDER").toString().toUpperCase();
                        if (requestType !== "ORDER") {
                            Swal.fire({
                                title: "Mark QR request done?",
                                input: "textarea",
                                inputPlaceholder: "Optional note, e.g. bill handed over",
                                showCancelButton: true,
                                confirmButtonText: "Mark Done"
                            }).then(result => {
                                if (result.isConfirmed) {
                                    approvePublicOrderRequestPost(id, button, requestType, result.value || "");
                                }
                            });
                            return;
                        }
                        approvePublicOrderRequestPost(id, button, requestType, "");
                    };

                    const approvePublicOrderRequestPost = (id, button, requestType = "ORDER", actionNote = "") => {
                        setDashboardActionBusy(true);
                        setActionButtonLoading(button, true, requestType === "ORDER" ? "Approving..." : "Saving...");
                        $.ajax({
                            url: "/api/rms_order/public_order_request_action",
                            type: "POST",
                            data: {ID: id, ACTION: "APPROVE", WAITER_ID: <?= intval(Session::getAppUserId()) ?>, ACTION_NOTE: actionNote},
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                if (parseInt(json.SUCCESS) > 0) {
                                    toastr.success(requestType === "ORDER" ? "QR request approved and KOT sent." : "QR request marked done.", "QR Orders", {closeButton: true, tapToDismiss: false});
                                    load_public_order_requests();
                                    load_table_master();
                                } else {
                                    if ((json.MESSAGE || json.MASSAGE) === "INGREDIENT_STOCK_SHORT") {
                                        showIngredientShortagePopup(json, "QR request ingredient short");
                                        return;
                                    }
                                    const message = (json.MESSAGE || json.MASSAGE) === "INGREDIENT_STOCK_SHORT" ? "Ingredient stock is not enough for this QR request." : (json.MESSAGE || json.MASSAGE || "QR request approve failed!");
                                    toastr.error(message, "QR Orders", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            error: () => {
                                toastr.error("QR request approve failed!", "QR Orders", {closeButton: true, tapToDismiss: false});
                            },
                            complete: () => {
                                setActionButtonLoading(button, false);
                                setDashboardActionBusy(false);
                            }
                        });
                    };

                    const rejectPublicOrderRequest = (id, button) => {
                        if (dashboardActionBusy) {
                            return;
                        }
                        Swal.fire({
                            title: "Reject QR request?",
                            input: "textarea",
                            inputPlaceholder: "Reason",
                            showCancelButton: true,
                            confirmButtonText: "Reject",
                            confirmButtonColor: "#d33"
                        }).then(result => {
                            if (!result.isConfirmed) {
                                return;
                            }
                            setDashboardActionBusy(true);
                            setActionButtonLoading(button, true, "Rejecting...");
                            $.ajax({
                                url: "/api/rms_order/public_order_request_action",
                                type: "POST",
                                data: {ID: id, ACTION: "REJECT", REJECT_REASON: result.value || "", ACTION_NOTE: result.value || ""},
                                headers: rmsHeaders(),
                                success: (resp) => {
                                    let json = parseApiResponse(resp);
                                    if (parseInt(json.SUCCESS) > 0) {
                                        toastr.success("QR request rejected.", "QR Orders", {closeButton: true, tapToDismiss: false});
                                        load_public_order_requests();
                                        load_table_master();
                                    } else {
                                        toastr.error(json.MESSAGE || json.MASSAGE || "QR request reject failed!", "QR Orders", {closeButton: true, tapToDismiss: false});
                                    }
                                },
                                error: () => {
                                    toastr.error("QR request reject failed!", "QR Orders", {closeButton: true, tapToDismiss: false});
                                },
                                complete: () => {
                                    setActionButtonLoading(button, false);
                                    setDashboardActionBusy(false);
                                }
                            });
                        });
                    };

                    const load_online_orders = () => {
                        setActionButtonLoading("#online_order_refresh_btn", true, "Loading...");
                        $.ajax({
                            url: "/api/rms_order/online_orders",
                            type: "GET",
                            data: {
                                from: $("#online_order_date").val(),
                                to: $("#online_order_date").val()
                            },
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                if (parseInt(json.SUCCESS) > 0) {
                                    onlineOrders = json.RS || [];
                                    render_online_orders();
                                } else {
                                    onlineOrders = [];
                                    render_online_orders();
                                    toastr.error(json.MESSAGE || json.MASSAGE || "Online order list failed!", "Online Orders", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            error: () => {
                                onlineOrders = [];
                                render_online_orders();
                                toastr.error("Online order list failed!", "Online Orders", {closeButton: true, tapToDismiss: false});
                            },
                            complete: () => {
                                setActionButtonLoading("#online_order_refresh_btn", false);
                            }
                        });
                    };

                    const render_online_orders = () => {
                        updateOnlineOrderCounts();
                        setOnlineStatusFilterActive();
                        const table = onlineOrderTable();
                        table.clear();
                        const rows = onlineOrders.filter(onlineOrderMatchesFilters);
                        rows.forEach((order, index) => {
                            const status = (order.FULFILLMENT_STATUS || "ACCEPTED").toString().toUpperCase();
                            const nextStatus = nextOnlineStatus(status);
                            const items = order.ITEMS || [];
                            const itemHtml = items.length > 0 ? items.slice(0, 3).map(item => `<div>${escapeHtml(item.ITEM_NAME)} <span class="text-muted">x${parseFloat(item.QNTY_BILLED || item.QNTY || 0)}</span></div>`).join("") : `<span class="text-muted">No items</span>`;
                            const moreItems = items.length > 3 ? `<div class="small text-muted">+${items.length - 3} more</div>` : "";
                            const customer = order.BUYER_NAME || order.LEDGER_NAME || "Walk-in";
                            const phone = order.BUYER_PHONE_NO || "";
                            const address = order.DELIVERY_ADDRESS || "";
                            const source = order.ORDER_SOURCE || "";
                            const sourceRef = order.ORDER_REFF || "";
                            const rider = order.RIDER_NAME || order.RIDER_PHONE ? `${escapeHtml(order.RIDER_NAME || "-")}<div class="small text-muted">${escapeHtml(order.RIDER_PHONE || "")}</div>` : `<span class="text-muted">-</span>`;
                            const uuid = onlineActionJsValue(order.UUID);
                            const actionItems = onlineOrderStatuses().map(rowStatus => `<li><a href="javascript:void(0);" class="dropdown-item" onclick="changeOnlineOrderStatus('${uuid}', '${rowStatus}', this)">${onlineStatusLabel(rowStatus)}</a></li>`).join("");
                            const nextButton = nextStatus ? `<button type="button" class="btn btn-sm btn-primary" onclick="changeOnlineOrderStatus('${uuid}', '${nextStatus}', this)">${onlineStatusLabel(nextStatus)}</button>` : `<span class="badge bg-success">Done</span>`;
                            const tokenAction = `<li><a href="javascript:void(0);" class="dropdown-item" onclick="printOnlineOrderToken('${uuid}')"><i class="fas fa-print me-2"></i>Print Token</a></li><li><hr class="dropdown-divider"></li>`;
                            const cancelAction = status !== "DELIVERED" ? `<li><a href="javascript:void(0);" class="dropdown-item text-danger" onclick="cancelOnlineOrder('${uuid}', this)"><i class="fas fa-times-circle me-2"></i>Cancel / Reject</a></li>` : "";
                            const rowNode = table.row.add([
                                `<div class="text-center">${index + 1}</div>`,
                                `${onlineOrderTime(order.LONGDATE || order.CREATE_ON)}${onlineExpectedReadyBadge(order)}`,
                                escapeHtml(order.VCH_NO || "KOT"),
                                `<span class="badge bg-light text-dark">${onlineModeLabel(order.DELIVERY_MODE)}</span>${source ? `<div class="small text-muted">${escapeHtml(source)}${sourceRef ? " - " + escapeHtml(sourceRef) : ""}</div>` : ``}`,
                                `<div>${escapeHtml(customer)}</div>${phone ? `<div class="small text-muted">${escapeHtml(phone)}</div>` : ``}${address ? `<div class="small text-muted">${escapeHtml(address)}</div>` : ``}`,
                                `${itemHtml}${moreItems}`,
                                `<div class="text-end">Rs. ${onlineOrderAmount(order)}${onlineOrderChargeInfo(order)}${onlinePaymentBadge(order)}</div>`,
                                kitchenStatusBadge(order.KITCHEN_STATUS || "SENT_TO_KITCHEN"),
                                onlineStatusBadge(status),
                                rider,
                                `<div class="d-flex align-items-center justify-content-center gap-2 rms-online-action-row">
                    ${nextButton}
                    <button type="button" class="btn btn-sm btn-outline-secondary action-set" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More order actions"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></button>
                    <ul class="dropdown-menu">${tokenAction}${actionItems}${cancelAction}</ul>
                </div>`
                            ]).node();
                            if (isOnlineOrderLate(order)) {
                                $(rowNode).addClass("table-danger");
                            }
                        });
                        table.draw();
                    };

                    const cancelOnlineOrder = (uuid, button) => {
                        if (dashboardActionBusy) {
                            return;
                        }
                        const order = onlineOrders.find(row => row.UUID === uuid) || {};
                        Swal.fire({
                            title: "Cancel / reject online order?",
                            html: `
                <p class="text-muted mb-2">${escapeHtml(order.VCH_NO || "This KOT")} will be removed from active online orders and table billing.</p>
                <textarea class="form-control" id="online_cancel_reason" rows="3" placeholder="Cancel / reject reason"></textarea>
            `,
                            icon: "warning",
                            showCancelButton: true,
                            confirmButtonText: "Cancel Order",
                            cancelButtonText: "Keep Order",
                            confirmButtonColor: "#d33",
                            preConfirm: () => {
                                const reason = ($("#online_cancel_reason").val() || "").trim();
                                if (!reason) {
                                    Swal.showValidationMessage("Cancel reason is required");
                                    return false;
                                }
                                return reason;
                            }
                        }).then(result => {
                            if (result.isConfirmed) {
                                requestManagerApproval("Approve online order cancellation").then(pin => {
                                    if (pin === null) {
                                        return;
                                    }
                                    submitOnlineOrderCancel(uuid, result.value, button, pin || "");
                                });
                            }
                        });
                    };

                    const submitOnlineOrderCancel = (uuid, reason, button, managerPin = "") => {
                        setDashboardActionBusy(true);
                        setActionButtonLoading(button, true, "Cancelling...");
                        $.ajax({
                            url: "/api/rms_order/order_cancel",
                            type: "POST",
                            data: {UUID: uuid, CANCEL_REASON: reason, MANAGER_PIN: managerPin},
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                if (parseInt(json.SUCCESS) > 0) {
                                    onlineOrders = onlineOrders.filter(order => order.UUID !== uuid);
                                    render_online_orders();
                                    load_table_master();
                                    toastr.success("Online order cancelled.", "Online Orders", {closeButton: true, tapToDismiss: false});
                                } else {
                                    toastr.error(json.MESSAGE || json.MASSAGE || "Online order cancel failed!", "Online Orders", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            error: () => {
                                toastr.error("Online order cancel failed!", "Online Orders", {closeButton: true, tapToDismiss: false});
                            },
                            complete: () => {
                                setActionButtonLoading(button, false);
                                setDashboardActionBusy(false);
                            }
                        });
                    };

                    const changeOnlineOrderStatus = (uuid, status, button) => {
                        if (dashboardActionBusy) {
                            return;
                        }
                        const order = onlineOrders.find(row => row.UUID === uuid) || {};
                        const normalizedStatus = (status || "").toString().toUpperCase();
                        if (normalizedStatus === "PREPARING") {
                            Swal.fire({
                                title: "Start preparing",
                                html: `
                    <label class="form-label text-start w-100">Expected ready time</label>
                    <input type="datetime-local" class="form-control" id="online_expected_ready_on" value="${formatDateTimeLocalFromTimestamp(order.EXPECTED_READY_ON)}"/>
                `,
                                showCancelButton: true,
                                confirmButtonText: "Start",
                                cancelButtonText: "Cancel",
                                preConfirm: () => ({EXPECTED_READY_ON: $("#online_expected_ready_on").val()})
                            }).then(result => {
                                if (result.isConfirmed) {
                                    submitOnlineOrderStatus(uuid, normalizedStatus, result.value || {}, button);
                                }
                            });
                            return;
                        }
                        if (normalizedStatus === "DISPATCHED") {
                            Swal.fire({
                                title: "Dispatch order",
                                html: `
                    <input type="text" class="form-control mb-2" id="online_rider_name" placeholder="Rider name" value="${escapeHtml(order.RIDER_NAME || "")}"/>
                    <input type="text" class="form-control mb-2" id="online_rider_phone" placeholder="Rider phone" value="${escapeHtml(order.RIDER_PHONE || "")}"/>
                    <textarea class="form-control" id="online_fulfillment_note" rows="3" placeholder="Dispatch note">${escapeHtml(order.FULFILLMENT_NOTE || "")}</textarea>
                `,
                                showCancelButton: true,
                                confirmButtonText: "Dispatch",
                                cancelButtonText: "Cancel",
                                preConfirm: () => ({
                                        RIDER_NAME: $("#online_rider_name").val(),
                                        RIDER_PHONE: $("#online_rider_phone").val(),
                                        FULFILLMENT_NOTE: $("#online_fulfillment_note").val()
                                    })
                            }).then(result => {
                                if (result.isConfirmed) {
                                    submitOnlineOrderStatus(uuid, normalizedStatus, result.value || {}, button);
                                }
                            });
                            return;
                        }
                        if (normalizedStatus === "DELIVERED") {
                            Swal.fire({
                                title: "Mark delivered?",
                                text: "This will also mark the kitchen status as served.",
                                icon: "question",
                                showCancelButton: true,
                                confirmButtonText: "Delivered",
                                cancelButtonText: "Cancel"
                            }).then(result => {
                                if (result.isConfirmed) {
                                    submitOnlineOrderStatus(uuid, normalizedStatus, {}, button);
                                }
                            });
                            return;
                        }
                        submitOnlineOrderStatus(uuid, normalizedStatus, {}, button);
                    };

                    const submitOnlineOrderStatus = (uuid, status, extraData, button) => {
                        setDashboardActionBusy(true);
                        setActionButtonLoading(button, true, "Updating...");
                        $.ajax({
                            url: "/api/rms_order/online_order_status_update",
                            type: "POST",
                            data: Object.assign({UUID: uuid, FULFILLMENT_STATUS: status}, extraData || {}),
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                if (parseInt(json.SUCCESS) > 0) {
                                    const updated = json.RS || {};
                                    const index = onlineOrders.findIndex(order => order.UUID === uuid);
                                    if (index >= 0) {
                                        const items = onlineOrders[index].ITEMS || [];
                                        onlineOrders[index] = Object.assign({}, onlineOrders[index], updated);
                                        onlineOrders[index].ITEMS = items;
                                    }
                                    render_online_orders();
                                    load_table_master();
                                    toastr.success("Order moved to " + onlineStatusLabel(status) + ".", "Online Orders", {closeButton: true, tapToDismiss: false});
                                } else {
                                    toastr.error(json.MESSAGE || json.MASSAGE || "Online order update failed!", "Online Orders", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            error: () => {
                                toastr.error("Online order update failed!", "Online Orders", {closeButton: true, tapToDismiss: false});
                            },
                            complete: () => {
                                setActionButtonLoading(button, false);
                                setDashboardActionBusy(false);
                            }
                        });
                    };

                    const showIngredientShortagePopup = (json, title = "Ingredient stock short") => {
                        const rows = Array.isArray(json && json.RS) ? json.RS : [];
                        if (rows.length === 0) {
                            Swal.fire(title, "Ingredient stock is not enough for one or more recipe items.", "warning");
                            return;
                        }
                        const htmlRows = rows.slice(0, 12).map(row => {
                            const ingredient = row.RAW_ITEM_NAME || row.ITEM_NAME || "Ingredient";
                            const menu = row.FINISHED_ITEM_NAME || row.MENU_ITEM_NAME || "-";
                            const required = parseFloat(row.REQUIRED_QNTY || row.QNTY || 0);
                            const available = parseFloat(row.AVAILABLE_QNTY || 0);
                            const shortage = parseFloat(row.SHORTAGE_QNTY || Math.max(0, required - available));
                            const unit = row.UNIT || "";
                            return `
                <tr>
                    <td>
                        <div class="fw-semibold">${escapeHtml(ingredient)}</div>
                        <div class="small text-muted">${escapeHtml(menu)}</div>
                    </td>
                    <td class="text-end">${required.toFixed(3)} ${escapeHtml(unit)}</td>
                    <td class="text-end">${available.toFixed(3)} ${escapeHtml(unit)}</td>
                    <td class="text-end text-danger fw-semibold">${shortage.toFixed(3)} ${escapeHtml(unit)}</td>
                </tr>
            `;
                        }).join("");
                        const more = rows.length > 12 ? `<div class="small text-muted mt-2">Showing first 12 of ${rows.length} shortage rows.</div>` : "";
                        Swal.fire({
                            title: title,
                            icon: "warning",
                            width: 820,
                            html: `
                <div class="table-responsive text-start">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Ingredient / Menu</th>
                                <th class="text-end">Required</th>
                                <th class="text-end">Available</th>
                                <th class="text-end">Short</th>
                            </tr>
                        </thead>
                        <tbody>${htmlRows}</tbody>
                    </table>
                    ${more}
                </div>
            `,
                            confirmButtonText: "OK"
                        });
                    };

                    const managerPinIsRequired = (force = false) => {
                        return !!force || parseInt(rmsSettings.MANAGER_PIN_ENABLED || 0) > 0;
                    };

                    const requestManagerApproval = (title = "Manager approval", force = false) => {
                        if (!managerPinIsRequired(force)) {
                            return Promise.resolve("");
                        }
                        const activeOffcanvas = $(".offcanvas.show").first();
                        const hadOffcanvasFocusTrap = activeOffcanvas.length > 0 ? activeOffcanvas.attr("tabindex") : null;
                        const offcanvasInstance = activeOffcanvas.length > 0 && window.bootstrap && bootstrap.Offcanvas ? bootstrap.Offcanvas.getInstance(activeOffcanvas[0]) : null;
                        if (activeOffcanvas.length > 0) {
                            activeOffcanvas.removeAttr("tabindex");
                        }
                        if (offcanvasInstance && offcanvasInstance._focustrap && typeof offcanvasInstance._focustrap.deactivate === "function") {
                            offcanvasInstance._focustrap.deactivate();
                        }
                        return Swal.fire({
                            title: title,
                            html: `
                <div class="text-start">
                    <label class="form-label">Manager PIN</label>
                    <input type="password" class="form-control" id="manager_approval_pin" autocomplete="off" inputmode="numeric">
                </div>
            `,
                            icon: "warning",
                            showCancelButton: true,
                            focusConfirm: false,
                            confirmButtonText: "Approve",
                            cancelButtonText: "Cancel",
                            didOpen: () => {
                                setTimeout(() => {
                                    $("#manager_approval_pin").prop("disabled", false).trigger("focus");
                                }, 80);
                            },
                            preConfirm: () => {
                                const pin = ($("#manager_approval_pin").val() || "").trim();
                                if (!pin) {
                                    Swal.showValidationMessage("Manager PIN is required");
                                    return false;
                                }
                                return pin;
                            }
                        }).then(result => {
                            if (activeOffcanvas.length > 0 && hadOffcanvasFocusTrap !== null) {
                                activeOffcanvas.attr("tabindex", hadOffcanvasFocusTrap);
                            }
                            if (offcanvasInstance && offcanvasInstance._focustrap && typeof offcanvasInstance._focustrap.activate === "function") {
                                offcanvasInstance._focustrap.activate();
                            }
                            return result.isConfirmed ? result.value : null;
                        });
                    };

                    const selectedKotOrderIds = () => {
                        return $(".kot-order-select:checked").map(function () {
                            return parseInt($(this).val()) || 0;
                        }).get().filter(id => id > 0);
                    };

                    const selectedKotItemSplits = () => {
                        return $(".kot-item-select:checked").map(function () {
                            const id = parseInt($(this).val()) || 0;
                            const qtyInput = $('.kot-item-split-qty[data-item-id="' + id + '"]');
                            const maxQty = parseFloat(qtyInput.attr("max")) || 0;
                            const qty = Math.min(Math.max(parseFloat(qtyInput.val()) || 0, 0), maxQty);
                            return id > 0 && qty > 0 ? {id: id, qty: qty} : null;
                        }).get().filter(Boolean);
                    };

                    const splitItemAmount = (item) => {
                        const qtyInput = $('.kot-item-split-qty[data-item-id="' + item.id + '"]');
                        const maxQty = parseFloat(qtyInput.attr("max")) || 0;
                        const originalTotal = parseFloat(qtyInput.data("original-total")) || 0;
                        return maxQty > 0 ? (originalTotal * item.qty / maxQty) : 0;
                    };

                    const refreshSplitSelectionSummary = () => {
                        const selectedItems = selectedKotItemSplits();
                        const selectedAmount = selectedItems.reduce((sum, item) => sum + splitItemAmount(item), 0);
                        $("#unbilled_metric_selected").text(moneyText(selectedAmount));
                        $("#split_selected_summary").text(selectedItems.length + " items | ₹" + selectedAmount.toFixed(2));
                    };

                    const setAllKotItemSelection = (checked) => {
                        $(".kot-item-select").prop("checked", checked);
                        if (checked) {
                            $(".kot-item-split-qty").each(function () {
                                $(this).val(parseFloat($(this).attr("max") || 0).toFixed(3));
                            });
                        }
                        refreshSplitSelectionSummary();
                    };

                    const applyGuestShareSplit = (guestCount) => {
                        guestCount = Math.max(1, parseInt(guestCount, 10) || 1);
                        $(".kot-item-select").prop("checked", true);
                        $(".kot-item-split-qty").each(function () {
                            const maxQty = parseFloat($(this).attr("max")) || 0;
                            const splitQty = maxQty > 0 ? Math.max(0.001, maxQty / guestCount) : 0;
                            $(this).val(splitQty.toFixed(3));
                        });
                        refreshSplitSelectionSummary();
                    };

                    const split_bill_quick_actions = () => {
                        $(document).on("click", "#split_select_all_items", function () {
                            setAllKotItemSelection(true);
                        });
                        $(document).on("click", "#split_clear_items", function () {
                            $(".kot-item-select").prop("checked", false);
                            refreshSplitSelectionSummary();
                        });
                        $(document).on("click", "#split_by_covers_btn", function () {
                            if ($(".kot-item-select").length === 0) {
                                toastr.error("No KOT items found for split.", "Split Bill", {closeButton: true, tapToDismiss: false});
                                return;
                            }
                            Swal.fire({
                                title: "Split by covers",
                                html: `
                    <p class="text-muted mb-2">This selects one equal guest share from all KOT items. Generate person-wise invoice after this.</p>
                    <input type="number" class="form-control" id="split_guest_count_input" min="2" step="1" value="2" placeholder="Number of guests">
                `,
                                showCancelButton: true,
                                confirmButtonText: "Apply Split",
                                cancelButtonText: "Cancel",
                                preConfirm: () => {
                                    const guestCount = parseInt($("#split_guest_count_input").val(), 10) || 0;
                                    if (guestCount < 2) {
                                        Swal.showValidationMessage("Enter at least 2 guests");
                                        return false;
                                    }
                                    return guestCount;
                                }
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    applyGuestShareSplit(result.value);
                                }
                            });
                        });
                    };

                    const submitItemSplitInvoice = (selectedItems, personName, triggerButton) => {
                        if (selectedItems.length === 0) {
                            toastr.error("Select at least one item for split invoice!", "Split Bill", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        let data = {table_id: $("#table_id").val(), item_ids: {}, item_qty: {}};
                        if (personName) {
                            data["PERSON_NAME"] = personName;
                        }
                        $.each(selectedItems, function (index, item) {
                            data["item_ids"][index] = item.id;
                            data["item_qty"][item.id] = item.qty;
                        });

                        setActionButtonLoading(triggerButton, true, "Generating...");
                        $.ajax({
                            url: "/api/rms_sale_save/kot_items_convert_sale",
                            type: "POST",
                            data: data,
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = JSON.parse(resp);
                                let success = parseInt(json.SUCCESS);
                                if (success > 0) {
                                    load_table_master();
                                    $("#unbilled_order_sidebar").offcanvas("hide");
                                    toastr.success(personName ? "Person-wise invoice generated for " + personName + "!" : "Split invoice generated successfully!", "Success", {closeButton: true, tapToDismiss: false});
                                    processPayment(success);
                                } else {
                                    if ((json.MESSAGE || json.MASSAGE) === "INGREDIENT_STOCK_SHORT") {
                                        showIngredientShortagePopup(json, "Invoice ingredient short");
                                        return;
                                    }
                                    const message = (json.MESSAGE || json.MASSAGE) === "INGREDIENT_STOCK_SHORT" ? "Ingredient stock is not enough to generate this invoice." : (json.MESSAGE || json.MASSAGE || "Split invoice generation failed!");
                                    toastr.error(message, "Failed", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            error: () => {
                                toastr.error("Split invoice generation failed!", "Failed", {closeButton: true, tapToDismiss: false});
                            },
                            complete: () => {
                                setActionButtonLoading(triggerButton, false);
                            }
                        });
                    };

                    const person_wise_invoice = () => {
                        $(document).on("click", "#btn_generate_person_invoice", () => {
                            let btn = $("#btn_generate_person_invoice");
                            if (btn.prop("disabled")) {
                                return;
                            }
                            const selectedItems = selectedKotItemSplits();
                            if (selectedItems.length === 0) {
                                toastr.error("Select item rows for one person first!", "Person-wise Bill", {closeButton: true, tapToDismiss: false});
                                return;
                            }
                            Swal.fire({
                                title: "Person-wise invoice",
                                html: `
                    <p class="text-muted mb-2">Selected items and split quantities will be billed for this person.</p>
                    <input type="text" class="form-control" id="person_split_name" placeholder="Person name / Guest 1">
                `,
                                showCancelButton: true,
                                confirmButtonText: "Generate Invoice",
                                cancelButtonText: "Cancel",
                                preConfirm: () => {
                                    const name = $("#person_split_name").val().trim();
                                    if (!name) {
                                        Swal.showValidationMessage("Person name is required");
                                        return false;
                                    }
                                    return name;
                                }
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    submitItemSplitInvoice(selectedItems, result.value, btn);
                                }
                            });
                        });
                    };

                    const kot_orders_convert_sale = () => {
                        $(document).on("click", "#btn_generate_invoice", () => {
                            let btn = $("#btn_generate_invoice");
                            if (btn.prop("disabled")) {
                                return;
                            }
                            if (unbilled_list.length === 0) {
                                toastr.error("No unbilled orders found!", {closeButton: true, tapToDismiss: false});
                                return;
                            }
                            setActionButtonLoading(btn, true, "Generating...");
                            let data = {};
                            data["table_id"] = $("#table_id").val();

                            let order_ids = {};
                            let selectedIds = selectedKotOrderIds();
                            let selectedItems = selectedKotItemSplits();
                            let ordersToBill = selectedIds.length > 0
                                    ? unbilled_list.filter(item => selectedIds.indexOf(parseInt(item.ID)) >= 0)
                                    : unbilled_list;
                            if (parseInt(rmsSettings.ALLOW_BILL_WITHOUT_KOT_READY || 1) <= 0) {
                                const notReady = ordersToBill.filter(order => ["READY", "SERVED"].indexOf((order.KITCHEN_STATUS || "SENT_TO_KITCHEN").toString().toUpperCase()) < 0);
                                if (notReady.length > 0) {
                                    setActionButtonLoading(btn, false);
                                    toastr.error("Kitchen has not marked all selected KOTs ready.", "Billing Blocked", {closeButton: true, tapToDismiss: false});
                                    return;
                                }
                            }
                            let isSplitInvoice = selectedIds.length > 0 && ordersToBill.length < unbilled_list.length;
                            let requestUrl = "/api/rms_sale_save/kot_orders_convert_sale";
                            if (selectedItems.length > 0) {
                                submitItemSplitInvoice(selectedItems, "", btn);
                                return;
                            } else {
                                $.each(ordersToBill, function (index, item) {
                                    order_ids[index] = item.ID;
                                });
                                data["order_ids"] = order_ids;
                            }

                            $.ajax({
                                url: requestUrl,
                                type: "POST",
                                data: data,
                                headers: rmsHeaders(),
                                success: (resp) => {
                                    let json = JSON.parse(resp);
                                    let success = parseInt(json.SUCCESS);
                                    if (success > 0) {
                                        load_table_master();
                                        $("#unbilled_order_sidebar").offcanvas("hide");
                                        toastr.success(isSplitInvoice ? "Split invoice generated successfully!" : "Invoice generated successfully!", "Success", {closeButton: true, tapToDismiss: false});
                                        processPayment(success);
                                    } else {
                                        if ((json.MESSAGE || json.MASSAGE) === "INGREDIENT_STOCK_SHORT") {
                                            showIngredientShortagePopup(json, "Invoice ingredient short");
                                            return;
                                        }
                                        const message = (json.MESSAGE || json.MASSAGE) === "INGREDIENT_STOCK_SHORT" ? "Ingredient stock is not enough to generate this invoice." : (json.MESSAGE || json.MASSAGE || "Invoice generation failed!");
                                        toastr.error(message, "Failed", {closeButton: true, tapToDismiss: false});
                                    }
                                },
                                error: () => {
                                    toastr.error("Invoice generation failed!", "Failed", {closeButton: true, tapToDismiss: false});
                                },
                                complete: () => {
                                    setActionButtonLoading(btn, false);
                                }
                            });
                        });
                    };

                    const processPayment = (id) => {
                        if (!id || parseInt(id) <= 0) {
                            toastr.error("Invoice is not ready for payment.", "Payment", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        $.ajax({
                            url: "/api/rms_order/get_invoice_details",
                            type: "POST",
                            data: {MASTER_ID: id},
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = JSON.parse(resp);
                                let success = parseInt(json.SUCCESS);
                                if (success > 0) {
                                    currentBillMaster = json.MASTER;
                                    loadBillDetails(json.MASTER, json.ITEMS, json.FEEDBACK || {});
                                    $("#view_bill_receipt_sidebar").offcanvas("show");
                                } else {
                                    toastr.error(json.MESSAGE || json.MASSAGE || "Unable to load invoice.", "Payment", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            error: () => {
                                toastr.error("Unable to load invoice.", "Payment", {closeButton: true, tapToDismiss: false});
                            }
                        });
                    };

                    let activePricingSchemes = [];
                    let currentAppliedScheme = null;
                    let currentBillItems = [];

                    const load_active_pricing_schemes = (callback = null) => {
                        $.ajax({
                            url: "/api/rms_order/get_pricing_schemes",
                            type: "GET",
                            headers: rmsHeaders(),
                            success: (resp) => {
                                const json = parseApiResponse(resp);
                                if (json.SUCCESS > 0 && Array.isArray(json.RS)) {
                                    const now = new Date();
                                    const todayStr = now.toISOString().split('T')[0];
                                    const timeStr = String(now.getHours()).padStart(2, '0') + ":" + String(now.getMinutes()).padStart(2, '0');
                                    const dayOfWeek = now.getDay();

                                    activePricingSchemes = json.RS.filter(s => {
                                        const status = (s.STATUS || "ACTIVE").toUpperCase();
                                        if (status !== "ACTIVE" && status !== "APPROVED")
                                            return false;
                                        if (parseInt(s.IS_ACTIVE || 1) <= 0)
                                            return false;
                                        if (s.VALIDITY_TYPE === "DATE_BOUND") {
                                            if (s.START_DATE && todayStr < s.START_DATE)
                                                return false;
                                            if (s.END_DATE && todayStr > s.END_DATE)
                                                return false;
                                        }
                                        if (s.START_TIME && s.END_TIME && (s.START_TIME !== "00:00" || s.END_TIME !== "23:59")) {
                                            const sTime = s.START_TIME.slice(0, 5);
                                            const eTime = s.END_TIME.slice(0, 5);
                                            if (timeStr < sTime || timeStr > eTime)
                                                return false;
                                        }
                                        const daysStr = String(s.DAYS_OF_WEEK || "").trim();
                                        if (daysStr !== "" && daysStr !== "0" && daysStr !== "ALL" && daysStr !== "0,1,2,3,4,5,6") {
                                            const days = daysStr.split(",").map(d => parseInt(d.trim()));
                                            if (!days.includes(dayOfWeek))
                                                return false;
                                        }
                                        return true;
                                    });
                                    populateCheckoutPricingSchemeOptions();
                                }
                                if (typeof callback === "function") {
                                    callback();
                                }
                            },
                            error: () => {
                                if (typeof callback === "function") {
                                    callback();
                                }
                            }
                        });
                    };

                    const populateCheckoutPricingSchemeOptions = () => {
                        let optionsHtml = '<option value="0">-- Standard / Custom Discount --</option>';
                        activePricingSchemes.forEach(s => {
                            const methodLabels = {
                                PERCENTAGE_BASE: "% Off Base",
                                PERCENTAGE_MRP: "% Off MRP",
                                COST_PLUS: "Cost-Plus",
                                FIXED_PRICE: "Fixed Price"
                            };
                            const methodStr = methodLabels[s.CALCULATION_METHOD] || s.CALCULATION_METHOD;
                            const maxDisc = parseFloat(s.MAX_DISCOUNT_PERCENT || s.FALLBACK_DISCOUNT || 0).toFixed(0);
                            optionsHtml += `<option value="${s.ID}">${escapeHtml(s.SCHEME_NAME)} (${s.SCHEME_CODE} - ${maxDisc}% ${methodStr})</option>`;
                        });
                        $("#checkout_pricing_scheme_id_items").html(optionsHtml);
                    };

                    const showStoredBillTotals = (master) => {
                        pricingPreviewTotals = null;
                        $("#bill_subtotal").text(parseFloat(master.SUM_BILLED_AMOUNT_EXCL_TAX || 0).toFixed(2));
                        $("#bill_tax").text(parseFloat(master.TAX_AMOUNT || 0).toFixed(2));
                        $("#bill_grand_total").text(parseFloat(master.GRAND_TOTAL || 0).toFixed(2));
                    };

                    const showPricingPreview = (subtotal, tax, discount, beforeTax) => {
                        const taxable = beforeTax ? subtotal : Math.max(0, subtotal - discount);
                        const extra = parseFloat(currentBillMaster.EXTRA_CHARGE || 0);
                        const deductions = ["ADJUSTMENT", "COUPON_DISCOUNT", "DISCOUNT_PLAN_DISCOUNT"]
                                .reduce((total, field) => total + (parseFloat(currentBillMaster[field]) || 0), 0);
                        const raw = Math.max(0, taxable + tax + extra - deductions);
                        const grandTotal = RmsTax.roundOrderTotal(raw, rmsSettings.ROUND_OFF_RULE);
                        pricingPreviewTotals = {
                            GRAND_TOTAL: grandTotal, ROUND_OFF: raw - grandTotal, CASH_DISC_AMOUNT: discount,
                            TAXABLE_VALUE: taxable, TAX_AMOUNT: tax
                        };
                        $("#bill_subtotal").text(subtotal.toFixed(2));
                        $("#bill_tax").text(tax.toFixed(2));
                        $("#bill_grand_total").text(grandTotal.toFixed(2));
                        recalculateServiceCharge(grandTotal);
                        applyPaymentQuickAction("cash_full");
                    };

                    const applyPricingSchemeToCheckout = (schemeId, forceRecalc = true) => {
                        schemeId = parseInt(schemeId || 0);
                        $("#checkout_pricing_scheme_id_items").val(schemeId);
                        const scheme = activePricingSchemes.find(s => parseInt(s.ID) === schemeId);
                        currentAppliedScheme = scheme || null;

                        if (!scheme || !currentBillMaster || !Array.isArray(currentBillItems) || !currentBillItems.length) {
                            $("#checkout_scheme_info_badge_items").addClass("d-none");
                            $("#scheme_auto_tag_items").text("Manual / Custom");
                            if (forceRecalc && schemeId === 0 && currentBillMaster && Array.isArray(currentBillItems) && currentBillItems.length) {
                                currentBillItems.forEach(item => {
                                    item._scheme_discount = 0;
                                    item.TREAD_DISC_AMOUNT = 0;
                                    item.TREAD_DISC_PERCENTAGE = 0;
                                    item.TOTAL_TREAD_DISC = 0;
                                });

                                const cashDisc = Math.max(0, parseFloat($("#discount_amount").val()) || 0);

                                let isIncl = true;
                                const settingTaxMode1 = (rmsSettings.TAX_CALCULATION_MODE || "INCLUSIVE").toString().toUpperCase();
                                if (settingTaxMode1 === "EXCLUSIVE") {
                                    isIncl = false;
                                } else if (settingTaxMode1 === "INCLUSIVE") {
                                    isIncl = true;
                                } else if (currentBillMaster && currentBillMaster.IS_INCLUSIVE_OF_TAX) {
                                    isIncl = (currentBillMaster.IS_INCLUSIVE_OF_TAX === "YES");
                                }
                                let totalTreadPriceExclSum = 0;
                                currentBillItems.forEach(item => {
                                    const qty = parseFloat(item.QNTY || item.QUANTITY || item.QNTY_BILLED || 1);
                                    const totalTaxRate = RmsTax.rates(item).total;

                                    let baseUnitPrice = parseFloat(item.PRICE_INCL_TAX || item.PRICE || item.MRP || (parseFloat(item.TOTAL_AMOUNT || 0) / (qty || 1))) || 0;
                                    if (!isIncl && item.PRICE_EXCL_TAX > 0) {
                                        baseUnitPrice = parseFloat(item.PRICE_EXCL_TAX);
                                    }
                                    const unitPriceExcl = isIncl ? (baseUnitPrice / (1 + (totalTaxRate / 100))) : baseUnitPrice;
                                    totalTreadPriceExclSum += (unitPriceExcl * qty);
                                });

                                let netTax = 0;
                                currentBillItems.forEach(item => {
                                    const qty = parseFloat(item.QNTY || item.QUANTITY || item.QNTY_BILLED || 1);
                                    const totalTaxRate = RmsTax.rates(item).total;

                                    let baseUnitPrice = parseFloat(item.PRICE_INCL_TAX || item.PRICE || item.MRP || (parseFloat(item.TOTAL_AMOUNT || 0) / (qty || 1))) || 0;
                                    if (!isIncl && item.PRICE_EXCL_TAX > 0) {
                                        baseUnitPrice = parseFloat(item.PRICE_EXCL_TAX);
                                    }
                                    const unitPriceExcl = isIncl ? (baseUnitPrice / (1 + (totalTaxRate / 100))) : baseUnitPrice;
                                    const itemBilledExcl = unitPriceExcl * qty;

                                    const discountCalcMode1 = (rmsSettings && rmsSettings.CASH_DISCOUNT_CALCULATION_MODE ? rmsSettings.CASH_DISCOUNT_CALCULATION_MODE : "AFTER_TAX").toString().toUpperCase();
                                    let netTaxableBaseExcl = itemBilledExcl;
                                    if (discountCalcMode1 === "BEFORE_TAX") {
                                        const allocatedCashDisc = totalTreadPriceExclSum > 0 ? (itemBilledExcl / totalTreadPriceExclSum) * cashDisc : 0;
                                        netTaxableBaseExcl = Math.max(0, itemBilledExcl - allocatedCashDisc);
                                    }

                                    netTax += netTaxableBaseExcl * (totalTaxRate / 100);
                                });

                                const discountCalcMode1 = (rmsSettings && rmsSettings.CASH_DISCOUNT_CALCULATION_MODE ? rmsSettings.CASH_DISCOUNT_CALCULATION_MODE : "AFTER_TAX").toString().toUpperCase();
                                const beforeTax = discountCalcMode1 === "BEFORE_TAX";
                                const netSub = beforeTax ? Math.max(0, totalTreadPriceExclSum - cashDisc) : totalTreadPriceExclSum;
                                showPricingPreview(netSub, netTax, cashDisc, beforeTax);
                                renderBilledItemsTable(currentBillItems);
                            }
                            return;
                        }

                        const rules = Array.isArray(scheme.RULES) ? scheme.RULES : [];
                        const fallbackDisc = parseFloat(scheme.FALLBACK_DISCOUNT || 0);
                        const calcMethod = (scheme.CALCULATION_METHOD || "PERCENTAGE_BASE").toUpperCase();

                        let totalSchemeDiscount = 0;
                        let initialBilledTotal = 0;
                        let matchedRulesCount = 0;

                        currentBillItems.forEach(item => {
                            const qty = parseFloat(item.QNTY || item.QUANTITY || 1);
                            const basePrice = parseFloat(item.PRICE_INCL_TAX || item.PRICE || item.MRP || (parseFloat(item.TOTAL_AMOUNT || 0) / (qty || 1))) || 0;
                            const mrp = parseFloat(item.MRP || basePrice);
                            const landingCost = parseFloat(item.PURCHASE_RATE || item.COST_PRICE || (basePrice * 0.7));
                            let itemCatId = parseInt(item.CATEGORY_ID || item.CAT_ID || item.PRODUCT_CATEGORY_ID || item.ITEM_CAT_ID || 0);
                            let itemSubCatId = parseInt(item.SUBCATEGORY_ID || item.SUBCAT_ID || item.PRODUCT_SUBCATEGORY_ID || 0);
                            const itemPricingId = parseInt(item.PRICING_ID || item.ITEM_ID || item.PRODUCT_ID || item.ID || 0);
                            const itemItemId = parseInt(item.ITEM_ID || 0);
                            const itemBrand = (item.BRAND_NAME || item.BRAND || "").trim().toLowerCase();
                            const itemName = (item.ITEM_NAME || item.NAME || "").trim().toLowerCase();

                            // Fallback lookup category/subcategory from productMaster if missing on billed item
                            if ((itemCatId <= 0 || itemSubCatId <= 0) && typeof productMaster !== "undefined" && Array.isArray(productMaster)) {
                                const prod = productMaster.find(p => (itemPricingId > 0 && (parseInt(p.PRICING_ID || 0) === itemPricingId || parseInt(p.ID || 0) === itemPricingId)) || (itemItemId > 0 && (parseInt(p.ITEM_ID || 0) === itemItemId || parseInt(p.ID || 0) === itemItemId)));
                                if (prod) {
                                    if (itemCatId <= 0)
                                        itemCatId = parseInt(prod.CATEGORY_ID || prod.CAT_ID || prod.ITEM_CAT_ID || 0);
                                    if (itemSubCatId <= 0)
                                        itemSubCatId = parseInt(prod.SUBCATEGORY_ID || prod.SUBCAT_ID || 0);
                                }
                            }

                            const lineItemTotal = basePrice * qty;
                            initialBilledTotal += lineItemTotal;

                            let matchedRule = null;
                            if (rules.length) {
                                // 1. Direct Item / Pricing ID match
                                if (itemPricingId > 0) {
                                    matchedRule = rules.find(r => {
                                        const rApply = (r.APPLY_ON || "").toUpperCase();
                                        const rItemId = parseInt(r.PRICING_ID || r.ITEM_ID || 0);
                                        return (rApply === "ITEM" || rItemId > 0) && rItemId === itemPricingId;
                                    });
                                }
                                // 2. Subcategory match
                                if (!matchedRule && itemSubCatId > 0) {
                                    matchedRule = rules.find(r => {
                                        const rApply = (r.APPLY_ON || "").toUpperCase();
                                        const rSubCatId = parseInt(r.SUBCATEGORY_ID || 0);
                                        return (rApply === "SUBCATEGORY" || rSubCatId > 0) && rSubCatId === itemSubCatId;
                                    });
                                }
                                // 3. Category match
                                if (!matchedRule && itemCatId > 0) {
                                    matchedRule = rules.find(r => {
                                        const rApply = (r.APPLY_ON || "").toUpperCase();
                                        const rCatId = parseInt(r.CATEGORY_ID || 0);
                                        return (rApply === "CATEGORY" || rCatId > 0) && rCatId === itemCatId;
                                    });
                                }
                                // 4. Brand match
                                if (!matchedRule && (itemBrand || itemName)) {
                                    matchedRule = rules.find(r => {
                                        const rApply = (r.APPLY_ON || "").toUpperCase();
                                        const rBrand = (r.BRAND_NAME || "").trim().toLowerCase();
                                        return rBrand && (rApply === "BRAND" || rBrand.length > 0) && (itemName.includes(rBrand) || (itemBrand && itemBrand.includes(rBrand)));
                                    });
                                }
                                // 5. All Items rule
                                if (!matchedRule) {
                                    matchedRule = rules.find(r => {
                                        const rApply = (r.APPLY_ON || "").toUpperCase();
                                        return rApply === "ALL" || rApply === "ALL_ITEMS";
                                    });
                                }
                            }

                            let discType = "PERCENTAGE";
                            let discVal = 0;
                            let minMarginFloor = 0;
                            let minQtySlab = 1;
                            let ruleApplied = false;

                            if (matchedRule) {
                                minQtySlab = parseInt(matchedRule.MIN_QTY_SLAB || 1);
                                if (qty >= minQtySlab) {
                                    ruleApplied = true;
                                    matchedRulesCount++;
                                    discType = (matchedRule.DISCOUNT_TYPE || "PERCENTAGE").toUpperCase();
                                    discVal = parseFloat(matchedRule.DISCOUNT_VALUE || 0);
                                    minMarginFloor = parseFloat(matchedRule.MIN_MARGIN_FLOOR || 0);
                                }
                            } else if (fallbackDisc > 0) {
                                discVal = fallbackDisc;
                            }

                            let unitDiscount = 0;
                            let discPercentage = 0;

                            if (ruleApplied || (discVal > 0 && !matchedRule)) {
                                if (calcMethod === "FIXED_PRICE" || discType === "FIXED_PRICE") {
                                    unitDiscount = Math.max(0, basePrice - discVal);
                                    discPercentage = basePrice > 0 ? ((unitDiscount / basePrice) * 100) : 0;
                                } else if (calcMethod === "COST_PLUS" || discType === "COST_PLUS") {
                                    const costPlusPrice = landingCost * (1 + discVal / 100);
                                    unitDiscount = Math.max(0, basePrice - costPlusPrice);
                                    discPercentage = basePrice > 0 ? ((unitDiscount / basePrice) * 100) : 0;
                                } else if (calcMethod === "PERCENTAGE_MRP" || discType === "PERCENTAGE_MRP") {
                                    unitDiscount = mrp * (discVal / 100);
                                    discPercentage = discVal;
                                } else if (discType === "AMOUNT" || discType === "AMOUNT_OFF") {
                                    unitDiscount = discVal;
                                    discPercentage = basePrice > 0 ? ((unitDiscount / basePrice) * 100) : 0;
                                } else {
                                    unitDiscount = basePrice * (discVal / 100);
                                    discPercentage = discVal;
                                }

                                if (minMarginFloor > 0 && landingCost > 0) {
                                    const discountedPrice = basePrice - unitDiscount;
                                    const currentMargin = discountedPrice > 0 ? ((discountedPrice - landingCost) / discountedPrice * 100) : 0;
                                    if (currentMargin < minMarginFloor) {
                                        const clampedPrice = landingCost / (1 - minMarginFloor / 100);
                                        unitDiscount = Math.max(0, basePrice - clampedPrice);
                                        discPercentage = basePrice > 0 ? ((unitDiscount / basePrice) * 100) : 0;
                                    }
                                }
                            }

                            const itemDiscountTotal = Math.max(0, unitDiscount * qty);
                            totalSchemeDiscount += itemDiscountTotal;
                            item._scheme_discount = itemDiscountTotal;

                            // Item-level Trade Discount assignment
                            item.TREAD_DISC_AMOUNT = parseFloat(unitDiscount.toFixed(2));
                            item.TREAD_DISC_PERCENTAGE = parseFloat(discPercentage.toFixed(2));
                            item.TOTAL_TREAD_DISC = parseFloat(itemDiscountTotal.toFixed(2));

                            if (ruleApplied && matchedRule) {
                                item._scheme_rule_name = matchedRule.RULE_NAME || matchedRule.BRAND_NAME || matchedRule.CATEGORY_NAME || "Matrix Rule";
                            } else if (matchedRule && !ruleApplied) {
                                item._scheme_rule_name = `Min Qty (${minQtySlab}) Not Met`;
                            } else if (fallbackDisc > 0) {
                                item._scheme_rule_name = "Fallback Discount";
                            } else {
                                item._scheme_rule_name = "No Scheme Match";
                            }
                        });

                        const overallDiscountPercent = initialBilledTotal > 0 ? ((totalSchemeDiscount / initialBilledTotal) * 100) : 0;

                        $("#checkout_scheme_badge_title_items").text(scheme.SCHEME_NAME);
                        $("#checkout_scheme_badge_code_items").text(scheme.SCHEME_CODE);
                        $("#checkout_scheme_info_text_items").html(`Active &bull; Matrix matched <strong>${matchedRulesCount} item rules</strong> &bull; Total scheme discount: <strong>Rs. ${totalSchemeDiscount.toFixed(2)} (${overallDiscountPercent.toFixed(1)}%)</strong>`);
                        $("#checkout_scheme_info_badge_items").removeClass("d-none");
                        $("#scheme_auto_tag_items").text(scheme.VISIBILITY_SCOPE === "AUTO_SELECT" ? "Auto-Selected" : "Active Scheme");

                        if (!forceRecalc) {
                            renderBilledItemsTable(currentBillItems);
                            return;
                        }

                        const cashDiscount = Math.max(0, parseFloat($("#discount_amount").val()) || 0);

                        let isInclusive = true;
                        const settingTaxMode2 = (rmsSettings.TAX_CALCULATION_MODE || "INCLUSIVE").toString().toUpperCase();
                        if (settingTaxMode2 === "EXCLUSIVE") {
                            isInclusive = false;
                        } else if (settingTaxMode2 === "INCLUSIVE") {
                            isInclusive = true;
                        } else if (currentBillMaster && currentBillMaster.IS_INCLUSIVE_OF_TAX) {
                            isInclusive = (currentBillMaster.IS_INCLUSIVE_OF_TAX === "YES");
                        }

                        let totalTreadPriceExclSum = 0;
                        currentBillItems.forEach(item => {
                            const qty = parseFloat(item.QNTY || item.QUANTITY || item.QNTY_BILLED || 1);
                            const totalTaxRate = RmsTax.rates(item).total;

                            let baseUnitPrice = parseFloat(item.PRICE_INCL_TAX || item.PRICE || item.MRP || (parseFloat(item.TOTAL_AMOUNT || 0) / (qty || 1))) || 0;
                            if (!isInclusive && item.PRICE_EXCL_TAX > 0) {
                                baseUnitPrice = parseFloat(item.PRICE_EXCL_TAX);
                            }
                            const unitPriceExcl = isInclusive ? (baseUnitPrice / (1 + (totalTaxRate / 100))) : baseUnitPrice;
                            const itemBilledExcl = unitPriceExcl * qty;
                            const schemeDiscIncl = parseFloat(item._scheme_discount || item.TOTAL_TREAD_DISC || 0);
                            const schemeDiscExcl = isInclusive ? (schemeDiscIncl / (1 + (totalTaxRate / 100))) : schemeDiscIncl;
                            totalTreadPriceExclSum += Math.max(0, itemBilledExcl - schemeDiscExcl);
                        });

                        let netTaxAmount = 0;
                        currentBillItems.forEach(item => {
                            const qty = parseFloat(item.QNTY || item.QUANTITY || item.QNTY_BILLED || 1);
                            const totalTaxRate = RmsTax.rates(item).total;

                            let baseUnitPrice = parseFloat(item.PRICE_INCL_TAX || item.PRICE || item.MRP || (parseFloat(item.TOTAL_AMOUNT || 0) / (qty || 1))) || 0;
                            if (!isInclusive && item.PRICE_EXCL_TAX > 0) {
                                baseUnitPrice = parseFloat(item.PRICE_EXCL_TAX);
                            }
                            const unitPriceExcl = isInclusive ? (baseUnitPrice / (1 + (totalTaxRate / 100))) : baseUnitPrice;
                            const itemBilledExcl = unitPriceExcl * qty;
                            const schemeDiscIncl = parseFloat(item._scheme_discount || item.TOTAL_TREAD_DISC || 0);
                            const schemeDiscExcl = isInclusive ? (schemeDiscIncl / (1 + (totalTaxRate / 100))) : schemeDiscIncl;
                            const treadPriceExcl = Math.max(0, itemBilledExcl - schemeDiscExcl);

                            const discountCalcMode2 = (rmsSettings && rmsSettings.CASH_DISCOUNT_CALCULATION_MODE ? rmsSettings.CASH_DISCOUNT_CALCULATION_MODE : "AFTER_TAX").toString().toUpperCase();
                            let netTaxableBaseExcl = treadPriceExcl;
                            if (discountCalcMode2 === "BEFORE_TAX") {
                                const allocatedCashDisc = totalTreadPriceExclSum > 0 ? (treadPriceExcl / totalTreadPriceExclSum) * cashDiscount : 0;
                                netTaxableBaseExcl = Math.max(0, treadPriceExcl - allocatedCashDisc);
                            }

                            netTaxAmount += netTaxableBaseExcl * (totalTaxRate / 100);
                        });

                        const discountCalcMode2 = (rmsSettings && rmsSettings.CASH_DISCOUNT_CALCULATION_MODE ? rmsSettings.CASH_DISCOUNT_CALCULATION_MODE : "AFTER_TAX").toString().toUpperCase();
                        const beforeTax = discountCalcMode2 === "BEFORE_TAX";
                        const netSubtotal = beforeTax ? Math.max(0, totalTreadPriceExclSum - cashDiscount) : totalTreadPriceExclSum;
                        showPricingPreview(netSubtotal, netTaxAmount, cashDiscount, beforeTax);
                        renderBilledItemsTable(currentBillItems);
                    };


                    const savePricingSchemeToBackend = (schemeId) => {
                        if (!currentBillMaster || !currentBillMaster.ID) {
                            toastr.error("No invoice selected!", "Pricing Scheme", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        const btn = $("#apply_pricing_scheme_btn");
                        setActionButtonLoading(btn, true, "Applying...");

                        schemeId = parseInt(schemeId || 0);
                        const scheme = activePricingSchemes.find(s => parseInt(s.ID) === schemeId);
                        const schemeCode = scheme ? scheme.SCHEME_CODE : "";

                        applyPricingSchemeToCheckout(schemeId, true);

                        let schemeDiscSum = 0;
                        let billBaseSum = 0;
                        currentBillItems.forEach(item => {
                            const qty = parseFloat(item.QNTY || item.QUANTITY || 1);
                            const basePrice = parseFloat(item.PRICE_INCL_TAX || item.PRICE || item.MRP || (parseFloat(item.TOTAL_AMOUNT || 0) / (qty || 1))) || 0;
                            billBaseSum += basePrice * qty;
                            schemeDiscSum += parseFloat(item.TOTAL_TREAD_DISC || item._scheme_discount || 0);
                        });
                        const overallPct = billBaseSum > 0 ? ((schemeDiscSum / billBaseSum) * 100) : 0;

                        const itemsDiscountPayload = currentBillItems.map(item => ({
                                ID: item.ID,
                                TREAD_DISC_AMOUNT: item.TREAD_DISC_AMOUNT || 0,
                                TREAD_DISC_PERCENTAGE: item.TREAD_DISC_PERCENTAGE || 0,
                                TOTAL_TREAD_DISC: item.TOTAL_TREAD_DISC || item._scheme_discount || 0
                            }));

                        const submitScheme = (managerPin = "") => {
                            $.ajax({
                                url: "/api/rms_sale_save/apply_pricing_scheme",
                                type: "POST",
                                data: {
                                    ID: currentBillMaster.ID,
                                    PRICING_SCHEME_ID: schemeId,
                                    PRICING_SCHEME_CODE: schemeCode,
                                    // These fields are retained for compatibility; the server ignores client math.
                                    TREAD_DISC_AMOUNT: schemeDiscSum,
                                    TREAD_DISC_PERCENTAGE: overallPct,
                                    ITEMS_DISCOUNT_JSON: JSON.stringify(itemsDiscountPayload),
                                    MANAGER_PIN: managerPin
                                },
                                headers: rmsHeaders(),
                                success: (resp) => {
                                    let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                                    if (parseInt(json.SUCCESS || 0) > 0) {
                                        const rs = json.RS || {};
                                        if (rs.MASTER)
                                            currentBillMaster = rs.MASTER;
                                        if (rs.ITEMS)
                                            currentBillItems = rs.ITEMS;

                                        showStoredBillTotals(currentBillMaster);
                                        applyPricingSchemeToCheckout(schemeId, false);
                                        recalculateServiceCharge(currentPaymentGrandTotal());
                                        applyPaymentQuickAction("cash_full");
                                        toastr.success(schemeId > 0 ? "Pricing Scheme applied and updated in backend!" : "Pricing Scheme cleared and updated in backend!", "Pricing Scheme", {closeButton: true, tapToDismiss: false});
                                    } else {
                                        toastr.error(json.MESSAGE || json.MASSAGE || "Could not update pricing scheme in backend.", "Pricing Scheme", {closeButton: true, tapToDismiss: false});
                                    }
                                },
                                error: () => {
                                    toastr.error("Failed to connect to server.", "Pricing Scheme", {closeButton: true, tapToDismiss: false});
                                },
                                complete: () => {
                                    setActionButtonLoading(btn, false);
                                }
                            });
                        };

                        const maxDiscountWithoutManager = parseFloat(rmsSettings.MAX_DISCOUNT_WITHOUT_MANAGER || 0);
                        const schemeRequiresApproval = scheme && parseInt(rmsSettings.MANAGER_PIN_ENABLED || 0) > 0 && parseFloat(scheme.MAX_DISCOUNT_PERCENT || 0) > maxDiscountWithoutManager;
                        if (schemeRequiresApproval) {
                            requestManagerApproval("Approve pricing scheme").then(pin => {
                                if (pin === null) {
                                    setActionButtonLoading(btn, false);
                                    return;
                                }
                                submitScheme(pin || "");
                            });
                        } else {
                            submitScheme("");
                        }
                    };

                    const renderBilledItemsTable = (items) => {
                        let tbody = $("#billed_items_table tbody");
                        tbody.empty();
                        $.each(items || [], function (index, item) {
                            const name = item.ITEM_NAME || item.NAME || item.PARTICULARS || item.ITEM_CODE || "";
                            if (name) {
                                const qty = parseFloat(item.QNTY || item.QUANTITY || item.QNTY_BILLED || 1);
                                const origTotal = parseFloat(item.TOTAL_AMOUNT || item.TOTAL_AMOUNT_INCL_TAX || item.BILLED_AMOUNT || 0);
                                const schemeDisc = parseFloat(item._scheme_discount || item.TOTAL_TREAD_DISC || 0);
                                const netTotal = Math.max(0, origTotal - schemeDisc);

                                let schemeBadge = "";
                                let amountTdContent = `Rs. ${origTotal.toFixed(2)}`;

                                if (schemeDisc > 0) {
                                    const discPct = origTotal > 0 ? ((schemeDisc / origTotal) * 100).toFixed(0) : 0;
                                    schemeBadge = `<div class="mt-0.5"><span class="badge bg-indigo-subtle text-indigo fs-11"><i class="ti ti-tag me-1"></i>${escapeHtml(item._scheme_rule_name || "Scheme Discount")} (${discPct}% Off / -Rs. ${schemeDisc.toFixed(2)})</span></div>`;
                                    amountTdContent = `<div class="small text-muted text-decoration-line-through">Rs. ${origTotal.toFixed(2)}</div><div class="fw-bold text-success">Rs. ${netTotal.toFixed(2)}</div>`;
                                }

                                let row = `
                                    <tr>
                                        <td class="text-center">${index + 1}</td>
                                        <td>
                                            <div class="fw-semibold">${escapeHtml(name)}</div>
                                            ${item.DESCRIPTION ? `<div class="small text-muted">${escapeHtml(item.DESCRIPTION).replace(/\n/g, "<br>")}</div>` : ``}
                                            ${schemeBadge}
                                        </td>
                                        <td class="text-center">${qty}</td>
                                        <td class="text-end">${amountTdContent}</td>
                                    </tr>
                                `;
                                tbody.append(row);
                            }
                        });
                    };


                    function loadBillDetails(master, items, feedback) {

                        // ===== Bill Details =====
                        $("#invoice_no").text(master.VCH_NO || master.SL_NO);
                        $("#invoice_date").text(master.CREATE_ON ? new Date(master.CREATE_ON * 1000).toLocaleDateString() : "-");

                        // Customer info (if blank, default)
                        $("#customer_name_input").val(master.BUYER_NAME || "WALK-IN CUSTOMER");
                        $("#customer_phone_input").val(master.BUYER_PHONE_NO || "");
                        updateOnlinePaymentContextBox(master);
                        load_customer_history(true);
                        loadFeedbackDetails(feedback || {});

                        // ===== Total Summary =====
                        showStoredBillTotals(master);

                        // ===== Discount Section =====
                        let discountPercent = parseFloat(master.CASH_DISC_PERCENTAGE || 0);
                        let discountAmount = parseFloat(master.CASH_DISC_AMOUNT || 0);
                        const initialBilledAmount = parseFloat(master.SUM_BILLED_AMOUNT || master.SUM_BILLED_AMOUNT_INCL_TAX || 0) || (parseFloat(master.SUM_BILLED_AMOUNT_EXCL_TAX || 0) + parseFloat(master.TAX_AMOUNT || 0));
                        if (discountPercent > 0 && discountAmount <= 0 && initialBilledAmount > 0) {
                            discountAmount = (initialBilledAmount * discountPercent) / 100;
                        }

                        $("#discount_percent").val(discountPercent.toFixed(2));
                        $("#discount_amount").val(discountAmount.toFixed(2));
                        updateCouponDisplay(master);

                        currentBillItems = items || [];
                        load_active_pricing_schemes(() => {
                            let targetSchemeId = parseInt(master.PRICING_SCHEME_ID || 0);
                            if (targetSchemeId <= 0 && activePricingSchemes.length) {
                                const mode = (master.DELIVERY_MODE || "ALL").toUpperCase();
                                const customerGroupId = parseInt(master.CUSTOMER_GROUP_ID || 0);
                                const autoScheme = activePricingSchemes.find(s => {
                                    if (s.DELIVERY_MODE !== "ALL" && s.DELIVERY_MODE !== mode)
                                        return false;
                                    if (s.CUSTOMER_GROUP_ID > 0 && s.CUSTOMER_GROUP_ID === customerGroupId)
                                        return true;
                                    if (s.VISIBILITY_SCOPE === "AUTO_SELECT")
                                        return true;
                                    return false;
                                });
                                if (autoScheme) {
                                    targetSchemeId = autoScheme.ID;
                                }
                            }

                            $("#checkout_pricing_scheme_id_items").val(targetSchemeId);
                            if (targetSchemeId > 0) {
                                applyPricingSchemeToCheckout(targetSchemeId, false);
                            } else {
                                $("#checkout_scheme_info_badge_items").addClass("d-none");
                                renderBilledItemsTable(currentBillItems);
                            }
                        });

                        // ===== Payment Receipt =====
                        let cash = parseFloat(master.RECEIPT_TO_CASH || 0);
                        let bank = parseFloat(master.RECEIPT_TO_BANK || 0);
                        let giftCard = parseFloat(master.RECEIPT_TO_GIFT_CARD || 0);
                        let totalPaid = parseFloat(master.RECEIPT_TOTAL || 0);
                        let tipAmount = parseFloat(master.TIP_AMOUNT || 0);
                        let serviceChargeAmount = parseFloat(master.SERVICE_CHARGE_AMOUNT || 0);
                        let serviceChargePercent = parseFloat(master.SERVICE_CHARGE_PERCENTAGE || 0);
                        const billStatus = (master.VCH_STATUS || "").toString().toUpperCase();
                        if (billStatus !== "PAID" && totalPaid <= 0 && serviceChargeAmount <= 0 && serviceChargePercent <= 0 && parseFloat(rmsSettings.SERVICE_CHARGE_PERCENT || 0) > 0) {
                            serviceChargePercent = parseFloat(rmsSettings.SERVICE_CHARGE_PERCENT || 0);
                            serviceChargeAmount = RmsTax.roundValue(currentPaymentGrandTotal() * serviceChargePercent / 100, 2);
                        }
                        let invoiceDue = Math.max(0, parseFloat(master.OUTSTANDING_BALANCE || 0));

                        $("#receipt_cash_input").val(cash.toFixed(2));
                        $("#receipt_bank_input").val(bank.toFixed(2));
                        $("#receipt_gift_card_input").val(giftCard.toFixed(2));
                        $("#gift_card_code_input").val(master.GIFT_CARD_CODE || "");
                        $("#tip_amount_input").val(tipAmount.toFixed(2));
                        $("#tip_payment_mode").val(master.TIP_PAYMENT_MODE || "CASH");
                        $("#service_charge_amount").val(serviceChargeAmount.toFixed(2));
                        $("#service_charge_percent").val(serviceChargePercent.toFixed(2));
                        const billedAmount = initialBilledAmount;
                        const totalDiscountAmount = (discountAmount + parseFloat(master.COUPON_DISCOUNT || 0));
                        $("#invoice_billed_status").text(billedAmount.toFixed(2));
                        $("#invoice_discount_status").text(totalDiscountAmount.toFixed(2));
                        $("#invoice_payable_status").text(parseFloat(master.GRAND_TOTAL || 0).toFixed(2));
                        $("#receipt_total_display").text(totalPaid.toFixed(2));
                        updateReceiptSummary();
                        applyOnlinePaymentPreset(master);
                        applyDefaultPaymentMode(master);
                        const hasRefund = ["REFUNDED", "PARTIALLY_REFUNDED"].indexOf(billStatus) >= 0
                                || (parseFloat(master.RETURN_VCH_AMOUNT || 0) > 0.01);
                        const paymentClosed = ["VOID", "REFUNDED", "PARTIALLY_REFUNDED", "PAID"].indexOf(billStatus) >= 0;
                        $("#submit_bill_receipt").prop("disabled", paymentClosed);
                        $("#void_bill_btn").prop("disabled", billStatus === "VOID" || hasRefund);
                        $("#refund_bill_btn").prop("disabled", billStatus === "VOID" || billStatus === "REFUNDED");
                        const paymentTab = document.querySelector('[data-bs-target="#bill_payment_tab"]');
                        if (paymentTab && window.bootstrap && bootstrap.Tab) {
                            bootstrap.Tab.getOrCreateInstance(paymentTab).show();
                        }
                    }

                    const updateCouponDisplay = (master) => {
                        const code = master && master.COUPON_CODE ? master.COUPON_CODE : "";
                        const discount = parseFloat(master && master.COUPON_DISCOUNT ? master.COUPON_DISCOUNT : 0) || 0;
                        $("#coupon_code_input").val(code);
                        $("#coupon_discount_display").text(discount.toFixed(2));
                        $("#coupon_applied_badge").toggleClass("d-none", !(code && discount > 0));
                        $("#coupon_status_text").text(code && discount > 0 ? `${code} applied.` : "No coupon applied.");
                    };

                    const couponMessage = (message) => {
                        const messages = {
                            "COUPON_CODE_REQUIRED": "Enter coupon code.",
                            "BILL_AMOUNT_REQUIRED": "Bill amount is required.",
                            "COUPON_NOT_FOUND": "Coupon not found.",
                            "COUPON_NOT_STARTED": "Coupon is not active yet.",
                            "COUPON_EXPIRED": "Coupon has expired.",
                            "MIN_ORDER_AMOUNT_NOT_MET": "Minimum bill amount not met for this coupon.",
                            "COUPON_USAGE_LIMIT_REACHED": "Coupon usage limit reached.",
                            "COUPON_USER_LIMIT_REACHED": "Customer usage limit reached for this coupon.",
                            "COUPON_DISCOUNT_ZERO": "Coupon discount is zero.",
                            "INVOICE_REQUIRED": "No invoice selected.",
                            "INVOICE_NOT_FOUND": "Invoice not found."
                        };
                        return messages[message] || message || "Coupon action failed.";
                    };

                    const apply_rms_coupon = () => {
                        if (!currentBillMaster || !currentBillMaster.ID) {
                            toastr.error("No invoice selected.", "Coupon", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        const code = ($("#coupon_code_input").val() || "").trim();
                        if (code === "") {
                            toastr.error("Enter coupon code.", "Coupon", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        const btn = $("#apply_coupon_btn");
                        btn.prop("disabled", true).text("Applying");
                        $.ajax({
                            url: "/api/rms_sale_save/apply_coupon",
                            type: "POST",
                            data: {ID: currentBillMaster.ID, COUPON_CODE: code},
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                                if (parseInt(json.SUCCESS || 0) > 0) {
                                    currentBillMaster = json.RS || currentBillMaster;
                                    updateCouponDisplay(currentBillMaster);
                                    showStoredBillTotals(currentBillMaster);
                                    recalculateServiceCharge(currentPaymentGrandTotal());
                                    updateReceiptSummary();
                                    toastr.success("Coupon applied.", "Coupon", {closeButton: true, tapToDismiss: false});
                                } else {
                                    toastr.error(couponMessage(json.MESSAGE || json.MASSAGE), "Coupon", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            error: () => {
                                toastr.error("Coupon action failed.", "Coupon", {closeButton: true, tapToDismiss: false});
                            },
                            complete: () => {
                                btn.prop("disabled", false).text("Apply");
                            }
                        });
                    };

                    const remove_rms_coupon = () => {
                        if (!currentBillMaster || !currentBillMaster.ID) {
                            toastr.error("No invoice selected.", "Coupon", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        const btn = $("#remove_coupon_btn");
                        btn.prop("disabled", true).text("Removing");
                        $.ajax({
                            url: "/api/rms_sale_save/remove_coupon",
                            type: "POST",
                            data: {ID: currentBillMaster.ID},
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                                if (parseInt(json.SUCCESS || 0) > 0) {
                                    currentBillMaster = json.RS || currentBillMaster;
                                    updateCouponDisplay(currentBillMaster);
                                    showStoredBillTotals(currentBillMaster);
                                    recalculateServiceCharge(currentPaymentGrandTotal());
                                    updateReceiptSummary();
                                    toastr.success("Coupon removed.", "Coupon", {closeButton: true, tapToDismiss: false});
                                } else {
                                    toastr.error(couponMessage(json.MESSAGE || json.MASSAGE), "Coupon", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            error: () => {
                                toastr.error("Coupon action failed.", "Coupon", {closeButton: true, tapToDismiss: false});
                            },
                            complete: () => {
                                btn.prop("disabled", false).text("Remove");
                            }
                        });
                    };

                    const customerHistoryPhone = () => ($("#customer_phone_input").val() || "").replace(/\D+/g, "").slice(-10);

                    const resetCustomerHistory = () => {
                        $("#customer_history_box").addClass("d-none");
                        $("#customer_history_visits").text("0 visits");
                        $("#customer_history_name").text("-");
                        $("#customer_history_spend").text("0.00");
                        $("#customer_history_avg").text("0.00");
                        $("#customer_history_last").text("-");
                        $("#customer_history_loyalty_points").text("0");
                        $("#customer_history_loyalty_tier").text("-");
                        $("#customer_history_items").html("No item history.");
                        $("#customer_history_invoices").html("No previous bills.");
                        $("#customer_history_feedback").html("No feedback yet.");
                    };

                    const load_customer_history = (silent = false) => {
                        const phone = customerHistoryPhone();
                        if (phone.length < 6) {
                            resetCustomerHistory();
                            return;
                        }
                        const btn = $("#load_customer_history_btn");
                        if (!silent) {
                            btn.prop("disabled", true).text("Loading");
                        }
                        $.ajax({
                            url: "/api/rms_order/customer_history",
                            type: "GET",
                            data: {phone: $("#customer_phone_input").val()},
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                                if (parseInt(json.SUCCESS || 0) > 0) {
                                    renderCustomerHistory(json);
                                } else {
                                    resetCustomerHistory();
                                    if (!silent) {
                                        toastr.error(json.MESSAGE || json.MASSAGE || "Customer history not found.", "Customer", {closeButton: true, tapToDismiss: false});
                                    }
                                }
                            },
                            error: () => {
                                resetCustomerHistory();
                                if (!silent) {
                                    toastr.error("Unable to load customer history.", "Customer", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            complete: () => {
                                if (!silent) {
                                    btn.prop("disabled", false).text("History");
                                }
                            }
                        });
                    };

                    const renderCustomerHistory = (data) => {
                        const summary = data.SUMMARY || {};
                        const visits = parseInt(summary.VISITS || 0);
                        $("#customer_history_box").removeClass("d-none");

                        if (summary.CUSTOMER_NAME && summary.CUSTOMER_NAME.trim() !== "" && summary.CUSTOMER_NAME !== "WALK-IN CUSTOMER") {
                            $("#customer_name_input").val(summary.CUSTOMER_NAME);
                        }

                        $("#customer_history_visits").text(visits + (visits === 1 ? " visit" : " visits"));
                        $("#customer_history_name").text(summary.CUSTOMER_NAME || $("#customer_name_input").val() || "-");
                        $("#customer_history_spend").text(formatCrmMoney(summary.TOTAL_SPEND || 0));
                        $("#customer_history_avg").text(formatCrmMoney(summary.AVG_BILL || 0));
                        $("#customer_history_last").text(summary.LAST_VISIT_ON > 0 ? formatCustomerHistoryTime(summary.LAST_VISIT_ON) : "-");
                        const loyalty = data.LOYALTY || {};
                        const loyaltyPoints = parseInt(loyalty.LOYALTY_POINTS || loyalty.POINTS || 0);
                        $("#customer_history_loyalty_points").text(loyaltyPoints);
                        $("#customer_history_loyalty_tier").text(loyalty.CURRENT_TIER || (loyalty.ID ? "NEW" : "-"));

                        const topItems = (data.TOP_ITEMS || []).slice(0, 5);
                        $("#customer_history_items").html(topItems.length ? topItems.map(item => {
                            return `<span class="badge bg-light text-dark me-1 mb-1">${escapeHtml(item.ITEM_NAME || "-")} x ${parseFloat(item.QNTY || 0)}</span>`;
                        }).join("") : "No item history.");

                        const invoices = (data.INVOICES || []).slice(0, 5);
                        $("#customer_history_invoices").html(invoices.length ? invoices.map(row => {
                            return `<div class="d-flex justify-content-between border-bottom py-1">
                <span>${escapeHtml(row.VCH_NO || "-")} <span class="text-muted">${escapeHtml(formatCustomerHistoryTime(row.LONGDATE))}</span></span>
                <span class="fw-semibold">${formatCrmMoney(row.GRAND_TOTAL || 0)}</span>
            </div>`;
                        }).join("") : "No previous bills.");

                        const feedback = (data.FEEDBACK || []).slice(0, 3);
                        $("#customer_history_feedback").html(feedback.length ? feedback.map(row => {
                            const rating = parseInt(row.RATING || 0) > 0 ? `${parseInt(row.RATING)}/5` : "-";
                            return `<div class="border-bottom py-1">
                <span class="badge bg-secondary me-1">${escapeHtml(row.FEEDBACK_TYPE || "GENERAL")}</span>
                <span class="fw-semibold">${rating}</span>
                <span class="text-muted">${escapeHtml(row.FEEDBACK_NOTE || "")}</span>
            </div>`;
                        }).join("") : "No feedback yet.");
                    };

                    const formatCrmMoney = (value) => parseFloat(value || 0).toLocaleString("en-IN", {minimumFractionDigits: 2, maximumFractionDigits: 2});

                    const formatCustomerHistoryTime = (value) => {
                        const timestamp = parseInt(value || 0);
                        return timestamp > 0 ? new Date(timestamp * 1000).toLocaleDateString() : "-";
                    };

                    const resetFeedbackForm = () => {
                        $("#feedback_id").val("");
                        $("#feedback_rating").val("0");
                        $("#feedback_food_rating").val("0");
                        $("#feedback_service_rating").val("0");
                        $("#feedback_ambience_rating").val("0");
                        $("#feedback_type").val("GENERAL");
                        $("#feedback_note").val("");
                        $("#feedback_follow_up_required").prop("checked", false);
                        $("#feedback_follow_up_status").val("OPEN");
                        $("#feedback_saved_badge").addClass("d-none");
                    };

                    const loadFeedbackDetails = (feedback) => {
                        resetFeedbackForm();
                        if (!feedback || !feedback.ID) {
                            return;
                        }
                        $("#feedback_id").val(feedback.ID || "");
                        $("#feedback_rating").val(parseInt(feedback.RATING || 0).toString());
                        $("#feedback_food_rating").val(parseInt(feedback.FOOD_RATING || 0));
                        $("#feedback_service_rating").val(parseInt(feedback.SERVICE_RATING || 0));
                        $("#feedback_ambience_rating").val(parseInt(feedback.AMBIENCE_RATING || 0));
                        $("#feedback_type").val(feedback.FEEDBACK_TYPE || "GENERAL");
                        $("#feedback_note").val(feedback.FEEDBACK_NOTE || "");
                        $("#feedback_follow_up_required").prop("checked", parseInt(feedback.FOLLOW_UP_REQUIRED || 0) > 0);
                        $("#feedback_follow_up_status").val(feedback.FOLLOW_UP_STATUS || "OPEN");
                        $("#feedback_saved_badge").removeClass("d-none");
                    };

                    const clampRating = (value) => Math.max(0, Math.min(5, parseInt(value || 0)));

                    const feedbackFormHasData = () => {
                        return clampRating($("#feedback_rating").val()) > 0
                                || clampRating($("#feedback_food_rating").val()) > 0
                                || clampRating($("#feedback_service_rating").val()) > 0
                                || clampRating($("#feedback_ambience_rating").val()) > 0
                                || ($("#feedback_note").val() || "").trim() !== "";
                    };

                    const save_customer_feedback = (silent = false, done = null) => {
                        if (!currentBillMaster || !currentBillMaster.ID) {
                            if (!silent) {
                                toastr.error("No invoice selected!", "Feedback", {closeButton: true, tapToDismiss: false});
                            }
                            if (typeof done === "function") {
                                done(false);
                            }
                            return;
                        }
                        if (!feedbackFormHasData()) {
                            if (!silent) {
                                toastr.error("Enter rating or comment first.", "Feedback", {closeButton: true, tapToDismiss: false});
                            }
                            if (typeof done === "function") {
                                done(false);
                            }
                            return;
                        }
                        let btn = $("#save_feedback_btn");
                        setActionButtonLoading(btn, true, "Saving...");
                        $.ajax({
                            url: "/api/rms_order/save_customer_feedback",
                            type: "POST",
                            data: {
                                INVOICE_ID: currentBillMaster.ID,
                                CUSTOMER_NAME: $("#customer_name_input").val(),
                                CUSTOMER_PHONE: $("#customer_phone_input").val(),
                                RATING: clampRating($("#feedback_rating").val()),
                                FOOD_RATING: clampRating($("#feedback_food_rating").val()),
                                SERVICE_RATING: clampRating($("#feedback_service_rating").val()),
                                AMBIENCE_RATING: clampRating($("#feedback_ambience_rating").val()),
                                FEEDBACK_TYPE: $("#feedback_type").val() || "GENERAL",
                                FEEDBACK_NOTE: $("#feedback_note").val(),
                                FOLLOW_UP_REQUIRED: $("#feedback_follow_up_required").prop("checked") ? 1 : 0,
                                FOLLOW_UP_STATUS: $("#feedback_follow_up_status").val() || "OPEN"
                            },
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                                let success = parseInt(json.SUCCESS || 0);
                                if (success > 0) {
                                    loadFeedbackDetails(json.RS || {});
                                    if (!silent) {
                                        toastr.success("Feedback saved.", "Feedback", {closeButton: true, tapToDismiss: false});
                                    }
                                    if (typeof done === "function") {
                                        done(true);
                                    }
                                } else {
                                    if (!silent) {
                                        toastr.error(json.MESSAGE || json.MASSAGE || "Feedback save failed.", "Feedback", {closeButton: true, tapToDismiss: false});
                                    }
                                    if (typeof done === "function") {
                                        done(false);
                                    }
                                }
                            },
                            error: () => {
                                if (!silent) {
                                    toastr.error("Feedback save failed.", "Feedback", {closeButton: true, tapToDismiss: false});
                                }
                                if (typeof done === "function") {
                                    done(false);
                                }
                            },
                            complete: () => {
                                setActionButtonLoading(btn, false);
                            }
                        });
                    };

                    const submit_bill_receipt = () => {
                        $(document).on("click", "#submit_bill_receipt", () => {
                            if (!currentBillMaster || !currentBillMaster.ID) {
                                toastr.error("No invoice selected!", "Payment", {closeButton: true, tapToDismiss: false});
                                return;
                            }

                            let btn = $("#submit_bill_receipt");
                            if (btn.prop("disabled")) {
                                return;
                            }

                            let cash = parseFloat($("#receipt_cash_input").val()) || 0;
                            let bank = parseFloat($("#receipt_bank_input").val()) || 0;
                            let giftCard = parseFloat($("#receipt_gift_card_input").val()) || 0;
                            const paid = RmsTax.roundValue(cash + bank + giftCard, 2);
                            const payable = currentSettlementTotal();
                            let due = Math.max(0, payable - paid);
                            if (normalizedOnlinePaymentStatus(currentBillMaster) === "PAID" && due > 0) {
                                toastr.error("This online order is marked paid. Settle the full amount before saving.", "Payment", {closeButton: true, tapToDismiss: false});
                                return;
                            }
                            if (paid <= 0 && payable > 0) {
                                toastr.error("Enter payment amount!", "Payment", {closeButton: true, tapToDismiss: false});
                                return;
                            }
                            if (parseInt(rmsSettings.ALLOW_PARTIAL_PAYMENT || 1) <= 0 && due > 0) {
                                toastr.error("Partial payment is disabled in Restaurant Settings.", "Payment", {closeButton: true, tapToDismiss: false});
                                return;
                            }
                            const discountPercent = parseFloat($("#discount_percent").val()) || 0;
                            const discountAmount = parseFloat($("#discount_amount").val()) || 0;
                            const maxDiscount = parseFloat(rmsSettings.MAX_DISCOUNT_WITHOUT_MANAGER || 0);
                            if ((discountPercent > maxDiscount || (maxDiscount <= 0 && discountAmount > 0)) && discountAmount > 0) {
                                requestManagerApproval("Approve discount").then(pin => {
                                    if (pin === null) {
                                        return;
                                    }
                                    submitBillPayment(btn, cash, bank, giftCard, due, pin || "");
                                });
                                return;
                            }

                            submitBillPayment(btn, cash, bank, giftCard, due, "");
                        });
                    };

                    const submitBillPayment = (btn, cash, bank, giftCard, due, managerPin = "") => {
                        setActionButtonLoading(btn, true, "Saving...");

                        $.ajax({
                            url: "/api/rms_sale_save/payment_submit",
                            type: "POST",
                            data: {
                                ID: currentBillMaster.ID,
                                BUYER_NAME: $("#customer_name_input").val(),
                                BUYER_PHONE_NO: $("#customer_phone_input").val(),
                                CASH_DISC_PERCENTAGE: parseFloat($("#discount_percent").val()) || 0,
                                CASH_DISC_AMOUNT: parseFloat($("#discount_amount").val()) || 0,
                                RECEIPT_TO_CASH: cash,
                                RECEIPT_TO_BANK: bank,
                                RECEIPT_TO_GIFT_CARD: giftCard,
                                TIP_AMOUNT: parseFloat($("#tip_amount_input").val()) || 0,
                                TIP_PAYMENT_MODE: $("#tip_payment_mode").val() || "CASH",
                                SERVICE_CHARGE_AMOUNT: parseFloat($("#service_charge_amount").val()) || 0,
                                SERVICE_CHARGE_PERCENTAGE: parseFloat($("#service_charge_percent").val()) || 0,
                                PRICING_SCHEME_ID: parseInt($("#checkout_pricing_scheme_id_items").val()) || 0,
                                PRICING_SCHEME_CODE: (currentAppliedScheme ? currentAppliedScheme.SCHEME_CODE : ""),
                                GIFT_CARD_CODE: $("#gift_card_code_input").val(),
                                MANAGER_PIN: managerPin
                            },
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = JSON.parse(resp);
                                let success = parseInt(json.SUCCESS);
                                if (success > 0) {
                                    currentBillMaster = json.RS;
                                    load_table_master();
                                    const closePaymentPanel = () => {
                                        $("#view_bill_receipt_sidebar").offcanvas("hide");
                                        if (due > 0) {
                                            toastr.warning("Partial payment saved. Balance due: " + due.toFixed(2), "Payment", {closeButton: true, tapToDismiss: false});
                                        } else {
                                            toastr.success("Payment saved successfully!", "Success", {closeButton: true, tapToDismiss: false});
                                        }
                                        if (window.NativePrinter && NativePrinter.getSettings().autoPrint && currentBillMaster && currentBillMaster.ID) {
                                            printBill(currentBillMaster.ID);
                                        }
                                    };
                                    if (feedbackFormHasData() && $("#feedback_saved_badge").hasClass("d-none")) {
                                        save_customer_feedback(false, closePaymentPanel);
                                    } else {
                                        closePaymentPanel();
                                    }
                                } else {
                                    const messages = {
                                        PARTIAL_PAYMENT_NOT_ALLOWED: "Partial payment is disabled in Restaurant Settings.",
                                        DISCOUNT_MANAGER_APPROVAL_REQUIRED: "Manager approval is required for this discount.",
                                        ONLINE_PAID_SETTLEMENT_REQUIRED: "This online paid order must be fully settled."
                                    };
                                    toastr.error(messages[json.MESSAGE || json.MASSAGE] || json.MESSAGE || json.MASSAGE || "Payment save failed!", "Failed", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            error: () => {
                                toastr.error("Payment save failed!", "Failed", {closeButton: true, tapToDismiss: false});
                            },
                            complete: () => {
                                setActionButtonLoading(btn, false);
                            }
                        });
                    };

                    const friendlyRefundMessage = (message) => {
                        const messages = {
                            "REFUND_REASON_REQUIRED": "Refund reason is required.",
                            "REFUND_REFERENCE_REQUIRED": "Refund reference is required.",
                            "REFUND_MODE_INVALID": "Select a valid refund payment mode.",
                            "REFUND_STOCK_ACTION_INVALID": "Select a valid stock action.",
                            "MANAGER_PIN_REQUIRED": "Manager PIN is required.",
                            "INVALID_MANAGER_PIN": "Manager PIN is invalid.",
                            "REFUND_PAYMENT_NOT_SETTLED": "The invoice must be fully settled before it can be refunded.",
                            "RETURN_ITEMS_REQUIRED": "Select at least one item quantity to return.",
                            "RETURN_ITEM_INVALID": "One or more return items are invalid.",
                            "RETURN_HISTORY_UNAVAILABLE": "This invoice has legacy return data without line-level history; ask an administrator to reconcile it first.",
                            "RETURN_QTY_EXCEEDED": "The requested quantity is greater than the remaining billed quantity.",
                            "RETURN_TOTAL_INVALID": "The return amount exceeds the remaining refundable amount.",
                            "REFUND_REFERENCE_ALREADY_USED": "That refund reference has already been used.",
                            "INVOICE_NOT_FOUND_OR_ALREADY_REFUNDED": "Invoice was not found or already has a completed refund.",
                            "REFUND_FAILED": "Refund could not be completed.",
                            "RETURN_FAILED": "Item return could not be completed.",
                            "RECIPE_STOCK_REVERSAL_FAILED": "Recipe stock could not be reversed safely.",
                            "RMS_APPROVAL_WRITE_FAILED": "Approval evidence could not be saved; no refund was applied."
                        };
                        return messages[message] || message || "Refund could not be completed.";
                    };

                    const refund_bill = () => {
                        $(document).on("click", "#refund_bill_btn", () => {
                            if (!currentBillMaster || !currentBillMaster.ID) {
                                toastr.error("No invoice selected!", "Refund / Return", {closeButton: true, tapToDismiss: false});
                                return;
                            }
                            const items = Array.isArray(currentBillItems) ? currentBillItems : [];
                            const currentStatus = (currentBillMaster.VCH_STATUS || "").toString().toUpperCase();
                            const hasPriorReturn = currentStatus === "PARTIALLY_REFUNDED"
                                    || (parseFloat(currentBillMaster.RETURN_VCH_AMOUNT || 0) > 0.01);
                            const refundTypeOptions = hasPriorReturn
                                    ? '<option value="ITEM">Item / quantity return</option>'
                                    : '<option value="FULL">Full invoice refund</option><option value="ITEM">Item / quantity return</option>';
                            const itemRows = items.map((item, index) => {
                                const itemId = parseInt(item.ID || 0);
                                const name = item.ITEM_NAME || item.NAME || item.PARTICULARS || item.ITEM_CODE || ("Item #" + itemId);
                                const quantity = parseFloat(item.QNTY_BILLED || item.QNTY || item.QUANTITY || 0);
                                const returnedQuantity = Math.max(0, parseFloat(item.RETURNED_QTY || 0) || 0);
                                const returnableQuantity = Math.max(0, parseFloat(item.RETURNABLE_QTY || (quantity - returnedQuantity)) || 0);
                                if (itemId <= 0 || quantity <= 0 || returnableQuantity <= 0) {
                                    return "";
                                }
                                return '<div class="row align-items-center g-2 mb-2">'
                                        + '<div class="col-7"><div class="small fw-semibold">' + escapeHtml(name) + '</div><div class="small text-muted">Billed: ' + quantity + ' &bull; Remaining: ' + returnableQuantity + '</div></div>'
                                        + '<div class="col-5"><input type="number" class="form-control form-control-sm refund-item-qty" id="refund_qty_' + index + '" data-item-id="' + itemId + '" min="0" max="' + returnableQuantity + '" step="0.001" value="0" placeholder="Return qty"></div>'
                                        + '</div>';
                            }).join("");
                            const hasReturnableItems = itemRows !== "";

                            Swal.fire({
                                title: "Refund / Return invoice",
                                width: 620,
                                html: '<div class="text-start">'
                                        + '<div class="alert alert-warning py-2 small">Refunds require manager approval and a unique reference. Item returns preserve the original invoice and can be processed in multiple steps.</div>'
                                        + '<label class="form-label">Action</label>'
                                        + '<select class="form-select mb-2" id="refund_type">' + refundTypeOptions + '</select>'
                                        + '<div id="refund_item_section" class="border rounded p-2 mb-2" style="display:none;max-height:220px;overflow:auto;">'
                                        + (hasReturnableItems ? itemRows : '<div class="small text-muted">No returnable invoice lines were loaded.</div>')
                                        + '</div>'
                                        + '<div class="row g-2">'
                                        + '<div class="col-md-6"><label class="form-label">Refund mode</label><select class="form-select" id="refund_mode"><option value="CASH">Cash</option><option value="BANK">Bank</option><option value="UPI">UPI</option><option value="CARD">Card</option><option value="WALLET">Wallet</option><option value="OTHER">Other</option></select></div>'
                                        + '<div class="col-md-6"><label class="form-label">Stock action</label><select class="form-select" id="refund_stock_action"><option value="NONE">Do not reverse recipe stock</option><option value="REVERSE_RECIPE">Reverse recipe stock</option></select></div>'
                                        + '</div>'
                                        + '<label class="form-label mt-2">Refund reference <span class="text-danger">*</span></label>'
                                        + '<input class="form-control mb-2" id="refund_reference" placeholder="Example: RF-2026-0001">'
                                        + '<label class="form-label">Reason <span class="text-danger">*</span></label>'
                                        + '<textarea class="form-control mb-2" id="refund_reason" rows="2" placeholder="Example: customer returned damaged item"></textarea>'
                                        + '<label class="form-label">Manager PIN <span class="text-danger">*</span></label>'
                                        + '<input type="password" class="form-control" id="refund_manager_pin" autocomplete="off">'
                                        + '</div>',
                                icon: "warning",
                                showCancelButton: true,
                                confirmButtonText: "Process refund",
                                cancelButtonText: "Keep invoice",
                                confirmButtonColor: "#d97706",
                                didOpen: () => {
                                    const updateReturnVisibility = () => {
                                        $("#refund_item_section").toggle($("#refund_type").val() === "ITEM");
                                    };
                                    $("#refund_type").on("change", updateReturnVisibility);
                                    updateReturnVisibility();
                                },
                                preConfirm: () => {
                                    const type = ($("#refund_type").val() || "FULL").toString().toUpperCase();
                                    const reference = ($("#refund_reference").val() || "").trim();
                                    const reason = ($("#refund_reason").val() || "").trim();
                                    const pin = ($("#refund_manager_pin").val() || "").trim();
                                    const mode = ($("#refund_mode").val() || "CASH").toString().toUpperCase();
                                    const stockAction = ($("#refund_stock_action").val() || "NONE").toString().toUpperCase();
                                    if (!reference) {
                                        Swal.showValidationMessage("Refund reference is required");
                                        return false;
                                    }
                                    if (!reason) {
                                        Swal.showValidationMessage("Refund reason is required");
                                        return false;
                                    }
                                    if (!pin) {
                                        Swal.showValidationMessage("Manager PIN is required");
                                        return false;
                                    }
                                    const returnItems = [];
                                    if (type === "ITEM") {
                                        $(".refund-item-qty").each(function () {
                                            const quantity = parseFloat($(this).val()) || 0;
                                            const itemId = parseInt($(this).data("item-id") || 0);
                                            if (quantity > 0 && itemId > 0) {
                                                returnItems.push({INVOICE_ITEM_ID: itemId, RETURN_QTY: quantity});
                                            }
                                        });
                                        if (!returnItems.length) {
                                            Swal.showValidationMessage("Enter a return quantity for at least one item");
                                            return false;
                                        }
                                    }
                                    return {type, reference, reason, pin, mode, stockAction, items: returnItems};
                                }
                            }).then((result) => {
                                if (!result.isConfirmed) {
                                    return;
                                }
                                const btn = $("#refund_bill_btn");
                                setActionButtonLoading(btn, true, "Processing...");
                                const payload = {
                                    ID: currentBillMaster.ID,
                                    REFUND_REASON: result.value.reason,
                                    REFUND_REFERENCE: result.value.reference,
                                    REFUND_MODE: result.value.mode,
                                    STOCK_ACTION: result.value.stockAction,
                                    MANAGER_PIN: result.value.pin
                                };
                                const endpoint = result.value.type === "ITEM"
                                        ? "/api/rms_sale_save/return_invoice_items"
                                        : "/api/rms_sale_save/refund_invoice";
                                if (result.value.type === "ITEM") {
                                    payload.ITEMS_JSON = JSON.stringify(result.value.items);
                                }
                                $.ajax({
                                    url: endpoint,
                                    type: "POST",
                                    data: payload,
                                    headers: rmsHeaders(),
                                    success: (resp) => {
                                        const json = parseApiResponse(resp);
                                        if (parseInt(json.SUCCESS || 0) > 0) {
                                            const invoiceId = currentBillMaster.ID;
                                            load_table_master();
                                            toastr.success(result.value.type === "ITEM" ? "Item return completed." : "Invoice refund completed.", "Refund / Return", {closeButton: true, tapToDismiss: false});
                                            processPayment(invoiceId);
                                        } else {
                                            toastr.error(friendlyRefundMessage(json.MESSAGE || json.MASSAGE), "Refund / Return", {closeButton: true, tapToDismiss: false});
                                        }
                                    },
                                    error: () => {
                                        toastr.error("Refund / return request failed.", "Refund / Return", {closeButton: true, tapToDismiss: false});
                                    },
                                    complete: () => {
                                        setActionButtonLoading(btn, false);
                                    }
                                });
                            });
                        });
                    };

                    const friendlyVoidMessage = (message) => {
                        const messages = {
                            "VOID_REASON_REQUIRED": "Void reason is required.",
                            "MANAGER_PIN_REQUIRED": "Manager PIN is required.",
                            "INVALID_MANAGER_PIN": "Manager PIN is invalid.",
                            "MANAGER_PIN_RATE_LIMITED": "Too many manager PIN attempts. Try again shortly.",
                            "MANAGER_PIN_RATE_LIMIT_UNAVAILABLE": "Manager PIN verification is temporarily unavailable.",
                            "INVOICE_NOT_FOUND_OR_ALREADY_VOID": "Invoice was not found or is already void.",
                            "INVOICE_ALREADY_VOID": "Invoice is already void.",
                            "VOID_FAILED": "Bill void failed."
                        };
                        return messages[message] || message || "Bill void failed.";
                    };

                    const void_bill = () => {
                        const requiresManagerPin = <?= json_encode(RmsAuthorization::access() !== "ADMIN") ?>;
                        $(document).on("click", "#void_bill_btn", () => {
                            if (!currentBillMaster || !currentBillMaster.ID) {
                                toastr.error("No invoice selected!", "Void Bill", {closeButton: true, tapToDismiss: false});
                                return;
                            }
                            let btn = $("#void_bill_btn");
                            if (btn.prop("disabled")) {
                                return;
                            }

                            Swal.fire({
                                title: "Void this bill?",
                                html: `
                    <div class="text-start">
                        <p class="text-muted mb-2">This will void invoice ${escapeHtml(currentBillMaster.VCH_NO || currentBillMaster.ID)} and reopen linked KOTs for correction.</p>
                        <label class="form-label">Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control mb-2" id="void_bill_reason" rows="3" placeholder="Example: wrong table bill generated"></textarea>
                        <div ${requiresManagerPin ? "" : "hidden"}>
                            <label class="form-label">Manager PIN <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="void_manager_pin" autocomplete="off">
                        </div>
                    </div>
                `,
                                icon: "warning",
                                showCancelButton: true,
                                confirmButtonText: "Void Bill",
                                cancelButtonText: "Keep Bill",
                                confirmButtonColor: "#d33",
                                preConfirm: () => {
                                    const reason = ($("#void_bill_reason").val() || "").trim();
                                    const pin = requiresManagerPin ? ($("#void_manager_pin").val() || "").trim() : "";
                                    if (!reason) {
                                        Swal.showValidationMessage("Void reason is required");
                                        return false;
                                    }
                                    if (requiresManagerPin && !pin) {
                                        Swal.showValidationMessage("Manager PIN is required");
                                        return false;
                                    }
                                    return {reason, pin};
                                }
                            }).then((result) => {
                                if (!result.isConfirmed) {
                                    return;
                                }
                                setActionButtonLoading(btn, true, "Voiding...");
                                $.ajax({
                                    url: "/api/rms_sale_save/void_invoice",
                                    type: "POST",
                                    data: {
                                        ID: currentBillMaster.ID,
                                        VOID_REASON: result.value.reason,
                                        ...(result.value.pin ? {MANAGER_PIN: result.value.pin} : {})
                                    },
                                    headers: rmsHeaders(),
                                    success: (resp) => {
                                        let json = parseApiResponse(resp);
                                        if (parseInt(json.SUCCESS) > 0) {
                                            currentBillMaster = null;
                                            load_table_master();
                                            $("#view_bill_receipt_sidebar").offcanvas("hide");
                                            toastr.success("Bill voided successfully.", "Void Bill", {closeButton: true, tapToDismiss: false});
                                        } else {
                                            toastr.error(friendlyVoidMessage(json.MESSAGE || json.MASSAGE), "Void Bill", {closeButton: true, tapToDismiss: false});
                                        }
                                    },
                                    error: () => {
                                        toastr.error("Bill void failed.", "Void Bill", {closeButton: true, tapToDismiss: false});
                                    },
                                    complete: () => {
                                        setActionButtonLoading(btn, false);
                                    }
                                });
                            });
                        });
                    };


                    const friendlyPrintMessage = (message) => {
                        const messages = {
                            "REPRINT_REASON_REQUIRED": "Reprint reason is required.",
                            "PRINT_DOCUMENT_NOT_FOUND": "Print document was not found.",
                            "PRINT_AUDIT_SAVE_FAILED": "Could not save print audit."
                        };
                        return messages[message] || message || "Print audit failed.";
                    };

                    const requestPrintReason = (title, docNo) => {
                        return Swal.fire({
                            title: title,
                            html: `
                <div class="text-start">
                    <p class="text-muted mb-2">${escapeHtml(docNo || "Document")} was already printed. Please enter a reason for reprint.</p>
                    <textarea class="form-control" id="print_reprint_reason" rows="3" placeholder="Example: customer copy damaged"></textarea>
                </div>
            `,
                            icon: "warning",
                            showCancelButton: true,
                            confirmButtonText: "Reprint",
                            cancelButtonText: "Cancel",
                            preConfirm: () => {
                                const reason = ($("#print_reprint_reason").val() || "").trim();
                                if (!reason) {
                                    Swal.showValidationMessage("Reprint reason is required");
                                    return false;
                                }
                                return reason;
                            }
                        });
                    };

                    const printCancellationKot = (json, fallbackUrl) => {
                        const openFallback = () => {
                            if (fallbackUrl) {
                                window.open(fallbackUrl, "kotCancelPrint" + Date.now(), "width=1000,height=600,scrollbars=yes");
                            }
                        };
                        if (window.NativePrinter && NativePrinter.isConfiguredForHardware() && json && json.CANCEL_PRINT_DATA) {
                            NativePrinter.printKot(json.CANCEL_PRINT_DATA, { cancelledMode: true }).then(res => {
                                if (res && res.success) {
                                    toastr.success("Cancellation KOT printed successfully via " + (res.method || "Thermal Printer") + "!", "KOT Cancelled");
                                } else if (res && res.fallback) {
                                    openFallback();
                                }
                            }).catch((err) => {
                                NativePrinter.showPrinterNotConnectedAlert(err);
                                openFallback();
                            });
                        } else {
                            openFallback();
                        }
                    };

                    const auditAndOpenPrint = (payload, docNo) => {
                        $.ajax({
                            url: "/api/rms_order/register_print_audit",
                            type: "POST",
                            data: payload,
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                if (parseInt(json.SUCCESS) > 0 && (json.PRINT_URL || json.PRINT_DATA)) {
                                    const fallbackToBrowserWindows = () => {
                                        if (payload.DOC_TYPE === "KOT") {
                                            const stationUrls = Array.isArray(json.STATION_URLS) ? json.STATION_URLS : [];
                                            const printMode = (rmsSettings.DEFAULT_KOT_PRINT_MODE || "FULL").toString().toUpperCase();
                                            if ((printMode === "STATION" || printMode === "BOTH" || parseInt(rmsSettings.AUTO_PRINT_BY_STATION || 0) > 0) && stationUrls.length > 0) {
                                                stationUrls.forEach((stationPrint, index) => {
                                                    if (stationPrint && stationPrint.PRINT_URL) {
                                                        window.open(stationPrint.PRINT_URL, "popupWindow" + index, "width=1000,height=600,scrollbars=yes");
                                                    }
                                                });
                                            }
                                            if (printMode !== "STATION" && (parseInt(rmsSettings.AUTO_PRINT_BY_STATION || 0) <= 0 || stationUrls.length === 0 || printMode === "BOTH")) {
                                                if (json.PRINT_URL) {
                                                    window.open(json.PRINT_URL, "popupWindow", "width=1000,height=600,scrollbars=yes");
                                                }
                                            }
                                        } else {
                                            if (json.PRINT_URL) {
                                                window.open(json.PRINT_URL, "popupWindow", "width=1000,height=600,scrollbars=yes");
                                            }
                                        }
                                    };

                                    if (window.NativePrinter && NativePrinter.isConfiguredForHardware() && json.PRINT_DATA) {
                                        let printPromise;
                                        if (payload.DOC_TYPE === "KOT") {
                                            printPromise = NativePrinter.printKot(json.PRINT_DATA, {
                                                printMode: rmsSettings.DEFAULT_KOT_PRINT_MODE || "FULL",
                                                autoPrintByStation: !!parseInt(rmsSettings.AUTO_PRINT_BY_STATION || 0)
                                            });
                                        } else {
                                            printPromise = NativePrinter.printRmsBill(json.PRINT_DATA, {});
                                        }
                                        printPromise.then(res => {
                                            if (res && res.success) {
                                                toastr.success((payload.DOC_TYPE === "KOT" ? "KOT" : "Bill") + " printed successfully via " + (res.method || "Thermal Printer") + "!", "Printer");
                                            } else if (res && res.fallback) {
                                                fallbackToBrowserWindows();
                                            }
                                        }).catch((err) => {
                                            NativePrinter.showPrinterNotConnectedAlert(err);
                                            fallbackToBrowserWindows();
                                        });
                                    } else {
                                        fallbackToBrowserWindows();
                                    }

                                    if (parseInt(json.IS_REPRINT || 0) > 0) {
                                        toastr.success("Reprint audit saved for " + (docNo || "document") + ".", "Print Audit", {closeButton: true, tapToDismiss: false});
                                    }
                                } else if ((json.MESSAGE || json.MASSAGE) === "REPRINT_REASON_REQUIRED") {
                                    requestPrintReason("Reprint reason required", docNo).then((result) => {
                                        if (result.isConfirmed) {
                                            payload.PRINT_REASON = result.value;
                                            auditAndOpenPrint(payload, docNo);
                                        }
                                    });
                                } else {
                                    toastr.error(friendlyPrintMessage(json.MESSAGE || json.MASSAGE), "Print Audit", {closeButton: true, tapToDismiss: false});
                                }
                            },
                            error: () => {
                                toastr.error("Print audit failed.", "Print Audit", {closeButton: true, tapToDismiss: false});
                            }
                        });
                    };

                    const print_kot = (uuid, docNo = "KOT") => {
                        auditAndOpenPrint({DOC_TYPE: "KOT", UUID: uuid}, docNo);
                    };

                    const printBill = (id) => {
                        auditAndOpenPrint({DOC_TYPE: "BILL", ID: id}, "Bill #" + id);
                    };

                    const printCurrentBill = () => {
                        if (!currentBillMaster || !currentBillMaster.ID) {
                            toastr.error("No invoice selected.", "Print", {closeButton: true, tapToDismiss: false});
                            return;
                        }
                        printBill(currentBillMaster.ID);
                    };

                    $(document).on("change", "#checkout_pricing_scheme_id_items", function () {
                        const val = $(this).val();
                        applyPricingSchemeToCheckout(val, true);
                    });

                    $(document).on("click", "#apply_pricing_scheme_btn", function () {
                        const schemeId = parseInt($("#checkout_pricing_scheme_id_items").val() || 0);
                        savePricingSchemeToBackend(schemeId);
                    });

                    $(document).on("input change", "#discount_percent", function () {
                        if (!currentBillMaster)
                            return;
                        const pct = parseFloat($(this).val()) || 0;
                        const subtotal = getTradeDiscountedSubtotal();
                        const amt = (subtotal * pct) / 100;
                        $("#discount_amount").val(amt.toFixed(2));
                        recalculatePaymentSummary();
                    });

                    $(document).on("input change", "#discount_amount", function () {
                        if (!currentBillMaster)
                            return;
                        const amt = parseFloat($(this).val()) || 0;
                        const subtotal = getTradeDiscountedSubtotal();
                        const pct = subtotal > 0 ? ((amt / subtotal) * 100) : 0;
                        $("#discount_percent").val(pct.toFixed(2));
                        recalculatePaymentSummary();
                    });

                    $(document).on("input change", "#receipt_cash_input, #receipt_bank_input, #receipt_gift_card_input", function () {
                        const cash = parseFloat($("#receipt_cash_input").val()) || 0;
                        const bank = parseFloat($("#receipt_bank_input").val()) || 0;
                        const giftCard = parseFloat($("#receipt_gift_card_input").val()) || 0;
                        const totalPaid = cash + bank + giftCard;
                        $("#receipt_total_display").text(totalPaid.toFixed(2));
                    });

                    // Table cards use inline handlers; expose booking actions to that browser scope.
                    window.bookNow = bookNow;
                    window.releaseBooking = releaseBooking;

                    $(document).ready(function () {
                        load_active_pricing_schemes();
                    });
</script>
</body>
</html>
