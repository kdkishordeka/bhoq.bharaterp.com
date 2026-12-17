<?php

class invoice_settings {

    // Define all setting keys as constants
    const SHOW_LOGO                     = "SHOW_LOGO";
    const SHOW_GST                      = "SHOW_GST";
    const SHOW_HSN_CODE                 = "SHOW_HSN_CODE";
    const SHOW_DISCOUNT                 = "SHOW_DISCOUNT";
    const SHOW_QR_CODE                  = "SHOW_QR_CODE";
    const SHOW_CUSTOMER_PHONE           = "SHOW_CUSTOMER_PHONE";
    const SHOW_CUSTOMER_EMAIL           = "SHOW_CUSTOMER_EMAIL";
    const SHOW_SHIPPING_ADDRESS         = "SHOW_SHIPPING_ADDRESS";
    const SHOW_TAX_BREAKUP              = "SHOW_TAX_BREAKUP";
    const SHOW_PAYMENT_MODE             = "SHOW_PAYMENT_MODE";
    const SHOW_AMOUNT_IN_WORDS          = "SHOW_AMOUNT_IN_WORDS";
    const SHOW_BALANCE_DUE              = "SHOW_BALANCE_DUE";
    const SHOW_BARCODE                  = "SHOW_BARCODE";
    const SHOW_EWAY_BILL                = "SHOW_EWAY_BILL";
    const TAX_SYSTEM                    = "TAX_SYSTEM";
    const DEFAULT_TAX_PERCENTAGE        = "DEFAULT_TAX_PERCENTAGE";
    const INCLUDE_TAX_IN_PRICE          = "INCLUDE_TAX_IN_PRICE";
    const REVERSE_CHARGE_ENABLED        = "REVERSE_CHARGE_ENABLED";
    const ENABLE_TAX_SUMMARY            = "ENABLE_TAX_SUMMARY";
    const CURRENCY_CODE                 = "CURRENCY_CODE";
    const CURRENCY_SYMBOL               = "CURRENCY_SYMBOL";
    const EXCHANGE_RATE                 = "EXCHANGE_RATE";
    const E_INVOICE_ENABLED             = "E_INVOICE_ENABLED";
    const DIGITAL_SIGNATURE_ENABLED     = "DIGITAL_SIGNATURE_ENABLED";
    const BLOCKCHAIN_HASH_ENABLED       = "BLOCKCHAIN_HASH_ENABLED";
    const EXPORT_INVOICE_ENABLED        = "EXPORT_INVOICE_ENABLED";
    const CUSTOM_FIELD1_LABEL           = "CUSTOM_FIELD1_LABEL";
    const CUSTOM_FIELD1_VALUE           = "CUSTOM_FIELD1_VALUE";
    const CUSTOM_FIELD2_LABEL           = "CUSTOM_FIELD2_LABEL";
    const CUSTOM_FIELD2_VALUE           = "CUSTOM_FIELD2_VALUE";
    const CUSTOM_DECLARATION_NOTE       = "CUSTOM_DECLARATION_NOTE";
    const FONT_NAME                     = "FONT_NAME";
    const FONT_SIZE                     = "FONT_SIZE";
    const COLOR_THEME                   = "COLOR_THEME";
    const PAPER_SIZE                    = "PAPER_SIZE";
    const LAYOUT_ORIENTATION            = "LAYOUT_ORIENTATION";
    const SHOW_WATERMARK                = "SHOW_WATERMARK";
    const QR_CODE_DATA_FORMAT           = "QR_CODE_DATA_FORMAT";
    const BARCODE_TYPE                  = "BARCODE_TYPE";
    const INVOICE_BARCODE_ENABLED       = "INVOICE_BARCODE_ENABLED";
    const INVOICE_PREFIX                = "INVOICE_PREFIX";
    const ENABLE_AUTO_NUMBERING         = "ENABLE_AUTO_NUMBERING";
    const RESET_SERIES_TYPE             = "RESET_SERIES_TYPE";
    const NUMBER_PADDING                = "NUMBER_PADDING";
    const SHOW_COUNTRY_OF_ORIGIN        = "SHOW_COUNTRY_OF_ORIGIN";
    const SHOW_PORT_INFO                = "SHOW_PORT_INFO";
    const INCO_TERMS                    = "INCO_TERMS";
    const PRINT_COPIES                  = "PRINT_COPIES";
    const AUTO_PRINT_ON_SAVE            = "AUTO_PRINT_ON_SAVE";
    const ENABLE_DUPLICATE_COPY_LABEL   = "ENABLE_DUPLICATE_COPY_LABEL";
    const INVOICE_LANGUAGE              = "INVOICE_LANGUAGE";
    const SALE_TNC                      = "SALE_TNC";
    const BANK_NAME                     = "BANK_NAME";
    const ACCOUNT_HOLDER_NAME           = "ACCOUNT_HOLDER_NAME";
    const ACCOUNT_NUMBER                = "ACCOUNT_NUMBER";
    const IFSC_CODE                     = "IFSC_CODE";
    const SWIFT_CODE                    = "SWIFT_CODE";
    const BRANCH_NAME                   = "BRANCH_NAME";
    const ACCOUNT_TYPE                  = "ACCOUNT_TYPE";
    const UPI_ID                        = "UPI_ID";

    public static function getSetting($code) {
        Session::init();
        $settings = Session::getArr(Session::INVOICE_SETTINGS);
        foreach ($settings as $setting) {
            if ($setting["SETTING_KEY"] === $code) {
                return $setting["SETTING_VALUE"];
            }
        }
        return "";
    }
}
