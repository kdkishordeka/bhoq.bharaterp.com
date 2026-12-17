<?php
$error = isset($data["error"]) ? trim($data["error"]) : "";
$company = isset($data["company"]) && is_array($data["company"]) ? $data["company"] : array();
$companyUuid = isset($data["companyUuid"]) ? trim($data["companyUuid"]) : "";
$table = isset($data["table"]) && is_array($data["table"]) ? $data["table"] : array();
$products = isset($data["products"]) && is_array($data["products"]) ? $data["products"] : array();
$sessionKey = isset($data["sessionKey"]) ? trim($data["sessionKey"]) : "";
$rmsSettings = isset($data["rmsSettings"]) && is_array($data["rmsSettings"]) ? $data["rmsSettings"] : array();
$priceRules = isset($data["priceRules"]) && is_array($data["priceRules"]) ? $data["priceRules"] : array();
$companyName = isset($company["COMPANY_NAME"]) ? $company["COMPANY_NAME"] : (isset($company["APP_NAME"]) ? $company["APP_NAME"] : app_name);
$otpRequired = intval(isset($rmsSettings["QR_WHATSAPP_OTP_REQUIRED"]) ? $rmsSettings["QR_WHATSAPP_OTP_REQUIRED"] : 1) > 0;
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($companyName, ENT_QUOTES, "UTF-8") ?> - QR Order</title>
        <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
        <link rel="stylesheet" href="/assets/plugins/tabler-icons/tabler-icons.css">
        <link rel="stylesheet" href="/assets/css/toastr.min.css">
        <link rel="stylesheet" href="/assets/css/rms-module.css">
        <style>
            :root { --qr-primary: #1F123F; --qr-primary-soft: #f3f0fb; }
            body { background: #f5f7fb; }
            .btn-primary {
                background-color: var(--qr-primary);
                border-color: var(--qr-primary);
            }
            .btn-primary:hover,
            .btn-primary:focus,
            .btn-primary:disabled {
                background-color: var(--qr-primary);
                border-color: var(--qr-primary);
            }
            .bg-primary {
                background-color: var(--qr-primary) !important;
            }
            .qr-order-shell { max-width: 680px; margin: 0 auto; min-height: 100vh; padding-bottom: 176px; }
            .qr-otp-gate { align-items: center; background: #f5f7fb; display: flex; justify-content: center; min-height: 100vh; padding: 24px 16px; }
            .qr-otp-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 18px 45px rgba(15, 23, 42, 0.10); max-width: 420px; padding: 28px 22px; width: 100%; }
            .qr-otp-icon { align-items: center; background: #e9e4f7; border-radius: 999px; color: var(--qr-primary); display: inline-flex; font-size: 28px; height: 64px; justify-content: center; width: 64px; }
            .qr-otp-code { font-size: 24px; font-weight: 800; letter-spacing: 8px; text-align: center; }
            .qr-otp-help { color: #667085; font-size: 13px; line-height: 1.45; }
            .qr-order-top { position: sticky; top: 0; z-index: 20; background: #ffffff; border-bottom: 1px solid #e5e7eb; transition: padding .18s ease, box-shadow .18s ease; }
            .qr-order-top.is-compact {
                box-shadow: 0 8px 18px rgba(15, 23, 42, 0.08);
                padding-bottom: 10px !important;
                padding-top: 10px !important;
            }
            .qr-order-top.is-compact .qr-header-row,
            .qr-order-top.is-compact .qr-customer-summary,
            .qr-order-top.is-compact .qr-customer-form {
                display: none !important;
            }
            .qr-header-row {
                align-items: center;
                display: flex;
                gap: 10px;
                justify-content: space-between;
            }
            .qr-company-name {
                color: #111827;
                font-size: 16px;
                font-weight: 800;
                line-height: 1.15;
            }
            .qr-table-label {
                color: #667085;
                font-size: 12px;
                font-weight: 700;
                margin-top: 2px;
            }
            .qr-header-actions {
                display: flex;
                flex: 0 0 auto;
                gap: 8px;
            }
            .qr-icon-btn {
                align-items: center;
                background: #f8fafc;
                border: 1px solid #e5e7eb;
                border-radius: 8px;
                color: #111827;
                display: inline-flex;
                height: 40px;
                justify-content: center;
                position: relative;
                width: 40px;
            }
            .qr-icon-btn i {
                font-size: 20px;
            }
            .qr-icon-btn:active {
                background: var(--qr-primary-soft);
                color: var(--qr-primary);
            }
            .qr-icon-badge {
                align-items: center;
                background: #dc2626;
                border: 2px solid #fff;
                border-radius: 999px;
                color: #fff;
                display: inline-flex;
                font-size: 10px;
                font-weight: 800;
                height: 18px;
                justify-content: center;
                min-width: 18px;
                padding: 0 4px;
                position: absolute;
                right: -4px;
                top: -5px;
            }
            .qr-customer-summary {
                align-items: center;
                background: #f8fafc;
                border: 1px solid #e5e7eb;
                border-radius: 8px;
                display: none;
                justify-content: space-between;
                padding: 8px 10px;
            }
            .qr-customer-summary.show {
                display: flex;
            }
            .qr-customer-form.collapsed {
                display: none;
            }
            .qr-product { border: 1px solid #e5e7eb; border-radius: 8px; background: #ffffff; }
            .qr-product-img { width: 86px; height: 86px; border-radius: 8px; object-fit: cover; background: #eef1f5; flex: 0 0 86px; }
            .qr-product-name {
                color: #111827;
                font-size: 15px;
                line-height: 1.2;
            }
            .qr-product-meta {
                color: #667085;
                font-size: 12px;
                margin-top: 2px;
            }
            .qr-product-price {
                margin-top: 6px;
            }
            .qr-cart-bar { position: fixed; left: 50%; bottom: 0; transform: translateX(-50%); width: min(680px, 100%); background: #ffffff; border-top: 1px solid #e5e7eb; box-shadow: 0 -8px 22px rgba(15, 23, 42, 0.08); z-index: 30; }
            .qr-cart-sheet {
                background: #fff;
                border: 1px solid #e5e7eb;
                border-radius: 12px 12px 0 0;
                box-shadow: 0 -14px 30px rgba(15, 23, 42, 0.12);
                margin: -12px -12px 10px;
                max-height: 72vh;
                overflow: hidden;
                padding: 12px;
            }
            .qr-cart-items { max-height: 44vh; overflow-y: auto; padding-right: 2px; }
            .qr-cart-sheet-handle {
                background: #cbd5e1;
                border-radius: 20px;
                height: 4px;
                margin: 0 auto 10px;
                width: 44px;
            }
            .qr-pill-scroll { overflow-x: auto; white-space: nowrap; scrollbar-width: none; }
            .qr-pill-scroll::-webkit-scrollbar { display: none; }
            .qty-stepper { min-width: 126px; }
            .qty-stepper .btn { width: 40px; height: 40px; padding: 0; border-radius: 8px; }
            .qty-stepper input { width: 42px; height: 40px; text-align: center; padding: 0; font-weight: 800; }
            .qr-product.item-unavailable { opacity: 0.62; border-color: #f1b5b5; background: #fff7f7; }
            .qr-status-card { border: 1px solid #d8d0ef; border-radius: 8px; background: var(--qr-primary-soft); }
            .qr-request-row { border-top: 1px solid #dbeafe; padding-top: 8px; margin-top: 8px; }
            .qr-request-row:first-child { border-top: 0; padding-top: 0; margin-top: 0; }
            .qr-note-chip { margin: 0 6px 6px 0; }
            .qr-live-bill-card { border: 1px solid #dcfce7; border-radius: 8px; background: #f0fdf4; }
            .qr-live-bill-row { border-top: 1px solid #bbf7d0; padding-top: 8px; margin-top: 8px; }
            .qr-live-bill-row:first-child { border-top: 0; padding-top: 0; margin-top: 0; }
            .qr-live-bill-pending { border-top: 1px dashed #86efac; margin-top: 10px; padding-top: 10px; }
            .qr-tracking {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 6px;
                margin-top: 8px;
            }
            .qr-track-step {
                background: #fff;
                border: 1px solid #e5e7eb;
                border-radius: 8px;
                color: #667085;
                min-height: 48px;
                padding: 7px;
                text-align: center;
            }
            .qr-track-step i {
                display: block;
                font-size: 16px;
                margin-bottom: 2px;
            }
            .qr-track-step span {
                display: block;
                font-size: 11px;
                font-weight: 700;
                line-height: 1.1;
            }
            .qr-track-step.is-active {
                border-color: var(--qr-primary);
                color: var(--qr-primary);
                background: var(--qr-primary-soft);
            }
            .qr-track-step.is-done {
                border-color: #16a34a;
                color: #15803d;
                background: #f0fdf4;
            }
            .qr-track-step.is-bad {
                border-color: #dc2626;
                color: #b91c1c;
                background: #fef2f2;
            }
            .qr-product-click {
                cursor: pointer;
            }
            .qr-detail-img {
                width: 100%;
                max-height: 260px;
                object-fit: cover;
                border-radius: 8px;
                background: #eef1f5;
            }
            .qr-detail-meta {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
            }
            .qr-price-old {
                color: #94a3b8;
                font-size: 12px;
                text-decoration: line-through;
            }
            .qr-offer-badge {
                display: inline-flex;
                align-items: center;
                gap: 3px;
                margin-top: 3px;
            }
            .qr-add-btn {
                min-width: 86px;
                min-height: 42px;
                border-radius: 8px;
                font-weight: 800;
            }
            .qr-bottom-nav {
                border-top: 1px solid #eef2f7;
                display: grid;
                grid-template-columns: repeat(5, minmax(0, 1fr));
                gap: 4px;
                margin-top: 10px;
                padding-top: 8px;
            }
            .qr-bottom-nav button {
                align-items: center;
                background: transparent;
                border: 0;
                border-radius: 8px;
                color: #475467;
                display: flex;
                flex-direction: column;
                font-size: 11px;
                font-weight: 700;
                gap: 2px;
                min-height: 46px;
                justify-content: center;
                padding: 5px 3px;
            }
            .qr-bottom-nav button i {
                font-size: 18px;
            }
            .qr-bottom-nav button:active,
            .qr-bottom-nav button.active {
                background: var(--qr-primary-soft);
                color: var(--qr-primary);
            }
        </style>
    </head>
    <body>
        <?php if ($error !== ""): ?>
            <div class="container py-5">
                <div class="alert alert-warning">
                    <h5 class="mb-1">Ordering link unavailable</h5>
                    <div>Please ask the restaurant staff for a fresh table QR code.</div>
                </div>
            </div>
        <?php else: ?>
            <div class="qr-otp-gate <?= $otpRequired ? "" : "d-none" ?>" id="qr_otp_gate">
                <div class="qr-otp-card text-center">
                    <div class="qr-otp-icon mb-3"><i class="ti ti-brand-whatsapp"></i></div>
                    <h3 class="mb-2">Verify your mobile</h3>
                    <p class="qr-otp-help mb-4">Enter your mobile number to receive a one-time password on WhatsApp before viewing this table menu.</p>
                    <div class="text-start">
                        <label class="form-label" for="qr_otp_phone">Mobile number</label>
                        <input type="tel" class="form-control form-control-lg" id="qr_otp_phone" inputmode="tel" autocomplete="tel" maxlength="15" placeholder="Enter mobile number">
                    </div>
                    <button type="button" class="btn btn-primary btn-lg w-100 mt-3" id="qr_send_otp_btn"><i class="ti ti-brand-whatsapp me-1"></i>Send WhatsApp OTP</button>
                    <div class="d-none text-start mt-4" id="qr_otp_verify_panel">
                        <label class="form-label" for="qr_otp_code">WhatsApp OTP</label>
                        <input type="tel" class="form-control form-control-lg qr-otp-code" id="qr_otp_code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="••••••">
                        <div class="qr-otp-help mt-2" id="qr_otp_message">Enter the 6-digit code sent to your WhatsApp.</div>
                        <button type="button" class="btn btn-primary btn-lg w-100 mt-3" id="qr_verify_otp_btn">Verify and continue</button>
                        <button type="button" class="btn btn-link w-100 mt-2" id="qr_resend_otp_btn">Use another number / resend</button>
                    </div>
                    <div class="small text-danger mt-3 d-none" id="qr_otp_error"></div>
                </div>
            </div>
            <div class="qr-order-shell" id="qr_order_app"<?= $otpRequired ? ' style="display:none;"' : "" ?>>
                <div class="qr-order-top p-3">
                    <div class="qr-header-row mb-2">
                        <div class="min-w-0">
                            <div class="qr-company-name text-truncate"><?= htmlspecialchars($companyName, ENT_QUOTES, "UTF-8") ?></div>
                            <div class="qr-table-label">
                                Table No: <?= htmlspecialchars(isset($table["TABLE_NO"]) && $table["TABLE_NO"] !== "" ? $table["TABLE_NO"] : (isset($table["TABLE_NAME"]) ? $table["TABLE_NAME"] : "Table"), ENT_QUOTES, "UTF-8") ?>
                                <?= isset($table["SECTION"]) && $table["SECTION"] !== "" ? " - " . htmlspecialchars($table["SECTION"], ENT_QUOTES, "UTF-8") : "" ?>
                            </div>
                        </div>
                        <div class="qr-header-actions">
                            <button type="button" class="qr-icon-btn" id="qr_customer_toggle_btn" aria-label="Customer details">
                                <i class="ti ti-user"></i>
                            </button>
                            <button type="button" class="qr-icon-btn" id="qr_status_modal_btn" aria-label="Order status">
                                <i class="ti ti-activity"></i>
                                <span class="qr-icon-badge d-none" id="qr_status_badge">0</span>
                                <span class="visually-hidden" id="qr_status_mini_text">No accepted item yet</span>
                            </button>
                        </div>
                    </div>
                    <div class="qr-customer-summary show mb-2" id="qr_customer_summary">
                        <div>
                            <div class="small text-muted">Customer</div>
                            <div class="fw-semibold" id="qr_customer_summary_text">Guest</div>
                        </div>
                    </div>
                    <div class="row g-2 qr-customer-form collapsed" id="qr_customer_form">
                        <div class="col-7">
                            <label class="form-label small mb-1">Name</label>
                            <input type="text" class="form-control form-control-sm" id="qr_customer_name" placeholder="Your name">
                        </div>
                        <div class="col-5">
                            <label class="form-label small mb-1">Covers</label>
                            <input type="number" min="1" max="50" step="1" class="form-control form-control-sm" id="qr_guest_count" value="1">
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-1">Phone</label>
                            <input type="tel" class="form-control form-control-sm" id="qr_customer_phone" placeholder="Mobile number">
                        </div>
                    </div>
                    <div class="input-icon-start position-relative mt-2">
                        <input type="text" class="form-control" id="qr_product_search" placeholder="Search item, code, category" autocomplete="off">
                    </div>
                    <div class="qr-pill-scroll mt-2" id="qr_category_filters"></div>
                </div>

                <div class="p-3">
                    <div class="alert alert-warning d-none" id="qr_failed_order_notice">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div>
                                <div class="fw-semibold">Order not sent</div>
                                <div class="small" id="qr_failed_order_message">Your cart is saved. Please retry when network is stable.</div>
                            </div>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-warning" id="qr_retry_failed_order_btn">Retry</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="qr_dismiss_failed_order_btn">Hide</button>
                            </div>
                        </div>
                    </div>
                    <div class="row g-2" id="qr_product_list"></div>
                </div>
            </div>

            <div class="qr-cart-bar p-3" id="qr_order_cart_bar"<?= $otpRequired ? ' style="display:none;"' : "" ?>>
                <div class="collapse" id="qr_cart_panel">
                    <div class="qr-cart-sheet">
                        <div class="qr-cart-sheet-handle"></div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <div>
                                <div class="fw-bold">Your Cart</div>
                                <div class="small text-muted" id="qr_cart_sheet_summary">No items added</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="qr_cart_close_btn"><i class="ti ti-chevron-down"></i></button>
                        </div>
                        <div class="qr-cart-items mb-3" id="qr_cart_items"></div>
                        <label class="form-label small mb-1">Order note</label>
                        <textarea class="form-control form-control-sm mb-3" id="qr_order_note" rows="2" placeholder="Any order note"></textarea>
                        <button class="btn btn-primary w-100" id="qr_submit_order_sheet_btn"><i class="ti ti-send me-1"></i>Send Request</button>
                    </div>
                </div>
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#qr_cart_panel">
                        <i class="ti ti-shopping-cart me-1"></i><span id="qr_cart_count">0</span>
                    </button>
                    <div class="flex-fill">
                        <div class="small text-muted">Approx total</div>
                        <div class="fw-bold fs-5" id="qr_cart_total">Rs. 0.00</div>
                    </div>
                    <button class="btn btn-primary" id="qr_submit_order_btn"><i class="ti ti-send me-1"></i>Send Request</button>
                </div>
                <div class="qr-bottom-nav">
                    <button type="button" class="active" id="qr_nav_menu_btn"><i class="ti ti-tools-kitchen-2"></i><span>Menu</span></button>
                    <button type="button" id="qr_nav_requests_btn"><i class="ti ti-clipboard-list"></i><span>Requests</span></button>
                    <button type="button" id="qr_nav_waiter_btn"><i class="ti ti-bell"></i><span>Waiter</span></button>
                    <button type="button" id="qr_nav_bill_btn"><i class="ti ti-receipt"></i><span>Bill</span></button>
                    <button type="button" id="qr_nav_feedback_btn"><i class="ti ti-message-star"></i><span>Feedback</span></button>
                </div>
            </div>

            <div class="modal fade" id="qr_status_modal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-fullscreen-sm-down modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title mb-0">Order Status</h5>
                                <div class="small text-muted">Table No: <?= htmlspecialchars(isset($table["TABLE_NO"]) && $table["TABLE_NO"] !== "" ? $table["TABLE_NO"] : (isset($table["TABLE_NAME"]) ? $table["TABLE_NAME"] : "Table"), ENT_QUOTES, "UTF-8") ?></div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body bg-light">
                            <div class="qr-status-card p-3 mb-3 d-none" id="qr_last_request_status">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <div class="fw-semibold">Recent requests</div>
                                    <span class="small text-muted" id="qr_recent_request_count">0</span>
                                </div>
                                <div id="qr_recent_request_list"></div>
                            </div>
                            <div class="qr-live-bill-card p-3 mb-3" id="qr_live_bill_card">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <div>
                                        <div class="fw-semibold">Live Table Bill</div>
                                        <div class="small text-muted" id="qr_live_bill_subtitle">Accepted items will appear here.</div>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="qr_request_final_bill_btn">Request final bill</button>
                                        <button type="button" class="btn btn-sm btn-outline-success" id="qr_live_bill_refresh_btn"><i class="ti ti-refresh me-1"></i>Refresh</button>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between border rounded bg-white p-2 mb-2">
                                    <div>
                                        <div class="small text-muted">Accepted total</div>
                                        <div class="fw-bold" id="qr_live_bill_total">Rs. 0.00</div>
                                    </div>
                                    <div class="text-end">
                                        <div class="small text-muted">Items</div>
                                        <div class="fw-bold" id="qr_live_bill_item_count">0</div>
                                    </div>
                                </div>
                                <div id="qr_live_bill_items"></div>
                                <div class="qr-live-bill-pending d-none" id="qr_live_bill_pending_wrap">
                                    <div class="small fw-semibold mb-1">Waiting for staff approval</div>
                                    <div id="qr_live_bill_pending"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <script src="/assets/js/jquery-3.7.1.min.js"></script>
        <script src="/assets/js/bootstrap.bundle.min.js"></script>
        <script src="/assets/js/toastr.min.js"></script>
        <script src="/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
        <script src="/assets/js/rms-tax.js"></script>
        <script>
            const tableData = <?= json_encode($table) ?>;
            const products = <?= json_encode($products) ?>;
            const rmsSettings = <?= json_encode($rmsSettings) ?>;
            const priceRuleOptions = <?= json_encode($priceRules) ?>;
            const companyUuid = '<?= htmlspecialchars($companyUuid, ENT_QUOTES, "UTF-8") ?>';
            const qrSessionKey = '<?= htmlspecialchars($sessionKey, ENT_QUOTES, "UTF-8") ?>' || ("day-" + new Date().toISOString().slice(0, 10));
            const qrOtpRequired = <?= $otpRequired ? "true" : "false" ?>;
            const tableStorageKey = "public-qr-order:" + companyUuid + ":" + (tableData.UUID || tableData.ID || "table");
            const storageKey = tableStorageKey + ":" + qrSessionKey;
            const lastOrderKey = storageKey + ":last";
            const lastRequestKey = storageKey + ":last-request";
            const recentRequestKey = storageKey + ":recent-requests";
            const customerProfileKey = storageKey + ":customer-profile";
            const failedOrderDraftKey = storageKey + ":failed-order-draft";
            let cart = [];
            let productSearch = "";
            let categoryFilter = "ALL";
            let savingOrder = false;
            let serviceRequestBusy = false;
            let requestStatusBusy = false;
            let liveBillBusy = false;
            let liveBillItems = [];
            let selectedProductDetail = null;
            let qrOtpAuthenticated = !qrOtpRequired;
            let qrOtpPhone = "";
            let qrOtpBusy = false;

            $(document).ready(() => {
                bindQrOtp();
                loadQrOtpStatus();
                loadCustomerProfile();
                loadCart();
                renderCategories();
                renderProducts();
                renderCart();
                renderSavedRequestStatus();
                loadRecentRequestStatuses();
                loadLiveTableBill();
                setInterval(loadRecentRequestStatuses, 15000);
                setInterval(loadLiveTableBill, 15000);
                $("#qr_product_search").on("input", function () {
                    productSearch = normalizeText($(this).val());
                    renderProducts();
                });
                $("#qr_category_filters").on("click", "button", function () {
                    categoryFilter = $(this).data("category") || "ALL";
                    renderCategories();
                    renderProducts();
                });
                $("#qr_submit_order_btn,#qr_submit_order_sheet_btn").on("click", submitPublicOrder);
                $("#qr_cart_close_btn").on("click", hideQrCartPanel);
                $("#qr_retry_failed_order_btn").on("click", submitPublicOrder);
                $("#qr_dismiss_failed_order_btn").on("click", clearFailedOrderDraft);
                $("#qr_live_bill_refresh_btn").on("click", loadLiveTableBill);
                $("#qr_nav_menu_btn").on("click", () => {
                    scrollToQrSection("#qr_product_list");
                    setActiveBottomNav("#qr_nav_menu_btn");
                });
                $("#qr_nav_requests_btn").on("click", () => {
                    showStatusModal();
                    setActiveBottomNav("#qr_nav_requests_btn");
                });
                $("#qr_nav_waiter_btn").on("click", () => submitServiceRequest("CALL_WAITER", "Call waiter", "Waiter called", "Staff has been notified."));
                $("#qr_nav_bill_btn").on("click", () => {
                    showStatusModal();
                    setActiveBottomNav("#qr_nav_bill_btn");
                });
                $("#qr_request_final_bill_btn").on("click", submitBillRequest);
                $("#qr_nav_feedback_btn").on("click", submitFeedbackRequest);
                $("#qr_status_modal_btn").on("click", showStatusModal);
                $("#qr_customer_toggle_btn").on("click", toggleCustomerForm);
                $("#qr_customer_name,#qr_customer_phone,#qr_guest_count").on("input change", () => {
                    saveCustomerProfile();
                    updateCustomerFormState(false);
                });
                $("#qr_customer_name").on("blur", () => updateCustomerFormState(true));
                let customerInfoBusy = false;
                $("#qr_customer_phone").on("keydown", function (e) {
                    if (e.which === 13) {
                        e.preventDefault();
                        $("#qr_product_search").focus();
                    }
                }).on("blur", function () {
                    const phoneVal = $(this).val();
                    if (phoneDigitCount(phoneVal) >= 6 && !customerInfoBusy) {
                        customerInfoBusy = true;
                        $.ajax({
                            url: "/api/rms_order/public_customer_info/" + encodeURIComponent(companyUuid),
                            type: "GET",
                            data: {
                                phone: phoneVal,
                                COMPANY_UUID: companyUuid,
                                TABLE_UUID: tableData.UUID || "",
                                SESSION_KEY: qrSessionKey
                            },
                            success: (resp) => {
                                customerInfoBusy = false;
                                const json = parseApiResponse(resp);
                                if (json.SUCCESS > 0 && json.RS && json.RS.NAME) {
                                    $("#qr_customer_name").val(json.RS.NAME);
                                    saveCustomerProfile();
                                } else if (($("#qr_customer_name").val() || "").trim() === "") {
                                    $("#qr_customer_name").focus();
                                }
                                updateCustomerFormState(true);
                            },
                            error: () => {
                                customerInfoBusy = false;
                                updateCustomerFormState(true);
                            }
                        });
                    } else {
                        updateCustomerFormState(true);
                    }
                });
                $(window).on("scroll", updateCompactHeader);
                updateCustomerFormState(true);
                updateCompactHeader();
            });

            const parseApiResponse = (resp) => typeof resp === "string" ? JSON.parse(resp) : resp;
            const qrOtpPayload = (phone, otp) => {
                const payload = {
                    COMPANY_UUID: companyUuid,
                    TABLE_UUID: tableData.UUID || "",
                    SESSION_KEY: qrSessionKey,
                    PHONE: normalizePhone(phone || $("#qr_otp_phone").val())
                };
                if (otp !== undefined) {
                    payload.OTP = (otp || $("#qr_otp_code").val() || "").toString().replace(/\D/g, "");
                }
                return payload;
            };
            const showQrOtpError = (message) => {
                $("#qr_otp_error").removeClass("d-none").text(message || "Unable to verify this mobile number.");
            };
            const setQrOtpAuthenticated = (authenticated, phone) => {
                qrOtpAuthenticated = !!authenticated;
                if (!qrOtpAuthenticated) {
                    $("#qr_otp_gate").removeClass("d-none");
                    $("#qr_order_app").hide();
                    $("#qr_order_cart_bar").hide();
                    return;
                }
                qrOtpPhone = normalizePhone(phone || qrOtpPhone || $("#qr_otp_phone").val());
                $("#qr_otp_gate").addClass("d-none");
                $("#qr_order_app").show();
                $("#qr_order_cart_bar").show();
                if (qrOtpPhone) {
                    $("#qr_customer_phone").val(qrOtpPhone).prop("readonly", true).addClass("bg-light");
                    saveCustomerProfile();
                }
                loadRecentRequestStatuses();
                loadLiveTableBill();
            };
            const loadQrOtpStatus = () => {
                if (!qrOtpRequired) {
                    setQrOtpAuthenticated(true, "");
                    return;
                }
                $.ajax({
                    url: "/api/rms_order/public_otp_status/" + encodeURIComponent(companyUuid),
                    type: "GET",
                    data: qrOtpPayload(),
                    success: (resp) => {
                        const json = parseApiResponse(resp);
                        setQrOtpAuthenticated(parseInt(json.AUTHENTICATED || 0) > 0, json.RS && json.RS.PHONE ? json.RS.PHONE : "");
                    },
                    error: () => setQrOtpAuthenticated(false, "")
                });
            };
            const sendQrOtp = () => {
                if (qrOtpBusy) {
                    return;
                }
                const phone = normalizePhone($("#qr_otp_phone").val());
                if (phoneDigitCount(phone) !== 10) {
                    showQrOtpError("Enter a valid 10-digit mobile number.");
                    $("#qr_otp_phone").focus();
                    return;
                }
                qrOtpBusy = true;
                $("#qr_otp_error").addClass("d-none").text("");
                $("#qr_send_otp_btn").prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-1"></span>Sending OTP...');
                $.ajax({
                    url: "/api/rms_order/public_otp_send/" + encodeURIComponent(companyUuid),
                    type: "POST",
                    data: qrOtpPayload(phone),
                    success: (resp) => {
                        const json = parseApiResponse(resp);
                        if (parseInt(json.SUCCESS || 0) > 0 || json.MESSAGE === "OTP_ALREADY_SENT") {
                            $("#qr_otp_phone").val(phone).prop("readonly", true);
                            $("#qr_otp_verify_panel").removeClass("d-none");
                            $("#qr_otp_message").text(json.MESSAGE === "OTP_ALREADY_SENT" ? "A code was already sent. Enter it below." : "Enter the 6-digit code sent to your WhatsApp.");
                            $("#qr_otp_code").val("").focus();
                        } else {
                            showQrOtpError(json.MESSAGE || json.MASSAGE || "Unable to send WhatsApp OTP.");
                        }
                    },
                    error: () => showQrOtpError("Unable to send WhatsApp OTP. Please try again."),
                    complete: () => {
                        qrOtpBusy = false;
                        $("#qr_send_otp_btn").prop("disabled", false).html('<i class="ti ti-brand-whatsapp me-1"></i>Send WhatsApp OTP');
                    }
                });
            };
            const verifyQrOtp = () => {
                if (qrOtpBusy) {
                    return;
                }
                const phone = normalizePhone($("#qr_otp_phone").val());
                const otp = ($("#qr_otp_code").val() || "").toString().replace(/\D/g, "");
                if (phoneDigitCount(phone) !== 10 || otp.length !== 6) {
                    showQrOtpError("Enter the mobile number and 6-digit OTP.");
                    return;
                }
                qrOtpBusy = true;
                $("#qr_otp_error").addClass("d-none").text("");
                $("#qr_verify_otp_btn").prop("disabled", true).text("Verifying...");
                $.ajax({
                    url: "/api/rms_order/public_otp_verify/" + encodeURIComponent(companyUuid),
                    type: "POST",
                    data: qrOtpPayload(phone, otp),
                    success: (resp) => {
                        const json = parseApiResponse(resp);
                        if (parseInt(json.SUCCESS || 0) > 0 && parseInt(json.AUTHENTICATED || 0) > 0) {
                            setQrOtpAuthenticated(true, phone);
                        } else {
                            showQrOtpError(json.MESSAGE || json.MASSAGE || "Invalid OTP.");
                        }
                    },
                    error: () => showQrOtpError("Unable to verify OTP. Please try again."),
                    complete: () => {
                        qrOtpBusy = false;
                        $("#qr_verify_otp_btn").prop("disabled", false).text("Verify and continue");
                    }
                });
            };
            const bindQrOtp = () => {
                $("#qr_send_otp_btn").on("click", sendQrOtp);
                $("#qr_verify_otp_btn").on("click", verifyQrOtp);
                $("#qr_otp_phone").on("input", function () {
                    $(this).val($(this).val().replace(/[^\d+\s-]/g, ""));
                    $("#qr_otp_error").addClass("d-none");
                });
                $("#qr_otp_code").on("input", function () {
                    $(this).val($(this).val().replace(/\D/g, "").slice(0, 6));
                    $("#qr_otp_error").addClass("d-none");
                }).on("keydown", function (event) {
                    if (event.which === 13) {
                        event.preventDefault();
                        verifyQrOtp();
                    }
                });
                $("#qr_resend_otp_btn").on("click", function () {
                    $("#qr_otp_phone").prop("readonly", false).focus();
                    $("#qr_otp_verify_panel").addClass("d-none");
                    $("#qr_send_otp_btn").prop("disabled", false);
                    $("#qr_otp_code").val("");
                    $("#qr_otp_error").addClass("d-none").text("");
                });
            };
            const escapeHtml = (value) => $("<div>").text(value || "").html();
            const setActiveBottomNav = (selector) => {
                $(".qr-bottom-nav button").removeClass("active");
                $(selector).addClass("active");
            };
            const scrollToQrSection = (selector) => {
                const element = document.querySelector(selector);
                if (!element) {
                    return;
                }
                element.scrollIntoView({behavior: "smooth", block: "start"});
            };
            const showQrCartPanel = () => {
                const panel = document.getElementById("qr_cart_panel");
                if (panel && window.bootstrap && bootstrap.Collapse) {
                    bootstrap.Collapse.getOrCreateInstance(panel, {toggle: false}).show();
                }
            };
            const hideQrCartPanel = () => {
                const panel = document.getElementById("qr_cart_panel");
                if (panel && window.bootstrap && bootstrap.Collapse) {
                    bootstrap.Collapse.getOrCreateInstance(panel, {toggle: false}).hide();
                }
            };
            const showStatusModal = () => {
                loadRecentRequestStatuses();
                loadLiveTableBill();
                const modal = document.getElementById("qr_status_modal");
                if (modal && window.bootstrap && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            };
            const updateCompactHeader = () => {
                const formOpen = !$("#qr_customer_form").hasClass("collapsed");
                $(".qr-order-top").toggleClass("is-compact", window.scrollY > 80 && !formOpen);
            };
            const customerFormReady = () => {
                const profile = customerProfilePayload();
                const phoneRequired = parseInt(rmsSettings.QR_CUSTOMER_MOBILE_REQUIRED || 1) > 0;
                return profile.CUSTOMER_NAME.length >= 2 && (!phoneRequired || phoneDigitCount(profile.CUSTOMER_PHONE) >= 7);
            };
            const updateCustomerSummary = () => {
                const profile = customerProfilePayload();
                const name = profile.CUSTOMER_NAME || "Guest";
                const phone = profile.CUSTOMER_PHONE ? " · " + profile.CUSTOMER_PHONE : "";
                $("#qr_customer_summary_text").text(name + " · " + profile.GUEST_COUNT + " cover" + (profile.GUEST_COUNT > 1 ? "s" : "") + phone);
            };
            const collapseCustomerForm = () => {
                updateCustomerSummary();
                $("#qr_customer_form").addClass("collapsed");
                $("#qr_customer_summary").addClass("show");
                updateCompactHeader();
            };
            const expandCustomerForm = () => {
                $(".qr-order-top").removeClass("is-compact");
                $("#qr_customer_form").removeClass("collapsed");
                $("#qr_customer_summary").removeClass("show");
            };
            const toggleCustomerForm = () => {
                if ($("#qr_customer_form").hasClass("collapsed")) {
                    expandCustomerForm();
                } else {
                    collapseCustomerForm();
                }
            };
            const updateCustomerFormState = (allowCollapse) => {
                updateCustomerSummary();
                if (allowCollapse && customerFormReady()) {
                    collapseCustomerForm();
                } else if (!allowCollapse && !customerFormReady() && !$("#qr_customer_form").hasClass("collapsed")) {
                    expandCustomerForm();
                }
            };
            const showIngredientShortagePopup = (json, title = "Ingredient stock short") => {
                const rows = Array.isArray(json && json.RS) ? json.RS : [];
                if (rows.length === 0) {
                    Swal.fire(title, "Ingredient stock is not enough for one or more recipe items.", "warning");
                    return;
                }
                const htmlRows = rows.slice(0, 12).map(row => {
                    const ingredient = row.RAW_ITEM_NAME || row.ITEM_NAME || "Ingredient";
                    const menu = row.FINISHED_ITEM_NAME || row.MENU_ITEM_NAME || "-";
                    const required = parseFloat(row.REQUIRED_QNTY || row.QNTY || 0);
                    const available = parseFloat(row.AVAILABLE_QNTY || 0);
                    const shortage = parseFloat(row.SHORTAGE_QNTY || Math.max(0, required - available));
                    const unit = row.UNIT || "";
                    return `<tr><td><div class="fw-semibold">${escapeHtml(ingredient)}</div><div class="small text-muted">${escapeHtml(menu)}</div></td><td class="text-end">${required.toFixed(3)} ${escapeHtml(unit)}</td><td class="text-end">${available.toFixed(3)} ${escapeHtml(unit)}</td><td class="text-end text-danger fw-semibold">${shortage.toFixed(3)} ${escapeHtml(unit)}</td></tr>`;
                }).join("");
                Swal.fire({
                    title: title,
                    icon: "warning",
                    width: 820,
                    html: `<div class="table-responsive text-start"><table class="table table-sm mb-0"><thead><tr><th>Ingredient / Menu</th><th class="text-end">Required</th><th class="text-end">Available</th><th class="text-end">Short</th></tr></thead><tbody>${htmlRows}</tbody></table></div>`,
                    confirmButtonText: "OK"
                });
            };
            const productByPricingId = (pricingId) => products.find(row => parseInt(row.ID) === parseInt(pricingId));
            const isProductUnavailable = (product) => {
                return !!product && (parseInt(product.RMS_UNAVAILABLE || 0) > 0 || (product.RMS_AVAILABILITY_STATUS || "AVAILABLE").toString().toUpperCase() === "UNAVAILABLE");
            };
            const showUnavailableProductMessage = (product) => {
                const reason = product && product.RMS_UNAVAILABLE_REASON ? " Reason: " + product.RMS_UNAVAILABLE_REASON : "";
                toastr.error((product && product.ITEM_NAME ? product.ITEM_NAME : "This item") + " is unavailable." + reason, "QR Order", {closeButton: true, tapToDismiss: false});
            };
            const unavailableCartItems = () => cart.filter(item => isProductUnavailable(productByPricingId(item.PRICING_ID)));
            const normalizeText = (value) => (value || "").toString().toLowerCase().replace(/\s+/g, " ").trim();
            const toNumber = (value) => {
                const parsed = parseFloat(value);
                return isNaN(parsed) ? 0 : parsed;
            };
            const formatMoney = (value) => toNumber(value).toFixed(2);
            const customerPrice = (product, pricing, price) => {
                if (!pricing.exclusive) {
                    return price;
                }
                const line = {...product, ID: 0, PRICE_INCL_TAX: 0, PRICE_EXCL_TAX: price};
                RmsTax.updateOrderLine(line, 1, rmsSettings.TAX_CALCULATION_MODE);
                return line.PRICE_INCL_TAX;
            };
            const productPriceInfo = (product) => {
                const pricing = RmsTax.productPrices(product, rmsSettings.TAX_CALCULATION_MODE);
                const rule = !pricing.fixed && Number(rmsSettings.HAPPY_HOUR_AUTO_APPLY ?? 1) > 0
                        ? RmsTax.findPriceRule(priceRuleOptions, {PRICING_ID: product.ID, ITEM_ID: product.INV_ID}, "DINE_IN")
                        : null;
                const regular = customerPrice(product, pricing, pricing.price);
                const offer = rule ? customerPrice(product, pricing, RmsTax.rulePrice(pricing.price, rule)) : regular;
                return {
                    regular,
                    offer,
                    hasOffer: rule && offer < regular,
                    rule
                };
            };
            const offerLabel = ({rule, regular, offer}) => {
                if (!rule) {
                    return "";
                }
                const type = String(rule.DISCOUNT_TYPE || "").trim().toUpperCase();
                if (type === "FIXED_PRICE") {
                    return "Offer price";
                }
                if (type === "AMOUNT") {
                    return "Rs. " + formatMoney(regular - offer) + " off";
                }
                return formatMoney(rule.DISCOUNT_VALUE) + "% off";
            };
            const productPriceHtml = (product) => {
                const price = productPriceInfo(product);
                if (!price.hasOffer) {
                    return `<div class="fw-bold">Rs. ${formatMoney(price.offer)}</div>`;
                }
                return `<div class="fw-bold text-success">Rs. ${formatMoney(price.offer)}</div>
                    <div><span class="qr-price-old">Rs. ${formatMoney(price.regular)}</span> <span class="badge bg-success qr-offer-badge"><i class="ti ti-discount-2"></i>${escapeHtml(offerLabel(price))}</span></div>
                    <div class="small text-success">${escapeHtml(price.rule.RULE_NAME || "")}</div>`;
            };
            const normalizePhone = (value) => (value || "").toString().replace(/[^\d+]/g, "").replace(/(?!^)\+/g, "");
            const phoneDigitCount = (value) => (value || "").toString().replace(/\D/g, "").length;
            const customerProfilePayload = () => {
                const guestCount = Math.min(50, Math.max(1, parseInt($("#qr_guest_count").val() || 1)));
                return {
                    CUSTOMER_NAME: ($("#qr_customer_name").val() || "").replace(/\s+/g, " ").trim(),
                    CUSTOMER_PHONE: normalizePhone($("#qr_customer_phone").val()),
                    GUEST_COUNT: guestCount
                };
            };
            const loadCustomerProfile = () => {
                try {
                    const profile = JSON.parse(localStorage.getItem(customerProfileKey)) || {};
                    if (profile.CUSTOMER_NAME) {
                        $("#qr_customer_name").val(profile.CUSTOMER_NAME);
                    }
                    if (profile.CUSTOMER_PHONE) {
                        $("#qr_customer_phone").val(profile.CUSTOMER_PHONE);
                    }
                    if (parseInt(profile.GUEST_COUNT || 0) > 0) {
                        $("#qr_guest_count").val(parseInt(profile.GUEST_COUNT));
                    }
                } catch (e) {
                }
            };
            const saveCustomerProfile = () => {
                const profile = customerProfilePayload();
                $("#qr_guest_count").val(profile.GUEST_COUNT);
                if (($("#qr_customer_phone").val() || "").trim() !== profile.CUSTOMER_PHONE) {
                    $("#qr_customer_phone").val(profile.CUSTOMER_PHONE);
                }
                localStorage.setItem(customerProfileKey, JSON.stringify(profile));
            };
            const loadCart = () => {
                try {
                    cart = JSON.parse(localStorage.getItem(storageKey)) || [];
                } catch (e) {
                    cart = [];
                }
            };
            const persistCart = () => localStorage.setItem(storageKey, JSON.stringify(cart));
            const saveFailedOrderDraft = (message) => {
                if (!Array.isArray(cart) || cart.length === 0) {
                    return;
                }
                localStorage.setItem(failedOrderDraftKey, JSON.stringify({
                    failedOn: Date.now(),
                    message: message || "Your cart is saved. Please retry when network is stable.",
                    itemCount: cart.reduce((sum, item) => sum + parseInt(item.QNTY || 0), 0),
                    total: cartTotal(),
                    note: ($("#qr_order_note").val() || "").trim()
                }));
                renderFailedOrderDraftNotice();
            };
            const clearFailedOrderDraft = () => {
                localStorage.removeItem(failedOrderDraftKey);
                renderFailedOrderDraftNotice();
            };
            const renderFailedOrderDraftNotice = () => {
                let draft = null;
                try {
                    draft = JSON.parse(localStorage.getItem(failedOrderDraftKey)) || null;
                } catch (e) {
                    draft = null;
                }
                if (!draft || !Array.isArray(cart) || cart.length === 0) {
                    $("#qr_failed_order_notice").addClass("d-none");
                    return;
                }
                const time = draft.failedOn ? new Date(parseInt(draft.failedOn)).toLocaleTimeString([], {hour: "2-digit", minute: "2-digit"}) : "";
                const suffix = time ? " Last failed at " + time + "." : "";
                $("#qr_failed_order_message").text((draft.message || "Your cart is saved. Please retry when network is stable.") + suffix);
                $("#qr_failed_order_notice").removeClass("d-none");
            };
            const loadLastRequest = () => {
                try {
                    return JSON.parse(localStorage.getItem(lastRequestKey)) || null;
                } catch (e) {
                    return null;
                }
            };
            const normalizeRequestRow = (row) => {
                if (!row || !row.ID) {
                    return null;
                }
                return {
                    ID: parseInt(row.ID),
                    UUID: row.UUID || "",
                    TOKEN_NO: row.TOKEN_NO || ("QR-" + row.ID),
                    REQUEST_TYPE: row.REQUEST_TYPE || "ORDER",
                    REQUEST_TYPE_LABEL: row.REQUEST_TYPE_LABEL || "Order",
                    STATUS: row.STATUS || "PENDING",
                    KOT_VCH_NO: row.KOT_VCH_NO || "",
                    REJECT_REASON: row.REJECT_REASON || "",
                    CREATE_ON: row.CREATE_ON || 0,
                    ITEMS: Array.isArray(row.ITEMS) ? row.ITEMS : [],
                    savedOn: row.savedOn || Date.now()
                };
            };
            const loadRecentRequests = () => {
                let rows = [];
                try {
                    rows = JSON.parse(localStorage.getItem(recentRequestKey)) || [];
                    rows = Array.isArray(rows) ? rows : [];
                } catch (e) {
                    rows = [];
                }
                const lastRequest = loadLastRequest();
                if (lastRequest && lastRequest.ID && !rows.some(row => parseInt(row.ID) === parseInt(lastRequest.ID))) {
                    rows.unshift(lastRequest);
                }
                return rows.map(normalizeRequestRow).filter(row => row && row.ID).slice(0, 5);
            };
            const saveRecentRequests = (rows) => {
                const seen = {};
                const normalized = [];
                (Array.isArray(rows) ? rows : []).forEach(row => {
                    row = normalizeRequestRow(row);
                    if (!row || seen[row.ID]) {
                        return;
                    }
                    seen[row.ID] = true;
                    normalized.push(row);
                });
                normalized.sort((a, b) => parseInt(b.savedOn || 0) - parseInt(a.savedOn || 0));
                localStorage.setItem(recentRequestKey, JSON.stringify(normalized.slice(0, 5)));
                renderRecentRequestStatuses();
            };
            const saveLastRequest = (row) => {
                const payload = normalizeRequestRow(row);
                if (!payload) {
                    return;
                }
                localStorage.setItem(lastRequestKey, JSON.stringify(payload));
                const rows = loadRecentRequests().filter(item => parseInt(item.ID) !== parseInt(payload.ID));
                rows.unshift(payload);
                saveRecentRequests(rows);
            };
            const loadLastOrder = () => {
                try {
                    const lastOrder = JSON.parse(localStorage.getItem(lastOrderKey)) || {};
                    lastOrder.cart = Array.isArray(lastOrder.cart) ? lastOrder.cart : [];
                    return lastOrder;
                } catch (e) {
                    return {cart: []};
                }
            };
            const saveLastOrder = (orderCart, note) => {
                if (!Array.isArray(orderCart) || orderCart.length === 0) {
                    return;
                }
                localStorage.setItem(lastOrderKey, JSON.stringify({
                    cart: orderCart,
                    note: note || "",
                    savedOn: Date.now()
                }));
            };
            const productImage = (product) => {
                const image = product.IMAGE || product.PRODUCT_IMAGE || product.IMG || "";
                return image !== "" ? image : "/assets/img/products/pos-product-01.png";
            };
            const requestAgeMinutes = (row) => {
                const created = parseInt(row && row.CREATE_ON ? row.CREATE_ON : 0);
                return created > 0 ? Math.max(0, Math.floor((Date.now() / 1000 - created) / 60)) : 0;
            };
            const requestSlaMinutes = (row) => {
                const type = (row && row.REQUEST_TYPE ? row.REQUEST_TYPE : "ORDER").toString().toUpperCase();
                const sla = {CALL_WAITER: 2, BILL_REQUEST: 3, ORDER: 5, FEEDBACK: 10};
                return sla[type] || 5;
            };
            const requestWaitMessage = (row) => {
                const status = (row && row.STATUS ? row.STATUS : "PENDING").toString().toUpperCase();
                if (status !== "PENDING") {
                    return "";
                }
                const age = requestAgeMinutes(row);
                const sla = requestSlaMinutes(row);
                if (age >= sla) {
                    return "Taking longer than usual. Staff has your request.";
                }
                const remaining = Math.max(1, sla - age);
                const type = (row && row.REQUEST_TYPE ? row.REQUEST_TYPE : "ORDER").toString().toUpperCase();
                if (type === "CALL_WAITER") {
                    return "Staff usually responds within " + remaining + " min.";
                }
                if (type === "BILL_REQUEST") {
                    return "Bill usually arrives within " + remaining + " min.";
                }
                if (type === "FEEDBACK") {
                    return "Feedback is usually reviewed within " + remaining + " min.";
                }
                return "Order is usually accepted within " + remaining + " min.";
            };
            const canEscalateRequest = (row) => {
                const status = (row && row.STATUS ? row.STATUS : "PENDING").toString().toUpperCase();
                const type = (row && row.REQUEST_TYPE ? row.REQUEST_TYPE : "ORDER").toString().toUpperCase();
                return status === "PENDING" && type !== "CALL_WAITER" && requestAgeMinutes(row) >= requestSlaMinutes(row);
            };
            const escalateLateRequest = (id) => {
                const row = loadRecentRequests().find(request => parseInt(request.ID || 0) === parseInt(id || 0));
                if (!row) {
                    return;
                }
                const label = row.REQUEST_TYPE_LABEL || row.REQUEST_TYPE || "request";
                const token = row.TOKEN_NO || ("QR-" + row.ID);
                submitServiceRequest("CALL_WAITER", "Call waiter", "Waiter called", "Staff has been notified.", "Follow-up for late " + token + " " + label);
            };
            const requestStatusInfo = (row) => {
                const status = (row && row.STATUS ? row.STATUS : "PENDING").toString().toUpperCase();
                const type = (row && row.REQUEST_TYPE ? row.REQUEST_TYPE : "ORDER").toString().toUpperCase();
                const label = row && row.REQUEST_TYPE_LABEL ? row.REQUEST_TYPE_LABEL : "Order";
                const token = row && row.TOKEN_NO ? row.TOKEN_NO : "";
                const title = (token ? token + " - " : "") + label;
                if (status === "REJECTED") {
                    return {badge: "Rejected", cls: "bg-danger", title, message: row.REJECT_REASON ? "Rejected: " + row.REJECT_REASON : "Request was rejected by staff."};
                }
                if (status === "APPROVED") {
                    if (type === "ORDER") {
                        return {badge: "Accepted", cls: "bg-success", title, message: row.KOT_VCH_NO ? "Accepted by staff. KOT: " + row.KOT_VCH_NO : "Accepted by staff."};
                    }
                    return {badge: "Done", cls: "bg-success", title, message: "Handled by staff."};
                }
                return {badge: "Pending", cls: "bg-warning", title, message: "Sent to staff. Waiting for confirmation."};
            };
            const trackingClass = (done, active, bad) => {
                if (bad) {
                    return "is-bad";
                }
                if (done) {
                    return "is-done";
                }
                if (active) {
                    return "is-active";
                }
                return "";
            };
            const requestKotItems = (row) => {
                const kotNo = (row && row.KOT_VCH_NO ? row.KOT_VCH_NO : "").toString();
                if (kotNo === "") {
                    return [];
                }
                return liveBillItems.filter(item => (item.KOT_NO || "").toString() === kotNo);
            };
            const requestTrackingHtml = (row) => {
                const status = (row && row.STATUS ? row.STATUS : "PENDING").toString().toUpperCase();
                const type = (row && row.REQUEST_TYPE ? row.REQUEST_TYPE : "ORDER").toString().toUpperCase();
                if (type !== "ORDER") {
                    const done = status === "APPROVED";
                    const rejected = status === "REJECTED";
                    return `<div class="qr-tracking">
                        <div class="qr-track-step is-done"><i class="ti ti-send"></i><span>Sent</span></div>
                        <div class="qr-track-step ${trackingClass(done, status === "PENDING", rejected)}"><i class="ti ti-user-check"></i><span>${rejected ? "Rejected" : (done ? "Done" : "Waiting")}</span></div>
                        <div class="qr-track-step"><i class="ti ti-bell"></i><span>Staff</span></div>
                        <div class="qr-track-step"><i class="ti ti-circle-check"></i><span>Closed</span></div>
                    </div>`;
                }
                const rejected = status === "REJECTED";
                const accepted = status === "APPROVED";
                const kotItems = requestKotItems(row);
                const kitchenStatuses = kotItems.map(item => (item.KITCHEN_STATUS || "").toString().toUpperCase());
                const hasPreparing = kitchenStatuses.some(value => ["PREPARING", "READY", "SERVED"].includes(value));
                const hasReady = kitchenStatuses.some(value => ["READY", "SERVED"].includes(value));
                const allServed = kitchenStatuses.length > 0 && kitchenStatuses.every(value => value === "SERVED");
                return `<div class="qr-tracking">
                    <div class="qr-track-step is-done"><i class="ti ti-send"></i><span>Sent</span></div>
                    <div class="qr-track-step ${trackingClass(accepted, status === "PENDING", rejected)}"><i class="ti ti-clipboard-check"></i><span>${rejected ? "Rejected" : (accepted ? "Accepted" : "Waiting")}</span></div>
                    <div class="qr-track-step ${trackingClass(hasReady, accepted && !hasReady, false)}"><i class="ti ti-chef-hat"></i><span>${hasReady ? "Ready" : (hasPreparing ? "Preparing" : "Kitchen")}</span></div>
                    <div class="qr-track-step ${trackingClass(allServed, hasReady && !allServed, false)}"><i class="ti ti-tools-kitchen-2"></i><span>${allServed ? "Served" : "Serve"}</span></div>
                </div>`;
            };
            const renderRecentRequestStatuses = () => {
                const rows = loadRecentRequests();
                const list = $("#qr_recent_request_list");
                list.empty();
                if (rows.length === 0) {
                    $("#qr_last_request_status").addClass("d-none");
                    return;
                }
                $("#qr_last_request_status").removeClass("d-none");
                $("#qr_recent_request_count").text(rows.length + " saved");
                rows.forEach(row => {
                    const info = requestStatusInfo(row);
                    const time = parseInt(row.CREATE_ON || 0) > 0 ? new Date(parseInt(row.CREATE_ON) * 1000).toLocaleTimeString([], {hour: "2-digit", minute: "2-digit"}) : "";
                    const escalation = canEscalateRequest(row) ? `<button type="button" class="btn btn-sm btn-outline-primary mt-1" onclick="escalateLateRequest(${parseInt(row.ID)})"><i class="ti ti-bell me-1"></i>Call Waiter</button>` : "";
                    list.append(`
                        <div class="qr-request-row">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <div>
                                    <div class="fw-semibold">${escapeHtml(info.title)}</div>
                                    <div class="small">${escapeHtml(info.message)}</div>
                                    ${requestWaitMessage(row) ? `<div class="small ${requestAgeMinutes(row) >= requestSlaMinutes(row) ? "text-danger fw-semibold" : "text-muted"}">${escapeHtml(requestWaitMessage(row))}</div>` : ``}
                                    ${time ? `<div class="small text-muted">${escapeHtml(time)}</div>` : ``}
                                    ${escalation}
                                    ${requestTrackingHtml(row)}
                                </div>
                                <span class="badge ${info.cls}">${escapeHtml(info.badge)}</span>
                            </div>
                        </div>
                    `);
                });
                updateStatusMiniBar();
            };
            const renderSavedRequestStatus = () => renderRecentRequestStatuses();
            const loadRecentRequestStatuses = () => {
                if (qrOtpRequired && !qrOtpAuthenticated) {
                    return;
                }
                const rows = loadRecentRequests();
                const ids = rows.map(row => parseInt(row.ID || 0)).filter(id => id > 0);
                if (ids.length === 0 || requestStatusBusy) {
                    return;
                }
                requestStatusBusy = true;
                $.ajax({
                    url: "/api/rms_order/public_order_request_status/" + encodeURIComponent(companyUuid),
                    type: "GET",
                    data: {
                        COMPANY_UUID: companyUuid,
                        TABLE_UUID: tableData.UUID || "",
                        REQUEST_IDS: ids.join(",")
                    },
                    success: (resp) => {
                        const json = parseApiResponse(resp);
                        if (parseInt(json.SUCCESS) > 0 && json.RS) {
                            const freshRows = Array.isArray(json.RS) ? json.RS : [json.RS];
                            const freshMap = {};
                            freshRows.forEach(row => freshMap[parseInt(row.ID || 0)] = row);
                            const merged = rows.map(row => freshMap[parseInt(row.ID)] ? Object.assign({}, row, freshMap[parseInt(row.ID)], {savedOn: row.savedOn || Date.now()}) : row);
                            saveRecentRequests(merged);
                        }
                    },
                    complete: () => {
                        requestStatusBusy = false;
                    }
                });
            };
            const liveBillKitchenBadge = (status) => {
                status = (status || "SENT_TO_KITCHEN").toString().toUpperCase();
                const labels = {
                    SENT_TO_KITCHEN: "Sent",
                    PREPARING: "Preparing",
                    READY: "Ready",
                    SERVED: "Served",
                    HOLD: "Hold"
                };
                const classes = {
                    SENT_TO_KITCHEN: "bg-secondary",
                    PREPARING: "bg-warning text-dark",
                    READY: "bg-success",
                    SERVED: "bg-primary",
                    HOLD: "bg-info"
                };
                return `<span class="badge ${classes[status] || "bg-secondary"}">${escapeHtml(labels[status] || status)}</span>`;
            };
            const renderLiveTableBill = (payload) => {
                const data = payload && payload.RS ? payload.RS : {};
                const summary = data.SUMMARY || payload.SUMMARY || {};
                const items = Array.isArray(data.ITEMS) ? data.ITEMS : [];
                const pending = Array.isArray(data.PENDING_REQUESTS) ? data.PENDING_REQUESTS : [];
                liveBillItems = items;
                $("#qr_live_bill_total").text("Rs. " + formatMoney(summary.ACCEPTED_TOTAL || 0));
                $("#qr_live_bill_item_count").text(parseInt(summary.ACCEPTED_ITEM_COUNT || 0));
                $("#qr_live_bill_subtitle").text(items.length > 0 ? "Accepted by restaurant staff." : "Accepted items will appear here.");

                const itemWrap = $("#qr_live_bill_items");
                itemWrap.empty();
                if (items.length === 0) {
                    itemWrap.html('<div class="text-muted text-center bg-white border rounded p-3">No accepted KOT item yet.</div>');
                } else {
                    itemWrap.html(items.slice(0, 8).map(item => `
                        <div class="qr-live-bill-row">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <div>
                                    <div class="fw-semibold">${escapeHtml(item.ITEM_NAME || "Item")} <span class="text-muted">x${parseFloat(item.QNTY || 0)}</span></div>
                                    ${item.DESCRIPTION ? `<div class="small text-muted">${escapeHtml(item.DESCRIPTION)}</div>` : ``}
                                    <div class="small text-muted">${escapeHtml(item.KOT_NO || "")}</div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold">Rs. ${formatMoney(item.TOTAL_AMOUNT || 0)}</div>
                                    ${liveBillKitchenBadge(item.KITCHEN_STATUS)}
                                </div>
                            </div>
                        </div>
                    `).join("") + (items.length > 8 ? `<div class="small text-muted mt-2">+${items.length - 8} more accepted items</div>` : ""));
                }

                const pendingWrap = $("#qr_live_bill_pending_wrap");
                const pendingList = $("#qr_live_bill_pending");
                pendingList.empty();
                if (pending.length === 0) {
                    pendingWrap.addClass("d-none");
                } else {
                    pendingWrap.removeClass("d-none");
                    pendingList.html(pending.slice(0, 5).map(row => {
                        const count = Array.isArray(row.ITEMS) ? row.ITEMS.reduce((sum, item) => sum + parseFloat(item.QNTY || 0), 0) : 0;
                        return `<div class="d-flex align-items-center justify-content-between gap-2 small">
                            <span>${escapeHtml(row.TOKEN_NO || ("QR-" + row.ID))} - ${escapeHtml(row.REQUEST_TYPE_LABEL || "Request")}</span>
                            <span class="badge bg-warning text-dark">${count > 0 ? count + " item" : "Pending"}</span>
                        </div>`;
                    }).join(""));
                }
                renderRecentRequestStatuses();
                updateStatusMiniBar(summary, pending.length);
            };
            const updateStatusMiniBar = (summary, pendingCount) => {
                summary = summary || {};
                const recentPending = loadRecentRequests().filter(row => (row.STATUS || "PENDING").toString().toUpperCase() === "PENDING").length;
                const pending = typeof pendingCount === "number" ? Math.max(pendingCount, recentPending) : recentPending;
                const acceptedItems = parseInt(summary.ACCEPTED_ITEM_COUNT || $("#qr_live_bill_item_count").text() || 0);
                const totalText = ($("#qr_live_bill_total").text() || "Rs. 0.00").replace(/^Rs\.\s*/, "Rs. ");
                const parts = [];
                if (pending > 0) {
                    parts.push(pending + " pending");
                }
                if (acceptedItems > 0) {
                    parts.push(acceptedItems + " accepted");
                    parts.push(totalText);
                }
                const badgeCount = pending > 0 ? pending : acceptedItems;
                if (badgeCount > 0) {
                    $("#qr_status_badge").removeClass("d-none").text(badgeCount > 9 ? "9+" : badgeCount);
                } else {
                    $("#qr_status_badge").addClass("d-none").text("0");
                }
                $("#qr_status_mini_text").text(parts.length > 0 ? parts.join(" · ") : "No accepted item yet");
            };
            const loadLiveTableBill = () => {
                if ((qrOtpRequired && !qrOtpAuthenticated) || liveBillBusy || !companyUuid || !(tableData && tableData.UUID)) {
                    return;
                }
                liveBillBusy = true;
                $("#qr_live_bill_refresh_btn").prop("disabled", true);
                $.ajax({
                    url: "/api/rms_order/public_table_bill/" + encodeURIComponent(companyUuid),
                    type: "GET",
                    data: {
                        COMPANY_UUID: companyUuid,
                        TABLE_UUID: tableData.UUID || "",
                        SESSION_KEY: qrSessionKey
                    },
                    success: (resp) => {
                        const json = parseApiResponse(resp);
                        if (parseInt(json.SUCCESS) > 0) {
                            renderLiveTableBill(json);
                        } else {
                            $("#qr_live_bill_subtitle").text(json.MESSAGE || json.MASSAGE || "Live table bill is unavailable.");
                        }
                    },
                    error: () => {
                        $("#qr_live_bill_subtitle").text("Live table bill is temporarily unavailable. Tap Refresh to try again.");
                    },
                    complete: () => {
                        liveBillBusy = false;
                        $("#qr_live_bill_refresh_btn").prop("disabled", false);
                    }
                });
            };
            const productPrice = (product) => productPriceInfo(product).offer;
            const productMatches = (product) => {
                if (categoryFilter === "OFFERS" && !productPriceInfo(product).hasOffer) {
                    return false;
                }
                if (categoryFilter !== "ALL" && categoryFilter !== "OFFERS" && (product.CATEGORY_NAME || "Other") !== categoryFilter) {
                    return false;
                }
                if (productSearch === "") {
                    return true;
                }
                const text = normalizeText([product.ITEM_NAME, product.ITEM_CODE, product.CATEGORY_NAME, product.GROUP_NAME, product.BATCH_NO].join(" "));
                return productSearch.split(" ").every(term => text.indexOf(term) >= 0);
            };
            const renderCategories = () => {
                const hasOffers = products.some(product => productPriceInfo(product).hasOffer);
                const categories = ["ALL"].concat(hasOffers ? ["OFFERS"] : []).concat([...new Set(products.map(product => product.CATEGORY_NAME || "Other"))].sort());
                $("#qr_category_filters").html(categories.map(category => {
                    const active = category === categoryFilter;
                    const label = category === "ALL" ? "All" : (category === "OFFERS" ? "Offers" : category);
                    const icon = category === "OFFERS" ? `<i class="ti ti-discount-2 me-1"></i>` : "";
                    return `<button type="button" class="btn btn-sm btn-outline-primary rms-outline-button me-1" data-category="${escapeHtml(category)}" aria-pressed="${active}">${icon}${escapeHtml(label)}</button>`;
                }).join(""));
            };
            const renderProducts = () => {
                const hideUnavailable = parseInt(rmsSettings.QR_HIDE_UNAVAILABLE_ITEMS || 0) > 0;
                const rows = products.filter(product => productMatches(product) && (!hideUnavailable || !isProductUnavailable(product)));
                const list = $("#qr_product_list");
                list.empty();
                if (rows.length === 0) {
                    list.html('<div class="col-12"><div class="text-center text-muted border rounded p-4 bg-white">No items found</div></div>');
                    return;
                }
                rows.forEach(product => {
                    const qty = cart.filter(item => parseInt(item.PRICING_ID) === parseInt(product.ID)).reduce((sum, item) => sum + parseInt(item.QNTY || 0), 0);
                    const unavailable = isProductUnavailable(product);
                    list.append(`
                        <div class="col-12">
                            <div class="qr-product ${unavailable ? "item-unavailable" : ""} p-2 d-flex align-items-stretch gap-3 qr-product-click" onclick="openProductDetail(${parseInt(product.ID)})">
                                <img class="qr-product-img" src="${escapeHtml(productImage(product))}" alt="">
                                <div class="flex-fill min-w-0 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="fw-semibold qr-product-name">${escapeHtml(product.ITEM_NAME)}</div>
                                        <div class="qr-product-meta">${escapeHtml(product.CATEGORY_NAME || "")}</div>
                                        <div class="qr-product-price">${productPriceHtml(product)}</div>
                                    </div>
                                    ${unavailable ? `<span class="badge bg-danger">Unavailable</span>` : ``}
                                </div>
                                <div class="d-flex align-items-end">
                                    ${qty > 0 ? `
                                        <div class="qty-stepper d-flex align-items-center justify-content-end">
                                            <button class="btn btn-outline-secondary btn-sm" onclick="event.stopPropagation(); changeProductQty(${parseInt(product.ID)}, -1)"><i class="ti ti-minus"></i></button>
                                            <input class="form-control form-control-sm mx-1" value="${qty}" readonly>
                                            <button class="btn btn-primary btn-sm" ${unavailable ? "disabled" : ""} onclick="event.stopPropagation(); changeProductQty(${parseInt(product.ID)}, 1)"><i class="ti ti-plus"></i></button>
                                        </div>
                                    ` : `
                                        <button class="btn btn-primary btn-sm qr-add-btn" ${unavailable ? "disabled" : ""} onclick="event.stopPropagation(); changeProductQty(${parseInt(product.ID)}, 1)"><i class="ti ti-plus me-1"></i>Add</button>
                                    `}
                                </div>
                            </div>
                        </div>
                    `);
                });
            };
            const productDetailText = (product) => {
                const parts = [
                    product.DESCRIPTION || "",
                    product.ITEM_DESCRIPTION || "",
                    product.PRODUCT_DESCRIPTION || ""
                ].map(value => (value || "").toString().trim()).filter(Boolean);
                return parts.length > 0 ? parts[0] : "Ask staff for ingredient or preparation details.";
            };
            const productDetailMetaHtml = (product) => {
                const tags = [];
                if (product.CATEGORY_NAME) {
                    tags.push(product.CATEGORY_NAME);
                }
                if (product.GROUP_NAME) {
                    tags.push(product.GROUP_NAME);
                }
                if (product.ITEM_CODE) {
                    tags.push("Code: " + product.ITEM_CODE);
                }
                if (product.HSN_CODE) {
                    tags.push("HSN: " + product.HSN_CODE);
                }
                const tax = parseFloat(product.TAX_PERCENTAGE || product.GST_PERCENTAGE || 0);
                if (tax > 0) {
                    tags.push("Tax incl. " + tax.toFixed(2) + "%");
                }
                return tags.map(label => `<span class="badge bg-light text-dark border">${escapeHtml(label)}</span>`).join("");
            };
            const openProductDetail = (pricingId) => {
                const product = productByPricingId(pricingId);
                if (!product) {
                    return;
                }
                selectedProductDetail = product;
                const unavailable = isProductUnavailable(product);
                const price = productPriceInfo(product);
                const currentQty = cart.filter(item => parseInt(item.PRICING_ID) === parseInt(product.ID)).reduce((sum, item) => sum + parseInt(item.QNTY || 0), 0);
                Swal.fire({
                    title: escapeHtml(product.ITEM_NAME || "Menu item"),
                    width: 620,
                    showCancelButton: true,
                    showDenyButton: !unavailable,
                    confirmButtonText: unavailable ? "Close" : "Add Item",
                    denyButtonText: "Customize",
                    cancelButtonText: "Close",
                    html: `
                        <div class="text-start">
                            <img class="qr-detail-img mb-3" src="${escapeHtml(productImage(product))}" alt="">
                            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                <div>
                                    <div class="qr-detail-meta mb-2">${productDetailMetaHtml(product)}</div>
                                    <div class="text-muted">${escapeHtml(productDetailText(product))}</div>
                                </div>
                                <div class="text-end">
                                    <div class="small text-muted">Price</div>
                                    <div class="fw-bold fs-5 ${price.hasOffer ? "text-success" : ""}">Rs. ${formatMoney(price.offer)}</div>
                                    ${price.hasOffer ? `<div><span class="qr-price-old">Rs. ${formatMoney(price.regular)}</span></div><div class="badge bg-success">${escapeHtml(offerLabel(price))}</div><div class="small text-success">${escapeHtml(price.rule.RULE_NAME || "")}</div>` : ``}
                                    ${currentQty > 0 ? `<div class="badge bg-primary mt-1">In cart x${currentQty}</div>` : ``}
                                </div>
                            </div>
                            ${unavailable ? `<div class="alert alert-danger mb-0">Currently unavailable.${product.RMS_UNAVAILABLE_REASON ? " " + escapeHtml(product.RMS_UNAVAILABLE_REASON) : ""}</div>` : ``}
                        </div>
                    `
                }).then(result => {
                    if (unavailable) {
                        return;
                    }
                    if (result.isConfirmed) {
                        changeProductQty(parseInt(product.ID), 1);
                    } else if (result.isDenied) {
                        addCustomizedProduct(product);
                    }
                });
            };
            const addCustomizedProduct = (product) => {
                const chips = ["Less spicy", "Medium spicy", "Extra spicy", "No onion", "No garlic", "Jain", "Extra cheese", "Parcel"];
                const chipHtml = chips.map(label => `<button type="button" class="btn btn-sm btn-outline-secondary qr-note-chip" data-note="${escapeHtml(label)}">${escapeHtml(label)}</button>`).join("");
                Swal.fire({
                    title: "Customize " + (product.ITEM_NAME || "item"),
                    html: `
                        <div class="text-start">
                            <div class="small text-muted mb-2">Add kitchen instruction for this item.</div>
                            <div class="mb-2">${chipHtml}</div>
                            <textarea class="form-control" id="qr_detail_note_input" rows="4" placeholder="Example: less spicy, no onion"></textarea>
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: "Add",
                    didOpen: () => {
                        $(".qr-note-chip").on("click", function () {
                            const note = ($(this).data("note") || "").toString();
                            const input = $("#qr_detail_note_input");
                            const current = (input.val() || "").trim();
                            const parts = current === "" ? [] : current.split(",").map(part => part.trim()).filter(Boolean);
                            if (!parts.map(part => part.toLowerCase()).includes(note.toLowerCase())) {
                                parts.push(note);
                            }
                            input.val(parts.join(", "));
                        });
                    },
                    preConfirm: () => ($("#qr_detail_note_input").val() || "").trim()
                }).then(result => {
                    if (!result.isConfirmed) {
                        return;
                    }
                    cart.push({
                        PRICING_ID: parseInt(product.ID),
                        ITEM_NAME: product.ITEM_NAME,
                        QNTY: 1,
                        DESCRIPTION: result.value || "",
                        PRICE: productPrice(product)
                    });
                    persistCart();
                    renderProducts();
                    renderCart();
                    toastr.success("Item added to cart.", "QR Order", {closeButton: true, tapToDismiss: false});
                });
            };
            const changeProductQty = (pricingId, delta) => {
                pricingId = parseInt(pricingId);
                const product = products.find(row => parseInt(row.ID) === pricingId);
                if (!product) {
                    return;
                }
                if (delta > 0) {
                    if (isProductUnavailable(product)) {
                        showUnavailableProductMessage(product);
                        return;
                    }
                    const existing = cart.find(item => parseInt(item.PRICING_ID) === pricingId && (item.DESCRIPTION || "") === "");
                    if (existing) {
                        existing.QNTY = parseInt(existing.QNTY || 0) + 1;
                    } else {
                        cart.push({PRICING_ID: pricingId, ITEM_NAME: product.ITEM_NAME, QNTY: 1, DESCRIPTION: "", PRICE: productPrice(product)});
                    }
                } else {
                    const index = cart.map((item, i) => ({item, i})).filter(row => parseInt(row.item.PRICING_ID) === pricingId).map(row => row.i).pop();
                    if (index >= 0) {
                        cart[index].QNTY = parseInt(cart[index].QNTY || 0) - 1;
                        if (cart[index].QNTY <= 0) {
                            cart.splice(index, 1);
                        }
                    }
                }
                persistCart();
                renderProducts();
                renderCart();
            };
            const changeCartItemQty = (index, delta) => {
                const item = cart[index];
                if (!item) {
                    return;
                }
                const product = productByPricingId(item.PRICING_ID);
                if (delta > 0 && isProductUnavailable(product)) {
                    showUnavailableProductMessage(product);
                    return;
                }
                item.QNTY = parseInt(item.QNTY || 0) + parseInt(delta || 0);
                if (item.QNTY <= 0) {
                    cart.splice(index, 1);
                }
                persistCart();
                renderProducts();
                renderCart();
            };
            const removeCartItem = (index) => {
                if (!cart[index]) {
                    return;
                }
                cart.splice(index, 1);
                persistCart();
                renderProducts();
                renderCart();
            };
            const repeatLastOrder = () => {
                const lastOrder = loadLastOrder();
                if (lastOrder.cart.length === 0) {
                    toastr.info("No previous order found on this device.", "QR Order", {closeButton: true, tapToDismiss: false});
                    return;
                }
                Swal.fire({
                    title: "Repeat last order?",
                    text: "Items from your previous QR order will be added to the cart.",
                    icon: "question",
                    showCancelButton: true,
                    confirmButtonText: "Repeat"
                }).then(result => {
                    if (!result.isConfirmed) {
                        return;
                    }
                    const nextCart = [];
                    lastOrder.cart.forEach(item => {
                        const product = productByPricingId(item.PRICING_ID);
                        if (!product || isProductUnavailable(product)) {
                            return;
                        }
                        nextCart.push({
                            PRICING_ID: parseInt(item.PRICING_ID),
                            ITEM_NAME: product.ITEM_NAME || item.ITEM_NAME || "",
                            QNTY: Math.max(1, parseInt(item.QNTY || 1)),
                            DESCRIPTION: item.DESCRIPTION || "",
                            PRICE: productPrice(product)
                        });
                    });
                    if (nextCart.length === 0) {
                        toastr.warning("Previous order items are not available now.", "QR Order", {closeButton: true, tapToDismiss: false});
                        return;
                    }
                    cart = nextCart;
                    if (($("#qr_order_note").val() || "").trim() === "" && lastOrder.note) {
                        $("#qr_order_note").val(lastOrder.note);
                    }
                    persistCart();
                    renderProducts();
                    renderCart();
                    const panel = document.getElementById("qr_cart_panel");
                    if (panel && window.bootstrap && bootstrap.Collapse) {
                        bootstrap.Collapse.getOrCreateInstance(panel, {toggle: false}).show();
                    }
                    toastr.success("Last order added to cart.", "QR Order", {closeButton: true, tapToDismiss: false});
                });
            };
            const cartLineTotal = (item) => {
                const product = productByPricingId(item.PRICING_ID);
                const unitPrice = product ? productPrice(product) : toNumber(item.PRICE);
                return RmsTax.roundValue(unitPrice * toNumber(item.QNTY));
            };
            const cartTotal = () => RmsTax.roundValue(cart.reduce((sum, item) => sum + cartLineTotal(item), 0));
            const renderCart = () => {
                const cartQty = cart.reduce((sum, item) => sum + parseInt(item.QNTY || 0), 0);
                $("#qr_cart_count").text(cartQty);
                $("#qr_cart_total").text("Rs. " + formatMoney(cartTotal()));
                $("#qr_cart_sheet_summary").text(cartQty > 0 ? cartQty + " item" + (cartQty > 1 ? "s" : "") + " · Rs. " + formatMoney(cartTotal()) : "No items added");
                renderFailedOrderDraftNotice();
                const wrap = $("#qr_cart_items");
                wrap.empty();
                if (cart.length === 0) {
                    wrap.html('<div class="text-muted text-center py-3">No items added</div>');
                    return;
                }
                cart.forEach((item, index) => {
                    wrap.append(`
                        <div class="border rounded p-2 mb-2 bg-light">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <div>
                                    <div class="fw-semibold">${escapeHtml(item.ITEM_NAME)}</div>
                                    ${item.DESCRIPTION ? `<div class="small text-muted">${escapeHtml(item.DESCRIPTION)}</div>` : ``}
                                    <button class="btn btn-link btn-sm p-0" onclick="editItemNote(${index})">Customize</button>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold">Rs. ${formatMoney(cartLineTotal(item))}</div>
                                    <div class="d-flex align-items-center justify-content-end gap-1 mt-1">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="changeCartItemQty(${index}, -1)"><i class="ti ti-minus"></i></button>
                                        <span class="badge bg-white text-dark border">x${parseInt(item.QNTY || 0)}</span>
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="changeCartItemQty(${index}, 1)"><i class="ti ti-plus"></i></button>
                                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeCartItem(${index})"><i class="ti ti-trash"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `);
                });
            };
            const editItemNote = (index) => {
                const item = cart[index];
                if (!item) {
                    return;
                }
                const chips = ["Less spicy", "Medium spicy", "Extra spicy", "No onion", "No garlic", "Jain", "Extra cheese", "Parcel"];
                const chipHtml = chips.map(label => `<button type="button" class="btn btn-sm btn-outline-secondary qr-note-chip" data-note="${escapeHtml(label)}">${escapeHtml(label)}</button>`).join("");
                Swal.fire({
                    title: "Customize item",
                    html: `
                        <div class="text-start">
                            <div class="small text-muted mb-2">${escapeHtml(item.ITEM_NAME || "Item")}</div>
                            <div class="mb-2">${chipHtml}</div>
                            <textarea class="form-control" id="qr_item_note_input" rows="4" placeholder="Example: less spicy, no onion">${escapeHtml(item.DESCRIPTION || "")}</textarea>
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: "Save",
                    didOpen: () => {
                        $(".qr-note-chip").on("click", function () {
                            const note = ($(this).data("note") || "").toString();
                            const input = $("#qr_item_note_input");
                            const current = (input.val() || "").trim();
                            const parts = current === "" ? [] : current.split(",").map(part => part.trim()).filter(Boolean);
                            if (!parts.map(part => part.toLowerCase()).includes(note.toLowerCase())) {
                                parts.push(note);
                            }
                            input.val(parts.join(", "));
                        });
                    },
                    preConfirm: () => {
                        return ($("#qr_item_note_input").val() || "").trim();
                    }
                }).then(result => {
                    if (result.isConfirmed) {
                        item.DESCRIPTION = result.value || "";
                        persistCart();
                        renderCart();
                    }
                });
            };
            const validatePublicOrder = () => {
                if (cart.length === 0) {
                    toastr.error("Add at least one item.", "QR Order", {closeButton: true, tapToDismiss: false});
                    return false;
                }
                const profile = customerProfilePayload();
                if (profile.CUSTOMER_NAME.length < 2) {
                    expandCustomerForm();
                    $("#qr_customer_name").focus();
                    toastr.error("Enter at least 2 characters for name.", "QR Order", {closeButton: true, tapToDismiss: false});
                    return false;
                }
                if (parseInt(rmsSettings.QR_CUSTOMER_MOBILE_REQUIRED || 1) > 0 && phoneDigitCount(profile.CUSTOMER_PHONE) < 7) {
                    expandCustomerForm();
                    $("#qr_customer_phone").focus();
                    toastr.error("Enter a valid mobile number.", "QR Order", {closeButton: true, tapToDismiss: false});
                    return false;
                }
                if (profile.GUEST_COUNT < 1 || profile.GUEST_COUNT > 50) {
                    expandCustomerForm();
                    $("#qr_guest_count").focus();
                    toastr.error("Covers must be between 1 and 50.", "QR Order", {closeButton: true, tapToDismiss: false});
                    return false;
                }
                const unavailable = unavailableCartItems();
                if (unavailable.length > 0) {
                    const names = [...new Set(unavailable.map(item => item.ITEM_NAME || "Item"))].slice(0, 3).join(", ");
                    toastr.error("Remove unavailable item before sending: " + names, "QR Order", {closeButton: true, tapToDismiss: false});
                    return false;
                }
                const minOrderAmount = parseFloat(rmsSettings.QR_MIN_ORDER_AMOUNT || 0);
                if (minOrderAmount > 0 && cartTotal() < minOrderAmount) {
                    toastr.error("Minimum order amount is " + formatMoney(minOrderAmount) + ".", "QR Order", {closeButton: true, tapToDismiss: false});
                    return false;
                }
                saveCustomerProfile();
                return true;
            };
            const orderSignature = (items) => {
                return (Array.isArray(items) ? items : []).map(item => ({
                        PRICING_ID: parseInt(item.PRICING_ID || 0),
                        QNTY: parseFloat(item.QNTY || item.QNTY_BILLED || 0),
                        DESCRIPTION: normalizeText(item.DESCRIPTION || "")
                    })).filter(item => item.PRICING_ID > 0 && item.QNTY > 0)
                        .sort((a, b) => {
                            if (a.PRICING_ID !== b.PRICING_ID) {
                                return a.PRICING_ID - b.PRICING_ID;
                            }
                            return a.DESCRIPTION.localeCompare(b.DESCRIPTION);
                        })
                        .map(item => [item.PRICING_ID, item.QNTY.toFixed(3), item.DESCRIPTION].join(":"))
                        .join("|");
            };
            const findPendingDuplicateOrder = () => {
                const currentSignature = orderSignature(cart);
                if (currentSignature === "") {
                    return null;
                }
                return loadRecentRequests().find(row => {
                    const status = (row.STATUS || "PENDING").toString().toUpperCase();
                    const type = (row.REQUEST_TYPE || "ORDER").toString().toUpperCase();
                    return status === "PENDING" && type === "ORDER" && orderSignature(row.ITEMS || []) === currentSignature;
                }) || null;
            };
            const showDuplicateOrderWarning = (duplicate) => {
                const token = duplicate.TOKEN_NO || ("QR-" + duplicate.ID);
                const ageText = requestAgeMinutes(duplicate) > 0 ? requestAgeMinutes(duplicate) + " min ago" : "just now";
                Swal.fire({
                    title: "Same order already waiting",
                    icon: "info",
                    html: `
                        <div class="text-start">
                            <p class="mb-2">Your same cart is already pending with staff as <strong>${escapeHtml(token)}</strong>.</p>
                            <div class="alert alert-light border mb-2">Sent ${escapeHtml(ageText)}. You can track it in Order Status.</div>
                            <p class="mb-0 text-muted">Add different items if you want to place another request.</p>
                        </div>
                    `,
                    showCancelButton: true,
                    showDenyButton: canEscalateRequest(duplicate),
                    confirmButtonText: "View Status",
                    denyButtonText: "Call Waiter",
                    cancelButtonText: "Keep Cart"
                }).then(result => {
                    if (result.isConfirmed) {
                        showStatusModal();
                    } else if (result.isDenied) {
                        escalateLateRequest(parseInt(duplicate.ID));
                    }
                });
            };
            const publicRequestUuid = () => {
                if (window.crypto && typeof window.crypto.randomUUID === "function") {
                    return window.crypto.randomUUID();
                }
                return "qr-" + Date.now().toString(36) + "-" + Math.random().toString(36).slice(2, 12);
            };
            const publicCustomerPayload = () => {
                saveCustomerProfile();
                const profile = customerProfilePayload();
                return {
                    COMPANY_UUID: companyUuid,
                    TABLE_UUID: tableData.UUID || "",
                    SESSION_KEY: qrSessionKey,
                    REQUEST_UUID: publicRequestUuid(),
                    CUSTOMER_NAME: profile.CUSTOMER_NAME,
                    CUSTOMER_PHONE: profile.CUSTOMER_PHONE,
                    GUEST_COUNT: profile.GUEST_COUNT
                };
            };
            const setServiceButtonsBusy = (busy) => {
                $("#qr_nav_waiter_btn,#qr_nav_bill_btn,#qr_nav_feedback_btn").prop("disabled", busy);
            };
            const submitServiceRequest = (requestType, buttonTitle, successTitle, successText, note, afterSuccess) => {
                if (serviceRequestBusy) {
                    return;
                }
                serviceRequestBusy = true;
                setServiceButtonsBusy(true);
                const payload = publicCustomerPayload();
                payload.REQUEST_TYPE = requestType;
                payload.NOTES = note || buttonTitle;
                $.ajax({
                    url: "/api/rms_order/public_order_submit/" + encodeURIComponent(companyUuid),
                    type: "POST",
                    data: payload,
                    success: (resp) => {
                        const json = parseApiResponse(resp);
                        if (parseInt(json.SUCCESS) > 0) {
                            saveLastRequest(json.RS || {ID: json.SUCCESS, REQUEST_TYPE: requestType, REQUEST_TYPE_LABEL: buttonTitle, STATUS: "PENDING"});
                            loadLiveTableBill();
                            if (parseInt(json.DUPLICATE || 0) > 0) {
                                Swal.fire("Already sent", "Staff already has this pending request.", "info");
                            } else {
                                Swal.fire(successTitle, successText, "success").then(() => {
                                    if (typeof afterSuccess === "function") {
                                        afterSuccess(json.RS || {});
                                    }
                                });
                            }
                        } else {
                            toastr.error(json.MESSAGE || json.MASSAGE || "Request failed.", "QR Order", {closeButton: true, tapToDismiss: false});
                        }
                    },
                    error: () => {
                        toastr.error("Request failed.", "QR Order", {closeButton: true, tapToDismiss: false});
                    },
                    complete: () => {
                        serviceRequestBusy = false;
                        setServiceButtonsBusy(false);
                    }
                });
            };
            const submitBillRequest = () => {
                submitServiceRequest("BILL_REQUEST", "Request bill", "Bill requested", "Staff has been notified.", "", () => {
                    Swal.fire({
                        title: "Share quick feedback?",
                        text: "Your rating helps the restaurant improve service.",
                        icon: "question",
                        showCancelButton: true,
                        confirmButtonText: "Give Feedback",
                        cancelButtonText: "Maybe Later"
                    }).then(result => {
                        if (result.isConfirmed) {
                            submitFeedbackRequest();
                        }
                    });
                });
            };
            const submitFeedbackRequest = () => {
                Swal.fire({
                    title: "Feedback",
                    html: `
                        <select class="form-select mb-2" id="qr_feedback_rating">
                            <option value="">Rating</option>
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Good</option>
                            <option value="3">3 - Average</option>
                            <option value="2">2 - Poor</option>
                            <option value="1">1 - Bad</option>
                        </select>
                        <textarea class="form-control" id="qr_feedback_note" rows="4" placeholder="Write feedback"></textarea>
                    `,
                    showCancelButton: true,
                    confirmButtonText: "Send",
                    preConfirm: () => {
                        const rating = ($("#qr_feedback_rating").val() || "").trim();
                        const note = ($("#qr_feedback_note").val() || "").trim();
                        if (rating === "" && note === "") {
                            Swal.showValidationMessage("Please select rating or write feedback.");
                            return false;
                        }
                        return {rating, note};
                    }
                }).then(result => {
                    if (!result.isConfirmed) {
                        return;
                    }
                    const feedback = result.value || {};
                    const noteParts = [];
                    if (feedback.rating) {
                        noteParts.push("Rating: " + feedback.rating + "/5");
                    }
                    if (feedback.note) {
                        noteParts.push(feedback.note);
                    }
                    submitServiceRequest("FEEDBACK", "Feedback", "Feedback sent", "Thank you for sharing your feedback.", noteParts.join("\n"));
                });
            };
            const submitPublicOrder = () => {
                if (parseInt(rmsSettings.ENABLE_QR_ORDERING || 1) <= 0) {
                    toastr.error("QR ordering is currently disabled.", "QR Order", {closeButton: true, tapToDismiss: false});
                    return;
                }
                if (savingOrder || !validatePublicOrder()) {
                    return;
                }
                const duplicate = findPendingDuplicateOrder();
                if (duplicate) {
                    showDuplicateOrderWarning(duplicate);
                    return;
                }
                savingOrder = true;
                $("#qr_submit_order_btn,#qr_submit_order_sheet_btn").prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-1"></span>Sending');
                const items = {};
                cart.forEach((item, index) => {
                    items[index] = {
                        PRICING_ID: item.PRICING_ID,
                        QNTY: item.QNTY,
                        DESCRIPTION: item.DESCRIPTION || ""
                    };
                });
                $.ajax({
                    url: "/api/rms_order/public_order_submit/" + encodeURIComponent(companyUuid),
                    type: "POST",
                    data: Object.assign(publicCustomerPayload(), {
                        REQUEST_TYPE: "ORDER",
                        NOTES: ($("#qr_order_note").val() || "").trim(),
                        items: items
                    }),
                    success: (resp) => {
                        const json = parseApiResponse(resp);
                        if (parseInt(json.SUCCESS) > 0) {
                            clearFailedOrderDraft();
                            saveLastRequest(json.RS || {ID: json.SUCCESS, REQUEST_TYPE: "ORDER", REQUEST_TYPE_LABEL: "Order", STATUS: "PENDING"});
                            const isDuplicate = parseInt(json.DUPLICATE || 0) > 0;
                            if (!isDuplicate) {
                                saveLastOrder(cart, ($("#qr_order_note").val() || "").trim());
                                cart = [];
                                persistCart();
                                renderProducts();
                                renderCart();
                                $("#qr_order_note").val("");
                            }
                            if (isDuplicate) {
                                showDuplicateOrderWarning(normalizeRequestRow(json.RS || {ID: json.SUCCESS, REQUEST_TYPE: "ORDER", REQUEST_TYPE_LABEL: "Order", STATUS: "PENDING", ITEMS: cart}));
                            } else {
                                Swal.fire("Request sent", "Your order request #" + json.SUCCESS + " was sent to staff for approval.", "success");
                            }
                            loadLiveTableBill();
                        } else {
                            if ((json.MESSAGE || json.MASSAGE) === "INGREDIENT_STOCK_SHORT") {
                                showIngredientShortagePopup(json, "Ingredient stock short");
                                return;
                            }
                            const code = (json.MESSAGE || json.MASSAGE || "").toString();
                            const messages = {
                                INGREDIENT_STOCK_SHORT: "Ingredient stock is not enough for one or more recipe items.",
                                ITEM_UNAVAILABLE: "One or more selected items are unavailable.",
                                NO_VALID_ITEMS: "No valid item found in this request.",
                                CUSTOMER_ORDER_DETAILS_REQUIRED: "Please enter required customer details.",
                                QR_ORDERING_DISABLED: "QR ordering is currently disabled.",
                                QR_MIN_ORDER_AMOUNT_REQUIRED: "Minimum order amount is " + parseFloat(json.MIN_ORDER_AMOUNT || 0).toFixed(2) + "."
                            };
                            const message = messages[code] || code || "Order request failed.";
                            if (!["INGREDIENT_STOCK_SHORT", "ITEM_UNAVAILABLE", "NO_VALID_ITEMS", "CUSTOMER_ORDER_DETAILS_REQUIRED", "QR_ORDERING_DISABLED", "QR_MIN_ORDER_AMOUNT_REQUIRED"].includes(code)) {
                                saveFailedOrderDraft("Order was not sent. Your cart is saved for retry.");
                            }
                            toastr.error(message, "QR Order", {closeButton: true, tapToDismiss: false});
                        }
                    },
                    error: () => {
                        saveFailedOrderDraft("Network problem. Your cart is saved for retry.");
                        toastr.error("Order request failed.", "QR Order", {closeButton: true, tapToDismiss: false});
                    },
                    complete: () => {
                        savingOrder = false;
                        $("#qr_submit_order_btn,#qr_submit_order_sheet_btn").prop("disabled", false).html('<i class="ti ti-send me-1"></i>Send Request');
                    }
                });
            };
        </script>
    </body>
</html>
