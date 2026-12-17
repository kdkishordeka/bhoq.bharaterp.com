<?php
$hotel_permissions = [
    "allocation" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_ROOM_ALLOCATIONS),
        "create" => UserSettings::canCreate(UserSettings::HOTEL_ROOM_ALLOCATIONS),
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_ROOM_ALLOCATIONS),
        "delete" => UserSettings::canDelete(UserSettings::HOTEL_ROOM_ALLOCATIONS)
    ],
    "checkinCheckout" => [
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_CHECKIN_CHECKOUT)
    ],
    "roomShift" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_ROOM_SHIFT)
    ],
    "folio" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_FOLIO)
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
    ]
];
require view_path . "/global/head.php";
?>
<style>
    #room_service_orders_sidebar {
        width: min(100%, 32rem);
    }

    /* KPI Card Styles */
    .kpi-card {
        border: none;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        border-radius: 0px;
        transition: all 0.3s ease;
        background: #fff;
        margin-bottom: 10px;
        border: 1px solid rgba(0,0,0,0.05);
    }
    .kpi-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
    }
    .kpi-icon-container {
        width: 54px;
        height: 54px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
    }
    .kpi-value {
        font-size: 1.75rem;
        font-weight: 800;
        color: #1b2559;
        margin-bottom: 4px;
    }
    .kpi-label {
        font-size: 0.875rem;
        color: #a3aed0;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .bg-soft-primary { background: linear-gradient(135deg, rgba(61, 107, 233, 0.1) 0%, rgba(61, 107, 233, 0.2) 100%) !important; color: #3d6be9 !important; }
    .bg-soft-success { background: linear-gradient(135deg, rgba(40, 199, 111, 0.1) 0%, rgba(40, 199, 111, 0.2) 100%) !important; color: #28c76f !important; }
    .bg-soft-warning { background: linear-gradient(135deg, rgba(255, 159, 67, 0.1) 0%, rgba(255, 159, 67, 0.2) 100%) !important; color: #ff9f43 !important; }
    .bg-soft-danger { background: linear-gradient(135deg, rgba(234, 84, 85, 0.1) 0%, rgba(234, 84, 85, 0.2) 100%) !important; color: #ea5455 !important; }

    /* Filter Chip Styles */
    .filter-chips-row { margin-bottom: 1rem; padding: 0 24px; }
    .filter-chip {
        padding: 8px 18px;
        background: #fff;
        border: 1px solid #e1e9f4;
        color: #637381;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        margin-right: 12px;
        margin-bottom: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
    }
    .filter-chip:hover {
        border-color: #3d6be9;
        color: #3d6be9;
        background: rgba(61, 107, 233, 0.05);
    }
    .filter-chip.active {
        background: #3d6be9;
        border-color: #3d6be9;
        color: #fff;
        box-shadow: 0 4px 12px rgba(61, 107, 233, 0.25);
    }
    .filter-chip i { margin-right: 8px; font-size: 16px; }
    .filter-chip .count {
        margin-left: 10px;
        background: rgba(0,0,0,0.08);
        padding: 2px 8px;
        font-size: 11px;
    }
    .filter-chip.active .count { background: rgba(255,255,255,0.2); }
    .text-platinum { color: #94a3b8; }
    .text-silver { color: #64748b; }
</style>


<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="page-title">
                <h4 class="fw-bold">Room Bookings</h4>
                <h6>Manage Customer Room Bookings</h6>
            </div>

            <div class="view-toggle ms-4 p-1 bg-light rounded-pill d-none d-md-flex" style="border: 1px solid #e1e9f4;">
                <button class="btn btn-sm rounded-pill px-3 active" id="btn_list_view" onclick="switchView('list')">
                    <i class="ti ti-list me-1"></i> List
                </button>
                <button class="btn btn-sm rounded-pill px-3" id="btn_timeline_view" onclick="switchView('timeline')">
                    <i class="ti ti-calendar-stats me-1"></i> Timeline
                </button>
            </div>
        </div>

        <!-- KPI Row -->
        <div class="row mt-2">
            <div class="col-xl-3 col-sm-6">
                <div class="card kpi-card">
                    <div class="card-body">
                        <div class="kpi-value" id="kpi_occupied">0</div>
                        <div class="kpi-label">Currently Occupied</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card kpi-card">
                    <div class="card-body">
                        <div class="kpi-value" id="kpi_arrivals">0</div>
                        <div class="kpi-label">Expected Arrivals</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card kpi-card">
                    <div class="card-body">
                        <div class="kpi-value" id="kpi_checkouts">0</div>
                        <div class="kpi-label">Due Check-outs</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card kpi-card">
                    <div class="card-body">
                        <div class="kpi-value" id="kpi_unpaid">₹0.00</div>
                        <div class="kpi-label">Unpaid Folios</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Chips Row -->
        <div class="filter-chips-row d-flex flex-wrap" style="margin-bottom: 0px; padding: 0px;">
            <div class="filter-chip active" data-filter="all">
                <i class="ti ti-grid-dots"></i> All Bookings <span class="count" id="count_all">0</span>
            </div>
            <div class="filter-chip" data-filter="occupied">
                <i class="ti ti-door-enter"></i> Checked In <span class="count" id="count_occupied">0</span>
            </div>
            <div class="filter-chip" data-filter="checkout_today">
                <i class="ti ti-logout"></i> Departing Today <span class="count" id="count_checkout_today">0</span>
            </div>
            <div class="filter-chip" data-filter="overdue">
                <i class="ti ti-clock-bolt"></i> Overdue <span class="count" id="count_overdue">0</span>
            </div>
            <div class="filter-chip" data-filter="unpaid">
                <i class="ti ti-credit-card"></i> Payment Pending <span class="count" id="count_unpaid_chip">0</span>
            </div>
        </div>

        <!-- List View Container -->
        <div id="list_view_container" class="animate__animated animate__fadeIn">
            <div class="card shadow-sm border-0" style="margin: 0px; overflow: hidden;">
                <div class="card-header bg-white py-3 border-bottom">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0 fw-bold">Live Stay Records</h5>
                        <div class="search-set mt-0"><div class="search-input"></div></div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover datatable1 mb-0 align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Booking / Room</th>
                                    <th>Customer</th>
                                    <th>Check-in</th>
                                    <th>Check-out</th>
                                    <th>Nights</th>
                                    <th>Total Amount</th>
                                    <th>Status</th>
                                    <th class="text-center pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Timeline View Container -->
        <div id="timeline_view_container" class="d-none animate__animated animate__fadeIn mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fw-bold mb-1">Occupancy Timeline</h5>
                            <p class="text-muted small mb-0">Visual stayed schedule for 14 days</p>
                        </div>
                        <div class="btn-group shadow-sm">
                            <button class="btn btn-outline-secondary btn-sm" onclick="changeTimelineDate(-7)"><i class="ti ti-chevron-left"></i></button>
                            <button class="btn btn-outline-secondary btn-sm fw-bold" onclick="resetTimelineDate()">TODAY</button>
                            <button class="btn btn-outline-secondary btn-sm" onclick="changeTimelineDate(7)"><i class="ti ti-chevron-right"></i></button>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="timeline-grid-wrapper overflow-auto" style="max-height: 600px;">
                        <div id="timeline_grid" class="timeline-grid"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<style>
    /* Timeline Styles */
    .timeline-grid {
        display: grid;
        grid-template-columns: 180px repeat(14, 1fr);
        min-width: 1400px;
    }
    .timeline-header {
        background: #f8fbff;
        padding: 15px 10px;
        text-align: center;
        border-bottom: 2px solid #e1e9f4;
        border-right: 1px solid #e1e9f4;
        font-weight: 700;
        color: #3d6be9;
        font-size: 13px;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    .timeline-header.sticky-col {
        position: sticky;
        left: 0;
        z-index: 11;
        background: #f8fbff;
        text-align: left;
        padding-left: 20px;
    }
    .timeline-cell {
        border-bottom: 1px solid #f1f4f9;
        border-right: 1px solid #f1f4f9;
        height: 70px;
        position: relative;
        background: #fff;
    }
    .timeline-room-label {
        position: sticky;
        left: 0;
        z-index: 5;
        background: #fff;
        padding: 0 20px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        font-weight: 600;
        border-right: 2px solid #e1e9f4;
        box-shadow: 5px 0 10px rgba(0,0,0,0.02);
    }
    .timeline-booking-bar {
        position: absolute;
        top: 12px;
        bottom: 12px;
        background: #3d6be9;
        color: #fff;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        cursor: pointer;
        z-index: 2;
        box-shadow: 0 4px 10px rgba(61, 107, 233, 0.25);
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
    }
    .timeline-booking-bar:hover {
        transform: translateY(-2px);
        z-index: 3;
        box-shadow: 0 6px 15px rgba(61, 107, 233, 0.4);
    }
    .timeline-booking-bar.status-occupied { background: linear-gradient(135deg, #3d6be9 0%, #174ed1 100%); }
    .timeline-booking-bar.status-checkedout { background: linear-gradient(135deg, #28c76f 0%, #1f9d57 100%); }
    .timeline-day-today { background-color: rgba(61, 107, 233, 0.04); }
    .timeline-header-today { background-color: #3d6be9 !important; color: #fff !important; }
</style>

<!-- Add/Edit Booking Sidebar -->
<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="booking_details_sidebar" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="sidebar_title">New Room Booking</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <form id="booking_form">
                    <input type="hidden" name="ID" id="ID" value="0" />
                    <input type="hidden" name="CUSTOMER_ID" id="CUSTOMER_ID" value="0" />
                    <input type="hidden" name="ROOM_NUMBER" id="ROOM_NUMBER" value="0" />
                    <input type="hidden" name="ROOM_TYPE" id="ROOM_TYPE" value="0" />
                    <input type="hidden" name="BED_TYPE" id="BED_TYPE" value="0" />
                    <div class="alert alert-info py-2 px-3 d-none" id="edit_mode_notice"></div>
                    <div class="row">
                        <!-- Guest Profile / Quick Search -->
                        <div class="col-12">
                            <div class="card bg-soft-light border-dashed mb-4">
                                <div class="card-body">
                                    <h6 class="fw-bold  text-primary"><i class="ti ti-user-search me-1"></i> Guest Profile / Quick Search</h6>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <div class="input-blocks">
                                                <label>Mobile Number (Search Existing)</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-white"><i class="ti ti-phone"></i></span>
                                                    <input type="text" class="form-control" name="SEARCH_MOBILE" id="SEARCH_MOBILE" placeholder="Enter 10 digit number">
                                                    <button type="button" class="btn btn-primary" id="btn_search_guest"><i class="ti ti-search"></i></button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="input-blocks">
                                                <label>Guest Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="GUEST_NAME" id="GUEST_NAME">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="input-blocks">
                                                <label>ID Proof Type</label>
                                                <select class="form-select" name="ID_TYPE" id="ID_TYPE">
                                                    <option>Aadhar Card</option>
                                                    <option>Driving License</option>
                                                    <option>Passport</option>
                                                    <option>Voter ID</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-8">
                                            <div class="input-blocks">
                                                <label>ID Document Number</label>
                                                <input type="text" class="form-control" name="ID_NUMBER" id="ID_NUMBER">
                                            </div>
                                        </div>
                                    </div>
                                    <div id="guest_history_hint" class="d-none mt-2">
                                        <div class="card border-0 bg-soft-success p-3 rounded-4 mt-3">
                                            <div class="d-flex align-items-center mb-2">
                                                <div class="p-2 bg-success rounded-circle me-3"><i class="ti ti-star-filled text-white fs-18"></i></div>
                                                <div>
                                                    <h6 class="fw-bold mb-0 text-success">Returning Guest Found</h6>
                                                    <small class="text-success opacity-75">Loyalty Profile #<span id="lbl_guest_id">---</span></small>
                                                </div>
                                                <div class="ms-auto">
                                                    <span class="badge bg-soft-primary border-0" id="badge_vip_status" style="display:none;">VIP</span>
                                                    <span class="badge bg-soft-danger border-0" id="badge_blacklist_status" style="display:none;">BLACKLISTED</span>
                                                </div>
                                            </div>
                                            <div class="row g-2 text-center mt-1">
                                                <div class="col-4"><div class="p-2 bg-white rounded-3 shadow-sm"><small class="text-muted d-block">Visits</small><strong id="lbl_total_visits">1</strong></div></div>
                                                <div class="col-4"><div class="p-2 bg-white rounded-3 shadow-sm"><small class="text-muted d-block">Lifetime</small><strong id="lbl_lifetime_spent">₹0</strong></div></div>
                                                <div class="col-4"><div class="p-2 bg-white rounded-3 shadow-sm"><small class="text-muted d-block">Tier</small><strong id="lbl_loyalty_tier" class="text-primary">Base</strong></div></div>
                                            </div>
                                            <div class="mt-3">
                                                <label class="small fw-bold text-success"><i class="ti ti-heart me-1"></i> Guest Preferences</label>
                                                <textarea class="form-control border-0 bg-white-50 small" id="GUEST_PREFERENCES" placeholder="e.g. Needs high floor, extra towels..." rows="1" readonly></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Booking & Room Allocation -->
                        <div class="col-md-6">
                            <div class="input-blocks">
                                <label>Link to Advance Booking (Optional)</label>
                                <select class="form-control" name="BOOKING_ID" id="BOOKING_ID"></select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-blocks">
                                <label>Room Allocation <span class="text-danger">*</span></label>
                                <select class="form-control" name="ROOM_ID" id="ROOM_ID"></select>
                            </div>
                        </div>

                        <!-- Dates -->
                        <div class="col-md-6"><div class="input-blocks"><label>Check-in Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="CHECK_IN_DATE" id="CHECK_IN_DATE"></div></div>
                        <div class="col-md-6"><div class="input-blocks"><label>Check-out Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="CHECK_OUT_DATE" id="CHECK_OUT_DATE"></div></div>

                        <!-- Guests -->
                        <div class="col-md-4"><div class="input-blocks"><label>Adults (PAX)</label><input type="number" class="form-control" name="PAX" id="PAX" value="1"></div></div>
                        <div class="col-md-4"><div class="input-blocks"><label>Children</label><input type="number" class="form-control" name="CHILDREN" id="CHILDREN" value="0"></div></div>
                        <div class="col-md-4"><div class="input-blocks"><label>Extra Beds</label><input type="number" class="form-control" name="EXTRA_BEDS" id="EXTRA_BEDS" value="0"></div></div>
                    </div>

                    <hr>
                    <h5 class="">Pricing & Charges</h5>
                    <div class="row">
                        <!-- Rates -->
                        <!-- Rates -->
                        <div class="col-md-6"><div class="input-blocks"><label>Base Rate (per night)</label><input type="number" step="0.01" class="form-control" name="BASE_RATE" id="BASE_RATE" value="0"></div></div>
                        <div class="col-md-6"><div class="input-blocks"><label>Extra Bed Charge (per bed)</label><input type="number" step="0.01" class="form-control" name="EXTRA_BED_CHARGE" id="EXTRA_BED_CHARGE" value="0"></div></div>

                        <!-- Discount -->
                        <div class="col-md-6"><div class="input-blocks"><label>Discount Type</label><select class="form-control" name="DISCOUNT_TYPE" id="DISCOUNT_TYPE"><option value="Flat">Flat</option><option value="Percentage">Percentage</option></select></div></div>
                        <div class="col-md-6"><div class="input-blocks"><label>Discount Value</label><input type="number" step="0.01" class="form-control" name="DISCOUNT_VALUE" id="DISCOUNT_VALUE" value="0"></div></div>

                        <!-- Calculated Totals -->
                        <div class="col-12 mt-3">
                            <div class="row p-3 bg-light rounded">
                                <div class="col-md-4"><p class="mb-1">Nights: <strong id="display_nights">0</strong></p></div>
                                <div class="col-md-4"><p class="mb-1">Sub-Total: <strong id="display_subtotal">0.00</strong></p></div>
                                <div class="col-md-4"><p class="mb-1">Discount: <strong id="display_discount">0.00</strong></p></div>
                                <div class="col-md-4"><p class="mb-1">Taxable: <strong id="display_taxable">0.00</strong></p></div>
                                <div class="col-md-4"><p class="mb-1"><span id="tax_label">Tax (12%)</span>: <strong id="display_tax">0.00</strong></p></div>
                                <div class="col-md-4"><h5 class="mb-0">Total: <strong id="display_total">0.00</strong></h5></div>
                            </div>
                        </div>

                        <!-- Hidden fields for calculated values -->
                        <input type="hidden" name="STAY_NIGHTS" id="STAY_NIGHTS"><input type="hidden" name="TAXABLE_AMOUNT" id="TAXABLE_AMOUNT"><input type="hidden" name="TOTAL_TAX" id="TOTAL_TAX"><input type="hidden" name="TOTAL_AMOUNT" id="TOTAL_AMOUNT">
                    </div>

                    <hr>
                    <div class="row">
                        <div class="col-md-6"><div class="input-blocks"><label>Booking Status</label><select class="form-control" name="STATUS" id="STATUS"><option value="Reserved">Reserved</option><option value="Booked">Booked</option><option value="Occupied">Occupied</option><option value="CheckedOut">CheckedOut</option></select></div></div>
                        <div class="col-md-6"><div class="input-blocks"><label>Notes</label><textarea class="form-control" name="NOTES" id="NOTES" rows="2"></textarea></div></div>
                    </div>

                    <div class="col-12 mt-3 d-none" id="force_checkout_wrapper">
                        <div class="alert alert-danger mb-0 py-2 px-3 d-flex align-items-center rounded-3">
                            <i class="ti ti-alert-triangle fs-4 me-3"></i>
                            <div class="form-check form-switch mb-0 w-100">
                                <input class="form-check-input" type="checkbox" id="FORCE_CHECKOUT" name="FORCE_CHECKOUT" value="1" style="width: 2.5em; height: 1.25em;">
                                <label class="form-check-label text-danger fw-bold ms-2 mt-1" for="FORCE_CHECKOUT">Force Checkout (Ignore Unpaid Balance)</label>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 d-flex justify-content-between mt-4">
                        <?php if ($hotel_permissions["roomShift"]["create"]): ?>
                            <button type="button" class="btn btn-warning text-dark fw-bold d-none" id="btn_change_room" onclick="openChangeRoomModal()"><i class="ti ti-arrows-exchange"></i> Shift Room</button>
                        <?php endif; ?>
                        <div>
                            <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                            <?php if ($hotel_permissions["allocation"]["create"] || $hotel_permissions["allocation"]["update"]): ?>
                                <button type="button" class="btn btn-submit" id="submit_btn">Save Booking</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!--/ Add/Edit Booking Sidebar -->

<!-- Folio / Billing Sidebar -->
<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="folio_sidebar" style="width: 75%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content p-0">
                <div class="page-header bg-white border-bottom p-4 mb-0">
                    <div class="d-flex align-items-center">
                        <div class="bg-soft-primary p-2 rounded-3 me-3">
                            <i class="ti ti-receipt fs-24"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold">Guest Ledger & Folio</h5>
                            <p class="text-muted small mb-0" id="folio_booking_ref">Managing folio for Booking #0</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
                </div>
                <div class="p-4 bg-light">
                    <!-- Premium Summary Header -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 p-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <small class="text-muted fw-bold text-uppercase">Total Charges</small>
                                        <h3 class="fw-bold text-primary mt-1 mb-0" id="lbl_total_charges">₹0.00</h3>
                                    </div>
                                    <span class="badge bg-soft-primary border-0 p-2"><i class="ti ti-arrow-up-right fs-18"></i></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 p-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <small class="text-muted fw-bold text-uppercase">Total Paid</small>
                                        <h3 class="fw-bold text-success mt-1 mb-0" id="lbl_total_paid">₹0.00</h3>
                                    </div>
                                    <span class="badge bg-soft-success border-0 p-2"><i class="ti ti-arrow-down-left fs-18"></i></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 p-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <small class="text-muted fw-bold text-uppercase">Balance Due</small>
                                        <h3 class="fw-bold text-danger mt-1 mb-0" id="lbl_balance">₹0.00</h3>
                                    </div>
                                    <span class="badge bg-soft-danger border-0 p-2"><i class="ti ti-alert-circle fs-18"></i></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Settlement Progress Bar -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-bold">Settlement Progress</span>
                            <span id="settlement_percent">0%</span>
                        </div>
                        <div class="progress rounded-pill" style="height: 10px;">
                            <div class="progress-bar bg-primary" id="settlement_progress_bar" style="width: 0%"></div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 mb-4 d-none" id="checkout_checklist_card">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                <div>
                                    <h6 class="fw-bold mb-1"><i class="ti ti-clipboard-check me-1 text-primary"></i> Checkout Checklist</h6>
                                    <div class="small text-muted" id="checkout_room_label">Room checkout review</div>
                                </div>
                                <span class="badge bg-soft-primary border-0" id="checkout_payment_badge">Review</span>
                            </div>
                            <div class="row g-2 mt-3">
                                <div class="col-md-4">
                                    <div class="p-2 bg-light rounded-3">
                                        <small class="text-muted d-block">Bill Total</small>
                                        <strong id="checkout_total_display">₹0.00</strong>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-2 bg-light rounded-3">
                                        <small class="text-muted d-block">Paid</small>
                                        <strong class="text-success" id="checkout_paid_display">₹0.00</strong>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-2 bg-light rounded-3">
                                        <small class="text-muted d-block">Due</small>
                                        <strong class="text-danger" id="checkout_due_display">₹0.00</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="alert py-2 px-3 mt-3 mb-0" id="checkout_status_alert"></div>
                            <div class="d-flex justify-content-end gap-2 mt-3">
                                <?php if ($hotel_permissions["payments"]["create"]): ?>
                                    <button class="btn btn-outline-success rounded-pill px-3" id="btn_collect_due" onclick="prepareDuePayment()">
                                        <i class="ti ti-wallet me-1"></i> Collect Due Amount
                                    </button>
                                <?php endif; ?>
                                <?php if ($hotel_permissions["refunds"]["create"]): ?>
                                    <button class="btn btn-outline-danger rounded-pill px-3 d-none" id="btn_refund_overpaid" onclick="prepareRefundPayment()">
                                        <i class="ti ti-cash-banknote-off me-1"></i> Refund Excess
                                    </button>
                                <?php endif; ?>
                                <?php if ($hotel_permissions["checkinCheckout"]["update"]): ?>
                                    <button class="btn btn-danger rounded-pill px-3" id="btn_complete_checkout" onclick="completeCheckoutFromFolio()">
                                        <i class="ti ti-logout me-1"></i> Complete Checkout
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 mb-4 d-none" id="checkout_success_card">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                <div>
                                    <h6 class="fw-bold mb-1 text-success"><i class="ti ti-circle-check me-1"></i> Checkout Completed</h6>
                                    <div class="small text-muted" id="checkout_success_label">Guest checkout is complete.</div>
                                </div>
                                <span class="badge bg-soft-success border-0">Done</span>
                            </div>
                            <div class="alert alert-success py-2 px-3 mt-3 mb-0">
                                <i class="ti ti-info-circle me-1"></i> Print the final bill now, or keep this folio open for review.
                            </div>
                            <div class="d-flex justify-content-end gap-2 mt-3">
                                <?php if ($hotel_permissions["invoice"]["read"]): ?>
                                    <button class="btn btn-dark rounded-pill px-3" onclick="printFinalBill('final')">
                                        <i class="ti ti-printer me-1"></i> Print Final Bill
                                    </button>
                                <?php endif; ?>
                                <button class="btn btn-outline-primary rounded-pill px-3" onclick="loadFolioData()">
                                    <i class="ti ti-refresh me-1"></i> Refresh Folio
                                </button>
                                <button class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="offcanvas">
                                    Close
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Interactive Tabs -->
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                        <div class="card-header bg-white border-bottom p-0">
                            <ul class="nav nav-tabs border-0" role="tablist">
                                <li class="nav-item flex-fill text-center">
                                    <a class="nav-link active border-0 py-3 fw-bold" href="#tab_charges" data-bs-toggle="tab" onclick="showAddChargeSection()">
                                        <i class="ti ti-list-details me-1"></i> Charges
                                    </a>
                                </li>
                                <li class="nav-item flex-fill text-center border-start">
                                    <a class="nav-link border-0 py-3 fw-bold" href="#tab_payments" data-bs-toggle="tab" onclick="showAddPaymentSection()">
                                        <i class="ti ti-wallet me-1"></i> Payments
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <div class="card-body p-0">
                            <div class="tab-content">
                                <!-- Charges Tab -->
                                <div class="tab-pane show active" id="tab_charges">
                                    <div class="table-responsive" style="max-height: 250px;">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="bg-light sticky-top">
                                                <tr>
                                                    <th class="ps-4">Date / Type</th>
                                                    <th>Description</th>
                                                    <th class="text-end">Amount</th>
                                                    <th style="width:40px;"></th>
                                                </tr>
                                            </thead>
                                            <tbody id="table_charges_body"></tbody>
                                        </table>
                                    </div>
                                    <div class="p-4 border-top">
                                        <?php if ($hotel_permissions["charges"]["create"]): ?>
                                            <button class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="showAddChargeSection(true)">
                                                <i class="ti ti-plus me-1"></i> Add Manual Charge
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <!-- Payments Tab -->
                                <div class="tab-pane" id="tab_payments">
                                    <div class="table-responsive" style="max-height: 250px;">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="bg-light sticky-top">
                                                <tr>
                                                    <th class="ps-4">Date / Mode</th>
                                                    <th>Reference</th>
                                                    <th class="text-end">Amount</th>
                                                    <th style="width:40px;"></th>
                                                </tr>
                                            </thead>
                                            <tbody id="table_payments_body"></tbody>
                                        </table>
                                    </div>
                                    <div class="p-4 border-top">
                                        <?php if ($hotel_permissions["payments"]["create"]): ?>
                                            <button class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="showAddPaymentSection(true)">
                                                <i class="ti ti-plus me-1"></i> Add Manual Payment
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Entry Forms (Inline) -->
                    <div id="add_charge_section" class="animate__animated animate__fadeInUp mt-4 <?= $hotel_permissions["charges"]["create"] ? "" : "d-none" ?>">
                        <div class="card border-primary border-dashed shadow-none rounded-4 bg-soft-primary">
                            <div class="card-body p-3">
                                <h6 class="fw-bold "><i class="ti ti-plus me-1"></i> New Charge Entry</h6>
                                <!-- Row 1: Item Search + Charge Type -->
                                <div class="row g-2 mb-2">
                                    <div class="col-md-6 position-relative">
                                        <input type="text" id="new_charge_item_search" class="form-control border-0 shadow-sm" placeholder="🔍 Search inventory item (optional)..." autocomplete="off">
                                        <input type="hidden" id="new_charge_item_id" value="0">
                                        <input type="hidden" id="new_charge_godown_id" value="0">
                                        <div id="item_search_results" class="dropdown-menu w-100 shadow-lg" style="max-height:250px;overflow-y:auto;"></div>
                                    </div>
                                    <div class="col-md-3">
                                        <select id="new_charge_type" class="form-select border-0 shadow-sm">
                                            <option value="FOOD">Food</option>
                                            <option value="MINIBAR">Mini Bar</option>
                                            <option value="LAUNDRY">Laundry</option>
                                            <option value="SERVICE">Service</option>
                                            <option value="OTHER">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <input type="text" id="new_charge_desc" class="form-control border-0 shadow-sm" placeholder="Description">
                                    </div>
                                </div>
                                <!-- Row 2: Qty, Rate, Tax, Total, Post -->
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-2">
                                        <label class="small text-muted">Qty</label>
                                        <input type="number" id="new_charge_qty" class="form-control border-0 shadow-sm" value="1" min="1">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small text-muted">Unit Price</label>
                                        <input type="number" id="new_charge_unit_price" class="form-control border-0 shadow-sm" placeholder="0.00" step="0.01">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small text-muted">Tax %</label>
                                        <input type="number" id="new_charge_tax_pct" class="form-control border-0 shadow-sm" value="0" step="0.01">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small text-muted">Tax Amt</label>
                                        <input type="number" id="new_charge_tax_amt" class="form-control border-0 shadow-sm bg-light" value="0" readonly>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small text-muted fw-bold">Total</label>
                                        <input type="number" id="new_charge_amt" class="form-control border-0 shadow-sm fw-bold bg-light" placeholder="0.00" readonly>
                                    </div>
                                    <div class="col-md-2">
                                        <?php if ($hotel_permissions["charges"]["create"]): ?>
                                            <button class="btn btn-primary w-100 shadow-sm" onclick="submitCharge()"><i class="ti ti-check me-1"></i>Post</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div id="selected_item_badge" class="mt-2 d-none">
                                    <span class="badge bg-primary me-1" id="badge_item_name"></span>
                                    <span class="badge bg-secondary me-1" id="badge_item_stock"></span>
                                    <a href="javascript:void(0)" class="badge bg-danger" onclick="clearItemSelection()"><i class="ti ti-x"></i> Clear</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="add_payment_section" class="d-none animate__animated animate__fadeInUp mt-4">
                        <div class="card border-success border-dashed shadow-none rounded-4 bg-soft-success">
                            <div class="card-body p-3">
                                <h6 class="fw-bold "><i class="ti ti-plus me-1"></i> Receive Payment</h6>
                                <div class="row g-2">
                                    <div class="col-md-3"><select id="new_pay_mode" class="form-select border-0 shadow-sm"><option value="CASH">Cash</option><option value="CARD">Card</option><option value="UPI">UPI</option></select></div>
                                    <div class="col-md-5"><input type="text" id="new_pay_ref" class="form-control border-0 shadow-sm" placeholder="Ref/Upi ID"></div>
                                    <div class="col-md-2"><input type="number" id="new_pay_amt" class="form-control border-0 shadow-sm" placeholder="0.00"></div>
                                    <?php if ($hotel_permissions["payments"]["create"]): ?>
                                        <div class="col-md-2"><button class="btn btn-success w-100 shadow-sm" onclick="submitPayment(this)">Submit</button></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="border-top bg-white p-4 d-flex justify-content-end gap-2">
                    <button class="btn btn-light rounded-pill px-4" data-bs-dismiss="offcanvas">Close Ledger</button>
                    <?php if ($hotel_permissions["invoice"]["read"]): ?>
                        <button class="btn btn-dark rounded-pill px-4" id="folio_print_bill_btn" onclick="printFinalBill()"><i class="ti ti-printer me-1"></i> Preview Bill</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($hotel_permissions["allocation"]["read"]): ?>
    <div class="offcanvas offcanvas-end" tabindex="-1" id="room_service_orders_sidebar" aria-labelledby="room_service_orders_title">
        <div class="offcanvas-header border-bottom">
            <div>
                <h2 class="offcanvas-title h5 mb-1" id="room_service_orders_title">Room Service Orders</h2>
                <p class="small text-muted mb-0" id="room_service_orders_stay"></p>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close room service orders"></button>
        </div>
        <div class="offcanvas-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <p class="text-muted mb-0" id="room_service_orders_status" role="status"></p>
                <button type="button" class="btn btn-outline-primary" id="room_service_orders_refresh">
                    <i class="ti ti-refresh me-1" aria-hidden="true"></i>Refresh
                </button>
            </div>
            <ul class="list-group d-none" id="room_service_orders_list" aria-label="Room service kitchen tickets"></ul>
        </div>
    </div>
<?php endif; ?>

<!-- Shift Room Modal -->
<div class="modal fade" id="modal_change_room" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-warning border-0">
                <h5 class="modal-title fw-bold text-dark"><i class="ti ti-arrows-exchange me-2"></i> Shift Room</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="change_booking_room_id" value="0">
                <p class="text-muted small ">Close the current stay segment, move the guest into a new room, and send the old room to housekeeping.</p>
                <div class="mb-4">
                    <label class="form-label fw-bold small text-muted">Select New Room</label>
                    <select class="form-select border-0 shadow-sm" id="change_new_room_id">
                        <option value="">-- Choose Room --</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold small text-muted">Shift Reason</label>
                    <textarea class="form-control border-0 shadow-sm" id="change_room_reason" rows="3" placeholder="Reason for room shift"></textarea>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold small text-muted">Rate Rule</label>
                    <select class="form-select border-0 shadow-sm" id="change_rate_mode">
                        <option value="same">Keep current rate</option>
                        <option value="room">Use new room rate</option>
                        <option value="manual">Use manual rate</option>
                    </select>
                </div>
                <div class="mb-4 d-none" id="change_rate_manual_wrap">
                    <label class="form-label fw-bold small text-muted">Manual Base Rate</label>
                    <input type="number" step="0.01" class="form-control border-0 shadow-sm" id="change_manual_base_rate" placeholder="Enter new base rate">
                </div>
                <?php if ($hotel_permissions["roomShift"]["create"]): ?>
                    <button class="btn btn-dark w-100 fw-bold shadow-sm" id="btn_confirm_room_change" onclick="submitChangeRoom()">Confirm Shift</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    const HOTEL_PERMISSIONS = <?= json_encode($hotel_permissions) ?>;
    const folioRequestHeaders = () => ({
            Authorization: 'Bearer <?= Session::getAppKey() ?>',
            mid: <?= Session::getCompanyId() ?>,
            uid: <?= Session::getAppUserId() ?>,
            channel: 'WEB',
            'request-on': Date.now()
        });
    const hotelCan = (area, action) => !!(HOTEL_PERMISSIONS[area] && HOTEL_PERMISSIONS[area][action]);
    const hotelPermissionDenied = () => toastr.warning("You do not have permission for this action.");

    const roomServiceOrderAction = (stayId, className = 'dropdown-item', iconOnly = false) => {
        const id = Number(stayId);
        if (!hotelCan('allocation', 'read') || !Number.isSafeInteger(id) || id <= 0) {
            return '';
        }
        return `<button type="button" class="${className}" data-bs-toggle="offcanvas"
            data-bs-target="#room_service_orders_sidebar" data-room-service-stay="${id}"
            aria-controls="room_service_orders_sidebar" title="Room Service Orders">
            <i class="ti ti-tools-kitchen-2${iconOnly ? '' : ' me-2'}" aria-hidden="true"></i>
            <span${iconOnly ? ' class="visually-hidden"' : ''}>Room Service Orders</span>
        </button>`;
    };

    const roomServiceKitchenStatuses = new Map([
        ['SENT_TO_KITCHEN', ['Sent to kitchen', 'bg-secondary']],
        ['PREPARING', ['Preparing', 'bg-warning text-dark']],
        ['READY', ['Ready', 'bg-info text-dark']],
        ['SERVED', ['Served', 'bg-success']],
        ['CANCELLED', ['Cancelled', 'bg-danger']],
        ['UNKNOWN', ['Unknown', 'bg-secondary']]
    ]);
    const roomServiceBillStatuses = new Map([
        ['POSTED', ['Posted', 'bg-success']],
        ['NOT_POSTED', ['Not posted', 'bg-secondary']],
        ['VOIDED', ['Voided', 'bg-secondary']],
        ['UNAVAILABLE', ['Unavailable', 'bg-secondary']]
    ]);
    let roomServiceStayId = 0;
    let roomServiceRequest = null;
    let roomServiceReturnFocus = null;

    const renderRoomServiceOrders = (orders) => {
        const list = $('#room_service_orders_list').empty().toggleClass('d-none', orders.length === 0);
        const status = orders.length === 0 ? 'No room service orders for this stay.' :
            (orders.length === 1 ? '1 order' : `${orders.length} orders`);
        $('#room_service_orders_status').text(status);
        for (const order of orders) {
            const [kitchenLabel, kitchenColor] = roomServiceKitchenStatuses.get(order?.KITCHEN_STATUS) ||
                roomServiceKitchenStatuses.get('UNKNOWN');
            const [billLabel, billColor] = roomServiceBillStatuses.get(order?.BILL_STATUS) ||
                roomServiceBillStatuses.get('UNAVAILABLE');
            const kotNumber = order?.KOT_NUMBER || 'KOT number unavailable';
            const item = $('<li>', {class: 'list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2'});
            item.append($('<strong>', {class: 'text-break'}).text(kotNumber));
            item.append($('<div>', {class: 'd-flex flex-wrap gap-2'}).append(
                $('<span>', {class: `badge ${kitchenColor}`}).text(`Kitchen: ${kitchenLabel}`),
                $('<span>', {class: `badge ${billColor}`}).text(`Room bill: ${billLabel}`)
            ));
            list.append(item);
        }
    };

    const loadRoomServiceOrders = () => {
        if (!roomServiceStayId || roomServiceRequest) {
            return;
        }
        const refresh = $('#room_service_orders_refresh').prop('disabled', true);
        $('#room_service_orders_list').empty().addClass('d-none');
        const status = $('#room_service_orders_status').text('Loading room service orders…');
        const failureMessage = 'Could not load room service orders. Refresh to try again.';
        const request = $.ajax({
            url: `/api/room_bookings/room_service_orders/${roomServiceStayId}`,
            type: 'GET',
            headers: folioRequestHeaders(),
            dataType: 'json',
            cache: false,
            timeout: 15000
        });
        roomServiceRequest = request;
        request.done((response) => {
            if (roomServiceRequest !== request) {
                return;
            }
            if (Number(response?.SUCCESS) !== 1 || !Array.isArray(response.RS)) {
                status.text(failureMessage);
                return;
            }
            renderRoomServiceOrders(response.RS);
        }).fail(() => {
            if (roomServiceRequest === request) {
                status.text(failureMessage);
            }
        }).always(() => {
            if (roomServiceRequest === request) {
                roomServiceRequest = null;
                refresh.prop('disabled', false);
            }
        });
    };

    $('#room_service_orders_sidebar').on('show.bs.offcanvas', function (event) {
        const trigger = event.relatedTarget;
        const stayId = Number(trigger?.dataset.roomServiceStay);
        if (!hotelCan('allocation', 'read') || !Number.isSafeInteger(stayId) || stayId <= 0) {
            event.preventDefault();
            return;
        }
        roomServiceStayId = stayId;
        roomServiceReturnFocus = trigger.closest('.dropdown-menu')?.previousElementSibling || trigger;
        const stay = bookingDataTable?.rows().data().toArray().find(row => Number(row.ID) === stayId);
        const roomLabel = stay?.ROOM_NUMBER ? `Room ${stay.ROOM_NUMBER}` : '';
        const bookingLabel = stay?.BOOKING_CODE ? `Booking ${stay.BOOKING_CODE}` : '';
        $('#room_service_orders_stay').text([roomLabel, bookingLabel].filter(Boolean).join(' · ') || `Room stay #${stayId}`);
        loadRoomServiceOrders();
    }).on('hide.bs.offcanvas', function () {
        roomServiceStayId = 0;
        const request = roomServiceRequest;
        roomServiceRequest = null;
        if (request) {
            request.abort();
        }
    }).on('hidden.bs.offcanvas', function () {
        if (!roomServiceStayId && roomServiceReturnFocus) {
            roomServiceReturnFocus.focus();
            roomServiceReturnFocus = null;
        }
    });
    $('#room_service_orders_refresh').on('click', loadRoomServiceOrders);

    let bookingDataTable;
    // Dynamic GST slab: ≤₹1000 = 0%, ₹1001-₹7500 = 5%, >₹7500 = 18%
    function getGSTRate(perNightRate) {
        if (perNightRate <= 1000)
            return 0.00;
        if (perNightRate <= 7500)
            return 0.05;
        return 0.18;
    }
    let bookingDataList = []; // store all bookings so we can lookup later
    let roomDataList = []; // store all bookings so we can lookup later
    let roomBookingSummary = {};

    const showAddChargeSection = (toggle = false) => {
        $('#add_payment_section').addClass('d-none');
        if (!hotelCan('charges', 'create')) {
            $('#add_charge_section').addClass('d-none');
            return false;
        }
        $('#add_charge_section').toggleClass('d-none', toggle ? !$('#add_charge_section').hasClass('d-none') : false);
        return true;
    };

    const showAddPaymentSection = (toggle = false) => {
        $('#add_charge_section').addClass('d-none');
        if (!hotelCan('payments', 'create')) {
            $('#add_payment_section').addClass('d-none');
            return false;
        }
        $('#add_payment_section').toggleClass('d-none', toggle ? !$('#add_payment_section').hasClass('d-none') : false);
        return true;
    };

    const applyHotelPermissionUi = () => {
        if (!hotelCan('charges', 'create'))
            $('#add_charge_section').addClass('d-none');
        if (!hotelCan('payments', 'create'))
            $('#add_payment_section').addClass('d-none');
    };

    const printFinalBill = (type) => {
        if (!hotelCan('invoice', 'read'))
            return hotelPermissionDenied();
        if (!currentBookingIdForFolio || parseInt(currentBookingIdForFolio, 10) <= 0) {
            toastr.error("Open a folio before printing bill.");
            return;
        }
        const bookingStatus = ((currentFolioBooking && (currentFolioBooking.STATUS || currentFolioBooking.BOOKING_STATUS)) || '').trim();
        const billType = type === 'final' ? 'final' : (bookingStatus === 'CheckedOut' ? 'final' : 'preview');
        const printWindow = window.open(`/hmbooking/invoice/${encodeURIComponent(currentBookingIdForFolio)}/${billType}`, '_blank');
        if (!printWindow) {
            toastr.error("Popup blocked. Please allow popups to print the bill.");
        }
    };

    $(document).ready(() => {
        load_bookings();
        load_room_list();
        load_booking_id_list();
        setCheckAndCheckOutDat();
        setRoomDetails();
        handleReportDrilldown();
        applyHotelPermissionUi();

        handleFormSubmission();
        setupFormKeyEvents("#booking_form");

        // Add event listeners to all pricing-related fields
        $("#booking_form").on("change input", "#CHECK_IN_DATE, #CHECK_OUT_DATE, #EXTRA_BEDS, #BASE_RATE, #EXTRA_BED_CHARGE, #DISCOUNT_TYPE, #DISCOUNT_VALUE", calculatePricing);
        $("#booking_form").on("change", "#CHECK_IN_DATE, #CHECK_OUT_DATE", function () {
            load_room_list();
        });
    });

    function handleReportDrilldown() {
        const params = new URLSearchParams(window.location.search || '');
        const bookingId = parseInt(params.get('id') || 0, 10);
        const action = params.get('action') || 'folio';
        if (bookingId <= 0) {
            return;
        }
        setTimeout(function () {
            openFolioModal(bookingId);
            if (action === 'collect') {
                setTimeout(function () {
                    if (typeof prepareDuePayment === 'function') {
                        prepareDuePayment();
                    } else {
                        $('#add_payment_section').removeClass('d-none');
                    }
                }, 700);
            }
        }, 900);
    }


    let currentFilter = 'all';

    const load_bookings = () => {
        $('.datatable1').parent().addClass('table-responsive');

        if ($('.datatable1').length > 0) {
            bookingDataTable = $('.datatable1').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "/api/room_bookings",
                    type: "POST",
                    data: d => {
                        d.FILTER_TYPE = currentFilter;
                        return JSON.stringify(d);
                    },
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    contentType: "application/json",
                    dataType: "json",
                    dataSrc: function (json) {
                        roomBookingSummary = json.SUMMARY || {};
                        updateRoomBookingSummary();
                        return json.data || [];
                    }
                },
                columns: [
                    {
                        data: "BOOKING_ID",
                        render: (d, t, r) => `<strong>${r.BOOKING_CODE || ('#' + d)}</strong> / Room ${r.ROOM_NUMBER || 'N/A'}`
                    },
                    {
                        data: "CUSTOMER_NAME",
                        render: (d, t, r) => `<div>${d || r.FULL_NAME || 'Guest'}</div><small>${r.MOBILE_NUMBER || ''}</small>`
                    },
                    {data: "CHECK_IN_DATE"},
                    {data: "CHECK_OUT_DATE"},
                    {data: "STAY_NIGHTS"},
                    {
                        data: "BOOKING_TOTAL_AMOUNT",
                        render: (d, t, r) => {
                            const total = parseFloat(r.BOOKING_TOTAL_AMOUNT || r.TOTAL_AMOUNT || 0);
                            const paid = parseFloat(r.BOOKING_PAID_AMOUNT || 0);
                            const balance = parseFloat(r.BOOKING_BALANCE_AMOUNT || 0);
                            const paymentStatus = r.BOOKING_PAYMENT_STATUS || (balance <= 0 && total > 0 ? 'Paid' : (paid > 0 ? 'Partial' : 'Unpaid'));
                            return `
                                <div class="fw-bold">₹${total.toFixed(2)}</div>
                                <small class="text-muted">${paymentStatus} | Due ₹${balance.toFixed(2)}</small>
                            `;
                        }
                    },
                    {
                        data: "STATUS",
                        render: (d, t, r) => {
                            const today = new Date();
                            today.setHours(0, 0, 0, 0);
                            const checkOutDate = new Date(r.CHECK_OUT_DATE);
                            const isOverdue = d === 'CheckedIn' && checkOutDate < today;

                            const colors = {
                                'CheckedIn': 'primary',
                                'Occupied': 'primary',
                                'CheckedOut': 'success',
                                'Reserved': 'info',
                                'Booked': 'info',
                                'Cancelled': 'danger'
                            };

                            if (isOverdue) {
                                return `
                                    <div class="d-flex flex-column align-items-start">
                                        <span class="badge bg-soft-danger border-0 px-3 mb-1"><i class="ti ti-clock-bolt me-1"></i>OVERDUE</span>
                                        <span class="badge bg-soft-primary border-0 px-3" style="font-size: 10px;">${d}</span>
                                    </div>`;
                            }

                            return `<span class="badge bg-soft-${colors[d] || 'secondary'} border-0 px-3">${d ?? ''}</span>`;
                        }
                    },
                    {
                        data: null,
                        className: "text-center",
                        orderable: false,
                        render: (d, t, r) => {
                            let actionBtns = '';
                            const status = String(r.STATUS || '');
                            const isOccupiedEnum = status === 'CheckedIn' || status === 'Occupied';
                            if (status === 'Cancelled') {
                                return `<span class="badge bg-soft-danger border-0 px-3">Cancelled</span>
                                    ${roomServiceOrderAction(r.ID, 'btn btn-sm btn-outline-secondary ms-2', true)}`;
                            }

                            if ((status === 'Reserved' || status === 'Booked') && hotelCan('checkinCheckout', 'update')) {
                                actionBtns += `<button class="btn btn-sm btn-success rounded-pill fw-bold shadow-sm me-2" onclick="quickCheckIn(${r.ID})"><i class="ti ti-login me-1"></i> Check-In</button>`;
                            } else if (isOccupiedEnum && hotelCan('checkinCheckout', 'update') && hotelCan('folio', 'read')) {
                                actionBtns += `<button class="btn btn-sm btn-danger rounded-pill fw-bold shadow-sm me-2" onclick="quickCheckOut(${r.ID})"><i class="ti ti-logout me-1"></i> Check-Out</button>`;
                            }

                            const menuItems = [];
                            const roomServiceAction = roomServiceOrderAction(r.ID);
                            if (roomServiceAction) {
                                menuItems.push(`<li>${roomServiceAction}</li>`);
                            }
                            if (hotelCan('folio', 'read')) {
                                menuItems.push(`<li>
                                    <a href="javascript:void(0);" class="dropdown-item" onclick="openFolioModal(${r.BOOKING_ID})">
                                        <i class="ti ti-receipt me-2 text-primary"></i> Billing & Folio
                                    </a>
                                </li>`);
                            }
                            if (hotelCan('allocation', 'update')) {
                                menuItems.push(`<li>
                                    <a href="javascript:void(0);" class="dropdown-item" onclick="editBookingBtnClick(${r.ID})">
                                        <i class="ti ti-edit me-2 text-warning"></i> Edit Details
                                    </a>
                                </li>`);
                            }
                            if (!isOccupiedEnum && status !== 'CheckedOut' && hotelCan('allocation', 'delete')) {
                                menuItems.push(`<li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a href="javascript:void(0);" class="dropdown-item text-danger fw-bold" onclick="deleteBookingBtnClick(${r.ID})">
                                            <i class="ti ti-ban me-2"></i> Cancel / Release Room
                                        </a>
                                    </li>`);
                            }

                            return `<div class="d-flex align-items-center justify-content-center">
                                ${actionBtns}
                                ${menuItems.length ? `
                                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown">
                                    <i class="fa fa-ellipsis-v"></i>
                                </a>
                                <ul class="dropdown-menu shadow-sm border-0">
                                    ${menuItems.join('')}
                                </ul>
                                ` : ''}
                            </div>`;
                        }
                    }
                ],
                sDom: 'fBtlpi',
                pageLength: 25,
                ordering: true,
                bFilter: true,
                language: {
                    search: ' ',
                    searchPlaceholder: "Search Booking...",
                    paginate: {
                        next: '<i class="fa fa-angle-right"></i>',
                        previous: '<i class="fa fa-angle-left"></i>'
                    },
                    emptyTable: `
                        <div class="text-center p-5">
                            <img src="/assets/img/icons/empty-cart.svg" width="80" class=" opacity-25">
                            <h5 class="text-muted">No room bookings found</h5>
                            <p class="text-secondary small">Try adjusting your filters or search terms</p>
                            <button class="btn btn-primary btn-sm rounded-pill px-4 mt-2" onclick="bookingDataTable.search('').draw()">Clear Search</button>
                        </div>`,
                    zeroRecords: `
                        <div class="text-center p-5">
                            <img src="/assets/img/icons/empty-cart.svg" width="80" class=" opacity-25">
                            <h5 class="text-muted">No matching records</h5>
                            <button class="btn btn-primary btn-sm rounded-pill px-4 mt-2" onclick="bookingDataTable.search('').draw()">Reset Table</button>
                        </div>`
                },
                drawCallback: function () {
                    updateRoomBookingSummary();
                    $('.dataTables_filter input').addClass('form-control-sm');
                },
                initComplete: () => {
                    $('.dataTables_filter').appendTo('.search-input');
                }
            });

            // Handle Filter Chips
            $('.filter-chip').on('click', function () {
                $('.filter-chip').removeClass('active');
                $(this).addClass('active');
                currentFilter = $(this).data('filter');
                bookingDataTable.draw();
            });
        }
    };

    const formatMoney = (amount) => {
        return '₹' + (parseFloat(amount) || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    };

    const updateRoomBookingSummary = () => {
        const summary = roomBookingSummary || {};
        $('#kpi_occupied').text(summary.occupied || 0);
        $('#kpi_arrivals').text(summary.arrivals || 0);
        $('#kpi_checkouts').text(summary.checkout_today || 0);
        $('#kpi_unpaid').text(formatMoney(summary.unpaid_amount || 0));

        $('#count_all').text(summary.all || 0);
        $('#count_occupied').text(summary.occupied || 0);
        $('#count_checkout_today').text(summary.checkout_today || 0);
        $('#count_overdue').text(summary.overdue || 0);
        $('#count_unpaid_chip').text(summary.unpaid_count || 0);
    };

    const bookingStatusLabels = {
        Reserved: 'Reserved',
        Booked: 'Booked',
        Occupied: 'Occupied',
        CheckedOut: 'CheckedOut'
    };

    const setStatusOptions = (allowedStatuses, selectedStatus) => {
        const select = $('#STATUS');
        select.empty();
        allowedStatuses.forEach(status => {
            select.append(`<option value="${status}">${bookingStatusLabels[status] || status}</option>`);
        });
        if (selectedStatus && select.find(`option[value="${selectedStatus}"]`).length === 0) {
            select.append(`<option value="${selectedStatus}">${bookingStatusLabels[selectedStatus] || selectedStatus}</option>`);
        }
        select.val(selectedStatus || (allowedStatuses[0] || 'Booked'));
    };

    const setBookingFieldsLocked = (selectors, locked) => {
        $(selectors).each(function () {
            const el = $(this);
            if (el.is('button, select')) {
                el.prop('disabled', locked);
            } else {
                el.prop('readonly', locked);
            }
            el.toggleClass('bg-light', locked);
        });
    };

    const resetBookingEditMode = () => {
        $('#edit_mode_notice').addClass('d-none').removeClass('alert-warning alert-success alert-danger alert-info').empty();
        $('#booking_form').find('input, select, textarea, button').prop('disabled', false).prop('readonly', false).removeClass('bg-light');
        $('#FORCE_CHECKOUT').prop('disabled', false);
        $('#btn_search_guest, #btn_change_room, #submit_btn').prop('disabled', false);
        $('#btn_change_room').addClass('d-none');
        $('#submit_btn').toggleClass('d-none', !hotelCan('allocation', 'create')).text('Save Booking');
        setStatusOptions(['Reserved', 'Booked', 'Occupied', 'CheckedOut'], 'Booked');
    };

    const applyBookingEditMode = (booking) => {
        resetBookingEditMode();
        if (!booking) {
            $('#sidebar_title').text('New Room Booking');
            return;
        }

        const status = String(booking.STATUS || '');
        const activeStatus = status === 'CheckedIn' ? 'Occupied' : status;
        const notice = $('#edit_mode_notice');

        if (activeStatus === 'Reserved' || activeStatus === 'Booked') {
            setStatusOptions(['Reserved', 'Booked'], activeStatus);
            notice.removeClass('d-none alert-info alert-danger alert-success')
                    .addClass('alert-warning')
                    .html('<i class="ti ti-info-circle me-1"></i> Reservation edit mode: room, dates, guest count, and pricing can be updated before check-in.');
            $('#btn_change_room').toggleClass('d-none', !hotelCan('roomShift', 'create'));
            $('#submit_btn').toggleClass('d-none', !hotelCan('allocation', 'update')).text('Update Reservation');
            return;
        }

        if (activeStatus === 'Occupied') {
            setStatusOptions(['Occupied'], 'Occupied');
            setBookingFieldsLocked('#SEARCH_MOBILE, #btn_search_guest, #GUEST_NAME, #ID_TYPE, #ID_NUMBER, #BOOKING_ID, #ROOM_ID, #CHECK_IN_DATE, #BASE_RATE, #EXTRA_BED_CHARGE, #DISCOUNT_TYPE, #DISCOUNT_VALUE, #STATUS', true);
            notice.removeClass('d-none alert-info alert-danger alert-success')
                    .addClass('alert-warning')
                    .html('<i class="ti ti-door-enter me-1"></i> Checked-in edit mode: checkout date, guest count, and notes can be updated. Use Change Room or Folio for other changes.');
            $('#btn_change_room').toggleClass('d-none', !hotelCan('roomShift', 'create'));
            $('#submit_btn').toggleClass('d-none', !hotelCan('allocation', 'update')).text('Update Stay');
            return;
        }

        if (activeStatus === 'CheckedOut') {
            setStatusOptions(['CheckedOut'], 'CheckedOut');
            setBookingFieldsLocked('#booking_form input, #booking_form select, #booking_form textarea, #btn_search_guest, #btn_change_room', true);
            notice.removeClass('d-none alert-info alert-warning alert-success')
                    .addClass('alert-danger')
                    .html('<i class="ti ti-lock me-1"></i> Checked-out stay is read-only. Reprint invoice or view folio from the action menu.');
            $('#btn_change_room').addClass('d-none');
            $('#submit_btn').addClass('d-none');
            return;
        }

        setStatusOptions([activeStatus || 'Booked'], activeStatus || 'Booked');
        setBookingFieldsLocked('#booking_form input, #booking_form select, #booking_form textarea, #btn_search_guest, #btn_change_room', true);
        notice.removeClass('d-none alert-info alert-warning alert-success')
                .addClass('alert-danger')
                .html('<i class="ti ti-lock me-1"></i> This stay status is not editable from this form.');
        $('#btn_change_room').addClass('d-none');
        $('#submit_btn').addClass('d-none');
    };

    const getBookingFormData = () => {
        const disabledFields = $('#booking_form').find(':disabled');
        disabledFields.prop('disabled', false);
        const formData = $('#booking_form').serialize();
        disabledFields.prop('disabled', true);
        return formData;
    };


    function calculatePricing() {
        // Get check-in and check-out dates
        const checkIn = new Date($('#CHECK_IN_DATE').val());
        const checkOut = new Date($('#CHECK_OUT_DATE').val());

        // Calculate number of nights
        const nights = (checkOut > checkIn) ? Math.round((checkOut - checkIn) / (1000 * 60 * 60 * 24)) : 0;

        // Get rate values (these are auto-filled from room data)
        const baseRate = parseFloat($('#BASE_RATE').val()) || 0;
        const extraBeds = parseInt($('#EXTRA_BEDS').val()) || 0;
        const extraBedCharge = parseFloat($('#EXTRA_BED_CHARGE').val()) || 0;

        // Calculate sub-total
        // Base rate per night × nights + Extra beds charge per bed per night × nights
        const baseAmount = baseRate * nights;
        const extraBedAmount = extraBeds * extraBedCharge * nights;
        const subTotal = baseAmount + extraBedAmount;

        // Calculate discount
        const discountType = $('#DISCOUNT_TYPE').val();
        const discountValue = parseFloat($('#DISCOUNT_VALUE').val()) || 0;
        let discountAmount = 0;

        if (discountType === 'Percentage') {
            discountAmount = subTotal * (discountValue / 100);
        } else {
            // Flat discount
            discountAmount = discountValue;
        }

        // Calculate taxable amount (after discount)
        const taxableAmount = Math.max(0, subTotal - discountAmount);

        // Define ratePerNight to determine GST slab (base rate + extra beds per night)
        const ratePerNight = baseRate + (extraBeds * extraBedCharge);

        // Calculate tax based on GST slab
        const gstRate = getGSTRate(ratePerNight);
        const totalTax = taxableAmount * gstRate;

        // Calculate final total
        const totalAmount = taxableAmount + totalTax;

        // Update display elements with proper currency formatting
        $('#display_nights').text(nights);
        $('#display_subtotal').text('₹' + subTotal.toFixed(2));
        $('#display_discount').text('₹' + discountAmount.toFixed(2));
        $('#display_taxable').text('₹' + taxableAmount.toFixed(2));
        $('#tax_label').text('Tax (' + (gstRate * 100) + '%)');
        $('#display_tax').text('₹' + totalTax.toFixed(2));
        $('#display_total').text('₹' + totalAmount.toFixed(2));

        // Update hidden form fields (these will be submitted)
        $('#STAY_NIGHTS').val(nights);
        $('#TAXABLE_AMOUNT').val(taxableAmount.toFixed(2));
        $('#TOTAL_TAX').val(totalTax.toFixed(2));
        $('#TOTAL_AMOUNT').val(totalAmount.toFixed(2));
    }

    // --- FOLIO LOGIC ---
    let currentBookingIdForFolio = 0;
    let currentCheckoutRow = null;
    let currentFolioSummary = null;
    let currentFolioBooking = null;

    const openFolioModal = (bookingId, checkoutRow = null) => {
        if (!hotelCan('folio', 'read'))
            return hotelPermissionDenied();
        currentBookingIdForFolio = bookingId;
        currentCheckoutRow = checkoutRow;
        $('#folio_booking_ref').text(`Managing folio for Booking #${bookingId}`);
        $('#add_charge_section, #add_payment_section').addClass('d-none'); // Reset forms
        $('#checkout_success_card').addClass('d-none');
        if (checkoutRow) {
            $('#checkout_checklist_card').removeClass('d-none');
            $('#checkout_room_label').text(`Room ${checkoutRow.ROOM_NUMBER || ''} checkout review`);
        } else {
            $('#checkout_checklist_card').addClass('d-none');
        }
        loadFolioData();
        $('#folio_sidebar').offcanvas('show');
    };

    const loadFolioData = () => {
        if (!currentBookingIdForFolio || parseInt(currentBookingIdForFolio, 10) <= 0) {
            toastr.error("Invalid booking reference for folio.");
            $('#table_charges_body').html('<tr><td colspan="4" class="text-center text-danger p-4">Invalid booking reference.</td></tr>');
            $('#table_payments_body').html('<tr><td colspan="4" class="text-center text-danger p-4">Invalid booking reference.</td></tr>');
            return;
        }
        $('#table_charges_body').html('<tr><td colspan="4" class="text-center text-muted p-4">Loading charges...</td></tr>');
        $('#table_payments_body').html('<tr><td colspan="4" class="text-center text-muted p-4">Loading payments...</td></tr>');
        $.ajax({
            url: `/api/folio/get/${currentBookingIdForFolio}`,
            type: "GET",
            headers: folioRequestHeaders(),
            success: (resp) => {
                let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                if (json.SUCCESS && json.RS) {
                    renderFolio(json.RS);
                } else {
                    const message = json.SUB_MESSAGE || json.MESSAGE || "Could not load folio.";
                    toastr.error(message);
                    $('#table_charges_body').html(`<tr><td colspan="4" class="text-center text-danger p-4">${message}</td></tr>`);
                    $('#table_payments_body').html(`<tr><td colspan="4" class="text-center text-danger p-4">${message}</td></tr>`);
                }
            },
            error: (xhr) => {
                let message = "Could not load folio.";
                try {
                    const json = (typeof xhr.responseText === 'string') ? JSON.parse(xhr.responseText) : xhr.responseJSON;
                    message = json.SUB_MESSAGE || json.MESSAGE || message;
                } catch (e) {
                }
                toastr.error(message);
                $('#table_charges_body').html(`<tr><td colspan="4" class="text-center text-danger p-4">${message}</td></tr>`);
                $('#table_payments_body').html(`<tr><td colspan="4" class="text-center text-danger p-4">${message}</td></tr>`);
            }
        });
    };

    const renderFolio = (data) => {
        data = data || {};
        data.SUMMARY = data.SUMMARY || {};
        data.CHARGES = Array.isArray(data.CHARGES) ? data.CHARGES : [];
        data.PAYMENTS = Array.isArray(data.PAYMENTS) ? data.PAYMENTS : [];
        currentFolioBooking = data.BOOKING || {};
        // Summary Calculations & Formatting
        const totalCharges = parseFloat(data.SUMMARY.TOTAL_CHARGES) || 0;
        const totalPaid = parseFloat(data.SUMMARY.TOTAL_PAID) || 0;
        const balance = parseFloat(data.SUMMARY.BALANCE) || 0;
        const overpaid = parseFloat(data.SUMMARY.OVERPAID) || 0;
        currentFolioSummary = data.SUMMARY || {};

        $('#lbl_total_charges').text('₹' + totalCharges.toLocaleString('en-IN', {minimumFractionDigits: 2}));
        $('#lbl_total_paid').text('₹' + totalPaid.toLocaleString('en-IN', {minimumFractionDigits: 2}));
        $('#lbl_balance').text('₹' + balance.toLocaleString('en-IN', {minimumFractionDigits: 2}));

        if (overpaid > 0) {
            $('#lbl_balance').text(formatMoney(overpaid));
            $('#lbl_balance').removeClass('text-danger').addClass('text-warning');
        } else {
            $('#lbl_balance').removeClass('text-warning').addClass('text-danger');
        }

        // Settlement Progress
        const perc = totalCharges > 0 ? Math.min(100, (totalPaid / totalCharges) * 100) : (totalPaid > 0 ? 100 : 0);
        $('#settlement_percent').text(Math.round(perc) + '%');
        $('#settlement_progress_bar').css('width', perc + '%').removeClass('bg-danger bg-warning bg-success');

        if (perc < 50)
            $('#settlement_progress_bar').addClass('bg-danger');
        else if (perc < 100)
            $('#settlement_progress_bar').addClass('bg-warning');
        else
            $('#settlement_progress_bar').addClass('bg-success');

        renderCheckoutChecklist(totalCharges, totalPaid, balance, data.SUMMARY.PAYMENT_STATUS || '');
        const bookingStatus = ((currentFolioBooking.STATUS || currentFolioBooking.BOOKING_STATUS) || '').trim();
        const folioBillType = bookingStatus === 'CheckedOut' ? 'final' : 'preview';
        $('#folio_print_bill_btn').html(`<i class="ti ti-printer me-1"></i> ${folioBillType === 'final' ? 'Print Final Bill' : 'Preview Bill'}`);

        // Charges Rendering
        let cHtml = '';
        data.CHARGES.forEach(c => {
            const itemBadge = parseInt(c.ITEM_ID) > 0 ? `<span class="badge bg-soft-warning text-warning small border-0 ms-1"><i class="ti ti-package"></i> Stock</span>` : '';
            cHtml += `
                <tr>
                    <td class="ps-4">
                        <div class="fw-bold text-dark">${c.CHARGE_DATE}</div>
                        <span class="badge bg-light text-muted small border shadow-none">${c.CHARGE_TYPE}</span>${itemBadge}
                    </td>
                    <td>
                        <div class="text-muted small">${c.DESCRIPTION}</div>
                        ${parseFloat(c.QTY) > 1 ? `<span class="text-muted small">Qty: ${c.QTY} × ₹${parseFloat(c.UNIT_PRICE).toFixed(2)}</span>` : ''}
                    </td>
                    <td class="text-end pe-2 fw-bold text-primary">₹${parseFloat(c.TOTAL_AMOUNT).toFixed(2)}</td>
                    <td class="text-center pe-3" style="width:40px;">
                        ${hotelCan('void', 'create') ? `<a href="javascript:void(0)" class="text-danger" title="Void this charge" onclick="voidCharge(${c.ID}, '${c.DESCRIPTION.replace(/'/g, "\\'")}')">
                            <i class="ti ti-circle-x fs-18"></i>
                        </a>` : ''}
                    </td>
                </tr>`;
        });
        $('#table_charges_body').html(cHtml || '<tr><td colspan="4" class="text-center p-4"><img src="/assets/img/icons/empty-cart.svg" width="40" class="mb-2 d-block mx-auto opacity-25">No charges logged</td></tr>');

        // Payments Rendering
        let pHtml = '';
        data.PAYMENTS.forEach(p => {
            const paymentAmount = parseFloat(p.AMOUNT) || 0;
            const paymentClass = paymentAmount < 0 ? 'text-danger' : 'text-success';
            const isRefund = paymentAmount < 0 || String(p.PAYMENT_MODE || '').indexOf('REFUND_') === 0;
            const modeLabel = String(p.PAYMENT_MODE || '').replace('REFUND_', '');
            const voucherHtml = p.AC_VOUCHER_NO ? `<div class="small text-primary mt-1"><i class="ti ti-file-invoice me-1"></i>${p.AC_VOUCHER_TYPE || 'Voucher'}: ${p.AC_VOUCHER_NO}</div>` : '<div class="small text-muted mt-1">Voucher not posted</div>';
            pHtml += `
                <tr>
                    <td class="ps-4">
                        <div class="fw-bold text-dark">${p.PAYMENT_DATE}</div>
                        <span class="badge ${isRefund ? 'bg-soft-danger text-danger' : 'bg-soft-success text-success'} small border-0">${isRefund ? 'Refund' : modeLabel}</span>
                    </td>
                    <td>
                        <div class="text-muted small">${p.REFERENCE_NO || p.NOTES || 'No Ref'}</div>
                        ${voucherHtml}
                    </td>
                    <td class="text-end pe-2 fw-bold text-success">₹${parseFloat(p.AMOUNT).toFixed(2)}</td>
                    <td class="text-center pe-3" style="width:40px;">
                        ${hotelCan('void', 'create') ? `<a href="javascript:void(0)" class="text-danger" title="Void this payment" onclick="voidPayment(${p.ID}, '${p.PAYMENT_MODE}', ${parseFloat(p.AMOUNT).toFixed(2)})">
                            <i class="ti ti-circle-x fs-18"></i>
                        </a>` : ''}
                    </td>
                </tr>`;
        });
        $('#table_payments_body').html(pHtml || '<tr><td colspan="4" class="text-center p-4"><img src="/assets/img/icons/empty-cart.svg" width="40" class="mb-2 d-block mx-auto opacity-25">No payments received</td></tr>');
    };

    const renderCheckoutChecklist = (totalCharges, totalPaid, balance, paymentStatus) => {
        if (!currentCheckoutRow) {
            return;
        }
        const overpaid = currentFolioSummary ? (parseFloat(currentFolioSummary.OVERPAID) || 0) : 0;
        $('#checkout_total_display').text(formatMoney(totalCharges));
        $('#checkout_paid_display').text(formatMoney(totalPaid));
        $('#checkout_due_display').text(formatMoney(overpaid > 0 ? overpaid : balance));
        $('#checkout_payment_badge').text(paymentStatus || (balance <= 0 ? 'Paid' : 'Unpaid'));

        $('#btn_collect_due, #btn_refund_overpaid').addClass('d-none');

        if (overpaid > 0) {
            $('#checkout_status_alert')
                    .attr('class', 'alert alert-danger py-2 px-3 mt-3 mb-0')
                    .html(`<i class="ti ti-cash-banknote-off me-1"></i> Overpaid ${formatMoney(overpaid)}. Record refund before checkout.`);
            $('#btn_refund_overpaid').removeClass('d-none');
            $('#btn_complete_checkout').prop('disabled', true);
        } else if (balance > 0) {
            $('#checkout_status_alert')
                    .attr('class', 'alert alert-warning py-2 px-3 mt-3 mb-0')
                    .html(`<i class="ti ti-alert-triangle me-1"></i> Pending balance ${formatMoney(balance)}. Collect payment before checkout.`);
            $('#btn_collect_due').removeClass('d-none');
            $('#btn_complete_checkout').prop('disabled', true);
        } else {
            $('#checkout_status_alert')
                    .attr('class', 'alert alert-success py-2 px-3 mt-3 mb-0')
                    .html('<i class="ti ti-circle-check me-1"></i> Folio settled. Checkout can be completed.');
            $('#btn_complete_checkout').prop('disabled', false);
        }
    };

    const prepareDuePayment = () => {
        if (!hotelCan('payments', 'create'))
            return hotelPermissionDenied();
        const balance = currentFolioSummary ? (parseFloat(currentFolioSummary.BALANCE) || 0) : 0;
        if (balance <= 0) {
            toastr.info("No pending balance to collect.");
            return;
        }
        $('#add_charge_section').addClass('d-none');
        $('#add_payment_section').removeClass('d-none');
        $('#new_pay_amt').val(balance.toFixed(2)).focus();
        $('#new_pay_ref').val('Checkout settlement');
    };

    const prepareRefundPayment = () => {
        if (!hotelCan('refunds', 'create'))
            return hotelPermissionDenied();
        const overpaid = currentFolioSummary ? (parseFloat(currentFolioSummary.OVERPAID) || 0) : 0;
        if (overpaid <= 0) {
            toastr.info("No overpaid amount to refund.");
            return;
        }

        const refundAmountInput = prompt("Enter refund amount", overpaid.toFixed(2));
        if (refundAmountInput === null) {
            return;
        }

        const refundAmount = parseFloat(refundAmountInput) || 0;
        if (refundAmount <= 0) {
            toastr.warning("Please enter a valid refund amount.");
            return;
        }
        if (refundAmount > overpaid) {
            toastr.warning("Refund cannot exceed overpaid amount.");
            return;
        }

        const modeInput = prompt("Refund mode: CASH, CARD, UPI, BANK", "CASH");
        if (modeInput === null) {
            return;
        }
        const refundMode = $.trim(modeInput || 'CASH').toUpperCase();
        const refInput = prompt("Refund reference / note", "Checkout refund");
        if (refInput === null) {
            return;
        }

        if (!confirm(`Record refund of ${formatMoney(refundAmount)} by ${refundMode}?`)) {
            return;
        }

        const btn = $('#btn_refund_overpaid');
        btn.prop('disabled', true).html('<i class="ti ti-loader animate-spin me-1"></i> Refunding...');

        $.ajax({
            url: "/api/folio/add_refund",
            type: "POST",
            data: {
                BOOKING_ID: currentBookingIdForFolio,
                PAYMENT_MODE: refundMode,
                REFERENCE_NO: refInput,
                NOTES: 'Checkout overpayment refund',
                AMOUNT: refundAmount
            },
            headers: {'Authorization': 'Bearer <?= Session::getAppKey() ?>'},
            success: (r) => {
                let json = (typeof r === 'string') ? JSON.parse(r) : r;
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success(json.MESSAGE || "Refund recorded.");
                    loadFolioData();
                    if (bookingDataTable) {
                        bookingDataTable.ajax.reload(null, false);
                    }
                } else {
                    toastr.error(json.MESSAGE || "Failed to record refund.");
                }
            },
            error: () => toastr.error("API error while recording refund."),
            complete: () => btn.prop('disabled', false).html('<i class="ti ti-cash-banknote-off me-1"></i> Refund Excess')
        });
    };

    const completeCheckoutFromFolio = () => {
        if (!hotelCan('checkinCheckout', 'update'))
            return hotelPermissionDenied();
        if (!currentCheckoutRow) {
            toastr.error("No checkout room selected.");
            return;
        }
        const balance = currentFolioSummary ? (parseFloat(currentFolioSummary.BALANCE) || 0) : 0;
        const overpaid = currentFolioSummary ? (parseFloat(currentFolioSummary.OVERPAID) || 0) : 0;
        if (overpaid > 0) {
            toastr.warning("Record refund before checkout.");
            return;
        }
        if (balance > 0) {
            toastr.warning("Collect pending balance before checkout.");
            return;
        }
        submitCheckoutRequest(currentCheckoutRow);
    };

    const submitCheckoutRequest = (row) => {
        if (!hotelCan('checkinCheckout', 'update'))
            return hotelPermissionDenied();
        if (!row) {
            toastr.error("No checkout room selected.");
            return;
        }

        const btn = $('#btn_complete_checkout');
        btn.prop('disabled', true).html('<i class="ti ti-loader animate-spin me-1"></i> Checking out...');

        $.ajax({
            url: "/api/room_bookings/save",
            type: "POST",
            data: {
                ID: row.ID,
                BOOKING_ID: row.BOOKING_ID,
                ROOM_ID: row.ROOM_ID,
                CHECK_IN_DATE: row.CHECK_IN_DATE,
                CHECK_OUT_DATE: row.CHECK_OUT_DATE,
                STATUS: 'CheckedOut'
            },
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>
            },
            success: (resp) => {
                let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Guest checkout successfully processed.");
                    $('#checkout_checklist_card').addClass('d-none');
                    $('#checkout_success_label').text(`Room ${row.ROOM_NUMBER || ''} checkout completed.`);
                    $('#checkout_success_card').removeClass('d-none');
                    currentCheckoutRow = null;
                    loadFolioData();
                    bookingDataTable.ajax.reload(null, false);
                    if (typeof load_room_list === "function") {
                        load_room_list();
                    }
                } else {
                    if (json.NEEDS_FORCE) {
                        toastr.warning(json.SUB_MESSAGE || "Checkout blocked. Please settle folio first.", "Checkout Blocked");
                        loadFolioData();
                    } else {
                        toastr.error(json.SUB_MESSAGE || "Error checking out.", "Error");
                    }
                }
            },
            error: () => toastr.error("API error during checkout.", "Error"),
            complete: () => btn.prop('disabled', false).html('<i class="ti ti-logout me-1"></i> Complete Checkout')
        });
    };

    // --- Void Charge ---
    const voidCharge = (chargeId, desc) => {
        if (!hotelCan('void', 'create'))
            return hotelPermissionDenied();
        if (!confirm(`Void charge "${desc}"?\n\nThis will reverse any stock deduction and remove the charge from the folio.`))
            return;
        $.ajax({
            url: "/api/folio/void_charge", type: "POST",
            data: {CHARGE_ID: chargeId},
            headers: {'Authorization': 'Bearer <?= Session::getAppKey() ?>'},
            success: (r) => {
                let json = (typeof r === 'string') ? JSON.parse(r) : r;
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success(json.MESSAGE || "Charge voided");
                    loadFolioData();
                } else {
                    toastr.error(json.MESSAGE || "Failed to void charge");
                }
            }
        });
    };

    // --- Void Payment ---
    const voidPayment = (paymentId, mode, amount) => {
        if (!hotelCan('void', 'create'))
            return hotelPermissionDenied();
        if (!confirm(`Void ${mode} payment of ₹${amount}?\n\nThis will reverse the accounting entry.`))
            return;
        $.ajax({
            url: "/api/folio/void_payment", type: "POST",
            data: {PAYMENT_ID: paymentId},
            headers: {'Authorization': 'Bearer <?= Session::getAppKey() ?>'},
            success: (r) => {
                let json = (typeof r === 'string') ? JSON.parse(r) : r;
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success(json.MESSAGE || "Payment voided");
                    loadFolioData();
                } else {
                    toastr.error(json.MESSAGE || "Failed to void payment");
                }
            }
        });
    };

    // ─── Inventory Item Search ───
    let itemSearchTimer = null;
    let inventoryItems = [];

    $('#new_charge_item_search').on('input', function () {
        const q = $(this).val().trim();
        clearTimeout(itemSearchTimer);
        if (q.length < 2) {
            $('#item_search_results').removeClass('show').empty();
            return;
        }
        itemSearchTimer = setTimeout(() => {
            $.ajax({
                url: `/api/voucher/load_search_item_master`,
                type: "POST",

                data: {SEARCH_ITEM_NAME: q},
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                    inventoryItems = json.RS || [];
                    let html = '';
                    if (inventoryItems.length === 0) {
                        html = '<div class="dropdown-item text-muted small">No items found</div>';
                    } else {
                        inventoryItems.forEach((item, idx) => {
                            const stock = parseFloat(item.CLOSING_STOCK) || 0;
                            const stockClass = stock > 0 ? 'text-success' : 'text-danger';
                            html += `<a href="javascript:void(0)" class="dropdown-item d-flex justify-content-between align-items-center py-2" onclick="selectInventoryItem(${idx})">
                                <div>
                                    <strong>${item.ITEM_NAME}</strong>
                                    <div class="small text-muted">${item.ITEM_CODE || ''} ${item.HSN_CODE ? '| HSN: ' + item.HSN_CODE : ''}</div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold">₹${parseFloat(item.PRICE_WITH_TAX_SU || item.PRICE_WITH_TAX || 0).toFixed(2)}</div>
                                    <small class="${stockClass}">Stock: ${stock} ${item.UNIT || ''}</small>
                                </div>
                            </a>`;
                        });
                    }
                    $('#item_search_results').html(html).addClass('show');
                }
            });
        }, 300);
    });

    // Hide dropdown on outside click
    $(document).on('click', function (e) {
        if (!$(e.target).closest('#new_charge_item_search, #item_search_results').length) {
            $('#item_search_results').removeClass('show');
        }
    });

    const selectInventoryItem = (idx) => {
        const item = inventoryItems[idx];
        if (!item)
            return;

        $('#new_charge_item_id').val(item.ID);
        $('#new_charge_godown_id').val(item.GODOWN_ID || 0);
        $('#new_charge_item_search').val(item.ITEM_NAME);
        $('#new_charge_desc').val(item.ITEM_NAME);
        $('#new_charge_unit_price').val(parseFloat(item.PRICE_WITHOUT_TAX_SU || item.PRICE_WITHOUT_TAX || 0).toFixed(2));
        $('#new_charge_tax_pct').val(parseFloat(item.GST_PERCENTAGE || item.TAX_PERCENTAGE || 0));
        $('#new_charge_qty').val(1);

        // Show selected badge
        $('#badge_item_name').text(item.ITEM_NAME);
        $('#badge_item_stock').text('Stock: ' + (parseFloat(item.CLOSING_STOCK) || 0) + ' ' + (item.UNIT || ''));
        $('#selected_item_badge').removeClass('d-none');

        recalcChargeTotal();
        $('#item_search_results').removeClass('show');
    };

    const clearItemSelection = () => {
        $('#new_charge_item_id').val(0);
        $('#new_charge_godown_id').val(0);
        $('#new_charge_item_search').val('');
        $('#selected_item_badge').addClass('d-none');
    };

    // Auto-recalc total when qty, unit price, or tax% changes
    $(document).on('input change', '#new_charge_qty, #new_charge_unit_price, #new_charge_tax_pct', recalcChargeTotal);

    function recalcChargeTotal() {
        const qty = parseFloat($('#new_charge_qty').val()) || 1;
        const unitPrice = parseFloat($('#new_charge_unit_price').val()) || 0;
        const taxPct = parseFloat($('#new_charge_tax_pct').val()) || 0;
        const subtotal = qty * unitPrice;
        const taxAmt = (subtotal * taxPct) / 100;
        const total = subtotal + taxAmt;
        $('#new_charge_tax_amt').val(taxAmt.toFixed(2));
        $('#new_charge_amt').val(total.toFixed(2));
    }

    const submitCharge = () => {
        if (!hotelCan('charges', 'create'))
            return hotelPermissionDenied();
        const amt = parseFloat($('#new_charge_amt').val());
        if (!amt || amt <= 0)
            return toastr.warning("Please enter a valid amount");

        const btn = $(event.currentTarget);
        btn.prop('disabled', true).html('<i class="ti ti-loader animate-spin"></i>');

        $.ajax({
            url: "/api/folio/add_charge", type: "POST",
            data: {
                BOOKING_ID: currentBookingIdForFolio,
                CHARGE_TYPE: $('#new_charge_type').val(),
                DESCRIPTION: $('#new_charge_desc').val(),
                QTY: parseFloat($('#new_charge_qty').val()) || 1,
                UNIT_PRICE: parseFloat($('#new_charge_unit_price').val()) || 0,
                TAX_PERCENT: parseFloat($('#new_charge_tax_pct').val()) || 0,
                TAX_AMOUNT: parseFloat($('#new_charge_tax_amt').val()) || 0,
                TOTAL_AMOUNT: amt,
                ITEM_ID: parseInt($('#new_charge_item_id').val()) || 0,
                GODOWN_ID: parseInt($('#new_charge_godown_id').val()) || 0
            },
            headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
            success: (r) => {
                loadFolioData();
                $('#add_charge_section').addClass('d-none');
                $('#new_charge_amt, #new_charge_desc, #new_charge_unit_price, #new_charge_item_search').val('');
                $('#new_charge_qty').val(1);
                $('#new_charge_tax_pct, #new_charge_tax_amt').val(0);
                clearItemSelection();
                toastr.success("Charge posted successfully");
            },
            complete: () => btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Post')
        });
    };

    const submitPayment = (btnEl) => {
        if (!hotelCan('payments', 'create'))
            return hotelPermissionDenied();
        const amt = parseFloat($('#new_pay_amt').val()) || 0;
        if (!amt || amt <= 0)
            return toastr.warning("Please enter a valid amount");

        const btn = btnEl ? $(btnEl) : $('#add_payment_section .btn-success').first();
        btn.prop('disabled', true).html('<i class="ti ti-loader animate-spin"></i>');

        $.ajax({
            url: "/api/folio/add_payment", type: "POST",
            data: {
                BOOKING_ID: currentBookingIdForFolio,
                PAYMENT_MODE: $('#new_pay_mode').val(),
                REFERENCE_NO: $('#new_pay_ref').val(),
                AMOUNT: amt
            },
            headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
            success: (r) => {
                let json = (typeof r === 'string') ? JSON.parse(r) : r;
                if (parseInt(json.SUCCESS) > 0) {
                    loadFolioData();
                    $('#add_payment_section').addClass('d-none');
                    $('#new_pay_amt, #new_pay_ref').val('');
                    toastr.success("Payment recorded successfully");
                    if (bookingDataTable) {
                        bookingDataTable.ajax.reload(null, false);
                    }
                } else {
                    toastr.error(json.MESSAGE || json.SUB_MESSAGE || "Failed to record payment.");
                }
            },
            complete: () => btn.prop('disabled', false).text('Submit')
        });
    };

    const handleFormSubmission = () => {
        $('#submit_btn').on('click', function (e) {
            e.preventDefault();
            const bookingRoomId = parseInt($('#ID').val() || 0, 10);
            if (bookingRoomId > 0 && !hotelCan('allocation', 'update'))
                return hotelPermissionDenied();
            if (bookingRoomId <= 0 && !hotelCan('allocation', 'create'))
                return hotelPermissionDenied();
            const submitBtn = $("#submit_btn");
            submitBtn.prop("disabled", true).text("Saving...");
            $.ajax({
                url: "/api/room_bookings/save", type: "POST", data: getBookingFormData(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success(json.SUB_MESSAGE, "Success");
                        $('#booking_details_sidebar').offcanvas('hide');
                        bookingDataTable.ajax.reload(null, false);
                    } else {
                        toastr.error(json.SUB_MESSAGE, "Checkout Blocked");
                        if (json.NEEDS_FORCE) {
                            $('#force_checkout_wrapper').removeClass('d-none').addClass('animate__animated animate__headShake');
                        }
                    }
                },
                error: () => {
                    toastr.error("An API error occurred.", "Error");
                },
                complete: () => {
                    submitBtn.prop("disabled", false).text("Save Booking");
                }
            });
        });
    };

    const editBookingBtnClick = (id) => {
        if (!hotelCan('allocation', 'update'))
            return hotelPermissionDenied();
        $.ajax({
            url: `/api/room_bookings/get/${id}`, // Corrected to room_bookings API
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function (resp) {
                let json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) === 1 && json.RS) {
                    let booking = json.RS;
                    resetBookingEditMode();
                    $('#sidebar_title').text(`Edit Stay Record: Room ${booking.ROOM_NUMBER}`);

                    for (const key in booking) {
                        const $element = $(`#${key}`);

                        if ($element.length) {
                            if (key.endsWith('_DATE') && booking[key]) {
                                // Extract just the YYYY-MM-DD part if it's a datetime
                                $element.val(booking[key].split(' ')[0]);
                            } else if ($element.is('select')) {
                                const value = booking[key];
                                if ($element.find(`option[value="${value}"]`).length === 0) {
                                    let displayText = value;
                                    if (key === 'BOOKING_ID' && booking.BOOKING_CODE) {
                                        displayText = `${booking.BOOKING_CODE} - ${booking.CUSTOMER_NAME || booking.GUEST_NAME || ''}`;
                                    } else if (key === 'ROOM_ID' && booking.ROOM_NUMBER) {
                                        displayText = `${booking.ROOM_NUMBER} - ${booking.ROOM_TYPE || ''}`;
                                    }
                                    $element.append(`<option value="${value}">${displayText}</option>`);
                                }
                                $element.val(value).trigger('change');
                            } else {
                                $element.val(booking[key]);
                            }
                        }
                    }

                    $('#ID').val(booking.ID);
                    applyBookingEditMode(booking);

                    // Reset force checkout
                    $('#force_checkout_wrapper').addClass('d-none').removeClass('animate__animated animate__headShake');
                    $('#FORCE_CHECKOUT').prop('checked', false);

                    calculatePricing();
                    load_room_list(booking.ROOM_ID);
                    $('#booking_details_sidebar').offcanvas('show');
                } else {
                    toastr.error("Could not find stay record.", "Error");
                }
            },
            error: function () {
                toastr.error("Failed to load stay data.", "Error");
            }
        });
    };

    const deleteBookingBtnClick = async (id) => {
        if (!hotelCan('allocation', 'delete'))
            return hotelPermissionDenied();
        const result = await Swal.fire({
            title: "Cancel stay and release room?",
            text: "This will cancel the stay and void any linked room-rent charges.",
            icon: "warning",
            input: "textarea",
            inputLabel: "Cancellation reason",
            inputPlaceholder: "Enter a reason for the audit record",
            inputValidator: value => value.trim() ? undefined : "Cancellation reason is required.",
            showCancelButton: true,
            confirmButtonText: "Confirm cancellation",
            cancelButtonText: "Keep stay",
            confirmButtonColor: "#dc3545",
            focusConfirm: false
        });
        if (!result.isConfirmed)
            return;

        $.ajax({
            url: `/api/room_bookings/delete/${id}`,
            type: "POST",
            dataType: "json",
            data: {CANCEL_REASON: result.value.trim()},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (json) => {
                if (parseInt(json.SUCCESS, 10) === 1) {
                    toastr.success(json.MESSAGE || "Stay cancelled and room released.", "Success");
                    bookingDataTable.ajax.reload(null, false);
                    if (typeof load_room_list === "function") {
                        load_room_list();
                    }
                } else {
                    toastr.error(json.MESSAGE || "Failed to cancel stay.", "Error");
                }
            },
            error: () => {
                toastr.error("API error during cancellation.", "Error");
            }
        });
    };



    function load_room_list(selectedRoomId) {
        selectedRoomId = selectedRoomId || $('#ROOM_ID').val() || '';
        const checkIn = $('#CHECK_IN_DATE').val();
        const checkOut = $('#CHECK_OUT_DATE').val();
        const bookingRoomId = parseInt($('#ID').val() || 0);
        let roomUrl = "/api/rooms/lists";
        if (checkIn && checkOut) {
            roomUrl += "?check_in=" + encodeURIComponent(checkIn) + "&check_out=" + encodeURIComponent(checkOut);
            if (bookingRoomId > 0) {
                roomUrl += "&exclude_booking_room_id=" + encodeURIComponent(bookingRoomId);
            }
        }

        $.ajax({
            url: roomUrl,
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function (resp) {
                let json = JSON.parse(resp);
                if (json.SUCCESS && Array.isArray(json.RS)) {
                    // CRITICAL FIX: Store ALL rooms in roomDataList so that pricing logic 
                    // works for 'Occupied' rooms during an EDIT.
                    roomDataList = json.RS;

                    let roomSelect = $('#ROOM_ID');
                    roomSelect.empty();
                    roomSelect.append(`<option value="">-- Select Room --</option>`);

                    let selectedRoomAdded = false;
                    roomDataList.forEach(room => {
                        const roomStatusStr = room.STATUS ? room.STATUS.trim() : "Available";
                        const isAvailableForDates = parseInt(room.CURRENT_BOOKING_ID || 0) === 0;
                        const isAvailable = checkIn && checkOut ? isAvailableForDates : roomStatusStr === "Available";
                        const isSelectedRoom = selectedRoomId && String(room.ID) === String(selectedRoomId);
                        const displayType = room.ROOM_TYPE || room.TYPE || room.CATEGORY || '';
                        const dateStatus = isAvailableForDates ? 'Available' : `Booked ${room.CURRENT_CHECK_IN_DATE || ''} to ${room.CURRENT_CHECK_OUT_DATE || ''}`;
                        const label = `${room.ROOM_NUMBER} - ${displayType} (${checkIn && checkOut ? dateStatus : room.STATUS})`;

                        if (isAvailable || isSelectedRoom) {
                            roomSelect.append(`<option value="${room.ID}">${label}</option>`);
                            if (isSelectedRoom) {
                                selectedRoomAdded = true;
                            }
                        }
                    });
                    if (selectedRoomId && selectedRoomAdded) {
                        roomSelect.val(selectedRoomId);
                    } else if (selectedRoomId && checkIn && checkOut) {
                        roomSelect.val('');
                        $('#ROOM_NUMBER, #ROOM_TYPE, #BED_TYPE').val('');
                        $('#BASE_RATE, #EXTRA_BED_CHARGE').val(0);
                        calculatePricing();
                    }
                    console.log('Room infrastructure loaded:', roomDataList.length, 'rooms');
                }
            }
        });
    }

    function load_booking_id_list() {
        $.ajax({
            url: "/api/bookings/lists",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function (resp) {
                let json = JSON.parse(resp);
                if (json.SUCCESS && Array.isArray(json.RS)) {
                    bookingDataList = json.RS.filter(booking =>
                        booking.STATUS && booking.STATUS.trim() === "Pending");// save for later
                    let bookingSelect = $('#BOOKING_ID');
                    bookingSelect.empty();
                    bookingSelect.append(`<option value="">-- Select Booking --</option>`);

                    bookingDataList.forEach(booking => {
                        bookingSelect.append(
                                `<option value="${booking.ID}">${booking.BOOKING_CODE} - ${booking.CUSTOMER_NAME}</option>`
                                );
                    });
                }
            }
        });
    }

    // --- GUEST CRM LOGIC ---
    function calculateLoyaltyTier(spent) {
        if (spent >= 150000)
            return {name: 'Platinum', class: 'text-platinum'};
        if (spent >= 50000)
            return {name: 'Gold', class: 'text-warning'};
        if (spent >= 10000)
            return {name: 'Silver', class: 'text-silver'};
        return {name: 'Base', class: 'text-muted'};
    }

    const searchGuest = () => {
        const phone = $('#SEARCH_MOBILE').val();
        if (phone.length < 10) {
            toastr.warning("Please enter a valid 10-digit mobile number.", "Input Required");
            return;
        }

        const btn = $('#btn_search_guest');
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="ti ti-loader animate-spin"></i>');

        $.ajax({
            url: `/api/customers/get_by_phone/${phone}`,
            type: "GET",
            headers: {'Authorization': 'Bearer <?= Session::getAppKey() ?>'},
            success: (resp) => {
                const json = JSON.parse(resp);
                if (json.SUCCESS && json.RS) {
                    const guest = json.RS;
                    $('#CUSTOMER_ID').val(guest.ID);
                    $('#GUEST_NAME').val(guest.FULL_NAME || guest.CUSTOMER_NAME || '');
                    $('#ID_TYPE').val(guest.ID_TYPE || 'Aadhar Card');
                    $('#ID_NUMBER').val(guest.ID_NUMBER || '');

                    // CRM Intel
                    $('#lbl_guest_id').text(guest.ID);
                    $('#GUEST_PREFERENCES').val(guest.REMARKS || guest.NOTES || 'No special preferences recorded.');
                    $('#lbl_total_visits').text(guest.STAY_COUNT || 1);
                    $('#lbl_lifetime_spent').text('₹' + (parseFloat(guest.LIFETIME_SPENT) || 0).toLocaleString());

                    const tier = calculateLoyaltyTier(parseFloat(guest.LIFETIME_SPENT) || 0);
                    $('#lbl_loyalty_tier').text(tier.name).attr('class', tier.class);

                    if (parseInt(guest.VIP))
                        $('#badge_vip_status').show();
                    else
                        $('#badge_vip_status').hide();
                    if (parseInt(guest.BLACKLISTED))
                        $('#badge_blacklist_status').show();
                    else
                        $('#badge_blacklist_status').hide();

                    $('#guest_history_hint').removeClass('d-none').addClass('animate__animated animate__fadeInDown');
                    toastr.success(`Found profile for ${guest.FULL_NAME}`, "Guest Match");
                } else {
                    $('#CUSTOMER_ID').val(0);
                    $('#guest_history_hint').addClass('d-none');
                    toastr.info("No existing profile found. You can enter details for a new guest.", "New Guest");
                }
            },
            error: () => {
                toastr.error("API error during guest search.", "Error");
            },
            complete: () => {
                btn.prop('disabled', false).html(originalHtml);
            }
        });
    };

    function setCheckAndCheckOutDat() {

        $('#btn_search_guest').on('click', searchGuest);
        $('#SEARCH_MOBILE').on('keypress', (e) => {
            if (e.which === 13) {
                e.preventDefault();
                searchGuest();
            }
        });

        $('#BOOKING_ID').on('change', function () {
            let selectedId = $(this).val();
            if (!selectedId)
                return;

            let selectedBooking = bookingDataList.find(b => b.ID === selectedId);
            if (selectedBooking) {
                // assuming API returns CHECK_IN_DATE and CHECK_OUT_DATE in format YYYY-MM-DD
                $('#CHECK_IN_DATE').val(selectedBooking.CHECK_IN_DATE);
                $('#CHECK_OUT_DATE').val(selectedBooking.CHECK_OUT_DATE);
                $('#CUSTOMER_ID').val(selectedBooking.CUSTOMER_ID);
                load_room_list();
            }
        });

    }





    // --- TIMELINE LOGIC ---
    let timelineStartDate = new Date();
    timelineStartDate.setHours(0, 0, 0, 0);

    const switchView = (view) => {
        if (view === 'list') {
            $('#timeline_view_container').addClass('d-none');
            $('#list_view_container').removeClass('d-none');
            $('#btn_timeline_view').removeClass('active');
            $('#btn_list_view').addClass('active');
        } else {
            $('#list_view_container').addClass('d-none');
            $('#timeline_view_container').removeClass('d-none');
            $('#btn_list_view').removeClass('active');
            $('#btn_timeline_view').addClass('active');
            renderTimeline();
        }
    };

    const changeTimelineDate = (days) => {
        timelineStartDate.setDate(timelineStartDate.getDate() + days);
        renderTimeline();
    };

    const resetTimelineDate = () => {
        timelineStartDate = new Date();
        timelineStartDate.setHours(0, 0, 0, 0);
        renderTimeline();
    };

    const renderTimeline = () => {
        const grid = $('#timeline_grid');
        grid.empty();

        // Calculate headers
        grid.append('<div class="timeline-header sticky-col">Room / Date</div>');
        for (let i = 0; i < 14; i++) {
            const date = new Date(timelineStartDate);
            date.setDate(date.getDate() + i);
            const isToday = date.toDateString() === new Date().toDateString();
            const dateStr = date.toLocaleDateString('en-GB', {day: '2-digit', month: 'short'});
            const dayName = date.toLocaleDateString('en-GB', {weekday: 'short'});
            grid.append(`<div class="timeline-header ${isToday ? 'timeline-header-today' : ''}">${dateStr}<br><small class="opacity-75">${dayName}</small></div>`);
        }

        // Get all rooms and their bookings
        // We use roomDataList (all rooms) and bookingDataTable (all visible bookings)
        const bookings = bookingDataTable.rows().data().toArray();
        const roomsToDisplay = roomDataList.length > 0 ? roomDataList : [...new Set(bookings.map(b => b.ROOM_ID))].map(id => {
            const b = bookings.find(x => x.ROOM_ID == id);
            return {ID: id, ROOM_NUMBER: b.ROOM_NUMBER, ROOM_TYPE: b.ROOM_TYPE};
        });

        roomsToDisplay.forEach(room => {
            // Room Label Cell
            grid.append(`<div class="timeline-cell timeline-room-label">
                <div class="text-primary fw-bold">Room ${room.ROOM_NUMBER}</div>
                <div class="text-muted small" style="font-size: 10px;">${room.ROOM_TYPE || room.TYPE || 'Standard'}</div>
            </div>`);

            // 14 Empty Cells for the row
            for (let i = 0; i < 14; i++) {
                const date = new Date(timelineStartDate);
                date.setDate(date.getDate() + i);
                const isToday = date.toDateString() === new Date().toDateString();
                grid.append(`<div class="timeline-cell ${isToday ? 'timeline-day-today' : ''}" id="cell_${room.ID}_${i}"></div>`);
            }

            // Overlay Bookings for this room
            const roomBookings = bookings.filter(b => b.ROOM_ID == room.ID);
            roomBookings.forEach(b => {
                const checkIn = new Date(b.CHECK_IN_DATE);
                const checkOut = new Date(b.CHECK_OUT_DATE);

                // Calculate overlap with visible 14-day range
                const rangeEnd = new Date(timelineStartDate);
                rangeEnd.setDate(rangeEnd.getDate() + 14);

                if (checkIn < rangeEnd && checkOut > timelineStartDate) {
                    const startDiff = Math.max(0, Math.floor((checkIn - timelineStartDate) / (1000 * 60 * 60 * 24)));
                    const endDiff = Math.min(14, Math.ceil((checkOut - timelineStartDate) / (1000 * 60 * 60 * 24)));
                    const duration = endDiff - startDiff;

                    if (duration > 0) {
                        const widthPerc = (duration / 14) * (1400 - 180); // Grid width - label width
                        const leftOffset = 180 + (startDiff / 14) * (1400 - 180);

                        const bar = $(`<div class="timeline-booking-bar status-${b.STATUS.replace(/\s+/g, '-').toLowerCase()}" 
                            style="left: ${leftOffset}px; width: ${widthPerc}px;" 
                            onclick="if (!event.target.closest('[data-room-service-stay]')) openFolioModal(${b.BOOKING_ID})">
                            ${roomServiceOrderAction(b.ID, 'btn btn-sm btn-light py-0 px-1 me-1', true)}
                            <i class="ti ti-user-circle me-1"></i> ${b.CUSTOMER_NAME || 'Guest'} (#${b.BOOKING_ID})
                        </div>`);

                        // We need a way to position these bars correctly. For now, we'll append to the wrapper and absolute position.
                        // Better: Append to the first cell of the stay
                        $(`#cell_${room.ID}_${startDiff}`).append(bar);
                    }
                }
            });
        });
    };

    function setRoomDetails() {
        $('#ROOM_ID').on('change', function () {
            let selectedId = $(this).val();

            if (!selectedId) {
                // Clear fields if no room selected
                $('#ROOM_NUMBER').val('');
                $('#ROOM_TYPE').val('');
                $('#BED_TYPE').val('');
                $('#BASE_RATE').val(0);
                $('#EXTRA_BED_CHARGE').val(0);
                calculatePricing();
                return;
            }

            // Find the selected room in the stored data
            let selectedRoom = roomDataList.find(room => room.ID == selectedId);

            if (selectedRoom) {
                console.log('Selected room:', selectedRoom); // DEBUG: Check the room object

                // Set room details
                $('#ROOM_NUMBER').val(selectedRoom.ROOM_NUMBER || '');
                $('#ROOM_TYPE').val(selectedRoom.TYPE || selectedRoom.ROOM_TYPE || '');
                $('#BED_TYPE').val(selectedRoom.BED_TYPE || '');

                // Set pricing from API fields
                $('#BASE_RATE').val(parseFloat(selectedRoom.BASE_RATE) || 0);
                $('#EXTRA_BED_CHARGE').val(parseFloat(selectedRoom.EXTRA_BED_CHARGE) || 0);

                // Trigger price calculation
                calculatePricing();
            }
        });
    }

    window.openChangeRoomModal = () => {
        if (!hotelCan('roomShift', 'create'))
            return hotelPermissionDenied();
        let bookingRoomId = $('#ID').val();
        if (!bookingRoomId || bookingRoomId == 0)
            return toastr.error("Invalid booking record.");
        $('#change_booking_room_id').val(bookingRoomId);
        $('#change_room_reason').val('');
        $('#change_rate_mode').val('same');
        $('#change_manual_base_rate').val(parseFloat($('#BASE_RATE').val() || 0).toFixed(2));
        $('#change_rate_manual_wrap').addClass('d-none');

        const select = $('#change_new_room_id');
        const submit = $('#btn_confirm_room_change');
        select.empty().append(new Option('Checking available rooms…', '')).prop('disabled', true);
        submit.prop('disabled', true);
        $('#modal_change_room').modal('show');
        $.ajax({
            url: `/api/room_bookings/shift_targets/${bookingRoomId}`,
            dataType: 'json',
            cache: false,
            headers: {
                Authorization: 'Bearer <?= Session::getAppKey() ?>',
                mid: <?= Session::getCompanyId() ?>,
                uid: <?= Session::getAppUserId() ?>,
                channel: 'WEB',
                'request-on': Date.now()
            },
            success: (json) => {
                if ($('#change_booking_room_id').val() !== bookingRoomId)
                    return;
                const rooms = json.SUCCESS === 1 ? json.RS : [];
                select.empty().append(new Option(
                        rooms.length ? '-- Choose Room --' : (json.MESSAGE || 'No free rooms for the remaining stay'),
                        ''
                        ));
                rooms.forEach(r => {
                    select.append(new Option(`Room ${r.ROOM_NUMBER} (${r.TYPE || 'Room'})`, r.ID));
                });
                select.prop('disabled', !rooms.length);
                submit.prop('disabled', !rooms.length);
            },
            error: () => {
                if ($('#change_booking_room_id').val() !== bookingRoomId)
                    return;
                select.empty().append(new Option('Could not load rooms. Reopen Shift Room to retry.', ''));
            }
        });
    };

    $('#change_rate_mode').on('change', function () {
        if ($(this).val() === 'manual') {
            $('#change_rate_manual_wrap').removeClass('d-none');
            $('#change_manual_base_rate').focus();
        } else {
            $('#change_rate_manual_wrap').addClass('d-none');
        }
    });

    window.submitChangeRoom = () => {
        if (!hotelCan('roomShift', 'create'))
            return hotelPermissionDenied();
        let bookingRoomId = $('#change_booking_room_id').val();
        let newRoomId = $('#change_new_room_id').val();
        let shiftReason = $('#change_room_reason').val();
        let shiftRateMode = $('#change_rate_mode').val() || 'same';
        let manualBaseRate = parseFloat($('#change_manual_base_rate').val() || 0);

        if (!newRoomId)
            return toastr.warning("Please select a new room to move into.");
        if (!shiftReason || shiftReason.trim() === '')
            return toastr.warning("Please enter shift reason.");
        if (shiftRateMode === 'manual' && manualBaseRate <= 0)
            return toastr.warning("Please enter a manual base rate greater than zero.");

        const btn = $('#btn_confirm_room_change');
        btn.prop('disabled', true).html('<i class="ti ti-loader animate-spin me-2"></i> Shifting...');

        $.ajax({
            url: "/api/room_bookings/change_room",
            type: "POST",
            data: {BOOKING_ROOM_ID: bookingRoomId, NEW_ROOM_ID: newRoomId, SHIFT_REASON: shiftReason, SHIFT_RATE_MODE: shiftRateMode, SHIFT_BASE_RATE: manualBaseRate},
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                if (json.SUCCESS == 1) {
                    toastr.success(json.MESSAGE);
                    $('#modal_change_room').modal('hide');
                    $('#booking_details_sidebar').offcanvas('hide');
                    if (typeof load_room_list === "function") {
                        load_room_list();
                    }
                    if (bookingDataTable) {
                        bookingDataTable.ajax.reload(null, false);
                    }
                } else {
                    toastr.error(json.MESSAGE || "Failed to change room.");
                }
            },
            error: () => toastr.error("API error occurred."),
            complete: () => btn.prop('disabled', false).html('Confirm Shift')
        });
    };

    window.quickCheckIn = (id) => {
        if (!hotelCan('checkinCheckout', 'update'))
            return hotelPermissionDenied();
        const row = bookingDataTable.rows().data().toArray().find(r => r.ID == id);
        if (!row)
            return;

        if (!confirm(`Confirm Check-In for Room ${row.ROOM_NUMBER}?`))
            return;

        $.ajax({
            url: '/api/room_bookings/save',
            type: 'POST',
            data: {
                ID: id,
                BOOKING_ID: row.BOOKING_ID,
                ROOM_ID: row.ROOM_ID,
                CHECK_IN_DATE: row.CHECK_IN_DATE,
                CHECK_OUT_DATE: row.CHECK_OUT_DATE,
                STATUS: 'Occupied'
            },
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Guest successfully checked in.");
                    bookingDataTable.ajax.reload(null, false);
                    if (typeof load_room_list === "function") {
                        load_room_list();
                    }
                } else {
                    toastr.error(json.SUB_MESSAGE || "Error checking in.", "Error");
                }
            }
        });
    };

    window.quickCheckOut = (id) => {
        if (!hotelCan('checkinCheckout', 'update'))
            return hotelPermissionDenied();
        if (!hotelCan('folio', 'read'))
            return hotelPermissionDenied();
        const row = bookingDataTable.rows().data().toArray().find(r => r.ID == id);
        if (!row)
            return;

        if (!confirm(`Open checkout checklist for Room ${row.ROOM_NUMBER}?`))
            return;
        openFolioModal(row.BOOKING_ID, row);
    };

</script>
