<?php

class UserSettings {

    private static $isRead = true;
    private static $isCreate = true;
    private static $isUpdate = true;
    private static $isDelete = true;

    const INVENTORY_MASTER = 2000;
    const INVENTORY_PRICE = 2001;
    const INVENTORY_SCHEMES = 2002;
    const PURCHASE = 2003;
    const SALE = 2004;
    const PUUCHASE_RETURN = 2005;
    const SALE_RETURN = 2006;
    const LEDGER_MASTER = 2007;
    const PAYMENT = 2008;
    const RECEIPT = 2009;
    const JOURNAL = 2010;
    const CREDIT_NOTE = 2011;
    const DEBIT_NOTE = 2012;
    const CHALLAN = 2013;
    const PROFORMA = 2014;
    const CONTRA = 2015;
    const QUOTATION = 2016;
    const SALE_ORDER = 2017;
    const PURCHASE_ORDER = 2018;
    const INVENTORY_MARGIN = 2019;
    const INVENTORY_STOCK = 2020;
    const TABLE_MANAGE = 2021;
    const TABLE_ORDER = 2022;
    const LEADS = 2023;
    const ACTIVITY = 2024;
    const CLIENTS = 2025;
    const TICKETS = 2026;
    const PRELEAD = 2027;
    const TODO = 2028;
    const INVENTORY_REPORTS = 2029;
    const GODOWN_TRANSFER = 2030;
    const GODOWN_TRANSFER_PRINT = 2031;
    const PRODUCTION = 2032;
    const PRODUCTION_PRINT = 2033;
    const PRODUCTION_BOM = 2034;
    const PRODUCTION_ORDER = 2035;
    const PRODUCTION_POST = 2036;
    const PRODUCTION_QC = 2037;
    const PRODUCTION_REPORTS = 2038;
    const HR_EMPLOYEE = 2039;
    const HR_ATTENDANCE = 2040;
    const HR_LEAVE = 2041;
    const HR_PAYROLL = 2042;
    const HR_REPORTS = 2043;
    const HOTEL_DASHBOARD = 2044;
    const HOTEL_FRONT_DESK = 2045;
    const HOTEL_ROOMS = 2046;
    const HOTEL_RATE_PLANS = 2047;
    const HOTEL_CUSTOMERS = 2048;
    const HOTEL_ADVANCE_BOOKINGS = 2049;
    const HOTEL_DIRECT_BOOKINGS = 2050;
    const HOTEL_ROOM_ALLOCATIONS = 2051;
    const HOTEL_CHECKIN_CHECKOUT = 2052;
    const HOTEL_CANCELLATION_NOSHOW = 2053;
    const HOTEL_EXTEND_STAY = 2054;
    const HOTEL_ROOM_SHIFT = 2055;
    const HOTEL_FOLIO = 2056;
    const HOTEL_FOLIO_CHARGES = 2057;
    const HOTEL_FOLIO_PAYMENTS = 2058;
    const HOTEL_FOLIO_REFUNDS = 2059;
    const HOTEL_FOLIO_VOID = 2060;
    const HOTEL_SERVICE_BILLING = 2061;
    const HOTEL_HOUSEKEEPING = 2062;
    const HOTEL_NIGHT_AUDIT = 2063;
    const HOTEL_INVOICE = 2064;
    const HOTEL_POLICE_REPORT = 2065;
    const HOTEL_GUEST_HISTORY = 2066;
    const HOTEL_REPORTS = 2067;
    const HOTEL_REVENUE_ANALYTICS = 2068;
    const HOTEL_INVOICE_REGISTER = 2069;
    const HOTEL_SOURCE_REPORT = 2070;
    const HOTEL_COLLECTION_REPORT = 2071;
    const HOTEL_CANCELLATION_REPORT = 2072;
    const HOTEL_OCCUPANCY_REPORT = 2073;
    const HOTEL_PENDING_PAYMENT_REPORT = 2074;
    const HOTEL_ROOM_REVENUE_REPORT = 2075;
    const HOTEL_GUEST_LEDGER_REPORT = 2076;
    const HOTEL_HOUSEKEEPING_REPORT = 2077;
    const OPTICAL = 2078;
    const OPTICAL_RECEPTION = 2079;
    const OPTICAL_DOCTOR = 2080;
    const OPTICAL_BILLING = 2081;
    const OPTICAL_DELIVERY = 2082;
    const OPTICAL_ADMIN = 2083;
    const OPTICAL_LAB = 2084;
    const OPTICAL_REPORTS = 2085;
    const OPTICAL_INVENTORY = 2086;
    const OPTICAL_SERVICE = 2087;
    const LAUNDRY = 2088;
    const LAUNDRY_DASHBOARD = 2089;
    const LAUNDRY_ORDER = 2090;
    const LAUNDRY_PROCESS = 2091;
    const LAUNDRY_DELIVERY = 2092;
    const LAUNDRY_BILLING = 2093;
    const LAUNDRY_RATE_MASTER = 2094;
    const LAUNDRY_VENDOR = 2095;
    const LAUNDRY_REPORTS = 2096;
    const LAUNDRY_ADMIN = 2097;
    const HOTEL_FOOD_ORDERING = 2098;
    
    
    const DEFAULT_USER_SETTINGS = [
            ["CODE" => UserSettings::INVENTORY_MASTER, "MODULE_ID" => Module::INVENTORY, "SETTING_NAME" => "INVENTORY MASTER", "SETTING_DESCRIPTION" => "Inventory master read, create, update and delete permission"],
            ["CODE" => UserSettings::INVENTORY_PRICE, "MODULE_ID" => Module::INVENTORY, "SETTING_NAME" => "INVENTORY PRICE", "SETTING_DESCRIPTION" => "Inventory price read, create, update and delete permission"],
            ["CODE" => UserSettings::INVENTORY_SCHEMES, "MODULE_ID" => Module::INVENTORY, "SETTING_NAME" => "INVENTORY SCHEMES", "SETTING_DESCRIPTION" => "Inventory schemes read, create, update and delete permission"],
            ["CODE" => UserSettings::PURCHASE,  "MODULE_ID" => Module::PURCHASE, "SETTING_NAME" => "PURCHASE", "SETTING_DESCRIPTION" => "Puchase read, create, update and delete permission"],
            ["CODE" => UserSettings::SALE,  "MODULE_ID" => Module::SALES, "SETTING_NAME" => "SALE", "SETTING_DESCRIPTION" => "Sale read, create, update and delete permission"],
            ["CODE" => UserSettings::PUUCHASE_RETURN, "MODULE_ID" => Module::RETURNS, "SETTING_NAME" => "PURCHASE RETURN", "SETTING_DESCRIPTION" => "Purchase return read, create, update and delete permission"],
            ["CODE" => UserSettings::SALE_RETURN, "MODULE_ID" => Module::RETURNS, "SETTING_NAME" => "SALE RETURN", "SETTING_DESCRIPTION" => "Sale return read, create, update and delete permission"],
            ["CODE" => UserSettings::LEDGER_MASTER, "MODULE_ID" => Module::ACCOUNTING, "SETTING_NAME" => "LEDGER MASTER", "SETTING_DESCRIPTION" => "Legder master read, create, update and delete permission"],
            ["CODE" => UserSettings::PAYMENT, "MODULE_ID" => Module::ACCOUNTING, "SETTING_NAME" => "PAYMENT", "SETTING_DESCRIPTION" => "Payment read, create, update and delete permission"],
            ["CODE" => UserSettings::RECEIPT, "MODULE_ID" => Module::ACCOUNTING, "SETTING_NAME" => "RECEIPT", "SETTING_DESCRIPTION" => "Receipt read, create, update and delete permission"],
            ["CODE" => UserSettings::JOURNAL, "MODULE_ID" => Module::ACCOUNTING, "SETTING_NAME" => "JOURNAL", "SETTING_DESCRIPTION" => "Journal read, create, update and delete permission"],
            ["CODE" => UserSettings::CREDIT_NOTE, "MODULE_ID" => Module::ACCOUNTING, "SETTING_NAME" => "CREDIT_NOTE", "SETTING_DESCRIPTION" => "Credit Note read, create, update and delete permission"],
            ["CODE" => UserSettings::DEBIT_NOTE, "MODULE_ID" => Module::ACCOUNTING, "SETTING_NAME" => "DEBIT_NOTE", "SETTING_DESCRIPTION" => "Debit Note read, create, update and delete permission"],
            ["CODE" => UserSettings::CHALLAN, "MODULE_ID" => Module::CHALLAN, "SETTING_NAME" => "CHALLAN", "SETTING_DESCRIPTION" => "Challan read, create, update and delete permission"],
            ["CODE" => UserSettings::PROFORMA, "MODULE_ID" => Module::INVOICE, "SETTING_NAME" => "PROFORMA", "SETTING_DESCRIPTION" => "Proforma read, create, update and delete permission"],
            ["CODE" => UserSettings::CONTRA, "MODULE_ID" => Module::ACCOUNTING, "SETTING_NAME" => "CONTRA", "SETTING_DESCRIPTION" => "Contra read, create, update and delete permission"],
            ["CODE" => UserSettings::QUOTATION, "MODULE_ID" => Module::QUOTATION, "SETTING_NAME" => "QUOTATION", "SETTING_DESCRIPTION" => "Quotation read, create, update and delete permission"],
            ["CODE" => UserSettings::SALE_ORDER, "MODULE_ID" => Module::ORDER, "SETTING_NAME" => "SALE ORDER", "SETTING_DESCRIPTION" => "Sale Order read, create, update and delete permission"],
            ["CODE" => UserSettings::PURCHASE_ORDER, "MODULE_ID" => Module::ORDER, "SETTING_NAME" => "PURCHASE ORDER", "SETTING_DESCRIPTION" => "Purchase Order read, create, update and delete permission"],
            ["CODE" => UserSettings::INVENTORY_MARGIN, "MODULE_ID" => Module::INVENTORY, "SETTING_NAME" => "INVENTORY MARGIN", "SETTING_DESCRIPTION" => "Inventory Margin read, create, update and delete permission"],
            ["CODE" => UserSettings::INVENTORY_STOCK, "MODULE_ID" => Module::INVENTORY, "SETTING_NAME" => "INVENTORY STOCK", "SETTING_DESCRIPTION" => "Inventory Stock read, create, update and delete permission"],
            ["CODE" => UserSettings::TABLE_MANAGE, "MODULE_ID" => Module::TABLE_ORDER, "SETTING_NAME" => "TABLE MANAGE", "SETTING_DESCRIPTION" => "Table read, create, update and delete permission"],
            ["CODE" => UserSettings::TABLE_ORDER, "MODULE_ID" => Module::TABLE_ORDER, "SETTING_NAME" => "TABLE ORDER", "SETTING_DESCRIPTION" => "Table Order read, create, update and delete permission"],
            ["CODE" => UserSettings::LEADS, "MODULE_ID" => Module::CRM, "SETTING_NAME" => "LEADS", "SETTING_DESCRIPTION" => "Leads read, create, update and delete permission"],
            ["CODE" => UserSettings::ACTIVITY, "MODULE_ID" => Module::CRM, "SETTING_NAME" => "ACTIVITY", "SETTING_DESCRIPTION" => "Activity read, create, update and delete permission"],
            ["CODE" => UserSettings::CLIENTS, "MODULE_ID" => Module::CRM, "SETTING_NAME" => "CLIENTS", "SETTING_DESCRIPTION" => "Clients read, create, update and delete permission"],
            ["CODE" => UserSettings::TICKETS, "MODULE_ID" => Module::DESK, "SETTING_NAME" => "TICKETS", "SETTING_DESCRIPTION" => "Tickets read, create, update and delete permission"],
            ["CODE" => UserSettings::PRELEAD, "MODULE_ID" => Module::CRM, "SETTING_NAME" => "PRELEAD", "SETTING_DESCRIPTION" => "Preleads read, create, update and delete permission"],
            ["CODE" => UserSettings::TODO, "MODULE_ID" => Module::CRM, "SETTING_NAME" => "TODO", "SETTING_DESCRIPTION" => "Todo read, create, update and delete permission"],
            ["CODE" => UserSettings::INVENTORY_REPORTS, "MODULE_ID" => Module::INVENTORY, "SETTING_NAME" => "INVENTORY REPORTS", "SETTING_DESCRIPTION" => "Inventory Reports read, create, update and delete permission"],
            ["CODE" => UserSettings::GODOWN_TRANSFER, "MODULE_ID" => Module::INVENTORY, "SETTING_NAME" => "GODOWN TRANSFER", "SETTING_DESCRIPTION" => "Godown transfer read, create, update and cancel permission"],
            ["CODE" => UserSettings::GODOWN_TRANSFER_PRINT, "MODULE_ID" => Module::INVENTORY, "SETTING_NAME" => "GODOWN TRANSFER PRINT", "SETTING_DESCRIPTION" => "Godown transfer print permission"],
            ["CODE" => UserSettings::PRODUCTION, "MODULE_ID" => Module::MANUFACTURING, "SETTING_NAME" => "PRODUCTION", "SETTING_DESCRIPTION" => "Production BOM, order, consumption and output permission"],
            ["CODE" => UserSettings::PRODUCTION_PRINT, "MODULE_ID" => Module::MANUFACTURING, "SETTING_NAME" => "PRODUCTION PRINT", "SETTING_DESCRIPTION" => "Production order and production voucher print permission"],
            ["CODE" => UserSettings::PRODUCTION_BOM, "MODULE_ID" => Module::MANUFACTURING, "SETTING_NAME" => "PRODUCTION BOM", "SETTING_DESCRIPTION" => "Production BOM read, create, update and delete permission"],
            ["CODE" => UserSettings::PRODUCTION_ORDER, "MODULE_ID" => Module::MANUFACTURING, "SETTING_NAME" => "PRODUCTION ORDER", "SETTING_DESCRIPTION" => "Production order read, create, update and cancel permission"],
            ["CODE" => UserSettings::PRODUCTION_POST, "MODULE_ID" => Module::MANUFACTURING, "SETTING_NAME" => "PRODUCTION POST", "SETTING_DESCRIPTION" => "Production material issue and output posting permission"],
            ["CODE" => UserSettings::PRODUCTION_QC, "MODULE_ID" => Module::MANUFACTURING, "SETTING_NAME" => "PRODUCTION QC", "SETTING_DESCRIPTION" => "Production quality control update permission"],
            ["CODE" => UserSettings::PRODUCTION_REPORTS, "MODULE_ID" => Module::MANUFACTURING, "SETTING_NAME" => "PRODUCTION REPORTS", "SETTING_DESCRIPTION" => "Production reports and calendar read permission"],
            ["CODE" => UserSettings::HR_EMPLOYEE, "MODULE_ID" => Module::HR_PAYROLL, "SETTING_NAME" => "HR EMPLOYEE", "SETTING_DESCRIPTION" => "Employee master read, create, update and delete permission"],
            ["CODE" => UserSettings::HR_ATTENDANCE, "MODULE_ID" => Module::HR_PAYROLL, "SETTING_NAME" => "HR ATTENDANCE", "SETTING_DESCRIPTION" => "Attendance read, create, update and delete permission"],
            ["CODE" => UserSettings::HR_LEAVE, "MODULE_ID" => Module::HR_PAYROLL, "SETTING_NAME" => "HR LEAVE", "SETTING_DESCRIPTION" => "Leave request read, create, update and delete permission"],
            ["CODE" => UserSettings::HR_PAYROLL, "MODULE_ID" => Module::HR_PAYROLL, "SETTING_NAME" => "HR PAYROLL", "SETTING_DESCRIPTION" => "Payroll run and payslip read, create, update and delete permission"],
            ["CODE" => UserSettings::HR_REPORTS, "MODULE_ID" => Module::HR_PAYROLL, "SETTING_NAME" => "HR REPORTS", "SETTING_DESCRIPTION" => "HR and payroll reports read permission"],
            ["CODE" => UserSettings::HOTEL_DASHBOARD, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL DASHBOARD", "SETTING_DESCRIPTION" => "Hotel dashboard read, quick booking, room action and cancel/no-show permission"],
            ["CODE" => UserSettings::HOTEL_FRONT_DESK, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL FRONT DESK", "SETTING_DESCRIPTION" => "Hotel front desk read, walk-in, operational update and release permission"],
            ["CODE" => UserSettings::HOTEL_ROOMS, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL ROOMS", "SETTING_DESCRIPTION" => "Hotel room master read, create, update and delete permission"],
            ["CODE" => UserSettings::HOTEL_RATE_PLANS, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL RATE PLANS", "SETTING_DESCRIPTION" => "Hotel rate plan read, create, update and delete permission"],
            ["CODE" => UserSettings::HOTEL_CUSTOMERS, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL CUSTOMERS", "SETTING_DESCRIPTION" => "Hotel guest/customer read, create, update and delete permission"],
            ["CODE" => UserSettings::HOTEL_ADVANCE_BOOKINGS, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL ADVANCE BOOKINGS", "SETTING_DESCRIPTION" => "Hotel reservation read, create, update and cancel permission"],
            ["CODE" => UserSettings::HOTEL_DIRECT_BOOKINGS, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL DIRECT BOOKINGS", "SETTING_DESCRIPTION" => "Hotel direct booking read, create, update and cancel permission"],
            ["CODE" => UserSettings::HOTEL_ROOM_ALLOCATIONS, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL ROOM ALLOCATIONS", "SETTING_DESCRIPTION" => "Hotel room allocation read, create, update and release permission"],
            ["CODE" => UserSettings::HOTEL_CHECKIN_CHECKOUT, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL CHECKIN CHECKOUT", "SETTING_DESCRIPTION" => "Hotel check-in and checkout read, create, update and reversal permission"],
            ["CODE" => UserSettings::HOTEL_CANCELLATION_NOSHOW, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL CANCELLATION NOSHOW", "SETTING_DESCRIPTION" => "Hotel cancellation and no-show read, create, update and cancel permission"],
            ["CODE" => UserSettings::HOTEL_EXTEND_STAY, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL EXTEND STAY", "SETTING_DESCRIPTION" => "Hotel stay extension read, create, update and undo permission"],
            ["CODE" => UserSettings::HOTEL_ROOM_SHIFT, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL ROOM SHIFT", "SETTING_DESCRIPTION" => "Hotel room shift read, create, update and undo permission"],
            ["CODE" => UserSettings::HOTEL_FOLIO, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL FOLIO", "SETTING_DESCRIPTION" => "Hotel folio read, create, update and close/void permission"],
            ["CODE" => UserSettings::HOTEL_FOLIO_CHARGES, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL FOLIO CHARGES", "SETTING_DESCRIPTION" => "Hotel folio charge read, create, update and void permission"],
            ["CODE" => UserSettings::HOTEL_FOLIO_PAYMENTS, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL FOLIO PAYMENTS", "SETTING_DESCRIPTION" => "Hotel folio payment read, collect, update and void permission"],
            ["CODE" => UserSettings::HOTEL_FOLIO_REFUNDS, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL FOLIO REFUNDS", "SETTING_DESCRIPTION" => "Hotel folio refund read, create, update and void permission"],
            ["CODE" => UserSettings::HOTEL_FOLIO_VOID, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL FOLIO VOID", "SETTING_DESCRIPTION" => "Hotel folio void read, create, update and delete permission"],
            ["CODE" => UserSettings::HOTEL_SERVICE_BILLING, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL SERVICE BILLING", "SETTING_DESCRIPTION" => "Hotel service billing read, create, update and void permission"],
            ["CODE" => UserSettings::HOTEL_HOUSEKEEPING, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL HOUSEKEEPING", "SETTING_DESCRIPTION" => "Hotel housekeeping read, assign, update and delete permission"],
            ["CODE" => UserSettings::HOTEL_NIGHT_AUDIT, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL NIGHT AUDIT", "SETTING_DESCRIPTION" => "Hotel night audit preview, run, update and rollback permission"],
            ["CODE" => UserSettings::HOTEL_INVOICE, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL INVOICE", "SETTING_DESCRIPTION" => "Hotel invoice preview, final bill, regenerate and void permission"],
            ["CODE" => UserSettings::HOTEL_POLICE_REPORT, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL POLICE REPORT", "SETTING_DESCRIPTION" => "Hotel police report read, generate, update and delete permission"],
            ["CODE" => UserSettings::HOTEL_GUEST_HISTORY, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL GUEST HISTORY", "SETTING_DESCRIPTION" => "Hotel guest history read, create note, update and delete permission"],
            ["CODE" => UserSettings::HOTEL_REPORTS, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL REPORTS", "SETTING_DESCRIPTION" => "Hotel reports hub read permission"],
            ["CODE" => UserSettings::HOTEL_REVENUE_ANALYTICS, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL REVENUE ANALYTICS", "SETTING_DESCRIPTION" => "Hotel revenue analytics read/export permission"],
            ["CODE" => UserSettings::HOTEL_INVOICE_REGISTER, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL INVOICE REGISTER", "SETTING_DESCRIPTION" => "Hotel invoice register read/export permission"],
            ["CODE" => UserSettings::HOTEL_SOURCE_REPORT, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL SOURCE REPORT", "SETTING_DESCRIPTION" => "Hotel source report read/export permission"],
            ["CODE" => UserSettings::HOTEL_COLLECTION_REPORT, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL COLLECTION REPORT", "SETTING_DESCRIPTION" => "Hotel collection report read/export permission"],
            ["CODE" => UserSettings::HOTEL_CANCELLATION_REPORT, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL CANCELLATION REPORT", "SETTING_DESCRIPTION" => "Hotel cancellation/no-show report read/export permission"],
            ["CODE" => UserSettings::HOTEL_OCCUPANCY_REPORT, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL OCCUPANCY REPORT", "SETTING_DESCRIPTION" => "Hotel occupancy report read/export permission"],
            ["CODE" => UserSettings::HOTEL_PENDING_PAYMENT_REPORT, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL PENDING PAYMENT REPORT", "SETTING_DESCRIPTION" => "Hotel pending payment report read/export permission"],
            ["CODE" => UserSettings::HOTEL_ROOM_REVENUE_REPORT, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL ROOM REVENUE REPORT", "SETTING_DESCRIPTION" => "Hotel room revenue report read/export permission"],
            ["CODE" => UserSettings::HOTEL_GUEST_LEDGER_REPORT, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL GUEST LEDGER REPORT", "SETTING_DESCRIPTION" => "Hotel guest ledger report read/export permission"],
            ["CODE" => UserSettings::HOTEL_HOUSEKEEPING_REPORT, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL HOUSEKEEPING REPORT", "SETTING_DESCRIPTION" => "Hotel housekeeping report read/export permission"],
            ["CODE" => UserSettings::OPTICAL, "MODULE_ID" => Module::OPTICAL, "SETTING_NAME" => "OPTICAL", "SETTING_DESCRIPTION" => "General optical module read, create, update and delete permission"],
            ["CODE" => UserSettings::OPTICAL_RECEPTION, "MODULE_ID" => Module::OPTICAL, "SETTING_NAME" => "OPTICAL RECEPTION", "SETTING_DESCRIPTION" => "Reception can create and update prescriptions, appointments, orders and follow-ups"],
            ["CODE" => UserSettings::OPTICAL_DOCTOR, "MODULE_ID" => Module::OPTICAL, "SETTING_NAME" => "OPTICAL DOCTOR", "SETTING_DESCRIPTION" => "Doctor or optometrist can read prescriptions and update prescription power"],
            ["CODE" => UserSettings::OPTICAL_BILLING, "MODULE_ID" => Module::OPTICAL, "SETTING_NAME" => "OPTICAL BILLING", "SETTING_DESCRIPTION" => "Billing can create POS orders, convert orders to sale and collect payments"],
            ["CODE" => UserSettings::OPTICAL_DELIVERY, "MODULE_ID" => Module::OPTICAL, "SETTING_NAME" => "OPTICAL DELIVERY", "SETTING_DESCRIPTION" => "Delivery staff can read orders and mark optical orders delivered"],
            ["CODE" => UserSettings::OPTICAL_ADMIN, "MODULE_ID" => Module::OPTICAL, "SETTING_NAME" => "OPTICAL ADMIN", "SETTING_DESCRIPTION" => "Optical admin can cancel orders, process returns, refunds and sensitive changes"],
            ["CODE" => UserSettings::OPTICAL_LAB, "MODULE_ID" => Module::OPTICAL, "SETTING_NAME" => "OPTICAL LAB", "SETTING_DESCRIPTION" => "Lens lab can create, update and close lab job cards"],
            ["CODE" => UserSettings::OPTICAL_REPORTS, "MODULE_ID" => Module::OPTICAL, "SETTING_NAME" => "OPTICAL REPORTS", "SETTING_DESCRIPTION" => "Optical reports and analytics read/export permission"],
            ["CODE" => UserSettings::OPTICAL_INVENTORY, "MODULE_ID" => Module::OPTICAL, "SETTING_NAME" => "OPTICAL INVENTORY", "SETTING_DESCRIPTION" => "Optical inventory, lens packages and stock settings permission"],
            ["CODE" => UserSettings::OPTICAL_SERVICE, "MODULE_ID" => Module::OPTICAL, "SETTING_NAME" => "OPTICAL SERVICE", "SETTING_DESCRIPTION" => "Warranty, service and repair workflow permission"],
            ["CODE" => UserSettings::LAUNDRY, "MODULE_ID" => Module::LAUNDRY, "SETTING_NAME" => "LAUNDRY", "SETTING_DESCRIPTION" => "General laundry module read, create, update and delete permission"],
            ["CODE" => UserSettings::LAUNDRY_DASHBOARD, "MODULE_ID" => Module::LAUNDRY, "SETTING_NAME" => "LAUNDRY DASHBOARD", "SETTING_DESCRIPTION" => "Laundry dashboard and operational summary read permission"],
            ["CODE" => UserSettings::LAUNDRY_ORDER, "MODULE_ID" => Module::LAUNDRY, "SETTING_NAME" => "LAUNDRY ORDER", "SETTING_DESCRIPTION" => "Laundry order intake, tagging, update and cancellation permission"],
            ["CODE" => UserSettings::LAUNDRY_PROCESS, "MODULE_ID" => Module::LAUNDRY, "SETTING_NAME" => "LAUNDRY PROCESS", "SETTING_DESCRIPTION" => "Laundry washing, drying, ironing, packing and process queue permission"],
            ["CODE" => UserSettings::LAUNDRY_DELIVERY, "MODULE_ID" => Module::LAUNDRY, "SETTING_NAME" => "LAUNDRY DELIVERY", "SETTING_DESCRIPTION" => "Laundry ready queue, delivery handover and delivery reversal permission"],
            ["CODE" => UserSettings::LAUNDRY_BILLING, "MODULE_ID" => Module::LAUNDRY, "SETTING_NAME" => "LAUNDRY BILLING", "SETTING_DESCRIPTION" => "Laundry billing, payment collection and accounting posting permission"],
            ["CODE" => UserSettings::LAUNDRY_RATE_MASTER, "MODULE_ID" => Module::LAUNDRY, "SETTING_NAME" => "LAUNDRY RATE MASTER", "SETTING_DESCRIPTION" => "Laundry service, item and rate master read, create, update and delete permission"],
            ["CODE" => UserSettings::LAUNDRY_VENDOR, "MODULE_ID" => Module::LAUNDRY, "SETTING_NAME" => "LAUNDRY VENDOR", "SETTING_DESCRIPTION" => "Laundry vendor and outsourced job tracking permission"],
            ["CODE" => UserSettings::LAUNDRY_REPORTS, "MODULE_ID" => Module::LAUNDRY, "SETTING_NAME" => "LAUNDRY REPORTS", "SETTING_DESCRIPTION" => "Laundry reports and analytics read/export permission"],
            ["CODE" => UserSettings::LAUNDRY_ADMIN, "MODULE_ID" => Module::LAUNDRY, "SETTING_NAME" => "LAUNDRY ADMIN", "SETTING_DESCRIPTION" => "Laundry admin can manage sensitive changes, loss, damage and cancellations"],
            ["CODE" => UserSettings::HOTEL_FOOD_ORDERING, "MODULE_ID" => Module::ROOM_BOOKING, "SETTING_NAME" => "HOTEL FOOD ORDERING", "SETTING_DESCRIPTION" => "Hotel room-service food ordering, KOT and folio posting permission"],
    ];

    public static function getUserSetting($code) {
        Session::init();
        $settings = Session::getArr(Session::USER_SETTINGS);
        foreach ($settings as $setting) {
            if ($setting["CODE"] == $code) {
                self::$isRead = $setting["IS_READ"] > 0 ? true : false;
                self::$isCreate = $setting["IS_CREATE"] > 0 ? true : false;
                self::$isUpdate = $setting["IS_UPDATE"] > 0 ? true : false;
                self::$isDelete = $setting["IS_DELETE"] > 0 ? true : false;
            }
        }
    }

    public static function getIsRead() {
        return self::$isRead;
    }

    public static function getIsCreate() {
        return self::$isCreate;
    }

    public static function getIsUpdate() {
        return self::$isUpdate;
    }

    public static function getIsDelete() {
        return self::$isDelete;
    }

    public static function getUserSettingSingle($code) {
        Session::init();
        $settings = Session::getArr(Session::USER_SETTINGS);
        if (is_array($settings)) {
            foreach ($settings as $setting) {
                if ($setting["CODE"] == $code) {
                    return [
                        'is_read' => $setting["IS_READ"] == 1 ? true : false,
                        'is_create' => $setting["IS_CREATE"] == 1 ? true : false,
                        'is_update' => $setting["IS_UPDATE"] == 1 ? true : false,
                        'is_delete' => $setting["IS_DELETE"] == 1 ? true : false
                    ];
                }
            }
        }
        return ['is_read' => false, 'is_create' => false, 'is_update' => false, 'is_delete' => false];
    }

    public static function canRead($code) {
        if (Session::isAdmin()) {
            return TRUE;
        }
        $permissions = self::getUserSettingSingle($code);
        return $permissions['is_read'];
    }

    public static function canCreate($code) {
        if (Session::isAdmin()) {
            return TRUE;
        }
        $permissions = self::getUserSettingSingle($code);
        return $permissions['is_create'];
    }

    public static function canUpdate($code) {
        if (Session::isAdmin()) {
            return TRUE;
        }
        $permissions = self::getUserSettingSingle($code);
        return $permissions['is_update'];
    }

    public static function canDelete($code) {
        if (Session::isAdmin()) {
            return TRUE;
        }
        $permissions = self::getUserSettingSingle($code);
        return $permissions['is_delete'];
    }

    public static function setUserSetting() {
        $db1 = new DbCompanyLoader(Config::getDatabase());
        $u_stt = $db1->select([" * "], tableName::T_USER_SETTINGS)
                ->filter("USER_ID = ? AND IS_ACTIVE = ?", [Session::getUserId(), 1])
                ->fetchAll();
        Session::init();
        Session::setSession(Session::USER_SETTINGS, $u_stt);
    }

}
