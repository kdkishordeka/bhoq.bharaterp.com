<?php

class Menu {

    public static function getQuickMenu() {
        $quick_menu = [];
        if (Module::getStatus(Module::POS)) {
            if (UserSettings::canCreate(UserSettings::SALE)) {
                $quick_menu[] = ['url' => '/sale/pos', 'label' => 'POS'];
            }
        }
        if (Module::getStatus(Module::SALES)) {
            if (UserSettings::canCreate(UserSettings::SALE)) {
                $quick_menu[] = ['url' => '/sale/create', 'label' => 'New Sale'];
            }
        }

        if (UserSettings::canRead(UserSettings::LEDGER_MASTER)) {
            $quick_menu[] = ['url' => '/ledger', 'label' => 'Ledgers'];
        }

        if (UserSettings::canRead(UserSettings::INVENTORY_MASTER)) {
            $quick_menu[] = ['url' => '/inventory/product_list', 'label' => 'Product List'];
        }

        return $quick_menu;
    }

    public static function getLedger() {
        $quick_menu = [];

        // Masters & Lists
        $quick_menu[] = [
            'label' => 'Masters & Lists',
            'icon' => 'users',
            'sub_menu' => [
                    ['url' => '/ledger', 'label' => 'Ledgers'],
                    ['url' => '/ledger/debtots_creditors_list', 'label' => 'Debtors & Creditors'],
                    ['url' => '/ledger/sundry_debtors', 'label' => 'Sundry Debtors'],
                    ['url' => '/ledger/sundry_creditors', 'label' => 'Sundry Creditors'],
            ]
        ];

        // Trial Balance & Summaries
        $quick_menu[] = [
            'label' => 'Trial Balance & Summaries',
            'icon' => 'list',
            'sub_menu' => [
                    ['url' => '/ledger/group_summary', 'label' => 'Group Summary'],
                    ['url' => '/ledger/trail_balance', 'label' => 'Trail Balance'],
                    ['url' => '/ledger/group_trial_balance', 'label' => 'Group Trial Balance'],
                    ['url' => '/ledger/adjusted_trial_balance', 'label' => 'Adjusted T.B.'],
                    ['url' => '/financial/day_book', 'label' => 'Day Book', "icon" => "book"],
                    ['url' => '/account/voucher_register', 'label' => 'Voucher Register', "icon" => "list"],
                    ['url' => '/account/journal_register', 'label' => 'Journal Register', "icon" => "book"],
            ]
        ];

        // Financial Statements
        $quick_menu[] = [
            'label' => 'Financial Statements',
            'icon' => 'file-text',
            'sub_menu' => [
                    ['url' => '/financial/balance_sheet', 'label' => 'Balance Sheet', "icon" => "file-text"],
                    ['url' => '/financial/profit_loss', 'label' => 'Profit & Loss', "icon" => "pie-chart"],
                    ['url' => '/financial/income_expenditure', 'label' => 'Income & Expenditure', "icon" => "pie-chart"],
                    ['url' => '/financial/cash_flow', 'label' => 'Cash Flow', "icon" => "file-text"],
                    ['url' => '/financial/trading_account', 'label' => 'Trading Account', "icon" => "pie-chart"],
                    ['url' => '/financial/opening_balance_sheet', 'label' => 'Opening Balance Sheet', "icon" => "archive"],
                    ['url' => '/financial/cash_book', 'label' => 'Cash Book', "icon" => "pie-chart"],
            ]
        ];

        // Outstanding & Analysis
        $quick_menu[] = [
            'label' => 'Outstanding & Analysis',
            'icon' => 'activity',
            'sub_menu' => [
                    ['url' => '/ledger/aging_analysis', 'label' => 'Outstanding (Receivables)'],
                    ['url' => '/ledger/aging_analysis', 'label' => 'Outstanding (Payables)'],
            ]
        ];

        // Banking
        $quick_menu[] = [
            'label' => 'Banking',
            'icon' => 'link',
            'sub_menu' => [
                    ['url' => '/banking/cheques"', 'label' => 'Cheque Management'],
                    ['url' => '/banking/reconcile', 'label' => 'Bank Reconciliation', "icon" => "check-square"],
                    ['url' => '/banking/bank_feeds', 'label' => 'Bank Feeds', "icon" => "list"],
                    ['url' => '/banking/brs_report', 'label' => 'BRS Report', "icon" => "file-text"],
            ]
        ];

        // Planning & Costing
        $quick_menu[] = [
            'label' => 'Planning & Costing',
            'icon' => 'sliders',
            'sub_menu' => [
                    ['url' => '/ledger/cost_centers', 'label' => 'Cost Center Master'],
                    ['url' => '/ledger/cost_center_report', 'label' => 'Cost Center Report'],
                    ['url' => '/ledger/cost_center_summary', 'label' => 'Cost Center Summary'],
                    ['url' => '/budget', 'label' => 'Budget Manager'],
                    ['url' => '/budget/variance', 'label' => 'Budget Variance'],
            ]
        ];

        // Advanced Accounting
        $quick_menu[] = [
            'label' => 'Advanced Accounting',
            'icon' => 'refresh-cw',
            'sub_menu' => [
                    ['url' => '/financial/fixed_assets', 'label' => 'Fixed Assets', "icon" => "pie-chart"],
                    ['url' => '/financial/forex_revaluation', 'label' => 'Forex Revaluation', "icon" => "refresh-cw"],
                    ['url' => '/financial/recurring', 'label' => 'Recurring Vouchers', "icon" => "pie-chart"],
                    ['url' => '/audit', 'label' => 'Audit', "icon" => "file-text"],
            ]
        ];
        return $quick_menu;
    }

