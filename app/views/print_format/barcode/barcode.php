<?php
$rows = $data["rows"];
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>50x25mm Barcode Print Layout</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            @page {
                size: 100mm auto;
                margin: 2mm;
            }
            body {
                font-family: Arial, sans-serif;
                background: white;
                font-size: 10px;
            }
            .page {
                width: 100mm;
                min-height: auto;
                padding: 2mm;
                background: white;
                margin: 0 auto;
            }
            .barcode-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 2mm;
                width: 96mm;
                margin: 0 auto;
            }
            .barcode-item {
                border: 1px solid #ddd;
                padding: 2mm;
                text-align: center;
                background: white;
                page-break-inside: avoid;
                width: 47mm;
                height: 25mm;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
            }
            .product-name {
                font-size: 6pt;
                font-weight: bold;
                color: #333;
                line-height: 1.1;
                margin-bottom: 1mm;
                height: 8mm;
                display: flex;
                align-items: center;
                justify-content: center;
                text-align: center;
                overflow: hidden;
            }
            .price-info {
                font-size: 5pt;
                color: #666;
                margin-bottom: 1mm;
                line-height: 1.1;
            }
            .mrp {
                margin-bottom: 0.5mm;
            }
            .price {
                font-weight: bold;
                color: #000;
            }
            .barcode-image {
                width: 100%;
                max-width: 43mm;
                height: 8mm;
                margin: 0.5mm auto;
                object-fit: contain;
            }
            @media print {
                body {
                    background: white;
                }
                .page {
                    margin: 0;
                    padding: 2mm;
                }
            }
            @media screen {
                .page {
                    box-shadow: 0 0 10px rgba(0,0,0,0.1);
                    margin: 20px auto;
                }
                .barcode-item {
                    border: 1px dashed #999;
                }
            }
        </style>
    </head>
    <body>
        <div class="page">
            <div class="barcode-grid">
                <?php
                foreach ($rows as $row) {
                    for ($index = 0; $index < $row["PRINT_QNTY"]; $index++) {
                        ?>
                        <div class="barcode-item">
                            <div class="product-name"><?= $row["ITEM_NAME"] ?></div>
                            <div class="price-info">
                                <div class="mrp">MRP: <?= number_format(floatval($row["MRP_SU"]), 2) ?></div>
                                <div class="price">Price: <?= number_format(floatval($row["PRICE_WITH_TAX_SU"]), 2) ?></div>
                            </div>
                            <img src="<?= $row["BARCODE_IMAGE"] ?>" alt="Barcode" class="barcode-image">
                        </div>
                        <?php
                    }
                }
                ?>
            </div>
        </div>
    </body>
</html>