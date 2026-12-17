<?php

class company_settings extends Controller {

    private $database = NULL;

    public function cron_job_org() {
        Session::apiHeader();
        header('Cache-Control: no-store');
        if (!Session::is_login() || !Session::getCompanyUUID()) {
            http_response_code(403);
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'UNAUTHORIZED']);
            return;
        }

        require_once __DIR__ . '/../core/CronJobOrgApi.php';
        try {
            if (!Session::isAdmin() && !Session::admin_access()) {
                $user = Session::getAppUser();
                if (!isset($user['ACCESS']) || $user['ACCESS'] !== 'ADMIN') {
                    http_response_code(403);
                    echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'UNAUTHORIZED']);
                    return;
                }
            }
            $database = Config::getDatabase();
            $companyUuid = Session::getCompanyUUID();
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $expectedToken = Session::getString('CRON_SETTINGS_CSRF');
                $submittedToken = filter_input(INPUT_POST, 'CSRF_TOKEN');
                if ($expectedToken === '' || !is_string($submittedToken) || !hash_equals($expectedToken, $submittedToken)) {
                    http_response_code(403);
                    echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'INVALID_CSRF_TOKEN']);
                    return;
                }
                $key = filter_input(INPUT_POST, 'API_KEY');
                CronJobOrgApi::saveCompanyKey($database, $companyUuid, trim((string) $key));
            }
            echo json_encode(['SUCCESS' => 1, 'CONFIGURED' => CronJobOrgApi::getCompanyKey($database, $companyUuid) !== '']);
        } catch (InvalidArgumentException $error) {
            http_response_code(400);
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'INVALID_CRON_API_KEY']);
        } catch (Exception $error) {
            http_response_code(500);
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'CRON_SETTINGS_UNAVAILABLE']);
        }
    }

    public function index() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if (Session::is_login()) {
            $this->database = Config::getDatabase();

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_COMPANY_SETTINGS)->where(["IS_ACTIVE" => 1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        }
        echo json_encode($response);
    }

    public function save_as() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $result = 0;
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = intval($arr["ID"]);
            unset($arr["ID"]);
            $db = new DbCompanySave($this->database);

            if ($id > 0) {
                $result = $db->set_table(tableName::T_COMPANY_SETTINGS)->set_columns($arr)->update(["ID" => $id]);
            } else {
                $result = $db->set_table(tableName::T_COMPANY_SETTINGS)->set_columns($arr)->insert();
            }

            if ($result > 0) {
                $this->set_company_settings();
                $response["SUCCESS"] = $result;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    private function set_company_settings() {
        Session::init();
        $db = new DbCompanyLoader($this->database);
        $data = $db->select([" * "], tableName::T_COMPANY_SETTINGS)->where(["IS_ACTIVE" => 1])->fetchAll();
        Session::setSession(Session::SETTINGS, $data);
    }

    public function company() {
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
//            $rows = $db->select([" * "], tableName::T_COMPANY_SETTINGS)->where(["MODULE_NAME" => "COMPANY"])->fetch_all();
            $rows = $db->select([" * "], tableName::T_COMPANY_SETTINGS)->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function returns() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if (Session::is_login()) {
            $db = new Db_Loader_Comp();
            $rows = $db->select([" * "], tableName::T_COMPANY_SETTINGS)->where(["MODULE_NAME" => "SALE RETURN"])->fetch_all();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        }
        echo json_encode($response);
    }

    public function sale() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if (Session::is_login()) {
            $db = new Db_Loader_Comp();
            $rows = $db->select([" * "], tableName::T_COMPANY_SETTINGS)->where(["MODULE_NAME" => "SALE"])->fetch_all();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        }
        echo json_encode($response);
    }

    public function edit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $result = 0;
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {

            $data = filter_input_array(INPUT_POST);
            var_dump($data);
            $id = $data["ID"];
            unset($data["ID"]);

            $db = new Db_Loader_Comp();
            $row = $db->select([" * "], tableName::T_COMPANY_SETTINGS)->filter(" ID = ? ", [$id])->fetch_row();

            $oka = array();
            $oka["USER_ID"] = Session::getUserId();
            $oka["TABLE_NAME"] = tableName::T_COMPANY_SETTINGS;
            $oka["DATA_SETS"] = json_encode($row);
            $oka["TABLE_ID"] = $id;
            $oka["CREATE_ON"] = time();
            $oka["CREATE_BY"] = Session::getUserId();

            $db1 = new Db_Save_Comp();
            $db1->set_table("AUDIT_TRAIL")->set_columns($oka)->insert();

            $db2 = new Db_Save_Comp();
            $success = $db2->set_table(tableName::T_COMPANY_SETTINGS)->set_columns($data)->update(["ID" => $id]);

            if ($success > 0) {
                $response["SUCCESS"] = $success;
                $response["MASSAGE"] = "TXN_SUCCESS";
                Session::getSettingList();
            }

            echo json_encode($response);
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
    }

    public function import() {
        if (Session::is_login()) {
            $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED");

            $db_loader = new Db_Loader_Comp();
            $db_save = new Db_Save_Comp();
            $settings = Configuration::DEFAULT_COMPANY_SETTINGS;

            foreach ($settings as $setting) {
                $id = $setting["ID"];
                $existing_setting = $db_loader->select(["*"], tableName::T_COMPANY_SETTINGS)
                        ->where(["ID" => $id])
                        ->fetch_row();

                if (!empty($existing_setting) && $existing_setting["ID"] > 0) {
                    $success = $db_save->set_table(tableName::T_COMPANY_SETTINGS)
                            ->set_columns($setting)
                            ->update(["ID" => $id]);

                    if ($success) {
                        $response["SUCCESS"] ++;
                    }
                } else {
                    $success = $db_save->set_table(tableName::T_COMPANY_SETTINGS)
                            ->set_columns($setting)
                            ->insert();

                    if ($success) {
                        $response["SUCCESS"] ++;
                    }
                }
            }

            if ($response["SUCCESS"] > 0) {
                $response["MESSAGE"] = "TXN_SUCCESS";
            } else {
                $response["MESSAGE"] = "No new settings were imported";
            }

            echo json_encode($response);
        }
    }

    public function enable_godown() {
        Session::apiHeader();
        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "STATUS" => 0];

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $isAuth ? $auth->getDatabase() : (Session::is_login() ? Config::getDatabase() : null);

        if ($isAuth || Session::is_login()) {
            if (!$database) {
                $database = Config::getDatabase();
            }
            try {
                $dbLoader = new DbCompanyLoader($database);
                $dbSave = new DbCompanySave($database);

                $existing = $dbLoader->select(["*"], tableName::T_COMPANY_SETTINGS)
                        ->where(["CODE" => settings::GODOWN])
                        ->fetchRow();

                if ($existing && isset($existing["ID"])) {
                    $dbSave->set_table(tableName::T_COMPANY_SETTINGS)
                           ->set_columns(["SETTING_VALUE" => 1, "IS_ACTIVE" => 1])
                           ->update(["ID" => $existing["ID"]]);
                    $response["SUCCESS"] = intval($existing["ID"]);
                } else {
                    $newId = $dbSave->set_table(tableName::T_COMPANY_SETTINGS)
                           ->set_columns([
                               "APP" => "MAIN",
                               "MODULE_NAME" => "Inventory",
                               "MODULE_ID" => "2b812ae9-e9ee-11ef-b350-40ebd87ce1f5",
                               "SL" => 2,
                               "CODE" => settings::GODOWN,
                               "SETTING_NAME" => "Manage Godown",
                               "SETTING_DESCRIPTION" => "Manage Multiple Godown",
                               "SETTING_VALUE" => 1,
                               "IS_ACTIVE" => 1
                           ])->insert();
                    $response["SUCCESS"] = intval($newId);
                }

                // Ensure default Main Location godown exists
                $defaultGodown = $dbLoader->select(["ID"], tableName::T_INVENTORY_GODOWN)
                        ->where(["ID" => 1])
                        ->fetchRow();
                if (!$defaultGodown) {
                    $now = time() * 1000;
                    $dbSave->set_table(tableName::T_INVENTORY_GODOWN)
                           ->set_columns([
                               "ID" => 1,
                               "GODOWN_NAME" => "Main Location",
                               "DESCRIPTION" => "Default Main Location",
                               "IS_ACTIVE" => 1,
                               "CREATE_ON" => $now,
                               "CREATE_BY" => 1
                           ])->insert();
                }

                // Refresh active session settings
                $allSettings = $dbLoader->select(["*"], tableName::T_COMPANY_SETTINGS)->where(["IS_ACTIVE" => 1])->fetchAll();
                Session::init();
                Session::setSession(Session::SETTINGS, $allSettings);
                settings::enableSetting(settings::GODOWN);

                $response["STATUS"] = 1;
                $response["MESSAGE"] = "GODOWN_MANAGEMENT_ENABLED";
            } catch (\Throwable $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function disable_godown() {
        Session::apiHeader();
        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "STATUS" => 0];

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $isAuth ? $auth->getDatabase() : (Session::is_login() ? Config::getDatabase() : null);

        if ($isAuth || Session::is_login()) {
            if (!$database) {
                $database = Config::getDatabase();
            }
            try {
                $dbLoader = new DbCompanyLoader($database);
                $dbSave = new DbCompanySave($database);

                $existing = $dbLoader->select(["*"], tableName::T_COMPANY_SETTINGS)
                        ->where(["CODE" => settings::GODOWN])
                        ->fetchRow();

                if ($existing && isset($existing["ID"])) {
                    $dbSave->set_table(tableName::T_COMPANY_SETTINGS)
                           ->set_columns(["SETTING_VALUE" => 0, "IS_ACTIVE" => 1])
                           ->update(["ID" => $existing["ID"]]);
                    $response["SUCCESS"] = intval($existing["ID"]);
                } else {
                    $newId = $dbSave->set_table(tableName::T_COMPANY_SETTINGS)
                           ->set_columns([
                               "APP" => "MAIN",
                               "MODULE_NAME" => "Inventory",
                               "MODULE_ID" => "2b812ae9-e9ee-11ef-b350-40ebd87ce1f5",
                               "SL" => 2,
                               "CODE" => settings::GODOWN,
                               "SETTING_NAME" => "Manage Godown",
                               "SETTING_DESCRIPTION" => "Manage Multiple Godown",
                               "SETTING_VALUE" => 0,
                               "IS_ACTIVE" => 1
                           ])->insert();
                    $response["SUCCESS"] = intval($newId);
                }

                // Refresh active session settings
                $allSettings = $dbLoader->select(["*"], tableName::T_COMPANY_SETTINGS)->where(["IS_ACTIVE" => 1])->fetchAll();
                Session::init();
                Session::setSession(Session::SETTINGS, $allSettings);
                settings::disableSetting(settings::GODOWN);

                $response["STATUS"] = 1;
                $response["MESSAGE"] = "GODOWN_MANAGEMENT_DISABLED";
            } catch (\Throwable $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function get_godown_status() {
        Session::apiHeader();
        $response = ["SUCCESS" => 1, "IS_ENABLED" => settings::isGodownEnabled() ? 1 : 0];
        echo json_encode($response);
    }

}
