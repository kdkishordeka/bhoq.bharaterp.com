<?php
$company = isset($data["company"]) ? $data["company"] : array();
$master = isset($data["master"]) ? $data["master"] : array();
$items = isset($data["items"]) ? $data["items"] : array();
$table = isset($data["table"]) && is_array($data["table"]) ? $data["table"] : array();
$waiter = isset($data["waiter"]) && is_array($data["waiter"]) ? $data["waiter"] : array();
$guestCount = isset($data["guestCount"]) ? intval($data["guestCount"]) : (isset($master["GUEST_COUNT"]) ? intval($master["GUEST_COUNT"]) : 0);
$orderMode = isset($master["DELIVERY_MODE"]) && trim($master["DELIVERY_MODE"]) !== "" ? str_replace("_", "-", strtoupper($master["DELIVERY_MODE"])) : "DINE-IN";

$customerName = "";
if (isset($master["BUYER_NAME"]) && trim($master["BUYER_NAME"]) !== "") {
    $customerName = trim($master["BUYER_NAME"]);
} elseif (isset($master["CUSTOMER_NAME"]) && trim($master["CUSTOMER_NAME"]) !== "") {
    $customerName = trim($master["CUSTOMER_NAME"]);
} elseif (isset($master["LEDGER_NAME"]) && trim($master["LEDGER_NAME"]) !== "") {
    $customerName = trim($master["LEDGER_NAME"]);
}
$customerPhone = isset($master["BUYER_PHONE_NO"]) && trim($master["BUYER_PHONE_NO"]) !== "" ? trim($master["BUYER_PHONE_NO"]) : (isset($master["PHONE_NO"]) ? trim($master["PHONE_NO"]) : "");

