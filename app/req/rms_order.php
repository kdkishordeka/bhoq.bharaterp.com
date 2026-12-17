<?php

class rms_order extends Controller {

    const OPERATIONS_SCHEMA_VERSION = 5;
    const REFUND_ACCOUNTING_SCHEMA_VERSION = 9;

    private $database = NULL;
    private $userId = 1;
    private $fy = "";
    private $activeOperation = null;
    private $operationStore = null;

    public function index() {
        
    }

    private function sendRestaurantWhatsAppAlert($master, $event) {
        if (!is_array($master) || !class_exists("OpenMarketing")) {
            return false;
        }

        $phone = trim((string) (isset($master["BUYER_PHONE_NO"]) ? $master["BUYER_PHONE_NO"] : ""));
        if ($phone === "") {
            return false;
        }

        try {
            $name = trim((string) (isset($master["BUYER_NAME"]) ? $master["BUYER_NAME"] : ""));
            $name = $name !== "" ? $name : "Guest";
            $company = class_exists("Session") && method_exists("Session", "getCompanyName") ? trim((string) Session::getCompanyName()) : "our restaurant";
            $company = $company !== "" ? $company : "our restaurant";
            $orderNo = trim((string) (isset($master["VCH_NO"]) ? $master["VCH_NO"] : ""));
            $orderNo = $orderNo !== "" ? $orderNo : "#" . intval(isset($master["ID"]) ? $master["ID"] : 0);
            $mode = strtoupper(trim((string) (isset($master["DELIVERY_MODE"]) ? $master["DELIVERY_MODE"] : "DINE_IN")));
            $modeLabel = $mode === "DELIVERY" ? "delivery" : ($mode === "TAKEAWAY" ? "takeaway" : "dine-in");
            $amountValue = isset($master["GRAND_TOTAL"]) && floatval($master["GRAND_TOTAL"]) > 0 ? $master["GRAND_TOTAL"] : (isset($master["TOTAL_AMOUNT"]) ? $master["TOTAL_AMOUNT"] : 0);
            $amount = number_format(floatval($amountValue), 2);
            $event = strtoupper(trim((string) $event));

            if ($event === "PREPARING") {
                $message = "Hello {$name}, your {$modeLabel} order {$orderNo} at {$company} is now being prepared.";
            } else if ($event === "READY") {
                $message = "Hello {$name}, your order {$orderNo} at {$company} is ready. Please collect it or wait for dispatch.";
            } else if ($event === "DISPATCHED") {
                $message = "Hello {$name}, your order {$orderNo} from {$company} is on the way.";
            } else if ($event === "DELIVERED") {
                $message = "Hello {$name}, your order {$orderNo} from {$company} has been delivered. Thank you for ordering with us.";
            } else if ($event === "CANCELLED") {
                $reason = trim((string) (isset($master["CANCEL_REASON"]) ? $master["CANCEL_REASON"] : ""));
                $message = "Hello {$name}, your order {$orderNo} at {$company} has been cancelled." . ($reason !== "" ? " Reason: {$reason}" : "");
            } else if ($event === "ACCEPTED") {
                $message = "Hello {$name}, your order {$orderNo} at {$company} has been accepted. We will update you when it is ready.";
            } else {
                $message = "Hello {$name}, your {$modeLabel} order {$orderNo} has been received by {$company}. Amount: ₹{$amount}. We will keep you updated here.";
            }

            return OpenMarketing::sendTextAlert($phone, $message, $this->database);
        } catch (Throwable $e) {
            error_log("Restaurant WhatsApp alert failed: " . $e->getMessage());
            return false;
        }
    }

    public function create($table_uuid = "") {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        if (trim($table_uuid) === "") {
            $table_uuid = trim(strval(filter_input(INPUT_POST, "table_uuid")));
        }
        if (trim($table_uuid) === "") {
            $table_uuid = trim(strval(filter_input(INPUT_GET, "table_uuid")));
        }

        $db = new DbCompanyLoader($this->database);
        $voucher_setup = $db->select([" * "], "INV_VOUCHER_TYPES")->where(["ID" => voucherGroup::COUNTER_SALE])->fetchRow();
        $table = $table_uuid !== "" ? $db->select([' * '], "TABLES")->filter("(UUID = ? OR ID = ?)", [$table_uuid, intval($table_uuid)])->fetchRow() : array();
        $table = $table ? $table : array();
        $tables = $db->select([" * "], "TABLES")->where(["IS_ACTIVE" => 1])->fetchAll();
        $tables = is_array($tables) ? $tables : array();
        $tableId = isset($table["ID"]) ? intval($table["ID"]) : 0;
        $activeTableWaiterId = $this->active_table_waiter_id($tableId);
        $users = $this->get_rms_waiter_users_list($activeTableWaiterId);

        $requestedMenuId = intval(filter_input(INPUT_POST, "MENU_ID"));
        if ($requestedMenuId <= 0) {
            $requestedMenuId = intval(filter_input(INPUT_GET, "MENU_ID"));
        }
        $selectedMenu = RmsMenuService::resolveMenuForNewOrder($this->database, $requestedMenuId, "RESTAURANT", "DINE_IN");
        $products = RmsMenuService::getMenuItems($this->database, intval($selectedMenu["ID"]));
        $products = $this->enrich_products_availability($products);
        $categories = $db->select([" * "], tableName::INVENTORY_CATEGORY)->where(["IS_ACTIVE" => 1, "TYPE" => "CATEGORY"])->order("NAME", "ASC")->fetchAll();
        $categories = is_array($categories) ? $categories : array();

        $paidAddons = $this->get_paid_addons_data();
        $priceRules = $this->get_price_rules_data();
        $rmsSettings = $this->get_rms_settings_data();

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = array(
            "voucher_setup" => $voucher_setup ? $voucher_setup : array(),
            "table" => $table,
            "tables" => $tables,
            "activeTableWaiterId" => $activeTableWaiterId,
            "users" => $users,
            "products" => $products,
            "menu" => $selectedMenu,
            "categories" => $categories,
            "paidAddons" => $paidAddons,
            "priceRules" => $priceRules,
            "rmsSettings" => $rmsSettings
        );
        $this->send_response($response);
    }

    public function update($master_uuid = "") {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        if (trim($master_uuid) === "") {
            $master_uuid = trim(strval(filter_input(INPUT_POST, "master_uuid")));
        }
        if (trim($master_uuid) === "") {
            $master_uuid = trim(strval(filter_input(INPUT_GET, "master_uuid")));
        }

        $db = new DbCompanyLoader($this->database);
        $master = $db->select([" * "], "INV_VOUCHER_MASTER_ORDER")
                ->filter("(UUID = ? OR ID = ?) AND IS_ACTIVE = ?", [$master_uuid, intval($master_uuid), 1])
                ->fetchRow();

        if (!$master) {
            $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_NOT_FOUND";
            $this->send_response($response);
            return;
        }

        $master["VCH_GROUP"] = voucherGroup::KOT;
        $master["VOUCHER_GROUP"] = voucherGroup::KOT;
        $master["VCH_TYPE"] = "KOT";
        $master["CATEGORY"] = "KOT";

        $masterId = intval($master["ID"]);
        $this->ensure_order_item_columns();
        $this->ensure_kitchen_stations_table();
        $items = $db->select([
                    "ID", "MASTER_ID", "TABLE_ID", "MODULE_TYPE", "MODULE_ID", "LONGDATE",
                    "LEDGER_ID", "LEDGER_NAME", "VCH_TYPE", "VCH_NO", "VOUCHER_GROUP",
                    "CATEGORY", "ITEM_ID", "ITEM_CODE", "ITEM_NAME", "PRICING_ID", "PACKING",
                    "PACKING_UNIT", "BATCH_NO", "HSN_CODE", "GODOWN_ID", "DESCRIPTION", "COURSE_NAME",
                    "QNTY_BILLED", "IO_TYPE", "QNTY", "QNTY_CAL", "UNIT", "ALT_UNIT",
                    "UNIT_CONVERSION", "MRP", "PRICE", "PRICE_INCL_TAX", "PRICE_EXCL_TAX",
                    "COST", "COST_INCL_TAX", "COST_EXCL_TAX", "TAX_CLASS", "TAX_TYPE",
                    "TAX_PERCENTAGE", "GST_PERCENTAGE", "VAT_TAX_PERCENTAGE", "CESS_PERCENTAGE",
                    "TAX_AMOUNT", "CGST_AMOUNT", "SGST_AMOUNT", "IGST_AMOUNT", "VAT_AMOUNT",
                    "CESS_AMOUNT", "MRP_TOTAL", "BILLED_AMOUNT", "BILLED_AMOUNT_INCL_TAX",
                    "BILLED_AMOUNT_EXCL_TAX", "ITEM_TOTAL", "ITEM_TOTAL_INCL_TAX",
                    "ITEM_TOTAL_EXCL_TAX", "TOTAL_TAX_AMOUNT", "TOTAL_CGST_VALUE",
                    "TOTAL_SGST_VALUE", "TOTAL_IGST_VALUE", "TOTAL_GST_AMOUNT",
                    "TOTAL_VAT_AMOUNT", "TOTAL_CESS_AMOUNT", "TOTAL_TAX", "TOTAL_AMOUNT",
                    "TOTAL_AMOUNT_INCL_TAX", "TOTAL_AMOUNT_EXCL_TAX", "COST_TOTAL",
                    "COST_TOTAL_INCL_TAX", "COST_TOTAL_EXCL_TAX", "KITCHEN_STATION", "RMS_MENU_ID", "RMS_MENU_ITEM_ID",
                    "RMS_MENU_SECTION_ID", "RMS_MENU_NAME", "RMS_MENU_ITEM_NAME", "RMS_MENU_PRICE", "KITCHEN_STATUS",
                    "KITCHEN_STATUS_ON", "KITCHEN_STATUS_BY"
                        ], "INV_VOUCHER_ITEM_ORDER")
                ->where(["MASTER_ID" => $masterId, "IS_ACTIVE" => 1])
                ->fetchAll();
        $items = is_array($items) ? $items : array();
        $this->enrich_kitchen_station_items($items);
        $master["ITEMS"] = $items;

        $table = $db->select([' * '], "TABLES")->where(["ID" => intval($master["TABLE_ID"])])->fetchRow();
        $table = $table ? $table : array();
        $tables = $db->select([" * "], "TABLES")->where(["IS_ACTIVE" => 1])->fetchAll();
        $tables = is_array($tables) ? $tables : array();
        $selectedMenu = RmsMenuService::resolveMenu($this->database, intval(isset($master["RMS_MENU_ID"]) ? $master["RMS_MENU_ID"] : 0), "RESTAURANT", isset($master["DELIVERY_MODE"]) ? $master["DELIVERY_MODE"] : "DINE_IN");
        $master["RMS_MENU_ID"] = intval($selectedMenu["ID"]);
        $master["RMS_MENU_NAME"] = isset($selectedMenu["NAME"]) ? $selectedMenu["NAME"] : "";
        $products = RmsMenuService::getMenuItems($this->database, intval($selectedMenu["ID"]));
        $products = $this->enrich_products_availability($products);
        $categories = $db->select([" * "], tableName::INVENTORY_CATEGORY)->where(["IS_ACTIVE" => 1, "TYPE" => "CATEGORY"])->order("NAME", "ASC")->fetchAll();
        $categories = is_array($categories) ? $categories : array();
        $users = $this->get_rms_waiter_users_list(isset($master["WAITER_ID"]) ? intval($master["WAITER_ID"]) : 0);

        $paidAddons = $this->get_paid_addons_data();
        $priceRules = $this->get_price_rules_data();
        $rmsSettings = $this->get_rms_settings_data();

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = array(
            "master" => $master,
            "table" => $table,
            "tables" => $tables,
            "products" => $products,
            "menu" => $selectedMenu,
            "categories" => $categories,
            "users" => $users,
            "paidAddons" => $paidAddons,
            "priceRules" => $priceRules,
            "rmsSettings" => $rmsSettings
        );
        $this->send_response($response);
    }

    private function get_rms_waiter_users_list($selectedUserId = 0) {
        $db = new DbCompanyLoader($this->database);
        $columns = ["ID", "UUID", "NAME", "EMAIL", "PHONE", "ACCESS", "CREATE_BY", "CREATE_ON", "UPDATE_BY", "UPDATE_ON", "IS_ACTIVE"];
        $rows = $db->select($columns, tableName::T_USERS)
                ->filter(" ( ACCESS = ? OR ACCESS = ? ) AND IS_ACTIVE = ? ", ["WAITER", "CLEANER", 1])
                ->order("NAME", "ASC")
                ->fetchAll();
        $rows = is_array($rows) ? $rows : array();

        $selectedUserId = intval($selectedUserId);
        if ($selectedUserId <= 0) {
            return $rows;
        }

        foreach ($rows as $row) {
            if (intval($row["ID"]) === $selectedUserId) {
                return $rows;
            }
        }

        $selectedUser = $db->select($columns, tableName::T_USERS)->where(["ID" => $selectedUserId])->fetchRow();
        if ($selectedUser) {
            $name = trim(isset($selectedUser["NAME"]) ? $selectedUser["NAME"] : "");
            $selectedUser["NAME"] = ($name !== "" ? $name : "User #" . $selectedUserId) . " (Inactive/role changed)";
            array_unshift($rows, $selectedUser);
        }
        return $rows;
    }

    private function enrich_products_availability($products, $checkSchema = true) {
        $products = is_array($products) ? $products : array();
        if ($checkSchema) {
            $this->ensure_item_availability_table();
            $this->ensure_recipe_tables();
        }
        $availability = $this->item_availability_map($checkSchema);

        foreach ($products as $index => $product) {
            $pricingId = intval(isset($product["ID"]) ? $product["ID"] : 0);
            $row = isset($availability[$pricingId]) ? $availability[$pricingId] : array();
            $status = strtoupper(trim(isset($row["STATUS"]) ? $row["STATUS"] : "AVAILABLE"));
            if ($status !== "UNAVAILABLE") {
                $status = "AVAILABLE";
            }
            $recipeStatus = $this->recipe_stock_status_for_pricing($pricingId, 1, $checkSchema);
            if ($status !== "UNAVAILABLE" && !$recipeStatus["OK"]) {
                $status = "UNAVAILABLE";
                $firstShortage = isset($recipeStatus["SHORTAGES"][0]) ? $recipeStatus["SHORTAGES"][0] : array();
                $row["REASON"] = "Ingredient shortage: " . (isset($firstShortage["RAW_ITEM_NAME"]) ? $firstShortage["RAW_ITEM_NAME"] : "raw material");
            }
            $products[$index]["AVAILABILITY_ID"] = intval(isset($row["ID"]) ? $row["ID"] : 0);
            $products[$index]["STATUS"] = $status;
            $products[$index]["REASON"] = isset($row["REASON"]) ? $row["REASON"] : "";
            $products[$index]["RMS_AVAILABILITY_STATUS"] = $status;
            $products[$index]["RMS_UNAVAILABLE"] = $status === "UNAVAILABLE" ? 1 : 0;
            $products[$index]["RMS_RECIPE_HAS_SHORTAGE"] = !$recipeStatus["OK"] ? 1 : 0;
        }
        return $products;
    }

    private function get_paid_addons_data() {
        $this->ensure_paid_addons_table();
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(["ID", "ADDON_NAME", "AMOUNT", "ITEM_ID", "PRICING_ID", "SORT_ORDER"], tableName::RMS_PAID_ADDONS)
                ->where(["IS_ACTIVE" => 1])
                ->order("SORT_ORDER, ADDON_NAME", "ASC")
                ->fetchAll();
        return is_array($rows) ? $rows : array();
    }

    private function get_price_rules_data() {
        $this->ensure_price_rules_table();
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(["ID", "RULE_NAME", "APPLY_ON", "CATEGORY_ID", "SUBCATEGORY_ID", "ITEM_ID", "PRICING_ID", "DISCOUNT_TYPE", "DISCOUNT_VALUE", "START_TIME", "END_TIME", "DAYS_OF_WEEK", "DELIVERY_MODE", "SORT_ORDER"], tableName::RMS_PRICE_RULES)
                ->where(["IS_ACTIVE" => 1])
                ->order("SORT_ORDER, RULE_NAME", "ASC")
                ->fetchAll();
        return is_array($rows) ? $rows : array();
    }

    private function get_rms_settings_data() {
        return $this->rms_settings();
    }

    public function get_order_details($master_uuid = "") {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        if (trim($master_uuid) === "") {
            $master_uuid = trim(strval(filter_input(INPUT_POST, "master_uuid")));
        }
        if (trim($master_uuid) === "") {
            $master_uuid = trim(strval(filter_input(INPUT_GET, "master_uuid")));
        }
        if (trim($master_uuid) === "") {
            $master_uuid = trim(strval(filter_input(INPUT_POST, "id")));
        }
        if (trim($master_uuid) === "") {
            $master_uuid = trim(strval(filter_input(INPUT_GET, "id")));
        }

        $db = new DbCompanyLoader($this->database);
        $master = $db->select([" * "], "INV_VOUCHER_MASTER_ORDER")
                ->filter("(UUID = ? OR ID = ?) AND IS_ACTIVE = ?", [$master_uuid, intval($master_uuid), 1])
                ->fetchRow();

        if (!$master) {
            $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_NOT_FOUND";
            $this->send_response($response);
            return;
        }

        $masterId = intval($master["ID"]);
        $this->ensure_order_item_columns();
        $this->ensure_kitchen_stations_table();
        $items = $db->select([
                    "ID", "MASTER_ID", "TABLE_ID", "MODULE_TYPE", "MODULE_ID", "LONGDATE",
                    "LEDGER_ID", "LEDGER_NAME", "VCH_TYPE", "VCH_NO", "VOUCHER_GROUP",
                    "CATEGORY", "ITEM_ID", "ITEM_CODE", "ITEM_NAME", "PRICING_ID", "PACKING",
                    "PACKING_UNIT", "BATCH_NO", "HSN_CODE", "GODOWN_ID", "DESCRIPTION", "COURSE_NAME",
                    "QNTY_BILLED", "IO_TYPE", "QNTY", "QNTY_CAL", "UNIT", "ALT_UNIT",
                    "UNIT_CONVERSION", "MRP", "PRICE", "PRICE_INCL_TAX", "PRICE_EXCL_TAX",
                    "COST", "COST_INCL_TAX", "COST_EXCL_TAX", "TAX_CLASS", "TAX_TYPE",
                    "TAX_PERCENTAGE", "GST_PERCENTAGE", "VAT_TAX_PERCENTAGE", "CESS_PERCENTAGE",
                    "TAX_AMOUNT", "CGST_AMOUNT", "SGST_AMOUNT", "IGST_AMOUNT", "VAT_AMOUNT",
                    "CESS_AMOUNT", "MRP_TOTAL", "BILLED_AMOUNT", "BILLED_AMOUNT_INCL_TAX",
                    "BILLED_AMOUNT_EXCL_TAX", "ITEM_TOTAL", "ITEM_TOTAL_INCL_TAX",
                    "ITEM_TOTAL_EXCL_TAX", "TOTAL_TAX_AMOUNT", "TOTAL_CGST_VALUE",
                    "TOTAL_SGST_VALUE", "TOTAL_IGST_VALUE", "TOTAL_GST_AMOUNT",
                    "TOTAL_VAT_AMOUNT", "TOTAL_CESS_AMOUNT", "TOTAL_TAX", "TOTAL_AMOUNT",
                    "TOTAL_AMOUNT_INCL_TAX", "TOTAL_AMOUNT_EXCL_TAX", "COST_TOTAL",
                    "COST_TOTAL_INCL_TAX", "COST_TOTAL_EXCL_TAX", "KITCHEN_STATION", "KITCHEN_STATUS",
                    "KITCHEN_STATUS_ON", "KITCHEN_STATUS_BY"
                        ], "INV_VOUCHER_ITEM_ORDER")
                ->where(["MASTER_ID" => $masterId, "IS_ACTIVE" => 1])
                ->fetchAll();
        $items = is_array($items) ? $items : array();
        $this->enrich_kitchen_station_items($items);

        $table = $db->select([' * '], "TABLES")->where(["ID" => intval($master["TABLE_ID"])])->fetchRow();
        $waiter = intval($master["WAITER_ID"]) > 0 ? $db->select(["ID", "NAME", "PHONE"], tableName::T_USERS)->where(["ID" => intval($master["WAITER_ID"])])->fetchRow() : array();

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = array(
            "master" => $master,
            "items" => $items,
            "table" => $table ? $table : array(),
            "waiter" => $waiter ? $waiter : array()
        );
        $this->send_response($response);
    }

    public function get_tables_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $tables = $db->select([" * "], "TABLES")->where(["IS_ACTIVE" => 1])->order("SECTION, TABLE_NUMBER", "ASC")->fetchAll();
        $tables = is_array($tables) ? $tables : array();

        foreach ($tables as $index => $tbl) {
            $tableId = intval($tbl["ID"]);
            $runningKot = $db->select(["ID", "UUID", "VCH_NO", "GRAND_TOTAL", "ITEM_COUNT", "GUEST_COUNT", "WAITER_ID", "CREATE_ON"], tableName::INV_VOUCHER_MASTER_ORDER)
                    ->where(["TABLE_ID" => $tableId, "VCH_TYPE" => "KOT", "VCH_STATUS" => "UNBILLED", "IS_ACTIVE" => 1])
                    ->order("ID", "DESC")
                    ->fetchRow();

            $tables[$index]["RUNNING_KOT"] = $runningKot ? $runningKot : NULL;
            $tables[$index]["IS_OCCUPIED"] = $runningKot ? 1 : 0;
            $waiterId = $runningKot ? intval($runningKot["WAITER_ID"]) : 0;
            $waiter = $waiterId > 0 ? $db->select(["ID", "NAME"], tableName::T_USERS)->where(["ID" => $waiterId])->fetchRow() : null;
            $tables[$index]["WAITER_NAME"] = $waiter && isset($waiter["NAME"]) ? $waiter["NAME"] : "";
        }

        $response["SUCCESS"] = count($tables);
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $tables;
        $this->send_response($response);
    }

    public function save_order() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $this->fy = $auth->getFy();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->submit_order_items();
    }

    public function api_cancel_order() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->order_cancel();
    }

    public function api_cancel_order_item() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->order_item_remove();
    }

    public function api_increase_order_item() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->order_item_increase();
    }

    public function get_kds_orders() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->kitchen_orders();
    }

    public function get_paid_addons() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_paid_addons_table();
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(array("ID", "ADDON_NAME", "AMOUNT", "ITEM_ID", "PRICING_ID", "SORT_ORDER"), tableName::RMS_PAID_ADDONS)
                ->where(array("IS_ACTIVE" => 1))
                ->order("SORT_ORDER, ADDON_NAME", "ASC")
                ->fetchAll();

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = is_array($rows) ? $rows : array();
        $this->send_response($response);
    }

    public function save_paid_addon() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_paid_addons_table();
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $arr = is_array($arr) ? $arr : array();
        $id = intval(isset($arr["ID"]) ? $arr["ID"] : 0);
        $name = trim(isset($arr["ADDON_NAME"]) ? $arr["ADDON_NAME"] : "");
        $amount = floatval(isset($arr["AMOUNT"]) ? $arr["AMOUNT"] : 0);
        if ($name === "" || $amount <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_ADDON";
            $this->send_response($response);
            return;
        }

        $columns = array(
            "ADDON_NAME" => $name,
            "AMOUNT" => $amount,
            "ITEM_ID" => intval(isset($arr["ITEM_ID"]) ? $arr["ITEM_ID"] : 0),
            "PRICING_ID" => intval(isset($arr["PRICING_ID"]) ? $arr["PRICING_ID"] : 0),
            "SORT_ORDER" => intval(isset($arr["SORT_ORDER"]) ? $arr["SORT_ORDER"] : 0),
            "IS_ACTIVE" => intval(isset($arr["IS_ACTIVE"]) ? $arr["IS_ACTIVE"] : 1)
        );
        $db = new DbCompanySave($this->database);
        if ($id > 0) {
            $columns["UPDATE_ON"] = time();
            $columns["UPDATE_BY"] = $this->userId;
            $ok = $db->set_table(tableName::RMS_PAID_ADDONS)->set_columns($columns)->update(array("ID" => $id));
            if ($ok > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = $response["MESSAGE"] = "TXN_UPDATED";
            }
        } else {
            $columns["CREATE_ON"] = time();
            $columns["CREATE_BY"] = $this->userId;
            $id = $db->set_table(tableName::RMS_PAID_ADDONS)->set_columns($columns)->insert();
            if ($id > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = $response["MESSAGE"] = "TXN_INSERTED";
            }
        }
        $this->send_response($response);
    }

    public function delete_paid_addon() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_paid_addons_table();
        $id = intval(filter_input(INPUT_POST, "ID"));
        if ($id <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_ADDON";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanySave($this->database);
        $ok = $db->set_table(tableName::RMS_PAID_ADDONS)->set_columns(array(
                    "IS_ACTIVE" => 0,
                    "UPDATE_ON" => time(),
                    "UPDATE_BY" => $this->userId
                ))->update(array("ID" => $id));
        if ($ok > 0) {
            $response["SUCCESS"] = $id;
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_DELETED";
        }
        $this->send_response($response);
    }

    public function get_item_availability() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_item_availability_table();
        $db = new DbCompanyLoader($this->database);
        $products = $db->select(array(" * "), tableName::V_INVENTORY_MASTER)
                ->where(array("IS_ACTIVE" => 1))
                ->order("ITEM_NAME", "ASC")
                ->fetchAll();
        $products = is_array($products) ? $products : array();
        $availability = $this->item_availability_map();

        foreach ($products as $index => $product) {
            $pricingId = intval(isset($product["ID"]) ? $product["ID"] : 0);
            $row = isset($availability[$pricingId]) ? $availability[$pricingId] : array();
            $status = strtoupper(trim(isset($row["STATUS"]) ? $row["STATUS"] : "AVAILABLE"));
            if ($status !== "UNAVAILABLE") {
                $status = "AVAILABLE";
            }
            $recipeStatus = $this->recipe_stock_status_for_pricing($pricingId, 1);
            if ($status !== "UNAVAILABLE" && !$recipeStatus["OK"]) {
                $status = "UNAVAILABLE";
                $firstShortage = isset($recipeStatus["SHORTAGES"][0]) ? $recipeStatus["SHORTAGES"][0] : array();
                $row["REASON"] = "Ingredient shortage: " . (isset($firstShortage["RAW_ITEM_NAME"]) ? $firstShortage["RAW_ITEM_NAME"] : "raw material");
            }
            $products[$index]["AVAILABILITY_ID"] = intval(isset($row["ID"]) ? $row["ID"] : 0);
            $products[$index]["STATUS"] = $status;
            $products[$index]["REASON"] = isset($row["REASON"]) ? $row["REASON"] : "";
            $products[$index]["RMS_AVAILABILITY_STATUS"] = $status;
            $products[$index]["RMS_UNAVAILABLE"] = $status === "UNAVAILABLE" ? 1 : 0;
            $products[$index]["RMS_RECIPE_HAS_SHORTAGE"] = !$recipeStatus["OK"] ? 1 : 0;
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $products;
        $this->send_response($response);
    }

    public function save_item_availability() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_item_availability_table();
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $pricingId = intval(isset($arr["PRICING_ID"]) ? $arr["PRICING_ID"] : 0);
        $status = strtoupper(trim(isset($arr["STATUS"]) ? $arr["STATUS"] : "AVAILABLE"));
        $reason = trim(isset($arr["REASON"]) ? $arr["REASON"] : "");
        if (!in_array($status, array("AVAILABLE", "UNAVAILABLE"), true) || $pricingId <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_ITEM_AVAILABILITY";
            $this->send_response($response);
            return;
        }
        if (strlen($reason) > 160) {
            $reason = substr($reason, 0, 160);
        }

        $db = new DbCompanyLoader($this->database);
        $product = $db->select(array("ID", "INV_ID", "ITEM_NAME"), tableName::V_INVENTORY_MASTER)
                ->where(array("ID" => $pricingId, "IS_ACTIVE" => 1))
                ->fetchRow();
        if (!$product) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PRODUCT_NOT_FOUND";
            $this->send_response($response);
            return;
        }

        $existing = $db->select(array(" * "), tableName::RMS_ITEM_AVAILABILITY)
                ->where(array("PRICING_ID" => $pricingId, "IS_ACTIVE" => 1))
                ->fetchRow();
        $columns = array(
            "ITEM_ID" => intval(isset($product["INV_ID"]) ? $product["INV_ID"] : 0),
            "PRICING_ID" => $pricingId,
            "STATUS" => $status,
            "REASON" => $status === "UNAVAILABLE" ? $reason : "",
            "AVAILABLE_ON" => 0,
            "IS_ACTIVE" => 1
        );

        $save = new DbCompanySave($this->database);
        if ($existing) {
            $columns["UPDATE_ON"] = time();
            $columns["UPDATE_BY"] = $this->userId;
            $save->set_table(tableName::RMS_ITEM_AVAILABILITY)->set_columns($columns)->update(array("ID" => $existing["ID"]));
            $id = intval($existing["ID"]);
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_UPDATED";
        } else {
            $columns["CREATE_ON"] = time();
            $columns["CREATE_BY"] = $this->userId;
            $id = intval($save->set_table(tableName::RMS_ITEM_AVAILABILITY)->set_columns($columns)->insert());
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_INSERTED";
        }

        if ($id > 0) {
            $row = $db->select(array(" * "), tableName::RMS_ITEM_AVAILABILITY)->where(array("ID" => $id))->fetchRow();
            $response["SUCCESS"] = $id;
            $response["RS"] = $row ? $row : $columns;
        }
        $this->send_response($response);
    }

    public function get_recipe_mappings() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_recipe_tables();
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(array(" * "), tableName::T_PRODUCTION_BOM_MASTER)
                ->where(array("IS_ACTIVE" => 1, "IS_CURRENT" => 1))
                ->order("FINISHED_ITEM_NAME", "ASC")
                ->fetchAll();
        $rows = is_array($rows) ? $rows : array();
        foreach ($rows as $index => $row) {
            $status = $this->recipe_stock_status_for_pricing(intval($row["FINISHED_PRICING_ID"]), 1);
            $items = $db->select(array(" * "), tableName::T_PRODUCTION_BOM_ITEMS)
                    ->where(array("BOM_ID" => intval($row["ID"]), "IS_ACTIVE" => 1))
                    ->order("SL_NO", "ASC")
                    ->fetchAll();
            $rows[$index]["RAW_ITEM_COUNT"] = is_array($items) ? count($items) : 0;
            $rows[$index]["HAS_SHORTAGE"] = $status["OK"] ? 0 : 1;
            $rows[$index]["SHORTAGE_ITEMS"] = $status["SHORTAGES"];
            $rows[$index]["ITEMS"] = is_array($items) ? $items : array();
        }

        $response["SUCCESS"] = count($rows) > 0 ? count($rows) : 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $rows;
        $this->send_response($response);
    }

    public function get_recipe_mapping($id = 0) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_recipe_tables();
        $id = intval($id > 0 ? $id : filter_input(INPUT_POST, "ID"));
        if ($id <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "RECIPE_REQUIRED";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $master = $db->select(array(" * "), tableName::T_PRODUCTION_BOM_MASTER)->where(array("ID" => $id, "IS_ACTIVE" => 1))->fetchRow();
        if (!$master) {
            $response["MASSAGE"] = $response["MESSAGE"] = "RECIPE_NOT_FOUND";
            $this->send_response($response);
            return;
        }
        $items = $db->select(array(" * "), tableName::T_PRODUCTION_BOM_ITEMS)
                ->where(array("BOM_ID" => $id, "IS_ACTIVE" => 1))
                ->order("SL_NO", "ASC")
                ->fetchAll();

        $response["SUCCESS"] = $id;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = array("MASTER" => $master, "ITEMS" => is_array($items) ? $items : array());
        $this->send_response($response);
    }

    public function save_recipe_mapping() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_recipe_tables();
        $payload = json_decode(file_get_contents("php://input"), true);
        if (!is_array($payload)) {
            $payload = filter_input_array(INPUT_POST);
        }
        $payload = is_array($payload) ? $payload : array();
        $id = intval(isset($payload["ID"]) ? $payload["ID"] : 0);
        $finishedPricingId = intval(isset($payload["FINISHED_PRICING_ID"]) ? $payload["FINISHED_PRICING_ID"] : 0);
        $standardQty = floatval(isset($payload["STANDARD_QNTY"]) ? $payload["STANDARD_QNTY"] : 1);
        $items = isset($payload["ITEMS"]) && is_array($payload["ITEMS"]) ? $payload["ITEMS"] : array();
        if ($finishedPricingId <= 0 || $standardQty <= 0 || count($items) === 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_RECIPE";
            $this->send_response($response);
            return;
        }

        try {
            $pdo = new DbCompanyLoader($this->database);
            $pdo->beginTransaction();
            $finished = $this->recipe_inventory_row($pdo, $finishedPricingId);
            if (!$finished) {
                throw new Exception("FINISHED_ITEM_NOT_FOUND");
            }
            $old = null;
            $parentId = 0;
            $versionNo = 1;
            if ($id > 0) {
                $old = $pdo->select(array(" * "), tableName::T_PRODUCTION_BOM_MASTER)->where(array("ID" => $id, "IS_ACTIVE" => 1))->fetchRow();
                if (!$old) {
                    throw new Exception("RECIPE_NOT_FOUND");
                }
                $parentId = intval($old["BOM_PARENT_ID"]) > 0 ? intval($old["BOM_PARENT_ID"]) : intval($old["ID"]);
                $versionNo = $this->next_recipe_version_no($pdo, $parentId);
            }

            $now = time();
            $rawRows = array();
            $rawCost = 0;
            foreach ($items as $index => $item) {
                $rawPricingId = intval(isset($item["RAW_PRICING_ID"]) ? $item["RAW_PRICING_ID"] : 0);
                $qty = floatval(isset($item["STANDARD_QNTY"]) ? $item["STANDARD_QNTY"] : 0);
                $waste = floatval(isset($item["WASTAGE_PERCENTAGE"]) ? $item["WASTAGE_PERCENTAGE"] : 0);
                if ($rawPricingId <= 0 || $qty <= 0 || $rawPricingId === $finishedPricingId) {
                    throw new Exception("INVALID_RAW_ITEM");
                }
                $raw = $this->recipe_inventory_row($pdo, $rawPricingId);
                if (!$raw) {
                    throw new Exception("RAW_ITEM_NOT_FOUND");
                }
                $totalRequired = round($qty + (($qty * $waste) / 100), 6);
                $rate = round(floatval(isset($raw["COST_WITHOUT_TAX_SU"]) ? $raw["COST_WITHOUT_TAX_SU"] : 0), 6);
                $amount = round($totalRequired * $rate, 6);
                $rawCost += $amount;
                $rawRows[] = array(
                    "RAW" => $raw,
                    "STANDARD_QNTY" => round($qty, 6),
                    "WASTAGE_PERCENTAGE" => round($waste, 6),
                    "TOTAL_REQUIRED_QNTY" => $totalRequired,
                    "COST_RATE" => $rate,
                    "COST_AMOUNT" => $amount,
                    "GODOWN_ID" => intval(isset($item["GODOWN_ID"]) ? $item["GODOWN_ID"] : 0),
                    "SL_NO" => $index + 1
                );
            }

            if ($id > 0) {
                (new DbCompanySave($this->database))->set_table(tableName::T_PRODUCTION_BOM_MASTER)->set_columns(array(
                    "IS_CURRENT" => 0,
                    "STATUS" => "INACTIVE",
                    "LOCKED_ON" => $now,
                    "LOCKED_BY" => $this->userId,
                    "UPDATE_ON" => $now,
                    "UPDATE_BY" => $this->userId
                ))->update(array("ID" => $id));
            }

            $bomName = trim(isset($payload["BOM_NAME"]) ? $payload["BOM_NAME"] : "");
            if ($bomName === "") {
                $bomName = "Recipe - " . $finished["ITEM_NAME"];
            }
            $columns = array(
                "BOM_NO" => $old && trim($old["BOM_NO"]) !== "" ? $old["BOM_NO"] : "",
                "BOM_PARENT_ID" => $parentId,
                "BOM_NAME" => $bomName,
                "FINISHED_ITEM_ID" => intval($finished["INV_ID"]),
                "FINISHED_PRICING_ID" => $finishedPricingId,
                "FINISHED_ITEM_CODE" => isset($finished["ITEM_CODE"]) ? $finished["ITEM_CODE"] : "",
                "FINISHED_ITEM_NAME" => isset($finished["ITEM_NAME"]) ? $finished["ITEM_NAME"] : "",
                "FINISHED_UNIT" => isset($finished["UNIT"]) ? $finished["UNIT"] : "",
                "STANDARD_QNTY" => $standardQty,
                "TOTAL_STANDARD_COST" => round($rawCost, 6),
                "COST_PER_UNIT" => $standardQty > 0 ? round($rawCost / $standardQty, 6) : 0,
                "VERSION_NO" => $versionNo,
                "EFFECTIVE_FROM" => strtotime(date("Y-m-d")),
                "EFFECTIVE_TO" => 0,
                "IS_CURRENT" => 1,
                "STATUS" => "ACTIVE",
                "NOTES" => trim(isset($payload["NOTES"]) ? $payload["NOTES"] : ""),
                "CREATE_ON" => $now,
                "CREATE_BY" => $this->userId,
                "UPDATE_ON" => $now,
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );
            $save = new DbCompanySave($this->database);
            $newId = intval($save->set_table(tableName::T_PRODUCTION_BOM_MASTER)->set_columns($columns)->insert());
            if ($newId <= 0) {
                throw new Exception("RECIPE_SAVE_FAILED");
            }
            if ($columns["BOM_PARENT_ID"] <= 0) {
                $save->set_table(tableName::T_PRODUCTION_BOM_MASTER)->set_columns(array("BOM_PARENT_ID" => $newId, "BOM_NO" => "RCP-" . $newId))->update(array("ID" => $newId));
            }
            foreach ($rawRows as $row) {
                $raw = $row["RAW"];
                $save->set_table(tableName::T_PRODUCTION_BOM_ITEMS)->set_columns(array(
                    "BOM_ID" => $newId,
                    "RAW_ITEM_ID" => intval($raw["INV_ID"]),
                    "RAW_PRICING_ID" => intval($raw["ID"]),
                    "RAW_ITEM_CODE" => isset($raw["ITEM_CODE"]) ? $raw["ITEM_CODE"] : "",
                    "RAW_ITEM_NAME" => isset($raw["ITEM_NAME"]) ? $raw["ITEM_NAME"] : "",
                    "RAW_UNIT" => isset($raw["UNIT"]) ? $raw["UNIT"] : "",
                    "STANDARD_QNTY" => $row["STANDARD_QNTY"],
                    "WASTAGE_PERCENTAGE" => $row["WASTAGE_PERCENTAGE"],
                    "TOTAL_REQUIRED_QNTY" => $row["TOTAL_REQUIRED_QNTY"],
                    "COST_RATE" => $row["COST_RATE"],
                    "COST_AMOUNT" => $row["COST_AMOUNT"],
                    "GODOWN_ID" => $row["GODOWN_ID"],
                    "SL_NO" => $row["SL_NO"],
                    "CREATE_ON" => $now,
                    "CREATE_BY" => $this->userId,
                    "UPDATE_ON" => $now,
                    "UPDATE_BY" => $this->userId,
                    "IS_ACTIVE" => 1
                ))->insert();
            }
            $pdo->commit();
            $response["SUCCESS"] = $newId;
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = array("ID" => $newId);
        } catch (Exception $ex) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response["MASSAGE"] = $response["MESSAGE"] = $ex->getMessage();
        }
        $this->send_response($response);
    }

    public function delete_recipe_mapping() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }
        $this->ensure_recipe_tables();
        $id = intval(filter_input(INPUT_POST, "ID"));
        if ($id <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "RECIPE_REQUIRED";
            $this->send_response($response);
            return;
        }
        $ok = (new DbCompanySave($this->database))->set_table(tableName::T_PRODUCTION_BOM_MASTER)->set_columns(array(
                    "IS_ACTIVE" => 0,
                    "STATUS" => "INACTIVE",
                    "UPDATE_ON" => time(),
                    "UPDATE_BY" => $this->userId
                ))->update(array("ID" => $id));
        if ($ok > 0) {
            $response["SUCCESS"] = $id;
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        }
        $this->send_response($response);
    }

    public function get_recipe_stock_movements() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_recipe_tables();
        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }
        $status = strtoupper(trim(isset($arr["status"]) ? $arr["status"] : "ALL"));
        $search = trim(isset($arr["search"]) ? $arr["search"] : "");

        $where = array("M.IS_ACTIVE = 1", "M.CREATE_ON BETWEEN ? AND ?");
        $params = array($from, $to);
        if ($status === "ACTIVE") {
            $where[] = "M.IS_REVERSED = 0";
        } else if ($status === "REVERSED") {
            $where[] = "M.IS_REVERSED = 1";
        }
        if ($search !== "") {
            $where[] = "(M.FINISHED_ITEM_NAME LIKE ? OR M.RAW_ITEM_NAME LIKE ? OR VM.VCH_NO LIKE ? OR VM.BUYER_NAME LIKE ?)";
            $term = "%" . $search . "%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $pdo = new DbCompanyLoader($this->database);
        $sql = "SELECT M.*, VM.VCH_NO, VM.LONGDATE, VM.VCH_STATUS, VM.BUYER_NAME,
                       U.NAME AS CREATE_BY_NAME, RU.NAME AS REVERSED_BY_NAME
                FROM " . tableName::T_RMS_RECIPE_STOCK_MOVEMENTS . " M
                LEFT JOIN " . tableName::T_INV_VOUCHER_MASTER . " VM ON VM.ID = M.SALE_MASTER_ID
                LEFT JOIN " . tableName::T_USERS . " U ON U.ID = M.CREATE_BY
                LEFT JOIN " . tableName::T_USERS . " RU ON RU.ID = M.REVERSED_BY
                WHERE " . implode(" AND ", $where) . "
                ORDER BY M.CREATE_ON DESC, M.ID DESC
                LIMIT 500";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $rows = is_array($rows) ? $rows : array();

        $summary = array("ROW_COUNT" => count($rows), "TOTAL_QNTY" => 0, "TOTAL_AMOUNT" => 0, "ACTIVE_COUNT" => 0, "REVERSED_COUNT" => 0);
        foreach ($rows as $index => $row) {
            $qty = floatval(isset($row["QNTY"]) ? $row["QNTY"] : 0);
            $amount = floatval(isset($row["AMOUNT"]) ? $row["AMOUNT"] : 0);
            $summary["TOTAL_QNTY"] += $qty;
            $summary["TOTAL_AMOUNT"] += $amount;
            if (intval(isset($row["IS_REVERSED"]) ? $row["IS_REVERSED"] : 0) > 0) {
                $summary["REVERSED_COUNT"] ++;
            } else {
                $summary["ACTIVE_COUNT"] ++;
            }
            $rows[$index]["CREATE_BY_NAME"] = trim(isset($row["CREATE_BY_NAME"]) ? $row["CREATE_BY_NAME"] : "") !== "" ? $row["CREATE_BY_NAME"] : "-";
            $rows[$index]["REVERSED_BY_NAME"] = trim(isset($row["REVERSED_BY_NAME"]) ? $row["REVERSED_BY_NAME"] : "") !== "" ? $row["REVERSED_BY_NAME"] : "-";
        }

        $response["SUCCESS"] = count($rows) > 0 ? count($rows) : 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $rows;
        $response["SUMMARY"] = $summary;
        $response["DATE_FROM"] = $from;
        $response["DATE_TO"] = $to;
        $this->send_response($response);
    }

    public function get_recipe_profit_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_recipe_tables();
        $db = new DbCompanyLoader($this->database);
        $recipes = $db->select(array(" * "), tableName::T_PRODUCTION_BOM_MASTER)
                ->where(array("IS_ACTIVE" => 1, "IS_CURRENT" => 1))
                ->order("FINISHED_ITEM_NAME", "ASC")
                ->fetchAll();
        $recipes = is_array($recipes) ? $recipes : array();
        $pdo = new DbCompanyLoader($this->database);
        $rows = array();
        $summary = array("RECIPE_COUNT" => 0, "LOW_MARGIN_COUNT" => 0, "LOSS_COUNT" => 0, "AVG_MARGIN_PERCENT" => 0);
        $marginPercentTotal = 0;

        foreach ($recipes as $recipe) {
            $finished = $this->recipe_inventory_row($pdo, intval($recipe["FINISHED_PRICING_ID"]));
            $items = $db->select(array(" * "), tableName::T_PRODUCTION_BOM_ITEMS)
                    ->where(array("BOM_ID" => intval($recipe["ID"]), "IS_ACTIVE" => 1))
                    ->order("SL_NO", "ASC")
                    ->fetchAll();
            $items = is_array($items) ? $items : array();
            $standardQty = max(floatval($recipe["STANDARD_QNTY"]), 0.000001);
            $totalRecipeCost = 0;
            $ingredientRows = array();
            foreach ($items as $item) {
                $stock = $this->recipe_stock_row($pdo, intval($item["RAW_PRICING_ID"]), intval($item["GODOWN_ID"]));
                $rate = $stock ? floatval(isset($stock["COST_WITHOUT_TAX_SU"]) ? $stock["COST_WITHOUT_TAX_SU"] : 0) : floatval(isset($item["RATE"]) ? $item["RATE"] : 0);
                $qty = floatval(isset($item["TOTAL_REQUIRED_QNTY"]) ? $item["TOTAL_REQUIRED_QNTY"] : 0);
                $amount = round($qty * $rate, 6);
                $totalRecipeCost += $amount;
                $ingredientRows[] = array(
                    "RAW_ITEM_ID" => intval($item["RAW_ITEM_ID"]),
                    "RAW_PRICING_ID" => intval($item["RAW_PRICING_ID"]),
                    "RAW_ITEM_NAME" => $item["RAW_ITEM_NAME"],
                    "QNTY" => round($qty, 6),
                    "UNIT" => $item["RAW_UNIT"],
                    "RATE" => round($rate, 6),
                    "AMOUNT" => $amount,
                    "AVAILABLE_QNTY" => round($this->recipe_available_qty($stock), 6)
                );
            }

            $costPerUnit = round($totalRecipeCost / $standardQty, 6);
            $salePrice = $finished ? floatval(isset($finished["PRICE_INCL_TAX"]) ? $finished["PRICE_INCL_TAX"] : (isset($finished["PRICE"]) ? $finished["PRICE"] : 0)) : 0;
            if ($salePrice <= 0 && $finished) {
                $salePrice = floatval(isset($finished["MRP"]) ? $finished["MRP"] : 0);
            }
            $profit = round($salePrice - $costPerUnit, 6);
            $marginPercent = $salePrice > 0 ? round(($profit / $salePrice) * 100, 2) : 0;
            $risk = "OK";
            if ($profit < 0) {
                $risk = "LOSS";
                $summary["LOSS_COUNT"] ++;
            } else if ($marginPercent < 20) {
                $risk = "LOW_MARGIN";
                $summary["LOW_MARGIN_COUNT"] ++;
            }
            $marginPercentTotal += $marginPercent;

            $rows[] = array(
                "BOM_ID" => intval($recipe["ID"]),
                "BOM_NAME" => $recipe["BOM_NAME"],
                "FINISHED_ITEM_ID" => intval($recipe["FINISHED_ITEM_ID"]),
                "FINISHED_PRICING_ID" => intval($recipe["FINISHED_PRICING_ID"]),
                "FINISHED_ITEM_NAME" => $recipe["FINISHED_ITEM_NAME"],
                "FINISHED_ITEM_CODE" => $recipe["FINISHED_ITEM_CODE"],
                "STANDARD_QNTY" => round($standardQty, 6),
                "SALE_PRICE" => round($salePrice, 6),
                "RECIPE_COST" => round($totalRecipeCost, 6),
                "COST_PER_UNIT" => $costPerUnit,
                "PROFIT_PER_UNIT" => $profit,
                "MARGIN_PERCENT" => $marginPercent,
                "RISK" => $risk,
                "RAW_ITEM_COUNT" => count($ingredientRows),
                "ITEMS" => $ingredientRows
            );
        }

        $summary["RECIPE_COUNT"] = count($rows);
        $summary["AVG_MARGIN_PERCENT"] = count($rows) > 0 ? round($marginPercentTotal / count($rows), 2) : 0;
        $response["SUCCESS"] = count($rows) > 0 ? count($rows) : 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $rows;
        $response["SUMMARY"] = $summary;
        $this->send_response($response);
    }

    public function get_rms_wastage_entries() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_rms_wastage_table();
        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }
        $status = strtoupper(trim(isset($arr["status"]) ? $arr["status"] : "ALL"));
        $search = trim(isset($arr["search"]) ? $arr["search"] : "");

        $where = array("W.IS_ACTIVE = 1", "W.WASTAGE_DATE BETWEEN ? AND ?");
        $params = array($from, $to);
        if ($status === "ACTIVE") {
            $where[] = "W.IS_REVERSED = 0";
        } else if ($status === "REVERSED") {
            $where[] = "W.IS_REVERSED = 1";
        }
        if ($search !== "") {
            $where[] = "(W.ITEM_NAME LIKE ? OR W.REASON_TYPE LIKE ? OR W.NOTE LIKE ?)";
            $term = "%" . $search . "%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $pdo = new DbCompanyLoader($this->database);
        $stmt = $pdo->prepare("SELECT W.*, U.NAME AS CREATE_BY_NAME, RU.NAME AS REVERSED_BY_NAME
                FROM " . tableName::T_RMS_WASTAGE_ENTRIES . " W
                LEFT JOIN " . tableName::T_USERS . " U ON U.ID = W.CREATE_BY
                LEFT JOIN " . tableName::T_USERS . " RU ON RU.ID = W.REVERSED_BY
                WHERE " . implode(" AND ", $where) . "
                ORDER BY W.WASTAGE_DATE DESC, W.ID DESC
                LIMIT 500");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $rows = is_array($rows) ? $rows : array();
        $summary = array("ROW_COUNT" => count($rows), "TOTAL_QNTY" => 0, "TOTAL_AMOUNT" => 0, "ACTIVE_COUNT" => 0, "REVERSED_COUNT" => 0);
        foreach ($rows as $index => $row) {
            $summary["TOTAL_QNTY"] += floatval($row["QNTY"]);
            $summary["TOTAL_AMOUNT"] += floatval($row["AMOUNT"]);
            if (intval($row["IS_REVERSED"]) > 0) {
                $summary["REVERSED_COUNT"] ++;
            } else {
                $summary["ACTIVE_COUNT"] ++;
            }
            $rows[$index]["CREATE_BY_NAME"] = trim(isset($row["CREATE_BY_NAME"]) ? $row["CREATE_BY_NAME"] : "") !== "" ? $row["CREATE_BY_NAME"] : "-";
            $rows[$index]["REVERSED_BY_NAME"] = trim(isset($row["REVERSED_BY_NAME"]) ? $row["REVERSED_BY_NAME"] : "") !== "" ? $row["REVERSED_BY_NAME"] : "-";
        }

        $response["SUCCESS"] = count($rows) > 0 ? count($rows) : 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $rows;
        $response["SUMMARY"] = $summary;
        $this->send_response($response);
    }

    public function get_stock_consumption_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "SUMMARY" => array(), "MENU_ITEMS" => array(), "INGREDIENTS" => array(), "WASTAGE" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_recipe_tables();
        $this->ensure_rms_wastage_table();
        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }
        $search = trim(isset($arr["search"]) ? $arr["search"] : "");

        $pdo = new DbCompanyLoader($this->database);
        $movementWhere = array("M.IS_ACTIVE = 1", "M.CREATE_ON BETWEEN ? AND ?");
        $movementParams = array($from, $to);
        if ($search !== "") {
            $movementWhere[] = "(M.FINISHED_ITEM_NAME LIKE ? OR M.RAW_ITEM_NAME LIKE ?)";
            $term = "%" . $search . "%";
            $movementParams[] = $term;
            $movementParams[] = $term;
        }

        $movementSql = "SELECT M.FINISHED_PRICING_ID, M.FINISHED_ITEM_NAME, M.RAW_ITEM_ID, M.RAW_PRICING_ID, M.RAW_ITEM_NAME, M.UNIT, M.GODOWN_ID,
                               COALESCE(SUM(CASE WHEN M.IS_REVERSED = 0 THEN M.QNTY ELSE 0 END),0) AS CONSUMED_QNTY,
                               COALESCE(SUM(CASE WHEN M.IS_REVERSED = 0 THEN M.AMOUNT ELSE 0 END),0) AS CONSUMED_AMOUNT,
                               COALESCE(SUM(CASE WHEN M.IS_REVERSED = 1 THEN M.QNTY ELSE 0 END),0) AS REVERSED_QNTY,
                               COALESCE(SUM(CASE WHEN M.IS_REVERSED = 1 THEN M.AMOUNT ELSE 0 END),0) AS REVERSED_AMOUNT,
                               COUNT(M.ID) AS MOVEMENT_COUNT
                        FROM " . tableName::T_RMS_RECIPE_STOCK_MOVEMENTS . " M
                        WHERE " . implode(" AND ", $movementWhere) . "
                        GROUP BY M.FINISHED_PRICING_ID, M.FINISHED_ITEM_NAME, M.RAW_ITEM_ID, M.RAW_PRICING_ID, M.RAW_ITEM_NAME, M.UNIT, M.GODOWN_ID
                        ORDER BY CONSUMED_AMOUNT DESC
                        LIMIT 1000";
        $stmt = $pdo->prepare($movementSql);
        $stmt->execute($movementParams);
        $movementRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $movementRows = is_array($movementRows) ? $movementRows : array();

        $menuConsumedCost = array();
        $ingredientRows = array();
        foreach ($movementRows as $row) {
            $finishedPricingId = intval($row["FINISHED_PRICING_ID"]);
            if (!isset($menuConsumedCost[$finishedPricingId])) {
                $menuConsumedCost[$finishedPricingId] = 0;
            }
            $menuConsumedCost[$finishedPricingId] += floatval($row["CONSUMED_AMOUNT"]);
            $stock = $this->recipe_stock_row($pdo, intval($row["RAW_PRICING_ID"]), intval($row["GODOWN_ID"]));
            $available = $this->recipe_available_qty($stock);
            $risk = "OK";
            if ($available <= 0 && floatval($row["CONSUMED_QNTY"]) > 0) {
                $risk = "OUT";
            } else if ($available < floatval($row["CONSUMED_QNTY"])) {
                $risk = "LOW";
            }
            $ingredientRows[] = array(
                "FINISHED_PRICING_ID" => $finishedPricingId,
                "FINISHED_ITEM_NAME" => $row["FINISHED_ITEM_NAME"],
                "RAW_ITEM_ID" => intval($row["RAW_ITEM_ID"]),
                "RAW_PRICING_ID" => intval($row["RAW_PRICING_ID"]),
                "RAW_ITEM_NAME" => $row["RAW_ITEM_NAME"],
                "UNIT" => $row["UNIT"],
                "GODOWN_ID" => intval($row["GODOWN_ID"]),
                "CONSUMED_QNTY" => round(floatval($row["CONSUMED_QNTY"]), 6),
                "CONSUMED_AMOUNT" => round(floatval($row["CONSUMED_AMOUNT"]), 2),
                "REVERSED_QNTY" => round(floatval($row["REVERSED_QNTY"]), 6),
                "REVERSED_AMOUNT" => round(floatval($row["REVERSED_AMOUNT"]), 2),
                "MOVEMENT_COUNT" => intval($row["MOVEMENT_COUNT"]),
                "AVAILABLE_QNTY" => round($available, 6),
                "RISK" => $risk
            );
        }

        $menuWhere = array("(VOUCHER_GROUP = ? OR VOUCHER_GROUP = ?)", "IS_ACTIVE = ?", "LONGDATE BETWEEN ? AND ?", "ITEM_ID > ?");
        $menuParams = array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, $from, $to, 0);
        if ($search !== "") {
            $menuWhere[] = "ITEM_NAME LIKE ?";
            $menuParams[] = "%" . $search . "%";
        }
        $menuSql = "SELECT ITEM_ID, PRICING_ID, ITEM_NAME, UNIT,
                           COALESCE(SUM(QNTY_BILLED),0) AS SOLD_QNTY,
                           COALESCE(SUM(TOTAL_AMOUNT),0) AS SALE_TOTAL,
                           COALESCE(SUM(COST_TOTAL),0) AS ITEM_COST_TOTAL,
                           COUNT(DISTINCT MASTER_ID) AS BILL_COUNT
                    FROM " . tableName::T_INV_VOUCHER . "
                    WHERE " . implode(" AND ", $menuWhere) . "
                    GROUP BY ITEM_ID, PRICING_ID, ITEM_NAME, UNIT
                    ORDER BY SALE_TOTAL DESC
                    LIMIT 500";
        $stmt = $pdo->prepare($menuSql);
        $stmt->execute($menuParams);
        $menuRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $menuRows = is_array($menuRows) ? $menuRows : array();
        foreach ($menuRows as $index => $row) {
            $pricingId = intval($row["PRICING_ID"]);
            $recipe = $this->active_recipe_for_pricing($pricingId);
            $recipeCost = isset($menuConsumedCost[$pricingId]) ? $menuConsumedCost[$pricingId] : 0;
            $sale = floatval($row["SALE_TOTAL"]);
            $menuRows[$index]["ITEM_ID"] = intval($row["ITEM_ID"]);
            $menuRows[$index]["PRICING_ID"] = $pricingId;
            $menuRows[$index]["SOLD_QNTY"] = round(floatval($row["SOLD_QNTY"]), 3);
            $menuRows[$index]["SALE_TOTAL"] = round($sale, 2);
            $menuRows[$index]["ITEM_COST_TOTAL"] = round(floatval($row["ITEM_COST_TOTAL"]), 2);
            $menuRows[$index]["RECIPE_CONSUMED_COST"] = round($recipeCost, 2);
            $menuRows[$index]["EST_PROFIT"] = round($sale - $recipeCost, 2);
            $menuRows[$index]["BILL_COUNT"] = intval($row["BILL_COUNT"]);
            $menuRows[$index]["HAS_RECIPE"] = $recipe ? 1 : 0;
            $menuRows[$index]["RISK"] = !$recipe ? "NO_RECIPE" : ($recipeCost <= 0 && $sale > 0 ? "NO_CONSUMPTION" : "OK");
        }

        $wastageWhere = array("W.IS_ACTIVE = 1", "W.WASTAGE_DATE BETWEEN ? AND ?");
        $wastageParams = array($from, $to);
        if ($search !== "") {
            $wastageWhere[] = "(W.ITEM_NAME LIKE ? OR W.REASON_TYPE LIKE ? OR W.NOTE LIKE ?)";
            $term = "%" . $search . "%";
            $wastageParams[] = $term;
            $wastageParams[] = $term;
            $wastageParams[] = $term;
        }
        $wastageSql = "SELECT W.PRICING_ID, W.ITEM_NAME, W.UNIT, W.REASON_TYPE,
                              COALESCE(SUM(CASE WHEN W.IS_REVERSED = 0 THEN W.QNTY ELSE 0 END),0) AS WASTAGE_QNTY,
                              COALESCE(SUM(CASE WHEN W.IS_REVERSED = 0 THEN W.AMOUNT ELSE 0 END),0) AS WASTAGE_AMOUNT,
                              COUNT(W.ID) AS ENTRY_COUNT
                       FROM " . tableName::T_RMS_WASTAGE_ENTRIES . " W
                       WHERE " . implode(" AND ", $wastageWhere) . "
                       GROUP BY W.PRICING_ID, W.ITEM_NAME, W.UNIT, W.REASON_TYPE
                       ORDER BY WASTAGE_AMOUNT DESC
                       LIMIT 500";
        $stmt = $pdo->prepare($wastageSql);
        $stmt->execute($wastageParams);
        $wastageRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $wastageRows = is_array($wastageRows) ? $wastageRows : array();

        $summary = array(
            "MENU_ITEM_COUNT" => count($menuRows),
            "INGREDIENT_ROW_COUNT" => count($ingredientRows),
            "WASTAGE_ROW_COUNT" => count($wastageRows),
            "SOLD_QNTY" => 0,
            "SALE_TOTAL" => 0,
            "CONSUMED_QNTY" => 0,
            "CONSUMED_AMOUNT" => 0,
            "WASTAGE_QNTY" => 0,
            "WASTAGE_AMOUNT" => 0,
            "SHORTAGE_RISK_COUNT" => 0,
            "NO_RECIPE_COUNT" => 0
        );
        foreach ($menuRows as $row) {
            $summary["SOLD_QNTY"] += floatval($row["SOLD_QNTY"]);
            $summary["SALE_TOTAL"] += floatval($row["SALE_TOTAL"]);
            if (strtoupper($row["RISK"]) === "NO_RECIPE") {
                $summary["NO_RECIPE_COUNT"] ++;
            }
        }
        foreach ($ingredientRows as $row) {
            $summary["CONSUMED_QNTY"] += floatval($row["CONSUMED_QNTY"]);
            $summary["CONSUMED_AMOUNT"] += floatval($row["CONSUMED_AMOUNT"]);
            if (strtoupper($row["RISK"]) !== "OK") {
                $summary["SHORTAGE_RISK_COUNT"] ++;
            }
        }
        foreach ($wastageRows as $index => $row) {
            $wastageRows[$index]["WASTAGE_QNTY"] = round(floatval($row["WASTAGE_QNTY"]), 6);
            $wastageRows[$index]["WASTAGE_AMOUNT"] = round(floatval($row["WASTAGE_AMOUNT"]), 2);
            $wastageRows[$index]["ENTRY_COUNT"] = intval($row["ENTRY_COUNT"]);
            $summary["WASTAGE_QNTY"] += floatval($row["WASTAGE_QNTY"]);
            $summary["WASTAGE_AMOUNT"] += floatval($row["WASTAGE_AMOUNT"]);
        }
        $summary["SOLD_QNTY"] = round($summary["SOLD_QNTY"], 3);
        $summary["SALE_TOTAL"] = round($summary["SALE_TOTAL"], 2);
        $summary["CONSUMED_QNTY"] = round($summary["CONSUMED_QNTY"], 6);
        $summary["CONSUMED_AMOUNT"] = round($summary["CONSUMED_AMOUNT"], 2);
        $summary["WASTAGE_QNTY"] = round($summary["WASTAGE_QNTY"], 6);
        $summary["WASTAGE_AMOUNT"] = round($summary["WASTAGE_AMOUNT"], 2);

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["SUMMARY"] = $summary;
        $response["MENU_ITEMS"] = $menuRows;
        $response["INGREDIENTS"] = $ingredientRows;
        $response["WASTAGE"] = $wastageRows;
        $response["DATE_FROM"] = $from;
        $response["DATE_TO"] = $to;
        $this->send_response($response);
    }

    public function save_rms_wastage_entry() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_rms_wastage_table();
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $pricingId = intval(isset($arr["PRICING_ID"]) ? $arr["PRICING_ID"] : 0);
        $qty = round(floatval(isset($arr["QNTY"]) ? $arr["QNTY"] : 0), 6);
        $reasonType = $this->sanitize_wastage_reason(isset($arr["REASON_TYPE"]) ? $arr["REASON_TYPE"] : "WASTAGE");
        $wastageDate = $this->parse_report_date(isset($arr["WASTAGE_DATE"]) ? $arr["WASTAGE_DATE"] : "", true);
        $note = trim(isset($arr["NOTE"]) ? $arr["NOTE"] : "");
        if ($pricingId <= 0 || $qty <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_WASTAGE_ENTRY";
            $this->send_response($response);
            return;
        }

        $pdo = new DbCompanyLoader($this->database);
        try {
            $pdo->beginTransaction();
            $stock = $this->wastage_stock_row_for_update($pdo, $pricingId);
            if (!$stock) {
                throw new Exception("WASTAGE_ITEM_NOT_FOUND");
            }
            $available = $this->recipe_available_qty($stock);
            if ($available < $qty) {
                $pdo->rollBack();
                $response["MASSAGE"] = $response["MESSAGE"] = "WASTAGE_STOCK_SHORT";
                $response["RS"] = array(array(
                        "ITEM_NAME" => isset($stock["ITEM_NAME"]) ? $stock["ITEM_NAME"] : "",
                        "REQUIRED_QNTY" => $qty,
                        "AVAILABLE_QNTY" => round($available, 6),
                        "SHORTAGE_QNTY" => round($qty - $available, 6),
                        "UNIT" => isset($stock["UNIT"]) ? $stock["UNIT"] : ""
                ));
                $this->send_response($response);
                return;
            }

            $cost = floatval(isset($stock["COST_WITHOUT_TAX_SU"]) ? $stock["COST_WITHOUT_TAX_SU"] : 0);
            $this->post_wastage_outward_stock($pdo, $stock, $qty, $cost);
            $entry = array(
                "WASTAGE_DATE" => $wastageDate,
                "REASON_TYPE" => $reasonType,
                "ITEM_ID" => intval(isset($stock["INV_ID"]) ? $stock["INV_ID"] : 0),
                "PRICING_ID" => intval($stock["ID"]),
                "ITEM_NAME" => isset($stock["ITEM_NAME"]) ? $stock["ITEM_NAME"] : "",
                "QNTY" => $qty,
                "UNIT" => isset($stock["UNIT"]) ? $stock["UNIT"] : "",
                "GODOWN_ID" => intval(isset($stock["GODOWN_ID"]) ? $stock["GODOWN_ID"] : 0),
                "STOCK_PRICE_ID" => intval($stock["ID"]),
                "RATE" => $cost,
                "AMOUNT" => round($qty * $cost, 6),
                "AVAILABLE_BEFORE" => round($available, 6),
                "NOTE" => $note,
                "CREATE_ON" => time(),
                "CREATE_BY" => $this->userId,
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );
            $id = $this->insert_rms_wastage_row($pdo, $entry);
            $pdo->commit();
            $response["SUCCESS"] = $id;
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_INSERTED";
            $response["RS"] = array_merge(array("ID" => $id), $entry);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response["MASSAGE"] = $response["MESSAGE"] = $e->getMessage() === "WASTAGE_ITEM_NOT_FOUND" ? "WASTAGE_ITEM_NOT_FOUND" : "TXN_FAILED";
        }
        $this->send_response($response);
    }

    public function reverse_rms_wastage_entry() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED");
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_rms_wastage_table();
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $id = intval(isset($arr["ID"]) ? $arr["ID"] : 0);
        $reason = trim(isset($arr["REVERSE_REASON"]) ? $arr["REVERSE_REASON"] : "");
        if ($id <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_WASTAGE_ENTRY";
            $this->send_response($response);
            return;
        }

        $pdo = new DbCompanyLoader($this->database);
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_RMS_WASTAGE_ENTRIES . " WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
            $stmt->execute(array($id));
            $entry = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$entry || intval($entry["IS_REVERSED"]) > 0) {
                throw new Exception("WASTAGE_ALREADY_REVERSED");
            }
            $stock = $this->wastage_stock_row_for_update($pdo, intval($entry["STOCK_PRICE_ID"]));
            if ($stock) {
                $this->reverse_wastage_outward_stock($pdo, $stock, floatval($entry["QNTY"]));
            }
            $update = $pdo->prepare("UPDATE " . tableName::T_RMS_WASTAGE_ENTRIES . "
                    SET IS_REVERSED = 1, REVERSED_ON = ?, REVERSED_BY = ?, REVERSE_REASON = ?, UPDATE_ON = ?, UPDATE_BY = ?
                    WHERE ID = ?");
            $update->execute(array(time(), $this->userId, $reason, time(), $this->userId, $id));
            $pdo->commit();
            $response["SUCCESS"] = $id;
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response["MASSAGE"] = $response["MESSAGE"] = $e->getMessage() === "WASTAGE_ALREADY_REVERSED" ? "WASTAGE_ALREADY_REVERSED" : "TXN_FAILED";
        }
        $this->send_response($response);
    }

    public function get_purchase_reorder_suggestions() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_recipe_tables();
        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $days = min(90, max(1, intval(isset($arr["days"]) ? $arr["days"] : 7)));
        $coverDays = min(30, max(1, intval(isset($arr["cover_days"]) ? $arr["cover_days"] : 3)));
        $minimumStock = max(0, floatval(isset($arr["minimum_stock"]) ? $arr["minimum_stock"] : 1));
        $from = strtotime(date("Y-m-d 00:00:00", strtotime("-" . ($days - 1) . " days")));
        $to = strtotime(date("Y-m-d 23:59:59"));

        $db = new DbCompanyLoader($this->database);
        $recipes = $db->select(array(" * "), tableName::T_PRODUCTION_BOM_MASTER)
                ->where(array("IS_ACTIVE" => 1, "IS_CURRENT" => 1, "STATUS" => "ACTIVE"))
                ->order("FINISHED_ITEM_NAME", "ASC")
                ->fetchAll();
        $recipes = is_array($recipes) ? $recipes : array();
        if (empty($recipes)) {
            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
            $response["SUMMARY"] = array("ITEM_COUNT" => 0, "REORDER_COUNT" => 0, "OUT_COUNT" => 0, "TOTAL_SUGGESTED_QNTY" => 0, "ESTIMATED_PURCHASE_VALUE" => 0);
            $this->send_response($response);
            return;
        }

        $recipeByFinished = array();
        $finishedIds = array();
        foreach ($recipes as $recipe) {
            $pricingId = intval($recipe["FINISHED_PRICING_ID"]);
            if ($pricingId <= 0) {
                continue;
            }
            $recipeByFinished[$pricingId] = $recipe;
            $finishedIds[] = $pricingId;
        }
        $soldDemand = $this->finished_item_demand($finishedIds, $from, $to);
        $openDemand = $this->open_finished_item_demand($finishedIds);

        $pdo = new DbCompanyLoader($this->database);
        $ingredientMap = array();
        foreach ($recipes as $recipe) {
            $finishedPricingId = intval($recipe["FINISHED_PRICING_ID"]);
            $soldQty = floatval(isset($soldDemand[$finishedPricingId]) ? $soldDemand[$finishedPricingId] : 0);
            $openQty = floatval(isset($openDemand[$finishedPricingId]) ? $openDemand[$finishedPricingId] : 0);
            $avgDailyMenuQty = $soldQty / max($days, 1);
            $projectedMenuQty = $openQty + ($avgDailyMenuQty * $coverDays);
            $standardQty = max(floatval($recipe["STANDARD_QNTY"]), 0.000001);

            $items = $db->select(array(" * "), tableName::T_PRODUCTION_BOM_ITEMS)
                    ->where(array("BOM_ID" => intval($recipe["ID"]), "IS_ACTIVE" => 1))
                    ->fetchAll();
            foreach (is_array($items) ? $items : array() as $item) {
                $rawPricingId = intval($item["RAW_PRICING_ID"]);
                if ($rawPricingId <= 0) {
                    continue;
                }
                $key = $rawPricingId . ":" . intval($item["GODOWN_ID"]);
                if (!isset($ingredientMap[$key])) {
                    $ingredientMap[$key] = array(
                        "RAW_ITEM_ID" => intval($item["RAW_ITEM_ID"]),
                        "RAW_PRICING_ID" => $rawPricingId,
                        "RAW_ITEM_NAME" => $item["RAW_ITEM_NAME"],
                        "GODOWN_ID" => intval($item["GODOWN_ID"]),
                        "UNIT" => $item["RAW_UNIT"],
                        "RECENT_REQUIRED_QNTY" => 0,
                        "OPEN_REQUIRED_QNTY" => 0,
                        "PROJECTED_REQUIRED_QNTY" => 0,
                        "MENU_ITEMS" => array()
                    );
                }
                $recipeQty = floatval(isset($item["TOTAL_REQUIRED_QNTY"]) ? $item["TOTAL_REQUIRED_QNTY"] : 0);
                $recentRequired = ($recipeQty * $soldQty) / $standardQty;
                $openRequired = ($recipeQty * $openQty) / $standardQty;
                $projectedRequired = ($recipeQty * $projectedMenuQty) / $standardQty;
                $ingredientMap[$key]["RECENT_REQUIRED_QNTY"] += $recentRequired;
                $ingredientMap[$key]["OPEN_REQUIRED_QNTY"] += $openRequired;
                $ingredientMap[$key]["PROJECTED_REQUIRED_QNTY"] += $projectedRequired;
                if (trim($recipe["FINISHED_ITEM_NAME"]) !== "") {
                    $ingredientMap[$key]["MENU_ITEMS"][$recipe["FINISHED_ITEM_NAME"]] = $recipe["FINISHED_ITEM_NAME"];
                }
            }
        }

        $rows = array();
        $summary = array("ITEM_COUNT" => 0, "REORDER_COUNT" => 0, "OUT_COUNT" => 0, "TOTAL_SUGGESTED_QNTY" => 0, "ESTIMATED_PURCHASE_VALUE" => 0);
        foreach ($ingredientMap as $row) {
            $stock = $this->recipe_stock_row($pdo, intval($row["RAW_PRICING_ID"]), intval($row["GODOWN_ID"]));
            $available = $this->recipe_available_qty($stock);
            $rate = $stock ? floatval(isset($stock["COST_WITHOUT_TAX_SU"]) ? $stock["COST_WITHOUT_TAX_SU"] : 0) : 0;
            $avgDailyRequired = floatval($row["RECENT_REQUIRED_QNTY"]) / max($days, 1);
            $reorderPoint = max($minimumStock, floatval($row["OPEN_REQUIRED_QNTY"]) + ($avgDailyRequired * $coverDays));
            $suggestedQty = max(0, round($reorderPoint - $available, 6));
            $status = "OK";
            if ($suggestedQty > 0 && $available <= 0) {
                $status = "OUT";
                $summary["OUT_COUNT"] ++;
            } else if ($suggestedQty > 0) {
                $status = "REORDER";
                $summary["REORDER_COUNT"] ++;
            }
            $purchaseValue = round($suggestedQty * $rate, 6);
            $rows[] = array(
                "RAW_ITEM_ID" => intval($row["RAW_ITEM_ID"]),
                "RAW_PRICING_ID" => intval($row["RAW_PRICING_ID"]),
                "RAW_ITEM_NAME" => $row["RAW_ITEM_NAME"],
                "GODOWN_ID" => intval($row["GODOWN_ID"]),
                "UNIT" => $row["UNIT"],
                "AVAILABLE_QNTY" => round($available, 6),
                "RECENT_REQUIRED_QNTY" => round($row["RECENT_REQUIRED_QNTY"], 6),
                "OPEN_REQUIRED_QNTY" => round($row["OPEN_REQUIRED_QNTY"], 6),
                "AVG_DAILY_REQUIRED_QNTY" => round($avgDailyRequired, 6),
                "REORDER_POINT_QNTY" => round($reorderPoint, 6),
                "SUGGESTED_QNTY" => $suggestedQty,
                "RATE" => round($rate, 6),
                "ESTIMATED_VALUE" => $purchaseValue,
                "STATUS" => $status,
                "MENU_ITEMS" => array_values($row["MENU_ITEMS"])
            );
            $summary["TOTAL_SUGGESTED_QNTY"] += $suggestedQty;
            $summary["ESTIMATED_PURCHASE_VALUE"] += $purchaseValue;
        }
        usort($rows, function ($a, $b) {
            $order = array("OUT" => 0, "REORDER" => 1, "OK" => 2);
            $sa = isset($order[$a["STATUS"]]) ? $order[$a["STATUS"]] : 3;
            $sb = isset($order[$b["STATUS"]]) ? $order[$b["STATUS"]] : 3;
            if ($sa === $sb) {
                return strcmp($a["RAW_ITEM_NAME"], $b["RAW_ITEM_NAME"]);
            }
            return $sa - $sb;
        });
        $summary["ITEM_COUNT"] = count($rows);
        $summary["TOTAL_SUGGESTED_QNTY"] = round($summary["TOTAL_SUGGESTED_QNTY"], 6);
        $summary["ESTIMATED_PURCHASE_VALUE"] = round($summary["ESTIMATED_PURCHASE_VALUE"], 6);

        $response["SUCCESS"] = count($rows) > 0 ? count($rows) : 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $rows;
        $response["SUMMARY"] = $summary;
        $response["DAYS"] = $days;
        $response["COVER_DAYS"] = $coverDays;
        $this->send_response($response);
    }

    public function get_price_rules() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_price_rules_table();
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(array("ID", "UUID", "RULE_NAME", "APPLY_ON", "CATEGORY_ID", "SUBCATEGORY_ID", "ITEM_ID", "PRICING_ID", "DISCOUNT_TYPE", "DISCOUNT_VALUE", "START_TIME", "END_TIME", "DAYS_OF_WEEK", "DELIVERY_MODE", "SORT_ORDER", "IS_ACTIVE"), tableName::RMS_PRICE_RULES)
                ->where(array("IS_ACTIVE" => 1))
                ->order("SORT_ORDER, RULE_NAME", "ASC")
                ->fetchAll();

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = is_array($rows) ? $rows : array();
        $this->send_response($response);
    }

    public function save_price_rule() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_price_rules_table();
        $arr = filter_input_array(INPUT_POST);
        $id = intval(isset($arr["ID"]) ? $arr["ID"] : 0);
        $name = trim(isset($arr["RULE_NAME"]) ? $arr["RULE_NAME"] : "");
        $type = strtoupper(trim(isset($arr["DISCOUNT_TYPE"]) ? $arr["DISCOUNT_TYPE"] : "PERCENTAGE"));
        $mode = strtoupper(trim(isset($arr["DELIVERY_MODE"]) ? $arr["DELIVERY_MODE"] : "ALL"));
        $value = floatval(isset($arr["DISCOUNT_VALUE"]) ? $arr["DISCOUNT_VALUE"] : 0);
        if (!in_array($type, array("PERCENTAGE", "AMOUNT", "FIXED_PRICE"))) {
            $type = "PERCENTAGE";
        }
        if (!in_array($mode, array("ALL", "DINE_IN", "TAKEAWAY", "DELIVERY"))) {
            $mode = "ALL";
        }
        if ($name === "" || $value <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_PRICE_RULE";
            $this->send_response($response);
            return;
        }

        $applyOn = strtoupper(trim(isset($arr["APPLY_ON"]) ? $arr["APPLY_ON"] : "ALL"));
        if (!in_array($applyOn, array("ALL", "CATEGORY", "SUBCATEGORY", "PRODUCT"))) {
            $applyOn = "ALL";
        }
        $categoryId = intval(isset($arr["CATEGORY_ID"]) ? $arr["CATEGORY_ID"] : 0);
        $subcategoryId = intval(isset($arr["SUBCATEGORY_ID"]) ? $arr["SUBCATEGORY_ID"] : 0);

        $columns = array(
            "RULE_NAME" => $name,
            "APPLY_ON" => $applyOn,
            "CATEGORY_ID" => $categoryId,
            "SUBCATEGORY_ID" => $subcategoryId,
            "ITEM_ID" => intval(isset($arr["ITEM_ID"]) ? $arr["ITEM_ID"] : 0),
            "PRICING_ID" => intval(isset($arr["PRICING_ID"]) ? $arr["PRICING_ID"] : 0),
            "DISCOUNT_TYPE" => $type,
            "DISCOUNT_VALUE" => $value,
            "START_TIME" => $this->sanitize_rule_time(isset($arr["START_TIME"]) ? $arr["START_TIME"] : "00:00", "00:00"),
            "END_TIME" => $this->sanitize_rule_time(isset($arr["END_TIME"]) ? $arr["END_TIME"] : "23:59", "23:59"),
            "DAYS_OF_WEEK" => $this->sanitize_rule_days(isset($arr["DAYS_OF_WEEK"]) ? $arr["DAYS_OF_WEEK"] : "0,1,2,3,4,5,6"),
            "DELIVERY_MODE" => $mode,
            "SORT_ORDER" => intval(isset($arr["SORT_ORDER"]) ? $arr["SORT_ORDER"] : 0),
            "IS_ACTIVE" => intval(isset($arr["IS_ACTIVE"]) ? $arr["IS_ACTIVE"] : 1)
        );

        $db = new DbCompanySave($this->database);
        if ($id > 0) {
            $columns["UPDATE_ON"] = time();
            $columns["UPDATE_BY"] = $this->userId;
            $ok = $db->set_table(tableName::RMS_PRICE_RULES)->set_columns($columns)->update(array("ID" => $id));
            if ($ok > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = $response["MESSAGE"] = "TXN_UPDATED";
            }
        } else {
            $columns["CREATE_ON"] = time();
            $columns["CREATE_BY"] = $this->userId;
            $id = $db->set_table(tableName::RMS_PRICE_RULES)->set_columns($columns)->insert();
            if ($id > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = $response["MESSAGE"] = "TXN_INSERTED";
            }
        }
        $this->send_response($response);
    }

    public function delete_price_rule() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_price_rules_table();
        $id = intval(filter_input(INPUT_POST, "ID"));
        if ($id <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_PRICE_RULE";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanySave($this->database);
        $ok = $db->set_table(tableName::RMS_PRICE_RULES)->set_columns(array(
                    "IS_ACTIVE" => 0,
                    "UPDATE_ON" => time(),
                    "UPDATE_BY" => $this->userId
                ))->update(array("ID" => $id));
        if ($ok > 0) {
            $response["SUCCESS"] = $id;
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_DELETED";
        }
        $this->send_response($response);
    }

    public function get_pricing_schemes() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_pricing_schemes_tables();
        $db = new DbCompanyLoader($this->database);
        $schemes = $db->select(["*"], tableName::RMS_PRICING_SCHEMES)
                ->where(["IS_ACTIVE" => 1])
                ->order("SORT_ORDER ASC, ID", "DESC")
                ->fetchAll();
        $schemes = is_array($schemes) ? $schemes : array();

        $rules = $db->select(["*"], tableName::RMS_PRICING_SCHEME_RULES)
                ->where(["IS_ACTIVE" => 1])
                ->fetchAll();
        $rules = is_array($rules) ? $rules : array();

        $rulesByScheme = array();
        foreach ($rules as $r) {
            $sId = intval($r["SCHEME_ID"]);
            if (!isset($rulesByScheme[$sId])) {
                $rulesByScheme[$sId] = array();
            }
            $rulesByScheme[$sId][] = $r;
        }

        foreach ($schemes as $i => $s) {
            $sId = intval($s["ID"]);
            $sRules = isset($rulesByScheme[$sId]) ? $rulesByScheme[$sId] : array();
            $schemes[$i]["RULES_COUNT"] = count($sRules);
            $schemes[$i]["RULES"] = $sRules;
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $schemes;
        $this->send_response($response);
    }

    public function get_pricing_scheme_details() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "HEADER" => null, "RULES" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_pricing_schemes_tables();
        $id = intval(filter_input(INPUT_GET, "ID"));
        if ($id <= 0) {
            $id = intval(filter_input(INPUT_POST, "ID"));
        }

        $db = new DbCompanyLoader($this->database);
        $header = $db->select(["*"], tableName::RMS_PRICING_SCHEMES)->where(["ID" => $id, "IS_ACTIVE" => 1])->fetchRow();
        if (!$header) {
            $response["MASSAGE"] = $response["MESSAGE"] = "SCHEME_NOT_FOUND";
            $this->send_response($response);
            return;
        }

        $rules = $db->select(["*"], tableName::RMS_PRICING_SCHEME_RULES)->where(["SCHEME_ID" => $id, "IS_ACTIVE" => 1])->order("SORT_ORDER ASC, ID", "ASC")->fetchAll();
        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["HEADER"] = $header;
        $response["RULES"] = is_array($rules) ? $rules : array();
        $this->send_response($response);
    }

    public function save_pricing_scheme() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_pricing_schemes_tables();
        $id = intval(filter_input(INPUT_POST, "ID"));
        $schemeCode = strtoupper(trim(filter_input(INPUT_POST, "SCHEME_CODE")));
        $schemeName = trim(filter_input(INPUT_POST, "SCHEME_NAME"));
        $calcMethod = strtoupper(trim(filter_input(INPUT_POST, "CALCULATION_METHOD")));
        $validityType = strtoupper(trim(filter_input(INPUT_POST, "VALIDITY_TYPE")));
        $startDate = filter_input(INPUT_POST, "START_DATE");
        $endDate = filter_input(INPUT_POST, "END_DATE");
        $startTime = filter_input(INPUT_POST, "START_TIME");
        $endTime = filter_input(INPUT_POST, "END_TIME");
        $daysOfWeek = filter_input(INPUT_POST, "DAYS_OF_WEEK");
        $fallbackDiscount = floatval(filter_input(INPUT_POST, "FALLBACK_DISCOUNT"));
        $requestedStatus = strtoupper(trim(filter_input(INPUT_POST, "STATUS")));
        $customerGroupId = intval(filter_input(INPUT_POST, "CUSTOMER_GROUP_ID"));
        $customerId = intval(filter_input(INPUT_POST, "CUSTOMER_ID"));
        $deliveryMode = strtoupper(trim(filter_input(INPUT_POST, "DELIVERY_MODE")));
        $visibilityScope = strtoupper(trim(filter_input(INPUT_POST, "VISIBILITY_SCOPE")));
        $sortOrder = intval(filter_input(INPUT_POST, "SORT_ORDER"));
        $rawRulesJson = filter_input(INPUT_POST, "RULES_JSON");

        if (empty($schemeName)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "SCHEME_NAME_REQUIRED";
            $this->send_response($response);
            return;
        }

        if (empty($schemeCode)) {
            $schemeCode = "SCH-" . strtoupper(substr(md5($schemeName . time()), 0, 6));
        }

        if (!in_array($calcMethod, array("PERCENTAGE_BASE", "PERCENTAGE_MRP", "COST_PLUS", "FIXED_PRICE"))) {
            $calcMethod = "PERCENTAGE_BASE";
        }

        if (!in_array($validityType, array("PERMANENT", "DATE_BOUND"))) {
            $validityType = "PERMANENT";
        }

        if (!in_array($deliveryMode, array("ALL", "DINE_IN", "TAKEAWAY", "DELIVERY"))) {
            $deliveryMode = "ALL";
        }

        if (!in_array($visibilityScope, array("AUTO_SELECT", "OPEN_SELECTION", "ROLE_RESTRICTED"))) {
            $visibilityScope = "OPEN_SELECTION";
        }

        if (!in_array($requestedStatus, array("DRAFT", "PENDING_REVIEW", "ACTIVE", "ARCHIVED"))) {
            $requestedStatus = "DRAFT";
        }

        $rules = array();
        if (!empty($rawRulesJson)) {
            $decoded = json_decode($rawRulesJson, true);
            if (is_array($decoded)) {
                $rules = $decoded;
            }
        }

        // Calculate maximum discount percentage across rules
        $maxDiscount = $fallbackDiscount;
        foreach ($rules as $r) {
            $val = floatval(isset($r["DISCOUNT_VALUE"]) ? $r["DISCOUNT_VALUE"] : 0);
            $type = strtoupper(trim(isset($r["DISCOUNT_TYPE"]) ? $r["DISCOUNT_TYPE"] : "PERCENTAGE"));
            if ($type === "PERCENTAGE" && $val > $maxDiscount) {
                $maxDiscount = $val;
            }
        }

        // Approval Governance Logic (Workflow Step 5)
        $finalStatus = $requestedStatus;
        $requiresApproval = 0;
        if ($maxDiscount > 20.00 && $requestedStatus === "ACTIVE") {
            $userAccess = strtoupper(Session::getUserAccess());
            if ($userAccess !== "ADMIN" && $userAccess !== "MANAGER" && $userAccess !== "OWNER") {
                $finalStatus = "PENDING_REVIEW";
                $requiresApproval = 1;
            }
        }

        $headerData = array(
            "SCHEME_CODE" => $schemeCode,
            "SCHEME_NAME" => $schemeName,
            "CALCULATION_METHOD" => $calcMethod,
            "VALIDITY_TYPE" => $validityType,
            "START_DATE" => !empty($startDate) ? $startDate : null,
            "END_DATE" => !empty($endDate) ? $endDate : null,
            "START_TIME" => $this->sanitize_rule_time($startTime, "00:00"),
            "END_TIME" => $this->sanitize_rule_time($endTime, "23:59"),
            "DAYS_OF_WEEK" => $this->sanitize_rule_days($daysOfWeek),
            "FALLBACK_DISCOUNT" => $fallbackDiscount,
            "STATUS" => $finalStatus,
            "CUSTOMER_GROUP_ID" => $customerGroupId,
            "CUSTOMER_ID" => $customerId,
            "DELIVERY_MODE" => $deliveryMode,
            "VISIBILITY_SCOPE" => $visibilityScope,
            "MAX_DISCOUNT_PERCENT" => $maxDiscount,
            "REQUIRES_APPROVAL" => $requiresApproval,
            "SORT_ORDER" => $sortOrder,
            "IS_ACTIVE" => 1
        );

        $dbSave = new DbCompanySave($this->database);
        if ($id > 0) {
            $headerData["UPDATE_ON"] = time();
            $headerData["UPDATE_BY"] = $this->userId;
            $dbSave->set_table(tableName::RMS_PRICING_SCHEMES)->set_columns($headerData)->update(array("ID" => $id));
            $schemeId = $id;
        } else {
            $headerData["CREATE_ON"] = time();
            $headerData["CREATE_BY"] = $this->userId;
            $headerData["UPDATE_ON"] = time();
            $headerData["UPDATE_BY"] = $this->userId;
            $schemeId = $dbSave->set_table(tableName::RMS_PRICING_SCHEMES)->set_columns($headerData)->insert();
        }

        if ($schemeId > 0) {
            // Soft delete existing matrix rules for this scheme
            $dbSave->set_table(tableName::RMS_PRICING_SCHEME_RULES)->set_columns(array("IS_ACTIVE" => 0, "UPDATE_ON" => time(), "UPDATE_BY" => $this->userId))->update(array("SCHEME_ID" => $schemeId));

            // Insert new matrix rules
            foreach ($rules as $idx => $ruleRow) {
                $applyOn = strtoupper(trim(isset($ruleRow["APPLY_ON"]) ? $ruleRow["APPLY_ON"] : "CATEGORY"));
                $catId = intval(isset($ruleRow["CATEGORY_ID"]) ? $ruleRow["CATEGORY_ID"] : 0);
                $subCatId = intval(isset($ruleRow["SUBCATEGORY_ID"]) ? $ruleRow["SUBCATEGORY_ID"] : 0);
                $pricingId = intval(isset($ruleRow["PRICING_ID"]) ? $ruleRow["PRICING_ID"] : 0);
                $itemId = intval(isset($ruleRow["ITEM_ID"]) ? $ruleRow["ITEM_ID"] : 0);
                $brandName = trim(isset($ruleRow["BRAND_NAME"]) ? $ruleRow["BRAND_NAME"] : "");
                $discType = strtoupper(trim(isset($ruleRow["DISCOUNT_TYPE"]) ? $ruleRow["DISCOUNT_TYPE"] : "PERCENTAGE"));
                $discVal = floatval(isset($ruleRow["DISCOUNT_VALUE"]) ? $ruleRow["DISCOUNT_VALUE"] : 0);
                $minMargin = floatval(isset($ruleRow["MIN_MARGIN_FLOOR"]) ? $ruleRow["MIN_MARGIN_FLOOR"] : 0);
                $applyToSubcats = intval(isset($ruleRow["APPLY_TO_SUBCATS"]) ? $ruleRow["APPLY_TO_SUBCATS"] : 1);
                $minQtySlab = intval(isset($ruleRow["MIN_QTY_SLAB"]) ? $ruleRow["MIN_QTY_SLAB"] : 1);
                $maxQtySlab = intval(isset($ruleRow["MAX_QTY_SLAB"]) ? $ruleRow["MAX_QTY_SLAB"] : 0);

                $ruleData = array(
                    "SCHEME_ID" => $schemeId,
                    "APPLY_ON" => $applyOn,
                    "CATEGORY_ID" => $catId,
                    "SUBCATEGORY_ID" => $subCatId,
                    "PRICING_ID" => $pricingId,
                    "ITEM_ID" => $itemId,
                    "BRAND_NAME" => $brandName,
                    "DISCOUNT_TYPE" => $discType,
                    "DISCOUNT_VALUE" => $discVal,
                    "MIN_MARGIN_FLOOR" => $minMargin,
                    "APPLY_TO_SUBCATS" => $applyToSubcats,
                    "MIN_QTY_SLAB" => $minQtySlab,
                    "MAX_QTY_SLAB" => $maxQtySlab,
                    "SORT_ORDER" => $idx * 10,
                    "CREATE_ON" => time(),
                    "CREATE_BY" => $this->userId,
                    "UPDATE_ON" => time(),
                    "UPDATE_BY" => $this->userId,
                    "IS_ACTIVE" => 1
                );
                $dbSave->set_table(tableName::RMS_PRICING_SCHEME_RULES)->set_columns($ruleData)->insert();
            }

            $response["SUCCESS"] = $schemeId;
            $response["STATUS"] = $finalStatus;
            $response["MASSAGE"] = $response["MESSAGE"] = ($finalStatus === "PENDING_REVIEW") ? "SCHEME_SENT_FOR_REVIEW" : "TXN_SUCCESS";
        }

        $this->send_response($response);
    }

    public function approve_pricing_scheme() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED");
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_pricing_schemes_tables();
        $id = intval(filter_input(INPUT_POST, "ID"));
        $action = strtoupper(trim(filter_input(INPUT_POST, "ACTION")));
        $notes = trim(filter_input(INPUT_POST, "APPROVAL_NOTES"));

        if ($id <= 0 || !in_array($action, array("APPROVE", "REJECT"))) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_REQUEST";
            $this->send_response($response);
            return;
        }

        $status = ($action === "APPROVE") ? "ACTIVE" : "DRAFT";
        $db = new DbCompanySave($this->database);
        $ok = $db->set_table(tableName::RMS_PRICING_SCHEMES)->set_columns(array(
                    "STATUS" => $status,
                    "APPROVED_BY" => $this->userId,
                    "APPROVED_ON" => time(),
                    "APPROVAL_NOTES" => $notes,
                    "UPDATE_ON" => time(),
                    "UPDATE_BY" => $this->userId
                ))->update(array("ID" => $id));

        if ($ok > 0) {
            $response["SUCCESS"] = $id;
            $response["STATUS"] = $status;
            $response["MASSAGE"] = $response["MESSAGE"] = ($action === "APPROVE") ? "SCHEME_APPROVED" : "SCHEME_REJECTED";
        }
        $this->send_response($response);
    }

    public function delete_pricing_scheme() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED");
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_pricing_schemes_tables();
        $id = intval(filter_input(INPUT_POST, "ID"));
        if ($id <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_SCHEME";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanySave($this->database);
        $ok = $db->set_table(tableName::RMS_PRICING_SCHEMES)->set_columns(array(
                    "IS_ACTIVE" => 0,
                    "STATUS" => "ARCHIVED",
                    "UPDATE_ON" => time(),
                    "UPDATE_BY" => $this->userId
                ))->update(array("ID" => $id));

        if ($ok > 0) {
            $db->set_table(tableName::RMS_PRICING_SCHEME_RULES)->set_columns(array(
                "IS_ACTIVE" => 0,
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId
            ))->update(array("SCHEME_ID" => $id));

            $response["SUCCESS"] = $id;
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_DELETED";
        }
        $this->send_response($response);
    }

    public function get_kitchen_stations() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_kitchen_stations_table();
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(array("ID", "UUID", "STATION_CODE", "STATION_NAME", "ITEM_ID", "PRICING_ID", "SORT_ORDER", "IS_ACTIVE"), tableName::RMS_KITCHEN_STATIONS)
                ->where(array("IS_ACTIVE" => 1))
                ->order("SORT_ORDER, STATION_CODE", "ASC")
                ->fetchAll();
        $rows = is_array($rows) ? $rows : array();
        $response["SUCCESS"] = count($rows);
        $response["MASSAGE"] = $response["MESSAGE"] = count($rows) > 0 ? "TXN_SUCCESS" : "NO_RECORDS";
        $response["RS"] = $rows;
        $this->send_response($response);
    }

    public function save_kitchen_station() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_kitchen_stations_table();
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $id = intval(isset($arr["ID"]) ? $arr["ID"] : 0);
        $pricingId = intval(isset($arr["PRICING_ID"]) ? $arr["PRICING_ID"] : 0);
        $itemId = intval(isset($arr["ITEM_ID"]) ? $arr["ITEM_ID"] : 0);
        $stationCode = $this->normalize_station_code(isset($arr["STATION_CODE"]) ? $arr["STATION_CODE"] : "");

        if ($pricingId <= 0 && $itemId <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PRODUCT_REQUIRED";
            $this->send_response($response);
            return;
        }

        $columns = array(
            "STATION_CODE" => $stationCode,
            "STATION_NAME" => $this->station_label($stationCode),
            "ITEM_ID" => $itemId,
            "PRICING_ID" => $pricingId,
            "SORT_ORDER" => intval(isset($arr["SORT_ORDER"]) ? $arr["SORT_ORDER"] : 0),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );

        $db = new DbCompanySave($this->database);
        if ($id > 0) {
            $ok = $db->set_table(tableName::RMS_KITCHEN_STATIONS)->set_columns($columns)->update(array("ID" => $id));
            $response["SUCCESS"] = $ok > 0 ? $id : 0;
        } else {
            $existing = $this->find_station_mapping_id($pricingId, $itemId);
            if ($existing > 0) {
                $ok = $db->set_table(tableName::RMS_KITCHEN_STATIONS)->set_columns($columns)->update(array("ID" => $existing));
                $response["SUCCESS"] = $ok > 0 ? $existing : 0;
            } else {
                $columns["CREATE_ON"] = time();
                $columns["CREATE_BY"] = $this->userId;
                $response["SUCCESS"] = $db->set_table(tableName::RMS_KITCHEN_STATIONS)->set_columns($columns)->insert();
            }
        }

        if (intval($response["SUCCESS"]) > 0) {
            $loader = new DbCompanyLoader($this->database);
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $loader->select(array(" * "), tableName::RMS_KITCHEN_STATIONS)->where(array("ID" => intval($response["SUCCESS"])))->fetchRow();
        }
        $this->send_response($response);
    }

    public function delete_kitchen_station() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_kitchen_stations_table();
        $arr = filter_input_array(INPUT_POST);
        $id = intval(isset($arr["ID"]) ? $arr["ID"] : 0);
        if ($id <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_STATION_MAPPING";
            $this->send_response($response);
            return;
        }

        $ok = (new DbCompanySave($this->database))->set_table(tableName::RMS_KITCHEN_STATIONS)->set_columns(array(
                    "IS_ACTIVE" => 0,
                    "UPDATE_ON" => time(),
                    "UPDATE_BY" => $this->userId
                ))->update(array("ID" => $id));
        if ($ok > 0) {
            $response["SUCCESS"] = $id;
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        }
        $this->send_response($response);
    }

    public function get_rms_settings() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        if (!RmsMigrations::isApplied($this->database, self::OPERATIONS_SCHEMA_VERSION)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "RMS_MIGRATION_REQUIRED";
            $this->send_response($response);
            return;
        }
        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $this->rms_settings_for_response($this->rms_settings());
        $this->send_response($response);
    }

    public function save_rms_settings() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }
        if (!RmsAuthorization::canManage()) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PERMISSION_DENIED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $operationResponse = $this->begin_operation("save_rms_settings", $arr, self::OPERATIONS_SCHEMA_VERSION);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $currentSettings = $this->rms_settings();
        $settings = $this->sanitize_rms_settings($arr + array(
            RmsMenuService::MANAGEMENT_SETTING => $currentSettings[RmsMenuService::MANAGEMENT_SETTING]
        ));
        $postedPin = isset($arr["MANAGER_PIN"]) ? preg_replace('/[^0-9]/', '', strval($arr["MANAGER_PIN"])) : "";
        if ($postedPin !== "") {
            $settings["MANAGER_PIN_ENABLED"] = 1;
            $settings["MANAGER_PIN"] = RmsSecurity::hashManagerPin($postedPin);
        }
        if ($postedPin === "" && trim(strval(isset($currentSettings["MANAGER_PIN"]) ? $currentSettings["MANAGER_PIN"] : "")) !== "") {
            $currentPin = trim(strval($currentSettings["MANAGER_PIN"]));
            $settings["MANAGER_PIN"] = RmsSecurity::isPasswordHash($currentPin)
                    ? $currentPin
                    : RmsSecurity::hashManagerPin($currentPin);
        }
        if (intval($settings["MANAGER_PIN_ENABLED"]) > 0 && trim(strval($settings["MANAGER_PIN"])) === "") {
            $response["MASSAGE"] = $response["MESSAGE"] = "MANAGER_PIN_REQUIRED";
            $this->send_response($response);
            return;
        }
        $this->ensure_system_settings_table();

        $db = new DbCompanyLoader($this->database);
        $row = $db->select(array("ID"), tableName::SYSTEM_SETTINGS)->where(array("SETTING_KEY" => "RMS_SETTINGS"))->fetchRow();
        $columns = array(
            "SETTING_KEY" => "RMS_SETTINGS",
            "SETTING_VALUE" => json_encode($settings, JSON_UNESCAPED_SLASHES),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        );

        $save = new DbCompanySave($this->database);
        if ($row) {
            $ok = $save->set_table(tableName::SYSTEM_SETTINGS)->set_columns($columns)->update(array("ID" => $row["ID"]));
        } else {
            $ok = $save->set_table(tableName::SYSTEM_SETTINGS)->set_columns($columns)->insert();
        }

        if ($ok > 0) {
            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $this->rms_settings_for_response($settings);
        }
        $this->send_response($response);
    }

    private function begin_operation($endpoint, $payload, $schemaVersion = RmsMigrations::CURRENT_VERSION) {
        RmsRequestContext::begin($endpoint, $payload);
        $this->activeOperation = null;
        $this->operationStore = null;

        if (is_array($this->database) && !RmsMigrations::isApplied($this->database, $schemaVersion)) {
            return RmsResponse::failure("RMS_MIGRATION_REQUIRED");
        }

        if (!is_array($this->database) || trim(strval(RmsRequestContext::operationUuid())) === "") {
            return null;
        }

        try {
            $companyId = class_exists("OpenAuth") ? intval(OpenAuth::getId()) : 0;
            $this->operationStore = new RmsOperationStore($this->database, $companyId, $this->userId);
            $ticket = $this->operationStore->begin(RmsRequestContext::operationUuid(), $endpoint, $payload);
            if (isset($ticket["STATE"]) && $ticket["STATE"] === "DISABLED") {
                return RmsResponse::failure("RMS_OPERATION_STORE_UNAVAILABLE");
            }
            if (isset($ticket["STATE"]) && in_array($ticket["STATE"], array("REPLAY", "CONFLICT", "IN_PROGRESS"), true)) {
                return isset($ticket["RESPONSE"]) && is_array($ticket["RESPONSE"])
                        ? $ticket["RESPONSE"]
                        : RmsResponse::failure("OPERATION_NOT_AVAILABLE");
            }
            if (isset($ticket["STATE"]) && $ticket["STATE"] === "NEW") {
                $this->activeOperation = $ticket;
            }
        } catch (Throwable $exception) {
            error_log("RMS operation store unavailable: " . $exception->getMessage());
            $this->activeOperation = null;
            $this->operationStore = null;
            return RmsResponse::failure("RMS_OPERATION_STORE_UNAVAILABLE");
        }

        return null;
    }

    private function send_response($response) {
        $response = RmsResponse::normalize($response, RmsRequestContext::endpoint());
        if (is_array($this->activeOperation) && intval($this->activeOperation["ID"]) > 0 && $this->operationStore instanceof RmsOperationStore) {
            try {
                $status = intval($response["SUCCESS"]) > 0 ? "COMPLETE" : "FAILED";
                $this->operationStore->complete($this->activeOperation["ID"], $response, $status);
            } catch (Throwable $exception) {
                error_log("RMS operation result save failed: " . $exception->getMessage());
            }
            $this->activeOperation = null;
        }
        echo json_encode($response);
    }

    private function transaction_operation_context($endpoint) {
        if (RmsRequestContext::endpoint() !== trim(strval($endpoint))
                || !is_array($this->activeOperation)
                || intval(isset($this->activeOperation["ID"]) ? $this->activeOperation["ID"] : 0) <= 0
                || !($this->operationStore instanceof RmsOperationStore)) {
            return array(0, null);
        }
        return array(intval($this->activeOperation["ID"]), $this->operationStore);
    }

    private function complete_transaction_operation($pdo, $operationId, $operationStore, $response) {
        if (intval($operationId) > 0 && $operationStore instanceof RmsOperationStore) {
            $operationResult = RmsResponse::normalize($response, RmsRequestContext::endpoint());
            if (!$operationStore->complete($operationId, $operationResult, "COMPLETE", $pdo)) {
                throw new RuntimeException("RMS_OPERATION_RESULT_WRITE_FAILED");
            }
        }
        return $response;
    }

    public function submit_order_items() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $this->fy = $auth->getFy();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $arr = is_array($arr) ? $arr : array();
            $operationResponse = $this->begin_operation("submit_order_items", $arr);
            if (is_array($operationResponse)) {
                $this->send_response($operationResponse);
                return;
            }
            $this->ensure_order_master_columns();
            $this->ensure_order_item_columns();
            $master = isset($arr["master"]) && is_array($arr["master"]) ? $arr["master"] : NULL;
            $items = isset($arr["items"]) && is_array($arr["items"]) ? $arr["items"] : [];
            $order_context = $this->sanitize_order_context(isset($arr["order_context"]) && is_array($arr["order_context"]) ? $arr["order_context"] : $master);
            $isHotelRoomService = strtoupper(trim(isset($order_context["SERVICE_MODE"]) ? $order_context["SERVICE_MODE"] : "")) === "ROOM_SERVICE";
            if ($isHotelRoomService && !$this->can_hotel_food_create()) {
                $response["MASSAGE"] = $response["MESSAGE"] = "HOTEL_FOOD_ORDERING_PERMISSION_REQUIRED";
                $this->send_response($response);
                return;
            }
            if ($isHotelRoomService && !$this->is_valid_hotel_room_service_context($order_context)) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ROOM_SERVICE_ROOM_REQUIRED";
                $this->send_response($response);
                return;
            }
            $notifyOrderCreated = !$this->is_valid_master($master);
            if (count($items) === 0) {
                $response["MASSAGE"] = "NO_ORDER_ITEMS";
                $this->send_response($response);
                return;
            }
            if (!$this->is_valid_order_context($order_context)) {
                $response["MASSAGE"] = $this->order_context_error($order_context);
                $this->send_response($response);
                return;
            }
            if (!$isHotelRoomService && $order_context["DELIVERY_MODE"] === "DINE_IN" && $this->rms_setting_enabled("REQUIRE_TABLE_FOR_DINE_IN") && !$this->rms_setting_enabled("ALLOW_DINE_IN_WITHOUT_TABLE") && $this->get_order_table_id($master, $items) <= 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = "TABLE_REQUIRED";
                $this->send_response($response);
                return;
            }
            $table_id = $this->get_order_table_id($master, $items);
            $waiter_id = $this->get_order_waiter_id($master, $items, $table_id);
            if (!$isHotelRoomService && $order_context["DELIVERY_MODE"] === "DINE_IN" && $this->rms_setting_enabled("REQUIRE_WAITER") && $waiter_id <= 0) {
                $response["MASSAGE"] = "WAITER_REQUIRED";
                $this->send_response($response);
                return;
            }
            $availability = $this->validate_available_order_items($items);
            if (!$availability["OK"]) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ITEM_UNAVAILABLE";
                $response["RS"] = $availability["ITEMS"];
                $this->send_response($response);
                return;
            }
            $recipeStock = $this->validate_recipe_stock_order_items($items);
            if (!$recipeStock["OK"]) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INGREDIENT_STOCK_SHORT";
                $response["RS"] = $recipeStock["ITEMS"];
                $this->send_response($response);
                return;
            }

            if (!$this->is_valid_master($master) && !$this->rms_setting_enabled("ALLOW_MULTIPLE_ACTIVE_KOT_SAME_TABLE")) {
                $tableId = $this->get_order_table_id($master, $items);
                if ($tableId > 0) {
                    $existingMaster = (new DbCompanyLoader($this->database))->select(array(" * "), tableName::INV_VOUCHER_MASTER_ORDER)
                            ->filter("(VCH_TYPE = ? OR VCH_TYPE = ?) AND TABLE_ID = ? AND VCH_STATUS = ? AND IS_ACTIVE = ? AND ITEM_COUNT > ?", array("KOT", "SALE", $tableId, "UNBILLED", 1, 0))
                            ->order("ID", "DESC")
                            ->fetchRow();
                    if ($existingMaster) {
                        $master = array_merge($existingMaster, $order_context);
                        $notifyOrderCreated = false;
                    }
                }
            }

            try {
                $mutation = $this->submit_order_items_atomic($master, $items, $order_context, $table_id, $waiter_id);
            } catch (Throwable $e) {
                error_log("RMS order submit transaction failed: " . $e->getMessage());
                $message = in_array($e->getMessage(), array("PRODUCT_NOT_FOUND", "MENU_ITEM_NOT_AVAILABLE", "MENU_NOT_ACTIVE", "INVALID_PAID_ADDON", "ITEM_STATE_CHANGED", "INVALID_QNTY", "RMS_MIGRATION_REQUIRED", "RMS_OPERATION_RESULT_WRITE_FAILED", "ROOM_SERVICE_ROOM_INVALID"), true) ? $e->getMessage() : "ORDER_SUBMIT_FAILED";
                $response["MASSAGE"] = $response["MESSAGE"] = $message;
                $this->send_response($response);
                return;
            }
            if (!$mutation["SUCCESS"]) {
                $response["MASSAGE"] = $response["MESSAGE"] = $mutation["MESSAGE"];
                $response["RS"] = isset($mutation["RS"]) ? $mutation["RS"] : array();
                $this->send_response($response);
                return;
            }
            $response["SUCCESS"] = $mutation["SUCCESS"];
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $mutation["RS"];
            if ($notifyOrderCreated) {
                $this->sendRestaurantWhatsAppAlert($response["RS"], "ORDER_RECEIVED");
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    private function submit_order_items_atomic($master, $items, $orderContext, $tableId, $waiterId, $publicRequestId = 0, $approvalNote = "") {
        // Keep schema checks outside the transaction; every mutation below uses one PDO boundary.
        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();
        $this->ensure_kitchen_stations_table();
        $this->ensure_table_booking_columns();
        $db = new DbCompanyLoader($this->database);
        $items = is_array($items) ? $items : array();
        $orderContext = is_array($orderContext) ? $orderContext : array();
        $tableId = intval($tableId);
        $waiterId = intval($waiterId);
        $operationId = 0;
        $operationStore = null;
        $operationEndpoint = RmsRequestContext::endpoint();
        // These two endpoints return this mutation's response directly. Other
        // callers use this helper as one step in a larger response workflow;
        // completing their ticket here would persist a partial response.
        if (in_array($operationEndpoint, array("submit_order_items", "order_item_save", "public_order_request_action"), true)
                && is_array($this->activeOperation)
                && intval($this->activeOperation["ID"]) > 0
                && $this->operationStore instanceof RmsOperationStore) {
            $operationId = intval($this->activeOperation["ID"]);
            $operationStore = $this->operationStore;
        }
        return RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($db, $master, $items, $orderContext, $tableId, $waiterId, $publicRequestId, $approvalNote, $operationId, $operationStore) {
            $master = is_array($master) ? $master : array();
            $masterId = intval(isset($master["ID"]) ? $master["ID"] : 0);
            $lockedMaster = null;

            if (intval($publicRequestId) > 0) {
                $publicLock = $pdo->prepare(
                        "SELECT ID, TABLE_ID, STATUS FROM " . tableName::RMS_PUBLIC_ORDER_REQUESTS . "
                         WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE"
                );
                $publicLock->execute(array(intval($publicRequestId)));
                $publicRequest = $publicLock->fetch(PDO::FETCH_ASSOC);
                if (!$publicRequest) {
                    return array("SUCCESS" => 0, "MESSAGE" => "PUBLIC_ORDER_NOT_FOUND", "RS" => array());
                }
                if (strtoupper(trim(isset($publicRequest["STATUS"]) ? $publicRequest["STATUS"] : "")) !== "PENDING") {
                    return array("SUCCESS" => 0, "MESSAGE" => "PUBLIC_ORDER_STATE_CHANGED", "RS" => array());
                }
                if (intval($publicRequest["TABLE_ID"]) > 0 && intval($publicRequest["TABLE_ID"]) !== $tableId) {
                    return array("SUCCESS" => 0, "MESSAGE" => "TABLE_CONTEXT_MISMATCH", "RS" => array());
                }
            }

            if ($tableId > 0) {
                $tableLock = $pdo->prepare("SELECT ID, STATUS FROM TABLES WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
                $tableLock->execute(array($tableId));
                if (!$tableLock->fetch(PDO::FETCH_ASSOC)) {
                    return array("SUCCESS" => 0, "MESSAGE" => "TABLE_NOT_FOUND", "RS" => array());
                }
            }

            if ($masterId > 0) {
                $masterLock = $pdo->prepare(
                        "SELECT * FROM INV_VOUCHER_MASTER_ORDER WHERE ID = ? AND VCH_TYPE = 'KOT' AND VCH_STATUS = 'UNBILLED' AND IS_ACTIVE = 1 FOR UPDATE"
                );
                $masterLock->execute(array($masterId));
                $lockedMaster = $masterLock->fetch(PDO::FETCH_ASSOC);
                if (!$lockedMaster) {
                    return array("SUCCESS" => 0, "MESSAGE" => "ORDER_NOT_FOUND_OR_ALREADY_BILLED", "RS" => array());
                }
                $lockedTableId = intval(isset($lockedMaster["TABLE_ID"]) ? $lockedMaster["TABLE_ID"] : 0);
                if ($lockedTableId > 0 && $tableId > 0 && $lockedTableId !== $tableId) {
                    return array("SUCCESS" => 0, "MESSAGE" => "TABLE_CONTEXT_MISMATCH", "RS" => array());
                }
                $tableId = $lockedTableId > 0 ? $lockedTableId : $tableId;
                if ($tableId > 0) {
                    $tableLock = $pdo->prepare("SELECT ID, STATUS FROM TABLES WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
                    $tableLock->execute(array($tableId));
                    if (!$tableLock->fetch(PDO::FETCH_ASSOC)) {
                        return array("SUCCESS" => 0, "MESSAGE" => "TABLE_NOT_FOUND", "RS" => array());
                    }
                }
            }

            $requestedMenuId = intval(isset($orderContext["RMS_MENU_ID"]) ? $orderContext["RMS_MENU_ID"] : 0);
            $savedMenuId = intval(isset($lockedMaster["RMS_MENU_ID"]) ? $lockedMaster["RMS_MENU_ID"] : 0);
            if (($requestedMenuId > 0 || $savedMenuId > 0) && !RmsMenuService::isManagementEnabled($this->database)) {
                if ($savedMenuId <= 0) {
                    $defaultMenu = RmsMenuService::resolveMenu($this->database);
                    $savedMenuId = intval($defaultMenu["ID"]);
                }
                $orderContext["RMS_MENU_ID"] = $savedMenuId;
            }

            $itemIds = array();
            foreach ($items as $item) {
                $itemId = intval(is_array($item) && isset($item["ID"]) ? $item["ID"] : 0);
                if ($itemId > 0) {
                    $itemIds[$itemId] = $itemId;
                }
            }
            $lockedItemRows = array();
            if (count($itemIds) > 0) {
                $itemIds = array_values($itemIds);
                sort($itemIds);
                $itemPlaceholders = implode(",", array_fill(0, count($itemIds), "?"));
                $itemLock = $pdo->prepare(
                        "SELECT * FROM INV_VOUCHER_ITEM_ORDER WHERE ID IN (" . $itemPlaceholders . ") ORDER BY ID ASC FOR UPDATE"
                );
                $itemLock->execute($itemIds);
                $lockedItems = $itemLock->fetchAll(PDO::FETCH_ASSOC);
                if (!$lockedItems || count($lockedItems) !== count($itemIds)) {
                    return array("SUCCESS" => 0, "MESSAGE" => "ITEM_STATE_CHANGED", "RS" => array());
                }
                foreach ($lockedItems as $lockedItem) {
                    if (intval($lockedItem["IS_ACTIVE"]) !== 1 || ($masterId > 0 && intval($lockedItem["MASTER_ID"]) !== $masterId)) {
                        return array("SUCCESS" => 0, "MESSAGE" => "ITEM_STATE_CHANGED", "RS" => array());
                    }
                    $lockedItemRows[intval($lockedItem["ID"])] = $lockedItem;
                }
            }

            if ($masterId <= 0) {
                $seedMaster = count($items) > 0 && is_array($items[0])
                        ? array_merge($items[0], $orderContext)
                        : $orderContext;
                $seedMaster["WAITER_ID"] = $waiterId;
                if ($tableId > 0) {
                    $seedMaster["TABLE_ID"] = $tableId;
                }
                $master = $this->create_order_master($seedMaster, true);
                if (!$this->is_valid_master($master)) {
                    $message = isset($master["ERROR_CODE"]) ? $master["ERROR_CODE"] : "ORDER_MASTER_CREATE_FAILED";
                    return array("SUCCESS" => 0, "MESSAGE" => $message, "RS" => array());
                }
                $masterId = intval($master["ID"]);
            } else {
                $master = array_merge($lockedMaster, $orderContext);
                $master["WAITER_ID"] = $waiterId;
                $master["VCH_TYPE"] = "KOT";
                $master["VCH_GROUP"] = voucherGroup::KOT;
                $master["VOUCHER_GROUP"] = voucherGroup::KOT;
                $master["CATEGORY"] = "KOT";
                $masterUpdate = new DbCompanySave($this->database);
                $saved = $masterUpdate->set_table("INV_VOUCHER_MASTER_ORDER")
                        ->set_columns(array_merge(
                                array("WAITER_ID" => $waiterId, "VCH_TYPE" => "KOT", "VCH_GROUP" => voucherGroup::KOT, "CATEGORY" => "KOT"),
                                $this->order_master_context($orderContext),
                                array("UPDATE_ON" => time(), "UPDATE_BY" => $this->userId)
                        ))
                        ->update(array("ID" => $masterId));
                if ($saved <= 0) {
                    return array("SUCCESS" => 0, "MESSAGE" => "ORDER_MASTER_UPDATE_FAILED", "RS" => array());
                }
            }

            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }
                unset($item["WAITER_ID"]);
                $item["MASTER_ID"] = $masterId;
                $item["MODULE_ID"] = $masterId;
                $item["VCH_NO"] = isset($master["VCH_NO"]) ? $master["VCH_NO"] : "";
                $itemId = intval(isset($item["ID"]) ? $item["ID"] : 0);
                if ($itemId > 0) {
                    $item = $this->canonicalize_existing_order_item($item, isset($lockedItemRows[$itemId]) ? $lockedItemRows[$itemId] : array());
                } else {
                    $item = $this->canonicalize_new_order_item($item, $orderContext);
                }
                if (!$this->submit_order_item($item, true)) {
                    return array("SUCCESS" => 0, "MESSAGE" => "ORDER_ITEM_SAVE_FAILED", "RS" => array());
                }
            }

            $master = $this->summary_update_order_master($masterId, true);
            if (!$this->is_valid_master($master)) {
                return array("SUCCESS" => 0, "MESSAGE" => "ORDER_SUMMARY_UPDATE_FAILED", "RS" => array());
            }
            if (strtoupper(trim(isset($orderContext["SERVICE_MODE"]) ? $orderContext["SERVICE_MODE"] : "")) === "ROOM_SERVICE") {
                $this->sync_hotel_food_order_bridge($pdo, $master, $orderContext);
            }
            if (!$this->summary_update_table_master(intval($master["TABLE_ID"]), true)) {
                return array("SUCCESS" => 0, "MESSAGE" => "TABLE_SUMMARY_UPDATE_FAILED", "RS" => array());
            }
            if (intval($publicRequestId) > 0) {
                $requestUpdate = $pdo->prepare(
                        "UPDATE " . tableName::RMS_PUBLIC_ORDER_REQUESTS . "
                         SET STATUS = 'APPROVED', KOT_MASTER_ID = ?, KOT_VCH_NO = ?, ACTION_NOTE = ?,
                             APPROVED_BY = ?, APPROVED_ON = ?, UPDATE_ON = ?, UPDATE_BY = ?
                         WHERE ID = ? AND STATUS = 'PENDING' AND IS_ACTIVE = 1"
                );
                $now = time();
                $requestUpdate->execute(array(
                    intval($master["ID"]), isset($master["VCH_NO"]) ? $master["VCH_NO"] : "", trim(strval($approvalNote)),
                    intval($this->userId), $now, $now, intval($this->userId), intval($publicRequestId)
                ));
                if ($requestUpdate->rowCount() <= 0) {
                    return array("SUCCESS" => 0, "MESSAGE" => "PUBLIC_ORDER_STATE_CHANGED", "RS" => array());
                }
                $approvalReason = trim($approvalNote) !== "" ? trim($approvalNote) : "Public order approved to KOT";
                RmsStatusEvents::recordOrThrow(
                        $this->database,
                        "PUBLIC_ORDER_REQUEST",
                        intval($publicRequestId),
                        "PENDING",
                        "APPROVED",
                        $approvalReason,
                        $pdo
                );
                $approvalId = RmsApprovalStore::recordOrThrow(
                        $this->database,
                        RmsRequestContext::endpoint() === "public_order_request_action" ? "PUBLIC_ORDER_APPROVE_ORDER" : "PUBLIC_ORDER_AUTO_APPROVE",
                        "PUBLIC_ORDER_REQUEST",
                        intval($publicRequestId),
                        $approvalReason,
                        $this->userId,
                        $this->userId,
                        "APPROVED",
                        $pdo
                );
            }
            $transactionResponse = array("SUCCESS" => $masterId, "MASSAGE" => "TXN_SUCCESS", "MESSAGE" => "TXN_SUCCESS", "RS" => $master);
            if (intval($publicRequestId) > 0 && intval(isset($approvalId) ? $approvalId : 0) > 0) {
                $transactionResponse["APPROVAL_ID"] = intval($approvalId);
            }
            if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                $operationResponse = $transactionResponse;
                if (RmsRequestContext::endpoint() === "public_order_request_action" && intval($publicRequestId) > 0) {
                    $requestRead = $pdo->prepare("SELECT * FROM " . tableName::RMS_PUBLIC_ORDER_REQUESTS . " WHERE ID = ? AND IS_ACTIVE = 1");
                    $requestRead->execute(array(intval($publicRequestId)));
                    $updatedRequest = $requestRead->fetch(PDO::FETCH_ASSOC);
                    if (!$updatedRequest) {
                        throw new RuntimeException("PUBLIC_ORDER_RELOAD_FAILED");
                    }
                    $operationResponse = array(
                        "SUCCESS" => $masterId,
                        "MASSAGE" => "TXN_SUCCESS",
                        "MESSAGE" => "TXN_SUCCESS",
                        "RS" => $this->public_order_request_row($updatedRequest),
                        "MASTER" => $master
                    );
                    if (intval(isset($approvalId) ? $approvalId : 0) > 0) {
                        $operationResponse["APPROVAL_ID"] = intval($approvalId);
                    }
                    $transactionResponse["OPERATION_RESPONSE"] = $operationResponse;
                }
                $this->complete_transaction_operation($pdo, $operationId, $operationStore, $operationResponse);
            }
            return $transactionResponse;
        });
    }

    private function is_valid_master($master) {
        return is_array($master) && isset($master["ID"]) && intval($master["ID"]) > 0;
    }

    private function get_order_waiter_id($master, $items, $tableId = 0) {
        if (is_array($master) && isset($master["WAITER_ID"]) && intval($master["WAITER_ID"]) > 0) {
            return intval($master["WAITER_ID"]);
        }
        if (is_array($items)) {
            foreach ($items as $item) {
                if (isset($item["WAITER_ID"]) && intval($item["WAITER_ID"]) > 0) {
                    return intval($item["WAITER_ID"]);
                }
            }
        }
        $activeWaiterId = $this->active_table_waiter_id($tableId);
        if ($activeWaiterId > 0) {
            return $activeWaiterId;
        }
        return 0;
    }

    private function active_table_waiter_id($tableId) {
        $tableId = intval($tableId);
        if ($tableId <= 0) {
            return 0;
        }
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(array("WAITER_ID"), tableName::INV_VOUCHER_MASTER_ORDER)
                ->filter("VCH_TYPE = ? AND TABLE_ID = ? AND VCH_STATUS = ? AND IS_ACTIVE = ? AND ITEM_COUNT > ? AND WAITER_ID > ?", array("KOT", $tableId, "UNBILLED", 1, 0, 0))
                ->order("ID", "ASC")
                ->fetchRow();
        return $row ? intval($row["WAITER_ID"]) : 0;
    }

    private function get_order_table_id($master, $items) {
        if (is_array($master) && isset($master["TABLE_ID"]) && intval($master["TABLE_ID"]) > 0) {
            return intval($master["TABLE_ID"]);
        }
        if (is_array($items)) {
            foreach ($items as $item) {
                if (isset($item["TABLE_ID"]) && intval($item["TABLE_ID"]) > 0) {
                    return intval($item["TABLE_ID"]);
                }
            }
        }
        return 0;
    }

    private function sanitize_order_context($source) {
        $source = is_array($source) ? $source : array();
        $serviceMode = strtoupper(trim(isset($source["SERVICE_MODE"]) ? $source["SERVICE_MODE"] : "RESTAURANT"));
        if (!in_array($serviceMode, array("RESTAURANT", "ROOM_SERVICE"), true)) {
            $serviceMode = "RESTAURANT";
        }
        $mode = isset($source["DELIVERY_MODE"]) ? strtoupper(trim($source["DELIVERY_MODE"])) : "DINE_IN";
        $allowed = array("DINE_IN", "TAKEAWAY", "DELIVERY");
        if (!in_array($mode, $allowed)) {
            $mode = "DINE_IN";
        }
        $guestCount = isset($source["GUEST_COUNT"]) ? intval($source["GUEST_COUNT"]) : 0;
        if ($guestCount < 0) {
            $guestCount = 0;
        }
        // Charges are derived from server settings. Client-provided charge
        // values remain display hints only and are never persisted as truth.
        $extraCharge = 0;
        if ($mode !== "DINE_IN") {
            $settings = $this->rms_settings();
            $extraCharge = $mode === "DELIVERY" ? floatval($settings["DELIVERY_CHARGE"]) : floatval($settings["PACKING_CHARGE"]);
        }
        $paymentStatus = strtoupper(trim(isset($source["ONLINE_PAYMENT_STATUS"]) ? $source["ONLINE_PAYMENT_STATUS"] : ""));
        if (!in_array($paymentStatus, array("UNPAID", "COD", "PAID", "PARTIAL"), true)) {
            $paymentStatus = $mode === "DINE_IN" ? "" : "UNPAID";
        }
        $paymentMode = strtoupper(trim(isset($source["ONLINE_PAYMENT_MODE"]) ? $source["ONLINE_PAYMENT_MODE"] : ""));
        if (!in_array($paymentMode, array("", "CASH", "CARD", "UPI", "ONLINE", "WALLET"), true)) {
            $paymentMode = "";
        }
        return array(
            "SERVICE_MODE" => $serviceMode,
            "HOTEL_BOOKING_ID" => $serviceMode === "ROOM_SERVICE" ? intval(isset($source["HOTEL_BOOKING_ID"]) ? $source["HOTEL_BOOKING_ID"] : 0) : 0,
            "HOTEL_BOOKING_ROOM_ID" => $serviceMode === "ROOM_SERVICE" ? intval(isset($source["HOTEL_BOOKING_ROOM_ID"]) ? $source["HOTEL_BOOKING_ROOM_ID"] : 0) : 0,
            "HOTEL_ROOM_ID" => $serviceMode === "ROOM_SERVICE" ? intval(isset($source["HOTEL_ROOM_ID"]) ? $source["HOTEL_ROOM_ID"] : 0) : 0,
            "HOTEL_ROOM_NUMBER" => $serviceMode === "ROOM_SERVICE" ? trim(isset($source["HOTEL_ROOM_NUMBER"]) ? $source["HOTEL_ROOM_NUMBER"] : "") : "",
            "DELIVERY_MODE" => $mode,
            "ORDER_SOURCE" => $serviceMode === "ROOM_SERVICE" ? "Hotel Room Service" : ($mode === "DINE_IN" ? "" : trim(isset($source["ORDER_SOURCE"]) ? $source["ORDER_SOURCE"] : "Direct")),
            "ORDER_REFF" => $mode === "DINE_IN" ? "" : trim(isset($source["ORDER_REFF"]) ? $source["ORDER_REFF"] : (isset($source["ORDER_REFERENCE"]) ? $source["ORDER_REFERENCE"] : "")),
            "ONLINE_PAYMENT_STATUS" => $mode === "DINE_IN" ? "" : $paymentStatus,
            "ONLINE_PAYMENT_MODE" => $mode === "DINE_IN" ? "" : $paymentMode,
            "ONLINE_PAYMENT_REFERENCE" => $mode === "DINE_IN" ? "" : trim(isset($source["ONLINE_PAYMENT_REFERENCE"]) ? $source["ONLINE_PAYMENT_REFERENCE"] : ""),
            "RMS_MENU_ID" => intval(isset($source["RMS_MENU_ID"]) ? $source["RMS_MENU_ID"] : (isset($source["MENU_ID"]) ? $source["MENU_ID"] : 0)),
            "BUYER_NAME" => isset($source["BUYER_NAME"]) ? trim($source["BUYER_NAME"]) : "",
            "BUYER_PHONE_NO" => isset($source["BUYER_PHONE_NO"]) ? trim($source["BUYER_PHONE_NO"]) : "",
            "DELIVERY_ADDRESS" => isset($source["DELIVERY_ADDRESS"]) ? trim($source["DELIVERY_ADDRESS"]) : "",
            "DELIVERY_NOTE" => isset($source["DELIVERY_NOTE"]) ? trim($source["DELIVERY_NOTE"]) : "",
            "EXTRA_CHARGE_HEAD" => $mode === "DELIVERY" ? "Delivery Charge" : ($mode === "TAKEAWAY" ? "Packing Charge" : ""),
            "EXTRA_CHARGE" => $mode === "DINE_IN" ? 0 : $extraCharge,
            "GUEST_COUNT" => $mode === "DINE_IN" ? $guestCount : 0,
            "NOTES" => isset($source["NOTES"]) ? trim($source["NOTES"]) : ""
        );
    }

    private function is_valid_order_context($context) {
        if (!is_array($context)) {
            return false;
        }
        if (strtoupper(trim(isset($context["SERVICE_MODE"]) ? $context["SERVICE_MODE"] : "")) === "ROOM_SERVICE") {
            return $this->is_valid_hotel_room_service_context($context);
        }
        if (!isset($context["DELIVERY_MODE"]) || $context["DELIVERY_MODE"] === "DINE_IN") {
            return !$this->rms_setting_enabled("REQUIRE_DINE_IN_GUEST_COUNT") || (isset($context["GUEST_COUNT"]) && intval($context["GUEST_COUNT"]) > 0);
        }
        if ($this->rms_setting_enabled("REQUIRE_CUSTOMER_FOR_TAKEAWAY_DELIVERY") && (trim($context["BUYER_NAME"]) === "" || trim($context["BUYER_PHONE_NO"]) === "")) {
            return false;
        }
        if (isset($context["DELIVERY_MODE"]) && $context["DELIVERY_MODE"] === "DELIVERY") {
            return trim($context["BUYER_PHONE_NO"]) !== "" && trim($context["DELIVERY_ADDRESS"]) !== "";
        }
        return true;
    }

    private function order_context_error($context) {
        if (!is_array($context)) {
            return "ORDER_CONTEXT_REQUIRED";
        }
        if (strtoupper(trim(isset($context["SERVICE_MODE"]) ? $context["SERVICE_MODE"] : "")) === "ROOM_SERVICE") {
            return "ROOM_SERVICE_ROOM_REQUIRED";
        }
        if (!isset($context["DELIVERY_MODE"]) || $context["DELIVERY_MODE"] === "DINE_IN") {
            return "GUEST_COUNT_REQUIRED";
        }
        if ($this->rms_setting_enabled("REQUIRE_CUSTOMER_FOR_TAKEAWAY_DELIVERY") && (trim($context["BUYER_NAME"]) === "" || trim($context["BUYER_PHONE_NO"]) === "")) {
            return "CUSTOMER_DETAILS_REQUIRED";
        }
        if ($context["DELIVERY_MODE"] === "DELIVERY") {
            return "DELIVERY_DETAILS_REQUIRED";
        }
        return "ORDER_CONTEXT_REQUIRED";
    }

    private function is_valid_hotel_room_service_context($context) {
        return is_array($context)
                && intval(isset($context["HOTEL_BOOKING_ID"]) ? $context["HOTEL_BOOKING_ID"] : 0) > 0
                && intval(isset($context["HOTEL_BOOKING_ROOM_ID"]) ? $context["HOTEL_BOOKING_ROOM_ID"] : 0) > 0;
    }

    private function can_hotel_food_create() {
        $session = new Session();
        $userAuth = $session->setUserDetals($this->database, $this->userId);
        if ($userAuth && $userAuth->getAccess() === "ADMIN") {
            return true;
        }
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(array("IS_CREATE"), tableName::T_USER_SETTINGS)
                ->filter("USER_ID = ? AND CODE = ? AND IS_ACTIVE = ?", array($this->userId, UserSettings::HOTEL_FOOD_ORDERING, 1))
                ->fetchRow();
        return $row && intval($row["IS_CREATE"]) > 0;
    }

    private function sync_hotel_food_order_bridge($pdo, $master, $orderContext) {
        $bookingId = intval(isset($orderContext["HOTEL_BOOKING_ID"]) ? $orderContext["HOTEL_BOOKING_ID"] : 0);
        $bookingRoomId = intval(isset($orderContext["HOTEL_BOOKING_ROOM_ID"]) ? $orderContext["HOTEL_BOOKING_ROOM_ID"] : 0);
        $roomId = intval(isset($orderContext["HOTEL_ROOM_ID"]) ? $orderContext["HOTEL_ROOM_ID"] : 0);
        $masterId = intval(isset($master["ID"]) ? $master["ID"] : 0);
        if ($bookingId <= 0 || $bookingRoomId <= 0 || $masterId <= 0) {
            throw new RuntimeException("ROOM_SERVICE_ROOM_INVALID");
        }

        $roomLock = $pdo->prepare(
                "SELECT br.ID, br.BOOKING_ID, br.ROOM_ID, br.ROOM_NUMBER, br.STATUS,
                        b.STATUS AS BOOKING_STATUS
                 FROM " . tableName::HOTEL_BOOKING_ROOMS . " br
                 INNER JOIN " . tableName::HOTEL_BOOKINGS . " b ON b.ID = br.BOOKING_ID
                 WHERE br.ID = ? AND br.BOOKING_ID = ?
                   AND br.STATUS IN ('CheckedIn', 'Occupied')
                   AND b.STATUS NOT IN ('Cancelled', 'CheckedOut', 'NoShow')
                 FOR UPDATE"
        );
        $roomLock->execute(array($bookingRoomId, $bookingId));
        $room = $roomLock->fetch(PDO::FETCH_ASSOC);
        if (!$room || ($roomId > 0 && intval($room["ROOM_ID"]) !== $roomId)) {
            throw new RuntimeException("ROOM_SERVICE_ROOM_INVALID");
        }

        $bridgeLock = $pdo->prepare("SELECT * FROM " . tableName::HOTEL_FOOD_ORDERS . " WHERE KOT_MASTER_ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
        $bridgeLock->execute(array($masterId));
        $existing = $bridgeLock->fetch(PDO::FETCH_ASSOC);
        $now = time();
        if ($existing) {
            $status = strtoupper(trim(isset($existing["STATUS"]) ? $existing["STATUS"] : "OPEN"));
            $update = $pdo->prepare(
                    "UPDATE " . tableName::HOTEL_FOOD_ORDERS . "
                     SET BOOKING_ID = ?, BOOKING_ROOM_ID = ?, ROOM_ID = ?, ROOM_NUMBER = ?, SERVICE_MODE = 'ROOM_SERVICE',
                         KOT_MASTER_UUID = ?, UPDATE_ON = ?, UPDATE_BY = ?, LAST_ERROR = NULL
                     WHERE ID = ? AND IS_ACTIVE = 1"
            );
            $update->execute(array(
                $bookingId, $bookingRoomId, intval($room["ROOM_ID"]), $room["ROOM_NUMBER"],
                isset($master["UUID"]) ? $master["UUID"] : null, $now, intval($this->userId), intval($existing["ID"])
            ));
            return;
        }

        $insert = $pdo->prepare(
                "INSERT INTO " . tableName::HOTEL_FOOD_ORDERS . "
                 (KOT_MASTER_ID, KOT_MASTER_UUID, BOOKING_ID, BOOKING_ROOM_ID, ROOM_ID, ROOM_NUMBER, SERVICE_MODE,
                  STATUS, CREATED_BY, CREATE_ON, UPDATE_ON, UPDATE_BY, IS_ACTIVE)
                 VALUES (?, ?, ?, ?, ?, ?, 'ROOM_SERVICE', 'OPEN', ?, ?, ?, ?, 1)"
        );
        $insert->execute(array(
            $masterId, isset($master["UUID"]) ? $master["UUID"] : null, $bookingId, $bookingRoomId,
            intval($room["ROOM_ID"]), $room["ROOM_NUMBER"], intval($this->userId), $now, $now, intval($this->userId)
        ));
    }

    private function default_fulfillment_status($context) {
        $mode = isset($context["DELIVERY_MODE"]) ? strtoupper(trim($context["DELIVERY_MODE"])) : "DINE_IN";
        return in_array($mode, array("TAKEAWAY", "DELIVERY"), true) ? "ACCEPTED" : "";
    }

    private function fulfillment_statuses() {
        return array("ACCEPTED", "PREPARING", "READY", "DISPATCHED", "DELIVERED");
    }

    private function normalize_fulfillment_status($status) {
        $status = strtoupper(trim($status));
        return in_array($status, $this->fulfillment_statuses(), true) ? $status : "";
    }

    public function get_order_items($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $this->ensure_order_item_columns();
            $this->ensure_kitchen_stations_table();
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([
                        "ID", "MASTER_ID", "TABLE_ID", "MODULE_TYPE", "MODULE_ID", "LONGDATE",
                        "LEDGER_ID", "LEDGER_NAME", "VCH_TYPE", "VCH_NO", "VOUCHER_GROUP",
                        "CATEGORY", "ITEM_ID", "ITEM_CODE", "ITEM_NAME", "PRICING_ID", "PACKING",
                        "PACKING_UNIT", "BATCH_NO", "HSN_CODE", "GODOWN_ID", "DESCRIPTION", "COURSE_NAME",
                        "QNTY_BILLED", "IO_TYPE", "QNTY", "QNTY_CAL", "UNIT", "ALT_UNIT",
                        "UNIT_CONVERSION", "MRP", "PRICE", "PRICE_INCL_TAX", "PRICE_EXCL_TAX",
                        "COST", "COST_INCL_TAX", "COST_EXCL_TAX", "TAX_CLASS", "TAX_TYPE", "TAX_CAL_TYPE", "IS_INCLUSIVE_OF_TAX",
                        "TAX_PERCENTAGE", "GST_PERCENTAGE", "VAT_TAX_PERCENTAGE", "CESS_PERCENTAGE",
                        "TAX_AMOUNT", "CGST_AMOUNT", "SGST_AMOUNT", "IGST_AMOUNT", "VAT_AMOUNT",
                        "CESS_AMOUNT", "MRP_TOTAL", "BILLED_AMOUNT", "BILLED_AMOUNT_INCL_TAX",
                        "BILLED_AMOUNT_EXCL_TAX", "ITEM_TOTAL", "ITEM_TOTAL_INCL_TAX",
                        "ITEM_TOTAL_EXCL_TAX", "TOTAL_TAX_AMOUNT", "TOTAL_CGST_VALUE",
                        "TOTAL_SGST_VALUE", "TOTAL_IGST_VALUE", "TOTAL_GST_AMOUNT",
                        "TOTAL_VAT_AMOUNT", "TOTAL_CESS_AMOUNT", "TOTAL_TAX", "TOTAL_AMOUNT",
                        "TOTAL_AMOUNT_INCL_TAX", "TOTAL_AMOUNT_EXCL_TAX", "COST_TOTAL",
                        "COST_TOTAL_INCL_TAX", "COST_TOTAL_EXCL_TAX", "KITCHEN_STATION", "KITCHEN_STATUS",
                        "KITCHEN_STATUS_ON", "KITCHEN_STATUS_BY"
                            ], "INV_VOUCHER_ITEM_ORDER")
                    ->where(["MASTER_ID" => $id, "IS_ACTIVE" => 1])
                    ->fetchAll();
            $this->enrich_kitchen_station_items($rows);
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    public function order_item_save() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $this->fy = $auth->getFy();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $arr = is_array($arr) ? $arr : array();
            $operationResponse = $this->begin_operation("order_item_save", $arr);
            if (is_array($operationResponse)) {
                $this->send_response($operationResponse);
                return;
            }

            $this->ensure_order_master_columns();
            $this->ensure_order_item_columns();
            $this->ensure_kitchen_stations_table();
            $this->ensure_table_booking_columns();

            $masterId = intval(isset($arr["MASTER_ID"]) ? $arr["MASTER_ID"] : 0);
            $item = $arr;
            $existingMaster = null;
            if ($masterId > 0) {
                $existingMaster = (new DbCompanyLoader($this->database))->select(array(" * "), tableName::INV_VOUCHER_MASTER_ORDER)
                        ->where(array("ID" => $masterId, "VCH_TYPE" => "KOT", "VCH_STATUS" => "UNBILLED", "IS_ACTIVE" => 1))
                        ->fetchRow();
                if (!$existingMaster) {
                    $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_NOT_FOUND_OR_ALREADY_BILLED";
                    $this->send_response($response);
                    return;
                }
                $master = $existingMaster;
            } else {
                $master = array();
            }
            $contextSource = $existingMaster ? array_merge($existingMaster, $arr) : $arr;
            $orderContext = $this->sanitize_order_context($contextSource);
            $tableId = intval(isset($contextSource["TABLE_ID"]) ? $contextSource["TABLE_ID"] : 0);
            $waiterId = intval(isset($contextSource["WAITER_ID"]) ? $contextSource["WAITER_ID"] : 0);

            if ($masterId <= 0 && !$this->is_valid_order_seed($arr)) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_ORDER_MASTER_SEED";
                $this->send_response($response);
                return;
            }
            if (!$this->is_valid_order_context($orderContext)) {
                $response["MASSAGE"] = $response["MESSAGE"] = $this->order_context_error($orderContext);
                $this->send_response($response);
                return;
            }
            $availability = $this->validate_available_order_items(array($item));
            if (!$availability["OK"]) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ITEM_UNAVAILABLE";
                $response["RS"] = $availability["ITEMS"];
                $this->send_response($response);
                return;
            }
            $recipeStock = $this->validate_recipe_stock_order_items(array($item));
            if (!$recipeStock["OK"]) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INGREDIENT_STOCK_SHORT";
                $response["RS"] = $recipeStock["ITEMS"];
                $this->send_response($response);
                return;
            }

            try {
                $mutation = $this->submit_order_items_atomic($master, array($item), $orderContext, $tableId, $waiterId);
            } catch (Throwable $e) {
                error_log("RMS single item save transaction failed: " . $e->getMessage());
                $message = in_array($e->getMessage(), array("PRODUCT_NOT_FOUND", "MENU_ITEM_NOT_AVAILABLE", "MENU_NOT_ACTIVE", "INVALID_PAID_ADDON", "ITEM_STATE_CHANGED", "INVALID_QNTY", "RMS_MIGRATION_REQUIRED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true) ? $e->getMessage() : "ORDER_ITEM_SAVE_FAILED";
                $response["MASSAGE"] = $response["MESSAGE"] = $message;
                $this->send_response($response);
                return;
            }
            if (intval($mutation["SUCCESS"]) <= 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = isset($mutation["MESSAGE"]) ? $mutation["MESSAGE"] : "ORDER_ITEM_SAVE_FAILED";
                $response["RS"] = isset($mutation["RS"]) ? $mutation["RS"] : array();
                $this->send_response($response);
                return;
            }
            $response["SUCCESS"] = $mutation["SUCCESS"];
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $mutation["RS"];
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    private function create_order_master($arr, $skipSchema = false) {
        if (!$this->is_valid_order_seed($arr)) {
            return array();
        }
        if (!$skipSchema) {
            $this->ensure_order_master_columns();
        }

        $dbX = new DbCompanyLoader($this->database);
        $fy = $this->fy !== "" ? $this->fy : date("Y") . "-" . date("y", strtotime("+1 year"));
        $slNo = RmsDocumentSequence::next($dbX->pdo(), $fy, voucherGroup::KOT, $this->userId);
        $columns = array();
        $columns["VCH_GROUP"] = voucherGroup::KOT;
        $columns["VCH_TYPE"] = "KOT";
        $columns["CATEGORY"] = "KOT";
        $columns["TAX_NAME"] = "N/A";
        $columns["LEDGER_ID"] = intval(isset($arr["LEDGER_ID"]) ? $arr["LEDGER_ID"] : 0);
        $columns["LEDGER_NAME"] = isset($arr["LEDGER_NAME"]) ? trim($arr["LEDGER_NAME"]) : "";
        $columns["TABLE_ID"] = intval(isset($arr["TABLE_ID"]) ? $arr["TABLE_ID"] : 0);
        $columns["WAITER_ID"] = isset($arr["WAITER_ID"]) ? intval($arr["WAITER_ID"]) : 0;
        $orderContext = $this->sanitize_order_context($arr);
        foreach ($this->order_master_context($orderContext) as $key => $value) {
            $columns[$key] = $value;
        }
        $columns["LONGDATE"] = isset($arr["LONGDATE"]) && intval($arr["LONGDATE"]) > 0 ? intval($arr["LONGDATE"]) : time();
        $columns["VCH_STATUS"] = "UNBILLED";
        $columns["STATUS_CHANGE_ON"] = time();
        $columns["KITCHEN_STATUS"] = "SENT_TO_KITCHEN";
        $columns["KITCHEN_STATUS_ON"] = time();
        $columns["KITCHEN_STATUS_BY"] = $this->userId;
        $columns["FULFILLMENT_STATUS"] = $this->default_fulfillment_status($orderContext);
        $columns["FULFILLMENT_STATUS_ON"] = time();
        $columns["FULFILLMENT_STATUS_BY"] = $this->userId;

        $columns["SL_NO"] = intval($slNo);
        $columns["PREFIX"] = !empty($arr["PREFIX"]) ? trim($arr["PREFIX"]) : "N/A";
        $columns["FYEAR"] = $fy;
        $columns["VCH_NO"] = $columns["FYEAR"] . "/" . $columns["SL_NO"];
        if (!empty($arr["PRINT_NAME"])) {
            $columns["PRINT_NAME"] = trim($arr["PRINT_NAME"]);
        }
        if (!empty($arr["DEFAULT_LOCATION"])) {
            $columns["GODOWN_ID"] = intval($arr["DEFAULT_LOCATION"]);
        } elseif (!empty($arr["GODOWN_ID"])) {
            $columns["GODOWN_ID"] = intval($arr["GODOWN_ID"]);
        }
        if (!empty($arr["TAX_NAME"])) {
            $columns["TAX_NAME"] = trim($arr["TAX_NAME"]);
        }
        if (isset($arr["AC_LEDGER"]) || isset($arr["AC_LEDGER_ID"])) {
            $columns["AC_LEDGER"] = intval(isset($arr["AC_LEDGER"]) ? $arr["AC_LEDGER"] : $arr["AC_LEDGER_ID"]);
        }
        if (isset($arr["TAX_LEDGER"])) {
            $columns["TAX_LEDGER"] = intval($arr["TAX_LEDGER"]);
        }
        if (isset($arr["EXTRA_CHARGE_LEDGER"]) || isset($arr["EXTRA_CHARGE_LEDGER_ID"])) {
            $columns["EXTRA_CHARGE_LEDGER"] = intval(isset($arr["EXTRA_CHARGE_LEDGER"]) ? $arr["EXTRA_CHARGE_LEDGER"] : $arr["EXTRA_CHARGE_LEDGER_ID"]);
        }
        if (isset($arr["ADJUSTMENT_LEDGER"]) || isset($arr["ADJUSTMENT_LEDGER_ID"])) {
            $columns["ADJUSTMENT_LEDGER"] = intval(isset($arr["ADJUSTMENT_LEDGER"]) ? $arr["ADJUSTMENT_LEDGER"] : $arr["ADJUSTMENT_LEDGER_ID"]);
        }
        if (isset($arr["ROUND_OFF_LEDGER"]) || isset($arr["ROUND_OFF_LEDGER_ID"])) {
            $columns["ROUND_OFF_LEDGER"] = intval(isset($arr["ROUND_OFF_LEDGER"]) ? $arr["ROUND_OFF_LEDGER"] : $arr["ROUND_OFF_LEDGER_ID"]);
        }
        if (isset($arr["DISCOUNT_LEDGER"]) || isset($arr["DISCOUNT_LEDGER_ID"])) {
            $columns["DISCOUNT_LEDGER"] = intval(isset($arr["DISCOUNT_LEDGER"]) ? $arr["DISCOUNT_LEDGER"] : $arr["DISCOUNT_LEDGER_ID"]);
        }

        $columns["CREATE_ON"] = time();
        $columns["CREATE_BY"] = $this->userId;

        $db = new DbCompanySave($this->database);
        try {
            $masterId = intval($db->set_table("INV_VOUCHER_MASTER_ORDER")->set_columns($columns)->insert(true));
        } catch (PDOException $exception) {
            error_log("KOT order master insert failed [" . RmsRequestContext::traceId() . "]: " . $exception->getMessage());
            return (string) $exception->getCode() === "42S22"
                    ? array("ERROR_CODE" => "RMS_MIGRATION_REQUIRED")
                    : array();
        }
        if ($masterId <= 0) {
            error_log("KOT order master insert returned no ID [" . RmsRequestContext::traceId() . "]");
            return array();
        }

        $resp = $dbX->select(array("*"), "INV_VOUCHER_MASTER_ORDER")->where(array("ID" => $masterId))->fetchRow();
        if (!$resp) {
            $resp = $columns;
            $resp["ID"] = $masterId;
        }

        return $resp;
    }

    private function order_master_context($context) {
        $context = is_array($context) ? $context : array();
        $allowed = array(
            "DELIVERY_MODE", "ORDER_SOURCE", "ORDER_REFF", "ONLINE_PAYMENT_STATUS",
            "ONLINE_PAYMENT_MODE", "ONLINE_PAYMENT_REFERENCE", "BUYER_NAME",
            "BUYER_PHONE_NO", "DELIVERY_ADDRESS", "DELIVERY_NOTE", "EXTRA_CHARGE_HEAD",
            "EXTRA_CHARGE", "GUEST_COUNT", "NOTES"
        );
        $filtered = array();
        foreach ($allowed as $key) {
            if (array_key_exists($key, $context)) {
                $filtered[$key] = $context[$key];
            }
        }
        $menuId = intval(isset($context["RMS_MENU_ID"]) ? $context["RMS_MENU_ID"] : 0);
        if ($menuId > 0) {
            $menu = RmsMenuService::resolveMenu(
                    $this->database,
                    $menuId,
                    isset($context["SERVICE_MODE"]) ? $context["SERVICE_MODE"] : "RESTAURANT",
                    isset($context["DELIVERY_MODE"]) ? $context["DELIVERY_MODE"] : "DINE_IN"
            );
            $filtered["RMS_MENU_ID"] = intval($menu["ID"]);
            $filtered["RMS_MENU_NAME"] = isset($menu["NAME"]) ? trim($menu["NAME"]) : "";
        }
        return $filtered;
    }

    private function is_valid_order_seed($arr) {
        if (!is_array($arr)) {
            return false;
        }
        $mode = isset($arr["DELIVERY_MODE"]) ? strtoupper(trim($arr["DELIVERY_MODE"])) : (isset($arr["order_context"]["DELIVERY_MODE"]) ? strtoupper(trim($arr["order_context"]["DELIVERY_MODE"])) : "DINE_IN");
        $serviceMode = isset($arr["SERVICE_MODE"]) ? strtoupper(trim($arr["SERVICE_MODE"])) : (isset($arr["order_context"]["SERVICE_MODE"]) ? strtoupper(trim($arr["order_context"]["SERVICE_MODE"])) : "RESTAURANT");
        $isRoomService = $serviceMode === "ROOM_SERVICE";
        $isDineIn = $mode === "DINE_IN";
        $tableOk = $isRoomService || !$isDineIn || intval(isset($arr["TABLE_ID"]) ? $arr["TABLE_ID"] : 0) > 0 || $this->rms_setting_enabled("ALLOW_DINE_IN_WITHOUT_TABLE");
        $waiterOk = $isRoomService || !$isDineIn || intval(isset($arr["WAITER_ID"]) ? $arr["WAITER_ID"] : 0) > 0 || !$this->rms_setting_enabled("REQUIRE_WAITER");
        return isset($arr["LEDGER_ID"]) && intval($arr["LEDGER_ID"]) > 0 && $tableOk && $waiterOk;
    }

    public function order_kitchen_status_update() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $operationResponse = $this->begin_operation("order_kitchen_status_update", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $uuid = isset($arr["UUID"]) ? trim($arr["UUID"]) : "";
        $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
        $status = isset($arr["KITCHEN_STATUS"]) ? strtoupper(trim($arr["KITCHEN_STATUS"])) : "";

        if ($uuid === "" && $id <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_ORDER_ID";
            $this->send_response($response);
            return;
        }
        if (!in_array($status, $this->kitchen_statuses())) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_KITCHEN_STATUS";
            $this->send_response($response);
            return;
        }

        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();
        $this->ensure_kitchen_stations_table();
        $db = new DbCompanyLoader($this->database);
        $master = $db->select(array(" * "), "INV_VOUCHER_MASTER_ORDER")
                ->filter("(UUID = ? OR ID = ?) AND (VCH_TYPE = ? OR VCH_TYPE = ?) AND VCH_STATUS = ? AND IS_ACTIVE = ?", array($uuid, $id, "KOT", "SALE", "UNBILLED", 1))
                ->fetchRow();

        if (!$master) {
            $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_NOT_FOUND_OR_ALREADY_BILLED";
            $this->send_response($response);
            return;
        }
        $currentStatus = strtoupper(trim(isset($master["KITCHEN_STATUS"]) ? $master["KITCHEN_STATUS"] : ""));
        if ($currentStatus === "") {
            $currentStatus = "SENT_TO_KITCHEN";
        }
        if (!RmsStatusCatalog::canTransition("KITCHEN", $currentStatus, $status)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_KITCHEN_TRANSITION";
            $this->send_response($response);
            return;
        }

        $now = time();
        $operationId = is_array($this->activeOperation) ? intval(isset($this->activeOperation["ID"]) ? $this->activeOperation["ID"] : 0) : 0;
        $operationStore = $this->operationStore;
        $transactionResult = null;
        try {
            $transactionResult = RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($master, $status, $now, $operationId, $operationStore) {
                $lock = $pdo->prepare("SELECT ID, KITCHEN_STATUS FROM INV_VOUCHER_MASTER_ORDER WHERE ID = ? AND VCH_STATUS = 'UNBILLED' AND IS_ACTIVE = 1 FOR UPDATE");
                $lock->execute(array(intval($master["ID"])));
                $lockedMaster = $lock->fetch(PDO::FETCH_ASSOC);
                if (!$lockedMaster) {
                    throw new RuntimeException("ORDER_STATE_CHANGED");
                }
                $lockedStatus = strtoupper(trim(isset($lockedMaster["KITCHEN_STATUS"]) ? $lockedMaster["KITCHEN_STATUS"] : ""));
                if ($lockedStatus === "") {
                    $lockedStatus = "SENT_TO_KITCHEN";
                }
                if (!RmsStatusCatalog::canTransition("KITCHEN", $lockedStatus, $status)) {
                    throw new RuntimeException("INVALID_KITCHEN_TRANSITION");
                }
                $masterUpdate = $pdo->prepare("UPDATE INV_VOUCHER_MASTER_ORDER SET KITCHEN_STATUS = ?, KITCHEN_STATUS_ON = ?, KITCHEN_STATUS_BY = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND IS_ACTIVE = 1");
                if (!$masterUpdate->execute(array($status, $now, $this->userId, $now, $this->userId, intval($master["ID"])))) {
                    throw new RuntimeException("ORDER_UPDATE_FAILED");
                }
                $itemCount = $pdo->prepare("SELECT COUNT(ID) FROM INV_VOUCHER_ITEM_ORDER WHERE MASTER_ID = ? AND MODULE_TYPE = 'KOT' AND IS_ACTIVE = 1 AND COALESCE(KITCHEN_STATUS, '') <> 'CANCELLED'");
                $itemCount->execute(array(intval($master["ID"])));
                if (intval($itemCount->fetchColumn()) <= 0) {
                    throw new RuntimeException("ORDER_ITEMS_NOT_FOUND");
                }
                $itemUpdate = $pdo->prepare("UPDATE INV_VOUCHER_ITEM_ORDER SET KITCHEN_STATUS = ?, KITCHEN_STATUS_ON = ?, KITCHEN_STATUS_BY = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE MASTER_ID = ? AND MODULE_TYPE = 'KOT' AND IS_ACTIVE = 1 AND COALESCE(KITCHEN_STATUS, '') <> 'CANCELLED'");
                if (!$itemUpdate->execute(array($status, $now, $this->userId, $now, $this->userId, intval($master["ID"]))) || ($itemUpdate->rowCount() <= 0 && $lockedStatus !== $status)) {
                    throw new RuntimeException("ORDER_ITEM_UPDATE_FAILED");
                }
                RmsStatusEvents::recordOrThrow($this->database, "ORDER", intval($master["ID"]), $lockedStatus, $status, "", $pdo);
                $fresh = $pdo->prepare("SELECT * FROM INV_VOUCHER_MASTER_ORDER WHERE ID = ? LIMIT 1");
                $fresh->execute(array(intval($master["ID"])));
                $updatedMaster = $fresh->fetch(PDO::FETCH_ASSOC);
                if (!$updatedMaster) {
                    throw new RuntimeException("ORDER_RELOAD_FAILED");
                }
                $transactionResponse = array("SUCCESS" => intval($updatedMaster["ID"]), "MASSAGE" => "TXN_SUCCESS", "MESSAGE" => "TXN_SUCCESS", "RS" => $updatedMaster);
                if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                    $operationResult = RmsResponse::normalize($transactionResponse, RmsRequestContext::endpoint());
                    if (!$operationStore->complete($operationId, $operationResult, "COMPLETE", $pdo)) {
                        throw new RuntimeException("RMS_OPERATION_RESULT_WRITE_FAILED");
                    }
                }
                return $transactionResponse;
            });
        } catch (Throwable $e) {
            error_log("RMS kitchen order update failed: " . $e->getMessage());
            $errorCode = $e->getMessage();
            $response["MASSAGE"] = $response["MESSAGE"] = in_array($errorCode, array("ORDER_STATE_CHANGED", "ORDER_UPDATE_FAILED", "INVALID_KITCHEN_TRANSITION", "ORDER_ITEMS_NOT_FOUND", "ORDER_ITEM_UPDATE_FAILED", "RMS_STATUS_EVENT_WRITE_FAILED", "ORDER_RELOAD_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true) ? $errorCode : "KITCHEN_UPDATE_FAILED";
        }

        if (is_array($transactionResult) && intval(isset($transactionResult["SUCCESS"]) ? $transactionResult["SUCCESS"] : 0) > 0) {
            $response["SUCCESS"] = $transactionResult["SUCCESS"];
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = isset($transactionResult["RS"]) ? $transactionResult["RS"] : array();
        } elseif (is_array($transactionResult) && isset($transactionResult["MESSAGE"])) {
            $response["MASSAGE"] = $response["MESSAGE"] = $transactionResult["MESSAGE"];
        }
        if (intval(isset($response["SUCCESS"]) ? $response["SUCCESS"] : 0) > 0 && in_array($status, array("PREPARING", "READY"), true)) {
            $this->sendRestaurantWhatsAppAlert($response["RS"], $status);
        }
        $this->send_response($response);
    }

    public function order_item_kitchen_status_update() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $operationResponse = $this->begin_operation("order_item_kitchen_status_update", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $itemId = intval(isset($arr["ITEM_ID"]) ? $arr["ITEM_ID"] : (isset($arr["ID"]) ? $arr["ID"] : 0));
        $status = isset($arr["KITCHEN_STATUS"]) ? strtoupper(trim($arr["KITCHEN_STATUS"])) : "";
        if ($itemId <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_ITEM_ID";
            $this->send_response($response);
            return;
        }
        if (!in_array($status, $this->kitchen_statuses())) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_KITCHEN_STATUS";
            $this->send_response($response);
            return;
        }

        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();
        $this->ensure_sale_master_columns();
        $db = new DbCompanyLoader($this->database);
        $item = $db->select(array(" * "), "INV_VOUCHER_ITEM_ORDER")
                ->where(array("ID" => $itemId, "MODULE_TYPE" => "KOT", "IS_ACTIVE" => 1))
                ->fetchRow();
        if (!$item) {
            $response["MASSAGE"] = $response["MESSAGE"] = "ITEM_NOT_FOUND";
            $this->send_response($response);
            return;
        }
        $master = $db->select(array(" * "), "INV_VOUCHER_MASTER_ORDER")
                ->where(array("ID" => $item["MASTER_ID"], "VCH_TYPE" => "KOT", "VCH_STATUS" => "UNBILLED", "IS_ACTIVE" => 1))
                ->fetchRow();
        if (!$master) {
            $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_NOT_FOUND_OR_ALREADY_BILLED";
            $this->send_response($response);
            return;
        }
        $currentStatus = strtoupper(trim(isset($item["KITCHEN_STATUS"]) ? $item["KITCHEN_STATUS"] : ""));
        if ($currentStatus === "") {
            $currentStatus = strtoupper(trim(isset($master["KITCHEN_STATUS"]) ? $master["KITCHEN_STATUS"] : ""));
        }
        if ($currentStatus === "") {
            $currentStatus = "SENT_TO_KITCHEN";
        }
        if (!RmsStatusCatalog::canTransition("KITCHEN", $currentStatus, $status)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_KITCHEN_TRANSITION";
            $this->send_response($response);
            return;
        }

        $now = time();
        $operationId = is_array($this->activeOperation) ? intval(isset($this->activeOperation["ID"]) ? $this->activeOperation["ID"] : 0) : 0;
        $operationStore = $this->operationStore;
        $transactionResult = null;
        try {
            $transactionResult = RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($master, $itemId, $status, $now, $operationId, $operationStore) {
                $lock = $pdo->prepare("SELECT i.ID, i.KITCHEN_STATUS, m.KITCHEN_STATUS AS MASTER_KITCHEN_STATUS FROM INV_VOUCHER_ITEM_ORDER i INNER JOIN INV_VOUCHER_MASTER_ORDER m ON m.ID = i.MASTER_ID WHERE i.ID = ? AND i.IS_ACTIVE = 1 AND m.VCH_STATUS = 'UNBILLED' AND m.IS_ACTIVE = 1 FOR UPDATE");
                $lock->execute(array($itemId));
                $lockedItem = $lock->fetch(PDO::FETCH_ASSOC);
                if (!$lockedItem) {
                    throw new RuntimeException("ITEM_STATE_CHANGED");
                }
                $lockedStatus = strtoupper(trim(isset($lockedItem["KITCHEN_STATUS"]) ? $lockedItem["KITCHEN_STATUS"] : ""));
                if ($lockedStatus === "") {
                    $lockedStatus = strtoupper(trim(isset($lockedItem["MASTER_KITCHEN_STATUS"]) ? $lockedItem["MASTER_KITCHEN_STATUS"] : ""));
                }
                if ($lockedStatus === "") {
                    $lockedStatus = "SENT_TO_KITCHEN";
                }
                if (!RmsStatusCatalog::canTransition("KITCHEN", $lockedStatus, $status)) {
                    throw new RuntimeException("INVALID_KITCHEN_TRANSITION");
                }
                $itemUpdate = $pdo->prepare("UPDATE INV_VOUCHER_ITEM_ORDER SET KITCHEN_STATUS = ?, KITCHEN_STATUS_ON = ?, KITCHEN_STATUS_BY = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND IS_ACTIVE = 1");
                if (!$itemUpdate->execute(array($status, $now, $this->userId, $now, $this->userId, $itemId))) {
                    throw new RuntimeException("ORDER_ITEM_UPDATE_FAILED");
                }
                $eventFromStatus = $lockedStatus;
                $this->sync_master_kitchen_status_from_items($master["ID"]);
                RmsStatusEvents::recordOrThrow($this->database, "ORDER_ITEM", $itemId, $eventFromStatus, $status, "", $pdo);
                $freshItem = $pdo->prepare("SELECT * FROM INV_VOUCHER_ITEM_ORDER WHERE ID = ? LIMIT 1");
                $freshItem->execute(array($itemId));
                $updatedItem = $freshItem->fetch(PDO::FETCH_ASSOC);
                if (!$updatedItem) {
                    throw new RuntimeException("ORDER_ITEM_RELOAD_FAILED");
                }
                $freshMaster = $pdo->prepare("SELECT * FROM INV_VOUCHER_MASTER_ORDER WHERE ID = ? LIMIT 1");
                $freshMaster->execute(array(intval($master["ID"])));
                $updatedMaster = $freshMaster->fetch(PDO::FETCH_ASSOC);
                if (!$updatedMaster) {
                    throw new RuntimeException("ORDER_RELOAD_FAILED");
                }
                $transactionResponse = array(
                    "SUCCESS" => $itemId,
                    "MASSAGE" => "TXN_SUCCESS",
                    "MESSAGE" => "TXN_SUCCESS",
                    "RS" => array("ITEM" => $updatedItem, "MASTER" => $updatedMaster)
                );
                if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                    $operationResult = RmsResponse::normalize($transactionResponse, RmsRequestContext::endpoint());
                    if (!$operationStore->complete($operationId, $operationResult, "COMPLETE", $pdo)) {
                        throw new RuntimeException("RMS_OPERATION_RESULT_WRITE_FAILED");
                    }
                }
                return $transactionResponse;
            });
        } catch (Throwable $e) {
            error_log("RMS kitchen item update failed: " . $e->getMessage());
            $errorCode = $e->getMessage();
            $response["MASSAGE"] = $response["MESSAGE"] = in_array($errorCode, array("ITEM_STATE_CHANGED", "INVALID_KITCHEN_TRANSITION", "ORDER_ITEM_UPDATE_FAILED", "RMS_STATUS_EVENT_WRITE_FAILED", "ORDER_ITEM_RELOAD_FAILED", "ORDER_RELOAD_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true) ? $errorCode : "KITCHEN_UPDATE_FAILED";
        }

        if (is_array($transactionResult) && intval(isset($transactionResult["SUCCESS"]) ? $transactionResult["SUCCESS"] : 0) > 0) {
            $response["SUCCESS"] = $transactionResult["SUCCESS"];
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = isset($transactionResult["RS"]) ? $transactionResult["RS"] : array();
        } elseif (is_array($transactionResult) && isset($transactionResult["MESSAGE"])) {
            $response["MASSAGE"] = $response["MESSAGE"] = $transactionResult["MESSAGE"];
        }
        $this->send_response($response);
    }

    public function kitchen_orders() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array(), "CANCELLATIONS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_order_master_columns();
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(array(" * "), "INV_VOUCHER_MASTER_ORDER")
                ->filter("(VCH_TYPE = ? OR VCH_TYPE = ?) AND VCH_STATUS = ? AND IS_ACTIVE = ? AND ITEM_COUNT > ?", array("KOT", "SALE", "UNBILLED", 1, 0))
                ->order("CREATE_ON", "ASC")
                ->fetchAll();
        $kdsSettings = $this->rms_settings();
        $yellowAfter = max(1, intval(isset($kdsSettings["KDS_YELLOW_AFTER_MINUTES"]) ? $kdsSettings["KDS_YELLOW_AFTER_MINUTES"] : 10) * 60);
        $redAfter = max($yellowAfter, intval(isset($kdsSettings["KDS_RED_AFTER_MINUTES"]) ? $kdsSettings["KDS_RED_AFTER_MINUTES"] : 20) * 60);

        $masterIds = array();
        $tableIds = array();
        foreach (is_array($rows) ? $rows : array() as $row) {
            $masterId = intval(isset($row["ID"]) ? $row["ID"] : 0);
            $tableId = intval(isset($row["TABLE_ID"]) ? $row["TABLE_ID"] : 0);
            if ($masterId > 0) {
                $masterIds[$masterId] = $masterId;
            }
            if ($tableId > 0) {
                $tableIds[$tableId] = $tableId;
            }
        }
        $itemsByMaster = array();
        if (count($masterIds) > 0) {
            $masterIdValues = array_values($masterIds);
            $masterPlaceholders = implode(",", array_fill(0, count($masterIdValues), "?"));
            $kitchenItems = $db->select(array(" * "), "INV_VOUCHER_ITEM_ORDER")
                    ->filter("MASTER_ID IN (" . $masterPlaceholders . ") AND IS_ACTIVE = ?", array_merge($masterIdValues, array(1)))
                    ->fetchAll();
            foreach (is_array($kitchenItems) ? $kitchenItems : array() as $kitchenItem) {
                $itemsByMaster[intval($kitchenItem["MASTER_ID"])][] = $kitchenItem;
            }
        }
        $tablesById = array();
        if (count($tableIds) > 0) {
            $tableIdValues = array_values($tableIds);
            $tablePlaceholders = implode(",", array_fill(0, count($tableIdValues), "?"));
            $kitchenTables = $db->select(array("ID", "TABLE_NAME", "TABLE_NUMBER", "SECTION"), "TABLES")
                    ->filter("ID IN (" . $tablePlaceholders . ")", $tableIdValues)
                    ->fetchAll();
            foreach (is_array($kitchenTables) ? $kitchenTables : array() as $kitchenTable) {
                $tablesById[intval($kitchenTable["ID"])] = $kitchenTable;
            }
        }

        for ($index = 0; $index < count($rows); $index++) {
            if (!isset($rows[$index]["KITCHEN_STATUS"]) || trim($rows[$index]["KITCHEN_STATUS"]) === "") {
                $rows[$index]["KITCHEN_STATUS"] = "SENT_TO_KITCHEN";
            }
            $masterStatusOn = intval(isset($rows[$index]["KITCHEN_STATUS_ON"]) ? $rows[$index]["KITCHEN_STATUS_ON"] : 0);
            if ($masterStatusOn <= 0) {
                $masterStatusOn = intval(isset($rows[$index]["CREATE_ON"]) ? $rows[$index]["CREATE_ON"] : time());
            }
            $masterAge = max(0, time() - $masterStatusOn);
            $rows[$index]["KITCHEN_AGE_SECONDS"] = $masterAge;
            $rows[$index]["KITCHEN_DELAY_LEVEL"] = $masterAge >= $redAfter ? "RED" : ($masterAge >= $yellowAfter ? "YELLOW" : "NORMAL");
            $rows[$index]["KITCHEN_DELAYED"] = $masterAge >= $redAfter ? 1 : 0;
            $rows[$index]["ITEMS"] = isset($itemsByMaster[intval($rows[$index]["ID"])]) ? $itemsByMaster[intval($rows[$index]["ID"])] : array();
            $this->enrich_kitchen_station_items($rows[$index]["ITEMS"]);
            for ($itemIndex = 0; $itemIndex < count($rows[$index]["ITEMS"]); $itemIndex++) {
                if (!isset($rows[$index]["ITEMS"][$itemIndex]["KITCHEN_STATUS"]) || trim($rows[$index]["ITEMS"][$itemIndex]["KITCHEN_STATUS"]) === "") {
                    $rows[$index]["ITEMS"][$itemIndex]["KITCHEN_STATUS"] = isset($rows[$index]["KITCHEN_STATUS"]) ? $rows[$index]["KITCHEN_STATUS"] : "SENT_TO_KITCHEN";
                }
                $itemStatusOn = intval(isset($rows[$index]["ITEMS"][$itemIndex]["KITCHEN_STATUS_ON"]) ? $rows[$index]["ITEMS"][$itemIndex]["KITCHEN_STATUS_ON"] : 0);
                $itemAge = max(0, time() - ($itemStatusOn > 0 ? $itemStatusOn : $masterStatusOn));
                $rows[$index]["ITEMS"][$itemIndex]["KITCHEN_AGE_SECONDS"] = $itemAge;
                $rows[$index]["ITEMS"][$itemIndex]["KITCHEN_DELAY_LEVEL"] = $itemAge >= $redAfter ? "RED" : ($itemAge >= $yellowAfter ? "YELLOW" : "NORMAL");
            }
            $tableId = intval(isset($rows[$index]["TABLE_ID"]) ? $rows[$index]["TABLE_ID"] : 0);
            $rows[$index]["TABLE"] = isset($tablesById[$tableId]) ? $tablesById[$tableId] : array();
        }
        $cancelRows = $db->select(array(" * "), "INV_VOUCHER_ITEM_ORDER")
                ->filter("MODULE_TYPE = ? AND IS_ACTIVE = ? AND CANCEL_REASON <> ? AND CANCELLED_ON >= ?", array("KOT", 0, "", time() - (12 * 60 * 60)))
                ->order("CANCELLED_ON", "DESC")
                ->fetchAll();
        $cancelRows = is_array($cancelRows) ? $cancelRows : array();
        $this->enrich_kitchen_station_items($cancelRows);
        $cancelMasterIds = array();
        $cancelTableIds = array();
        foreach ($cancelRows as $cancelRow) {
            $cancelMasterId = intval(isset($cancelRow["MASTER_ID"]) ? $cancelRow["MASTER_ID"] : 0);
            if ($cancelMasterId > 0) {
                $cancelMasterIds[$cancelMasterId] = $cancelMasterId;
            }
        }
        $cancelMastersById = array();
        if (count($cancelMasterIds) > 0) {
            $cancelMasterValues = array_values($cancelMasterIds);
            $cancelMasterPlaceholders = implode(",", array_fill(0, count($cancelMasterValues), "?"));
            $cancelMasters = $db->select(array("ID", "UUID", "VCH_NO", "TABLE_ID", "DELIVERY_MODE", "ORDER_SOURCE", "ORDER_REFF", "BUYER_NAME", "BUYER_PHONE_NO"), "INV_VOUCHER_MASTER_ORDER")
                    ->filter("ID IN (" . $cancelMasterPlaceholders . ")", $cancelMasterValues)
                    ->fetchAll();
            foreach (is_array($cancelMasters) ? $cancelMasters : array() as $cancelMaster) {
                $cancelMastersById[intval($cancelMaster["ID"])] = $cancelMaster;
                $cancelTableId = intval(isset($cancelMaster["TABLE_ID"]) ? $cancelMaster["TABLE_ID"] : 0);
                if ($cancelTableId > 0) {
                    $cancelTableIds[$cancelTableId] = $cancelTableId;
                }
            }
        }
        foreach ($cancelRows as $cancelRow) {
            $cancelTableId = intval(isset($cancelRow["TABLE_ID"]) ? $cancelRow["TABLE_ID"] : 0);
            $cancelMasterId = intval(isset($cancelRow["MASTER_ID"]) ? $cancelRow["MASTER_ID"] : 0);
            if (isset($cancelMastersById[$cancelMasterId])) {
                $cancelTableId = intval(isset($cancelMastersById[$cancelMasterId]["TABLE_ID"]) ? $cancelMastersById[$cancelMasterId]["TABLE_ID"] : $cancelTableId);
            }
            if ($cancelTableId > 0) {
                $cancelTableIds[$cancelTableId] = $cancelTableId;
            }
        }
        $cancelTablesById = array();
        if (count($cancelTableIds) > 0) {
            $cancelTableValues = array_values($cancelTableIds);
            $cancelTablePlaceholders = implode(",", array_fill(0, count($cancelTableValues), "?"));
            $cancelTables = $db->select(array("ID", "TABLE_NAME", "TABLE_NUMBER", "SECTION"), "TABLES")
                    ->filter("ID IN (" . $cancelTablePlaceholders . ")", $cancelTableValues)
                    ->fetchAll();
            foreach (is_array($cancelTables) ? $cancelTables : array() as $cancelTable) {
                $cancelTablesById[intval($cancelTable["ID"])] = $cancelTable;
            }
        }
        for ($cancelIndex = 0; $cancelIndex < count($cancelRows); $cancelIndex++) {
            $master = isset($cancelMastersById[intval($cancelRows[$cancelIndex]["MASTER_ID"])]) ? $cancelMastersById[intval($cancelRows[$cancelIndex]["MASTER_ID"])] : array();
            $cancelRows[$cancelIndex]["MASTER"] = $master ? $master : array();
            $tableId = $master && intval($master["TABLE_ID"]) > 0 ? intval($master["TABLE_ID"]) : intval(isset($cancelRows[$cancelIndex]["TABLE_ID"]) ? $cancelRows[$cancelIndex]["TABLE_ID"] : 0);
            $cancelRows[$cancelIndex]["TABLE"] = isset($cancelTablesById[$tableId]) ? $cancelTablesById[$tableId] : array();
        }

        if (count($rows) > 0 || count($cancelRows) > 0) {
            $response["SUCCESS"] = count($rows);
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
            $response["CANCELLATIONS"] = $cancelRows;
        }
        $this->send_response($response);
    }

    public function online_orders() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();
        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(array(" * "), tableName::INV_VOUCHER_MASTER_ORDER)
                ->filter("VCH_TYPE = ? AND IS_ACTIVE = ? AND LONGDATE BETWEEN ? AND ? AND (DELIVERY_MODE = ? OR DELIVERY_MODE = ?)", array("KOT", 1, $from, $to, "TAKEAWAY", "DELIVERY"))
                ->order("LONGDATE", "ASC")
                ->fetchAll();
        $rows = is_array($rows) ? $rows : array();

        $summary = array("TOTAL" => count($rows));
        foreach ($this->fulfillment_statuses() as $status) {
            $summary[$status] = 0;
        }

        $masterIds = array();
        $tableIds = array();
        foreach ($rows as $row) {
            $masterId = intval(isset($row["ID"]) ? $row["ID"] : 0);
            $tableId = intval(isset($row["TABLE_ID"]) ? $row["TABLE_ID"] : 0);
            if ($masterId > 0) {
                $masterIds[$masterId] = $masterId;
            }
            if ($tableId > 0) {
                $tableIds[$tableId] = $tableId;
            }
        }
        $itemsByMaster = array();
        if (count($masterIds) > 0) {
            $masterIdValues = array_values($masterIds);
            $masterPlaceholders = implode(",", array_fill(0, count($masterIdValues), "?"));
            $items = $db->select(array(" * "), tableName::INV_VOUCHER_ITEM_ORDER)
                    ->filter("MASTER_ID IN (" . $masterPlaceholders . ") AND IS_ACTIVE = ?", array_merge($masterIdValues, array(1)))
                    ->fetchAll();
            foreach (is_array($items) ? $items : array() as $item) {
                $itemsByMaster[intval($item["MASTER_ID"])][] = $item;
            }
        }
        $tablesById = array();
        if (count($tableIds) > 0) {
            $tableIdValues = array_values($tableIds);
            $tablePlaceholders = implode(",", array_fill(0, count($tableIdValues), "?"));
            $tables = $db->select(array("ID", "TABLE_NAME", "TABLE_NUMBER", "SECTION"), tableName::TABLES)
                    ->filter("ID IN (" . $tablePlaceholders . ")", $tableIdValues)
                    ->fetchAll();
            foreach (is_array($tables) ? $tables : array() as $table) {
                $tablesById[intval($table["ID"])] = $table;
            }
        }

        for ($index = 0; $index < count($rows); $index++) {
            if (!isset($rows[$index]["FULFILLMENT_STATUS"]) || trim($rows[$index]["FULFILLMENT_STATUS"]) === "") {
                $rows[$index]["FULFILLMENT_STATUS"] = "ACCEPTED";
            }
            $status = $this->normalize_fulfillment_status($rows[$index]["FULFILLMENT_STATUS"]);
            if ($status === "") {
                $status = "ACCEPTED";
                $rows[$index]["FULFILLMENT_STATUS"] = $status;
            }
            $rows[$index]["TOKEN_NO"] = $this->order_queue_token($rows[$index]);
            $summary[$status] ++;
            $rows[$index]["ITEMS"] = isset($itemsByMaster[intval($rows[$index]["ID"])]) ? $itemsByMaster[intval($rows[$index]["ID"])] : array();
            $tableId = intval(isset($rows[$index]["TABLE_ID"]) ? $rows[$index]["TABLE_ID"] : 0);
            $rows[$index]["TABLE"] = isset($tablesById[$tableId]) ? $tablesById[$tableId] : array();
        }

        $response["SUCCESS"] = count($rows) > 0 ? count($rows) : 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $rows;
        $response["SUMMARY"] = $summary;
        $response["DATE_FROM"] = $from;
        $response["DATE_TO"] = $to;
        $this->send_response($response);
    }

    private function order_queue_token($order) {
        $ref = isset($order["ORDER_REFF"]) ? strtoupper(trim($order["ORDER_REFF"])) : "";
        if ($ref !== "") {
            $ref = preg_replace('/[^A-Z0-9\-]/', '', $ref);
            return $ref !== "" ? substr($ref, -8) : "";
        }
        $vchNo = isset($order["VCH_NO"]) ? strtoupper(trim($order["VCH_NO"])) : "";
        $digits = preg_replace('/\D+/', '', $vchNo);
        if ($digits !== "") {
            return substr($digits, -4);
        }
        return str_pad(strval(intval(isset($order["ID"]) ? $order["ID"] : 0)), 4, "0", STR_PAD_LEFT);
    }

    private function public_otp_required($settings) {
        return intval(isset($settings["QR_WHATSAPP_OTP_REQUIRED"]) ? $settings["QR_WHATSAPP_OTP_REQUIRED"] : 1) > 0;
    }

    private function public_otp_auth_key($companyUuid, $tableUuid, $sessionValidation) {
        $sessionId = is_array($sessionValidation) && isset($sessionValidation["SESSION_ID"])
                ? trim(strval($sessionValidation["SESSION_ID"])) : "";
        if ($sessionId === "") {
            return "";
        }
        return hash("sha256", trim(strval($companyUuid)) . "|" . trim(strval($tableUuid)) . "|" . $sessionId);
    }

    private function public_otp_entry($companyUuid, $tableUuid, $sessionValidation) {
        $authKey = $this->public_otp_auth_key($companyUuid, $tableUuid, $sessionValidation);
        if ($authKey === "") {
            return false;
        }
        Session::init();
        $entries = Session::getArr("RMS_PUBLIC_OTP_AUTH");
        if (!is_array($entries) || !isset($entries[$authKey]) || !is_array($entries[$authKey])) {
            return false;
        }
        return $entries[$authKey];
    }

    private function public_otp_verified_entry($companyUuid, $tableUuid, $sessionValidation) {
        $entry = $this->public_otp_entry($companyUuid, $tableUuid, $sessionValidation);
        if (!is_array($entry) || intval(isset($entry["AUTHENTICATED"]) ? $entry["AUTHENTICATED"] : 0) <= 0) {
            return false;
        }
        if (intval(isset($entry["VERIFIED_ON"]) ? $entry["VERIFIED_ON"] : 0) <= 0 || intval($entry["VERIFIED_ON"]) + (12 * 60 * 60) < time()) {
            return false;
        }
        return $entry;
    }

    private function public_otp_mask_phone($phone) {
        $phone = $this->normalize_customer_phone($phone);
        if (strlen($phone) < 4) {
            return $phone;
        }
        return str_repeat("*", max(0, strlen($phone) - 4)) . substr($phone, -4);
    }

    private function public_otp_code() {
        if (function_exists("random_int")) {
            try {
                return strval(random_int(100000, 999999));
            } catch (Throwable $exception) {
            }
        }
        return strval(mt_rand(100000, 999999));
    }

    private function public_otp_invalid_response($response, $code = "PUBLIC_OTP_REQUIRED") {
        $response["MASSAGE"] = $response["MESSAGE"] = $code;
        $response["ERROR_CODE"] = $code;
        return $response;
    }

    private function mark_public_table_bill_presented($tableId) {
        $tableId = intval($tableId);
        if ($tableId <= 0) {
            return false;
        }

        $save = new DbCompanySave($this->database);
        $updated = $save->set_table(tableName::TABLES)->set_columns(array(
            "STATUS" => "BILL_PRESENTED",
            "UPDATE_ON" => time(),
            "UPDATE_BY" => intval($this->userId)
        ))->update(array("ID" => $tableId, "IS_ACTIVE" => 1));
        if (intval($updated) > 0) {
            return true;
        }

        $db = new DbCompanyLoader($this->database);
        $table = $db->select(array("STATUS"), tableName::TABLES)
                ->where(array("ID" => $tableId, "IS_ACTIVE" => 1))
                ->fetchRow();
        return $table && strtoupper(trim(isset($table["STATUS"]) ? $table["STATUS"] : "")) === "BILL_PRESENTED";
    }

    public function public_otp_send($companyUuid = "") {
        Session::apiHeader();
        Session::init();
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $companyUuid = trim($companyUuid !== "" ? $companyUuid : (isset($arr["COMPANY_UUID"]) ? $arr["COMPANY_UUID"] : ""));
        $auth = new OpenAuth();
        $isAuth = $companyUuid !== "" && $auth->cronJob($companyUuid);
        $this->userId = 0;
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $this->send_response($this->public_otp_invalid_response($response, "ORDER_LINK_INVALID"));
            return;
        }

        $this->database = $auth->getDatabase();
        $tableUuid = trim(isset($arr["TABLE_UUID"]) ? $arr["TABLE_UUID"] : "");
        $sessionKey = $this->public_order_clean_session_key(isset($arr["SESSION_KEY"]) ? $arr["SESSION_KEY"] : (isset($arr["SESSION_TOKEN"]) ? $arr["SESSION_TOKEN"] : ""));
        $phone = $this->normalize_customer_phone(isset($arr["PHONE"]) ? $arr["PHONE"] : (isset($arr["MOBILE_NO"]) ? $arr["MOBILE_NO"] : ""));
        if ($tableUuid === "" || $sessionKey === "") {
            $this->send_response($this->public_otp_invalid_response($response, "TABLE_SESSION_REQUIRED"));
            return;
        }
        $sessionValidation = RmsPublicSession::verify($this->database, $companyUuid, $tableUuid, $sessionKey);
        if (!$sessionValidation["OK"]) {
            $this->send_response($this->public_otp_invalid_response($response, $sessionValidation["CODE"]));
            return;
        }
        $this->ensure_public_order_request_table();
        $rateResponse = $this->public_rate_limit_response("PUBLIC_OTP_SEND", $companyUuid . "|" . $phone, $tableUuid, 3, $sessionKey);
        if (is_array($rateResponse)) {
            $this->send_response($rateResponse);
            return;
        }
        if (strlen($phone) !== 10) {
            $this->send_response($this->public_otp_invalid_response($response, "VALID_MOBILE_NUMBER_REQUIRED"));
            return;
        }

        $authKey = $this->public_otp_auth_key($companyUuid, $tableUuid, $sessionValidation);
        $entries = Session::getArr("RMS_PUBLIC_OTP_AUTH");
        $entries = is_array($entries) ? $entries : array();
        $existing = isset($entries[$authKey]) && is_array($entries[$authKey]) ? $entries[$authKey] : array();
        $now = time();
        if (trim(strval(isset($existing["PHONE"]) ? $existing["PHONE"] : "")) === $phone && intval(isset($existing["SENT_ON"]) ? $existing["SENT_ON"] : 0) > ($now - 30)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "OTP_ALREADY_SENT";
            $response["RETRY_AFTER"] = max(1, 30 - ($now - intval($existing["SENT_ON"])));
            $response["RS"] = array("PHONE" => $this->public_otp_mask_phone($phone));
            $this->send_response($response);
            return;
        }

        $otp = $this->public_otp_code();
        $whatsApp = new WhatsAppApi("91", $this->database);
        $delivery = $whatsApp->send_otp($phone, $otp)->execute();
        if (!isset($delivery["statusCode"]) || intval($delivery["statusCode"]) !== 200) {
            $response["MASSAGE"] = $response["MESSAGE"] = "WHATSAPP_OTP_SEND_FAILED";
            $this->send_response($response);
            return;
        }

        $entries[$authKey] = array(
            "PHONE" => $phone,
            "OTP_HASH" => hash("sha256", $otp . "|" . $authKey),
            "SENT_ON" => $now,
            "EXPIRES_ON" => $now + (5 * 60),
            "ATTEMPTS" => 0,
            "AUTHENTICATED" => 0,
            "VERIFIED_ON" => 0
        );
        Session::setSession("RMS_PUBLIC_OTP_AUTH", $entries);
        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "WHATSAPP_OTP_SENT";
        $response["RS"] = array("PHONE" => $this->public_otp_mask_phone($phone), "EXPIRES_IN" => 300);
        $this->send_response($response);
    }

    public function public_otp_verify($companyUuid = "") {
        Session::apiHeader();
        Session::init();
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $companyUuid = trim($companyUuid !== "" ? $companyUuid : (isset($arr["COMPANY_UUID"]) ? $arr["COMPANY_UUID"] : ""));
        $auth = new OpenAuth();
        $isAuth = $companyUuid !== "" && $auth->cronJob($companyUuid);
        $this->userId = 0;
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $this->send_response($this->public_otp_invalid_response($response, "ORDER_LINK_INVALID"));
            return;
        }

        $this->database = $auth->getDatabase();
        $tableUuid = trim(isset($arr["TABLE_UUID"]) ? $arr["TABLE_UUID"] : "");
        $sessionKey = $this->public_order_clean_session_key(isset($arr["SESSION_KEY"]) ? $arr["SESSION_KEY"] : (isset($arr["SESSION_TOKEN"]) ? $arr["SESSION_TOKEN"] : ""));
        $phone = $this->normalize_customer_phone(isset($arr["PHONE"]) ? $arr["PHONE"] : (isset($arr["MOBILE_NO"]) ? $arr["MOBILE_NO"] : ""));
        $otp = preg_replace('/\D+/', '', trim(strval(isset($arr["OTP"]) ? $arr["OTP"] : "")));
        $sessionValidation = RmsPublicSession::verify($this->database, $companyUuid, $tableUuid, $sessionKey);
        if ($tableUuid === "" || $sessionKey === "" || !$sessionValidation["OK"]) {
            $code = $sessionValidation["OK"] ? "TABLE_SESSION_REQUIRED" : $sessionValidation["CODE"];
            $this->send_response($this->public_otp_invalid_response($response, $code));
            return;
        }
        $this->ensure_public_order_request_table();
        $rateResponse = $this->public_rate_limit_response("PUBLIC_OTP_VERIFY", $companyUuid . "|" . $phone, $tableUuid, 10, $sessionKey);
        if (is_array($rateResponse)) {
            $this->send_response($rateResponse);
            return;
        }
        $authKey = $this->public_otp_auth_key($companyUuid, $tableUuid, $sessionValidation);
        $entries = Session::getArr("RMS_PUBLIC_OTP_AUTH");
        $entries = is_array($entries) ? $entries : array();
        $entry = isset($entries[$authKey]) && is_array($entries[$authKey]) ? $entries[$authKey] : array();
        if (count($entry) === 0 || trim(strval(isset($entry["PHONE"]) ? $entry["PHONE"] : "")) !== $phone) {
            $this->send_response($this->public_otp_invalid_response($response, "OTP_NOT_REQUESTED"));
            return;
        }
        if (intval(isset($entry["EXPIRES_ON"]) ? $entry["EXPIRES_ON"] : 0) < time()) {
            unset($entries[$authKey]);
            Session::setSession("RMS_PUBLIC_OTP_AUTH", $entries);
            $this->send_response($this->public_otp_invalid_response($response, "OTP_EXPIRED"));
            return;
        }
        if (intval(isset($entry["ATTEMPTS"]) ? $entry["ATTEMPTS"] : 0) >= 5) {
            $this->send_response($this->public_otp_invalid_response($response, "OTP_ATTEMPTS_EXCEEDED"));
            return;
        }
        $expectedHash = hash("sha256", $otp . "|" . $authKey);
        $storedHash = trim(strval(isset($entry["OTP_HASH"]) ? $entry["OTP_HASH"] : ""));
        $valid = function_exists("hash_equals") ? hash_equals($storedHash, $expectedHash) : ($storedHash === $expectedHash);
        if (strlen($otp) !== 6 || !$valid) {
            $entry["ATTEMPTS"] = intval(isset($entry["ATTEMPTS"]) ? $entry["ATTEMPTS"] : 0) + 1;
            $entries[$authKey] = $entry;
            Session::setSession("RMS_PUBLIC_OTP_AUTH", $entries);
            $this->send_response($this->public_otp_invalid_response($response, "INVALID_OTP"));
            return;
        }

        $entry["AUTHENTICATED"] = 1;
        $entry["VERIFIED_ON"] = time();
        $entry["OTP_HASH"] = "";
        $entries[$authKey] = $entry;
        Session::setSession("RMS_PUBLIC_OTP_AUTH", $entries);
        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "WHATSAPP_OTP_VERIFIED";
        $response["AUTHENTICATED"] = 1;
        $response["RS"] = array("PHONE" => $this->public_otp_mask_phone($phone));
        $this->send_response($response);
    }

    public function public_otp_status($companyUuid = "") {
        Session::apiHeader();
        Session::init();
        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $companyUuid = trim($companyUuid !== "" ? $companyUuid : (isset($arr["COMPANY_UUID"]) ? $arr["COMPANY_UUID"] : ""));
        $auth = new OpenAuth();
        $isAuth = $companyUuid !== "" && $auth->cronJob($companyUuid);
        $this->userId = 0;
        $response = array("SUCCESS" => 0, "MASSAGE" => "OTP_REQUIRED", "MESSAGE" => "OTP_REQUIRED", "AUTHENTICATED" => 0, "RS" => array());
        if (!$isAuth) {
            $this->send_response($this->public_otp_invalid_response($response, "ORDER_LINK_INVALID"));
            return;
        }
        $this->database = $auth->getDatabase();
        $tableUuid = trim(isset($arr["TABLE_UUID"]) ? $arr["TABLE_UUID"] : "");
        $sessionKey = $this->public_order_clean_session_key(isset($arr["SESSION_KEY"]) ? $arr["SESSION_KEY"] : (isset($arr["SESSION_TOKEN"]) ? $arr["SESSION_TOKEN"] : ""));
        $sessionValidation = RmsPublicSession::verify($this->database, $companyUuid, $tableUuid, $sessionKey);
        if ($tableUuid === "" || $sessionKey === "" || !$sessionValidation["OK"]) {
            $code = $sessionValidation["OK"] ? "TABLE_SESSION_REQUIRED" : $sessionValidation["CODE"];
            $this->send_response($this->public_otp_invalid_response($response, $code));
            return;
        }
        $entry = $this->public_otp_verified_entry($companyUuid, $tableUuid, $sessionValidation);
        if (is_array($entry)) {
            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = $response["MESSAGE"] = "WHATSAPP_OTP_VERIFIED";
            $response["AUTHENTICATED"] = 1;
            $response["RS"] = array(
                "PHONE" => $this->normalize_customer_phone(isset($entry["PHONE"]) ? $entry["PHONE"] : ""),
                "MASKED_PHONE" => $this->public_otp_mask_phone(isset($entry["PHONE"]) ? $entry["PHONE"] : "")
            );
        }
        $this->send_response($response);
    }

    public function public_customer_info($companyUuid = "") {
        Session::apiHeader();
        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $companyUuid = trim($companyUuid !== "" ? $companyUuid : (isset($arr["COMPANY_UUID"]) ? $arr["COMPANY_UUID"] : ""));

        $auth = new OpenAuth();
        $isAuth = $companyUuid !== "" && $auth->cronJob($companyUuid);
        $this->userId = 0;

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_LINK_INVALID";
            $this->send_response($response);
            return;
        }

        $this->database = $auth->getDatabase();
        $tableUuid = trim(isset($arr["TABLE_UUID"]) ? $arr["TABLE_UUID"] : "");
        if ($tableUuid === "") {
            $response["MASSAGE"] = $response["MESSAGE"] = "TABLE_DETAILS_REQUIRED";
            $this->send_response($response);
            return;
        }
        $sessionKey = $this->public_order_clean_session_key(
                isset($arr["SESSION_TOKEN"]) ? $arr["SESSION_TOKEN"] : (isset($arr["SESSION_KEY"]) ? $arr["SESSION_KEY"] : "")
        );
        $this->ensure_public_order_request_table();
        $rateResponse = $this->public_rate_limit_response("PUBLIC_CUSTOMER_INFO", $companyUuid, $tableUuid, 30, $sessionKey);
        if (is_array($rateResponse)) {
            $this->send_response($rateResponse);
            return;
        }
        $rmsSettings = $this->rms_settings();
        $otpRequired = $this->public_otp_required($rmsSettings);
        if (intval(isset($rmsSettings["QR_SIGNED_SESSION_REQUIRED"]) ? $rmsSettings["QR_SIGNED_SESSION_REQUIRED"] : 1) > 0 || $otpRequired) {
            $sessionValidation = RmsPublicSession::verify($this->database, $companyUuid, $tableUuid, $sessionKey);
            if (!$sessionValidation["OK"]) {
                $response["MASSAGE"] = $response["MESSAGE"] = $sessionValidation["CODE"];
                $this->send_response($response);
                return;
            }
        }
        if ($otpRequired && !$this->public_otp_verified_entry($companyUuid, $tableUuid, $sessionValidation)) {
            $this->send_response($this->public_otp_invalid_response($response, "PUBLIC_OTP_REQUIRED"));
            return;
        }
        $db = new DbCompanyLoader($this->database);
        $table = $db->select(array("ID"), tableName::TABLES)
                ->where(array("UUID" => $tableUuid, "IS_ACTIVE" => 1))
                ->fetchRow();
        if (!$table) {
            $response["MASSAGE"] = $response["MESSAGE"] = "TABLE_NOT_FOUND";
            $this->send_response($response);
            return;
        }

        $phone = $this->normalize_customer_phone(isset($arr["phone"]) ? $arr["phone"] : "");
        if (strlen($phone) >= 6) {
            $row = $db->select(array("NAME"), tableName::SV_T_CONTACTS)
                    ->filter("PHONE_NO = ? AND IS_ACTIVE = ?", array($phone, 1))
                    ->fetchRow();
            if ($row) {
                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = $response["MESSAGE"] = "SUCCESS";
                $response["RS"] = $row;
            } else {
                $response["MASSAGE"] = $response["MESSAGE"] = "NOT_FOUND";
            }
        }
        $this->send_response($response);
    }

    public function public_order_submit($companyUuid = "") {
        Session::apiHeader();
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $companyUuid = trim($companyUuid !== "" ? $companyUuid : (isset($arr["COMPANY_UUID"]) ? $arr["COMPANY_UUID"] : ""));

        $auth = new OpenAuth();
        $isAuth = $companyUuid !== "" && $auth->cronJob($companyUuid);
        $this->userId = 0;

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_LINK_INVALID";
            $this->send_response($response);
            return;
        }
        $this->database = $auth->getDatabase();
        $this->fy = $auth->getFy();
        $this->ensure_public_order_request_table();
        $sessionKey = $this->public_order_clean_session_key(
                isset($arr["SESSION_TOKEN"]) ? $arr["SESSION_TOKEN"] : (isset($arr["SESSION_KEY"]) ? $arr["SESSION_KEY"] : "")
        );
        $rateResponse = $this->public_rate_limit_response(
                "PUBLIC_ORDER_SUBMIT",
                $companyUuid,
                isset($arr["TABLE_UUID"]) ? $arr["TABLE_UUID"] : "",
                30,
                $sessionKey
        );
        if (is_array($rateResponse)) {
            $this->send_response($rateResponse);
            return;
        }
        $requestUuid = trim(isset($arr["REQUEST_UUID"]) ? $arr["REQUEST_UUID"] : "");
        if ($requestUuid !== "" && !isset($arr["OPERATION_UUID"])) {
            $arr["OPERATION_UUID"] = $requestUuid;
        }
        $operationResponse = $this->begin_operation("public_order_submit", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $rmsSettings = $this->rms_settings();
        $otpRequired = $this->public_otp_required($rmsSettings);
        if (intval($rmsSettings["ENABLE_QR_ORDERING"]) <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "QR_ORDERING_DISABLED";
            $this->send_response($response);
            return;
        }

        $tableUuid = trim(isset($arr["TABLE_UUID"]) ? $arr["TABLE_UUID"] : "");
        $requestType = strtoupper(trim(isset($arr["REQUEST_TYPE"]) ? $arr["REQUEST_TYPE"] : "ORDER"));
        $allowedRequestTypes = array("ORDER", "CALL_WAITER", "BILL_REQUEST", "FEEDBACK");
        $requestType = in_array($requestType, $allowedRequestTypes, true) ? $requestType : "ORDER";
        $isOrderRequest = $requestType === "ORDER";
        $items = isset($arr["items"]) && is_array($arr["items"]) ? $arr["items"] : array();
        $customerName = trim(isset($arr["CUSTOMER_NAME"]) ? $arr["CUSTOMER_NAME"] : "");
        $customerPhone = $this->normalize_customer_phone(isset($arr["CUSTOMER_PHONE"]) ? $arr["CUSTOMER_PHONE"] : "");
        if ($customerName === "" && !$isOrderRequest) {
            $customerName = "Guest";
        }
        $phoneRequired = intval($rmsSettings["QR_CUSTOMER_MOBILE_REQUIRED"]) > 0;
        $publicAlertEvent = "ORDER_RECEIVED";
        if ($tableUuid === "" || ($isOrderRequest && ($customerName === "" || ($phoneRequired && !$otpRequired && $customerPhone === "") || count($items) === 0))) {
            $response["MASSAGE"] = $response["MESSAGE"] = "CUSTOMER_ORDER_DETAILS_REQUIRED";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $table = $db->select(array("ID", "UUID", "TABLE_NAME", "TABLE_NUMBER", "SECTION", "STATUS", "CURRENT_SERVICE_START", "UPDATE_ON"), tableName::TABLES)
                ->where(array("UUID" => $tableUuid, "IS_ACTIVE" => 1))
                ->fetchRow();
        if (!$table) {
            $response["MASSAGE"] = $response["MESSAGE"] = "TABLE_NOT_FOUND";
            $this->send_response($response);
            return;
        }
        if (intval(isset($rmsSettings["QR_SIGNED_SESSION_REQUIRED"]) ? $rmsSettings["QR_SIGNED_SESSION_REQUIRED"] : 1) > 0 || $otpRequired) {
            $sessionValidation = RmsPublicSession::verify($this->database, $companyUuid, $tableUuid, $sessionKey);
            if (!$sessionValidation["OK"]) {
                $response["MASSAGE"] = $response["MESSAGE"] = $sessionValidation["CODE"];
                $this->send_response($response);
                return;
            }
        }
        if ($otpRequired) {
            $otpEntry = $this->public_otp_verified_entry($companyUuid, $tableUuid, $sessionValidation);
            if (!is_array($otpEntry)) {
                $this->send_response($this->public_otp_invalid_response($response, "PUBLIC_OTP_REQUIRED"));
                return;
            }
            $verifiedPhone = $this->normalize_customer_phone(isset($otpEntry["PHONE"]) ? $otpEntry["PHONE"] : "");
            if ($customerPhone !== "" && $customerPhone !== $verifiedPhone) {
                $this->send_response($this->public_otp_invalid_response($response, "VERIFIED_MOBILE_REQUIRED"));
                return;
            }
            $customerPhone = $verifiedPhone;
        }
        if ($sessionKey === "") {
            $sessionKey = $this->public_order_session_key($db, $table);
        }

        $cleanItems = array();
        $unavailableItems = array();
        $total = 0;
        if ($isOrderRequest) {
            foreach ($items as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $pricingId = intval(isset($row["PRICING_ID"]) ? $row["PRICING_ID"] : 0);
                $qty = max(0, floatval(isset($row["QNTY"]) ? $row["QNTY"] : (isset($row["QNTY_BILLED"]) ? $row["QNTY_BILLED"] : 0)));
                if ($pricingId <= 0 || $qty <= 0) {
                    continue;
                }
                $product = RmsMenuService::getProduct($this->database, $pricingId);
                if (!$product) {
                    continue;
                }
                if (!$this->is_item_available($pricingId, intval(isset($product["INV_ID"]) ? $product["INV_ID"] : 0))) {
                    $unavailableItems[] = array(
                        "PRICING_ID" => $pricingId,
                        "ITEM_ID" => intval(isset($product["INV_ID"]) ? $product["INV_ID"] : 0),
                        "ITEM_NAME" => isset($product["ITEM_NAME"]) ? $product["ITEM_NAME"] : "",
                        "REASON" => $this->item_unavailable_reason($pricingId)
                    );
                    continue;
                }
                $pricing = $this->order_product_pricing($product, $qty, "DINE_IN", $rmsSettings);
                $price = $pricing["TOTALS"]["PRICE_INCL_TAX"];
                $amount = $pricing["TOTALS"]["TOTAL_AMOUNT_INCL_TAX"];
                $total += $amount;
                $cleanItems[] = array(
                    "PRICING_ID" => $pricingId,
                    "ITEM_ID" => intval(isset($product["INV_ID"]) ? $product["INV_ID"] : 0),
                    "ITEM_NAME" => isset($product["ITEM_NAME"]) ? $product["ITEM_NAME"] : "",
                    "QNTY" => $qty,
                    "DESCRIPTION" => trim(isset($row["DESCRIPTION"]) ? $row["DESCRIPTION"] : ""),
                    "PRICE" => $price,
                    "REGULAR_PRICE" => $pricing["REGULAR_PRICE_INCL_TAX"],
                    "PRICE_RULE_ID" => intval(isset($pricing["RULE"]["ID"]) ? $pricing["RULE"]["ID"] : 0),
                    "PRICE_RULE_NAME" => isset($pricing["RULE"]["RULE_NAME"]) ? $pricing["RULE"]["RULE_NAME"] : "",
                    "TOTAL_AMOUNT" => $amount
                );
            }

            if (count($unavailableItems) > 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ITEM_UNAVAILABLE";
                $response["RS"] = $unavailableItems;
                $this->send_response($response);
                return;
            }
            $recipeStock = $this->validate_recipe_stock_order_items($cleanItems);
            if (!$recipeStock["OK"]) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INGREDIENT_STOCK_SHORT";
                $response["RS"] = $recipeStock["ITEMS"];
                $this->send_response($response);
                return;
            }

            if (count($cleanItems) === 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = "NO_VALID_ITEMS";
                $this->send_response($response);
                return;
            }
            if (floatval($rmsSettings["QR_MIN_ORDER_AMOUNT"]) > 0 && $total < floatval($rmsSettings["QR_MIN_ORDER_AMOUNT"])) {
                $response["MASSAGE"] = $response["MESSAGE"] = "QR_MIN_ORDER_AMOUNT_REQUIRED";
                $response["MIN_ORDER_AMOUNT"] = floatval($rmsSettings["QR_MIN_ORDER_AMOUNT"]);
                $this->send_response($response);
                return;
            }
        }

        $notes = trim(isset($arr["NOTES"]) ? $arr["NOTES"] : "");
        if (!$isOrderRequest && $notes === "") {
            $notes = ucwords(strtolower(str_replace("_", " ", $requestType)));
        }

        $duplicate = $this->public_order_duplicate_request($db, intval($table["ID"]), $requestType, $cleanItems, $notes, $sessionKey);
        if ($duplicate) {
            $response["SUCCESS"] = intval($duplicate["ID"]);
            $response["MASSAGE"] = $response["MESSAGE"] = "DUPLICATE_PUBLIC_REQUEST";
            $response["DUPLICATE"] = 1;
            $response["RS"] = $this->public_order_request_row($duplicate);
            $this->send_response($response);
            return;
        }

        $columns = array(
            "TABLE_ID" => intval($table["ID"]),
            "TABLE_UUID" => $tableUuid,
            "TABLE_NAME" => trim(isset($table["TABLE_NAME"]) ? $table["TABLE_NAME"] : ""),
            "SESSION_KEY" => $sessionKey,
            "REQUEST_TYPE" => $requestType,
            "CUSTOMER_NAME" => $customerName,
            "CUSTOMER_PHONE" => $customerPhone,
            "GUEST_COUNT" => max(1, intval(isset($arr["GUEST_COUNT"]) ? $arr["GUEST_COUNT"] : 1)),
            "ITEMS_JSON" => json_encode($cleanItems),
            "ITEM_COUNT" => count($cleanItems),
            "TOTAL_AMOUNT" => $total,
            "NOTES" => $notes,
            "STATUS" => (!$isOrderRequest && intval($rmsSettings["QR_SERVICE_APPROVAL_REQUIRED"]) <= 0) ? "APPROVED" : "PENDING",
            "APPROVED_BY" => (!$isOrderRequest && intval($rmsSettings["QR_SERVICE_APPROVAL_REQUIRED"]) <= 0) ? 0 : 0,
            "APPROVED_ON" => (!$isOrderRequest && intval($rmsSettings["QR_SERVICE_APPROVAL_REQUIRED"]) <= 0) ? time() : 0,
            "CREATE_ON" => time(),
            "CREATE_BY" => 0,
            "IS_ACTIVE" => 1
        );

        $save = new DbCompanySave($this->database);
        $id = intval($save->set_table(tableName::RMS_PUBLIC_ORDER_REQUESTS)->set_columns($columns)->insert());
        if ($id > 0) {
            $row = $db->select(array(" * "), tableName::RMS_PUBLIC_ORDER_REQUESTS)->where(array("ID" => $id))->fetchRow();
            if ($row && $isOrderRequest && intval($rmsSettings["QR_ORDER_APPROVAL_REQUIRED"]) <= 0) {
                try {
                    $autoApproval = $this->approve_public_order_request_to_kot($row, "Auto approved by QR setting");
                } catch (Throwable $e) {
                    error_log("RMS public order auto approval failed: " . $e->getMessage());
                    $autoApproval = array(
                        "SUCCESS" => 0,
                        "MESSAGE" => in_array($e->getMessage(), array("RMS_STATUS_EVENT_WRITE_FAILED", "RMS_APPROVAL_WRITE_FAILED"), true)
                                ? $e->getMessage() : "AUTO_APPROVAL_FAILED"
                    );
                }
                if (intval($autoApproval["SUCCESS"]) > 0) {
                    $row = isset($autoApproval["RS"]) ? $autoApproval["RS"] : $row;
                    $response["MASTER"] = isset($autoApproval["MASTER"]) ? $autoApproval["MASTER"] : array();
                    $publicAlertEvent = "ACCEPTED";
                } else {
                    $response["AUTO_APPROVAL_ERROR"] = isset($autoApproval["MESSAGE"]) ? $autoApproval["MESSAGE"] : "AUTO_APPROVAL_FAILED";
                }
            }
            if ($row && !$isOrderRequest && $requestType === "BILL_REQUEST" && intval($rmsSettings["QR_SERVICE_APPROVAL_REQUIRED"]) <= 0) {
                if (!$this->mark_public_table_bill_presented(intval($table["ID"]))) {
                    error_log("RMS public bill request table status update failed for table " . intval($table["ID"]));
                }
            }
            $response["SUCCESS"] = $id;
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $row ? $this->public_order_request_row($row) : $columns;
            if ($isOrderRequest) {
                $this->sendRestaurantWhatsAppAlert(array(
                    "ID" => $id,
                    "VCH_NO" => "QR-" . $id,
                    "BUYER_NAME" => $customerName,
                    "BUYER_PHONE_NO" => $customerPhone,
                    "DELIVERY_MODE" => "DINE_IN",
                    "TOTAL_AMOUNT" => $total
                ), $publicAlertEvent);
            }
        }
        $this->send_response($response);
    }

    public function public_order_request_status($companyUuid = "") {
        Session::apiHeader();
        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $companyUuid = trim($companyUuid !== "" ? $companyUuid : (isset($arr["COMPANY_UUID"]) ? $arr["COMPANY_UUID"] : ""));

        $auth = new OpenAuth();
        $isAuth = $companyUuid !== "" && $auth->cronJob($companyUuid);
        $this->userId = 0;

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_LINK_INVALID";
            $this->send_response($response);
            return;
        }
        $this->database = $auth->getDatabase();

        $tableUuid = trim(isset($arr["TABLE_UUID"]) ? $arr["TABLE_UUID"] : "");
        $sessionKey = $this->public_order_clean_session_key(
                isset($arr["SESSION_TOKEN"]) ? $arr["SESSION_TOKEN"] : (isset($arr["SESSION_KEY"]) ? $arr["SESSION_KEY"] : "")
        );
        $this->ensure_public_order_request_table();
        $rateResponse = $this->public_rate_limit_response("PUBLIC_ORDER_STATUS", $companyUuid, $tableUuid, 120, $sessionKey);
        if (is_array($rateResponse)) {
            $this->send_response($rateResponse);
            return;
        }
        $requestIds = array();
        $requestUuids = array();
        $idValues = array();
        if (isset($arr["REQUEST_IDS"])) {
            $idValues = is_array($arr["REQUEST_IDS"]) ? $arr["REQUEST_IDS"] : explode(",", $arr["REQUEST_IDS"]);
        }
        $idValues[] = isset($arr["REQUEST_ID"]) ? $arr["REQUEST_ID"] : (isset($arr["ID"]) ? $arr["ID"] : 0);
        foreach ($idValues as $value) {
            $id = intval($value);
            if ($id > 0 && !in_array($id, $requestIds, true)) {
                $requestIds[] = $id;
            }
        }
        $uuidValues = array();
        if (isset($arr["REQUEST_UUIDS"])) {
            $uuidValues = is_array($arr["REQUEST_UUIDS"]) ? $arr["REQUEST_UUIDS"] : explode(",", $arr["REQUEST_UUIDS"]);
        }
        $uuidValues[] = isset($arr["REQUEST_UUID"]) ? $arr["REQUEST_UUID"] : (isset($arr["UUID"]) ? $arr["UUID"] : "");
        foreach ($uuidValues as $value) {
            $uuid = trim($value);
            if ($uuid !== "" && !in_array($uuid, $requestUuids, true)) {
                $requestUuids[] = $uuid;
            }
        }
        $requestIds = array_slice($requestIds, 0, 10);
        $requestUuids = array_slice($requestUuids, 0, 10);
        if ($tableUuid === "" || (count($requestIds) === 0 && count($requestUuids) === 0)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REQUEST_STATUS_DETAILS_REQUIRED";
            $this->send_response($response);
            return;
        }
        $rmsSettings = $this->rms_settings();
        $otpRequired = $this->public_otp_required($rmsSettings);
        if (intval(isset($rmsSettings["QR_SIGNED_SESSION_REQUIRED"]) ? $rmsSettings["QR_SIGNED_SESSION_REQUIRED"] : 1) > 0 || $otpRequired) {
            $sessionValidation = RmsPublicSession::verify($this->database, $companyUuid, $tableUuid, $sessionKey);
            if (!$sessionValidation["OK"]) {
                $response["MASSAGE"] = $response["MESSAGE"] = $sessionValidation["CODE"];
                $this->send_response($response);
                return;
            }
        }
        if ($otpRequired && !$this->public_otp_verified_entry($companyUuid, $tableUuid, $sessionValidation)) {
            $this->send_response($this->public_otp_invalid_response($response, "PUBLIC_OTP_REQUIRED"));
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $where = array();
        $params = array(1, $tableUuid);
        if (count($requestIds) > 0) {
            $where[] = "ID IN (" . implode(",", array_fill(0, count($requestIds), "?")) . ")";
            $params = array_merge($params, $requestIds);
        }
        if (count($requestUuids) > 0) {
            $where[] = "UUID IN (" . implode(",", array_fill(0, count($requestUuids), "?")) . ")";
            $params = array_merge($params, $requestUuids);
        }
        $rows = $db->select(array(" * "), tableName::RMS_PUBLIC_ORDER_REQUESTS)
                ->filter("IS_ACTIVE = ? AND TABLE_UUID = ? AND (" . implode(" OR ", $where) . ")", $params)
                ->order("ID", "DESC")
                ->fetchAll();
        $rows = is_array($rows) ? $rows : array();
        if (count($rows) === 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PUBLIC_ORDER_NOT_FOUND";
            $this->send_response($response);
            return;
        }
        for ($index = 0; $index < count($rows); $index++) {
            $rows[$index] = $this->public_order_request_row($rows[$index]);
        }

        $isMulti = isset($arr["REQUEST_IDS"]) || isset($arr["REQUEST_UUIDS"]) || count($requestIds) + count($requestUuids) > 1;
        $response["SUCCESS"] = $isMulti ? count($rows) : intval($rows[0]["ID"]);
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $isMulti ? $rows : $rows[0];
        $this->send_response($response);
    }

    public function public_table_bill($companyUuid = "") {
        Session::apiHeader();
        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $companyUuid = trim($companyUuid !== "" ? $companyUuid : (isset($arr["COMPANY_UUID"]) ? $arr["COMPANY_UUID"] : ""));

        $auth = new OpenAuth();
        $isAuth = $companyUuid !== "" && $auth->cronJob($companyUuid);
        $this->userId = 0;

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());
        if (!$isAuth) {
            $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_LINK_INVALID";
            $this->send_response($response);
            return;
        }
        $this->database = $auth->getDatabase();

        $tableUuid = trim(isset($arr["TABLE_UUID"]) ? $arr["TABLE_UUID"] : "");
        if ($tableUuid === "") {
            $response["MASSAGE"] = $response["MESSAGE"] = "TABLE_DETAILS_REQUIRED";
            $this->send_response($response);
            return;
        }
        $sessionKey = $this->public_order_clean_session_key(
                isset($arr["SESSION_TOKEN"]) ? $arr["SESSION_TOKEN"] : (isset($arr["SESSION_KEY"]) ? $arr["SESSION_KEY"] : "")
        );
        $this->ensure_public_order_request_table();
        $rateResponse = $this->public_rate_limit_response("PUBLIC_TABLE_BILL", $companyUuid, $tableUuid, 120, $sessionKey);
        if (is_array($rateResponse)) {
            $this->send_response($rateResponse);
            return;
        }

        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();
        $db = new DbCompanyLoader($this->database);
        $table = $db->select(array("ID", "UUID", "TABLE_NAME", "TABLE_NUMBER", "SECTION", "STATUS", "CURRENT_SERVICE_START", "UPDATE_ON"), tableName::TABLES)
                ->where(array("UUID" => $tableUuid, "IS_ACTIVE" => 1))
                ->fetchRow();
        if (!$table) {
            $response["MASSAGE"] = $response["MESSAGE"] = "TABLE_NOT_FOUND";
            $this->send_response($response);
            return;
        }

        $tableId = intval($table["ID"]);
        $rmsSettings = $this->rms_settings();
        $otpRequired = $this->public_otp_required($rmsSettings);
        if (intval(isset($rmsSettings["QR_SIGNED_SESSION_REQUIRED"]) ? $rmsSettings["QR_SIGNED_SESSION_REQUIRED"] : 1) > 0 || $otpRequired) {
            $sessionValidation = RmsPublicSession::verify($this->database, $companyUuid, $tableUuid, $sessionKey);
            if (!$sessionValidation["OK"]) {
                $response["MASSAGE"] = $response["MESSAGE"] = $sessionValidation["CODE"];
                $this->send_response($response);
                return;
            }
        }
        if ($otpRequired && !$this->public_otp_verified_entry($companyUuid, $tableUuid, $sessionValidation)) {
            $this->send_response($this->public_otp_invalid_response($response, "PUBLIC_OTP_REQUIRED"));
            return;
        }
        if ($sessionKey === "") {
            $sessionKey = $this->public_order_session_key($db, $table);
        }

        $kots = $db->select(array("ID", "UUID", "VCH_NO", "LONGDATE", "CREATE_ON", "WAITER_ID", "VCH_STATUS", "GRAND_TOTAL", "ITEM_COUNT", "GUEST_COUNT"), tableName::INV_VOUCHER_MASTER_ORDER)
                ->filter("(VCH_TYPE = ? OR VCH_TYPE = ?) AND TABLE_ID = ? AND VCH_STATUS = ? AND IS_ACTIVE = ? AND ITEM_COUNT > ?", array("KOT", "SALE", $tableId, "UNBILLED", 1, 0))
                ->order("ID", "ASC")
                ->fetchAll();
        $kots = is_array($kots) ? $kots : array();

        $items = array();
        $acceptedTotal = 0;
        $acceptedQty = 0;
        foreach ($kots as $index => $kot) {
            $kotItems = $db->select(array("ID", "MASTER_ID", "VCH_NO", "ITEM_NAME", "QNTY_BILLED", "UNIT", "DESCRIPTION", "TOTAL_AMOUNT", "KITCHEN_STATUS", "CREATE_ON", "UPDATE_ON"), tableName::INV_VOUCHER_ITEM_ORDER)
                    ->where(array("MASTER_ID" => intval($kot["ID"]), "MODULE_TYPE" => "KOT", "IS_ACTIVE" => 1))
                    ->order("ID", "ASC")
                    ->fetchAll();
            $kotItems = is_array($kotItems) ? $kotItems : array();
            $kots[$index]["ITEMS"] = array();
            foreach ($kotItems as $item) {
                $qty = floatval(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : 0);
                $amount = floatval(isset($item["TOTAL_AMOUNT"]) ? $item["TOTAL_AMOUNT"] : 0);
                $row = array(
                    "ID" => intval($item["ID"]),
                    "MASTER_ID" => intval($item["MASTER_ID"]),
                    "KOT_NO" => isset($kot["VCH_NO"]) ? $kot["VCH_NO"] : "",
                    "ITEM_NAME" => isset($item["ITEM_NAME"]) ? $item["ITEM_NAME"] : "",
                    "QNTY" => $qty,
                    "UNIT" => isset($item["UNIT"]) ? $item["UNIT"] : "",
                    "DESCRIPTION" => isset($item["DESCRIPTION"]) ? $item["DESCRIPTION"] : "",
                    "TOTAL_AMOUNT" => round($amount, 2),
                    "KITCHEN_STATUS" => isset($item["KITCHEN_STATUS"]) ? $item["KITCHEN_STATUS"] : "",
                    "CREATE_ON" => isset($item["CREATE_ON"]) ? intval($item["CREATE_ON"]) : 0,
                    "UPDATE_ON" => isset($item["UPDATE_ON"]) ? intval($item["UPDATE_ON"]) : 0
                );
                $kots[$index]["ITEMS"][] = $row;
                $items[] = $row;
                $acceptedTotal += $amount;
                $acceptedQty += $qty;
            }
        }

        $requestFilter = "IS_ACTIVE = ? AND TABLE_ID = ? AND STATUS = ?";
        $requestParams = array(1, $tableId, "PENDING");
        if ($sessionKey !== "") {
            $requestFilter .= " AND SESSION_KEY = ?";
            $requestParams[] = $sessionKey;
        }
        $pendingRequests = $db->select(array(" * "), tableName::RMS_PUBLIC_ORDER_REQUESTS)
                ->filter($requestFilter, $requestParams)
                ->order("ID", "DESC")
                ->fetchAll();
        $pendingRequests = is_array($pendingRequests) ? $pendingRequests : array();
        $pendingRequests = array_slice($pendingRequests, 0, 20);
        for ($index = 0; $index < count($pendingRequests); $index++) {
            $pendingRequests[$index] = $this->public_order_request_row($pendingRequests[$index]);
        }

        $summary = array(
            "KOT_COUNT" => count($kots),
            "ACCEPTED_ITEM_COUNT" => count($items),
            "ACCEPTED_QTY" => round($acceptedQty, 3),
            "ACCEPTED_TOTAL" => round($acceptedTotal, 2),
            "PENDING_REQUEST_COUNT" => count($pendingRequests),
            "SESSION_KEY" => $sessionKey
        );

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["SUMMARY"] = $summary;
        $response["RS"] = array(
            "TABLE" => $table,
            "KOTS" => $kots,
            "ITEMS" => $items,
            "PENDING_REQUESTS" => $pendingRequests,
            "SUMMARY" => $summary
        );
        $this->send_response($response);
    }

    public function public_order_requests() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_public_order_request_table();
        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }
        $page = max(1, intval(isset($arr["PAGE"]) ? $arr["PAGE"] : 1));
        $pageSize = max(1, min(500, intval(isset($arr["PAGE_SIZE"]) ? $arr["PAGE_SIZE"] : 100)));
        $offset = ($page - 1) * $pageSize;
        $status = strtoupper(trim(isset($arr["STATUS"]) ? $arr["STATUS"] : (isset($arr["status"]) ? $arr["status"] : "")));
        $statusValues = array("PENDING", "APPROVED", "REJECTED", "CANCELLED", "EXPIRED");
        $where = "IS_ACTIVE = ? AND CREATE_ON BETWEEN ? AND ?";
        $params = array(1, $from, $to);
        if (in_array($status, $statusValues, true)) {
            $where .= " AND STATUS = ?";
            $params[] = $status;
        }

        $db = new DbCompanyLoader($this->database);
        $totalRow = $db->select(array("COUNT(ID) AS TOTAL"), tableName::RMS_PUBLIC_ORDER_REQUESTS)
                ->filter($where, $params)
                ->fetchRow();
        $rows = $db->select(array(" * "), tableName::RMS_PUBLIC_ORDER_REQUESTS)
                ->filter($where, $params)
                ->order("ID", "DESC")
                ->limit($pageSize)
                ->offset($offset)
                ->fetchAll();
        $rows = is_array($rows) ? $rows : array();
        for ($index = 0; $index < count($rows); $index++) {
            $rows[$index] = $this->public_order_request_row($rows[$index]);
        }

        $response["SUCCESS"] = count($rows) > 0 ? count($rows) : 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $rows;
        $response["PAGE"] = $page;
        $response["PAGE_SIZE"] = $pageSize;
        $response["TOTAL"] = intval($totalRow && isset($totalRow["TOTAL"]) ? $totalRow["TOTAL"] : 0);
        $this->send_response($response);
    }

    public function public_order_request_action() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $this->fy = $auth->getFy();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }
        if (!RmsAuthorization::canManage()) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PERMISSION_DENIED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $operationResponse = $this->begin_operation("public_order_request_action", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $id = intval(isset($arr["ID"]) ? $arr["ID"] : 0);
        $action = strtoupper(trim(isset($arr["ACTION"]) ? $arr["ACTION"] : ""));
        $actionNote = trim(isset($arr["ACTION_NOTE"]) ? $arr["ACTION_NOTE"] : "");
        if ($id <= 0 || !in_array($action, array("APPROVE", "REJECT"), true)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_PUBLIC_ORDER_ACTION";
            $this->send_response($response);
            return;
        }

        $this->ensure_public_order_request_table();
        $db = new DbCompanyLoader($this->database);
        $request = $db->select(array(" * "), tableName::RMS_PUBLIC_ORDER_REQUESTS)->where(array("ID" => $id, "IS_ACTIVE" => 1))->fetchRow();
        if (!$request) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PUBLIC_ORDER_NOT_FOUND";
            $this->send_response($response);
            return;
        }
        if (strtoupper($request["STATUS"]) !== "PENDING") {
            $response["MASSAGE"] = $response["MESSAGE"] = "PUBLIC_ORDER_ALREADY_PROCESSED";
            $response["RS"] = $this->public_order_request_row($request);
            $this->send_response($response);
            return;
        }

        if ($action === "REJECT") {
            try {
                $result = $this->update_public_order_request_transaction(
                        $id,
                        "REJECT",
                        $actionNote,
                        trim(isset($arr["REJECT_REASON"]) ? $arr["REJECT_REASON"] : "")
                );
            } catch (Throwable $e) {
                error_log("RMS public order rejection transaction failed: " . $e->getMessage());
                $actionError = in_array($e->getMessage(), array("PUBLIC_ORDER_ACTION_FAILED", "RMS_STATUS_EVENT_WRITE_FAILED", "RMS_APPROVAL_WRITE_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true)
                        ? $e->getMessage() : "PUBLIC_ORDER_ACTION_FAILED";
                $response["MASSAGE"] = $response["MESSAGE"] = $actionError;
                $this->send_response($response);
                return;
            }
            if (isset($result["OPERATION_RESPONSE"]) && is_array($result["OPERATION_RESPONSE"])) {
                $this->send_response($result["OPERATION_RESPONSE"]);
                return;
            }
            $response["SUCCESS"] = isset($result["SUCCESS"]) ? $result["SUCCESS"] : 0;
            $response["MASSAGE"] = $response["MESSAGE"] = isset($result["MESSAGE"]) ? $result["MESSAGE"] : "PUBLIC_ORDER_ACTION_FAILED";
            $response["RS"] = isset($result["RS"]) ? $this->public_order_request_row($result["RS"]) : array();
            if (isset($result["APPROVAL_ID"])) {
                $response["APPROVAL_ID"] = $result["APPROVAL_ID"];
            }
            $this->send_response($response);
            return;
        }

        $requestType = strtoupper(trim(isset($request["REQUEST_TYPE"]) ? $request["REQUEST_TYPE"] : "ORDER"));
        if (!in_array($requestType, array("ORDER", "CALL_WAITER", "BILL_REQUEST", "FEEDBACK"), true)) {
            $requestType = "ORDER";
        }
        if ($requestType !== "ORDER") {
            try {
                $result = $this->update_public_order_request_transaction($id, "APPROVE", $actionNote, "");
            } catch (Throwable $e) {
                error_log("RMS public order service approval transaction failed: " . $e->getMessage());
                $actionError = in_array($e->getMessage(), array("PUBLIC_ORDER_ACTION_FAILED", "RMS_STATUS_EVENT_WRITE_FAILED", "RMS_APPROVAL_WRITE_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true)
                        ? $e->getMessage() : "PUBLIC_ORDER_ACTION_FAILED";
                $response["MASSAGE"] = $response["MESSAGE"] = $actionError;
                $this->send_response($response);
                return;
            }
            if (isset($result["OPERATION_RESPONSE"]) && is_array($result["OPERATION_RESPONSE"])) {
                $this->send_response($result["OPERATION_RESPONSE"]);
                return;
            }
            $response["SUCCESS"] = isset($result["SUCCESS"]) ? $result["SUCCESS"] : 0;
            $response["MASSAGE"] = $response["MESSAGE"] = isset($result["MESSAGE"]) ? $result["MESSAGE"] : "PUBLIC_ORDER_ACTION_FAILED";
            $response["RS"] = isset($result["RS"]) ? $this->public_order_request_row($result["RS"]) : array();
            if (isset($result["APPROVAL_ID"])) {
                $response["APPROVAL_ID"] = $result["APPROVAL_ID"];
            }
            $this->send_response($response);
            return;
        }

        $items = json_decode(isset($request["ITEMS_JSON"]) ? $request["ITEMS_JSON"] : "[]", true);
        $items = is_array($items) ? $items : array();
        $kotItems = array();
        $unavailableItems = array();
        $waiterId = intval(isset($arr["WAITER_ID"]) ? $arr["WAITER_ID"] : $this->userId);
        $waiterId = $waiterId > 0 ? $waiterId : $this->userId;
        foreach ($items as $row) {
            if (!is_array($row)) {
                continue;
            }
            $product = $db->select(array(" * "), tableName::V_INVENTORY_MASTER)
                    ->where(array("ID" => intval(isset($row["PRICING_ID"]) ? $row["PRICING_ID"] : 0), "IS_ACTIVE" => 1))
                    ->fetchRow();
            if (!$product) {
                continue;
            }
            $pricingId = intval(isset($product["ID"]) ? $product["ID"] : 0);
            $itemId = intval(isset($product["INV_ID"]) ? $product["INV_ID"] : 0);
            if (!$this->is_item_available($pricingId, $itemId)) {
                $unavailableItems[] = array(
                    "PRICING_ID" => $pricingId,
                    "ITEM_ID" => $itemId,
                    "ITEM_NAME" => isset($product["ITEM_NAME"]) ? $product["ITEM_NAME"] : "",
                    "REASON" => $this->item_unavailable_reason($pricingId)
                );
                continue;
            }
            $kotItems[] = $this->public_order_item_from_product($product, intval($request["TABLE_ID"]), $waiterId, floatval($row["QNTY"]), isset($row["DESCRIPTION"]) ? $row["DESCRIPTION"] : "");
        }

        if (count($unavailableItems) > 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "ITEM_UNAVAILABLE";
            $response["RS"] = $unavailableItems;
            $this->send_response($response);
            return;
        }
        $recipeStock = $this->validate_recipe_stock_order_items($kotItems);
        if (!$recipeStock["OK"]) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INGREDIENT_STOCK_SHORT";
            $response["RS"] = $recipeStock["ITEMS"];
            $this->send_response($response);
            return;
        }

        if (count($kotItems) === 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "NO_VALID_ITEMS";
            $this->send_response($response);
            return;
        }

        $context = array(
            "DELIVERY_MODE" => "DINE_IN",
            "BUYER_NAME" => $request["CUSTOMER_NAME"],
            "BUYER_PHONE_NO" => $request["CUSTOMER_PHONE"],
            "GUEST_COUNT" => intval($request["GUEST_COUNT"]),
            "NOTES" => trim("QR order request #" . $request["ID"] . " " . $request["NOTES"])
        );
        try {
            $mutation = $this->submit_order_items_atomic(array(), $kotItems, $context, intval($request["TABLE_ID"]), $waiterId, $id, $actionNote);
        } catch (Throwable $e) {
            error_log("RMS public order approval transaction failed: " . $e->getMessage());
            $approvalError = in_array($e->getMessage(), array("PUBLIC_ORDER_RELOAD_FAILED", "RMS_STATUS_EVENT_WRITE_FAILED", "RMS_APPROVAL_WRITE_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true)
                    ? $e->getMessage() : "PUBLIC_ORDER_APPROVAL_FAILED";
            $response["MASSAGE"] = $response["MESSAGE"] = $approvalError;
            $this->send_response($response);
            return;
        }
        if (!$mutation["SUCCESS"]) {
            $response["MASSAGE"] = $response["MESSAGE"] = $mutation["MESSAGE"];
            $response["RS"] = isset($mutation["RS"]) ? $mutation["RS"] : array();
            $this->send_response($response);
            return;
        }
        if (isset($mutation["OPERATION_RESPONSE"]) && is_array($mutation["OPERATION_RESPONSE"])) {
            $this->send_response($mutation["OPERATION_RESPONSE"]);
            return;
        }
        $master = $mutation["RS"];

        if (trim($actionNote) !== "Auto approved by QR setting") {
            $this->sendRestaurantWhatsAppAlert($master, "ACCEPTED");
        }

        $request = $db->select(array(" * "), tableName::RMS_PUBLIC_ORDER_REQUESTS)->where(array("ID" => $id))->fetchRow();

        $response["SUCCESS"] = intval($master["ID"]);
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $this->public_order_request_row($request);
        $response["MASTER"] = $master;
        $this->send_response($response);
    }

    private function update_public_order_request_transaction($requestId, $action, $actionNote, $rejectReason = "") {
        $db = new DbCompanyLoader($this->database);
        $requestId = intval($requestId);
        $action = strtoupper(trim($action));
        $userId = intval($this->userId);
        $now = time();
        list($operationId, $operationStore) = $this->transaction_operation_context("public_order_request_action");
        return RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($requestId, $action, $actionNote, $rejectReason, $userId, $now, $operationId, $operationStore) {
            $lock = $pdo->prepare(
                    "SELECT * FROM " . tableName::RMS_PUBLIC_ORDER_REQUESTS . "
                     WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE"
            );
            $lock->execute(array($requestId));
            $request = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$request) {
                return array("SUCCESS" => 0, "MESSAGE" => "PUBLIC_ORDER_NOT_FOUND", "RS" => array());
            }
            if (strtoupper(trim(isset($request["STATUS"]) ? $request["STATUS"] : "")) !== "PENDING") {
                return array("SUCCESS" => 0, "MESSAGE" => "PUBLIC_ORDER_ALREADY_PROCESSED", "RS" => $request);
            }

            $isReject = $action === "REJECT";
            $status = $isReject ? "REJECTED" : "APPROVED";
            if ($isReject) {
                $update = $pdo->prepare(
                        "UPDATE " . tableName::RMS_PUBLIC_ORDER_REQUESTS . "
                         SET STATUS = ?, REJECT_REASON = ?, ACTION_NOTE = ?, UPDATE_ON = ?, UPDATE_BY = ?
                         WHERE ID = ? AND STATUS = 'PENDING' AND IS_ACTIVE = 1"
                );
                $ok = $update->execute(array(
                    $status,
                    trim($rejectReason),
                    trim($actionNote) !== "" ? trim($actionNote) : trim($rejectReason),
                    $now,
                    $userId,
                    $requestId
                ));
            } else {
                $update = $pdo->prepare(
                        "UPDATE " . tableName::RMS_PUBLIC_ORDER_REQUESTS . "
                         SET STATUS = ?, ACTION_NOTE = ?, APPROVED_BY = ?, APPROVED_ON = ?, UPDATE_ON = ?, UPDATE_BY = ?
                         WHERE ID = ? AND STATUS = 'PENDING' AND IS_ACTIVE = 1"
                );
                $ok = $update->execute(array($status, trim($actionNote), $userId, $now, $now, $userId, $requestId));
            }
            if (!$ok || $update->rowCount() <= 0) {
                throw new RuntimeException("PUBLIC_ORDER_ACTION_FAILED");
            }

            if (!$isReject && strtoupper(trim(isset($request["REQUEST_TYPE"]) ? $request["REQUEST_TYPE"] : "")) === "BILL_REQUEST") {
                $tableId = intval(isset($request["TABLE_ID"]) ? $request["TABLE_ID"] : 0);
                $tableUpdate = $pdo->prepare(
                        "UPDATE " . tableName::TABLES . "
                         SET STATUS = 'BILL_PRESENTED', UPDATE_ON = ?, UPDATE_BY = ?
                         WHERE ID = ? AND IS_ACTIVE = 1"
                );
                $tableUpdate->execute(array($now, $userId, $tableId));
                if ($tableUpdate->rowCount() <= 0) {
                    $tableRead = $pdo->prepare("SELECT STATUS FROM " . tableName::TABLES . " WHERE ID = ? AND IS_ACTIVE = 1");
                    $tableRead->execute(array($tableId));
                    $table = $tableRead->fetch(PDO::FETCH_ASSOC);
                    if (!$table || strtoupper(trim(isset($table["STATUS"]) ? $table["STATUS"] : "")) !== "BILL_PRESENTED") {
                        throw new RuntimeException("TABLE_BILL_PRESENTED_UPDATE_FAILED");
                    }
                }
            }

            RmsStatusEvents::recordOrThrow(
                    $this->database,
                    "PUBLIC_ORDER_REQUEST",
                    $requestId,
                    "PENDING",
                    $status,
                    trim($actionNote) !== "" ? trim($actionNote) : trim($rejectReason),
                    $pdo
            );
            $approvalId = RmsApprovalStore::recordOrThrow(
                    $this->database,
                    $isReject ? "PUBLIC_ORDER_REJECT" : "PUBLIC_ORDER_APPROVE_SERVICE",
                    "PUBLIC_ORDER_REQUEST",
                    $requestId,
                    trim($actionNote) !== "" ? trim($actionNote) : trim($rejectReason),
                    $userId,
                    $userId,
                    "APPROVED",
                    $pdo
            );
            $read = $pdo->prepare("SELECT * FROM " . tableName::RMS_PUBLIC_ORDER_REQUESTS . " WHERE ID = ?");
            $read->execute(array($requestId));
            $updated = $read->fetch(PDO::FETCH_ASSOC);
            $result = array(
                "SUCCESS" => $requestId,
                "MESSAGE" => "TXN_SUCCESS",
                "RS" => $updated ? $updated : array(),
                "APPROVAL_ID" => intval($approvalId)
            );
            if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                if (!$updated) {
                    throw new RuntimeException("PUBLIC_ORDER_RELOAD_FAILED");
                }
                $operationResponse = array(
                    "SUCCESS" => $requestId,
                    "MASSAGE" => "TXN_SUCCESS",
                    "MESSAGE" => "TXN_SUCCESS",
                    "RS" => $this->public_order_request_row($updated),
                    "APPROVAL_ID" => intval($approvalId)
                );
                $this->complete_transaction_operation($pdo, $operationId, $operationStore, $operationResponse);
                $result["OPERATION_RESPONSE"] = $operationResponse;
            }
            return $result;
        });
    }

    private function approve_public_order_request_to_kot($request, $actionNote = "") {
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$request || strtoupper(trim(isset($request["REQUEST_TYPE"]) ? $request["REQUEST_TYPE"] : "ORDER")) !== "ORDER") {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_PUBLIC_ORDER_ACTION";
            return $response;
        }
        $db = new DbCompanyLoader($this->database);
        $save = new DbCompanySave($this->database);
        $items = json_decode(isset($request["ITEMS_JSON"]) ? $request["ITEMS_JSON"] : "[]", true);
        $items = is_array($items) ? $items : array();
        $kotItems = array();
        $unavailableItems = array();
        $waiterId = intval($this->userId);
        foreach ($items as $row) {
            if (!is_array($row)) {
                continue;
            }
            $product = $db->select(array(" * "), tableName::V_INVENTORY_MASTER)
                    ->where(array("ID" => intval(isset($row["PRICING_ID"]) ? $row["PRICING_ID"] : 0), "IS_ACTIVE" => 1))
                    ->fetchRow();
            if (!$product) {
                continue;
            }
            $pricingId = intval(isset($product["ID"]) ? $product["ID"] : 0);
            $itemId = intval(isset($product["INV_ID"]) ? $product["INV_ID"] : 0);
            if (!$this->is_item_available($pricingId, $itemId)) {
                $unavailableItems[] = array("PRICING_ID" => $pricingId, "ITEM_ID" => $itemId, "ITEM_NAME" => isset($product["ITEM_NAME"]) ? $product["ITEM_NAME"] : "", "REASON" => $this->item_unavailable_reason($pricingId));
                continue;
            }
            $kotItems[] = $this->public_order_item_from_product($product, intval($request["TABLE_ID"]), $waiterId, floatval($row["QNTY"]), isset($row["DESCRIPTION"]) ? $row["DESCRIPTION"] : "");
        }
        if (count($unavailableItems) > 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "ITEM_UNAVAILABLE";
            $response["RS"] = $unavailableItems;
            return $response;
        }
        $recipeStock = $this->validate_recipe_stock_order_items($kotItems);
        if (!$recipeStock["OK"]) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INGREDIENT_STOCK_SHORT";
            $response["RS"] = $recipeStock["ITEMS"];
            return $response;
        }
        if (count($kotItems) === 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "NO_VALID_ITEMS";
            return $response;
        }
        $context = array("DELIVERY_MODE" => "DINE_IN", "BUYER_NAME" => $request["CUSTOMER_NAME"], "BUYER_PHONE_NO" => $request["CUSTOMER_PHONE"], "GUEST_COUNT" => intval($request["GUEST_COUNT"]), "NOTES" => trim("QR order request #" . $request["ID"] . " " . $request["NOTES"]));
        $mutation = $this->submit_order_items_atomic(
                array(),
                $kotItems,
                $context,
                intval($request["TABLE_ID"]),
                $waiterId,
                intval($request["ID"]),
                $actionNote
        );
        if (!$mutation["SUCCESS"]) {
            $response["MASSAGE"] = $response["MESSAGE"] = $mutation["MESSAGE"];
            $response["RS"] = isset($mutation["RS"]) ? $mutation["RS"] : array();
            return $response;
        }
        $master = $mutation["RS"];
        $request = $db->select(array(" * "), tableName::RMS_PUBLIC_ORDER_REQUESTS)->where(array("ID" => intval($request["ID"])))->fetchRow();
        $response["SUCCESS"] = intval($master["ID"]);
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $request;
        $response["MASTER"] = $master;
        if (isset($mutation["APPROVAL_ID"])) {
            $response["APPROVAL_ID"] = intval($mutation["APPROVAL_ID"]);
        }
        return $response;
    }

    public function online_order_status_update() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $operationResponse = $this->begin_operation("online_order_status_update", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $uuid = isset($arr["UUID"]) ? trim($arr["UUID"]) : "";
        $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
        $status = $this->normalize_fulfillment_status(isset($arr["FULFILLMENT_STATUS"]) ? $arr["FULFILLMENT_STATUS"] : "");
        if (($uuid === "" && $id <= 0) || $status === "") {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_ONLINE_ORDER_STATUS";
            $this->send_response($response);
            return;
        }

        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();
        $db = new DbCompanyLoader($this->database);
        $now = time();
        $kitchenStatus = "";
        if ($status === "PREPARING") {
            $kitchenStatus = "PREPARING";
        } elseif ($status === "READY" || $status === "DISPATCHED") {
            $kitchenStatus = "READY";
        } elseif ($status === "DELIVERED") {
            $kitchenStatus = "SERVED";
        }
        $requirePayment = $status === "DELIVERED" && $this->rms_setting_enabled("REQUIRE_PAYMENT_BEFORE_DELIVERY_COMPLETE");
        $riderName = isset($arr["RIDER_NAME"]) ? trim($arr["RIDER_NAME"]) : "";
        $riderPhone = isset($arr["RIDER_PHONE"]) ? trim($arr["RIDER_PHONE"]) : "";
        $fulfillmentNote = isset($arr["FULFILLMENT_NOTE"]) ? trim($arr["FULFILLMENT_NOTE"]) : "";
        $expectedReadyOn = isset($arr["EXPECTED_READY_ON"]) && trim($arr["EXPECTED_READY_ON"]) !== ""
                ? $this->parse_reservation_time($arr["EXPECTED_READY_ON"])
                : null;
        $operationId = is_array($this->activeOperation) ? intval(isset($this->activeOperation["ID"]) ? $this->activeOperation["ID"] : 0) : 0;
        $operationStore = $this->operationStore;

        try {
            $transactionResult = RmsTransaction::runResponse(
                    $db->pdo(),
                    function ($pdo) use ($uuid, $id, $status, $kitchenStatus, $now, $requirePayment, $riderName, $riderPhone, $fulfillmentNote, $expectedReadyOn, $operationId, $operationStore) {
                        $lock = $pdo->prepare(
                                "SELECT * FROM " . tableName::INV_VOUCHER_MASTER_ORDER . "
                                 WHERE (UUID = ? OR ID = ?) AND VCH_TYPE = ? AND VCH_STATUS = ? AND IS_ACTIVE = 1
                                   AND (DELIVERY_MODE = ? OR DELIVERY_MODE = ?) FOR UPDATE"
                        );
                        $lock->execute(array($uuid, $id, "KOT", "UNBILLED", "TAKEAWAY", "DELIVERY"));
                        $master = $lock->fetch(PDO::FETCH_ASSOC);
                        if (!$master) {
                            return array("SUCCESS" => 0, "MESSAGE" => "ONLINE_ORDER_NOT_FOUND");
                        }

                        $currentFulfillment = strtoupper(trim(isset($master["FULFILLMENT_STATUS"]) ? $master["FULFILLMENT_STATUS"] : ""));
                        $currentFulfillment = $currentFulfillment !== "" ? $currentFulfillment : "ACCEPTED";
                        if (!RmsStatusCatalog::canTransition("FULFILLMENT", $currentFulfillment, $status)) {
                            return array("SUCCESS" => 0, "MESSAGE" => "INVALID_FULFILLMENT_TRANSITION");
                        }
                        if ($requirePayment && strtoupper(trim(isset($master["ONLINE_PAYMENT_STATUS"]) ? $master["ONLINE_PAYMENT_STATUS"] : "")) !== "PAID") {
                            return array("SUCCESS" => 0, "MESSAGE" => "PAYMENT_REQUIRED");
                        }

                        $currentKitchen = strtoupper(trim(isset($master["KITCHEN_STATUS"]) ? $master["KITCHEN_STATUS"] : ""));
                        $currentKitchen = $currentKitchen !== "" ? $currentKitchen : "SENT_TO_KITCHEN";
                        if ($kitchenStatus !== "" && !RmsStatusCatalog::canTransition("KITCHEN", $currentKitchen, $kitchenStatus)) {
                            return array("SUCCESS" => 0, "MESSAGE" => "INVALID_KITCHEN_TRANSITION");
                        }

                        $riderNameValue = $riderName !== "" ? $riderName : (isset($master["RIDER_NAME"]) ? $master["RIDER_NAME"] : "");
                        $riderPhoneValue = $riderPhone !== "" ? $riderPhone : (isset($master["RIDER_PHONE"]) ? $master["RIDER_PHONE"] : "");
                        $noteValue = $fulfillmentNote !== "" ? $fulfillmentNote : (isset($master["FULFILLMENT_NOTE"]) ? $master["FULFILLMENT_NOTE"] : "");
                        $columns = array(
                            "FULFILLMENT_STATUS" => $status,
                            "FULFILLMENT_STATUS_ON" => $now,
                            "FULFILLMENT_STATUS_BY" => $this->userId,
                            "RIDER_NAME" => $riderNameValue,
                            "RIDER_PHONE" => $riderPhoneValue,
                            "FULFILLMENT_NOTE" => $noteValue,
                            "UPDATE_ON" => $now,
                            "UPDATE_BY" => $this->userId
                        );
                        if ($expectedReadyOn !== null) {
                            $columns["EXPECTED_READY_ON"] = $expectedReadyOn;
                        }
                        if ($kitchenStatus !== "") {
                            $columns["KITCHEN_STATUS"] = $kitchenStatus;
                            $columns["KITCHEN_STATUS_ON"] = $now;
                            $columns["KITCHEN_STATUS_BY"] = $this->userId;
                        }

                        $set = array();
                        $params = array();
                        foreach ($columns as $column => $value) {
                            $set[] = $column . " = ?";
                            $params[] = $value;
                        }
                        $params[] = intval($master["ID"]);
                        $update = $pdo->prepare("UPDATE " . tableName::INV_VOUCHER_MASTER_ORDER . " SET " . implode(", ", $set) . " WHERE ID = ? AND VCH_STATUS = 'UNBILLED' AND IS_ACTIVE = 1");
                        if (!$update->execute($params)) {
                            throw new RuntimeException("ONLINE_ORDER_STATUS_UPDATE_FAILED");
                        }

                        if ($kitchenStatus !== "") {
                            $itemCount = $pdo->prepare("SELECT COUNT(ID) FROM " . tableName::INV_VOUCHER_ITEM_ORDER . " WHERE MASTER_ID = ? AND MODULE_TYPE = 'KOT' AND IS_ACTIVE = 1 AND COALESCE(KITCHEN_STATUS, '') <> 'CANCELLED'");
                            $itemCount->execute(array(intval($master["ID"])));
                            if (intval($itemCount->fetchColumn()) <= 0) {
                                throw new RuntimeException("ONLINE_ORDER_ITEMS_NOT_FOUND");
                            }
                            $itemUpdate = $pdo->prepare(
                                    "UPDATE " . tableName::INV_VOUCHER_ITEM_ORDER . "
                                     SET KITCHEN_STATUS = ?, KITCHEN_STATUS_ON = ?, KITCHEN_STATUS_BY = ?, UPDATE_ON = ?, UPDATE_BY = ?
                                     WHERE MASTER_ID = ? AND MODULE_TYPE = 'KOT' AND IS_ACTIVE = 1 AND COALESCE(KITCHEN_STATUS, '') <> 'CANCELLED'"
                            );
                            if (!$itemUpdate->execute(array($kitchenStatus, $now, $this->userId, $now, $this->userId, intval($master["ID"])))) {
                                throw new RuntimeException("ONLINE_ORDER_ITEM_STATUS_UPDATE_FAILED");
                            }
                        }

                        RmsStatusEvents::recordOrThrow(
                                $this->database,
                                "FULFILLMENT",
                                intval($master["ID"]),
                                $currentFulfillment,
                                $status,
                                $noteValue,
                                $pdo
                        );
                        if ($kitchenStatus !== "") {
                            RmsStatusEvents::recordOrThrow(
                                    $this->database,
                                    "KITCHEN",
                                    intval($master["ID"]),
                                    $currentKitchen,
                                    $kitchenStatus,
                                    $noteValue,
                                    $pdo
                            );
                        }

                        $fresh = $pdo->prepare("SELECT * FROM " . tableName::INV_VOUCHER_MASTER_ORDER . " WHERE ID = ? LIMIT 1");
                        $fresh->execute(array(intval($master["ID"])));
                        $updatedMaster = $fresh->fetch(PDO::FETCH_ASSOC);
                        if (!$updatedMaster) {
                            throw new RuntimeException("ONLINE_ORDER_STATUS_RELOAD_FAILED");
                        }
                        $updatedMaster["TOKEN_NO"] = $this->order_queue_token($updatedMaster);
                        $transactionResponse = array("SUCCESS" => intval($updatedMaster["ID"]), "MASSAGE" => "TXN_SUCCESS", "MESSAGE" => "TXN_SUCCESS", "RS" => $updatedMaster);
                        if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                            $operationResult = RmsResponse::normalize($transactionResponse, RmsRequestContext::endpoint());
                            if (!$operationStore->complete($operationId, $operationResult, "COMPLETE", $pdo)) {
                                throw new RuntimeException("RMS_OPERATION_RESULT_WRITE_FAILED");
                            }
                        }
                        return $transactionResponse;
                    }
            );
            if (is_array($transactionResult) && intval(isset($transactionResult["SUCCESS"]) ? $transactionResult["SUCCESS"] : 0) > 0) {
                $master = $transactionResult["RS"];
                $master["TOKEN_NO"] = $this->order_queue_token($master);
                $response["SUCCESS"] = intval($master["ID"]);
                $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $master;
            } else {
                $errorCode = is_array($transactionResult) && isset($transactionResult["MESSAGE"]) ? $transactionResult["MESSAGE"] : "ONLINE_ORDER_STATUS_UPDATE_FAILED";
                $response["MASSAGE"] = $response["MESSAGE"] = $errorCode;
            }
        } catch (Throwable $exception) {
            error_log("RMS online order status update failed: " . $exception->getMessage());
            $errorCode = $exception->getMessage();
            $response["MASSAGE"] = $response["MESSAGE"] = in_array($errorCode, array(
                "ONLINE_ORDER_NOT_FOUND",
                "INVALID_FULFILLMENT_TRANSITION",
                "INVALID_KITCHEN_TRANSITION",
                "PAYMENT_REQUIRED",
                "ONLINE_ORDER_ITEMS_NOT_FOUND",
                "ONLINE_ORDER_ITEM_STATUS_UPDATE_FAILED",
                "ONLINE_ORDER_STATUS_UPDATE_FAILED",
                "ONLINE_ORDER_STATUS_RELOAD_FAILED",
                "RMS_STATUS_EVENT_WRITE_FAILED",
                "RMS_OPERATION_RESULT_WRITE_FAILED"
            ), true) ? $errorCode : "ONLINE_ORDER_STATUS_UPDATE_FAILED";
        }
        if (intval(isset($response["SUCCESS"]) ? $response["SUCCESS"] : 0) > 0 && in_array($status, array("PREPARING", "READY", "DISPATCHED", "DELIVERED"), true)) {
            $this->sendRestaurantWhatsAppAlert($response["RS"], $status);
        }
        $this->send_response($response);
    }

    private function update_order_master($arr) {
        $resp = [];
        $db = new DbCompanyLoader($this->database);
        $resp = $db->select([" * "], "INV_VOUCHER_MASTER_ORDER")->where(["ID" => $arr["MASTER_ID"]])->fetchRow();
        return $resp;
    }

    /**
     * Rebuild financial fields for a locked existing line while preserving
     * quantity and operator-facing metadata edits.
     */
    private function canonicalize_existing_order_item($item, $stored) {
        $item = is_array($item) ? $item : array();
        $stored = is_array($stored) ? $stored : array();
        if (intval(isset($item["ID"]) ? $item["ID"] : 0) <= 0 || intval(isset($stored["ID"]) ? $stored["ID"] : 0) !== intval($item["ID"])) {
            throw new RuntimeException("ITEM_STATE_CHANGED");
        }

        $newQty = $this->order_item_qty($item);
        $oldQty = $this->order_item_qty($stored);
        if ($newQty <= 0 || $oldQty <= 0) {
            throw new RuntimeException("INVALID_QNTY");
        }

        $scaled = $this->prorate_order_item_row($stored, $newQty, $oldQty);
        foreach (array(
            "ITEM_ID", "ITEM_CODE", "ITEM_NAME", "PRICING_ID", "PACKING", "PACKING_UNIT",
            "BATCH_NO", "HSN_CODE", "GODOWN_ID", "UNIT", "ALT_UNIT", "UNIT_CONVERSION",
            "MRP", "PRICE", "PRICE_INCL_TAX", "PRICE_EXCL_TAX", "IS_INCLUSIVE_OF_TAX",
            "COST", "COST_INCL_TAX", "COST_EXCL_TAX", "TAX_CLASS", "TAX_TYPE", "TAX_CAL_TYPE",
            "TAX_PERCENTAGE", "GST_PERCENTAGE", "VAT_TAX_PERCENTAGE", "CESS_PERCENTAGE",
            "DESCRIPTION"
        ) as $key) {
            if (array_key_exists($key, $stored)) {
                $item[$key] = $stored[$key];
            }
        }
        foreach (array(
            "QNTY_BILLED", "QNTY", "QNTY_CAL", "QNTY_CR", "QNTY_DR", "QNTY_SHIPPED", "QNTY_UNBILLED",
            "PKGING_QNTY", "VAT_AMOUNT", "CGST_AMOUNT", "SGST_AMOUNT", "IGST_AMOUNT", "CESS_VALUE", "CESS_AMOUNT",
            "TOTAL_GST_AMOUNT", "TOTAL_VAT_AMOUNT", "PROFIT_AMOUNT", "TAX_AMOUNT", "MRP_TOTAL",
            "BILLED_AMOUNT", "BILLED_AMOUNT_INCL_TAX", "BILLED_AMOUNT_EXCL_TAX", "TOTAL_AMOUNT",
            "TOTAL_AMOUNT_INCL_TAX", "TOTAL_AMOUNT_EXCL_TAX", "TOTAL_TREAD_DISC", "TOTAL_TREAD_DISC_INCL_TAX",
            "TOTAL_TREAD_DISC_EXCL_TAX", "TOTAL_CASH_DISC", "TOTAL_CASH_DISC_INCL_TAX", "TOTAL_CASH_DISC_EXCL_TAX",
            "TOTAL_DISC_AMOUNT", "TOTAL_DISC_AMOUNT_INCL_TAX", "TOTAL_DISC_AMOUNT_EXCL_TAX", "ITEM_TOTAL",
            "ITEM_TOTAL_INCL_TAX", "ITEM_TOTAL_EXCL_TAX", "TOTAL_TAX_AMOUNT", "TOTAL_CGST_VALUE",
            "TOTAL_SGST_VALUE", "TOTAL_IGST_VALUE", "TOTAL_STATE_CESS_VALUE", "TOTAL_CESS_AMOUNT", "TOTAL_TAX",
            "COST_TOTAL", "COST_TOTAL_INCL_TAX", "COST_TOTAL_EXCL_TAX", "DEBIT", "CREDIT", "BALANCE"
        ) as $key) {
            if (array_key_exists($key, $scaled)) {
                $item[$key] = $scaled[$key];
            }
        }
        $item["QNTY_BILLED"] = $newQty;
        $item["QNTY"] = $newQty;
        return $item;
    }

    /**
     * Rebuild prices and tax fields for a new POS/mobile line from the
     * company product and RMS pricing rules.
     */
    private function canonicalize_new_order_item($item, $orderContext) {
        $item = is_array($item) ? $item : array();
        if (intval(isset($item["ID"]) ? $item["ID"] : 0) > 0) {
            return $item;
        }

        $pricingId = intval(isset($item["PRICING_ID"]) ? $item["PRICING_ID"] : 0);
        if ($pricingId <= 0) {
            throw new RuntimeException("PRODUCT_NOT_FOUND");
        }
        $product = RmsMenuService::getProduct($this->database, $pricingId);
        if (!$product) {
            throw new RuntimeException("PRODUCT_NOT_FOUND");
        }

        $menuItem = null;
        $menuId = intval(isset($orderContext["RMS_MENU_ID"]) ? $orderContext["RMS_MENU_ID"] : 0);
        if ($menuId > 0) {
            $menuItem = RmsMenuService::findMenuItem($this->database, $menuId, $pricingId);
            if (!$menuItem) {
                throw new RuntimeException("MENU_ITEM_NOT_AVAILABLE");
            }
        }

        $mode = strtoupper(trim(isset($orderContext["DELIVERY_MODE"]) ? $orderContext["DELIVERY_MODE"] : "DINE_IN"));
        $menuPriceMode = isset($menuItem["PRICE_MODE"]) ? $menuItem["PRICE_MODE"] : "INHERIT";
        $fixedPrice = $menuItem && strtoupper(trim($menuPriceMode)) === "FIXED"
                ? $this->public_product_number($menuItem, "PRICE_OVERRIDE", 0) : 0;
        $addons = $this->canonical_paid_addons_for_product($item, $product);
        $addonIncl = 0;
        foreach ($addons as $addon) {
            $addonIncl += floatval($addon["amount"]);
        }
        $qty = floatval(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : (isset($item["QNTY"]) ? $item["QNTY"] : 0));
        $pricing = $this->order_product_pricing($product, $qty, $mode, $this->rms_settings(), $fixedPrice, $addonIncl);
        $totals = $pricing["TOTALS"];
        list($taxPercentage, $gstPercentage, $vatPercentage, $cessPercentage) = $pricing["TAX_RATES"];

        $canonical = array(
            "ITEM_ID" => intval(isset($product["INV_ID"]) ? $product["INV_ID"] : 0),
            "ITEM_CODE" => $this->public_product_text($product, "ITEM_CODE"),
            "ITEM_NAME" => $menuItem && trim(isset($menuItem["DISPLAY_NAME"]) ? $menuItem["DISPLAY_NAME"] : "") !== ""
                    ? trim($menuItem["DISPLAY_NAME"])
                    : $this->public_product_text($product, "ITEM_NAME"),
            "PRICING_ID" => intval($product["ID"]),
            "RMS_MENU_ID" => $menuId,
            "RMS_MENU_ITEM_ID" => intval($menuItem && isset($menuItem["ID"]) ? $menuItem["ID"] : 0),
            "RMS_MENU_SECTION_ID" => intval($menuItem && isset($menuItem["SECTION_ID"]) ? $menuItem["SECTION_ID"] : 0),
            "RMS_MENU_NAME" => trim(strval(isset($menuItem["RMS_MENU_NAME"]) ? $menuItem["RMS_MENU_NAME"] : "")),
            "RMS_MENU_ITEM_NAME" => $menuItem && trim(isset($menuItem["DISPLAY_NAME"]) ? $menuItem["DISPLAY_NAME"] : "") !== ""
                    ? trim($menuItem["DISPLAY_NAME"])
                    : $this->public_product_text($product, "ITEM_NAME"),
            "RMS_MENU_PRICE" => 0,
            "PACKING" => $this->public_product_number($product, "PACKING", 0),
            "PACKING_UNIT" => $this->public_product_text($product, "PACKING_UNIT"),
            "BATCH_NO" => $this->public_product_text($product, "BATCH_NO"),
            "HSN_CODE" => $this->public_product_text($product, "HSN_CODE"),
            "GODOWN_ID" => intval(isset($item["GODOWN_ID"]) && intval($item["GODOWN_ID"]) > 0 ? $item["GODOWN_ID"] : (isset($product["GODOWN_ID"]) ? $product["GODOWN_ID"] : 1)),
            "UNIT" => $this->public_product_text($product, "UNIT"),
            "ALT_UNIT" => $this->public_product_text($product, "ALT_UNIT", $this->public_product_text($product, "UNIT")),
            "UNIT_CONVERSION" => $this->public_product_number($product, "UNIT_CONVERSION", 1),
            "MRP" => $totals["MRP"],
            "PRICE" => $totals["PRICE"],
            "PRICE_INCL_TAX" => $totals["PRICE_INCL_TAX"],
            "PRICE_EXCL_TAX" => $totals["PRICE_EXCL_TAX"],
            "IS_INCLUSIVE_OF_TAX" => $totals["IS_INCLUSIVE_OF_TAX"],
            "COST" => $totals["COST"],
            "COST_INCL_TAX" => $totals["COST_INCL_TAX"],
            "COST_EXCL_TAX" => $totals["COST_EXCL_TAX"],
            "TAX_CLASS" => intval(isset($product["TAX_CLASS"]) ? $product["TAX_CLASS"] : 0),
            "TAX_TYPE" => $this->public_product_text($product, "TAX_TYPE", "N/A"),
            "TAX_CAL_TYPE" => $pricing["PRODUCT_TAX_MODE"],
            "TAX_PERCENTAGE" => $taxPercentage,
            "GST_PERCENTAGE" => $gstPercentage,
            "VAT_TAX_PERCENTAGE" => $vatPercentage,
            "CESS_PERCENTAGE" => $cessPercentage
        );
        foreach ($totals as $key => $value) {
            $canonical[$key] = $value;
        }
        $canonical["RMS_MENU_PRICE"] = floatval(isset($totals["PRICE"]) ? $totals["PRICE"] : 0);
        if ($menuItem && trim(isset($menuItem["KITCHEN_STATION"]) ? $menuItem["KITCHEN_STATION"] : "") !== "") {
            $canonical["KITCHEN_STATION"] = strtoupper(trim($menuItem["KITCHEN_STATION"]));
        }
        foreach ($canonical as $key => $value) {
            $item[$key] = $value;
        }
        $item["DESCRIPTION"] = $this->canonical_paid_addon_description(isset($item["DESCRIPTION"]) ? $item["DESCRIPTION"] : "", $addons);
        return $item;
    }

    private function canonical_paid_addons_for_product($item, $product) {
        $raw = isset($item["PAID_ADDONS"]) ? $item["PAID_ADDONS"] : array();
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : array();
        }
        if (!is_array($raw) || count($raw) === 0) {
            $raw = array();
            foreach (explode("\n", isset($item["DESCRIPTION"]) ? $item["DESCRIPTION"] : "") as $line) {
                if (preg_match('/^\\[Add-on\\]\\s+(.+?)\\s+\\+([0-9]+(?:\\.[0-9]+)?)$/i', trim($line), $match)) {
                    $raw[] = array("label" => trim($match[1]), "amount" => floatval($match[2]));
                }
            }
        }
        if (count($raw) === 0) {
            return array();
        }

        $this->ensure_paid_addons_table();
        $db = new DbCompanyLoader($this->database);
        $allowedRows = $db->select(array("ID", "ADDON_NAME", "AMOUNT", "ITEM_ID", "PRICING_ID"), tableName::RMS_PAID_ADDONS)
                ->where(array("IS_ACTIVE" => 1))
                ->fetchAll();
        $allowedRows = is_array($allowedRows) ? $allowedRows : array();
        $pricingId = intval(isset($product["ID"]) ? $product["ID"] : 0);
        $itemId = intval(isset($product["INV_ID"]) ? $product["INV_ID"] : 0);
        $result = array();
        $seen = array();
        foreach ($raw as $addon) {
            if (!is_array($addon)) {
                continue;
            }
            $label = trim(isset($addon["label"]) ? $addon["label"] : (isset($addon["ADDON_NAME"]) ? $addon["ADDON_NAME"] : ""));
            $amount = floatval(isset($addon["amount"]) ? $addon["amount"] : (isset($addon["AMOUNT"]) ? $addon["AMOUNT"] : 0));
            $key = strtolower($label);
            if ($label === "" || $amount <= 0 || isset($seen[$key])) {
                if ($label !== "" && $amount > 0 && isset($seen[$key])) {
                    throw new RuntimeException("INVALID_PAID_ADDON");
                }
                continue;
            }
            $match = null;
            foreach ($allowedRows as $allowed) {
                if (strcasecmp(trim(isset($allowed["ADDON_NAME"]) ? $allowed["ADDON_NAME"] : ""), $label) !== 0) {
                    continue;
                }
                $allowedPricingId = intval(isset($allowed["PRICING_ID"]) ? $allowed["PRICING_ID"] : 0);
                $allowedItemId = intval(isset($allowed["ITEM_ID"]) ? $allowed["ITEM_ID"] : 0);
                if (($allowedPricingId > 0 && $allowedPricingId !== $pricingId) || ($allowedPricingId <= 0 && $allowedItemId > 0 && $allowedItemId !== $itemId)) {
                    continue;
                }
                $match = $allowed;
                break;
            }
            if (!$match || abs(floatval($match["AMOUNT"]) - $amount) > 0.01) {
                throw new RuntimeException("INVALID_PAID_ADDON");
            }
            $seen[$key] = true;
            $result[] = array("label" => trim($match["ADDON_NAME"]), "amount" => RmsCalculationService::roundValue($match["AMOUNT"], 6));
        }
        return $result;
    }

    private function canonical_paid_addon_description($description, $addons) {
        $lines = array();
        foreach (explode("\n", strval($description)) as $line) {
            if (stripos(trim($line), "[Add-on]") !== 0 && trim($line) !== "") {
                $lines[] = trim($line);
            }
        }
        foreach (is_array($addons) ? $addons : array() as $addon) {
            $lines[] = "[Add-on] " . $addon["label"] . " +" . rtrim(rtrim(number_format(floatval($addon["amount"]), 6, ".", ""), "0"), ".");
        }
        return implode("\n", $lines);
    }

    private function submit_order_item($arr, $skipSchema = false) {
        if (!$skipSchema) {
            $this->ensure_order_item_columns();
            $this->ensure_kitchen_stations_table();
        }
        $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
        unset($arr["ID"]);
        $arr = $this->sanitize_order_item_fields($arr);
        $arr["MODULE_TYPE"] = "KOT";
        $arr["VCH_TYPE"] = "KOT";
        $arr["VOUCHER_GROUP"] = voucherGroup::KOT;
        $arr["CATEGORY"] = "KOT";
        $arr["COURSE_NAME"] = $this->normalize_course_name(isset($arr["COURSE_NAME"]) ? $arr["COURSE_NAME"] : "");
        $arr["KITCHEN_STATION"] = $this->kitchen_station_for_item($arr);
        $db = new DbCompanySave($this->database);
        if ($id > 0) {
            $arr["UPDATE_ON"] = time();
            $arr["UPDATE_BY"] = $this->userId;
            return $db->set_table("INV_VOUCHER_ITEM_ORDER")->set_columns($arr)->update(["ID" => $id]) > 0;
        } else {
            $arr["CREATE_ON"] = time();
            $arr["CREATE_BY"] = $this->userId;
            $arr["KITCHEN_STATUS"] = isset($arr["KITCHEN_STATUS"]) && trim($arr["KITCHEN_STATUS"]) !== "" ? strtoupper(trim($arr["KITCHEN_STATUS"])) : "SENT_TO_KITCHEN";
            $arr["KITCHEN_STATUS_ON"] = time();
            $arr["KITCHEN_STATUS_BY"] = $this->userId;
            return intval($db->set_table("INV_VOUCHER_ITEM_ORDER")->set_columns($arr)->insert()) > 0;
        }
    }

    private function sanitize_order_item_fields($arr) {
        if (!is_array($arr)) {
            return array();
        }
        unset($arr["PAID_ADDONS"], $arr["LINE_KEY"], $arr["RMS_PRICE_RULE_ID"], $arr["RMS_PRICE_RULE_NAME"], $arr["BASE_PRICE"], $arr["BASE_PRICE_INCL_TAX"], $arr["BASE_PRICE_EXCL_TAX"], $arr["BASE_MRP"], $arr["REGULAR_PRICE_INCL_TAX"], $arr["REGULAR_PRICE_EXCL_TAX"]);
        if (isset($arr["TAX_CAL_TYPE"])) {
            $arr["TAX_CAL_TYPE"] = strtoupper(trim(strval($arr["TAX_CAL_TYPE"])));
        }
        if (isset($arr["IS_INCLUSIVE_OF_TAX"])) {
            $arr["IS_INCLUSIVE_OF_TAX"] = strtoupper(trim(strval($arr["IS_INCLUSIVE_OF_TAX"]))) === "NO" ? "NO" : "YES";
        }
        $intKeys = array("MASTER_ID", "MODULE_ID", "LONGDATE", "TABLE_ID", "WAITER_ID", "LEDGER_ID", "LEDGER_ID_AC", "VOUCHER_GROUP", "ITEM_ID", "VCH_INV_ID", "VCH_AC_ID", "PRICING_ID", "RMS_MENU_ID", "RMS_MENU_ITEM_ID", "RMS_MENU_SECTION_ID", "ITEM_LEDGER_ID", "GODOWN_ID", "MNF_DATE", "TAX_CLASS");
        foreach ($intKeys as $key) {
            if (isset($arr[$key])) {
                $arr[$key] = intval($arr[$key]);
            }
        }
        $floatKeys = array("CONVERSION_RATE", "QNTY_BILLED", "QNTY", "QNTY_CAL", "QNTY_CR", "QNTY_DR", "MRP", "PRICE", "RMS_MENU_PRICE", "PRICE_INCL_TAX", "PRICE_EXCL_TAX", "COST", "COST_INCL_TAX", "COST_EXCL_TAX", "TAX_PERCENTAGE", "GST_PERCENTAGE", "VAT_TAX_PERCENTAGE", "CESS_PERCENTAGE", "TREAD_DISC_PERCENTAGE", "TREAD_DISC_AMOUNT", "CASH_DISC_PERCENTAGE", "CASH_DISC_AMOUNT", "TREAD_DISCOUNTED_PRICE", "TREAD_DISCOUNTED_PRICE_INCL_TAX", "TREAD_DISCOUNTED_PRICE_EXCL_TAX", "DISCOUNTED_PRICE", "DISC_PRICE_INCL_TAX", "DISC_PRICE_EXCL_TAX", "TOTAL_TREAD_DISC", "TOTAL_TREAD_DISC_INCL_TAX", "TOTAL_TREAD_DISC_EXCL_TAX", "TOTAL_CASH_DISC", "TOTAL_CASH_DISC_INCL_TAX", "TOTAL_CASH_DISC_EXCL_TAX", "TOTAL_DISC_AMOUNT", "TAX_AMOUNT", "CGST_AMOUNT", "SGST_AMOUNT", "IGST_AMOUNT", "VAT_AMOUNT", "CESS_AMOUNT", "TOTAL_TAX_AMOUNT", "TOTAL_CGST_VALUE", "TOTAL_SGST_VALUE", "TOTAL_IGST_VALUE", "TOTAL_GST_AMOUNT", "TOTAL_VAT_AMOUNT", "TOTAL_CESS_AMOUNT", "TOTAL_TAX", "MRP_TOTAL", "BILLED_AMOUNT", "BILLED_AMOUNT_INCL_TAX", "BILLED_AMOUNT_EXCL_TAX", "ITEM_TOTAL", "ITEM_TOTAL_INCL_TAX", "ITEM_TOTAL_EXCL_TAX", "TOTAL_AMOUNT", "TOTAL_AMOUNT_INCL_TAX", "TOTAL_AMOUNT_EXCL_TAX", "COST_TOTAL", "COST_TOTAL_INCL_TAX", "COST_TOTAL_EXCL_TAX", "PROFIT_AMOUNT");
        foreach ($floatKeys as $key) {
            if (isset($arr[$key])) {
                $arr[$key] = floatval($arr[$key]);
            }
        }
        return $arr;
    }

    private function normalize_course_name($course) {
        $course = strtoupper(trim(strval($course)));
        $course = preg_replace('/[^A-Z0-9 _-]/', '', $course);
        $allowed = array("STARTER", "MAIN", "DESSERT", "DRINKS", "SIDE", "PARCEL");
        return in_array($course, $allowed, true) ? $course : "MAIN";
    }

    public function order_item_remove() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $arr = is_array($arr) ? $arr : array();
            $operationResponse = $this->begin_operation("order_item_remove", $arr);
            if (is_array($operationResponse)) {
                $this->send_response($operationResponse);
                return;
            }
            $this->ensure_order_item_columns();
            $itemId = intval(isset($arr["ID"]) ? $arr["ID"] : 0);
            $managerPin = isset($arr["MANAGER_PIN"]) ? trim($arr["MANAGER_PIN"]) : "";
            if ($itemId <= 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_ITEM_ID";
                $this->send_response($response);
                return;
            }
            if (!$this->rms_setting_enabled("ALLOW_ITEM_DELETE_AFTER_KOT_SENT")) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ITEM_DELETE_DISABLED";
                $this->send_response($response);
                return;
            }
            $cancelReason = isset($arr["CANCEL_REASON"]) ? trim($arr["CANCEL_REASON"]) : "";
            if ($cancelReason === "") {
                $response["MASSAGE"] = $response["MESSAGE"] = "CANCEL_REASON_REQUIRED";
                $this->send_response($response);
                return;
            }
            if ($this->manager_pin_required() && !$this->manager_pin_valid($managerPin)) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_MANAGER_PIN";
                $this->send_response($response);
                return;
            }
            $db_loader = new DbCompanyLoader($this->database);
            $item = $db_loader->select([" * "], "INV_VOUCHER_ITEM_ORDER")
                    ->where(["ID" => $itemId, "MODULE_TYPE" => "KOT", "IS_ACTIVE" => 1])
                    ->fetchRow();
            if (!$item) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ITEM_NOT_FOUND_OR_ALREADY_CANCELLED";
                $this->send_response($response);
                return;
            }
            $master = $db_loader->select([" * "], "INV_VOUCHER_MASTER_ORDER")
                    ->where(["ID" => intval($item["MASTER_ID"]), "VCH_TYPE" => "KOT", "IS_ACTIVE" => 1])
                    ->fetchRow();
            if (!$master) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_NOT_FOUND";
                $this->send_response($response);
                return;
            }
            if (trim($master["VCH_STATUS"]) !== "UNBILLED" || intval($master["CONVERT_ID"]) > 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_ALREADY_BILLED";
                $this->send_response($response);
                return;
            }
            $originalQty = $this->order_item_qty($item);
            $cancelQty = isset($arr["CANCEL_QNTY"]) ? floatval($arr["CANCEL_QNTY"]) : $originalQty;
            if ($cancelQty <= 0 || $originalQty <= 0 || $cancelQty > $originalQty) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_CANCEL_QNTY";
                $this->send_response($response);
                return;
            }
            try {
                $result = $this->remove_order_item_transaction($itemId, $cancelQty, $cancelReason, $auth->getResult());
            } catch (Throwable $e) {
                error_log("RMS order item removal transaction failed: " . $e->getMessage());
                $removeError = in_array($e->getMessage(), array("ORDER_ITEM_REMOVE_FAILED", "ORDER_SUMMARY_UPDATE_FAILED", "TABLE_SUMMARY_UPDATE_FAILED", "CANCEL_AUDIT_SAVE_FAILED", "RMS_STATUS_EVENT_WRITE_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true)
                        ? $e->getMessage() : "ORDER_ITEM_REMOVE_FAILED";
                $result = array("SUCCESS" => 0, "MASSAGE" => $removeError, "MESSAGE" => $removeError, "RS" => array());
            }
            if (intval($result["SUCCESS"]) > 0) {
                $response = is_array($result) ? $result : $response;
            } else {
                $response["MASSAGE"] = $response["MESSAGE"] = isset($result["MESSAGE"]) ? $result["MESSAGE"] : "ORDER_ITEM_REMOVE_FAILED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    private function remove_order_item_transaction($itemId, $cancelQty, $cancelReason, $company = array()) {
        $db = new DbCompanyLoader($this->database);
        $userId = intval($this->userId);
        $cancelledOn = time();
        list($operationId, $operationStore) = $this->transaction_operation_context("order_item_remove");
        return RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($itemId, $cancelQty, $cancelReason, $userId, $cancelledOn, $company, $operationId, $operationStore) {
            $lock = $pdo->prepare(
                    "SELECT i.*, m.VCH_STATUS AS MASTER_STATUS, m.CONVERT_ID AS MASTER_CONVERT_ID,
                            m.TABLE_ID AS MASTER_TABLE_ID, m.UUID AS MASTER_UUID
                     FROM INV_VOUCHER_ITEM_ORDER i
                     INNER JOIN INV_VOUCHER_MASTER_ORDER m ON m.ID = i.MASTER_ID
                     WHERE i.ID = ? AND i.MODULE_TYPE = 'KOT' AND i.IS_ACTIVE = 1
                       AND m.VCH_TYPE = 'KOT' AND m.IS_ACTIVE = 1
                     FOR UPDATE"
            );
            $lock->execute(array(intval($itemId)));
            $item = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$item) {
                return array("SUCCESS" => 0, "MESSAGE" => "ITEM_NOT_FOUND_OR_ALREADY_CANCELLED", "RS" => array());
            }
            if (trim($item["MASTER_STATUS"]) !== "UNBILLED" || intval($item["MASTER_CONVERT_ID"]) > 0) {
                return array("SUCCESS" => 0, "MESSAGE" => "ORDER_ALREADY_BILLED", "RS" => array());
            }
            $originalQty = $this->order_item_qty($item);
            $cancelQty = floatval($cancelQty);
            if ($cancelQty <= 0 || $originalQty <= 0 || $cancelQty > $originalQty) {
                return array("SUCCESS" => 0, "MESSAGE" => "INVALID_CANCEL_QNTY", "RS" => array());
            }
            $partialCancel = $cancelQty < $originalQty;
            $cancelledItemId = intval($itemId);
            $save = new DbCompanySave($this->database);
            if ($partialCancel) {
                $remainingQty = $originalQty - $cancelQty;
                $cancelledRow = $this->prorate_order_item_row($item, $cancelQty, $originalQty);
                unset($cancelledRow["ID"], $cancelledRow["UUID"], $cancelledRow["MASTER_STATUS"], $cancelledRow["MASTER_CONVERT_ID"], $cancelledRow["MASTER_TABLE_ID"], $cancelledRow["MASTER_UUID"]);
                $cancelledRow["CANCEL_REASON"] = trim($cancelReason);
                $cancelledRow["CANCELLED_BY"] = $userId;
                $cancelledRow["CANCELLED_ON"] = $cancelledOn;
                $cancelledRow["KITCHEN_STATUS"] = "CANCELLED";
                $cancelledRow["KITCHEN_STATUS_ON"] = $cancelledOn;
                $cancelledRow["KITCHEN_STATUS_BY"] = $userId;
                $cancelledRow["UPDATE_ON"] = $cancelledOn;
                $cancelledRow["UPDATE_BY"] = $userId;
                $cancelledRow["CREATE_ON"] = intval(isset($item["CREATE_ON"]) ? $item["CREATE_ON"] : 0);
                $cancelledRow["CREATE_BY"] = intval(isset($item["CREATE_BY"]) ? $item["CREATE_BY"] : 0);
                $cancelledRow["IS_ACTIVE"] = 0;
                $cancelledItemId = intval($save->set_table("INV_VOUCHER_ITEM_ORDER")->set_columns($cancelledRow)->insert());
                if ($cancelledItemId <= 0) {
                    throw new RuntimeException("CANCEL_AUDIT_SAVE_FAILED");
                }
                $remainingColumns = $this->prorate_order_item_row($item, $remainingQty, $originalQty);
                unset($remainingColumns["ID"], $remainingColumns["MASTER_STATUS"], $remainingColumns["MASTER_CONVERT_ID"], $remainingColumns["MASTER_TABLE_ID"], $remainingColumns["MASTER_UUID"]);
                $remainingColumns["UPDATE_ON"] = $cancelledOn;
                $remainingColumns["UPDATE_BY"] = $userId;
                $up = $save->set_table("INV_VOUCHER_ITEM_ORDER")->set_columns($remainingColumns)->update(array("ID" => intval($itemId), "IS_ACTIVE" => 1));
            } else {
                $up = $save->set_table("INV_VOUCHER_ITEM_ORDER")->set_columns(array(
                    "UPDATE_ON" => $cancelledOn,
                    "UPDATE_BY" => $userId,
                    "CANCEL_REASON" => trim($cancelReason),
                    "CANCELLED_BY" => $userId,
                    "CANCELLED_ON" => $cancelledOn,
                    "KITCHEN_STATUS" => "CANCELLED",
                    "KITCHEN_STATUS_ON" => $cancelledOn,
                    "KITCHEN_STATUS_BY" => $userId,
                    "IS_ACTIVE" => 0
                ))->update(array("ID" => intval($itemId), "IS_ACTIVE" => 1));
            }
            if (intval($up) <= 0) {
                throw new RuntimeException("ORDER_ITEM_REMOVE_FAILED");
            }
            $updatedMaster = $this->summary_update_order_master(intval($item["MASTER_ID"]), true);
            if (!$this->is_valid_master($updatedMaster)) {
                throw new RuntimeException("ORDER_SUMMARY_UPDATE_FAILED");
            }
            if (!$this->summary_update_table_master(intval($updatedMaster["TABLE_ID"]), true)) {
                throw new RuntimeException("TABLE_SUMMARY_UPDATE_FAILED");
            }
            RmsStatusEvents::recordOrThrow($this->database, "ORDER_ITEM", intval($itemId), "ACTIVE", "CANCELLED", $cancelReason, $pdo);
            $company = is_array($company) ? $company : array();
            $companyUuid = isset($company["UUID"]) ? $company["UUID"] : Session::getCompanyUUID();
            $cancelledItemName = isset($item["ITEM_NAME"]) ? $item["ITEM_NAME"] : "";
            $cancelledItemId = intval($cancelledItemId);
            $transactionResponse = array(
                "SUCCESS" => intval($updatedMaster["ID"]),
                "MASSAGE" => "TXN_SUCCESS",
                "MESSAGE" => "TXN_SUCCESS",
                "RS" => $updatedMaster,
                "PARTIAL_CANCEL" => $partialCancel ? 1 : 0,
                "CANCELLED_ITEM_ID" => $cancelledItemId,
                "CANCELLED_ON" => $cancelledOn,
                "CANCELLATION_PRINT_URL" => "/print_action/kot/" . $companyUuid . "/" . rawurlencode(isset($updatedMaster["UUID"]) ? $updatedMaster["UUID"] : "") . "?cancelled=1&item_id=" . $cancelledItemId,
                "CANCEL_PRINT_DATA" => $this->build_print_data("KOT", $updatedMaster, $company, "", true, $cancelledItemId),
                "CANCELLED_ITEM" => array(
                    "ID" => $cancelledItemId,
                    "ITEM_NAME" => $cancelledItemName,
                    "QNTY_BILLED" => $cancelQty,
                    "CANCEL_REASON" => $cancelReason,
                    "CANCELLED_BY" => $userId,
                    "CANCELLED_ON" => $cancelledOn
                )
            );
            return $this->complete_transaction_operation($pdo, $operationId, $operationStore, $transactionResponse);
        });
    }

    public function order_item_increase() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $arr = is_array($arr) ? $arr : array();
            $operationResponse = $this->begin_operation("order_item_increase", $arr);
            if (is_array($operationResponse)) {
                $this->send_response($operationResponse);
                return;
            }
            $this->ensure_order_item_columns();
            $itemId = intval(isset($arr["ID"]) ? $arr["ID"] : 0);
            $addQty = floatval(isset($arr["ADD_QNTY"]) ? $arr["ADD_QNTY"] : 0);
            $managerPin = isset($arr["MANAGER_PIN"]) ? trim($arr["MANAGER_PIN"]) : "";

            if ($itemId <= 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_ITEM_ID";
                $this->send_response($response);
                return;
            }
            if ($addQty <= 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_ADD_QNTY";
                $this->send_response($response);
                return;
            }
            if ($this->manager_pin_required() && !$this->manager_pin_valid($managerPin)) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_MANAGER_PIN";
                $this->send_response($response);
                return;
            }
            $db_loader = new DbCompanyLoader($this->database);
            $item = $db_loader->select([" * "], "INV_VOUCHER_ITEM_ORDER")
                    ->where(["ID" => $itemId, "MODULE_TYPE" => "KOT", "IS_ACTIVE" => 1])
                    ->fetchRow();
            if (!$item) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ITEM_NOT_FOUND";
                $this->send_response($response);
                return;
            }
            $master = $db_loader->select([" * "], "INV_VOUCHER_MASTER_ORDER")
                    ->where(["ID" => intval($item["MASTER_ID"]), "VCH_TYPE" => "KOT", "IS_ACTIVE" => 1])
                    ->fetchRow();
            if (!$master) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_NOT_FOUND";
                $this->send_response($response);
                return;
            }
            if (trim($master["VCH_STATUS"]) !== "UNBILLED" || intval($master["CONVERT_ID"]) > 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_ALREADY_BILLED";
                $this->send_response($response);
                return;
            }

            $originalQty = $this->order_item_qty($item);
            $newQty = $originalQty + $addQty;
            $updatedColumns = $this->prorate_order_item_row($item, $newQty, $originalQty);
            $availability = $this->validate_available_order_items(array($updatedColumns));
            if (!$availability["OK"]) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ITEM_UNAVAILABLE";
                $response["RS"] = $availability["ITEMS"];
                $this->send_response($response);
                return;
            }
            $recipeStock = $this->validate_recipe_stock_order_items(array($updatedColumns));
            if (!$recipeStock["OK"]) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INGREDIENT_STOCK_SHORT";
                $response["RS"] = $recipeStock["ITEMS"];
                $this->send_response($response);
                return;
            }

            try {
                $result = $this->increase_order_item_transaction($itemId, $addQty, $auth->getResult());
            } catch (Throwable $e) {
                error_log("RMS order item increase transaction failed: " . $e->getMessage());
                $increaseError = in_array($e->getMessage(), array("ORDER_ITEM_INCREASE_FAILED", "ORDER_SUMMARY_UPDATE_FAILED", "TABLE_SUMMARY_UPDATE_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true)
                        ? $e->getMessage() : "ORDER_ITEM_INCREASE_FAILED";
                $result = array("SUCCESS" => 0, "MASSAGE" => $increaseError, "MESSAGE" => $increaseError, "RS" => array());
            }

            if (intval($result["SUCCESS"]) > 0) {
                $response = is_array($result) ? $result : $response;
            } else {
                $response["MASSAGE"] = $response["MESSAGE"] = isset($result["MESSAGE"]) ? $result["MESSAGE"] : "ORDER_ITEM_INCREASE_FAILED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    private function increase_order_item_transaction($itemId, $addQty, $company = array()) {
        $db = new DbCompanyLoader($this->database);
        $userId = intval($this->userId);
        $updatedOn = time();
        list($operationId, $operationStore) = $this->transaction_operation_context("order_item_increase");
        return RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($itemId, $addQty, $userId, $updatedOn, $company, $operationId, $operationStore) {
            $lock = $pdo->prepare(
                    "SELECT i.*, m.TABLE_ID AS MASTER_TABLE_ID, m.VCH_NO AS MASTER_VCH_NO, m.VCH_STATUS AS MASTER_STATUS,
                            m.CONVERT_ID AS MASTER_CONVERT_ID, m.IS_ACTIVE AS MASTER_ACTIVE, m.UUID AS MASTER_UUID
                     FROM INV_VOUCHER_ITEM_ORDER i
                     INNER JOIN INV_VOUCHER_MASTER_ORDER m ON m.ID = i.MASTER_ID
                     WHERE i.ID = ? AND i.MODULE_TYPE = 'KOT' AND i.IS_ACTIVE = 1
                       AND m.VCH_TYPE = 'KOT' AND m.IS_ACTIVE = 1
                     FOR UPDATE"
            );
            $lock->execute(array(intval($itemId)));
            $item = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$item) {
                return array("SUCCESS" => 0, "MESSAGE" => "ITEM_NOT_FOUND", "RS" => array());
            }
            if (trim($item["MASTER_STATUS"]) !== "UNBILLED" || intval($item["MASTER_CONVERT_ID"]) > 0) {
                return array("SUCCESS" => 0, "MESSAGE" => "ORDER_ALREADY_BILLED", "RS" => array());
            }
            $originalQty = $this->order_item_qty($item);
            $newQty = $originalQty + floatval($addQty);
            if ($originalQty <= 0 || $newQty <= $originalQty) {
                return array("SUCCESS" => 0, "MESSAGE" => "INVALID_ADD_QNTY", "RS" => array());
            }
            $updatedColumns = $this->prorate_order_item_row($item, $newQty, $originalQty);
            $updatedColumns["UPDATE_ON"] = $updatedOn;
            $updatedColumns["UPDATE_BY"] = $userId;
            $up = (new DbCompanySave($this->database))->set_table("INV_VOUCHER_ITEM_ORDER")
                    ->set_columns($updatedColumns)
                    ->update(array("ID" => intval($itemId), "IS_ACTIVE" => 1));
            if (intval($up) <= 0) {
                throw new RuntimeException("ORDER_ITEM_INCREASE_FAILED");
            }
            $updatedMaster = $this->summary_update_order_master(intval($item["MASTER_ID"]), true);
            if (!$this->is_valid_master($updatedMaster)) {
                throw new RuntimeException("ORDER_SUMMARY_UPDATE_FAILED");
            }
            if (!$this->summary_update_table_master(intval($updatedMaster["TABLE_ID"]), true)) {
                throw new RuntimeException("TABLE_SUMMARY_UPDATE_FAILED");
            }
            $company = is_array($company) ? $company : array();
            $companyUuid = isset($company["UUID"]) ? $company["UUID"] : Session::getCompanyUUID();
            $transactionResponse = array(
                "SUCCESS" => intval($updatedMaster["ID"]),
                "MASSAGE" => "TXN_SUCCESS",
                "MESSAGE" => "TXN_SUCCESS",
                "RS" => $updatedMaster,
                "NEW_QNTY" => $newQty,
                "UUID" => isset($updatedMaster["UUID"]) ? $updatedMaster["UUID"] : "",
                "ADD_QNTY" => floatval($addQty),
                "KOT_PRINT_URL" => "/print_action/kot/" . $companyUuid . "/" . rawurlencode(isset($updatedMaster["UUID"]) ? $updatedMaster["UUID"] : ""),
                "PRINT_URL" => "/print_action/kot/" . $companyUuid . "/" . rawurlencode(isset($updatedMaster["UUID"]) ? $updatedMaster["UUID"] : ""),
                "PRINT_DATA" => $this->build_print_data("KOT", $updatedMaster, $company)
            );
            return $this->complete_transaction_operation($pdo, $operationId, $operationStore, $transactionResponse);
        });
    }

    private function order_item_qty($item) {
        $qty = floatval(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : 0);
        if ($qty <= 0) {
            $qty = floatval(isset($item["QNTY"]) ? $item["QNTY"] : 0);
        }
        return $qty;
    }

    private function prorate_order_item_row($item, $newQty, $originalQty) {
        $row = is_array($item) ? $item : array();
        $originalQty = floatval($originalQty);
        $newQty = floatval($newQty);
        $ratio = $originalQty > 0 ? ($newQty / $originalQty) : 0;
        foreach (array("QNTY_BILLED", "QNTY") as $field) {
            if (isset($row[$field])) {
                $row[$field] = $newQty;
            }
        }
        foreach (array(
    "QNTY_CAL", "QNTY_CR", "QNTY_DR", "QNTY_SHIPPED", "QNTY_UNBILLED", "PKGING_QNTY",
    "VAT_AMOUNT", "CGST_AMOUNT", "SGST_AMOUNT", "IGST_AMOUNT", "CESS_VALUE", "CESS_AMOUNT",
    "TOTAL_GST_AMOUNT", "TOTAL_VAT_AMOUNT", "PROFIT_AMOUNT", "TAX_AMOUNT", "MRP_TOTAL",
    "BILLED_AMOUNT", "BILLED_AMOUNT_INCL_TAX", "BILLED_AMOUNT_EXCL_TAX",
    "TOTAL_AMOUNT", "TOTAL_AMOUNT_INCL_TAX", "TOTAL_AMOUNT_EXCL_TAX",
    "TOTAL_TREAD_DISC", "TOTAL_TREAD_DISC_INCL_TAX", "TOTAL_TREAD_DISC_EXCL_TAX",
    "TOTAL_CASH_DISC", "TOTAL_CASH_DISC_INCL_TAX", "TOTAL_CASH_DISC_EXCL_TAX",
    "TOTAL_DISC_AMOUNT", "TOTAL_DISC_AMOUNT_INCL_TAX", "TOTAL_DISC_AMOUNT_EXCL_TAX",
    "ITEM_TOTAL", "ITEM_TOTAL_INCL_TAX", "ITEM_TOTAL_EXCL_TAX",
    "TOTAL_TAX_AMOUNT", "TOTAL_CGST_VALUE", "TOTAL_SGST_VALUE", "TOTAL_IGST_VALUE",
    "TOTAL_STATE_CESS_VALUE", "TOTAL_CESS_AMOUNT", "TOTAL_TAX",
    "COST_TOTAL", "COST_TOTAL_INCL_TAX", "COST_TOTAL_EXCL_TAX",
    "DEBIT", "CREDIT", "BALANCE"
        ) as $field) {
            if (isset($row[$field]) && is_numeric($row[$field])) {
                $row[$field] = round(floatval($row[$field]) * $ratio, 6);
            }
        }
        return $row;
    }

    public function order_items_clear() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $arr = is_array($arr) ? $arr : array();
            $operationResponse = $this->begin_operation("order_items_clear", $arr);
            if (is_array($operationResponse)) {
                $this->send_response($operationResponse);
                return;
            }
            $master_id = isset($arr["MASTER_ID"]) ? intval($arr["MASTER_ID"]) : 0;
            $cancelReason = isset($arr["CANCEL_REASON"]) ? trim($arr["CANCEL_REASON"]) : "";
            $managerPin = isset($arr["MANAGER_PIN"]) ? trim($arr["MANAGER_PIN"]) : "";
            if ($master_id <= 0) {
                $response["MASSAGE"] = "INVALID_MASTER_ID";
                $this->send_response($response);
                return;
            }
            if (!$this->rms_setting_enabled("ALLOW_ITEM_DELETE_AFTER_KOT_SENT")) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ITEM_DELETE_DISABLED";
                $this->send_response($response);
                return;
            }
            if ($cancelReason === "") {
                $response["MASSAGE"] = $response["MESSAGE"] = "CANCEL_REASON_REQUIRED";
                $this->send_response($response);
                return;
            }
            if ($this->manager_pin_required() && !$this->manager_pin_valid($managerPin)) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_MANAGER_PIN";
                $this->send_response($response);
                return;
            }

            try {
                $result = $this->clear_order_items_transaction($master_id, $cancelReason);
            } catch (Throwable $e) {
                error_log("RMS order item clear transaction failed: " . $e->getMessage());
                $clearError = in_array($e->getMessage(), array("ORDER_ITEM_CLEAR_FAILED", "ORDER_SUMMARY_UPDATE_FAILED", "TABLE_SUMMARY_UPDATE_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true)
                        ? $e->getMessage() : "ORDER_ITEM_CLEAR_FAILED";
                $result = array("SUCCESS" => 0, "MASSAGE" => $clearError, "MESSAGE" => $clearError, "RS" => array());
            }
            if (intval($result["SUCCESS"]) > 0) {
                $response = is_array($result) ? $result : $response;
            } else {
                $response["MASSAGE"] = $response["MESSAGE"] = isset($result["MESSAGE"]) ? $result["MESSAGE"] : "ORDER_ITEM_CLEAR_FAILED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    private function clear_order_items_transaction($masterId, $cancelReason) {
        $db = new DbCompanyLoader($this->database);
        $userId = intval($this->userId);
        $cancelledOn = time();
        list($operationId, $operationStore) = $this->transaction_operation_context("order_items_clear");
        return RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($masterId, $cancelReason, $userId, $cancelledOn, $operationId, $operationStore) {
            $lock = $pdo->prepare(
                    "SELECT * FROM INV_VOUCHER_MASTER_ORDER
                     WHERE ID = ? AND VCH_TYPE = 'KOT' AND VCH_STATUS = 'UNBILLED' AND IS_ACTIVE = 1
                     FOR UPDATE"
            );
            $lock->execute(array(intval($masterId)));
            $master = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$master) {
                return array("SUCCESS" => 0, "MESSAGE" => "ORDER_NOT_FOUND_OR_ALREADY_BILLED", "RS" => array());
            }

            $items = $pdo->prepare(
                    "UPDATE INV_VOUCHER_ITEM_ORDER
                     SET UPDATE_ON = ?, UPDATE_BY = ?, CANCEL_REASON = ?, CANCELLED_BY = ?, CANCELLED_ON = ?, IS_ACTIVE = 0
                     WHERE MASTER_ID = ? AND MODULE_TYPE = 'KOT' AND IS_ACTIVE = 1"
            );
            if (!$items->execute(array($cancelledOn, $userId, trim($cancelReason), $userId, $cancelledOn, intval($masterId)))) {
                throw new RuntimeException("ORDER_ITEM_CLEAR_FAILED");
            }
            $cancelledCount = intval($items->rowCount());
            $updatedMaster = $this->summary_update_order_master($masterId, true);
            if (!$this->is_valid_master($updatedMaster)) {
                throw new RuntimeException("ORDER_SUMMARY_UPDATE_FAILED");
            }
            if (!$this->summary_update_table_master(intval($updatedMaster["TABLE_ID"]), true)) {
                throw new RuntimeException("TABLE_SUMMARY_UPDATE_FAILED");
            }
            $transactionResponse = array(
                "SUCCESS" => intval($updatedMaster["ID"]),
                "MASSAGE" => "TXN_SUCCESS",
                "MESSAGE" => "TXN_SUCCESS",
                "RS" => $updatedMaster,
                "CANCELLED_ITEM_COUNT" => $cancelledCount
            );
            return $this->complete_transaction_operation($pdo, $operationId, $operationStore, $transactionResponse);
        });
    }

    public function cancelled_order_items($master_id = 0) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_order_item_columns();
        $masterId = intval($master_id);
        if ($masterId <= 0) {
            $masterId = intval(filter_input(INPUT_GET, "MASTER_ID"));
        }
        if ($masterId <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_MASTER_ID";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(array("ID", "MASTER_ID", "ITEM_NAME", "QNTY_BILLED", "DESCRIPTION", "CANCEL_REASON", "CANCELLED_BY", "CANCELLED_ON", "UPDATE_ON"), "INV_VOUCHER_ITEM_ORDER")
                ->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ? AND CANCEL_REASON <> ?", array($masterId, "KOT", 0, ""))
                ->order("CANCELLED_ON", "DESC")
                ->fetchAll();

        $response["SUCCESS"] = is_array($rows) ? count($rows) : 0;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = is_array($rows) ? $rows : array();
        $this->send_response($response);
    }

    public function order_cancel() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $arr = is_array($arr) ? $arr : array();
            $operationResponse = $this->begin_operation("order_cancel", $arr);
            if (is_array($operationResponse)) {
                $this->send_response($operationResponse);
                return;
            }
            $uuid = isset($arr["UUID"]) ? trim($arr["UUID"]) : "";
            $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
            $cancelReason = isset($arr["CANCEL_REASON"]) ? trim($arr["CANCEL_REASON"]) : "";
            $managerPin = isset($arr["MANAGER_PIN"]) ? trim($arr["MANAGER_PIN"]) : "";

            if ($uuid === "" && $id <= 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_ORDER_ID";
                $this->send_response($response);
                return;
            }
            if ($cancelReason === "") {
                $response["MASSAGE"] = $response["MESSAGE"] = "CANCEL_REASON_REQUIRED";
                $this->send_response($response);
                return;
            }
            if ($this->manager_pin_required() && !$this->manager_pin_valid($managerPin)) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_MANAGER_PIN";
                $this->send_response($response);
                return;
            }

            $this->ensure_order_master_columns();
            $this->ensure_order_item_columns();
            $db_loader = new DbCompanyLoader($this->database);
            $master = $db_loader->select(array(" * "), "INV_VOUCHER_MASTER_ORDER")
                    ->filter("(UUID = ? OR ID = ?) AND VCH_TYPE = ? AND IS_ACTIVE = ?", array($uuid, $id, "KOT", 1))
                    ->fetchRow();

            if (!$master) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_NOT_FOUND";
                $this->send_response($response);
                return;
            }
            if (trim($master["VCH_STATUS"]) !== "UNBILLED" || intval($master["CONVERT_ID"]) > 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = "ORDER_ALREADY_BILLED";
                $this->send_response($response);
                return;
            }

            try {
                $result = $this->cancel_order_transaction(intval($master["ID"]), $cancelReason, $auth->getResult());
            } catch (Throwable $e) {
                error_log("RMS order cancellation transaction failed: " . $e->getMessage());
                $cancelError = in_array($e->getMessage(), array("ORDER_CANCEL_FAILED", "TABLE_SUMMARY_UPDATE_FAILED", "RMS_STATUS_EVENT_WRITE_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true)
                        ? $e->getMessage() : "ORDER_CANCEL_FAILED";
                $result = array("SUCCESS" => 0, "MASSAGE" => $cancelError, "MESSAGE" => $cancelError, "RS" => array());
            }

            if (intval($result["SUCCESS"]) > 0) {
                $response = is_array($result) ? $result : $response;
            } else {
                $response["MASSAGE"] = $response["MESSAGE"] = isset($result["MESSAGE"]) ? $result["MESSAGE"] : "ORDER_CANCEL_FAILED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
        }
        if (intval(isset($response["SUCCESS"]) ? $response["SUCCESS"] : 0) > 0) {
            $this->sendRestaurantWhatsAppAlert($master, "CANCELLED");
        }
        $this->send_response($response);
    }

    private function cancel_order_transaction($masterId, $cancelReason, $company = array()) {
        $db = new DbCompanyLoader($this->database);
        $userId = intval($this->userId);
        $cancelledOn = time();
        list($operationId, $operationStore) = $this->transaction_operation_context("order_cancel");
        return RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($masterId, $cancelReason, $userId, $cancelledOn, $company, $operationId, $operationStore) {
            $lock = $pdo->prepare(
                    "SELECT * FROM INV_VOUCHER_MASTER_ORDER
                     WHERE ID = ? AND VCH_TYPE = 'KOT' AND VCH_STATUS = 'UNBILLED' AND IS_ACTIVE = 1
                     FOR UPDATE"
            );
            $lock->execute(array(intval($masterId)));
            $master = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$master) {
                return array("SUCCESS" => 0, "MESSAGE" => "ORDER_NOT_FOUND_OR_ALREADY_BILLED", "RS" => array());
            }
            if (intval(isset($master["CONVERT_ID"]) ? $master["CONVERT_ID"] : 0) > 0) {
                return array("SUCCESS" => 0, "MESSAGE" => "ORDER_ALREADY_BILLED", "RS" => array());
            }
            $oldStatus = strtoupper(trim(isset($master["VCH_STATUS"]) ? $master["VCH_STATUS"] : "UNBILLED"));
            $masterUpdate = $pdo->prepare(
                    "UPDATE INV_VOUCHER_MASTER_ORDER
                     SET VCH_STATUS = 'CANCELLED', FULFILLMENT_STATUS = 'CANCELLED', FULFILLMENT_STATUS_ON = ?,
                         FULFILLMENT_STATUS_BY = ?, FULFILLMENT_NOTE = ?, CANCEL_REASON = ?, CANCELLED_BY = ?,
                         CANCELLED_ON = ?, STATUS_CHANGE_ON = ?, UPDATE_ON = ?, UPDATE_BY = ?, IS_ACTIVE = 0
                     WHERE ID = ? AND VCH_STATUS = 'UNBILLED' AND IS_ACTIVE = 1"
            );
            if (!$masterUpdate->execute(array(
                $cancelledOn, $userId, trim($cancelReason), trim($cancelReason), $userId,
                $cancelledOn, $cancelledOn, $cancelledOn, $userId, intval($masterId)
            )) || $masterUpdate->rowCount() <= 0) {
                throw new RuntimeException("ORDER_CANCEL_FAILED");
            }

            $itemUpdate = $pdo->prepare(
                    "UPDATE INV_VOUCHER_ITEM_ORDER
                     SET CANCEL_REASON = ?, CANCELLED_BY = ?, CANCELLED_ON = ?, UPDATE_ON = ?, UPDATE_BY = ?, IS_ACTIVE = 0
                     WHERE MASTER_ID = ? AND MODULE_TYPE = 'KOT' AND IS_ACTIVE = 1"
            );
            if (!$itemUpdate->execute(array(
                trim($cancelReason), $userId, $cancelledOn, $cancelledOn, $userId, intval($masterId)
            ))) {
                throw new RuntimeException("ORDER_CANCEL_FAILED");
            }
            if (!$this->summary_update_table_master(intval($master["TABLE_ID"]), true)) {
                throw new RuntimeException("TABLE_SUMMARY_UPDATE_FAILED");
            }
            RmsStatusEvents::recordOrThrow($this->database, "ORDER", intval($masterId), $oldStatus, "CANCELLED", $cancelReason, $pdo);
            $company = is_array($company) ? $company : array();
            $companyUuid = isset($company["UUID"]) ? $company["UUID"] : Session::getCompanyUUID();
            $masterUuid = isset($master["UUID"]) ? $master["UUID"] : "";
            $tableId = intval($master["TABLE_ID"]);
            $transactionResponse = array(
                "SUCCESS" => intval($masterId),
                "MASSAGE" => "TXN_SUCCESS",
                "MESSAGE" => "TXN_SUCCESS",
                "TABLE_ID" => $tableId,
                "UUID" => $masterUuid,
                "CANCELLED_ON" => $cancelledOn,
                "CANCELLATION_PRINT_URL" => "/print_action/kot/" . $companyUuid . "/" . rawurlencode($masterUuid) . "?cancelled=1",
                "PRINT_URL" => "/print_action/kot/" . $companyUuid . "/" . rawurlencode($masterUuid) . "?cancelled=1",
                "RS" => array(
                    "MASTER_ID" => intval($masterId),
                    "TABLE_ID" => $tableId,
                    "CANCEL_REASON" => $cancelReason,
                    "CANCELLED_BY" => $userId,
                    "CANCELLED_ON" => $cancelledOn,
                    "TABLE" => $this->get_table_by_id($tableId)
                )
            );
            return $this->complete_transaction_operation($pdo, $operationId, $operationStore, $transactionResponse);
        });
    }

    private function summary_update_order_master($master_id, $skipSchema = false) {
        if (!$skipSchema) {
            $this->ensure_order_master_columns();
        }
        $db = new DbCompanyLoader($this->database);
        $item_data = $db->select([
                    "COUNT(ID) AS ITEM_COUNT",
                    "IFNULL(SUM(MRP_TOTAL), 0) AS SUM_MRP",
                    "IFNULL(SUM(BILLED_AMOUNT), 0) AS SUM_BILLED_AMOUNT",
                    "IFNULL(SUM(BILLED_AMOUNT_INCL_TAX), 0) AS SUM_BILLED_AMOUNT_INCL_TAX",
                    "IFNULL(SUM(BILLED_AMOUNT_EXCL_TAX), 0) AS SUM_BILLED_AMOUNT_EXCL_TAX",
                    "IFNULL(SUM(TREAD_DISC_AMOUNT), 0) AS SUM_TREAD_DISCOUNT",
                    "IFNULL(SUM(TOTAL_TREAD_DISC_INCL_TAX), 0) AS SUM_TREAD_DISCOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_TREAD_DISC_EXCL_TAX), 0) AS SUM_TREAD_DISCOUNT_EXCL_TAX",
                    "IFNULL(SUM(CASH_DISC_AMOUNT), 0) AS CASH_DISC_AMOUNT",
                    "IFNULL(SUM(TOTAL_CASH_DISC_INCL_TAX), 0) AS CASH_DISC_AMOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_CASH_DISC_EXCL_TAX), 0) AS CASH_DISC_AMOUNT_EXCL_TAX",
                    "IFNULL(SUM(TOTAL_DISC_AMOUNT), 0) AS TOTAL_DISC_AMOUNT",
                    "IFNULL(SUM(ITEM_TOTAL), 0) AS SUM_ITEM_TOTAL",
                    "IFNULL(SUM(TOTAL_AMOUNT_EXCL_TAX), 0) AS TAXABLE_VALUE",
                    "IFNULL(SUM(COALESCE(NULLIF(TOTAL_TAX_AMOUNT, 0), TOTAL_TAX)), 0) AS TAX_AMOUNT",
                    "IFNULL(SUM(TOTAL_AMOUNT), 0) AS TOTAL_AMOUNT",
                    "IFNULL(SUM(COST_TOTAL), 0) AS SUM_COST_TOTAL",
                    "IFNULL(SUM(COST_TOTAL_INCL_TAX), 0) AS SUM_COST_TOTAL_INCL_TAX",
                    "IFNULL(SUM(COST_TOTAL_EXCL_TAX), 0) AS SUM_COST_TOTAL_EXCL_TAX",
                    "IFNULL(AVG(MARGIN_PERCENTAGE), 0) AS MASTER_MARGIN_PERCENTAGE",
                    "IFNULL(SUM(TOTAL_DISC_AMOUNT_INCL_TAX), 0) AS TOTAL_DISC_AMOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_DISC_AMOUNT_EXCL_TAX), 0) AS TOTAL_DISC_AMOUNT_EXCL_TAX",
                    "IFNULL(SUM(PROFIT_AMOUNT), 0) AS SUM_PROFIT_AMOUNT",
                        ], "INV_VOUCHER_ITEM_ORDER")
                ->where(["MASTER_ID" => $master_id, "MODULE_TYPE" => "KOT", "IS_ACTIVE" => 1])
                ->fetchRow();

        // Calculate markup percentage
        $costBase = $item_data["SUM_COST_TOTAL_EXCL_TAX"];
        $profit = $item_data["SUM_PROFIT_AMOUNT"];
        $item_data["MASTER_MARKUP_PERCENTAGE"] = ($costBase > 0) ? round(($profit / $costBase) * 100, 2) : 0;

        $master = $db->select(array("EXTRA_CHARGE", "ADJUSTMENT"), "INV_VOUCHER_MASTER_ORDER")
                ->where(array("ID" => $master_id))
                ->fetchRow();
        if (!$master) {
            throw new RuntimeException("ORDER_NOT_FOUND");
        }
        $extra_charge = $master ? max(0, floatval($master["EXTRA_CHARGE"])) : 0;
        $adjustment = $master ? max(0, floatval($master["ADJUSTMENT"])) : 0;
        // Calculate grand total and round off
        $taxable_value = $item_data["TAXABLE_VALUE"];
        $tax_amount = $item_data["TAX_AMOUNT"];

        $grandTotalRaw = ($taxable_value + $tax_amount + $extra_charge) - $adjustment;
        $roundRule = strtoupper(trim($this->rms_settings()["ROUND_OFF_RULE"]));
        $grandTotalRounded = RmsCalculationService::roundOrderTotal($grandTotalRaw, $roundRule);
        $item_data["VCH_TYPE"] = "KOT";
        $item_data["VCH_GROUP"] = voucherGroup::KOT;
        $item_data["CATEGORY"] = "KOT";
        $item_data["GRAND_TOTAL"] = $grandTotalRounded;
        $item_data["ROUND_OFF"] = $grandTotalRaw - $grandTotalRounded;

        // Update the master record
        $dbX = new DbCompanySave($this->database);
        $updated = $dbX->set_table("INV_VOUCHER_MASTER_ORDER")
                ->set_columns($item_data)
                ->update(["ID" => $master_id]);
        if (intval($updated) <= 0) {
            throw new RuntimeException("ORDER_SUMMARY_UPDATE_FAILED");
        }

        // Fetch and return the updated master record
        $resp = $db->select(["*"], "INV_VOUCHER_MASTER_ORDER")
                ->where(["ID" => $master_id])
                ->fetchRow();
        if (!$resp) {
            throw new RuntimeException("ORDER_SUMMARY_FETCH_FAILED");
        }

        return $resp;
    }

    private function summary_update_table_master($table_id, $skipSchema = false) {
        $table_id = intval($table_id);
        if ($table_id <= 0) {
            return true;
        }
        if (!$skipSchema) {
            $this->ensure_table_booking_columns();
        }
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(["COUNT(ID) AS ID", "IFNULL(SUM(GRAND_TOTAL), 0) AS GRAND_TOTAL", "IFNULL(SUM(GUEST_COUNT), 0) AS GUEST_COUNT"], "INV_VOUCHER_MASTER_ORDER")
                ->filter("(VCH_TYPE = ? OR VCH_TYPE = ?) AND TABLE_ID = ? AND VCH_STATUS = ? AND IS_ACTIVE = ? AND ITEM_COUNT > ?", ["KOT", "SALE", $table_id, "UNBILLED", 1, 0])
                ->fetchRow();
        $table = $db->select(array("STATUS", "CURRENT_SERVICE_START"), "TABLES")->where(array("ID" => $table_id))->fetchRow();
        $priorStatus = $table && isset($table["STATUS"]) ? $this->normalize_table_status($table["STATUS"]) : "";
        $keepServiceStart = in_array($priorStatus, array("OCCUPIED", "CHECK_PRESENTED", "BILL_PRESENTED"), true);
        $serviceStartRaw = $keepServiceStart && isset($table["CURRENT_SERVICE_START"]) ? trim($table["CURRENT_SERVICE_START"]) : "";
        $serviceStart = is_numeric($serviceStartRaw) ? intval($serviceStartRaw) : intval(strtotime($serviceStartRaw));
        if ($serviceStart <= 0) {
            $serviceStart = time();
        }
        $db_save = new DbCompanySave($this->database);
        $updated = 0;
        if ($row && intval($row["ID"]) > 0) {
            $updated = $db_save->set_table("TABLES")->set_columns(array_merge([
                "CURRENT_BILLING_AMOUNT" => $row["GRAND_TOTAL"],
                "CURRENT_GUEST_COUNT" => intval($row["GUEST_COUNT"]),
                "CURRENT_SERVICE_START" => $serviceStart,
                "STATUS" => "OCCUPIED",
                "UPDATE_BY" => $this->userId
                            ], array_diff_key($this->reservation_clear_columns(), array("CURRENT_GUEST_COUNT" => true))))->update(["ID" => $table_id]);
        } else {
            $updated = $db_save->set_table("TABLES")->set_columns(array_merge([
                "CURRENT_BILLING_AMOUNT" => 0.00,
                "CURRENT_ORDER_ID" => "",
                "CURRENT_SERVICE_START" => "",
                "STATUS" => "AVAILABLE",
                "UPDATE_BY" => $this->userId
                            ], $this->reservation_clear_columns()))->update(["ID" => $table_id]);
        }
        return $updated > 0;
    }

    public function get_unbilled_order_by_table($table_id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $this->ensure_order_master_columns();
            $db = new DbCompanyLoader($this->database);
            $orderId = isset($_GET["order_id"]) ? intval($_GET["order_id"]) : 0;
            $orderFilter = "(VCH_TYPE = ? OR VCH_TYPE = ?) AND TABLE_ID = ? AND VCH_STATUS = ? AND IS_ACTIVE = ? AND ITEM_COUNT > ?";
            $orderParams = ["KOT", "SALE", $table_id, "UNBILLED", 1, 0];
            if ($orderId > 0) {
                $orderFilter .= " AND ID = ?";
                $orderParams[] = $orderId;
            }
            $rows = $db->select([" * "], "INV_VOUCHER_MASTER_ORDER")
                    ->filter($orderFilter, $orderParams)
                    ->fetchAll();

            for ($index = 0; $index < count($rows); $index++) {
                $rows[$index]["ITEMS"] = [];
                $items = $db->select([" * "], "INV_VOUCHER_ITEM_ORDER")->where(["MASTER_ID" => $rows[$index]["ID"], "IS_ACTIVE" => 1])->fetchAll();
                if (count($items) > 0) {
                    $rows[$index]["ITEMS"] = $items;
                }
            }

            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    public function table_book() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $arr = is_array($arr) ? $arr : array();
            $operationResponse = $this->begin_operation("table_book", $arr);
            if (is_array($operationResponse)) {
                $this->send_response($operationResponse);
                return;
            }
            $this->ensure_table_booking_columns();
            $table = $this->get_table_by_uuid(isset($arr["TABLE_UUID"]) ? $arr["TABLE_UUID"] : "");
            if (!$table) {
                $response["MASSAGE"] = $response["MESSAGE"] = "TABLE_NOT_FOUND";
                $this->send_response($response);
                return;
            }
            if (trim($table["STATUS"]) !== "AVAILABLE") {
                $response["MASSAGE"] = $response["MESSAGE"] = "TABLE_NOT_AVAILABLE";
                $this->send_response($response);
                return;
            }

            $reservationName = isset($arr["RESERVATION_NAME"]) ? trim($arr["RESERVATION_NAME"]) : "";
            $reservationPhone = isset($arr["RESERVATION_PHONE"]) ? trim($arr["RESERVATION_PHONE"]) : "";
            $reservationNotes = isset($arr["RESERVATION_NOTES"]) ? trim($arr["RESERVATION_NOTES"]) : "";
            $reservationGuests = isset($arr["RESERVATION_GUEST_COUNT"]) ? intval($arr["RESERVATION_GUEST_COUNT"]) : 0;
            $reservationTime = $this->parse_reservation_time(isset($arr["RESERVATION_TIME"]) ? $arr["RESERVATION_TIME"] : "");

            if ($reservationName === "") {
                $response["MASSAGE"] = $response["MESSAGE"] = "CUSTOMER_NAME_REQUIRED";
                $this->send_response($response);
                return;
            }

            if ($reservationGuests <= 0) {
                $reservationGuests = intval(isset($table["SEATING_CAPACITY"]) ? $table["SEATING_CAPACITY"] : 1);
            }

            try {
                $bookingResult = $this->reserve_table_transaction($table, array(
                    "TIME" => $reservationTime,
                    "GUESTS" => $reservationGuests,
                    "NAME" => $reservationName,
                    "PHONE" => $reservationPhone,
                    "NOTES" => $reservationNotes
                ));
                $ok = 1;
            } catch (Throwable $e) {
                error_log("RMS table booking failed: " . $e->getMessage());
                $ok = 0;
                $bookingError = in_array($e->getMessage(), array("TABLE_NOT_FOUND", "TABLE_NOT_AVAILABLE", "TABLE_UPDATE_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true)
                        ? $e->getMessage() : "TABLE_BOOKING_FAILED";
                $response["MASSAGE"] = $response["MESSAGE"] = $bookingError;
            }

            if ($ok > 0) {
                if (isset($bookingResult["OPERATION_RESPONSE"]) && is_array($bookingResult["OPERATION_RESPONSE"])) {
                    $this->send_response($bookingResult["OPERATION_RESPONSE"]);
                    return;
                }
                $response["SUCCESS"] = $table["ID"];
                $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
                $response["RS"] = isset($bookingResult["TABLE"]) ? $bookingResult["TABLE"] : $this->get_table_by_id($table["ID"]);
                $response["RESERVATION_ID"] = intval(isset($bookingResult["RESERVATION_ID"]) ? $bookingResult["RESERVATION_ID"] : 0);
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    public function table_release_booking() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $arr = is_array($arr) ? $arr : array();
            $operationResponse = $this->begin_operation("table_release_booking", $arr);
            if (is_array($operationResponse)) {
                $this->send_response($operationResponse);
                return;
            }
            $this->ensure_table_booking_columns();
            $table = $this->get_table_by_uuid(isset($arr["TABLE_UUID"]) ? $arr["TABLE_UUID"] : "");
            if (!$table) {
                $response["MASSAGE"] = $response["MESSAGE"] = "TABLE_NOT_FOUND";
                $this->send_response($response);
                return;
            }
            if (trim($table["STATUS"]) !== "RESERVED") {
                $response["MASSAGE"] = $response["MESSAGE"] = "TABLE_NOT_RESERVED";
                $this->send_response($response);
                return;
            }

            try {
                $releaseResult = $this->release_table_booking_transaction($table);
                $ok = 1;
            } catch (Throwable $e) {
                error_log("RMS table booking release failed: " . $e->getMessage());
                $ok = 0;
                $releaseError = in_array($e->getMessage(), array("TABLE_NOT_FOUND", "TABLE_NOT_RESERVED", "TABLE_UPDATE_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true)
                        ? $e->getMessage() : "TABLE_RELEASE_FAILED";
                $response["MASSAGE"] = $response["MESSAGE"] = $releaseError;
            }
            if ($ok > 0) {
                if (isset($releaseResult["OPERATION_RESPONSE"]) && is_array($releaseResult["OPERATION_RESPONSE"])) {
                    $this->send_response($releaseResult["OPERATION_RESPONSE"]);
                    return;
                }
                $response["SUCCESS"] = $table["ID"];
                $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
                $response["RS"] = isset($releaseResult["TABLE"]) ? $releaseResult["TABLE"] : $this->get_table_by_id($table["ID"]);
                $response["RESERVATION_ID"] = intval(isset($releaseResult["RESERVATION_ID"]) ? $releaseResult["RESERVATION_ID"] : 0);
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    public function table_mark_cleaned() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $arr = is_array($arr) ? $arr : array();
            $operationResponse = $this->begin_operation("table_mark_cleaned", $arr);
            if (is_array($operationResponse)) {
                $this->send_response($operationResponse);
                return;
            }
            $tableRef = isset($arr["TABLE_UUID"]) && trim($arr["TABLE_UUID"]) !== ""
                    ? trim($arr["TABLE_UUID"])
                    : (isset($arr["TABLE_ID"]) && trim($arr["TABLE_ID"]) !== "" ? trim($arr["TABLE_ID"]) : (isset($arr["ID"]) ? trim($arr["ID"]) : ""));
            $table = $this->get_table_by_uuid($tableRef);
            if (!$table) {
                $response["MASSAGE"] = $response["MESSAGE"] = "TABLE_NOT_FOUND";
                $this->send_response($response);
                return;
            }

            $force = isset($arr["FORCE"]) && (intval($arr["FORCE"]) === 1 || strtolower(trim($arr["FORCE"])) === "true" || strtolower(trim($arr["FORCE"])) === "force");
            $managerPin = isset($arr["MANAGER_PIN"]) ? trim($arr["MANAGER_PIN"]) : "";

            if ($force && !RmsAuthorization::canManage() && !$this->manager_pin_valid($managerPin)) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_MANAGER_PIN";
                $this->send_response($response);
                return;
            }

            $cancelReason = isset($arr["CANCEL_REASON"]) && trim($arr["CANCEL_REASON"]) !== "" ? trim($arr["CANCEL_REASON"]) : "Force cleared table by staff";
            $cleanFailure = null;
            try {
                $cleanResult = $this->mark_table_cleaned_transaction($table["ID"], $force, $cancelReason);
            } catch (Exception $e) {
                $cleanFailure = $e;
            } catch (Throwable $e) {
                $cleanFailure = $e;
            }
            if ($cleanFailure !== null) {
                $errorMessage = $cleanFailure->getMessage();
                error_log("RMS table cleaning failed: " . $errorMessage);
                $cleanError = in_array($errorMessage, array("TABLE_NOT_FOUND", "TABLE_HAS_ACTIVE_ORDER", "TABLE_NOT_IN_CLEANING", "TABLE_UPDATE_FAILED", "ORDER_CANCEL_FAILED", "RMS_STATUS_EVENT_WRITE_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true)
                        ? $errorMessage : "TABLE_CLEANING_FAILED";
                $response["MASSAGE"] = $response["MESSAGE"] = $cleanError;
                if ($cleanError === "TABLE_HAS_ACTIVE_ORDER") {
                    $response["SUB_MESSAGE"] = "Bill or cancel the active order before marking the table clean.";
                    $response["ACTIVE_ORDER"] = array(
                        "TABLE_ID" => intval($table["ID"]),
                        "TABLE_NAME" => $table["TABLE_NAME"],
                        "STATUS" => $table["STATUS"],
                        "BILLING_AMOUNT" => floatval($table["CURRENT_BILLING_AMOUNT"])
                    );
                }
                $this->send_response($response);
                return;
            }
            if (isset($cleanResult["OPERATION_RESPONSE"]) && is_array($cleanResult["OPERATION_RESPONSE"])) {
                $this->send_response($cleanResult["OPERATION_RESPONSE"]);
                return;
            }
            if (intval(isset($cleanResult["SUCCESS"]) ? $cleanResult["SUCCESS"] : 0) > 0) {
                $response["SUCCESS"] = $table["ID"];
                $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
                $response["RS"] = isset($cleanResult["TABLE"]) ? $cleanResult["TABLE"] : $this->get_table_by_id($table["ID"]);
            } elseif (isset($cleanResult["MESSAGE"])) {
                $response["MASSAGE"] = $response["MESSAGE"] = $cleanResult["MESSAGE"];
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    public function table_change() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $arr = is_array($arr) ? $arr : array();
            $operationResponse = $this->begin_operation("table_change", $arr);
            if (is_array($operationResponse)) {
                $this->send_response($operationResponse);
                return;
            }
            $fromTable = $this->get_table_by_uuid(isset($arr["FROM_TABLE_UUID"]) ? $arr["FROM_TABLE_UUID"] : "");
            $toTable = $this->get_table_by_uuid(isset($arr["TO_TABLE_UUID"]) ? $arr["TO_TABLE_UUID"] : "");
            $reason = isset($arr["REASON"]) ? trim($arr["REASON"]) : "";
            if (!RmsAuthorization::canManage() && !$this->manager_pin_valid(isset($arr["MANAGER_PIN"]) ? $arr["MANAGER_PIN"] : "")) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_MANAGER_PIN";
                $this->send_response($response);
                return;
            }

            if (!$fromTable || !$toTable) {
                $response["MASSAGE"] = $response["MESSAGE"] = "TABLE_NOT_FOUND";
                $this->send_response($response);
                return;
            }
            if (intval($fromTable["ID"]) === intval($toTable["ID"])) {
                $response["MASSAGE"] = $response["MESSAGE"] = "SAME_TABLE_SELECTED";
                $this->send_response($response);
                return;
            }
            $fromStatus = $this->normalize_table_status(isset($fromTable["STATUS"]) ? $fromTable["STATUS"] : "");
            $toStatus = $this->normalize_table_status(isset($toTable["STATUS"]) ? $toTable["STATUS"] : "");
            if ($fromStatus !== "OCCUPIED") {
                $response["MASSAGE"] = $response["MESSAGE"] = "SOURCE_TABLE_NOT_OCCUPIED";
                $this->send_response($response);
                return;
            }
            if ($toStatus !== "AVAILABLE") {
                $response["MASSAGE"] = $response["MESSAGE"] = "TARGET_TABLE_NOT_AVAILABLE";
                $this->send_response($response);
                return;
            }

            $db = new DbCompanyLoader($this->database);
            $orders = $db->select(array("ID", "VCH_NO", "GRAND_TOTAL"), "INV_VOUCHER_MASTER_ORDER")
                    ->filter("(VCH_TYPE = ? OR VCH_TYPE = ?) AND TABLE_ID = ? AND VCH_STATUS = ? AND IS_ACTIVE = ? AND ITEM_COUNT > ?", array("KOT", "SALE", $fromTable["ID"], "UNBILLED", 1, 0))
                    ->fetchAll();

            if (!$orders || count($orders) === 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = "NO_ACTIVE_KOT_FOR_TABLE";
                $this->send_response($response);
                return;
            }

            try {
                $moveResult = $this->move_table_orders_transaction($fromTable, $toTable, $orders, $reason, "CHANGE");
            } catch (Throwable $e) {
                error_log("RMS table change failed: " . $e->getMessage());
                $changeError = in_array($e->getMessage(), array("TABLE_STATE_CHANGED", "SOURCE_TABLE_STATE_CHANGED", "TARGET_TABLE_STATE_CHANGED", "ORDER_MOVE_FAILED", "ORDER_ITEM_MOVE_FAILED", "TABLE_SUMMARY_UPDATE_FAILED", "TABLE_CHANGE_LOG_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true)
                        ? $e->getMessage() : "TABLE_CHANGE_FAILED";
                $response["MASSAGE"] = $response["MESSAGE"] = $changeError;
                $this->send_response($response);
                return;
            }
            if (isset($moveResult["OPERATION_RESPONSE"]) && is_array($moveResult["OPERATION_RESPONSE"])) {
                $this->send_response($moveResult["OPERATION_RESPONSE"]);
                return;
            }
            $logId = intval(isset($moveResult["LOG_ID"]) ? $moveResult["LOG_ID"] : 0);

            $response["SUCCESS"] = $toTable["ID"];
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = array("FROM_TABLE" => $this->get_table_by_id($fromTable["ID"]), "TO_TABLE" => $this->get_table_by_id($toTable["ID"]), "LOG_ID" => $logId);
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    public function table_merge() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $arr = is_array($arr) ? $arr : array();
            $operationResponse = $this->begin_operation("table_merge", $arr);
            if (is_array($operationResponse)) {
                $this->send_response($operationResponse);
                return;
            }
            $fromTable = $this->get_table_by_uuid(isset($arr["FROM_TABLE_UUID"]) ? $arr["FROM_TABLE_UUID"] : "");
            $toTable = $this->get_table_by_uuid(isset($arr["TO_TABLE_UUID"]) ? $arr["TO_TABLE_UUID"] : "");
            $reason = isset($arr["REASON"]) ? trim($arr["REASON"]) : "";
            if (!RmsAuthorization::canManage() && !$this->manager_pin_valid(isset($arr["MANAGER_PIN"]) ? $arr["MANAGER_PIN"] : "")) {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_MANAGER_PIN";
                $this->send_response($response);
                return;
            }

            if (!$fromTable || !$toTable) {
                $response["MASSAGE"] = $response["MESSAGE"] = "TABLE_NOT_FOUND";
                $this->send_response($response);
                return;
            }
            if (intval($fromTable["ID"]) === intval($toTable["ID"])) {
                $response["MASSAGE"] = $response["MESSAGE"] = "SAME_TABLE_SELECTED";
                $this->send_response($response);
                return;
            }
            $fromStatus = $this->normalize_table_status(isset($fromTable["STATUS"]) ? $fromTable["STATUS"] : "");
            $toStatus = $this->normalize_table_status(isset($toTable["STATUS"]) ? $toTable["STATUS"] : "");
            if ($fromStatus === "BILL_PRESENTED" || $toStatus === "BILL_PRESENTED") {
                $response["MASSAGE"] = $response["MESSAGE"] = "BILL_PRESENTED_TABLE_CANNOT_BE_MERGED";
                $this->send_response($response);
                return;
            }
            if ($fromStatus !== "OCCUPIED") {
                $response["MASSAGE"] = $response["MESSAGE"] = "SOURCE_TABLE_NOT_OCCUPIED";
                $this->send_response($response);
                return;
            }
            if ($toStatus !== "OCCUPIED") {
                $response["MASSAGE"] = $response["MESSAGE"] = "TARGET_TABLE_MUST_BE_OCCUPIED";
                $this->send_response($response);
                return;
            }

            $db = new DbCompanyLoader($this->database);
            $orders = $db->select(array("ID", "VCH_NO", "GRAND_TOTAL"), "INV_VOUCHER_MASTER_ORDER")
                    ->filter("(VCH_TYPE = ? OR VCH_TYPE = ?) AND TABLE_ID = ? AND VCH_STATUS = ? AND IS_ACTIVE = ? AND ITEM_COUNT > ?", array("KOT", "SALE", $fromTable["ID"], "UNBILLED", 1, 0))
                    ->fetchAll();

            if (!$orders || count($orders) === 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = "NO_ACTIVE_KOT_FOR_TABLE";
                $this->send_response($response);
                return;
            }

            try {
                $moveResult = $this->move_table_orders_transaction($fromTable, $toTable, $orders, $reason, "MERGE");
            } catch (Throwable $e) {
                error_log("RMS table merge failed: " . $e->getMessage());
                $mergeError = in_array($e->getMessage(), array("TABLE_STATE_CHANGED", "SOURCE_TABLE_STATE_CHANGED", "TARGET_TABLE_STATE_CHANGED", "ORDER_MOVE_FAILED", "ORDER_ITEM_MOVE_FAILED", "TABLE_SUMMARY_UPDATE_FAILED", "TABLE_CHANGE_LOG_FAILED", "RMS_OPERATION_RESULT_WRITE_FAILED"), true)
                        ? $e->getMessage() : "TABLE_MERGE_FAILED";
                $response["MASSAGE"] = $response["MESSAGE"] = $mergeError;
                $this->send_response($response);
                return;
            }
            if (isset($moveResult["OPERATION_RESPONSE"]) && is_array($moveResult["OPERATION_RESPONSE"])) {
                $this->send_response($moveResult["OPERATION_RESPONSE"]);
                return;
            }
            $logId = intval(isset($moveResult["LOG_ID"]) ? $moveResult["LOG_ID"] : 0);

            $response["SUCCESS"] = $toTable["ID"];
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = array("FROM_TABLE" => $this->get_table_by_id($fromTable["ID"]), "TO_TABLE" => $this->get_table_by_id($toTable["ID"]), "LOG_ID" => $logId);
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    public function table_change_logs($table_id = 0) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if ($isAuth) {
            $this->ensure_table_change_log_table();
            $db = new DbCompanyLoader($this->database);
            $query = $db->select(array(" * "), tableName::RMS_TABLE_CHANGE_LOGS)
                    ->where(array("IS_ACTIVE" => 1));
            if (intval($table_id) > 0) {
                $query->filter("(FROM_TABLE_ID = ? OR TO_TABLE_ID = ?)", array(intval($table_id), intval($table_id)));
            }
            $rows = $query->order("ID", "DESC")->limit(100)->fetchAll();
            if ($rows && count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    private function get_table_by_uuid($uuid) {
        if (trim($uuid) === "") {
            return NULL;
        }

        $db = new DbCompanyLoader($this->database);
        return $db->select(array(" * "), "TABLES")
                        ->filter("(UUID = ? OR ID = ?) AND IS_ACTIVE = ?", array($uuid, intval($uuid), 1))
                        ->fetchRow();
    }

    private function get_table_by_id($id) {
        $db = new DbCompanyLoader($this->database);
        return $db->select(array(" * "), "TABLES")->where(array("ID" => $id, "IS_ACTIVE" => 1))->fetchRow();
    }

    private function normalize_table_status($status) {
        $status = strtoupper(trim($status));
        return $status === "NEEDS_CLEANING" ? "CLEANING" : $status;
    }

    private function kitchen_statuses() {
        return RmsStatusCatalog::statuses("KITCHEN");
    }

    private function sync_master_kitchen_status_from_items($masterId) {
        $masterId = intval($masterId);
        if ($masterId <= 0) {
            return NULL;
        }
        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();
        $db = new DbCompanyLoader($this->database);
        $items = $db->select(array("ID", "KITCHEN_STATUS"), "INV_VOUCHER_ITEM_ORDER")
                ->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ? AND COALESCE(KITCHEN_STATUS, '') <> ?", array($masterId, "KOT", 1, "CANCELLED"))
                ->fetchAll();
        if (!$items || count($items) === 0) {
            return $db->select(array(" * "), "INV_VOUCHER_MASTER_ORDER")->where(array("ID" => $masterId))->fetchRow();
        }
        $rank = array("SENT_TO_KITCHEN" => 0, "PREPARING" => 1, "READY" => 2, "SERVED" => 3);
        $status = "SENT_TO_KITCHEN";
        $lowest = 99;
        foreach ($items as $item) {
            $itemStatus = strtoupper(trim(isset($item["KITCHEN_STATUS"]) ? $item["KITCHEN_STATUS"] : ""));
            if (!isset($rank[$itemStatus])) {
                $itemStatus = "SENT_TO_KITCHEN";
            }
            if ($rank[$itemStatus] < $lowest) {
                $lowest = $rank[$itemStatus];
                $status = $itemStatus;
            }
        }
        $now = time();
        $dbSave = new DbCompanySave($this->database);
        $dbSave->set_table("INV_VOUCHER_MASTER_ORDER")
                ->set_columns(array(
                    "KITCHEN_STATUS" => $status,
                    "KITCHEN_STATUS_ON" => $now,
                    "KITCHEN_STATUS_BY" => $this->userId,
                    "UPDATE_ON" => $now,
                    "UPDATE_BY" => $this->userId
                ))
                ->update(array("ID" => $masterId));
        return $db->select(array(" * "), "INV_VOUCHER_MASTER_ORDER")->where(array("ID" => $masterId))->fetchRow();
    }

    private function table_has_active_kot($tableId) {
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(array("COUNT(ID) AS TOTAL"), "INV_VOUCHER_MASTER_ORDER")
                ->filter("(VCH_TYPE = ? OR VCH_TYPE = ?) AND TABLE_ID = ? AND VCH_STATUS = ? AND IS_ACTIVE = ? AND ITEM_COUNT > ?", array("KOT", "SALE", $tableId, "UNBILLED", 1, 0))
                ->fetchRow();
        return $row && intval($row["TOTAL"]) > 0;
    }

    private function reserve_table_transaction($table, $reservation) {
        $tableId = intval(isset($table["ID"]) ? $table["ID"] : 0);
        if ($tableId <= 0) {
            throw new RuntimeException("TABLE_NOT_FOUND");
        }

        $reservation = is_array($reservation) ? $reservation : array();
        $db = new DbCompanyLoader($this->database);
        $result = array("TABLE" => array(), "RESERVATION_ID" => 0);
        list($operationId, $operationStore) = $this->transaction_operation_context("table_book");
        RmsTransaction::run($db->pdo(), function ($pdo) use (&$result, $tableId, $table, $reservation, $operationId, $operationStore) {
            $lock = $pdo->prepare("SELECT ID, UUID, STATUS FROM TABLES WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
            $lock->execute(array($tableId));
            $lockedTable = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$lockedTable) {
                throw new RuntimeException("TABLE_NOT_FOUND");
            }
            if ($this->normalize_table_status($lockedTable["STATUS"]) !== "AVAILABLE") {
                throw new RuntimeException("TABLE_NOT_AVAILABLE");
            }

            $now = time();
            $update = $pdo->prepare(
                    "UPDATE TABLES SET STATUS = 'RESERVED', CURRENT_SERVICE_START = ?, CURRENT_GUEST_COUNT = ?, CURRENT_ORDER_ID = '', CURRENT_BILLING_AMOUNT = 0.00, SERVICE_NOTES = ?, RESERVATION_NAME = ?, RESERVATION_PHONE = ?, RESERVATION_TIME = ?, RESERVATION_GUEST_COUNT = ?, RESERVATION_NOTES = ?, RESERVATION_CREATE_ON = ?, RESERVATION_CREATE_BY = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND IS_ACTIVE = 1"
            );
            $update->execute(array(
                intval(isset($reservation["TIME"]) ? $reservation["TIME"] : $now),
                max(1, intval(isset($reservation["GUESTS"]) ? $reservation["GUESTS"] : 1)),
                trim(strval(isset($reservation["NOTES"]) ? $reservation["NOTES"] : "")),
                trim(strval(isset($reservation["NAME"]) ? $reservation["NAME"] : "")),
                trim(strval(isset($reservation["PHONE"]) ? $reservation["PHONE"] : "")),
                intval(isset($reservation["TIME"]) ? $reservation["TIME"] : $now),
                max(1, intval(isset($reservation["GUESTS"]) ? $reservation["GUESTS"] : 1)),
                trim(strval(isset($reservation["NOTES"]) ? $reservation["NOTES"] : "")),
                $now,
                $this->userId,
                $now,
                $this->userId,
                $tableId
            ));
            if ($update->rowCount() < 1) {
                throw new RuntimeException("TABLE_UPDATE_FAILED");
            }

            $result["RESERVATION_ID"] = RmsReservationStore::create($this->database, array(
                "ID" => $tableId,
                "UUID" => isset($lockedTable["UUID"]) ? $lockedTable["UUID"] : (isset($table["UUID"]) ? $table["UUID"] : "")
            ), array_merge($reservation, array("USER_ID" => $this->userId)), $pdo);
            $result["TABLE"] = $this->get_table_by_id($tableId);
            if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                $operationResponse = array(
                    "SUCCESS" => $tableId,
                    "MASSAGE" => "TXN_SUCCESS",
                    "MESSAGE" => "TXN_SUCCESS",
                    "RS" => $result["TABLE"],
                    "RESERVATION_ID" => intval($result["RESERVATION_ID"])
                );
                $this->complete_transaction_operation($pdo, $operationId, $operationStore, $operationResponse);
                $result["OPERATION_RESPONSE"] = $operationResponse;
            }
        });
        return $result;
    }

    private function release_table_booking_transaction($table) {
        $tableId = intval(isset($table["ID"]) ? $table["ID"] : 0);
        if ($tableId <= 0) {
            throw new RuntimeException("TABLE_NOT_FOUND");
        }

        $db = new DbCompanyLoader($this->database);
        $result = array("TABLE" => array(), "RESERVATION_ID" => 0);
        list($operationId, $operationStore) = $this->transaction_operation_context("table_release_booking");
        RmsTransaction::run($db->pdo(), function ($pdo) use (&$result, $tableId, $operationId, $operationStore) {
            $lock = $pdo->prepare("SELECT ID, STATUS FROM TABLES WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
            $lock->execute(array($tableId));
            $lockedTable = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$lockedTable) {
                throw new RuntimeException("TABLE_NOT_FOUND");
            }
            if ($this->normalize_table_status($lockedTable["STATUS"]) !== "RESERVED") {
                throw new RuntimeException("TABLE_NOT_RESERVED");
            }

            $now = time();
            $update = $pdo->prepare(
                    "UPDATE TABLES SET STATUS = 'AVAILABLE', CURRENT_ORDER_ID = '', CURRENT_BILLING_AMOUNT = 0.00, CURRENT_SERVICE_START = '', CURRENT_GUEST_COUNT = 0, SERVICE_NOTES = '', RESERVATION_NAME = '', RESERVATION_PHONE = '', RESERVATION_TIME = 0, RESERVATION_GUEST_COUNT = 0, RESERVATION_NOTES = '', RESERVATION_CREATE_ON = 0, RESERVATION_CREATE_BY = 0, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND IS_ACTIVE = 1"
            );
            $update->execute(array($now, $this->userId, $tableId));
            if ($update->rowCount() < 1) {
                throw new RuntimeException("TABLE_UPDATE_FAILED");
            }
            $result["RESERVATION_ID"] = RmsReservationStore::cancelLatest($this->database, $tableId, $this->userId, "Reservation released by staff", $pdo);
            $result["TABLE"] = $this->get_table_by_id($tableId);
            if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                $operationResponse = array(
                    "SUCCESS" => $tableId,
                    "MASSAGE" => "TXN_SUCCESS",
                    "MESSAGE" => "TXN_SUCCESS",
                    "RS" => $result["TABLE"],
                    "RESERVATION_ID" => intval($result["RESERVATION_ID"])
                );
                $this->complete_transaction_operation($pdo, $operationId, $operationStore, $operationResponse);
                $result["OPERATION_RESPONSE"] = $operationResponse;
            }
        });
        return $result;
    }

    private function mark_table_cleaned_transaction($tableId, $force, $cancelReason) {
        $this->ensure_table_booking_columns();
        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();
        $tableId = intval($tableId);
        $force = $force ? true : false;
        $cancelReason = trim(strval($cancelReason));
        $db = new DbCompanyLoader($this->database);
        $result = array("SUCCESS" => 0, "TABLE" => array());
        list($operationId, $operationStore) = $this->transaction_operation_context("table_mark_cleaned");

        RmsTransaction::run($db->pdo(), function ($pdo) use (&$result, $tableId, $force, $cancelReason, $operationId, $operationStore) {
            $lock = $pdo->prepare("SELECT * FROM TABLES WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
            $lock->execute(array($tableId));
            $lockedTable = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$lockedTable) {
                throw new RuntimeException("TABLE_NOT_FOUND");
            }

            // Match the unbilled-order list for normal cleaning. Forced clearing still includes empty orders.
            $itemFilter = $force ? "" : " AND ITEM_COUNT > 0";
            $ordersLock = $pdo->prepare(
                    "SELECT ID FROM INV_VOUCHER_MASTER_ORDER
                     WHERE (VCH_TYPE = ? OR VCH_TYPE = ?) AND TABLE_ID = ? AND VCH_STATUS = ? AND IS_ACTIVE = 1" . $itemFilter . "
                     ORDER BY ID ASC FOR UPDATE"
            );
            $ordersLock->execute(array("KOT", "SALE", $tableId, "UNBILLED"));
            $activeOrders = $ordersLock->fetchAll(PDO::FETCH_ASSOC);
            $activeOrders = is_array($activeOrders) ? $activeOrders : array();
            $status = $this->normalize_table_status(isset($lockedTable["STATUS"]) ? $lockedTable["STATUS"] : "");
            if (count($activeOrders) > 0 || $status === "BILL_PRESENTED") {
                if (!$force) {
                    throw new RuntimeException("TABLE_HAS_ACTIVE_ORDER");
                }
                $now = time();
                foreach ($activeOrders as $order) {
                    $orderId = intval(isset($order["ID"]) ? $order["ID"] : 0);
                    $masterUpdate = $pdo->prepare(
                            "UPDATE INV_VOUCHER_MASTER_ORDER
                             SET VCH_STATUS = 'CANCELLED', FULFILLMENT_STATUS = 'CANCELLED',
                                 FULFILLMENT_STATUS_ON = ?, FULFILLMENT_STATUS_BY = ?, FULFILLMENT_NOTE = ?,
                                 CANCEL_REASON = ?, CANCELLED_BY = ?, CANCELLED_ON = ?, STATUS_CHANGE_ON = ?,
                                 UPDATE_ON = ?, UPDATE_BY = ?, IS_ACTIVE = 0
                             WHERE ID = ? AND IS_ACTIVE = 1"
                    );
                    $masterUpdate->execute(array($now, $this->userId, $cancelReason, $cancelReason, $this->userId, $now, $now, $now, $this->userId, $orderId));
                    if ($masterUpdate->rowCount() <= 0) {
                        throw new RuntimeException("ORDER_CANCEL_FAILED");
                    }
                    $itemUpdate = $pdo->prepare(
                            "UPDATE INV_VOUCHER_ITEM_ORDER
                             SET CANCEL_REASON = ?, CANCELLED_BY = ?, CANCELLED_ON = ?, UPDATE_ON = ?, UPDATE_BY = ?, IS_ACTIVE = 0
                             WHERE MASTER_ID = ? AND MODULE_TYPE = 'KOT' AND IS_ACTIVE = 1"
                    );
                    $itemUpdate->execute(array($cancelReason, $this->userId, $now, $now, $this->userId, $orderId));
                    RmsStatusEvents::recordOrThrow($this->database, "ORDER", $orderId, "UNBILLED", "CANCELLED", $cancelReason, $pdo);
                }
            }

            if (!$force && !in_array($status, array("CLEANING", "NEEDS_CLEANING"), true)) {
                throw new RuntimeException("TABLE_NOT_IN_CLEANING");
            }

            $columns = array_merge(array(
                "STATUS" => "AVAILABLE",
                "CURRENT_ORDER_ID" => "",
                "CURRENT_BILLING_AMOUNT" => 0.00,
                "CURRENT_SERVICE_START" => "",
                "UPDATE_BY" => $this->userId,
                "UPDATE_ON" => time()
            ), $this->reservation_clear_columns());
            $save = new DbCompanySave($this->database);
            $updated = $save->set_table("TABLES")->set_columns($columns)->update(array("ID" => $tableId, "IS_ACTIVE" => 1));
            if ($updated <= 0) {
                throw new RuntimeException("TABLE_UPDATE_FAILED");
            }
            RmsReservationStore::cancelLatest($this->database, $tableId, $this->userId, $force ? $cancelReason : "Table marked clean", $pdo);
            $result["SUCCESS"] = $tableId;
            $result["TABLE"] = $this->get_table_by_id($tableId);
            if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                $operationResponse = array(
                    "SUCCESS" => $tableId,
                    "MASSAGE" => "TXN_SUCCESS",
                    "MESSAGE" => "TXN_SUCCESS",
                    "RS" => $result["TABLE"]
                );
                $this->complete_transaction_operation($pdo, $operationId, $operationStore, $operationResponse);
                $result["OPERATION_RESPONSE"] = $operationResponse;
            }
        });
        return $result;
    }

    private function make_table_available($tableId) {
        $this->ensure_table_booking_columns();
        $db = new DbCompanySave($this->database);
        $updated = $db->set_table("TABLES")
                        ->set_columns(array_merge(array(
                            "STATUS" => "AVAILABLE",
                            "CURRENT_ORDER_ID" => "",
                            "CURRENT_BILLING_AMOUNT" => 0.00,
                            "CURRENT_SERVICE_START" => "",
                            "UPDATE_BY" => $this->userId
                                        ), $this->reservation_clear_columns()))
                        ->update(array("ID" => $tableId));
        if ($updated > 0) {
            RmsReservationStore::cancelLatest($this->database, intval($tableId), $this->userId, "Table released or marked clean");
        }
        return $updated;
    }

    private function ensure_table_booking_columns() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function parse_reservation_time($value) {
        $time = strtotime(str_replace("T", " ", trim($value)));
        return $time > 0 ? $time : time();
    }

    private function ensure_order_master_columns() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function ensure_order_item_columns() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function ensure_sale_master_columns() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function reservation_clear_columns() {
        return array(
            "CURRENT_GUEST_COUNT" => 0,
            "SERVICE_NOTES" => "",
            "RESERVATION_NAME" => "",
            "RESERVATION_PHONE" => "",
            "RESERVATION_TIME" => 0,
            "RESERVATION_GUEST_COUNT" => 0,
            "RESERVATION_NOTES" => "",
            "RESERVATION_CREATE_ON" => 0,
            "RESERVATION_CREATE_BY" => 0
        );
    }

    private function ensure_table_change_log_table() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function ensure_print_audit_table() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function ensure_customer_feedback_table() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function ensure_public_order_request_table() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function ensure_item_availability_table() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function ensure_recipe_tables() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function recipe_inventory_row($pdo, $pricingId) {
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::V_INVENTORY_MASTER . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1");
        $stmt->execute(array(intval($pricingId)));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : null;
    }

    private function recipe_stock_row($pdo, $pricingId, $godownId = 0) {
        $row = $this->recipe_inventory_row($pdo, $pricingId);
        if ($row && intval($godownId) > 0) {
            $stmt = $pdo->prepare("SELECT * FROM " . tableName::V_INVENTORY_MASTER . " WHERE INV_ID = ? AND GODOWN_ID = ? AND IS_ACTIVE = 1 LIMIT 1");
            $stmt->execute(array(intval($row["INV_ID"]), intval($godownId)));
            $godownRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($godownRow) {
                return $godownRow;
            }
        }
        return $row;
    }

    private function recipe_available_qty($row) {
        if (!$row) {
            return 0;
        }
        if (isset($row["AVAILABLE_STOCK"])) {
            return floatval($row["AVAILABLE_STOCK"]);
        }
        return max(0, floatval(isset($row["CLOSING_STOCK"]) ? $row["CLOSING_STOCK"] : 0) - floatval(isset($row["QC_HOLD_STOCK"]) ? $row["QC_HOLD_STOCK"] : 0));
    }

    private function next_recipe_version_no($pdo, $parentId) {
        $stmt = $pdo->prepare("SELECT MAX(VERSION_NO) AS VERSION_NO FROM " . tableName::T_PRODUCTION_BOM_MASTER . " WHERE (BOM_PARENT_ID = ? OR ID = ?) AND IS_ACTIVE = 1");
        $stmt->execute(array(intval($parentId), intval($parentId)));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return intval(isset($row["VERSION_NO"]) ? $row["VERSION_NO"] : 0) + 1;
    }

    private function active_recipe_for_pricing($pricingId, $checkSchema = true) {
        if ($checkSchema) {
            $this->ensure_recipe_tables();
        }
        $db = new DbCompanyLoader($this->database);
        $today = strtotime(date("Y-m-d"));
        return $db->select(array(" * "), tableName::T_PRODUCTION_BOM_MASTER)
                        ->where(array("FINISHED_PRICING_ID" => intval($pricingId), "STATUS" => "ACTIVE", "IS_CURRENT" => 1, "IS_ACTIVE" => 1))
                        ->filter(" (EFFECTIVE_FROM <= ? OR EFFECTIVE_FROM = 0) AND (EFFECTIVE_TO >= ? OR EFFECTIVE_TO = 0) ", array($today, $today))
                        ->order("VERSION_NO", "DESC")
                        ->fetchRow();
    }

    private function recipe_stock_status_for_pricing($pricingId, $menuQty, $checkSchema = true) {
        $recipe = $this->active_recipe_for_pricing($pricingId, $checkSchema);
        if (!$recipe) {
            return array("OK" => true, "SHORTAGES" => array(), "HAS_RECIPE" => false);
        }
        $db = new DbCompanyLoader($this->database);
        $items = $db->select(array(" * "), tableName::T_PRODUCTION_BOM_ITEMS)
                ->where(array("BOM_ID" => intval($recipe["ID"]), "IS_ACTIVE" => 1))
                ->order("SL_NO", "ASC")
                ->fetchAll();
        $items = is_array($items) ? $items : array();
        $scale = floatval($menuQty) / max(floatval($recipe["STANDARD_QNTY"]), 0.000001);
        $shortages = array();
        $pdo = new DbCompanyLoader($this->database);
        foreach ($items as $item) {
            $required = round(floatval($item["TOTAL_REQUIRED_QNTY"]) * $scale, 6);
            if ($required <= 0) {
                continue;
            }
            $stock = $this->recipe_stock_row($pdo, intval($item["RAW_PRICING_ID"]), intval($item["GODOWN_ID"]));
            $available = $this->recipe_available_qty($stock);
            if ($available < $required) {
                $shortages[] = array(
                    "RAW_PRICING_ID" => intval($item["RAW_PRICING_ID"]),
                    "RAW_ITEM_ID" => intval($item["RAW_ITEM_ID"]),
                    "RAW_ITEM_NAME" => $item["RAW_ITEM_NAME"],
                    "REQUIRED_QNTY" => $required,
                    "AVAILABLE_QNTY" => round($available, 6),
                    "SHORTAGE_QNTY" => round($required - $available, 6),
                    "UNIT" => $item["RAW_UNIT"],
                    "FINISHED_PRICING_ID" => intval($pricingId),
                    "FINISHED_ITEM_NAME" => $recipe["FINISHED_ITEM_NAME"]
                );
            }
        }
        return array("OK" => count($shortages) === 0, "SHORTAGES" => $shortages, "HAS_RECIPE" => true);
    }

    private function validate_recipe_stock_order_items($items) {
        $items = is_array($items) ? $items : array();
        $menuQty = array();
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $pricingId = intval(isset($item["PRICING_ID"]) ? $item["PRICING_ID"] : 0);
            if ($pricingId <= 0) {
                continue;
            }
            $submittedQty = floatval(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : (isset($item["QNTY"]) ? $item["QNTY"] : 0));
            $deltaQty = $submittedQty;
            $itemId = intval(isset($item["ID"]) ? $item["ID"] : 0);
            if ($itemId > 0) {
                $db = new DbCompanyLoader($this->database);
                $existing = $db->select(array("QNTY_BILLED"), tableName::INV_VOUCHER_ITEM_ORDER)->where(array("ID" => $itemId, "IS_ACTIVE" => 1))->fetchRow();
                $existingQty = $existing ? floatval(isset($existing["QNTY_BILLED"]) ? $existing["QNTY_BILLED"] : 0) : 0;
                $deltaQty = max(0, $submittedQty - $existingQty);
            }
            if ($deltaQty <= 0) {
                continue;
            }
            if (!isset($menuQty[$pricingId])) {
                $menuQty[$pricingId] = 0;
            }
            $menuQty[$pricingId] += $deltaQty;
        }

        $shortages = array();
        foreach ($menuQty as $pricingId => $qty) {
            $status = $this->recipe_stock_status_for_pricing($pricingId, $qty);
            if (!$status["OK"]) {
                $shortages = array_merge($shortages, $status["SHORTAGES"]);
            }
        }
        return array("OK" => count($shortages) === 0, "ITEMS" => $shortages);
    }

    private function item_availability_map($checkSchema = true) {
        if ($checkSchema) {
            $this->ensure_item_availability_table();
        }
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(array("ID", "ITEM_ID", "PRICING_ID", "STATUS", "REASON"), tableName::RMS_ITEM_AVAILABILITY)
                ->where(array("IS_ACTIVE" => 1))
                ->fetchAll();
        $map = array();
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $map[intval($row["PRICING_ID"])] = $row;
            }
        }
        return $map;
    }

    private function is_item_available($pricingId, $itemId = 0) {
        $pricingId = intval($pricingId);
        if ($pricingId <= 0) {
            return true;
        }
        $map = $this->item_availability_map();
        if (!isset($map[$pricingId])) {
            return true;
        }
        return strtoupper(trim(isset($map[$pricingId]["STATUS"]) ? $map[$pricingId]["STATUS"] : "AVAILABLE")) !== "UNAVAILABLE";
    }

    private function item_unavailable_reason($pricingId) {
        $map = $this->item_availability_map();
        $pricingId = intval($pricingId);
        return isset($map[$pricingId]["REASON"]) ? trim($map[$pricingId]["REASON"]) : "";
    }

    private function validate_available_order_items($items) {
        $items = is_array($items) ? $items : array();
        $map = $this->item_availability_map();
        $unavailable = array();
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $pricingId = intval(isset($item["PRICING_ID"]) ? $item["PRICING_ID"] : 0);
            if ($pricingId <= 0 || !isset($map[$pricingId])) {
                continue;
            }
            $status = strtoupper(trim(isset($map[$pricingId]["STATUS"]) ? $map[$pricingId]["STATUS"] : "AVAILABLE"));
            if ($status === "UNAVAILABLE") {
                $itemId = intval(isset($item["ID"]) ? $item["ID"] : 0);
                if ($itemId > 0) {
                    $db = new DbCompanyLoader($this->database);
                    $existing = $db->select(array("QNTY_BILLED"), tableName::INV_VOUCHER_ITEM_ORDER)->where(array("ID" => $itemId, "IS_ACTIVE" => 1))->fetchRow();
                    $existingQty = $existing ? floatval(isset($existing["QNTY_BILLED"]) ? $existing["QNTY_BILLED"] : 0) : 0;
                    $submittedQty = floatval(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : (isset($item["QNTY"]) ? $item["QNTY"] : 0));
                    if ($submittedQty <= $existingQty) {
                        continue;
                    }
                }
                $unavailable[] = array(
                    "PRICING_ID" => $pricingId,
                    "ITEM_ID" => intval(isset($item["ITEM_ID"]) ? $item["ITEM_ID"] : (isset($map[$pricingId]["ITEM_ID"]) ? $map[$pricingId]["ITEM_ID"] : 0)),
                    "ITEM_NAME" => isset($item["ITEM_NAME"]) ? $item["ITEM_NAME"] : "",
                    "REASON" => isset($map[$pricingId]["REASON"]) ? $map[$pricingId]["REASON"] : ""
                );
            }
        }
        return array("OK" => count($unavailable) === 0, "ITEMS" => $unavailable);
    }

    private function public_order_request_row($row) {
        if (!is_array($row)) {
            return array();
        }
        $items = json_decode(isset($row["ITEMS_JSON"]) ? $row["ITEMS_JSON"] : "[]", true);
        $requestType = strtoupper(trim(isset($row["REQUEST_TYPE"]) ? $row["REQUEST_TYPE"] : "ORDER"));
        $requestLabels = array(
            "ORDER" => "Order",
            "CALL_WAITER" => "Call Waiter",
            "BILL_REQUEST" => "Bill Request",
            "FEEDBACK" => "Feedback"
        );
        $requestPrefixes = array(
            "ORDER" => "QR",
            "CALL_WAITER" => "CW",
            "BILL_REQUEST" => "BR",
            "FEEDBACK" => "FB"
        );
        if (!isset($requestLabels[$requestType])) {
            $requestType = "ORDER";
        }
        $row["REQUEST_TYPE"] = $requestType;
        $row["SESSION_KEY"] = isset($row["SESSION_KEY"]) ? $row["SESSION_KEY"] : "";
        $row["REQUEST_TYPE_LABEL"] = $requestLabels[$requestType];
        $row["ITEMS"] = is_array($items) ? $items : array();
        $row["TOKEN_NO"] = $requestPrefixes[$requestType] . "-" . str_pad(strval(intval(isset($row["ID"]) ? $row["ID"] : 0)), 4, "0", STR_PAD_LEFT);
        return $row;
    }

    private function public_order_clean_session_key($value) {
        $value = trim(strval($value));
        $value = preg_replace('/[^A-Za-z0-9_\-:.]/', '', $value);
        return substr($value, 0, 80);
    }

    private function public_rate_limit_response($scope, $companyUuid, $tableUuid, $limit, $sessionKey = "") {
        $ip = isset($_SERVER["REMOTE_ADDR"]) ? trim(strval($_SERVER["REMOTE_ADDR"])) : "";
        $userAgent = isset($_SERVER["HTTP_USER_AGENT"]) ? trim(strval($_SERVER["HTTP_USER_AGENT"])) : "";
        $key = trim(strval($companyUuid)) . "|" . trim(strval($tableUuid)) . "|" . hash("sha256", trim(strval($sessionKey))) . "|" . $ip . "|" . hash("sha256", $userAgent);
        $rate = RmsRateLimiter::allow($this->database, $scope, $key, intval($limit), 60);
        if (isset($rate["OK"]) && !$rate["OK"]) {
            $errorCode = isset($rate["ERROR_CODE"]) && trim(strval($rate["ERROR_CODE"])) !== ""
                    ? trim(strval($rate["ERROR_CODE"]))
                    : "PUBLIC_RATE_LIMITED";
            $message = $errorCode === "PUBLIC_RATE_LIMITED" ? "PUBLIC_RATE_LIMITED" : "PUBLIC_RATE_LIMIT_UNAVAILABLE";
            return array(
                "SUCCESS" => 0,
                "MASSAGE" => $message,
                "MESSAGE" => $message,
                "ERROR_CODE" => $errorCode,
                "RETRY_AFTER" => intval(isset($rate["RETRY_AFTER"]) ? $rate["RETRY_AFTER"] : 60),
                "RS" => array()
            );
        }
        return null;
    }

    private function public_order_session_key($db, $table) {
        $tableId = intval(isset($table["ID"]) ? $table["ID"] : 0);
        if ($tableId <= 0) {
            return "day-" . date("Ymd");
        }
        $status = strtoupper(trim(isset($table["STATUS"]) ? $table["STATUS"] : ""));
        $serviceStartRaw = isset($table["CURRENT_SERVICE_START"]) ? trim($table["CURRENT_SERVICE_START"]) : "";
        $serviceStart = is_numeric($serviceStartRaw) ? intval($serviceStartRaw) : intval(strtotime($serviceStartRaw));
        if (in_array($status, array("OCCUPIED", "CHECK_PRESENTED", "BILL_PRESENTED", "CLEANING"), true) && $serviceStart > 0) {
            return "svc-" . $tableId . "-" . $serviceStart;
        }
        $openKot = $db->select(array("ID", "LONGDATE", "CREATE_ON"), tableName::INV_VOUCHER_MASTER_ORDER)
                ->where(array("TABLE_ID" => $tableId, "VCH_TYPE" => "KOT", "VCH_STATUS" => "UNBILLED", "IS_ACTIVE" => 1))
                ->order("ID", "DESC")
                ->fetchRow();
        if ($openKot) {
            return "kot-" . intval($openKot["ID"]);
        }
        $updatedOn = isset($table["UPDATE_ON"]) ? $table["UPDATE_ON"] : "";
        $updatedAt = is_numeric($updatedOn) ? intval($updatedOn) : intval(strtotime($updatedOn));
        if (in_array($status, array("OCCUPIED", "CHECK_PRESENTED", "BILL_PRESENTED", "CLEANING"), true) && $updatedAt > 0) {
            return "table-" . $tableId . "-" . $updatedAt;
        }
        return "day-" . date("Ymd") . "-table-" . $tableId;
    }

    private function public_order_duplicate_request($db, $tableId, $requestType, $items, $notes = "", $sessionKey = "") {
        $tableId = intval($tableId);
        $requestType = strtoupper(trim($requestType));
        if ($tableId <= 0 || $requestType === "") {
            return null;
        }
        $windowSeconds = in_array($requestType, array("CALL_WAITER", "BILL_REQUEST"), true) ? 300 : 60;
        $filter = "IS_ACTIVE = ? AND TABLE_ID = ? AND REQUEST_TYPE = ? AND STATUS = ? AND CREATE_ON >= ?";
        $params = array(1, $tableId, $requestType, "PENDING", time() - $windowSeconds);
        $sessionKey = $this->public_order_clean_session_key($sessionKey);
        if ($sessionKey !== "") {
            $filter .= " AND SESSION_KEY = ?";
            $params[] = $sessionKey;
        }
        $rows = $db->select(array(" * "), tableName::RMS_PUBLIC_ORDER_REQUESTS)
                ->filter($filter, $params)
                ->order("ID", "DESC")
                ->fetchAll();
        $rows = is_array($rows) ? $rows : array();
        if (in_array($requestType, array("CALL_WAITER", "BILL_REQUEST"), true)) {
            return count($rows) > 0 ? $rows[0] : null;
        }
        $submittedSignature = $requestType === "ORDER" ? $this->public_order_items_signature($items) : $this->public_order_normalized_text($notes);
        foreach ($rows as $row) {
            if ($requestType === "ORDER") {
                $existingItems = json_decode(isset($row["ITEMS_JSON"]) ? $row["ITEMS_JSON"] : "[]", true);
                $existingItems = is_array($existingItems) ? $existingItems : array();
                if ($this->public_order_items_signature($existingItems) === $submittedSignature) {
                    return $row;
                }
            } elseif ($this->public_order_normalized_text(isset($row["NOTES"]) ? $row["NOTES"] : "") === $submittedSignature) {
                return $row;
            }
        }
        return null;
    }

    private function public_order_items_signature($items) {
        $items = is_array($items) ? $items : array();
        $map = array();
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $pricingId = intval(isset($item["PRICING_ID"]) ? $item["PRICING_ID"] : 0);
            $qty = round(floatval(isset($item["QNTY"]) ? $item["QNTY"] : (isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : 0)), 4);
            if ($pricingId <= 0 || $qty <= 0) {
                continue;
            }
            $description = $this->public_order_normalized_text(isset($item["DESCRIPTION"]) ? $item["DESCRIPTION"] : "");
            $key = $pricingId . "|" . $description;
            if (!isset($map[$key])) {
                $map[$key] = 0;
            }
            $map[$key] += $qty;
        }
        ksort($map);
        foreach ($map as $key => $qty) {
            $map[$key] = round($qty, 4);
        }
        return json_encode($map);
    }

    private function public_order_normalized_text($value) {
        return strtolower(trim(preg_replace('/\s+/', ' ', strval($value))));
    }

    private function public_product_number($product, $key, $fallback = 0) {
        return isset($product[$key]) && $product[$key] !== "" ? floatval($product[$key]) : floatval($fallback);
    }

    private function public_product_text($product, $key, $fallback = "") {
        return isset($product[$key]) ? trim($product[$key]) : $fallback;
    }

    private function stored_product_price($product, $keys) {
        foreach ($keys as $key) {
            $value = $this->public_product_number($product, $key, 0);
            if ($value > 0) {
                return $value;
            }
        }
        return 0;
    }

    private function order_product_pricing($product, $qty, $mode, $settings, $fixedPrice = 0, $addonIncl = 0) {
        $settingTaxMode = strtoupper(trim(isset($settings["TAX_CALCULATION_MODE"]) ? $settings["TAX_CALCULATION_MODE"] : "INCLUSIVE"));
        $productTaxMode = strtoupper(trim(isset($product["TAX_CAL_TYPE"]) ? $product["TAX_CAL_TYPE"] : "I"));
        $isExclusive = $settingTaxMode === "EXCLUSIVE"
                || ($settingTaxMode === "PRODUCT" && in_array($productTaxMode, array("E", "EXCLUSIVE"), true));
        $rates = RmsCalculationService::taxRates(
                $this->public_product_number($product, "TAX_PERCENTAGE", 0),
                $this->public_product_number($product, "GST_PERCENTAGE", 0),
                $this->public_product_number($product, "VAT_PERCENTAGE", $this->public_product_number($product, "VAT_TAX_PERCENTAGE", 0)),
                $this->public_product_number($product, "CESS_PERCENTAGE", 0)
        );
        list($taxPercentage, $gstPercentage, $vatPercentage, $cessPercentage) = $rates;
        $taxRate = array_sum($rates);
        $regularIncl = $this->stored_product_price($product, array("PRICE_WITH_TAX_SU", "PRICE_INCL_TAX"));
        $regularExcl = $this->stored_product_price($product, array("PRICE_WITHOUT_TAX_SU", "PRICE_EXCL_TAX"));
        if ($regularIncl <= 0) {
            $regularIncl = $regularExcl > 0 ? $regularExcl * (1 + $taxRate / 100)
                    : $this->stored_product_price($product, array("PRICE", "MRP_SU"));
        }
        if ($regularExcl <= 0) {
            $regularExcl = RmsCalculationService::exclusiveFromInclusive($regularIncl, $taxRate);
        }
        $autoApplyPriceRule = isset($settings["HAPPY_HOUR_AUTO_APPLY"]) ? intval($settings["HAPPY_HOUR_AUTO_APPLY"]) : 1;
        $rule = $fixedPrice <= 0 && $autoApplyPriceRule > 0
                ? $this->public_active_price_rule_for_product($product, $mode) : null;
        $regular = $isExclusive ? $regularExcl : $regularIncl;
        $price = $fixedPrice > 0 ? $fixedPrice : $regular;
        if ($rule) {
            $price = RmsCalculationService::priceRule($regular, $rule);
        }
        $price += $isExclusive ? RmsCalculationService::exclusiveFromInclusive($addonIncl, $taxRate) : $addonIncl;
        $mrp = max($this->public_product_number($product, "MRP_SU", 0), $isExclusive ? $price * (1 + $taxRate / 100) : $price);
        $costIncl = $this->public_product_number($product, "COST_WITH_TAX_SU", $this->public_product_number($product, "COST", 0));
        $costExcl = $this->public_product_number($product, "COST_WITHOUT_TAX_SU", 0);
        $totals = RmsCalculationService::itemTotals(
                $isExclusive ? 0 : $price,
                $isExclusive ? $price : 0,
                $qty,
                $taxPercentage,
                $gstPercentage,
                $vatPercentage,
                $cessPercentage,
                $isExclusive ? "EXCLUSIVE" : "INCLUSIVE",
                $mrp,
                $costIncl,
                $costExcl
        );

        return array(
            "TOTALS" => $totals,
            "TAX_RATES" => $rates,
            "PRODUCT_TAX_MODE" => $productTaxMode,
            "REGULAR_PRICE_INCL_TAX" => RmsCalculationService::roundValue($isExclusive ? $regularExcl * (1 + $taxRate / 100) : $regularIncl, 6),
            "RULE" => $rule
        );
    }

    private function public_active_price_rule_for_product($product, $mode = "DINE_IN") {
        $this->ensure_price_rules_table();
        $db = new DbCompanyLoader($this->database);
        $rules = $db->select(array("ID", "RULE_NAME", "ITEM_ID", "PRICING_ID", "DISCOUNT_TYPE", "DISCOUNT_VALUE", "START_TIME", "END_TIME", "DAYS_OF_WEEK", "DELIVERY_MODE", "SORT_ORDER"), tableName::RMS_PRICE_RULES)
                ->where(array("IS_ACTIVE" => 1))
                ->order("SORT_ORDER, ID", "ASC")
                ->fetchAll();
        $rules = is_array($rules) ? $rules : array();
        $now = time();
        foreach ($rules as $rule) {
            if ($this->public_price_rule_matches_product($rule, $product, $mode, $now)) {
                return $rule;
            }
        }
        return null;
    }

    private function public_price_rule_matches_product($rule, $product, $mode, $now) {
        $pricingId = intval(isset($product["ID"]) ? $product["ID"] : 0);
        $itemId = intval(isset($product["INV_ID"]) ? $product["INV_ID"] : (isset($product["ITEM_ID"]) ? $product["ITEM_ID"] : 0));
        $categoryId = intval(isset($product["CATEGORY_ID"]) ? $product["CATEGORY_ID"] : 0);
        $subcategoryId = intval(isset($product["GROUP_ID"]) ? $product["GROUP_ID"] : (isset($product["SUBCATEGORY_ID"]) ? $product["SUBCATEGORY_ID"] : 0));

        $applyOn = strtoupper(trim(isset($rule["APPLY_ON"]) ? $rule["APPLY_ON"] : "ALL"));
        $ruleCategoryId = intval(isset($rule["CATEGORY_ID"]) ? $rule["CATEGORY_ID"] : 0);
        $ruleSubcategoryId = intval(isset($rule["SUBCATEGORY_ID"]) ? $rule["SUBCATEGORY_ID"] : 0);
        $rulePricingId = intval(isset($rule["PRICING_ID"]) ? $rule["PRICING_ID"] : 0);
        $ruleItemId = intval(isset($rule["ITEM_ID"]) ? $rule["ITEM_ID"] : 0);

        if ($applyOn === "CATEGORY" || ($ruleCategoryId > 0 && $rulePricingId <= 0 && $ruleItemId <= 0 && $ruleSubcategoryId <= 0)) {
            if ($ruleCategoryId > 0 && $categoryId !== $ruleCategoryId) {
                return false;
            }
        } else if ($applyOn === "SUBCATEGORY" || ($ruleSubcategoryId > 0 && $rulePricingId <= 0 && $ruleItemId <= 0)) {
            if ($ruleSubcategoryId > 0 && $subcategoryId !== $ruleSubcategoryId) {
                return false;
            }
        } else if ($applyOn === "PRODUCT" || $rulePricingId > 0 || $ruleItemId > 0) {
            if ($rulePricingId > 0 && $pricingId !== $rulePricingId) {
                return false;
            }
            if ($rulePricingId <= 0 && $ruleItemId > 0 && $itemId !== $ruleItemId) {
                return false;
            }
        }

        $deliveryMode = strtoupper(trim(isset($rule["DELIVERY_MODE"]) ? $rule["DELIVERY_MODE"] : "ALL"));
        $mode = strtoupper(trim($mode));
        if ($deliveryMode !== "ALL" && $deliveryMode !== $mode) {
            return false;
        }
        $days = array_filter(array_map("trim", explode(",", isset($rule["DAYS_OF_WEEK"]) ? $rule["DAYS_OF_WEEK"] : "0,1,2,3,4,5,6")), "strlen");
        if (count($days) > 0 && !in_array(strval(intval(date("w", $now))), $days, true)) {
            return false;
        }
        return $this->public_price_rule_time_active(isset($rule["START_TIME"]) ? $rule["START_TIME"] : "00:00", isset($rule["END_TIME"]) ? $rule["END_TIME"] : "23:59", $now);
    }

    private function public_price_rule_time_active($startTime, $endTime, $now) {
        $current = intval(date("G", $now)) * 60 + intval(date("i", $now));
        $start = $this->public_rule_time_to_minutes($startTime, 0);
        $end = $this->public_rule_time_to_minutes($endTime, 1439);
        return $start <= $end ? ($current >= $start && $current <= $end) : ($current >= $start || $current <= $end);
    }

    private function public_rule_time_to_minutes($value, $fallback) {
        $parts = explode(":", strval($value));
        if (count($parts) < 2) {
            return intval($fallback);
        }
        return (intval($parts[0]) * 60) + intval($parts[1]);
    }

    private function public_order_item_from_product($product, $tableId, $waiterId, $qty, $note = "") {
        $qty = max(0, floatval($qty));
        // The KOT submission computes financial fields from the product and RMS settings.
        return array(
            "ID" => 0,
            "MASTER_ID" => 0,
            "TABLE_ID" => intval($tableId),
            "WAITER_ID" => intval($waiterId),
            "MODULE_TYPE" => "KOT",
            "MODULE_ID" => 0,
            "LONGDATE" => time(),
            "LEDGER_ID" => 1,
            "LEDGER_NAME" => "CASH",
            "VCH_TYPE" => "KOT",
            "VCH_NO" => "",
            "VOUCHER_GROUP" => voucherGroup::KOT,
            "CATEGORY" => "KOT",
            "ITEM_ID" => intval(isset($product["INV_ID"]) ? $product["INV_ID"] : 0),
            "ITEM_CODE" => $this->public_product_text($product, "ITEM_CODE"),
            "ITEM_NAME" => $this->public_product_text($product, "ITEM_NAME"),
            "PRICING_ID" => intval(isset($product["ID"]) ? $product["ID"] : 0),
            "PACKING" => $this->public_product_number($product, "PACKING", 0),
            "PACKING_UNIT" => $this->public_product_text($product, "PACKING_UNIT"),
            "BATCH_NO" => $this->public_product_text($product, "BATCH_NO"),
            "HSN_CODE" => $this->public_product_text($product, "HSN_CODE"),
            "GODOWN_ID" => intval(isset($product["GODOWN_ID"]) ? $product["GODOWN_ID"] : 1),
            "DESCRIPTION" => trim($note),
            "COURSE_NAME" => "MAIN",
            "QNTY_BILLED" => $qty,
            "QNTY_UNIT" => $this->public_product_text($product, "ALT_UNIT", $this->public_product_text($product, "UNIT")),
            "IO_TYPE" => "N/A",
            "QNTY" => $qty,
            "QNTY_CAL" => 0,
            "UNIT" => $this->public_product_text($product, "UNIT"),
            "ALT_UNIT" => $this->public_product_text($product, "ALT_UNIT", $this->public_product_text($product, "UNIT")),
            "UNIT_CONVERSION" => $this->public_product_number($product, "UNIT_CONVERSION", 1)
        );
    }

    private function ensure_rms_expense_table() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function ensure_rms_wastage_table() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function sanitize_wastage_reason($reason) {
        $reason = strtoupper(trim($reason));
        return in_array($reason, array("WASTAGE", "SPOILAGE", "EXPIRED", "BREAKAGE", "STAFF_MEAL", "TESTING", "OTHER"), true) ? $reason : "WASTAGE";
    }

    private function wastage_stock_row_for_update($pdo, $pricingId) {
        $stmt = $pdo->prepare("SELECT ISP.*, IM.ITEM_NAME, IM.ITEM_CODE, IM.UNIT, IM.ALT_UNIT, IM.UNIT_CONVERSION
                FROM " . tableName::T_INVENTORY_STOCK_PRICE . " ISP
                LEFT JOIN " . tableName::T_INVENTORY_MASTER . " IM ON IM.ID = ISP.INV_ID
                WHERE ISP.ID = ? AND ISP.IS_ACTIVE = 1
                LIMIT 1 FOR UPDATE");
        $stmt->execute(array(intval($pricingId)));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : null;
    }

    private function post_wastage_outward_stock($pdo, $stock, $qty, $cost) {
        $outward = floatval(isset($stock["OUTWARD_STOCK"]) ? $stock["OUTWARD_STOCK"] : 0) + floatval($qty);
        $closing = floatval(isset($stock["CLOSING_STOCK"]) ? $stock["CLOSING_STOCK"] : 0) - floatval($qty);
        $stmt = $pdo->prepare("UPDATE " . tableName::T_INVENTORY_STOCK_PRICE . "
                SET OUTWARD_STOCK = ?, OUTWARD_VALUE = ?, CLOSING_STOCK = ?, CLOSING_VALUE = ?, UPDATE_ON = ?, UPDATE_BY = ?
                WHERE ID = ?");
        $stmt->execute(array($outward, $outward * floatval($cost), $closing, $closing * floatval($cost), time(), $this->userId, intval($stock["ID"])));
    }

    private function reverse_wastage_outward_stock($pdo, $stock, $qty) {
        $cost = floatval(isset($stock["COST_WITHOUT_TAX_SU"]) ? $stock["COST_WITHOUT_TAX_SU"] : 0);
        $outward = max(0, floatval(isset($stock["OUTWARD_STOCK"]) ? $stock["OUTWARD_STOCK"] : 0) - floatval($qty));
        $closing = floatval(isset($stock["CLOSING_STOCK"]) ? $stock["CLOSING_STOCK"] : 0) + floatval($qty);
        $stmt = $pdo->prepare("UPDATE " . tableName::T_INVENTORY_STOCK_PRICE . "
                SET OUTWARD_STOCK = ?, OUTWARD_VALUE = ?, CLOSING_STOCK = ?, CLOSING_VALUE = ?, UPDATE_ON = ?, UPDATE_BY = ?
                WHERE ID = ?");
        $stmt->execute(array($outward, $outward * $cost, $closing, $closing * $cost, time(), $this->userId, intval($stock["ID"])));
    }

    private function insert_rms_wastage_row($pdo, $columns) {
        $names = array_keys($columns);
        $placeholders = array_fill(0, count($names), "?");
        $stmt = $pdo->prepare("INSERT INTO " . tableName::T_RMS_WASTAGE_ENTRIES . " (" . implode(", ", $names) . ") VALUES (" . implode(", ", $placeholders) . ")");
        $stmt->execute(array_values($columns));
        return intval($pdo->lastInsertId());
    }

    private function finished_item_demand($pricingIds, $from, $to) {
        $pricingIds = array_values(array_unique(array_filter(array_map("intval", is_array($pricingIds) ? $pricingIds : array()))));
        if (empty($pricingIds)) {
            return array();
        }
        $placeholders = implode(",", array_fill(0, count($pricingIds), "?"));
        $params = array_merge(array(intval($from), intval($to), "SALE", "CANCELLED", "VOID", "REFUNDED", "PARTIALLY_REFUNDED"), $pricingIds);
        $pdo = new DbCompanyLoader($this->database);
        $stmt = $pdo->prepare("SELECT PRICING_ID, SUM(COALESCE(QNTY_BILLED, QNTY, 0)) AS QNTY
                FROM " . tableName::T_INV_VOUCHER . "
                WHERE IS_ACTIVE = 1 AND LONGDATE BETWEEN ? AND ? AND VCH_TYPE = ?
                  AND MASTER_ID IN (SELECT ID FROM " . tableName::T_INV_VOUCHER_MASTER . "
                                    WHERE IS_ACTIVE = 1 AND (VCH_STATUS IS NULL
                                      OR (VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ?)))
                  AND PRICING_ID IN (" . $placeholders . ")
                GROUP BY PRICING_ID");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $map = array();
        foreach (is_array($rows) ? $rows : array() as $row) {
            $map[intval($row["PRICING_ID"])] = floatval($row["QNTY"]);
        }
        return $map;
    }

    private function open_finished_item_demand($pricingIds) {
        $pricingIds = array_values(array_unique(array_filter(array_map("intval", is_array($pricingIds) ? $pricingIds : array()))));
        if (empty($pricingIds)) {
            return array();
        }
        $placeholders = implode(",", array_fill(0, count($pricingIds), "?"));
        $params = $pricingIds;
        $pdo = new DbCompanyLoader($this->database);
        $stmt = $pdo->prepare("SELECT I.PRICING_ID, SUM(COALESCE(I.QNTY_BILLED, I.QNTY, 0)) AS QNTY
                FROM " . tableName::INV_VOUCHER_ITEM_ORDER . " I
                INNER JOIN " . tableName::INV_VOUCHER_MASTER_ORDER . " M ON M.ID = I.MASTER_ID
                WHERE I.IS_ACTIVE = 1 AND M.IS_ACTIVE = 1 AND M.VCH_TYPE = ? AND M.VCH_STATUS = ? AND I.PRICING_ID IN (" . $placeholders . ")
                GROUP BY I.PRICING_ID");
        $stmt->execute(array_merge(array("KOT", "UNBILLED"), $params));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $map = array();
        foreach (is_array($rows) ? $rows : array() as $row) {
            $map[intval($row["PRICING_ID"])] = floatval($row["QNTY"]);
        }
        return $map;
    }

    private function ensure_paid_addons_table() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);

        $db = new DbCompanyLoader($this->database);
        $row = $db->count("ID", tableName::RMS_PAID_ADDONS)->fetchRow();
        if (intval(isset($row["TOTAL"]) ? $row["TOTAL"] : 0) > 0) {
            return;
        }

        $defaults = array(
            array("ADDON_NAME" => "Extra cheese", "AMOUNT" => 20, "SORT_ORDER" => 10),
            array("ADDON_NAME" => "Extra sauce", "AMOUNT" => 10, "SORT_ORDER" => 20),
            array("ADDON_NAME" => "Parcel charge", "AMOUNT" => 5, "SORT_ORDER" => 30),
            array("ADDON_NAME" => "Extra topping", "AMOUNT" => 30, "SORT_ORDER" => 40)
        );
        $save = new DbCompanySave($this->database);
        foreach ($defaults as $row) {
            $save->set_table(tableName::RMS_PAID_ADDONS)->set_columns(array_merge($row, array(
                "ITEM_ID" => 0,
                "PRICING_ID" => 0,
                "CREATE_ON" => time(),
                "CREATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            )))->insert();
        }
    }

    private function ensure_price_rules_table() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function ensure_pricing_schemes_tables() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function ensure_kitchen_stations_table() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function ensure_system_settings_table() {
        RmsMigrations::requireVersion($this->database, self::OPERATIONS_SCHEMA_VERSION);
    }

    private function default_rms_settings() {
        return array(
            "DEFAULT_ORDER_MODE" => "DINE_IN",
            "REQUIRE_WAITER" => 1,
            "REQUIRE_TABLE_FOR_DINE_IN" => 1,
            "REQUIRE_DINE_IN_GUEST_COUNT" => 1,
            "REQUIRE_CUSTOMER_FOR_TAKEAWAY_DELIVERY" => 0,
            "REQUIRE_PAYMENT_BEFORE_DELIVERY_COMPLETE" => 0,
            "KOT_LATE_MINUTES" => 20,
            "AUTO_SEND_KOT_TO_KITCHEN" => 1,
            "ALLOW_EDIT_AFTER_KOT_SENT" => 1,
            "ALLOW_ITEM_DELETE_AFTER_KOT_SENT" => 1,
            "REQUIRE_REASON_FOR_VOID_CANCEL_DISCOUNT_PRICE_OVERRIDE" => 1,
            "MANAGER_PIN_ENABLED" => 0,
            "MANAGER_PIN" => "",
            "DEFAULT_KOT_PRINT_MODE" => "NONE",
            "AUTO_PRINT_BY_STATION" => 0,
            "MARK_TABLE_CLEANING_AFTER_PAYMENT" => 1,
            "ALLOW_DINE_IN_WITHOUT_TABLE" => 0,
            "KDS_AUTO_REFRESH_SECONDS" => 20,
            "KDS_SOUND_ALERTS" => 1,
            "KDS_YELLOW_AFTER_MINUTES" => 10,
            "KDS_RED_AFTER_MINUTES" => 20,
            "KITCHEN_STATUS_FLOW" => "FULL",
            "COURSE_FIRE_MODE" => "ALL",
            "DEFAULT_KITCHEN_STATION_MODE" => "PRODUCT",
            "TABLE_STATUS_AFTER_PAYMENT" => "CLEANING",
            "CLEANING_TIMEOUT_MINUTES" => 5,
            "MANAGER_ONLY_TABLE_MERGE_SPLIT" => 0,
            "ALLOW_MULTIPLE_ACTIVE_KOT_SAME_TABLE" => 1,
            "TABLE_AGEING_ALERT_MINUTES" => 90,
            "ENABLE_QR_ORDERING" => 1,
            "QR_SIGNED_SESSION_REQUIRED" => 1,
            "QR_ORDER_APPROVAL_REQUIRED" => 1,
            "QR_SERVICE_APPROVAL_REQUIRED" => 1,
            "QR_SESSION_EXPIRY_MINUTES" => 240,
            "QR_CUSTOMER_MOBILE_REQUIRED" => 1,
            "QR_WHATSAPP_OTP_REQUIRED" => 1,
            "QR_MIN_ORDER_AMOUNT" => 0,
            "QR_HIDE_UNAVAILABLE_ITEMS" => 1,
            "ALLOW_BILL_WITHOUT_KOT_READY" => 1,
            "DEFAULT_PAYMENT_MODE" => "CASH",
            "ALLOW_PARTIAL_PAYMENT" => 1,
            "SERVICE_CHARGE_PERCENT" => 0,
            "PACKING_CHARGE" => 0,
            "DELIVERY_CHARGE" => 0,
            "ROUND_OFF_RULE" => "NONE",
            "MAX_DISCOUNT_WITHOUT_MANAGER" => 0,
            "ALLOW_ITEM_PRICE_OVERRIDE" => 1,
            "PRICE_OVERRIDE_REASON_REQUIRED" => 1,
            "HAPPY_HOUR_AUTO_APPLY" => 1,
            "TRACK_KOT_PRINT_AUDIT" => 1,
            "TRACK_WAITER_PERFORMANCE" => 1,
            "TRACK_KITCHEN_DELAY_BY_STATION" => 1,
            "TRACK_VOID_CANCEL_REASON" => 1,
            RmsMenuService::MANAGEMENT_SETTING => 0,
            "MENU_ITEM_IMAGE" => 1,
            "TAX_CALCULATION_MODE" => "INCLUSIVE",
            "CASH_DISCOUNT_CALCULATION_MODE" => "AFTER_TAX"
        );
    }

    private function sanitize_rms_settings($source) {
        $defaults = $this->default_rms_settings();
        $settings = array();
        foreach ($defaults as $key => $value) {
            $settings[$key] = $value;
        }
        foreach (array(
    "REQUIRE_WAITER", "REQUIRE_TABLE_FOR_DINE_IN", "REQUIRE_DINE_IN_GUEST_COUNT",
    "REQUIRE_CUSTOMER_FOR_TAKEAWAY_DELIVERY", "REQUIRE_PAYMENT_BEFORE_DELIVERY_COMPLETE",
    "AUTO_SEND_KOT_TO_KITCHEN", "ALLOW_EDIT_AFTER_KOT_SENT", "ALLOW_ITEM_DELETE_AFTER_KOT_SENT",
    "REQUIRE_REASON_FOR_VOID_CANCEL_DISCOUNT_PRICE_OVERRIDE", "MANAGER_PIN_ENABLED",
    "AUTO_PRINT_BY_STATION", "MARK_TABLE_CLEANING_AFTER_PAYMENT", "ALLOW_DINE_IN_WITHOUT_TABLE",
    "KDS_SOUND_ALERTS", "MANAGER_ONLY_TABLE_MERGE_SPLIT", "ALLOW_MULTIPLE_ACTIVE_KOT_SAME_TABLE",
    "ENABLE_QR_ORDERING", "QR_SIGNED_SESSION_REQUIRED", "QR_ORDER_APPROVAL_REQUIRED", "QR_SERVICE_APPROVAL_REQUIRED",
    "QR_CUSTOMER_MOBILE_REQUIRED", "QR_WHATSAPP_OTP_REQUIRED", "QR_HIDE_UNAVAILABLE_ITEMS", "ALLOW_BILL_WITHOUT_KOT_READY",
    "ALLOW_PARTIAL_PAYMENT", "ALLOW_ITEM_PRICE_OVERRIDE", "PRICE_OVERRIDE_REASON_REQUIRED",
    "HAPPY_HOUR_AUTO_APPLY", "TRACK_KOT_PRINT_AUDIT", "TRACK_WAITER_PERFORMANCE",
    "TRACK_KITCHEN_DELAY_BY_STATION", "TRACK_VOID_CANCEL_REASON", "MENU_ITEM_IMAGE",
    RmsMenuService::MANAGEMENT_SETTING
        ) as $key) {
            if (isset($source[$key])) {
                $settings[$key] = intval($source[$key]) > 0 ? 1 : 0;
            }
        }
        foreach (array(
    "KOT_LATE_MINUTES" => array(1, 180),
    "KDS_AUTO_REFRESH_SECONDS" => array(5, 300),
    "KDS_YELLOW_AFTER_MINUTES" => array(1, 240),
    "KDS_RED_AFTER_MINUTES" => array(1, 240),
    "CLEANING_TIMEOUT_MINUTES" => array(0, 240),
    "TABLE_AGEING_ALERT_MINUTES" => array(0, 720),
    "QR_SESSION_EXPIRY_MINUTES" => array(5, 1440)
        ) as $key => $range) {
            if (isset($source[$key])) {
                $settings[$key] = min($range[1], max($range[0], intval($source[$key])));
            }
        }
        foreach (array(
    "QR_MIN_ORDER_AMOUNT" => array(0, 999999),
    "SERVICE_CHARGE_PERCENT" => array(0, 100),
    "PACKING_CHARGE" => array(0, 999999),
    "DELIVERY_CHARGE" => array(0, 999999),
    "MAX_DISCOUNT_WITHOUT_MANAGER" => array(0, 100)
        ) as $key => $range) {
            if (isset($source[$key])) {
                $settings[$key] = min($range[1], max($range[0], floatval($source[$key])));
            }
        }
        $enums = array(
            "DEFAULT_ORDER_MODE" => array("DINE_IN", "TAKEAWAY", "DELIVERY"),
            "DEFAULT_KOT_PRINT_MODE" => array("NONE", "FULL", "STATION", "BOTH"),
            "KITCHEN_STATUS_FLOW" => array("FULL", "SIMPLE"),
            "COURSE_FIRE_MODE" => array("ALL", "COURSE"),
            "DEFAULT_KITCHEN_STATION_MODE" => array("PRODUCT", "KEYWORD", "MANUAL"),
            "TABLE_STATUS_AFTER_PAYMENT" => array("AVAILABLE", "CLEANING", "OCCUPIED"),
            "DEFAULT_PAYMENT_MODE" => array("CASH", "UPI", "CARD", "BANK", "OTHER"),
            "ROUND_OFF_RULE" => array("NONE", "NEAREST", "UP", "DOWN"),
            "TAX_CALCULATION_MODE" => array("INCLUSIVE", "EXCLUSIVE", "PRODUCT"),
            "CASH_DISCOUNT_CALCULATION_MODE" => array("BEFORE_TAX", "AFTER_TAX")
        );
        foreach ($enums as $key => $allowed) {
            if (isset($source[$key])) {
                $value = strtoupper(trim(strval($source[$key])));
                if (in_array($value, $allowed, true)) {
                    $settings[$key] = $value;
                }
            }
        }
        if (isset($source["MANAGER_PIN"])) {
            $rawPin = trim(strval($source["MANAGER_PIN"]));
            $settings["MANAGER_PIN"] = RmsSecurity::isPasswordHash($rawPin)
                    ? $rawPin
                    : substr(preg_replace('/[^0-9]/', '', $rawPin), 0, 12);
        }
        if ($settings["KDS_RED_AFTER_MINUTES"] < $settings["KDS_YELLOW_AFTER_MINUTES"]) {
            $settings["KDS_RED_AFTER_MINUTES"] = $settings["KDS_YELLOW_AFTER_MINUTES"];
        }
        return $settings;
    }

    private function rms_settings() {
        $this->ensure_system_settings_table();
        $settings = $this->default_rms_settings();
        $row = (new DbCompanyLoader($this->database))->select(array("SETTING_VALUE"), tableName::SYSTEM_SETTINGS)->where(array("SETTING_KEY" => "RMS_SETTINGS"))->fetchRow();
        if ($row && trim($row["SETTING_VALUE"]) !== "") {
            $saved = json_decode($row["SETTING_VALUE"], true);
            if (is_array($saved)) {
                if (isset($saved["MANAGER_PIN"])) {
                    $saved["MANAGER_PIN"] = RmsSecurity::normalizeStoredManagerPin($saved["MANAGER_PIN"]);
                }
                $settings = $this->sanitize_rms_settings(array_merge($settings, $saved));
            }
        }
        return $settings;
    }

    private function rms_settings_for_response($settings) {
        $settings = is_array($settings) ? $settings : $this->default_rms_settings();
        $settings["MANAGER_PIN_CONFIGURED"] = trim(strval(isset($settings["MANAGER_PIN"]) ? $settings["MANAGER_PIN"] : "")) !== "" ? 1 : 0;
        $settings["MANAGER_PIN"] = "";
        return $settings;
    }

    private function rms_setting_enabled($key) {
        $settings = $this->rms_settings();
        return intval(isset($settings[$key]) ? $settings[$key] : 0) > 0;
    }

    private function manager_pin_required() {
        $settings = $this->rms_settings();
        return intval(isset($settings["MANAGER_PIN_ENABLED"]) ? $settings["MANAGER_PIN_ENABLED"] : 0) > 0;
    }

    private function manager_pin_valid($pin) {
        $pin = trim(strval($pin));
        if ($pin === "") {
            return false;
        }
        $ip = isset($_SERVER["REMOTE_ADDR"]) ? trim(strval($_SERVER["REMOTE_ADDR"])) : "";
        $rate = RmsRateLimiter::allow(
                $this->database,
                "MANAGER_PIN",
                intval($this->userId) . "|" . $ip,
                20,
                60
        );
        if (isset($rate["OK"]) && !$rate["OK"]) {
            return false;
        }
        $settings = $this->rms_settings();
        if (RmsSecurity::verifyManagerPin($pin, isset($settings["MANAGER_PIN"]) ? $settings["MANAGER_PIN"] : "")) {
            return true;
        }
        return !!RmsAuthorization::managerByPin(new DbCompanyLoader($this->database), $pin);
    }

    private function normalize_station_code($station) {
        $station = strtoupper(trim($station));
        $allowed = array("KITCHEN", "BAR", "TANDOOR", "PACKING", "DESSERT");
        return in_array($station, $allowed, true) ? $station : "KITCHEN";
    }

    private function station_label($station) {
        $station = $this->normalize_station_code($station);
        $labels = array(
            "KITCHEN" => "Kitchen",
            "BAR" => "Bar",
            "TANDOOR" => "Tandoor",
            "PACKING" => "Packing",
            "DESSERT" => "Dessert"
        );
        return isset($labels[$station]) ? $labels[$station] : "Kitchen";
    }

    private function find_station_mapping_id($pricingId, $itemId) {
        $where = array("IS_ACTIVE" => 1);
        if (intval($pricingId) > 0) {
            $where["PRICING_ID"] = intval($pricingId);
        } else {
            $where["ITEM_ID"] = intval($itemId);
        }
        $row = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::RMS_KITCHEN_STATIONS)->where($where)->fetchRow();
        return $row ? intval($row["ID"]) : 0;
    }

    private function kitchen_station_for_item($item) {
        $provided = isset($item["KITCHEN_STATION"]) ? trim($item["KITCHEN_STATION"]) : "";
        if ($provided !== "") {
            return $this->normalize_station_code($provided);
        }
        $pricingId = intval(isset($item["PRICING_ID"]) ? $item["PRICING_ID"] : 0);
        $itemId = intval(isset($item["ITEM_ID"]) ? $item["ITEM_ID"] : 0);
        $db = new DbCompanyLoader($this->database);
        $row = null;
        if ($pricingId > 0) {
            $row = $db->select(array("STATION_CODE"), tableName::RMS_KITCHEN_STATIONS)->where(array("PRICING_ID" => $pricingId, "IS_ACTIVE" => 1))->fetchRow();
        }
        if (!$row && $itemId > 0) {
            $row = $db->select(array("STATION_CODE"), tableName::RMS_KITCHEN_STATIONS)->where(array("ITEM_ID" => $itemId, "IS_ACTIVE" => 1))->fetchRow();
        }
        return $row ? $this->normalize_station_code($row["STATION_CODE"]) : "KITCHEN";
    }

    private function enrich_kitchen_station_items(&$items) {
        $this->ensure_kitchen_stations_table();
        for ($index = 0; $index < count($items); $index++) {
            $items[$index]["KITCHEN_STATION"] = $this->kitchen_station_for_item($items[$index]);
            $items[$index]["KITCHEN_STATION_NAME"] = $this->station_label($items[$index]["KITCHEN_STATION"]);
        }
    }

    private function kot_station_print_urls($master, $companyUuid) {
        $urls = array();
        if (!$master || !isset($master["ID"]) || intval($master["ID"]) <= 0 || !isset($master["UUID"]) || trim($master["UUID"]) === "") {
            return $urls;
        }

        $this->ensure_order_item_columns();
        $db = new DbCompanyLoader($this->database);
        $items = $db->select(array(" * "), tableName::INV_VOUCHER_ITEM_ORDER)
                ->where(array("MASTER_ID" => intval($master["ID"]), "MODULE_TYPE" => "KOT", "IS_ACTIVE" => 1))
                ->fetchAll();
        $items = is_array($items) ? $items : array();
        $this->enrich_kitchen_station_items($items);

        $stations = array();
        foreach ($items as $item) {
            $station = isset($item["KITCHEN_STATION"]) ? $this->normalize_station_code($item["KITCHEN_STATION"]) : "KITCHEN";
            $stations[$station] = 1;
        }

        $mode = isset($master["DELIVERY_MODE"]) ? strtoupper(str_replace("-", "_", trim($master["DELIVERY_MODE"]))) : "";
        if (in_array($mode, array("TAKEAWAY", "DELIVERY"), true) && count($items) > 0) {
            $stations["PACKING"] = 1;
        }

        $baseUrl = "/print_action/kot/" . $companyUuid . "/" . rawurlencode($master["UUID"]);
        foreach (array("KITCHEN", "BAR", "TANDOOR", "DESSERT", "PACKING") as $station) {
            if (isset($stations[$station])) {
                $urls[] = array(
                    "STATION" => $station,
                    "STATION_NAME" => $this->station_label($station),
                    "PRINT_URL" => $baseUrl . "?station=" . rawurlencode($station)
                );
            }
        }
        return $urls;
    }

    private function sanitize_rule_time($value, $fallback) {
        $value = trim($value);
        return preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $value) ? $value : $fallback;
    }

    private function sanitize_rule_days($value) {
        $days = is_array($value) ? $value : explode(",", trim($value));
        $clean = array();
        foreach ($days as $day) {
            $day = intval($day);
            if ($day >= 0 && $day <= 6 && !in_array($day, $clean)) {
                $clean[] = $day;
            }
        }
        if (count($clean) === 0) {
            $clean = array(0, 1, 2, 3, 4, 5, 6);
        }
        sort($clean);
        return implode(",", $clean);
    }

    private function move_table_orders_transaction($fromTable, $toTable, $orders, $reason, $changeType = "CHANGE") {
        $fromId = intval($fromTable["ID"]);
        $toId = intval($toTable["ID"]);
        $this->ensure_table_booking_columns();
        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();
        $this->ensure_table_change_log_table();

        $db = new DbCompanyLoader($this->database);
        $pdo = $db->pdo();
        $transactionResult = array("LOG_ID" => 0, "FROM_TABLE" => array(), "TO_TABLE" => array());
        $operationEndpoint = strtoupper($changeType) === "MERGE" ? "table_merge" : "table_change";
        list($operationId, $operationStore) = $this->transaction_operation_context($operationEndpoint);

        RmsTransaction::run($pdo, function ($pdo) use ($fromId, $toId, $fromTable, $toTable, $orders, $reason, $changeType, &$transactionResult, $operationId, $operationStore) {
            $lock = $pdo->prepare("SELECT ID, STATUS FROM TABLES WHERE ID IN (?, ?) AND IS_ACTIVE = 1 ORDER BY ID ASC FOR UPDATE");
            $lock->execute(array($fromId, $toId));
            $lockedTables = $lock->fetchAll(PDO::FETCH_ASSOC);
            if (!$lockedTables || count($lockedTables) !== 2) {
                throw new RuntimeException("TABLE_STATE_CHANGED");
            }

            $lockedStatuses = array();
            foreach ($lockedTables as $lockedTable) {
                $lockedStatuses[intval($lockedTable["ID"])] = $this->normalize_table_status($lockedTable["STATUS"]);
            }
            if (!isset($lockedStatuses[$fromId]) || $lockedStatuses[$fromId] !== "OCCUPIED") {
                throw new RuntimeException("SOURCE_TABLE_STATE_CHANGED");
            }
            $expectedTarget = strtoupper($changeType) === "MERGE" ? "OCCUPIED" : "AVAILABLE";
            if (!isset($lockedStatuses[$toId]) || $lockedStatuses[$toId] !== $expectedTarget) {
                throw new RuntimeException("TARGET_TABLE_STATE_CHANGED");
            }

            $now = time();
            $masterUpdate = $pdo->prepare("UPDATE INV_VOUCHER_MASTER_ORDER SET TABLE_ID = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND IS_ACTIVE = 1");
            $itemUpdate = $pdo->prepare("UPDATE INV_VOUCHER_ITEM_ORDER SET TABLE_ID = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE MASTER_ID = ? AND MODULE_TYPE = 'KOT' AND IS_ACTIVE = 1");
            foreach ($orders as $order) {
                $orderId = intval($order["ID"]);
                $masterUpdate->execute(array($toId, $now, $this->userId, $orderId));
                if ($masterUpdate->rowCount() < 1) {
                    throw new RuntimeException("ORDER_MOVE_FAILED");
                }
                $itemUpdate->execute(array($toId, $now, $this->userId, $orderId));
                if ($itemUpdate->rowCount() < 1) {
                    throw new RuntimeException("ORDER_ITEM_MOVE_FAILED");
                }
            }

            if (!$this->summary_update_table_master($fromId, true) || !$this->summary_update_table_master($toId, true)) {
                throw new RuntimeException("TABLE_SUMMARY_UPDATE_FAILED");
            }
            $transactionResult["LOG_ID"] = $this->log_table_change($fromTable, $toTable, $orders, $reason, $changeType, true);
            if (intval($transactionResult["LOG_ID"]) <= 0) {
                throw new RuntimeException("TABLE_CHANGE_LOG_FAILED");
            }
            RmsApprovalStore::recordOrThrow(
                    $this->database,
                    strtoupper($changeType) === "MERGE" ? "TABLE_MERGE" : "TABLE_CHANGE",
                    "TABLE",
                    $toId,
                    $reason !== "" ? $reason : "Approved table movement",
                    $this->userId,
                    $this->userId,
                    "APPROVED",
                    $pdo
            );
            $transactionResult["FROM_TABLE"] = $this->get_table_by_id($fromId);
            $transactionResult["TO_TABLE"] = $this->get_table_by_id($toId);
            if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                $operationResponse = array(
                    "SUCCESS" => $toId,
                    "MASSAGE" => "TXN_SUCCESS",
                    "MESSAGE" => "TXN_SUCCESS",
                    "RS" => array(
                        "FROM_TABLE" => $transactionResult["FROM_TABLE"],
                        "TO_TABLE" => $transactionResult["TO_TABLE"],
                        "LOG_ID" => intval($transactionResult["LOG_ID"])
                    )
                );
                $this->complete_transaction_operation($pdo, $operationId, $operationStore, $operationResponse);
                $transactionResult["OPERATION_RESPONSE"] = $operationResponse;
            }
        });

        return $transactionResult;
    }

    private function log_table_change($fromTable, $toTable, $orders, $reason, $changeType = "CHANGE", $skipSchema = false) {
        if (!$skipSchema) {
            $this->ensure_table_change_log_table();
        }

        $orderIds = array();
        $orderNos = array();
        $totalAmount = 0;
        foreach ($orders as $order) {
            $orderIds[] = intval($order["ID"]);
            $orderNos[] = isset($order["VCH_NO"]) ? trim($order["VCH_NO"]) : "";
            $totalAmount += floatval(isset($order["GRAND_TOTAL"]) ? $order["GRAND_TOTAL"] : 0);
        }

        $columns = array(
            "FROM_TABLE_ID" => intval($fromTable["ID"]),
            "FROM_TABLE_NAME" => isset($fromTable["TABLE_NAME"]) ? $fromTable["TABLE_NAME"] : "",
            "TO_TABLE_ID" => intval($toTable["ID"]),
            "TO_TABLE_NAME" => isset($toTable["TABLE_NAME"]) ? $toTable["TABLE_NAME"] : "",
            "ORDER_IDS" => implode(",", $orderIds),
            "ORDER_NOS" => implode(",", array_filter($orderNos)),
            "ORDER_COUNT" => count($orders),
            "TOTAL_AMOUNT" => round($totalAmount, 2),
            "CHANGE_TYPE" => $changeType,
            "REASON" => $reason !== "" ? $reason : ($changeType === "MERGE" ? "Tables merged from RMS dashboard" : "Table changed from RMS dashboard"),
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );

        $db = new DbCompanySave($this->database);
        return $db->set_table(tableName::RMS_TABLE_CHANGE_LOGS)->set_columns($columns)->insert();
    }

    public function waiter_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $arr = is_array($arr) ? $arr : array();
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }
        $this->ensure_table_booking_columns();
        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();

        $db = new DbCompanyLoader($this->database);
        $users = $db->select(array("ID", "NAME", "ACCESS", "DESIGNATION"), tableName::T_USERS)
                ->where(array("IS_ACTIVE" => 1))
                ->fetchAll();
        $userNames = array();
        foreach ($users as $user) {
            $userNames[intval($user["ID"])] = trim($user["NAME"]) !== "" ? $user["NAME"] : "User #" . $user["ID"];
        }

        $kots = $db->select(array("ID", "VCH_NO", "LONGDATE", "WAITER_ID", "VCH_STATUS", "CONVERT_ID", "GRAND_TOTAL", "ITEM_COUNT", "IS_ACTIVE"), "INV_VOUCHER_MASTER_ORDER")
                ->filter("VCH_TYPE = ? AND LONGDATE BETWEEN ? AND ?", array("KOT", $from, $to))
                ->fetchAll();
        $saleToWaiter = array();
        foreach ($kots as $kot) {
            if (intval($kot["CONVERT_ID"]) > 0 && intval($kot["WAITER_ID"]) > 0) {
                $saleToWaiter[intval($kot["CONVERT_ID"])] = intval($kot["WAITER_ID"]);
            }
        }

        $sales = $db->select(array("ID", "VCH_NO", "LONGDATE", "WAITER_ID", "TABLE_ID", "GRAND_TOTAL", "RECEIPT_TOTAL", "OUTSTANDING_BALANCE", "CASH_DISC_AMOUNT", "ITEM_COUNT", "TIP_AMOUNT", "SERVICE_CHARGE_AMOUNT", "IS_ACTIVE"), tableName::T_INV_VOUCHER_MASTER)
                ->filter("(VCH_GROUP = ? OR VCH_GROUP = ?) AND IS_ACTIVE = ? AND (VCH_STATUS IS NULL OR (VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ?)) AND LONGDATE BETWEEN ? AND ?", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, "CANCELLED", "VOID", "REFUNDED", "PARTIALLY_REFUNDED", $from, $to))
                ->fetchAll();

        $rows = array();
        $summary = array(
            "KOT_COUNT" => 0,
            "INVOICE_COUNT" => 0,
            "SALE_TOTAL" => 0,
            "RECEIPT_TOTAL" => 0,
            "OUTSTANDING_TOTAL" => 0,
            "DISCOUNT_TOTAL" => 0,
            "TIP_TOTAL" => 0,
            "SERVICE_CHARGE_TOTAL" => 0
        );

        foreach ($kots as $kot) {
            $waiterId = intval($kot["WAITER_ID"]);
            $this->ensure_waiter_report_row($rows, $waiterId, $userNames);
            $rows[$waiterId]["KOT_COUNT"] ++;
            $rows[$waiterId]["ITEM_COUNT"] += intval($kot["ITEM_COUNT"]);
            if (trim($kot["VCH_STATUS"]) === "BILLED") {
                $rows[$waiterId]["BILLED_KOT_COUNT"] ++;
            } elseif (trim($kot["VCH_STATUS"]) === "CANCELLED" || intval($kot["IS_ACTIVE"]) === 0) {
                $rows[$waiterId]["CANCELLED_KOT_COUNT"] ++;
            } else {
                $rows[$waiterId]["UNBILLED_KOT_COUNT"] ++;
                $rows[$waiterId]["RUNNING_ORDER_TOTAL"] += floatval($kot["GRAND_TOTAL"]);
            }
            $summary["KOT_COUNT"] ++;
        }

        foreach ($sales as $sale) {
            $waiterId = intval($sale["WAITER_ID"]);
            if ($waiterId <= 0 && isset($saleToWaiter[intval($sale["ID"])])) {
                $waiterId = $saleToWaiter[intval($sale["ID"])];
            }
            if ($waiterId < 0) {
                $waiterId = 0;
            }
            $this->ensure_waiter_report_row($rows, $waiterId, $userNames);
            $rows[$waiterId]["INVOICE_COUNT"] ++;
            $rows[$waiterId]["SALE_TOTAL"] += floatval($sale["GRAND_TOTAL"]);
            $rows[$waiterId]["RECEIPT_TOTAL"] += floatval($sale["RECEIPT_TOTAL"]);
            $rows[$waiterId]["OUTSTANDING_TOTAL"] += floatval($sale["OUTSTANDING_BALANCE"]);
            $rows[$waiterId]["DISCOUNT_TOTAL"] += floatval($sale["CASH_DISC_AMOUNT"]);
            $rows[$waiterId]["TIP_TOTAL"] += floatval($sale["TIP_AMOUNT"]);
            $rows[$waiterId]["SERVICE_CHARGE_TOTAL"] += floatval($sale["SERVICE_CHARGE_AMOUNT"]);
            $summary["INVOICE_COUNT"] ++;
            $summary["SALE_TOTAL"] += floatval($sale["GRAND_TOTAL"]);
            $summary["RECEIPT_TOTAL"] += floatval($sale["RECEIPT_TOTAL"]);
            $summary["OUTSTANDING_TOTAL"] += floatval($sale["OUTSTANDING_BALANCE"]);
            $summary["DISCOUNT_TOTAL"] += floatval($sale["CASH_DISC_AMOUNT"]);
            $summary["TIP_TOTAL"] += floatval($sale["TIP_AMOUNT"]);
            $summary["SERVICE_CHARGE_TOTAL"] += floatval($sale["SERVICE_CHARGE_AMOUNT"]);
        }

        $result = array_values($rows);
        usort($result, function ($a, $b) {
            if (floatval($a["SALE_TOTAL"]) == floatval($b["SALE_TOTAL"])) {
                return strcmp($a["WAITER_NAME"], $b["WAITER_NAME"]);
            }
            return floatval($a["SALE_TOTAL"]) < floatval($b["SALE_TOTAL"]) ? 1 : -1;
        });

        $response["SUCCESS"] = count($result);
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $result;
        $response["SUMMARY"] = $summary;
        $response["DATE_FROM"] = $from;
        $response["DATE_TO"] = $to;
        $this->send_response($response);
    }

    public function restaurant_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "SUMMARY" => array(), "TABLES" => array(), "CANCELLATIONS" => array(), "KOT_DELAY" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }
        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();

        $db = new DbCompanyLoader($this->database);
        $tables = $db->select(array("ID", "TABLE_NAME", "SECTION", "STATUS", "CURRENT_GUEST_COUNT", "CURRENT_ORDER_ID", "CURRENT_BILLING_AMOUNT", "CURRENT_SERVICE_START"), "TABLES")
                ->where(array("IS_ACTIVE" => 1))
                ->fetchAll();
        $tableNames = array();
        foreach ($tables as $table) {
            $tableNames[intval($table["ID"])] = array(
                "TABLE_NAME" => trim($table["TABLE_NAME"]) !== "" ? $table["TABLE_NAME"] : "Table #" . $table["ID"],
                "SECTION" => isset($table["SECTION"]) ? $table["SECTION"] : "",
                "STATUS" => isset($table["STATUS"]) ? $table["STATUS"] : "",
                "CURRENT_GUEST_COUNT" => isset($table["CURRENT_GUEST_COUNT"]) ? intval($table["CURRENT_GUEST_COUNT"]) : 0,
                "CURRENT_ORDER_ID" => isset($table["CURRENT_ORDER_ID"]) ? intval($table["CURRENT_ORDER_ID"]) : 0,
                "CURRENT_BILLING_AMOUNT" => isset($table["CURRENT_BILLING_AMOUNT"]) ? floatval($table["CURRENT_BILLING_AMOUNT"]) : 0,
                "CURRENT_SERVICE_START" => isset($table["CURRENT_SERVICE_START"]) ? intval($table["CURRENT_SERVICE_START"]) : 0
            );
        }

        $users = $db->select(array("ID", "NAME"), tableName::T_USERS)->where(array("IS_ACTIVE" => 1))->fetchAll();
        $userNames = array();
        foreach ($users as $user) {
            $userNames[intval($user["ID"])] = trim($user["NAME"]) !== "" ? $user["NAME"] : "User #" . $user["ID"];
        }

        $kots = $db->select(array("ID", "VCH_NO", "LONGDATE", "CREATE_ON", "TABLE_ID", "VCH_STATUS", "CONVERT_ID", "GRAND_TOTAL", "ITEM_COUNT", "GUEST_COUNT", "IS_ACTIVE", "UPDATE_ON", "STATUS_CHANGE_ON"), "INV_VOUCHER_MASTER_ORDER")
                ->filter("VCH_TYPE = ? AND LONGDATE BETWEEN ? AND ?", array("KOT", $from, $to))
                ->fetchAll();
        $sales = $db->select(array("ID", "VCH_NO", "LONGDATE", "TABLE_ID", "GRAND_TOTAL", "RECEIPT_TOTAL", "OUTSTANDING_BALANCE", "CASH_DISC_AMOUNT", "ITEM_COUNT", "IS_ACTIVE"), tableName::T_INV_VOUCHER_MASTER)
                ->filter("(VCH_GROUP = ? OR VCH_GROUP = ?) AND IS_ACTIVE = ? AND (VCH_STATUS IS NULL OR (VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ?)) AND LONGDATE BETWEEN ? AND ?", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, "CANCELLED", "VOID", "REFUNDED", "PARTIALLY_REFUNDED", $from, $to))
                ->fetchAll();

        $tableRows = array();
        $saleGuests = array();
        $delayRows = array();
        $delayTotalMinutes = 0;
        $delayCount = 0;
        foreach ($kots as $kot) {
            $tableId = intval($kot["TABLE_ID"]);
            $this->ensure_restaurant_table_report_row($tableRows, $tableId, $tableNames);
            $tableRows[$tableId]["KOT_COUNT"] ++;
            $tableRows[$tableId]["KOT_ITEM_COUNT"] += intval($kot["ITEM_COUNT"]);
            if (intval($kot["CONVERT_ID"]) > 0) {
                $kotConvId = intval($kot["CONVERT_ID"]);
                $kotGuests = intval($kot["GUEST_COUNT"]);
                if (!isset($saleGuests[$kotConvId])) {
                    $saleGuests[$kotConvId] = $kotGuests;
                } else {
                    $saleGuests[$kotConvId] = max($saleGuests[$kotConvId], $kotGuests);
                }
            }
            if (trim($kot["VCH_STATUS"]) === "CANCELLED" || intval($kot["IS_ACTIVE"]) === 0) {
                $tableRows[$tableId]["CANCELLED_KOT_COUNT"] ++;
            } elseif (trim($kot["VCH_STATUS"]) !== "BILLED") {
                $tableRows[$tableId]["RUNNING_ORDER_TOTAL"] += floatval($kot["GRAND_TOTAL"]);
            }
            if (trim($kot["VCH_STATUS"]) === "BILLED" && intval($kot["CONVERT_ID"]) > 0) {
                $createdOn = intval($kot["CREATE_ON"]) > 0 ? intval($kot["CREATE_ON"]) : intval($kot["LONGDATE"]);
                $billedOn = intval($kot["STATUS_CHANGE_ON"]) > 0 ? intval($kot["STATUS_CHANGE_ON"]) : intval($kot["UPDATE_ON"]);
                if ($createdOn > 0 && $billedOn > $createdOn) {
                    $minutes = round(($billedOn - $createdOn) / 60, 2);
                    $delayTotalMinutes += $minutes;
                    $delayCount++;
                    $delayRows[] = array(
                        "KOT_ID" => intval($kot["ID"]),
                        "KOT_NO" => $kot["VCH_NO"],
                        "TABLE_ID" => $tableId,
                        "TABLE_NAME" => isset($tableNames[$tableId]) ? $tableNames[$tableId]["TABLE_NAME"] : "Table #" . $tableId,
                        "CREATED_ON" => $createdOn,
                        "BILLED_ON" => $billedOn,
                        "DELAY_MINUTES" => $minutes,
                        "ITEM_COUNT" => intval($kot["ITEM_COUNT"]),
                        "AMOUNT" => floatval($kot["GRAND_TOTAL"])
                    );
                    $tableRows[$tableId]["TURNOVER_COUNT"] ++;
                    $tableRows[$tableId]["TOTAL_TURNOVER_MINUTES"] += $minutes;
                }
            }
        }

        $summary = array(
            "TABLE_COUNT" => count($tables),
            "OPEN_TABLE_COUNT" => count(array_filter($tables, function ($t) { return in_array(strtoupper(isset($t["STATUS"]) ? $t["STATUS"] : ""), array("OCCUPIED", "BILL_PRESENTED", "CHECK_PRESENTED", "CLEANING"), true); })),
            "KOT_COUNT" => count($kots),
            "INVOICE_COUNT" => count($sales),
            "SALE_TOTAL" => 0,
            "GUEST_COUNT" => 0,
            "AVG_BILL_PER_COVER" => 0,
            "CANCELLED_ITEM_COUNT" => 0,
            "LATE_KOT_COUNT" => 0,
            "RUNNING_ORDER_TOTAL" => 0,
            "AVG_KOT_TO_BILL_MINUTES" => $delayCount > 0 ? round($delayTotalMinutes / $delayCount, 2) : 0
        );

        $saleIdsMissingGuests = array();
        foreach ($sales as $sale) {
            $sid = intval($sale["ID"]);
            if (!isset($saleGuests[$sid])) {
                $saleIdsMissingGuests[] = $sid;
            }
        }
        if (!empty($saleIdsMissingGuests)) {
            $missingPlaceholders = implode(',', array_fill(0, count($saleIdsMissingGuests), '?'));
            $extraKotGuests = $db->select(array("CONVERT_ID", "GUEST_COUNT"), "INV_VOUCHER_MASTER_ORDER")
                    ->filter("CONVERT_ID IN ($missingPlaceholders)", array_values($saleIdsMissingGuests))
                    ->fetchAll();
            if (is_array($extraKotGuests)) {
                foreach ($extraKotGuests as $extra) {
                    $sid = intval($extra["CONVERT_ID"]);
                    $kg = intval($extra["GUEST_COUNT"]);
                    if (!isset($saleGuests[$sid])) {
                        $saleGuests[$sid] = $kg;
                    } else {
                        $saleGuests[$sid] = max($saleGuests[$sid], $kg);
                    }
                }
            }
        }

        foreach ($sales as $sale) {
            $tableId = intval($sale["TABLE_ID"]);
            $this->ensure_restaurant_table_report_row($tableRows, $tableId, $tableNames);
            $guestCount = isset($saleGuests[intval($sale["ID"])]) && intval($saleGuests[intval($sale["ID"])]) > 0
                ? intval($saleGuests[intval($sale["ID"])])
                : (intval($sale["TABLE_ID"]) > 0 ? 1 : 0);
            $tableRows[$tableId]["INVOICE_COUNT"] ++;
            $tableRows[$tableId]["SALE_TOTAL"] += floatval($sale["GRAND_TOTAL"]);
            $tableRows[$tableId]["RECEIPT_TOTAL"] += floatval($sale["RECEIPT_TOTAL"]);
            $tableRows[$tableId]["OUTSTANDING_TOTAL"] += floatval($sale["OUTSTANDING_BALANCE"]);
            $tableRows[$tableId]["DISCOUNT_TOTAL"] += floatval($sale["CASH_DISC_AMOUNT"]);
            $tableRows[$tableId]["GUEST_COUNT"] += $guestCount;
            $summary["SALE_TOTAL"] += floatval($sale["GRAND_TOTAL"]);
            $summary["GUEST_COUNT"] += $guestCount;
        }

        foreach ($tableRows as $tableId => $row) {
            $tableRows[$tableId]["AVG_BILL_PER_COVER"] = intval($row["GUEST_COUNT"]) > 0 ? round(floatval($row["SALE_TOTAL"]) / intval($row["GUEST_COUNT"]), 2) : 0;
            $tableRows[$tableId]["AVG_TURNOVER_MINUTES"] = intval($row["TURNOVER_COUNT"]) > 0 ? round(floatval($row["TOTAL_TURNOVER_MINUTES"]) / intval($row["TURNOVER_COUNT"]), 2) : 0;
            $summary["RUNNING_ORDER_TOTAL"] += floatval($row["RUNNING_ORDER_TOTAL"]);
            unset($tableRows[$tableId]["TOTAL_TURNOVER_MINUTES"]);
        }
        $summary["LATE_KOT_COUNT"] = count(array_filter($delayRows, function ($r) { return floatval($r["DELAY_MINUTES"]) > 15; }));
        $summary["AVG_BILL_PER_COVER"] = intval($summary["GUEST_COUNT"]) > 0 ? round(floatval($summary["SALE_TOTAL"]) / intval($summary["GUEST_COUNT"]), 2) : 0;

        $cancelRows = $db->select(array("ID", "MASTER_ID", "VCH_NO", "TABLE_ID", "ITEM_NAME", "QNTY_BILLED", "UNIT", "TOTAL_AMOUNT", "CANCEL_REASON", "CANCELLED_BY", "CANCELLED_ON"), "INV_VOUCHER_ITEM_ORDER")
                ->filter("MODULE_TYPE = ? AND IS_ACTIVE = ? AND CANCEL_REASON <> ? AND CANCELLED_ON BETWEEN ? AND ?", array("KOT", 0, "", $from, $to))
                ->order("CANCELLED_ON", "DESC")
                ->fetchAll();
        foreach ($cancelRows as $index => $row) {
            $tableId = intval($row["TABLE_ID"]);
            $cancelRows[$index]["TABLE_NAME"] = isset($tableNames[$tableId]) ? $tableNames[$tableId]["TABLE_NAME"] : "Table #" . $tableId;
            $cancelRows[$index]["CANCELLED_BY_NAME"] = intval($row["CANCELLED_BY"]) > 0 && isset($userNames[intval($row["CANCELLED_BY"])]) ? $userNames[intval($row["CANCELLED_BY"])] : "-";
        }
        $summary["CANCELLED_ITEM_COUNT"] = count($cancelRows);

        $tableResult = array_values($tableRows);
        usort($tableResult, function ($a, $b) {
            if (floatval($a["SALE_TOTAL"]) == floatval($b["SALE_TOTAL"])) {
                return strcmp($a["TABLE_NAME"], $b["TABLE_NAME"]);
            }
            return floatval($a["SALE_TOTAL"]) < floatval($b["SALE_TOTAL"]) ? 1 : -1;
        });

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["SUMMARY"] = $summary;
        $response["TABLES"] = $tableResult;
        $response["CANCELLATIONS"] = $cancelRows;
        $response["KOT_DELAY"] = $delayRows;
        $response["DATE_FROM"] = $from;
        $response["DATE_TO"] = $to;
        $this->send_response($response);
    }

    public function day_closing_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "SUMMARY" => array(), "PAYMENT_MODES" => array(), "REFUND_PAYMENT_MODES" => array(), "REFUND_TRANSACTIONS" => array(), "DELIVERY_MODES" => array(), "OPEN_TABLES" => array(), "OPEN_KOTS" => array(), "INVOICES" => array(), "VOIDED_BILLS" => array(), "REFUNDED_BILLS" => array(), "EXPENSES" => array(), "CLOSE_WARNINGS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $summaryOnly = isset($arr['summary_only']) && $arr['summary_only'] === '1';
        if ($summaryOnly && ((string) $auth->getId() !== (string) Session::getCompanyId() || !Session::is_login()
                || !Module::getStatus(Module::TABLE_ORDER) || !UserSettings::canRead(UserSettings::TABLE_ORDER))) {
            http_response_code(403);
            $this->send_response(array("SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"));
            return;
        }
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }
        // The report reads operational tables and refund accounting fields introduced through version 9.
        if (!$summaryOnly && !RmsMigrations::isApplied($this->database, self::REFUND_ACCOUNTING_SCHEMA_VERSION)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "RMS_MIGRATION_REQUIRED";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $tables = $db->select(array("ID", "TABLE_NAME", "TABLE_NUMBER", "SECTION", "STATUS", "CURRENT_GUEST_COUNT", "CURRENT_ORDER_ID", "CURRENT_BILLING_AMOUNT", "CURRENT_SERVICE_START"), tableName::TABLES)
                ->where(array("IS_ACTIVE" => 1))
                ->fetchAll();
        $tables = is_array($tables) ? $tables : array();
        $tableNames = array();
        $openTables = array();
        foreach ($tables as $table) {
            $tableId = intval($table["ID"]);
            $tableName = trim($table["TABLE_NAME"]) !== "" ? $table["TABLE_NAME"] : (trim($table["TABLE_NUMBER"]) !== "" ? "Table " . $table["TABLE_NUMBER"] : "Table #" . $tableId);
            $tableNames[$tableId] = $tableName;
            $status = $this->normalize_table_status(isset($table["STATUS"]) ? $table["STATUS"] : "");
            $billing = floatval(isset($table["CURRENT_BILLING_AMOUNT"]) ? $table["CURRENT_BILLING_AMOUNT"] : 0);
            $guests = intval(isset($table["CURRENT_GUEST_COUNT"]) ? $table["CURRENT_GUEST_COUNT"] : 0);
            if (in_array($status, array("OCCUPIED", "BILL_PRESENTED", "CHECK_PRESENTED", "CLEANING"), true) || $billing > 0 || $guests > 0) {
                $openTables[] = array(
                    "TABLE_ID" => $tableId,
                    "TABLE_NAME" => $tableName,
                    "SECTION" => isset($table["SECTION"]) ? $table["SECTION"] : "",
                    "STATUS" => $status,
                    "GUEST_COUNT" => $guests,
                    "BILLING_AMOUNT" => $billing,
                    "CURRENT_ORDER_ID" => isset($table["CURRENT_ORDER_ID"]) ? $table["CURRENT_ORDER_ID"] : "",
                    "SERVICE_START" => isset($table["CURRENT_SERVICE_START"]) ? $table["CURRENT_SERVICE_START"] : ""
                );
            }
        }

        $openKotFilter = "(VCH_TYPE = ? OR VCH_TYPE = ?) AND IS_ACTIVE = ? AND VCH_STATUS <> ? AND (CONVERT_ID = ? OR VCH_STATUS <> ?)";
        $openKotParams = array("KOT", "SALE", 1, "CANCELLED", 0, "BILLED");
        if ($summaryOnly) {
            $openKotCount = $db->select(array("COUNT(ID) AS TOTAL"), tableName::INV_VOUCHER_MASTER_ORDER)
                    ->filter($openKotFilter, $openKotParams)
                    ->fetchRow();
            $this->send_response(array(
                "SUCCESS" => 1,
                "SUMMARY" => array(
                    "OPEN_TABLE_COUNT" => count($openTables),
                    "OPEN_KOT_COUNT" => intval($openKotCount["TOTAL"]),
                ),
            ));
            return;
        }

        $users = $db->select(array("ID", "NAME"), tableName::T_USERS)->where(array("IS_ACTIVE" => 1))->fetchAll();
        $users = is_array($users) ? $users : array();
        $userNames = array();
        foreach ($users as $user) {
            $userNames[intval($user["ID"])] = trim($user["NAME"]) !== "" ? $user["NAME"] : "User #" . $user["ID"];
        }

        $kots = $db->select(array("ID", "VCH_NO", "LONGDATE", "CREATE_ON", "TABLE_ID", "WAITER_ID", "VCH_STATUS", "CONVERT_ID", "GRAND_TOTAL", "ITEM_COUNT", "GUEST_COUNT", "IS_ACTIVE"), tableName::INV_VOUCHER_MASTER_ORDER)
                ->filter("(VCH_TYPE = ? OR VCH_TYPE = ?) AND LONGDATE BETWEEN ? AND ?", array("KOT", "SALE", $from, $to))
                ->fetchAll();
        $kots = is_array($kots) ? $kots : array();

        $openKots = $db->select(array("ID", "VCH_NO", "LONGDATE", "CREATE_ON", "TABLE_ID", "WAITER_ID", "VCH_STATUS", "CONVERT_ID", "GRAND_TOTAL", "ITEM_COUNT", "GUEST_COUNT", "IS_ACTIVE"), tableName::INV_VOUCHER_MASTER_ORDER)
                ->filter($openKotFilter, $openKotParams)
                ->order("LONGDATE", "ASC")
                ->fetchAll();
        $openKots = is_array($openKots) ? $openKots : array();

        $sales = $db->select(array("ID", "VCH_NO", "LONGDATE", "TABLE_ID", "WAITER_ID", "GRAND_TOTAL", "RECEIPT_TO_CASH", "RECEIPT_TO_BANK", "RECEIPT_TO_GIFT_CARD", "RECEIPT_TOTAL", "OUTSTANDING_BALANCE", "CASH_DISC_AMOUNT", "TAX_AMOUNT", "ITEM_COUNT", "DELIVERY_MODE", "BUYER_NAME", "BUYER_PHONE_NO", "TIP_AMOUNT", "TIP_PAYMENT_MODE", "SERVICE_CHARGE_AMOUNT", "SERVICE_CHARGE_PERCENTAGE", "VCH_STATUS", "CREATE_BY", "UPDATE_BY", "IS_ACTIVE"), tableName::T_INV_VOUCHER_MASTER)
                ->filter("(VCH_GROUP = ? OR VCH_GROUP = ?) AND IS_ACTIVE = ? AND (VCH_STATUS IS NULL OR (VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ?)) AND LONGDATE BETWEEN ? AND ?", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, "CANCELLED", "VOID", "REFUNDED", $from, $to))
                ->fetchAll();
        $sales = is_array($sales) ? $sales : array();

        $voidedBills = $db->select(array("ID", "VCH_NO", "LONGDATE", "TABLE_ID", "GRAND_TOTAL", "RECEIPT_TOTAL", "CANCEL_REASON", "CANCELLED_ON", "VOID_APPROVED_BY", "VOID_APPROVED_NAME", "IS_ACTIVE", "VCH_STATUS"), tableName::T_INV_VOUCHER_MASTER)
                ->filter("(VCH_GROUP = ? OR VCH_GROUP = ?) AND CANCELLED_ON BETWEEN ? AND ? AND (VCH_STATUS = ? OR VCH_STATUS = ? OR IS_ACTIVE = ?)", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, $from, $to, "VOID", "CANCELLED", 0))
                ->order("CANCELLED_ON", "DESC")
                ->fetchAll();
        $voidedBills = is_array($voidedBills) ? $voidedBills : array();
        $refundedBills = $db->select(array("ID", "VCH_NO", "LONGDATE", "TABLE_ID", "GRAND_TOTAL", "RECEIPT_TOTAL", "RETURN_VCH_AMOUNT", "RETURN_VCH_TYPE", "RETURN_VCH_NO", "RETURN_ADJUSTED_BY", "RETURN_ADJUSTED_ON", "CANCEL_REASON", "VCH_STATUS"), tableName::T_INV_VOUCHER_MASTER)
                ->filter("(VCH_GROUP = ? OR VCH_GROUP = ?) AND VCH_STATUS IN (?, ?) AND RETURN_ADJUSTED_ON BETWEEN ? AND ?", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, "REFUNDED", "PARTIALLY_REFUNDED", $from, $to))
                ->order("RETURN_ADJUSTED_ON", "DESC")
                ->fetchAll();
        $refundedBills = is_array($refundedBills) ? $refundedBills : array();
        $refundLedgerByInvoice = array();
        $refundLedgerRows = array();
        $refundLedgerCount = 0;
        $refundModeTotals = array();
        $refundLedgerRows = $db->select(array("INVOICE_ID", "REFUND_REFERENCE", "REFUND_TYPE", "RETURN_VOUCHER_NO", "REFUND_MODE", "REFUND_AMOUNT", "REFUND_REASON", "STOCK_ACTION", "APPROVED_BY", "APPROVED_ON", "REFUNDED_BY", "REFUNDED_ON", "ACCOUNTING_VOUCHER_ID", "ACCOUNTING_VOUCHER_NO", "ACCOUNTING_STATUS", "TRACE_ID", "OPERATION_UUID"), tableName::RMS_REFUNDS)
                ->filter("STATUS = ? AND IS_ACTIVE = 1 AND REFUNDED_ON BETWEEN ? AND ?", array("COMPLETED", $from, $to))
                ->fetchAll();
        foreach (is_array($refundLedgerRows) ? $refundLedgerRows : array() as $refundLedgerRow) {
            $invoiceId = intval(isset($refundLedgerRow["INVOICE_ID"]) ? $refundLedgerRow["INVOICE_ID"] : 0);
            $mode = strtoupper(trim(isset($refundLedgerRow["REFUND_MODE"]) ? $refundLedgerRow["REFUND_MODE"] : "OTHER"));
            $mode = $mode !== "" ? $mode : "OTHER";
            $amount = round(max(0, floatval(isset($refundLedgerRow["REFUND_AMOUNT"]) ? $refundLedgerRow["REFUND_AMOUNT"] : 0)), 2);
            if ($invoiceId > 0) {
                if (!isset($refundLedgerByInvoice[$invoiceId])) {
                    $refundLedgerByInvoice[$invoiceId] = array();
                }
                $refundLedgerByInvoice[$invoiceId][] = $refundLedgerRow;
            }
            if (!isset($refundModeTotals[$mode])) {
                $refundModeTotals[$mode] = 0;
            }
            $refundModeTotals[$mode] += $amount;
            $refundLedgerCount++;
        }
        foreach ($refundModeTotals as $mode => $amount) {
            $refundModeTotals[$mode] = round($amount, 2);
        }
        $refundCashTotal = isset($refundModeTotals["CASH"]) ? floatval($refundModeTotals["CASH"]) : 0.0;
        $expenses = $this->rms_expense_rows($from, $to);

        $saleGuests = array();
        $summary = array(
            "KOT_COUNT" => count($kots),
            "OPEN_KOT_COUNT" => count($openKots),
            "OPEN_TABLE_COUNT" => count($openTables),
            "INVOICE_COUNT" => count($sales),
            "PAID_INVOICE_COUNT" => 0,
            "PARTIAL_INVOICE_COUNT" => 0,
            "UNPAID_INVOICE_COUNT" => 0,
            "SALE_TOTAL" => 0,
            "CASH_TOTAL" => 0,
            "BANK_TOTAL" => 0,
            "GIFT_CARD_TOTAL" => 0,
            "RECEIPT_TOTAL" => 0,
            "OUTSTANDING_TOTAL" => 0,
            "DISCOUNT_TOTAL" => 0,
            "TAX_TOTAL" => 0,
            "TIP_TOTAL" => 0,
            "CASH_TIP_TOTAL" => 0,
            "SERVICE_CHARGE_TOTAL" => 0,
            "EXPENSE_TOTAL" => 0,
            "CASH_EXPENSE_TOTAL" => 0,
            "NET_CASH_TOTAL" => 0,
            "NET_COLLECTION_AFTER_EXPENSE" => 0,
            "GUEST_COUNT" => 0,
            "AVG_BILL_PER_COVER" => 0,
            "VOID_BILL_COUNT" => count($voidedBills),
            "VOID_BILL_TOTAL" => 0,
            "REFUND_BILL_COUNT" => count($refundedBills),
            "REFUND_BILL_TOTAL" => 0,
            "REFUND_LEDGER_COUNT" => $refundLedgerCount,
            "REFUND_LEDGER_TOTAL" => round(array_sum($refundModeTotals), 2),
            "REFUND_MODE_TOTALS" => $refundModeTotals,
            "REFUND_CASH_TOTAL" => round($refundCashTotal, 2)
        );

        foreach ($kots as $kot) {
            if (intval($kot["CONVERT_ID"]) > 0) {
                $saleId = intval($kot["CONVERT_ID"]);
                $kotGuests = intval($kot["GUEST_COUNT"]);
                if (!isset($saleGuests[$saleId])) {
                    $saleGuests[$saleId] = $kotGuests;
                } else {
                    $saleGuests[$saleId] = max($saleGuests[$saleId], $kotGuests);
                }
            }
        }

        $saleIdsMissingGuests = array();
        foreach ($sales as $sale) {
            $sid = intval($sale["ID"]);
            if (!isset($saleGuests[$sid])) {
                $saleIdsMissingGuests[] = $sid;
            }
        }
        if (!empty($saleIdsMissingGuests)) {
            $missingPlaceholders = implode(',', array_fill(0, count($saleIdsMissingGuests), '?'));
            $extraKotGuests = $db->select(array("CONVERT_ID", "GUEST_COUNT"), tableName::INV_VOUCHER_MASTER_ORDER)
                    ->filter("CONVERT_ID IN ($missingPlaceholders)", array_values($saleIdsMissingGuests))
                    ->fetchAll();
            if (is_array($extraKotGuests)) {
                foreach ($extraKotGuests as $extra) {
                    $sid = intval($extra["CONVERT_ID"]);
                    $kg = intval($extra["GUEST_COUNT"]);
                    if (!isset($saleGuests[$sid])) {
                        $saleGuests[$sid] = $kg;
                    } else {
                        $saleGuests[$sid] = max($saleGuests[$sid], $kg);
                    }
                }
            }
        }

        $paymentModes = array(
            array("MODE" => "Cash", "AMOUNT" => 0),
            array("MODE" => "Bank / Card / UPI", "AMOUNT" => 0),
            array("MODE" => "Wallet / Gift Card", "AMOUNT" => 0)
        );
        $deliveryModes = array();
        $invoiceRows = array();
        foreach ($sales as $sale) {
            $saleId = intval($sale["ID"]);
            $grand = floatval($sale["GRAND_TOTAL"]);
            $cash = floatval($sale["RECEIPT_TO_CASH"]);
            $bank = floatval($sale["RECEIPT_TO_BANK"]);
            $gift = floatval($sale["RECEIPT_TO_GIFT_CARD"]);
            $receipt = floatval($sale["RECEIPT_TOTAL"]);
            $due = max(0, floatval($sale["OUTSTANDING_BALANCE"]));
            $discount = floatval($sale["CASH_DISC_AMOUNT"]);
            $tax = floatval($sale["TAX_AMOUNT"]);
            $tip = floatval($sale["TIP_AMOUNT"]);
            $serviceCharge = floatval($sale["SERVICE_CHARGE_AMOUNT"]);
            $tipMode = $this->sanitize_expense_payment_mode(isset($sale["TIP_PAYMENT_MODE"]) ? $sale["TIP_PAYMENT_MODE"] : "CASH");
            $guests = isset($saleGuests[$saleId]) && intval($saleGuests[$saleId]) > 0
                ? intval($saleGuests[$saleId])
                : (intval($sale["TABLE_ID"]) > 0 ? 1 : 0);
            $mode = $this->cashier_mode_label(isset($sale["DELIVERY_MODE"]) ? $sale["DELIVERY_MODE"] : "");
            if (!isset($deliveryModes[$mode])) {
                $deliveryModes[$mode] = array("MODE" => $mode, "INVOICE_COUNT" => 0, "SALE_TOTAL" => 0, "RECEIPT_TOTAL" => 0, "OUTSTANDING_TOTAL" => 0);
            }
            $deliveryModes[$mode]["INVOICE_COUNT"] ++;
            $deliveryModes[$mode]["SALE_TOTAL"] += $grand;
            $deliveryModes[$mode]["RECEIPT_TOTAL"] += $receipt;
            $deliveryModes[$mode]["OUTSTANDING_TOTAL"] += $due;

            if ($due <= 0 && $receipt > 0) {
                $paymentStatus = "PAID";
                $summary["PAID_INVOICE_COUNT"] ++;
            } elseif ($receipt > 0 && $due > 0) {
                $paymentStatus = "PARTIAL";
                $summary["PARTIAL_INVOICE_COUNT"] ++;
            } else {
                $paymentStatus = "UNPAID";
                $summary["UNPAID_INVOICE_COUNT"] ++;
            }

            $summary["SALE_TOTAL"] += $grand;
            $summary["CASH_TOTAL"] += $cash;
            $summary["BANK_TOTAL"] += $bank;
            $summary["GIFT_CARD_TOTAL"] += $gift;
            $summary["RECEIPT_TOTAL"] += $receipt;
            $summary["OUTSTANDING_TOTAL"] += $due;
            $summary["DISCOUNT_TOTAL"] += $discount;
            $summary["TAX_TOTAL"] += $tax;
            $summary["TIP_TOTAL"] += $tip;
            $summary["SERVICE_CHARGE_TOTAL"] += $serviceCharge;
            if ($tipMode === "CASH") {
                $summary["CASH_TIP_TOTAL"] += $tip;
            }
            $summary["GUEST_COUNT"] += $guests;

            $invoiceRows[] = array(
                "ID" => $saleId,
                "VCH_NO" => $sale["VCH_NO"],
                "LONGDATE" => intval($sale["LONGDATE"]),
                "TABLE_ID" => intval($sale["TABLE_ID"]),
                "TABLE_NAME" => isset($tableNames[intval($sale["TABLE_ID"])]) ? $tableNames[intval($sale["TABLE_ID"])] : "No Table",
                "DELIVERY_MODE" => $mode,
                "CUSTOMER" => trim(isset($sale["BUYER_NAME"]) ? $sale["BUYER_NAME"] : ""),
                "PHONE" => trim(isset($sale["BUYER_PHONE_NO"]) ? $sale["BUYER_PHONE_NO"] : ""),
                "ITEM_COUNT" => intval($sale["ITEM_COUNT"]),
                "GUEST_COUNT" => $guests,
                "GRAND_TOTAL" => $grand,
                "DISCOUNT_AMOUNT" => $discount,
                "TAX_AMOUNT" => $tax,
                "RECEIPT_TO_CASH" => $cash,
                "RECEIPT_TO_BANK" => $bank,
                "RECEIPT_TO_GIFT_CARD" => $gift,
                "RECEIPT_TOTAL" => $receipt,
                "OUTSTANDING_BALANCE" => $due,
                "TIP_AMOUNT" => $tip,
                "TIP_PAYMENT_MODE" => $tipMode,
                "SERVICE_CHARGE_AMOUNT" => $serviceCharge,
                "PAYMENT_STATUS" => $paymentStatus,
                "CREATE_BY" => intval(isset($sale["CREATE_BY"]) ? $sale["CREATE_BY"] : 0),
                "CREATE_BY_NAME" => intval(isset($sale["CREATE_BY"]) ? $sale["CREATE_BY"] : 0) > 0 && isset($userNames[intval($sale["CREATE_BY"])]) ? $userNames[intval($sale["CREATE_BY"])] : "-",
                "UPDATE_BY" => intval(isset($sale["UPDATE_BY"]) ? $sale["UPDATE_BY"] : 0),
                "UPDATE_BY_NAME" => intval(isset($sale["UPDATE_BY"]) ? $sale["UPDATE_BY"] : 0) > 0 && isset($userNames[intval($sale["UPDATE_BY"])]) ? $userNames[intval($sale["UPDATE_BY"])] : "-"
            );
        }

        foreach ($voidedBills as $index => $bill) {
            $tableId = intval($bill["TABLE_ID"]);
            $voidedBills[$index]["TABLE_NAME"] = isset($tableNames[$tableId]) ? $tableNames[$tableId] : "No Table";
            $summary["VOID_BILL_TOTAL"] += floatval($bill["GRAND_TOTAL"]);
        }

        $refundedBillsById = array();
        foreach ($refundedBills as $bill) {
            $refundedBillId = intval(isset($bill["ID"]) ? $bill["ID"] : 0);
            if ($refundedBillId > 0) {
                $refundedBillsById[$refundedBillId] = $bill;
            }
        }
        foreach ($refundedBills as $index => $bill) {
            $tableId = intval($bill["TABLE_ID"]);
            $refundedBills[$index]["TABLE_NAME"] = isset($tableNames[$tableId]) ? $tableNames[$tableId] : "No Table";
            $refundedInvoiceId = intval(isset($bill["ID"]) ? $bill["ID"] : 0);
            if ($refundedInvoiceId > 0) {
                $refundedBillsById[$refundedInvoiceId] = $refundedBills[$index];
            }
            if (isset($refundLedgerByInvoice[$refundedInvoiceId])) {
                $ledgerRows = $refundLedgerByInvoice[$refundedInvoiceId];
                $ledger = end($ledgerRows);
                $refundedBills[$index]["REFUND_MODE"] = isset($ledger["REFUND_MODE"]) ? $ledger["REFUND_MODE"] : "OTHER";
                $refundedBills[$index]["REFUND_REFERENCE"] = isset($ledger["REFUND_REFERENCE"]) ? $ledger["REFUND_REFERENCE"] : "";
                $refundedBills[$index]["REFUNDED_BY"] = intval(isset($ledger["REFUNDED_BY"]) ? $ledger["REFUNDED_BY"] : 0);
                $refundedBills[$index]["REFUNDED_ON"] = intval(isset($ledger["REFUNDED_ON"]) ? $ledger["REFUNDED_ON"] : 0);
                $ledgerBillTotal = 0.0;
                foreach ($ledgerRows as $ledgerRow) {
                    $ledgerBillTotal += floatval(isset($ledgerRow["REFUND_AMOUNT"]) ? $ledgerRow["REFUND_AMOUNT"] : 0);
                }
                $summary["REFUND_BILL_TOTAL"] += $ledgerBillTotal;
                continue;
            }
            $summary["REFUND_BILL_TOTAL"] += floatval(isset($bill["RETURN_VCH_AMOUNT"]) ? $bill["RETURN_VCH_AMOUNT"] : 0);
        }

        $refundTransactions = array();
        $ledgerInvoiceIds = array();
        foreach (is_array($refundLedgerRows) ? $refundLedgerRows : array() as $refundLedgerRow) {
            $refundInvoiceId = intval(isset($refundLedgerRow["INVOICE_ID"]) ? $refundLedgerRow["INVOICE_ID"] : 0);
            $refundBill = isset($refundedBillsById[$refundInvoiceId]) ? $refundedBillsById[$refundInvoiceId] : array();
            if ($refundInvoiceId > 0) {
                $ledgerInvoiceIds[$refundInvoiceId] = true;
            }
            $refundTransactions[] = array(
                "INVOICE_ID" => $refundInvoiceId,
                "VCH_NO" => isset($refundBill["VCH_NO"]) ? $refundBill["VCH_NO"] : "",
                "VCH_STATUS" => isset($refundBill["VCH_STATUS"]) ? $refundBill["VCH_STATUS"] : "",
                "TABLE_NAME" => isset($refundBill["TABLE_NAME"]) ? $refundBill["TABLE_NAME"] : "No Table",
                "REFUND_TYPE" => isset($refundLedgerRow["REFUND_TYPE"]) ? $refundLedgerRow["REFUND_TYPE"] : "FULL",
                "RETURN_VOUCHER_NO" => isset($refundLedgerRow["RETURN_VOUCHER_NO"]) ? $refundLedgerRow["RETURN_VOUCHER_NO"] : "",
                "REFUND_REFERENCE" => isset($refundLedgerRow["REFUND_REFERENCE"]) ? $refundLedgerRow["REFUND_REFERENCE"] : "",
                "REFUND_MODE" => isset($refundLedgerRow["REFUND_MODE"]) ? $refundLedgerRow["REFUND_MODE"] : "OTHER",
                "REFUND_AMOUNT" => round(max(0, floatval(isset($refundLedgerRow["REFUND_AMOUNT"]) ? $refundLedgerRow["REFUND_AMOUNT"] : 0)), 2),
                "REFUND_REASON" => isset($refundLedgerRow["REFUND_REASON"]) ? $refundLedgerRow["REFUND_REASON"] : "",
                "STOCK_ACTION" => isset($refundLedgerRow["STOCK_ACTION"]) ? $refundLedgerRow["STOCK_ACTION"] : "NONE",
                "APPROVED_BY" => intval(isset($refundLedgerRow["APPROVED_BY"]) ? $refundLedgerRow["APPROVED_BY"] : 0),
                "APPROVED_ON" => intval(isset($refundLedgerRow["APPROVED_ON"]) ? $refundLedgerRow["APPROVED_ON"] : 0),
                "REFUNDED_BY" => intval(isset($refundLedgerRow["REFUNDED_BY"]) ? $refundLedgerRow["REFUNDED_BY"] : 0),
                "REFUNDED_ON" => intval(isset($refundLedgerRow["REFUNDED_ON"]) ? $refundLedgerRow["REFUNDED_ON"] : 0),
                "ACCOUNTING_VOUCHER_ID" => intval(isset($refundLedgerRow["ACCOUNTING_VOUCHER_ID"]) ? $refundLedgerRow["ACCOUNTING_VOUCHER_ID"] : 0),
                "ACCOUNTING_VOUCHER_NO" => isset($refundLedgerRow["ACCOUNTING_VOUCHER_NO"]) ? $refundLedgerRow["ACCOUNTING_VOUCHER_NO"] : "",
                "ACCOUNTING_STATUS" => isset($refundLedgerRow["ACCOUNTING_STATUS"]) ? $refundLedgerRow["ACCOUNTING_STATUS"] : "PENDING",
                "TRACE_ID" => isset($refundLedgerRow["TRACE_ID"]) ? $refundLedgerRow["TRACE_ID"] : "",
                "OPERATION_UUID" => isset($refundLedgerRow["OPERATION_UUID"]) ? $refundLedgerRow["OPERATION_UUID"] : "",
                "LEGACY_FALLBACK" => 0
            );
        }
        foreach (is_array($refundedBills) ? $refundedBills : array() as $refundBill) {
            $refundInvoiceId = intval(isset($refundBill["ID"]) ? $refundBill["ID"] : 0);
            if ($refundInvoiceId <= 0 || isset($ledgerInvoiceIds[$refundInvoiceId])) {
                continue;
            }
            $refundTransactions[] = array(
                "INVOICE_ID" => $refundInvoiceId,
                "VCH_NO" => isset($refundBill["VCH_NO"]) ? $refundBill["VCH_NO"] : "",
                "VCH_STATUS" => isset($refundBill["VCH_STATUS"]) ? $refundBill["VCH_STATUS"] : "",
                "TABLE_NAME" => isset($refundBill["TABLE_NAME"]) ? $refundBill["TABLE_NAME"] : "No Table",
                "REFUND_TYPE" => "LEGACY",
                "RETURN_VOUCHER_NO" => isset($refundBill["RETURN_VCH_NO"]) ? $refundBill["RETURN_VCH_NO"] : "",
                "REFUND_REFERENCE" => isset($refundBill["RETURN_VCH_NO"]) ? $refundBill["RETURN_VCH_NO"] : "",
                "REFUND_MODE" => "LEGACY",
                "REFUND_AMOUNT" => round(max(0, floatval(isset($refundBill["RETURN_VCH_AMOUNT"]) ? $refundBill["RETURN_VCH_AMOUNT"] : 0)), 2),
                "REFUND_REASON" => isset($refundBill["CANCEL_REASON"]) ? $refundBill["CANCEL_REASON"] : "",
                "STOCK_ACTION" => "UNKNOWN",
                "APPROVED_BY" => 0,
                "APPROVED_ON" => 0,
                "REFUNDED_BY" => intval(isset($refundBill["RETURN_ADJUSTED_BY"]) ? $refundBill["RETURN_ADJUSTED_BY"] : 0),
                "REFUNDED_ON" => intval(isset($refundBill["RETURN_ADJUSTED_ON"]) ? $refundBill["RETURN_ADJUSTED_ON"] : 0),
                "ACCOUNTING_VOUCHER_ID" => 0,
                "ACCOUNTING_VOUCHER_NO" => "",
                "ACCOUNTING_STATUS" => "LEGACY",
                "TRACE_ID" => "",
                "OPERATION_UUID" => "",
                "LEGACY_FALLBACK" => 1
            );
        }

        foreach ($openKots as $index => $kot) {
            $tableId = intval($kot["TABLE_ID"]);
            $openKots[$index]["TABLE_NAME"] = isset($tableNames[$tableId]) ? $tableNames[$tableId] : "No Table";
            $waiterId = intval(isset($kot["WAITER_ID"]) ? $kot["WAITER_ID"] : 0);
            $openKots[$index]["WAITER_NAME"] = $waiterId > 0 && isset($userNames[$waiterId]) ? $userNames[$waiterId] : "-";
        }

        foreach ($expenses as $expense) {
            $amount = floatval($expense["AMOUNT"]);
            $summary["EXPENSE_TOTAL"] += $amount;
            if (strtoupper(trim($expense["PAYMENT_MODE"])) === "CASH") {
                $summary["CASH_EXPENSE_TOTAL"] += $amount;
            }
        }

        $paymentModes[0]["AMOUNT"] = $summary["CASH_TOTAL"];
        $paymentModes[1]["AMOUNT"] = $summary["BANK_TOTAL"];
        $paymentModes[2]["AMOUNT"] = $summary["GIFT_CARD_TOTAL"];
        $refundPaymentModes = array();
        foreach ($refundModeTotals as $mode => $amount) {
            $refundPaymentModes[] = array("MODE" => $mode, "AMOUNT" => round($amount, 2));
        }
        $summary["REFUND_BILL_TOTAL"] = round(floatval($summary["REFUND_BILL_TOTAL"]), 2);
        $summary["NET_CASH_TOTAL"] = round(floatval($summary["CASH_TOTAL"]) + floatval($summary["CASH_TIP_TOTAL"]) - floatval($summary["REFUND_CASH_TOTAL"]) - floatval($summary["CASH_EXPENSE_TOTAL"]), 2);
        $summary["NET_COLLECTION_AFTER_EXPENSE"] = round(floatval($summary["RECEIPT_TOTAL"]) + floatval($summary["TIP_TOTAL"]) - floatval($summary["REFUND_BILL_TOTAL"]) - floatval($summary["EXPENSE_TOTAL"]), 2);
        $summary["AVG_BILL_PER_COVER"] = intval($summary["GUEST_COUNT"]) > 0 ? round(floatval($summary["SALE_TOTAL"]) / intval($summary["GUEST_COUNT"]), 2) : 0;

        $warnings = array();
        if (intval($summary["OPEN_KOT_COUNT"]) > 0) {
            $warnings[] = intval($summary["OPEN_KOT_COUNT"]) . " unbilled KOT still open";
        }
        if (intval($summary["OPEN_TABLE_COUNT"]) > 0) {
            $warnings[] = intval($summary["OPEN_TABLE_COUNT"]) . " table still not available";
        }
        if (floatval($summary["OUTSTANDING_TOTAL"]) > 0) {
            $warnings[] = "Outstanding balance " . round(floatval($summary["OUTSTANDING_TOTAL"]), 2);
        }
        if (intval($summary["VOID_BILL_COUNT"]) > 0) {
            $warnings[] = intval($summary["VOID_BILL_COUNT"]) . " bill voided today";
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["SUMMARY"] = $summary;
        $response["PAYMENT_MODES"] = $paymentModes;
        $response["REFUND_PAYMENT_MODES"] = $refundPaymentModes;
        $response["REFUND_TRANSACTIONS"] = $refundTransactions;
        $response["DELIVERY_MODES"] = array_values($deliveryModes);
        $response["OPEN_TABLES"] = $openTables;
        $response["OPEN_KOTS"] = $openKots;
        $response["INVOICES"] = $invoiceRows;
        $response["VOIDED_BILLS"] = $voidedBills;
        $response["REFUNDED_BILLS"] = $refundedBills;
        $response["EXPENSES"] = $expenses;
        $response["CLOSE_WARNINGS"] = $warnings;
        $response["DATE_FROM"] = $from;
        $response["DATE_TO"] = $to;
        $this->send_response($response);
    }

    public function day_close() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }
        if (!RmsAuthorization::canManage()) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PERMISSION_DENIED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $operationResponse = $this->begin_operation("day_close", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $closeDate = trim(isset($arr["CLOSE_DATE"]) ? $arr["CLOSE_DATE"] : (isset($arr["DATE"]) ? $arr["DATE"] : date("Y-m-d")));
        $allowWarnings = isset($arr["ALLOW_OPEN_OPERATIONS"]) && (intval($arr["ALLOW_OPEN_OPERATIONS"]) === 1 || strtolower(trim($arr["ALLOW_OPEN_OPERATIONS"])) === "true");
        $reason = trim(isset($arr["REASON"]) ? $arr["REASON"] : "");

        try {
            $result = RmsDayCloseService::close($this->database, $closeDate, $this->userId, $allowWarnings, $reason);
            $response = is_array($result) ? $result : $response;
            if (isset($response["MESSAGE"]) && !isset($response["MASSAGE"])) {
                $response["MASSAGE"] = $response["MESSAGE"];
            }
        } catch (Throwable $e) {
            error_log("RMS day close failed: " . $e->getMessage());
            $errorCode = $e->getMessage();
            $response["MASSAGE"] = $response["MESSAGE"] = in_array($errorCode, array(
                "INVALID_CLOSE_DATE",
                "RMS_APPROVAL_WRITE_FAILED",
                "DAY_CLOSE_SNAPSHOT_UPDATE_FAILED"
            ), true) ? $errorCode : "DAY_CLOSE_FAILED";
        }
        $this->send_response($response);
    }

    public function day_close_reopen() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }
        if (!RmsAuthorization::canManage()) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PERMISSION_DENIED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $operationResponse = $this->begin_operation("day_close_reopen", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $closeDate = trim(isset($arr["CLOSE_DATE"]) ? $arr["CLOSE_DATE"] : (isset($arr["DATE"]) ? $arr["DATE"] : ""));
        $reason = trim(isset($arr["REASON"]) ? $arr["REASON"] : (isset($arr["REOPEN_REASON"]) ? $arr["REOPEN_REASON"] : ""));

        try {
            $result = RmsDayCloseService::reopen($this->database, $closeDate, $this->userId, $reason);
            $response = is_array($result) ? $result : $response;
            if (isset($response["MESSAGE"]) && !isset($response["MASSAGE"])) {
                $response["MASSAGE"] = $response["MESSAGE"];
            }
        } catch (Throwable $e) {
            error_log("RMS day reopen failed: " . $e->getMessage());
            $errorCode = $e->getMessage();
            $response["MASSAGE"] = $response["MESSAGE"] = in_array($errorCode, array(
                "INVALID_CLOSE_DATE",
                "RMS_APPROVAL_WRITE_FAILED",
                "DAY_REOPEN_FAILED"
            ), true) ? $errorCode : "DAY_REOPEN_FAILED";
        }
        $this->send_response($response);
    }

    public function sale_inventory_account_reconciliation() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "SUMMARY" => array(), "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }
        $tolerance = 0.05;

        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();
        $this->ensure_sale_master_columns();
        $this->ensure_recipe_tables();

        $db = new DbCompanyLoader($this->database);
        $tables = $db->select(array("ID", "TABLE_NAME", "TABLE_NUMBER", "SECTION"), tableName::TABLES)
                ->where(array("IS_ACTIVE" => 1))
                ->fetchAll();
        $tableNames = array();
        foreach (is_array($tables) ? $tables : array() as $table) {
            $tableId = intval($table["ID"]);
            $name = trim(isset($table["TABLE_NAME"]) ? $table["TABLE_NAME"] : "");
            if ($name === "" && trim(isset($table["TABLE_NUMBER"]) ? $table["TABLE_NUMBER"] : "") !== "") {
                $name = "Table " . trim($table["TABLE_NUMBER"]);
            }
            $tableNames[$tableId] = $name !== "" ? $name : "Table #" . $tableId;
        }

        $sales = $db->select(array("ID", "VCH_NO", "LONGDATE", "TABLE_ID", "DELIVERY_MODE", "BUYER_NAME", "BUYER_PHONE_NO", "GRAND_TOTAL", "TOTAL_AMOUNT", "RECEIPT_TOTAL", "RECEIPT_TO_CASH", "RECEIPT_TO_BANK", "RECEIPT_TO_GIFT_CARD", "OUTSTANDING_BALANCE", "ITEM_COUNT", "VCH_STATUS", "IS_ACTIVE"), tableName::T_INV_VOUCHER_MASTER)
                ->filter("(VCH_GROUP = ? OR VCH_GROUP = ?) AND IS_ACTIVE = ? AND LONGDATE BETWEEN ? AND ?", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, $from, $to))
                ->order("LONGDATE", "DESC")
                ->fetchAll();
        $sales = is_array($sales) ? $sales : array();

        $summary = array(
            "INVOICE_COUNT" => count($sales),
            "OK_COUNT" => 0,
            "ISSUE_COUNT" => 0,
            "KOT_MISMATCH_COUNT" => 0,
            "ITEM_MISMATCH_COUNT" => 0,
            "PAYMENT_MISMATCH_COUNT" => 0,
            "LEDGER_MISMATCH_COUNT" => 0,
            "STOCK_MISSING_COUNT" => 0,
            "SALE_TOTAL" => 0,
            "KOT_TOTAL" => 0,
            "RECEIPT_TOTAL" => 0,
            "LEDGER_DIFF_TOTAL" => 0,
            "STOCK_AMOUNT_TOTAL" => 0
        );

        $rows = array();
        foreach ($sales as $sale) {
            $saleId = intval($sale["ID"]);
            $saleGrand = round(floatval($sale["GRAND_TOTAL"]), 2);
            $receiptTotal = round(floatval($sale["RECEIPT_TOTAL"]), 2);
            $outstanding = round(floatval($sale["OUTSTANDING_BALANCE"]), 2);

            $kotRows = $db->select(array("ID", "VCH_NO", "GRAND_TOTAL", "ITEM_COUNT", "VCH_STATUS", "IS_ACTIVE"), tableName::INV_VOUCHER_MASTER_ORDER)
                    ->filter("CONVERT_ID = ?", array($saleId))
                    ->fetchAll();
            $kotRows = is_array($kotRows) ? $kotRows : array();
            $kotTotal = 0;
            $kotNos = array();
            foreach ($kotRows as $kot) {
                if (intval($kot["IS_ACTIVE"]) > 0 && strtoupper(trim($kot["VCH_STATUS"])) === "BILLED") {
                    $kotTotal += floatval($kot["GRAND_TOTAL"]);
                    $kotNos[] = $kot["VCH_NO"];
                }
            }

            $itemSummary = $db->select(array(
                        "COUNT(ID) AS ITEM_ROW_COUNT",
                        "COALESCE(SUM(TOTAL_AMOUNT),0) AS ITEM_TOTAL",
                        "COALESCE(SUM(TOTAL_TAX_AMOUNT),0) AS ITEM_TAX",
                        "COALESCE(SUM(COST_TOTAL),0) AS ITEM_COST"
                            ), tableName::T_INV_VOUCHER)
                    ->filter("MASTER_ID = ? AND (VOUCHER_GROUP = ? OR VOUCHER_GROUP = ?) AND IS_ACTIVE = ? AND ITEM_ID > ?", array($saleId, voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, 0))
                    ->fetchRow();
            $itemSummary = $itemSummary ? $itemSummary : array();
            $itemTotal = round(floatval(isset($itemSummary["ITEM_TOTAL"]) ? $itemSummary["ITEM_TOTAL"] : 0), 2);
            $itemRows = intval(isset($itemSummary["ITEM_ROW_COUNT"]) ? $itemSummary["ITEM_ROW_COUNT"] : 0);

            $ledgerSummary = $db->select(array(
                        "COUNT(ID) AS LEDGER_ROW_COUNT",
                        "COALESCE(SUM(DEBIT),0) AS LEDGER_DEBIT",
                        "COALESCE(SUM(CREDIT),0) AS LEDGER_CREDIT"
                            ), tableName::T_INV_VOUCHER)
                    ->filter("MODULE_ID = ? AND VCH_INV_ID = ? AND (VOUCHER_GROUP = ? OR VOUCHER_GROUP = ?) AND IS_ACTIVE = ? AND LEDGER_ID_AC > ?", array($saleId, $saleId, voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, 0))
                    ->fetchRow();
            $ledgerSummary = $ledgerSummary ? $ledgerSummary : array();
            $ledgerDebit = round(floatval(isset($ledgerSummary["LEDGER_DEBIT"]) ? $ledgerSummary["LEDGER_DEBIT"] : 0), 2);
            $ledgerCredit = round(floatval(isset($ledgerSummary["LEDGER_CREDIT"]) ? $ledgerSummary["LEDGER_CREDIT"] : 0), 2);
            $ledgerDiff = round($ledgerDebit - $ledgerCredit, 2);
            $ledgerRows = intval(isset($ledgerSummary["LEDGER_ROW_COUNT"]) ? $ledgerSummary["LEDGER_ROW_COUNT"] : 0);

            $stockSummary = $db->select(array(
                        "COUNT(ID) AS STOCK_ROW_COUNT",
                        "COALESCE(SUM(QNTY),0) AS STOCK_QNTY",
                        "COALESCE(SUM(AMOUNT),0) AS STOCK_AMOUNT"
                            ), tableName::T_RMS_RECIPE_STOCK_MOVEMENTS)
                    ->filter("SALE_MASTER_ID = ? AND DIRECTION = ? AND IS_ACTIVE = ? AND IS_REVERSED = ?", array($saleId, "OUT", 1, 0))
                    ->fetchRow();
            $stockSummary = $stockSummary ? $stockSummary : array();
            $stockRows = intval(isset($stockSummary["STOCK_ROW_COUNT"]) ? $stockSummary["STOCK_ROW_COUNT"] : 0);
            $stockAmount = round(floatval(isset($stockSummary["STOCK_AMOUNT"]) ? $stockSummary["STOCK_AMOUNT"] : 0), 2);

            $saleItems = $db->select(array("ID", "ITEM_ID", "PRICING_ID", "ITEM_NAME", "QNTY_BILLED"), tableName::T_INV_VOUCHER)
                    ->filter("MASTER_ID = ? AND (VOUCHER_GROUP = ? OR VOUCHER_GROUP = ?) AND IS_ACTIVE = ? AND ITEM_ID > ?", array($saleId, voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, 0))
                    ->fetchAll();
            $saleItems = is_array($saleItems) ? $saleItems : array();
            $recipeItemCount = 0;
            foreach ($saleItems as $item) {
                if ($this->active_recipe_for_pricing(intval($item["PRICING_ID"]))) {
                    $recipeItemCount++;
                }
            }

            $issues = array();
            if (count($kotRows) === 0) {
                $issues[] = "KOT link missing";
                $summary["KOT_MISMATCH_COUNT"] ++;
            } elseif ($kotTotal > 0 && abs(round($kotTotal, 2) - $saleGrand) > $tolerance) {
                $issues[] = "KOT total differs";
                $summary["KOT_MISMATCH_COUNT"] ++;
            }
            if (abs($itemTotal - round(floatval($sale["TOTAL_AMOUNT"]), 2)) > $tolerance) {
                $issues[] = "Item total differs";
                $summary["ITEM_MISMATCH_COUNT"] ++;
            }
            if (abs(round($saleGrand - $receiptTotal - $outstanding, 2)) > $tolerance) {
                $issues[] = "Payment due differs";
                $summary["PAYMENT_MISMATCH_COUNT"] ++;
            }
            if ($ledgerRows <= 0 || abs($ledgerDiff) > $tolerance) {
                $issues[] = $ledgerRows <= 0 ? "Ledger missing" : "Ledger not balanced";
                $summary["LEDGER_MISMATCH_COUNT"] ++;
            }
            if ($recipeItemCount > 0 && $stockRows <= 0) {
                $issues[] = "Recipe stock not posted";
                $summary["STOCK_MISSING_COUNT"] ++;
            }

            $status = count($issues) > 0 ? "ISSUE" : "OK";
            if ($status === "ISSUE") {
                $summary["ISSUE_COUNT"] ++;
            } else {
                $summary["OK_COUNT"] ++;
            }

            $summary["SALE_TOTAL"] += $saleGrand;
            $summary["KOT_TOTAL"] += round($kotTotal, 2);
            $summary["RECEIPT_TOTAL"] += $receiptTotal;
            $summary["LEDGER_DIFF_TOTAL"] += abs($ledgerDiff);
            $summary["STOCK_AMOUNT_TOTAL"] += $stockAmount;

            $tableId = intval($sale["TABLE_ID"]);
            $rows[] = array(
                "MASTER_ID" => $saleId,
                "VCH_NO" => $sale["VCH_NO"],
                "LONGDATE" => intval($sale["LONGDATE"]),
                "TABLE_ID" => $tableId,
                "TABLE_NAME" => $tableId > 0 && isset($tableNames[$tableId]) ? $tableNames[$tableId] : "-",
                "DELIVERY_MODE" => isset($sale["DELIVERY_MODE"]) ? $sale["DELIVERY_MODE"] : "",
                "CUSTOMER" => trim(isset($sale["BUYER_NAME"]) ? $sale["BUYER_NAME"] : "") !== "" ? $sale["BUYER_NAME"] : (isset($sale["BUYER_PHONE_NO"]) ? $sale["BUYER_PHONE_NO"] : ""),
                "KOT_COUNT" => count($kotRows),
                "KOT_NOS" => implode(", ", array_filter($kotNos)),
                "KOT_TOTAL" => round($kotTotal, 2),
                "ITEM_ROWS" => $itemRows,
                "ITEM_TOTAL" => $itemTotal,
                "SALE_TOTAL" => $saleGrand,
                "MASTER_TOTAL_AMOUNT" => round(floatval($sale["TOTAL_AMOUNT"]), 2),
                "RECEIPT_TOTAL" => $receiptTotal,
                "OUTSTANDING_BALANCE" => $outstanding,
                "LEDGER_ROWS" => $ledgerRows,
                "LEDGER_DEBIT" => $ledgerDebit,
                "LEDGER_CREDIT" => $ledgerCredit,
                "LEDGER_DIFF" => $ledgerDiff,
                "RECIPE_ITEM_COUNT" => $recipeItemCount,
                "STOCK_ROWS" => $stockRows,
                "STOCK_AMOUNT" => $stockAmount,
                "STATUS" => $status,
                "ISSUES" => $issues
            );
        }

        $summary["SALE_TOTAL"] = round($summary["SALE_TOTAL"], 2);
        $summary["KOT_TOTAL"] = round($summary["KOT_TOTAL"], 2);
        $summary["RECEIPT_TOTAL"] = round($summary["RECEIPT_TOTAL"], 2);
        $summary["LEDGER_DIFF_TOTAL"] = round($summary["LEDGER_DIFF_TOTAL"], 2);
        $summary["STOCK_AMOUNT_TOTAL"] = round($summary["STOCK_AMOUNT_TOTAL"], 2);

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["SUMMARY"] = $summary;
        $response["RS"] = $rows;
        $response["DATE_FROM"] = $from;
        $response["DATE_TO"] = $to;
        $this->send_response($response);
    }

    public function sale_inventory_account_reconciliation_detail() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "MASTER" => array(), "KOTS" => array(), "KOT_ITEMS" => array(), "SALE_ITEMS" => array(), "LEDGER_ROWS" => array(), "STOCK_ROWS" => array(), "SUMMARY" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $masterId = intval(isset($arr["MASTER_ID"]) ? $arr["MASTER_ID"] : (isset($arr["master_id"]) ? $arr["master_id"] : 0));
        if ($masterId <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "MASTER_ID_REQUIRED";
            $this->send_response($response);
            return;
        }

        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();
        $this->ensure_sale_master_columns();
        $this->ensure_recipe_tables();

        $db = new DbCompanyLoader($this->database);
        $master = $db->select(array(" * "), tableName::T_INV_VOUCHER_MASTER)
                ->filter("ID = ? AND (VCH_GROUP = ? OR VCH_GROUP = ?)", array($masterId, voucherGroup::SALE, voucherGroup::COUNTER_SALE))
                ->fetchRow();
        if (!$master) {
            $response["MASSAGE"] = $response["MESSAGE"] = "SALE_NOT_FOUND";
            $this->send_response($response);
            return;
        }

        $kots = $db->select(array("ID", "VCH_NO", "LONGDATE", "TABLE_ID", "WAITER_ID", "VCH_STATUS", "GRAND_TOTAL", "ITEM_COUNT", "IS_ACTIVE", "CREATE_ON", "UPDATE_ON"), tableName::INV_VOUCHER_MASTER_ORDER)
                ->filter("CONVERT_ID = ?", array($masterId))
                ->order("ID", "ASC")
                ->fetchAll();
        $kots = is_array($kots) ? $kots : array();

        $kotItems = array();
        $kotIds = array();
        foreach ($kots as $kot) {
            $kotIds[] = intval($kot["ID"]);
        }
        if (count($kotIds) > 0) {
            $placeholders = implode(",", array_fill(0, count($kotIds), "?"));
            $kotItems = $db->select(array("ID", "MASTER_ID", "VCH_NO", "ITEM_ID", "ITEM_NAME", "QNTY_BILLED", "UNIT", "PRICE", "TOTAL_AMOUNT", "KITCHEN_STATUS", "CANCEL_REASON", "IS_ACTIVE"), tableName::INV_VOUCHER_ITEM_ORDER)
                    ->filter("MASTER_ID IN ($placeholders)", $kotIds)
                    ->order("MASTER_ID, ID", "ASC")
                    ->fetchAll();
            $kotItems = is_array($kotItems) ? $kotItems : array();
        }

        $saleItems = $db->select(array("ID", "ITEM_ID", "ITEM_NAME", "QNTY_BILLED", "UNIT", "PRICE", "TOTAL_AMOUNT", "TOTAL_TAX_AMOUNT", "COST_TOTAL", "PRICING_ID", "IS_ACTIVE"), tableName::T_INV_VOUCHER)
                ->filter("MASTER_ID = ? AND (VOUCHER_GROUP = ? OR VOUCHER_GROUP = ?) AND ITEM_ID > ?", array($masterId, voucherGroup::SALE, voucherGroup::COUNTER_SALE, 0))
                ->order("ID", "ASC")
                ->fetchAll();
        $saleItems = is_array($saleItems) ? $saleItems : array();

        $ledgerRows = $db->select(array("ID", "LEDGER_ID_AC", "LEDGER_NAME", "PARTICULARS", "DEBIT", "CREDIT", "BALANCE", "VCH_TYPE", "VCH_NO"), tableName::T_INV_VOUCHER)
                ->filter("MODULE_ID = ? AND VCH_INV_ID = ? AND (VOUCHER_GROUP = ? OR VOUCHER_GROUP = ?) AND LEDGER_ID_AC > ?", array($masterId, $masterId, voucherGroup::SALE, voucherGroup::COUNTER_SALE, 0))
                ->order("ID", "ASC")
                ->fetchAll();
        $ledgerRows = is_array($ledgerRows) ? $ledgerRows : array();

        $stockRows = $db->select(array("ID", "SALE_ITEM_ID", "FINISHED_ITEM_NAME", "RAW_ITEM_NAME", "QNTY", "UNIT", "RATE", "AMOUNT", "DIRECTION", "IS_REVERSED", "CREATE_ON"), tableName::T_RMS_RECIPE_STOCK_MOVEMENTS)
                ->filter("SALE_MASTER_ID = ? AND IS_ACTIVE = ?", array($masterId, 1))
                ->order("ID", "ASC")
                ->fetchAll();
        $stockRows = is_array($stockRows) ? $stockRows : array();

        $summary = array(
            "KOT_TOTAL" => 0,
            "SALE_ITEM_TOTAL" => 0,
            "SALE_TAX_TOTAL" => 0,
            "LEDGER_DEBIT" => 0,
            "LEDGER_CREDIT" => 0,
            "LEDGER_DIFF" => 0,
            "STOCK_AMOUNT" => 0
        );
        foreach ($kots as $kot) {
            if (intval($kot["IS_ACTIVE"]) > 0) {
                $summary["KOT_TOTAL"] += floatval($kot["GRAND_TOTAL"]);
            }
        }
        foreach ($saleItems as $item) {
            if (intval($item["IS_ACTIVE"]) > 0) {
                $summary["SALE_ITEM_TOTAL"] += floatval($item["TOTAL_AMOUNT"]);
                $summary["SALE_TAX_TOTAL"] += floatval($item["TOTAL_TAX_AMOUNT"]);
            }
        }
        foreach ($ledgerRows as $ledger) {
            $summary["LEDGER_DEBIT"] += floatval($ledger["DEBIT"]);
            $summary["LEDGER_CREDIT"] += floatval($ledger["CREDIT"]);
        }
        foreach ($stockRows as $stock) {
            if (intval($stock["IS_REVERSED"]) <= 0 && strtoupper(trim($stock["DIRECTION"])) === "OUT") {
                $summary["STOCK_AMOUNT"] += floatval($stock["AMOUNT"]);
            }
        }
        $summary["KOT_TOTAL"] = round($summary["KOT_TOTAL"], 2);
        $summary["SALE_ITEM_TOTAL"] = round($summary["SALE_ITEM_TOTAL"], 2);
        $summary["SALE_TAX_TOTAL"] = round($summary["SALE_TAX_TOTAL"], 2);
        $summary["LEDGER_DEBIT"] = round($summary["LEDGER_DEBIT"], 2);
        $summary["LEDGER_CREDIT"] = round($summary["LEDGER_CREDIT"], 2);
        $summary["LEDGER_DIFF"] = round($summary["LEDGER_DEBIT"] - $summary["LEDGER_CREDIT"], 2);
        $summary["STOCK_AMOUNT"] = round($summary["STOCK_AMOUNT"], 2);

        $response["SUCCESS"] = $masterId;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["MASTER"] = $master;
        $response["KOTS"] = $kots;
        $response["KOT_ITEMS"] = $kotItems;
        $response["SALE_ITEMS"] = $saleItems;
        $response["LEDGER_ROWS"] = $ledgerRows;
        $response["STOCK_ROWS"] = $stockRows;
        $response["SUMMARY"] = $summary;
        $this->send_response($response);
    }

    public function price_override_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "SUMMARY" => array(), "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }
        $this->ensure_sale_master_columns();

        $db = new DbCompanyLoader($this->database);
        $users = $db->select(array("ID", "NAME"), tableName::T_USERS)->where(array("IS_ACTIVE" => 1))->fetchAll();
        $userNames = array();
        foreach (is_array($users) ? $users : array() as $user) {
            $userNames[intval($user["ID"])] = trim($user["NAME"]) !== "" ? $user["NAME"] : "User #" . $user["ID"];
        }
        $tables = $db->select(array("ID", "TABLE_NAME", "TABLE_NUMBER"), tableName::TABLES)->where(array("IS_ACTIVE" => 1))->fetchAll();
        $tableNames = array();
        foreach (is_array($tables) ? $tables : array() as $table) {
            $tableId = intval($table["ID"]);
            $tableNames[$tableId] = trim($table["TABLE_NAME"]) !== "" ? $table["TABLE_NAME"] : (trim($table["TABLE_NUMBER"]) !== "" ? "Table " . $table["TABLE_NUMBER"] : "Table #" . $tableId);
        }

        $pdo = new DbCompanyLoader($this->database);
        $sql = "SELECT I.ID, I.MASTER_ID, I.ITEM_ID, I.PRICING_ID, I.ITEM_NAME, I.QNTY_BILLED, I.UNIT,
                       I.PRICE, I.PRICE_INCL_TAX, I.PRICE_EXCL_TAX, I.TOTAL_AMOUNT, I.TOTAL_AMOUNT_INCL_TAX,
                       I.MRP, I.COST, I.COST_INCL_TAX, I.COST_TOTAL,
                       M.VCH_NO, M.LONGDATE, M.TABLE_ID, M.BUYER_NAME, M.BUYER_PHONE_NO, M.DELIVERY_MODE, M.CREATE_BY, M.UPDATE_BY,
                       VIM.PRICE_WITH_TAX_SU AS REF_PRICE_INCL_TAX, VIM.PRICE_WITHOUT_TAX_SU AS REF_PRICE_EXCL_TAX,
                       VIM.MRP_SU AS REF_MRP, VIM.COST_WITH_TAX_SU AS REF_COST_INCL_TAX
                FROM " . tableName::T_INV_VOUCHER . " I
                INNER JOIN " . tableName::T_INV_VOUCHER_MASTER . " M ON M.ID = I.MASTER_ID
                LEFT JOIN " . tableName::V_INVENTORY_MASTER . " VIM ON VIM.ID = I.PRICING_ID
                WHERE (I.VOUCHER_GROUP = ? OR I.VOUCHER_GROUP = ?) AND I.IS_ACTIVE = ? AND M.IS_ACTIVE = ? AND M.LONGDATE BETWEEN ? AND ?
                ORDER BY ABS(COALESCE(I.PRICE_INCL_TAX, I.PRICE, 0) - COALESCE(VIM.PRICE_WITH_TAX_SU, 0)) DESC
                LIMIT 2000";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, 1, $from, $to));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $rows = is_array($rows) ? $rows : array();

        $result = array();
        $summary = array(
            "ROW_COUNT" => 0,
            "LOSS_AMOUNT" => 0,
            "GAIN_AMOUNT" => 0,
            "BELOW_COST_COUNT" => 0,
            "HIGH_RISK_COUNT" => 0,
            "REFERENCE_MISSING_COUNT" => 0,
            "TOP_LOSS_ITEM" => ""
        );
        $topLoss = null;
        foreach ($rows as $row) {
            $sold = floatval(isset($row["PRICE_INCL_TAX"]) ? $row["PRICE_INCL_TAX"] : 0);
            if ($sold <= 0) {
                $sold = floatval(isset($row["PRICE"]) ? $row["PRICE"] : 0);
            }
            $reference = floatval(isset($row["REF_PRICE_INCL_TAX"]) ? $row["REF_PRICE_INCL_TAX"] : 0);
            if ($reference <= 0) {
                $reference = floatval(isset($row["REF_PRICE_EXCL_TAX"]) ? $row["REF_PRICE_EXCL_TAX"] : 0);
            }
            $cost = floatval(isset($row["REF_COST_INCL_TAX"]) ? $row["REF_COST_INCL_TAX"] : (isset($row["COST_INCL_TAX"]) ? $row["COST_INCL_TAX"] : 0));
            $qty = floatval(isset($row["QNTY_BILLED"]) ? $row["QNTY_BILLED"] : 0);
            $diff = $sold - $reference;
            $impact = $diff * $qty;
            $diffPercent = $reference > 0 ? round(($diff / $reference) * 100, 2) : 0;
            $referenceMissing = $reference <= 0 ? 1 : 0;
            $belowCost = $cost > 0 && $sold < $cost ? 1 : 0;
            if (!$referenceMissing && abs($diff) < 0.01 && !$belowCost) {
                continue;
            }
            $risk = "WATCH";
            if ($referenceMissing) {
                $risk = "NO_REFERENCE";
                $summary["REFERENCE_MISSING_COUNT"] ++;
            } elseif ($belowCost) {
                $risk = "BELOW_COST";
                $summary["BELOW_COST_COUNT"] ++;
                $summary["HIGH_RISK_COUNT"] ++;
            } elseif ($diffPercent <= -20 || $impact <= -500) {
                $risk = "HIGH";
                $summary["HIGH_RISK_COUNT"] ++;
            } elseif ($diffPercent >= 20 || $impact >= 500) {
                $risk = "PRICE_UP";
            }

            if ($impact < 0) {
                $summary["LOSS_AMOUNT"] += abs($impact);
                if (!$topLoss || abs($impact) > abs(floatval($topLoss["IMPACT_AMOUNT"]))) {
                    $topLoss = array("ITEM_NAME" => $row["ITEM_NAME"], "IMPACT_AMOUNT" => $impact);
                }
            } else {
                $summary["GAIN_AMOUNT"] += $impact;
            }
            $userId = intval(isset($row["UPDATE_BY"]) ? $row["UPDATE_BY"] : 0);
            if ($userId <= 0) {
                $userId = intval(isset($row["CREATE_BY"]) ? $row["CREATE_BY"] : 0);
            }
            $tableId = intval(isset($row["TABLE_ID"]) ? $row["TABLE_ID"] : 0);
            $result[] = array(
                "ID" => intval($row["ID"]),
                "MASTER_ID" => intval($row["MASTER_ID"]),
                "VCH_NO" => $row["VCH_NO"],
                "LONGDATE" => intval($row["LONGDATE"]),
                "TABLE_ID" => $tableId,
                "TABLE_NAME" => isset($tableNames[$tableId]) ? $tableNames[$tableId] : "No Table",
                "DELIVERY_MODE" => $this->cashier_mode_label(isset($row["DELIVERY_MODE"]) ? $row["DELIVERY_MODE"] : ""),
                "CUSTOMER" => trim(isset($row["BUYER_NAME"]) ? $row["BUYER_NAME"] : ""),
                "PHONE" => trim(isset($row["BUYER_PHONE_NO"]) ? $row["BUYER_PHONE_NO"] : ""),
                "USER_ID" => $userId,
                "USER_NAME" => $userId > 0 && isset($userNames[$userId]) ? $userNames[$userId] : "-",
                "ITEM_ID" => intval($row["ITEM_ID"]),
                "PRICING_ID" => intval($row["PRICING_ID"]),
                "ITEM_NAME" => $row["ITEM_NAME"],
                "QNTY_BILLED" => round($qty, 3),
                "UNIT" => $row["UNIT"],
                "SOLD_PRICE" => round($sold, 6),
                "REFERENCE_PRICE" => round($reference, 6),
                "REFERENCE_COST" => round($cost, 6),
                "REFERENCE_MRP" => round(floatval(isset($row["REF_MRP"]) ? $row["REF_MRP"] : 0), 6),
                "DIFF_AMOUNT" => round($diff, 6),
                "DIFF_PERCENTAGE" => $diffPercent,
                "IMPACT_AMOUNT" => round($impact, 6),
                "LINE_TOTAL" => round(floatval(isset($row["TOTAL_AMOUNT_INCL_TAX"]) ? $row["TOTAL_AMOUNT_INCL_TAX"] : (isset($row["TOTAL_AMOUNT"]) ? $row["TOTAL_AMOUNT"] : 0)), 6),
                "RISK" => $risk,
                "REFERENCE_SOURCE" => "Current Item Master"
            );
        }

        usort($result, function ($a, $b) {
            return abs(floatval($a["IMPACT_AMOUNT"])) < abs(floatval($b["IMPACT_AMOUNT"])) ? 1 : -1;
        });
        $summary["ROW_COUNT"] = count($result);
        $summary["LOSS_AMOUNT"] = round($summary["LOSS_AMOUNT"], 2);
        $summary["GAIN_AMOUNT"] = round($summary["GAIN_AMOUNT"], 2);
        $summary["TOP_LOSS_ITEM"] = $topLoss ? $topLoss["ITEM_NAME"] . " (" . round(abs(floatval($topLoss["IMPACT_AMOUNT"])), 2) . ")" : "";

        $response["SUCCESS"] = count($result) > 0 ? count($result) : 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["SUMMARY"] = $summary;
        $response["RS"] = $result;
        $response["DATE_FROM"] = $from;
        $response["DATE_TO"] = $to;
        $this->send_response($response);
    }

    public function advanced_restaurant_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "SUMMARY" => array(), "HOURLY_SALES" => array(), "HOURLY_CATEGORY" => array(), "ITEM_PERFORMANCE" => array(), "DAILY_PROFIT" => array(), "CATEGORY_PERFORMANCE" => array(), "STATION_DELAY" => array(), "RISK_SIGNALS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }
        $this->ensure_order_master_columns();
        $this->ensure_order_item_columns();
        $this->ensure_sale_master_columns();
        $this->ensure_print_audit_table();

        $db = new DbCompanyLoader($this->database);
        $users = $db->select(array("ID", "NAME"), tableName::T_USERS)->where(array("IS_ACTIVE" => 1))->fetchAll();
        $userNames = array();
        $users = is_array($users) ? $users : array();
        foreach ($users as $user) {
            $userNames[intval($user["ID"])] = trim($user["NAME"]) !== "" ? $user["NAME"] : "User #" . $user["ID"];
        }

        $hourlyRows = $db->select(array(
                    "HOUR(FROM_UNIXTIME(LONGDATE)) AS SALE_HOUR",
                    "COUNT(ID) AS INVOICE_COUNT",
                    "COALESCE(SUM(GRAND_TOTAL),0) AS SALE_TOTAL",
                    "COALESCE(SUM(RECEIPT_TOTAL),0) AS RECEIPT_TOTAL",
                    "COALESCE(SUM(OUTSTANDING_BALANCE),0) AS OUTSTANDING_TOTAL",
                    "COALESCE(SUM(ITEM_COUNT),0) AS ITEM_COUNT"
                        ), tableName::T_INV_VOUCHER_MASTER)
                ->filter("(VCH_GROUP = ? OR VCH_GROUP = ?) AND IS_ACTIVE = ? AND (VCH_STATUS IS NULL OR (VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ?)) AND LONGDATE BETWEEN ? AND ?", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, "CANCELLED", "VOID", "REFUNDED", "PARTIALLY_REFUNDED", $from, $to))
                ->groupBy("HOUR(FROM_UNIXTIME(LONGDATE))")
                ->order("SALE_HOUR", "ASC")
                ->fetchAll();
        $hourlyRows = is_array($hourlyRows) ? $hourlyRows : array();
        for ($index = 0; $index < count($hourlyRows); $index++) {
            $hourlyRows[$index]["SALE_HOUR"] = intval($hourlyRows[$index]["SALE_HOUR"]);
            $hourlyRows[$index]["HOUR_LABEL"] = str_pad($hourlyRows[$index]["SALE_HOUR"], 2, "0", STR_PAD_LEFT) . ":00";
            $hourlyRows[$index]["INVOICE_COUNT"] = intval($hourlyRows[$index]["INVOICE_COUNT"]);
            $hourlyRows[$index]["ITEM_COUNT"] = intval($hourlyRows[$index]["ITEM_COUNT"]);
            $hourlyRows[$index]["SALE_TOTAL"] = round(floatval($hourlyRows[$index]["SALE_TOTAL"]), 2);
            $hourlyRows[$index]["RECEIPT_TOTAL"] = round(floatval($hourlyRows[$index]["RECEIPT_TOTAL"]), 2);
            $hourlyRows[$index]["OUTSTANDING_TOTAL"] = round(floatval($hourlyRows[$index]["OUTSTANDING_TOTAL"]), 2);
            $hourlyRows[$index]["AVG_BILL"] = intval($hourlyRows[$index]["INVOICE_COUNT"]) > 0 ? round(floatval($hourlyRows[$index]["SALE_TOTAL"]) / intval($hourlyRows[$index]["INVOICE_COUNT"]), 2) : 0;
        }

        $itemRows = $db->select(array(
                    "ITEM_ID",
                    "PRICING_ID",
                    "ITEM_NAME",
                    "UNIT",
                    "COALESCE(SUM(QNTY_BILLED),0) AS QNTY",
                    "COALESCE(SUM(TOTAL_AMOUNT),0) AS SALE_TOTAL",
                    "COALESCE(SUM(COST_TOTAL),0) AS COST_TOTAL",
                    "COALESCE(SUM(TOTAL_TAX_AMOUNT),0) AS TAX_TOTAL",
                    "COUNT(DISTINCT MASTER_ID) AS BILL_COUNT"
                        ), tableName::T_INV_VOUCHER)
                ->filter("(VOUCHER_GROUP = ? OR VOUCHER_GROUP = ?) AND IS_ACTIVE = ? AND LONGDATE BETWEEN ? AND ? AND ITEM_ID > ? AND MASTER_ID IN (SELECT ID FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE IS_ACTIVE = 1 AND (VCH_STATUS IS NULL OR (VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ?)))", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, $from, $to, 0, "CANCELLED", "VOID", "REFUNDED", "PARTIALLY_REFUNDED"))
                ->groupBy("ITEM_ID, PRICING_ID, ITEM_NAME, UNIT")
                ->order("SALE_TOTAL", "DESC")
                ->limit(500)
                ->fetchAll();
        $itemRows = is_array($itemRows) ? $itemRows : array();
        $costMissingCount = 0;
        for ($index = 0; $index < count($itemRows); $index++) {
            $sale = floatval($itemRows[$index]["SALE_TOTAL"]);
            $cost = floatval($itemRows[$index]["COST_TOTAL"]);
            $profit = $sale - $cost;
            if ($sale > 0 && $cost <= 0) {
                $costMissingCount++;
            }
            $itemRows[$index]["QNTY"] = round(floatval($itemRows[$index]["QNTY"]), 3);
            $itemRows[$index]["SALE_TOTAL"] = round($sale, 2);
            $itemRows[$index]["COST_TOTAL"] = round($cost, 2);
            $itemRows[$index]["TAX_TOTAL"] = round(floatval($itemRows[$index]["TAX_TOTAL"]), 2);
            $itemRows[$index]["PROFIT_AMOUNT"] = round($profit, 2);
            $itemRows[$index]["PROFIT_TOTAL"] = round($profit, 2);
            $itemRows[$index]["MARGIN_PERCENTAGE"] = $sale > 0 ? round(($profit / $sale) * 100, 2) : 0;
            $itemRows[$index]["MARGIN_PERCENT"] = $itemRows[$index]["MARGIN_PERCENTAGE"];
            $itemRows[$index]["BILL_COUNT"] = intval($itemRows[$index]["BILL_COUNT"]);
            $itemRows[$index]["COST_MISSING"] = $sale > 0 && $cost <= 0 ? 1 : 0;
        }

        $dailyProfitRows = $db->select(array(
                    "DATE(FROM_UNIXTIME(LONGDATE)) AS SALE_DATE",
                    "COUNT(DISTINCT MASTER_ID) AS BILL_COUNT",
                    "COALESCE(SUM(QNTY_BILLED),0) AS QNTY",
                    "COALESCE(SUM(TOTAL_AMOUNT),0) AS SALE_TOTAL",
                    "COALESCE(SUM(COST_TOTAL),0) AS COST_TOTAL",
                    "COALESCE(SUM(TOTAL_TAX_AMOUNT),0) AS TAX_TOTAL",
                    "SUM(CASE WHEN TOTAL_AMOUNT > 0 AND COST_TOTAL <= 0 THEN 1 ELSE 0 END) AS NO_COST_ROWS"
                        ), tableName::T_INV_VOUCHER)
                ->filter("(VOUCHER_GROUP = ? OR VOUCHER_GROUP = ?) AND IS_ACTIVE = ? AND LONGDATE BETWEEN ? AND ? AND ITEM_ID > ? AND MASTER_ID IN (SELECT ID FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE IS_ACTIVE = 1 AND (VCH_STATUS IS NULL OR (VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ?)))", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, $from, $to, 0, "CANCELLED", "VOID", "REFUNDED", "PARTIALLY_REFUNDED"))
                ->groupBy("DATE(FROM_UNIXTIME(LONGDATE))")
                ->order("SALE_DATE", "ASC")
                ->fetchAll();
        $dailyProfitRows = is_array($dailyProfitRows) ? $dailyProfitRows : array();
        for ($index = 0; $index < count($dailyProfitRows); $index++) {
            $sale = floatval($dailyProfitRows[$index]["SALE_TOTAL"]);
            $cost = floatval($dailyProfitRows[$index]["COST_TOTAL"]);
            $profit = $sale - $cost;
            $bills = intval($dailyProfitRows[$index]["BILL_COUNT"]);
            $dailyProfitRows[$index]["BILL_COUNT"] = $bills;
            $dailyProfitRows[$index]["QNTY"] = round(floatval($dailyProfitRows[$index]["QNTY"]), 3);
            $dailyProfitRows[$index]["SALE_TOTAL"] = round($sale, 2);
            $dailyProfitRows[$index]["COST_TOTAL"] = round($cost, 2);
            $dailyProfitRows[$index]["TAX_TOTAL"] = round(floatval($dailyProfitRows[$index]["TAX_TOTAL"]), 2);
            $dailyProfitRows[$index]["PROFIT_AMOUNT"] = round($profit, 2);
            $dailyProfitRows[$index]["PROFIT_TOTAL"] = round($profit, 2);
            $dailyProfitRows[$index]["MARGIN_PERCENTAGE"] = $sale > 0 ? round(($profit / $sale) * 100, 2) : 0;
            $dailyProfitRows[$index]["MARGIN_PERCENT"] = $dailyProfitRows[$index]["MARGIN_PERCENTAGE"];
            $dailyProfitRows[$index]["AVG_BILL"] = $bills > 0 ? round($sale / $bills, 2) : 0;
            $dailyProfitRows[$index]["NO_COST_ROWS"] = intval($dailyProfitRows[$index]["NO_COST_ROWS"]);
        }

        $categoryRows = $db->select(array(
                    "IFNULL(VIM.CATEGORY_ID,0) AS CATEGORY_ID",
                    "COALESCE(NULLIF(VIM.CATEGORY_NAME,''),'Uncategorised') AS CATEGORY_NAME",
                    "COUNT(DISTINCT IVI.ITEM_ID) AS ITEM_COUNT",
                    "COUNT(DISTINCT IVI.MASTER_ID) AS BILL_COUNT",
                    "COALESCE(SUM(IVI.QNTY_BILLED),0) AS QNTY",
                    "COALESCE(SUM(IVI.TOTAL_AMOUNT),0) AS SALE_TOTAL",
                    "COALESCE(SUM(IVI.COST_TOTAL),0) AS COST_TOTAL",
                    "COALESCE(SUM(IVI.TOTAL_TAX_AMOUNT),0) AS TAX_TOTAL",
                    "SUM(CASE WHEN IVI.TOTAL_AMOUNT > 0 AND IVI.COST_TOTAL <= 0 THEN 1 ELSE 0 END) AS NO_COST_ROWS"
                        ), tableName::T_INV_VOUCHER . " IVI")
                ->leftJoin(tableName::V_INVENTORY_MASTER . " VIM", "VIM.ID", "IVI.PRICING_ID")
                ->filter("(IVI.VOUCHER_GROUP = ? OR IVI.VOUCHER_GROUP = ?) AND IVI.IS_ACTIVE = ? AND IVI.LONGDATE BETWEEN ? AND ? AND IVI.ITEM_ID > ? AND IVI.MASTER_ID IN (SELECT ID FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE IS_ACTIVE = 1 AND (VCH_STATUS IS NULL OR (VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ?)))", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, $from, $to, 0, "CANCELLED", "VOID", "REFUNDED", "PARTIALLY_REFUNDED"))
                ->groupBy("IFNULL(VIM.CATEGORY_ID,0), COALESCE(NULLIF(VIM.CATEGORY_NAME,''),'Uncategorised')")
                ->order("SALE_TOTAL", "DESC")
                ->fetchAll();
        $categoryRows = is_array($categoryRows) ? $categoryRows : array();
        $categorySaleTotal = 0;
        foreach ($categoryRows as $row) {
            $categorySaleTotal += floatval($row["SALE_TOTAL"]);
        }
        for ($index = 0; $index < count($categoryRows); $index++) {
            $sale = floatval($categoryRows[$index]["SALE_TOTAL"]);
            $cost = floatval($categoryRows[$index]["COST_TOTAL"]);
            $profit = $sale - $cost;
            $bills = intval($categoryRows[$index]["BILL_COUNT"]);
            $categoryRows[$index]["CATEGORY_ID"] = intval($categoryRows[$index]["CATEGORY_ID"]);
            $categoryRows[$index]["ITEM_COUNT"] = intval($categoryRows[$index]["ITEM_COUNT"]);
            $categoryRows[$index]["BILL_COUNT"] = $bills;
            $categoryRows[$index]["QNTY"] = round(floatval($categoryRows[$index]["QNTY"]), 3);
            $categoryRows[$index]["SALE_TOTAL"] = round($sale, 2);
            $categoryRows[$index]["COST_TOTAL"] = round($cost, 2);
            $categoryRows[$index]["TAX_TOTAL"] = round(floatval($categoryRows[$index]["TAX_TOTAL"]), 2);
            $categoryRows[$index]["PROFIT_AMOUNT"] = round($profit, 2);
            $categoryRows[$index]["PROFIT_TOTAL"] = round($profit, 2);
            $categoryRows[$index]["MARGIN_PERCENTAGE"] = $sale > 0 ? round(($profit / $sale) * 100, 2) : 0;
            $categoryRows[$index]["MARGIN_PERCENT"] = $categoryRows[$index]["MARGIN_PERCENTAGE"];
            $categoryRows[$index]["AVG_BILL"] = $bills > 0 ? round($sale / $bills, 2) : 0;
            $categoryRows[$index]["SALE_SHARE_PERCENTAGE"] = $categorySaleTotal > 0 ? round(($sale / $categorySaleTotal) * 100, 2) : 0;
            $categoryRows[$index]["NO_COST_ROWS"] = intval($categoryRows[$index]["NO_COST_ROWS"]);
        }

        $hourlyCategoryRows = $db->select(array(
                    "HOUR(FROM_UNIXTIME(IVI.LONGDATE)) AS SALE_HOUR",
                    "COALESCE(NULLIF(VIM.CATEGORY_NAME,''),'Uncategorised') AS CATEGORY_NAME",
                    "COUNT(DISTINCT IVI.ITEM_ID) AS ITEM_COUNT",
                    "COUNT(DISTINCT IVI.MASTER_ID) AS BILL_COUNT",
                    "COALESCE(SUM(IVI.QNTY_BILLED),0) AS QNTY",
                    "COALESCE(SUM(IVI.TOTAL_AMOUNT),0) AS SALE_TOTAL",
                    "COALESCE(SUM(IVI.COST_TOTAL),0) AS COST_TOTAL"
                        ), tableName::T_INV_VOUCHER . " IVI")
                ->leftJoin(tableName::V_INVENTORY_MASTER . " VIM", "VIM.ID", "IVI.PRICING_ID")
                ->filter("(IVI.VOUCHER_GROUP = ? OR IVI.VOUCHER_GROUP = ?) AND IVI.IS_ACTIVE = ? AND IVI.LONGDATE BETWEEN ? AND ? AND IVI.ITEM_ID > ? AND IVI.MASTER_ID IN (SELECT ID FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE IS_ACTIVE = 1 AND (VCH_STATUS IS NULL OR (VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ?)))", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, $from, $to, 0, "CANCELLED", "VOID", "REFUNDED", "PARTIALLY_REFUNDED"))
                ->groupBy("HOUR(FROM_UNIXTIME(IVI.LONGDATE)), COALESCE(NULLIF(VIM.CATEGORY_NAME,''),'Uncategorised')")
                ->order("SALE_HOUR, SALE_TOTAL", "DESC")
                ->fetchAll();
        $hourlyCategoryRows = is_array($hourlyCategoryRows) ? $hourlyCategoryRows : array();
        for ($index = 0; $index < count($hourlyCategoryRows); $index++) {
            $sale = floatval($hourlyCategoryRows[$index]["SALE_TOTAL"]);
            $cost = floatval($hourlyCategoryRows[$index]["COST_TOTAL"]);
            $profit = $sale - $cost;
            $hourlyCategoryRows[$index]["SALE_HOUR"] = intval($hourlyCategoryRows[$index]["SALE_HOUR"]);
            $hourlyCategoryRows[$index]["HOUR_LABEL"] = str_pad($hourlyCategoryRows[$index]["SALE_HOUR"], 2, "0", STR_PAD_LEFT) . ":00";
            $hourlyCategoryRows[$index]["ITEM_COUNT"] = intval($hourlyCategoryRows[$index]["ITEM_COUNT"]);
            $hourlyCategoryRows[$index]["BILL_COUNT"] = intval($hourlyCategoryRows[$index]["BILL_COUNT"]);
            $hourlyCategoryRows[$index]["QNTY"] = round(floatval($hourlyCategoryRows[$index]["QNTY"]), 3);
            $hourlyCategoryRows[$index]["SALE_TOTAL"] = round($sale, 2);
            $hourlyCategoryRows[$index]["COST_TOTAL"] = round($cost, 2);
            $hourlyCategoryRows[$index]["PROFIT_AMOUNT"] = round($profit, 2);
            $hourlyCategoryRows[$index]["PROFIT_TOTAL"] = round($profit, 2);
            $hourlyCategoryRows[$index]["MARGIN_PERCENTAGE"] = $sale > 0 ? round(($profit / $sale) * 100, 2) : 0;
            $hourlyCategoryRows[$index]["MARGIN_PERCENT"] = $hourlyCategoryRows[$index]["MARGIN_PERCENTAGE"];
        }

        $kotLateMinutes = intval($this->rms_settings()["KOT_LATE_MINUTES"]);
        $orderItems = $db->select(array("ID", "MASTER_ID", "ITEM_NAME", "QNTY_BILLED", "TOTAL_AMOUNT", "KITCHEN_STATION", "KITCHEN_STATUS", "KITCHEN_STATUS_ON", "CREATE_ON"), tableName::INV_VOUCHER_ITEM_ORDER)
                ->filter("MODULE_TYPE = ? AND IS_ACTIVE = ? AND CREATE_ON BETWEEN ? AND ?", array("KOT", 1, $from, $to))
                ->fetchAll();
        $orderItems = is_array($orderItems) ? $orderItems : array();
        $stationRows = array();
        foreach ($orderItems as $item) {
            $station = $this->normalize_station_code(isset($item["KITCHEN_STATION"]) ? $item["KITCHEN_STATION"] : "KITCHEN");
            if (!isset($stationRows[$station])) {
                $stationRows[$station] = array(
                    "STATION_CODE" => $station,
                    "STATION_NAME" => $this->station_label($station),
                    "ITEM_COUNT" => 0,
                    "READY_ITEM_COUNT" => 0,
                    "LATE_ITEM_COUNT" => 0,
                    "TOTAL_PREP_MINUTES" => 0,
                    "AVG_PREP_MINUTES" => 0,
                    "AMOUNT" => 0
                );
            }
            $stationRows[$station]["ITEM_COUNT"] ++;
            $stationRows[$station]["AMOUNT"] += floatval($item["TOTAL_AMOUNT"]);
            $createdOn = intval(isset($item["CREATE_ON"]) ? $item["CREATE_ON"] : 0);
            $statusOn = intval(isset($item["KITCHEN_STATUS_ON"]) ? $item["KITCHEN_STATUS_ON"] : 0);
            $status = strtoupper(trim(isset($item["KITCHEN_STATUS"]) ? $item["KITCHEN_STATUS"] : ""));
            if ($createdOn > 0 && $statusOn > $createdOn && in_array($status, array("READY", "SERVED"), true)) {
                $minutes = round(($statusOn - $createdOn) / 60, 2);
                $stationRows[$station]["READY_ITEM_COUNT"] ++;
                $stationRows[$station]["TOTAL_PREP_MINUTES"] += $minutes;
                if ($minutes > $kotLateMinutes) {
                    $stationRows[$station]["LATE_ITEM_COUNT"] ++;
                }
            }
        }
        foreach ($stationRows as $station => $row) {
            $stationRows[$station]["AVG_PREP_MINUTES"] = intval($row["READY_ITEM_COUNT"]) > 0 ? round(floatval($row["TOTAL_PREP_MINUTES"]) / intval($row["READY_ITEM_COUNT"]), 2) : 0;
            $stationRows[$station]["AMOUNT"] = round(floatval($row["AMOUNT"]), 2);
            unset($stationRows[$station]["TOTAL_PREP_MINUTES"]);
        }
        $stationResult = array_values($stationRows);
        usort($stationResult, function ($a, $b) {
            if (floatval($a["AVG_PREP_MINUTES"]) == floatval($b["AVG_PREP_MINUTES"])) {
                return strcmp($a["STATION_NAME"], $b["STATION_NAME"]);
            }
            return floatval($a["AVG_PREP_MINUTES"]) < floatval($b["AVG_PREP_MINUTES"]) ? 1 : -1;
        });

        $riskSignals = array();
        $cancelRows = $db->select(array("CANCELLED_BY", "COUNT(ID) AS TOTAL_COUNT", "COALESCE(SUM(TOTAL_AMOUNT),0) AS TOTAL_AMOUNT"), tableName::INV_VOUCHER_ITEM_ORDER)
                ->filter("MODULE_TYPE = ? AND IS_ACTIVE = ? AND CANCEL_REASON <> ? AND CANCELLED_ON BETWEEN ? AND ?", array("KOT", 0, "", $from, $to))
                ->groupBy("CANCELLED_BY")
                ->order("TOTAL_COUNT", "DESC")
                ->fetchAll();
        $cancelRows = is_array($cancelRows) ? $cancelRows : array();
        foreach ($cancelRows as $row) {
            $userId = intval($row["CANCELLED_BY"]);
            $riskSignals[] = array(
                "TYPE" => "ITEM_CANCEL",
                "LABEL" => "Cancelled Items",
                "USER_ID" => $userId,
                "USER_NAME" => $userId > 0 && isset($userNames[$userId]) ? $userNames[$userId] : "Unassigned",
                "COUNT" => intval($row["TOTAL_COUNT"]),
                "AMOUNT" => round(floatval($row["TOTAL_AMOUNT"]), 2),
                "RISK_LEVEL" => intval($row["TOTAL_COUNT"]) >= 5 ? "HIGH" : "WATCH"
            );
        }

        $voidRows = $db->select(array("VOID_APPROVED_BY", "VOID_APPROVED_NAME", "COUNT(ID) AS TOTAL_COUNT", "COALESCE(SUM(GRAND_TOTAL),0) AS TOTAL_AMOUNT"), tableName::T_INV_VOUCHER_MASTER)
                ->filter("(VCH_GROUP = ? OR VCH_GROUP = ?) AND CANCELLED_ON BETWEEN ? AND ? AND (VCH_STATUS = ? OR IS_ACTIVE = ?)", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, $from, $to, "VOID", 0))
                ->groupBy("VOID_APPROVED_BY, VOID_APPROVED_NAME")
                ->order("TOTAL_COUNT", "DESC")
                ->fetchAll();
        $voidRows = is_array($voidRows) ? $voidRows : array();
        foreach ($voidRows as $row) {
            $userId = intval($row["VOID_APPROVED_BY"]);
            $name = trim(isset($row["VOID_APPROVED_NAME"]) ? $row["VOID_APPROVED_NAME"] : "");
            $riskSignals[] = array(
                "TYPE" => "BILL_VOID",
                "LABEL" => "Voided Bills",
                "USER_ID" => $userId,
                "USER_NAME" => $name !== "" ? $name : ($userId > 0 && isset($userNames[$userId]) ? $userNames[$userId] : "Unassigned"),
                "COUNT" => intval($row["TOTAL_COUNT"]),
                "AMOUNT" => round(floatval($row["TOTAL_AMOUNT"]), 2),
                "RISK_LEVEL" => intval($row["TOTAL_COUNT"]) >= 3 ? "HIGH" : "WATCH"
            );
        }

        $reprintRows = $db->select(array("PRINTED_BY", "COUNT(ID) AS TOTAL_COUNT", "COALESCE(SUM(PRINT_COUNT),0) AS PRINT_COUNT"), tableName::RMS_PRINT_AUDIT)
                ->filter("PRINT_ACTION = ? AND PRINTED_ON BETWEEN ? AND ? AND IS_ACTIVE = ?", array("REPRINT", $from, $to, 1))
                ->groupBy("PRINTED_BY")
                ->order("TOTAL_COUNT", "DESC")
                ->fetchAll();
        $reprintRows = is_array($reprintRows) ? $reprintRows : array();
        foreach ($reprintRows as $row) {
            $userId = intval($row["PRINTED_BY"]);
            $riskSignals[] = array(
                "TYPE" => "REPRINT",
                "LABEL" => "Reprints",
                "USER_ID" => $userId,
                "USER_NAME" => $userId > 0 && isset($userNames[$userId]) ? $userNames[$userId] : "Unassigned",
                "COUNT" => intval($row["TOTAL_COUNT"]),
                "AMOUNT" => intval($row["PRINT_COUNT"]),
                "RISK_LEVEL" => intval($row["TOTAL_COUNT"]) >= 5 ? "HIGH" : "WATCH"
            );
        }

        $saleTotal = 0;
        $receiptTotal = 0;
        $invoiceCount = 0;
        $peakHour = "";
        $peakHourTotal = 0;
        foreach ($hourlyRows as $row) {
            $saleTotal += floatval($row["SALE_TOTAL"]);
            $receiptTotal += floatval($row["RECEIPT_TOTAL"]);
            $invoiceCount += intval($row["INVOICE_COUNT"]);
            if (floatval($row["SALE_TOTAL"]) > $peakHourTotal) {
                $peakHourTotal = floatval($row["SALE_TOTAL"]);
                $peakHour = $row["HOUR_LABEL"];
            }
        }
        $profitTotal = 0;
        foreach ($itemRows as $row) {
            $profitTotal += floatval($row["PROFIT_AMOUNT"]);
        }
        $avgStationPrep = 0;
        $readyStationCount = 0;
        foreach ($stationResult as $row) {
            if (floatval($row["AVG_PREP_MINUTES"]) > 0) {
                $avgStationPrep += floatval($row["AVG_PREP_MINUTES"]);
                $readyStationCount++;
            }
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["SUMMARY"] = array(
            "SALE_TOTAL" => round($saleTotal, 2),
            "RECEIPT_TOTAL" => round($receiptTotal, 2),
            "INVOICE_COUNT" => $invoiceCount,
            "AVG_BILL" => $invoiceCount > 0 ? round($saleTotal / $invoiceCount, 2) : 0,
            "PEAK_HOUR" => $peakHour,
            "PEAK_HOUR_TOTAL" => round($peakHourTotal, 2),
            "EST_PROFIT_TOTAL" => round($profitTotal, 2),
            "PROFIT_TOTAL" => round($profitTotal, 2),
            "COST_MISSING_COUNT" => $costMissingCount,
            "AVG_STATION_PREP_MINUTES" => $readyStationCount > 0 ? round($avgStationPrep / $readyStationCount, 2) : 0,
            "RISK_SIGNAL_COUNT" => count($riskSignals),
            "KOT_LATE_MINUTES" => $kotLateMinutes
        );
        $response["HOURLY_SALES"] = $hourlyRows;
        $response["HOURLY_CATEGORY"] = $hourlyCategoryRows;
        $response["ITEM_PERFORMANCE"] = $itemRows;
        $response["DAILY_PROFIT"] = $dailyProfitRows;
        $response["CATEGORY_PERFORMANCE"] = $categoryRows;
        $response["STATION_DELAY"] = $stationResult;
        $response["RISK_SIGNALS"] = $riskSignals;
        $response["DATE_FROM"] = $from;
        $response["DATE_TO"] = $to;
        $this->send_response($response);
    }

    private function parse_report_date($value, $startOfDay) {
        $timestamp = strtotime(trim($value));
        if ($timestamp <= 0) {
            $timestamp = time();
        }
        return $startOfDay ? strtotime(date("Y-m-d 00:00:00", $timestamp)) : strtotime(date("Y-m-d 23:59:59", $timestamp));
    }

    private function report_range_exceeded($from, $to, $maxDays = 90) {
        $from = intval($from);
        $to = intval($to);
        return $from <= 0 || $to < $from || ($to - $from) > (intval($maxDays) * 86400);
    }

    private function rating_value($source, $key) {
        $rating = isset($source[$key]) ? intval($source[$key]) : 0;
        if ($rating < 0) {
            return 0;
        }
        return $rating > 5 ? 5 : $rating;
    }

    private function feedback_type_value($value) {
        $value = strtoupper(trim($value));
        return in_array($value, array("GENERAL", "COMPLAINT", "COMPLIMENT", "SUGGESTION")) ? $value : "GENERAL";
    }

    private function feedback_follow_up_status($value) {
        $value = strtoupper(trim($value));
        return in_array($value, array("OPEN", "CONTACTED", "CLOSED")) ? $value : "OPEN";
    }

    private function normalize_customer_phone($phone) {
        $digits = preg_replace('/\D+/', '', trim($phone));
        if (strlen($digits) > 10) {
            $digits = substr($digits, -10);
        }
        return $digits;
    }

    private function cashier_mode_label($mode) {
        $mode = strtoupper(trim($mode));
        if ($mode === "TAKEAWAY" || $mode === "TAKE_AWAY") {
            return "Takeaway";
        }
        if ($mode === "DELIVERY") {
            return "Delivery";
        }
        return "Dine In";
    }

    private function rms_expense_rows($from, $to) {
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(array("ID", "UUID", "EXPENSE_DATE", "CATEGORY", "PAYMENT_MODE", "AMOUNT", "PAID_TO", "REFERENCE_NO", "NOTE", "APPROVED_BY", "CREATE_ON", "CREATE_BY", "UPDATE_ON", "UPDATE_BY"), tableName::RMS_EXPENSES)
                ->filter("IS_ACTIVE = ? AND EXPENSE_DATE BETWEEN ? AND ?", array(1, $from, $to))
                ->order("EXPENSE_DATE", "DESC")
                ->fetchAll();
        $rows = is_array($rows) ? $rows : array();

        $users = $db->select(array("ID", "NAME"), tableName::T_USERS)->where(array("IS_ACTIVE" => 1))->fetchAll();
        $userNames = array();
        foreach (is_array($users) ? $users : array() as $user) {
            $userNames[intval($user["ID"])] = trim($user["NAME"]) !== "" ? $user["NAME"] : "User #" . $user["ID"];
        }
        foreach ($rows as $index => $row) {
            $creatorId = intval(isset($row["CREATE_BY"]) ? $row["CREATE_BY"] : 0);
            $approverId = intval(isset($row["APPROVED_BY"]) ? $row["APPROVED_BY"] : 0);
            $rows[$index]["CREATE_BY_NAME"] = $creatorId > 0 && isset($userNames[$creatorId]) ? $userNames[$creatorId] : "-";
            $rows[$index]["APPROVED_BY_NAME"] = $approverId > 0 && isset($userNames[$approverId]) ? $userNames[$approverId] : "-";
        }
        return $rows;
    }

    private function sanitize_expense_payment_mode($mode) {
        $mode = strtoupper(trim($mode));
        return in_array($mode, array("CASH", "BANK", "UPI", "CARD", "WALLET", "OTHER"), true) ? $mode : "CASH";
    }

    private function ensure_waiter_report_row(&$rows, $waiterId, $userNames) {
        $waiterId = intval($waiterId);
        if (!isset($rows[$waiterId])) {
            $rows[$waiterId] = array(
                "WAITER_ID" => $waiterId,
                "WAITER_NAME" => $waiterId > 0 && isset($userNames[$waiterId]) ? $userNames[$waiterId] : "Unassigned",
                "KOT_COUNT" => 0,
                "BILLED_KOT_COUNT" => 0,
                "UNBILLED_KOT_COUNT" => 0,
                "CANCELLED_KOT_COUNT" => 0,
                "INVOICE_COUNT" => 0,
                "ITEM_COUNT" => 0,
                "RUNNING_ORDER_TOTAL" => 0,
                "SALE_TOTAL" => 0,
                "DISCOUNT_TOTAL" => 0,
                "RECEIPT_TOTAL" => 0,
                "OUTSTANDING_TOTAL" => 0,
                "TIP_TOTAL" => 0,
                "SERVICE_CHARGE_TOTAL" => 0
            );
        }
    }

    private function ensure_restaurant_table_report_row(&$rows, $tableId, $tableNames) {
        $tableId = intval($tableId);
        if (!isset($rows[$tableId])) {
            $name = isset($tableNames[$tableId]) ? $tableNames[$tableId]["TABLE_NAME"] : ($tableId > 0 ? "Table #" . $tableId : "No Table");
            $section = isset($tableNames[$tableId]) ? $tableNames[$tableId]["SECTION"] : "";
            $rows[$tableId] = array(
                "TABLE_ID" => $tableId,
                "TABLE_NAME" => $name,
                "SECTION" => $section,
                "CURRENT_STATUS" => isset($tableNames[$tableId]) ? $tableNames[$tableId]["STATUS"] : "",
                "CURRENT_GUEST_COUNT" => isset($tableNames[$tableId]) ? intval($tableNames[$tableId]["CURRENT_GUEST_COUNT"]) : 0,
                "CURRENT_ORDER_ID" => isset($tableNames[$tableId]) ? intval($tableNames[$tableId]["CURRENT_ORDER_ID"]) : 0,
                "CURRENT_BILLING_AMOUNT" => isset($tableNames[$tableId]) ? floatval($tableNames[$tableId]["CURRENT_BILLING_AMOUNT"]) : 0,
                "CURRENT_SERVICE_START" => isset($tableNames[$tableId]) ? intval($tableNames[$tableId]["CURRENT_SERVICE_START"]) : 0,
                "KOT_COUNT" => 0,
                "KOT_ITEM_COUNT" => 0,
                "CANCELLED_KOT_COUNT" => 0,
                "INVOICE_COUNT" => 0,
                "GUEST_COUNT" => 0,
                "TURNOVER_COUNT" => 0,
                "TOTAL_TURNOVER_MINUTES" => 0,
                "AVG_TURNOVER_MINUTES" => 0,
                "RUNNING_ORDER_TOTAL" => 0,
                "SALE_TOTAL" => 0,
                "RECEIPT_TOTAL" => 0,
                "OUTSTANDING_TOTAL" => 0,
                "DISCOUNT_TOTAL" => 0,
                "AVG_BILL_PER_COVER" => 0
            );
        }
    }

    public function get_rms_users() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select(["ID", "UUID", "NAME", "EMAIL", "PHONE", "ACCESS", "CREATE_BY", "CREATE_ON", "UPDATE_BY", "UPDATE_ON", "IS_ACTIVE"], tableName::T_USERS)
                    ->filter(" ( ACCESS = ? OR ACCESS = ? ) AND IS_ACTIVE = ? ", ["WAITER", "CLEANER", 1])
                    ->order("NAME", "ASC")
                    ->fetchAll();
            if (is_array($rows) && count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    public function submit_rms_user_form() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);
            $access = isset($arr["ACCESS"]) ? strtoupper(trim($arr["ACCESS"])) : "WAITER";
            $arr["ACCESS"] = in_array($access, ["WAITER", "CLEANER"]) ? $access : "WAITER";
            $db = new DbCompanySave($this->database);
            if ($id > 0) {
                $arr["UPDATE_BY"] = $this->userId;
                $arr["UPDATE_ON"] = time();
                $up = $db->set_table(tableName::T_USERS)->set_columns($arr)->update(["ID" => $id]);
                if ($up > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_BY"] = $this->userId;
                $arr["CREATE_ON"] = time();
                $sv = $db->set_table(tableName::T_USERS)->set_columns($arr)->insert();
                if ($sv > 0) {
                    $response["SUCCESS"] = $sv;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    public function get_rms_expenses() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array("EXPENSE_TOTAL" => 0, "CASH_EXPENSE_TOTAL" => 0));
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }
        if (!RmsMigrations::isApplied($this->database, self::OPERATIONS_SCHEMA_VERSION)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "RMS_MIGRATION_REQUIRED";
            $this->send_response($response);
            return;
        }
        $rows = $this->rms_expense_rows($from, $to);
        $summary = array("EXPENSE_TOTAL" => 0, "CASH_EXPENSE_TOTAL" => 0);
        foreach ($rows as $row) {
            $amount = floatval($row["AMOUNT"]);
            $summary["EXPENSE_TOTAL"] += $amount;
            if (strtoupper(trim($row["PAYMENT_MODE"])) === "CASH") {
                $summary["CASH_EXPENSE_TOTAL"] += $amount;
            }
        }

        $response["SUCCESS"] = count($rows) > 0 ? count($rows) : 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $rows;
        $response["SUMMARY"] = $summary;
        $response["DATE_FROM"] = $from;
        $response["DATE_TO"] = $to;
        $this->send_response($response);
    }

    public function save_rms_expense() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED");
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $id = intval(isset($arr["ID"]) ? $arr["ID"] : 0);
        $category = isset($arr["CATEGORY"]) ? trim($arr["CATEGORY"]) : "";
        $amount = round(floatval(isset($arr["AMOUNT"]) ? $arr["AMOUNT"] : 0), 2);
        if ($category === "") {
            $response["MASSAGE"] = $response["MESSAGE"] = "EXPENSE_CATEGORY_REQUIRED";
            $this->send_response($response);
            return;
        }
        if ($amount <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "EXPENSE_AMOUNT_REQUIRED";
            $this->send_response($response);
            return;
        }

        $this->ensure_rms_expense_table();
        $expenseDate = $this->parse_report_date(isset($arr["EXPENSE_DATE"]) ? $arr["EXPENSE_DATE"] : "", true);
        $columns = array(
            "EXPENSE_DATE" => $expenseDate,
            "CATEGORY" => $category,
            "PAYMENT_MODE" => $this->sanitize_expense_payment_mode(isset($arr["PAYMENT_MODE"]) ? $arr["PAYMENT_MODE"] : "CASH"),
            "AMOUNT" => $amount,
            "PAID_TO" => isset($arr["PAID_TO"]) ? trim($arr["PAID_TO"]) : "",
            "REFERENCE_NO" => isset($arr["REFERENCE_NO"]) ? trim($arr["REFERENCE_NO"]) : "",
            "NOTE" => isset($arr["NOTE"]) ? trim($arr["NOTE"]) : "",
            "APPROVED_BY" => intval(isset($arr["APPROVED_BY"]) ? $arr["APPROVED_BY"] : 0),
            "IS_ACTIVE" => 1
        );

        $save = new DbCompanySave($this->database);
        if ($id > 0) {
            $columns["UPDATE_ON"] = time();
            $columns["UPDATE_BY"] = $this->userId;
            $ok = $save->set_table(tableName::RMS_EXPENSES)->set_columns($columns)->update(array("ID" => $id));
            if (intval($ok) > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = $response["MESSAGE"] = "TXN_UPDATED";
            }
        } else {
            $columns["CREATE_ON"] = time();
            $columns["CREATE_BY"] = $this->userId;
            $newId = $save->set_table(tableName::RMS_EXPENSES)->set_columns($columns)->insert();
            if (intval($newId) > 0) {
                $response["SUCCESS"] = intval($newId);
                $response["MASSAGE"] = $response["MESSAGE"] = "TXN_INSERTED";
            }
        }
        $this->send_response($response);
    }

    public function delete_rms_expense() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED");
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $id = intval(isset($arr["ID"]) ? $arr["ID"] : 0);
        if ($id <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "EXPENSE_NOT_FOUND";
            $this->send_response($response);
            return;
        }

        $this->ensure_rms_expense_table();
        $save = new DbCompanySave($this->database);
        $ok = $save->set_table(tableName::RMS_EXPENSES)->set_columns(array(
                    "IS_ACTIVE" => 0,
                    "UPDATE_ON" => time(),
                    "UPDATE_BY" => $this->userId
                ))->update(array("ID" => $id));
        if (intval($ok) > 0) {
            $response["SUCCESS"] = $id;
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_DELETED";
        }
        $this->send_response($response);
    }

    public function get_invoice_details() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["MASTER"] = [];
        $response["ITEMS"] = [];
        $response["FEEDBACK"] = [];
        $response["RETURN_HISTORY"] = [];
        if ($isAuth) {
            $this->ensure_customer_feedback_table();
            $arr = filter_input_array(INPUT_POST);
            $arr = is_array($arr) ? $arr : array();
            $masterId = intval(isset($arr["MASTER_ID"]) ? $arr["MASTER_ID"] : 0);
            if ($masterId <= 0) {
                $response["MASSAGE"] = $response["MESSAGE"] = "MASTER_ID_REQUIRED";
                $this->send_response($response);
                return;
            }
            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $masterId])->fetchRow();
            if ($master) {
                $items = $db->select([" * "], tableName::V_INV_VOUCHER_ITEM)->where(["MASTER_ID" => $master['ID'], "IS_ACTIVE" => 1])->fetchAll();
                $returnedByItem = array();
                $returnQuery = $db->pdo()->prepare(
                        "SELECT ri.INVOICE_ITEM_ID, COALESCE(SUM(ri.RETURN_QTY), 0) AS RETURNED_QTY
                         FROM " . tableName::RMS_REFUND_ITEMS . " ri
                         INNER JOIN " . tableName::RMS_REFUNDS . " r
                           ON r.ID = ri.REFUND_ID AND r.STATUS = 'COMPLETED' AND r.IS_ACTIVE = 1
                         WHERE ri.INVOICE_ID = ? AND ri.IS_ACTIVE = 1
                         GROUP BY ri.INVOICE_ITEM_ID"
                );
                $returnQuery->execute(array(intval($master["ID"])));
                foreach ($returnQuery->fetchAll(PDO::FETCH_ASSOC) as $returnRow) {
                    $returnedByItem[intval($returnRow["INVOICE_ITEM_ID"])] = round(max(0, floatval($returnRow["RETURNED_QTY"])), 6);
                }
                $items = is_array($items) ? $items : array();
                foreach ($items as $itemIndex => $item) {
                    $itemId = intval(isset($item["ID"]) ? $item["ID"] : 0);
                    $billedQty = max(0, floatval(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : (isset($item["QNTY"]) ? $item["QNTY"] : 0)));
                    $returnedQty = isset($returnedByItem[$itemId]) ? $returnedByItem[$itemId] : 0;
                    $items[$itemIndex]["RETURNED_QTY"] = round($returnedQty, 6);
                    $items[$itemIndex]["RETURNABLE_QTY"] = round(max(0, $billedQty - $returnedQty), 6);
                }
                $feedback = $db->select(array(" * "), tableName::RMS_CUSTOMER_FEEDBACK)
                        ->where(array("INVOICE_ID" => $master["ID"], "IS_ACTIVE" => 1))
                        ->fetchRow();
                $response["SUCCESS"] = $master["ID"];
                $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
                $response["MASTER"] = $master;
                $response["ITEMS"] = $items;
                $response["RETURN_HISTORY"] = $returnedByItem;
                $response["FEEDBACK"] = $feedback ? $feedback : array();
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
        }
        $this->send_response($response);
    }

    public function customer_history() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "SUMMARY" => array(), "INVOICES" => array(), "TOP_ITEMS" => array(), "FEEDBACK" => array(), "LOYALTY" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $rawPhone = isset($arr["phone"]) ? trim($arr["phone"]) : (isset($arr["BUYER_PHONE_NO"]) ? trim($arr["BUYER_PHONE_NO"]) : "");
        $phone = $this->normalize_customer_phone($rawPhone);
        if (strlen($phone) < 6) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PHONE_REQUIRED";
            $this->send_response($response);
            return;
        }

        $phoneLike = "%" . $phone . "%";
        $db = new DbCompanyLoader($this->database);
        $invoices = $db->select(array("ID", "UUID", "VCH_NO", "LONGDATE", "TABLE_ID", "WAITER_ID", "BUYER_NAME", "BUYER_PHONE_NO", "DELIVERY_MODE", "GRAND_TOTAL", "RECEIPT_TOTAL", "OUTSTANDING_BALANCE", "ITEM_COUNT"), tableName::T_INV_VOUCHER_MASTER)
                ->filter("(VCH_GROUP = ? OR VCH_GROUP = ?) AND IS_ACTIVE = ? AND (BUYER_PHONE_NO = ? OR BUYER_PHONE_NO LIKE ?)", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, 1, $rawPhone, $phoneLike))
                ->order("LONGDATE", "DESC")
                ->limit(20)
                ->fetchAll();
        $invoices = is_array($invoices) ? $invoices : array();

        $summary = array(
            "PHONE" => $phone,
            "CUSTOMER_NAME" => "",
            "VISITS" => count($invoices),
            "TOTAL_SPEND" => 0,
            "AVG_BILL" => 0,
            "LAST_VISIT_ON" => 0,
            "LAST_INVOICE_NO" => "",
            "DUE_TOTAL" => 0
        );
        $invoiceIds = array();
        foreach ($invoices as $row) {
            $invoiceIds[] = intval($row["ID"]);
            $summary["TOTAL_SPEND"] += floatval($row["GRAND_TOTAL"]);
            $summary["DUE_TOTAL"] += floatval($row["OUTSTANDING_BALANCE"]);
            if ($summary["CUSTOMER_NAME"] === "" && trim($row["BUYER_NAME"]) !== "") {
                $summary["CUSTOMER_NAME"] = trim($row["BUYER_NAME"]);
            }
            if (intval($row["LONGDATE"]) > intval($summary["LAST_VISIT_ON"])) {
                $summary["LAST_VISIT_ON"] = intval($row["LONGDATE"]);
                $summary["LAST_INVOICE_NO"] = trim($row["VCH_NO"]);
            }
        }
        $summary["AVG_BILL"] = $summary["VISITS"] > 0 ? round($summary["TOTAL_SPEND"] / $summary["VISITS"], 2) : 0;

        $topItems = array();
        if (count($invoiceIds) > 0) {
            $placeholders = implode(',', array_fill(0, count($invoiceIds), '?'));
            $topItems = $db->select(array("ITEM_ID", "ITEM_NAME", "ROUND(SUM(COALESCE(QNTY_BILLED,0)), 3) AS QNTY", "ROUND(SUM(COALESCE(TOTAL_AMOUNT,0)), 2) AS TOTAL_AMOUNT"), tableName::V_INV_VOUCHER_ITEM)
                    ->filter("MASTER_ID IN ($placeholders) AND IS_ACTIVE = ?", array_merge($invoiceIds, array(1)))
                    ->groupBy("ITEM_ID, ITEM_NAME")
                    ->order("QNTY", "DESC")
                    ->limit(10)
                    ->fetchAll();
            $topItems = is_array($topItems) ? $topItems : array();
        }

        $this->ensure_customer_feedback_table();
        $feedback = $db->select(array("ID", "INVOICE_ID", "VCH_NO", "RATING", "FEEDBACK_TYPE", "FEEDBACK_NOTE", "FOLLOW_UP_REQUIRED", "FOLLOW_UP_STATUS", "CREATE_ON"), tableName::RMS_CUSTOMER_FEEDBACK)
                ->filter("IS_ACTIVE = ? AND CUSTOMER_PHONE LIKE ?", array(1, $phoneLike))
                ->order("CREATE_ON", "DESC")
                ->limit(10)
                ->fetchAll();
        $feedback = is_array($feedback) ? $feedback : array();
        $loyalty = $db->select(array("ID", "LEDGER_NAME", "PHONE_NO", "MEMBER_NO", "MEMBER_TYPE", "POINTS", "LOYALTY_POINTS", "LIFETIME_POINTS_EARNED", "LIFETIME_POINTS_REDEEMED", "CURRENT_TIER", "LAST_LOYALTY_ACTIVITY_ON"), tableName::LEDGER_MASTER)
                ->filter("IS_ACTIVE = ? AND (PHONE_NO = ? OR PHONE_NO LIKE ?)", array(1, $rawPhone, $phoneLike))
                ->order("ID", "DESC")
                ->fetchRow();
        $loyalty = $loyalty ? $loyalty : array();

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["SUMMARY"] = $summary;
        $response["INVOICES"] = $invoices;
        $response["TOP_ITEMS"] = $topItems;
        $response["FEEDBACK"] = $feedback;
        $response["LOYALTY"] = $loyalty;
        $this->send_response($response);
    }

    public function save_customer_feedback() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $invoiceId = intval(isset($arr["INVOICE_ID"]) ? $arr["INVOICE_ID"] : (isset($arr["MASTER_ID"]) ? $arr["MASTER_ID"] : 0));
        if ($invoiceId <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVOICE_REQUIRED";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $master = $db->select(array("ID", "UUID", "VCH_NO", "TABLE_ID", "WAITER_ID", "BUYER_NAME", "BUYER_PHONE_NO"), tableName::T_INV_VOUCHER_MASTER)
                ->where(array("ID" => $invoiceId))
                ->fetchRow();
        if (!$master) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVOICE_NOT_FOUND";
            $this->send_response($response);
            return;
        }

        $rating = $this->rating_value($arr, "RATING");
        $foodRating = $this->rating_value($arr, "FOOD_RATING");
        $serviceRating = $this->rating_value($arr, "SERVICE_RATING");
        $ambienceRating = $this->rating_value($arr, "AMBIENCE_RATING");
        if ($rating <= 0) {
            $ratingParts = array_filter(array($foodRating, $serviceRating, $ambienceRating), function ($value) {
                return intval($value) > 0;
            });
            $rating = count($ratingParts) > 0 ? intval(round(array_sum($ratingParts) / count($ratingParts))) : 0;
        }
        $note = trim(isset($arr["FEEDBACK_NOTE"]) ? $arr["FEEDBACK_NOTE"] : (isset($arr["COMMENT"]) ? $arr["COMMENT"] : ""));
        if ($rating <= 0 && $foodRating <= 0 && $serviceRating <= 0 && $ambienceRating <= 0 && $note === "") {
            $response["MASSAGE"] = $response["MESSAGE"] = "RATING_OR_COMMENT_REQUIRED";
            $this->send_response($response);
            return;
        }

        $this->ensure_customer_feedback_table();
        $tableId = intval(isset($master["TABLE_ID"]) ? $master["TABLE_ID"] : 0);
        $waiterId = intval(isset($master["WAITER_ID"]) ? $master["WAITER_ID"] : 0);
        $table = $tableId > 0 ? $this->get_table_by_id($tableId) : array();
        $waiter = $waiterId > 0 ? $db->select(array("ID", "NAME"), tableName::T_USERS)->where(array("ID" => $waiterId))->fetchRow() : array();
        $existing = $db->select(array("ID"), tableName::RMS_CUSTOMER_FEEDBACK)
                ->where(array("INVOICE_ID" => $invoiceId, "IS_ACTIVE" => 1))
                ->fetchRow();

        $customerName = trim(isset($arr["CUSTOMER_NAME"]) ? $arr["CUSTOMER_NAME"] : "");
        $customerPhone = trim(isset($arr["CUSTOMER_PHONE"]) ? $arr["CUSTOMER_PHONE"] : "");
        $now = time();
        $columns = array(
            "INVOICE_ID" => intval($master["ID"]),
            "INVOICE_UUID" => isset($master["UUID"]) ? $master["UUID"] : "",
            "VCH_NO" => isset($master["VCH_NO"]) ? $master["VCH_NO"] : "",
            "TABLE_ID" => $tableId,
            "TABLE_NAME" => $table && isset($table["TABLE_NAME"]) ? $table["TABLE_NAME"] : ($tableId > 0 ? "Table #" . $tableId : "No Table"),
            "WAITER_ID" => $waiterId,
            "WAITER_NAME" => $waiter && isset($waiter["NAME"]) ? $waiter["NAME"] : ($waiterId > 0 ? "User #" . $waiterId : "Unassigned"),
            "CUSTOMER_NAME" => $customerName !== "" ? $customerName : (isset($master["BUYER_NAME"]) ? $master["BUYER_NAME"] : ""),
            "CUSTOMER_PHONE" => $customerPhone !== "" ? $customerPhone : (isset($master["BUYER_PHONE_NO"]) ? $master["BUYER_PHONE_NO"] : ""),
            "RATING" => $rating,
            "FOOD_RATING" => $foodRating,
            "SERVICE_RATING" => $serviceRating,
            "AMBIENCE_RATING" => $ambienceRating,
            "FEEDBACK_TYPE" => $this->feedback_type_value(isset($arr["FEEDBACK_TYPE"]) ? $arr["FEEDBACK_TYPE"] : ""),
            "FEEDBACK_NOTE" => $note,
            "FOLLOW_UP_REQUIRED" => intval(isset($arr["FOLLOW_UP_REQUIRED"]) ? $arr["FOLLOW_UP_REQUIRED"] : 0) > 0 ? 1 : 0,
            "FOLLOW_UP_STATUS" => $this->feedback_follow_up_status(isset($arr["FOLLOW_UP_STATUS"]) ? $arr["FOLLOW_UP_STATUS"] : ""),
            "UPDATE_ON" => $now,
            "UPDATE_BY" => intval($this->userId),
            "IS_ACTIVE" => 1
        );

        $save = new DbCompanySave($this->database);
        if ($existing) {
            $id = intval($existing["ID"]);
            $save->set_table(tableName::RMS_CUSTOMER_FEEDBACK)->set_columns($columns)->update(array("ID" => $id));
        } else {
            $columns["CREATE_ON"] = $now;
            $columns["CREATE_BY"] = intval($this->userId);
            $id = intval($save->set_table(tableName::RMS_CUSTOMER_FEEDBACK)->set_columns($columns)->insert());
        }

        if (intval($id) <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "FEEDBACK_SAVE_FAILED";
            $this->send_response($response);
            return;
        }

        $row = $db->select(array(" * "), tableName::RMS_CUSTOMER_FEEDBACK)->where(array("ID" => $id))->fetchRow();
        $response["SUCCESS"] = $id;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $row ? $row : array();
        $this->send_response($response);
    }

    public function customer_feedback_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }
        $this->ensure_customer_feedback_table();

        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(array("ID", "INVOICE_ID", "VCH_NO", "TABLE_NAME", "WAITER_ID", "WAITER_NAME", "CUSTOMER_NAME", "CUSTOMER_PHONE", "RATING", "FOOD_RATING", "SERVICE_RATING", "AMBIENCE_RATING", "FEEDBACK_TYPE", "FEEDBACK_NOTE", "FOLLOW_UP_REQUIRED", "FOLLOW_UP_STATUS", "CREATE_ON", "UPDATE_ON"), tableName::RMS_CUSTOMER_FEEDBACK)
                ->filter("IS_ACTIVE = ? AND CREATE_ON BETWEEN ? AND ?", array(1, $from, $to))
                ->order("CREATE_ON", "DESC")
                ->fetchAll();
        $rows = is_array($rows) ? $rows : array();

        $summary = array("TOTAL" => count($rows), "AVG_RATING" => 0, "FOOD_AVG_RATING" => 0, "SERVICE_AVG_RATING" => 0, "AMBIENCE_AVG_RATING" => 0, "COMPLAINT_COUNT" => 0, "FOLLOW_UP_OPEN" => 0);
        $ratingTotal = 0;
        $ratingCount = 0;
        $foodTotal = 0; $foodCount = 0;
        $serviceTotal = 0; $serviceCount = 0;
        $ambienceTotal = 0; $ambienceCount = 0;
        foreach ($rows as $row) {
            $rating = intval($row["RATING"]);
            if ($rating > 0) {
                $ratingTotal += $rating;
                $ratingCount++;
            }
            if (intval($row["FOOD_RATING"]) > 0) {
                $foodTotal += intval($row["FOOD_RATING"]);
                $foodCount++;
            }
            if (intval($row["SERVICE_RATING"]) > 0) {
                $serviceTotal += intval($row["SERVICE_RATING"]);
                $serviceCount++;
            }
            if (intval($row["AMBIENCE_RATING"]) > 0) {
                $ambienceTotal += intval($row["AMBIENCE_RATING"]);
                $ambienceCount++;
            }
            if (strtoupper($row["FEEDBACK_TYPE"]) === "COMPLAINT") {
                $summary["COMPLAINT_COUNT"] ++;
            }
            if (intval($row["FOLLOW_UP_REQUIRED"]) > 0 && strtoupper($row["FOLLOW_UP_STATUS"]) !== "CLOSED") {
                $summary["FOLLOW_UP_OPEN"] ++;
            }
        }
        $summary["AVG_RATING"] = $ratingCount > 0 ? round($ratingTotal / $ratingCount, 2) : 0;
        $summary["FOOD_AVG_RATING"] = $foodCount > 0 ? round($foodTotal / $foodCount, 2) : $summary["AVG_RATING"];
        $summary["SERVICE_AVG_RATING"] = $serviceCount > 0 ? round($serviceTotal / $serviceCount, 2) : $summary["AVG_RATING"];
        $summary["AMBIENCE_AVG_RATING"] = $ambienceCount > 0 ? round($ambienceTotal / $ambienceCount, 2) : $summary["AVG_RATING"];

        $response["SUCCESS"] = count($rows) > 0 ? count($rows) : 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $rows;
        $response["SUMMARY"] = $summary;
        $response["DATE_FROM"] = $from;
        $response["DATE_TO"] = $to;
        $this->send_response($response);
    }

    public function order_token_no($order) {
        $ref = isset($order["ORDER_REFF"]) ? strtoupper(trim($order["ORDER_REFF"])) : "";
        if ($ref !== "") {
            $ref = preg_replace('/[^A-Z0-9\-]/', '', $ref);
            if ($ref !== "") {
                return substr($ref, -8);
            }
        }
        $vchNo = isset($order["VCH_NO"]) ? strtoupper(trim($order["VCH_NO"])) : "";
        $digits = preg_replace('/\D+/', '', $vchNo);
        if ($digits !== "") {
            return substr($digits, -4);
        }
        return str_pad(strval(intval(isset($order["ID"]) ? $order["ID"] : 0)), 4, "0", STR_PAD_LEFT);
    }

    public function build_print_data($docType, $master, $company = null, $station = '', $cancelledMode = false, $cancelledItemId = 0) {
        $db = new DbCompanyLoader($this->database);
        if (!$company) {
            $company = $db->select([" * "], tableName::T_COMPANY)->fetchRow() ?: [];
        }
        $company["COMPANY_LOGO"] = system_settings::getCompanyLogo($db);
        $company["UPI_ID"] = (class_exists("invoice_settings") && defined("invoice_settings::UPI_ID")) ? invoice_settings::getSetting(invoice_settings::UPI_ID) : (isset($company["UPI_ID"]) ? $company["UPI_ID"] : "");

        $table = [];
        $waiter = [];
        $items = [];
        $guestCount = 0;

        if ($docType === "KOT") {
            if (intval(isset($master["TABLE_ID"]) ? $master["TABLE_ID"] : 0) > 0) {
                $table = $db->select([" * "], "TABLES")->where(["ID" => intval($master["TABLE_ID"])])->fetchRow() ?: [];
            }
            if (intval(isset($master["WAITER_ID"]) ? $master["WAITER_ID"] : 0) > 0) {
                $waiter = $db->select([" * "], "USERS")->where(["ID" => intval($master["WAITER_ID"])])->fetchRow() ?: [];
            }

            if ($cancelledMode) {
                $cancelFilter = "MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ? AND CANCEL_REASON <> ?";
                $cancelParams = array($master["ID"], "KOT", 0, "");
                if ($cancelledItemId > 0) {
                    $cancelFilter .= " AND ID = ?";
                    $cancelParams[] = $cancelledItemId;
                }
                $items = $db->select([" * "], "INV_VOUCHER_ITEM_ORDER")
                        ->filter($cancelFilter, $cancelParams)
                        ->order("CANCELLED_ON", "DESC")
                        ->fetchAll() ?: [];
            } else {
                $items = $db->select([" * "], "INV_VOUCHER_ITEM_ORDER")
                        ->where(["MASTER_ID" => intval($master["ID"]), "IS_ACTIVE" => 1])
                        ->fetchAll() ?: [];
            }

            $this->enrich_kitchen_station_items($items);
            if (in_array(strtoupper($station), array("KITCHEN", "BAR", "TANDOOR", "PACKING", "DESSERT"))) {
                $filtered = [];
                foreach ($items as $itm) {
                    if (strtoupper(isset($itm["KITCHEN_STATION"]) ? $itm["KITCHEN_STATION"] : "") === strtoupper($station)) {
                        $filtered[] = $itm;
                    }
                }
                $items = $filtered;
            }

            $guestCount = intval(isset($master["GUEST_COUNT"]) ? $master["GUEST_COUNT"] : 0);
            $tokenNo = $this->order_token_no($master);
            $master["TOKEN_NO"] = $tokenNo;

            return [
                "docType" => "KOT",
                "master" => $master,
                "items" => $items,
                "table" => $table,
                "waiter" => $waiter,
                "company" => $company,
                "guestCount" => $guestCount,
                "station" => $station,
                "cancelledMode" => $cancelledMode
            ];
        } elseif ($docType === "TOKEN") {
            if (intval(isset($master["TABLE_ID"]) ? $master["TABLE_ID"] : 0) > 0) {
                $table = $db->select([" * "], "TABLES")->where(["ID" => intval($master["TABLE_ID"])])->fetchRow() ?: [];
            }
            if (intval(isset($master["WAITER_ID"]) ? $master["WAITER_ID"] : 0) > 0) {
                $waiter = $db->select([" * "], "USERS")->where(["ID" => intval($master["WAITER_ID"])])->fetchRow() ?: [];
            }
            $items = $db->select([" * "], tableName::INV_VOUCHER_ITEM_ORDER)
                    ->where(["MASTER_ID" => intval($master["ID"]), "IS_ACTIVE" => 1])
                    ->fetchAll() ?: [];
            $master["TOKEN_NO"] = $this->order_token_no($master);

            return [
                "docType" => "TOKEN",
                "master" => $master,
                "items" => $items,
                "table" => $table,
                "waiter" => $waiter,
                "company" => $company,
                "tokenNo" => $master["TOKEN_NO"]
            ];
        } elseif ($docType === "BILL") {
            if (intval(isset($master["TABLE_ID"]) ? $master["TABLE_ID"] : 0) > 0) {
                $table = $db->select([" * "], "TABLES")->where(["ID" => intval($master["TABLE_ID"])])->fetchRow() ?: [];
            }
            if (intval(isset($master["WAITER_ID"]) ? $master["WAITER_ID"] : 0) > 0) {
                $waiter = $db->select([" * "], "USERS")->where(["ID" => intval($master["WAITER_ID"])])->fetchRow() ?: [];
            }
            $items = $db->select([" * "], tableName::V_INV_VOUCHER_ITEM)
                    ->where(["MASTER_ID" => intval($master["ID"]), "MODULE_TYPE" => "SALE", "IS_ACTIVE" => 1])
                    ->fetchAll() ?: [];

            $covers = $db->select(["IFNULL(SUM(GUEST_COUNT), 0) AS GUEST_COUNT"], "INV_VOUCHER_MASTER_ORDER")
                    ->where(["CONVERT_ID" => intval($master["ID"]), "IS_ACTIVE" => 1])
                    ->fetchRow();
            $guestCount = $covers ? intval($covers["GUEST_COUNT"]) : intval(isset($master["GUEST_COUNT"]) ? $master["GUEST_COUNT"] : 0);

            return [
                "docType" => "BILL",
                "master" => $master,
                "items" => $items,
                "table" => $table,
                "waiter" => $waiter,
                "company" => $company,
                "guestCount" => $guestCount
            ];
        }

        return [
            "docType" => $docType,
            "master" => $master,
            "company" => $company,
            "items" => $items,
            "table" => $table,
            "waiter" => $waiter
        ];
    }

    public function print_jobs_pending() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $station = strtoupper(trim(isset($arr["STATION_CODE"]) ? $arr["STATION_CODE"] : (isset($arr["STATION"]) ? $arr["STATION"] : "")));
        $terminalId = trim(isset($arr["TERMINAL_ID"]) ? $arr["TERMINAL_ID"] : "");
        $limit = intval(isset($arr["LIMIT"]) ? $arr["LIMIT"] : 100);
        $rows = RmsPrintJobStore::pending($this->database, $limit, $station, $terminalId);
        $response["SUCCESS"] = count($rows);
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $rows;
        $this->send_response($response);
    }

    public function print_jobs_claim() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $station = strtoupper(trim(isset($arr["STATION_CODE"]) ? $arr["STATION_CODE"] : (isset($arr["STATION"]) ? $arr["STATION"] : "")));
        $terminalId = trim(isset($arr["TERMINAL_ID"]) ? $arr["TERMINAL_ID"] : "");
        $limit = intval(isset($arr["LIMIT"]) ? $arr["LIMIT"] : 10);
        $rows = RmsPrintJobStore::claimPending($this->database, $limit, $station, $this->userId, 300, $terminalId);
        $response["SUCCESS"] = count($rows);
        $response["MASSAGE"] = $response["MESSAGE"] = "PRINT_JOBS_CLAIMED";
        $response["RS"] = $rows;
        $this->send_response($response);
    }

    /**
     * Return the canonical printable payload for a claimed job. A worker may
     * only read a job while it still owns the processing lease; completion is
     * recorded separately through print_job_update.
     */
    public function print_job_payload() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $jobId = intval(isset($arr["JOB_ID"]) ? $arr["JOB_ID"] : (isset($arr["ID"]) ? $arr["ID"] : 0));
        $terminalId = trim(isset($arr["TERMINAL_ID"]) ? $arr["TERMINAL_ID"] : "");
        if ($jobId <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PRINT_JOB_ID_REQUIRED";
            $this->send_response($response);
            return;
        }

        $this->ensure_print_audit_table();
        $pdo = (new DbCompanyLoader($this->database))->pdo();
        $jobQuery = $pdo->prepare(
                "SELECT * FROM " . tableName::RMS_PRINT_JOBS . "
                 WHERE ID = ? AND IS_ACTIVE = 1 AND STATUS = 'PROCESSING' AND UPDATE_BY = ?
                   AND UPDATE_ON > ?
                   AND (TERMINAL_ID = '' OR TERMINAL_ID = ?)
                 LIMIT 1"
        );
        $jobQuery->execute([$jobId, intval($this->userId), time() - 300, $terminalId]);
        $job = $jobQuery->fetch(PDO::FETCH_ASSOC);
        if (!$job) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PRINT_JOB_LEASE_NOT_FOUND";
            $this->send_response($response);
            return;
        }

        $docType = strtoupper(trim(isset($job["DOC_TYPE"]) ? $job["DOC_TYPE"] : ""));
        $master = null;
        $printUrl = "";
        $company = $auth->getResult();
        $companyUuid = is_array($company) && isset($company["UUID"]) ? $company["UUID"] : Session::getCompanyUUID();
        $db = new DbCompanyLoader($this->database);
        if ($docType === "KOT") {
            $master = $db->select([" * "], tableName::INV_VOUCHER_MASTER_ORDER)
                    ->where(["ID" => intval($job["MASTER_ID"]), "IS_ACTIVE" => 1])
                    ->fetchRow();
            if ($master && trim(isset($master["UUID"]) ? $master["UUID"] : "") !== "") {
                $printUrl = "/print_action/kot/" . $companyUuid . "/" . rawurlencode($master["UUID"]);
            }
        } elseif ($docType === "TOKEN") {
            $master = $db->select([" * "], tableName::INV_VOUCHER_MASTER_ORDER)
                    ->where(["ID" => intval($job["MASTER_ID"]), "IS_ACTIVE" => 1])
                    ->fetchRow();
            if ($master && trim(isset($master["UUID"]) ? $master["UUID"] : "") !== "") {
                $printUrl = "/print_action/order_token/" . $companyUuid . "/" . rawurlencode($master["UUID"]);
            }
        } elseif (in_array($docType, ["BILL", "INVOICE"], true)) {
            $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->where(["ID" => intval($job["MASTER_ID"]), "IS_ACTIVE" => 1])
                    ->fetchRow();
            if ($master) {
                $printUrl = "/print_action/rms_pos/" . $companyUuid . "/" . intval($master["ID"]);
            }
        }
        if (!$master) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PRINT_DOCUMENT_NOT_FOUND";
            $this->send_response($response);
            return;
        }

        $printData = $this->build_print_data($docType === "INVOICE" ? "BILL" : $docType, $master, $company, isset($job["STATION_CODE"]) ? $job["STATION_CODE"] : "");
        $leaseSeconds = 300;
        $response["SUCCESS"] = $jobId;
        $response["MASSAGE"] = $response["MESSAGE"] = "PRINT_JOB_PAYLOAD_READY";
        $response["RS"] = array(
            "JOB" => $job,
            "PRINT_URL" => $printUrl,
            "PRINT_DATA" => $printData,
            "LEASE_UNTIL" => intval($job["UPDATE_ON"]) + $leaseSeconds
        );
        $this->send_response($response);
    }

    public function print_job_update() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $jobId = intval(isset($arr["JOB_ID"]) ? $arr["JOB_ID"] : (isset($arr["ID"]) ? $arr["ID"] : 0));
        $success = isset($arr["SUCCESS"]) && (intval($arr["SUCCESS"]) === 1 || strtolower(trim($arr["SUCCESS"])) === "true");
        $error = trim(isset($arr["ERROR"]) ? $arr["ERROR"] : (isset($arr["LAST_ERROR"]) ? $arr["LAST_ERROR"] : ""));
        $terminalId = trim(isset($arr["TERMINAL_ID"]) ? $arr["TERMINAL_ID"] : "");
        if ($jobId <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PRINT_JOB_ID_REQUIRED";
            $this->send_response($response);
            return;
        }

        $updated = RmsPrintJobStore::markAttempt($this->database, $jobId, $success, $error, $this->userId, $terminalId);
        if ($updated) {
            $response["SUCCESS"] = $jobId;
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        } else {
            $response["MASSAGE"] = $response["MESSAGE"] = "PRINT_JOB_UPDATE_FAILED";
        }
        $this->send_response($response);
    }

    public function print_job_retry() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }
        if (!RmsAuthorization::canManage()) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PERMISSION_DENIED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $operationResponse = $this->begin_operation("print_job_retry", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $jobId = intval(isset($arr["JOB_ID"]) ? $arr["JOB_ID"] : (isset($arr["ID"]) ? $arr["ID"] : 0));
        $reason = trim(isset($arr["REASON"]) ? $arr["REASON"] : (isset($arr["PRINT_REASON"]) ? $arr["PRINT_REASON"] : ""));
        if ($jobId <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PRINT_JOB_ID_REQUIRED";
            $this->send_response($response);
            return;
        }
        if ($reason === "") {
            $response["MASSAGE"] = $response["MESSAGE"] = "PRINT_RETRY_REASON_REQUIRED";
            $this->send_response($response);
            return;
        }

        $result = RmsPrintJobStore::retry($this->database, $jobId, $reason, $this->userId);
        $response["SUCCESS"] = isset($result["SUCCESS"]) ? $result["SUCCESS"] : 0;
        $response["MASSAGE"] = $response["MESSAGE"] = isset($result["MESSAGE"]) ? $result["MESSAGE"] : "PRINT_RETRY_FAILED";
        $this->send_response($response);
    }

    public function register_print_audit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "PRINT_URL" => "", "STATION_URLS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $operationResponse = $this->begin_operation("register_print_audit", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $docType = isset($arr["DOC_TYPE"]) ? strtoupper(trim($arr["DOC_TYPE"])) : "";
        $reason = isset($arr["PRINT_REASON"]) ? trim($arr["PRINT_REASON"]) : "";
        $printMode = isset($arr["PRINT_MODE"]) ? strtoupper(trim($arr["PRINT_MODE"])) : "";
        if (!in_array($printMode, array("NONE", "FULL", "STATION", "BOTH"), true)) {
            $printMode = "";
        }
        $this->ensure_print_audit_table();

        $db = new DbCompanyLoader($this->database);
        $master = array();
        $docTable = "";
        $printUrl = "";
        $stationUrls = array();
        $company = $auth->getResult();
        $companyUuid = isset($company["UUID"]) ? $company["UUID"] : Session::getCompanyUUID();
        if ($docType === "KOT") {
            $uuid = isset($arr["UUID"]) ? trim($arr["UUID"]) : "";
            $master = $db->select(array(" * "), tableName::INV_VOUCHER_MASTER_ORDER)
                    ->where(array("UUID" => $uuid, "IS_ACTIVE" => 1))
                    ->fetchRow();
            $docTable = tableName::INV_VOUCHER_MASTER_ORDER;
            $printUrl = "/print_action/kot/" . $companyUuid . "/" . rawurlencode($uuid);
            if ($master && ($this->rms_setting_enabled("AUTO_PRINT_BY_STATION") || in_array($printMode, array("STATION", "BOTH"), true))) {
                $stationUrls = $this->kot_station_print_urls($master, $companyUuid);
            }
        } elseif ($docType === "TOKEN") {
            $uuid = isset($arr["UUID"]) ? trim($arr["UUID"]) : "";
            $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
            $master = $db->select(array(" * "), tableName::INV_VOUCHER_MASTER_ORDER)
                    ->filter("(ID = ? OR UUID = ?) AND IS_ACTIVE = 1", array($id, $uuid))
                    ->fetchRow();
            $docTable = tableName::INV_VOUCHER_MASTER_ORDER;
            if ($master) {
                $printUrl = "/print_action/order_token/" . $companyUuid . "/" . rawurlencode($master["UUID"]);
            }
        } elseif ($docType === "BILL") {
            $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
            $master = $db->select(array(" * "), tableName::T_INV_VOUCHER_MASTER)
                    ->where(array("ID" => $id))
                    ->fetchRow();
            $docTable = tableName::T_INV_VOUCHER_MASTER;
            $printUrl = "/print_action/rms_pos/" . $companyUuid . "/" . intval($id);
        }

        if (!$master) {
            $response["MASSAGE"] = $response["MESSAGE"] = "PRINT_DOCUMENT_NOT_FOUND";
            $this->send_response($response);
            return;
        }
        $printData = $this->build_print_data($docType, $master, $company, isset($arr["STATION"]) ? $arr["STATION"] : "");
        if ($docType === "KOT" && !$this->rms_setting_enabled("TRACK_KOT_PRINT_AUDIT")) {
            $printJobId = RmsPrintJobStore::enqueue(
                    $this->database,
                    $docType,
                    intval($master["ID"]),
                    0,
                    isset($arr["STATION"]) ? $arr["STATION"] : "",
                    isset($arr["TERMINAL_ID"]) ? $arr["TERMINAL_ID"] : "",
                    RmsRequestContext::operationUuid(),
                    $this->userId
            );
            $response["SUCCESS"] = intval($master["ID"]);
            $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
            $response["PRINT_URL"] = $printUrl;
            $response["STATION_URLS"] = $stationUrls;
            $response["PRINT_DATA"] = $printData;
            $response["PRINT_ACTION"] = "PRINT";
            $response["PRINT_COUNT"] = intval(isset($master["IS_PRINT"]) ? $master["IS_PRINT"] : 0);
            $response["IS_REPRINT"] = 0;
            $response["PRINT_JOB_ID"] = intval($printJobId);
            $this->send_response($response);
            return;
        }

        $oldPrintCount = intval(isset($master["IS_PRINT"]) ? $master["IS_PRINT"] : 0);
        $newPrintCount = $oldPrintCount + 1;
        $isReprint = $oldPrintCount > 0;
        if ($isReprint && $reason === "") {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPRINT_REASON_REQUIRED";
            $response["IS_REPRINT"] = 1;
            $this->send_response($response);
            return;
        }

        $now = time();
        $columns = array(
            "DOC_TYPE" => $docType,
            "DOC_TABLE" => $docTable,
            "MASTER_ID" => intval($master["ID"]),
            "MASTER_UUID" => isset($master["UUID"]) ? $master["UUID"] : "",
            "VCH_NO" => isset($master["VCH_NO"]) ? $master["VCH_NO"] : "",
            "TABLE_ID" => intval(isset($master["TABLE_ID"]) ? $master["TABLE_ID"] : 0),
            "PRINT_ACTION" => $isReprint ? "REPRINT" : "PRINT",
            "PRINT_REASON" => $reason,
            "PRINT_COUNT" => $newPrintCount,
            "PRINTED_BY" => intval($this->userId),
            "PRINTED_ON" => $now,
            "IP_ADDRESS" => isset($_SERVER["REMOTE_ADDR"]) ? $_SERVER["REMOTE_ADDR"] : "",
            "USER_AGENT" => isset($_SERVER["HTTP_USER_AGENT"]) ? $_SERVER["HTTP_USER_AGENT"] : "",
            "IS_ACTIVE" => 1
        );

        $transactionResult = RmsTransaction::runResponse(
                (new DbCompanyLoader($this->database))->pdo(),
                function ($pdo) use ($columns, $docTable, $newPrintCount, $now, $master, $docType, $arr) {
                    $save = new DbCompanySave($this->database);
                    $auditId = $save->set_table(tableName::RMS_PRINT_AUDIT)->set_columns($columns)->insert();
                    if (intval($auditId) <= 0) {
                        return array("SUCCESS" => 0, "MESSAGE" => "PRINT_AUDIT_SAVE_FAILED");
                    }

                    $update = new DbCompanySave($this->database);
                    $updated = $update->set_table($docTable)->set_columns(array(
                        "IS_PRINT" => $newPrintCount,
                        "PRINT_ON" => $now
                    ))->update(array("ID" => intval($master["ID"])));
                    if (intval($updated) <= 0) {
                        return array("SUCCESS" => 0, "MESSAGE" => "PRINT_DOCUMENT_UPDATE_FAILED");
                    }

                    $printJobId = RmsPrintJobStore::enqueue(
                            $this->database,
                            $docType,
                            intval($master["ID"]),
                            0,
                            isset($arr["STATION"]) ? $arr["STATION"] : "",
                            isset($arr["TERMINAL_ID"]) ? $arr["TERMINAL_ID"] : "",
                            RmsRequestContext::operationUuid(),
                            $this->userId,
                            $pdo
                    );
                    if (intval($printJobId) <= 0) {
                        return array("SUCCESS" => 0, "MESSAGE" => "PRINT_JOB_ENQUEUE_FAILED");
                    }
                    return array("SUCCESS" => intval($auditId), "PRINT_JOB_ID" => intval($printJobId));
                }
        );
        if (!is_array($transactionResult) || intval(isset($transactionResult["SUCCESS"]) ? $transactionResult["SUCCESS"] : 0) <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = isset($transactionResult["MESSAGE"]) ? $transactionResult["MESSAGE"] : "PRINT_TRANSACTION_FAILED";
            $this->send_response($response);
            return;
        }
        $auditId = intval($transactionResult["SUCCESS"]);
        $printJobId = intval(isset($transactionResult["PRINT_JOB_ID"]) ? $transactionResult["PRINT_JOB_ID"] : 0);

        $response["SUCCESS"] = intval($auditId);
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["PRINT_URL"] = $printUrl;
        $response["STATION_URLS"] = $stationUrls;
        $response["PRINT_DATA"] = $printData;
        $response["PRINT_ACTION"] = $isReprint ? "REPRINT" : "PRINT";
        $response["PRINT_COUNT"] = $newPrintCount;
        $response["IS_REPRINT"] = $isReprint ? 1 : 0;
        $response["PRINT_JOB_ID"] = intval($printJobId);
        $this->send_response($response);
    }

    public function print_audit_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_GET);
        $arr = is_array($arr) ? $arr : array();
        $from = $this->parse_report_date(isset($arr["from"]) ? $arr["from"] : "", true);
        $to = $this->parse_report_date(isset($arr["to"]) ? $arr["to"] : "", false);
        $page = max(1, intval(isset($arr["PAGE"]) ? $arr["PAGE"] : 1));
        $pageSize = max(1, min(500, intval(isset($arr["PAGE_SIZE"]) ? $arr["PAGE_SIZE"] : 100)));
        $offset = ($page - 1) * $pageSize;
        if ($this->report_range_exceeded($from, $to)) {
            $response["MASSAGE"] = $response["MESSAGE"] = "REPORT_DATE_RANGE_TOO_LARGE";
            $this->send_response($response);
            return;
        }
        $this->ensure_print_audit_table();

        $db = new DbCompanyLoader($this->database);
        $users = $db->select(array("ID", "NAME"), tableName::T_USERS)->where(array("IS_ACTIVE" => 1))->fetchAll();
        $userNames = array();
        foreach (is_array($users) ? $users : array() as $user) {
            $userNames[intval($user["ID"])] = trim($user["NAME"]) !== "" ? $user["NAME"] : "User #" . $user["ID"];
        }

        $totalRow = $db->count("ID", tableName::RMS_PRINT_AUDIT)
                ->filter("IS_ACTIVE = ? AND PRINTED_ON BETWEEN ? AND ?", array(1, $from, $to))
                ->fetchRow();
        $totalRows = intval(isset($totalRow["TOTAL"]) ? $totalRow["TOTAL"] : 0);
        $rows = $db->select(array("ID", "DOC_TYPE", "MASTER_ID", "MASTER_UUID", "VCH_NO", "TABLE_ID", "PRINT_ACTION", "PRINT_REASON", "PRINT_COUNT", "PRINTED_BY", "PRINTED_ON", "IP_ADDRESS"), tableName::RMS_PRINT_AUDIT)
                ->filter("IS_ACTIVE = ? AND PRINTED_ON BETWEEN ? AND ?", array(1, $from, $to))
                ->order("PRINTED_ON", "DESC")
                ->limit($pageSize)
                ->offset($offset)
                ->fetchAll();
        $rows = is_array($rows) ? $rows : array();
        $reprintCount = 0;
        foreach ($rows as $index => $row) {
            $uid = intval($row["PRINTED_BY"]);
            $rows[$index]["PRINTED_BY_NAME"] = $uid > 0 && isset($userNames[$uid]) ? $userNames[$uid] : "-";
            $rows[$index]["DOC_NO"] = isset($row["VCH_NO"]) && trim($row["VCH_NO"]) !== "" ? $row["VCH_NO"] : "#" . $row["MASTER_ID"];
            $rows[$index]["ACTION_TYPE"] = isset($row["PRINT_ACTION"]) ? $row["PRINT_ACTION"] : "PRINT";
            $rows[$index]["REASON"] = isset($row["PRINT_REASON"]) ? $row["PRINT_REASON"] : "-";
            $rows[$index]["CREATE_ON"] = isset($row["PRINTED_ON"]) ? intval($row["PRINTED_ON"]) : 0;
            if (strpos(strtoupper(isset($row["PRINT_ACTION"]) ? $row["PRINT_ACTION"] : ""), "REPRINT") !== false || intval(isset($row["PRINT_COUNT"]) ? $row["PRINT_COUNT"] : 0) > 1) {
                $reprintCount++;
            }
        }
        $summary = array(
            "TOTAL_PRINTS" => $totalRows,
            "REPRINT_COUNT" => $reprintCount
        );

        $response["SUCCESS"] = count($rows) > 0 ? count($rows) : 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $rows;
        $response["SUMMARY"] = $summary;
        $response["PAGINATION"] = array(
            "PAGE" => $page,
            "PAGE_SIZE" => $pageSize,
            "TOTAL_ROWS" => $totalRows,
            "TOTAL_PAGES" => $pageSize > 0 ? intval(ceil($totalRows / $pageSize)) : 0
        );
        $response["DATE_FROM"] = $from;
        $response["DATE_TO"] = $to;
        $this->send_response($response);
    }

    public function upload_magic_menu() {
        $response = array("SUCCESS" => 0, "MESSAGE" => "INVALID_REQUEST", "JOB_ID" => null);
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $response["MESSAGE"] = "No file uploaded or upload error.";
            $this->send_response($response);
            return;
        }

        $company_id = isset($_SESSION["COMPANY_ID"]) ? $_SESSION["COMPANY_ID"] : "COMP001";
        $file_id = uniqid("MENU_");

        $cfile = new CURLFile($_FILES['file']['tmp_name'], $_FILES['file']['type'], $_FILES['file']['name']);

        $postData = array(
            'file' => $cfile,
            'company_id' => $company_id,
            'file_id' => $file_id
        );

        $ch = curl_init("http://72.60.206.164:8000/api/restaurant-menus/extract");
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        // Using placeholder key until configured
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "X-API-Key: dulon"
        ));

        $result = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpcode == 200 || $httpcode == 202) {
            $json = json_decode($result, true);
            if (isset($json['job_id'])) {
                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Job queued.";
                $response["JOB_ID"] = $json['job_id'];
            } elseif (isset($json['data'])) {
                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Extraction completed successfully.";
                $response["DATA"] = $json['data'];
            } else {
                $response["MESSAGE"] = "Job ID not returned by AI.";
            }
        } else {
            $response["MESSAGE"] = "AI Server Error: " . $httpcode;
        }

        $this->send_response($response);
    }

    public function poll_magic_menu_job($jobId) {
        $response = array("SUCCESS" => 0, "MESSAGE" => "INVALID_REQUEST", "JOB" => null);
        if (empty($jobId)) {
            $this->send_response($response);
            return;
        }

        $ch = curl_init("http://72.60.206.164:8000/api/jobs/" . urlencode($jobId));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "X-API-Key: dulon"
        ));
        $result = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpcode == 200) {
            $json = json_decode($result, true);
            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "Success";
            $response["JOB"] = $json;
        } else {
            $response["MESSAGE"] = "Failed to fetch job status.";
        }
        $this->send_response($response);
    }

    public function save_magic_menu_items() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if (!$isAuth) {
            $this->send_response(RmsResponse::failure("UNAUTHORIZED", "Unauthorized."));
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['items']) || !is_array($data['items'])) {
            $this->send_response(RmsResponse::failure("INVALID_MAGIC_MENU_PAYLOAD", "The import must contain menu items."));
            return;
        }

        $fromMenuMaster = isset($data["RMS_ADD_DISH"]) && intval($data["RMS_ADD_DISH"]) === 1;
        $requestedMenuId = intval(isset($data["RMS_MENU_ID"]) ? $data["RMS_MENU_ID"] : 0);
        if ($fromMenuMaster && $requestedMenuId > 0 && RmsMenuService::isManagementEnabled($this->database) && !RmsAuthorization::canManage()) {
            $this->send_response(RmsResponse::failure("PERMISSION_DENIED", "You do not have permission to add dishes to this menu."));
            return;
        }

        $endpoint = "save_magic_menu_items";
        if (!empty($data["OPERATION_UUID"]) || !empty($_SERVER["HTTP_IDEMPOTENCY_KEY"]) || !empty($_SERVER["HTTP_X_OPERATION_UUID"])) {
            $schemaVersion = $fromMenuMaster ? self::OPERATIONS_SCHEMA_VERSION : RmsMigrations::CURRENT_VERSION;
            $previous = $this->begin_operation($endpoint, $data, $schemaVersion);
            if (is_array($previous)) {
                $this->send_response($previous);
                return;
            }
        } else {
            RmsRequestContext::begin($endpoint);
        }

        try {
            $menu = $fromMenuMaster ? RmsMenuService::resolveDishMenu($this->database, $requestedMenuId) : null;
            $menuId = $menu ? intval($menu["ID"]) : 0;
            $pdo = (new DbCompanyLoader($this->database))->pdo();
            $godownId = settings::resolveGodownId();
            list($operationId, $operationStore) = $this->transaction_operation_context($endpoint);
            $response = RmsTransaction::run($pdo, function ($pdo) use ($data, $godownId, $operationId, $operationStore, $menuId) {
                $pricingIds = $this->insert_magic_menu_inventory($pdo, $data['items'], $godownId);
                if ($menuId > 0) {
                    foreach ($pricingIds as $pricingId) {
                        RmsMenuService::attachDish($this->database, $this->userId, $menuId, $pricingId);
                    }
                }
                $count = count($pricingIds);
                $response = array(
                    "SUCCESS" => 1,
                    "MESSAGE" => "Successfully imported " . $count . " items.",
                    "RS" => array("IMPORTED_COUNT" => $count, "GODOWN_ID" => $godownId, "PRICING_IDS" => $pricingIds, "MENU_ID" => $menuId)
                );
                return $this->complete_transaction_operation($pdo, $operationId, $operationStore, $response);
            });
            $this->activeOperation = null;
        } catch (InvalidArgumentException $exception) {
            $response = RmsResponse::failure("INVALID_MAGIC_MENU_PAYLOAD", $exception->getMessage());
        } catch (Exception $exception) {
            error_log("Magic Menu import failed [" . RmsRequestContext::traceId() . "]: " . $exception->getMessage());
            $response = RmsResponse::failure("MAGIC_MENU_IMPORT_FAILED", "The dishes could not be saved.");
        } catch (Throwable $exception) {
            error_log("Magic Menu import failed [" . RmsRequestContext::traceId() . "]: " . $exception->getMessage());
            $response = RmsResponse::failure("MAGIC_MENU_IMPORT_FAILED", "The dishes could not be saved.");
        }
        $this->send_response($response);
    }

    private function insert_magic_menu_inventory($pdo, $items, $godownId) {
        $dbSave = new DbCompanySave($this->database, $pdo);
        $categoryLookup = $pdo->prepare("SELECT ID FROM " . tableName::INVENTORY_CATEGORY
                . " WHERE NAME = ? AND TYPE = 'CATEGORY' AND IS_ACTIVE = 1 ORDER BY ID ASC LIMIT 1");
        $now = Dates::get_current_millis();
        $categoryCache = array();
        $pricingIds = array();

        foreach ($items as $item) {
            if (!is_array($item) || !isset($item['name']) || !is_string($item['name']) || trim($item['name']) === "") {
                throw new InvalidArgumentException("Each menu item must have a name.");
            }
            $baseName = trim($item['name']);
            $catName = isset($item['category']) && is_string($item['category']) ? trim($item['category']) : "";
            if ($catName === "") {
                $catName = "Restaurant Menu";
            }

            if (!isset($categoryCache[$catName])) {
                $categoryLookup->execute(array($catName));
                $categoryId = intval($categoryLookup->fetchColumn());
                $categoryLookup->closeCursor();
                if ($categoryId <= 0) {
                    $categoryId = $dbSave->set_table(tableName::INVENTORY_CATEGORY)->set_columns([
                                "NAME" => $catName,
                                "TYPE" => "CATEGORY",
                                "CREATE_ON" => $now,
                                "CREATE_BY" => $this->userId
                            ])->insert();
                    if ($categoryId <= 0) {
                        throw new RuntimeException("MAGIC_MENU_CATEGORY_INSERT_FAILED");
                    }
                }
                $categoryCache[$catName] = $categoryId;
            }

            $basePrice = isset($item['base_price']) ? $item['base_price'] : 0;
            $variations = isset($item['variations']) ? $item['variations'] : array();
            if (!is_array($variations)) {
                throw new InvalidArgumentException("The menu item variations are invalid.");
            }
            $variations = $variations ?: array(array("price" => $basePrice));

            foreach ($variations as $var) {
                $rawPrice = isset($var['price']) ? $var['price'] : $basePrice;
                $price = is_numeric($rawPrice) ? floatval($rawPrice) : NAN;
                if (!is_array($var) || !is_finite($price) || $price < 0) {
                    throw new InvalidArgumentException("Each menu item must have a valid price.");
                }
                $option = isset($var['option']) && is_string($var['option']) ? trim($var['option']) : "";
                $varName = in_array($option, array('', 'Standard', 'Full'), true) ? "" : " (" . $option . ")";
                $itemName = $baseName . $varName;

                $masterData = [
                    "ITEM_NAME" => $itemName,
                    "ITEM_CODE" => "MM-" . strtoupper(substr(str_replace("-", "", RmsRequestContext::uuid()), 0, 24)),
                    "CATEGORY_ID" => $categoryCache[$catName],
                    "CATEGORY_NAME" => $catName,
                    "UNIT" => "PCS",
                    "ALT_UNIT" => "PCS",
                    "UNIT_CONVERSION" => 1,
                    "CREATE_ON" => $now,
                    "CREATE_BY" => $this->userId
                ];

                $diet = [];
                if (isset($item['dietary'])) {
                    if (isset($item['dietary']['is_veg']) && $item['dietary']['is_veg'])
                        $diet[] = "Veg";
                    if (isset($item['dietary']['is_non_veg']) && $item['dietary']['is_non_veg'])
                        $diet[] = "Non-Veg";
                }
                if (!empty($diet)) {
                    $masterData["DESCRIPTION"] = implode(", ", $diet);
                }

                $invId = $dbSave->set_table(tableName::INVENTORY_MASTER)->set_columns($masterData)->insert();

                if ($invId <= 0) {
                    throw new RuntimeException("MAGIC_MENU_PRODUCT_INSERT_FAILED");
                }
                $cost = round($price * 0.4, 2);
                $priceData = [
                    "INV_ID" => $invId,
                    "GODOWN_ID" => $godownId,
                    "MRP_SU" => $price,
                    "MRP" => $price,
                    "PRICE_WITH_TAX_SU" => $price,
                    "PRICE_WITH_TAX" => $price,
                    "PRICE_WITHOUT_TAX_SU" => $price,
                    "PRICE_WITHOUT_TAX" => $price,
                    "COST_WITH_TAX_SU" => $cost,
                    "COST_WITH_TAX" => $cost,
                    "COST_WITHOUT_TAX_SU" => $cost,
                    "COST_WITHOUT_TAX" => $cost,
                    "OPENING_STOCK" => 0,
                    "TAX_PERCENTAGE" => 0,
                    "CREATE_ON" => $now,
                    "CREATE_BY" => $this->userId
                ];
                $priceId = intval($dbSave->set_table(tableName::INVENTORY_STOCK_PRICE)->set_columns($priceData)->insert());
                if ($priceId <= 0) {
                    throw new RuntimeException("MAGIC_MENU_PRICE_INSERT_FAILED");
                }
                $pricingIds[] = $priceId;
            }
        }

        $view = new DbCompanyLoader($this->database, $pdo);
        $placeholders = implode(",", array_fill(0, count($pricingIds), "?"));
        $visible = $view->count("DISTINCT ID", tableName::V_INVENTORY_MASTER)
                ->filter("ID IN (" . $placeholders . ") AND GODOWN_ID = ? AND IS_ACTIVE = 1", array_merge($pricingIds, array($godownId)))
                ->fetchRow();
        if (!$visible || intval($visible["TOTAL"]) !== count($pricingIds)) {
            throw new RuntimeException("MAGIC_MENU_PRODUCTS_NOT_VISIBLE");
        }
        return $pricingIds;
    }

    public function get_menu_items() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $products = RmsMenuService::getInventoryItems($this->database);
        if (RmsMigrations::isApplied($this->database, self::OPERATIONS_SCHEMA_VERSION)) {
            $products = $this->enrich_products_availability($products, false);
        }
        $categories = $db->select([" * "], tableName::INVENTORY_CATEGORY)->where(["IS_ACTIVE" => 1, "TYPE" => "CATEGORY"])->order("NAME", "ASC")->fetchAll();
        $categories = is_array($categories) ? $categories : array();

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = array(
            "products" => $products,
            "categories" => $categories
        );
        $this->send_response($response);
    }

}
