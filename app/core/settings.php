<?php

class settings {

    const SIDEBAR = 1001;
    const QUICK_MENU = 1002;
    const SIMPLE_ENTRY_ACCOUNTS = 1009;
    //Inventory
    const GODOWN = 1200;
    const ITEM_BARCODE = 1201;
    const SHORT_CODE = 1202;
    const CATEGORY = 1203;
    const SUB_CATEGORY = 1204;
    const BRAND = 1205;
    const MULTI_UNIT = 1206;
    const PACKING = 1207;
    const PACKING_UNIT = 1208;
    const DISCOUNT_ON_ITEM = 1209;
    const BATCH_NO = 1210;
    const BATCH_EXPIRY = 1211;
    const BATCH_MNF = 1212;
    const ITEM_NOTE = 1213;
    const ITEM_RACK_SELF = 1214;
    const MANUFACTURING_COMAPNY = 1215;
    const COUPON = 1216;
    const GIFT_CARD = 1217;
    const DISCOUNTS_PLAN = 1218;
    // Sales
    const CREDIT_LIMIT = 1219;
    const CUSTOMER_LOYALTY_POINTS = 1220;
    const PRICE_LIST = 1221;
    const TAX_INCLUSIVE_EXCLUSIVE = 1222;
    const SALESMAN_COMMISSION = 1223;
    const POS_HOLD_BILL = 1224;
    const SALES_RETURN = 1225;
    const E_INVOICE = 1226;
    const E_WAY_BILL = 1227;
    const QUOTATION_TO_INVOICE = 1228;
    const SALES_APPROVAL_WORKFLOW = 1229;
    const DELIVERY_NOTE = 1230;
    const BOGO_OFFER = 1231;
    const COMBO_BUNDLE_SALES = 1232;
    const HAPPY_HOURS_DISCOUNT = 1233;
    const CUSTOMER_SPECIFIC_PRICING = 1234;
    const MULTI_PAYMENT_MODE = 1235;
    const SPLIT_PAYMENT = 1236;
    const REFUND_POLICY = 1237;
    const ADVANCE_PAYMENT = 1238;
    const POS_TERMINAL = 1239;
    const SHIFT_CLOSING = 1240;
    const CUSTOMER_MEMBERSHIP = 1241;
    const SALESPERSON_ASSIGNMENT = 1242;
    const AUTO_SEND_INVOICE = 1243;
    const CUSTOMER_OVERDUE_RESTRICTION = 1244;
    const MULTI_CURRENCY_SALES = 1245;
    const SALES_TARGET_TRACKING = 1246;
    const ADVANCE_BOOKING = 1247;
    const SALES_INSTALLMENT = 1248;
    const SALES_ROUNDING = 1249;
    const AUTO_BULK_DISCOUNT = 1250;
    const FREE_SAMPLES = 1251;
    const CUSTOMER_REFERRAL_BONUS = 1252;
    const FIRST_PURCHASE_BONUS = 1253;
    const DELIVERY_SCHEDULING = 1254;
    const DEFAULT_TRANSPORTER = 1255;
    const PACKING_SLIP = 1256;
    const PROFORMA_INVOICE = 1257;
    const SALES_ANALYSIS = 1258;
    const INVOICE_LOCK_AFTER_PRINT = 1259;
    const REPRINT_CONTROL = 1260;
    const BARCODE_SALES = 1261;
    const WEIGHING_MACHINE_SALES = 1262;
    const SALES_MARGIN_PROTECTION = 1263;
    const AUTO_DELIVERY_NOTE = 1264;
    const AUTO_RECEIPT_ON_PAYMENT = 1265;
    const GIFT_WRAP = 1266;
    const SALES_LINKED_WARRANTY = 1267;
    const SALES_AUDIT_TRAIL = 1268;
    // Accounting 
    const LEDGER_PAN_NO = 1269;
    const LEDGER_EMAIL = 1270;
    const LEDGER_SALE_TAX_NO = 1271;
    const LEDGER_CST_NO = 1272;
    const LEDGER_LICENCE_NO = 1273;
    const LEDGER_B_DAY = 1274;
    const LEDGER_A_DAY = 1275;
    const LEDGER_MEMBERSHIP_ISSUED = 1276;
    const LEDGER_MEMBERSHIP_EXPIRY = 1277;
    const MANAGE_COLOR = 1278;
    const MANAGE_SIZE = 1279;

