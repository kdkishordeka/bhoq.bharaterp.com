<?php

class lang extends Controller {

    private $database = NULL;
    private $userId = 1;

    public function index() {

        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);
        echo 'index';
    }

    public function add_key() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $columns = filter_input_array(INPUT_POST);
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns["LANG_CODE"] = "en";
            $db = new DbCompanySave($this->database);
            $save = $db->set_table("TRANSLATIONS")->set_columns($columns)->insert();
            if ($save > 0) {
                $response["SUCCESS"] = $save;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function reconcile() {

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $db_load = new DbCompanyLoader($this->database);
            $english_keys = $db_load->select(["LANG_KEY, VALUE"], "TRANSLATIONS")->where(["LANG_CODE" => "en"])
                    ->fetchAll();


            $db_load1 = new DbCompanyLoader($this->database);
            $languages = $db_load1->select(["CODE"], "LANGUAGES")
                    ->filter("CODE <> ? ", ["en"])
                    ->fetchAll();



            $db_save = new DbCompanySave($this->database);

            foreach ($languages as $lang) {
                $lang_code = $lang["CODE"];
                foreach ($english_keys as $key_data) {
                    $key = $key_data["LANG_KEY"];
                    $value = $key_data["VALUE"];
                    $exists = $db_load->select(["ID"], "TRANSLATIONS")->where(["LANG_CODE" => $lang_code, "LANG_KEY" => $key])
                            ->fetchRow();
                    if (empty($exists)) {
                        $db_save->set_table("TRANSLATIONS")
                                ->set_columns(["LANG_CODE" => $lang_code, "LANG_KEY" => $key, "VALUE" => $value])
                                ->insert();
                    }
                }
            }
            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TXN_SUCCESS";
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function edit() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $columns = filter_input_array(INPUT_POST);
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns["UPDATE_ON"] = time();
            $columns["UPDATE_BY"] = Session::getUserId();
            $db = new DbCompanySave($this->database);
            $save = $db->set_table("TRANSLATIONS")
                    ->set_columns($columns)
                    ->update(["LANG_CODE" => $columns["LANG_CODE"], "LANG_KEY " => $columns["LANG_KEY"]]);
            if ($save > 0) {
                $response["SUCCESS"] = $save;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }
    
    public function create_j_file($code) {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if (!$isAuth) {
            return ["status" => "error", "message" => "Unauthorized access"];
        }

        // Enable error reporting (only for debugging)
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        // Load translation data
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(["LANG_KEY", "VALUE"], "TRANSLATIONS")
                ->where(["LANG_CODE" => $code])
                ->fetchAll();

        if (empty($rows)) {
            return ["status" => "error", "message" => "No translations found for code: $code"];
        }

        // Update the LANGUAGES table with the total count
        $columns = ["TOTAL" => count($rows)];
        $db_save = new DbCompanySave($this->database);
        $db_save->set_table("LANGUAGES")
                ->set_columns($columns)
                ->update(["CODE" => $code]);

        // Prepare translations for JSON
        $translations = [];
        foreach ($rows as $row) {
            $translations[$row["LANG_KEY"]] = $row["VALUE"];
        }

        $json_data = json_encode($translations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        // Ensure the 'lang' directory exists
        $langDir = 'lang';
        if (!is_dir($langDir)) {
            if (!mkdir($langDir, 0755, true)) {
                return ["status" => "error", "message" => "Failed to create 'lang' directory"];
            }
        }

        // Define the file path and attempt to write
        $file_path = $langDir . '/' . $code . '.json';
        if (file_put_contents($file_path, $json_data) !== false) {
            return [
                "status" => "success",
                "message" => "File created successfully",
                "file_path" => $file_path
            ];
        } else {
            return ["status" => "error", "message" => "Failed to write JSON file"];
        }
    }

    public function generate_json_files($code) {
        $this->database = Config::getDatabase();
        $this->create_filexx($code);
    }

    private function create_filexx($code) {
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(["LANG_KEY, VALUE"], "TRANSLATIONS")
                ->where(["LANG_CODE" => $code])
                ->fetchAll();

        if (!$rows) {
            return ["status" => "error", "message" => "No translations found for code: $code"];
        }

        $columns = ["TOTAL" => count($rows)];
        $db_save = new DbCompanySave($this->database);
        $save = $db_save->set_table("LANGUAGES")
                ->set_columns($columns)
                ->update(["CODE" => $code]);

        $translations = [];
        foreach ($rows as $row) {
            $translations[$row["LANG_KEY"]] = $row["VALUE"];
        }

        $json_data = json_encode($translations, JSON_PRETTY_PRINT);
        $file_path = 'lang/' . $code . '.json';

        if (file_put_contents($file_path, $json_data)) {
            return ["status" => "success", "message" => "File created successfully", "file_path" => $file_path];
        } else {
            return ["status" => "error", "message" => "Failed to create file"];
        }
    }

    public function lists() {

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "LANGUAGES")
                    ->fetchAll();


            $response["SUCCESS"] = count($rows);
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function create_lang() {


        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $columns = filter_input_array(INPUT_POST);
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $db = new DbCompanySave($this->database);
            if ($columns["ID"] > 0) {
                $columns["UPDATED_ON"] = time();
                $columns["UPDATED_BY"] = Session::getUserId();
                $save = $db->set_table("LANGUAGES")->set_columns($columns)->update(["ID" => $columns["ID"]]);
            } else {
                $columns["CREATE_ON"] = time();
                $columns["CREATE_BY"] = Session::getUserId();
                $save = $db->set_table("LANGUAGES")->set_columns($columns)->insert();
            }
            if ($save > 0) {
                $response["SUCCESS"] = $save;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function update_language($code) {


        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $columns = filter_input_array(INPUT_POST);
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {

            foreach ($columns as $lang_key => $value) {
                $db_save = new DbCompanySave($this->database);
                $db_save->set_table("TRANSLATIONS")
                        ->set_columns(["VALUE" => $value])
                        ->update(["LANG_CODE" => $code, "LANG_KEY" => $lang_key]);
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function setlanguage($id) {
        $jsonFile = 'lang/' . $id . '.json';

        $jsonData = file_get_contents($jsonFile);
        if ($jsonData === false) {
            die('Error reading JSON file');
        }

        $arrayData = json_decode($jsonData, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            die('Error decoding JSON data: ' . json_last_error_msg());
        }

        Session::setSession(Session::LANGUAGE, $arrayData);

        echo json_encode($arrayData);
    }
    
    public function create_language_file() {
        $code = "en"; // You can make this dynamic
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if (!$isAuth) {
            return ["status" => "error", "message" => "Unauthorized access"];
        }

        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(["LANG_KEY, VALUE"], "TRANSLATIONS")
                ->where(["LANG_CODE" => $code])
                ->fetchAll();

        if (!$rows) {
            return ["status" => "error", "message" => "No translations found for code: $code"];
        }

        // Generate PHP file content
        $php_content = "<?php\n";
        $php_content .= "class Language {\n\n";
        $php_content .= "    public static function getName(\$key) {\n";
        $php_content .= "        Session::init();\n";
        $php_content .= "        \$access = Session::getArr(Session::LANGUAGE)[\$key] ?? '';\n";
        $php_content .= "        return \$access;\n";
        $php_content .= "    }\n\n";

        // Generate constants with LANG_KEY as constant name & value
        foreach ($rows as $row) {
            $key = preg_replace('/[^A-Za-z0-9_]/', '_', $row["LANG_KEY"]); // sanitize key
            $php_content .= "    const {$key} = \"{$row["LANG_KEY"]}\";\n";
        }

        $php_content .= "}\n";
        $php_content .= "?>\n";

        // Ensure directory exists
        $langDir = "lang";
        if (!is_dir($langDir)) {
            mkdir($langDir, 0755, true);
        }

        // Save to lang/Language.php
        $file_path = "{$langDir}/Language.php";
        if (file_put_contents($file_path, $php_content) !== false) {
            return ["status" => "success", "message" => "PHP Language class created successfully", "file_path" => $file_path];
        } else {
            return ["status" => "error", "message" => "Failed to create Language.php"];
        }
    }

}