    public static function getPurchase() {
        $quick_menu = [];
        if (Module::getStatus(Module::PURCHASE)) {
            if (UserSettings::canCreate(UserSettings::PURCHASE)) {
                $quick_menu[] = ['url' => '/purchase', 'label' => 'New Purchase'];
            }
        }

        if (UserSettings::canRead(UserSettings::PURCHASE)) {
            $quick_menu[] = ['url' => '/purchase/datewise', 'label' => 'Purchase List', "icon" => "list"];
        }

        if (UserSettings::canRead(UserSettings::PURCHASE)) {
            $quick_menu[] = ['url' => '/purchase/item_summary', 'label' => 'Item Summary', "icon" => "bar-chart"];
        }

        if (UserSettings::canRead(UserSettings::PURCHASE)) {
            $quick_menu[] = ['url' => '/purchase/party_summary', 'label' => 'Party Summary', "icon" => "users"];
        }
        if (Module::getStatus(Module::AI_IMAPORT)) {
            if (UserSettings::canRead(UserSettings::PURCHASE)) {
                $quick_menu[] = ['url' => '/purchase/import_from_pdf', 'label' => 'Import Purchase', "icon" => "users"];
            }
        }

        return $quick_menu;
    }

    public static function getOrder() {
        $quick_menu = [];
        if (Module::getStatus(Module::ORDER)) {
            if (UserSettings::canCreate(UserSettings::PURCHASE_ORDER)) {
                $quick_menu[] = ['url' => '/purchase_order', 'label' => 'Purchase Order', "icon" => "file-plus"];
            }
        }
        if (UserSettings::canRead(UserSettings::PURCHASE_ORDER)) {
            $quick_menu[] = ['url' => '/purchase_order/datewise', 'label' => 'Purchase List', "icon" => "list"];
        }

        if (UserSettings::canRead(UserSettings::PURCHASE_ORDER)) {
            $quick_menu[] = ['url' => '/purchase_order/item_summary', 'label' => 'Item Summary', "icon" => "bar-chart"];
        }

        if (UserSettings::canRead(UserSettings::PURCHASE_ORDER)) {
            $quick_menu[] = ['url' => '/purchase_order/party_summary', 'label' => 'Party Summary', "icon" => "users"];
        }
        if (Module::getStatus(Module::AI_IMAPORT)) {
            if (UserSettings::canRead(UserSettings::PURCHASE_ORDER)) {
                $quick_menu[] = ['url' => '/purchase_order/import_from_pdf', 'label' => 'Import Purchase', "icon" => "users"];
            }
        }

        return $quick_menu;
    }

    public static function getSale() {
        $quick_menu = [];
        if (Module::getStatus(Module::SALES)) {
            if (UserSettings::canCreate(UserSettings::SALE)) {
                $quick_menu[] = ['url' => '/sale', 'label' => 'New Sale', "icon" => "shopping-bag"];
            }
        }

        if (UserSettings::canRead(UserSettings::SALE)) {
            $quick_menu[] = ['url' => '/sale/datewise', 'label' => 'Sale List', "icon" => "list"];
        }

        if (UserSettings::canRead(UserSettings::SALE)) {
            $quick_menu[] = ['url' => '/sale/receipt_against_sale', 'label' => 'Receipt Against Sale', "icon" => "credit-card"];
        }

        if (UserSettings::canRead(UserSettings::SALE)) {
            $quick_menu[] = ['url' => '/sale/item_summary', 'label' => 'Sale Item Summary', "icon" => "bar-chart"];
        }

        if (UserSettings::canRead(UserSettings::SALE)) {
            $quick_menu[] = ['url' => '/sale/item_wise_margin', 'label' => 'Item Wise Margin', "icon" => "trending-up"];
        }

        if (UserSettings::canRead(UserSettings::SALE)) {
            $quick_menu[] = ['url' => '/sale/party_summary', 'label' => 'Sale Party Summary', "icon" => "users"];
        }


        if (Module::getStatus(Module::EWAYBILL)) {
            if (UserSettings::canRead(UserSettings::SALE)) {
                $quick_menu[] = ['url' => '/sale/ewaybill', 'label' => 'E-Way Bill', "icon" => "users"];
            }
        }

        if (Module::getStatus(Module::EINVOICE)) {
            if (UserSettings::canRead(UserSettings::SALE)) {
                $quick_menu[] = ['url' => '/sale/einvoice', 'label' => 'E-Invoice', "icon" => "users"];
            }
        }

        if ((Session::isAdmin() || Session::admin_access()) && (Module::getStatus(Module::EINVOICE) || Module::getStatus(Module::EWAYBILL))) {
            $quick_menu[] = ['url' => '/gst_documents', 'label' => 'GST Document Register', 'icon' => 'file-text'];
        }


        if (settings::getSetting(settings::COUPON)) {
            if (UserSettings::canRead(UserSettings::SALE)) {
                $quick_menu[] = ['url' => '/cupons', 'label' => 'Manage Coupons', "icon" => "monitor"];
                $quick_menu[] = ['url' => '/cupons/usage_report', 'label' => 'Coupon Usage Report', "icon" => "file-text"];
            }
        }






        if (Module::getStatus(Module::SUBSCRIPTIONS)) {
            $quick_menu[] = ['url' => '/subscriptions', 'label' => 'Subscriptions', "icon" => "repeat"];
        }

        return $quick_menu;
    }

