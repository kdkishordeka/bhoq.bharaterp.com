<?php require view_path . "/global/head.php"; ?>
<?php
$baseUrl = (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on" ? "https" : "http") . "://" . $_SERVER["HTTP_HOST"];

$sections = array(
    array(
        "title" => "Authentication",
        "summary" => "The hotel APIs documented here use company authentication. Send the company application token and the ID of a user who has the permission listed for the endpoint.",
        "endpoints" => array(
            array(
                "method" => "ALL",
                "endpoint" => "Hotel API request headers",
                "purpose" => "Use the company ID for mid, the company user ID for uid, and the current Unix timestamp in milliseconds for request-on. Use WEB as the channel for browser requests.",
                "permission" => "Depends on endpoint",
                "sample" => "Authorization: Bearer YOUR_COMPANY_APP_TOKEN\nmid: YOUR_COMPANY_ID\nuid: YOUR_COMPANY_USER_ID\nchannel: WEB\nrequest-on: CURRENT_UNIX_TIME_MS",
                "response" => "{\n  \"SUCCESS\": -1,\n  \"MESSAGE\": \"UNAUTHORIZED\"\n}"
            )
        )
    ),
    array(
        "title" => "Rooms",
        "summary" => "Create room master data, list rooms, update availability and manage room status.",
        "endpoints" => array(
            array(
                "method" => "GET",
                "endpoint" => "/api/rooms/lists",
                "purpose" => "List active hotel rooms with current room/booking status.",
                "permission" => "Hotel room, reservation, allocation or dashboard read access",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": [\n    {\n      \"ID\": \"2\",\n      \"ROOM_NUMBER\": \"1235\",\n      \"TYPE\": \"AC_ROOM\",\n      \"CATEGORY\": \"STANDARD\",\n      \"BASE_RATE\": \"1000.00\",\n      \"STATUS\": \"Available\"\n    }\n  ],\n  \"DATE_FILTERED\": 0\n}",
                "notes" => array("Optionally pass check_in and check_out as YYYY-MM-DD query values. An invalid or incomplete range returns INVALID_DATE_RANGE. When editing, exclude_booking_id or exclude_booking_room_id can exclude the record being edited.")
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/rooms/check_availability",
                "purpose" => "Get room availability counts for a check-in and checkout date range.",
                "permission" => "Hotel room, reservation, allocation or dashboard read access",
                "sample" => "{\n  \"CHECK_IN\": \"2026-05-25\",\n  \"CHECK_OUT\": \"2026-05-27\",\n  \"ROOM_TYPE\": \"AC_ROOM\"\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"TOTAL\": 10,\n  \"BOOKED\": 4,\n  \"AVAILABLE\": 6\n}",
                "notes" => array("Accepts JSON or form fields. ROOM_TYPE is optional. For a room-level result, use /api/rooms/lists with the date range.")
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/rooms/getById/{room_id}",
                "purpose" => "Get one room record.",
                "permission" => "HOTEL_ROOMS read",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": {\n    \"ID\": \"2\",\n    \"ROOM_NUMBER\": \"1235\",\n    \"PAX\": \"2\",\n    \"MAX_OCCUPANCY\": \"2\",\n    \"HAS_AC\": \"1\",\n    \"HAS_WIFI\": \"1\"\n  }\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/rooms/save",
                "purpose" => "Create or update room master.",
                "permission" => "HOTEL_ROOMS create/update",
                "sample" => "{\n  \"ID\": 0,\n  \"ROOM_NUMBER\": \"203\",\n  \"ROOM_NAME\": \"203\",\n  \"TYPE\": \"AC_ROOM\",\n  \"CATEGORY\": \"DELUXE\",\n  \"FLOOR\": \"2\",\n  \"BASE_RATE\": 2500,\n  \"PAX\": 2,\n  \"MAX_OCCUPANCY\": 3,\n  \"EXTRA_BED_ALLOWED\": 1,\n  \"EXTRA_BED_CHARGE\": 700,\n  \"HAS_AC\": 1,\n  \"HAS_WIFI\": 1,\n  \"STATUS\": \"Available\"\n}",
                "response" => "{\n  \"SUCCESS\": 12,\n  \"MESSAGE\": \"Created\",\n  \"SUB_MESSAGE\": \"Room added successfully.\"\n}",
                "notes" => array("Accepts JSON or form fields. ROOM_NUMBER and BASE_RATE are required. Creation returns the room ID in SUCCESS. Updating an existing ID returns SUCCESS 1.")
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/rooms/delete/{room_id}",
                "purpose" => "Delete a room that has no existing room bookings.",
                "permission" => "HOTEL_ROOMS delete",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"Room deleted.\"\n}"
            )
        )
    ),
    array(
        "title" => "Guests",
        "summary" => "Create guests/customers and search guest records for booking.",
        "endpoints" => array(
            array(
                "method" => "POST",
                "endpoint" => "/api/customers",
                "purpose" => "Paginated guest list for DataTables. Send a JSON body.",
                "permission" => "Company API authentication",
                "sample" => "{\n  \"draw\": 1,\n  \"start\": 0,\n  \"length\": 25,\n  \"search\": { \"value\": \"amit\" }\n}",
                "response" => "{\n  \"draw\": 1,\n  \"recordsTotal\": 1,\n  \"recordsFiltered\": 1,\n  \"data\": [\n    {\n      \"ID\": \"10\",\n      \"FULL_NAME\": \"Amit Kumar\",\n      \"MOBILE_NUMBER\": \"9876543210\",\n      \"EMAIL\": \"amit@example.com\"\n    }\n  ]\n}"
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/customers/getById/{customer_id}",
                "purpose" => "Get one guest/customer.",
                "permission" => "Company API authentication",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": {\n    \"ID\": \"10\",\n    \"FULL_NAME\": \"Amit Kumar\",\n    \"MOBILE_NUMBER\": \"9876543210\",\n    \"LEDGER_ID\": \"45\"\n  }\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/customers/save",
                "purpose" => "Create or update a guest record with JSON or form fields.",
                "permission" => "Company API authentication",
                "sample" => "{\n  \"ID\": 0,\n  \"FULL_NAME\": \"Amit Kumar\",\n  \"MOBILE_NUMBER\": \"9876543210\",\n  \"EMAIL\": \"amit@example.com\",\n  \"ADDRESS_LINE1\": \"Park Street\",\n  \"CITY\": \"Kolkata\",\n  \"ID_TYPE\": \"Aadhaar\",\n  \"ID_NUMBER\": \"XXXX-XXXX-1111\"\n}",
                "response" => "{\n  \"SUCCESS\": 10,\n  \"MESSAGE\": \"Created\",\n  \"SUB_MESSAGE\": \"New customer added successfully.\"\n}"
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/bookings/searchcustomers/{keyword}",
                "purpose" => "Search guests by name or mobile. A search of at least two characters returns up to ten results.",
                "permission" => "Company API authentication",
                "sample" => "GET /api/bookings/searchcustomers/amit",
                "response" => "[\n  {\n    \"ID\": \"10\",\n    \"FULL_NAME\": \"Amit Kumar\",\n    \"MOBILE_NUMBER\": \"9876543210\"\n  }\n]"
            )
        )
    ),
    array(
        "title" => "Reservations",
        "summary" => "Advance reservations, direct walk-ins, booking lists, cancellation and no-show.",
        "endpoints" => array(
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/save",
                "purpose" => "Create or update an advance reservation. Accepts JSON or form fields. On creation, SUCCESS contains the new booking ID.",
                "permission" => "Hotel advance booking access",
                "sample" => "{\n  \"ID\": 0,\n  \"CUSTOMER_ID\": 10,\n  \"CUSTOMER_NAME\": \"Amit Kumar\",\n  \"BOOKING_SOURCE\": \"WalkIn\",\n  \"ROOM_ID\": \"2\",\n  \"CHECK_IN_DATE\": \"2026-05-25\",\n  \"CHECK_OUT_DATE\": \"2026-05-27\",\n  \"STATUS\": \"Reserved\",\n  \"TOTAL_PAX\": 2,\n  \"TOTAL_ROOMS\": 1,\n  \"BASE_AMOUNT\": 2000,\n  \"TOTAL_TAX\": 240,\n  \"TOTAL_AMOUNT\": 2240\n}",
                "response" => "{\n  \"SUCCESS\": 31,\n  \"MESSAGE\": \"Created\",\n  \"SUB_MESSAGE\": \"Booking created successfully.\"\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings",
                "purpose" => "Paginated reservation list. Send JSON with search.value and optional FILTER_TYPE (all, arrivals, overdue, settled, unpaid), status, from_date and to_date.",
                "permission" => "HOTEL_ADVANCE_BOOKINGS read",
                "sample" => "{\n  \"draw\": 1,\n  \"start\": 0,\n  \"length\": 25,\n  \"search\": {\"value\": \"BK\"},\n  \"FILTER_TYPE\": \"all\"\n}",
                "response" => "{\n  \"draw\": 1,\n  \"recordsTotal\": 1,\n  \"recordsFiltered\": 1,\n  \"data\": [\n    {\n      \"ID\": \"31\",\n      \"BOOKING_CODE\": \"BK1779400000\",\n      \"CUSTOMER_NAME\": \"Amit Kumar\",\n      \"STATUS\": \"Reserved\",\n      \"TOTAL_AMOUNT\": \"2240.00\"\n    }\n  ]\n}"
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/bookings/lists",
                "purpose" => "List all active booking records. SUCCESS is the row count, and no results return 0 with an empty RS array.",
                "permission" => "HOTEL_ADVANCE_BOOKINGS read",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MASSAGE\": \"TXN_SUCCESS\",\n  \"RS\": [{\"ID\": \"31\", \"BOOKING_CODE\": \"BK1779400000\", \"STATUS\": \"Reserved\"}]\n}"
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/bookings/load_booking",
                "purpose" => "List active reservations awaiting arrival, with allocated room count and current room details.",
                "permission" => "HOTEL_ADVANCE_BOOKINGS read",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MASSAGE\": \"TXN_SUCCESS\",\n  \"RS\": [{\"ID\": \"31\", \"ALLOCATED_ROOM_COUNT\": 1, \"CURRENT_BOOKING_ROOM_ID\": \"5\", \"CURRENT_ROOM_ID\": \"2\", \"CURRENT_ROOM_NUMBER\": \"1235\"}]\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/room_book_direct",
                "purpose" => "Check in a walk-in guest and create or link the customer and ledger. Send application/x-www-form-urlencoded, or multipart/form-data when including ID_PROOF_FILE.",
                "permission" => "HOTEL_DIRECT_BOOKINGS create",
                "sample" => "FULL_NAME=Ravi+Singh&MOBILE_NUMBER=9000000000&ROOM_ID=2&ROOM_NUMBER=1235&CHECK_IN_DATE=2026-05-22&CHECK_OUT_DATE=2026-05-23&PAX=2&BASE_RATE=1000&TOTAL_AMOUNT=1120&ADVANCE_PAID=400&PAYMENT_MODE=UPI",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"TXN_SUCCESS\",\n  \"SUB_MESSAGE\": \"Room booked successfully for walk-in customer!\",\n  \"BOOKING_ID\": 32,\n  \"ROOM_BOOKING_ID\": 6,\n  \"CUSTOMER_ID\": 10,\n  \"BOOKING_CODE\": \"BK1779400001\",\n  \"RS\": {\"ID\": \"6\", \"ROOM_ID\": \"2\", \"STATUS\": \"Occupied\"}\n}",
                "notes" => array(
                    "A positive ADVANCE_PAID creates a folio payment and an Accounts receipt in the same transaction as check-in.",
                    "For Cash payments with no default cash ledger, the sole eligible cash ledger is selected automatically.",
                    "When ADVANCE_RECEIPT_FAILED returns RS.REASON = RECEIVING_LEDGER_REQUIRED, select an account from RS.LEDGERS and resubmit with its ID in RECEIVING_LEDGER_ID. This selects the account for the current receipt."
                )
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/Delete_reservation",
                "purpose" => "Cancel a reservation with a reason and release linked rooms. Send application/x-www-form-urlencoded.",
                "permission" => "Hotel cancellation access",
                "sample" => "BOOKING_ID=31&CANCEL_REASON=Guest+requested+cancellation",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MASSAGE\": \"STATUS_UPDATED_SUCCESSFULLY\",\n  \"SUB_MESSAGE\": \"Reservation cancelled and linked rooms released.\",\n  \"RS\": {\"BOOKING_ID\": \"31\", \"RELEASED_ROOMS\": 1}\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/MarkNoShow",
                "purpose" => "Mark a reservation as no-show. Send application/x-www-form-urlencoded with a reason. NO_SHOW_POLICY can be no_charge, keep_advance, one_night or manual. Send NO_SHOW_AMOUNT for a manual charge.",
                "permission" => "Hotel no-show access",
                "sample" => "BOOKING_ID=31&NO_SHOW_REASON=Guest+did+not+arrive",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MASSAGE\": \"NO_SHOW_MARKED\",\n  \"MESSAGE\": \"No-show marked and linked rooms released.\",\n  \"RS\": {\"BOOKING_ID\": 31, \"RELEASED_ROOMS\": 1, \"NO_SHOW_POLICY\": \"no_charge\", \"NO_SHOW_CHARGE_ID\": 0, \"NO_SHOW_CHARGE_AMOUNT\": 0}\n}"
            )
        )
    ),
    array(
        "title" => "Room Stays and Checkout",
        "summary" => "Room allocation, check-in, checkout, room shift and monthly planner APIs.",
        "endpoints" => array(
            array(
                "method" => "POST",
                "endpoint" => "/api/room_bookings",
                "purpose" => "Paginated room stay list. Send JSON with FILTER_TYPE (all, occupied, checkout_today, overdue, unpaid) and optional search.value.",
                "permission" => "HOTEL_ROOM_ALLOCATIONS read",
                "sample" => "{\n  \"draw\": 1,\n  \"start\": 0,\n  \"length\": 25,\n  \"FILTER_TYPE\": \"occupied\"\n}",
                "response" => "{\n  \"draw\": 1,\n  \"recordsTotal\": 1,\n  \"recordsFiltered\": 1,\n  \"data\": [\n    {\n      \"ID\": \"5\",\n      \"BOOKING_ID\": \"31\",\n      \"ROOM_ID\": \"2\",\n      \"ROOM_NUMBER\": \"1235\",\n      \"CUSTOMER_NAME\": \"Amit Kumar\",\n      \"STATUS\": \"CheckedIn\"\n    }\n  ]\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/room_bookings/save",
                "purpose" => "Create or update room allocation or stay details. Accepts JSON or form fields. Use ChangeStatus to complete checkout.",
                "permission" => "HOTEL_ROOM_ALLOCATIONS create/update",
                "sample" => "{\n  \"ID\": 5,\n  \"BOOKING_ID\": 31,\n  \"ROOM_ID\": 2,\n  \"CUSTOMER_ID\": 10,\n  \"CHECK_IN_DATE\": \"2026-05-25\",\n  \"CHECK_OUT_DATE\": \"2026-05-27\",\n  \"STATUS\": \"CheckedIn\",\n  \"BASE_RATE\": 1000,\n  \"TOTAL_AMOUNT\": 2240\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"Updated\",\n  \"SUB_MESSAGE\": \"Booking updated successfully.\"\n}"
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/room_bookings/getById/{booking_room_id}",
                "purpose" => "Look up a room stay by HOTEL_BOOKING_ROOMS.ID. Returns SUCCESS 0 and RS null when the stay is absent.",
                "permission" => "HOTEL_ROOM_ALLOCATIONS read",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": {\"ID\": \"5\", \"BOOKING_ID\": \"31\", \"ROOM_ID\": \"2\", \"GUEST_NAME\": \"Amit Kumar\", \"STATUS\": \"CheckedIn\"}\n}"
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/bookings/load_checkout",
                "purpose" => "List room stays with a planned checkout date today. SUCCESS is the number of returned rows.",
                "permission" => "HOTEL_CHECKIN_CHECKOUT read",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MASSAGE\": \"TXN_SUCCESS\",\n  \"RS\": [{\"BOOKING_ID\": \"31\", \"ROOM_ID\": \"2\", \"CHECK_OUT_DATE\": \"2026-05-27\"}]\n}"
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/room_bookings/pending_occupied",
                "purpose" => "List occupied stays past their planned checkout date. BOOKING_ROOM_ID identifies the individual stay.",
                "permission" => "HOTEL_DASHBOARD read",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": [{\"BOOKING_ROOM_ID\": \"5\", \"BOOKING_ID\": \"31\", \"ROOM_ID\": \"2\", \"ROOM_NUMBER\": \"1235\", \"CHECK_OUT_DATE\": \"2026-05-27\"}]\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/ChangeStatus",
                "purpose" => "Check in or check out a stay. Send application/x-www-form-urlencoded with ACTION=CHECKIN or ACTION=CHECKOUT. Checkout requires a settled balance. Optional EARLY_CHECKOUT_POLICY is actual, full or manual. For manual, send EARLY_CHECKOUT_MANUAL_AMOUNT. For overdue checkout, send PENDING_BOOKING_ROOM_ID with ACTION=CHECKOUT. Check RS.SALE_VOUCHER_ID for the final invoice reference. A value of 0 means no voucher was generated.",
                "permission" => "Hotel check-in/checkout access. Overdue checkout also checks HOTEL_CHECKIN_CHECKOUT update and HOTEL_INVOICE read.",
                "sample" => "BOOKING_ID=31&ROOM_ID=2&ACTION=CHECKOUT&EARLY_CHECKOUT_POLICY=actual",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MASSAGE\": \"STATUS_UPDATED_SUCCESSFULLY\",\n  \"RS\": {\n    \"BOOKING_ID\": \"31\",\n    \"ROOM_ID\": \"2\",\n    \"NEW_STATUS\": \"CheckedOut\",\n    \"SALE_VOUCHER_ID\": 101\n  }\n}"
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/room_bookings/shift_targets/{booking_room_id}",
                "purpose" => "Find replacement rooms available for an in-house stay before its planned checkout date. If no room is eligible, RS is empty and MESSAGE explains why.",
                "permission" => "HOTEL_ROOM_SHIFT create",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": [{\"ID\": \"3\", \"ROOM_NUMBER\": \"1236\", \"BASE_RATE\": \"1000.00\"}]\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/room_bookings/change_room",
                "purpose" => "Shift an in-house guest to an eligible replacement room. Send JSON or form fields. SHIFT_RATE_MODE defaults to same. Use room for the new room rate or manual with SHIFT_BASE_RATE.",
                "permission" => "HOTEL_ROOM_SHIFT create",
                "sample" => "{\n  \"BOOKING_ROOM_ID\": 5,\n  \"NEW_ROOM_ID\": 3,\n  \"SHIFT_REASON\": \"Guest requested another room\",\n  \"SHIFT_RATE_MODE\": \"same\"\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"Guest successfully shifted to Room 1236\",\n  \"BOOKING_ID\": 31,\n  \"OLD_BOOKING_ROOM_ID\": 5,\n  \"NEW_BOOKING_ROOM_ID\": 6,\n  \"OLD_ROOM_ID\": 2,\n  \"OLD_ROOM_STATUS\": \"Dirty\",\n  \"NEW_ROOM_ID\": 3,\n  \"NEW_ROOM_STATUS\": \"Occupied\",\n  \"SHIFT_RATE_MODE\": \"same\",\n  \"NEW_BASE_RATE\": 1000\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/booking_extend_stay",
                "purpose" => "Extend checkout for an active stay. Send application/x-www-form-urlencoded. The endpoint checks room conflicts and recalculates stay nights and totals.",
                "permission" => "Hotel check-in/checkout access",
                "sample" => "BOOKING_ID=31&CHECK_OUT_DATE=2026-05-30",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MASSAGE\": \"STAY_EXTENDED_SUCCESSFULLY\",\n  \"MESSAGE\": \"Stay extended successfully.\",\n  \"RS\": {\n    \"BOOKING_ID\": 31,\n    \"NEW_CHECK_OUT\": \"2026-05-30\",\n    \"STAY_NIGHTS\": 5,\n    \"TOTAL_AMOUNT\": 5600,\n    \"ADVANCE_PAID\": 2000,\n    \"BALANCE_AMOUNT\": 3600\n  }\n}"
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/room_bookings/get_monthly_bookings?month=5&year=2026",
                "purpose" => "Monthly planner data with rooms, bookings and stats.",
                "permission" => "HOTEL_DASHBOARD read",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": {\n    \"rooms\": [],\n    \"bookings\": [],\n    \"period\": {\"start\": \"2026-05-01\", \"end\": \"2026-05-31\"},\n    \"stats\": {\n      \"TOTAL_ROOMS\": 0,\n      \"ACTIVE_BOOKINGS\": 0,\n      \"OCCUPIED_ROOMS\": 0,\n      \"AVAILABLE_ROOMS\": 0,\n      \"ARRIVALS\": 0,\n      \"CHECKOUTS\": 0,\n      \"ROOM_NIGHTS\": 0,\n      \"OCCUPANCY_PERC\": 0,\n      \"PENDING_AMOUNT\": 0\n    }\n  }\n}"
            )
        )
    ),
    array(
        "title" => "Folio, Payments and Service Billing",
        "summary" => "Use the parent booking ID for folio calls. Charge, payment and refund requests accept JSON or form data. Void requests require form data.",
        "endpoints" => array(
            array(
                "method" => "GET",
                "endpoint" => "/api/folio/get/{booking_id}",
                "purpose" => "Get the folio for a booking, including its room stays, charges, payments, invoice and recalculated totals.",
                "permission" => "HOTEL_FOLIO read",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": {\n    \"BOOKING\": { \"ID\": \"31\", \"CUSTOMER_NAME\": \"Sample Guest\" },\n    \"ROOMS\": [],\n    \"CHARGES\": [],\n    \"PAYMENTS\": [],\n    \"INVOICE\": { \"VCH_NO\": \"2026/101\" },\n    \"SUMMARY\": {\n      \"TOTAL_CHARGES\": 2240,\n      \"TOTAL_PAID\": 2240,\n      \"BALANCE\": 0,\n      \"OVERPAID\": 0,\n      \"PAYMENT_STATUS\": \"Paid\"\n    }\n  }\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/folio/add_charge",
                "purpose" => "Add a charge to the folio. BOOKING_ID and TOTAL_AMOUNT are required. A non-room-rent charge can deduct stock when it references an inventory item and warehouse with a matching stock record.",
                "permission" => "HOTEL_FOLIO_CHARGES create",
                "sample" => "{\n  \"BOOKING_ID\": 31,\n  \"ROOM_ID\": 2,\n  \"CHARGE_TYPE\": \"Restaurant\",\n  \"DESCRIPTION\": \"Dinner\",\n  \"ITEM_ID\": 100,\n  \"PRICING_ID\": 250,\n  \"GODOWN_ID\": 1,\n  \"QTY\": 2,\n  \"UNIT_PRICE\": 300,\n  \"TAX_PERCENT\": 5,\n  \"TAX_AMOUNT\": 30,\n  \"TOTAL_AMOUNT\": 630\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"Charge Added\"\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/folio/add_payment",
                "purpose" => "Record a positive payment AMOUNT against the booking. The system also attempts to post the linked accounting receipt.",
                "permission" => "HOTEL_FOLIO_PAYMENTS create",
                "sample" => "{\n  \"BOOKING_ID\": 31,\n  \"PAYMENT_DATE\": \"2026-05-22\",\n  \"PAYMENT_MODE\": \"UPI\",\n  \"AMOUNT\": 2240,\n  \"REFERENCE_NO\": \"UPI123456\",\n  \"NOTES\": \"Advance payment\"\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"Payment Added\"\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/folio/add_refund",
                "purpose" => "Record a positive refund AMOUNT up to the folio's overpayment. The refund reduces paid totals and the system attempts to post the linked accounting payment.",
                "permission" => "HOTEL_FOLIO_REFUNDS create",
                "sample" => "{\n  \"BOOKING_ID\": 31,\n  \"PAYMENT_DATE\": \"2026-05-22\",\n  \"PAYMENT_MODE\": \"CASH\",\n  \"AMOUNT\": 500,\n  \"REFERENCE_NO\": \"RF-1\",\n  \"NOTES\": \"Refund excess payment\"\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"Refund recorded\"\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/folio/void_charge",
                "purpose" => "Void a charge and reverse stock where available.",
                "permission" => "HOTEL_FOLIO_VOID create",
                "sample" => "Content-Type: application/x-www-form-urlencoded\n\nCHARGE_ID=88",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"Charge voided\"\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/folio/void_payment",
                "purpose" => "Void payment/refund and deactivate linked accounting voucher.",
                "permission" => "HOTEL_FOLIO_VOID create",
                "sample" => "Content-Type: application/x-www-form-urlencoded\n\nPAYMENT_ID=52",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"Payment voided and accounting reversed\"\n}"
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/folio/load_inventory_items?q=tea",
                "purpose" => "Search inventory item names using the q query parameter. SUCCESS is the number of matching rows.",
                "permission" => "HOTEL_SERVICE_BILLING read",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MASSAGE\": \"TXN_SUCCESS\",\n  \"RS\": [\n    {\n      \"ID\": \"250\",\n      \"INV_ID\": \"100\",\n      \"ITEM_NAME\": \"Tea\",\n      \"GODOWN_ID\": \"1\",\n      \"CLOSING_STOCK\": \"40\",\n      \"PRICE_WITHOUT_TAX_SU\": \"20.00\"\n    }\n  ]\n}"
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/folio/load_godown_list",
                "purpose" => "List active inventory warehouses for service billing. SUCCESS is the number of returned rows.",
                "permission" => "HOTEL_SERVICE_BILLING read",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MASSAGE\": \"TXN_SUCCESS\",\n  \"RS\": [{ \"ID\": \"1\", \"IS_ACTIVE\": \"1\" }]\n}"
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/folio/get_daily_collections?date=2026-05-22",
                "purpose" => "List non-void folio payments and refunds for a date and total them by payment mode. The date defaults to the current server date when omitted.",
                "permission" => "HOTEL_COLLECTION_REPORT read",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"DATE\": \"2026-05-22\",\n  \"RS\": [],\n  \"SUMMARY\": { \"CASH\": 0, \"CARD\": 0, \"UPI\": 0, \"ONLINE\": 0, \"OTHER\": 0, \"TOTAL\": 0 }\n}"
            )
        )
    ),
    array(
        "title" => "Night Audit and Reports",
        "summary" => "Post room rent through night audit, then query reports. The /api/bookings report requests in this section use JSON bodies. Response examples show selected fields.",
        "endpoints" => array(
            array(
                "method" => "POST",
                "endpoint" => "/api/folio/autoPostRoomCharges",
                "purpose" => "Run night audit and post room rent for active checked-in stays.",
                "permission" => "HOTEL_NIGHT_AUDIT create",
                "sample" => "AUDIT_DATE=2026-05-22",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"Night Audit Complete\",\n  \"AUDIT_DATE\": \"2026-05-22\",\n  \"CHARGES_POSTED\": 3\n}",
                "notes" => array("Send AUDIT_DATE as a form field in YYYY-MM-DD format. Omit it to use the current server date. Future dates are rejected.")
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/invoice_register",
                "purpose" => "Hotel final invoice register.",
                "permission" => "Company API authentication",
                "sample" => "{\n  \"from_date\": \"2026-05-01\",\n  \"to_date\": \"2026-05-31\",\n  \"draw\": 1,\n  \"start\": 0,\n  \"length\": 25\n}",
                "response" => "{\n  \"draw\": 1,\n  \"recordsTotal\": 1,\n  \"recordsFiltered\": 1,\n  \"data\": [\n    {\n      \"SALE_VOUCHER_ID\": \"101\",\n      \"VCH_NO\": \"2026/101\",\n      \"BOOKING_CODE\": \"BK1779400000\",\n      \"CUSTOMER_NAME\": \"Amit Kumar\",\n      \"INVOICE_TOTAL\": \"2240.00\"\n    }\n  ],\n  \"SUMMARY\": {\n    \"invoice_count\": 1,\n    \"invoice_total\": 2240\n  }\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/collection_report",
                "purpose" => "Payment mode wise collection and refund report.",
                "permission" => "Company API authentication",
                "sample" => "{\n  \"from_date\": \"2026-05-01\",\n  \"to_date\": \"2026-05-31\",\n  \"payment_mode\": \"CASH\"\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": [\n    {\n      \"ID\": \"101\",\n      \"BOOKING_ID\": \"31\",\n      \"PAYMENT_DATE_DISPLAY\": \"2026-05-22\",\n      \"PAYMENT_MODE\": \"CASH\",\n      \"AMOUNT\": \"2240.00\",\n      \"CUSTOMER_NAME\": \"Amit Kumar\",\n      \"ROOM_NUMBERS\": \"1235\"\n    }\n  ],\n  \"MODE_SUMMARY\": [\n    {\n      \"PAYMENT_MODE\": \"CASH\",\n      \"PAYMENT_COUNT\": 1,\n      \"RECEIVED_TOTAL\": \"2240.00\",\n      \"REFUND_TOTAL\": \"0.00\",\n      \"NET_TOTAL\": \"2240.00\"\n    }\n  ],\n  \"SUMMARY\": {\n    \"payment_count\": 1,\n    \"received_total\": 2240,\n    \"refund_total\": 0,\n    \"net_total\": 2240,\n    \"cash_total\": 2240,\n    \"bank_total\": 0\n  }\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/cancellation_report",
                "purpose" => "Cancellation and No-Show report with reason breakdown and financial loss metrics.",
                "permission" => "Company API authentication",
                "sample" => "{\n  \"from_date\": \"2026-05-01\",\n  \"to_date\": \"2026-05-31\",\n  \"status\": \"Cancelled\"\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": [\n    {\n      \"BOOKING_ID\": \"31\",\n      \"BOOKING_CODE\": \"BK1779400000\",\n      \"EVENT_TYPE\": \"Cancelled\",\n      \"EVENT_DATE\": \"2026-05-20\",\n      \"CUSTOMER_NAME\": \"Amit Kumar\",\n      \"REASON\": \"Guest requested cancellation\",\n      \"EXPECTED_VALUE\": 2240,\n      \"NET_COLLECTION\": 0,\n      \"LOST_VALUE\": 2240\n    }\n  ],\n  \"REASON_SUMMARY\": [\n    {\n      \"REASON\": \"Guest requested cancellation\",\n      \"EVENT_COUNT\": 1,\n      \"LOST_VALUE\": 2240\n    }\n  ],\n  \"SUMMARY\": {\n    \"total_count\": 1,\n    \"cancelled_count\": 1,\n    \"no_show_count\": 0,\n    \"expected_value\": 2240,\n    \"net_collection\": 0,\n    \"lost_value\": 2240,\n    \"no_show_charge_total\": 0\n  }\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/pending_payment_report",
                "purpose" => "Outstanding hotel bookings and dues.",
                "permission" => "Company API authentication",
                "sample" => "{\n  \"from_date\": \"2026-05-01\",\n  \"to_date\": \"2026-05-31\",\n  \"status_group\": \"inhouse\"\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": [\n    {\n      \"BOOKING_ID\": \"31\",\n      \"CUSTOMER_NAME\": \"Amit Kumar\",\n      \"BALANCE_AMOUNT\": \"500.00\"\n    }\n  ]\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/occupancy_report",
                "purpose" => "Occupancy report.",
                "permission" => "Company API authentication",
                "sample" => "{\n  \"from_date\": \"2026-05-01\",\n  \"to_date\": \"2026-05-31\"\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": [\n    {\n      \"REPORT_DATE\": \"2026-05-01\",\n      \"TOTAL_ROOMS\": 10,\n      \"OCCUPIED_ROOMS\": 4\n    }\n  ],\n  \"SUMMARY\": {\n    \"total_room_nights\": 310,\n    \"occupied_room_nights\": 120,\n    \"occupancy_percent\": 38.71\n  }\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/room_revenue_report",
                "purpose" => "Room-wise revenue report.",
                "permission" => "Company API authentication",
                "sample" => "{\n  \"from_date\": \"2026-05-01\",\n  \"to_date\": \"2026-05-31\"\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": [\n    {\n      \"ROOM_NUMBER\": \"1235\",\n      \"SOLD_ROOM_NIGHTS\": 2,\n      \"ROOM_REVENUE\": 2240\n    }\n  ],\n  \"SUMMARY\": {\n    \"room_revenue\": 2240\n  }\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/source_report",
                "purpose" => "Summarize bookings, revenue and cancellations by booking source. The date range filters check-in dates.",
                "permission" => "Company API authentication",
                "sample" => "{\n  \"from_date\": \"2026-05-01\",\n  \"to_date\": \"2026-05-31\"\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": [\n    {\n      \"BOOKING_SOURCE\": \"Walk-in\",\n      \"BOOKING_COUNT\": 1,\n      \"CANCEL_RATE\": 0\n    }\n  ],\n  \"SUMMARY\": {\n    \"source_count\": 1,\n    \"booking_count\": 1\n  }\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/guest_ledger_report",
                "purpose" => "Summarize booking value, collections, refunds and balances per guest.",
                "permission" => "Company API authentication",
                "sample" => "{\n  \"from_date\": \"2026-05-01\",\n  \"to_date\": \"2026-05-31\",\n  \"balance_mode\": \"due\"\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": [\n    {\n      \"CUSTOMER_NAME\": \"Sample Guest\",\n      \"BOOKING_VALUE\": 2240,\n      \"DUE_TOTAL\": 500\n    }\n  ],\n  \"SUMMARY\": {\n    \"guest_count\": 1,\n    \"due_total\": 500\n  }\n}",
                "notes" => array("Optional search_text filters guests. Supported balance_mode values are all, due, paid and overpaid.")
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/bookings/housekeeping_report",
                "purpose" => "Report room status, cleaning priorities and cleaning totals.",
                "permission" => "Company API authentication",
                "sample" => "{\n  \"needs_only\": 1\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": [\n    {\n      \"ROOM_NUMBER\": \"1235\",\n      \"STATUS\": \"Dirty\",\n      \"NEEDS_CLEANING\": 1,\n      \"HOUSEKEEPING_PRIORITY\": \"High\"\n    }\n  ],\n  \"STATUS_SUMMARY\": [{\"STATUS\": \"Dirty\", \"ROOM_COUNT\": 1}],\n  \"SUMMARY\": {\n    \"needs_cleaning_count\": 1\n  }\n}",
                "notes" => array("Optional status and floor filters narrow the list. Use needs_only=1 for rooms that are Dirty or CheckedOut.")
            )
        )
    ),
    array(
        "title" => "Room Service and KOT",
        "summary" => "Track each kitchen order from the Room Stays screen and post served orders to the guest folio.",
        "endpoints" => array(
            array(
                "method" => "GET",
                "endpoint" => "/api/room_bookings/room_service_orders/{booking_room_id}",
                "purpose" => "List the kitchen status and room-bill posting status of each KOT for one stay. Use the room stay ID from the Room Stays list.",
                "permission" => "HOTEL_ROOM_ALLOCATIONS read",
                "sample" => "GET /api/room_bookings/room_service_orders/5",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": [\n    {\n      \"KOT_NUMBER\": \"KOT-104\",\n      \"KITCHEN_STATUS\": \"READY\",\n      \"BILL_STATUS\": \"NOT_POSTED\"\n    }\n  ]\n}",
                "notes" => array(
                    "Kitchen states are SENT_TO_KITCHEN, PREPARING, READY, SERVED, CANCELLED and UNKNOWN.",
                    "Bill states are NOT_POSTED, POSTED, VOIDED and UNAVAILABLE. POSTED confirms an active folio charge.",
                    "RS is empty for a stay with no KOTs. HTTP 400 means ROOM_STAY_REQUIRED, 404 means ROOM_STAY_NOT_FOUND and 503 means ROOM_SERVICE_UNAVAILABLE."
                )
            ),
            array(
                "method" => "GET",
                "endpoint" => "/api/hotel_food_order/lists",
                "purpose" => "List active hotel food orders and their linked KOTs. Optionally filter by the booking room ID.",
                "permission" => "HOTEL_FOOD_ORDERING read",
                "sample" => "GET /api/hotel_food_order/lists?booking_room_id=5",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"TXN_SUCCESS\",\n  \"RS\": [\n    {\n      \"BOOKING_ROOM_ID\": 5,\n      \"KOT_MASTER_ID\": 104,\n      \"VCH_NO\": \"KOT-104\",\n      \"STATUS\": \"OPEN\",\n      \"KOT_STATUS\": \"UNBILLED\"\n    }\n  ]\n}",
                "notes" => array("KOT_STATUS is the voucher status. Use room_service_orders for the live kitchen status and effective folio posting status.")
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/hotel_food_order/mark_served",
                "purpose" => "Mark the hotel food order as served before posting it to the folio.",
                "permission" => "HOTEL_FOOD_ORDERING update",
                "sample" => "{\n  \"KOT_MASTER_ID\": 104\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"MARKED_SERVED\",\n  \"RS\": {\n    \"KOT_MASTER_ID\": 104,\n    \"STATUS\": \"SERVED\"\n  }\n}",
                "notes" => array("Accepts JSON or form fields. An order already posted returns ALREADY_POSTED.")
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/hotel_food_order/post_to_folio",
                "purpose" => "Post a served KOT to the active stay as a FOOD_KOT charge.",
                "permission" => "HOTEL_FOOD_ORDERING update and HOTEL_FOLIO_CHARGES create",
                "sample" => "{\n  \"KOT_MASTER_ID\": 104\n}",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"FOLIO_POSTED\",\n  \"RS\": {\n    \"KOT_MASTER_ID\": 104,\n    \"STATUS\": \"POSTED\",\n    \"FOLIO_CHARGE_ID\": 88\n  }\n}",
                "notes" => array("Accepts JSON or form fields. Repeating a successful post returns ALREADY_POSTED with the existing charge ID.")
            )
        )
    ),
    array(
        "title" => "Housekeeping",
        "summary" => "Find rooms that need cleaning and update their housekeeping status.",
        "endpoints" => array(
            array(
                "method" => "GET",
                "endpoint" => "/api/housekeeping",
                "purpose" => "List rooms with a Dirty or CheckedOut status.",
                "permission" => "HOTEL_HOUSEKEEPING read",
                "sample" => "",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"RS\": [\n    {\n      \"ID\": 2,\n      \"ROOM_NUMBER\": \"1235\",\n      \"STATUS\": \"Dirty\",\n      \"LAST_CLEANED_AT\": \"2026-05-22 14:15:00\"\n    }\n  ]\n}"
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/housekeeping/mark_clean",
                "purpose" => "Record cleaning and make the room available, preserving a current Reserved or Booked status.",
                "permission" => "HOTEL_HOUSEKEEPING update",
                "sample" => "ROOM_ID=2&NOTES=Cleaning+complete",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"Room marked as Available\"\n}",
                "notes" => array("Send form fields with the room master ID. NOTES is optional. Rooms with an in-house guest cannot be marked clean.")
            ),
            array(
                "method" => "POST",
                "endpoint" => "/api/housekeeping/set_status",
                "purpose" => "Set a room to Dirty or Available. Setting Available records cleaning and preserves a current reservation.",
                "permission" => "HOTEL_HOUSEKEEPING update",
                "sample" => "ROOM_ID=2&STATUS=Dirty&NOTES=Needs+linen+change",
                "response" => "{\n  \"SUCCESS\": 1,\n  \"MESSAGE\": \"Room status updated to Dirty\"\n}",
                "notes" => array("Send form fields. NOTES is optional. Checkout, cancellation or a room move is required before changing the housekeeping status of an occupied room.")
            )
        )
    )
);

function hotel_api_doc_badge($method) {
    $method = strtoupper($method);
    $class = "secondary";
    if ($method === "GET")
        $class = "success";
    if ($method === "POST")
        $class = "primary";
    if ($method === "DELETE")
        $class = "danger";
    return '<span class="badge bg-' . $class . '">' . htmlspecialchars($method) . '</span>';
}
?>

<style>
    .api-doc-shell { background: #f6f8fb; min-height: 100vh; }
    .api-doc-hero { background: #111827; color: #fff; padding: 34px 0; }
    .api-doc-hero h2 { font-weight: 800; margin: 0; }
    .api-doc-hero p { color: #cbd5e1; max-width: 900px; margin: 10px 0 0; }
    .api-doc-layout { display: grid; grid-template-columns: 260px minmax(0, 1fr); gap: 18px; padding: 22px 0; }
    .api-doc-nav { position: sticky; top: 16px; align-self: start; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px; }
    .api-doc-nav a { display: block; padding: 9px 10px; color: #334155; border-radius: 6px; font-weight: 600; }
    .api-doc-nav a:hover { background: #eef2ff; color: #1d4ed8; }
    .api-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 16px; overflow: hidden; }
    .api-card-head { padding: 18px 20px; border-bottom: 1px solid #e5e7eb; }
    .api-card-head h4 { margin: 0 0 6px; font-weight: 800; color: #111827; }
    .api-card-head p { margin: 0; color: #64748b; }
    .endpoint-row { padding: 18px 20px; border-bottom: 1px solid #eef2f7; }
    .endpoint-row:last-child { border-bottom: none; }
    .endpoint-title { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 8px; }
    .endpoint-path { font-family: Consolas, monospace; font-weight: 700; color: #0f172a; background: #f1f5f9; border-radius: 6px; padding: 5px 8px; max-width: 100%; overflow-wrap: anywhere; }
    .endpoint-purpose { color: #475569; margin-bottom: 10px; }
    .endpoint-meta { color: #64748b; font-size: 12px; margin-bottom: 12px; }
    .endpoint-notes { color: #475569; padding-inline-start: 20px; margin-bottom: 12px; }
    .code-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .code-block { background: #0f172a; color: #e2e8f0; border-radius: 8px; overflow: hidden; }
    .code-block strong { display: block; padding: 9px 12px; background: #1e293b; color: #fff; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
    .code-block pre { margin: 0; padding: 12px; color: #e2e8f0; white-space: pre-wrap; overflow-wrap: anywhere; font-size: 12px; line-height: 1.55; }
    .api-note { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 8px; padding: 14px 16px; margin-bottom: 16px; }
    @media (max-width: 991px) {
        .api-doc-layout { grid-template-columns: 1fr; }
        .api-doc-nav { position: static; }
        .code-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="api-doc-shell">
    <div class="api-doc-hero">
        <div class="container-fluid">
            <h2>Hotel API Documentation</h2>
            <p>Hotel integration reference for rooms, reservations, room stays, folio billing, room service, housekeeping and reports.</p>
            <div class="mt-3">
                <span class="badge bg-light text-dark me-2">Base URL: <?= htmlspecialchars($baseUrl) ?></span>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="api-doc-layout">
            <nav class="api-doc-nav" aria-label="API documentation sections">
                <strong class="d-block mb-2 px-2">Sections</strong>
<?php foreach ($sections as $idx => $section): ?>
                    <a href="#section_<?= $idx ?>"><?= htmlspecialchars($section["title"]) ?></a>
<?php endforeach; ?>
            </nav>

            <main>
                <div class="api-note">
                    <p class="mb-2">Use <code>/api/bookings/ChangeStatus</code> for final checkout and SALE voucher creation. Use <code>/api/room_bookings/save</code> to update a room stay.</p>
                    <p class="mb-0">Follow each endpoint’s request format. For form requests, send the shown fields as <code>application/x-www-form-urlencoded</code> or <code>multipart/form-data</code>. Use <code>application/json</code> where the endpoint accepts JSON.</p>
                </div>

<?php foreach ($sections as $idx => $section): ?>
                    <section class="api-card" id="section_<?= $idx ?>">
                        <div class="api-card-head">
                            <h4><?= htmlspecialchars($section["title"]) ?></h4>
                            <p><?= htmlspecialchars($section["summary"]) ?></p>
                        </div>

                                <?php foreach ($section["endpoints"] as $api): ?>
                            <div class="endpoint-row">
                                <div class="endpoint-title">
        <?= hotel_api_doc_badge($api["method"]) ?>
                                    <span class="endpoint-path"><?= htmlspecialchars($api["endpoint"]) ?></span>
                                </div>
                                <div class="endpoint-purpose"><?= htmlspecialchars($api["purpose"]) ?></div>
                                <div class="endpoint-meta">Permission: <?= htmlspecialchars($api["permission"]) ?></div>
                                <?php if (!empty($api["notes"])): ?>
                                    <ul class="endpoint-notes">
                                        <?php foreach ($api["notes"] as $note): ?>
                                            <li><?= htmlspecialchars($note) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>

                                <div class="code-grid">
                                    <div class="code-block">
                                        <strong>Sample Request</strong>
                                        <pre><?= htmlspecialchars($api["sample"] !== "" ? $api["sample"] : $api["method"] . " " . $api["endpoint"]) ?></pre>
                                    </div>
                                    <div class="code-block">
                                        <strong>Sample Response</strong>
                                        <pre><?= htmlspecialchars($api["response"]) ?></pre>
                                    </div>
                                </div>
                            </div>
    <?php endforeach; ?>
                    </section>
<?php endforeach; ?>
            </main>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>
