<?php
$table_sections = [];
$hotel_permissions = [
    "advance" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_ADVANCE_BOOKINGS),
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_ADVANCE_BOOKINGS),
        "delete" => UserSettings::canDelete(UserSettings::HOTEL_ADVANCE_BOOKINGS)
    ],
    "direct" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_DIRECT_BOOKINGS)
    ],
    "allocation" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_ROOM_ALLOCATIONS),
        "create" => UserSettings::canCreate(UserSettings::HOTEL_ROOM_ALLOCATIONS),
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_ROOM_ALLOCATIONS),
        "delete" => UserSettings::canDelete(UserSettings::HOTEL_ROOM_ALLOCATIONS)
    ],
    "checkinCheckout" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_CHECKIN_CHECKOUT),
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_CHECKIN_CHECKOUT)
    ],
    "cancelNoShow" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_CANCELLATION_NOSHOW),
        "delete" => UserSettings::canDelete(UserSettings::HOTEL_CANCELLATION_NOSHOW)
    ],
    "extendStay" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_EXTEND_STAY),
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_EXTEND_STAY)
    ],
    "roomShift" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_ROOM_SHIFT)
    ],
    "rooms" => [
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_ROOMS)
    ],
    "customers" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_CUSTOMERS),
        "create" => UserSettings::canCreate(UserSettings::HOTEL_CUSTOMERS),
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_CUSTOMERS),
        "delete" => UserSettings::canDelete(UserSettings::HOTEL_CUSTOMERS)
    ],
    "rates" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_RATE_PLANS),
        "create" => UserSettings::canCreate(UserSettings::HOTEL_RATE_PLANS),
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_RATE_PLANS),
        "delete" => UserSettings::canDelete(UserSettings::HOTEL_RATE_PLANS)
    ],
    "folio" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_FOLIO)
    ],
    "foodOrdering" => [
        "create" => Module::getStatus(Module::TABLE_ORDER)
            && UserSettings::canRead(UserSettings::HOTEL_FOOD_ORDERING)
            && UserSettings::canCreate(UserSettings::HOTEL_FOOD_ORDERING)
    ],
    "invoice" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_INVOICE)
    ],
    "charges" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_FOLIO_CHARGES)
    ],
    "payments" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_FOLIO_PAYMENTS)
    ],
    "refunds" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_FOLIO_REFUNDS)
    ],
    "void" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_FOLIO_VOID)
    ],
    "housekeeping" => [
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_HOUSEKEEPING)
    ],
    "nightAudit" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_NIGHT_AUDIT)
    ],
    "policeReport" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_POLICE_REPORT)
    ]
];
require view_path . "/global/pos_header.php";
?>
<style>
    .room-suggestion-card {
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }

    .room-suggestion-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
        border-color: var(--bs-primary) !important;
    }

    .room-suggestion-card.border-primary {
        background: linear-gradient(135deg, #f8f9ff 0%, #ffffff 100%);
    }

    .room-suggestion-card .card-body {
        padding: 1rem;
    }

    /* Wizard Progress Styles */
    .wizard-progress {
        position: relative;
    }

    .wizard-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
        z-index: 2;
    }

    .wizard-step .step-circle {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: #e9ecef;
        color: #6c757d;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        transition: all 0.3s ease;
        border: 3px solid #e9ecef;
    }

    .wizard-step.active .step-circle {
        background: var(--bs-primary);
        color: white;
        border-color: var(--bs-primary);
        box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.2);
    }

    .wizard-step.completed .step-circle {
        background: var(--bs-success);
        color: white;
        border-color: var(--bs-success);
    }

    .wizard-step .step-label {
        margin-top: 8px;
        font-weight: 500;
        color: #6c757d;
        text-align: center;
    }

    .wizard-step.active .step-label {
        color: var(--bs-primary);
        font-weight: 600;
    }

    .wizard-step.completed .step-label {
        color: var(--bs-success);
    }

    .wizard-line {
        flex: 1;
        height: 3px;
        background: #e9ecef;
        margin: 0 10px;
        align-self: center;
        margin-bottom: 30px;
        transition: all 0.3s ease;
    }

    .wizard-line.completed {
        background: var(--bs-success);
    }

    .wizard-section {
        animation: fadeInUp 0.4s ease;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
<style>
    #folio_sidebar {
        width: min(100%, 860px) !important;
        color: #182235;
        background: #f5f7fb;
        box-shadow: -16px 0 48px rgba(24, 34, 53, .18);
    }
    #folio_sidebar .offcanvas-header {
        gap: .75rem;
        padding: 1rem clamp(1rem, 3vw, 1.5rem);
        background: #fff;
    }
    #folio_sidebar .offcanvas-body { padding: 1rem clamp(.75rem, 3vw, 1.5rem); }
    #folio_sidebar .folio-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .625rem; }
    #folio_sidebar .folio-summary .card { margin: 0; padding: .85rem; border: 1px solid #dfe4ed; border-radius: .75rem; }
    #folio_sidebar .folio-summary .card:last-child { background: #f6f1ff; border-color: #e4d9fa; }
    #folio_sidebar .folio-summary strong { font-size: clamp(.95rem, 2.7vw, 1.45rem); font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    #folio_sidebar .folio-posting { background: #fff; border: 1px solid #dfe4ed; border-radius: .75rem; }
    #folio_sidebar .folio-posting summary { padding: .75rem .9rem; cursor: pointer; }
    #folio_sidebar .folio-posting summary .badge { float: right; margin-left: .5rem; }
    #folio_sidebar .folio-tabs { border: 1px solid #dfe4ed; border-radius: .75rem; background: #fff; padding: .25rem; }
    #folio_sidebar .folio-tabs .nav-link { border-radius: .5rem; color: #344055; }
    #folio_sidebar .folio-tabs .nav-link.active { background: #ede4fa; color: #3d146e; font-weight: 700; }
    #folio_sidebar .folio-history { background: #fff; border: 1px solid #dfe4ed; border-radius: .75rem; }
    #folio_sidebar .folio-history-heading { padding: .75rem .9rem; }
    #folio_sidebar .folio-history .table { margin-bottom: 0; }
    #folio_sidebar .folio-history .table th { background: #f1f3f8; color: #39465c; white-space: nowrap; }
    #folio_sidebar .folio-history .table :is(th, td) { padding: .65rem .75rem; }
    #folio_sidebar .folio-date, #folio_sidebar .folio-amount { white-space: nowrap; font-variant-numeric: tabular-nums; }
    .swal2-popup.hotel-checkout-dialog { width: min(100%, 610px); padding: 0; border-radius: 1rem; color: #182235; }
    .hotel-checkout-dialog .swal2-title { padding: 1.25rem 1.5rem .25rem; text-align: left; font-size: 1.4rem; }
    .hotel-checkout-dialog .checkout-heading { display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
    .hotel-checkout-dialog .checkout-preview {
        display: inline-flex; flex: none; align-items: center; gap: .4rem; min-height: 36px;
        padding: .4rem .65rem; border: 1px solid #ddd2ee; border-radius: .5rem;
        background: #f6f1fc; color: #3d146e; font-size: .8rem; font-weight: 600;
        line-height: 1.2; white-space: nowrap; text-decoration: none;
    }
    .hotel-checkout-dialog .checkout-preview i { font-size: 1rem; line-height: 1; }
    .hotel-checkout-dialog .checkout-preview:hover { background: #ebe0f8; color: #301055; }
    .hotel-checkout-dialog .checkout-preview:focus-visible { outline: 2px solid #673b9c; outline-offset: 2px; }
    .hotel-checkout-dialog .swal2-html-container { margin: 0; padding: 0 1.5rem 1.25rem; color: inherit; font-size: .9rem; }
    .hotel-checkout-dialog .swal2-actions {
        display: flex; justify-content: flex-end; gap: .5rem; width: 100%; margin: 0; padding: 1rem 1.5rem;
        border-top: 1px solid #e3e7ef; background: #f7f8fb; border-radius: 0 0 1rem 1rem;
    }
    .hotel-checkout-dialog .checkout-status { background: #edf8f1; border: 1px solid #c5e6d2; color: #125b37; border-radius: .625rem; }
    .hotel-checkout-dialog .checkout-status-warning { background: #fff7e6; border-color: #edd6a3; color: #684400; }
    .hotel-checkout-dialog .checkout-totals { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .5rem; margin: .75rem 0; }
    .hotel-checkout-dialog .checkout-total { min-width: 0; padding: .7rem; border: 1px solid #e3e7ef; border-radius: .625rem; background: #f7f8fb; }
    .hotel-checkout-dialog .checkout-total strong { display: block; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    @media (max-width: 575.98px) {
        .hotel-checkout-dialog .swal2-title { padding: 1rem 1rem .25rem; }
        .hotel-checkout-dialog .swal2-html-container, .hotel-checkout-dialog .swal2-actions { padding-left: 1rem; padding-right: 1rem; }
        .hotel-checkout-dialog .checkout-total { padding: .45rem; }
        .hotel-checkout-dialog .swal2-actions .btn { flex: 1 1 auto; white-space: normal; }
    }
    @media (max-width: 575.98px) {
        #folio_sidebar .offcanvas-header { flex-wrap: wrap; }
        #folio_sidebar .folio-summary .card { padding: .65rem .45rem; }
        #folio_sidebar .folio-summary small { font-size: .72rem; }
    }
    /* Context Menu Styles */
    .context-menu {
        position: fixed;
        z-index: 10000;
        width: 220px;
        background: white;
        border-radius: 8px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        display: none;
        overflow: hidden;
        border: 1px solid #e1e1e1;
        animation: fadeIn 0.1s ease-out;
    }
    .context-menu-header {
        background: #f8f9fa;
        padding: 8px 12px;
        font-weight: 600;
        border-bottom: 1px solid #eee;
        font-size: 0.85em;
        color: #495057;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .context-menu-item {
        padding: 10px 15px;
        cursor: pointer;
        font-size: 14px;
        color: #333;
        display: flex;
        align-items: center;
        transition: all 0.2s;
    }
    .context-menu-item:hover {
        background-color: #f0f7ff;
        color: var(--bs-primary);
        padding-left: 18px; /* Subtle slide effect */
    }
    .context-menu-item i {
        margin-right: 12px;
        width: 16px;
        text-align: center;
        font-size: 16px;
    }
    .context-menu-divider {
        height: 1px;
        background: #eee;
        margin: 4px 0;
    }

    /* Room Status Indicator Styles */
    .room-status-indicator {
        position: absolute;
        top: 10px;
        left: 10px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        box-shadow: 0 0 0 2px white;
    }

    .indicator-Available { background-color: #28c76f; }
    .indicator-Booked { background-color: #7367f0; }
    .indicator-Reserved { background-color: #00cfe8; }
    .indicator-CheckedIn { background-color: #ea5455; }
    .indicator-Occupied { background-color: #ea5455; }
    .indicator-CheckedOut { background-color: #ff9f43; }
    .indicator-Dirty { background-color: #ff9f43; }

    .hotel-action-card {
        border: 1px solid #edf0f2;
        border-left: 4px solid #0d6efd;
        border-radius: 8px;
        background: #fff;
        padding: 14px;
        height: 100%;
        cursor: pointer;
        transition: box-shadow 0.2s ease, transform 0.2s ease;
    }
    .hotel-action-card:hover {
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
        transform: translateY(-1px);
    }
    .hotel-action-card.danger { border-left-color: #dc3545; }
    .hotel-action-card.warning { border-left-color: #ffc107; }
    .hotel-action-card.success { border-left-color: #198754; }
    .hotel-action-card.info { border-left-color: #0dcaf0; }
    .hotel-action-count {
        font-size: 1.6rem;
        font-weight: 700;
        line-height: 1;
    }
    .hotel-action-label {
        font-size: 0.78rem;
        color: #6c757d;
        margin-top: 4px;
    }
    .hotel-attention-card:disabled {
        cursor: default;
        opacity: 0.65;
        box-shadow: none;
        transform: none;
    }
    #hotel_attention_queue button:focus-visible {
        outline: 2px solid var(--bs-primary);
        outline-offset: 2px;
    }
    #todayBook_table_tab,
    #all_table_tab {
        scroll-margin-top: 5rem;
    }
    @media (max-width: 575.98px) {
        .hotel-attention-card {
            padding: 10px 8px;
        }
    }
    .keyboard-focus-ring {
        box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.18) !important;
        border-color: #0d6efd !important;
    }
    .dashboard-room-flags {
        min-height: 24px;
    }
    .dashboard-room-flags .badge {
        font-size: 0.68rem;
        font-weight: 700;
        border-radius: 8px;
        padding: 5px 7px;
    }
    .dashboard-actions-btn {
        border-radius: 8px;
        font-weight: 700;
        padding: 4px 8px;
        background: #fff;
    }
    #roomStatusFilter {
        flex-wrap: wrap;
    }
</style>

<!-- Context Menu Element -->
<div id="roomContextMenu" class="context-menu">
    <div class="context-menu-header" id="ctxMenuHeader">Room Actions</div>
    <div id="ctxMenuItems"></div>
</div>

<div class="page-wrapper pos-pg-wrapper ms-0">
    <div class="content pos-design p-0">
        <div class="row pos-wrapper">
            <!-- Products -->
            <div class="col-12 d-flex">
                <div class="pos-categories tabs_wrapper p-0 flex-fill">
                    <div class="content-wrap">

                        <div class="tab-content-wrap">

                            <section class="mb-3" aria-labelledby="hotel_attention_heading">
                                <h2 class="h5 mb-2" id="hotel_attention_heading">Needs Attention</h2>
                                <div class="row g-2 g-md-3" id="hotel_attention_queue">
                                    <div class="col-4">
                                        <button type="button" class="hotel-action-card hotel-attention-card info w-100 text-start" aria-controls="todayBook_table_tab" onclick="showTodayArrivals(true)" disabled>
                                            <span class="d-flex align-items-center justify-content-between gap-2">
                                                <span><span class="hotel-action-count d-block" id="hotel_attention_arrivals">&mdash;</span><span class="hotel-action-label d-block">Arrivals due today</span></span>
                                                <span class="avatar avatar-md bg-light rounded text-dark d-none d-md-inline-flex" aria-hidden="true"><i class="ti ti-door-enter fs-20"></i></span>
                                            </span>
                                        </button>
                                    </div>
                                    <div class="col-4">
                                        <button type="button" class="hotel-action-card hotel-attention-card warning w-100 text-start" aria-controls="all_table_tab" onclick="setDashboardActionFilter('CheckoutToday', true)" disabled>
                                            <span class="d-flex align-items-center justify-content-between gap-2">
                                                <span><span class="hotel-action-count d-block" id="hotel_attention_departures">&mdash;</span><span class="hotel-action-label d-block">Departures due today</span></span>
                                                <span class="avatar avatar-md bg-light rounded text-dark d-none d-md-inline-flex" aria-hidden="true"><i class="ti ti-door-exit fs-20"></i></span>
                                            </span>
                                        </button>
                                    </div>
                                    <div class="col-4">
                                        <button type="button" class="hotel-action-card hotel-attention-card warning w-100 text-start" aria-controls="all_table_tab" onclick="setDashboardActionFilter('Dirty', true)" disabled>
                                            <span class="d-flex align-items-center justify-content-between gap-2">
                                                <span><span class="hotel-action-count d-block" id="hotel_attention_cleaning">&mdash;</span><span class="hotel-action-label d-block">Rooms to clean</span></span>
                                                <span class="avatar avatar-md bg-light rounded text-dark d-none d-md-inline-flex" aria-hidden="true"><i class="ti ti-brush fs-20"></i></span>
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </section>

                            <div class="mb-4">
                                <div class="d-flex align-items-center justify-content-between flex-wrap mb-2">
                                    <h2 class="h5 mb-1">Other front-desk tasks</h2>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearDashboardActionFilter()">
                                        <i class="ti ti-filter-off me-1"></i>Clear Queue Filter
                                    </button>
                                </div>
                                <div class="row g-3" id="hotel_action_queue">
                                    <div class="col-12 text-muted small">Loading action queue...</div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div>
                                    <h2 class="mb-1" id="today_arrivals_title">Today's Arrivals</h2>
                                    <p class="text-muted small mb-0" id="today_arrivals_subtitle">Bookings arriving today and waiting for allocation/check-in.</p>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="btn_show_today_arrivals" onclick="showTodayArrivals()">
                                    <i class="ti ti-calendar me-1"></i>Show Today's Arrivals
                                </button>
                            </div>
                            <br>
                            <div class="pos-products">
                                <div class="tabs_container">
                                    <div  class="tab_content active" data-tab="all">
                                        <div class="row g-3" id="todayBook_table_tab" tabindex="-1" aria-labelledby="today_arrivals_title">

                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mt-4">
                                <h2 id="all_rooms_heading">All Rooms</h2>
                                <div class="d-flex flex-column gap-2 align-items-end">
                                    <div class="d-flex gap-3 align-items-center">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="autoRefreshToggle">
                                            <label class="form-check-label" for="autoRefreshToggle">Auto-Refresh</label>
                                        </div>
                                        <div class="btn-group flex-wrap" role="group" id="roomStatusFilter">
                                            <button type="button" class="btn btn-outline-secondary btn-sm active" data-filter="All">All</button>
                                            <button type="button" class="btn btn-outline-success btn-sm" data-filter="Available">Available</button>
                                            <button type="button" class="btn btn-outline-primary btn-sm" data-filter="InHouse">In-house</button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" data-filter="Due">Due</button>
                                            <button type="button" class="btn btn-outline-warning btn-sm" data-filter="Dirty">Dirty</button>
                                            <button type="button" class="btn btn-outline-info btn-sm" data-filter="CheckoutToday">Checkout Today</button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" data-filter="Overdue">Overdue</button>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-2 align-items-center">
                                        <select class="form-select form-select-sm" id="roomTypeFilter" style="width: auto;">
                                            <option value="All">All Types</option>
                                        </select>
                                        <select class="form-select form-select-sm" id="roomCategoryFilter" style="width: auto;">
                                            <option value="All">All Categories</option>
                                        </select>
                                        <select class="form-select form-select-sm" id="roomBedTypeFilter" style="width: auto;">
                                            <option value="All">All Bed Types</option>
                                        </select>
                                        <div class="input-group input-group-sm" style="width: 280px;">
                                            <span class="input-group-text"><i class="ti ti-search"></i></span>
                                            <input type="text" class="form-control" id="roomSearchInput" placeholder="Search room, guest, mobile, booking...">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="pos-products">
                                <div class="tabs_container">
                                    <div  class="tab_content active" data-tab="all">
                                        <div class="row g-3" id="all_table_tab" tabindex="-1" aria-labelledby="all_rooms_heading"></div>
                                    </div>
                                </div>
                            </div>
                            <section class="my-4 d-none" id="pending_occupied_section" aria-labelledby="pending_occupied_title">
                                <h2 class="mb-1" id="pending_occupied_title">Pending Bookings</h2>
                                <p class="text-muted small mb-2">Room stays still marked occupied after their planned checkout date.</p>
                                <div id="pending_occupied_bookings" aria-live="polite"></div>
                            </section>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Folio / Billing Modal -->
            <!-- Folio / Billing Sidebar -->
            <div class="offcanvas offcanvas-end" tabindex="-1" id="folio_sidebar" aria-labelledby="folio_sidebar_title">
                <div class="offcanvas-header border-bottom">
                    <div class="flex-grow-1">
                        <h5 class="offcanvas-title fw-bold mb-1" id="folio_sidebar_title">Billing &amp; Folio Management</h5>
                        <p class="small text-muted mb-0" id="folio_booking_context"></p>
                    </div>
                    <a target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark d-none" id="folio_print_bill_btn">
                        <i class="ti ti-printer me-1"></i> Preview Bill
                    </a>
                    <button type="button" class="btn-close ms-1" data-bs-dismiss="offcanvas" aria-label="Close folio"></button>
                </div>
                <div class="offcanvas-body">
                    <p id="folio_load_status" class="small text-muted" role="status"></p>
                    <div id="folio_content" class="d-none">
                    <div class="folio-summary mb-3">
                        <div class="card"><small>Total Charges</small><strong id="lbl_total_charges">₹0.00</strong></div>
                        <div class="card"><small>Net Paid</small><strong class="text-success" id="lbl_total_paid">₹0.00</strong></div>
                        <div class="card"><small>Balance Due</small><strong id="lbl_balance">₹0.00</strong></div>
                    </div>

                    <details class="folio-posting mb-3" id="folio_posting_breakdown">
                        <summary class="fw-semibold small">Posting Breakdown <span class="badge" id="folio_posting_status"></span></summary>
                        <div class="px-3 pb-3">
                            <div class="row g-2">
                                <div class="col-6 col-md-3"><small class="text-muted d-block">Posted Room Rent</small><strong id="lbl_posted_room_rent">0.00</strong></div>
                                <div class="col-6 col-md-3"><small class="text-muted d-block">Other Posted Charges</small><strong id="lbl_other_charges">0.00</strong></div>
                                <div class="col-6 col-md-3"><small class="text-muted d-block">Unposted Room Amount</small><strong id="lbl_unposted_room_amount">0.00</strong></div>
                                <div class="col-6 col-md-3"><small class="text-muted d-block">Room Booking Amount</small><strong id="lbl_room_booking_amount">0.00</strong></div>
                            </div>
                            <div class="small text-muted mt-2" id="folio_posting_note"></div>
                        </div>
                    </details>

                    <!-- Tabs -->
                    <ul class="nav nav-pills nav-justified folio-tabs" role="tablist" aria-label="Folio history">
                        <li class="nav-item" role="presentation"><a class="nav-link active" id="folio_charges_tab" href="#tab_charges" role="tab" aria-controls="tab_charges" aria-selected="true" data-bs-toggle="tab" onclick="showFolioChargesTab(false);"><i class="ti ti-receipt me-1" aria-hidden="true"></i> Charges</a></li>
                        <li class="nav-item" role="presentation"><a class="nav-link" id="folio_payments_tab" href="#tab_payments" role="tab" aria-controls="tab_payments" aria-selected="false" data-bs-toggle="tab" onclick="showFolioPaymentsTab(0, false);"><i class="ti ti-wallet me-1" aria-hidden="true"></i> Payments</a></li>
                    </ul>

                    <!-- Hidden Add Forms (Toggled via JS) -->
                    <div id="add_charge_section" class="bg-light p-3 mt-4 rounded border <?= $hotel_permissions["charges"]["create"] ? "" : "d-none" ?>">
                        <h6 class="fw-bold ">Add New Service Charge</h6>
                        <!-- Row 1: Item Search + Type -->
                        <div class="row g-2 mb-2">
                            <div class="col-md-6 position-relative">
                                <label class="visually-hidden" for="new_charge_item_search">Inventory item</label>
                                <select id="new_charge_item_search" placeholder="Search inventory item (optional)">
                                    <option value="">Search inventory item (optional)</option>
                                </select>
                                <input type="hidden" id="new_charge_item_id" value="0">
                                <input type="hidden" id="new_charge_godown_id" value="0">
                            </div>
                            <div class="col-md-3"><label class="visually-hidden" for="new_charge_type">Charge type</label><select id="new_charge_type" class="form-select"><option value="FOOD">Food</option><option value="MINIBAR">Mini Bar</option><option value="LAUNDRY">Laundry</option><option value="SERVICE">Service</option><option value="OTHER">Other</option></select></div>
                            <div class="col-md-3"><input type="text" id="new_charge_desc" class="form-control border-0 shadow-none" placeholder="Description"></div>
                        </div>
                        <!-- Row 2: Qty, Rate, Tax, Total, Post -->
                        <div class="row g-2 align-items-end">
                            <div class="col-md-2">
                                <label class="small text-muted">Qty</label>
                                <input type="number" id="new_charge_qty" class="form-control border-0 shadow-none" value="1" min="1">
                            </div>
                            <div class="col-md-2">
                                <label class="small text-muted">Unit Price</label>
                                <input type="number" id="new_charge_unit_price" class="form-control border-0 shadow-none" placeholder="0.00" step="0.01">
                            </div>
                            <div class="col-md-2">
                                <label class="small text-muted">Tax %</label>
                                <input type="number" id="new_charge_tax_pct" class="form-control border-0 shadow-none" value="0" step="0.01">
                            </div>
                            <div class="col-md-2">
                                <label class="small text-muted">Tax Amt</label>
                                <input type="number" id="new_charge_tax_amt" class="form-control border-0 shadow-none bg-white" value="0" readonly>
                            </div>
                            <div class="col-md-2">
                                <label class="small text-muted fw-bold">Total</label>
                                <input type="number" id="new_charge_amt" class="form-control border-0 shadow-none fw-bold bg-white" placeholder="0.00" readonly>
                            </div>
                            <?php if ($hotel_permissions["charges"]["create"]): ?>
                                <div class="col-md-2"><button class="btn btn-primary w-100" onclick="submitCharge()"><i class="ti ti-check me-1"></i>Add</button></div>
                            <?php endif; ?>
                        </div>
                        <div id="selected_item_badge" class="mt-2 d-none">
                            <span class="badge bg-primary me-1" id="badge_item_name"></span>
                            <span class="badge bg-secondary me-1" id="badge_item_stock"></span>
                            <a href="javascript:void(0)" class="badge bg-danger" onclick="clearItemSelection()"><i class="ti ti-x"></i> Clear</a>
                        </div>
                    </div>

                    <div id="add_payment_section" class="d-none bg-light p-3 mt-4 rounded border">
                        <h6 class="fw-bold ">Receive Payment</h6>
                        <div class="row g-2">
                            <div class="col-md-3"><select id="new_pay_mode" class="form-select border-0 shadow-none"><option value="CASH">Cash</option><option value="CARD">Card</option><option value="UPI">UPI</option></select></div>
                            <div class="col-md-5"><input type="text" id="new_pay_ref" class="form-control border-0 shadow-none" placeholder="Reference No"></div>
                            <div class="col-md-2"><input type="number" id="new_pay_amt" class="form-control border-0 shadow-none" placeholder="0.00"></div>
                            <?php if ($hotel_permissions["payments"]["create"]): ?>
                                <div class="col-md-2"><button class="btn btn-success w-100" onclick="submitPayment()">Pay</button></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div id="add_refund_section" class="d-none bg-light p-3 mt-4 rounded border">
                        <h6 class="fw-bold  text-danger">Record Refund</h6>
                        <div class="row g-2">
                            <div class="col-md-3"><select id="new_refund_mode" class="form-select border-0 shadow-none"><option value="CASH">Cash</option><option value="CARD">Card</option><option value="UPI">UPI</option><option value="BANK">Bank</option></select></div>
                            <div class="col-md-3"><input type="text" id="new_refund_ref" class="form-control border-0 shadow-none" placeholder="Reference No"></div>
                            <div class="col-md-2"><input type="number" id="new_refund_amt" class="form-control border-0 shadow-none" placeholder="0.00"></div>
                            <div class="col-md-3"><input type="text" id="new_refund_note" class="form-control border-0 shadow-none" placeholder="Refund note"></div>
                            <?php if ($hotel_permissions["refunds"]["create"]): ?>
                                <div class="col-md-1"><button class="btn btn-danger w-100" onclick="submitRefund()">Refund</button></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="tab-content pt-3">
                        <!-- Charges Tab -->
                        <div class="tab-pane folio-history show active" id="tab_charges" role="tabpanel" aria-labelledby="folio_charges_tab">
                            <div class="folio-history-heading d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                <h6 class="fw-bold mb-0">Charge History</h6>
                                <?php if ($hotel_permissions["charges"]["create"]): ?>
                                    <button class="btn btn-sm btn-primary" onclick="showAddCharge()"><i class="ti ti-plus"></i> Add Charge</button>
                                <?php endif; ?>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover table-center">
                                    <thead class="thead-light"><tr><th>Date</th><th>Type</th><th>Description</th><th class="text-end">Amount</th><th class="text-end">Action</th></tr></thead>
                                    <tbody id="table_charges_body"></tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Payments Tab -->
                        <div class="tab-pane folio-history" id="tab_payments" role="tabpanel" aria-labelledby="folio_payments_tab">
                            <div class="folio-history-heading d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                <h6 class="fw-bold mb-0">Payment History</h6>
                                <div class="d-flex gap-2">
                                    <?php if ($hotel_permissions["refunds"]["create"]): ?>
                                        <button class="btn btn-sm btn-outline-danger d-none" id="folio_refund_btn" onclick="showAddRefund()"><i class="ti ti-arrow-back-up"></i> Refund</button>
                                    <?php endif; ?>
                                    <?php if ($hotel_permissions["payments"]["create"]): ?>
                                        <button class="btn btn-sm btn-success" onclick="showAddPayment()"><i class="ti ti-plus"></i> Add Payment</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover table-center">
                                    <thead class="thead-light"><tr><th>Date</th><th>Mode</th><th>Ref</th><th class="text-end">Amount</th><th class="text-end">Action</th></tr></thead>
                                    <tbody id="table_payments_body"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <div class="pos-footer bg-white p-3 border-top">
        <div class="d-flex align-items-center justify-content-end flex-wrap gap-3">


            <?php if ($hotel_permissions["advance"]["create"]): ?>
                <a href="javascript:void(0);" 
                   class="btn btn-primary d-inline-flex align-items-center justify-content-center"
                   id="manage_adbooking_btn"
                   onclick="openUnifiedBooking('advance')">
                    <i class="ti ti-plus me-2"></i>New Reservation
                </a>
            <?php endif; ?>

            <?php if ($hotel_permissions["allocation"]["read"]): ?>
                <a href="javascript:void(0);" 
                   class="btn btn-secondary d-inline-flex align-items-center justify-content-center"
                   id="room_booking_btn"
                   data-bs-toggle="offcanvas"
                   data-bs-target="#roomBookingsidebar">
                    <i class="ti ti-list me-2"></i>Booking List
                </a>
            <?php endif; ?>

            <?php if ($hotel_permissions["customers"]["read"]): ?>
                <a href="javascript:void(0);" 
                   class="btn btn-orange d-inline-flex align-items-center justify-content-center"
                   id="manage_customer_btn"
                   data-bs-toggle="offcanvas"
                   data-bs-target="#customersidebar">
                    <i class="ti ti-player-pause me-2"></i>Customers
                </a>
            <?php endif; ?>

            <?php if ($hotel_permissions["rates"]["read"]): ?>
                <a href="javascript:void(0);" 
                   class="btn btn-purple d-inline-flex align-items-center justify-content-center"
                   id="manage_tariffs_btn"
                   data-bs-toggle="offcanvas"
                   data-bs-target="#tariffsidebar">
                    <i class="ti ti-settings me-2"></i>Manage Tariffs
                </a>
            <?php endif; ?>

            <?php if ($hotel_permissions["nightAudit"]["create"]): ?>
                <a href="javascript:void(0);" 
                   class="btn btn-dark d-inline-flex align-items-center justify-content-center"
                   onclick="runNightAudit()"
                   title="Post Daily Room Charges">
                    <i class="ti ti-moon me-2"></i>Night Audit
                </a>
            <?php endif; ?>

            <?php if ($hotel_permissions["policeReport"]["read"]): ?>
                <a href="/hmbooking/police_report/<?= date('Y-m-d') ?>" 
                   target="_blank"
                   class="btn btn-secondary d-inline-flex align-items-center justify-content-center"
                   title="Daily Arrival List">
                    <i class="ti ti-file-text me-2"></i>Police Report
                </a>
            <?php endif; ?>

            <?php if ($hotel_permissions["direct"]["create"]): ?>
                <a href="javascript:void(0);" 
                   class="btn btn-success d-inline-flex align-items-center justify-content-center"
                   onclick="openQuickBook()"
                   title="Quick Walk-In Booking">
                    <i class="ti ti-bolt me-2"></i>Quick Book
                </a>
            <?php endif; ?>
        </div>
    </div>

</div>
</div>



<!--advance booking-->
<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="adBookingsidebar" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content" style="padding: 0px; border-radius: 0px;">
                <div class="page-header" style="padding: 24px <?= false ? '24px  24px' : '0px' ?> <?= false ? '24px' : '24px' ?>; margin-bottom: 0px;">
                    <div class="add-item d-flex">
                        <div class="page-title">
                            <h4 class="fw-bold">Advance Bookings</h4>
                            <h6>Manage all customer bookings</h6>
                        </div>
                    </div>
                    <ul class="table-top-head">
                        <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" onclick="$('.datatable11').DataTable().ajax.reload()"><i class="ti ti-refresh"></i></a></li>
                    </ul>

                    <div class="page-btn d-flex align-items-center gap-3">
                        <?php if ($hotel_permissions["advance"]["create"]): ?>
                            <a href="javascript:void(0);" class="btn btn-primary" id="add_booking_btn" onclick="openUnifiedBooking('advance')">
                                <i class="ti ti-circle-plus me-1"></i>NEW BOOKING
                            </a>
                        <?php endif; ?>

                        <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas">
                            <i data-feather="arrow-left" class="me-2"></i>Back
                        </a>
                    </div>
                </div>

                <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table datatable11">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="text-center" style="width: 15px">#</th>
                                        <th>Booking Code</th>
                                        <th>Customer Name</th>
                                        <th>Check-in Date<br>Check-out date</th>
                                        <th>Total Amount</th>
                                        <th>Payment Status</th>
                                        <th>Status</th>
                                        <th style="width: 20px;" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Single Window Hotel Booking Console -->
<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="unified_booking_sidebar" style="width: 65%; max-width: 880px;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content p-3 p-md-4">
                <!-- Header with Mode Switcher -->
                <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-1" id="unified_sidebar_title"><i class="ti ti-door-enter me-2 text-primary"></i>Hotel Booking Console</h4>
                        <p class="text-muted small mb-0">Single window front-desk check-in & advance reservation</p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="btn-group p-1 bg-light rounded-pill border" role="group">
                            <button type="button" class="btn btn-sm rounded-pill fw-bold active" id="mode_direct_btn" onclick="setUnifiedBookingMode('direct')">
                                <i class="ti ti-bolt me-1 text-warning"></i>Direct Walk-In
                            </button>
                            <button type="button" class="btn btn-sm rounded-pill fw-bold text-muted" id="mode_advance_btn" onclick="setUnifiedBookingMode('advance')">
                                <i class="ti ti-calendar me-1 text-primary"></i>Advance Booking
                            </button>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-circle" data-bs-dismiss="offcanvas" style="width: 32px; height: 32px; padding: 0;">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                </div>

                <form id="unified_booking_form">
                    <input type="hidden" name="BOOKING_MODE" id="unified_BOOKING_MODE" value="direct">
                    <input type="hidden" name="ID" id="unified_ID" value="0">
                    <input type="hidden" name="CUSTOMER_ID" id="unified_CUSTOMER_ID" value="0">
                    <input type="hidden" name="CUSTOMER_NAME" id="unified_CUSTOMER_NAME">
                    <input type="hidden" name="ROOM_ID" id="unified_ROOM_ID" value="">
                    <input type="hidden" name="ROOM_NUMBER" id="unified_ROOM_NUMBER" value="">
                    <input type="hidden" name="ROOM_TYPE" id="unified_ROOM_TYPE" value="">
                    <input type="hidden" name="BED_TYPE" id="unified_BED_TYPE" value="">
                    <input type="hidden" name="ROOM_PREFERENCE" id="unified_ROOM_PREFERENCE" value="">

                    <!-- Section 1: Guest Information (Inline Profiling - Zero Popups) -->
                    <div class="card border shadow-none mb-3">
                        <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark"><i class="ti ti-user-circle me-1 text-primary"></i>Guest Details</span>
                            <span id="unified_customer_badge" class="badge bg-soft-secondary text-muted">New Guest</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1">Mobile Number <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text"><i class="ti ti-phone"></i></span>
                                        <input type="tel" class="form-control" name="MOBILE_NUMBER" id="unified_MOBILE_NUMBER" placeholder="10-digit Mobile" maxlength="15" required autocomplete="off">
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small fw-bold mb-1">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="FULL_NAME" id="unified_FULL_NAME" placeholder="Guest Full Name" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">Gender</label>
                                    <select class="form-select form-select-sm" name="GENDER" id="unified_GENDER">
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1 text-muted">Email (Optional)</label>
                                    <input type="email" class="form-control form-control-sm" name="EMAIL" id="unified_EMAIL" placeholder="guest@example.com">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1 text-muted">ID Proof Type</label>
                                    <select class="form-select form-select-sm" name="ID_TYPE" id="unified_ID_TYPE">
                                        <option value="Aadhaar">Aadhaar Card</option>
                                        <option value="Passport">Passport</option>
                                        <option value="Driving License">Driving License</option>
                                        <option value="Voter ID">Voter ID</option>
                                        <option value="Other">Other Government ID</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1 text-muted">ID Number</label>
                                    <input type="text" class="form-control form-control-sm" name="ID_NUMBER" id="unified_ID_NUMBER" placeholder="Enter ID #">
                                </div>
                                <div class="col-md-6 direct-only-wrap">
                                    <label class="form-label small mb-1 text-muted">Coming From</label>
                                    <input type="text" class="form-control form-control-sm" name="VISIT_FROM" id="unified_VISIT_FROM" placeholder="Origin City">
                                </div>
                                <div class="col-md-6 direct-only-wrap">
                                    <label class="form-label small mb-1 text-muted">Going To</label>
                                    <input type="text" class="form-control form-control-sm" name="VISIT_TO" id="unified_VISIT_TO" placeholder="Destination City">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Stay Schedule & Live Room Selection -->
                    <div class="card border shadow-none mb-3">
                        <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark"><i class="ti ti-calendar me-1 text-primary"></i>Stay Schedule & Room Allocation</span>
                            <span id="unified_stay_badge" class="badge bg-soft-primary text-primary fw-bold">1 Night Stay</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-2 mb-3">
                                <div class="col-md-5">
                                    <label class="form-label small fw-bold mb-1">Check-In Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control form-control-sm" name="CHECK_IN_DATE" id="unified_CHECK_IN_DATE" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small fw-bold mb-1">Check-Out Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control form-control-sm" name="CHECK_OUT_DATE" id="unified_CHECK_OUT_DATE" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small mb-1 text-muted">Duration</label>
                                    <input type="text" class="form-control form-control-sm bg-light text-center fw-bold" id="unified_display_nights_input" value="1 Night" readonly>
                                </div>
                            </div>

                            <!-- Live Room Availability Status & Conflict Alert -->
                            <div id="unified_availability_status" class="mb-2"></div>
                            <div id="unified_conflict_banner" class="mb-2 d-none"></div>

                            <!-- Room Selector Dropdown and Grid Toggle -->
                            <div class="row g-2 align-items-end mb-2">
                                <div class="col-md-8">
                                    <label class="form-label small fw-bold mb-1">Choose Room to Allot <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm" id="unified_room_quick_select">
                                        <option value="">-- Choose Stay Dates First --</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <button type="button" class="btn btn-sm btn-outline-primary w-100" id="unified_toggle_room_grid_btn">
                                        <i class="ti ti-layout-grid me-1"></i><span id="unified_toggle_grid_label">Browse Room Grid</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Expandable Visual Room Cards Grid -->
                            <div id="unified_room_grid_wrap" class="d-none border rounded p-3 bg-light mb-2" style="max-height: 240px; overflow-y: auto;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <small class="fw-bold text-muted">Click a room card to select or deselect:</small>
                                    <input type="text" class="form-control form-control-sm w-50" id="unified_room_search_filter" placeholder="Search room #...">
                                </div>
                                <div class="row g-2" id="unified_room_grid_cards"></div>
                            </div>

                            <!-- Allocated Room Tags / Chips -->
                            <div class="mt-2 pt-2 border-top">
                                <label class="form-label small text-muted mb-1 d-block fw-bold">Allocated Room(s):</label>
                                <div id="unified_selected_rooms_list" class="d-flex flex-wrap gap-2">
                                    <span class="text-muted small fst-italic" id="unified_no_rooms_text">No room selected yet. Pick a room above.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Occupancy, Rate Plan & Remarks -->
                    <div class="card border shadow-none mb-3">
                        <div class="card-header bg-light py-2 px-3">
                            <span class="fw-bold text-dark"><i class="ti ti-settings me-1 text-primary"></i>Occupancy & Plan</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">Adults (PAX)</label>
                                    <input type="number" class="form-control form-control-sm" name="TOTAL_PAX" id="unified_TOTAL_PAX" value="2" min="1">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small mb-1 text-muted">Children</label>
                                    <input type="number" class="form-control form-control-sm" name="CHILDREN" id="unified_CHILDREN" value="0" min="0">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small mb-1 text-muted">Extra Beds</label>
                                    <select class="form-select form-select-sm" name="EXTRA_BEDS" id="unified_EXTRA_BEDS">
                                        <option value="0" selected>0 Beds</option>
                                        <option value="1">1 Bed</option>
                                        <option value="2">2 Beds</option>
                                        <option value="3">3 Beds</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="unified_EXTRA_BED_CHARGE" class="form-label small mb-1 text-muted">Bed Rate/Nt (₹)</label>
                                    <input type="number" step="0.01" class="form-control form-control-sm" name="EXTRA_BED_CHARGE" id="unified_EXTRA_BED_CHARGE" value="0.00">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1 text-muted">Rate Plan</label>
                                    <select class="form-select form-select-sm" name="RATE_PLAN_ID" id="unified_RATE_PLAN_ID">
                                        <option value="0" selected>Standard Rate (EP - Room Only)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1 text-muted">Booking Source</label>
                                    <select class="form-select form-select-sm" name="BOOKING_SOURCE" id="unified_BOOKING_SOURCE">
                                        <option value="WalkIn" selected>Walk-in</option>
                                        <option value="Website">Website</option>
                                        <option value="Phone">Phone</option>
                                        <option value="OTA">OTA / Online</option>
                                        <option value="Agent">Travel Agent</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small mb-1 text-muted">Special Remarks / Notes</label>
                                    <textarea class="form-control form-control-sm" name="REMARKS" id="unified_REMARKS" rows="2" placeholder="e.g. VIP guest, early check-in, sea view..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 4: Live Financials & Billing -->
                    <div class="card border shadow-none mb-3">
                        <div class="card-header bg-light py-2 px-3">
                            <span class="fw-bold text-dark"><i class="ti ti-receipt me-1 text-primary"></i>Tariff & Billing Summary</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-2 mb-3">
                                <div class="col-md-4">
                                    <label for="unified_BASE_RATE" class="form-label small fw-bold mb-1">Base Rate / Night (₹)</label>
                                    <input type="number" min="0" max="99999999.99" step="0.01" class="form-control form-control-sm" name="BASE_RATE" id="unified_BASE_RATE" value="0.00" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1 text-muted">Total Room Tariff (₹)</label>
                                    <input type="number" step="0.01" class="form-control form-control-sm bg-light" name="BASE_AMOUNT" id="unified_BASE_AMOUNT" value="0.00" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1 text-muted">Discount (₹)</label>
                                    <input type="number" step="0.01" class="form-control form-control-sm" name="DISCOUNT_VALUE" id="unified_DISCOUNT_VALUE" value="0.00">
                                </div>
                            </div>

                            <!-- Financial Breakdown Summary Box -->
                            <div class="bg-light p-3 rounded border mb-3">
                                <div class="row small g-2">
                                    <div class="col-6 text-muted">Taxable Amount:</div>
                                    <div class="col-6 text-end fw-bold" id="unified_display_taxable">₹0.00</div>
                                    <div class="col-6 text-muted"><span id="unified_tax_label">Tax (0% GST)</span>:</div>
                                    <div class="col-6 text-end fw-bold" id="unified_display_tax">₹0.00</div>
                                    <div class="col-6 fw-bold fs-15 text-primary border-top pt-2">Total Amount:</div>
                                    <div class="col-6 text-end fw-bold fs-15 text-primary border-top pt-2" id="unified_display_total">₹0.00</div>
                                    <div class="col-6 fw-bold fs-14 text-danger">Balance Due:</div>
                                    <div class="col-6 text-end fw-bold fs-14 text-danger" id="unified_display_balance">₹0.00</div>
                                </div>
                            </div>

                            <!-- Payment Details -->
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1">Paid / Advance (₹)</label>
                                    <input type="number" step="0.01" class="form-control form-control-sm fw-bold text-success" name="ADVANCE_PAID" id="unified_ADVANCE_PAID" value="0.00">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1">Payment Mode</label>
                                    <select class="form-select form-select-sm" name="PAYMENT_MODE" id="unified_PAYMENT_MODE">
                                        <option value="CASH" selected>Cash</option>
                                        <option value="UPI">UPI / QR Code</option>
                                        <option value="CARD">Debit / Credit Card</option>
                                        <option value="BANK">Bank Transfer / NEFT</option>
                                        <option value="BILL_TO_COMPANY">Bill to Company</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1 text-muted">Booking Status</label>
                                    <select class="form-select form-select-sm" name="STATUS" id="unified_STATUS">
                                        <option value="CheckedIn" selected>CheckedIn (Occupied)</option>
                                        <option value="Confirmed">Confirmed</option>
                                        <option value="Pending">Pending</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mt-2 d-none" id="unified_receiving_ledger_wrap">
                                <label class="form-label small fw-bold mb-1" for="unified_RECEIVING_LEDGER_ID">Receiving account</label>
                                <select class="form-select form-select-sm" name="RECEIVING_LEDGER_ID" id="unified_RECEIVING_LEDGER_ID" required disabled></select>
                            </div>

                            <!-- Hidden Financial Storage -->
                            <input type="hidden" name="TAXABLE_AMOUNT" id="unified_TAXABLE_AMOUNT" value="0.00">
                            <input type="hidden" name="TOTAL_TAX" id="unified_TOTAL_TAX" value="0.00">
                            <input type="hidden" name="TOTAL_AMOUNT" id="unified_TOTAL_AMOUNT" value="0.00">
                            <input type="hidden" name="BALANCE_AMOUNT" id="unified_BALANCE_AMOUNT" value="0.00">
                            <input type="hidden" name="STAY_NIGHTS" id="unified_STAY_NIGHTS" value="1">
                        </div>
                    </div>

                    <!-- Sticky Bottom Action Footer (No WhatsApp) -->
                    <div class="sticky-bottom bg-white border-top p-3 mt-3 shadow-lg rounded" style="position: sticky; bottom: 0; z-index: 10;">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <small class="text-muted d-block">Payable: <strong class="text-dark fs-14" id="unified_footer_total">₹0.00</strong></small>
                                <span class="badge bg-soft-danger text-danger fs-12" id="unified_footer_due">Due: ₹0.00</span>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="offcanvas">Cancel</button>
                                <button type="button" class="btn btn-sm btn-primary px-4 fw-bold" id="unified_submit_btn">
                                    <i class="ti ti-bolt me-1"></i><span id="unified_submit_btn_text">Complete Check-In & Allot Room</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>


<?php /* Obsolete Customer Search/Add Offcanvas replaced by Single Window Console inline debounced search */ if (false): ?>
    <!-- Customer Search/Add Offcanvas -->
    <div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="customer_search_add_sidebar" style="width: 60%;">
        <div class="offcanvas-body p-0">
            <div class="page-wrapper-new">
                <div class="content">
                    <div class="page-header justify-content-between mb-4">
                        <h5 class="fw-bold">Search or Add Customer</h5>
                        <button type="button" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</button>
                    </div>

                    <ul class="nav nav-tabs nav-tabs-solid nav-justified " id="customerTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="search-tab" data-bs-toggle="tab" data-bs-target="#search-pane" type="button" role="tab">Search Existing</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="add-new-tab" data-bs-toggle="tab" data-bs-target="#add-new-pane" type="button" role="tab">Add New Customer</button>
                        </li>
                    </ul>

                    <div class="tab-content" id="customerTabContent">
                        <!-- Search Tab -->
                        <div class="tab-pane fade show active" id="search-pane" role="tabpanel">
                            <div class="card border-0 shadow-none">
                                <div class="card-body p-0">
                                    <div class="input-group ">
                                        <input type="text" class="form-control" id="customer_search_input" placeholder="Enter Name or Mobile to search...">
                                        <button class="btn btn-primary" id="customer_search_btn"><i class="ti ti-search"></i></button>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-hover" id="customer_search_results_table">
                                            <thead class="thead-light"><tr><th>Full Name</th><th>Mobile</th><th>Email</th><th class="text-center">Action</th></tr></thead>
                                            <tbody><tr><td colspan="4" class="text-center">Start searching above.</td></tr></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Add New Tab -->
                        <div class="tab-pane fade" id="add-new-pane" role="tabpanel">
                            <div class="card border-0 shadow-none">
                                <div class="card-body p-0">
                                    <form id="modal_customer_form">
                                        <div class="row">
                                            <div class="col-md-6 "><label class="form-label">Full Name <span class="text-danger">*</span></label><input type="text" class="form-control" name="FULL_NAME" id="modal_FULL_NAME"></div>
                                            <div class="col-md-6 "><label class="form-label">Mobile Number <span class="text-danger">*</span></label><input type="text" class="form-control" name="MOBILE_NUMBER" id="modal_MOBILE_NUMBER"></div>
                                            <div class="col-md-6 "><label class="form-label">Email</label><input type="email" class="form-control" name="EMAIL" id="modal_EMAIL"></div>
                                            <div class="col-md-6 "><label class="form-label">Gender</label><select class="form-control" name="GENDER"><option value="Male">Male</option><option value="Female">Female</option><option value="Other">Other</option></select></div>
                                        </div>
                                        <?php if ($hotel_permissions["customers"]["create"]): ?>
                                            <div class="text-end mt-3">
                                                <button type="submit" class="btn btn-primary w-100 py-2" id="modal_submit_customer_btn">Save & Select Customer</button>
                                            </div>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="advance_details" style="max-width: 950px!important; width: 100%!important">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <div>
                        <h4 id="sidebar_title" class="mb-1">Advance Booking Details</h4>
                        <p class="text-muted mb-0 small">Reservation summary, stay dates, and payment position.</p>
                    </div>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <div class="row g-3">
                    <div class="col-12">
                        <div class="border rounded p-3 bg-light">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div>
                                    <label class="text-muted small d-block mb-1">Booking Code</label>
                                    <h4 class="fw-bold mb-0" id="booking_code">-</h4>
                                </div>
                                <span class="badge bg-primary px-3 py-2" id="status">-</span>
                            </div>
                            <div class="mt-3">
                                <label class="text-muted small d-block mb-1">Guest</label>
                                <h5 class="fw-semibold mb-0" id="custommer_name">-</h5>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <label class="text-muted small d-block mb-1">Check-In</label>
                            <div class="d-flex align-items-center gap-2">
                                <i class="ti ti-calendar-plus text-success fs-24"></i>
                                <h5 class="fw-bold mb-0" id="checkin_date">-</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <label class="text-muted small d-block mb-1">Check-Out</label>
                            <div class="d-flex align-items-center gap-2">
                                <i class="ti ti-calendar-minus text-danger fs-24"></i>
                                <h5 class="fw-bold mb-0" id="checkout_date">-</h5>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="border rounded p-3 h-100">
                            <h6 class="fw-bold border-bottom pb-2 "><i class="ti ti-info-circle me-1"></i> Booking Info</h6>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="text-muted small d-block">Source</label>
                                    <span class="fw-semibold" id="booking_source">-</span>
                                </div>
                                <div class="col-6">
                                    <label class="text-muted small d-block">Type</label>
                                    <span class="fw-semibold" id="booking_type">-</span>
                                </div>
                                <div class="col-6">
                                    <label class="text-muted small d-block">Rooms</label>
                                    <span class="fw-semibold" id="total_rooms">-</span>
                                </div>
                                <div class="col-6">
                                    <label class="text-muted small d-block">Extra Beds</label>
                                    <span class="fw-semibold" id="extra_bed">-</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="border rounded p-3 h-100">
                            <h6 class="fw-bold border-bottom pb-2 "><i class="ti ti-cash me-1"></i> Payment Summary</h6>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Total Amount</span>
                                <strong class="text-success" id="total_amount">0.00</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Advance Paid</span>
                                <strong id="advance_paid">0.00</strong>
                            </div>
                            <div class="d-flex justify-content-between border-top pt-2">
                                <span class="text-muted">Balance Amount</span>
                                <strong class="text-danger" id="balance_amount">0.00</strong>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="border rounded p-3">
                            <h6 class="fw-bold border-bottom pb-2 "><i class="ti ti-receipt me-1"></i> Amount Breakup</h6>
                            <div class="row g-3">
                                <div class="col-md-3 col-6">
                                    <label class="text-muted small d-block">Base Amount</label>
                                    <span class="fw-semibold" id="base_amount">0.00</span>
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="text-muted small d-block">Discount</label>
                                    <span class="fw-semibold" id="discount_value">0.00</span>
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="text-muted small d-block">Taxable</label>
                                    <span class="fw-semibold" id="taxable_amount">0.00</span>
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="text-muted small d-block">Total Tax</label>
                                    <span class="fw-semibold" id="total_tax">0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="remove_reserv_sidebar" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="sidebar_title_remove">Cancel Reservation</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <form id="cancel_reserv__form">
                    <input type="hidden" name="ID" id="remove_ID" value="0" />
                    <input type="hidden" name="CUSTOMER_ID" id="remove_CUSTOMER_ID"/>
                    <input type="hidden" name="BOOKING_ID" id="remove_BOOKING_ID"/>
                    <input type="hidden" name="UPDATED_AT" id="remove_UPDATED_AT" value="<?= date('H:i:s') ?>">

                    <div class="row">
                        <!-- Booking & Customer -->
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Booking ID <span class="text-danger">*</span></label><input class="form-control" type="text" id="cancelbooking_id" readonly/></div>
                        </div>
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Check-in Date <span class="text-danger">*</span></label><input type="date" class="form-control" id="remove_CHECK_IN_DATE" readonly></div>
                        </div>
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Check-out Date <span class="text-danger">*</span></label><input type="date" class="form-control" id="remove_CHECK_OUT_DATE" readonly></div>
                        </div>
                    </div>

                    <hr>
                    <div class="row">
                        <div class="col-md-6 "><div class="input-blocks"><label>Booking Status</label><select class="form-control" name="STATUS" id="remove_STATUS"><option>Reserved</option><option>Booked</option><option>CheckedIn</option><option>Occupied</option><option>CheckedOut</option><option>Cancelled</option></select></div></div>
                        <div class="col-md-6 "><div class="input-blocks"><label>Cancel Reason</label><textarea class="form-control" id="remove_CANCEL_REASON" name="CANCEL_REASON" rows="2"></textarea></div></div>
                    </div>

                    <div class="col-12 text-end mt-4">
                        <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                        <button type="button" class="btn btn-submit" id="remove_reserv_submit_btn">Delete Reservation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php /* Obsolete Add/Edit Booking Sidebar replaced by Single Window Console */ if (false): ?>
    <!-- Add/Edit Booking Sidebar -->
    <div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="booking_details_sidebar_main" style="width: 60%;">
        <div class="offcanvas-body p-0">
            <div class="page-wrapper-new">
                <div class="content">
                    <div class="page-header justify-content-between mb-4">
                        <h4 id="booking_sidebar_title">New Room Booking</h4>
                        <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                    </div>
                    <form id="booking_form_main">
                        <input type="hidden" name="CUSTOMER_NAME" id="DIRECT_CUSTOMER_NAME">

                        <div class="row">
                            <!-- Customer Info -->
                            <div class="col-md-4 ">
                                <div class="input-blocks">
                                    <label>Mobile Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="MOBILE_NUMBER" id="booking_MOBILE_NUMBER">
                                </div>
                            </div>
                            <div class="col-md-4 ">
                                <div class="input-blocks">
                                    <label>Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="FULL_NAME" id="booking_FULL_NAME">
                                </div>
                            </div>
                            <div class="col-md-4 ">
                                <div class="input-blocks">
                                    <label>Gender</label>
                                    <select class="form-control" name="GENDER" id="booking_GENDER">
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Visit Details -->
                            <div class="col-md-4 ">
                                <div class="input-blocks"><label>Coming from</label><input type="text" class="form-control" name="VISIT_FROM" id="booking_COMING_FROM"></div>
                            </div>
                            <div class="col-md-4 ">
                                <div class="input-blocks"><label>Going To</label><input type="text" class="form-control" name="VISIT_TO" id="booking_GOING_TO"></div>
                            </div>
                            <div class="col-md-4 ">
                                <div class="input-blocks"><label>Purpose of Visit</label><input type="text" class="form-control" name="VISIT_FOR" id="booking_PURPOSE_OF_VISIT"></div>
                            </div>

                            <!-- ID Proof -->
                            <div class="col-md-6 ">
                                <div class="input-blocks"><label>ID Type</label>
                                    <select class="form-control" name="ID_TYPE" id="booking_ID_TYPE">
                                        <option value="" disabled selected>Select ID Proof</option>
                                        <option value="aadhar">Aadhar Card</option>
                                        <option value="pan">Pan card</option>
                                        <option value="driving">Driving License</option>
                                        <option value="voter">Voter Card</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6 ">
                                <div class="input-blocks"><label>ID Number</label><input type="text" class="form-control" name="ID_NUMBER" id="booking_ID_NUMBER"></div>
                            </div>

                            <!-- Dates -->
                            <div class="col-md-6 ">
                                <div class="input-blocks"><label>Check-in Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="CHECK_IN_DATE" id="booking_CHECK_IN_DATE"></div>
                            </div>
                            <div class="col-md-6 ">
                                <div class="input-blocks"><label>Check-out Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="CHECK_OUT_DATE" id="booking_CHECK_OUT_DATE"></div>
                            </div>

                            <!-- Guests & Plan -->
                            <div class="col-md-3 ">
                                <div class="input-blocks"><label>Adults (PAX)</label><input type="number" class="form-control" name="PAX" id="PAX" value="1"></div>
                            </div>
                            <div class="col-md-3 ">
                                <div class="input-blocks"><label>Children</label><input type="number" class="form-control" name="CHILDREN" id="CHILDREN" value="0"></div>
                            </div>
                            <div class="col-md-3 ">
                                <div class="input-blocks"><label>Extra Beds</label><input type="number" class="form-control" name="EXTRA_BEDS" id="EXTRA_BEDS" value="0"></div>
                            </div>
                            <div class="col-md-3 ">
                                <div class="input-blocks"><label>Rate Plan</label>
                                    <select class="form-control rate-plan-select" name="RATE_PLAN_ID" id="RATE_PLAN_ID">
                                        <option value="0">Select Plan (Default EP)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <hr>
                        <h5 class="">Pricing & Charges</h5>
                        <div class="row">
                            <!-- Rates -->
                            <div class="col-md-6 "><div class="input-blocks"><label>Base Rate (per night)</label><input type="number" step="0.01" class="form-control" name="BASE_RATE" id="BASE_RATE" value="0"></div></div>
                            <div class="col-md-6 "><div class="input-blocks"><label>Extra Bed Charge</label><input type="number" step="0.01" class="form-control" name="EXTRA_BED_CHARGE" id="EXTRA_BED_CHARGE" value="0"></div></div>

                            <!-- Discount -->
                            <div class="col-md-6 "><div class="input-blocks"><label>Discount Type</label><select class="form-control" name="DISCOUNT_TYPE" id="DISCOUNT_TYPE"><option value="Flat">Flat</option><option value="Percentage">Percentage</option></select></div></div>
                            <div class="col-md-6 "><div class="input-blocks"><label>Discount Value</label><input type="number" step="0.01" class="form-control" name="DISCOUNT_VALUE" id="DISCOUNT_VALUE" value="0"></div></div>
                            <div class="col-md-6 "><div class="input-blocks"><label>Payment Mode</label><select class="form-control" name="PAYMENT_MODE" id="booking_PAYMENT_MODE"><option value="CASH">Cash</option><option value="UPI">UPI</option><option value="CARD">Card</option><option value="BANK">Bank</option></select></div></div>
                            <div class="col-md-6 "><div class="input-blocks"><label>Paid Amount</label><input type="number" step="0.01" class="form-control" name="ADVANCE_PAID" id="booking_ADVANCE_PAID" value="0"></div></div>

                            <!-- Calculated Totals -->
                            <div class="col-12 mt-3"> 
                                <div class="row p-3 bg-light rounded mx-0">
                                    <div class="col-md-4"><p class="mb-1">Nights: <strong id="display_nights">0</strong></p></div>
                                    <div class="col-md-4"><p class="mb-1">Sub-Total: <strong id="display_subtotal">0.00</strong></p></div>
                                    <div class="col-md-4"><p class="mb-1">Discount: <strong id="display_discount">0.00</strong></p></div>
                                    <div class="col-md-4"><p class="mb-1">Taxable: <strong id="display_taxable">0.00</strong></p></div>
                                    <div class="col-md-4"><p class="mb-1"><span id="tax_label">Tax (0%)</span>: <strong id="display_tax">0.00</strong></p></div>
                                    <div class="col-md-4"><h5 class="mb-0">Payable: <strong id="display_total">0.00</strong></h5></div>
                                    <div class="col-md-4"><p class="mb-1">Paid: <strong class="text-success" id="display_paid">0.00</strong></p></div>
                                    <div class="col-md-4"><p class="mb-1">Due Amount: <strong class="text-danger" id="display_due">0.00</strong></p></div>
                                </div>
                            </div>

                            <!-- Hidden fields for calculated values -->
                            <input type="hidden" name="ID" id="booking_ID" value="0" />
                            <input type="hidden" name="ROOM_NUMBER" id="ROOM_NUMBER"/>
                            <input type="hidden" name="ROOM_TYPE" id="ROOM_TYPE" value="0" />
                            <input type="hidden" name="BED_TYPE" id="BED_TYPE" value="0" />
                            <input type="hidden" name="CUSTOMER_ID" id="booking_CUSTOMER_ID" value="0"/>
                            <input type="hidden" name="BOOKING_ID" id="BOOKING_ID" value="0"/>
                            <input type="hidden" name="ROOM_ID" id="ROOM_ID" />
                            <input type="hidden" name="CHECK_IN_TIME" id="CHECK_IN_TIME" value="<?= date('H:i:s') ?>">
                            <input type="hidden" name="STAY_NIGHTS" id="booking_STAY_NIGHTS">
                            <input type="hidden" name="TAXABLE_AMOUNT" id="booking_TAXABLE_AMOUNT">
                            <input type="hidden" name="TOTAL_TAX" id="booking_TOTAL_TAX">
                            <input type="hidden" name="TOTAL_AMOUNT" id="booking_TOTAL_AMOUNT">
                            <input type="hidden" name="BALANCE_AMOUNT" id="booking_BALANCE_AMOUNT">
                        </div>

                        <hr>
                        <div class="row">
                            <div class="col-md-6 "><div class="input-blocks"><label>Booking Status</label><select class="form-control" name="STATUS" id="booking_STATUS"><option>Reserved</option><option>Booked</option><option>CheckedIn</option></select></div></div>
                            <div class="col-md-6 "><div class="input-blocks"><label>Notes</label><textarea class="form-control" name="NOTES" id="booking_NOTES" rows="2"></textarea></div></div>
                        </div>

                        <div class="col-12 text-end mt-4">
                            <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                            <button type="button" class="btn btn-submit" id="booking_submit_btn">Save Booking</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>


<!--/ Add/Edit Booking Sidebar -->
<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="status_sidebar" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="status_sidebar_title">Change Status</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <form id="status_form_main">
                    <div class="row">
                        <div class="col-md-12 ">
                            <div class="input-blocks">
                                <label>Booking Status</label>
                                <select class="form-control" name="STATUS" id="status_SELECT">
                                    <option value="" disabled selected>Select Status</option>
                                    <optgroup label="Available">
                                        <option>Available</option>
                                    </optgroup>
                                    <optgroup label="Needs Attention">
                                        <option>Dirty</option>
                                    </optgroup>
                                    <optgroup label="Occupied / Reserved">
                                        <option>Booked</option>
                                        <option>Reserved</option>
                                        <option>CheckedIn</option>
                                        <option>Occupied</option>
                                        <option>CheckedOut</option>
                                    </optgroup>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-12 ">
                            <div class="input-blocks">
                                <label>Notes</label>
                                <textarea class="form-control" name="NOTES" id="status_NOTES" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="ID" id="status_ID">
                    <input type="hidden" name="LAST_CLEANED_AT" id="LAST_CLEANED_AT">
                    <input type="hidden" name="ROOM_NUMBER" id="ROOM_NUMBER">
                    <input type="hidden" name="LAST_MAINTENANCE_AT" id="LAST_MAINTENANCE_AT">

                    <div class="col-12 text-end mt-4">
                        <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                        <button type="button" class="btn btn-submit" id="status_btn">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php /* Obsolete Quick Book Sidebar replaced by Single Window Console */ if (false): ?>
    <!-- Quick Book Sidebar -->
    <div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="quick_book_sidebar" style="width: 60%;">
        <div class="offcanvas-body p-0">
            <div class="page-wrapper-new">
                <div class="content">
                    <div class="page-header justify-content-between mb-4">
                        <h4 id="quick_book_sidebar_title">Quick Book (Walk-In)</h4>
                        <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                    </div>
                    <form id="quick_book_form">
                        <input type="hidden" name="CUSTOMER_ID" id="quick_book_CUSTOMER_ID" value="0"/>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="input-blocks">
                                    <label>Mobile Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="MOBILE_NUMBER" id="quick_book_MOBILE_NUMBER">
                                </div>
                            </div>
                            <div class="col-md-6"><div class="input-blocks"><label>Full Name <span class="text-danger">*</span></label><input type="text" class="form-control" name="FULL_NAME" id="quick_book_FULL_NAME"></div></div>

                            <div class="col-md-6">
                                <div class="input-blocks">
                                    <label>Gender:</label>
                                    <select class="form-control" name="GENDER" id="quick_book_GENDER">
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6"><div class="input-blocks"><label>Coming From</label><input type="text" class="form-control" name="VISIT_FROM" id="quick_book_COMING_FROM"></div></div>
                            <div class="col-md-6"><div class="input-blocks"><label>Going To</label><input type="text" class="form-control" name="VISIT_TO" id="quick_book_GOING_TO"></div></div>
                            <div class="col-md-6"><div class="input-blocks"><label>Purpose of Visit</label><input type="text" class="form-control" name="VISIT_FOR" id="quick_book_PURPOSE_OF_VISIT"></div></div>

                            <div class="col-md-6"><div class="input-blocks"><label>Check-in Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="CHECK_IN_DATE" id="quick_book_CHECK_IN_DATE"></div></div>
                            <div class="col-md-6"><div class="input-blocks"><label>Check-out Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="CHECK_OUT_DATE" id="quick_book_CHECK_OUT_DATE"></div></div>

                            <div class="col-md-6"><div class="input-blocks"><label>Room <span class="text-danger">*</span></label>
                                    <select class="form-control" name="ROOM_ID" id="quick_book_ROOM_ID">
                                        <option value="">-- Select Available Room --</option>
                                    </select>
                                </div></div>
                            <div class="col-md-6"><div class="input-blocks"><label>Guests (PAX)</label><input type="number" class="form-control" name="PAX" id="quick_book_PAX" value="1"></div></div>
                            <div class="col-md-6"><div class="input-blocks"><label>Base Rate / Night</label><input type="number" step="0.01" class="form-control bg-light" name="BASE_RATE" id="quick_book_BASE_RATE" value="0" readonly></div></div>
                            <div class="col-md-6"><div class="input-blocks"><label>Payment Mode</label><select class="form-control" name="PAYMENT_MODE" id="quick_book_PAYMENT_MODE"><option value="CASH">Cash</option><option value="UPI">UPI</option><option value="CARD">Card</option><option value="BANK">Bank</option></select></div></div>
                            <div class="col-md-6"><div class="input-blocks"><label>Paid Amount</label><input type="number" step="0.01" class="form-control" name="ADVANCE_PAID" id="quick_book_ADVANCE_PAID" value="0"></div></div>

                            <div class="col-12 mt-3">
                                <div class="row p-3 bg-light rounded mx-0">
                                    <div class="col-md-3"><p class="mb-1">Nights: <strong id="quick_book_display_nights">0</strong></p></div>
                                    <div class="col-md-3"><p class="mb-1">Payable: <strong id="quick_book_display_total">₹0.00</strong></p></div>
                                    <div class="col-md-3"><p class="mb-1">Paid: <strong class="text-success" id="quick_book_display_paid">₹0.00</strong></p></div>
                                    <div class="col-md-3"><p class="mb-1">Due Amount: <strong class="text-danger" id="quick_book_display_due">₹0.00</strong></p></div>
                                </div>
                            </div>

                            <!-- Hidden fields -->
                            <input type="hidden" name="CUSTOMER_ID" id="quick_book_CUSTOMER_ID" value="0">
                            <input type="hidden" name="ROOM_NUMBER" id="quick_book_ROOM_NUMBER">
                            <input type="hidden" name="ROOM_TYPE" id="quick_book_ROOM_TYPE">
                            <input type="hidden" name="BED_TYPE" id="quick_book_BED_TYPE">
                            <input type="hidden" name="EXTRA_BED_CHARGE" id="quick_book_EXTRA_BED_CHARGE" value="0">
                            <input type="hidden" name="STAY_NIGHTS" id="quick_book_STAY_NIGHTS" value="0">
                            <input type="hidden" name="TAXABLE_AMOUNT" id="quick_book_TAXABLE_AMOUNT" value="0">
                            <input type="hidden" name="TOTAL_TAX" id="quick_book_TOTAL_TAX" value="0">
                            <input type="hidden" name="TOTAL_AMOUNT" id="quick_book_TOTAL_AMOUNT" value="0">
                            <input type="hidden" name="BALANCE_AMOUNT" id="quick_book_BALANCE_AMOUNT" value="0">
                            <input type="hidden" name="STATUS" value="Confirmed">
                            <input type="hidden" name="BOOKING_SOURCE" value="WalkIn">
                        </div>
                        <div class="col-12 text-end mt-4">
                            <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                            <button type="button" class="btn btn-submit" id="quick_book_submit_btn">Confirm & Check-In</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php /* Legacy duplicate Booking Details panel kept out of DOM. Active panel is below. */ if (false): ?>
    <!-- view details sidebar(booked) -->

    <div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="booked_details" style="width: 60%;">
        <div class="offcanvas-body p-0">
            <div class="page-wrapper-new">
                <div class="content">
                    <div class="page-header justify-content-between mb-4">
                        <h4 id="sidebar_title">Booking Details</h4>
                        <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <!-- Header Status Card -->
                            <div class="card border-0 bg-soft-info mb-4">
                                <div class="card-body p-3">
                                    <div class="row align-items-center">
                                        <div class="col-auto"><div class="avatar avatar-lg bg-info rounded text-white"><i class="ti ti-receipt-2 fs-24"></i></div></div>
                                        <div class="col">
                                            <h4 class="fw-bold mb-0" id="b_code_display">Booking Details</h4>
                                            <p class="text-muted mb-0">Current Reservation Status: <span class="badge bg-primary" id="b_main_status">Active</span></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-4">
                                <!-- Guest Details -->
                                <div class="col-md-6">
                                    <h5 class="fw-bold  border-bottom pb-2 text-primary"><i class="ti ti-user-circle me-1"></i> Guest Details</h5>
                                    <div class="">
                                        <label class="text-muted small d-block">Full Name</label>
                                        <span class="fw-bold" id="b_guest_name">-</span>
                                    </div>
                                    <div class="">
                                        <label class="text-muted small d-block">Contact Number</label>
                                        <span class="fw-bold" id="b_guest_phone">-</span>
                                    </div>
                                    <div class="">
                                        <label class="text-muted small d-block">Identity Proof</label>
                                        <span class="fw-bold" id="b_guest_id_info">-</span>
                                    </div>
                                </div>


                                <!-- Stay Summary -->
                                <div class="col-md-6">
                                    <h5 class="fw-bold  border-bottom pb-2 text-primary"><i class="ti ti-calendar-event me-1"></i> Stay Summary</h5>
                                    <div class="row">
                                        <div class="col-6 ">
                                            <label class="text-muted small d-block">Check-In</label>
                                            <span class="fw-bold" id="b_checkin_date">-</span>
                                        </div>
                                        <div class="col-6 ">
                                            <label class="text-muted small d-block">Check-Out</label>
                                            <span class="fw-bold" id="b_checkout_date">-</span>
                                        </div>
                                    </div>
                                    <div class="">
                                        <label class="text-muted small d-block">Room & Occupancy</label>
                                        <span class="fw-bold" id="b_room_occ_info">-</span>
                                    </div>
                                    <div class="">
                                        <label class="text-muted small d-block">Total Duration</label>
                                        <span class="badge bg-soft-primary text-primary" id="b_stay_duration">0 Nights</span>
                                    </div>
                                </div>

                                <!-- Additional Guest / Companions Section -->
                                <div class="col-12 mt-2">
                                    <div class="d-flex align-items-center justify-content-between border-bottom pb-2 ">
                                        <h6 class="fw-bold mb-0 text-primary"><i class="ti ti-users me-1"></i> Additional Guests / Companions</h6>
                                        <button class="btn btn-sm btn-outline-primary" onclick="openAddCompanionModal()">
                                            <i class="ti ti-plus me-1"></i>Add Guest
                                        </button>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover table-center mb-0">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Age/Gender</th>
                                                    <th>ID Proof</th>
                                                    <th class="text-end">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody id="b_companions_list">
                                                <tr><td colspan="4" class="text-center text-muted">No additional guests added.</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>


                                <!-- Financial Summary -->
                                <div class="col-12">
                                    <div class="card border-1 bg-light">
                                        <div class="card-body">
                                            <h5 class="fw-bold mb-4 text-primary"><i class="ti ti-wallet me-1"></i> Billing & Financial Summary</h5>
                                            <div class="row g-3">
                                                <div class="col-md-3">
                                                    <label class="text-muted small d-block">Base Room Rent</label>
                                                    <span class="fw-bold" id="b_base_amount">₹0.00</span>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="text-muted small d-block">Extra Bed Charges</label>
                                                    <span class="fw-bold" id="b_extra_charge">₹0.00</span>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="text-muted small d-block">Discounts Applied</label>
                                                    <span class="fw-bold text-danger" id="b_discount_val">-₹0.00</span>
                                                </div>
                                                <div class="col-md-3 text-end">
                                                    <label class="text-muted small d-block">Taxable Amount</label>
                                                    <span class="fw-bold" id="b_taxable_val">₹0.00</span>
                                                </div>

                                                <div class="col-12 border-top pt-3 mt-3">
                                                    <div class="row align-items-center">
                                                        <div class="col-md-3">
                                                            <label class="text-muted small d-block">Taxes (GST)</label>
                                                            <span class="fw-bold" id="b_tax_val">₹0.00</span>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="text-muted small d-block">Advance Paid</label>
                                                            <span class="fw-bold text-success" id="b_advance_val">₹0.00</span>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="text-muted small d-block">Balance Due</label>
                                                            <span class="fw-bold text-danger" id="b_balance_val">â‚¹0.00</span>
                                                        </div>
                                                        <div class="col-md-3 text-end">
                                                            <label class="text-muted small d-block text-primary fw-bold">TOTAL PAYABLE AMOUNT</label>
                                                            <h3 class="fw-bold text-primary mb-0" id="b_grand_total">₹0.00</h3>
                                                            <p class="text-muted small" id="b_payment_status">Status: UNPAID</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Notes -->
                                <div class="col-12">
                                    <h5 class="fw-bold mb-2 text-primary"><i class="ti ti-notes me-1"></i> Special Instructions / Notes</h5>
                                    <div class="p-3 bg-soft-warning rounded border border-warning-subtle">
                                        <p class="mb-0 italic text-dark" id="b_notes_display">No special instructions provided.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <hr>
                <div class="row">
                    <h4>Food Details</h4>
                    <div class="col-md-12">
                        <div class="input-blocks"><label>ID Type</label><select class="form-control" name="ID_TYPE" id="ID_TYPE">
                                <option value="" disabled selected>Select meals</option>
                                <option value="Breakfast">Breakfast</option>
                                <option value="Lunch">Lunch</option>
                                <option value="Dinner">Dinner</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>



    <div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="Room_details" style="width: 60%;">
        <div class="offcanvas-body p-0">
            <div class="page-wrapper-new">
                <div class="content">
                    <div class="page-header justify-content-between mb-4">
                        <h4 id="sidebar_title">Room Details</h4>
                        <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div class="card border-0 bg-soft-primary mb-4">
                                <div class="card-body p-3">
                                    <div class="row align-items-center">
                                        <div class="col-auto"><div class="avatar avatar-lg bg-primary rounded text-white"><i class="ti ti-door-enter fs-24"></i></div></div>
                                        <div class="col">
                                            <h4 class="fw-bold mb-0" id="room_title_display">Room Details</h4>
                                            <p class="text-muted mb-0" id="room_status_display"></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-4">
                                <!-- Room Basics -->
                                <div class="col-md-6">
                                    <h5 class="fw-bold  border-bottom pb-2 text-primary"><i class="ti ti-info-circle me-1"></i> Room Basics</h5>
                                    <div class="">
                                        <label class="text-muted small d-block">Room Number / Name</label>
                                        <span class="fw-bold" id="room_number_display">-</span>
                                    </div>
                                    <div class="">
                                        <label class="text-muted small d-block">Type & Category</label>
                                        <span class="fw-bold" id="room_type_cat_display">-</span>
                                    </div>
                                    <div class="">
                                        <label class="text-muted small d-block">Floor</label>
                                        <span class="fw-bold" id="room_floor_display">-</span>
                                    </div>
                                    <div class="">
                                        <label class="text-muted small d-block">Occupancy</label>
                                        <span class="fw-bold" id="room_occ_display">-</span>
                                    </div>
                                    <div class="">
                                        <label class="text-muted small d-block">Base Rate (Per Night)</label>
                                        <span class="fw-bold text-success" id="room_rate_display">₹0.00</span>
                                    </div>
                                </div>

                                <!-- Facilities & Rules -->
                                <div class="col-md-6">
                                    <h5 class="fw-bold  border-bottom pb-2 text-primary"><i class="ti ti-settings me-1"></i> Facilities & Rules</h5>
                                    <div class="">
                                        <label class="text-muted small d-block mb-1">Status Amenities</label>
                                        <div id="room_amenity_badges" class="d-flex flex-wrap gap-2"></div>
                                    </div>
                                    <div class="">
                                        <label class="text-muted small d-block">Bathroom</label>
                                        <span class="fw-bold" id="room_bathroom_display">-</span>
                                    </div>
                                    <div class="">
                                        <label class="text-muted small d-block">Extra Bed Policy</label>
                                        <span class="fw-bold" id="room_extrabed_display">-</span>
                                    </div>
                                    <div class="">
                                        <label class="text-muted small d-block">Accessibility</label>
                                        <span class="fw-bold" id="room_access_display">-</span>
                                    </div>
                                </div>

                                <!-- Description -->
                                <div class="col-12">
                                    <h5 class="fw-bold  border-bottom pb-2 text-primary"><i class="ti ti-notes me-1"></i> Description</h5>
                                    <p class="text-muted" id="room_desc_display">No description provided for this room.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


<?php endif; ?>

<!-- Add Companion Modal -->
<div class="modal fade" id="add_companion_modal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title fw-bold">Add Additional Guest</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="companion_form">
                <div class="modal-body pt-0">
                    <input type="hidden" name="BOOKING_ID" id="comp_booking_id">
                    <input type="hidden" name="ROOM_ID" id="comp_room_id">
                    <input type="hidden" id="comp_booking_room_id" value="0">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-bold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="FULL_NAME" required placeholder="Guest's full name">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Age</label>
                            <input type="number" class="form-control" name="AGE" placeholder="Age">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Gender</label>
                            <select class="form-select" name="GENDER">
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">ID Type</label>
                            <select class="form-select" name="ID_TYPE">
                                <option value="">Select ID Type</option>
                                <option value="Aadhar">Aadhar Card</option>
                                <option value="VoterID">Voter ID</option>
                                <option value="Passport">Passport</option>
                                <option value="DrivingLicense">Driving License</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">ID Number</label>
                            <input type="text" class="form-control" name="ID_NUMBER" placeholder="ID Number">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Mobile Number (Optional)</label>
                            <input type="text" class="form-control" name="MOBILE_NUMBER" placeholder="Guest's mobile">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Permanent Address (Optional)</label>
                            <textarea class="form-control" name="ADDRESS_LINE1" rows="2" placeholder="Guest's address"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4">Save Guest</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!--/ Add Companion Modal -->

<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="allocate_sidebar" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="allocate_sidebar_title">Allocate Room</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <form id="allocate_form">
                    <input type="hidden" name="ID" id="allocate_ID" value="0" />
                    <input type="hidden" name="CUSTOMER_ID" id="allocate_CUSTOMER_ID"/>
                    <input type="hidden" name="CUSTOMER_NAME" id="allocate_CUSTOMER_NAME"/>
                    <input type="hidden" name="ROOM_NUMBER" id="allocate_ROOM_NUMBER"/>
                    <input type="hidden" name="ROOM_TYPE" id="allocate_ROOM_TYPE"/>
                    <input type="hidden" name="BED_TYPE" id="BED_TYPE_al"/>
                    <input type="hidden" name="CHECK_IN_TIME" id="CHECK_IN_TIME_al" value="<?= date('H:i:s') ?>">
                    <input type="hidden" name="BOOKING_ID" id="allocate_BOOKING_ID"/>

                    <div class="row">
                        <!-- Booking & Customer -->
                        <div class="col-md-6 ">
                            <div class="input-blocks"><label>Booking ID <span class="text-danger">*</span></label><input class="form-control" type="text" id="booking_id" readonly/></div>
                        </div>
                        <div class="col-md-3 ">
                            <div class="input-blocks"><label>Room Type</label><select class="form-control" id="allocate_room_type_filter"><option value="">All Types</option></select></div>
                        </div>
                        <div class="col-md-3 ">
                            <div class="input-blocks"><label>Category</label><select class="form-control" id="allocate_room_category_filter"><option value="">All Categories</option></select></div>
                        </div>
                        <div class="col-md-12 ">
                            <div class="input-blocks"><label>Room <span class="text-danger">*</span></label><select class="form-control" name="ROOM_ID" id="ROOM_ID_al"></select></div>
                        </div>

                        <!-- Dates -->
                        <div class="col-md-6 ">
                            <div class="input-blocks"><label>Check-in Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="CHECK_IN_DATE" id="allocate_CHECK_IN_DATE"></div>
                        </div>
                        <div class="col-md-6 ">
                            <div class="input-blocks"><label>Check-out Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="CHECK_OUT_DATE" id="allocate_CHECK_OUT_DATE"></div>
                        </div>

                        <!-- Guests -->
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Adults (PAX)</label><input type="number" class="form-control" name="PAX" id="allocate_PAX" ></div>
                        </div>
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Children</label><input type="number" class="form-control" name="CHILDREN" id="CHILDREN_al"></div>
                        </div>
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Extra Beds</label><input type="number" class="form-control" name="EXTRA_BEDS" id="allocate_EXTRA_BEDS" ></div>
                        </div>
                    </div>

                    <hr>
                    <h5 class="">Document</h5>
                    <div class="row">
                        <div class="col-md-6 ">
                            <div class="input-blocks"><label>ID Type</label>
                                <select class="form-control" id="ID_TYPE_AL" name="ID_TYPE">
                                    <option value="" disabled selected>Select ID Proof</option>
                                    <option value="aadhar">Aadhar Card</option>
                                    <option value="pan">Pan card</option>
                                    <option value="driving">Driving License</option>
                                    <option value="voter">Voter Card</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6 ">
                            <div class="input-blocks"><label>ID number</label>
                                <input type="text" class="form-control" id="ID_NUMBER_AL" name="ID_NUMBER">
                            </div>
                        </div>

                        <div class="col-md-12 ">
                            <div class="input-blocks">
                                <label>Upload ID Proof</label>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-primary btn-sm" onclick="$('#id_proof_file').click()">
                                        <i class="ti ti-upload me-2"></i> Upload File
                                    </button>
                                    <span id="file_name_display" class="text-muted small">No file selected</span>
                                    <input type="file" id="id_proof_file" name="ID_PROOF_FILE" class="d-none" accept="image/*,application/pdf" onchange="document.getElementById('file_name_display').textContent = this.files[0].name">
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h5 class="">Pricing & Charges</h5>
                    <div class="row">
                        <!-- Rates -->
                        <div class="col-md-6 "><div class="input-blocks"><label>Base Rate (per night)</label><input type="number" step="0.01" class="form-control" name="BASE_RATE" id="allocate_BASE_RATE"></div></div>
                        <div class="col-md-6 "><div class="input-blocks"><label>Extra Bed Charge</label><input type="number" step="0.01" class="form-control" name="EXTRA_BED_CHARGE" id="EXTRA_BED_CHARGE_al"></div></div>

                        <!-- Discount -->
                        <div class="col-md-6 "><div class="input-blocks"><label>Discount Type</label><select class="form-control" name="DISCOUNT_TYPE" id="DISCOUNT_TYPE_al"><option value="Flat">Flat</option><option value="Percentage">Percentage</option></select></div></div>
                        <div class="col-md-6 "><div class="input-blocks"><label>Discount Value</label><input type="number" step="0.01" class="form-control" name="DISCOUNT_VALUE" id="allocate_DISCOUNT_VALUE"></div></div>

                        <!-- Calculated Totals -->
                        <div class="col-12 mt-3">
                            <div class="row p-3 bg-light rounded mx-0">
                                <div class="col-md-4"><p class="mb-1">Nights: <strong id="display_nights_al">0</strong></p></div>
                                <div class="col-md-4"><p class="mb-1">Sub-Total: <strong id="display_subtotal_al">0.00</strong></p></div>
                                <div class="col-md-4"><p class="mb-1">Discount: <strong id="display_discount_al">0.00</strong></p></div>
                                <div class="col-md-4"><p class="mb-1">Taxable: <strong id="display_taxable_al">0.00</strong></p></div>
                                <div class="col-md-4"><p class="mb-1"><span id="tax_label_al">Tax (0%)</span>: <strong id="display_tax_al">0.00</strong></p></div>
                                <div class="col-md-4"><h5 class="mb-0">Total: <strong id="display_total_al">0.00</strong></h5></div>
                            </div>
                        </div>

                        <!-- Hidden fields for calculated values -->
                        <input type="hidden" name="STAY_NIGHTS" id="STAY_NIGHTS_al"><input type="hidden" name="TAXABLE_AMOUNT" id="TAXABLE_AMOUNT_al"><input type="hidden" name="TOTAL_TAX" id="TOTAL_TAX_al"><input type="hidden" name="TOTAL_AMOUNT" id="TOTAL_AMOUNT_al">
                    </div>

                    <hr>
                    <div class="row">
                        <div class="col-md-6"><div class="input-blocks"><label>Booking Status</label><select class="form-control" name="STATUS" id="allocate_STATUS"><option>Reserved</option><option>Booked</option><option>CheckedIn</option></select></div></div>
                        <div class="col-md-6"><div class="input-blocks"><label>Notes</label><textarea class="form-control" name="NOTES" id="allocate_NOTES" rows="2"></textarea></div></div>
                    </div>

                    <div class="col-12 d-flex justify-content-between align-items-center mt-4">

                        <!-- Action buttons -->
                        <div>
                            <button type="button"
                                    class="btn btn-cancel me-2"
                                    data-bs-dismiss="offcanvas">
                                Cancel
                            </button>

                            <button type="button"
                                    class="btn btn-submit"
                                    id="allocate_submit_btn">
                                Save Booking
                            </button>
                        </div>

                    </div>

                </form>
            </div>
        </div>
    </div>
</div>


<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="cancel_sidebar_main" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="cancel_sidebar_title">Cancel Reservation</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <form id="cancel_form_main">
                    <input type="hidden" name="ID" id="cancel_ID" value="0"/>
                    <input type="hidden" name="CUSTOMER_ID" id="cancel_CUSTOMER_ID"/>
                    <input type="hidden" name="BOOKING_ID" id="cancel_BOOKING_ID"/>
                    <input type="hidden" name="UPDATED_AT" id="cancel_UPDATED_AT" value="<?= date('H:i:s') ?>">

                    <div class="row">
                        <!-- Booking & Customer -->
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Booking ID <span class="text-danger">*</span></label><input class="form-control" type="text" id="cancel_booking_display" readonly/></div>
                        </div>
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Check-in Date <span class="text-danger">*</span></label><input type="date" class="form-control" id="cancel_CHECK_IN_DATE" readonly></div>
                        </div>
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Check-out Date <span class="text-danger">*</span></label><input type="date" class="form-control" id="cancel_CHECK_OUT_DATE" readonly></div>
                        </div>
                    </div>

                    <hr>
                    <div class="row">
                        <div class="col-md-6 "><div class="input-blocks"><label>Booking Status <span class="text-danger">*</span></label><select class="form-control" name="STATUS" id="cancel_STATUS_SELECT"><option value="Cancelled">Cancelled</option></select></div></div>
                        <div class="col-md-6 "><div class="input-blocks"><label>Cancel Reason</label><textarea class="form-control" id="cancel_REASON" name="CANCEL_REASON" rows="2"></textarea></div></div>
                    </div>

                    <div class="col-12 mt-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                            <!-- Buttons -->
                            <div class="d-flex gap-2">
                                <button type="button"
                                        class="btn btn-cancel"
                                        data-bs-dismiss="offcanvas">
                                    Cancel
                                </button>

                                <button type="button"
                                        class="btn btn-submit"
                                        id="cancel_submit_btn">
                                    Delete Reservation
                                </button>
                            </div>

                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="payment_sidebar_main" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="payment_sidebar_title">Check Payment</h4>
                    <a href="javascript:void(0);"class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <form id="payment_form_main">
                    <input type="hidden" name="ID" id="payment_ID" value="0"/>
                    <input type="hidden" name="CUSTOMER_ID" id="payment_CUSTOMER_ID"/>
                    <input type="hidden" name="BOOKING_ID" id="payment_BOOKING_ID"/>
                    <input type="hidden" name="UPDATED_AT" id="payment_UPDATED_AT" value="<?= date('Y-m-d H:i:s') ?>">

                    <div class="row">
                        <!-- Booking & Customer -->
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Booking ID</label><input class="form-control" type="text" id="payment_booking_id" readonly/></div>
                        </div>
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Check-in Date</label><input type="date" class="form-control" id="CHECK_IN_DATE_payment" readonly></div>
                        </div>
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Check-out Date</label><input type="date" class="form-control" id="CHECK_OUT_DATE_payment" readonly></div>
                        </div>
                    </div>

                    <hr>
                    <h5 class="">Room Pricing & Charges</h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label text-muted small mb-1">Base Rate (per night)</label>
                            <input type="text" class="form-control bg-light" id="BASE_RATE_payment" readonly value="₹0.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small mb-1">Extra Bed Charge</label>
                            <input type="text" class="form-control bg-light" id="EXTRA_BED_CHARGE_payment" readonly value="₹0.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small mb-1">Nights</label>
                            <input type="text" class="form-control bg-light" id="display_nights_payment" readonly value="0">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label text-muted small mb-1">Sub-Total</label>
                            <input type="text" class="form-control bg-light" id="display_subtotal_payment" readonly value="₹0.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small mb-1">Discount</label>
                            <input type="text" class="form-control bg-light" id="display_discount_payment" readonly value="₹0.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small mb-1">Taxable Amount</label>
                            <input type="text" class="form-control bg-light" id="display_taxable_payment" readonly value="₹0.00">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label text-muted small mb-1" id="tax_label_payment">Tax (0%)</label>
                            <input type="text" class="form-control bg-light" id="display_tax_payment" readonly value="₹0.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small mb-1">Total</label>
                            <input type="text" class="form-control bg-primary text-white fw-bold" id="display_total_payment" readonly value="₹0.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small mb-1">Booking Status</label>
                            <input type="text" class="form-control bg-light" id="payment_STATUS" readonly value="-">
                        </div>
                    </div>

                    <hr>
                    <h5 class="">Room Payment</h5>
                    <div class="row">
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Advance Payment</label><input type="text" class="form-control" name="ADVANCE_PAYMENT" id="ADVANCE_PAYMENT"></div>
                        </div>
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Payment Status</label><select class="form-control" name="PAYMENT_STATUS" id="payment_STATUS_final"><option value="" disabled selected>Select Payment Status</option><option>Unpaid</option><option>Partial</option><option>Paid</option></select></div>
                        </div>
                        <div class="col-md-4 ">
                            <div class="input-blocks"><label>Booking Status</label><select class="form-control" name="STATUS" id="payment_booking_STATUS"><option value="" disabled>Status</option><option value="CheckedIn">CheckedIn</option><option value="CheckedOut">CheckedOut</option><option value="Cancelled">Cancelled</option></select></div>
                        </div>
                    </div>

                    <hr>
                    <h5 class="">Food Payment</h5>
                    <div class="row">
                        <div class="col-md-6 ">
                            <div class="input-blocks"><label>Advance Payment</label><input type="text" class="form-control" id="ADVANCE_PAYMENT_FOOD"></div>
                        </div>
                        <div class="col-md-6 ">
                            <div class="input-blocks"><label>Payment Status</label><select class="form-control" id="payment_STATUS_food"><option value="" disabled selected>Select Payment Status</option><option>Unpaid</option><option>Partial</option><option>Paid</option></select></div>
                        </div>
                    </div>

                    <div class="col-12 text-end mt-4">
                        <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                        <button type="button" class="btn btn-submit" id="payment_submit_btn_main" onclick="submit_payment()">Update Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="extend_sidebar" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="extend_sidebar_title">Extend Staycation</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <form id="extend_form">

                    <input type="hidden" id="extend_BOOKING_ID" name="BOOKING_ID">
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Customer Name</label>
                            <input type="text" class="form-control" id="EXT_CUSTOMER" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mobile Number</label>
                            <input type="text" class="form-control" id="EXT_MOBILE_NUMBER" disabled>

                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Room Name</label>
                            <input type="text" class="form-control" id="EXT_ROOM" disabled>

                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Room Number</label>
                            <input type="text" class="form-control" id="EXT_ROOM_NUMBER" disabled>

                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Check-in Date</label>
                            <input type="date" class="form-control" id="EXT_CHECK_IN" disabled>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Check-out Date</label>
                            <input type="date" class="form-control" id="extend_CHECK_OUT" name="CHECK_OUT_DATE">
                        </div>
                    </div>
                    <hr>

                    <div class="mb-2 d-flex justify-content-between">
                        <span>Additional Nights</span>
                        <strong id="EXT_NIGHTS">0</strong>
                    </div>
                    <div class="mb-2 d-flex justify-content-between">
                        <span>Base Price</span>
                        <strong id="EXT_BASE_PRICE">0</strong>
                    </div>
                    <div class="mb-2 d-flex justify-content-between">
                        <span>Extra Bed</span>
                        <strong id="EXT_BED_COUNT">0</strong>
                    </div>
                    <div class="mb-2 d-flex justify-content-between">
                        <span>Extra Bed Charge</span>
                        <strong id="EXT_BED_CHARGE">0</strong>
                    </div>
                    <div class="mb-2 d-flex justify-content-between">
                        <span>Discount Value</span>
                        <strong id="EXT_DISCOUNT_VALUE">0</strong>
                    </div>
                    <div class="mb-2 d-flex justify-content-between">
                        <span>Taxable Amount</span>
                        <strong id="EXT_TAXABLE_AMOUNT">0</strong>
                    </div>
                    <div class="mb-2 d-flex justify-content-between">
                        <span>Total Tax</span>
                        <strong id="EXT_TOTAL_TAX">0</strong>
                    </div>  
                    <div class="mb-2 d-flex justify-content-between">
                        <span>Advance Paid</span>
                        <strong id="EXT_ADVANCE">0</strong>
                    </div>
                    <div class="mb-2 d-flex justify-content-between">
                        <span>New Balance Amount</span>
                        <strong class="text-danger" id="EXT_BALANCE">0</strong>
                    </div>
                    <div class=" d-flex justify-content-between">
                        <span>Extension Amount</span>
                        <strong class="text-success" id="EXT_TOTAL">0</strong>
                    </div>
                    <div class="col-12 mt-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                                <button type="submit" class="btn btn-submit" id="extend_submit_btn"> Confirm Extension</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<!--room booking -->
<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="roomBookingsidebar" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content" style="padding: 0px; border-radius: 0px;">
                <div class="page-header" style="padding: 24px <?= false ? '24px  24px' : '0px' ?> <?= false ? '24px' : '24px' ?>; margin-bottom: 0px;">
                    <div class="add-item d-flex">
                        <div class="page-title">
                            <h4 class="fw-bold">Room Bookings</h4>
                            <h6>Manage Customer Room Bookings</h6>
                        </div>
                    </div>
                    <ul class="table-top-head">
                        <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" onclick="bookingDataTable.ajax.reload()"><i class="ti ti-refresh"></i></a></li>
                    </ul>


                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas">
                        <i data-feather="arrow-left" class="me-2"></i>Back
                    </a>
                </div>
            </div>

            <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table datatable12">
                            <thead class="thead-light">
                                <tr>
                                    <th>Booking / Room</th>
                                    <th>Customer</th>
                                    <th>Check-in</th>
                                    <th>Check-out</th>
                                    <th>Nights</th>
                                    <th>Total Amount</th>
                                    <th>Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>



<!-- Booking Details Side Panel -->
<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="booked_details" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="sidebar_title">Booking Details</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <div class="row">
                    <div class="col-12">
                        <!-- Header Status Card -->
                        <div class="card border-0 bg-soft-info mb-4">
                            <div class="card-body p-3">
                                <div class="row align-items-center">
                                    <div class="col-auto"><div class="avatar avatar-lg bg-info rounded text-white"><i class="ti ti-receipt-2 fs-24"></i></div></div>
                                    <div class="col">
                                        <h4 class="fw-bold mb-0" id="b_code_display">Booking Details</h4>
                                        <p class="text-muted mb-0">Current Reservation Status: <span class="badge bg-primary" id="b_main_status">Active</span></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            <!-- Guest Details -->
                            <div class="col-md-6">
                                <h5 class="fw-bold  border-bottom pb-2 text-primary"><i class="ti ti-user-circle me-1"></i> Guest Details</h5>
                                <div class="">
                                    <label class="text-muted small d-block">Full Name</label>
                                    <span class="fw-bold" id="b_guest_name">-</span>
                                </div>
                                <div class="">
                                    <label class="text-muted small d-block">Contact Number</label>
                                    <span class="fw-bold" id="b_guest_phone">-</span>
                                </div>
                                <div class="">
                                    <label class="text-muted small d-block">Identity Proof</label>
                                    <span class="fw-bold" id="b_guest_id_info">-</span>
                                </div>
                            </div>

                            <!-- Stay Summary -->
                            <div class="col-md-6">
                                <h5 class="fw-bold  border-bottom pb-2 text-primary"><i class="ti ti-calendar-event me-1"></i> Stay Summary</h5>
                                <div class="row">
                                    <div class="col-6 ">
                                        <label class="text-muted small d-block">Check-In</label>
                                        <span class="fw-bold" id="b_checkin_date">-</span>
                                    </div>
                                    <div class="col-6 ">
                                        <label class="text-muted small d-block">Check-Out</label>
                                        <span class="fw-bold" id="b_checkout_date">-</span>
                                    </div>
                                </div>
                                <div class="">
                                    <label class="text-muted small d-block">Room & Occupancy</label>
                                    <span class="fw-bold" id="b_room_occ_info">-</span>
                                </div>
                                <div class="">
                                    <label class="text-muted small d-block">Total Duration</label>
                                    <span class="badge bg-soft-primary text-primary" id="b_stay_duration">0 Nights</span>
                                </div>
                            </div>

                            <!-- Check-In Checklist -->
                            <div class="col-12 mt-2">
                                <div class="card border-1 bg-white">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center justify-content-between ">
                                            <h6 class="fw-bold mb-0 text-primary"><i class="ti ti-clipboard-check me-1"></i> Check-In Checklist</h6>
                                            <span class="badge bg-secondary" id="b_checklist_summary">0/9 Ready</span>
                                        </div>
                                        <div class="row g-2" id="b_checkin_checklist">
                                            <div class="col-md-4 col-sm-6"><span class="badge bg-light text-muted border w-100 text-start p-2" data-check="guest"><i class="ti ti-circle me-1"></i> Guest details</span></div>
                                            <div class="col-md-4 col-sm-6"><span class="badge bg-light text-muted border w-100 text-start p-2" data-check="id"><i class="ti ti-circle me-1"></i> ID proof</span></div>
                                            <div class="col-md-4 col-sm-6"><span class="badge bg-light text-muted border w-100 text-start p-2" data-check="room"><i class="ti ti-circle me-1"></i> Room assigned</span></div>
                                            <div class="col-md-4 col-sm-6"><span class="badge bg-light text-muted border w-100 text-start p-2" data-check="payment"><i class="ti ti-circle me-1"></i> Payment / balance</span></div>
                                            <div class="col-md-4 col-sm-6"><span class="badge bg-light text-muted border w-100 text-start p-2" data-check="guests"><i class="ti ti-circle me-1"></i> Guest count</span></div>
                                            <div class="col-md-4 col-sm-6"><span class="badge bg-light text-muted border w-100 text-start p-2" data-check="address"><i class="ti ti-circle me-1"></i> Address</span></div>
                                            <div class="col-md-4 col-sm-6"><span class="badge bg-light text-muted border w-100 text-start p-2" data-check="travel"><i class="ti ti-circle me-1"></i> Visit details</span></div>
                                            <div class="col-md-4 col-sm-6"><span class="badge bg-light text-muted border w-100 text-start p-2" data-check="nationality"><i class="ti ti-circle me-1"></i> Nationality</span></div>
                                            <div class="col-md-4 col-sm-6"><span class="badge bg-light text-muted border w-100 text-start p-2" data-check="police"><i class="ti ti-circle me-1"></i> Police register</span></div>
                                        </div>
                                        <p class="text-muted small mb-0 mt-2" id="b_checklist_note">Open a booking to check readiness.</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Guest List Section -->
                            <div class="col-12 mt-2">
                                <div class="d-flex align-items-center justify-content-between border-bottom pb-2 ">
                                    <h6 class="fw-bold mb-0 text-primary"><i class="ti ti-users me-1"></i> Guest List</h6>
                                    <button class="btn btn-sm btn-outline-primary" onclick="openAddCompanionModal()">
                                        <i class="ti ti-plus me-1"></i>Add
                                    </button>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>Name</th>
                                                <th>Age/Gender</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="b_companions_list">
                                            <tr><td colspan="3" class="text-center text-muted small">No additions.</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="col-12 mt-2">
                                <div class="card border-1 bg-white">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center justify-content-between border-bottom pb-2 ">
                                            <h6 class="fw-bold mb-0 text-primary"><i class="ti ti-arrows-exchange me-1"></i> Room Shift History</h6>
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" class="btn btn-sm btn-outline-dark d-none" id="b_print_shift_history_btn" onclick="printRoomShiftHistory()">
                                                    <i class="ti ti-printer me-1"></i>Print
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-success d-none" id="b_export_shift_history_btn" onclick="exportRoomShiftHistoryCsv()">
                                                    <i class="ti ti-file-spreadsheet me-1"></i>Export
                                                </button>
                                                <span class="badge bg-light text-dark border" id="b_room_history_count">0 Moves</span>
                                            </div>
                                        </div>
                                        <div id="b_room_history_list" class="small text-muted">No room shift history.</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Financial Summary -->
                            <div class="col-12">
                                <div class="card border-1 bg-light">
                                    <div class="card-body">
                                        <h5 class="fw-bold  text-primary"><i class="ti ti-wallet me-1"></i> Billing Summary</h5>
                                        <div class="row g-2">
                                            <div class="col-md-3">
                                                <label class="text-muted small d-block">Room Total</label>
                                                <span class="fw-bold" id="b_taxable_val">₹0.00</span>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="text-muted small d-block">Taxes</label>
                                                <span class="fw-bold" id="b_tax_val">₹0.00</span>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="text-muted small d-block">Advance</label>
                                                <span class="fw-bold text-success" id="b_advance_val">₹0.00</span>
                                            </div>
                                            <div class="col-md-3 text-end">
                                                <label class="text-muted small d-block">Total Payable</label>
                                                <h4 class="fw-bold text-primary mb-0" id="b_grand_total">₹0.00</h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Notes -->
                            <div class="col-12">
                                <h5 class="fw-bold mb-2 text-primary"><i class="ti ti-notes me-1"></i> Notes</h5>
                                <div class="p-3 bg-soft-warning rounded border border-warning-subtle">
                                    <p class="mb-0 small text-dark" id="b_notes_display">None.</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 d-grid gap-2">
                            <a href="javascript:void(0);" id="b_print_final_bill_btn" target="_blank" class="btn btn-success d-none"><i class="ti ti-printer me-2"></i>Print Final Bill</a>
                            <a href="javascript:void(0);" id="b_shift_room_btn" class="btn btn-warning text-dark"><i class="ti ti-arrows-exchange me-2"></i>Shift Room</a>
                            <a href="javascript:void(0);" id="b_manage_btn" class="btn btn-dark" onclick="(() => { const bid = $('#comp_booking_id').val(); if (bid) window.location.href = '/hmbooking/room_booking?id=' + bid; })()"><i class="ti ti-external-link me-2"></i>Full Details & Folio</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="dashboard_shift_room_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-arrows-exchange me-2 text-warning"></i>Shift Room</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="dashboard_shift_booking_room_id" value="0">
                <input type="hidden" id="dashboard_shift_current_room_id" value="0">
                <div class="">
                    <label class="form-label fw-semibold">New Room <span class="text-danger">*</span></label>
                    <select class="form-select" id="dashboard_shift_new_room_id">
                        <option value="">-- Choose Room --</option>
                    </select>
                </div>
                <div class="">
                    <label class="form-label fw-semibold">Shift Reason <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="dashboard_shift_reason" rows="3" placeholder="Example: AC issue / guest request / upgrade"></textarea>
                </div>
                <div class="">
                    <label class="form-label fw-semibold">Rate Rule</label>
                    <select class="form-select" id="dashboard_shift_rate_mode">
                        <option value="same">Keep current rate</option>
                        <option value="room">Use new room rate</option>
                        <option value="manual">Use manual rate</option>
                    </select>
                </div>
                <div class="mb-0 d-none" id="dashboard_shift_manual_rate_wrap">
                    <label class="form-label fw-semibold">Manual Base Rate</label>
                    <input type="number" step="0.01" class="form-control" id="dashboard_shift_manual_base_rate" value="0.00">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning text-dark" id="dashboard_shift_submit_btn">
                    <i class="ti ti-arrows-exchange me-1"></i>Confirm Shift
                </button>
            </div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="room_booking_details_sidebar" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="sidebar_title_room_booking">New Room Booking</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <form id="room_booking_form">
                    <input type="hidden" name="ID" id="room_booking_ID" value="0" />
                    <input type="hidden" name="CUSTOMER_ID" id="room_booking_CUSTOMER_ID" value="0" />
                    <input type="hidden" name="ROOM_NUMBER" id="room_booking_ROOM_NUMBER" value="0" />
                    <input type="hidden" name="ROOM_TYPE" id="room_booking_ROOM_TYPE" value="0" />
                    <input type="hidden" name="BED_TYPE" id="room_booking_BED_TYPE" value="0" />
                    <div class="row">
                        <!-- Booking & Customer -->
                        <div class="col-md-6"><div class="input-blocks"><label>Booking ID <span class="text-danger">*</span></label><select class="form-control" name="BOOKING_ID" id="room_booking_BOOKING_ID"></select></div></div>
                        <div class="col-md-6"><div class="input-blocks"><label>Room <span class="text-danger">*</span></label><select class="form-control" name="ROOM_ID" id="room_booking_ROOM_ID"></select></div></div>

                        <!-- Dates -->
                        <div class="col-md-6"><div class="input-blocks"><label>Check-in Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="CHECK_IN_DATE" id="room_booking_CHECK_IN_DATE"></div></div>
                        <div class="col-md-6"><div class="input-blocks"><label>Check-out Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="CHECK_OUT_DATE" id="room_booking_CHECK_OUT_DATE"></div></div>

                        <!-- Guests -->
                        <div class="col-md-4"><div class="input-blocks"><label>Adults (PAX)</label><input type="number" class="form-control" name="PAX" id="room_booking_PAX" value="1"></div></div>
                        <div class="col-md-4"><div class="input-blocks"><label>Children</label><input type="number" class="form-control" name="CHILDREN" id="room_booking_CHILDREN" value="0"></div></div>
                        <div class="col-md-4"><div class="input-blocks"><label>Extra Beds</label><input type="number" class="form-control" name="EXTRA_BEDS" id="room_booking_EXTRA_BEDS" value="0"></div></div>
                    </div>

                    <hr>
                    <h5 class="">Pricing & Charges</h5>
                    <div class="row">
                        <!-- Rates -->
                        <!-- Rates -->
                        <div class="col-md-6"><div class="input-blocks"><label>Base Rate (per night)</label><input type="number" step="0.01" class="form-control" name="BASE_RATE" id="room_booking_BASE_RATE" value="0"></div></div>
                        <div class="col-md-6"><div class="input-blocks"><label>Extra Bed Charge (per bed)</label><input type="number" step="0.01" class="form-control" name="EXTRA_BED_CHARGE" id="room_booking_EXTRA_BED_CHARGE" value="0"></div></div>

                        <!-- Discount -->
                        <div class="col-md-6"><div class="input-blocks"><label>Discount Type</label><select class="form-control" name="DISCOUNT_TYPE" id="room_booking_DISCOUNT_TYPE"><option value="Flat">Flat</option><option value="Percentage">Percentage</option></select></div></div>
                        <div class="col-md-6"><div class="input-blocks"><label>Discount Value</label><input type="number" step="0.01" class="form-control" name="DISCOUNT_VALUE" id="room_booking_DISCOUNT_VALUE" value="0"></div></div>

                        <!-- Calculated Totals -->
                        <div class="col-12 mt-3">
                            <div class="row p-3 bg-light rounded">
                                <div class="col-md-4"><p class="mb-1">Nights: <strong id="room_booking_display_nights">0</strong></p></div>
                                <div class="col-md-4"><p class="mb-1">Sub-Total: <strong id="room_booking_display_subtotal">0.00</strong></p></div>
                                <div class="col-md-4"><p class="mb-1">Discount: <strong id="room_booking_display_discount">0.00</strong></p></div>
                                <div class="col-md-4"><p class="mb-1">Taxable: <strong id="room_booking_display_taxable">0.00</strong></p></div>
                                <div class="col-md-4"><p class="mb-1"><span id="tax_label_rb">Tax (0%)</span>: <strong id="room_booking_display_tax">0.00</strong></p></div>
                                <div class="col-md-4"><h5 class="mb-0">Total: <strong id="room_booking_display_total">0.00</strong></h5></div>
                            </div>
                        </div>

                        <!-- Hidden fields for calculated values -->
                        <input type="hidden" name="STAY_NIGHTS" id="STAY_NIGHTS"><input type="hidden" name="TAXABLE_AMOUNT" id="room_booking_TAXABLE_AMOUNT"><input type="hidden" name="TOTAL_TAX" id="TOTAL_TAX"><input type="hidden" name="TOTAL_AMOUNT" id="TOTAL_AMOUNT">
                    </div>

                    <hr>
                    <div class="row">
                        <div class="col-md-6"><div class="input-blocks"><label>Booking Status</label><select class="form-control" name="STATUS" id="room_booking_STATUS"><option>Reserved</option><option>Booked</option><option>CheckedIn</option><option>Occupied</option><option>CheckedOut</option><option>Cancelled</option></select></div></div>
                        <div class="col-md-6"><div class="input-blocks"><label>Notes</label><textarea class="form-control" name="NOTES" id="room_booking_NOTES" rows="2"></textarea></div></div>
                    </div>

                    <div class="col-12 text-end mt-4">
                        <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                        <button type="button" class="btn btn-submit" id="submit_btn_room_booking">Save Booking</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!--customer work here -->

<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="customersidebar" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content" style="padding: 0px; border-radius: 0px;">
                <div class="page-header" style="padding: 24px <?= false ? '24px  24px' : '0px' ?> <?= false ? '24px' : '24px' ?>; margin-bottom: 0px;">
                    <div class="add-item d-flex">
                        <div class="page-title">
                            <h4 class="fw-bold">Hotel Customers Management</h4>
                            <h6>Create and Manage Customers </h6>
                        </div>
                    </div>
                    <ul class="table-top-head">
                        <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" onclick="load_customer_table()"><i class="ti ti-refresh"></i></a></li>
                    </ul>
                    <div class="page-btn d-flex align-items-center gap-3">
                        <?php if ($hotel_permissions["customers"]["create"]): ?>
                            <a href="javascript:void(0);" class="btn btn-primary" id="add_customer_btn"><i class="ti ti-circle-plus me-1"></i>NEW CUSTOMER</a>
                        <?php endif; ?>

                        <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas">
                            <i data-feather="arrow-left" class="me-2"></i>Back
                        </a>
                    </div>
                </div>
                <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table datatable14">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="text-center" style="width: 15px">Sl No</th>
                                        <th>Full Name</th>
                                        <th>Mobile Number<br>Email-ID</th>
                                        <th>Gender</th>
                                        <th>Nationality</th>
                                        <th>Country</th>
                                        <th style="width: 20px;" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<!-- Add/Edit Customer Sidebar -->
<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="customer_details_sidebar"  style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between" style="margin-bottom: 20px;">
                    <div class="page-title">
                        <h4 id="sidebar_title_customer">Add New Customer</h4>
                    </div>
                    <div class="page-btn">
                        <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back To List</a>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body" style="padding: 15px;">
                        <form id="main_customer_form">
                            <input type="hidden" name="ID" id="customerID" value="0" />
                            <input type="hidden" name="UUID" id="UUID" />

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Full Name <span class="text-danger">*</span>:</label>
                                        <input type="text" class="form-control" name="FULL_NAME" id="FULL_NAME_customer" placeholder="Enter Full Name">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Mobile Number <span class="text-danger">*</span>:</label>
                                        <input type="text" class="form-control" name="MOBILE_NUMBER" id="MOBILE_NUMBER_customer" placeholder="Enter Mobile Number">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Email:</label>
                                        <input type="email" class="form-control" name="EMAIL" id="EMAIL_customer" placeholder="Enter Email Address">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Alternate Mobile:</label>
                                        <input type="text" class="form-control" name="ALTERNATE_MOBILE" id="ALTERNATE_MOBILE_customer" placeholder="Alternate Contact">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Date of Birth:</label>
                                        <input type="date" class="form-control" name="DATE_OF_BIRTH" id="DATE_OF_BIRTH_customer">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Gender:</label>
                                        <select class="form-control" name="GENDER" id="GENDER_customer">
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Nationality:</label>
                                        <input type="text" class="form-control" name="NATIONALITY" id="NATIONALITY_customer" value="Indian">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Country:</label>
                                        <input type="text" class="form-control" name="COUNTRY" id="COUNTRY_customer" value="India">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="input-blocks">
                                        <label>Address:</label>
                                        <input type="text" class="form-control" name="ADDRESS_LINE1" id="ADDRESS_LINE1_customer" placeholder="Address Line 1">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="input-blocks">
                                        <input type="text" class="form-control" name="CITY" id="CITY_customer" placeholder="City">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="input-blocks">
                                        <input type="text" class="form-control" name="STATE" id="STATE_customer" placeholder="State">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="input-blocks">
                                        <input type="text" class="form-control" name="ZIP_CODE" id="ZIP_CODE_customer" placeholder="ZIP Code">
                                    </div>
                                </div>

                                <div class="col-12 mt-3">
                                    <div class="input-blocks">
                                        <label>Remarks:</label>
                                        <textarea class="form-control" name="REMARKS" id="REMARKS_customer" rows="3"></textarea>
                                    </div>
                                </div>

                                <div class="col-md-6 mt-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="VIP" id="VIP_customer" value="1">
                                        <label class="form-check-label" for="VIP">VIP Customer</label>
                                    </div>
                                </div>
                                <div class="col-md-6 mt-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="BLACKLISTED" id="BLACKLISTED_customer" value="1">
                                        <label class="form-check-label" for="BLACKLISTED">Blacklisted</label>
                                    </div>
                                </div>

                                <div class="col-12 text-end mt-4">
                                    <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                                    <?php if ($hotel_permissions["customers"]["create"] || $hotel_permissions["customers"]["update"]): ?>
                                        <button type="button" class="btn btn-submit" id="customer_submit_btn">Submit</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="delete_customer_sidebar" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="sidebar_title_delete">Delete Customer</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <form id="delete_customer_form">
                    <input type="hidden" name="ID" id="Customer_ID" value="0" />
                    <input type="hidden" name="IS_ACTIVE" id="IS_ACTIVE" value="-1" />
                    <input type="hidden" name="BLACKLISTED" id="BLACKLISTED" value="1" />
                    <div class="row">
                        <div class="col-md-6">
                            <div class="input-blocks">
                                <label>Full Name <span class="text-danger">*</span>:</label>
                                <input type="text" class="form-control" id="FULL_NAME_cancel" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-blocks">
                                <label>Mobile Number <span class="text-danger">*</span>:</label>
                                <input type="text" class="form-control" id="MOBILE_NUMBER_camcel" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-blocks">
                                <label>Email:</label>
                                <input type="email" class="form-control"  id="EMAIL_cancel" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-blocks">
                                <label>Address:</label>
                                <input type="text" class="form-control"  id="ADDRESS_LINE1_cancel" readonly>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="input-blocks">
                                <label>Remarks:</label>
                                <textarea class="form-control" rows="2" id="REMARKS_cancel" name="REMARKS"></textarea>
                            </div>
                        </div>

                    </div>
                    <div class="col-12 text-end mt-4">
                        <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                        <button type="button" class="btn btn-submit" id="delete_customer_btn">Delete Customer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>


<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="tariffsidebar" style="width: 50%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content" style="padding: 0px; border-radius: 0px;">
                <div class="page-header" style="padding: 24px; margin-bottom: 0px;">
                    <div class="page-title">
                        <h4 class="fw-bold">Tariff & Rate Plans</h4>
                        <h6>Manage EP, CP, MAP, AP Packages</h6>
                    </div>
                    <div class="page-btn d-flex align-items-center gap-3">
                        <?php if ($hotel_permissions["rates"]["create"]): ?>
                            <button class="btn btn-primary" id="add_rate_plan_btn">
                                <i class="ti ti-circle-plus me-1"></i>NEW PLAN
                            </button>
                        <?php endif; ?>
                        <button class="btn btn-added" data-bs-dismiss="offcanvas">
                            <i data-feather="arrow-left" class="me-2"></i>Back
                        </button>
                    </div>
                </div>
                <div class="card border-0">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table" id="rate_plan_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Plan Code</th>
                                        <th>Plan Name</th>
                                        <th>Surcharge</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div id="rate_plan_form_container" class="d-none p-4 bg-light border-top">
                    <h5 class="" id="rate_plan_form_title">Create Rate Plan</h5>
                    <form id="rate_plan_form">
                        <input type="hidden" name="ID" id="plan_ID" value="0">
                        <div class="row g-3">
                            <div class="col-md-4"><label class="form-label">Code (EP, CP..)</label><input type="text" name="PLAN_CODE" id="PLAN_CODE" class="form-control" required></div>
                            <div class="col-md-8"><label class="form-label">Full Name</label><input type="text" name="PLAN_NAME" id="PLAN_NAME" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Surcharge Type</label><select name="SURCHARGE_TYPE" id="SURCHARGE_TYPE" class="form-select"><option value="Flat">Flat (Fixed Amount)</option><option value="Percentage">Percentage (On Room Rent)</option></select></div>
                            <div class="col-md-6"><label class="form-label">Value</label><input type="number" name="SURCHARGE_VALUE" id="SURCHARGE_VALUE" class="form-control" value="0"></div>
                            <div class="col-12 text-end">
                                <button type="button" class="btn btn-secondary btn-sm" onclick="$('#rate_plan_form_container').addClass('d-none')">Cancel</button>
                                <?php if ($hotel_permissions["rates"]["create"] || $hotel_permissions["rates"]["update"]): ?>
                                    <button type="submit" class="btn btn-primary btn-sm">Save Plan</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="customer_details"  style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="sidebar_title">Customer Details</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <div class="row">
                    <div class="productdetails">
                        <ul class="product-bar">
                            <li>
                                <h4>Customer Name</h4>
                                <h6 id="full_name"></h6>
                            </li>
                            <li>
                                <h4>Gender</h4>
                                <h6 id="gender"></h6>
                            </li>
                            <li>
                                <h4>Date of birth</h4>
                                <h6 id="dob"></h6>
                            </li>
                            <li>
                                <h4>Nationality</h4>
                                <h6 id="nationality"></h6>
                            </li>
                            <li>
                                <h4>Country</h4>
                                <h6 id="country"></h6>
                            </li>
                            <li>
                                <h4>State</h4>
                                <h6 id="state"></h6>
                            </li>

                            <li>
                                <h4>City</h4>
                                <h6 id="city"></h6>
                            </li>
                            <li>
                                <h4>Zip Code</h4>
                                <h6 id="zip_code"></h6>
                            </li>
                            <li>
                                <h4>Mobile Number</h4>
                                <h6 id="mobile_number"></h6>
                            </li>
                            <li>
                                <h4>Alt.Number</h4>
                                <h6 id="alt_mobile"></h6>
                            </li>
                            <li>
                                <h4>Email-id</h4>
                                <h6 id="email"></h6>
                            </li>
                            <li>
                                <h4>Address</h4>
                                <h6 id="address"></h6>
                            </li>
                            <li>
                                <h4>ID Type</h4>
                                <h6 id="id_type"></h6>
                            </li>

                            <li>
                                <h4>ID number</h4>
                                <h6 id="id_number"></h6>
                            </li>
                            <li>
                                <h4>Created On</h4>
                                <h6 id="created_at"></h6>
                            </li>
                            <li>
                                <h4>Updated On </h4>
                                <h6 id="updated_at"></h6>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- jQuery -->
<script src="/assets/js/jquery-3.7.1.min.js"></script>
<!-- Feather Icon JS -->
<script src="/assets/js/feather.min.js"></script>
<!-- Slimscroll JS -->
<script src="/assets/js/jquery.slimscroll.min.js"></script>
<!-- Bootstrap Core JS -->
<script src="/assets/js/bootstrap.bundle.min.js"></script>
<!-- Chart JS -->
<script src="/assets/plugins/apexchart/apexcharts.min.js"></script>
<script src="/assets/plugins/apexchart/chart-data.js"></script>
<!-- Datatable JS -->
<script src="/assets/js/jquery.dataTables.min.js"></script>
<script src="/assets/js/dataTables.bootstrap5.min.js"></script>
<!-- Daterangepikcer JS -->
<script src="/assets/js/moment.min.js"></script>
<script src="/assets/plugins/daterangepicker/daterangepicker.js"></script>
<!-- Owl JS -->
<script src="/assets/plugins/owlcarousel/owl.carousel.min.js"></script>
<!-- Sweetalert 2 -->
<script src="/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="/assets/plugins/sweetalert/sweetalerts.min.js"></script>
<!-- Select2 JS -->
<script src="/assets/plugins/select2/js/select2.min.js"></script>
<!-- Sticky-sidebar -->
<script src="/assets/plugins/theia-sticky-sidebar/ResizeSensor.js"></script>
<script src="/assets/plugins/theia-sticky-sidebar/theia-sticky-sidebar.js"></script>
<!-- Color Picker JS -->
<script src="/assets/plugins/@simonwep/pickr/pickr.es5.min.js"></script>
<!-- Custom JS -->
<script src="/assets/js/toastr.min.js"></script>
<script src="/assets/js/theme-colorpicker.js"></script>
<script src="/assets/js/calculator.js"></script>
<script src="/assets/js/selectize.min.js"></script>
<script src="/assets/js/script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
                                    const HOTEL_PERMISSIONS = <?= json_encode($hotel_permissions) ?>;
                                    const hotelCan = (area, action) =>
                                            !!(HOTEL_PERMISSIONS[area] && HOTEL_PERMISSIONS[area][action]);
                                    const hotelPermissionDenied = () =>
                                            toastr.warning("You do not have permission for this action.");
                                    let table_sections = <?= json_encode($table_sections) ?>;
                                    let tableMaster = [];
                                    let bookingMaster = [];
                                    let roomAttentionReady = false;
                                    let arrivalAttentionReady = false;
                                    let roomDataList = [];
                                    let checkoutMaster = [];
                                    let currentRoomShiftMoves = [];
                                    let dashboardSelectedRoomId = 0;
                                    let currentArrivalListMode = "today";
                                    let CURRENT_EXTEND_BOOKING = null;
                                    let EXTEND_CACHE = null;
                                    // Dynamic GST slab: ≤₹1000 = 0%, ₹1001-₹7500 = 5%, >₹7500 = 18%
                                    function getGSTRate(perNightRate) {
                                    if (perNightRate <= 1000) return 0.00;
                                    if (perNightRate <= 7500) return 0.05;
                                    return 0.18;
                                    }

                                    let ratePlanMaster = [];
                                    const validateForm = (formSelector, requiredFields) => {
                                    let isValid = true;
                                    let firstInvalidField = null;
                                    $(`${formSelector} .is-invalid`).removeClass("is-invalid");
                                    for (const fieldId of requiredFields) {
                                    const field = $(`${formSelector} #${fieldId}`);
                                    if (!field.val() || field.val().trim() === "") {
                                    isValid = false;
                                    field.addClass("is-invalid");
                                    if (!firstInvalidField) {
                                    firstInvalidField = field;
                                    }
                                    }
                                    }

                                    if (firstInvalidField) {
                                    firstInvalidField.focus();
                                    }

                                    return isValid;
                                    };
                                    const keyboardFriendlySelector = 'input:not([type="hidden"]):not([type="file"]):not([readonly]):not([disabled]), select:not([disabled]), textarea:not([readonly]):not([disabled]), button:not([disabled])';
                                    const focusFirstEntryField = (container) => {
                                    const target = $(container)
                                            .find(keyboardFriendlySelector)
                                            .filter(":visible")
                                            .not(".btn-close, [data-bs-dismiss], .btn-cancel")
                                            .first();
                                    if (target.length) {
                                    setTimeout(() => {
                                    target.focus().select();
                                    }, 180);
                                    }
                                    };
                                    const focusNextEntryField = (current) => {
                                    const scope = $(current).closest("form, .offcanvas, .modal");
                                    const fields = scope
                                            .find(keyboardFriendlySelector)
                                            .filter(":visible")
                                            .not(".btn-close, [data-bs-dismiss], .btn-cancel");
                                    const index = fields.index(current);
                                    if (index >= 0 && index < fields.length - 1) {
                                    fields
                                            .eq(index + 1)
                                            .focus()
                                            .select();
                                    return true;
                                    }
                                    return false;
                                    };
                                    const clickPrimaryAction = (container) => {
                                    const primary = $(container)
                                            .find(
                                                    '.btn-submit:visible, .btn-primary:visible, button[type="submit"]:visible',
                                                    )
                                            .not("[disabled], [data-bs-dismiss]")
                                            .last();
                                    if (primary.length) {
                                    primary.trigger("click");
                                    return true;
                                    }
                                    return false;
                                    };
                                    const isDashboardTypingTarget = (target) => {
                                    const tag = target && target.tagName ? target.tagName.toLowerCase() : "";
                                    return (
                                    ["input", "select", "textarea"].indexOf(tag) !== - 1 ||
                                            $(target).closest('[contenteditable="true"]').length > 0
                                            );
                                    };
                                    const getVisibleDashboardRoomCards = () => {
                                    return $("#all_table_tab .dashboard-room-card:visible");
                                    };
                                    const setDashboardSelectedRoom = (roomId, scrollIntoView) => {
                                    roomId = parseInt(roomId || 0, 10);
                                    if (!roomId) return false;
                                    const card = $(
                                            `#all_table_tab .dashboard-room-card[data-room-id="${roomId}"]`,
                                            );
                                    if (!card.length) return false;
                                    $(".dashboard-room-card").removeClass("keyboard-focus-ring");
                                    card.addClass("keyboard-focus-ring");
                                    dashboardSelectedRoomId = roomId;
                                    if (scrollIntoView) {
                                    card[0].scrollIntoView({ behavior: "smooth", block: "nearest" });
                                    }
                                    return true;
                                    };
                                    const ensureDashboardRoomSelection = () => {
                                    if (
                                            dashboardSelectedRoomId &&
                                            setDashboardSelectedRoom(dashboardSelectedRoomId, false)
                                            ) {
                                    return true;
                                    }

                                    const firstCard = getVisibleDashboardRoomCards().first();
                                    if (!firstCard.length) return false;
                                    return setDashboardSelectedRoom(firstCard.data("room-id"), false);
                                    };
                                    const moveDashboardRoomSelection = (direction) => {
                                    const cards = getVisibleDashboardRoomCards();
                                    if (!cards.length) return;
                                    let currentIndex = - 1;
                                    cards.each(function (index) {
                                    if (
                                            parseInt($(this).data("room-id") || 0, 10) ===
                                            parseInt(dashboardSelectedRoomId || 0, 10)
                                            ) {
                                    currentIndex = index;
                                    return false;
                                    }
                                    });
                                    if (currentIndex < 0) {
                                    currentIndex = 0;
                                    } else {
                                    currentIndex = currentIndex + direction;
                                    }

                                    if (currentIndex < 0) currentIndex = 0;
                                    if (currentIndex >= cards.length) currentIndex = cards.length - 1;
                                    setDashboardSelectedRoom($(cards[currentIndex]).data("room-id"), true);
                                    };
                                    const getSelectedDashboardRoom = () => {
                                    if (!ensureDashboardRoomSelection()) return null;
                                    return (
                                            tableMaster.find(
                                                    (room) =>
                                                    parseInt(room.ID || room.ROOM_ID || 0, 10) ===
                                                    parseInt(dashboardSelectedRoomId || 0, 10),
                                                    ) || null
                                            );
                                    };
                                    const runSelectedRoomAction = (action) => {
                                    const room = getSelectedDashboardRoom();
                                    if (!room) {
                                    toastr.info("No room selected.");
                                    return;
                                    }

                                    const roomId = getDashboardRoomId(room);
                                    const bookingId = getDashboardBookingId(room);
                                    const status = getDashboardEffectiveRoomStatus(room);
                                    if (action === "details") {
                                    viewRoomDetails(roomId);
                                    return;
                                    }
                                    if (action === "book") {
                                    if (status === "Available") quickBookRoom(roomId);
                                    else toastr.info("Selected room is not available for direct booking.");
                                    return;
                                    }
                                    if (action === "folio") {
                                    if (bookingId > 0) window.openFolioModalFromDash(roomId, bookingId);
                                    else toastr.info("Selected room has no active folio.");
                                    return;
                                    }
                                    if (action === "payment") {
                                    if (bookingId > 0)
                                            window.openFolioModalFromDash(roomId, bookingId, "collect");
                                    else toastr.info("Selected room has no active payment folio.");
                                    return;
                                    }
                                    if (action === "checkout") {
                                    if (bookingId > 0 && ["CheckedIn", "Occupied"].indexOf(status) !== - 1)
                                            processCheckOut(roomId, bookingId);
                                    else toastr.info("Checkout is available only for in-house rooms.");
                                    }
                                    };
                                    const setupKeyboardFriendlyEntries = () => {
                                    $(document).on(
                                            "keydown",
                                            "form input, form select, form textarea",
                                            function (e) {
                                            if (e.key !== "Enter") return;
                                            const tag = this.tagName.toLowerCase();
                                            if (tag === "textarea" && !e.ctrlKey) {
                                            return;
                                            }

                                            e.preventDefault();
                                            if (e.ctrlKey) {
                                            clickPrimaryAction($(this).closest("form"));
                                            return;
                                            }

                                            if (!focusNextEntryField(this)) {
                                            clickPrimaryAction($(this).closest("form"));
                                            }
                                            },
                                            );
                                    $(document).on(
                                            "shown.bs.offcanvas shown.bs.modal",
                                            ".offcanvas, .modal",
                                            function () {
                                            focusFirstEntryField(this);
                                            },
                                            );
                                    $(document).on("focus", keyboardFriendlySelector, function () {
                                    $(this).addClass("keyboard-focus-ring");
                                    });
                                    $(document).on("blur", keyboardFriendlySelector, function () {
                                    $(this).removeClass("keyboard-focus-ring");
                                    });
                                    $(document).on("keydown", function (e) {
                                    const key = String(e.key || "").toLowerCase();
                                    const isTyping = isDashboardTypingTarget(e.target);
                                    if (e.key === "Escape") {
                                    hideRoomContextMenu();
                                    }

                                    if ((e.altKey && key === "f") || (!isTyping && e.key === "/")) {
                                    e.preventDefault();
                                    $("#roomSearchInput").focus().select();
                                    }

                                    if (e.altKey && key === "s") {
                                    const activePanel = $(".offcanvas.show, .modal.show").last();
                                    if (activePanel.length) {
                                    e.preventDefault();
                                    clickPrimaryAction(activePanel);
                                    }
                                    }

                                    if (
                                            isTyping ||
                                            $(".offcanvas.show, .modal.show, .swal2-container").length
                                            ) {
                                    return;
                                    }

                                    if (e.key === "ArrowRight" || e.key === "ArrowDown") {
                                    e.preventDefault();
                                    moveDashboardRoomSelection(1);
                                    } else if (e.key === "ArrowLeft" || e.key === "ArrowUp") {
                                    e.preventDefault();
                                    moveDashboardRoomSelection( - 1);
                                    } else if (e.key === "Enter") {
                                    e.preventDefault();
                                    runSelectedRoomAction("details");
                                    } else if (key === "b") {
                                    e.preventDefault();
                                    runSelectedRoomAction("book");
                                    } else if (key === "f") {
                                    e.preventDefault();
                                    runSelectedRoomAction("folio");
                                    } else if (key === "p") {
                                    e.preventDefault();
                                    runSelectedRoomAction("payment");
                                    } else if (key === "c") {
                                    e.preventDefault();
                                    runSelectedRoomAction("checkout");
                                    }
                                    });
                                    };
                                    $(document).ready(() => {
                                    setupKeyboardFriendlyEntries();
                                    refreshAllDashboardData();
                                    checkcustomerbyphone();
                                    submit_table_form();
                                    submit_status();
                                    initializePricingCalculator();
                                    setAllocateRoomDetails();
                                    AlocatingPricingCalculator();
                                    submit_allocating_form();
                                    submit_delete_reservation();
                                    load_rate_plans();
                                    handleRatePlanManagement();
                                    // Check for auto-allot ID in URL
                                    const urlParams = new URLSearchParams(window.location.search);
                                    const allotId = urlParams.get("allot_id");
                                    if (allotId) {
                                    // Wait slightly for master data to load then trigger
                                    setTimeout(() => {
                                    allotRoom(allotId);
                                    // Clean   URL
                                    window.history.replaceState({}, document.title, window.location.pathname);
                                    }, 800);
                                    }
                                    });
                                    const refreshAllDashboardData = () => {
                                    load_table_master();
                                    load_booking_table();
                                    load__checkout();
                                    loadPendingOccupiedBookings();
                                    };
                                    let pendingOccupiedCount = null;
                                    let pendingOccupiedRequest = 0;
                                    const loadPendingOccupiedBookings = () => {
                                        const request = ++pendingOccupiedRequest;
                                        const holder = $("#pending_occupied_bookings");
                                        const section = $("#pending_occupied_section");
                                        const showError = () => {
                                            if (request !== pendingOccupiedRequest) return;
                                            pendingOccupiedCount = null;
                                            holder.empty().append($("<p>", { class: "text-danger small", text: "Could not load pending bookings." }));
                                            section.removeClass("d-none");
                                            updateDashboardActionQueue();
                                        };
                                        $.ajax({
                                            url: "/api/room_bookings/pending_occupied",
                                            dataType: "json",
                                            cache: false,
                                            headers: {
                                                Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                mid: <?= Session::getCompanyId() ?>,
                                                uid: <?= Session::getAppUserId() ?>,
                                                channel: "WEB",
                                                "request-on": Date.now(),
                                            },
                                            success: (result) => {
                                                if (request !== pendingOccupiedRequest) return;
                                                if (result.SUCCESS !== 1 || !Array.isArray(result.RS)) return showError();
                                                pendingOccupiedCount = result.RS.length;
                                                updateDashboardActionQueue();
                                                holder.empty();
                                                section.toggleClass("d-none", pendingOccupiedCount === 0);
                                                if (!pendingOccupiedCount) return;
                                                const grid = $("<div>", { class: "row g-3" });
                                                result.RS.forEach((stay) => {
                                                    const bookingId = Number(stay.BOOKING_ID);
                                                    const booking = stay.BOOKING_CODE || (bookingId > 0 ? "#" + bookingId : "—");
                                                    const bookingRef = $("<div>", { class: "small", text: booking });
                                                    if (bookingId > 0 && hotelCan("folio", "read")) {
                                                        bookingRef.empty().append($("<a>", {
                                                            href: "/hmbooking/room_booking?id=" + bookingId,
                                                            text: booking,
                                                        }));
                                                    }
                                                    const checkIn = String(stay.CHECK_IN_DATE || "—").slice(0, 10);
                                                    const checkOut = String(stay.CHECK_OUT_DATE || "—").slice(0, 10);
                                                    const card = $("<article>", { class: "card h-100 mb-0" }).append(
                                                        $("<div>", { class: "card-body p-3" }).append(
                                                            $("<h3>", { class: "h6 mb-1", text: stay.ROOM_NUMBER ? "Room " + stay.ROOM_NUMBER : "Room unassigned" }),
                                                            $("<div>", { text: stay.CUSTOMER_NAME || "Guest" }),
                                                            bookingRef,
                                                            $("<div>", { class: "small text-muted mt-2", text: "Check-in " + checkIn }),
                                                            $("<div>", { class: "small text-danger", text: "Planned checkout " + checkOut }),
                                                        ),
                                                    );
                                                    if (bookingId > 0 && Number(stay.ROOM_ID) > 0 && Number(stay.BOOKING_ROOM_ID) > 0 &&
                                                            hotelCan("folio", "read") && hotelCan("invoice", "read") && hotelCan("checkinCheckout", "update")) {
                                                        card.find(".card-body").append($("<button>", {
                                                            type: "button",
                                                            class: "btn btn-sm btn-outline-primary mt-3",
                                                            text: "Generate Final Invoice",
                                                        }).on("click", () => processCheckOut(Number(stay.ROOM_ID), bookingId, Number(stay.BOOKING_ROOM_ID))));
                                                    }
                                                    grid.append($("<div>", { class: "col-sm-6 col-lg-4 col-xl-3" }).append(card));
                                                });
                                                holder.append(grid);
                                            },
                                            error: showError,
                                        });
                                    };
                                    const load_table_master = () => {
                                    $.ajax({
                                    url: "/api/rooms/lists",
                                            type: "POST",
                                            headers: {
                                            Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                    mid: <?= Session::getCompanyId() ?>,
                                                    uid: <?= Session::getAppUserId() ?>,
                                                    channel: "WEB",
                                                    "request-on": Date.now(),
                                            },
                                            success: (resp) => {
                                    let json = JSON.parse(resp);
                                    let success = parseInt(json.SUCCESS);
                                    roomAttentionReady = success > 0 && Array.isArray(json.RS);
                                    tableMaster = roomAttentionReady ? json.RS : [];
                                    all_table_tab_setup();
                                    manage_table_sidebar_setup();
                                    calculateKPIs(); // Recalculate KPIs
                                    },
                                    error: () => {
                                        roomAttentionReady = false;
                                        updateDashboardActionQueue();
                                    },
                                    });
                                    };
                                    const load_rate_plans = () => {
                                    $.ajax({
                                    url: "/api/rates/lists",
                                            type: "GET",
                                            headers: {
                                            Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                    mid: <?= Session::getCompanyId() ?>,
                                                    uid: <?= Session::getAppUserId() ?>,
                                                    channel: "WEB",
                                                    "request-on": Date.now(),
                                            },
                                            success: (resp) => {
                                    const json = JSON.parse(resp);
                                    if (json.SUCCESS) {
                                    ratePlanMaster = json.RS;
                                    renderRatePlans();
                                    populateRatePlanDropdowns();
                                    }
                                    },
                                    });
                                    };
                                    const renderRatePlans = () => {
                                    const tbody = $("#rate_plan_table tbody");
                                    tbody.empty();
                                    ratePlanMaster.forEach((plan) => {
                                    tbody.append(`
                                            <tr>
                                            <td><strong>${plan.PLAN_CODE}</strong></td>
                        <td>${plan.PLAN_NAME}</td>
                            <td>${plan.SURCHARGE_VALUE} (${plan.SURCHARGE_TYPE})</td>
                                        <td class="text-center">
                                ${hotelCan("rates", "update") ? `<button class="btn btn-sm btn-outline-primary me-1" onclick="editRatePlan(${plan.ID})"><i class="ti ti-edit"></i></button>` : ""}
                                        ${hotelCan("rates", "delete") ? `<button class="btn btn-sm btn-outline-danger" onclick="deleteRatePlan(${plan.ID})"><i class="ti ti-trash"></i></button>` : ""}
                        </td>
                    </tr>
                `);
                                                });
                                                };
                                                const populateRatePlanDropdowns = () => {
                                                const dropdowns = $(".rate-plan-select");
                                                dropdowns.each(function () {
                                                const el = $(this);
                                                el.html('<option value="0">Select Plan (Default EP)</option>');
                                                ratePlanMaster.forEach((plan) => {
                                                el.append(
                                                        `<option value="${plan.ID}">${plan.PLAN_NAME} (${plan.PLAN_CODE})</option>`,
                                                        );
                                                });
                                                });
                                                };
                                                const handleRatePlanManagement = () => {
                                                $("#add_rate_plan_btn").on("click", () => {
                                                if (!hotelCan("rates", "create")) return hotelPermissionDenied();
                                                $("#rate_plan_form_title").text("Create Rate Plan");
                                                $("#rate_plan_form")[0].reset();
                                                $("#plan_ID").val(0);
                                                $("#rate_plan_form_container").removeClass("d-none");
                                                });
                                                $("#rate_plan_form").on("submit", function (e) {
                                                e.preventDefault();
                                                const id = parseInt($("#plan_ID").val() || 0, 10);
                                                if (id > 0 && !hotelCan("rates", "update")) return hotelPermissionDenied();
                                                if (id <= 0 && !hotelCan("rates", "create")) return hotelPermissionDenied();
                                                $.ajax({
                                                url: "/api/rates/save",
                                                        type: "POST",
                                                        data: $(this).serialize(),
                                                        headers: {
                                                        Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                                mid: <?= Session::getCompanyId() ?>,
                                                                uid: <?= Session::getAppUserId() ?>,
                                                                channel: "WEB",
                                                                "request-on": Date.now(),
                                                        },
                                                        success: (resp) => {
                                                const json = JSON.parse(resp);
                                                if (json.SUCCESS) {
                                                toastr.success(json.MESSAGE);
                                                $("#rate_plan_form_container").addClass("d-none");
                                                load_rate_plans();
                                                } else {
                                                toastr.error(json.MESSAGE);
                                                }
                                                },
                                                });
                                                });
                                                };
                                                window.editRatePlan = (id) => {
                                                if (!hotelCan("rates", "update")) return hotelPermissionDenied();
                                                const plan = ratePlanMaster.find((p) => p.ID == id);
                                                if (plan) {
                                                $("#rate_plan_form_title").text("Edit Rate Plan");
                                                $("#plan_ID").val(plan.ID);
                                                $("#PLAN_CODE").val(plan.PLAN_CODE);
                                                $("#PLAN_NAME").val(plan.PLAN_NAME);
                                                $("#SURCHARGE_TYPE").val(plan.SURCHARGE_TYPE);
                                                $("#SURCHARGE_VALUE").val(plan.SURCHARGE_VALUE);
                                                $("#rate_plan_form_container").removeClass("d-none");
                                                }
                                                };
                                                window.deleteRatePlan = (id) => {
                                                if (!hotelCan("rates", "delete")) return hotelPermissionDenied();
                                                if (confirm("Delete this plan?")) {
                                                $.ajax({
                                                url: `/api/rates/delete/${id}`,
                                                        type: "POST",
                                                        headers: {
                                                        Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                                mid: <?= Session::getCompanyId() ?>,
                                                                uid: <?= Session::getAppUserId() ?>,
                                                                channel: "WEB",
                                                                "request-on": Date.now(),
                                                        },
                                                        success: () => {
                                                toastr.success("Plan deleted");
                                                load_rate_plans();
                                                },
                                                });
                                                }
                                                }; // --- Dashboard Utility Functions ---

                                                window.updateRoomStatusQuick = function (roomId, status) {
                                                if (!hotelCan("rooms", "update")) return hotelPermissionDenied();
                                                $.ajax({
                                                url: "/api/rooms/update_status_quick",
                                                        type: "POST",
                                                        data: { ID: roomId, STATUS: status },
                                                        headers: {
                                                        Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                                mid: <?= Session::getCompanyId() ?>,
                                                                uid: <?= Session::getAppUserId() ?>,
                                                                channel: "WEB",
                                                                "request-on": Date.now(),
                                                        },
                                                        success: (resp) => {
                                                let json = JSON.parse(resp);
                                                if (parseInt(json.SUCCESS) > 0) {
                                                toastr.success(`Room status updated to ${status}`);
                                                refreshDashboardQuietly();
                                                } else {
                                                toastr.error(json.MESSAGE || "Failed to update status");
                                                }
                                                },
                                                });
                                                };
                                                window.markRoomCleanFromDash = function (roomId) {
                                                if (!hotelCan("housekeeping", "update")) return hotelPermissionDenied();
                                                Swal.fire({
                                                title: "Mark Room as Available?",
                                                        text: "This will set the room status to Available.",
                                                        icon: "question",
                                                        showCancelButton: true,
                                                        confirmButtonColor: "#3085d6",
                                                        cancelButtonColor: "#d33",
                                                        confirmButtonText: "Yes, Mark Available",
                                                }).then((result) => {
                                                if (result.isConfirmed) {
                                                updateRoomStatusQuick(roomId, "Available");
                                                }
                                                });
                                                };
                                                window.refreshDashboardQuietly = function () {
                                                refreshAllDashboardData();
                                                };
                                                // --- End Dashboard Utility Functions ---

                                                const dashboardSearchValue = (value) => {
                                                return String(value == null ? "" : value).toLowerCase();
                                                };
                                                const getRelatedBookingSearchRows = (row) => {
                                                const roomId = parseInt(
                                                        (row && (row.ID || row.ROOM_ID || row.CURRENT_ROOM_ID)) || 0,
                                                        10,
                                                        );
                                                const bookingId = parseInt(
                                                        (row &&
                                                                (row.CURRENT_BOOKING_ID ||
                                                                        row.BOOKING_ID ||
                                                                        (row.BOOKING_CODE ? row.ID : 0))) ||
                                                        0,
                                                        10,
                                                        );
                                                if (!Array.isArray(bookingMaster)) return [];
                                                return bookingMaster.filter((b) => {
                                                const bRoomId = parseInt(b.CURRENT_ROOM_ID || b.ROOM_ID || 0, 10);
                                                const bBookingId = parseInt(b.ID || b.BOOKING_ID || 0, 10);
                                                return (
                                                        (roomId > 0 && bRoomId === roomId) ||
                                                        (bookingId > 0 && bBookingId === bookingId)
                                                        );
                                                });
                                                };
                                                const dashboardSearchText = (row) => {
                                                const relatedRows = getRelatedBookingSearchRows(row);
                                                const values = [
                                                        row.ROOM_NAME,
                                                        row.ROOM_NUMBER,
                                                        row.ROOM_ALIAS,
                                                        row.TYPE,
                                                        row.CATEGORY,
                                                        row.ROOM_TYPE,
                                                        row.ROOM_CATEGORY,
                                                        row.STATUS,
                                                        row.CURRENT_BOOKING_STATUS,
                                                        row.CURRENT_ROOM_NUMBER,
                                                        row.CURRENT_ROOM_STATUS,
                                                        row.BOOKING_CODE,
                                                        row.CUSTOMER_NAME,
                                                        row.FULL_NAME,
                                                        row.MOBILE_NUMBER,
                                                        row.ALTERNATE_MOBILE,
                                                        row.EMAIL,
                                                ];
                                                relatedRows.forEach((b) => {
                                                values.push(
                                                        b.BOOKING_CODE,
                                                        b.CUSTOMER_NAME,
                                                        b.FULL_NAME,
                                                        b.MOBILE_NUMBER,
                                                        b.ALTERNATE_MOBILE,
                                                        b.EMAIL,
                                                        b.CURRENT_ROOM_NUMBER,
                                                        b.CURRENT_ROOM_STATUS,
                                                        b.STATUS,
                                                        );
                                                });
                                                return values.map(dashboardSearchValue).join(" ");
                                                };
                                                const matchesDashboardSearch = (row) => {
                                                if (!currentSearchQuery) return true;
                                                return dashboardSearchText(row || {}).indexOf(currentSearchQuery) !== - 1;
                                                };
                                                const load_booking_table = () => {
                                                $.ajax({
                                                url: "/api/bookings/load_booking",
                                                        type: "GET",
                                                        headers: {
                                                         Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                                mid: <?= Session::getCompanyId() ?>,
                                                                uid: <?= Session::getAppUserId() ?>,
                                                                channel: "WEB",
                                                                "request-on": Date.now(),
                                                        },
                                                        success: (resp) => {
                                                let json = JSON.parse(resp);
                                                let success = parseInt(json.SUCCESS);
                                                arrivalAttentionReady = success >= 0 && Array.isArray(json.RS);
                                                bookingMaster = success > 0 && arrivalAttentionReady ? json.RS : [];
                                                load_today_bookings();
                                                initTooltips();
                                                calculateKPIs();
                                                },
                                                error: () => {
                                                    arrivalAttentionReady = false;
                                                    updateDashboardActionQueue();
                                                },
                                                });
                                                };
                                                const load__checkout = () => {
                                                $.ajax({
                                                url: "/api/bookings/load_checkout",
                                                        type: "GET",
                                                        headers: {
                                                        Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                                mid: <?= Session::getCompanyId() ?>,
                                                                uid: <?= Session::getAppUserId() ?>,
                                                                channel: "WEB",
                                                                "request-on": Date.now(),
                                                        },
                                                        success: (resp) => {
                                                let json = JSON.parse(resp);
                                                let success = parseInt(json.SUCCESS);
                                                checkoutMaster = success > 0 ? json.RS : [];
                                                load_today_checkout(); 
                                                       initTooltips();
                                                calculateKPIs();
                                                },
                                                        error: () => {
                                                checkoutMaster = [];
                                                $("#todaycheckout_table_tab").html(`
                                <div class="col-12 text-center">                                 <p class="text-danger">Could not load today's checkout.</p>
                                </div>
                                `);
                                                calculateKPIs();
                                                },
                                                });
                                                };
                                                const populateRoomFilters = () => {
                                                const types = new Set();
                                                const categories = new Set();
                                                const bedTypes = new Set();
                                                tableMaster.forEach((t) => {
                                                if (t.TYPE) types.add(t.TYPE);
                                                if (t.CATEGORY) categories.add(t.CATEGORY);
                                                if (t.BED_TYPE) bedTypes.add(t.BED_TYPE);
                                                });
                                                const populateSelect = (id, set, defaultText) => {
                                                const select = $(`#${id}`);
                                                const currentVal = select.val() || "All";
                                                select.empty().append(`<option value="All">${defaultText}</option>`);
                                                [...set].sort().forEach((val) => {
                                                select.append(`<option value="${val}">${val}</option>`);
                                                });
                                                select.val(currentVal);
                                                };
                                                populateSelect("roomTypeFilter", types, "All Types");
                                                populateSelect("roomCategoryFilter", categories, "All Categories");
                                                populateSelect("roomBedTypeFilter", bedTypes, "All Bed Types");
                                                };
                                                const all_table_tab_setup = () => {
                                                populateRoomFilters();
                                                let table_tab = $("#all_table_tab");
                                                table_tab.empty();
                                                if (tableMaster.length === 0) {
                                                table_tab.append(`
                                <div class="col-12 text-center py-5">
                                <h5 class="text-muted">No tables found</h5>
                                </div>
            `);
                                                return;
                                                }

                                                // Sort tableMaster by SECTION and then by TABLE_NUMBER
                                                let filteredTables = [...tableMaster].sort((a, b) => {
                                                // First compare by SECTION                         if (a.SECTION < b.SECTION)                                 return - 1;
                                                if (a.SECTION > b.SECTION) return 1;
                                                // If SECTION is the same, compare by TABLE_NUMBER                             if (a.TABLE_NUMBER < b.TABLE_NUMBER)                                 return - 1;
                                                if (a.TABLE_NUMBER > b.TABLE_NUMBER) return 1;
                                                return 0;
                                                }); // Filter by Status
                                                if (currentStatusFilter !== "All") {
                                                if (currentStatusFilter === "Occupied") {
                                                filteredTables = filteredTables.filter((t) =>
                                                        activeBookingRoomStatuses.includes(getDashboardEffectiveRoomStatus(t)),
                                                        );
                                                } else {
                                                filteredTables = filteredTables.filter(
                                                        (t) => getDashboardEffectiveRoomStatus(t) === currentStatusFilter,
                                                        );
                                                }
                                                }

                                                if (currentActionQueueFilter !== "All") {
                                                filteredTables = filteredTables.filter((t) =>
                                                        matchesDashboardActionFilter(t, currentActionQueueFilter),
                                                        );
                                                }

                                                // Filter by Search Query
                                                if (currentSearchQuery) {
                                                filteredTables = filteredTables.filter((t) => matchesDashboardSearch(t));
                                                }

                                                // Filter by Type, Category, Bed Type
                                                const selectedType = $("#roomTypeFilter").val() || "All";
                                                const selectedCategory = $("#roomCategoryFilter").val() || "All";
                                                const selectedBedType = $("#roomBedTypeFilter").val() || "All";
                                                if (selectedType !== "All") {
                                                filteredTables = filteredTables.filter((t) => t.TYPE === selectedType);
                                                }
                                                if (selectedCategory !== "All") {
                                                filteredTables = filteredTables.filter((t) => t.CATEGORY === selectedCategory);
                                                }
                                                if (selectedBedType !== "All") {
                                                filteredTables = filteredTables.filter((t) => t.BED_TYPE === selectedBedType);
                                                }

                                                // Update dynamic heading
                                                let activeFilterName = "All";
                                                if (currentActionQueueFilter !== "All") activeFilterName = currentActionQueueFilter;
                                                else if (currentStatusFilter !== "All") activeFilterName = currentStatusFilter;
                                                if (activeFilterName === "CheckoutToday") activeFilterName = "Checkout Today";
                                                if (activeFilterName === "InHouse") activeFilterName = "In-House";
                                                let headingText = activeFilterName === "All" ? "All Rooms" : `${activeFilterName} Rooms`;
                                                headingText += ` (${filteredTables.length})`;
                                                $("#all_rooms_heading").text(headingText);
                                                // Appendsorted tables
                                                filteredTables.forEach((table) => {
                                table_tab.append(generateTableCard(table));
                                    });
                                    if (filteredTables.length === 0) {
                                        const activeFilter =
                                        currentActionQueueFilter !== "All"
                                                        ? currentActionQueueFilter
                                        : currentStatusFilter;
                                                table_tab.append(`
                                <div class="col-12 text-center py-5">
                                                        <h5 class="text-muted mb-1">No rooms found</h5>
                                <p class="text-muted small mb-0">No room matches the current ${activeFilter} filter.</p>
                                </div>
                                `);
                                                }
                                                if (typeof ensureDashboardRoomSelection   === "functio n ") {
                                                ensureDashboardRoomSelection();
                                                }
                                                // Handle section tabs (unchanged)
                                                Object.values(table_sections).forEach((section) => {
                                                const sectionId = section.TYPE_NAME.toLowerCase().replace(/\s+/g, "");
                                                const sectionName = section.TYPE_NAME;
                                                let table_tab_section = $(`#${sectionId}_table_tab`);
                                                table_tab_section.empty();
                                                let filter_data = filterTablesBySection(sectionName);
                                                        if (filter_data.length > 0) {
                                                        filter_data.forEach((table) => {
                                                                table_tab_section.append(generateTableCard(table));
                                                                });
                                                        } else {
                                                table_tab_section.append(`
                                                <div class="col-12 text-center py-5">
                                                <h5 class="text-muted">No tables found</h5>
                                                </div>
                                                `);
                                                }
                                                });
                                                };
                                                const load_today_bookings = () => {
                                                const today_tab = $("#todayBook_table_tab");
                                                today_tab.empty();
                                                const todayBookings = (
                                                currentArrivalListMode === "noshow"
                                                ? filterNoShowCandidates()
                                                : filterTodayBookings()
                                                ).filter((table) => matchesDashboardSearch(table));
                                                        if (currentArrivalListMode === "noshow") {
                                                                $("#today_arrivals_title").text("No-Show Review");
                                                                $("#today_arrivals_subtitle").text(
                                                "Arrivals on or before today that are still not checked in.",
                                                );
                                                $("#btn_show_today_arrivals").removeClass("d-none");
                                                } else {
                                                        $("#today_arrivals_title").text("Today's Arrivals");
                                                        $("#today_arrivals_subtitle").text(
                                                                "Bookings arriving today and waiting for allocation/check-in.",
                                                        );
                                                $("#btn_show_today_arrivals").addClass("d-none");
                                                }

                                                if (todayBookings.length === 0) {
                                                today_tab.append(`
                                                <div class="col-12 text-center">
                                                <p class="text-muted">${currentArrivalListMode === "noshow" ? "No no-show review pending" : "No bookings for today"}</p>
                                                        </div>
                                `);
                                                        return;
                                                        }

                                                        todayBookings.forEach((table) => {
                                                today_tab.append(generateBookingCard(table));
                                                });
                                                };
                                                const isBookingPendingArrival = (table) => {
                                                const bookingStatus = (table.STATUS || "").trim();
                                                const roomStatus = (table.CURRENT_ROOM_STATUS || "").trim();
                                                return (
                                                        !["CheckedIn", "Occupied", "CheckedOut", "Cancelled", "NoShow"].includes(
                                                bookingStatus,
                                                                ) &&
                                                        !["CheckedIn", "Occupied", "CheckedOut", "Cancelled", "NoShow"].includes(
                                                roomStatus,
                                                )
                                                );
                                                };
                                                        const filterTodayBookings = () => {
                                                const today = getTodayDate();
                                                return bookingMaster.filter((table) => {
                                                        if (!table.CHECK_IN_DATE) return false;
                                                        // Handle datetime also
                                                        const checkinDateStr = table.CHECK_IN_DATE.split(" ")[0];
                                                        const isToday = checkinDateStr === today;
                                                        const isPending = isBookingPendingArrival(table);
                                                        return isToday && isPending;
                                                        });
                                                        };
                                                        const filterNoShowCandidates = () => {
                                                const today = getTodayDate();
                                                return bookingMaster.filter((table) => {
                                                if (!table.CHECK_IN_DATE) return false;                                                  const checkinDateStr = table.CHECK_IN_DATE.split(" ")[0];
                                                        return checkinDateStr <= today && isBookingPendingArrival(table);
                                                                });
                                                                };
                                                                window.showNoShowReview = () => {
                                                currentArrivalListMode = "noshow";
                                                load_today_bookings();                                                 showDashboardSection("todayBook_table_tab");
                                                };
                                                window.showTodayArrivals = (resetSearch = false) => {
                                                    if (resetSearch) {
                                                        clearDashboardSearch();
                                                        all_table_tab_setup();
                                                    }
                                                    currentArrivalListMode = "today";
                                                    load_today_bookings();
                                                    showDashboardSection("todayBook_table_tab");
                                                };
                                                const load_today_checkout = () => {
                                                const today_tab = $("#todaycheckout_table_tab");
                                                today_tab.empty();
                                                const todayBookings = filterTodaycheckout();
                                                if (todayBookings.length === 0) {
                                                today_tab.append(`
                                <div class="col-12 text-center">
                                                <p class="text-muted">No Checkout for today</p>
                                                </div>
                                                `);
                                                return;
                                                }

                                                todayBookings.forEach((table) => {
                                                today_tab.append(generateCheckoutCard(table));
                                                });
                                                };
                                                const filterTodaycheckout = () => {
                                                const today = getTodayDate();
                                                return checkoutMaster.filter((table) => {
                                                const checkoutDateValue =
                                                table.BOOKING_CHECK_OUT_DATE || table.CHECK_OUT_DATE || "";
                                                if (!checkoutDateValue) return false;
                                                // Handle datetime also
                                                const checkoutDateStr = checkoutDateValue.split(" ")[0];
                                                const isToday = checkoutDateStr === today;
                                                const checkoutStatus = (
                                                table.HBR_STATUS ||
                                                table.BOOKING_STATUS ||
                                                table.STATUS ||
                                                        ""
                                                ).trim();
                                                const isVisible = ["Reserved", "Booked", "CheckedIn", "Occupied"].includes(
                                                checkoutStatus,
                                                );
                                                return isToday && isVisible;
                                                });
                                                        };
                                                const getTodayDate = () => {
                                                        const d = new Date();
                                                        const year = d.getFullYear();
                                                const month = String(d.getMonth() + 1).padStart(2, "0");
                                                        const day = String(d.getDate()).padStart(2, "0");
                                                return `${year}-${month}-${day}`;
                                                };
                                                const formatHotelAmount = (amount) => {
                                                const value = parseFloat(amount) || 0;                                                 return "₹" + value.toFixed(2);
                                                };
                                                const parseHotelAmount = (amount) => {
                                                if (amount === null || amount === undefined) return 0;
                                                const value = parseFloat(String(amount).replace(/[^0-9.-]/g, ""));
                                                return isNaN(value) ? 0 : value;
                                                };
                                                const getDashboardRoomId = (row) =>
                                                parseInt((row && (row.ROOM_ID || row.ID)) || 0);
                                                const getDashboardBookingId = (row) =>
                                                parseInt((row && (row.CURRENT_BOOKING_ID || row.BOOKING_ID)) || 0);
                                                const getDashboardBookingRoomId = (row) =>
                                                parseInt(
                                                (row &&
                                                (row.CURRENT_BOOKING_ROOM_ID ||
                                                        row.BOOKING_ROOM_ID ||
                                                (row.BOOKING_ID ? row.ID : 0))) ||
                                                                0,
                                                                ); // Standardized 7 Room Statuses + 4 Booking Statuses
                                                const statusColors = {
                                                // Room Statuses (HOTEL_ROOMS table)
                                                Available: "bg-success",
                                                Reserved: "bg-info",
                                                Booked: "bg-warning",
                                                CheckedIn: "bg-primary",
                                                Occupied: "bg-primary",
                                                CheckedOut: "bg-orange",
                                                Dirty: "bg-orange",
                                                // Booking Statuses (HOTEL_BOOKING_ROOMS table)                                 "Cancelled": "bg-secondary"
                                                };
                                                const getDashboardRoomFlags = (table) => {
                                                const status = getDashboardEffectiveRoomStatus(table);
                                                const today = getTodayDate();
                                                        const checkoutDate = getRoomCheckoutDate(table);
                                                        const checkinDate = getRoomCheckinDate(table);
                                                const balance = roomBalanceAmount(table);
                                                let flags = [];
                                                if (["Reserved", "Booked"].includes(status) && checkinDate === today) {
                                                flags.push({ label: "Arrival Today", cls: "bg-soft-info text-info" });
                                                        }
                                                if (["CheckedIn", "Occupied"].includes(status)) {
                                                flags.push({ label: "In-house", cls: "bg-soft-primary text-primary" });
                                                }
                                                if (balance > 0 && activeBookingRoomStatuses.includes(status)) {
                                                flags.push({
                                                label: "Due " + formatHotelAmount(balance),
                                                cls: "bg-soft-danger text-danger",
                                                });
                                                }
                                                        if (checkoutDate === today && activeBookingRoomStatuses.includes(status)) {
                                                        flags.push({
                                                        label: "Checkout Today",
                                                cls: "bg-soft-warning text-warning",
                                                });
                                                }
                                                if (
                                                ["CheckedIn", "Occupied"].includes(status) &&
                                                checkoutDate &&
                                                checkoutDate < today                                                         ) {
                                                flags.push({ label: "Overdue", cls: "bg-danger text-white" });
                                                }
                                                if (["CheckedOut", "Dirty"].includes(status)) {
                                                flags.push({
                                                label: "Needs Cleaning",
                                                cls: "bg-soft-warning text-warning",
                                                });                                                 }

                                                return flags
                                                .map(
                                                (flag) =>
                                                `<span class="badge ${flag.cls} border-0 me-1 mb-1">${flag.label}</span>`,
                                                                )
                                                        .join("");
                                                };
                                                const generateTableCard = (table) => {
                                                const roomId = getDashboardRoomId(table);
                                                        const bookingId = getDashboardBookingId(table);
                                                const bookingRoomId = getDashboardBookingRoomId(table);
                                                const statusText = getDashboardEffectiveRoomStatus(table);
                                                        const badgeColor = statusColors[statusText] || "bg-light text-dark";
                                                const roomBookingAmount = parseHotelAmount(table.ROOM_BOOKING_AMOUNT || 0);
                                                const bookingTotal = parseHotelAmount(
                                                table.BOOKING_TOTAL_AMOUNT || roomBookingAmount || 0,
                                                );
                                                const bookingPaid = parseHotelAmount(table.BOOKING_PAID_AMOUNT || 0);
                                                const bookingBalance = parseHotelAmount(
                                                table.BOOKING_BALANCE_AMOUNT || Math.max(bookingTotal - bookingPaid, 0),
                                                );
                                                const flagHtml = getDashboardRoomFlags(table);
                                                        // Icons map based on status
                                                        const statusIcon =
                                                {
                                                        Available: "ti-check",
                                                                                Booked: "ti-calendar",
                                                                Reserved: "ti-bookmark",
                                                CheckedIn: "ti-user-check",
                                                Occupied: "ti-user",
                                                        CheckedOut: "ti-logout",
                                                        Dirty: "ti-trash",
                                                        }[statusText] || "ti-bed";
                                                const isAvailable = statusText === "Available";
                                                const isReserved = ["Booked", "Reserved"].includes(statusText);
                                                const isInHouse = ["CheckedIn", "Occupied"].includes(statusText);
                                                const isOccupied = isReserved || isInHouse;
                                                const isCleaning = ["CheckedOut", "Dirty"].includes(statusText);
                                                const billingSummary = isOccupied
                                                ? `<div class="bg-light rounded p-2  small">                                         <div class="d-flex justify-content-between"><span class="text-muted">Room Amount</span><strong>${formatHotelAmount(roomBookingAmount || bookingTotal)}</strong></div>
                                                <div class="d-flex justify-content-between"><span class="text-muted">Paid</span><strong class="text-success">${formatHotelAmount(bookingPaid)}</strong></div>
                                                <div class="d-flex justify-content-between"><span class="text-muted">Due</span><strong class="${bookingBalance > 0 ? "text-danger" : "text-success"}">${formatHotelAmount(bookingBalance)}</strong></div>
                                                </div>`
                                                        : "";
                                                        const primaryButton = isAvailable
                                                                ? hotelCan("direct", "create")
                                                ? `<button class="btn btn-sm btn-success w-100" onclick="quickBookRoom(${table.ID})" title="Book or check in this room">
                                                <i class="fa fa-sign-in-alt me-1"></i> Book / Check-In
                                                </button>`
                                                : ""
                                                : isOccupied
                                                ? `<div class="d-flex gap-2 w-100">
                                                        ${hotelCan("folio", "read") ? `<button class="btn btn-sm btn-primary flex-fill" onclick="window.openFolioModalFromDash(${roomId}, ${bookingId})"><i class="fa fa-file-invoice-dollar me-1"></i> Folio</button>` : ""}
                                                ${
                                                isInHouse
                                                        ? hotelCan("checkinCheckout", "update")
                                                ? `<button class="btn btn-sm btn-danger flex-fill" onclick="processCheckOut(${roomId}, ${bookingId})"><i class="fa fa-sign-out-alt me-1"></i> Check-Out</button>`
                                                : ""
                                                : hotelCan("checkinCheckout", "update")
                                                        ? `<button class="btn btn-sm btn-success flex-fill" onclick="checkInBookedRoom(${roomId}, ${bookingId})"><i class="fa fa-sign-in-alt me-1"></i> Check-In</button>`
                                                        : ""
                                                        }
                                        </div>`
                                                        : isCleaning
                                                        ? hotelCan("housekeeping", "update")
                                                        ? `<button class="btn btn-sm btn-info text-white w-100" onclick="markRoomCleanFromDash(${table.ID})">
                    <i class="fa fa-broom me-1"></i> Mark Available
                                        </button>`
                                                        : ""
                                                : hotelCan("rooms", "update")
                                                        ? `<button class="btn btn-sm btn-dark w-100" onclick="changeRoomStatus(${table.ID})">
                    <i class="fa fa-exchange-alt me-1"></i> Change Status
                                </button>`
                                                        : "";
                                                        return `
                                <div class="col-sm-4 col-md-4 col-lg-4 col-xl-4 col-xxl-3">
            <div class="product-info card mb-0 shadow-sm border position-relative dashboard-room-card"
                 data-room-id="${roomId}"
                 tabindex="0"
                                                        onclick="setDashboardSelectedRoom(${roomId}, false)"
                                                        oncontextmenu="showRoomContextMenu(event, ${roomId}, '${statusText}', '${table.ROOM_NAME}', ${bookingId}, ${bookingRoomId})">
                 
                 <!-- Visual Status Indicator -->
                                                        <div class="room-status-indicator indicator-${statusText}" title="Status: ${statusText}"></div>
                                                        <button type="button"
                                                        class="btn btn-sm btn-light border position-absolute top-0 end-0 m-2 dashboard-actions-btn"
                         title="Room actions"
                                                        onclick="event.stopPropagation(); showRoomContextMenu(event, ${roomId}, '${statusText}', '${table.ROOM_NAME}', ${bookingId}, ${bookingRoomId})">
                     <i class="ti ti-dots-vertical me-1"></i> Actions
                                                        </button>

                                                        <h6 class="cat-name text-primary mb-1 ps-3" style="font-size: 0.8rem;">
                    <i class="fa fa-bed me-1"></i> ${[table.TYPE, table.CATEGORY, table.BED_TYPE].filter(Boolean).join(' | ')}
                </h6>
                <h5 class="product-name fw-bold">
                                                        <a href="javascript:void(0);">${table.ROOM_NAME}</a>
                </h5>

                <div class="d-flex align-items-center justify-content-between price ">
                    <p class="text-muted mb-0">${table.BASE_RATE}</p>
                                                <span class="badge ${badgeColor} text-white">
                        <i class="ti ${statusIcon} me-1"></i> ${statusText}
                    </span>
                </div>

                <div class="dashboard-room-flags mb-2">${flagHtml}</div>

                ${billingSummary}

                <div class="d-flex gap-2">
                    ${primaryButton}
                    <button class="btn btn-sm btn-info w-50" onclick="event.stopPropagation(); window.viewRoomDetails(${roomId})">
                        <i class="fa fa-info-circle me-1"></i> Details
                    </button>
                </div>
            </div>
                                </div>`;
                                                };
                                                // pending booking table

                                                const customerCache = {};
                                                const generateBookingCard = (table) => {
                                                const checkInDate = table.CHECK_IN_DATE
                                                        ? table.CHECK_IN_DATE.split(" ")[0].split("-").reverse().join("-")
                                                        : "N/A";
                                                const checkInDateRaw = table.CHECK_IN_DATE
                                                          ? table.CHECK_IN_DATE.split(" ")[0]
                                                        : "";
                                                const todayDate = getTodayDate();
                                                const isNoShowCandidate =
                                                        checkInDateRaw &&
                                                        checkInDateRaw <= todayDate &&
                                                        isBookingPendingArrival(table);
                                                const isPastArrival = checkInDateRaw && checkInDateRaw < todayDate;
                                                const allocatedCount = parseInt(table.ALLOCATED_ROOM_COUNT || 0, 10);
                                                const currentRoomId = parseInt(table.CURRENT_ROOM_ID || 0, 10);
                                                const currentRoomNumber = table.CURRENT_ROOM_NUMBER || "";
                                                const currentRoomStatus = (
                                                table.CURRENT_ROOM_STATUS ||
                                                table.STATUS ||
                                                        ""
                                                ).trim();
                                                const hasAllocatedRoom = allocatedCount > 0 && currentRoomId > 0;
                                                const allocationBadge = hasAllocatedRoom
                                                ? `<span class="badge bg-light text-dark border">Room ${currentRoomNumber || currentRoomId} - ${currentRoomStatus || "Allocated"}</span>`
                                                : `<span class="badge bg-warning text-dark">Room not allocated</span>`; 
                                                const primaryAction = hasAllocatedRoom
                                                ? hotelCan("checkinCheckout", "update")
                                                        ? `<button class="btn btn-sm btn-success flex-fill" onclick="checkInBookedRoom(${currentRoomId}, ${table.ID})">
                    <i class="fa fa-sign-in-alt me-1"></i> Check-In
                                                        </button>`
                                                : "" 
                                                        : hotelCan("allocation", "create") || hotelCan("allocation", "update")
                                                        ? `<button class="btn btn-sm btn-success flex-fill" onclick="allotRoom(${table.ID})">
                                                        <i class="fa fa-calendar-check me-1"></i> Allocate Room
                </button>`
                                                        : "";
                                                const detailsAction = hasAllocatedRoom
                                                        ? `<button class="btn btn-sm btn-info flex-fill" onclick="window.loadBookedDetails(${currentRoomId})">
                    <i class="fa fa-info-circle me-1"></i> Details
                </button>`
                                                        : "";
                                                return `
        <div class="col-sm-4 col-md-4 col-lg-4 col-xl-4 col-xxl-3">
            <div class="product-info card mb-0 shadow-sm border position-relative ${isPastArrival ? "border-danger" : ""}">

                <div class="position-absolute top-0 end-0 m-2 d-flex gap-2">

               <!-- 📞 Call icon -->
               <span class="text-success phone-click"
                     style="cursor:pointer"
                     data-customer-id="${table.CUSTOMER_ID}"
                     data-bs-toggle="popover"
                     data-bs-placement="top"
                     data-bs-trigger="manual"
                     data-bs-content="Loading...">
                   <i class="fas fa-phone-alt fs-20"></i>
               </span>


            <span class="text-primary booking-info"
                          style="cursor:pointer"
                          data-booking-id="${table.ID}"
                          data-bs-toggle="popover"
                          data-bs-placement="top"
                          data-bs-trigger="manual"
                          data-bs-html="true">
                        <i class="fas fa-info-circle fs-20"></i>
                    </span>

           </div>

                <h6 class="cat-name text-primary mb-1">
                    <i class="fas fa-barcode me-1"></i> ${table.BOOKING_CODE}
                </h6>

                <h5 class="product-name fw-bold ">
                    ${table.CUSTOMER_NAME}
                </h5>

                <div class="d-flex align-items-center justify-content-between ">
                    <p class="text-muted mb-0">Check-in:</p>
                    <span class="badge bg-info text-white">${checkInDate}</span>
                </div>
                ${
                                isNoShowCandidate
                                ? `
                    <div class="alert ${isPastArrival ? "alert-danger" : "alert-warning"} py-2 px-3  small">
                        <i class="ti ti-alert-triangle me-1"></i>
                        ${isPastArrival ? "Past arrival not checked in. Review as no-show." : "Arrival due today. Mark no-show only if guest will not arrive."}
                    </div>
                `
                                    : ""
                                    }
                <div class="">${allocationBadge}</div>

                <div class="d-flex gap-2">
                    ${primaryAction}
                    ${detailsAction}
                    ${
                                    hotelCan("cancelNoShow", "create")
                                    ? `<button class="btn btn-sm ${isNoShowCandidate ? "btn-danger" : "btn-outline-danger"} flex-fill" onclick="markBookingNoShow(${table.ID})">
                        <i class="fa fa-user-slash me-1"></i> No-Show
                    </button>`
                                    : ""
                                    }
                    ${
                                    hotelCan("cancelNoShow", "delete")
                                    ? `<button class="btn btn-sm btn-danger flex-fill" onclick="cancelReservation(${table.ID})">
                        <i class="fa fa-times-circle me-1"></i> Cancel Reservation
                    </button>`
                                    : ""
                                    }
                </div>

            </div>
        </div>`;
                            };

                            const fetchCustomerData  =  (customerId,  onSuccess)  =>  {
                            // ✅ Already fetched → reuse
                            if  (customerCache[customerId]) {
                            onSuccess(customerCache[customerId]);
                            return;
                            }

                            $.ajax({
                            url: `/api/customer/get_id/${customerId}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: '<?= Session::getCompanyId() ?>',
                                            uid: '<?= Session::getAppUserId() ?>',
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            const json = typeof resp === "string" ? JSON.parse(resp) : resp;
                            if (parseInt(json.SUCCESS) !== 1 || !json.RS) {
                            toastr.error("Customer not found");
                            return;
                            }

                            let phone = json.RS.MOBILE_NUMBER || json.RS.PHONE || "";
                            if (!phone) {
                            toastr.error("Customer mobile missing");
                            return;
                            }

                            // Normalize number
                            phone = phone.replace(/\D/g, "");
                            if (phone.length === 10) phone = "91" + phone;
                            // ✅ Cache once
                            customerCache[customerId] = {
                            MOBILE: phone,
                                    DATA: json.RS,
                            };
                            onSuccess(customerCache[customerId]);
                            },
                                    error: () => {
                            toastr.error("Customer fetch failed");
                            },
                            });
                            };
                            $(document).on("click", ".phone-click", function () {
                            const el = this;
                            const customerId = el.dataset.customerId;
                            if (!customerId) {
                            return;
                            }
                            const popover = bootstrap.Popover.getOrCreateInstance(el);
                            fetchCustomerData(customerId, (customer) => {
                            const content = `📞 ${customer.MOBILE}`;
                            popover.setContent({
                            ".popover-body": content,
                            });
                            popover.show();
                            });
                            });
                            window.markBookingNoShow = (bookingId) => {
                            if (!hotelCan("cancelNoShow", "create")) return hotelPermissionDenied();
                            const booking = bookingMaster.find(
                                    (item) => parseInt(item.ID) === parseInt(bookingId),
                                    );
                            if (!booking) {
                            toastr.error("Booking not found.");
                            return;
                            }

                            const defaultReason = "Guest did not arrive on arrival date.";
                            const allocatedCount = parseInt(booking.ALLOCATED_ROOM_COUNT || 0, 10);
                            const roomLabel = booking.CURRENT_ROOM_NUMBER
                                    ? "Room " + booking.CURRENT_ROOM_NUMBER
                                    : allocatedCount > 0
                                    ? allocatedCount + " allocated room(s)"
                                    : "No allocated room";
                            const submitNoShow = (reason, policy, amount) => {
                            reason = $.trim(reason || defaultReason);
                            policy = policy || "no_charge";
                            amount = parseHotelAmount(amount || 0);
                            if (!reason) {
                            toastr.warning("No-show reason is required.");
                            return;
                            }
                            if (policy === "manual" && amount <= 0) {
                            toastr.warning("Manual no-show charge must be greater than zero.");
                            return;
                            }

                            $.ajax({
                            url: "/api/bookings/MarkNoShow",
                                    type: "POST",
                                    data: {
                                    BOOKING_ID: bookingId,
                                            NO_SHOW_REASON: reason,
                                            NO_SHOW_POLICY: policy,
                                            NO_SHOW_AMOUNT: amount,
                                    },
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            const json = typeof resp === "string" ? JSON.parse(resp) : resp;
                            if (parseInt(json.SUCCESS) > 0) {
                            toastr.success(json.SUB_MESSAGE || json.MESSAGE || "No-show marked.");
                            refreshAllDashboardData();
                            } else {
                            toastr.error(
                                    json.SUB_MESSAGE || json.MESSAGE || "Could not mark no-show.",
                                    );
                            }
                            },
                                    error: () => {
                            toastr.error("Could not mark no-show.");
                            },
                            });
                            };
                            if (typeof Swal !== "undefined") {
                            Swal.fire({
                            title: "Mark No-Show?",
                                    html: `<div class="text-start small">
                        <div class="fw-semibold mb-1">${booking.BOOKING_CODE || ""} - ${booking.CUSTOMER_NAME || "Guest"}</div>
                        <div class="alert alert-warning py-2 px-3 ">
                            <div><strong>${roomLabel}</strong></div>
                            <div>Booking will become <strong>NoShow</strong>.</div>
                            <div>Linked room stay rows will be cancelled and allocated rooms will be recalculated/released.</div>
                        </div>
                        <label class="form-label fw-semibold">Charge rule</label>
                        <select class="form-select mb-2" id="no_show_policy">
                            <option value="no_charge">No charge</option>
                            <option value="keep_advance">Keep advance paid</option>
                            <option value="one_night">Charge one night</option>
                            <option value="manual">Manual charge</option>
                        </select>
                        <input type="number" step="0.01" class="form-control mb-2 d-none" id="no_show_amount" placeholder="Manual charge amount">
                        <label class="form-label fw-semibold">Reason</label>
                        <textarea class="form-control" id="no_show_reason" rows="3">${defaultReason}</textarea>
                    </div>`,
                                    icon: "warning",
                                    showCancelButton: true,
                                    confirmButtonText: "Mark No-Show",
                                    cancelButtonText: "Cancel",
                                    didOpen: () => {
                            $("#no_show_policy").on("change", function () {
                            if ($(this).val() === "manual") {
                            $("#no_show_amount").removeClass("d-none").focus();
                            } else {
                            $("#no_show_amount").addClass("d-none");
                            }
                            });
                            },
                                    preConfirm: () => {
                            const policy = $("#no_show_policy").val() || "no_charge";
                            const amount = parseHotelAmount($("#no_show_amount").val());
                            const reason = $.trim($("#no_show_reason").val() || "");
                            if (!reason) {
                            Swal.showValidationMessage("No-show reason is required.");
                            return false;
                            }
                            if (policy === "manual" && amount <= 0) {
                            Swal.showValidationMessage(
                                    "Manual no-show charge must be greater than zero.",
                                    );
                            return false;
                            }
                            return { reason: reason, policy: policy, amount: amount };
                            },
                            }).then((result) => {
                            if (result.isConfirmed) {
                            submitNoShow(
                                    result.value.reason,
                                    result.value.policy,
                                    result.value.amount,
                                    );
                            }
                            });
                            return;
                            }

                            const reason = prompt("No-show reason", defaultReason);
                            if (reason !== null) {
                            submitNoShow(reason, "no_charge", 0);
                            }
                            };
                            $(document).on("click", ".booking-info", function (e) {
                            e.preventDefault();
                            const el = this;
                            const bookingId = el.dataset.bookingId;
                            const booking = bookingMaster.find((b) => b.ID == bookingId);
                            if (!booking) {
                            toastr.error("Booking data not found");
                            return;
                            }

                            const content = `
            <div style="font-size: 13px; min-width: 180px; color: #333;">
                <div class="d-flex justify-content-between border-bottom pb-1 mb-1">
                    <span class="text-muted">Preference:</span>
                    <span class="fw-bold">${booking.ROOM_PREFERENCE || "N/A"}</span>
                </div>
                <div class="d-flex justify-content-between border-bottom pb-1 mb-1">
                    <span class="text-muted">Extra Beds:</span>
                    <span>${booking.EXTRA_BEDS || 0}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Total Pax:</span>
                    <span class="fw-bold">${booking.TOTAL_PAX || 0}</span>
                </div>
            </div>
        `;
                            let popover = bootstrap.Popover.getInstance(el);
                            if (!popover) {
                            popover = new bootstrap.Popover(el, {
                            content: content,
                                    html: true,
                                    sanitize: false,
                                    container: "body",
                                    trigger: "manual",
                                    placement: "top",
                            });
                            } else {
                            popover.setContent({ ".popover-body": content });
                            }

                            $('[data-bs-toggle="popover"]')
                                    .not(el)
                                    .each(function () {
                                    const instance = bootstrap.Popover.getInstance(this);
                                    if (instance) instance.hide();
                                    });
                            popover.show();
                            });
                            // Close any open popovers when clicking anywhere outside the popover icon
                            $(document).on("click", function (e) {
                            if (!$(e.target).closest(".booking-info, .phone-click, .popover").length) {
                            $('[data-bs-toggle="popover"]').each(function () {
                            const instance = bootstrap.Popover.getInstance(this);
                            if (instance) instance.hide();
                            });
                            }
                            });
                            //    const generateBookingCard = (table) => {
                            //    const checkInDate = table.CHECK_IN_DATE
                            //        ? table.CHECK_IN_DATE.split(" ")[0].split("-").reverse().join("-")
                            //        : "N/A";
                            //
                            //    const phoneNumber = table.PHONE || table.CUSTOMER_PHONE || table.MOBILE || '';
                            //
                            //    return `
                            //    <div class="col-sm-4 col-md-4 col-lg-4 col-xl-4 col-xxl-3">
                            //        <div class="product-info card mb-0 shadow-sm border position-relative">
                            //            <a href="tel:${phoneNumber}" class="position-absolute top-0 end-0 m-2 text-success"
                            //               data-bs-toggle="tooltip"
                            //               data-bs-placement="top"
                            //               title="Call ${table.CUSTOMER_NAME}">
                            //                <i class="fas fa-phone-alt fs-20"></i>
                            //            </a>
                            //
                            //            <h6 class="cat-name text-primary mb-1">
                            //                <i class="fas fa-barcode me-1"></i> ${table.BOOKING_CODE}
                            //            </h6>
                            //            <h5 class="product-name fw-bold ">
                            //                <a href="javascript:void(0);">${table.CUSTOMER_NAME}</a>
                            //            </h5>
                            //            <div class="d-flex align-items-center justify-content-between price ">
                            //                <p class="text-muted mb-0">Check-in:</p>
                            //                <span class="badge bg-info text-white">
                            //                    ${checkInDate}
                            //                </span>
                            //            </div>
                            //            <div class="d-flex gap-2">
                            //                <button class="btn btn-sm btn-success w-50" onclick="allotRoom(${table.ID})">
                            //                    <i class="fa fa-calendar-check me-1"></i> Allot Room
                            //                </button>
                            //                <button class="btn btn-sm btn-danger w-50" onclick="cancelReservation(${table.ID})">
                            //                    <i class="fa fa-times-circle me-1"></i> Cancel Reservation
                            //                </button>
                            //            </div>
                            //        </div>
                            //    </div>`;
                            //};

                            const generateCheckoutCard = (table) => {
                            const checkoutDateValue =
                                    table.BOOKING_CHECK_OUT_DATE || table.CHECK_OUT_DATE || "";
                            const checkOutDate = checkoutDateValue
                                    ? checkoutDateValue.split(" ")[0].split("-").reverse().join("-")
                                    : "N/A";
                            const statusText =
                                    table.HBR_STATUS?.trim() ||
                                    table.BOOKING_STATUS?.trim() ||
                                    table.STATUS?.trim() ||
                                    "N/A";
                            const badgeColor = statusColors[statusText] || "bg-orange";
                            const totalAmount = parseFloat(
                                    table.BOOKING_TOTAL_AMOUNT || table.TOTAL_AMOUNT || 0,
                                    );
                            const paidAmount = parseFloat(
                                    table.BOOKING_PAID_AMOUNT || table.ADVANCE_PAID || 0,
                                    );
                            const balanceAmount = parseFloat(
                                    table.BOOKING_BALANCE_AMOUNT ||
                                    table.BALANCE_AMOUNT ||
                                    Math.max(totalAmount - paidAmount, 0),
                                    );
                            const bookingId = getDashboardBookingId(table);
                            const bookingRoomId = getDashboardBookingRoomId(table);
                            const roomId = getDashboardRoomId(table);
                            const billType = statusText === "CheckedOut" ? "final" : "preview";
                            const billButton = `<a href="/hmbooking/invoice/${bookingId}/${billType}" target="_blank" class="btn btn-sm btn-dark flex-fill">
                        <i class="fa fa-print me-1"></i> ${billType === "final" ? "Final Bill" : "Preview Bill"}
                    </a>`;
                            const collectButton = hotelCan("payments", "create")
                                    ? `<button class="btn btn-sm btn-success flex-fill" onclick="window.openFolioModalFromDash(${roomId}, ${bookingId}, 'collect')">
                        <i class="fa fa-wallet me-1"></i> ${balanceAmount > 0 ? "Collect" : "Payment"}
                    </button>`
                                    : "";
                            // Conditional button based on status
                            const buttons =
                                    statusText === "CheckedOut"
                                    ? `<div class="d-flex gap-2">
                    ${collectButton}
                    ${billButton}
               </div>`
                                    : `<div class="d-flex gap-2 flex-wrap">
                    ${collectButton}
                    ${billButton}
                    ${
                                    hotelCan("checkinCheckout", "update")
                                    ? `<button class="btn btn-sm btn-danger flex-fill" onclick="processCheckOut(${roomId}, ${bookingId})">
                        <i class="fa fa-sign-out-alt me-1"></i> Check-Out
                    </button>`
                                    : ""
                                    }
                    ${
                                    hotelCan("extendStay", "create") ||
                                    hotelCan("extendStay", "update")
                                    ? `<button class="btn btn-sm btn-info flex-fill" onclick="extendStay(${bookingRoomId})">
                        <i class="fa fa-clock me-1"></i> Extend Stay
                    </button>`
                                    : ""
                                    }
               </div>`;
                            return `
        <div class="col-sm-4 col-md-4 col-lg-4 col-xl-4 col-xxl-3">
            <div class="product-info card mb-0 shadow-sm border position-relative">
                <span class="badge ${badgeColor} text-white position-absolute top-0 end-0 m-2">
                    ${statusText}
                </span>
                <h6 class="cat-name text-primary mb-1">
                    <i class="fas fa-barcode me-1"></i> ${table.ROOM_NUMBER}
                </h6>
                <h5 class="product-name fw-bold ">
                    <a href="javascript:void(0);">${table.ROOM_TYPE}</a>
                </h5>
                 <h7 class="product-name fw-bold mb-0">
                    ${table.FULL_NAME}
                </h7>
                <div class="d-flex align-items-center justify-content-between price ">
                    <p class="text-muted mb-0">Check-Out:</p>
                    <span class="badge bg-info text-white">
                        ${checkOutDate}
                    </span>
                </div>
                <div class="bg-light rounded p-2  small">
                    <div class="d-flex justify-content-between"><span class="text-muted">Total</span><strong>${formatHotelAmount(totalAmount)}</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Paid</span><strong class="text-success">${formatHotelAmount(paidAmount)}</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Due</span><strong class="${balanceAmount > 0 ? "text-danger" : "text-success"}">${formatHotelAmount(balanceAmount)}</strong></div>
                </div>
                ${buttons}
            </div>
        </div>`;
                            };
                            const initTooltips = () => {
                            document
                                    .querySelectorAll('[data-bs-toggle="tooltip"]')
                                    .forEach((el) => new bootstrap.Tooltip(el));
                            };
                            const filterTablesBySection = (sectionName) => {
                            return tableMaster.filter((table) => table.SECTION === sectionName);
                            };
                            const manage_table_sidebar_setup = () => {
                            if (tableMaster) {
                            let table = $("#manage_datatable").DataTable();
                            table.clear();
                            for (let i = 0; i < tableMaster.length; i++) {
                            let data = tableMaster[i];
                            let newRow = [
                                    i + 1,
                                    data.TABLE_NAME,
                                    data.SECTION,
                                    data.SEATING_CAPACITY,
                                    `<a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown">
                            <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                       </a>
                        <ul class="dropdown-menu">
                            <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_table(${data.ID})">Update Table</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item confirm-text">Delete Table</a></li>
                        </ul>`,
                            ];
                            table.row.add(newRow).draw().node();
                            table.cell(i, 0).nodes().to$().addClass("text-center");
                            table.cell(i, 3).nodes().to$().addClass("text-end");
                            table.cell(i, 4).nodes().to$().addClass("text-center");
                            }
                            table.draw();
                            }
                            };
                            // --- DASHBOARD IMPROVEMENTS ---

                            // 1. Filter Logic
                            let currentStatusFilter = "All";
                            let currentSearchQuery = "";
                            let currentActionQueueFilter = "All";
                            const dashboardActionFilters = [
                                    "Due",
                                    "Dirty",
                                    "CheckoutToday",
                                    "Overdue",
                                    "InHouse",
                            ];
                            const setRoomFilterButtonActive = (filter) => {
                            $("#roomStatusFilter button").removeClass("active");
                            const selectedButton = $(
                                    '#roomStatusFilter button[data-filter="' + filter + '"]',
                                    );
                            if (selectedButton.length) {
                            selectedButton.addClass("active");
                            } else {
                            $('#roomStatusFilter button[data-filter="All"]').addClass("active");
                            }
                            };
                            $("#roomStatusFilter button").on("click", function () {
                            const selectedFilter = $(this).data("filter") || "All";
                            setRoomFilterButtonActive(selectedFilter);
                            if (dashboardActionFilters.indexOf(selectedFilter) >= 0) {
                            currentActionQueueFilter = selectedFilter;
                            currentStatusFilter = "All";
                            } else {
                            currentStatusFilter = selectedFilter;
                            currentActionQueueFilter = "All";
                            }
                            all_table_tab_setup();
                            });
                            $("#roomSearchInput").on("keyup", function () {
                            currentSearchQuery = $(this).val().toLowerCase();
                            load_today_bookings();
                            all_table_tab_setup();
                            });
                            $("#roomTypeFilter, #roomCategoryFilter, #roomBedTypeFilter").on("change", function () {
                            all_table_tab_setup();
                            });
                            // 2. Auto-Refresh Logic
                            let autoRefreshInterval;
                            $("#autoRefreshToggle").on("change", function () {
                            if ($(this).is(":checked")) {
                            startAutoRefresh();
                            toastr.info("Auto-refresh enabled");
                            } else {
                            stopAutoRefresh();
                            toastr.info("Auto-refresh disabled");
                            }
                            });
                            const startAutoRefresh = () => {
                            autoRefreshInterval = setInterval(() => {
                            refreshAllDashboardData();
                            }, 60000); // 60 seconds (Reduced frequency to lower server load)
                            };
                            const stopAutoRefresh = () => {
                            clearInterval(autoRefreshInterval);
                            };
                            const markRoomCleanFromDash = async (roomId) => {
                            if (!hotelCan("housekeeping", "update")) return hotelPermissionDenied();
                            const result = await Swal.fire({
                                title: "Mark this room as Available?",
                                icon: "question",
                                showCancelButton: true,
                                focusCancel: true,
                                confirmButtonText: "Mark Available",
                                cancelButtonText: "Cancel",
                            });
                            if (!result.isConfirmed) return;
                            $.ajax({
                            url: "/api/housekeeping/mark_clean",
                                    type: "POST",
                                    data: { ROOM_ID: roomId, NOTES: "Direct cleaning from dashboard" },
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            const json = JSON.parse(resp);
                            if (json.SUCCESS) {
                            toastr.success("Room is now available!");
                            refreshAllDashboardData();
                            } else {
                            toastr.error(json.MESSAGE || "Update failed");
                            }
                            },
                            });
                            };
                            window.submitPayment = () => {
                            if (!hotelCan("payments", "create")) return hotelPermissionDenied();
                            if (!currentBookingIdForFolio || currentBookingIdForFolio <= 0) {
                            return toastr.error("Open a booking folio before receiving payment");
                            }
                            const amt = parseFloat($("#new_pay_amt").val()) || 0;
                            if (amt <= 0) return toastr.warning("Enter Amount");
                            $.ajax({
                            url: "/api/folio/add_payment",
                                    type: "POST",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    data: {
                                    BOOKING_ID: currentBookingIdForFolio,
                                            PAYMENT_MODE: $("#new_pay_mode").val(),
                                            REFERENCE_NO: $("#new_pay_ref").val(),
                                            AMOUNT: amt,
                                    },
                                    success: (r) => {
                            loadFolioData();
                            $("#new_pay_amt, #new_pay_ref").val("");
                            toastr.success("Payment Received");
                            if (typeof refreshDashboardQuietly === "function")
                                    refreshDashboardQuietly();
                            if (typeof load__checkout === "function") load__checkout();
                            },
                            });
                            };
                            window.submitRefund = () => {
                            if (!hotelCan("refunds", "create")) return hotelPermissionDenied();
                            if (!currentBookingIdForFolio || currentBookingIdForFolio <= 0) {
                            return toastr.error("Open a booking folio before recording refund");
                            }
                            const amt = parseFloat($("#new_refund_amt").val()) || 0;
                            if (amt <= 0) return toastr.warning("Enter refund amount");
                            $.ajax({
                            url: "/api/folio/add_refund",
                                    type: "POST",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    data: {
                                    BOOKING_ID: currentBookingIdForFolio,
                                            PAYMENT_MODE: $("#new_refund_mode").val(),
                                            REFERENCE_NO: $("#new_refund_ref").val(),
                                            AMOUNT: amt,
                                            NOTES:
                                            $("#new_refund_note").val() || "Refund of overpaid hotel folio amount",
                                    },
                                    success: (r) => {
                            const json = typeof r === "string" ? JSON.parse(r) : r;
                            if (parseInt(json.SUCCESS) > 0) {
                            toastr.success(json.MESSAGE || "Refund recorded");
                            $("#new_refund_amt, #new_refund_ref, #new_refund_note").val("");
                            loadFolioData();
                            if (typeof refreshDashboardQuietly === "function")
                                    refreshDashboardQuietly();
                            if (typeof load__checkout === "function") load__checkout();
                            } else {
                            toastr.error(json.MESSAGE || "Refund failed");
                            }
                            },
                                    error: () => toastr.error("Refund API error"),
                            });
                            };
                            // Initializer
                            const initializePricingCalculator = () => {
                            $("#booking_form_main").on(
                                    "change input",
                                    "#booking_CHECK_IN_DATE, #booking_CHECK_OUT_DATE, #EXTRA_BEDS, #DISCOUNT_TYPE, #DISCOUNT_VALUE, #RATE_PLAN_ID, #booking_ADVANCE_PAID",
                                    calculatePricing,
                                    );
                            $("#BASE_RATE").attr("readonly", true).addClass("bg-light");
                            $("#EXTRA_BED_CHARGE").attr("readonly", true).addClass("bg-light");
                            calculatePricing();
                            };
                            // --- KPI LOGIC (Moved to outer scope) ---
                            const calculateKPIs = () => {
                            const arrivals = bookingMaster.length;
                            const departures = checkoutMaster.length;
                            const inHouse = tableMaster.filter((t) =>
                            ["CheckedIn", "Occupied"].includes(getDashboardEffectiveRoomStatus(t)),
                                    ).length;
                            const available = tableMaster.filter(
                                    (t) => getDashboardEffectiveRoomStatus(t) === "Available",
                                    ).length;
                            $("#kpi_arrivals").text(arrivals);
                            $("#kpi_departures").text(departures);
                            $("#kpi_inhouse").text(inHouse);
                            $("#kpi_available").text(available);
                            updateDashboardActionQueue();
                            };
                            const getDateOnly = (value) => {
                            return value ? String(value).split(" ")[0] : "";
                            };
                            const getRoomCheckoutDate = (room) => {
                            return getDateOnly(
                                    room.CURRENT_CHECK_OUT_DATE ||
                                    room.CHECK_OUT_DATE ||
                                    room.BOOKING_CHECK_OUT_DATE ||
                                    "",
                                    );
                            };
                            const getRoomCheckinDate = (room) => {
                            return getDateOnly(
                                    room.CHECK_IN_DATE ||
                                    room.BOOKING_CHECK_IN_DATE ||
                                    room.CURRENT_CHECK_IN_DATE ||
                                    "",
                                    );
                            };
                            const isRoomInHouse = (room) => {
                            const status = getDashboardEffectiveRoomStatus(room);
                            return ["CheckedIn", "Occupied"].includes(status);
                            };
                            const roomBalanceAmount = (room) => {
                            const total = parseFloat(
                                    room.BOOKING_TOTAL_AMOUNT ||
                                    room.ROOM_BOOKING_AMOUNT ||
                                    room.TOTAL_AMOUNT ||
                                    0,
                                    );
                            const paid = parseFloat(room.BOOKING_PAID_AMOUNT || room.ADVANCE_PAID || 0);
                            const balance = parseFloat(
                                    room.BOOKING_BALANCE_AMOUNT ||
                                    room.BALANCE_AMOUNT ||
                                    Math.max(total - paid, 0),
                                    );
                            return balance || 0;
                            };
                            const activeBookingRoomStatuses = [
                                    "Reserved",
                                    "Booked",
                                    "CheckedIn",
                                    "Occupied",
                            ];
                            const hasDashboardActiveBooking = (room) => {
                            return getDashboardBookingId(room) > 0 || getDashboardBookingRoomId(room) > 0;
                            };
                            const getDashboardEffectiveRoomStatus = (room) => {
                            const masterStatus = (room.STATUS || "").trim() || "Available";
                            const bookingId = getDashboardBookingId(room);
                            const bookingRoomId = getDashboardBookingRoomId(room);
                            const bookingStatus = (room.CURRENT_BOOKING_STATUS || "").trim();
                            const reservationCheckIn = getDateOnly(
                                    room.CURRENT_CHECK_IN_DATE ||
                                    room.BOOKING_CHECK_IN_DATE ||
                                    room.CHECK_IN_DATE ||
                                    "",
                            );
                            const reservationCheckOut = getDateOnly(
                                    room.CURRENT_CHECK_OUT_DATE ||
                                    room.BOOKING_CHECK_OUT_DATE ||
                                    room.CHECK_OUT_DATE ||
                                    "",
                            );
                            const hasReservationDates = !!reservationCheckIn && !!reservationCheckOut;
                            const today = getTodayDate();
                            const isCheckedIn = ["CheckedIn", "Occupied"].includes(bookingStatus);
                            // A checked-in room still needs checkout on its departure date.
                            const reservationIsActiveToday =
                                    !hasReservationDates ||
                                    (reservationCheckIn <= today &&
                                            (reservationCheckOut > today || (reservationCheckOut === today && isCheckedIn)));
                            // An active reservation/occupancy takes precedence
                            // over a stale HOTEL_ROOMS.STATUS value.
                            if ((bookingId > 0 || bookingRoomId > 0) &&
                                    ["Reserved", "Booked", "CheckedIn", "Occupied"].includes(bookingStatus)) {
                            // Future-dated allocations do not block today's room
                            // board, even when legacy data incorrectly stores the
                            // child status as Occupied/CheckedIn. Keep metadata
                            // for conflict warnings but show current availability.
                            if (hasReservationDates && !reservationIsActiveToday) {
                            return ["Reserved", "Booked", "CheckedIn", "Occupied"].includes(masterStatus) ? "Available" : masterStatus;
                            }
                            return bookingStatus === "CheckedIn" ? "CheckedIn" : bookingStatus;
                            }
                            return masterStatus;
                            };
                            const matchesDashboardActionFilter = (room, filter) => {
                            const today = getTodayDate();
                            const status = getDashboardEffectiveRoomStatus(room);
                            const checkoutDate = getRoomCheckoutDate(room);
                            if (filter === "Due") {
                            return (
                                    activeBookingRoomStatuses.includes(status) && roomBalanceAmount(room) > 0
                                    );
                            }
                            if (filter === "CheckoutToday") {
                            return checkoutDate === today && ["CheckedIn", "Occupied"].includes(status);
                            }
                            if (filter === "Overdue") {
                            return isRoomInHouse(room) && checkoutDate && checkoutDate < today;
                            }
                            if (filter === "Dirty") {
                            return ["CheckedOut", "Dirty"].includes(status);
                            }
                            if (filter === "InHouse") {
                            return isRoomInHouse(room);
                            }
                            return true;
                            };
                            const actionQueueCard = (opts) => {
                            return `
                <div class="col-xl-3 col-md-6 col-12">
                    <div class="hotel-action-card ${opts.theme || ""}" onclick="${opts.action}">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="hotel-action-count">${opts.count}</div>
                                <div class="hotel-action-label">${opts.label}</div>
                            </div>
                            <div class="avatar avatar-md bg-light rounded text-dark">
                                <i class="${opts.icon} fs-20"></i>
                            </div>
                        </div>
                    </div>
                </div>
            `;
                            };
                            const setAttentionCount = (id, count) => {
                                const counter = $(id);
                                counter.text(count === null ? "—" : count);
                                counter.closest("button").prop("disabled", count === null);
                            };
                            const updateDashboardActionQueue = () => {
                            const holder = $("#hotel_action_queue");
                            if (!holder.length) return;
                            const todayArrivals =
                                    typeof filterTodayBookings === "function" ? filterTodayBookings() : [];
                            const noShowCandidates =
                                    typeof filterNoShowCandidates === "function"
                                    ? filterNoShowCandidates()
                                    : [];
                            const todayDepartures = tableMaster.filter((room) =>
                                    matchesDashboardActionFilter(room, "CheckoutToday"),
                                    );
                            const dueRooms = tableMaster.filter((room) =>
                                    matchesDashboardActionFilter(room, "Due"),
                                    );
                            const dirtyRooms = tableMaster.filter((room) =>
                                    matchesDashboardActionFilter(room, "Dirty"),
                                    );
                            const overdueRooms = tableMaster.filter((room) =>
                                    matchesDashboardActionFilter(room, "Overdue"),
                                    );
                            const inHouseRooms = tableMaster.filter((room) =>
                                    matchesDashboardActionFilter(room, "InHouse"),
                                    );
                            setAttentionCount("#hotel_attention_arrivals", arrivalAttentionReady ? todayArrivals.length : null);
                            setAttentionCount("#hotel_attention_departures", roomAttentionReady ? todayDepartures.length : null);
                            setAttentionCount("#hotel_attention_cleaning", roomAttentionReady ? dirtyRooms.length : null);
                            holder.html(
                                    actionQueueCard({
                                    count: noShowCandidates.length,
                                            label: "No-Show Review",
                                            icon: "ti ti-user-x",
                                            theme: "danger",
                                            action: "showNoShowReview()",
                                    }) +
                                    actionQueueCard({
                                    count: dueRooms.length,
                                            label: "Pending Payment",
                                            icon: "ti ti-cash",
                                            theme: "danger",
                                            action: "setDashboardActionFilter('Due')",
                                    }) +
                                    actionQueueCard({
                                    count: pendingOccupiedCount ?? overdueRooms.length,
                                            label: "Overdue Checkout",
                                            icon: "ti ti-alert-triangle",
                                            theme: "danger",
                                            action: "showDashboardSection('pending_occupied_section')",
                                    }) +
                                    actionQueueCard({
                                    count: inHouseRooms.length,
                                            label: "In-House Rooms",
                                            icon: "ti ti-home",
                                            theme: "success",
                                            action: "setDashboardActionFilter('InHouse')",
                                    }),
                                    );
                            };
                            const clearDashboardSearch = () => {
                                currentSearchQuery = "";
                                $("#roomSearchInput").val("");
                            };
                            window.showDashboardSection = (elementId) => {
                            const target = document.getElementById(elementId);
                            if (target) {
                            if (target.hasAttribute("tabindex")) target.focus({ preventScroll: true });
                            target.scrollIntoView({ behavior: "smooth", block: "start" });
                            }
                            };
                            window.setDashboardActionFilter = (filter, resetRoomFilters = false) => {
                            if (resetRoomFilters) {
                                clearDashboardSearch();
                                $("#roomTypeFilter, #roomCategoryFilter, #roomBedTypeFilter").val("All");
                                load_today_bookings();
                            }
                            currentActionQueueFilter = filter || "All";
                            currentStatusFilter = "All";
                            setRoomFilterButtonActive(currentActionQueueFilter);
                            all_table_tab_setup();
                            showDashboardSection("all_table_tab");
                            };
                            window.clearDashboardActionFilter = () => {
                            currentActionQueueFilter = "All";
                            currentStatusFilter = "All";
                            setRoomFilterButtonActive("All");
                            all_table_tab_setup();
                            };
                            // --- FOLIO LOGIC (Moved to outer scope) ---
                            let currentBookingIdForFolio = 0;
                            let folioLoadSequence = 0;
                            let currentFolioAction = "folio";
                            let currentFolioOverpaid = 0;
                            const applyResolvedBookingToRoom = (roomId, booking) => {
                            if (!booking) return;
                            const masterBookingId = parseInt(
                                    booking.BOOKING_ID || booking.CURRENT_BOOKING_ID || 0,
                                    );
                            const bookingRoomId = parseInt(
                                    booking.ID ||
                                    booking.CURRENT_BOOKING_ROOM_ID ||
                                    booking.BOOKING_ROOM_ID ||
                                    0,
                                    );
                            const room = tableMaster.find(
                                    (r) => parseInt(r.ID || r.ROOM_ID || 0) === parseInt(roomId),
                                    );
                            if (room) {
                            room.CURRENT_BOOKING_ID = masterBookingId;
                            room.CURRENT_BOOKING_ROOM_ID = bookingRoomId;
                            room.CURRENT_BOOKING_STATUS =
                                    booking.HBR_STATUS ||
                                    booking.BOOKING_STATUS ||
                                    booking.STATUS ||
                                    room.CURRENT_BOOKING_STATUS ||
                                    "";
                            room.BOOKING_CHECK_IN_DATE =
                                    booking.BOOKING_CHECK_IN_DATE ||
                                    booking.CHECK_IN_DATE ||
                                    room.BOOKING_CHECK_IN_DATE ||
                                    "";
                            room.BOOKING_CHECK_OUT_DATE =
                                    booking.BOOKING_CHECK_OUT_DATE ||
                                    booking.CHECK_OUT_DATE ||
                                    room.BOOKING_CHECK_OUT_DATE ||
                                    "";
                            room.ROOM_BOOKING_AMOUNT =
                                    booking.BOOKING_TOTAL_AMOUNT ||
                                    booking.TOTAL_AMOUNT ||
                                    room.ROOM_BOOKING_AMOUNT ||
                                    0;
                            room.BOOKING_TOTAL_AMOUNT =
                                    booking.TOTAL_AMOUNT || room.BOOKING_TOTAL_AMOUNT || 0;
                            room.BOOKING_PAID_AMOUNT =
                                    booking.ADVANCE_PAID || room.BOOKING_PAID_AMOUNT || 0;
                            room.BOOKING_BALANCE_AMOUNT =
                                    booking.BALANCE_AMOUNT || room.BOOKING_BALANCE_AMOUNT || 0;
                            }
                            };
                            const resolveDashboardBookingForRoom = (roomId, callback, missingCallback) => {
                            const room =
                                    tableMaster.find(
                                            (r) => parseInt(r.ID || r.ROOM_ID || 0) === parseInt(roomId),
                                            ) || {};
                            const localBookingId = getDashboardBookingId(room);
                            const localBookingRoomId = getDashboardBookingRoomId(room);
                            if (localBookingId > 0) {
                            callback({
                            bookingId: localBookingId,
                                    bookingRoomId: localBookingRoomId,
                                    row: room,
                            });
                            return;
                            }

                            $.ajax({
                            url: `/api/bookings/bookedDetails/${roomId}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            const json = typeof resp === "string" ? JSON.parse(resp) : resp;
                            const booking = json && json.RS ? json.RS : null;
                            const masterBookingId = booking ? parseInt(booking.BOOKING_ID || 0) : 0;
                            const bookingRoomId = booking ? parseInt(booking.ID || 0) : 0;
                            if (parseInt(json.SUCCESS) > 0 && masterBookingId > 0) {
                            applyResolvedBookingToRoom(roomId, booking);
                            callback({
                            bookingId: masterBookingId,
                                    bookingRoomId: bookingRoomId,
                                    row: booking,
                            });
                            } else if (typeof missingCallback === "function") {
                            missingCallback(
                                    json.MESSAGE || "No active booking data found for this room",
                                    );
                            } else {
                            toastr.error(
                                    json.MESSAGE || "No active booking data found for this room",
                                    );
                            }
                            },
                                    error: () => {
                            if (typeof missingCallback === "function") {
                            missingCallback("Could not load active booking for this room");
                            } else {
                            toastr.error("Could not load active booking for this room");
                            }
                            },
                            });
                            };
                            window.openFolioModalFromDash = (roomId, bookingId, action = "folio") => {
                            if (!bookingId || bookingId == 0) {
                            resolveDashboardBookingForRoom(roomId, (resolved) => {
                            window.openFolioModalFromDash(roomId, resolved.bookingId, action);
                            });
                            return;
                            }
                            currentBookingIdForFolio = bookingId;
                            currentFolioAction = action;
                            $("#folio_booking_context").text("");
                            $("#folio_print_bill_btn").addClass("d-none").removeAttr("href");
                            $("#folio_posting_breakdown").prop("open", false);
                            $("#folio_content").addClass("d-none");
                            $("#folio_load_status").removeClass("d-none text-danger").text("Loading folio…");
                            $("#add_charge_section, #add_payment_section, #add_refund_section").addClass(
                                    "d-none",
                                    );
                            window.showFolioChargesTab(false);
                            loadFolioData();
                            const folioSidebarEl = document.getElementById("folio_sidebar");
                            if (!folioSidebarEl) {
                            toastr.error("Folio sidebar is not available on this page");
                            return;
                            }
                            const folioSidebar = bootstrap.Offcanvas.getOrCreateInstance(folioSidebarEl);
                            folioSidebar.show();
                            };
                            const loadFolioData = () => {
                            const request = ++folioLoadSequence;
                            const showError = () => {
                                if (request !== folioLoadSequence) return;
                                $("#folio_load_status").removeClass("d-none").addClass("text-danger").text("Could not load the folio. Close and reopen the panel to retry.");
                            };
                            $.ajax({
                            url: `/api/folio/get/${currentBookingIdForFolio}`,
                                    type: "GET",
                                    dataType: "json",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (json) => {
                            if (request !== folioLoadSequence) return;
                            if (json.SUCCESS && json.RS) {
                            renderFolio(json.RS);
                            } else {
                            showError();
                            }
                            },
                                    error: showError,
                            });
                            };
                            const renderFolio = (data) => {
                            data.SUMMARY = data.SUMMARY || {};
                            data.CHARGES = Array.isArray(data.CHARGES) ? data.CHARGES : [];
                            data.PAYMENTS = Array.isArray(data.PAYMENTS) ? data.PAYMENTS : [];
                            const balance = parseFloat(data.SUMMARY.BALANCE) || 0;
                            const overpaid = parseFloat(data.SUMMARY.OVERPAID) || 0;
                            currentFolioOverpaid = overpaid;
                            const bookingStatus = (
                                    (data.BOOKING && (data.BOOKING.STATUS || data.BOOKING.BOOKING_STATUS)) ||
                                    ""
                                    ).trim();
                            const folioBillType = bookingStatus === "CheckedOut" ? "final" : "preview";
                            const booking = data.BOOKING || {};
                            const roomNumbers = [...new Set((data.ROOMS || []).map(room => room.ROOM_NUMBER).filter(Boolean))];
                            $("#folio_booking_context").text([
                                booking.CUSTOMER_NAME,
                                booking.BOOKING_CODE || "#" + currentBookingIdForFolio,
                                roomNumbers.length ? (roomNumbers.length === 1 ? "Room " : "Rooms ") + roomNumbers.join(", ") : "",
                            ].filter(Boolean).join(" · "));
                            $("#folio_print_bill_btn")
                                    .removeClass("d-none")
                                    .attr(
                                            "href",
                                            `/hmbooking/invoice/${currentBookingIdForFolio}/${folioBillType}`,
                                            )
                                    .html(
                                            `<i class="ti ti-printer me-1"></i> ${folioBillType === "final" ? "Print Final Bill" : "Preview Bill"}`,
                                            );
                            const totalCharges = parseHotelAmount(data.SUMMARY.TOTAL_CHARGES);
                            const totalPaid = parseHotelAmount(data.SUMMARY.TOTAL_PAID);
                            const roomBookingAmount = parseHotelAmount(data.SUMMARY.ROOM_BOOKING_AMOUNT);
                            const postedRoomRent = parseHotelAmount(data.SUMMARY.ROOM_RENT_POSTED);
                            const unpostedRoomAmount = parseHotelAmount(
                                    data.SUMMARY.UNPOSTED_ROOM_AMOUNT,
                                    );
                            const folioChargesAmount = parseHotelAmount(
                                    data.SUMMARY.FOLIO_CHARGES_AMOUNT,
                                    );
                            const otherPostedCharges = Math.max(0, folioChargesAmount - postedRoomRent);
                            $("#lbl_total_charges").text(formatHotelAmount(totalCharges));
                            $("#lbl_total_paid").text(formatHotelAmount(totalPaid));
                            $("#lbl_balance")
                                    .text(
                                            overpaid > 0 ? formatHotelAmount(overpaid) : formatHotelAmount(balance),
                                            )
                                    .toggleClass("text-danger", balance > 0)
                                    .toggleClass("text-success", balance <= 0 && overpaid <= 0)
                                    .toggleClass("text-warning", overpaid > 0);
                            $("#lbl_balance")
                                    .closest(".card")
                                    .find("small")
                                    .text(overpaid > 0 ? "Refund Due" : (balance > 0 ? "Balance Due" : "Balance Settled"));
                            $("#folio_refund_btn").toggleClass("d-none", overpaid <= 0);
                            $("#lbl_posted_room_rent").text(formatHotelAmount(postedRoomRent));
                            $("#lbl_other_charges").text(formatHotelAmount(otherPostedCharges));
                            $("#lbl_unposted_room_amount").text(formatHotelAmount(unpostedRoomAmount));
                            $("#lbl_room_booking_amount").text(formatHotelAmount(roomBookingAmount));
                            $("#folio_posting_status")
                                    .text(
                                            unpostedRoomAmount > 0 ? "Room amount pending posting" : "Fully posted",
                                            )
                                    .toggleClass("bg-info-light text-info", unpostedRoomAmount > 0)
                                    .toggleClass("bg-success text-white", unpostedRoomAmount <= 0);
                            $("#folio_posting_note").text(
                                    unpostedRoomAmount > 0
                                    ? "Room booking amount is included in total due, but not yet posted as room rent charge rows."
                                    : "Visible charge rows match the posted folio total.",
                                    );
                            const chargeRows = $("#table_charges_body").empty();
                            data.CHARGES.forEach((c) => {
                                const type = $("<td>").text(String(c.CHARGE_TYPE || "Charge").replaceAll("_", " "));
                                if (Number(c.ITEM_ID) > 0) type.append($("<span>", { class: "badge bg-light text-dark ms-1", text: "Stock" }));
                                const action = $("<td>", { class: "text-end" });
                                if (hotelCan("void", "create")) {
                                    action.append($("<button>", { type: "button", class: "btn btn-sm btn-outline-danger", text: "Void", "aria-label": "Void charge" })
                                        .on("click", () => window.voidCharge(c.ID, c.DESCRIPTION || "")));
                                }
                                chargeRows.append($("<tr>").append(
                                    $("<td>", { class: "folio-date", text: formatTimestampToDate(c.CHARGE_DATE) }),
                                    type,
                                    $("<td>").text(c.DESCRIPTION || "—"),
                                    $("<td>", { class: "text-end folio-amount fw-semibold", text: formatHotelAmount(c.TOTAL_AMOUNT) }),
                                    action,
                                ));
                            });
                            if (!data.CHARGES.length) chargeRows.append('<tr><td colspan="5" class="text-center text-muted py-4">No charges posted yet.</td></tr>');
                            const paymentRows = $("#table_payments_body").empty();
                            data.PAYMENTS.forEach((p) => {
                                const amount = Number(p.AMOUNT) || 0;
                                const mode = String(p.PAYMENT_MODE || "");
                                const action = $("<td>", { class: "text-end" });
                                if (hotelCan("void", "create")) {
                                    action.append($("<button>", { type: "button", class: "btn btn-sm btn-outline-danger", text: "Void", "aria-label": amount < 0 ? "Void refund" : "Void payment" })
                                        .on("click", () => window.voidPayment(p.ID, mode, amount.toFixed(2))));
                                }
                                paymentRows.append($("<tr>").append(
                                    $("<td>", { class: "folio-date", text: formatTimestampToDate(p.PAYMENT_DATE) }),
                                    $("<td>").text(mode.startsWith("REFUND_") ? "Refund · " + mode.slice(7) : (mode || "—")),
                                    $("<td>").text(p.REFERENCE_NO || p.AC_VOUCHER_NO || "—"),
                                    $("<td>", { class: "text-end folio-amount fw-semibold " + (amount < 0 ? "text-danger" : "text-success"), text: formatHotelAmount(amount) }),
                                    action,
                                ));
                            });
                            if (!data.PAYMENTS.length) paymentRows.append('<tr><td colspan="5" class="text-center text-muted py-4">No payments recorded yet.</td></tr>');
                            $("#folio_load_status").addClass("d-none").text("");
                            $("#folio_content").removeClass("d-none");
                            if (currentFolioAction === "collect") {
                            window.showFolioPaymentsTab(balance, true);
                            } else if (currentFolioAction === "refund") {
                            window.showFolioRefundTab(overpaid, true);
                            }
                            };
                            // --- Void Charge ---
                            window.voidCharge = (chargeId, desc) => {
                            if (
                                    !confirm(`Void charge "${desc}"?\n\nThis will reverse any stock deduction.`)
                                    )
                                    return;
                            $.ajax({
                            url: "/api/folio/void_charge",
                                    type: "POST",
                                    data: { CHARGE_ID: chargeId },
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (r) => {
                            let json = typeof r === "string" ? JSON.parse(r) : r;
                            if (parseInt(json.SUCCESS) > 0) {
                            toastr.success(json.MESSAGE);
                            loadFolioData();
                            } else {
                            toastr.error(json.MESSAGE || "Failed");
                            }
                            },
                            });
                            };
                            // --- Void Payment ---
                            window.voidPayment = (paymentId, mode, amount) => {
                            if (!confirm(`Void ${mode} payment of ₹${amount}?`)) return;
                            $.ajax({
                            url: "/api/folio/void_payment",
                                    type: "POST",
                                    data: { PAYMENT_ID: paymentId },
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (r) => {
                            let json = typeof r === "string" ? JSON.parse(r) : r;
                            if (parseInt(json.SUCCESS) > 0) {
                            toastr.success(json.MESSAGE);
                            loadFolioData();
                            } else {
                            toastr.error(json.MESSAGE || "Failed");
                            }
                            },
                            });
                            };
                            window.showFolioChargesTab = (showForm = false) => {
                            const tab = document.querySelector('#folio_sidebar a[href="#tab_charges"]');
                            if (tab) bootstrap.Tab.getOrCreateInstance(tab).show();
                            $("#add_charge_section").toggleClass("d-none", !showForm);
                            $("#add_payment_section").addClass("d-none");
                            $("#add_refund_section").addClass("d-none");
                            };
                            window.showFolioPaymentsTab = (balance = 0, showForm = true) => {
                            const tab = document.querySelector('#folio_sidebar a[href="#tab_payments"]');
                            if (tab) bootstrap.Tab.getOrCreateInstance(tab).show();
                            $("#add_charge_section").addClass("d-none");
                            $("#add_refund_section").addClass("d-none");
                            $("#add_payment_section").toggleClass("d-none", !showForm);
                            if (balance > 0) {
                            $("#new_pay_amt").val(balance.toFixed(2));
                            }
                            if (showForm) {
                            setTimeout(() => $("#new_pay_amt").trigger("focus").select(), 100);
                            }
                            };
                            window.showFolioRefundTab = (overpaid = 0, showForm = true) => {
                            const tab = document.querySelector('#folio_sidebar a[href="#tab_payments"]');
                            if (tab) bootstrap.Tab.getOrCreateInstance(tab).show();
                            $("#add_charge_section, #add_payment_section").addClass("d-none");
                            $("#add_refund_section").toggleClass("d-none", !showForm);
                            const refundAmount = parseFloat(overpaid || currentFolioOverpaid || 0) || 0;
                            if (refundAmount > 0) {
                            $("#new_refund_amt").val(refundAmount.toFixed(2));
                            }
                            if (showForm) {
                            setTimeout(() => $("#new_refund_amt").trigger("focus").select(), 100);
                            }
                            };
                            window.showAddCharge = () => {
                                window.showFolioChargesTab(true);
                                initializeFolioItemSearch();
                            };
                            window.showAddPayment = () => window.showFolioPaymentsTab(0, true);
                            window.showAddRefund = () =>
                                    window.showFolioRefundTab(currentFolioOverpaid, true);
                            const initializeFolioItemSearch = () => {
                                const search = $("#new_charge_item_search");
                                if (!search.length || search[0].selectize || !$.fn.selectize) return;
                                search.selectize({
                                    valueField: "ID",
                                    labelField: "ITEM_NAME",
                                    searchField: ["ITEM_NAME", "ITEM_CODE"],
                                    maxItems: 1,
                                    create: false,
                                    loadThrottle: 300,
                                    load(query, callback) {
                                        const term = query.trim();
                                        if (term.length < 2) return callback();
                                        $.ajax({
                                            url: "/api/voucher/load_search_item_master",
                                            type: "POST",
                                            dataType: "json",
                                            data: { SEARCH_ITEM_NAME: term },
                                            headers: {
                                                Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                mid: '<?= Session::getCompanyId() ?>',
                                                uid: '<?= Session::getAppUserId() ?>',
                                                channel: "WEB",
                                                "request-on": Date.now(),
                                            },
                                            success: (json) => callback(Array.isArray(json.RS) ? json.RS : []),
                                            error: () => {
                                                delete this.loadedSearches[query];
                                                callback();
                                                toastr.error("Could not search inventory items. Try again.");
                                            },
                                        });
                                    },
                                    render: {
                                        option(item, escape) {
                                            const price = formatHotelAmount(item.PRICE_WITH_TAX_SU || item.PRICE_WITH_TAX || 0);
                                            const stock = parseFloat(item.CLOSING_STOCK) || 0;
                                            const code = [item.ITEM_CODE, item.HSN_CODE ? "HSN: " + item.HSN_CODE : ""].filter(Boolean).join(" · ");
                                            return `<div class="d-flex justify-content-between gap-2">
                                                <div><strong>${escape(item.ITEM_NAME || "")}</strong><div class="small text-muted">${escape(code)}</div></div>
                                                <div class="text-end"><strong>${escape(price)}</strong><div class="small ${stock > 0 ? "text-success" : "text-danger"}">Stock: ${stock} ${escape(item.UNIT || "")}</div></div>
                                            </div>`;
                                        },
                                    },
                                    onChange(value) {
                                        const item = this.options[value];
                                        if (item) selectFolioInventoryItem(item);
                                        else window.clearItemSelection();
                                    },
                                });
                            };
                            const selectFolioInventoryItem = (item) => {
                            $("#new_charge_item_id").val(item.ID);
                            $("#new_charge_godown_id").val(item.GODOWN_ID || 0);
                            $("#new_charge_desc").val(item.ITEM_NAME);
                            $("#new_charge_unit_price").val(
                                    parseFloat(
                                            item.PRICE_WITHOUT_TAX_SU || item.PRICE_WITHOUT_TAX || 0,
                                            ).toFixed(2),
                                    );
                            $("#new_charge_tax_pct").val(
                                    parseFloat(item.GST_PERCENTAGE || item.TAX_PERCENTAGE || 0),
                                    );
                            $("#new_charge_qty").val(1);
                            $("#badge_item_name").text(item.ITEM_NAME);
                            $("#badge_item_stock").text(
                                    "Stock: " + (parseFloat(item.CLOSING_STOCK) || 0) + " " + (item.UNIT || ""),
                                    );
                            $("#selected_item_badge").removeClass("d-none");
                            recalcChargeTotal();
                            };
                            window.clearItemSelection = () => {
                            $("#new_charge_item_id").val(0);
                            $("#new_charge_godown_id").val(0);
                            const search = $("#new_charge_item_search")[0]?.selectize;
                            if (search) {
                                search.clear(true);
                                search.clearOptions(true);
                            }
                            $("#selected_item_badge").addClass("d-none");
                            };
                            $(document).on(
                                    "input change",
                                    "#new_charge_qty, #new_charge_unit_price, #new_charge_tax_pct",
                                    recalcChargeTotal,
                                    );
                            function recalcChargeTotal() {
                            const qty = parseFloat($("#new_charge_qty").val()) || 1;
                            const unitPrice = parseFloat($("#new_charge_unit_price").val()) || 0;
                            const taxPct = parseFloat($("#new_charge_tax_pct").val()) || 0;
                            const subtotal = qty * unitPrice;
                            const taxAmt = (subtotal * taxPct) / 100;
                            const total = subtotal + taxAmt;
                            $("#new_charge_tax_amt").val(taxAmt.toFixed(2));
                            $("#new_charge_amt").val(total.toFixed(2));
                            }

                            const submitCharge = () => {
                            if (!hotelCan("charges", "create")) return hotelPermissionDenied();
                            const chargeType = $("#new_charge_type").val();
                            if (!chargeType) return toastr.warning("Select a charge type.");
                            const amt = parseFloat($("#new_charge_amt").val());
                            if (!amt || amt <= 0) return toastr.warning("Enter Amount");
                            $.ajax({
                            url: "/api/folio/add_charge",
                                    type: "POST",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    data: {
                                    BOOKING_ID: currentBookingIdForFolio,
                                            CHARGE_TYPE: chargeType,
                                            DESCRIPTION: $("#new_charge_desc").val(),
                                            QTY: parseFloat($("#new_charge_qty").val()) || 1,
                                            UNIT_PRICE: parseFloat($("#new_charge_unit_price").val()) || 0,
                                            TAX_PERCENT: parseFloat($("#new_charge_tax_pct").val()) || 0,
                                            TAX_AMOUNT: parseFloat($("#new_charge_tax_amt").val()) || 0,
                                            TOTAL_AMOUNT: amt,
                                            ITEM_ID: parseInt($("#new_charge_item_id").val()) || 0,
                                            GODOWN_ID: parseInt($("#new_charge_godown_id").val()) || 0,
                                    },
                                    success: (r) => {
                            loadFolioData();
                            $("#add_charge_section").addClass("d-none");
                            $(
                                    "#new_charge_amt, #new_charge_desc, #new_charge_unit_price",
                                    ).val("");
                            $("#new_charge_qty").val(1);
                            $("#new_charge_tax_pct, #new_charge_tax_amt").val(0);
                            clearItemSelection();
                            toastr.success("Charge Added");
                            },
                            });
                            };
                            function calculatePricing() {
                            const checkIn = new Date($("#booking_CHECK_IN_DATE").val());
                            const checkOut = new Date($("#booking_CHECK_OUT_DATE").val());
                            const nights =
                                    checkOut > checkIn
                                    ? Math.round((checkOut - checkIn) / (1000 * 60 * 60 * 24))
                                    : 0;
                            const baseRate = parseFloat($("#BASE_RATE").val()) || 0;
                            const extraBeds = parseInt($("#EXTRA_BEDS").val()) || 0;
                            const extraBedCharge = parseFloat($("#EXTRA_BED_CHARGE").val()) || 0;
                            let baseAmount = baseRate * nights;
                            const extraBedAmount = extraBeds * extraBedCharge * nights;
                            // Apply Rate Plan Surcharge
                            const planId = $("#RATE_PLAN_ID").val();
                            const plan = ratePlanMaster.find((p) => p.ID == planId);
                            if (plan) {
                            const val = parseFloat(plan.SURCHARGE_VALUE) || 0;
                            if (plan.SURCHARGE_TYPE === "Percentage") {
                            baseAmount += baseAmount * (val / 100);
                            } else {
                            baseAmount += val * nights;
                            }
                            }

                            const subTotal = baseAmount + extraBedAmount;
                            const discountType = $("#DISCOUNT_TYPE").val();
                            const discountValue = parseFloat($("#DISCOUNT_VALUE").val()) || 0;
                            let discountAmount = 0;
                            if (discountType === "Percentage") {
                            discountAmount = subTotal * (discountValue / 100);
                            } else {
                            discountAmount = discountValue;
                            }

                            const taxableAmount = Math.max(0, subTotal - discountAmount);
                            const gstRate = getGSTRate(
                                    (parseFloat($("#BASE_RATE").val()) || 0) +
                                    (extraBeds * extraBedCharge)
                                    );
                            const totalTax = taxableAmount * gstRate;
                            const totalAmount = taxableAmount + totalTax;
                            const paidAmount = Math.max(
                                    parseFloat($("#booking_ADVANCE_PAID").val()) || 0,
                                    0,
                                    );
                            const dueAmount = Math.max(totalAmount - paidAmount, 0);
                            $("#display_nights").text(nights);
                            $("#display_subtotal").text("₹" + subTotal.toFixed(2));
                            $("#display_discount").text("₹" + discountAmount.toFixed(2));
                            $("#display_taxable").text("₹" + taxableAmount.toFixed(2));
                            $("#tax_label").text("Tax (" + gstRate * 100 + "%)");
                            $("#display_paid").text(formatHotelAmount(paidAmount));
                            $("#display_due").text(formatHotelAmount(dueAmount));
                            $("#display_tax").text("₹" + totalTax.toFixed(2));
                            $("#display_total").text("₹" + totalAmount.toFixed(2));
                            $("#booking_STAY_NIGHTS").val(nights);
                            $("#booking_TAXABLE_AMOUNT").val(taxableAmount.toFixed(2));
                            $("#booking_TOTAL_TAX").val(totalTax.toFixed(2));
                            $("#booking_BALANCE_AMOUNT").val(dueAmount.toFixed(2));
                            $("#booking_TOTAL_AMOUNT").val(totalAmount.toFixed(2));
                            }

                            // --- SINGLE WINDOW HOTEL BOOKING CONSOLE ENGINE ---
                            let unifiedSelectedRooms = [];
                            let unifiedAvailableRooms = [];
                            let unifiedCustSearchTimer = null;
                            let unifiedRoomsRequestSequence = 0;
                            const checkInRoom = (ok) => {
                            if (!ok) return;
                            openUnifiedBooking('direct', ok);
                            };
                            const quickBookRoom = (roomId) => {
                            if (!roomId) return;
                            openUnifiedBooking('direct', roomId);
                            };
                            window.openUnifiedBooking = function (mode, preselectedRoomId, bookingData) {
                            mode = mode === "advance" ? "advance" : "direct";
                            if (mode === "direct" && !hotelCan("direct", "create")) return hotelPermissionDenied();
                            if (mode === "advance" && !hotelCan("advance", "create") && !hotelCan("advance", "update")) return hotelPermissionDenied();
                            // Reset form
                            $("#unified_booking_form")[0].reset();
                            $("#unified_booking_form .is-invalid").removeClass("is-invalid");
                            $("#unified_ID").val(0);
                            $("#unified_CUSTOMER_ID").val(0);
                            $("#unified_CUSTOMER_NAME").val("");
                            $("#unified_ROOM_ID").val("");
                            $("#unified_ROOM_NUMBER").val("");
                            $("#unified_ROOM_TYPE").val("");
                            $("#unified_BED_TYPE").val("");
                            $("#unified_ROOM_PREFERENCE").val("");
                            $("#unified_customer_badge").attr("class", "badge bg-soft-secondary text-muted").text("New Guest");
                            $("#unified_conflict_banner").addClass("d-none").html("");
                            unifiedSelectedRooms = [];
                            // Dates
                            const today = getTodayDate();
                            const tomorrow = new Date();
                            tomorrow.setDate(tomorrow.getDate() + 1);
                            const tomorrowStr = `${tomorrow.getFullYear()}-${String(tomorrow.getMonth() + 1).padStart(2, "0")}-${String(tomorrow.getDate()).padStart(2, "0")}`;
                            if (bookingData) {
                            $("#unified_ID").val(bookingData.ID || 0);
                            $("#unified_CUSTOMER_ID").val(bookingData.CUSTOMER_ID || 0);
                            $("#unified_CUSTOMER_NAME").val(bookingData.CUSTOMER_NAME || "");
                            $("#unified_MOBILE_NUMBER").val(bookingData.CUSTOMER_PHONE || bookingData.MOBILE_NUMBER || bookingData.PHONE || "");
                            $("#unified_FULL_NAME").val(bookingData.CUSTOMER_NAME || "");
                            $("#unified_CHECK_IN_DATE").val(bookingData.CHECK_IN_DATE ? bookingData.CHECK_IN_DATE.split(" ")[0] : today);
                            $("#unified_CHECK_OUT_DATE").val(bookingData.CHECK_OUT_DATE ? bookingData.CHECK_OUT_DATE.split(" ")[0] : tomorrowStr);
                            $("#unified_TOTAL_PAX").val(bookingData.TOTAL_PAX || 2);
                            $("#unified_CHILDREN").val(bookingData.CHILDREN || 0);
                            $("#unified_EXTRA_BEDS").val(bookingData.EXTRA_BEDS || 0);
                            $("#unified_EXTRA_BED_CHARGE").val(bookingData.EXTRA_BED_CHARGE || 0);
                            $("#unified_DISCOUNT_VALUE").val(bookingData.DISCOUNT_VALUE || 0);
                            $("#unified_ADVANCE_PAID").val(bookingData.ADVANCE_PAID || bookingData.ADVANCE_PAYMENT || 0);
                            $("#unified_REMARKS").val(bookingData.REMARKS || bookingData.SPECIAL_REQUESTS || bookingData.NOTES || "");
                            $("#unified_BOOKING_SOURCE").val(bookingData.BOOKING_SOURCE || "Phone");
                            $("#unified_STATUS").val(bookingData.STATUS || (mode === "direct" ? "CheckedIn" : "Confirmed"));
                            if (bookingData.RATE_PLAN_ID) $("#unified_RATE_PLAN_ID").val(bookingData.RATE_PLAN_ID);
                            if (bookingData.PAYMENT_MODE || bookingData.PAYMENT_METHOD) $("#unified_PAYMENT_MODE").val(bookingData.PAYMENT_MODE || bookingData.PAYMENT_METHOD);
                            if (bookingData.CUSTOMER_ID > 0) {
                            $("#unified_customer_badge").attr("class", "badge bg-soft-success text-success fw-bold").html('<i class="ti ti-check me-1"></i>Existing Guest');
                            if (!$("#unified_MOBILE_NUMBER").val() && bookingData.CUSTOMER_NAME) {
                            $.ajax({
                            url: `/api/bookings/searchcustomers/${encodeURIComponent(bookingData.CUSTOMER_NAME)}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (sdata) => {
                            try {
                            const scusts = typeof sdata === "string" ? JSON.parse(sdata) : sdata;
                            if (Array.isArray(scusts)) {
                            const found = scusts.find(c => parseInt(c.ID) === parseInt(bookingData.CUSTOMER_ID));
                            if (found && found.MOBILE_NUMBER) {
                            $("#unified_MOBILE_NUMBER").val(found.MOBILE_NUMBER);
                            }
                            }
                            } catch (e) {}
                            }
                            });
                            }
                            }

                            // Room loading from bookingData
                            if (Array.isArray(bookingData.ROOMS) && bookingData.ROOMS.length > 0) {
                            bookingData.ROOMS.forEach(r => {
                            const rId = parseInt(r.ROOM_ID || r.ID);
                            const rNum = r.MASTER_ROOM_NUMBER || r.ROOM_NUMBER || ("Room #" + rId);
                            const rType = r.MASTER_ROOM_TYPE || r.ROOM_TYPE || r.CATEGORY || "Room";
                            const rRate = parseFloat(r.BASE_RATE || r.MASTER_BASE_RATE || 0);
                            unifiedSelectedRooms.push({
                            ID: rId,
                                    ROOM_NUMBER: rNum,
                                    TYPE: rType,
                                    BASE_RATE: rRate
                            });
                            });
                            } else if (bookingData.ROOM_ID) {
                            const rIds = String(bookingData.ROOM_ID).split(",");
                            rIds.forEach(idStr => {
                            const rId = parseInt(idStr.trim());
                            const room = (tableMaster || []).find((r) => parseInt(r.ID) === rId);
                            if (room) {
                            unifiedSelectedRooms.push({
                            ID: room.ID,
                                    ROOM_NUMBER: room.ROOM_NUMBER || room.TABLE_NUMBER || room.ROOM_NAME,
                                    TYPE: room.TYPE || room.ROOM_TYPE || room.CATEGORY || "Room",
                                    BASE_RATE: parseFloat(room.BASE_RATE || 0),
                            });
                            } else if (rId > 0) {
                            unifiedSelectedRooms.push({
                            ID: rId,
                                    ROOM_NUMBER: rId,
                                    TYPE: "Room",
                                    BASE_RATE: parseFloat(bookingData.BASE_RATE || 0)
                            });
                            }
                            });
                            }
                            } else {
                            $("#unified_CHECK_IN_DATE").val(today);
                            $("#unified_CHECK_OUT_DATE").val(tomorrowStr);
                            }

                            setUnifiedBookingMode(mode);
                            if (preselectedRoomId && !unifiedSelectedRooms.some(r => parseInt(r.ID) === parseInt(preselectedRoomId))) {
                            const room = (tableMaster || []).find((r) => parseInt(r.ID) === parseInt(preselectedRoomId));
                            if (room) {
                            unifiedSelectedRooms.push({
                            ID: room.ID,
                                    ROOM_NUMBER: room.ROOM_NUMBER || room.TABLE_NUMBER || room.ROOM_NAME,
                                    TYPE: room.TYPE || room.ROOM_TYPE || room.CATEGORY || "Room",
                                    BASE_RATE: parseFloat(room.BASE_RATE || 0),
                                    EXTRA_BED_CHARGE: room.EXTRA_BED_CHARGE,
                            });
                            if (!bookingData) updateUnifiedExtraBedRate();
                            }
                            }

                            if (bookingData && parseInt(bookingData.ID) > 0) {
                            $("#unified_sidebar_title").html(`<i class="ti ti-calendar-event text-primary me-2"></i>Edit Reservation (${bookingData.BOOKING_CODE || '#' + bookingData.ID})`);
                            $("#unified_submit_btn_text").text("Update Reservation");
                            $("#mode_direct_btn").prop("disabled", true).addClass("opacity-50");
                            } else {
                            $("#mode_direct_btn").prop("disabled", false).removeClass("opacity-50");
                            }

                            const cin = $("#unified_CHECK_IN_DATE").val();
                            const cout = $("#unified_CHECK_OUT_DATE").val();
                            loadUnifiedRooms(cin, cout);
                            updateUnifiedBaseRate();
                            renderUnifiedSelectedRooms();
                            calculateUnifiedTotals();
                            const offcanvasEl = document.getElementById("unified_booking_sidebar");
                            const bsOffcanvas = bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl);
                            bsOffcanvas.show();
                            setTimeout(() => {
                            $("#unified_MOBILE_NUMBER").focus();
                            }, 250);
                            };
                            window.setUnifiedBookingMode = function (mode) {
                            const modeChanged = $("#unified_BOOKING_MODE").val() !== mode;
                            $("#unified_BOOKING_MODE").val(mode);
                            if (modeChanged) clearUnifiedReceivingLedger();
                            if (mode === "direct") {
                            $("#mode_direct_btn").addClass("active btn-primary text-white").removeClass("text-muted");
                            $("#mode_advance_btn").removeClass("active btn-primary text-white").addClass("text-muted");
                            $(".direct-only-wrap").removeClass("d-none");
                            $("#unified_sidebar_title").html('<i class="ti ti-bolt text-warning me-2"></i>Direct Walk-In Check-In');
                            $("#unified_submit_btn_text").text("Complete Check-In & Allot Room");
                            $("#unified_submit_btn").removeClass("btn-success").addClass("btn-primary");
                            $("#unified_STATUS").val("CheckedIn");
                            $("#unified_BOOKING_SOURCE").val("WalkIn");
                            } else {
                            $("#mode_advance_btn").addClass("active btn-primary text-white").removeClass("text-muted");
                            $("#mode_direct_btn").removeClass("active btn-primary text-white").addClass("text-muted");
                            $(".direct-only-wrap").addClass("d-none");
                            $("#unified_sidebar_title").html('<i class="ti ti-calendar text-primary me-2"></i>Advance Booking');
                            $("#unified_submit_btn_text").text("Save Advance Reservation");
                            $("#unified_submit_btn").removeClass("btn-primary").addClass("btn-success");
                            $("#unified_STATUS").val("Confirmed");
                            if ($("#unified_BOOKING_SOURCE").val() === "WalkIn") {
                            $("#unified_BOOKING_SOURCE").val("Phone");
                            }
                            }
                            if (modeChanged) {
                                updateUnifiedBaseRate();
                                calculateUnifiedTotals();
                            }
                            };
                            window.loadUnifiedRooms = function (checkIn, checkOut) {
                            if (!checkIn || !checkOut) return;
                            const requestSequence = ++unifiedRoomsRequestSequence;
                            const cin = new Date(checkIn);
                            const cout = new Date(checkOut);
                            const diffDays = Math.round((cout - cin) / (1000 * 60 * 60 * 24));
                            const nights = Math.max(1, diffDays);
                            $("#unified_display_nights_input").val(`${nights} Night${nights > 1 ? "s" : ""}`);
                            $("#unified_stay_badge").text(`${nights} Night${nights > 1 ? "s" : ""} Stay`);
                            $("#unified_STAY_NIGHTS").val(nights);
                            $("#unified_availability_status").html(`
                                    <div class="py-1 px-2 text-muted small"><i class="ti ti-loader animate-spin me-1 text-primary"></i>Checking room availability for ${nights} night${nights > 1 ? "s" : ""}...</div>
                                `);
                            const bookingId = parseInt($("#unified_ID").val() || 0);
                            let url = `/api/rooms/lists?check_in=${encodeURIComponent(checkIn)}&check_out=${encodeURIComponent(checkOut)}`;
                            if (bookingId > 0) {
                            url += `&exclude_booking_id=${encodeURIComponent(bookingId)}`;
                            }

                            $.ajax({
                            url: url,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            if (requestSequence !== unifiedRoomsRequestSequence || checkIn !== $("#unified_CHECK_IN_DATE").val() || checkOut !== $("#unified_CHECK_OUT_DATE").val()) return;
                            const json = typeof resp === "string" ? JSON.parse(resp) : resp;
                            if (json && json.SUCCESS && Array.isArray(json.RS)) {
                            unifiedAvailableRooms = json.RS;
                            const availCount = unifiedAvailableRooms.filter((r) => parseInt(r.IS_AVAILABLE || 0) === 1 || parseInt(r.CURRENT_BOOKING_ID || 0) === 0).length;
                            if (availCount > 0) {
                            $("#unified_availability_status").html(`
                                                    <div class="alert alert-success py-1 px-3 mb-2 d-flex justify-content-between align-items-center">
                                                        <span><i class="ti ti-circle-check me-1"></i><strong>${availCount} of ${unifiedAvailableRooms.length} rooms available</strong></span>
                                                        <span class="badge bg-success">${nights} night${nights > 1 ? "s" : ""}</span>
                                                    </div>
                                                `);
                            } else {
                            $("#unified_availability_status").html(`
                                                    <div class="alert alert-danger py-1 px-3 mb-2 d-flex justify-content-between align-items-center">
                                                        <span><i class="ti ti-circle-x me-1"></i><strong>Sold Out</strong> - No rooms available for these dates</span>
                                                        <span class="badge bg-danger">${nights} night${nights > 1 ? "s" : ""}</span>
                                                    </div>
                                                `);
                            }

                            let opts = '<option value="">-- Choose Room to Add --</option>';
                            unifiedAvailableRooms.forEach((r) => {
                            const isAvail = parseInt(r.IS_AVAILABLE || 0) === 1 || parseInt(r.CURRENT_BOOKING_ID || 0) === 0;
                            const isSelected = unifiedSelectedRooms.some((sel) => String(sel.ID) === String(r.ID));
                            const rate = parseFloat(r.BASE_RATE || 0);
                            const totalStay = rate * nights;
                            opts += `<option value="${r.ID}" ${!isAvail && !isSelected ? "disabled" : ""} ${isSelected ? "selected" : ""}>
                                                    Room #${r.ROOM_NUMBER} (${r.TYPE || r.CATEGORY || "Room"}) - ₹${rate.toFixed(2)}/nt (Stay: ₹${totalStay.toFixed(2)}) ${!isAvail ? "[Booked]" : ""}
                                                </option>`;
                            });
                            $("#unified_room_quick_select").html(opts);
                            renderUnifiedRoomGridCards();
                            renderUnifiedSelectedRooms();
                            checkUnifiedReservationConflict();
                            }
                            },
                                    error: () => {
                            if (requestSequence !== unifiedRoomsRequestSequence) return;
                            $("#unified_availability_status").html('<div class="alert alert-danger py-1 px-3 mb-2">Error checking room availability.</div>');
                            },
                            });
                            };
                            window.renderUnifiedRoomGridCards = function () {
                            const search = ($("#unified_room_search_filter").val() || "").toLowerCase().trim();
                            let html = "";
                            const filtered = unifiedAvailableRooms.filter((r) => {
                            if (search && !String(r.ROOM_NUMBER || "").toLowerCase().includes(search)) return false;
                            return true;
                            });
                            filtered.forEach((room) => {
                            const isSelected = unifiedSelectedRooms.some((sel) => String(sel.ID) === String(room.ID));
                            const isAvail = parseInt(room.IS_AVAILABLE || 0) === 1 || parseInt(room.CURRENT_BOOKING_ID || 0) === 0;
                            const rate = parseFloat(room.BASE_RATE || 0);
                            html += `
                                        <div class="col-md-4 col-sm-6">
                                            <div class="card p-2 border ${isSelected ? "border-primary bg-soft-primary shadow-sm" : isAvail ? "bg-white" : "bg-light opacity-50"} h-100" 
                                                 style="cursor: ${isAvail ? "pointer" : "not-allowed"};" 
                                                 onclick="${isAvail ? `toggleUnifiedRoom(${room.ID})` : ""}">
                                                <div class="d-flex justify-content-between align-items-start mb-1">
                                                    <strong class="text-dark">#${room.ROOM_NUMBER}</strong>
                                                    <span class="badge ${isAvail ? "bg-success" : "bg-danger"}">${isAvail ? "Available" : "Booked"}</span>
                                                </div>
                                                <small class="text-muted d-block text-truncate">${room.TYPE || room.CATEGORY || "Standard"}</small>
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <span class="small fw-bold text-primary">₹${rate.toFixed(0)}/nt</span>
                                                    ${isSelected ? '<span class="badge bg-primary text-white"><i class="ti ti-check"></i> Selected</span>' : ""}
                                                </div>
                                            </div>
                                        </div>
                                    `;
                            });
                            if (!filtered.length) {
                            html = '<div class="col-12 text-center text-muted py-3">No rooms matching search.</div>';
                            }

                            $("#unified_room_grid_cards").html(html);
                            };
                            function updateUnifiedBaseRate() {
                                const rate = unifiedSelectedRooms.reduce((total, room) => total + (parseFloat(room.BASE_RATE) || 0), 0);
                                const useRoomRate = $("#unified_BOOKING_MODE").val() === "advance" && unifiedSelectedRooms.length > 0;
                                $("#unified_BASE_RATE").val(rate.toFixed(2)).prop("readOnly", useRoomRate);
                            }
                            function updateUnifiedExtraBedRate() {
                                const rate = parseFloat(unifiedSelectedRooms[0]?.EXTRA_BED_CHARGE) || 0;
                                $("#unified_EXTRA_BED_CHARGE").val(rate.toFixed(2));
                            }
                            window.toggleUnifiedRoom = function (roomId) {
                            const previousPrimaryRoomId = unifiedSelectedRooms[0]?.ID;
                            const existingIndex = unifiedSelectedRooms.findIndex((sel) => String(sel.ID) === String(roomId));
                            if (existingIndex > - 1) {
                            unifiedSelectedRooms.splice(existingIndex, 1);
                            } else {
                            const room = unifiedAvailableRooms.find((r) => String(r.ID) === String(roomId)) ||
                                    (tableMaster || []).find((r) => String(r.ID) === String(roomId));
                            if (room) {
                            unifiedSelectedRooms.push({
                            ID: room.ID,
                                    ROOM_NUMBER: room.ROOM_NUMBER || room.TABLE_NUMBER || room.ROOM_NAME,
                                    TYPE: room.TYPE || room.ROOM_TYPE || room.CATEGORY || "Room",
                                    BASE_RATE: parseFloat(room.BASE_RATE || 0),
                                    EXTRA_BED_CHARGE: room.EXTRA_BED_CHARGE,
                            });
                            }
                            }
                            if (previousPrimaryRoomId !== unifiedSelectedRooms[0]?.ID) {
                            updateUnifiedExtraBedRate();
                            }
                            updateUnifiedBaseRate();
                            renderUnifiedSelectedRooms();
                            renderUnifiedRoomGridCards();
                            calculateUnifiedTotals();
                            checkUnifiedReservationConflict();
                            };
                            window.renderUnifiedSelectedRooms = function () {
                            if (!unifiedSelectedRooms.length) {
                            $("#unified_no_rooms_text").removeClass("d-none");
                            $("#unified_selected_rooms_list").html('<span class="text-muted small fst-italic" id="unified_no_rooms_text">No room selected yet. Pick a room above.</span>');
                            $("#unified_ROOM_ID").val("");
                            $("#unified_ROOM_NUMBER").val("");
                            $("#unified_ROOM_TYPE").val("");
                            $("#unified_room_quick_select").val("");
                            return;
                            }

                            $("#unified_no_rooms_text").addClass("d-none");
                            let html = "";
                            const ids = [];
                            const numbers = [];
                            const types = [];
                            unifiedSelectedRooms.forEach((room) => {
                            ids.push(room.ID);
                            numbers.push(room.ROOM_NUMBER);
                            types.push(room.TYPE);
                            html += `
                                        <span class="badge bg-white text-dark border border-primary px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2 shadow-sm">
                                            <i class="ti ti-door text-primary"></i>
                                            <strong>Room #${room.ROOM_NUMBER}</strong> (${room.TYPE}) - ₹${parseFloat(room.BASE_RATE).toFixed(0)}/nt
                                            <button type="button" class="btn-close btn-close-dark btn-sm p-0 ms-1" style="font-size: 8px;" onclick="toggleUnifiedRoom(${room.ID})"></button>
                                        </span>
                                    `;
                            });
                            $("#unified_selected_rooms_list").html(html);
                            $("#unified_ROOM_ID").val(ids.join(","));
                            $("#unified_ROOM_NUMBER").val(numbers[0] || "");
                            $("#unified_ROOM_TYPE").val(types[0] || "");
                            $("#unified_ROOM_PREFERENCE").val(types.join(","));
                            if (unifiedSelectedRooms.length === 1) {
                            $("#unified_room_quick_select").val(unifiedSelectedRooms[0].ID);
                            } else {
                            $("#unified_room_quick_select").val("");
                            }
                            };
                            window.checkUnifiedReservationConflict = function () {
                            const mode = $("#unified_BOOKING_MODE").val();
                            if (mode !== "direct" || !unifiedSelectedRooms.length) {
                            $("#unified_conflict_banner").addClass("d-none").html("");
                            return;
                            }

                            const cin = $("#unified_CHECK_IN_DATE").val();
                            const cout = $("#unified_CHECK_OUT_DATE").val();
                            for (let sel of unifiedSelectedRooms) {
                            const conflict = getDirectCheckinReservationConflict(sel.ID, cin, cout);
                            if (conflict) {
                            $("#unified_conflict_banner").removeClass("d-none").html(`
                                            <div class="alert alert-warning py-2 px-3 mb-2 d-flex align-items-center gap-2">
                                                <i class="ti ti-alert-triangle fs-18 text-warning"></i>
                                                <div class="small">
                                                    <strong>Reservation Warning:</strong> Room #${sel.ROOM_NUMBER} has an upcoming advance reservation for <strong>${conflict.CUSTOMER_NAME}</strong> arriving on <strong>${conflict.CHECK_IN_DATE}</strong>.
                                                </div>
                                            </div>
                                        `);
                            return;
                            }
                            }
                            $("#unified_conflict_banner").addClass("d-none").html("");
                            };
                            window.calculateUnifiedTotals = function () {
                            const nights = Math.max(1, parseInt($("#unified_STAY_NIGHTS").val() || 1));
                            const extraBeds = parseInt($("#unified_EXTRA_BEDS").val() || 0);
                            const bedRatePerNt = parseFloat($("#unified_EXTRA_BED_CHARGE").val() || 0);
                            const discount = parseFloat($("#unified_DISCOUNT_VALUE").val() || 0);
                            const advancePaid = parseFloat($("#unified_ADVANCE_PAID").val() || 0);
                            const totalRoomBaseRate = parseFloat($("#unified_BASE_RATE").val()) || 0;

                            const totalRoomTariff = totalRoomBaseRate * nights;
                            const totalExtraBedTariff = extraBeds * bedRatePerNt * nights;
                            const grossBase = totalRoomTariff + totalExtraBedTariff;
                            const taxable = Math.max(0, grossBase - discount);
                            let gstRate = 0.12;
                            if (typeof getGSTRate === "function") {
                            // GST slab is based on the nightly room tariff,
                            // not the total stay amount or discounted value.
                            const nightlyTaxRateBasis = totalRoomBaseRate + (extraBeds * bedRatePerNt);
                            gstRate = getGSTRate(nightlyTaxRateBasis);
                            } else {
                            const nightlyTaxRateBasis = totalRoomBaseRate + (extraBeds * bedRatePerNt);
                            if (nightlyTaxRateBasis <= 1000) gstRate = 0.0;
                            else if (nightlyTaxRateBasis <= 7500) gstRate = 0.05;
                            else gstRate = 0.18;
                            }

                            const totalTax = taxable * gstRate;
                            const totalAmount = taxable + totalTax;
                            const balanceDue = Math.max(0, totalAmount - advancePaid);
                            $("#unified_BASE_AMOUNT").val(grossBase.toFixed(2));
                            $("#unified_display_taxable").text("₹" + taxable.toFixed(2));
                            $("#unified_tax_label").text(`Tax (${(gstRate * 100).toFixed(0)}% GST)`);
                            $("#unified_display_tax").text("₹" + totalTax.toFixed(2));
                            $("#unified_display_total").text("₹" + totalAmount.toFixed(2));
                            $("#unified_display_balance").text("₹" + balanceDue.toFixed(2));
                            $("#unified_footer_total").text("₹" + totalAmount.toFixed(2));
                            $("#unified_footer_due").text("Due: ₹" + balanceDue.toFixed(2));
                            $("#unified_TAXABLE_AMOUNT").val(taxable.toFixed(2));
                            $("#unified_TOTAL_TAX").val(totalTax.toFixed(2));
                            $("#unified_TOTAL_AMOUNT").val(totalAmount.toFixed(2));
                            $("#unified_BALANCE_AMOUNT").val(balanceDue.toFixed(2));
                            };
                            function clearUnifiedReceivingLedger() {
                                $("#unified_RECEIVING_LEDGER_ID").empty().prop("disabled", true);
                                $("#unified_receiving_ledger_wrap").addClass("d-none");
                            }

                            function showUnifiedReceivingLedgers(ledgers) {
                                const input = $("#unified_RECEIVING_LEDGER_ID");
                                input.empty().append(new Option("Select receiving account", ""));
                                ledgers.forEach(ledger => input.append(new Option(ledger.LEDGER_NAME, ledger.ID)));
                                $("#unified_receiving_ledger_wrap").removeClass("d-none");
                                input.prop("disabled", false).trigger("focus");
                            }

                            window.submitUnifiedBooking = function (e) {
                            if (e) e.preventDefault();
                            const mode = $("#unified_BOOKING_MODE").val();
                            if (mode === "direct" && !hotelCan("direct", "create")) return hotelPermissionDenied();
                            if (mode === "advance" && !hotelCan("advance", "create") && !hotelCan("advance", "update")) return hotelPermissionDenied();
                            const mobile = ($("#unified_MOBILE_NUMBER").val() || "").trim();
                            const fullName = ($("#unified_FULL_NAME").val() || "").trim();
                            const checkIn = $("#unified_CHECK_IN_DATE").val();
                            const checkOut = $("#unified_CHECK_OUT_DATE").val();
                            const roomId = $("#unified_ROOM_ID").val();
                            if (!mobile || mobile.length < 10) {
                            toastr.error("Please enter a valid 10-digit mobile number.");
                            $("#unified_MOBILE_NUMBER").addClass("is-invalid").focus();
                            return;
                            }
                            if (!fullName) {
                            toastr.error("Guest full name is required.");
                            $("#unified_FULL_NAME").addClass("is-invalid").focus();
                            return;
                            }
                            if (!checkIn || !checkOut) {
                            toastr.error("Check-in and check-out dates are required.");
                            return;
                            }
                            if (!roomId) {
                            toastr.error("Please select at least one room to allot.");
                            $("#unified_room_quick_select").addClass("is-invalid").focus();
                            return;
                            }

                            const baseRateInput = document.getElementById("unified_BASE_RATE");
                            if (mode === "direct" && !baseRateInput.reportValidity()) return;
                            if (mode === "direct" && !document.getElementById("unified_RECEIVING_LEDGER_ID").reportValidity()) return;

                            calculateUnifiedTotals();
                            const $btn = $("#unified_submit_btn");
                            $btn.prop("disabled", true).html('<i class="ti ti-loader animate-spin me-1"></i>Processing...');
                            $("#unified_CUSTOMER_NAME").val(fullName);
                            const executeBookingPost = () => {
                                let submitUrl;
                                let postData;
                                if (mode === "direct") {
                                    submitUrl = "/api/bookings/room_book_direct";
                                    postData = $("#unified_booking_form").serialize();
                                } else {
                                    submitUrl = "/api/bookings/save";
                                    const rawMode = $("#unified_PAYMENT_MODE").val() || "Cash";
                                    const modeMap = { CASH: "Cash", CARD: "Card", UPI: "UPI", BANK: "Online", ONLINE: "Online", WALLET: "Wallet", BILL_TO_COMPANY: "Multiple" };
                                    const paymentMode = modeMap[rawMode.toUpperCase()] || "Cash";
                                    postData = {
                                        ID: $("#unified_ID").val() || 0,
                                        CUSTOMER_ID: $("#unified_CUSTOMER_ID").val(),
                                        CUSTOMER_NAME: fullName,
                                        CHECK_IN_DATE: checkIn,
                                        CHECK_OUT_DATE: checkOut,
                                        TOTAL_PAX: $("#unified_TOTAL_PAX").val() || 2,
                                        CHILDREN: $("#unified_CHILDREN").val() || 0,
                                        ROOM_PREFERENCE: $("#unified_ROOM_PREFERENCE").val() || "",
                                        EXTRA_BEDS: $("#unified_EXTRA_BEDS").val() || 0,
                                        ROOM_ID: roomId,
                                        BOOKING_SOURCE: $("#unified_BOOKING_SOURCE").val() || "Phone",
                                        STATUS: $("#unified_STATUS").val() || "Confirmed",
                                        RATE_PLAN_ID: $("#unified_RATE_PLAN_ID").val() || 0,
                                        SPECIAL_REQUESTS: $("#unified_REMARKS").val() || "",
                                        BASE_AMOUNT: $("#unified_BASE_AMOUNT").val() || 0,
                                        DISCOUNT_VALUE: $("#unified_DISCOUNT_VALUE").val() || 0,
                                        ADVANCE_PAID: $("#unified_ADVANCE_PAID").val() || 0,
                                        TAXABLE_AMOUNT: $("#unified_TAXABLE_AMOUNT").val() || 0,
                                        TOTAL_TAX: $("#unified_TOTAL_TAX").val() || 0,
                                        TOTAL_AMOUNT: $("#unified_TOTAL_AMOUNT").val() || 0,
                                        BALANCE_AMOUNT: $("#unified_BALANCE_AMOUNT").val() || 0,
                                        PAYMENT_MODE: paymentMode,
                                        STAY_NIGHTS: $("#unified_STAY_NIGHTS").val() || 1
                                    };
                                }
                                $.ajax({
                                    url: submitUrl,
                                    type: "POST",
                                    data: postData,
                                    headers: {
                                        Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                        mid: <?= Session::getCompanyId() ?>,
                                        uid: <?= Session::getAppUserId() ?>,
                                        channel: "WEB",
                                        "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                                        const json = typeof resp === "string" ? JSON.parse(resp) : resp;
                                        if (parseInt(json.SUCCESS) > 0 || json.SUCCESS === true) {
                                            toastr.success(json.SUB_MESSAGE || (mode === "direct" ? "Guest Checked In Successfully!" : "Reservation Saved Successfully!"));
                                            const offcanvasEl = document.getElementById("unified_booking_sidebar");
                                            const bsOffcanvas = bootstrap.Offcanvas.getInstance(offcanvasEl);
                                            if (bsOffcanvas) bsOffcanvas.hide();
                                            refreshAllDashboardData();
                                        } else {
                                            if (json.MESSAGE === "ROOM_RESERVED_FOR_BOOKING") {
                                                showDirectCheckinReservationAlert(json.RS || null, $("#unified_ROOM_ID").val());
                                            } else {
                                                if (mode === "direct" && json.RS?.REASON === "RECEIVING_LEDGER_REQUIRED" && json.RS.LEDGERS?.length) {
                                                    showUnifiedReceivingLedgers(json.RS.LEDGERS);
                                                }
                                                toastr.error(json.SUB_MESSAGE || json.MESSAGE || "Booking failed");
                                            }
                                        }
                                    },
                                    error: () => {
                                        toastr.error("Server error processing booking.");
                                    },
                                    complete: () => {
                                        $btn.prop("disabled", false).html(`<i class="ti ti-bolt me-1"></i><span>${$("#unified_submit_btn_text").text()}</span>`);
                                    },
                                });
                            };
                            // For advance bookings with a new customer, ensure customer is created first so CUSTOMER_ID is available
                            const currentCustId = parseInt($("#unified_CUSTOMER_ID").val() || 0);
                            if (mode === "advance" && currentCustId === 0) {
                            $.ajax({
                            url: "/api/customer/save",
                                    type: "POST",
                                    data: {
                                    FULL_NAME: fullName,
                                            MOBILE_NUMBER: mobile,
                                            EMAIL: $("#unified_EMAIL").val() || "",
                                            GENDER: $("#unified_GENDER").val() || "Male",
                                            ID_TYPE: $("#unified_ID_TYPE").val() || "",
                                            ID_NUMBER: $("#unified_ID_NUMBER").val() || ""
                                    },
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (custResp) => {
                            try {
                            const custJson = typeof custResp === "string" ? JSON.parse(custResp) : custResp;
                            if (parseInt(custJson.SUCCESS) > 0) {
                            $("#unified_CUSTOMER_ID").val(custJson.SUCCESS);
                            executeBookingPost();
                            } else {
                            // Might already exist with this phone number; fetch it
                            $.ajax({
                            url: `/api/bookings/searchcustomers/${mobile}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (sdata) => {
                            try {
                            const scusts = typeof sdata === "string" ? JSON.parse(sdata) : sdata;
                            if (Array.isArray(scusts) && scusts.length > 0) {
                            $("#unified_CUSTOMER_ID").val(scusts[0].ID);
                            executeBookingPost();
                            return;
                            }
                            } catch (e) {}
                            $btn.prop("disabled", false).html(`<i class="ti ti-bolt me-1"></i><span>${$("#unified_submit_btn_text").text()}</span>`);
                            toastr.error(custJson.SUB_MESSAGE || "Failed to save customer profile.");
                            },
                                    error: () => {
                            $btn.prop("disabled", false).html(`<i class="ti ti-bolt me-1"></i><span>${$("#unified_submit_btn_text").text()}</span>`);
                            toastr.error("Failed to verify customer.");
                            }
                            });
                            }
                            } catch (err) {
                            $btn.prop("disabled", false).html(`<i class="ti ti-bolt me-1"></i><span>${$("#unified_submit_btn_text").text()}</span>`);
                            toastr.error("Failed to process customer creation.");
                            }
                            },
                                    error: () => {
                            $btn.prop("disabled", false).html(`<i class="ti ti-bolt me-1"></i><span>${$("#unified_submit_btn_text").text()}</span>`);
                            toastr.error("Server error while saving customer.");
                            }
                            });
                            } else {
                            executeBookingPost();
                            }
                            };
                            // Unified Event Bindings
                            $(document).on("input keyup", "#unified_MOBILE_NUMBER", function () {
                            const mobile = $(this).val().replace(/\D/g, "");
                            clearTimeout(unifiedCustSearchTimer);
                            if (mobile.length >= 10) {
                            unifiedCustSearchTimer = setTimeout(() => {
                            $.ajax({
                            url: `/api/bookings/searchcustomers/${mobile}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (data) => {
                            try {
                            const customers = typeof data === "string" ? JSON.parse(data) : data;
                            if (Array.isArray(customers) && customers.length > 0) {
                            const cust = customers[0];
                            $("#unified_CUSTOMER_ID").val(cust.ID || 0);
                            $("#unified_FULL_NAME").val(cust.FULL_NAME || cust.NAME || "");
                            $("#unified_CUSTOMER_NAME").val(cust.FULL_NAME || cust.NAME || "");
                            if (cust.EMAIL) $("#unified_EMAIL").val(cust.EMAIL);
                            if (cust.GENDER) $("#unified_GENDER").val(cust.GENDER);
                            if (cust.ID_TYPE) $("#unified_ID_TYPE").val(cust.ID_TYPE);
                            if (cust.ID_NUMBER) $("#unified_ID_NUMBER").val(cust.ID_NUMBER);
                            $("#unified_customer_badge")
                                    .attr("class", "badge bg-soft-success text-success fw-bold")
                                    .html('<i class="ti ti-check me-1"></i>Returning Guest');
                            toastr.info(`Guest recognized: ${cust.FULL_NAME}`);
                            } else {
                            $("#unified_CUSTOMER_ID").val(0);
                            $("#unified_customer_badge")
                                    .attr("class", "badge bg-soft-secondary text-muted")
                                    .text("New Guest");
                            }
                            } catch (e) {
                            console.error("Error parsing customer data", e);
                            }
                            },
                            });
                            }, 300);
                            } else {
                            $("#unified_CUSTOMER_ID").val(0);
                            $("#unified_customer_badge").attr("class", "badge bg-soft-secondary text-muted").text("New Guest");
                            }
                            });
                            $(document).on("change", "#unified_CHECK_IN_DATE, #unified_CHECK_OUT_DATE", function () {
                            const cin = $("#unified_CHECK_IN_DATE").val();
                            const cout = $("#unified_CHECK_OUT_DATE").val();
                            if (!cin || !cout) return;
                            if (new Date(cout) <= new Date(cin)) {
                            toastr.warning("Check-out date must be after check-in date.");
                            const nextDay = new Date(cin);
                            nextDay.setDate(nextDay.getDate() + 1);
                            const nextDayStr = `${nextDay.getFullYear()}-${String(nextDay.getMonth() + 1).padStart(2, "0")}-${String(nextDay.getDate()).padStart(2, "0")}`;
                            $("#unified_CHECK_OUT_DATE").val(nextDayStr);
                            }

                            loadUnifiedRooms($("#unified_CHECK_IN_DATE").val(), $("#unified_CHECK_OUT_DATE").val());
                            calculateUnifiedTotals();
                            });
                            $(document).on("change", "#unified_room_quick_select", function () {
                            const roomId = $(this).val();
                            if (!roomId) return;
                            toggleUnifiedRoom(roomId);
                            });
                            $(document).on("input keyup", "#unified_room_search_filter", function () {
                            renderUnifiedRoomGridCards();
                            });
                            $(document).on("click", "#unified_toggle_room_grid_btn", function () {
                            const wrap = $("#unified_room_grid_wrap");
                            if (wrap.hasClass("d-none")) {
                            wrap.removeClass("d-none");
                            $("#unified_toggle_grid_label").text("Hide Room Grid");
                            renderUnifiedRoomGridCards();
                            } else {
                            wrap.addClass("d-none");
                            $("#unified_toggle_grid_label").text("Browse Room Grid");
                            }
                            });
                            $(document).on("input change", "#unified_BASE_RATE, #unified_EXTRA_BEDS, #unified_EXTRA_BED_CHARGE, #unified_DISCOUNT_VALUE, #unified_ADVANCE_PAID", function () {
                            if (this.id === "unified_ADVANCE_PAID" && !(parseFloat(this.value) > 0)) clearUnifiedReceivingLedger();
                            calculateUnifiedTotals();
                            });
                            $(document).on("change", "#unified_PAYMENT_MODE", clearUnifiedReceivingLedger);
                            $(document).on("reset", "#unified_booking_form", clearUnifiedReceivingLedger);
                            $(document).on("click", "#unified_submit_btn", function (e) {
                            submitUnifiedBooking(e);
                            });
                            // Smart Room Suggestions for Advance Booking
                            const loadRoomSuggestions = () => {
                            const checkIn = $("#CHECK_IN_DATE_advance").val();
                            const checkOut = $("#CHECK_OUT_DATE_advance").val();
                            const roomType = $("#ROOM_PREFERENCE_advance").val();
                            // Validate inputs
                            if (!checkIn || !checkOut) {
                            $("#room_suggestions_panel").slideUp();
                            return;
                            }

                            $("#suggested_rooms_container").html(`
                                <div class="col-12 text-center p-3">
                                    <i class="ti ti-loader animate-spin fs-20 text-primary"></i>
                                    <p class="mt-1 small text-muted">Checking available rooms...</p>
                                </div>
                            `);
                            $("#room_suggestions_panel").slideDown();
                            $.ajax({
                            url: `/api/rooms/lists?check_in=${encodeURIComponent(checkIn)}&check_out=${encodeURIComponent(checkOut)}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                            let roomList = (json && json.SUCCESS && Array.isArray(json.RS)) ? json.RS : (tableMaster || []);
                            const availableRooms = roomList.filter((room) => {
                            const isAvail = (room.IS_AVAILABLE !== undefined)
                                    ? (parseInt(room.IS_AVAILABLE) === 1)
                                    : (parseInt(room.CURRENT_BOOKING_ID || 0) === 0);
                            if (!isAvail) return false;
                            if (roomType) {
                            const rType = (room.TYPE || room.ROOM_TYPE || room.CATEGORY || '').toString().toLowerCase().replace(/[-_]/g, '');
                            const pType = roomType.toString().toLowerCase().replace(/[-_]/g, '');
                            if (pType && rType && !rType.includes(pType) && !pType.includes(rType)) {
                            return false;
                            }
                            }
                            return true;
                            });
                            $("#available_rooms_count").text(availableRooms.length);
                            const container = $("#suggested_rooms_container");
                            container.empty();
                            if (availableRooms.length === 0) {
                            container.html(`
                                            <div class="col-12">
                                                <div class="alert alert-warning py-2">
                                                    <i class="ti ti-alert-circle me-2"></i>
                                                    No rooms available for ${checkIn} to ${checkOut}.
                                                </div>
                                            </div>
                                        `);
                            return;
                            }

                            const selectedRoomIds = ($("#ALLOCATED_ROOM_ID_advance").val() || "")
                                    .split(",")
                                    .filter((id) => id);
                            availableRooms.forEach((room) => {
                            const isSelected = selectedRoomIds.includes(String(room.ID));
                            const cardHtml = `
                                            <div class="col-md-6 col-lg-4 mb-2">
                                                <div class="card room-suggestion-card ${isSelected ? "border-primary shadow-sm" : ""}" 
                                                     style="cursor: pointer; transition: all 0.2s;"
                                                     onclick="selectRoomForBooking(${room.ID})">
                                                    <div class="card-body p-3">
                                                        <div class="d-flex justify-content-between align-items-start mb-1">
                                                            <div>
                                                                <h6 class="mb-0 fw-bold">${room.ROOM_NAME || room.ROOM_NUMBER}</h6>
                                                                <small class="text-muted">Room #${room.ROOM_NUMBER}</small>
                                                            </div>
                                                            ${isSelected ? '<i class="ti ti-circle-check text-primary fs-20"></i>' : ""}
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-1 mb-2">
                                                            <span class="badge bg-light text-dark">
                                                                <i class="ti ti-door-enter me-1"></i>${room.ROOM_TYPE || room.TYPE || "Standard"}
                                                            </span>
                                                            <span class="badge bg-light text-dark">
                                                                <i class="ti ti-users me-1"></i>${room.MAX_OCCUPANCY || 2} Guests
                                                            </span>
                                                        </div>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <span class="text-primary fw-bold">₹${parseFloat(room.BASE_RATE || 0).toFixed(2)}/night</span>
                                                            <button type="button" class="btn btn-sm ${isSelected ? "btn-primary" : "btn-outline-primary"}" 
                                                                    onclick="event.stopPropagation(); selectRoomForBooking(${room.ID})">
                                                                ${isSelected ? '<i class="ti ti-check me-1"></i>Selected' : "Select"}
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        `;
                            container.append(cardHtml);
                            });
                            },
                                    error: () => {
                            $("#suggested_rooms_container").html(`
                                        <div class="col-12">
                                            <div class="alert alert-danger py-2">
                                                <i class="ti ti-alert-triangle me-2"></i>
                                                Error loading rooms. Please try again.
                                            </div>
                                        </div>
                                    `);
                            }
                            });
                            };
                            // Select room for advance booking (supports multiple)
                            const selectRoomForBooking = (roomId) => {
                            const selectedRoom = tableMaster.find(
                                    (r) => parseInt(r.ID) === parseInt(roomId),
                                    );
                            if (!selectedRoom) {
                            toastr.error("Room not found", "Error");
                            return;
                            }

                            let currentIds = ($("#ALLOCATED_ROOM_ID_advance").val() || "")
                                    .split(",")
                                    .filter((id) => id);
                            const index = currentIds.indexOf(String(roomId));
                            if (index > - 1) {
                            // Deselect
                            currentIds.splice(index, 1);
                            toastr.info(
                                    `${selectedRoom.ROOM_NAME || selectedRoom.TABLE_NAME} removed.`,
                                    "Selection Updated",
                                    );
                            } else {
                            // Select
                            currentIds.push(String(roomId));
                            toastr.success(
                                    `${selectedRoom.ROOM_NAME || selectedRoom.TABLE_NAME} added!`,
                                    "Room Added",
                                    );
                            }

                            // Store the selected room IDs and trigger change event
                            $("#ALLOCATED_ROOM_ID_advance").val(currentIds.join(",")).trigger("change");
                            // Update price based on ALL selected rooms
                            calculateTotals_advance();
                            // Refresh the suggestions to show selection
                            loadRoomSuggestions();
                            };
                            // Helper to calculate totals specifically for advance booking
                            const calculateTotals_advance = () => {
                            const selectedRoomIds = ($("#ALLOCATED_ROOM_ID_advance").val() || "")
                                    .split(",")
                                    .filter((id) => id);
                            const checkIn = new Date($("#CHECK_IN_DATE_advance").val());
                            const checkOut = new Date($("#CHECK_OUT_DATE_advance").val());
                            if (
                                    isNaN(checkIn.getTime()) ||
                                    isNaN(checkOut.getTime()) ||
                                    checkOut <= checkIn
                                    )
                                    return;
                            const nights = Math.max(
                                    1,
                                    Math.ceil((checkOut - checkIn) / (1000 * 60 * 60 * 24)),
                                    );
                            let totalBaseAmount = 0;
                            selectedRoomIds.forEach((id) => {
                            const room = tableMaster.find((r) => String(r.ID) === String(id));
                            if (room) {
                            totalBaseAmount += parseFloat(room.BASE_RATE || 0) * nights;
                            }
                            });
                            $("#BASE_AMOUNT_advance").val(totalBaseAmount.toFixed(2)).trigger("change");
                            };
                            // Attach event listeners for advance booking form
                            $(document).ready(function () {
                            $(
                                    "#CHECK_IN_DATE_advance, #CHECK_OUT_DATE_advance, #ROOM_PREFERENCE_advance",
                                    ).on("change", function () {
                            loadRoomSuggestions();
                            });
                            // Initialize wizard navigation
                            initializeBookingWizard();
                            });
                            // Wizard Navigation Logic
                            const initializeBookingWizard = () => {
                            let currentStep = 1;
                            // Step 1: Next - Guest & Dates
                            $("#step1_next").on("click", function () {
                            // Validate Step 1
                            const customer = $("#CUSTOMER_ID_advance").val();
                            const checkIn = $("#CHECK_IN_DATE_advance").val();
                            const checkOut = $("#CHECK_OUT_DATE_advance").val();
                            const guests = $("#TOTAL_PAX_advance").val();
                            if (!customer) {
                            toastr.error("Please select a customer", "Validation Error");
                            return;
                            }
                            if (!checkIn || !checkOut) {
                            toastr.error(
                                    "Please select check-in and check-out dates",
                                    "Validation Error",
                                    );
                            return;
                            }
                            if (new Date(checkOut) <= new Date(checkIn)) {
                            toastr.error(
                                    "Check-out date must be after check-in date",
                                    "Validation Error",
                                    );
                            return;
                            }
                            if (!guests || guests < 1) {
                            toastr.error("Please enter number of guests", "Validation Error");
                            return;
                            }

                            // Move to Step 2
                            goToStep(2);
                            });
                            // Step 2: Back
                            $("#step2_back").on("click", function () {
                            goToStep(1);
                            });
                            // Step 2: Next - Room Selection
                            $("#step2_next").on("click", function () {
                            const roomId = $("#ALLOCATED_ROOM_ID_advance").val();
                            if (!roomId) {
                            toastr.error("Please select a room", "Validation Error");
                            return;
                            }
                            goToStep(3);
                            });
                            // Enable Step 2 Next button when room is selected
                            $(document).on("change", "#ALLOCATED_ROOM_ID_advance", function () {
                            if ($(this).val()) {
                            $("#step2_next").prop("disabled", false);
                            } else {
                            $("#step2_next").prop("disabled", true);
                            }
                            });
                            // Step 3: Back
                            $("#step3_back").on("click", function () {
                            goToStep(2);
                            });
                            // Step 3: Next - Booking Details
                            $("#step3_next").on("click", function () {
                            // Update summary and move to payment
                            updateBookingSummary();
                            goToStep(4);
                            });
                            // Step 4: Back
                            $("#step4_back").on("click", function () {
                            goToStep(3);
                            });
                            // Function to navigate between steps
                            function goToStep(stepNumber) {
                            // Hide all sections
                            $(".wizard-section").hide();
                            // Show target section
                            $(`#wizard_step_${stepNumber}`).fadeIn(300);
                            // Update progress indicator
                            $(".wizard-step").removeClass("active completed");
                            $(".wizard-line").removeClass("completed");
                            // Mark completed steps
                            for (let i = 1; i < stepNumber; i++) {
                            $(`.wizard-step[data-step="${i}"]`).addClass("completed");
                            if (i < 4) {
                            $(`.wizard-step[data-step="${i}"]`)
                                    .next(".wizard-line")
                                    .addClass("completed");
                            }
                            }

                            // Mark current step as active
                            $(`.wizard-step[data-step="${stepNumber}"]`).addClass("active");
                            // Scroll to top of form
                            $(".offcanvas-body").animate({ scrollTop: 0 }, 300);
                            currentStep = stepNumber;
                            }

                            // Update booking summary in Step 4
                            function updateBookingSummary() {
                            const customerName = $("#selected_customer_name").val() || "-";
                            const checkIn = $("#CHECK_IN_DATE_advance").val();
                            const checkOut = $("#CHECK_OUT_DATE_advance").val();
                            const roomId = $("#ALLOCATED_ROOM_ID_advance").val();
                            const guests = $("#TOTAL_PAX_advance").val();
                            const children = $("#CHILDREN_advance").val() || 0;
                            const status = $("#STATUS_advance").val();
                            // Calculate nights
                            const nights =
                                    checkIn && checkOut
                                    ? Math.ceil(
                                            (new Date(checkOut) - new Date(checkIn)) / (1000 * 60 * 60 * 24),
                                            )
                                    : 0;
                            // Get room details (handle multiple)
                            const roomIds = (roomId || "").split(",").filter((id) => id);
                            const selectedRooms = roomIds
                                    .map((id) => tableMaster.find((r) => parseInt(r.ID) === parseInt(id)))
                                    .filter((r) => r);
                            const roomNames = selectedRooms
                                    .map((r) => r.ROOM_NAME || r.TABLE_NAME)
                                    .join(", ");
                            const roomDisplay =
                                    selectedRooms.length > 0
                                    ? `${roomNames} (${selectedRooms.length} Rooms)`
                                    : "-";
                            // Update summary fields
                            $("#summary_customer").text(customerName);
                            $("#summary_dates").text(
                                    checkIn && checkOut ? `${checkIn} to ${checkOut}` : "-",
                                    );
                            $("#summary_nights").text(`${nights} night${nights !== 1 ? "s" : ""}`);
                            $("#summary_room").text(roomDisplay);
                            $("#summary_guests").text(
                                    `${guests} adult${guests > 1 ? "s" : ""}${children > 0 ? `, ${children} child${children > 1 ? "ren" : ""}` : ""}`,
                                    );
                            $("#summary_status").html(
                                    `<span class="badge bg-success">${status}</span>`,
                                    );
                            }
                            };
                            const update_table = (id) => {
                            if (!hotelCan("rooms", "update")) return hotelPermissionDenied();
                            let table = tableMaster.find((item) => parseInt(item.ID) === parseInt(id));
                            if (table) {
                            console.log(table);
                            $("#T_TABLE_NAME").val(table.TABLE_NAME);
                            $("#T_TABLE_NUMBER").val(table.TABLE_NUMBER);
                            $("#T_SEATING_CAPACITY").val(table.SEATING_CAPACITY);
                            $("#T_SECTION").val(table.SECTION);
                            $("#T_ID").val(table.ID);
                            $("#table_create_update_offcanvas").offcanvas("show");
                            }
                            };
                            const submit_table_form = () => {
                            $("#booking_submit_btn").on("click", (e) => {
                            e.preventDefault();
                            if (!hotelCan("direct", "create")) return hotelPermissionDenied();
                            if (checkIsEmpty("#booking_MOBILE_NUMBER")) {
                            toastr.error("Mobile number is required!", "Form Validation");
                            $("#booking_MOBILE_NUMBER").focus();
                            return;
                            }

                            if (checkIsEmpty("#booking_FULL_NAME")) {
                            toastr.error("Guest name is required!", "Form Validation");
                            $("#booking_FULL_NAME").focus();
                            return;
                            }

                            if (!$("#ROOM_ID").val()) {
                            toastr.error(
                                    "Room reference is missing. Please restart check-in.",
                                    "Critical Error",
                                    );
                            return;
                            }

                            calculatePricing();
                            if (parseInt($("#booking_STAY_NIGHTS").val() || 0, 10) <= 0) {
                            toastr.error(
                                    "Check-out date must be after check-in date",
                                    "Form Validation",
                                    );
                            $("#booking_CHECK_OUT_DATE").focus();
                            return;
                            }

                            if (parseHotelAmount($("#booking_TOTAL_AMOUNT").val()) <= 0) {
                            toastr.error(
                                    "Payable amount must be greater than zero",
                                    "Form Validation",
                                    );
                            return;
                            }

                            if (
                                    parseHotelAmount($("#booking_ADVANCE_PAID").val()) >
                                    parseHotelAmount($("#booking_TOTAL_AMOUNT").val())
                                    ) {
                            toastr.error(
                                    "Paid amount cannot be greater than payable amount",
                                    "Form Validation",
                                    );
                            $("#booking_ADVANCE_PAID").focus();
                            return;
                            }
                            const directCheckinConflict = getDirectCheckinReservationConflict(
                                    $("#ROOM_ID").val(),
                                    $("#booking_CHECK_IN_DATE").val(),
                                    $("#booking_CHECK_OUT_DATE").val(),
                                    );
                            if (directCheckinConflict) {
                            showDirectCheckinReservationAlert(
                                    directCheckinConflict,
                                    $("#ROOM_ID").val(),
                                    );
                            return;
                            }
                            //            $("#submit_btn").prop("disabled", true);
                            $.ajax({
                            url: "/api/bookings/room_book_direct",
                                    type: "POST",
                                    data: $("#booking_form_main").serialize(),
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            let json = JSON.parse(resp);
                            let success = parseInt(json.SUCCESS);
                            if (success > 0) {
                            load_table_master();
                            $("#booking_form_main")[0].reset();
                            $("#booking_details_sidebar_main").offcanvas("hide");
                            toastr.success(
                                    json.SUB_MESSAGE || "Room booked successfully!",
                                    "Success",
                                    );
                            } else {
                            if (json.MESSAGE === "ROOM_RESERVED_FOR_BOOKING") {
                            showDirectCheckinReservationAlert(
                                    json.RS || null,
                                    $("#ROOM_ID").val(),
                                    );
                            return;
                            }
                            toastr.error(
                                    json.SUB_MESSAGE || json.MESSAGE || "Failed to process check-in",
                                    "Error",
                                    );
                            }
                            },
                            });
                            });
                            };
                            // Debounce helper
                            function debounce(func, delay) {
                            let timeout;
                            return function () {
                            const context = this;
                            const args = arguments;
                            clearTimeout(timeout);
                            timeout = setTimeout(() => func.apply(context, args), delay);
                            };
                            }

                            const checkcustomerbyphone = () => {
                            const setupPhoneListener = (phoneInputSelector, config) => {
                            $(phoneInputSelector).on(
                                    "keyup",
                                    debounce(function () {
                                    let phone = $(this).val().trim();
                                    let allSelectors = Object.values(config);
                                    if (!phone) {
                                    $(allSelectors.join(",")).val("");
                                    return;
                                    }

                                    $.ajax({
                                    url: "/api/customer/get_by_phone/" + phone,
                                            type: "GET",
                                            headers: {
                                            Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                    mid: <?= Session::getCompanyId() ?>,
                                                    uid: <?= Session::getAppUserId() ?>,
                                                    channel: "WEB",
                                                    "request-on": Date.now(),
                                            },
                                            success: function (resp) {
                                            let json = JSON.parse(resp);
                                            if (parseInt(json.SUCCESS) > 0 && json.RS) {
                                            let customer = json.RS;
                                            if (config.name) $(config.name).val(customer.FULL_NAME || "");
                                            if (config.id) $(config.id).val(customer.ID || "");
                                            if (config.gender)
                                                    $(config.gender).val(customer.GENDER || "Male");
                                            if (config.comingFrom)
                                                    $(config.comingFrom).val(customer.VISIT_FROM || "");
                                            if (config.goingTo)
                                                    $(config.goingTo).val(customer.VISIT_TO || "");
                                            if (config.visitFor)
                                                    $(config.visitFor).val(customer.VISIT_FOR || "");
                                            if (config.idType) $(config.idType).val(customer.ID_TYPE || "");
                                            if (config.idNumber)
                                                    $(config.idNumber).val(customer.ID_NUMBER || "");
                                            if (config.history) {
                                            if (parseInt(customer.STAY_COUNT || 0) > 0) {
                                            $(config.history).html(
                                                    `<i class="ti ti-star-filled text-warning"></i> Returning Guest: ${customer.STAY_COUNT} Stays | Spent: ₹${parseFloat(customer.LIFETIME_SPENT || 0).toFixed(2)}`,
                                                    );
                                            } else {
                                            $(config.history).html(
                                                    `<span class="text-info">New Guest</span>`,
                                                    );
                                            }
                                            }
                                            } else {
                                            $(allSelectors.join(",")).val("");
                                            if (config.history) $(config.history).html("");
                                            }
                                            },
                                            error: function (err) {
                                            console.error("Error fetching customer data", err);
                                            },
                                    });
                                    }, 500),
                                    );
                            };
                            // 1. Main booking sidebar
                            setupPhoneListener("#booking_MOBILE_NUMBER", {
                            name: "#booking_FULL_NAME",
                                    id: "#booking_CUSTOMER_ID",
                                    gender: "#booking_GENDER",
                                    comingFrom: "#booking_COMING_FROM",
                                    goingTo: "#booking_GOING_TO",
                                    visitFor: "#booking_PURPOSE_OF_VISIT",
                                    idType: "#booking_ID_TYPE",
                                    idNumber: "#booking_ID_NUMBER",
                            });
                            // 2. Quick Book sidebar
                            setupPhoneListener("#quick_book_MOBILE_NUMBER", {
                            name: "#quick_book_FULL_NAME",
                                    id: "#quick_book_CUSTOMER_ID",
                                    gender: "#quick_book_GENDER",
                                    comingFrom: "#quick_book_COMING_FROM",
                                    goingTo: "#quick_book_GOING_TO",
                                    visitFor: "#quick_book_PURPOSE_OF_VISIT",
                            });
                            };
                            const ensureRoomDetailsCanvas = () => {
                            let canvas = document.getElementById("Room_details");
                            if (canvas) {
                            return canvas;
                            }

                            const wrapper = document.createElement("div");
                            wrapper.innerHTML = `
    <div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="Room_details" style="width: 60%;">
        <div class="offcanvas-body p-0">
            <div class="page-wrapper-new">
                <div class="content">
                    <div class="page-header justify-content-between mb-4">
                        <h4 id="sidebar_title">Room Details</h4>
                        <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div class="card border-0 bg-soft-primary mb-4">
                                <div class="card-body p-3">
                                    <div class="row align-items-center">
                                        <div class="col-auto"><div class="avatar avatar-lg bg-primary rounded text-white"><i class="ti ti-door-enter fs-24"></i></div></div>
                                        <div class="col">
                                            <h4 class="fw-bold mb-0" id="room_title_display">Room Details</h4>
                                            <p class="text-muted mb-0" id="room_status_display"></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <h5 class="fw-bold  border-bottom pb-2 text-primary"><i class="ti ti-info-circle me-1"></i> Room Basics</h5>
                                    <div class=""><label class="text-muted small d-block">Room Number / Name</label><span class="fw-bold" id="room_number_display">-</span></div>
                                    <div class=""><label class="text-muted small d-block">Type & Category</label><span class="fw-bold" id="room_type_cat_display">-</span></div>
                                    <div class=""><label class="text-muted small d-block">Floor</label><span class="fw-bold" id="room_floor_display">-</span></div>
                                    <div class=""><label class="text-muted small d-block">Occupancy</label><span class="fw-bold" id="room_occ_display">-</span></div>
                                    <div class=""><label class="text-muted small d-block">Base Rate (Per Night)</label><span class="fw-bold text-success" id="room_rate_display">0.00</span></div>
                                </div>
                                <div class="col-md-6">
                                    <h5 class="fw-bold  border-bottom pb-2 text-primary"><i class="ti ti-settings me-1"></i> Facilities & Rules</h5>
                                    <div class=""><label class="text-muted small d-block mb-1">Status Amenities</label><div id="room_amenity_badges" class="d-flex flex-wrap gap-2"></div></div>
                                    <div class=""><label class="text-muted small d-block">Bathroom</label><span class="fw-bold" id="room_bathroom_display">-</span></div>
                                    <div class=""><label class="text-muted small d-block">Extra Bed Policy</label><span class="fw-bold" id="room_extrabed_display">-</span></div>
                                    <div class=""><label class="text-muted small d-block">Accessibility</label><span class="fw-bold" id="room_access_display">-</span></div>
                                </div>
                                <div class="col-12">
                                    <h5 class="fw-bold  border-bottom pb-2 text-primary"><i class="ti ti-notes me-1"></i> Description</h5>
                                    <p class="text-muted" id="room_desc_display">No description provided for this room.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>`;
                            document.body.appendChild(wrapper.firstElementChild);
                            return document.getElementById("Room_details");
                            };
                            window.viewRoomDetails = (roomId) => {
                            if (!roomId) return;
                            const room = tableMaster.find(
                                    (r) => String(getDashboardRoomId(r)) === String(roomId),
                                    );
                            console.log("Room:", room);
                            if (!room) {
                            toastr.error("Room not found");
                            return;
                            }

                            const effectiveStatus = getDashboardEffectiveRoomStatus(room);
                            if (
                            ["Reserved", "Booked", "CheckedIn", "Occupied"].includes(effectiveStatus)
                                    ) {
                            window.loadBookedDetails(roomId, room);
                            }
                            // ROOM NOT BOOKED → SHOW ROOM DETAILS
                            else {
                            const roomDetailsCanvas = ensureRoomDetailsCanvas();
                            if (!roomDetailsCanvas || !window.bootstrap || !bootstrap.Offcanvas) {
                            toastr.error("Room details sidebar is not available");
                            return;
                            }

                            $("#room_title_display").text(room.ROOM_NAME || `Room ${room.ROOM_NUMBER}`);
                            $("#room_status_display").text(`Status: ${effectiveStatus}`);
                            $("#room_number_display").text(
                                    `${room.ROOM_NUMBER} (${room.ROOM_NAME || "N/A"})`,
                                    );
                            $("#room_type_cat_display").text(
                                    `${room.TYPE || "N/A"} - ${room.CATEGORY || "Standard"}`,
                                    );
                            $("#room_floor_display").text(room.FLOOR || "Ground Floor");
                            $("#room_occ_display").text(`${room.MAX_OCCUPANCY || 2} Persons`);
                            $("#room_rate_display").text(`₹${parseFloat(room.BASE_RATE).toFixed(2)}`);
                            // Amenities
                            let amenitiesHtml = "";
                            const amMap = [
                            { key: "HAS_WIFI", label: "WiFi", icon: "ti-wifi" },
                            { key: "HAS_AC", label: "AC", icon: "ti-wind" },
                            { key: "HAS_TV", label: "TV", icon: "ti-device-tv" },
                            { key: "HAS_HEATER", label: "Heater", icon: "ti-flame" },
                            { key: "HAS_MINIBAR", label: "Mini Bar", icon: "ti-glass" },
                            ];
                            amMap.forEach((am) => {
                            if (parseInt(room[am.key]) === 1) {
                            amenitiesHtml += `<span class="badge bg-soft-success text-success border border-success-subtle"><i class="ti ${am.icon} me-1"></i>${am.label}</span>`;
                            }
                            });
                            if (room.IS_PET_FRIENDLY == 1)
                                    amenitiesHtml += `<span class="badge bg-soft-info text-info border border-info-subtle"><i class="ti ti-dog me-1"></i>Pets OK</span>`;
                            if (room.IS_SMOKING_ALLOWED == 1)
                                    amenitiesHtml += `<span class="badge bg-soft-warning text-warning border border-warning-subtle"><i class="ti ti-smoking me-1"></i>Smoking OK</span>`;
                            $("#room_amenity_badges").html(
                                    amenitiesHtml ||
                                    '<span class="text-muted small">No special amenities</span>',
                                    );
                            $("#room_bathroom_display").text(
                                    parseInt(room.ATTACHED_BATHROOM) === 1
                                    ? "Attached Private Bathroom"
                                    : "Common / Not Specified",
                                    );
                            $("#room_extrabed_display").text(
                                    parseInt(room.EXTRA_BED_ALLOWED) === 1
                                    ? `Allowed (₹${room.EXTRA_BED_CHARGE}/bed)`
                                    : "Not Allowed",
                                    );
                            $("#room_access_display").text(
                                    room.BALCONY == 1 ? "Has Balcony" : "Standard Accessibility",
                                    );
                            $("#room_desc_display").text(
                                    room.ROOM_DESCRIPTION ||
                                    "No detailed description available for this room.",
                                    );
                            bootstrap.Offcanvas.getOrCreateInstance(roomDetailsCanvas).show();
                            }
                            };
                            window.loadBookedDetails = (roomId, room) => {
                            $.ajax({
                            url: `/api/bookings/bookedDetails/${roomId}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            console.log("Booked Details Response:", resp);
                            let json = JSON.parse(resp);
                            let success = parseInt(json.SUCCESS);
                            if (success > 0 && json.RS) {
                            const b = json.RS;
                            $("#b_code_display").text(b.BOOKING_CODE || "N/A");
                            $("#b_main_status")
                                    .text(b.BOOKING_STATUS || "Occupied")
                                    .removeClass()
                                    .addClass(
                                            `badge ${b.BOOKING_STATUS === "CheckedOut" ? "bg-success" : "bg-primary"}`,
                                            );
                            $("#b_guest_name").text(b.FULL_NAME || "Guest");
                            $("#b_guest_phone").text(b.MOBILE_NUMBER || "Not Provided");
                            $("#b_guest_id_info").text(
                                    b.ID_TYPE
                                    ? `${b.ID_TYPE.toUpperCase()}: ${b.ID_NUMBER || "No Number"}`
                                    : "No ID Proof Added",
                                    );
                            $("#b_checkin_date").text(b.BOOKING_CHECK_IN_DATE || "-");
                            $("#b_checkout_date").text(b.BOOKING_CHECK_OUT_DATE || "-");
                            $("#b_room_occ_info").text(
                                    `${b.ROOM_NUMBER} (${b.ROOM_NAME || "Standard"}) | Guests: ${b.PAX || 1}A, ${b.CHILDREN || 0}C`,
                                    );
                            $("#b_stay_duration").text(`${b.STAY_NIGHTS || 0} Nights`);
                            // Billing
                            $("#b_base_amount").text(
                                    `₹${parseFloat(b.BOOKING_BASE_RATE || 0).toFixed(2)}`,
                                    );
                            $("#b_extra_charge").text(
                                    `₹${parseFloat(b.BOOKING_EXTRA_BED_CHARGE || 0).toFixed(2)}`,
                                    );
                            $("#b_discount_val").text(
                                    `-₹${parseFloat(b.BOOKING_DISCOUNT_VALUE || 0).toFixed(2)}`,
                                    );
                            $("#b_taxable_val").text(
                                    `₹${parseFloat(b.BOOKING_TAXABLE_AMOUNT || 0).toFixed(2)}`,
                                    );
                            $("#b_tax_val").text(
                                    `₹${parseFloat(b.BOOKING_TOTAL_TAX || 0).toFixed(2)}`,
                                    );
                            $("#b_advance_val").text(
                                    `₹${parseFloat(b.ADVANCE_PAID || 0).toFixed(2)}`,
                                    );
                            const total = parseFloat(b.BOOKING_TOTAL_AMOUNT || 0);
                            const paid = parseFloat(b.ADVANCE_PAID || 0);
                            const bal = parseFloat(
                                    b.BOOKING_BALANCE_AMOUNT || Math.max(total - paid, 0),
                                    );
                            $("#b_grand_total").text(`₹${total.toFixed(2)}`);
                            $("#b_balance_val")
                                    .text(formatHotelAmount(bal))
                                    .toggleClass("text-danger", bal > 0)
                                    .toggleClass("text-success", bal <= 0);
                            $("#b_payment_status").text(
                                    `Status: ${b.PAYMENT_STATUS || (bal <= 0 ? "PAID" : "DUE")}`,
                                    );
                            $("#b_notes_display").text(
                                    b.NOTES || "No special instructions provided.",
                                    );
                            renderRoomShiftHistory(b.ROOM_HISTORY || []);
                            // Store master booking ID separately from room-booking row ID.
                            const detailsBookingId = parseInt(
                                    b.BOOKING_ID || b.HOTEL_BOOKING_ID || 0,
                                    );
                            const detailsRoomBookingId = parseInt(
                                    b.BOOKING_ROOM_ID || b.HOTEL_BOOKING_ROOM_ID || b.ID || 0,
                                    );
                            const activeBookingId =
                                    detailsBookingId > 0 ? detailsBookingId : parseInt(b.ID || 0);
                            b.BOOKING_ID = activeBookingId;
                            b.BOOKING_ROOM_ID = detailsRoomBookingId;
                            $("#comp_booking_id").val(activeBookingId);
                            $("#comp_room_id").val(b.ROOM_ID);
                            $("#comp_booking_room_id").val(detailsRoomBookingId);
                            const detailsStatus = (b.BOOKING_STATUS || b.STATUS || "").trim();
                            $("#b_print_final_bill_btn")
                                    .attr("href", `/hmbooking/invoice/${activeBookingId}/final`)
                                    .toggleClass("d-none", detailsStatus !== "CheckedOut");
                            $("#b_shift_room_btn")
                                    .toggleClass(
                                            "d-none",
                                    ["CheckedIn", "Occupied"].indexOf(detailsStatus) === - 1 ||
                                            !hotelCan("roomShift", "create"),
                                            )
                                    .off("click")
                                    .on("click", function () {
                                    window.openRoomShiftPageFromDash(
                                            b.ROOM_ID,
                                            activeBookingId,
                                            detailsRoomBookingId,
                                            );
                                    });
                            window.currentBookingDetailsForChecklist = b;
                            updateCheckInChecklist(b, 0);
                            // Load guest list
                            loadCompanions(activeBookingId);
                            new bootstrap.Offcanvas(
                                    document.getElementById("booked_details"),
                                    ).show();
                            } else {
                            toastr.warning(json.MESSAGE || "No booking details found");
                            }
                            },
                                    error: () => {
                            toastr.error("Failed to load booking details");
                            },
                            });
                            };
                            window.printLastInvoiceForRoom = (roomId) => {
                            if (!roomId || parseInt(roomId) <= 0) {
                            toastr.error("Missing room reference.");
                            return;
                            }

                            $.ajax({
                            url: `/api/bookings/bookedDetails/${roomId}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                            if (parseInt(json.SUCCESS) > 0 && json.RS) {
                            const b = json.RS;
                            const bookingId = parseInt(b.BOOKING_ID || b.ID || 0);
                            const status = (
                                    b.BOOKING_STATUS ||
                                    b.HBR_STATUS ||
                                    b.STATUS ||
                                    ""
                                    ).trim();
                            if (bookingId <= 0) {
                            toastr.warning("No previous booking found for this room.");
                            return;
                            }
                            if (status !== "CheckedOut") {
                            toastr.warning(
                                    "Last booking is not checked out yet. Open Folio for preview bill.",
                                    );
                            return;
                            }
                            window.open(`/hmbooking/invoice/${bookingId}?type=final`, "_blank");
                            } else {
                            toastr.warning(
                                    json.MESSAGE || "No previous booking found for this room.",
                                    );
                            }
                            },
                                    error: () => {
                            toastr.error("Could not find last invoice for this room.");
                            },
                            });
                            };
                            const submit_status = () => {
                            $("#status_btn").on("click", (e) => {
                            e.preventDefault();
                            if (!hotelCan("rooms", "update")) return hotelPermissionDenied();
                            if (checkIsEmpty("#STATUS")) {
                            toastr.error("Status field is required!", "Form Validation", {
                            closeButton: true,
                                    tapToDismiss: false,
                            });
                            $("#STATUS").focus();
                            return;
                            }

                            $.ajax({
                            url: "/api/rooms/update",
                                    type: "POST",
                                    data: $("#status_form_main").serialize(),
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            let json = JSON.parse(resp);
                            let success = parseInt(json.SUCCESS);
                            if (success > 0) {
                            $("#status_sidebar").offcanvas("hide");
                            toastr.success("Status changed successfully!", "Success", {
                            closeButton: true,
                                    tapToDismiss: false,
                            });
                            }
                            },
                            });
                            });
                            };
                            const changeRoomStatus = (id) => {
                            if (!hotelCan("rooms", "update")) return hotelPermissionDenied();
                            $.ajax({
                            url: `/api/rooms/getById/${id}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: function (resp) {
                                    let json = JSON.parse(resp);
                                    if (parseInt(json.SUCCESS) === 1 && json.RS) {
                                    let room = json.RS;
                                    console.log(room);
                                    for (const key in room) {
                                    const field = $(`#${key}`);
                                    if (field.length) {
                                    if (field.is(":checkbox")) {
                                    field.prop("checked", parseInt(room[key]) === 1);
                                    } else {
                                    field.val(room[key]);
                                    }
                                    }
                                    }
                                    $("#Status_ID").val(room.ID);
                                    $("#status_sidebar").offcanvas("show");
                                    } else {
                                    toastr.error("Could not find room data.", "Error");
                                    }
                                    },
                            });
                            };
                            const allotRoom = (id) => {
                            if (!hotelCan("allocation", "create") && !hotelCan("allocation", "update"))
                                    return hotelPermissionDenied();
                            let data = bookingMaster.find((item) => parseInt(item.ID) === parseInt(id));
                            if (data) {
                            console.log(data);
                            $("#booking_id").val(`${data.BOOKING_CODE} -- ${data.CUSTOMER_NAME}`);
                            $("#allocate_BOOKING_ID").val(data.ID);
                            $("#allocate_CHECK_IN_DATE").val(data.CHECK_IN_DATE);
                            $("#allocate_CHECK_OUT_DATE").val(data.CHECK_OUT_DATE);
                            $("#allocate_PAX").val(data.TOTAL_PAX || 0);
                            $("#CHILDREN_al").val(data.CHILDERN);
                            $("#allocate_EXTRA_BEDS").val(data.EXTRA_BEDS);
                            $("#allocate_CUSTOMER_ID").val(data.CUSTOMER_ID);
                            $("#allocate_CUSTOMER_NAME").val(data.CUSTOMER_NAME);
                            $("#allocate_ID").val(0);
                            load_room_list(
                                    function () {
                                    $("#allocate_sidebar").offcanvas("show");
                                    setTimeout(function () {
                                    $("#ROOM_ID_al").focus();
                                    }, 150);
                                    },
                                    $("#allocate_CHECK_IN_DATE").val(),
                                    $("#allocate_CHECK_OUT_DATE").val(),
                                    );
                            }
                            };
                            function getAllocateRoomType(room) {
                            return (room.TYPE || room.ROOM_TYPE || "").toString();
                            }

                            function getAllocateRoomCategory(room) {
                            return (room.CATEGORY || "").toString();
                            }

                            function resetAllocateRoomPricing() {
                            $("#ROOM_ID_al").val("");
                            $("#allocate_ROOM_NUMBER").val("");
                            $("#allocate_ROOM_TYPE").val("");
                            $("#BED_TYPE_al").val("");
                            $("#allocate_BASE_RATE").val(0);
                            $("#EXTRA_BED_CHARGE_al").val(0);
                            AllocatecalculatePricing();
                            }

                            function populateAllocateRoomFilters() {
                            var currentType = $("#allocate_room_type_filter").val() || "";
                            var currentCategory = $("#allocate_room_category_filter").val() || "";
                            var types = {};
                            var categories = {};
                            roomDataList.forEach(function (room) {
                            var type = getAllocateRoomType(room);
                            var category = getAllocateRoomCategory(room);
                            if (type) types[type] = true;
                            if (category) categories[category] = true;
                            });
                            var typeSelect = $("#allocate_room_type_filter");
                            var categorySelect = $("#allocate_room_category_filter");
                            typeSelect.empty().append('<option value="">All Types</option>');
                            categorySelect.empty().append('<option value="">All Categories</option>');
                            Object.keys(types)
                                    .sort()
                                    .forEach(function (type) {
                                    typeSelect.append('<option value="' + type + '">' + type + "</option>");
                                    });
                            Object.keys(categories)
                                    .sort()
                                    .forEach(function (category) {
                                    categorySelect.append(
                                            '<option value="' + category + '">' + category + "</option>",
                                            );
                                    });
                            if (currentType && types[currentType]) typeSelect.val(currentType);
                            if (currentCategory && categories[currentCategory])
                                    categorySelect.val(currentCategory);
                            }

                            function appendRoomOption(select, room) {
                            let displayType = room.ROOM_TYPE || room.TYPE || room.CATEGORY || "";
                            let baseRate = parseHotelAmount(
                                    room.BASE_RATE ||
                                    room.ROOM_RATE ||
                                    room.TARIFF ||
                                    room.RATE ||
                                    room.DEFAULT_RATE ||
                                    0,
                                    );
                            let extraBedCharge = parseHotelAmount(
                                    room.EXTRA_BED_CHARGE || room.EXTRA_BED_RATE || room.EXTRA_BED_AMOUNT || 0,
                                    );
                            let label = displayType
                                    ? `${room.ROOM_NUMBER} - ${displayType}`
                                    : room.ROOM_NUMBER;
                            if (room.CATEGORY) {
                            label += ` - ${room.CATEGORY}`;
                            }
                            if (room.BED_TYPE) {
                            label += ` - ${room.BED_TYPE}`;
                            }
                            if (baseRate > 0) {
                            label += ` - ${formatHotelAmount(baseRate)}/night`;
                            }

                            select.append(
                                    `<option value="${room.ID}" data-base-rate="${baseRate}" data-extra-bed-charge="${extraBedCharge}">${label}</option>`,
                                    );
                            }

                            function formatAllocateRoomFilterLabel(value) {
                            return value ? value.replace(/_/g, " ").replace(/-/g, " ") : "";
                            }

                            function formatAllocateRoomDate(value) {
                            if (!value) return "";
                            var parts = value.split("-");
                            if (parts.length !== 3) return value;
                            return parts[2] + "-" + parts[1] + "-" + parts[0];
                            }

                            function getAllocateNoRoomMessage() {
                            var checkIn = formatAllocateRoomDate($("#allocate_CHECK_IN_DATE").val());
                            var checkOut = formatAllocateRoomDate($("#allocate_CHECK_OUT_DATE").val());
                            var type = formatAllocateRoomFilterLabel(
                                    $("#allocate_room_type_filter").val(),
                                    );
                            var category = formatAllocateRoomFilterLabel(
                                    $("#allocate_room_category_filter").val(),
                                    );
                            var parts = [];
                            if (category) parts.push(category);
                            if (type) parts.push(type);
                            var label = parts.length > 0 ? parts.join(" ") + " room" : "room";
                            if (checkIn && checkOut) {
                            return "No free " + label + " from " + checkIn + " to " + checkOut;
                            }
                            return "No free " + label + " available";
                            }

                            function renderAllocateRoomOptions() {
                            var selectedType = $("#allocate_room_type_filter").val() || "";
                            var selectedCategory = $("#allocate_room_category_filter").val() || "";
                            var roomSelect = $("#ROOM_ID_al");
                            var filteredRooms = roomDataList.filter(function (room) {
                            var typeMatch = !selectedType || getAllocateRoomType(room) === selectedType;
                            var categoryMatch =
                                    !selectedCategory || getAllocateRoomCategory(room) === selectedCategory;
                            return typeMatch && categoryMatch;
                            });
                            roomSelect.empty().append(`<option value="">-- Select Room --</option>`);
                            filteredRooms.forEach(function (room) {
                            appendRoomOption(roomSelect, room);
                            });
                            if (filteredRooms.length === 0) {
                            roomSelect.append(
                                    '<option value="" disabled>' + getAllocateNoRoomMessage() + "</option>",
                                    );
                            }
                            }

                            function load_room_list(done, checkInDate, checkOutDate) {
                            let requestData = {};
                            if (checkInDate && checkOutDate) {
                            requestData.check_in = checkInDate;
                            requestData.check_out = checkOutDate;
                            }
                            $.ajax({
                            url: "/api/rooms/lists",
                                    type: "POST",
                                    data: requestData,
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: function (resp) {
                                    let json = JSON.parse(resp);
                                    if (json.SUCCESS && Array.isArray(json.RS)) {
                                    roomDataList = json.RS.filter(function (room) {
                                    var status = (room.STATUS || "").trim().toLowerCase();
                                    var bookingId = parseInt(room.CURRENT_BOOKING_ID || 0, 10);
                                    var bookingStatus = (room.CURRENT_BOOKING_STATUS || "")
                                            .trim()
                                            .toLowerCase();
                                    // Room is occupied only if booking is active (not checked out/cancelled)
                                    var isOccupied =
                                            bookingId > 0 &&
                                            !["checkedout", "cancelled", "noshow"].includes(bookingStatus);
                                    if (parseInt(json.DATE_FILTERED || 0, 10) > 0) {
                                    return !isOccupied && status !== "dirty";
                                    }
                                    return (status === "available" || status === "") && !isOccupied;
                                    });
                                    console.log("Available rooms:", roomDataList);
                                    let quickBookSelect = $("#quick_book_ROOM_ID");
                                    quickBookSelect.empty();
                                    quickBookSelect.append(
                                            `<option value="">-- Select Available Room --</option>`,
                                            );
                                    populateAllocateRoomFilters();
                                    renderAllocateRoomOptions();
                                    roomDataList.forEach((room) => {
                                    appendRoomOption(quickBookSelect, room);
                                    });
                                    if (roomDataList.length === 0) {
                                    quickBookSelect.append(
                                            `<option value="" disabled>No free rooms available</option>`,
                                            );
                                    }
                                    }
                                    if (typeof done === "function") {
                                    done(roomDataList || []);
                                    }
                                    },
                                    error: function () {
                                    if (typeof done === "function") {
                                    done([]);
                                    }
                                    },
                            });
                            }

                            function setAllocateRoomDetails() {
                            $("#allocate_room_type_filter, #allocate_room_category_filter")
                                    .off("change.allocateFilter")
                                    .on("change.allocateFilter", function () {
                                    resetAllocateRoomPricing();
                                    renderAllocateRoomOptions();
                                    });
                            $("#ROOM_ID_al")
                                    .off("change.allocate input.allocate")
                                    .on("change.allocate input.allocate", function () {
                                    let selectedId = $(this).val();
                                    let selectedOption = $("#ROOM_ID_al option:selected");
                                    if (!selectedId) {
                                    // Clear fields if no room selected
                                    resetAllocateRoomPricing();
                                    return;
                                    }

                                    // Find the selected room in the stored data
                                    let selectedRoom = roomDataList.find((room) => room.ID == selectedId);
                                    if (selectedRoom) {
                                    console.log("Selected room:", selectedRoom); // Check the room object

                                    let baseRate = parseHotelAmount(
                                            selectedRoom.BASE_RATE ||
                                            selectedRoom.ROOM_RATE ||
                                            selectedRoom.TARIFF ||
                                            selectedRoom.RATE ||
                                            selectedRoom.DEFAULT_RATE ||
                                            selectedRoom.BASE_AMOUNT ||
                                            selectedOption.data("base-rate") ||
                                            0,
                                            );
                                    let extraBedCharge = parseHotelAmount(
                                            selectedRoom.EXTRA_BED_CHARGE ||
                                            selectedRoom.EXTRA_BED_RATE ||
                                            selectedRoom.EXTRA_BED_AMOUNT ||
                                            selectedOption.data("extra-bed-charge") ||
                                            0,
                                            );
                                    // Set room details
                                    $("#allocate_ROOM_NUMBER").val(selectedRoom.ROOM_NUMBER || "");
                                    $("#allocate_ROOM_TYPE").val(
                                            selectedRoom.TYPE || selectedRoom.ROOM_TYPE || "",
                                            );
                                    $("#BED_TYPE_al").val(selectedRoom.BED_TYPE || "");
                                    // Set pricing from API fields
                                    $("#allocate_BASE_RATE").val(baseRate.toFixed(2));
                                    $("#EXTRA_BED_CHARGE_al").val(extraBedCharge.toFixed(2));
                                    // Trigger price calculation
                                    AllocatecalculatePricing();
                                    } else {
                                    $("#allocate_BASE_RATE").val(
                                            parseHotelAmount(selectedOption.data("base-rate")).toFixed(2),
                                            );
                                    $("#EXTRA_BED_CHARGE_al").val(
                                            parseHotelAmount(selectedOption.data("extra-bed-charge")).toFixed(2),
                                            );
                                    AllocatecalculatePricing();
                                    }
                                    });
                            }

                            const AlocatingPricingCalculator = () => {
                            $("#allocate_form").on(
                                    "change input",
                                    "#allocate_CHECK_IN_DATE, #allocate_CHECK_OUT_DATE, #allocate_EXTRA_BEDS, #DISCOUNT_TYPE_al, #allocate_DISCOUNT_VALUE",
                                    AllocatecalculatePricing,
                                    );
                            $("#allocate_form").on(
                                    "change",
                                    "#allocate_CHECK_IN_DATE, #allocate_CHECK_OUT_DATE",
                                    function () {
                                    var checkInDate = $("#allocate_CHECK_IN_DATE").val();
                                    var checkOutDate = $("#allocate_CHECK_OUT_DATE").val();
                                    if (checkInDate && checkOutDate) {
                                    resetAllocateRoomPricing();
                                    load_room_list(null, checkInDate, checkOutDate);
                                    }
                                    },
                                    );
                            $("#allocate_BASE_RATE").attr("readonly", true).addClass("bg-light");
                            $("#EXTRA_BED_CHARGE_al").attr("readonly", true).addClass("bg-light");
                            AllocatecalculatePricing();
                            };
                            function AllocatecalculatePricing() {
                            // Get check-in and check-out dates
                            const checkIn = new Date($("#allocate_CHECK_IN_DATE").val());
                            const checkOut = new Date($("#allocate_CHECK_OUT_DATE").val());
                            // Calculate number of nights
                            const nights =
                                    checkOut > checkIn
                                    ? Math.round((checkOut - checkIn) / (1000 * 60 * 60 * 24))
                                    : 0;
                            // Get rate values (these are auto-filled from room data)
                            const baseRate = parseFloat($("#allocate_BASE_RATE").val()) || 0;
                            const extraBeds = parseInt($("#allocate_EXTRA_BEDS").val()) || 0;
                            const extraBedCharge = parseFloat($("#EXTRA_BED_CHARGE_al").val()) || 0;
                            // Calculate sub-total
                            // Base rate per night × nights + Extra beds charge per bed per night × nights
                            const baseAmount = baseRate * nights;
                            const extraBedAmount = extraBeds * extraBedCharge * nights;
                            const subTotal = baseAmount + extraBedAmount;
                            // Calculate discount
                            const discountType = $("#DISCOUNT_TYPE_al").val();
                            const discountValue = parseFloat($("#allocate_DISCOUNT_VALUE").val()) || 0;
                            let discountAmount = 0;
                            if (discountType === "Percentage") {
                            discountAmount = subTotal * (discountValue / 100);
                            } else {
                            // Flat discount
                            discountAmount = discountValue;
                            }

                            // Calculate taxable amount (after discount)
                            const taxableAmount = Math.max(0, subTotal - discountAmount);
                            // Calculate tax based on GST slab
                            const gstRate = getGSTRate(baseRate + extraBedCharge);
                            const totalTax = taxableAmount * gstRate;
                            // Calculate final total
                            const totalAmount = taxableAmount + totalTax;
                            // Update display elements with proper currency formatting
                            $("#display_nights_al").text(nights);
                            $("#display_subtotal_al").text("₹" + subTotal.toFixed(2));
                            $("#display_discount_al").text("₹" + discountAmount.toFixed(2));
                            $("#display_taxable_al").text("₹" + taxableAmount.toFixed(2));
                            $("#tax_label_al").text("Tax (" + gstRate * 100 + "%)");
                            $("#display_tax_al").text("₹" + totalTax.toFixed(2));
                            $("#display_total_al").text("₹" + totalAmount.toFixed(2));
                            // Update hidden form fields (these will be submitted)
                            $("#STAY_NIGHTS_al").val(nights);
                            $("#TAXABLE_AMOUNT_al").val(taxableAmount.toFixed(2));
                            $("#TOTAL_TAX_al").val(totalTax.toFixed(2));
                            $("#TOTAL_AMOUNT_al").val(totalAmount.toFixed(2));
                            }

                            function validateAllocateRoomForm() {
                            var checkInDate = $("#allocate_CHECK_IN_DATE").val();
                            var checkOutDate = $("#allocate_CHECK_OUT_DATE").val();
                            var roomId = $("#ROOM_ID_al").val();
                            var selectedRoom = roomDataList.find(function (room) {
                            return parseInt(room.ID, 10) === parseInt(roomId || 0, 10);
                            });
                            var baseRate = parseHotelAmount($("#allocate_BASE_RATE").val());
                            var stayNights = parseInt($("#STAY_NIGHTS_al").val() || 0, 10);
                            var totalAmount = parseHotelAmount($("#TOTAL_AMOUNT_al").val());
                            if (!checkInDate) {
                            toastr.error("Check-in date is required", "Form Validation", {
                            closeButton: true,
                                    tapToDismiss: false,
                            });
                            $("#allocate_CHECK_IN_DATE").focus();
                            return false;
                            }

                            if (!checkOutDate) {
                            toastr.error("Check-out date is required", "Form Validation", {
                            closeButton: true,
                                    tapToDismiss: false,
                            });
                            $("#allocate_CHECK_OUT_DATE").focus();
                            return false;
                            }

                            if (checkOutDate <= checkInDate) {
                            toastr.error(
                                    "Check-out date must be after check-in date",
                                    "Form Validation",
                            { closeButton: true, tapToDismiss: false },
                                    );
                            $("#allocate_CHECK_OUT_DATE").focus();
                            return false;
                            }

                            if (!roomId) {
                            toastr.error("Room field is required", "Form Validation", {
                            closeButton: true,
                                    tapToDismiss: false,
                            });
                            $("#ROOM_ID_al").focus();
                            return false;
                            }

                            if (!selectedRoom) {
                            toastr.error(
                                    "Selected room is not available for these dates. Please choose another room.",
                                    "Form Validation",
                            { closeButton: true, tapToDismiss: false },
                                    );
                            $("#ROOM_ID_al").focus();
                            return false;
                            }

                            if (baseRate <= 0 && selectedRoom) {
                            var selectedOption = $("#ROOM_ID_al option:selected");
                            var roomBaseRate = parseHotelAmount(
                                    selectedRoom.BASE_RATE ||
                                    selectedRoom.ROOM_RATE ||
                                    selectedRoom.TARIFF ||
                                    selectedRoom.RATE ||
                                    selectedRoom.DEFAULT_RATE ||
                                    selectedRoom.BASE_AMOUNT ||
                                    selectedOption.data("base-rate") ||
                                    0,
                                    );
                            var roomExtraBedCharge = parseHotelAmount(
                                    selectedRoom.EXTRA_BED_CHARGE ||
                                    selectedRoom.EXTRA_BED_RATE ||
                                    selectedRoom.EXTRA_BED_AMOUNT ||
                                    selectedOption.data("extra-bed-charge") ||
                                    0,
                                    );
                            $("#allocate_ROOM_NUMBER").val(selectedRoom.ROOM_NUMBER || "");
                            $("#allocate_ROOM_TYPE").val(
                                    selectedRoom.TYPE || selectedRoom.ROOM_TYPE || "",
                                    );
                            $("#BED_TYPE_al").val(selectedRoom.BED_TYPE || "");
                            $("#allocate_BASE_RATE").val(roomBaseRate.toFixed(2));
                            $("#EXTRA_BED_CHARGE_al").val(roomExtraBedCharge.toFixed(2));
                            AllocatecalculatePricing();
                            baseRate = parseHotelAmount($("#allocate_BASE_RATE").val());
                            stayNights = parseInt($("#STAY_NIGHTS_al").val() || 0, 10);
                            totalAmount = parseHotelAmount($("#TOTAL_AMOUNT_al").val());
                            }

                            if (baseRate <= 0) {
                            toastr.error("Base rate must be greater than zero", "Form Validation", {
                            closeButton: true,
                                    tapToDismiss: false,
                            });
                            $("#ROOM_ID_al").focus();
                            return false;
                            }

                            if (stayNights <= 0) {
                            toastr.error("Stay nights must be greater than zero", "Form Validation", {
                            closeButton: true,
                                    tapToDismiss: false,
                            });
                            $("#allocate_CHECK_OUT_DATE").focus();
                            return false;
                            }

                            if (totalAmount <= 0) {
                            toastr.error("Total amount must be greater than zero", "Form Validation", {
                            closeButton: true,
                                    tapToDismiss: false,
                            });
                            $("#ROOM_ID_al").focus();
                            return false;
                            }

                            return true;
                            }

                            const submit_allocating_form = () => {
                            $("#allocate_submit_btn")
                                    .off("click")
                                    .on("click", function (e) {
                                    e.preventDefault();
                                    if (
                                            !hotelCan("allocation", "create") &&
                                            !hotelCan("allocation", "update")
                                            )
                                            return hotelPermissionDenied();
                                    const $btn = $(this);
                                    // Prevent double click
                                    if ($btn.prop("disabled")) return;
                                    AllocatecalculatePricing();
                                    if (!validateAllocateRoomForm()) return;
                                    if (checkIsEmpty("#ID_TYPE_AL")) {
                                    toastr.error("ID type field is required!", "Form Validation", {
                                    closeButton: true,
                                            tapToDismiss: false,
                                    });
                                    $("#ID_TYPE_AL").focus();
                                    return;
                                    }
                                    if (checkIsEmpty("#ID_NUMBER_AL")) {
                                    toastr.error("ID number field is required!", "Form Validation", {
                                    closeButton: true,
                                            tapToDismiss: false,
                                    });
                                    $("#ID_NUMBER_AL").focus();
                                    return;
                                    }
                                    // Disable button immediately
                                    $btn.prop("disabled", true).text("Processing...");
                                    $.ajax({
                                    url: "/api/room_bookings/save",
                                            type: "POST",
                                            data: new FormData($("#allocate_form")[0]),
                                            processData: false,
                                            contentType: false,
                                            headers: {
                                            Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                    mid: <?= Session::getCompanyId() ?>,
                                                    uid: <?= Session::getAppUserId() ?>,
                                                    channel: "WEB",
                                                    "request-on": Date.now(),
                                            },
                                            success: (resp) => {
                                    let json = JSON.parse(resp);
                                    if (parseInt(json.SUCCESS) > 0) {
                                    let bookingId = $("#allocate_BOOKING_ID").val();
                                    let roomId = $("#ROOM_ID_al").val();
                                    let allocationStatus = $("#allocate_STATUS").val();
                                    if (allocationStatus === "CheckedIn") {
                                    $.ajax({
                                    url: "/api/bookings/ChangeStatus",
                                            type: "POST",
                                            data: {
                                            BOOKING_ID: bookingId,
                                                    ROOM_ID: roomId,
                                                    ACTION: "CHECKIN",
                                            },
                                            headers: {
                                            Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                    mid: <?= Session::getCompanyId() ?>,
                                                    uid: <?= Session::getAppUserId() ?>,
                                                    channel: "WEB",
                                                    "request-on": Date.now(),
                                            },
                                            success: (statusResp) => {
                                    let statusJson = JSON.parse(statusResp);
                                    if (parseInt(statusJson.SUCCESS) > 0) {
                                    console.log("Check-in status updated successfully");
                                    } else {
                                    toastr.warning(
                                            statusJson.SUB_MESSAGE ||
                                            statusJson.MESSAGE ||
                                            "Room allocated, but check-in status sync failed",
                                            );
                                    }
                                    },
                                            error: () => {
                                    toastr.warning(
                                            "Room allocated, but check-in status sync failed",
                                            "Warning",
                                            );
                                    },
                                    });
                                    }

                                    toastr.success(json.SUB_MESSAGE, "Success");
                                    load_table_master();
                                    refreshAllDashboardData();
                                    $("#allocate_sidebar").offcanvas("hide");
                                    $btn.prop("disabled", false).text("Submit");
                                    } else {
                                    toastr.error(json.SUB_MESSAGE, "Error");
                                    $btn.prop("disabled", false).text("Submit");
                                    }
                                    },
                                            error: () => {
                                    toastr.error("An API error occurred.", "Error");
                                    $btn.prop("disabled", false).text("Submit");
                                    },
                                    });
                                    });
                            };
                            //CANCEL RESERVATION WORK
                            const cancelReservation = (id) => {
                            if (!hotelCan("cancelNoShow", "delete")) return hotelPermissionDenied();
                            let data = bookingMaster.find((item) => parseInt(item.ID) === parseInt(id));
                            if (data) {
                            console.log(data);
                            $("#cancel_booking_display").val(
                                    `${data.BOOKING_CODE} -- ${data.CUSTOMER_NAME}`,
                                    );
                            $("#cancel_BOOKING_ID").val(data.ID);
                            $("#cancel_CHECK_IN_DATE").val(data.CHECK_IN_DATE);
                            $("#cancel_CHECK_OUT_DATE").val(data.CHECK_OUT_DATE);
                            $("#cancel_CUSTOMER_ID").val(data.CUSTOMER_ID);
                            $("#cancel_ID").val(data.ID);
                            $("#cancel_STATUS_SELECT").val("Cancelled");
                            $("#cancel_REASON").val(data.CANCEL_REASON || "");
                            $("#cancel_UPDATED_AT").val(data.UPDATED_AT);
                            $("#cancel_sidebar_main").offcanvas("show");
                            }
                            };
                            const submit_delete_reservation = () => {
                            $("#cancel_submit_btn")
                                    .off("click")
                                    .on("click", function (e) {
                                    e.preventDefault();
                                    if (!hotelCan("cancelNoShow", "delete")) return hotelPermissionDenied();
                                    const $btn = $(this);
                                    // Prevent double click
                                    if ($btn.prop("disabled")) return;
                                    // 1. Check if empty
                                    if (checkIsEmpty("#cancel_STATUS_SELECT")) {
                                    toastr.error("Status field is required!", "Form Validation", {
                                    closeButton: true,
                                            tapToDismiss: false,
                                    });
                                    $("#cancel_STATUS_SELECT").focus();
                                    return;
                                    }

                                    // 2. Must be Cancelled
                                    if ($("#cancel_STATUS_SELECT").val() !== "Cancelled") {
                                    toastr.error(
                                            "Status must be set to CANCELLED to proceed.",
                                            "Form Validation",
                                    { closeButton: true, tapToDismiss: false },
                                            );
                                    $("#cancel_STATUS_SELECT").focus();
                                    return;
                                    }

                                    // 3. Reason required
                                    if (checkIsEmpty("#cancel_REASON")) {
                                    toastr.error("Reason field is required!", "Form Validation", {
                                    closeButton: true,
                                            tapToDismiss: false,
                                    });
                                    $("#cancel_REASON").focus();
                                    return;
                                    }

                                    // Disable button immediately
                                    $btn.prop("disabled", true).text("Processing...");
                                    $.ajax({
                                    url: "/api/bookings/Delete_reservation",
                                            type: "POST",
                                            data: $("#cancel_form_main").serialize(),
                                            headers: {
                                            Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                    mid: <?= Session::getCompanyId() ?>,
                                                    uid: <?= Session::getAppUserId() ?>,
                                                    channel: "WEB",
                                                    "request-on": Date.now(),
                                            },
                                            success: (resp) => {
                                    let json = JSON.parse(resp);
                                    if (parseInt(json.SUCCESS) > 0) {
                                    toastr.success(json.SUB_MESSAGE, "Success");
                                    refreshAllDashboardData();
                                    $("#cancel_sidebar_main").offcanvas("hide");
                                    $btn.prop("disabled", false).text("Delete Reservation");
                                    } else {
                                    toastr.error(json.SUB_MESSAGE, "Error");
                                    $btn.prop("disabled", false).text("Delete Reservation");
                                    }
                                    },
                                            error: () => {
                                    toastr.error("An API error occurred.", "Error");
                                    $btn.prop("disabled", false).text("Delete Reservation");
                                    },
                                    });
                                    });
                            };
                            //CHECK_PAYMENT
                            const payment_check = (id) => {
                            let data = checkoutMaster.find((item) => parseInt(item.ID) === parseInt(id));
                            if (data) {
                            console.log(data);
                            $("#payment_booking_id").val(`${data.BOOKING_CODE} -- ${data.FULL_NAME}`);
                            $("#payment_BOOKING_ID").val(data.ID);
                            $("#CHECK_IN_DATE_payment").val(data.CHECK_IN_DATE);
                            $("#CHECK_OUT_DATE_payment").val(data.CHECK_OUT_DATE);
                            $("#payment_CUSTOMER_ID").val(data.CUSTOMER_ID);
                            $("#payment_ID").val(data.ID);
                            $("#payment_UPDATED_AT").val(data.UPDATED_AT);
                            $("#payment_STATUS").val(data.STATUS);
                            $("#payment_STATUS_final").val(data.PAYMENT_STATUS || "Unpaid");
                            $("#payment_booking_STATUS").val(data.STATUS || "CheckedIn");
                            $("#BASE_RATE_payment").val(data.BASE_RATE);
                            $("#EXTRA_BED_CHARGE_payment").val(data.EXTRA_BED_CHARGE);
                            $("#DISCOUNT_TYPE_payment").val(data.DISCOUNT_TYPE);
                            $("#DISCOUNT_VALUE_payment").val(data.DISCOUNT_VALUE);
                            calculatePaymentTotals();
                            $("#payment_sidebar_main").offcanvas("show");
                            }
                            };
                            const calculatePaymentTotals = () => {
                            const checkInDate = new Date($("#CHECK_IN_DATE_payment").val());
                            const checkOutDate = new Date($("#CHECK_OUT_DATE_payment").val());
                            const baseRate = parseFloat($("#BASE_RATE_payment").val()) || 0;
                            const extraBedCharge = parseFloat($("#EXTRA_BED_CHARGE_payment").val()) || 0;
                            const discountType = $("#DISCOUNT_TYPE_payment").val();
                            const discountValue = parseFloat($("#DISCOUNT_VALUE_payment").val()) || 0;
                            // Calculate nights
                            const nights = Math.ceil(
                                    (checkOutDate - checkInDate) / (1000 * 60 * 60 * 24),
                                    );
                            // Calculate subtotal
                            const subtotal = baseRate * nights + extraBedCharge;
                            // Calculate discount
                            let discount = 0;
                            if (discountType === "Flat") {
                            discount = discountValue;
                            } else if (discountType === "Percentage") {
                            discount = (subtotal * discountValue) / 100;
                            }

                            const taxable = subtotal - discount;
                            const gstRate = getGSTRate(baseRate + extraBedCharge);
                            const tax = taxable * gstRate;
                            const total = taxable + tax;
                            $("#display_nights_payment").val(nights);
                            $("#display_subtotal_payment").val(subtotal.toFixed(2));
                            $("#display_discount_payment").val(discount.toFixed(2));
                            $("#display_taxable_payment").val(taxable.toFixed(2));
                            $("#tax_label_payment").text("Tax (" + gstRate * 100 + "%)");
                            $("#display_tax_payment").val(tax.toFixed(2));
                            $("#display_total_payment").val(total.toFixed(2));
                            };
                            const submit_payment = () => {
                            if (checkIsEmpty("#payment_STATUS")) {
                            toastr.error("Status field is required!", "Form Validation", {
                            closeButton: true,
                                    tapToDismiss: false,
                            });
                            $("#payment_STATUS").focus();
                            return;
                            }
                            if (checkIsEmpty("#payment_STATUS_final")) {
                            toastr.error("Payment Status field is required!", "Form Validation", {
                            closeButton: true,
                                    tapToDismiss: false,
                            });
                            $("#payment_STATUS_final").focus();
                            return;
                            }
                            //            $("#submit_btn").prop("disabled", true);
                            $.ajax({
                            url: "/api/bookings/updatepayment",
                                    type: "POST",
                                    data: $("#payment_form_main").serialize(),
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            let json = JSON.parse(resp);
                            if (parseInt(json.SUCCESS) > 0) {
                            toastr.success(json.SUB_MESSAGE, "Success");
                            $("#payment_sidebar_main").offcanvas("hide");
                            if (typeof load__checkout === "function") load__checkout();
                            if (typeof refreshDashboardQuietly === "function")
                                    refreshDashboardQuietly();
                            } else {
                            toastr.error(json.SUB_MESSAGE, "Error");
                            }
                            },
                                    error: () => {
                            toastr.error("An API error occurred.", "Error");
                            },
                            });
                            };
                            const extendStay = (bookingId) => {
                            if (!hotelCan("extendStay", "create") && !hotelCan("extendStay", "update"))
                                    return hotelPermissionDenied();
                            if (!bookingId || parseInt(bookingId) <= 0) {
                            toastr.error("No active room booking found for extension");
                            return;
                            }
                            $.ajax({
                            url: `/api/bookings/get_booking_id/${bookingId}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            const json = typeof resp === "string" ? JSON.parse(resp) : resp;
                            if (parseInt(json.SUCCESS) !== 1 || !json.RS) {
                            toastr.error(json.MESSAGE || json.MASSAGE || "Booking not found");
                            return;
                            }

                            const b = json.RS;
                            const status = (
                                    b.HBR_STATUS ||
                                    b.BOOKING_STATUS ||
                                    b.STATUS ||
                                    ""
                                    ).trim();
                            if (!["CheckedIn", "Occupied"].includes(status)) {
                            toastr.warning(
                                    "Only checked-in / occupied stays can be extended from dashboard",
                                    );
                            return;
                            }
                            CURRENT_EXTEND_BOOKING = b;
                            const nightlyRate = parseFloat(b.BASE_RATE || 0);
                            const extraBedCount = parseInt(b.BOOKING_EXTRA_BEDS || b.EXTRA_BEDS || 0);
                            const extraBedCharge = parseFloat(b.BOOKING_EXTRA_BED_CHARGE || b.EXTRA_BED_CHARGE || 0);
                            const extraBedPerNight = extraBedCount * extraBedCharge;
                            let taxPercent = 0;
                            if (b.TAX_PERCENT && parseFloat(b.TAX_PERCENT) > 0) {
                            taxPercent = parseFloat(b.TAX_PERCENT);
                            } else if (parseFloat(b.TAXABLE_AMOUNT || 0) > 0 && b.TOTAL_TAX !== undefined && b.TOTAL_TAX !== null && parseFloat(b.TOTAL_TAX || 0) >= 0) {
                            taxPercent = (parseFloat(b.TOTAL_TAX) / parseFloat(b.TAXABLE_AMOUNT)) * 100;
                            } else if (parseFloat(b.TOTAL_AMOUNT || 0) > 0 && parseFloat(b.BASE_AMOUNT || 0) > 0) {
                            taxPercent = ((parseFloat(b.TOTAL_AMOUNT) - parseFloat(b.BASE_AMOUNT)) / parseFloat(b.BASE_AMOUNT)) * 100;
                            } else {
                            taxPercent = getGSTRate(nightlyRate) * 100;
                            }
                            if (isNaN(taxPercent) || taxPercent < 0) taxPercent = getGSTRate(nightlyRate) * 100;
                            EXTEND_CACHE = {
                            nightlyRate,
                                    extraBedPerNight,
                                    discount: 0,
                                    taxPercent: taxPercent,
                                    checkIn: b.CHECK_IN_DATE.split(" ")[0],
                                    oldCheckout: b.CHECK_OUT_DATE.split(" ")[0],
                                    existingBalance: parseFloat(b.BALANCE_AMOUNT || 0),
                            };
                            /* ===== STATIC DETAILS ===== */
                            $("#extend_BOOKING_ID").val(b.ID);
                            $("#EXT_CUSTOMER").val(b.FULL_NAME || b.CUSTOMER_NAME || "N/A");
                            $("#EXT_MOBILE_NUMBER").val(b.MOBILE_NUMBER || "");
                            $("#EXT_ROOM").val(b.ROOM_NAME || b.ROOM_NUMBER || "");
                            $("#EXT_ROOM_NUMBER").val(b.ROOM_NUMBER || "");
                            $("#EXT_CHECK_IN").val(EXTEND_CACHE.checkIn);
                            $("#extend_CHECK_OUT").val(EXTEND_CACHE.oldCheckout);
                            $("#extend_CHECK_OUT").attr("min", EXTEND_CACHE.oldCheckout);
                            $("#EXT_BED_COUNT").text(b.BOOKING_EXTRA_BEDS || 0);
                            /* ===== INITIAL CALCULATION ===== */
                            recalculateExtendStay();
                            new bootstrap.Offcanvas("#extend_sidebar").show();
                            },
                                    error: () => {
                            toastr.error("Failed to load booking details for extension");
                            }
                            });
                            };
                            $("#extend_CHECK_OUT").on("change", function () {
                            recalculateExtendStay();
                            });
                            const recalculateExtendStay = () => {
                            if (!EXTEND_CACHE) return;
                            const checkIn = new Date(EXTEND_CACHE.checkIn);
                            const oldCheckout = EXTEND_CACHE.oldCheckout
                                    ? new Date(EXTEND_CACHE.oldCheckout)
                                    : null;
                            const checkOutVal = $("#extend_CHECK_OUT").val();
                            if (!checkOutVal) return;
                            const checkOut = new Date(checkOutVal);
                            const resetExtendAmounts = () => {
                            $("#EXT_NIGHTS").text("0");
                            $("#EXT_BASE_PRICE").text("0.00");
                            $("#EXT_BED_CHARGE").text("0.00");
                            $("#EXT_DISCOUNT_VALUE").text("0.00");
                            $("#EXT_TAXABLE_AMOUNT").text("0.00");
                            $("#EXT_TOTAL_TAX").text("0.00");
                            $("#EXT_TOTAL").text("0.00");
                            $("#EXT_ADVANCE").text(
                                    parseFloat(CURRENT_EXTEND_BOOKING.ADVANCE_PAID || 0).toFixed(2),
                                    );
                            $("#EXT_BALANCE").text(EXTEND_CACHE.existingBalance.toFixed(2));
                            };
                            if (checkOut <= checkIn) {
                            toastr.error("Checkout date must be after check-in");
                            $("#extend_CHECK_OUT").val("");
                            resetExtendAmounts();
                            return;
                            }

                            if (oldCheckout && checkOut <= oldCheckout) {
                            if (checkOut.getTime() !== oldCheckout.getTime()) {
                            toastr.error("New checkout date must be after current checkout date");
                            }
                            $("#extend_CHECK_OUT").val(
                                    CURRENT_EXTEND_BOOKING.CHECK_OUT_DATE.split(" ")[0],
                                    );
                            resetExtendAmounts();
                            return;
                            }

                            /* Additional nights */
                            const nights = Math.ceil((checkOut - oldCheckout) / (1000 * 60 * 60 * 24));
                            const totalNights = Math.ceil((checkOut - checkIn) / (1000 * 60 * 60 * 24));
                            /* Extension amounts */
                            const baseAmount = nights * EXTEND_CACHE.nightlyRate;
                            const extraBedTotal = nights * EXTEND_CACHE.extraBedPerNight;
                            const taxable = Math.max(
                                    baseAmount + extraBedTotal - EXTEND_CACHE.discount,
                                    0,
                                    );
                            const tax = (taxable * EXTEND_CACHE.taxPercent) / 100;
                            const total = taxable + tax;
                            /* Full Stay Total & Net Balance */
                            const fullBaseAmount = totalNights * EXTEND_CACHE.nightlyRate;
                            const fullExtraBed = totalNights * EXTEND_CACHE.extraBedPerNight;
                            const fullTaxable = Math.max(fullBaseAmount + fullExtraBed - EXTEND_CACHE.discount, 0);
                            const fullTax = (fullTaxable * EXTEND_CACHE.taxPercent) / 100;
                            const fullTotal = fullTaxable + fullTax;
                            const advancePaid = parseFloat(CURRENT_EXTEND_BOOKING.ADVANCE_PAID || 0);
                            const balance = Math.max(fullTotal - advancePaid, 0);
                            /* ===== UPDATE UI ===== */
                            $("#EXT_NIGHTS").text(nights);
                            $("#EXT_BASE_PRICE").text(baseAmount.toFixed(2));
                            $("#EXT_BED_CHARGE").text(extraBedTotal.toFixed(2));
                            $("#EXT_DISCOUNT_VALUE").text(EXTEND_CACHE.discount.toFixed(2));
                            $("#EXT_TAXABLE_AMOUNT").text(taxable.toFixed(2));
                            $("#EXT_TOTAL_TAX").text(tax.toFixed(2));
                            $("#EXT_TOTAL").text(total.toFixed(2));
                            $("#EXT_ADVANCE").text(advancePaid.toFixed(2));
                            $("#EXT_BALANCE").text(balance.toFixed(2));
                            };
                            $("#extend_form").on("submit", function (e) {
                            e.preventDefault();
                            if ((parseInt($("#EXT_NIGHTS").text()) || 0) <= 0) {
                            toastr.warning("Select a new checkout date after current checkout date");
                            return;
                            }

                            const payload = {
                            BOOKING_ID: $("#extend_BOOKING_ID").val(),
                                    CHECK_OUT_DATE: $("#extend_CHECK_OUT").val(),
                                    TOTAL_NIGHTS: $("#EXT_NIGHTS").text(),
                                    TAXABLE_AMOUNT: $("#EXT_TAXABLE_AMOUNT").text(),
                                    TAX_AMOUNT: $("#EXT_TOTAL_TAX").text(),
                                    TOTAL_AMOUNT: $("#EXT_TOTAL").text(),
                            };
                            $.ajax({
                            url: "/api/bookings/booking_extend_stay",
                                    type: "POST",
                                    data: payload,
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                            if (parseInt(json.SUCCESS) === 1) {
                            toastr.success(json.MESSAGE || json.MASSAGE || "Stay extended successfully");
                            refreshAllDashboardData();
                            $("#extend_sidebar").offcanvas("hide");
                            } else {
                            toastr.error(json.SUB_MESSAGE || json.MESSAGE || json.MASSAGE || "Extension failed");
                            }
                            },
                                    error: () => {
                            toastr.error("Server error occurred while extending stay");
                            }
                            });
                            });
                            // advance booking here

                            $(document).ready(() => {
                            load_bookings();
                            handleBookingFormSubmission();
                            handleCustomerModal();
                            submit_remove_reservation();
                            setupFormKeyEvents("#advance_booking_form");
                            $("#advance_booking_form").on(
                                    "change input",
                                    "#BASE_AMOUNT_advance, #DISCOUNT_VALUE_advance, #ADVANCE_PAID_advance, #RATE_PLAN_ID_advance",
                                    calculateTotals,
                                    );
                            $("#add_booking_btn").on("click", () => {
                            if (!hotelCan("advance", "create")) return hotelPermissionDenied();
                            $("#sidebar_title_ad").text("New Booking");
                            $("#advance_booking_form")[0].reset();
                            $("#advance_booking_form .is-invalid").removeClass("is-invalid");
                            $("#ID_advance").val(0);
                            $("#selected_customer_name").val("");
                            calculateTotals();
                            $("#booking_details_sidebar").offcanvas("show");
                            });
                            });
                            const load_bookings = () => {
                            $(".datatable11").parent().addClass("table-responsive");
                            if ($(".datatable11").length > 0) {
                            let table = $(".datatable11").DataTable({
                            processing: true,
                                    serverSide: true,
                                    ajax: {
                                    url: "/api/bookings",
                                            type: "POST",
                                            data: (d) => JSON.stringify(d),
                                            headers: {
                                            Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                    mid: <?= Session::getCompanyId() ?>,
                                                    uid: <?= Session::getAppUserId() ?>,
                                                    channel: "WEB",
                                                    "request-on": Date.now(),
                                            },
                                            contentType: "application/json",
                                            dataType: "json",
                                            dataSrc: function (json) {
                                            bookingData = json.data || [];
                                            return bookingData;
                                            },
                                    },
                                    columns: [
                                    {
                                    data: null,
                                            render: (data, type, row, meta) => meta.row + 1,
                                    },
                                    {
                                    data: "BOOKING_CODE",
                                            defaultContent: "",
                                    },
                                    {
                                    data: null,
                                            render: (row) => `
                            ${row.CUSTOMER_NAME ?? ""}<br>
                            ${row.CUSTOMER_PHONE ?? ""}
                        `,
                                    },
                                    {
                                    data: null,
                                            render: (row) => `
                            ${row.CHECK_IN_DATE ?? ""}<br>
                            ${row.CHECK_OUT_DATE ?? ""}
                        `,
                                    },
                                    {
                                    data: "TOTAL_AMOUNT",
                                            render: (d) => (d ? `₹${d}` : ""),
                                    },
                                    {
                                    data: "PAYMENT_STATUS",
                                            defaultContent: "",
                                    },
                                    {
                                    data: "STATUS",
                                            render: (d, type, row) => {
                                    const status =
                                            (d || "").trim() ||
                                            (parseInt(row.IS_ACTIVE || 0) === - 1 || row.CANCEL_REASON
                                                    ? "Cancelled"
                                                    : "");
                                    const colors = {
                                    Pending: "primary",
                                            Confirmed: "success",
                                            CheckedIn: "success",
                                            CheckedOut: "secondary",
                                            Cancelled: "danger",
                                            NoShow: "danger",
                                    };
                                    return `<span class="badge badge-sm bg-${colors[status] || "dark"}">${status || "-"}</span>`;
                                    },
                                    },
                                    {
                                    data: null,
                                            className: "text-center",
                                            render: (row) => `
                            ${(() => {
                                    row.STATUS_DISPLAY =
                                            (row.STATUS || "").trim() ||
                                            (parseInt(row.IS_ACTIVE || 0) === - 1 ||
                                                    row.CANCEL_REASON
                                                    ? "Cancelled"
                                                    : "");
                                    return "";
                                    })()}
                            <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown">
                                <i class="fa fa-ellipsis-v"></i>
                            </a>
                            <ul class="dropdown-menu">
                                <li>
                                    <a class="dropdown-item" onclick="viewBtnClick(${row.ID})">
                                        <i class="fa fa-eye me-2"></i>View
                                    </a>
                                </li>
                                ${
                                            row.STATUS_DISPLAY === "Pending"
                                            ? `
                                    ${
                                            hotelCan("advance", "update")
                                            ? `
                                    <li>
                                        <a class="dropdown-item" onclick="editBtnClick(${row.ID})">
                                            <i class="fa fa-pencil-alt me-2"></i>Edit
                                        </a>
                                    </li>`
                                            : ""
                                            }`
                                            : ""
                                            }
                                ${
                                            row.STATUS_DISPLAY !== "Cancelled"
                                            ? `
                                ${
                                            hotelCan("advance", "delete")
                                            ? `
                                <li>
                                    <a class="dropdown-item" onclick="RemoveReservation(${row.ID})">
                                        <i class="fa fa-trash-alt me-2"></i>Delete
                                    </a>
                                </li>`
                                            : ""
                                            }`
                                            : ""
                                            }
                            </ul>
                        `,
                                    },
                                    ],
                                    pageLength: 25,
                                    ordering: true,
                                    searching: true,
                                    language: {
                                    search: "",
                                            searchPlaceholder: "Search Booking...",
                                            info: "_START_ - _END_ of _TOTAL_ bookings",
                                            paginate: {
                                            next: '<i class="fa fa-angle-right"></i>',
                                                    previous: '<i class="fa fa-angle-left"></i>',
                                            },
                                    },
                                    initComplete: () => {
                            $(".dataTables_filter").appendTo("#tableSearch");
                            $(".dataTables_filter").appendTo(".search-input");
                            },
                            });
                            $("#tableSearch input").on("keyup", function () {
                            table.search(this.value).draw();
                            });
                            }
                            };
                            function calculateTotals() {
                            let base = parseFloat($("#BASE_AMOUNT_advance").val()) || 0;
                            const discount = parseFloat($("#DISCOUNT_VALUE_advance").val()) || 0;
                            const advance = parseFloat($("#ADVANCE_PAID_advance").val()) || 0;
                            // Apply Rate Plan Surcharge for Advance Booking
                            const planId = $("#RATE_PLAN_ID_advance").val();
                            const plan = ratePlanMaster.find((p) => p.ID == planId);
                            if (plan) {
                            const val = parseFloat(plan.SURCHARGE_VALUE) || 0;
                            if (plan.SURCHARGE_TYPE === "Percentage") {
                            base += base * (val / 100);
                            } else {
                            // For advance booking, we don't have night count here usually unless strictly defined
                            // But if we want consistent logic, we could use nights if start/end dates are set
                            const checkIn = new Date($("#CHECK_IN_DATE_advance").val());
                            const checkOut = new Date($("#CHECK_OUT_DATE_advance").val());
                            const nights =
                                    checkOut > checkIn
                                    ? Math.round((checkOut - checkIn) / (1000 * 60 * 60 * 24))
                                    : 1;
                            base += val * nights;
                            }
                            }

                            const taxable = Math.max(0, base - discount);
                            const checkIn = new Date($("#CHECK_IN_DATE_advance").val());
                            const checkOut = new Date($("#CHECK_OUT_DATE_advance").val());
                            const nights = checkOut > checkIn
                                    ? Math.max(1, Math.round((checkOut - checkIn) / (1000 * 60 * 60 * 24)))
                                    : 1;
                            const nightlyTaxRateBasis = base / nights;
                            const gstRate = getGSTRate(nightlyTaxRateBasis);
                            const tax = taxable * gstRate;
                            const total = taxable + tax;
                            const balance = total - advance;
                            $("#display_taxable_advance").text(taxable.toFixed(2));
                            $("#tax_label_advance").text("Tax (" + gstRate * 100 + "% GST)");
                            $("#display_tax_advance").text(tax.toFixed(2));
                            $("#display_total_advance").text(total.toFixed(2));
                            $("#display_balance_advance").text(balance.toFixed(2));
                            $("#TAXABLE_AMOUNT_advance").val(taxable.toFixed(2));
                            $("#TOTAL_TAX_advance").val(tax.toFixed(2));
                            $("#TOTAL_AMOUNT_advance").val(total.toFixed(2));
                            $("#BALANCE_AMOUNT_advance").val(balance.toFixed(2));
                            }

                            function handleCustomerModal() {
                            // Open offcanvas
                            $("#open_customer_modal_btn").on("click", function () {
                            // Reset state
                            $("#customer_search_input").val("");
                            $("#customer_search_results_table tbody").html(
                                    '<tr><td colspan="4" class="text-center">Start searching above.</td></tr>',
                                    );
                            $("#modal_customer_form")[0].reset();
                            $("#modal_customer_form .is-invalid").removeClass("is-invalid");
                            $("#customer_search_add_sidebar").offcanvas("show");
                            });
                            // Search button click
                            $("#customer_search_btn").on("click", function () {
                            const query = $("#customer_search_input").val();
                            if (query.length < 2) {
                            toastr.warning(
                                    "Please enter at least 2 characters to search.",
                                    "Warning",
                                    );
                            return;
                            }
                            $.ajax({
                            url: `/api/bookings/searchcustomers/${query}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (data) => {
                            let customers = JSON.parse(data);
                            let resultsBody = $("#customer_search_results_table tbody");
                            resultsBody.empty();
                            if (customers.length > 0) {
                            customers.forEach((cust) => {
                            resultsBody.append(`
                                    <tr>
                                        <td>${cust.FULL_NAME}</td>
                                        <td>${cust.MOBILE_NUMBER || "N/A"}</td>
                                        <td>${cust.EMAIL || "N/A"}</td>
                                        <td class="text-center">
                                            <button class="btn btn-sm btn-success customer-select-btn" data-id="${cust.ID}" data-name="${cust.FULL_NAME}">Select</button>
                                        </td>
                                    </tr>`);
                            });
                            } else {
                            resultsBody.html(
                                    '<tr><td colspan="4" class="text-center">No customers found matching your criteria.</td></tr>',
                                    );
                            }
                            },
                            });
                            });
                            // Select customer from search results
                            $(document).on("click", ".customer-select-btn", function () {
                            $("#CUSTOMER_ID_advance").val($(this).data("id"));
                            $("#CUSTOMER_NAME_advance").val($(this).data("name"));
                            $("#selected_customer_name").val($(this).data("name"));
                            $("#selected_customer_name").removeClass("is-invalid"); // Clear validation error
                            $("#customer_search_add_sidebar").offcanvas("hide");
                            });
                            // Handle new customer form submission
                            $("#modal_customer_form").on("submit", function (e) {
                            e.preventDefault();
                            if (!hotelCan("customers", "create")) return hotelPermissionDenied();
                            if (
                                    !validateForm("#modal_customer_form", [
                                            "modal_FULL_NAME",
                                            "modal_MOBILE_NUMBER",
                                    ])
                                    ) {
                            toastr.error("Please fill in all required fields.", "Validation Error");
                            return;
                            }

                            const submitBtn = $("#modal_submit_customer_btn");
                            submitBtn.prop("disabled", true).text("Saving...");
                            $.ajax({
                            url: "/api/customer/save", // Use the existing customer save endpoint
                                    type: "POST",
                                    data: $(this).serialize(),
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            let json = JSON.parse(resp);
                            if (parseInt(json.SUCCESS) > 0) {
                            toastr.success("New customer created and selected.", "Success");
                            $("#CUSTOMER_ID").val(json.SUCCESS); // The save API returns the new ID
                            $("#CUSTOMER_NAME").val($("#modal_FULL_NAME").val());
                            $("#selected_customer_name").val($("#modal_FULL_NAME").val());
                            $("#selected_customer_name").removeClass("is-invalid"); // Clear validation error
                            $("#customer_search_add_sidebar").offcanvas("hide");
                            } else {
                            toastr.error(json.SUB_MESSAGE || "Failed to save customer.", "Error");
                            }
                            },
                                    error: () => {
                            toastr.error("An API error occurred.", "Error");
                            },
                                    complete: () => {
                            submitBtn.prop("disabled", false).text("Save & Select Customer");
                            },
                            });
                            });
                            }

                            const handleBookingFormSubmission = () => {
                            $("#submit_btn_booking").on("click", function (e) {
                            e.preventDefault();
                            const id = parseInt($("#ID_advance").val() || 0, 10);
                            if (id > 0 && !hotelCan("advance", "update"))
                                    return hotelPermissionDenied();
                            if (id <= 0 && !hotelCan("advance", "create"))
                                    return hotelPermissionDenied();
                            if (!$("#CUSTOMER_ID_advance").val()) {
                            $("#selected_customer_name").addClass("is-invalid");
                            toastr.error("You must select a customer for the booking.");
                            return;
                            }

                            if (
                                    !validateForm("#advance_booking_form", [
                                            "CHECK_IN_DATE_advance",
                                            "CHECK_OUT_DATE_advance",
                                    ])
                                    ) {
                            toastr.error("Please fill in all required booking dates.");
                            return;
                            }

                            if (!$("#ALLOCATED_ROOM_ID_advance").val()) {
                            toastr.error(
                                    "Please select a room in Step 2 before saving.",
                                    "Validation Error",
                                    );
                            return;
                            }

                            const $btn = $("#submit_btn_booking");
                            $btn.prop("disabled", true).text("Saving...");
                            $.ajax({
                            url: "/api/bookings/save",
                                    type: "POST",
                                    data: $("#advance_booking_form").serialize(),
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            const json = typeof resp === "string" ? JSON.parse(resp) : resp;
                            if (parseInt(json.SUCCESS) > 0) {
                            toastr.success(json.SUB_MESSAGE || "Booking saved");
                            console.log("SAVE RESPONSE:", json);
                            $("#booking_details_sidebar").offcanvas("hide");
                            const table = $(".datatable11").DataTable();
                            table.ajax.reload();
                            } else {
                            toastr.error(json.SUB_MESSAGE || "Save failed");
                            }
                            },
                                    error: () => toastr.error("API error"),
                                    complete: () => $btn.prop("disabled", false).text("Save Booking"),
                            });
                            });
                            };
                            const viewBtnClick = (id) => {
                            console.log("Viewing booking ID:", id);
                            if (!id) {
                            toastr.error("Invalid booking ID");
                            return;
                            }
                            $.ajax({
                            url: `/api/bookings/get_user_id/${id}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            console.log("Booked Details Response:", resp);
                            let json = JSON.parse(resp);
                            let success = parseInt(json.SUCCESS);
                            if (success > 0 && json.RS) {
                            const booking = json.RS;
                            const money = (value) => formatHotelAmount(value || 0);
                            const dateText = (value) => {
                            if (!value) return "-";
                            const parts = String(value).split(" ")[0].split("-");
                            return parts.length === 3
                                    ? `${parts[2]}-${parts[1]}-${parts[0]}`
                                    : value;
                            };
                            const statusText = booking.STATUS || "-";
                            const statusClass =
                                    statusText === "Cancelled"
                                    ? "bg-danger"
                                    : statusText === "Pending"
                                    ? "bg-warning text-dark"
                                    : "bg-primary";
                            $("#checkin_date").text(dateText(booking.CHECK_IN_DATE));
                            $("#checkout_date").text(dateText(booking.CHECK_OUT_DATE));
                            $("#booking_code").text(booking.BOOKING_CODE ?? "-");
                            $("#booking_source").text(booking.BOOKING_SOURCE ?? "-");
                            $("#booking_type").text(booking.BOOKING_TYPE ?? "-");
                            $("#custommer_name").text(booking.CUSTOMER_NAME ?? "-");
                            $("#total_rooms").text(booking.TOTAL_ROOMS ?? "1");
                            $("#extra_bed").text(booking.EXTRA_BEDS ?? "0");
                            $("#base_amount").text(money(booking.BASE_AMOUNT));
                            $("#discount_value").text(money(booking.DISCOUNT_VALUE));
                            $("#taxable_amount").text(money(booking.TAXABLE_AMOUNT));
                            $("#total_tax").text(money(booking.TOTAL_TAX));
                            $("#total_amount").text(money(booking.TOTAL_AMOUNT));
                            $("#advance_paid").text(money(booking.ADVANCE_PAID));
                            $("#balance_amount").text(money(booking.BALANCE_AMOUNT));
                            $("#status")
                                    .removeClass()
                                    .addClass("badge px-3 py-2 " + statusClass)
                                    .text(statusText);
                            new bootstrap.Offcanvas("#advance_details").show();
                            } else {
                            toastr.warning(json.MESSAGE || "No details found");
                            }
                            },
                                    error: () => {
                            toastr.error("Failed to load  details");
                            },
                            });
                            };
                            const editBtnClick = (id) => {
                            if (!hotelCan("advance", "update")) return hotelPermissionDenied();
                            $.ajax({
                            url: `/api/bookings/get_user_id/${id}`,
                                    type: "POST",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            const json = typeof resp === "string" ? JSON.parse(resp) : resp;
                            if (parseInt(json.SUCCESS) > 0 && json.RS) {
                            openUnifiedBooking('advance', json.RS.ROOM_ID || null, json.RS);
                            } else {
                            toastr.error("Failed to fetch booking data");
                            }
                            },
                                    error: (err) => {
                            console.error(err);
                            toastr.error("Server error");
                            },
                            });
                            };
                            const RemoveReservation = (id) => {
                            if (!hotelCan("advance", "delete")) return hotelPermissionDenied();
                            let data = bookingData.find((item) => parseInt(item.ID) === parseInt(id));
                            if (data) {
                            console.log(data);
                            $("#cancelbooking_id").val(`${data.BOOKING_CODE} -- ${data.CUSTOMER_NAME}`);
                            $("#remove_BOOKING_ID").val(data.ID);
                            $("#remove_CHECK_IN_DATE").val(data.CHECK_IN_DATE);
                            $("#remove_CHECK_OUT_DATE").val(data.CHECK_OUT_DATE);
                            $("#remove_CUSTOMER_ID").val(data.CUSTOMER_ID);
                            $("#remove_ID").val(data.ID);
                            $("#remove_CANCEL_REASON").val(data.CANCEL_REASON || "");
                            $("#remove_UPDATED_AT").val(data.UPDATED_AT);
                            $("#remove_reserv_sidebar").offcanvas("show");
                            }
                            };
                            const submit_remove_reservation = () => {
                            $("#remove_reserv_submit_btn").on("click", (e) => {
                            e.preventDefault();
                            if (checkIsEmpty("#remove_STATUS")) {
                            toastr.error("Status field is required!", "Form Validation", {
                            closeButton: true,
                                    tapToDismiss: false,
                            });
                            $("#remove_STATUS").focus();
                            return;
                            }
                            if (checkIsEmpty("#remove_CANCEL_REASON")) {
                            toastr.error("Reason field is required!", "Form Validation", {
                            closeButton: true,
                                    tapToDismiss: false,
                            });
                            $("#remove_CANCEL_REASON").focus();
                            return;
                            }

                            $.ajax({
                            url: "/api/bookings/Delete_reservation",
                                    type: "POST",
                                    data: $("#cancel_reserv__form").serialize(),
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            let json = JSON.parse(resp);
                            if (parseInt(json.SUCCESS) > 0) {
                            toastr.success(json.SUB_MESSAGE, "Success");
                            $("#remove_reserv_sidebar").offcanvas("hide");
                            const table = $(".datatable11").DataTable();
                            table.ajax.reload();
                            } else {
                            toastr.error(json.SUB_MESSAGE, "Error");
                            }
                            },
                                    error: () => {
                            toastr.error("An API error occurred.", "Error");
                            },
                            });
                            });
                            };
                            // room_booking part
                            let bookingDataTable;
                            let bookingDataList = [];
                            let roomDataLists = [];
                            $(document).ready(() => {
                            load_room_bookings();
                            load_room_lists();
                            load_booking_id_list();
                            setCheckAndCheckOutDat();
                            setRoomDetails();
                            handleSubmission();
                            setupFormKeyEvents("#room_booking_form");
                            $("#room_booking_form").on(
                                    "change input",
                                    `
            #room_booking_CHECK_IN_DATE,
            #room_booking_CHECK_OUT_DATE,
            #room_booking_EXTRA_BEDS,
            #room_booking_BASE_RATE,
            #room_booking_EXTRA_BED_CHARGE,
            #room_booking_DISCOUNT_TYPE,
            #room_booking_DISCOUNT_VALUE
        `,
                                    calculatePricing_room,
                                    );
                            });
                            const load_room_bookings = () => {
                            $(".datatable12").parent().addClass("table-responsive");
                            if ($(".datatable12").length > 0) {
                            bookingDataTable = $(".datatable12").DataTable({
                            processing: true,
                                    serverSide: true,
                                    ajax: {
                                    url: "/api/room_bookings",
                                            type: "POST",
                                            data: (d) => JSON.stringify(d),
                                            headers: {
                                            Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                                    mid: <?= Session::getCompanyId() ?>,
                                                    uid: <?= Session::getAppUserId() ?>,
                                                    channel: "WEB",
                                                    "request-on": Date.now(),
                                            },
                                            contentType: "application/json",
                                            dataType: "json",
                                    },
                                    columns: [
                                    {
                                    data: "BOOKING_ID",
                                            render: (d, t, r) =>
                                            `<strong>#${d}</strong> / Room ${r.ROOM_NUMBER || "N/A"}`,
                                    },
                                    {
                                    data: "FULL_NAME",
                                            render: (d, t, r) =>
                                            `<div>${d || "Guest"}</div><small>${r.MOBILE_NUMBER || ""}</small>`,
                                    },
                                    { data: "CHECK_IN_DATE" },
                                    { data: "CHECK_OUT_DATE" },
                                    { data: "STAY_NIGHTS" },
                                    {
                                    data: "TOTAL_AMOUNT",
                                            render: (d) => (d ? `₹${parseFloat(d).toFixed(2)}` : "N/A"),
                                    },
                                    {
                                    data: "STATUS",
                                            render: (d) => {
                                    const colors = {
                                    Available: "success",
                                            Booked: "danger",
                                            Reserved: "info",
                                            CheckedIn: "danger",
                                            Occupied: "danger",
                                            CheckedOut: "warning",
                                            Dirty: "warning",
                                    };
                                    return `<span class="badge bg-${colors[d] || "secondary"}">${d || ""}</span>`;
                                    },
                                    },
                                    {
                                    data: null,
                                            className: "text-center",
                                            orderable: false,
                                            render: (d, t, r) => `
                            <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown">
                                <i class="fa fa-ellipsis-v"></i>
                            </a>
                            <ul class="dropdown-menu">
                                <li>
                                    <a href="javascript:void(0);" class="dropdown-item" onclick="editBookingBtnClick(${r.ID})">
                                        <img src="/assets/img/icons/edit.svg" class="me-2">Edit
                                    </a>
                                </li>
                                ${
                                            r.STATUS !== "Booked"
                                            ? `
                                <li>
                                    <a href="javascript:void(0);" class="dropdown-item" onclick="deleteBookingBtnClick(${r.ID})">
                                        <img src="/assets/img/icons/delete1.svg" class="me-2">Delete
                                    </a>
                                </li>`
                                            : ""
                                            }
                            </ul>`,
                                    },
                                    ],
                            });
                            }
                            };
                            function calculatePricing_room() {
                            const checkInVal = $("#room_booking_CHECK_IN_DATE").val();
                            const checkOutVal = $("#room_booking_CHECK_OUT_DATE").val();
                            const checkIn = checkInVal ? new Date(checkInVal) : null;
                            const checkOut = checkOutVal ? new Date(checkOutVal) : null;
                            const nights =
                                    checkIn && checkOut && checkOut > checkIn
                                    ? Math.round((checkOut - checkIn) / 86400000)
                                    : 0;
                            const baseRate = parseFloat($("#room_booking_BASE_RATE").val()) || 0;
                            const extraBeds = parseInt($("#room_booking_EXTRA_BEDS").val()) || 0;
                            const extraBedCharge =
                                    parseFloat($("#room_booking_EXTRA_BED_CHARGE").val()) || 0;
                            const baseAmount = baseRate * nights;
                            const extraBedAmount = extraBeds * extraBedCharge * nights;
                            const subTotal = baseAmount + extraBedAmount;
                            const discountType = $("#room_booking_DISCOUNT_TYPE").val();
                            const discountValue =
                                    parseFloat($("#room_booking_DISCOUNT_VALUE").val()) || 0;
                            const discountAmount =
                                    discountType === "Percentage"
                                    ? (subTotal * discountValue) / 100
                                    : discountValue;
                            const taxableAmount = Math.max(0, subTotal - discountAmount);
                            const gstRate = getGSTRate(baseRate + (extraBeds * extraBedCharge));
                            const totalTax = taxableAmount * gstRate;
                            const totalAmount = taxableAmount + totalTax;
                            // ✅ FIXED: match correct prefixed display IDs
                            $("#room_booking_display_nights").text(nights);
                            $("#room_booking_display_subtotal").text("₹" + subTotal.toFixed(2));
                            $("#room_booking_display_discount").text("₹" + discountAmount.toFixed(2));
                            $("#room_booking_display_taxable").text("₹" + taxableAmount.toFixed(2));
                            $("#tax_label_rb").text("Tax (" + gstRate * 100 + "%)");
                            $("#room_booking_display_tax").text("₹" + totalTax.toFixed(2));
                            $("#room_booking_display_total").text("₹" + totalAmount.toFixed(2));
                            // hidden fields
                            $("#STAY_NIGHTS").val(nights);
                            $("#room_booking_TAXABLE_AMOUNT").val(taxableAmount.toFixed(2));
                            $("#TOTAL_TAX").val(totalTax.toFixed(2));
                            $("#TOTAL_AMOUNT").val(totalAmount.toFixed(2));
                            }

                            const handleSubmission = () => {
                            $("#submit_btn_room_booking").on("click", function (e) {
                            e.preventDefault();
                            const btn = $(this).prop("disabled", true).text("Saving...");
                            $.ajax({
                            url: "/api/room_bookings/save",
                                    type: "POST",
                                    data: $("#room_booking_form").serialize(),
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            const json = JSON.parse(resp);
                            if (json.SUCCESS > 0) {
                            toastr.success(json.SUB_MESSAGE);
                            $("#room_booking_details_sidebar").offcanvas("hide");
                            bookingDataTable.ajax.reload(null, false);
                            } else {
                            toastr.error(json.SUB_MESSAGE);
                            }
                            },
                                    error: () => toastr.error("API Error"),
                                    complete: () => btn.prop("disabled", false).text("Save Booking"),
                            });
                            });
                            };
                            const editBookingBtnClick = (id) => {
                            $.ajax({
                            url: `/api/bookings/getById/${id}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: function (resp) {
                                    let json = JSON.parse(resp);
                                    if (parseInt(json.SUCCESS) === 1 && json.RS) {
                                    let booking = json.RS;
                                    $("#sidebar_title_room_booking").text(
                                            `Edit Booking for Room ${booking.ROOM_NUMBER}`,
                                            );
                                    for (const key in booking) {
                                    const $element = $(`#room_booking_${key}`);
                                    if ($element.length) {
                                    if (key.endsWith("_DATE") && booking[key]) {
                                    const date = new Date(booking[key]);
                                    $element.val(date.toISOString().split("T")[0]);
                                    } else if ($element.is("select")) {
                                    const value = booking[key];
                                    if ($element.find(`option[value="${value}"]`).length === 0) {
                                    let displayText = value;
                                    if (key === "BOOKING_ID" && booking.BOOKING_CODE) {
                                    displayText = `${booking.BOOKING_CODE} - ${booking.FULL_NAME || ""}`;
                                    } else if (key === "ROOM_ID" && booking.ROOM_NUMBER) {
                                    displayText = `${booking.ROOM_NUMBER} - ${booking.ROOM_TYPE || ""}`;
                                    }

                                    $element.append(
                                            `<option value="${value}">${displayText}</option>`,
                                            );
                                    }

                                    $element.val(value).trigger("change");
                                    } else {
                                    $element.val(booking[key]);
                                    }
                                    }
                                    }
                                    $("#room_booking_ID").val(booking.ID);
                                    $("#room_booking_NOTES").val(booking.NOTES);
                                    calculatePricing_room();
                                    $("#room_booking_details_sidebar").offcanvas("show");
                                    } else {
                                    toastr.error("Could not find booking data.");
                                    }
                                    },
                                    error: function () {
                                    toastr.error("Failed to load booking data.");
                                    },
                            });
                            };
                            const deleteBookingBtnClick = (id) => {
                            if (!confirm("Are you sure you want to delete this booking record?")) return;
                            $.ajax({
                            url: `/api/room_bookings/delete/${id}`,
                                    type: "POST",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            let json = JSON.parse(resp);
                            if (parseInt(json.SUCCESS) === 1) {
                            toastr.success("Booking deleted.", "Success");
                            bookingDataTable.ajax.reload(null, false);
                            if (typeof refreshAllDashboardData === "function") {
                            refreshAllDashboardData();
                            }
                            } else {
                            toastr.error("Failed to delete booking.", "Error");
                            }
                            },
                                    error: () => toastr.error("API error during deletion."),
                            });
                            };
                            function load_room_lists() {
                            $.ajax({
                            url: "/api/rooms/lists",
                                    type: "POST",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: function (resp) {
                                    const json = JSON.parse(resp);
                                    if (json.SUCCESS && Array.isArray(json.RS)) {
                                    roomDataLists = json.RS.filter((r) => r.STATUS?.trim() === "Available");
                                    const roomSelect = $("#room_booking_ROOM_ID");
                                    roomSelect
                                            .empty()
                                            .append(`<option value="">-- Select Room --</option>`);
                                    roomDataLists.forEach((room) => {
                                    const type = room.ROOM_TYPE || room.TYPE || "";
                                    const label = type
                                            ? `${room.ROOM_NUMBER} - ${type}`
                                            : room.ROOM_NUMBER;
                                    roomSelect.append(`<option value="${room.ID}">${label}</option>`);
                                    });
                                    }
                                    },
                            });
                            }

                            function load_booking_id_list() {
                            $.ajax({
                            url: "/api/bookings/lists",
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: function (resp) {
                                    const json = JSON.parse(resp);
                                    if (json.SUCCESS && Array.isArray(json.RS)) {
                                    bookingDataList = json.RS.filter((b) => b.STATUS?.trim() === "Pending");
                                    const bookingSelect = $("#room_booking_BOOKING_ID");
                                    bookingSelect
                                            .empty()
                                            .append(`<option value="">-- Select Booking --</option>`);
                                    bookingDataList.forEach((b) => {
                                    bookingSelect.append(
                                            `<option value="${b.ID}">${b.BOOKING_CODE} - ${b.CUSTOMER_NAME}</option>`,
                                            );
                                    });
                                    }
                                    },
                            });
                            }

                            function setCheckAndCheckOutDat() {
                            $("#room_booking_BOOKING_ID").on("change", function () {
                            const selectedId = $(this).val();
                            if (!selectedId) return;
                            const selectedBooking = bookingDataList.find((b) => b.ID == selectedId);
                            if (selectedBooking) {
                            $("#room_booking_CHECK_IN_DATE").val(selectedBooking.CHECK_IN_DATE || "");
                            $("#room_booking_CHECK_OUT_DATE").val(
                                    selectedBooking.CHECK_OUT_DATE || "",
                                    );
                            $("#room_booking_CUSTOMER_ID").val(selectedBooking.CUSTOMER_ID || 0);
                            calculatePricing_room();
                            }
                            });
                            }

                            function setRoomDetails() {
                            $("#room_booking_ROOM_ID").on("change", function () {
                            const selectedId = $(this).val();
                            if (!selectedId) {
                            $("#room_booking_ROOM_NUMBER").val("");
                            $("#room_booking_ROOM_TYPE").val("");
                            $("#room_booking_BED_TYPE").val("");
                            $("#room_booking_BASE_RATE").val(0);
                            $("#room_booking_EXTRA_BED_CHARGE").val(0);
                            calculatePricing_room();
                            return;
                            }

                            const selectedRoom = roomDataLists.find((r) => r.ID == selectedId);
                            if (selectedRoom) {
                            $("#room_booking_ROOM_NUMBER").val(selectedRoom.ROOM_NUMBER || "");
                            $("#room_booking_ROOM_TYPE").val(
                                    selectedRoom.TYPE || selectedRoom.ROOM_TYPE || "",
                                    );
                            $("#room_booking_BED_TYPE").val(selectedRoom.BED_TYPE || "");
                            $("#room_booking_BASE_RATE").val(parseFloat(selectedRoom.BASE_RATE) || 0);
                            $("#room_booking_EXTRA_BED_CHARGE").val(
                                    parseFloat(selectedRoom.EXTRA_BED_CHARGE) || 0,
                                    );
                            calculatePricing_room();
                            }
                            });
                            }

                            const runNightAudit = () => {
                            if (!hotelCan("nightAudit", "create")) return hotelPermissionDenied();
                            Swal.fire({
                            title: "Run Night Audit?",
                                    text: "This will post daily room charges for all occupied rooms. Continue?",
                                    icon: "warning",
                                    showCancelButton: true,
                                    confirmButtonColor: "#3085d6",
                                    cancelButtonColor: "#d33",
                                    confirmButtonText: "Yes, Post Charges",
                            }).then((result) => {
                            if (result.isConfirmed) {
                            // Show loading
                            Swal.fire({
                            title: "Processing...",
                                    text: "Posting room charges...",
                                    allowOutsideClick: false,
                                    didOpen: () => {
                            Swal.showLoading();
                            },
                            });
                            $.ajax({
                            url: "/api/folio/autoPostRoomCharges",
                                    type: "POST",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            try {
                            const json = JSON.parse(resp);
                            if (json.SUCCESS) {
                            Swal.fire(
                                    "Completed!",
                                    `Night Audit Finished. Posted charges for ${json.CHARGES_POSTED} rooms.`,
                                    "success",
                                    );
                            refreshAllDashboardData();
                            } else {
                            Swal.fire(
                                    "Error",
                                    json.MESSAGE || "Failed to run audit",
                                    "error",
                                    );
                            }
                            } catch (e) {
                            Swal.fire("Error", "Invalid server response", "error");
                            }
                            },
                                    error: () => {
                            Swal.fire("Error", "API connection failed", "error");
                            },
                            });
                            }
                            });
                            };
                            //customer work here
                            let masterList = [];
                            $(document).ready(() => {
                            load_customer_table();
                            handlecustomerFormSubmission();
                            submit_delete_Customer();
                            $("#add_customer_btn").on("click", function () {
                            if (!hotelCan("customers", "create")) return hotelPermissionDenied();
                            $("#sidebar_title_customer").text("Add New Customer");
                            $("#main_customer_form")[0].reset();
                            $("#customerID").val(0);
                            $("#customer_details_sidebar").offcanvas("show");
                            });
                            });
                            const checkIsEmptyRed = (selector) => {
                            const $element = $(selector);
                            if (!$element.val() || $element.val().trim() === "") {
                            $element.css("border", "1px solid red");
                            $element.focus();
                            return true;
                            }
                            $element.css("border", "");
                            return false;
                            };
                            const handlecustomerFormSubmission = () => {
                            $("#customer_submit_btn").on("click", function (e) {
                            e.preventDefault();
                            const id = parseInt($("#customerID").val() || 0, 10);
                            if (id > 0 && !hotelCan("customers", "update"))
                                    return hotelPermissionDenied();
                            if (id <= 0 && !hotelCan("customers", "create"))
                                    return hotelPermissionDenied();
                            if (checkIsEmptyRed("#FULL_NAME_customer")) return;
                            if (checkIsEmptyRed("#MOBILE_NUMBER_customer")) return;
                            const submitBtn = $("#customer_submit_btn");
                            submitBtn.prop("disabled", true).text("Submitting...");
                            $.ajax({
                            url: "/api/customers/save",
                                    type: "POST",
                                    data: $("#main_customer_form").serialize(),
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            let json = JSON.parse(resp);
                            if (parseInt(json.SUCCESS) > 0) {
                            toastr.success(json.SUB_MESSAGE, "Success");
                            $("#customer_details_sidebar").offcanvas("hide");
                            load_customer_table();
                            } else {
                            toastr.error(json.SUB_MESSAGE || "Failed to save customer.", "Error");
                            }
                            },
                                    error: () => {
                            toastr.error("An API error occurred.", "Error");
                            },
                                    complete: () => {
                            submitBtn.prop("disabled", false).text("Submit");
                            },
                            });
                            });
                            };
                            const openQuickBook = () => {
                            openUnifiedBooking('direct');
                            };
                            const resetQuickBookPricing = () => {
                            $("#quick_book_ROOM_NUMBER").val("");
                            $("#quick_book_ROOM_TYPE").val("");
                            $("#quick_book_BED_TYPE").val("");
                            $("#quick_book_BASE_RATE").val("0.00");
                            $("#quick_book_EXTRA_BED_CHARGE").val("0.00");
                            $("#quick_book_STAY_NIGHTS").val("0");
                            $("#quick_book_TAXABLE_AMOUNT").val("0.00");
                            $("#quick_book_TOTAL_TAX").val("0.00");
                            $("#quick_book_TOTAL_AMOUNT").val("0.00");
                            $("#quick_book_BALANCE_AMOUNT").val("0.00");
                            $("#quick_book_display_nights").text("0");
                            $("#quick_book_display_total").text(formatHotelAmount(0));
                            $("#quick_book_display_paid").text(formatHotelAmount(0));
                            $("#quick_book_display_due").text(formatHotelAmount(0));
                            };
                            const getDirectCheckinReservationConflict = (
                                    roomId,
                                    checkInDate,
                                    checkOutDate,
                                    ) => {
                            const selectedRoomId = parseInt(roomId || 0, 10);
                            if (
                                    !selectedRoomId ||
                                    !checkInDate ||
                                    !checkOutDate ||
                                    !Array.isArray(bookingMaster)
                                    ) {
                            return null;
                            }

                            const checkInTs = new Date(checkInDate).getTime();
                            const checkOutTs = new Date(checkOutDate).getTime();
                            if (!checkInTs || !checkOutTs || checkOutTs <= checkInTs) {
                            return null;
                            }

                            const blockedStatuses = [
                                    "Pending",
                                    "Confirmed",
                                    "Reserved",
                                    "Booked",
                                    "Tentative",
                            ];
                            return (
                                    bookingMaster.find(function (booking) {
                                    const status = String(booking.STATUS || "").trim();
                                    if (blockedStatuses.indexOf(status) === - 1) {
                                    return false;
                                    }

                                    const bookingRoomId = parseInt(
                                            booking.CURRENT_ROOM_ID || booking.ROOM_ID || 0,
                                            10,
                                            );
                                    if (bookingRoomId !== selectedRoomId) {
                                    return false;
                                    }

                                    const bookingCheckIn = String(booking.CHECK_IN_DATE || "").split(" ")[0];
                                    const bookingCheckOut = String(booking.CHECK_OUT_DATE || "").split(
                                            " ",
                                            )[0];
                                    if (!bookingCheckIn || !bookingCheckOut) {
                                    return false;
                                    }

                                    const bookingCheckInTs = new Date(bookingCheckIn).getTime();
                                    const bookingCheckOutTs = new Date(bookingCheckOut).getTime();
                                    if (!bookingCheckInTs || !bookingCheckOutTs) {
                                    return false;
                                    }

                                    return bookingCheckInTs < checkOutTs && bookingCheckOutTs > checkInTs;
                                    }) || null
                                    );
                            };
                            const showDirectCheckinReservationAlert = (conflict, roomId) => {
                            const room =
                                    tableMaster.find(
                                            (r) => parseInt(r.ID || r.ROOM_ID || 0, 10) === parseInt(roomId || 0, 10),
                                            ) || {};
                            const roomNumber =
                                    conflict && (conflict.CURRENT_ROOM_NUMBER || conflict.ROOM_NUMBER)
                                    ? conflict.CURRENT_ROOM_NUMBER || conflict.ROOM_NUMBER
                                    : room.ROOM_NUMBER || room.ROOM_NAME || roomId;
                            const bookingCode =
                                    conflict && conflict.BOOKING_CODE
                                    ? conflict.BOOKING_CODE
                                    : "Reserved Booking";
                            const guestName =
                                    conflict && conflict.CUSTOMER_NAME ? conflict.CUSTOMER_NAME : "Guest";
                            const arrival =
                                    conflict && conflict.CHECK_IN_DATE
                                    ? String(conflict.CHECK_IN_DATE).split(" ")[0]
                                    : "";
                            const departure =
                                    conflict && conflict.CHECK_OUT_DATE
                                    ? String(conflict.CHECK_OUT_DATE).split(" ")[0]
                                    : "";
                            const message = `Room ${roomNumber} already has an advance booking (${bookingCode}) for ${guestName}${arrival && departure ? " from " + arrival + " to " + departure : ""}. Please use reservation check-in instead.`;
                            if (typeof Swal !== "undefined") {
                            Swal.fire({
                            title: "Direct Check-In Blocked",
                                    text: message,
                                    icon: "warning",
                                    confirmButtonText: "Open Reservation",
                            }).then(function (result) {
                            if (result.isConfirmed && conflict && conflict.ID) {
                            viewBtnClick(conflict.ID);
                            }
                            });
                            return;
                            }

                            toastr.warning(message, "Direct Check-In Blocked");
                            };
                            const quickBookNights = () => {
                            const checkIn = new Date($("#quick_book_CHECK_IN_DATE").val());
                            const checkOut = new Date($("#quick_book_CHECK_OUT_DATE").val());
                            return checkOut > checkIn
                                    ? Math.round((checkOut - checkIn) / (1000 * 60 * 60 * 24))
                                    : 0;
                            };
                            const calculateQuickBookPricing = () => {
                            const nights = quickBookNights();
                            const baseRate = parseHotelAmount($("#quick_book_BASE_RATE").val());
                            const taxableAmount = Math.max(baseRate * nights, 0);
                            const totalTax = taxableAmount * getGSTRate(baseRate);
                            const totalAmount = taxableAmount + totalTax;
                            const paidAmount = Math.max(
                                    parseHotelAmount($("#quick_book_ADVANCE_PAID").val()),
                                    0,
                                    );
                            const dueAmount = Math.max(totalAmount - paidAmount, 0);
                            $("#quick_book_STAY_NIGHTS").val(nights);
                            $("#quick_book_TAXABLE_AMOUNT").val(taxableAmount.toFixed(2));
                            $("#quick_book_TOTAL_TAX").val(totalTax.toFixed(2));
                            $("#quick_book_TOTAL_AMOUNT").val(totalAmount.toFixed(2));
                            $("#quick_book_BALANCE_AMOUNT").val(dueAmount.toFixed(2));
                            $("#quick_book_display_nights").text(nights);
                            $("#quick_book_display_total").text(formatHotelAmount(totalAmount));
                            $("#quick_book_display_paid").text(formatHotelAmount(paidAmount));
                            $("#quick_book_display_due").text(formatHotelAmount(dueAmount));
                            };
                            $("#quick_book_ROOM_ID").on("change", function () {
                            const selectedId = $(this).val();
                            const selectedRoom = roomDataList.find((r) => r.ID == selectedId);
                            if (selectedRoom) {
                            const selectedOption = $("#quick_book_ROOM_ID option:selected");
                            const baseRate = parseHotelAmount(
                                    selectedRoom.BASE_RATE ||
                                    selectedRoom.ROOM_RATE ||
                                    selectedRoom.TARIFF ||
                                    selectedRoom.RATE ||
                                    selectedOption.data("base-rate") ||
                                    0,
                                    );
                            const extraBedCharge = parseHotelAmount(
                                    selectedRoom.EXTRA_BED_CHARGE ||
                                    selectedRoom.EXTRA_BED_RATE ||
                                    selectedRoom.EXTRA_BED_AMOUNT ||
                                    selectedOption.data("extra-bed-charge") ||
                                    0,
                                    );
                            $("#quick_book_ROOM_NUMBER").val(selectedRoom.ROOM_NUMBER);
                            $("#quick_book_ROOM_TYPE").val(
                                    selectedRoom.TYPE || selectedRoom.ROOM_TYPE || "",
                                    );
                            $("#quick_book_BED_TYPE").val(selectedRoom.BED_TYPE || "");
                            $("#quick_book_BASE_RATE").val(baseRate.toFixed(2));
                            $("#quick_book_EXTRA_BED_CHARGE").val(extraBedCharge.toFixed(2));
                            calculateQuickBookPricing();
                            } else {
                            resetQuickBookPricing();
                            }
                            });
                            $("#quick_book_form").on(
                                    "change input",
                                    "#quick_book_CHECK_IN_DATE, #quick_book_CHECK_OUT_DATE, #quick_book_ADVANCE_PAID",
                                    function () {
                                    calculateQuickBookPricing();
                                    },
                                    );
                            $("#quick_book_form").on(
                                    "change",
                                    "#quick_book_CHECK_IN_DATE, #quick_book_CHECK_OUT_DATE",
                                    function () {
                                    const checkInDate = $("#quick_book_CHECK_IN_DATE").val();
                                    const checkOutDate = $("#quick_book_CHECK_OUT_DATE").val();
                                    if (checkInDate && checkOutDate && checkOutDate > checkInDate) {
                                    resetQuickBookPricing();
                                    load_room_list(null, checkInDate, checkOutDate);
                                    }
                                    },
                                    );
                            $("#quick_book_submit_btn").on("click", function (e) {
                            e.preventDefault();
                            if (!hotelCan("direct", "create")) return hotelPermissionDenied();
                            if (checkIsEmptyRed("#quick_book_MOBILE_NUMBER")) {
                            toastr.error("Mobile Number is required");
                            return;
                            }
                            if (checkIsEmptyRed("#quick_book_FULL_NAME")) {
                            toastr.error("Name is required");
                            return;
                            }
                            if (checkIsEmptyRed("#quick_book_ROOM_ID")) {
                            toastr.error("Room is required");
                            return;
                            }
                            calculateQuickBookPricing();
                            if (parseInt($("#quick_book_STAY_NIGHTS").val() || 0, 10) <= 0) {
                            toastr.error("Check-out date must be after check-in date");
                            return;
                            }
                            if (parseHotelAmount($("#quick_book_BASE_RATE").val()) <= 0) {
                            toastr.error("Selected room base rate is missing");
                            return;
                            }
                            if (parseHotelAmount($("#quick_book_TOTAL_AMOUNT").val()) <= 0) {
                            toastr.error("Payable amount must be greater than zero");
                            return;
                            }
                            if (
                                    parseHotelAmount($("#quick_book_ADVANCE_PAID").val()) >
                                    parseHotelAmount($("#quick_book_TOTAL_AMOUNT").val())
                                    ) {
                            toastr.error("Paid amount cannot be greater than payable amount");
                            $("#quick_book_ADVANCE_PAID").focus();
                            return;
                            }
                            const quickBookConflict = getDirectCheckinReservationConflict(
                                    $("#quick_book_ROOM_ID").val(),
                                    $("#quick_book_CHECK_IN_DATE").val(),
                                    $("#quick_book_CHECK_OUT_DATE").val(),
                                    );
                            if (quickBookConflict) {
                            showDirectCheckinReservationAlert(
                                    quickBookConflict,
                                    $("#quick_book_ROOM_ID").val(),
                                    );
                            return;
                            }

                            const btn = $(this);
                            btn.prop("disabled", true).text("Processing...");
                            $.ajax({
                            url: "/api/bookings/room_book_direct",
                                    type: "POST",
                                    data: $("#quick_book_form").serialize(),
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            const json = JSON.parse(resp);
                            if (json.SUCCESS) {
                            toastr.success("Check-In Successful");
                            $("#quick_book_sidebar").offcanvas("hide");
                            refreshAllDashboardData();
                            } else {
                            if (json.MESSAGE === "ROOM_RESERVED_FOR_BOOKING") {
                            showDirectCheckinReservationAlert(
                                    json.RS || null,
                                    $("#quick_book_ROOM_ID").val(),
                                    );
                            return;
                            }
                            toastr.error(json.SUB_MESSAGE || json.MESSAGE, "Booking Failed");
                            }
                            },
                                    error: () => {
                            toastr.error("Server Error");
                            },
                                    complete: () => {
                            btn.prop("disabled", false).text("Confirm & Check-In");
                            },
                            });
                            });
                            const load_customer_table = () => {
                            $.ajax({
                            url: "/api/customer/load_customers",
                                    type: "POST",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                            let success = parseInt(json.SUCCESS);
                            masterList = success > 0 ? json.RS : [];
                            updateDataTable();
                            },
                                    error: (xhr) => {
                            console.error("Raw response:", xhr.responseText);
                            },
                            });
                            };
                            const updateDataTable = () => {
                            let table = $(".datatable14").DataTable();
                            table.clear();
                            for (let i = 0; i < masterList.length; i++) {
                            let row = masterList[i];
                            let actionItems =
                                    row.IS_ACTIVE == - 1
                                    ? `
                                <li>
                                    <span class="dropdown-item text-muted">
                                        <i class="fa fa-ban me-2"></i>Customer is inactive
                                    </span>
                                </li>
                              `
                                    : `
                                <li>
                                   <a class="dropdown-item" onclick="viewCustomerBtnClick(${row.ID})">
                                        <i class="fa fa-eye me-2"></i>View Details
                                    </a>
                                </li>
                                ${
                                    hotelCan("customers", "update")
                                    ? `<li>
                                    <a class="dropdown-item" onclick="editCustomerBtnClick(${row.ID})">
                                        <i class="fa fa-pencil-alt me-2"></i>Edit Customer
                                    </a>
                                </li>`
                                    : ""
                                    }
                                ${
                                    hotelCan("customers", "delete")
                                    ? `<li>
                                    <a class="dropdown-item" onclick="deleteCustomerBtnClick(${row.ID})">
                                        <i class="fa fa-trash me-2"></i>Delete Customer
                                    </a>
                                </li>`
                                    : ""
                                    }
                              `;
                            let newRow = [
                                    i + 1,
                                    `
                            <span class="${row.VIP == 1 ? "vip-name" : ""}">
                                    ${row.FULL_NAME ?? ""}
                                ${row.VIP == 1 ? '<i class="fa fa-star text-warning me-1" title="VIP Customer"></i>' : ""}
                            </span>
                            `,
                                    `${row.MOBILE_NUMBER ?? ""}<br>${row.EMAIL ?? ""}`,
                                    row.GENDER ?? "",
                                    row.NATIONALITY ?? "",
                                    row.COUNTRY ?? "",
                                    `
                            <div class="text-center">
                                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown">
                                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                                </a>
                                <ul class="dropdown-menu">
                                    ${actionItems}
                                </ul>
                            </div>
                            `,
                            ];
                            table.row.add(newRow);
                            }

                            table.draw();
                            table.column(0).nodes().to$().addClass("text-center");
                            table.column(6).nodes().to$().addClass("text-center");
                            };
                            const editCustomerBtnClick = (id) => {
                            if (!hotelCan("customers", "update")) return hotelPermissionDenied();
                            $.ajax({
                            url: `/api/customers/getById/${id}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: function (resp) {
                                    let json = JSON.parse(resp);
                                    if (parseInt(json.SUCCESS) === 1 && json.RS) {
                                    let customer = json.RS;
                                    $("#sidebar_title_customer").text("Edit Customer");
                                    for (const key in customer) {
                                    const field = $(`#${key}`);
                                    if (field.length) {
                                    if (field.is(":checkbox")) {
                                    field.prop("checked", parseInt(customer[key]) === 1);
                                    } else {
                                    field.val(customer[key]);
                                    }
                                    }
                                    }
                                    $("#customerID").val(customer.ID);
                                    $("#customer_details_sidebar").offcanvas("show");
                                    } else {
                                    toastr.error("Could not find customer data.", "Error");
                                    }
                                    },
                            });
                            };
                            const deleteCustomerBtnClick = (id) => {
                            if (!hotelCan("customers", "delete")) return hotelPermissionDenied();
                            let data = masterList.find((item) => parseInt(item.ID) === parseInt(id));
                            if (data) {
                            console.log(data);
                            $("#Customer_ID").val(data.ID);
                            $("#FULL_NAME_cancel").val(data.FULL_NAME);
                            $("#EMAIL_cancel").val(data.EMAIL);
                            $("#ADDRESS_LINE1_cancel").val(data.ADDRESS_LINE1);
                            $("#REMARKS_cancel").val(data.REMARKS);
                            $("#MOBILE_NUMBER_camcel").val(data.MOBILE_NUMBER || "");
                            $("#UPDATED_AT_cancel").val(data.UPDATED_AT);
                            $("#delete_customer_sidebar").offcanvas("show");
                            }
                            };
                            const submit_delete_Customer = () => {
                            $("#delete_customer_btn").on("click", (e) => {
                            e.preventDefault();
                            if (!hotelCan("customers", "delete")) return hotelPermissionDenied();
                            if (checkIsEmpty("#REMARKS_cancel")) {
                            toastr.error("Remarks field is required!", "Form Validation", {
                            closeButton: true,
                                    tapToDismiss: false,
                            });
                            $("#REMARKS_cancel").focus();
                            return;
                            }

                            //            $("#submit_btn").prop("disabled", true);
                            $.ajax({
                            url: "/api/customer/Delete_customer",
                                    type: "POST",
                                    data: $("#delete_customer_form").serialize(),
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            let json = JSON.parse(resp);
                            if (parseInt(json.SUCCESS) > 0) {
                            toastr.success(json.SUB_MESSAGE, "Success");
                            $("#delete_customer_sidebar").offcanvas("hide");
                            load_customer_table();
                            } else {
                            toastr.error(json.SUB_MESSAGE, "Error");
                            }
                            },
                                    error: () => {
                            toastr.error("An API error occurred.", "Error");
                            },
                            });
                            });
                            };
                            const viewCustomerBtnClick = (id) => {
                            console.log("Viewing Customer ID:", id);
                            if (!id) {
                            toastr.error("Invalid Customer ID");
                            return;
                            }
                            $.ajax({
                            url: `/api/customer/get_id/${id}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            console.log("Customer Details Response:", resp);
                            let json = JSON.parse(resp);
                            let success = parseInt(json.SUCCESS);
                            if (success > 0 && json.RS) {
                            const booking = json.RS;
                            $("#full_name").text(booking.FULL_NAME ?? "-");
                            $("#gender").text(booking.GENDER ?? "-");
                            $("#dob").text(booking.DATE_OF_BIRTH ?? "-");
                            $("#nationality").text(booking.NATIONALITY ?? "-");
                            $("#country").text(booking.COUNTRY ?? "-");
                            $("#state").text(booking.STATE ?? "-");
                            $("#city").text(booking.CITY ?? "-");
                            $("#zip_code").text(booking.ZIP_CODE ?? "-");
                            $("#mobile_number").text(booking.MOBILE_NUMBER ?? "-");
                            $("#alt_mobile").text(booking.ALTERNATE_MOBILE ?? "-");
                            $("#email").text(booking.EMAIL ?? "-");
                            $("#address").text(booking.ADDRESS_LINE1 ?? "-");
                            $("#id_type").text(booking.ID_TYPE ?? "-");
                            $("#id_number").text(booking.ID_NUMBER ?? "-");
                            $("#created_at").text(booking.CREATED_AT ?? "-");
                            $("#updated_at").text(booking.UPDATED_AT ?? "-");
                            new bootstrap.Offcanvas("#customer_details").show();
                            } else {
                            toastr.warning(json.MESSAGE || "No details found");
                            }
                            },
                                    error: () => {
                            toastr.error("Failed to load  details");
                            },
                            });
                            };
                            const longToShortDate = (timestamp) => {
                            if (!timestamp) return "N/A";
                            try {
                            const date = new Date(timestamp * 1000);
                            if (isNaN(date.getTime())) return "Invalid Date";
                            return `${String(date.getDate()).padStart(2, "0")}-${String(date.getMonth() + 1).padStart(2, "0")}-${date.getFullYear()}`;
                            } catch (e) {
                            return "N/A";
                            }
                            };
                            const openAddCompanionModal = () => {
                            const bookingId = $("#comp_booking_id").val();
                            if (!bookingId || parseInt(bookingId) <= 0) {
                            toastr.error("Open booking details first, then add additional guest.");
                            return;
                            }
                            $("#add_companion_modal").modal("show");
                            };
                            window.openAddCompanionModal = openAddCompanionModal;
                            const setChecklistItem = (key, isReady, label) => {
                            const item = $('#b_checkin_checklist [data-check="' + key + '"]');
                            item.removeClass(
                                    "bg-light text-muted bg-success bg-warning text-white text-dark border",
                                    );
                            if (isReady) {
                            item
                                    .addClass("bg-success text-white")
                                    .html('<i class="ti ti-check me-1"></i> ' + label);
                            } else {
                            item
                                    .addClass("bg-warning text-dark")
                                    .html('<i class="ti ti-alert-circle me-1"></i> ' + label);
                            }
                            };
                            const hasChecklistValue = (value) => {
                            return value !== undefined && value !== null && String(value).trim() !== "";
                            };
                            const updateCheckInChecklist = (booking, companionInfo) => {
                            if (!booking) return;
                            if (typeof companionInfo === "number") {
                            companionInfo = {
                            count: companionInfo,
                                    idReady: companionInfo,
                                    addressReady: companionInfo,
                            };
                            }
                            companionInfo = companionInfo || { count: 0, idReady: 0, addressReady: 0 };
                            const companionCount = parseInt(companionInfo.count || 0);
                            const companionIdReady = parseInt(companionInfo.idReady || 0);
                            const companionAddressReady = parseInt(companionInfo.addressReady || 0);
                            const expectedGuests = Math.max(
                                    parseInt(booking.PAX || booking.TOTAL_PAX || 1),
                                    1,
                                    );
                            const actualGuests = 1 + companionCount;
                            const total = parseFloat(
                                    booking.BOOKING_TOTAL_AMOUNT || booking.TOTAL_AMOUNT || 0,
                                    );
                            const paid = parseFloat(
                                    booking.ADVANCED_PAID ||
                                    booking.ADVANCE_PAID ||
                                    booking.BOOKING_PAID_AMOUNT ||
                                    0,
                                    );
                            const balance = parseFloat(
                                    booking.BOOKING_BALANCE_AMOUNT ||
                                    booking.BALANCE_AMOUNT ||
                                    Math.max(total - paid, 0),
                                    );
                            const isForeigner =
                                    parseInt(booking.IS_FOREIGNER || 0) === 1 ||
                                    String(booking.NATIONALITY || "").toLowerCase() !== "indian";
                            const foreignDocsReady =
                                    !isForeigner ||
                                    (hasChecklistValue(booking.PASSPORT_NUMBER) &&
                                            hasChecklistValue(booking.VISA_NUMBER));
                            const checks = {
                            guest:
                                    hasChecklistValue(booking.FULL_NAME) &&
                                    hasChecklistValue(booking.MOBILE_NUMBER),
                                    id:
                                    hasChecklistValue(booking.ID_TYPE) &&
                                    hasChecklistValue(booking.ID_NUMBER) &&
                                    companionIdReady >= companionCount,
                                    room:
                                    hasChecklistValue(booking.ROOM_ID) &&
                                    hasChecklistValue(booking.ROOM_NUMBER),
                                    payment: total <= 0 || paid > 0 || balance <= 0,
                                    guests: actualGuests >= expectedGuests,
                                    address:
                                    hasChecklistValue(booking.ADDRESS_LINE1) &&
                                    companionAddressReady >= companionCount,
                                    travel:
                                    hasChecklistValue(booking.VISIT_FOR) &&
                                    hasChecklistValue(booking.VISIT_FROM) &&
                                    hasChecklistValue(booking.VISIT_TO),
                                    nationality:
                                    hasChecklistValue(booking.NATIONALITY) &&
                                    hasChecklistValue(booking.COUNTRY),
                                    police:
                                    hasChecklistValue(booking.ADDRESS_LINE1) &&
                                    hasChecklistValue(booking.ID_TYPE) &&
                                    hasChecklistValue(booking.ID_NUMBER) &&
                                    hasChecklistValue(booking.NATIONALITY) &&
                                    hasChecklistValue(booking.VISIT_FOR) &&
                                    foreignDocsReady,
                            };
                            setChecklistItem(
                                    "guest",
                                    checks.guest,
                                    checks.guest ? "Guest details ready" : "Guest name/phone missing",
                                    );
                            setChecklistItem(
                                    "id",
                                    checks.id,
                                    checks.id ? "ID proof ready" : "ID missing for main/additional guest",
                                    );
                            setChecklistItem(
                                    "room",
                                    checks.room,
                                    checks.room ? "Room assigned" : "Room not assigned",
                                    );
                            setChecklistItem(
                                    "payment",
                                    checks.payment,
                                    checks.payment ? "Payment acceptable" : "No payment collected",
                                    );
                            setChecklistItem(
                                    "guests",
                                    checks.guests,
                                    checks.guests
                                    ? "Guest count complete"
                                    : actualGuests + "/" + expectedGuests + " guests added",
                                    );
                            setChecklistItem(
                                    "address",
                                    checks.address,
                                    checks.address ? "Address ready" : "Guest address missing",
                                    );
                            setChecklistItem(
                                    "travel",
                                    checks.travel,
                                    checks.travel ? "Visit details ready" : "From/to/purpose missing",
                                    );
                            setChecklistItem(
                                    "nationality",
                                    checks.nationality,
                                    checks.nationality ? "Nationality ready" : "Nationality/country missing",
                                    );
                            setChecklistItem(
                                    "police",
                                    checks.police,
                                    checks.police
                                    ? "Police register ready"
                                    : isForeigner && !foreignDocsReady
                                    ? "Passport/visa missing"
                                    : "Police fields incomplete",
                                    );
                            const ready = Object.keys(checks).filter((k) => checks[k]).length;
                            const totalChecks = Object.keys(checks).length;
                            const badgeClass =
                                    ready === totalChecks
                                    ? "bg-success"
                                    : ready >= 5
                                    ? "bg-warning text-dark"
                                    : "bg-danger";
                            $("#b_checklist_summary")
                                    .removeClass()
                                    .addClass("badge " + badgeClass)
                                    .text(ready + "/" + totalChecks + " Ready");
                            $("#b_checklist_note").text(
                                    ready === totalChecks
                                    ? "Ready for check-in and guest register."
                                    : "Complete missing guest register items before check-in, or allow manager override if needed.",
                                    );
                            };
                            const loadCompanions = (bookingId) => {
                            const panel = $(".offcanvas#booked_details").last();
                            const listBody = panel.find("#b_companions_list");
                            const colSpan = listBody.closest("table").find("thead th").length || 4;
                            listBody.html(
                                    '<tr><td colspan="' +
                                    colSpan +
                                    '" class="text-center"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>',
                                    );
                            const booking = window.currentBookingDetailsForChecklist || {};
                            const primaryGuest = {
                            ID: booking.CUSTOMER_ID || 0,
                                    FULL_NAME: booking.FULL_NAME || booking.CUSTOMER_NAME || "Primary Guest",
                                    AGE: booking.AGE || "",
                                    GENDER: booking.GENDER || "-",
                                    ID_TYPE: booking.ID_TYPE || "",
                                    ID_NUMBER: booking.ID_NUMBER || "",
                                    GUEST_TYPE: "Primary",
                                    IS_PRIMARY: 1,
                            };
                            const renderGuestRows = (companions, canDelete) => {
                            companions = $.isArray(companions) ? companions : [];
                            let html = "";
                            const renderRow = (g, isPrimary) => {
                            const guestType = isPrimary ? "Primary" : "Additional";
                            const badgeClass = isPrimary ? "bg-primary" : "bg-secondary";
                            const ageGender = (g.AGE || "-") + "/" + (g.GENDER || "-");
                            const idProof =
                                    g.ID_TYPE || g.ID_NUMBER
                                    ? '<div class="small text-muted">' +
                                    (g.ID_TYPE || "-") +
                                    ": " +
                                    (g.ID_NUMBER || "-") +
                                    "</div>"
                                    : "";
                            const action = isPrimary
                                    ? '<span class="text-muted small">Main guest</span>'
                                    : '<button class="btn btn-sm text-danger" onclick="deleteCompanion(' +
                                    parseInt(g.ID || 0) +
                                    ", " +
                                    parseInt(bookingId || 0) +
                                    ')"><i class="ti ti-trash"></i></button>';
                            return (
                                    "<tr>" +
                                    '<td><span class="fw-bold">' +
                                    (g.FULL_NAME || "Guest") +
                                    "</span>" +
                                    '<div class="mt-1"><span class="badge ' +
                                    badgeClass +
                                    '">' +
                                    guestType +
                                    "</span></div>" +
                                    idProof +
                                    "</td>" +
                                    "<td>" +
                                    ageGender +
                                    "</td>" +
                                    '<td class="text-end">' +
                                    action +
                                    "</td>" +
                                    "</tr>"
                                    );
                            };
                            html += renderRow(primaryGuest, true);
                            companions.forEach((g) => {
                            html += renderRow(g, false);
                            });
                            listBody.html(html);
                            };
                            if (!bookingId || parseInt(bookingId) <= 0) {
                            renderGuestRows([], false);
                            updateCheckInChecklist(window.currentBookingDetailsForChecklist, 0);
                            return;
                            }

                            $.ajax({
                            url: `/api/customer/getGuests/${bookingId}`,
                                    type: "GET",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            const json = typeof resp === "string" ? JSON.parse(resp) : resp;
                            const companions = json.SUCCESS && $.isArray(json.RS) ? json.RS : [];
                            const companionCount = companions.length;
                            const companionInfo = {
                            count: companionCount,
                                    idReady: 0,
                                    addressReady: 0,
                            };
                            if (json.SUCCESS) {
                            companions.forEach((g) => {
                            if (hasChecklistValue(g.ID_TYPE) && hasChecklistValue(g.ID_NUMBER))
                                    companionInfo.idReady++;
                            if (hasChecklistValue(g.ADDRESS_LINE1)) companionInfo.addressReady++;
                            });
                            renderGuestRows(companions, true);
                            } else {
                            renderGuestRows([], false);
                            }
                            updateCheckInChecklist(
                                    window.currentBookingDetailsForChecklist,
                                    companionInfo,
                                    );
                            },
                                    error: () => {
                            renderGuestRows([], false);
                            updateCheckInChecklist(window.currentBookingDetailsForChecklist, 0);
                            toastr.warning(
                                    "Could not load additional guest list. Showing primary guest only.",
                                    );
                            },
                            });
                            };
                            $("#companion_form").on("submit", function (e) {
                            e.preventDefault();
                            const bookingId = $("#comp_booking_id").val();
                            const submitBtn = $(this).find('button[type="submit"]');
                            submitBtn
                                    .prop("disabled", true)
                                    .html(
                                            '<span class="spinner-border spinner-border-sm me-1"></span>Saving...',
                                            );
                            $.ajax({
                            url: "/api/customer/save_guest",
                                    type: "POST",
                                    data: $(this).serialize(),
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            const json = JSON.parse(resp);
                            if (json.SUCCESS) {
                            toastr.success("Guest added successfully");
                            $("#add_companion_modal").modal("hide");
                            $("#companion_form")[0].reset();
                            loadCompanions(bookingId);
                            } else {
                            toastr.error(json.MESSAGE || "Failed to save guest");
                            }
                            },
                                    complete: () => submitBtn.prop("disabled", false).text("Save Guest"),
                            });
                            });
                            const deleteCompanion = (guestId, bookingId) => {
                            if (!confirm("Are you sure you want to remove this guest?")) return;
                            $.ajax({
                            url: `/api/customer/deleteGuest/${guestId}`,
                                    type: "POST",
                                    headers: {
                                    Authorization: 'Bearer <?= Session::getAppKey() ?>',
                                            mid: <?= Session::getCompanyId() ?>,
                                            uid: <?= Session::getAppUserId() ?>,
                                            channel: "WEB",
                                            "request-on": Date.now(),
                                    },
                                    success: (resp) => {
                            const json = JSON.parse(resp);
                            if (json.SUCCESS) {
                            toastr.success("Guest removed");
                            loadCompanions(bookingId);
                            }
                            },
                            });
                            };
                            window.deleteCompanion = deleteCompanion;
                            const escapeHotelHtml = (value) => {
                            return String(value == null ? "" : value)
                                    .replace(/&/g, "&amp;")
                                    .replace(/</g, "&lt;")
                                    .replace(/>/g, "&gt;")
                                    .replace(/"/g, "&quot;")
                                    .replace(/'/g, "&#39;");
                            };
                            const cleanShiftReasonText = (text) => {
                            const source = String(text || "");
                            const match = source.match(/\|\s*Reason:\s*(.+)$/);
                            if (match && match[1]) {
                            return $.trim(match[1]);
                            }
                            return $.trim(source);
                            };
                            const shiftHistoryAmount = (value) => {
                            return formatHotelAmount(parseFloat(value || 0) || 0);
                            };
                            const buildRoomShiftMoves = (historyRows) => {
                            const rows = Array.isArray(historyRows) ? historyRows : [];
                            const moves = [];
                            rows.forEach((row, index) => {
                            const nextRow = rows[index + 1] || null;
                            if (!nextRow) return;
                            const oldRoomId = parseInt(row.ROOM_ID || 0, 10);
                            const newRoomId = parseInt(nextRow.ROOM_ID || 0, 10);
                            if (oldRoomId === newRoomId) return;
                            const movedAt =
                                    row.CHECK_OUT_DATE ||
                                    row.ACTUAL_CHECK_OUT_DATE ||
                                    nextRow.CHECK_IN_DATE ||
                                    "-";
                            const movedTime = row.CHECK_OUT_TIME || nextRow.CHECK_IN_TIME || "";
                            const reasonRaw =
                                    row.NOTES ||
                                    row.HOUSEKEEPING_NOTES ||
                                    nextRow.NOTES ||
                                    nextRow.HOUSEKEEPING_NOTES ||
                                    "";
                            const oldRate = parseFloat(row.BASE_RATE || 0) || 0;
                            const newRate = parseFloat(nextRow.BASE_RATE || 0) || 0;
                            moves.push({
                            movedAt: movedAt,
                                    movedTime: movedTime,
                                    oldRoom: row.ROOM_NUMBER || "-",
                                    newRoom: nextRow.ROOM_NUMBER || "-",
                                    oldRoomId: oldRoomId,
                                    newRoomId: newRoomId,
                                    oldRate: oldRate,
                                    newRate: newRate,
                                    rateDifference: newRate - oldRate,
                                    oldNights: parseInt(row.STAY_NIGHTS || 0, 10) || 0,
                                    newNights: parseInt(nextRow.STAY_NIGHTS || 0, 10) || 0,
                                    oldAmount: parseFloat(row.TOTAL_AMOUNT || 0) || 0,
                                    newAmount: parseFloat(nextRow.TOTAL_AMOUNT || 0) || 0,
                                    reason: cleanShiftReasonText(reasonRaw) || "Room shift",
                            });
                            });
                            return moves;
                            };
                            const renderRoomShiftHistory = (historyRows) => {
                            const list = $("#b_room_history_list");
                            const countBadge = $("#b_room_history_count");
                            const moves = buildRoomShiftMoves(historyRows);
                            currentRoomShiftMoves = moves;
                            if (!moves.length) {
                            countBadge.text("0 Moves");
                            $("#b_print_shift_history_btn, #b_export_shift_history_btn").addClass(
                                    "d-none",
                                    );
                            list.html('<div class="text-muted">No room shift history.</div>');
                            return;
                            }

                            const items = [];
                            moves.forEach((move) => {
                            const rateClass =
                                    move.rateDifference > 0
                                    ? "text-danger"
                                    : move.rateDifference < 0
                                    ? "text-success"
                                    : "text-muted";
                            const rateText =
                                    move.rateDifference === 0
                                    ? "No rate change"
                                    : (move.rateDifference > 0 ? "+" : "") +
              shiftHistoryAmount(move.rateDifference);
        items.push(`
                    <div class="d-flex align-items-start justify-content-between gap-3 py-2 border-bottom">
                        <div>
                            <div class="fw-semibold text-dark">Room ${escapeHotelHtml(move.oldRoom)} <i class="ti ti-arrow-right mx-1 text-muted"></i> Room ${escapeHotelHtml(move.newRoom)}</div>
                            <div class="text-muted">${escapeHotelHtml(move.reason)}</div>
                            <div class="d-flex flex-wrap gap-3 mt-1 text-muted">
                                <span>Old Rate: <strong>${shiftHistoryAmount(move.oldRate)}</strong></span>
                                <span>New Rate: <strong>${shiftHistoryAmount(move.newRate)}</strong></span>
                                <span class="${rateClass}">Difference: <strong>${rateText}</strong></span>
                                <span>Nights: <strong>${move.oldNights} + ${move.newNights}</strong></span>
                            </div>
                        </div>
                        <div class="text-end text-muted" style="min-width: 110px;">
                            <div>${escapeHotelHtml(move.movedAt)}</div>
                            <div>${escapeHotelHtml(move.movedTime)}</div>
                        </div>
                    </div>
                `);
      });
      countBadge.text(`${moves.length} Move${moves.length === 1 ? "" : "s"}`);
      $("#b_print_shift_history_btn, #b_export_shift_history_btn").removeClass(
        "d-none",
      );
      list.html(
        items.length
          ? items.join("")
          : '<div class="text-muted">No room shift history.</div>',
      );
    };
    const roomShiftCsvCell = (value) => {
      return (
        '"' +
        String(value === null || value === undefined ? "" : value).replace(
          /"/g,
          '""',
        ) +
        '"'
      );
    };
    window.exportRoomShiftHistoryCsv = () => {
      if (!currentRoomShiftMoves.length) {
        toastr.info("No room shift history to export.");
        return;
      }

      const booking = window.currentBookingDetailsForChecklist || {};
      const rows = [
        ["Room Shift History"],
        ["Booking", booking.BOOKING_CODE || booking.BOOKING_ID || booking.ID || ""],
        ["Guest", booking.CUSTOMER_NAME || booking.FULL_NAME || ""],
        [],
        [
          "Moved At",
          "Old Room",
          "New Room",
          "Old Rate",
          "New Rate",
          "Rate Difference",
          "Old Nights",
          "New Nights",
          "Old Amount",
          "New Amount",
          "Reason",
        ],
      ];

      currentRoomShiftMoves.forEach((move) => {
        rows.push([
          $.trim((move.movedAt || "") + " " + (move.movedTime || "")),
          move.oldRoom,
          move.newRoom,
          move.oldRate.toFixed(2),
          move.newRate.toFixed(2),
          move.rateDifference.toFixed(2),
          move.oldNights,
          move.newNights,
          move.oldAmount.toFixed(2),
          move.newAmount.toFixed(2),
          move.reason,
        ]);
      });

      const csv = rows.map((row) => row.map(roomShiftCsvCell).join(",")).join("\n");
      const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
      const link = document.createElement("a");
      const bookingLabel = String(
        booking.BOOKING_CODE || booking.BOOKING_ID || booking.ID || "booking",
      ).replace(/[^a-z0-9]+/gi, "_");
      link.href = URL.createObjectURL(blob);
      link.download = "room_shift_history_" + bookingLabel + ".csv";
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    };

    window.printRoomShiftHistory = () => {
      if (!currentRoomShiftMoves.length) {
        toastr.info("No room shift history to print.");
        return;
      }

      const booking = window.currentBookingDetailsForChecklist || {};
      const rowsHtml = currentRoomShiftMoves
        .map(
          (move) => `
                <tr>
                    <td>${escapeHotelHtml($.trim((move.movedAt || "") + " " + (move.movedTime || "")))}</td>
                    <td>${escapeHotelHtml(move.oldRoom)}</td>
                    <td>${escapeHotelHtml(move.newRoom)}</td>
                    <td class="text-end">${shiftHistoryAmount(move.oldRate)}</td>
                    <td class="text-end">${shiftHistoryAmount(move.newRate)}</td>
                    <td class="text-end">${shiftHistoryAmount(move.rateDifference)}</td>
                    <td class="text-end">${move.oldNights}</td>
                    <td class="text-end">${move.newNights}</td>
                    <td>${escapeHotelHtml(move.reason)}</td>
                </tr>
            `,
        )
        .join("");

      const win = window.open("", "_blank");
      if (!win) {
        toastr.error("Popup blocked. Please allow popups to print.");
        return;
      }

      win.document.write(`
                <!doctype html>
                <html>
                <head>
                    <title>Room Shift History</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 24px; color: #111; }
                        h2, h4 { margin: 0; }
                        .muted { color: #666; font-size: 12px; }
                        .header { display: flex; justify-content: space-between; gap: 20px; border-bottom: 2px solid #111; padding-bottom: 12px; margin-bottom: 18px; }
                        table { width: 100%; border-collapse: collapse; font-size: 12px; }
                        th, td { border: 1px solid #ddd; padding: 7px; text-align: left; vertical-align: top; }
                        th { background: #f3f4f6; }
                        .text-end { text-align: right; }
                        @media print { body { margin: 12mm; } }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <div>
                            <h2>Room Shift History</h2>
                            <div class="muted">Booking: ${escapeHotelHtml(booking.BOOKING_CODE || booking.BOOKING_ID || booking.ID || "")}</div>
                            <div class="muted">Guest: ${escapeHotelHtml(booking.CUSTOMER_NAME || booking.FULL_NAME || "")}</div>
                        </div>
                        <div class="text-end">
                            <h4>${currentRoomShiftMoves.length} Move${currentRoomShiftMoves.length === 1 ? "" : "s"}</h4>
                            <div class="muted">Printed: ${escapeHotelHtml(new Date().toLocaleString())}</div>
                        </div>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Moved At</th>
                                <th>Old Room</th>
                                <th>New Room</th>
                                <th class="text-end">Old Rate</th>
                                <th class="text-end">New Rate</th>
                                <th class="text-end">Difference</th>
                                <th class="text-end">Old Nights</th>
                                <th class="text-end">New Nights</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>${rowsHtml}</tbody>
                    </table>
                    <script>window.onload = function(){ window.print(); }<\/script>
                </body>
                </html>
            `);
      win.document.close();
    };

    const dateDiffNights = (startDate, endDate) => {
      if (!startDate || !endDate) return 0;
      const start = new Date(startDate);
      const end = new Date(endDate);
      if (isNaN(start.getTime()) || isNaN(end.getTime()) || end <= start) return 0;
      return Math.round((end - start) / (1000 * 60 * 60 * 24));
    };

    const getCheckoutContextRow = (roomId, bookingId) => {
      return (
        checkoutMaster.find(
          (row) =>
            parseInt(row.BOOKING_ID || 0) === parseInt(bookingId || 0) &&
            parseInt(row.ROOM_ID || row.ID || 0) === parseInt(roomId || 0),
        ) ||
        tableMaster.find(
          (row) =>
            parseInt(row.CURRENT_BOOKING_ID || 0) === parseInt(bookingId || 0) &&
            parseInt(row.ID || row.ROOM_ID || 0) === parseInt(roomId || 0),
        ) ||
        tableMaster.find(
          (row) => parseInt(row.ID || row.ROOM_ID || 0) === parseInt(roomId || 0),
        ) ||
        {}
      );
    };

    const getEarlyCheckoutInfo = (roomId, bookingId, summary) => {
      const row = getCheckoutContextRow(roomId, bookingId);
      const checkInDate = getDateOnly(
        row.BOOKING_CHECK_IN_DATE ||
          row.CHECK_IN_DATE ||
          row.CURRENT_CHECK_IN_DATE ||
          "",
      );
      const bookedCheckoutDate = getDateOnly(
        row.BOOKING_CHECK_OUT_DATE ||
          row.CHECK_OUT_DATE ||
          row.CURRENT_CHECK_OUT_DATE ||
          "",
      );
      const actualCheckoutDate = getTodayDate();
      const bookedNights = dateDiffNights(checkInDate, bookedCheckoutDate);
      const actualNights = dateDiffNights(checkInDate, actualCheckoutDate);
      const isEarly =
        checkInDate &&
        bookedCheckoutDate &&
        actualCheckoutDate < bookedCheckoutDate &&
        actualNights > 0 &&
        bookedNights > actualNights;
      const bookingRoomAmount = parseHotelAmount(
        row.ROOM_BOOKING_AMOUNT ||
          row.BOOKING_TOTAL_AMOUNT ||
          summary.ROOM_BOOKING_AMOUNT ||
          summary.TOTAL_CHARGES ||
          0,
      );
      const actualAmount =
        isEarly && bookedNights > 0
          ? (bookingRoomAmount * actualNights) / bookedNights
          : bookingRoomAmount;
      return {
        isEarly: isEarly,
        checkInDate: checkInDate,
        bookedCheckoutDate: bookedCheckoutDate,
        actualCheckoutDate: actualCheckoutDate,
        bookedNights: bookedNights,
        actualNights: actualNights,
        unusedNights: Math.max(bookedNights - actualNights, 0),
        bookingRoomAmount: bookingRoomAmount,
        actualAmount: actualAmount,
      };
    };

    const earlyCheckoutPolicyHtml = (info) => {
      if (!info.isEarly) return "";
      return `
                <div class="alert alert-warning text-start mt-3">
                    <div class="fw-bold mb-2">Early checkout detected</div>
                    <div class="small mb-2">
                        Booked: ${info.bookedNights} nights (${info.checkInDate} to ${info.bookedCheckoutDate})<br>
                        Actual: ${info.actualNights} nights (${info.checkInDate} to ${info.actualCheckoutDate})<br>
                        Unused: ${info.unusedNights} night(s)
                    </div>
                    <label class="form-label fw-semibold" for="early_checkout_policy">Charge policy</label>
                    <select class="form-select" id="early_checkout_policy">
                        <option value="actual" selected>Charge actual stay only (${formatHotelAmount(info.actualAmount)})</option>
                        <option value="full">Charge full booking (${formatHotelAmount(info.bookingRoomAmount)})</option>
                        <option value="manual">Manual amount</option>
                    </select>
                    <input type="number" min="0.01" step="0.01" class="form-control mt-2 d-none" id="early_checkout_manual_amount" aria-label="Manual checkout amount" value="${info.actualAmount.toFixed(2)}">
                </div>
            `;
    };

    const showCheckoutChecklist = (roomId, bookingId, summary, pendingStayId, booking) => {
      const total = parseFloat(summary.TOTAL_CHARGES || 0);
      const paid = parseFloat(summary.TOTAL_PAID || 0);
      const balance = parseFloat(summary.BALANCE || 0);
      const overpaid = parseFloat(summary.OVERPAID || 0);
      const billUrl = `/hmbooking/invoice/${encodeURIComponent(bookingId)}/preview`;
      const checkoutTitle = (title) => `
        <span class="checkout-heading">
          <span>${title}</span>
          <a href="${billUrl}" target="_blank" rel="noopener" class="checkout-preview">
            <i class="ti ti-file-invoice" aria-hidden="true"></i><span>Preview Bill</span>
          </a>
        </span>`;
      const balanceReady = balance <= 0;
      const hasOverpaid = overpaid > 0;
      const earlyInfo = pendingStayId ? { isEarly: false } : getEarlyCheckoutInfo(roomId, bookingId, summary);
      const complete = (options = {}) => executeCheckout(roomId, bookingId, { ...options, pendingStayId });
      const needsPayment = !balanceReady && !earlyInfo.isEarly;
      const statusLabel = hasOverpaid ? "Refund due" : needsPayment ? "Payment required" : earlyInfo.isEarly ? "Review early checkout charges" : "Folio settled";
      const statusDetail = hasOverpaid
        ? (pendingStayId ? "Record the refund before completing the booking." : "Record the refund or continue with manager approval.")
        : needsPayment ? "Collect the outstanding balance before checkout."
          : earlyInfo.isEarly ? "Select the charge policy to use for this stay."
            : pendingStayId ? "You can complete this booking and generate the final invoice."
              : "Completing checkout marks the room Dirty for housekeeping.";
      const bookingReference = [booking?.BOOKING_CODE || "#" + bookingId, booking?.CUSTOMER_NAME].filter(Boolean).join(" · ");
      const html = `
                <div class="text-start">
                    <p class="small text-muted mt-1 mb-3">${escapeHotelHtml(bookingReference)}</p>
                    <div class="checkout-status ${hasOverpaid || !balanceReady || earlyInfo.isEarly ? "checkout-status-warning" : ""} px-3 py-2">
                        <strong>${statusLabel}</strong>
                        <div class="small">${statusDetail}</div>
                    </div>
                    <div class="checkout-totals">
                        <div class="checkout-total"><span class="small">Total charges</span><strong>${formatHotelAmount(total)}</strong></div>
                        <div class="checkout-total"><span class="small">Net paid</span><strong>${formatHotelAmount(paid)}</strong></div>
                        <div class="checkout-total"><span class="small">${hasOverpaid ? "Refund due" : "Balance due"}</span><strong>${formatHotelAmount(hasOverpaid ? overpaid : balance)}</strong></div>
                    </div>
                    ${earlyCheckoutPolicyHtml(earlyInfo)}
                </div>
            `;

      if (typeof Swal === "undefined") {
        if (hasOverpaid && confirm("Refund due found. Record refund now?")) {
          window.openFolioModalFromDash(roomId, bookingId, "refund");
        } else if (
          !(pendingStayId && hasOverpaid) &&
          balanceReady &&
          confirm("Checkout checklist complete. Proceed with checkout?")
        ) {
          complete();
        } else if (
          !balanceReady &&
          confirm("Pending amount found. Collect payment now?")
        ) {
          window.openFolioModalFromDash(roomId, bookingId, "collect");
        }
        return;
      }

      const dialog = {
        html,
        showCancelButton: true,
        focusCancel: true,
        reverseButtons: true,
        buttonsStyling: false,
        customClass: {
          popup: "hotel-checkout-dialog",
          cancelButton: "btn btn-outline-secondary",
          confirmButton: "btn btn-primary",
          denyButton: "btn btn-outline-primary",
        },
      };

      if (needsPayment) {
        Swal.fire({
          ...dialog,
          title: checkoutTitle("Checkout Blocked"),
          confirmButtonText: "Collect Payment",
          cancelButtonText: "Close",
        }).then((result) => {
          if (result.isConfirmed) {
            window.openFolioModalFromDash(roomId, bookingId, "collect");
          }
        });
        return;
      }

      if (hasOverpaid) {
        Swal.fire({
          ...dialog,
          title: checkoutTitle("Refund Due"),
          showDenyButton: !pendingStayId,
          confirmButtonText: pendingStayId ? "Record Refund" : "Complete Checkout",
          denyButtonText: "Record Refund",
          cancelButtonText: "Close",
        }).then((result) => {
          if (result.isDenied || (pendingStayId && result.isConfirmed)) {
            window.openFolioModalFromDash(roomId, bookingId, "refund");
          } else if (result.isConfirmed) {
            complete();
          }
        });
        return;
      }

      Swal.fire({
        ...dialog,
        title: checkoutTitle("Checkout Checklist"),
        confirmButtonText: pendingStayId ? "Complete & Generate Invoice" : "Complete Checkout",
        cancelButtonText: "Cancel",
        didOpen: () => {
          $("#early_checkout_policy").on("change", function () {
            if ($(this).val() === "manual") {
              $("#early_checkout_manual_amount").removeClass("d-none").focus();
            } else {
              $("#early_checkout_manual_amount").addClass("d-none");
            }
          });
        },
        preConfirm: () => {
          const policy = $("#early_checkout_policy").val() || "actual";
          const manualAmount = parseHotelAmount(
            $("#early_checkout_manual_amount").val(),
          );
          if (policy === "manual" && manualAmount <= 0) {
            Swal.showValidationMessage("Enter a manual amount greater than zero.");
            return false;
          }
          return {
            earlyCheckoutPolicy: policy,
            earlyCheckoutManualAmount: manualAmount,
          };
        },
      }).then((result) => {
        if (result.isConfirmed) {
          complete(result.value || {});
        }
      });
    };

    const processCheckOut = (roomId, bookingId, pendingStayId) => {
      if (!hotelCan("checkinCheckout", "update")) return hotelPermissionDenied();
      if (!roomId) {
        toastr.error("Missing room reference for checkout.");
        return;
      }
      if (!bookingId || bookingId == 0) {
        resolveDashboardBookingForRoom(
          roomId,
          (resolved) => {
            processCheckOut(roomId, resolved.bookingId);
          },
          (message) => {
            toastr.error(message || "Missing booking reference for checkout.");
          },
        );
        return;
      }

      $.ajax({
        url: `/api/folio/get/${bookingId}`,
        type: "GET",
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: (resp) => {
          const json = typeof resp === "string" ? JSON.parse(resp) : resp;
          const summary = json.SUMMARY || (json.RS && json.RS.SUMMARY) || null;
          if (parseInt(json.SUCCESS) > 0 && summary) {
            showCheckoutChecklist(roomId, bookingId, summary, pendingStayId, json.RS?.BOOKING);
          } else {
            toastr.error(json.MESSAGE || "Could not load checkout checklist.");
          }
        },
        error: () => {
          toastr.error("Could not load checkout checklist.");
        },
      });
    };

    const executeCheckout = (roomId, bookingId, options) => {
      if (!hotelCan("checkinCheckout", "update")) return hotelPermissionDenied();
      options = options || {};
      $.ajax({
        url: "/api/bookings/ChangeStatus",
        type: "POST",
        data: {
          BOOKING_ID: bookingId,
          ROOM_ID: roomId,
          ACTION: "CHECKOUT",
          PENDING_BOOKING_ROOM_ID: options.pendingStayId || "",
          EARLY_CHECKOUT_POLICY: options.earlyCheckoutPolicy || "actual",
          EARLY_CHECKOUT_MANUAL_AMOUNT: options.earlyCheckoutManualAmount || 0,
        },
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: (resp) => {
          let json = JSON.parse(resp);
          if (parseInt(json.SUCCESS) > 0) {
            toastr.success("Guest Checked-Out Successfully!", "Check-Out");
            const printUrl = `/hmbooking/invoice/${bookingId}/final`;
            if (typeof Swal !== "undefined") {
              Swal.fire({
                title: "Checkout Completed",
                text: options.pendingStayId ? "The booking is complete and the final invoice is ready." : "Room moved to Dirty for housekeeping. Final bill is ready to print.",
                icon: "success",
                showCancelButton: true,
                confirmButtonText: options.pendingStayId ? "Open Final Invoice" : "Print Final Bill",
                cancelButtonText: "Close",
              }).then((result) => {
                if (result.isConfirmed) {
                  window.open(printUrl, "_blank");
                }
              });
            }
            refreshAllDashboardData();
          } else {
            const message =
              json.SUB_MESSAGE || json.MESSAGE || "Failed to process check-out.";
            toastr.error(message, "Cannot Check-Out");
            if (bookingId && /balance|pending|payment|due/i.test(message)) {
              setTimeout(() => {
                if (confirm("Pending amount found. Collect payment now?")) {
                  window.openFolioModalFromDash(roomId, bookingId, "collect");
                }
              }, 300);
            }
          }
        },
        error: () => {
          toastr.error("Server API Error", "Error");
        },
      });
    };

    const getDashboardCurrentBaseRate = (roomId) => {
      const activeRoomId = parseInt(roomId || $("#comp_room_id").val() || 0, 10);
      const room =
        tableMaster.find(
          (r) => parseInt(r.ID || r.ROOM_ID || 0, 10) === activeRoomId,
        ) || {};
      return (
        parseFloat(
          room.BASE_RATE || room.BOOKING_BASE_RATE || room.ROOM_BOOKING_AMOUNT || 0,
        ) || 0
      );
    };

    window.openRoomShiftPageFromDash = (roomId, bookingId, bookingRoomId) => {
      if (!hotelCan("roomShift", "create")) return hotelPermissionDenied();
      const activeBookingId = parseInt(
        bookingId || $("#comp_booking_id").val() || 0,
        10,
      );
      const activeRoomId = parseInt(roomId || $("#comp_room_id").val() || 0, 10);
      const activeBookingRoomId = parseInt(
        bookingRoomId || $("#comp_booking_room_id").val() || 0,
        10,
      );
      const room =
        tableMaster.find(
          (r) => parseInt(r.ID || r.ROOM_ID || 0, 10) === activeRoomId,
        ) || {};
      const status = String(
        (
          room.CURRENT_BOOKING_STATUS ||
          room.STATUS ||
          room.BOOKING_STATUS ||
          ""
        ).trim(),
      );

      if (!activeBookingId) {
        toastr.error("No active booking found for room shift.");
        return;
      }

      if (!activeBookingRoomId) {
        toastr.error("No active room stay found for room shift.");
        return;
      }

      if (status && ["CheckedIn", "Occupied"].indexOf(status) === -1) {
        toastr.warning("Room shift is available only for in-house guests.");
        return;
      }

      const select = $("#dashboard_shift_new_room_id");
      const submit = $("#dashboard_shift_submit_btn");
      select.empty().append(new Option("Checking available rooms…", "")).prop("disabled", true);
      submit.prop("disabled", true);

      $("#dashboard_shift_booking_room_id").val(activeBookingRoomId);
      $("#dashboard_shift_current_room_id").val(activeRoomId);
      $("#dashboard_shift_reason").val("");
      $("#dashboard_shift_rate_mode").val("same");
      $("#dashboard_shift_manual_base_rate").val(
        getDashboardCurrentBaseRate(activeRoomId).toFixed(2),
      );
      $("#dashboard_shift_manual_rate_wrap").addClass("d-none");
      $("#dashboard_shift_room_modal").modal("show");
      $.ajax({
        url: `/api/room_bookings/shift_targets/${activeBookingRoomId}`,
        dataType: "json",
        cache: false,
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: (json) => {
          if (Number($("#dashboard_shift_booking_room_id").val()) !== activeBookingRoomId) return;
          const rooms = json.SUCCESS === 1 ? json.RS : [];
          select.empty().append(new Option(
            rooms.length ? "-- Choose Room --" : (json.MESSAGE || "No free rooms for the remaining stay"),
            "",
          ));
          rooms.forEach((r) => {
            select.append(new Option(
              `Room ${r.ROOM_NUMBER || r.ROOM_NAME} (${r.TYPE || r.CATEGORY || "Room"}) - ${formatHotelAmount(r.BASE_RATE || 0)}`,
              r.ID,
            ));
          });
          select.prop("disabled", !rooms.length);
          submit.prop("disabled", !rooms.length);
        },
        error: () => {
          if (Number($("#dashboard_shift_booking_room_id").val()) !== activeBookingRoomId) return;
          select.empty().append(new Option("Could not load rooms. Reopen Shift Room to retry.", ""));
        },
      });
    };

    $("#dashboard_shift_rate_mode").on("change", function () {
      if ($(this).val() === "manual") {
        $("#dashboard_shift_manual_rate_wrap").removeClass("d-none");
        $("#dashboard_shift_manual_base_rate").focus();
      } else {
        $("#dashboard_shift_manual_rate_wrap").addClass("d-none");
      }
    });

    $("#dashboard_shift_submit_btn").on("click", function () {
      const bookingRoomId = parseInt(
        $("#dashboard_shift_booking_room_id").val() || 0,
        10,
      );
      const newRoomId = parseInt($("#dashboard_shift_new_room_id").val() || 0, 10);
      const shiftReason = $.trim($("#dashboard_shift_reason").val() || "");
      const rateMode = $("#dashboard_shift_rate_mode").val() || "same";
      const manualBaseRate =
        parseFloat($("#dashboard_shift_manual_base_rate").val() || 0) || 0;
      const btn = $(this);

      if (!bookingRoomId) {
        toastr.error("Missing room stay reference.");
        return;
      }
      if (!newRoomId) {
        toastr.warning("Please select a new room.");
        return;
      }
      if (!shiftReason) {
        toastr.warning("Please enter shift reason.");
        return;
      }
      if (rateMode === "manual" && manualBaseRate <= 0) {
        toastr.warning("Please enter a manual base rate greater than zero.");
        return;
      }

      btn
        .prop("disabled", true)
        .html('<i class="ti ti-loader animate-spin me-1"></i>Shifting...');

      $.ajax({
        url: "/api/room_bookings/change_room",
        type: "POST",
        data: {
          BOOKING_ROOM_ID: bookingRoomId,
          NEW_ROOM_ID: newRoomId,
          SHIFT_REASON: shiftReason,
          SHIFT_RATE_MODE: rateMode,
          SHIFT_BASE_RATE: manualBaseRate,
        },
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: (resp) => {
          const json = typeof resp === "string" ? JSON.parse(resp) : resp;
          if (parseInt(json.SUCCESS) > 0) {
            toastr.success(json.MESSAGE || "Room shifted successfully.");
            $("#dashboard_shift_room_modal").modal("hide");
            $("#booked_details").offcanvas("hide");
            refreshAllDashboardData();
          } else {
            toastr.error(json.MESSAGE || "Failed to shift room.");
          }
        },
        error: () => {
          toastr.error("API error occurred while shifting room.");
        },
        complete: () => {
          btn
            .prop("disabled", false)
            .html('<i class="ti ti-arrows-exchange me-1"></i>Confirm Shift');
        },
      });
    });

    const checkInBookedRoom = (roomId, bookingId) => {
      if (!hotelCan("checkinCheckout", "update")) return hotelPermissionDenied();
      if (!roomId) {
        toastr.error("Missing room reference for check-in.");
        return;
      }
      if (!bookingId || bookingId == 0) {
        resolveDashboardBookingForRoom(
          roomId,
          (resolved) => {
            checkInBookedRoom(roomId, resolved.bookingId);
          },
          (message) => {
            toastr.error(message || "No active booking found for this room.");
          },
        );
        return;
      }
      if (!confirm("Check in this booked/reserved room now?")) return;

      $.ajax({
        url: "/api/bookings/ChangeStatus",
        type: "POST",
        data: {
          BOOKING_ID: bookingId,
          ROOM_ID: roomId,
          ACTION: "CHECKIN",
        },
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: (resp) => {
          let json = JSON.parse(resp);
          if (parseInt(json.SUCCESS) > 0) {
            toastr.success("Guest Checked-In Successfully!", "Check-In");
            refreshAllDashboardData();
          } else {
            toastr.error(
              json.SUB_MESSAGE || json.MESSAGE || "Failed to process check-in.",
              "Cannot Check-In",
            );
          }
        },
        error: () => {
          toastr.error("Server API Error", "Error");
        },
      });
    };

    const openRoomKotFromDash = (roomId, bookingRoomId) => {
      if (!hotelCan("foodOrdering", "create")) return hotelPermissionDenied();

      const openKot = (stayId) => {
        if (!(stayId > 0)) {
          toastr.error("No active room stay found for food ordering.");
          return;
        }
        window.location.href = `/order/hotel_food?booking_room_id=${encodeURIComponent(stayId)}`;
      };

      if (bookingRoomId > 0) {
        openKot(bookingRoomId);
        return;
      }
      resolveDashboardBookingForRoom(roomId, (resolved) => openKot(resolved.bookingRoomId));
    };

    // --- Context Menu Logic ---
    const showRoomContextMenu = (
      e,
      roomId,
      status,
      roomName,
      bookingId,
      bookingRoomId,
    ) => {
      e.preventDefault();

      const menu = $("#roomContextMenu");
      const itemsContainer = $("#ctxMenuItems");
      const roomData =
        tableMaster.find((room) => parseInt(room.ID) === parseInt(roomId)) || {};
      bookingId = bookingId || getDashboardBookingId(roomData);
      bookingRoomId = bookingRoomId || getDashboardBookingRoomId(roomData);
      const bookingTotal = parseFloat(
        roomData.BOOKING_TOTAL_AMOUNT || roomData.ROOM_BOOKING_AMOUNT || 0,
      );
      const bookingPaid = parseFloat(roomData.BOOKING_PAID_AMOUNT || 0);
      const bookingBalance = parseFloat(
        roomData.BOOKING_BALANCE_AMOUNT || Math.max(bookingTotal - bookingPaid, 0),
      );
      const headerAmount = bookingId
        ? ` | Due ${formatHotelAmount(bookingBalance)}`
        : "";
      $("#ctxMenuHeader").text(`${roomName} (${status})${headerAmount}`);

      itemsContainer.empty();

      let actions = [];

      const isAvailable = status === "Available";
      const isReserved = ["Booked", "Reserved"].includes(status);
      const isInHouse = ["CheckedIn", "Occupied"].includes(status);
      const isCleaning = ["CheckedOut", "Dirty"].includes(status);

      if (isAvailable) {
        if (hotelCan("direct", "create"))
          actions.push({
            icon: "ti-login",
            text: "Book / Check-In",
            action: `quickBookRoom(${roomId})`,
          });
        if (hotelCan("rooms", "update"))
          actions.push(
            { divider: true },
            {
              icon: "ti-trash",
              text: "Mark Dirty",
              action: `updateRoomStatusQuick(${roomId}, 'Dirty')`,
            },
          );
      } else if (isReserved) {
        actions.push({
          icon: "ti-user",
          text: "Booking Details",
          action: `window.loadBookedDetails(${roomId})`,
        });
        if (hotelCan("folio", "read"))
          actions.push({
            icon: "ti-file-invoice",
            text: "Billing / Folio",
            action: `window.openFolioModalFromDash(${roomId}, ${bookingId})`,
          });
        if (hotelCan("payments", "create"))
          actions.push({
            icon: "ti-wallet",
            text: "Collect Payment",
            action: `window.openFolioModalFromDash(${roomId}, ${bookingId}, 'collect')`,
          });
        if (hotelCan("checkinCheckout", "update"))
          actions.push({
            icon: "ti-login",
            text: "Check-In",
            action: `checkInBookedRoom(${roomId}, ${bookingId})`,
          });
        if (hotelCan("cancelNoShow", "delete"))
          actions.push(
            { divider: true },
            {
              icon: "ti-x",
              text: "Cancel Reservation",
              action: `cancelReservation(${bookingId})`,
            },
          );
      } else if (isInHouse) {
        if (hotelCan("foodOrdering", "create"))
          actions.push({
            icon: "ti-tools-kitchen-2",
            text: "Food Ordering / KOT",
            action: `openRoomKotFromDash(${roomId}, ${bookingRoomId})`,
          });
        if (hotelCan("folio", "read"))
          actions.push({
            icon: "ti-file-invoice",
            text: "Billing / Folio",
            action: `window.openFolioModalFromDash(${roomId}, ${bookingId})`,
          });
        if (hotelCan("payments", "create"))
          actions.push({
            icon: "ti-wallet",
            text: "Collect Payment",
            action: `window.openFolioModalFromDash(${roomId}, ${bookingId}, 'collect')`,
          });
        actions.push({
          icon: "ti-user",
          text: "Booking Details",
          action: `window.loadBookedDetails(${roomId})`,
        });
        if (hotelCan("roomShift", "create"))
          actions.push({
            icon: "ti-arrows-exchange",
            text: "Shift Room",
            action: `window.openRoomShiftPageFromDash(${roomId}, ${bookingId}, ${bookingRoomId})`,
          });
        if (hotelCan("extendStay", "create") || hotelCan("extendStay", "update"))
          actions.push({
            icon: "ti-clock",
            text: "Extend Stay",
            action: `extendStay(${bookingRoomId})`,
          });
        if (hotelCan("checkinCheckout", "update"))
          actions.push({
            icon: "ti-share-alt",
            text: "Check-Out (Process)",
            action: `processCheckOut(${roomId}, ${bookingId})`,
          });
        if (hotelCan("rooms", "update"))
          actions.push(
            { divider: true },
            {
              icon: "ti-arrows-sort",
              text: "Change Status",
              action: `changeRoomStatus(${roomId})`,
            },
          );
      } else if (isCleaning) {
        actions.push({
          icon: "ti-printer",
          text: "Print Last Invoice",
          action: `printLastInvoiceForRoom(${roomId})`,
        });
        actions.push({
          icon: "ti-user",
          text: "View Last Booking",
          action: `window.loadBookedDetails(${roomId})`,
        });
        if (hotelCan("housekeeping", "update"))
          actions.push(
            { divider: true },
            {
              icon: "ti-check",
              text: "Mark Available",
              action: `markRoomCleanFromDash(${roomId})`,
            },
          );
        if (hotelCan("rooms", "update"))
          actions.push({
            icon: "ti-edit",
            text: "Edit Room",
            action: `update_table(${roomId})`,
          });
      } else {
        if (hotelCan("rooms", "update")) {
          actions = [
            {
              icon: "ti-check",
              text: "Mark Available",
              action: `updateRoomStatusQuick(${roomId}, 'Available')`,
            },
            {
              icon: "ti-edit",
              text: "Edit Room",
              action: `update_table(${roomId})`,
            },
            {
              icon: "ti-arrows-sort",
              text: "Change Status",
              action: `changeRoomStatus(${roomId})`,
            },
          ];
        }
      }

      actions.forEach((item) => {
        if (item.divider) {
          itemsContainer.append('<div class="context-menu-divider"></div>');
        } else {
          itemsContainer.append(`
                        <div class="context-menu-item" onclick="${item.action}; hideRoomContextMenu()">
                            <i class="ti ${item.icon}"></i> ${item.text}
                        </div>
                    `);
        }
      });

      // Position menu
      const scrollLeft = window.pageXOffset || document.documentElement.scrollLeft;
      const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

      menu.css({
        display: "block",
        left: e.clientX + scrollLeft + "px",
        top: e.clientY + scrollTop + "px",
      });
    };

    const hideRoomContextMenu = () => {
      $("#roomContextMenu").hide();
    };

    const updateRoomStatusQuick = (roomId, newStatus) => {
      if (!hotelCan("rooms", "update")) return hotelPermissionDenied();
      $.ajax({
        url: "/api/rooms/update",
        type: "POST",
        data: { ID: roomId, STATUS: newStatus },
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: (resp) => {
          const json = JSON.parse(resp);
          if (parseInt(json.SUCCESS) === 1) {
            toastr.success(`Room marked as ${newStatus}`);
            refreshDashboardQuietly();
          } else {
            toastr.error(json.MESSAGE || "Update failed");
          }
        },
      });
    };

    const refreshDashboardQuietly = () => {
      // Just reload table master to update statuses without full flickering
      $.ajax({
        url: "/api/rooms/lists",
        type: "POST",
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: (resp) => {
          let json = JSON.parse(resp);
          if (parseInt(json.SUCCESS) > 0) {
            tableMaster = json.RS;
            all_table_tab_setup(); // Re-render room cards
            calculateKPIs();
          }
        },
      });
    };

    // Close context menu on global click
    $(document).on("click", function (e) {
      if (!$(e.target).closest(".context-menu").length) {
        hideRoomContextMenu();
      }
    });

    // --- Advance Booking Wizard Logic ---
    let wiz_selected_room_id = 0;
    let wiz_selected_room_name = "";
    let wiz_selected_price = 0;

    window.wizardStep1 = function () {
      showWizardStep(1);
    };

    window.wizardStep2 = function () {
      // Validate Step 1
      const cin = $("#wiz_checkin").val();
      const cout = $("#wiz_checkout").val();
      if (!cin || !cout) {
        toastr.error("Please select Check-in and Check-out dates");
        return;
      }
      if (new Date(cin) >= new Date(cout)) {
        toastr.error("Check-out date must be after Check-in date");
        return;
      }

      const tbody = $("#wiz_room_list_body");
      tbody.html('<tr><td colspan="4" class="text-center p-3"><i class="ti ti-loader animate-spin me-1"></i>Checking available rooms...</td></tr>');
      showWizardStep(2);

      $.ajax({
        url: `/api/rooms/lists?check_in=${encodeURIComponent(cin)}&check_out=${encodeURIComponent(cout)}`,
        type: "GET",
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: function(resp) {
          let json = typeof resp === "string" ? JSON.parse(resp) : resp;
          let roomList = (json && json.SUCCESS && Array.isArray(json.RS)) ? json.RS : [];
          tbody.empty();
          const availableRooms = roomList.filter((r) => {
            return (r.IS_AVAILABLE !== undefined) ? (parseInt(r.IS_AVAILABLE) === 1) : (parseInt(r.CURRENT_BOOKING_ID || 0) === 0);
          });
          if (availableRooms.length === 0) {
            tbody.append('<tr><td colspan="4" class="text-center text-danger">No rooms available for selected dates.</td></tr>');
          } else {
            availableRooms.forEach((room) => {
              tbody.append(`
                <tr>
                    <td>
                        <div class="fw-bold">${room.ROOM_NAME || room.ROOM_NUMBER}</div>
                        <small class="text-muted">${room.TYPE || room.ROOM_TYPE || ''}</small>
                    </td>
                    <td><span class="badge bg-success">Available</span></td>
                    <td>₹${parseFloat(room.BASE_RATE || 0).toFixed(2)}</td>
                    <td>
                         <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectWizardRoom(${room.ID}, '${room.ROOM_NAME || room.ROOM_NUMBER}', '${room.BASE_RATE}', this)">
                            Select
                         </button>
                    </td>
                </tr>
              `);
            });
          }
        },
        error: function() {
          tbody.html('<tr><td colspan="4" class="text-center text-danger">Error loading available rooms.</td></tr>');
        }
      });
    };

    window.selectWizardRoom = function (id, name, price, btn) {
      wiz_selected_room_id = id;
      wiz_selected_room_name = name;
      wiz_selected_price = price;

      // Visual feedback
      $("#wiz_room_list_body tr").removeClass("table-primary");
      $(btn).closest("tr").addClass("table-primary");

      toastr.success(`Selected ${name}`);
      wizardStep3();
    };

    window.wizardStep3 = function () {
      if (!wiz_selected_room_id) {
        toastr.error("Please select a room first");
        return;
      }
      showWizardStep(3);
    };

    window.searchCustomerWiz = function () {
      const query = $("#wiz_cust_search").val();
      if (!query) return;

      $.ajax({
        url: "/api/customer/get_by_phone/" + query,
        type: "GET",
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: function (resp) {
          let json = JSON.parse(resp);
          if (parseInt(json.SUCCESS) > 0 && json.RS) {
            let c = json.RS;
            $("#wiz_cust_id").val(c.ID);
            $("#wiz_cust_name").val(c.FULL_NAME);
            $("#wiz_cust_mobile").val(c.MOBILE_NUMBER);
            $("#wiz_cust_email").val(c.EMAIL);
            $("#wiz_cust_city").val(c.CITY);
            toastr.success("Customer found!");
          } else {
            toastr.info("Customer not found, please enter details manually.");
            $("#wiz_cust_id").val(0);
          }
        },
      });
    };

    window.wizardStep4 = function () {
      // Validate Step 3
      if (!$("#wiz_cust_name").val() || !$("#wiz_cust_mobile").val()) {
        toastr.error("Name and Mobile are required");
        return;
      }

      // Populate Confirm
      $("#conf_checkin").text($("#wiz_checkin").val());
      $("#conf_checkout").text($("#wiz_checkout").val());
      $("#conf_guest").text($("#wiz_cust_name").val());
      $("#conf_rooms").text(wiz_selected_room_name);

      // Calculate Total
      const cin = new Date($("#wiz_checkin").val());
      const cout = new Date($("#wiz_checkout").val());
      const nights = Math.ceil((cout - cin) / (1000 * 60 * 60 * 24));
      const total = nights * parseFloat(wiz_selected_price);

      $("#conf_total").text("₹" + total.toFixed(2));

      showWizardStep(4);
    };

    window.showWizardStep = function (step) {
      $(".wizard-step").addClass("d-none");
      $(`#wiz_step_${step}`).removeClass("d-none");
      $("#wiz_step_count").text(step);

      // Progress
      let width = "0%";
      if (step == 1) width = "25%";
      if (step == 2) width = "50%";
      if (step == 3) width = "75%";
      if (step == 4) width = "100%";
      $("#wiz_progress").css("width", width);
    };

    window.submitWizardBooking = function () {
      const data = {
        CUSTOMER_ID: $("#wiz_cust_id").val(),
        FULL_NAME: $("#wiz_cust_name").val(),
        MOBILE_NUMBER: $("#wiz_cust_mobile").val(),
        EMAIL: $("#wiz_cust_email").val(),
        CITY: $("#wiz_cust_city").val(),

        ROOM_ID: wiz_selected_room_id,
        CHECK_IN_DATE: $("#wiz_checkin").val(),
        CHECK_OUT_DATE: $("#wiz_checkout").val(),

        PAX: $("#wiz_adults").val(),
        CHILDREN: $("#wiz_children").val(),

        ADVANCE_PAYMENT: $("#wiz_advance").val(),
        PAYMENT_MODE: $("#wiz_pay_mode").val(),
        NOTES: $("#wiz_notes").val(),

        STATUS: "Booked",
      };

      const wizardConflict = getDirectCheckinReservationConflict(
        data.ROOM_ID,
        data.CHECK_IN_DATE,
        data.CHECK_OUT_DATE,
      );
      if (wizardConflict) {
        showDirectCheckinReservationAlert(wizardConflict, data.ROOM_ID);
        return;
      }

      $.ajax({
        url: "/api/bookings/room_book_direct",
        type: "POST",
        data: data,
        headers: {
          Authorization: 'Bearer <?= Session::getAppKey() ?>',
          mid: <?= Session::getCompanyId() ?>,
          uid: <?= Session::getAppUserId() ?>,
          channel: "WEB",
          "request-on": Date.now(),
        },
        success: (resp) => {
          let json = JSON.parse(resp);
          if (parseInt(json.SUCCESS) > 0) {
            toastr.success("Booking Confirmed!");
            const bsOffcanvas = bootstrap.Offcanvas.getInstance(
              document.getElementById("adBookingsidebar"),
            );
            if (bsOffcanvas) bsOffcanvas.hide();

            refreshAllDashboardData();
            // Reset wizard
            wizardStep1();
            $("#wiz_cust_name, #wiz_cust_mobile").val("");
          } else if (json.MESSAGE === "ROOM_RESERVED_FOR_BOOKING") {
            showDirectCheckinReservationAlert(json.RS || null, data.ROOM_ID);
          } else {
            toastr.error(json.MESSAGE || "Booking failed");
          }
        },
      });
    };

</script>
</body>
</html>
