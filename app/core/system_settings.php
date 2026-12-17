<?php

class system_settings {

    // Define all setting keys as constants
    const GODOWN_ID = "GODOWN_ID";
    const TAX_TYPE = "TAX_TYPE";
    const FISCAL_YEAR_START = "FISCAL_YEAR_START";
    const FYEAR = "FYEAR";
    const STOCK_LEDGER = "STOCK_LEDGER";
    const CASH_RECIPT_LEDGER = "CASH_RECIPT_LEDGER";
    const BANK_RECIEPT_LEDGER = "BANK_RECIEPT_LEDGER";
    const SALE_WINDOW = "SALE_WINDOW";
    const SALE_WITH_FREE_QTY = "sale_with_free_qty";
    const SALE_INVOICE = "SALE_INVOICE";
    const POS_WINDOW = "POS_WINDOW";
    const POS_INVOICE = "POS_INVOICE";
    const PURCHASE_WINDOW = "PURCHASE_WINDOW";
    const PURCHASE_INVOICE = "PURCHASE_INVOICE";
    const LANGUAGE = "LANGUAGE";
    const LANGUAGE_SWITCHER = "LANGUAGE_SWITCHER";
    const TIMEZONE = "TIMEZONE";
    const DATE_FORMAT = "DATE_FORMAT";
    const TIME_FORMAT = "TIME_FORMAT";
    const COMPANY_LOGO = "COMPANY_LOGO";
    const COMPANY_STAMP = "COMPANY_STAMP";
    const RECEIPT_FORMAT = "RECEIPT_FORMAT";
    const PAYMENT_FORMAT = "PAYMENT_FORMAT";
    const BARCODE_FORMAT = "BARCODE_FORMAT";
    const SALE_RETURN_WINDOW = "SALE_RETURN_WINDOW";
    const SALE_RETURN_INVOICE = "SALE_RETURN_INVOICE";
    const PURCHASE_RETURN_WINDOW = "PURCHASE_RETURN_WINDOW";
    const PURCHASE_RETURN_INVOICE = "PURCHASE_RETURN_INVOICE";
    const PROFORMA_WINDOW = "PROFORMA_WINDOW";
    const PROFORMA_INVOICE = "PROFORMA_INVOICE";
    const CHALLAN_WINDOW = "CHALLAN_WINDOW";
    const CHALLAN_INVOICE = "CHALLAN_INVOICE";
    const SALE_ORDER_WINDOW = "SALE_ORDER_WINDOW";
    const SALE_ORDER_INVOICE = "SALE_ORDER_INVOICE";
    const PURCHASE_ORDER_WINDOW = "PURCHASE_ORDER_WINDOW";
    const PURCHASE_ORDER_INVOICE = "PURCHASE_ORDER_INVOICE";
    const QUOTATION_WINDOW = "QUOTATION_WINDOW";
    const QUOTATION_INVOICE = "QUOTATION_INVOICE";
    const STATE_CODE = "STATE_CODE";
    const STATE_NAME = "STATE_NAME";
    const E_INVOICE_GSTIN = "E_INVOICE_GSTIN";
    const E_INVOICE_USERNAME = "E_INVOICE_USERNAME";
    const E_INVOICE_PASSWORD = "E_INVOICE_PASSWORD";
    const E_WAY_GSTIN = "E_WAY_GSTIN";
    const E_WAY_USERNAME = "E_WAY_USERNAME";
    const E_WAY_PASSWORD = "E_WAY_PASSWORD";
    const E_WAY_CLIENT_SECRET = "E_WAY_CLIENT_SECRET";
    const E_WAY_CLIENT_ID = "E_WAY_CLIENT_ID";
    const E_WAY_TXN = "E_WAY_TXN";
    const EWAY_PROVIDER = "EWAY_PROVIDER";
    const EWAY_ENVIRONMENT = "EWAY_ENVIRONMENT";
    const EWAY_CUSTOMER_ID = "EWAY_CUSTOMER_ID";
    const EWAY_API_ID = "EWAY_API_ID";
    const EWAY_API_SECRET = "EWAY_API_SECRET";
    const EWAY_NIC_USERNAME = "EWAY_NIC_USERNAME";
    const EWAY_NIC_PASSWORD = "EWAY_NIC_PASSWORD";
    const EWAY_AUTO_DISTANCE = "EWAY_AUTO_DISTANCE";
    const EWAY_DEFAULT_TRANS_MODE = "EWAY_DEFAULT_TRANS_MODE";
    const EWAY_DEFAULT_VEHICLE_TYPE = "EWAY_DEFAULT_VEHICLE_TYPE";
    const DASHBOARD_WINDOW = "DASHBOARD_WINDOW";
    const OBOT_APP = "OBOT_APP";
    const OBOT_AUTH = "OBOT_AUTH";
    const INDUSTRY_SETUP = "INDUSTRY_SETUP";
    const COMPANY_WATERMARK = "COMPANY_WATERMARK";
    const COUNTRY_CODE = "COUNTRY_CODE";
    const COUNTRY_NAME = "COUNTRY_NAME";

    public static function getSetting($code) {
        Session::init();

        $settings = Session::getArr(Session::SYSTEM_SETTINGS);
        foreach ($settings as $setting) {
            if ($setting["SETTING_KEY"] === $code) {
                return $setting["SETTING_VALUE"];
            }
        }

        return ""; // Return empty string if not found
    }

    public static function getCompanyLogo($db) {
        $setting = $db->select(["SETTING_VALUE"], tableName::SYSTEM_SETTINGS)
                ->where(["SETTING_KEY" => self::COMPANY_LOGO])
                ->fetchRow();
        return isset($setting["SETTING_VALUE"]) ? trim($setting["SETTING_VALUE"]) : "";
    }

}
