<?php
$voucher_setup = isset($data["voucher_setup"]) && is_array($data["voucher_setup"]) ? $data["voucher_setup"] : [];
$master = isset($data["master"]) ? $data["master"] : null;
$selectedMenu = isset($data["selectedMenu"]) && is_array($data["selectedMenu"]) ? $data["selectedMenu"] : [];
$itemMaster = isset($data["products"]) ? $data["products"] : (isset($data["itemMaster"]) ? $data["itemMaster"] : array());
$itemMaster = is_array($itemMaster) ? array_values($itemMaster) : [];
$table = isset($data["table"]) ? $data["table"] : array();
$tables = isset($data["tables"]) && is_array($data["tables"]) ? $data["tables"] : [];
$users = isset($data["users"]) && is_array($data["users"]) ? $data["users"] : [];
$activeTableWaiterId = isset($data["activeTableWaiterId"]) ? intval($data["activeTableWaiterId"]) : 0;
$initialGuestCount = 1;
if ($master && isset($master["GUEST_COUNT"]) && intval($master["GUEST_COUNT"]) > 0) {
    $initialGuestCount = intval($master["GUEST_COUNT"]);
} elseif (isset($table["CURRENT_GUEST_COUNT"]) && intval($table["CURRENT_GUEST_COUNT"]) > 0) {
    $initialGuestCount = intval($table["CURRENT_GUEST_COUNT"]);
}

if ($master === null || empty($master)) {
    $defaultPartyLedgerId = !empty($voucher_setup["PARTY_LEDGER_ID"]) ? intval($voucher_setup["PARTY_LEDGER_ID"]) : (!empty($voucher_setup["CASH_LEDGER_ID"]) ? intval($voucher_setup["CASH_LEDGER_ID"]) : 1);
    $defaultLedgerName = isset($voucher_setup["PARTY_LEDGER_NAME"]) && trim($voucher_setup["PARTY_LEDGER_NAME"]) !== "" ? $voucher_setup["PARTY_LEDGER_NAME"] : "CASH";

    $master = [
        "ID" => 0,
        "UUID" => "",
        "VCH_GROUP" => voucherGroup::KOT,
        "VOUCHER_GROUP" => voucherGroup::KOT,
        "VCH_TYPE" => "KOT",
        "CATEGORY" => "KOT",
        "TAX_NAME" => !empty($voucher_setup["GST_LEDGER_ID"]) ? "GST" : (!empty($voucher_setup["VAT_LEDGER_ID"]) ? "VAT" : "N/A"),
        "LEDGER_ID" => $defaultPartyLedgerId,
        "LEDGER_NAME" => $defaultLedgerName,
        "PARTY_LEDGER_ID" => isset($voucher_setup["PARTY_LEDGER_ID"]) ? intval($voucher_setup["PARTY_LEDGER_ID"]) : 0,
        "PARTY_LEDGER_UUID" => isset($voucher_setup["PARTY_LEDGER_UUID"]) ? $voucher_setup["PARTY_LEDGER_UUID"] : "",
        "TABLE_ID" => isset($table["ID"]) ? intval($table["ID"]) : 0,
        "WAITER_ID" => $activeTableWaiterId,
        "PREFIX" => !empty($voucher_setup["VOUCHER_PREFIX"]) ? trim($voucher_setup["VOUCHER_PREFIX"]) : "BILL",
        "VCH_NO" => "",
        "PRINT_NAME" => !empty($voucher_setup["PRINT_NAME"]) ? trim($voucher_setup["PRINT_NAME"]) : "CASH MEMO",
        "DEFAULT_LOCATION" => isset($voucher_setup["DEFAULT_LOCATION"]) ? intval($voucher_setup["DEFAULT_LOCATION"]) : 1,
        "GODOWN_ID" => isset($voucher_setup["DEFAULT_LOCATION"]) ? intval($voucher_setup["DEFAULT_LOCATION"]) : 1,
        "LONGDATE" => time(),
        "AC_LEDGER_ID" => isset($voucher_setup["AC_LEDGER_ID"]) ? intval($voucher_setup["AC_LEDGER_ID"]) : 0,
        "AC_LEDGER" => isset($voucher_setup["AC_LEDGER_ID"]) ? intval($voucher_setup["AC_LEDGER_ID"]) : 0,
        "CASH_LEDGER_ID" => isset($voucher_setup["CASH_LEDGER_ID"]) ? intval($voucher_setup["CASH_LEDGER_ID"]) : 0,
        "BANK_LEDGER_ID" => isset($voucher_setup["BANK_LEDGER_ID"]) ? intval($voucher_setup["BANK_LEDGER_ID"]) : 0,
        "VAT_LEDGER_ID" => isset($voucher_setup["VAT_LEDGER_ID"]) ? intval($voucher_setup["VAT_LEDGER_ID"]) : 0,
        "GST_LEDGER_ID" => isset($voucher_setup["GST_LEDGER_ID"]) ? intval($voucher_setup["GST_LEDGER_ID"]) : 0,
        "TAX_LEDGER" => !empty($voucher_setup["GST_LEDGER_ID"]) ? intval($voucher_setup["GST_LEDGER_ID"]) : (isset($voucher_setup["VAT_LEDGER_ID"]) ? intval($voucher_setup["VAT_LEDGER_ID"]) : 0),
        "CESS_LEDGER_ID" => isset($voucher_setup["CESS_LEDGER_ID"]) ? intval($voucher_setup["CESS_LEDGER_ID"]) : 0,
        "EXTRA_CHARGE_LEDGER_ID" => isset($voucher_setup["EXTRA_CHARGE_LEDGER_ID"]) ? intval($voucher_setup["EXTRA_CHARGE_LEDGER_ID"]) : 0,
        "EXTRA_CHARGE_LEDGER" => isset($voucher_setup["EXTRA_CHARGE_LEDGER_ID"]) ? intval($voucher_setup["EXTRA_CHARGE_LEDGER_ID"]) : 0,
        "DELIVERY_LEDGER_ID" => isset($voucher_setup["DELIVERY_LEDGER_ID"]) ? intval($voucher_setup["DELIVERY_LEDGER_ID"]) : 0,
        "ADJUSTMENT_LEDGER_ID" => isset($voucher_setup["ADJUSTMENT_LEDGER_ID"]) ? intval($voucher_setup["ADJUSTMENT_LEDGER_ID"]) : 0,
        "ADJUSTMENT_LEDGER" => isset($voucher_setup["ADJUSTMENT_LEDGER_ID"]) ? intval($voucher_setup["ADJUSTMENT_LEDGER_ID"]) : 0,
        "ROUND_OFF_LEDGER_ID" => isset($voucher_setup["ROUND_OFF_LEDGER_ID"]) ? intval($voucher_setup["ROUND_OFF_LEDGER_ID"]) : 0,
        "ROUND_OFF_LEDGER" => isset($voucher_setup["ROUND_OFF_LEDGER_ID"]) ? intval($voucher_setup["ROUND_OFF_LEDGER_ID"]) : 0,
        "DISCOUNT_LEDGER_ID" => isset($voucher_setup["DISCOUNT_LEDGER_ID"]) ? intval($voucher_setup["DISCOUNT_LEDGER_ID"]) : 0,
        "DISCOUNT_LEDGER" => isset($voucher_setup["DISCOUNT_LEDGER_ID"]) ? intval($voucher_setup["DISCOUNT_LEDGER_ID"]) : 0,
        "TDS_LEDGER_ID" => isset($voucher_setup["TDS_LEDGER_ID"]) ? intval($voucher_setup["TDS_LEDGER_ID"]) : 0,
        "PRICING_SCHEME_ID" => isset($voucher_setup["PRICING_SCHEME_ID"]) ? intval($voucher_setup["PRICING_SCHEME_ID"]) : 0,
        "PRICING_SCHEME_CODE" => isset($voucher_setup["PRICING_SCHEME_CODE"]) ? $voucher_setup["PRICING_SCHEME_CODE"] : "",
        "DELIVERY_MODE" => "DINE_IN",
        "BUYER_NAME" => "",
        "BUYER_PHONE_NO" => "",
        "DELIVERY_ADDRESS" => "",
        "DELIVERY_NOTE" => "",
        "EXTRA_CHARGE" => 0,
        "ORDER_SOURCE" => "Direct",
        "ORDER_REFF" => "",
        "ONLINE_PAYMENT_STATUS" => "UNPAID",
        "ONLINE_PAYMENT_MODE" => "",
        "ONLINE_PAYMENT_REFERENCE" => "",
        "GUEST_COUNT" => $initialGuestCount,
        "NOTES" => "",
        "RMS_MENU_ID" => intval(isset($selectedMenu["ID"]) ? $selectedMenu["ID"] : 0),
        "RMS_MENU_NAME" => isset($selectedMenu["NAME"]) ? $selectedMenu["NAME"] : ""
    ];
} else if (is_array($master)) {
    $master["VCH_GROUP"] = voucherGroup::KOT;
    $master["VOUCHER_GROUP"] = voucherGroup::KOT;
    $master["VCH_TYPE"] = "KOT";
    $master["CATEGORY"] = "KOT";
    if (!isset($master["RMS_MENU_ID"]) && $selectedMenu) {
        $master["RMS_MENU_ID"] = intval($selectedMenu["ID"]);
        $master["RMS_MENU_NAME"] = isset($selectedMenu["NAME"]) ? $selectedMenu["NAME"] : "";
    }
}

$selectedWaiterId = $master && isset($master["WAITER_ID"]) && intval($master["WAITER_ID"]) > 0 ? intval($master["WAITER_ID"]) : $activeTableWaiterId;

require view_path . "/global/head_mobile.php";
?>

