<?php
require view_path . "/global/head.php";

$baseUrl = (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on" ? "https" : "http") . "://" . $_SERVER["HTTP_HOST"];
$companyUuid = Session::getCompanyUUID();
$appKey = Session::getAppKey();

$endpointGroups = [
    "Authentication" => [
        [
            "method" => "POST",
            "path" => "/api/user/signin_api",
            "auth" => "Public",
            "title" => "Login user",
            "purpose" => "Validate user credentials. Most restaurant endpoints still use the company app key as Authorization token.",
            "params" => ["EMAIL", "PASSWORD"],
            "request" => '{"EMAIL":"admin@example.com","PASSWORD":"123456"}',
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":{"ID":1,"EMAIL":"admin@example.com","PHONE_NO":"9999999999"}}',
            "notes" => "Use the company/app token for protected RMS API calls: Authorization: Bearer <APP_KEY>."
        ],
        [
            "method" => "HEADER",
            "path" => "Authorization",
            "auth" => "Required",
            "title" => "Protected API header",
            "purpose" => "All internal restaurant APIs call authCompany() and require this header.",
            "params" => ["Authorization: Bearer " . $appKey],
            "request" => "Authorization: Bearer " . $appKey,
            "response" => '{"SUCCESS":-1,"MASSAGE":"UNAUTHORIZED","MESSAGE":"UNAUTHORIZED"}',
            "notes" => "Send form-urlencoded or multipart FormData. JSON examples below show the structure only."
        ]
    ],
    "Master Data And Settings" => [
        [
            "method" => "GET",
            "path" => "/api/rms_order/get_rms_settings",
            "auth" => "Bearer",
            "title" => "Restaurant settings",
            "purpose" => "Load restaurant feature flags, QR rules, service charge, manager approval and order behavior.",
            "params" => [],
            "request" => "",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":{"REQUIRE_WAITER":1,"ENABLE_QR_ORDERING":1,"ALLOW_PARTIAL_PAYMENT":1,"MANAGER_PIN_CONFIGURED":1,"MANAGER_PIN":""}}',
            "notes" => "MANAGER_PIN_CONFIGURED indicates whether the company-wide PIN is set. MANAGER_PIN is always blank in the response."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/save_rms_settings",
            "auth" => "Bearer",
            "title" => "Save restaurant settings",
            "purpose" => "Update restaurant settings from admin app.",
            "params" => ["Top-level restaurant setting keys", "MANAGER_PIN (optional)"],
            "request" => '{"REQUIRE_WAITER":1,"ENABLE_QR_ORDERING":1,"ALLOW_PARTIAL_PAYMENT":1,"MANAGER_PIN_ENABLED":1,"MANAGER_PIN":"<new-manager-pin>"}',
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":{"MANAGER_PIN_ENABLED":1,"MANAGER_PIN_CONFIGURED":1,"MANAGER_PIN":""}}',
            "notes" => "Send the complete settings form as top-level form fields. Submit the new PIN as a string of digits. Leave the PIN field blank to keep the current PIN."
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/get_item_availability",
            "auth" => "Bearer",
            "title" => "Menu item availability",
            "purpose" => "Load sold-out/available status for menu items.",
            "params" => ["optional: item_id"],
            "request" => "?item_id=1",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":[{"ITEM_ID":1,"PRICING_ID":3,"IS_AVAILABLE":1,"AVAILABLE_QNTY":25,"REASON":""}]}',
            "notes" => "Use before showing the menu in POS, waiter app and QR order app."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/save_item_availability",
            "auth" => "Bearer",
            "title" => "Update item availability",
            "purpose" => "Mark menu items available, unavailable or quantity limited.",
            "params" => ["ITEM_ID", "PRICING_ID", "IS_AVAILABLE", "AVAILABLE_QNTY", "REASON"],
            "request" => '{"ITEM_ID":1,"PRICING_ID":3,"IS_AVAILABLE":0,"AVAILABLE_QNTY":0,"REASON":"Sold out"}',
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS"}',
            "notes" => "Kitchen or manager app can use this to hide unavailable food."
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/get_rms_users",
            "auth" => "Bearer",
            "title" => "Waiter and staff list",
            "purpose" => "Load restaurant users for waiter assignment and manager approval.",
            "params" => [],
            "request" => "",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":[{"ID":2,"NAME":"Rahul","ACCESS":"WAITER","IS_ACTIVE":1}]}',
            "notes" => "Waiter list should be loaded before creating a table KOT."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/submit_rms_user_form",
            "auth" => "Bearer",
            "title" => "Create or update restaurant user",
            "purpose" => "Create or update a waiter or cleaner.",
            "params" => ["ID", "NAME", "PHONE", "EMAIL", "ACCESS", "IS_ACTIVE"],
            "request" => '{"ID":0,"NAME":"Rahul","PHONE":"9999999999","EMAIL":"rahul@example.com","ACCESS":"WAITER","IS_ACTIVE":1}',
            "response" => '{"SUCCESS":2,"MASSAGE":"TXN_SUCCESS","RS":{"ID":2,"NAME":"Rahul"}}',
            "notes" => "ACCESS accepts WAITER or CLEANER. Configure the company-wide manager PIN in Restaurant Settings under Approval / Audit."
        ]
    ],
    "KOT And Table Ordering" => [
        [
            "method" => "POST",
            "path" => "/api/rms_order/submit_order_items",
            "auth" => "Bearer",
            "title" => "Create or update KOT",
            "purpose" => "Main endpoint for table order, takeaway and delivery KOT creation. Same item can merge quantity when matched by item/pricing/description.",
            "params" => ["master", "order_context", "items[]"],
            "request" => '{"master":{"ID":0,"TABLE_ID":2,"WAITER_ID":5},"order_context":{"DELIVERY_MODE":"DINE_IN","GUEST_COUNT":2,"BUYER_NAME":"","BUYER_PHONE_NO":""},"items":[{"ID":0,"MASTER_ID":0,"TABLE_ID":2,"WAITER_ID":5,"MODULE_TYPE":"KOT","ITEM_ID":1,"ITEM_NAME":"PONDS","PRICING_ID":3,"QNTY_BILLED":1,"UNIT":"BAG","PRICE":990,"PRICE_INCL_TAX":990,"PRICE_EXCL_TAX":883.93,"TAX_PERCENTAGE":12,"TOTAL_AMOUNT":990,"TOTAL_TAX_AMOUNT":106.07,"KITCHEN_STATION":"KITCHEN","COURSE_NAME":"MAIN"}]}',
            "response" => '{"SUCCESS":101,"MASSAGE":"TXN_SUCCESS","RS":{"ID":101,"VCH_NO":"KOT-0001","TABLE_ID":2,"WAITER_ID":5,"VCH_STATUS":"UNBILLED","GRAND_TOTAL":990,"ITEM_COUNT":1}}',
            "notes" => "For app integration send nested form fields: items[0][ITEM_ID], items[0][QNTY_BILLED], order_context[DELIVERY_MODE]."
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/get_order_items/{MASTER_ID}",
            "auth" => "Bearer",
            "title" => "Get active KOT items",
            "purpose" => "Load all active item rows of a KOT.",
            "params" => ["MASTER_ID in URL"],
            "request" => "/api/rms_order/get_order_items/101",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":[{"ID":501,"MASTER_ID":101,"ITEM_NAME":"PONDS","QNTY_BILLED":1,"PRICE":990,"TOTAL_AMOUNT":990,"KITCHEN_STATUS":"SENT_TO_KITCHEN"}]}',
            "notes" => "Use after save KOT, edit KOT, or kitchen status refresh."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/order_item_remove",
            "auth" => "Bearer",
            "title" => "Cancel/remove KOT item",
            "purpose" => "Cancel full item or partial quantity from KOT with reason.",
            "params" => ["ITEM_ID", "QNTY", "CANCEL_REASON", "MANAGER_PIN optional"],
            "request" => '{"ITEM_ID":501,"QNTY":1,"CANCEL_REASON":"Customer changed order","MANAGER_PIN":"1234"}',
            "response" => '{"SUCCESS":101,"MASSAGE":"TXN_SUCCESS","RS":{"ID":101,"GRAND_TOTAL":0},"CANCELLED_ITEM":{"ID":777}}',
            "notes" => "If quantity is less than current quantity, system keeps remaining quantity and logs cancelled row."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/order_items_clear",
            "auth" => "Bearer",
            "title" => "Clear all KOT items",
            "purpose" => "Cancel all active items for one KOT.",
            "params" => ["MASTER_ID", "CANCEL_REASON"],
            "request" => '{"MASTER_ID":101,"CANCEL_REASON":"Wrong table order"}',
            "response" => '{"SUCCESS":101,"MASSAGE":"TXN_SUCCESS","RS":{"ID":101,"ITEM_COUNT":0}}',
            "notes" => "Use carefully. Prefer item-level cancel for audit."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/order_cancel",
            "auth" => "Bearer",
            "title" => "Cancel KOT/order",
            "purpose" => "Cancel complete unbilled KOT or online order.",
            "params" => ["MASTER_ID or UUID", "CANCEL_REASON", "MANAGER_PIN optional"],
            "request" => '{"MASTER_ID":101,"CANCEL_REASON":"Duplicate order","MANAGER_PIN":"1234"}',
            "response" => '{"SUCCESS":101,"MASSAGE":"TXN_SUCCESS","RS":{"ID":101,"VCH_STATUS":"CANCELLED"}}',
            "notes" => "Use before billing. For billed sale use void invoice."
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/get_unbilled_order_by_table/{TABLE_ID}",
            "auth" => "Bearer",
            "title" => "Unbilled KOT by table",
            "purpose" => "Load running orders for a table before bill generation.",
            "params" => ["TABLE_ID in URL"],
            "request" => "/api/rms_order/get_unbilled_order_by_table/2",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":[{"ID":101,"VCH_NO":"KOT-0001","TABLE_ID":2,"GRAND_TOTAL":990,"ITEM_COUNT":1,"ITEMS":[{"ID":501,"ITEM_NAME":"PONDS"}]}]}',
            "notes" => "Use on table dashboard, bill button and merge/change table flow."
        ]
    ],
    "Kitchen And Queue" => [
        [
            "method" => "GET",
            "path" => "/api/rms_order/kitchen_orders",
            "auth" => "Bearer",
            "title" => "Kitchen display orders",
            "purpose" => "Load KOTs and items for kitchen screen.",
            "params" => ["optional: station, status"],
            "request" => "?station=KITCHEN",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":[{"ID":101,"VCH_NO":"KOT-0001","TABLE_ID":2,"ITEMS":[{"ID":501,"ITEM_NAME":"PONDS","KITCHEN_STATUS":"SENT_TO_KITCHEN"}]}]}',
            "notes" => "Poll every few seconds for KDS if realtime socket is not available."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/order_kitchen_status_update",
            "auth" => "Bearer",
            "title" => "Update whole KOT kitchen status",
            "purpose" => "Move a full KOT through kitchen states.",
            "params" => ["MASTER_ID", "KITCHEN_STATUS"],
            "request" => '{"MASTER_ID":101,"KITCHEN_STATUS":"READY"}',
            "response" => '{"SUCCESS":101,"MASSAGE":"TXN_SUCCESS","RS":{"ID":101,"KITCHEN_STATUS":"READY"}}',
            "notes" => "Typical statuses: SENT_TO_KITCHEN, PREPARING, READY, SERVED."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/order_item_kitchen_status_update",
            "auth" => "Bearer",
            "title" => "Update item kitchen status",
            "purpose" => "Move one item through kitchen states.",
            "params" => ["ITEM_ID", "KITCHEN_STATUS"],
            "request" => '{"ITEM_ID":501,"KITCHEN_STATUS":"PREPARING"}',
            "response" => '{"SUCCESS":501,"MASSAGE":"TXN_SUCCESS","RS":{"ID":501,"KITCHEN_STATUS":"PREPARING"}}',
            "notes" => "Use this for item-wise KDS controls."
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/online_orders",
            "auth" => "Bearer",
            "title" => "Token/queue orders",
            "purpose" => "Load takeaway and delivery orders for live token screen.",
            "params" => ["optional: status"],
            "request" => "?status=READY",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":[{"ID":201,"TOKEN_NO":"T-001","DELIVERY_MODE":"TAKEAWAY","FULFILLMENT_STATUS":"READY","BUYER_NAME":"Amit"}]}',
            "notes" => "Used by /order/live_queue."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/online_order_status_update",
            "auth" => "Bearer",
            "title" => "Update token/fulfillment status",
            "purpose" => "Move takeaway/delivery token through accepted, preparing, ready, dispatched, delivered.",
            "params" => ["MASTER_ID or UUID", "FULFILLMENT_STATUS", "RIDER_NAME optional", "RIDER_PHONE optional", "FULFILLMENT_NOTE optional", "EXPECTED_READY_ON optional"],
            "request" => '{"MASTER_ID":201,"FULFILLMENT_STATUS":"READY"}',
            "response" => '{"SUCCESS":201,"MASSAGE":"TXN_SUCCESS","RS":{"ID":201,"FULFILLMENT_STATUS":"READY","TOKEN_NO":"T-001"}}',
            "notes" => "Statuses: ACCEPTED, PREPARING, READY, DISPATCHED, DELIVERED. The order must be an active unbilled takeaway/delivery KOT; transitions are catalog-validated and master/item changes plus status events commit atomically. DELIVERY completion may require payment when configured."
        ]
    ],
    "Billing, Payment And Invoice" => [
        [
            "method" => "POST",
            "path" => "/api/rms_sale_save/kot_orders_convert_sale",
            "auth" => "Bearer",
            "title" => "Convert KOT to sale invoice",
            "purpose" => "Generate sale invoice from one or more KOT masters.",
            "params" => ["order_ids[]", "table_id"],
            "request" => '{"order_ids":[101,102],"table_id":2}',
            "response" => '{"SUCCESS":301,"MESSAGE":"SUCCESS","RS":{"ID":301,"VCH_NO":"SALE-0001","GRAND_TOTAL":1980,"RECEIPT_TOTAL":0,"OUTSTANDING_BALANCE":1980}}',
            "notes" => "This connects KOT to sale, inventory recipe deduction and accounts ledger posting."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_sale_save/kot_items_convert_sale",
            "auth" => "Bearer",
            "title" => "Convert selected KOT items",
            "purpose" => "Create split/person-wise invoice from selected items or partial quantities.",
            "params" => ["item_ids[]", "item_qty[item_id]", "table_id", "PERSON_NAME optional"],
            "request" => '{"item_ids":[501,502],"item_qty":{"501":1,"502":0.5},"table_id":2,"PERSON_NAME":"Guest 1"}',
            "response" => '{"SUCCESS":302,"MESSAGE":"SUCCESS","RS":{"ID":302,"BUYER_NAME":"Guest 1","GRAND_TOTAL":650}}',
            "notes" => "Used for person-wise billing."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_sale_save/payment_submit",
            "auth" => "Bearer",
            "title" => "Settle invoice payment",
            "purpose" => "Save cash, bank/UPI, gift card, discount, tip, service charge and customer details.",
            "params" => ["ID", "RECEIPT_TO_CASH", "RECEIPT_TO_BANK", "RECEIPT_TO_GIFT_CARD", "CASH_DISC_AMOUNT", "CASH_DISC_PERCENTAGE", "TIP_AMOUNT", "SERVICE_CHARGE_AMOUNT", "BUYER_NAME", "BUYER_PHONE_NO", "MANAGER_PIN optional"],
            "request" => '{"ID":301,"BUYER_NAME":"Amit","BUYER_PHONE_NO":"9999999999","RECEIPT_TO_CASH":1000,"RECEIPT_TO_BANK":980,"RECEIPT_TO_GIFT_CARD":0,"CASH_DISC_AMOUNT":0,"TIP_AMOUNT":50,"SERVICE_CHARGE_AMOUNT":0}',
            "response" => '{"SUCCESS":301,"MESSAGE":"TXN_SUCCESS","RS":{"ID":301,"RECEIPT_TOTAL":1980,"OUTSTANDING_BALANCE":0}}',
            "notes" => "If discount crosses setting limit, MANAGER_PIN is required."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_sale_save/apply_coupon",
            "auth" => "Bearer",
            "title" => "Apply coupon",
            "purpose" => "Apply coupon discount to invoice.",
            "params" => ["ID", "COUPON_CODE"],
            "request" => '{"ID":301,"COUPON_CODE":"WELCOME10"}',
            "response" => '{"SUCCESS":301,"MASSAGE":"TXN_SUCCESS","COUPON":{"DISCOUNT_AMOUNT":100},"RS":{"ID":301,"COUPON_CODE":"WELCOME10"}}',
            "notes" => "Call before payment_submit."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_sale_save/remove_coupon",
            "auth" => "Bearer",
            "title" => "Remove coupon",
            "purpose" => "Remove coupon from invoice and recalculate totals.",
            "params" => ["ID"],
            "request" => '{"ID":301}',
            "response" => '{"SUCCESS":301,"MASSAGE":"TXN_SUCCESS","RS":{"ID":301,"COUPON_CODE":"","COUPON_DISCOUNT":0}}',
            "notes" => ""
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_sale_save/void_invoice",
            "auth" => "Bearer",
            "title" => "Void sale invoice",
            "purpose" => "Void billed sale and reverse recipe stock movement.",
            "params" => ["ID or UUID", "VOID_REASON", "MANAGER_PIN (required except for a signed-in admin)"],
            "request" => '{"ID":301,"VOID_REASON":"Wrong bill","MANAGER_PIN":"<configured-pin>"}',
            "response" => '{"SUCCESS":301,"MESSAGE":"TXN_SUCCESS","RS":{"ID":301,"VCH_STATUS":"VOID","IS_ACTIVE":0}}',
            "notes" => "An active ADMIN signed in to the same company can omit MANAGER_PIN. Requests authenticated by company bearer token alone require the PIN as a form field. MANAGER_PIN_RATE_LIMITED and MANAGER_PIN_RATE_LIMIT_UNAVAILABLE include RETRY_AFTER in seconds. Use a new operation UUID after correcting a rejected request. For unbilled KOT use order_cancel. A completed refund blocks the void with INVOICE_HAS_REFUND."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_sale_save/refund_invoice",
            "auth" => "Bearer",
            "title" => "Refund settled invoice",
            "purpose" => "Record a manager-approved full refund while preserving the original invoice and audit trail.",
            "params" => ["ID or UUID", "REFUND_REASON", "REFUND_REFERENCE", "REFUND_MODE", "STOCK_ACTION", "MANAGER_PIN", "REFUND_AMOUNT optional"],
            "request" => '{"ID":301,"REFUND_REASON":"Customer refund","REFUND_REFERENCE":"RF-2026-0001","REFUND_MODE":"UPI","STOCK_ACTION":"NONE","MANAGER_PIN":"1234"}',
            "response" => '{"SUCCESS":301,"MESSAGE":"TXN_SUCCESS","RS":{"REFUND_AMOUNT":1980,"REFUND_MODE":"UPI","REFUND_REFERENCE":"RF-2026-0001","STOCK_ACTION":"NONE","APPROVAL_ID":9,"ACCOUNTING_VOUCHER_ID":4401,"ACCOUNTING_VOUCHER_NO":"2026-27/12"}}',
            "notes" => "Full settled-invoice refunds only. STOCK_ACTION must be NONE or REVERSE_RECIPE; recipe stock is reversed only when explicitly selected. A completed refund is written to RMS_REFUNDS and posts one balanced SALE RETURN accounting voucher for the refund event."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_sale_save/return_invoice_items",
            "auth" => "Bearer",
            "title" => "Return invoice items or quantities",
            "purpose" => "Record a manager-approved partial item/quantity return without overwriting the original invoice.",
            "params" => ["ID or UUID", "ITEMS or ITEMS_JSON", "REFUND_REASON", "REFUND_REFERENCE", "REFUND_MODE", "STOCK_ACTION", "MANAGER_PIN"],
            "request" => '{"ID":301,"ITEMS":[{"INVOICE_ITEM_ID":901,"RETURN_QTY":1}],"REFUND_REASON":"Damaged item","REFUND_REFERENCE":"RT-2026-0001","REFUND_MODE":"CASH","STOCK_ACTION":"REVERSE_RECIPE","MANAGER_PIN":"1234"}',
            "response" => '{"SUCCESS":301,"MESSAGE":"TXN_SUCCESS","RS":{"REFUND_TYPE":"PARTIAL","REFUND_AMOUNT":120,"REFUND_TOTAL_TO_DATE":120,"REFUND_REMAINING":1860,"ACCOUNTING_VOUCHER_ID":4402,"ACCOUNTING_VOUCHER_NO":"2026-27/13","ITEMS":[{"RETURN_QTY":1}]}}',
            "notes" => "Locks invoice lines, rejects quantities already returned, records RMS_REFUNDS and RMS_REFUND_ITEMS, posts one balanced SALE RETURN accounting voucher per event, and proportionally reverses recipe stock when selected. If cumulative item returns settle the full receipt total, the source is finalized as REFUNDED in the same transaction; the response keeps REFUND_TYPE=PARTIAL to identify the item-return route."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/get_invoice_details",
            "auth" => "Bearer",
            "title" => "Invoice details",
            "purpose" => "Get invoice master, sale items and customer feedback.",
            "params" => ["MASTER_ID"],
            "request" => '{"MASTER_ID":301}',
            "response" => '{"SUCCESS":301,"MASSAGE":"TXN_SUCCESS","MASTER":{"ID":301,"VCH_NO":"SALE-0001"},"ITEMS":[{"ITEM_NAME":"PONDS","QNTY_BILLED":1,"RETURNED_QTY":0,"RETURNABLE_QTY":1}],"RETURN_HISTORY":{},"FEEDBACK":{}}',
            "notes" => "Use for bill details sidebar and external invoice screen. The endpoint is migration-gated through v9 and returns cumulative completed return quantities."
        ]
    ],
    "Public QR Ordering" => [
        [
            "method" => "GET",
            "path" => "/order/public_order/{COMPANY_UUID}/{TABLE_UUID}",
            "auth" => "Public",
            "title" => "Open QR order page",
            "purpose" => "Customer-facing web page for table QR ordering.",
            "params" => ["COMPANY_UUID", "TABLE_UUID"],
            "request" => "/order/public_order/" . $companyUuid . "/TABLE_UUID_HERE",
            "response" => "HTML page",
            "notes" => "This is a page route, not JSON API."
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/public_customer_info/{COMPANY_UUID}",
            "auth" => "Signed QR session",
            "title" => "Find customer name by phone",
            "purpose" => "Pre-fill the customer name for the active table session without exposing contact details.",
            "params" => ["COMPANY_UUID", "TABLE_UUID", "SESSION_KEY", "phone"],
            "request" => "?COMPANY_UUID=" . $companyUuid . "&TABLE_UUID=table-uuid&SESSION_KEY=signed-session&phone=9999999999",
            "response" => '{"SUCCESS":1,"MASSAGE":"SUCCESS","RS":{"NAME":"Amit"}}',
            "notes" => "The signed session is bound to the company and table. Rate-limit storage failures fail closed."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/public_order_submit/{COMPANY_UUID}",
            "auth" => "Signed QR session",
            "title" => "Submit QR order",
            "purpose" => "Customer submits QR order request. Staff accepts it into KOT.",
            "params" => ["COMPANY_UUID", "TABLE_UUID", "SESSION_KEY", "CUSTOMER_NAME", "CUSTOMER_PHONE", "ITEMS"],
            "request" => '{"COMPANY_UUID":"' . $companyUuid . '","TABLE_UUID":"table-uuid","SESSION_KEY":"SIGNED_SESSION_TOKEN","CUSTOMER_NAME":"Amit","CUSTOMER_PHONE":"9999999999","ITEMS":[{"ITEM_ID":1,"PRICING_ID":3,"ITEM_NAME":"PONDS","QNTY":1,"NOTE":"No onion"}]}',
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":{"REQUEST_ID":401,"STATUS":"PENDING","TOKEN_NO":"QR-401"}}',
            "notes" => "Requires the signed, expiring session token bound to COMPANY_UUID and TABLE_UUID."
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/public_order_request_status/{COMPANY_UUID}",
            "auth" => "Signed QR session",
            "title" => "QR order status",
            "purpose" => "Customer checks QR request status.",
            "params" => ["COMPANY_UUID", "TABLE_UUID", "SESSION_KEY", "REQUEST_ID optional"],
            "request" => "?COMPANY_UUID=" . $companyUuid . "&TABLE_UUID=table-uuid&SESSION_KEY=SIGNED_SESSION_TOKEN",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":[{"ID":401,"STATUS":"ACCEPTED","TOKEN_NO":"QR-401"}]}',
            "notes" => ""
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/public_order_requests",
            "auth" => "Bearer",
            "title" => "Pending QR requests",
            "purpose" => "Staff dashboard loads customer QR order requests.",
            "params" => ["from optional", "to optional", "STATUS optional", "PAGE optional", "PAGE_SIZE optional (max 500)"],
            "request" => "",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","PAGE":1,"PAGE_SIZE":100,"TOTAL":1,"RS":[{"ID":401,"CUSTOMER_NAME":"Amit","STATUS":"PENDING","ITEMS":[{"ITEM_NAME":"PONDS"}]}]}',
            "notes" => "Use in staff dashboard to accept/reject/convert QR requests. Results are date-bounded to 90 days and paginated; response also includes PAGE, PAGE_SIZE, and TOTAL."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/public_order_request_action",
            "auth" => "Bearer",
            "title" => "Accept or reject QR request",
            "purpose" => "Staff accepts QR request into KOT or rejects it.",
            "params" => ["REQUEST_ID", "ACTION", "REJECT_REASON optional"],
            "request" => '{"REQUEST_ID":401,"ACTION":"ACCEPT"}',
            "response" => '{"SUCCESS":101,"MASSAGE":"TXN_SUCCESS","RS":{"MASTER_ID":101,"STATUS":"ACCEPTED"}}',
            "notes" => "ACTION values commonly used: ACCEPT, REJECT."
        ]
    ],
    "Table Operations" => [
        [
            "method" => "POST",
            "path" => "/api/rms_order/table_book",
            "auth" => "Bearer",
            "title" => "Book table",
            "purpose" => "Reserve a table for customer.",
            "params" => ["TABLE_UUID", "RESERVATION_NAME", "RESERVATION_PHONE", "RESERVATION_TIME", "RESERVATION_GUEST_COUNT", "RESERVATION_NOTES"],
            "request" => '{"TABLE_UUID":"table-uuid","RESERVATION_NAME":"Amit","RESERVATION_PHONE":"9999999999","RESERVATION_TIME":"2026-05-22T20:00","RESERVATION_GUEST_COUNT":4,"RESERVATION_NOTES":"Window side"}',
            "response" => '{"SUCCESS":2,"MASSAGE":"TXN_SUCCESS","RS":{"ID":2,"STATUS":"BOOKED"}}',
            "notes" => ""
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/table_release_booking",
            "auth" => "Bearer",
            "title" => "Release booking",
            "purpose" => "Remove table reservation.",
            "params" => ["TABLE_UUID"],
            "request" => '{"TABLE_UUID":"table-uuid"}',
            "response" => '{"SUCCESS":2,"MASSAGE":"TXN_SUCCESS"}',
            "notes" => ""
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/table_mark_cleaned",
            "auth" => "Bearer",
            "title" => "Mark table cleaned",
            "purpose" => "Move table from cleaning back to available.",
            "params" => ["TABLE_UUID or TABLE_ID", "FORCE optional", "MANAGER_PIN optional", "CANCEL_REASON optional"],
            "request" => '{"TABLE_UUID":"table-uuid","FORCE":1}',
            "response" => '{"SUCCESS":2,"MASSAGE":"TXN_SUCCESS","RS":{"STATUS":"AVAILABLE"}}',
            "notes" => "Fails with TABLE_HAS_ACTIVE_ORDER if active unbilled KOTs exist unless FORCE=1 is passed."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/table_change",
            "auth" => "Bearer",
            "title" => "Change table",
            "purpose" => "Move active KOT from one table to another.",
            "params" => ["FROM_TABLE_ID", "TO_TABLE_ID", "MASTER_ID optional", "REASON"],
            "request" => '{"FROM_TABLE_ID":2,"TO_TABLE_ID":5,"MASTER_ID":101,"REASON":"Customer moved"}',
            "response" => '{"SUCCESS":101,"MASSAGE":"TXN_SUCCESS"}',
            "notes" => "Use before billing."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/table_merge",
            "auth" => "Bearer",
            "title" => "Merge table",
            "purpose" => "Merge one table running order into another table.",
            "params" => ["FROM_TABLE_ID", "TO_TABLE_ID", "REASON"],
            "request" => '{"FROM_TABLE_ID":3,"TO_TABLE_ID":2,"REASON":"Group joined"}',
            "response" => '{"SUCCESS":2,"MASSAGE":"TXN_SUCCESS"}',
            "notes" => ""
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/table_change_logs/{TABLE_ID}",
            "auth" => "Bearer",
            "title" => "Table movement logs",
            "purpose" => "Audit table change and merge history.",
            "params" => ["TABLE_ID in URL"],
            "request" => "/api/rms_order/table_change_logs/2",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":[{"FROM_TABLE_ID":2,"TO_TABLE_ID":5,"ACTION":"CHANGE","REASON":"Customer moved"}]}',
            "notes" => ""
        ]
    ],
    "Inventory, Recipe And Wastage" => [
        [
            "method" => "GET",
            "path" => "/api/rms_order/get_recipe_mappings",
            "auth" => "Bearer",
            "title" => "Recipe list",
            "purpose" => "Load menu item recipe mappings.",
            "params" => ["optional: item_id"],
            "request" => "?item_id=1",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":[{"ID":1,"FINISHED_ITEM_NAME":"Burger","RAW_ITEM_NAME":"Bun","QNTY":1}]}',
            "notes" => ""
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/save_recipe_mapping",
            "auth" => "Bearer",
            "title" => "Save recipe",
            "purpose" => "Create/update recipe ingredients for menu item.",
            "params" => ["ID", "FINISHED_ITEM_ID", "FINISHED_PRICING_ID", "RAW_ITEM_ID", "RAW_PRICING_ID", "QNTY", "UNIT"],
            "request" => '{"ID":0,"FINISHED_ITEM_ID":10,"FINISHED_PRICING_ID":30,"RAW_ITEM_ID":91,"RAW_PRICING_ID":101,"QNTY":1,"UNIT":"PCS"}',
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS"}',
            "notes" => "Recipe is used for stock validation and deduction on billing."
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/get_recipe_stock_movements",
            "auth" => "Bearer",
            "title" => "Recipe stock movement",
            "purpose" => "Audit stock consumed by sale invoice.",
            "params" => ["from", "to", "sale_master_id optional"],
            "request" => "?from=2026-05-22&to=2026-05-22",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":[{"SALE_MASTER_ID":301,"FINISHED_ITEM_NAME":"Burger","RAW_ITEM_NAME":"Bun","QNTY":1,"AMOUNT":8,"DIRECTION":"OUT"}]}',
            "notes" => ""
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/save_rms_wastage_entry",
            "auth" => "Bearer",
            "title" => "Post wastage",
            "purpose" => "Record ingredient/item wastage with stock impact.",
            "params" => ["ITEM_ID", "PRICING_ID", "ITEM_NAME", "QNTY", "UNIT", "RATE", "REASON_TYPE", "NOTE"],
            "request" => '{"ITEM_ID":91,"PRICING_ID":101,"ITEM_NAME":"Bun","QNTY":2,"UNIT":"PCS","RATE":8,"REASON_TYPE":"WASTAGE","NOTE":"Burnt"}',
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":{"ID":1,"AMOUNT":16}}',
            "notes" => ""
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/reverse_rms_wastage_entry",
            "auth" => "Bearer",
            "title" => "Reverse wastage",
            "purpose" => "Reverse incorrect wastage entry.",
            "params" => ["ID", "REVERSE_REASON"],
            "request" => '{"ID":1,"REVERSE_REASON":"Wrong entry"}',
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS"}',
            "notes" => ""
        ]
    ],
    "Reports And Audit" => [
        [
            "method" => "GET",
            "path" => "/api/rms_order/waiter_report",
            "auth" => "Bearer",
            "title" => "Waiter report",
            "purpose" => "Waiter performance with KOT, bills, collection and due.",
            "params" => ["from", "to"],
            "request" => "?from=2026-05-22&to=2026-05-22",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","SUMMARY":{"SALE_TOTAL":5000},"RS":[{"WAITER_ID":5,"WAITER_NAME":"Rahul","KOT_COUNT":10,"SALE_TOTAL":5000}]}',
            "notes" => ""
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/restaurant_report",
            "auth" => "Bearer",
            "title" => "Main restaurant report",
            "purpose" => "Sales, table performance, cancellations and KOT delay.",
            "params" => ["from", "to"],
            "request" => "?from=2026-05-22&to=2026-05-22",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","SUMMARY":{"INVOICE_COUNT":12},"TABLES":[],"CANCELLATIONS":[],"KOT_DELAY":[]}',
            "notes" => ""
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/advanced_restaurant_report",
            "auth" => "Bearer",
            "title" => "Advanced restaurant analytics",
            "purpose" => "Hourly sales, item performance, profit trend, kitchen speed and risk signals.",
            "params" => ["from", "to"],
            "request" => "?from=2026-05-22&to=2026-05-22",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","SUMMARY":{"AVG_BILL":450},"HOURLY_SALES":[],"ITEM_PERFORMANCE":[],"RISK_SIGNALS":[]}',
            "notes" => ""
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/day_closing_report",
            "auth" => "Bearer",
            "title" => "Day close report",
            "purpose" => "Cash drawer, payment mode, open KOT/table and close warnings.",
            "params" => ["from", "to"],
            "request" => "?from=2026-05-22&to=2026-05-22",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","SUMMARY":{"CASH_TOTAL":3000,"REFUND_CASH_TOTAL":250,"NET_CASH_TOTAL":2750,"OPEN_KOT_COUNT":1},"REFUND_PAYMENT_MODES":[{"MODE":"UPI","AMOUNT":250}],"REFUND_TRANSACTIONS":[{"VCH_NO":"SALE-0001","REFUND_TYPE":"PARTIAL","REFUND_AMOUNT":250,"REFUND_MODE":"UPI","REFUND_REFERENCE":"RT-2026-0001"}],"CLOSE_WARNINGS":["1 open KOT"]}',
            "notes" => "Use before closing day. Refund totals use RMS_REFUNDS when available and retain legacy master refund fields for historical compatibility; REFUND_TRANSACTIONS preserves each completed refund event and its ACCOUNTING_VOUCHER_NO/ACCOUNTING_STATUS."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/day_close",
            "auth" => "Bearer + manager",
            "title" => "Close business day",
            "purpose" => "Validate open-operation warnings and persist an immutable day-close snapshot with manager approval evidence.",
            "params" => ["CLOSE_DATE", "ALLOW_OPEN_OPERATIONS optional", "REASON optional"],
            "request" => '{"CLOSE_DATE":"2026-05-22","ALLOW_OPEN_OPERATIONS":0,"REASON":""}',
            "response" => '{"SUCCESS":41,"MESSAGE":"DAY_CLOSED","APPROVAL_ID":88,"SNAPSHOT":{"CLOSE_DATE":"2026-05-22","SUMMARY":{"CASH_TOTAL":3000,"REFUND_TOTAL":250},"APPROVAL_ID":88}}',
            "notes" => "The mutation is manager-only and rolls back if the approval record or snapshot write cannot be persisted."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/day_close_reopen",
            "auth" => "Bearer + manager",
            "title" => "Reopen business day",
            "purpose" => "Reopen a previously closed day under an explicit manager reason.",
            "params" => ["CLOSE_DATE", "REASON"],
            "request" => '{"CLOSE_DATE":"2026-05-22","REASON":"Corrected a cash expense entry"}',
            "response" => '{"SUCCESS":41,"MESSAGE":"DAY_REOPENED","APPROVAL_ID":89}',
            "notes" => "The reopen approval is recorded in RMS_MANAGER_APPROVALS inside the same transaction."
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/sale_inventory_account_reconciliation",
            "auth" => "Bearer",
            "title" => "Sale, inventory, accounts reconciliation",
            "purpose" => "Compare KOT, sale invoice, payment, ledger and recipe stock posting.",
            "params" => ["from", "to"],
            "request" => "?from=2026-05-22&to=2026-05-22",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","SUMMARY":{"INVOICE_COUNT":12,"ISSUE_COUNT":1},"RS":[{"MASTER_ID":301,"VCH_NO":"SALE-0001","STATUS":"ISSUE","ISSUES":["Ledger missing"]}]}',
            "notes" => "Use this in admin app to detect broken accounting/inventory flow."
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/sale_inventory_account_reconciliation_detail",
            "auth" => "Bearer",
            "title" => "Reconciliation invoice detail",
            "purpose" => "Drill down one invoice into KOT, sale items, ledger and stock rows.",
            "params" => ["MASTER_ID"],
            "request" => "?MASTER_ID=301",
            "response" => '{"SUCCESS":301,"MASSAGE":"TXN_SUCCESS","MASTER":{"ID":301},"KOTS":[],"SALE_ITEMS":[],"LEDGER_ROWS":[],"STOCK_ROWS":[],"SUMMARY":{"LEDGER_DIFF":0}}',
            "notes" => ""
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/price_override_report",
            "auth" => "Bearer",
            "title" => "Price override audit",
            "purpose" => "Find sold item price difference against current item master price/cost.",
            "params" => ["from", "to"],
            "request" => "?from=2026-05-22&to=2026-05-22",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","SUMMARY":{"ROW_COUNT":2,"LOSS_AMOUNT":50},"RS":[{"VCH_NO":"SALE-0001","ITEM_NAME":"PONDS","SOLD_PRICE":900,"REFERENCE_PRICE":990,"RISK":"HIGH"}]}',
            "notes" => ""
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/get_stock_consumption_report",
            "auth" => "Bearer",
            "title" => "Food cost and stock consumption",
            "purpose" => "Report sold menu item against consumed recipe ingredient cost.",
            "params" => ["from", "to"],
            "request" => "?from=2026-05-22&to=2026-05-22",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","SUMMARY":{"SALE_TOTAL":5000,"CONSUMED_AMOUNT":1600},"MENU_ITEMS":[],"INGREDIENTS":[],"WASTAGE":[]}',
            "notes" => ""
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/customer_history",
            "auth" => "Bearer",
            "title" => "Customer history",
            "purpose" => "Find customer visits, spend, due, top items and feedback by phone.",
            "params" => ["phone"],
            "request" => "?phone=9999999999",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","SUMMARY":{"VISITS":3,"TOTAL_SPEND":2500},"INVOICES":[],"TOP_ITEMS":[],"FEEDBACK":[]}',
            "notes" => ""
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/save_customer_feedback",
            "auth" => "Bearer",
            "title" => "Save customer feedback",
            "purpose" => "Attach rating/comment/follow-up to invoice.",
            "params" => ["INVOICE_ID", "RATING", "FEEDBACK_TYPE", "COMMENT", "FOLLOWUP_STATUS"],
            "request" => '{"INVOICE_ID":301,"RATING":5,"FEEDBACK_TYPE":"COMPLIMENT","COMMENT":"Great service","FOLLOWUP_STATUS":"CLOSED"}',
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS"}',
            "notes" => ""
        ]
    ],
    "Print URLs" => [
        [
            "method" => "GET",
            "path" => "/print_action/kot/{COMPANY_UUID}/{KOT_UUID}",
            "auth" => "Session/public print route",
            "title" => "Print KOT",
            "purpose" => "Open printable KOT receipt.",
            "params" => ["COMPANY_UUID", "KOT_UUID", "optional: station, cancelled, item_id"],
            "request" => "/print_action/kot/" . $companyUuid . "/KOT_UUID?station=KITCHEN",
            "response" => "HTML/print view",
            "notes" => "Use register_print_audit after printing if app controls print."
        ],
        [
            "method" => "GET",
            "path" => "/print_action/rms_pos/{COMPANY_UUID}/{SALE_MASTER_ID}",
            "auth" => "Session/public print route",
            "title" => "Print invoice",
            "purpose" => "Open printable sale invoice.",
            "params" => ["COMPANY_UUID", "SALE_MASTER_ID"],
            "request" => "/print_action/rms_pos/" . $companyUuid . "/301",
            "response" => "HTML/print view",
            "notes" => ""
        ],
        [
            "method" => "GET",
            "path" => "/print_action/order_token/{COMPANY_UUID}/{ORDER_UUID}",
            "auth" => "Session/public print route",
            "title" => "Print token",
            "purpose" => "Open printable takeaway/delivery token.",
            "params" => ["COMPANY_UUID", "ORDER_UUID"],
            "request" => "/print_action/order_token/" . $companyUuid . "/ORDER_UUID",
            "response" => "HTML/print view",
            "notes" => ""
        ],
        [
            "method" => "GET",
            "path" => "/api/rms_order/print_jobs_pending",
            "auth" => "Bearer",
            "title" => "List pending print jobs",
            "purpose" => "Read pending or retryable KOT, token, and invoice jobs for a station worker.",
            "params" => ["STATION_CODE optional", "TERMINAL_ID optional", "LIMIT optional"],
            "request" => "?STATION_CODE=KITCHEN&TERMINAL_ID=KITCHEN-01&LIMIT=25",
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","RS":[{"ID":41,"DOC_TYPE":"KOT","STATUS":"PENDING","STATION_CODE":"KITCHEN"}]}',
            "notes" => "Only migration-ready RMS installations expose queue state."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/print_jobs_claim",
            "auth" => "Bearer",
            "title" => "Claim print jobs",
            "purpose" => "Atomically claim a bounded batch and establish a five-minute worker lease.",
            "params" => ["STATION_CODE optional", "TERMINAL_ID optional", "LIMIT optional"],
            "request" => '{"STATION_CODE":"KITCHEN","TERMINAL_ID":"KITCHEN-01","LIMIT":10}',
            "response" => '{"SUCCESS":1,"MASSAGE":"PRINT_JOBS_CLAIMED","RS":[{"ID":41,"STATUS":"PROCESSING","UPDATE_BY":12,"CLAIM_LEASE_UNTIL":1790000000}]}',
            "notes" => "A terminal ID restricts claims to jobs assigned to that terminal or unassigned jobs. Follow each claim with print_job_payload and print_job_update."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/print_job_payload",
            "auth" => "Bearer",
            "title" => "Read claimed print payload",
            "purpose" => "Return canonical KOT or invoice print data to the worker that currently owns the processing lease.",
            "params" => ["JOB_ID", "TERMINAL_ID optional"],
            "request" => '{"JOB_ID":41,"TERMINAL_ID":"KITCHEN-01"}',
            "response" => '{"SUCCESS":41,"MASSAGE":"PRINT_JOB_PAYLOAD_READY","RS":{"JOB":{"ID":41,"STATUS":"PROCESSING"},"PRINT_URL":"/print_action/kot/' . $companyUuid . '/KOT_UUID","PRINT_DATA":{},"LEASE_UNTIL":1790000000}}',
            "notes" => "The worker must call print_job_update before the five-minute lease expires. Expired or reassigned jobs are rejected."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/print_job_update",
            "auth" => "Bearer",
            "title" => "Complete print job",
            "purpose" => "Record a successful or failed attempt from the current lease owner.",
            "params" => ["JOB_ID", "SUCCESS", "ERROR optional", "TERMINAL_ID optional"],
            "request" => '{"JOB_ID":41,"SUCCESS":1,"TERMINAL_ID":"KITCHEN-01"}',
            "response" => '{"SUCCESS":41,"MASSAGE":"TXN_SUCCESS"}',
            "notes" => "An expired, reassigned, or different-terminal update is rejected."
        ],
        [
            "method" => "POST",
            "path" => "/api/rms_order/register_print_audit",
            "auth" => "Bearer",
            "title" => "Register print audit",
            "purpose" => "Record invoice/KOT print or reprint count.",
            "params" => ["DOC_TYPE", "DOC_ID", "UUID optional"],
            "request" => '{"DOC_TYPE":"INVOICE","DOC_ID":301}',
            "response" => '{"SUCCESS":1,"MASSAGE":"TXN_SUCCESS","PRINT_URL":"/print_action/rms_pos/' . $companyUuid . '/301"}',
            "notes" => "DOC_TYPE may be KOT, TOKEN, or INVOICE. TOKEN uses UUID/ID from INV_VOUCHER_MASTER_ORDER and queues through the same lease-protected worker path."
        ]
    ]
];

function rms_api_doc_h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function rms_api_doc_pretty($value) {
    $value = trim((string) $value);
    if ($value === "") {
        return "";
    }
    $decoded = json_decode($value, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        return json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
    return $value;
}
?>
<style>
    .api-doc-shell { background: #f6f7fb; min-height: 100vh; }
    .api-doc-hero { background: #111827; color: #fff; padding: 24px; border-radius: 8px; }
    .api-doc-card { border: 1px solid #e5e7eb; border-radius: 8px; background: #fff; margin-bottom: 12px; }
    .api-doc-card .card-header { background: #fff; border-bottom: 1px solid #eef0f4; }
    .api-method { min-width: 64px; text-align: center; font-weight: 700; }
    .api-method.GET { background: #e8f5ff; color: #0369a1; }
    .api-method.POST { background: #ecfdf3; color: #15803d; }
    .api-method.HEADER { background: #fef3c7; color: #92400e; }
    .api-path { font-family: Consolas, Monaco, monospace; word-break: break-all; }
    .api-code { background: #0f172a; color: #e5e7eb; border-radius: 6px; padding: 12px; max-height: 360px; overflow: auto; font-size: 12px; }
    .api-side { position: sticky; top: 76px; }
    .api-side a { display: block; padding: 7px 10px; color: #374151; border-radius: 6px; }
    .api-side a:hover { background: #eef2ff; color: #1d4ed8; }
    .api-small-table td { vertical-align: top; }
</style>
<div class="page-wrapper api-doc-shell">
    <div class="content">
        <div class="page-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Restaurant API Documentation</h4>
                    <h6>Endpoint details and sample payloads for POS, waiter app, QR order, kitchen display, billing, inventory and reports</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li><a href="/order/dashboard" data-bs-toggle="tooltip" title="Restaurant Dashboard"><i class="ti ti-layout-dashboard"></i></a></li>
                <li><a href="/order/reports" data-bs-toggle="tooltip" title="Reports"><i class="ti ti-report"></i></a></li>
            </ul>
        </div>

        <div class="api-doc-hero mb-3">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <div class="text-uppercase small text-white-50 mb-1">Integration guide</div>
                    <h2 class="mb-2">Build external restaurant apps on the RMS API</h2>
                    <p class="mb-0 text-white-50">Use these APIs for table ordering, public QR ordering, KDS, live queue, billing, payments, inventory recipe control and reports.</p>
                </div>
                <div class="col-lg-4">
                    <div class="bg-white bg-opacity-10 rounded p-3">
                        <div class="small text-white-50">Base URL</div>
                        <div class="api-path"><?= rms_api_doc_h($baseUrl) ?></div>
                        <div class="small text-white-50 mt-2">Company UUID</div>
                        <div class="api-path"><?= rms_api_doc_h($companyUuid) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-xl-3">
                <div class="card api-side">
                    <div class="card-header">
                        <div class="fw-bold">Sections</div>
                    </div>
                    <div class="card-body p-2">
                        <?php foreach ($endpointGroups as $groupName => $items): ?>
                            <a href="#<?= rms_api_doc_h(strtolower(str_replace(" ", "-", $groupName))) ?>"><?= rms_api_doc_h($groupName) ?> <span class="text-muted">(<?= count($items) ?>)</span></a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-header"><div class="fw-bold">Common Rules</div></div>
                    <div class="card-body small">
                        <table class="table table-sm api-small-table mb-0">
                            <tr><td>Protected auth</td><td><code>Authorization: Bearer &lt;APP_KEY&gt;</code></td></tr>
                            <tr><td>Body format</td><td>Use form-data or x-www-form-urlencoded. JSON here is documentation format.</td></tr>
                            <tr><td>Success</td><td><code>SUCCESS &gt; 0</code></td></tr>
                            <tr><td>Failure</td><td><code>SUCCESS = 0</code> with <code>MASSAGE</code>/<code>MESSAGE</code></td></tr>
                            <tr><td>Unauthorized</td><td><code>SUCCESS = -1</code></td></tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-xl-9">
                <div class="card mb-3">
                    <div class="card-header">
                        <div class="fw-bold">Quick Start</div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <h6>JavaScript fetch example</h6>
                                <pre class="api-code"><code>const form = new FormData();
form.append("master[TABLE_ID]", "2");
form.append("master[WAITER_ID]", "5");
form.append("order_context[DELIVERY_MODE]", "DINE_IN");
form.append("order_context[GUEST_COUNT]", "2");
form.append("items[0][ITEM_ID]", "1");
form.append("items[0][ITEM_NAME]", "PONDS");
form.append("items[0][PRICING_ID]", "3");
form.append("items[0][QNTY_BILLED]", "1");
form.append("items[0][PRICE]", "990");

fetch("<?= rms_api_doc_h($baseUrl) ?>/api/rms_order/submit_order_items", {
  method: "POST",
  headers: {"Authorization": "Bearer <?= rms_api_doc_h($appKey) ?>"},
  body: form
}).then(r => r.json()).then(console.log);</code></pre>
                            </div>
                            <div class="col-md-6">
                                <h6>Recommended app flow</h6>
                                <ol class="mb-0">
                                    <li>Load settings, users, tables, menu and availability.</li>
                                    <li>Create KOT with <code>submit_order_items</code>.</li>
                                    <li>Kitchen updates item/KOT status.</li>
                                    <li>Generate invoice using KOT conversion API.</li>
                                    <li>Settle payment with <code>payment_submit</code>.</li>
                                    <li>Print bill and register print audit.</li>
                                    <li>Run reconciliation report at day close.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>

                <?php foreach ($endpointGroups as $groupName => $items): ?>
                    <section id="<?= rms_api_doc_h(strtolower(str_replace(" ", "-", $groupName))) ?>" class="mb-4">
                        <h5 class="fw-bold mb-2"><?= rms_api_doc_h($groupName) ?></h5>
                        <?php foreach ($items as $index => $endpoint): ?>
                            <?php
                            $collapseId = "api_doc_" . md5($groupName . "_" . $index . "_" . $endpoint["path"]);
                            $request = rms_api_doc_pretty($endpoint["request"]);
                            $response = rms_api_doc_pretty($endpoint["response"]);
                            ?>
                            <div class="api-doc-card">
                                <div class="card-header">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="badge api-method <?= rms_api_doc_h($endpoint["method"]) ?>"><?= rms_api_doc_h($endpoint["method"]) ?></span>
                                        <div class="flex-grow-1">
                                            <div class="fw-bold"><?= rms_api_doc_h($endpoint["title"]) ?></div>
                                            <div class="api-path text-muted"><?= rms_api_doc_h($endpoint["path"]) ?></div>
                                        </div>
                                        <span class="badge bg-light text-dark"><?= rms_api_doc_h($endpoint["auth"]) ?></span>
                                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#<?= rms_api_doc_h($collapseId) ?>">Details</button>
                                    </div>
                                </div>
                                <div class="collapse <?= $groupName === "KOT And Table Ordering" && $index === 0 ? "show" : "" ?>" id="<?= rms_api_doc_h($collapseId) ?>">
                                    <div class="card-body">
                                        <p class="mb-2"><?= rms_api_doc_h($endpoint["purpose"]) ?></p>
                                        <?php if (!empty($endpoint["params"])): ?>
                                            <div class="mb-3">
                                                <div class="fw-semibold mb-1">Parameters</div>
                                                <div class="d-flex flex-wrap gap-1">
                                                    <?php foreach ($endpoint["params"] as $param): ?>
                                                        <span class="badge bg-light text-dark border"><?= rms_api_doc_h($param) ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        <div class="row g-3">
                                            <div class="col-lg-6">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <div class="fw-semibold">Sample Request</div>
                                                    <?php if ($request !== ""): ?><button class="btn btn-xs btn-outline-secondary api-copy-btn" type="button" data-copy-target="#<?= rms_api_doc_h($collapseId) ?>_req">Copy</button><?php endif; ?>
                                                </div>
                                                <?php if ($request !== ""): ?>
                                                    <pre class="api-code"><code id="<?= rms_api_doc_h($collapseId) ?>_req"><?= rms_api_doc_h($request) ?></code></pre>
                                                <?php else: ?>
                                                    <div class="text-muted small">No request body.</div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-lg-6">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <div class="fw-semibold">Sample Response</div>
                                                    <?php if ($response !== ""): ?><button class="btn btn-xs btn-outline-secondary api-copy-btn" type="button" data-copy-target="#<?= rms_api_doc_h($collapseId) ?>_res">Copy</button><?php endif; ?>
                                                </div>
                                                <?php if ($response !== ""): ?>
                                                    <pre class="api-code"><code id="<?= rms_api_doc_h($collapseId) ?>_res"><?= rms_api_doc_h($response) ?></code></pre>
                                                <?php else: ?>
                                                    <div class="text-muted small">No response body.</div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php if (trim($endpoint["notes"]) !== ""): ?>
                                            <div class="alert alert-light border mt-3 mb-0 small"><?= rms_api_doc_h($endpoint["notes"]) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    $(document).on("click", ".api-copy-btn", function () {
        const target = $($(this).attr("data-copy-target"));
        const text = target.text();
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text);
            toastr.success("Copied.", "API Docs", {closeButton: true, tapToDismiss: false});
        }
    });
</script>
