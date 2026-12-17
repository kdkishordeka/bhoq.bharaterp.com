<?php
$reportConfig = array(
    "title" => "Audit & Risk Management Reports",
    "summary" => "Price overrides, below-cost selling, cancelled items log, KOT/bill reprint audit, void bills, and accounting reconciliation.",
    "cards" => array(
        array("label" => "Total Discounts", "key" => "DISCOUNT_TOTAL", "type" => "money"),
        array("label" => "Cancelled KOT Items", "key" => "CANCELLED_ITEM_COUNT", "type" => "number"),
        array("label" => "Void Bills Total", "key" => "VOID_BILL_COUNT", "type" => "number"),
        array("label" => "Below Cost Overrides", "key" => "BELOW_COST_COUNT", "type" => "number"),
        array("label" => "High Risk Price Changes", "key" => "HIGH_RISK_COUNT", "type" => "number"),
        array("label" => "Reprint Audit Count", "key" => "REPRINT_COUNT", "type" => "number")
    ),
    "sections" => array(
        array("title" => "Price Override & Margin Risk Audit", "summary" => "Manual rate modifications, discount variances, and below-cost sales.", "endpoint" => "price_override_report", "rowsKey" => "RS", "columns" => array(
            array("label" => "Date", "key" => "LONGDATE", "type" => "date"),
            array("label" => "Invoice No", "key" => "VCH_NO"),
            array("label" => "Item Name", "key" => "ITEM_NAME"),
            array("label" => "Qty", "key" => "QNTY_BILLED", "type" => "number", "class" => "text-end"),
            array("label" => "Master Price", "key" => "ORIGINAL_PRICE", "type" => "money", "class" => "text-end"),
            array("label" => "Sold Price", "key" => "SOLD_PRICE", "type" => "money", "class" => "text-end"),
            array("label" => "Cost Price", "key" => "COST_PRICE", "type" => "money", "class" => "text-end"),
            array("label" => "Risk Status", "key" => "RISK")
        )),
        array("title" => "Cancelled KOT Items Audit", "summary" => "Audit log of order items removed or cancelled post-KOT printing.", "endpoint" => "restaurant_report", "rowsKey" => "CANCELLATIONS", "columns" => array(
            array("label" => "Date Time", "key" => "CANCELLED_ON", "type" => "date"),
            array("label" => "KOT No", "key" => "VCH_NO"),
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Item Name", "key" => "ITEM_NAME"),
            array("label" => "Qty", "key" => "QNTY_BILLED", "type" => "number", "class" => "text-end"),
            array("label" => "Unit", "key" => "UNIT"),
            array("label" => "Amount", "key" => "TOTAL_AMOUNT", "type" => "money", "class" => "text-end"),
            array("label" => "Cancel Reason", "key" => "CANCEL_REASON"),
            array("label" => "Cancelled By", "key" => "CANCELLED_BY_NAME")
        )),
        array("title" => "Print & Reprint Audit Log", "summary" => "Tracking bill & KOT print actions, reprints, duplicate copies, and reasons.", "endpoint" => "print_audit_report", "rowsKey" => "RS", "columns" => array(
            array("label" => "Printed Date", "key" => "CREATE_ON", "type" => "date"),
            array("label" => "Document No", "key" => "DOC_NO"),
            array("label" => "Doc Type", "key" => "DOC_TYPE"),
            array("label" => "Print Action", "key" => "ACTION_TYPE"),
            array("label" => "Print Reason", "key" => "REASON"),
            array("label" => "Print Count", "key" => "PRINT_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Printed By", "key" => "PRINTED_BY_NAME")
        )),
        array("title" => "Print Queue Health", "summary" => "Pending and failed device jobs with terminal, attempt, lease, and retry context.", "endpoint" => "print_jobs_pending", "rowsKey" => "RS", "columns" => array(
            array("label" => "Job", "key" => "ID", "type" => "number"),
            array("label" => "Doc Type", "key" => "DOC_TYPE"),
            array("label" => "Station", "key" => "STATION_CODE"),
            array("label" => "Terminal", "key" => "TERMINAL_ID"),
            array("label" => "Status", "key" => "STATUS"),
            array("label" => "Attempts", "key" => "ATTEMPT_COUNT", "type" => "number", "class" => "text-end"),
            array("label" => "Last Error", "key" => "LAST_ERROR"),
            array("label" => "Next Attempt", "key" => "NEXT_ATTEMPT_ON", "type" => "date")
        )),
        array("title" => "Void Invoices Audit", "summary" => "Invoices voided in full with cancellation reason and manager sign-off.", "endpoint" => "day_closing_report", "rowsKey" => "VOIDED_BILLS", "columns" => array(
            array("label" => "Invoice No", "key" => "VCH_NO"),
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Bill Amount", "key" => "GRAND_TOTAL", "type" => "money", "class" => "text-end"),
            array("label" => "Cancel Reason", "key" => "CANCEL_REASON"),
            array("label" => "Approved By", "key" => "VOID_APPROVED_NAME")
        )),
        array("title" => "Refund & Return Audit", "summary" => "Full and item-level refunds recorded in the refund ledger.", "endpoint" => "day_closing_report", "rowsKey" => "REFUND_TRANSACTIONS", "columns" => array(
            array("label" => "Invoice", "key" => "VCH_NO"),
            array("label" => "Status", "key" => "VCH_STATUS"),
            array("label" => "Refund Amount", "key" => "REFUND_AMOUNT", "type" => "money", "class" => "text-end"),
            array("label" => "Type", "key" => "REFUND_TYPE"),
            array("label" => "Refund Mode", "key" => "REFUND_MODE"),
            array("label" => "Reference", "key" => "REFUND_REFERENCE"),
            array("label" => "Accounting Voucher", "key" => "ACCOUNTING_VOUCHER_NO"),
            array("label" => "Accounting Status", "key" => "ACCOUNTING_STATUS"),
            array("label" => "Refunded On", "key" => "REFUNDED_ON", "type" => "date")
        )),
        array("title" => "Sale, Stock & Ledger Reconciliation", "summary" => "Cross-verification of KOT, Sales Invoice, Inventory Stock movements, and Accounting Ledger entries.", "endpoint" => "sale_inventory_account_reconciliation", "rowsKey" => "RS", "columns" => array(
            array("label" => "Invoice No", "key" => "VCH_NO"),
            array("label" => "Table", "key" => "TABLE_NAME"),
            array("label" => "Reconciliation Status", "key" => "STATUS"),
            array("label" => "Identified Issues", "key" => "ISSUES"),
            array("label" => "Invoice Amount", "key" => "GRAND_TOTAL", "type" => "money", "class" => "text-end")
        ))
    )
);
require __DIR__ . "/category_common.php";
