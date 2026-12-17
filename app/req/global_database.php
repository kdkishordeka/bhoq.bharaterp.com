<?php

class global_database extends Controller {

    private $serverdb = NULL;
    private $globaldb = NULL;
    private $database = NULL;
    private $userId = 0;
    private $companyId = 0;

    public function index() {
        
    }

    public function cleanup_database() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            try {
                $db = new DbHelper($this->database);
                $tables = $db->getAllTableNames();
                $droppedTablesCount = 0;

                foreach ($tables as $table) {
                    if ($this->drop_table($table)) {
                        $droppedTablesCount++;
                    }
                }
                if (count($tables) === $droppedTablesCount) {
                    $response["SUCCESS"] = $droppedTablesCount;
                    $response["MESSAGE"] = "TXN_SUCCESS";
                }
            } catch (Exception $e) {
                $response["SUCCESS"] = -400;
                $response["MESSAGE"] = "CONNECTION LOST";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    private function drop_table($table) {
        $db = new DbHelper($this->database);
        return $db->dropTable($table);
    }

    public function get_table_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->globaldb = Config::getGlobalDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbHelper($this->globaldb);
            $rows = $db->getAllTableNames();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = $auth->getDatabase();
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function set_table($table_name) {
        try {
            Session::apiHeader();
            $auth = new OpenAuth();
            $isAuth = $auth->authCompany();
            $this->globaldb = Config::getGlobalDatabase();
            $this->database = $auth->getDatabase();

            $response = array();
            $response["SUCCESS"] = 0;
            $response["MESSAGE"] = "TXN_FAILED";

            if ($isAuth) {
                try {
                    $db = new DbHelper($this->database);
                    $isTable = $db->isTable($table_name);
                } catch (Exception $e) {
                    $response["SUCCESS"] = 0;
                    $response["MESSAGE"] = "DB_ERROR: " . $e->getMessage();
                    echo json_encode($response);
                    return;
                }

                if ($isTable) {
                    try {
                        $global_columns = $this->fetch_columns_global($table_name);
                        $local_columns = $this->fetch_columns_local($table_name);
                    } catch (Exception $e) {
                        $response["SUCCESS"] = 0;
                        $response["MESSAGE"] = "FETCH_COLUMNS_ERROR: " . $e->getMessage();
                        echo json_encode($response);
                        return;
                    }

                    if (is_array($global_columns) && is_array($local_columns)) {
                        $columnsAltered = false;
                        foreach ($global_columns as $global_column) {
                            $found = false;
                            foreach ($local_columns as $local_column) {
                                if ($global_column["column_name"] === $local_column["column_name"]) {
                                    $found = true;
                                    break;
                                }
                            }
                            if (!$found) {
                                try {
                                    $db_c = new DbHelper($this->database);
                                    $resp = $db_c->addMissingColumn($table_name, $global_column);
                                    if ($resp > 0) {
                                        $columnsAltered = true;
                                    }
                                } catch (Exception $e) {
                                    $response["SUCCESS"] = 0;
                                    $response["MESSAGE"] = "ADD_COLUMN_ERROR: " . $e->getMessage();
                                    echo json_encode($response);
                                    return;
                                }
                            }
                        }
                        if ($columnsAltered) {
                            $response["SUCCESS"] = 1;
                            $response["MESSAGE"] = "ALTER_COLUMNS_SUCCESS";
                        } else {
                            $response["SUCCESS"] = 0;
                            $response["MESSAGE"] = "NO_COLUMNS_ALTERED";
                        }
                    } else {
                        $response["SUCCESS"] = 0;
                        $response["MESSAGE"] = "COLUMN_ARRAY_NOT_FOUND";
                    }
                } else {
                    try {
                        $columns = $this->fetch_columns_global($table_name);
                    } catch (Exception $e) {
                        $response["SUCCESS"] = 0;
                        $response["MESSAGE"] = "FETCH_COLUMNS_ERROR: " . $e->getMessage();
                        echo json_encode($response);
                        return;
                    }

                    if (count($columns) > 0) {
                        try {
                            $db1 = new DbHelper($this->database);
                            $result = $db1->create_table($table_name, $columns);
                            if ($result) {
                                $response["SUCCESS"] = 1;
                                $response["MESSAGE"] = "CREATE_TABLE_SUCCESS";
                            } else {
                                $response["SUCCESS"] = 0;
                                $response["MESSAGE"] = "CREATE_TABLE_FAILED";
                            }
                        } catch (Exception $e) {
                            $response["SUCCESS"] = 0;
                            $response["MESSAGE"] = "CREATE_TABLE_ERROR: " . $e->getMessage();
                        }
                    } else {
                        $response["SUCCESS"] = 0;
                        $response["MESSAGE"] = "NO_COLUMNS_DEFINED_FOR_TABLE";
                    }
                }
            } else {
                $response["SUCCESS"] = -1;
                $response["MESSAGE"] = "UNAUTHORIZED";
            }
        } catch (Exception $e) {
            $response["SUCCESS"] = 0;
            $response["MESSAGE"] = "ERROR: " . $e->getMessage();
        }
        echo json_encode($response);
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

    public function get_view_table_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->globaldb = Config::getGlobalDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $dbHelper = new DbHelper($this->globaldb);
            $views = $dbHelper->getAllViews();
            if (count($views) > 0) {
                $response["SUCCESS"] = count($views);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $views;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function set_view_table($view_name) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            try {
                $constantName = "CR_" . strtoupper($view_name);
                if (defined("tableName::$constantName")) {
                    $db = new DbHelper($this->database);
                    $resp = $db->create_view($view_name, constant("tableName::$constantName"));
                    if ($resp) {
                        $response["SUCCESS"] = 1;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                    }
                }
            } catch (Exception $e) {
                $response["SUCCESS"] = 0;
                $response["MASSAGE"] = "TXN_FAILED";
                $response["ERROR"] = $e->getMessage();  // Add error message to response
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function set_default_data($table_name) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            try {
                $db = new DbCompanyLoader($this->database);
                $is_table_data = $db->select(["ID"], $table_name)->fetchAll();
                if (count($is_table_data) > 0) {
                    $response["SUCCESS"] = count($is_table_data);
                    $response["MASSAGE"] = "TXN_SUCCESS";
                } else {
                    $constantName = "DEFAULT_" . strtoupper($table_name);
                    if (defined("tableName::$constantName")) {
                        $resp = $this->insert_default_data($table_name, constant("tableName::$constantName"));
                        if ($resp > 0) {
                            $response["SUCCESS"] = $resp;
                            $response["MASSAGE"] = "TXN_SUCCESS";
                        }
                    }
                }
            } catch (Exception $e) {
                echo "Error: " . $e->getMessage();
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function create_view_table() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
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
                    } else {
                        $crViews += 1;
                    }
                }
                if (count($views) === $crViews) {
                    $response["SUCCESS"] = $crViews;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            } catch (Exception $e) {
                echo "Error: " . $e->getMessage();
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function create_default_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            try {
                $dbHelper = new DbHelper($this->database);
                $tables = $dbHelper->getAllTableNames();
                foreach ($tables as $table) {
                    $constantName = "DEFAULT_" . strtoupper($table);
                    if (defined("tableName::$constantName")) {
                        $resp = $this->insert_default_data($table, constant("tableName::$constantName"));
                        if ($resp > 0) {
                            $response["SUCCESS"] = $resp;
                            $response["MASSAGE"] = "TXN_SUCCESS";
                        }
                    }
                }
            } catch (Exception $e) {
                echo "Error: " . $e->getMessage();
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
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

    public function db_upgrade() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->globaldb = Config::getServerDb();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            try {
                $db = new DbCompanySave($this->globaldb);
                $up = $db->set_table(tableName::SV_T_COMPANY)->set_columns(["DB_VERSION" => DB_VERSION])->update(["ID" => $auth->getId()]);
                if ($up > 0) {
                    $response["SUCCESS"] = $up;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            } catch (Exception $e) {
                $response["SUCCESS"] = 0;
                $response["MASSAGE"] = "TXN_ERROR: " . $e->getMessage();
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function create_update_table() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();

        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            try {
                $db = new DbHelper($this->globaldb);
                $tables = $db->getAllTableNames();
                $create_table_count = 0;

                $db1 = new DbHelper($this->database);
                foreach ($tables as $table) {
                    if ($db1->isTable($table)) {
                        $create_table_count++;
                    } else if ($this->create_new_table($table)) {
                        $create_table_count++;
                    }
                }

                if (count($tables) === $create_table_count) {
                    $response["SUCCESS"] = $create_table_count;
                    $response["MESSAGE"] = "TXN_SUCCESS";
                }
            } catch (Exception $e) {
                $response["SUCCESS"] = -400;
                $response["MESSAGE"] = "Error: " . $e->getMessage();
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    private function create_new_table($table) {
        $columns = $this->fetch_columns_global($table);

        if (!empty($columns)) {
            $db = new DbHelper($this->database);
            return $db->create_table($table, $columns);
        }

        return false;
    }

    function upgrade_database_by_company() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();

        $this->companyId = $auth->getId();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->serverdb = Config::getServerDb();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            try {
                $db = new DbHelper($this->globaldb);
                $tables = $db->getAllTableNames();

                foreach ($tables as $table_name) {
                    $result = $this->table_create_update($table_name);
                    if (!$result) {
                        throw new Exception("Failed to create or update table: $table_name");
                    }
                }

                $db1 = new DbHelper($this->globaldb);
                $views = $db1->getAllViews();

                foreach ($views as $view_name) {
                    // Ensure the method is properly called as part of the class
                    $result = $this->view_table_create_update($view_name);
                    if (!$result) {
                        throw new Exception("Failed to create or update view: $view_name");
                    }
                }

                $this->default_data_create_update();
                // If all tables are processed successfully
                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Database upgrade completed successfully.";
            } catch (Exception $e) {
                $response["SUCCESS"] = -400;
                $response["MESSAGE"] = "Error: " . $e->getMessage();
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    private function table_create_update($table_name) {

        try {
            $db = new DbHelper($this->database);
            $isTable = $db->isTable($table_name);
        } catch (Exception $e) {
            return false;
        }

        if ($isTable) {
            try {
                $global_columns = $this->fetch_columns_global($table_name);
                $local_columns = $this->fetch_columns_local($table_name);

                if (is_array($global_columns) && is_array($local_columns)) {
                    foreach ($global_columns as $global_column) {
                        $found = false;
                        foreach ($local_columns as $local_column) {
                            if ($global_column["column_name"] === $local_column["column_name"]) {
                                $found = true;
                                break;
                            }
                        }
                        if (!$found) {
                            try {
                                $db_c = new DbHelper($this->database);
                                $resp = $db_c->addMissingColumn($table_name, $global_column);
                                if ($resp <= 0) {
                                    return false;
                                }
                            } catch (Exception $e) {
                                return false;
                            }
                        }
                    }
                }
                return true;
            } catch (Exception $e) {
                return false;
            }
        } else {
            try {
                $columns = $this->fetch_columns_global($table_name);

                if (is_array($columns) && count($columns) > 0) {
                    try {
                        $db1 = new DbHelper($this->database);
                        $result = $db1->create_table($table_name, $columns);
                        return $result ? true : false;
                    } catch (Exception $e) {
                        return false;
                    }
                } else {
                    return false;
                }
            } catch (Exception $e) {
                return false;
            }
        }
    }

    private function view_table_create_update($view_name) {
        try {
            $constantName = "CR_" . strtoupper($view_name);

            // Ensure the constant is dynamically resolved
            if (defined("tableName::$constantName")) {
                $viewDefinition = constant("tableName::$constantName");

                $db = new DbHelper($this->database);
                $resp = $db->create_view($view_name, $viewDefinition);

                // Return true if view creation is successful
                return $resp ? true : false;
            } else {
                // Constant not defined, return false
                return true;
            }
        } catch (Exception $e) {
            // Log the exception if needed
            return false;
        }
    }

    private function default_data_create_update() {
        $TABLE_ARRAY_LIST = tableName::DEFAULT_TABLE_LIST;

        foreach ($TABLE_ARRAY_LIST as $TABLE_NAME) {
            if ($TABLE_NAME === "LEDGER_MASTER") {
                $db = new DbCompanyLoader($this->globaldb);
                $rows = $db->select([" * "], $TABLE_NAME)->where(["IS_ACTIVE" => 1])->fetchAll();
                foreach ($rows as $row) {
                    $db1 = new DbCompanyLoader($this->database);
                    $data = $db1->select([" * "], $TABLE_NAME)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$data) {
                        unset($row["ID"]);
                        $db2 = new DbCompanySave($this->database);
                        $save = $db2->set_table($TABLE_NAME)->set_columns($row)->insert();
                        $this->auto_opening_add($save);
                    }
                }
            } elseif ($TABLE_NAME === "USER_SETTINGS") {
                $db = new DbCompanyLoader($this->serverdb);
                $rows = $db->select([" * "], tableName::SV_T_SOFT_USERS)->filter("( COMPANY_ID = ? AND IS_ACTIVE = ? )", [$this->companyId, "Y"])->fetchAll();
                foreach ($rows as $row) {
                    $db1 = new DbCompanyLoader($this->globaldb);
                    $datas = $db1->select([" * "], $TABLE_NAME)->where(["IS_ACTIVE" => 1])->fetchAll();
                    foreach ($datas as $data) {
                        $db2 = new DbCompanyLoader($this->database);
                        $resp = $db2->select([" * "], $TABLE_NAME)->filter("( UUID = ? AND USER_ID = ? ) AND IS_ACTIVE = ?", [$data["UUID"], $row["CONTACT_ID"], 1])->fetchRow();
                        if (!$resp) {
                            unset($data["ID"]);
                            $data["USER_ID"] = $row["CONTACT_ID"];
                            $db3 = new DbCompanySave($this->database);
                            $db3->set_table($TABLE_NAME)->set_columns($data)->insert();
                        }
                    }
                }
            } elseif ($TABLE_NAME === "REPORT_CONFIG") {
                $db = new DbCompanyLoader($this->serverdb);
                $rows = $db->select([" * "], tableName::SV_T_SOFT_USERS)->filter("( COMPANY_ID = ? AND IS_ACTIVE = ? )", [$this->companyId, "Y"])->fetchAll();
                foreach ($rows as $row) {
                    $db1 = new DbCompanyLoader($this->globaldb);
                    $datas = $db1->select([" * "], $TABLE_NAME)->where(["IS_ACTIVE" => 1])->fetchAll();
                    foreach ($datas as $data) {
                        $db2 = new DbCompanyLoader($this->database);
                        $resp = $db2->select([" * "], $TABLE_NAME)->filter("( UUID = ? AND USER_ID = ? ) AND IS_ACTIVE = ?", [$data["UUID"], $row["CONTACT_ID"], 1])->fetchRow();
                        if (!$resp) {
                            unset($data["ID"]);
                            $data["USER_ID"] = $row["CONTACT_ID"];
                            $db3 = new DbCompanySave($this->database);
                            $db3->set_table($TABLE_NAME)->set_columns($data)->insert();
                        }
                    }
                }
            } else {
                $db = new DbCompanyLoader($this->globaldb);
                $rows = $db->select([" * "], $TABLE_NAME)->where(["IS_ACTIVE" => 1])->fetchAll();
                foreach ($rows as $row) {
                    $db1 = new DbCompanyLoader($this->database);
                    $data = $db1->select([" * "], $TABLE_NAME)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$data) {
                        unset($row["ID"]);
                        $db2 = new DbCompanySave($this->database);
                        $save = $db2->set_table($TABLE_NAME)->set_columns($row)->insert();
                    }
                }
            }
        }
    }

    private function auto_opening_add($id) {
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(["ID"], tableName::INV_VOUCHER_ITEM)->where(["MASTER_ID" => $id, "MODULE_TYPE" => "LEDGER OPENING", "IS_ACTIVE" => 1])->fetchRow();
        if ($row) {
            return;
        }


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

    public function sync_company_settings_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "COMPANY_SETTINGS")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select(["ID"], "COMPANY_SETTINGS")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("COMPANY_SETTINGS")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_counter_pos_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "COUNTER_POS")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select(["ID"], "COUNTER_POS")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("COUNTER_POS")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_industry_config_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "INDUSTRY_CONFIG")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "INDUSTRY_CONFIG")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("INDUSTRY_CONFIG")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_inventory_brands_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "INVENTORY_BRANDS")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "INVENTORY_BRANDS")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("INVENTORY_BRANDS")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_inventory_category_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "INVENTORY_CATEGORY")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "INVENTORY_CATEGORY")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("INVENTORY_CATEGORY")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_inventory_godown_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "INVENTORY_GODOWN")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "INVENTORY_GODOWN")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("INVENTORY_GODOWN")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_inventory_types_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "INVENTORY_TYPES")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "INVENTORY_TYPES")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("INVENTORY_TYPES")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_inventory_units_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "INVENTORY_UNITS")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "INVENTORY_UNITS")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("INVENTORY_UNITS")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_inv_voucher_types_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "INV_VOUCHER_TYPES")->where(["IS_ACTIVE" => 1])->fetchAll();
            $ledger_db = new DbCompanyLoader($this->database);
            $ledger_list = $ledger_db->select([" * "], tableName::T_LEDGER_MASTER)->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "INV_VOUCHER_TYPES")
                        ->filter(" (UUID = ? OR CATEGORY_NAME = ?) AND IS_ACTIVE = ? ", [$row["UUID"], $row["CATEGORY_NAME"], 1])
                        ->fetchRow();
                if ($data) {
                    if (empty($data["UUID"]) || $data["UUID"] !== $row["UUID"]) {
                        $db_up = new DbCompanySave($this->database);
                        $db_up->set_table("INV_VOUCHER_TYPES")->set_columns(["UUID" => $row["UUID"]])->filter("ID = ?", [$data["ID"]])->update();
                    }
                    $inserted_count++;
                } else {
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
            if ($inserted_count > 0 || count($rows) === 0) {
                $response["SUCCESS"] = $inserted_count;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["COUNT"] = $inserted_count;
                $response["TOTAL"] = count($rows);
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    private function findLedgerById($ledgerList, $value) {
        foreach ($ledgerList as $item) {
            if ($item['UUID'] === $value) {
                return $item['ID'];
            }
        }
        return 0; // Return null if no match is found
    }

    public function sync_languages_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "LANGUAGES")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "LANGUAGES")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("LANGUAGES")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_ledger_group_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "LEDGER_GROUP")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "LEDGER_GROUP")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("LEDGER_GROUP")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_ledger_master_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "LEDGER_MASTER")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "LEDGER_MASTER")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $this->auto_opening_add($data["ID"]);
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("LEDGER_MASTER")->set_columns($row)->insert();
                    if ($save > 0) {
                        $this->auto_opening_add($save);
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_modules_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            Module::sync_modules($this->database, $this->userId);
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::MODULES)->where(["IS_ACTIVE" => 1])->fetchAll();
            $count = is_array($rows) ? count($rows) : 0;
            $response["SUCCESS"] = $count;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = is_array($rows) ? $rows : array();
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_palce_list_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "PLACE_LIST")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "PLACE_LIST")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("PLACE_LIST")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_report_config_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->serverdb = Config::getServerDb();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "REPORT_CONFIG")->where(["IS_ACTIVE" => 1])->fetchAll();
            if (count($rows) > 0) {
                $db1 = new DbCompanyLoader($this->serverdb);
                $users = $db1->select([" * "], "SOFT_USERS")
                        ->filter(" COMPANY_ID = ? AND IS_ACTIVE = ? ", [$this->companyId, "Y"])
                        ->fetchAll();
                foreach ($users as $user) {
                    foreach ($rows as $row) {
                        $db3 = new DbCompanyLoader($this->database);
                        $data = $db3->select([" * "], "REPORT_CONFIG")
                                ->filter(" USER_ID = ? AND REPORT_ID = ? ", [$user["CONTACT_ID"], $row["REPORT_ID"]])
                                ->fetchRow();
                        if ($data) {
                            $inserted_count++;
                        } else {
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
            if ($inserted_count > 0) {
                $response["SUCCESS"] = $inserted_count;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_statutory_master_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "STATUTORY_MASTER")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "STATUTORY_MASTER")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("STATUTORY_MASTER")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_type_list_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "TYPE_LIST")->where(["IS_ACTIVE" => 1])->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "TYPE_LIST")
                        ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("TYPE_LIST")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_user_settings_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->serverdb = Config::getServerDb();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "USER_SETTINGS")->where(["IS_ACTIVE" => 1])->fetchAll();
            if (count($rows) > 0) {
                foreach ($rows as $row) {
                    $db3 = new DbCompanyLoader($this->database);
                    $data = $db3->select([" * "], "USER_SETTINGS")
                            ->filter("CODE = ? ", [$row["CODE"]])
                            ->fetchRow();
                    if ($data) {
                        $inserted_count++;
                    } else {
                        unset($row["ID"]);
                        unset($row["UUID"]);
                        $db_save = new DbCompanySave($this->database);
                        $save = $db_save->set_table("USER_SETTINGS")->set_columns($row)->insert();
                        if ($save > 0) {
                            $inserted_count++;
                        }
                    }
                }
            }
            if ($inserted_count > 0) {
                $response["SUCCESS"] = $inserted_count;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_window_config_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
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
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_invoice_config_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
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
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_user_list_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader(Config::getServerDb());
            $rows = $db->select([" * "], tableName::SV_VIEW_CONTACTS_ALL)
                    ->where(["COMPANY_ID" => $this->companyId])
                    ->fetchAll();
            foreach ($rows as $row) {
                $columns = [];
                $columns["CONTACT_ID"] = $row["ID"];
                $columns["NAME"] = $row["NAME"];
                $columns["EMAIL"] = $row["EMAIL"];
                $columns["PHONE"] = $row["PHONE_NO"];
                $columns["ACCESS"] = $row["ACCESS"];

                $db1 = new DbCompanyLoader($this->database);
                $ckck = $db1->select([" ID "], tableName::T_USERS)
                        ->filter(" CONTACT_ID = ? AND IS_ACTIVE = ? ", [$row["ID"], 1])
                        ->fetchRow();
                if ($ckck) {
                    $inserted_count++;
                } else {
                    $db3 = new DbCompanySave($this->database);
                    $save = $db3->set_table(tableName::T_USERS)
                            ->set_columns($columns)
                            ->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_invoice_settings_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "INVOICE_SETTINGS")->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "INVOICE_SETTINGS")
                        ->filter(" UUID = ? ", [$row["UUID"]])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    unset($row["ID"]);
                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("INVOICE_SETTINGS")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_system_settings_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->globaldb = Config::getGlobalDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $inserted_count = 0;
            $db = new DbCompanyLoader($this->globaldb);
            $rows = $db->select([" * "], "SYSTEM_SETTINGS")->fetchAll();
            foreach ($rows as $row) {
                $db1 = new DbCompanyLoader($this->database);
                $data = $db1->select([" * "], "SYSTEM_SETTINGS")
                        ->filter(" UUID = ? ", [$row["UUID"]])
                        ->fetchRow();
                if ($data) {
                    $inserted_count++;
                } else {
                    if (isset($row["SYSTEM_SETTINGS_ID"])) {
                        unset($row["SYSTEM_SETTINGS_ID"]);
                    } else {
                        unset($row["ID"]);
                    }

                    $db_save = new DbCompanySave($this->database);
                    $save = $db_save->set_table("SYSTEM_SETTINGS")->set_columns($row)->insert();
                    if ($save > 0) {
                        $inserted_count++;
                    }
                }
            }
            if (count($rows) === $inserted_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
