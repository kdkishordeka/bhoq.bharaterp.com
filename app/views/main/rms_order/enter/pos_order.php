<?php
$dashboard_url = isset($data["dashboard_url"]) && trim(strval($data["dashboard_url"])) !== "" ? trim(strval($data["dashboard_url"])) : "order/dashboard";
$hotelFood = !empty($data["hotelFood"]);
$hotelRooms = isset($data["hotelRooms"]) && is_array($data["hotelRooms"]) ? $data["hotelRooms"] : [];
$hotelRoom = isset($data["hotelRoom"]) && is_array($data["hotelRoom"]) ? $data["hotelRoom"] : [];
$hotelFoodBridge = isset($data["hotelFoodBridge"]) && is_array($data["hotelFoodBridge"]) ? $data["hotelFoodBridge"] : [];
$selectedMenu = isset($data["selectedMenu"]) && is_array($data["selectedMenu"]) ? $data["selectedMenu"] : [];
$voucher_setup = isset($data["voucher_setup"]) && is_array($data["voucher_setup"]) ? $data["voucher_setup"] : [];
$master = isset($data["master"]) ? $data["master"] : null;
$products = isset($data["products"]) ? $data["products"] : [];
$table = isset($data["table"]) ? $data["table"] : [];
$tables = isset($data["tables"]) ? $data["tables"] : [];
$users = isset($data["users"]) ? $data["users"] : [];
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

// Initialize arrays
$categoryNames = [];
$subCategoryNames = [];

foreach ($products as $item) {
    // Process categories
    $categoryId = $item['CATEGORY_ID'];
    $categoryName = $item['CATEGORY_NAME'];

    if (!isset($categoryNames[$categoryId])) {
        $categoryNames[$categoryId] = [
            'id' => $categoryId,
            'name' => $categoryName
        ];
    }

    // Process subcategories (groups)
    $subCategoryId = $item['GROUP_ID'];
    $subCategoryName = $item['GROUP_NAME'];

    if (!isset($subCategoryNames[$subCategoryId])) {
        $subCategoryNames[$subCategoryId] = [
            'id' => $subCategoryId,
            'name' => $subCategoryName
        ];
    }
}
$productSearchText = function ($product) {
    $fields = [
        "ITEM_NAME",
        "ITEM_CODE",
        "CATEGORY_NAME",
        "GROUP_NAME",
        "BATCH_NO",
        "HSN_CODE"
    ];
    $values = [];
    foreach ($fields as $field) {
        if (isset($product[$field]) && trim($product[$field]) !== "") {
            $values[] = $product[$field];
        }
    }
    return htmlspecialchars(strtolower(implode(" ", $values)), ENT_QUOTES, "UTF-8");
};
$productUnavailable = function ($product) {
    return intval(isset($product["RMS_UNAVAILABLE"]) ? $product["RMS_UNAVAILABLE"] : 0) > 0 || strtoupper(trim(isset($product["RMS_AVAILABILITY_STATUS"]) ? $product["RMS_AVAILABILITY_STATUS"] : "AVAILABLE")) === "UNAVAILABLE";
};
$productAvailabilityAttrs = function ($product) use ($productUnavailable) {
    return 'data-unavailable="' . ($productUnavailable($product) ? "1" : "0") . '" data-unavailable-reason="' . htmlspecialchars(isset($product["RMS_UNAVAILABLE_REASON"]) ? $product["RMS_UNAVAILABLE_REASON"] : "", ENT_QUOTES, "UTF-8") . '"';
};
$productDisplayPrice = function ($product) use ($data) {
    $mode = strtoupper(trim(isset($data["rmsSettings"]["TAX_CALCULATION_MODE"]) ? $data["rmsSettings"]["TAX_CALCULATION_MODE"] : "INCLUSIVE"));
    $productMode = strtoupper(trim(isset($product["TAX_CAL_TYPE"]) ? $product["TAX_CAL_TYPE"] : "I"));
    $isExclusive = $mode === "EXCLUSIVE" || ($mode === "PRODUCT" && in_array($productMode, ["E", "EXCLUSIVE"], true));
    $override = isset($product["RMS_MENU_PRICE_OVERRIDE"]) ? floatval($product["RMS_MENU_PRICE_OVERRIDE"]) : 0;
    $priceMode = isset($product["RMS_MENU_PRICE_MODE"]) ? strtoupper(trim($product["RMS_MENU_PRICE_MODE"])) : "";
    if ($priceMode === "FIXED" && $override > 0) {
        return $override;
    }
    $vatRate = isset($product["VAT_PERCENTAGE"]) ? $product["VAT_PERCENTAGE"]
        : (isset($product["VAT_TAX_PERCENTAGE"]) ? $product["VAT_TAX_PERCENTAGE"] : 0);
    $taxRate = array_sum(RmsCalculationService::taxRates(
        isset($product["TAX_PERCENTAGE"]) ? $product["TAX_PERCENTAGE"] : 0,
        isset($product["GST_PERCENTAGE"]) ? $product["GST_PERCENTAGE"] : 0,
        $vatRate,
        isset($product["CESS_PERCENTAGE"]) ? $product["CESS_PERCENTAGE"] : 0
    ));
    $priceWithTax = max(0, floatval(isset($product["PRICE_WITH_TAX_SU"]) ? $product["PRICE_WITH_TAX_SU"] : 0))
        ?: max(0, floatval(isset($product["PRICE_INCL_TAX"]) ? $product["PRICE_INCL_TAX"] : 0));
    $priceWithoutTax = max(0, floatval(isset($product["PRICE_WITHOUT_TAX_SU"]) ? $product["PRICE_WITHOUT_TAX_SU"] : 0))
        ?: max(0, floatval(isset($product["PRICE_EXCL_TAX"]) ? $product["PRICE_EXCL_TAX"] : 0));
    if ($priceWithTax <= 0) {
        $priceWithTax = $priceWithoutTax > 0 ? $priceWithoutTax * (1 + $taxRate / 100)
            : (max(0, floatval(isset($product["PRICE"]) ? $product["PRICE"] : 0))
                ?: max(0, floatval(isset($product["MRP_SU"]) ? $product["MRP_SU"] : 0)));
    }
    return $isExclusive ? ($priceWithoutTax ?: RmsCalculationService::exclusiveFromInclusive($priceWithTax, $taxRate)) : $priceWithTax;
};
require view_path . "/global/pos_header.php";
?>
<link rel="stylesheet" href="/assets/css/rms-module.css">
<style>
    body.hide-menu-images .product-info {
        padding-top: 25px !important;
    }
    body.hide-menu-images .product-info .pro-img img {
        display: none !important;
    }
    body.hide-menu-images .product-info .pro-img {
        min-height: 0 !important;
        height: 0 !important;
        margin: 0 !important;
        position: static !important;
    }
    body.hide-menu-images .product-info .pro-img .availability-badge {
        position: absolute !important;
        top: 8px !important;
        left: 8px !important;
        right: auto !important;
        margin: 0 !important;
        z-index: 2;
    }
    body.hide-menu-images .product-info .pro-img span {
        position: absolute !important;
        top: 8px !important;
        right: 8px !important;
        margin: 0 !important;
        z-index: 2;
    }
    .updating {
        cursor: wait !important;
        opacity: 0.7 !important;
        pointer-events: none;
    }

    .product-info.updating {
        background-color: #f8f9fa !important;
    }

    .inc.updating, .dec.updating {
        background-color: #e9ecef !important;
    }

    .modifier-note {
        margin-top: 4px;
        color: #6b7280;
        line-height: 1.35;
        white-space: normal;
    }

    .modifier-chip {
        margin: 0 6px 6px 0;
    }

    .order-mode-toggle .btn {
        padding-left: 8px;
        padding-right: 8px;
        font-size: 12px;
        white-space: nowrap;
    }

    .delivery-only {
        display: none;
    }

    .order-context-summary {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: #f8fafc;
        padding: 8px 10px;
    }

    .order-context-summary .summary-text {
        min-width: 0;
    }

    .order-context-fields {
        display: none;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: #fff;
        margin-top: 8px;
        padding: 10px;
    }

    .product-info.item-unavailable {
        opacity: 0.62;
        border-color: #f1b5b5;
        background: #fff7f7;
    }

    .product-info.item-unavailable .inc {
        pointer-events: none;
        opacity: 0.45;
    }

    .availability-badge {
        position: absolute;
        left: 8px;
        top: 8px;
        z-index: 2;
    }

    .offline-item-cache-badge {
        display: none;
        border: 1px solid #dbe4f0;
        border-radius: 8px;
        background: #f8fafc;
        color: #475569;
        padding: 8px 10px;
        line-height: 1.25;
    }

    .offline-item-cache-badge.is-offline {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border-color: #fed7aa;
        background: #fff7ed;
        color: #9a3412;
    }

    .offline-item-cache-badge.is-synced {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .rms-pos-category-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 6px;
        background: #f1eaf8;
        color: #2d0160;
        font-size: 20px;
        line-height: 1;
    }

    .pos-category5 li.active .rms-pos-category-icon {
        background: #2d0160;
        color: #fff;
    }
