<?php

class AiToolRegistry {

    public static function detect($question) {
        $q = self::normalize($question);
        $tools = self::tools();
        $selected = "business_summary";
        $bestScore = 0;

        foreach ($tools as $name => $tool) {
            if ($name === "business_summary" || !self::isAllowed($name)) {
                continue;
            }

            $score = self::scoreTool($q, $tool);
            if ($score > $bestScore) {
                $bestScore = $score;
                $selected = $name;
            }
        }

        return self::isAllowed($selected) ? $selected : "business_summary";
    }

    public static function get($name) {
        $tools = self::tools();
        return isset($tools[$name]) ? $tools[$name] : $tools["business_summary"];
    }

    public static function getHandler($name) {
        $tool = self::get($name);
        return isset($tool["handler"]) ? $tool["handler"] : "businessSummaryTool";
    }

    public static function isAllowed($name) {
        $tool = self::get($name);
        $moduleOk = self::isModuleActive(isset($tool["module"]) ? $tool["module"] : NULL);
        $permissionOk = self::canRead(isset($tool["setting"]) ? $tool["setting"] : NULL);
        return $moduleOk && $permissionOk;
    }

    public static function publicInfo($name) {
        $tool = self::get($name);
        return array(
            "NAME" => $name,
            "LABEL" => isset($tool["label"]) ? $tool["label"] : $name,
            "MODULE" => isset($tool["module_name"]) ? $tool["module_name"] : "General",
            "MODULE_CODE" => isset($tool["module"]) ? $tool["module"] : NULL
        );
    }

    public static function suggestions($limit = 5) {
        $list = array();
        $tools = self::tools();
        $preferred = array(
            "sales_summary",
            "profit_summary",
            "explain_metric",
            "gst_summary",
            "sales_by_customer",
            "item_draft",
            "dead_stock",
            "low_stock",
            "purchase_summary",
            "cash_bank_balance"
        );

        foreach ($preferred as $name) {
            if (!isset($tools[$name])) {
                continue;
            }
            $tool = $tools[$name];
            if (!self::isAllowed($name) || empty($tool["suggestion"])) {
                continue;
            }
            $list[] = $tool["suggestion"];
            if (count($list) >= $limit) {
                return $list;
            }
        }

        foreach ($tools as $name => $tool) {
            if (in_array($name, $preferred) || !self::isAllowed($name) || empty($tool["suggestion"])) {
                continue;
            }
            $list[] = $tool["suggestion"];
            if (count($list) >= $limit) {
                return $list;
            }
        }

        return $list;
    }

    private static function scoreTool($q, $tool) {
        $score = 0;
        $keywords = isset($tool["keywords"]) ? $tool["keywords"] : array();
        foreach ($keywords as $keyword) {
            $keyword = self::normalize($keyword);
            if ($keyword !== "" && strpos($q, $keyword) !== false) {
                $score += strlen($keyword) + 10;
            }
        }

        $all = isset($tool["all"]) ? $tool["all"] : array();
        foreach ($all as $group) {
            $matched = true;
            foreach ($group as $keyword) {
                if (strpos($q, self::normalize($keyword)) === false) {
                    $matched = false;
                    break;
                }
            }
            if ($matched) {
                $score += 60;
            }
        }

        return $score;
    }

    private static function isModuleActive($moduleCode) {
        if (empty($moduleCode)) {
            return true;
        }

        $modules = Session::getArr(Session::APP_MODULES);
        if (!is_array($modules) || count($modules) === 0) {
            return true;
        }

        foreach ($modules as $module) {
            if (isset($module["CODE"]) && intval($module["CODE"]) === intval($moduleCode)) {
                return isset($module["STATUS"]) && intval($module["STATUS"]) === 1;
            }
        }

        return false;
    }

