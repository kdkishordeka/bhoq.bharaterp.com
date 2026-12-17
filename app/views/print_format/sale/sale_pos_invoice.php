<?php
$master = $data["master"];
$items = $data["items"];
$company = $data["company"];
?>
<!DOCTYPE html>
<html class="no-js" lang="en">
    <head>
        <!-- Meta Tags -->
        <meta charset="utf-8" />
        <meta http-equiv="x-ua-compatible" content="ie=edge" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="author" content="ThemeMarch" />
        <!-- Site Title -->
        <title>Receipt Invoice</title>
        <link rel="stylesheet" href="/print_assets/css/style.css" />
    </head>

    <body>
        <div class="cs-container style1">
            <div class="cs-invoice cs-style1 padding_40">
                <div class="cs-invoice_in" id="download_section">
                    <div class="cs-invoice_head cs-type1 column border-bottom-none">
                        <div class="display-flex justify-content-center cs-width_12">
                            <div class="cs-text_center">
                                <p class="cs-f18 cs-primary_color cs-bold cs-mb2">
                                    <?= $company["COMPANY_NAME"] ?>
                                </p>
                                <p class="cs-m0 cs-primary_color cs-f14">
                                    <?= $company["ADDRESS"] ?>
                                </p>
                                <p class="cs-m0 cs-primary_color cs-f14"><?= $company["CITY"] ?>, <?= $company["STATE"] ?>, <?= $company["ZIP"] ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="cs-border cs-mb10"></div>
                    <h5 class="cs-f16 cs-text_center text-transform-uppercase cs-mb10">
                        Cash Receipt
                    </h5>
                    <div class="cs-border cs-mb10"></div>
                    <div class="cs-primary_color cs-f12">
                        <div class="display-flex justify-content-space-between flex-wrap">
                            <div class="cs-width_6">
                                <div class="display-flex justify-content-space-between">
                                    <p class="cs-mb5">Invoice No:</p>
                                    <p class="cs-mb5"><?=$master["VCH_NO"]?></p>
                                </div>
                                <div class="display-flex justify-content-space-between">
                                    <p class="cs-mb5">Customer:</p>
                                    <p class="cs-mb5"><?=$master["LEDGER_NAME"]?></p>
                                </div>
                            </div>
                            <div class="cs-width_5">
                                <div class="display-flex justify-content-space-between">
                                    <p class="cs-mb5">Date:</p>
                                    <p class="cs-mb5"><?= date("d-m-Y", $master["LONGDATE"])?></p>
                                </div>
                                <div class="display-flex justify-content-space-between">
                                    <p class="cs-mb5">Time:</p>
                                    <p class="cs-mb5"><?= date("h:i a")?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="cs-border"></div>
                    <div class="cs-table cs-style2 padding-rignt-left">
                        <table>
                            <thead>
                                <tr class="cs-f12">
                                    <th
                                        class="cs-normal cs-primary_color cs-p0 cs-p-t10 cs-p-b5"
                                        >
                                        Item
                                    </th>
                                    <th class="cs-normal cs-primary_color cs-text_right cs-p0 cs-p-t10 cs-p-b5">
                                        Price
                                    </th>
                                    <th class="cs-normal cs-primary_color cs-text_right cs-p0 cs-p-t10 cs-p-b5">
                                        Qty
                                    </th>
                                    <th
                                        class="cs-normal cs-primary_color cs-text_right cs-p0 cs-p-t10 cs-p-b5"
                                        >
                                        Total
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="cs-f12 tm-border-none">
                                <?php foreach ($items as $item) { ?>
                                    <tr class="cs-primary_color">
                                        <td class="cs-p0 cs-p-b5" colspan="4"><?= $item["ITEM_NAME"] ?></td>
                                    </tr>    
                                    <tr class="cs-primary_color">
                                        <td class="cs-p0 cs-p-b5"></td>
                                        <td class="cs-text_right cs-p0 cs-p-b5"><?= Session::getCurrencySymble() ?><?= number_format($item["PRICE"], 2) ?></td>
                                        <td class="cs-text_right cs-p0 cs-p-b5"><?= SaleInvoiceQuantity::invoiceCell($item, true) ?></td>
                                        <td class="cs-text_right cs-p0 cs-p-b5"><?= Session::getCurrencySymble() ?><?= number_format($item["TOTAL_AMOUNT"], 2) ?></td>
                                    </tr>    
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="cs-border cs-mt12"></div>
                    <div
                        class="cs-table cs-style2 padding-rignt-left display-flex justify-content-flex-end"
                        >
                        <table class="cs-width_9">
                            <tbody class="cs-f12 tm-border-none">
                                <tr class="cs-primary_color">
                                    <td class="cs-p0 cs-p-t10">Sub-Total:</td>
                                    <td class="cs-text_right cs-p0 cs-p-t10"><?= Session::getCurrencySymble() ?><?= number_format($master["SUM_BILLED_AMOUNT"], 2) ?></td>
                                </tr>
                                <tr class="cs-primary_color">
                                    <td class="cs-p0 cs-p-t5">Discount:</td>
                                    <td class="cs-text_right cs-p0 cs-p-t5"><?= Session::getCurrencySymble() ?><?= number_format($master["TOTAL_DISC_AMOUNT"], 2) ?></td>
                                </tr>
                                <tr class="cs-primary_color cs-border_bottom style_1">
                                    <td class="cs-p0 cs-p-t5 cs-p-b10">Tax</td>
                                    <td class="cs-text_right cs-p0 cs-p-t5 cs-p-b10"><?= Session::getCurrencySymble() ?><?= number_format($master["TAX_AMOUNT"], 2) ?></td>
                                </tr>
                                <tr class="cs-primary_color">
                                    <td class="cs-p0 cs-p-t5">Grand Total:</td>
                                    <td class="cs-text_right cs-p0 cs-p-t5"><?= Session::getCurrencySymble() ?><?= number_format($master["GRAND_TOTAL"], 2) ?></td>
                                </tr>
<!--                                <tr class="cs-primary_color">
                                    <td class="cs-p0 cs-p-t5">Cash:</td>
                                    <td class="cs-text_right cs-p0 cs-p-t5"><?= Session::getCurrencySymble() ?><?= number_format($master["RECEIPT_TO_CASH"], 2) ?></td>
                                </tr>
                                <tr class="cs-primary_color">
                                    <td class="cs-p0 cs-p-t5">Bank:</td>
                                    <td class="cs-text_right cs-p0 cs-p-t5"><?= Session::getCurrencySymble() ?><?= number_format($master["RECEIPT_TO_BANK"], 2) ?></td>
                                </tr>
                                <tr class="cs-primary_color">
                                    <td class="cs-p0 cs-p-t5 cs-p-b10">Total:</td>
                                    <td class="cs-text_right cs-p0 cs-p-t5 cs-p-b10"><?= Session::getCurrencySymble() ?><?= number_format($master["RECEIPT_TOTAL"], 2) ?></td>
                                </tr>-->
                            </tbody>
                        </table>
                    </div>
<!--                <div class="cs-border cs-mb10 cs-mt10"></div>
                    <div class="cs-text_center cs-mb10">
                        <img src="/print_assets/img/barcode.png" alt="Qr Code" />
                    </div>-->
                    <div class="cs-border cs-mb15"></div>
                    <p class="cs-text_center cs-f16 cs-primary_color">
                        Thank You
                    </p>
                </div>
            </div>
        </div>
        <script src="/print_assets/js/jquery.min.js"></script>
        <script src="/print_assets/js/jspdf.min.js"></script>
        <script src="/print_assets/js/html2canvas.min.js"></script>
        <script src="/print_assets/js/main.js"></script>
    </body>
</html>
