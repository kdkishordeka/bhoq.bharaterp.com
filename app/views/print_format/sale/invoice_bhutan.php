<?php
$master = $data["master"];
$items = $data["items"];
$company = $data["company"];
$ledger = $data["ledger"];
$currency = 'Nu. ';
?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <title>Tax Invoice</title>
        <style>
            @page {
                size: A4;
                margin: 14mm 10mm 14mm 10mm;
            }
            body {
                font-family: 'Segoe UI', 'DejaVu Sans', Arial, sans-serif;
                font-size: 11pt;
                color: #222;
                background: #f7f7f7;
                margin: 0;
                padding: 0;
            }
            .invoice {
                width: 210mm;
                min-height: 297mm;
                margin: 0 auto;
                background: #fff;
                box-shadow: 0 0 8px #bbb;
                border-radius: 8px;
                padding: 24px 28px 18px 28px;
            }
            .invoice-title {
                text-align: center;
                font-size: 22pt;
                font-weight: 700;
                margin-bottom: 10px;
                letter-spacing: 1.5px;
                color: #2a3b4c;
            }
            .header {
                width: 100%;
                margin-bottom: 18px;
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
            }
            .company {
                width: 60%;
            }
            .company-logo {
                max-width: 120px;
                max-height: 60px;
                margin-bottom: 6px;
            }
            .company-name {
                font-size: 15pt;
                font-weight: bold;
                color: #1a2a3a;
            }
            .invoice-info {
                width: 38%;
                text-align: right;
                font-size: 10.5pt;
            }
            .clear { clear: both; }
            .section-title {
                font-size: 12pt;
                font-weight: 600;
                color: #2a3b4c;
                margin-top: 18px;
                margin-bottom: 6px;
            }
            .billto td {
                padding: 10px 8px 10px 8px;
                font-size: 10.5pt;
                background: #f2f6fa;
                border-radius: 4px;
                border: 1px solid #e0e6ed;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 12px;
            }
            th, td {
                border: 1px solid #d1d5db;
                padding: 7px 8px;
                font-size: 10pt;
            }
            th {
                font-weight: 600;
                text-align: center;
                background: #eaf1fb;
                color: #2a3b4c;
            }
            .totals td {
                font-weight: bold;
                background: #f8fafc;
            }
            .amount-words {
                margin-top: 16px;
                font-weight: 600;
                font-size: 10.5pt;
                color: #1a2a3a;
            }
            .signature {
                margin-top: 48px;
                display: flex;
                justify-content: space-between;
            }
            .signature-left {
                width: 45%;
                font-size: 10pt;
            }
            .signature-right {
                width: 45%;
                text-align: right;
                font-size: 10pt;
            }
            .terms {
                margin-top: 24px;
                font-size: 9.5pt;
                color: #444;
            }
            .bold { font-weight: bold; }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
            @media print {
                body { background: #fff !important; }
                .invoice { box-shadow: none; border-radius: 0; }
                * {
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
            }
        </style>
    </head>
    <body>
        <div class="invoice">
            <div class="invoice-title">TAX INVOICE</div>
            <div class="header">
                <div class="company" style="display: flex; align-items: flex-start; gap: 18px;">
                    <div>
                        <?php $logo = system_settings::getSetting(system_settings::COMPANY_LOGO);
                        if (!empty($logo)):
                            ?>
                            <img src="<?= $logo ?>" class="company-logo" alt="Logo" style="max-width: 110px; max-height: 60px; margin-bottom: 6px; display:block;">
<?php endif; ?>
                    </div>
                    <div>
                        <div class="company-name"><?= htmlspecialchars($company["COMPANY_NAME"]) ?></div>
                        <div><?= htmlspecialchars($company["ADDRESS"]) ?></div>
                        <div><?= htmlspecialchars($company["CITY"]) ?>, <?= htmlspecialchars($company["STATE"]) ?></div>
                        <div><span class="bold">GSTIN:</span> <?= htmlspecialchars($company["GSTN"]) ?></div>
                        <div><span class="bold">State:</span> <?= htmlspecialchars($company["STATE"]) ?></div>
                        <div><span class="bold">Phone:</span> <?= htmlspecialchars($company["PHONE_NO"]) ?></div>
                    </div>
                </div>
                <div class="invoice-info">
                    <div><span class="bold">Invoice No:</span> <?= $master["VCH_NO"] ?></div>
                    <div><span class="bold">Invoice Date:</span> <?= date("d-m-Y", $master["LONGDATE"]) ?></div>
                    <div><span class="bold">Order No:</span> <?= $master["ORDER_NO"] ?></div>
                </div>
            </div>
            <div class="section-title">Bill To</div>
            <table class="billto">
                <tr>
                    <td>
                        <span class="bold">Name:</span> <?= $master["LEDGER_NAME"] ?><br>
                        <span class="bold">Address:</span> <?= $ledger["ADDRESS"] ?><br>
                        <span class="bold">State:</span> <?= $ledger["STATE"] ?><br>
                        <span class="bold">Phone:</span> <?= $ledger["PHONE_NO"] ?>
                    </td>
                </tr>
            </table>
            <div class="section-title">Items</div>
            <table>
                <thead>
                    <tr>
                        <th width="5%">Sl</th>
                        <th>Description of Goods</th>
                        <th width="10%">Qty</th>
                        <th width="12%">Rate</th>
                        <th width="10%">GST</th>
                        <th width="15%">Amount</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($items as $i => $item) { ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td><?= $item["ITEM_NAME"] ?></td>
                            <td class="text-center"><?= SaleInvoiceQuantity::invoiceCell($item) ?></td>
                            <td class="text-right"><?= $currency ?><?= number_format($item["PRICE_EXCL_TAX"], 2) ?></td>
                            <td class="text-right"><?= $currency ?><?= number_format($item["TAX_AMOUNT"], 2) ?></td>
                            <td class="text-right"><?= $currency ?><?= number_format($item["BILLED_AMOUNT_EXCL_TAX"], 2) ?></td>
                        </tr>
<?php } ?>
                </tbody>
            </table>
            <table class="totals">
                <tr>
                    <td width="75%">Sub Total</td>
                    <td width="25%" class="text-right"><?= $currency ?><?= number_format($master["SUM_TREAD_DISCOUNT_EXCL_TAX"], 2) ?></td>
                </tr>
                <tr>
                    <td>Discount</td>
                    <td class="text-right"><?= $currency ?><?= number_format($master["CASH_DISC_AMOUNT"], 2) ?></td>
                </tr>
                <tr>
                    <td>GST Amount</td>
                    <td class="text-right"><?= $currency ?><?= number_format($master["TAX_AMOUNT"], 2) ?></td>
                </tr>
                <tr>
                    <td>Round Off</td>
                    <td class="text-right"><?= $currency ?><?= number_format($master["ROUND_OFF"], 2) ?></td>
                </tr>
                <tr>
                    <td class="bold">GRAND TOTAL</td>
                    <td class="text-right bold" style="font-size:12pt; color:#1a2a3a; background:#eaf1fb;"><?= $currency ?><?= number_format($master["GRAND_TOTAL"], 2) ?></td>
                </tr>
            </table>
            <div class="amount-words">
                Amount in Words: <?= Session::convertNumberToWords($master["GRAND_TOTAL"]) ?>
            </div>
            <div class="signature">
                <div class="signature-left">
                    E. & O. E
                </div>
                <div class="signature-right">
                    For <?= $company["COMPANY_NAME"] ?><br><br>
                    ___________________________<br>
                    Authorised Signatory
                </div>
            </div>
            <div class="terms">
                <span class="bold">Terms & Conditions</span><br>
<?= invoice_settings::getSetting(invoice_settings::SALE_TNC) ?>
            </div>
        </div>
    </body>
</html>
