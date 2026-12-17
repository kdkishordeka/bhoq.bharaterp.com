<?php
$reportConfig = array(
    "title" => "Kitchen & Preparation Performance Reports",
    "summary" => "KOT preparation speed, kitchen station delays, bottleneck analysis, and cancelled order items.",
    "cards" => array(
        array("label" => "Total KOTs", "key" => "KOT_COUNT", "type" => "number"),
        array("label" => "Avg Preparation Delay", "key" => "AVG_KOT_TO_BILL_MINUTES", "type" => "number"),
        array("label" => "Late KOTs (>15m)", "key" => "LATE_KOT_COUNT", "type" => "number"),
        array("label" => "Cancelled KOT Items", "key" => "CANCELLED_ITEM_COUNT", "type" => "number")
    ),
    "sections" => array(
        array("title" => "KOT Preparation Delay", "summary" => "Tracking delay from KOT placement to billing/service.", "endpoint" => "restaurant_report", "rowsKey" => "KOT_DELAY", "columns" => array(
            array("label" => "KOT No", "key" => "KOT_NO"),
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Item Count", "key" => "ITEM_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Delay Minutes", "key" => "DELAY_MINUTES", "type" => "number", "class" => "text-end"),
            array("label" => "KOT Amount", "key" => "AMOUNT", "type" => "money", "class" => "text-end")
        )),
        array("title" => "Kitchen Station Performance", "summary" => "Average preparation speed and late order counts by kitchen station.", "endpoint" => "advanced_restaurant_report", "rowsKey" => "STATION_DELAY", "columns" => array(
            array("label" => "Kitchen Station", "key" => "KITCHEN_STATION"),
            array("label" => "Total KOTs", "key" => "KOT_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Avg Prep Min", "key" => "AVG_MINUTES", "type" => "number", "class" => "text-end"),
            array("label" => "Late Orders", "key" => "LATE_COUNT", "type" => "number", "class" => "text-end")
        )),
        array("title" => "Cancelled KOT Items Log", "summary" => "Items cancelled after KOT dispatch with reasons.", "endpoint" => "restaurant_report", "rowsKey" => "CANCELLATIONS", "columns" => array(
            array("label" => "Date Time", "key" => "CANCELLED_ON", "type" => "date"),
            array("label" => "KOT No", "key" => "VCH_NO"),
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Item Name", "key" => "ITEM_NAME"),
            array("label" => "Qty", "key" => "QNTY_BILLED", "type" => "number", "class" => "text-end"),
            array("label" => "Unit", "key" => "UNIT"),
            array("label" => "Amount", "key" => "TOTAL_AMOUNT", "type" => "money", "class" => "text-end"),
            array("label" => "Cancel Reason", "key" => "CANCEL_REASON"),
            array("label" => "Cancelled By", "key" => "CANCELLED_BY_NAME")
        ))
    )
);
require __DIR__ . "/category_common.php";
