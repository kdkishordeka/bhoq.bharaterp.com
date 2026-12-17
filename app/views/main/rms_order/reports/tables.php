<?php
$reportConfig = array(
    "title" => "Table & Floor Performance Reports",
    "summary" => "Table sales performance, seating capacity utilization, turnover velocity, active occupancy, and running bills.",
    "cards" => array(
        array("label" => "Total Active Tables", "key" => "TABLE_COUNT", "type" => "number"),
        array("label" => "Total Guest Covers", "key" => "GUEST_COUNT", "type" => "number"),
        array("label" => "Table Sales Revenue", "key" => "SALE_TOTAL", "type" => "money"),
        array("label" => "Avg Spend / Cover", "key" => "AVG_BILL_PER_COVER", "type" => "money"),
        array("label" => "Currently Occupied", "key" => "OPEN_TABLE_COUNT", "type" => "number"),
        array("label" => "Running Order Total", "key" => "RUNNING_ORDER_TOTAL", "type" => "money")
    ),
    "sections" => array(
        array("title" => "Table Performance Register", "summary" => "KOT counts, generated bills, covers served, total revenue, and average service time per table.", "endpoint" => "restaurant_report", "rowsKey" => "TABLES", "columns" => array(
            array("label" => "Table Name", "key" => "TABLE_NAME"),
            array("label" => "Floor Section", "key" => "SECTION"),
            array("label" => "KOTs Placed", "key" => "KOT_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Invoices", "key" => "INVOICE_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Covers Served", "key" => "GUEST_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Sales Revenue", "key" => "SALE_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Running Amount", "key" => "RUNNING_ORDER_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Avg / Cover", "key" => "AVG_BILL_PER_COVER", "type" => "money", "class" => "text-end"),
            array("label" => "Avg Turnaround Min", "key" => "AVG_TURNOVER_MINUTES", "type" => "number", "class" => "text-end")
        )),
        array("title" => "Active Occupied Tables", "summary" => "Tables currently seated or awaiting billing.", "endpoint" => "day_closing_report", "rowsKey" => "OPEN_TABLES", "columns" => array(
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Section", "key" => "SECTION"),
            array("label" => "Status", "key" => "STATUS"),
            array("label" => "Current Guests", "key" => "GUEST_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Order ID", "key" => "CURRENT_ORDER_ID"),
            array("label" => "Running Amount", "key" => "BILLING_AMOUNT", "type" => "money", "class" => "text-end")
        ))
    )
);
require __DIR__ . "/category_common.php";