<link rel="stylesheet" href="/assets/css/rms-module.css">
<style>
    * {
        box-sizing: border-box;
    }

    /* Page level font smoothing and background configuration */
    body {
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        background: #f5f7fa;
    }

    .pos-shell {
        min-height: 100vh;
        background: #f5f7fa;
    }

    .pos-shell .content {
        padding: 0;
    }

    .rms-order-workspace {
        display: grid;
        gap: 14px;
        padding: 14px;
    }

    .header-customer-info-wrapper {
        background: #ffffff;
        border-radius: 12px;
        margin: 12px 14px 0;
        padding: 10px 12px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        border: 1px solid #e2e8f0;
    }

    .header-customer-info-wrapper .form-label {
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
        text-transform: uppercase;
    }

    .header-customer-info-wrapper .form-select,
    .header-customer-info-wrapper .form-control {
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        color: #0f172a;
        font-weight: 600;
        font-size: 13.5px;
        min-height: 44px;
        transition: all 0.2s ease;
    }

    .header-customer-info-wrapper .form-select:focus,
    .header-customer-info-wrapper .form-control:focus {
        background-color: #ffffff;
        border-color: #2D0160;
        box-shadow: 0 0 0 0.2rem rgba(45, 1, 96, 0.12);
    }

    .header-customer-info-wrapper .is-invalid {
        border-color: #dc3545;
    }

    /* Modern Segmented Service Mode Switcher */
    .order-mode-toggle {
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-radius: 8px !important;
        padding: 3px;
        display: flex;
        gap: 3px;
    }

    .order-mode-toggle .btn-check+.btn {
        flex: 1;
        font-weight: 600;
        font-size: 12.5px;
        height: auto;
        min-height: 44px;
        padding: 5px 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }

    /* Summary & Edit Drawer Toggle Box */
    .header-customer-info-wrapper .metadata-summary-box {
        background-color: #f8fafc;
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        min-height: 52px;
        min-width: 0;
    }

    /* Typography rules for header section */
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

    /* Header search bar element sizing */
    .search-pos {
        width: 280px;
    }

    .search-pos .form-control {
        padding-left: 36px;
        border-radius: 6px;
        border-color: #d1d5db;
        font-size: 13px;
    }

    .search-pos .input-icon-addon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #9ca3af;
        z-index: 4;
    }

    /* Status sync indicators */
    .offline-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        background: #f3f4f6;
        color: #4b5563;
        border: 1px solid #e5e7eb;
    }

    .offline-badge.is-synced {
        background: rgba(16, 141, 111, 0.1);
        color: #108d6f;
        border-color: rgba(16, 141, 111, 0.3);
    }

    .offline-badge.is-offline {
        background: rgba(220, 53, 69, 0.1);
        color: #dc3545;
        border-color: rgba(220, 53, 69, 0.3);
    }

    /* Category navigation bar with momentum scrolling for touch devices */
    .tabs_wrapper ul.tabs {
        display: flex;
        gap: 8px;
        list-style: none;
        padding: 0 0 8px 0;
        margin: 0 0 16px 0;
        overflow-x: auto;
        border-bottom: 2px solid #e9ecef;
        -webkit-overflow-scrolling: touch;
    }

    .tabs_wrapper ul.tabs li {
        flex: 0 0 auto;
    }

    .tabs_wrapper ul.tabs li a {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        text-decoration: none;
        color: #4b5563;
        font-weight: 600;
        font-size: 13px;
        transition: all 0.2s;
    }

    .tabs_wrapper ul.tabs li a img {
        width: 20px;
        height: 20px;
        object-fit: contain;
    }

    .tabs_wrapper ul.tabs li.active a,
    .tabs_wrapper ul.tabs li:hover a {
        background: #2D0160;
        color: #fff;
        border-color: #2D0160;
    }

    .rms-catalog-tools {
        min-width: 0;
        padding: 8px;
    }

    .rms-catalog-tools .input-group {
        min-width: 0;
    }

    #category_status_btn {
        max-width: 160px;
        padding-inline: 10px;
        background: #2D0160;
        color: #fff;
    }

    #category_status_btn .badge {
        background: rgba(255, 255, 255, .17);
    }

    .rms-category-picker .modal-dialog {
        --bs-modal-width: 440px;
    }

    .rms-category-picker .modal-header {
        flex-wrap: wrap;
        gap: 8px;
    }

    .rms-category-picker .modal-title {
        color: #1f2937;
        font-size: 18px;
        font-weight: 700;
    }

    .rms-category-picker .rms-category-close {
        width: 44px;
        padding: 0;
    }

    .rms-category-picker .form-control {
        font-size: 16px;
        min-height: 44px;
    }

    .rms-category-picker .modal-body {
        overscroll-behavior: contain;
    }

    .rms-category-list {
        display: grid;
        gap: 6px;
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .rms-category-option {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr) auto;
        align-items: center;
        gap: 12px;
        width: 100%;
        min-height: 46px;
        padding: 8px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #fff;
        color: #1f2937;
        text-align: start;
        font-size: 14px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .rms-category-icon {
        display: inline-grid;
        place-items: center;
        width: 28px;
        height: 28px;
        border-radius: 6px;
        background: #f3edf9;
        color: #643d8a;
        font-size: 16px;
        line-height: 1;
    }

    .rms-category-option[aria-pressed="true"] {
        border-color: #2D0160;
        background: #f3e8ff;
        color: #2D0160;
    }

    .rms-category-option .badge {
        background: #f1f5f9;
        color: #334155;
        font-variant-numeric: tabular-nums;
    }

    .rms-category-option[aria-pressed="true"] .badge {
        background: #2D0160;
        color: #fff;
    }

    .rms-category-option:focus-visible {
        outline: 2px solid #2D0160;
        outline-offset: -2px;
    }

    #product_search {
        min-height: 44px;
    }

    #product_search::placeholder,
    #rms_category_search::placeholder {
        color: #64748b;
    }

    #reset_filters_btn {
        min-width: 44px;
        border: 1px solid #cbd5e1;
    }

    .rms-catalog-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .rms-catalog-empty {
        grid-column: 1 / -1;
        text-align: center;
        padding: 24px 12px;
        background: #fff;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
    }

    /* Product catalog grid cards */
    .product-info.card {
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        cursor: pointer;
        background: #fff;
        height: 100%;
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin: 0;
        padding: 8px;
    }

    .product-info.card:focus-within,
    .product-info.card.has-quantity {
        border-color: #2D0160;
    }

    .product-info.card.item-unavailable {
        opacity: 0.6;
        cursor: not-allowed;
        background: #f8f9fa;
    }

    .rms-product-overview {
        display: flex;
        align-items: flex-start;
        gap: 8px;
    }

    .rms-product-overview img {
        width: 48px;
        height: 48px;
        flex-shrink: 0;
        border-radius: 6px;
        object-fit: cover;
    }

    .rms-product-overview > div {
        min-width: 0;
    }

    .rms-product-category {
        color: #475569;
        font-size: 10px;
        text-transform: uppercase;
        font-weight: 600;
        display: block;
        overflow-wrap: anywhere;
    }

    .rms-product-name {
        display: block;
        width: 100%;
        border: 0;
        padding: 0;
        background: transparent;
        color: #1f2937;
        text-align: start;
        font-size: 14px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .rms-product-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 4px;
        margin-top: auto;
    }

    .rms-qty-control {
        display: inline-flex;
        align-items: center;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        color: #374151;
        font-size: 13px;
        font-weight: 700;
    }

    .rms-qty-control button,
    .rms-line-action {
        display: inline-grid;
        place-items: center;
        width: 44px;
        height: 44px;
        border: 0;
        border-radius: 7px;
        background: #f1f5f9;
        color: #2D0160;
    }

    .rms-qty-control button:disabled {
        color: #64748b;
        opacity: .55;
    }

    .rms-qty-control button:focus-visible,
    .rms-line-action:focus-visible {
        outline: 2px solid #2D0160;
        outline-offset: -2px;
    }

    .rms-qty-control output {
        min-width: 24px;
        padding-inline: 2px;
        text-align: center;
    }

    .rms-cart-panel {
        --bs-offcanvas-height: min(92dvh, 720px);
        --bs-offcanvas-bg: #fff;
    }

    .rms-order-cart {
        display: flex;
        flex-direction: column;
        min-height: 0;
        height: 100%;
        background: #fff;
    }

    .rms-cart-heading {
        padding: 8px 12px;
        border-bottom: 1px solid #e2e8f0;
    }

    .rms-cart-heading h2 {
        font-size: 16px;
        font-weight: 700;
        margin: 0;
        color: #1f2937;
    }

    .rms-cart-scroll {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
    }

    .rms-cart-section {
        padding: 10px 12px;
        border-bottom: 1px solid #e2e8f0;
    }

    .rms-cart-details {
        border-bottom: 1px solid #e2e8f0;
    }

    .rms-cart-details summary {
        min-height: 44px;
        padding: 11px 12px;
        color: #2D0160;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
    }

    .rms-cart-details .form-select {
        min-height: 44px;
    }

    /* The shared script adds this class to table parents after the page loads. */
    .rms-order-cart .table-responsive {
        display: block;
    }

    .order-context-fields {
        display: none;
        background: #f8f9fa;
        padding: 6px;
        border-radius: 6px;
        margin-top: 6px;
        border: 1px solid #e5e7eb;
    }

    .order-context-fields.is-open {
        display: block;
    }

    /* Cart table structure */
    #product_table {
        margin: 0;
    }

    #product_table th {
        font-size: 11px;
        text-transform: uppercase;
        color: #6c757d;
        padding: 6px 4px;
        border-bottom: 1px solid #e5e7eb;
    }

    #product_table td {
        padding: 5px 4px;
        vertical-align: middle;
        border-bottom: 1px solid #f3f4f6;
    }

    .rms-cart-item-name {
        overflow-wrap: anywhere;
    }

    .modifier-note {
        color: #d97706;
        font-style: italic;
    }

    .rms-cart-footer {
        flex: 0 0 auto;
        background: #f8f9fa;
        border-top: 1px solid #e2e8f0;
        padding: 8px 12px max(12px, env(safe-area-inset-bottom));
    }

    .rms-cart-footer table td {
        padding: 3px 0;
        font-size: 13px;
    }

    .rms-cart-footer .btn {
        min-width: 0;
        min-height: 44px;
        height: auto;
        line-height: 1.2;
        font-size: 13px;
    }

    .btn-teal {
        background-color: #108d6f;
        border-color: #108d6f;
        color: #fff;
        font-weight: 600;
    }

    .btn-teal:hover {
        background-color: #0d735a;
        color: #fff;
    }

    .btn-cyan {
        background-color: #0dcaf0;
        border-color: #0dcaf0;
        color: #000;
        font-weight: 600;
    }

    .btn-cyan:hover {
        background-color: #31d2f2;
        color: #000;
    }

    .floating-cart-bar {
        position: fixed;
        bottom: max(12px, env(safe-area-inset-bottom));
        left: 50%;
        transform: translateX(-50%);
        width: calc(100% - 32px);
        max-width: 450px;
        background-color: #2D0160;
        color: #ffffff;
        border-radius: 16px;
        border: 0;
        padding: 10px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 8px 24px rgba(45, 1, 96, 0.4);
        z-index: 1040;
        cursor: pointer;
    }

    .fc-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .fc-text {
        font-weight: 600;
        font-size: 15px;
        letter-spacing: 0.3px;
    }

    .fc-right {
        font-weight: 600;
        font-size: 16px;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .floating-cart-bar[hidden] {
        display: none;
    }

    @media (max-width: 767.98px) {
        .rms-catalog-tools {
            position: sticky;
            top: 65px;
            z-index: 3;
        }

        #category_status_btn {
            max-width: 124px;
        }

        .rms-order-workspace:has(.floating-cart-bar:not([hidden])) {
            padding-bottom: 96px;
        }
    }

    @media (max-width: 374.98px) {
        .rms-catalog-tools {
            flex-wrap: wrap;
        }

        .rms-catalog-tools .input-group {
            flex-basis: 100%;
        }
    }

    @media (min-width: 768px) {
        .pos-shell > .content {
            display: flex;
            flex-direction: column;
            height: calc(100dvh - 65px);
        }

        .rms-order-workspace {
            grid-template-columns: minmax(0, 1fr) minmax(318px, 37%);
            flex: 1;
            min-height: 220px;
        }

        .rms-catalog {
            display: flex;
            flex-direction: column;
            min-height: 0;
            min-width: 0;
        }

        .rms-catalog-tools {
            flex: 0 0 auto;
        }

        .rms-catalog-grid {
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 166px), 1fr));
            align-content: start;
            overflow-y: auto;
            overscroll-behavior: contain;
        }

        .rms-cart-panel {
            min-height: 0;
        }

        .rms-order-cart {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
        }
    }
</style>

