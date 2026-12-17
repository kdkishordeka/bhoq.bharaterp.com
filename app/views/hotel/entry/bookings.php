<?php
$hotel_permissions = [
    "advance" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_ADVANCE_BOOKINGS),
        "create" => UserSettings::canCreate(UserSettings::HOTEL_ADVANCE_BOOKINGS),
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_ADVANCE_BOOKINGS),
        "delete" => UserSettings::canDelete(UserSettings::HOTEL_ADVANCE_BOOKINGS)
    ],
    "checkinCheckout" => [
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_CHECKIN_CHECKOUT)
    ],
    "cancelNoShow" => [
        "delete" => UserSettings::canDelete(UserSettings::HOTEL_CANCELLATION_NOSHOW)
    ],
    "customers" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_CUSTOMERS)
    ],
    "invoice" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_INVOICE)
    ],
    "reports" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_REPORTS)
    ]
];
require view_path . "/global/head.php";
?>

<head>
    <style>
        /* General Modal and Form Styles */
        .input-group-text { background-color: #f8f9fa; }
        .form-control[readonly] { background-color: #e9ecef; cursor: not-allowed; }
        .total-display-box p, .total-display-box h5 { margin-bottom: 0.25rem; }
        .modal-body { max-height: 70vh; overflow-y: auto; }

        /* Customer Search Table Styles */
        #customer_search_results_table th, #customer_search_results_table td {
            padding: 0.75rem;
            vertical-align: middle;
        }
        .customer-select-btn { white-space: nowrap; }
        
        /* KPI Card Styles */
        .kpi-card {
            border: none;
            border-radius: 0px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            background: #fff;
            margin-bottom: 10px;
        }
        .kpi-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
        }
        .kpi-icon-container {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }
        .kpi-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 0.25rem;
        }
        .kpi-label {
            font-size: 0.875rem;
            color: #6c757d;
            font-weight: 500;
        }
        .bg-soft-primary { background-color: rgba(61, 107, 233, 0.1) !important; color: #3d6be9 !important; }
        .bg-soft-success { background-color: rgba(40, 199, 111, 0.1) !important; color: #28c76f !important; }
        .bg-soft-warning { background-color: rgba(255, 159, 67, 0.1) !important; color: #ff9f43 !important; }
        .bg-soft-danger { background-color: rgba(234, 84, 85, 0.1) !important; color: #ea5455 !important; }
        .bg-soft-info { background-color: rgba(0, 207, 232, 0.1) !important; color: #00cfe8 !important; }
        
        /* Filter Chip Styles */
        .filter-chips-row { }
        .filter-chip {
            padding: 6px 16px;
            background: #fff;
            border: 1px solid #e1e9f4;
            color: #637381;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            margin-right: 8px;
            margin-bottom: 8px;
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
            box-shadow: 0 4px 10px rgba(61, 107, 233, 0.2);
        }
        .filter-chip i { margin-right: 6px; font-size: 14px; }
        .filter-chip .count {
            margin-left: 8px;
            background: rgba(0,0,0,0.1);
            padding: 1px 6px;
            font-size: 11px;
        }
        .filter-chip.active .count { background: rgba(255,255,255,0.2); }
        
        /* Ensure input validation styles are clear */
        .is-invalid { border-color: #dc3545 !important; }
        .timeline-table th, .timeline-table td { vertical-align: middle; }
        .timeline-cell-booking {
            display: block;
            width: 100%;
            min-height: 34px;
            padding: 5px 6px;
            border: 1px solid transparent;
            font-size: 11px;
            line-height: 1.15;
            cursor: pointer;
            white-space: normal;
        }
        .timeline-cell-booking .guest-name {
            display: block;
            font-weight: 700;
            max-width: 86px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .timeline-cell-booking .booking-meta {
            display: block;
            font-size: 10px;
            opacity: 0.85;
        }
        .timeline-pending { background: #eef4ff; color: #1d4ed8; border-color: #bfdbfe; }
        .timeline-confirmed, .timeline-reserved, .timeline-booked { background: #ecfeff; color: #0e7490; border-color: #a5f3fc; }
        .timeline-checkedin, .timeline-occupied { background: #ecfdf3; color: #15803d; border-color: #bbf7d0; }
        .timeline-checkedout { background: #f1f5f9; color: #475569; border-color: #cbd5e1; }
        .timeline-cancelled { background: #fff1f2; color: #be123c; border-color: #fecdd3; text-decoration: line-through; }
        .timeline-conflict { background: #fef2f2; color: #b91c1c; border-color: #fecaca; box-shadow: inset 0 0 0 1px #ef4444; }
        .booking-row-cancelled { background: #fff1f2 !important; }
        .booking-row-cancelled td { color: #7f1d1d; }
        .booking-row-cancelled .text-muted { color: #9f1239 !important; }
    </style>
    
    
    
<style>
    .room-card-wizard {
        cursor: pointer;
        transition: all 0.2s ease;
        border: 2px solid transparent;
        position: relative;
    }
    .room-card-wizard:hover {
        transform: translateY(-3px);
    }
    .room-card-wizard.selected {
        border-color: #3d6be9;
        background-color: rgba(61, 107, 233, 0.05);
    }
    .room-card-wizard.selected::after {
        content: "\e92b"; /* Tabler check icon */
        font-family: 'tabler-icons';
        position: absolute;
        top: 5px;
        right: 5px;
        background: #3d6be9;
        color: #fff;
        width: 18px;
        height: 18px;
        font-size: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
</style>
</head>


<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex align-items-center">
                <div class="page-title me-3">
                    <h4>Advance Bookings</h4>
                    <h6>Manage all customer bookings</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <?php if ($hotel_permissions["advance"]["create"]): ?>
                <li class="me-2">
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm" id="open_new_booking_btn">
                        <i class="ti ti-circle-plus me-1"></i>New Booking
                    </button>
                </li>
                <?php endif; ?>
                <li class="me-2 d-flex align-items-center bg-light rounded-pill px-2 border">
                    <button class="btn btn-sm btn-primary rounded-pill view-toggle active" data-view="list"><i class="ti ti-list me-1"></i>List</button>
                    <button class="btn btn-sm btn-light rounded-pill view-toggle" data-view="timeline"><i class="ti ti-chart-bar me-1"></i>Timeline</button>
                </li>
                 <?php if ($hotel_permissions["reports"]["read"]): ?>
                 <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" id="generate-pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" id="generate-excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
                <?php endif; ?>
                <?php if ($hotel_permissions["advance"]["update"]): ?>
                <li class="me-2">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="repair_advance_ledger_btn" title="Post old advance payments to ledger">
                        <i class="ti ti-receipt me-1"></i>Repair Ledger
                    </button>
                </li>
                <?php endif; ?>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
        </div>

        <!-- KPI Statistics Row -->
        <div class="row">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card kpi-card">
                    <div class="card-body">
                      
                        <div class="kpi-value" id="kpi_arrivals">0</div>
                        <div class="kpi-label">Today's Arrivals</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card kpi-card">
                    <div class="card-body">
                   
                        <div class="kpi-value" id="kpi_pending">0</div>
                        <div class="kpi-label">Pending Confirmations</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card kpi-card">
                    <div class="card-body">
                    
                        <div class="kpi-value" id="kpi_advance">₹0.00</div>
                        <div class="kpi-label">Net Collection</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card kpi-card">
                    <div class="card-body">
                   
                        <div class="kpi-value" id="kpi_revenue">₹0.00</div>
                        <div class="kpi-label">Expected Booking Value</div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Filter Chips Row -->
        <div class="row filter-chips-row">
            <div class="col-12">
                <div class="filter-chip active" data-filter="all">
                    <i class="ti ti-list"></i> All Bookings <span class="count" id="count_all">0</span>
                </div>
                <div class="filter-chip" data-filter="arrivals">
                    <i class="ti ti-calendar-bolt text-primary"></i> Today's Arrivals <span class="count" id="count_arrivals">0</span>
                </div>
                <div class="filter-chip" data-filter="overdue">
                    <i class="ti ti-alert-triangle text-danger"></i> Overdue Check-in <span class="count" id="count_overdue">0</span>
                </div>
                <div class="filter-chip" data-filter="settled">
                    <i class="ti ti-circle-check text-success"></i> Fully Paid <span class="count" id="count_settled">0</span>
                </div>
                <div class="filter-chip" data-filter="unpaid">
                    <i class="ti ti-circle-x text-warning"></i> Balance Due <span class="count" id="count_unpaid">0</span>
                </div>
            </div>
        </div>
        <!-- End Filter Chips Row -->

        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px; margin-top: 2px;">
            <div class="card-header" style="padding: 10px;">
                <div class="row align-items-end">
                    <div class="col-lg-10">
                        <div class="row">

                            <div class="col-md-3">
                                <label class="form-label">Choose Date </label>
                                <div class="input-icon-start position-relative">
                                    <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy" readonly>
                                    <span class="input-icon-left">
                                        <i class="ti ti-calendar"></i>
                                    </span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Status</label>
                                <select class="form-control" id="booking_status_filter">
                                    <option value="" selected>All Booking Status</option>
                                    <option>Pending</option>
                                    <option>Confirmed</option>
                                    <option>CheckedIn</option>
                                    <option>CheckedOut</option>
                                    <option>Cancelled</option>
                                    <option>NoShow</option>
                                </select>
                            </div>
                            <div class="col-md-3">

                                <label class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" value=""  placeholder="Search">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable1">
                        <thead class="thead-light">
                          <tr>
                                <th class="text-center" style="width: 15px">#</th>
                                <th>Booking Code</th>
                                <th>Customer Name</th>
                                <th>Check-in Date<br>Check-out date</th>
                                <th>Booking Value</th>
                                <th>Payment Status</th>
                                <th>Status</th>
                                <th style="width: 20px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    
    
<!-- Timeline View Container (Hidden by default) -->
<div id="timeline_view_container" class="d-none mt-3">
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div id="timeline_calendar_header" class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">Booking Timeline</h5>
                <div class="btn-group">
                    <button class="btn btn-outline-secondary btn-sm" id="timeline_prev"><i class="ti ti-chevron-left"></i></button>
                    <button class="btn btn-outline-secondary btn-sm" id="timeline_today">Today</button>
                    <button class="btn btn-outline-secondary btn-sm" id="timeline_next"><i class="ti ti-chevron-right"></i></button>
                </div>
            </div>
            <div id="timeline_grid" style="overflow-x: auto;">
                <!-- Timeline Grid will be rendered here -->
            </div>
        </div>
    </div>
</div>

    
    <?php require view_path . "/global/company_footer.php"; ?>

</div>




<!-- Add/Edit Booking Sidebar -->
<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="booking_details_sidebar" style="width: 60%;">
    <div class="offcanvas-body p-0"><div class="page-wrapper-new"><div class="content">
        <div class="page-header justify-content-between mb-4">
            <h4 id="sidebar_title">New Booking</h4>
            <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
        </div>
        <form id="booking_form">
            <input type="hidden" name="ID" id="ID" value="0"/>
            
            <div class="card border shadow-none mb-3">
                <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark"><i class="ti ti-user-circle me-1 text-primary"></i>Guest Details</span>
                    <span id="booking_customer_badge" class="badge bg-soft-secondary text-muted">New Guest</span>
                </div>
                <div class="card-body p-3">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold mb-1">Mobile Number <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="ti ti-phone"></i></span>
                                <input type="tel" class="form-control" id="booking_mobile_number" placeholder="10-digit Mobile" maxlength="15" autocomplete="off">
                                <button class="btn btn-outline-primary" type="button" id="open_customer_modal_btn" title="Search or add customer"><i class="ti ti-search"></i></button>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold mb-1">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="selected_customer_name" placeholder="Guest Full Name" autocomplete="off">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold mb-1">Gender</label>
                            <select class="form-select form-select-sm" id="booking_customer_gender" name="GENDER">
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1 text-muted">Email (Optional)</label>
                            <input type="email" class="form-control form-control-sm" id="booking_customer_email" name="EMAIL" placeholder="guest@example.com">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1 text-muted">ID Proof Type</label>
                            <select class="form-select form-select-sm" id="booking_customer_id_type" name="ID_TYPE">
                                <option value="Aadhaar">Aadhaar Card</option>
                                <option value="Passport">Passport</option>
                                <option value="Driving License">Driving License</option>
                                <option value="Voter ID">Voter ID</option>
                                <option value="Other">Other Government ID</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1 text-muted">ID Number</label>
                            <input type="text" class="form-control form-control-sm" id="booking_customer_id_number" name="ID_NUMBER" placeholder="Enter ID #">
                        </div>
                    </div>
                </div>
            </div>
            <input type="hidden" name="CUSTOMER_ID" id="CUSTOMER_ID">
            <input type="hidden" name="CUSTOMER_NAME" id="CUSTOMER_NAME">
            <div class="row">
                <div class="col-12 mb-3" id="historical_entry_option">
                    <label><input type="checkbox" name="HISTORICAL_ENTRY" id="HISTORICAL_ENTRY" value="1"> Old record entry (completed stay)</label>
                    <small class="d-block text-muted">Enter check-in and check-out dates before, on, or after today. The booking is saved as CheckedOut without changing the room's current status.</small>
                </div>
                <div class="col-md-6"><div class="input-blocks"><label>Check-in Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="CHECK_IN_DATE" id="CHECK_IN_DATE"></div></div>
                <div class="col-md-6"><div class="input-blocks"><label>Check-out Date <span class="text-danger">*</span></label><input type="date" class="form-control" name="CHECK_OUT_DATE" id="CHECK_OUT_DATE"></div></div>
                <div class="col-12" id="availability_info_container">
                    <div id="availability_info"></div>
                </div>
                <div class="col-12">
                    <div class="input-blocks mb-2">
                        <label class="d-flex justify-content-between align-items-center mb-1">
                            <span>Room Allocation <span class="text-danger">*</span></span>
                            <button type="button" class="btn btn-sm btn-soft-primary" id="open_room_wizard_btn">
                                <i class="ti ti-layout-grid me-1"></i>Choose Multiple Rooms (Wizard)
                            </button>
                        </label>
                        
                        <!-- Quick Room Selection Dropdown -->
                        <div class="mb-2">
                            <select class="form-control" id="form_room_select">
                                <option value="">-- Choose Check-in & Check-out Dates First --</option>
                            </select>
                        </div>

                        <!-- Selected Rooms List -->
                        <div id="selected_rooms_container" class="mt-2">
                            <div class="text-center p-3 border rounded bg-light border-dashed" id="no_rooms_msg">
                                <small class="text-muted">No rooms selected. Pick an available room above or use the Room Wizard.</small>
                            </div>
                            <div id="room_list_items" class="d-flex flex-column gap-2"></div>
                        </div>
                        
                        <!-- Hidden inputs for legacy/form support -->
                        <input type="hidden" name="ROOM_ID" id="ROOM_ID">
                        <input type="hidden" name="ROOM_PREFERENCE" id="ROOM_PREFERENCE">
                    </div>
                </div>
                <div class="col-md-6"><div class="input-blocks"><label>Booking Source</label><select class="form-control" name="BOOKING_SOURCE" id="BOOKING_SOURCE"><option value="" disabled selected>Select Booking Source</option><option>Walk-in</option><option>Website</option><option>MobileApp</option><option>OTA</option><option>Agent</option></select></div></div>
                <div class="col-md-6"><div class="input-blocks"><label>Booking Status</label><select class="form-control" name="STATUS" id="BOOKING_STATUS">
                            <option value="" disabled selected>Select Booking Status</option>
                            <option value="Pending">Pending</option>
                            <option value="Confirmed">Confirmed</option>
                            <option value="CheckedIn">CheckedIn</option>
                            <option value="CheckedOut">CheckedOut</option>
                            
                        </select></div></div>
            <div class="col-md-6"><div class="input-blocks"><label>Total PAX</label><input type="number" class="form-control" name="TOTAL_PAX" id="TOTAL_PAX"></div></div>
            <div class="col-md-6"><div class="input-blocks"><label>Extra Beds</label><select class="form-control" name="EXTRA_BEDS" id="EXTRA_BEDS"><option value="0" selected>0 Beds</option><option value="1">1 Bed</option><option value="2">2 Beds</option><option value="3">3 Beds</option></select></div></div>
            <div class="col-12"><div class="input-blocks mb-0"><label>Special Remarks / Notes</label><textarea class="form-control" name="REMARKS" id="REMARKS" rows="2" placeholder="e.g., VIP Guest, Early Check-in request..."></textarea></div></div>
            </div>

            <h5 class="mt-4">Financials</h5><hr class="mt-2">
            <div class="row">
                <div class="col-md-3"><div class="input-blocks"><label>Base Amount (Excl. Tax)</label><input type="number" step="0.01" class="form-control bg-light" name="BASE_AMOUNT" id="BASE_AMOUNT" value="0" readonly></div></div>
                <div class="col-md-3"><div class="input-blocks"><label>Extra Bed / Night</label><input type="number" step="0.01" class="form-control" name="EXTRA_BED_CHARGE" id="EXTRA_BED_CHARGE" value="0"></div></div>
                <div class="col-md-3"><div class="input-blocks"><label>Discount</label><input type="number" step="0.01" class="form-control" name="DISCOUNT_VALUE" id="DISCOUNT_VALUE" value="0"></div></div>
                <div class="col-md-3"><div class="input-blocks"><label>Advance Paid</label><input type="number" step="0.01" class="form-control" name="ADVANCE_PAID" id="ADVANCE_PAID" value="0"></div></div>
            </div>
            
            <div class="row p-3 bg-light rounded mt-3 total-display-box">
                <p class="col-md-6">Subtotal: <strong id="display_subtotal">0.00</strong></p>
                <p class="col-md-6">Discount: <strong id="display_discount">0.00</strong></p>
                <p class="col-md-6">Taxable: <strong id="display_taxable">0.00</strong></p>
                <p class="col-md-6"><span id="tax_label">Tax (0% GST)</span>: <strong id="display_tax">0.00</strong></p>
                <h5 class="col-md-6">Total Amount: <strong id="display_total">0.00</strong></h5>
                <h5 class="col-md-6">Balance: <strong id="display_balance">0.00</strong></h5>
            </div>
            <!-- Hidden fields -->
            <input type="hidden" name="STAY_NIGHTS" id="STAY_NIGHTS"><input type="hidden" name="BASE_RATE" id="BASE_RATE"><input type="hidden" name="TAXABLE_AMOUNT" id="TAXABLE_AMOUNT"><input type="hidden" name="TOTAL_TAX" id="TOTAL_TAX"><input type="hidden" name="TOTAL_AMOUNT" id="TOTAL_AMOUNT"><input type="hidden" name="BALANCE_AMOUNT" id="BALANCE_AMOUNT">

            <div class="col-12  mt-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                      <div class="d-flex gap-2">
                <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                <?php if ($hotel_permissions["advance"]["create"] || $hotel_permissions["advance"]["update"]): ?>
                <button type="button" class="btn btn-submit" id="submit_btn_booking">Save Booking</button>
                <?php endif; ?>
            </div>
                </div>
            </div>
        </form>
    </div></div></div>
</div>


<!-- Customer Search/Add Modal -->
<div class="modal fade" id="customer_search_add_modal" tabindex="-1" aria-labelledby="customerModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="customerModalLabel">Search or Add Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs" id="customerTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="search-tab" data-bs-toggle="tab" data-bs-target="#search-pane" type="button" role="tab">Search Existing</button>
                    </li>
                    <?php if ($hotel_permissions["customers"]["create"]): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="add-new-tab" data-bs-toggle="tab" data-bs-target="#add-new-pane" type="button" role="tab">Add New Customer</button>
                    </li>
                    <?php endif; ?>
                </ul>
                <div class="tab-content" id="customerTabContent">
                    <!-- Search Tab -->
                    <div class="tab-pane fade show active" id="search-pane" role="tabpanel">
                        <div class="p-3">
                            <div class="input-group mb-3">
                                <input type="text" class="form-control" id="customer_search_input" placeholder="Enter Customer Name or Mobile Number to search...">
                                <button class="btn btn-primary" id="customer_search_btn"><i class="ti ti-search"></i></button>
                            </div>
                            <div class="table-responsive">
                                <table class="table" id="customer_search_results_table">
                                    <thead><tr><th>Full Name</th><th>Mobile</th><th>Email</th><th class="text-center">Action</th></tr></thead>
                                    <tbody><tr><td colspan="4" class="text-center">No results yet. Start by searching above.</td></tr></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- Add New Tab -->
                    <?php if ($hotel_permissions["customers"]["create"]): ?>
                    <div class="tab-pane fade" id="add-new-pane" role="tabpanel">
                        <form id="modal_customer_form" class="p-3">
                            <div class="row">
                                <div class="col-md-6 mb-3"><label>Full Name <span class="text-danger">*</span></label><input type="text" class="form-control" name="FULL_NAME" id="modal_FULL_NAME"></div>
                                <div class="col-md-6 mb-3"><label>Mobile Number <span class="text-danger">*</span></label><input type="text" class="form-control" name="MOBILE_NUMBER" id="modal_MOBILE_NUMBER"></div>
                                <div class="col-md-6 mb-3"><label>Email</label><input type="email" class="form-control" name="EMAIL" id="modal_EMAIL"></div>
                                <div class="col-md-6 mb-3"><label>Gender</label><select class="form-control" name="GENDER"><option value="Male">Male</option><option value="Female">Female</option><option value="Other">Other</option></select></div>
                            </div>
                            <div class="text-end">
                                <button type="submit" class="btn btn-primary" id="modal_submit_customer_btn">Save & Select Customer</button>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Room Selection Wizard Modal -->
<div class="modal fade" id="room_wizard_modal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white p-4" style="border-top-left-radius: 20px; border-top-right-radius: 20px;">
                <div>
                    <h5 class="modal-title fw-bold text-white mb-0"><i class="ti ti-door-enter me-1"></i> Room Selection Wizard</h5>
                    <p class="mb-0 small opacity-75" id="wizard_date_range_display">Available rooms for your selected dates</p>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="row g-0">
                    <!-- Filters Sidebar -->
                    <div class="col-md-3 border-end bg-light p-4">
                        <h6 class="fw-bold mb-3">Filters</h6>
                        <div class="mb-3">
                            <label class="small text-muted mb-1">Room Category</label>
                            <select class="form-control" id="wizard_type_filter">
                                <option value="">All Categories</option>
                                <option value="AC_ROOM">AC Room</option>
                                <option value="NON_AC_ROOM">Non-AC Room</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="small text-muted mb-1">Floor</label>
                            <select class="form-control" id="wizard_floor_filter">
                                <option value="">All Floors</option>
                            </select>
                        </div>
                        
                        <div class="card bg-white border-0 shadow-sm rounded-3">
                            <div class="card-body p-3 text-center">
                                <div class="text-muted small">Selected Rooms</div>
                                <h3 class="fw-bold text-primary my-1" id="wizard_selected_count">0</h3>
                                <button class="btn btn-primary w-100 mt-2" id="confirm_rooms_btn">Confirm Selection</button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Rooms Grid -->
                    <div class="col-md-9 p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="d-flex gap-3 small">
                                <span class="d-flex align-items-center"><i class="ti ti-circle-filled text-success me-1"></i> Available</span>
                                <span class="d-flex align-items-center"><i class="ti ti-circle-filled text-danger me-1"></i> Booked</span>
                            </div>
                            <div style="width: 250px;">
                                <input type="text" class="form-control form-control-sm" id="wizard_search_input" placeholder="Search Room #...">
                            </div>
                        </div>
                        
                        <div id="room_grid_container" class="row g-3" style="max-height: 500px; overflow-y: auto; padding-right: 5px;">
                            <!-- Room Cards will be injected here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>



<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="advance_details" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="sidebar_title">Advance Reservation Details</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>

                <div class="row">
                    <div class="col-12">
                        <!-- Status & Quick Stats -->
                        <div class="card border-0 bg-soft-primary mb-4">
                            <div class="card-body p-3">
                                <div class="row align-items-center">
                                    <div class="col-auto">
                                        <div class="avatar avatar-lg bg-primary rounded text-white">
                                            <i class="ti ti-calendar-check fs-24"></i>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <h4 class="fw-bold mb-0" id="booking_code_title">RES-0000</h4>
                                        <p class="mb-0 text-muted">Status: <span class="badge bg-primary" id="status_badge">Pending</span> • <span id="booking_source_badge" class="text-dark small fw-bold">Walk-in</span></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            <!-- Guest Info -->
                            <div class="col-md-6">
                                <div class="card h-100 border shadow-none">
                                    <div class="card-body">
                                        <h5 class="fw-bold mb-3 border-bottom pb-2 text-primary"><i class="ti ti-user-circle me-1"></i> Guest Details</h5>
                                        <div class="mb-3">
                                            <label class="text-muted small d-block">Full Name</label>
                                            <span class="fw-bold fs-16" id="custommer_name_display">-</span>
                                        </div>
                                        <div class="mb-3">
                                            <label class="text-muted small d-block">Contact Info</label>
                                            <span class="fw-bold" id="customer_phone_display">-</span>
                                        </div>
                                        <div class="mb-0">
                                            <label class="text-muted small d-block">Booking Source</label>
                                            <span class="badge bg-soft-info text-info" id="source_display">Direct</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Stay Detail -->
                            <div class="col-md-6">
                                <div class="card h-100 border shadow-none">
                                    <div class="card-body">
                                        <h5 class="fw-bold mb-3 border-bottom pb-2 text-primary"><i class="ti ti-clock-hour-4 me-1"></i> Stay Schedule</h5>
                                        <div class="row mb-3">
                                            <div class="col-6">
                                                <label class="text-muted small d-block">Check-In</label>
                                                <span class="fw-bold text-success" id="checkin_date_display">-</span>
                                            </div>
                                            <div class="col-6">
                                                <label class="text-muted small d-block">Check-Out</label>
                                                <span class="fw-bold text-danger" id="checkout_date_display">-</span>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="text-muted small d-block">Room Preference</label>
                                            <span class="badge bg-soft-dark text-dark" id="booking_type_display">Standard</span>
                                        </div>
                                        <div class="row">
                                            <div class="col-6">
                                                <label class="text-muted small d-block">Adults (PAX)</label>
                                                <span class="fw-bold" id="total_pax_display">0</span>
                                            </div>
                                            <div class="col-6">
                                                <label class="text-muted small d-block">Extra Beds</label>
                                                <span class="fw-bold" id="extra_bed_display">0</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Financial Box -->
                            <div class="col-12">
                                <div class="card bg-light border-0">
                                    <div class="card-body">
                                        <h5 class="fw-bold mb-3 text-primary"><i class="ti ti-receipt me-1"></i> Financial Summary</h5>
                                        <div class="row g-3">
                                            <div class="col-md-3">
                                                <label class="text-muted small d-block">Sub Total</label>
                                                <span class="fw-bold fs-15" id="base_amount_display">₹0.00</span>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="text-muted small d-block">Discount</label>
                                                <span class="fw-bold text-danger" id="discount_value_display">-₹0.00</span>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="text-muted small d-block">Tax</label>
                                                <span class="fw-bold" id="total_tax_display">₹0.00</span>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="text-muted small d-block">Advance Paid</label>
                                                <span class="fw-bold text-success" id="advance_paid_display">₹0.00</span>
                                            </div>
                                            <div class="col-md-3 text-end">
                                                <label class="text-muted small d-block">Total Receivable</label>
                                                <h4 class="fw-bold text-primary mb-0" id="total_amount_display">₹0.00</h4>
                                            </div>
                                        </div>
                                        <div class="mt-3 p-2 bg-white rounded border border-warning-subtle text-center">
                                            <span class="text-muted">Balance Due: </span>
                                            <strong class="text-danger fs-18" id="balance_amount_display">₹0.00</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Special Remarks Section -->
                            <div class="col-12" id="booking_rooms_section">
                                <div class="card border shadow-none">
                                    <div class="card-body">
                                        <h5 class="fw-bold mb-3 border-bottom pb-2 text-primary"><i class="ti ti-door me-1"></i> Allocated Rooms</h5>
                                        <div id="booking_rooms_list" class="row g-3"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 d-none" id="cancel_audit_section">
                                <div class="card border-danger bg-soft-danger border-dashed">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <h6 class="fw-bold text-dark mb-0"><i class="ti ti-ban me-1 text-danger"></i> Cancellation Audit</h6>
                                            <span class="badge bg-danger">Cancelled</span>
                                        </div>
                                        <div class="row g-3 small">
                                            <div class="col-md-3">
                                                <label class="text-muted d-block">Cancelled At</label>
                                                <span class="fw-bold" id="cancelled_at_display">-</span>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="text-muted d-block">Cancelled By</label>
                                                <span class="fw-bold" id="cancelled_by_display">-</span>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="text-muted d-block">Previous Status</label>
                                                <span class="fw-bold" id="cancel_old_status_display">-</span>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="text-muted d-block">Released Rooms</label>
                                                <span class="fw-bold" id="cancel_released_rooms_display">0</span>
                                            </div>
                                            <div class="col-12">
                                                <label class="text-muted d-block">Reason</label>
                                                <p class="mb-0 text-dark" id="cancel_reason_display">-</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 d-none" id="remarks_section">
                                <div class="card border-warning bg-soft-warning border-dashed">
                                    <div class="card-body p-3">
                                        <h6 class="fw-bold text-dark mb-1"><i class="ti ti-alert-circle me-1 text-warning"></i> Special Remarks</h6>
                                        <p class="mb-0 text-dark small" id="remarks_display"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="mt-4 d-flex gap-2">
                            <?php if ($hotel_permissions["checkinCheckout"]["update"]): ?>
                            <button class="btn btn-primary flex-fill" id="checkin_now_btn"><i class="ti ti-login me-2"></i>Direct Check-In / Allot</button>
                            <?php endif; ?>
                            <?php if ($hotel_permissions["invoice"]["read"]): ?>
                            <button class="btn btn-outline-dark" id="print_receipt_btn"><i class="ti ti-printer me-2"></i>Print Receipt</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="cancel_reserv_sidebar" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="sidebar_title">Cancel Reservation</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <form id="cancel_reserv__form">
                    <input type="hidden" name="ID" id="CANCEL_ID" value="0" />
                    <input type="hidden" name="CUSTOMER_ID" id="CUSTOMER_ID_cancel"/>
                    <input type="hidden" name="BOOKING_ID" id="BOOKING_ID_cancel"/>
                      <input type="hidden" name="UPDATED_AT" id="UPDATED_AT_cancel" value="<?= date('H:i:s') ?>">
                    <div class="row">
                        <!-- Booking & Customer -->
                        <div class="col-md-6"><div class="input-blocks"><label>Booking ID <span class="text-danger">*</span></label><input class="form-control" type="text" id="cancel_booking_id"readonly/></div></div>
      
                        <!-- Dates -->
                        <div class="col-md-6"><div class="input-blocks"><label>Check-in Date <span class="text-danger">*</span></label><input type="date" class="form-control" id="CHECK_IN_DATE_cancel"readonly></div></div>
                        <div class="col-md-6"><div class="input-blocks"><label>Check-out Date <span class="text-danger">*</span></label><input type="date" class="form-control" id="CHECK_OUT_DATE_cancel"readonly></div></div>
                   
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6"><div class="input-blocks"><label>Booking Status</label><select class="form-control" name="STATUS" id="cancel_STATUS"><option>Reserved</option><option>Occupied</option><option>CheckedOut</option><option>Cancelled</option></select></div></div>
                        <div class="col-md-6"><div class="input-blocks"><label>Cancel Reason</label><textarea class="form-control" id="CANCEL_REASON" name="CANCEL_REASON" rows="2"></textarea></div></div>
                    </div>

                    <div class="col-12 text-end mt-4">
                        <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                        <?php if ($hotel_permissions["advance"]["delete"] || $hotel_permissions["cancelNoShow"]["delete"]): ?>
                        <button type="button" class="btn btn-submit" id="cancel_reserv_submit_btn">Delete Reservation</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>
<!-- CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<!-- JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const HOTEL_PERMISSIONS = <?= json_encode($hotel_permissions) ?>;
    const hotelCan = (area, action) => !!(HOTEL_PERMISSIONS[area] && HOTEL_PERMISSIONS[area][action]);
    const hotelPermissionDenied = () => toastr.warning("You do not have permission for this action.");

    // Dynamic GST slab: ≤₹1000 = 0%, ₹1001-₹7500 = 5%, >₹7500 = 18%
    function getGSTRate(perNightRate) {
        if (perNightRate <= 1000) return 0.00;
        if (perNightRate <= 7500) return 0.05;
        return 0.18;
    }
let bookingData = [];
let bookingReportTable = null;
let bookingReportSummary = {};
let bookingDateFilterActive = false;

const getBookingDisplayStatus = (row) => {
    const status = (row && row.STATUS ? String(row.STATUS).trim() : '');
    if (status) return status;
    if (row && (parseInt(row.IS_ACTIVE || 0) === -1 || row.CANCEL_REASON)) return 'Cancelled';
    return 'Pending';
};

const getBookingStatusColor = (status) => {
    const colors = {
        Pending: 'primary',
        Confirmed: 'success',
        Reserved: 'info',
        Booked: 'info',
        CheckedIn: 'success',
        Occupied: 'success',
        CheckedOut: 'secondary',
        Cancelled: 'danger',
        NoShow: 'danger'
    };
    return colors[status] || 'dark';
};

const getRoomTypeLabel = (room) => {
    const type = room && (room.ROOM_PREFERENCE || room.TYPE || room.ROOM_TYPE || room.CATEGORY) ? (room.ROOM_PREFERENCE || room.TYPE || room.ROOM_TYPE || room.CATEGORY) : 'Room';
    return String(type).replace(/_/g, ' ');
};

const formatMoney = (amount) => {
    return '₹' + (parseFloat(amount) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

const cleanCancelReason = (reason) => {
    reason = String(reason || '');
    return reason.split('\n[AUDIT]')[0].trim();
};

const getCancelReasonPreview = (row) => {
    const reason = cleanCancelReason(row.CANCEL_REASON_TEXT || row.CANCEL_REASON || '');
    if (!reason) return '';
    return reason.length > 45 ? reason.substring(0, 45) + '...' : reason;
};

const getReportAmounts = (row) => {
    const total = parseFloat(row.REPORT_TOTAL_AMOUNT || row.TOTAL_AMOUNT || 0) || 0;
    const posted = parseFloat(row.REPORT_POSTED_REVENUE || 0) || 0;
    const invoiced = parseFloat(row.REPORT_INVOICED_AMOUNT || 0) || 0;
    const received = parseFloat(row.REPORT_RECEIVED_AMOUNT || 0) || 0;
    const refund = parseFloat(row.REPORT_REFUND_AMOUNT || 0) || 0;
    const paid = parseFloat(row.REPORT_PAID_AMOUNT || row.ADVANCE_PAID || 0) || 0;
    const balance = parseFloat(row.REPORT_BALANCE_AMOUNT || row.BALANCE_AMOUNT || 0) || 0;
    const percent = total > 0 ? Math.round((paid / total) * 100) : 0;
    const paymentStatus = row.REPORT_PAYMENT_STATUS || row.PAYMENT_STATUS || (percent >= 100 ? 'Settled' : (percent === 0 ? 'Unpaid' : 'Partial'));
    return { total, posted, invoiced, received, refund, paid, balance, percent, paymentStatus };
};

const escapeHtml = (value) => {
    return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
};

const renderCancelAudit = (booking, displayStatus) => {
    const hasCancelAudit = displayStatus === 'Cancelled' || parseInt(booking.IS_ACTIVE || 0) === -1 || booking.CANCEL_REASON;
    if (!hasCancelAudit) {
        $('#cancel_audit_section').addClass('d-none');
        return;
    }

    $('#cancelled_at_display').text(booking.CANCELLED_AT_DISPLAY || '-');
    $('#cancelled_by_display').text(booking.CANCELLED_BY_DISPLAY || booking.CANCELLED_BY || '-');
    $('#cancel_old_status_display').text(booking.CANCEL_OLD_STATUS_DISPLAY || '-');
    $('#cancel_released_rooms_display').text(booking.CANCEL_RELEASED_ROOMS_DISPLAY || '0');
    $('#cancel_reason_display').text(booking.CANCEL_REASON_TEXT || cleanCancelReason(booking.CANCEL_REASON) || '-');
    $('#cancel_audit_section').removeClass('d-none');
};

const renderBookingRoomsList = (rooms) => {
    rooms = Array.isArray(rooms) ? rooms : [];
    if (rooms.length === 0) {
        $('#booking_rooms_list').html('<div class="col-12 text-muted small">No rooms allocated yet.</div>');
        return;
    }
    const html = rooms.map(room => {
        const roomNumber = room.ROOM_NUMBER || room.MASTER_ROOM_NUMBER || room.ROOM_ID || '-';
        const roomType = room.ROOM_TYPE || room.MASTER_ROOM_TYPE || room.MASTER_ROOM_CATEGORY || 'Room';
        const status = room.STATUS || '-';
        const amount = parseFloat(room.TOTAL_AMOUNT || 0);
        const statusColor = getBookingStatusColor(status === 'Occupied' ? 'CheckedIn' : status);
        return `
            <div class="col-md-6">
                <div class="border rounded p-3 h-100 bg-white">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h6 class="fw-bold mb-0">Room #${roomNumber}</h6>
                            <div class="small text-muted">${String(roomType).replace(/_/g, ' ')}</div>
                        </div>
                        <span class="badge bg-${statusColor}">${status}</span>
                    </div>
                    <div class="row small g-2">
                        <div class="col-6">
                            <span class="text-muted d-block">Check-In</span>
                            <strong>${room.CHECK_IN_DATE || '-'}</strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Check-Out</span>
                            <strong>${room.CHECK_OUT_DATE || '-'}</strong>
                        </div>
                        <div class="col-4">
                            <span class="text-muted d-block">Nights</span>
                            <strong>${room.STAY_NIGHTS || '0'}</strong>
                        </div>
                        <div class="col-4">
                            <span class="text-muted d-block">PAX</span>
                            <strong>${room.PAX || '0'}</strong>
                        </div>
                        <div class="col-4 text-end">
                            <span class="text-muted d-block">Amount</span>
                            <strong>${formatMoney(amount)}</strong>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }).join('');
    $('#booking_rooms_list').html(html);
};

const dateToIso = (date) => {
    const pad = (value) => value < 10 ? '0' + value : String(value);
    return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
};

const parseBookingDateRange = () => {
    if (!bookingDateFilterActive) {
        return { from: '', to: '' };
    }
    const value = ($('#DURATION_DATE').val() || '').trim();
    const result = { from: '', to: '' };
    if (!value) return result;
    const parts = value.split(' - ');
    const pad2 = (value) => {
        value = String(value || '');
        return value.length === 1 ? '0' + value : value;
    };
    const toIso = (dateText) => {
        const bits = String(dateText || '').trim().split(/[\/-]/);
        if (bits.length !== 3) return '';
        if (bits[0].length === 4) {
            if (parseInt(bits[1], 10) > 12 && parseInt(bits[2], 10) <= 12) {
                return bits[0] + '-' + pad2(bits[2]) + '-' + pad2(bits[1]);
            }
            return bits[0] + '-' + pad2(bits[1]) + '-' + pad2(bits[2]);
        }
        return bits[2] + '-' + pad2(bits[1]) + '-' + pad2(bits[0]);
    };
    result.from = toIso(parts[0]);
    result.to = toIso(parts[1] || parts[0]);
    return result;
};


    const validateForm = (formSelector, requiredFields) => {
        let isValid = true;
        let firstInvalidField = null;

        $(`${formSelector} .is-invalid`).removeClass('is-invalid');

        for (const fieldId of requiredFields) {
            const field = $(`${formSelector} #${fieldId}`);
            if (!field.val() || field.val().trim() === "") {
                isValid = false;
                field.addClass('is-invalid');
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


    $(document).ready(() => {
        load_bookings();
        handleBookingFormSubmission();
        handleCustomerModal();
        submit_delete_reservation();
        setupFormKeyEvents("#booking_form");
        $('#HISTORICAL_ENTRY').on('change', function() {
            $('#BOOKING_STATUS').val(this.checked ? 'CheckedOut' : 'Pending');
            $('#BOOKING_STATUS').prop('disabled', this.checked);
            const checkIn = $('#CHECK_IN_DATE').val();
            const checkOut = $('#CHECK_OUT_DATE').val();
            if (checkIn && checkOut) loadAvailableRoomsForForm(checkIn, checkOut);
        });
        $("#booking_form").on("change input", "#BASE_AMOUNT, #EXTRA_BEDS, #EXTRA_BED_CHARGE, #DISCOUNT_VALUE, #ADVANCE_PAID, #CHECK_IN_DATE, #CHECK_OUT_DATE", calculateTotals);
        
        // Date changes trigger live room availability check and update dropdown
        $("#booking_form").on("change", "#CHECK_IN_DATE, #CHECK_OUT_DATE", function() {
            const checkIn = $('#CHECK_IN_DATE').val();
            const checkOut = $('#CHECK_OUT_DATE').val();
            if (checkIn && checkOut) {
                loadAvailableRoomsForForm(checkIn, checkOut);
            } else {
                $('#availability_info').html('');
                $('#form_room_select').html('<option value="">-- Choose Check-in & Check-out Dates First --</option>');
            }
        });

        // Quick room selection dropdown
        $("#booking_form").on("change", "#form_room_select", function() {
            const roomId = $(this).val();
            if (!roomId) return;
            const room = allRooms.find(r => String(r.ID) === String(roomId));
            if (!room) return;

            const isAvail = isRoomSelectable(room);
            if (!isAvail) {
                toastr.warning(`Room #${room.ROOM_NUMBER} is already booked for these dates.`);
                $(this).val('');
                return;
            }

            const alreadySelected = selectedWizardRooms.some(r => String(r.ID) === String(roomId));
            if (!alreadySelected) {
                selectedWizardRooms.push(room);
                applyWizardSelection();
            }
        });

        // Open New Booking Button
        $('#open_new_booking_btn').on('click', function() {
            $('#booking_form')[0].reset();
            $('#historical_entry_option').show();
            $('#HISTORICAL_ENTRY').prop('checked', false).prop('disabled', false);
            $('#BOOKING_STATUS').prop('disabled', false);
            $('#ID').val('0');
            $('#sidebar_title').text('New Booking');
            $('#CUSTOMER_ID').val('');
            $('#CUSTOMER_NAME').val('');
            $('#selected_customer_name').val('');
            $('#booking_mobile_number, #booking_customer_email, #booking_customer_id_number').val('');
            $('#booking_customer_gender').val('Male');
            $('#booking_customer_id_type').val('Aadhaar');
            $('#booking_customer_badge').attr('class', 'badge bg-soft-secondary text-muted').text('New Guest');
            $('#ROOM_ID').val('');
            $('#ROOM_PREFERENCE').val('');
            $('#BASE_AMOUNT').val('0');
            $('#EXTRA_BED_CHARGE').val('0');
            $('#DISCOUNT_VALUE').val('0');
            $('#ADVANCE_PAID').val('0');
            $('#REMARKS').val('');
            selectedWizardRooms = [];
            allRooms = [];
            $('#room_list_items').html('');
            $('#no_rooms_msg').removeClass('d-none');
            $('#availability_info').html('');
            $('#form_room_select').html('<option value="">-- Choose Check-in & Check-out Dates First --</option>').prop('disabled', false);
            calculateTotals();

            // Set default dates: check-in = today, check-out = tomorrow
            const today = new Date();
            const tomorrow = new Date();
            tomorrow.setDate(today.getDate() + 1);
            const todayStr = dateToIso(today);
            const tomorrowStr = dateToIso(tomorrow);
            $('#CHECK_IN_DATE').val(todayStr);
            $('#CHECK_OUT_DATE').val(tomorrowStr);

            // Fetch available rooms for default dates
            loadAvailableRoomsForForm(todayStr, tomorrowStr);

            new bootstrap.Offcanvas('#booking_details_sidebar').show();
        });

        initRoomWizard();
        initTimelineLogic();
    });
    
    


const load_bookings = () => {
    $('.datatable1').parent().addClass('table-responsive');

    if ($('.datatable1').length > 0) {
        let currentFilter = 'all';

        let table = $('.datatable1').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "/api/bookings",
                type: "POST",
                data: d => {
                    const range = parseBookingDateRange();
                    d.FILTER_TYPE = currentFilter;
                    d.status = $('#booking_status_filter').val() || '';
                    d.from_date = range.from;
                    d.to_date = range.to;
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
                    bookingData = json.data || [];
                    bookingReportSummary = json.SUMMARY || {};
                    updateReportSummary();
                    return bookingData;
                }
            },
            language: {
                search: "",
                searchPlaceholder: "Search bookings...",
                emptyTable: `
                    <div class="text-center p-5">
                        <div class="mb-3">
                            <i class="ti ti-calendar-off text-muted fs-60"></i>
                        </div>
                        <h4 class="fw-bold">No Bookings Found</h4>
                        <p class="text-muted">We couldn't find any reservations matching your current search or filters.</p>
                        <button class="btn btn-primary btn-sm rounded-pill mt-2" onclick="$('.datatable1').DataTable().search('').draw();">
                            <i class="ti ti-rotate me-1"></i>Clear Search
                        </button>
                    </div>
                `,
                processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>'
            },

            columns: [
                {
                    data: null,
                    render: (data, type, row, meta) => meta.row + 1
                },
                {
                    data: "BOOKING_CODE",
                    defaultContent: ""
                },
                {
                    data: null,
                    render: row => `
                        <div class="d-flex align-items-center">
                            <div>
                                <h6 class="mb-0 fw-bold">${row.CUSTOMER_NAME ?? ''}</h6>
                                <small class="text-muted">${row.CUSTOMER_PHONE ?? ''}</small>
                            </div>
                            ${row.REMARKS ? `
                                <div class="ms-auto" data-bs-toggle="tooltip" title="${row.REMARKS}">
                                    <i class="ti ti-alert-circle text-warning fs-18"></i>
                                </div>
                            ` : ''}
                        </div>
                    `
                },
                {
                    data: null,
                    render: row => `
                        ${row.CHECK_IN_DATE ?? ''}<br>
                        ${row.CHECK_OUT_DATE ?? ''}
                        ${row.ROOM_NUMBERS ? `<small class="d-block text-muted">Room: ${row.ROOM_NUMBERS}</small>` : ''}
                    `
                },
                {
                    data: null,
                    render: row => {
                        const amounts = getReportAmounts(row);
                        return `
                            <strong>${formatMoney(amounts.total)}</strong>
                            <small class="text-muted d-block" style="font-size: 11px;">Posted ${formatMoney(amounts.posted)} | Invoiced ${formatMoney(amounts.invoiced)}</small>
                        `;
                    }
                },
                {
                    data: null,
                    render: row => {
                        const amounts = getReportAmounts(row);
                        
                        let colorClass = 'bg-danger';
                        if (amounts.percent >= 100) colorClass = 'bg-success';
                        else if (amounts.percent > 0) colorClass = 'bg-warning';

                        return `
                            <div class="d-flex align-items-center" style="min-width: 100px;">
                                <div class="flex-grow-1 me-2">
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar ${colorClass}" role="progressbar" style="width: ${amounts.percent}%"></div>
                                    </div>
                                </div>
                                <span class="badge ${colorClass} badge-xs" style="font-size: 10px; padding: 2px 4px;">${amounts.percent}%</span>
                            </div>
                            <small class="text-muted" style="font-size: 11px;">${amounts.paymentStatus} | Paid ${formatMoney(amounts.paid)} | Due ${formatMoney(amounts.balance)}</small>
                        `;
                    }
                },
                {
                    data: "STATUS",
                    render: (d, type, row) => {
                        const status = getBookingDisplayStatus(row);
                        const cancelReason = status === 'Cancelled' ? getCancelReasonPreview(row) : '';
                        return `
                            <span class="badge badge-sm bg-${getBookingStatusColor(status)}">${status}</span>
                            ${cancelReason ? `<small class="d-block text-danger mt-1" data-bs-toggle="tooltip" title="${cleanCancelReason(row.CANCEL_REASON_TEXT || row.CANCEL_REASON || '')}"><i class="ti ti-info-circle me-1"></i>${cancelReason}</small>` : ''}
                        `;
                    }
                },
                {
                    data: null,
                    className: "text-center",
                    render: row => {
                        const status = getBookingDisplayStatus(row);
                        const isOpenBooking = ['Pending', 'Confirmed', 'Reserved', 'Booked'].indexOf(status) !== -1;
                        const isCancelled = status === 'Cancelled';
                        if (isCancelled) {
                            const cancelMenu = [];
                            cancelMenu.push(`<li>
                                <a class="dropdown-item" onclick="viewBtnClick(${row.ID})">
                                    <i class="ti ti-eye me-2"></i>View Cancel Details
                                </a>
                            </li>`);
                            if (hotelCan('invoice', 'read')) {
                                cancelMenu.push(`<li>
                                    <a class="dropdown-item" onclick="window.open('/hmbooking/invoice/${row.ID}/preview', '_blank')">
                                        <i class="ti ti-printer me-2"></i>Print Booking Record
                                    </a>
                                </li>`);
                            }
                            return `
                                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown">
                                    <i class="fa fa-ellipsis-v"></i>
                                </a>
                                <ul class="dropdown-menu">
                                    ${cancelMenu.join('')}
                                </ul>
                            `;
                        }
                        const menuItems = [];
                        menuItems.push(`<li>
                            <a class="dropdown-item" onclick="viewBtnClick(${row.ID})">
                                <i class="ti ti-eye me-2"></i>View Details
                            </a>
                        </li>`);
                        if (isOpenBooking && hotelCan('advance', 'update')) {
                            menuItems.push(`<li>
                                <a class="dropdown-item" onclick="editBtnClick(${row.ID})">
                                    <i class="ti ti-edit me-2"></i>Edit Booking
                                </a>
                            </li>`);
                        }
                        if (isOpenBooking && hotelCan('checkinCheckout', 'update')) {
                            menuItems.push(`<li>
                                <a class="dropdown-item text-success fw-bold" onclick="allotRoomRedirect(${row.ID})">
                                    <i class="ti ti-calendar-check me-2"></i>Check-In / Allot
                                </a>
                            </li>`);
                        }
                        if (hotelCan('invoice', 'read')) {
                            menuItems.push(`<li>
                                <a class="dropdown-item" onclick="window.open('/hmbooking/invoice/${row.ID}/preview', '_blank')">
                                    <i class="ti ti-printer me-2"></i>Print Preview Bill
                                </a>
                            </li>`);
                        }
                        if (!isCancelled && (hotelCan('advance', 'delete') || hotelCan('cancelNoShow', 'delete'))) {
                            menuItems.push(`<div class="dropdown-divider"></div>
                            <li>
                                <a class="dropdown-item text-danger" onclick="cancelReservation(${row.ID})">
                                    <i class="ti ti-trash me-2"></i>Cancel / Delete
                                </a>
                            </li>`);
                        }
                        return `
                        <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown">
                            <i class="fa fa-ellipsis-v"></i>
                        </a>
                        <ul class="dropdown-menu">
                            ${menuItems.join('')}
                        </ul>
                    `;
                    }
                }
            ],

            pageLength: 25,
            ordering: true,
            searching: true,
            language: {
                search: '',
                searchPlaceholder: "Search Booking...",
                info: "_START_ - _END_ of _TOTAL_ bookings",
                paginate: {
                    next: '<i class="fa fa-angle-right"></i>',
                    previous: '<i class="fa fa-angle-left"></i>'
                }
            },

            initComplete: () => {
                $('.dataTables_filter').appendTo('#tableSearch');
                $('.dataTables_filter').appendTo('.search-input');
            },
            rowCallback: function(row, data) {
                if (getBookingDisplayStatus(data) === 'Cancelled') {
                    $(row).addClass('booking-row-cancelled');
                } else {
                    $(row).removeClass('booking-row-cancelled');
                }
            },
            drawCallback: function() {
                updateReportSummary();
                $('[data-bs-toggle="tooltip"]').tooltip();
            }
        });

        bookingReportTable = table;

        const reportParams = new URLSearchParams(window.location.search || '');
        const reportSearch = reportParams.get('search') || '';
        const reportStatus = reportParams.get('status') || '';
        const reportFromDate = reportParams.get('from_date') || '';
        const reportToDate = reportParams.get('to_date') || reportFromDate;
        if (reportStatus) {
            $('#booking_status_filter').val(reportStatus);
        }
        if (reportFromDate) {
            bookingDateFilterActive = true;
            $('#DURATION_DATE').val(reportFromDate + ' - ' + reportToDate);
        }
        if (reportSearch) {
            $('#search').val(reportSearch);
            table.search(reportSearch).draw();
        } else if (reportStatus || reportFromDate) {
            table.draw();
        }

        $('#tableSearch input').on('keyup', function () {
            table.search(this.value).draw();
        });

        $('#search').on('keyup change', function () {
            table.search(this.value).draw();
        });

        // Filter Chip Listeners
        $('.filter-chip').on('click', function() {
            $('.filter-chip').removeClass('active');
            $(this).addClass('active');
            currentFilter = $(this).data('filter');
            table.draw();
        });

        $('#booking_status_filter').on('change', function() {
            table.draw();
        });

        $('#DURATION_DATE').on('apply.daterangepicker', function() {
            bookingDateFilterActive = true;
            table.draw();
        });

        $('#DURATION_DATE').on('cancel.daterangepicker', function() {
            bookingDateFilterActive = false;
            $(this).val('');
            table.draw();
        });

        $('#generate-excel').on('click', exportCurrentBookingsCsv);
        $('#generate-pdf').on('click', printCurrentBookingsReport);
    }
};

const updateReportSummary = () => {
    const summary = bookingReportSummary || {};
    $('#kpi_arrivals').text(summary.arrivals || 0);
    $('#kpi_pending').text(summary.pending || 0);
    $('#kpi_advance').text(formatMoney(summary.net_collection || summary.advance || 0));
    $('#kpi_revenue').text(formatMoney(summary.expected_revenue || summary.revenue || 0));

    $('#count_all').text(summary.all || 0);
    $('#count_arrivals').text(summary.arrivals || 0);
    $('#count_overdue').text(summary.overdue || 0);
    $('#count_settled').text(summary.settled || 0);
    $('#count_unpaid').text(summary.unpaid || 0);
};

const calculateKPIs = () => {
    let arrivalsCount = 0;
    let pendingCount = 0;
    let overdueCount = 0;
    let settledCount = 0;
    let unpaidCount = 0;
    let totalAdvance = 0;
    let totalRevenue = 0;

    const todayDate = new Date();
    const todayStr = dateToIso(todayDate);

    bookingData.forEach(row => {
        const total = parseFloat(row.TOTAL_AMOUNT) || 0;
        const paid = parseFloat(row.ADVANCE_PAID) || 0;
        const percent = total > 0 ? (paid / total) * 100 : 0;
        const checkIn = row.CHECK_IN_DATE ? row.CHECK_IN_DATE.split(' ')[0] : '';

        // Counts for Chips & KPIs
        if (checkIn === todayStr) arrivalsCount++;
        if (row.STATUS === "Pending") pendingCount++;
        
        // Overdue (Pending and date passed)
        if (row.STATUS === "Pending" && checkIn && checkIn < todayStr) overdueCount++;

        if (percent >= 100) settledCount++;
        if (percent === 0) unpaidCount++;

        // Financials (KPIs)
        totalAdvance += paid;
        totalRevenue += total;
    });

    // Update KPI Cards
    $('#kpi_arrivals').text(arrivalsCount);
    $('#kpi_pending').text(pendingCount);
    $('#kpi_advance').text('₹' + totalAdvance.toLocaleString('en-IN', { minimumFractionDigits: 2 }));
    $('#kpi_revenue').text('₹' + totalRevenue.toLocaleString('en-IN', { minimumFractionDigits: 2 }));

    // Update Chip Counts
    $('#count_all').text(bookingData.length);
    $('#count_arrivals').text(arrivalsCount);
    $('#count_overdue').text(overdueCount);
    $('#count_settled').text(settledCount);
    $('#count_unpaid').text(unpaidCount);
};

const exportCurrentBookingsCsv = () => {
    if (!hotelCan('reports', 'read')) return hotelPermissionDenied();
    const rows = bookingData || [];
    if (!rows.length) {
        toastr.warning("No booking rows available to export.");
        return;
    }
    const escapeCsv = (value) => {
        value = String(value === null || value === undefined ? '' : value);
        return '"' + value.replace(/"/g, '""') + '"';
    };
    let csv = [
        ['Booking Code', 'Customer', 'Check In', 'Check Out', 'Rooms', 'Expected Booking Value', 'Posted Folio Revenue', 'Invoiced Revenue', 'Net Collection', 'Due Amount', 'Payment Status', 'Booking Status', 'Cancel Reason']
    ];
    rows.forEach(row => {
        const amounts = getReportAmounts(row);
        const status = getBookingDisplayStatus(row);
        csv.push([
            row.BOOKING_CODE || '',
            row.CUSTOMER_NAME || '',
            row.CHECK_IN_DATE || '',
            row.CHECK_OUT_DATE || '',
            row.ROOM_NUMBERS || '',
            amounts.total.toFixed(2),
            amounts.posted.toFixed(2),
            amounts.invoiced.toFixed(2),
            amounts.paid.toFixed(2),
            amounts.balance.toFixed(2),
            amounts.paymentStatus,
            status,
            status === 'Cancelled' ? cleanCancelReason(row.CANCEL_REASON_TEXT || row.CANCEL_REASON || '') : ''
        ]);
    });
    const blob = new Blob([csv.map(line => line.map(escapeCsv).join(',')).join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'advance_bookings_report.csv';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};

const printCurrentBookingsReport = () => {
    if (!hotelCan('reports', 'read')) return hotelPermissionDenied();
    const rows = bookingData || [];
    if (!rows.length) {
        toastr.warning("No booking rows available to print.");
        return;
    }
    const summary = bookingReportSummary || {};
    const tableRows = rows.map(row => {
        const amounts = getReportAmounts(row);
        const status = getBookingDisplayStatus(row);
        const cancelReason = status === 'Cancelled' ? cleanCancelReason(row.CANCEL_REASON_TEXT || row.CANCEL_REASON || '') : '';
        return `
            <tr class="${status === 'Cancelled' ? 'cancelled-row' : ''}">
                <td>${escapeHtml(row.BOOKING_CODE || '')}</td>
                <td>${escapeHtml(row.CUSTOMER_NAME || '')}</td>
                <td>${escapeHtml(row.CHECK_IN_DATE || '')}<br>${escapeHtml(row.CHECK_OUT_DATE || '')}</td>
                <td>${escapeHtml(row.ROOM_NUMBERS || '')}</td>
                <td style="text-align:right">${formatMoney(amounts.total)}</td>
                <td style="text-align:right">${formatMoney(amounts.paid)}</td>
                <td style="text-align:right">${formatMoney(amounts.balance)}</td>
                <td>${escapeHtml(amounts.paymentStatus)}</td>
                <td>${escapeHtml(status)}${cancelReason ? `<br><small>Reason: ${escapeHtml(cancelReason)}</small>` : ''}</td>
            </tr>
        `;
    }).join('');
    const win = window.open('', '_blank');
    win.document.write(`
        <html>
        <head>
            <title>Advance Bookings Report</title>
            <style>
                body { font-family: Arial, sans-serif; color: #111827; padding: 24px; }
                h2 { margin: 0 0 4px; }
                .muted { color: #6b7280; font-size: 12px; margin-bottom: 16px; }
                .summary { display: flex; gap: 12px; margin-bottom: 18px; flex-wrap: wrap; }
                .box { border: 1px solid #e5e7eb; padding: 10px 12px; min-width: 120px; }
                .box strong { display: block; font-size: 18px; }
                table { width: 100%; border-collapse: collapse; font-size: 12px; }
                th, td { border: 1px solid #e5e7eb; padding: 8px; vertical-align: top; }
                th { background: #f3f4f6; text-align: left; }
                .cancelled-row { background: #fff1f2; color: #7f1d1d; }
                small { color: #9f1239; }
            </style>
        </head>
        <body>
            <h2>Advance Bookings Report</h2>
            <div class="muted">Current filtered rows</div>
            <div class="summary">
                <div class="box"><span>Bookings</span><strong>${summary.all || rows.length}</strong></div>
                <div class="box"><span>Arrivals</span><strong>${summary.arrivals || 0}</strong></div>
                <div class="box"><span>Expected Value</span><strong>${formatMoney(summary.expected_revenue || summary.revenue || 0)}</strong></div>
                <div class="box"><span>Posted Folio</span><strong>${formatMoney(summary.posted_revenue || 0)}</strong></div>
                <div class="box"><span>Invoiced</span><strong>${formatMoney(summary.invoiced_revenue || 0)}</strong></div>
                <div class="box"><span>Net Collection</span><strong>${formatMoney(summary.net_collection || summary.advance || 0)}</strong></div>
            </div>
            <table>
                <thead><tr><th>Booking</th><th>Customer</th><th>Dates</th><th>Rooms</th><th>Expected</th><th>Paid</th><th>Due</th><th>Payment</th><th>Status</th></tr></thead>
                <tbody>${tableRows}</tbody>
            </table>
        </body>
        </html>
    `);
    win.document.close();
    win.focus();
    win.print();
};

// --- ROOM WIZARD & SELECTION LOGIC ---
let allRooms = [];
let selectedWizardRooms = [];
let roomAvailabilityRequestSequence = 0;

const isHistoricalRoomEntry = () => $('#HISTORICAL_ENTRY').is(':checked');
const isRoomSelectable = (room) => isHistoricalRoomEntry() || parseInt(room.IS_AVAILABLE || 0) === 1 || parseInt(room.CURRENT_BOOKING_ID || 0) === 0;

const loadAvailableRoomsForForm = (checkIn, checkOut, preselectedRoomIds = []) => {
    if (!checkIn) checkIn = $('#CHECK_IN_DATE').val();
    if (!checkOut) checkOut = $('#CHECK_OUT_DATE').val();

    if (!checkIn || !checkOut) {
        $('#availability_info').html('');
        $('#form_room_select').html('<option value="">-- Choose Check-in & Check-out Dates First --</option>');
        return;
    }

    if (checkOut <= checkIn) {
        $('#availability_info').html(`
            <div class="alert alert-warning py-2 px-3 mb-2 small">
                <i class="ti ti-alert-triangle me-1"></i> Check-out date must be after check-in date.
            </div>
        `);
        $('#form_room_select').html('<option value="">-- Invalid Date Range --</option>');
        return;
    }

    const cin = new Date(checkIn);
    const cout = new Date(checkOut);
    const nights = Math.max(1, Math.round((cout - cin) / (1000 * 60 * 60 * 24)));

    $('#availability_info').html(`
        <div class="text-muted small py-1 mb-2">
            <i class="ti ti-loader animate-spin me-1 text-primary"></i> Checking room availability for ${nights} night${nights > 1 ? 's' : ''}...
        </div>
    `);
    $('#form_room_select').html('<option value="">Loading available rooms...</option>').prop('disabled', true);

    const bookingId = parseInt($('#ID').val() || 0);
    const historicalEntry = isHistoricalRoomEntry();
    const requestSequence = ++roomAvailabilityRequestSequence;
    let url = `/api/rooms/lists?check_in=${encodeURIComponent(checkIn)}&check_out=${encodeURIComponent(checkOut)}`;
    if (historicalEntry) url += '&historical_entry=1';
    if (bookingId > 0) {
        url += `&exclude_booking_id=${encodeURIComponent(bookingId)}`;
    }

    $.ajax({
        url: url,
        type: "GET",
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: (resp) => {
            if (requestSequence !== roomAvailabilityRequestSequence || checkIn !== $('#CHECK_IN_DATE').val() || checkOut !== $('#CHECK_OUT_DATE').val()) return;
            const json = typeof resp === "string" ? JSON.parse(resp) : resp;
            if (json.SUCCESS && Array.isArray(json.RS)) {
                allRooms = json.RS;
                const availableRooms = historicalEntry ? allRooms : allRooms.filter(isRoomSelectable);

                if (availableRooms.length > 0) {
                    $('#availability_info').html(`
                        <div class="alert alert-success py-2 px-3 mb-2 d-flex justify-content-between align-items-center">
                            <span><i class="ti ti-circle-check me-1"></i><strong>${availableRooms.length} of ${allRooms.length} rooms available</strong></span>
                            <span class="badge bg-success">${nights} night${nights > 1 ? 's' : ''} stay</span>
                        </div>
                    `);
                } else {
                    $('#availability_info').html(`
                        <div class="alert alert-danger py-2 px-3 mb-2 d-flex justify-content-between align-items-center">
                            <span><i class="ti ti-circle-x me-1"></i><strong>Sold Out</strong> - 0 rooms available for selected dates</span>
                            <span class="badge bg-danger">${nights} night${nights > 1 ? 's' : ''} stay</span>
                        </div>
                    `);
                }

                // Populate #form_room_select dropdown
                let opts = '<option value="">-- Select Room to Add (or use Wizard above) --</option>';
                allRooms.forEach(room => {
                    const isAvail = historicalEntry || isRoomSelectable(room);
                    const isSelected = selectedWizardRooms.some(r => String(r.ID) === String(room.ID));
                    const rate = parseFloat(room.BASE_RATE || 0);
                    const totalStay = rate * nights;
                    const typeLabel = getRoomTypeLabel(room);
                    const statusText = historicalEntry ? 'Historical record' : (isAvail ? 'Available' : 'Booked');

                    opts += `<option value="${room.ID}" ${!isAvail && !isSelected ? 'disabled' : ''} ${isSelected ? 'selected' : ''}>
                        Room #${room.ROOM_NUMBER} (${typeLabel}) - ₹${rate.toFixed(2)}/nt (Stay: ₹${totalStay.toFixed(2)}) [${statusText}]
                    </option>`;
                });
                $('#form_room_select').html(opts).prop('disabled', false);

                // If editing or existing selectedWizardRooms, refresh their rates from allRooms
                if (selectedWizardRooms.length > 0) {
                    selectedWizardRooms = selectedWizardRooms.map(sel => {
                        const fresh = allRooms.find(r => String(r.ID) === String(sel.ID));
                        if (fresh) {
                            return {
                                ...sel,
                                ...fresh,
                                BASE_RATE: fresh.BASE_RATE || sel.BASE_RATE
                            };
                        }
                        return sel;
                    });
                    applyWizardSelection();
                }
            } else {
                $('#availability_info').html('<div class="alert alert-danger py-2 px-3 mb-2">Failed to check room availability.</div>');
                $('#form_room_select').html('<option value="">Error loading rooms</option>').prop('disabled', false);
            }
        },
        error: () => {
            if (requestSequence !== roomAvailabilityRequestSequence) return;
            $('#availability_info').html('<div class="alert alert-danger py-2 px-3 mb-2">Error checking room availability.</div>');
            $('#form_room_select').html('<option value="">Error loading rooms</option>').prop('disabled', false);
        }
    });
};

const initRoomWizard = () => {
    $('#open_room_wizard_btn').on('click', function() {
        const checkIn = $('#CHECK_IN_DATE').val();
        const checkOut = $('#CHECK_OUT_DATE').val();
        
        if (!checkIn || !checkOut) {
            toastr.warning("Please select Check-in and Check-out dates first.");
            return;
        }
        
        $('#wizard_date_range_display').text(`Selecting rooms from ${checkIn} to ${checkOut}`);
        fetchWizardRooms(checkIn, checkOut);
        $('#room_wizard_modal').modal('show');
    });

    $('#confirm_rooms_btn').on('click', function() {
        applyWizardSelection();
        $('#room_wizard_modal').modal('hide');
    });

    $('#wizard_type_filter, #wizard_floor_filter, #wizard_search_input').on('change keyup', renderRoomGrid);
};

const fetchWizardRooms = (checkIn, checkOut) => {
    $('#room_grid_container').html('<div class="col-12 text-center p-5"><i class="ti ti-loader animate-spin fs-40"></i><p class="mt-2">Discovering rooms...</p></div>');
    
    const bookingId = parseInt($('#ID').val() || 0);
    const historicalEntry = isHistoricalRoomEntry();
    let roomUrl = "/api/rooms/lists?check_in=" + encodeURIComponent(checkIn) + "&check_out=" + encodeURIComponent(checkOut);
    if (historicalEntry) roomUrl += "&historical_entry=1";
    if (bookingId > 0) {
        roomUrl += "&exclude_booking_id=" + encodeURIComponent(bookingId);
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
        success: (resp) => {
            const json = typeof resp === "string" ? JSON.parse(resp) : resp;
            if (json.SUCCESS) {
                allRooms = json.RS || [];
                selectedWizardRooms = selectedWizardRooms.filter(selectedRoom => {
                    const freshRoom = allRooms.find(room => String(room.ID) === String(selectedRoom.ID));
                    return freshRoom && (historicalEntry || isRoomSelectable(freshRoom));
                });
                renderRoomGrid();
            } else {
                $('#room_grid_container').html('<div class="col-12 text-center p-5 text-danger">Could not load available rooms.</div>');
            }
        },
        error: () => {
            $('#room_grid_container').html('<div class="col-12 text-center p-5 text-danger">Could not load available rooms.</div>');
        }
    });
};

const renderRoomGrid = () => {
    const historicalEntry = isHistoricalRoomEntry();
    const type = ($('#wizard_type_filter').val() || '').toLowerCase();
    const search = ($('#wizard_search_input').val() || '').toLowerCase().trim();
    
    let filtered = allRooms.filter(r => {
        let match = true;
        const roomType = String(r.ROOM_PREFERENCE || r.TYPE || r.ROOM_TYPE || r.CATEGORY || '').toLowerCase();
        if (type) {
            const normType = type.replace(/[^a-z0-9]/g, '');
            const normRoomType = roomType.replace(/[^a-z0-9]/g, '');
            if (!normRoomType.includes(normType) && !normType.includes(normRoomType)) {
                match = false;
            }
        }
        if (search && !String(r.ROOM_NUMBER || '').toLowerCase().includes(search)) match = false;
        return match;
    });

    let html = '';
    filtered.forEach(room => {
        const isSelected = selectedWizardRooms.some(r => String(r.ID) === String(room.ID));
        const isAvail = historicalEntry || isRoomSelectable(room);
        const isBooked = !isAvail;
        const conflictText = historicalEntry
            ? 'Available for historical record entry'
            : isBooked
            ? (room.CURRENT_CHECK_IN_DATE ? `Booked ${room.CURRENT_CHECK_IN_DATE} to ${room.CURRENT_CHECK_OUT_DATE}` : 'Booked for selected dates')
            : 'Available for selected dates';
        
        html += `
            <div class="col-md-4 col-sm-6">
                <div class="card room-card-wizard h-100 ${isSelected ? 'selected border-primary shadow' : ''} ${isBooked ? 'opacity-50' : ''}" 
                     style="cursor: ${isBooked ? 'not-allowed' : 'pointer'};"
                     onclick="${isBooked ? '' : `toggleWizardRoom(${room.ID})`}">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge ${historicalEntry ? 'bg-info' : (isBooked ? 'bg-danger' : 'bg-success')} border-0">${historicalEntry ? 'Historical' : (isBooked ? 'Booked' : 'Available')}</span>
                            <h6 class="fw-bold mb-0 text-primary">#${room.ROOM_NUMBER}</h6>
                        </div>
                        <div class="small text-muted">${getRoomTypeLabel(room)}</div>
                        <div class="small ${isBooked ? 'text-danger' : 'text-success'}">${conflictText}</div>
                        <div class="fw-bold mt-1">₹${parseFloat(room.BASE_RATE || 0).toFixed(2)}/nt</div>
                        ${isSelected ? '<div class="badge bg-primary text-white mt-2 w-100"><i class="ti ti-check me-1"></i>Selected</div>' : ''}
                    </div>
                </div>
            </div>
        `;
    });

    if (filtered.length === 0) {
        html = '<div class="col-12 text-center p-5 text-muted">No rooms found matching your filters.</div>';
    }

    $('#room_grid_container').html(html);
    updateWizardSelectedCount();
};

window.toggleWizardRoom = (roomId) => {
    const room = allRooms.find(r => String(r.ID) === String(roomId));
    if (!room) return;

    const index = selectedWizardRooms.findIndex(r => String(r.ID) === String(roomId));
    if (index > -1) {
        selectedWizardRooms.splice(index, 1);
    } else {
        selectedWizardRooms.push(room);
    }
    renderRoomGrid();
    updateWizardSelectedCount();
};

window.removeSelectedRoom = (roomId) => {
    selectedWizardRooms = selectedWizardRooms.filter(r => String(r.ID) !== String(roomId));
    applyWizardSelection();
    if (typeof renderRoomGrid === 'function') {
        renderRoomGrid();
    }
};

const updateWizardSelectedCount = () => {
    $('#wizard_selected_count').text(selectedWizardRooms.length);
};

const applyWizardSelection = () => {
    let html = '';
    let totalBase = 0;
    let roomIds = [];
    let types = [];

    const checkIn = $('#CHECK_IN_DATE').val();
    const checkOut = $('#CHECK_OUT_DATE').val();
    let nights = 1;
    if (checkIn && checkOut) {
        const cin = new Date(checkIn);
        const cout = new Date(checkOut);
        const diffDays = Math.round((cout - cin) / (1000 * 60 * 60 * 24));
        nights = Math.max(1, diffDays);
    }

    selectedWizardRooms.forEach(room => {
        roomIds.push(room.ID);
        const roomType = room.ROOM_PREFERENCE || room.TYPE || room.ROOM_TYPE || room.CATEGORY || '';
        if (roomType && !types.includes(roomType)) types.push(roomType);
        
        const ratePerNight = parseFloat(room.BASE_RATE) || 0;
        const roomStayTotal = ratePerNight * nights;
        totalBase += roomStayTotal;
        
        html += `
            <div class="d-flex align-items-center bg-white p-2 rounded shadow-sm border mb-2">
                <div class="bg-primary text-white rounded p-2 me-3" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                    <i class="ti ti-door"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="fw-bold">Room #${room.ROOM_NUMBER}</div>
                    <div class="small text-muted">${getRoomTypeLabel(room)} • ₹${ratePerNight.toFixed(2)}/nt × ${nights} night${nights > 1 ? 's' : ''}</div>
                </div>
                <div class="text-end me-3">
                    <div class="fw-bold text-success">₹${roomStayTotal.toFixed(2)}</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger p-1" title="Remove Room" onclick="removeSelectedRoom(${room.ID});">
                    <i class="ti ti-trash"></i>
                </button>
            </div>
        `;
    });

    if (selectedWizardRooms.length === 0) {
        $('#no_rooms_msg').removeClass('d-none');
        $('#room_list_items').html('');
    } else {
        $('#no_rooms_msg').addClass('d-none');
        $('#room_list_items').html(html);
    }

    // Update form fields
    $('#ROOM_ID').val(roomIds.join(','));
    $('#ROOM_PREFERENCE').val(types.join(','));
    const roomBedCharge = selectedWizardRooms
        .map(room => parseFloat(room.EXTRA_BED_CHARGE || room.EXTRA_BED_RATE || 0) || 0)
        .find(charge => charge > 0);
    if (roomBedCharge && parseFloat($('#EXTRA_BED_CHARGE').val() || 0) <= 0) {
        $('#EXTRA_BED_CHARGE').val(roomBedCharge.toFixed(2));
    }
    $('#BASE_AMOUNT').val(totalBase.toFixed(2)).trigger('change');
    $('#TOTAL_PAX').val(Math.max(1, selectedWizardRooms.length * 2));
    updateWizardSelectedCount();

    // Sync select dropdown
    if (selectedWizardRooms.length === 1) {
        $('#form_room_select').val(selectedWizardRooms[0].ID);
    } else {
        $('#form_room_select').val('');
    }
};

// --- TIMELINE VIEW LOGIC ---
let timelineStartDate = new Date();

const bookingHasRoom = (booking, roomId) => {
    if (!booking) return false;
    if (String(booking.ROOM_ID || '') === String(roomId)) return true;
    const roomIds = String(booking.ROOM_IDS || '').split(',').map(id => id.trim());
    return roomIds.indexOf(String(roomId)) !== -1;
};

const getTimelineStatusClass = (status) => {
    status = String(status || '').toLowerCase();
    if (status === 'reserved' || status === 'booked' || status === 'confirmed') return 'timeline-confirmed';
    if (status === 'checkedin' || status === 'occupied') return 'timeline-checkedin';
    if (status === 'checkedout') return 'timeline-checkedout';
    if (status === 'cancelled') return 'timeline-cancelled';
    return 'timeline-pending';
};

const getTimelineDateLabel = (booking, dateStr, conflictCount) => {
    if (getBookingDisplayStatus(booking) === 'Cancelled') return 'Cancelled';
    const checkIn = booking.CHECK_IN_DATE ? booking.CHECK_IN_DATE.split(' ')[0] : '';
    const checkOut = booking.CHECK_OUT_DATE ? booking.CHECK_OUT_DATE.split(' ')[0] : '';
    if (conflictCount > 1) return conflictCount + ' conflicts';
    if (dateStr === checkIn) return 'Check-in';
    if (dateStr === checkOut) return 'Check-out';
    return getBookingDisplayStatus(booking);
};

const bookingMatchesTimelineCell = (booking, roomId, dateStr, selectedStatus) => {
    const status = getBookingDisplayStatus(booking);
    const checkIn = booking.CHECK_IN_DATE ? booking.CHECK_IN_DATE.split(' ')[0] : '';
    const checkOut = booking.CHECK_OUT_DATE ? booking.CHECK_OUT_DATE.split(' ')[0] : '';
    const matchesStayDate = bookingHasRoom(booking, roomId) && checkIn !== '' && checkOut !== '' && dateStr >= checkIn && dateStr < checkOut;

    if (!matchesStayDate) return false;
    if (status === 'Cancelled') return selectedStatus === 'Cancelled';
    if (selectedStatus === 'Cancelled') return false;
    return true;
};

const renderTimelineBookingCell = (matches, dateStr) => {
    if (!matches || matches.length === 0) return '<td></td>';
    const booking = matches[0];
    const status = getBookingDisplayStatus(booking);
    const conflict = matches.length > 1;
    const cssClass = conflict ? 'timeline-conflict' : getTimelineStatusClass(status);
    const guestName = booking.CUSTOMER_NAME || 'Guest';
    const bookingCode = booking.BOOKING_CODE || booking.ID || '';
    const reason = status === 'Cancelled' ? cleanCancelReason(booking.CANCEL_REASON_TEXT || booking.CANCEL_REASON || '') : '';
    const title = conflict
        ? matches.length + ' bookings overlap here. Open first: ' + guestName + ' (' + bookingCode + ')'
        : guestName + ' (' + bookingCode + ') - ' + status + (reason ? ' | Reason: ' + reason : '');
    return `<td class="p-1" onclick="viewBtnClick(${booking.ID})">
        <span class="timeline-cell-booking ${cssClass}" data-bs-toggle="tooltip" title="${title}">
            <span class="guest-name">${guestName}</span>
            <span class="booking-meta">${getTimelineDateLabel(booking, dateStr, matches.length)}</span>
        </span>
    </td>`;
};

const initTimelineLogic = () => {
    $('.view-toggle').on('click', function() {
        const mode = $(this).data('view');
        $('.view-toggle').removeClass('btn-primary active').addClass('btn-light');
        $(this).removeClass('btn-light').addClass('btn-primary active');
        
        if (mode === 'timeline') {
            $('.no-search, .datatable1').parent().addClass('d-none');
            $('#timeline_view_container').removeClass('d-none');
            renderTimeline();
        } else {
            $('.no-search, .datatable1').parent().removeClass('d-none');
            $('#timeline_view_container').addClass('d-none');
        }
    });

    $('#timeline_prev').on('click', () => { timelineStartDate.setDate(timelineStartDate.getDate() - 7); renderTimeline(); });
    $('#timeline_next').on('click', () => { timelineStartDate.setDate(timelineStartDate.getDate() + 7); renderTimeline(); });
    $('#timeline_today').on('click', () => { timelineStartDate = new Date(); renderTimeline(); });
    $('#booking_status_filter').on('change', () => {
        if (!$('#timeline_view_container').hasClass('d-none')) {
            renderTimeline();
        }
    });
};

const renderTimeline = () => {
    const days = 14;
    let html = '<table class="table table-bordered mb-0 timeline-table"><thead><tr><th style="min-width: 150px; background: #f8f9fa;">Room / Date</th>';
    
    // Header Dates
    for (let i = 0; i < days; i++) {
        let d = new Date(timelineStartDate);
        d.setDate(d.getDate() + i);
        const dayName = d.toLocaleDateString('en-US', { weekday: 'short' });
        const dateNum = d.getDate();
        const isToday = d.toDateString() === new Date().toDateString();
        html += `<th class="text-center ${isToday ? 'bg-soft-primary' : ''}" style="min-width: 80px;">
                    <div class="small fw-bold">${dayName}</div>
                    <div class="fs-16">${dateNum}</div>
                 </th>`;
    }
    html += '</tr></thead><tbody>';

    let timelineEndDate = new Date(timelineStartDate);
    timelineEndDate.setDate(timelineEndDate.getDate() + days);

    $.ajax({
        url: "/api/bookings",
        type: "POST",
        data: JSON.stringify({
            draw: 1,
            start: 0,
            length: 10000,
            from_date: dateToIso(timelineStartDate),
            to_date: dateToIso(timelineEndDate),
            status: $('#booking_status_filter').val() || '',
            FILTER_TYPE: 'all',
            search: { value: '' }
        }),
        contentType: "application/json",
        dataType: "json",
        headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
        success: (bookingResp) => {
            const timelineBookings = bookingResp.data || [];
            const selectedStatus = $('#booking_status_filter').val() || '';
            $.ajax({
                url: "/api/rooms/lists",
                type: "POST",
                headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': <?= Session::getCompanyId() ?>, 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
                success: (resp) => {
                    const json = typeof resp === "string" ? JSON.parse(resp) : resp;
                    if (json.SUCCESS) {
                        const rooms = json.RS || [];
                        rooms.forEach(room => {
                            html += `<tr><td class="fw-bold bg-light"><i class="ti ti-door-enter me-2 text-primary"></i>${room.ROOM_NUMBER} <small class="d-block text-muted">${getRoomTypeLabel(room)}</small></td>`;
                            
                            for (let i = 0; i < days; i++) {
                                let currentDay = new Date(timelineStartDate);
                                currentDay.setDate(currentDay.getDate() + i);
                                const dateStr = dateToIso(currentDay);
                                
                                const matches = timelineBookings.filter(b => {
                                    return bookingMatchesTimelineCell(b, room.ID, dateStr, selectedStatus);
                                });

                                html += renderTimelineBookingCell(matches, dateStr);
                            }
                            html += '</tr>';
                        });
                        
                        html += '</tbody></table>';
                        $('#timeline_grid').html(html);
                        $('[data-bs-toggle="tooltip"]').tooltip();
                    }
                }
            });
        }
    });
};

 const fetchCustomerData = (customerId, onSuccess) => {

    // ✅ Already fetched → reuse
    if (customerCache[customerId]) {
        onSuccess(customerCache[customerId]);
        return;
    }

    $.ajax({
        url: `/api/customer/get_id/${customerId}`,
        type: "GET",
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': '<?= Session::getCompanyId() ?>',
            'uid': '<?= Session::getAppUserId() ?>',
            'channel': 'WEB',
            'request-on': Date.now()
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
                DATA: json.RS
            };

            onSuccess(customerCache[customerId]);
        },
        error: () => {
            toastr.error("Customer fetch failed");
        }
    });
};

const applyBookingCustomerData = (customer) => {
    const data = customer && customer.DATA ? customer.DATA : (customer || {});
    const customerId = parseInt(data.ID || 0, 10);
    const name = data.FULL_NAME || data.NAME || '';
    $('#CUSTOMER_ID').val(customerId || '');
    $('#CUSTOMER_NAME').val(name);
    $('#selected_customer_name').val(name).removeClass('is-invalid');
    $('#booking_mobile_number').val(data.MOBILE_NUMBER || data.PHONE || data.MOBILE || '');
    $('#booking_customer_gender').val(data.GENDER || 'Male');
    $('#booking_customer_email').val(data.EMAIL || '');
    $('#booking_customer_id_type').val(data.ID_TYPE || 'Aadhaar');
    $('#booking_customer_id_number').val(data.ID_NUMBER || '');
    $('#booking_customer_badge')
        .attr('class', customerId ? 'badge bg-soft-success text-success fw-bold' : 'badge bg-soft-secondary text-muted')
        .html(customerId ? '<i class="ti ti-check me-1"></i>Returning Guest' : 'New Guest');
};

    function calculateTotals() {
        const checkInValue = $('#CHECK_IN_DATE').val();
        const checkOutValue = $('#CHECK_OUT_DATE').val();
        const checkIn = checkInValue ? new Date(checkInValue) : null;
        const checkOut = checkOutValue ? new Date(checkOutValue) : null;
        const nights = checkIn && checkOut && checkOut > checkIn
            ? Math.max(1, Math.round((checkOut - checkIn) / (1000 * 60 * 60 * 24)))
            : 1;
        const enteredBase = parseFloat($('#BASE_AMOUNT').val()) || 0;
        const selectedRoomRate = Array.isArray(selectedWizardRooms) && selectedWizardRooms.length
            ? selectedWizardRooms.reduce((sum, room) => sum + (parseFloat(room.BASE_RATE) || 0), 0)
            : (enteredBase / nights);
        const roomTariff = selectedRoomRate * nights;
        const extraBeds = parseInt($('#EXTRA_BEDS').val()) || 0;
        const extraBedCharge = parseFloat($('#EXTRA_BED_CHARGE').val()) || 0;
        const extraBedTariff = extraBeds * extraBedCharge * nights;
        const grossBase = roomTariff + extraBedTariff;
        const discountValue = parseFloat($('#DISCOUNT_VALUE').val()) || 0;
        const discountType = $('#DISCOUNT_TYPE').length ? $('#DISCOUNT_TYPE').val() : 'Flat';
        const discount = discountType === 'Percentage'
            ? (grossBase * discountValue / 100)
            : discountValue;
        const advance = parseFloat($('#ADVANCE_PAID').val()) || 0;
        const taxable = Math.max(0, grossBase - discount);
        const nightlyTaxRateBasis = selectedRoomRate + (extraBeds * extraBedCharge);
        const gstRate = getGSTRate(nightlyTaxRateBasis);
        const tax = taxable * gstRate;
        const total = taxable + tax;
        const balance = total - advance;

        $('#STAY_NIGHTS').val(nights);
        $('#BASE_RATE').val(selectedRoomRate.toFixed(2));
        $('#BASE_AMOUNT').val(grossBase.toFixed(2));
        $('#display_subtotal').text(grossBase.toFixed(2));
        $('#display_discount').text(discount.toFixed(2));
        $('#display_taxable').text(taxable.toFixed(2));
        $('#tax_label').text('Tax (' + (gstRate * 100).toFixed(0) + '% GST)');
        $('#display_tax').text(tax.toFixed(2));
        $('#display_total').text(total.toFixed(2));
        $('#display_balance').text(balance.toFixed(2));

        $('#TAXABLE_AMOUNT').val(taxable.toFixed(2));
        $('#TOTAL_TAX').val(tax.toFixed(2));
        $('#TOTAL_AMOUNT').val(total.toFixed(2));
        $('#BALANCE_AMOUNT').val(balance.toFixed(2));
    }

    function checkAvailability() {
        const checkIn = $('#CHECK_IN_DATE').val();
        const checkOut = $('#CHECK_OUT_DATE').val();
        loadAvailableRoomsForForm(checkIn, checkOut);
    }

    // --- NEW MODAL AND CUSTOMER LOGIC ---
    function handleCustomerModal() {
        let customerSearchTimer = null;

        $('#booking_mobile_number').on('input keyup', function() {
            const mobile = $(this).val().replace(/\D/g, '');
            clearTimeout(customerSearchTimer);
            if (mobile.length < 10) {
                $('#CUSTOMER_ID').val('');
                $('#booking_customer_badge').attr('class', 'badge bg-soft-secondary text-muted').text('New Guest');
                return;
            }
            customerSearchTimer = setTimeout(() => {
                $.ajax({
                    url: `/api/bookings/searchcustomers/${mobile}`,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    success: (resp) => {
                        const customers = typeof resp === 'string' ? JSON.parse(resp) : resp;
                        if (Array.isArray(customers) && customers.length > 0) {
                            applyBookingCustomerData(customers[0]);
                            toastr.info(`Guest recognized: ${customers[0].FULL_NAME || customers[0].NAME || ''}`);
                        } else {
                            $('#CUSTOMER_ID').val('');
                            $('#booking_customer_badge').attr('class', 'badge bg-soft-secondary text-muted').text('New Guest');
                        }
                    }
                });
            }, 300);
        });

        $('#selected_customer_name').on('input', function() {
            $('#CUSTOMER_NAME').val($(this).val());
            if (!$(this).val().trim()) {
                $('#CUSTOMER_ID').val('');
                $('#booking_customer_badge').attr('class', 'badge bg-soft-secondary text-muted').text('New Guest');
            }
        });

        // Open modal
        $('#open_customer_modal_btn').on('click', function() {
            // Reset modal state
            $('#customer_search_input').val('');
            $('#customer_search_results_table tbody').html('<tr><td colspan="4" class="text-center">Start by searching above.</td></tr>');
            $('#modal_customer_form')[0].reset();
            $('#modal_customer_form .is-invalid').removeClass('is-invalid');
            $('#customer_search_add_modal').modal('show');
        });

        // Search button click
        $('#customer_search_btn').on('click', function() {
            const query = $('#customer_search_input').val();
            if (query.length < 2) {
                toastr.warning("Please enter at least 2 characters to search.", "Warning");
                return;
            }
            $.ajax({
                url: `/api/bookings/searchcustomers/${query}`,
                type: "GET",
                headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                success: (data) => {
                    let customers = JSON.parse(data);
                    let resultsBody = $('#customer_search_results_table tbody');
                    resultsBody.empty();
                    if (customers.length > 0) {
                        customers.forEach(cust => {
                            resultsBody.append(`
                                <tr>
                                    <td>${cust.FULL_NAME}</td>
                                    <td>${cust.MOBILE_NUMBER || 'N/A'}</td>
                                    <td>${cust.EMAIL || 'N/A'}</td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-success customer-select-btn" data-id="${cust.ID}" data-name="${cust.FULL_NAME}">Select</button>
                                    </td>
                                </tr>`);
                        });
                    } else {
                        resultsBody.html('<tr><td colspan="4" class="text-center">No customers found matching your criteria.</td></tr>');
                    }
                }
            });
        });

        // Select customer from search results
        $(document).on('click', '.customer-select-btn', function() {
            const customerId = $(this).data('id');
            applyBookingCustomerData({ ID: customerId, FULL_NAME: $(this).data('name') });
            fetchCustomerData(customerId, (customer) => applyBookingCustomerData({ ...customer.DATA, ID: customerId }));
            $('#customer_search_add_modal').modal('hide');
        });

        // Handle new customer form submission
        $('#modal_customer_form').on('submit', function(e) {
            e.preventDefault();
            if (!hotelCan('customers', 'create')) return hotelPermissionDenied();
            if (!validateForm('#modal_customer_form', ['modal_FULL_NAME', 'modal_MOBILE_NUMBER'])) {
                toastr.error('Please fill in all required fields.', 'Validation Error');
                return;
            }

            const submitBtn = $("#modal_submit_customer_btn");
            submitBtn.prop("disabled", true).text("Saving...");

            $.ajax({
                url: "/api/customers/save", // Use the existing customer save endpoint
                type: "POST",
                data: $(this).serialize(),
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
                        toastr.success("New customer created and selected.", "Success");
                        applyBookingCustomerData({
                            ID: json.SUCCESS,
                            FULL_NAME: $('#modal_FULL_NAME').val(),
                            MOBILE_NUMBER: $('#modal_MOBILE_NUMBER').val(),
                            EMAIL: $('#modal_EMAIL').val(),
                            GENDER: $('#modal_customer_form select[name="GENDER"]').val()
                        });
                        $('#customer_search_add_modal').modal('hide');
                    } else {
                         toastr.error(json.SUB_MESSAGE || "Failed to save customer.", "Error");
                    }
                },
                error: () => { toastr.error("An API error occurred.", "Error"); },
                complete: () => { submitBtn.prop("disabled", false).text("Save & Select Customer"); }
            });
        });
    }

const customerCache = {};
   const handleBookingFormSubmission = () => {
    $('#submit_btn_booking').on('click', function (e) {
        e.preventDefault();
        const bookingId = parseInt($('#ID').val() || 0, 10);
        if (bookingId > 0 && !hotelCan('advance', 'update')) return hotelPermissionDenied();
        if (bookingId <= 0 && !hotelCan('advance', 'create')) return hotelPermissionDenied();

        if (!$('#CUSTOMER_ID').val()) {
            $('#selected_customer_name').addClass('is-invalid');
            toastr.error("You must select a customer for the booking.");
            return;
        }

        if (!validateForm('#booking_form', ['CHECK_IN_DATE', 'CHECK_OUT_DATE'])) {
            toastr.error("Please fill in all required booking dates.");
            return;
        }

        const $btn = $("#submit_btn_booking");
        if ($('#HISTORICAL_ENTRY').is(':checked')) {
            const checkIn = $('#CHECK_IN_DATE').val();
            const checkOut = $('#CHECK_OUT_DATE').val();
            if (bookingId > 0 || !$('#ROOM_ID').val() || !checkIn || !checkOut || checkOut <= checkIn) {
                toastr.error('Select a room and valid stay dates. Check-out must follow check-in.');
                return;
            }
        }
        $btn.prop("disabled", true).text("Saving...");

        $.ajax({
            url: "/api/bookings/save",
            type: "POST",
            data: $("#booking_form").serialize(),
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                const json = typeof resp === "string" ? JSON.parse(resp) : resp;

                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success(json.SUB_MESSAGE || "Booking saved");

            console.log("SAVE RESPONSE:", json);
                 $('#booking_details_sidebar').offcanvas('hide');
   const table = $('.datatable1').DataTable();
                table.ajax.reload();
                } else {
                    toastr.error(json.SUB_MESSAGE || "Save failed");
                }
            },
            error: () => toastr.error("API error"),
            complete: () => $btn.prop("disabled", false).text("Save Booking")
        });
    });
};

window.allotRoomRedirect = function(id) {
    if (!hotelCan('checkinCheckout', 'update')) return hotelPermissionDenied();
    window.location.href = `/hmbooking/booking_dashboard?allot_id=${id}`;
};

const editBtnClick = (id) => {
    if (!hotelCan('advance', 'update')) return hotelPermissionDenied();
    $.ajax({
        url: `/api/bookings/get_user_id/${id}`,
        type: "POST",
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: (resp) => {
            let json = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (parseInt(json.SUCCESS) > 0 && json.RS) {
                $("#sidebar_title").text("Edit Booking");
                $('#historical_entry_option').hide();
                $('#HISTORICAL_ENTRY').prop('checked', false).prop('disabled', true);
                $('#BOOKING_STATUS').prop('disabled', false);

                const fields = [
                    "ID", "CHECK_IN_DATE", "CHECK_OUT_DATE", "ROOM_PREFERENCE",
                    "BOOKING_SOURCE", "BASE_AMOUNT",
                    "DISCOUNT_VALUE", "ADVANCE_PAID", "TOTAL_PAX", "EXTRA_BEDS", "REMARKS"
                ];

                fields.forEach(field => {
                    $(`#${field}`).val(json.RS?.[field] ?? '');
                });
                
                $("#CUSTOMER_ID").val(json.RS?.CUSTOMER_ID ?? '');
                $("#CUSTOMER_NAME").val(json.RS?.CUSTOMER_NAME ?? '');
                $("#selected_customer_name").val(
                    json.RS?.CUSTOMER_NAME ?? 'No customer selected...'
                );
                if (json.RS?.CUSTOMER_ID) {
                    fetchCustomerData(json.RS.CUSTOMER_ID, (customer) => applyBookingCustomerData({ ...customer.DATA, ID: json.RS.CUSTOMER_ID }));
                }
                $("#BOOKING_STATUS").val(json.RS?.STATUS ?? '').trigger('change');

                // Populate rooms from existing booking
                selectedWizardRooms = [];
                const rooms = json.RS?.ROOMS || [];
                if (Array.isArray(rooms) && rooms.length > 0) {
                    rooms.forEach(r => {
                        selectedWizardRooms.push({
                            ID: parseInt(r.ROOM_ID || r.ID),
                            ROOM_NUMBER: r.MASTER_ROOM_NUMBER || r.ROOM_NUMBER || r.ROOM_ID,
                            BASE_RATE: parseFloat(r.PER_NIGHT_CHARGE || r.MASTER_BASE_RATE || r.BASE_RATE || 0),
                            TYPE: r.MASTER_ROOM_TYPE || r.MASTER_ROOM_CATEGORY || r.ROOM_TYPE || '',
                            ROOM_PREFERENCE: r.MASTER_ROOM_TYPE || r.MASTER_ROOM_CATEGORY || ''
                        });
                    });
                } else if (json.RS?.ROOM_ID) {
                    const ids = String(json.RS.ROOM_ID).split(',');
                    ids.forEach(rid => {
                        selectedWizardRooms.push({
                            ID: parseInt(rid.trim()),
                            ROOM_NUMBER: rid.trim(),
                            BASE_RATE: parseFloat(json.RS.BASE_AMOUNT) || 0,
                            TYPE: json.RS.ROOM_PREFERENCE || '',
                            ROOM_PREFERENCE: json.RS.ROOM_PREFERENCE || ''
                        });
                    });
                }

                // Load available rooms for selected dates excluding this booking
                const cin = json.RS?.CHECK_IN_DATE;
                const cout = json.RS?.CHECK_OUT_DATE;
                if (cin && cout) {
                    loadAvailableRoomsForForm(cin, cout, selectedWizardRooms.map(r => r.ID));
                }
                applyWizardSelection();

                $("#BASE_AMOUNT").trigger('change');
                $('#booking_details_sidebar').offcanvas('show');

            } else {
                toastr.error("Failed to fetch booking data");
            }
        },
        error: (err) => {
            console.error(err);
            toastr.error("Server error");
        }
    });
};


    const cancelReservation = (id) => {
    if (!hotelCan('advance', 'delete') && !hotelCan('cancelNoShow', 'delete')) return hotelPermissionDenied();
    let data = bookingData.find(item => parseInt(item.ID) === parseInt(id));
    if(data){
        console.log(data);
        
        $("#cancel_booking_id").val(`${data.BOOKING_CODE} -- ${data.CUSTOMER_NAME}`);
        $("#BOOKING_ID_cancel").val(data.ID); 
        $("#CHECK_IN_DATE_cancel").val(data.CHECK_IN_DATE);
        $("#CHECK_OUT_DATE_cancel").val(data.CHECK_OUT_DATE);
        $('#CUSTOMER_ID_cancel').val(data.CUSTOMER_ID);
        $('#CANCEL_ID').val(data.ID);
        $('#CANCEL_REASON').val(data.CANCEL_REASON_TEXT || cleanCancelReason(data.CANCEL_REASON) || '');
        $('#cancel_STATUS').val('Cancelled');
         $('#UPDATED_AT_cancel').val(data.UPDATED_AT);
        
        $('#cancel_reserv_sidebar').offcanvas('show');
    }
};

    const submit_delete_reservation = () => {
        $("#cancel_reserv_submit_btn").on("click", (e) => {
            e.preventDefault();
            if (!hotelCan('advance', 'delete') && !hotelCan('cancelNoShow', 'delete')) return hotelPermissionDenied();
            if (checkIsEmpty("#CANCEL_REASON")) {
                toastr.error("Reason field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                $("#CANCEL_REASON").focus();
                return;
            }
            
            $.ajax({
                url: "/api/bookings/Delete_reservation",
                type: "POST",
                data: $("#cancel_reserv__form").serialize(),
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
                        $('#cancel_reserv_sidebar').offcanvas('hide');
                       const table = $('.datatable1').DataTable();
                table.ajax.reload();
                    } else {
                        toastr.error(json.SUB_MESSAGE, "Error");
                    }
                },
                error: () => {
                    toastr.error("An API error occurred.", "Error");
                }
            });
        });
    };
    
    
      const viewBtnClick = (id) => {
    if (!id) {
        toastr.error("Invalid booking ID");
        return;
    }
    $.ajax({
        url: `/api/bookings/get_user_id/${id}`,
        type: "GET",
        headers: {
             'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
        },
        success: (resp) => {
                let json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0 && json.RS) {
                    const booking = json.RS; 

                    // Header & Badges
                    $("#booking_code_title").text(booking.BOOKING_CODE ?? "RES-0000");
                    const displayStatus = getBookingDisplayStatus(booking);
                    $("#status_badge").text(displayStatus)
                                     .attr('class', `badge bg-${getBookingStatusColor(displayStatus)}`);
                    $("#booking_source_badge").text(booking.BOOKING_SOURCE ?? "Direct");

                    // Guest Info
                    $("#custommer_name_display").text(booking.CUSTOMER_NAME ?? "-");
                    $("#customer_phone_display").text(booking.CUSTOMER_PHONE ?? "-");
                    $("#source_display").text(booking.BOOKING_SOURCE ?? "Direct");

                    // Stay Info
                    $("#checkin_date_display").text(booking.CHECK_IN_DATE ?? "-");
                    $("#checkout_date_display").text(booking.CHECK_OUT_DATE ?? "-");
                    $("#booking_type_display").text(booking.ROOM_PREFERENCE ?? booking.BOOKING_TYPE ?? "Standard");
                    $("#total_pax_display").text(booking.TOTAL_PAX ?? "0");
                    $("#extra_bed_display").text(booking.EXTRA_BEDS ?? "0");

                    // Financial Info
                    $("#base_amount_display").text('₹' + (parseFloat(booking.BASE_AMOUNT) || 0).toFixed(2));
                    $("#discount_value_display").text('-₹' + (parseFloat(booking.DISCOUNT_VALUE) || 0).toFixed(2));
                    $("#total_tax_display").text('₹' + (parseFloat(booking.TOTAL_TAX) || 0).toFixed(2));
                    $("#advance_paid_display").text('₹' + (parseFloat(booking.ADVANCE_PAID) || 0).toFixed(2));
                    $("#total_amount_display").text('₹' + (parseFloat(booking.TOTAL_AMOUNT) || 0).toFixed(2));
                    
                    const balance = (parseFloat(booking.BALANCE_AMOUNT) || 0);
                    $("#balance_amount_display").text('₹' + balance.toFixed(2));

                    renderBookingRoomsList(booking.ROOMS || []);
                    renderCancelAudit(booking, displayStatus);

                    // Remarks
                    if (booking.REMARKS) {
                        $("#remarks_display").text(booking.REMARKS);
                        $("#remarks_section").removeClass('d-none');
                    } else {
                        $("#remarks_section").addClass('d-none');
                    }

                    // Button Actions
                    if (hotelCan('checkinCheckout', 'update')) {
                        $("#checkin_now_btn").removeClass('d-none').off('click').on('click', () => allotRoomRedirect(booking.ID));
                    } else {
                        $("#checkin_now_btn").addClass('d-none');
                    }
                    if (hotelCan('invoice', 'read')) {
                        $("#print_receipt_btn").removeClass('d-none').off('click').on('click', () => {
                            const billType = getBookingDisplayStatus(booking) === 'CheckedOut' ? 'final' : 'preview';
                            window.open(`/hmbooking/invoice/${booking.ID}/${billType}`, '_blank');
                        });
                    } else {
                        $("#print_receipt_btn").addClass('d-none');
                    }

                    new bootstrap.Offcanvas("#advance_details").show();
            } else {
                toastr.warning(json.MESSAGE || "No details found");
            }
        },
        error: () => {
            toastr.error("Failed to load details");
        }
    });
};


    const handleAdvanceLedgerRepair = () => {
        $('#repair_advance_ledger_btn').on('click', function () {
            if (!hotelCan('advance', 'update')) return hotelPermissionDenied();
            if (!confirm('Repair old advance payments and post missing ledger receipts?')) return;

            const $btn = $(this);
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="ti ti-loader me-1"></i>Repairing...');

            $.ajax({
                url: '/api/bookings/repair_advance_payment_ledgers',
                type: 'POST',
                data: { LIMIT: 1000 },
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    const json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        const posted = parseInt(json.POSTED || 0, 10);
                        const updated = parseInt(json.UPDATED || 0, 10);
                        const failed = parseInt(json.FAILED || 0, 10);
                        const skipped = parseInt(json.SKIPPED || 0, 10);
                        toastr.success(`Ledger repair completed. Posted: ${posted}, Updated: ${updated}, Failed: ${failed}, Skipped: ${skipped}`, 'Success');
                        const table = $('.datatable1').DataTable();
                        table.ajax.reload();
                    } else {
                        toastr.error(json.SUB_MESSAGE || json.MESSAGE || 'Ledger repair failed', 'Error');
                    }
                },
                error: () => toastr.error('API error while repairing advance ledger.', 'Error'),
                complete: () => $btn.prop('disabled', false).html(originalHtml)
            });
        });
    };

    handleAdvanceLedgerRepair();

    const long_to_stort_date = (longdate) => {
        var ok = "";
        if (parseInt(longdate) > 0) {

            var date = new Date(longdate * 1000);

            var day = ("0" + date.getDate()).slice(-2);
            var month = ("0" + (date.getMonth() + 1)).slice(-2);
            var year = date.getFullYear();
            var hours = ("0" + date.getHours()).slice(-2);
            var minutes = ("0" + date.getMinutes()).slice(-2);

            var formattedDate = day + '-' + month + '-' + year + ' ' + hours + ':' + minutes;

            ok = formattedDate;
        }

        return ok;

    };
    
    
    
function convertIfMillis(timestamp) {
    const ts = Number(timestamp);
    // If it's more than 10 digits, it's likely in milliseconds
    return ts > 9999999999 ? Math.floor(ts / 1000) : ts;
}

</script>
