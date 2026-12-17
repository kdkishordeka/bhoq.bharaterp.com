<?php
$company = isset($data["company"]) ? $data["company"] : [];
$invoice = isset($data["invoice"]) ? $data["invoice"] : [];
$payment = isset($data["payment"]) ? $data["payment"] : [];
$subscription = isset($data["subscription"]) ? $data["subscription"] : [];
$plan = isset($data["plan"]) ? $data["plan"] : [];

function billing_receipt_text($value) {
    return htmlspecialchars(trim((string) $value));
}

function billing_receipt_date($millis) {
    $millis = intval($millis);
    if ($millis <= 0) {
        return "-";
    }
    return date("d-m-Y", intval($millis / 1000));
}

function billing_receipt_money($value) {
    return "Rs. " . number_format(floatval($value), 2);
}

$receiptNo = "RCPT-" . intval($payment["ID"]);
$planName = $plan && isset($plan["NAME"]) ? $plan["NAME"] : "Subscription Plan";
?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <title><?= billing_receipt_text($receiptNo) ?></title>
        <style>
            body { margin: 0; background: #f3f4f6; color: #111827; font-family: Arial, sans-serif; }
            .toolbar { position: sticky; top: 0; padding: 12px 18px; background: #111827; color: #fff; display: flex; justify-content: flex-end; gap: 10px; }
            .toolbar button { border: 0; border-radius: 6px; padding: 9px 14px; font-weight: 700; cursor: pointer; }
            .receipt { width: 760px; margin: 28px auto; background: #fff; border: 1px solid #e5e7eb; padding: 38px; }
            .top { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid #111827; padding-bottom: 18px; }
            h1 { margin: 0; font-size: 28px; letter-spacing: 0; }
            h2 { margin: 0 0 8px; font-size: 18px; }
            .muted { color: #6b7280; font-size: 13px; line-height: 1.5; }
            .right { text-align: right; }
            .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin: 24px 0; }
            .box { border: 1px solid #e5e7eb; padding: 12px; border-radius: 6px; }
            .label { color: #6b7280; font-size: 12px; margin-bottom: 4px; }
            .value { font-weight: 700; }
            .amount-box { text-align: center; padding: 24px; border: 1px solid #bbf7d0; background: #f0fdf4; border-radius: 8px; margin: 24px 0; }
            .amount-box .amount { font-size: 34px; font-weight: 800; color: #166534; }
            table { width: 100%; border-collapse: collapse; margin-top: 18px; }
            th { background: #f9fafb; text-align: left; color: #374151; font-size: 12px; padding: 11px; border: 1px solid #e5e7eb; }
            td { padding: 12px 11px; border: 1px solid #e5e7eb; vertical-align: top; }
            @media print {
                body { background: #fff; }
                .toolbar { display: none; }
                .receipt { width: auto; margin: 0; border: 0; padding: 0; }
            }
        </style>
    </head>
    <body>
        <div class="toolbar">
            <button onclick="window.print()">Print / Save PDF</button>
            <button onclick="window.close()">Close</button>
        </div>
        <div class="receipt">
            <div class="top">
                <div>
                    <h1>Payment Receipt</h1>
                    <div class="muted">SaaS subscription payment</div>
                </div>
                <div class="right">
                    <h2><?= billing_receipt_text(isset($company["COMPANY_NAME"]) ? $company["COMPANY_NAME"] : Session::getCompanyName()) ?></h2>
                    <div class="muted">
                        <?= billing_receipt_text(isset($company["EMAIL"]) ? $company["EMAIL"] : "") ?><br>
                        <?= billing_receipt_text(isset($company["PHONE_NO"]) ? $company["PHONE_NO"] : "") ?>
                    </div>
                </div>
            </div>

            <div class="amount-box">
                <div class="muted">Amount Received</div>
                <div class="amount"><?= billing_receipt_money($payment["AMOUNT"]) ?></div>
            </div>

            <div class="grid">
                <div class="box">
                    <div class="label">Receipt No</div>
                    <div class="value"><?= billing_receipt_text($receiptNo) ?></div>
                </div>
                <div class="box">
                    <div class="label">Payment Date</div>
                    <div class="value"><?= billing_receipt_date($payment["PAYMENT_ON"]) ?></div>
                </div>
                <div class="box">
                    <div class="label">Invoice No</div>
                    <div class="value"><?= billing_receipt_text($invoice["INVOICE_NO"]) ?></div>
                </div>
                <div class="box">
                    <div class="label">Payment Status</div>
                    <div class="value"><?= billing_receipt_text($payment["STATUS"]) ?></div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Plan</th>
                        <th>Period</th>
                        <th>Gateway</th>
                        <th>Payment ID</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?= billing_receipt_text($planName) ?></td>
                        <td><?= billing_receipt_date(isset($subscription["STARTS_ON"]) ? $subscription["STARTS_ON"] : 0) ?> to <?= billing_receipt_date(isset($subscription["ENDS_ON"]) ? $subscription["ENDS_ON"] : 0) ?></td>
                        <td><?= billing_receipt_text($payment["GATEWAY"]) ?></td>
                        <td><?= billing_receipt_text($payment["GATEWAY_PAYMENT_ID"]) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </body>
</html>