    public static function getSubscriptions() {
        $quick_menu = [];
        if (Module::getStatus(Module::SUBSCRIPTIONS)) {
            $quick_menu[] = ['url' => '/subscriptions', 'label' => 'Subscriptions List', "icon" => "repeat"];
        }
        return $quick_menu;
    }

    public static function getSaleReturn() {
        $quick_menu = [];
        if (Module::getStatus(Module::RETURNS)) {
            if (UserSettings::canCreate(UserSettings::SALE_RETURN)) {
                $quick_menu[] = ['url' => '/sale_return', 'label' => 'New Return', "icon" => "rotate-ccw"];
            }
        }

        if (UserSettings::canRead(UserSettings::SALE_RETURN)) {
            $quick_menu[] = ['url' => '/sale_return/datewise', 'label' => 'Sale Return List', "icon" => "list"];
        }

        if (UserSettings::canRead(UserSettings::SALE_RETURN)) {
            $quick_menu[] = ['url' => '/sale_return/item_summary', 'label' => 'Item Summary', "icon" => "bar-chart"];
        }

        if (UserSettings::canRead(UserSettings::SALE_RETURN)) {
            $quick_menu[] = ['url' => '/sale_return/party_summary', 'label' => 'Party Summary', "icon" => "users"];
        }


        return $quick_menu;
    }

    public static function getPurchaeReturn() {
        $quick_menu = [];
        if (Module::getStatus(Module::RETURNS)) {
            if (UserSettings::canCreate(UserSettings::PUUCHASE_RETURN)) {
                $quick_menu[] = ['url' => '/purchase_return', 'label' => 'New Purchase Return', "icon" => "rotate-ccw"];
            }
        }

        if (UserSettings::canRead(UserSettings::PUUCHASE_RETURN)) {
            $quick_menu[] = ['url' => '/purchase_return/datewise', 'label' => 'Purchase Return List', "icon" => "list"];
        }

        if (UserSettings::canRead(UserSettings::PUUCHASE_RETURN)) {
            $quick_menu[] = ['url' => '/purchase_return/item_summary', 'label' => 'Item Summary', "icon" => "bar-chart"];
        }

        if (UserSettings::canRead(UserSettings::PUUCHASE_RETURN)) {
            $quick_menu[] = ['url' => '/purchase_return/party_summary', 'label' => 'Party Summary', "icon" => "users"];
        }


        return $quick_menu;
    }

    public static function getAccounts() {
        $quick_menu = [];
        if (Module::getStatus(Module::ACCOUNTING)) {
            if (UserSettings::canCreate(UserSettings::PAYMENT)) {
                $quick_menu[] = ['url' => '/account/payment', 'label' => 'Payment', "icon" => "credit-card"];
            }
        }

        if (UserSettings::canRead(UserSettings::RECEIPT)) {
            $quick_menu[] = ['url' => '/account/receipt', 'label' => 'Receipt', "icon" => "receipt"];
        }

        if (UserSettings::canRead(UserSettings::JOURNAL)) {
            $quick_menu[] = ['url' => '/account/journal', 'label' => 'Journal', "icon" => "book-open"];
        }

        if (UserSettings::canRead(UserSettings::CREDIT_NOTE)) {
            $quick_menu[] = ['url' => '/account/credit_note', 'label' => 'Credit Note', "icon" => "plus-circle"];
        }

        if (UserSettings::canRead(UserSettings::DEBIT_NOTE)) {
            $quick_menu[] = ['url' => '/account/debit_note', 'label' => 'Debit Note', "icon" => "minus-circle"];
        }

        if (UserSettings::canRead(UserSettings::CONTRA)) {
            $quick_menu[] = ['url' => '/account/contra', 'label' => 'Contra', "icon" => "repeat"];
        }

        return $quick_menu;
    }

