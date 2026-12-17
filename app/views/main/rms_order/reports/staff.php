<?php
$reportConfig = array(
    "title" => "Waiter & Staff Performance Reports",
    "summary" => "Sales performance by waiter/captain, KOT counts, billed vs unbilled orders, tips collected, and discounts applied.",
    "cards" => array(
        array("label" => "Sales Revenue", "key" => "SALE_TOTAL", "type" => "money"),
        array("label" => "KOTs Created", "key" => "KOT_COUNT", "type" => "number"),
        array("label" => "Invoices Generated", "key" => "INVOICE_COUNT", "type" => "number"),
        array("label" => "Tips Collected", "key" => "TIP_TOTAL", "type" => "money"),
        array("label" => "Discounts Granted", "key" => "DISCOUNT_TOTAL", "type" => "money"),
        array("label" => "Service Charge Total", "key" => "SERVICE_CHARGE_TOTAL", "type" => "money")
    ),
    "sections" => array(
        array("title" => "Waiter Sales & Service Audit", "summary" => "Detailed order volume, revenue generated, tips, and discounts by staff member.", "endpoint" => "waiter_report", "rowsKey" => "RS", "columns" => array(
            array("label" => "Waiter Name", "key" => "WAITER_NAME"),
            array("label" => "KOTs Created", "key" => "KOT_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Billed KOTs", "key" => "BILLED_KOT_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Unbilled KOTs", "key" => "UNBILLED_KOT_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Cancelled KOTs", "key" => "CANCELLED_KOT_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Invoices", "key" => "INVOICE_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Items Served", "key" => "ITEM_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Running Order Total", "key" => "RUNNING_ORDER_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Sales Revenue", "key" => "SALE_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Discounts", "key" => "DISCOUNT_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Tips", "key" => "TIP_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Service Charge", "key" => "SERVICE_CHARGE_TOTAL", "type" => "money", "class" => "text-end")
        ))
    )
);
require __DIR__ . "/category_common.php";
