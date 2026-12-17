<?php

class voucherGroup {

    const COUNTER_SALE = 1;
    const SALE = 2;
    const PURCHASE = 3;
    const PURCHASE_RETURN = 4;
    const SALE_RETURN = 5;
    const SALE_ORDER = 6;
    const PURCHASE_ORDER = 7;
    const PROFORMA = 8;
    const BREAKAGE = 9;
    const TRANSFER_IN = 10;
    const TRANSFER_OUT = 11;
    const ADJUSTMENT_IN = 12;
    const ADJUSTMENT_OUT = 13;
    const GRN = 14;
    const PURCHASE_ESTIMATE = 15;
    const CHALLAN = 16;
    const PRODUCTION = 17;
    const CONSUMPTION = 18;
    const STOCK_OUT = 19;
    const STOCK_IN = 20;
    const LOST = 21;
    const PAYMENT = 22;
    const RECEIPT = 23;
    const JOURNAL = 24;
    const CREDIT_NOTE = 25;
    const DEBIT_NOTE = 26;
    const CONTRA = 27;
    const MEMORANDUM = 28;
    const QUOTATION = 29;
    const VCH_PAYMENT = 30;
    const VCH_RECEIPT = 31;
    const DR_NOTE = 32;
    const CR_NOTE = 33;
    const REBATE = 34;
    const KOT = 35;

    public static function getGroupList() {
        $reflection = new ReflectionClass(__CLASS__);
        $constants = $reflection->getConstants();

        $groupList = [];
        foreach ($constants as $name => $value) {
            $groupList[$name] = $value;
        }
        return $groupList;
    }

    public static function getDataById($id) {
        if (!class_exists('tableName')) {
            return NULL;
        }

        foreach (tableName::DEFAULT_INV_VOUCHER_TYPES as $voucher) {
            if (intval($voucher["ID"]) === intval($id)) {
                return $voucher;
            }
        }
        return NULL;
    }

}

?>