$receiptGiftCard = isset($master["RECEIPT_TO_GIFT_CARD"]) ? floatval($master["RECEIPT_TO_GIFT_CARD"]) : 0;
$giftCardCode = isset($master["GIFT_CARD_CODE"]) ? trim($master["GIFT_CARD_CODE"]) : "";
$receiptTotal = isset($master["RECEIPT_TOTAL"]) ? floatval($master["RECEIPT_TOTAL"]) : 0;
$firstAmount = static function ($record, $keys) {
    foreach ($keys as $key) {
        if (isset($record[$key])) {
            return floatval($record[$key]);
        }
    }
    return 0.0;
};
$subtotal = $firstAmount($master, ["SUM_BILLED_AMOUNT_EXCL_TAX", "TAXABLE_VALUE", "SUM_BILLED_AMOUNT"]);
$discount = isset($master["TAXABLE_VALUE"]) ? max(0, $subtotal - floatval($master["TAXABLE_VALUE"])) : $firstAmount($master, ["TOTAL_DISC_AMOUNT_EXCL_TAX", "TOTAL_DISC_AMOUNT", "CASH_DISC_AMOUNT"]);
$serviceCharge = $firstAmount($master, ["SERVICE_CHARGE_AMOUNT"]);
$grandTotal = $firstAmount($master, ["GRAND_TOTAL", "TOTAL_AMOUNT"]) + $serviceCharge;
$totalRows = [
    "Discount" => -$discount,
    "GST" => $firstAmount($master, ["TAX_AMOUNT"]),
    "Extra Charge" => $firstAmount($master, ["EXTRA_CHARGE"]),
    "Adjustment" => -$firstAmount($master, ["ADJUSTMENT"]),
    "Coupon Discount" => -$firstAmount($master, ["COUPON_DISCOUNT"]),
    "Plan Discount" => -$firstAmount($master, ["DISCOUNT_PLAN_DISCOUNT"]),
    "Round Off" => -$firstAmount($master, ["ROUND_OFF"]),
    "Service Charge" => $serviceCharge
];
$dueAmount = max(0, $grandTotal - $receiptTotal);
$orderSource = isset($master["ORDER_SOURCE"]) ? trim($master["ORDER_SOURCE"]) : "";
$orderRef = isset($master["ORDER_REFF"]) ? trim($master["ORDER_REFF"]) : "";
$onlinePaymentStatus = isset($master["ONLINE_PAYMENT_STATUS"]) ? trim($master["ONLINE_PAYMENT_STATUS"]) : "";
$onlinePaymentMode = isset($master["ONLINE_PAYMENT_MODE"]) ? trim($master["ONLINE_PAYMENT_MODE"]) : "";
$onlinePaymentReference = isset($master["ONLINE_PAYMENT_REFERENCE"]) ? trim($master["ONLINE_PAYMENT_REFERENCE"]) : "";
$createOn = isset($master["CREATE_ON"]) ? $master["CREATE_ON"] : time();
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Invoice - <?= htmlspecialchars(isset($master["VCH_NO"]) && $master["VCH_NO"] ? $master["VCH_NO"] : (isset($master["SL_NO"]) ? $master["SL_NO"] : "")) ?></title>
        <style>
            @page {
                margin: 0;
                size: 80mm auto;
            }
            @media print {
                body, html {
                    margin: 0 !important;
                    padding: 0 !important;
                    background: #fff !important;
                    color: #000 !important;
                }
                .receipt-container {
                    margin: 0 !important;
                    padding: 2mm 3mm !important;
                    width: 100% !important;
                    box-shadow: none !important;
                }
                .no-print {
                    display: none !important;
                }
            }
            body {
                margin: 0;
                padding: 10px 0;
                font-family: 'Arial Narrow', 'Helvetica Narrow', Arial, sans-serif;
                font-weight: bold;
                background: #f4f4f4;
                color: #000;
                -webkit-print-color-adjust: exact;
            }
            .receipt-container {
                width: 76mm;
                margin: 0 auto;
                padding: 3mm 4mm;
                background: #fff;
                box-sizing: border-box;
                font-size: 11px;
                line-height: 1.35;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }
            .text-center { text-align: center; }
            .text-right { text-align: right; }
            .text-left { text-align: left; }
            .bold { font-weight: bold; }
            .uppercase { text-transform: uppercase; }

            .company-name {
                font-size: 15px;
                font-weight: 800;
                letter-spacing: 0.5px;
                margin-top: 3px;
                line-height: 1.2;
            }
            .company-sub {
                font-size: 10px;
                color: #222;
                margin-top: 2px;
            }

            .dashed-divider {
                border: 0;
                border-top: 1px dashed #000;
                margin: 5px 0;
            }
            .solid-divider {
                border: 0;
                border-top: 1px solid #000;
                margin: 5px 0;
            }

            .badge {
                display: inline-block;
                padding: 2px 8px;
                border: 1px solid #000;
                font-weight: bold;
                font-size: 11px;
                letter-spacing: 0.5px;
                border-radius: 2px;
                margin-top: 4px;
            }

            .info-table, .items-table, .totals-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 11px;
            }

            .info-table td {
                padding: 1.5px 0;
                vertical-align: top;
            }
            .info-label {
                width: 38%;
                color: #111;
            }
            .info-value {
                width: 62%;
                text-align: right;
                font-weight: 600;
            }

            .items-table th {
                padding: 4px 0;
                border-bottom: 1px solid #000;
                font-weight: bold;
                font-size: 11px;
            }
            .items-table td {
                padding: 3px 0;
                vertical-align: top;
            }

            .totals-table td {
                padding: 2px 0;
            }

            .grand-total-row {
                font-size: 14px;
                font-weight: bold;
                border-top: 1px dashed #000;
                border-bottom: 1px dashed #000;
                padding: 4px 0;
                margin: 4px 0;
            }

            .payment-card {
                border: 1px dashed #000;
                padding: 5px 6px;
                margin: 5px 0;
                background: #fafafa;
            }

            .footer-msg {
                margin-top: 8px;
                font-size: 11px;
                font-weight: bold;
            }
        </style>
    </head>
    <body>
        <!-- Top Action Bar (hidden on print) -->
        <div class="no-print" style="margin-bottom: 12px; text-align: center;">
            <button onclick="window.print()" style="padding: 7px 14px; background: #2563eb; color: #fff; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; font-size: 13px;">
                🖨️ Print
            </button>
            <button onclick="if (window.opener) {
                        window.close();
                    } else {
                        window.history.back();
                    }" style="padding: 7px 14px; background: #64748b; color: #fff; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; font-size: 13px; margin-left: 8px;">
                ✕ Close
            </button>
        </div>
        <div class="receipt-container">
            <!-- Logo & Restaurant Header -->
            <div class="text-center">
                <?php require __DIR__ . "/company_logo.php"; ?>
                <div class="company-name uppercase"><?= htmlspecialchars(isset($company["COMPANY_NAME"]) ? $company["COMPANY_NAME"] : "RESTAURANT") ?></div>
                <div class="company-sub">
                <?= htmlspecialchars(isset($company["ADDRESS"]) ? $company["ADDRESS"] : "") ?>
                <?= !empty($company["CITY"]) ? ", " . htmlspecialchars($company["CITY"]) : "" ?>
                </div>
                <?php if (!empty($company["PHONE_NO"])): ?>
                    <div class="company-sub">Ph: +91 <?= htmlspecialchars($company["PHONE_NO"]) ?></div>
                <?php endif; ?>
                <?php if (!empty($company["GSTN"])): ?>
                    <div class="company-sub bold">GSTIN: <?= htmlspecialchars($company["GSTN"]) ?></div>
                <?php endif; ?>
                <?php if (!empty($company["FSSAI_NO"])): ?>
                    <div class="company-sub bold">FSSAI No: <?= htmlspecialchars($company["FSSAI_NO"]) ?></div>
