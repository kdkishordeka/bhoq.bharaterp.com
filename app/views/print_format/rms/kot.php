<?php
$company = $data["company"];
$master = $data["master"];
$items = $data["items"];
$table = $data["table"];
$waiter = $data["waiter"];
$hotelFoodOrder = isset($data["hotelFoodOrder"]) && is_array($data["hotelFoodOrder"]) ? $data["hotelFoodOrder"] : array();
$isRoomService = !empty($hotelFoodOrder) || strtoupper(trim(isset($master["SERVICE_MODE"]) ? $master["SERVICE_MODE"] : "")) === "ROOM_SERVICE";
$station = isset($data["station"]) ? strtoupper(trim($data["station"])) : "";
$cancelledMode = isset($data["cancelledMode"]) && $data["cancelledMode"];
$orderMode = isset($master["DELIVERY_MODE"]) && trim($master["DELIVERY_MODE"]) !== "" ? str_replace("_", "-", $master["DELIVERY_MODE"]) : "DINE-IN";
$guestCount = isset($master["GUEST_COUNT"]) ? intval($master["GUEST_COUNT"]) : 0;
function rms_kot_route_label($item) {
    $mappedStation = isset($item["KITCHEN_STATION"]) ? strtoupper(trim($item["KITCHEN_STATION"])) : "";
    if (in_array($mappedStation, array("KITCHEN", "BAR", "TANDOOR", "PACKING", "DESSERT"))) {
        return $mappedStation;
    }
    $text = strtoupper(implode(" ", array(
        isset($item["CATEGORY_NAME"]) ? $item["CATEGORY_NAME"] : "",
        isset($item["GROUP_NAME"]) ? $item["GROUP_NAME"] : "",
        isset($item["ITEM_NAME"]) ? $item["ITEM_NAME"] : "",
        isset($item["DESCRIPTION"]) ? $item["DESCRIPTION"] : ""
    )));
    $barKeywords = array("BAR", "BEVERAGE", "DRINK", "JUICE", "TEA", "COFFEE", "MOCKTAIL", "WATER", "SODA", "COLD DRINK", "LASSI", "SHAKE");
    foreach ($barKeywords as $keyword) {
        if (strpos($text, $keyword) !== false) {
            return "BAR";
        }
    }
    $tandoorKeywords = array("TANDOOR", "TIKKA", "NAAN", "ROTI", "KEBAB", "KABOB");
    foreach ($tandoorKeywords as $keyword) {
        if (strpos($text, $keyword) !== false) {
            return "TANDOOR";
        }
    }
    $dessertKeywords = array("DESSERT", "SWEET", "ICE CREAM", "CAKE", "PASTRY", "GULAB", "RASMALAI");
    foreach ($dessertKeywords as $keyword) {
        if (strpos($text, $keyword) !== false) {
            return "DESSERT";
        }
    }
    $packingKeywords = array("PARCEL", "PACKING", "PACKAGING");
    foreach ($packingKeywords as $keyword) {
        if (strpos($text, $keyword) !== false) {
            return "PACKING";
        }
    }
    return "KITCHEN";
}
function rms_kot_route_items($items) {
    $groups = array("KITCHEN" => array(), "BAR" => array(), "TANDOOR" => array(), "PACKING" => array(), "DESSERT" => array());
    foreach ($items as $item) {
        $groups[rms_kot_route_label($item)][] = $item;
    }
    return $groups;
}
$routeLabels = array("KITCHEN" => "Kitchen", "BAR" => "Bar", "TANDOOR" => "Tandoor", "PACKING" => "Packing", "DESSERT" => "Dessert");
$routedItems = rms_kot_route_items($items);
$needsPackingCheck = !$cancelledMode && in_array(strtoupper(str_replace("-", "_", $orderMode)), array("TAKEAWAY", "DELIVERY"));
?>

