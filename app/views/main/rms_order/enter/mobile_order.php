<?php
$table = isset($data["table"]) && is_array($data["table"]) ? $data["table"] : array();
$products = isset($data["products"]) && is_array($data["products"]) ? $data["products"] : array();
$users = isset($data["users"]) && is_array($data["users"]) ? $data["users"] : array();
$selectedMenu = isset($data["selectedMenu"]) && is_array($data["selectedMenu"]) ? $data["selectedMenu"] : array();
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= app_name ?> - <?= htmlspecialchars(isset($selectedMenu["NAME"]) ? $selectedMenu["NAME"] : "Mobile Order", ENT_QUOTES, "UTF-8") ?></title>
        <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
        <link rel="stylesheet" href="/assets/plugins/tabler-icons/tabler-icons.css">
        <link rel="stylesheet" href="/assets/css/toastr.min.css">
        <link rel="stylesheet" href="/assets/css/style.css">
        <link rel="stylesheet" href="/assets/css/rms-module.css">
        <style>
            body {
                background: #f5f7fb;
            }
            .mobile-order-shell {
                max-width: 680px;
                margin: 0 auto;
                min-height: 100vh;
                background: #f5f7fb;
                padding-bottom: 118px;
            }
            .mobile-order-top {
                position: sticky;
                top: 0;
                z-index: 20;
                background: #ffffff;
                border-bottom: 1px solid #e5e7eb;
            }
            .mobile-product {
                border: 1px solid #e5e7eb;
                border-radius: 8px;
                background: #ffffff;
            }
            .mobile-product-img {
                width: 58px;
                height: 58px;
                border-radius: 8px;
                object-fit: cover;
                background: #eef1f5;
            }
            .mobile-cart-bar {
                position: fixed;
                left: 50%;
                bottom: 0;
                transform: translateX(-50%);
                width: min(680px, 100%);
                background: #ffffff;
                border-top: 1px solid #e5e7eb;
                box-shadow: 0 -8px 22px rgba(15, 23, 42, 0.08);
                z-index: 30;
            }
            .mobile-cart-items {
                max-height: 38vh;
                overflow-y: auto;
            }
            .mobile-pill-scroll {
                overflow-x: auto;
                white-space: nowrap;
                scrollbar-width: none;
            }
            .mobile-pill-scroll::-webkit-scrollbar {
                display: none;
            }
            .qty-stepper {
                min-width: 112px;
            }
            .qty-stepper .btn {
                width: 34px;
                height: 34px;
                padding: 0;
            }
            .qty-stepper input {
                width: 44px;
                height: 34px;
                text-align: center;
                padding: 0;
            }
            .mobile-product.item-unavailable {
                opacity: 0.62;
                border-color: #f1b5b5;
                background: #fff7f7;
            }
        </style>
    </head>
    <body>
        <div class="mobile-order-shell">
            <div class="mobile-order-top p-3">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <div>
                        <div class="small text-muted">Mobile Ordering</div>
                        <h5 class="mb-0"><?= htmlspecialchars(isset($table["TABLE_NAME"]) ? $table["TABLE_NAME"] : "Table", ENT_QUOTES, "UTF-8") ?></h5>
                        <div class="small text-muted"><?= htmlspecialchars(isset($table["SECTION"]) ? $table["SECTION"] : "", ENT_QUOTES, "UTF-8") ?></div>
                    </div>
                    <a class="btn btn-sm btn-outline-secondary" href="/order/dashboard"><i class="ti ti-layout-dashboard me-1"></i>Dashboard</a>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small mb-1">Waiter</label>
                        <select class="form-select form-select-sm" id="mobile_waiter_id">
                            <option value="0">Select waiter</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?= intval($user["ID"]) ?>" <?= intval($user["ID"]) === intval(Session::getAppUserId()) ? "selected" : "" ?>>
                                    <?= htmlspecialchars($user["NAME"], ENT_QUOTES, "UTF-8") ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-3">
                        <label class="form-label small mb-1">Covers</label>
                        <input type="number" min="1" step="1" class="form-control form-control-sm" id="mobile_guest_count" value="<?= max(1, intval(isset($table["CURRENT_GUEST_COUNT"]) ? $table["CURRENT_GUEST_COUNT"] : 1)) ?>">
                    </div>
                    <div class="col-3">
                        <label class="form-label small mb-1">Mode</label>
                        <select class="form-select form-select-sm" id="mobile_delivery_mode">
                            <option value="DINE_IN">Dine In</option>
                            <option value="TAKEAWAY">Takeaway</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <div class="input-icon-start position-relative">
                            <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                            <input type="text" class="form-control form-control-sm" id="mobile_product_search" placeholder="Search item, code, category" autocomplete="off">
                        </div>
                    </div>
                </div>
                <div class="mobile-pill-scroll mt-2" id="mobile_category_filters"></div>
            </div>

            <div class="p-3">
                <div class="row g-2" id="mobile_product_list"></div>
            </div>
        </div>

        <div class="mobile-cart-bar p-3">
            <div class="collapse" id="mobile_cart_panel">
                <div class="mobile-cart-items mb-3" id="mobile_cart_items"></div>
            </div>
            <div class="d-flex align-items-center justify-content-between gap-2">
                <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#mobile_cart_panel">
                    <i class="ti ti-shopping-cart me-1"></i><span id="mobile_cart_count">0</span>
                </button>
                <div class="flex-fill">
                    <div class="small text-muted">Total</div>
                    <div class="fw-bold fs-5" id="mobile_cart_total"><?= Session::getCurrencySymble() ?> 0.00</div>
                </div>
                <button class="btn btn-primary" id="mobile_save_kot_btn"><i class="ti ti-send me-1"></i>Save KOT</button>
            </div>
        </div>

        <script src="/assets/js/jquery-3.7.1.min.js"></script>
        <script src="/assets/js/bootstrap.bundle.min.js"></script>
        <script src="/assets/js/toastr.min.js"></script>
        <script src="/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
        <script src="/assets/js/feather.min.js"></script>
        <script src="/assets/js/script.js"></script>
        <script>
            const tableData = <?= json_encode($table) ?>;
            const products = <?= json_encode($products) ?>;
            const currencySymbol = '<?= Session::getCurrencySymble() ?>';
            const storageKey = "mobile-order:" + (tableData.UUID || tableData.ID || "table");
            let cart = [];
            let productSearch = "";
            let categoryFilter = "ALL";
            let savingKot = false;

            $(document).ready(() => {
                loadCart();
                renderCategories();
                renderProducts();
                renderCart();
                $("#mobile_product_search").on("input", function () {
                    productSearch = normalizeText($(this).val());
                    renderProducts();
                });
                $("#mobile_category_filters").on("click", "button", function () {
                    categoryFilter = $(this).data("category") || "ALL";
                    renderCategories();
                    renderProducts();
                });
                $("#mobile_save_kot_btn").on("click", saveMobileKot);
            });

            const apiHeaders = () => ({
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                });

            const parseApiResponse = (resp) => typeof resp === "string" ? JSON.parse(resp) : resp;

            const escapeHtml = (value) => $("<div>").text(value || "").html();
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
                    return `<tr><td><div class="fw-semibold">${escapeHtml(ingredient)}</div><div class="small text-muted">${escapeHtml(menu)}</div></td><td class="text-end">${required.toFixed(3)} ${escapeHtml(unit)}</td><td class="text-end">${available.toFixed(3)} ${escapeHtml(unit)}</td><td class="text-end text-danger fw-semibold">${shortage.toFixed(3)} ${escapeHtml(unit)}</td></tr>`;
                }).join("");
                Swal.fire({
                    title: title,
                    icon: "warning",
                    width: 820,
                    html: `<div class="table-responsive text-start"><table class="table table-sm mb-0"><thead><tr><th>Ingredient / Menu</th><th class="text-end">Required</th><th class="text-end">Available</th><th class="text-end">Short</th></tr></thead><tbody>${htmlRows}</tbody></table></div>`,
                    confirmButtonText: "OK"
                });
            };
            const productByPricingId = (pricingId) => products.find(row => parseInt(row.ID) === parseInt(pricingId));
            const isProductUnavailable = (product) => {
                return !!product && (parseInt(product.RMS_UNAVAILABLE || 0) > 0 || (product.RMS_AVAILABILITY_STATUS || "AVAILABLE").toString().toUpperCase() === "UNAVAILABLE");
            };
            const showUnavailableProductMessage = (product) => {
                const reason = product && product.RMS_UNAVAILABLE_REASON ? " Reason: " + product.RMS_UNAVAILABLE_REASON : "";
                toastr.error((product && product.ITEM_NAME ? product.ITEM_NAME : "This item") + " is unavailable." + reason, "Mobile Order", {closeButton: true, tapToDismiss: false});
            };
            const unavailableCartItems = () => cart.filter(item => isProductUnavailable(productByPricingId(item.PRICING_ID)));

            const normalizeText = (value) => (value || "").toString().toLowerCase().replace(/\s+/g, " ").trim();

            const toNumber = (value) => {
                const parsed = parseFloat(value);
                return isNaN(parsed) ? 0 : parsed;
            };

            const formatMoney = (value) => toNumber(value).toFixed(2);

            const loadCart = () => {
                try {
                    cart = JSON.parse(localStorage.getItem(storageKey)) || [];
                } catch (e) {
                    cart = [];
                }
            };

            const persistCart = () => localStorage.setItem(storageKey, JSON.stringify(cart));

            const productImage = (product) => {
                const image = product.IMAGE || product.PRODUCT_IMAGE || product.IMG || "";
                return image !== "" ? image : "/assets/img/products/pos-product-01.png";
            };

            const productPrice = (product) => toNumber(product.PRICE_WITH_TAX_SU || product.PRICE || product.MRP_SU || 0);

            const productMatches = (product) => {
                if (categoryFilter !== "ALL" && (product.CATEGORY_NAME || "Other") !== categoryFilter) {
                    return false;
                }
                if (productSearch === "") {
                    return true;
                }
                const text = normalizeText([
                    product.ITEM_NAME,
                    product.ITEM_CODE,
                    product.CATEGORY_NAME,
                    product.GROUP_NAME,
                    product.BATCH_NO
                ].join(" "));
                return productSearch.split(" ").every(term => text.indexOf(term) >= 0);
            };

            const renderCategories = () => {
                const categories = ["ALL"].concat([...new Set(products.map(product => product.CATEGORY_NAME || "Other"))].sort());
                $("#mobile_category_filters").html(categories.map(category => {
                    const active = category === categoryFilter;
                    const label = category === "ALL" ? "All" : category;
                    return `<button type="button" class="btn btn-sm btn-outline-primary rms-outline-button me-1" data-category="${escapeHtml(category)}" aria-pressed="${active}">${escapeHtml(label)}</button>`;
                }).join(""));
            };

            const renderProducts = () => {
                const rows = products.filter(productMatches);
                const list = $("#mobile_product_list");
                list.empty();
                if (rows.length === 0) {
                    list.html('<div class="col-12"><div class="text-center text-muted border rounded p-4 bg-white">No items found</div></div>');
                    return;
                }
                rows.forEach(product => {
                    const qty = cart.filter(item => parseInt(item.PRICING_ID) === parseInt(product.ID)).reduce((sum, item) => sum + parseInt(item.QNTY_BILLED || 0), 0);
                    const unavailable = isProductUnavailable(product);
                    list.append(`
                        <div class="col-12">
                            <div class="mobile-product ${unavailable ? "item-unavailable" : ""} p-2 d-flex align-items-center gap-2">
                                <img class="mobile-product-img" src="${escapeHtml(productImage(product))}" alt="">
                                <div class="flex-fill min-w-0">
                                    <div class="fw-semibold">${escapeHtml(product.ITEM_NAME)}</div>
                                    <div class="small text-muted">${escapeHtml(product.CATEGORY_NAME || "")}</div>
                                    <div class="fw-bold">${currencySymbol} ${formatMoney(productPrice(product))}</div>
                                    ${unavailable ? `<span class="badge bg-danger">Unavailable</span>` : ``}
                                </div>
                                <div class="qty-stepper d-flex align-items-center justify-content-end">
                                    <button class="btn btn-outline-secondary btn-sm" onclick="changeProductQty(${parseInt(product.ID)}, -1)"><i class="ti ti-minus"></i></button>
                                    <input class="form-control form-control-sm mx-1" value="${qty}" readonly>
                                    <button class="btn btn-primary btn-sm" ${unavailable ? "disabled" : ""} onclick="changeProductQty(${parseInt(product.ID)}, 1)"><i class="ti ti-plus"></i></button>
                                </div>
                            </div>
                        </div>
                    `);
                });
            };

            const changeProductQty = (pricingId, delta) => {
                pricingId = parseInt(pricingId);
                const product = products.find(row => parseInt(row.ID) === pricingId);
                if (!product) {
                    return;
                }
                if (delta > 0) {
                    if (isProductUnavailable(product)) {
                        showUnavailableProductMessage(product);
                        return;
                    }
                    const existing = cart.find(item => parseInt(item.PRICING_ID) === pricingId && parseInt(item.ID || 0) <= 0 && (item.DESCRIPTION || "") === "");
                    if (existing) {
                        existing.QNTY_BILLED = parseInt(existing.QNTY_BILLED || 0) + 1;
                        existing.QNTY = existing.QNTY_BILLED;
                        recalculateItem(existing);
                    } else {
                        cart.push(createOrderItem(product, 1));
                    }
                } else {
                    const index = cart.map((item, i) => ({item, i})).filter(row => parseInt(row.item.PRICING_ID) === pricingId).map(row => row.i).pop();
                    if (index >= 0) {
                        cart[index].QNTY_BILLED = parseInt(cart[index].QNTY_BILLED || 0) - 1;
                        cart[index].QNTY = cart[index].QNTY_BILLED;
                        if (cart[index].QNTY_BILLED <= 0) {
                            cart.splice(index, 1);
                        } else {
                            recalculateItem(cart[index]);
                        }
                    }
                }
                persistCart();
                renderProducts();
                renderCart();
            };

            const createOrderItem = (product, qty) => {
                const item = {
                    ID: 0,
                    MASTER_ID: 0,
                    TABLE_ID: tableData.ID || 0,
                    WAITER_ID: $("#mobile_waiter_id").val() || 0,
                    MODULE_TYPE: "KOT",
                    MODULE_ID: 0,
                    LONGDATE: <?= time() ?>,
                    LEDGER_ID: 1,
                    LEDGER_NAME: "CASH",
                    VCH_TYPE: "KOT",
                    VCH_NO: "",
                    VOUCHER_GROUP: <?= voucherGroup::KOT ?>,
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
                    MRP: product.MRP_SU,
                    PRICE: product.PRICE_WITH_TAX_SU,
                    PRICE_INCL_TAX: product.PRICE_WITH_TAX_SU,
                    PRICE_EXCL_TAX: product.PRICE_WITHOUT_TAX_SU,
                    COST: product.COST_WITH_TAX_SU,
                    COST_INCL_TAX: product.COST_WITH_TAX_SU,
                    COST_EXCL_TAX: product.COST_WITHOUT_TAX_SU,
                    TAX_CLASS: product.TAX_CLASS,
                    TAX_TYPE: product.TAX_TYPE,
                    TAX_PERCENTAGE: product.TAX_PERCENTAGE || 0,
                    GST_PERCENTAGE: product.GST_PERCENTAGE || 0,
                    VAT_TAX_PERCENTAGE: product.VAT_PERCENTAGE || 0,
                    CESS_PERCENTAGE: product.CESS_PERCENTAGE || 0
                };
                recalculateItem(item);
                return item;
            };

            const recalculateItem = (item) => {
                const qty = toNumber(item.QNTY_BILLED || item.QNTY || 0);
                const priceExcl = toNumber(item.PRICE_EXCL_TAX);
                const priceIncl = toNumber(item.PRICE_INCL_TAX || item.PRICE);
                const mrp = toNumber(item.MRP);
                const costIncl = toNumber(item.COST_INCL_TAX);
                const costExcl = toNumber(item.COST_EXCL_TAX);
                const taxAmount = qty * priceExcl * (toNumber(item.TAX_PERCENTAGE) / 100);
                const gstAmount = qty * priceExcl * (toNumber(item.GST_PERCENTAGE) / 100);
                const vatAmount = qty * priceExcl * (toNumber(item.VAT_TAX_PERCENTAGE) / 100);
                const cessAmount = qty * priceExcl * (toNumber(item.CESS_PERCENTAGE) / 100);
                const itemExcl = qty * priceExcl;
                const itemIncl = qty * priceIncl;

                item.TAX_AMOUNT = taxAmount;
                item.CGST_AMOUNT = gstAmount / 2;
                item.SGST_AMOUNT = gstAmount / 2;
                item.IGST_AMOUNT = gstAmount;
                item.VAT_AMOUNT = vatAmount;
                item.CESS_AMOUNT = cessAmount;
                item.MRP_TOTAL = qty * mrp;
                item.BILLED_AMOUNT = itemIncl;
                item.BILLED_AMOUNT_INCL_TAX = itemIncl;
                item.BILLED_AMOUNT_EXCL_TAX = itemExcl;
                item.ITEM_TOTAL = itemIncl;
                item.ITEM_TOTAL_INCL_TAX = itemIncl;
                item.ITEM_TOTAL_EXCL_TAX = itemExcl;
                item.TOTAL_TAX_AMOUNT = taxAmount;
                item.TOTAL_CGST_VALUE = item.CGST_AMOUNT;
                item.TOTAL_SGST_VALUE = item.SGST_AMOUNT;
                item.TOTAL_IGST_VALUE = item.IGST_AMOUNT;
                item.TOTAL_GST_AMOUNT = gstAmount;
                item.TOTAL_VAT_AMOUNT = vatAmount;
                item.TOTAL_CESS_AMOUNT = cessAmount;
                item.TOTAL_TAX = taxAmount + gstAmount + vatAmount + cessAmount;
                item.TOTAL_AMOUNT = itemIncl;
                item.TOTAL_AMOUNT_INCL_TAX = itemIncl;
                item.TOTAL_AMOUNT_EXCL_TAX = itemExcl;
                item.COST_TOTAL = qty * costIncl;
                item.COST_TOTAL_INCL_TAX = qty * costIncl;
                item.COST_TOTAL_EXCL_TAX = qty * costExcl;
            };

            const cartTotal = () => cart.reduce((sum, item) => sum + toNumber(item.TOTAL_AMOUNT), 0);

            const renderCart = () => {
                $("#mobile_cart_count").text(cart.reduce((sum, item) => sum + parseInt(item.QNTY_BILLED || 0), 0));
                $("#mobile_cart_total").text(currencySymbol + " " + formatMoney(cartTotal()));
                const wrap = $("#mobile_cart_items");
                wrap.empty();
                if (cart.length === 0) {
                    wrap.html('<div class="text-muted text-center py-3">No items added</div>');
                    return;
                }
                cart.forEach((item, index) => {
                    wrap.append(`
                        <div class="border rounded p-2 mb-2 bg-light">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <div>
                                    <div class="fw-semibold">${escapeHtml(item.ITEM_NAME)}</div>
                                    ${item.DESCRIPTION ? `<div class="small text-muted">${escapeHtml(item.DESCRIPTION)}</div>` : ``}
                                    <button class="btn btn-link btn-sm p-0" onclick="editItemNote(${index})">Note</button>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold">${currencySymbol} ${formatMoney(item.TOTAL_AMOUNT)}</div>
                                    <div class="small text-muted">x${parseInt(item.QNTY_BILLED || 0)}</div>
                                </div>
                            </div>
                        </div>
                    `);
                });
            };

            const editItemNote = (index) => {
                const item = cart[index];
                if (!item) {
                    return;
                }
                Swal.fire({
                    title: "Kitchen note",
                    input: "textarea",
                    inputValue: item.DESCRIPTION || "",
                    inputPlaceholder: "Example: less spicy, no onion",
                    showCancelButton: true,
                    confirmButtonText: "Save"
                }).then(result => {
                    if (result.isConfirmed) {
                        item.DESCRIPTION = result.value || "";
                        persistCart();
                        renderCart();
                    }
                });
            };

            const validateMobileOrder = () => {
                if (cart.length === 0) {
                    toastr.error("Add at least one item.", "Mobile Order", {closeButton: true, tapToDismiss: false});
                    return false;
                }
                if (parseInt($("#mobile_waiter_id").val() || 0) <= 0) {
                    toastr.error("Select waiter.", "Mobile Order", {closeButton: true, tapToDismiss: false});
                    return false;
                }
                if (parseInt($("#mobile_guest_count").val() || 0) <= 0 && $("#mobile_delivery_mode").val() === "DINE_IN") {
                    toastr.error("Enter covers.", "Mobile Order", {closeButton: true, tapToDismiss: false});
                    return false;
                }
                const unavailable = unavailableCartItems();
                if (unavailable.length > 0) {
                    const names = [...new Set(unavailable.map(item => item.ITEM_NAME || "Item"))].slice(0, 3).join(", ");
                    toastr.error("Remove unavailable item before saving: " + names, "Mobile Order", {closeButton: true, tapToDismiss: false});
                    return false;
                }
                return true;
            };

            const saveMobileKot = () => {
                if (savingKot || !validateMobileOrder()) {
                    return;
                }
                savingKot = true;
                $("#mobile_save_kot_btn").prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving');
                const mode = $("#mobile_delivery_mode").val() || "DINE_IN";
                const context = {
                    DELIVERY_MODE: mode,
                    ORDER_SOURCE: mode === "DINE_IN" ? "" : "Mobile",
                    ORDER_REFF: mode === "DINE_IN" ? "" : "MOB-" + Date.now().toString().slice(-6),
                    GUEST_COUNT: parseInt($("#mobile_guest_count").val() || 0),
                    NOTES: "Mobile order",
                    RMS_MENU_ID: <?= intval(isset($selectedMenu["ID"]) ? $selectedMenu["ID"] : 0) ?>
                };
                const items = {};
                cart.forEach((item, index) => {
                    item.WAITER_ID = $("#mobile_waiter_id").val() || 0;
                    item.TABLE_ID = tableData.ID || 0;
                    item.LONGDATE = Math.floor(Date.now() / 1000);
                    recalculateItem(item);
                    items[index] = Object.assign({}, item);
                });

                $.ajax({
                    url: "/api/rms_order/submit_order_items",
                    type: "POST",
                    data: {master: null, order_context: context, items: items},
                    headers: apiHeaders(),
                    success: (resp) => {
                        const json = parseApiResponse(resp);
                        if (parseInt(json.SUCCESS) > 0) {
                            cart = [];
                            persistCart();
                            renderCart();
                            renderProducts();
                            Swal.fire("Saved", "KOT " + (json.RS && json.RS.VCH_NO ? json.RS.VCH_NO : "") + " sent to kitchen.", "success");
                        } else {
                            if ((json.MESSAGE || json.MASSAGE) === "INGREDIENT_STOCK_SHORT") {
                                showIngredientShortagePopup(json, "KOT ingredient short");
                                return;
                            }
                            const message = (json.MESSAGE || json.MASSAGE) === "INGREDIENT_STOCK_SHORT" ? "Ingredient stock is not enough for one or more recipe items." : (json.MESSAGE || json.MASSAGE || "KOT save failed.");
                            toastr.error(message, "Mobile Order", {closeButton: true, tapToDismiss: false});
                        }
                    },
                    error: () => {
                        toastr.error("KOT save failed.", "Mobile Order", {closeButton: true, tapToDismiss: false});
                    },
                    complete: () => {
                        savingKot = false;
                        $("#mobile_save_kot_btn").prop("disabled", false).html('<i class="ti ti-send me-1"></i>Save KOT');
                    }
                });
            };
        </script>
    </body>
</html>
