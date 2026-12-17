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
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Invoice - <?= $company["COMPANY_NAME"] ?></title>
        <style>
            /* --- GENERAL RESET --- */
            * { box-sizing: border-box; margin: 0; padding: 0; -webkit-print-color-adjust: exact; }
            body { 
                font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; 
                background: #e0e0e0; 
                padding: 20px;
                color: #000;
            }

            /* --- A4 PAGE CONTAINER --- */
            .page-container {
                width: 210mm;
                min-height: 297mm;
                margin: 0 auto;
                background: #fff;
                padding: 15mm;
                position: relative;
                box-shadow: 0 0 15px rgba(0,0,0,0.1);
                display: flex;
                flex-direction: column;
            }

            /* --- COLORS --- */
            :root {
                --primary-blue: #1f3a58;
                --primary-orange: #e38024;
                --light-grey: #f4f4f4;
                --border-color: #d1d1d1;
                --bank-bg: #e8f5e9;       /* Light Mint Green */
                --bank-border: #2ecc71;   /* Green Strip */
                --bank-title: #27ae60;    /* Green Text */
            }

            /* --- HEADER STYLES --- */
            .top-bar { display: flex; justify-content: space-between; font-size: 9pt; font-weight: 700; margin-bottom: 5px; }
            .main-title { text-align: center; font-size: 26pt; font-weight: 800; color: var(--primary-blue); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 2px; }
            .title-underline { width: 55%; height: 4px; background-color: var(--primary-orange); margin: 0 auto 25px auto; }

            .header-content { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; position: relative; z-index: 1; }
            .logo-col { width: 13%; padding-top: 5px; }
            .logo-img { width: 100%; max-width: 100px; height: auto; object-fit: contain; }

            .info-col { width: 57%; padding-left: 10px; font-size: 9pt; line-height: 1.4; }
            .clinic-name { font-size: 14pt; font-weight: 700; color: var(--primary-blue); margin-bottom: 5px; }
            .contact-row { font-weight: 700; white-space: nowrap; }

            .meta-col { width: 30%; padding-left: 10px; }
            .meta-table { width: 100%; border-collapse: collapse; }
            .meta-table td { padding: 2px 0; font-size: 10pt; font-weight: 700; vertical-align: top; }
            .meta-val { text-align: right; }
            .highlight-orange { color: var(--primary-orange); }

            /* --- PATIENT SECTION --- */
            .section-separator { border-top: 3px solid var(--primary-blue); margin-top: 15px; margin-bottom: 15px; position: relative; z-index: 1; }
            .patient-section { font-size: 9.5pt; line-height: 1.5; margin-bottom: 20px; position: relative; z-index: 1; }
            .label { font-weight: 800; }
            .patient-name { font-weight: 800; text-transform: uppercase; margin-bottom: 2px; }

            /* --- TABLE STYLES --- */
            .table-container { position: relative; z-index: 1; margin-bottom: 20px; }
            table { width: 100%; border-collapse: collapse; font-size: 8pt; }

            .main-table th { background-color: var(--primary-blue); color: white; padding: 8px 4px; text-align: left; text-transform: uppercase; font-weight: bold; border-right: 1px solid #4a637d; }
            .main-table th:last-child { border-right: none; }
            .main-table td { padding: 8px 4px; border-bottom: 1px solid var(--border-color); border-right: 1px solid var(--border-color); color: #000; font-weight: 600; }
            .main-table td:last-child { border-right: none; }
            .main-table tbody tr:nth-child(even) { background-color: rgba(242, 242, 242, 0.8); } /* Added transparency to row bg so watermark shows through */
            .text-center { text-align: center; }
            .text-right { text-align: right; }

            .table-footer-row td { border-top: 2px solid #000; font-weight: 800; font-size: 10pt; background-color: #fff; }

            /* --- SPLIT FOOTER (TAX & SUMMARY) --- */
            .footer-split { display: flex; justify-content: space-between; gap: 15px; position: relative; z-index: 1; margin-bottom: 20px; }

            .tax-table-container { width: 68%; }
            .tax-table th { background-color: var(--primary-blue); color: white; padding: 5px; text-align: center; font-weight: bold; font-size: 7.5pt; }
            .tax-table td { border: 1px solid var(--border-color); padding: 5px; text-align: center; font-weight: 600; background: rgba(255,255,255,0.8); }

            .summary-table-container { width: 30%; }
            .summary-table td { padding: 6px; border: 1px solid var(--border-color); font-size: 9pt; font-weight: 600; background: rgba(255,255,255,0.8); }
            .grand-total-row { background-color: var(--primary-orange); color: white; }
            .grand-total-row td { border: 1px solid var(--primary-orange); font-weight: 800; font-size: 10pt; background-color: var(--primary-orange); }

            /* --- AMOUNT IN WORDS --- */
            .amount-words-container { position: relative; z-index: 1; margin-bottom: 30px; background-color: #f9f9f9; border-left: 5px solid var(--primary-orange); padding: 10px 15px; font-size: 10pt; font-weight: 800; font-style: italic; }

            /* --- BOTTOM SIGNATORY SECTION --- */
            .signatory-row {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 30px;
                font-size: 9pt;
                position: relative; 
                z-index: 1;
            }
            .eoe-text { font-weight: normal; color: #333; }

            .signatory-box { text-align: right; width: 40%; }
            .for-text { font-weight: 800; margin-bottom: 40px; }
            .sign-line { border-top: 1px solid #000; margin-bottom: 5px; margin-left: auto; width: 100%; }
            .auth-text { font-size: 9pt; font-weight: 500; }

            /* --- TERMS & BANK DETAILS --- */
            .terms-header {
                background-color: #f5f5f5;
                padding: 5px 10px;
                font-size: 9pt;
                font-weight: 800;
                color: #2c3e50;
                margin-bottom: 10px;
                text-transform: uppercase;
                position: relative; 
                z-index: 1;
            }

            /* The Green Bank Details Box */
            .bank-details-box {
                background-color: var(--bank-bg);
                border-left: 5px solid var(--bank-border);
                padding: 10px 15px;
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 5px; /* Space before page number */
                position: relative; 
                z-index: 1;
            }

            .bank-info {
                font-size: 9pt;
                line-height: 1.6;
                color: #000;
                width: 70%;
            }

            .bank-title {
                color: var(--bank-title);
                font-weight: 800;
                margin-bottom: 2px;
                text-transform: uppercase;
            }

            .bank-row { display: flex; }
            .bank-label { font-weight: 800; width: 100px; display: inline-block; }
            .bank-value { font-weight: 600; }

            .qr-code-container {
                width: 25%;
                display: flex;
                justify-content: flex-end;
                align-items: center;
            }

            /* Placeholder styling for QR Code matching the image look */
            .qr-img {
                width: 80%;
                border: 2px solid #fff; /* Slight white border effect often seen */
            }

            /* --- PAGE NUMBER FOOTER --- */
            .page-footer-line {
                display: flex;
                justify-content: space-between;
                font-size: 8pt;
                color: #000;
                margin-top: 5px;
                position: relative; 
                z-index: 1;
            }

            /* --- WATERMARK --- */
            .watermark-container {
                position: absolute;
                top: 50%; 
                left: 50%; 
                transform: translate(-50%, -50%);
                z-index: 0; 
                pointer-events: none; 
                width: 100%;
                height: 100%;
                display: flex;
                justify-content: center;
                align-items: center;
                overflow: hidden;
            }
            .watermark-img {
                width: 65%; /* Adjusted size for better fit */
                opacity: 0.5; /* 50% transparency */
                object-fit: contain;
            }
            .table-container {
                position: relative;
                z-index: 1;
            }

            /* Watermark ONLY for main table */
            .table-watermark {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                z-index: 0;
                pointer-events: none;
                width: 100%;
                display: flex;
                justify-content: center;
                align-items: center;
            }

            .table-watermark-img {
                width: 45%;
                opacity: 0.15; /* Ideal for invoices */
                object-fit: contain;
            }

            /* Ensure table content stays above watermark */
            .main-table {
                position: relative;
                z-index: 1;
            }


            @media print {
                body { background: none; padding: 0; }
                .page-container { width: 100%; height: auto; box-shadow: none; margin: 0; padding: 10mm; }
            }
        </style>
    </head>
    <body>

        <div class="page-container">
            <div class="top-bar">
                <span><?= date("d-m-Y h:i A") ?></span>
                <span>Tax Invoice</span>
            </div>

            <div class="main-title">TAX INVOICE</div>
            <div class="title-underline"></div>

            <div class="header-content">
                <div class="logo-col">
                    <img src="<?= system_settings::getSetting(system_settings::COMPANY_LOGO) ?>" alt="Logo" class="logo-img">
                </div>

                <div class="info-col">
                    <div class="clinic-name"><?= $company["COMPANY_NAME"] ?></div>
                    <div class="address-text">
                        <?= $company["ADDRESS"] ?><br>
                        <?= !empty($company["CITY"]) ? $company["CITY"] . ',' : '' ?> <?= !empty($company["STATE"]) ? $company["STATE"] . ',' : '' ?> <?= $company["ZIP"] ?>
                    </div>
                    <div class="contact-row">
                        Phone: <?= $company["PHONE_NO"] ?> &nbsp;&nbsp; Email: <?= $company["EMAIL"] ?>
                    </div>
                    <div class="contact-row">
                        DL No:<?= $company["LICENSE_NO"] ?> &nbsp; GSTIN: <?= $company["GSTN"] ?>
                    </div>
                </div>

                <div class="meta-col">
                    <table class="meta-table">
                        <tr>
                            <td class="meta-label">Invoice No:</td>
                            <td class="meta-val highlight-orange"><?= $master["VCH_NO"] ?></td>
                        </tr>
                        <tr>
                            <td class="meta-label">Date:</td>
                            <td class="meta-val"><?= date("d-m-Y", $master["LONGDATE"]) ?></td>
                        </tr>
                        <tr>
                            <td class="meta-label">TIME:</td>
                            <td class="meta-val"><?= date("h:i A", $master["CREATE_ON"]) ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="section-separator"></div>

            <div class="patient-section">
                <div class="label">Patient:</div>
                <div class="patient-name"><?= $master["LEDGER_NAME"] ?></div>
                <div><span class="label">Dr:</span> <?= $ledger["LEDGER_ALIAS"] ?></div>
                <div><span class="label">Phone:</span> <?= $ledger["PHONE_NO"] ?></div>
                <div><span class="label">Place of Supply:</span> <?= $ledger["CITY"] ?>, <?= $ledger["STATE"] ?>, <?= $ledger["ZIP"] ?></div>
                <div><span class="label">Email:</span> <?= $ledger["EMAIL"] ?></div>
            </div>

            <div class="table-container">
                <div class="table-watermark">
                    <img src="<?= system_settings::getSetting(system_settings::COMPANY_WATERMARK) ?>" class="table-watermark-img">
                </div>
                <table class="main-table">
                    <thead>
                        <tr>
                            <th style="width: 4%;">SI.</th>
                            <th style="width: 25%;">DESCRIPTION OF SERVICE</th>
                            <th style="width: 10%;">HSN</th>
                            <th style="width: 10%;">BATCH</th>
                            <th style="width: 10%;">Exp</th>
                            <th style="width: 8%;">QUANTITY</th>
                            <th style="width: 8%;">RATE</th>
                            <th style="width: 7%;">DISC.%</th>
                            <th style="width: 7%;">GST</th>
                            <th style="width: 11%;">AMOUNT</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $index => $item) { ?>
                            <tr>
                                <td class="text-center"><?= $index + 1 ?>.</td>
                                <td><?= $item["ITEM_NAME"] ?></td>
                                <td><?= $item["HSN_CODE"] ?></td>
                                <td><?= $item["BATCH_NO"] ?></td>
                                <td><?= date("m-Y", $item["EXP_DATE"]) ?></td>
                                <td><?= SaleInvoiceQuantity::invoiceCell($item) ?></td>
                                <td class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($item["PRICE"], 2) ?></td>
                                <td class="text-center"><?= number_format($item["TREAD_DISC_PERCENTAGE"], 2) ?>%</td>
                                <td class="text-center"><?= number_format($item["GST_PERCENTAGE"], 2) ?>%</td>
                                <td class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($item["TOTAL_AMOUNT"], 2) ?></td>
                            </tr>    
                        <?php } ?>
                        <tr class="table-footer-row">
                            <td colspan="9" class="text-right" style="border:none; padding-right: 15px;">Total</td>
                            <td class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["TOTAL_AMOUNT"], 2) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="footer-split">
                <div class="tax-table-container">
                    <table class="tax-table">
                        <thead>
                            <tr>
                                <th>GST %</th>
                                <th>TAXABLE VALUE</th>
                                <th>CGST %</th>
                                <th>CGST</th>
                                <th>SGST %</th>
                                <th>SGST</th>
                                <th>TOTAL TAX</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tex_summary as $ts) { ?>
                                <tr>
                                    <td><?= number_format($ts["GST_PERCENTAGE"], 2) ?>%</td>
                                    <td><?= Session::getCurrencySymble() ?><?= number_format($ts["TAXABLE"], 2) ?></td>
                                    <td><?= number_format($ts["GST_PERCENTAGE"] / 2, 2) ?>%</td>
                                    <td><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"] / 2, 2) ?></td>
                                    <td><?= number_format($ts["GST_PERCENTAGE"] / 2, 2) ?>%</td>
                                    <td><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"] / 2, 2) ?></td>
                                    <td><?= Session::getCurrencySymble() ?><?= number_format($ts["TAX_AMOUNT"], 2) ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="summary-table-container">
                    <table class="summary-table">
                        <tr>
                            <td>Discount (<?= number_format($master["CASH_DISC_PERCENTAGE"], 2) ?>%)</td>
                            <td class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["CASH_DISC_AMOUNT"], 2) ?></td>
                        </tr>
                        <tr>
                            <td>CGST</td>
                            <td class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["TAX_AMOUNT"] / 2, 2) ?></td>
                        </tr>
                        <tr>
                            <td>SGST</td>
                            <td class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["TAX_AMOUNT"] / 2, 2) ?></td>
                        </tr>
                        <tr>
                            <td>Extra Charge</td>
                            <td class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["EXTRA_CHARGE"], 2) ?></td>
                        </tr>
                        <tr>
                            <td>Adjustment</td>
                            <td class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["ADJUSTMENT"], 2) ?></td>
                        </tr>
                        <tr>
                            <td>Round Off</td>
                            <td class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["ROUND_OFF"], 2) ?></td>
                        </tr>
                        <tr class="grand-total-row">
                            <td>Grand Total</td>
                            <td class="text-right"><?= Session::getCurrencySymble() ?><?= number_format($master["GRAND_TOTAL"], 2) ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="amount-words-container">
                <?= Session::convertNumberToWords($master["GRAND_TOTAL"]) ?>
            </div>

            <div class="signatory-row">
                <div class="eoe-text">E. & O. E</div>
                <div class="signatory-box">
                    <div class="for-text">for <?= $company["COMPANY_NAME"] ?></div>
                    <div class="sign-line"></div>
                    <div class="auth-text">Authorised Signatory</div>
                </div>
            </div>

            <div class="terms-header">TERMS & CONDITIONS<br><?= invoice_settings::getSetting(invoice_settings::SALE_TNC) ?></div>

            <div class="bank-details-box">
                <div class="bank-info">
                    <div class="bank-title">BANK DETAILS</div>
                    <div class="bank-row">
                        <span class="bank-label">A/C NO:</span>
                        <span class="bank-value"><?= invoice_settings::getSetting(invoice_settings::ACCOUNT_NUMBER) ?></span>
                    </div>
                    <div class="bank-row">
                        <span class="bank-label">BANK NAME:</span>
                        <span class="bank-value"><?= invoice_settings::getSetting(invoice_settings::BANK_NAME) ?></span>
                    </div>
                    <div class="bank-row">
                        <span class="bank-label">A/C HOLDER:</span>
                        <span class="bank-value"><?= invoice_settings::getSetting(invoice_settings::ACCOUNT_HOLDER_NAME) ?></span>
                    </div>
                    <div class="bank-row">
                        <span class="bank-label">BRANCH:</span>
                        <span class="bank-value"><?= invoice_settings::getSetting(invoice_settings::BRANCH_NAME) ?></span>
                    </div>
                    <div class="bank-row">
                        <span class="bank-label">IFSC:</span>
                        <span class="bank-value"><?= invoice_settings::getSetting(invoice_settings::IFSC_CODE) ?></span>
                    </div>
                    <?php if (!empty(invoice_settings::getSetting(invoice_settings::UPI_ID))) { ?>
                        <div class="bank-row">
                            <span class="bank-label">UPI ID:</span>
                            <span class="bank-value"><?= invoice_settings::getSetting(invoice_settings::UPI_ID) ?></span>
                        </div>    
                    <?php } ?>
                </div>
                <?php
                if (!empty(invoice_settings::getSetting(invoice_settings::UPI_ID))) {
                    $upiId = invoice_settings::getSetting(invoice_settings::UPI_ID);
                    $payee = invoice_settings::getSetting(invoice_settings::ACCOUNT_HOLDER_NAME);
                    $amount = number_format($master["GRAND_TOTAL"], 2, '.', '');
                    $note = "Invoice No " . $master["VCH_NO"];

                    $upiUrl = "upi://pay?pa={$upiId}&pn=" . urlencode($payee)
                            . "&am={$amount}&cu=INR&tn=" . urlencode($note);

                    /* QR API (WORKING) */
                    $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data="
                            . urlencode($upiUrl);
                    ?>
                    <div class="qr-code-container">
                        <img src="<?= $qrUrl ?>" alt="UPI QR Code" class="qr-img">
                    </div>
                <?php } ?>
            </div>
        </div>
    </body>
</html>
