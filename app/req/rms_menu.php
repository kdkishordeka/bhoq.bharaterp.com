<?php

class rms_menu extends Controller {

    private $database = array();
    private $userId = 0;

    private function authenticate() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $ok = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        return $ok;
    }

    private function payload() {
        $json = json_decode(file_get_contents("php://input"), true);
        if (is_array($json)) {
            return $json;
        }
        $post = filter_input_array(INPUT_POST);
        return is_array($post) ? $post : array();
    }

    private function respond($success, $message, $rs = array(), $httpCode = 200) {
        $response = array(
            "SUCCESS" => $success ? 1 : 0,
            "MASSAGE" => $message,
            "MESSAGE" => $message,
            "RS" => $rs
        );
        if ($httpCode !== 200 && function_exists("http_response_code")) {
            http_response_code($httpCode);
        }
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode($response);
    }

    private function requireManager() {
        if (!RmsAuthorization::canManage()) {
            $this->respond(false, "PERMISSION_DENIED", array(), 403);
            return false;
        }
        return $this->requireManagementEnabled();
    }

    private function requireManagementEnabled() {
        if (!RmsMenuService::isManagementEnabled($this->database)) {
            $this->respond(false, "MENU_MANAGEMENT_DISABLED", array(), 403);
            return false;
        }
        return true;
    }

    public function list_menus() {
        if (!$this->authenticate()) {
            $this->respond(false, "UNAUTHORIZED", array(), 401);
            return;
        }
        try {
            $includeArchived = intval(filter_input(INPUT_GET, "INCLUDE_ARCHIVED")) > 0;
            if ($includeArchived && !$this->requireManagementEnabled()) {
                return;
            }
            $menus = RmsMenuService::listMenus($this->database, $includeArchived);
            if (!$includeArchived && !RmsMenuService::isManagementEnabled($this->database)) {
                $menus = array_slice($menus, 0, 1);
            }
            $this->respond(true, "TXN_SUCCESS", array("MENUS" => $menus));
        } catch (Throwable $e) {
            $this->respond(false, $e->getMessage() === "RMS_MIGRATION_REQUIRED" ? "RMS_MIGRATION_REQUIRED" : "MENU_LIST_FAILED");
        }
    }

    public function details() {
        if (!$this->authenticate()) {
            $this->respond(false, "UNAUTHORIZED", array(), 401);
            return;
        }
        try {
            $id = intval(filter_input(INPUT_GET, "MENU_ID"));
            $uuid = trim(strval(filter_input(INPUT_GET, "UUID")));
            $menu = RmsMenuService::getMenu($this->database, $id, $uuid);
            if (!$menu) {
                $this->respond(false, "MENU_NOT_FOUND");
                return;
            }
            $this->respond(true, "TXN_SUCCESS", array(
                "MENU" => $menu,
                "SECTIONS" => RmsMenuService::getSections($this->database, intval($menu["ID"])),
                "ITEMS" => RmsMenuService::getMenuItems($this->database, intval($menu["ID"]), true)
            ));
        } catch (Throwable $e) {
            $this->respond(false, $e->getMessage() === "RMS_MIGRATION_REQUIRED" ? "RMS_MIGRATION_REQUIRED" : "MENU_DETAILS_FAILED");
        }
    }

    public function get_items() {
        if (!$this->authenticate()) {
            $this->respond(false, "UNAUTHORIZED", array(), 401);
            return;
        }
        try {
            $menuId = intval(filter_input(INPUT_GET, "MENU_ID"));
            if ($menuId <= 0) {
                $menu = RmsMenuService::resolveMenu($this->database);
                $menuId = intval($menu["ID"]);
            }
            $this->respond(true, "TXN_SUCCESS", array(
                "MENU" => RmsMenuService::getMenu($this->database, $menuId),
                "ITEMS" => RmsMenuService::getMenuItems($this->database, $menuId),
                "SECTIONS" => RmsMenuService::getSections($this->database, $menuId)
            ));
        } catch (Exception $e) {
            $message = in_array($e->getMessage(), array("RMS_MIGRATION_REQUIRED", "MENU_NOT_ACTIVE", "MENU_NOT_CONFIGURED"), true) ? $e->getMessage() : "MENU_ITEMS_FAILED";
            if ($message === "MENU_ITEMS_FAILED") {
                error_log("RMS menu items load failed: " . $e->getMessage());
            }
            $this->respond(false, $message);
        } catch (Throwable $e) {
            $message = in_array($e->getMessage(), array("RMS_MIGRATION_REQUIRED", "MENU_NOT_ACTIVE", "MENU_NOT_CONFIGURED"), true) ? $e->getMessage() : "MENU_ITEMS_FAILED";
            $this->respond(false, $message);
        }
    }

    public function resolve() {
        if (!$this->authenticate()) {
            $this->respond(false, "UNAUTHORIZED", array(), 401);
            return;
        }
        try {
            $menuId = intval(filter_input(INPUT_GET, "MENU_ID"));
            $mode = strtoupper(trim(strval(filter_input(INPUT_GET, "DELIVERY_MODE"))));
            $serviceMode = strtoupper(trim(strval(filter_input(INPUT_GET, "SERVICE_MODE"))));
            $menu = RmsMenuService::resolveMenuForNewOrder($this->database, $menuId, $serviceMode, $mode);
            $this->respond(true, "TXN_SUCCESS", array("MENU" => $menu));
        } catch (Throwable $e) {
            $message = in_array($e->getMessage(), array("RMS_MIGRATION_REQUIRED", "MENU_NOT_ACTIVE", "MENU_NOT_CONFIGURED"), true) ? $e->getMessage() : "MENU_RESOLVE_FAILED";
            $this->respond(false, $message);
        }
    }

    public function save() {
        if (!$this->authenticate()) {
            $this->respond(false, "UNAUTHORIZED", array(), 401);
            return;
        }
        try {
            if (!$this->requireManager()) {
                return;
            }
            $menu = RmsMenuService::saveMenu($this->database, $this->userId, $this->payload());
            $this->respond(true, "TXN_SUCCESS", array("MENU" => $menu));
        } catch (Throwable $e) {
            $message = in_array($e->getMessage(), array("RMS_MIGRATION_REQUIRED", "MENU_CODE_AND_NAME_REQUIRED", "INVALID_MENU_STATUS"), true) ? $e->getMessage() : "MENU_SAVE_FAILED";
            $this->respond(false, $message);
        }
    }

    public function save_section() {
        if (!$this->authenticate()) {
            $this->respond(false, "UNAUTHORIZED", array(), 401);
            return;
        }
        try {
            if (!$this->requireManager()) {
                return;
            }
            $section = RmsMenuService::saveSection($this->database, $this->userId, $this->payload());
            $this->respond(true, "TXN_SUCCESS", array("SECTION" => $section));
        } catch (Throwable $e) {
            $message = in_array($e->getMessage(), array("RMS_MIGRATION_REQUIRED", "MENU_SECTION_REQUIRED", "MENU_NOT_FOUND"), true) ? $e->getMessage() : "MENU_SECTION_SAVE_FAILED";
            $this->respond(false, $message);
        }
    }

    public function save_item() {
        if (!$this->authenticate()) {
            $this->respond(false, "UNAUTHORIZED", array(), 401);
            return;
        }
        try {
            if (!$this->requireManager()) {
                return;
            }
            $item = RmsMenuService::saveItem($this->database, $this->userId, $this->payload());
            $this->respond(true, "TXN_SUCCESS", array("ITEM" => $item));
        } catch (Throwable $e) {
            $known = array("RMS_MIGRATION_REQUIRED", "MENU_ITEM_REQUIRED", "MENU_NOT_FOUND", "PRODUCT_NOT_FOUND", "MENU_SECTION_NOT_FOUND", "MENU_PRICE_REQUIRED");
            $this->respond(false, in_array($e->getMessage(), $known, true) ? $e->getMessage() : "MENU_ITEM_SAVE_FAILED");
        }
    }

    public function remove_item() {
        if (!$this->authenticate()) {
            $this->respond(false, "UNAUTHORIZED", array(), 401);
            return;
        }
        try {
            if (!$this->requireManager()) {
                return;
            }
            $payload = $this->payload();
            $ok = RmsMenuService::removeItem($this->database, $this->userId, intval(isset($payload["ID"]) ? $payload["ID"] : 0));
            $this->respond($ok, $ok ? "TXN_SUCCESS" : "MENU_ITEM_NOT_FOUND");
        } catch (Throwable $e) {
            $this->respond(false, $e->getMessage() === "RMS_MIGRATION_REQUIRED" ? $e->getMessage() : "MENU_ITEM_REMOVE_FAILED");
        }
    }

    public function set_status() {
        if (!$this->authenticate()) {
            $this->respond(false, "UNAUTHORIZED", array(), 401);
            return;
        }
        try {
            if (!$this->requireManager()) {
                return;
            }
            $payload = $this->payload();
            $menu = RmsMenuService::setStatus($this->database, $this->userId, intval(isset($payload["MENU_ID"]) ? $payload["MENU_ID"] : 0), isset($payload["STATUS"]) ? $payload["STATUS"] : "");
            $this->respond(true, "TXN_SUCCESS", array("MENU" => $menu));
        } catch (Throwable $e) {
            $message = in_array($e->getMessage(), array("RMS_MIGRATION_REQUIRED", "INVALID_MENU_STATUS"), true) ? $e->getMessage() : "MENU_STATUS_FAILED";
            $this->respond(false, $message);
        }
    }
}
