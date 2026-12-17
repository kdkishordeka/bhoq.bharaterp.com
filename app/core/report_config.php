<?php

class ReportConfig {

    private $database;

    public function __construct($database) {
        $this->database = $database;
    }

    private function get_report_config($key_name) {
        $db = new DbCompanyLoader($this->database);
        return $db->select(["*"], tableName::T_REPORT_CONFIG)
                        ->filter("REPORT_ID = ? AND IS_ACTIVE = ?", [$key_name, 1])
                        ->fetchRow();
    }

    public function fetchReportConfig($key_name) {
        return $this->get_report_config($key_name);
    }

    // Static method to check if a specific point in the report config is enabled
    public static function isRreportConfig($point, $report_config) {
        $resp = TRUE; // Default response is TRUE
        if ($report_config) {
            // Check if the specific point is set to 1 in the report config
            $resp = intval($report_config[$point]) === 1;
        }
        return $resp;
    }

    const PRODUCT_LIST = "PRODUCT_LIST";
    const CATEGORY_LIST = "CATEGORY_LIST";
    const UNIT_LIST = "UNIT_LIST";
    const BRAND_LIST = "BRAND_LIST";
    const TAX_LIST = "TAX_LIST";
    const MENUFACTURING_LIST = "MENUFACTURING_LIST";
    const COLOR_LIST = "COLOR_LIST";
    const CURRENT_STOCK = "CURRENT_STOCK";
    const BATCH_STOCK = "BATCH_STOCK";
    const CLOSING_STOCK = "CLOSING_STOCK";
    const STATEMENT = "STATEMENT";
    const BY_COMPANY = "BY_COMPANY";
    const BY_SELLER = "BY_SELLER";
    const DISTRIBUTOR_PURCHASE = "DISTRIBUTOR_PURCHASE";
    const NEAR_EXPIRY = "NEAR_EXPIRY";
    const EXPIRY_ITEM = "EXPIRY_ITEM";
    const STOCK_LIFE = "STOCK_LIFE";
    const ITEM_PROFIBALITY = "ITEM_PROFIBALITY";
    const BATCH_PURCHASE = "BATCH_PURCHASE";
    const MIN_LEVEL = "MIN_LEVEL";
    const MAX_LEVEL = "MAX_LEVEL";
    const HOLD_BAN = "HOLD_BAN";
    const DUMP_STOCK = "DUMP_STOCK";
    const RACK_SELF = "RACK_SELF";
    const MIN_MAX = "MIN_MAX";
    const MFG_EXP = "MFG_EXP";
    const GST_TAX_SUMMARY = "GST_TAX_SUMMARY";
    const GST_SALE = "GST_SALE";
    const HSN_SALE = "HSN_SALE";
    const GST_PURCHASE = "GST_PURCHASE";
    const HSN_PURCHASE = "HSN_PURCHASE";
    //Ledger config:
    const LEDGER_LIST = "LEDGER_LIST";
    const DEBTOR_CREDITOR = "DEBTOR_CREDITOR";
    const SUNDRY_DEBTORS = "SUNDRY_DEBTORS";
    const SUNDRY_CREDITORS = "SUNDRY_CREDITORS";
    const GROUP_SUMMARY = "GROUP_SUMMARY";
    const TRIAL_BALANCE = "TRIAL_BALANCE";
    const GROUP_TRIAL_BALANCE = "GROUP_TRIAL_BALANCE";
    const DAY_BOOK = "DAY_BOOK";
    const VOUCHER_REGISTER = "VOUCHER_REGISTER";
    const JOURNAL_REGISTER = "JOURNAL_REGISTER";
    const COST_CENTERS = "COST_CENTERS";
    const COST_CENTER_REPORT = "COST_CENTER_REPORT";
    const COST_CENTER_SUMMARY = "COST_CENTER_SUMMARY";
    const BUDGET = "BUDGET";
    const VARIANCE = "VARIANCE";
    const FIXED_ASSETS = "FIXED_ASSETS";
    const RECURRING = "RECURRING";
    const AUDIT = "AUDIT";

}
