<?php
require view_path . "/global/head.php";

$products = isset($data["products"]) && is_array($data["products"]) ? $data["products"] : array();
$productJson = json_encode($products, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>
<link rel="stylesheet" href="/assets/css/rms-module.css">
<style>
    .rms-availability-shell {
        background: #f6f7fb;
        min-height: 100vh;
    }
    .rms-availability-hero {
        background: #111827;
        border-radius: 8px;
        color: #fff;
        margin-bottom: 14px;
        padding: 20px;
    }
    .rms-availability-hero p {
        color: rgba(255, 255, 255, .72);
        margin-bottom: 0;
    }
    .rms-availability-metrics {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 14px;
    }
    .rms-availability-metric {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        min-height: 88px;
        padding: 13px;
    }
    .rms-availability-metric .label {
        color: #667085;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0;
        text-transform: uppercase;
    }
    .rms-availability-metric .value {
        color: #111827;
        font-size: 23px;
        font-weight: 800;
        line-height: 1.2;
        margin-top: 8px;
    }
    .rms-availability-panel {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 14px;
    }
    .rms-availability-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        justify-content: space-between;
        margin-bottom: 12px;
    }
    .rms-availability-toolbar .filters,
    .rms-availability-toolbar .actions {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .rms-availability-toolbar .form-control,
    .rms-availability-toolbar .form-select {
        min-width: 170px;
    }
    .rms-quick-reasons {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 12px;
    }
    .rms-availability-table th,
    .rms-availability-table td {
        vertical-align: middle;
    }
    .rms-availability-table thead th {
        background: #f9fafb;
        color: #475467;
        font-size: 12px;
        letter-spacing: 0;
        text-transform: uppercase;
    }
    .rms-empty-state {
        color: #667085;
        padding: 30px 0;
        text-align: center;
    }
    @media (max-width: 1199px) {
        .rms-availability-metrics { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 767px) {
        .rms-availability-metrics { grid-template-columns: repeat(1, minmax(0, 1fr)); }
        .rms-availability-toolbar { display: block; }
        .rms-availability-toolbar .filters,
        .rms-availability-toolbar .actions { margin-top: 8px; }
        .rms-availability-toolbar .form-control,
        .rms-availability-toolbar .form-select { min-width: 100%; }
    }
</style>

<div class="page-wrapper rms-module-shell rms-availability-shell">
    <div class="content">
        <div class="page-header rms-module-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Item Availability</h4>
                    <h6>Control what can be ordered from POS, waiter mobile and public QR</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li><a href="/order/dashboard" data-bs-toggle="tooltip" data-bs-placement="top" title="Dashboard"><i class="ti ti-layout-dashboard"></i></a></li>
                <li><a href="/order/control" data-bs-toggle="tooltip" data-bs-placement="top" title="Control Center"><i class="ti ti-apps"></i></a></li>
                <li><a href="/order/recipes" data-bs-toggle="tooltip" data-bs-placement="top" title="Recipes"><i class="ti ti-bowl"></i></a></li>
            </ul>
        </div>

        <div class="rms-module-hero rms-availability-hero">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <div class="text-uppercase small text-white-50 mb-1">Menu control</div>
                    <h2 class="mb-2">Stop unavailable items before orders are taken</h2>
                    <p>Mark items unavailable manually, see recipe shortage blocks, and bulk restore items when the kitchen is ready.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="/order/control" class="btn btn-light me-2"><i class="ti ti-arrow-left me-1"></i>Control Center</a>
                    <button type="button" class="btn btn-primary" id="availability_refresh_btn"><i class="ti ti-refresh me-1"></i>Refresh</button>
                </div>
            </div>
        </div>

        <div class="rms-module-metrics rms-availability-metrics" style="--rms-metric-columns: 5;">
            <div class="rms-module-metric rms-availability-metric"><div class="label">Menu Items</div><div class="value" id="metric_menu_items">0</div></div>
            <div class="rms-module-metric rms-availability-metric"><div class="label">Available</div><div class="value" id="metric_available">0</div></div>
            <div class="rms-module-metric rms-availability-metric"><div class="label">Unavailable</div><div class="value" id="metric_unavailable">0</div></div>
            <div class="rms-module-metric rms-availability-metric"><div class="label">Recipe Short</div><div class="value" id="metric_recipe_short">0</div></div>
            <div class="rms-module-metric rms-availability-metric"><div class="label">Hidden Raw Items</div><div class="value" id="metric_hidden_raw">0</div></div>
        </div>

        <div class="rms-module-panel rms-module-panel-pad rms-availability-panel">
            <div class="rms-module-toolbar rms-availability-toolbar">
                <div>
                    <h5 class="mb-1">Availability List</h5>
                    <div class="text-muted" id="availability_scope_label">Showing menu/sellable items only.</div>
                </div>
                <div class="filters">
                    <input type="search" class="form-control" id="availability_search" placeholder="Search item, category, reason">
                    <select class="form-select" id="availability_status_filter">
                        <option value="ALL">All Status</option>
                        <option value="AVAILABLE">Available</option>
                        <option value="UNAVAILABLE">Unavailable</option>
                    </select>
                    <select class="form-select" id="availability_source_filter">
                        <option value="ALL">All Sources</option>
                        <option value="MANUAL">Manual</option>
                        <option value="RECIPE_SHORT">Recipe Short</option>
                        <option value="STOCK_ZERO">Stock Zero</option>
                    </select>
                    <select class="form-select" id="availability_category_filter">
                        <option value="ALL">All Categories</option>
                    </select>
                    <label class="d-inline-flex align-items-center gap-2 small text-muted mb-0">
                        <input type="checkbox" class="form-check-input mt-0" id="availability_show_all">
                        Show all stock items
                    </label>
                </div>
            </div>

            <div class="rms-quick-reasons">
                <button type="button" class="btn btn-sm btn-outline-danger" data-reason="Out of stock">Out of stock</button>
                <button type="button" class="btn btn-sm btn-outline-danger" data-reason="Kitchen stopped">Kitchen stopped</button>
                <button type="button" class="btn btn-sm btn-outline-danger" data-reason="Not prepared today">Not prepared today</button>
                <button type="button" class="btn btn-sm btn-outline-danger" data-reason="Seasonal unavailable">Seasonal unavailable</button>
                <button type="button" class="btn btn-sm btn-outline-danger" data-reason="Ingredient shortage">Ingredient shortage</button>
            </div>

            <div class="rms-module-toolbar rms-availability-toolbar">
                <div class="actions">
                    <button type="button" class="btn btn-sm btn-outline-dark" id="select_visible_btn"><i class="ti ti-checks me-1"></i>Select Visible</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="clear_selection_btn"><i class="ti ti-x me-1"></i>Clear</button>
                    <span class="badge bg-dark" id="selected_count_badge">0 selected</span>
                </div>
                <div class="actions">
                    <button type="button" class="btn btn-sm btn-outline-danger" id="bulk_unavailable_btn"><i class="ti ti-circle-off me-1"></i>Mark Unavailable</button>
                    <button type="button" class="btn btn-sm btn-success" id="bulk_available_btn"><i class="ti ti-circle-check me-1"></i>Mark Available</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table rms-module-table rms-availability-table" id="availability_table">
                    <thead>
                        <tr>
                            <th style="width: 40px;"><input type="checkbox" class="form-check-input" id="availability_select_all"></th>
                            <th>Item</th>
                            <th>Group / Category</th>
                            <th class="text-end">Stock</th>
                            <th>Status</th>
                            <th>Source</th>
                            <th>Reason</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody><tr><td colspan="8" class="rms-module-empty rms-empty-state">Loading availability...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let productMaster = <?= $productJson ? $productJson : "[]" ?>;
    let availabilityRows = [];
    let availabilitySearch = "";
    let availabilityStatusFilter = "ALL";
    let availabilitySourceFilter = "ALL";
    let availabilityCategoryFilter = "ALL";
    let availabilityShowAll = false;
    let selectedPricingIds = {};
    let lastQuickReason = "Out of stock";

    const parseApiResponse = (resp) => {
        if (typeof resp === "object") {
            return resp || {};
        }
        try {
            return JSON.parse(resp || "{}");
        } catch (e) {
            return {};
        }
    };

    const rmsHeaders = () => ({
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        });

    const escapeHtml = (value) => $("<div>").text(value === null || typeof value === "undefined" ? "" : value).html();
    const normalizeSearch = (value) => (value || "").toString().toLowerCase().replace(/\s+/g, " ").trim();
    const intVal = (value) => parseInt(value || 0);
    const floatVal = (value) => parseFloat(value || 0);
    const qty = (value) => floatVal(value).toFixed(3);

    const notifySuccess = (message, title = "Availability") => {
        if (typeof toastr !== "undefined") {
            toastr.success(message, title, {closeButton: true, tapToDismiss: false});
            return;
        }
        alert(message);
    };

    const notifyError = (message, title = "Availability") => {
        if (typeof toastr !== "undefined") {
            toastr.error(message, title, {closeButton: true, tapToDismiss: false});
            return;
        }
        alert(message);
    };

    const productHasField = (product, field) => Object.prototype.hasOwnProperty.call(product || {}, field);
    const truthyText = (value) => ["1", "Y", "YES", "TRUE", "ON", "SALE", "MENU"].indexOf((value || "").toString().toUpperCase().trim()) >= 0;

    const productStock = (product) => {
        if (!product) {
            return 0;
        }
        if (typeof product.AVAILABLE_STOCK !== "undefined") {
            return floatVal(product.AVAILABLE_STOCK);
        }
        return floatVal(product.CLOSING_STOCK);
    };

    const productCategoryText = (product) => normalizeSearch([
            product.GROUP_NAME,
            product.CATEGORY_NAME,
            product.WEB_CATEGORY,
            product.SUPPLY_TYPE
        ].join(" "));

    const productSalePrice = (product) => {
        if (!product) {
            return 0;
        }
        if (floatVal(product.PRICE_INCL_TAX) > 0) {
            return floatVal(product.PRICE_INCL_TAX);
        }
        if (floatVal(product.PRICE_WITH_TAX_SU) > 0) {
            return floatVal(product.PRICE_WITH_TAX_SU);
        }
        if (floatVal(product.PRICE) > 0) {
            return floatVal(product.PRICE);
        }
        return floatVal(product.MRP);
    };

    const isMenuProduct = (product) => {
        if (!product) {
            return false;
        }
        const explicitSaleFields = ["SHOW_IN_SALE", "SHOW_SALE", "IS_SALE", "CAN_SALE", "SALE_ITEM", "IS_MENU_ITEM", "MENU_ITEM", "SHOW_IN_POS", "SHOW_IN_RMS", "SELL_ON_PORTALS"];
        if (explicitSaleFields.some(field => productHasField(product, field) && truthyText(product[field]))) {
            return true;
        }
        const category = productCategoryText(product);
        const rawWords = ["raw", "ingredient", "material", "packing", "packaging", "consumable", "purchase", "store item"];
        if (rawWords.some(word => category.indexOf(word) >= 0)) {
            return false;
        }
        const menuWords = ["menu", "food", "restaurant", "kitchen", "beverage", "drink", "snack", "starter", "main course", "dessert", "breakfast", "lunch", "dinner"];
        if (menuWords.some(word => category.indexOf(word) >= 0)) {
            return true;
        }
        return productSalePrice(product) > 0;
    };

    const rowStatus = (row) => (row.STATUS || "AVAILABLE").toString().toUpperCase() === "UNAVAILABLE" ? "UNAVAILABLE" : "AVAILABLE";
    const rowSource = (row) => {
        if (intVal(row.RMS_RECIPE_HAS_SHORTAGE) > 0 && intVal(row.AVAILABILITY_ID) <= 0) {
            return "RECIPE_SHORT";
        }
        if (intVal(row.AVAILABILITY_ID) > 0) {
            return "MANUAL";
        }
        if (productStock(row) <= 0) {
            return "STOCK_ZERO";
        }
        return "AUTO";
    };

    const rowSearchText = (row) => normalizeSearch([
            row.ITEM_NAME,
            row.ITEM_CODE,
            row.BATCH_NO,
            row.GROUP_NAME,
            row.CATEGORY_NAME,
            row.STATUS,
            row.REASON,
            rowSource(row).replace("_", " ")
        ].join(" "));

    const filteredRows = () => availabilityRows.filter(row => {
            if (!availabilityShowAll && !isMenuProduct(row)) {
                return false;
            }
            const statusOk = availabilityStatusFilter === "ALL" || rowStatus(row) === availabilityStatusFilter;
            const sourceOk = availabilitySourceFilter === "ALL" || rowSource(row) === availabilitySourceFilter;
            const categoryOk = availabilityCategoryFilter === "ALL" || (row.CATEGORY_NAME || "-") === availabilityCategoryFilter;
            const searchOk = availabilitySearch === "" || availabilitySearch.split(" ").every(term => rowSearchText(row).indexOf(term) >= 0);
            return statusOk && sourceOk && categoryOk && searchOk;
    });

    const load_availability = () => {
        $.ajax({
            url: "/api/rms_order/get_item_availability",
            type: "GET",
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                availabilityRows = intVal(json.SUCCESS) > 0 ? (json.RS || []) : [];
                productMaster = availabilityRows;
                buildCategoryFilter();
                render_availability();
            },
            error: () => notifyError("Could not load item availability.")
        });
    };

    const buildCategoryFilter = () => {
        const current = $("#availability_category_filter").val() || "ALL";
        const categories = {};
        availabilityRows.forEach(row => {
            const category = row.CATEGORY_NAME || "-";
            if (availabilityShowAll || isMenuProduct(row)) {
                categories[category] = true;
            }
        });
        const options = Object.keys(categories).sort().map(category => `<option value="${escapeHtml(category)}">${escapeHtml(category)}</option>`).join("");
        $("#availability_category_filter").html('<option value="ALL">All Categories</option>' + options);
        if (current !== "ALL" && categories[current]) {
            $("#availability_category_filter").val(current);
        } else {
            availabilityCategoryFilter = "ALL";
            $("#availability_category_filter").val("ALL");
        }
    };

    const updateMetrics = () => {
        const menuRows = availabilityRows.filter(isMenuProduct);
        const activeScopeRows = availabilityShowAll ? availabilityRows : menuRows;
        const unavailable = activeScopeRows.filter(row => rowStatus(row) === "UNAVAILABLE").length;
        const recipeShort = activeScopeRows.filter(row => intVal(row.RMS_RECIPE_HAS_SHORTAGE) > 0).length;
        $("#metric_menu_items").text(menuRows.length);
        $("#metric_available").text(activeScopeRows.length - unavailable);
        $("#metric_unavailable").text(unavailable);
        $("#metric_recipe_short").text(recipeShort);
        $("#metric_hidden_raw").text(Math.max(0, availabilityRows.length - menuRows.length));
        $("#availability_scope_label").text(availabilityShowAll ? "Showing all stock items." : "Showing menu/sellable items only. Raw and ingredient stock items are hidden.");
    };

    const sourceBadge = (source) => {
        if (source === "RECIPE_SHORT") {
            return '<span class="badge bg-warning text-dark">Recipe Short</span>';
        }
        if (source === "MANUAL") {
            return '<span class="badge bg-primary">Manual</span>';
        }
        if (source === "STOCK_ZERO") {
            return '<span class="badge bg-secondary">Stock Zero</span>';
        }
        return '<span class="badge bg-light text-dark border">Auto</span>';
    };

    const render_availability = () => {
        updateMetrics();
        const rows = filteredRows();
        const tbody = $("#availability_table tbody");
        tbody.empty();
        $("#selected_count_badge").text(Object.keys(selectedPricingIds).length + " selected");
        if (rows.length === 0) {
            tbody.html('<tr><td colspan="8" class="rms-empty-state">No availability rows found</td></tr>');
            return;
        }
        rows.forEach(row => {
            const status = rowStatus(row);
            const unavailable = status === "UNAVAILABLE";
            const source = rowSource(row);
            const checked = selectedPricingIds[intVal(row.ID)] ? "checked" : "";
            const disabledAction = source === "RECIPE_SHORT" && intVal(row.AVAILABILITY_ID) <= 0 ? "disabled" : "";
            const statusBadge = unavailable ? '<span class="badge bg-danger">Unavailable</span>' : '<span class="badge bg-success">Available</span>';
            const actionText = unavailable ? "Mark Available" : "Mark Unavailable";
            const actionClass = unavailable ? "btn-success" : "btn-outline-danger";
            tbody.append(`
                <tr>
                    <td><input type="checkbox" class="form-check-input availability-row-check" data-id="${intVal(row.ID)}" ${checked}></td>
                    <td><div class="fw-semibold">${escapeHtml(row.ITEM_NAME || "-")}</div><div class="small text-muted">${escapeHtml(row.BATCH_NO || row.ITEM_CODE || "")}</div></td>
                    <td><div>${escapeHtml(row.GROUP_NAME || "-")}</div><div class="small text-muted">${escapeHtml(row.CATEGORY_NAME || "")}</div></td>
                    <td class="text-end">${qty(productStock(row))} ${escapeHtml(row.UNIT || "")}</td>
                    <td>${statusBadge}</td>
                    <td>${sourceBadge(source)}</td>
                    <td>${escapeHtml(row.REASON || "-")}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm ${actionClass}" ${disabledAction} onclick="toggle_item_availability(${intVal(row.ID)}, '${unavailable ? "AVAILABLE" : "UNAVAILABLE"}', this)">${actionText}</button>
                    </td>
                </tr>
            `);
        });
    };

    const save_availability = (pricingId, status, reason, button = null) => {
        const row = availabilityRows.find(item => intVal(item.ID) === intVal(pricingId));
        if (!row) {
            notifyError("Product not found.");
            return $.Deferred().reject().promise();
        }
        if (button) {
            $(button).prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving');
        }
        return $.ajax({
            url: "/api/rms_order/save_item_availability",
            type: "POST",
            data: {
                PRICING_ID: intVal(pricingId),
                ITEM_ID: row.INV_ID || 0,
                STATUS: status,
                REASON: reason || ""
            },
            headers: rmsHeaders()
        }).always(() => {
            if (button) {
                $(button).prop("disabled", false).text(status === "UNAVAILABLE" ? "Mark Unavailable" : "Mark Available");
            }
        });
    };

    window.toggle_item_availability = (pricingId, status, button) => {
        const row = availabilityRows.find(item => intVal(item.ID) === intVal(pricingId));
        const saveStatus = (status || "AVAILABLE").toString().toUpperCase();
        const commit = (reason) => {
            save_availability(pricingId, saveStatus, reason, button).done(resp => {
                const json = parseApiResponse(resp);
                if (intVal(json.SUCCESS) > 0) {
                    notifySuccess("Availability updated.");
                    load_availability();
                } else {
                    notifyError(json.MESSAGE || json.MASSAGE || "Could not update availability.");
                }
            }).fail(() => notifyError("Could not update availability."));
        };
        if (saveStatus === "UNAVAILABLE") {
            const defaultReason = lastQuickReason || "Out of stock";
            if (typeof Swal !== "undefined") {
                Swal.fire({
                    title: "Mark unavailable",
                    input: "text",
                    inputLabel: row ? row.ITEM_NAME : "Product",
                    inputValue: defaultReason,
                    showCancelButton: true,
                    confirmButtonText: "Save"
                }).then(result => {
                    if (result.isConfirmed) {
                        commit(result.value || defaultReason);
                    }
                });
                return;
            }
            commit(defaultReason);
            return;
        }
        commit("");
    };

    const bulk_update = (status) => {
        const ids = Object.keys(selectedPricingIds).map(id => intVal(id)).filter(id => id > 0);
        if (ids.length === 0) {
            notifyError("Select at least one item.");
            return;
        }
        const saveStatus = status.toUpperCase();
        const run = (reason) => {
            $("#bulk_unavailable_btn,#bulk_available_btn").prop("disabled", true);
            const requests = ids.map(id => save_availability(id, saveStatus, saveStatus === "UNAVAILABLE" ? reason : ""));
            $.when.apply($, requests).always(() => {
                selectedPricingIds = {};
                $("#bulk_unavailable_btn,#bulk_available_btn").prop("disabled", false);
                notifySuccess("Bulk availability updated.");
                load_availability();
            });
        };
        if (saveStatus === "UNAVAILABLE") {
            if (typeof Swal !== "undefined") {
                Swal.fire({
                    title: "Mark selected unavailable",
                    input: "text",
                    inputLabel: ids.length + " items selected",
                    inputValue: lastQuickReason || "Out of stock",
                    showCancelButton: true,
                    confirmButtonText: "Save"
                }).then(result => {
                    if (result.isConfirmed) {
                        run(result.value || "Out of stock");
                    }
                });
                return;
            }
            run(lastQuickReason || "Out of stock");
            return;
        }
        run("");
    };

    $(document).ready(function () {
        load_availability();
        $("#availability_refresh_btn").on("click", load_availability);
        $("#availability_search").on("input", function () {
            availabilitySearch = normalizeSearch($(this).val());
            render_availability();
        });
        $("#availability_status_filter").on("change", function () {
            availabilityStatusFilter = ($(this).val() || "ALL").toString().toUpperCase();
            render_availability();
        });
        $("#availability_source_filter").on("change", function () {
            availabilitySourceFilter = ($(this).val() || "ALL").toString().toUpperCase();
            render_availability();
        });
        $("#availability_category_filter").on("change", function () {
            availabilityCategoryFilter = $(this).val() || "ALL";
            render_availability();
        });
        $("#availability_show_all").on("change", function () {
            availabilityShowAll = $(this).is(":checked");
            buildCategoryFilter();
            render_availability();
        });
        $(".rms-quick-reasons button").on("click", function () {
            lastQuickReason = $(this).data("reason") || "Out of stock";
            $(".rms-quick-reasons button").removeClass("btn-danger").addClass("btn-outline-danger");
            $(this).removeClass("btn-outline-danger").addClass("btn-danger");
        });
        $(document).on("change", ".availability-row-check", function () {
            const id = intVal($(this).data("id"));
            if ($(this).is(":checked")) {
                selectedPricingIds[id] = true;
            } else {
                delete selectedPricingIds[id];
            }
            $("#selected_count_badge").text(Object.keys(selectedPricingIds).length + " selected");
        });
        $("#availability_select_all").on("change", function () {
            if ($(this).is(":checked")) {
                filteredRows().forEach(row => selectedPricingIds[intVal(row.ID)] = true);
            } else {
                selectedPricingIds = {};
            }
            render_availability();
        });
        $("#select_visible_btn").on("click", function () {
            filteredRows().forEach(row => selectedPricingIds[intVal(row.ID)] = true);
            render_availability();
        });
        $("#clear_selection_btn").on("click", function () {
            selectedPricingIds = {};
            $("#availability_select_all").prop("checked", false);
            render_availability();
        });
        $("#bulk_unavailable_btn").on("click", () => bulk_update("UNAVAILABLE"));
        $("#bulk_available_btn").on("click", () => bulk_update("AVAILABLE"));
    });
</script>
