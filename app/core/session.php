<?php

class Session {

    public static function init() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function setSession($key, $valu) {
        $_SESSION[$key] = $valu;
    }

    public static function getInt($key) {
        $valu = 0;
        if (isset($_SESSION[$key])) {
            $valu = $_SESSION[$key];
        }
        return $valu;
    }

    public static function urlconverter($key) {
        $valu = strtolower(str_replace(" ", "-", $key));
        return $valu;
    }

    public static function urlconverterReverse($key) {
        $valu = str_replace("-", " ", $key);
        return $valu;
    }

    public static function getString($key) {
        $valu = "";
        if (isset($_SESSION[$key])) {
            $valu = $_SESSION[$key];
        }
        return $valu;
    }

    public static function getArr($key) {
        $valu = array();
        if (isset($_SESSION[$key])) {
            $valu = $_SESSION[$key];
        }

        if (empty($valu) && class_exists('OpenAuth')) {
            if ($key === self::COMPANY_DETAIL) {
                $authResult = OpenAuth::getResult();
                if (!empty($authResult)) {
                    $valu = $authResult;
                }
            } else if ($key === self::USER_DETAIL) {
                $authUser = OpenAuth::getUser();
                if (!empty($authUser)) {
                    $valu = $authUser;
                }
            }
        }

        return $valu;
    }

    public static function remove($key) {
        unset($_SESSION[$key]);
    }

    public static function is_login($Isjson = TRUE) {
        Session::init();

        $userDetail = Session::getArr(Session::USER_DETAIL);
        if (empty($userDetail)) {
            return FALSE;
        }

        $companyDetail = Session::getArr(Session::COMPANY_DETAIL);
        if (empty($companyDetail)) {
            return FALSE;
        }
        if ($Isjson) {
            // Additional layer: Validate user AUTH_KEY against the user JSON file
            $sessionAuthKey = isset($userDetail["AUTH_KEY"]) ? $userDetail["AUTH_KEY"] : "";
            $companyId = isset($companyDetail["ID"]) ? $companyDetail["ID"] : 0;
            $userId = isset($userDetail["ID"]) ? $userDetail["ID"] : 0;

            if ($companyId > 0 && $userId > 0) {
                if (OpenAuth::authWithJson($companyId, $userId)) {
                    $jsonUser = OpenAuth::getUser();
                    $jsonAuthKey = isset($jsonUser["AUTH_KEY"]) ? $jsonUser["AUTH_KEY"] : "";

                    if ($sessionAuthKey !== $jsonAuthKey || empty($sessionAuthKey)) {
                        // Keys do not match or empty, logout
                        Session::remove(Session::USER_DETAIL);
                        Session::remove(Session::COMPANY_DETAIL);
                        return FALSE;
                    }
                } else {
                    // Auth JSON file missing or invalid, logout
                    Session::remove(Session::USER_DETAIL);
                    Session::remove(Session::COMPANY_DETAIL);
                    return FALSE;
                }
            } else {
                return FALSE;
            }
        }
        return TRUE;
    }

    public static function redirect() {
        header("Location: /user/login");
    }

    public static function setCookey($key, $valu) {
        $expire = time() + (60 * 60 * 24 * 30);
        setcookie($key, $valu, $expire);
    }

    public static function siteHeader() {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: *');
        header('Access-Control-Allow-Headers: *');
    }

    public static function getCookeyValue($key) {
        $valu = "";
        if (isset($_COOKIE[$key])) {
            $valu = $_COOKIE[$key];
        }
        return $valu;
    }

    public static function getPartnerId() {
        Session::init();
        $access = Session::getArr(Session::USER_DETAIL)["PARTNER_ID"];
        if (empty($access)) {
            return $access;
        }
        return $access;
    }

    public static function getParentId() {
        Session::init();
        $access = Session::getArr(Session::USER_DETAIL)["PARENT_ID"];
        if (empty($access)) {
            return $access;
        }
        return $access;
    }

    public static function getUserId() {
        Session::init();
        $access = Session::getArr(Session::USER_DETAIL)["ID"];
        if (empty($access)) {
            return $access;
        }
        return $access;
    }

