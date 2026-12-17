<?php
$company = isset($data["company"]) ? $data["company"] : [];
$invoice = isset($data["invoice"]) ? $data["invoice"] : [];
$subscription = isset($data["subscription"]) ? $data["subscription"] : [];
$plan = isset($data["plan"]) ? $data["plan"] : [];
$payments = isset($data["payments"]) ? $data["payments"] : [];

function billing_doc_text($value) {
    return htmlspecialchars(trim((string) $value));
}

function billing_doc_date($millis) {
    $millis = intval($millis);
    if ($millis <= 0) {
        return "-";
    }
    return date("d-m-Y", intval($millis / 1000));
}

function billing_doc_money($value) {
    return "Rs. " . number_format(floatval($value), 2);
}

$total = floatval($invoice["TOTAL_AMOUNT"]);
$paid = floatval($invoice["PAID_AMOUNT"]);
$due = max(0, $total - $paid);
$planName = $plan && isset($plan["NAME"]) ? $plan["NAME"] : "Subscription Plan";
$cycle = $subscription && isset($subscription["BILLING_CYCLE"]) ? $subscription["BILLING_CYCLE"] : "";
?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <title><?= billing_doc_text($invoice["INVOICE_NO"]) ?></title>
        <style>
            body { margin: 0; background: #f3f4f6; color: #111827; font-family: Arial, sans-serif; }
            .toolbar { position: sticky; top: 0; padding: 12px 18px; background: #111827; color: #fff; display: flex; justify-content: flex-end; gap: 10px; }
            .toolbar button { border: 0; border-radius: 6px; padding: 9px 14px; font-weight: 700; cursor: pointer; }
            .invoice { width: 820px; margin: 28px auto; background: #fff; border: 1px solid #e5e7eb; padding: 38px; }
            .top { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid #111827; padding-bottom: 18px; }
            h1 { margin: 0; font-size: 28px; letter-spacing: 0; }
            h2 { margin: 0 0 8px; font-size: 18px; }
            .muted { color: #6b7280; font-size: 13px; line-height: 1.5; }
            .right { text-align: right; }
            .meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin: 24px 0; }
            .box { border: 1px solid #e5e7eb; padding: 12px; border-radius: 6px; }
            .label { color: #6b7280; font-size: 12px; margin-bottom: 4px; }
            .value { font-weight: 700; }
            table { width: 100%; border-collapse: collapse; margin-top: 18px; }
            th { background: #f9fafb; text-align: left; color: #374151; font-size: 12px; padding: 11px; border: 1px solid #e5e7eb; }
            td { padding: 12px 11px; border: 1px solid #e5e7eb; vertical-align: top; }
            .amount { text-align: right; }
            .totals { width: 330px; margin-left: auto; margin-top: 20px; }
            .totals-row { display: flex; justify-content: space-between; padding: 9px 0; border-bottom: 1px solid #e5e7eb; }
            .grand { font-size: 18px; font-weight: 800; }
            .status { display: inline-block; padding: 5px 10px; border-radius: 999px; color: #fff; background: #dc2626; font-size: 12px; font-weight: 700; }
            .status.paid { background: #16a34a; }
            .status.partial { background: #d97706; }
            @media print {
                body { background: #fff; }
                .toolbar { display: none; }
                .invoice { width: auto; margin: 0; border: 0; padding: 0; }
            }
        </style>
    </head>
    <body>
        <div class="toolbar">
            <button onclick="window.print()">Print / Save PDF</button>
            <button onclick="window.close()">Close</button>
        </div>
        <div class="invoice">
            <div class="top">
                <div>
                    <h1>Billing Invoice</h1>
                    <div class="muted">SaaS subscription invoice</div>
                </div>
                <div class="right">
                    <h2><?= billing_doc_text(isset($company["COMPANY_NAME"]) ? $company["COMPANY_NAME"] : Session::getCompanyName()) ?></h2>
                    <div class="muted">
                        <?= billing_doc_text(isset($company["EMAIL"]) ? $company["EMAIL"] : "") ?><br>
                        <?= billing_doc_text(isset($company["PHONE_NO"]) ? $company["PHONE_NO"] : "") ?>
                    </div>
                </div>
            </div>

            <div class="meta">
                <div class="box">
                    <div class="label">Invoice No</div>
                    <div class="value"><?= billing_doc_text($invoice["INVOICE_NO"]) ?></div>
                </div>
                <div class="box">
                    <div class="label">Invoice Date</div>
                    <div class="value"><?= billing_doc_date($invoice["INVOICE_DATE"]) ?></div>
                </div>
                <div class="box">
                    <div class="label">Status</div>
                    <?php $status = strtoupper($invoice["STATUS"]); ?>
                    <div class="value"><span class="status <?= strtolower($status) ?>"><?= billing_doc_text($status) ?></span></div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Cycle</th>
                        <th>Period</th>
                        <th class="amount">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?= billing_doc_text($planName) ?></td>
                        <td><?= billing_doc_text($cycle) ?></td>
                        <td><?= billing_doc_date(isset($subscription["STARTS_ON"]) ? $subscription["STARTS_ON"] : 0) ?> to <?= billing_doc_date(isset($subscription["ENDS_ON"]) ? $subscription["ENDS_ON"] : 0) ?></td>
                        <td class="amount"><?= billing_doc_money($invoice["SUBTOTAL"]) ?></td>
                    </tr>
                </tbody>
            </table>

            <div class="totals">
                <div class="totals-row"><span>Subtotal</span><strong><?= billing_doc_money($invoice["SUBTOTAL"]) ?></strong></div>
                <div class="totals-row"><span>Tax</span><strong><?= billing_doc_money($invoice["TAX_AMOUNT"]) ?></strong></div>
                <div class="totals-row grand"><span>Total</span><span><?= billing_doc_money($total) ?></span></div>
                <div class="totals-row"><span>Paid</span><strong><?= billing_doc_money($paid) ?></strong></div>
                <div class="totals-row"><span>Balance</span><strong><?= billing_doc_money($due) ?></strong></div>
            </div>

            <?php if (count($payments) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Payment</th>
                            <th>Gateway</th>
                            <th>Status</th>
                            <th class="amount">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?= billing_doc_date($payment["PAYMENT_ON"]) ?><br><span class="muted"><?= billing_doc_text($payment["GATEWAY_PAYMENT_ID"]) ?></span></td>
                                <td><?= billing_doc_text($payment["GATEWAY"]) ?></td>
                                <td><?= billing_doc_text($payment["STATUS"]) ?></td>
                                <td class="amount"><?= billing_doc_money($payment["AMOUNT"]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </body>
</html>
