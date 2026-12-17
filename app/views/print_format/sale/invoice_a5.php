<?php
$master = $data["master"];
$items = $data["items"];
$company = $data["company"];
$tex_summary = $data["tex_summary"];
$ledger = $data["ledger"];

$tax_tye = $master["TAX_NAME"];

// Digital Signature Logic
$signatureImage = "";
$stampName = system_settings::getSetting(system_settings::COMPANY_STAMP);
if (!empty($stampName)) {
    $db_sig = new DbCompanyLoader(Config::getDatabase());
    $stampRow = $db_sig->select(["IMAGE"], "COMPANY_STAMP")->where(["NAME" => $stampName, "STATUS" => 1])->fetchRow();
    if ($stampRow && !empty($stampRow["IMAGE"])) {
        $signatureImage = $stampRow["IMAGE"];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Tax Invoice (A5)</title>
        <style>
            /* mPDF compatible styles for A5 */
            @page {
                size: A5 Portrait;
                margin: 5mm;
            }

            html, body {
                margin: 0;
                padding: 0;
                font-family: dejavusans, sans-serif;
                background-color: #f0f0f0; /* Gray background for browser view */
            }

            body {
                font-size: 8pt;
                line-height: 1.2;
                color: #333;
            }

            .invoice-container {
                width: 148mm;
                height: 210mm;
                display: flex;
                flex-direction: column;
                padding: 5mm;
                box-sizing: border-box;
                background-color: #fff;
                margin: 10mm auto; /* Center the page in browser */
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
                position: relative;
            }

            @media print {
                html, body {
                    height: 100%;
                    background-color: #fff;
                }
                .invoice-container {
                    width: 100%;
                    height: 100%;
                    margin: 0;
                    box-shadow: none;
                    padding: 2mm;
                }
            }

            .main-content {
                flex: 1 0 auto;
            }

            .invoice-header {
                width: 100%;
                border-bottom: 1.5px solid #2c3e50;
                padding-bottom: 5px;
                margin-bottom: 5px;
            }

            /* ... rest of existing styles ... */
            .company-details {
                width: 65%;
                float: left;
            }

            .invoice-details {
                width: 35%;
                float: right;
                text-align: right;
            }

            .clearfix {
                clear: both;
            }

            .invoice-title {
                font-size: 14pt;
                font-weight: bold;
                text-align: center;
                margin: 0 0 5px;
                color: #2c3e50;
                text-transform: uppercase;
                letter-spacing: 1px;
                border-bottom: 1.5px solid #e67e22;
                padding-bottom: 2px;
                display: inline-block;
                width: 40%;
                margin-left: 30%;
            }

            .buyer-details {
                width: 100%;
                margin-bottom: 5px;
                padding: 5px;
                background-color: #f8f9fa;
                border-radius: 3px;
            }

            .buyer-info {
                width: 100%;
            }

            .section-title {
                font-weight: bold;
                margin-bottom: 2px;
                color: #2c3e50;
                font-size: 9pt;
                text-decoration: underline;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin: 5px 0;
            }

            th, td {
                border: 1px solid #ddd;
                padding: 3px;
                text-align: left;
                font-size: 7.5pt;
            }

            th {
                background-color: #2c3e50;
                color: #fff;
                font-weight: bold;
            }

            tr.even {
                background-color: #f2f2f2;
            }

            .totals {
                width: 100%;
                margin-top: 5px;
            }

            .gst-summary {
                width: 55%;
                float: left;
            }

            .grand-total {
                width: 43%;
                float: right;
            }

            .grand-total table {
                border: 1px solid #ddd;
            }

            .grand-total-row {
                background-color: #e67e22;
                color: white;
                font-weight: bold;
            }

            .amount-in-words {
                margin: 5px 0;
                padding: 3px;
                background-color: #f8f9fa;
                border-left: 2px solid #e67e22;
                font-style: italic;
                font-size: 7.5pt;
            }

            .invoice-footer {
                flex-shrink: 0;
                margin-top: auto;
            }

            .signature {
                width: 100%;
                margin-top: 10px;
                padding-top: 5px;
            }
            /* ... rest of styles ... */

            .signature-left {
                width: 40%;
                float: left;
                font-size: 7pt;
            }

            .signature-box {
                width: 50%;
                float: right;
                text-align: right;
            }

            .signature-img {
                max-height: 40px;
                max-width: 120px;
                display: block;
                margin: 2px 0 2px auto; /* Align signature to the right */
            }

            .signature-line {
                margin-top: 25px;
                border-top: 1px solid #333;
                padding-top: 2px;
                width: 120px;
                display: inline-block;
                font-size: 8pt;
            }

            .terms {
                margin-top: 10px;
                padding: 5px;
                background-color: #f8f9fa;
                border-radius: 3px;
                font-size: 7pt;
            }

            .terms-title {
                font-weight: bold;
                margin-bottom: 2px;
                color: #2c3e50;
                border-bottom: 1px solid #ddd;
            }

            .bank-details-wrapper {
                margin-top: 10px;
                display: flex;
                justify-content: space-between;
                align-items: flex-end;
                gap: 5mm;
            }

            .bank-details {
                flex: 1;
                padding: 5px;
                background-color: #e9f7ef;
                border-radius: 3px;
                border-left: 2px solid #27ae60;
                font-size: 7pt;
            }

            .bank-title {
                font-weight: bold;
                margin-bottom: 2px;
                color: #27ae60;
                text-transform: uppercase;
            }

            .bank-info {
                width: 100%;
            }

            .bank-info-col {
                width: 50%;
                float: left;
                margin-bottom: 1px;
            }

            .qr-code-section {
                width: 25mm;
                text-align: right;
            }

            .qr-code-img {
                width: 25mm;
                height: 25mm;
                border: 1px solid #ddd;
                background-color: #fff;
                padding: 1px;
            }

            .qr-label {
                font-size: 6pt;
                font-weight: bold;
                margin-top: 2px;
                display: block;
                text-align: center;
                color: #2c3e50;
            }

            .bold { font-weight: bold; }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
            .highlight { color: #e67e22; }
            .no-border { border: none !important; }
            .compact-padding { padding: 1px !important; }

            @media print {
                body {
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                .no-print { display: none !important; }
            }
        </style>
    </head>
    <body>
        <div class="invoice-container">
            <div class="main-content">
                <div class="invoice-title">TAX INVOICE</div>
                <div class="invoice-header">
                    <div class="company-details">
                        <?php if (!empty($company["LOGO_PATH"])): ?>
                            <img src="<?= $company["LOGO_PATH"] ?>" alt="Logo" style="max-height: 40px; max-width: 120px; margin-right: 8px; float: left;">
                        <?php else: ?>
                            <img src="<?= system_settings::getSetting(system_settings::COMPANY_LOGO) ?>" alt="Logo" style="max-height: 40px; max-width: 120px; margin-right: 8px; float: left;">
                        <?php endif; ?>
                        <div class="bold" style="font-size: 11pt; color: #2c3e50;"><?= $company["COMPANY_NAME"] ?></div>
                        <div style="font-size: 7.5pt;"><?= $company["ADDRESS"] ?>, <?= $company["CITY"] ?></div>
                        <div style="font-size: 7.5pt;"><span class="bold">GSTIN:</span> <?= $company["GSTN"] ?> | <span class="bold">Ph:</span> <?= $company["PHONE_NO"] ?></div>
                    </div>
                    <div class="invoice-details">
                        <table style="border: none; margin-top: 0;">
                            <tr>
                                <td class="no-border compact-padding"><span class="bold">Inv No:</span></td>
                                <td class="no-border compact-padding highlight"><?= $master["VCH_NO"] ?></td>
                            </tr>
                            <tr>
                                <td class="no-border compact-padding"><span class="bold">Date:</span></td>
                                <td class="no-border compact-padding"><?= date("d-m-Y", $master["LONGDATE"]) ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="clearfix"></div>
                </div>

                <div class="buyer-details">
                    <div class="buyer-info">
                        <div class="section-title">BUYER:</div>
                        <div class="bold"><?= $master["LEDGER_NAME"] ?></div>
                        <div style="font-size: 7pt;"><?= $ledger["ADDRESS"] ?></div>
                        <?php if (!empty($ledger["PHONE_NO"])): ?>
                            <div style="font-size: 7pt;"><span class="bold">Ph:</span> <?= $ledger["PHONE_NO"] ?></div>
                        <?php endif; ?>
                        <?php if (!empty($ledger["EMAIL"])): ?>
                            <div style="font-size: 7pt;"><span class="bold">Email:</span> <?= $ledger["EMAIL"] ?></div>
                        <?php endif; ?>
                        <div style="font-size: 7pt;"><span class="bold">GSTN:</span> <?= $ledger["GSTN"] ?></div>
                    </div>
                    <div class="clearfix"></div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th style="width: 5%">#</th>
                            <th style="width: 35%">ITEMS</th>
                            <th style="width: 8%">HSN</th>
                            <th style="width: 10%">QTY</th>
                            <th style="width: 10%; text-align: right">MRP</th>
                            <th style="width: 10%; text-align: right">RATE</th>
                            <th style="width: 5%; text-align: right">Disc%</th>
                            <th style="width: 5%; text-align: right">GST</th>
                            <th style="width: 12%; text-align: right">AMOUNT</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rowCount = 0;
                        foreach ($items as $index => $item) {
                            $rowCount++;
                            $class = ($rowCount % 2 == 0) ? ' class="even"' : '';
                            ?>
                            <tr<?= $class ?>>
                                <td><?= $index + 1 ?></td>
                                <td><?= $item["ITEM_NAME"] ?></td>
                                <td><?= $item["HSN_CODE"] ?></td>
                                <td><?= SaleInvoiceQuantity::invoiceCell($item) ?></td>
                                <td class="text-right"><?= number_format($item["MRP"], 2) ?></td>
                                <td class="text-right"><?= number_format($item["PRICE"], 2) ?></td>
                                <td class="text-right"><?= number_format($item["TREAD_DISC_PERCENTAGE"], 0) ?>%</td>
                                <td class="text-right"><?= number_format($item["GST_PERCENTAGE"], 0) ?>%</td>
                                <td class="text-right"><?= number_format($item["TOTAL_AMOUNT"], 2) ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>

                <div class="totals">
                    <div class="gst-summary">
                        <table>
                            <thead>
                                <tr>
                                    <th>GST%</th>
                                    <th class="text-right">TAXABLE</th>
                                    <th class="text-right">TAX</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tex_summary as $ts) { ?>
                                    <tr>
                                        <td><?= number_format($ts["GST_PERCENTAGE"], 0) ?>%</td>
                                        <td class="text-right"><?= number_format($ts["TAXABLE"], 2) ?></td>
                                        <td class="text-right"><?= number_format($ts["TAX_AMOUNT"], 2) ?></td>
                                    </tr>  
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="grand-total">
                        <table>
                            <tr>
                                <td class="bold">Total</td>
                                <td class="text-right"><?= number_format($master["SUM_TREAD_DISCOUNT_EXCL_TAX"], 2) ?></td>
                            </tr>
                            <?php if ($master["CASH_DISC_AMOUNT"] > 0): ?>
                                <tr>
                                    <td>Discount (<?= number_format($master["CASH_DISC_PERCENTAGE"], 2) ?>%)</td>
                                    <td class="text-right"><?= number_format($master["CASH_DISC_AMOUNT"], 2) ?></td>
                                </tr>
                            <?php endif; ?>
                            <?php if ($tax_tye == "GST") { ?>
                                <tr>
                                    <td>CGST</td>
                                    <td class="text-right"><?= number_format($master["TAX_AMOUNT"] / 2, 2) ?></td>
                                </tr>
                                <tr>
                                    <td>SGST</td>
                                    <td class="text-right"><?= number_format($master["TAX_AMOUNT"] / 2, 2) ?></td>
                                </tr>
                            <?php } else { ?>
                                <tr>
                                    <td>IGST</td>
                                    <td class="text-right"><?= number_format($master["TAX_AMOUNT"], 2) ?></td>
                                </tr>
                            <?php } ?>
                            <?php if ($master["EXTRA_CHARGE"] > 0): ?>
                                <tr>
                                    <td>Freight</td>
                                    <td class="text-right"><?= number_format($master["EXTRA_CHARGE"], 2) ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr class="grand-total-row">
                                <td class="bold">Grand Total</td>
                                <td class="text-right bold"><?= Session::getCurrencySymble() ?><?= number_format($master["GRAND_TOTAL"], 2) ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="clearfix"></div>
                </div>

                <div class="amount-in-words">
                    <span class="bold">Amount in Words: </span><?= Session::convertNumberToWords($master["GRAND_TOTAL"]) ?>
                </div>
            </div> <!-- end main-content -->

            <div class="invoice-footer">
                <div class="signature">
                    <div class="signature-left">E. & O. E</div>
                    <div class="signature-box">
                        <div class="bold" style="font-size: 7.5pt;">for <?= $company["COMPANY_NAME"] ?></div>
                        <?php if (!empty($signatureImage)): ?>
                            <img src="<?= $signatureImage ?>" alt="Digital Signature" class="signature-img">
                        <?php else: ?>
                            <div style="height: 35px;"></div>
                        <?php endif; ?>
                        <div class="signature-line">Authorised Signatory</div>
                    </div>
                    <div class="clearfix"></div>
                </div>

                <div class="bank-details-wrapper">
                    <div class="bank-details">
                        <div class="bank-title">BANK DETAILS</div>
                        <div class="bank-info">
                            <div class="bank-info-col"><span class="bold">A/C:</span> <?= invoice_settings::getSetting(invoice_settings::ACCOUNT_NUMBER) ?></div>
                            <div class="bank-info-col"><span class="bold">BANK:</span> <?= invoice_settings::getSetting(invoice_settings::BANK_NAME) ?></div>
                            <div class="bank-info-col"><span class="bold">IFSC:</span> <?= invoice_settings::getSetting(invoice_settings::IFSC_CODE) ?></div>
                            <?php if (!empty(invoice_settings::getSetting(invoice_settings::UPI_ID))): ?>
                                <div class="bank-info-col"><span class="bold">UPI:</span> <?= invoice_settings::getSetting(invoice_settings::UPI_ID) ?></div>
                            <?php endif; ?>
                            <div class="clearfix"></div>
                        </div>
                    </div>
                    <?php
                    $upiId = invoice_settings::getSetting(invoice_settings::UPI_ID);
                    if (!empty($upiId)):
                        $payee = invoice_settings::getSetting(invoice_settings::ACCOUNT_HOLDER_NAME);
                        $note = "Inv No " . $master["VCH_NO"];
                        $upiUrl = "upi://pay?pa={$upiId}&pn=" . urlencode($payee) . "&cu=INR&tn=" . urlencode($note);
                        $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($upiUrl);
                        ?>
                        <div class="qr-code-section">
                            <img src="<?= $qrUrl ?>" alt="Payment QR" class="qr-code-img">
                            <span class="qr-label">Scan to Pay</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="terms">
                    <div class="terms-title">TERMS:</div>
                    <div style="max-height: 40px; overflow: hidden; font-size: 6.5pt;">
                        <?= invoice_settings::getSetting(invoice_settings::SALE_TNC) ?>
                    </div>
                </div>
            </div> <!-- end invoice-footer -->
        </div>
    </body>
</html>
