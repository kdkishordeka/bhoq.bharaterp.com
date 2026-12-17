<?php
$rmsManagementTools = [
    "tables" => ["title" => "Manage Tables", "add" => "Add table", "editor" => "Table details", "columns" => ["Table", "Section", "Capacity"]],
    "users" => [
        "title" => "Users / Waiters", "add" => "Add user", "save" => "Save user", "icon" => "ti-users",
        "search_id" => "rms_staff_search", "search" => "Search staff", "search_label" => "Search staff by name, phone, email, or role",
        "columns" => ["Name", "Phone", "Email", "Role"]
    ],
    "kitchen_stations" => [
        "title" => "Kitchen Stations", "add" => "Add mapping", "save" => "Save mapping", "icon" => "ti-chef-hat",
        "search_id" => "rms_station_search", "search" => "Search", "search_label" => "Search mappings by product, station, or sort order",
        "columns" => ["Product", "Station", "Sort order"]
    ]
];
?>
<style>
    .offcanvas.offcanvas-end.rms-management-sidebar {
        width: min(100vw, 820px) !important;
    }
    .offcanvas.offcanvas-end.rms-management-editor {
        width: min(100vw, 560px) !important;
    }
    .rms-management-sidebar .offcanvas-header {
        gap: 12px;
        border-bottom: 1px solid #e5dfee;
    }
    .rms-management-sidebar .offcanvas-title {
        font-size: clamp(17px, 3vw, 22px);
    }
    .rms-management-sidebar .btn,
    .rms-directory-form :is(.form-control, .form-select),
    .rms-management-editor :is(.btn, .form-control, .form-select) {
        min-height: 44px;
    }
    .rms-management-sidebar .table {
        width: 100%;
    }
    .rms-management-sidebar .table-responsive {
        display: block;
    }
    .rms-management-sidebar td {
        vertical-align: middle;
        white-space: normal;
        overflow-wrap: anywhere;
    }
    .rms-management-sidebar .dataTables_filter input {
        width: min(100%, 320px);
        min-height: 40px;
    }
    .rms-management-sidebar .dataTables_filter label {
        max-width: 100%;
    }
    .rms-management-sidebar .pagination {
        flex-wrap: wrap;
    }
    @media (max-width: 767px) {
        .rms-management-sidebar .dataTables_filter input {
            display: block;
            margin: 4px 0;
        }
        .rms-management-sidebar .table-responsive {
            overflow-x: visible;
        }
        .rms-management-sidebar thead {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip-path: inset(50%);
        }
        .rms-management-sidebar tbody {
            display: grid;
            gap: 8px;
        }
        .rms-management-sidebar tbody tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            border: 1px solid #e5dfee;
            border-radius: 8px;
        }
        .rms-management-sidebar tbody td { border: 0; }
        .rms-management-sidebar td[data-label]:not([data-label="Actions"])::before {
            content: attr(data-label);
            display: block;
            color: #5f586c;
            font-size: 12px;
            font-weight: 600;
        }
        .rms-management-sidebar td:is([data-label="Actions"], .dataTables_empty) {
            grid-column: 1 / -1;
        }
    }
    .offcanvas.offcanvas-end.rms-directory-sidebar {
        width: min(100%, 760px) !important;
    }
    .rms-directory-sidebar {
        --directory-surface: #fff;
        --directory-canvas: #f7f5fa;
        --directory-border: #e4deec;
        --directory-text: #241938;
        --directory-muted: #655a73;
        --directory-accent: #452184;
        --directory-accent-bg: #efe9f8;
        --directory-cleaner: #1b635a;
        --directory-cleaner-bg: #e2f3ef;
        --directory-gutter: clamp(14px, 3vw, 24px);
        color: var(--directory-text);
    }
    [data-theme="dark"] .rms-directory-sidebar {
        --directory-surface: #241c30;
        --directory-canvas: #1c1527;
        --directory-border: #453953;
        --directory-text: #f6f1fc;
        --directory-muted: #c9bdd9;
        --directory-accent: #e5d4ff;
        --directory-accent-bg: #493461;
        --directory-cleaner: #b0e2d8;
        --directory-cleaner-bg: #234840;
    }
    .rms-directory-sidebar .offcanvas-header {
        gap: 12px;
        padding: 16px var(--directory-gutter);
        border-bottom: 1px solid var(--directory-border);
        background: var(--directory-surface);
    }
    .rms-directory-sidebar .offcanvas-title {
        flex: 1;
        margin: 0;
        color: var(--directory-text);
        font-size: clamp(18px, 4vw, 22px);
        font-weight: 700;
    }
    .rms-directory-panel-icon {
        display: grid;
        flex: 0 0 44px;
        width: 44px;
        height: 44px;
        place-items: center;
        border-radius: 12px;
        background: var(--directory-accent-bg);
        color: var(--directory-accent);
        font-size: 22px;
    }
    .rms-directory-sidebar .rms-directory-close {
        display: grid;
        flex: 0 0 44px;
        width: 44px;
        padding: 0;
        place-items: center;
        border: 1px solid var(--directory-border);
        border-radius: 10px;
        color: var(--directory-muted);
        font-size: 20px;
    }
    .rms-directory-sidebar .rms-directory-close:hover {
        background: var(--directory-accent-bg);
        color: var(--directory-accent);
    }
    .rms-directory-sidebar .offcanvas-body {
        padding: var(--directory-gutter);
        background: var(--directory-canvas);
    }
    .rms-directory-toolbar {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 16px;
    }
    .rms-directory-toolbar .btn { flex-shrink: 0; }
    .rms-directory-search { position: relative; flex: 1; min-width: 0; }
    .rms-directory-search .ti {
        position: absolute;
        top: 50%;
        left: 13px;
        transform: translateY(-50%);
        color: var(--directory-muted);
        font-size: 18px;
        pointer-events: none;
    }
    .rms-directory-search .form-control {
        min-height: 44px;
        padding-left: 38px;
        border-color: var(--directory-border);
        background: var(--directory-surface);
        color: var(--directory-text);
    }
    .rms-directory-search input::placeholder { color: var(--directory-muted); }
    .rms-directory-search input:focus-visible,
    .rms-directory-sidebar .rms-directory-close:focus-visible {
        outline: 2px solid var(--directory-accent);
        outline-offset: 2px;
    }
    .rms-directory-status:empty { display: none; }
    .rms-directory-status { color: var(--directory-muted); }
    .rms-directory-sidebar .table-responsive {
        padding: 0;
        border: 1px solid var(--directory-border);
        border-radius: 12px;
        background: var(--directory-surface);
    }
    .rms-directory-sidebar [hidden],
    .rms-directory-sidebar .rms-directory-table-empty thead { display: none; }
    .rms-directory-sidebar table.dataTable { margin: 0 !important; }
    .rms-directory-sidebar .table th {
        padding: 12px;
        background: var(--directory-canvas);
        color: var(--directory-muted);
        font-size: 13px;
    }
    .rms-directory-sidebar .table tbody td {
        padding: 10px 12px;
        border-color: var(--directory-border);
        background: var(--directory-surface);
        color: var(--directory-text);
        font-size: 14px;
        font-weight: 400;
    }
    #rms_manage_users th:nth-child(2) { width: 120px; }
    #rms_manage_users th:nth-child(4) { width: 90px; }
    #rms_manage_users th:last-child { width: 82px; }
    #rms_manage_kitchen_stations th:nth-child(2) { width: 140px; }
    #rms_manage_kitchen_stations th:nth-child(3) { width: 100px; }
    #rms_manage_kitchen_stations th:last-child { width: 146px; }
    .rms-directory-sidebar .table tbody td:is([data-label="Name"], [data-label="Product"]) { font-weight: 600; }
    .rms-directory-sidebar .rms-directory-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 6px;
        background: var(--directory-accent-bg);
        color: var(--directory-accent);
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }
    .rms-directory-sidebar .rms-directory-badge[data-role="cleaner"] {
        background: var(--directory-cleaner-bg);
        color: var(--directory-cleaner);
    }
    .rms-directory-sidebar td[data-label="Station"] .rms-directory-badge { white-space: normal; }
    .rms-directory-empty { padding: 24px 8px; text-align: center; }
    .rms-directory-empty .rms-directory-panel-icon { margin: 0 auto 12px; }
    .rms-directory-empty h3 { margin: 0 0 5px; color: var(--directory-text); font-size: 16px; }
    .rms-directory-empty p { margin: 0; color: var(--directory-muted); font-weight: 400; }
    .rms-directory-pagination {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 10px 12px;
        color: var(--directory-muted);
        font-size: 13px;
    }
    .rms-directory-sidebar .rms-directory-pagination .dataTables_info {
        display: block;
        float: none;
        margin: 0;
        padding: 0;
        color: inherit;
        font-size: inherit;
    }
    .rms-directory-sidebar .rms-directory-pagination .dataTables_paginate { padding: 0; }
    .rms-directory-sidebar .rms-directory-pagination .pagination {
        justify-content: flex-start;
        gap: 4px;
        margin: 0;
    }
    .rms-directory-sidebar .rms-directory-pagination .pagination li.page-item {
        width: auto;
        margin: 0;
    }
    .rms-directory-sidebar .rms-directory-pagination .pagination .page-item .page-link {
        width: auto;
        min-width: 34px;
        height: 36px;
        padding: 0 8px;
        border-radius: 6px !important;
        white-space: nowrap;
    }
    .rms-directory-form:not([hidden]) {
        display: flex;
        flex: 1;
        flex-direction: column;
        min-height: 0;
    }
    .rms-directory-fields {
        padding: 16px;
        border: 1px solid var(--directory-border);
        border-radius: 12px;
        background: var(--directory-surface);
    }
    .rms-directory-footer {
        padding: 14px var(--directory-gutter);
        border-top: 1px solid var(--directory-border);
        background: var(--directory-surface);
    }
    @media (max-width: 767px) {
        .rms-directory-sidebar .table-responsive { border: 0; background: transparent; }
        .rms-directory-sidebar tbody tr {
            grid-template-columns: minmax(0, 1fr) auto;
            overflow: hidden;
            border-color: var(--directory-border);
            background: var(--directory-surface);
        }
        .rms-directory-sidebar td[data-label="Name"] { grid-area: 1 / 1; }
        .rms-directory-sidebar td[data-label="Role"] { grid-area: 1 / 2; }
        .rms-directory-sidebar td[data-label="Product"],
        .rms-directory-sidebar td[data-label="Email"],
        .rms-directory-sidebar td[data-label="Phone"] { grid-column: 1 / -1; }
        .rms-directory-sidebar td[data-label]:not([data-label="Actions"])::before { color: var(--directory-muted); }
        .rms-directory-sidebar td[data-label="Actions"] { border-top: 1px solid var(--directory-border); }
        .rms-directory-sidebar .rms-directory-pagination { padding-inline: 0; }
    }
