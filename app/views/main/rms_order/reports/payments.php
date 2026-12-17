<?php
$reportConfig = array(
    "title" => "Payment & Due Balance Reports",
    "summary" => "Collection summary by payment mode, cash drawer balance, unpaid credit bills, and cash expenses.",
    "cards" => array(
        array("label" => "Total Collection", "key" => "RECEIPT_TOTAL", "type" => "money"),
        array("label" => "Cash Received", "key" => "CASH_TOTAL", "type" => "money"),
        array("label" => "Bank / Card / UPI", "key" => "BANK_TOTAL", "type" => "money"),
        array("label" => "Wallet / Gift Card", "key" => "GIFT_CARD_TOTAL", "type" => "money"),
        array("label" => "Outstanding Due", "key" => "OUTSTANDING_TOTAL", "type" => "money"),
        array("label" => "Net Cash Drawer", "key" => "NET_CASH_TOTAL", "type" => "money"),
        array("label" => "Cash Expenses", "key" => "EXPENSE_TOTAL", "type" => "money"),
        array("label" => "Refunds", "key" => "REFUND_BILL_TOTAL", "type" => "money"),
        array("label" => "Refund Cash", "key" => "REFUND_CASH_TOTAL", "type" => "money")
    ),
    "sections" => array(
        array("title" => "Payment Mode Collection Breakdown", "summary" => "Total receipts grouped by Cash, Card/UPI, and Wallets.", "endpoint" => "day_closing_report", "rowsKey" => "PAYMENT_MODES", "columns" => array(
            array("label" => "Payment Method", "key" => "MODE"),
            array("label" => "Total Collection", "key" => "AMOUNT", "type" => "money", "class" => "text-end")
        )),
        array("title" => "Refund Payment Mode Breakdown", "summary" => "Money returned grouped by refund payment mode.", "endpoint" => "day_closing_report", "rowsKey" => "REFUND_PAYMENT_MODES", "columns" => array(
            array("label" => "Refund Method", "key" => "MODE"),
            array("label" => "Total Refunded", "key" => "AMOUNT", "type" => "money", "class" => "text-end")
        )),
        array("title" => "Customer Outstanding Dues", "summary" => "Invoices with unpaid or partial outstanding balance.", "endpoint" => "day_closing_report", "rowsKey" => "INVOICES", "columns" => array(
            array("label" => "Date", "key" => "LONGDATE", "type" => "date"),
            array("label" => "Invoice No", "key" => "VCH_NO"),
            array("label" => "Customer Name", "key" => "CUSTOMER"),
            array("label" => "Phone Number", "key" => "PHONE"),
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Bill Amount", "key" => "GRAND_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Paid Amount", "key" => "RECEIPT_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Outstanding Due", "key" => "OUTSTANDING_BALANCE", "type" => "money", "class" => "text-end"),
            array("label" => "Payment Status", "key" => "PAYMENT_STATUS")
        )),
        array("title" => "Cash Drawer Expenses Outflow", "summary" => "Petty cash expenses deducted from daily cash drawer collection.", "endpoint" => "day_closing_report", "rowsKey" => "EXPENSES", "columns" => array(
            array("label" => "Expense Date", "key" => "EXPENSE_DATE"),
            array("label" => "Expense Head", "key" => "EXPENSE_HEAD"),
            array("label" => "Payment Mode", "key" => "PAYMENT_MODE"),
            array("label" => "Amount Paid", "key" => "AMOUNT", "type" => "money", "class" => "text-end"),
            array("label" => "Notes / Particulars", "key" => "NOTES")
        ))
    )
);
require __DIR__ . "/category_common.php";
