<?php
require view_path . "/global/head.php";

$products = isset($data["products"]) && is_array($data["products"]) ? $data["products"] : array();
$categories = isset($data["categories"]) && is_array($data["categories"]) ? $data["categories"] : array();
$subcategories = isset($data["subcategories"]) && is_array($data["subcategories"]) ? $data["subcategories"] : array();
$customerGroups = isset($data["customerGroups"]) && is_array($data["customerGroups"]) ? $data["customerGroups"] : array();

$productJson = json_encode($products, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$categoryJson = json_encode($categories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$subcategoryJson = json_encode($subcategories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$customerGroupJson = json_encode($customerGroups, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$userAccess = strtoupper(Session::getUserAccess());
?>
<link rel="stylesheet" href="/assets/css/rms-module.css">
<style>
    :root {
        --scheme-primary: #4f46e5;
        --scheme-primary-dark: #3730a3;
        --scheme-bg: #f8fafc;
        --scheme-card-radius: 16px;
    }
    .rms-scheme-shell {
        background: #f4f6fb;
        min-height: 100vh;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .rms-scheme-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 45%, #4338ca 100%);
        border-radius: var(--scheme-card-radius);
        color: #ffffff !important;
        padding: 28px 32px;
        box-shadow: 0 12px 30px -8px rgba(30, 27, 75, 0.35);
        margin-bottom: 22px;
        position: relative;
        overflow: hidden;
    }
    .rms-scheme-hero::before {
        content: '';
        position: absolute;
        top: -60%;
        right: -8%;
        width: 420px;
        height: 420px;
        background: radial-gradient(circle, rgba(165, 180, 252, 0.28) 0%, transparent 70%);
        pointer-events: none;
    }
    .rms-scheme-hero .hero-tag {
        background: rgba(255, 255, 255, 0.12);
        backdrop-filter: blur(8px);
        color: #c7d2fe !important;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        padding: 4px 12px;
        border-radius: 20px;
        border: 1px solid rgba(255, 255, 255, 0.18);
        margin-bottom: 8px;
        display: inline-block;
    }
    .rms-scheme-hero h2 {
        color: #ffffff !important;
        font-weight: 800;
        letter-spacing: -0.02em;
        margin-bottom: 8px;
        font-size: 26px;
    }
    .rms-scheme-hero p {
        color: rgba(255, 255, 255, 0.88) !important;
        font-size: 14px;
        margin-bottom: 0;
        max-width: 720px;
        line-height: 1.55;
    }
    .rms-scheme-metrics {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 22px;
    }
    .rms-scheme-metric {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: var(--scheme-card-radius);
        padding: 18px 20px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 102px;
    }
    .rms-scheme-metric:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px -6px rgba(0, 0, 0, 0.08);
        border-color: #cbd5e1;
    }
    .rms-scheme-metric-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .rms-scheme-metric .label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.6px;
    }
    .rms-scheme-metric-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }
    .rms-scheme-metric .value {
        font-size: 26px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
        margin-top: 10px;
    }
    .rms-scheme-panel {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: var(--scheme-card-radius);
        box-shadow: 0 6px 20px rgba(0,0,0,0.03);
        padding: 24px;
    }
    .rms-price-presets {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
        padding: 14px 18px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
    }
    .rms-price-presets-title {
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-right: 6px;
    }
    .btn-preset {
        font-size: 12px;
        font-weight: 600;
        color: #334155;
        padding: 6px 14px;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
    }
    .btn-preset i {
        font-size: 14px;
    }
    .code-chip {
        font-family: 'JetBrains Mono', 'Fira Code', monospace;
        font-size: 11.5px;
        font-weight: 700;
        background: #eef2ff;
        color: #4338ca;
        padding: 3px 8px;
        border-radius: 6px;
        border: 1px solid #c7d2fe;
    }
    .scheme-filters-bar {
        display: flex !important;
        align-items: center !important;
        flex-wrap: nowrap !important;
        gap: 12px !important;
        width: 100% !important;
    }
    .scheme-search-wrap {
        position: relative !important;
        flex: 1 1 300px !important;
        min-width: 220px !important;
        max-width: 380px !important;
    }
    .scheme-search-wrap .search-icon {
        position: absolute !important;
        left: 14px !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        color: #94a3b8 !important;
        font-size: 15px !important;
        pointer-events: none !important;
        z-index: 2 !important;
    }
    .scheme-search-wrap .form-control {
        padding-left: 38px !important;
        border-radius: 10px !important;
        border: 1px solid #cbd5e1 !important;
        font-size: 13px !important;
        height: 40px !important;
        background-color: #ffffff !important;
        box-shadow: none !important;
    }
    .scheme-filter-select {
        flex: 0 0 210px !important;
        width: 210px !important;
        min-width: 180px !important;
        max-width: 220px !important;
        border-radius: 10px !important;
        border: 1px solid #cbd5e1 !important;
        font-size: 13px !important;
        height: 40px !important;
        background-color: #ffffff !important;
        cursor: pointer !important;
    }
    .rules-repeater-table {
        border-radius: 10px;
        overflow: hidden;
    }
    .rules-repeater-table thead th {
        background: #f1f5f9;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 10px 12px;
    }
    .rules-repeater-table tbody tr {
        transition: background 0.15s ease;
    }
    .rules-repeater-table tbody tr:hover {
        background: #f8fafc;
    }
    .rules-repeater-table input.form-control, .rules-repeater-table select.form-select {
        font-size: 13px;
        padding: 5px 8px;
        height: 36px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
    }
</style>

<div class="page-wrapper rms-module-shell rms-scheme-shell">
    <div class="content">
        <div class="page-header rms-module-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Pricing Schemes & Category Rules</h4>
                    <h6>Manage pricing schemes and multiple category discount rules under each scheme</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li><a href="/order/dashboard" data-bs-toggle="tooltip" title="Dashboard"><i class="ti ti-layout-dashboard"></i></a></li>
                <li><a href="/order/control" data-bs-toggle="tooltip" title="Control Center"><i class="ti ti-apps"></i></a></li>
                <li><a href="javascript:void(0);" id="top_add_scheme_btn" data-bs-toggle="tooltip" title="Create Scheme"><i class="ti ti-plus"></i></a></li>
            </ul>
        </div>

        <div class="rms-module-hero rms-scheme-hero">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <span class="hero-tag"><i class="ti ti-tags me-1"></i>Pricing Scheme Engine</span>
                    <h2 class="mb-2">Create & Manage Pricing Schemes</h2>
                    <p>Configure pricing scheme headers with multiple category discount rules, custom rate markups, validity schedules, and order mode linkages.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="/order/control" class="btn btn-light me-2 fw-semibold"><i class="ti ti-arrow-left me-1"></i>Control Center</a>
                    <button type="button" class="btn btn-primary fw-semibold shadow-sm" id="hero_add_scheme_btn"><i class="ti ti-plus me-1"></i>Create Pricing Scheme</button>
                </div>
            </div>
        </div>

        <div class="rms-module-metrics rms-scheme-metrics" style="--rms-metric-columns: 4;">
            <div class="rms-module-metric rms-scheme-metric">
                <div class="rms-scheme-metric-top">
                    <div class="label">Total Schemes</div>
                    <div class="rms-scheme-metric-icon bg-indigo-subtle text-indigo"><i class="ti ti-tags"></i></div>
                </div>
                <div class="value" id="metric_total_schemes">0</div>
            </div>
            <div class="rms-module-metric rms-scheme-metric">
                <div class="rms-scheme-metric-top">
                    <div class="label">Active Schemes</div>
                    <div class="rms-scheme-metric-icon bg-success-subtle text-success"><i class="ti ti-circle-check"></i></div>
                </div>
                <div class="value" id="metric_active_schemes">0</div>
            </div>
            <div class="rms-module-metric rms-scheme-metric">
                <div class="rms-scheme-metric-top">
                    <div class="label">Pending Review</div>
                    <div class="rms-scheme-metric-icon bg-warning-subtle text-warning-emphasis"><i class="ti ti-clock-check"></i></div>
                </div>
                <div class="value" id="metric_pending_schemes">0</div>
            </div>
            <div class="rms-module-metric rms-scheme-metric">
                <div class="rms-scheme-metric-top">
                    <div class="label">Draft Schemes</div>
                    <div class="rms-scheme-metric-icon bg-secondary-subtle text-secondary"><i class="ti ti-file-text"></i></div>
                </div>
                <div class="value" id="metric_draft_schemes">0</div>
            </div>
        </div>

        <div class="rms-module-panel rms-module-panel-pad rms-scheme-panel">
            <div class="rms-price-presets">
                <span class="rms-price-presets-title"><i class="ti ti-bolt me-1 text-warning"></i>Quick Creation Templates:</span>
                <button type="button" class="btn-preset rms-outline-button" data-template="wholesale"><i class="ti ti-building-store text-indigo"></i>Wholesale Tier A (15% Off)</button>
                <button type="button" class="btn-preset rms-outline-button" data-template="promo"><i class="ti ti-discount-2 text-primary"></i>Summer Promo (25% Off)</button>
                <button type="button" class="btn-preset rms-outline-button" data-template="cost_plus"><i class="ti ti-calculator text-success"></i>Cost-Plus Markup (12%)</button>
                <button type="button" class="btn-preset rms-outline-button" data-template="fixed_lunch"><i class="ti ti-salad text-warning-emphasis"></i>Fixed Lunch Special (Rs. 199)</button>
            </div>

            <div class="scheme-filters-bar mb-3">
                <div class="scheme-search-wrap">
                    <span class="search-icon"><i class="ti ti-search"></i></span>
                    <input type="search" class="form-control" id="scheme_search" placeholder="Search scheme code or name...">
                </div>
                <select class="form-select scheme-filter-select" id="scheme_status_filter">
                    <option value="ALL">All Statuses</option>
                    <option value="ACTIVE">Active</option>
                    <option value="PENDING_REVIEW">Pending Review</option>
                    <option value="DRAFT">Draft</option>
                    <option value="ARCHIVED">Archived</option>
                </select>
                <select class="form-select scheme-filter-select" id="scheme_method_filter">
                    <option value="ALL">All Calculation Methods</option>
                    <option value="PERCENTAGE_BASE">% Off Base Selling Price</option>
                    <option value="PERCENTAGE_MRP">% Off MRP</option>
                    <option value="COST_PLUS">Cost-Plus (Markup over Cost)</option>
                    <option value="FIXED_PRICE">Fixed Price Override</option>
                </select>
            </div>

            <div class="table-responsive">
                <table class="table rms-module-table align-middle" id="schemes_table">
                    <thead>
                        <tr>
                            <th>Code & Scheme Name</th>
                            <th>Calculation Method</th>
                            <th class="text-center">Fallback Rate</th>
                            <th class="text-center">Category Rules</th>
                            <th>Validity & Schedule</th>
                            <th>Target Scope</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody><tr><td colspan="8" class="text-center py-4 text-muted"><i class="ti ti-loader animate-spin me-2 fs-18"></i>Loading pricing schemes...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<!-- Modal: Create / Edit Pricing Scheme -->
<div class="modal fade" id="pricing_scheme_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-0 rounded-4">
            <div class="modal-header bg-indigo text-white py-3 px-4">
                <h5 class="modal-title d-flex align-items-center text-white fw-bold" id="pricing_scheme_modal_title">
                    <i class="ti ti-tags me-2 fs-20"></i>Create Pricing Scheme
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="pricing_scheme_form">
                    <input type="hidden" name="ID" id="SCH_ID" value="0">
                    <input type="hidden" name="CUSTOMER_GROUP_ID" id="SCH_CUSTOMER_GROUP_ID" value="0">
                    <input type="hidden" name="SORT_ORDER" id="SCH_SORT_ORDER" value="0">

                    <!-- Section 1: Scheme Header Details -->
                    <div class="card border-0 shadow-sm bg-light p-3.5 mb-4 rounded-3">
                        <h6 class="fw-bold text-dark mb-3"><i class="ti ti-file-description text-primary me-1"></i>Scheme Header Details (RMS_PRICING_SCHEMES)</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark fs-13">Scheme Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="SCHEME_NAME" id="SCH_SCHEME_NAME" placeholder="e.g. Diwali Special Festival Discount">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark fs-13">Scheme Code <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="SCHEME_CODE" id="SCH_SCHEME_CODE" placeholder="e.g. SCH-DIWALI-2026">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark fs-13">Calculation Method</label>
                                <select class="form-select" name="CALCULATION_METHOD" id="SCH_CALCULATION_METHOD">
                                    <option value="PERCENTAGE_BASE">Percentage Discount off Base Selling Price (% Off)</option>
                                    <option value="PERCENTAGE_MRP">Percentage Discount off MRP (% Off MRP)</option>
                                    <option value="COST_PLUS">Cost-Plus Markup (Markup % over Landing Cost)</option>
                                    <option value="FIXED_PRICE">Fixed Price Override (Flat Item Price)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark fs-13">Default Storewide Rate / Fallback <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" class="form-control" name="FALLBACK_DISCOUNT" id="SCH_FALLBACK_DISCOUNT" value="5.00">
                                    <span class="input-group-text fw-bold text-dark" id="rate_unit_label">% Off</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark fs-13">Order Mode Linkage</label>
                                <select class="form-select" name="DELIVERY_MODE" id="SCH_DELIVERY_MODE">
                                    <option value="ALL">All Order Modes</option>
                                    <option value="DINE_IN">Dine In Only</option>
                                    <option value="TAKEAWAY">Takeaway Only</option>
                                    <option value="DELIVERY">Delivery Only</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark fs-13">Validity Type</label>
                                <select class="form-select" name="VALIDITY_TYPE" id="SCH_VALIDITY_TYPE">
                                    <option value="PERMANENT">Permanent / Standard Tier (No Expiration)</option>
                                    <option value="DATE_BOUND">Date-Bound (Promotional Offer)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark fs-13">Target Status</label>
                                <select class="form-select" name="STATUS" id="SCH_STATUS">
                                    <option value="ACTIVE">Active (Live in billing & sales)</option>
                                    <option value="DRAFT">Draft (Not active on sales screen)</option>
                                    <option value="PENDING_REVIEW">Pending Review (Sent for sign-off)</option>
                                </select>
                            </div>
                            <div class="col-md-6 date-bound-field" style="display:none;">
                                <label class="form-label fw-semibold text-dark fs-13">Start Date</label>
                                <input type="date" class="form-control" name="START_DATE" id="SCH_START_DATE">
                            </div>
                            <div class="col-md-6 date-bound-field" style="display:none;">
                                <label class="form-label fw-semibold text-dark fs-13">End Date</label>
                                <input type="date" class="form-control" name="END_DATE" id="SCH_END_DATE">
                            </div>
                            <div class="col-12" id="approval_notes_wrap" style="display:none;">
                                <label class="form-label fw-semibold text-dark fs-13">Manager Approval / Rejection Notes</label>
                                <textarea class="form-control" name="APPROVAL_NOTES" id="SCH_APPROVAL_NOTES" rows="2" placeholder="Notes explaining approval or changes required..."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Multiple Category Scheme Rules Table -->
                    <div class="card border-0 shadow-sm p-3.5 mb-2 rounded-3">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h6 class="fw-bold text-dark mb-1"><i class="ti ti-folders text-indigo me-1.5 fs-18"></i>Category Scheme Rules (RMS_PRICING_SCHEME_RULES)</h6>
                                <p class="small text-muted mb-0">Configure multiple category-specific rules under this scheme. Unassigned categories will use the default storewide rate.</p>
                            </div>
                            <button type="button" class="btn btn-sm btn-indigo fw-semibold shadow-sm" id="btn_add_category_rule_row"><i class="ti ti-plus me-1"></i>Add Category Rule</button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle rules-repeater-table mb-0" id="category_rules_table">
                                <thead>
                                    <tr>
                                        <th>Target Category</th>
                                        <th style="width: 200px;">Discount Type</th>
                                        <th style="width: 140px;">Rate / Value</th>
                                        <th style="width: 150px;">Min Margin Floor %</th>
                                        <th style="width: 120px;" class="text-center">Apply Subcats</th>
                                        <th style="width: 60px;" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="category_rules_tbody">
                                    <!-- Dynamic Category Rule Rows -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer bg-light px-4 py-3 d-flex justify-content-between">
                <div>
                    <button type="button" class="btn btn-outline-secondary rounded-2" data-bs-dismiss="modal"><i class="ti ti-x me-1"></i>Cancel</button>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-danger rounded-2 fw-semibold d-none" id="btn_reject_scheme"><i class="ti ti-circle-x me-1"></i>Reject</button>
                    <button type="button" class="btn btn-success rounded-2 fw-semibold d-none" id="btn_approve_scheme"><i class="ti ti-check me-1"></i>Approve</button>
                    <button type="button" class="btn btn-primary rounded-2 fw-semibold shadow-sm" id="submit_pricing_scheme_btn"><i class="ti ti-device-floppy me-1"></i>Save Pricing Scheme</button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let productMaster = <?= $productJson ? $productJson : "[]" ?>;
    let categoryMaster = <?= $categoryJson ? $categoryJson : "[]" ?>;
    let subcategoryMaster = <?= $subcategoryJson ? $subcategoryJson : "[]" ?>;
    let customerGroupMaster = <?= $customerGroupJson ? $customerGroupJson : "[]" ?>;
    let schemesList = [];
    let currentUserAccess = "<?= $userAccess ?>";

    const rmsHeaders = () => ({
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        });

    const parseApiResponse = (resp) => {
        if (typeof resp === "object")
            return resp || {};
        try {
            return JSON.parse(resp || "{}");
        } catch (e) {
            return {};
        }
    };

    const notifySuccess = (msg) => typeof toastr !== "undefined" ? toastr.success(msg) : alert(msg);
    const notifyError = (msg) => typeof toastr !== "undefined" ? toastr.error(msg) : alert(msg);

    const auto_generate_scheme_code = () => {
        const simpleName = ($("#SCH_SCHEME_NAME").val() || "").trim();
        const currentCode = ($("#SCH_SCHEME_CODE").val() || "").trim();
        if (simpleName && (!currentCode || currentCode.startsWith("SCH-"))) {
            const clean = simpleName.toUpperCase().replace(/[^A-Z0-9]/g, "-").replace(/-+/g, "-").substring(0, 16);
            $("#SCH_SCHEME_CODE").val("SCH-" + clean);
        }
    };

    const build_category_options_html = (selectedId = 0) => {
        let opts = `<option value="0">All Categories (Storewide Default)</option>`;
        if (Array.isArray(categoryMaster)) {
            categoryMaster.forEach(cat => {
                const sel = parseInt(cat.ID) === parseInt(selectedId) ? 'selected' : '';
                opts += `<option value="${cat.ID}" ${sel}>${cat.NAME}</option>`;
            });
        }
        return opts;
    };

    const add_category_rule_row = (rule = null) => {
        const catId = rule ? parseInt(rule.CATEGORY_ID || 0) : 0;
        const discType = rule ? (rule.DISCOUNT_TYPE || "PERCENTAGE") : "PERCENTAGE";
        const discVal = rule ? parseFloat(rule.DISCOUNT_VALUE || 0) : 10.00;
        const minMargin = rule ? parseFloat(rule.MIN_MARGIN_FLOOR || 0) : 5.00;
        const applySub = rule ? (parseInt(rule.APPLY_TO_SUBCATS) > 0) : true;

        const rowHtml = `<tr>
            <td>
                <select class="form-select rule-cat-id">
                    ${build_category_options_html(catId)}
                </select>
            </td>
            <td>
                <select class="form-select rule-disc-type">
                    <option value="PERCENTAGE" ${discType === 'PERCENTAGE' ? 'selected' : ''}>Percentage (%)</option>
                    <option value="AMOUNT" ${discType === 'AMOUNT' ? 'selected' : ''}>Amount Off (Rs)</option>
                    <option value="COST_PLUS" ${discType === 'COST_PLUS' ? 'selected' : ''}>Cost-Plus Markup</option>
                    <option value="FIXED_PRICE" ${discType === 'FIXED_PRICE' ? 'selected' : ''}>Fixed Price (Rs)</option>
                </select>
            </td>
            <td><input type="number" step="0.01" min="0" class="form-control rule-disc-val" value="${discVal.toFixed(2)}"></td>
            <td><input type="number" step="0.01" min="0" class="form-control rule-min-margin" value="${minMargin.toFixed(2)}"></td>
            <td class="text-center"><input type="checkbox" class="form-check-input rule-apply-subcats" ${applySub ? 'checked' : ''}></td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-icon btn-light text-danger remove-rule-row"><i class="ti ti-trash"></i></button></td>
        </tr>`;

        $("#category_rules_tbody").append(rowHtml);
    };

    const render_modal_rules_table = (rules = []) => {
        $("#category_rules_tbody").empty();
        if (Array.isArray(rules) && rules.length > 0) {
            rules.forEach(r => add_category_rule_row(r));
        } else {
            add_category_rule_row(null);
    }
    };

    const load_schemes = () => {
        $("#schemes_table tbody").html(`<tr><td colspan="8" class="text-center py-4 text-muted"><i class="ti ti-loader animate-spin me-2 fs-18"></i>Loading pricing schemes...</td></tr>`);
        $.ajax({
            url: "/api/rms_order/get_pricing_schemes",
            type: "GET",
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                schemesList = json.SUCCESS > 0 ? (json.RS || []) : [];
                render_schemes();
            },
            error: () => {
                $("#schemes_table tbody").html(`<tr><td colspan="8" class="text-center py-4 text-danger"><i class="ti ti-alert-circle me-1"></i>Unable to load pricing schemes.</td></tr>`);
            }
        });
    };

    const render_schemes = () => {
        const search = ($("#scheme_search").val() || "").toLowerCase();
        const statusFilter = $("#scheme_status_filter").val() || "ALL";
        const methodFilter = $("#scheme_method_filter").val() || "ALL";

        let activeCount = 0, pendingCount = 0, draftCount = 0;
        schemesList.forEach(s => {
            const st = (s.STATUS || "DRAFT").toUpperCase();
            if (st === "ACTIVE")
                activeCount++;
            if (st === "PENDING_REVIEW")
                pendingCount++;
            if (st === "DRAFT")
                draftCount++;
        });

        $("#metric_total_schemes").text(schemesList.length);
        $("#metric_active_schemes").text(activeCount);
        $("#metric_pending_schemes").text(pendingCount);
        $("#metric_draft_schemes").text(draftCount);

        const filtered = schemesList.filter(s => {
            const code = (s.SCHEME_CODE || "").toLowerCase();
            const name = (s.SCHEME_NAME || "").toLowerCase();
            const st = (s.STATUS || "DRAFT").toUpperCase();
            const method = (s.CALCULATION_METHOD || "PERCENTAGE_BASE").toUpperCase();

            if (search && !code.includes(search) && !name.includes(search))
                return false;
            if (statusFilter !== "ALL" && st !== statusFilter)
                return false;
            if (methodFilter !== "ALL" && method !== methodFilter)
                return false;
            return true;
        });

        if (!filtered.length) {
            $("#schemes_table tbody").html(`<tr><td colspan="8" class="text-center py-4 text-muted"><i class="ti ti-tags-off me-1 fs-20 d-block mb-1"></i>No pricing schemes match your filter.</td></tr>`);
            return;
        }

        const methodMap = {
            PERCENTAGE_BASE: "% Off Base Price",
            PERCENTAGE_MRP: "% Off MRP",
            COST_PLUS: "Cost-Plus Markup",
            FIXED_PRICE: "Fixed Price Override"
        };

        const isManager = ["ADMIN", "MANAGER", "OWNER"].includes(currentUserAccess);

        const html = filtered.map(s => {
            const st = (s.STATUS || "DRAFT").toUpperCase();
            let badge = `<span class="badge bg-secondary-subtle text-secondary px-2.5 py-1 rounded-pill">Draft</span>`;
            if (st === "ACTIVE")
                badge = `<span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill"><i class="ti ti-circle-check me-1"></i>Active</span>`;
            if (st === "PENDING_REVIEW")
                badge = `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1 rounded-pill"><i class="ti ti-clock-check me-1"></i>Pending Review</span>`;
            if (st === "ARCHIVED")
                badge = `<span class="badge bg-dark-subtle text-dark border px-2.5 py-1 rounded-pill">Archived</span>`;

            let approveBtn = "";
            if (st === "PENDING_REVIEW" && isManager) {
                approveBtn = `<li><a href="javascript:void(0);" class="dropdown-item py-2 text-success" onclick="quick_approve_scheme(${s.ID}, 'APPROVE')"><i class="ti ti-check me-2"></i>Approve Scheme</a></li>`;
            }

            const valDisplay = parseFloat(s.FALLBACK_DISCOUNT || s.MAX_DISCOUNT_PERCENT || 0).toFixed(2);
            let unitLabel = "%";
            if (s.CALCULATION_METHOD === "FIXED_PRICE")
                unitLabel = "Rs.";

            const rulesBadge = `<span class="badge bg-indigo-subtle text-indigo border border-indigo-subtle px-2.5 py-1 rounded-pill"><i class="ti ti-folders me-1"></i>${s.RULES_COUNT || 0} Category Rules</span>`;

            return `<tr>
                <td>
                    <div class="fw-bold text-dark fs-14">${s.SCHEME_NAME}</div>
                    <div class="mt-0.5"><span class="code-chip">${s.SCHEME_CODE}</span></div>
                </td>
                <td><span class="badge bg-light text-dark border px-2.5 py-1 fs-12">${methodMap[s.CALCULATION_METHOD] || s.CALCULATION_METHOD}</span></td>
                <td class="text-center"><span class="fw-bold text-indigo fs-14">${valDisplay} ${unitLabel}</span></td>
                <td class="text-center">${rulesBadge}</td>
                <td>
                    <div class="fw-semibold text-dark fs-13">${s.VALIDITY_TYPE === 'DATE_BOUND' ? (s.START_DATE || '') + ' to ' + (s.END_DATE || '') : 'Permanent Tier'}</div>
                    <div class="small text-muted mt-0.5"><i class="ti ti-clock me-1"></i>${s.START_TIME || '00:00'} - ${s.END_TIME || '23:59'}</div>
                </td>
                <td><span class="badge bg-light text-dark border px-2.5 py-1 fs-12 rounded-pill"><i class="ti ti-building-store me-1"></i>${s.DELIVERY_MODE || 'ALL'}</span></td>
                <td>${badge}</td>
                <td class="text-center">
                    <div class="dropdown">
                        <a href="javascript:void(0);" class="btn btn-sm btn-icon btn-outline-secondary rms-outline-button" data-bs-toggle="dropdown" aria-label="Pricing scheme actions"><i class="ti ti-dots-vertical"></i></a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                            <li><a href="javascript:void(0);" class="dropdown-item py-2" onclick="open_scheme_modal(${s.ID})"><i class="ti ti-edit me-2 text-primary"></i>Configure Scheme</a></li>
                            ${approveBtn}
                            <li><hr class="dropdown-divider my-1"></li>
                            <li><a href="javascript:void(0);" class="dropdown-item py-2 text-danger" onclick="delete_scheme(${s.ID})"><i class="ti ti-trash me-2"></i>Archive Scheme</a></li>
                        </ul>
                    </div>
                </td>
            </tr>`;
        }).join("");
        $("#schemes_table tbody").html(html);
    };

    const collect_matrix_rules_json = () => {
        const rules = [];
        $("#category_rules_tbody tr").each(function () {
            const $row = $(this);
            const catId = parseInt($row.find(".rule-cat-id").val() || 0);
            const discType = $row.find(".rule-disc-type").val() || "PERCENTAGE";
            const discVal = parseFloat($row.find(".rule-disc-val").val() || 0);
            const minMargin = parseFloat($row.find(".rule-min-margin").val() || 0);
            const applySub = $row.find(".rule-apply-subcats").is(":checked") ? 1 : 0;

            if (catId > 0 || discVal > 0) {
                rules.push({
                    APPLY_ON: "CATEGORY",
                    CATEGORY_ID: catId,
                    SUBCATEGORY_ID: 0,
                    PRICING_ID: 0,
                    ITEM_ID: 0,
                    BRAND_NAME: "",
                    DISCOUNT_TYPE: discType,
                    DISCOUNT_VALUE: discVal,
                    MIN_MARGIN_FLOOR: minMargin,
                    APPLY_TO_SUBCATS: applySub,
                    MIN_QTY_SLAB: 1
                });
            }
        });
        return JSON.stringify(rules);
    };

    const open_scheme_modal = (id = 0) => {
        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById("pricing_scheme_modal"));
        $("#pricing_scheme_form")[0].reset();
        $("#SCH_ID").val(0);
        $("#SCH_STATUS").val("ACTIVE");
        $("#SCH_VALIDITY_TYPE").val("PERMANENT");
        $(".date-bound-field").hide();
        $("#btn_approve_scheme, #btn_reject_scheme, #approval_notes_wrap").addClass("d-none");
        render_modal_rules_table([]);

        if (id > 0) {
            $("#pricing_scheme_modal_title").html('<i class="ti ti-edit me-2"></i>Configure Pricing Scheme');
            $.ajax({
                url: "/api/rms_order/get_pricing_scheme_details?ID=" + id,
                type: "GET",
                headers: rmsHeaders(),
                success: (resp) => {
                    const json = parseApiResponse(resp);
                    if (json.SUCCESS > 0 && json.HEADER) {
                        const h = json.HEADER;
                        $("#SCH_ID").val(h.ID);
                        $("#SCH_SCHEME_CODE").val(h.SCHEME_CODE);
                        $("#SCH_SCHEME_NAME").val(h.SCHEME_NAME);
                        $("#SCH_CALCULATION_METHOD").val(h.CALCULATION_METHOD);
                        $("#SCH_VALIDITY_TYPE").val(h.VALIDITY_TYPE);
                        if (h.VALIDITY_TYPE === "DATE_BOUND")
                            $(".date-bound-field").show();
                        $("#SCH_START_DATE").val(h.START_DATE);
                        $("#SCH_END_DATE").val(h.END_DATE);
                        $("#SCH_START_TIME").val(h.START_TIME || "00:00");
                        $("#SCH_END_TIME").val(h.END_TIME || "23:59");
                        $("#SCH_FALLBACK_DISCOUNT").val(h.FALLBACK_DISCOUNT || 5.00);
                        $("#SCH_STATUS").val(h.STATUS || "ACTIVE");
                        $("#SCH_DELIVERY_MODE").val(h.DELIVERY_MODE || "ALL");
                        $("#SCH_VISIBILITY_SCOPE").val(h.VISIBILITY_SCOPE || "OPEN_SELECTION");
                        $("#SCH_SORT_ORDER").val(h.SORT_ORDER || 0);

                        render_modal_rules_table(json.RULES || []);

                        const isManager = ["ADMIN", "MANAGER", "OWNER"].includes(currentUserAccess);
                        if (h.STATUS === "PENDING_REVIEW" && isManager) {
                            $("#btn_approve_scheme, #btn_reject_scheme, #approval_notes_wrap").removeClass("d-none");
                        }

                        modal.show();
                    }
                }
            });
        } else {
            $("#pricing_scheme_modal_title").html('<i class="ti ti-plus me-2"></i>Create Pricing Scheme');
            modal.show();
    }
    };

    const applyPresetTemplate = (type) => {
        open_scheme_modal(0);
        const templates = {
            wholesale: {CODE: "SCH-WHOLESALE-A", NAME: "Wholesale Tier A Standard", METHOD: "PERCENTAGE_BASE", FALLBACK: 15.00},
            promo: {CODE: "SCH-SUMMER-2026", NAME: "Summer Promo Clearance", METHOD: "PERCENTAGE_BASE", FALLBACK: 25.00},
            cost_plus: {CODE: "SCH-TRADE-PRO", NAME: "Trade Pro Cost-Plus Markup", METHOD: "COST_PLUS", FALLBACK: 12.00},
            fixed_lunch: {CODE: "SCH-LUNCH-FIXED", NAME: "Fixed Price Lunch Special", METHOD: "FIXED_PRICE", FALLBACK: 199.00}
        };
        const t = templates[type] || templates.wholesale;
        $("#SCH_SCHEME_CODE").val(t.CODE);
        $("#SCH_SCHEME_NAME").val(t.NAME);
        $("#SCH_CALCULATION_METHOD").val(t.METHOD);
        $("#SCH_FALLBACK_DISCOUNT").val(t.FALLBACK.toFixed(2));
    };

    const save_scheme = () => {
        const name = ($("#SCH_SCHEME_NAME").val() || "").trim();
        if (!name) {
            notifyError("Scheme Name is required.");
            return;
        }

        const data = $("#pricing_scheme_form").serializeArray();
        data.push({name: "RULES_JSON", value: collect_matrix_rules_json()});

        $("#submit_pricing_scheme_btn").prop("disabled", true).html('<i class="ti ti-loader animate-spin me-1"></i>Saving...');
        $.ajax({
            url: "/api/rms_order/save_pricing_scheme",
            type: "POST",
            data: $.param(data),
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                if (json.SUCCESS > 0) {
                    if (json.STATUS === "PENDING_REVIEW") {
                        notifySuccess("Scheme saved and sent to Manager for review!");
                    } else {
                        notifySuccess("Pricing scheme saved successfully!");
                    }
                    bootstrap.Modal.getOrCreateInstance(document.getElementById("pricing_scheme_modal")).hide();
                    load_schemes();
                } else {
                    notifyError(json.MESSAGE || json.MASSAGE || "Save scheme failed.");
                }
            },
            error: () => notifyError("Save scheme failed."),
            complete: () => $("#submit_pricing_scheme_btn").prop("disabled", false).html('<i class="ti ti-device-floppy me-1"></i>Save Pricing Scheme')
        });
    };

    const quick_approve_scheme = (id, action) => {
        $.ajax({
            url: "/api/rms_order/approve_pricing_scheme",
            type: "POST",
            data: {ID: id, ACTION: action, APPROVAL_NOTES: $("#SCH_APPROVAL_NOTES").val() || ""},
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                if (json.SUCCESS > 0) {
                    notifySuccess(action === "APPROVE" ? "Scheme Approved & Activated!" : "Scheme Rejected.");
                    bootstrap.Modal.getOrCreateInstance(document.getElementById("pricing_scheme_modal")).hide();
                    load_schemes();
                } else {
                    notifyError(json.MESSAGE || json.MASSAGE || "Action failed.");
                }
            }
        });
    };

    const delete_scheme = (id) => {
        if (!confirm("Archive this pricing scheme? It will be deactivated from active billing."))
            return;
        $.ajax({
            url: "/api/rms_order/delete_pricing_scheme",
            type: "POST",
            data: {ID: id},
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                if (json.SUCCESS > 0) {
                    notifySuccess("Pricing scheme archived successfully.");
                    load_schemes();
                } else {
                    notifyError("Delete failed.");
                }
            }
        });
    };

    window.open_scheme_modal = open_scheme_modal;
    window.quick_approve_scheme = quick_approve_scheme;
    window.delete_scheme = delete_scheme;

    $(document).ready(() => {
        load_schemes();

        $(document).on("click", "#top_add_scheme_btn, #hero_add_scheme_btn", () => open_scheme_modal(0));
        $(document).on("input", "#SCH_SCHEME_NAME", auto_generate_scheme_code);

        $(document).on("click", "#btn_add_category_rule_row", () => add_category_rule_row(null));
        $(document).on("click", ".remove-rule-row", function () {
            $(this).closest("tr").remove();
        });

        $(document).on("click", "[data-template]", function () {
            applyPresetTemplate($(this).data("template"));
        });

        $(document).on("change", "#SCH_VALIDITY_TYPE", function () {
            if ($(this).val() === "DATE_BOUND") {
                $(".date-bound-field").slideDown();
            } else {
                $(".date-bound-field").slideUp();
            }
        });

        $(document).on("change", "#SCH_CALCULATION_METHOD", function () {
            const m = $(this).val();
            let label = "% Off";
            if (m === "PERCENTAGE_MRP")
                label = "% Off MRP";
            if (m === "COST_PLUS")
                label = "% Markup";
            if (m === "FIXED_PRICE")
                label = "Rs. Flat Price";
            $("#rate_unit_label").text(label);
        });

        $(document).on("input change", "#scheme_search, #scheme_status_filter, #scheme_method_filter", render_schemes);
        $(document).on("click", "#submit_pricing_scheme_btn", save_scheme);
        $(document).on("click", "#btn_approve_scheme", () => quick_approve_scheme($("#SCH_ID").val(), "APPROVE"));
        $(document).on("click", "#btn_reject_scheme", () => quick_approve_scheme($("#SCH_ID").val(), "REJECT"));
    });
</script>
