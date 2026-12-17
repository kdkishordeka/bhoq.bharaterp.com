<?php
$reportConfig = array(
    "title" => "Inventory, Recipe & Wastage Reports",
    "summary" => "Stock consumption tracking, raw ingredient usage, stock wastage entries, and purchase reorder suggestions.",
    "cards" => array(
        array("label" => "Menu Items Sold", "key" => "MENU_ITEM_COUNT", "type" => "number"),
        array("label" => "Ingredients Consumed", "key" => "INGREDIENT_ROW_COUNT", "type" => "number"),
        array("label" => "Consumed Cost", "key" => "CONSUMED_AMOUNT", "type" => "money"),
        array("label" => "Wastage Cost Total", "key" => "WASTAGE_AMOUNT", "type" => "money"),
        array("label" => "Stock Shortage Risks", "key" => "SHORTAGE_RISK_COUNT", "type" => "number"),
        array("label" => "Items Missing Recipe", "key" => "NO_RECIPE_COUNT", "type" => "number")
    ),
    "sections" => array(
        array("title" => "Menu Item Sales Consumption", "summary" => "Menu item sales matched with recipe costs and profitability.", "endpoint" => "get_stock_consumption_report", "rowsKey" => "MENU_ITEMS", "columns" => array(
            array("label" => "Menu Item", "key" => "ITEM_NAME"),
            array("label" => "Unit", "key" => "UNIT"),
            array("label" => "Sold Qty", "key" => "SOLD_QNTY", "type" => "number", "class" => "text-end"),
            array("label" => "Sales Revenue", "key" => "SALE_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Recipe Consumed Cost", "key" => "RECIPE_CONSUMED_COST", "type" => "money", "class" => "text-end"),
            array("label" => "Estimated Profit", "key" => "EST_PROFIT", "type" => "money", "class" => "text-end"),
            array("label" => "Recipe Status", "key" => "RISK")
        )),
        array("title" => "Raw Ingredient Usage", "summary" => "Raw ingredient consumption breakdown based on BOM recipes.", "endpoint" => "get_stock_consumption_report", "rowsKey" => "INGREDIENTS", "columns" => array(
            array("label" => "Finished Dish", "key" => "FINISHED_ITEM_NAME"),
            array("label" => "Raw Ingredient", "key" => "RAW_ITEM_NAME"),
            array("label" => "Unit", "key" => "UNIT"),
            array("label" => "Consumed Qty", "key" => "CONSUMED_QNTY", "type" => "number", "class" => "text-end"),
            array("label" => "Consumed Cost", "key" => "CONSUMED_AMOUNT", "type" => "money", "class" => "text-end"),
            array("label" => "Available Stock", "key" => "AVAILABLE_QNTY", "type" => "number", "class" => "text-end"),
            array("label" => "Stock Risk", "key" => "RISK")
        )),
        array("title" => "Stock Wastage & Spoilage Log", "summary" => "Kitchen wastage entries due to damage, expiry, or preparation loss.", "endpoint" => "get_stock_consumption_report", "rowsKey" => "WASTAGE", "columns" => array(
            array("label" => "Item Name", "key" => "ITEM_NAME"),
            array("label" => "Unit", "key" => "UNIT"),
            array("label" => "Reason Category", "key" => "REASON_TYPE"),
            array("label" => "Wastage Qty", "key" => "WASTAGE_QNTY", "type" => "number", "class" => "text-end"),
            array("label" => "Total Cost Value", "key" => "WASTAGE_AMOUNT", "type" => "money", "class" => "text-end"),
            array("label" => "Entry Count", "key" => "ENTRY_COUNT", "type" => "number", "class" => "text-end")
        )),
        array("title" => "Purchase Reorder Planning", "summary" => "Suggested raw ingredient purchase reorders based on stock levels and demand.", "endpoint" => "get_purchase_reorder_suggestions", "rowsKey" => "RS", "columns" => array(
            array("label" => "Raw Ingredient", "key" => "RAW_ITEM_NAME"),
            array("label" => "Available Stock", "key" => "AVAILABLE_QNTY", "type" => "number", "class" => "text-end"),
            array("label" => "Suggested Reorder Qty", "key" => "SUGGESTED_QNTY", "type" => "number", "class" => "text-end"),
            array("label" => "Estimated Purchase Cost", "key" => "ESTIMATED_VALUE", "type" => "money", "class" => "text-end"),
            array("label" => "Reorder Status", "key" => "STATUS")
        ))
    )
);
require __DIR__ . "/category_common.php";
