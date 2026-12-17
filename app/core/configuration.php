<?php
class Configuration {
    
    const SUPPLY_TYPE                            = 1;
    const STOCK                                  = 2;
    const BATCH                                  = 3;
    const GODOWN                                 = 4;
    const PRICE                                  = 5;
    const STANDARD_PRICE                         = 6;
    const APPLY_INVENTORY_TAX                    = 7;
    const DEFAULT_TAX                            = 8;
    const ENABLE_ITEM_DESCRIPTION                = 9;
    const MEASURE_OF_UNIT                        = 10;
    const INCLUSIVE_TAX                          = 11;
    const ENABLE_PACKAGING                       = 12;
    const ENABLE_ITEM_COMPANY                    = 13;
    const ENABLE_RACK                            = 26;
    const ENABLE_ITEM_SL_NO                      = 27;
    const ENABLE_ITEM_GROUP                      = 29;
    const ENABLE_MANUAL_ITEM_CODE                = 30;
    const ENABLE_MANUAL_ITEM_CODEf               = 31;
    const ENABLE_ITEM_PTR                        = 42;
    const ENABLE_ITEM_COLOR_SIZE                 = 48;
    const ENABLE_ITEM_H1                         = 49;

    const SALE_INVENTORY_PRICE                   = 14;
    const SALE_DISCOUNT                          = 15;
    const SALE_DISCOUNT_POLICY                   = 16;
    const SALE_ADJUSTMENT                        = 17;
    const SALE_EXTRA_DISCOUNT                    = 18;
    const SALE_ENABLE_POINT_SYSTEM               = 19;
    //const SALE_NOTIFY_OUT_OF_STOCK             = 20;
    const SALE_NETAGIVE_STOCK_ENTRY              = 21;
    const SALE_DIFFERENT_SHIPPED_AND_BILLED_QNTY = 22;
    const SALE_ROUND_OFF_GRAND_TOTAL             = 23;
    const SALE_ALLOW_DUPLICATE_ENTRY             = 24;
    const SALE_ENABLE_COUNTER_SALE               = 25;
    const SALE_ENABLE_ITEM_DESCRIPTION           = 28;
    const SALE_ALT_UNIT_IS_DEFAULT               = 32;
    const SALE_GENERATE_QR_CODE                  = 41;
    const SALE_USR_CHANGE_PRICE                  = 43;
    const SALE_USR_ITEM_DISC                     = 44;
    const SALE_USR_CASH_DISC                     = 45;
    const SALE_USR_ADJUSTMENT                    = 46;
    const SALE_LIVE_ITEM_SEARCH                  = 47;
    const SALE_ITEM_MARGIN                       = 50;

    //const PRCHSE_CREATE_BATCH_ON_FLY           = 31;

    const PURCHASE_PICK_PRICE_FROM               = 33;
    const PURCHASE_ALLOW_ITEM_DISC               = 34;
    const PURCHASE_DISCOUNT_IN_P                 = 35;
    const PURCHASE_ALLOW_ADJUSTMENT              = 36;
    const PURCHASE_CASH_DISCOUNT                 = 37;
    const PURCHASE_ROUND_OF_GRAND_TOTAL          = 38;
    const PURCHASE_DIFF_BILL_N_SHIIPED           = 39;
    const PURCHASE_ALLOW_DUPLICATE_ENTRY         = 40;
    
    
    
    const DEFAULT_COMPANY_SETTINGS = [
            ["ID" => 1, "SL" => 1, "MODULE_NAME" => "COMPANY", "SETTING_NAME" => "SIDEBAR", "SETTING_DESCRIPTION" => "Sidebar Of Over All Software", "SETTING_VALUE" => 0, "IS_ACTIVE" => 1],
            ["ID" => 2, "SL" => 2, "MODULE_NAME" => "COMPANY", "SETTING_NAME" => "DASHBOARD_VIEW", "SETTING_DESCRIPTION" => "Show Dashboard", "SETTING_VALUE" => 1, "IS_ACTIVE" => 1],
            ["ID" => 3, "SL" => 3, "MODULE_NAME" => "SALE", "SETTING_NAME" => "CASE_ENTRY_SALE_BULK", "SETTING_DESCRIPTION" => "Entry Case In Bulk Sale", "SETTING_VALUE" => 1, "IS_ACTIVE" => 1],
            ["ID" => 4, "SL" => 4, "MODULE_NAME" => "PURCHASE", "SETTING_NAME" => "BOTTLE_ENTRY_PURCHASE_BULK", "SETTING_DESCRIPTION" => "Entry Bottle In Purchase", "SETTING_VALUE" => 1, "IS_ACTIVE" => 1],
            ["ID" => 5, "SL" => 5, "MODULE_NAME" => "ACCOUNTING", "SETTING_NAME" => "Simple Account Voucher Entry", "SETTING_DESCRIPTION" => "Simple Account Voucher Entry", "SETTING_VALUE" => 1, "IS_ACTIVE" => 1],
            ["ID" => 6, "SL" => 6, "MODULE_NAME" => "SALE", "SETTING_NAME" => "Enable Only Barcode Scan in Counter Sale", "SETTING_DESCRIPTION" => "Enable Only Barcode Scan in Counter Sale", "SETTING_VALUE" => 1, "IS_ACTIVE" => 1],
            ["ID" => 7, "SL" => 7, "MODULE_NAME" => "SALE RETURN", "SETTING_NAME" => "Enable Simple Sale Return", "SETTING_DESCRIPTION" => "Enable Simple Sale Return", "SETTING_VALUE" => 1, "IS_ACTIVE" => 1],
            ["ID" => 8, "SL" => 8, "MODULE_NAME" => "SALE", "SETTING_NAME" => "Enable Only Barcode Scan in Counter Sale", "SETTING_DESCRIPTION" => "Enable Only Barcode Scan in Counter Sale", "SETTING_VALUE" => 1, "IS_ACTIVE" => 1]
        ];
}
?>
