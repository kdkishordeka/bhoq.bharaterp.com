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
    $stampRow = $db_sig->select(["IMAGE"], "COMPANY_STAMP")->where(["NAME" => $stampName, "IS_ACTIVE" => 1])->fetchRow();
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
        <title>Tax Invoice</title>
        <style>
            /* mPDF compatible styles */
            body {
                font-family: dejavusans, sans-serif; /* mPDF built-in font */
                font-size: 11pt;
                line-height: 1.3;
                color: #333;
                background-color: #fff;
            }

            .invoice-container {
                border: 1px solid #ddd;
                padding: 10px;
                background-color: #fff;
            }

            .invoice-header {
                width: 100%;
                border-bottom: 2px solid #2c3e50;
                padding-bottom: 10px;
                margin-bottom: 10px;
            }

            .company-details {
                width: 60%;
                float: left;
            }

            .invoice-details {
                width: 40%;
                float: right;
                text-align: right;
            }

            .clearfix {
                clear: both;
            }

            .invoice-title {
                font-size: 18pt;
                font-weight: bold;
                text-align: center;
                margin: 5px 0 10px;
                color: #2c3e50;
                text-transform: uppercase;
                letter-spacing: 1px;
                border-bottom: 2px solid #e67e22;
                padding-bottom: 3px;
                display: inline-block;
                width: 50%;
                margin-left: 25%;
            }

            .buyer-details {
                width: 100%;
                margin-bottom: 10px;
                padding: 8px;
                background-color: #f8f9fa;
                border-radius: 4px;
            }

            .buyer-info {
                width: 48%;
                float: left;
            }

            .shipping-info {
                width: 48%;
                float: right;
            }

            .section-title {
                font-weight: bold;
                margin-bottom: 3px;
                color: #2c3e50;
                font-size: 11pt;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin: 10px 0;
            }

            th, td {
                border: 1px solid #ddd;
                padding: 5px;
                text-align: left;
                font-size: 10pt;
            }

            th {
                background-color: #2c3e50;
                color: #fff;
                font-weight: normal;
            }

            tr.even {
                background-color: #f2f2f2;
            }

            .totals {
                width: 100%;
                margin-top: 10px;
            }

            .gst-summary {
                width: 60%;
                float: left;
            }

            .grand-total {
                width: 38%;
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

            .grand-total-row td {
                border-top: 2px solid #2c3e50;
            }

            .amount-in-words {
                margin: 10px 0;
                padding: 5px;
                background-color: #f8f9fa;
                border-left: 3px solid #e67e22;
                font-style: italic;
            }

            .signature {
                width: 100%;
                margin-top: 20px;
                padding-top: 10px;
                border-top: 1px dashed #ddd;
            }

            .signature-left {
                width: 40%;
                float: left;
            }

            .signature-box {
                width: 50%;
                float: right;
                text-align: right;
            }

            .signature-line {
                margin-top: 40px;
                border-top: 1px solid #333;
                padding-top: 3px;
                width: 150px;
                display: inline-block;
            }

            .terms {
                margin-top: 15px;
                padding: 8px;
                background-color: #f8f9fa;
                border-radius: 4px;
                font-size: 9pt;
            }

            .terms-title {
                font-weight: bold;
                margin-bottom: 5px;
                color: #2c3e50;
                border-bottom: 1px solid #ddd;
                padding-bottom: 2px;
            }

            .terms-list {
                padding-left: 15px;
                margin: 0;
            }

            .terms-list li {
                margin-bottom: 2px;
            }

            .bank-details {
                margin-top: 15px;
                padding: 8px;
                background-color: #e9f7ef;
                border-radius: 4px;
                border-left: 3px solid #27ae60;
            }

            .bank-title {
                font-weight: bold;
                margin-bottom: 5px;
                color: #27ae60;
            }

            .bank-info {
                width: 100%;
            }

            .bank-info-col {
                width: 50%;
                float: left;
                margin-bottom: 2px;
            }

            .bold {
                font-weight: bold;
            }

            .text-right {
                text-align: right;
            }

            .text-center {
                text-align: center;
            }

            .highlight {
                color: #e67e22;
            }

            .no-border {
                border: none !important;
            }

            .compact-padding {
                padding: 2px !important;
            }

            @media print {
                body {
                    margin: 0;
                    padding: 0;
                    font-size: 10pt;
                    background: white !important;
                    color: black !important;
                    -webkit-print-color-adjust: exact; /* Chrome/Safari */
                    print-color-adjust: exact; /* Standard */
                }

                .invoice-container {
                    border: none !important;
                    padding: 0 !important;
                    margin: 0 !important;
                    width: 100% !important;
                }

                /* Force backgrounds to print */
                th {
                    background-color: #2c3e50 !important;
                    color: white !important;
                }

                tr.even {
                    background-color: #f2f2f2 !important;
                }

                .grand-total-row td {
                    background-color: #e67e22 !important;
                    color: white !important;
                }

                /* Avoid page breaks inside tables */
                table {
                    page-break-inside: avoid;
                }

                /* Ensure full width */
                .invoice-header, .buyer-details, table, .totals {
                    width: 100% !important;
                }

                /* Hide unnecessary elements when printing */
                .no-print {
                    display: none !important;
                }
            }
        </style>
    </head>
    <body>
        <div class="invoice-container">
            <div class="invoice-title">TAX INVOICE</div>
            <div class="invoice-header">
                <div class="company-details">
                    <?php if (!empty($company["LOGO_PATH"])): ?>
                        <img src="<?= $company["LOGO_PATH"] ?>" alt="Company Logo" style="max-height: 60px; max-width: 200px; margin-right: 10px; float: left;">
                    <?php else: ?>
                        <img src="<?= system_settings::getSetting(system_settings::COMPANY_LOGO) ?>" alt="Company Logo" style="max-height: 110px; max-width: 200px; margin-right: 10px; float: left;">
                    <?php endif; ?>
                    <div class="bold" style="font-size: 16pt; color: #2c3e50;"><?= $company["COMPANY_NAME"] ?></div>
                    <div><?= $company["ADDRESS"] ?></div>
                    <div><?= $company["CITY"] ?>, <?= $company["STATE"] ?>, <?= $company["ZIP"] ?></div>
                    <div style="margin-top: 5px;"><span class="bold">Phone:</span> <?= $company["PHONE_NO"] ?></div>
                    <div><span class="bold">GSTIN:</span> <?= $company["GSTN"] ?></div>
                    <div><span class="bold">Place of Supply:</span> <?= $company["STATE"] ?></div>
                </div>
                <div class="invoice-details">
                    <table style="border: none; margin-top: 0;">
                        <tr>
                            <td class="no-border compact-padding"><span class="bold">Invoice No:</span></td>
                            <td class="no-border compact-padding highlight"><?= $master["VCH_NO"] ?></td>
                        </tr>
                        <tr>
                            <td class="no-border compact-padding"><span class="bold">Date:</span></td>
                            <td class="no-border compact-padding"><?= date("d-m-Y", $master["LONGDATE"]) ?></td>
                        </tr>
                        <tr>
                            <td class="no-border compact-padding"><span class="bold">Buyer's Order No:</span></td>
                            <td class="no-border compact-padding"><?= $master["ORDER_NO"] ?></td>
                        </tr>
                        <tr>
                            <td class="no-border compact-padding"><span class="bold">Buyer's Order Date:</span></td>
                            <td class="no-border compact-padding"><?= $master["ORDER_DATE"] ?></td>
                        </tr>
                        <tr>
                            <td class="no-border compact-padding"><span class="bold">PO Ref:</span></td>
                            <td class="no-border compact-padding"><?= $master["ORDER_REFF"] ?></td>
                        </tr>               
                        <tr>
                            <td class="no-border compact-padding"><span class="bold">Reverse Charges:</span></td>
                            <td class="no-border compact-padding">N</td>
                        </tr>
                    </table>
                </div>
                <div class="clearfix"></div>
            </div>
            <div class="buyer-details">
                <div class="buyer-info">
                    <div class="section-title">BUYER:</div>
                    <div class="bold" style="font-size: 14pt;"><?= $master["LEDGER_NAME"] ?></div>
                    <div><?= $ledger["ADDRESS"] ?>, <?= $ledger["STATE"] ?>, <?= $ledger["ZIP"] ?></div>
                    <div style="margin-top: 5px;"><span class="bold">GSTN:</span> <?= $ledger["GSTN"] ?></div>
                    <div><span class="bold">Mobile:</span> <?= $ledger["PHONE_NO"] ?></div>
                    <div><span class="bold">Place of Supply:</span> <?= $ledger["STATE"] ?></div>
                </div>
                <div class="shipping-info">
                    <div class="section-title">SHIPPING DETAILS:</div>
                    <div style="margin-top: 5px; font-size: 12px">
                        <div><span class="bold">Buyer Name :</span> <?= $master["BUYER_NAME"] ?></div>
                        <div><span class="bold">Mobile No :</span> <?= $master["BUYER_PHONE_NO"] ?></div>
                        <div><span class="bold">Delivery Address :</span><?= $master["DELIVERY_ADDRESS"] ?></div>
                        <div><span class="bold">Delivery Mode :</span> <?= $master["DELIVERY_MODE"] ?></div>
                        <div><span class="bold">Delivery Note :</span> <?= $master["DELIVERY_NOTE"] ?></div>
                    </div>
                </div>
                <div class="clearfix"></div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 5%; font-size: 10px; font-weight: bold">Sl.</th>
                        <th style="width: 45%; font-size: 10px; font-weight: bold">DESCRIPTION OF GOODS</th>
                        <th style="width: 10%; font-size: 10px; font-weight: bold">HSN/SAC</th>
                        <th style="width: 10%; font-size: 10px; font-weight: bold">QUANTITY</th>
                        <th style="width: 10%; font-size: 10px; font-weight: bold; text-align: right">RATE</th>
                        <th style="width: 5%; font-size: 10px; font-weight: bold; text-align: right">DISC.%</th>
                        <th style="width: 5%; font-size: 10px; font-weight: bold; text-align: right">GST</th>
                        <th style="width: 10%; font-size: 10px; font-weight: bold; text-align: right">AMOUNT</th>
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
                            <td style="font-size: 10px;"><?= $index + 1 ?>.</td>
                            <td style="font-size: 10px;"><?= $item["ITEM_NAME"] ?></td>
                            <td style="font-size: 10px;"><?= $item["HSN_CODE"] ?></td>
                            <td style="font-size: 10px;"><?= SaleInvoiceQuantity::invoiceCell($item) ?></td>
                            <td style="font-size: 10px; text-align: right"><?= Session::getCurrencySymble() ?><?= number_format($item["PRICE"], 2) ?></td>
                            <td style="font-size: 10px; text-align: right"><?= number_format($item["TREAD_DISC_PERCENTAGE"], 2) ?>%</td>
                            <td style="font-size: 10px; text-align: right"><?= number_format($item["GST_PERCENTAGE"], 2) ?>%</td>
                            <td style="font-size: 10px; text-align: right"><?= Session::getCurrencySymble() ?><?= number_format($item["TOTAL_AMOUNT"], 2) ?></td>
                        </tr>
                    <?php } ?>
                    <tr style="background-color: #f8f9fa;">
                        <td colspan="7" class="text-right bold">Total</td>
                        <td class="text-right bold"><?= Session::getCurrencySymble() ?><?= number_format($master["TOTAL_AMOUNT"], 2) ?></td>
                    </tr>
                </tbody>
            </table>
            <div class="totals">
                <div class="gst-summary">
                    <table>
                        <thead>
                            <tr>
                                <th style="text-align: right; font-size: 10px">GST %</th>
                                <th style="text-align: right; font-size: 10px">TAXABLE VALUE</th>

                                <?php if ($tax_tye == "GST") { ?>
                                    <th style="text-align: right; font-size: 10px">CGST %</th>
                                    <th style="text-align: right; font-size: 10px">CGST</th>
                                    <th style="text-align: right; font-size: 10px">SGST %</th>
                                    <th style="text-align: right; font-size: 10px">SGST</th>
                                <?php } ?>

                                <?php if ($tax_tye == "IGST") { ?>
                                    <th style="text-align: right; font-size: 10px">IGST %</th>
                                <?php } ?>

                                <th style="text-align: right; font-size: 10px">TOTAL TAX</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tex_summary as $ts) { ?>
                                <tr>
                                    <td  style="text-align: right; font-size: 10px"><?= number_format($ts["GST_PERCENTAGE"], 2) ?>%</td>
                                    <td  style="text-align: right; font-size: 10px"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAXABLE"], 2) ?></td>

                                    <?php if ($tax_tye == "GST") { ?>

                                        <td  style="text-align: right; font-size: 10px"><?= number_format($ts["GST_PERCENTAGE"] / 2, 2) ?>%</td>
                                        <td  style="text-align: right; font-size: 10px"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"] / 2, 2) ?></td>
                                        <td  style="text-align: right; font-size: 10px"><?= number_format($ts["GST_PERCENTAGE"] / 2, 2) ?>%</td>
                                        <td  style="text-align: right; font-size: 10px"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"] / 2, 2) ?></td>

                                    <?php } ?>
                                    <?php if ($tax_tye == "IGST") { ?>

                                        <td  style="text-align: right; font-size: 10px"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"], 2) ?></td>

                                    <?php } ?>



                                    <td  style="text-align: right; font-size: 10px"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"], 2) ?></td>
                                </tr>  
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <div class="grand-total">
                    <table>
                        <tr>
                            <td style="font-size: 11px; font-weight: bolder">Total Amount</td>
                            <td style="font-size: 11px; font-weight: bolder" class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["SUM_TREAD_DISCOUNT_EXCL_TAX"], 2) ?></td>
                        </tr>
                        <tr>
                            <td style="font-size: 11px; font-weight: bolder">Discount (<?= number_format($master["CASH_DISC_PERCENTAGE"], 2) ?>%)</td>
                            <td style="font-size: 11px; font-weight: bolder" class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["CASH_DISC_AMOUNT"], 2) ?></td>
                        </tr>

                        <?php if ($tax_tye == "GST") { ?>

                            <tr>
                                <td style="font-size: 11px; font-weight: bolder">CGST</td>
                                <td style="font-size: 11px; font-weight: bolder" class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["TAX_AMOUNT"] / 2, 2) ?></td>
                            </tr>
                            <tr>
                                <td style="font-size: 11px; font-weight: bolder">SGST</td>
                                <td style="font-size: 11px; font-weight: bolder" class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["TAX_AMOUNT"] / 2, 2) ?></td>
                            </tr>
                        <?php } ?>

                        <?php if ($tax_tye == "IGST") { ?>

                            <tr>
                                <td style="font-size: 11px; font-weight: bolder">IGST</td>
                                <td style="font-size: 11px; font-weight: bolder" class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["TAX_AMOUNT"], 2) ?></td>
                            </tr>

                        <?php } ?>


                        <tr>
                            <td style="font-size: 11px; font-weight: bolder">Freight</td>
                            <td style="font-size: 11px; font-weight: bolder" class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["EXTRA_CHARGE"], 2) ?></td>
                        </tr>
                        <tr>
                            <td style="font-size: 11px; font-weight: bolder">Adjustment</td>
                            <td style="font-size: 11px; font-weight: bolder" class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["ADJUSTMENT"], 2) ?></td>
                        </tr>
                        <tr>
                            <td style="font-size: 11px; font-weight: bolder">Round Off</td>
                            <td style="font-size: 11px; font-weight: bolder" class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["ROUND_OFF"], 2) ?></td>
                        </tr>
                        <tr class="grand-total-row">
                            <td style="font-size: 11px; font-weight: bold" class="bold">Grand Total</td>
                            <td style="font-size: 11px; font-weight: bold" class="text-right bold"><?= Session::getCurrencySymble() ?><?= number_format($master["GRAND_TOTAL"], 2) ?></td>
                        </tr>
                    </table>
                </div>
                <div class="clearfix"></div>
            </div>
            <div class="amount-in-words">
                <span class="bold"><?= Session::convertNumberToWords($master["GRAND_TOTAL"]) ?></span>
            </div>
            <div class="signature">
                <div class="signature-left">
                    <div style="color: #777;">E. & O. E</div>
                </div>
                <div class="signature-box">
                    <div class="bold">for <?= $company["COMPANY_NAME"] ?></div>
                    <?php if (!empty($signatureImage)): ?>
                        <img src="<?= $signatureImage ?>" alt="Digital Signature" style="max-height: 40px; max-width: 120px; display: block; margin: 2px 0 2px auto;">
                        <div class="signature-line" style="margin-top: 5px;">Authorised Signatory</div>
                    <?php else: ?>
                        <div class="signature-line">Authorised Signatory</div>
                    <?php endif; ?>
                </div>
                <div class="clearfix"></div>
            </div>
            <div class="terms">
                <div class="terms-title">TERMS & CONDITIONS</div>
                <?= invoice_settings::getSetting(invoice_settings::SALE_TNC) ?>
            </div>
            <div class="bank-details">
                <div class="bank-title">BANK DETAILS</div>
                <div class="bank-info">
                    <div class="bank-info-col"><span class="bold">A/C NO:</span> <?= invoice_settings::getSetting(invoice_settings::ACCOUNT_NUMBER) ?></div>
                    <div class="bank-info-col"><span class="bold">BANK NAME:</span> <?= invoice_settings::getSetting(invoice_settings::BANK_NAME) ?></div>
                    <div class="bank-info-col"><span class="bold">A/C HOLDER:</span> <?= invoice_settings::getSetting(invoice_settings::ACCOUNT_HOLDER_NAME) ?></div>
                    <div class="bank-info-col"><span class="bold">BRANCH:</span> <?= invoice_settings::getSetting(invoice_settings::BRANCH_NAME) ?></div>
                    <div class="bank-info-col"><span class="bold">IFSC:</span> <?= invoice_settings::getSetting(invoice_settings::IFSC_CODE) ?></div>
                    <div class="clearfix"></div>
                </div>
            </div>
        </div>
    </body>
</html>