    public static function getInventoryMenu() {
        $inventory_menu = [];
        if (UserSettings::canRead(UserSettings::INVENTORY_MASTER)) {
            $inventory_menu[] = ['url' => '/inventory/product_list', 'label' => 'Product List', 'icon' => 'package'];
        }
        if (UserSettings::canRead(UserSettings::INVENTORY_PRICE)) {
            $inventory_menu[] = ['url' => '/inventory/price_list', 'label' => 'Price List', 'icon' => 'dollar-sign'];
        }

        if (UserSettings::canRead(UserSettings::INVENTORY_MARGIN)) {
            $inventory_menu[] = ['url' => '/inventory/items_margin_list', 'label' => 'Margin List', 'icon' => 'percent'];
        }
        if (settings::getSetting(settings::CATEGORY)) {
            $inventory_menu[] = ['url' => '/inventory/category_list', 'label' => 'Category', 'icon' => 'folder'];
        }

        if (settings::getSetting(settings::SUB_CATEGORY)) {
            $inventory_menu[] = ['url' => '/inventory/sub_category_list', 'label' => 'Sub Category', 'icon' => 'folder-open'];
        }

        if (settings::getSetting(settings::GODOWN)) {
            $inventory_menu[] = ['url' => '/inventory/warehouse', 'label' => 'Warehouse', 'icon' => 'home'];
            if (UserSettings::canCreate(UserSettings::GODOWN_TRANSFER)) {
                $inventory_menu[] = ['url' => '/godown_transfer', 'label' => 'Godown Transfer', 'icon' => 'repeat'];
            }
            if (UserSettings::canRead(UserSettings::GODOWN_TRANSFER)) {
                $inventory_menu[] = ['url' => '/godown_transfer/datewise', 'label' => 'Transfer Report', 'icon' => 'repeat'];
            }
        }


        if (settings::getSetting(settings::MANUFACTURING_COMAPNY)) {
            $inventory_menu[] = ['url' => '/inventory/manufacturing', 'label' => 'Manufacturing Company', 'icon' => 'home'];
        }

        $inventory_menu[] = ['url' => '/inventory/units', 'label' => 'Units', 'icon' => 'layers'];

        if (settings::getSetting(settings::BRAND)) {
            $inventory_menu[] = ['url' => '/inventory/brands', 'label' => 'Brands', 'icon' => 'tag'];
        }

        if (settings::getSetting(settings::MANAGE_COLOR)) {
            $inventory_menu[] = ['url' => '/inventory/colors', 'label' => 'Colors', 'icon' => 'tag'];
        }

        if (settings::getSetting(settings::MANAGE_SIZE)) {
            $inventory_menu[] = ['url' => '/inventory/size', 'label' => 'Size', 'icon' => 'tag'];
        }


        $inventory_menu[] = ['url' => '/inventory/tax_configuration', 'label' => 'Tax', 'icon' => 'calculator'];
        $inventory_menu[] = ['url' => '/inventory/barcode', 'label' => 'Barcode', 'icon' => 'ti-barcode'];
        $inventory_menu[] = ['url' => '/inventory/import_inventory', 'label' => 'Import Excel', 'icon' => 'upload'];
        if (Module::getStatus(Module::STOCK_ADJUSTMENT)) {
            $inventory_menu[] = ['url' => '/stock_adj_in', 'label' => 'Stock Adjustment In', 'icon' => 'upload'];
            $inventory_menu[] = ['url' => '/stock_adj_in/datewise', 'label' => 'Stock Adj In List', 'icon' => 'upload'];
            $inventory_menu[] = ['url' => '/stock_adj_in/item_summary', 'label' => 'Stock Adj In Item Summary', 'icon' => 'list'];
            $inventory_menu[] = ['url' => '/stock_adj_out', 'label' => 'Stock Adj Out', 'icon' => 'upload'];
            $inventory_menu[] = ['url' => '/stock_adj_out/datewise', 'label' => 'Stock Adj. Out List', 'icon' => 'upload'];
            $inventory_menu[] = ['url' => '/stock_adj_out/item_summary', 'label' => 'Stock Adj Out Item Summary', 'icon' => 'list'];
        }
        if (Module::getStatus(Module::AI_IMAPORT)) {

            $inventory_menu[] = ['url' => '/inventory/import_inventory_invoice', 'label' => 'Import from Invoice', 'icon' => 'upload'];
        }
        return $inventory_menu;
    }

    public static function getTableOrder() {
        $quick_menu = [];
        if (Module::getStatus(Module::TABLE_ORDER)) {
            if (UserSettings::canCreate(UserSettings::TABLE_ORDER)) {
                $quick_menu[] = ['url' => '/order/dashboard', 'label' => 'Restaurant Dashboard', "icon" => "target"];
            }
        }
        if (UserSettings::canRead(UserSettings::TABLE_ORDER) && class_exists("RmsAuthorization")
                && RmsAuthorization::canManage() && RmsMenuService::isManagementEnabled(Config::getDatabase())) {
            $quick_menu[] = ['url' => '/order/menus', 'label' => 'Multiple Menus', "icon" => "layers"];
        }

        if (UserSettings::canRead(UserSettings::TABLE_ORDER)) {
            $quick_menu[] = ['url' => '/order/kitchen_display', 'label' => 'Kitchen Display', "icon" => "activity"];
        }

        if (UserSettings::canRead(UserSettings::TABLE_ORDER)) {
            $quick_menu[] = ['url' => '/order/recipes', 'label' => 'Restaurant Recipes', "icon" => "package"];
        }

        if (UserSettings::canRead(UserSettings::TABLE_ORDER)) {
            $quick_menu[] = ['url' => '/order/item_availability', 'label' => 'Item Availability', "icon" => "slash"];
        }

        if (UserSettings::canRead(UserSettings::TABLE_ORDER)) {
            $quick_menu[] = ['url' => '/order/price_rules', 'label' => 'Price Rules', "icon" => "percent"];
        }

        if (UserSettings::canRead(UserSettings::TABLE_ORDER)) {
            $quick_menu[] = ['url' => '/order/reports', 'label' => 'Report', "icon" => "bar-chart"];
        }


        if (UserSettings::canRead(UserSettings::TABLE_ORDER)) {
            $quick_menu[] = ['url' => '/order/live_queue', 'label' => 'Live Queue', "icon" => "activity"];
        }



        return $quick_menu;
    }

