<?php $row = $data["ROW"] ?>
<?php require view_path . "/global/head.php"; ?>

<style>
    /* ==========================================================================
       Custom Bulletproof Toggle Switch (Immune to theme CSS overrides)
       ========================================================================== */
    .perm-toggle-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 22px;
        cursor: pointer;
        margin: 0;
        vertical-align: middle;
        user-select: none;
    }
    .perm-toggle-switch input {
        opacity: 0;
        width: 0;
        height: 0;
        position: absolute;
        margin: 0;
        pointer-events: none;
    }
    .perm-slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #cbd5e1;
        border: 1.5px solid #94a3b8;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 22px;
        box-shadow: inset 0 1px 2px rgba(0,0,0,0.08);
    }
    .perm-slider:before {
        position: absolute;
        content: "";
        height: 16px;
        width: 16px;
        left: 2px;
        bottom: 1.5px;
        background-color: #ffffff;
        box-shadow: 0 2px 4px rgba(0,0,0,0.25);
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 50%;
    }
    .perm-toggle-switch:hover .perm-slider {
        border-color: #64748b;
        background-color: #94a3b8;
    }

    /* Checked States */
    .perm-toggle-switch input:checked + .perm-slider {
        background-color: #2563eb;
        border-color: #1d4ed8;
    }
    .perm-toggle-switch input:checked + .perm-slider:before {
        transform: translateX(19px);
    }

    /* Specific Switch Color Variants */
    .switch-read input:checked + .perm-slider {
        background-color: #0284c7 !important;
        border-color: #0369a1 !important;
    }
    .switch-create input:checked + .perm-slider {
        background-color: #16a34a !important;
        border-color: #15803d !important;
    }
    .switch-update input:checked + .perm-slider {
        background-color: #ea580c !important;
        border-color: #c2410c !important;
    }
    .switch-delete input:checked + .perm-slider {
        background-color: #dc2626 !important;
        border-color: #b91c1c !important;
    }
    .switch-all input:checked + .perm-slider {
        background-color: #7c3aed !important;
        border-color: #6d28d9 !important;
    }

    /* Indeterminate State (Partial selection) */
    .perm-toggle-switch input.is-indeterminate + .perm-slider {
        background-color: #64748b !important;
        border-color: #475569 !important;
    }
    .perm-toggle-switch input.is-indeterminate + .perm-slider:before {
        transform: translateX(10px);
    }

    /* ==========================================================================
       Layout, Cards & High-Contrast Typography
       ========================================================================== */
    .perm-section-card {
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.04);
        margin-bottom: 20px;
        overflow: hidden;
        transition: box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .perm-section-card:hover {
        border-color: #94a3b8;
        box-shadow: 0 4px 14px rgba(0,0,0,0.08);
    }
    .perm-section-header {
        background: #f1f5f9;
        border-bottom: 1px solid #cbd5e1;
        padding: 12px 18px;
        cursor: pointer;
        user-select: none;
    }
    .perm-section-header:hover {
        background: #e2e8f0;
    }
    .perm-section-icon {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    .perm-control-pill {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 20px;
        padding: 3px 10px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        display: inline-flex;
        align-items: center;
    }
    .perm-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .perm-table th {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        background: #f8fafc;
        color: #334155;
        padding: 12px 16px;
        border-bottom: 2px solid #cbd5e1;
    }
    .perm-table td {
        padding: 12px 16px;
        vertical-align: middle;
        border-bottom: 1px solid #e2e8f0;
        font-size: 13px;
        background: #ffffff;
    }
    .perm-table tr:nth-child(even) td {
        background-color: #fbfcfe;
    }
    .perm-table tr:hover td {
        background-color: #f1f5f9;
    }
    .preset-btn {
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        font-size: 12px;
        font-weight: 600;
    }
    .preset-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(0,0,0,0.15);
    }
</style>

