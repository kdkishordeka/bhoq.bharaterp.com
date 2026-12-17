<?php
require view_path . "/global/head.php";
$products = isset($data["products"]) && is_array($data["products"]) ? $data["products"] : array();
$categories = isset($data["categories"]) && is_array($data["categories"]) ? $data["categories"] : array();
$menus = isset($data["menus"]) && is_array($data["menus"]) ? $data["menus"] : array();
$selectedMenu = isset($data["selectedMenu"]) && is_array($data["selectedMenu"]) ? $data["selectedMenu"] : array();
$selectedMenuId = intval(isset($selectedMenu["ID"]) ? $selectedMenu["ID"] : 0);
$showAllMenuItems = !empty($data["showAllMenuItems"]);
?>
<style>
    .rms-menu-shell {
        background: #f4f6fb;
        min-height: 100vh;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .rms-menu-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
        border-radius: 14px;
        color: #fff;
        padding: 20px 24px;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.25);
        margin-bottom: 20px;
        position: relative;
        overflow: hidden;
    }
    .rms-menu-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -10%;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(245, 158, 11, 0.15) 0%, transparent 70%);
        pointer-events: none;
    }
    .rms-hero-title h4 {
        font-size: 22px;
        font-weight: 800;
        letter-spacing: -0.5px;
    }
    .rms-hero-title p {
        color: rgba(255, 255, 255, 0.7);
        font-size: 13px;
        margin-bottom: 0;
    }
    .rms-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 18px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .rms-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(0,0,0,0.06);
    }
    .rms-stat-card .stat-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .rms-stat-card .stat-value {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
        margin-top: 4px;
    }
    .diet-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }
    .diet-badge.veg {
        background: #f0fdf4;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }
    .diet-badge.non-veg {
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
    .diet-badge.unknown {
        background: #f8fafc;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }
    .menu-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        margin-bottom: 24px;
        overflow: hidden;
    }
    .menu-card-header {
        padding: 14px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        white-space: nowrap;
    }
    .menu-card-header::-webkit-scrollbar {
        height: 3px;
    }
    .menu-card-header::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }
    .menu-table-container {
        width: 100%;
    }
    .menu-table {
        width: 100% !important;
        margin-bottom: 0;
    }
    .menu-table th {
        background: #f8fafc;
        color: #475569;
        font-weight: 700;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        padding: 14px 20px;
        border-bottom: 2px solid #e2e8f0;
    }
    .menu-table td {
        padding: 14px 20px;
        border-bottom: 1px solid #f1f5f9;
        color: #334155;
        font-size: 14px;
        vertical-align: middle;
    }
    .menu-table tbody tr {
        transition: background-color 0.15s ease;
    }
    .menu-table tbody tr:hover {
        background: #f8fafc;
    }
    .item-name-cell {
        font-weight: 600;
        color: #0f172a;
    }
    .item-cat-cell {
        color: #64748b;
        font-size: 13px;
    }
    .item-price-cell {
        font-weight: 700;
        font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 15px;
        color: #0f172a;
    }
    .search-box {
        position: relative;
        width: 220px;
    }
    .search-box i.ti-search {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 15px;
    }
    .search-box input {
        padding-left: 36px;
        padding-right: 30px;
        border-radius: 20px;
        border: 1px solid #cbd5e1;
        background-color: #f8fafc;
        font-size: 13px;
        transition: all 0.2s ease;
    }
    .search-box input:focus {
        background-color: #ffffff;
        box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
        border-color: #3b82f6;
    }
    .search-box .clear-search-btn {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        cursor: pointer;
        display: none;
        font-size: 14px;
        transition: color 0.15s ease;
    }
    .search-box .clear-search-btn:hover {
        color: #0f172a;
    }
    .filter-select {
        border-radius: 20px;
        border: 1px solid #cbd5e1;
        padding-left: 14px;
        font-size: 13px;
        font-weight: 500;
        color: #334155;
        background-color: #f8fafc;
        transition: all 0.2s ease;
    }
    .filter-select:focus {
        background-color: #ffffff;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
    }
    .status-badge.active { background: #dcfce7; color: #166534; }
    .status-badge.inactive { background: #fee2e2; color: #991b1b; }
    .diet-filter-btn {
        padding: 5px 14px;
        font-size: 12px;
        font-weight: 700;
        transition: all 0.2s ease;
    }
    .diet-filter-btn[data-diet="ALL"].active {
        background-color: #f1f5f9 !important;
        border-color: #0f172a !important;
        color: #0f172a !important;
    }
    .diet-filter-btn[data-diet="VEG"].active {
        background-color: #f0fdf4 !important;
        border-color: #15803d !important;
        color: #166534 !important;
    }
    .diet-filter-btn[data-diet="NON-VEG"].active {
        background-color: #fef2f2 !important;
        border-color: #b91c1c !important;
        color: #991b1b !important;
    }
    .btn-add-dish {
        background: transparent;
        color: #dbeafe;
        border: 1px solid #93c5fd;
        border-radius: 6px;
        padding: 6px 18px;
        font-weight: 700;
        font-size: 13px;
        letter-spacing: 0.3px;
        transition: background-color .2s ease, border-color .2s ease, color .2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-add-dish:hover, .btn-add-dish:focus-visible, .btn-add-dish:active {
        background-color: rgba(147, 197, 253, 0.16);
        border-color: #bfdbfe;
        color: #ffffff;
    }
    .btn-add-dish i {
        font-size: 15px;
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .btn-add-dish:hover i {
        transform: rotate(90deg);
    }
</style>

<div class="page-wrapper rms-menu-shell">
    <div class="content p-3 p-md-4">
        <!-- Hero Header -->
        <div class="rms-menu-hero d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-warning text-dark rounded-3 p-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px;">
                    <i class="ti ti-tools-kitchen-2 fs-22"></i>
                </div>
                <div class="rms-hero-title">
                    <h4 class="mb-1 text-white">Restaurant Menu Master</h4>
                    <p><?= htmlspecialchars($showAllMenuItems ? "All active inventory items" : $selectedMenu["NAME"], ENT_QUOTES, "UTF-8") ?></p>
                </div>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <?php if (!empty($data["multipleMenusEnabled"]) && !empty($data["menuCatalogAvailable"])): ?>
                    <select id="rms_menu_selector" class="form-select form-select-sm bg-white text-dark fw-semibold" style="min-width: 180px;" aria-label="Select menu">
                        <option value="all" <?= $showAllMenuItems ? "selected" : "" ?>>All Menu Items</option>
                        <?php foreach ($menus as $menu): ?>
                            <option value="<?= intval($menu["ID"]) ?>" <?= $selectedMenuId === intval($menu["ID"]) ? "selected" : "" ?>>
                                <?= htmlspecialchars($menu["NAME"] . " (" . $menu["CODE"] . ")", ENT_QUOTES, "UTF-8") ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <?php if ($menus): ?>
                    <a href="/order/create<?= $selectedMenuId > 0 ? "?menu_id=" . $selectedMenuId : "" ?>" class="btn btn-sm btn-warning text-dark fw-bold" title="<?= $showAllMenuItems ? "Open POS with the default menu" : "Open POS for this menu" ?>"><i class="ti ti-device-desktop-analytics me-1"></i>Open POS</a>
                <?php endif; ?>
                <?php if (!empty($data["canManageMenus"])): ?>
                    <a href="/order/menus<?= $selectedMenuId > 0 ? "?menu_id=" . $selectedMenuId : "" ?>" class="btn btn-sm btn-outline-light text-white" title="Manage multiple menus"><i class="ti ti-layers me-1"></i>Manage Menus</a>
                <?php endif; ?>
                <a href="/order/control" class="btn btn-sm btn-outline-light text-white" title="Control Center"><i class="ti ti-layout-grid me-1"></i>Control Center</a>
                <a href="/order/dashboard" class="btn btn-sm btn-outline-light text-white" title="Dashboard"><i class="ti ti-layout-dashboard me-1"></i>Dashboard</a>
                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold shadow-sm" id="magic_menu_btn"><i class="ti ti-wand me-1"></i>Magic Import</button>
                <button type="button" class="btn btn-sm btn-outline-light text-white fw-bold shadow-sm" id="add_category_btn"><i class="ti ti-folder-plus me-1"></i>Add Category</button>
                <button type="button" class="btn btn-sm btn-add-dish" id="add_dish_btn"><i class="ti ti-plus"></i>Add Dish</button>
            </div>
        </div>

        <?php if (!empty($data["multipleMenusEnabled"]) && empty($data["menuCatalogAvailable"])): ?>
            <div class="alert alert-warning" role="status">The multiple-menu catalog is unavailable. All active inventory items are shown.</div>
        <?php endif; ?>
        <?php if (isset($data["availabilityDetailsAvailable"]) && !$data["availabilityDetailsAvailable"]): ?>
            <div class="alert alert-warning" role="status">Stock availability details could not be loaded.</div>
        <?php endif; ?>

        <!-- Summary Metric Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="rms-stat-card border-primary-subtle">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="stat-label">Total Dishes</span>
                        <i class="ti ti-tools-kitchen text-primary fs-18"></i>
                    </div>
                    <div class="stat-value text-primary" id="stat_total_items">0</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="rms-stat-card border-info-subtle">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="stat-label">Categories</span>
                        <i class="ti ti-category text-info fs-18"></i>
                    </div>
                    <div class="stat-value text-info" id="stat_total_categories">0</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="rms-stat-card border-success-subtle">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="stat-label">Veg Items</span>
                        <i class="ti ti-leaf text-success fs-18"></i>
                    </div>
                    <div class="stat-value text-success" id="stat_veg_count">0</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="rms-stat-card border-danger-subtle">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="stat-label">Non-Veg Items</span>
                        <i class="ti ti-meat text-danger fs-18"></i>
                    </div>
                    <div class="stat-value text-danger" id="stat_nonveg_count">0</div>
                </div>
            </div>
        </div>

        <div class="menu-card">
            <div class="menu-card-header d-flex align-items-center justify-content-between flex-nowrap gap-3 overflow-x-auto">
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <h5 class="mb-0 fw-bold text-dark me-2 text-nowrap"><?= $showAllMenuItems ? "All Menu Items" : "Menu Items" ?></h5>
                    <div class="btn-group btn-group-sm" id="diet_filter_group" role="group" aria-label="Dietary Filters">
                        <button type="button" class="btn btn-outline-secondary active diet-filter-btn text-nowrap" data-diet="ALL" aria-pressed="true">All</button>
                        <button type="button" class="btn btn-outline-success diet-filter-btn text-nowrap" data-diet="VEG" aria-pressed="false"><i class="ti ti-leaf me-1"></i>Veg</button>
                        <button type="button" class="btn btn-outline-danger diet-filter-btn text-nowrap" data-diet="NON-VEG" aria-pressed="false"><i class="ti ti-meat me-1"></i>Non-Veg</button>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-nowrap flex-shrink-0 ms-auto">
                    <select id="cat_filter" class="form-select form-select-sm filter-select text-nowrap" style="width: 160px; min-width: 140px;">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat["NAME"]) ?>"><?= htmlspecialchars($cat["NAME"]) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="search-box" style="width: 200px; min-width: 150px;">
                        <i class="ti ti-search"></i>
                        <input type="text" id="menu_search" class="form-control form-control-sm" placeholder="Search dishes...">
                        <i class="ti ti-x clear-search-btn" id="menu_search_clear" title="Clear search"></i>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3 text-nowrap" id="refresh_menu_btn" title="Refresh Menu"><i class="ti ti-refresh me-1"></i>Refresh</button>
                </div>
            </div>
            <div class="menu-table-container table-responsive w-100">
                <table class="table menu-table w-100 mb-0" id="menu_table">
                    <thead>
                        <tr>
                            <th>Dish Name</th>
                            <th>Category</th>
                            <th>Dietary</th>
                            <th class="text-end">Price (₹)</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Rendered via JS -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="magic_menu_modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title text-white"><i class="ti ti-wand text-warning me-2"></i>Magic Menu Import</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted">Upload a printed menu (PDF, JPG, PNG) and our AI will automatically extract categories, dishes, prices, portion sizes, and dietary flags.</p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Menu File</label>
                        <input type="file" class="form-control" id="magic_menu_file" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    </div>
                    <div id="magic_menu_status" class="mt-4" style="display:none;">
                        <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3">
                            <div class="spinner-border text-warning" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <div id="magic_menu_status_text" class="fw-bold text-dark">Uploading file...</div>
                        </div>
                    </div>
                    <div id="magic_menu_results" class="mt-4" style="display:none;">
                        <h6 class="fw-bold">Extraction Results</h6>
                        <div class="alert alert-info">
                            <span id="magic_menu_summary"></span>
                        </div>
                        <div class="table-responsive" style="max-height: 300px;">
                            <table class="table table-sm table-bordered">
                                <thead class="table-light">
                                    <tr><th>Category</th><th>Item</th><th>Variations/Prices</th><th>Dietary</th></tr>
                                </thead>
                                <tbody id="magic_menu_results_tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-warning fw-bold text-dark" id="magic_menu_start_btn"><i class="ti ti-wand me-1"></i>Start Extraction</button>
                    <button type="button" class="btn btn-primary fw-bold" id="magic_menu_save_btn" style="display:none;"><i class="ti ti-check me-1"></i>Save Items to ERP</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Create & Update Category Offcanvas Sidebar -->
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_category_offcanvas" tabindex="-1">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h4 class="mb-1 text-white"><i class="ti ti-folder-plus text-warning me-2"></i>Add Category</h4>
                <p class="text-light fs-12 mb-0">Create new category for dishes and menu management.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <form id="category_form">
            <div class="themecard-body offcanvas-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="NAME" id="NAME" placeholder="e.g. TANDOORI SNACKS" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Category Code</label>
                    <input type="text" class="form-control" name="CODE" id="CODE" placeholder="e.g. CAT-01">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Supply Type <span class="text-danger">*</span></label>
                    <select class="form-select" name="SUPPLY_TYPE" id="SUPPLY_TYPE">
                        <option value="GOODS" selected>GOODS</option>
                        <option value="SERVICES">SERVICES</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Maintain Stock <span class="text-danger">*</span></label>
                    <select class="form-select" name="MAINTAIN_STOCK" id="MAINTAIN_STOCK">
                        <option value="YES" selected>Yes</option>
                        <option value="NO">No</option>
                    </select>
                </div>
            </div>
            <input type="hidden" name="ID" id="ID" value="0"/>
            <input type="hidden" name="TYPE" id="TYPE" value="CATEGORY"/>
            <div class="p-3 pt-0 border-top bg-light">
                <div class="row gx-2 mt-3">
                    <div class="col-6">
                        <button type="button" data-bs-dismiss="offcanvas" class="btn btn-light w-100">
                            <i class="ti ti-x me-1"></i>Cancel
                        </button>
                    </div>
                    <div class="col-6">
                        <button type="button" id="submit_category_btn" class="btn btn-primary fw-bold w-100">
                            <i class="ti ti-check me-1"></i>Save Category
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Create / Edit Dish Offcanvas Sidebar -->
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_dish_offcanvas" tabindex="-1">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h4 class="mb-1 text-white" id="dish_offcanvas_title"><i class="ti ti-tools-kitchen-2 text-warning me-2"></i>Add New Dish</h4>
                <p class="text-light fs-12 mb-0" id="dish_offcanvas_subtitle">Create new dish to add to menu master</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <form id="create_dish_form">
            <div class="themecard-body offcanvas-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Dish Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="ITEM_NAME" id="dish_item_name" placeholder="e.g. Afgani Chicken Tikka" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                    <select class="form-select" name="CATEGORY_NAME" id="dish_category_name">
                        <option value="UNCATEGORISED">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat["NAME"]) ?>"><?= htmlspecialchars($cat["NAME"]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Dietary Type <span class="text-danger">*</span></label>
                    <select class="form-select" name="DESCRIPTION" id="dish_description">
                        <option value="Veg" selected>Veg (Vegetarian)</option>
                        <option value="Non-Veg">Non-Veg (Non-Vegetarian)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Tax Class <span class="text-danger">*</span></label>
                    <select class="form-select" name="TAX_CLASS" id="dish_tax_class">
                        <option value="1">EXEMPTED (0%)</option>
                    </select>
                </div>
                <div class="row gx-2">
                    <div class="col-6 mb-3">
                        <label class="form-label fw-semibold">Price Incl. Tax (₹) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text fw-bold">₹</span>
                            <input type="number" step="0.01" min="0" class="form-control" name="PRICE_WITH_TAX" id="dish_price" placeholder="0.00" required>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label fw-semibold">Price Excl. Tax (₹) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text fw-bold">₹</span>
                            <input type="number" step="0.01" min="0" class="form-control" name="PRICE_WITHOUT_TAX" id="dish_price_without_tax" placeholder="0.00" required>
                        </div>
                    </div>
                </div>

                <!-- Hidden Fields for quick_create_product / quick_update_product -->
                <input type="hidden" name="ID" id="dish_id" value="0"/>
                <input type="hidden" name="INV_ID" id="dish_inv_id" value="0"/>
                <input type="hidden" name="GODOWN_ID" value="1"/>
                <input type="hidden" name="ITEM_CODE" value=""/>
                <input type="hidden" name="SHORT_CODE" value=""/>
                <input type="hidden" name="GROUP_ID" value="1"/>
                <input type="hidden" name="GROUP_NAME" value="PRIMARY"/>
                <input type="hidden" name="CATEGORY_ID" value="2"/>
                <input type="hidden" name="BRAND_ID" value="1"/>
                <input type="hidden" name="BRAND_NAME" value="NONBRAND"/>
                <input type="hidden" name="HSN_CODE" value=""/>
                <input type="hidden" name="UNIT" value="PCS"/>
                <input type="hidden" name="ALT_UNIT" value="PCS"/>
                <input type="hidden" name="UNIT_CONVERSION" value="1"/>
                <input type="hidden" name="TAX_TYPE" id="dish_tax_type" value="INCLUSIVE"/>
                <input type="hidden" name="TAX_CAL_TYPE" id="dish_tax_cal_type" value="I"/>
                <input type="hidden" name="TAX_PERCENTAGE" id="dish_tax_percentage" value="0"/>
                <input type="hidden" name="GST_PERCENTAGE" id="dish_gst_percentage" value="0"/>
                <input type="hidden" name="VAT_PERCENTAGE" id="dish_vat_percentage" value="0"/>
                <input type="hidden" name="CESS_PERCENTAGE" id="dish_cess_percentage" value="0"/>
                <input type="hidden" name="IS_GST_RCM" id="dish_is_gst_rcm" value="N"/>
                <input type="hidden" name="PRICE_WITH_TAX_SU" id="dish_price_su" value="0"/>
                <input type="hidden" name="PRICE_WITHOUT_TAX_SU" id="dish_price_without_tax_su" value="0"/>
                <input type="hidden" name="MRP_SU" id="dish_mrp_su" value="0"/>
                <input type="hidden" name="COST_WITH_TAX" value="0"/>
                <input type="hidden" name="COST_WITH_TAX_SU" value="0"/>
                <input type="hidden" name="MIN_MARGIN_P" value="0"/>
            </div>
            <div class="p-3 pt-0 border-top bg-light">
                <div class="row gx-2 mt-3">
                    <div class="col-6">
                        <button type="button" data-bs-dismiss="offcanvas" class="btn btn-light w-100">
                            <i class="ti ti-x me-1"></i>Cancel
                        </button>
                    </div>
                    <div class="col-6">
                        <button type="button" id="submit_dish_btn" class="btn btn-primary fw-bold w-100">
                            <i class="ti ti-check me-1"></i><span id="dish_submit_btn_text">Save Dish</span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>
<!-- Raw data injection & AJAX loader -->
<script>
    let masterData = <?= json_encode($products) ?>;
    const selectedRmsMenu = <?= json_encode($showAllMenuItems ? "all" : $selectedMenuId) ?>;
    const dishMenuOptions = {RMS_ADD_DISH: 1, RMS_MENU_ID: <?= $selectedMenuId ?>};
</script>

<script>
    $(document).ready(function () {
        const escapeHtml = (str) => {
            return $('<div>').text(str || '').html();
        };

        const rmsHeaders = () => ({
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            });

        const updateCategoryOptions = (categories) => {
            const filter = document.getElementById("cat_filter");
            const dish = document.getElementById("dish_category_name");
            const currentCat = filter.value;
            const currentDishCat = dish.value;
            filter.replaceChildren(new Option("All Categories", ""));
            dish.replaceChildren(new Option("Select Category", "UNCATEGORISED"));
            (categories || []).forEach(cat => {
                if (cat.NAME) {
                    filter.add(new Option(cat.NAME, cat.NAME, false, cat.NAME === currentCat));
                    dish.add(new Option(cat.NAME, cat.NAME, false, cat.NAME === currentDishCat));
                }
            });
        };

        let currentDietFilter = "ALL";

        const updateMetrics = () => {
            let totalItems = 0;
            let categoriesSet = new Set();
            let vegCount = 0;
            let nonVegCount = 0;

            (masterData || []).forEach(item => {
                totalItems++;
                if (item.CATEGORY_NAME) {
                    categoriesSet.add(item.CATEGORY_NAME.trim());
                }
                const name = (item.ITEM_NAME || "").toLowerCase();
                const desc = (item.DESCRIPTION || "").toLowerCase();
                const cat = (item.CATEGORY_NAME || "").toUpperCase();

                let isNonVeg = desc.includes("non-veg") || desc.includes("non veg") ||
                        name.includes("chicken") || name.includes("mutton") ||
                        name.includes("fish") || name.includes("egg") ||
                        cat.includes("NON VEG") || cat.includes("CHICKEN");

                if (isNonVeg) {
                    nonVegCount++;
                } else {
                    vegCount++;
                }
            });

            $("#stat_total_items").text(totalItems);
            $("#stat_total_categories").text(categoriesSet.size);
            $("#stat_veg_count").text(vegCount);
            $("#stat_nonveg_count").text(nonVegCount);
        };

        const renderTable = () => {
            updateMetrics();

            const search = ($("#menu_search").val() || "").toLowerCase();
            const catFilter = $("#cat_filter").val();

            let rows = "";
            let count = 0;

            (masterData || []).forEach(item => {
                const name = (item.ITEM_NAME || "").toLowerCase();
                const cat = (item.CATEGORY_NAME || "").toLowerCase();
                const desc = (item.DESCRIPTION || "").toLowerCase();

                // Determine dietary
                let dietClass = "veg";
                let dietText = "VEG";
                let dietIcon = "ti-leaf";
                let dietType = "VEG";

                if (desc.includes("non-veg") || desc.includes("non veg") || name.includes("chicken") || name.includes("mutton") || name.includes("fish") || name.includes("egg") || (item.CATEGORY_NAME && (item.CATEGORY_NAME.toUpperCase().includes("NON VEG") || item.CATEGORY_NAME.toUpperCase().includes("CHICKEN")))) {
                    dietClass = "non-veg";
                    dietText = "NON-VEG";
                    dietIcon = "ti-meat";
                    dietType = "NON-VEG";
                }

                // Filters
                if (currentDietFilter !== "ALL" && dietType !== currentDietFilter)
                    return;
                if (catFilter && item.CATEGORY_NAME !== catFilter)
                    return;
                if (search && name.indexOf(search) === -1 && cat.indexOf(search) === -1 && desc.indexOf(search) === -1)
                    return;

                const rawPrice = item.PRICE !== undefined && item.PRICE !== null && item.PRICE !== "" ? item.PRICE : (item.MRP || item.PRICE_WITH_TAX || item.MRP_SU || 0);
                const price = parseFloat(rawPrice || 0).toFixed(2);

                const isActive = parseInt(item.IS_ACTIVE || 1) > 0;
                const isAvailable = (item.RMS_AVAILABILITY_STATUS ? item.RMS_AVAILABILITY_STATUS === "AVAILABLE" : true) && parseInt(item.RMS_UNAVAILABLE || 0) === 0 && item.IS_AVAILABLE !== false;
                const statusBadge = (isActive && isAvailable) ?
                        '<span class="status-badge active">Available</span>' :
                        '<span class="status-badge inactive">Unavailable</span>';

                rows += `
                <tr>
                    <td>
                        <div class="item-name-cell">${escapeHtml(item.ITEM_NAME)}</div>
                        ${item.HAS_VARIANTS ? '<div class="small text-muted mt-1"><i class="ti ti-layers-linked"></i> Has variations</div>' : ''}
                    </td>
                    <td class="item-cat-cell">${escapeHtml(item.CATEGORY_NAME || 'Uncategorized')}</td>
                    <td>
                        <div class="diet-badge ${dietClass}">
                            <i class="ti ${dietIcon}"></i> ${dietText}
                        </div>
                    </td>
                    <td class="text-end item-price-cell">${price}</td>
                    <td class="text-center">${statusBadge}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-light border edit-dish-btn me-1" data-id="${item.ID}" title="Edit Dish"><i class="ti ti-edit text-primary"></i></button>
                    </td>
                </tr>
            `;
                count++;
            });

            if (count === 0) {
                rows = '<tr><td colspan="6" class="text-center text-muted py-5">No dishes found matching your criteria.</td></tr>';
            }

            $("#menu_table tbody").html(rows);
        };

        const loadMenuItemsViaAjax = () => {
            const allItems = selectedRmsMenu === "all";
            $("#refresh_menu_btn").addClass("disabled").attr("aria-disabled", "true");
            $.ajax({
                url: allItems ? '/api/rms_order/get_menu_items' : '/api/rms_menu/get_items?MENU_ID=' + encodeURIComponent(selectedRmsMenu),
                type: 'GET',
                headers: rmsHeaders(),
                dataType: 'json',
                success: function (res) {
                    if (typeof res === 'string') {
                        try {
                            res = JSON.parse(res);
                        } catch (e) {
                        }
                    }
                    if (res && (res.SUCCESS == 1 || parseInt(res.SUCCESS) > 0) && res.RS) {
                        const items = allItems ? res.RS.products : res.RS.ITEMS;
                        masterData = Array.isArray(items) ? items : [];
                        const categoryNames = new Set(masterData.map(item => (item.CATEGORY_NAME || "").trim()).filter(Boolean));
                        const categories = allItems && Array.isArray(res.RS.categories) ? res.RS.categories : Array.from(categoryNames, NAME => ({NAME}));
                        updateCategoryOptions(categories);
                    }
                    renderTable();
                },
                error: function () {
                    renderTable();
                },
                complete: function () {
                    $("#refresh_menu_btn").removeClass("disabled").attr("aria-disabled", "false");
                }
            });
        };

        const refreshAfterDishAdd = (menuId) => {
            if (selectedRmsMenu !== "all" && Number(menuId) !== Number(selectedRmsMenu)) {
                window.location.href = "/order/menu";
                return;
            }
            loadMenuItemsViaAjax();
        };

        // Event listeners
        $("#menu_search").on("keyup input", function () {
            if ($(this).val().length > 0) {
                $("#menu_search_clear").show();
            } else {
                $("#menu_search_clear").hide();
            }
            renderTable();
        });
        $("#menu_search_clear").on("click", function () {
            $("#menu_search").val("").focus();
            $(this).hide();
            renderTable();
        });
        $("#cat_filter").on("change", renderTable);
        $("#rms_menu_selector").on("change", function () {
            window.location.href = "/order/menu?menu_id=" + encodeURIComponent(this.value);
        });
        $(document).on("click", "#refresh_menu_btn", loadMenuItemsViaAjax);
        $(document).on("click", ".diet-filter-btn", function () {
            $(".diet-filter-btn").removeClass("active").attr("aria-pressed", "false");
            $(this).addClass("active").attr("aria-pressed", "true");
            currentDietFilter = $(this).data("diet") || "ALL";
            renderTable();
        });

        // Add Category Sidebar logic
        $(document).on("click", "#add_category_btn", function () {
            if ($("#category_form").length > 0) {
                $("#category_form")[0].reset();
                $("#ID").val(0);
                $("#create_update_category_offcanvas").offcanvas('show');
            }
        });

        $("#create_update_category_offcanvas").on('shown.bs.offcanvas', function () {
            $("#NAME").focus();
        });

        $(document).on("click", "#submit_category_btn", function (e) {
            e.preventDefault();
            const nameVal = $("#NAME").val() ? $("#NAME").val().trim() : "";
            if (!nameVal) {
                if (typeof toastr !== 'undefined') {
                    toastr.error("Category name field is required!", "Validation");
                } else {
                    alert("Category name field is required!");
                }
                $("#NAME").focus();
                return;
            }

            $("#submit_category_btn").prop("disabled", true);
            $.ajax({
                url: "/api/inventory/category_form_submit",
                type: "POST",
                data: $("#category_form").serialize(),
                headers: rmsHeaders(),
                success: function (resp) {
                    let json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        if (typeof toastr !== 'undefined') {
                            toastr.success("Category added successfully!", "Success");
                        } else {
                            alert("Category added successfully!");
                        }
                        $("#create_update_category_offcanvas").offcanvas('hide');
                        loadMenuItemsViaAjax();
                    } else {
                        if (typeof toastr !== 'undefined') {
                            toastr.error(json.MESSAGE || "Failed to submit category form.", "Error");
                        } else {
                            alert("Failed: " + (json.MESSAGE || "Failed to submit category form."));
                        }
                    }
                },
                error: function () {
                    if (typeof toastr !== 'undefined') {
                        toastr.error("An error occurred while submitting category.", "Error");
                    } else {
                        alert("An error occurred while submitting category.");
                    }
                },
                complete: function () {
                    $("#submit_category_btn").prop("disabled", false);
                }
            });
        });

        let _dishTaxClassList = [];
        let lastPriceSource = "INCL";

        const loadTaxClassOptions = (selectedTaxClassId = null) => {
            const setOptions = () => {
                let opts = "";
                _dishTaxClassList.forEach(item => {
                    const name = item.TAX_NAME || item.NAME || item.TAX_CLASS || ('Tax ' + item.ID);
                    const rate = parseFloat(item.INTEGRATED_TAX || item.TAX_PERCENTAGE || item.GST_PERCENTAGE || 0);
                    opts += `<option value="${escapeHtml(item.ID)}" data-tax-rate="${rate}">${escapeHtml(name)}</option>`;
                });
                $("#dish_tax_class").html(opts);
                if (selectedTaxClassId) {
                    $("#dish_tax_class").val(selectedTaxClassId);
                }
                updateDishTaxDetails();
            };

            if (_dishTaxClassList && _dishTaxClassList.length > 0) {
                setOptions();
            } else {
                $.ajax({
                    url: "/api/product/load_tax_class_list",
                    type: "GET",
                    headers: rmsHeaders(),
                    dataType: "json",
                    success: function (res) {
                        if (typeof res === 'string') {
                            try {
                                res = JSON.parse(res);
                            } catch (e) {
                            }
                        }
                        if (res && (res.SUCCESS == 1 || parseInt(res.SUCCESS) > 0) && Array.isArray(res.RS) && res.RS.length > 0) {
                            _dishTaxClassList = res.RS;
                            setOptions();
                        }
                    }
                });
            }
        };

        const getSelectedTaxRate = () => {
            const selectedOpt = $("#dish_tax_class option:selected");
            const rate = parseFloat(selectedOpt.data("tax-rate") || selectedOpt.attr("data-tax-rate") || 0);
            return isNaN(rate) ? 0 : rate;
        };

        const updateDishTaxDetails = () => {
            const selectedId = $("#dish_tax_class").val();
            const taxObj = _dishTaxClassList.find(item => parseInt(item.ID) === parseInt(selectedId));
            if (taxObj) {
                $("#dish_tax_type").val(taxObj.TAX_TYPE || 'INCLUSIVE');
                $("#dish_tax_cal_type").val(taxObj.TAX_NATURE || 'I');
                $("#dish_tax_percentage").val(taxObj.INTEGRATED_TAX || 0);
                $("#dish_gst_percentage").val(taxObj.INTEGRATED_TAX || 0);
                $("#dish_vat_percentage").val(taxObj.VAT || 0);
                $("#dish_cess_percentage").val(taxObj.CESS || 0);
                const rcm = (taxObj.IS_REVERSE_CHARGE && taxObj.IS_REVERSE_CHARGE.length === 1) ? taxObj.IS_REVERSE_CHARGE : "N";
                $("#dish_is_gst_rcm").val(rcm);
            }
        };

        const calcExclFromIncl = () => {
            const inclStr = $("#dish_price").val();
            if (inclStr === "" || isNaN(inclStr)) {
                $("#dish_price_without_tax").val("");
                $("#dish_price_su").val("0");
                $("#dish_price_without_tax_su").val("0");
                $("#dish_mrp_su").val("0");
                return;
            }
            const incl = parseFloat(inclStr);
            const rate = getSelectedTaxRate();
            const excl = rate > 0 ? (incl / (1 + rate / 100)) : incl;
            const exclFormatted = Number(excl.toFixed(2));
            
            $("#dish_price_without_tax").val(exclFormatted);
            $("#dish_price_su").val(incl);
            $("#dish_price_without_tax_su").val(exclFormatted);
            $("#dish_mrp_su").val(incl);
        };

        const calcInclFromExcl = () => {
            const exclStr = $("#dish_price_without_tax").val();
            if (exclStr === "" || isNaN(exclStr)) {
                $("#dish_price").val("");
                $("#dish_price_su").val("0");
                $("#dish_price_without_tax_su").val("0");
                $("#dish_mrp_su").val("0");
                return;
            }
            const excl = parseFloat(exclStr);
            const rate = getSelectedTaxRate();
            const incl = rate > 0 ? (excl * (1 + rate / 100)) : excl;
            const inclFormatted = Number(incl.toFixed(2));

            $("#dish_price").val(inclFormatted);
            $("#dish_price_su").val(inclFormatted);
            $("#dish_price_without_tax_su").val(excl);
            $("#dish_mrp_su").val(inclFormatted);
        };

        // Add Dish Sidebar logic
        $(document).on("click", "#add_dish_btn", function () {
            if ($("#create_dish_form").length > 0) {
                $("#create_dish_form")[0].reset();
                $("#dish_id").val(0);
                $("#dish_inv_id").val(0);
                $("#dish_offcanvas_title").html('<i class="ti ti-tools-kitchen-2 text-warning me-2"></i>Add New Dish');
                $("#dish_offcanvas_subtitle").text("Create new dish to add to menu master");
                $("#dish_submit_btn_text").text("Save Dish");
                loadTaxClassOptions();
                $("#create_dish_offcanvas").offcanvas('show');
            }
        });

        // Edit Dish Sidebar logic
        $(document).on("click", ".edit-dish-btn", function () {
            const id = $(this).data("id");
            const item = (masterData || []).find(i => parseInt(i.ID) === parseInt(id));
            if (!item) return;

            $("#create_dish_form")[0].reset();
            $("#dish_id").val(item.ID);
            $("#dish_inv_id").val(item.INV_ID || 0);

            $("#dish_item_name").val(item.ITEM_NAME || "");
            if (item.CATEGORY_NAME) {
                $("#dish_category_name").val(item.CATEGORY_NAME);
            } else {
                $("#dish_category_name").val("UNCATEGORISED");
            }

            const name = (item.ITEM_NAME || "").toLowerCase();
            const desc = (item.DESCRIPTION || "").toLowerCase();
            const cat = (item.CATEGORY_NAME || "").toUpperCase();
            let isNonVeg = desc.includes("non-veg") || desc.includes("non veg") ||
                    name.includes("chicken") || name.includes("mutton") ||
                    name.includes("fish") || name.includes("egg") ||
                    cat.includes("NON VEG") || cat.includes("CHICKEN");
            $("#dish_description").val(isNonVeg ? "Non-Veg" : "Veg");

            loadTaxClassOptions(item.TAX_CLASS);

            const rawPrice = item.PRICE !== undefined && item.PRICE !== null && item.PRICE !== "" ? item.PRICE : (item.MRP || item.PRICE_WITH_TAX || item.MRP_SU || 0);
            const inclPrice = parseFloat(rawPrice || 0);
            const exclPrice = parseFloat(item.PRICE_WITHOUT_TAX || item.PRICE_WITHOUT_TAX_SU || inclPrice);

            $("#dish_price").val(inclPrice > 0 ? inclPrice.toFixed(2) : "");
            $("#dish_price_without_tax").val(exclPrice > 0 ? exclPrice.toFixed(2) : "");

            $("#dish_price_su").val(inclPrice);
            $("#dish_price_without_tax_su").val(exclPrice);
            $("#dish_mrp_su").val(inclPrice);

            $("#dish_offcanvas_title").html('<i class="ti ti-edit text-warning me-2"></i>Update Dish');
            $("#dish_offcanvas_subtitle").text("Update dish details in menu master");
            $("#dish_submit_btn_text").text("Update Dish");

            $("#create_dish_offcanvas").offcanvas('show');
        });

        $("#create_dish_offcanvas").on('shown.bs.offcanvas', function () {
            $("#dish_item_name").focus();
        });

        $(document).on("input change", "#dish_price", function () {
            lastPriceSource = "INCL";
            calcExclFromIncl();
        });

        $(document).on("input change", "#dish_price_without_tax", function () {
            lastPriceSource = "EXCL";
            calcInclFromExcl();
        });

        $(document).on("change", "#dish_tax_class", function () {
            updateDishTaxDetails();
            if (lastPriceSource === "EXCL") {
                calcInclFromExcl();
            } else {
                calcExclFromIncl();
            }
        });

        $(document).on("click", "#submit_dish_btn", function (e) {
            e.preventDefault();
            const dishId = parseInt($("#dish_id").val() || 0);
            const dishName = $("#dish_item_name").val() ? $("#dish_item_name").val().trim() : "";
            const priceVal = $("#dish_price").val();
            let priceWithoutTaxVal = $("#dish_price_without_tax").val();

            if (!dishName) {
                if (typeof toastr !== 'undefined') {
                    toastr.error("Dish name is required!", "Validation");
                } else {
                    alert("Dish name is required!");
                }
                $("#dish_item_name").focus();
                return;
            }
            if (priceVal === "" || isNaN(priceVal)) {
                if (typeof toastr !== 'undefined') {
                    toastr.error("Please enter a valid price (Incl. Tax)!", "Validation");
                } else {
                    alert("Please enter a valid price (Incl. Tax)!");
                }
                $("#dish_price").focus();
                return;
            }

            if (priceWithoutTaxVal === "" || isNaN(priceWithoutTaxVal)) {
                priceWithoutTaxVal = priceVal;
                $("#dish_price_without_tax").val(priceWithoutTaxVal);
            }

            $("#dish_price_su").val(priceVal);
            $("#dish_price_without_tax_su").val(priceWithoutTaxVal);
            $("#dish_mrp_su").val(priceVal);

            const isUpdate = dishId > 0;
            const apiUrl = isUpdate ? "/api/product/quick_update_product" : "/api/product/quick_create_product";
            const formData = $("#create_dish_form").serializeArray();
            if (!isUpdate) {
                Object.entries(dishMenuOptions).forEach(([name, value]) => formData.push({name, value}));
            }

            $("#submit_dish_btn").prop("disabled", true);
            $.ajax({
                url: apiUrl,
                type: "POST",
                data: formData,
                headers: rmsHeaders(),
                success: function (resp) {
                    let json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        const msg = isUpdate ? "Dish updated successfully!" : "Dish added successfully!";
                        if (typeof toastr !== 'undefined') {
                            toastr.success(msg, "Success");
                        } else {
                            alert(msg);
                        }
                        $("#create_dish_offcanvas").offcanvas('hide');
                        if (isUpdate) {
                            loadMenuItemsViaAjax();
                        } else {
                            refreshAfterDishAdd(json.MENU_ID);
                        }
                    } else {
                        if (typeof toastr !== 'undefined') {
                            toastr.error(json.MESSAGE || json.MASSAGE || "Failed to save dish.", "Error");
                        } else {
                            alert("Failed: " + (json.MESSAGE || json.MASSAGE || "Failed to save dish."));
                        }
                    }
                },
                error: function () {
                    if (typeof toastr !== 'undefined') {
                        toastr.error("An error occurred while saving the dish.", "Error");
                    } else {
                        alert("An error occurred while saving the dish.");
                    }
                },
                complete: function () {
                    $("#submit_dish_btn").prop("disabled", false);
                }
            });
        });

        // Initial render & AJAX load
        renderTable();
        if (selectedRmsMenu !== "all") {
            loadMenuItemsViaAjax();
        }
        loadTaxClassOptions();

        // Magic Menu JS
        let magicMenuPolling;
        let magicMenuJobId = null;
        let magicMenuExtractedData = null;
        let magicMenuImportKey = null;

        const startMagicMenuPoll = (jobId) => {
            magicMenuPolling = setInterval(function () {
                $.ajax({
                    url: '/api/rms_order/poll_magic_menu_job/' + jobId,
                    type: 'GET',
                    headers: rmsHeaders(),
                    dataType: 'json',
                    success: function (res) {
                        if (typeof res === 'string') {
                            try {
                                res = JSON.parse(res);
                            } catch (e) {
                            }
                        }
                        if (res && res.SUCCESS == 1) {
                            if (res.JOB && res.JOB.status === 'success') {
                                clearInterval(magicMenuPolling);
                                $("#magic_menu_status_text").text("Extraction Complete!");
                                $("#magic_menu_status .spinner-border").hide();
                                magicMenuExtractedData = res.JOB.result;
                                displayMagicMenuResults(magicMenuExtractedData);
                            } else if (res.JOB && res.JOB.status === 'failure') {
                                clearInterval(magicMenuPolling);
                                $("#magic_menu_status_text").text("Extraction Failed: " + (res.JOB.error || 'Unknown error')).removeClass('text-success').addClass('text-danger');
                                $("#magic_menu_status .spinner-border").hide();
                            } else {
                                $("#magic_menu_status_text").text("Extracting via AI... " + (res.JOB ? res.JOB.status : 'Processing'));
                            }
                        } else {
                            clearInterval(magicMenuPolling);
                            $("#magic_menu_status_text").text("Error checking status").removeClass('text-success').addClass('text-danger');
                            $("#magic_menu_status .spinner-border").hide();
                        }
                    },
                    error: function () {
                        clearInterval(magicMenuPolling);
                        $("#magic_menu_status_text").text("Server Error").removeClass('text-success').addClass('text-danger');
                        $("#magic_menu_status .spinner-border").hide();
                    }
                });
            }, 3000);
        };

        const displayMagicMenuResults = (data) => {
            $("#magic_menu_summary").text(data.restaurant_name + " - Found " + data.total_items_extracted + " items");
            let tbody = "";
            (data.items || []).forEach(item => {
                let vars = (item.variations || []).map(v => v.option + ": " + v.price).join("<br>");
                if (!vars)
                    vars = item.base_price;
                let diet = [];
                if (item.dietary) {
                    if (item.dietary.is_veg)
                        diet.push('<span class="badge bg-success">Veg</span>');
                    if (item.dietary.is_non_veg)
                        diet.push('<span class="badge bg-danger">Non-Veg</span>');
                }
                tbody += `<tr>
                <td>${item.category} <br><small class="text-muted">${item.subcategory || ''}</small></td>
                <td><strong>${item.name}</strong><br><small class="text-muted">${item.description || ''}</small></td>
                <td>${vars}</td>
                <td>${diet.join(' ')}</td>
            </tr>`;
            });
            $("#magic_menu_results_tbody").html(tbody);
            $("#magic_menu_results").show();
            $("#magic_menu_start_btn").hide();
            $("#magic_menu_save_btn").show();
        };

        $("#magic_menu_btn").on("click", function () {
            $("#magic_menu_file").val('');
            $("#magic_menu_status, #magic_menu_results, #magic_menu_save_btn").hide();
            $("#magic_menu_save_btn").prop("disabled", false).text("Save Items to ERP");
            $("#magic_menu_start_btn").show().prop("disabled", false);
            $("#magic_menu_status .spinner-border").show();
            $("#magic_menu_status_text").text("Uploading file...").removeClass("text-danger").addClass("text-success");
            magicMenuExtractedData = null;
            magicMenuImportKey = null;
            if (magicMenuPolling)
                clearInterval(magicMenuPolling);
            $("#magic_menu_modal").modal('show');
        });

        $("#magic_menu_start_btn").on("click", function () {
            let fileInput = document.getElementById('magic_menu_file');
            if (fileInput.files.length === 0) {
                alert("Please select a menu file first.");
                return;
            }
            let formData = new FormData();
            formData.append('file', fileInput.files[0]);

            $("#magic_menu_status").show();
            $(this).prop("disabled", true);

            $.ajax({
                url: '/api/rms_order/upload_magic_menu',
                type: 'POST',
                data: formData,
                headers: rmsHeaders(),
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function (res) {
                    if (typeof res === 'string') {
                        try {
                            res = JSON.parse(res);
                        } catch (e) {
                        }
                    }
                    $("#magic_menu_start_btn").prop("disabled", false);

                    if (res && res.SUCCESS == 1) {
                        if (res.DATA) {
                            $("#magic_menu_status_text").text("Extraction Complete!");
                            $("#magic_menu_status .spinner-border").hide();
                            magicMenuExtractedData = res.DATA;
                            displayMagicMenuResults(magicMenuExtractedData);
                        } else if (res.JOB_ID) {
                            magicMenuJobId = res.JOB_ID;
                            $("#magic_menu_status_text").text("Queued for extraction (Job: " + magicMenuJobId + ")");
                            startMagicMenuPoll(magicMenuJobId);
                        } else {
                            $("#magic_menu_status_text").text("Upload failed: No data or job ID returned").removeClass('text-success').addClass('text-danger');
                            $("#magic_menu_status .spinner-border").hide();
                        }
                    } else {
                        $("#magic_menu_status_text").text("Upload failed: " + (res ? res.MESSAGE : "Unknown error")).removeClass('text-success').addClass('text-danger');
                        $("#magic_menu_status .spinner-border").hide();
                    }
                },
                error: function () {
                    $("#magic_menu_start_btn").prop("disabled", false);
                    $("#magic_menu_status_text").text("Server error during upload").removeClass('text-success').addClass('text-danger');
                    $("#magic_menu_status .spinner-border").hide();
                }
            });
        });

        $("#magic_menu_save_btn").on("click", function () {
            if (!magicMenuExtractedData)
                return;
            if (!magicMenuImportKey) {
                magicMenuImportKey = Array.from(crypto.getRandomValues(new Uint8Array(16)), byte => byte.toString(16).padStart(2, '0')).join('');
            }
            const importKey = magicMenuImportKey;
            $(this).prop("disabled", true).text("Saving...");
            $.ajax({
                url: '/api/rms_order/save_magic_menu_items',
                type: 'POST',
                data: JSON.stringify({...magicMenuExtractedData, ...dishMenuOptions}),
                headers: { ...rmsHeaders(), 'Idempotency-Key': importKey },
                contentType: 'application/json',
                dataType: 'json',
                success: function (res) {
                    if (magicMenuImportKey !== importKey) return;
                    $("#magic_menu_save_btn").prop("disabled", false).text("Save Items to ERP");
                    if (res && res.SUCCESS == 1) {
                        const importedCount = res.RS && res.RS.IMPORTED_COUNT;
                        alert(importedCount > 0 ? "Saved " + importedCount + " dishes." : res.MESSAGE);
                        magicMenuExtractedData = null;
                        $("#magic_menu_modal").modal('hide');
                        refreshAfterDishAdd(res.RS && res.RS.MENU_ID);
                    } else {
                        if (res && Number(res.SUCCESS) === 0 && res.ERROR_CODE !== 'OPERATION_IN_PROGRESS') {
                            magicMenuImportKey = null;
                        }
                        const message = res && res.MESSAGE ? res.MESSAGE : "Unable to confirm the import.";
                        const trace = res && res.TRACE_ID ? " Reference " + res.TRACE_ID + "." : "";
                        alert(message + trace);
                    }
                },
                error: function () {
                    if (magicMenuImportKey !== importKey) return;
                    $("#magic_menu_save_btn").prop("disabled", false).text("Save Items to ERP");
                    alert("Could not confirm the import. Use Save Items to ERP to retry.");
                }
            });
        });

    });
</script>
