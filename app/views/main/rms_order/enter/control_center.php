<?php
require view_path . "/global/head.php";

$sections = [
    [
        "title" => "Daily Operations",
        "subtitle" => "Fast screens for live restaurant work",
        "items" => [
            ["title" => "Restaurant Dashboard", "text" => "Tables, current orders and quick billing.", "icon" => "ti ti-layout-dashboard", "href" => "/order/dashboard", "class" => "primary"],
            ["title" => "Online / QR Orders", "text" => "Approve public QR orders and manage delivery tokens.", "icon" => "ti ti-truck-delivery", "href" => "/order/dashboard?tool=online_orders", "class" => "warning"],
            ["title" => "Kitchen Display", "text" => "KOT preparation screen for kitchen staff.", "icon" => "ti ti-chef-hat", "href" => "/order/kitchen_display", "class" => "info"],
            ["title" => "Live Queue", "text" => "Takeaway and delivery token screen.", "icon" => "ti ti-ticket", "href" => "/order/live_queue", "class" => "purple"]
        ]
    ],
    [
        "title" => "Recipe & Food Cost",
        "subtitle" => "Control recipe, ingredient stock and food margin",
        "items" => [
            ["title" => "Restaurant Recipes", "text" => "Create menu recipes and ingredient mapping.", "icon" => "ti ti-bowl", "href" => "/order/recipes", "class" => "teal"],
            ["title" => "Recipe Stock Audit", "text" => "Track stock deducted from sale invoices.", "icon" => "ti ti-clipboard-list", "href" => "/order/recipes#stock_audit", "class" => "purple"],
            ["title" => "Recipe Profit", "text" => "Compare sale price, recipe cost and margin.", "icon" => "ti ti-chart-line", "href" => "/order/recipes#profit", "class" => "success"],
            ["title" => "Wastage", "text" => "Post and reverse kitchen wastage entries.", "icon" => "ti ti-trash", "href" => "/order/recipes#wastage", "class" => "danger"],
            ["title" => "Purchase Plan", "text" => "Ingredient reorder suggestions from sales and recipes.", "icon" => "ti ti-shopping-bag", "href" => "/order/recipes#purchase", "class" => "primary"],
            ["title" => "Availability", "text" => "Stop unavailable items from POS, waiter and QR menu.", "icon" => "ti ti-circle-off", "href" => "/order/item_availability", "class" => "danger"]
        ]
    ],
    [
        "title" => "Reports & Audit",
        "subtitle" => "Manager reports for sales, controls and reconciliation",
        "items" => [
            ["title" => "Restaurant Reports", "text" => "Daily sales, waiter, table, discount and customer reports.", "icon" => "ti ti-report-analytics", "href" => "/order/reports", "class" => "success"],
            ["title" => "Reconciliation", "text" => "Check KOT, sale, inventory and account posting.", "icon" => "ti ti-scale", "href" => "/order/reports/audit", "class" => "dark"],
            ["title" => "Price Override Audit", "text" => "Find sold price differences and below-cost selling.", "icon" => "ti ti-discount-2", "href" => "/order/reports/audit", "class" => "warning"],
            ["title" => "API Documentation", "text" => "Endpoint and sample payload guide for integrations.", "icon" => "ti ti-api", "href" => "/order/api_docs", "class" => "info"]
        ]
    ],
    [
        "title" => "Setup & Settings",
        "subtitle" => "Configuration used by restaurant operations",
        "items" => [
            ["title" => "Restaurant Menu", "text" => "Manage all menu items, prices and categories.", "icon" => "ti ti-list-details", "href" => "/order/menu", "class" => "primary"],
            ["title" => "Manage Tables", "text" => "Create, edit and organize dining tables.", "icon" => "ti ti-table", "href" => "/order/dashboard?tool=tables", "class" => "orange"],
            ["title" => "Table Sections", "text" => "Manage restaurant floor sections.", "icon" => "ti ti-layout-grid", "href" => "/order/table_section", "class" => "secondary"],
            ["title" => "Users / Waiters", "text" => "Create waiters, cleaners and manager PIN users.", "icon" => "ti ti-users", "href" => "/order/dashboard?tool=users", "class" => "info"],
            ["title" => "Kitchen Stations", "text" => "Map items to kitchen counters or stations.", "icon" => "ti ti-chef-hat", "href" => "/order/dashboard?tool=kitchen_stations", "class" => "cyan"],
            ["title" => "Printer Setup", "text" => "Connect and test printers for kitchen tickets, order tokens and invoices.", "icon" => "ti ti-printer", "href" => "/setting/printer", "class" => "teal"],
            ["title" => "Price Rules", "text" => "Set restaurant price rules and controls.", "icon" => "ti ti-discount-2", "href" => "/order/price_rules", "class" => "indigo"],
            ["title" => "Pricing Schemes", "text" => "Manage pricing schemes, category rule matrices, margin safeguards and approval workflow.", "icon" => "ti ti-tags", "href" => "/order/pricing_schemes", "class" => "purple"],
            ["title" => "RMS Settings", "text" => "QR, payment, discount, waiter and table rules.", "icon" => "ti ti-settings", "href" => "/order/dashboard?tool=settings", "class" => "dark"]
        ]
    ]
];
?>
<style>
    .rms-control-shell {
        background: #f8fafc;
        min-height: 100vh;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }
    
    .rms-control-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #fff;
        border-radius: 16px;
        padding: 32px 36px;
        margin-bottom: 28px;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.2), 0 8px 10px -6px rgba(15, 23, 42, 0.1);
        position: relative;
        overflow: hidden;
    }
    
    .rms-control-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.03) 0%, transparent 60%);
        opacity: 0.8;
        pointer-events: none;
    }
    
    .rms-control-hero h2 {
        font-weight: 700;
        letter-spacing: -0.02em;
        margin-bottom: 8px;
    }
    
    .rms-control-hero p {
        color: #94a3b8;
        margin-bottom: 0;
        font-size: 15px;
        max-width: 600px;
        line-height: 1.5;
    }
    
    .rms-control-section {
        margin-bottom: 36px;
    }
    
    .rms-control-section-title {
        display: flex;
        justify-content: space-between;
        align-items: end;
        gap: 12px;
        margin-bottom: 16px;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 12px;
    }
    
    .rms-control-section-title h5 {
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 4px;
        letter-spacing: -0.01em;
        font-size: 1.15rem;
    }
    
    .rms-control-section-title .badge {
        font-weight: 600;
        padding: 6px 10px;
        background: #fff !important;
        color: #475569 !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 8px;
    }
    
    .rms-control-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 20px;
    }
    
    .rms-control-card {
        display: flex;
        gap: 16px;
        min-height: 124px;
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 16px;
        background: #fff;
        color: #0f172a;
        padding: 20px;
        text-decoration: none !important;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -2px rgba(0, 0, 0, 0.02);
    }
    
    .rms-control-card:hover {
        color: #0f172a;
        border-color: transparent;
        background: #ffffff;
        box-shadow: 0 20px 25px -5px rgba(15, 23, 42, 0.08), 0 8px 10px -6px rgba(15, 23, 42, 0.04);
        transform: translateY(-4px);
    }
    
    .rms-control-card:hover .rms-control-icon {
        transform: scale(1.08);
    }
    
    .rms-control-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 48px;
        font-size: 24px;
        transition: transform 0.25s ease;
    }
    
    .rms-control-card h6 {
        margin: 0 0 6px;
        font-weight: 700;
        font-size: 15px;
        color: #1e293b;
        letter-spacing: -0.01em;
    }
    
    .rms-control-card p {
        margin: 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.45;
    }
    
    /* Modern Soft Icon Colors */
    .rms-control-icon.primary { background: rgba(37, 99, 235, 0.1); color: #2563eb; }
    .rms-control-icon.info { background: rgba(14, 165, 233, 0.1); color: #0ea5e9; }
    .rms-control-icon.warning { background: rgba(245, 158, 11, 0.12); color: #d97706; }
    .rms-control-icon.success { background: rgba(22, 163, 74, 0.1); color: #16a34a; }
    .rms-control-icon.danger { background: rgba(220, 38, 38, 0.1); color: #dc2626; }
    .rms-control-icon.dark { background: rgba(30, 41, 59, 0.1); color: #1e293b; }
    .rms-control-icon.purple { background: rgba(124, 58, 237, 0.1); color: #7c3aed; }
    .rms-control-icon.teal { background: rgba(13, 148, 136, 0.1); color: #0d9488; }
    .rms-control-icon.orange { background: rgba(234, 88, 12, 0.1); color: #ea580c; }
    .rms-control-icon.cyan { background: rgba(8, 145, 178, 0.1); color: #0891b2; }
    .rms-control-icon.indigo { background: rgba(79, 70, 229, 0.1); color: #4f46e5; }
    .rms-control-icon.secondary { background: rgba(100, 116, 139, 0.1); color: #475569; }
    
    @media (max-width: 1400px) {
        .rms-control-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 991px) {
        .rms-control-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 767px) {
        .rms-control-grid { grid-template-columns: repeat(1, minmax(0, 1fr)); }
        .rms-control-section-title { flex-direction: column; align-items: flex-start; gap: 8px; }
    }
</style>
<div class="page-wrapper rms-control-shell">
    <div class="content">
        <div class="page-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Restaurant Control Center</h4>
                    <h6>Manager menu for operations, food cost, reports and settings</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li><a href="/order/dashboard" data-bs-toggle="tooltip" data-bs-placement="top" title="Dashboard"><i class="ti ti-layout-dashboard"></i></a></li>
                <li><a href="/order/reports" data-bs-toggle="tooltip" data-bs-placement="top" title="Reports"><i class="ti ti-report"></i></a></li>
            </ul>
        </div>

        <div class="rms-control-hero">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <div class="text-uppercase small text-white-50 mb-1">Restaurant module</div>
                    <h2 class="mb-2">One place to control restaurant setup and reports</h2>
                    <p>Dashboard stays focused on live tables. Manager tools now live here, grouped by operation, food cost, audit and settings.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="/order/dashboard" class="btn btn-light me-2"><i class="ti ti-arrow-left me-1"></i>Dashboard</a>
                    <a href="/order/reports" class="btn btn-primary"><i class="ti ti-report-analytics me-1"></i>Reports</a>
                </div>
            </div>
        </div>

        <?php foreach ($sections as $section): ?>
            <section class="rms-control-section">
                <div class="rms-control-section-title">
                    <div>
                        <h5><?= htmlspecialchars($section["title"], ENT_QUOTES, "UTF-8") ?></h5>
                        <div class="text-muted"><?= htmlspecialchars($section["subtitle"], ENT_QUOTES, "UTF-8") ?></div>
                    </div>
                    <span class="badge bg-light text-dark border"><?= count($section["items"]) ?> options</span>
                </div>
                <div class="rms-control-grid">
                    <?php foreach ($section["items"] as $item): ?>
                        <a class="rms-control-card" href="<?= htmlspecialchars($item["href"], ENT_QUOTES, "UTF-8") ?>">
                            <span class="rms-control-icon <?= htmlspecialchars($item["class"], ENT_QUOTES, "UTF-8") ?>"><i class="<?= htmlspecialchars($item["icon"], ENT_QUOTES, "UTF-8") ?>"></i></span>
                            <span>
                                <h6><?= htmlspecialchars($item["title"], ENT_QUOTES, "UTF-8") ?></h6>
                                <p><?= htmlspecialchars($item["text"], ENT_QUOTES, "UTF-8") ?></p>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>
