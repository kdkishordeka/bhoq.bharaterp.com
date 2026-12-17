<?php
$master = $data["master"];
$items = $data["items"];
$company = $data["company"];
$tex_summary = $data["tex_summary"];
$ledger = $data["ledger"];
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Tax Invoice (A4)</title>
        <style>
            @page { size: A4; margin: 12mm; }
            @media print {
                body { -webkit-print-color-adjust: exact; print-color-adjust: exact; background: white !important; color: black !important; }
                table { page-break-inside: avoid; }
            }
        </style>
    </head>
    <body style="font-family: dejavusans, sans-serif; font-size:10pt; line-height:1.25; color:#000; background-color:#fff; margin:0; padding:0;">

        <!-- Main wrapper width = 210mm - 24mm (12mm left + 12mm right) = 186mm -->
        <div style="width:186mm; margin:0 auto; border:1px solid #ddd; padding:8px; background-color:#fff; box-sizing:border-box;">

            <!-- Invoice Title -->
            <div style="text-align:center; margin:4px 0 8px;">
                <div style="font-size:14pt; font-weight:700; color:#000; text-transform:uppercase; letter-spacing:1px; padding-bottom:3px; display:inline-block; width:50%;">
                    PURCHASE INVOICE
                </div>
            </div>

            <!-- Header -->
            <div style="width:100%; padding-bottom:8px; margin-bottom:8px; box-sizing:border-box; overflow:hidden;">

                <!-- Company details (left) -->
                <div style="width:60%; float:left; box-sizing:border-box;">
                    <img src="<?= system_settings::getSetting(system_settings::COMPANY_LOGO) ?>" alt="Company Logo"
                         style="max-height:90px; max-width:100px; float:left; display:block;">
                    <div style="font-weight:700; font-size:13pt; color:#000; margin-left:100px;"><?= htmlspecialchars($company["COMPANY_NAME"]) ?></div>
                    <div style="margin-left:100px; font-size:9.5pt;"><?= nl2br(htmlspecialchars($company["ADDRESS"])) ?></div>
                    <div style="margin-left:100px; font-size:9.5pt;"><?= htmlspecialchars($company["CITY"]) ?>, <?= htmlspecialchars($company["STATE"]) ?> <?= htmlspecialchars($company["ZIP"]) ?></div>
                    <div style="margin-left:100px; margin-top:4px; font-size:9.5pt;"><span style="font-weight:700;">Phone:</span> <?= htmlspecialchars($company["PHONE_NO"]) ?></div>
                    <div style="margin-left:100px; font-size:9.5pt;"><span style="font-weight:700;">GSTIN:</span> <?= htmlspecialchars($company["GSTN"]) ?></div>
                    <div style="margin-left:100px; font-size:9.5pt;"><span style="font-weight:700;">Place of Supply:</span> <?= htmlspecialchars($company["STATE"]) ?></div>
                </div>

                <!-- Invoice details (right) -->
                <div style="width:38%; float:right; text-align:right; box-sizing:border-box; font-size:9.5pt;">
                    <table style="border:none; margin:0; width:100%; font-size:9.5pt;">
                        <tr>
                            <td style="border:none; padding:2px 4px; text-align:left; width:50%;"><span style="font-weight:700;">Invoice No:</span></td>
                            <td style="border:none; padding:2px 4px; text-align:right; font-weight:700;"><?= htmlspecialchars($master["VCH_NO"]) ?></td>
                        </tr>
                        <tr>
                            <td style="border:none; padding:2px 4px; text-align:left;"><span style="font-weight:700;">Date:</span></td>
                            <td style="border:none; padding:2px 4px; text-align:right;"><?= date("d-m-Y", $master["LONGDATE"]) ?></td>
                        </tr>
                        <tr>
                            <td style="border:none; padding:2px 4px; text-align:left;"><span style="font-weight:700;">Buyer's Order No:</span></td>
                            <td style="border:none; padding:2px 4px; text-align:right;"><?= htmlspecialchars($master["ORDER_NO"]) ?></td>
                        </tr>
                        <tr>
                            <td style="border:none; padding:2px 4px; text-align:left;"><span style="font-weight:700;">Buyer's Order Date:</span></td>
                            <td style="border:none; padding:2px 4px; text-align:right;"><?= htmlspecialchars($master["ORDER_DATE"]) ?></td>
                        </tr>
                        <tr>
                            <td style="border:none; padding:2px 4px; text-align:left;"><span style="font-weight:700;">E-Way Bill No:</span></td>
                            <td style="border:none; padding:2px 4px; text-align:right;"><?= htmlspecialchars($master["ORDER_REFF"]) ?></td>
                        </tr>
                        <tr>
                            <td style="border:none; padding:2px 4px; text-align:left;"><span style="font-weight:700;">Reverse Charges:</span></td>
                            <td style="border:none; padding:2px 4px; text-align:right;">N</td>
                        </tr>
                    </table>
                </div>

                <div style="clear:both;"></div>
            </div>

            <!-- Buyer Details -->
            <div style="width:100%; margin-bottom:8px; padding:6px; box-sizing:border-box; overflow:hidden;">
                <div style="width:48%; float:left; box-sizing:border-box;">
                    <div style="font-weight:700; margin-bottom:3px; font-size:10pt;">Party:</div>
                    <div style="font-weight:700; font-size:12pt;"><?= htmlspecialchars($ledger["LEDGER_NAME"]) ?></div>
                    <div style="font-size:9.5pt;"><?= nl2br(htmlspecialchars($ledger["ADDRESS"])) ?></div>
                    <div style="margin-top:4px; font-size:9.5pt;"><span style="font-weight:700;">GSTN:</span> <?= htmlspecialchars($ledger["GSTN"]) ?></div>
                    <div style="font-size:9.5pt;"><span style="font-weight:700;">Place of Supply:</span> <?= htmlspecialchars($ledger["STATE"]) ?></div>
                </div>
                <div style="width:48%; float:right; box-sizing:border-box;">
                    <div style="font-weight:700; margin-bottom:3px; font-size:10pt;">TRANSPORT:</div>
                    <div style="margin-top:4px; color:#333; font-size:9.5pt;">
                        <div style="font-weight:700; font-size:11pt;">Delivery Mode : <?= htmlspecialchars($master["DELIVERY_MODE"]) ?></div>
                        <div style="font-size:9.5pt;"> <?= htmlspecialchars($master["DELIVERY_ADDRESS"] != NULL ? $master["DELIVERY_ADDRESS"] : $master["BUYER_ADDRESS"]) ?></div>
                        <div style="font-size:9.5pt;"> <?= htmlspecialchars($master["DELIVERY_NOTE"]) ?></div>
                    </div>
                </div>
                <div style="clear:both;"></div>
            </div>

            <!-- Items Table + Watermark -->
            <div style="position:relative; width:100%; box-sizing:border-box; margin-bottom:8px;">

                <!-- Watermark image (centered) -->
                <div style="position:absolute; top:50%; left:50%; transform:translate(-50%, -50%); opacity:0.20; z-index:0; pointer-events:none; width:100%; text-align:center;">
                    <img src="<?= system_settings::getSetting(system_settings::COMPANY_WATERMARK) ?>" alt="Watermark" style="max-width:340px; max-height:340px; display:inline-block;">
                </div>

                <!-- Table -->
                <table style="width:100%; border-collapse:collapse; margin:8px 0; font-size:9.5pt; position:relative; z-index:1;">
                    <thead>
                        <tr>
                            <th style="border:1px solid #ddd; padding:6px; width:5%; font-weight:700; text-align:left;">Sl.</th>
                            <th style="border:1px solid #ddd; padding:6px; width:40%; font-weight:700; text-align:left;">DESCRIPTION OF GOODS</th>
                            <th style="border:1px solid #ddd; padding:6px; width:15%; font-weight:700; text-align:left;">HSN/SAC</th>
                            <th style="border:1px solid #ddd; padding:6px; width:10%; font-weight:700; text-align:left;">QUANTITY</th>
                            <th style="border:1px solid #ddd; padding:6px; width:10%; font-weight:700; text-align:left;">RATE</th>
                            <th style="border:1px solid #ddd; padding:6px; width:5%; font-weight:700; text-align:left;">DISC.%</th>
                            <th style="border:1px solid #ddd; padding:6px; width:5%; font-weight:700; text-align:left;">GST</th>
                            <th style="border:1px solid #ddd; padding:6px; width:10%; font-weight:700; text-align:right;">AMOUNT</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rowCount = 0;
                        foreach ($items as $index => $item) {
                            $rowCount++;
                            // no background rows now
                            ?>
                            <tr>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9pt;"><?= $index + 1 ?>.</td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9pt;"><?= htmlspecialchars($item["ITEM_NAME"]) ?></td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9pt;"><?= htmlspecialchars($item["HSN_CODE"]) ?></td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9pt;"><?= htmlspecialchars($item["QNTY_BILLED"]) ?> <?= htmlspecialchars($item["ALT_UNIT"]) ?></td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9pt;"><?= Session::getCurrencySymble() ?><?= number_format($item["PRICE"], 2) ?></td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9pt;"><?= number_format($item["TREAD_DISC_PERCENTAGE"], 2) ?>%</td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9pt;"><?= number_format($item["GST_PERCENTAGE"], 2) ?>%</td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9pt; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($item["TOTAL_AMOUNT"], 2) ?></td>
                            </tr>
                        <?php } ?>
                        <tr>
                            <td colspan="7" style="border:1px solid #ddd; padding:6px; text-align:right; font-weight:700; font-size:9.5pt;">Total</td>
                            <td style="border:1px solid #ddd; padding:6px; text-align:right; font-weight:700; font-size:9.5pt;"><?= Session::getCurrencySymble() ?><?= number_format($master["TOTAL_AMOUNT"], 2) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Totals area -->
            <div style="width:100%; box-sizing:border-box; overflow:hidden; margin-top:6px;">
                <div style="width:60%; float:left; box-sizing:border-box;">
                    <table style="width:100%; border-collapse:collapse; font-size:9.5pt;">
                        <thead>
                            <tr>
                                <th style="border:1px solid #ddd; padding:6px; font-weight:700;">GST %</th>
                                <th style="border:1px solid #ddd; padding:6px; font-weight:700;">TAXABLE VALUE</th>
                                <th style="border:1px solid #ddd; padding:6px; font-weight:700;">CGST %</th>
                                <th style="border:1px solid #ddd; padding:6px; font-weight:700;">CGST</th>
                                <th style="border:1px solid #ddd; padding:6px; font-weight:700;">SGST %</th>
                                <th style="border:1px solid #ddd; padding:6px; font-weight:700;">SGST</th>
                                <th style="border:1px solid #ddd; padding:6px; font-weight:700;">TOTAL TAX</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tex_summary as $ts) { ?>
                                <tr>
                                    <td style="border:1px solid #ddd; padding:6px; text-align:center; font-size:9.5pt;"><?= number_format($ts["GST_PERCENTAGE"], 2) ?>%</td>
                                    <td style="border:1px solid #ddd; padding:6px; text-align:right; font-size:9.5pt;"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAXABLE"], 2) ?></td>
                                    <td style="border:1px solid #ddd; padding:6px; text-align:center; font-size:9.5pt;"><?= number_format($ts["GST_PERCENTAGE"] / 2, 2) ?>%</td>
                                    <td style="border:1px solid #ddd; padding:6px; text-align:right; font-size:9.5pt;"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"] / 2, 2) ?></td>
                                    <td style="border:1px solid #ddd; padding:6px; text-align:center; font-size:9.5pt;"><?= number_format($ts["GST_PERCENTAGE"] / 2, 2) ?>%</td>
                                    <td style="border:1px solid #ddd; padding:6px; text-align:right; font-size:9.5pt;"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"] / 2, 2) ?></td>
                                    <td style="border:1px solid #ddd; padding:6px; text-align:right; font-weight:700; font-size:9.5pt;"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"], 2) ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div style="width:38%; float:right; box-sizing:border-box;">
                    <table style="width:100%; border-collapse:collapse; font-size:9.5pt;">
                        <tr>
                            <td style="border:1px solid #ddd; padding:8px;">Discount (<?= number_format($master["CASH_DISC_PERCENTAGE"], 2) ?>%)</td>
                            <td style="border:1px solid #ddd; padding:8px; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($master["CASH_DISC_AMOUNT"], 2) ?></td>
                        </tr>
                        <tr>
                            <td style="border:1px solid #ddd; padding:8px;">CGST</td>
                            <td style="border:1px solid #ddd; padding:8px; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($master["TAX_AMOUNT"] / 2, 2) ?></td>
                        </tr>
                        <tr>
                            <td style="border:1px solid #ddd; padding:8px;">SGST</td>
                            <td style="border:1px solid #ddd; padding:8px; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($master["TAX_AMOUNT"] / 2, 2) ?></td>
                        </tr>
                        <tr>
                            <td style="border:1px solid #ddd; padding:8px;">Freight</td>
                            <td style="border:1px solid #ddd; padding:8px; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($master["EXTRA_CHARGE"], 2) ?></td>
                        </tr>
                        <tr>
                            <td style="border:1px solid #ddd; padding:8px;">Adjustment</td>
                            <td style="border:1px solid #ddd; padding:8px; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($master["ADJUSTMENT"], 2) ?></td>
                        </tr>
                        <tr>
                            <td style="border:1px solid #ddd; padding:8px;">Round Off</td>
                            <td style="border:1px solid #ddd; padding:8px; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($master["ROUND_OFF"], 2) ?></td>
                        </tr>
                        <tr>
                            <td style="border:1px solid #ddd; padding:10px; font-weight:700;">Grand Total</td>
                            <td style="border:1px solid #ddd; padding:10px; text-align:right; font-weight:700;"><?= Session::getCurrencySymble() ?><?= number_format($master["GRAND_TOTAL"], 2) ?></td>
                        </tr>
                    </table>
                </div>

                <div style="clear:both;"></div>
            </div>

            <!-- Amount in words -->
            <div style="margin:8px 0; padding:5px; border-left:3px solid #000; font-style:italic; font-size:9.5pt;">
                <span style="font-weight:700;"><?= Session::convertNumberToWords($master["GRAND_TOTAL"]) ?></span>
            </div>

            <!-- Signature -->
            <div style="width:100%; margin-top:16px; padding-top:8px; border-top:1px dashed #ddd; box-sizing:border-box; overflow:hidden;">
                <div style="width:40%; float:left; color:#333; font-size:9.5pt;">E. & O. E</div>
                <div style="width:50%; float:right; text-align:right; font-size:9.5pt;">
                    <div style="font-weight:700;">for <?= htmlspecialchars($company["COMPANY_NAME"]) ?></div>
                    <div style="margin-top:30px; display:inline-block; border-top:1px solid #333; padding-top:3px; width:140px;">Authorised Signatory</div>
                </div>
                <div style="clear:both;"></div>
            </div>

            <!-- Terms -->
            <div style="margin-top:12px; padding:6px; font-size:9.5pt;">
                <div style="font-weight:700; margin-bottom:5px; border-bottom:1px solid #ddd; padding-bottom:2px;">TERMS & CONDITIONS</div>
                <?= invoice_settings::getSetting(invoice_settings::SALE_TNC) ?>
            </div>

            <!-- Bank details -->
            <div style="margin-top:12px; padding:6px; font-size:9.5pt;">
                <div style="font-weight:700; margin-bottom:5px;">BANK DETAILS</div>
                <div style="width:100%; box-sizing:border-box; font-size:9.5pt;">
                    <div style="width:50%; float:left; margin-bottom:2px;"><span style="font-weight:700;">A/C NO:</span> <?= invoice_settings::getSetting(invoice_settings::ACCOUNT_NUMBER) ?></div>
                    <div style="width:50%; float:left; margin-bottom:2px;"><span style="font-weight:700;">BANK NAME:</span> <?= invoice_settings::getSetting(invoice_settings::BANK_NAME) ?></div>
                    <div style="width:50%; float:left; margin-bottom:2px;"><span style="font-weight:700;">A/C HOLDER:</span> <?= invoice_settings::getSetting(invoice_settings::ACCOUNT_HOLDER_NAME) ?></div>
                    <div style="width:50%; float:left; margin-bottom:2px;"><span style="font-weight:700;">BRANCH:</span> <?= invoice_settings::getSetting(invoice_settings::BRANCH_NAME) ?></div>
                    <div style="width:50%; float:left; margin-bottom:2px;"><span style="font-weight:700;">IFSC:</span> <?= invoice_settings::getSetting(invoice_settings::IFSC_CODE) ?></div>
                    <div style="clear:both;"></div>
                </div>
            </div>

        </div>
    </body>
</html>
