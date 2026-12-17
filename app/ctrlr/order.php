<?php

class order extends Controller {

    const OPERATIONS_SCHEMA_VERSION = 5;
    const MENU_CATALOG_SCHEMA_VERSION = 12;

    private $database = null;

    public function index() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::SALE, 1])
                    ->fetchRow();

            $current_window = system_settings::getSetting(system_settings::SALE_WINDOW);
            $this->load_data("main/sale/enter/" . $current_window, ["MASTER" => NULL, "VCH_SETUP" => $vch]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function menu() {
        Session::apiHeader();
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $multipleMenusEnabled = RmsMenuService::isManagementEnabled($this->database);
            $menuCatalogAvailable = RmsMigrations::isApplied($this->database, self::MENU_CATALOG_SCHEMA_VERSION);
            $menus = array();
            if ($menuCatalogAvailable) {
                try {
                    $menus = RmsMenuService::listMenus($this->database);
                } catch (Exception $e) {
                    error_log("RMS menu catalog load failed: " . $e->getMessage());
                    $menuCatalogAvailable = false;
                }
            }
            $requestedMenu = isset($_GET["menu_id"]) && is_string($_GET["menu_id"]) ? $_GET["menu_id"] : "";
            $showAllMenuItems = !$multipleMenusEnabled || $requestedMenu === "all" || !$menus;
            $selectedMenu = array();
            if (!$showAllMenuItems) {
                try {
                    $menuId = intval($requestedMenu);
                    $activeMenusById = array_column($menus, null, "ID");
                    $selectedMenu = isset($activeMenusById[$menuId])
                            ? $activeMenusById[$menuId] : RmsMenuService::resolveMenu($this->database);
                    $products = RmsMenuService::getMenuItems($this->database, intval($selectedMenu["ID"]));
                } catch (Exception $exception) {
                    error_log("RMS selected menu load failed: " . $exception->getMessage());
                    $menuCatalogAvailable = false;
                    $showAllMenuItems = true;
                    $menus = array();
                    $selectedMenu = array();
                }
            }
            if ($showAllMenuItems) {
                $products = RmsMenuService::getInventoryItems($this->database);
            }
            $availabilityDetailsAvailable = true;
            if (RmsMigrations::isApplied($this->database, self::OPERATIONS_SCHEMA_VERSION)) {
                try {
                    $products = $this->enrich_item_availability($products, false);
                } catch (Exception $exception) {
                    error_log("RMS Menu Master availability load failed: " . $exception->getMessage());
                    $availabilityDetailsAvailable = false;
                }
            }
            $categories = $db->select([" * "], tableName::INVENTORY_CATEGORY)->where(["IS_ACTIVE" => 1, "TYPE" => "CATEGORY"])->order("NAME", "ASC")->fetchAll();
            $this->load_data("main/rms_order/enter/menu", [
                "products" => $products,
                "categories" => $categories,
                "menus" => $menus,
                "selectedMenu" => $selectedMenu,
                "showAllMenuItems" => $showAllMenuItems,
                "multipleMenusEnabled" => $multipleMenusEnabled,
                "menuCatalogAvailable" => $menuCatalogAvailable,
                "availabilityDetailsAvailable" => $availabilityDetailsAvailable,
                "canManageMenus" => $multipleMenusEnabled && $menuCatalogAvailable && RmsAuthorization::canManage()
            ]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function menus() {
        if (!Session::is_login()) {
            header("Location: /user/signin");
            exit();
        }
        if (!RmsAuthorization::canManage()) {
            header("Location: /order/control");
            exit();
        }
        $this->database = Config::getDatabase();
        if (!RmsMenuService::isManagementEnabled($this->database)
                || !RmsMigrations::isApplied($this->database, self::MENU_CATALOG_SCHEMA_VERSION)) {
            header("Location: /order/menu");
            exit();
        }
        $db = new DbCompanyLoader($this->database);
        $menus = RmsMenuService::listMenus($this->database, true);
        $selectedMenuId = intval(isset($_GET["menu_id"]) ? $_GET["menu_id"] : 0);
        if ($selectedMenuId <= 0 && count($menus) > 0) {
            $selectedMenuId = intval($menus[0]["ID"]);
        }
        $selectedMenu = $selectedMenuId > 0 ? RmsMenuService::getMenu($this->database, $selectedMenuId) : null;
        $products = $db->select(["ID", "INV_ID", "ITEM_NAME", "ITEM_CODE", "CATEGORY_NAME", "PRICE_WITH_TAX_SU", "PRICE_WITHOUT_TAX_SU", "IS_ACTIVE"], tableName::V_INVENTORY_MASTER)
                ->where(["IS_ACTIVE" => 1])->order("ITEM_NAME", "ASC")->fetchAll();
        $this->load_data("main/rms_order/enter/menus", array(
            "menus" => $menus,
            "selectedMenu" => $selectedMenu,
            "products" => is_array($products) ? $products : array(),
            "sections" => $selectedMenu ? RmsMenuService::getSections($this->database, $selectedMenuId) : array(),
            "items" => $selectedMenu ? RmsMenuService::getMenuItems($this->database, $selectedMenuId, true) : array()
        ));
    }

    public function create($table_uuid = "") {
        Session::apiHeader();
        if (Session::is_login()) {
            $table_uuid = trim(strval($table_uuid));
            $requestedMode = strtoupper(trim(isset($_GET["mode"]) ? $_GET["mode"] : ""));
            if (!in_array($requestedMode, ["DINE_IN", "TAKEAWAY", "DELIVERY"], true)) {
                $requestedMode = "";
            }
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $voucher_setup = $db->select([" * "], "INV_VOUCHER_TYPES")->where(["ID" => voucherGroup::COUNTER_SALE])->fetchRow();
            if (!$voucher_setup) {
                $voucher_setup = voucherGroup::getDataById(voucherGroup::COUNTER_SALE);
            }
            if ($voucher_setup) {
                $partyLedgerId = !empty($voucher_setup["PARTY_LEDGER_ID"]) ? intval($voucher_setup["PARTY_LEDGER_ID"]) : (!empty($voucher_setup["CASH_LEDGER_ID"]) ? intval($voucher_setup["CASH_LEDGER_ID"]) : 1);
                $partyLedger = $db->select(["ID", "LEDGER_NAME"], "LEDGER_MASTER")->where(["ID" => $partyLedgerId])->fetchRow();
                $voucher_setup["PARTY_LEDGER_NAME"] = ($partyLedger && isset($partyLedger["LEDGER_NAME"])) ? $partyLedger["LEDGER_NAME"] : "CASH";
            }
            $table = $table_uuid !== "" ? $db->select([' * '], "TABLES")->where(["UUID" => $table_uuid])->fetchRow() : array();
            $tables = $db->select([" * "], "TABLES")->where(["IS_ACTIVE" => 1])->fetchAll();
            $activeTableWaiterId = $this->get_active_table_waiter_id(isset($table["ID"]) ? $table["ID"] : 0);
            $users = $this->get_rms_waiter_users($activeTableWaiterId);
            $requestedMenuId = intval(isset($_GET["menu_id"]) ? $_GET["menu_id"] : 0);
            $selectedMenu = RmsMenuService::resolveMenuForNewOrder($this->database, $requestedMenuId, "RESTAURANT", $requestedMode);
            $products = RmsMenuService::getMenuItems($this->database, intval($selectedMenu["ID"]));
            $products = $this->enrich_item_availability($products);
            $paidAddons = $this->get_paid_addons();
            $priceRules = $this->get_price_rules();
            $master = $this->get_default_order_master($voucher_setup, $table, $activeTableWaiterId);
            if ($table_uuid === "" && $requestedMode !== "") {
                $master["DELIVERY_MODE"] = $requestedMode;
                $master["TABLE_ID"] = 0;
                $master["WAITER_ID"] = 0;
            }
            $master["RMS_MENU_ID"] = intval($selectedMenu["ID"]);
            $master["RMS_MENU_NAME"] = isset($selectedMenu["NAME"]) ? $selectedMenu["NAME"] : "";

            $this->load_data(Session::isMobile() ? "main/rms_order/enter/mobile/pos_order" : "main/rms_order/enter/pos_order", ["voucher_setup" => $voucher_setup, "table" => $table, "tables" => $tables, "products" => $products, "users" => $users, "master" => $master, "selectedMenu" => $selectedMenu, "activeTableWaiterId" => $activeTableWaiterId, "paidAddons" => $paidAddons, "priceRules" => $priceRules]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function update($master_uuid) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $voucher_setup = $db->select([" * "], "INV_VOUCHER_TYPES")->where(["ID" => voucherGroup::COUNTER_SALE])->fetchRow();
            if (!$voucher_setup) {
                $voucher_setup = voucherGroup::getDataById(voucherGroup::COUNTER_SALE);
            }
            if ($voucher_setup) {
                $partyLedgerId = !empty($voucher_setup["PARTY_LEDGER_ID"]) ? intval($voucher_setup["PARTY_LEDGER_ID"]) : (!empty($voucher_setup["CASH_LEDGER_ID"]) ? intval($voucher_setup["CASH_LEDGER_ID"]) : 1);
                $partyLedger = $db->select(["ID", "LEDGER_NAME"], "LEDGER_MASTER")->where(["ID" => $partyLedgerId])->fetchRow();
                $voucher_setup["PARTY_LEDGER_NAME"] = ($partyLedger && isset($partyLedger["LEDGER_NAME"])) ? $partyLedger["LEDGER_NAME"] : "CASH";
            }
            $master = $db->select([" * "], "INV_VOUCHER_MASTER_ORDER")->where(["UUID" => $master_uuid, "IS_ACTIVE" => 1])->fetchRow();
            if (!$master) {
                $master = $this->get_default_order_master($voucher_setup, [], 0);
            } else {
                $master["VCH_GROUP"] = voucherGroup::KOT;
                $master["VOUCHER_GROUP"] = voucherGroup::KOT;
                $master["VCH_TYPE"] = "KOT";
                $master["CATEGORY"] = "KOT";
            }
            $table = $db->select([' * '], "TABLES")->where(["ID" => $master["TABLE_ID"]])->fetchRow();
            $tables = $db->select([" * "], "TABLES")->where(["IS_ACTIVE" => 1])->fetchAll();
            $selectedMenuId = intval(isset($master["RMS_MENU_ID"]) ? $master["RMS_MENU_ID"] : (isset($_GET["menu_id"]) ? $_GET["menu_id"] : 0));
            $selectedMenu = !empty($master["RMS_MENU_ID"]) && $selectedMenuId > 0
                    ? RmsMenuService::resolveMenu($this->database, $selectedMenuId)
                    : RmsMenuService::resolveMenuForNewOrder($this->database, $selectedMenuId);
            $master["RMS_MENU_ID"] = intval($selectedMenu["ID"]);
            $master["RMS_MENU_NAME"] = isset($selectedMenu["NAME"]) ? $selectedMenu["NAME"] : "";
            $products = RmsMenuService::getMenuItems($this->database, intval($selectedMenu["ID"]));
            $products = $this->enrich_item_availability($products);
            $users = $this->get_rms_waiter_users(isset($master["WAITER_ID"]) ? $master["WAITER_ID"] : 0);
            $paidAddons = $this->get_paid_addons();
            $priceRules = $this->get_price_rules();

            $this->load_data(Session::isMobile() ? "main/rms_order/enter/mobile/pos_order" : "main/rms_order/enter/pos_order", ["voucher_setup" => $voucher_setup, "table" => $table, "tables" => $tables, "products" => $products, "users" => $users, "master" => $master, "selectedMenu" => $selectedMenu, "activeTableWaiterId" => 0, "paidAddons" => $paidAddons, "priceRules" => $priceRules]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function hotel_food($booking_room_id = "") {
        if (!Session::is_login()) {
            header("Location: /user/signin");
            exit();
        }
        if (!UserSettings::canRead(UserSettings::HOTEL_FOOD_ORDERING)) {
            header("Location: /hmbooking/dashboard");
            exit();
        }

        $this->database = Config::getDatabase();
        $db = new DbCompanyLoader($this->database);
        $rooms = $this->get_hotel_food_rooms($db);
        $requestedRoomId = intval($booking_room_id);
        if ($requestedRoomId <= 0) {
            $requestedRoomId = intval(isset($_GET["booking_room_id"]) ? $_GET["booking_room_id"] : 0);
        }
        $masterUuid = trim(strval(isset($_GET["master_uuid"]) ? $_GET["master_uuid"] : ""));
        $master = array();
        $hotelBridge = array();
        if ($masterUuid !== "") {
            $master = $db->select([" * "], tableName::INV_VOUCHER_MASTER_ORDER)
                    ->where(["UUID" => $masterUuid, "VCH_TYPE" => "KOT", "IS_ACTIVE" => 1])
                    ->fetchRow();
            if ($master && intval($master["ID"]) > 0) {
                $hotelBridge = $db->select([" * "], tableName::HOTEL_FOOD_ORDERS)
                        ->where(["KOT_MASTER_ID" => intval($master["ID"]), "IS_ACTIVE" => 1])
                        ->fetchRow();
                if ($hotelBridge && intval($hotelBridge["BOOKING_ROOM_ID"]) > 0) {
                    $requestedRoomId = intval($hotelBridge["BOOKING_ROOM_ID"]);
                }
            }
        }

        $selectedRoom = array();
        foreach ($rooms as $roomRow) {
            if (intval($roomRow["ID"]) === $requestedRoomId) {
                $selectedRoom = $roomRow;
                break;
            }
        }
        $voucher_setup = $db->select([" * "], "INV_VOUCHER_TYPES")->where(["ID" => voucherGroup::COUNTER_SALE])->fetchRow();
        if (!$voucher_setup) {
            $voucher_setup = voucherGroup::getDataById(voucherGroup::COUNTER_SALE);
        }
        if ($voucher_setup) {
            $partyLedgerId = !empty($voucher_setup["PARTY_LEDGER_ID"]) ? intval($voucher_setup["PARTY_LEDGER_ID"]) : (!empty($voucher_setup["CASH_LEDGER_ID"]) ? intval($voucher_setup["CASH_LEDGER_ID"]) : 1);
            $partyLedger = $db->select(["ID", "LEDGER_NAME"], "LEDGER_MASTER")->where(["ID" => $partyLedgerId])->fetchRow();
            $voucher_setup["PARTY_LEDGER_NAME"] = ($partyLedger && isset($partyLedger["LEDGER_NAME"])) ? $partyLedger["LEDGER_NAME"] : "CASH";
        }

        if (!$master) {
            $master = $this->get_default_order_master($voucher_setup, array(), 0);
        } else {
            $master["VCH_GROUP"] = voucherGroup::KOT;
            $master["VOUCHER_GROUP"] = voucherGroup::KOT;
            $master["VCH_TYPE"] = "KOT";
            $master["CATEGORY"] = "KOT";
        }
        if ($selectedRoom) {
            if (trim(isset($master["BUYER_NAME"]) ? $master["BUYER_NAME"] : "") === "") {
                $master["BUYER_NAME"] = isset($selectedRoom["CUSTOMER_NAME"]) ? $selectedRoom["CUSTOMER_NAME"] : "";
            }
            $master["TABLE_ID"] = 0;
            $master["WAITER_ID"] = 0;
            $master["DELIVERY_MODE"] = "DINE_IN";
        }

        $selectedMenuId = intval(isset($master["RMS_MENU_ID"]) ? $master["RMS_MENU_ID"] : (isset($_GET["menu_id"]) ? $_GET["menu_id"] : 0));
        $selectedMenu = !empty($master["RMS_MENU_ID"]) && $selectedMenuId > 0
                ? RmsMenuService::resolveMenu($this->database, $selectedMenuId, "ROOM_SERVICE", "DINE_IN")
                : RmsMenuService::resolveMenuForNewOrder($this->database, $selectedMenuId, "ROOM_SERVICE", "DINE_IN");
        $master["RMS_MENU_ID"] = intval($selectedMenu["ID"]);
        $master["RMS_MENU_NAME"] = isset($selectedMenu["NAME"]) ? $selectedMenu["NAME"] : "";
        $products = RmsMenuService::getMenuItems($this->database, intval($selectedMenu["ID"]));
        $products = $this->enrich_item_availability($products);
        $users = $this->get_rms_waiter_users(0);
        $paidAddons = $this->get_paid_addons();
        $priceRules = $this->get_price_rules();
        $this->load_data("main/rms_order/enter/pos_order", [
            "voucher_setup" => $voucher_setup,
            "table" => array(),
            "tables" => array(),
            "products" => $products,
            "users" => $users,
            "master" => $master,
            "activeTableWaiterId" => 0,
            "paidAddons" => $paidAddons,
            "priceRules" => $priceRules,
            "dashboard_url" => "hmbooking/dashboard",
            "hotelFood" => true,
            "hotelRooms" => $rooms,
            "hotelRoom" => $selectedRoom,
            "hotelFoodBridge" => $hotelBridge,
            "selectedMenu" => $selectedMenu
        ]);
    }

    private function get_hotel_food_rooms($db) {
        $query = $db->select([
                    "br.*",
                    "b.BOOKING_CODE AS BOOKING_CODE",
                    "COALESCE(b.CUSTOMER_NAME, c.FULL_NAME) AS CUSTOMER_NAME",
                    "c.MOBILE_NUMBER AS MOBILE_NUMBER"
                ], "HOTEL_BOOKING_ROOMS br")
                ->innerJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                ->leftJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                ->filter(
                        "br.STATUS IN (?, ?) AND b.STATUS NOT IN (?, ?, ?)",
                        array("CheckedIn", "Occupied", "Cancelled", "CheckedOut", "NoShow")
                );
        $rows = $query->order("br.ROOM_NUMBER", "ASC")->fetchAll();
        return is_array($rows) ? $rows : array();
    }

    public function get_default_order_master($voucher_setup, $table = [], $activeTableWaiterId = 0) {
        $db = new DbCompanyLoader($this->database ?: Config::getDatabase());
        $partyLedgerId = !empty($voucher_setup["PARTY_LEDGER_ID"]) ? intval($voucher_setup["PARTY_LEDGER_ID"]) : (!empty($voucher_setup["CASH_LEDGER_ID"]) ? intval($voucher_setup["CASH_LEDGER_ID"]) : 1);
        $ledgerName = isset($voucher_setup["PARTY_LEDGER_NAME"]) ? $voucher_setup["PARTY_LEDGER_NAME"] : "";
        if (trim($ledgerName) === "") {
            $partyLedger = $db->select(["ID", "LEDGER_NAME"], "LEDGER_MASTER")->where(["ID" => $partyLedgerId])->fetchRow();
            $ledgerName = $partyLedger && isset($partyLedger["LEDGER_NAME"]) ? $partyLedger["LEDGER_NAME"] : "CASH";
        }

        $tableId = isset($table["ID"]) ? intval($table["ID"]) : 0;
        $guestCount = (isset($table["CURRENT_GUEST_COUNT"]) && intval($table["CURRENT_GUEST_COUNT"]) > 0) ? intval($table["CURRENT_GUEST_COUNT"]) : 1;

        return [
            "ID" => 0,
            "UUID" => "",
            "VCH_GROUP" => voucherGroup::KOT,
            "VOUCHER_GROUP" => voucherGroup::KOT,
            "VCH_TYPE" => "KOT",
            "CATEGORY" => "KOT",
            "TAX_NAME" => !empty($voucher_setup["GST_LEDGER_ID"]) ? "GST" : (!empty($voucher_setup["VAT_LEDGER_ID"]) ? "VAT" : "N/A"),
            "LEDGER_ID" => $partyLedgerId,
            "LEDGER_NAME" => $ledgerName,
            "PARTY_LEDGER_ID" => isset($voucher_setup["PARTY_LEDGER_ID"]) ? intval($voucher_setup["PARTY_LEDGER_ID"]) : 0,
            "PARTY_LEDGER_UUID" => isset($voucher_setup["PARTY_LEDGER_UUID"]) ? $voucher_setup["PARTY_LEDGER_UUID"] : "",
            "TABLE_ID" => $tableId,
            "WAITER_ID" => intval($activeTableWaiterId),
            "PREFIX" => !empty($voucher_setup["VOUCHER_PREFIX"]) ? trim($voucher_setup["VOUCHER_PREFIX"]) : "BILL",
            "VCH_NO" => "",
            "PRINT_NAME" => !empty($voucher_setup["PRINT_NAME"]) ? trim($voucher_setup["PRINT_NAME"]) : "CASH MEMO",
            "DEFAULT_LOCATION" => isset($voucher_setup["DEFAULT_LOCATION"]) ? intval($voucher_setup["DEFAULT_LOCATION"]) : 1,
            "GODOWN_ID" => isset($voucher_setup["DEFAULT_LOCATION"]) ? intval($voucher_setup["DEFAULT_LOCATION"]) : 1,
            "LONGDATE" => time(),
            "AC_LEDGER_ID" => isset($voucher_setup["AC_LEDGER_ID"]) ? intval($voucher_setup["AC_LEDGER_ID"]) : 0,
            "AC_LEDGER" => isset($voucher_setup["AC_LEDGER_ID"]) ? intval($voucher_setup["AC_LEDGER_ID"]) : 0,
            "CASH_LEDGER_ID" => isset($voucher_setup["CASH_LEDGER_ID"]) ? intval($voucher_setup["CASH_LEDGER_ID"]) : 0,
            "BANK_LEDGER_ID" => isset($voucher_setup["BANK_LEDGER_ID"]) ? intval($voucher_setup["BANK_LEDGER_ID"]) : 0,
            "VAT_LEDGER_ID" => isset($voucher_setup["VAT_LEDGER_ID"]) ? intval($voucher_setup["VAT_LEDGER_ID"]) : 0,
            "GST_LEDGER_ID" => isset($voucher_setup["GST_LEDGER_ID"]) ? intval($voucher_setup["GST_LEDGER_ID"]) : 0,
            "TAX_LEDGER" => !empty($voucher_setup["GST_LEDGER_ID"]) ? intval($voucher_setup["GST_LEDGER_ID"]) : (isset($voucher_setup["VAT_LEDGER_ID"]) ? intval($voucher_setup["VAT_LEDGER_ID"]) : 0),
            "CESS_LEDGER_ID" => isset($voucher_setup["CESS_LEDGER_ID"]) ? intval($voucher_setup["CESS_LEDGER_ID"]) : 0,
            "EXTRA_CHARGE_LEDGER_ID" => isset($voucher_setup["EXTRA_CHARGE_LEDGER_ID"]) ? intval($voucher_setup["EXTRA_CHARGE_LEDGER_ID"]) : 0,
            "EXTRA_CHARGE_LEDGER" => isset($voucher_setup["EXTRA_CHARGE_LEDGER_ID"]) ? intval($voucher_setup["EXTRA_CHARGE_LEDGER_ID"]) : 0,
            "DELIVERY_LEDGER_ID" => isset($voucher_setup["DELIVERY_LEDGER_ID"]) ? intval($voucher_setup["DELIVERY_LEDGER_ID"]) : 0,
            "ADJUSTMENT_LEDGER_ID" => isset($voucher_setup["ADJUSTMENT_LEDGER_ID"]) ? intval($voucher_setup["ADJUSTMENT_LEDGER_ID"]) : 0,
            "ADJUSTMENT_LEDGER" => isset($voucher_setup["ADJUSTMENT_LEDGER_ID"]) ? intval($voucher_setup["ADJUSTMENT_LEDGER_ID"]) : 0,
            "ROUND_OFF_LEDGER_ID" => isset($voucher_setup["ROUND_OFF_LEDGER_ID"]) ? intval($voucher_setup["ROUND_OFF_LEDGER_ID"]) : 0,
            "ROUND_OFF_LEDGER" => isset($voucher_setup["ROUND_OFF_LEDGER_ID"]) ? intval($voucher_setup["ROUND_OFF_LEDGER_ID"]) : 0,
            "DISCOUNT_LEDGER_ID" => isset($voucher_setup["DISCOUNT_LEDGER_ID"]) ? intval($voucher_setup["DISCOUNT_LEDGER_ID"]) : 0,
            "DISCOUNT_LEDGER" => isset($voucher_setup["DISCOUNT_LEDGER_ID"]) ? intval($voucher_setup["DISCOUNT_LEDGER_ID"]) : 0,
            "TDS_LEDGER_ID" => isset($voucher_setup["TDS_LEDGER_ID"]) ? intval($voucher_setup["TDS_LEDGER_ID"]) : 0,
            "PRICING_SCHEME_ID" => isset($voucher_setup["PRICING_SCHEME_ID"]) ? intval($voucher_setup["PRICING_SCHEME_ID"]) : 0,
            "PRICING_SCHEME_CODE" => isset($voucher_setup["PRICING_SCHEME_CODE"]) ? $voucher_setup["PRICING_SCHEME_CODE"] : "",
            "DELIVERY_MODE" => "DINE_IN",
            "BUYER_NAME" => "",
            "BUYER_PHONE_NO" => "",
            "DELIVERY_ADDRESS" => "",
            "DELIVERY_NOTE" => "",
            "EXTRA_CHARGE" => 0,
            "ORDER_SOURCE" => "Direct",
            "ORDER_REFF" => "",
            "ONLINE_PAYMENT_STATUS" => "UNPAID",
            "ONLINE_PAYMENT_MODE" => "",
            "ONLINE_PAYMENT_REFERENCE" => "",
            "GUEST_COUNT" => $guestCount,
            "NOTES" => ""
        ];
    }

    public function mobile_order($table_uuid) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $table = $db->select([' * '], tableName::TABLES)->where(["UUID" => $table_uuid, "IS_ACTIVE" => 1])->fetchRow();
            if (!$table) {
                header("Location: /order/dashboard");
                exit();
            }
            $selectedMenu = RmsMenuService::resolveMenuForNewOrder($this->database, intval(isset($_GET["menu_id"]) ? $_GET["menu_id"] : 0));
            $products = RmsMenuService::getMenuItems($this->database, intval($selectedMenu["ID"]));
            $products = $this->enrich_item_availability($products);
            $users = $this->get_rms_waiter_users(Session::getAppUserId());
            $this->load_data("main/rms_order/enter/mobile_order", ["table" => $table, "products" => $products, "users" => $users, "selectedMenu" => $selectedMenu]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function public_order($company_uuid = "", $table_uuid = "") {
        $company_uuid = trim($company_uuid);
        $table_uuid = trim($table_uuid);
        $auth = new OpenAuth();
        $isAuth = $company_uuid !== "" && $table_uuid !== "" && $auth->cronJob($company_uuid);
        if (!$isAuth) {
            $this->load_data("main/rms_order/enter/public_order", [
                "error" => "ORDER_LINK_INVALID",
                "company" => array(),
                "companyUuid" => $company_uuid,
                "table" => array(),
                "products" => array(),
                "sessionKey" => "",
                "rmsSettings" => array()
            ]);
            return;
        }

        $this->database = $auth->getDatabase();
        $db = new DbCompanyLoader($this->database);
        $table = $db->select([' * '], tableName::TABLES)->where(["UUID" => $table_uuid, "IS_ACTIVE" => 1])->fetchRow();
        if (!$table) {
            $this->load_data("main/rms_order/enter/public_order", [
                "error" => "TABLE_NOT_FOUND",
                "company" => $auth->getResult(),
                "companyUuid" => $company_uuid,
                "table" => array(),
                "products" => array(),
                "sessionKey" => "",
                "rmsSettings" => $this->public_rms_settings()
            ]);
            return;
        }

        $sessionKey = $this->public_order_session_key($db, $table);
        $rmsSettings = $this->public_rms_settings();
        $sessionKey = RmsPublicSession::issue(
                $this->database,
                $company_uuid,
                $table_uuid,
                $sessionKey,
                intval(isset($rmsSettings["QR_SESSION_EXPIRY_MINUTES"]) ? $rmsSettings["QR_SESSION_EXPIRY_MINUTES"] : 720)
        );
        $products = RmsMenuService::getInventoryItems($this->database);
        $products = $this->enrich_item_availability($products);
        $priceRules = $this->get_price_rules();
        $this->load_data("main/rms_order/enter/public_order", [
            "error" => "",
            "company" => $auth->getResult(),
            "companyUuid" => $company_uuid,
            "table" => $table,
            "products" => is_array($products) ? $products : array(),
            "sessionKey" => $sessionKey,
            "rmsSettings" => $rmsSettings,
            "priceRules" => $priceRules
        ]);
    }

    private function public_rms_settings() {
        $settings = array("ENABLE_QR_ORDERING" => 1, "QR_SIGNED_SESSION_REQUIRED" => 1, "QR_HIDE_UNAVAILABLE_ITEMS" => 1, "QR_CUSTOMER_MOBILE_REQUIRED" => 1, "QR_WHATSAPP_OTP_REQUIRED" => 1, "QR_MIN_ORDER_AMOUNT" => 0);
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
        $db = new DbCompanyLoader($this->database);
        if ($db->tableExists(tableName::SYSTEM_SETTINGS)) {
            $row = $db->select(array("SETTING_VALUE"), tableName::SYSTEM_SETTINGS)->where(array("SETTING_KEY" => "RMS_SETTINGS"))->fetchRow();
            if ($row && trim($row["SETTING_VALUE"]) !== "") {
                $saved = json_decode($row["SETTING_VALUE"], true);
                if (is_array($saved)) {
                    $settings = array_merge($settings, $saved);
                }
            }
        }
        return $settings;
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

    public function table_list() {
        if (Session::is_login()) {
            $this->load("main/rms_order/enter/table_list");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function dashboard() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $products = RmsMenuService::getInventoryItems($this->database);
            $products = $this->enrich_item_availability($products);
            $useTouchDashboard = Session::isMobile() || Session::isTablet();
            $openMobileOnlineOrders = $useTouchDashboard && isset($_GET["tool"]) && is_string($_GET["tool"])
                && strtolower(trim($_GET["tool"])) === "online_orders";
            $view = $useTouchDashboard && !$openMobileOnlineOrders ? "mobile/pos_dashboard" : "pos_dashboard";
            $this->load_data("main/rms_order/enter/" . $view, [
                "products" => $products,
                "openMobileOnlineOrders" => $openMobileOnlineOrders
            ]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function control() {
        if (Session::is_login()) {
            $this->load("main/rms_order/enter/control_center");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function recipes() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $products = $db->select([" * "], tableName::V_INVENTORY_MASTER)->where(["IS_ACTIVE" => 1])->order("ITEM_NAME", "ASC")->fetchAll();
            $products = $this->enrich_item_availability($products);
            $this->load_data("main/rms_order/enter/recipes", ["products" => $products]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function item_availability() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $products = $db->select([" * "], tableName::V_INVENTORY_MASTER)->where(["IS_ACTIVE" => 1])->order("ITEM_NAME", "ASC")->fetchAll();
            $products = $this->enrich_item_availability($products);
            $this->load_data("main/rms_order/enter/item_availability", ["products" => $products]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function price_rules() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $products = $db->select([" * "], tableName::V_INVENTORY_MASTER)->where(["IS_ACTIVE" => 1])->order("ITEM_NAME", "ASC")->fetchAll();
            $products = $this->enrich_item_availability($products);
            $categories = $db->select([" * "], tableName::INVENTORY_CATEGORY)->where(["IS_ACTIVE" => 1, "TYPE" => "CATEGORY"])->order("NAME", "ASC")->fetchAll();
            $subcategories = $db->select([" * "], tableName::INVENTORY_CATEGORY)->where(["IS_ACTIVE" => 1, "TYPE" => "GROUP"])->order("NAME", "ASC")->fetchAll();
            if (!is_array($subcategories) || count($subcategories) === 0) {
                $subcategories = $db->select(["ID", "GODOWN_NAME AS NAME"], tableName::INVENTORY_GODOWN)->where(["IS_ACTIVE" => 1])->order("GODOWN_NAME", "ASC")->fetchAll();
            }
            $this->load_data("main/rms_order/enter/price_rules", [
                "products" => $products,
                "categories" => is_array($categories) ? $categories : array(),
                "subcategories" => is_array($subcategories) ? $subcategories : array()
            ]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function pricing_schemes() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $this->ensure_pricing_schemes_tables();
            $products = $db->select([" * "], tableName::V_INVENTORY_MASTER)->where(["IS_ACTIVE" => 1])->order("ITEM_NAME", "ASC")->fetchAll();
            $products = $this->enrich_item_availability($products);
            $categories = $db->select([" * "], tableName::INVENTORY_CATEGORY)->where(["IS_ACTIVE" => 1, "TYPE" => "CATEGORY"])->order("NAME", "ASC")->fetchAll();
            $subcategories = $db->select([" * "], tableName::INVENTORY_CATEGORY)->where(["IS_ACTIVE" => 1, "TYPE" => "GROUP"])->order("NAME", "ASC")->fetchAll();
            if (!is_array($subcategories) || count($subcategories) === 0) {
                $subcategories = $db->select(["ID", "GODOWN_NAME AS NAME"], tableName::INVENTORY_GODOWN)->where(["IS_ACTIVE" => 1])->order("GODOWN_NAME", "ASC")->fetchAll();
            }
            $customerGroups = array();
            try {
                $customerGroups = $db->select(["ID", "GROUP_NAME AS NAME"], tableName::CUSTOMER_GROUPS)->where(["IS_ACTIVE" => 1])->order("GROUP_NAME", "ASC")->fetchAll();
            } catch (\Throwable $e) {
                $customerGroups = array();
            }
            $this->load_data("main/rms_order/enter/pricing_schemes", [
                "products" => is_array($products) ? $products : array(),
                "categories" => is_array($categories) ? $categories : array(),
                "subcategories" => is_array($subcategories) ? $subcategories : array(),
                "customerGroups" => is_array($customerGroups) ? $customerGroups : array()
            ]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function kitchen_display() {
        if (Session::is_login()) {
            $this->load("main/rms_order/enter/kitchen_display");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function live_queue() {
        if (Session::is_login()) {
            $this->load("main/rms_order/enter/live_queue");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function waiter_report() {
        if (Session::is_login()) {
            $this->load_data("main/rms_order/reports/waiter_report", array("reportCategory" => "ALL"));
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function reports($category = "") {
        if (!Session::is_login()) {
            header("Location: /user/signin");
            exit();
        }
        $category = strtoupper(trim($category));
        $categories = $this->restaurant_report_categories();
        if ($category === "") {
            $this->load_data("main/rms_order/reports/index", array("categories" => $categories));
            return;
        }
        if (!isset($categories[$category])) {
            $category = "ALL";
        }
        if ($category === "ALL") {
            $this->load_data("main/rms_order/reports/waiter_report", array("reportCategory" => "ALL"));
            return;
        }
        $view = isset($categories[$category]["view"]) ? $categories[$category]["view"] : "";
        if ($view === "") {
            $this->load_data("main/rms_order/reports/index", array("categories" => $categories));
            return;
        }
        $this->load("main/rms_order/reports/" . $view);
    }

    public function api_docs() {
        if (Session::is_login()) {
            $this->load("main/rms_order/reports/api_docs");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    private function restaurant_report_categories() {
        return array(
            "SALES" => array("title" => "Sales Reports", "icon" => "ti ti-chart-bar", "summary" => "Daily sales, mode sales, peak time and sales summary.", "url" => "/order/reports/sales", "view" => "sales"),
            "INVOICES" => array("title" => "Invoice Reports", "icon" => "ti ti-file-invoice", "summary" => "Bills generated in selected period.", "url" => "/order/reports/invoices", "view" => "invoices"),
            "PAYMENTS" => array("title" => "Payment & Due Reports", "icon" => "ti ti-cash-banknote", "summary" => "Collection, cash/bank/UPI/card, unpaid and partial bills.", "url" => "/order/reports/payments", "view" => "payments"),
            "ITEMS" => array("title" => "Item & Profit Reports", "icon" => "ti ti-tools-kitchen-2", "summary" => "Item sales, menu profit, category profit and low-margin items.", "url" => "/order/reports/items", "view" => "items"),
            "STAFF" => array("title" => "Waiter / Staff Reports", "icon" => "ti ti-user-star", "summary" => "Waiter sales, KOT count, tips and service quality.", "url" => "/order/reports/staff", "view" => "staff"),
            "TABLES" => array("title" => "Table Reports", "icon" => "ti ti-table", "summary" => "Table sales, table turnover, covers and running table performance.", "url" => "/order/reports/tables", "view" => "tables"),
            "KITCHEN" => array("title" => "Kitchen Reports", "icon" => "ti ti-chef-hat", "summary" => "KOT delay, kitchen station delay and preparation performance.", "url" => "/order/reports/kitchen", "view" => "kitchen"),
            "INVENTORY" => array("title" => "Inventory / Recipe Reports", "icon" => "ti ti-package", "summary" => "Stock consumption, recipe cost, wastage and purchase reorder.", "url" => "/order/reports/inventory", "view" => "inventory"),
            "AUDIT" => array("title" => "Audit Reports", "icon" => "ti ti-shield-check", "summary" => "Discount, price override, cancelled items, print audit and reconciliation.", "url" => "/order/reports/audit", "view" => "audit"),
            "CUSTOMER" => array("title" => "Customer Reports", "icon" => "ti ti-users", "summary" => "Customer feedback, complaints, repeat customers and follow-up.", "url" => "/order/reports/customer", "view" => "customer"),
            "DAY_CLOSE" => array("title" => "Day Closing Reports", "icon" => "ti ti-calendar-check", "summary" => "Day close warnings, cash drawer, open KOTs and void bills.", "url" => "/order/reports/day_close", "view" => "day_close")
        );
    }

    public function table_section() {
        if (Session::is_login()) {
            $this->load("main/rms_order/enter/table_section");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    private function get_rms_waiter_users($selectedUserId = 0) {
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

    private function get_active_table_waiter_id($tableId) {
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

    private function get_paid_addons() {
        $this->ensure_paid_addons_table();
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(["ID", "ADDON_NAME", "AMOUNT", "ITEM_ID", "PRICING_ID", "SORT_ORDER"], tableName::RMS_PAID_ADDONS)
                ->where(["IS_ACTIVE" => 1])
                ->order("SORT_ORDER, ADDON_NAME", "ASC")
                ->fetchAll();
        return is_array($rows) ? $rows : array();
    }

    private function get_price_rules() {
        $this->ensure_price_rules_table();
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(["ID", "RULE_NAME", "ITEM_ID", "PRICING_ID", "DISCOUNT_TYPE", "DISCOUNT_VALUE", "START_TIME", "END_TIME", "DAYS_OF_WEEK", "DELIVERY_MODE", "SORT_ORDER"], tableName::RMS_PRICE_RULES)
                ->where(["IS_ACTIVE" => 1])
                ->order("SORT_ORDER, RULE_NAME", "ASC")
                ->fetchAll();
        return is_array($rows) ? $rows : array();
    }

    private function enrich_item_availability($products, $checkSchema = true) {
        $products = is_array($products) ? $products : array();
        if ($checkSchema) {
            $this->ensure_item_availability_table();
            $this->ensure_recipe_tables();
        }
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(["ID", "ITEM_ID", "PRICING_ID", "STATUS", "REASON"], tableName::RMS_ITEM_AVAILABILITY)
                ->where(["IS_ACTIVE" => 1])
                ->fetchAll();
        $availability = array();
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $availability[intval($row["PRICING_ID"])] = $row;
            }
        }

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
            $products[$index]["RMS_AVAILABILITY_STATUS"] = $status;
            $products[$index]["RMS_UNAVAILABLE"] = $status === "UNAVAILABLE" ? 1 : 0;
            $products[$index]["RMS_UNAVAILABLE_REASON"] = isset($row["REASON"]) ? $row["REASON"] : "";
            $products[$index]["RMS_RECIPE_HAS_SHORTAGE"] = !$recipeStatus["OK"] ? 1 : 0;
        }
        return $products;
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
                "CREATE_BY" => intval(Session::getAppUserId()),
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

    private function ensure_item_availability_table() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function ensure_recipe_tables() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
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

    private function recipe_stock_row($pdo, $pricingId, $godownId = 0) {
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::V_INVENTORY_MASTER . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1");
        $stmt->execute(array(intval($pricingId)));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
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

    private function recipe_stock_status_for_pricing($pricingId, $menuQty) {
        $db = new DbCompanyLoader($this->database);
        $today = strtotime(date("Y-m-d"));
        $recipe = $db->select(array(" * "), tableName::T_PRODUCTION_BOM_MASTER)
                ->where(array("FINISHED_PRICING_ID" => intval($pricingId), "STATUS" => "ACTIVE", "IS_CURRENT" => 1, "IS_ACTIVE" => 1))
                ->filter(" (EFFECTIVE_FROM <= ? OR EFFECTIVE_FROM = 0) AND (EFFECTIVE_TO >= ? OR EFFECTIVE_TO = 0) ", array($today, $today))
                ->order("VERSION_NO", "DESC")
                ->fetchRow();
        if (!$recipe) {
            return array("OK" => true, "SHORTAGES" => array());
        }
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
            $stock = $this->recipe_stock_row($pdo, intval($item["RAW_PRICING_ID"]), intval($item["GODOWN_ID"]));
            $available = $this->recipe_available_qty($stock);
            if ($required > 0 && $available < $required) {
                $shortages[] = array("RAW_ITEM_NAME" => $item["RAW_ITEM_NAME"], "REQUIRED_QNTY" => $required, "AVAILABLE_QNTY" => $available);
            }
        }
        return array("OK" => count($shortages) === 0, "SHORTAGES" => $shortages);
    }

}