    private static function canRead($settingCode) {
        if (empty($settingCode)) {
            return true;
        }

        $settings = Session::getArr(Session::USER_SETTINGS);
        if (!is_array($settings) || count($settings) === 0) {
            return true;
        }

        $company = Session::getArr(Session::COMPANY_DETAIL);
        if (is_array($company) && isset($company["ACCESS"]) && $company["ACCESS"] === "ADMIN") {
            return true;
        }

        foreach ($settings as $setting) {
            if (isset($setting["CODE"]) && intval($setting["CODE"]) === intval($settingCode)) {
                return isset($setting["IS_READ"]) && intval($setting["IS_READ"]) === 1;
            }
        }

        return false;
    }

    private static function normalize($text) {
        $text = strtolower(trim($text));
        $text = preg_replace('/\s+/', ' ', $text);
        return $text;
    }

    private static function tools() {
        return array(
            "business_summary" => array(
                "label" => "Business summary",
                "module" => NULL,
                "module_name" => "General",
                "setting" => NULL,
                "handler" => "businessSummaryTool",
                "keywords" => array("business summary", "summary", "dashboard", "overview", "saransh", "haal chaal", "स्थिति"),
                "suggestion" => "Business summary today"
            ),
            "clarification" => array(
                "label" => "Clarify intent",
                "module" => NULL,
                "module_name" => "Assistant",
                "setting" => NULL,
                "handler" => "clarificationTool",
                "keywords" => array(),
                "suggestion" => "Summarize this page"
            ),
            "page_summary" => array(
                "label" => "Current page summary",
                "module" => NULL,
                "module_name" => "Assistant",
                "setting" => NULL,
                "handler" => "pageSummaryTool",
                "keywords" => array("summarize this page", "summarise this page", "current page summary", "this page summary", "summarize current page", "what am i seeing"),
                "suggestion" => "Summarize this page"
            ),
            "action_draft" => array(
                "label" => "Action draft",
                "module" => Module::ACCOUNTING,
                "module_name" => "Accounting",
                "setting" => NULL,
                "handler" => "actionDraftTool",
                "keywords" => array("create receipt", "record receipt", "receive payment", "received from", "create payment", "record payment", "make payment", "paid to", "pay to"),
                "all" => array(array("create", "receipt"), array("record", "receipt"), array("receive", "payment"), array("create", "payment"), array("make", "payment"), array("paid", "to")),
                "suggestion" => "Create receipt from Party Name for 5000 cash"
            ),
            "ledger_draft" => array(
                "label" => "Ledger draft",
                "module" => NULL,
                "module_name" => "Accounting",
                "setting" => NULL,
                "handler" => "ledgerDraftTool",
                "keywords" => array("create customer", "add customer", "new customer", "create supplier", "add supplier", "new supplier", "create party", "add party", "create ledger", "add ledger", "new ledger"),
                "all" => array(array("create", "customer"), array("add", "customer"), array("create", "supplier"), array("add", "supplier"), array("create", "ledger"), array("add", "ledger")),
                "suggestion" => "Create customer ABC Traders phone 9876543210"
            ),
            "item_draft" => array(
                "label" => "Item draft",
                "module" => Module::INVENTORY,
                "module_name" => "Inventory",
                "setting" => UserSettings::INVENTORY_MASTER,
                "handler" => "itemDraftTool",
                "keywords" => array("create item", "add item", "new item", "create product", "add product", "new product"),
                "all" => array(array("create", "item"), array("add", "item"), array("new", "item"), array("create", "product"), array("add", "product"), array("new", "product")),
                "suggestion" => "Create item ABC 18% GST purchase 100 sale 150"
            ),
            "sales_summary" => array(
                "label" => "Sales summary",
                "module" => Module::SALES,
                "module_name" => "Sales",
                "setting" => UserSettings::SALE,
                "handler" => "voucherSummarySaleTool",
                "keywords" => array("sale", "sales", "bikri", "bikaree", "bech", "revenue", "aaj ki bikri", "kitni bikri", "बिक्री", "सेल"),
                "suggestion" => "Today sales kitna hua?"
            ),
            "purchase_summary" => array(
                "label" => "Purchase summary",
                "module" => Module::PURCHASE,
                "module_name" => "Purchase",
                "setting" => UserSettings::PURCHASE,
                "handler" => "voucherSummaryPurchaseTool",
                "keywords" => array("purchase", "kharid", "kharidi", "supplier bill", "aaj ki kharid", "खरीद"),
                "suggestion" => "Purchase this month"
            ),
            "top_selling_items" => array(
                "label" => "Top selling items",
                "module" => Module::INVENTORY,
                "module_name" => "Inventory",
                "setting" => UserSettings::INVENTORY_REPORTS,
                "handler" => "topSellingItemsTool",
                "keywords" => array("top selling", "best selling", "selling item", "fast moving", "top item", "sabse jyada item", "sabse zyada item", "sabse jyada bikne", "sabse zyada bikne", "सबसे ज्यादा"),
                "all" => array(array("top", "item"), array("best", "item"), array("jyada", "item"), array("zyada", "item")),
                "suggestion" => "Top selling items"
            ),
            "low_stock" => array(
                "label" => "Low stock",
                "module" => Module::INVENTORY,
                "module_name" => "Inventory",
                "setting" => UserSettings::INVENTORY_STOCK,
                "handler" => "lowStockItemsTool",
                "keywords" => array("low stock", "reorder", "stock khatam", "minimum stock", "maal khatam", "kam stock", "stock kam", "माल खत्म", "कम स्टॉक"),
                "suggestion" => "Low stock items"
            ),
            "customer_due" => array(
                "label" => "Customer due",
                "module" => Module::ACCOUNTING,
                "module_name" => "Accounting",
                "setting" => UserSettings::LEDGER_MASTER,
                "handler" => "customerDueTool",
                "keywords" => array("due", "outstanding", "pending payment", "customer due", "receivable", "bakaya", "udhari", "paise baaki", "payment baaki", "बकाया", "उधारी"),
                "suggestion" => "Customer due list"
            ),
            "last_invoice" => array(
                "label" => "Last sale invoice",
                "module" => Module::SALES,
                "module_name" => "Sales",
                "setting" => UserSettings::SALE,
                "handler" => "lastInvoiceTool",
                "keywords" => array("last invoice", "latest invoice", "recent invoice", "aakhri invoice", "akhri bill", "last bill", "आखिरी बिल"),
                "suggestion" => "Last invoice"
            ),
            "invoice_detail" => array(
                "label" => "Invoice detail",
                "module" => Module::SALES,
                "module_name" => "Sales",
                "setting" => UserSettings::SALE,
                "handler" => "invoiceDetailTool",
                "keywords" => array("invoice", "invoice no", "invoice number", "invoice #", "bill no", "bill number", "voucher no", "voucher number", "invoice detail", "invoice status", "bill detail", "bill dikhao", "बिल"),
                "suggestion" => "Invoice no \"INV-001\""
            ),
            "cash_bank_balance" => array(
                "label" => "Cash and bank balance",
                "module" => Module::ACCOUNTING,
                "module_name" => "Accounting",
                "setting" => UserSettings::LEDGER_MASTER,
                "handler" => "cashBankBalanceTool",
                "keywords" => array("bank", "cash", "balance", "cash bank", "cash balance", "bank balance", "नकद", "बैंक"),
                "suggestion" => "Cash bank balance"
            ),
            "profit_summary" => array(
                "label" => "Profit summary",
                "module" => Module::SALES,
                "module_name" => "Sales",
                "setting" => UserSettings::SALE,
                "handler" => "profitSummaryTool",
                "keywords" => array("profit", "margin", "munafa", "kitna munafa", "labh", "मुनाफा", "लाभ"),
                "suggestion" => "Profit this month"
            ),
            "explain_metric" => array(
                "label" => "Explain number",
                "module" => NULL,
                "module_name" => "Analysis",
                "setting" => NULL,
                "handler" => "explainMetricTool",
                "keywords" => array("explain", "why", "breakdown", "calculate", "calculated", "reason", "low", "high", "kam", "jyada", "profit low", "gst payable", "explain total", "explain this number"),
                "all" => array(array("explain", "profit"), array("why", "profit"), array("explain", "gst"), array("how", "calculated"), array("breakdown", "total")),
                "suggestion" => "Explain profit this month"
            ),
            "gst_summary" => array(
                "label" => "GST summary",
                "module" => Module::ACCOUNTING,
                "module_name" => "Accounting",
                "setting" => UserSettings::LEDGER_MASTER,
                "handler" => "gstSummaryTool",
                "keywords" => array("gst", "tax summary", "tax report", "output tax", "input tax", "tax kitna", "जीएसटी", "टैक्स"),
                "suggestion" => "GST summary this month"
            ),
            "party_ledger_statement" => array(
                "label" => "Party ledger statement",
                "module" => Module::ACCOUNTING,
                "module_name" => "Accounting",
                "setting" => UserSettings::LEDGER_MASTER,
                "handler" => "partyLedgerStatementTool",
                "keywords" => array("ledger statement", "ledger of", "ledger for", "ka ledger", "khata", "hisab", "party ka hisab", "खाता", "हिसाब"),
                "suggestion" => "Ledger of \"Party Name\""
            ),
            "item_stock_movement" => array(
                "label" => "Item stock movement",
                "module" => Module::INVENTORY,
                "module_name" => "Inventory",
                "setting" => UserSettings::INVENTORY_STOCK,
                "handler" => "itemStockMovementTool",
                "keywords" => array("stock movement", "item movement", "movement of", "stock ka hisab", "item ka stock", "माल का हिसाब"),
                "suggestion" => "Stock movement for \"Item Name\""
            ),
            "dead_stock" => array(
                "label" => "Dead stock",
                "module" => Module::INVENTORY,
                "module_name" => "Inventory",
                "setting" => UserSettings::INVENTORY_REPORTS,
                "handler" => "deadStockItemsTool",
                "keywords" => array("dead stock", "non moving", "non-moving", "slow moving", "nahi bik raha", "slow item"),
                "suggestion" => "Dead stock items"
            ),
            "near_expiry" => array(
                "label" => "Near expiry stock",
                "module" => Module::INVENTORY,
                "module_name" => "Inventory",
                "setting" => UserSettings::INVENTORY_STOCK,
                "handler" => "nearExpiryItemsTool",
                "keywords" => array("near expiry", "near expire", "expiry", "expire", "expire hone wala", "expiry wala", "एक्सपायरी"),
                "suggestion" => "Near expiry items"
            ),
            "unpaid_invoices" => array(
                "label" => "Unpaid invoices",
                "module" => Module::SALES,
                "module_name" => "Sales",
                "setting" => UserSettings::SALE,
                "handler" => "unpaidInvoicesTool",
                "keywords" => array("unpaid invoice", "pending invoice", "overdue invoice", "baaki invoice", "pending bill", "बकाया बिल"),
                "suggestion" => "Unpaid invoices"
            ),
            "monthly_comparison" => array(
                "label" => "Monthly comparison",
                "module" => Module::SALES,
                "module_name" => "Sales",
                "setting" => UserSettings::SALE,
                "handler" => "monthlyComparisonTool",
                "keywords" => array("monthly", "month wise", "month-wise", "comparison", "mahine wise", "mahina compare", "महीनेवार"),
                "suggestion" => "Monthly comparison"
            ),
            "sales_by_customer" => array(
                "label" => "Sales by customer",
                "module" => Module::SALES,
                "module_name" => "Sales",
                "setting" => UserSettings::SALE,
                "handler" => "partySalesTool",
                "keywords" => array("top customer", "top customers", "customer sale", "customer sales", "sales by customer", "party wise sale", "party-wise sale", "sabse bada customer", "customer wise bikri"),
                "all" => array(array("customer", "sale"), array("party", "sale"), array("customer", "revenue"), array("customer", "bikri")),
                "suggestion" => "Top customers by sale"
            ),
            "purchase_by_supplier" => array(
                "label" => "Purchase by supplier",
                "module" => Module::PURCHASE,
                "module_name" => "Purchase",
                "setting" => UserSettings::PURCHASE,
                "handler" => "partyPurchaseTool",
                "keywords" => array("top supplier", "top suppliers", "supplier purchase", "purchase by supplier", "vendor purchase", "supplier wise kharid", "sabse bada supplier"),
                "all" => array(array("supplier", "purchase"), array("vendor", "purchase"), array("supplier", "kharid")),
                "suggestion" => "Top suppliers by purchase"
            ),
            "report_builder" => array(
                "label" => "Report builder",
                "module" => NULL,
                "module_name" => "Reports",
                "setting" => NULL,
                "handler" => "reportBuilderTool",
                "keywords" => array("show report", "open report", "build report", "make report", "report builder", "report for", "show sale by", "sales by", "purchase by", "with profit", "filter report", "party wise item", "customer item report", "supplier item report", "profit by item", "profit by customer", "stock movement report", "dead stock report", "expiry report"),
                "all" => array(array("show", "by"), array("report", "by"), array("open", "report"), array("build", "report"), array("party", "item"), array("profit", "item"), array("stock", "movement")),
                "suggestion" => "Show sale by customer last 3 months with profit"
            ),
            "hr_summary" => array(
                "label" => "HR summary",
                "module" => Module::HR_PAYROLL,
                "module_name" => "HR Payroll",
                "setting" => UserSettings::HR_REPORTS,
                "handler" => "hrSummaryTool",
                "keywords" => array("hr summary", "human resource", "employee summary", "employee count", "attendance summary", "payroll summary", "leave summary", "employee", "attendance", "payroll", "leave"),
                "suggestion" => "HR summary"
            ),
            "hotel_summary" => array(
                "label" => "Hotel summary",
                "module" => Module::ROOM_BOOKING,
                "module_name" => "Hotel",
                "setting" => UserSettings::HOTEL_REPORTS,
                "handler" => "hotelSummaryTool",
                "keywords" => array("hotel summary", "room summary", "booking summary", "occupancy summary", "housekeeping summary", "hotel", "room booking", "rooms", "occupancy", "housekeeping"),
                "suggestion" => "Hotel summary"
            ),
            "crm_summary" => array(
                "label" => "CRM summary",
                "module" => Module::CRM,
                "module_name" => "CRM",
                "setting" => UserSettings::LEADS,
                "handler" => "crmSummaryTool",
                "keywords" => array("crm summary", "lead summary", "leads summary", "activity summary", "followup summary", "crm", "lead", "leads", "deal", "activity", "followup"),
                "suggestion" => "CRM summary"
            ),
            "optical_summary" => array(
                "label" => "Optical summary",
                "module" => Module::OPTICAL,
                "module_name" => "Optical",
                "setting" => UserSettings::OPTICAL_REPORTS,
                "handler" => "opticalSummaryTool",
                "keywords" => array("optical summary", "optical order summary", "lab summary", "appointment summary", "optical", "spectacle", "prescription", "lab job", "appointment", "warranty"),
                "suggestion" => "Optical summary"
            ),
            "production_summary" => array(
                "label" => "Production summary",
                "module" => Module::MANUFACTURING,
                "module_name" => "Manufacturing",
                "setting" => UserSettings::PRODUCTION_REPORTS,
                "handler" => "productionSummaryTool",
                "keywords" => array("production summary", "manufacturing summary", "bom summary", "production order summary", "production", "manufacturing", "bom", "work order", "consumption", "output"),
                "suggestion" => "Production summary"
            ),
            "banking_summary" => array(
                "label" => "Banking summary",
                "module" => Module::ACCOUNTING,
                "module_name" => "Accounting",
                "setting" => UserSettings::LEDGER_MASTER,
                "handler" => "bankingSummaryTool",
                "keywords" => array("banking summary", "bank feed summary", "reconciliation summary", "brs summary", "banking", "bank feed", "reconciliation", "brs", "cheque", "pdc"),
                "suggestion" => "Banking summary"
            )
        );
    }
}

?>
