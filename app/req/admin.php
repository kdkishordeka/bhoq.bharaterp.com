<?php

class admin extends Controller {

    private $globaldb = NULL;
    private $database = NULL;
    private $serverdb = NULL;
    private $userId = 1;

    public function index() {
        
    }

    public function send_reminder_bharaterp_login() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = Config::getServerDb();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $company = $auth->getCompany();

            $last_active_ms = isset($company["COM_LAST_ACTIVE"]) ? (int) $company["COM_LAST_ACTIVE"] : 0;
            $last_active_sec = $last_active_ms / 1000;

            // Check if active within the last 15 days (15 * 24 * 60 * 60 seconds)
            if ($last_active_ms > 0 && (time() - $last_active_sec) <= 1296000) {
                $response["SUCCESS"] = 0;
                $response["MASSAGE"] = "Company was active within the last 15 days. No reminder needed.";
            } else {
                $db = new DbCompanyLoader($this->database);
                $users = $db->select([" * "], tableName::SV_VIEW_SOFT_USERS)->where(["COMPANY_ID" => $company["ID"]])->fetchAll();
                $success_count = 0;
                foreach ($users as $user) {
                    $login_url = defined("site_link") ? constant("site_link") . "/user/signin" : "/user/signin";
                    $message = "Hello " . $user["NAME"] . ",\n\n"
                            . "Please log in to " . $company["COMPANY_NAME"] . " using the link below:\n"
                            . $login_url . "\n\n"
                            . "Registered mobile: " . $user["PHONE"] . "\n"
                            . "Registered email: " . $user["EMAIL"];
                    $wp = new OpenMarketing();
                    $resp = $wp->setMobileNo($user["PHONE"])->setMessage($message)->send();

                    if (OpenMarketing::isAccepted($resp)) {
                        $log_entry = [
                            'timestamp' => date('Y-m-d H:i:s'),
                            'phone' => $user["PHONE"],
                            'name' => $user["NAME"],
                            'company' => $company["COMPANY_NAME"],
                            'response' => $resp
                        ];
                        $log_dir = 'app/storage/reminder';
                        if (!is_dir($log_dir)) {
                            mkdir($log_dir, 0777, true);
                        }
                        file_put_contents($log_dir . '/whatsapp_reminder_logs.json', json_encode($log_entry) . PHP_EOL, FILE_APPEND);
                        $success_count++;
                    }
                }
                if ($success_count > 0) {
                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "Successfully sent $success_count reminders.";
                } else {
                    $response["SUCCESS"] = 0;
                    $response["MASSAGE"] = "No reminders were successfully sent.";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function send_bulk_reminder() {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if (Session::is_login()) {
            $this->database = Config::getServerDb();
            $db = new DbCompanyLoader($this->database);
            $companies = $db->select([" * "], tableName::T_COMPANY)->where(["APP_NAME" => Config::APP_NAME])->fetchAll();
            $success_count = 0;
            $skipped_count = 0;

            foreach ($companies as $company) {
                $last_active_ms = isset($company["LAST_ACTIVE"]) ? (int) $company["LAST_ACTIVE"] : 0;
                $last_active_sec = $last_active_ms / 1000;

                // Check if active within the last 15 days
                if ($last_active_ms > 0 && (time() - $last_active_sec) <= 1296000) {
                    $skipped_count++;
                } else {
                    $users = $db->select([" * "], tableName::SV_VIEW_SOFT_USERS)->where(["COMPANY_ID" => $company["ID"]])->fetchAll();
                    foreach ($users as $user) {
                        $login_url = defined("site_link") ? constant("site_link") . "/user/signin" : "/user/signin";
                        $message = "Hello " . $user["NAME"] . ",\n\n"
                                . "Please log in to " . $company["COMPANY_NAME"] . " using the link below:\n"
                                . $login_url . "\n\n"
                                . "Registered mobile: " . $user["PHONE"] . "\n"
                                . "Registered email: " . $user["EMAIL"];
                        $wp = new OpenMarketing();
                        $resp = $wp->setMobileNo($user["PHONE"])->setMessage($message)->send();

                        if (OpenMarketing::isAccepted($resp)) {
                            $log_entry = [
                                'timestamp' => date('Y-m-d H:i:s'),
                                'phone' => $user["PHONE"],
                                'name' => $user["NAME"],
                                'company' => $company["COMPANY_NAME"],
                                'response' => $resp
                            ];
                            $log_dir = 'app/storage/reminder';
                            if (!is_dir($log_dir)) {
                                mkdir($log_dir, 0777, true);
                            }
                            file_put_contents($log_dir . '/whatsapp_reminder_logs.json', json_encode($log_entry) . PHP_EOL, FILE_APPEND);
                            $success_count++;
                        }
                        sleep(5);
                    }
                }
            }
            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "Successfully sent $success_count reminders. Skipped $skipped_count active companies.";
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function submit_company_details_form() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authUser();
        $user = $auth->getUser();
        $this->database = Config::getServerDb();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            if ($user["PHONE_NO"] == 7002274977 || $user["PHONE_NO"] == 8811805947 || $user["PHONE_NO"] == 8638152830) {
                $arr = filter_input_array(INPUT_POST);
                $id = $arr["ID"];
                unset($arr["ID"]);

                $db = new DbCompanySave($this->database);
                $update = $db->set_table(tableName::SV_T_COMPANY)->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $response["SUCCESS"] = -1;
                $response["MASSAGE"] = "UNAUTHORIZED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function company() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getServerDb());
            $rows = $db->select([" * "], tableName::T_COMPANY)->where(["APP_NAME" => Config::APP_NAME])->fetchAll();

            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
        echo json_encode($response);
    }

    public function company_database_update() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $columns = filter_input_array(INPUT_POST);
        $id = $columns["ID"];
        unset($columns["ID"]);

        if (Session::is_login()) {
            $db = new DbCompanySave(Config::getServerDb());
            $up = $db->set_table(tableName::T_COMPANY)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $up;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
        echo json_encode($response);
    }

    public function user() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getServerDb());
            $rows = $db->select([" * "], tableName::SV_T_CONTACTS)->fetchAll();

            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
        echo json_encode($response);
    }

    public function database() {
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getServerDb());
            $rows = $db->select([" * "], "DB_DETAILS")->where(["APP_NAME" => Config::APP_NAME])->fetchAll();

            if (count($rows) > 0) {
                $db1 = new DbCompanyLoader(Config::getServerDb());
                foreach ($rows as $row) {
                    if ($row["COMPANY_ID"] > 0) {
                        $com = $db1->select(["APP_NAME", "COMPANY_NAME", "PHONE_NO", "ADDRESS", "CITY", "STATE", "REGISTER_ON", "VALID_TILL", "LAST_ACTIVE"], "COMPANY")->where(["ID" => $row["COMPANY_ID"]])->fetchRow();
                        $row["APP_NAME"] = $com["APP_NAME"];
                        $row["COMPANY_NAME"] = $com["COMPANY_NAME"];
                        $row["PHONE_NO"] = $com["PHONE_NO"];
                        $row["ADDRESS"] = $com["ADDRESS"];
                        $row["CITY"] = $com["CITY"];
                        $row["STATE"] = $com["STATE"];
                        $row["REGISTER_ON"] = $com["REGISTER_ON"];
                        $row["VALID_TILL"] = $com["VALID_TILL"];
                        $row["LAST_ACTIVE"] = $com["LAST_ACTIVE"];
                    } else {
                        $row["COMPANY_NAME"] = "";
                        $row["PHONE_NO"] = "";
                        $row["ADDRESS"] = "";
                        $row["CITY"] = "";
                        $row["STATE"] = "";
                        $row["REGISTER_ON"] = 0;
                        $row["VALID_TILL"] = 0;
                        $row["LAST_ACTIVE"] = 0;
                    }
                    array_push($response["RS"], $row);
                }
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
        echo json_encode($response);
    }

    public function db_issue_by($id) {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if (Session::is_login()) {
            $db = new DbCompanySave(Config::getServerDb());
            $up = $db->set_table("DB_DETAILS")->set_columns(["ISSUE_BY" => Dates::get_current_millis(), "DB_VERSION" => DB_VERSION])->update(["ID" => $id]);

            if ($up > 0) {
                $response["SUCCESS"] = $up;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
        echo json_encode($response);
    }

    public function ready_issue($id) {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if (Session::is_login()) {
            $db = new DbCompanySave(Config::getServerDb());
            $up = $db->set_table("DB_DETAILS")->set_columns(["DB_VERSION" => DB_VERSION, "ISSUE_BY" => Dates::get_current_millis()])->update(["ID" => $id]);

            if ($up > 0) {
                $response["SUCCESS"] = $up;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
        echo json_encode($response);
    }

    public function admin_db_cleanup($id) {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $this->globaldb = Config::getGlobalDatabase();

        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getServerDb());
            $db_details = $db->select([" * "], "DB_DETAILS")->where(["ID" => $id])->fetchRow();

            if ($db_details) {
                $this->database = $db_details;

                try {
                    $dbHelper = new DbHelper($this->globaldb);
                    $tables = $dbHelper->getAllTableNames();
                    $crTable = 0;
                    foreach ($tables as $table) {
                        $db = new DbHelper($this->database);
                        $isTable = $db->isTable($table);
                        if ($isTable) {
                            $drop = $this->dropTable($table);
                            if ($drop) {
                                $resp = $this->createTable($table);
                                if ($resp) {
                                    $crTable += 1;
                                }
                            }
                        } else {
                            $resp = $this->createTable($table);
                            if ($resp) {
                                $crTable += 1;
                            }
                        }
                    }
                    if (count($tables) === $crTable) {
                        $response["SUCCESS"] = $crTable;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                    }
                } catch (Exception $e) {
                    echo "Error: " . $e->getMessage();
                }
            }
        } else {
            header("Location: /user/signin");
            exit();
        }

        echo json_encode($response);
    }

    private function dropTable($table) {
        $result = FALSE;
        $db = new DbHelper($this->database);
        $result = $db->dropTable($table);
        return $result;
    }

    private function createTable($table) {
        $result = FALSE;
        $columns = $this->fetch_columns_global($table);
        if (count($columns) > 0) {
            $db = new DbHelper($this->database);
            $result = $db->create_table($table, $columns);
        }
        return $result;
    }

    public function create_view_table($id) {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $this->globaldb = Config::getGlobalDatabase();

        $db = new DbCompanyLoader(Config::getServerDb());
        $db_details = $db->select([" * "], "DB_DETAILS")->where(["ID" => $id])->fetchRow();

        if ($db_details) {
            $this->database = $db_details;
            try {
                $dbHelper = new DbHelper($this->globaldb);
                $views = $dbHelper->getAllViews();
                $crViews = 0;
                foreach ($views as $view) {
                    $constantName = "CR_" . strtoupper($view);
                    if (defined("tableName::$constantName")) {
                        $db = new DbHelper($this->database);
                        $resp = $db->create_view($view, constant("tableName::$constantName"));
                        if ($resp) {
                            $crViews += 1;
                        }
                    }
                }
                if ($crViews > 0) {
                    $response["SUCCESS"] = $crViews;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            } catch (Exception $e) {
                echo "Error: " . $e->getMessage();
            }
        }
        echo json_encode($response);
    }

    public function create_default_data($id) {
        Session::apiHeader();
        $this->userId = 0;
        if (class_exists("Session") && method_exists("Session", "is_login")
                && Session::is_login() && method_exists("Session", "getUserId")) {
            $sessionUserId = intval(Session::getUserId());
            if ($sessionUserId > 0) {
                $this->userId = $sessionUserId;
            }
        }
        if ($this->userId <= 0 && class_exists("OpenAuth") && method_exists("OpenAuth", "getUid")) {
            $authUserId = intval(OpenAuth::getUid());
            if ($authUserId > 0) {
                $this->userId = $authUserId;
            }
        }
        if ($this->userId <= 0) {
            $this->userId = 1;
        }
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["SYNCED_TABLES"] = array();

        $db = new DbCompanyLoader(Config::getServerDb());
        $db_details = $db->select([" * "], "DB_DETAILS")->where(["ID" => $id])->fetchRow();

        if ($db_details) {
            $this->database = $db_details;
            $this->globaldb = Config::getGlobalDatabase();
            $this->serverdb = Config::getServerDb();
            try {
                $totalSynced = 0;
                $syncResults = array();

                // Sync all master data tables
                $syncMethods = array(
                    'COMPANY_SETTINGS' => 'sync_company_settings_data_internal',
                    'COUNTER_POS' => 'sync_counter_pos_data_internal',
                    'INDUSTRY_CONFIG' => 'sync_industry_config_data_internal',
                    'INVENTORY_BRANDS' => 'sync_inventory_brands_data_internal',
                    'INVENTORY_CATEGORY' => 'sync_inventory_category_data_internal',
                    'INVENTORY_GODOWN' => 'sync_inventory_godown_data_internal',
                    'INVENTORY_TYPES' => 'sync_inventory_types_data_internal',
                    'INVENTORY_UNITS' => 'sync_inventory_units_data_internal',
                    'INV_VOUCHER_TYPES' => 'sync_inv_voucher_types_data_internal',
                    'LANGUAGES' => 'sync_languages_data_internal',
                    'LEDGER_GROUP' => 'sync_ledger_group_data_internal',
                    'LEDGER_MASTER' => 'sync_ledger_master_data_internal',
                    'MODULES' => 'sync_modules_data_internal',
                    'PLACE_LIST' => 'sync_palce_list_data_internal',
                    'REPORT_CONFIG' => 'sync_report_config_data_internal',
                    'STATUTORY_MASTER' => 'sync_statutory_master_data_internal',
                    'TYPE_LIST' => 'sync_type_list_data_internal',
                    'USER_SETTINGS' => 'sync_user_settings_data_internal',
                    'WINDOW_CONFIG' => 'sync_window_config_data_internal',
                    'INVOICE_CONFIG' => 'sync_invoice_config_data_internal',
                    'INVOICE_SETTINGS' => 'sync_invoice_settings_data_internal',
                    'SYSTEM_SETTINGS' => 'sync_system_settings_data_internal'
                );

                foreach ($syncMethods as $tableName => $methodName) {
                    try {
                        $syncResult = $this->$methodName();
                        $syncResults[$tableName] = $syncResult;
                        $totalSynced += $syncResult;
                    } catch (Exception $e) {
                        $syncResults[$tableName] = 0;
                        error_log("Error syncing $tableName: " . $e->getMessage());
                    }
                }

                if ($totalSynced > 0) {
                    $response["SUCCESS"] = $totalSynced;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["SYNCED_TABLES"] = $syncResults;
                } else {
                    $response["MASSAGE"] = "NO_DATA_TO_SYNC";
                }
            } catch (Exception $e) {
                $response["MASSAGE"] = "ERROR: " . $e->getMessage();
            }
        } else {
            $response["MASSAGE"] = "DATABASE_DETAILS_NOT_FOUND";
        }
        echo json_encode($response);
    }

// Internal sync methods (simplified versions of existing methods)

    private function sync_company_settings_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "COMPANY_SETTINGS")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select(["ID"], "COMPANY_SETTINGS")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("COMPANY_SETTINGS")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_counter_pos_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "COUNTER_POS")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select(["ID"], "COUNTER_POS")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("COUNTER_POS")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_industry_config_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INDUSTRY_CONFIG")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "INDUSTRY_CONFIG")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("INDUSTRY_CONFIG")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_inventory_brands_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVENTORY_BRANDS")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "INVENTORY_BRANDS")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("INVENTORY_BRANDS")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_inventory_category_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVENTORY_CATEGORY")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "INVENTORY_CATEGORY")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("INVENTORY_CATEGORY")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_inventory_godown_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVENTORY_GODOWN")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "INVENTORY_GODOWN")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("INVENTORY_GODOWN")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_inventory_types_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVENTORY_TYPES")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "INVENTORY_TYPES")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("INVENTORY_TYPES")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_inventory_units_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVENTORY_UNITS")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "INVENTORY_UNITS")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("INVENTORY_UNITS")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_inv_voucher_types_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INV_VOUCHER_TYPES")->where(["IS_ACTIVE" => 1])->fetchAll();
        $ledger_db = new DbCompanyLoader($this->database);
        $ledger_list = $ledger_db->select([" * "], tableName::T_LEDGER_MASTER)->where(["IS_ACTIVE" => 1])->fetchAll();

        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "INV_VOUCHER_TYPES")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                $row["PARTY_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["PARTY_LEDGER_UUID"]);
                $row["AC_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["AC_LEDGER_UUID"]);
                $row["CASH_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["CASH_LEDGER_UUID"]);
                $row["BANK_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["BANK_LEDGER_UUID"]);
                $row["GIFT_CARD_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["GIFT_CARD_LEDGER_UUID"]);
                $row["VAT_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["VAT_LEDGER_UUID"]);
                $row["GST_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["GST_LEDGER_UUID"]);
                $row["CESS_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["CESS_LEDGER_UUID"]);
                $row["ADV_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["ADV_LEDGER_UUID"]);
                $row["TPF_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["TPF_LEDGER_UUID"]);
                $row["TCS_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["TCS_LEDGER_UUID"]);
                $row["COUNCIL_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["COUNCIL_LEDGER_UUID"]);
                $row["REBATE_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["REBATE_LEDGER_UUID"]);
                $row["EXTRA_CHARGE_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["EXTRA_CHARGE_LEDGER_UUID"]);
                $row["DELIVERY_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["DELIVERY_LEDGER_UUID"]);
                $row["ADJUSTMENT_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["ADJUSTMENT_LEDGER_UUID"]);
                $row["ROUND_OFF_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["ROUND_OFF_LEDGER_UUID"]);
                $row["DISCOUNT_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["DISCOUNT_LEDGER_UUID"]);

                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("INV_VOUCHER_TYPES")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_languages_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "LANGUAGES")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "LANGUAGES")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("LANGUAGES")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_ledger_group_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "LEDGER_GROUP")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "LEDGER_GROUP")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("LEDGER_GROUP")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_ledger_master_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "LEDGER_MASTER")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "LEDGER_MASTER")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("LEDGER_MASTER")->set_columns($row)->insert();
                if ($save > 0) {
                    $this->auto_opening_add($save);
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_modules_data_internal() {
        Module::sync_modules($this->database, $this->userId);
        $db1 = new DbCompanyLoader($this->database);
        $rows = $db1->select([" * "], "MODULES")->where(["IS_ACTIVE" => 1])->fetchAll();
        return is_array($rows) ? count($rows) : 0;
    }

    private function sync_palce_list_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "PLACE_LIST")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "PLACE_LIST")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("PLACE_LIST")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_report_config_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "REPORT_CONFIG")->where(["IS_ACTIVE" => 1])->fetchAll();
        if (count($rows) > 0 && isset($this->database["COMPANY_ID"]) && $this->database["COMPANY_ID"] > 0) {
            $db1 = new DbCompanyLoader($this->serverdb);
            $users = $db1->select([" * "], "SOFT_USERS")
                    ->filter(" COMPANY_ID = ? AND IS_ACTIVE = ? ", [$this->database["COMPANY_ID"], "Y"])
                    ->fetchAll();
            foreach ($users as $user) {
                foreach ($rows as $row) {
                    $db3 = new DbCompanyLoader($this->database);
                    $data = $db3->select([" * "], "REPORT_CONFIG")
                            ->filter(" USER_ID = ? AND REPORT_ID = ? ", [$user["CONTACT_ID"], $row["REPORT_ID"]])
                            ->fetchRow();
                    if (!$data) {
                        unset($row["ID"]);
                        unset($row["UUID"]);
                        $row["USER_ID"] = $user["CONTACT_ID"];
                        $db_save = new DbCompanySave($this->database);
                        $save = $db_save->set_table("REPORT_CONFIG")->set_columns($row)->insert();
                        if ($save > 0) {
                            $inserted_count++;
                        }
                    }
                }
            }
        }
        return $inserted_count;
    }

    private function sync_statutory_master_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "STATUTORY_MASTER")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "STATUTORY_MASTER")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("STATUTORY_MASTER")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_type_list_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "TYPE_LIST")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "TYPE_LIST")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("TYPE_LIST")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_user_settings_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "USER_SETTINGS")->where(["IS_ACTIVE" => 1])->fetchAll();
        if (count($rows) > 0 && isset($this->database["COMPANY_ID"]) && $this->database["COMPANY_ID"] > 0) {
            $db1 = new DbCompanyLoader($this->serverdb);
            $users = $db1->select([" * "], "SOFT_USERS")
                    ->filter(" COMPANY_ID = ? AND IS_ACTIVE = ? ", [$this->database["COMPANY_ID"], "Y"])
                    ->fetchAll();
            foreach ($users as $user) {
                foreach ($rows as $row) {
                    $db3 = new DbCompanyLoader($this->database);
                    $data = $db3->select([" * "], "USER_SETTINGS")
                            ->filter(" USER_ID = ? AND CODE = ? ", [$user["CONTACT_ID"], $row["CODE"]])
                            ->fetchRow();
                    if (!$data) {
                        unset($row["ID"]);
                        unset($row["UUID"]);
                        $row["USER_ID"] = $user["CONTACT_ID"];
                        $db_save = new DbCompanySave($this->database);
                        $save = $db_save->set_table("USER_SETTINGS")->set_columns($row)->insert();
                        if ($save > 0) {
                            $inserted_count++;
                        }
                    }
                }
            }
        }
        return $inserted_count;
    }

    private function sync_window_config_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "WINDOW_CONFIG")->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "WINDOW_CONFIG")
                    ->filter(" UUID = ? ", [$row["UUID"]])
                    ->fetchRow();
            if ($data) {
                $update_array = array();
                $update_array["DEVICE"] = $row["DEVICE"];
                $update_array["IMAGE"] = $row["IMAGE"];
                $update_array["IMAGES"] = $row["IMAGES"];
                $update_array["CODE"] = $row["CODE"];
                $update_array["NAME"] = $row["NAME"];
                $update_array["PAGE"] = $row["PAGE"];
                $update_array["DESCRIPTION"] = $row["DESCRIPTION"];
                $update_array["IS_RTL"] = $row["IS_RTL"];

                $db_update = new DbCompanySave($this->database);
                $update = $db_update->set_table("WINDOW_CONFIG")->set_columns($update_array)->update(["ID" => $data["ID"]]);

                if ($update > 0) {
                    $inserted_count++;
                }
            } else {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("WINDOW_CONFIG")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_invoice_config_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVOICE_CONFIG")->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "INVOICE_CONFIG")
                    ->filter(" UUID = ? ", [$row["UUID"]])
                    ->fetchRow();
            if ($data) {
                $update_array = array();
                $update_array["SIZE"] = $row["SIZE"];
                $update_array["IMAGE"] = $row["IMAGE"];
                $update_array["IMAGES"] = $row["IMAGES"];
                $update_array["CODE"] = $row["CODE"];
                $update_array["MODULE"] = $row["MODULE"];
                $update_array["NAME"] = $row["NAME"];
                $update_array["PAGE"] = $row["PAGE"];
                $update_array["DESCRIPTION"] = $row["DESCRIPTION"];
                $update_array["IS_RTL"] = $row["IS_RTL"];

                $db_update = new DbCompanySave($this->database);
                $update = $db_update->set_table("INVOICE_CONFIG")->set_columns($update_array)->update(["ID" => $data["ID"]]);

                if ($update > 0) {
                    $inserted_count++;
                }
            } else {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("INVOICE_CONFIG")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_invoice_settings_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVOICE_SETTINGS")->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "INVOICE_SETTINGS")
                    ->filter(" UUID = ? ", [$row["UUID"]])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("INVOICE_SETTINGS")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

    private function sync_system_settings_data_internal() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "SYSTEM_SETTINGS")->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select([" * "], "SYSTEM_SETTINGS")
                    ->filter(" UUID = ? ", [$row["UUID"]])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table("SYSTEM_SETTINGS")->set_columns($row)->insert();
                if ($save > 0) {
                    $inserted_count++;
                }
            }
        }
        return $inserted_count;
    }

