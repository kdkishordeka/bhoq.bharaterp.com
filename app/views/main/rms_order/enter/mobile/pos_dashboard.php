<?php
$table_sections = Session::getTypeList("TABLE_SECTION");
$products = isset($data["products"]) && is_array($data["products"]) ? $data["products"] : array();
require view_path . "/global/head_mobile.php";
?>
<link rel="stylesheet" href="/assets/css/rms-module.css">
<style>
    /* Base & Layout Styles */
    * {
        box-sizing: border-box;
    }

    body {
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        background: #f5f7fa;
    }

    .page-wrapper {
        min-height: 100vh;
        background: #f5f7fa;
    }

    .hr-report-shell .content {
        padding: 0;
        border-radius: 0;
    }

    .hr-report-shell .page-header {
        padding: 15px 20px;
        background: #fff;
        border-bottom: 1px solid #e9ecef;
        margin-bottom: 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .hr-report-shell .hr-report-padding {
        padding: 15px;
    }

    /* Typography */
    .page-title h4 {
        font-size: 20px;
        font-weight: 700;
        margin: 0 0 4px 0;
        color: #1a1a1a;
    }

    .page-title h6 {
        font-size: 13px;
        color: #6c757d;
        margin: 0;
        font-weight: 400;
    }

    /* Header Tools */
    .hr-report-tools {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .hr-report-tools a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        background: #fff;
        transition: all 0.2s;
    }

    .hr-report-tools a:hover {
        background: #f8f9fa;
        border-color: #d1d5db;
    }

    .hr-report-tools img {
        width: 18px;
        height: 18px;
    }

    /* Dashboard Report Band - Enhanced Card & Head */
    .rms-dashboard-report-band {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        margin-top: 16px;
        padding: 14px 16px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        transition: all 0.3s ease;
    }

    .rms-dashboard-report-head {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        justify-content: space-between;
        margin-bottom: 12px;
        padding-bottom: 10px;
        border-bottom: 1px solid #f1f5f9;
    }

    .rms-report-head-title-box {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .rms-report-head-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: linear-gradient(135deg, rgba(45, 1, 96, 0.1) 0%, rgba(66, 59, 147, 0.15) 100%);
        color: #2D0160;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .rms-live-clock-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        color: #ffffff;
        padding: 6px 10px;
        border-radius: 30px;
        font-size: 12.5px;
        font-weight: 600;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.12);
        letter-spacing: 0.3px;
    }

    .rms-live-clock-badge .clock-time {
        font-family: 'Outfit', 'Inter', monospace, sans-serif;
        color: #38bdf8;
        font-weight: 700;
        font-size: 13px;
    }

    .rms-live-clock-badge .clock-date {
        color: #94a3b8;
        font-size: 11.5px;
        font-weight: 500;
    }

    .live-pulse-dot {
        width: 8px;
        height: 8px;
        background-color: #22c55e;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
        box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
        animation: pulse-green 1.8s infinite;
    }

    @keyframes pulse-green {
        0% {
            transform: scale(0.95);
            box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
        }
        70% {
            transform: scale(1);
            box-shadow: 0 0 0 7px rgba(34, 197, 94, 0);
        }
        100% {
            transform: scale(0.95);
            box-shadow: 0 0 0 0 rgba(34, 197, 94, 0);
        }
    }

    .rms-report-refresh-btn {
        width: 44px;
        height: 44px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #ffffff;
        color: #2D0160;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        font-size: 16px;
        transition: all 0.2s ease;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
    }

    .rms-report-refresh-btn:hover {
        background: #f8fafc;
        color: #2D0160;
        border-color: #2D0160;
        box-shadow: 0 2px 6px rgba(45, 1, 96, 0.15);
    }

    .rms-dashboard-report-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        padding-bottom: 2px;
    }

    .rms-dashboard-report-widget {
        background: #fbfcfe;
        border: 1px solid #edf0f5;
        border-radius: 10px;
        min-height: 78px;
        padding: 8px 12px;
        text-decoration: none;
        display: block;
        transition: all 0.2s;
        width: 100%;
    }

    .rms-dashboard-report-widget:hover {
        background: #f4f6f9;
        border-color: #d1d5db;
    }

    .rms-dashboard-report-widget span {
        color: #667085;
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .rms-dashboard-report-widget strong {
        color: #111827;
        display: block;
        font-size: 21px;
        line-height: 1.2;
        margin-top: 6px;
        word-break: break-word;
    }

    .rms-dashboard-report-widget small {
        color: #667085;
        display: block;
        font-size: 12px;
        margin-top: 4px;
    }

    .rms-section-filters {
        display: flex;
        gap: 8px;
        margin-bottom: 12px;
        overflow-x: auto;
        padding: 3px;
        scrollbar-width: thin;
    }

    .mobile-section-tab {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 44px;
        padding: 8px 14px;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        color: #475569;
        font-size: 14px;
        font-weight: 700;
    }

    .mobile-section-tab:hover {
        border-color: #2D0160;
        color: #2D0160;
    }

    .rms-quick-actions-toggle {
        background: #2D0160;
        border-color: #2D0160;
        color: #fff;
    }

    .rms-dashboard-toolbar .btn {
        min-height: 44px;
    }

    .rms-dashboard-toolbar .input-group {
        min-width: 0;
    }

    #dashboard_search_input {
        min-height: 42px;
    }

    .rms-dashboard-toolbar .input-group:focus-within {
        outline: 2px solid #2D0160;
        outline-offset: 2px;
    }

    .rms-status-filter {
        min-width: 0;
    }

    .rms-status-filter .dropdown-toggle > :first-child {
        min-width: 0;
        white-space: normal;
    }

    .table-status-dropdown .dropdown-item,
    .rms-quick-actions .dropdown-item,
    .pos-table-card .dropdown-item {
        min-height: 44px;
        display: flex;
        align-items: center;
    }

    .rms-quick-actions .dropdown-menu {
        max-height: min(440px, 56vh);
        overflow-y: auto;
        overscroll-behavior: contain;
    }

    .table-status-dropdown .dropdown-item.active {
        background-color: #f3e8ff;
        color: #2D0160;
        font-weight: 700;
    }

    /* Table Card Grid & Architecture */
    .rms-card-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    @media (min-width: 768px) {
        .rms-dashboard-report-band {
            display: grid;
            grid-template-columns: minmax(262px, 1fr) minmax(0, 2fr);
            align-items: center;
            gap: 16px;
            margin-top: 12px;
            padding: 10px 16px;
        }

        .rms-dashboard-report-head {
            align-items: flex-start;
            flex-direction: column;
            gap: 4px;
            margin: 0;
            padding: 0;
            border: 0;
        }

        .rms-report-head-icon {
            width: 30px;
            height: 30px;
        }

        .rms-section-filters {
            flex-wrap: wrap;
            overflow: visible;
        }

        .mobile-section-tab {
            max-width: 100%;
            overflow-wrap: anywhere;
        }

        .rms-card-grid {
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 230px), 1fr));
            gap: 14px;
        }
    }

    .rms-section-filters button:focus-visible,
    .rms-dashboard-toolbar button:focus-visible,
    .pos-table-card button:focus-visible {
        outline: 2px solid #2D0160;
        outline-offset: 2px;
    }

    .pos-table-card {
        background: #fff;
        border: 1px solid #edf2f7;
        border-inline-start: 4px solid var(--table-accent, #3cb47e);
        border-radius: 12px;
        padding: 10px 12px 12px;
        display: flex;
        flex-direction: column;
        gap: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
    }

    .pos-table-card.border-occupied { --table-accent: #f5a800; --table-status-color: #805300; }
    .pos-table-card.border-bill { --table-accent: #dc3545; --table-status-color: #a61b2b; }
    .pos-table-card.border-reserved { --table-accent: #64748b; --table-status-color: #475569; }
    .pos-table-card.border-cleaning { --table-accent: #0dcaf0; --table-status-color: #165a70; }

    /* Card Header */
    .card-header-section {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .section-name {
        color: #5b21b6;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
    }

    .table-name {
        font-size: 17px;
        font-weight: 700;
        color: #111827;
        line-height: 1.2;
        margin: 0;
    }

    /* Card Divider */
    .dashed-divider {
        border-top: 1px dashed #e2e8f0;
        margin: 0;
        border-bottom: none;
    }

    /* Price Row */
    .price-row {
        display: flex;
        flex-wrap: wrap;
        gap: 2px 8px;
        justify-content: space-between;
        align-items: center;
    }

    .price-text {
        font-size: 15px;
        font-weight: 700;
        color: #1f2937;
        overflow-wrap: anywhere;
    }

    .rms-card-status {
        color: var(--table-status-color, #18754f);
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
    }

    /* Action Buttons Row */
    .rms-card-actions {
        display: grid;
        grid-auto-flow: column;
        grid-auto-columns: minmax(0, 1fr);
        gap: 8px;
        margin-top: auto;
    }

    .rms-card-actions i {
        flex-shrink: 0;
    }

    .rms-card-actions .main-btn:not(:only-child) {
        font-size: 12px;
    }

    .main-btn {
        min-height: 44px;
        border: none;
        font-weight: 700;
        font-size: 13px;
        line-height: 1.2;
        border-radius: 8px;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        padding: 6px 4px;
        transition: opacity 0.2s;
    }

    @media (max-width: 575.98px) {
        .rms-dashboard-report-band {
            padding: 12px;
        }

        .rms-dashboard-report-widget strong {
            font-size: 18px;
        }

        .rms-card-actions {
            grid-auto-flow: row;
        }
    }

    .main-btn:hover {
        opacity: 0.9;
        color: #fff;
    }

    /* Button Colors */
    .btn-order {
        background: #30005a;
    }

    .btn-view {
        background: #195df1;
    }

    .btn-pay {
        background: #dc3545;
    }

    .btn-general {
        background: #475569;
    }

    /* 3 Dots More Button */
    .more-btn {
        width: 44px;
        height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748b;
        padding: 0;
        transition: all 0.2s;
        cursor: pointer;
    }

    .more-btn:hover {
        background: #f1f5f9;
        color: #475569;
    }

    .dropdown-menu-end {
        font-size: 13px;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 48px 24px;
        color: #6c757d;
        background: #fff;
        border-radius: 8px;
        border: 1px dashed #ced4da;
        grid-column: 1 / -1;
    }

    .empty-state i {
        font-size: 48px;
        color: #dee2e6;
        margin-bottom: 12px;
        display: block;
    }

    .empty-state h5 {
        font-size: 16px;
        font-weight: 600;
        margin-bottom: 4px;
        color: #495057;
    }

    .rms-quick-actions-toggle:hover,
    .rms-quick-actions-toggle.show {
        background: #41028a;
        border-color: #41028a;
        color: #fff;
    }

    @media (max-width: 767.98px) {
        .rms-dashboard-toolbar {
            flex-wrap: wrap;
        }

        .rms-dashboard-toolbar .input-group {
            flex: 1 0 100%;
        }

        .rms-dashboard-toolbar .rms-status-filter {
            flex: 1;
        }

        #table_status_btn {
            width: 100%;
            justify-content: space-between;
        }
    }

    @media (max-width: 359.98px) {
        .rms-quick-actions-toggle .ti-bolt,
        #table_status_btn i {
            display: none;
        }
    }

    /* Unbilled Order Master Styles */
    #unbilled_order_sidebar,
    #view_bill_receipt_sidebar {
        width: min(860px, 100%) !important;
        border: 0;
        background: #f5f7fa;
    }

    .rms-billing-scroll,
    .rms-checkout-content {
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 12px;
    }

    .rms-billing-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 12px;
        background: #2D0160;
        color: #fff;
    }

    .rms-billing-header h2 {
        margin: 0;
        color: inherit;
        font-size: 18px;
        overflow-wrap: anywhere;
    }

    .rms-billing-header .small {
        color: #ede2ff;
    }

    .rms-billing-header .btn,
    .rms-billing-footer .btn {
        min-height: 44px;
    }

    .rms-billing-header .rms-close-sheet {
        width: 44px;
        padding: 0;
        flex-shrink: 0;
    }

    .rms-billing-footer {
        flex: 0 0 auto;
        padding: 10px 12px max(10px, env(safe-area-inset-bottom));
        background: #fff;
        border-top: 1px solid #e2e8f0;
    }

    .rms-billing-footer .btn {
        height: auto;
        line-height: 1.2;
        white-space: normal;
        font-size: 14px;
    }

    .rms-billing-footer .btn-primary {
        background: #2D0160;
        border-color: #2D0160;
    }

    .rms-billing-footer .btn-primary:hover {
        background: #41028a;
    }

    #submit_bill_receipt[hidden] {
        display: none;
    }

    .rms-billing-actions,
    .rms-billing-summary {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }

    .rms-billing-summary {
        align-items: center;
        font-size: 13px;
        color: #475569;
    }

    .rms-billing-summary strong {
        color: #1f2937;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }

    .rms-unbilled-metrics {
        display: grid;
        gap: 8px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        margin-bottom: 12px;
    }

    .rms-unbilled-metric {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 10px;
    }

    .rms-unbilled-metric span {
        color: #667085;
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .rms-unbilled-metric strong {
        color: #111827;
        display: block;
        font-size: 20px;
        line-height: 1.2;
        margin-top: 4px;
    }

    .rms-unbilled-metric strong {
        overflow-wrap: anywhere;
    }

    .rms-split-options {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        margin-bottom: 12px;
    }

    .rms-split-options summary {
        min-height: 44px;
        padding: 11px 12px;
        color: #2D0160;
        cursor: pointer;
    }

    .rms-split-options .btn,
    #mobile_unbilled_list .btn,
    #mobile_unbilled_list .dropdown-item {
        min-height: 44px;
    }

    #unbilled_order_sidebar .form-check-input {
        width: 20px;
        height: 20px;
        margin: 0;
        flex-shrink: 0;
    }

    .rms-kot-select {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 44px;
        min-height: 44px;
        cursor: pointer;
    }

    #mobile_unbilled_list .rms-kot-expand {
        justify-content: space-between;
        text-align: start;
        min-width: 0;
        height: auto;
        white-space: normal;
        border: 1px solid #e2e8f0;
        overflow-wrap: anywhere;
    }

    .rms-kot-total {
        white-space: nowrap;
    }

    .rms-kot-item-controls {
        display: flex;
        flex-wrap: wrap;
        align-items: end;
        justify-content: space-between;
        gap: 8px 12px;
    }

    .rms-kot-item-controls .form-control {
        min-height: 44px;
        width: 84px;
    }

    .rms-kot-item-controls .rms-kot-step {
        width: 44px;
        padding: 0;
    }

    .rms-billing-header .dropdown-item {
        min-height: 44px;
        display: flex;
        align-items: center;
    }

    .rms-checkout-metrics {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        padding: 8px 12px;
        background: #fff;
        border-bottom: 1px solid #e2e8f0;
    }

    .rms-checkout-metric {
        min-width: 0;
    }

    .rms-checkout-metric span {
        color: #667085;
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .rms-checkout-metric strong {
        color: #111827;
        display: block;
        font-size: 18px;
        line-height: 1.2;
        overflow-wrap: anywhere;
        font-variant-numeric: tabular-nums;
    }

    .rms-checkout-tabs {
        background: #fff;
        border-bottom: 1px solid #e9ecef;
    }

    .rms-checkout-tabs .nav {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .rms-checkout-tabs .nav-link {
        width: 100%;
        border: none;
        font-weight: 600;
        font-size: 13px;
        min-height: 44px;
        padding: 6px 2px;
        color: #475569;
        border-bottom: 3px solid transparent;
        border-radius: 0;
    }

    .rms-checkout-tabs .nav-link:hover {
        color: #2D0160;
        background: rgba(45, 1, 96, 0.04);
    }

    .rms-checkout-tabs .nav-link.active {
        color: #2D0160;
        border-bottom-color: #2D0160;
        background: transparent;
    }

    #view_bill_receipt_sidebar .table-responsive,
    .rms-ingredient-shortage.table-responsive {
        display: block;
    }

    #billed_items_table th,
    #billed_items_table td {
        padding: 8px;
    }

    #billed_items_table .rms-billed-name {
        overflow-wrap: anywhere;
    }

    #billed_items_table .rms-billed-amount {
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .rms-checkout-content .rms-panel {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 12px;
        margin-bottom: 12px;
    }

    .rms-panel-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }

    .rms-panel-title h6 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #111827;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .rms-total-list {
        margin: 0;
    }

    .rms-total-list .rms-total-row {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        color: #4b5563;
        font-size: 14px;
        border-bottom: 1px dashed #edf0f5;
    }

    .rms-total-list .rms-total-row:last-child {
        border-bottom: 0;
    }

    .rms-total-list .rms-total-grand {
        font-size: 18px;
        font-weight: 700;
        color: #111827;
        border-bottom: none;
        background: #f8f9fa;
        padding: 16px;
        border-radius: 8px;
        margin-top: 12px;
        align-items: center;
    }

    .rms-payment-shortcuts,
    .rms-payment-fields {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }

    .rms-payment-shortcuts .btn {
        min-height: 44px;
        height: auto;
        border: 1px solid #cbd5e1;
        white-space: normal;
        font-size: 13px;
    }

    #payment_quick_actions .rms-panel-title .btn {
        min-height: 44px;
    }

    /* Input Group styling */
    .rms-input-group .input-group-text {
        background: #f8f9fa;
        border-color: #e5e7eb;
        color: #6c757d;
        font-weight: 600;
    }

    .rms-input-group .form-control {
        border-color: #e5e7eb;
        font-weight: 600;
        color: #111827;
        min-height: 44px;
        font-size: 16px;
    }

    .rms-input-group .form-control:focus {
        border-color: #2D0160;
        box-shadow: 0 0 0 0.25rem rgba(45, 1, 96, 0.1);
    }

    .rms-label {
        font-size: 12px;
        font-weight: 600;
        color: #4b5563;
        margin-bottom: 6px;
    }

    /* Helper Backgrounds */
    .bg-success-subtle {
        background-color: #d1e7dd !important;
    }

    .border-success-subtle {
        border-color: #badbcc !important;
    }

    .bg-danger-subtle {
        background-color: #f8d7da !important;
    }

    .border-danger-subtle {
        border-color: #f5c2c7 !important;
    }

    @media (max-width: 767.98px) {
        #view_bill_receipt_sidebar .rms-checkout-tabs .ti {
            display: none;
        }

        .rms-checkout-tabs .nav-link {
            font-size: 12px;
        }

        #rms_invoice_actions {
            width: 44px;
            padding: 0;
        }

        #rms_invoice_actions::after {
            display: none;
        }
    }

    @media (min-width: 768px) {
        .rms-billing-header,
        .rms-billing-scroll,
        .rms-checkout-content,
        .rms-checkout-metrics,
        .rms-billing-footer {
            padding-inline: 20px;
        }

        .rms-payment-shortcuts {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }
</style>

<div class="page-wrapper hr-report-shell">
    <div class="content">
        <div class="hr-report-padding">
            <div class="rms-section-filters" id="rms_section_filters" role="group" aria-label="Dining sections">
                <button type="button" class="mobile-section-tab rms-outline-button btn-outline-primary" data-section="" aria-pressed="true" aria-controls="dashboard_card_grid">
                    <i class="ti ti-layout-grid fs-16" aria-hidden="true"></i> All Tables
                </button>
                <?php if (is_array($table_sections)) { ?>
                    <?php foreach ($table_sections as $section) { ?>
                        <?php $sectionName = htmlspecialchars($section["TYPE_NAME"], ENT_QUOTES, "UTF-8"); ?>
                        <button type="button" class="mobile-section-tab rms-outline-button btn-outline-primary" data-section="<?= $sectionName ?>" aria-pressed="false" aria-controls="dashboard_card_grid">
                            <i class="ti ti-armchair fs-16" aria-hidden="true"></i> <?= $sectionName ?>
                        </button>
                    <?php } ?>
                <?php } ?>
            </div>
            <div class="rms-dashboard-toolbar d-flex align-items-center gap-2 mb-2">
                <div class="input-group flex-nowrap bg-white rounded-2 border" style="border-color: #cbd5e1 !important; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                    <span class="input-group-text bg-transparent border-0 text-muted ps-3 pe-2"><i class="ti ti-search fs-18" aria-hidden="true"></i></span>
                    <input type="search" class="form-control border-0 bg-transparent shadow-none px-0" id="dashboard_search_input" placeholder="Search tables, orders..." aria-label="Search tables and orders" autocomplete="off" style="font-size: 16px;">
                </div>
                <div class="dropdown rms-status-filter flex-shrink-0">
                        <button class="btn bg-white border rounded-2 dropdown-toggle d-flex align-items-center gap-2 px-2 text-dark" type="button" id="table_status_btn" data-bs-toggle="dropdown" aria-expanded="false" style="border-color: #cbd5e1 !important; font-size: 13.5px;">
                            <span class="d-flex align-items-center gap-2"><i class="ti ti-layout-grid fs-16 text-muted"></i> All</span> <span class="badge bg-secondary rounded-2" data-count="ALL">0</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 table-status-dropdown" id="table_status_filters" aria-labelledby="table_status_btn" style="border-radius: 8px; padding: 8px; min-width: 200px;">
                            <li><a class="dropdown-item active rounded mb-1 py-2 d-flex align-items-center justify-content-between" href="javascript:void(0);" data-status="ALL">
                                    <span class="d-flex align-items-center gap-2"><i class="ti ti-layout-grid fs-16 text-muted"></i> All</span> 
                                    <span class="badge bg-secondary rounded-2" data-count="ALL">0</span>
                                </a></li>
                            <li><a class="dropdown-item rounded mb-1 py-2 d-flex align-items-center justify-content-between" href="javascript:void(0);" data-status="AVAILABLE">
                                    <span class="d-flex align-items-center gap-2"><i class="ti ti-circle-check fs-16 text-success"></i> Available</span> 
                                    <span class="badge bg-success rounded-2" data-count="AVAILABLE">0</span>
                                </a></li>
                            <li><a class="dropdown-item rounded mb-1 py-2 d-flex align-items-center justify-content-between" href="javascript:void(0);" data-status="OCCUPIED">
                                    <span class="d-flex align-items-center gap-2"><i class="ti ti-users fs-16 text-warning"></i> Occupied</span> 
                                    <span class="badge bg-warning text-dark rounded-2" data-count="OCCUPIED">0</span>
                                </a></li>
                            <li><a class="dropdown-item rounded mb-1 py-2 d-flex align-items-center justify-content-between" href="javascript:void(0);" data-status="RESERVED">
                                    <span class="d-flex align-items-center gap-2"><i class="ti ti-calendar-time fs-16 text-secondary"></i> Reserved</span> 
                                    <span class="badge bg-secondary rounded-2" data-count="RESERVED">0</span>
                                </a></li>
                            <li><a class="dropdown-item rounded mb-1 py-2 d-flex align-items-center justify-content-between" href="javascript:void(0);" data-status="BILL_PRESENTED">
                                    <span class="d-flex align-items-center gap-2"><i class="ti ti-receipt fs-16 text-danger"></i> Bill</span> 
                                    <span class="badge bg-danger rounded-2" data-count="BILL_PRESENTED">0</span>
                                </a></li>
                            <li><a class="dropdown-item rounded py-2 d-flex align-items-center justify-content-between" href="javascript:void(0);" data-status="CLEANING">
                                    <span class="d-flex align-items-center gap-2"><i class="ti ti-sparkles fs-16 text-info"></i> Cleaning</span> 
                                    <span class="badge bg-info text-dark rounded-2" data-count="CLEANING">0</span>
                                </a></li>
                        </ul>
                </div>
                <button type="button" class="btn bg-white shadow-xs rounded-2 d-flex align-items-center justify-content-center flex-shrink-0 border" id="reset_filters_btn" title="Reset Filters" aria-label="Reset filters" style="width: 44px; border-color: #cbd5e1 !important;">
                    <i class="ti ti-filter-off text-muted fs-18" aria-hidden="true"></i>
                </button>
                <div class="dropdown rms-quick-actions flex-shrink-0">
                    <button type="button" class="btn rms-quick-actions-toggle dropdown-toggle d-flex align-items-center gap-2" id="rms_quick_actions" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="ti ti-bolt fs-18" aria-hidden="true"></i> Quick Actions
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="rms_quick_actions">
                        <li><a href="/order/dashboard?tool=online_orders" class="dropdown-item"><i class="ti ti-truck-delivery me-2" aria-hidden="true"></i>Online Orders</a></li>
                        <li><a href="/order/create?mode=TAKEAWAY" class="dropdown-item"><i class="ti ti-shopping-bag me-2" aria-hidden="true"></i>Takeaway Order</a></li>
                        <li><a href="/order/create?mode=DELIVERY" class="dropdown-item"><i class="ti ti-truck-delivery me-2" aria-hidden="true"></i>Delivery Order</a></li>
                        <li><a href="/order/reports" class="dropdown-item"><i class="ti ti-report-analytics me-2" aria-hidden="true"></i>Reports</a></li>
                        <li><a href="/order/control" class="dropdown-item"><i class="ti ti-layout-dashboard me-2" aria-hidden="true"></i>Control Center</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><button type="button" class="dropdown-item" data-rms-management="tables" aria-controls="rms_manage_tables"><i class="ti ti-table me-2" aria-hidden="true"></i>Manage Tables</button></li>
                        <li><button type="button" class="dropdown-item" data-rms-management="users" aria-controls="rms_manage_users"><i class="ti ti-users me-2" aria-hidden="true"></i>Users / Waiters</button></li>
                        <li><button type="button" class="dropdown-item" data-rms-management="kitchen_stations" aria-controls="rms_manage_kitchen_stations"><i class="ti ti-chef-hat me-2" aria-hidden="true"></i>Kitchen Stations</button></li>
                        <li><button type="button" class="dropdown-item" id="manage_rms_settings_btn" aria-controls="rms_settings_sidebar"><i class="ti ti-settings me-2" aria-hidden="true"></i>RMS Settings</button></li>
                    </ul>
                </div>
            </div>
            <!-- Restaurant floor grid -->
            <div class="rms-card-grid" id="dashboard_card_grid">
                <!-- Javascript will inject RMS table/order cards here -->
            </div>
            <!-- Live restaurant snapshot -->
            <div class="rms-dashboard-report-band">
                <div class="rms-dashboard-report-head">
                    <div class="rms-report-head-title-box">
                        <div class="rms-report-head-icon">
                            <i class="ti ti-chart-dots"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h6 class="fw-bold mb-0 text-dark" style="font-size: 15px;">Today Report Snapshot</h6>
                            </div>
                            <div class="small text-muted" id="dashboard_report_snapshot_note" role="status"></div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <div class="rms-live-clock-badge" id="live_report_clock_badge" title="Live System Time">
                            <span class="live-pulse-dot"></span>
                            <i class="ti ti-clock text-info" aria-hidden="true"></i>
                            <span id="live_report_clock_time" class="clock-time">--:--:-- --</span>
                            <span id="live_report_clock_date" class="clock-date">--</span>
                        </div>
                        <button type="button" class="btn rms-report-refresh-btn" id="dashboard_report_refresh_btn" title="Refresh Snapshot" aria-label="Refresh Snapshot">
                            <i class="ti ti-refresh"></i>
                        </button>
                    </div>
                </div>
                <div class="rms-dashboard-report-grid">
                    <a href="/order/sale" class="rms-dashboard-report-widget text-decoration-none">
                        <span>Today Sale</span>
                        <strong id="dash_report_sale">Rs. 0.00</strong>
                        <small id="dash_report_invoice_count">0 bills</small>
                    </a>
                    <a href="/order/payment" class="rms-dashboard-report-widget text-decoration-none">
                        <span>Collection</span>
                        <strong id="dash_report_collection">Rs. 0.00</strong>
                        <small id="dash_report_cash_bank">Cash/Bank ready</small>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/main/rms_order/enter/rms_management_sidebars.php"; ?>
<?php require view_path . "/main/rms_order/enter/rms_settings_sidebar.php"; ?>

<div class="offcanvas offcanvas-end rms-unbilled-offcanvas" tabindex="-1" id="unbilled_order_sidebar" aria-labelledby="unbilled_table_title">
    <header class="rms-billing-header">
        <div>
            <div class="small">Create bill</div>
            <h2 id="unbilled_table_title">Table</h2>
            <div class="small" id="unbilled_table_subtitle"></div>
        </div>
        <button type="button" class="btn btn-light rms-close-sheet" data-bs-dismiss="offcanvas" aria-label="Close billing"><i class="ti ti-x fs-18" aria-hidden="true"></i></button>
    </header>
    <div class="offcanvas-body rms-billing-scroll">
        <input type="hidden" id="table_id" value="0">
        <div class="rms-unbilled-metrics">
            <div class="rms-unbilled-metric"><span>Items</span><strong id="unbilled_metric_items">0</strong></div>
            <div class="rms-unbilled-metric"><span>Unbilled total</span><strong id="unbilled_metric_amount">₹0.00</strong></div>
        </div>
        <details class="rms-split-options" id="rms_split_options">
            <summary class="fw-semibold">Split items</summary>
            <p class="small text-muted px-3 mb-2">Expand a KOT to select individual items and quantities.</p>
            <div class="d-flex flex-wrap gap-2 px-3 pb-3">
                <button type="button" class="btn btn-sm btn-outline-primary flex-fill" id="split_select_all_items">All items</button>
                <button type="button" class="btn btn-sm btn-outline-primary flex-fill" id="split_by_covers_btn">By covers</button>
                <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" id="split_clear_items">Clear</button>
            </div>
        </details>
        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
            <h3 class="fs-16 fw-bold mb-0">Kitchen orders</h3>
            <label class="d-flex align-items-center gap-2 small rms-kot-select">
                <input type="checkbox" class="form-check-input" id="select_all_kot_orders"> Select all KOTs
            </label>
        </div>
        <div id="mobile_unbilled_list"></div>
    </div>
    <footer class="rms-billing-footer">
        <div class="rms-billing-summary mb-2" aria-live="polite">
            <strong id="kot_selected_summary">No KOTs</strong>
            <span class="text-end" id="split_selected_summary">No split items</span>
        </div>
        <div class="rms-billing-actions">
            <button type="button" class="btn btn-outline-primary" id="btn_generate_person_invoice" disabled>Person-wise Invoice</button>
            <button type="button" class="btn btn-primary" id="btn_generate_invoice" disabled>Generate Invoice</button>
        </div>
    </footer>
</div>

<div class="offcanvas offcanvas-end rms-checkout-sidebar" tabindex="-1" id="view_bill_receipt_sidebar" aria-labelledby="rms_checkout_heading">
    <header class="rms-billing-header">
        <div class="flex-grow-1">
            <h2 id="rms_checkout_heading">Invoice <span id="invoice_no"></span></h2>
            <div class="small" id="invoice_date"></div>
        </div>
        <div class="dropdown flex-shrink-0">
            <button type="button" class="btn btn-light dropdown-toggle gap-1" data-bs-toggle="dropdown" aria-expanded="false" id="rms_invoice_actions" aria-label="Invoice actions">
                <i class="ti ti-dots fs-18" aria-hidden="true"></i><span class="d-none d-md-inline">Actions</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="rms_invoice_actions">
                <li><button type="button" class="dropdown-item" id="rms_print_bill"><i class="ti ti-printer me-2" aria-hidden="true"></i>Print invoice</button></li>
                <li><button type="button" class="dropdown-item" id="refund_bill_btn"><i class="ti ti-receipt-refund me-2" aria-hidden="true"></i>Refund / Return</button></li>
                <li><button type="button" class="dropdown-item text-danger" id="void_bill_btn"><i class="ti ti-ban me-2" aria-hidden="true"></i>Void bill</button></li>
            </ul>
        </div>
        <button type="button" class="btn btn-light rms-close-sheet" data-bs-dismiss="offcanvas" aria-label="Close checkout"><i class="ti ti-x fs-18" aria-hidden="true"></i></button>
    </header>
    <div class="rms-checkout-metrics">
        <div class="rms-checkout-metric"><span>Invoice total</span><strong id="invoice_total_status">₹0.00</strong></div>
        <div class="rms-checkout-metric"><span>Already recorded</span><strong id="invoice_paid_status">₹0.00</strong></div>
    </div>
    <div class="rms-checkout-tabs">
        <ul class="nav nav-tabs" id="bill_checkout_tabs" role="tablist" aria-label="Invoice sections">
            <li class="nav-item" role="presentation"><button class="nav-link active" id="rms_checkout_payment" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#bill_payment_tab" aria-controls="bill_payment_tab" aria-selected="true"><i class="ti ti-credit-card me-1" aria-hidden="true"></i>Payment</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" id="rms_checkout_items" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#bill_items_tab" aria-controls="bill_items_tab" aria-selected="false"><i class="ti ti-list-details me-1" aria-hidden="true"></i>Bill</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" id="rms_checkout_customer" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#bill_customer_tab" aria-controls="bill_customer_tab" aria-selected="false"><i class="ti ti-user me-1" aria-hidden="true"></i>Customer</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" id="rms_checkout_adjust" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#bill_adjust_tab" aria-controls="bill_adjust_tab" aria-selected="false"><i class="ti ti-discount-2 me-1" aria-hidden="true"></i>Adjustments</button></li>
        </ul>
    </div>
    <div class="offcanvas-body tab-content rms-checkout-content" id="rms_checkout_scroll">
        <div class="tab-pane active show" id="bill_payment_tab" role="tabpanel" aria-labelledby="rms_checkout_payment">
            <section class="rms-panel" id="payment_quick_actions">
                <div class="rms-panel-title gap-2">
                    <h6>Payment amounts</h6>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-payment-action="clear">Reset amounts</button>
                </div>
                <p class="small mb-2" id="rms_existing_payment_note" hidden>Amounts include payments already recorded. The shortcuts fill the remaining balance.</p>
                <div class="rms-payment-shortcuts mb-3">
                    <button type="button" class="btn btn-sm btn-outline-primary" data-payment-action="cash_full">Fill cash</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-payment-action="bank_full">Fill bank / UPI</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-payment-action="gift_full">Fill wallet</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-payment-action="split_equal">Split cash / bank</button>
                </div>
                <div class="rms-payment-fields">
                    <div>
                        <label class="rms-label" for="receipt_cash_input">Cash</label>
                        <div class="input-group rms-input-group">
                            <span class="input-group-text" aria-hidden="true">₹</span>
                            <input type="number" class="form-control" id="receipt_cash_input" min="0" step="0.01" inputmode="decimal" value="0.00">
                        </div>
                    </div>
                    <div>
                        <label class="rms-label" for="receipt_bank_input">Bank / Card / UPI</label>
                        <div class="input-group rms-input-group">
                            <span class="input-group-text" aria-hidden="true">₹</span>
                            <input type="number" class="form-control" id="receipt_bank_input" min="0" step="0.01" inputmode="decimal" value="0.00">
                        </div>
                    </div>
                    <div>
                        <label class="rms-label" for="receipt_gift_card_input">Wallet / Gift Card</label>
                        <div class="input-group rms-input-group">
                            <span class="input-group-text" aria-hidden="true">₹</span>
                            <input type="number" class="form-control" id="receipt_gift_card_input" min="0" step="0.01" inputmode="decimal" value="0.00">
                        </div>
                    </div>
                    <div>
                        <label class="rms-label" for="gift_card_code_input">Gift Card Code</label>
                        <div class="input-group rms-input-group">
                            <span class="input-group-text" aria-hidden="true"><i class="ti ti-barcode"></i></span>
                            <input type="text" class="form-control" id="gift_card_code_input" placeholder="Optional">
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Bill Tab -->
        <div class="tab-pane" id="bill_items_tab" role="tabpanel" aria-labelledby="rms_checkout_items">
            <div class="rms-panel p-0 overflow-hidden">
                <div class="rms-panel-title p-3 mb-0 bg-light border-bottom">
                    <h6><i class="ti ti-clipboard-list text-primary"></i> Billed Items</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0 border-0" id="billed_items_table">
                        <thead class="table-light text-muted border-bottom">
                            <tr>
                                <th class="fw-semibold py-2">Item Name</th>
                                <th class="text-center fw-semibold py-2">Qty</th>
                                <th class="text-end fw-semibold py-2 px-3">Before tax</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="rms-panel bg-light border-0">
                <div class="rms-total-list">
                    <div class="rms-total-row"><span>Subtotal</span><strong id="bill_subtotal">0.00</strong></div>
                    <div class="rms-total-row"><span>Total Tax</span><strong id="bill_tax">0.00</strong></div>
                    <div class="rms-total-row rms-total-grand shadow-sm border bg-white">
                        <span class="text-primary"><i class="ti ti-receipt-2 me-1"></i>Grand Total</span>
                        <strong class="text-primary fs-4" id="bill_grand_total">0.00</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customer Tab -->
        <div class="tab-pane" id="bill_customer_tab" role="tabpanel" aria-labelledby="rms_checkout_customer">
            <div class="rms-panel">
                <div class="rms-panel-title">
                    <h6><i class="ti ti-user-circle text-primary"></i> Customer Details</h6>
                </div>
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="rms-label" for="customer_name_input">Customer Name</label>
                        <div class="input-group rms-input-group">
                            <span class="input-group-text"><i class="ti ti-user"></i></span>
                            <input type="text" class="form-control form-control-lg" id="customer_name_input" placeholder="Enter customer name">
                        </div>
                    </div>
                    <div class="col-md-12">
                        <label class="rms-label" for="customer_phone_input">Phone Number</label>
                        <div class="input-group rms-input-group">
                            <span class="input-group-text"><i class="ti ti-phone"></i></span>
                            <input type="tel" class="form-control form-control-lg" id="customer_phone_input" autocomplete="tel" placeholder="Enter phone number">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Adjustments Tab -->
        <div class="tab-pane" id="bill_adjust_tab" role="tabpanel" aria-labelledby="rms_checkout_adjust">
            <div class="rms-panel">
                <div class="rms-panel-title">
                    <h6><i class="ti ti-discount text-primary"></i> Discount</h6>
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="rms-label" for="discount_percent">Discount %</label>
                        <div class="input-group rms-input-group">
                            <input type="number" class="form-control form-control-lg" id="discount_percent" min="0" step="0.01" inputmode="decimal" value="0">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="rms-label" for="discount_amount">Discount Amount</label>
                        <div class="input-group rms-input-group">
                            <span class="input-group-text">₹</span>
                            <input type="number" class="form-control form-control-lg" id="discount_amount" min="0" step="0.01" inputmode="decimal" value="0">
                        </div>
                    </div>
                </div>
            </div>
            <div class="rms-panel">
                <div class="rms-panel-title">
                    <h6><i class="ti ti-coin text-primary"></i> Service Charge & Tip</h6>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="rms-label" for="service_charge_percent">Service Charge %</label>
                        <div class="input-group rms-input-group">
                            <input type="number" class="form-control form-control-lg" id="service_charge_percent" min="0" step="0.01" inputmode="decimal" value="0">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="rms-label" for="service_charge_amount">Service Charge Amount</label>
                        <div class="input-group rms-input-group">
                            <span class="input-group-text">₹</span>
                            <input type="number" class="form-control form-control-lg" id="service_charge_amount" min="0" step="0.01" inputmode="decimal" value="0.00">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="rms-label" for="tip_amount_input">Tip Amount</label>
                        <div class="input-group rms-input-group">
                            <span class="input-group-text">₹</span>
                            <input type="number" class="form-control form-control-lg" id="tip_amount_input" min="0" step="0.01" inputmode="decimal" value="0.00">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="rms-label" for="tip_payment_mode">Tip Mode</label>
                        <select class="form-select form-control-lg rms-input-group" id="tip_payment_mode" style="border-color: #e5e7eb; font-weight: 600; color: #111827;">
                            <option value="CASH">Cash</option>
                            <option value="BANK">Bank / Card</option>
                            <option value="UPI">UPI</option>
                            <option value="WALLET">Wallet</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="rms-billing-footer">
        <div class="rms-billing-summary mb-2" aria-live="polite">
            <span><span id="rms_balance_label">Balance due</span> <strong id="receipt_due_display">₹0.00</strong></span>
            <span class="text-end" id="rms_payment_entered">Payment total <strong id="receipt_total_display">₹0.00</strong></span>
        </div>
        <button type="button" class="btn btn-primary w-100" id="submit_bill_receipt" disabled>Save Payment</button>
    </footer>
</div>

<!-- jQuery -->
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
<script src="/assets/js/printer/RmsMobilePrint.js?v=1.0"></script>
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
            // RMS State Management
            let tableMaster = [];
            let unbilled_list = [];
            let currentBillMaster = null;
            let currentBillItems = [];
            let paymentSaving = false;
            let currentStatusFilter = "ALL";
            let currentSectionFilter = "";
            let currentSearchText = "";
            let autoRefreshSeconds = 30;
            let autoRefreshRemaining = 30;
            let pollBusy = false;
            let dashboardActionBusy = false;
            let rmsSettings = {
                ALLOW_BILL_WITHOUT_KOT_READY: 1,
                COURSE_FIRE_MODE: "ALL"
            };

            // Safe Offcanvas togglers to prevent jQuery/Bootstrap 5 adapter conflicts
            const bsShowOffcanvas = (id) => {
                const el = document.getElementById(id);
                if (!el)
                    return;
                if (typeof bootstrap !== 'undefined' && bootstrap.Offcanvas) {
                    let instance = bootstrap.Offcanvas.getInstance(el) || new bootstrap.Offcanvas(el);
                    instance.show();
                } else if (typeof $(el).offcanvas === 'function') {
                    $(el).offcanvas("show");
                }
            };

            const bsHideOffcanvas = (id) => {
                const el = document.getElementById(id);
                if (!el)
                    return;
                if (typeof bootstrap !== 'undefined' && bootstrap.Offcanvas) {
                    let instance = bootstrap.Offcanvas.getInstance(el);
                    if (instance)
                        instance.hide();
                } else if (typeof $(el).offcanvas === 'function') {
                    $(el).offcanvas("hide");
                }
            };

            // Auth Headers mapped from index.php
            const rmsHeaders = () => ({
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': '<?= Session::getUserId() ?>',
                    'channel': 'WEB',
                    'request-on': Date.now()
                });
            window.RMS_HEADERS = rmsHeaders;

            $(document).ready(() => {
                document.addEventListener('focusin', (e) => {
                    if (e.target.closest('.swal2-container') !== null) {
                        e.stopImmediatePropagation();
                    }
                });

                // Live Running Clock
                const updateDashboardLiveClock = () => {
                    const now = new Date();
                    const dateStr = now.toLocaleDateString("en-US", {weekday: "short", day: "2-digit", month: "short"});
                    const timeStr = now.toLocaleTimeString("en-US", {hour: "2-digit", minute: "2-digit", second: "2-digit", hour12: true});
                    $("#live_report_clock_time").text(timeStr);
                    $("#live_report_clock_date").text(dateStr);
                };
                updateDashboardLiveClock();
                setInterval(updateDashboardLiveClock, 1000);

                const toolHeaders = () => ({...rmsHeaders(), uid: <?= json_encode(Session::getAppUserId()) ?>});
                RmsManagement.init({headers: toolHeaders, onTablesSaved: () => loadTableMaster(true)});
                RmsSettings.init({
                    headers: toolHeaders,
                    onChange: settings => { rmsSettings = settings; }
                });
                const tool = (new URLSearchParams(window.location.search).get("tool") || window.location.hash.slice(1)).trim().toLowerCase();
                if (tool === "settings") {
                    $("#manage_rms_settings_btn").trigger("click");
                } else {
                    RmsManagement.open(tool);
                }

                loadTableMaster(true);
                setInterval(tickAutoRefresh, 1000);

                // Load Live Report Snapshot Band
                load_dashboard_report_widgets();
                $(document).on("click", "#dashboard_report_refresh_btn", load_dashboard_report_widgets);

                // Filter Toolbar Handlers
                $(document).on("click", "#table_status_filters .dropdown-item", function () {
                    currentStatusFilter = $(this).data("status") || "ALL";
                    setStatusFilterActiveState();
                    renderFloorCards();
                });

                $(document).on("input", "#dashboard_search_input", function () {
                    currentSearchText = ($(this).val() || "").toString().toLowerCase().trim();
                    renderFloorCards();
                });

                $(document).on("keydown", "#dashboard_search_input", function (e) {
                    if (e.key === "Escape") {
                        $(this).val("");
                        currentSearchText = "";
                        renderFloorCards();
                    }
                });

                $("#reset_filters_btn").on("click", function () {
                    currentStatusFilter = "ALL";
                    currentSearchText = "";
                    $("#dashboard_search_input").val("");
                    setStatusFilterActiveState();
                    const filters = document.getElementById("rms_section_filters");
                    selectSection(filters.querySelector("[data-section='']"));
                    filters.scrollLeft = 0;
                });

                $("#rms_section_filters button").on("click", function () {
                    selectSection(this);
                });

                // Initialize Unbilled Order Master & Payment Event Listeners
                kot_orders_convert_sale();
                person_wise_invoice();
                split_bill_quick_actions();
                submit_bill_receipt();
                void_bill();
                refund_bill();

                $(document).on("change", "#select_all_kot_orders", function () {
                    $(".kot-order-select").prop("checked", $(this).prop("checked"));
                    refreshSplitSelectionSummary();
                });

                $(document).on("change", ".kot-order-select", refreshSplitSelectionSummary);

                $("#bill_checkout_tabs").on("shown.bs.tab", () => {
                    document.getElementById("rms_checkout_scroll").scrollTop = 0;
                });

                $("#rms_print_bill").on("click", () => {
                    if (currentBillMaster?.ID) {
                        printBill(currentBillMaster.ID);
                    }
                });

                // Payment Quick Actions & Dynamic Calculations
                $(document).on("click", "#payment_quick_actions button", function () {
                    applyPaymentQuickAction($(this).data("payment-action"));
                });

                const getCashDiscountBaseAmount = () => {
                    const calcMode = (typeof rmsSettings !== "undefined" && rmsSettings && rmsSettings.CASH_DISCOUNT_CALCULATION_MODE ? rmsSettings.CASH_DISCOUNT_CALCULATION_MODE : "AFTER_TAX").toString().toUpperCase();
                    if (calcMode === "BEFORE_TAX") {
                        return parseFloat($("#bill_subtotal").text()) || 0;
                    } else {
                        const subtotal = parseFloat($("#bill_subtotal").text()) || 0;
                        const tax = parseFloat($("#bill_tax").text()) || 0;
                        return subtotal + tax;
                    }
                };

                $(document).on("input", "#discount_percent", function () {
                    const percent = parseFloat($(this).val()) || 0;
                    const baseAmount = getCashDiscountBaseAmount();
                    const discountAmount = (baseAmount * percent) / 100;
                    $("#discount_amount").val(discountAmount.toFixed(2));
                    recalculatePaymentSummary();
                });

                $(document).on("input", "#discount_amount", function () {
                    const amount = parseFloat($(this).val()) || 0;
                    const baseAmount = getCashDiscountBaseAmount();
                    const percent = baseAmount > 0 ? ((amount / baseAmount) * 100) : 0;
                    $("#discount_percent").val(percent.toFixed(2));
                    recalculatePaymentSummary();
                });

                $(document).on("input", "#receipt_cash_input, #receipt_bank_input, #receipt_gift_card_input, #service_charge_amount, #tip_amount_input", function () {
                    updateReceiptSummary();
                });
            });

            // --- Report Band Live Data Handlers ---
            const load_dashboard_report_widgets = () => {
                const today = dashboardReportToday();
                $("#dashboard_report_refresh_btn").prop("disabled", true).find("i").addClass("ti-spin");

                Promise.all([
                    dashboardReportRequest("/api/rms_order/day_closing_report", {from: today, to: today}),
                    dashboardReportRequest("/api/rms_order/advanced_restaurant_report", {from: today, to: today}),
                    dashboardReportRequest("/api/rms_order/kitchen_orders", {})
                ]).then((results) => {
                    $("#dashboard_report_snapshot_note").empty();
                    renderDashboardReportWidgets(results[0] || {}, results[1] || {}, results[2] || {});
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

            const setActionButtonLoading = (button, isLoading, text) => {
                if (!button)
                    return;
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

            const parseApiResponse = (resp) => {
                return typeof resp === "string" ? JSON.parse(resp) : resp;
            };

            const updateAutoRefreshLabel = () => {
                if ($(".modal.show, .offcanvas.show, .swal2-container").length > 0) {
                    $("#rms_auto_refresh_label").text("Auto refresh: Paused");
                    return;
                }
                $("#rms_auto_refresh_label").text("Auto refresh: " + autoRefreshRemaining + "s");
            };

            const tickAutoRefresh = () => {
                if ($(".modal.show, .offcanvas.show, .swal2-container, #dashboard_card_grid .dropdown-menu.show, #dashboard_card_grid :focus-visible").length > 0) {
                    updateAutoRefreshLabel();
                    return;
                }
                autoRefreshRemaining = Math.max(0, autoRefreshRemaining - 1);
                updateAutoRefreshLabel();
                if (autoRefreshRemaining <= 0) {
                    autoRefreshRemaining = autoRefreshSeconds;
                    loadTableMaster(false);
                }
            };

            // Live API fetch for tables
            const loadTableMaster = (force = false) => {
                if (pollBusy && !force)
                    return;

                if (!force && $(".modal.show, .offcanvas.show, .swal2-container").length > 0) {
                    updateAutoRefreshLabel();
                    return;
                }

                pollBusy = true;
                let refreshBtn = $("#rms_refresh_btn");
                refreshBtn.prop("disabled", true).find("i").addClass("ti-spin");

                $.ajax({
                    url: "/api/tables",
                    type: "GET",
                    headers: rmsHeaders(),
                    success: (resp) => {
                        let json = parseApiResponse(resp);
                        let success = parseInt(json.SUCCESS);

                        tableMaster = success > 0 ? json.RS : [];

                        updateFloorSnapshot();
                        renderFloorCards();
                    },
                    error: () => {
                        toastr.error("Failed to fetch table data from the server.", "Error", {
                            closeButton: true,
                            tapToDismiss: false
                        });
                    },
                    complete: () => {
                        pollBusy = false;
                        autoRefreshRemaining = autoRefreshSeconds;
                        refreshBtn.prop("disabled", false).find("i").removeClass("ti-spin");
                        updateAutoRefreshLabel();
                    }
                });
            };

            const normalizeSection = (name) => name.toLowerCase().replace(/\s+/g, "");

            const selectSection = (button) => {
                currentSectionFilter = normalizeSection(button.dataset.section);
                $("#rms_section_filters [aria-pressed='true']").attr("aria-pressed", "false");
                button.setAttribute("aria-pressed", "true");
                renderFloorCards();
            };

            const setStatusFilterActiveState = () => {
                $("#table_status_filters .dropdown-item").each(function () {
                    const item = $(this);
                    const status = item.data("status") || "ALL";
                    const isActive = status === currentStatusFilter;
                    item.toggleClass("active", isActive);
                });

                const activeItem = $(`#table_status_filters .dropdown-item[data-status="${currentStatusFilter}"]`);
                if (activeItem.length) {
                    $("#table_status_btn").html(activeItem.html());
                }
            };

            const updateFloorSnapshot = () => {
                const counts = {
                    ALL: tableMaster.length,
                    AVAILABLE: 0,
                    OCCUPIED: 0,
                    RESERVED: 0,
                    BILL_PRESENTED: 0,
                    CLEANING: 0
                };
                let openKot = 0;
                let dueAmount = 0;
                let dueBills = 0;

                tableMaster.forEach(item => {
                    const status = normalizeTableStatus(item.STATUS);
                    if (counts.hasOwnProperty(status))
                        counts[status]++;

                    if (status === "OCCUPIED" || status === "BILL_PRESENTED") {
                        openKot += parseInt(item.OPEN_KOT_COUNT || 1);
                    }
                    if (status === "BILL_PRESENTED") {
                        dueAmount += parseFloat(item.CURRENT_BILLING_AMOUNT || 0);
                        dueBills++;
                    }
                });

                Object.keys(counts).forEach(status => {
                    $(`[data-count="${status}"]`).text(counts[status]);
                });
            };

            const matchesFilters = (item) => {
                const status = normalizeTableStatus(item.STATUS);
                const statusMatch = currentStatusFilter === "ALL" || status === currentStatusFilter;

                const sectionMatch = currentSectionFilter === "" ||
                        normalizeSection(String(item.SECTION || "TABLE")) === currentSectionFilter;

                const haystack = [
                    item.TABLE_NAME, item.TABLE_NUMBER, item.SECTION,
                    item.RESERVATION_NAME, item.CURRENT_ORDER_ID, status
                ].join(" ").toLowerCase();

                const searchMatch = currentSearchText === "" || currentSearchText.split(" ").every(term => haystack.includes(term));

                return statusMatch && sectionMatch && searchMatch;
            };

            const renderFloorCards = () => {
                const container = $("#dashboard_card_grid");
                container.empty();

                const filteredData = tableMaster.filter(matchesFilters);

                if (filteredData.length === 0) {
                    container.append(`
                <div class="empty-state">
                    <i class="ti ti-layout-off"></i>
                    <h5>No matching tables or orders</h5>
                    <p class="mb-0">Try another section, status, or search.</p>
                </div>
            `);
                    return;
                }

                filteredData.forEach(item => {
                    container.append(generateTableCard(item));
                });
            };

            const generateTableCard = (table) => {
                const status = normalizeTableStatus(table.STATUS);

                let cardBorderClass = '';
                let mainBtnClass = '';
                let mainBtnIcon = '';
                let mainBtnText = '';
                let mainBtnAction = '';
                let moreActions = '';

                const displayStatus = escapeHtml(status.replace(/_/g, ' '));

                const tableName = escapeHtml(table.TABLE_NAME || 'Table ' + table.TABLE_NUMBER);
                const sectionName = escapeHtml(table.SECTION || 'TABLE');
                const amount = parseFloat(table.CURRENT_BILLING_AMOUNT || 0).toFixed(2);

                const tId = table.ID ?? '';
                const tUuid = table.UUID || table.ID || '';
                const currentOrderId = table.CURRENT_ORDER_ID || '';
                const isCounterOrder = parseInt(table.IS_COUNTER_ORDER || 0, 10) === 1;
                const counterOrderId = parseInt(table.ORDER_ID || 0, 10);

                const addMoreAction = (icon, label, action) => {
                    return `<li><a class="dropdown-item" href="javascript:void(0);" onclick="${action}"><i class="${icon} me-2 text-muted"></i>${label}</a></li>`;
                };

                if (status === "AVAILABLE") {
                    cardBorderClass = 'border-available';
                    mainBtnClass = 'btn-order';
                    mainBtnIcon = 'ti ti-shopping-cart';
                    mainBtnText = 'Order';
                    mainBtnAction = `orderNow('${tUuid}')`;

                    moreActions += addMoreAction('ti ti-user-plus', 'Book Table', `bookNow('${tUuid}', this)`);
                    moreActions += addMoreAction('ti ti-qrcode', 'Show QR', `toastr.info('Showing Customer QR...')`);

                } else if (status === "OCCUPIED") {
                    cardBorderClass = 'border-occupied';
                    mainBtnClass = 'btn-view';
                    mainBtnIcon = 'ti ti-info-circle';
                    mainBtnText = 'View Orders';
                    mainBtnAction = isCounterOrder
                        ? `viewRoomDetails('${tId}', '${counterOrderId}', this)`
                        : `viewRoomDetails('${tId}', 0, this)`;

                    if (!isCounterOrder) {
                        moreActions += addMoreAction('ti ti-receipt', 'Generate Bill', `generateAndPrintBillFromTable('${tId}', this)`);
                        moreActions += addMoreAction('ti ti-arrows-right-left', 'Change Table', `changeTable('${tUuid}', this)`);
                        moreActions += addMoreAction('ti ti-git-merge', 'Merge Table', `mergeTable('${tUuid}', this)`);
                    }

                } else if (status === "BILL_PRESENTED") {
                    cardBorderClass = 'border-bill';
                    mainBtnClass = 'btn-pay';
                    mainBtnIcon = 'ti ti-credit-card';
                    mainBtnText = 'Payment';
                    mainBtnAction = `processPayment('${currentOrderId}')`;

                    moreActions += addMoreAction('ti ti-eye', 'View Bill', `processPayment('${currentOrderId}')`);

                } else if (status === "RESERVED") {
                    cardBorderClass = 'border-reserved';
                    mainBtnClass = 'btn-general';
                    mainBtnIcon = 'ti ti-user-check';
                    mainBtnText = 'Seat Guest';
                    mainBtnAction = `releaseReservation('${tId}')`;

                    moreActions += addMoreAction('ti ti-user-x', 'Cancel Booking', `toastr.warning('Cancelling booking...')`);

                } else if (status === "CLEANING") {
                    cardBorderClass = 'border-cleaning';
                    mainBtnClass = 'btn-general';
                    mainBtnIcon = 'ti ti-sparkles';
                    mainBtnText = 'Mark Cleaned';
                    mainBtnAction = `markCleaned('${tId}')`;
                } else {
                    cardBorderClass = 'border-available';
                    mainBtnClass = 'btn-order';
                    mainBtnIcon = 'ti ti-shopping-cart';
                    mainBtnText = 'Order';
                    mainBtnAction = `orderNow('${tUuid}')`;
                }

                let secondaryAction = "";
                if (status === "OCCUPIED") {
                    secondaryAction = isCounterOrder ? `
                    <button type="button" class="main-btn btn-order" onclick="generateAndPrintBillFromTable('${tId}', this, '${counterOrderId}')">
                        <i class="ti ti-printer fs-14" aria-hidden="true"></i> <span>Print Bill</span>
                    </button>` : `
                    <button type="button" class="main-btn btn-order" onclick="orderNow('${tUuid}')">
                        <i class="ti ti-shopping-cart fs-14" aria-hidden="true"></i> <span>Add Order</span>
                    </button>`;
                }

                return `
            <div class="pos-table-card ${cardBorderClass}">
                <div class="d-flex justify-content-between align-items-start gap-1">
                    <div class="card-header-section">
                        <span class="section-name">${sectionName}</span>
                        <h5 class="table-name">${tableName}</h5>
                    </div>
                    ${moreActions ? `<div class="dropdown flex-shrink-0">
                        <button type="button" class="more-btn rms-outline-button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Table actions">
                            <i class="ti ti-dots-vertical fs-18" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            ${moreActions}
                        </ul>
                    </div>` : ""}
                </div>
                <hr class="dashed-divider">
                <div class="price-row">
                    <span class="price-text">Rs. ${amount}</span>
                    <span class="rms-card-status">${displayStatus}</span>
                </div>
                <div class="rms-card-actions">
                    <button type="button" class="main-btn ${mainBtnClass}" onclick="${mainBtnAction}">
                        <i class="${mainBtnIcon} fs-14" aria-hidden="true"></i> <span>${mainBtnText}</span>
                    </button>
                    ${secondaryAction}
                </div>
            </div>
        `;
            };

            // Unbilled Order & KOT Operations

            const moneyText = (amount) => "₹" + parseFloat(amount || 0).toFixed(2);

            const getUnbilledOrderTotal = (order) => {
                if (!order) return 0;
                let amt = parseFloat(order.TOTAL_AMOUNT || order.SUM_ITEM_TOTAL || order.SUM_BILLED_AMOUNT_INCL_TAX || 0);
                if (amt <= 0 && Array.isArray(order.ITEMS) && order.ITEMS.length > 0) {
                    amt = order.ITEMS.reduce((sum, item) => sum + parseFloat(item.ITEM_TOTAL || item.TOTAL_AMOUNT || item.BILLED_AMOUNT || 0), 0);
                }
                if (amt <= 0) {
                    amt = parseFloat(order.GRAND_TOTAL || 0);
                }
                return amt;
            };

            const updateUnbilledSidebarSummary = () => {
                const tableId = parseInt($("#table_id").val() || 0);
                const counterOrderId = $("#table_id").data("order-id");
                const table = tableMaster.find(row => (counterOrderId ? parseInt(row.ORDER_ID) === counterOrderId : parseInt(row.ID) === tableId)) || {};
                const tableName = table.TABLE_NAME || table.TABLE_NUMBER || (tableId > 0 ? "Table #" + tableId : "Table");
                const section = table.SECTION ? " - " + table.SECTION : "";
                const kotCount = unbilled_list.length;
                const itemCount = unbilled_list.reduce((sum, order) => sum + (Array.isArray(order.ITEMS) ? order.ITEMS.reduce((iSum, item) => iSum + (parseFloat(item.QNTY_BILLED || item.QNTY || 0)), 0) : parseFloat(order.ITEM_COUNT || 0)), 0);
                const amount = unbilled_list.reduce((sum, order) => sum + getUnbilledOrderTotal(order), 0);
                $("#unbilled_table_title").text(tableName);
                $("#unbilled_table_subtitle").text(kotCount + " KOT" + (kotCount === 1 ? "" : "s") + section);
                $("#unbilled_metric_items").text(itemCount);
                $("#unbilled_metric_amount").text(moneyText(amount));
            };

            // Live API fetch for specific table orders
            const viewRoomDetails = (id, orderId = 0, button = null, selectAllKots = true) => {
                orderId = parseInt(orderId || 0, 10);
                let requestUrl = "/api/rms_order/get_unbilled_order_by_table/" + id;
                if (orderId > 0) {
                    requestUrl += "?order_id=" + encodeURIComponent(orderId);
                }
                setActionButtonLoading(button, true, "Loading...");

                $.ajax({
                    url: requestUrl,
                    type: "GET",
                    headers: rmsHeaders(),
                    success: (resp) => {
                        let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                        let success = parseInt(json.SUCCESS);

                        $("#table_id").val(id).data("order-id", orderId);
                        document.querySelector(".rms-billing-scroll").scrollTop = 0;
                        $("#rms_split_options").prop("open", false);
                        unbilled_list = success > 0 ? (json.RS || []) : [];

                        unbilled_list.sort((a, b) => RmsOrderTime.createdOn(b) - RmsOrderTime.createdOn(a));

                        populateOrdersTable(selectAllKots);
                        bsShowOffcanvas("unbilled_order_sidebar");
                    },
                    error: () => {
                        toastr.error("Failed to fetch unbilled orders.", "Error", {
                            closeButton: true,
                            tapToDismiss: false
                        });
                    },
                    complete: () => setActionButtonLoading(button, false)
                });
            };

            const courseLabel = (course) => {
                const labels = {
                    STARTER: "Starter",
                    MAIN: "Main",
                    DESSERT: "Dessert",
                    DRINKS: "Drinks",
                    SIDE: "Side",
                    PARCEL: "Parcel"
                };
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
                if (event)
                    event.stopPropagation();
                const order = unbilled_list.find(row => parseInt(row.ID) === parseInt(orderId));
                const items = order ? (order.ITEMS || []).filter(item => (item.COURSE_NAME || "MAIN").toString().toUpperCase() === course.toString().toUpperCase()) : [];
                if (items.length === 0) {
                    toastr.error("No item found for this course.", "Course Fire", {
                        closeButton: true,
                        tapToDismiss: false
                    });
                    return;
                }
                setActionButtonLoading(button, true, "Firing...");

                let completed = 0;
                let failed = 0;
                items.forEach(item => {
                    $.ajax({
                        url: "/api/rms_order/order_item_kitchen_status_update",
                        type: "POST",
                        data: {
                            ITEM_ID: item.ID,
                            KITCHEN_STATUS: "PREPARING"
                        },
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
                                    toastr.warning("Some course items could not be fired.", "Course Fire", {
                                        closeButton: true,
                                        tapToDismiss: false
                                    });
                                } else {
                                    toastr.success(courseLabel(course) + " course fired.", "Course Fire", {
                                        closeButton: true,
                                        tapToDismiss: false
                                    });
                                }
                            }
                        }
                    });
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

            function populateOrdersTable(selectAllKots = false) {
                const listContainer = $('#mobile_unbilled_list');
                const selectedOrderIds = selectAllKots ? null : new Set(selectedKotOrderIds());
                listContainer.empty();
                updateUnbilledSidebarSummary();

                if (unbilled_list.length === 0) {
                    listContainer.append('<div class="text-center text-muted py-4"><i class="ti ti-receipt-off fs-24 d-block mb-1"></i>No unbilled orders found</div>');
                    refreshSplitSelectionSummary();
                    return;
                }

                let listHtml = "";
                const allowEdit = parseInt(rmsSettings.ALLOW_EDIT_AFTER_KOT_SENT ?? 1) > 0;
                const allowDelete = parseInt(rmsSettings.ALLOW_ITEM_DELETE_AFTER_KOT_SENT ?? 1) > 0;

                for (let i = 0; i < unbilled_list.length; i++) {
                    let order = unbilled_list[i];
                    const dropdownId = `dropdownMenu${order.ID}`;
                    const itemsId = `rms_kot_items_${order.ID}`;
                    const orderLabel = escapeHtml(order.VCH_NO || "KOT");
                    const itemCount = Number(order.ITEM_COUNT) || 0;
                    const kitchenStatus = order.KITCHEN_STATUS || "SENT_TO_KITCHEN";

                    const orderDate = RmsOrderTime.format(RmsOrderTime.createdOn(order), rmsTimeZone);
                    const checked = selectAllKots || selectedOrderIds.has(parseInt(order.ID, 10));

                    listHtml += `
            <article class="border rounded p-2 mb-2 bg-white">
                <div class="d-flex align-items-center gap-1">
                    <label class="rms-kot-select">
                        <input type="checkbox" class="kot-order-select form-check-input" value="${order.ID}"${checked ? " checked" : ""}>
                        <span class="visually-hidden">Select ${orderLabel}</span>
                    </label>
                    <button type="button" class="btn btn-light text-start flex-grow-1 rms-kot-expand" data-bs-toggle="collapse" data-bs-target="#${itemsId}" aria-expanded="false" aria-controls="${itemsId}">
                        <span>${orderLabel}<span class="d-block small text-muted">${itemCount} ${itemCount === 1 ? "item" : "items"}</span></span>
                        <span class="rms-kot-total">${moneyText(getUnbilledOrderTotal(order))} <i class="ti ti-chevron-down" aria-hidden="true"></i></span>
                    </button>
                    <div class="dropdown flex-shrink-0">
                        <button type="button" class="btn btn-light" data-bs-toggle="dropdown" aria-expanded="false" id="${dropdownId}" aria-label="KOT actions">
                            <i class="ti ti-dots-vertical fs-18" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" aria-labelledby="${dropdownId}">
                            <li><a href="javascript:void(0);" class="dropdown-item" onclick="print_kot('${order.UUID}')"><i class="fas fa-print me-2 text-muted"></i>Print KOT</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenStatus('${order.UUID}', 'SENT_TO_KITCHEN', event, this)"><i class="fas fa-paper-plane me-2 text-muted"></i>Sent to Kitchen</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenStatus('${order.UUID}', 'PREPARING', event, this)"><i class="fas fa-fire me-2 text-muted"></i>Preparing</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenStatus('${order.UUID}', 'READY', event, this)"><i class="fas fa-bell me-2 text-muted"></i>Ready</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenStatus('${order.UUID}', 'SERVED', event, this)"><i class="fas fa-check me-2 text-muted"></i>Served</a></li>
                            <li><a href="/order/update/${order.UUID}" class="dropdown-item"><i class="fas fa-edit me-2 text-muted"></i>Update Order</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item text-danger" onclick="cancelOrder('${order.UUID}', event, this)"><i class="fas fa-trash-alt me-2"></i>Delete Order</a></li>
                        </ul>
                    </div>
                </div>

                <div class="d-flex align-items-center flex-wrap gap-2 ps-2 mt-2 small">
                    ${kitchenStatusBadge(kitchenStatus)}
                    <span class="text-muted">${orderDate}</span>
                </div>

                <div class="collapse" id="${itemsId}">
                    <div class="pt-2">
                    ${courseFireBar(order)}
                    <div class="d-flex flex-column gap-2">
                        ${(order.ITEMS || []).map(item => `
                            <div class="border rounded p-2 bg-white d-flex flex-column gap-2 shadow-sm">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="d-flex align-items-start gap-2">
                                        <label class="rms-kot-select">
                                            <input type="checkbox" class="kot-item-select form-check-input" value="${item.ID}" data-max-qty="${parseFloat(item.QNTY_BILLED || item.QNTY || 0)}" data-item-total="${parseFloat(item.ITEM_TOTAL || item.TOTAL_AMOUNT || item.BILLED_AMOUNT || 0)}">
                                            <span class="visually-hidden">Split ${escapeHtml(item.ITEM_NAME)}</span>
                                        </label>
                                        <div>
                                            <div class="fw-semibold text-dark">${escapeHtml(item.ITEM_NAME)}</div>
                                            ${item.DESCRIPTION ? `<div class="small text-muted mb-1">${escapeHtml(item.DESCRIPTION).replace(/\n/g, "<br>")}</div>` : ``}
                                            <div>${courseBadge(item.COURSE_NAME)}</div>
                                        </div>
                                    </div>
                                    <div class="text-end ms-2">
                                        <div class="fw-bold text-dark" style="font-size: 15px;">₹${parseFloat(item.ITEM_TOTAL || item.TOTAL_AMOUNT || item.BILLED_AMOUNT || 0).toFixed(2)}</div>
                                        <div class="small text-muted">@ ₹${parseFloat(item.PRICE_INCL_TAX || item.PRICE || 0).toFixed(2)}</div>
                                    </div>
                                </div>
                                
                                <div class="rms-kot-item-controls mt-1 pt-2 border-top">
                                    <div>
                                        <div class="small text-muted mb-1" style="font-size: 11px;">Status</div>
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            ${kitchenStatusBadge(item.KITCHEN_STATUS || kitchenStatus)}
                                            <div class="dropdown">
                                                <a href="javascript:void(0);" class="small dropdown-toggle text-decoration-none ms-1" data-bs-toggle="dropdown">Edit</a>
                                                <ul class="dropdown-menu shadow-sm border-0">
                                                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenItemStatus(${item.ID}, 'SENT_TO_KITCHEN', event, this)">Sent to Kitchen</a></li>
                                                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenItemStatus(${item.ID}, 'PREPARING', event, this)">Preparing</a></li>
                                                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenItemStatus(${item.ID}, 'READY', event, this)">Ready</a></li>
                                                    <li><a href="javascript:void(0);" class="dropdown-item" onclick="updateKitchenItemStatus(${item.ID}, 'SERVED', event, this)">Served</a></li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-center px-2">
                                        <div class="small text-muted mb-1" style="font-size: 11px;">Qty</div>
                                        <div class="d-inline-flex align-items-center justify-content-center gap-1">
                                            ${allowDelete ? `<button type="button" class="btn btn-sm btn-outline-warning rms-kot-step" onclick="decreaseKotItemQty(${item.ID}, ${parseFloat(item.QNTY_BILLED || item.QNTY || 0)}, event, this)" aria-label="Decrease quantity"><i class="ti ti-minus" aria-hidden="true"></i></button>` : ''}
                                            <span class="fw-bold fs-13" style="min-width: 24px; text-align: center;">${item.QNTY_BILLED} <span class="text-muted fw-normal">${item.UNIT}</span></span>
                                            ${allowEdit ? `<button type="button" class="btn btn-sm btn-outline-success rms-kot-step" onclick="increaseKotItemQty('${order.UUID}', ${item.ID}, ${parseFloat(item.QNTY_BILLED || item.QNTY || 0)}, event, this)" aria-label="Increase quantity"><i class="ti ti-plus" aria-hidden="true"></i></button>` : ''}
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <label for="split_qty_${item.ID}" class="small text-muted mb-1">Split qty</label>
                                        <input type="number" class="form-control form-control-sm text-center kot-item-split-qty ms-auto" id="split_qty_${item.ID}" inputmode="decimal" value="${parseFloat(item.QNTY_BILLED || item.QNTY || 0)}" min="0.001" max="${parseFloat(item.QNTY_BILLED || item.QNTY || 0)}" step="0.001" data-item-id="${item.ID}" data-original-total="${parseFloat(item.ITEM_TOTAL || item.TOTAL_AMOUNT || 0)}">
                                    </div>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                    </div>
                </div>
            </article>`;
                }

                listContainer.html(listHtml);

                listContainer.find('.kot-item-select, .kot-item-split-qty').on('change input', refreshSplitSelectionSummary);

                refreshSplitSelectionSummary();
                bsShowOffcanvas("unbilled_order_sidebar");
            }

            const cancelOrder = (uuid, event, button) => {
                if (event)
                    event.stopPropagation();
                if (dashboardActionBusy)
                    return;

                Swal.fire({
                    title: "Cancel this KOT?",
                    html: `
                <p class="text-muted mb-2">This will remove the unbilled order from the table.</p>
                <textarea class="form-control" id="kot_cancel_reason" rows="3" placeholder="Cancel reason"></textarea>
            `,
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Cancel KOT",
                    cancelButtonText: "Keep Order",
                    confirmButtonColor: "#d33",
                    preConfirm: () => {
                        let reason = $("#kot_cancel_reason").val().trim();
                        if (!reason) {
                            Swal.showValidationMessage("Cancel reason is required");
                            return false;
                        }
                        return reason;
                    }
                }).then((result) => {
                    if (!result.isConfirmed)
                        return;

                    setDashboardActionBusy(true);
                    setActionButtonLoading(button, true, "Cancelling...");

                    $.ajax({
                        url: "/api/rms_order/order_cancel",
                        type: "POST",
                        data: {
                            UUID: uuid,
                            CANCEL_REASON: result.value,
                            MANAGER_PIN: ""
                        },
                        headers: rmsHeaders(),
                        success: (resp) => {
                            let json = parseApiResponse(resp);
                            let success = parseInt(json.SUCCESS);
                            if (success > 0) {
                                let tableId = parseInt($("#table_id").val()) || 0;
                                unbilled_list = unbilled_list.filter(order => order.UUID !== uuid);
                                populateOrdersTable();
                                loadTableMaster(true);
                                toastr.success("KOT cancelled successfully!", "Success", {
                                    closeButton: true,
                                    tapToDismiss: false
                                });
                            } else {
                                toastr.error(json.MESSAGE || json.MASSAGE || "KOT cancel failed!", "Failed", {
                                    closeButton: true,
                                    tapToDismiss: false
                                });
                            }
                        },
                        error: () => {
                            toastr.error("KOT cancel failed!", "Failed", {
                                closeButton: true,
                                tapToDismiss: false
                            });
                        },
                        complete: () => {
                            setActionButtonLoading(button, false);
                            setDashboardActionBusy(false);
                        }
                    });
                });
            };

            const requestManagerApproval = (title = "Manager approval") => {
                if (parseInt(rmsSettings.MANAGER_PIN_ENABLED || 0) <= 0)
                    return Promise.resolve("");
                return Swal.fire({
                    title: title, html: `<input type="password" class="form-control text-center" id="manager_approval_pin" autocomplete="off" inputmode="numeric" placeholder="Enter PIN">`,
                    icon: "warning", showCancelButton: true, confirmButtonText: "Approve",
                    didOpen: () => setTimeout(() => $("#manager_approval_pin").focus(), 80),
                    preConfirm: () => {
                        const pin = $("#manager_approval_pin").val().trim();
                        if (!pin) {
                            Swal.showValidationMessage("Manager PIN is required");
                            return false;
                        }
                        return pin;
                    }
                }).then(result => result.isConfirmed ? result.value : null);
            };

            const increaseKotItemQty = (uuid, itemId, originalQty, event, button) => {
                if (event)
                    event.stopPropagation();
                if (dashboardActionBusy)
                    return;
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
                            <span class="input-group-text bg-white"><i class="ti ti-circle-plus text-success"></i></span>
                            <input type="number" id="kot_item_increase_qty" class="form-control form-control-lg" min="0.001" step="1" value="1" placeholder="Enter quantity to add">
                        </div>
                    </div>
                </div>
            `,
                    icon: "question",
                    showCancelButton: true,
                    confirmButtonText: "Increase Qty & Print KOT",
                    cancelButtonText: "Close",
                    confirmButtonColor: "#2D0160",
                    preConfirm: () => {
                        let qtyToAdd = parseFloat($("#kot_item_increase_qty").val() || 0);
                        if (qtyToAdd <= 0) {
                            Swal.showValidationMessage("Quantity to add must be greater than <b>0</b>");
                            return false;
                        }
                        return {qtyToAdd};
                    }
                }).then((result) => {
                    if (!result.isConfirmed)
                        return;

                    requestManagerApproval("Approve Item Quantity Increase").then(pin => {
                        if (pin === null)
                            return;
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
                                        viewRoomDetails(tableId, 0, null, false);
                                    }
                                    populateOrdersTable();
                                    loadTableMaster(true);
                                    toastr.success("Item quantity increased successfully!", "Success", {closeButton: true, tapToDismiss: false});
                                    const printUrl = json.KOT_PRINT_URL || json.PRINT_URL || ("/print_action/kot/<?= Session::getCompanyUUID() ?>/" + encodeURIComponent(uuid));
                                    RmsMobilePrint.print("printKot", json.PRINT_DATA, {}, [{url: printUrl, label: "KOT"}], "KOT");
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
                if (event)
                    event.stopPropagation();
                if (dashboardActionBusy)
                    return;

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
                            <span class="input-group-text bg-white"><i class="ti ti-circle-minus text-warning"></i></span>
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
                    if (!result.isConfirmed)
                        return;

                    requestManagerApproval("Approve Item Quantity Decrease").then(pin => {
                        if (pin === null)
                            return;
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

                                    if (updatedMaster.ID) {
                                        const orderIndex = unbilled_list.findIndex(order => parseInt(order.ID) === parseInt(updatedMaster.ID));
                                        if (orderIndex >= 0) {
                                            const items = unbilled_list[orderIndex].ITEMS || [];
                                            unbilled_list[orderIndex] = Object.assign({}, unbilled_list[orderIndex], updatedMaster);

                                            if (updatedItem.ID && parseFloat(updatedItem.QNTY_BILLED || 0) > 0) {
                                                const itemIndex = items.findIndex(i => parseInt(i.ID) === parseInt(updatedItem.ID));
                                                if (itemIndex >= 0) {
                                                    items[itemIndex] = Object.assign({}, items[itemIndex], updatedItem);
                                                }
                                                unbilled_list[orderIndex].ITEMS = items;
                                            } else {
                                                unbilled_list[orderIndex].ITEMS = items.filter(i => parseInt(i.ID) !== itemId);
                                            }

                                            if (unbilled_list[orderIndex].ITEMS.length === 0) {
                                                unbilled_list.splice(orderIndex, 1);
                                            }
                                        }
                                    } else {
                                        if (tableId > 0) {
                                            viewRoomDetails(tableId, 0, null, false);
                                        }
                                    }

                                    populateOrdersTable();
                                    loadTableMaster(true);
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

            const updateKitchenStatus = (uuid, status, event, button) => {
                if (event)
                    event.stopPropagation();
                if (dashboardActionBusy)
                    return;
                setDashboardActionBusy(true);
                setActionButtonLoading(button, true, "Updating...");

                $.ajax({
                    url: "/api/rms_order/order_kitchen_status_update",
                    type: "POST",
                    data: {
                        UUID: uuid,
                        KITCHEN_STATUS: status
                    },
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
                            toastr.success("Kitchen status updated to " + kitchenStatusLabel(status) + ".", "KOT", {
                                closeButton: true,
                                tapToDismiss: false
                            });
                        } else {
                            toastr.error(json.MESSAGE || json.MASSAGE || "Kitchen status update failed!", "KOT", {
                                closeButton: true,
                                tapToDismiss: false
                            });
                        }
                    },
                    error: () => {
                        toastr.error("Kitchen status update failed!", "KOT", {
                            closeButton: true,
                            tapToDismiss: false
                        });
                    },
                    complete: () => {
                        setActionButtonLoading(button, false);
                        setDashboardActionBusy(false);
                    }
                });
            };

            const updateKitchenItemStatus = (itemId, status, event, button) => {
                if (event)
                    event.stopPropagation();
                if (dashboardActionBusy)
                    return;
                setDashboardActionBusy(true);
                setActionButtonLoading(button, true, "Updating...");

                $.ajax({
                    url: "/api/rms_order/order_item_kitchen_status_update",
                    type: "POST",
                    data: {
                        ITEM_ID: itemId,
                        KITCHEN_STATUS: status
                    },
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
                            toastr.success("Item kitchen status updated to " + kitchenStatusLabel(status) + ".", "KOT", {
                                closeButton: true,
                                tapToDismiss: false
                            });
                        } else {
                            toastr.error(json.MESSAGE || json.MASSAGE || "Item status update failed!", "KOT", {
                                closeButton: true,
                                tapToDismiss: false
                            });
                        }
                    },
                    error: () => {
                        toastr.error("Item status update failed!", "KOT", {
                            closeButton: true,
                            tapToDismiss: false
                        });
                    },
                    complete: () => {
                        setActionButtonLoading(button, false);
                        setDashboardActionBusy(false);
                    }
                });
            };

            const printCancellationKot = (json, fallbackUrl) => {
                RmsMobilePrint.print("printKot", json.CANCEL_PRINT_DATA, {cancelledMode: true},
                    [{url: fallbackUrl, label: "cancellation KOT"}], "Cancellation KOT");
            };

            const auditAndOpenPrint = (payload, docNo = "Document") => {
                const isKot = payload.DOC_TYPE === "KOT";
                const options = isKot ? RmsMobilePrint.kotOptions(rmsSettings) : {};
                $.ajax({
                    url: "/api/rms_order/register_print_audit",
                    type: "POST",
                    data: isKot ? {...payload, PRINT_MODE: options.printMode} : payload,
                    headers: rmsHeaders(),
                    success: (resp) => {
                        const json = parseApiResponse(resp);
                        if (parseInt(json.SUCCESS) > 0 && (json.PRINT_URL || json.PRINT_DATA)) {
                            const previews = isKot ? RmsMobilePrint.kotPreviews(json, options) : [{url: json.PRINT_URL, label: docNo}];
                            RmsMobilePrint.print(isKot ? "printKot" : "printRmsBill", json.PRINT_DATA, options, previews, docNo);
                        } else if ((json.MESSAGE || json.MASSAGE) === "REPRINT_REASON_REQUIRED" && !payload.PRINT_REASON) {
                            Swal.fire({
                                title: "Reprint reason required",
                                text: "Enter a reason to reprint " + docNo + ".",
                                input: "textarea",
                                showCancelButton: true,
                                confirmButtonText: "Reprint",
                                inputValidator: value => value.trim() ? undefined : "Enter a reprint reason."
                            }).then(result => {
                                if (result.isConfirmed) {
                                    auditAndOpenPrint({...payload, PRINT_REASON: result.value.trim()}, docNo);
                                }
                            });
                        } else {
                            toastr.error((json.MESSAGE || json.MASSAGE || "Print failed!"), "Print");
                        }
                    },
                    error: () => {
                        toastr.error("Print audit failed.", "Print");
                    }
                });
            };

            const print_kot = (uuid, docNo = "KOT") => {
                auditAndOpenPrint({DOC_TYPE: "KOT", UUID: uuid}, docNo);
            };

            const printBill = (id) => {
                auditAndOpenPrint({DOC_TYPE: "BILL", ID: id}, "Bill #" + id);
            };

            const setDashboardActionBusy = (isBusy) => {
                dashboardActionBusy = isBusy;
                $("#mobile_unbilled_list a.dropdown-item, #mobile_unbilled_list button")
                        .toggleClass("disabled", isBusy)
                        .attr("aria-disabled", isBusy ? "true" : "false")
                        .css("pointer-events", isBusy ? "none" : "");
                refreshSplitSelectionSummary();
            };

            const showIngredientShortagePopup = (json, title = "Ingredient stock short") => {
                const rows = Array.isArray(json && json.RS) ? json.RS : [];
                if (rows.length === 0) {
                    Swal.fire(title, "Ingredient stock is not enough for one or more recipe items.", "warning");
                    return;
                }
                const htmlRows = rows.slice(0, 12).map(row => {
                    const ingredient = row.RAW_ITEM_NAME || row.ITEM_NAME || "Ingredient";
                    const required = parseFloat(row.REQUIRED_QNTY || row.QNTY || 0);
                    const available = parseFloat(row.AVAILABLE_QNTY || 0);
                    const shortage = parseFloat(row.SHORTAGE_QNTY || Math.max(0, required - available));
                    const unit = row.UNIT || "";
                    return `
                <tr>
                    <td><div class="fw-semibold">${escapeHtml(ingredient)}</div></td>
                    <td class="text-end">${required.toFixed(3)} ${escapeHtml(unit)}</td>
                    <td class="text-end">${available.toFixed(3)} ${escapeHtml(unit)}</td>
                    <td class="text-end text-danger fw-semibold">${shortage.toFixed(3)} ${escapeHtml(unit)}</td>
                </tr>
            `;
                }).join("");
                Swal.fire({
                    title: title,
                    icon: "warning",
                    width: 820,
                    html: `
                <div class="table-responsive rms-ingredient-shortage text-start">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Ingredient / Menu</th><th class="text-end">Required</th><th class="text-end">Available</th><th class="text-end">Short</th></tr></thead>
                        <tbody>${htmlRows}</tbody>
                    </table>
                </div>
            `,
                    confirmButtonText: "OK"
                });
            };

            // Splitting Logic Functions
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
                    return id > 0 && qty > 0 ? {
                        id: id,
                        qty: qty
                    } : null;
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
                const selectedOrders = selectedKotOrderIds().length;
                const orderCount = unbilled_list.length;
                const hasSplit = selectedItems.length > 0;
                const kotSummary = selectedOrders
                    ? selectedOrders + (selectedOrders === 1 ? " KOT selected" : " KOTs selected")
                    : (orderCount ? "All KOTs will be billed" : "No KOTs");
                $("#kot_selected_summary").text(hasSplit ? "Billing split items" : kotSummary);
                $("#split_selected_summary").text(hasSplit ? selectedItems.length + " items · " + moneyText(selectedAmount) : "");
                $("#select_all_kot_orders")
                    .prop("disabled", dashboardActionBusy || orderCount === 0)
                    .prop("checked", orderCount > 0 && selectedOrders === orderCount)
                    .prop("indeterminate", selectedOrders > 0 && selectedOrders < orderCount);
                $("#rms_split_options button").prop("disabled", dashboardActionBusy || $(".kot-item-select").length === 0);
                $("#btn_generate_person_invoice").prop("disabled", dashboardActionBusy || !hasSplit);
                const invoiceButton = $("#btn_generate_invoice").prop("disabled", dashboardActionBusy || !orderCount);
                if (!dashboardActionBusy) {
                    invoiceButton.text(hasSplit ? "Generate Split Invoice" : "Generate Invoice");
                }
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
                        toastr.error("No KOT items found for split.", "Split Bill", {
                            closeButton: true,
                            tapToDismiss: false
                        });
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
                if (dashboardActionBusy)
                    return;
                if (selectedItems.length === 0) {
                    toastr.error("Select at least one item for split invoice!", "Split Bill", {
                        closeButton: true,
                        tapToDismiss: false
                    });
                    return;
                }
                let data = {
                    table_id: $("#table_id").val(),
                    item_ids: {},
                    item_qty: {}
                };
                if (personName) {
                    data["PERSON_NAME"] = personName;
                }
                $.each(selectedItems, function (index, item) {
                    data["item_ids"][index] = item.id;
                    data["item_qty"][item.id] = item.qty;
                });

                setDashboardActionBusy(true);
                setActionButtonLoading(triggerButton, true, "Generating...");

                $.ajax({
                    url: "/api/rms_sale_save/kot_items_convert_sale",
                    type: "POST",
                    data: data,
                    headers: rmsHeaders(),
                    success: (resp) => {
                        let json = parseApiResponse(resp);
                        let success = parseInt(json.SUCCESS);
                        if (success > 0) {
                            loadTableMaster(true);
                            bsHideOffcanvas("unbilled_order_sidebar");
                            processPayment(success);
                        } else {
                            if ((json.MESSAGE || json.MASSAGE) === "INGREDIENT_STOCK_SHORT") {
                                showIngredientShortagePopup(json, "Invoice ingredient short");
                                return;
                            }
                            toastr.error(json.MESSAGE || json.MASSAGE || "Split invoice generation failed!", "Failed", {
                                closeButton: true,
                                tapToDismiss: false
                            });
                        }
                    },
                    error: () => {
                        toastr.error("Split invoice generation failed!", "Failed", {
                            closeButton: true,
                            tapToDismiss: false
                        });
                    },
                    complete: () => {
                        setActionButtonLoading(triggerButton, false);
                        setDashboardActionBusy(false);
                    }
                });
            };

            const person_wise_invoice = () => {
                $(document).on("click", "#btn_generate_person_invoice", () => {
                    let btn = $("#btn_generate_person_invoice");
                    if (btn.prop("disabled"))
                        return;

                    const selectedItems = selectedKotItemSplits();
                    if (selectedItems.length === 0) {
                        toastr.error("Select item rows for one person first!", "Person-wise Bill", {
                            closeButton: true,
                            tapToDismiss: false
                        });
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

            // Printing and Checkout Functions
            const processPayment = (id) => {
                if (!id || parseInt(id) <= 0) {
                    toastr.error("Invoice is not ready for payment.", "Payment", {
                        closeButton: true,
                        tapToDismiss: false
                    });
                    return;
                }
                $.ajax({
                    url: "/api/rms_order/get_invoice_details",
                    type: "POST",
                    data: {
                        MASTER_ID: id
                    },
                    headers: rmsHeaders(),
                    success: (resp) => {
                        let json = parseApiResponse(resp);
                        let success = parseInt(json.SUCCESS);
                        if (success > 0) {
                            currentBillMaster = json.MASTER;
                            currentBillItems = json.ITEMS || [];
                            loadBillDetails(json.MASTER, json.ITEMS || []);
                            const billingSheet = document.getElementById("unbilled_order_sidebar");
                            const openCheckout = () => bsShowOffcanvas("view_bill_receipt_sidebar");
                            if (billingSheet.classList.contains("hiding")) {
                                billingSheet.addEventListener("hidden.bs.offcanvas", openCheckout, {once: true});
                            } else {
                                openCheckout();
                            }
                        } else {
                            toastr.error(json.MESSAGE || json.MASSAGE || "Unable to load invoice.", "Payment", {
                                closeButton: true,
                                tapToDismiss: false
                            });
                        }
                    },
                    error: () => {
                        toastr.error("Unable to load invoice.", "Payment", {
                            closeButton: true,
                            tapToDismiss: false
                        });
                    }
                });
            };

            const closedPaymentLabel = (master) => {
                const status = String(master?.VCH_STATUS || "").toUpperCase();
                const closedLabels = {VOID: "Voided", REFUNDED: "Refunded", PARTIALLY_REFUNDED: "Partially refunded", PAID: "Paid"};
                return closedLabels[status]
                    || (parseFloat(master?.RECEIPT_TOTAL) > 0 && parseFloat(master?.OUTSTANDING_BALANCE) <= 0 ? "Paid" : "");
            };

            const recordedPaymentAmounts = (master) => [
                master?.RECEIPT_TO_CASH, master?.RECEIPT_TO_BANK, master?.RECEIPT_TO_GIFT_CARD
            ].map(value => Math.max(0, parseFloat(value) || 0));

            function loadBillDetails(master, items) {
                $("#invoice_no").text(master.VCH_NO || master.SL_NO || "#" + master.ID);
                $("#invoice_date").text(master.CREATE_ON ? new Date(master.CREATE_ON * 1000).toLocaleDateString() : "-");

                $("#customer_name_input").val(master.BUYER_NAME || "WALK-IN CUSTOMER");
                $("#customer_phone_input").val(master.BUYER_PHONE_NO || "");

                let tbody = $("#billed_items_table tbody");
                tbody.empty();

                $.each(items, function (_, item) {
                    if (item.ITEM_NAME) {
                        let row = `
                <tr>
                    <td>
                        <div class="rms-billed-name fw-semibold text-dark">${escapeHtml(item.ITEM_NAME)}</div>
                        ${item.DESCRIPTION ? `<div class="small text-muted" style="font-size: 11px;">${escapeHtml(item.DESCRIPTION).replace(/\n/g, "<br>")}</div>` : ``}
                    </td>
                    <td class="text-center fw-medium text-dark">${escapeHtml(item.QNTY_BILLED ?? item.QNTY ?? "—")}</td>
                    <td class="rms-billed-amount text-end fw-bold text-dark">${moneyText(item.BILLED_AMOUNT_EXCL_TAX ?? item.TOTAL_AMOUNT_EXCL_TAX ?? item.TOTAL_AMOUNT ?? 0)}</td>
                </tr>`;
                        tbody.append(row);
                    }
                });
                if (!tbody.children().length) {
                    tbody.append('<tr><td colspan="3" class="text-center text-muted">No billed items available</td></tr>');
                }

                $("#bill_subtotal").text(parseFloat(master.SUM_BILLED_AMOUNT_EXCL_TAX || 0).toFixed(2));
                $("#bill_tax").text(parseFloat(master.TAX_AMOUNT || 0).toFixed(2));
                $("#bill_grand_total").text(parseFloat(master.GRAND_TOTAL || 0).toFixed(2));

                let discountPercent = parseFloat(master.CASH_DISC_PERCENTAGE || 0);
                let discountAmount = parseFloat(master.CASH_DISC_AMOUNT || 0);

                $("#discount_percent").val(discountPercent.toFixed(2));
                $("#discount_amount").val(discountAmount.toFixed(2));

                const [cash, bank, giftCard] = recordedPaymentAmounts(master);
                let totalPaid = parseFloat(master.RECEIPT_TOTAL || 0);
                let tipAmount = parseFloat(master.TIP_AMOUNT || 0);
                let serviceChargeAmount = parseFloat(master.SERVICE_CHARGE_AMOUNT || 0);
                let serviceChargePercent = parseFloat(master.SERVICE_CHARGE_PERCENTAGE || 0);
                if (!closedPaymentLabel(master) && serviceChargeAmount <= 0 && serviceChargePercent <= 0) {
                    serviceChargePercent = parseFloat(rmsSettings.SERVICE_CHARGE_PERCENT || 0);
                    serviceChargeAmount = RmsTax.roundValue(currentPaymentGrandTotal() * serviceChargePercent / 100, 2);
                }

                $("#receipt_cash_input").val(cash.toFixed(2));
                $("#receipt_bank_input").val(bank.toFixed(2));
                $("#receipt_gift_card_input").val(giftCard.toFixed(2));
                $("#gift_card_code_input").val(master.GIFT_CARD_CODE || "");
                $("#tip_amount_input").val(tipAmount.toFixed(2));
                $("#tip_payment_mode").val(master.TIP_PAYMENT_MODE || "CASH");
                $("#service_charge_amount").val(serviceChargeAmount.toFixed(2));
                $("#service_charge_percent").val(serviceChargePercent.toFixed(2));

                $("#invoice_paid_status").text(moneyText(totalPaid));
                $("#rms_existing_payment_note").prop("hidden", totalPaid <= 0);

                const billStatus = (master.VCH_STATUS || "").toString().toUpperCase();
                const hasRefund = ["REFUNDED", "PARTIALLY_REFUNDED"].indexOf(billStatus) >= 0
                        || (parseFloat(master.RETURN_VCH_AMOUNT || 0) > 0.01);
                const paymentClosed = Boolean(closedPaymentLabel(master));
                $("#rms_checkout_scroll").find("input, select, #payment_quick_actions button").prop("disabled", paymentClosed);
                $("#void_bill_btn").prop("disabled", billStatus === "VOID" || hasRefund);
                $("#refund_bill_btn").prop("disabled", billStatus === "VOID" || billStatus === "REFUNDED");
                updateReceiptSummary();
                bootstrap.Tab.getOrCreateInstance(document.getElementById(paymentClosed ? "rms_checkout_items" : "rms_checkout_payment")).show();
                document.getElementById("rms_checkout_scroll").scrollTop = 0;
            }

            const currentPaymentGrandTotal = () => {
                return parseFloat($("#bill_grand_total").text()) || 0;
            };

            const currentSettlementTotal = () => {
                const serviceCharge = Math.max(0, parseFloat($("#service_charge_amount").val()) || 0);
                return RmsTax.roundValue(currentPaymentGrandTotal() + serviceCharge, 2);
            };

            const recalculatePaymentSummary = () => {
                if (!currentBillMaster) {
                    return;
                }
                const discount = Math.max(0, parseFloat($("#discount_amount").val()) || 0);
                const grandTotal = RmsTax.invoiceTotalAfterDiscount(currentBillMaster, discount, rmsSettings);
                $("#bill_grand_total").text(grandTotal.toFixed(2));
                const servicePercent = parseFloat($("#service_charge_percent").val()) || 0;
                if (servicePercent > 0) {
                    $("#service_charge_amount").val(RmsTax.roundValue(grandTotal * servicePercent / 100, 2).toFixed(2));
                }
                updateReceiptSummary();
            };

            const updateReceiptSummary = () => {
                const cash = Math.max(0, parseFloat($("#receipt_cash_input").val()) || 0);
                const bank = Math.max(0, parseFloat($("#receipt_bank_input").val()) || 0);
                const giftCard = Math.max(0, parseFloat($("#receipt_gift_card_input").val()) || 0);
                const paid = RmsTax.roundValue(cash + bank + giftCard, 2);
                const grandTotal = currentSettlementTotal();
                const due = Math.max(0, grandTotal - paid);
                const change = Math.max(0, paid - grandTotal);

                $("#invoice_total_status").text(moneyText(grandTotal));
                const closedLabel = closedPaymentLabel(currentBillMaster);
                const showChange = change >= 0.005;
                $("#rms_balance_label").text(closedLabel || (showChange ? "Change" : "Balance due"));
                $("#receipt_due_display").text(closedLabel ? "" : moneyText(showChange ? change : due));
                $("#receipt_total_display").text(moneyText(paid));
                $("#rms_payment_entered").prop("hidden", Boolean(closedLabel));
                $("#submit_bill_receipt").prop({hidden: Boolean(closedLabel), disabled: paymentSaving || Boolean(closedLabel) || (paid <= 0 && grandTotal > 0)});
            };

            const setReceiptAmounts = (cash, bank, giftCard = 0) => {
                $("#receipt_cash_input").val(Math.max(0, cash).toFixed(2));
                $("#receipt_bank_input").val(Math.max(0, bank).toFixed(2));
                $("#receipt_gift_card_input").val(Math.max(0, giftCard).toFixed(2));
                updateReceiptSummary();
            };

            const applyPaymentQuickAction = (action) => {
                const grandTotal = currentSettlementTotal();
                const [savedCash, savedBank, savedGiftCard] = recordedPaymentAmounts(currentBillMaster);
                const balance = Math.max(0, grandTotal - savedCash - savedBank - savedGiftCard);
                switch (action) {
                    case "cash_full":
                        setReceiptAmounts(savedCash + balance, savedBank, savedGiftCard);
                        break;
                    case "bank_full":
                        setReceiptAmounts(savedCash, savedBank + balance, savedGiftCard);
                        break;
                    case "gift_full":
                        setReceiptAmounts(savedCash, savedBank, savedGiftCard + balance);
                        break;
                    case "split_equal":
                        const cash = Math.floor((balance / 2) * 100) / 100;
                        setReceiptAmounts(savedCash + cash, savedBank + balance - cash, savedGiftCard);
                        break;
                    case "clear":
                        setReceiptAmounts(savedCash, savedBank, savedGiftCard);
                        break;
                }
            };

            const generateAndPrintBillFromTable = (tableId, button, orderId = 0) => {
                if (dashboardActionBusy)
                    return;
                tableId = parseInt(tableId || 0);
                orderId = parseInt(orderId || 0, 10);
                if (tableId <= 0 && orderId <= 0) {
                    toastr.error("Table is not selected.", "Billing", {
                        closeButton: true,
                        tapToDismiss: false
                    });
                    return;
                }

                const table = tableMaster.find(row => parseInt(row.ID) === tableId);
                if (table && parseInt(table.CURRENT_ORDER_ID || 0) > 0) {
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
                            toastr.error("No unbilled KOT found for this table.", "Billing", {
                                closeButton: true,
                                tapToDismiss: false
                            });
                            return;
                        }

                        if (parseInt(rmsSettings.ALLOW_BILL_WITHOUT_KOT_READY ?? 1) <= 0) {
                            const notReady = orders.filter(order => ["READY", "SERVED"].indexOf((order.KITCHEN_STATUS || "SENT_TO_KITCHEN").toString().toUpperCase()) < 0);
                            if (notReady.length > 0) {
                                setDashboardActionBusy(false);
                                setActionButtonLoading(button, false);
                                toastr.error("Kitchen has not marked all KOTs ready.", "Billing Blocked", {
                                    closeButton: true,
                                    tapToDismiss: false
                                });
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
                            data: {
                                table_id: tableId,
                                order_ids: orderIds
                            },
                            headers: rmsHeaders(),
                            success: (convertResp) => {
                                let convertJson = parseApiResponse(convertResp);
                                let invoiceId = parseInt(convertJson.SUCCESS || 0);
                                if (invoiceId > 0) {
                                    loadTableMaster(true);
                                    toastr.success("Invoice generated.", "Billing", {
                                        closeButton: true,
                                        tapToDismiss: false
                                    });
                                    processPayment(invoiceId);
                                    return;
                                }
                                if ((convertJson.MESSAGE || convertJson.MASSAGE) === "INGREDIENT_STOCK_SHORT") {
                                    showIngredientShortagePopup(convertJson, "Invoice ingredient short");
                                    return;
                                }
                                toastr.error(convertJson.MESSAGE || convertJson.MASSAGE || "Invoice generation failed.", "Billing", {
                                    closeButton: true,
                                    tapToDismiss: false
                                });
                            },
                            error: () => {
                                toastr.error("Invoice generation failed.", "Billing", {
                                    closeButton: true,
                                    tapToDismiss: false
                                });
                            },
                            complete: () => {
                                try {
                                    setActionButtonLoading(button, false);
                                } finally {
                                    setDashboardActionBusy(false);
                                }
                            }
                        });
                    },
                    error: () => {
                        setDashboardActionBusy(false);
                        setActionButtonLoading(button, false);
                        toastr.error("Unable to load table KOTs.", "Billing", {
                            closeButton: true,
                            tapToDismiss: false
                        });
                    },
                    complete: () => {
                        if (!dashboardActionBusy) {
                            setActionButtonLoading(button, false);
                        }
                    }
                });
            };

            const submit_bill_receipt = () => {
                $(document).on("click", "#submit_bill_receipt", () => {
                    if (!currentBillMaster || !currentBillMaster.ID) {
                        toastr.error("No invoice selected!", "Payment", {
                            closeButton: true,
                            tapToDismiss: false
                        });
                        return;
                    }

                    let btn = $("#submit_bill_receipt");
                    if (btn.prop("disabled"))
                        return;

                    const invalidAmount = [...document.querySelectorAll("#bill_payment_tab input[type=number]")].find(input => !input.validity.valid);
                    if (invalidAmount) {
                        bootstrap.Tab.getOrCreateInstance(document.getElementById("rms_checkout_payment")).show();
                        invalidAmount.reportValidity();
                        return;
                    }

                    let cash = parseFloat($("#receipt_cash_input").val()) || 0;
                    let bank = parseFloat($("#receipt_bank_input").val()) || 0;
                    let giftCard = parseFloat($("#receipt_gift_card_input").val()) || 0;
                    let paid = cash + bank + giftCard;

                    if (paid <= 0 && currentSettlementTotal() > 0) {
                        toastr.error("Enter payment amount!", "Payment", {
                            closeButton: true,
                            tapToDismiss: false
                        });
                        return;
                    }

                    paymentSaving = true;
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
                            GIFT_CARD_CODE: $("#gift_card_code_input").val()
                        },
                        headers: rmsHeaders(),
                        success: (resp) => {
                            let json = parseApiResponse(resp);
                            let success = parseInt(json.SUCCESS);
                            if (success > 0) {
                                currentBillMaster = json.RS;
                                loadTableMaster(true);
                                bsHideOffcanvas("view_bill_receipt_sidebar");
                                toastr.success("Payment saved successfully!", "Success", {
                                    closeButton: true,
                                    tapToDismiss: false
                                });
                                if (window.NativePrinter && NativePrinter.getSettings().autoPrint && currentBillMaster && currentBillMaster.ID) {
                                    printBill(currentBillMaster.ID);
                                }
                            } else {
                                const message = json.MESSAGE || json.MASSAGE;
                                const paymentErrors = {
                                    PARTIAL_PAYMENT_NOT_ALLOWED: "Enter the full balance before saving payment.",
                                    PAYMENT_ALREADY_SETTLED: "This invoice has already been paid. Reopen it to see the latest details.",
                                    DISCOUNT_MANAGER_APPROVAL_REQUIRED: "Manager approval is required for this discount."
                                };
                                toastr.error(paymentErrors[message] || message || "Could not save payment.", "Payment", {
                                    closeButton: true,
                                    tapToDismiss: false
                                });
                            }
                        },
                        error: () => {
                            toastr.error("Payment submission failed!", "Payment", {
                                closeButton: true,
                                tapToDismiss: false
                            });
                        },
                        complete: () => {
                            paymentSaving = false;
                            setActionButtonLoading(btn, false);
                            updateReceiptSummary();
                        }
                    });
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
                                    loadTableMaster(true);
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
                    "INVOICE_HAS_REFUND": "This invoice already has a completed refund and cannot be voided.",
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
                    const btn = $("#void_bill_btn");
                    if (btn.prop("disabled")) {
                        return;
                    }
                    Swal.fire({
                        title: "Void this bill?",
                        html: '<div class="text-start">'
                                + '<p class="text-muted mb-2">This will void invoice ' + escapeHtml(currentBillMaster.VCH_NO || currentBillMaster.ID) + ' and reopen linked KOTs for correction.</p>'
                                + '<label class="form-label">Reason <span class="text-danger">*</span></label>'
                                + '<textarea class="form-control mb-2" id="void_bill_reason" rows="3" placeholder="Example: wrong table bill generated"></textarea>'
                                + '<div' + (requiresManagerPin ? '' : ' hidden') + '>'
                                + '<label class="form-label">Manager PIN <span class="text-danger">*</span></label>'
                                + '<input type="password" class="form-control" id="void_manager_pin" autocomplete="off">'
                                + '</div>'
                                + '</div>',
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
                            headers: {...rmsHeaders(), uid: <?= json_encode(Session::getAppUserId()) ?>},
                            success: (resp) => {
                                const json = parseApiResponse(resp);
                                if (parseInt(json.SUCCESS || 0) > 0) {
                                    currentBillMaster = null;
                                    currentBillItems = [];
                                    loadTableMaster(true);
                                    bsHideOffcanvas("view_bill_receipt_sidebar");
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

            const kot_orders_convert_sale = () => {
                $(document).on("click", "#btn_generate_invoice", () => {
                    let btn = $("#btn_generate_invoice");
                    if (btn.prop("disabled"))
                        return;

                    if (unbilled_list.length === 0) {
                        toastr.error("No unbilled orders found!", {
                            closeButton: true,
                            tapToDismiss: false
                        });
                        return;
                    }

                    setActionButtonLoading(btn, true, "Generating...");
                    let data = {};
                    data["table_id"] = $("#table_id").val();

                    let order_ids = {};
                    let selectedIds = selectedKotOrderIds();
                    let selectedItems = selectedKotItemSplits();
                    let ordersToBill = selectedIds.length > 0 ? unbilled_list.filter(item => selectedIds.indexOf(parseInt(item.ID)) >= 0) : unbilled_list;

                    if (parseInt(rmsSettings.ALLOW_BILL_WITHOUT_KOT_READY ?? 1) <= 0) {
                        const notReady = ordersToBill.filter(order => ["READY", "SERVED"].indexOf((order.KITCHEN_STATUS || "SENT_TO_KITCHEN").toString().toUpperCase()) < 0);
                        if (notReady.length > 0) {
                            setActionButtonLoading(btn, false);
                            toastr.error("Kitchen has not marked all selected KOTs ready.", "Billing Blocked", {
                                closeButton: true,
                                tapToDismiss: false
                            });
                            return;
                        }
                    }

                    if (selectedItems.length > 0) {
                        submitItemSplitInvoice(selectedItems, "", btn);
                        return;
                    } else {
                        $.each(ordersToBill, function (index, item) {
                            order_ids[index] = item.ID;
                        });
                        data["order_ids"] = order_ids;
                    }

                    setDashboardActionBusy(true);
                    $.ajax({
                        url: "/api/rms_sale_save/kot_orders_convert_sale",
                        type: "POST",
                        data: data,
                        headers: rmsHeaders(),
                        success: (resp) => {
                            let json = parseApiResponse(resp);
                            let success = parseInt(json.SUCCESS);
                            if (success > 0) {
                                loadTableMaster(true);
                                bsHideOffcanvas("unbilled_order_sidebar");
                                processPayment(success);
                            } else {
                                if ((json.MESSAGE || json.MASSAGE) === "INGREDIENT_STOCK_SHORT") {
                                    showIngredientShortagePopup(json, "Invoice ingredient short");
                                    return;
                                }
                                toastr.error(json.MESSAGE || json.MASSAGE || "Invoice generation failed!", "Failed", {
                                    closeButton: true,
                                    tapToDismiss: false
                                });
                            }
                        },
                        error: () => {
                            toastr.error("Invoice generation failed!", "Failed", {
                                closeButton: true,
                                tapToDismiss: false
                            });
                        },
                        complete: () => {
                            setActionButtonLoading(btn, false);
                            setDashboardActionBusy(false);
                        }
                    });
                });
            };

            const orderNow = (uuid) => {
                window.location.href = "/order/create/" + uuid;
            };

            const markCleaned = (id) => {
                const index = tableMaster.findIndex(row => String(row.ID) === String(id));
                if (index !== -1) {
                    $.ajax({
                        url: "/api/rms_order/table_mark_cleaned",
                        type: "POST",
                        data: {
                            TABLE_UUID: tableMaster[index].UUID || id
                        },
                        headers: rmsHeaders(),
                        success: (resp) => {
                            let json = parseApiResponse(resp);
                            if (parseInt(json.SUCCESS) > 0) {
                                loadTableMaster(true);
                                toastr.success("Table marked clean and ready for guests.", "Floor Management", {
                                    closeButton: true
                                });
                            } else {
                                toastr.error(json.SUB_MESSAGE || json.MESSAGE || json.MASSAGE || "Could not mark the table clean.", "Floor Management", {
                                    closeButton: true
                                });
                            }
                        },
                        error: () => {
                            toastr.error("Could not mark the table clean.", "Floor Management", {closeButton: true});
                        }
                    });
                }
            };

            const releaseReservation = (id) => {
                const index = tableMaster.findIndex(row => String(row.ID) === String(id));
                if (index !== -1) {
                    $.ajax({
                        url: "/api/rms_order/table_release_booking",
                        type: "POST",
                        data: {
                            TABLE_UUID: tableMaster[index].UUID || id
                        },
                        headers: rmsHeaders(),
                        success: (resp) => {
                            let json = parseApiResponse(resp);
                            if (parseInt(json.SUCCESS) > 0) {
                                loadTableMaster(true);
                                toastr.success("Guest seated. Table status updated to Occupied.", "Reservation", {
                                    closeButton: true
                                });
                            }
                        }
                    });
                }
            };

            const defaultReservationDateTime = () => {
                let date = new Date();
                date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
                return date.toISOString().slice(0, 16);
            };

            const bookNow = (uuid, button) => {
                if (dashboardActionBusy) {
                    return;
                }
                Swal.fire({
                    title: "Book table",
                    returnFocus: false,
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
                        setDashboardActionBusy(true);
                        setActionButtonLoading(button, true, "Booking...");

                        $.ajax({
                            url: "/api/rms_order/table_book",
                            type: "POST",
                            data: Object.assign({TABLE_UUID: uuid}, result.value),
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                let success = parseInt(json.SUCCESS);
                                if (success > 0) {
                                    loadTableMaster(true);
                                    toastr.success("Table booked successfully!", "Success", {
                                        closeButton: true,
                                        tapToDismiss: false
                                    });
                                } else {
                                    toastr.error(json.MESSAGE || json.MASSAGE || "Action failed!", "Failed", {
                                        closeButton: true,
                                        tapToDismiss: false
                                    });
                                }
                            },
                            error: () => {
                                toastr.error("Action failed!", "Failed", {
                                    closeButton: true,
                                    tapToDismiss: false
                                });
                            },
                            complete: () => {
                                try {
                                    setActionButtonLoading(button, false);
                                } finally {
                                    setDashboardActionBusy(false);
                                }
                            }
                        });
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
                    toastr.error("Source table not found!", "Change Table", {
                        closeButton: true,
                        tapToDismiss: false
                    });
                    return;
                }
                if (availableTables.length === 0) {
                    toastr.error("No available table found!", "Change Table", {
                        closeButton: true,
                        tapToDismiss: false
                    });
                    return;
                }

                let options = availableTables.map(table => {
                    let section = table.SECTION ? `${table.SECTION} - ` : "";
                    return `<option value="${escapeHtml(table.UUID)}">${escapeHtml(section + table.TABLE_NAME)}</option>`;
                }).join("");

                Swal.fire({
                    title: "Change table",
                    returnFocus: false,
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
                            return false;
                        }
                        return {
                            target: target,
                            reason: $("#change_table_reason").val()
                        };
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        setDashboardActionBusy(true);
                        setActionButtonLoading(button, true, "Changing...");

                        $.ajax({
                            url: "/api/rms_order/table_change",
                            type: "POST",
                            data: {
                                FROM_TABLE_UUID: uuid,
                                TO_TABLE_UUID: result.value.target,
                                REASON: result.value.reason,
                                MANAGER_PIN: ""
                            },
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                let success = parseInt(json.SUCCESS);
                                if (success > 0) {
                                    loadTableMaster(true);
                                    toastr.success("Table changed successfully!", "Success", {
                                        closeButton: true,
                                        tapToDismiss: false
                                    });
                                } else {
                                    toastr.error(json.MESSAGE || json.MASSAGE || "Action failed!", "Failed", {
                                        closeButton: true,
                                        tapToDismiss: false
                                    });
                                }
                            },
                            error: () => {
                                toastr.error("Action failed!", "Failed", {
                                    closeButton: true,
                                    tapToDismiss: false
                                });
                            },
                            complete: () => {
                                try {
                                    setActionButtonLoading(button, false);
                                } finally {
                                    setDashboardActionBusy(false);
                                }
                            }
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
                    toastr.error("Source table not found!", "Merge Table", {
                        closeButton: true,
                        tapToDismiss: false
                    });
                    return;
                }
                if (occupiedTables.length === 0) {
                    toastr.error("No occupied target table found!", "Merge Table", {
                        closeButton: true,
                        tapToDismiss: false
                    });
                    return;
                }

                let options = occupiedTables.map(table => {
                    let section = table.SECTION ? `${table.SECTION} - ` : "";
                    let amount = table.CURRENT_BILLING_AMOUNT ? ` | Rs. ${parseFloat(table.CURRENT_BILLING_AMOUNT).toFixed(2)}` : "";
                    return `<option value="${escapeHtml(table.UUID)}">${escapeHtml(section + table.TABLE_NAME + amount)}</option>`;
                }).join("");

                Swal.fire({
                    title: "Merge table",
                    returnFocus: false,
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
                            return false;
                        }
                        return {
                            target: target,
                            reason: $("#merge_table_reason").val()
                        };
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        setDashboardActionBusy(true);
                        setActionButtonLoading(button, true, "Merging...");

                        $.ajax({
                            url: "/api/rms_order/table_merge",
                            type: "POST",
                            data: {
                                FROM_TABLE_UUID: uuid,
                                TO_TABLE_UUID: result.value.target,
                                REASON: result.value.reason,
                                MANAGER_PIN: ""
                            },
                            headers: rmsHeaders(),
                            success: (resp) => {
                                let json = parseApiResponse(resp);
                                let success = parseInt(json.SUCCESS);
                                if (success > 0) {
                                    loadTableMaster(true);
                                    toastr.success("Tables merged successfully!", "Success", {
                                        closeButton: true,
                                        tapToDismiss: false
                                    });
                                } else {
                                    toastr.error(json.MESSAGE || json.MASSAGE || "Action failed!", "Failed", {
                                        closeButton: true,
                                        tapToDismiss: false
                                    });
                                }
                            },
                            error: () => {
                                toastr.error("Action failed!", "Failed", {
                                    closeButton: true,
                                    tapToDismiss: false
                                });
                            },
                            complete: () => {
                                try {
                                    setActionButtonLoading(button, false);
                                } finally {
                                    setDashboardActionBusy(false);
                                }
                            }
                        });
                    }
                });
            };

            const normalizeTableStatus = (status) => {
                const value = String(status || "").trim().toUpperCase();
                const aliases = {CHECK_PRESENTED: "BILL_PRESENTED", NEEDS_CLEANING: "CLEANING"};
                return aliases[value] || value;
            };

            const escapeHtml = (str) => {
                return $('<div>').text(str || "").html();
            };

            // Table cards use inline handlers; expose booking actions to that browser scope.
            window.bookNow = bookNow;
            window.releaseReservation = releaseReservation;
</script>
</body>
</html>