</style>
<?php foreach ($rmsManagementTools as $tool => $panel) { ?>
    <?php $hasDirectory = isset($panel["search_id"]); ?>
    <div class="offcanvas offcanvas-end rms-management-sidebar<?= $hasDirectory ? ' rms-directory-sidebar' : '' ?>" tabindex="-1" id="rms_manage_<?= $tool ?>" aria-labelledby="rms_manage_title_<?= $tool ?>">
        <header class="offcanvas-header">
            <?php if ($hasDirectory) { ?><span class="rms-directory-panel-icon" aria-hidden="true"><i class="ti <?= $panel["icon"] ?>"></i></span><?php } ?>
            <h2 class="offcanvas-title" id="rms_manage_title_<?= $tool ?>"><?= $panel["title"] ?></h2>
            <?php if ($hasDirectory) { ?>
                <button type="button" class="btn rms-directory-close" data-bs-dismiss="offcanvas" aria-label="Back to dashboard"><i class="ti ti-x" aria-hidden="true"></i></button>
            <?php } else { ?>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="offcanvas">
                    <i class="ti ti-arrow-left me-1" aria-hidden="true"></i>Dashboard
                </button>
            <?php } ?>
        </header>
        <div class="offcanvas-body"<?= $hasDirectory ? ' data-rms-directory-list' : '' ?>>
            <div class="<?= $hasDirectory ? 'rms-directory-toolbar' : 'mb-3' ?>">
                <?php if ($hasDirectory) { ?>
                    <div class="rms-directory-search">
                        <label for="<?= $panel["search_id"] ?>" class="visually-hidden"><?= $panel["search_label"] ?></label>
                        <i class="ti ti-search" aria-hidden="true"></i>
                        <input class="form-control" type="search" id="<?= $panel["search_id"] ?>" placeholder="<?= $panel["search"] ?>" data-rms-directory-search autocomplete="off" disabled>
                    </div>
                <?php } ?>
                <button type="button" class="btn btn-primary" data-rms-edit="0">
                    <i class="ti ti-plus me-1" aria-hidden="true"></i><?= $panel["add"] ?>
                </button>
            </div>
            <p class="small <?= $hasDirectory ? 'rms-directory-status' : 'text-muted' ?>" data-rms-list-status role="status"></p>
            <div class="table-responsive"<?= $hasDirectory ? ' hidden' : '' ?>>
                <table class="table table-sm" role="table" aria-label="<?= $panel["title"] ?>">
                    <thead>
                        <tr>
                            <?php foreach ($panel["columns"] as $column) { ?>
                                <th scope="col"><?= $column ?></th>
                            <?php } ?>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    <?php if ($hasDirectory) { ?>
        <form class="rms-directory-form" id="rms_edit_<?= $tool ?>" hidden>
    <?php } else { ?>
        </div>
        <form class="offcanvas offcanvas-end rms-management-editor" tabindex="-1" id="rms_edit_<?= $tool ?>" aria-labelledby="rms_edit_title_<?= $tool ?>">
            <header class="offcanvas-header bg-dark text-white">
                <h2 class="offcanvas-title h5 mb-0 text-white" id="rms_edit_title_<?= $tool ?>"><?= $panel["editor"] ?></h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close editor"></button>
            </header>
    <?php } ?>
        <div class="offcanvas-body">
            <input type="hidden" name="ID" value="0">
            <?php if ($tool === "tables") { ?>
                <div class="mb-3">
                    <label class="form-label" for="rms_table_name">Table name</label>
                    <input class="form-control" id="rms_table_name" name="TABLE_NAME" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label" for="rms_table_number">Table number</label>
                        <input class="form-control" id="rms_table_number" name="TABLE_NUMBER" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="rms_table_capacity">Capacity</label>
                        <input type="number" class="form-control" id="rms_table_capacity" name="SEATING_CAPACITY" value="0">
                    </div>
                </div>
                <label class="form-label" for="rms_table_section">Section</label>
                <select class="form-select" id="rms_table_section" name="SECTION" required>
                    <option value="">Select section</option>
                    <?php foreach ($table_sections as $section) { ?>
                        <option><?= htmlspecialchars($section["TYPE_NAME"], ENT_QUOTES, "UTF-8") ?></option>
                    <?php } ?>
                </select>
            <?php } elseif ($tool === "users") { ?>
                <div class="rms-directory-fields">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="rms_user_name">Name</label>
                            <input class="form-control" id="rms_user_name" name="NAME" required>
                        </div>
                        <div class="col-12 col-sm-5">
                            <label class="form-label" for="rms_user_phone">Phone</label>
                            <input type="tel" class="form-control" id="rms_user_phone" name="PHONE" required>
                        </div>
                        <div class="col-12 col-sm-7">
                            <label class="form-label" for="rms_user_email">Email</label>
                            <input type="text" inputmode="email" class="form-control" id="rms_user_email" name="EMAIL" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="rms_user_access">Access role</label>
                            <select class="form-select" id="rms_user_access" name="ACCESS" required>
                                <option value="WAITER">Waiter</option>
                                <option value="CLEANER">Cleaner</option>
                            </select>
                        </div>
                    </div>
                </div>
            <?php } else { ?>
                <input type="hidden" name="ITEM_ID" value="0">
                <div class="rms-directory-fields">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="rms_station_product">Product</label>
                            <select class="form-select" id="rms_station_product" name="PRICING_ID" required>
                                <option value="">Select product</option>
                                <?php foreach ($products as $product) { ?>
                                    <?php $batch = isset($product["BATCH_NO"]) ? trim($product["BATCH_NO"]) : ""; ?>
                                    <option value="<?= intval($product["ID"]) ?>" data-item-id="<?= intval($product["INV_ID"]) ?>"><?= htmlspecialchars($product["ITEM_NAME"] . ($batch !== "" ? " - " . $batch : ""), ENT_QUOTES, "UTF-8") ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-7">
                            <label class="form-label" for="rms_station_code">Station</label>
                            <select class="form-select" id="rms_station_code" name="STATION_CODE" required>
                                <option value="KITCHEN">Kitchen</option>
                                <option value="BAR">Bar</option>
                                <option value="TANDOOR">Tandoor</option>
                                <option value="PACKING">Packing</option>
                                <option value="DESSERT">Dessert</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-5">
                            <label class="form-label" for="rms_station_sort">Sort order</label>
                            <input type="number" class="form-control" id="rms_station_sort" name="SORT_ORDER" value="0">
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
        <footer class="d-flex gap-2 <?= $hasDirectory ? 'rms-directory-footer' : 'p-3 border-top' ?>">
            <button type="button" class="btn btn-outline-secondary flex-fill" <?= $hasDirectory ? 'data-rms-cancel' : 'data-bs-dismiss="offcanvas"' ?>>Cancel</button>
            <button type="submit" class="btn btn-primary flex-fill"><?= $hasDirectory ? $panel["save"] : 'Save' ?></button>
        </footer>
    </form>
    <?php if ($hasDirectory) { ?></div><?php } ?>
<?php } ?>