<!doctype html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= $cancelledMode ? "KOT Cancellation" : "KOT" ?> — 72mm</title>
        <style>
            @page {
                margin: 0;
                size: 80mm auto;
            }
            .no-print {
                display: block;
            }
            @media print {
                body, html {
                    margin: 0 !important;
                    padding: 0 !important;
                    background: #fff !important;
                }
                .kot-container {
                    margin: 0 !important;
                    padding: 2mm !important;
                    box-shadow: none !important;
                    background: #fff !important;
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
    <body style="font-family: monospace; margin: 0; padding: 10px 0; background: #fff; display: flex; flex-direction: column; align-items: center;">
        <!-- Top Action Bar (hidden on print) -->
        <div class="no-print" style="margin-bottom: 12px; display: flex; gap: 8px;">
            <button onclick="window.print()" style="padding: 7px 14px; background: #2563eb; color: #fff; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; font-size: 13px;">
                🖨️ Print
            </button>
            <button onclick="if (window.opener) { window.close(); } else { window.history.back(); }" style="padding: 7px 14px; background: #64748b; color: #fff; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; font-size: 13px;">
                ✕ Close
            </button>
        </div>
        <!-- KOT Container -->
        <div class="kot-container" style="width: 75mm; margin: 0 auto; box-sizing: border-box;">
            <!-- Header -->
            <div style="text-align: center; margin-bottom: 10px; border-bottom: 1px dashed #000; padding-bottom: 8px;">
                <?php require __DIR__ . "/company_logo.php"; ?>
                <div style="font-weight: bold; font-size: 16px; letter-spacing: 0.5px;"><?= $company["COMPANY_NAME"] ?></div>
                <div style="font-size: 10px; margin: 3px 0;"><?= $company["ADDRESS"] ?><?= !empty($company["CITY"]) ? "," : "" ?>  <?= $company["CITY"] ?></div>
                <div style="font-size: 10px; margin-bottom: 5px;">+91 9876543210</div>
                <div style="font-weight: bold; font-size: 14px;"><?= $station !== "" ? htmlspecialchars($station) . " " : "" ?><?= $cancelledMode ? "KOT CANCELLATION" : "KITCHEN ORDER TICKET" ?></div>
                <?php if ($cancelledMode) { ?>
                    <div style="font-size: 12px; font-weight: bold; margin-top: 4px;">DO NOT PREPARE / REMOVE ITEM</div>
                <?php } ?>
            </div>

            <!-- Order Meta Information -->
            <div style="font-size: 11px; margin-bottom: 10px; border-bottom: 1px dashed #000; padding-bottom: 8px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                    <div><strong>KOT#:</strong> <?= htmlspecialchars(isset($master["VCH_NO"]) ? $master["VCH_NO"] : "") ?></div>
                    <div><strong><?= $isRoomService ? "Room" : "Table" ?>:</strong> <?= htmlspecialchars($isRoomService ? (isset($hotelFoodOrder["ROOM_NUMBER"]) ? $hotelFoodOrder["ROOM_NUMBER"] : "-") : (isset($table["TABLE_NAME"]) ? $table["TABLE_NAME"] : "-")) ?></div>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                    <div><strong><?= $isRoomService ? "Guest" : "Waiter" ?>:</strong> <?= htmlspecialchars($isRoomService ? (isset($master["BUYER_NAME"]) ? $master["BUYER_NAME"] : "-") : (isset($waiter["NAME"]) ? $waiter["NAME"] : "-")) ?></div>
                    <div><strong>Mode:</strong> <?= htmlspecialchars($isRoomService ? "ROOM SERVICE" : $orderMode) ?></div>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                    <div><strong>Covers:</strong> <?= $guestCount > 0 ? $guestCount : "-" ?></div>
                    <div><strong>Station:</strong> <?= $station !== "" ? htmlspecialchars($station) : "ALL" ?></div>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <div><strong>Date:</strong> <?= date("d-m-Y", $master["LONGDATE"]) ?></div>
                    <div><strong>Time:</strong> <?= date("h:i a", $master["CREATE_ON"]) ?></div>
                </div>
                <?php if (!empty($master["BUYER_NAME"]) || !empty($master["BUYER_PHONE_NO"])) { ?>
                    <div style="margin-top: 4px;"><strong>Customer:</strong> <?= htmlspecialchars(trim($master["BUYER_NAME"] . " " . $master["BUYER_PHONE_NO"])) ?></div>
                <?php } ?>
                <?php if (!empty($master["DELIVERY_ADDRESS"])) { ?>
                    <div style="margin-top: 4px;"><strong>Address:</strong> <?= htmlspecialchars($master["DELIVERY_ADDRESS"]) ?></div>
                <?php } ?>
            </div>

            <!-- Station Summary -->
            <div style="font-size: 11px; margin-bottom: 8px; border-bottom: 1px dashed #000; padding-bottom: 6px;">
                <div style="font-weight: bold; margin-bottom: 3px;">Station Routing:</div>
                <?php foreach ($routeLabels as $routeKey => $routeLabel) { ?>
                    <?php if (!empty($routedItems[$routeKey])) { ?>
                        <div><?= htmlspecialchars($routeLabel) ?>: <?= count($routedItems[$routeKey]) ?> item(s)</div>
                    <?php } ?>
                <?php } ?>
            </div>

            <!-- Items Header -->
            <div style="display: flex; font-size: 12px; font-weight: bold; margin-bottom: 6px; border-bottom: 1px solid #000; padding-bottom: 4px;">
                <div style="width: 38px;">Qty</div>
                <div style="flex: 1;">Item</div>
            </div>

            <!-- Items -->
            <div style="font-size: 12px; margin-bottom: 10px;">
                <?php foreach ($items as $item) { ?>
                    <div style="display: flex; margin-bottom: 10px;">
                        <div style="width: 38px; font-weight: bold;"><?= $item["QNTY_BILLED"] ?>×</div>
                        <div style="flex: 1;">
                            <div style="font-weight: bold; margin-bottom: 3px;"><?= $cancelledMode ? "CANCEL - " : "" ?><?= htmlspecialchars($item["ITEM_NAME"]) ?></div>
                            <div style="font-size:10px; margin-bottom:3px;">Station: <?= htmlspecialchars($routeLabels[rms_kot_route_label($item)]) ?></div>
                            <?php if ($cancelledMode && !empty($item["CANCEL_REASON"])) { ?>
                                <div style="font-size:11px; margin-bottom:3px;"><strong>Reason:</strong> <?= htmlspecialchars($item["CANCEL_REASON"]) ?></div>
                            <?php } ?>
                            <div style="font-size:11px; margin-left:6px;">
                                <?php
                                if (!empty($item["DESCRIPTION"])) {
                                    $descriptions = preg_split('/\r\n|\r|\n|,\s*/', $item["DESCRIPTION"]);
                                    foreach ($descriptions as $description) {
                                        if (trim($description) === "") {
                                            continue;
                                        }
                                        ?>
                                        <div>• <?= htmlspecialchars($description) ?></div>
                                    <?php } ?>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <?php if ($needsPackingCheck) { ?>
                <div style="font-size: 12px; font-weight: bold; margin: 8px 0 6px; border-bottom: 1px solid #000; padding-bottom: 4px;">
                    PACKING CHECK
                </div>
                <div style="font-size: 12px; margin-bottom: 10px;">
                    <?php foreach ($items as $item) { ?>
                        <div style="display: flex; margin-bottom: 6px;">
                            <div style="width: 38px; font-weight: bold;"><?= $item["QNTY_BILLED"] ?>Ã—</div>
                            <div style="flex: 1;"><?= htmlspecialchars($item["ITEM_NAME"]) ?></div>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>

            <!-- Order Notes -->
            <div style="font-size: 11px; margin-bottom: 10px; border-top: 1px dashed #000; padding-top: 8px;">
                <div style="font-weight: bold;">Order Notes:</div>
                <div><?= $master["NOTES"] ?></div>
            </div>

            <!-- Footer -->
            <div style="text-align: center; font-size: 11px; border-top: 1px dashed #000; padding-top: 8px;">
                <div style="font-weight: bold;">— <?= $cancelledMode ? "CANCELLATION COPY" : "KITCHEN COPY" ?> —</div>
                <div>Reprint: No • Printed at: <?= date("h:i a") ?></div>
            </div>
        </div>
    </body>
</html>
