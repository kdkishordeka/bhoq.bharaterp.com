<?php
$reportConfig = array(
    "title" => "Item, Category & Profit Reports",
    "summary" => "Menu item velocity, category margins, recipe cost analysis, and consumption tracking.",
    "cards" => array(
        array("label" => "Sales Revenue", "key" => "SALE_TOTAL", "type" => "money"),
        array("label" => "Total Profit", "key" => "PROFIT_TOTAL", "type" => "money"),
        array("label" => "Menu Items Sold", "key" => "ITEM_COUNT", "type" => "number"),
        array("label" => "Total Qty Sold", "key" => "SOLD_QNTY", "type" => "number"),
        array("label" => "Recipe Cost Total", "key" => "CONSUMED_AMOUNT", "type" => "money"),
        array("label" => "Low Margin Items", "key" => "LOW_MARGIN_COUNT", "type" => "number")
    ),
    "sections" => array(
        array("title" => "Item Sales & Profitability", "summary" => "Menu item sales volume, cost price, net profit, and margin percentage.", "endpoint" => "advanced_restaurant_report", "rowsKey" => "ITEM_PERFORMANCE", "columns" => array(
            array("label" => "Item Name", "key" => "ITEM_NAME"),
            array("label" => "Unit", "key" => "UNIT"),
            array("label" => "Bills Count", "key" => "BILL_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Qty Sold", "key" => "QNTY", "type" => "number", "class" => "text-end"),
            array("label" => "Sales Revenue", "key" => "SALE_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Estimated Cost", "key" => "COST_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Gross Profit", "key" => "PROFIT_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Margin %", "key" => "MARGIN_PERCENT", "type" => "number", "class" => "text-end")
        )),
        array("title" => "Category Profitability", "summary" => "Sales revenue, raw cost, and gross profit by item category.", "endpoint" => "advanced_restaurant_report", "rowsKey" => "CATEGORY_PERFORMANCE", "columns" => array(
            array("label" => "Category", "key" => "CATEGORY_NAME"),
            array("label" => "Qty Sold", "key" => "QNTY", "type" => "number", "class" => "text-end"),
            array("label" => "Bills Count", "key" => "BILL_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Sales Revenue", "key" => "SALE_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Estimated Cost", "key" => "COST_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Gross Profit", "key" => "PROFIT_TOTAL", "type" => "money", "class" => "text-end")
        )),
        array("title" => "Recipe Profit Margin", "summary" => "BOM recipe cost versus selling price and target margin.", "endpoint" => "get_recipe_profit_report", "rowsKey" => "RS", "columns" => array(
            array("label" => "Finished Item", "key" => "FINISHED_ITEM_NAME"),
            array("label" => "Sale Price", "key" => "SALE_PRICE", "type" => "money", "class" => "text-end"),
            array("label" => "Recipe Cost", "key" => "COST_PER_UNIT", "type" => "money", "class" => "text-end"),
            array("label" => "Unit Profit", "key" => "PROFIT", "type" => "money", "class" => "text-end"),
            array("label" => "Margin %", "key" => "MARGIN_PERCENT", "type" => "number", "class" => "text-end")
        )),
        array("title" => "Menu Consumption & Recipe Risk", "summary" => "Menu item sales consumption matched against raw stock availability.", "endpoint" => "get_stock_consumption_report", "rowsKey" => "MENU_ITEMS", "columns" => array(
            array("label" => "Menu Item", "key" => "ITEM_NAME"),
            array("label" => "Sold Qty", "key" => "SOLD_QNTY", "type" => "number", "class" => "text-end"),
            array("label" => "Sales Revenue", "key" => "SALE_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Recipe Cost", "key" => "RECIPE_CONSUMED_COST", "type" => "money", "class" => "text-end"),
            array("label" => "Estimated Profit", "key" => "EST_PROFIT", "type" => "money", "class" => "text-end"),
            array("label" => "Recipe Risk", "key" => "RISK")
        ))
    )
);
require __DIR__ . "/category_common.php";
