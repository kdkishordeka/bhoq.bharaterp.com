<?php
$reportConfig = array(
    "title" => "Customer & Feedback Reports",
    "summary" => "Customer rating analysis, food & service feedback, complaint tracking, open follow-ups, and customer sales history.",
    "cards" => array(
        array("label" => "Total Feedbacks", "key" => "TOTAL", "type" => "number"),
        array("label" => "Overall Rating", "key" => "AVG_RATING", "type" => "number"),
        array("label" => "Food Rating", "key" => "FOOD_AVG_RATING", "type" => "number"),
        array("label" => "Service Rating", "key" => "SERVICE_AVG_RATING", "type" => "number"),
        array("label" => "Ambience Rating", "key" => "AMBIENCE_AVG_RATING", "type" => "number"),
        array("label" => "Complaints", "key" => "COMPLAINT_COUNT", "type" => "number"),
        array("label" => "Open Follow-ups", "key" => "FOLLOW_UP_OPEN", "type" => "number"),
        array("label" => "Customer Dues", "key" => "OUTSTANDING_TOTAL", "type" => "money")
    ),
    "sections" => array(
        array("title" => "Customer Feedback Register", "summary" => "Customer star ratings, food/service/ambience breakdown, complaint notes and follow-up status.", "endpoint" => "customer_feedback_report", "rowsKey" => "RS", "columns" => array(
            array("label" => "Date", "key" => "CREATE_ON", "type" => "date"),
            array("label" => "Customer", "key" => "CUSTOMER_NAME"),
            array("label" => "Phone", "key" => "CUSTOMER_PHONE"),
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Waiter", "key" => "WAITER_NAME"),
            array("label" => "Overall", "key" => "RATING", "type" => "number", "class" => "text-end"),
            array("label" => "Food", "key" => "FOOD_RATING", "type" => "number", "class" => "text-end"),
            array("label" => "Service", "key" => "SERVICE_RATING", "type" => "number", "class" => "text-end"),
            array("label" => "Ambience", "key" => "AMBIENCE_RATING", "type" => "number", "class" => "text-end"),
            array("label" => "Type", "key" => "FEEDBACK_TYPE"),
            array("label" => "Feedback Note", "key" => "FEEDBACK_NOTE"),
            array("label" => "Follow-up Status", "key" => "FOLLOW_UP_STATUS")
        )),
        array("title" => "Customer Sales & Ledger Bills", "summary" => "Invoices generated for registered customers with outstanding due balances.", "endpoint" => "day_closing_report", "rowsKey" => "INVOICES", "columns" => array(
            array("label" => "Date", "key" => "LONGDATE", "type" => "date"),
            array("label" => "Invoice", "key" => "VCH_NO"),
            array("label" => "Customer", "key" => "CUSTOMER"),
            array("label" => "Phone", "key" => "PHONE"),
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Order Mode", "key" => "DELIVERY_MODE"),
            array("label" => "Sales Revenue", "key" => "GRAND_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Collection", "key" => "RECEIPT_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Due Balance", "key" => "OUTSTANDING_BALANCE", "type" => "money", "class" => "text-end"),
            array("label" => "Status", "key" => "PAYMENT_STATUS")
        ))
    )
);
require __DIR__ . "/category_common.php";