<?php endif; ?>

                <div class="badge uppercase"><?= htmlspecialchars($orderMode) ?></div>
            </div>

            <hr class="dashed-divider">

            <!-- Invoice Header Information -->
            <table class="info-table">
                <tr>
                    <td class="info-label">Invoice No:</td>
                    <td class="info-value"><strong><?= htmlspecialchars(isset($master["VCH_NO"]) && $master["VCH_NO"] ? $master["VCH_NO"] : (isset($master["SL_NO"]) ? $master["SL_NO"] : "-")) ?></strong></td>
                </tr>
                <tr>
                    <td class="info-label">Date & Time:</td>
                    <td class="info-value"><?= date("d-M-Y h:i A", $createOn) ?></td>
                </tr>
                <tr>
                    <td class="info-label">Customer:</td>
                    <td class="info-value"><strong><?= htmlspecialchars($customerName !== "" ? $customerName : "WALK-IN CUSTOMER") ?></strong></td>
                </tr>
<?php if ($customerPhone !== ""): ?>
                    <tr>
                        <td class="info-label">Phone:</td>
                        <td class="info-value"><?= htmlspecialchars($customerPhone) ?></td>
                    </tr>
<?php endif; ?>
<?php if (!empty($table["TABLE_NAME"])): ?>
                    <tr>
                        <td class="info-label">Table:</td>
                        <td class="info-value"><?= htmlspecialchars($table["TABLE_NAME"]) ?></td>
                    </tr>
<?php endif; ?>
<?php if (!empty($waiter["NAME"])): ?>
                    <tr>
                        <td class="info-label">Waiter:</td>
                        <td class="info-value"><?= htmlspecialchars($waiter["NAME"]) ?></td>
                    </tr>
<?php endif; ?>
<?php if ($guestCount > 0): ?>
                    <tr>
                        <td class="info-label">Covers:</td>
                        <td class="info-value"><?= $guestCount ?></td>
                    </tr>
<?php endif; ?>
<?php if (!empty($master["DELIVERY_ADDRESS"])): ?>
                    <tr>
                        <td class="info-label">Address:</td>
                        <td class="info-value"><?= htmlspecialchars($master["DELIVERY_ADDRESS"]) ?></td>
                    </tr>
<?php endif; ?>
<?php if ($orderSource !== "" || $orderRef !== ""): ?>
                    <tr>
                        <td class="info-label">Source / Ref:</td>
                        <td class="info-value">
                    <?= htmlspecialchars($orderSource !== "" ? $orderSource : "Direct") ?><?= $orderRef !== "" ? " / " . htmlspecialchars($orderRef) : "" ?>
                        </td>
                    </tr>
<?php endif; ?>
<?php if ($onlinePaymentStatus !== ""): ?>
                    <tr>
                        <td class="info-label">Online Pay:</td>
                        <td class="info-value">
                    <?= htmlspecialchars($onlinePaymentStatus) ?><?= $onlinePaymentMode !== "" ? " (" . htmlspecialchars($onlinePaymentMode) . ")" : "" ?>
                        </td>
                    </tr>
<?php endif; ?>
<?php if ($onlinePaymentReference !== ""): ?>
                    <tr>
                        <td class="info-label">Pay Ref:</td>
                        <td class="info-value"><?= htmlspecialchars($onlinePaymentReference) ?></td>
                    </tr>