    public static function getAppUserId() {
        Session::init();
        $userDetails = Session::getArr(Session::USER_DETAIL);
        return isset($userDetails["APP_USER_ID"]) ? $userDetails["APP_USER_ID"] : 0;
    }

    public static function getUserName() {
        Session::init();
        $access = Session::getArr(Session::USER_DETAIL)["NAME"];
        if (empty($access)) {
            return "System";
        }
        return $access;
    }

    public static function getUserPhone() {
        Session::init();
        $access = Session::getArr(Session::USER_DETAIL)["PHONE_NO"];
        if (empty($access)) {
            return "System";
        }
        return $access;
    }

    public static function getUserImage() {
        Session::init();
        $access = Session::getArr(Session::USER_DETAIL)["IMAGE"];
        if (empty($access)) {
            return "/assets/img/profiles/avator1.jpg";
        }
        return $access;
    }

    public static function getUserAccess() {
        Session::init();
        $access = Session::getArr(Session::USER_DETAIL)["ACCESS"];
        if (empty($access)) {
            return "USER";
        }
        return $access;
    }

    public static function getUserAppKey() {
        Session::init();
        $access = Session::getArr(Session::USER_DETAIL)["APP_KEY"];
        if (empty($access)) {
            return $access;
        }
        return $access;
    }

    public static function getAppUser() {
        Session::init();
        $db = new DbCompanyLoader(Config::getDatabase());
        return $db->select([" * "], tableName::T_USERS)->where(["CONTACT_ID" => Session::getUserId()])->fetchRow();
    }

    public static function getAssignedCategory() {
        Session::init();
        $access = Session::getArr(Session::USER_DETAIL)["ASSIGN_CATEGORY"];
        if (empty($access)) {
            return $access;
        }
        return $access;
    }

    public static function committee_access() {
        Session::init();
        $ok = FALSE;
        $access = Session::getString(Session::USER_DETAIL)[Session::ACCESS];
        if ($access == 2) {
            $ok = TRUE;
        }
        return $ok;
    }

    public static function admin_access() {
        Session::init();
        $ok = FALSE;
        $access = Session::getArr(Session::USER_DETAIL)["ACCESS"];
        if ($access == "ADMIN") {
            $ok = TRUE;
        }
        return $ok;
    }

    public static function reseller_access() {
        Session::init();
        $ok = FALSE;
        $access = (int) Session::getString(Session::USER_DETAIL)[Session::ACCESS];
        if ($access == 3) {
            $ok = TRUE;
        }
        return $ok;
    }

    public static function agent_access() {
        Session::init();
        $ok = FALSE;
        $access = Session::getString(Session::USER_DETAIL)[Session::ACCESS];
        if ($access == "AGENT") {
            $ok = TRUE;
        }
        return $ok;
    }

    public static function user_access() {
        Session::init();
        $ok = FALSE;
        $access = (int) Session::getString(Session::USER_DETAIL)[Session::ACCESS];
        if ($access != 5) {
            $ok = TRUE;
        }
        return $ok;
    }

    public static function getTextFieldValue($key, $arry) {
        if ($arry == NULL) {
            echo ' name="' . $key . '" id="' . $key . '" ';
        } else {
            echo ' name="' . $key . '" id="' . $key . '" value="' . $arry[$key] . '"  ';
        }
    }

    public static function getColumnConfig($label, $position, $array) {
        $columnIndex = intval($position);
        $id = 'option' . ($columnIndex + 1);

        return '
        <li>
            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                <span class="status-label"><i data-feather="menu" class="feather-menu"></i> ' . htmlspecialchars($label) . '</span>
                <input type="checkbox" id="' . $id . '" name="' . $columnIndex . '" data-column="' . $columnIndex . '" class="check" ' . self::checked($columnIndex, $array) . '>
                <label for="' . $id . '" class="checktoggle"></label>
            </div>
        </li>';
    }

    public static function isMobile() {
        $ok = FALSE;
        $m = new Mobile_Detect();
        if ($m->isMobile()) {
            $ok = TRUE;
        }
        return $ok;
    }