<div class="page-wrapper">
    <div class="content p-3">
        <!-- 1. Top User Profile Card (High Contrast) -->
        <div class="card border shadow-sm mb-3" style="border-radius: 10px; border-color: #cbd5e1; background: #ffffff;">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle text-white d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 52px; height: 52px; min-width: 52px; font-size: 19px; font-weight: 700; background: linear-gradient(135deg, #1e1b4b, #4338ca);">
                            <?= strtoupper(substr(!empty($row["NAME"]) ? $row["NAME"] : "U", 0, 2)) ?>
                        </div>
                        <div>
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <h4 class="mb-0 fw-bold text-dark fs-18"><?= htmlspecialchars($row["NAME"]) ?></h4>
                                <span class="badge bg-primary text-white fs-11 px-2 py-1 rounded-pill" style="background-color: #2D0160 !important;">
                                    <i class="ti ti-id me-1"></i><?= htmlspecialchars(!empty($row["DESIGNATION"]) ? $row["DESIGNATION"] : "User") ?>
                                </span>
                                <?php if (!empty($row["EMAIL"])) { ?>
                                    <span class="badge bg-light text-dark border fs-11 py-1 px-2 rounded-pill d-none d-sm-inline-flex align-items-center">
                                        <i class="ti ti-mail text-muted me-1"></i><?= htmlspecialchars($row["EMAIL"]) ?>
                                    </span>
                                <?php } ?>
                                <?php if (!empty($row["PHONE"])) { ?>
                                    <span class="badge bg-light text-dark border fs-11 py-1 px-2 rounded-pill d-none d-sm-inline-flex align-items-center">
                                        <i class="ti ti-phone text-muted me-1"></i><?= htmlspecialchars($row["PHONE"]) ?>
                                    </span>
                                <?php } ?>
                            </div>
                            <div class="text-muted fs-12 mt-1">
                                User Permissions Manager & Role-Based Access Control Matrix
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center flex-wrap gap-3 ms-md-auto">
                        <div class="text-md-end">
                            <div class="d-flex align-items-center justify-content-md-end gap-2">
                                <span class="badge bg-success text-white px-3 py-2 rounded-pill fs-12 shadow-sm fw-bold">
                                    <i class="ti ti-shield-check me-1"></i><span id="stat_active_count">0</span> / <span id="stat_total_count">0</span> Active (<span id="stat_active_pct">0%</span>)
                                </span>
                            </div>
                            <div class="progress mt-2 bg-light border" style="height: 7px; width: 180px; border-radius: 4px;">
                                <div id="stat_progress_bar" class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%; border-radius: 4px;"></div>
                            </div>
                        </div>

                        <button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center px-3 py-2 rounded-2 fw-semibold" onclick="get_global_data()" title="Sync all default permission definitions">
                            <i class="ti ti-refresh me-1"></i>Sync Master
                        </button>
                        <a href="/user/userlist" class="btn btn-sm btn-dark text-white d-inline-flex align-items-center px-3 py-2 rounded-2 shadow-sm fw-semibold">
                            <i class="ti ti-arrow-left me-1"></i>Back to Users
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Presets & Filter Toolbar -->
        <div class="card border shadow-sm mb-3" style="border-radius: 10px; border-color: #cbd5e1; background: #ffffff;">
            <div class="card-body p-3">
                <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                    <!-- Left: Quick Action Presets -->
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="text-dark fw-bold fs-12 text-uppercase me-2 d-flex align-items-center">
                            <i class="ti ti-bolt text-warning fs-16 me-1"></i>Quick Presets:
                        </span>
                        <button type="button" class="btn btn-sm btn-success text-white preset-btn rounded-pill px-3 py-1 shadow-sm d-inline-flex align-items-center" onclick="bulkSetAll(1, 1, 1, 1)">
                            <i class="ti ti-check-all me-1"></i>Grant All
                        </button>
                        <button type="button" class="btn btn-sm btn-info text-white preset-btn rounded-pill px-3 py-1 shadow-sm d-inline-flex align-items-center" onclick="bulkSetAll(1, 0, 0, 0)">
                            <i class="ti ti-eye me-1"></i>View Only
                        </button>
                        <button type="button" class="btn btn-sm btn-primary text-white preset-btn rounded-pill px-3 py-1 shadow-sm d-inline-flex align-items-center" onclick="bulkSetAll(1, 1, 0, 0)">
                            <i class="ti ti-edit me-1"></i>Read & Create
                        </button>
                        <button type="button" class="btn btn-sm btn-danger text-white preset-btn rounded-pill px-3 py-1 shadow-sm d-inline-flex align-items-center" onclick="bulkSetAll(0, 0, 0, 0)">
                            <i class="ti ti-ban me-1"></i>Revoke All
                        </button>
                    </div>

                    <!-- Right: Search & Section Jump Filter -->
                    <div class="d-flex align-items-center flex-wrap gap-2 ms-lg-auto">
                        <div class="input-group input-group-sm" style="width: 230px;">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="ti ti-search fs-14"></i></span>
                            <input type="text" id="perm_search_input" class="form-control border-start-0" placeholder="Search feature..." onkeyup="filterPermissions()" style="font-size: 13px;">
                        </div>

                        <select id="perm_module_filter" class="form-select form-select-sm" style="width: 200px; font-size: 13px;" onchange="filterPermissions()">
                            <option value="ALL">All Sections (All Modules)</option>
                        </select>

                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-light border text-dark fw-semibold px-2" onclick="toggleAllSections(true)" title="Expand All Sections">
                                <i class="ti ti-arrows-maximize me-1"></i>Expand
                            </button>
                            <button type="button" class="btn btn-light border text-dark fw-semibold px-2" onclick="toggleAllSections(false)" title="Collapse All Sections">
                                <i class="ti ti-arrows-minimize me-1"></i>Collapse
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Master Column Controls Bar (High Contrast) -->
        <div class="card border shadow-sm mb-3" style="border-radius: 10px; border-left: 5px solid #7c3aed; border-color: #cbd5e1; background: #ffffff;">
            <div class="card-body p-3">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 38px; height: 38px; background: #f3e8ff; color: #7c3aed;">
                            <i class="ti ti-adjustments-horizontal fs-20"></i>
                        </div>
                        <div>
                            <span class="fw-bold text-dark fs-13 text-uppercase d-block" style="letter-spacing: 0.5px;">Master Column Controls</span>
                            <small class="text-muted fs-11">Bulk toggle entire permission columns across all sections</small>
                        </div>
                    </div>

                    <div class="d-flex align-items-center flex-wrap gap-2 gap-sm-3 ms-md-auto">
                        <!-- Master All -->
                        <div class="perm-control-pill" title="Master toggle all permissions">
                            <span class="fw-bold fs-12 me-2" style="color: #7c3aed;">Master All</span>
                            <label class="perm-toggle-switch switch-all">
                                <input type="checkbox" id="master_switch_all" onchange="toggleMasterAll(this.checked)">
                                <span class="perm-slider"></span>
                            </label>
                        </div>

                        <!-- Master Read -->
                        <div class="perm-control-pill" title="Toggle Read for all sections">
                            <span class="fw-bold fs-12 me-2" style="color: #0284c7;"><i class="ti ti-eye me-1"></i>Read All</span>
                            <label class="perm-toggle-switch switch-read">
                                <input type="checkbox" id="master_switch_read" onchange="toggleMasterColumn('IS_READ', this.checked)">
                                <span class="perm-slider"></span>
                            </label>
                        </div>

                        <!-- Master Create -->
                        <div class="perm-control-pill" title="Toggle Create for all sections">
                            <span class="fw-bold fs-12 me-2" style="color: #16a34a;"><i class="ti ti-plus me-1"></i>Create All</span>
                            <label class="perm-toggle-switch switch-create">
                                <input type="checkbox" id="master_switch_create" onchange="toggleMasterColumn('IS_CREATE', this.checked)">
                                <span class="perm-slider"></span>
                            </label>
                        </div>

                        <!-- Master Update -->
                        <div class="perm-control-pill" title="Toggle Update for all sections">
                            <span class="fw-bold fs-12 me-2" style="color: #ea580c;"><i class="ti ti-pencil me-1"></i>Update All</span>
                            <label class="perm-toggle-switch switch-update">
                                <input type="checkbox" id="master_switch_update" onchange="toggleMasterColumn('IS_UPDATE', this.checked)">
                                <span class="perm-slider"></span>
                            </label>
                        </div>

                        <!-- Master Delete -->
                        <div class="perm-control-pill" title="Toggle Delete for all sections">
                            <span class="fw-bold fs-12 me-2" style="color: #dc2626;"><i class="ti ti-trash me-1"></i>Delete All</span>
                            <label class="perm-toggle-switch switch-delete">
                                <input type="checkbox" id="master_switch_delete" onchange="toggleMasterColumn('IS_DELETE', this.checked)">
                                <span class="perm-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Dynamic Permission Sections Container -->
        <div id="permissions_container">
            <div class="card border shadow-sm p-5 text-center text-muted" style="border-radius: 10px; border-color: #cbd5e1;">
                <div class="spinner-border text-primary mx-auto mb-3" role="status">
                    <span class="visually-hidden">Loading permissions...</span>
                </div>
                <div class="fw-bold fs-15 text-dark">Loading user permissions...</div>
                <small class="text-muted">Fetching configured permissions from server...</small>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>

<script>
    const user = <?= json_encode($row) ?>;
    let masterList = [];

    // Module definitions with friendly names, icons, and theme accents
    const MODULE_CONFIG = {
        1001: { name: 'Accounting & Finance', icon: 'ti-calculator', bg: 'bg-primary text-white' },
        1002: { name: 'Invoicing & Billing', icon: 'ti-file-invoice', bg: 'bg-info text-white' },
        1003: { name: 'Point of Sale (POS)', icon: 'ti-device-desktop', bg: 'bg-success text-white' },
        1004: { name: 'Expenses', icon: 'ti-receipt-2', bg: 'bg-warning text-dark' },
        1005: { name: 'CRM & Leads', icon: 'ti-users', bg: 'bg-indigo text-white' },
        1006: { name: 'Sales Management', icon: 'ti-shopping-cart', bg: 'bg-success text-white' },
        1007: { name: 'Subscriptions', icon: 'ti-repeat', bg: 'bg-purple text-white' },
        1008: { name: 'Rental Management', icon: 'ti-key', bg: 'bg-orange text-white' },
        1009: { name: 'Inventory & Warehousing', icon: 'ti-building-warehouse', bg: 'bg-teal text-white' },
        1010: { name: 'Manufacturing & Production', icon: 'ti-tools', bg: 'bg-dark text-white' },
        1011: { name: 'Purchase Management', icon: 'ti-truck-delivery', bg: 'bg-primary text-white' },
        1012: { name: 'Maintenance', icon: 'ti-wrench', bg: 'bg-secondary text-white' },
        1013: { name: 'Help Desk & Tickets', icon: 'ti-headset', bg: 'bg-danger text-white' },
        1014: { name: 'Returns Management', icon: 'ti-rotate', bg: 'bg-warning text-dark' },
        1015: { name: 'Orders Management', icon: 'ti-clipboard-list', bg: 'bg-primary text-white' },
        1016: { name: 'Delivery Challan', icon: 'ti-file-text', bg: 'bg-secondary text-white' },
        1017: { name: 'Restaurant & Table Order', icon: 'ti-tools-kitchen-2', bg: 'bg-danger text-white' },
        1018: { name: 'Quotations & Proforma', icon: 'ti-file-check', bg: 'bg-info text-white' },
        1019: { name: 'E-Way Bill', icon: 'ti-truck', bg: 'bg-success text-white' },
        1020: { name: 'E-Invoice', icon: 'ti-file-certificate', bg: 'bg-primary text-white' },
        1021: { name: 'WhatsApp Messaging', icon: 'ti-brand-whatsapp', bg: 'bg-success text-white' },
        1022: { name: 'Hotel & Room Booking', icon: 'ti-bed', bg: 'bg-info text-white' },
        1023: { name: 'Optical Clinic & Lab', icon: 'ti-eye', bg: 'bg-primary text-white' },
        1024: { name: 'AI Import', icon: 'ti-sparkles', bg: 'bg-purple text-white' },
        1025: { name: 'Stock Adjustment', icon: 'ti-adjustments', bg: 'bg-warning text-dark' },
        1026: { name: 'HR & Payroll Management', icon: 'ti-user-check', bg: 'bg-danger text-white' },
        1027: { name: 'Laundry Service', icon: 'ti-shirt', bg: 'bg-info text-white' },
        0:    { name: 'General & Core Settings', icon: 'ti-settings', bg: 'bg-secondary text-white' }
    };

    $(document).ready(() => {
        load_data();
    });

    const load_data = () => {
        $.ajax({
            url: "/api/user_settings",
            type: "POST",
            data: { USER_ID: user.CONTACT_ID },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                try {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    masterList = success > 0 ? (json.RS || []) : [];

                    if (masterList.length === 0) {
                        // If no settings exist yet, trigger global sync automatically
                        get_global_data(true);
                        return;
                    }

                    renderPermissionSections();
                    populateModuleFilter();
                    recalcAllStats();
                } catch (e) {
                    console.error("Error parsing user settings", e);
                    $('#permissions_container').html(`
                        <div class="alert alert-danger text-center p-4">
                            <i class="ti ti-alert-triangle fs-24 mb-2 d-block"></i>
                            Failed to load user permissions. Please try refreshing or sync master permissions.
                            <div class="mt-3">
                                <button class="btn btn-sm btn-primary" onclick="get_global_data()"><i class="ti ti-refresh me-1"></i>Sync Master</button>
                            </div>
                        </div>
                    `);
                }
            },
            error: () => {
                toastr.error("Server connection error while loading permissions.");
            }
        });
    };

    const get_global_data = (autoLoaded = false) => {
        if (!autoLoaded) {
            toastr.info("Synchronizing master permission definitions...");
        }
        $.ajax({
            url: "/api/user_settings/sync_global",
            type: "POST",
            data: { USER_ID: user.CONTACT_ID },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    if (!autoLoaded) {
                        toastr.success("Master permissions synchronized successfully.");
                    }
                    load_data();
                } else {
                    toastr.warning("No new master permissions found to sync.");
                    load_data();
                }
            },
            error: () => {
                toastr.error("Failed to sync master permissions.");
            }
        });
    };

    // Render permission groups by MODULE_ID
    const renderPermissionSections = () => {
        const groups = {};
        masterList.forEach((item) => {
            const mId = parseInt(item.MODULE_ID) || 0;
            if (!groups[mId]) {
                groups[mId] = [];
            }
            groups[mId].push(item);
        });

        const sortedModuleIds = Object.keys(groups).sort((a, b) => {
            const nameA = (MODULE_CONFIG[a] ? MODULE_CONFIG[a].name : 'Module ' + a);
            const nameB = (MODULE_CONFIG[b] ? MODULE_CONFIG[b].name : 'Module ' + b);
            return nameA.localeCompare(nameB);
        });

        let html = '';
        sortedModuleIds.forEach((mId) => {
            const items = groups[mId];
            const conf = MODULE_CONFIG[mId] || { name: 'Module ' + mId, icon: 'ti-folder', bg: 'bg-secondary text-white' };

            html += `
                <div class="perm-section-card" data-module-id="${mId}">
                    <!-- Section Header -->
                    <div class="perm-section-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3" data-bs-toggle="collapse" data-bs-target="#collapse_sec_${mId}">
                        <div class="d-flex align-items-center">
                            <span class="perm-section-icon ${conf.bg} me-3">
                                <i class="ti ${conf.icon}"></i>
                            </span>
                            <div>
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <h6 class="mb-0 fw-bold text-dark fs-15">${conf.name}</h6>
                                    <span class="badge bg-primary text-white fs-11 py-1 px-2 rounded-pill shadow-sm" id="sec_badge_${mId}">
                                        ${items.length} Features
                                    </span>
                                </div>
                                <small class="text-muted fs-11 fw-medium" id="sec_summary_${mId}">
                                    Section Access Controls
                                </small>
                            </div>
                        </div>

                        <!-- Section Bulk Controls -->
                        <div class="d-flex align-items-center flex-wrap gap-2 gap-sm-3 ms-md-auto" onclick="event.stopPropagation();">
                            <!-- Section All -->
                            <div class="perm-control-pill" title="Toggle all permissions in this section">
                                <span class="fw-bold fs-11 me-2" style="color: #7c3aed;">All</span>
                                <label class="perm-toggle-switch switch-all">
                                    <input type="checkbox" id="sec_all_${mId}" onchange="toggleSectionAll(${mId}, this.checked)">
                                    <span class="perm-slider"></span>
                                </label>
                            </div>

                            <!-- Section Read -->
                            <div class="perm-control-pill" title="Toggle Read for all features in this section">
                                <span class="fw-bold fs-11 me-2" style="color: #0284c7;">Read</span>
                                <label class="perm-toggle-switch switch-read">
                                    <input type="checkbox" id="sec_read_${mId}" onchange="toggleSectionCol(${mId}, 'IS_READ', this.checked)">
                                    <span class="perm-slider"></span>
                                </label>
                            </div>

                            <!-- Section Create -->
                            <div class="perm-control-pill" title="Toggle Create for all features in this section">
                                <span class="fw-bold fs-11 me-2" style="color: #16a34a;">Create</span>
                                <label class="perm-toggle-switch switch-create">
                                    <input type="checkbox" id="sec_create_${mId}" onchange="toggleSectionCol(${mId}, 'IS_CREATE', this.checked)">
                                    <span class="perm-slider"></span>
                                </label>
                            </div>

                            <!-- Section Update -->
                            <div class="perm-control-pill" title="Toggle Update for all features in this section">
                                <span class="fw-bold fs-11 me-2" style="color: #ea580c;">Update</span>
                                <label class="perm-toggle-switch switch-update">
                                    <input type="checkbox" id="sec_update_${mId}" onchange="toggleSectionCol(${mId}, 'IS_UPDATE', this.checked)">
                                    <span class="perm-slider"></span>
                                </label>
                            </div>

                            <!-- Section Delete -->
                            <div class="perm-control-pill" title="Toggle Delete for all features in this section">
                                <span class="fw-bold fs-11 me-2" style="color: #dc2626;">Delete</span>
                                <label class="perm-toggle-switch switch-delete">
                                    <input type="checkbox" id="sec_delete_${mId}" onchange="toggleSectionCol(${mId}, 'IS_DELETE', this.checked)">
                                    <span class="perm-slider"></span>
                                </label>
                            </div>

                            <!-- Accordion Collapse Toggle Icon -->
                            <span class="text-dark ms-1"><i class="ti ti-chevron-down fs-16 fw-bold"></i></span>
                        </div>
                    </div>

                    <!-- Collapsible Table Body -->
                    <div class="collapse show" id="collapse_sec_${mId}">
                        <div class="table-responsive">
                            <table class="table perm-table mb-0">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width: 50px;">#</th>
                                        <th>Feature / Permission Name</th>
                                        <th class="text-center" style="width: 100px;">Row All</th>
                                        <th class="text-center" style="width: 100px;">Read</th>
                                        <th class="text-center" style="width: 100px;">Create</th>
                                        <th class="text-center" style="width: 100px;">Update</th>
                                        <th class="text-center" style="width: 100px;">Delete</th>
                                    </tr>
                                </thead>
                                <tbody>
            `;

            items.forEach((row, idx) => {
                const isRead = parseInt(row.IS_READ) > 0;
                const isCreate = parseInt(row.IS_CREATE) > 0;
                const isUpdate = parseInt(row.IS_UPDATE) > 0;
                const isDelete = parseInt(row.IS_DELETE) > 0;
                const isRowAll = (isRead && isCreate && isUpdate && isDelete);

                html += `
                    <tr class="perm-row" data-id="${row.ID}" data-module-id="${mId}" data-name="${(row.SETTING_NAME || '').toLowerCase()}" data-desc="${(row.SETTING_DESCRIPTION || '').toLowerCase()}">
                        <td class="text-center text-muted fw-bold fs-12">${idx + 1}</td>
                        <td>
                            <div class="fw-bold text-dark fs-13">${row.SETTING_NAME || 'Setting #' + row.CODE}</div>
                            <div class="text-muted fs-11 mt-1">${row.SETTING_DESCRIPTION || ''}</div>
                        </td>
                        <!-- Row All Toggle -->
                        <td class="text-center">
                            <label class="perm-toggle-switch switch-all" title="Toggle all 4 permissions for this feature">
                                <input type="checkbox" id="ROW_ALL_${row.ID}" onchange="toggleRowAll(${row.ID}, this.checked)" ${isRowAll ? 'checked' : ''}>
                                <span class="perm-slider"></span>
                            </label>
                        </td>
                        <!-- Read Switch -->
                        <td class="text-center">
                            <label class="perm-toggle-switch switch-read" title="Toggle Read permission">
                                <input type="checkbox" id="IS_READ_${row.ID}" onchange="change_is_status(${row.ID}, 'IS_READ')" ${isRead ? 'checked' : ''}>
                                <span class="perm-slider"></span>
                            </label>
                        </td>
                        <!-- Create Switch -->
                        <td class="text-center">
                            <label class="perm-toggle-switch switch-create" title="Toggle Create permission">
                                <input type="checkbox" id="IS_CREATE_${row.ID}" onchange="change_is_status(${row.ID}, 'IS_CREATE')" ${isCreate ? 'checked' : ''}>
                                <span class="perm-slider"></span>
                            </label>
                        </td>
                        <!-- Update Switch -->
                        <td class="text-center">
                            <label class="perm-toggle-switch switch-update" title="Toggle Update permission">
                                <input type="checkbox" id="IS_UPDATE_${row.ID}" onchange="change_is_status(${row.ID}, 'IS_UPDATE')" ${isUpdate ? 'checked' : ''}>
                                <span class="perm-slider"></span>
                            </label>
                        </td>
                        <!-- Delete Switch -->
                        <td class="text-center">
                            <label class="perm-toggle-switch switch-delete" title="Toggle Delete permission">
                                <input type="checkbox" id="IS_DELETE_${row.ID}" onchange="change_is_status(${row.ID}, 'IS_DELETE')" ${isDelete ? 'checked' : ''}>
                                <span class="perm-slider"></span>
                            </label>
                        </td>
                    </tr>
                `;
            });

            html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;
        });

        $('#permissions_container').html(html);

        // Apply indeterminate states to row "All" switches if partial
        masterList.forEach((row) => {
            const isRead = parseInt(row.IS_READ) > 0;
            const isCreate = parseInt(row.IS_CREATE) > 0;
            const isUpdate = parseInt(row.IS_UPDATE) > 0;
            const isDelete = parseInt(row.IS_DELETE) > 0;
            const rowAllEl = document.getElementById(`ROW_ALL_${row.ID}`);
            if (rowAllEl) {
                const isAll = (isRead && isCreate && isUpdate && isDelete);
                const isNone = (!isRead && !isCreate && !isUpdate && !isDelete);
                rowAllEl.checked = isAll;
                if (!isAll && !isNone) {
                    rowAllEl.classList.add('is-indeterminate');
                } else {
                    rowAllEl.classList.remove('is-indeterminate');
                }
            }
        });
    };

    // Populate Section Jump Filter Dropdown
    const populateModuleFilter = () => {
        const select = $('#perm_module_filter');
        select.find('option:not(:first)').remove();

        const uniqueModuleIds = [...new Set(masterList.map(item => parseInt(item.MODULE_ID) || 0))];
        uniqueModuleIds.sort((a, b) => {
            const nameA = (MODULE_CONFIG[a] ? MODULE_CONFIG[a].name : 'Module ' + a);
            const nameB = (MODULE_CONFIG[b] ? MODULE_CONFIG[b].name : 'Module ' + b);
            return nameA.localeCompare(nameB);
        });

        uniqueModuleIds.forEach(mId => {
            const name = MODULE_CONFIG[mId] ? MODULE_CONFIG[mId].name : 'Module ' + mId;
            select.append(`<option value="${mId}">${name}</option>`);
        });
    };

    // Filter permissions live by search keyword & selected module
    const filterPermissions = () => {
        const query = ($('#perm_search_input').val() || '').trim().toLowerCase();
        const selectedModule = $('#perm_module_filter').val();

        $('.perm-section-card').each(function () {
            const secModuleId = $(this).data('module-id').toString();
            let sectionMatchesModule = (selectedModule === 'ALL' || selectedModule === secModuleId);

            if (!sectionMatchesModule) {
                $(this).hide();
                return;
            }

            let visibleRowsCount = 0;
            $(this).find('.perm-row').each(function () {
                const name = $(this).data('name') || '';
                const desc = $(this).data('desc') || '';
                const matchesSearch = (!query || name.includes(query) || desc.includes(query));

                if (matchesSearch) {
                    $(this).show();
                    visibleRowsCount++;
                } else {
                    $(this).hide();
                }
            });

            if (visibleRowsCount > 0) {
                $(this).show();
                if (query) {
                    // Auto expand section if matching search
                    $(this).find('.collapse').addClass('show');
                }
            } else {
                $(this).hide();
            }
        });
    };

    // Expand or Collapse All Sections
    const toggleAllSections = (expand) => {
        if (expand) {
            $('.perm-section-card .collapse').addClass('show');
        } else {
            $('.perm-section-card .collapse').removeClass('show');
        }
    };

    // Recalculate stats, counters, progress bar, section switches, and master switches
    const recalcAllStats = () => {
        const totalRows = masterList.length;
        const totalPossiblePerms = totalRows * 4;
        let activePerms = 0;

        let totalRead = 0;
        let totalCreate = 0;
        let totalUpdate = 0;
        let totalDelete = 0;

        const moduleStats = {};

        masterList.forEach(item => {
            const mId = parseInt(item.MODULE_ID) || 0;
            if (!moduleStats[mId]) {
                moduleStats[mId] = {
                    total: 0,
                    active: 0,
                    read: 0,
                    create: 0,
                    update: 0,
                    delete: 0
                };
            }

            const r = parseInt(item.IS_READ) > 0 ? 1 : 0;
            const c = parseInt(item.IS_CREATE) > 0 ? 1 : 0;
            const u = parseInt(item.IS_UPDATE) > 0 ? 1 : 0;
            const d = parseInt(item.IS_DELETE) > 0 ? 1 : 0;

            activePerms += (r + c + u + d);
            totalRead += r;
            totalCreate += c;
            totalUpdate += u;
            totalDelete += d;

            moduleStats[mId].total++;
            moduleStats[mId].active += (r + c + u + d);
            moduleStats[mId].read += r;
            moduleStats[mId].create += c;
            moduleStats[mId].update += u;
            moduleStats[mId].delete += d;
        });

        // Update Global Stats in Header Card
        $('#stat_active_count').text(activePerms);
        $('#stat_total_count').text(totalPossiblePerms);
        const pct = totalPossiblePerms > 0 ? Math.round((activePerms / totalPossiblePerms) * 100) : 0;
        $('#stat_active_pct').text(pct + '%');
        $('#stat_progress_bar').css('width', pct + '%');

        // Update Master Column Switches
        updateSwitchState('master_switch_read', totalRead, totalRows);
        updateSwitchState('master_switch_create', totalCreate, totalRows);
        updateSwitchState('master_switch_update', totalUpdate, totalRows);
        updateSwitchState('master_switch_delete', totalDelete, totalRows);
        updateSwitchState('master_switch_all', activePerms, totalPossiblePerms);

        // Update Section-Level Switches and Badges
        Object.keys(moduleStats).forEach(mId => {
            const st = moduleStats[mId];
            const maxPerms = st.total * 4;

            $(`#sec_badge_${mId}`).text(`${st.active}/${maxPerms} Active`);
            $(`#sec_summary_${mId}`).text(`${st.read} Read, ${st.create} Create, ${st.update} Update, ${st.delete} Delete active`);

            updateSwitchState(`sec_read_${mId}`, st.read, st.total);
            updateSwitchState(`sec_create_${mId}`, st.create, st.total);
            updateSwitchState(`sec_update_${mId}`, st.update, st.total);
            updateSwitchState(`sec_delete_${mId}`, st.delete, st.total);
            updateSwitchState(`sec_all_${mId}`, st.active, maxPerms);
        });
    };

    // Helper to set checkbox checked and indeterminate states
    const updateSwitchState = (elementId, activeCount, totalCount) => {
        const el = document.getElementById(elementId);
        if (!el) return;

        if (totalCount === 0 || activeCount === 0) {
            el.checked = false;
            el.indeterminate = false;
            el.classList.remove('is-indeterminate');
        } else if (activeCount === totalCount) {
            el.checked = true;
            el.indeterminate = false;
            el.classList.remove('is-indeterminate');
        } else {
            el.checked = false;
            el.indeterminate = true;
            el.classList.add('is-indeterminate');
        }
    };

    // 1. Single Switch Status Change
    const change_is_status = (id, selector) => {
        const isChecked = $(`#${selector}_${id}`).prop('checked');
        const isStatus = isChecked ? 1 : 0;

        // Update in-memory masterList
        const row = masterList.find(r => parseInt(r.ID) === parseInt(id));
        if (row) {
            row[selector] = isStatus;
            // Update row 'All' switch state
            const isRead = parseInt(row.IS_READ) > 0;
            const isCreate = parseInt(row.IS_CREATE) > 0;
            const isUpdate = parseInt(row.IS_UPDATE) > 0;
            const isDelete = parseInt(row.IS_DELETE) > 0;
            const rowAllEl = document.getElementById(`ROW_ALL_${id}`);
            if (rowAllEl) {
                const isAll = (isRead && isCreate && isUpdate && isDelete);
                const isNone = (!isRead && !isCreate && !isUpdate && !isDelete);
                rowAllEl.checked = isAll;
                if (!isAll && !isNone) {
                    rowAllEl.classList.add('is-indeterminate');
                } else {
                    rowAllEl.classList.remove('is-indeterminate');
                }
            }
        }

        recalcAllStats();

        // AJAX update
        const postData = { ID: id };
        postData[selector] = isStatus;

        $.ajax({
            url: "/api/user_settings/update",
            type: "POST",
            data: postData,
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                // Success
            },
            error: () => {
                toastr.error("Failed to update permission setting.");
            }
        });
    };

    // 2. Row All Toggle (Toggles Read, Create, Update, Delete for a single row)
    const toggleRowAll = (id, isChecked) => {
        const val = isChecked ? 1 : 0;
        const row = masterList.find(r => parseInt(r.ID) === parseInt(id));
        if (row) {
            row.IS_READ = val;
            row.IS_CREATE = val;
            row.IS_UPDATE = val;
            row.IS_DELETE = val;
        }

        // Update DOM switches for this row
        $(`#IS_READ_${id}`).prop('checked', isChecked);
        $(`#IS_CREATE_${id}`).prop('checked', isChecked);
        $(`#IS_UPDATE_${id}`).prop('checked', isChecked);
        $(`#IS_DELETE_${id}`).prop('checked', isChecked);

        const rowAllEl = document.getElementById(`ROW_ALL_${id}`);
        if (rowAllEl) {
            rowAllEl.checked = isChecked;
            rowAllEl.classList.remove('is-indeterminate');
        }

        recalcAllStats();

        // Bulk update API
        $.ajax({
            url: "/api/user_settings/bulk_update",
            type: "POST",
            data: {
                USER_ID: user.CONTACT_ID,
                TARGET: 'ROW',
                ID: id,
                IS_READ: val,
                IS_CREATE: val,
                IS_UPDATE: val,
                IS_DELETE: val
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: () => {
                toastr.success("Feature permissions updated.");
            },
            error: () => {
                toastr.error("Failed to update row permissions.");
            }
        });
    };

    // 3. Section Column Toggle (Toggles Read, Create, Update, or Delete for all rows in a section)
    const toggleSectionCol = (moduleId, field, isChecked) => {
        const val = isChecked ? 1 : 0;
        const conf = MODULE_CONFIG[moduleId] || { name: 'Section' };

        masterList.forEach(item => {
            if (parseInt(item.MODULE_ID) === parseInt(moduleId)) {
                item[field] = val;
                $(`#${field}_${item.ID}`).prop('checked', isChecked);

                // Update row 'All' switch
                const isRead = parseInt(item.IS_READ) > 0;
                const isCreate = parseInt(item.IS_CREATE) > 0;
                const isUpdate = parseInt(item.IS_UPDATE) > 0;
                const isDelete = parseInt(item.IS_DELETE) > 0;
                const rowAllEl = document.getElementById(`ROW_ALL_${item.ID}`);
                if (rowAllEl) {
                    const isAll = (isRead && isCreate && isUpdate && isDelete);
                    const isNone = (!isRead && !isCreate && !isUpdate && !isDelete);
                    rowAllEl.checked = isAll;
                    if (!isAll && !isNone) {
                        rowAllEl.classList.add('is-indeterminate');
                    } else {
                        rowAllEl.classList.remove('is-indeterminate');
                    }
                }
            }
        });

        recalcAllStats();

        $.ajax({
            url: "/api/user_settings/bulk_update",
            type: "POST",
            data: {
                USER_ID: user.CONTACT_ID,
                TARGET: 'COLUMN',
                MODULE_ID: moduleId,
                FIELD: field,
                VALUE: val
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: () => {
                const label = field.replace('IS_', '');
                toastr.success(`${conf.name}: ${label} permissions ${isChecked ? 'enabled' : 'disabled'}.`);
            },
            error: () => {
                toastr.error("Failed to update section permissions.");
            }
        });
    };

    // 4. Section All Toggle (Toggles all 4 CRUD for all rows in a section)
    const toggleSectionAll = (moduleId, isChecked) => {
        const val = isChecked ? 1 : 0;
        const conf = MODULE_CONFIG[moduleId] || { name: 'Section' };

        masterList.forEach(item => {
            if (parseInt(item.MODULE_ID) === parseInt(moduleId)) {
                item.IS_READ = val;
                item.IS_CREATE = val;
                item.IS_UPDATE = val;
                item.IS_DELETE = val;

                $(`#IS_READ_${item.ID}`).prop('checked', isChecked);
                $(`#IS_CREATE_${item.ID}`).prop('checked', isChecked);
                $(`#IS_UPDATE_${item.ID}`).prop('checked', isChecked);
                $(`#IS_DELETE_${item.ID}`).prop('checked', isChecked);

                const rowAllEl = document.getElementById(`ROW_ALL_${item.ID}`);
                if (rowAllEl) {
                    rowAllEl.checked = isChecked;
                    rowAllEl.classList.remove('is-indeterminate');
                }
            }
        });

        recalcAllStats();

        $.ajax({
            url: "/api/user_settings/bulk_update",
            type: "POST",
            data: {
                USER_ID: user.CONTACT_ID,
                TARGET: 'MODULE',
                MODULE_ID: moduleId,
                IS_READ: val,
                IS_CREATE: val,
                IS_UPDATE: val,
                IS_DELETE: val
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: () => {
                toastr.success(`${conf.name}: All permissions ${isChecked ? 'granted' : 'revoked'}.`);
            },
            error: () => {
                toastr.error("Failed to update section permissions.");
            }
        });
    };

    // 5. Master Column Toggle (Toggles Read, Create, Update, or Delete across all modules)
    const toggleMasterColumn = (field, isChecked) => {
        const val = isChecked ? 1 : 0;

        masterList.forEach(item => {
            item[field] = val;
            $(`#${field}_${item.ID}`).prop('checked', isChecked);

            // Update row 'All' switch
            const isRead = parseInt(item.IS_READ) > 0;
            const isCreate = parseInt(item.IS_CREATE) > 0;
            const isUpdate = parseInt(item.IS_UPDATE) > 0;
            const isDelete = parseInt(item.IS_DELETE) > 0;
            const rowAllEl = document.getElementById(`ROW_ALL_${item.ID}`);
            if (rowAllEl) {
                const isAll = (isRead && isCreate && isUpdate && isDelete);
                const isNone = (!isRead && !isCreate && !isUpdate && !isDelete);
                rowAllEl.checked = isAll;
                if (!isAll && !isNone) {
                    rowAllEl.classList.add('is-indeterminate');
                } else {
                    rowAllEl.classList.remove('is-indeterminate');
                }
            }
        });

        recalcAllStats();

        $.ajax({
            url: "/api/user_settings/bulk_update",
            type: "POST",
            data: {
                USER_ID: user.CONTACT_ID,
                TARGET: 'COLUMN',
                FIELD: field,
                VALUE: val
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: () => {
                const label = field.replace('IS_', '');
                toastr.success(`All ${label} permissions ${isChecked ? 'enabled' : 'disabled'}.`);
            },
            error: () => {
                toastr.error("Failed to update master column permissions.");
            }
        });
    };

    // 6. Master All Toggle (Toggles all 4 CRUD across all modules)
    const toggleMasterAll = (isChecked) => {
        bulkSetAll(isChecked ? 1 : 0, isChecked ? 1 : 0, isChecked ? 1 : 0, isChecked ? 1 : 0);
    };

    // 7. Bulk Set All (Used by Presets & Master All)
    const bulkSetAll = (r, c, u, d) => {
        masterList.forEach(item => {
            item.IS_READ = r;
            item.IS_CREATE = c;
            item.IS_UPDATE = u;
            item.IS_DELETE = d;

            $(`#IS_READ_${item.ID}`).prop('checked', r > 0);
            $(`#IS_CREATE_${item.ID}`).prop('checked', c > 0);
            $(`#IS_UPDATE_${item.ID}`).prop('checked', u > 0);
            $(`#IS_DELETE_${item.ID}`).prop('checked', d > 0);

            const rowAllEl = document.getElementById(`ROW_ALL_${item.ID}`);
            if (rowAllEl) {
                const isAll = (r > 0 && c > 0 && u > 0 && d > 0);
                const isNone = (r === 0 && c === 0 && u === 0 && d === 0);
                rowAllEl.checked = isAll;
                if (!isAll && !isNone) {
                    rowAllEl.classList.add('is-indeterminate');
                } else {
                    rowAllEl.classList.remove('is-indeterminate');
                }
            }
        });

        recalcAllStats();

        $.ajax({
            url: "/api/user_settings/bulk_update",
            type: "POST",
            data: {
                USER_ID: user.CONTACT_ID,
                TARGET: 'ALL',
                IS_READ: r,
                IS_CREATE: c,
                IS_UPDATE: u,
                IS_DELETE: d
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: () => {
                if (r === 1 && c === 1 && u === 1 && d === 1) {
                    toastr.success("Full system access granted successfully.");
                } else if (r === 1 && c === 0 && u === 0 && d === 0) {
                    toastr.info("View-only access applied successfully.");
                } else if (r === 1 && c === 1 && u === 0 && d === 0) {
                    toastr.info("Read & Create permissions applied successfully.");
                } else if (r === 0 && c === 0 && u === 0 && d === 0) {
                    toastr.warning("All permissions revoked.");
                } else {
                    toastr.success("Permissions updated successfully.");
                }
            },
            error: () => {
                toastr.error("Failed to execute bulk permission update.");
            }
        });
    };
</script>
