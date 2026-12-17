<?php
$company = isset($data["company"]) && is_array($data["company"]) ? $data["company"] : array();
$master = isset($data["master"]) && is_array($data["master"]) ? $data["master"] : array();
$items = isset($data["items"]) && is_array($data["items"]) ? $data["items"] : array();
$table = isset($data["table"]) && is_array($data["table"]) ? $data["table"] : array();
$waiter = isset($data["waiter"]) && is_array($data["waiter"]) ? $data["waiter"] : array();
$tokenNo = isset($master["TOKEN_NO"]) && trim($master["TOKEN_NO"]) !== "" ? trim($master["TOKEN_NO"]) : "-";
$mode = isset($master["DELIVERY_MODE"]) && trim($master["DELIVERY_MODE"]) !== "" ? strtoupper(str_replace("_", " ", $master["DELIVERY_MODE"])) : "TAKEAWAY";
$createdOn = intval(isset($master["CREATE_ON"]) ? $master["CREATE_ON"] : (isset($master["LONGDATE"]) ? $master["LONGDATE"] : time()));
$expectedReady = intval(isset($master["EXPECTED_READY_ON"]) ? $master["EXPECTED_READY_ON"] : 0);
$totalQty = 0;
foreach ($items as $item) {
    $totalQty += floatval(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : (isset($item["QNTY"]) ? $item["QNTY"] : 0));
}
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Order Token <?= htmlspecialchars($tokenNo) ?></title>
        <style>
            .no-print {
                display: block;
            }
            @media print {
                body, html {
                    margin: 0 !important;
                    padding: 0 !important;
                    background: #fff !important;
                }
                .token-container {
                    margin: 0 !important;
                    padding: 0 !important;
                    box-shadow: none !important;
                }
                .no-print {
                    display: none !important;
                }
            }
        </style>
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                window.print();
            });
        </script>
    </head>
    <body style="font-family: monospace; margin: 0; padding: 10px; background: #f5f5f5; display: flex; flex-direction: column; align-items: center;">
        <!-- Top Action Bar (hidden on print) -->
        <div class="no-print" style="margin-bottom: 12px; display: flex; gap: 8px;">
            <button onclick="window.print()" style="padding: 7px 14px; background: #2563eb; color: #fff; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; font-size: 13px;">
                🖨️ Print
            </button>
            <button onclick="if (window.opener) { window.close(); } else { window.history.back(); }" style="padding: 7px 14px; background: #64748b; color: #fff; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; font-size: 13px;">
                ✕ Close
            </button>
        </div>
        <div class="token-container" style="width: 62mm; background: #fff; padding: 8px; box-sizing: border-box; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <div style="text-align:center; border-bottom:1px dashed #000; padding-bottom:8px; margin-bottom:8px;">
                <?php require __DIR__ . "/company_logo.php"; ?>
                <div style="font-size:15px; font-weight:bold;"><?= htmlspecialchars(isset($company["COMPANY_NAME"]) ? $company["COMPANY_NAME"] : "") ?></div>
                <div style="font-size:10px;"><?= htmlspecialchars(isset($company["CITY"]) ? $company["CITY"] : "") ?></div>
                <div style="font-size:13px; font-weight:bold; margin-top:5px;">ORDER TOKEN</div>
            </div>

            <div style="text-align:center; border-bottom:1px dashed #000; padding-bottom:10px; margin-bottom:8px;">
                <div style="font-size:11px;">TOKEN NO</div>
                <div style="font-size:44px; line-height:1; font-weight:bold; letter-spacing:1px;"><?= htmlspecialchars($tokenNo) ?></div>
                <div style="font-size:12px; font-weight:bold; margin-top:4px;"><?= htmlspecialchars($mode) ?></div>
            </div>

            <div style="font-size:11px; border-bottom:1px dashed #000; padding-bottom:8px; margin-bottom:8px;">
                <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                    <span><strong>KOT:</strong> <?= htmlspecialchars(isset($master["VCH_NO"]) ? $master["VCH_NO"] : "") ?></span>
                    <span><strong>Items:</strong> <?= count($items) ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                    <span><strong>Qty:</strong> <?= rtrim(rtrim(number_format($totalQty, 3), "0"), ".") ?></span>
                    <span><strong>Time:</strong> <?= date("h:i a", $createdOn) ?></span>
                </div>
                <?php if (!empty($table["TABLE_NAME"])) { ?>
                    <div style="margin-bottom:4px;"><strong>Table:</strong> <?= htmlspecialchars($table["TABLE_NAME"]) ?></div>
                <?php } ?>
                <?php if (!empty($waiter["NAME"])) { ?>
                    <div style="margin-bottom:4px;"><strong>Waiter:</strong> <?= htmlspecialchars($waiter["NAME"]) ?></div>
                <?php } ?>
                <?php if (!empty($master["BUYER_NAME"]) || !empty($master["BUYER_PHONE_NO"])) { ?>
                    <div style="margin-bottom:4px;"><strong>Customer:</strong> <?= htmlspecialchars(trim((isset($master["BUYER_NAME"]) ? $master["BUYER_NAME"] : "") . " " . (isset($master["BUYER_PHONE_NO"]) ? $master["BUYER_PHONE_NO"] : ""))) ?></div>
                <?php } ?>
                <?php if ($expectedReady > 0) { ?>
                    <div style="margin-bottom:4px;"><strong>Ready By:</strong> <?= date("h:i a", $expectedReady) ?></div>
                <?php } ?>
            </div>

            <div style="font-size:12px; margin-bottom:8px;">
                <div style="font-weight:bold; border-bottom:1px solid #000; padding-bottom:4px; margin-bottom:6px;">Items</div>
                <?php foreach ($items as $item) { ?>
                    <div style="display:flex; margin-bottom:6px;">
                        <div style="width:36px; font-weight:bold;"><?= htmlspecialchars(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : $item["QNTY"]) ?>x</div>
                        <div style="flex:1;">
                            <div style="font-weight:bold;"><?= htmlspecialchars($item["ITEM_NAME"]) ?></div>
                            <?php if (!empty($item["DESCRIPTION"])) { ?>
                                <div style="font-size:10px;"><?= nl2br(htmlspecialchars($item["DESCRIPTION"])) ?></div>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <?php if (!empty($master["DELIVERY_ADDRESS"])) { ?>
                <div style="font-size:11px; border-top:1px dashed #000; padding-top:8px; margin-bottom:8px;">
                    <strong>Address:</strong> <?= htmlspecialchars($master["DELIVERY_ADDRESS"]) ?>
                </div>
            <?php } ?>

            <div style="text-align:center; font-size:11px; border-top:1px dashed #000; padding-top:8px;">
                <div style="font-weight:bold;">PLEASE KEEP THIS TOKEN</div>
                <div>Printed: <?= date("d-m-Y h:i a") ?></div>
            </div>
        </div>
    </body>
</html>
