<?php
$master = $data["master"];
$items = $data["items"];
$company = $data["company"];
$tex_summary = $data["tex_summary"];
$ledger = $data["ledger"];
$tax_tye = $master["TAX_NAME"];
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>Tax Invoice (A4)</title>
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <style>
            /* minimal styles only: page size for mPDF / browser printing */
            @page { size: A4; margin: 12mm; }
            @media print {
                body { -webkit-print-color-adjust: exact; print-color-adjust: exact; background: white !important; color: black !important; }
                table { page-break-inside: avoid; }
            }
        </style>
    </head>
    <body style="margin:0; padding:0; background:#fff; font-family: dejavusans, sans-serif; color:#000;">

        <!-- wrapper width = 210mm - 24mm margins = 186mm -->
        <div style="width:186mm; margin:0 auto; box-sizing:border-box; padding:8px; border:1px solid #ddd; background:#fff;">

            <!-- Title -->
            <div style="text-align:center; margin:6px 0;">
                <div style="display:inline-block; font-size:14pt; font-weight:700; text-transform:uppercase; letter-spacing:1px; padding-bottom:4px;">
                    TAX INVOICE
                </div>
            </div>

            <!-- Header: left company, right invoice details -->
            <div style="width:100%; overflow:hidden; box-sizing:border-box; margin-bottom:6px;">

                <!-- Company (left) -->
                <div style="float:left; width:60%; box-sizing:border-box;">
                    <img src="<?= system_settings::getSetting(system_settings::COMPANY_LOGO) ?>" alt="Company Logo" style="max-width:100px; max-height:90px; float:left; display:block;">
                    <div style="margin-left:100px; font-weight:700; font-size:12.5pt;"><?= htmlspecialchars($company["COMPANY_NAME"]) ?></div>
                    <div style="margin-left:100px; font-size:9.5pt; white-space:pre-wrap;"><?= nl2br(htmlspecialchars($company["ADDRESS"])) ?></div>
                    <div style="margin-left:100px; font-size:9.5pt;"><?= htmlspecialchars($company["CITY"]) ?>, <?= htmlspecialchars($company["STATE"]) ?> <?= htmlspecialchars($company["ZIP"]) ?></div>
                    <div style="margin-left:100px; font-size:9.5pt; margin-top:4px;"><strong>Phone:</strong> <?= htmlspecialchars($company["PHONE_NO"]) ?></div>
                    <div style="margin-left:100px; font-size:9.5pt;"><strong>GSTIN:</strong> <?= htmlspecialchars($company["GSTN"]) ?></div>
                    <div style="margin-left:100px; font-size:9.5pt;"><strong>Place of Supply:</strong> <?= htmlspecialchars($company["STATE"]) ?></div>
                </div>

                <!-- Invoice details (right) -->
                <div style="float:right; width:38%; box-sizing:border-box; text-align:right; font-size:9.5pt;">
                    <table style="border:none; width:100%; margin:0;">
                        <tr>
                            <td style="border:none; padding:2px 4px; text-align:left;"><strong>Invoice No:</strong></td>
                            <td style="border:none; padding:2px 4px; text-align:right; font-weight:700;"><?= htmlspecialchars($master["VCH_NO"]) ?></td>
                        </tr>
                        <tr>
                            <td style="border:none; padding:2px 4px; text-align:left;"><strong>Date:</strong></td>
                            <td style="border:none; padding:2px 4px; text-align:right;"><?= date("d-m-Y", $master["LONGDATE"]) ?></td>
                        </tr>
                        <tr>
                            <td style="border:none; padding:2px 4px; text-align:left;"><strong>Buyer's Order No:</strong></td>
                            <td style="border:none; padding:2px 4px; text-align:right;"><?= htmlspecialchars($master["ORDER_NO"]) ?></td>
                        </tr>
                        <tr>
                            <td style="border:none; padding:2px 4px; text-align:left;"><strong>Buyer's Order Date:</strong></td>
                            <td style="border:none; padding:2px 4px; text-align:right;"><?= htmlspecialchars($master["ORDER_DATE"]) ?></td>
                        </tr>
                        <tr>
                            <td style="border:none; padding:2px 4px; text-align:left;"><strong>PO Ref:</strong></td>
                            <td style="border:none; padding:2px 4px; text-align:right;"><?= htmlspecialchars($master["ORDER_REFF"]) ?></td>
                        </tr>
                        <tr>
                            <td style="border:none; padding:2px 4px; text-align:left;"><strong>Reverse Charges:</strong></td>
                            <td style="border:none; padding:2px 4px; text-align:right;">N</td>
                        </tr>
                    </table>
                </div>

                <div style="clear:both;"></div>
            </div>

            <!-- Buyer & Shipping -->
            <div style="width:100%; box-sizing:border-box; margin-bottom:6px; overflow:hidden;">
                <div style="width:48%; float:left; box-sizing:border-box;">
                    <div style="font-weight:700; margin-bottom:3px; font-size:10pt;">Party:</div>
                    <div style="font-weight:700; font-size:12pt;"><?= htmlspecialchars($ledger["LEDGER_NAME"]) ?></div>
                    <div style="font-size:9.5pt;"><?= nl2br(htmlspecialchars($ledger["ADDRESS"])) ?></div>
                    <div style="margin-top:4px; font-size:9.5pt;"><span style="font-weight:700;">GSTN:</span> <?= htmlspecialchars($ledger["GSTN"]) ?></div>
                    <div style="font-size:9.5pt;"><span style="font-weight:700;">Place of Supply:</span> <?= htmlspecialchars($ledger["STATE"]) ?></div>
                </div>

                <div style="float:right; width:48%; box-sizing:border-box; font-size:9.5pt;">
                    <div style="font-weight:700; margin-bottom:3px;">SHIPPING DETAILS:</div>
                    <div style="font-size:9.5pt;">
                        <div><strong>Buyer Name :</strong> <?= htmlspecialchars($master["BUYER_NAME"]) ?></div>
                        <div><strong>Mobile No :</strong> <?= htmlspecialchars($master["BUYER_PHONE_NO"]) ?></div>
                        <div><strong>Delivery Address :</strong> <?= nl2br(htmlspecialchars($master["DELIVERY_ADDRESS"])) ?></div>
                        <div><strong>Delivery Mode :</strong> <?= htmlspecialchars($master["DELIVERY_MODE"]) ?></div>
                        <div><strong>Delivery Note :</strong> <?= nl2br(htmlspecialchars($master["DELIVERY_NOTE"])) ?></div>
                    </div>
                </div>

                <div style="clear:both;"></div>
            </div>

            <!-- Items + watermark container -->
            <div style="position:relative; width:100%; box-sizing:border-box; margin-bottom:8px;">

                <!-- Watermark (centered image) -->
                <div style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); width:100%; text-align:center; z-index:0; pointer-events:none; opacity:0.20;">
                    <img src="<?= system_settings::getSetting(system_settings::COMPANY_WATERMARK) ?>" alt="Watermark" style="max-width:360px; max-height:360px; display:inline-block;">
                </div>

                <!-- Items table (z-index above watermark) -->
                <table style="width:100%; border-collapse:collapse; font-size:9.5pt; position:relative; z-index:1;">
                    <thead>
                        <tr>
                            <th style="border:1px solid #ddd; padding:6px; width:5%; text-align:left; font-weight:700;">Sl.</th>
                            <th style="border:1px solid #ddd; padding:6px; width:45%; text-align:left; font-weight:700;">DESCRIPTION OF GOODS</th>
                            <th style="border:1px solid #ddd; padding:6px; width:10%; text-align:left; font-weight:700;">HSN/SAC</th>
                            <th style="border:1px solid #ddd; padding:6px; width:10%; text-align:left; font-weight:700;">QUANTITY</th>
                            <th style="border:1px solid #ddd; padding:6px; width:10%; text-align:right; font-weight:700;">RATE</th>
                            <th style="border:1px solid #ddd; padding:6px; width:5%; text-align:right; font-weight:700;">DISC.%</th>
                            <th style="border:1px solid #ddd; padding:6px; width:5%; text-align:right; font-weight:700;">GST</th>
                            <th style="border:1px solid #ddd; padding:6px; width:10%; text-align:right; font-weight:700;">AMOUNT</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $index => $item) { ?>
                            <tr>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9.5pt; vertical-align:top;"><?= $index + 1 ?>.</td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9.5pt; vertical-align:top;"><?= htmlspecialchars($item["ITEM_NAME"]) ?></td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9.5pt; vertical-align:top;"><?= htmlspecialchars($item["HSN_CODE"]) ?></td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9.5pt; vertical-align:top;"><?= SaleInvoiceQuantity::invoiceCell($item) ?></td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9.5pt; vertical-align:top; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($item["PRICE"], 2) ?></td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9.5pt; vertical-align:top; text-align:right;"><?= number_format($item["TREAD_DISC_PERCENTAGE"], 2) ?>%</td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9.5pt; vertical-align:top; text-align:right;"><?= number_format($item["GST_PERCENTAGE"], 2) ?>%</td>
                                <td style="border:1px solid #ddd; padding:6px; font-size:9.5pt; vertical-align:top; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($item["TOTAL_AMOUNT"], 2) ?></td>
                            </tr>
                        <?php } ?>
                        <tr>
                            <td colspan="7" style="border:1px solid #ddd; padding:6px; font-weight:700; text-align:right;">Total</td>
                            <td style="border:1px solid #ddd; padding:6px; font-weight:700; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($master["TOTAL_AMOUNT"], 2) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- GST summary and grand totals -->
            <div style="width:100%; overflow:hidden; box-sizing:border-box; margin-top:6px;">
                <div style="float:left; width:60%; box-sizing:border-box;">
                    <table style="width:100%; border-collapse:collapse; font-size:9.5pt;">
                        <thead>
                            <tr>
                                <th style="border:1px solid #ddd; padding:6px; text-align:right;">GST %</th>
                                <th style="border:1px solid #ddd; padding:6px; text-align:right;">TAXABLE VALUE</th>
                                <?php if ($tax_tye == "GST") { ?>
                                    <th style="border:1px solid #ddd; padding:6px; text-align:right;">CGST %</th>
                                    <th style="border:1px solid #ddd; padding:6px; text-align:right;">CGST</th>
                                    <th style="border:1px solid #ddd; padding:6px; text-align:right;">SGST %</th>
                                    <th style="border:1px solid #ddd; padding:6px; text-align:right;">SGST</th>
                                <?php } ?>
                                <?php if ($tax_tye == "IGST") { ?>
                                    <th style="border:1px solid #ddd; padding:6px; text-align:right;">IGST %</th>
                                <?php } ?>
                                <th style="border:1px solid #ddd; padding:6px; text-align:right;">TOTAL TAX</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tex_summary as $ts) { ?>
                                <tr>
                                    <td style="border:1px solid #ddd; padding:6px; text-align:right;"><?= number_format($ts["GST_PERCENTAGE"], 2) ?>%</td>
                                    <td style="border:1px solid #ddd; padding:6px; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAXABLE"], 2) ?></td>

                                    <?php if ($tax_tye == "GST") { ?>
                                        <td style="border:1px solid #ddd; padding:6px; text-align:right;"><?= number_format($ts["GST_PERCENTAGE"] / 2, 2) ?>%</td>
                                        <td style="border:1px solid #ddd; padding:6px; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"] / 2, 2) ?></td>
                                        <td style="border:1px solid #ddd; padding:6px; text-align:right;"><?= number_format($ts["GST_PERCENTAGE"] / 2, 2) ?>%</td>
                                        <td style="border:1px solid #ddd; padding:6px; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"] / 2, 2) ?></td>
                                    <?php } ?>

                                    <?php if ($tax_tye == "IGST") { ?>
                                        <td style="border:1px solid #ddd; padding:6px; text-align:right;"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"], 2) ?></td>
                                    <?php } ?>

                                    <td style="border:1px solid #ddd; padding:6px; text-align:right; font-weight:700;"><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"], 2) ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div style="float:right; width:38%; box-sizing:border-box;">
                    <table style="width:100%; border-collapse:collapse; font-size:9.5pt;">
                        <tr>
                            <td style="border:1px solid #ddd; padding:8px;">Total Amount</td>
                            <td style="border:1px solid #ddd; padding:8px; text-align:right; font-weight:700;"><?= Session::getCurrencySymble() ?><?= number_format($master["SUM_TREAD_DISCOUNT_EXCL_TAX"], 2) ?></td>
                        </tr>
                        <tr>
                            <td style="border:1px solid #ddd; padding:8px;">Discount (<?= number_format($master["CASH_DISC_PERCENTAGE"], 2) ?>%)</td>
                            <td style="border:1px solid #ddd; padding:8px; text-align:right; font-weight:700;"><?= Session::getCurrencySymble() ?><?= number_format($master["CASH_DISC_AMOUNT"], 2) ?></td>
                        </tr>

                        <?php if ($tax_tye == "GST") { ?>
                            <tr>
                                <td style="border:1px solid #ddd; padding:8px;">CGST</td>
                                <td style="border:1px solid #ddd; padding:8px; text-align:right; font-weight:700;"><?= Session::getCurrencySymble() ?><?= number_format($master["TAX_AMOUNT"] / 2, 2) ?></td>
                            </tr>
                            <tr>
                                <td style="border:1px solid #ddd; padding:8px;">SGST</td>
                                <td style="border:1px solid #ddd; padding:8px; text-align:right; font-weight:700;"><?= Session::getCurrencySymble() ?><?= number_format($master["TAX_AMOUNT"] / 2, 2) ?></td>
                            </tr>
                        <?php } ?>

                        <?php if ($tax_tye == "IGST") { ?>
                            <tr>
                                <td style="border:1px solid #ddd; padding:8px;">IGST</td>
                                <td style="border:1px solid #ddd; padding:8px; text-align:right; font-weight:700;"><?= Session::getCurrencySymble() ?><?= number_format($master["TAX_AMOUNT"], 2) ?></td>
                            </tr>
                        <?php } ?>

                        <tr>
                            <td style="border:1px solid #ddd; padding:8px;">Freight</td>
                            <td style="border:1px solid #ddd; padding:8px; text-align:right; font-weight:700;"><?= Session::getCurrencySymble() ?><?= number_format($master["EXTRA_CHARGE"], 2) ?></td>
                        </tr>
                        <tr>
                            <td style="border:1px solid #ddd; padding:8px;">Adjustment</td>
                            <td style="border:1px solid #ddd; padding:8px; text-align:right; font-weight:700;"><?= Session::getCurrencySymble() ?><?= number_format($master["ADJUSTMENT"], 2) ?></td>
                        </tr>
                        <tr>
                            <td style="border:1px solid #ddd; padding:8px;">Round Off</td>
                            <td style="border:1px solid #ddd; padding:8px; text-align:right; font-weight:700;"><?= Session::getCurrencySymble() ?><?= number_format($master["ROUND_OFF"], 2) ?></td>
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
            <div style="margin-top:8px; padding:6px; font-style:italic; font-size:9.5pt;">
                <strong><?= Session::convertNumberToWords($master["GRAND_TOTAL"]) ?></strong>
            </div>

            <!-- Signature -->
            <div style="width:100%; margin-top:12px; padding-top:8px; border-top:1px dashed #ddd; box-sizing:border-box; overflow:hidden;">
                <div style="float:left; width:40%; font-size:9.5pt; color:#333;">E. & O. E</div>
                <div style="float:right; width:50%; text-align:right; font-size:9.5pt;">
                    <div style="font-weight:700;">for <?= htmlspecialchars($company["COMPANY_NAME"]) ?></div>
                    <div style="margin-top:28px; display:inline-block; border-top:1px solid #333; padding-top:3px; width:140px;">Authorised Signatory</div>
                </div>
                <div style="clear:both;"></div>
            </div>

            <!-- Terms -->
            <div style="margin-top:10px; padding:6px; font-size:9.5pt;">
                <div style="font-weight:700; margin-bottom:4px;">TERMS & CONDITIONS</div>
                <div style="white-space:pre-wrap;"><?= invoice_settings::getSetting(invoice_settings::SALE_TNC) ?></div>
            </div>

            <!-- Bank details -->
            <div style="margin-top:10px; padding:6px; font-size:9.5pt;">
                <div style="font-weight:700; margin-bottom:4px;">BANK DETAILS</div>
                <div style="width:100%; box-sizing:border-box;">
                    <div style="width:50%; float:left; margin-bottom:4px;"><strong>A/C NO:</strong> <?= invoice_settings::getSetting(invoice_settings::ACCOUNT_NUMBER) ?></div>
                    <div style="width:50%; float:left; margin-bottom:4px;"><strong>BANK NAME:</strong> <?= invoice_settings::getSetting(invoice_settings::BANK_NAME) ?></div>
                    <div style="width:50%; float:left; margin-bottom:4px;"><strong>A/C HOLDER:</strong> <?= invoice_settings::getSetting(invoice_settings::ACCOUNT_HOLDER_NAME) ?></div>
                    <div style="width:50%; float:left; margin-bottom:4px;"><strong>BRANCH:</strong> <?= invoice_settings::getSetting(invoice_settings::BRANCH_NAME) ?></div>
                    <div style="width:50%; float:left; margin-bottom:4px;"><strong>IFSC:</strong> <?= invoice_settings::getSetting(invoice_settings::IFSC_CODE) ?></div>
                    <div style="clear:both;"></div>
                </div>
            </div>

        </div>

    </body>
</html>
