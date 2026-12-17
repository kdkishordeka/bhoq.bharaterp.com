<?php
require view_path . "/global/head.php";
$menus = isset($data["menus"]) && is_array($data["menus"]) ? $data["menus"] : array();
$selectedMenu = isset($data["selectedMenu"]) && is_array($data["selectedMenu"]) ? $data["selectedMenu"] : array();
$products = isset($data["products"]) && is_array($data["products"]) ? $data["products"] : array();
$sections = isset($data["sections"]) && is_array($data["sections"]) ? $data["sections"] : array();
$items = isset($data["items"]) && is_array($data["items"]) ? $data["items"] : array();
$selectedMenuId = intval(isset($selectedMenu["ID"]) ? $selectedMenu["ID"] : 0);
?>
<style>
    .rms-menus-page { background: #f5f7fb; min-height: 100vh; }
    .rms-menus-hero { background: linear-gradient(135deg, #111827, #334155); color: #fff; border-radius: 16px; padding: 22px 24px; box-shadow: 0 12px 30px rgba(15,23,42,.18); }
    .rms-menus-summary { color: #cbd5e1; }
    .rms-menus-hero .btn-outline-light { color: #fff !important; }
    .rms-menus-hero .btn-outline-light:is(:hover, :focus, :active) { background-color: rgba(255, 255, 255, .12); }
    .rms-menus-hero .btn.btn-warning { color: #111827 !important; }
    .rms-menus-hero .btn:focus-visible { outline: 2px solid #fff; outline-offset: 3px; }
    .rms-panel { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; box-shadow: 0 4px 14px rgba(15,23,42,.04); }
    .rms-panel .panel-head { padding: 16px 18px; border-bottom: 1px solid #eef2f7; }
    .rms-panel .panel-body { padding: 18px; }
    .rms-menu-row { cursor: pointer; border-left: 3px solid transparent; }
    .rms-menu-row:hover, .rms-menu-row.selected { background: #eff6ff; border-left-color: #2563eb; }
    .rms-menu-row td { padding: 13px 12px; vertical-align: middle; }
    .rms-code { font-family: SFMono-Regular, Menlo, Consolas, monospace; font-size: 11px; color: #64748b; }
    .rms-status { border-radius: 999px; padding: 4px 9px; font-size: 11px; font-weight: 700; }
    .rms-status.ACTIVE, .rms-status.PUBLISHED { background: #dcfce7; color: #166534; }
    .rms-status.DRAFT, .rms-status.PAUSED { background: #fef3c7; color: #92400e; }
    .rms-status.ARCHIVED { background: #e5e7eb; color: #4b5563; }
    .rms-table th { color: #64748b; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; }
    .rms-table td { vertical-align: middle; }
</style>

<div class="page-wrapper rms-menus-page">
    <div class="content p-3 p-md-4">
        <div class="rms-menus-hero d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <div class="text-uppercase small fw-bold text-warning mb-1">RMS Catalog</div>
                <h3 class="mb-1 text-white">Multiple Menu Management</h3>
                <div class="rms-menus-summary small">Keep inventory, stock and recipes shared while controlling menu presentation and price by outlet or channel.</div>
            </div>
            <div class="d-flex gap-2">
                <a href="/order/menu<?= $selectedMenuId > 0 ? "?menu_id=" . $selectedMenuId : "" ?>" class="btn btn-outline-light"><i class="ti ti-eye me-1"></i>View Menu</a>
                <?php if ($selectedMenuId > 0): ?><a href="/order/create?menu_id=<?= $selectedMenuId ?>" class="btn btn-outline-light"><i class="ti ti-device-desktop-analytics me-1"></i>Open POS</a><?php endif; ?>
                <button type="button" class="btn btn-warning fw-bold" id="new_menu_btn"><i class="ti ti-plus me-1"></i>New Menu</button>
            </div>
        </div>

        <div id="rms_menu_alert" class="alert d-none" role="alert"></div>
        <div class="row g-4">
            <div class="col-xl-4">
                <div class="rms-panel">
                    <div class="panel-head d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">Menus</h5>
                            <small class="text-muted">Select a menu to manage its catalog</small>
                        </div>
                        <span class="badge bg-light text-dark"><?= count($menus) ?></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <tbody id="rms_menus_tbody">
                            <?php foreach ($menus as $menu): ?>
                                <?php $menuId = intval($menu["ID"]); $menuStatus = strtoupper(trim($menu["STATUS"])); ?>
                                <tr class="rms-menu-row <?= $menuId === $selectedMenuId ? "selected" : "" ?>" data-menu-id="<?= $menuId ?>">
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($menu["NAME"], ENT_QUOTES, "UTF-8") ?></div>
                                        <div class="rms-code"><?= htmlspecialchars($menu["CODE"], ENT_QUOTES, "UTF-8") ?> · <?= intval($menu["ITEM_COUNT"]) ?> items</div>
                                    </td>
                                    <td class="text-end">
                                        <span class="rms-status <?= htmlspecialchars($menuStatus, ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars($menuStatus, ENT_QUOTES, "UTF-8") ?></span>
                                        <?php if (!empty($menu["IS_DEFAULT"])): ?><div class="small text-primary fw-semibold mt-1">Default</div><?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (count($menus) === 0): ?>
                                <tr><td class="text-muted text-center py-4">No menus configured.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-xl-8">
                <div class="rms-panel mb-4">
                    <div class="panel-head d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0" id="selected_menu_title"><?= $selectedMenuId > 0 ? htmlspecialchars($selectedMenu["NAME"], ENT_QUOTES, "UTF-8") : "Select a menu" ?></h5>
                            <small class="text-muted" id="selected_menu_subtitle"><?= $selectedMenuId > 0 ? htmlspecialchars($selectedMenu["CODE"], ENT_QUOTES, "UTF-8") : "Create a menu to begin" ?></small>
                        </div>
                        <?php if ($selectedMenuId > 0): ?>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary" id="edit_menu_btn"><i class="ti ti-edit me-1"></i>Edit</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="toggle_menu_btn"><i class="ti ti-player-pause me-1"></i>Pause</button>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="panel-body">
                        <form id="section_form" class="row g-2 align-items-end <?= $selectedMenuId > 0 ? "" : "d-none" ?>">
                            <input type="hidden" id="section_id" value="0">
                            <div class="col-md-5"><label for="section_name" class="form-label small fw-semibold">New section</label><input id="section_name" class="form-control" placeholder="Starters, Main Course..." required></div>
                            <div class="col-md-3"><label class="form-label small fw-semibold">Code</label><input id="section_code" class="form-control" placeholder="STARTERS"></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">Sort</label><input id="section_sort" type="number" class="form-control" value="0"></div>
                            <div class="col-md-2"><button class="btn btn-primary w-100" type="submit"><i class="ti ti-plus me-1"></i>Section</button></div>
                        </form>
                    </div>
                </div>

                <div class="rms-panel mb-4 <?= $selectedMenuId > 0 ? "" : "d-none" ?>" id="assign_panel">
                    <div class="panel-head"><h5 class="mb-0">Assign inventory item</h5><small class="text-muted">A product can be presented differently in each menu.</small></div>
                    <div class="panel-body">
                        <form id="item_form" class="row g-3">
                            <input type="hidden" id="menu_item_id" value="0">
                            <div class="col-md-6"><label class="form-label small fw-semibold">Inventory product</label>
                                <select id="product_id" class="form-select" required><option value="">Select product</option>
                                    <?php foreach ($products as $product): ?><option value="<?= intval($product["ID"]) ?>"><?= htmlspecialchars($product["ITEM_NAME"] . (empty($product["ITEM_CODE"]) ? "" : " · " . $product["ITEM_CODE"]), ENT_QUOTES, "UTF-8") ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <div class="d-flex justify-content-between align-items-baseline gap-2">
                                    <label for="item_section_id" class="form-label small fw-semibold">Section</label>
                                    <button type="button" class="btn btn-link btn-sm p-0" id="add_section_btn">Add section</button>
                                </div>
                                <select id="item_section_id" class="form-select">
                                    <option value="0">Unsectioned</option>
                                    <?php foreach ($sections as $section): ?>
                                        <option value="<?= intval($section["ID"]) ?>" data-sort-order="<?= intval($section["SORT_ORDER"]) ?>"><?= htmlspecialchars($section["NAME"], ENT_QUOTES, "UTF-8") ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3"><label class="form-label small fw-semibold">Price mode</label><select id="price_mode" class="form-select"><option value="INHERIT">Inherit product price</option><option value="FIXED">Fixed menu price</option></select></div>
                            <div class="col-md-4"><label class="form-label small fw-semibold">Display name</label><input id="display_name" class="form-control" placeholder="Optional menu name"></div>
                            <div class="col-md-3"><label class="form-label small fw-semibold">Fixed price (₹)</label><input id="price_override" type="number" min="0" step="0.01" class="form-control" placeholder="0.00"></div>
                            <div class="col-md-3"><label class="form-label small fw-semibold">Kitchen station</label><input id="kitchen_station" class="form-control" placeholder="GRILL / BAR"></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">Sort</label><input id="item_sort" type="number" class="form-control" value="0"></div>
                            <div class="col-12 d-flex justify-content-end gap-2"><button type="button" class="btn btn-light" id="reset_item_btn">Clear</button><button type="submit" class="btn btn-primary"><i class="ti ti-link me-1"></i>Save assignment</button></div>
                        </form>
                    </div>
                </div>

                <div class="rms-panel <?= $selectedMenuId > 0 ? "" : "d-none" ?>" id="items_panel">
                    <div class="panel-head d-flex justify-content-between align-items-center"><div><h5 class="mb-0">Menu items</h5><small class="text-muted">Active inventory mappings for this menu</small></div><span class="badge bg-primary-subtle text-primary" id="item_count_badge"><?= count($items) ?></span></div>
                    <div class="table-responsive">
                        <table class="table rms-table mb-0">
                            <thead><tr><th>Item</th><th>Section</th><th>Price</th><th>Station</th><th>Status</th><th></th></tr></thead>
                            <tbody id="rms_items_tbody">
                            <?php foreach ($items as $item): ?>
                                <tr data-item-id="<?= intval($item["RMS_MENU_ITEM_ID"]) ?>">
                                    <td><div class="fw-semibold"><?= htmlspecialchars($item["RMS_MENU_ITEM_NAME"], ENT_QUOTES, "UTF-8") ?></div><small class="text-muted"><?= htmlspecialchars($item["ITEM_CODE"], ENT_QUOTES, "UTF-8") ?></small></td>
                                    <td><?= htmlspecialchars(isset($item["RMS_MENU_SECTION_NAME"]) ? $item["RMS_MENU_SECTION_NAME"] : "", ENT_QUOTES, "UTF-8") ?: "<span class=\"text-muted\">—</span>" ?></td>
                                    <td><?= strtoupper($item["RMS_MENU_PRICE_MODE"]) === "FIXED" ? "₹" . number_format(floatval($item["RMS_MENU_PRICE_OVERRIDE"]), 2) : "Inherited" ?></td>
                                    <td><?= htmlspecialchars(isset($item["RMS_MENU_KITCHEN_STATION"]) ? $item["RMS_MENU_KITCHEN_STATION"] : "", ENT_QUOTES, "UTF-8") ?></td>
                                    <td><span class="badge bg-success-subtle text-success">ACTIVE</span></td>
                                    <td class="text-end"><button type="button" class="btn btn-sm btn-light border edit-item-btn" data-item="<?= htmlspecialchars(json_encode($item), ENT_QUOTES, "UTF-8") ?>"><i class="ti ti-edit text-primary"></i></button><button type="button" class="btn btn-sm btn-light border remove-item-btn ms-1" data-id="<?= intval($item["RMS_MENU_ITEM_ID"]) ?>"><i class="ti ti-trash text-danger"></i></button></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (count($items) === 0): ?><tr><td colspan="6" class="text-center text-muted py-4">No items assigned to this menu.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="menu_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="menu_modal_title">New menu</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form id="menu_form"><div class="modal-body">
            <input type="hidden" id="menu_id" value="0">
            <div class="mb-3"><label class="form-label">Menu name</label><input id="menu_name" class="form-control" required placeholder="Dinner Menu"></div>
            <div class="mb-3"><label class="form-label">Code</label><input id="menu_code" class="form-control" required placeholder="DINNER"></div>
            <div class="mb-3"><label class="form-label">Description</label><textarea id="menu_description" class="form-control" rows="2"></textarea></div>
            <div class="row g-3"><div class="col-6"><label class="form-label">Status</label><select id="menu_status" class="form-select"><option>DRAFT</option><option>ACTIVE</option><option>PUBLISHED</option><option>PAUSED</option><option>ARCHIVED</option></select></div><div class="col-6"><label class="form-label">Priority</label><input id="menu_priority" type="number" class="form-control" value="0"></div></div>
            <div class="form-check mt-3"><input id="menu_default" class="form-check-input" type="checkbox"><label class="form-check-label" for="menu_default">Use as default menu</label></div>
        </div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save menu</button></div></form>
    </div></div>
</div>

<?php require view_path . "/global/company_footer.php"; ?>
<?php require view_path . "/global/footer.php"; ?>
<script>
    const rmsMenuState = {
        selected: <?= json_encode($selectedMenu) ?>,
        menus: <?= json_encode($menus) ?>,
        items: <?= json_encode($items) ?>
    };
    const rmsMenuHeaders = () => ({
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': '<?= Session::getCompanyId() ?>',
        'uid': '<?= Session::getAppUserId() ?>',
        'channel': 'WEB',
        'request-on': Date.now()
    });
    const showMenuAlert = (message, type = "success") => {
        $("#rms_menu_alert").removeClass("d-none alert-success alert-danger alert-warning").addClass("alert-" + type).text(message);
        setTimeout(() => $("#rms_menu_alert").addClass("d-none"), 4200);
    };
    const parseMenuResponse = (response) => {
        if (typeof response === "string") { try { response = JSON.parse(response); } catch (e) {} }
        return response || {};
    };
    const menuRequest = (url, payload, callback) => $.ajax({
        url: url, type: "POST", data: JSON.stringify(payload || {}), contentType: "application/json",
        headers: rmsMenuHeaders(), dataType: "json"
    }).done((response) => {
        response = parseMenuResponse(response);
        if (parseInt(response.SUCCESS, 10) > 0) { callback(response); } else { showMenuAlert(response.MESSAGE || response.MASSAGE || "Request failed", "danger"); }
    }).fail((request) => {
        const response = request.responseJSON || {};
        const message = response.MESSAGE === "MENU_MANAGEMENT_DISABLED"
                ? "Multiple menus are disabled in Restaurant Settings."
                : (response.MESSAGE || "Unable to reach menu service");
        showMenuAlert(message, "danger");
    });
    const redirectToMenu = (id) => { window.location.href = "/order/menus?menu_id=" + encodeURIComponent(id || 0); };

    const selectSavedMenuSection = (section) => {
        const select = document.getElementById("item_section_id");
        const id = String(section.ID);
        const sortOrder = Number(section.SORT_ORDER);
        const options = Array.from(select.querySelectorAll("option[data-sort-order]"));
        const existing = options.find((option) => option.value === id);
        const next = options.find((option) => {
            if (option === existing) return false;
            const sortDifference = Number(option.dataset.sortOrder) - sortOrder;
            const nameDifference = option.text.localeCompare(section.NAME);
            return (sortDifference || nameDifference || Number(option.value) - Number(id)) > 0;
        });
        const saved = existing || new Option();
        saved.value = id;
        saved.text = section.NAME;
        saved.dataset.sortOrder = sortOrder;
        select.insertBefore(saved, next || null);
        select.value = id;
    };

    $(function () {
        $("#rms_menus_tbody").on("click", ".rms-menu-row", function () { redirectToMenu($(this).data("menu-id")); });
        $("#new_menu_btn").on("click", function () {
            $("#menu_form")[0].reset(); $("#menu_id").val(0); $("#menu_status").val("DRAFT"); $("#menu_modal_title").text("New menu"); $("#menu_modal").modal("show");
        });
        $("#edit_menu_btn").on("click", function () {
            const menu = rmsMenuState.selected || {}; $("#menu_id").val(menu.ID || 0); $("#menu_name").val(menu.NAME || ""); $("#menu_code").val(menu.CODE || "");
            $("#menu_description").val(menu.DESCRIPTION || ""); $("#menu_status").val(menu.STATUS || "DRAFT"); $("#menu_priority").val(menu.PRIORITY || 0); $("#menu_default").prop("checked", parseInt(menu.IS_DEFAULT, 10) === 1); $("#menu_modal_title").text("Edit menu"); $("#menu_modal").modal("show");
        });
        $("#menu_form").on("submit", function (event) {
            event.preventDefault();
            menuRequest("/api/rms_menu/save", {ID: parseInt($("#menu_id").val(), 10) || 0, NAME: $("#menu_name").val(), CODE: $("#menu_code").val(), DESCRIPTION: $("#menu_description").val(), STATUS: $("#menu_status").val(), PRIORITY: parseInt($("#menu_priority").val(), 10) || 0, IS_DEFAULT: $("#menu_default").is(":checked") ? 1 : 0}, function (response) { showMenuAlert("Menu saved."); redirectToMenu(response.RS.MENU.ID); });
        });
        $("#toggle_menu_btn").on("click", function () {
            const current = String((rmsMenuState.selected || {}).STATUS || "ACTIVE").toUpperCase(); const next = current === "PAUSED" ? "ACTIVE" : "PAUSED";
            menuRequest("/api/rms_menu/set_status", {MENU_ID: <?= $selectedMenuId ?>, STATUS: next}, function () { showMenuAlert("Menu status updated."); window.location.reload(); });
        });
        $("#add_section_btn").on("click", function () {
            document.getElementById("section_name").focus();
        });
        $("#section_form").on("submit", function (event) {
            event.preventDefault();
            const form = this;
            const submit = $(form).find('button[type="submit"]');
            if (submit.prop("disabled")) return;
            submit.prop("disabled", true);
            menuRequest("/api/rms_menu/save_section", {
                ID: parseInt($("#section_id").val(), 10) || 0,
                MENU_ID: <?= $selectedMenuId ?>,
                NAME: $("#section_name").val(),
                CODE: $("#section_code").val(),
                SORT_ORDER: parseInt($("#section_sort").val(), 10) || 0
            }, function (response) {
                const section = response.RS && response.RS.SECTION;
                if (!section || Number(section.MENU_ID) !== <?= $selectedMenuId ?> || Number(section.ID) <= 0) {
                    showMenuAlert("Unable to load the saved section.", "danger");
                    return;
                }
                selectSavedMenuSection(section);
                form.reset();
                showMenuAlert("Section saved and selected.");
            }).always(() => submit.prop("disabled", false));
        });
        $("#item_form").on("submit", function (event) {
            event.preventDefault();
            const priceMode = $("#price_mode").val(); const price = parseFloat($("#price_override").val()) || 0;
            if (priceMode === "FIXED" && price <= 0) { showMenuAlert("Enter a fixed menu price.", "warning"); return; }
            menuRequest("/api/rms_menu/save_item", {ID: parseInt($("#menu_item_id").val(), 10) || 0, MENU_ID: <?= $selectedMenuId ?>, PRICING_ID: parseInt($("#product_id").val(), 10) || 0, SECTION_ID: parseInt($("#item_section_id").val(), 10) || 0, DISPLAY_NAME: $("#display_name").val(), PRICE_MODE: priceMode, PRICE_OVERRIDE: price, KITCHEN_STATION: $("#kitchen_station").val(), SORT_ORDER: parseInt($("#item_sort").val(), 10) || 0}, function () { showMenuAlert("Menu item saved."); window.location.reload(); });
        });
        $("#reset_item_btn").on("click", function () { $("#item_form")[0].reset(); $("#menu_item_id").val(0); $("#price_mode").val("INHERIT"); });
        $("#rms_items_tbody").on("click", ".remove-item-btn", function () {
            if (!window.confirm("Remove this item from the menu?")) return;
            menuRequest("/api/rms_menu/remove_item", {ID: parseInt($(this).data("id"), 10) || 0}, function () { showMenuAlert("Item removed."); window.location.reload(); });
        });
        $("#rms_items_tbody").on("click", ".edit-item-btn", function () {
            const item = JSON.parse($(this).attr("data-item") || "{}"); $("#menu_item_id").val(item.RMS_MENU_ITEM_ID || item.ID || 0); $("#product_id").val(item.PRICING_ID || ""); $("#item_section_id").val(item.RMS_MENU_SECTION_ID || item.SECTION_ID || 0); $("#display_name").val(item.RMS_MENU_ITEM_NAME || item.DISPLAY_NAME || ""); $("#price_mode").val(item.RMS_MENU_PRICE_MODE || item.PRICE_MODE || "INHERIT"); $("#price_override").val(item.RMS_MENU_PRICE_OVERRIDE || item.PRICE_OVERRIDE || 0); $("#kitchen_station").val(item.RMS_MENU_KITCHEN_STATION || item.KITCHEN_STATION || ""); $("#item_sort").val(item.RMS_MENU_SORT_ORDER || item.SORT_ORDER || 0); window.scrollTo({top: document.getElementById("assign_panel").offsetTop - 20, behavior: "smooth"});
        });
    });
</script>
