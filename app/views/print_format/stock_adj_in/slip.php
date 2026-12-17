<?php
$company = $data["company"];
$master = $data["master"];
$items = $data["items"];
$ledger = $data["ledger"];

function sai_print_value($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function sai_date($seconds) {
    return intval($seconds) > 0 ? date('d-m-Y', intval($seconds)) : '';
}

function sai_qty($value) {
    return rtrim(rtrim(number_format(floatval($value), 3, '.', ''), '0'), '.');
}

$companyName = isset($company["COMPANY_NAME"]) ? $company["COMPANY_NAME"] : (isset($company["NAME"]) ? $company["NAME"] : "");
$companyAddress = isset($company["ADDRESS"]) ? $company["ADDRESS"] : "";
$companyPhone = isset($company["PHONE_NO"]) ? $company["PHONE_NO"] : (isset($company["CONTACT_NO"]) ? $company["CONTACT_NO"] : "");
$companyGstin = isset($company["GSTIN"]) ? $company["GSTIN"] : "";
$ledgerName = isset($ledger["LEDGER_NAME"]) ? $ledger["LEDGER_NAME"] : $master["LEDGER_NAME"];
$totalQty = 0;
$totalAmount = 0;
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Stock Adjustment In</title>
        <style>
            body { font-family: Arial, sans-serif; color: #222; font-size: 12px; margin: 0; padding: 20px; background: #fff; }
            .slip { border: 1px solid #222; padding: 16px; max-width: 900px; margin: 0 auto; }
            .header { border-bottom: 2px solid #222; padding-bottom: 10px; margin-bottom: 12px; text-align: center; }
            .company-name { font-size: 22px; font-weight: bold; text-transform: uppercase; }
            .company-meta { margin-top: 4px; line-height: 1.4; }
            .title { text-align: center; font-size: 17px; font-weight: bold; margin: 14px 0; text-transform: uppercase; letter-spacing: 1px; }
            .meta-table, .items-table { width: 100%; border-collapse: collapse; }
            .meta-table td { border: 1px solid #999; padding: 7px; vertical-align: top; }
            .label { font-weight: bold; color: #111; }
            .items-table { margin-top: 14px; }
            .items-table th, .items-table td { border: 1px solid #555; padding: 7px; }
            .items-table th { background: #efefef; text-align: left; }
            .text-end { text-align: right; }
            .remarks { margin-top: 12px; border: 1px solid #999; padding: 8px; min-height: 28px; }
            .signature-row { margin-top: 45px; width: 100%; }
            .signature { width: 32%; display: inline-block; text-align: center; vertical-align: top; }
            .signature-line { border-top: 1px solid #222; padding-top: 6px; margin: 0 18px; }
            .print-actions { max-width: 900px; margin: 12px auto; text-align: right; }
            .print-button { border: 1px solid #222; background: #222; color: #fff; padding: 8px 14px; cursor: pointer; }
            @media print {
                body { padding: 0; }
                .print-actions { display: none; }
                .slip { border: 1px solid #222; max-width: none; margin: 0; }
            }
        </style>
    </head>
    <body>
        <div class="print-actions">
            <button class="print-button" onclick="window.print()">Print</button>
        </div>
        <div class="slip">
            <div class="header">
                <div class="company-name"><?= sai_print_value($companyName) ?></div>
                <div class="company-meta">
                    <?= sai_print_value($companyAddress) ?>
                    <?php if ($companyPhone !== "") { ?> | Phone: <?= sai_print_value($companyPhone) ?><?php } ?>
                    <?php if ($companyGstin !== "") { ?> | GSTIN: <?= sai_print_value($companyGstin) ?><?php } ?>
                </div>
            </div>

            <div class="title">Stock Adjustment In</div>

            <table class="meta-table">
                <tr>
                    <td><span class="label">Voucher No:</span> <?= sai_print_value($master["VCH_NO"]) ?></td>
                    <td><span class="label">Date:</span> <?= sai_date($master["LONGDATE"]) ?></td>
                </tr>
                <tr>
                    <td><span class="label">Ledger:</span> <?= sai_print_value($ledgerName) ?></td>
                    <td><span class="label">Status:</span> <?= sai_print_value($master["VCH_STATUS"] !== "" ? $master["VCH_STATUS"] : "Active") ?></td>
                </tr>
            </table>

            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th>Item Name</th>
                        <th style="width: 120px;">Code</th>
                        <th style="width: 90px;" class="text-end">Qty</th>
                        <th style="width: 80px;">Unit</th>
                        <th style="width: 110px;" class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $index => $item) {
                        $qty = isset($item["QNTY_BILLED"]) ? floatval($item["QNTY_BILLED"]) : floatval($item["QNTY"]);
                        $amount = isset($item["TOTAL_AMOUNT"]) ? floatval($item["TOTAL_AMOUNT"]) : 0;
                        $totalQty += $qty;
                        $totalAmount += $amount;
                        ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= sai_print_value($item["ITEM_NAME"]) ?></td>
                            <td><?= sai_print_value($item["ITEM_CODE"]) ?></td>
                            <td class="text-end"><?= sai_qty($qty) ?></td>
                            <td><?= sai_print_value($item["UNIT"]) ?></td>
                            <td class="text-end"><?= number_format($amount, 2) ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Total</th>
                        <th class="text-end"><?= sai_qty($totalQty) ?></th>
                        <th></th>
                        <th class="text-end"><?= number_format($totalAmount, 2) ?></th>
                    </tr>
                </tfoot>
            </table>

            <div class="remarks">
                <span class="label">Adjustment Reason / Remarks:</span> <?= sai_print_value($master["NOTES"]) ?>
            </div>

            <div class="signature-row">
                <div class="signature"><div class="signature-line">Prepared By</div></div>
                <div class="signature"><div class="signature-line">Verified By</div></div>
                <div class="signature"><div class="signature-line">Approved By</div></div>
            </div>
        </div>
    </body>
</html>
