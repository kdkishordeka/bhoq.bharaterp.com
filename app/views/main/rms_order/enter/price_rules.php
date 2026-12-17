<?php
require view_path . "/global/head.php";

$products = isset($data["products"]) && is_array($data["products"]) ? $data["products"] : array();
$categories = isset($data["categories"]) && is_array($data["categories"]) ? $data["categories"] : array();
$subcategories = isset($data["subcategories"]) && is_array($data["subcategories"]) ? $data["subcategories"] : array();
$productJson = json_encode($products, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$categoryJson = json_encode($categories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$subcategoryJson = json_encode($subcategories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>
<link rel="stylesheet" href="/assets/css/rms-module.css">
<style>
    .rms-price-shell {
        background: #f4f6fb;
        min-height: 100vh;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .rms-price-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #312e81 100%);
        border-radius: 14px;
        color: #ffffff !important;
        padding: 26px 30px;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.25);
        margin-bottom: 20px;
        position: relative;
        overflow: hidden;
    }
    .rms-price-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -10%;
        width: 350px;
        height: 350px;
        background: radial-gradient(circle, rgba(99, 102, 241, 0.25) 0%, transparent 70%);
        pointer-events: none;
    }
    .rms-price-hero .hero-tag {
        color: #a5b4fc !important;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        margin-bottom: 4px;
        display: inline-block;
    }
    .rms-price-hero h2 {
        color: #ffffff !important;
        font-weight: 800;
        letter-spacing: -0.02em;
        margin-bottom: 8px;
    }
    .rms-price-hero p {
        color: rgba(255, 255, 255, 0.85) !important;
        font-size: 14px;
        margin-bottom: 0;
        max-width: 650px;
        line-height: 1.5;
    }
    .rms-price-metrics {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }
    .rms-price-metric {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 96px;
    }
    .rms-price-metric:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(0, 0, 0, 0.06);
    }
    .rms-price-metric-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .rms-price-metric .label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .rms-price-metric-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }
    .rms-price-metric .value {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
        margin-top: 8px;
    }
    .rms-price-panel {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        padding: 20px;
    }
    .rms-price-toolbar {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        justify-content: space-between;
        margin-bottom: 16px;
    }
    .rms-price-toolbar .actions {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }
    .filters-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        width: 100%;
    }
    .search-input-wrap {
        position: relative;
        flex: 1 1 240px;
        min-width: 200px;
        max-width: 360px;
    }
    .search-input-wrap .search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 15px;
        pointer-events: none;
    }
    .search-input-wrap .form-control {
        padding-left: 36px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        font-size: 13px;
        height: 38px;
    }
    .search-input-wrap .form-control:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
    }
    .filter-select {
        flex: 0 1 190px !important;
        min-width: 160px !important;
        max-width: 220px !important;
        width: auto !important;
        border-radius: 8px !important;
        border: 1px solid #cbd5e1 !important;
        font-size: 13px !important;
        height: 38px !important;
        background-color: #ffffff !important;
    }
    .filter-select:focus {
        border-color: #6366f1 !important;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15) !important;
    }
    .rms-price-presets {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-bottom: 16px;
        padding: 12px 14px;
        background: #f8fafc;
        border: 1px solid #f1f5f9;
        border-radius: 10px;
    }
    .rms-price-presets-title {
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-right: 4px;
    }
    .rms-price-presets .btn-preset {
        font-size: 12px;
        font-weight: 600;
        padding: 5px 14px;
        background: #fff;
        border: 1px solid #e2e8f0;
        color: #475569;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
    }
    .rms-price-table th {
        background: #f8fafc;
        color: #475569;
        font-weight: 700;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        padding: 14px 18px;
        border-bottom: 2px solid #e2e8f0;
        vertical-align: middle;
    }
    .rms-price-table td {
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        color: #334155;
        font-size: 14px;
        vertical-align: middle;
    }
    .rms-price-table tbody tr {
        transition: background-color 0.15s ease;
    }
    .rms-price-table tbody tr:hover {
        background: #f8fafc;
    }
    .rms-rule-preview {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        display: grid;
        gap: 12px;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        padding: 14px;
    }
    .rms-rule-preview > div {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 14px;
    }
    .rms-rule-preview span {
        color: #64748b;
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .rms-rule-preview strong {
        color: #0f172a;
        display: block;
        font-size: 18px;
        font-weight: 800;
        margin-top: 4px;
    }
    .rms-conflict-box {
        border-radius: 10px;
        display: none;
        margin-top: 12px;
        padding: 12px 16px;
        font-size: 13px;
    }
    .rms-day-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 6px;
    }
    .rms-day-pill {
        padding: 6px 14px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        user-select: none;
        transition: all 0.15s ease;
    }
    .rms-empty-state {
        color: #64748b;
        padding: 40px 0;
        text-align: center;
        font-weight: 500;
    }
    /* Modal Theme */
    .modal-content.rms-price-modal-content {
        border-radius: 16px;
        border: none;
        box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        overflow: hidden;
    }
    .modal-header.rms-price-modal-header {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #fff;
        padding: 18px 24px;
        border-bottom: none;
    }
    .modal-header.rms-price-modal-header .modal-title {
        color: #fff;
        font-weight: 700;
        font-size: 18px;
    }
    .modal-header.rms-price-modal-header .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%);
    }

    /* Subtitle & Badge Helpers */
    .bg-indigo-subtle { background-color: #e0e7ff !important; }
    .text-indigo { color: #4338ca !important; }
    .bg-teal-subtle { background-color: #ccfbf1 !important; }
    .text-teal { color: #0f766e !important; }
    .bg-purple-subtle { background-color: #f3e8ff !important; }
    .text-purple { color: #7e22ce !important; }

    @media (max-width: 1199px) {
        .rms-price-metrics { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 767px) {
        .rms-price-metrics,
        .rms-rule-preview { grid-template-columns: repeat(1, minmax(0, 1fr)); }
        .filters-row { display: block; }
        .search-input-wrap,
        .filter-select { max-width: 100% !important; min-width: 100% !important; width: 100% !important; margin-bottom: 8px; }
    }
</style>

<div class="page-wrapper rms-module-shell rms-price-shell">
    <div class="content">
        <div class="page-header rms-module-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Manage Price Rules</h4>
                    <h6>Restaurant discounts, happy hours, delivery pricing and fixed offers</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li><a href="/order/dashboard" data-bs-toggle="tooltip" data-bs-placement="top" title="Dashboard"><i class="ti ti-layout-dashboard"></i></a></li>
                <li><a href="/order/control" data-bs-toggle="tooltip" data-bs-placement="top" title="Control Center"><i class="ti ti-apps"></i></a></li>
                <li><a href="javascript:void(0);" id="top_add_rule_btn" data-bs-toggle="tooltip" data-bs-placement="top" title="Add Rule"><i class="ti ti-plus"></i></a></li>
            </ul>
        </div>

        <div class="rms-module-hero rms-price-hero">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <span class="hero-tag"><i class="ti ti-discount-2 me-1"></i>Pricing Control</span>
                    <h2 class="mb-2">Run offers without entering the live order screen</h2>
                    <p>Create time-based discounts, delivery mode offers, product-specific rules and check rule conflicts automatically before saving.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="/order/control" class="btn btn-light me-2 fw-semibold"><i class="ti ti-arrow-left me-1"></i>Control Center</a>
                    <button type="button" class="btn btn-primary fw-semibold" id="hero_add_rule_btn"><i class="ti ti-plus me-1"></i>Add Rule</button>
                </div>
            </div>
        </div>

        <div class="rms-module-metrics rms-price-metrics" style="--rms-metric-columns: 5;">
            <div class="rms-module-metric rms-price-metric">
                <div class="rms-price-metric-top">
                    <div class="label">Total Rules</div>
                    <div class="rms-price-metric-icon bg-indigo-subtle text-indigo"><i class="ti ti-discount-2"></i></div>
                </div>
                <div class="value" id="metric_total_rules">0</div>
            </div>
            <div class="rms-module-metric rms-price-metric">
                <div class="rms-price-metric-top">
                    <div class="label">Active Today</div>
                    <div class="rms-price-metric-icon bg-success-subtle text-success"><i class="ti ti-calendar-check"></i></div>
                </div>
                <div class="value" id="metric_today_rules">0</div>
            </div>
            <div class="rms-module-metric rms-price-metric">
                <div class="rms-price-metric-top">
                    <div class="label">All Products</div>
                    <div class="rms-price-metric-icon bg-primary-subtle text-primary"><i class="ti ti-box"></i></div>
                </div>
                <div class="value" id="metric_all_product_rules">0</div>
            </div>
            <div class="rms-module-metric rms-price-metric">
                <div class="rms-price-metric-top">
                    <div class="label">Mode Rules</div>
                    <div class="rms-price-metric-icon bg-warning-subtle text-warning-emphasis"><i class="ti ti-moped"></i></div>
                </div>
                <div class="value" id="metric_mode_rules">0</div>
            </div>
            <div class="rms-module-metric rms-price-metric">
                <div class="rms-price-metric-top">
                    <div class="label">Conflicts</div>
                    <div class="rms-price-metric-icon bg-danger-subtle text-danger"><i class="ti ti-alert-triangle"></i></div>
                </div>
                <div class="value" id="metric_conflicts">0</div>
            </div>
        </div>

        <div class="rms-module-panel rms-module-panel-pad rms-price-panel">
            <div class="rms-price-presets">
                <span class="rms-price-presets-title"><i class="ti ti-bolt me-1"></i>Quick Templates:</span>
                <button type="button" class="btn-preset rms-outline-button" data-preset="happy_hour"><i class="ti ti-clock-2 text-indigo"></i>Happy Hour 10%</button>
                <button type="button" class="btn-preset rms-outline-button" data-preset="takeaway"><i class="ti ti-shopping-bag text-primary"></i>Takeaway 10%</button>
                <button type="button" class="btn-preset rms-outline-button" data-preset="delivery"><i class="ti ti-truck-delivery text-purple"></i>Delivery 5%</button>
                <button type="button" class="btn-preset rms-outline-button" data-preset="lunch"><i class="ti ti-salad text-warning-emphasis"></i>Fixed Lunch Price</button>
            </div>

            <div class="rms-module-toolbar rms-price-toolbar">
                <div class="filters-row">
                    <div class="search-input-wrap">
                        <span class="search-icon"><i class="ti ti-search"></i></span>
                        <input type="search" class="form-control" id="price_rule_search" placeholder="Search rule or product name...">
                    </div>
                    <select class="form-select filter-select" id="price_rule_category_filter">
                        <option value="ALL">All Categories</option>
                    </select>
                    <select class="form-select filter-select" id="price_rule_mode_filter">
                        <option value="ALL">All Order Modes</option>
                        <option value="DINE_IN">Dine In</option>
                        <option value="TAKEAWAY">Takeaway</option>
                        <option value="DELIVERY">Delivery</option>
                    </select>
                    <select class="form-select filter-select" id="price_rule_type_filter">
                        <option value="ALL">All Offer Types</option>
                        <option value="PERCENTAGE">Percentage %</option>
                        <option value="AMOUNT">Amount Off (Rs.)</option>
                        <option value="FIXED_PRICE">Fixed Price</option>
                    </select>
                    <select class="form-select filter-select" id="price_rule_day_filter">
                        <option value="TODAY">Active Today</option>
                        <option value="ALL">All Days</option>
                        <option value="0">Sunday</option>
                        <option value="1">Monday</option>
                        <option value="2">Tuesday</option>
                        <option value="3">Wednesday</option>
                        <option value="4">Thursday</option>
                        <option value="5">Friday</option>
                        <option value="6">Saturday</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table rms-module-table rms-price-table align-middle" id="price_rule_table">
                    <thead>
                        <tr>
                            <th>Rule Name</th>
                            <th>Target Product</th>
                            <th>Discount Offer</th>
                            <th>Time & Schedule</th>
                            <th>Order Mode</th>
                            <th class="text-center">Priority</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody><tr><td colspan="8" class="rms-module-empty rms-empty-state"><i class="ti ti-loader animate-spin me-2 fs-18"></i>Loading price rules...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<div class="modal fade" id="price_rule_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content rms-price-modal-content">
            <div class="modal-header rms-price-modal-header">
                <h5 class="modal-title d-flex align-items-center" id="price_rule_modal_title">
                    <i class="ti ti-discount-2 me-2"></i>Add Price Rule
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="price_rule_form">
                    <input type="hidden" name="ID" id="PR_ID" value="0">
                    <input type="hidden" name="ITEM_ID" id="PR_ITEM_ID" value="0">
                    <input type="hidden" name="IS_ACTIVE" id="PR_IS_ACTIVE" value="1">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark fs-13">Rule Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="RULE_NAME" id="PR_RULE_NAME" placeholder="e.g., Evening Happy Hour 10%">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark fs-13">Apply On (Rule Scope)</label>
                            <select class="form-select" name="APPLY_ON" id="PR_APPLY_ON">
                                <option value="ALL">Store Wide (All Products)</option>
                                <option value="CATEGORY">Category Wise</option>
                                <option value="SUBCATEGORY">Sub-Category / Group Wise</option>
                                <option value="PRODUCT">Specific Product Wise</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="PR_CATEGORY_WRAP">
                            <label class="form-label fw-semibold text-dark fs-13">Target Category</label>
                            <select class="form-select" name="CATEGORY_ID" id="PR_CATEGORY_ID"></select>
                        </div>
                        <div class="col-md-6" id="PR_SUBCATEGORY_WRAP">
                            <label class="form-label fw-semibold text-dark fs-13">Target Sub-Category / Group</label>
                            <select class="form-select" name="SUBCATEGORY_ID" id="PR_SUBCATEGORY_ID"></select>
                        </div>
                        <div class="col-md-6" id="PR_PRODUCT_WRAP">
                            <label class="form-label fw-semibold text-dark fs-13">Target Product</label>
                            <select class="form-select" name="PRICING_ID" id="PR_PRICING_ID"></select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-dark fs-13">Discount Type</label>
                            <select class="form-select" name="DISCOUNT_TYPE" id="PR_DISCOUNT_TYPE">
                                <option value="PERCENTAGE">Percentage (%)</option>
                                <option value="AMOUNT">Amount Off (Rs.)</option>
                                <option value="FIXED_PRICE">Fixed Price (Rs.)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-dark fs-13">Discount Value <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="DISCOUNT_VALUE" id="PR_DISCOUNT_VALUE" min="0" step="0.01" value="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-dark fs-13">Order Mode</label>
                            <select class="form-select" name="DELIVERY_MODE" id="PR_DELIVERY_MODE">
                                <option value="ALL">All Order Modes</option>
                                <option value="DINE_IN">Dine In Only</option>
                                <option value="TAKEAWAY">Takeaway Only</option>
                                <option value="DELIVERY">Delivery Only</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-dark fs-13">Start Time</label>
                            <input type="time" class="form-control" name="START_TIME" id="PR_START_TIME" value="00:00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-dark fs-13">End Time</label>
                            <input type="time" class="form-control" name="END_TIME" id="PR_END_TIME" value="23:59">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-dark fs-13">Sort Order (Priority)</label>
                            <input type="number" class="form-control" name="SORT_ORDER" id="PR_SORT_ORDER" value="0" placeholder="0 = highest priority">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold text-dark fs-13">Active Days</label>
                            <div class="rms-day-pills" id="rms_day_pills_container" role="group" aria-label="Days of the week">
                                <button type="button" class="rms-day-pill rms-outline-button btn-outline-primary" data-day="0" aria-pressed="false">Sun</button>
                                <button type="button" class="rms-day-pill rms-outline-button btn-outline-primary" data-day="1" aria-pressed="false">Mon</button>
                                <button type="button" class="rms-day-pill rms-outline-button btn-outline-primary" data-day="2" aria-pressed="false">Tue</button>
                                <button type="button" class="rms-day-pill rms-outline-button btn-outline-primary" data-day="3" aria-pressed="false">Wed</button>
                                <button type="button" class="rms-day-pill rms-outline-button btn-outline-primary" data-day="4" aria-pressed="false">Thu</button>
                                <button type="button" class="rms-day-pill rms-outline-button btn-outline-primary" data-day="5" aria-pressed="false">Fri</button>
                                <button type="button" class="rms-day-pill rms-outline-button btn-outline-primary" data-day="6" aria-pressed="false">Sat</button>
                            </div>
                            <select class="form-select d-none" multiple name="DAYS_OF_WEEK[]" id="PR_DAYS_OF_WEEK">
                                <option value="0">Sunday</option>
                                <option value="1">Monday</option>
                                <option value="2">Tuesday</option>
                                <option value="3">Wednesday</option>
                                <option value="4">Thursday</option>
                                <option value="5">Friday</option>
                                <option value="6">Saturday</option>
                            </select>
                        </div>
                    </div>
                </form>

                <div class="mt-4">
                    <h6 class="fw-bold text-dark fs-14 mb-2"><i class="ti ti-eye me-1 text-primary"></i>Live Price Impact Preview</h6>
                    <div class="rms-module-preview rms-rule-preview" style="--rms-preview-columns: 3;">
                        <div><span>Base Price</span><strong id="preview_base_price">Rs. 0.00</strong></div>
                        <div><span>Applied Discount</span><strong id="preview_discount" class="text-success">Rs. 0.00</strong></div>
                        <div><span>Final Offer Price</span><strong id="preview_final_price" class="text-indigo">Rs. 0.00</strong></div>
                    </div>
                </div>

                <div class="rms-conflict-box alert alert-warning border-0" id="price_rule_conflict_box"></div>
            </div>
            <div class="modal-footer bg-light px-4 py-3">
                <button type="button" class="btn btn-outline-secondary rounded-2 fw-medium" data-bs-dismiss="modal"><i class="ti ti-x me-1"></i>Cancel</button>
                <button type="button" class="btn btn-primary rounded-2 fw-semibold" id="submit_price_rule_form_btn"><i class="ti ti-check me-1"></i>Save Rule</button>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let productMaster = <?= $productJson ? $productJson : "[]" ?>;
    let categoryMaster = <?= $categoryJson ? $categoryJson : "[]" ?>;
    let subcategoryMaster = <?= $subcategoryJson ? $subcategoryJson : "[]" ?>;
    let priceRules = [];
    let priceRuleSearch = "";
    let priceRuleCategoryFilter = "ALL";
    let priceRuleModeFilter = "ALL";
    let priceRuleTypeFilter = "ALL";
    let priceRuleDayFilter = "TODAY";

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
    const money = (value) => "Rs. " + floatVal(value).toFixed(2);
    const allDays = ["0", "1", "2", "3", "4", "5", "6"];
    const dayNames = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];

    const notifySuccess = (message, title = "Price Rule") => {
        if (typeof toastr !== "undefined") {
            toastr.success(message, title, {closeButton: true, tapToDismiss: false});
            return;
        }
        alert(message);
    };

    const notifyError = (message, title = "Price Rule") => {
        if (typeof toastr !== "undefined") {
            toastr.error(message, title, {closeButton: true, tapToDismiss: false});
            return;
        }
        alert(message);
    };

    const productSalePrice = (product) => {
        if (!product) {
            return 0;
        }
        const candidates = ["PRICE_INCL_TAX", "PRICE_WITH_TAX_SU", "PRICE", "MRP"];
        for (const field of candidates) {
            const value = floatVal(product[field]);
            if (value > 0) {
                return value;
            }
        }
        return 0;
    };

    const productCategoryName = (product) => {
        if (!product) return "General Menu";
        return (product.CATEGORY_NAME || product.GROUP_NAME || product.CATEGORY || product.CAT_NAME || product.TYPE_NAME || "General Menu").trim();
    };

    const productOptions = (selectedId = 0) => {
        let html = `<option value="0" data-item-id="0">All Products (Global Store Rule)</option>`;
        const groups = {};
        productMaster.forEach((product) => {
            const cat = productCategoryName(product);
            if (!groups[cat]) {
                groups[cat] = [];
            }
            groups[cat].push(product);
        });

        const sortedCategories = Object.keys(groups).sort();
        sortedCategories.forEach((catName) => {
            html += `<optgroup label="📂 ${escapeHtml(catName)}">`;
            groups[catName].forEach((product) => {
                const pricingId = intVal(product.ID);
                const itemId = intVal(product.INV_ID);
                const name = product.ITEM_NAME || product.NAME || ("Item #" + pricingId);
                const selected = pricingId === intVal(selectedId) ? "selected" : "";
                html += `<option value="${pricingId}" data-item-id="${itemId}" ${selected}>${escapeHtml(name)} - ${money(productSalePrice(product))}</option>`;
            });
            html += `</optgroup>`;
        });
        return html;
    };

    const populateCategoryOptions = () => {
        let html = `<option value="0">Select Category...</option>`;
        if (Array.isArray(categoryMaster) && categoryMaster.length) {
            categoryMaster.forEach((cat) => {
                html += `<option value="${intVal(cat.ID)}">${escapeHtml(cat.NAME || ("Category #" + cat.ID))}</option>`;
            });
        }
        $("#PR_CATEGORY_ID").html(html);
    };

    const populateSubcategoryOptions = () => {
        let html = `<option value="0">Select Sub-Category / Group...</option>`;
        if (Array.isArray(subcategoryMaster) && subcategoryMaster.length) {
            subcategoryMaster.forEach((sub) => {
                html += `<option value="${intVal(sub.ID)}">${escapeHtml(sub.NAME || ("Sub-Category #" + sub.ID))}</option>`;
            });
        }
        $("#PR_SUBCATEGORY_ID").html(html);
    };

    const toggleApplyOnFields = () => {
        const applyOn = ($("#PR_APPLY_ON").val() || "ALL").toUpperCase();
        $("#PR_CATEGORY_WRAP").hide();
        $("#PR_SUBCATEGORY_WRAP").hide();
        $("#PR_PRODUCT_WRAP").hide();

        if (applyOn === "CATEGORY") {
            $("#PR_CATEGORY_WRAP").show();
        } else if (applyOn === "SUBCATEGORY") {
            $("#PR_SUBCATEGORY_WRAP").show();
        } else if (applyOn === "PRODUCT") {
            $("#PR_PRODUCT_WRAP").show();
        }
        updateRulePreview();
    };

    const populateCategoryFilterOptions = () => {
        const categoriesSet = new Set();
        productMaster.forEach((product) => {
            categoriesSet.add(productCategoryName(product));
        });
        let html = `<option value="ALL">All Categories</option>`;
        Array.from(categoriesSet).sort().forEach((cat) => {
            html += `<option value="${escapeHtml(cat)}">${escapeHtml(cat)}</option>`;
        });
        $("#price_rule_category_filter").html(html);
    };

    const findProductForRule = (rule) => {
        const pricingId = intVal(rule.PRICING_ID);
        const itemId = intVal(rule.ITEM_ID);
        return productMaster.find(product => intVal(product.ID) === pricingId || (itemId > 0 && intVal(product.INV_ID) === itemId));
    };

    const productNameForRule = (rule) => {
        if (intVal(rule.PRICING_ID) <= 0 && intVal(rule.ITEM_ID) <= 0) {
            return "All Products";
        }
        const product = findProductForRule(rule);
        return product ? (product.ITEM_NAME || product.NAME || "Selected item") : "Selected item";
    };

    const discountTextForRule = (rule) => {
        const type = (rule.DISCOUNT_TYPE || "PERCENTAGE").toString().toUpperCase();
        const value = floatVal(rule.DISCOUNT_VALUE).toFixed(2);
        if (type === "FIXED_PRICE") {
            return "Fixed " + money(value);
        }
        if (type === "AMOUNT") {
            return money(value) + " off";
        }
        return value + "% off";
    };

    const daysArray = (value) => {
        const raw = (value || allDays.join(",")).toString().split(",").map(day => day.trim()).filter(day => day !== "");
        const unique = [...new Set(raw.filter(day => allDays.includes(day)))];
        return unique.length ? unique : allDays;
    };

    const daysText = (value) => {
        const days = daysArray(value);
        if (days.length === 7) {
            return "Every day";
        }
        return days.map(day => dayNames[intVal(day)]).join(", ");
    };

    const modeText = (value) => {
        const map = {ALL: "All Modes", DINE_IN: "Dine In", TAKEAWAY: "Takeaway", DELIVERY: "Delivery"};
        return map[(value || "ALL").toString().toUpperCase()] || value;
    };

    const modeBadge = (value) => {
        const mode = (value || "ALL").toString().toUpperCase();
        if (mode === "DINE_IN") {
            return `<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2.5 py-1 rounded-pill"><i class="ti ti-tools-kitchen-2 me-1"></i>Dine In</span>`;
        }
        if (mode === "TAKEAWAY") {
            return `<span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill"><i class="ti ti-shopping-bag me-1"></i>Takeaway</span>`;
        }
        if (mode === "DELIVERY") {
            return `<span class="badge bg-purple-subtle text-purple border border-purple-subtle px-2.5 py-1 rounded-pill"><i class="ti ti-truck-delivery me-1"></i>Delivery</span>`;
        }
        return `<span class="badge bg-light text-dark border px-2.5 py-1 rounded-pill"><i class="ti ti-building-store me-1"></i>All Modes</span>`;
    };

    const typeText = (value) => {
        const map = {PERCENTAGE: "Percentage %", AMOUNT: "Amount Off", FIXED_PRICE: "Fixed Price"};
        return map[(value || "PERCENTAGE").toString().toUpperCase()] || value;
    };

    const discountTypeBadge = (rule) => {
        const type = (rule.DISCOUNT_TYPE || "PERCENTAGE").toString().toUpperCase();
        const text = discountTextForRule(rule);
        if (type === "FIXED_PRICE") {
            return `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1 fs-12 rounded-pill"><i class="ti ti-tag me-1"></i>${escapeHtml(text)}</span>`;
        }
        if (type === "AMOUNT") {
            return `<span class="badge bg-teal-subtle text-teal border border-teal-subtle px-2.5 py-1 fs-12 rounded-pill"><i class="ti ti-currency-rupee me-1"></i>${escapeHtml(text)}</span>`;
        }
        return `<span class="badge bg-indigo-subtle text-indigo border border-indigo-subtle px-2.5 py-1 fs-12 rounded-pill"><i class="ti ti-percentage me-1"></i>${escapeHtml(text)}</span>`;
    };

    const timeToMinutes = (value, fallback) => {
        const raw = (value || fallback || "00:00").toString();
        const parts = raw.split(":");
        return (intVal(parts[0]) * 60) + intVal(parts[1]);
    };

    const timeSegments = (start, end) => {
        const startMin = timeToMinutes(start, "00:00");
        const endMin = timeToMinutes(end, "23:59");
        if (startMin === endMin) {
            return [[0, 1439]];
        }
        if (startMin < endMin) {
            return [[startMin, endMin]];
        }
        return [[startMin, 1439], [0, endMin]];
    };

    const timeOverlaps = (ruleA, ruleB) => {
        const aSegments = timeSegments(ruleA.START_TIME, ruleA.END_TIME);
        const bSegments = timeSegments(ruleB.START_TIME, ruleB.END_TIME);
        return aSegments.some(a => bSegments.some(b => a[0] <= b[1] && b[0] <= a[1]));
    };

    const ruleOverlaps = (ruleA, ruleB) => {
        if (intVal(ruleA.ID) > 0 && intVal(ruleA.ID) === intVal(ruleB.ID)) {
            return false;
        }
        const applyOnA = (ruleA.APPLY_ON || "ALL").toString().toUpperCase();
        const applyOnB = (ruleB.APPLY_ON || "ALL").toString().toUpperCase();

        let scopeOverlap = false;
        if (applyOnA === "ALL" || applyOnB === "ALL") {
            scopeOverlap = true;
        } else if (applyOnA === "CATEGORY" && applyOnB === "CATEGORY") {
            scopeOverlap = intVal(ruleA.CATEGORY_ID) === intVal(ruleB.CATEGORY_ID);
        } else if (applyOnA === "SUBCATEGORY" && applyOnB === "SUBCATEGORY") {
            scopeOverlap = intVal(ruleA.SUBCATEGORY_ID) === intVal(ruleB.SUBCATEGORY_ID);
        } else if (applyOnA === "PRODUCT" && applyOnB === "PRODUCT") {
            scopeOverlap = (intVal(ruleA.PRICING_ID) <= 0 || intVal(ruleB.PRICING_ID) <= 0 || intVal(ruleA.PRICING_ID) === intVal(ruleB.PRICING_ID));
        } else {
            scopeOverlap = true;
        }

        const modeA = (ruleA.DELIVERY_MODE || "ALL").toString().toUpperCase();
        const modeB = (ruleB.DELIVERY_MODE || "ALL").toString().toUpperCase();
        const modeOverlap = modeA === "ALL" || modeB === "ALL" || modeA === modeB;
        const daysA = daysArray(ruleA.DAYS_OF_WEEK);
        const daysB = daysArray(ruleB.DAYS_OF_WEEK);
        const dayOverlap = daysA.some(day => daysB.includes(day));
        return scopeOverlap && modeOverlap && dayOverlap && timeOverlaps(ruleA, ruleB);
    };

    const currentFormRule = () => ({
            ID: $("#PR_ID").val(),
            RULE_NAME: $("#PR_RULE_NAME").val(),
            APPLY_ON: $("#PR_APPLY_ON").val(),
            CATEGORY_ID: $("#PR_CATEGORY_ID").val(),
            SUBCATEGORY_ID: $("#PR_SUBCATEGORY_ID").val(),
            ITEM_ID: $("#PR_ITEM_ID").val(),
            PRICING_ID: $("#PR_PRICING_ID").val(),
            DISCOUNT_TYPE: $("#PR_DISCOUNT_TYPE").val(),
            DISCOUNT_VALUE: $("#PR_DISCOUNT_VALUE").val(),
            START_TIME: $("#PR_START_TIME").val(),
            END_TIME: $("#PR_END_TIME").val(),
            DAYS_OF_WEEK: ($("#PR_DAYS_OF_WEEK").val() || allDays).join(","),
            DELIVERY_MODE: $("#PR_DELIVERY_MODE").val(),
            SORT_ORDER: $("#PR_SORT_ORDER").val()
        });

    const conflictsForRule = (rule) => priceRules.filter(existing => ruleOverlaps(rule, existing));

    const syncDayPillsUI = (selectedDays) => {
        const days = Array.isArray(selectedDays) ? selectedDays : daysArray(selectedDays);
        $(".rms-day-pill").each(function () {
            const dayVal = $(this).attr("data-day");
            $(this).attr("aria-pressed", String(days.includes(dayVal)));
        });
    };

    const updateRulePreview = () => {
        const applyOn = ($("#PR_APPLY_ON").val() || "ALL").toUpperCase();
        let product = null;
        if (applyOn === "CATEGORY") {
            const catId = intVal($("#PR_CATEGORY_ID").val());
            const catObj = categoryMaster.find(c => intVal(c.ID) === catId);
            const catName = catObj ? (catObj.NAME || "").toLowerCase() : "";
            product = productMaster.find(row => productCategoryName(row).toLowerCase() === catName) || productMaster[0] || null;
        } else if (applyOn === "SUBCATEGORY") {
            const subId = intVal($("#PR_SUBCATEGORY_ID").val());
            const subObj = subcategoryMaster.find(s => intVal(s.ID) === subId);
            const subName = subObj ? (subObj.NAME || "").toLowerCase() : "";
            product = productMaster.find(row => (row.GROUP_NAME || "").toLowerCase() === subName) || productMaster[0] || null;
        } else if (applyOn === "PRODUCT") {
            const pricingId = intVal($("#PR_PRICING_ID").val());
            product = productMaster.find(row => intVal(row.ID) === pricingId) || productMaster[0] || null;
        } else {
            product = productMaster[0] || null;
        }
        const base = product ? productSalePrice(product) : 0;
        const type = ($("#PR_DISCOUNT_TYPE").val() || "PERCENTAGE").toUpperCase();
        const value = floatVal($("#PR_DISCOUNT_VALUE").val());
        let discount = 0;
        let finalPrice = base;
        if (type === "FIXED_PRICE") {
            finalPrice = Math.max(0, value);
            discount = Math.max(0, base - finalPrice);
        } else if (type === "AMOUNT") {
            discount = Math.min(base, value);
            finalPrice = Math.max(0, base - discount);
        } else {
            discount = Math.max(0, base * value / 100);
            finalPrice = Math.max(0, base - discount);
        }
        $("#preview_base_price").text(money(base));
        $("#preview_discount").text(money(discount));
        $("#preview_final_price").text(money(finalPrice));

        const conflicts = conflictsForRule(currentFormRule());
        if (conflicts.length > 0) {
            const names = conflicts.slice(0, 3).map(rule => escapeHtml(rule.RULE_NAME)).join(", ");
            const more = conflicts.length > 3 ? " +" + (conflicts.length - 3) + " more" : "";
            $("#price_rule_conflict_box").removeClass("alert-success alert-info").addClass("alert-warning").show().html(`<i class="ti ti-alert-triangle me-1 fs-16"></i><strong>Possible overlap detected:</strong> ${names}${more}. Sort order decides priority.`);
        } else {
            $("#price_rule_conflict_box").removeClass("alert-warning alert-danger").addClass("alert-success").show().html(`<i class="ti ti-circle-check me-1 fs-16"></i><strong>No conflict found.</strong> This rule does not overlap with existing rules.`);
        }
    };

    const updatePriceRuleItemId = () => {
        $("#PR_ITEM_ID").val($("#PR_PRICING_ID option:selected").data("item-id") || 0);
        updateRulePreview();
    };

    const load_price_rules = () => {
        $("#price_rule_table tbody").html(`<tr><td colspan="8" class="rms-module-empty rms-empty-state"><i class="ti ti-loader animate-spin me-2 fs-18"></i>Loading price rules...</td></tr>`);
        $.ajax({
            url: "/api/rms_order/get_price_rules",
            type: "GET",
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                priceRules = intVal(json.SUCCESS) > 0 ? (json.RS || []) : [];
                render_price_rules();
            },
            error: () => {
                $("#price_rule_table tbody").html(`<tr><td colspan="8" class="rms-module-empty rms-empty-state text-danger"><i class="ti ti-alert-circle me-1"></i>Unable to load price rules.</td></tr>`);
            }
        });
    };

    const filteredPriceRules = () => {
        const today = (new Date()).getDay().toString();
        return priceRules.filter((rule) => {
            const product = findProductForRule(rule);
            const catName = productCategoryName(product);
            const search = normalizeSearch(rule.RULE_NAME + " " + productNameForRule(rule) + " " + catName + " " + discountTextForRule(rule));
            const mode = (rule.DELIVERY_MODE || "ALL").toString().toUpperCase();
            const type = (rule.DISCOUNT_TYPE || "PERCENTAGE").toString().toUpperCase();
            const days = daysArray(rule.DAYS_OF_WEEK);
            if (priceRuleSearch && !search.includes(priceRuleSearch)) {
                return false;
            }
            if (priceRuleCategoryFilter !== "ALL" && intVal(rule.PRICING_ID) > 0 && catName !== priceRuleCategoryFilter) {
                return false;
            }
            if (priceRuleModeFilter !== "ALL" && !(mode === "ALL" || mode === priceRuleModeFilter)) {
                return false;
            }
            if (priceRuleTypeFilter !== "ALL" && type !== priceRuleTypeFilter) {
                return false;
            }
            if (priceRuleDayFilter === "TODAY" && !days.includes(today)) {
                return false;
            }
            if (priceRuleDayFilter !== "ALL" && priceRuleDayFilter !== "TODAY" && !days.includes(priceRuleDayFilter)) {
                return false;
            }
            return true;
        });
    };

    const render_price_rules = () => {
        const today = (new Date()).getDay().toString();
        const conflictIds = {};
        priceRules.forEach((rule) => {
            conflictsForRule(rule).forEach((conflict) => {
                conflictIds[intVal(rule.ID)] = true;
                conflictIds[intVal(conflict.ID)] = true;
            });
        });
        $("#metric_total_rules").text(priceRules.length);
        $("#metric_today_rules").text(priceRules.filter(rule => daysArray(rule.DAYS_OF_WEEK).includes(today)).length);
        $("#metric_all_product_rules").text(priceRules.filter(rule => intVal(rule.PRICING_ID) <= 0).length);
        $("#metric_mode_rules").text(priceRules.filter(rule => (rule.DELIVERY_MODE || "ALL").toString().toUpperCase() !== "ALL").length);
        $("#metric_conflicts").text(Object.keys(conflictIds).length);

        const rows = filteredPriceRules();
        if (!rows.length) {
            $("#price_rule_table tbody").html(`<tr><td colspan="8" class="rms-module-empty rms-empty-state"><i class="ti ti-notes-off fs-24 d-block mb-2 text-muted"></i>No price rules match your filters.</td></tr>`);
            return;
        }

        const html = rows.map((rule) => {
            const conflicts = conflictsForRule(rule);
            const conflictBadge = conflicts.length > 0
                    ? `<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 rounded-pill"><i class="ti ti-alert-triangle me-1"></i>${conflicts.length} Overlap</span>`
                    : `<span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill"><i class="ti ti-circle-check me-1"></i>Clear</span>`;

            const applyOn = (rule.APPLY_ON || "ALL").toString().toUpperCase();
            let targetTitle = "All Products (Store Wide)";
            let targetSub = "Global Rule";
            let productIcon = "ti ti-layout-grid text-primary";

            if (applyOn === "CATEGORY" || intVal(rule.CATEGORY_ID) > 0) {
                const catObj = categoryMaster.find(c => intVal(c.ID) === intVal(rule.CATEGORY_ID));
                targetTitle = catObj ? catObj.NAME : ("Category #" + rule.CATEGORY_ID);
                targetSub = "Category Wise Rule";
                productIcon = "ti ti-folder text-warning";
            } else if (applyOn === "SUBCATEGORY" || intVal(rule.SUBCATEGORY_ID) > 0) {
                const subObj = subcategoryMaster.find(s => intVal(s.ID) === intVal(rule.SUBCATEGORY_ID));
                targetTitle = subObj ? subObj.NAME : ("Sub-Category #" + rule.SUBCATEGORY_ID);
                targetSub = "Sub-Category Wise Rule";
                productIcon = "ti ti-folders text-info";
            } else if (applyOn === "PRODUCT" || intVal(rule.PRICING_ID) > 0 || intVal(rule.ITEM_ID) > 0) {
                const productObj = findProductForRule(rule);
                targetTitle = productNameForRule(rule);
                targetSub = productCategoryName(productObj);
                productIcon = "ti ti-package text-secondary";
            }

            return `<tr>
                <td>
                    <div class="fw-bold text-dark fs-14">${escapeHtml(rule.RULE_NAME)}</div>
                    <div class="small text-muted mt-0.5"><i class="ti ti-tag fs-12 me-1"></i>${escapeHtml(typeText(rule.DISCOUNT_TYPE))}</div>
                </td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <div class="avatar avatar-sm bg-light rounded-2 d-flex align-items-center justify-content-center me-1" style="width: 32px; height: 32px;">
                            <i class="${productIcon} fs-16"></i>
                        </div>
                        <div>
                            <div class="fw-semibold text-dark fs-13">${escapeHtml(targetTitle)}</div>
                            <div class="small text-muted mt-0.5">${escapeHtml(targetSub)}</div>
                        </div>
                    </div>
                <td>${discountTypeBadge(rule)}</td>
                <td>
                    <div class="fw-semibold text-dark fs-13"><i class="ti ti-clock text-muted fs-13 me-1"></i>${escapeHtml(rule.START_TIME || "00:00")} - ${escapeHtml(rule.END_TIME || "23:59")}</div>
                    <div class="small text-muted mt-0.5"><i class="ti ti-calendar-event fs-12 me-1"></i>${escapeHtml(daysText(rule.DAYS_OF_WEEK))}</div>
                </td>
                <td>${modeBadge(rule.DELIVERY_MODE)}</td>
                <td class="text-center"><span class="badge bg-light text-dark border px-2.5 py-1 rounded-pill fs-12">${intVal(rule.SORT_ORDER)}</span></td>
                <td>${conflictBadge}</td>
                <td class="text-center">
                    <div class="dropdown">
                        <a href="javascript:void(0);" class="btn btn-sm btn-icon btn-outline-secondary rms-outline-button" data-bs-toggle="dropdown" aria-label="Price rule actions" aria-expanded="false">
                            <i class="ti ti-dots-vertical"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                            <li><a href="javascript:void(0);" class="dropdown-item py-2" onclick="open_price_rule_modal(${intVal(rule.ID)})"><i class="ti ti-edit me-2 text-primary"></i>Edit Rule</a></li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li><a href="javascript:void(0);" class="dropdown-item py-2 text-danger" onclick="delete_price_rule(${intVal(rule.ID)})"><i class="ti ti-trash me-2"></i>Delete Rule</a></li>
                        </ul>
                    </div>
                </td>
            </tr>`;
        }).join("");
        $("#price_rule_table tbody").html(html);
    };

    const applyPreset = (preset) => {
        open_price_rule_modal(0);
        const presets = {
            happy_hour: {RULE_NAME: "Happy Hour 10%", DISCOUNT_TYPE: "PERCENTAGE", DISCOUNT_VALUE: 10, START_TIME: "17:00", END_TIME: "19:00", DELIVERY_MODE: "ALL", SORT_ORDER: 10},
            takeaway: {RULE_NAME: "Takeaway 10% Off", DISCOUNT_TYPE: "PERCENTAGE", DISCOUNT_VALUE: 10, START_TIME: "00:00", END_TIME: "23:59", DELIVERY_MODE: "TAKEAWAY", SORT_ORDER: 20},
            delivery: {RULE_NAME: "Delivery 5% Off", DISCOUNT_TYPE: "PERCENTAGE", DISCOUNT_VALUE: 5, START_TIME: "00:00", END_TIME: "23:59", DELIVERY_MODE: "DELIVERY", SORT_ORDER: 30},
            lunch: {RULE_NAME: "Fixed Lunch Price", DISCOUNT_TYPE: "FIXED_PRICE", DISCOUNT_VALUE: 199, START_TIME: "12:00", END_TIME: "15:00", DELIVERY_MODE: "DINE_IN", SORT_ORDER: 40}
        };
        const data = presets[preset] || presets.happy_hour;
        $("#PR_RULE_NAME").val(data.RULE_NAME);
        $("#PR_DISCOUNT_TYPE").val(data.DISCOUNT_TYPE);
        $("#PR_DISCOUNT_VALUE").val(data.DISCOUNT_VALUE);
        $("#PR_START_TIME").val(data.START_TIME);
        $("#PR_END_TIME").val(data.END_TIME);
        $("#PR_DELIVERY_MODE").val(data.DELIVERY_MODE);
        $("#PR_SORT_ORDER").val(data.SORT_ORDER);
        $("#PR_DAYS_OF_WEEK").val(allDays);
        syncDayPillsUI(allDays);
        updateRulePreview();
    };

    const open_price_rule_modal = (id = 0) => {
        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById("price_rule_modal"));
        $("#price_rule_form")[0].reset();
        populateCategoryOptions();
        populateSubcategoryOptions();
        $("#PR_PRICING_ID").html(productOptions(0));
        $("#PR_ID").val(0);
        $("#PR_APPLY_ON").val("ALL");
        $("#PR_CATEGORY_ID").val(0);
        $("#PR_SUBCATEGORY_ID").val(0);
        $("#PR_ITEM_ID").val(0);
        $("#PR_IS_ACTIVE").val(1);
        $("#PR_START_TIME").val("00:00");
        $("#PR_END_TIME").val("23:59");
        $("#PR_DAYS_OF_WEEK").val(allDays);
        syncDayPillsUI(allDays);
        toggleApplyOnFields();
        $("#price_rule_modal_title").html('<i class="ti ti-plus me-2 text-primary"></i>Add Price Rule');
        if (intVal(id) > 0) {
            const rule = priceRules.find(row => intVal(row.ID) === intVal(id));
            if (!rule) {
                notifyError("Price rule not found.");
                return;
            }
            $("#price_rule_modal_title").html('<i class="ti ti-edit me-2 text-primary"></i>Update Price Rule');
            $("#PR_ID").val(rule.ID);
            $("#PR_RULE_NAME").val(rule.RULE_NAME);
            $("#PR_APPLY_ON").val(rule.APPLY_ON || (intVal(rule.CATEGORY_ID) > 0 ? "CATEGORY" : (intVal(rule.SUBCATEGORY_ID) > 0 ? "SUBCATEGORY" : (intVal(rule.PRICING_ID) > 0 ? "PRODUCT" : "ALL"))));
            $("#PR_CATEGORY_ID").val(rule.CATEGORY_ID || 0);
            $("#PR_SUBCATEGORY_ID").val(rule.SUBCATEGORY_ID || 0);
            $("#PR_PRICING_ID").html(productOptions(rule.PRICING_ID || 0)).val(rule.PRICING_ID || 0);
            $("#PR_DISCOUNT_TYPE").val(rule.DISCOUNT_TYPE || "PERCENTAGE");
            $("#PR_DISCOUNT_VALUE").val(rule.DISCOUNT_VALUE || 0);
            $("#PR_START_TIME").val(rule.START_TIME || "00:00");
            $("#PR_END_TIME").val(rule.END_TIME || "23:59");
            const days = daysArray(rule.DAYS_OF_WEEK);
            $("#PR_DAYS_OF_WEEK").val(days);
            syncDayPillsUI(days);
            $("#PR_DELIVERY_MODE").val(rule.DELIVERY_MODE || "ALL");
            $("#PR_SORT_ORDER").val(rule.SORT_ORDER || 0);
            toggleApplyOnFields();
            updatePriceRuleItemId();
        } else {
            updateRulePreview();
        }
        modal.show();
    };

    const save_price_rule = () => {
        const name = ($("#PR_RULE_NAME").val() || "").trim();
        const value = floatVal($("#PR_DISCOUNT_VALUE").val());
        if (!name) {
            notifyError("Rule name is required.", "Validation");
            return;
        }
        if (value <= 0) {
            notifyError("Rule value must be greater than zero.", "Validation");
            return;
        }
        const data = $("#price_rule_form").serializeArray().filter(field => field.name !== "DAYS_OF_WEEK[]");
        data.push({name: "DAYS_OF_WEEK", value: ($("#PR_DAYS_OF_WEEK").val() || allDays).join(",")});
        $("#submit_price_rule_form_btn").prop("disabled", true).html('<i class="ti ti-loader animate-spin me-1"></i>Saving...');
        $.ajax({
            url: "/api/rms_order/save_price_rule",
            type: "POST",
            data: $.param(data),
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                if (intVal(json.SUCCESS) > 0) {
                    notifySuccess("Price rule saved successfully.");
                    bootstrap.Modal.getOrCreateInstance(document.getElementById("price_rule_modal")).hide();
                    load_price_rules();
                } else {
                    notifyError(json.MESSAGE || json.MASSAGE || "Price rule save failed.");
                }
            },
            error: () => notifyError("Price rule save failed."),
            complete: () => $("#submit_price_rule_form_btn").prop("disabled", false).html('<i class="ti ti-check me-1"></i>Save Rule')
        });
    };

    const delete_price_rule = (id) => {
        Swal.fire({
            title: "Delete price rule?",
            text: "This action cannot be undone.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes, Delete",
            cancelButtonText: "Cancel",
            confirmButtonColor: "#ef4444",
            cancelButtonColor: "#64748b"
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }
            $.ajax({
                url: "/api/rms_order/delete_price_rule",
                type: "POST",
                data: {ID: id},
                headers: rmsHeaders(),
                success: (resp) => {
                    const json = parseApiResponse(resp);
                    if (intVal(json.SUCCESS) > 0) {
                        notifySuccess("Price rule deleted successfully.");
                        load_price_rules();
                    } else {
                        notifyError(json.MESSAGE || json.MASSAGE || "Price rule delete failed.");
                    }
                },
                error: () => notifyError("Price rule delete failed.")
            });
        });
    };

    window.open_price_rule_modal = open_price_rule_modal;
    window.delete_price_rule = delete_price_rule;

    $(document).ready(() => {
        populateCategoryFilterOptions();
        $("#PR_PRICING_ID").html(productOptions(0));
        load_price_rules();
        $(document).on("click", "#top_add_rule_btn, #hero_add_rule_btn, #add_new_price_rule_btn", () => open_price_rule_modal(0));
        $(document).on("click", "#refresh_price_rules_btn", load_price_rules);
        $(document).on("click", "[data-preset]", function () {
            applyPreset($(this).data("preset"));
        });
        $(document).on("click", ".rms-day-pill", function () {
            const day = $(this).attr("data-day");
            let current = $("#PR_DAYS_OF_WEEK").val() || [];
            if (current.includes(day)) {
                current = current.filter(d => d !== day);
            } else {
                current.push(day);
            }
            $("#PR_DAYS_OF_WEEK").val(current);
            syncDayPillsUI(current);
            updateRulePreview();
        });
        $(document).on("input", "#price_rule_search", function () {
            priceRuleSearch = normalizeSearch($(this).val());
            render_price_rules();
        });
        $(document).on("change", "#price_rule_category_filter", function () {
            priceRuleCategoryFilter = $(this).val() || "ALL";
            render_price_rules();
        });
        $(document).on("change", "#price_rule_mode_filter", function () {
            priceRuleModeFilter = $(this).val() || "ALL";
            render_price_rules();
        });
        $(document).on("change", "#price_rule_type_filter", function () {
            priceRuleTypeFilter = $(this).val() || "ALL";
            render_price_rules();
        });
        $(document).on("change", "#price_rule_day_filter", function () {
            priceRuleDayFilter = $(this).val() || "TODAY";
            render_price_rules();
        });
        $(document).on("change", "#PR_APPLY_ON", toggleApplyOnFields);
        $(document).on("change", "#PR_PRICING_ID", updatePriceRuleItemId);
        $(document).on("change", "#PR_CATEGORY_ID, #PR_SUBCATEGORY_ID", updateRulePreview);
        $(document).on("input change", "#PR_RULE_NAME, #PR_APPLY_ON, #PR_CATEGORY_ID, #PR_SUBCATEGORY_ID, #PR_PRICING_ID, #PR_DISCOUNT_TYPE, #PR_DISCOUNT_VALUE, #PR_START_TIME, #PR_END_TIME, #PR_DAYS_OF_WEEK, #PR_DELIVERY_MODE, #PR_SORT_ORDER", updateRulePreview);
        $(document).on("click", "#submit_price_rule_form_btn", save_price_rule);
    });
</script>

