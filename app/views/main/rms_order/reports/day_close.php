<?php
$reportConfig = array(
    "title" => "Day Closing & Cash Settlement Reports",
    "summary" => "Day close reconciliation, cash drawer balance, open orders, occupied tables, expenses and void bills.",
    "cards" => array(
        array("label" => "Sales Revenue", "key" => "SALE_TOTAL", "type" => "money"),
        array("label" => "Total Collection", "key" => "RECEIPT_TOTAL", "type" => "money"),
        array("label" => "Net Cash Drawer", "key" => "NET_CASH_TOTAL", "type" => "money"),
        array("label" => "Cash Expenses", "key" => "EXPENSE_TOTAL", "type" => "money"),
        array("label" => "Open KOTs", "key" => "OPEN_KOT_COUNT", "type" => "number"),
        array("label" => "Open Tables", "key" => "OPEN_TABLE_COUNT", "type" => "number"),
        array("label" => "Outstanding Due", "key" => "OUTSTANDING_TOTAL", "type" => "money"),
        array("label" => "Void Bills", "key" => "VOID_BILL_COUNT", "type" => "number"),
        array("label" => "Refunds", "key" => "REFUND_BILL_TOTAL", "type" => "money"),
        array("label" => "Refund Cash", "key" => "REFUND_CASH_TOTAL", "type" => "money")
    ),
    "sections" => array(
        array("title" => "Unbilled Open KOTs", "summary" => "Orders placed in kitchen/bar that are not yet billed.", "endpoint" => "day_closing_report", "rowsKey" => "OPEN_KOTS", "columns" => array(
            array("label" => "KOT No", "key" => "VCH_NO"),
            array("label" => "Date Time", "key" => "LONGDATE", "type" => "date"),
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Waiter", "key" => "WAITER_NAME"),
            array("label" => "Items", "key" => "ITEM_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Running Amount", "key" => "GRAND_TOTAL", "type" => "money", "class" => "text-end")
        )),
        array("title" => "Active Occupied Tables", "summary" => "Tables currently occupied, being served, or awaiting bill settlement.", "endpoint" => "day_closing_report", "rowsKey" => "OPEN_TABLES", "columns" => array(
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Section", "key" => "SECTION"),
            array("label" => "Status", "key" => "STATUS"),
            array("label" => "Guests", "key" => "GUEST_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Current Order ID", "key" => "CURRENT_ORDER_ID"),
            array("label" => "Running Amount", "key" => "BILLING_AMOUNT", "type" => "money", "class" => "text-end")
        )),
        array("title" => "Cash Expenses Outflow", "summary" => "Cash drawer expenses and payout records.", "endpoint" => "day_closing_report", "rowsKey" => "EXPENSES", "columns" => array(
            array("label" => "Date", "key" => "EXPENSE_DATE"),
            array("label" => "Expense Head", "key" => "EXPENSE_HEAD"),
            array("label" => "Payment Mode", "key" => "PAYMENT_MODE"),
            array("label" => "Amount", "key" => "AMOUNT", "type" => "money", "class" => "text-end"),
            array("label" => "Notes", "key" => "NOTES")
        )),
        array("title" => "Void & Cancelled Bills Audit", "summary" => "Invoices voided or cancelled with manager approval.", "endpoint" => "day_closing_report", "rowsKey" => "VOIDED_BILLS", "columns" => array(
            array("label" => "Invoice", "key" => "VCH_NO"),
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Bill Amount", "key" => "GRAND_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Cancel Reason", "key" => "CANCEL_REASON"),
            array("label" => "Approved By", "key" => "VOID_APPROVED_NAME")
        )),
        array("title" => "Refund & Return Audit", "summary" => "Full and item-level refunds with payment reference and approval context.", "endpoint" => "day_closing_report", "rowsKey" => "REFUND_TRANSACTIONS", "columns" => array(
            array("label" => "Invoice", "key" => "VCH_NO"),
            array("label" => "Status", "key" => "VCH_STATUS"),
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Refund Amount", "key" => "REFUND_AMOUNT", "type" => "money", "class" => "text-end"),
            array("label" => "Type", "key" => "REFUND_TYPE"),
            array("label" => "Mode", "key" => "REFUND_MODE"),
            array("label" => "Reference", "key" => "REFUND_REFERENCE"),
            array("label" => "Refunded On", "key" => "REFUNDED_ON", "type" => "date")
        )),
        array("title" => "Order Mode Summary", "summary" => "Dine-in, Takeaway, and Delivery settlement.", "endpoint" => "day_closing_report", "rowsKey" => "DELIVERY_MODES", "columns" => array(
            array("label" => "Order Mode", "key" => "MODE"),
            array("label" => "Invoices", "key" => "INVOICE_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Sales Revenue", "key" => "SALE_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Collection", "key" => "RECEIPT_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Outstanding Due", "key" => "OUTSTANDING_TOTAL", "type" => "money", "class" => "text-end")
        )),
        array("title" => "Payment Mode Summary", "summary" => "Collection totals by Cash, Card, UPI, and Wallets.", "endpoint" => "day_closing_report", "rowsKey" => "PAYMENT_MODES", "columns" => array(
            array("label" => "Payment Method", "key" => "MODE"),
            array("label" => "Amount Collected", "key" => "AMOUNT", "type" => "money", "class" => "text-end")
        )),
        array("title" => "Refund Payment Mode Summary", "summary" => "Refunds grouped by the payment mode used to return money.", "endpoint" => "day_closing_report", "rowsKey" => "REFUND_PAYMENT_MODES", "columns" => array(
            array("label" => "Refund Method", "key" => "MODE"),
            array("label" => "Amount Refunded", "key" => "AMOUNT", "type" => "money", "class" => "text-end")
        ))
    )
);
require __DIR__ . "/category_common.php";