</style>
<div class="page-wrapper pos-pg-wrapper ms-0">
    <div class="content pos-design p-0">
        <div class="row pos-wrapper">
            <!-- Products -->
            <div class="col-md-12 col-lg-7 col-xl-8 d-flex">
                <div class="pos-categories tabs_wrapper p-0 flex-fill">
                    <div class="content-wrap">
                        <div class="tab-wrap">
                            <ul class="tabs owl-carousel pos-category5">
                                <li id="all" class="active">
                                    <i class="ti ti-category rms-pos-category-icon" aria-hidden="true"></i>
                                    <h6><a href="javascript:void(0);">All</a></h6>
                                </li>
                                <?php foreach ($subCategoryNames as $subCategoryName) { ?>
                                    <?php $subCategoryLabel = htmlspecialchars(strval($subCategoryName['name']), ENT_QUOTES, "UTF-8"); ?>
                                    <li id="sub_category_<?= intval($subCategoryName['id']) ?>">
                                        <i class="ti ti-tools-kitchen-2 rms-pos-category-icon" data-category-icon="<?= $subCategoryLabel ?>" aria-hidden="true"></i>
                                        <h6><a href="javascript:void(0);"><?= $subCategoryLabel ?></a></h6>
                                    </li>
                                <?php } ?>
                                <?php foreach ($categoryNames as $categoryName) { ?>
                                    <?php $categoryLabel = htmlspecialchars(strval($categoryName['name']), ENT_QUOTES, "UTF-8"); ?>
                                    <li id="category_<?= intval($categoryName['id']) ?>">
                                        <i class="ti ti-tools-kitchen-2 rms-pos-category-icon" data-category-icon="<?= $categoryLabel ?>" aria-hidden="true"></i>
                                        <h6><a href="javascript:void(0);"><?= $categoryLabel ?></a></h6>
                                    </li>
                                <?php } ?>
                            </ul>
                        </div>
                        <div class="tab-content-wrap">
                            <div class="d-flex align-items-center justify-content-between flex-wrap mb-2">
                                <div class="mb-3">
                                    <h5 class="mb-1">Welcome, <?= Session::getUserName() ?></h5>
                                    <p><?= date("d-M-Y") ?></p>
                                </div>
                                <div class="d-flex align-items-center flex-wrap mb-2">
                                    <div class="input-icon-start search-pos position-relative mb-2 me-3">
                                        <span class="input-icon-addon">
                                            <i class="ti ti-search"></i>
                                        </span>
                                        <input type="text" class="form-control" id="product_search" placeholder="Search Product" autocomplete="off">
                                    </div>
                                    <div class="offline-item-cache-badge mb-2" id="offline_item_cache_badge">
                                        <i class="ti ti-cloud-check"></i>
                                        <span id="offline_item_cache_text">Item list ready</span>
                                    </div>
                                </div>
                            </div>
                            <div class="pos-products">
                                <div class="tabs_container">
                                    <div  class="tab_content active" data-tab="all">
                                        <div class="row g-3">
                                            <?php foreach ($products as $product) { ?>
                                                <div class="col-sm-6 col-md-6 col-lg-6 col-xl-4 col-xxl-3 product-card-col">
                                                    <div class="product-info card mb-0 <?= $productUnavailable($product) ? "item-unavailable" : "" ?>" id="<?= $product["ID"] ?>" data-search="<?= $productSearchText($product) ?>" <?= $productAvailabilityAttrs($product) ?>>
                                                        <a href="javascript:void(0);" class="pro-img">
                                                            <img src="<?= $product["IMAGE"] == "" ? "/assets/img/products/pos-product-01.png" : $product["IMAGE"] ?>" alt="<?= $product['ITEM_NAME']; ?>" style="height: 250px">
                                                            <?php if ($productUnavailable($product)) { ?><span class="badge bg-danger availability-badge">Unavailable</span><?php } ?>
                                                            <span><i class="ti ti-circle-check-filled"></i></span>
                                                        </a>
                                                        <h6 class="cat-name"><a href="javascript:void(0);"><?= $product['CATEGORY_NAME']; ?></a></h6>
                                                        <h6 class="product-name"><a href="javascript:void(0);"><?= $product['ITEM_NAME']; ?></a></h6>
                                                        <div class="d-flex align-items-center justify-content-between price">
                                                            <p class="text-gray-9 mb-0"><?= Session::getCurrencySymble() ?><?= number_format($productDisplayPrice($product), 2); ?></p>
                                                            <div class="qty-item m-0">
                                                                <a href="javascript:void(0);" class="dec d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="minus"><i class="ti ti-minus"></i></a>
                                                                <input type="text" class="form-control text-center" name="qty" value="0">
                                                                <a href="javascript:void(0);" class="inc d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="plus"><i class="ti ti-plus"></i></a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>    
                                            <?php } ?>
                                        </div>
                                    </div>
                                    <?php foreach ($subCategoryNames as $subCategoryName) { ?>
                                        <div  class="tab_content" data-tab="sub_category_<?= $subCategoryName['id'] ?>">
                                            <div class="row g-3">
                                                <?php
                                                foreach ($products as $product) {
                                                    if ($subCategoryName['id'] == $product["GROUP_ID"]) {
                                                        ?>
                                                        <div class="col-sm-6 col-md-6 col-lg-6 col-xl-4 col-xxl-3 product-card-col">
                                                            <div class="product-info card mb-0 <?= $productUnavailable($product) ? "item-unavailable" : "" ?>" id="<?= $product["ID"] ?>" data-search="<?= $productSearchText($product) ?>" <?= $productAvailabilityAttrs($product) ?>>
                                                                <a href="javascript:void(0);" class="pro-img">
                                                                    <img src="<?= $product["IMAGE"] == "" ? "/assets/img/products/pos-product-01.png" : $product["IMAGE"] ?>" alt="<?= $product['ITEM_NAME']; ?>" style="height: 250px">
                                                                    <?php if ($productUnavailable($product)) { ?><span class="badge bg-danger availability-badge">Unavailable</span><?php } ?>
                                                                    <span><i class="ti ti-circle-check-filled"></i></span>
                                                                </a>
                                                                <h6 class="cat-name"><a href="javascript:void(0);"><?= $product['CATEGORY_NAME']; ?></a></h6>
                                                                <h6 class="product-name"><a href="javascript:void(0);"><?= $product['ITEM_NAME']; ?></a></h6>
                                                                <div class="d-flex align-items-center justify-content-between price">
                                                                    <p class="text-gray-9 mb-0"><?= Session::getCurrencySymble() ?><?= number_format($productDisplayPrice($product), 2); ?></p>
                                                                    <div class="qty-item m-0">
                                                                        <a href="javascript:void(0);" class="dec d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="minus"><i class="ti ti-minus"></i></a>
                                                                        <input type="text" class="form-control text-center" name="qty" value="0">
                                                                        <a href="javascript:void(0);" class="inc d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="plus"><i class="ti ti-plus"></i></a>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>    
                                                        <?php
                                                    }
                                                }
                                                ?>
                                            </div>
                                        </div>
                                        <?php
                                    }
                                    foreach ($categoryNames as $categoryName) {
                                        ?>
                                        <div  class="tab_content" data-tab="category_<?= $categoryName['id'] ?>">
                                            <div class="row g-3">
                                                <?php
                                                foreach ($products as $product) {
                                                    if ($categoryName['id'] == $product["CATEGORY_ID"]) {
                                                        ?>
                                                        <div class="col-sm-6 col-md-6 col-lg-6 col-xl-4 col-xxl-3 product-card-col">
                                                            <div class="product-info card mb-0 <?= $productUnavailable($product) ? "item-unavailable" : "" ?>" id="<?= $product["ID"] ?>" data-search="<?= $productSearchText($product) ?>" <?= $productAvailabilityAttrs($product) ?>>
                                                                <a href="javascript:void(0);" class="pro-img">
                                                                    <img src="<?= $product["IMAGE"] == "" ? "/assets/img/products/pos-product-01.png" : $product["IMAGE"] ?>" alt="<?= $product['ITEM_NAME']; ?>" style="height: 250px">
                                                                    <?php if ($productUnavailable($product)) { ?><span class="badge bg-danger availability-badge">Unavailable</span><?php } ?>
                                                                    <span><i class="ti ti-circle-check-filled"></i></span>
                                                                </a>
                                                                <h6 class="cat-name"><a href="javascript:void(0);"><?= $product['CATEGORY_NAME']; ?></a></h6>
                                                                <h6 class="product-name"><a href="javascript:void(0);"><?= $product['ITEM_NAME']; ?></a></h6>
                                                                <div class="d-flex align-items-center justify-content-between price">
                                                                    <p class="text-gray-9 mb-0"><?= Session::getCurrencySymble() ?><?= number_format($productDisplayPrice($product), 2); ?></p>
                                                                    <div class="qty-item m-0">
                                                                        <a href="javascript:void(0);" class="dec d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="minus"><i class="ti ti-minus"></i></a>
                                                                        <input type="text" class="form-control text-center" name="qty" value="0">
                                                                        <a href="javascript:void(0);" class="inc d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="plus"><i class="ti ti-plus"></i></a>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>    
                                                        <?php
                                                    }
                                                }
                                                ?>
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
            <!-- Order Details -->
            <div class="col-md-12 col-lg-5 col-xl-4 ps-0 theiaStickySidebar d-lg-flex">
                <aside class="product-order-list bg-secondary-transparent flex-fill" style="padding: 0px;">
                    <div class="card">
                        <div class="card-body">
                            <div class="order-head d-flex align-items-center justify-content-between w-100">
                                <div>
                                    <h3>Order List</h3>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge badge-dark fs-10 fw-medium badge-xs" id="voucher_no"><?= ($master && !empty($master["VCH_NO"])) ? $master["VCH_NO"] : "New" ?></span>
                                </div>
                            </div>
                            <div class="customer-info block-section">
                                <?php if ($hotelFood) { ?>
                                <div class="input-block hotel-food-room-context">
                                    <label class="form-label">Room Service Room <span class="text-danger">*</span></label>
                                    <select class="select" id="hotel_booking_room_id">
                                        <option value="">Select occupied room</option>
                                        <?php foreach ($hotelRooms as $roomRow) { ?>
                                            <?php
                                            $roomLabel = trim(strval(isset($roomRow["ROOM_NUMBER"]) ? $roomRow["ROOM_NUMBER"] : ""));
                                            $guestLabel = trim(strval(isset($roomRow["CUSTOMER_NAME"]) ? $roomRow["CUSTOMER_NAME"] : ""));
                                            $bookingLabel = trim(strval(isset($roomRow["BOOKING_CODE"]) ? $roomRow["BOOKING_CODE"] : ""));
                                            $roomSelected = intval(isset($hotelRoom["ID"]) ? $hotelRoom["ID"] : 0) === intval(isset($roomRow["ID"]) ? $roomRow["ID"] : 0);
                                            ?>
                                            <option value="<?= intval($roomRow["ID"]) ?>" <?= $roomSelected ? "selected" : "" ?> data-booking-id="<?= intval(isset($roomRow["BOOKING_ID"]) ? $roomRow["BOOKING_ID"] : 0) ?>" data-room-id="<?= intval(isset($roomRow["ROOM_ID"]) ? $roomRow["ROOM_ID"] : 0) ?>" data-room-number="<?= htmlspecialchars($roomLabel, ENT_QUOTES, "UTF-8") ?>" data-guest-name="<?= htmlspecialchars($guestLabel, ENT_QUOTES, "UTF-8") ?>">
                                                <?= htmlspecialchars($roomLabel !== "" ? "Room " . $roomLabel : "Room #" . intval($roomRow["ID"]), ENT_QUOTES, "UTF-8") ?><?= $guestLabel !== "" ? " - " . htmlspecialchars($guestLabel, ENT_QUOTES, "UTF-8") : "" ?><?= $bookingLabel !== "" ? " (" . htmlspecialchars($bookingLabel, ENT_QUOTES, "UTF-8") . ")" : "" ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                    <small class="text-muted d-block mt-1">The KOT will be linked to this occupied room for folio posting.</small>
                                </div>
                                <?php } ?>
                                <div class="input-block restaurant-table-context <?= $hotelFood ? "d-none" : "" ?>">
                                    <select class="select" id="table_id" <?= ($master && !empty($master["ID"])) ? "disabled" : "" ?>>
                                        <option value="">Select Table</option>
                                        <?php foreach ($tables as $t) { ?>
                                            <?php $isSelected = ($master && !empty($master["ID"])) ? intval($master["TABLE_ID"]) === intval($t["ID"]) : intval($t["ID"]) === intval(isset($table["ID"]) ? $table["ID"] : 0); ?>
                                            <option value="<?= $t["ID"] ?>" <?= $isSelected ? 'selected' : '' ?>><?= $t["TABLE_NAME"] ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="input-block restaurant-waiter-context <?= $hotelFood ? "d-none" : "" ?>">
                                    <label class="form-label">Waiter <span class="text-danger">*</span></label>
                                    <select class="select" id="waiter_id">
                                        <option value="0">Select Waiter</option>
                                        <?php foreach ($users as $user) { ?>
                                            <option value="<?= $user["ID"] ?>" <?= intval($selectedWaiterId) === intval($user["ID"]) ? 'selected' : '' ?>><?= $user["NAME"] ?></option>
                                        <?php } ?>
                                    </select>
                                    <?php if ((!$master || empty($master["ID"])) && intval($activeTableWaiterId) > 0) { ?>
                                        <small class="text-muted d-block mt-1">Auto assigned from this table's active KOT.</small>
                                    <?php } ?>
                                </div>
                                <div class="input-block">
                                    <label class="form-label">Order Mode</label>
                                    <?php $deliveryMode = $master && isset($master["DELIVERY_MODE"]) && trim($master["DELIVERY_MODE"]) !== "" ? $master["DELIVERY_MODE"] : "DINE_IN"; ?>
                                    <div class="btn-group w-100 order-mode-toggle <?= $hotelFood ? "d-none" : "" ?>" role="group" aria-label="Order mode">
                                        <input type="radio" class="btn-check" name="delivery_mode" id="mode_dine_in" value="DINE_IN" <?= $deliveryMode === "DINE_IN" ? "checked" : "" ?>>
                                        <label class="btn btn-outline-primary rms-outline-button" for="mode_dine_in"><i class="ti ti-tools-kitchen-2 me-1"></i>Dine-in</label>
                                        <input type="radio" class="btn-check" name="delivery_mode" id="mode_takeaway" value="TAKEAWAY" <?= $deliveryMode === "TAKEAWAY" ? "checked" : "" ?>>
                                        <label class="btn btn-outline-primary rms-outline-button" for="mode_takeaway"><i class="ti ti-shopping-bag me-1"></i>Takeaway</label>
                                        <input type="radio" class="btn-check" name="delivery_mode" id="mode_delivery" value="DELIVERY" <?= $deliveryMode === "DELIVERY" ? "checked" : "" ?>>
                                        <label class="btn btn-outline-primary rms-outline-button" for="mode_delivery"><i class="ti ti-truck-delivery me-1"></i>Delivery</label>
                                    </div>
                                    <?php if ($hotelFood) { ?>
                                        <div class="alert alert-info py-2 px-3 mb-0"><i class="ti ti-bed me-1"></i>Room Service / KOT</div>
                                    <?php } ?>
                                    <div class="order-context-summary mt-2" id="order_context_summary">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div class="summary-text">
                                                <div class="fw-semibold small" id="order_context_summary_title">Dine-in</div>
                                                <div class="text-muted fs-12" id="order_context_summary_detail">Covers not set</div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-primary flex-shrink-0" id="edit_order_context_btn"><i class="ti ti-edit me-1"></i>Edit</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="order-context-fields" id="order_context_fields">
                                    <div class="input-block mb-2 dine-in-only">
                                        <label class="form-label">Covers <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="guest_count" min="1" step="1" placeholder="Guests" value="<?= $initialGuestCount ?>">
                                    </div>
                                    <div class="input-block mb-2">
                                        <label class="form-label">Customer</label>
                                        <input type="text" class="form-control" id="buyer_name" placeholder="Customer name" value="<?= $master ? htmlspecialchars($master["BUYER_NAME"], ENT_QUOTES, "UTF-8") : "" ?>">
                                    </div>
                                    <div class="input-block mb-2">
                                        <label class="form-label">Phone <span class="delivery-required text-danger">*</span></label>
                                        <input type="text" class="form-control" id="buyer_phone_no" placeholder="Customer phone" value="<?= $master ? htmlspecialchars($master["BUYER_PHONE_NO"], ENT_QUOTES, "UTF-8") : "" ?>">
                                    </div>
                                    <div class="input-block mb-2 delivery-only">
                                        <label class="form-label">Delivery Address <span class="text-danger">*</span></label>
                                        <textarea class="form-control" id="delivery_address" rows="2" placeholder="Delivery address"><?= $master ? htmlspecialchars($master["DELIVERY_ADDRESS"], ENT_QUOTES, "UTF-8") : "" ?></textarea>
                                    </div>
                                    <div class="input-block mb-0">
                                        <label class="form-label">Order Note</label>
                                        <textarea class="form-control" id="delivery_note" rows="2" placeholder="Pickup time, rider note, delivery instruction"><?= $master ? htmlspecialchars($master["DELIVERY_NOTE"], ENT_QUOTES, "UTF-8") : "" ?></textarea>
                                    </div>
                                    <div class="input-block mb-0 online-charge">
                                        <label class="form-label">Delivery / Packing Charge</label>
                                        <input type="number" class="form-control" id="extra_charge" min="0" step="0.01" placeholder="0.00" value="<?= $master && isset($master["EXTRA_CHARGE"]) ? floatval($master["EXTRA_CHARGE"]) : 0 ?>">
                                    </div>
                                    <div class="row gx-2 online-meta">
                                        <div class="col-6 input-block mb-2">
                                            <label class="form-label">Order Source</label>
                                            <select class="form-select" id="order_source">
                                                <?php $orderSource = $master && isset($master["ORDER_SOURCE"]) && trim($master["ORDER_SOURCE"]) !== "" ? $master["ORDER_SOURCE"] : "Direct"; ?>
                                                <?php foreach (array("Direct", "Phone", "Website", "Swiggy", "Zomato", "WhatsApp", "Other") as $sourceName) { ?>
                                                    <option value="<?= $sourceName ?>" <?= $orderSource === $sourceName ? "selected" : "" ?>><?= $sourceName ?></option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                        <div class="col-6 input-block mb-2">
                                            <label class="form-label">Order Ref</label>
                                            <input type="text" class="form-control" id="order_reff" placeholder="App / token / phone ref" value="<?= $master && isset($master["ORDER_REFF"]) ? htmlspecialchars($master["ORDER_REFF"], ENT_QUOTES, "UTF-8") : "" ?>">
                                        </div>
                                        <div class="col-6 input-block mb-2">
                                            <label class="form-label">Payment Status</label>
                                            <?php $onlinePaymentStatus = $master && isset($master["ONLINE_PAYMENT_STATUS"]) && trim($master["ONLINE_PAYMENT_STATUS"]) !== "" ? $master["ONLINE_PAYMENT_STATUS"] : "UNPAID"; ?>
                                            <select class="form-select" id="online_payment_status">
                                                <?php foreach (array("UNPAID" => "Unpaid", "COD" => "COD", "PAID" => "Paid", "PARTIAL" => "Partial") as $statusValue => $statusLabel) { ?>
                                                    <option value="<?= $statusValue ?>" <?= $onlinePaymentStatus === $statusValue ? "selected" : "" ?>><?= $statusLabel ?></option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                        <div class="col-6 input-block mb-2">
                                            <label class="form-label">Payment Mode</label>
                                            <?php $onlinePaymentMode = $master && isset($master["ONLINE_PAYMENT_MODE"]) ? $master["ONLINE_PAYMENT_MODE"] : ""; ?>
                                            <select class="form-select" id="online_payment_mode">
                                                <?php foreach (array("" => "Select", "CASH" => "Cash", "CARD" => "Card", "UPI" => "UPI", "ONLINE" => "Online", "WALLET" => "Wallet") as $modeValue => $modeLabel) { ?>
                                                    <option value="<?= $modeValue ?>" <?= $onlinePaymentMode === $modeValue ? "selected" : "" ?>><?= $modeLabel ?></option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                        <div class="col-12 input-block mb-0">
                                            <label class="form-label">Payment Reference</label>
                                            <input type="text" class="form-control" id="online_payment_reference" placeholder="UPI / gateway / transaction ref" value="<?= $master && isset($master["ONLINE_PAYMENT_REFERENCE"]) ? htmlspecialchars($master["ONLINE_PAYMENT_REFERENCE"], ENT_QUOTES, "UTF-8") : "" ?>">
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end mt-2">
                                        <button type="button" class="btn btn-sm btn-primary" id="done_order_context_btn"><i class="ti ti-check me-1"></i>Done</button>
                                    </div>
                                </div>
                            </div>
                            <div class="product-added block-section">
                                <div class="head-text d-flex align-items-center justify-content-between mb-3">
                                    <div class="d-flex align-items-center">
                                        <h5 class="me-2">Order Details</h5>
                                        <div class="badge bg-light text-gray-9 fs-12 fw-semibold py-2 border rounded">Items : <span class="text-teal" id="item_count">0</span></div>
                                    </div>
                                    <a href="javascript:void(0);" class="d-flex align-items-center clear-icon fs-10 fw-medium" id="clear_order_items">Clear all</a>
                                </div>
                                <div class="product-wrap">
                                    <div class="empty-cart">
                                        <div class="fs-24 mb-1">
                                            <i class="ti ti-shopping-cart"></i>
                                        </div>
                                        <p class="fw-bold">No Products Selected</p>
                                    </div>
                                    <div class="product-list border-0 p-0">
                                        <div class="table-responsive">
                                            <table class="table table-borderless" id="product_table">
                                                <thead>
                                                    <tr>
                                                        <th class="fw-bold bg-light">Item</th>
                                                        <th class="fw-bold bg-light" style="width: 40px">QTY</th>
                                                        <th class="fw-bold bg-light text-end" style="width: 40px">Rate</th>
                                                        <th class="fw-bold bg-light text-end" style="width: 40px">Amount</th>
                                                    </tr>
                                                </thead>
                                                <tbody>

                                                </tbody>
                                            </table>
                                        </div>
                                    </div>	
                                </div>
                            </div>
                            <div class="cancelled-items block-section d-none" id="cancelled_items_block">
                                <div class="head-text d-flex align-items-center justify-content-between mb-2">
                                    <div class="d-flex align-items-center">
                                        <h6 class="me-2 mb-0">Cancelled Items</h6>
                                        <div class="badge bg-danger-subtle text-danger fs-12 fw-semibold py-1 border rounded"><span id="cancelled_item_count">0</span></div>
                                    </div>
                                    <a href="javascript:void(0);" class="d-flex align-items-center clear-icon fs-10 fw-medium" id="refresh_cancelled_items"><i class="ti ti-refresh me-1"></i>Refresh</a>
                                </div>
                                <div class="border rounded bg-light p-2" id="cancelled_items_list"></div>
                            </div>
                            <div class="order-total bg-total bg-white p-0">
                                <table class="table table-responsive table-borderless">
                                    <tr>
                                        <td class="border-top border-dashed">Items Total</td>
                                        <td class="text-gray-9 text-end border-top border-dashed" id="items_total_payable"><?= Session::getCurrencySymble() ?> 0.00</td>
                                    </tr>
                                    <tr class="online-charge">
                                        <td>Delivery / Packing Charge</td>
                                        <td class="text-gray-9 text-end" id="extra_charge_payable"><?= Session::getCurrencySymble() ?> 0.00</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold border-top border-dashed">Total Payable</td>
                                        <td class="text-gray-9 fw-bold text-end border-top border-dashed" id="total_payable"><?= Session::getCurrencySymble() ?> 0.00</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
            <!-- /Order Details -->
        </div>
        <div class="pos-footer bg-white p-3 border-top">
            <div class="d-flex align-items-center justify-content-end flex-wrap gap-2">
                <?php if ($hotelFood && $master && !empty($master["ID"])) { ?>
                    <a href="javascript:void(0);" class="btn btn-outline-secondary d-flex align-items-center justify-content-center" id="mark_room_food_served_btn"><i class="ti ti-checks me-2"></i>Mark Served</a>
                    <a href="javascript:void(0);" class="btn btn-outline-success d-flex align-items-center justify-content-center" id="post_room_food_folio_btn"><i class="ti ti-file-invoice me-2"></i>Post to Folio</a>
                <?php } ?>
                <a href="javascript:void(0);" class="btn btn-cyan d-flex align-items-center justify-content-center" id="save_kot_btn"><i class="ti ti-cash-banknote me-2"></i>Save KOT</a>
                <a href="javascript:void(0);" class="btn btn-teal d-flex align-items-center justify-content-center" id="save_print_kot_btn"><i class="ti ti-cash-banknote me-2"></i>Save & Print KOT</a>
            </div>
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

<script src="/assets/js/rms-tax.js?v=2"></script>
<script src="/assets/js/rms-category-icons.js"></script>
<script>
    document.querySelectorAll(".rms-pos-category-icon[data-category-icon]").forEach(icon => {
        icon.className = "rms-pos-category-icon " + RmsCategoryIcons.forCategory(icon.dataset.categoryIcon);
    });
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
    let update_qnty = true;
    let itemMaster = <?= json_encode($products) ?>;
    let voucherSetup = <?= json_encode($voucher_setup) ?>;
    let master = <?= json_encode($master) ?>;
    const hotelFood = <?= $hotelFood ? "true" : "false" ?>;
    const hotelRooms = <?= json_encode($hotelRooms) ?>;
    const hotelFoodBridge = <?= json_encode($hotelFoodBridge) ?>;
    const hotelInitialContext = <?= json_encode(array(
        "SERVICE_MODE" => $hotelFood ? "ROOM_SERVICE" : "RESTAURANT",
        "HOTEL_BOOKING_ID" => intval(isset($hotelFoodBridge["BOOKING_ID"]) ? $hotelFoodBridge["BOOKING_ID"] : (isset($hotelRoom["BOOKING_ID"]) ? $hotelRoom["BOOKING_ID"] : 0)),
        "HOTEL_BOOKING_ROOM_ID" => intval(isset($hotelFoodBridge["BOOKING_ROOM_ID"]) ? $hotelFoodBridge["BOOKING_ROOM_ID"] : (isset($hotelRoom["ID"]) ? $hotelRoom["ID"] : 0)),
        "HOTEL_ROOM_ID" => intval(isset($hotelFoodBridge["ROOM_ID"]) ? $hotelFoodBridge["ROOM_ID"] : (isset($hotelRoom["ROOM_ID"]) ? $hotelRoom["ROOM_ID"] : 0)),
        "HOTEL_ROOM_NUMBER" => isset($hotelFoodBridge["ROOM_NUMBER"]) ? $hotelFoodBridge["ROOM_NUMBER"] : (isset($hotelRoom["ROOM_NUMBER"]) ? $hotelRoom["ROOM_NUMBER"] : "")
    )) ?>;
    let localStorageKey = (master && master.ID && master.UUID) ? master.UUID : (hotelFood ? "hotel-food-room-" + (hotelInitialContext.HOTEL_BOOKING_ROOM_ID || 0) : '<?= isset($table["UUID"]) ? $table["UUID"] : "" ?>');
    let orderContextKey = localStorageKey + ":order_context";
    const rmsCompanyId = <?= intval(Session::getCompanyId()) ?>;
    const rmsMenuId = <?= intval(isset($master["RMS_MENU_ID"]) ? $master["RMS_MENU_ID"] : (isset($selectedMenu["ID"]) ? $selectedMenu["ID"] : 0)) ?>;
    const rmsMenuName = <?= json_encode(isset($master["RMS_MENU_NAME"]) ? $master["RMS_MENU_NAME"] : (isset($selectedMenu["NAME"]) ? $selectedMenu["NAME"] : "")) ?>;
    const rmsItemCacheKey = "rms_items_company_" + rmsCompanyId;
    const rmsItemCacheDbName = "rms_pos_offline_cache";
    const rmsItemCacheStore = "item_master";
    let order_product_list = [];
    let kotSaving = false;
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
    const modifierQuickOptions = [
        "No onion",
        "No garlic",
        "Less spicy",
        "Extra spicy",
        "No sugar",
        "Less sugar",
        "Serve later"
    ];
    const courseOptions = ["STARTER", "MAIN", "DESSERT", "DRINKS", "SIDE", "PARCEL"];
    let paidAddonOptions = <?= json_encode(isset($paidAddons) ? $paidAddons : []) ?>;
    const priceRuleOptions = <?= json_encode(isset($data["priceRules"]) && is_array($data["priceRules"]) ? array_values($data["priceRules"]) : []) ?>;
    // Load from localStorage if available
    if (localStorage.getItem(localStorageKey)) {
        try {
            order_product_list = JSON.parse(localStorage.getItem(localStorageKey)) || [];
        } catch (e) {
            order_product_list = [];
        }
    }
    order_product_list = order_product_list.map((item) => {
        if (!item.LINE_KEY) {
            item.LINE_KEY = buildLineKey(item);
        }
        item.COURSE_NAME = normalizeCourseName(item.COURSE_NAME);
        return item;
    });
    let currencySymble = '<?= Session::getCurrencySymble() ?>';
    const showNotification = (message, type = "info") => {
        if (window.toastr && toastr[type]) {
            toastr[type](message, "", {closeButton: true, tapToDismiss: false});
            return;
        }
        alert(message);
    };

    const escapeHtml = (value) => {
        return $("<div>").text(value || "").html();
    };

    const itemCacheSupported = () => "indexedDB" in window;
    const openItemCacheDb = () => {
        return new Promise((resolve, reject) => {
            if (!itemCacheSupported()) {
                reject(new Error("IndexedDB is not supported"));
                return;
            }
            const request = indexedDB.open(rmsItemCacheDbName, 1);
            request.onupgradeneeded = (event) => {
                const db = event.target.result;
                if (!db.objectStoreNames.contains(rmsItemCacheStore)) {
                    db.createObjectStore(rmsItemCacheStore, {keyPath: "key"});
                }
            };
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error || new Error("Item cache open failed"));
        });
    };

    const saveItemMasterCache = (products) => {
        products = Array.isArray(products) ? products : [];
        if (products.length === 0 || !itemCacheSupported()) {
            updateItemCacheBadge();
            return Promise.resolve(false);
        }
        return openItemCacheDb().then(db => new Promise((resolve, reject) => {
                const tx = db.transaction(rmsItemCacheStore, "readwrite");
                tx.objectStore(rmsItemCacheStore).put({
                    key: rmsItemCacheKey,
                    products: products,
                    syncedOn: Date.now()
                });
                tx.oncomplete = () => {
                    db.close();
                    updateItemCacheBadge(products.length, false);
                    resolve(true);
                };
                tx.onerror = () => {
                    db.close();
                    reject(tx.error || new Error("Item cache save failed"));
                };
            })).catch(() => {
            updateItemCacheBadge();
            return false;
        });
    };

    const loadItemMasterCache = () => {
        if (!itemCacheSupported()) {
            return Promise.resolve(null);
        }
        return openItemCacheDb().then(db => new Promise((resolve, reject) => {
                const tx = db.transaction(rmsItemCacheStore, "readonly");
                const request = tx.objectStore(rmsItemCacheStore).get(rmsItemCacheKey);
                request.onsuccess = () => {
                    db.close();
                    resolve(request.result || null);
                };
                request.onerror = () => {
                    db.close();
                    reject(request.error || new Error("Item cache read failed"));
                };
            })).catch(() => null);
    };

    const updateItemCacheBadge = (count = 0, offline = !navigator.onLine) => {
        const badge = $("#offline_item_cache_badge");
        const label = $("#offline_item_cache_text");
        if (!badge.length) {
            return;
        }
        badge.removeClass("is-offline is-synced");
        if (offline) {
            badge.addClass("is-offline");
            label.text(count > 0 ? "Offline item list: " + count + " items" : "Offline mode");
            return;
        }
        if (count > 0) {
            badge.addClass("is-synced");
            label.text("Item list cached: " + count + " items");
    }
    };

    const productSearchText = (product) => {
        return normalizeSearchText([
            product.ITEM_NAME,
            product.ITEM_CODE,
            product.CATEGORY_NAME,
            product.GROUP_NAME,
            product.BATCH_NO,
            product.HSN_CODE
        ].filter(Boolean).join(" "));
    };

    const productUnavailableState = (product) => {
        return parseInt(product.RMS_UNAVAILABLE || 0) > 0 || (product.RMS_AVAILABILITY_STATUS || "AVAILABLE").toString().toUpperCase() === "UNAVAILABLE";
    };

    const getProductDisplayPrice = product => product ? RmsTax.productPrices(product, rmsSettings.TAX_CALCULATION_MODE).price : 0;

    const refreshProductCardPrices = () => {
        if (!Array.isArray(itemMaster))
            return;
        itemMaster.forEach(product => {
            const id = parseInt(product.ID || 0);
            if (id > 0) {
                const displayPrice = getProductDisplayPrice(product).toFixed(2);
                $(`.product-info#${id} .price p`).text(currencySymble + displayPrice);
                $(`.product-info#${id}`).find(".fs-13").text(currencySymble + " " + displayPrice);
            }
        });
    };

    const renderOfflineProductCard = (product) => {
        const unavailable = productUnavailableState(product);
        const image = product.IMAGE && product.IMAGE !== "" ? product.IMAGE : "/assets/img/products/pos-product-01.png";
        const price = getProductDisplayPrice(product).toFixed(2);
        return `
            <div class="col-sm-6 col-md-6 col-lg-6 col-xl-4 col-xxl-3 product-card-col">
                <div class="product-info card mb-0 ${unavailable ? "item-unavailable" : ""}" id="${parseInt(product.ID || 0)}" data-search="${escapeHtml(productSearchText(product))}" data-unavailable="${unavailable ? "1" : "0"}" data-unavailable-reason="${escapeHtml(product.RMS_UNAVAILABLE_REASON || "")}">
                    <a href="javascript:void(0);" class="pro-img">
                        <img src="${escapeHtml(image)}" alt="${escapeHtml(product.ITEM_NAME || "Item")}" style="height: 250px">
                        ${unavailable ? '<span class="badge bg-danger availability-badge">Unavailable</span>' : ''}
                        <span><i class="ti ti-circle-check-filled"></i></span>
                    </a>
                    <h6 class="cat-name"><a href="javascript:void(0);">${escapeHtml(product.CATEGORY_NAME || "-")}</a></h6>
                    <h6 class="product-name"><a href="javascript:void(0);">${escapeHtml(product.ITEM_NAME || "Item")}</a></h6>
                    <div class="d-flex align-items-center justify-content-between price">
                        <p class="text-gray-9 mb-0">${currencySymble}${price}</p>
                        <div class="qty-item m-0">
                            <a href="javascript:void(0);" class="dec d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="minus"><i class="ti ti-minus"></i></a>
                            <input type="text" class="form-control text-center" name="qty" value="0">
                            <a href="javascript:void(0);" class="inc d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="plus"><i class="ti ti-plus"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        `;
    };

    const uniqueProductGroups = (products, idKey, nameKey) => {
        const map = {};
        products.forEach(product => {
            const id = parseInt(product[idKey] || 0);
            if (id > 0 && !map[id]) {
                map[id] = {id: id, name: product[nameKey] || "-"};
            }
        });
        return Object.keys(map).map(key => map[key]);
    };

    const setupOfflineProductTabs = () => {
        $(document).off("click.rmsOfflineTabs", ".tabs_wrapper ul.tabs li").on("click.rmsOfflineTabs", ".tabs_wrapper ul.tabs li", function () {
            activateProductTab($(this).attr("id"));
            filter_products();
        });
    };

    const renderProductMasterFromCache = (products) => {
        products = Array.isArray(products) ? products : [];
        if (products.length === 0) {
            return;
        }
        itemMaster = products;
        const categories = uniqueProductGroups(products, "CATEGORY_ID", "CATEGORY_NAME");
        const groups = uniqueProductGroups(products, "GROUP_ID", "GROUP_NAME");
        const tabList = $(".tabs_wrapper ul.tabs").first();
        const container = $(".tabs_wrapper .tabs_container").first();
        tabList.html(`
            <li id="all" class="active">
                <i class="ti ti-category rms-pos-category-icon" aria-hidden="true"></i>
                <h6><a href="javascript:void(0);">All</a></h6>
            </li>
        `);
        groups.forEach(group => {
            tabList.append(`
                <li id="sub_category_${group.id}">
                    <i class="${RmsCategoryIcons.forCategory(group.name)} rms-pos-category-icon" aria-hidden="true"></i>
                    <h6><a href="javascript:void(0);">${escapeHtml(group.name)}</a></h6>
                </li>
            `);
        });
        categories.forEach(category => {
            tabList.append(`
                <li id="category_${category.id}">
                    <i class="${RmsCategoryIcons.forCategory(category.name)} rms-pos-category-icon" aria-hidden="true"></i>
                    <h6><a href="javascript:void(0);">${escapeHtml(category.name)}</a></h6>
                </li>
            `);
        });
        container.html(`
            <div class="tab_content active" data-tab="all">
                <div class="row g-3">${products.map(renderOfflineProductCard).join("")}</div>
            </div>
        `);
        groups.forEach(group => {
            container.append(`
                <div class="tab_content" data-tab="sub_category_${group.id}">
                    <div class="row g-3">${products.filter(product => parseInt(product.GROUP_ID || 0) === group.id).map(renderOfflineProductCard).join("")}</div>
                </div>
            `);
        });
        categories.forEach(category => {
            container.append(`
                <div class="tab_content" data-tab="category_${category.id}">
                    <div class="row g-3">${products.filter(product => parseInt(product.CATEGORY_ID || 0) === category.id).map(renderOfflineProductCard).join("")}</div>
                </div>
            `);
        });
        setupOfflineProductTabs();
        filter_products();
        refreshAllProductBadgeQty();
    };

    const initOfflineItemMaster = () => {
        if (Array.isArray(itemMaster) && itemMaster.length > 0) {
            saveItemMasterCache(itemMaster);
            return;
        }
        loadItemMasterCache().then(cache => {
            const cachedProducts = cache && Array.isArray(cache.products) ? cache.products : [];
            if (cachedProducts.length > 0) {
                renderProductMasterFromCache(cachedProducts);
                updateItemCacheBadge(cachedProducts.length, true);
                showNotification("Loaded offline item list.", "info");
            } else if (!navigator.onLine) {
                updateItemCacheBadge(0, true);
                showNotification("No offline item list found. Open POS once while online to cache items.", "error");
            }
        });
    };

    window.addEventListener("online", () => updateItemCacheBadge(Array.isArray(itemMaster) ? itemMaster.length : 0, false));
    window.addEventListener("offline", () => updateItemCacheBadge(Array.isArray(itemMaster) ? itemMaster.length : 0, true));

    const productByPricingId = (pricingId) => itemMaster.find(item => parseInt(item.ID) === parseInt(pricingId));
    const isProductUnavailable = (product) => {
        return !!product && (parseInt(product.RMS_UNAVAILABLE || 0) > 0 || (product.RMS_AVAILABILITY_STATUS || "AVAILABLE").toString().toUpperCase() === "UNAVAILABLE");
    };
    const unavailableReason = (product) => {
        return product && product.RMS_UNAVAILABLE_REASON ? " Reason: " + product.RMS_UNAVAILABLE_REASON : "";
    };
    const showUnavailableProductMessage = (product) => {
        showNotification((product && product.ITEM_NAME ? product.ITEM_NAME : "This item") + " is unavailable." + unavailableReason(product), "error");
    };
    const unavailableCartItems = () => {
        return order_product_list.filter(item => parseInt(item.ID || 0) <= 0 && isProductUnavailable(productByPricingId(item.PRICING_ID)));
    };
    const validateCartAvailability = () => {
        const unavailable = unavailableCartItems();
        if (unavailable.length === 0) {
            return true;
        }
        const names = [...new Set(unavailable.map(item => item.ITEM_NAME || "Item"))].slice(0, 3).join(", ");
        showNotification("Remove unavailable item before saving: " + names, "error");
        return false;
    };

    const formatModifierNote = (value) => {
        const escaped = escapeHtml(value || "").replace(/\n/g, "<br>");
        return escaped ? `<div class="modifier-note small"><i class="ti ti-tools-kitchen-2 me-1"></i>${escaped}</div>` : "";
    };
    function normalizeCourseName(course) {
        course = (course || "MAIN").toString().trim().toUpperCase();
        return courseOptions.indexOf(course) >= 0 ? course : "MAIN";
    }
    function courseLabel(course) {
        const labels = {STARTER: "Starter", MAIN: "Main", DESSERT: "Dessert", DRINKS: "Drinks", SIDE: "Side", PARCEL: "Parcel"};
        return labels[normalizeCourseName(course)] || "Main";
    }
    const courseBadge = (course) => {
        return `<span class="badge bg-light text-dark mt-1"><i class="ti ti-tools-kitchen-2 me-1"></i>${escapeHtml(courseLabel(course))}</span>`;
    };
    function buildLineKey(item) {
        if (item && item.LINE_KEY) {
            return item.LINE_KEY;
        }
        if (item && parseInt(item.ID) > 0) {
            return "saved-" + item.ID;
        }
        return "line-" + Date.now() + "-" + Math.random().toString(36).slice(2, 9);
    }
    const toNumber = (value) => {
        const parsed = parseFloat(value);
        return isNaN(parsed) ? 0 : parsed;
    };
    const formatMoney = (value) => {
        return toNumber(value).toFixed(2);
    };
    const formatUnixDateTime = (timestamp) => {
        let time = parseInt(timestamp || 0);
        if (time <= 0) {
            return "-";
        }
        if (time > 9999999999) {
            time = Math.floor(time / 1000);
        }
        return new Date(time * 1000).toLocaleString([], {day: "2-digit", month: "short", hour: "2-digit", minute: "2-digit"});
    };
    const normalizePaidAddonOption = (option) => {
        return {
            id: parseInt(option.ID || option.id || 0) || 0,
            label: (option.ADDON_NAME || option.label || "").toString().trim(),
            amount: toNumber(option.AMOUNT || option.amount),
            itemId: parseInt(option.ITEM_ID || option.itemId || 0) || 0,
            pricingId: parseInt(option.PRICING_ID || option.pricingId || 0) || 0,
            sortOrder: parseInt(option.SORT_ORDER || option.sortOrder || 0) || 0
        };
    };
    paidAddonOptions = Array.isArray(paidAddonOptions) ? paidAddonOptions
            .map(normalizePaidAddonOption)
            .filter(option => option.label !== "" && option.amount > 0) : [];
    const getPaidAddonOptionsForItem = (item) => {
        return paidAddonOptions.filter(option => {
            if (option.pricingId > 0) {
                return parseInt(item.PRICING_ID) === option.pricingId;
            }
            if (option.itemId > 0) {
                return parseInt(item.ITEM_ID) === option.itemId;
            }
            return true;
        });
    };
    const normalizePaidAddons = (addons) => {
        return Array.isArray(addons) ? addons
                .map(addon => ({
                        label: (addon.label || "").toString().trim(),
                        amount: toNumber(addon.amount)
                    }))
                .filter(addon => addon.label !== "" && addon.amount > 0) : [];
    };
    const parsePaidAddonsFromDescription = (description) => {
        return (description || "")
                .split("\n")
                .map(line => line.trim().match(/^\[Add-on\]\s+(.+)\s+\+([0-9]+(?:\.[0-9]+)?)$/))
                .filter(match => match)
                .map(match => ({label: match[1].trim(), amount: toNumber(match[2])}));
    };
    const paidAddonTotal = (item) => {
        return normalizePaidAddons(item.PAID_ADDONS).reduce((sum, addon) => sum + addon.amount, 0);
    };
    const getTaxExclusiveAmount = (amount, item) => RmsTax.exclusiveFromInclusive(amount, RmsTax.rates(item).total);
    const applyPriceRule = item => {
        ensureLinePricingDefaults(item);
        const mode = getOrderContext().DELIVERY_MODE;
        RmsTax.applyLinePriceRule(item, productByPricingId(item.PRICING_ID), rmsSettings, priceRuleOptions, mode);
    };
    const refreshRulePricing = () => {
        order_product_list.forEach(item => {
            applyPriceRule(item);
            applyPaidAddons(item);
            recalculateItemAmounts(item, parseFloat(item.QNTY_BILLED) || 0);
        });
        localStorage.setItem(localStorageKey, JSON.stringify(order_product_list));
    };
    const stripPaidAddonNoteLines = (value) => {
        return (value || "")
                .split("\n")
                .filter(line => !line.trim().startsWith("[Add-on]"))
                .join("\n")
                .trim();
    };
    const syncPaidAddonDescription = (item) => {
        const baseNote = stripPaidAddonNoteLines(item.DESCRIPTION || "");
        const addonLines = normalizePaidAddons(item.PAID_ADDONS)
                .map(addon => `[Add-on] ${addon.label} +${formatMoney(addon.amount)}`);
        item.DESCRIPTION = [baseNote].concat(addonLines).filter(line => line !== "").join("\n");
    };
    const ensureLinePricingDefaults = (item) => {
        if (!item.LINE_KEY) {
            item.LINE_KEY = buildLineKey(item);
        }
        if (!Array.isArray(item.PAID_ADDONS) || item.PAID_ADDONS.length === 0) {
            const parsedAddons = parsePaidAddonsFromDescription(item.DESCRIPTION);
            if (parsedAddons.length > 0) {
                item.PAID_ADDONS = parsedAddons;
            }
        }
        item.PAID_ADDONS = normalizePaidAddons(item.PAID_ADDONS);
        const addonTotal = paidAddonTotal(item);
        const addonExclTax = getTaxExclusiveAmount(addonTotal, item);

        const isExclusive = RmsTax.itemIsExclusive(item, rmsSettings.TAX_CALCULATION_MODE);

        if (item.BASE_PRICE_INCL_TAX === undefined || item.BASE_PRICE_INCL_TAX === null || item.BASE_PRICE_INCL_TAX === "") {
            item.BASE_PRICE_INCL_TAX = Math.max(0, toNumber(item.PRICE_INCL_TAX || item.PRICE) - addonTotal);
        }
        if (item.BASE_PRICE_EXCL_TAX === undefined || item.BASE_PRICE_EXCL_TAX === null || item.BASE_PRICE_EXCL_TAX === "") {
            item.BASE_PRICE_EXCL_TAX = Math.max(0, toNumber(item.PRICE_EXCL_TAX || (isExclusive ? item.PRICE : getTaxExclusiveAmount(item.BASE_PRICE_INCL_TAX, item))) - addonExclTax);
        }
        if (item.BASE_PRICE === undefined || item.BASE_PRICE === null || item.BASE_PRICE === "") {
            item.BASE_PRICE = isExclusive ? item.BASE_PRICE_EXCL_TAX : item.BASE_PRICE_INCL_TAX;
        }
        if (item.BASE_MRP === undefined || item.BASE_MRP === null || item.BASE_MRP === "") {
            item.BASE_MRP = Math.max(0, toNumber(item.MRP) - addonTotal);
        }
        if (item.REGULAR_PRICE_INCL_TAX === undefined || item.REGULAR_PRICE_INCL_TAX === null || item.REGULAR_PRICE_INCL_TAX === "") {
            item.REGULAR_PRICE_INCL_TAX = item.BASE_PRICE_INCL_TAX;
        }
        if (item.REGULAR_PRICE_EXCL_TAX === undefined || item.REGULAR_PRICE_EXCL_TAX === null || item.REGULAR_PRICE_EXCL_TAX === "") {
            item.REGULAR_PRICE_EXCL_TAX = item.BASE_PRICE_EXCL_TAX;
        }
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
    const findOrderLineIndex = (lineKey) => {
        return order_product_list.findIndex(item => item.LINE_KEY === lineKey);
    };
    const normalizeMergeText = (value) => {
        return (value || "")
                .toString()
                .replace(/\r\n/g, "\n")
                .split("\n")
                .map(line => line.trim())
                .filter(line => line !== "")
                .join("\n")
                .toLowerCase();
    };
    const paidAddonsMergeKey = (item) => {
        return JSON.stringify(normalizePaidAddons(item.PAID_ADDONS)
                .map(addon => ({
                        label: addon.label.toLowerCase(),
                        amount: toNumber(addon.amount).toFixed(6)
                    }))
                .sort((a, b) => a.label.localeCompare(b.label) || a.amount.localeCompare(b.amount)));
    };
    const orderLineMergeKey = (item) => {
        ensureLinePricingDefaults(item);
        return [
            parseInt(item.PRICING_ID || 0) || 0,
            parseInt(item.ITEM_ID || 0) || 0,
            normalizeCourseName(item.COURSE_NAME),
            normalizeMergeText(stripPaidAddonNoteLines(item.DESCRIPTION || "")),
            paidAddonsMergeKey(item),
            toNumber(item.PRICE_INCL_TAX || item.PRICE).toFixed(6),
            toNumber(item.PRICE_EXCL_TAX).toFixed(6),
            toNumber(item.TAX_PERCENTAGE).toFixed(6),
            toNumber(item.GST_PERCENTAGE).toFixed(6),
            toNumber(item.VAT_TAX_PERCENTAGE).toFixed(6),
            toNumber(item.CESS_PERCENTAGE).toFixed(6),
            parseInt(item.RMS_PRICE_RULE_ID || 0) || 0
        ].join("|");
    };
    const canMergeIntoOrderLine = (item) => {
        return !(parseInt(item.ID || 0) > 0 && parseInt(rmsSettings.ALLOW_EDIT_AFTER_KOT_SENT || 1) <= 0);
    };
    const findMergeableOrderLineIndex = (candidate, list = order_product_list) => {
        const candidateKey = orderLineMergeKey(candidate);
        for (let index = list.length - 1; index >= 0; index--) {
            const item = list[index];
            if (item === candidate || !canMergeIntoOrderLine(item)) {
                continue;
            }
            if (orderLineMergeKey(item) === candidateKey) {
                return index;
            }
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
    const updateProductBadgeQty = (pricingId) => {
        const totalQty = order_product_list
                .filter(item => parseInt(item.PRICING_ID) === parseInt(pricingId))
                .reduce((sum, item) => sum + (parseFloat(item.QNTY_BILLED) || 0), 0);
        $('.product-info[id="' + pricingId + '"] input[name="qty"]').val(totalQty);
    };
    const refreshAllProductBadgeQty = () => {
        $('.product-info input[name="qty"]').val(0);
        order_product_list.forEach(item => updateProductBadgeQty(item.PRICING_ID));
    };
    const parseApiResponse = (resp) => {
        if (typeof resp === "object") {
            return resp || {};
        }
        try {
            return JSON.parse(resp);
        } catch (e) {
            return {};
        }
    };
    const rmsHeaders = () => ({
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': '<?= Session::getAppUserId() ?>',
            'channel': 'WEB',
            'request-on': Date.now()
        });
    window.RMS_HEADERS = rmsHeaders;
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
    const managerPinIsRequired = (force = false) => {
        return !!force || parseInt(rmsSettings.MANAGER_PIN_ENABLED || 0) > 0 || parseInt(rmsSettings.MANAGER_PIN_CONFIGURED || 0) > 0;
    };
    const requestManagerApproval = (title = "Manager approval", force = false) => {
        if (!managerPinIsRequired(force)) {
            return Promise.resolve("");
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
        }).then(result => result.isConfirmed ? result.value : null);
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
    const setKotSaveBusy = (busy, activeButtonId = "") => {
        kotSaving = busy;
        $("#save_kot_btn, #save_print_kot_btn").each(function () {
            const button = $(this);
            if (!button.data("default-html")) {
                button.data("default-html", button.html());
            }
            button.toggleClass("disabled updating", busy).attr("aria-disabled", busy ? "true" : "false");
            if (busy && button.attr("id") === activeButtonId) {
                button.html('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Saving...');
            } else {
                button.html(button.data("default-html"));
            }
        });
    };
    const normalizeOrderMode = (mode) => {
        const value = (mode || "DINE_IN").toString().toUpperCase();
        return ["DINE_IN", "TAKEAWAY", "DELIVERY"].indexOf(value) >= 0 ? value : "DINE_IN";
    };
    const normalizeRmsSettings = (settings) => {
        rmsSettings = Object.assign(rmsSettings, settings || {});
        ["REQUIRE_WAITER", "REQUIRE_TABLE_FOR_DINE_IN", "REQUIRE_DINE_IN_GUEST_COUNT", "REQUIRE_CUSTOMER_FOR_TAKEAWAY_DELIVERY", "AUTO_PRINT_BY_STATION", "MARK_TABLE_CLEANING_AFTER_PAYMENT", "ALLOW_DINE_IN_WITHOUT_TABLE", "HAPPY_HOUR_AUTO_APPLY", "ALLOW_ITEM_DELETE_AFTER_KOT_SENT", "MANAGER_PIN_ENABLED", "MANAGER_PIN_CONFIGURED", "MENU_ITEM_IMAGE"].forEach(key => {
            rmsSettings[key] = parseInt(rmsSettings[key] || 0) > 0 ? 1 : 0;
        });
        rmsSettings.DEFAULT_ORDER_MODE = normalizeOrderMode(rmsSettings.DEFAULT_ORDER_MODE);
        rmsSettings.DEFAULT_KOT_PRINT_MODE = ["NONE", "FULL", "STATION", "BOTH"].indexOf((rmsSettings.DEFAULT_KOT_PRINT_MODE || "NONE").toString().toUpperCase()) >= 0 ? rmsSettings.DEFAULT_KOT_PRINT_MODE.toString().toUpperCase() : "NONE";
        rmsSettings.KOT_LATE_MINUTES = Math.min(180, Math.max(1, parseInt(rmsSettings.KOT_LATE_MINUTES || 20)));
        rmsSettings.PACKING_CHARGE = Math.max(0, parseFloat(rmsSettings.PACKING_CHARGE || 0));
        rmsSettings.DELIVERY_CHARGE = Math.max(0, parseFloat(rmsSettings.DELIVERY_CHARGE || 0));
        refreshProductCardPrices();
        return rmsSettings;
    };
    const load_rms_settings = () => {
        const hasSavedContext = !!localStorage.getItem(orderContextKey) || !!master;
        $.ajax({
            url: "/api/rms_order/get_rms_settings",
            type: "GET",
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    normalizeRmsSettings(json.RS || {});
                    if (parseInt(rmsSettings.MENU_ITEM_IMAGE) === 0) {
                        $("body").addClass("hide-menu-images");
                    } else {
                        $("body").removeClass("hide-menu-images");
                    }
                    if (!hasSavedContext && order_product_list.length === 0) {
                        setOrderContextFields({DELIVERY_MODE: rmsSettings.DEFAULT_ORDER_MODE, GUEST_COUNT: <?= $initialGuestCount ?>});
                        persistOrderContext();
                    } else if (order_product_list.length > 0) {
                        refreshRulePricing();
                    }
                    populate_order_product_table();
                }
            }
        });
    };
    const getSelectedHotelRoom = () => {
        if (!hotelFood) {
            return {};
        }
        const option = $("#hotel_booking_room_id option:selected");
        return {
            HOTEL_BOOKING_ID: parseInt(option.attr("data-booking-id"), 10) || 0,
            HOTEL_BOOKING_ROOM_ID: parseInt(option.val(), 10) || 0,
            HOTEL_ROOM_ID: parseInt(option.attr("data-room-id"), 10) || 0,
            HOTEL_ROOM_NUMBER: (option.attr("data-room-number") || "").trim()
        };
    };
    const getOrderContext = () => {
        const selectedHotelRoom = getSelectedHotelRoom();
        const mode = hotelFood ? "DINE_IN" : normalizeOrderMode($('input[name="delivery_mode"]:checked').val());
        return {
            SERVICE_MODE: hotelFood ? "ROOM_SERVICE" : "RESTAURANT",
            HOTEL_BOOKING_ID: hotelFood ? selectedHotelRoom.HOTEL_BOOKING_ID : 0,
            HOTEL_BOOKING_ROOM_ID: hotelFood ? selectedHotelRoom.HOTEL_BOOKING_ROOM_ID : 0,
            HOTEL_ROOM_ID: hotelFood ? selectedHotelRoom.HOTEL_ROOM_ID : 0,
            HOTEL_ROOM_NUMBER: hotelFood ? selectedHotelRoom.HOTEL_ROOM_NUMBER : "",
            DELIVERY_MODE: mode,
            BUYER_NAME: ($("#buyer_name").val() || "").trim(),
            BUYER_PHONE_NO: ($("#buyer_phone_no").val() || "").trim(),
            DELIVERY_ADDRESS: ($("#delivery_address").val() || "").trim(),
            DELIVERY_NOTE: ($("#delivery_note").val() || "").trim(),
            EXTRA_CHARGE: normalizeOrderMode($('input[name="delivery_mode"]:checked').val()) === "DINE_IN" ? 0 : Math.max(0, parseFloat($("#extra_charge").val()) || 0),
            ORDER_SOURCE: normalizeOrderMode($('input[name="delivery_mode"]:checked').val()) === "DINE_IN" ? "" : ($("#order_source").val() || "Direct").trim(),
            ORDER_REFF: normalizeOrderMode($('input[name="delivery_mode"]:checked').val()) === "DINE_IN" ? "" : ($("#order_reff").val() || "").trim(),
            ONLINE_PAYMENT_STATUS: normalizeOrderMode($('input[name="delivery_mode"]:checked').val()) === "DINE_IN" ? "" : ($("#online_payment_status").val() || "UNPAID").trim(),
            ONLINE_PAYMENT_MODE: normalizeOrderMode($('input[name="delivery_mode"]:checked').val()) === "DINE_IN" ? "" : ($("#online_payment_mode").val() || "").trim(),
            ONLINE_PAYMENT_REFERENCE: normalizeOrderMode($('input[name="delivery_mode"]:checked').val()) === "DINE_IN" ? "" : ($("#online_payment_reference").val() || "").trim(),
            GUEST_COUNT: Math.max(0, parseInt($("#guest_count").val(), 10) || 0),
            NOTES: ($("#delivery_note").val() || "").trim(),
            RMS_MENU_ID: rmsMenuId
        };
    };
    const setOrderContextFields = (context) => {
        const mode = normalizeOrderMode(context.DELIVERY_MODE);
        $('input[name="delivery_mode"][value="' + mode + '"]').prop("checked", true);
        if (hotelFood && parseInt(context.HOTEL_BOOKING_ROOM_ID || hotelInitialContext.HOTEL_BOOKING_ROOM_ID || 0, 10) > 0) {
            $("#hotel_booking_room_id").val(parseInt(context.HOTEL_BOOKING_ROOM_ID || hotelInitialContext.HOTEL_BOOKING_ROOM_ID, 10));
        }
        $("#buyer_name").val(context.BUYER_NAME || "");
        if (hotelFood && !$("#buyer_name").val()) {
            $("#buyer_name").val($("#hotel_booking_room_id option:selected").attr("data-guest-name") || "");
        }
        $("#buyer_phone_no").val(context.BUYER_PHONE_NO || "");
        $("#delivery_address").val(context.DELIVERY_ADDRESS || "");
        $("#delivery_note").val(context.DELIVERY_NOTE || context.NOTES || "");
        $("#extra_charge").val(parseFloat(context.EXTRA_CHARGE || 0).toFixed(2));
        $("#order_source").val(context.ORDER_SOURCE || "Direct");
        $("#order_reff").val(context.ORDER_REFF || context.ORDER_REFERENCE || "");
        $("#online_payment_status").val(context.ONLINE_PAYMENT_STATUS || "UNPAID");
        $("#online_payment_mode").val(context.ONLINE_PAYMENT_MODE || "");
        $("#online_payment_reference").val(context.ONLINE_PAYMENT_REFERENCE || "");
        $("#guest_count").val(parseInt(context.GUEST_COUNT, 10) > 0 ? parseInt(context.GUEST_COUNT, 10) : 1);
        refreshOrderModeFields();
    };
    const getInitialOrderContext = () => {
        const masterContext = master ? {
            SERVICE_MODE: hotelFood ? "ROOM_SERVICE" : "RESTAURANT",
            DELIVERY_MODE: master.DELIVERY_MODE || "DINE_IN",
            BUYER_NAME: master.BUYER_NAME || "",
            BUYER_PHONE_NO: master.BUYER_PHONE_NO || "",
            DELIVERY_ADDRESS: master.DELIVERY_ADDRESS || "",
            DELIVERY_NOTE: master.DELIVERY_NOTE || master.NOTES || "",
            EXTRA_CHARGE: parseFloat(master.EXTRA_CHARGE || 0),
            ORDER_SOURCE: master.ORDER_SOURCE || "Direct",
            ORDER_REFF: master.ORDER_REFF || "",
            ONLINE_PAYMENT_STATUS: master.ONLINE_PAYMENT_STATUS || "UNPAID",
            ONLINE_PAYMENT_MODE: master.ONLINE_PAYMENT_MODE || "",
            ONLINE_PAYMENT_REFERENCE: master.ONLINE_PAYMENT_REFERENCE || "",
            GUEST_COUNT: parseInt(master.GUEST_COUNT, 10) || <?= $initialGuestCount ?>,
            NOTES: master.NOTES || ""
        } : null;
        if (hotelFood) {
            return Object.assign({DELIVERY_MODE: "DINE_IN", GUEST_COUNT: <?= $initialGuestCount ?>}, hotelInitialContext, masterContext || {});
        }
        if (masterContext && (masterContext.DELIVERY_MODE !== "DINE_IN" || masterContext.BUYER_NAME !== "" || masterContext.BUYER_PHONE_NO !== "" || masterContext.DELIVERY_ADDRESS !== "" || masterContext.DELIVERY_NOTE !== "" || parseFloat(masterContext.EXTRA_CHARGE || 0) > 0 || masterContext.ORDER_REFF !== "" || parseInt(masterContext.GUEST_COUNT, 10) > 0)) {
            return masterContext;
        }
        try {
            const storedContext = JSON.parse(localStorage.getItem(orderContextKey)) || {DELIVERY_MODE: "DINE_IN"};
            storedContext.GUEST_COUNT = parseInt(storedContext.GUEST_COUNT, 10) || <?= $initialGuestCount ?>;
            return storedContext;
        } catch (e) {
            return {DELIVERY_MODE: "DINE_IN", GUEST_COUNT: <?= $initialGuestCount ?>};
        }
    };
    const persistOrderContext = () => {
        const context = getOrderContext();
        localStorage.setItem(orderContextKey, JSON.stringify(context));
        if (master) {
            master = Object.assign(master, context);
        }
        updateOrderContextSummary();
    };
    const orderModeLabel = (mode) => {
        if (hotelFood) {
            return "Room Service";
        }
        const labels = {
            DINE_IN: "Dine-in",
            TAKEAWAY: "Takeaway",
            DELIVERY: "Delivery"
        };
        return labels[normalizeOrderMode(mode)] || "Dine-in";
    };
    const openOrderContextFields = (focusSelector = "") => {
        const panel = $("#order_context_fields");
        if (!panel.hasClass("is-open")) {
            panel.addClass("is-open").stop(true, true).slideDown(120);
        }
        $("#edit_order_context_btn").html('<i class="ti ti-x me-1"></i>Hide');
        if (focusSelector !== "") {
            setTimeout(() => $(focusSelector).focus(), 140);
    }
    };
    const closeOrderContextFields = () => {
        $("#order_context_fields").removeClass("is-open").stop(true, true).slideUp(120);
        $("#edit_order_context_btn").html('<i class="ti ti-edit me-1"></i>Edit');
    };
    const updateOrderContextSummary = () => {
        const context = getOrderContext();
        const detailParts = [];
        if (hotelFood) {
            const roomText = $("#hotel_booking_room_id option:selected").text().trim();
            detailParts.push(roomText !== "" && roomText !== "Select occupied room" ? roomText : "Room not selected");
            if (context.BUYER_NAME !== "") {
                detailParts.push(context.BUYER_NAME);
            }
            if (context.DELIVERY_NOTE !== "") {
                detailParts.push("Note added");
            }
        } else if (context.DELIVERY_MODE === "DINE_IN") {
            detailParts.push(context.GUEST_COUNT > 0 ? "Covers: " + context.GUEST_COUNT : "Covers not set");
            if (context.DELIVERY_NOTE !== "") {
                detailParts.push("Note added");
            }
        } else {
            if (context.BUYER_NAME !== "") {
                detailParts.push(context.BUYER_NAME);
            }
            if (context.BUYER_PHONE_NO !== "") {
                detailParts.push(context.BUYER_PHONE_NO);
            }
            if (context.DELIVERY_MODE === "DELIVERY" && context.DELIVERY_ADDRESS !== "") {
                detailParts.push("Address added");
            }
            if (context.ORDER_REFF !== "") {
                detailParts.push("Ref: " + context.ORDER_REFF);
            }
            if (context.EXTRA_CHARGE > 0) {
                detailParts.push("Charge: " + currencySymble + " " + context.EXTRA_CHARGE.toFixed(2));
            }
        }
        $("#order_context_summary_title").text(orderModeLabel(context.DELIVERY_MODE));
        $("#order_context_summary_detail").text(detailParts.length > 0 ? detailParts.join(" | ") : "Customer details not set");
    };
    const defaultChargeForMode = (mode) => {
        if (mode === "DELIVERY") {
            return parseFloat(rmsSettings.DELIVERY_CHARGE || 0);
        }
        if (mode === "TAKEAWAY") {
            return parseFloat(rmsSettings.PACKING_CHARGE || 0);
        }
        return 0;
    };
    const refreshOrderModeFields = (applyDefaultCharge = false) => {
        const mode = normalizeOrderMode($('input[name="delivery_mode"]:checked').val());
        if (hotelFood) {
            $(".delivery-only, .delivery-required, .online-charge, .online-meta, .dine-in-only").hide();
            $("#extra_charge").val("0.00");
            updateOrderContextSummary();
            return;
        }
        $(".delivery-only").toggle(mode === "DELIVERY");
        $(".delivery-required").toggle(mode === "DELIVERY");
        $(".online-charge").toggle(mode !== "DINE_IN");
        $(".online-meta").toggle(mode !== "DINE_IN");
        if (mode === "DINE_IN") {
            $("#extra_charge").val("0.00");
            $("#order_reff").val("");
            $("#online_payment_reference").val("");
        }
        if (mode !== "DINE_IN" && applyDefaultCharge && (parseFloat($("#extra_charge").val()) || 0) <= 0) {
            $("#extra_charge").val(defaultChargeForMode(mode).toFixed(2));
        }
        $(".dine-in-only").toggle(mode === "DINE_IN");
        updateOrderContextSummary();
    };
    const validate_order_context = () => {
        const context = getOrderContext();
        $("#buyer_name, #buyer_phone_no, #delivery_address, #guest_count").removeClass("is-invalid");
        if (hotelFood) {
            if (context.HOTEL_BOOKING_ID <= 0 || context.HOTEL_BOOKING_ROOM_ID <= 0) {
                openOrderContextFields("#hotel_booking_room_id");
                $("#hotel_booking_room_id").addClass("is-invalid").focus();
                showNotification("Please select an occupied room for room service.", "error");
                return false;
            }
            return true;
        }
        if (context.DELIVERY_MODE === "DINE_IN" && parseInt(rmsSettings.REQUIRE_DINE_IN_GUEST_COUNT || 0) > 0 && context.GUEST_COUNT <= 0) {
            openOrderContextFields("#guest_count");
            $("#guest_count").addClass("is-invalid").focus();
            showNotification("Please enter covers for dine-in order.", "error");
            return false;
        }
        if (context.DELIVERY_MODE !== "DINE_IN" && parseInt(rmsSettings.REQUIRE_CUSTOMER_FOR_TAKEAWAY_DELIVERY || 0) > 0) {
            if (context.BUYER_NAME === "") {
                openOrderContextFields("#buyer_name");
                $("#buyer_name").addClass("is-invalid").focus();
                showNotification("Please enter customer name.", "error");
                return false;
            }
            if (context.BUYER_PHONE_NO === "") {
                openOrderContextFields("#buyer_phone_no");
                $("#buyer_phone_no").addClass("is-invalid").focus();
                showNotification("Please enter customer phone.", "error");
                return false;
            }
        }
        if (context.DELIVERY_MODE === "DELIVERY") {
            if (context.BUYER_PHONE_NO === "") {
                openOrderContextFields("#buyer_phone_no");
                $("#buyer_phone_no").addClass("is-invalid").focus();
                showNotification("Please enter customer phone for delivery order.", "error");
                return false;
            }
            if (context.DELIVERY_ADDRESS === "") {
                openOrderContextFields("#delivery_address");
                $("#delivery_address").addClass("is-invalid").focus();
                showNotification("Please enter delivery address.", "error");
                return false;
            }
        }
        return true;
    };
    $(document).ready(() => {
        initOfflineItemMaster();
        load_rms_settings();
        setOrderContextFields(getInitialOrderContext());
        $("#hotel_booking_room_id").on("change", function () {
            const guestName = $(this).find("option:selected").attr("data-guest-name") || "";
            if (guestName !== "" && $("#buyer_name").val().trim() === "") {
                $("#buyer_name").val(guestName);
            }
            $(this).removeClass("is-invalid");
            persistOrderContext();
        });
        closeOrderContextFields();
        setInterval(updateClock, 1000);
        get_order_product_list();
        submit_order_items();
        save_print_kot_items();
        $(document).on("click", ".product-info", (e) => {
            let product_id = $(e.currentTarget).attr("id");
            const product = productByPricingId(product_id);
            if (isProductUnavailable(product)) {
                showUnavailableProductMessage(product);
                return;
            }
            addNewItem(parseInt(product_id), 1);
            localStorage.setItem(localStorageKey, JSON.stringify(order_product_list));
            populate_order_product_table();
        });
        $(document).on("click", ".product-info .inc", function (e) {
            e.stopPropagation();
            let product_id = $(this).closest('.product-info').attr('id');
            const product = productByPricingId(product_id);
            if (isProductUnavailable(product)) {
                showUnavailableProductMessage(product);
                return;
            }
            addNewItem(parseInt(product_id), 1);
            localStorage.setItem(localStorageKey, JSON.stringify(order_product_list));
            populate_order_product_table();
        });
        $(document).on("click", ".product-info .dec", function (e) {
            e.stopPropagation();
            let product_id = $(this).closest('.product-info').attr('id');
            decrementLatestProductLine(product_id);
        });
        $(document).on("change", '.product-info input[name="qty"]', function () {
            let product_id = $(this).closest('.product-info').attr('id');
            let qty = parseInt($(this).val()) || 0;
            const product = productByPricingId(product_id);
            const current = order_product_list
                    .filter(item => parseInt(item.PRICING_ID) === parseInt(product_id))
                    .reduce((sum, item) => sum + (parseInt(item.QNTY_BILLED) || 0), 0);
            if (qty > current && isProductUnavailable(product)) {
                showUnavailableProductMessage(product);
                updateProductBadgeQty(product_id);
                return;
            }
            setProductTotalQty(product_id, qty);
        });
        $(document).on("click", "#product_table .cart-inc", function (e) {
            e.stopPropagation();
            let input = $(this).siblings(".cart-qty");
            let lineKey = input.data("line-key");
            let currentVal = parseInt(input.val()) || 0;
            update_order_item_qty(lineKey, currentVal + 1);
        });
        $(document).on("click", "#product_table .cart-dec", function (e) {
            e.stopPropagation();
            let input = $(this).siblings(".cart-qty");
            let lineKey = input.data("line-key");
            let currentVal = parseInt(input.val()) || 0;
            if (currentVal > 0) {
                update_order_item_qty(lineKey, currentVal - 1);
            }
        });
        $(document).on("change", "#product_table .cart-qty", function () {
            let lineKey = $(this).data("line-key");
            let qty = parseInt($(this).val()) || 0;
            update_order_item_qty(lineKey, qty);
        });
        $(document).on("click", "#refresh_cancelled_items", load_cancelled_items);
        $(document).on("change", "#waiter_id", chnage_waiter);
        $(document).on("change", 'input[name="delivery_mode"]', function () {
            refreshOrderModeFields(true);
            openOrderContextFields(normalizeOrderMode($(this).val()) === "DINE_IN" ? "#guest_count" : "#buyer_name");
            refreshRulePricing();
            populate_order_product_table();
            persistOrderContext();
        });
        $(document).on("click", ".order-mode-toggle label", function () {
            const modeInput = $("#" + $(this).attr("for"));
            openOrderContextFields(normalizeOrderMode(modeInput.val()) === "DINE_IN" ? "#guest_count" : "#buyer_name");
        });
        $(document).on("click", "#edit_order_context_btn", function () {
            if ($("#order_context_fields").hasClass("is-open")) {
                closeOrderContextFields();
            } else {
                openOrderContextFields();
            }
        });
        $(document).on("click", "#done_order_context_btn", function () {
            persistOrderContext();
            closeOrderContextFields();
        });
        $(document).on("input change", "#guest_count, #buyer_name, #buyer_phone_no, #delivery_address, #delivery_note, #order_source, #order_reff, #online_payment_status, #online_payment_mode, #online_payment_reference", persistOrderContext);
        $(document).on("input", "#extra_charge", function () {
            persistOrderContext();
            populate_order_product_table();
        });
        $(document).on("click", "#clear_order_items", clear_order_items);
        $(document).on("input", "#product_search", filter_products);
        $(document).on("keydown", "#product_search", function (e) {
            if (e.key === "Escape") {
                $(this).val("");
                filter_products();
            }
        });
        $(document).on("keydown", function (e) {
            if (e.key === "/" && !$(e.target).is("input, textarea, select")) {
                e.preventDefault();
                $("#product_search").focus();
            }
        });
        $(document).on("click", "ul.tabs li", () => {
            setTimeout(filter_products, 0);
        });
    });
    const normalizeSearchText = (value) => {
        return (value || "").toString().toLowerCase().replace(/\s+/g, " ").trim();
    };

    const activateProductTab = (tabId) => {
        $(".tabs_wrapper ul.tabs li, .tabs_wrapper .tabs_container .tab_content").removeClass("active");
        $('.tabs_wrapper ul.tabs li[id="' + tabId + '"], .tabs_wrapper .tabs_container .tab_content[data-tab="' + tabId + '"]').addClass("active");
    };

    const filter_products = () => {
        const query = normalizeSearchText($("#product_search").val());
        const terms = query === "" ? [] : query.split(" ");
        $(".product-search-empty").remove();

        if (query !== "") {
            activateProductTab("all");
        }

        const activeContent = $(".tabs_wrapper .tabs_container .tab_content.active");
        let visibleCount = 0;
        activeContent.find(".product-card-col").each(function () {
            const productCard = $(this);
            const searchText = normalizeSearchText(productCard.find(".product-info").data("search") || productCard.text());
            const isMatch = terms.length === 0 || terms.every(term => searchText.indexOf(term) >= 0);
            productCard.toggle(isMatch);
            if (isMatch) {
                visibleCount++;
            }
        });

        if (visibleCount === 0) {
            activeContent.find(".row").first().append(`
                <div class="col-12 product-search-empty">
                    <div class="text-center border rounded p-4 bg-light">
                        <i class="ti ti-search fs-24 d-block mb-2"></i>
                        <p class="mb-0 fw-semibold">No products found</p>
                        <small class="text-muted">Try item name, code, category, group, or batch.</small>
                    </div>
                </div>
            `);
        }
    };

    const get_order_product_list = () => {
        if (master && parseInt(master.ID, 10) > 0) {
            $.ajax({
                url: "/api/rms_order/get_order_items/" + master.ID,
                type: "GET",
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    order_product_list = success > 0 ? json.RS.map((item) => {
                        ensureLinePricingDefaults(item);
                        applyPriceRule(item);
                        applyPaidAddons(item);
                        recalculateItemAmounts(item, parseFloat(item.QNTY_BILLED) || 0);
                        return item;
                    }) : [];
                    // Save to localStorage
                    localStorage.setItem(localStorageKey, JSON.stringify(order_product_list));
                    populate_order_product_table();
                    load_cancelled_items();
                }
            });
        } else {
            localStorage.setItem(localStorageKey, JSON.stringify(order_product_list));
            populate_order_product_table();
            load_cancelled_items();
        }
    };

    const load_cancelled_items = () => {
        if (!master || !master.ID || parseInt(master.ID, 10) <= 0) {
            render_cancelled_items([]);
            return;
        }
        $.ajax({
            url: "/api/rms_order/cancelled_order_items/" + master.ID,
            type: "GET",
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                render_cancelled_items(parseInt(json.SUCCESS || 0) > 0 ? (json.RS || []) : []);
            },
            error: () => {
                showNotification("Unable to load cancelled item history.", "error");
            }
        });
    };

    const render_cancelled_items = (items) => {
        const rows = Array.isArray(items) ? items : [];
        $("#cancelled_item_count").text(rows.length);
        if (rows.length === 0) {
            $("#cancelled_items_block").addClass("d-none");
            $("#cancelled_items_list").empty();
            return;
        }
        const html = rows.map(item => `
            <div class="d-flex justify-content-between align-items-start gap-2 py-2 border-bottom">
                <div>
                    <div class="fw-semibold text-danger">${escapeHtml(item.ITEM_NAME || "Item")}</div>
                    ${item.DESCRIPTION ? `<div class="small text-muted">${escapeHtml(item.DESCRIPTION).replace(/\n/g, "<br>")}</div>` : ``}
                    <div class="small mt-1"><strong>Reason:</strong> ${escapeHtml(item.CANCEL_REASON || "-")}</div>
                    <div class="small text-muted">${escapeHtml(formatUnixDateTime(item.CANCELLED_ON || item.UPDATE_ON))}</div>
                </div>
                <div class="text-end">
                    <span class="badge bg-danger">${escapeHtml(item.QNTY_BILLED || item.QNTY || "0")}</span>
                </div>
            </div>
        `).join("");
        $("#cancelled_items_list").html(html);
        $("#cancelled_items_list .border-bottom:last").removeClass("border-bottom");
        $("#cancelled_items_block").removeClass("d-none");
    };

    const orderPayable = (itemsTotal, extraCharge) => {
        const adjustment = Math.max(0, toNumber(master?.ADJUSTMENT));
        return RmsTax.roundOrderTotal(itemsTotal + extraCharge - adjustment, rmsSettings.ROUND_OFF_RULE);
    };

    const populate_order_product_table = () => {
        let tableBody = $("#product_table tbody");
        tableBody.empty();
        if (order_product_list.length === 0) {
            tableBody.append(`
                <tr>
                    <td colspan="4" class="text-center">No items added</td>
                </tr>
            `);
            const emptyExtraCharge = getOrderContext().EXTRA_CHARGE || 0;
            $("#items_total_payable").text(currencySymble + ' 0.00');
            $("#extra_charge_payable").text(currencySymble + ' ' + parseFloat(emptyExtraCharge).toFixed(2));
            $("#total_payable").text(currencySymble + ' ' + orderPayable(0, emptyExtraCharge).toFixed(2));
            $("#item_count").text(0);
            refreshAllProductBadgeQty();
            return;
        }

        order_product_list.forEach((item) => {
            ensureLinePricingDefaults(item);
            applyPriceRule(item);
            applyPaidAddons(item);
            recalculateItemAmounts(item, parseFloat(item.QNTY_BILLED) || 0);
            const itemName = escapeHtml(item.ITEM_NAME);
            const itemNote = formatModifierNote(item.DESCRIPTION);
            const itemCourse = courseBadge(item.COURSE_NAME);
            const priceRuleBadge = item.RMS_PRICE_RULE_NAME ? `<div class="small text-success"><i class="ti ti-discount-2 me-1"></i>${escapeHtml(item.RMS_PRICE_RULE_NAME)}</div>` : "";
            const lineKey = escapeHtml(item.LINE_KEY);
            tableBody.append(`
                <tr data-line-key="${lineKey}">
                    <td>
                        <div class="d-flex align-items-center">
                            <a class="action-icon" href="javascript:void(0);" onclick="add_description('${lineKey}')" title="Modifiers / Add-ons">
                                <i class="ti ti-notes"></i>
                            </a>
                            <a class="action-icon" href="javascript:void(0);" onclick="delete_order_item('${lineKey}')" title="Delete Item">
                                <i class="ti ti-trash-x-filled"></i>
                            </a>
                            <div class="ms-2">
                                <h6 class="fs-13 fw-normal mb-0"><a href="javascript:void(0);" class="link-default">${itemName}</a></h6>
                                ${itemCourse}
                                ${priceRuleBadge}
                                ${itemNote}
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="qty-item m-0">
                            <a href="javascript:void(0);" class="cart-dec d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="minus"><i class="ti ti-minus"></i></a>
                            <input type="text" class="form-control text-center cart-qty" value="${item.QNTY_BILLED || 0}" data-line-key="${lineKey}">
                            <a href="javascript:void(0);" class="cart-inc d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="plus"><i class="ti ti-plus"></i></a>
                        </div>
                    </td>
                    <td class="fs-13 fw-semibold text-gray-9 text-end">${currencySymble} ${parseFloat(item.PRICE).toFixed(2)}</td>
                    <td class="fs-13 fw-semibold text-gray-9 text-end">${currencySymble} ${parseFloat(item.TOTAL_AMOUNT).toFixed(2)}</td>
                </tr>
            `);
        });
        update_qnty = false;
        refreshAllProductBadgeQty();
        const totalAmount = order_product_list.reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT), 0);
        const extraCharge = getOrderContext().EXTRA_CHARGE || 0;
        $("#items_total_payable").text(currencySymble + ' ' + parseFloat(totalAmount).toFixed(2));
        $("#extra_charge_payable").text(currencySymble + ' ' + parseFloat(extraCharge).toFixed(2));
        $("#total_payable").text(currencySymble + ' ' + orderPayable(totalAmount, extraCharge).toFixed(2));
        $("#item_count").text(order_product_list.length);
    };

    const update_order_item_qty = (lineKey, qty) => {
        const parsedQty = parseInt(qty);
        if (!lineKey) {
            return;
        }
        const check_index = findOrderLineIndex(lineKey);
        let changed = false;
        if (check_index >= 0) {
            if (parsedQty <= 0) {
                if (parseInt(order_product_list[check_index].ID) > 0) {
                    removeExistingItems(order_product_list[check_index]);
                } else {
                    order_product_list.splice(check_index, 1);
                    changed = true;
                }
            } else {
                if (parseInt(order_product_list[check_index].ID) > 0 && parseInt(rmsSettings.ALLOW_EDIT_AFTER_KOT_SENT || 1) <= 0) {
                    showNotification("Saved KOT item editing is disabled in Restaurant Settings.", "error");
                    return;
                }
                const product = productByPricingId(order_product_list[check_index].PRICING_ID);
                if (parsedQty > parseInt(order_product_list[check_index].QNTY_BILLED || 0) && isProductUnavailable(product)) {
                    showUnavailableProductMessage(product);
                    return;
                }
                updateExistingItem(order_product_list[check_index], parsedQty);
                changed = true;
            }
        }
        if (changed) {
            localStorage.setItem(localStorageKey, JSON.stringify(order_product_list));
            populate_order_product_table();
        }
    };

    const updateExistingItem = (item, qty) => {
        applyPriceRule(item);
        applyPaidAddons(item);
        recalculateItemAmounts(item, qty);
        item.QNTY_BILLED = qty;
        item.QNTY = qty;
    };

    const addNewItem = (product_id, qty) => {
        const mode = normalizeOrderMode($('input[name="delivery_mode"]:checked').val());
        if (!hotelFood && !$("#table_id").val() && mode === "DINE_IN" && parseInt(rmsSettings.REQUIRE_TABLE_FOR_DINE_IN || 1) > 0 && parseInt(rmsSettings.ALLOW_DINE_IN_WITHOUT_TABLE || 0) <= 0) {
            showNotification("Please select a table before adding items.", "error");
            return;
        }
        const product = itemMaster.find(item => parseInt(item.ID) === product_id);
        if (!product)
            return;
        if (isProductUnavailable(product)) {
            showUnavailableProductMessage(product);
            return;
        }
        const order_item = createOrderItem(product, qty);
        order_item.LINE_KEY = buildLineKey(order_item);
        applyPriceRule(order_item);
        applyPaidAddons(order_item);
        recalculateItemAmounts(order_item, qty);
        const mergeIndex = findMergeableOrderLineIndex(order_item);
        if (mergeIndex >= 0) {
            mergeOrderLineQuantity(order_product_list[mergeIndex], order_item);
            return;
        }
        order_product_list.push(order_item);
    };

    const decrementLatestProductLine = (product_id) => {
        const parsedProductId = parseInt(product_id);
        const index = order_product_list.map((item, i) => ({item, i}))
                .filter(row => parseInt(row.item.PRICING_ID) === parsedProductId)
                .map(row => row.i)
                .pop();
        if (index === undefined) {
            updateProductBadgeQty(parsedProductId);
            return;
        }
        const item = order_product_list[index];
        update_order_item_qty(item.LINE_KEY, (parseInt(item.QNTY_BILLED) || 0) - 1);
    };

    const setProductTotalQty = (product_id, targetQty) => {
        const parsedProductId = parseInt(product_id);
        const target = Math.max(0, parseInt(targetQty) || 0);
        let current = order_product_list
                .filter(item => parseInt(item.PRICING_ID) === parsedProductId)
                .reduce((sum, item) => sum + (parseInt(item.QNTY_BILLED) || 0), 0);
        if (target > current) {
            const product = productByPricingId(parsedProductId);
            if (isProductUnavailable(product)) {
                showUnavailableProductMessage(product);
                updateProductBadgeQty(parsedProductId);
                return;
            }
            const difference = target - current;
            addNewItem(parsedProductId, difference);
            current = target;
        }
        while (current < target) {
            addNewItem(parsedProductId, 1);
            current++;
        }
        while (current > target) {
            const before = current;
            decrementLatestProductLine(parsedProductId);
            current--;
            if (before === current) {
                break;
            }
        }
        localStorage.setItem(localStorageKey, JSON.stringify(order_product_list));
        populate_order_product_table();
    };

    const constructOrderItem = (product, masterData, qty = 1) => {
        const orderContext = getOrderContext();
        const {incl: priceWithTax, excl: priceWithoutTax, price: unitPrice, exclusive: isExclusive} = RmsTax.productPrices(product, rmsSettings.TAX_CALCULATION_MODE);
        const taxRates = RmsTax.rates(product);

        return {
            ID: 0,
            MASTER_ID: parseInt(masterData.ID) || 0,
            TABLE_ID: parseInt(masterData.TABLE_ID) || 0,
            WAITER_ID: parseInt(masterData.WAITER_ID) || 0,
            DELIVERY_MODE: orderContext.DELIVERY_MODE,
            BUYER_NAME: orderContext.BUYER_NAME,
            BUYER_PHONE_NO: orderContext.BUYER_PHONE_NO,
            DELIVERY_ADDRESS: orderContext.DELIVERY_ADDRESS,
            DELIVERY_NOTE: orderContext.DELIVERY_NOTE,
            MODULE_TYPE: "KOT",
            MODULE_ID: masterData.MODULE_ID || 0,
            LONGDATE: masterData.LONGDATE || "<?= strtotime(date('d-m-Y')) ?>",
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
            TREAD_DISC_PERCENTAGE: 0,
            TREAD_DISC_AMOUNT: 0,
            CASH_DISC_PERCENTAGE: 0,
            CASH_DISC_AMOUNT: 0,
            PAID_ADDONS: []
        };
    };

    const createOrderItem = (product, qty) => {
        const defaultPartyLedgerId = parseInt((voucherSetup && (voucherSetup.PARTY_LEDGER_ID || voucherSetup.CASH_LEDGER_ID)) || 1, 10);
        const defaultLedgerName = ((voucherSetup && voucherSetup.PARTY_LEDGER_NAME) || (master && master.LEDGER_NAME) || "CASH").toString();
        const defaultVchType = "KOT";
        const defaultVchGroup = 35;
        const defaultCategory = "KOT";

        const masterData = master ? Object.assign({}, master) : {
            ID: 0,
            TABLE_ID: parseInt($("#table_id").val()) || 0,
            WAITER_ID: parseInt($("#waiter_id").val()) || 0,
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

        masterData.TABLE_ID = parseInt($("#table_id").val()) || parseInt(masterData.TABLE_ID) || 0;
        masterData.WAITER_ID = parseInt($("#waiter_id").val()) || parseInt(masterData.WAITER_ID) || 0;

        return constructOrderItem(product, masterData, qty);
    };
    const recalculateItemAmounts = (item, qty) => RmsTax.updateOrderLine(item, qty, rmsSettings.TAX_CALCULATION_MODE);

    const removeExistingItems = (order_item) => {
        if (parseInt(rmsSettings.ALLOW_ITEM_DELETE_AFTER_KOT_SENT || 1) <= 0) {
            showNotification("Saved KOT item delete is disabled in Restaurant Settings.", "error");
            return;
        }
        Swal.fire({
            title: "Cancel KOT item",
            html: `
                <div class="text-start">
                    <p class="mb-2">This saved KOT item will be cancelled and kept in audit history.</p>
                    <label class="form-label">Cancel quantity <span class="text-danger">*</span></label>
                    <input type="number" class="form-control mb-2" id="cancel_item_qty" min="0.001" max="${parseFloat(order_item.QNTY_BILLED || order_item.QNTY || 1)}" step="0.001" value="${parseFloat(order_item.QNTY_BILLED || order_item.QNTY || 1)}">
                    <small class="text-muted d-block mb-2">Available: ${parseFloat(order_item.QNTY_BILLED || order_item.QNTY || 0)} ${escapeHtml(order_item.UNIT || "")}</small>
                    <label class="form-label">Cancel reason <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="cancel_item_reason" rows="3" placeholder="Example: customer changed order"></textarea>
                </div>
            `,
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Cancel Item",
            customClass: {
                confirmButton: "btn btn-danger",
                cancelButton: "btn btn-light ml-1"
            },
            buttonsStyling: false,
            preConfirm: () => {
                const maxQty = parseFloat(order_item.QNTY_BILLED || order_item.QNTY || 0);
                const cancelQty = parseFloat($("#cancel_item_qty").val() || 0);
                if (cancelQty <= 0 || cancelQty > maxQty) {
                    Swal.showValidationMessage("Enter cancel quantity between 0 and " + maxQty);
                    return false;
                }
                const reason = ($("#cancel_item_reason").val() || "").trim();
                if (reason === "") {
                    Swal.showValidationMessage("Cancel reason is required");
                    return false;
                }
                return {reason: reason, qty: cancelQty};
            }
        }).then(function (result) {
            if (result.isConfirmed) {
                const cancelReason = result.value.reason || "";
                const cancelQty = result.value.qty || 0;
                requestManagerApproval("Approve item cancellation").then(pin => {
                    if (pin === null) {
                        return;
                    }
                    const payload = {
                        ID: order_item.ID,
                        MASTER_ID: order_item.MASTER_ID,
                        CANCEL_REASON: cancelReason,
                        CANCEL_QNTY: cancelQty,
                        MANAGER_PIN: pin || ""
                    };
                    $.ajax({
                        url: "/api/rms_order/order_item_remove",
                        type: "POST",
                        data: payload,
                        headers: {
                            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                            'mid': '<?= Session::getCompanyId() ?>',
                            'uid': '<?= Session::getAppUserId() ?>',
                            'channel': 'WEB',
                            'request-on': Date.now()
                        },
                        success: (resp) => {
                            let json = parseApiResponse(resp);
                            let success = parseInt(json.SUCCESS);
                            if (success > 0) {
                                master = json.RS;
                                update_voucher_badge();
                                get_order_product_list();
                                load_cancelled_items();
                                const openCancelBrowserFallback = () => {
                                    if (json.CANCELLATION_PRINT_URL) {
                                        window.open(json.CANCELLATION_PRINT_URL, "kotCancelPrint", "width=1000,height=600,scrollbars=yes");
                                    }
                                };
                                if (window.NativePrinter && NativePrinter.isConfiguredForHardware() && json.CANCEL_PRINT_DATA) {
                                    NativePrinter.printKot(json.CANCEL_PRINT_DATA, { cancelledMode: true }).then(res => {
                                        if (res && res.success) {
                                            toastr.success("Cancellation KOT printed successfully via " + (res.method || "Thermal Printer") + "!", "KOT Cancelled");
                                        } else if (res && res.fallback) {
                                            openCancelBrowserFallback();
                                        }
                                    }).catch((err) => {
                                        NativePrinter.showPrinterNotConnectedAlert(err);
                                        openCancelBrowserFallback();
                                    });
                                } else {
                                    openCancelBrowserFallback();
                                }
                                Swal.fire("Cancelled!", parseInt(json.PARTIAL_CANCEL || 0) > 0 ? "Item quantity has been partially cancelled." : "The item has been cancelled with reason.", "success");
                            } else {
                                showNotification(friendlyKotMessage(json.MESSAGE || json.MASSAGE), "error");
                            }
                        },
                        error: () => {
                            Swal.fire("Error", "A server error occurred while trying to remove the item.", "error");
                        }
                    });
                });
            }
        });
    };
    const delete_order_item = (lineKey) => {
        let order_item = order_product_list.find((item) => item.LINE_KEY === lineKey);
        if (order_item) {
            if (parseInt(order_item.ID) > 0) {
                removeExistingItems(order_item);
            } else {
                order_product_list = order_product_list.filter((item) => item.LINE_KEY !== lineKey);
                localStorage.setItem(localStorageKey, JSON.stringify(order_product_list));
                populate_order_product_table();
            }
        }
    };
    const add_description = (lineKey) => {
        let order_item = order_product_list.find((item) => item.LINE_KEY === lineKey);
        if (!order_item) {
            return;
        }
        if (parseInt(order_item.ID) > 0 && parseInt(rmsSettings.ALLOW_EDIT_AFTER_KOT_SENT || 1) <= 0) {
            showNotification("Saved KOT item editing is disabled in Restaurant Settings.", "error");
            return;
        }
        ensureLinePricingDefaults(order_item);
        const normalizeModifierLines = (value) => {
            return (value || "")
                    .split("\n")
                    .map(line => line.trim())
                    .filter(line => line !== "");
        };
        let modalAddons = normalizePaidAddons(order_item.PAID_ADDONS);
        const kitchenNote = stripPaidAddonNoteLines(order_item.DESCRIPTION || "");
        const itemAddonOptions = getPaidAddonOptionsForItem(order_item);
        const selectedCourse = normalizeCourseName(order_item.COURSE_NAME);
        const courseSelectOptions = courseOptions.map(course => `<option value="${course}" ${course === selectedCourse ? "selected" : ""}>${escapeHtml(courseLabel(course))}</option>`).join("");
        const modifierButtons = modifierQuickOptions.map(option => {
            const active = normalizeModifierLines(kitchenNote).indexOf(option) >= 0;
            return `<button type="button" class="btn btn-sm btn-outline-primary rms-outline-button modifier-chip" data-modifier="${escapeHtml(option)}" aria-pressed="${active}">${escapeHtml(option)}</button>`;
        }).join("");
        const renderAddonButtons = () => {
            if (itemAddonOptions.length === 0) {
                return '<span class="small text-muted">No paid add-ons configured for this item.</span>';
            }
            return itemAddonOptions.map(option => {
                const active = modalAddons.some(addon => addon.label === option.label);
                return `<button type="button" class="btn btn-sm btn-outline-success rms-outline-button paid-addon-chip" data-addon-label="${escapeHtml(option.label)}" data-addon-amount="${option.amount}" aria-pressed="${active}">
                    ${escapeHtml(option.label)} +${currencySymble}${formatMoney(option.amount)}
                </button>`;
            }).join("");
        };
        const refreshAddonTotal = () => {
            $("#paid_addon_total").text(currencySymble + formatMoney(modalAddons.reduce((sum, addon) => sum + addon.amount, 0)));
        };
        Swal.fire({
            title: "Modifiers / Add-ons",
            html: `
                <div class="text-start">
                    <label class="form-label">Course</label>
                    <select class="form-select mb-2" id="modifier_course_input">${courseSelectOptions}</select>
                    <label class="form-label">Quick modifiers</label>
                    <div class="mb-2" id="modifier_quick_options">${modifierButtons}</div>
                    <label class="form-label">Paid add-ons</label>
                    <div class="mb-2 d-flex flex-wrap gap-1" id="paid_addon_options">${renderAddonButtons()}</div>
                    <div class="small text-muted mb-2">Add-on total: <span id="paid_addon_total">${currencySymble}${formatMoney(paidAddonTotal(order_item))}</span></div>
                    <label class="form-label">Kitchen notes</label>
                    <textarea class="form-control" id="modifier_notes_input" rows="4" placeholder="Example: less spicy, no onion">${escapeHtml(kitchenNote)}</textarea>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: "Save Modifiers",
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-light ml-1"
            },
            buttonsStyling: false,
            didOpen: () => {
                $("#modifier_quick_options .modifier-chip").on("click", function () {
                    const option = $(this).data("modifier");
                    let lines = normalizeModifierLines($("#modifier_notes_input").val());
                    const index = lines.indexOf(option);
                    if (index >= 0) {
                        lines.splice(index, 1);
                    } else {
                        lines.push(option);
                    }
                    $("#modifier_notes_input").val(lines.join("\n"));
                    $(this).attr("aria-pressed", String(index < 0));
                });
                $("#paid_addon_options .paid-addon-chip").on("click", function () {
                    const label = ($(this).data("addon-label") || "").toString();
                    const amount = toNumber($(this).data("addon-amount"));
                    const index = modalAddons.findIndex(addon => addon.label === label);
                    if (index >= 0) {
                        modalAddons.splice(index, 1);
                    } else {
                        modalAddons.push({label, amount});
                    }
                    $(this).attr("aria-pressed", String(index < 0));
                    refreshAddonTotal();
                });
            },
            preConfirm: () => {
                return {
                    course: normalizeCourseName($("#modifier_course_input").val()),
                    notes: normalizeModifierLines($("#modifier_notes_input").val()).join("\n"),
                    addons: normalizePaidAddons(modalAddons)
                };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                order_item.COURSE_NAME = result.value.course || "MAIN";
                order_item.DESCRIPTION = result.value.notes || "";
                order_item.PAID_ADDONS = result.value.addons;
                applyPaidAddons(order_item);
                recalculateItemAmounts(order_item, parseFloat(order_item.QNTY_BILLED) || 0);
                localStorage.setItem(localStorageKey, JSON.stringify(order_product_list));
                populate_order_product_table();
            }
        });
    };
    const clear_order_items = () => {
        if (order_product_list.length === 0) {
            return;
        }
        let savedItems = order_product_list.filter((item) => parseInt(item.ID) > 0);
        const hasSavedItems = savedItems.length > 0 && master && parseInt(master.ID, 10) > 0;
        Swal.fire({
            title: "Clear all items?",
            html: hasSavedItems ? `
                <div class="text-start">
                    <p class="mb-2">All unsaved items will be removed. Saved KOT items will be cancelled and kept in audit history.</p>
                    <label class="form-label">Cancel reason <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="clear_items_reason" rows="3" placeholder="Example: customer cancelled order"></textarea>
                </div>
            ` : "All unsaved items will be removed from this KOT.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Clear",
            customClass: {
                confirmButton: "btn btn-danger",
                cancelButton: "btn btn-light ml-1"
            },
            buttonsStyling: false,
            preConfirm: () => {
                if (!hasSavedItems) {
                    return "";
                }
                const reason = ($("#clear_items_reason").val() || "").trim();
                if (reason === "") {
                    Swal.showValidationMessage("Cancel reason is required");
                    return false;
                }
                return reason;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                if (!hasSavedItems) {
                    order_product_list = [];
                    localStorage.setItem(localStorageKey, JSON.stringify(order_product_list));
                    populate_order_product_table();
                    $('.product-info input[name="qty"]').val(0);
                    showNotification("All items cleared.", "success");
                    return;
                }

                requestManagerApproval("Approve item cancellation").then(pin => {
                    if (pin === null) {
                        return;
                    }
                    $.ajax({
                        url: "/api/rms_order/order_items_clear",
                        type: "POST",
                        data: {MASTER_ID: master.ID, CANCEL_REASON: result.value || "", MANAGER_PIN: pin || ""},
                        headers: {
                            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                            'mid': '<?= Session::getCompanyId() ?>',
                            'uid': '<?= Session::getAppUserId() ?>',
                            'channel': 'WEB',
                            'request-on': Date.now()
                        },
                        success: (resp) => {
                            let json = parseApiResponse(resp);
                            let success = parseInt(json.SUCCESS);
                            if (success > 0) {
                                master = json.RS;
                                update_voucher_badge();
                                order_product_list = [];
                                localStorage.setItem(localStorageKey, JSON.stringify(order_product_list));
                                populate_order_product_table();
                                load_cancelled_items();
                                $('.product-info input[name="qty"]').val(0);
                                showNotification("All items cleared.", "success");
                            } else {
                                showNotification(friendlyKotMessage(json.MESSAGE || json.MASSAGE || "Unable to clear saved items."), "error");
                            }
                        },
                        error: () => {
                            showNotification("A server error occurred while clearing items.", "error");
                        }
                    });
                });
            }
        });
    };
    const updateClock = () => {
        const now = new Date();
        const time = now.toLocaleTimeString('en-US', {hour12: false});
        $('#liveClock').html('<img src="/assets/img/icons/clock-icon.svg" alt="img" class="me-2">' + time);
    };
    const update_voucher_badge = () => {
        $("#voucher_no").text(master && master.VCH_NO ? master.VCH_NO : "New");
    };
    const submit_order_items = () => {
        $(document).on("click", "#save_kot_btn", () => {
            save_kot(false, "save_kot_btn");
        });
    };
    const save_print_kot_items = () => {
        $(document).on("click", "#save_print_kot_btn", () => {
            save_kot(true, "save_print_kot_btn");
        });
    };
    const hotelFoodAction = (action, successMessage) => {
        if (!hotelFood || !master || parseInt(master.ID, 10) <= 0) {
            return;
        }
        const button = action === "mark_served" ? $("#mark_room_food_served_btn") : $("#post_room_food_folio_btn");
        const defaultHtml = button.html();
        button.addClass("disabled").attr("aria-disabled", "true").html('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Working...');
        $.ajax({
            url: "/api/hotel_food_order/" + action,
            type: "POST",
            data: {KOT_MASTER_ID: parseInt(master.ID, 10)},
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                if (parseInt(json.SUCCESS, 10) > 0) {
                    if (action === "mark_served") {
                        $("#mark_room_food_served_btn").addClass("d-none");
                        showNotification("Room-service KOT marked served. You can now post it to the folio.", "success");
                    } else {
                        $("#post_room_food_folio_btn").addClass("d-none");
                        showNotification("Room-service charge posted to the guest folio.", "success");
                    }
                    return;
                }
                showNotification(json.MESSAGE || json.MASSAGE || "Room-service action failed.", "error");
                button.removeClass("disabled").attr("aria-disabled", "false").html(defaultHtml);
            },
            error: () => {
                showNotification("Room-service action failed.", "error");
                button.removeClass("disabled").attr("aria-disabled", "false").html(defaultHtml);
            }
        });
    };
    $(document).on("click", "#mark_room_food_served_btn", () => hotelFoodAction("mark_served", "MARKED_SERVED"));
    $(document).on("click", "#post_room_food_folio_btn", () => hotelFoodAction("post_to_folio", "FOLIO_POSTED"));
    const save_kot = (shouldPrint = false, activeButtonId = "save_kot_btn") => {
        if (kotSaving) {
            return;
        }
        if (order_product_list.length === 0) {
            showNotification("Please add at least one item to the order.", "error");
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
        localStorage.setItem(localStorageKey, JSON.stringify(order_product_list));
        populate_order_product_table();
        let submit_data = {};
        const orderContext = getOrderContext();
        submit_data["master"] = (master && parseInt(master.ID, 10) > 0)
                ? Object.assign({}, master, orderContext, {
                    VCH_TYPE: "KOT",
                    VOUCHER_GROUP: 35,
                    VCH_GROUP: 35,
                    CATEGORY: "KOT"
                })
                : Object.assign({}, master || {}, orderContext, {
                    TABLE_ID: hotelFood ? 0 : (parseInt($("#table_id").val()) || (master && master.TABLE_ID) || 0),
                    WAITER_ID: hotelFood ? 0 : (parseInt($("#waiter_id").val()) || (master && master.WAITER_ID) || 0),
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
        setKotSaveBusy(true, activeButtonId);
        $.ajax({
            url: "/api/rms_order/submit_order_items",
            type: "POST",
            data: submit_data,
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getAppUserId() ?>',
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = parseApiResponse(resp);
                let success = parseInt(json.SUCCESS);
                if (success > 0) {
                    let hadMaster = master && parseInt(master.ID, 10) > 0;
                    master = json.RS;
                    if (!hadMaster && master && master.UUID) {
                        localStorage.removeItem(localStorageKey);
                        localStorage.removeItem(orderContextKey);
                        localStorageKey = master.UUID;
                        orderContextKey = localStorageKey + ":order_context";
                        localStorage.setItem(orderContextKey, JSON.stringify(getOrderContext()));
                        const newUrl = hotelFood
                                ? '/order/hotel_food?booking_room_id=' + encodeURIComponent(orderContext.HOTEL_BOOKING_ROOM_ID || 0) + '&master_uuid=' + encodeURIComponent(master.UUID)
                                : '/order/update/' + master.UUID;
                        window.history.replaceState({path: newUrl}, '', newUrl);
                    }
                    update_voucher_badge();
                    get_order_product_list();
                    load_cancelled_items();
                    const voucherNo = master && master.VCH_NO ? " (" + master.VCH_NO + ")" : "";
                    showNotification("KOT saved successfully" + voucherNo + ".", "success");
                    if (shouldPrint || (rmsSettings.DEFAULT_KOT_PRINT_MODE || "NONE") !== "NONE") {
                        print_kot(() => {
                            setTimeout(() => {
                                window.location.href = hotelFood ? '/order/hotel_food?booking_room_id=' + encodeURIComponent(orderContext.HOTEL_BOOKING_ROOM_ID || 0) + '&master_uuid=' + encodeURIComponent(master.UUID) : '/order/dashboard';
                            }, 1500);
                        });
                    } else {
                        setTimeout(() => {
                            window.location.href = hotelFood ? '/order/hotel_food?booking_room_id=' + encodeURIComponent(orderContext.HOTEL_BOOKING_ROOM_ID || 0) + '&master_uuid=' + encodeURIComponent(master.UUID) : '/order/dashboard';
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
                setKotSaveBusy(false);
            }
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
            $.ajax({
                url: "/api/rms_order/register_print_audit",
                type: "POST",
                data: {DOC_TYPE: "KOT", UUID: master.UUID, PRINT_REASON: reason, PRINT_MODE: rmsSettings.DEFAULT_KOT_PRINT_MODE || "NONE"},
                headers: rmsHeaders(),
                success: (resp) => {
                    let json = parseApiResponse(resp);
                    if (parseInt(json.SUCCESS) > 0 && (json.PRINT_URL || json.PRINT_DATA)) {
                        const fallbackToBrowserWindows = () => {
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
                        };

                        if (window.NativePrinter && NativePrinter.isConfiguredForHardware() && json.PRINT_DATA) {
                            NativePrinter.printKot(json.PRINT_DATA, {
                                printMode: rmsSettings.DEFAULT_KOT_PRINT_MODE || "FULL",
                                autoPrintByStation: !!parseInt(rmsSettings.AUTO_PRINT_BY_STATION || 0)
                            }).then((res) => {
                                if (res && res.success) {
                                    showNotification("KOT printed successfully via " + (res.method || "Thermal Printer") + "!", "success");
                                } else if (res && res.fallback) {
                                    fallbackToBrowserWindows();
                                }
                                notifyComplete();
                            }).catch(err => {
                                NativePrinter.showPrinterNotConnectedAlert(err);
                                fallbackToBrowserWindows();
                                notifyComplete();
                            });
                        } else {
                            fallbackToBrowserWindows();
                            notifyComplete();
                        }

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
    const chnage_waiter = () => {
        $("#waiter_id").removeClass("is-invalid");
        if (master) {
            master.WAITER_ID = $("#waiter_id").val();
        }
        for (let i = 0; i < order_product_list.length; i++) {
            order_product_list[i]["WAITER_ID"] = $("#waiter_id").val();
        }
        localStorage.setItem(localStorageKey, JSON.stringify(order_product_list));
    };
    const validate_waiter_selection = () => {
        if (hotelFood) {
            return true;
        }
        if (parseInt(rmsSettings.REQUIRE_WAITER || 0) <= 0) {
            return true;
        }
        const orderContext = getOrderContext();
        if (orderContext.DELIVERY_MODE !== "DINE_IN") {
            return true;
        }
        const waiterId = parseInt($("#waiter_id").val()) || 0;
        if (waiterId > 0) {
            return true;
        }
        $("#waiter_id").addClass("is-invalid").focus();
        showNotification("Please select waiter before saving KOT.", "error");
        return false;
    };
</script>
</body>
</html>