<!-- Main Page Outer Wrapper -->
<div class="page-wrapper pos-shell">
    <div class="content">
        <!-- Top Header Terminal Inputs -->
        <div class="pos-header">
            <div class="header-customer-info-wrapper">
                <div class="row g-2">
                    <!-- Table & Waiter Selection Controls -->
                    <div class="col-md-4 col-sm-6">
                        <div class="row g-1">
                            <div class="col-6">
                                <label class="form-label text-uppercase fw-bold mb-1" for="header_table_id">Table</label>
                                <select class="form-select form-select-sm shadow-none" id="header_table_id">
                                    <option value="">Select Table</option>
                                    <?php foreach ($tables as $t) { ?>
                                        <?php $isSelected = ($master && !empty($master["ID"])) ? intval($master["TABLE_ID"]) === intval($t["ID"]) : intval($t["ID"]) === intval(isset($table["ID"]) ? $table["ID"] : 0); ?>
                                        <option value="<?= $t["ID"] ?>" <?= $isSelected ? 'selected' : '' ?>><?= $t["TABLE_NAME"] ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label text-uppercase fw-bold mb-1" for="header_waiter_id">Waiter <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm shadow-none" id="header_waiter_id">
                                    <option value="0">Select Waiter</option>
                                    <?php foreach ($users as $user) { ?>
                                        <option value="<?= $user["ID"] ?>" <?= intval($selectedWaiterId) === intval($user["ID"]) ? 'selected' : '' ?>><?= $user["NAME"] ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Service Mode Switcher -->
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label text-uppercase fw-bold mb-1">Service Mode</label>
                        <?php $deliveryMode = $master && isset($master["DELIVERY_MODE"]) && trim($master["DELIVERY_MODE"]) !== "" ? $master["DELIVERY_MODE"] : "DINE_IN"; ?>
                        <div class="btn-group w-100 order-mode-toggle" role="group" aria-label="Service mode">
                            <input type="radio" class="btn-check" name="header_delivery_mode" id="header_mode_dine_in" value="DINE_IN" <?= $deliveryMode === "DINE_IN" ? "checked" : "" ?>>
                            <label class="btn btn-outline-primary rms-outline-button" for="header_mode_dine_in"><i class="ti ti-tools-kitchen-2 me-1"></i>Dine-In</label>

                            <input type="radio" class="btn-check" name="header_delivery_mode" id="header_mode_takeaway" value="TAKEAWAY" <?= $deliveryMode === "TAKEAWAY" ? "checked" : "" ?>>
                            <label class="btn btn-outline-primary rms-outline-button" for="header_mode_takeaway"><i class="ti ti-shopping-bag me-1"></i>Takeaway</label>

                            <input type="radio" class="btn-check" name="header_delivery_mode" id="header_mode_delivery" value="DELIVERY" <?= $deliveryMode === "DELIVERY" ? "checked" : "" ?>>
                            <label class="btn btn-outline-primary rms-outline-button" for="header_mode_delivery"><i class="ti ti-truck-delivery me-1"></i>Delivery</label>
                        </div>
                    </div>

                    <!-- Compact Metadata Summary Trigger -->
                    <div class="col-md-4 col-12 d-flex align-items-end mt-2 mt-md-0">
                        <div class="metadata-summary-box d-flex align-items-center justify-content-between gap-2 px-2 w-100">
                            <div class="small text-truncate" style="line-height: 1.1;">
                                <span class="fw-bold fs-11 text-dark" id="header_order_context_summary_title">Dine-In</span>
                                <span class="text-muted fs-11 ms-1" id="header_order_context_summary_detail">| 1 Cover</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary flex-shrink-0" id="header_edit_order_context_btn" aria-controls="header_order_context_fields" aria-expanded="false">Edit details</button>
                        </div>
                    </div>
                </div>

                <!-- Expanded Collapsible Drawer Panel -->
                <div class="order-context-fields mt-2" id="header_order_context_fields">
                    <div class="row g-2">
                        <div class="col-sm-6 mb-1 dine-in-only">
                            <label class="form-label fs-12 mb-1" for="header_guest_count">Covers (Guests) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-sm" id="header_guest_count" min="1" value="1">
                        </div>
                        <div class="col-sm-6 mb-1">
                            <label class="form-label fs-12 mb-1" for="header_buyer_name">Customer Name</label>
                            <input type="text" class="form-control form-control-sm" id="header_buyer_name" placeholder="Optional">
                        </div>
                        <div class="col-sm-6 mb-1">
                            <label class="form-label fs-12 mb-1" for="header_buyer_phone_no">Phone Number <span class="delivery-required text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="header_buyer_phone_no" placeholder="Required for delivery">
                        </div>
                        <div class="col-sm-6 mb-1 delivery-only" style="display:none;">
                            <label class="form-label fs-12 mb-1" for="header_delivery_address">Delivery Address <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-sm" id="header_delivery_address" rows="1" placeholder="Full delivery address"></textarea>
                        </div>
                        <div class="col-sm-6 mb-1">
                            <label class="form-label fs-12 mb-1" for="header_delivery_note">Kitchen / Order Notes</label>
                            <textarea class="form-control form-control-sm" id="header_delivery_note" rows="1" placeholder="Special instructions..."></textarea>
                        </div>
                        <div class="col-sm-6 mb-1 online-charge" style="display:none;">
                            <label class="form-label fs-12 mb-1" for="header_extra_charge">Packing / Delivery Charge</label>
                            <input type="number" class="form-control form-control-sm" id="header_extra_charge" min="0" step="0.01" value="0.00">
                        </div>
                        <div class="col-12 mb-1 online-meta" style="display:none;">
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label fs-12 mb-1" for="header_order_source">Source</label>
                                    <select class="form-select form-select-sm" id="header_order_source">
                                        <option value="Direct" selected>Direct</option>
                                        <option value="Zomato">Zomato</option>
                                        <option value="Swiggy">Swiggy</option>
                                        <option value="Phone">Phone</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fs-12 mb-1" for="header_order_reff">External Ref #</label>
                                    <input type="text" class="form-control form-control-sm" id="header_order_reff" placeholder="App ID">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-2">
                        <button type="button" class="btn btn-sm btn-dark" id="header_done_order_context_btn"><i class="ti ti-check me-1"></i>Apply</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="rms-order-workspace">
            <section class="rms-catalog" aria-label="Menu items">
                <div class="rms-catalog-tools d-flex align-items-center gap-2 mb-2 bg-white rounded border" role="search" aria-label="Menu filters">
                    <div class="input-group input-group-sm flex-grow-1">
                        <span class="input-group-text bg-light border-end-0"><i class="ti ti-search" aria-hidden="true"></i></span>
                        <input type="search" class="form-control border-start-0" id="product_search" placeholder="Search menu" aria-label="Search menu" autocomplete="off">
                    </div>
                    <button class="btn btn-sm flex-shrink-0 gap-2" type="button" id="category_status_btn" data-bs-toggle="modal" data-bs-target="#rms_category_picker" aria-haspopup="dialog" aria-controls="rms_category_picker">
                        <span class="visually-hidden">Menu categories. Selected </span>
                        <span class="text-truncate" id="category_status_label">All Items</span>
                        <span class="badge d-none d-md-inline-block" id="category_status_count">0</span>
                        <i class="ti ti-chevron-down" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary flex-shrink-0" id="reset_filters_btn" title="Reset filters" aria-label="Reset filters"><i class="ti ti-filter-off" aria-hidden="true"></i></button>
                </div>

                <div class="rms-catalog-grid" id="product_grid_container">
                    <div class="rms-catalog-empty" id="catalog_empty">No menu items available</div>
                </div>
            </section>

            <div class="offcanvas-md offcanvas-bottom rms-cart-panel" id="cart_pane_container" tabindex="-1" aria-labelledby="cart_heading">
                <section class="rms-order-cart" aria-labelledby="cart_heading">
                    <div class="rms-cart-heading d-flex align-items-center justify-content-between gap-2">
                        <h2 id="cart_heading">Order Cart</h2>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-dark fs-11" id="voucher_no">New</span>
                            <button type="button" class="btn btn-light d-md-none" data-bs-dismiss="offcanvas" data-bs-target="#cart_pane_container" aria-label="Close cart">
                                <i class="ti ti-x fs-18" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="rms-cart-scroll">
                        <details class="rms-cart-details d-md-none">
                            <summary>Order details</summary>
                            <div class="px-3 pb-3">
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label class="form-label fs-11 text-muted text-uppercase fw-bold mb-1" for="table_id">Table</label>
                                        <select class="form-select form-select-sm" id="table_id">
                                            <option value="">Select Table</option>
                                            <?php foreach ($tables as $t) { ?>
                                                <?php $isSelected = ($master && !empty($master["ID"])) ? intval($master["TABLE_ID"]) === intval($t["ID"]) : intval($t["ID"]) === intval(isset($table["ID"]) ? $table["ID"] : 0); ?>
                                                <option value="<?= $t["ID"] ?>" <?= $isSelected ? 'selected' : '' ?>><?= $t["TABLE_NAME"] ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fs-11 text-muted text-uppercase fw-bold mb-1" for="waiter_id">Waiter <span class="text-danger">*</span></label>
                                        <select class="form-select form-select-sm" id="waiter_id">
                                            <option value="0">Select Waiter</option>
                                            <?php foreach ($users as $user) { ?>
                                                <option value="<?= $user["ID"] ?>" <?= intval($selectedWaiterId) === intval($user["ID"]) ? 'selected' : '' ?>><?= $user["NAME"] ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>

                                <label class="form-label fs-11 text-muted text-uppercase fw-bold mb-1">Service Mode</label>
                                <div class="btn-group w-100 order-mode-toggle mb-2" role="group" aria-label="Service mode">
                                    <input type="radio" class="btn-check" name="delivery_mode" id="mode_dine_in" value="DINE_IN" <?= $deliveryMode === "DINE_IN" ? "checked" : "" ?>>
                                    <label class="btn btn-outline-primary rms-outline-button" for="mode_dine_in"><i class="ti ti-tools-kitchen-2 me-1"></i>Dine-In</label>

                                    <input type="radio" class="btn-check" name="delivery_mode" id="mode_takeaway" value="TAKEAWAY" <?= $deliveryMode === "TAKEAWAY" ? "checked" : "" ?>>
                                    <label class="btn btn-outline-primary rms-outline-button" for="mode_takeaway"><i class="ti ti-shopping-bag me-1"></i>Takeaway</label>

                                    <input type="radio" class="btn-check" name="delivery_mode" id="mode_delivery" value="DELIVERY" <?= $deliveryMode === "DELIVERY" ? "checked" : "" ?>>
                                    <label class="btn btn-outline-primary rms-outline-button" for="mode_delivery"><i class="ti ti-truck-delivery me-1"></i>Delivery</label>
                                </div>

                                <div class="d-flex align-items-center justify-content-between bg-light p-2 rounded border">
                                    <div class="small">
                                        <div class="fw-bold" id="order_context_summary_title">Dine-In</div>
                                        <div class="text-muted fs-11" id="order_context_summary_detail">1 Cover</div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="edit_order_context_btn" aria-controls="order_context_fields" aria-expanded="false">Edit details</button>
                                </div>

                                <!-- Collapsible Context Fields Panel -->
                                <div class="order-context-fields" id="order_context_fields">
                                    <div class="mb-2 dine-in-only">
                                        <label class="form-label fs-12 mb-1" for="guest_count">Covers (Guests) <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control form-control-sm" id="guest_count" min="1" value="1">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label fs-12 mb-1" for="buyer_name">Customer Name</label>
                                        <input type="text" class="form-control form-control-sm" id="buyer_name" placeholder="Optional">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label fs-12 mb-1" for="buyer_phone_no">Phone Number <span class="delivery-required text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" id="buyer_phone_no" placeholder="Required for delivery">
                                    </div>
                                    <div class="mb-2 delivery-only" style="display:none;">
                                        <label class="form-label fs-12 mb-1" for="delivery_address">Delivery Address <span class="text-danger">*</span></label>
                                        <textarea class="form-control form-control-sm" id="delivery_address" rows="2" placeholder="Full delivery address"></textarea>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label fs-12 mb-1" for="delivery_note">Kitchen / Order Notes</label>
                                        <textarea class="form-control form-control-sm" id="delivery_note" rows="1" placeholder="Special instructions..."></textarea>
                                    </div>
                                    <div class="mb-2 online-charge" style="display:none;">
                                        <label class="form-label fs-12 mb-1" for="extra_charge">Packing / Delivery Charge</label>
                                        <input type="number" class="form-control form-control-sm" id="extra_charge" min="0" step="0.01" value="0.00">
                                    </div>
                                    <div class="row g-2 online-meta" style="display:none;">
                                        <div class="col-6">
                                            <label class="form-label fs-12 mb-1" for="order_source">Source</label>
                                            <select class="form-select form-select-sm" id="order_source">
                                                <option value="Direct" selected>Direct</option>
                                                <option value="Zomato">Zomato</option>
                                                <option value="Swiggy">Swiggy</option>
                                                <option value="Phone">Phone</option>
                                            </select>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label fs-12 mb-1" for="order_reff">External Ref #</label>
                                            <input type="text" class="form-control form-control-sm" id="order_reff" placeholder="App ID">
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end mt-2">
                                        <button type="button" class="btn btn-sm btn-dark" id="done_order_context_btn"><i class="ti ti-check me-1"></i>Apply</button>
                                    </div>
                                </div>
                            </div>
                        </details>

                        <!-- Cart Items List Container -->
                        <div class="rms-cart-section">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <span class="fw-bold fs-13">Selected Items (<span class="text-teal" id="item_count">0</span>)</span>
                                <button type="button" class="btn btn-sm text-danger" id="clear_order_items"><i class="ti ti-trash me-1" aria-hidden="true"></i>Clear all</button>
                            </div>
                            <table class="table table-borderless" id="product_table">
                                <thead>
                                    <tr>
                                        <th scope="col">Item</th>
                                        <th scope="col" class="text-center">Qty</th>
                                        <th scope="col" class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>

                        <!-- Cancelled Items List Block -->
                        <div class="rms-cart-section cancelled-items bg-light d-none" id="cancelled_items_block">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fs-12 fw-bold text-danger">Cancelled Items (<span id="cancelled_item_count">0</span>)</span>
                                <a href="javascript:void(0);" class="fs-11 text-muted" id="refresh_cancelled_items"><i class="ti ti-refresh"></i></a>
                            </div>
                            <div id="cancelled_items_list" class="fs-11"></div>
                        </div>
                    </div>

                    <div class="rms-cart-footer">
                        <table class="table table-borderless m-0">
                            <tr>
                                <td class="text-muted">Items Subtotal</td>
                                <td class="text-end fw-semibold text-dark" id="items_total_payable">₹ 0.00</td>
                            </tr>
                            <tr class="online-charge" style="display:none;">
                                <td class="text-muted">Extra Charges</td>
                                <td class="text-end fw-semibold text-dark" id="extra_charge_payable">₹ 0.00</td>
                            </tr>
                            <tr class="border-top">
                                <td class="fw-bold fs-15 text-dark">Total Payable</td>
                                <td class="text-end fw-bold fs-15 text-success" id="total_payable">₹ 0.00</td>
                            </tr>
                        </table>
                        <div class="d-flex gap-2 mt-2">
                            <button type="button" class="btn btn-cyan flex-fill" id="save_kot_btn" disabled>Save KOT</button>
                            <button type="button" class="btn btn-teal flex-fill" id="save_print_kot_btn" disabled>Save &amp; Print KOT</button>
                        </div>
                    </div>
                </section>
            </div>

            <button type="button" class="floating-cart-bar d-md-none" id="floating_cart_bar" data-bs-toggle="offcanvas" data-bs-target="#cart_pane_container" aria-controls="cart_pane_container" hidden>
                <span class="fc-left text-start d-flex flex-column align-items-start gap-0">
                    <span class="fc-text fs-12 opacity-75" id="floating_cart_text"></span>
                    <span class="fc-text fs-16 fw-bold" id="floating_cart_total"></span>
                </span>
                <span class="fc-right">View Cart <i class="ti ti-chevron-right fs-18" aria-hidden="true"></i></span>
            </button>
        </div>

    </div>
</div>

</div>
<div class="modal rms-category-picker" id="rms_category_picker" tabindex="-1" aria-labelledby="rms_category_title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="rms_category_title">Menu categories</h2>
                <button type="button" class="btn btn-light rms-category-close" data-bs-dismiss="modal" aria-label="Close categories">
                    <i class="ti ti-x fs-18" aria-hidden="true"></i>
                </button>
                <input type="search" class="form-control" id="rms_category_search" placeholder="Find a category" aria-label="Find a category" autocomplete="off">
            </div>
            <div class="modal-body">
                <ul class="rms-category-list" id="rms_category_list"></ul>
                <p class="text-muted mb-0" id="rms_category_empty" role="status" hidden>No matching categories</p>
            </div>
        </div>
    </div>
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

<script src="/assets/js/rms-tax.js?v=2"></script>
<script src="/assets/js/rms-category-icons.js"></script>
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
    // --- INTEGRATED MASTER STATE & ROBUST LOGIC ENGINE ---
    let itemMaster = <?php echo json_encode($itemMaster); ?>;
    let voucherSetup = <?php echo json_encode($voucher_setup); ?>;
    let master = <?php echo json_encode($master); ?>;
    const requestedOrderMode = <?= json_encode($master && isset($master["DELIVERY_MODE"]) ? strtoupper(trim($master["DELIVERY_MODE"])) : "DINE_IN") ?>;
    const rmsMenuId = <?= intval(isset($master["RMS_MENU_ID"]) ? $master["RMS_MENU_ID"] : (isset($selectedMenu["ID"]) ? $selectedMenu["ID"] : 0)) ?>;
    const rmsMenuName = <?= json_encode(isset($master["RMS_MENU_NAME"]) ? $master["RMS_MENU_NAME"] : (isset($selectedMenu["NAME"]) ? $selectedMenu["NAME"] : "")) ?>;
    const rmsCompanyId = <?= intval(Session::getCompanyId()) ?>;
    const rmsUserId = <?= intval(Session::getUserId()) ?>;
    const initialTableId = Number(master && master.TABLE_ID) || 0;
    const draftKey = ["rms-mobile-draft", rmsCompanyId, rmsUserId, rmsMenuId, requestedOrderMode, initialTableId].join(":");
    let localStorageKey = master && master.ID && master.UUID ? master.UUID : draftKey;
    let orderContextKey = localStorageKey + ":order_context";
    let order_product_list = [];
    let kotSaving = false;
    let currencySymble = '₹';

    const rmsItemCacheKey = ["rms_items", rmsCompanyId, rmsMenuId].join(":");
    const rmsItemCacheDbName = "rms_pos_offline_cache";
    const rmsItemCacheStore = "item_master";

    // Application configuration settings fetched dynamically via AJAX
    let rmsSettings = {
        DEFAULT_ORDER_MODE: "DINE_IN",
        REQUIRE_WAITER: 1,
        REQUIRE_TABLE_FOR_DINE_IN: 1,
        REQUIRE_DINE_IN_GUEST_COUNT: 1,
        REQUIRE_CUSTOMER_FOR_TAKEAWAY_DELIVERY: 0,
        KOT_LATE_MINUTES: 20,
        AUTO_PRINT_BY_STATION: 0,
        MARK_TABLE_CLEANING_AFTER_PAYMENT: 1,
        ALLOW_DINE_IN_WITHOUT_TABLE: 0,
        DEFAULT_KOT_PRINT_MODE: "NONE",
        PACKING_CHARGE: 0,
        DELIVERY_CHARGE: 0,
        HAPPY_HOUR_AUTO_APPLY: 1,
        ALLOW_ITEM_DELETE_AFTER_KOT_SENT: 1,
        MANAGER_PIN_ENABLED: 0,
        MANAGER_PIN_CONFIGURED: 0,
        TAX_CALCULATION_MODE: "INCLUSIVE",
        ROUND_OFF_RULE: "NONE"
    };

    const modifierQuickOptions = ["No onion", "No garlic", "Less spicy", "Extra spicy", "No sugar", "Less sugar", "Serve later"];
    const courseOptions = ["STARTER", "MAIN", "DESSERT", "DRINKS", "SIDE", "PARCEL"];
    let paidAddonOptions = [];
    const priceRuleOptions = <?= json_encode(isset($data["priceRules"]) && is_array($data["priceRules"]) ? array_values($data["priceRules"]) : []) ?>;

    const readDraft = (key) => {
        try {
            return JSON.parse(localStorage.getItem(key));
        } catch (e) {
            return null;
        }
    };

    const writeDraft = (key, value) => {
        try {
            if (value === null) {
                localStorage.removeItem(key);
            } else {
                localStorage.setItem(key, JSON.stringify(value));
            }
        } catch (e) {
            // Ordering can continue when browser storage is unavailable.
        }
    };

    const savedItems = readDraft(localStorageKey);
    order_product_list = Array.isArray(savedItems) ? savedItems : [];

    // --- AUTHENTICATION HEADERS ---
    const rmsHeaders = () => ({
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': '<?= Session::getCompanyId() ?>',
        'uid': '<?= intval(Session::getAppUserId()) ?>',
        'channel': 'WEB',
        'request-on': Date.now()
    });
    window.RMS_HEADERS = rmsHeaders;

    const setOrderDetailsOpen = (button, isOpen) => {
        button.setAttribute("aria-expanded", String(isOpen));
        document.getElementById(button.getAttribute("aria-controls")).classList.toggle("is-open", isOpen);
    };

    const focusOrderField = (fieldId) => {
        const prefix = $("#cart_pane_container").hasClass("show") ? "" : "header_";
        const field = document.getElementById(prefix + fieldId);
        const cartDetails = field.closest(".rms-cart-details");
        if (cartDetails) {
            cartDetails.open = true;
        }
        if (field.closest(".order-context-fields")) {
            setOrderDetailsOpen(document.getElementById(prefix + "edit_order_context_btn"), true);
        }
        $(`#${fieldId}, #header_${fieldId}`).addClass("is-invalid").attr("aria-invalid", "true");
        field.focus();
    };

    // --- UTILITIES ---
    const escapeHtml = (value) => $("<div>").text(value || "").html();
    const escapeAttribute = (value) => escapeHtml(value).replace(/"/g, "&quot;");
    const toNumber = (value) => {
        const parsed = parseFloat(value);
        return isNaN(parsed) ? 0 : parsed;
    };
    const formatMoney = (value) => toNumber(value).toFixed(2);

    const showNotification = (message, type = "info") => {
        if (window.toastr && toastr[type]) {
            toastr[type](message);
            return;
        }
        alert(message);
    };

    const productByPricingId = (pricingId) => itemMaster.find(item => parseInt(item.ID) === parseInt(pricingId));
    const isProductUnavailable = (product) => !!product && (parseInt(product.RMS_UNAVAILABLE || 0) > 0 || (product.RMS_AVAILABILITY_STATUS || "AVAILABLE").toString().toUpperCase() === "UNAVAILABLE");
    const unavailableReason = (product) => product && product.RMS_UNAVAILABLE_REASON ? " Reason: " + product.RMS_UNAVAILABLE_REASON : "";
    const showUnavailableProductMessage = (product) => showNotification((product && product.ITEM_NAME ? product.ITEM_NAME : "This item") + " is unavailable." + unavailableReason(product), "error");
    const unavailableCartItems = () => order_product_list.filter(item => parseInt(item.ID || 0) <= 0 && isProductUnavailable(productByPricingId(item.PRICING_ID)));
    const validateCartAvailability = () => {
        const unavailable = unavailableCartItems();
        if (unavailable.length === 0) {
            return true;
        }
        const names = [...new Set(unavailable.map(item => item.ITEM_NAME || "Item"))].slice(0, 3).join(", ");
        showNotification("Remove unavailable item before saving: " + names, "error");
        return false;
    };

    const normalizeCourseName = (course) => {
        course = (course || "MAIN").toString().trim().toUpperCase();
        return courseOptions.indexOf(course) >= 0 ? course : "MAIN";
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
        return labels[normalizeCourseName(course)] || "Main";
    };

    const buildLineKey = (item) => {
        if (item && item.LINE_KEY)
            return item.LINE_KEY;
        if (item && parseInt(item.ID) > 0)
            return "saved-" + item.ID;
        return "line-" + Date.now() + "-" + Math.random().toString(36).slice(2, 9);
    };

    const getTaxExclusiveAmount = (amount, item) => RmsTax.exclusiveFromInclusive(amount, RmsTax.rates(item).total);

    const parseApiResponse = (resp) => {
        if (typeof resp === "object")
            return resp || {};
        try {
            return JSON.parse(resp);
        } catch (e) {
            return {};
        }
    };

    // --- PRICING, ADDON, AND CALCULATION ENGINE ---
    const normalizePaidAddons = (addons) => Array.isArray(addons) ? addons.map(a => ({
        label: (a.label || "").trim(),
        amount: toNumber(a.amount)
    })).filter(a => a.label !== "" && a.amount > 0) : [];
    const paidAddonTotal = (item) => normalizePaidAddons(item.PAID_ADDONS).reduce((sum, a) => sum + a.amount, 0);

    const stripPaidAddonNoteLines = (value) => (value || "").split("\n").filter(line => !line.trim().startsWith("[Add-on]")).join("\n").trim();
    const syncPaidAddonDescription = (item) => {
        const baseNote = stripPaidAddonNoteLines(item.DESCRIPTION || "");
        const addonLines = normalizePaidAddons(item.PAID_ADDONS).map(addon => `[Add-on] ${addon.label} +${formatMoney(addon.amount)}`);
        item.DESCRIPTION = [baseNote].concat(addonLines).filter(line => line !== "").join("\n");
    };

    const ensureLinePricingDefaults = (item) => {
        if (!item.LINE_KEY)
            item.LINE_KEY = buildLineKey(item);
        item.PAID_ADDONS = normalizePaidAddons(item.PAID_ADDONS);
        const addonTotal = paidAddonTotal(item);
        const addonExclTax = getTaxExclusiveAmount(addonTotal, item);

        const isExclusive = RmsTax.itemIsExclusive(item, rmsSettings.TAX_CALCULATION_MODE);

        if (item.BASE_PRICE_INCL_TAX === undefined || item.BASE_PRICE_INCL_TAX === null || item.BASE_PRICE_INCL_TAX === "")
            item.BASE_PRICE_INCL_TAX = Math.max(0, toNumber(item.PRICE_INCL_TAX || item.PRICE) - addonTotal);
        if (item.BASE_PRICE_EXCL_TAX === undefined || item.BASE_PRICE_EXCL_TAX === null || item.BASE_PRICE_EXCL_TAX === "")
            item.BASE_PRICE_EXCL_TAX = Math.max(0, toNumber(item.PRICE_EXCL_TAX || (isExclusive ? item.PRICE : getTaxExclusiveAmount(item.BASE_PRICE_INCL_TAX, item))) - addonExclTax);
        if (item.BASE_PRICE === undefined || item.BASE_PRICE === null || item.BASE_PRICE === "")
            item.BASE_PRICE = isExclusive ? item.BASE_PRICE_EXCL_TAX : item.BASE_PRICE_INCL_TAX;
        if (item.BASE_MRP === undefined || item.BASE_MRP === null || item.BASE_MRP === "")
            item.BASE_MRP = Math.max(0, toNumber(item.MRP) - addonTotal);
        if (item.REGULAR_PRICE_INCL_TAX === undefined || item.REGULAR_PRICE_INCL_TAX === null || item.REGULAR_PRICE_INCL_TAX === "")
            item.REGULAR_PRICE_INCL_TAX = item.BASE_PRICE_INCL_TAX;
        if (item.REGULAR_PRICE_EXCL_TAX === undefined || item.REGULAR_PRICE_EXCL_TAX === null || item.REGULAR_PRICE_EXCL_TAX === "")
            item.REGULAR_PRICE_EXCL_TAX = item.BASE_PRICE_EXCL_TAX;
    };

    const applyPriceRule = item => {
        ensureLinePricingDefaults(item);
        const mode = getOrderContext().DELIVERY_MODE;
        RmsTax.applyLinePriceRule(item, productByPricingId(item.PRICING_ID), rmsSettings, priceRuleOptions, mode);
    };

    const applyPaidAddons = (item) => {
        ensureLinePricingDefaults(item);
        if (Number(item.ID) > 0) {
            return;
        }
        const isExclusive = RmsTax.itemIsExclusive(item, rmsSettings.TAX_CALCULATION_MODE);

        const addonTotal = RmsTax.roundValue(paidAddonTotal(item));
        const addonExclTax = getTaxExclusiveAmount(addonTotal, item);
        item.PRICE_INCL_TAX = RmsTax.roundValue(toNumber(item.BASE_PRICE_INCL_TAX) + addonTotal);
        item.PRICE_EXCL_TAX = RmsTax.roundValue(toNumber(item.BASE_PRICE_EXCL_TAX) + addonExclTax);
        item.PRICE = isExclusive ? item.PRICE_EXCL_TAX : item.PRICE_INCL_TAX;
        item.MRP = Math.max(toNumber(item.BASE_MRP), item.PRICE_INCL_TAX);
        syncPaidAddonDescription(item);
    };

    const recalculateItemAmounts = (item, qty) => RmsTax.updateOrderLine(item, qty, rmsSettings.TAX_CALCULATION_MODE);

    // --- MERGE LOGIC FOR CART ---
    const orderLineMergeKey = (item) => {
        ensureLinePricingDefaults(item);
        return [
            parseInt(item.PRICING_ID || 0) || 0,
            parseInt(item.ITEM_ID || 0) || 0,
            normalizeCourseName(item.COURSE_NAME),
            (stripPaidAddonNoteLines(item.DESCRIPTION || "")).toLowerCase().trim(),
            JSON.stringify(normalizePaidAddons(item.PAID_ADDONS)),
            toNumber(item.PRICE_INCL_TAX || item.PRICE).toFixed(6)
        ].join("|");
    };

    const findMergeableOrderLineIndex = (candidate, list = order_product_list) => {
        const candidateKey = orderLineMergeKey(candidate);
        for (let index = list.length - 1; index >= 0; index--) {
            const item = list[index];
            if (parseInt(item.ID || 0) > 0 && parseInt(rmsSettings.ALLOW_EDIT_AFTER_KOT_SENT || 1) <= 0)
                continue;
            if (orderLineMergeKey(item) === candidateKey)
                return index;
        }
        return -1;
    };

    const mergeOrderLineQuantity = (target, source) => {
        const nextQty = (parseFloat(target.QNTY_BILLED) || 0) + (parseFloat(source.QNTY_BILLED) || parseFloat(source.QNTY) || 0);
        updateExistingItem(target, nextQty);
    };

    const compactNewOrderLines = () => {
        const compacted = [];
        order_product_list.forEach(item => {
            ensureLinePricingDefaults(item);
            applyPriceRule(item);
            applyPaidAddons(item);
            recalculateItemAmounts(item, parseFloat(item.QNTY_BILLED) || 0);
            if (parseInt(item.ID || 0) > 0) {
                compacted.push(item);
                return;
            }
            const mergeIndex = findMergeableOrderLineIndex(item, compacted);
            if (mergeIndex >= 0) {
                mergeOrderLineQuantity(compacted[mergeIndex], item);
                return;
            }
            compacted.push(item);
        });
        order_product_list = compacted;
    };

    // --- ORDER CONTEXT MANAGEMENT ---
    const normalizeOrderMode = (mode) => {
        const value = String(mode || "").toUpperCase();
        return ["DINE_IN", "TAKEAWAY", "DELIVERY"].includes(value) ? value : "DINE_IN";
    };

    const requiresTable = (mode) => mode === "DINE_IN"
        && Number(rmsSettings.REQUIRE_TABLE_FOR_DINE_IN) > 0
        && Number(rmsSettings.ALLOW_DINE_IN_WITHOUT_TABLE) <= 0;

    const getOrderContext = () => ({
        DELIVERY_MODE: normalizeOrderMode($('input[name="delivery_mode"]:checked').val()),
        TABLE_ID: parseInt($("#table_id").val(), 10) || 0,
        WAITER_ID: parseInt($("#waiter_id").val(), 10) || 0,
        BUYER_NAME: ($("#buyer_name").val() || "").trim(),
        BUYER_PHONE_NO: ($("#buyer_phone_no").val() || "").trim(),
        DELIVERY_ADDRESS: ($("#delivery_address").val() || "").trim(),
        DELIVERY_NOTE: ($("#delivery_note").val() || "").trim(),
        EXTRA_CHARGE: normalizeOrderMode($('input[name="delivery_mode"]:checked').val()) === "DINE_IN" ? 0 : Math.max(0, parseFloat($("#extra_charge").val()) || 0),
        ORDER_SOURCE: normalizeOrderMode($('input[name="delivery_mode"]:checked').val()) === "DINE_IN" ? "" : ($("#order_source").val() || "Direct").trim(),
        ORDER_REFF: normalizeOrderMode($('input[name="delivery_mode"]:checked').val()) === "DINE_IN" ? "" : ($("#order_reff").val() || "").trim(),
        GUEST_COUNT: Math.max(0, parseInt($("#guest_count").val(), 10) || 0),
        NOTES: ($("#delivery_note").val() || "").trim(),
        RMS_MENU_ID: rmsMenuId
    });

    const setOrderContextFields = (context) => {
        const mode = normalizeOrderMode(context.DELIVERY_MODE);
        $('input[name="delivery_mode"][value="' + mode + '"]').prop("checked", true);
        $('input[name="header_delivery_mode"][value="' + mode + '"]').prop("checked", true);

        $("#table_id, #header_table_id").val(String(context.TABLE_ID || ""));
        $("#waiter_id, #header_waiter_id").val(String(context.WAITER_ID || "0"));
        $("#buyer_name, #header_buyer_name").val(context.BUYER_NAME || "");
        $("#buyer_phone_no, #header_buyer_phone_no").val(context.BUYER_PHONE_NO || "");
        $("#delivery_address, #header_delivery_address").val(context.DELIVERY_ADDRESS || "");
        $("#delivery_note, #header_delivery_note").val(context.DELIVERY_NOTE || context.NOTES || "");
        $("#extra_charge, #header_extra_charge").val(parseFloat(context.EXTRA_CHARGE || 0).toFixed(2));
        $("#order_source, #header_order_source").val(context.ORDER_SOURCE || "Direct");
        $("#order_reff, #header_order_reff").val(context.ORDER_REFF || context.ORDER_REFERENCE || "");
        $("#guest_count, #header_guest_count").val(parseInt(context.GUEST_COUNT, 10) > 0 ? parseInt(context.GUEST_COUNT, 10) : 1);

        handleServiceModeChange(mode);
    };

    const persistOrderContext = () => {
        const context = getOrderContext();
        writeDraft(orderContextKey, context);
        if (master)
            master = Object.assign(master, context);
        updateOrderSummaryBadge();
    };

    const validate_waiter_selection = () => {
        const {DELIVERY_MODE, WAITER_ID} = getOrderContext();
        if (DELIVERY_MODE !== "DINE_IN" || Number(rmsSettings.REQUIRE_WAITER) <= 0) {
            return true;
        }
        if (WAITER_ID > 0) {
            return true;
        }
        focusOrderField("waiter_id");
        showNotification("Please select waiter before saving KOT.", "error");
        return false;
    };

    const validate_order_context = () => {
        const context = getOrderContext();
        if (context.DELIVERY_MODE === "DINE_IN" && Number(rmsSettings.REQUIRE_DINE_IN_GUEST_COUNT) > 0 && context.GUEST_COUNT <= 0) {
            focusOrderField("guest_count");
            showNotification("Please enter covers for dine-in order.", "error");
            return false;
        }
        if (context.DELIVERY_MODE !== "DINE_IN" && Number(rmsSettings.REQUIRE_CUSTOMER_FOR_TAKEAWAY_DELIVERY) > 0) {
            if (!context.BUYER_NAME) {
                focusOrderField("buyer_name");
                showNotification("Please enter customer name.", "error");
                return false;
            }
            if (!context.BUYER_PHONE_NO) {
                focusOrderField("buyer_phone_no");
                showNotification("Please enter customer phone.", "error");
                return false;
            }
        }
        if (context.DELIVERY_MODE === "DELIVERY") {
            if (!context.BUYER_PHONE_NO) {
                focusOrderField("buyer_phone_no");
                showNotification("Please enter customer phone for delivery.", "error");
                return false;
            }
            if (!context.DELIVERY_ADDRESS) {
                focusOrderField("delivery_address");
                showNotification("Please enter delivery address.", "error");
                return false;
            }
        }
        return true;
    };

    // --- INDEXED DB LOGIC ---
    const itemCacheSupported = () => "indexedDB" in window;
    const openItemCacheDb = () => new Promise((resolve, reject) => {
        if (!itemCacheSupported())
            return reject(new Error("No IndexedDB"));
        const req = indexedDB.open(rmsItemCacheDbName, 1);
        req.onupgradeneeded = (e) => {
            if (!e.target.result.objectStoreNames.contains(rmsItemCacheStore))
                e.target.result.createObjectStore(rmsItemCacheStore, {
                    keyPath: "key"
                });
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });

    const saveItemMasterCache = (products) => {
        products = Array.isArray(products) ? products : [];
        if (!itemCacheSupported())
            return Promise.resolve(false);
        return openItemCacheDb().then(db => new Promise((resolve, reject) => {
            const tx = db.transaction(rmsItemCacheStore, "readwrite");
            tx.objectStore(rmsItemCacheStore).put({
                key: rmsItemCacheKey,
                products: products,
                syncedOn: Date.now()
            });
            tx.oncomplete = () => {
                db.close();
                resolve(true);
            };
            tx.onerror = () => {
                db.close();
                reject(tx.error);
            };
        })).catch(() => false);
    };

    const loadItemMasterCache = () => {
        if (!itemCacheSupported())
            return Promise.resolve(null);
        return openItemCacheDb().then(db => new Promise((resolve, reject) => {
            const tx = db.transaction(rmsItemCacheStore, "readonly");
            const req = tx.objectStore(rmsItemCacheStore).get(rmsItemCacheKey);
            req.onsuccess = () => {
                db.close();
                resolve(req.result || null);
            };
            req.onerror = () => {
                db.close();
                reject(req.error);
            };
        })).catch(() => null);
    };

    const initOfflineItemMaster = async () => {
        if (itemMaster.length > 0 || navigator.onLine) {
            saveItemMasterCache(itemMaster);
            renderCatalogGrid(itemMaster);
            return;
        }
        const cache = await loadItemMasterCache();
        const cachedProducts = cache && Array.isArray(cache.products) ? cache.products : [];
        if (cachedProducts.length > 0) {
            renderCatalogGrid(cachedProducts);
            showNotification("Loaded offline item list.", "info");
        } else if (!navigator.onLine) {
            showNotification("No offline item list found. Open POS once while online to cache items.", "error");
        }
    };

    // --- INITIALIZATION ---
    $(document).ready(() => {
        // Prevents SweetAlert from trapping focus events on underlying input fields
        document.addEventListener('focusin', (e) => {
            if (e.target.closest('.swal2-container'))
                e.stopImmediatePropagation();
        });

        initOfflineItemMaster();
        load_rms_settings();

        const savedContext = readDraft(orderContextKey);
        const initialContext = Object.assign({}, master, savedContext);
        if (requestedOrderMode === "TAKEAWAY" || requestedOrderMode === "DELIVERY") {
            initialContext.DELIVERY_MODE = requestedOrderMode;
        }
        setOrderContextFields(initialContext);

        get_order_product_list();

        bindCatalogEvents();
        bindSyncEvents();
        bindUIEvents();
    });

    const getProductDisplayPrice = product => product ? RmsTax.productPrices(product, rmsSettings.TAX_CALCULATION_MODE).price : 0;

    const refreshProductCardPrices = () => {
        if (!Array.isArray(itemMaster)) return;
        itemMaster.forEach(product => {
            const id = parseInt(product.ID || 0);
            if (id > 0) {
                const displayPrice = getProductDisplayPrice(product).toFixed(2);
                $(`.product-info[data-product-id="${id}"] .rms-product-price`).text(currencySymble + " " + displayPrice);
            }
        });
    };

    const load_rms_settings = () => {
        $.ajax({
            url: "/api/rms_order/get_rms_settings",
            type: "GET",
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    Object.assign(rmsSettings, json.RS || {});
                    rmsSettings.DEFAULT_ORDER_MODE = normalizeOrderMode(rmsSettings.DEFAULT_ORDER_MODE);
                    refreshProductCardPrices();
                    if (!master || Number(master.ID) <= 0) {
                        handleServiceModeChange(getOrderContext().DELIVERY_MODE);
                    } else {
                        renderCartTable();
                    }
                }
            }
        });
    };

    // --- UI BINDINGS ---
    const bindCatalogEvents = () => {
        $(document).on("click", ".product-info", function(e) {
            if (e.target.closest(".rms-qty-control") || this.classList.contains("item-unavailable"))
                return;
            addItemToCart(parseInt(this.dataset.productId, 10), 1);
        });
        $(document).on("click", ".product-info .inc", function(e) {
            e.stopPropagation();
            addItemToCart(parseInt(this.closest(".product-info").dataset.productId, 10), 1);
        });
        $(document).on("click", ".product-info .dec", function(e) {
            e.stopPropagation();
            decrementCartItem(parseInt(this.closest(".product-info").dataset.productId, 10));
        });
        $(document).on("input", "#product_search", filterProducts);
        const picker = document.getElementById("rms_category_picker");
        $(picker).on("input", "#rms_category_search", filterCategories);
        $(picker).on("click", ".rms-category-option", function() {
            selectCatalogCategory(this);
            bootstrap.Modal.getInstance(picker).hide();
        });
        picker.addEventListener("shown.bs.modal", () => {
            picker.querySelector('.rms-category-option[aria-pressed="true"]')?.scrollIntoView({block: "nearest"});
        });
        picker.addEventListener("hidden.bs.modal", () => {
            $("#rms_category_search").val("");
            filterCategories();
        });
        $(document).on("click", "#reset_filters_btn", () => {
            $("#product_search").val("");
            selectCatalogCategory(document.querySelector("#rms_category_list .rms-category-option"));
        });
    };

    const bindSyncEvents = () => {
        const syncFields = ['table_id', 'waiter_id', 'guest_count', 'buyer_name', 'buyer_phone_no', 'delivery_address', 'delivery_note', 'extra_charge', 'order_source', 'order_reff'];
        const selectorString = syncFields.map(id => `#${id}, #header_${id}`).join(', ');

        $(document).on("input change", selectorString, function() {
            const isHeader = this.id.startsWith('header_');
            const baseId = isHeader ? this.id.replace('header_', '') : this.id;
            const targetId = isHeader ? baseId : `header_${baseId}`;
            const $target = $(`#${targetId}`);

            if (this.type === 'checkbox')
                $target.prop("checked", this.checked);
            else
                $target.val(this.value);

            // Clear invalid error highlights
            $(this).add($target).removeClass("is-invalid").removeAttr("aria-invalid");

            // Sync waiter_id change to master and active order items
            if (baseId === 'waiter_id') {
                const val = $(this).val();
                if (master)
                    master.WAITER_ID = val;
                order_product_list.forEach(item => {
                    item.WAITER_ID = val;
                });
                writeDraft(localStorageKey, order_product_list);
            }

            // Sync table_id change to master and active order items + auto select waiter
            if (baseId === 'table_id') {
                const val = $(this).val();
                if (master)
                    master.TABLE_ID = val;
                order_product_list.forEach(item => {
                    item.TABLE_ID = val;
                });
                writeDraft(localStorageKey, order_product_list);

                const selectedOpt = $(this).find('option:selected');
                const defaultWaiter = selectedOpt.data('waiter');
                if (defaultWaiter && defaultWaiter !== "0") {
                    $("#waiter_id, #header_waiter_id").val(defaultWaiter).trigger('change');
                }
            }

            persistOrderContext();
        });

        $(document).on("change", "input[name='header_delivery_mode'], input[name='delivery_mode']", function() {
            const isHeader = this.name === 'header_delivery_mode';
            const targetName = isHeader ? 'delivery_mode' : 'header_delivery_mode';
            $(`input[name="${targetName}"][value="${this.value}"]`).prop("checked", true);

            handleServiceModeChange(this.value);
            persistOrderContext();
        });
    };

    const bindUIEvents = () => {
        $(document).on("click", "#edit_order_context_btn, #header_edit_order_context_btn", function() {
            setOrderDetailsOpen(this, this.getAttribute("aria-expanded") === "false");
        });
        $(document).on("click", "#done_order_context_btn, #header_done_order_context_btn", function() {
            const prefix = this.id.startsWith("header_") ? "header_" : "";
            const button = document.getElementById(prefix + "edit_order_context_btn");
            setOrderDetailsOpen(button, false);
            persistOrderContext();
            button.focus();
        });

        $(document).on("click", "#clear_order_items", clear_order_items);
        $(document).on("click", "#save_kot_btn", () => submitKotOrder(false));
        $(document).on("click", "#save_print_kot_btn", () => submitKotOrder(true));
        $(document).on("click", "#refresh_cancelled_items", load_cancelled_items);
        $(document).on("click", "#product_table [data-cart-action]", function() {
            const lineKey = this.closest("tr").dataset.lineKey;
            switch (this.dataset.cartAction) {
                case "edit":
                    openModifierModal(lineKey);
                    break;
                case "remove":
                    delete_order_item(lineKey);
                    break;
                case "increase":
                    adjustLineQty(lineKey, 1);
                    break;
                case "decrease":
                    adjustLineQty(lineKey, -1);
                    break;
            }
        });
    };

    const handleServiceModeChange = (mode) => {
        $(".delivery-only").toggle(mode === "DELIVERY");
        $(".online-charge, .online-meta").toggle(mode !== "DINE_IN");
        $(".dine-in-only").toggle(mode === "DINE_IN");

        const currentCharge = parseFloat($("#extra_charge").val()) || 0;
        if (mode !== "DINE_IN" && currentCharge <= 0) {
            const defaultCharge = mode === "DELIVERY" ? rmsSettings.DELIVERY_CHARGE : rmsSettings.PACKING_CHARGE;
            $("#extra_charge, #header_extra_charge").val(formatMoney(defaultCharge));
        } else if (mode === "DINE_IN") {
            $("#extra_charge").val("0.00");
            $("#header_extra_charge").val("0.00");
        }

        order_product_list.forEach(item => {
            applyPriceRule(item);
            applyPaidAddons(item);
            recalculateItemAmounts(item, parseFloat(item.QNTY_BILLED) || 0);
        });
        writeDraft(localStorageKey, order_product_list);
        updateOrderSummaryBadge();
        renderCartTable();
    };

    const updateOrderSummaryBadge = () => {
        const context = getOrderContext();
        const modeLabels = {
            DINE_IN: "Dine-In",
            TAKEAWAY: "Takeaway",
            DELIVERY: "Delivery"
        };
        $("#order_context_summary_title, #header_order_context_summary_title").text(modeLabels[context.DELIVERY_MODE]);

        const details = [];
        if (context.DELIVERY_MODE === "DINE_IN")
            details.push(`${context.GUEST_COUNT} Covers`);
        if (context.BUYER_NAME)
            details.push(context.BUYER_NAME);
        if (context.BUYER_PHONE_NO)
            details.push(context.BUYER_PHONE_NO);

        $("#order_context_summary_detail, #header_order_context_summary_detail").text(details.length ? details.join(" | ") : "No details set");
    };

    // --- HTML RENDERERS ---
    const renderCatalogGrid = (products) => {
        itemMaster = products;
        const categories = new Map();
        products.forEach(product => {
            const category = product.CATEGORY_NAME || "General";
            categories.set(category, (categories.get(category) || 0) + 1);
        });

        const categoryOptions = [["", products.length], ...categories];
        $("#rms_category_list").html(categoryOptions.map(([category, count]) => `
            <li><button type="button" class="rms-category-option" data-category="${escapeAttribute(category)}" aria-pressed="false">
                <i class="rms-category-icon ${RmsCategoryIcons.forCategory(category)}" aria-hidden="true"></i>
                <span class="rms-category-label">${escapeHtml(category || "All Items")}</span>
                <span class="badge">${count}</span>
            </button></li>`).join(""));

        const cards = products.map(product => {
            const isUnavailable = isProductUnavailable(product);
            const price = getProductDisplayPrice(product).toFixed(2);
            const category = product.CATEGORY_NAME || "General";
            const name = escapeHtml(product.ITEM_NAME);
            const label = escapeAttribute(product.ITEM_NAME);
            const image = product.IMAGE && product.IMAGE !== "/assets/img/products/pos-product-01.png" ? escapeAttribute(product.IMAGE) : "";

            return `
                <div class="product-card-col" data-category="${escapeAttribute(category)}" data-search="${escapeAttribute((product.ITEM_NAME + " " + category).toLowerCase())}">
                    <div class="product-info card ${isUnavailable ? "item-unavailable" : ""}" data-product-id="${parseInt(product.ID, 10)}">
                        <div class="rms-product-overview">
                            ${image ? `<img src="${image}" alt="" loading="lazy">` : ""}
                            <div>
                                <span class="rms-product-category">${escapeHtml(category)}</span>
                                <button type="button" class="rms-product-name" aria-label="Add ${label}" ${isUnavailable ? "disabled" : ""}>${name}</button>
                                ${isUnavailable ? '<span class="badge bg-danger">Sold out</span>' : ""}
                            </div>
                        </div>
                        <div class="rms-product-footer pt-1 border-top">
                            <span class="rms-product-price fw-bold text-dark fs-13">${currencySymble} ${price}</span>
                            <div class="rms-qty-control">
                                <button type="button" class="dec" aria-label="Decrease ${label} quantity" disabled><i class="ti ti-minus" aria-hidden="true"></i></button>
                                <output class="card-qty-value">0</output>
                                <button type="button" class="inc" aria-label="Increase ${label} quantity" ${isUnavailable ? "disabled" : ""}><i class="ti ti-plus" aria-hidden="true"></i></button>
                            </div>
                        </div>
                    </div>
                </div>`;
        }).join('');

        $("#product_grid_container .product-card-col").remove();
        $("#catalog_empty").before(cards);
        selectCatalogCategory(document.querySelector("#rms_category_list .rms-category-option"));
        refreshAllProductBadgeQty();
    };

    // --- CART ACTIONS & SERVER FETCH ---
    const get_order_product_list = () => {
        if (!master || !master.ID || parseInt(master.ID, 10) <= 0) {
            renderCartTable();
            load_cancelled_items();
            return;
        }
        $.ajax({
            url: "/api/rms_order/get_order_items/" + master.ID,
            type: "GET",
            headers: rmsHeaders(),
            success: (resp) => {
                let json = parseApiResponse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    order_product_list = json.RS.map((item) => {
                        ensureLinePricingDefaults(item);
                        applyPriceRule(item);
                        applyPaidAddons(item);
                        recalculateItemAmounts(item, parseFloat(item.QNTY_BILLED) || 0);
                        return item;
                    });
                    writeDraft(localStorageKey, order_product_list);
                }
                renderCartTable();
                load_cancelled_items();
            }
        });
    };



    const createOrderItem = (product, qty) => {
        const orderContext = getOrderContext();
        const defaultPartyLedgerId = parseInt((voucherSetup && (voucherSetup.PARTY_LEDGER_ID || voucherSetup.CASH_LEDGER_ID)) || 1, 10);
        const defaultLedgerName = ((voucherSetup && voucherSetup.PARTY_LEDGER_NAME) || (master && master.LEDGER_NAME) || "CASH").toString();
        const defaultVchType = "KOT";
        const defaultVchGroup = 35;
        const defaultCategory = "KOT";

        const masterData = master ? Object.assign({}, master) : {
            ID: 0,
            TABLE_ID: $("#table_id").val(),
            WAITER_ID: $("#waiter_id").val(),
            MODULE_ID: 0,
            LONGDATE: "<?= strtotime(date('d-m-Y')) ?>",
            LEDGER_ID: defaultPartyLedgerId,
            LEDGER_NAME: defaultLedgerName,
            VCH_TYPE: defaultVchType,
            VCH_NO: "",
            VOUCHER_GROUP: defaultVchGroup,
            CATEGORY: defaultCategory
        };

        if (!masterData.LEDGER_ID) {
            masterData.LEDGER_ID = defaultPartyLedgerId;
        }
        if (!masterData.LEDGER_NAME) {
            masterData.LEDGER_NAME = defaultLedgerName;
        }
        masterData.VCH_TYPE = defaultVchType;
        masterData.VOUCHER_GROUP = defaultVchGroup;
        masterData.VCH_GROUP = defaultVchGroup;
        masterData.CATEGORY = defaultCategory;

        masterData.TABLE_ID = $("#table_id").val() || masterData.TABLE_ID || 0;
        masterData.WAITER_ID = $("#waiter_id").val() || masterData.WAITER_ID || 0;
        const {incl: priceWithTax, excl: priceWithoutTax, price: unitPrice, exclusive: isExclusive} = RmsTax.productPrices(product, rmsSettings.TAX_CALCULATION_MODE);
        const taxRates = RmsTax.rates(product);

        return {
            ID: 0,
            MASTER_ID: masterData.ID,
            TABLE_ID: masterData.TABLE_ID,
            WAITER_ID: masterData.WAITER_ID,
            DELIVERY_MODE: orderContext.DELIVERY_MODE,
            BUYER_NAME: orderContext.BUYER_NAME,
            BUYER_PHONE_NO: orderContext.BUYER_PHONE_NO,
            DELIVERY_ADDRESS: orderContext.DELIVERY_ADDRESS,
            DELIVERY_NOTE: orderContext.DELIVERY_NOTE,
            MODULE_TYPE: "KOT",
            MODULE_ID: masterData.MODULE_ID,
            LONGDATE: masterData.LONGDATE,
            LEDGER_ID: masterData.LEDGER_ID || parseInt((voucherSetup && (voucherSetup.PARTY_LEDGER_ID || voucherSetup.CASH_LEDGER_ID)) || 1, 10),
            LEDGER_NAME: masterData.LEDGER_NAME || (voucherSetup && voucherSetup.PARTY_LEDGER_NAME) || "CASH",
            VCH_TYPE: "KOT",
            VCH_NO: masterData.VCH_NO || "",
            VOUCHER_GROUP: 35,
            CATEGORY: "KOT",
            ITEM_ID: product.INV_ID,
            ITEM_CODE: product.ITEM_CODE,
            ITEM_NAME: product.ITEM_NAME,
            PRICING_ID: product.ID,
            PACKING: product.PACKING,
            PACKING_UNIT: product.PACKING_UNIT,
            BATCH_NO: product.BATCH_NO,
            HSN_CODE: product.HSN_CODE,
            GODOWN_ID: product.GODOWN_ID,
            DESCRIPTION: "",
            COURSE_NAME: "MAIN",
            QNTY_BILLED: qty,
            QNTY_UNIT: product.ALT_UNIT,
            IO_TYPE: "N/A",
            QNTY: qty,
            QNTY_CAL: 0,
            UNIT: product.UNIT,
            ALT_UNIT: product.ALT_UNIT,
            UNIT_CONVERSION: product.UNIT_CONVERSION,
            MRP: product.MRP_SU || priceWithTax,
            BASE_MRP: product.MRP_SU || priceWithTax,
            PRICE: unitPrice,
            PRICE_INCL_TAX: priceWithTax,
            PRICE_EXCL_TAX: priceWithoutTax,
            BASE_PRICE: unitPrice,
            BASE_PRICE_INCL_TAX: priceWithTax,
            BASE_PRICE_EXCL_TAX: priceWithoutTax,
            REGULAR_PRICE_INCL_TAX: priceWithTax,
            REGULAR_PRICE_EXCL_TAX: priceWithoutTax,
            COST: product.COST_WITH_TAX_SU ?? product.COST ?? 0,
            COST_INCL_TAX: product.COST_WITH_TAX_SU ?? product.COST ?? 0,
            COST_EXCL_TAX: product.COST_WITHOUT_TAX_SU || 0,
            TAX_CLASS: product.TAX_CLASS,
            TAX_TYPE: product.TAX_TYPE,
            TAX_CAL_TYPE: product.TAX_CAL_TYPE || "I",
            IS_INCLUSIVE_OF_TAX: isExclusive ? "NO" : "YES",
            TAX_PERCENTAGE: taxRates.tax,
            GST_PERCENTAGE: taxRates.gst,
            VAT_TAX_PERCENTAGE: taxRates.vat,
            CESS_PERCENTAGE: taxRates.cess,
            PAID_ADDONS: []
        };
    };

    const addItemToCart = (pricingId, deltaQty) => {
        const {DELIVERY_MODE, TABLE_ID} = getOrderContext();

        if (requiresTable(DELIVERY_MODE) && !TABLE_ID) {
            focusOrderField("table_id");
            return showNotification("Please select a table before adding items.", "error");
        }

        const product = productByPricingId(pricingId);
        if (isProductUnavailable(product))
            return showUnavailableProductMessage(product);

        const order_item = createOrderItem(product, deltaQty);
        order_item.LINE_KEY = buildLineKey(order_item);
        applyPriceRule(order_item);
        applyPaidAddons(order_item);
        recalculateItemAmounts(order_item, deltaQty);

        const mergeIndex = findMergeableOrderLineIndex(order_item);
        if (mergeIndex >= 0) {
            mergeOrderLineQuantity(order_product_list[mergeIndex], order_item);
        } else {
            order_product_list.push(order_item);
        }

        writeDraft(localStorageKey, order_product_list);
        renderCartTable();
    };

    const decrementCartItem = (pricingId) => {
        const index = order_product_list.map((item, i) => ({
            item,
            i
        })).filter(row => parseInt(row.item.PRICING_ID) === pricingId).map(row => row.i).pop();
        if (index === undefined) {
            return;
        }

        const item = order_product_list[index];
        adjustLineQty(item.LINE_KEY, -1);
    };

    window.adjustLineQty = (lineKey, delta) => {
        const index = order_product_list.findIndex(i => i.LINE_KEY === lineKey);
        if (index === -1)
            return;

        const item = order_product_list[index];
        const nextQty = (parseFloat(item.QNTY_BILLED) || 0) + delta;

        if (nextQty <= 0) {
            if (parseInt(item.ID) > 0)
                removeExistingItems(item);
            else {
                order_product_list.splice(index, 1);
                writeDraft(localStorageKey, order_product_list);
                renderCartTable();
            }
        } else {
            if (parseInt(item.ID) > 0 && parseInt(rmsSettings.ALLOW_EDIT_AFTER_KOT_SENT || 1) <= 0)
                return showNotification("Saved KOT editing disabled.", "error");
            const product = productByPricingId(item.PRICING_ID);
            if (nextQty > item.QNTY_BILLED && isProductUnavailable(product))
                return showUnavailableProductMessage(product);

            updateExistingItem(item, nextQty);
            writeDraft(localStorageKey, order_product_list);
            renderCartTable();
        }
    };

    const updateExistingItem = (item, qty) => {
        applyPriceRule(item);
        applyPaidAddons(item);
        recalculateItemAmounts(item, qty);
        item.QNTY_BILLED = qty;
        item.QNTY = qty;
    };

    window.delete_order_item = (lineKey) => {
        let order_item = order_product_list.find((item) => item.LINE_KEY === lineKey);
        if (order_item) {
            if (parseInt(order_item.ID) > 0) {
                removeExistingItems(order_item);
            } else {
                order_product_list = order_product_list.filter((item) => item.LINE_KEY !== lineKey);
                writeDraft(localStorageKey, order_product_list);
                renderCartTable();
            }
        }
    };

    const renderCartTable = () => {
        const tableBody = $("#product_table tbody");
        const activeButton = document.activeElement;
        const activeRow = tableBody[0].contains(activeButton) ? activeButton.closest("tr") : null;

        if (order_product_list.length === 0) {
            tableBody.html('<tr><td colspan="3" class="text-center py-4 text-muted">Add menu items to start the order.</td></tr>');
            updateCartTotals();
            if (activeRow) {
                document.getElementById("cart_pane_container").focus();
            }
            refreshAllProductBadgeQty();
            return;
        }

        const rowsHtml = order_product_list.map(item => {
            ensureLinePricingDefaults(item);
            applyPriceRule(item);
            applyPaidAddons(item);
            recalculateItemAmounts(item, parseFloat(item.QNTY_BILLED) || 0);
            const priceRuleBadge = item.RMS_PRICE_RULE_NAME ? `<div class="fs-10 text-success"><i class="ti ti-discount-2 me-1"></i>${escapeHtml(item.RMS_PRICE_RULE_NAME)}</div>` : "";
            const lineKey = escapeAttribute(item.LINE_KEY);
            const label = escapeAttribute(item.ITEM_NAME);

            return `
                <tr data-line-key="${lineKey}">
                    <td>
                        <div class="rms-cart-item-name fw-bold fs-13 text-dark">${escapeHtml(item.ITEM_NAME)}</div>
                        <span class="badge bg-light text-dark fs-10">${courseLabel(item.COURSE_NAME)}</span>
                        ${priceRuleBadge}
                        ${item.DESCRIPTION ? `<div class="rms-cart-item-name modifier-note fs-11 mt-1"><i class="ti ti-tools-kitchen-2 me-1" aria-hidden="true"></i>${escapeHtml(item.DESCRIPTION).replace(/\n/g, "<br>")}</div>` : ""}
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <button type="button" class="rms-line-action" data-cart-action="edit" title="Modifiers / Add-ons" aria-label="Edit modifiers for ${label}"><i class="ti ti-notes" aria-hidden="true"></i></button>
                            <button type="button" class="rms-line-action text-danger" data-cart-action="remove" title="Remove item" aria-label="Remove ${label}"><i class="ti ti-trash" aria-hidden="true"></i></button>
                        </div>
                    </td>
                    <td class="text-center">
                        <div class="rms-qty-control">
                            <button type="button" data-cart-action="decrease" aria-label="Decrease ${label} quantity in cart"><i class="ti ti-minus" aria-hidden="true"></i></button>
                            <output>${Number(item.QNTY_BILLED)}</output>
                            <button type="button" data-cart-action="increase" aria-label="Increase ${label} quantity in cart"><i class="ti ti-plus" aria-hidden="true"></i></button>
                        </div>
                    </td>
                    <td class="text-end fw-bold fs-13 text-dark">${currencySymble}&nbsp;${parseFloat(item.TOTAL_AMOUNT).toFixed(2)}</td>
                </tr>`;
        }).join('');

        tableBody.html(rowsHtml);
        if (activeRow) {
            const sameRow = [...tableBody[0].rows].find(row => row.dataset.lineKey === activeRow.dataset.lineKey);
            const nextButton = sameRow?.querySelector(`[data-cart-action="${activeButton.dataset.cartAction}"]`)
                || tableBody[0].querySelector("[data-cart-action]");
            nextButton?.focus({preventScroll: true});
        }
        updateCartTotals();
        refreshAllProductBadgeQty();
    };

    const updateCartTotals = () => {
        const itemsSubtotal = order_product_list.reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT || 0), 0);
        const totalItemsQty = order_product_list.reduce((acc, item) => acc + (parseFloat(item.QNTY_BILLED) || 0), 0);
        const extraCharge = getOrderContext().EXTRA_CHARGE || 0;
        const adjustment = Math.max(0, toNumber(master?.ADJUSTMENT));
        const grandTotal = RmsTax.roundOrderTotal(itemsSubtotal + extraCharge - adjustment, rmsSettings.ROUND_OFF_RULE);

        $("#items_total_payable").text(`${currencySymble} ${itemsSubtotal.toFixed(2)}`);
        $("#extra_charge_payable").text(`${currencySymble} ${extraCharge.toFixed(2)}`);
        $("#total_payable").text(`${currencySymble} ${grandTotal.toFixed(2)}`);
        $("#item_count").text(order_product_list.length);
        $("#save_kot_btn, #save_print_kot_btn").prop("disabled", kotSaving || totalItemsQty <= 0);
        $("#clear_order_items").prop("disabled", totalItemsQty <= 0);
        $("#floating_cart_bar").prop("hidden", totalItemsQty <= 0);
        $("#floating_cart_text").text(`${totalItemsQty} item${totalItemsQty === 1 ? "" : "s"}`);
        $("#floating_cart_total").text(`${currencySymble} ${grandTotal.toFixed(2)}`);
    };

    const refreshAllProductBadgeQty = () => {
        const sums = {};
        order_product_list.forEach(i => sums[i.PRICING_ID] = (sums[i.PRICING_ID] || 0) + (parseFloat(i.QNTY_BILLED) || 0));
        $(".product-info").each(function() {
            const qty = sums[this.dataset.productId] || 0;
            $(this).toggleClass("has-quantity", qty > 0);
            $(this).find(".card-qty-value").text(qty);
            $(this).find(".dec").prop("disabled", qty <= 0);
        });
    };

    // --- MODIFIER & CANCELLATION LOGIC ---
    window.openModifierModal = (lineKey) => {
        let item = order_product_list.find(i => i.LINE_KEY === lineKey);
        if (!item)
            return;
        if (parseInt(item.ID) > 0 && parseInt(rmsSettings.ALLOW_EDIT_AFTER_KOT_SENT || 1) <= 0)
            return showNotification("Saved KOT editing disabled.", "error");

        const kitchenNote = stripPaidAddonNoteLines(item.DESCRIPTION || "");
        const quickBtns = modifierQuickOptions.map(opt => `<button type="button" class="btn btn-sm btn-outline-primary rms-outline-button m-1 quick-mod-btn" aria-pressed="${kitchenNote.includes(opt)}">${opt}</button>`).join("");
        const courseOpts = courseOptions.map(c => `<option value="${c}" ${normalizeCourseName(item.COURSE_NAME) === c ? 'selected' : ''}>${courseLabel(c)}</option>`).join("");

        Swal.fire({
            title: `Modifiers: ${escapeHtml(item.ITEM_NAME)}`,
            html: `
                <div class="text-start">
                    <label class="form-label fs-12 fw-bold">Course Timing</label>
                    <select class="form-select form-select-sm mb-3" id="swal_course">${courseOpts}</select>
                    <label class="form-label fs-12 fw-bold">Quick Note</label>
                    <div class="mb-3">${quickBtns}</div>
                    <label class="form-label fs-12 fw-bold">Custom Note</label>
                    <textarea class="form-control" id="swal_note" rows="2">${escapeHtml(kitchenNote)}</textarea>
                </div>`,
            showCancelButton: true,
            confirmButtonColor: "#2D0160",
            confirmButtonText: "Apply",
            didOpen: () => {
                $(".quick-mod-btn").on("click", function() {
                    const option = this.innerText;
                    let lines = ($("#swal_note").val() || "").split("\n").map(l => l.trim()).filter(l => l !== "");
                    const idx = lines.indexOf(option);
                    if (idx >= 0) {
                        lines.splice(idx, 1);
                    } else {
                        lines.push(option);
                    }
                    $("#swal_note").val(lines.join("\n"));
                    $(this).attr("aria-pressed", String(idx < 0));
                });
            },
            preConfirm: () => ({
                course: $("#swal_course").val(),
                note: $("#swal_note").val().trim()
            })
        }).then(res => {
            if (res.isConfirmed && res.value) {
                item.COURSE_NAME = res.value.course;
                item.DESCRIPTION = res.value.note;
                syncPaidAddonDescription(item);
                writeDraft(localStorageKey, order_product_list);
                renderCartTable();
            }
        });
    };

    const requestManagerApproval = (title = "Manager approval") => {
        if (parseInt(rmsSettings.MANAGER_PIN_ENABLED || 0) <= 0)
            return Promise.resolve("");
        return Swal.fire({
            title: title,
            html: `<input type="password" class="form-control text-center" id="manager_approval_pin" autocomplete="off" inputmode="numeric" placeholder="Enter PIN">`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Approve",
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

    const clear_order_items = () => {
        if (order_product_list.length === 0)
            return;
        let savedItems = order_product_list.filter((item) => parseInt(item.ID) > 0);
        const hasSavedItems = savedItems.length > 0 && master && parseInt(master.ID, 10) > 0;

        Swal.fire({
            title: "Clear all items?",
            html: hasSavedItems ? `<div class="text-start"><p class="mb-2">Saved KOT items will be cancelled.</p><textarea class="form-control" id="clear_items_reason" rows="2" placeholder="Cancel reason..."></textarea></div>` : "All unsaved items will be removed.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#dc3545",
            confirmButtonText: "Clear",
            preConfirm: () => {
                if (!hasSavedItems)
                    return "";
                const reason = $("#clear_items_reason").val().trim();
                if (!reason) {
                    Swal.showValidationMessage("Cancel reason is required");
                    return false;
                }
                return reason;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                if (!hasSavedItems) {
                    order_product_list = [];
                    writeDraft(localStorageKey, []);
                    renderCartTable();
                    showNotification("Cart cleared.", "info");
                    return;
                }
                requestManagerApproval("Approve KOT clear").then(pin => {
                    if (pin === null)
                        return;
                    $.ajax({
                        url: "/api/rms_order/order_items_clear",
                        type: "POST",
                        data: {
                            MASTER_ID: master.ID,
                            CANCEL_REASON: result.value,
                            MANAGER_PIN: pin
                        },
                        headers: rmsHeaders(),
                        success: (resp) => {
                            let json = parseApiResponse(resp);
                            if (parseInt(json.SUCCESS) > 0) {
                                master = json.RS;
                                order_product_list = [];
                                writeDraft(localStorageKey, []);
                                renderCartTable();
                                load_cancelled_items();
                                showNotification("All items cleared.", "success");
                            } else
                                showNotification(json.MESSAGE || "Unable to clear saved items.", "error");
                        }
                    });
                });
            }
        });
    };

    const removeExistingItems = (order_item) => {
        Swal.fire({
            title: "Cancel KOT item",
            html: `<div class="text-start"><label class="form-label">Cancel qty (Max: ${parseFloat(order_item.QNTY_BILLED)})</label><input type="number" class="form-control mb-2" id="cancel_item_qty" max="${parseFloat(order_item.QNTY_BILLED)}" value="${parseFloat(order_item.QNTY_BILLED)}"><textarea class="form-control" id="cancel_item_reason" rows="2" placeholder="Cancel reason..."></textarea></div>`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#dc3545",
            confirmButtonText: "Cancel Item",
            preConfirm: () => {
                const cancelQty = parseFloat($("#cancel_item_qty").val() || 0);
                const reason = $("#cancel_item_reason").val().trim();
                if (cancelQty <= 0 || cancelQty > parseFloat(order_item.QNTY_BILLED)) {
                    Swal.showValidationMessage("Invalid quantity");
                    return false;
                }
                if (!reason) {
                    Swal.showValidationMessage("Reason required");
                    return false;
                }
                return {
                    reason,
                    qty: cancelQty
                };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                requestManagerApproval("Approve cancellation").then(pin => {
                    if (pin === null)
                        return;
                    $.ajax({
                        url: "/api/rms_order/order_item_remove",
                        type: "POST",
                        data: {
                            ID: order_item.ID,
                            MASTER_ID: order_item.MASTER_ID,
                            CANCEL_REASON: result.value.reason,
                            CANCEL_QNTY: result.value.qty,
                            MANAGER_PIN: pin
                        },
                        headers: rmsHeaders(),
                        success: (resp) => {
                            let json = parseApiResponse(resp);
                            if (parseInt(json.SUCCESS) > 0) {
                                master = json.RS;
                                get_order_product_list();
                                load_cancelled_items();
                                showNotification("Item cancelled successfully.", "success");
                                RmsMobilePrint.print("printKot", json.CANCEL_PRINT_DATA, {cancelledMode: true},
                                    [{url: json.CANCELLATION_PRINT_URL, label: "cancellation KOT"}], "Cancellation KOT");
                            } else
                                showNotification(json.MESSAGE || "Cancel failed.", "error");
                        }
                    });
                });
            }
        });
    };

    const load_cancelled_items = () => {
        if (!master || !master.ID || parseInt(master.ID, 10) <= 0)
            return;
        $.ajax({
            url: "/api/rms_order/cancelled_order_items/" + master.ID,
            type: "GET",
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                const items = parseInt(json.SUCCESS || 0) > 0 ? (json.RS || []) : [];
                $("#cancelled_item_count").text(items.length);
                if (items.length === 0) {
                    $("#cancelled_items_block").addClass("d-none");
                    return;
                }

                const html = items.map(item => `
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <div>
                            <div class="fw-semibold text-danger">${escapeHtml(item.ITEM_NAME)}</div>
                            <div class="text-muted">${escapeHtml(item.CANCEL_REASON || "-")}</div>
                        </div>
                        <span class="badge bg-danger mt-1 h-auto align-self-start">${item.QNTY_BILLED}</span>
                    </div>`).join("");
                $("#cancelled_items_list").html(html);
                $("#cancelled_items_block").removeClass("d-none");
            }
        });
    };

    // --- KOT SUBMISSION & PRINTING LOGIC ---
    const friendlyKotMessage = (message) => {
        const messages = {
            "TXN_FAILED": "Could not save KOT. Please try again.",
            "NO_ORDER_ITEMS": "Please add at least one item before saving KOT.",
            "WAITER_REQUIRED": "Please select waiter before saving KOT.",
            "TABLE_REQUIRED": "Please select a table before saving dine-in KOT.",
            "CUSTOMER_DETAILS_REQUIRED": "Please enter customer name and phone.",
            "PAYMENT_REQUIRED": "Payment is required before completing this order.",
            "DELIVERY_DETAILS_REQUIRED": "Please enter phone and delivery address for delivery orders.",
            "GUEST_COUNT_REQUIRED": "Please enter covers before saving dine-in KOT.",
            "ORDER_CONTEXT_REQUIRED": "Please complete order details before saving KOT.",
            "ITEM_UNAVAILABLE": "One or more items are unavailable. Please remove them and try again.",
            "INGREDIENT_STOCK_SHORT": "Ingredient stock is not enough for one or more recipe items.",
            "CANCEL_REASON_REQUIRED": "Please enter a cancel reason.",
            "INVALID_MANAGER_PIN": "Manager PIN is invalid.",
            "ITEM_DELETE_DISABLED": "Saved KOT item delete is disabled in Restaurant Settings.",
            "ORDER_ALREADY_BILLED": "This KOT is already billed and cannot be cancelled.",
            "ORDER_NOT_FOUND": "This KOT was not found.",
            "ORDER_NOT_FOUND_OR_ALREADY_BILLED": "This KOT was not found or is already billed.",
            "ITEM_NOT_FOUND_OR_ALREADY_CANCELLED": "This item is already cancelled or no longer available.",
            "INVALID_CANCEL_QNTY": "Please enter a valid cancel quantity.",
            "CANCEL_AUDIT_SAVE_FAILED": "Could not save cancellation audit.",
            "ORDER_MASTER_CREATE_FAILED": "Could not create the KOT master. Please try again.",
            "RMS_MIGRATION_REQUIRED": "The restaurant database needs an update before this KOT can be saved. Contact your administrator.",
            "MASTER_INSERT_RETURNED_ZERO": "Could not create the KOT master. Please try again.",
            "UNAUTHORIZED": "Your session is not authorized. Please login again."
        };
        return messages[message] || message || "Could not save KOT. Please try again.";
    };

    const friendlyPrintMessage = (message) => {
        const messages = {
            "REPRINT_REASON_REQUIRED": "Reprint reason is required.",
            "PRINT_DOCUMENT_NOT_FOUND": "Print document was not found.",
            "PRINT_AUDIT_SAVE_FAILED": "Could not save print audit."
        };
        return messages[message] || message || "Print audit failed.";
    };

    const setKotSaveBusy = (busy, activeButtonId = "save_kot_btn") => {
        kotSaving = busy;
        $("#save_kot_btn, #save_print_kot_btn").each(function () {
            const button = $(this);
            if (!button.data("default-html")) {
                button.data("default-html", button.html());
            }
            button.toggleClass("updating", busy).prop("disabled", busy || order_product_list.length === 0);
            if (busy && (button.attr("id") === activeButtonId || "#" + button.attr("id") === activeButtonId)) {
                button.html('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Saving...');
            } else {
                button.html(button.data("default-html"));
            }
        });
    };

    const showIngredientShortagePopup = (json, title = "Ingredient stock short") => {
        const rows = Array.isArray(json && json.RS) ? json.RS : [];
        if (rows.length === 0) {
            showNotification("Ingredient stock is not enough for one or more recipe items.", "error");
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
                    <td><div class="fw-semibold">${escapeHtml(ingredient)}</div><div class="small text-muted">${escapeHtml(menu)}</div></td>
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
            html: `<div class="table-responsive text-start"><table class="table table-sm mb-0"><thead><tr><th>Ingredient / Menu</th><th class="text-end">Required</th><th class="text-end">Available</th><th class="text-end">Short</th></tr></thead><tbody>${htmlRows}</tbody></table></div>`,
            confirmButtonText: "OK"
        });
    };

    const requestPrintReason = () => {
        const docNo = master && master.VCH_NO ? master.VCH_NO : "KOT";
        return Swal.fire({
            title: "Reprint reason required",
            html: `
                <div class="text-start">
                    <p class="text-muted mb-2">${escapeHtml(docNo)} was already printed. Please enter a reason for reprint.</p>
                    <textarea class="form-control" id="print_reprint_reason" rows="3" placeholder="Example: kitchen copy damaged"></textarea>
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

    const auditAndOpenKotPrint = (reason = "", onComplete = null) => {
        const notifyComplete = () => {
            if (typeof onComplete === "function") {
                try { onComplete(); } catch (e) {}
            }
        };
        if (master && parseInt(master.ID, 10) > 0) {
            const options = RmsMobilePrint.kotOptions(rmsSettings);
            $.ajax({
                url: "/api/rms_order/register_print_audit",
                type: "POST",
                data: {DOC_TYPE: "KOT", UUID: master.UUID, PRINT_REASON: reason, PRINT_MODE: options.printMode},
                headers: rmsHeaders(),
                success: (resp) => {
                    let json = parseApiResponse(resp);
                    if (parseInt(json.SUCCESS) > 0 && (json.PRINT_URL || json.PRINT_DATA)) {
                        const previews = RmsMobilePrint.kotPreviews(json, options);
                        RmsMobilePrint.print("printKot", json.PRINT_DATA, options, previews, "KOT").then(complete => {
                            if (complete) notifyComplete();
                        });

                        master.IS_PRINT = json.PRINT_COUNT || master.IS_PRINT || 1;
                        if (parseInt(json.IS_REPRINT || 0) > 0) {
                            showNotification("Reprint audit saved.", "success");
                        }
                    } else if ((json.MESSAGE || json.MASSAGE) === "REPRINT_REASON_REQUIRED") {
                        requestPrintReason().then((result) => {
                            if (result.isConfirmed) {
                                auditAndOpenKotPrint(result.value, onComplete);
                            } else {
                                notifyComplete();
                            }
                        });
                    } else {
                        showNotification(friendlyPrintMessage(json.MESSAGE || json.MASSAGE), "error");
                        notifyComplete();
                    }
                },
                error: () => {
                    showNotification("Print audit failed.", "error");
                    notifyComplete();
                }
            });
        } else {
            notifyComplete();
        }
    };

    const print_kot = (onComplete = null) => {
        auditAndOpenKotPrint("", onComplete);
    };

    const save_kot = (shouldPrint = false, activeButtonId = "save_kot_btn") => {
        if (kotSaving) {
            return;
        }
        if (order_product_list.length === 0) {
            showNotification("Please add at least one item to the order.", "error");
            return;
        }
        const orderContext = getOrderContext();
        if (requiresTable(orderContext.DELIVERY_MODE) && !orderContext.TABLE_ID) {
            focusOrderField("table_id");
            showNotification("Please select a table before saving dine-in KOT.", "error");
            return;
        }
        if (!validate_waiter_selection()) {
            return;
        }
        if (!validate_order_context()) {
            return;
        }
        if (!validateCartAvailability()) {
            return;
        }
        compactNewOrderLines();
        writeDraft(localStorageKey, order_product_list);
        renderCartTable();
        let submit_data = {};
        submit_data["master"] = Object.assign({}, master, orderContext, {
            VCH_TYPE: "KOT",
            VOUCHER_GROUP: 35,
            VCH_GROUP: 35,
            CATEGORY: "KOT"
        });
        submit_data["order_context"] = orderContext;
        let items = {};
        $.each(order_product_list, function (index, item) {
            applyPriceRule(item);
            applyPaidAddons(item);
            recalculateItemAmounts(item, parseFloat(item.QNTY_BILLED) || 0);
            items[index] = Object.assign({}, item, {
                TABLE_ID: orderContext.TABLE_ID,
                WAITER_ID: orderContext.WAITER_ID,
                MODULE_TYPE: "KOT",
                VCH_TYPE: "KOT",
                VOUCHER_GROUP: 35,
                CATEGORY: "KOT"
            });
            delete items[index].LINE_KEY;
            delete items[index].PAID_ADDONS;
            delete items[index].BASE_MRP;
            delete items[index].BASE_PRICE;
            delete items[index].BASE_PRICE_INCL_TAX;
            delete items[index].BASE_PRICE_EXCL_TAX;
            delete items[index].REGULAR_PRICE_INCL_TAX;
            delete items[index].REGULAR_PRICE_EXCL_TAX;
            delete items[index].RMS_PRICE_RULE_ID;
            delete items[index].RMS_PRICE_RULE_NAME;
            delete items[index].DELIVERY_MODE;
            delete items[index].BUYER_NAME;
            delete items[index].BUYER_PHONE_NO;
            delete items[index].DELIVERY_ADDRESS;
            delete items[index].DELIVERY_NOTE;
        });
        submit_data["items"] = items;
        let returningToDashboard = false;
        setKotSaveBusy(true, activeButtonId);
        $.ajax({
            url: "/api/rms_order/submit_order_items",
            type: "POST",
            data: submit_data,
            headers: rmsHeaders(),
            success: (resp) => {
                let json = parseApiResponse(resp);
                let success = parseInt(json.SUCCESS);
                if (success > 0) {
                    let hadMaster = master && parseInt(master.ID, 10) > 0;
                    master = json.RS;
                    if (!hadMaster && master && master.UUID) {
                        writeDraft(localStorageKey, null);
                        writeDraft(orderContextKey, null);
                        localStorageKey = master.UUID;
                        orderContextKey = localStorageKey + ":order_context";
                        writeDraft(orderContextKey, getOrderContext());
                        const newUrl = '/order/update/' + master.UUID;
                        window.history.replaceState({path: newUrl}, '', newUrl);
                    }
                    $("#voucher_no").text(master && master.VCH_NO ? master.VCH_NO : "New");
                    get_order_product_list();
                    load_cancelled_items();
                    const voucherNo = master && master.VCH_NO ? " (" + master.VCH_NO + ")" : "";
                    showNotification("KOT saved successfully" + voucherNo + ".", "success");
                    if (shouldPrint || (rmsSettings.DEFAULT_KOT_PRINT_MODE || "NONE") !== "NONE") {
                        print_kot(() => {
                            setTimeout(() => {
                                window.location.href = '/order/dashboard';
                            }, 1500);
                        });
                    } else {
                        returningToDashboard = true;
                        setTimeout(() => {
                            window.location.href = '/order/dashboard';
                        }, 1000);
                    }
                    return;
                }
                if ((json.MESSAGE || json.MASSAGE) === "INGREDIENT_STOCK_SHORT") {
                    showIngredientShortagePopup(json, "KOT ingredient short");
                    return;
                }
                showNotification(friendlyKotMessage(json.MESSAGE || json.MASSAGE), "error");
            },
            error: () => {
                showNotification("Server error while saving KOT. Please try again.", "error");
            },
            complete: () => {
                if (!returningToDashboard) {
                    setKotSaveBusy(false);
                }
            }
        });
    };

    const submitKotOrder = (shouldPrint) => {
        save_kot(shouldPrint, shouldPrint ? "save_print_kot_btn" : "save_kot_btn");
    };

    // --- SEARCH / FILTERING ---
    const filterCategories = () => {
        const query = $("#rms_category_search").val().trim().toLowerCase();
        let hasMatches = false;
        document.querySelectorAll("#rms_category_list li").forEach(row => {
            const label = row.querySelector(".rms-category-label").textContent;
            const matches = label.toLowerCase().includes(query);
            row.hidden = !matches;
            hasMatches ||= matches;
        });
        $("#rms_category_empty").prop("hidden", hasMatches);
        document.querySelector("#rms_category_picker .modal-body").scrollTop = 0;
    };

    const selectCatalogCategory = (button) => {
        if (button) {
            $('#rms_category_list [aria-pressed="true"]').attr("aria-pressed", "false");
            button.setAttribute("aria-pressed", "true");
            $("#category_status_label").text($(button).find(".rms-category-label").text());
            $("#category_status_count").text($(button).find(".badge").text());
        }
        filterProducts();
    };

    const filterProducts = () => {
        const query = $("#product_search").val().toLowerCase().trim();
        const category = $('#rms_category_list [aria-pressed="true"]').attr("data-category") || "";
        let visibleItems = 0;
        document.querySelectorAll(".product-card-col").forEach(card => {
            const matches = (!category || category === card.dataset.category) && card.dataset.search.includes(query);
            card.hidden = !matches;
            visibleItems += Number(matches);
        });
        $("#catalog_empty").prop("hidden", visibleItems > 0).text(itemMaster.length ? "No menu items match your filters" : "No menu items available");
        document.getElementById("product_grid_container").scrollTop = 0;
    };
</script>
</body>

</html>
