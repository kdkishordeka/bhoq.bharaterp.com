<?php
// Secure Request
//if (!Session::getCompanyId()) { exit("Access Denied"); }

// Data passed from Controller
$bookingId = isset($data['bookingId']) ? $data['bookingId'] : 0;
$billType = isset($data['type']) ? $data['type'] : (isset($_GET['type']) ? $_GET['type'] : 'preview');
$billType = ($billType === 'final') ? 'final' : 'preview';
$billTitle = ($billType === 'final') ? 'Final Bill' : 'Preview Bill';
$company = Session::getCompany();
$companyName = isset($company["COMPANY_NAME"]) && $company["COMPANY_NAME"] !== "" ? $company["COMPANY_NAME"] : Session::getCompanyName();
$companyGstin = system_settings::getSetting(system_settings::E_INVOICE_GSTIN) ?: system_settings::getSetting(system_settings::E_WAY_GSTIN);
$companyState = system_settings::getSetting(system_settings::STATE_NAME);
$companyAddressParts = array();
foreach (array("ADDRESS", "COMPANY_ADDRESS", "ADDRESS_LINE1", "ADDRESS_LINE2", "CITY", "DISTRICT") as $companyAddressKey) {
    if (isset($company[$companyAddressKey]) && trim($company[$companyAddressKey]) !== "") {
        $companyAddressParts[] = trim($company[$companyAddressKey]);
    }
}
if ($companyState) {
    $companyAddressParts[] = $companyState;
}
if (isset($company["PINCODE"]) && trim($company["PINCODE"]) !== "") {
    $companyAddressParts[] = trim($company["PINCODE"]);
}
$companyAddress = implode(", ", array_unique($companyAddressParts));
$companyPhone = "";
foreach (array("PHONE_NO", "PHONE", "MOBILE_NUMBER", "CONTACT_NUMBER") as $companyPhoneKey) {
    if (isset($company[$companyPhoneKey]) && trim($company[$companyPhoneKey]) !== "") {
        $companyPhone = trim($company[$companyPhoneKey]);
        break;
    }
}
$companyEmail = "";
foreach (array("EMAIL", "COMPANY_EMAIL", "CONTACT_EMAIL") as $companyEmailKey) {
    if (isset($company[$companyEmailKey]) && trim($company[$companyEmailKey]) !== "") {
        $companyEmail = trim($company[$companyEmailKey]);
        break;
    }
}
$companyTopParts = array();
if ($companyGstin) $companyTopParts[] = "GSTIN: " . $companyGstin;
if ($companyPhone) $companyTopParts[] = "Phone: " . $companyPhone;
if ($companyEmail) $companyTopParts[] = "Email: " . $companyEmail;
$companyTop = implode(" | ", $companyTopParts);
$bankFields = array(
    "ACCOUNT_HOLDER_NAME" => "Account holder",
    "BANK_NAME" => "Bank",
    "ACCOUNT_NUMBER" => "Account number",
    "IFSC_CODE" => "IFSC",
    "BRANCH_NAME" => "Branch",
    "ACCOUNT_TYPE" => "Account type",
    "SWIFT_CODE" => "SWIFT",
    "UPI_ID" => "UPI ID"
);
$bankDb = new DbCompanyLoader(Config::getDatabase());
$defaultBank = $bankDb->select(array_keys($bankFields), tableName::BANK_DETAILS)
        ->where(array("IS_DEFAULT" => 1))
        ->order("UPDATE_ON DESC, ID", "DESC")->limit(1)->fetchRow();