// Helper method for finding ledger IDs by UUID
    private function findLedgerById($ledgerList, $value) {
        foreach ($ledgerList as $item) {
            if ($item['UUID'] === $value) {
                return $item['ID'];
            }
        }
        return 0; // Return 0 if no match is found
    }

// Helper method for auto opening add (used in ledger master sync)
    private function auto_opening_add($id) {
        $arr = array();
        $arr["MASTER_ID"] = $id;
        $arr["MODULE_TYPE"] = "LEDGER OPENING";
        $arr["MODULE_ID"] = $id;
        $arr["LEDGER_ID_AC"] = $id;
        $arr["LONGDATE"] = 0;
        $arr["VOUCHER_GROUP"] = 1;
        $arr["VCH_TYPE"] = "OPP. BALANCE";
        $arr["VCH_NO"] = $id;
        $arr["PARTICULARS"] = "OPENING BALANCE";
        $arr["DEBIT"] = 0.00;
        $arr["CREDIT"] = 0.00;
        $arr["CRDR"] = "CR";
        $arr["BALANCE"] = 0.00;

        $db = new DbCompanySave($this->database);
        $db->set_table("INV_VOUCHER_ITEM")->set_columns($arr)->insert();
    }

    private function fetch_columns_global($table) {
        $result = array();
        try {
            $dbHelper = new DbHelper($this->globaldb);
            $columns = $dbHelper->getColumns($table);
            if (count($columns) > 0) {
                $result = $columns;
            }
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage();
        }
        return $result;
    }

    private function insert_default_data($table, $datas) {
        $result = 0;
        foreach ($datas as $data) {
            $db = new DbCompanySave($this->database);
            $sv = $db->set_table($table)->set_columns($data)->insert();
            if ($sv > 0) {
                $result += 1;
            }
        }
        return $result;
    }

    public function create_database() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $columns = filter_input_array(INPUT_POST);
        $id = $columns["ID"];
        unset($columns["ID"]);
        if ($id == 0) {
            $columns["APP_NAME"] = Config::APP_NAME;
            $db = new DbCompanySave(Config::getServerDb());
            $sv = $db->set_table(tableName::SV_T_DB_DETAILS)->set_columns($columns)->insert();
            if ($sv > 0) {
                $response["SUCCESS"] = $sv;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $db = new DbCompanySave(Config::getServerDb());
            $up = $db->set_table(tableName::SV_T_DB_DETAILS)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        }
        echo json_encode($response);
    }

    public function assign_database_company() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        try {
            $company_id = filter_input(INPUT_POST, "COMPANY_ID");
            $id = filter_input(INPUT_POST, "AS_DB_ID");

            $db = new DbCompanyLoader(Config::getServerDb());
            $database = $db->select([" * "], tableName::SV_T_DB_DETAILS)->where(["ID" => $id])->fetchRow();

            if (!$database) {
                throw new Exception("Database details not found.");
            }

            $comp_array = array();
            $comp_array["IS_DATABASE"] = 1;
            $comp_array["HOST_NAME"] = $database["HOST_NAME"];
            $comp_array["DATABASE_NAME"] = $database["DATABASE_NAME"];
            $comp_array["DB_USER_NAME"] = $database["DB_USER_NAME"];
            $comp_array["DB_PASSWORD"] = $database["DB_PASSWORD"];
            $comp_array["FISCAL_YEAR"] = $database["FISCAL_YEAR"];
            $comp_array["DB_VERSION"] = $database["DB_VERSION"];

            $db2 = new DbCompanySave(Config::getServerDb());
            $up = $db2->set_table(tableName::SV_T_COMPANY)->set_columns($comp_array)->update(["ID" => $company_id]);

            if ($up > 0) {
                $db_array = array();
                $db_array["IS_DATABASE"] = Dates::get_current_millis();
                $db_array["COMPANY_ID"] = $company_id;
                $db_array["ISSUE_BY"] = Dates::get_current_millis();

                $db3 = new DbCompanySave(Config::getServerDb());
                $db_up = $db3->set_table(tableName::SV_T_DB_DETAILS)->set_columns($db_array)->update(["ID" => $id]);

                if ($db_up > 0) {
                    $response["SUCCESS"] = $db_up;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            }
        } catch (Exception $e) {
            $response["MASSAGE"] = "Error: " . $e->getMessage();
        }

        echo json_encode($response);
    }

    public function update_database_columns($id) {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $this->globaldb = Config::getGlobalDatabase();

        $db = new DbCompanyLoader(Config::getServerDb());
        $row = $db->select(["*"], tableName::SV_T_COMPANY)->where(["ID" => $id])->fetchRow();

        if ($row) {
            $this->database = array(
                "HOST_NAME" => $row["HOST_NAME"],
                "DB_USER_NAME" => $row["DB_USER_NAME"],
                "DB_PASSWORD" => $row["DB_PASSWORD"],
                "DATABASE_NAME" => $row["DATABASE_NAME"]
            );
            $db1 = new DbCompanyLoader($this->globaldb);
            $tables = $db1->select(["table_name"], "TABLE_COLUMNS")->groupBy("table_name")->fetchAll();
            foreach ($tables as $table) {
                $db2 = new DbCompanyLoader($this->globaldb);
                $global_columns = $db2->select(["column_name", "column_type", "is_nullable", "column_default", "column_key", "extra"], "TABLE_COLUMNS")->where(["table_name" => $table["table_name"]])->fetchAll();
                $local_columns = $this->fetch_columns_local($table["table_name"]);

                if (is_array($global_columns) && is_array($local_columns)) {
                    $global_column_names = array_column($global_columns, 'column_name');
                    $local_column_names = array_column($local_columns, 'column_name');

                    $missing_columns = array_diff($global_column_names, $local_column_names);

                    if (!empty($missing_columns)) {
                        echo "Missing columns in table {$table['table_name']}: " . implode(", ", $missing_columns) . "<br>";
                    } else {
                        echo "No missing columns in table {$table['table_name']}<br>";
                    }
                } else {
                    echo "Failed to fetch columns data for table {$table['table_name']}<br>";
                }
            }
            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "Column comparison complete.";
        }

        return $response;
    }

    private function fetch_columns_local($table_name) {
        $result = array();
        try {
            $dbHelper = new DbHelper($this->database);
            $columns = $dbHelper->getColumns($table_name);
            if (count($columns) > 0) {
                $result = $columns;
            }
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage();
        }
        return $result;
    }

    public function get_columns_global() {
        $this->globaldb = Config::getGlobalDatabase();
        $dbHelperGlobal = new DbHelper($this->globaldb);
        $tables = $dbHelperGlobal->getAllTableNames();
        foreach ($tables as $table) {
            if ($table === "TABLE_COLUMNS") {
                echo '<br/>';
                echo 'table name : ' . $table;
                echo '<br/>';
            } else {
                $dbHelper = new DbHelper($this->globaldb);
                $columns = $dbHelper->getColumns($table);
                foreach ($columns as $column) {
                    $column["table_name"] = $table;
                    $db = new DbCompanySave($this->globaldb);
                    $save = $db->set_table("TABLE_COLUMNS")->set_columns($column)->insert();
                    echo '<br/>';
                    echo 'table name : ' . $table;
                    echo 'Columns name : ' . $column["column_name"];
                    echo '<br/>';
                }
            }
        }
    }

    public function fetch_item_master() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getServerDb());
            $rows = $db->select([" * "], "TIPPLE_ITEM_TEMP")->filter("IS_ACTIVE = ?", [1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        }
        echo json_encode($response);
    }

    public function update_item_master() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if (Session::is_login()) {
            $data = filter_input_array(INPUT_POST);
            $id = $data["ID"];
            unset($data["ID"]);
            $db = new DbCompanySave(Config::getServerDb());
            $up = $db->set_table("TIPPLE_ITEM_TEMP")->set_columns($data)->update(["ID" => $id]);
            if ($up > 0) {
                $db1 = new DbCompanyLoader(Config::getServerDb());
                $row = $db1->select([" * "], "TIPPLE_ITEM_TEMP")->where(["ID" => $id])->fetchRow();

                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        }
        echo json_encode($response);
    }

    public function create_item_master() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if (Session::is_login()) {
            $data = filter_input_array(INPUT_POST);
            $db = new DbCompanyLoader(Config::getServerDb());

// Check if the item already exists and is active
            $row = $db->select([" * "], "TIPPLE_ITEM_TEMP")
                    ->filter("CODE = ? AND IS_ACTIVE = ?", [$data["CODE"], 1])
                    ->fetchRow();

            if ($row) {
                $response["SUCCESS"] = -1;
                $response["MASSAGE"] = "TXN_SUCCESS";
            } else {
// Fetch the maximum ID before inserting
                $maxRow = $db->select(["MAX(ID) AS max_id"], "TIPPLE_ITEM_TEMP")
                        ->fetchRow();
                $maxID = isset($maxRow['max_id']) ? $maxRow['max_id'] : 0;

// Set ID to maxID + 1
                $data['ID'] = $maxID + 1;
                $data['SUBUNIT'] = "BTL";
                $data['UNIT'] = "CASE";
                $data['STOCK'] = 0;

                $db1 = new DbCompanySave(Config::getServerDb());
                $in = $db1->set_table("TIPPLE_ITEM_TEMP")->set_columns($data)->insert();

                $response["SUCCESS"] = $data['ID'];
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        }

        echo json_encode($response);
    }

    public function delete_item_master($id) {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if (Session::is_login()) {
            $db = new DbCompanySave(Config::getServerDb());
            $up = $db->set_table("TIPPLE_ITEM_TEMP")->set_columns(["IS_ACTIVE" => 0])->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        }
        echo json_encode($response);
    }

    public function release_database() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if (Session::is_login()) {
            $arr = filter_input_array(INPUT_POST);
            $comp = array(
                "IS_DATABASE" => 0,
                "HOST_NAME" => "",
                "DATABASE_NAME" => "",
                "DB_USER_NAME" => "",
                "DB_PASSWORD" => "",
                "FISCAL_YEAR" => "",
                "DB_VERSION" => 0
            );
            $database = array(
                "DB_VERSION" => 0,
                "IS_DATABASE" => 0,
                "COMPANY_ID" => 0,
                "ISSUE_BY" => 0
            );
            $db = new DbCompanySave(Config::getServerDb());
            $com_up = $db->set_table(tableName::SV_T_COMPANY)->set_columns($comp)->update(["ID" => $arr["COMPANY_ID"]]);

            $db1 = new DbCompanySave(Config::getServerDb());
            $database_up = $db1->set_table(tableName::SV_T_DB_DETAILS)->set_columns($database)->update(["ID" => $arr["DATABASE_ID"]]);

            if ($com_up > 0 && $database_up > 0) {
                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        }
        echo json_encode($response);
    }

}