    public static function getHotelManagement() {
        $quick_menu = [];

        // Front Desk
        if (UserSettings::canRead(UserSettings::HOTEL_DASHBOARD))
            $quick_menu[] = ['url' => '/hmbooking/dashboard', 'label' => 'Dashboard', "icon" => "grid"];
        if (UserSettings::canRead(UserSettings::HOTEL_DASHBOARD))
            $quick_menu[] = ['url' => '/hmbooking/monthly_dashboard', 'label' => 'Monthly Planner', "icon" => "calendar"];
        if (UserSettings::canRead(UserSettings::HOTEL_ADVANCE_BOOKINGS))
            $quick_menu[] = ['url' => '/hmbooking', 'label' => 'Reservations', "icon" => "calendar-check"];
        if (UserSettings::canRead(UserSettings::HOTEL_ROOM_ALLOCATIONS))
            $quick_menu[] = ['url' => '/hmbooking/room_booking', 'label' => 'Room Stays', "icon" => "log-in"];
        if (Module::getStatus(Module::TABLE_ORDER) && UserSettings::canRead(UserSettings::HOTEL_FOOD_ORDERING))
            $quick_menu[] = ['url' => '/order/hotel_food', 'label' => 'Food Ordering / KOT', "icon" => "coffee"];
        if (UserSettings::canRead(UserSettings::HOTEL_HOUSEKEEPING))
            $quick_menu[] = ['url' => '/hmbooking/housekeeping', 'label' => 'Housekeeping', "icon" => "home"];

//        // Billing
//        if (UserSettings::canRead(UserSettings::HOTEL_SERVICE_BILLING))
//            $quick_menu[] = ['url' => '/hmbooking/service_billing', 'label' => 'Service Billing', "icon" => "shopping-cart"];
        if (UserSettings::canRead(UserSettings::HOTEL_INVOICE_REGISTER))
            $quick_menu[] = ['url' => '/hmbooking/invoice_register', 'label' => 'Invoice Register', "icon" => "file-text"];
        if (UserSettings::canRead(UserSettings::HOTEL_PENDING_PAYMENT_REPORT))
            $quick_menu[] = ['url' => '/hmbooking/pending_payment_report', 'label' => 'Pending Payments', "icon" => "credit-card"];
        if (UserSettings::canRead(UserSettings::HOTEL_COLLECTION_REPORT))
            $quick_menu[] = ['url' => '/hmbooking/collection_report', 'label' => 'Collections', "icon" => "dollar-sign"];

        // Masters
        if (UserSettings::canRead(UserSettings::HOTEL_ROOMS))
            $quick_menu[] = ['url' => '/hmbooking/room', 'label' => 'Rooms', "icon" => "home"];
        if (UserSettings::canRead(UserSettings::HOTEL_CUSTOMERS))
            $quick_menu[] = ['url' => '/hmbooking/customers', 'label' => 'Guests', "icon" => "users"];
        if (UserSettings::canRead(UserSettings::HOTEL_GUEST_HISTORY))
            $quick_menu[] = ['url' => '/hmbooking/guest_history', 'label' => 'Guest History', "icon" => "clock"];

        // Operations
        if (UserSettings::canRead(UserSettings::HOTEL_NIGHT_AUDIT))
            $quick_menu[] = ['url' => '/hmbooking/night_audit', 'label' => 'Night Audit', "icon" => "moon"];

        // Reports
        if (UserSettings::canRead(UserSettings::HOTEL_REPORTS))
            $quick_menu[] = ['url' => '/hmbooking/reports', 'label' => 'Reports Hub', "icon" => "bar-chart"];
        if (UserSettings::canRead(UserSettings::HOTEL_REPORTS))
            $quick_menu[] = ['url' => '/hmbooking/api_document', 'label' => 'API Docs', "icon" => "code"];
        if (UserSettings::canRead(UserSettings::HOTEL_REVENUE_ANALYTICS))
            $quick_menu[] = ['url' => '/hmbooking/revenue_analytics', 'label' => 'Revenue Analytics', "icon" => "trending-up"];
        if (UserSettings::canRead(UserSettings::HOTEL_SOURCE_REPORT))
            $quick_menu[] = ['url' => '/hmbooking/source_report', 'label' => 'Source Report', "icon" => "share-2"];
        if (UserSettings::canRead(UserSettings::HOTEL_OCCUPANCY_REPORT))
            $quick_menu[] = ['url' => '/hmbooking/occupancy_report', 'label' => 'Occupancy Report', "icon" => "pie-chart"];
        if (UserSettings::canRead(UserSettings::HOTEL_ROOM_REVENUE_REPORT))
            $quick_menu[] = ['url' => '/hmbooking/room_revenue_report', 'label' => 'Room Revenue Report', "icon" => "bar-chart-2"];
        if (UserSettings::canRead(UserSettings::HOTEL_GUEST_LEDGER_REPORT))
            $quick_menu[] = ['url' => '/hmbooking/guest_ledger_report', 'label' => 'Guest Ledger Report', "icon" => "book-open"];
        if (UserSettings::canRead(UserSettings::HOTEL_CANCELLATION_REPORT))
            $quick_menu[] = ['url' => '/hmbooking/cancellation_report', 'label' => 'Cancel / No-show Report', "icon" => "slash"];
        if (UserSettings::canRead(UserSettings::HOTEL_HOUSEKEEPING_REPORT))
            $quick_menu[] = ['url' => '/hmbooking/housekeeping_report', 'label' => 'Housekeeping Report', "icon" => "clipboard"];

        return $quick_menu;
    }