$bankDetails = array();
foreach ($bankFields as $key => $label) {
    $value = isset($defaultBank[$key]) ? trim((string) $defaultBank[$key]) : "";
    if ($value !== "") {
        $bankDetails[$label] = $value;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $billTitle ?> - Loading...</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Inter', Arial, sans-serif; font-size: 12px; color: #111827; line-height: 1.45; background: #eef2f7; margin: 0; padding: 28px; }
        .invoice-box { max-width: 900px; margin: auto; padding: 34px; background: #fff; box-shadow: 0 12px 35px rgba(15,23,42,0.08); border: 1px solid #e5e7eb; border-radius: 10px; display: none; }
        .top-header { display: grid; grid-template-columns: 1.5fr 0.9fr; gap: 24px; padding-bottom: 18px; border-bottom: 2px solid #111827; }
        .brand-section h1 { margin: 0; font-size: 25px; font-weight: 800; color: #111827; }
        .brand-section p { margin: 3px 0 0; color: #4b5563; font-size: 11px; }
        .invoice-type { text-align: right; }
        .invoice-type h2 { margin: 0; font-size: 22px; font-weight: 800; color: #111827; text-transform: uppercase; }
        .invoice-type p { margin: 5px 0 0; font-weight: 700; color: #374151; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 10px; font-weight: 800; margin-top: 8px; }
        .bg-paid { background: #dcfce7; color: #166534; }
        .bg-unpaid { background: #fee2e2; color: #991b1b; }
        .meta-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; margin: 18px 0; }
        .meta-card { border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px; background: #f9fafb; min-height: 64px; }
        .meta-label, .info-section h4, .section-title { margin: 0; font-size: 10px; text-transform: uppercase; letter-spacing: 0.7px; color: #6b7280; font-weight: 800; }
        .meta-value { margin-top: 5px; font-size: 13px; color: #111827; font-weight: 800; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 18px; }
        .info-section { border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px; }
        .info-section p { margin: 5px 0 0; font-weight: 600; color: #111827; }
        .muted { color: #6b7280; font-weight: 500; }
        .summary-strip { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin: 0 0 20px; }
        .summary-tile { border-radius: 8px; padding: 12px; border: 1px solid #e5e7eb; }
        .summary-tile strong { display: block; margin-top: 4px; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        th { text-align: left; padding: 9px 10px; background: #111827; color: #fff; font-size: 10px; text-transform: uppercase; letter-spacing: 0.4px; }
        td { padding: 10px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        tr:nth-child(even) td { background: #fafafa; }
        .item-desc { font-weight: 800; color: #111827; }
        .item-meta { font-size: 10px; color: #6b7280; margin-top: 2px; }
        .section-title { margin: 20px 0 8px; color: #111827; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .text-green { color: #059669; }
        .text-red { color: #dc2626; }
        .text-amber { color: #b45309; }
        .bottom-grid { display: grid; grid-template-columns: 1fr 320px; gap: 24px; align-items: start; margin-top: 8px; }
        .tax-box, .amount-words { border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px; margin-bottom: 12px; }
        .amount-words strong { display: block; margin-top: 5px; color: #111827; }
        .totals-table { width: 100%; margin: 0; }
        .totals-table td { padding: 7px 0; border: none; background: transparent !important; }
        .totals-table tr.grand-total td { border-top: 2px solid #111827; padding-top: 12px; font-size: 16px; font-weight: 800; color: #111827; }
        .signature-row { display: grid; grid-template-columns: 1fr 1fr; gap: 35px; margin-top: 38px; }
        .signature-box { border-top: 1px solid #9ca3af; padding-top: 8px; color: #6b7280; text-align: center; font-size: 11px; }
        .terms-box { margin-top: 18px; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px 14px; background: #fafafa; }
        .terms-box ol { margin: 8px 0 0 16px; padding: 0; color: #4b5563; }
        .terms-box li { margin-bottom: 4px; }
        .bank-details { margin-top: 18px; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px 14px; break-inside: avoid; }
        .bank-details dl { margin: 8px 0 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px 18px; }
        .bank-details dl div { display: flex; flex-wrap: wrap; gap: 2px 8px; }
        .bank-details dt { color: #64748b; }
        .bank-details dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
        .footer { margin-top: 24px; padding-top: 14px; border-top: 1px solid #e5e7eb; text-align: center; color: #6b7280; font-size: 10px; }
        .error-box { max-width: 700px; margin: 80px auto; padding: 25px; background: #fff; border: 1px solid #fecaca; color: #991b1b; border-radius: 10px; font-weight: 700; text-align: center; }
        @media print {
            @page { margin: 12mm; }
            body { background: #fff; padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .invoice-box { max-width: none; box-shadow: none; border: none; border-radius: 0; display: block !important; padding: 0; }
            .no-print { display: none !important; }
            table { page-break-inside: auto; }
            tr { page-break-inside: avoid; page-break-after: auto; }
        }
    </style>
    <script src="/assets/js/jquery-3.7.1.min.js"></script>
</head>
<body>

<div id="loading" style="text-align:center; padding: 100px;">
    <div style="font-size: 20px; font-weight: 700; color: #6366f1;">Generating Premium Statement...</div>
    <p style="color: #64748b;">Securing guest credentials and ledger records.</p>
</div>

<div class="no-print" style="max-width: 900px; margin: 0 auto 20px; display: flex; justify-content: space-between; align-items: center;">
     <a href="javascript:window.close()" style="text-decoration: none; color: #64748b; font-weight: 600;"><i class="ti ti-arrow-left"></i> Close Window</a>
     <div style="display:flex; gap:10px; align-items:center;">
         <button onclick="downloadPdfInvoice()" style="padding: 10px 20px; background: #fff; color: #111827; border: 1px solid #d1d5db; border-radius: 8px; cursor: pointer; font-weight: 700;">
             Download PDF
         </button>
         <button onclick="printInvoiceDocument()" style="padding: 10px 25px; background: #1e293b; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
             <img src="/assets/img/icons/printer.svg" style="width: 16px; filter: invert(1); margin-right: 8px; vertical-align: middle;"> Print <?= $billTitle ?>
         </button>
     </div>
</div>

<div class="invoice-box" id="invoice_content">
    <div class="top-header">
        <div class="brand-section">
            <h1><?= $companyName ?></h1>
            <p><?= $companyAddress ?></p>
            <p><?= $companyTop ?></p>
        </div>
        <div class="invoice-type">
            <h2 id="bill_type_label"><?= $billTitle ?></h2>
            <p id="inv_code">---</p>
            <div id="inv_status_badge" class="badge bg-paid mt-2">PAID</div>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-card">
            <div class="meta-label">Invoice No</div>
            <div class="meta-value" id="invoice_no">---</div>
        </div>
        <div class="meta-card">
            <div class="meta-label">Invoice Date</div>
            <div class="meta-value" id="invoice_date">---</div>
        </div>
        <div class="meta-card">
            <div class="meta-label">Booking ID</div>
            <div class="meta-value" id="booking_id_label">---</div>
        </div>
        <div class="meta-card">
            <div class="meta-label">Booking Status</div>
            <div class="meta-value" id="booking_status_label">---</div>
        </div>
        <div class="meta-card">
            <div class="meta-label">Payment Status</div>
            <div class="meta-value" id="payment_status_label">---</div>
        </div>
    </div>

    <div class="info-grid">
        <div class="info-section">
            <h4>BILL TO GUEST</h4>
            <p id="cust_name" style="font-size: 15px;">---</p>
            <p><span class="muted">Mobile:</span> <span id="cust_mobile">---</span></p>
            <p><span class="muted">Email:</span> <span id="cust_email">---</span></p>
            <p><span class="muted">Address:</span> <span id="cust_address">---</span></p>
            <p id="cust_gst" style="font-size: 10px; opacity: 0.7;"></p>
        </div>
        <div class="info-section">
            <h4>STAY INFORMATION</h4>
            <p><span class="muted">Check-In:</span> <span id="check_in">---</span></p>
            <p><span class="muted">Check-Out:</span> <span id="check_out">---</span></p>
            <p><span class="muted">Nights:</span> <span id="stay_nights">---</span></p>
            <p><span class="muted">Room:</span> <span id="lbl_room">---</span></p>
            <p><span class="muted">Guests:</span> <span id="guest_count">---</span></p>
        </div>
    </div>

    <div class="summary-strip">
        <div class="summary-tile">
            <div class="meta-label">Total Charges</div>
            <strong id="summary_total_charges">&#8377;0.00</strong>
        </div>
        <div class="summary-tile">
            <div class="meta-label">Net Paid</div>
            <strong class="text-green" id="summary_net_paid">&#8377;0.00</strong>
        </div>
        <div class="summary-tile">
            <div class="meta-label" id="summary_balance_title">Balance Due</div>
            <strong class="text-red" id="summary_balance">&#8377;0.00</strong>
        </div>
    </div>

    <div class="section-title">Charge Details</div>
    <table>
        <thead>
            <tr>
                <th width="6%">#</th>
                <th width="14%">Date</th>
                <th width="36%">Description</th>
                <th width="13%" class="text-end">Rate</th>
                <th width="8%" class="text-center">Qty</th>
                <th width="10%" class="text-end">Tax</th>
                <th width="13%" class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody id="charges_tbody">
            <!-- Data will be injected here -->
        </tbody>
    </table>

    <div class="section-title">Payments & Refunds</div>
    <table>
        <thead>
            <tr>
                <th width="25%">Date</th>
                <th width="25%">Type</th>
                <th width="30%">Reference</th>
                <th width="20%" class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody id="payments_tbody">
            <!-- Data will be injected here -->
        </tbody>
    </table>

    <div class="bottom-grid">
        <div>
            <div class="tax-box">
                <div class="section-title" style="margin-top:0;">Tax Summary</div>
                <table style="margin-bottom:0;">
                    <thead>
                        <tr>
                            <th>Tax %</th>
                            <th class="text-end">Taxable</th>
                            <th class="text-end">Tax</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody id="tax_summary_body"></tbody>
                </table>
            </div>
            <div class="amount-words">
                <div class="meta-label">Amount In Words</div>
                <strong id="amount_in_words">---</strong>
            </div>
        </div>
        <table class="totals-table">
            <tr>
                <td style="color: #64748b;">Sub Total</td>
                <td style="text-align: right; font-weight: 600;">&#8377;<span id="lbl_subtotal">0.00</span></td>
            </tr>
            <tr>
                <td style="color: #64748b;">Tax (GST)</td>
                <td style="text-align: right; font-weight: 600;">&#8377;<span id="lbl_tax">0.00</span></td>
            </tr>
            <tr class="grand-total">
                <td>GRAND TOTAL</td>
                <td style="text-align: right;">&#8377;<span id="lbl_grandtotal">0.00</span></td>
            </tr>
            <tr>
                <td style="color: #64748b;">Amount Received</td>
                <td style="text-align: right; font-weight: 600; color: #059669;">- &#8377;<span id="lbl_received">0.00</span></td>
            </tr>
            <tr id="refund_total_row" style="display:none;">
                <td style="color: #64748b;">Refunded</td>
                <td style="text-align: right; font-weight: 600; color: #dc2626;">&#8377;<span id="lbl_refunded">0.00</span></td>
            </tr>
            <tr>
                <td style="color: #64748b;">Net Paid</td>
                <td style="text-align: right; font-weight: 600; color: #059669;">- &#8377;<span id="lbl_paid">0.00</span></td>
            </tr>
            <tr style="font-size: 15px; font-weight: 700;">
                <td id="balance_label">BALANCE DUE</td>
                <td style="text-align: right;" id="balance_value">&#8377;<span id="lbl_balance">0.00</span></td>
            </tr>
        </table>
    </div>

    <?php if ($bankDetails): ?>
    <section class="bank-details" aria-labelledby="hotel-bank-details-title">
        <h2 class="section-title" id="hotel-bank-details-title">Bank Details</h2>
        <dl>
            <?php foreach ($bankDetails as $label => $value): ?>
            <div>
                <dt><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></dt>
                <dd><?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <?php endforeach; ?>
        </dl>
    </section>
    <?php endif; ?>

    <div class="signature-row">
        <div class="signature-box">Guest Signature</div>
        <div class="signature-box">Authorized Signatory</div>
    </div>

    <div class="terms-box">
        <div class="section-title" style="margin-top:0;">Terms & Notes</div>
        <ol>
            <li>Please verify all charges before checkout. Any discrepancy should be reported at the front desk immediately.</li>
            <li>Payments, refunds, and adjustments are subject to hotel policy and management approval.</li>
            <li>This bill is generated from the guest folio and is valid for the stay mentioned above.</li>
            <li>All disputes are subject to the local jurisdiction of the property.</li>
        </ol>
    </div>

    <div class="footer">
        <p>Generated on <span id="generated_at">---</span>. This is a computer generated hotel folio statement.</p>
        <p style="font-weight: 700; color: #1e293b; margin-top: 10px;">Thank you for your visit!</p>
    </div>
</div>

<script>
    const requestedBillType = "<?= $billType ?>";
    let invoicePdfFileName = "Hotel_Invoice.pdf";

    $(document).ready(function() {
        loadInvoice();
    });

    function loadInvoice() {
        $.ajax({
            url: "/api/folio/get/<?= $bookingId ?>",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = {};
                try {
                    json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                } catch (e) {
                    showInvoiceError("Error: Invalid bill data received.");
                    return;
                }
                if (json.SUCCESS && json.RS && json.RS.BOOKING) {
                    renderInvoice(json.RS);
                } else {
                    showInvoiceError(json.SUB_MESSAGE || json.MESSAGE || "Error: Booking not found or access denied.");
                }
            },
            error: function() {
                showInvoiceError("Error connecting to server.");
            }
        });
    }

    function renderInvoice(data) {
        const b = data.BOOKING || {};
        const invoice = data.INVOICE || {};
        const rooms = Array.isArray(data.ROOMS) ? data.ROOMS : [];
        const charges = Array.isArray(data.CHARGES) ? data.CHARGES : [];
        const payments = Array.isArray(data.PAYMENTS) ? data.PAYMENTS : [];
        const summary = data.SUMMARY || {};

        // Header Info
        const isFinal = requestedBillType === 'final' || b.STATUS === 'CheckedOut' || b.BOOKING_STATUS === 'CheckedOut';
        const billLabel = isFinal ? 'Final Bill' : 'Preview Bill';
        const invoiceNo = invoice.VCH_NO || b.INVOICE_NO || b.INVOICE_NUMBER || (isFinal ? ('INV-' + (b.BOOKING_CODE || b.ID || '-')) : ('DRAFT-' + (b.BOOKING_CODE || b.ID || '-')));
        invoicePdfFileName = sanitizeFileName(billLabel.replace(' ', '_') + "_" + invoiceNo) + ".pdf";
        document.title = invoicePdfFileName.replace(/\.pdf$/i, '');
        $('#bill_type_label').text(billLabel);
        $('#inv_code').text('Invoice No: ' + invoiceNo);
        $('#invoice_no').text(invoiceNo);
        $('#invoice_date').text(formatDate(invoice.LONGDATE || b.INVOICE_DATE || (isFinal ? null : new Date())));
        $('#generated_at').text(new Date().toLocaleString('en-IN'));
        $('#booking_id_label').text(b.BOOKING_CODE || b.ID || '-');
        $('#booking_status_label').text(b.STATUS || b.BOOKING_STATUS || '-');
        
        // Status Badge
        const badge = $('#inv_status_badge');
        const totalCharges = parseFloat(summary.TOTAL_CHARGES) || 0;
        const totalPaid = parseFloat(summary.TOTAL_PAID) || 0;
        const balanceAmount = parseFloat(summary.BALANCE) || 0;
        const overpaidAmount = parseFloat(summary.OVERPAID) || 0;
        const paymentStatus = summary.PAYMENT_STATUS || b.PAYMENT_STATUS || (balanceAmount <= 0 ? 'Paid' : 'Unpaid');
        $('#payment_status_label').text(paymentStatus);
        if(overpaidAmount > 0) {
            badge.text('REFUND DUE').removeClass('bg-paid').addClass('bg-unpaid');
        } else if(balanceAmount <= 0) {
            badge.text('SETTLED / PAID').removeClass('bg-unpaid').addClass('bg-paid');
        } else {
            badge.text('OUTSTANDING').removeClass('bg-paid').addClass('bg-unpaid');
        }

        // Guest Info
        $('#cust_name').text(b.CUSTOMER_NAME || b.FULL_NAME || 'Guest');
        $('#cust_mobile').text(b.MOBILE_NUMBER || '-');
        $('#cust_email').text(b.EMAIL || '-');
        const customerAddress = [b.ADDRESS || b.ADDRESS_LINE1, b.ADDRESS_LINE2, b.CUSTOMER_CITY, b.CUSTOMER_STATE, b.CUSTOMER_ZIP_CODE]
            .map(value => String(value || '').trim()).filter(Boolean).join(', ');
        $('#cust_address').text(b.BILLING_ADDRESS || customerAddress || '-');
        const gstin = b.GSTIN || b.CUSTOMER_GSTIN || b.GST_NUMBER;
        $('#cust_gst').text(gstin ? 'GSTIN: ' + gstin : '');

        $('#check_in').text(formatDate(b.CHECK_IN_DATE));
        $('#check_out').text(formatDate(b.CHECK_OUT_DATE));
        const roomNumbers = [...new Set(rooms.map(room => String(room.ROOM_NUMBER || '').trim()).filter(Boolean))];
        $('#lbl_room').text(roomNumbers.join(', ') || b.ROOM_NUMBER || '-');
        $('#stay_nights').text(getStayNights(b));
        const recordedGuests = Number(b.TOTAL_PAX) || Number(b.PAX) || Number(b.NO_OF_GUESTS) || Number(b.ADULTS);
        const roomGuests = rooms.reduce((total, room) => total + (Number(room.PAX) || 0), 0);
        $('#guest_count').text(recordedGuests || roomGuests || '-');
        $('#summary_total_charges').html('&#8377;' + numerals(totalCharges));
        $('#summary_net_paid').html('&#8377;' + numerals(totalPaid));
        $('#summary_balance_title').text(overpaidAmount > 0 ? 'Refund Due' : (balanceAmount > 0 ? 'Balance Due' : 'Settled'));
        $('#summary_balance').html('&#8377;' + numerals(overpaidAmount > 0 ? overpaidAmount : balanceAmount))
                             .removeClass('text-red text-green text-amber')
                             .addClass(overpaidAmount > 0 ? 'text-amber' : (balanceAmount > 0 ? 'text-red' : 'text-green'));

        // Charges Table
        let tbody = $('#charges_tbody');
        tbody.empty();
        let subtotal = 0;
        let tax = 0;
        const taxSummary = {};
        
        charges.forEach((c, index) => {
            const up = parseFloat(c.UNIT_PRICE) || 0;
            const qty = parseInt(c.QTY) || 1;
            const itemSub = up * qty;
            const itemTax = parseFloat(c.TAX_AMOUNT) || 0;
            const itemTotal = parseFloat(c.TOTAL_AMOUNT) || 0;
            const taxPercent = parseFloat(c.TAX_PERCENT) || 0;
            
            subtotal += itemSub;
            tax += itemTax;
            addTaxSummary(taxSummary, taxPercent, itemSub, itemTax, itemTotal);
            
            tbody.append(`
                <tr>
                    <td>${index + 1}</td>
                    <td>
                        <div class="item-desc">${formatDateShort(c.CHARGE_DATE, c.CREATE_ON)}</div>
                        <div class="item-meta">${escapeInvoiceHtml(c.CHARGE_TYPE || '-')}</div>
                    </td>
                    <td>
                        <div class="item-desc">${escapeInvoiceHtml(c.DESCRIPTION || '-')}</div>
                        <div class="item-meta">Tax ${numerals(taxPercent)}%</div>
                    </td>
                    <td class="text-end">${numerals(up)}</td>
                    <td class="text-center">${qty}</td>
                    <td class="text-end">${numerals(itemTax)}</td>
                    <td class="text-end" style="font-weight: 700;">${numerals(itemTotal)}</td>
                </tr>
            `);
        });

        const unpostedRoomAmount = parseFloat(summary.UNPOSTED_ROOM_AMOUNT) || 0;
        const unpostedRoomTaxable = parseFloat(summary.UNPOSTED_ROOM_TAXABLE);
        const unpostedRoomTax = parseFloat(summary.UNPOSTED_ROOM_TAX) || 0;
        const roomTaxable = Number.isFinite(unpostedRoomTaxable)
            ? Math.max(0, unpostedRoomTaxable)
            : Math.max(0, unpostedRoomAmount - unpostedRoomTax);
        const roomTaxPercent = roomTaxable > 0 ? (unpostedRoomTax / roomTaxable) * 100 : 0;
        if (unpostedRoomAmount > 0) {
            subtotal += roomTaxable;
            tax += unpostedRoomTax;
            addTaxSummary(taxSummary, roomTaxPercent, roomTaxable, unpostedRoomTax, unpostedRoomAmount);
            tbody.append(`
                <tr>
                    <td>${charges.length + 1}</td>
                    <td>
                        <div class="item-desc">${formatDateShort(b.CHECK_IN_DATE)}</div>
                        <div class="item-meta">ROOM_RENT</div>
                    </td>
                    <td>
                        <div class="item-desc">Room booking amount</div>
                        <div class="item-meta">Unposted room amount included for bill total</div>
                    </td>
                    <td class="text-end">${numerals(roomTaxable)}</td>
                    <td class="text-center">1</td>
                    <td class="text-end">${numerals(unpostedRoomTax)}</td>
                    <td class="text-end" style="font-weight: 700;">${numerals(unpostedRoomAmount)}</td>
                </tr>
            `);
        }

        if(charges.length === 0 && unpostedRoomAmount <= 0) {
            tbody.append('<tr><td colspan="7" style="text-align: center; padding: 28px; color: #94a3b8;">No charges recorded on this folio.</td></tr>');
        }
        renderTaxSummary(taxSummary);

        // Payments and refunds table
        let paymentsTbody = $('#payments_tbody');
        paymentsTbody.empty();
        let amountReceived = 0;
        let amountRefunded = 0;

        payments.forEach(p => {
            const payAmount = parseFloat(p.AMOUNT) || 0;
            const isRefund = payAmount < 0 || String(p.PAYMENT_MODE || '').indexOf('REFUND_') === 0;
            const displayAmount = Math.abs(payAmount);
            if (isRefund) {
                amountRefunded += displayAmount;
            } else {
                amountReceived += displayAmount;
            }

            paymentsTbody.append(`
                <tr>
                    <td>${formatDateShort(p.PAYMENT_DATE, p.AC_VOUCHER_DATE, p.CREATE_ON)}</td>
                    <td>
                        <div class="item-desc ${isRefund ? 'text-red' : 'text-green'}">${isRefund ? 'Refund' : 'Payment'}</div>
                        <div class="item-meta">${escapeInvoiceHtml(String(p.PAYMENT_MODE || '').replace('REFUND_', ''))}</div>
                    </td>
                    <td>${escapeInvoiceHtml(p.REFERENCE_NO || p.AC_VOUCHER_NO || p.NOTES || '-')}</td>
                    <td class="text-end ${isRefund ? 'text-red' : 'text-green'}" style="font-weight: 700;">${isRefund ? '-' : ''}&#8377;${numerals(displayAmount)}</td>
                </tr>
            `);
        });

        if(payments.length === 0) {
            paymentsTbody.append('<tr><td colspan="4" style="text-align: center; padding: 30px; color: #94a3b8;">No payment or refund recorded.</td></tr>');
        }

        // Totals
        $('#lbl_subtotal').text(numerals(subtotal));
        $('#lbl_tax').text(numerals(tax));
        $('#lbl_grandtotal').text(numerals(totalCharges));
        $('#lbl_received').text(numerals(amountReceived));
        $('#lbl_refunded').text(numerals(amountRefunded));
        $('#refund_total_row').toggle(amountRefunded > 0);
        $('#lbl_paid').text(numerals(totalPaid));
        $('#lbl_balance').text(numerals(overpaidAmount > 0 ? overpaidAmount : balanceAmount));
        $('#amount_in_words').text(toIndianCurrencyWords(totalCharges));

        if(overpaidAmount > 0) {
            $('#balance_label').css('color', '#b45309').text('REFUND DUE');
            $('#balance_value').css('color', '#b45309');
        } else if(balanceAmount > 0) {
            $('#balance_label').css('color', '#991b1b');
            $('#balance_value').css('color', '#991b1b');
        } else {
            $('#balance_label').css('color', '#059669').text('FULLY SETTLED');
            $('#balance_value').css('color', '#059669');
        }

        $('#loading').hide();
        $('#invoice_content').fadeIn();
    }

    function formatDate(d) {
        const date = parseInvoiceDate(d);
        return date ? date.toLocaleDateString('en-GB', { timeZone: 'Asia/Kolkata', day: '2-digit', month: 'short', year: 'numeric' }).replace(/ /g, '-') : '-';
    }

    function formatDateShort(...values) {
        const date = values.map(parseInvoiceDate).find(Boolean);
        return date ? date.toLocaleDateString('en-GB', { timeZone: 'Asia/Kolkata', day: '2-digit', month: 'short' }).replace(/ /g, '-') : '-';
    }

    function parseInvoiceDate(value) {
        if (!value) return null;
        const text = String(value).trim();
        if (!text || /^0+$/.test(text) || text.startsWith('0000-00-00')) return null;
        const calendarDate = text.match(/^\d{4}-\d{2}-\d{2}(?=$| )/);
        const date = calendarDate ? new Date(calendarDate[0] + 'T00:00:00+05:30')
            : /^\d+$/.test(text) ? new Date(Number(text) * (text.length <= 10 ? 1000 : 1))
            : new Date(value);
        return Number.isNaN(date.getTime()) ? null : date;
    }

    function printInvoiceDocument() {
        document.title = invoicePdfFileName.replace(/\.pdf$/i, '');
        window.print();
    }

    function downloadPdfInvoice() {
        document.title = invoicePdfFileName.replace(/\.pdf$/i, '');
        window.print();
    }

    function sanitizeFileName(value) {
        return String(value || 'Hotel_Invoice').replace(/[\\/:*?"<>|#%{}~&]/g, '-').replace(/\s+/g, '_').replace(/-+/g, '-');
    }

    function numerals(n) {
        return (parseFloat(n) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function getStayNights(booking) {
        if (booking.STAY_NIGHTS) return booking.STAY_NIGHTS;
        const checkIn = booking.CHECK_IN_DATE ? new Date(booking.CHECK_IN_DATE) : null;
        const checkOut = booking.CHECK_OUT_DATE ? new Date(booking.CHECK_OUT_DATE) : null;
        if (!checkIn || !checkOut || isNaN(checkIn.getTime()) || isNaN(checkOut.getTime())) return '-';
        return Math.max(1, Math.ceil((checkOut - checkIn) / (1000 * 60 * 60 * 24)));
    }

    function addTaxSummary(summary, percent, taxable, tax, total) {
        const key = numerals(percent);
        if (!summary[key]) {
            summary[key] = { percent: percent, taxable: 0, tax: 0, total: 0 };
        }
        summary[key].taxable += parseFloat(taxable) || 0;
        summary[key].tax += parseFloat(tax) || 0;
        summary[key].total += parseFloat(total) || 0;
    }

    function renderTaxSummary(summary) {
        const rows = Object.keys(summary).sort(function(a, b) {
            return parseFloat(a) - parseFloat(b);
        }).map(function(key) {
            const row = summary[key];
            return `<tr>
                <td>${numerals(row.percent)}%</td>
                <td class="text-end">${numerals(row.taxable)}</td>
                <td class="text-end">${numerals(row.tax)}</td>
                <td class="text-end">${numerals(row.total)}</td>
            </tr>`;
        });
        $('#tax_summary_body').html(rows.length ? rows.join('') : '<tr><td colspan="4" class="text-center muted">No taxable charge lines.</td></tr>');
    }

    function toIndianCurrencyWords(amount) {
        amount = Math.round((parseFloat(amount) || 0) * 100) / 100;
        const rupees = Math.floor(amount);
        const paise = Math.round((amount - rupees) * 100);
        let words = numberToIndianWords(rupees) + ' Rupees';
        if (paise > 0) {
            words += ' and ' + numberToIndianWords(paise) + ' Paise';
        }
        return words + ' Only';
    }

    function numberToIndianWords(num) {
        const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        if (num === 0) return 'Zero';
        if (num < 20) return ones[num];
        if (num < 100) return tens[Math.floor(num / 10)] + (num % 10 ? ' ' + ones[num % 10] : '');
        if (num < 1000) return ones[Math.floor(num / 100)] + ' Hundred' + (num % 100 ? ' ' + numberToIndianWords(num % 100) : '');
        const units = [
            { value: 10000000, label: 'Crore' },
            { value: 100000, label: 'Lakh' },
            { value: 1000, label: 'Thousand' }
        ];
        for (let i = 0; i < units.length; i++) {
            if (num >= units[i].value) {
                return numberToIndianWords(Math.floor(num / units[i].value)) + ' ' + units[i].label + (num % units[i].value ? ' ' + numberToIndianWords(num % units[i].value) : '');
            }
        }
        return '';
    }

    function escapeInvoiceHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function(ch) {
            return ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'})[ch];
        });
    }

    function showInvoiceError(message) {
        $('#loading').hide();
        $('#invoice_content').hide();
        $('.no-print').hide();
        $('body').append('<div class="error-box">' + escapeInvoiceHtml(message) + '</div>');
    }
</script>

</body>
</html>
