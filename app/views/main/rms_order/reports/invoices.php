<?php

$reportConfig = array(
    "title" => "Invoice & Billing Register Reports",
    "summary" => "Comprehensive register of generated invoices, customer billing details, payment status, discounts, and taxes.",
    "cards" => array(
        array("label" => "Gross Sales Revenue", "key" => "SALE_TOTAL", "type" => "money"),
        array("label" => "Total Invoices", "key" => "INVOICE_COUNT", "type" => "number"),
        array("label" => "Collection Received", "key" => "RECEIPT_TOTAL", "type" => "money"),
        array("label" => "Outstanding Due", "key" => "OUTSTANDING_TOTAL", "type" => "money"),
        array("label" => "Discounts Granted", "key" => "DISCOUNT_TOTAL", "type" => "money"),
        array("label" => "Tax Amount Total", "key" => "TAX_TOTAL", "type" => "money")
    ),
    "sections" => array(
        array("title" => "Invoice Master Register", "summary" => "Full list of bills generated with breakdown of discount, tax, collection, and due balance.", "endpoint" => "day_closing_report", "rowsKey" => "INVOICES", "columns" => array(
            array("label" => "Date", "key" => "LONGDATE", "type" => "date"),
            array("label" => "Invoice No", "key" => "VCH_NO"),
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Order Mode", "key" => "DELIVERY_MODE"),
            array("label" => "Customer", "key" => "CUSTOMER"),
            array("label" => "Phone", "key" => "PHONE"),
            array("label" => "Items", "key" => "ITEM_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Covers", "key" => "GUEST_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Discount", "key" => "DISCOUNT_AMOUNT", "type" => "money", "class" => "text-end"),
            array("label" => "Tax", "key" => "TAX_AMOUNT", "type" => "money", "class" => "text-end"),
            array("label" => "Grand Total", "key" => "GRAND_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Receipt", "key" => "RECEIPT_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Due", "key" => "OUTSTANDING_BALANCE", "type" => "money", "class" => "text-end"),
            array("label" => "Status", "key" => "PAYMENT_STATUS"),
            array("label" => "Created By", "key" => "CREATE_BY_NAME")
        )),
        array("title" => "Order Mode Invoice Breakdown", "summary" => "Bill count and revenue split by order delivery mode.", "endpoint" => "day_closing_report", "rowsKey" => "DELIVERY_MODES", "columns" => array(
            array("label" => "Order Mode", "key" => "MODE"),
            array("label" => "Invoice Count", "key" => "INVOICE_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Sales Revenue", "key" => "SALE_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Collection", "key" => "RECEIPT_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Outstanding Due", "key" => "OUTSTANDING_TOTAL", "type" => "money", "class" => "text-end")
        ))
    )
);
require __DIR__ . "/category_common.php";
