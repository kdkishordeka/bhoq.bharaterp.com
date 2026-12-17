<?php

class company extends Controller {

    private $database = null;

    public function index() {
        $this->database = Config::getServerDb();
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select([" COMPANY_ID AS ID"], tableName::SV_VIEW_SOFT_USERS)
                ->filter(" CONTACT_ID = ? AND APP_NAME = ? ", [Session::getUserId(), Config::APP_NAME])
                ->fetchAll();
        if (count($rows) > 0) {
            header("Location: /company/select_company");
        } else {
            header("Location: /company/registration");
        }
    }

    public function select_company() {
        if (Session::isMobile()) {
            $this->load("company/mobile/select_company");
        } else {
            $this->load("company/select_company");
        }
    }

    public function setup_business_settings() {
        if (Session::is_login(FALSE)) {
            $this->load("company/setup_business_settings");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function processing($company_uuid) {
        Session::apiHeader();
        $this->database = Config::getServerDb();
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(["COMPANY_ID AS ID",
                    "COM_UUID AS UUID",
                    "ACCESS",
                    "APP_NAME",
                    "COMPANY_NAME",
                    "TAG_LINE",
                    "COM_EMAIL AS EMAIL",
                    "COM_PHONE_NO AS PHONE_NO",
                    "ADDRESS",
                    "LANDMARK",
                    "CITY",
                    "STATE",
                    "COUNTRY",
                    "ZIP",
                    "CURRENT_FYEAR",
                    "REGISTER_ON",
                    "VALID_TILL",
                    "OWNER_NAME",
                    "OWNER_PHONE",
                    "IS_DATABASE",
                    "HOST_NAME",
                    "DATABASE_NAME",
                    "DB_USER_NAME",
                    "DB_PASSWORD",
                    "DB_VERSION",
                    "COM_AUTH_KEY AS AUTH_KEY",
                    "COM_APP_KEY AS APP_KEY",
                    "DEVEOPER_MODE",
                    "FISCAL_YEAR",
                    "INDUSTRY_TYPE"
                        ], tableName::SV_VIEW_SOFT_USERS)
                ->filter("CONTACT_ID = ? AND COM_UUID = ?", [Session::getUserId(), $company_uuid])
                ->fetchRow();

        if ($row) {
            $dbs = new DbCompanySave(Config::getServerDb());
            $dbs->set_table(tableName::SV_T_COMPANY)->set_columns(["LAST_ACTIVE" => Dates::get_current_millis()])->update(["ID" => $row["ID"]]);
            Session::init();
            $company = $this->ganerat_jwt($row);
            Session::setSession(Session::COMPANY_DETAIL, $company);

            if ($row["INDUSTRY_TYPE"] === "" && industry === "") {
                header("Location: /company/setup_industry");
                return;
            }

            if (intval($company["IS_DATABASE"]) > 0 && intval($company["DB_VERSION"]) !== DB_VERSION) {
                header("Location: /company/setup_database");
                return;
            } else {
                if (intval($company["IS_DATABASE"]) === 0) {
                    $database = $this->get_free_database();
                    $data_array = array();
                    $data_array["IS_DATABASE"] = $database["ID"];
                    $data_array["HOST_NAME"] = $database["HOST_NAME"];
                    $data_array["DATABASE_NAME"] = $database["DATABASE_NAME"];
                    $data_array["DB_USER_NAME"] = $database["DB_USER_NAME"];
                    $data_array["DB_PASSWORD"] = $database["DB_PASSWORD"];
                    $data_array["DB_VERSION"] = $database["DB_VERSION"];

                    if ($database) {
                        $sv_db = new DbCompanySave($this->database);
                        $db_update = $sv_db->set_table(tableName::SV_T_COMPANY)->set_columns($data_array)->update(["ID" => $row["ID"]]);

                        if ($db_update > 0) {
                            $sv_db1 = new DbCompanySave($this->database);
                            $sv_db1->set_table(tableName::SV_T_DB_DETAILS)->set_columns(["IS_DATABASE" => time(), "COMPANY_ID" => $row["ID"]])->update(["ID" => $database["ID"]]);
                            header("Location: /company/setup_database");
                            return;
                        }
                    } else {
                        header("Location: /");
                        return;
                    }
                }
            }

            if (intval($row["IS_DATABASE"]) > 0) {
                $db5 = new DbCompanyLoader($this->database);
                $fy = $db5->select(["ID"], tableName::SV_T_COMPANY_FYEAR)->filter("COMPANY_ID = ? AND IS_ACTIVE = ?", [$row["ID"], 1])->fetchRow();
                if (!$fy) {
                    $old_db = new DbCompanyLoader($this->database);
                    $old_database = $old_db->select(["ID"], tableName::SV_T_DB_DETAILS)
                            ->filter("( DATABASE_NAME = ? AND DB_USER_NAME = ? ) AND ( DB_PASSWORD = ? AND COMPANY_ID = ? )", [$row["DATABASE_NAME"], $row["DB_USER_NAME"], $row["DB_PASSWORD"], $row["ID"]])
                            ->fetchRow();

                    $fyear = array(
                        "FYEAR_NAME" => $row["FISCAL_YEAR"],
                        "START_DATE" => "01-04-2025",
                        "END_DATE" => "31-03-2026",
                        "COMPANY_ID" => $row["ID"],
                        "DATABASE_ID" => $old_database["ID"],
                        "LAST_ACTIVE" => Dates::get_current_millis()
                    );
                    $db1 = new DbCompanySave(Config::getServerDb());
                    $db1->set_table(tableName::SV_T_COMPANY_FYEAR)->set_columns($fyear)->insert();
                }
            }

            $user = Session::getArr(Session::USER_DETAIL);
            $app_user = Session::getAppUser();

            if ($app_user && intval($app_user["IS_ACTIVE"]) === 0) {
                header("Location: /user/signout");
                return;
            }
            if ($app_user) {
                $user["APP_USER_ID"] = $app_user["ID"];
                $user["ACCESS"] = $app_user["ACCESS"];
                $user["IMAGE"] = $app_user["IMAGE"];
            }
            Session::setSession(Session::USER_DETAIL, $user);

            // Authentication Table Update
            $auth_columns = array();
            $auth_columns["COMPANY_ID"] = $row["ID"];
            $auth_columns["COMPANY_UUID"] = $row["UUID"];
            $auth_columns["C_AUTH_KEY"] = $row["AUTH_KEY"];
            $auth_columns["C_APP_KEY"] = $row["APP_KEY"];
            $auth_columns["COMPANY"] = json_encode($row);
            $auth_columns["CONTACT_ID"] = $user["ID"];
            $auth_columns["CONTACT_UUID"] = $user["UUID"];
            $auth_columns["U_AUTH_KEY"] = $user["AUTH_KEY"];
            $auth_columns["U_APP_KEY"] = $user["APP_KEY"];
            $auth_columns["CONTACT"] = json_encode($user);
            $auth_columns["IS_ACTIVE"] = 1;
            $auth_columns["LAST_UPDATE"] = time();

            $auth_db = Config::getAuthDatabase();
            $db_auth = new DbCompanyLoader($auth_db);
            $check_auth = $db_auth->select(["ID"], "AUTHENTICATION")
                    ->where(["COMPANY_ID" => $row["ID"]])
                    ->fetchRow();

            $save_auth = new DbCompanySave($auth_db);
            if ($check_auth) {
                $save_auth->set_table("AUTHENTICATION")->set_columns($auth_columns)->update(["ID" => $check_auth["ID"]]);
            } else {
                $save_auth->set_table("AUTHENTICATION")->set_columns($auth_columns)->insert();
            }

            // JSON File Update
            $storage_dir = "app/storage/auth/";
            if (!is_dir($storage_dir)) {
                mkdir($storage_dir, 0777, true);
            }
            $file_path = $storage_dir . OpenAuth::getAuthFileName($row["ID"], $user["ID"]);
            $encrypted_data = OpenAuth::encrypt(json_encode($auth_columns));
            file_put_contents($file_path, $encrypted_data);

            UserSettings::setUserSetting();
            $this->set_company_settings();
            $this->set_app_modules();
            $this->set_user_list();
            $this->set_type_list();
            $this->set_invoice_settings();
            $this->set_system_settings();
            $this->set_industry_comfig(Session::getArr(Session::COMPANY_DETAIL)["INDUSTRY_TYPE"]);
            if (system_settings::getSetting(system_settings::INDUSTRY_SETUP) == "" && industry == "") {
                header("Location: /company/setup_industry_config/" . $row["INDUSTRY_TYPE"]);
                return;
            } else {
                $industry_type = Session::getString(Session::INDUSTRY);

                if (system_settings::getSetting(system_settings::INDUSTRY_SETUP) == "") {
                    header("Location: /company/setup_industry_config/" . $industry_type);
                    return;
                }

                header("Location: /");
                return;
            }
            header("Location: /");
        }
    }

    private function set_industry_comfig($industry_type) {
        Session::init();
        Session::setSession(Session::INDUSTRY, $industry_type);
    }

    private function set_company_settings() {
        Session::init();
        $db = new DbCompanyLoader(Config::getDatabase());
        $data = $db->select([" * "], tableName::T_COMPANY_SETTINGS)->where(["IS_ACTIVE" => 1])->fetchAll();
        Session::setSession(Session::SETTINGS, $data);
    }

    private function set_type_list() {
        Session::init();
        $db = new DbCompanyLoader(Config::getDatabase());
        $rows = $db->select([" * "], "TYPE_LIST")->fetchAll();
        Session::setSession(Session::TYPE_LIST, $rows);
    }

    private function set_user_list() {
        $this->get_user_list_on_server();
        Session::init();
        $user = Session::getArr(Session::USER_DETAIL);
        $app_user = Session::getAppUser();
        if ($app_user) {
            $user["APP_USER_ID"] = $app_user["ID"];
            $user["ACCESS"] = $app_user["ACCESS"];
            $user["IMAGE"] = $app_user["IMAGE"];
        }
        Session::setSession(Session::USER_DETAIL, $user);

        $db = new DbCompanyLoader(Config::getDatabase());
        $rows = $db->select([" * "], tableName::T_USERS)->where(["IS_ACTIVE" => 1])->fetchAll();
        Session::setSession(Session::USER_LIST, $rows);
    }

    private function set_app_modules() {
        Session::init();
        $db = new DbCompanyLoader(Config::getDatabase());
        $rows = $db->select([" * "], "MODULES")->fetchAll();
        Session::setSession(Session::APP_MODULES, $rows);
    }

    private function set_invoice_settings() {
        Session::init();
        $db = new DbCompanyLoader(Config::getDatabase());
        $rows = $db->select([" * "], "INVOICE_SETTINGS")->fetchAll();
        Session::setSession(Session::INVOICE_SETTINGS, $rows);
    }

    private function set_system_settings() {
        Session::init();
        $db = new DbCompanyLoader(Config::getDatabase());
        $rows = $db->select([" * "], "SYSTEM_SETTINGS")->fetchAll();
        Session::setSession(Session::SYSTEM_SETTINGS, $rows);
    }

    private function get_user_list_on_server() {
        $db = new DbCompanyLoader(Config::getServerDb());
        $users = $db->select([" * "], tableName::SV_VIEW_CONTACTS_ALL)
                ->where(["COMPANY_ID" => Session::getCompanyId()])
                ->fetchAll();
        foreach ($users as $user) {
            $dbx = new DbCompanyLoader(Config::getDatabase());
            $ch_user = $dbx->select([" ID "], tableName::T_USERS)
                    ->where(["CONTACT_ID" => $user["ID"]])
                    ->fetchRow();
            if (!$ch_user) {
                $columns = [];
                $columns["CONTACT_ID"] = $user["ID"];
                $columns["NAME"] = $user["NAME"];
                $columns["EMAIL"] = $user["EMAIL"];
                $columns["PHONE"] = $user["PHONE_NO"];
                $columns["ACCESS"] = $user["ACCESS"];
                $dbxx = new DbCompanySave(Config::getDatabase());
                $dbxx->set_table(tableName::T_USERS)
                        ->set_columns($columns)
                        ->insert();
            }
        }
    }

    private function ganerat_jwt($com) {
        if ($com["APP_KEY"] == "" && $com["AUTH_KEY"] == "") {
            $arr = array();
            $arr["ID"] = $com["ID"];
            $auth = OpenAuth::generateSecretKey(12);
            $jwt = new JWT($auth);
            $headers = array('typ' => 'JWT', 'alg' => 'HS256');
            $payload = array(
                "mid" => $com["ID"],
                "iss" => site_link,
                "iat" => time(),
                'data' => $arr
            );
            $gnrt = $jwt->generateJWT($headers, $payload);

            $com["APP_KEY"] = $gnrt;
            $com["AUTH_KEY"] = $auth;

            $db = new DbCompanySave($this->database);
            $db->set_table(tableName::SV_T_COMPANY)->set_columns(["APP_KEY" => $gnrt, "AUTH_KEY" => $auth])->update(["ID" => $com["ID"]]);
        }
        return $com;
    }

    public function setup_database() {
        if (Session::is_login(FALSE)) {
            $this->load("company/setup_database");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function create() {
        Session::init();
        $access = Session::getArr(Session::USER_DETAIL)["ID"];
        $this->database = Config::getServerDb();
        if ($access) {
            $db1 = new DbCompanyLoader(Config::getGlobalDatabase());
            $places = $db1->select([" * "], "PLACE_LIST")->filter("PLACE_TYPE = ? AND IS_ACTIVE = ?", ["Country", 1])->fetchAll();

            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], tableName::SV_T_CONTACTS)->where(["ID" => $access])->fetchRow();
            $this->load_data("company/registration", ["row" => $row, "places" => $places]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function business_settings() {
        if (Session::is_login()) {
            $db1 = new DbCompanyLoader(Config::getDatabase());
            $country_list = $db1->select(["ID", "PARENT_ID", "PLACE_CODE", "PLACE_TYPE", "PLACE_NAME"], "PLACE_LIST")->where(["PLACE_TYPE" => "Country", "IS_ACTIVE" => 1])->order("PLACE_NAME", "ASC")->fetchAll();

            $db2 = new DbCompanyLoader(Config::getDatabase());
            $state_list = $db2->select(["ID", "PARENT_ID", "PLACE_CODE", "PLACE_TYPE", "PLACE_NAME"], "PLACE_LIST")->where(["PLACE_TYPE" => "State", "IS_ACTIVE" => 1])->order("PLACE_NAME", "ASC")->fetchAll();

            $db = new DbCompanyLoader(Config::getServerDb());
            $company = $db->select([" * "], tableName::SV_T_COMPANY)->filter("( ID = ? AND IS_ACTIVE = ? )", [Session::getCompanyId(), "Y"])->fetchRow();

            $this->load_data("company/business_settings", ["company" => $company, "country_list" => $country_list, "state_list" => $state_list]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    private function get_free_database() {
        $resp = NULL;
        $db = new DbCompanyLoader(Config::getServerDb());
        $database = $db->select([" * "], tableName::SV_T_DB_DETAILS)
                ->filter("( IS_DATABASE = ? AND COMPANY_ID = ? ) AND ( APP_NAME = ? AND ISSUE_BY > ? )", [0, 0, Config::APP_NAME, 0])
                ->fetchRow();
        if ($database) {
            $resp = $database;
        }
        return $resp;
    }

    public function registration() {
        Session::init();
        $access = Session::getArr(Session::USER_DETAIL)["ID"];

        if ($access) {
            $db = new DbCompanyLoader(Config::getGlobalDatabase());
            $places = $db->select([" * "], "PLACE_LIST")->filter("PLACE_TYPE = ? AND IS_ACTIVE = ?", ["Country", 1])->fetchAll();
            $db1 = new DbCompanyLoader(Config::getServerDb());
            $row = $db1->select([" * "], tableName::SV_T_CONTACTS)->where(["ID" => $access])->fetchRow();

            $this->load_data("company/registration/company", ["user" => $row, "places" => $places]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function setup_industry() {
        if (Session::is_login(FALSE)) {
            $db = new DbCompanyLoader(Config::getGlobalDatabase());
            $rows = $db->select([" * "], "INDUSTRY_CONFIG")->where(["IS_ACTIVE" => 1])->fetchAll();

            $this->load_data("company/registration/industry", ["rows" => $rows]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function setup_industry_config($page) {
        Session::apiHeader();
        if (Session::is_login(FALSE)) {
            $db = new DbCompanyLoader(Config::getDatabase());
            $ind = $db->select([" * "], "INDUSTRY_CONFIG")->where(["PAGE" => $page])->fetchRow();

            $module_uuids = array_map(function($v) {
                return "'" . trim($v) . "'";
            }, explode(",", $ind["MODULE_LIST"]));
            $setting_uuids = array_map(function($v) {
                return "'" . trim($v) . "'";
            }, explode(",", $ind["SETTING_LIST"]));

            $module_sql = "SELECT * FROM MODULES WHERE UUID IN (" . implode(",", $module_uuids) . ")";
            $setting_sql = "SELECT * FROM COMPANY_SETTINGS WHERE UUID IN (" . implode(",", $setting_uuids) . ")";

            $module_list = $db->setQuery($module_sql)->fetchAll();
            $setting_list = $db->setQuery($setting_sql)->fetchAll();

            $this->load_data("company/registration/industry/{$ind['PAGE']}", [
                "industry" => $ind,
                "module_list" => $module_list,
                "setting_list" => $setting_list
            ]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function setup_window($code) {
        if (Session::is_login(FALSE)) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "WINDOW_CONFIG")->where(["CODE" => $code])->fetchAll();
            $this->load_data("company/registration/window", ["rows" => $rows]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function setup_invoice($code) {
        if (Session::is_login(FALSE)) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "INVOICE_CONFIG")->where(["MODULE" => $code])->fetchAll();
            $this->load_data("company/registration/invoice", ["rows" => $rows]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function financial_year() {
        if (Session::is_login(FALSE)) {
            $this->load("company/financial_year");
        } else {
            $this->load("user/signin");
        }
    }

}
