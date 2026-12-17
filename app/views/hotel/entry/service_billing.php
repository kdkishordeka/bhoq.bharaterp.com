<?php
$hotel_permissions = [
    "serviceBilling" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_SERVICE_BILLING),
        "create" => UserSettings::canCreate(UserSettings::HOTEL_SERVICE_BILLING),
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_SERVICE_BILLING),
        "delete" => UserSettings::canDelete(UserSettings::HOTEL_SERVICE_BILLING)
    ],
    "charges" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_FOLIO_CHARGES)
    ]
];
$canPostServiceCharge = $hotel_permissions["serviceBilling"]["create"] && $hotel_permissions["charges"]["create"];
?>
<?php require view_path . "/global/head.php"; ?>

<style>
    .service-card {
        border-radius: 12px;
        transition: all 0.3s ease;
        cursor: pointer;
        border: 2px solid #f1f5f9;
        background: #fff;
    }
    .service-card:hover {
        border-color: var(--bs-primary);
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.05);
    }
    .service-card.active {
        border-color: var(--bs-primary);
        background: #f0f7ff;
    }
    .icon-box {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        margin-bottom: 15px;
    }
    .bg-food { background: #fee2e2; color: #ef4444; }
    .bg-drink { background: #e0f2fe; color: #0ea5e9; }
    .bg-laundry { background: #f0fdf4; color: #22c55e; }
    .bg-spa { background: #faf5ff; color: #a855f7; }
    .bg-extra { background: #fffbeb; color: #f59e0b; }

    .room-badge {
        font-size: 11px;
        padding: 4px 8px;
        border-radius: 6px;
        font-weight: 600;
        text-transform: uppercase;
    }
    
    .pricing-summary {
        background: #f8fafc;
        border-radius: 12px;
        padding: 20px;
    }
    
    .guest-search-result {
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        padding: 15px;
        background: #fff;
    }
</style>

<div class="page-wrapper pos-pg-wrapper ms-0">
    <div class="content pos-design p-4">
        <div class="row">
            <!-- Left Side: Service & Room Selection -->
            <div class="col-lg-8">
                <div class="page-header mb-4">
                    <h3 class="fw-bold text-slate-800"><i class="ti ti-receipt-2 me-2"></i>Service Billing (Push to Folio)</h3>
                    <p class="text-muted">Post restaurant, laundry, or other miscellaneous charges directly to a guest's room bill.</p>
                </div>

                <!-- Step 1: Select Room -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3"><span class="badge bg-primary me-2">1</span> Select Occupied Room</h6>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="small text-muted fw-bold">Room Number / Search Guest</label>
                                <select class="form-select select2" id="folio_room_id">
                                    <option value="">-- Choose Occupied Room --</option>
                                    <!-- Populated by JS -->
                                </select>
                            </div>
                            <div class="col-md-7" id="guest_info_display" style="display:none;">
                                <div class="guest-search-result">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar avatar-md bg-soft-primary text-primary rounded-circle me-3" id="guest_avatar">G</div>
                                        <div>
                                            <h6 class="fw-bold mb-0" id="lbl_guest_name">Guest Name</h6>
                                            <small class="text-muted"><i class="ti ti-id me-1"></i>Stay ID: <span id="lbl_stay_id">#0</span> | <i class="ti ti-calendar me-1"></i>In: <span id="lbl_checkin">---</span></small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Select Service Category -->
                <h6 class="fw-bold mb-3"><span class="badge bg-primary me-2">2</span> Service Category</h6>
                <div class="row g-3">
                    <div class="col-md-4 col-sm-6">
                        <div class="card service-card shadow-sm active" onclick="selectCategory('Restaurant', this)">
                            <div class="card-body text-center p-4">
                                <div class="icon-box bg-food mx-auto"><i class="ti ti-tools-kitchen-2"></i></div>
                                <h6 class="fw-bold mb-0">Restaurant</h6>
                                <small class="text-muted">Food & Snacks</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="card service-card shadow-sm" onclick="selectCategory('Beverage', this)">
                            <div class="card-body text-center p-4">
                                <div class="icon-box bg-drink mx-auto"><i class="ti ti-bottle"></i></div>
                                <h6 class="fw-bold mb-0">Beverage</h6>
                                <small class="text-muted">Drinks & Mini Bar</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="card service-card shadow-sm" onclick="selectCategory('Laundry', this)">
                            <div class="card-body text-center p-4">
                                <div class="icon-box bg-laundry mx-auto"><i class="ti ti-shirt"></i></div>
                                <h6 class="fw-bold mb-0">Laundry</h6>
                                <small class="text-muted">Wash & Dry</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="card service-card shadow-sm" onclick="selectCategory('Spa', this)">
                            <div class="card-body text-center p-4">
                                <div class="icon-box bg-spa mx-auto"><i class="ti ti-massage"></i></div>
                                <h6 class="fw-bold mb-0">Spa & Wellness</h6>
                                <small class="text-muted">Massages & Beauty</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="card service-card shadow-sm" onclick="selectCategory('Miscellaneous', this)">
                            <div class="card-body text-center p-4">
                                <div class="icon-box bg-extra mx-auto"><i class="ti ti-dots"></i></div>
                                <h6 class="fw-bold mb-0">Miscellaneous</h6>
                                <small class="text-muted">Other Charges</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side: Order Summary -->
            <div class="col-lg-4">
                <div class="card border-0 shadow rounded-4 sticky-top" style="top: 20px;">
                    <div class="card-body">
                        <h5 class="fw-bold mb-4">Charge Summary</h5>
                        
                        <form id="service_billing_form">
                            <input type="hidden" name="BOOKING_ID" id="input_booking_id">
                            <input type="hidden" name="BOOKING_ROOM_ID" id="input_booking_room_id" value="0">
                            <input type="hidden" name="ROOM_ID" id="input_room_id" value="0">
                            <input type="hidden" name="CHARGE_TYPE" id="input_category" value="Restaurant">
                            <input type="hidden" name="ITEM_ID" id="input_item_id" value="0">
                            <input type="hidden" name="GODOWN_ID" id="input_godown_id" value="0">
                            
                            <!-- Inventory Item Search -->
                            <div class="mb-3">
                                <label class="small text-muted fw-bold mb-1"><i class="ti ti-package me-1"></i>Search Inventory Item <span class="text-muted fw-normal">(optional)</span></label>
                                <div class="position-relative">
                                    <input type="text" class="form-control" id="sb_item_search" placeholder="Type item name to search stock..." autocomplete="off">
                                    <div class="dropdown-menu w-100 shadow-lg" id="sb_item_results" style="max-height:200px; overflow-y:auto;"></div>
                                </div>
                                <div class="d-none mt-2 p-2 bg-soft-success rounded border border-success-subtle" id="sb_selected_item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span><i class="ti ti-package text-success me-1"></i> <strong id="sb_item_name">-</strong> <span class="badge bg-warning text-dark ms-1" style="font-size:10px" id="sb_item_stock">Stock: 0</span></span>
                                        <a href="javascript:void(0)" class="text-danger small" onclick="clearItemSelection()"><i class="ti ti-x"></i> Clear</a>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="small text-muted fw-bold mb-1">Description</label>
                                <input type="text" class="form-control" name="DESCRIPTION" id="service_desc" placeholder="e.g. Lunch Order, Laundry 5pcs...">
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <label class="small text-muted fw-bold mb-1">Unit Price (₹)</label>
                                    <input type="number" class="form-control fw-bold" name="UNIT_PRICE" id="service_amount" value="0" step="0.01">
                                </div>
                                <div class="col-6">
                                    <label class="small text-muted fw-bold mb-1">Quantity</label>
                                    <input type="number" class="form-control" name="QTY" id="service_qty" value="1" min="1">
                                </div>
                            </div>

                            <input type="hidden" name="TOTAL_AMOUNT" id="input_total_amount" value="0">

                            <div class="pricing-summary mb-4">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Rate</span>
                                    <span id="lbl_rate">₹0.00</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Qty</span>
                                    <span id="lbl_qty">1</span>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <h5 class="fw-bold mb-0">Total Charge</h5>
                                    <h5 class="fw-bold mb-0 text-primary" id="lbl_total">₹0.00</h5>
                                </div>
                            </div>

                            <div class="alert <?= $canPostServiceCharge ? "alert-info" : "alert-warning" ?> border-0 small mb-4">
                                <i class="ti <?= $canPostServiceCharge ? "ti-info-circle" : "ti-lock" ?> me-1"></i>
                                <?= $canPostServiceCharge ? "This charge will be automatically added to the guest's Final Bill (Folio)." : "Posting service charges is not enabled for your user permission." ?>
                            </div>

                            <?php if ($canPostServiceCharge): ?>
                            <button type="button" class="btn btn-primary w-100 py-3 fw-bold rounded-3 hvr-grow" id="btn_post_charge">
                                <i class="ti ti-send me-2"></i> POST TO ROOM FOLIO
                            </button>
                            <?php else: ?>
                            <button type="button" class="btn btn-light w-100 py-3 fw-bold rounded-3" id="btn_post_charge" disabled>
                                <i class="ti ti-lock me-2"></i> POSTING DISABLED
                            </button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>

<script>
    let occupiedRooms = [];
    let sbInventoryItems = [];
    let sbSearchTimer = null;
    const HOTEL_PERMISSIONS = <?= json_encode($hotel_permissions) ?>;
    const hotelCan = (area, action) => !!(HOTEL_PERMISSIONS[area] && HOTEL_PERMISSIONS[area][action]);
    const canPostServiceCharge = hotelCan('serviceBilling', 'create') && hotelCan('charges', 'create');

    function hotelPermissionDenied() {
        toastr.warning("You do not have permission for this hotel action.");
    }

    $(document).ready(function() {
        loadOccupiedRooms();
        
        // Live Price Update
        $('#service_amount, #service_qty').on('input', updatePricing);

        $('#btn_post_charge').on('click', postCharge);
        $('#service_billing_form :input').prop('disabled', !canPostServiceCharge);
        $('#folio_room_id').prop('disabled', false);

        // Inventory Item Search
        $('#sb_item_search').on('input', function() {
            const q = $(this).val().trim();
            clearTimeout(sbSearchTimer);
            if (q.length < 2) { $('#sb_item_results').removeClass('show').empty(); return; }
            sbSearchTimer = setTimeout(() => {
                $.ajax({
                    url: `/api/folio/load_inventory_items?q=${encodeURIComponent(q)}`,
                    type: "GET",
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': '<?= Session::getAppUserId() ?>',
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    success: (resp) => {
                        let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                        sbInventoryItems = json.RS || [];
                        let html = '';
                        sbInventoryItems.forEach((item, idx) => {
                            html += `<a class="dropdown-item py-2" href="javascript:void(0)" onclick="selectInventoryItem(${idx})">
                                <div class="d-flex justify-content-between">
                                    <strong>${item.ITEM_NAME}</strong>
                                    <span class="text-success fw-bold">₹${parseFloat(item.PRICE_WITHOUT_TAX_SU || 0).toFixed(2)}</span>
                                </div>
                                <small class="text-muted">Stock: ${item.CLOSING_STOCK || 0} ${item.UNIT || ''} | ${item.GODOWN_NAME || 'Default'}</small>
                            </a>`;
                        });
                        if (sbInventoryItems.length === 0) html = '<div class="dropdown-item text-muted small">No items found</div>';
                        $('#sb_item_results').html(html).addClass('show');
                    }
                });
            }, 300);
        });

        // Close dropdown on outside click
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#sb_item_search, #sb_item_results').length) {
                $('#sb_item_results').removeClass('show');
            }
        });
    });

    function selectInventoryItem(idx) {
        const item = sbInventoryItems[idx];
        if (!item) return;

        $('#input_item_id').val(item.ID || item.ITEM_ID || item.PRICING_ID);
        $('#input_godown_id').val(item.GODOWN_ID);
        $('#service_desc').val(item.ITEM_NAME);
        $('#service_amount').val(parseFloat(item.PRICE_WITHOUT_TAX_SU || 0).toFixed(2));
        $('#service_qty').val(1);

        // Show selected badge
        $('#sb_item_name').text(item.ITEM_NAME);
        $('#sb_item_stock').text('Stock: ' + (item.CLOSING_STOCK || 0));
        $('#sb_selected_item').removeClass('d-none');
        $('#sb_item_search').val('');
        $('#sb_item_results').removeClass('show').empty();

        updatePricing();
    }

    function clearItemSelection() {
        $('#input_item_id').val(0);
        $('#input_godown_id').val(0);
        $('#sb_selected_item').addClass('d-none');
        $('#service_desc').val('').focus();
        $('#service_amount').val(0);
        updatePricing();
    }

    function loadOccupiedRooms() {
        $.ajax({
            url: "/api/room_bookings",
            type: "POST",
            data: JSON.stringify({ length: 100, start: 0, FILTER_TYPE: 'occupied' }),
            contentType: "application/json",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getAppUserId() ?>',
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                if (json.data) {
                    occupiedRooms = json.data;
                    let select = $('#folio_room_id');
                    select.empty().append('<option value="">-- Choose Occupied Room --</option>');
                    
                    occupiedRooms.forEach(r => {
                        const bookingRoomId = r.CURRENT_BOOKING_ROOM_ID || r.ID;
                        if (!bookingRoomId) {
                            return;
                        }
                        const bookingCode = r.BOOKING_CODE ? ` (${r.BOOKING_CODE})` : '';
                        const stayDates = r.CHECK_IN_DATE && r.CHECK_OUT_DATE ? ` | ${r.CHECK_IN_DATE} to ${r.CHECK_OUT_DATE}` : '';
                        select.append(`<option value="${bookingRoomId}" data-booking-room-id="${bookingRoomId}" data-booking="${r.BOOKING_ID}" data-room-id="${r.ROOM_ID}" data-room="${r.ROOM_NUMBER}" data-name="${r.CUSTOMER_NAME}" data-checkin="${r.CHECK_IN_DATE}">Room ${r.ROOM_NUMBER} - ${r.CUSTOMER_NAME}${bookingCode}${stayDates}</option>`);
                    });

                    $('#folio_room_id').on('change', function() {
                        const selectedOption = $(this).find('option:selected');
                        const bookingRoomId = selectedOption.data('booking-room-id') || $(this).val();
                        const bookingId = selectedOption.data('booking');
                        const roomId = selectedOption.data('room-id');
                        if (bookingRoomId && bookingId) {
                            const room = occupiedRooms.find(r => String(r.CURRENT_BOOKING_ROOM_ID || r.ID) === String(bookingRoomId)) || {};
                            $('#input_booking_id').val(bookingId);
                            $('#input_booking_room_id').val(bookingRoomId);
                            $('#input_room_id').val(roomId || 0);
                            $('#lbl_guest_name').text(room.CUSTOMER_NAME || selectedOption.data('name') || '-');
                            $('#lbl_stay_id').text('#' + bookingId + ' / Stay #' + bookingRoomId);
                            $('#lbl_checkin').text(room.CHECK_IN_DATE || selectedOption.data('checkin') || '-');
                            $('#guest_avatar').text(String(room.CUSTOMER_NAME || selectedOption.data('name') || 'G').charAt(0));
                            $('#guest_info_display').fadeIn();
                        } else {
                            $('#input_booking_id').val('');
                            $('#input_booking_room_id').val(0);
                            $('#input_room_id').val(0);
                            $('#guest_info_display').hide();
                        }
                    });
                }
            }
        });
    }

    function selectCategory(cat, el) {
        $('.service-card').removeClass('active');
        $(el).addClass('active');
        $('#input_category').val(cat);
        $('#service_desc').attr('placeholder', `e.g. ${cat} Order...`);
    }

    function updatePricing() {
        const amt = parseFloat($('#service_amount').val()) || 0;
        const qty = parseInt($('#service_qty').val()) || 1;
        const total = amt * qty;
        
        $('#lbl_rate').text('₹' + amt.toLocaleString());
        $('#lbl_qty').text(qty);
        $('#lbl_total').text('₹' + total.toLocaleString('en-IN', {minimumFractionDigits: 2}));
        $('#input_total_amount').val(total.toFixed(2));
    }

    function postCharge() {
        if (!canPostServiceCharge) {
            return hotelPermissionDenied();
        }

        const bookingId = $('#input_booking_id').val();
        if (!bookingId) {
            toastr.error("Please select a room first.");
            return;
        }

        const amt = parseFloat($('#service_amount').val());
        if (amt <= 0) {
            toastr.error("Amount must be greater than zero.");
            return;
        }

        // Update total before submit
        updatePricing();

        const btn = $('#btn_post_charge');
        btn.prop('disabled', true).html('<i class="ti ti-loader animate-spin me-2"></i> POSTING...');

        $.ajax({
            url: "/api/folio/add_charge",
            type: "POST",
            data: $('#service_billing_form').serialize(),
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getAppUserId() ?>',
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                if (json.SUCCESS) {
                    toastr.success("Charge successfully posted to Folio!", "Success");
                    // Reset all fields but keep room selected
                    clearItemSelection();
                    $('#service_desc').val('');
                    $('#service_amount').val(0);
                    $('#service_qty').val(1);
                    updatePricing();
                } else {
                    toastr.error(json.MESSAGE || "Failed to post charge.");
                }
            },
            error: function() {
                toastr.error("API error occurred.");
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="ti ti-send me-2"></i> POST TO ROOM FOLIO');
            }
        });
    }
</script>

