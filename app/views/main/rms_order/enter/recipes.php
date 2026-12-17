<?php
require view_path . "/global/head.php";

$products = isset($data["products"]) && is_array($data["products"]) ? $data["products"] : array();
$productJson = json_encode($products, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>
<link rel="stylesheet" href="/assets/css/rms-module.css">
<style>
    .rms-recipes-shell {
        background: #f6f7fb;
        min-height: 100vh;
    }
    .rms-recipes-hero {
        background: #111827;
        color: #fff;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 14px;
    }
    .rms-recipes-hero p {
        color: rgba(255, 255, 255, .72);
        margin-bottom: 0;
    }
    .rms-recipes-metrics {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 14px;
    }
    .rms-recipes-metric {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 13px;
        min-height: 88px;
    }
    .rms-recipes-metric .label {
        color: #667085;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0;
    }
    .rms-recipes-metric .value {
        color: #111827;
        font-size: 23px;
        line-height: 1.2;
        font-weight: 800;
        margin-top: 8px;
    }
    .rms-recipes-panel {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
    }
    .rms-recipes-panel .nav-tabs {
        border-bottom: 1px solid #e5e7eb;
        padding: 10px 12px 0;
        gap: 4px;
    }
    .rms-recipes-panel .nav-link {
        color: #475467;
        border-radius: 8px 8px 0 0;
        font-weight: 700;
        white-space: nowrap;
    }
    .rms-recipes-panel .nav-link.active {
        color: #0f766e;
    }
    .rms-recipes-toolbar {
        display: flex;
        gap: 8px;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }
    .rms-recipes-toolbar .filters {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
    }
    .rms-recipes-toolbar .form-control,
    .rms-recipes-toolbar .form-select {
        min-width: 170px;
    }
    .rms-mini-summary {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 12px;
    }
    .rms-mini-summary > div {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 10px;
        background: #fbfcfe;
    }
    .rms-mini-summary span {
        display: block;
        color: #667085;
        font-size: 12px;
        font-weight: 700;
    }
    .rms-mini-summary strong {
        color: #111827;
        font-size: 18px;
    }
    .rms-recipe-table th,
    .rms-recipe-table td {
        vertical-align: middle;
    }
    .rms-recipe-table thead th {
        background: #f9fafb;
        color: #475467;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0;
    }
    .rms-empty-state {
        color: #667085;
        padding: 30px 0;
        text-align: center;
    }
    .rms-recipe-preview {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
    }
    .rms-recipe-preview > div {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 9px;
        background: #fbfcfe;
    }
    .rms-recipe-preview span {
        color: #667085;
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .rms-recipe-preview strong {
        color: #111827;
        display: block;
        font-size: 16px;
        margin-top: 3px;
    }
    @media (max-width: 1199px) {
        .rms-recipes-metrics { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .rms-mini-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 767px) {
        .rms-recipes-metrics,
        .rms-mini-summary,
        .rms-recipe-preview { grid-template-columns: repeat(1, minmax(0, 1fr)); }
        .rms-recipes-toolbar { display: block; }
        .rms-recipes-toolbar .filters { margin-top: 8px; }
        .rms-recipes-toolbar .form-control,
        .rms-recipes-toolbar .form-select { min-width: 100%; }
    }
</style>

<div class="page-wrapper rms-module-shell rms-recipes-shell">
    <div class="content">
        <div class="page-header rms-module-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Restaurant Recipes</h4>
                    <h6>Recipe mapping, ingredient stock, wastage and food cost control</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li><a href="/order/dashboard" data-bs-toggle="tooltip" data-bs-placement="top" title="Dashboard"><i class="ti ti-layout-dashboard"></i></a></li>
                <li><a href="/order/control" data-bs-toggle="tooltip" data-bs-placement="top" title="Control Center"><i class="ti ti-apps"></i></a></li>
                <li><a href="javascript:void(0);" id="top_add_recipe_btn" data-bs-toggle="tooltip" data-bs-placement="top" title="Add Recipe"><i class="ti ti-plus"></i></a></li>
            </ul>
        </div>

        <div class="rms-module-hero rms-recipes-hero">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <div class="text-uppercase small text-white-50 mb-1">Food cost workspace</div>
                    <h2 class="mb-2">Manage recipes without entering live table screens</h2>
                    <p>Create menu recipes, check missing mappings, watch ingredient stock, post wastage and plan purchases from one place.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="/order/control" class="btn btn-light me-2"><i class="ti ti-arrow-left me-1"></i>Control Center</a>
                    <button type="button" class="btn btn-success me-2" id="hero_magic_menu_btn"><i class="ti ti-wand me-1"></i>Magic Import</button>
                    <button type="button" class="btn btn-primary" id="hero_add_recipe_btn"><i class="ti ti-plus me-1"></i>Add Recipe</button>
                </div>
            </div>
        </div>

        <div class="rms-module-metrics rms-recipes-metrics" style="--rms-metric-columns: 6;">
            <div class="rms-module-metric rms-recipes-metric"><div class="label">Total Recipes</div><div class="value" id="metric_total_recipes">0</div></div>
            <div class="rms-module-metric rms-recipes-metric"><div class="label">Missing Recipes</div><div class="value" id="metric_missing_recipes">0</div></div>
            <div class="rms-module-metric rms-recipes-metric"><div class="label">Stock Short</div><div class="value" id="metric_stock_short">0</div></div>
            <div class="rms-module-metric rms-recipes-metric"><div class="label">Low Margin</div><div class="value" id="metric_low_margin">0</div></div>
            <div class="rms-module-metric rms-recipes-metric"><div class="label">Wastage Today</div><div class="value" id="metric_wastage_today">0.00</div></div>
            <div class="rms-module-metric rms-recipes-metric"><div class="label">Purchase Value</div><div class="value" id="metric_purchase_value">0.00</div></div>
        </div>

        <div class="rms-module-panel rms-recipes-panel">
            <ul class="nav nav-tabs" id="recipe_workspace_tabs" role="tablist">
                <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#recipes_tab" type="button" role="tab">Recipes</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#missing_tab" type="button" role="tab">Missing Recipes</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#shortage_tab" type="button" role="tab">Stock Shortage</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#profit_tab" type="button" role="tab">Recipe Profit</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#stock_audit_tab" type="button" role="tab">Stock Audit</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#wastage_tab" type="button" role="tab">Wastage</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#purchase_tab" type="button" role="tab">Purchase Plan</button></li>
            </ul>

            <div class="tab-content p-3">
                <div class="tab-pane fade show active" id="recipes_tab" role="tabpanel">
                    <div class="rms-module-toolbar rms-recipes-toolbar">
                        <div>
                            <h5 class="mb-1">Recipe List</h5>
                            <div class="text-muted">Finished menu item to raw ingredient mapping.</div>
                        </div>
                        <div class="filters">
                            <input type="search" class="form-control" id="recipe_search" placeholder="Search recipe">
                            <button type="button" class="btn btn-outline-primary" id="refresh_recipe_btn"><i class="ti ti-refresh me-1"></i>Refresh</button>
                            <button type="button" class="btn btn-success" id="magic_menu_btn"><i class="ti ti-wand me-1"></i>Magic Import</button>
                            <button type="button" class="btn btn-primary" id="add_recipe_btn"><i class="ti ti-plus me-1"></i>Add Recipe</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table rms-module-table rms-recipe-table" id="recipe_table">
                            <thead><tr><th>Menu Item</th><th>Recipe</th><th class="text-end">Output</th><th class="text-center">Ingredients</th><th>Status</th><th class="text-center">Action</th></tr></thead>
                            <tbody><tr><td colspan="6" class="rms-module-empty rms-empty-state">Loading recipes...</td></tr></tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="missing_tab" role="tabpanel">
                    <div class="rms-module-toolbar rms-recipes-toolbar">
                        <div>
                            <h5 class="mb-1">Items Without Recipe</h5>
                            <div class="text-muted">Use this list to finish recipe setup before strict stock checks.</div>
                            <div class="small text-muted" id="missing_recipe_scope_label"></div>
                        </div>
                        <div class="filters">
                            <input type="search" class="form-control" id="missing_recipe_search" placeholder="Search item">
                            <label class="d-inline-flex align-items-center gap-2 small text-muted mb-0">
                                <input type="checkbox" class="form-check-input mt-0" id="missing_recipe_show_all">
                                Show all stock items
                            </label>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table rms-module-table rms-recipe-table" id="missing_recipe_table">
                            <thead><tr><th>Item</th><th>Group / Category</th><th>Batch</th><th class="text-end">Stock</th><th class="text-end">Sale Price</th><th class="text-center">Action</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="shortage_tab" role="tabpanel">
                    <div class="rms-module-toolbar rms-recipes-toolbar">
                        <div>
                            <h5 class="mb-1">Recipe Stock Shortage</h5>
                            <div class="text-muted">Recipes that cannot be produced from current ingredient stock.</div>
                        </div>
                        <div class="filters">
                            <input type="search" class="form-control" id="shortage_recipe_search" placeholder="Search shortage">
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table rms-module-table rms-recipe-table" id="shortage_recipe_table">
                            <thead><tr><th>Menu Item</th><th>Ingredient Short</th><th class="text-end">Required</th><th class="text-end">Available</th><th class="text-end">Short</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="profit_tab" role="tabpanel">
                    <div class="rms-module-summary rms-mini-summary">
                        <div><span>Recipes</span><strong id="recipe_profit_recipe_count">0</strong></div>
                        <div><span>Avg Margin</span><strong id="recipe_profit_avg_margin">0.00%</strong></div>
                        <div><span>Low Margin</span><strong id="recipe_profit_low_count">0</strong></div>
                        <div><span>Loss</span><strong id="recipe_profit_loss_count">0</strong></div>
                    </div>
                    <div class="rms-module-toolbar rms-recipes-toolbar">
                        <div>
                            <h5 class="mb-1">Recipe Profit</h5>
                            <div class="text-muted">Sale price compared with calculated ingredient cost.</div>
                        </div>
                        <div class="filters">
                            <select class="form-select" id="recipe_profit_risk"><option value="ALL">All Risk</option><option value="LOSS">Loss</option><option value="LOW_MARGIN">Low Margin</option><option value="OK">OK</option></select>
                            <input type="search" class="form-control" id="recipe_profit_search" placeholder="Search profit">
                            <button type="button" class="btn btn-outline-primary" id="recipe_profit_refresh_btn"><i class="ti ti-refresh me-1"></i>Refresh</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table rms-module-table rms-recipe-table" id="recipe_profit_table">
                            <thead><tr><th>Menu Item</th><th class="text-end">Sale Price</th><th class="text-end">Cost / Unit</th><th class="text-end">Profit</th><th class="text-end">Margin</th><th>Risk</th><th class="text-center">Details</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="stock_audit_tab" role="tabpanel">
                    <div class="rms-module-summary rms-mini-summary">
                        <div><span>Rows</span><strong id="recipe_stock_audit_rows">0</strong></div>
                        <div><span>Total Qty</span><strong id="recipe_stock_audit_qty">0.000</strong></div>
                        <div><span>Total Amount</span><strong id="recipe_stock_audit_amount">0.00</strong></div>
                        <div><span>Active / Reversed</span><strong><span id="recipe_stock_audit_active">0</span> / <span id="recipe_stock_audit_reversed">0</span></strong></div>
                    </div>
                    <div class="rms-module-toolbar rms-recipes-toolbar">
                        <div>
                            <h5 class="mb-1">Recipe Stock Audit</h5>
                            <div class="text-muted">Ingredient stock deducted from sale invoice posting.</div>
                        </div>
                        <div class="filters">
                            <input type="date" class="form-control" id="recipe_stock_audit_from">
                            <input type="date" class="form-control" id="recipe_stock_audit_to">
                            <select class="form-select" id="recipe_stock_audit_status"><option value="ALL">All Status</option><option value="ACTIVE">Active</option><option value="REVERSED">Reversed</option></select>
                            <input type="search" class="form-control" id="recipe_stock_audit_search" placeholder="Invoice, item">
                            <button type="button" class="btn btn-outline-primary" id="recipe_stock_audit_refresh_btn"><i class="ti ti-refresh me-1"></i>Refresh</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table rms-module-table rms-recipe-table" id="recipe_stock_audit_table">
                            <thead><tr><th>Invoice</th><th>Finished Item</th><th>Ingredient</th><th class="text-end">Qty</th><th class="text-end">Amount</th><th>Posted</th><th>Status</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="wastage_tab" role="tabpanel">
                    <div class="rms-module-summary rms-mini-summary">
                        <div><span>Rows</span><strong id="rms_wastage_rows">0</strong></div>
                        <div><span>Total Qty</span><strong id="rms_wastage_qty">0.000</strong></div>
                        <div><span>Total Amount</span><strong id="rms_wastage_amount">0.00</strong></div>
                        <div><span>Active / Reversed</span><strong><span id="rms_wastage_active">0</span> / <span id="rms_wastage_reversed">0</span></strong></div>
                    </div>
                    <form id="rms_wastage_form" class="border rounded p-3 mb-3 bg-light">
                        <div class="row g-2 align-items-end">
                            <div class="col-lg-3">
                                <label class="form-label">Item</label>
                                <select class="form-select" id="WG_PRICING_ID" name="PRICING_ID"><option value="0">Select item</option></select>
                            </div>
                            <div class="col-lg-2">
                                <label class="form-label">Quantity</label>
                                <input type="number" class="form-control text-end" id="WG_QNTY" name="QNTY" min="0.001" step="0.001">
                            </div>
                            <div class="col-lg-2">
                                <label class="form-label">Reason</label>
                                <select class="form-select" id="WG_REASON_TYPE" name="REASON_TYPE"><option value="WASTAGE">Wastage</option><option value="DAMAGE">Damage</option><option value="EXPIRED">Expired</option><option value="STAFF_MEAL">Staff Meal</option><option value="SPOILAGE">Spoilage</option></select>
                            </div>
                            <div class="col-lg-2">
                                <label class="form-label">Date</label>
                                <input type="date" class="form-control" id="WG_WASTAGE_DATE" name="WASTAGE_DATE">
                            </div>
                            <div class="col-lg-2">
                                <label class="form-label">Note</label>
                                <input type="text" class="form-control" id="WG_NOTE" name="NOTE" placeholder="Optional">
                            </div>
                            <div class="col-lg-1 d-grid">
                                <button type="button" class="btn btn-danger" id="save_rms_wastage_btn">Save</button>
                            </div>
                        </div>
                    </form>
                    <div class="rms-module-toolbar rms-recipes-toolbar">
                        <div>
                            <h5 class="mb-1">Wastage Entries</h5>
                            <div class="text-muted">Manual ingredient wastage with reverse option.</div>
                        </div>
                        <div class="filters">
                            <input type="date" class="form-control" id="rms_wastage_from">
                            <input type="date" class="form-control" id="rms_wastage_to">
                            <select class="form-select" id="rms_wastage_status"><option value="ALL">All Status</option><option value="ACTIVE">Active</option><option value="REVERSED">Reversed</option></select>
                            <input type="search" class="form-control" id="rms_wastage_search" placeholder="Search wastage">
                            <button type="button" class="btn btn-outline-primary" id="rms_wastage_refresh_btn"><i class="ti ti-refresh me-1"></i>Refresh</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table rms-module-table rms-recipe-table" id="rms_wastage_table">
                            <thead><tr><th>Date</th><th>Item</th><th>Reason</th><th class="text-end">Qty</th><th class="text-end">Amount</th><th>Status</th><th class="text-center">Action</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="purchase_tab" role="tabpanel">
                    <div class="rms-module-summary rms-mini-summary">
                        <div><span>Ingredients</span><strong id="purchase_reorder_item_count">0</strong></div>
                        <div><span>Reorder</span><strong id="purchase_reorder_count">0</strong></div>
                        <div><span>Out</span><strong id="purchase_reorder_out_count">0</strong></div>
                        <div><span>Estimated Value</span><strong id="purchase_reorder_value">0.00</strong></div>
                    </div>
                    <div class="rms-module-toolbar rms-recipes-toolbar">
                        <div>
                            <h5 class="mb-1">Purchase Plan</h5>
                            <div class="text-muted">Ingredient reorder suggestions from recipes, open KOT demand and recent sales.</div>
                        </div>
                        <div class="filters">
                            <input type="number" class="form-control" id="purchase_reorder_days" value="7" min="1" max="90" placeholder="Sales days">
                            <input type="number" class="form-control" id="purchase_reorder_cover_days" value="3" min="1" max="30" placeholder="Cover days">
                            <input type="number" class="form-control" id="purchase_reorder_minimum_stock" value="1" min="0" step="0.001" placeholder="Minimum stock">
                            <select class="form-select" id="purchase_reorder_status"><option value="ALL">All Status</option><option value="OUT">Out</option><option value="REORDER">Reorder</option><option value="OK">OK</option></select>
                            <input type="search" class="form-control" id="purchase_reorder_search" placeholder="Search ingredient">
                            <button type="button" class="btn btn-outline-primary" id="purchase_reorder_refresh_btn"><i class="ti ti-refresh me-1"></i>Refresh</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table rms-module-table rms-recipe-table" id="purchase_reorder_table">
                            <thead><tr><th>Ingredient</th><th class="text-end">Available</th><th class="text-end">Open Demand</th><th class="text-end">Avg Daily</th><th class="text-end">Reorder Point</th><th class="text-end">Suggested</th><th>Status</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>


<div class="modal fade" id="recipe_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Recipe Mapping</h5>
                    <div class="text-muted small">Select one menu item and add all required ingredients.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="recipe_form">
                    <input type="hidden" id="RC_ID" value="0">
                    <div class="row g-3 mb-3">
                        <div class="col-lg-4">
                            <label class="form-label">Menu Item</label>
                            <select class="form-select" id="RC_FINISHED_PRICING_ID"><option value="0">Select menu item</option></select>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label">Recipe Name</label>
                            <input type="text" class="form-control" id="RC_BOM_NAME" placeholder="Recipe name">
                        </div>
                        <div class="col-lg-2">
                            <label class="form-label">Output Qty</label>
                            <input type="number" class="form-control text-end" id="RC_STANDARD_QNTY" min="0.001" step="0.001" value="1">
                        </div>
                        <div class="col-lg-2">
                            <label class="form-label">Notes</label>
                            <input type="text" class="form-control" id="RC_NOTES" placeholder="Optional">
                        </div>
                    </div>

                    <div class="rms-module-preview rms-recipe-preview mb-3">
                        <div><span>Sale Price</span><strong id="recipe_preview_sale">0.00</strong></div>
                        <div><span>Recipe Cost</span><strong id="recipe_preview_cost">0.00</strong></div>
                        <div><span>Cost / Unit</span><strong id="recipe_preview_unit_cost">0.00</strong></div>
                        <div><span>Margin</span><strong id="recipe_preview_margin">0.00%</strong></div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h6 class="mb-0 fw-bold">Ingredients</h6>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="add_recipe_raw_btn"><i class="ti ti-plus me-1"></i>Add Ingredient</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table rms-module-table rms-recipe-table">
                            <thead><tr><th>Ingredient</th><th class="text-end">Qty</th><th class="text-end">Wastage %</th><th class="text-end">Available</th><th class="text-end">Cost</th><th class="text-center">Action</th></tr></thead>
                            <tbody id="recipe_raw_rows"></tbody>
                        </table>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="submit_recipe_form_btn">Save Recipe</button>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    const productMaster = <?= $productJson ? $productJson : "[]" ?>;
    let recipeMappings = [];
    let recipeProfitRows = [];
    let recipeStockMovements = [];
    let rmsWastageRows = [];
    let purchaseReorderRows = [];
    let recipeRawRows = [];
    let recipeSearch = "";
    let missingRecipeSearch = "";
    let missingRecipeShowAll = false;
    let shortageRecipeSearch = "";
    let recipeProfitSearch = "";
    let recipeProfitRisk = "ALL";
    let purchaseReorderSearch = "";
    let purchaseReorderStatus = "ALL";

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

    const escapeHtml = (value) => {
        return $("<div>").text(value === null || typeof value === "undefined" ? "" : value).html();
    };

    const notifySuccess = (message, title = "Restaurant Recipes") => {
        if (typeof toastr !== "undefined") {
            toastr.success(message, title, {closeButton: true, tapToDismiss: false});
            return;
        }
        alert(message);
    };

    const notifyError = (message, title = "Restaurant Recipes") => {
        if (typeof toastr !== "undefined") {
            toastr.error(message, title, {closeButton: true, tapToDismiss: false});
            return;
        }
        alert(message);
    };

    const normalizeSearch = (value) => (value || "").toString().toLowerCase().replace(/\s+/g, " ").trim();
    const money = (value) => parseFloat(value || 0).toFixed(2);
    const qty = (value) => parseFloat(value || 0).toFixed(3);
    const intVal = (value) => parseInt(value || 0);
    const floatVal = (value) => parseFloat(value || 0);

    const todayInputDate = () => {
        const date = new Date();
        date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
        return date.toISOString().slice(0, 10);
    };

    const formatTime = (value) => {
        const timestamp = intVal(value);
        if (timestamp <= 0) {
            return "-";
        }
        return new Date(timestamp * 1000).toLocaleString("en-IN");
    };

    const productStock = (product) => {
        if (!product) {
            return 0;
        }
        if (typeof product.AVAILABLE_STOCK !== "undefined") {
            return floatVal(product.AVAILABLE_STOCK);
        }
        return floatVal(product.CLOSING_STOCK);
    };

    const productCost = (product) => {
        if (!product) {
            return 0;
        }
        if (typeof product.COST_WITHOUT_TAX_SU !== "undefined") {
            return floatVal(product.COST_WITHOUT_TAX_SU);
        }
        if (typeof product.COST_EXCL_TAX !== "undefined") {
            return floatVal(product.COST_EXCL_TAX);
        }
        return floatVal(product.COST);
    };

    const productSalePrice = (product) => {
        if (!product) {
            return 0;
        }
        if (floatVal(product.PRICE_INCL_TAX) > 0) {
            return floatVal(product.PRICE_INCL_TAX);
        }
        if (floatVal(product.PRICE) > 0) {
            return floatVal(product.PRICE);
        }
        return floatVal(product.MRP);
    };

    const productHasField = (product, field) => Object.prototype.hasOwnProperty.call(product || {}, field);

    const truthyText = (value) => ["1", "Y", "YES", "TRUE", "ON", "SALE", "MENU"].indexOf((value || "").toString().toUpperCase().trim()) >= 0;

    const productCategoryText = (product) => normalizeSearch([
            product.GROUP_NAME,
            product.CATEGORY_NAME,
            product.WEB_CATEGORY,
            product.SUPPLY_TYPE
        ].join(" "));

    const isRecipeMenuProduct = (product) => {
        if (!product) {
            return false;
        }
        const explicitSaleFields = ["SHOW_IN_SALE", "SHOW_SALE", "IS_SALE", "CAN_SALE", "SALE_ITEM", "IS_MENU_ITEM", "MENU_ITEM", "SHOW_IN_POS", "SHOW_IN_RMS", "SELL_ON_PORTALS"];
        const hasExplicitSale = explicitSaleFields.some(field => productHasField(product, field) && truthyText(product[field]));
        if (hasExplicitSale) {
            return true;
        }

        const category = productCategoryText(product);
        const rawCategoryWords = ["raw", "ingredient", "material", "packing", "packaging", "consumable", "purchase", "store item"];
        if (rawCategoryWords.some(word => category.indexOf(word) >= 0)) {
            return false;
        }

        const menuCategoryWords = ["menu", "food", "restaurant", "kitchen", "beverage", "drink", "snack", "starter", "main course", "dessert", "breakfast", "lunch", "dinner"];
        if (menuCategoryWords.some(word => category.indexOf(word) >= 0)) {
            return true;
        }

        return productSalePrice(product) > 0;
    };

    const recipeMenuProducts = (selectedId = 0) => {
        const rows = productMaster.filter(isRecipeMenuProduct);
        if (intVal(selectedId) > 0 && !rows.some(product => intVal(product.ID) === intVal(selectedId))) {
            const selected = productMaster.find(product => intVal(product.ID) === intVal(selectedId));
            if (selected) {
                rows.push(selected);
            }
        }
        return rows;
    };

    const productLabel = (product) => {
        return `${product.ITEM_NAME || "-"}${product.BATCH_NO ? " - " + product.BATCH_NO : ""} (Stock: ${qty(productStock(product))})`;
    };

    const productOptions = (selectedId = 0, rows = productMaster) => {
        return rows.map(product => {
            const selected = intVal(selectedId) === intVal(product.ID) ? "selected" : "";
            return `<option value="${intVal(product.ID)}" ${selected}>${escapeHtml(productLabel(product))}</option>`;
        }).join("");
    };

    const fillProductSelects = () => {
        $("#RC_FINISHED_PRICING_ID").html('<option value="0">Select menu item</option>' + productOptions(0, recipeMenuProducts()));
        $("#WG_PRICING_ID").html('<option value="0">Select item</option>' + productOptions(0));
    };

    const recipeSearchText = (row) => normalizeSearch([
            row.BOM_NAME,
            row.FINISHED_ITEM_NAME,
            row.FINISHED_ITEM_CODE,
            (row.ITEMS || []).map(item => item.RAW_ITEM_NAME).join(" ")
        ].join(" "));

    const renderAllRecipeDependentLists = () => {
        render_recipe_mappings();
        render_missing_recipes();
        render_recipe_shortages();
        update_main_metrics();
    };

    const load_recipe_mappings = () => {
        $.ajax({
            url: "/api/rms_order/get_recipe_mappings",
            type: "GET",
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                recipeMappings = intVal(json.SUCCESS) > 0 ? (json.RS || []) : [];
                renderAllRecipeDependentLists();
            },
            error: () => notifyError("Could not load recipes.", "Recipes")
        });
    };

    const render_recipe_mappings = () => {
        const tbody = $("#recipe_table tbody");
        tbody.empty();
        const rows = recipeMappings.filter(row => recipeSearch === "" || recipeSearch.split(" ").every(term => recipeSearchText(row).indexOf(term) >= 0));
        if (rows.length === 0) {
            tbody.html('<tr><td colspan="6" class="rms-empty-state">No recipes found</td></tr>');
            return;
        }
        rows.forEach(row => {
            const shortage = intVal(row.HAS_SHORTAGE) > 0;
            const shortageText = shortage && row.SHORTAGE_ITEMS && row.SHORTAGE_ITEMS.length > 0 ? `<div class="small text-danger">${escapeHtml(row.SHORTAGE_ITEMS[0].RAW_ITEM_NAME || "Ingredient")} short</div>` : "";
            tbody.append(`
                <tr>
                    <td><div class="fw-semibold">${escapeHtml(row.FINISHED_ITEM_NAME || "-")}</div><div class="small text-muted">${escapeHtml(row.FINISHED_ITEM_CODE || "")}</div></td>
                    <td>${escapeHtml(row.BOM_NAME || "-")}<div class="small text-muted">V${intVal(row.VERSION_NO || 1)}</div></td>
                    <td class="text-end">${qty(row.STANDARD_QNTY)} ${escapeHtml(row.FINISHED_UNIT || "")}</td>
                    <td class="text-center">${intVal(row.RAW_ITEM_COUNT)}</td>
                    <td>${shortage ? '<span class="badge bg-danger">Stock Short</span>' : '<span class="badge bg-success">Ready</span>'}${shortageText}</td>
                    <td class="text-center">
                        <div class="dropdown">
                            <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown"><i class="ti ti-dots-vertical"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a href="javascript:void(0);" class="dropdown-item" onclick="edit_recipe_mapping(${intVal(row.ID)})"><i class="ti ti-pencil me-2"></i>Update Recipe</a></li>
                                <li><a href="javascript:void(0);" class="dropdown-item text-danger" onclick="delete_recipe_mapping(${intVal(row.ID)})"><i class="ti ti-trash me-2"></i>Delete Recipe</a></li>
                            </ul>
                        </div>
                    </td>
                </tr>
            `);
        });
    };

    const recipePricingIds = () => {
        const ids = {};
        recipeMappings.forEach(row => {
            ids[intVal(row.FINISHED_PRICING_ID)] = true;
        });
        return ids;
    };

    const render_missing_recipes = () => {
        const mapped = recipePricingIds();
        const tbody = $("#missing_recipe_table tbody");
        tbody.empty();
        const menuCandidateCount = productMaster.filter(isRecipeMenuProduct).length;
        const excludedCount = Math.max(0, productMaster.length - menuCandidateCount);
        const scopeText = missingRecipeShowAll ? `Showing all stock items. ${excludedCount} likely raw/material items are included.` : `Showing menu/sellable items only. ${excludedCount} likely raw/material items hidden.`;
        $("#missing_recipe_scope_label").text(scopeText);
        const sourceRows = missingRecipeShowAll ? productMaster : productMaster.filter(isRecipeMenuProduct);
        const rows = sourceRows.filter(product => !mapped[intVal(product.ID)]).filter(product => {
            const haystack = normalizeSearch([product.ITEM_NAME, product.ITEM_CODE, product.BATCH_NO, product.GROUP_NAME, product.CATEGORY_NAME].join(" "));
            return missingRecipeSearch === "" || missingRecipeSearch.split(" ").every(term => haystack.indexOf(term) >= 0);
        });
        if (rows.length === 0) {
            tbody.html('<tr><td colspan="6" class="rms-empty-state">No missing recipes found</td></tr>');
            return;
        }
        rows.forEach(product => {
            tbody.append(`
                <tr>
                    <td><div class="fw-semibold">${escapeHtml(product.ITEM_NAME || "-")}</div><div class="small text-muted">${escapeHtml(product.ITEM_CODE || "")}</div></td>
                    <td><div>${escapeHtml(product.GROUP_NAME || "-")}</div><div class="small text-muted">${escapeHtml(product.CATEGORY_NAME || "")}</div></td>
                    <td>${escapeHtml(product.BATCH_NO || "-")}</td>
                    <td class="text-end">${qty(productStock(product))} ${escapeHtml(product.UNIT || "")}</td>
                    <td class="text-end">${money(productSalePrice(product))}</td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-outline-primary" onclick="create_recipe_for_product(${intVal(product.ID)})">Create</button></td>
                </tr>
            `);
        });
    };

    const render_recipe_shortages = () => {
        const tbody = $("#shortage_recipe_table tbody");
        tbody.empty();
        let rows = [];
        recipeMappings.forEach(recipe => {
            if (intVal(recipe.HAS_SHORTAGE) <= 0) {
                return;
            }
            (recipe.SHORTAGE_ITEMS || []).forEach(item => {
                rows.push({
                    FINISHED_ITEM_NAME: recipe.FINISHED_ITEM_NAME,
                    RAW_ITEM_NAME: item.RAW_ITEM_NAME || item.ITEM_NAME,
                    REQUIRED_QNTY: item.REQUIRED_QNTY || item.QNTY,
                    AVAILABLE_QNTY: item.AVAILABLE_QNTY,
                    SHORTAGE_QNTY: item.SHORTAGE_QNTY,
                    UNIT: item.UNIT || item.RAW_UNIT
                });
            });
        });
        rows = rows.filter(row => {
            const haystack = normalizeSearch([row.FINISHED_ITEM_NAME, row.RAW_ITEM_NAME].join(" "));
            return shortageRecipeSearch === "" || shortageRecipeSearch.split(" ").every(term => haystack.indexOf(term) >= 0);
        });
        if (rows.length === 0) {
            tbody.html('<tr><td colspan="5" class="rms-empty-state">No recipe stock shortage found</td></tr>');
            return;
        }
        rows.forEach(row => {
            tbody.append(`
                <tr>
                    <td>${escapeHtml(row.FINISHED_ITEM_NAME || "-")}</td>
                    <td class="text-danger fw-semibold">${escapeHtml(row.RAW_ITEM_NAME || "-")}</td>
                    <td class="text-end">${qty(row.REQUIRED_QNTY)} ${escapeHtml(row.UNIT || "")}</td>
                    <td class="text-end">${qty(row.AVAILABLE_QNTY)} ${escapeHtml(row.UNIT || "")}</td>
                    <td class="text-end text-danger fw-semibold">${qty(row.SHORTAGE_QNTY)} ${escapeHtml(row.UNIT || "")}</td>
                </tr>
            `);
        });
    };

    const open_recipe_modal = (selectedProductId = 0) => {
        $("#recipe_form")[0].reset();
        $("#RC_ID").val(0);
        sync_finished_product_options(selectedProductId);
        $("#RC_FINISHED_PRICING_ID").val(selectedProductId);
        $("#RC_STANDARD_QNTY").val(1);
        recipeRawRows = [{RAW_PRICING_ID: 0, STANDARD_QNTY: 1, WASTAGE_PERCENTAGE: 0, GODOWN_ID: 0}];
        render_recipe_raw_rows();
        update_recipe_preview();
        bootstrap.Modal.getOrCreateInstance(document.getElementById("recipe_modal")).show();
    };

    const render_recipe_raw_rows = () => {
        const tbody = $("#recipe_raw_rows");
        tbody.empty();
        recipeRawRows.forEach((row, index) => {
            const product = productMaster.find(item => intVal(item.ID) === intVal(row.RAW_PRICING_ID));
            const totalRequired = floatVal(row.STANDARD_QNTY) + ((floatVal(row.STANDARD_QNTY) * floatVal(row.WASTAGE_PERCENTAGE)) / 100);
            const costAmount = totalRequired * productCost(product);
            tbody.append(`
                <tr>
                    <td><select class="form-select recipe-raw-product" data-index="${index}"><option value="0">Select ingredient</option>${productOptions(row.RAW_PRICING_ID)}</select></td>
                    <td><input type="number" class="form-control text-end recipe-raw-qty" data-index="${index}" min="0.001" step="0.001" value="${floatVal(row.STANDARD_QNTY)}"></td>
                    <td><input type="number" class="form-control text-end recipe-raw-waste" data-index="${index}" min="0" step="0.01" value="${floatVal(row.WASTAGE_PERCENTAGE)}"></td>
                    <td class="text-end small text-muted">${qty(productStock(product))}</td>
                    <td class="text-end">${money(costAmount)}</td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger" onclick="remove_recipe_raw_row(${index})"><i class="ti ti-trash"></i></button></td>
                </tr>
            `);
        });
        $(".recipe-raw-product").off("change").on("change", function () {
            recipeRawRows[intVal($(this).data("index"))].RAW_PRICING_ID = intVal($(this).val());
            render_recipe_raw_rows();
            update_recipe_preview();
        });
        $(".recipe-raw-qty").off("input").on("input", function () {
            recipeRawRows[intVal($(this).data("index"))].STANDARD_QNTY = floatVal($(this).val());
            update_recipe_preview();
        });
        $(".recipe-raw-waste").off("input").on("input", function () {
            recipeRawRows[intVal($(this).data("index"))].WASTAGE_PERCENTAGE = floatVal($(this).val());
            update_recipe_preview();
        });
    };

    const update_recipe_preview = () => {
        const finished = productMaster.find(item => intVal(item.ID) === intVal($("#RC_FINISHED_PRICING_ID").val()));
        const standardQty = Math.max(floatVal($("#RC_STANDARD_QNTY").val()), 0.000001);
        let recipeCost = 0;
        recipeRawRows.forEach(row => {
            const product = productMaster.find(item => intVal(item.ID) === intVal(row.RAW_PRICING_ID));
            const totalRequired = floatVal(row.STANDARD_QNTY) + ((floatVal(row.STANDARD_QNTY) * floatVal(row.WASTAGE_PERCENTAGE)) / 100);
            recipeCost += totalRequired * productCost(product);
        });
        const sale = productSalePrice(finished);
        const unitCost = recipeCost / standardQty;
        const margin = sale > 0 ? ((sale - unitCost) / sale) * 100 : 0;
        $("#recipe_preview_sale").text(money(sale));
        $("#recipe_preview_cost").text(money(recipeCost));
        $("#recipe_preview_unit_cost").text(money(unitCost));
        $("#recipe_preview_margin").text(margin.toFixed(2) + "%");
    };

    const sync_finished_product_options = (selectedId = 0) => {
        $("#RC_FINISHED_PRICING_ID").html('<option value="0">Select menu item</option>' + productOptions(selectedId, recipeMenuProducts(selectedId)));
    };

    window.remove_recipe_raw_row = (index) => {
        recipeRawRows.splice(index, 1);
        if (recipeRawRows.length === 0) {
            recipeRawRows.push({RAW_PRICING_ID: 0, STANDARD_QNTY: 1, WASTAGE_PERCENTAGE: 0, GODOWN_ID: 0});
        }
        render_recipe_raw_rows();
        update_recipe_preview();
    };

    window.create_recipe_for_product = (productId) => open_recipe_modal(productId);

    window.edit_recipe_mapping = (id) => {
        $.ajax({
            url: "/api/rms_order/get_recipe_mapping/" + intVal(id),
            type: "GET",
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                if (intVal(json.SUCCESS) <= 0) {
                    notifyError(json.MESSAGE || json.MASSAGE || "Recipe not found.", "Recipes");
                    return;
                }
                const master = (json.RS || {}).MASTER || {};
                sync_finished_product_options(master.FINISHED_PRICING_ID || 0);
                $("#RC_ID").val(master.ID || 0);
                $("#RC_FINISHED_PRICING_ID").val(master.FINISHED_PRICING_ID || 0);
                $("#RC_BOM_NAME").val(master.BOM_NAME || "");
                $("#RC_STANDARD_QNTY").val(master.STANDARD_QNTY || 1);
                $("#RC_NOTES").val(master.NOTES || "");
                recipeRawRows = ((json.RS || {}).ITEMS || []).map(item => ({
                        RAW_PRICING_ID: intVal(item.RAW_PRICING_ID),
                        STANDARD_QNTY: floatVal(item.STANDARD_QNTY),
                        WASTAGE_PERCENTAGE: floatVal(item.WASTAGE_PERCENTAGE),
                        GODOWN_ID: intVal(item.GODOWN_ID)
                    }));
                if (recipeRawRows.length === 0) {
                    recipeRawRows.push({RAW_PRICING_ID: 0, STANDARD_QNTY: 1, WASTAGE_PERCENTAGE: 0, GODOWN_ID: 0});
                }
                render_recipe_raw_rows();
                update_recipe_preview();
                bootstrap.Modal.getOrCreateInstance(document.getElementById("recipe_modal")).show();
            },
            error: () => notifyError("Could not load recipe.", "Recipes")
        });
    };

    const recipe_payload = () => ({
            ID: intVal($("#RC_ID").val()),
            FINISHED_PRICING_ID: intVal($("#RC_FINISHED_PRICING_ID").val()),
            BOM_NAME: ($("#RC_BOM_NAME").val() || "").trim(),
            STANDARD_QNTY: floatVal($("#RC_STANDARD_QNTY").val()),
            NOTES: ($("#RC_NOTES").val() || "").trim(),
            ITEMS: recipeRawRows.filter(row => intVal(row.RAW_PRICING_ID) > 0 && floatVal(row.STANDARD_QNTY) > 0)
        });

    const save_recipe_mapping = () => {
        const payload = recipe_payload();
        if (payload.FINISHED_PRICING_ID <= 0 || payload.STANDARD_QNTY <= 0 || payload.ITEMS.length === 0) {
            notifyError("Menu item, output quantity and at least one ingredient are required.", "Recipes");
            return;
        }
        $("#submit_recipe_form_btn").prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-2"></span>Saving...');
        $.ajax({
            url: "/api/rms_order/save_recipe_mapping",
            type: "POST",
            data: JSON.stringify(payload),
            contentType: "application/json",
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                if (intVal(json.SUCCESS) > 0) {
                    notifySuccess("Recipe saved.", "Recipes");
                    bootstrap.Modal.getOrCreateInstance(document.getElementById("recipe_modal")).hide();
                    load_recipe_mappings();
                    load_recipe_profit_report();
                    load_purchase_reorder_suggestions();
                } else {
                    notifyError(json.MESSAGE || json.MASSAGE || "Recipe save failed.", "Recipes");
                }
            },
            error: () => notifyError("Recipe save failed.", "Recipes"),
            complete: () => $("#submit_recipe_form_btn").prop("disabled", false).html("Save Recipe")
        });
    };

    window.delete_recipe_mapping = (id) => {
        const runDelete = () => {
            $.ajax({
                url: "/api/rms_order/delete_recipe_mapping",
                type: "POST",
                data: {ID: id},
                headers: rmsHeaders(),
                success: (resp) => {
                    const json = parseApiResponse(resp);
                    if (intVal(json.SUCCESS) > 0) {
                        notifySuccess("Recipe deleted.", "Recipes");
                        load_recipe_mappings();
                        load_recipe_profit_report();
                        load_purchase_reorder_suggestions();
                    } else {
                        notifyError(json.MESSAGE || json.MASSAGE || "Recipe delete failed.", "Recipes");
                    }
                },
                error: () => notifyError("Recipe delete failed.", "Recipes")
            });
        };
        if (typeof Swal !== "undefined") {
            Swal.fire({title: "Delete recipe?", text: "This menu item will no longer use ingredient checks.", icon: "warning", showCancelButton: true, confirmButtonText: "Delete"}).then(result => {
                if (result.isConfirmed) {
                    runDelete();
                }
            });
            return;
        }
        if (confirm("Delete recipe?")) {
            runDelete();
        }
    };

    const recipeProfitSearchText = (row) => normalizeSearch([
            row.BOM_NAME,
            row.FINISHED_ITEM_NAME,
            row.FINISHED_ITEM_CODE,
            row.RISK,
            (row.ITEMS || []).map(item => item.RAW_ITEM_NAME).join(" ")
        ].join(" "));

    const recipeProfitBadge = (risk) => {
        risk = (risk || "OK").toString().toUpperCase();
        if (risk === "LOSS") {
            return '<span class="badge bg-danger">Loss</span>';
        }
        if (risk === "LOW_MARGIN") {
            return '<span class="badge bg-warning text-dark">Low Margin</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const load_recipe_profit_report = () => {
        $.ajax({
            url: "/api/rms_order/get_recipe_profit_report",
            type: "GET",
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                recipeProfitRows = intVal(json.SUCCESS) > 0 ? (json.RS || []) : [];
                const summary = json.SUMMARY || {};
                $("#recipe_profit_recipe_count").text(intVal(summary.RECIPE_COUNT || recipeProfitRows.length));
                $("#recipe_profit_avg_margin").text(floatVal(summary.AVG_MARGIN_PERCENT).toFixed(2) + "%");
                $("#recipe_profit_low_count").text(intVal(summary.LOW_MARGIN_COUNT));
                $("#recipe_profit_loss_count").text(intVal(summary.LOSS_COUNT));
                render_recipe_profit_report();
                update_main_metrics();
            },
            error: () => notifyError("Could not load recipe profit report.", "Recipe Profit")
        });
    };

    const render_recipe_profit_report = () => {
        const tbody = $("#recipe_profit_table tbody");
        tbody.empty();
        const rows = recipeProfitRows.filter(row => {
            const riskOk = recipeProfitRisk === "ALL" || (row.RISK || "OK").toString().toUpperCase() === recipeProfitRisk;
            const searchOk = recipeProfitSearch === "" || recipeProfitSearch.split(" ").every(term => recipeProfitSearchText(row).indexOf(term) >= 0);
            return riskOk && searchOk;
        });
        if (rows.length === 0) {
            tbody.html('<tr><td colspan="7" class="rms-empty-state">No recipe profit rows found</td></tr>');
            return;
        }
        rows.forEach(row => {
            const profitClass = floatVal(row.PROFIT_PER_UNIT) < 0 ? "text-danger" : "text-success";
            tbody.append(`
                <tr>
                    <td><div class="fw-semibold">${escapeHtml(row.FINISHED_ITEM_NAME || "-")}</div><div class="small text-muted">${escapeHtml(row.BOM_NAME || "")} | ${intVal(row.RAW_ITEM_COUNT)} ingredients</div></td>
                    <td class="text-end">${money(row.SALE_PRICE)}</td>
                    <td class="text-end">${money(row.COST_PER_UNIT)}</td>
                    <td class="text-end ${profitClass} fw-semibold">${money(row.PROFIT_PER_UNIT)}</td>
                    <td class="text-end">${floatVal(row.MARGIN_PERCENT).toFixed(2)}%</td>
                    <td>${recipeProfitBadge(row.RISK)}</td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-outline-primary" onclick="show_recipe_profit_details(${intVal(row.BOM_ID)})">Details</button></td>
                </tr>
            `);
        });
    };

    window.show_recipe_profit_details = (bomId) => {
        const row = recipeProfitRows.find(item => intVal(item.BOM_ID) === intVal(bomId));
        if (!row) {
            notifyError("Recipe profit row not found.", "Recipe Profit");
            return;
        }
        const ingredientRows = (row.ITEMS || []).map(item => `
            <tr>
                <td>${escapeHtml(item.RAW_ITEM_NAME || "-")}</td>
                <td class="text-end">${qty(item.QNTY)} ${escapeHtml(item.UNIT || "")}</td>
                <td class="text-end">${money(item.RATE)}</td>
                <td class="text-end">${money(item.AMOUNT)}</td>
                <td class="text-end">${qty(item.AVAILABLE_QNTY)}</td>
            </tr>
        `).join("");
        if (typeof Swal === "undefined") {
            alert(row.FINISHED_ITEM_NAME || "Recipe Cost");
            return;
        }
        Swal.fire({
            title: row.FINISHED_ITEM_NAME || "Recipe Cost",
            icon: "info",
            width: 880,
            html: `
                <div class="row g-2 text-start mb-3">
                    <div class="col-3"><div class="border rounded p-2"><div class="small text-muted">Sale Price</div><div class="fw-bold">${money(row.SALE_PRICE)}</div></div></div>
                    <div class="col-3"><div class="border rounded p-2"><div class="small text-muted">Cost / Unit</div><div class="fw-bold">${money(row.COST_PER_UNIT)}</div></div></div>
                    <div class="col-3"><div class="border rounded p-2"><div class="small text-muted">Profit</div><div class="fw-bold">${money(row.PROFIT_PER_UNIT)}</div></div></div>
                    <div class="col-3"><div class="border rounded p-2"><div class="small text-muted">Margin</div><div class="fw-bold">${floatVal(row.MARGIN_PERCENT).toFixed(2)}%</div></div></div>
                </div>
                <div class="table-responsive text-start">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Ingredient</th><th class="text-end">Qty</th><th class="text-end">Rate</th><th class="text-end">Amount</th><th class="text-end">Available</th></tr></thead>
                        <tbody>${ingredientRows || '<tr><td colspan="5" class="text-center text-muted">No ingredients</td></tr>'}</tbody>
                    </table>
                </div>
            `,
            confirmButtonText: "OK"
        });
    };

    const setDefaultDates = () => {
        ["#recipe_stock_audit_from", "#recipe_stock_audit_to", "#WG_WASTAGE_DATE", "#rms_wastage_from", "#rms_wastage_to"].forEach(selector => {
            if (!$(selector).val()) {
                $(selector).val(todayInputDate());
            }
        });
    };

    const movementStatusBadge = (row) => intVal(row.IS_REVERSED) > 0 ? `<span class="badge bg-secondary">Reversed</span><div class="small text-muted">${escapeHtml(formatTime(row.REVERSED_ON))}</div>` : '<span class="badge bg-success">Active</span>';

    const load_recipe_stock_movements = () => {
        setDefaultDates();
        $.ajax({
            url: "/api/rms_order/get_recipe_stock_movements",
            type: "GET",
            data: {
                from: $("#recipe_stock_audit_from").val(),
                to: $("#recipe_stock_audit_to").val(),
                status: $("#recipe_stock_audit_status").val() || "ALL",
                search: ($("#recipe_stock_audit_search").val() || "").trim()
            },
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                recipeStockMovements = intVal(json.SUCCESS) > 0 ? (json.RS || []) : [];
                render_recipe_stock_movements(json.SUMMARY || {});
            },
            error: () => notifyError("Could not load recipe stock audit.", "Stock Audit")
        });
    };

    const render_recipe_stock_movements = (summary = {}) => {
        $("#recipe_stock_audit_rows").text(intVal(summary.ROW_COUNT || recipeStockMovements.length));
        $("#recipe_stock_audit_qty").text(qty(summary.TOTAL_QNTY));
        $("#recipe_stock_audit_amount").text(money(summary.TOTAL_AMOUNT));
        $("#recipe_stock_audit_active").text(intVal(summary.ACTIVE_COUNT));
        $("#recipe_stock_audit_reversed").text(intVal(summary.REVERSED_COUNT));
        const tbody = $("#recipe_stock_audit_table tbody");
        tbody.empty();
        if (recipeStockMovements.length === 0) {
            tbody.html('<tr><td colspan="7" class="rms-empty-state">No stock movements found</td></tr>');
            return;
        }
        recipeStockMovements.forEach(row => {
            const invoiceNo = row.VCH_NO || ("#" + row.SALE_MASTER_ID);
            tbody.append(`
                <tr>
                    <td><div class="fw-semibold">${escapeHtml(invoiceNo)}</div><div class="small text-muted">${escapeHtml(row.BUYER_NAME || "")}</div></td>
                    <td>${escapeHtml(row.FINISHED_ITEM_NAME || "-")}</td>
                    <td><div class="fw-semibold">${escapeHtml(row.RAW_ITEM_NAME || "-")}</div><div class="small text-muted">Stock #${intVal(row.STOCK_PRICE_ID)} / Godown ${intVal(row.GODOWN_ID)}</div></td>
                    <td class="text-end">${qty(row.QNTY)} ${escapeHtml(row.UNIT || "")}</td>
                    <td class="text-end">${money(row.AMOUNT)}<div class="small text-muted">@ ${money(row.RATE)}</div></td>
                    <td><div>${escapeHtml(formatTime(row.CREATE_ON))}</div><div class="small text-muted">${escapeHtml(row.CREATE_BY_NAME || "-")}</div></td>
                    <td>${movementStatusBadge(row)}</td>
                </tr>
            `);
        });
    };

    const save_rms_wastage_entry = () => {
        const pricingId = intVal($("#WG_PRICING_ID").val());
        const qnty = floatVal($("#WG_QNTY").val());
        if (pricingId <= 0 || qnty <= 0) {
            notifyError("Select item and enter wastage quantity.", "Wastage");
            return;
        }
        const btn = $("#save_rms_wastage_btn");
        btn.prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-2"></span>Saving...');
        $.ajax({
            url: "/api/rms_order/save_rms_wastage_entry",
            type: "POST",
            data: $("#rms_wastage_form").serialize(),
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                if (intVal(json.SUCCESS) > 0) {
                    notifySuccess("Wastage saved and stock reduced.", "Wastage");
                    $("#WG_QNTY").val("");
                    $("#WG_NOTE").val("");
                    load_rms_wastage_entries();
                    load_recipe_mappings();
                    load_recipe_profit_report();
                    load_purchase_reorder_suggestions();
                } else {
                    notifyError(json.MESSAGE || json.MASSAGE || "Wastage save failed.", "Wastage");
                }
            },
            error: () => notifyError("Wastage save failed.", "Wastage"),
            complete: () => btn.prop("disabled", false).html("Save")
        });
    };

    const load_rms_wastage_entries = () => {
        setDefaultDates();
        $.ajax({
            url: "/api/rms_order/get_rms_wastage_entries",
            type: "GET",
            data: {
                from: $("#rms_wastage_from").val(),
                to: $("#rms_wastage_to").val(),
                status: $("#rms_wastage_status").val() || "ALL",
                search: ($("#rms_wastage_search").val() || "").trim()
            },
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                rmsWastageRows = intVal(json.SUCCESS) > 0 ? (json.RS || []) : [];
                render_rms_wastage_entries(json.SUMMARY || {});
                update_main_metrics(json.SUMMARY || {});
            },
            error: () => notifyError("Could not load wastage entries.", "Wastage")
        });
    };

    const wastageStatusBadge = (row) => intVal(row.IS_REVERSED) > 0 ? `<span class="badge bg-secondary">Reversed</span><div class="small text-muted">${escapeHtml(row.REVERSED_BY_NAME || "-")}</div>` : '<span class="badge bg-danger">Stock Reduced</span>';

    const render_rms_wastage_entries = (summary = {}) => {
        $("#rms_wastage_rows").text(intVal(summary.ROW_COUNT || rmsWastageRows.length));
        $("#rms_wastage_qty").text(qty(summary.TOTAL_QNTY));
        $("#rms_wastage_amount").text(money(summary.TOTAL_AMOUNT));
        $("#rms_wastage_active").text(intVal(summary.ACTIVE_COUNT));
        $("#rms_wastage_reversed").text(intVal(summary.REVERSED_COUNT));
        const tbody = $("#rms_wastage_table tbody");
        tbody.empty();
        if (rmsWastageRows.length === 0) {
            tbody.html('<tr><td colspan="7" class="rms-empty-state">No wastage entries found</td></tr>');
            return;
        }
        rmsWastageRows.forEach(row => {
            const reversed = intVal(row.IS_REVERSED) > 0;
            const action = reversed ? '<span class="text-muted">-</span>' : `<button type="button" class="btn btn-sm btn-outline-danger" onclick="reverse_rms_wastage_entry(${intVal(row.ID)})">Reverse</button>`;
            tbody.append(`
                <tr>
                    <td>${escapeHtml(formatTime(row.WASTAGE_DATE))}<div class="small text-muted">${escapeHtml(row.CREATE_BY_NAME || "-")}</div></td>
                    <td><div class="fw-semibold">${escapeHtml(row.ITEM_NAME || "-")}</div><div class="small text-muted">Stock #${intVal(row.STOCK_PRICE_ID)}</div></td>
                    <td>${escapeHtml((row.REASON_TYPE || "WASTAGE").replace("_", " "))}<div class="small text-muted">${escapeHtml(row.NOTE || "")}</div></td>
                    <td class="text-end">${qty(row.QNTY)} ${escapeHtml(row.UNIT || "")}</td>
                    <td class="text-end">${money(row.AMOUNT)}<div class="small text-muted">@ ${money(row.RATE)}</div></td>
                    <td>${wastageStatusBadge(row)}</td>
                    <td class="text-center">${action}</td>
                </tr>
            `);
        });
    };

    window.reverse_rms_wastage_entry = (id) => {
        const runReverse = (reason) => {
            $.ajax({
                url: "/api/rms_order/reverse_rms_wastage_entry",
                type: "POST",
                data: {ID: id, REVERSE_REASON: reason || ""},
                headers: rmsHeaders(),
                success: (resp) => {
                    const json = parseApiResponse(resp);
                    if (intVal(json.SUCCESS) > 0) {
                        notifySuccess("Wastage reversed and stock restored.", "Wastage");
                        load_rms_wastage_entries();
                        load_recipe_mappings();
                        load_recipe_profit_report();
                        load_purchase_reorder_suggestions();
                    } else {
                        notifyError(json.MESSAGE || json.MASSAGE || "Wastage reverse failed.", "Wastage");
                    }
                },
                error: () => notifyError("Wastage reverse failed.", "Wastage")
            });
        };
        if (typeof Swal !== "undefined") {
            Swal.fire({title: "Reverse wastage?", input: "textarea", inputPlaceholder: "Reason for reversal", icon: "warning", showCancelButton: true, confirmButtonText: "Reverse"}).then(result => {
                if (result.isConfirmed) {
                    runReverse(result.value || "");
                }
            });
            return;
        }
        if (confirm("Reverse wastage?")) {
            runReverse("");
        }
    };

    const purchaseReorderSearchText = (row) => normalizeSearch([row.RAW_ITEM_NAME, row.STATUS, (row.MENU_ITEMS || []).join(" ")].join(" "));

    const purchaseReorderBadge = (status) => {
        status = (status || "OK").toString().toUpperCase();
        if (status === "OUT") {
            return '<span class="badge bg-danger">Out</span>';
        }
        if (status === "REORDER") {
            return '<span class="badge bg-warning text-dark">Reorder</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const load_purchase_reorder_suggestions = () => {
        $.ajax({
            url: "/api/rms_order/get_purchase_reorder_suggestions",
            type: "GET",
            data: {
                days: Math.min(90, Math.max(1, intVal($("#purchase_reorder_days").val() || 7))),
                cover_days: Math.min(30, Math.max(1, intVal($("#purchase_reorder_cover_days").val() || 3))),
                minimum_stock: Math.max(0, floatVal($("#purchase_reorder_minimum_stock").val() || 0))
            },
            headers: rmsHeaders(),
            success: (resp) => {
                const json = parseApiResponse(resp);
                purchaseReorderRows = intVal(json.SUCCESS) > 0 ? (json.RS || []) : [];
                const summary = json.SUMMARY || {};
                $("#purchase_reorder_item_count").text(intVal(summary.ITEM_COUNT || purchaseReorderRows.length));
                $("#purchase_reorder_count").text(intVal(summary.REORDER_COUNT));
                $("#purchase_reorder_out_count").text(intVal(summary.OUT_COUNT));
                $("#purchase_reorder_value").text(money(summary.ESTIMATED_PURCHASE_VALUE));
                render_purchase_reorder_suggestions();
                update_main_metrics(null, summary);
            },
            error: () => notifyError("Could not load purchase reorder suggestions.", "Purchase Plan")
        });
    };

    const render_purchase_reorder_suggestions = () => {
        const tbody = $("#purchase_reorder_table tbody");
        tbody.empty();
        const rows = purchaseReorderRows.filter(row => {
            const statusOk = purchaseReorderStatus === "ALL" || (row.STATUS || "OK").toString().toUpperCase() === purchaseReorderStatus;
            const searchOk = purchaseReorderSearch === "" || purchaseReorderSearch.split(" ").every(term => purchaseReorderSearchText(row).indexOf(term) >= 0);
            return statusOk && searchOk;
        });
        if (rows.length === 0) {
            tbody.html('<tr><td colspan="7" class="rms-empty-state">No purchase suggestions found</td></tr>');
            return;
        }
        rows.forEach(row => {
            const menuItems = (row.MENU_ITEMS || []).slice(0, 3).join(", ");
            const more = (row.MENU_ITEMS || []).length > 3 ? " +" + ((row.MENU_ITEMS || []).length - 3) : "";
            tbody.append(`
                <tr>
                    <td><div class="fw-semibold">${escapeHtml(row.RAW_ITEM_NAME || "-")}</div><div class="small text-muted">${escapeHtml(menuItems + more)}</div></td>
                    <td class="text-end">${qty(row.AVAILABLE_QNTY)} ${escapeHtml(row.UNIT || "")}</td>
                    <td class="text-end">${qty(row.OPEN_REQUIRED_QNTY)} ${escapeHtml(row.UNIT || "")}</td>
                    <td class="text-end">${qty(row.AVG_DAILY_REQUIRED_QNTY)} ${escapeHtml(row.UNIT || "")}</td>
                    <td class="text-end">${qty(row.REORDER_POINT_QNTY)} ${escapeHtml(row.UNIT || "")}</td>
                    <td class="text-end fw-semibold">${qty(row.SUGGESTED_QNTY)} ${escapeHtml(row.UNIT || "")}<div class="small text-muted">${money(row.ESTIMATED_VALUE)}</div></td>
                    <td>${purchaseReorderBadge(row.STATUS)}</td>
                </tr>
            `);
        });
    };

    const update_main_metrics = (wastageSummary = null, purchaseSummary = null) => {
        const mapped = recipePricingIds();
        const missingCount = productMaster.filter(product => isRecipeMenuProduct(product) && !mapped[intVal(product.ID)]).length;
        const shortageCount = recipeMappings.filter(row => intVal(row.HAS_SHORTAGE) > 0).length;
        const lowMarginCount = recipeProfitRows.filter(row => ["LOW_MARGIN", "LOSS"].indexOf((row.RISK || "OK").toString().toUpperCase()) >= 0).length;
        $("#metric_total_recipes").text(recipeMappings.length);
        $("#metric_missing_recipes").text(missingCount);
        $("#metric_stock_short").text(shortageCount);
        $("#metric_low_margin").text(lowMarginCount);
        if (wastageSummary) {
            $("#metric_wastage_today").text(money(wastageSummary.TOTAL_AMOUNT));
        }
        if (purchaseSummary) {
            $("#metric_purchase_value").text(money(purchaseSummary.ESTIMATED_PURCHASE_VALUE));
    }
    };

    const activateTabFromHash = () => {
        const hash = (window.location.hash || "").replace("#", "");
        const map = {
            missing: "#missing_tab",
            shortage: "#shortage_tab",
            profit: "#profit_tab",
            stock_audit: "#stock_audit_tab",
            wastage: "#wastage_tab",
            purchase: "#purchase_tab"
        };
        if (!map[hash]) {
            return;
        }
        const trigger = document.querySelector(`[data-bs-target="${map[hash]}"]`);
        if (trigger) {
            bootstrap.Tab.getOrCreateInstance(trigger).show();
        }
    };

    const loadTabData = (target) => {
        if (target === "#profit_tab") {
            load_recipe_profit_report();
        } else if (target === "#stock_audit_tab") {
            load_recipe_stock_movements();
        } else if (target === "#wastage_tab") {
            load_rms_wastage_entries();
        } else if (target === "#purchase_tab") {
            load_purchase_reorder_suggestions();
        }
    };

    $(document).ready(function () {
        fillProductSelects();
        setDefaultDates();
        load_recipe_mappings();
        load_recipe_profit_report();
        load_rms_wastage_entries();
        load_purchase_reorder_suggestions();
        activateTabFromHash();


        $("#hero_add_recipe_btn, #top_add_recipe_btn, #add_recipe_btn").on("click", () => open_recipe_modal(0));
        $("#refresh_recipe_btn").on("click", load_recipe_mappings);
        $("#submit_recipe_form_btn").on("click", save_recipe_mapping);
        $("#add_recipe_raw_btn").on("click", () => {
            recipeRawRows.push({RAW_PRICING_ID: 0, STANDARD_QNTY: 1, WASTAGE_PERCENTAGE: 0, GODOWN_ID: 0});
            render_recipe_raw_rows();
            update_recipe_preview();
        });
        $("#RC_FINISHED_PRICING_ID, #RC_STANDARD_QNTY").on("change input", update_recipe_preview);
        $("#recipe_search").on("input", function () {
            recipeSearch = normalizeSearch($(this).val());
            render_recipe_mappings();
        });
        $("#missing_recipe_search").on("input", function () {
            missingRecipeSearch = normalizeSearch($(this).val());
            render_missing_recipes();
        });
        $("#missing_recipe_show_all").on("change", function () {
            missingRecipeShowAll = $(this).is(":checked");
            render_missing_recipes();
        });
        $("#shortage_recipe_search").on("input", function () {
            shortageRecipeSearch = normalizeSearch($(this).val());
            render_recipe_shortages();
        });
        $("#recipe_profit_search").on("input", function () {
            recipeProfitSearch = normalizeSearch($(this).val());
            render_recipe_profit_report();
        });
        $("#recipe_profit_risk").on("change", function () {
            recipeProfitRisk = ($(this).val() || "ALL").toString().toUpperCase();
            render_recipe_profit_report();
        });
        $("#recipe_profit_refresh_btn").on("click", load_recipe_profit_report);
        $("#recipe_stock_audit_refresh_btn, #recipe_stock_audit_from, #recipe_stock_audit_to, #recipe_stock_audit_status").on("change click", load_recipe_stock_movements);
        $("#recipe_stock_audit_search").on("input", load_recipe_stock_movements);
        $("#save_rms_wastage_btn").on("click", save_rms_wastage_entry);
        $("#rms_wastage_refresh_btn, #rms_wastage_from, #rms_wastage_to, #rms_wastage_status").on("change click", load_rms_wastage_entries);
        $("#rms_wastage_search").on("input", load_rms_wastage_entries);
        $("#purchase_reorder_refresh_btn, #purchase_reorder_days, #purchase_reorder_cover_days, #purchase_reorder_minimum_stock").on("change click", load_purchase_reorder_suggestions);
        $("#purchase_reorder_status").on("change", function () {
            purchaseReorderStatus = ($(this).val() || "ALL").toString().toUpperCase();
            render_purchase_reorder_suggestions();
        });
        $("#purchase_reorder_search").on("input", function () {
            purchaseReorderSearch = normalizeSearch($(this).val());
            render_purchase_reorder_suggestions();
        });
        $("#recipe_workspace_tabs button[data-bs-toggle='tab']").on("shown.bs.tab", function (event) {
            loadTabData($(event.target).data("bs-target"));
        });
        $(window).on("hashchange", activateTabFromHash);
    });
</script>