    public static function isTablet() {
        $ok = FALSE;
        $m = new Mobile_Detect();
        if ($m->isTablet()) {
            $ok = TRUE;
        }
        return $ok;
    }

    public static function isRTL() {
        $ok = Session::getInt(Session::IS_RTL) == 1 ? TRUE : FALSE;
        return $ok;
    }

    public static function isImage() {
        $ok = FALSE;
        return $ok;
    }

    public static function calculateExpiryDate($timestamp) {
        // Check if the timestamp is in milliseconds
        if ($timestamp > 32503680000) {
            $timestamp = $timestamp / 1000; // Convert to seconds
        }

        $expiryDate = new DateTime('@' . $timestamp); // Convert seconds to a date
        $currentDate = new DateTime(); // Current date
        // Calculate the difference in days
        $diffDays = $expiryDate->diff($currentDate)->days;

        // Check if the difference is 5 days or less
        if ($diffDays >= 0) {
            return "${diffDays} days";
        } else {
            return "Expired";
        }
    }

    public static function convertHtmlToPlainText($text) {
        $text = strip_tags($text, '<br><p>');
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text);
        $text = preg_replace('/<\/?p>/', "\n\n", $text);
        $text = preg_replace("/(\n\s*){3,}/", "\n\n", $text);
        $text = html_entity_decode($text);
        $text = trim($text);
        return $text;
    }

    public static function getSettingList() {
        $db = new Db_Loader_Comp();
        $rows = $db->select([" * "], tableName::T_COMPANY_SETTINGS)
                ->filter(" IS_ACTIVE = ? ", [1])
                ->fetch_all();
        Session::init();
        Session::setSession(Session::SETTINGS, $rows);
    }

    public static function getIs_SideBar() {

        Session::init();
        $ok = TRUE;
        $settings = Session::getArr(Session::SETTINGS);
        foreach ($settings as $list) {
            if ($list["ID"] == 1) {
                $ok = $list["SETTING_VALUE"] == 1;
                break; // Exit the loop once the setting is found
            }
        }
        return $ok;
    }

    public static function getSettingValue($i) {
        $settings = Session::getArr(Session::SETTINGS);

        if (is_array($settings) && count($settings) > 0) {
            foreach ($settings as $list) {
                if ($list["ID"] == $i) {
                    return $list["SETTING_VALUE"] == 1 ? TRUE : FALSE;
                }
            }
        }
        return FALSE;
    }

    public static function LocationList($userId = null) {
        try {
            if (class_exists('settings') && !settings::isGodownEnabled()) {
                $db = new DbCompanyLoader(Config::getDatabase());
                $rows = $db->select([" * "], "INVENTORY_GODOWN")
                        ->where(["ID" => 1, "IS_ACTIVE" => 1])
                        ->fetchAll();
                return is_array($rows) ? $rows : [];
            }
            $db = new DbCompanyLoader(Config::getDatabase());
            $rows = $db->select([" * "], "INVENTORY_GODOWN")
                    ->where(["IS_ACTIVE" => 1])
                    ->fetchAll();
            if (!is_array($rows)) {
                return [];
            }
            if (Session::isAdmin()) {
                return $rows;
            }
            if ($userId === null) {
                $userId = Session::getUserId();
            }
            $userId = intval($userId);
            if ($userId <= 0) {
                return $rows;
            }
            // Check if user has explicit godown mappings
            try {
                $mappings = $db->select(["GODOWN_ID", "CAN_VIEW", "CAN_BILL"], tableName::T_USER_GODOWN_MAPPING)
                        ->where(["USER_ID" => $userId])
                        ->fetchAll();
                if (!empty($mappings) && is_array($mappings)) {
                    $allowedGodownIds = [];
                    foreach ($mappings as $map) {
                        if (intval($map["CAN_VIEW"]) === 1 || intval($map["CAN_BILL"]) === 1) {
                            $allowedGodownIds[] = intval($map["GODOWN_ID"]);
                        }
                    }
                    if (!empty($allowedGodownIds)) {
                        $filtered = [];
                        foreach ($rows as $row) {
                            if (in_array(intval($row["ID"]), $allowedGodownIds)) {
                                $filtered[] = $row;
                            }
                        }
                        return $filtered;
                    }
                }
            } catch (\Throwable $mEx) {
                // fallback to rows if mapping table query fails
            }
            return $rows;
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function getLanguageList() {

        $db = new Db_Loader_Comp();
        $rows = $db->select([" * "], "LANGUAGES")
                ->where(["IS_ACTIVE" => 1])
                ->fetch_all();
        return $rows;
    }

    public static function Group_list() {
        $db = new Db_Loader_Comp();
        $rows = $db->select([" * "], Session::T_INVENTORY_CATEGORY)
                ->filter("TYPE = ? AND IS_ACTIVE = ?", ["GROUP", 1])
                ->fetch_all();
        return $rows;
    }

    public static function Category_list() {
        $db = new Db_Loader_Comp();
        $rows = $db->select([" * "], Session::T_INVENTORY_CATEGORY)
                ->filter("TYPE = ? AND IS_ACTIVE = ?", ["CATEGORY", 1])
                ->fetch_all();
        return $rows;
    }

    public static function Inv_Type_list() {
        $db = new Db_Loader();
        $rows = $db->select([" * "], tableName::T_TYPE_LIST)
                ->where(["IS_ACTIVE" => 1])
                ->fetch_all();
        return $rows;
    }

    public static function Ledger_Group_list() {

        $db = new DbCompanyLoader(Config::getDatabase());
        $rows = $db->select([" * "], Session::T_LEDGER_GROUP)
                ->filter("IS_ACTIVE = ? AND PARENT_ID > ?", [1, 0])
                ->fetchAll();
        return $rows;
    }

    public static function getPartnerUserName($id) {
        $db = new Db_Loader_Comp();
        $rows = $db->select([" NAME "], "REF_MASTER")->where(["ID" => $id])->fetch_row();

        if (is_array($rows) && count($rows) > 0) {
            return $rows["NAME"];
        } else {
            return "System";
        }
    }

    public static function getPartner_list() {
        $db = new Db_Loader_Comp();
        $rows = $db->select([" * "], "REF_MASTER")->fetch_all();
        return $rows;
    }

    public function setUserDetals($database, $id) {
        $db = new DbCompanyLoader($database);
        $rows = $db->select(array(" * "), "USERS")->where(array("ID" => $id))->fetchRow();
        $this->userDetail = $rows;
        return $this; // return the object so chaining works
    }

    public function getAccess() {
        if (isset($this->userDetail["ACCESS"])) {
            return $this->userDetail["ACCESS"];
        }
        return null;
    }

    public static function getTypeList($xx) {
        $typeList = Session::getArr(Session::TYPE_LIST);
        return array_filter($typeList, function($item) use ($xx) {
            return isset($item["TYPE_GROUP"]) && $item["TYPE_GROUP"] == $xx;
        });
    }

    public static function getModuleList() {
        return Session::getArr(Session::APP_MODULES);
    }

    public static function getUserList() {
        return Session::getArr(Session::USER_LIST);
    }

    public static function productStatus($id) {
        $rows = "Pending";
        switch ($id) {
            case 0:
                $rows = "Incomplete";
                break;
            case 1:
                $rows = "Pending";
                break;
            case 2:
                $rows = "Approved";
                break;
            case 3:
                $rows = "Sponsored";
                break;
            case 4:
                $rows = "On Review";
                break;
            case 5:
                $rows = "Rejected";
                break;
            default:
                $rows = "Incomplete";
        }
        return $rows;
    }

    public static function companyStatus($id) {
        $rows = "Free";
        switch ($id) {
            case "NO":
                $rows = "Free";
                break;
            case "O":
                $rows = "One Time";
                break;
            case "M":
                $rows = "Monthly";
                break;
            case "Q":
                $rows = "Quarterly";
                break;
            case "H":
                $rows = "Half Yearly";
                break;
            case "Y":
                $rows = "Yearly";
                break;
            default:
                $rows = "Free";
        }
        return $rows;
    }

    public static function BrandStatus($id) {
        $rows = "Pending";
        switch ($id) {
            case 0:
                $rows = "Incomplete";
                break;
            case 1:
                $rows = "Pending";
                break;
            case 2:
                $rows = "Approved";
                break;
            default:
                $rows = "Incomplete";
        }
        return $rows;
    }

    public static function userLevel($id) {
        $rows = "N/A";
        switch ($id) {
            case 0:
                $rows = "N/A";
                break;
            case 15:
                $rows = "Admin";
                break;
            case 16:
                $rows = "Accounts";
                break;
            case 17:
                $rows = "Manager";
                break;
            default:
                $rows = "N/A";
        }
        return $rows;
    }

    public static function convertKBtoMB($kb) {
        $mb = $kb / 1024; // convert KB to MB
        $okmb = $mb / 1024;
        return round($okmb, 2) . " MB"; // round to two decimal places
    }

    public static function convertTimestampToPentamerFormat($timestamp) {
        try {
            $dateTime = (new DateTime())->setTimestamp($timestamp);
            $dateTime->setTimezone(new DateTimeZone('Asia/Shanghai'));
            return $dateTime->format("Y-m-d\TH:i:sP");
        } catch (Exception $e) {
            return "Invalid timestamp format: " . $e->getMessage();
        }
    }

    public static function cleanUrlString($string) {
        // Replace spaces with hyphens
        $stringWithHyphens = str_replace(' ', '-', $string);

        // Replace any non-alphanumeric characters (except hyphens) with an empty string
        $cleanedString = preg_replace('/[^a-zA-Z0-9-]/', '', $stringWithHyphens);

        // Convert to lowercase
        return strtolower($cleanedString);
    }

    // Dynamic
    const LOCATION_LIST = "LOCATION_LIST";
    const LANGUAGE_LIST = "LANGUAGE_LIST";
    const USER_DETAIL = "USER_DETAIL";

    private static $USER_DETAIL_API = [];

    const SIGNIN_OTP_STATUS = "SIGNIN_OTP_STATUS";
    const COMPANY_DETAIL = "COMPANY_DETAIL";
    const LANGUAGE = "LANGUAGE";
    const LANGUAGE_KEY = "LANGUAGE_KEY";
    const IS_RTL = "IS_RTL";
    const ACCESS = "ACCESS";
    const SETTINGS = "SETTINGS";
    const USER_SETTINGS = "USER_SETTINGS";
    const COMPANY_DEFAULT = "COMPANY_DEFAULT";
    const APP_MODULES = "APP_MODULES";
    const TYPE_LIST = "TYPE_LIST";
    const USER_LIST = "USER_LIST";
    const INVOICE_SETTINGS = "INVOICE_SETTINGS";
    const SYSTEM_SETTINGS = "SYSTEM_SETTINGS";
    const INDUSTRY = "INDUSTRY";
    const ACTIVE_GODOWN_ID = "ACTIVE_GODOWN_ID";
    const ACTIVE_GODOWN_NAME = "ACTIVE_GODOWN_NAME";

    public static function getActiveGodownId() {
        self::init();
        $godownId = intval(isset($_SESSION[self::ACTIVE_GODOWN_ID]) ? $_SESSION[self::ACTIVE_GODOWN_ID] : 0);
        if ($godownId > 0) {
            return $godownId;
        }
        $locs = self::LocationList();
        if (!empty($locs) && isset($locs[0]['ID'])) {
            return intval($locs[0]['ID']);
        }
        return 1;
    }

    public static function setActiveGodownId($id, $name = "") {
        self::init();
        $_SESSION[self::ACTIVE_GODOWN_ID] = intval($id);
        if (!empty($name)) {
            $_SESSION[self::ACTIVE_GODOWN_NAME] = $name;
        }
    }

    public static function getActiveGodownName() {
        self::init();
        if (isset($_SESSION[self::ACTIVE_GODOWN_NAME]) && !empty($_SESSION[self::ACTIVE_GODOWN_NAME])) {
            return $_SESSION[self::ACTIVE_GODOWN_NAME];
        }
        $locs = self::LocationList();
        if (!empty($locs) && isset($locs[0]['GODOWN_NAME'])) {
            return $locs[0]['GODOWN_NAME'];
        }
        return "Main Location";
    }

    public static function getCompanyId() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);
        $access = isset($com["ID"]) ? $com["ID"] : "";
        if (empty($access)) {
            return $access;
        }
        return $access;
    }

    public static function getCompanyUUID() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);
        $access = isset($com["UUID"]) ? $com["UUID"] : "";
        if (empty($access)) {
            return $access;
        }
        return $access;
    }

    public static function getCompanyName() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);
        $access = isset($com["COMPANY_NAME"]) ? $com["COMPANY_NAME"] : "";
        if (empty($access)) {
            return $access;
        }
        return $access;
    }

    public static function getAppKey() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);
        $access = isset($com["APP_KEY"]) ? $com["APP_KEY"] : "";
        if (empty($access)) {
            return $access;
        }
        return $access;
    }

    public static function getAuthKey() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);
        $access = isset($com["AUTH_KEY"]) ? $com["AUTH_KEY"] : "";
        if (empty($access)) {
            return $access;
        }
        return $access;
    }

    public static function getCompany() {
        Session::init();
        $access = Session::getArr(Session::COMPANY_DETAIL);
        if (empty($access)) {
            return $access;
        }
        return $access;
    }

    public static function getCompanyAddress() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);
        return (is_array($com) && isset($com["ADDRESS"])) ? $com["ADDRESS"] : "";
    }

    public static function getCompanyPhone() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);
        if (!is_array($com)) return "";
        return isset($com["PHONE"]) ? $com["PHONE"] : (isset($com["MOBILE"]) ? $com["MOBILE"] : "");
    }

    public static function getCompanyGstNo() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);
        if (!is_array($com)) return "";
        return isset($com["GSTIN"]) ? $com["GSTIN"] : (isset($com["GST_NO"]) ? $com["GST_NO"] : "");
    }

    public static function isCompanySubscriptionValid() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);
        if (empty($com) || !isset($com["VALID_TILL"])) {
            return FALSE;
        }

        $validTill = floatval($com["VALID_TILL"]);
        if ($validTill <= 0) {
            return FALSE;
        }

        if ($validTill > 32503680000) {
            $currentMillis = round(microtime(true) * 1000);
            return $validTill >= $currentMillis;
        } else {
            return $validTill >= time();
        }
    }

    public static function getCompanyValidTill() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);
        $access = isset($com["VALID_TILL"]) ? $com["VALID_TILL"] : 0;
        return $access;
    }

    public static function isAdmin() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);
        $access = isset($com["ACCESS"]) ? $com["ACCESS"] : "";
        if (empty($access)) {
            return FALSE;
        } elseif ($access === "ADMIN") {
            return TRUE;
        } else {
            return FALSE;
        }
    }

    public static function getIsDatabase() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);
        $access = isset($com["IS_DATABASE"]) ? $com["IS_DATABASE"] : "";
        if (empty($access)) {
            return $access;
        }
        return $access;
    }

    public static function apiHeader() {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: *');
        header('Access-Control-Allow-Headers: *');

        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);
    }

    public static function getFy() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);
        $access = isset($com["CURRENT_FYEAR"]) ? $com["CURRENT_FYEAR"] : "";
        if (empty($access)) {
            return $access;
        }
        return "2026-27";
    }

    public static function getLanguage() {
        Session::init();
        $access = Session::getString(Session::LANGUAGE_KEY) == "" ? "en" : Session::getString(Session::LANGUAGE_KEY);
        return $access;
    }

    public static function getItem_Currency() {
        Session::init();
        //$access = Session::getArr(Session::COMPANY_DETAIL)["CURRENT_FYEAR"];
        $access = "INR";
//        if(empty($access)){
//            return $access;
//        }
        return $access;
    }

    public static function getCurrency_Conversion() {
        Session::init();
        //$access = Session::getArr(Session::COMPANY_DETAIL)["CURRENT_FYEAR"];
        $access = 1;
//        if(empty($access)){
//            return $access;
//        }
        return $access;
    }

    public static function getTaxPercentage() {
        Session::init();
        //$access = Session::getArr(Session::COMPANY_DETAIL)["CURRENT_FYEAR"];
        $access = 19.25;
//        if(empty($access)){
//            return $access;
//        }
        return $access;
    }

    public static function getCurrencySymble() {
        Session::init();
        $access = "₹";
        return $access;
    }

    public static function getLedgerNameById($id, $ledgerArray) {
        foreach ($ledgerArray as $ledger) {
            if ($ledger["ID"] == $id) {
                return $ledger["LEDGER_NAME"];
            }
        }
        return "Ledger not found";
    }

    public static function convertToSortName($itemName) {
        $lowercaseName = strtolower($itemName);
        $sortName = '';
        $words = explode(' ', $lowercaseName);
        foreach ($words as $word) {
            $sortName .= substr($word, 0, 1);
        }
        return $sortName;
    }

    public static function getGlobalDatabase() {
        $result = array();
        $result["HOST_NAME"] = DB_HOST;
        $result["DB_USER_NAME"] = DB_USER;
        $result["DB_PASSWORD"] = DB_PASS;
        $result["DATABASE_NAME"] = DB_NAME;
        return $result;
    }

    public static function defaultMsg() {
        $msg = 'Company Name : ' . Session::getCompanyName() . '
        User Name : ' . Session::getUserName() . '
        Phone No : ' . Session::getUserPhone() . '
        Problem : ';
        return urlencode($msg);
    }

    public static function getExclusiveRate($inclRate, $taxRate) {
        $inclRateParse = floatval($inclRate);
        $taxRatePerse = floatval($taxRate);
        $exclusiveRate = $inclRateParse / (1 + ($taxRatePerse / 100));
        return $exclusiveRate;
    }

    public static function getInclusiveRate($exclRate, $taxRate) {
        $exclRateParse = floatval($exclRate);
        $taxRatePerse = floatval($taxRate);
        $inclusivePrice = $exclRateParse * (1 + ($taxRatePerse / 100));
        return $inclusivePrice;
    }

    public static function isRreportConfig($point, $report_config) {
        $resp = TRUE;
        if ($report_config) {
            $resp = intval($report_config[$point]) === 1;
        }
        return $resp;
    }

    public static function convertNumberToWords($number) {
        $decimal = round($number - ($no = floor($number)), 2) * 100;
        $hundred = null;
        $digits_length = strlen($no);
        $i = 0;
        $str = array();
        $words = array(
            0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four',
            5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
            10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen',
            14 => 'Fourteen', 15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen',
            18 => 'Eighteen', 19 => 'Nineteen', 20 => 'Twenty', 30 => 'Thirty',
            40 => 'Forty', 50 => 'Fifty', 60 => 'Sixty', 70 => 'Seventy',
            80 => 'Eighty', 90 => 'Ninety'
        );
        $digits = array('', 'Hundred', 'Thousand', 'Lakh', 'Crore');

        while ($i < $digits_length) {
            $divider = ($i == 2) ? 10 : 100;
            $number = floor($no % $divider);
            $no = floor($no / $divider);
            $i += ($divider == 10) ? 1 : 2;
            if ($number) {
                $plural = (($counter = count($str)) && $number > 9) ? 's' : null;
                $hundred = ($counter == 1 && $str[0]) ? ' and ' : null;
                $str[] = ($number < 21) ? $words[$number] . ' ' . $digits[$counter] . $plural . ' ' . $hundred :
                        $words[floor($number / 10) * 10] . ' ' . $words[$number % 10] . ' ' . $digits[$counter] . $plural . ' ' . $hundred;
            } else {
                $str[] = null;
            }
        }

        $rupees = implode('', array_reverse($str));
        $paise = '';

        if ($decimal > 0) {
            $paise = ' and ';
            if ($decimal < 20) {
                $paise .= $words[$decimal];
            } else {
                $paise .= $words[floor($decimal / 10) * 10];
                if ($decimal % 10) {
                    $paise .= ' ' . $words[$decimal % 10];
                }
            }
            $paise .= ' Paise';
        }

        return ucfirst(trim(($rupees ? $rupees . 'Rupees' : '') . $paise));
    }

    public static function checked($point, $report_config) {
        return Session::isRreportConfig($point, $report_config) ? ' checked value="1"' : ' value="0"';
    }

}