    public static function getSettingsMenu() {
        $settingsMenu = self::settings_menu;
        if (!class_exists("Module") || !Module::getStatus(Module::FREE_WHATSAPP)) {
            return $settingsMenu;
        }

        foreach ($settingsMenu as &$menu) {
            if (isset($menu["label"]) && $menu["label"] === "Company"
                    && isset($menu["sub_menu"]) && is_array($menu["sub_menu"])) {
                $menu["sub_menu"][] = ["url" => "/setting/whatsapp_integrations", "label" => "WhatsApp Integrations"];
                break;
            }
        }
        unset($menu);
        return $settingsMenu;
    }

    const reports_menu = [
            [
            'icon' => 'archive',
            'label' => 'Stock Reports',
            'sub_menu' => [
                    ['url' => '/inventory/current_stock', 'label' => 'Current Stock'],
                    ['url' => '/inventory/batch_stock', 'label' => 'Batch Stock'],
                    ['url' => '/inventory/closing_stock', 'label' => 'Closing Stock'],
                    ['url' => '/inventory/statement', 'label' => 'Statement'],
                    ['url' => '/godown_transfer/from_godown_report', 'label' => 'Godown Transfer From'],
                    ['url' => '/godown_transfer/to_godown_report', 'label' => 'Godown Transfer To'],
                    ['url' => '/godown_transfer/item_report', 'label' => 'Godown Transfer Item'],
                    ['url' => '/godown_transfer/date_summary', 'label' => 'Godown Transfer Date'],
                    ['url' => '/inventory/product_list_with_mnf_com', 'label' => 'By Company'],
                    ['url' => '/inventory/product_list_by_seller', 'label' => 'By Seller'],
                    ['url' => '/inventory/distributor_purchase_summary', 'label' => 'Distributor Purchase'],
            ],
        ],
            [
            'icon' => 'clock',
            'label' => 'Expiry Management',
            'sub_menu' => [
                    ['url' => '/inventory/near_expiry', 'label' => 'Near Expiry Item'],
                    ['url' => '/inventory/expiry_item', 'label' => 'Expiry Item'],
                    ['url' => '/inventory/stock_life_statement', 'label' => 'Stock Life Statement'],
                    ['url' => '/inventory/batch_traceability', 'label' => 'Batch Traceability'],
            ],
        ],
            [
            'icon' => 'activity',
            'label' => 'Stock Analysis',
            'sub_menu' => [
                    ['url' => '/inventory/abc_analysis', 'label' => 'ABC Analysis'],
                    ['url' => '/inventory/item_profitability', 'label' => 'Item Profitability'],
                    ['url' => '/inventory/batch_purchase_type', 'label' => 'Batch Purchase Type'],
            ],
        ],
            [
            'icon' => 'shield',
            'label' => 'Stock Control',
            'sub_menu' => [
                    ['url' => '/inventory/min_level_stock', 'label' => 'Min Level Stock'],
                    ['url' => '/inventory/max_level_stock', 'label' => 'Max Level Stock'],
                    ['url' => '/inventory/hold_ban_stock', 'label' => 'Hold/Ban Stock'],
                    ['url' => '/inventory/dump_stock', 'label' => 'Dump Stock'],
            ],
        ],
            [
            'icon' => 'refresh-cw',
            'label' => 'Bulk Updates',
            'sub_menu' => [
                    ['url' => '/inventory/product_list_with_rack_self', 'label' => 'Item With Rack & Self'],
                    ['url' => '/inventory/product_list_with_min_max', 'label' => 'Min / Max Qty Update'],
                    ['url' => '/inventory/product_list_with_mfg_exp', 'label' => 'MFG / Expiry Date Update'],
            ],
        ],
            [
            'icon' => 'check-square',
            'label' => 'Audit & Compliance',
            'sub_menu' => [
                    ['url' => '/audit', 'label' => 'Health Check AI'],
                    ['url' => '/audit/trail', 'label' => 'Global Audit Trail'],
            ],
        ],
            [
            'icon' => 'file-text',
            'label' => 'GST Report',
            'sub_menu' => [
                    ['url' => '/gst_report/generate', 'label' => 'Generate GST'],
                    ['url' => '/gst_report/gstr1_summary', 'label' => 'GSTR-1 Summary'],
                    ['url' => '/gst_report/gstr3b_estimate', 'label' => 'Consolidated GSTR-3B Estimate'],
                    ['url' => '/inventory/gst_tax_summary', 'label' => 'GST Tax Summary'],
                    ['url' => '/gst_report', 'label' => 'Sale GST Report'],
                    ['url' => '/gst_report/sale_hsn_summary', 'label' => 'Sale HSN Report'],
                    ['url' => '/gst_report/purchase', 'label' => 'Purchase GST Report'],
                    ['url' => '/gst_report/purchase_hsn_summary', 'label' => 'Purchase HSN Report'],
            ]
        ]
    ];
    const settings_menu = [
            [
            'icon' => 'home',
            'label' => 'Company',
            'sub_menu' => [
                    ['url' => '/company/business_settings', 'label' => 'Company Settings'],
                    ['url' => '/company/details', 'label' => 'Change Company'],
                    ['url' => '/setting/signatures', 'label' => 'Signatures'],
                    ['url' => '/setting/bank_accounts', 'label' => 'Bank Accounts'],
                    ['url' => '/setting/gst_setup', 'label' => 'GST Setup'],
            ],
            'active' => false
        ],
            [
            'icon' => 'sliders',
            'label' => 'Preferences',
            'sub_menu' => [
                    ['url' => '/setting/preferences', 'label' => 'All Preferences'],
            ],
            'active' => false
        ],
            [
            'icon' => 'grid',
            'label' => 'Modules Settings',
            'sub_menu' => [
                    ['url' => '/setting/modules', 'label' => 'Modules']
            ],
            'active' => false
        ],
            [
            'icon' => 'layout',
            'label' => 'Screen Config',
            'sub_menu' => [
                    ['url' => '/dashbord/screen_config', 'label' => 'Dashboard'],
                    ['url' => '/sale/screen_config', 'label' => 'Sale'],
//                    ['url' => '/sale/screen_config_pos', 'label' => 'POS'],
                ['url' => '/purchase/screen_config', 'label' => 'Purchase'],
                    ['url' => '/sale_return/screen_config', 'label' => 'Sale Return'],
                    ['url' => '/purchase_return/screen_config', 'label' => 'Purchase Return']
            ],
            'active' => false
        ],
            [
            'icon' => 'printer',
            'label' => 'Print Format',
            'sub_menu' => [
                    ['url' => '/sale/sale_print', 'label' => 'Sale Invoice'],
                    ['url' => '/sale/sale_pos_print', 'label' => 'POS Format'],
                    ['url' => '/purchase/purchase_print', 'label' => 'Purchase'],
                    ['url' => '/sale_return/sale_return_print', 'label' => 'Sale Return'],
                    ['url' => '/purchase_return/purchase_return_print', 'label' => 'Purchase Return'],
                    ['url' => '/payment/payment_print', 'label' => 'Payment'],
                    ['url' => '/receipt/receipt_print', 'label' => 'Receipt'],
                    ['url' => '/inventory/barcode_print_config', 'label' => 'Barcode'],
            ],
            'active' => false
        ],
            [
            'icon' => 'smartphone',
            'label' => 'App Settings',
            'sub_menu' => [
                    ['url' => '/voucher/setup', 'label' => 'Voucher Setup'],
                    ['url' => '/setting/invoice', 'label' => 'Invoice'],
                    ['url' => '/setting/printer', 'label' => 'Printer'],
                    ['url' => '/setting/pos', 'label' => 'POS'],
                    ['url' => '/setting/custom_fields', 'label' => 'Custom Fields']
            ]
        ],
//            [
//            'icon' => 'server',
//            'label' => 'System Settings',
//            'sub_menu' => [
//                    ['url' => '/setting/email', 'label' => 'Email'],
//                    ['url' => '/setting/localization', 'label' => 'Localization'],
//                    ['url' => '/setting/security', 'label' => 'Security']
//            ]
//        ],
        [
            'icon' => 'dollar-sign',
            'label' => 'Financial Settings',
            'sub_menu' => [
                    ['url' => '/setting/tax', 'label' => 'Tax Setting'],
                    ['url' => '/company/financial_year', 'label' => 'Financial Year']
            ]
        ],
            [
            'icon' => 'refresh-cw',
            'label' => 'Tally Integration',
            'sub_menu' => [
                    ['url' => '/tally/integration_health', 'label' => 'Integration Health Dashboard'],
                    ['url' => '/tally/integration_retry_center', 'label' => 'Integration Retry Center'],
                    ['url' => '/tally/razorpay_links', 'label' => 'Razorpay Payment Links'],
                    ['url' => '/tally/google_sheets_health', 'label' => 'Google Sheets Health'],
                    ['url' => '/tally/google_sheets_logs', 'label' => 'Google Sheets Logs'],
                    ['url' => '/tally/google_sheets_field_maps', 'label' => 'Google Sheets Field Maps'],
                    ['url' => '/tally/google_sheets_import_history', 'label' => 'Google Sheets Import History'],
                    ['url' => '/tally/google_sheets_retry_center', 'label' => 'Google Sheets Retry Center'],
                    ['url' => '/tally/google_sheets_schedule_settings', 'label' => 'Google Sheets Schedule Settings'],
                    ['url' => '/tally/google_sheets_conflict_queue', 'label' => 'Google Sheets Conflict Queue'],
                    ['url' => '/tally/google_sheets_readiness', 'label' => 'Google Sheets Readiness'],
                    ['url' => '/tally/gmail_config', 'label' => 'Gmail Config'],
                    ['url' => '/tally/gmail_health', 'label' => 'Gmail Health'],
                    ['url' => '/tally/gmail_templates', 'label' => 'Gmail Templates'],
                    ['url' => '/tally/gmail_delivery_analytics', 'label' => 'Gmail Delivery Analytics'],
                    ['url' => '/tally/gmail_outbox', 'label' => 'Gmail Outbox'],
                    ['url' => '/tally/gmail_messages', 'label' => 'Gmail Messages'],
                    ['url' => '/tally/outlook_config', 'label' => 'Outlook Config'],
                    ['url' => '/tally/outlook_health', 'label' => 'Outlook Health'],
                    ['url' => '/tally/outlook_templates', 'label' => 'Outlook Templates'],
                    ['url' => '/tally/outlook_delivery_analytics', 'label' => 'Outlook Delivery Analytics'],
                    ['url' => '/tally/outlook_outbox', 'label' => 'Outlook Outbox'],
                    ['url' => '/tally/outlook_messages', 'label' => 'Outlook Messages'],
                    ['url' => '/tally/sms_config', 'label' => 'SMS Config'],
                    ['url' => '/tally/sms_templates', 'label' => 'SMS Templates'],
                    ['url' => '/tally/sms_outbox', 'label' => 'SMS Outbox'],
                    ['url' => '/tally/whatsapp_cloud_health', 'label' => 'WhatsApp Cloud Health'],
                    ['url' => '/tally/whatsapp_cloud_templates', 'label' => 'WhatsApp Cloud Templates'],
                    ['url' => '/tally/whatsapp_cloud_outbox', 'label' => 'WhatsApp Cloud Outbox'],
                    ['url' => '/tally/whatsapp_cloud_inbox', 'label' => 'WhatsApp Cloud Inbox'],
                    ['url' => '/tally/whatsapp_cloud_delivery_analytics', 'label' => 'WhatsApp Cloud Delivery Analytics'],
                    ['url' => '/tally/whatsapp_cloud_webhooks', 'label' => 'WhatsApp Cloud Webhooks'],
                    ['url' => '/tally/bank_feed_dashboard', 'label' => 'Bank Feed Dashboard'],
                    ['url' => '/tally/bank_feed_config', 'label' => 'Bank Feed Config'],
                    ['url' => '/tally/bank_feed_imports', 'label' => 'Bank Feed Imports'],
                    ['url' => '/tally/bank_feed_transactions', 'label' => 'Bank Transactions'],
                    ['url' => '/tally/bank_feed_reconciliation', 'label' => 'Bank Reconciliation Report'],
                    ['url' => '/tally/bank_feed_rules', 'label' => 'Bank Match Rules'],
                    ['url' => '/tally/bank_feed_audit', 'label' => 'Bank Feed Audit'],
            ]
        ],
            [
            'icon' => 'users',
            'label' => 'Manage Users',
            'sub_menu' => [
                    ['url' => '/user', 'label' => 'List of users'],
                    ['url' => '/company/details', 'label' => 'Manage Company']
            ]
        ],
            [
            'icon' => 'code',
            'label' => 'Developer',
            'sub_menu' => [
                    ['url' => '/auth', 'label' => 'Authorization List'],
            ]
        ],
            [
            'icon' => 'settings',
            'label' => 'Full App Config',
            'sub_menu' => [
                    ['url' => '/auth', 'label' => 'Authorization List'],
                    ['url' => '/setting', 'label' => 'Software Config'],
                    ['url' => '/setting/report_config', 'label' => 'Report Config'],
                    ['url' => '/setting/modules_manage', 'label' => 'Manage Modules'],
                    ['url' => '/setting/saas_dashboard', 'label' => 'SaaS Dashboard'],
                    ['url' => '/setting/plans', 'label' => 'Plan Manager'],
                    ['url' => '/setting/company_subscriptions', 'label' => 'Company Subscriptions'],
                    ['url' => '/setting/billing_gateway', 'label' => 'Billing Gateway'],
                    ['url' => '/setting/system_email', 'label' => 'System Email'],
                    ['url' => '/setting/manage_window', 'label' => 'Manage Window'],
                    ['url' => '/setting/manage_invoice', 'label' => 'Manage Invoice'],
                    ['url' => '/setting/manage_industry', 'label' => 'Manage Industry'],
                    ['url' => '/setting/type_list', 'label' => 'Master Type List'],
                    ['url' => '/setting/place_setup', 'label' => 'Place List'],
                    ['url' => '/lang', 'label' => 'Language'],
                    ['url' => '/setting/manage_user_access', 'label' => 'Manage User Access'],
                    ['url' => '/setting/voucher_setup', 'label' => 'Voucher Setup'],
                    ['url' => '/setting/invoice_setting', 'label' => 'Invoice Settings'],
                    ['url' => '/setting/system_setting', 'label' => 'System Settings'],
                    ['url' => '/setting/ai_log', 'label' => 'AI Log'],
                    ['url' => '/setting/sync_global_database', 'label' => 'Sync Global Database'],
            ]
        ]
    ];

}