<?php endif; ?>
            </table>

            <hr class="dashed-divider">

            <!-- Billed Items Table -->
            <table class="items-table">
                <thead>
                    <tr>
                        <th class="text-left" style="width: 52%;">ITEM</th>
                        <th class="text-center" style="width: 18%;">QTY</th>
                        <th class="text-right" style="width: 30%;">BEFORE TAX (₹)</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($items as $row): ?>
    <?php if (!empty($row["ITEM_NAME"])): // Skip non-item / ledger rows  ?>
                            <tr>
                                <td class="text-left">
                                    <div class="bold"><?= htmlspecialchars($row["ITEM_NAME"]) ?></div>
        <?php if (!empty($row["DESCRIPTION"])): ?>
                                        <div style="font-size: 9.5px; color: #444; margin-left: 4px;">
                                            • <?= htmlspecialchars($row["DESCRIPTION"]) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center bold" style="vertical-align: top;">
                                    <?= isset($row["QNTY"]) ? $row["QNTY"] : (isset($row["QNTY_BILLED"]) ? $row["QNTY_BILLED"] : 1) ?>
                                </td>
                                <td class="text-right bold" style="vertical-align: top;">
                            <?= number_format($firstAmount($row, ["BILLED_AMOUNT_EXCL_TAX", "TOTAL_AMOUNT_EXCL_TAX", "TOTAL_AMOUNT"]), 2) ?>
                                </td>
                            </tr>
    <?php endif; ?>
<?php endforeach; ?>
                </tbody>
            </table>

            <hr class="dashed-divider">

            <!-- Subtotal & Tax Breakdown -->
            <table class="totals-table">
                <tr>
                    <td class="text-left">Subtotal</td>
                    <td class="text-right"><?= number_format($subtotal, 2) ?></td>
                </tr>
<?php foreach ($totalRows as $label => $amount): ?>
    <?php if (abs($amount) >= 0.005): ?>
                        <tr>
                            <td class="text-left"><?= $label ?></td>
                            <td class="text-right"><?= number_format($amount, 2) ?></td>
                        </tr>
    <?php endif; ?>
<?php endforeach; ?>
            </table>

            <!-- Grand Total Highlight Box -->
            <div class="grand-total-row">
                <table style="width: 100%;">
                    <tr>
                        <td class="text-left">GRAND TOTAL</td>
                        <td class="text-right">₹<?= number_format($grandTotal, 2) ?></td>
                    </tr>
                </table>
            </div>

            <!-- Payment Summary Card -->
            <div class="payment-card">
                <div class="text-center bold uppercase" style="font-size: 10px; letter-spacing: 0.5px; margin-bottom: 3px;">
                    Payment Summary
                </div>
                <table class="totals-table">
<?php if (isset($master["RECEIPT_TO_CASH"]) && floatval($master["RECEIPT_TO_CASH"]) > 0): ?>
                        <tr>
                            <td class="text-left">Cash Paid</td>
                            <td class="text-right"><?= number_format($master["RECEIPT_TO_CASH"], 2) ?></td>
                        </tr>
<?php endif; ?>
<?php if (isset($master["RECEIPT_TO_BANK"]) && floatval($master["RECEIPT_TO_BANK"]) > 0): ?>
                        <tr>
                            <td class="text-left">Bank / Card / UPI</td>
                            <td class="text-right"><?= number_format($master["RECEIPT_TO_BANK"], 2) ?></td>
                        </tr>
<?php endif; ?>
<?php if ($receiptGiftCard > 0): ?>
                        <tr>
                            <td class="text-left">Gift Card<?= $giftCardCode !== "" ? " (" . htmlspecialchars($giftCardCode) . ")" : "" ?></td>
                            <td class="text-right"><?= number_format($receiptGiftCard, 2) ?></td>
                        </tr>
<?php endif; ?>
                    <tr>
                        <td class="text-left bold" style="border-top: 1px dashed #000; padding-top: 3px;">Total Paid</td>
                        <td class="text-right bold" style="border-top: 1px dashed #000; padding-top: 3px;"><?= number_format($receiptTotal, 2) ?></td>
                    </tr>
<?php if ($dueAmount > 0): ?>
                        <tr>
                            <td class="text-left bold" style="color: #000;">Balance Due</td>
                            <td class="text-right bold" style="color: #000;"><?= number_format($dueAmount, 2) ?></td>
                        </tr>
<?php endif; ?>
                </table>
            </div>

            <hr class="dashed-divider">

            <!-- Footer Message -->
            <div class="text-center footer-msg">
                <div>Thank you for dining with us!</div>
                <div style="font-size: 10px; font-weight: normal; margin-top: 2px;">Please Visit Again</div>
            </div>
        </div>

        <!-- Automatic Print Script -->
        <script>
            window.onload = function () {
                window.print();
            };
        </script>
    </body>
</html>