    public static function getSetting($code) {
        Session::init();
        $ok = FALSE;
        $settings = Session::getArr(Session::SETTINGS);
        if (is_array($settings)) {
            foreach ($settings as $list) {
                if ($list["CODE"] == $code) {
                    $ok = $list["SETTING_VALUE"] == 1;
                    break; // Exit the loop once the setting is found
                }
            }
        }
        return $ok;
    }

    public static function isGodownEnabled() {
        return self::getSetting(self::GODOWN);
    }

    public static function enableSetting($code) {
        Session::init();
        $settings = Session::getArr(Session::SETTINGS);
        if (!is_array($settings)) {
            $settings = [];
        }
        $found = false;
        foreach ($settings as &$list) {
            if ($list["CODE"] == $code) {
                $list["SETTING_VALUE"] = 1;
                $found = true;
                break;
            }
        }
        unset($list);
        if (!$found) {
            $settings[] = [
                "ID" => 0,
                "CODE" => $code,
                "SETTING_NAME" => ($code == self::GODOWN) ? "Manage Godown" : "Setting_" . $code,
                "SETTING_VALUE" => 1,
                "IS_ACTIVE" => 1
            ];
        }
        Session::setSession(Session::SETTINGS, $settings);
        return true;
    }

    public static function disableSetting($code) {
        Session::init();
        $settings = Session::getArr(Session::SETTINGS);
        if (is_array($settings)) {
            foreach ($settings as &$list) {
                if ($list["CODE"] == $code) {
                    $list["SETTING_VALUE"] = 0;
                    break;
                }
            }
            unset($list);
            Session::setSession(Session::SETTINGS, $settings);
        }
        return true;
    }

    /**
     * Resolves the appropriate GODOWN_ID based on setting status:
     * - When Godown Management is DISABLED (default): always returns 1 (Main Location).
     * - When Godown Management is ENABLED: returns the explicitly selected $providedGodownId,
     *   falling back to the active session godown, or 1.
     */
    public static function resolveGodownId($providedGodownId = 0) {
        if (!self::isGodownEnabled()) {
            return 1;
        }

        $providedGodownId = intval($providedGodownId);
        if ($providedGodownId > 0) {
            return $providedGodownId;
        }

        if (class_exists('Session') && method_exists('Session', 'getActiveGodownId')) {
            $active = Session::getActiveGodownId();
            if ($active > 0) {
                return $active;
            }
        }

        return 1;
    }

    /**
     * Validates whether Godown is required and selected:
     * - When Godown Management is DISABLED (default): always valid, returns 1.
     * - When Godown Management is ENABLED: returns the valid GODOWN_ID (> 0) if provided or in session,
     *   or 0 if required and not selected.
     */
    public static function validateGodownId($providedGodownId = 0) {
        if (!self::isGodownEnabled()) {
            return 1;
        }

        $providedGodownId = intval($providedGodownId);
        if ($providedGodownId > 0) {
            return $providedGodownId;
        }

        return 0; // Required but not provided!
    }

    public static function isGodownRequired() {
        return self::isGodownEnabled();
    }

    public static function getTaxType() {
        Session::init();
        //$access = Session::getArr(Session::COMPANY_DETAIL)["CURRENT_FYEAR"];
//        $access = "";
        $access = "GST";
//        $access = "VAT";
//        $access = "BOTH";
//        if(empty($access)){
//            return $access;
//        }
        return $access;
    }

}
