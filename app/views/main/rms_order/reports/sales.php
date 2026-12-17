<?php
$reportConfig = array(
    "title" => "Sales & Performance Reports",
    "summary" => "Comprehensive sales revenue, order modes, peak hours, category performance and collections.",
    "cards" => array(
        array("label" => "Gross Sales", "key" => "SALE_TOTAL", "type" => "money"),
        array("label" => "Invoices", "key" => "INVOICE_COUNT", "type" => "number"),
        array("label" => "Collection", "key" => "RECEIPT_TOTAL", "type" => "money"),
        array("label" => "Outstanding Due", "key" => "OUTSTANDING_TOTAL", "type" => "money"),
        array("label" => "Discount", "key" => "DISCOUNT_TOTAL", "type" => "money"),
        array("label" => "Tax Collected", "key" => "TAX_TOTAL", "type" => "money"),
        array("label" => "Total Covers", "key" => "GUEST_COUNT", "type" => "number"),
        array("label" => "Avg / Cover", "key" => "AVG_BILL_PER_COVER", "type" => "money")
    ),
    "sections" => array(
        array("title" => "Invoice Sales Register", "summary" => "Complete list of bills generated in the selected period.", "endpoint" => "day_closing_report", "rowsKey" => "INVOICES", "columns" => array(
            array("label" => "Date", "key" => "LONGDATE", "type" => "date"),
            array("label" => "Invoice", "key" => "VCH_NO"),
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Order Mode", "key" => "DELIVERY_MODE"),
            array("label" => "Customer", "key" => "CUSTOMER"),
            array("label" => "Items", "key" => "ITEM_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Covers", "key" => "GUEST_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Discount", "key" => "DISCOUNT_AMOUNT", "type" => "money", "class" => "text-end"),
            array("label" => "Tax", "key" => "TAX_AMOUNT", "type" => "money", "class" => "text-end"),
            array("label" => "Grand Total", "key" => "GRAND_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Paid", "key" => "RECEIPT_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Due", "key" => "OUTSTANDING_BALANCE", "type" => "money", "class" => "text-end"),
            array("label" => "Status", "key" => "PAYMENT_STATUS")
        )),
        array("title" => "Order Mode Sales", "summary" => "Revenue breakdown by Dine-in, Takeaway, Delivery, and Aggregators.", "endpoint" => "day_closing_report", "rowsKey" => "DELIVERY_MODES", "columns" => array(
            array("label" => "Order Mode", "key" => "MODE"),
            array("label" => "Bills Count", "key" => "INVOICE_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Sales Revenue", "key" => "SALE_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Collection", "key" => "RECEIPT_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Outstanding Due", "key" => "OUTSTANDING_TOTAL", "type" => "money", "class" => "text-end")
        )),
        array("title" => "Hourly Peak Sales", "summary" => "Hourly distribution of orders, items sold, and revenue.", "endpoint" => "advanced_restaurant_report", "rowsKey" => "HOURLY_SALES", "columns" => array(
            array("label" => "Hour Window", "key" => "HOUR_LABEL"),
            array("label" => "Invoices", "key" => "INVOICE_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Items Sold", "key" => "ITEM_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Sales Total", "key" => "SALE_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Collection", "key" => "RECEIPT_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Avg Bill", "key" => "AVG_BILL", "type" => "money", "class" => "text-end")
        )),
        array("title" => "Category Sales Summary", "summary" => "Sales volume and profit contribution by food & beverage category.", "endpoint" => "advanced_restaurant_report", "rowsKey" => "CATEGORY_PERFORMANCE", "columns" => array(
            array("label" => "Category Name", "key" => "CATEGORY_NAME"),
            array("label" => "Qty Sold", "key" => "QNTY", "type" => "number", "class" => "text-end"),
            array("label" => "Bills Count", "key" => "BILL_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Sales Total", "key" => "SALE_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Est Profit", "key" => "PROFIT_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Margin %", "key" => "MARGIN_PERCENT", "type" => "number", "class" => "text-end")
        )),
        array("title" => "Payment Mode Collection", "summary" => "Payment breakdown by Cash, Card / UPI, and Wallets.", "endpoint" => "day_closing_report", "rowsKey" => "PAYMENT_MODES", "columns" => array(
            array("label" => "Payment Method", "key" => "MODE"),
            array("label" => "Collection Amount", "key" => "AMOUNT", "type" => "money", "class" => "text-end")
        ))
    )
);
require __DIR__ . "/category_common.php";
