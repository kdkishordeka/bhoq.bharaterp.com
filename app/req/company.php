<?php

class company extends Controller {

    private $database = null;
    private $userId = 0;
    private $source_database = null;
    private $isLedgerOpening = "YES";

    public function index() {
        
    }

    public function load_company_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authUser();
        $user_id = $auth->getId();
        $this->database = Config::getServerDb();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["CONTENTS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::SV_VIEW_SOFT_USERS)->filter("CONTACT_ID = ?", [$user_id])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["CONTENTS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function get_company_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authUser();
        $this->userId = $auth->getId();
        $this->database = Config::getServerDb();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["CONTENTS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select(["COMPANY_ID AS ID", "COM_UUID AS UUID", "APP_NAME", "COMPANY_NAME", "TAG_LINE", "COM_EMAIL", "COM_PHONE_NO", "ADDRESS", "CITY", "STATE", "ZIP", "REGISTER_ON", "VALID_TILL", "IS_DATABASE"], tableName::SV_VIEW_SOFT_USERS)
                    ->filter(" CONTACT_ID = ? AND APP_NAME = ? ", [$this->userId, Config::APP_NAME])
                    ->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["CONTENTS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function registration() {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["CONTENTS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->authUser();
        $this->userId = $auth->getId();
        $this->database = Config::getServerDb();
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);

            $required_fields = ['COMPANY_NAME', 'PHONE_NO', 'EMAIL', 'ADDRESS', 'CITY', 'STATE', 'COUNTRY', 'ZIP'];
            foreach ($required_fields as $field) {
                if (!isset($arr[$field]) || trim($arr[$field]) === "") {
                    $response["SUCCESS"] = 0;
                    $response["MASSAGE"] = $field . " IS REQUIRED";
                    echo json_encode($response);
                    return;
                }
            }

            $arr["REGISTER_ON"] = Dates::get_current_millis();
            $arr["VALID_TILL"] = Dates::get_current_millis() + Dates::$seven_day_millis;

            $database = $this->get_free_database();
            if ($database) {
                $arr["IS_DATABASE"] = $database["ID"];
                $arr["HOST_NAME"] = $database["HOST_NAME"];
                $arr["DATABASE_NAME"] = $database["DATABASE_NAME"];
                $arr["DB_USER_NAME"] = $database["DB_USER_NAME"];
                $arr["DB_PASSWORD"] = $database["DB_PASSWORD"];
                $arr["FISCAL_YEAR"] = $database["FISCAL_YEAR"];
                $arr["DB_VERSION"] = $database["DB_VERSION"];
            }
            $db = new DbCompanySave($this->database);
            $save = $db->set_table(tableName::SV_T_COMPANY)->set_columns($arr)->insert();
            if ($save > 0) {
                $soft_user = array(
                    "CONTACT_ID" => $this->userId,
                    "COMPANY_ID" => $save,
                    "ACCESS" => "ADMIN",
                    "CREATE_ON" => Dates::get_current_millis(),
                    "CREATE_BY" => $this->userId,
                );
                $db1 = new DbCompanySave($this->database);
                $sf = $db1->set_table(tableName::SV_T_SOFT_USERS)->set_columns($soft_user)->insert();
                if ($sf > 0) {
                    $db11 = new DbCompanyLoader($this->database);
                    $company = $db11->select([" * "], tableName::SV_T_COMPANY)->where(["ID" => $save])->fetchRow();
                    $company = $this->ganerat_jwt($company);

                    if ($database && isset($database["ID"])) {
                        $db22 = new DbCompanySave($this->database);
                        $db22->set_table(tableName::SV_T_DB_DETAILS)
                                ->set_columns([
                                    "IS_DATABASE" => Dates::get_current_millis(),
                                    "COMPANY_ID" => $save
                                ])
                                ->update(["ID" => $database["ID"]]);
                    }

                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["CONTENTS"] = $company;
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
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

    public function quick_update() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $company_id = $auth->getId();

        $this->database = Config::getServerDb();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["CONTENTS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $db = new DbCompanySave($this->database);
            $update = $db->set_table(tableName::SV_T_COMPANY)->set_columns([$arr["key"] => $arr["value"]])->update(["ID" => $company_id]);
            if ($update > 0) {
                $db1 = new DbCompanyLoader($this->database);
                $company = $db1->select(["COMPANY_ID AS ID", "COM_UUID AS UUID", "ACCESS", "APP_NAME", "COMPANY_NAME", "TAG_LINE", "COM_EMAIL AS EMAIL", "COM_PHONE_NO AS PHONE_NO", "ADDRESS", "LANDMARK", "CITY", "STATE", "COUNTRY", "ZIP", "CURRENT_FYEAR", "REGISTER_ON", "VALID_TILL", "OWNER_NAME", "OWNER_PHONE", "IS_DATABASE", "HOST_NAME", "DATABASE_NAME", "DB_USER_NAME", "DB_PASSWORD", "DB_VERSION", "COM_AUTH_KEY AS AUTH_KEY", "COM_APP_KEY AS APP_KEY", "DEVEOPER_MODE", "FISCAL_YEAR", "INDUSTRY_TYPE"], tableName::SV_VIEW_SOFT_USERS)
                        ->filter("CONTACT_ID = ? AND COMPANY_ID = ?", [$auth->getUid(), $company_id])
                        ->fetchRow();
                if ($auth->getChannel() == "WEB") {
                    Session::init();
                    Session::setSession(Session::COMPANY_DETAIL, $company);
                } else {
                    $response["CONTENTS"] = $company;
                }
                $response["SUCCESS"] = $update;
                $response["MASSAGE"] = "TXN_UPDATED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function register_account_otp_send() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $this->database = Config::getServerDb();

        $arr = filter_input_array(INPUT_POST);
        $db = new DbCompanyLoader($this->database);

        $email_exists = $db->select([" ID "], tableName::SV_T_CONTACTS)->where(["EMAIL" => $arr["EMAIL"], "IS_ACTIVE" => "Y"])->fetchRow();
        if ($email_exists) {
            $response["SUCCESS"] = -2;
            $response["MASSAGE"] = "TXN_EMAIL_EXISTS";
            echo json_encode($response);
            return;
        }

        $phone_exists = $db->select([" ID "], tableName::SV_T_CONTACTS)->where(["PHONE_NO" => $arr["PHONE_NO"], "IS_ACTIVE" => "Y"])->fetchRow();
        if ($phone_exists) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "TXN_PHONE_EXISTS";
            echo json_encode($response);
            return;
        }
        $otp = $this->generateRandomOTP();

        $wp = new WhatsAppApi($arr["COUNTRY_CODE"]);
        $resp = $wp->send_otp($arr["PHONE_NO"], $otp)->execute();

//        if ($resp["statusCode"] === 200) {
        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "OTP has been sent successfully";
        $arr = array(
            "PHONE" => $arr["PHONE_NO"],
            "OTP" => $otp
        );
        Session::init();
        Session::setSession(Session::SIGNIN_OTP_STATUS, $arr);
//        }
        echo json_encode($response);
    }

    private function generateRandomOTP() {
        $otp = rand(100000, 999999);
        return $otp;
    }

    public function submit_user_register_form() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $this->database = Config::getServerDb();

        $arr = filter_input_array(INPUT_POST);
        $otp = implode("", $arr["OTP"]);
        unset($arr["OTP"]);

        Session::init();
        $status = Session::getArr(Session::SIGNIN_OTP_STATUS);

        if ($status) {
            if (intval($status["PHONE"]) === intval($arr["PHONE_NO"]) && intval($status["OTP"]) === intval($otp)) {
                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table(tableName::SV_T_CONTACTS)->set_columns($arr)->insert();
                if ($save > 0) {
                    $this->userLogIn($save);
                    $this->userSession($save);

                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            } else {
                $response["SUCCESS"] = -1;
                $response["MASSAGE"] = "TXN_OTP_INVALID";
            }
        }
        echo json_encode($response);
    }

    private function userLogIn($id) {
        $db = new DbCompanyLoader($this->database);
        $row = $db->select([" ID, APP_KEY, AUTH_KEY "], tableName::SV_T_CONTACTS)->where(["ID" => $id])->fetchRow();
        if ($row) {
            if ($row["APP_KEY"] == "" && $row["AUTH_KEY"] == "") {
                $auth = OpenAuth::generateSecretKey(12);
                $jwt = new JWT($auth);
                $headers = array('typ' => 'JWT', 'alg' => 'HS256');
                $payload = array(
                    "mid" => $row["ID"],
                    "iss" => site_link,
                    "iat" => time(),
                    'data' => $row
                );
                $gnrt = $jwt->generateJWT($headers, $payload);
                $db1 = new DbCompanySave($this->database);
                $db1->set_table(tableName::SV_T_CONTACTS)->set_columns(["APP_KEY" => $gnrt, "AUTH_KEY" => $auth])->update(["ID" => $id]);
            }
        }
    }

    private function userSession($id) {
        $db = new DbCompanyLoader($this->database);
        $row = $db->select([" ID, PARENT_TYPE, PARENT_ID, NAME, DESIGNATION, PHONE_NO, EMAIL, APP_KEY, IS_SELECTED, ON_SELECTED "], tableName::SV_T_CONTACTS)->where(["ID" => $id])->fetchRow();
        Session::setSession(Session::USER_DETAIL, $row);
    }

    public function load_industry_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["CONTENTS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($auth->getDatabase());
            $rows = $db->select([" * "], tableName::INDUSTRY_CONFIG)->where(["IS_ACTIVE" => 1])->fetchAll();
            if ($rows) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["CONTENTS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function update_industry() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $company_id = $auth->getId();
        $this->database = Config::getServerDb();
        $result = $auth->getResult();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["CONTENTS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::SV_T_COMPANY)->set_columns($arr)->update(["ID" => $company_id]);
            if ($up > 0) {
                $db = new DbCompanyLoader($auth->getDatabase());
                $industry = $db->select([" * "], tableName::INDUSTRY_CONFIG)->where(["PAGE" => $arr["INDUSTRY_TYPE"]])->fetchRow();

                if ($industry) {
                    $sv_comp = new DbCompanySave($auth->getDatabase());

                    // 1. FIX_MODULE_LIST -> STATUS = 1, IS_ACTIVE = 1
                    $fix_list = !empty($industry["FIX_MODULE_LIST"]) ? json_decode($industry["FIX_MODULE_LIST"], true) : [];
                    if (is_array($fix_list)) {
                        foreach ($fix_list as $uuid) {
                            $sv_comp->set_table(tableName::MODULES)->set_columns(["STATUS" => 1, "IS_ACTIVE" => 1])->update(["UUID" => $uuid]);
                        }
                    }

                    // 2. ADDITIONAL_MODULE_PREFARANCE & ADDITIONAL_MODULE_LIST -> STATUS = 0, IS_ACTIVE = 1
                    $add_pref = !empty($industry["ADDITIONAL_MODULE_PREFARANCE"]) ? json_decode($industry["ADDITIONAL_MODULE_PREFARANCE"], true) : [];
                    $add_list = !empty($industry["ADDITIONAL_MODULE_LIST"]) ? json_decode($industry["ADDITIONAL_MODULE_LIST"], true) : [];
                    $additional = array_unique(array_merge(is_array($add_pref) ? $add_pref : [], is_array($add_list) ? $add_list : []));
                    foreach ($additional as $uuid) {
                        $sv_comp->set_table(tableName::MODULES)->set_columns(["STATUS" => 0, "IS_ACTIVE" => 1])->update(["UUID" => $uuid]);
                    }

                    // 3. HIDE_MODULE_LIST & HIDE_MODULE_PREFARANCE -> STATUS = 0, IS_ACTIVE = 0
                    $hide_list = !empty($industry["HIDE_MODULE_LIST"]) ? json_decode($industry["HIDE_MODULE_LIST"], true) : [];
                    $hide_pref = !empty($industry["HIDE_MODULE_PREFARANCE"]) ? json_decode($industry["HIDE_MODULE_PREFARANCE"], true) : [];
                    $hidden = array_unique(array_merge(is_array($hide_list) ? $hide_list : [], is_array($hide_pref) ? $hide_pref : []));
                    foreach ($hidden as $uuid) {
                        $sv_comp->set_table(tableName::MODULES)->set_columns(["STATUS" => 0, "IS_ACTIVE" => 0])->update(["UUID" => $uuid]);
                    }
                }

                $response["SUCCESS"] = $company_id;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["CONTENTS"] = $result["UUID"];
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function change_database() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $company_id = $auth->getId();
        $this->database = Config::getServerDb();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select(["ID", "IS_DATABASE", "HOST_NAME", "DATABASE_NAME", "DB_USER_NAME", "DB_PASSWORD", "FISCAL_YEAR", "DB_VERSION"], tableName::SV_T_COMPANY)
                    ->where(["ID" => $company_id])
                    ->fetchRow();
            if (intval($row["IS_DATABASE"]) > 0) {
                $response["SUCCESS"] = -1;
                $response["MASSAGE"] = "TXN_DB_ALREADY_LIVE";
            } elseif ($row["HOST_NAME"] != "" && $row["DATABASE_NAME"] != "" && $row["DB_USER_NAME"] != "" && $row["DB_PASSWORD"] != "") {
                $response["SUCCESS"] = -2;
                $response["MASSAGE"] = "TXN_DB_ERROR";
            } else {
                $db1 = new DbCompanyLoader($this->database);
                $database = $db1->select([" * "], tableName::SV_T_DB_DETAILS)
                        ->filter("( IS_DATABASE = ? AND COMPANY_ID = ? ) AND ( APP_NAME = ? AND ISSUE_BY > ? ) AND IS_ACTIVE = ?", [0, 0, Config::APP_NAME, 0, 1])
                        ->fetchRow();

                $db_array = array();
                $db_array["IS_DATABASE"] = $database["ID"];
                $db_array["HOST_NAME"] = $database["HOST_NAME"];
                $db_array["DATABASE_NAME"] = $database["DATABASE_NAME"];
                $db_array["DB_USER_NAME"] = $database["DB_USER_NAME"];
                $db_array["DB_PASSWORD"] = $database["DB_PASSWORD"];
                $db_array["FISCAL_YEAR"] = $database["FISCAL_YEAR"];
                $db_array["DB_VERSION"] = $database["DB_VERSION"];

                $db2 = new DbCompanySave($this->database);
                $up = $db2->set_table(tableName::SV_T_COMPANY)->set_columns($db_array)->update(["ID" => $company_id]);
                if ($up > 0) {
                    $db_update = array();
                    $db_update["IS_DATABASE"] = Dates::get_current_millis();
                    $db_update["COMPANY_ID"] = $company_id;
                    $db_update["ISSUE_BY"] = Dates::get_current_millis();

                    $db3 = new DbCompanySave(Config::getServerDb());
                    $db3->set_table(tableName::SV_T_DB_DETAILS)->set_columns($db_update)->update(["ID" => $database["ID"]]);

                    $response["SUCCESS"] = $company_id;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function get_financial_year() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $company_id = $auth->getId();
        $this->database = Config::getServerDb();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::SV_T_COMPANY_FYEAR)->filter("COMPANY_ID = ? AND IS_ACTIVE = ?", [$company_id, 1])->fetchAll();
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

    public function submit_new_financial_year() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $company_id = $auth->getId();
        $this->database = Config::getServerDb();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);
            $db = new DbCompanySave($this->database);
            $load = new DbCompanyLoader($this->database);
            if ($id > 0) {
                
            } else {
                $database = $load->select(["ID"], tableName::SV_T_DB_DETAILS)
                        ->filter(" ( APP_NAME = ? AND COMPANY_ID = ? ) AND ( IS_DATABASE = ? AND ISSUE_BY > ? ) ", [Config::APP_NAME, 0, 0, 0])
                        ->fetchRow();
                if ($database) {
                    $arr["COMPANY_ID"] = $company_id;
                    $arr["DATABASE_ID"] = $database["ID"];
                    $save = $db->set_table(tableName::SV_T_COMPANY_FYEAR)->set_columns($arr)->insert();
                    if ($save) {
                        $db_up = new DbCompanySave($this->database);
                        $db_up->set_table(tableName::SV_T_DB_DETAILS)
                                ->set_columns(["IS_DATABASE" => Dates::get_current_millis(), "COMPANY_ID" => $company_id, "FISCAL_YEAR" => $arr["FYEAR_NAME"]])
                                ->update(["ID" => $arr["DATABASE_ID"]]);

                        $response["SUCCESS"] = $save;
                        $response["MASSAGE"] = "TXN_INSERTED";
                    }
                } else {
                    $response["SUCCESS"] = -2;
                    $response["MASSAGE"] = "DB NOT FOUND";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function change_financial_year() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $company_id = $auth->getId();
        $this->userId = $auth->getUid();
        $this->database = Config::getServerDb();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $db = new DbCompanyLoader($this->database);
            $database = $db->select([" * "], tableName::SV_T_DB_DETAILS)
                    ->filter("( ID = ? AND COMPANY_ID = ? )", [$arr["DATABASE_ID"], $company_id])
                    ->fetchRow();
            if ($database) {
                $db_array = array(
                    "IS_DATABASE" => $database["ID"],
                    "HOST_NAME" => $database["HOST_NAME"],
                    "DATABASE_NAME" => $database["DATABASE_NAME"],
                    "DB_USER_NAME" => $database["DB_USER_NAME"],
                    "DB_PASSWORD" => $database["DB_PASSWORD"],
                    "FISCAL_YEAR" => $database["FISCAL_YEAR"],
                    "DB_VERSION" => $database["DB_VERSION"]
                );
                $db1 = new DbCompanySave($this->database);
                $update = $db1->set_table(tableName::SV_T_COMPANY)->set_columns($db_array)->update(["ID" => $company_id]);
                if ($update > 0) {
                    $db2 = new DbCompanySave($this->database);
                    $db2->set_table(tableName::SV_T_COMPANY_FYEAR)->set_columns(["LAST_ACTIVE" => Dates::get_current_millis()])->update(["ID" => $arr["ID"]]);



                    $response["SUCCESS"] = $arr["ID"];
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            } else {
                $response["SUCCESS"] = -2;
                $response["MASSAGE"] = "DATABASE NOT FOUND";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function submit_marge_closing_form() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $company_id = $auth->getId();
        $server_db = Config::getServerDb();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $this->isLedgerOpening = ($arr["IS_LEDGER_OPENING"] == 1 || $arr["IS_LEDGER_OPENING"] == "YES") ? "YES" : "NO";

            $db = new DbCompanyLoader($server_db);
            $sl_db = $db->select([" * "], tableName::SV_T_COMPANY_FYEAR)->filter("ID = ? AND COMPANY_ID = ?", [$arr["SELECTED_FYEAR_ID"], $company_id])->fetchRow();

            $db1 = new DbCompanyLoader($server_db);
            $im_db = $db1->select([" * "], tableName::SV_T_COMPANY_FYEAR)->filter("ID = ? AND COMPANY_ID = ?", [$arr["IMPORT_DATA_FORM"], $company_id])->fetchRow();

            if ($sl_db && $im_db) {
                $db2 = new DbCompanyLoader($server_db);
                $this->database = $db2->select([" * "], tableName::SV_T_DB_DETAILS)->filter("ID = ? AND COMPANY_ID = ?", [$sl_db["DATABASE_ID"], $sl_db["COMPANY_ID"]])->fetchRow();
                $db3 = new DbCompanyLoader($server_db);
                $this->source_database = $db3->select([" * "], tableName::SV_T_DB_DETAILS)->filter("ID = ? AND COMPANY_ID = ?", [$im_db["DATABASE_ID"], $im_db["COMPANY_ID"]])->fetchRow();


                if ($this->database && $this->source_database) {
                    // Execute all processing functions and check if all succeeded
                    $result1 = $this->processing_company_settings();
                    $result2 = $this->processing_inventory_category();
                    $result3 = $this->processing_inventory_master();
                    $result4 = $this->processing_ledger_master();

                    if ($result1 && $result2 && $result3 && $result4) {
                        $response["SUCCESS"] = 1;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                    }
                }
            } else {
                $response["SUCCESS"] = -2;
                $response["MASSAGE"] = "financial year not found";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    private function processing_company_settings() {
        $db = new DbCompanyLoader($this->source_database);
        $rows = $db->select([" * "], "COMPANY_SETTINGS")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select(["ID"], "COMPANY_SETTINGS")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $db_save->set_table("COMPANY_SETTINGS")->set_columns($row)->insert();
            }
        }
        return TRUE;
    }

    private function processing_inventory_category() {
        $db = new DbCompanyLoader($this->source_database);
        $rows = $db->select([" * "], "INVENTORY_CATEGORY")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select(["ID"], "INVENTORY_CATEGORY")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $db_save->set_table("INVENTORY_CATEGORY")->set_columns($row)->insert();
            }
        }
        return TRUE;
    }

    private function processing_inventory_master() {
        $db = new DbCompanyLoader($this->source_database);
        $rows = $db->select([" * "], "INVENTORY_MASTER")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db1 = new DbCompanyLoader($this->database);
            $data = $db1->select(["ID"], "INVENTORY_MASTER")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();
            if (!$data) {
                unset($row["ID"]);
                $db_save = new DbCompanySave($this->database);
                $db_save->set_table("INVENTORY_MASTER")->set_columns($row)->insert();
            }
        }
        return TRUE;
    }

    private function processing_ledger_master() {
        $db = new DbCompanyLoader($this->source_database);
        $rows = $db->select([" * "], tableName::VIEW_LEDGER_LIST)->fetchAll();

        foreach ($rows as $row) {
            $db_target = new DbCompanyLoader($this->database);
            $data = $db_target->select(["ID"], "LEDGER_MASTER")
                    ->filter(" UUID = ? AND IS_ACTIVE = ? ", [$row["UUID"], 1])
                    ->fetchRow();

            $source_id = $row["ID"];
            $target_ledger_id = 0;

            // Remove fields from view that don't exist in LEDGER_MASTER table
            unset($row["ID"]);
            unset($row["PARENT_GROUP_NAME"]);
            unset($row["CHILD_GROUP_NAME"]);
            unset($row["TOTAL_DEBIT"]);
            unset($row["TOTAL_CREDIT"]);
            unset($row["BALANCE"]);
            unset($row["CRDR"]);
            unset($row["OPENING_BALANCE"]);

            if (!$data) {
                $db_save = new DbCompanySave($this->database);
                $target_ledger_id = $db_save->set_table("LEDGER_MASTER")->set_columns($row)->insert();
            } else {
                $target_ledger_id = $data["ID"];
                $row["UPDATE_ON"] = Dates::get_current_millis();
                $row["UPDATE_BY"] = $this->userId;
                $db_save = new DbCompanySave($this->database);
                $db_save->set_table("LEDGER_MASTER")->set_columns($row)->update(["ID" => $target_ledger_id]);
            }

            // If ledger opening sync is enabled, calculate/update the closing balance from source
            if ($this->isLedgerOpening === "YES" && $target_ledger_id > 0) {
                $db_source_vch = new DbCompanyLoader($this->source_database);
                $balance_data = $db_source_vch->select(["SUM(DEBIT - CREDIT) AS CLOSING_BALANCE"], tableName::T_INV_VOUCHER)
                        ->filter("LEDGER_ID_AC = ? AND IS_ACTIVE = ?", [$source_id, 1])
                        ->fetchRow();

                $closing_balance = isset($balance_data["CLOSING_BALANCE"]) ? floatval($balance_data["CLOSING_BALANCE"]) : 0;
                $opening_arr = ["ID" => $target_ledger_id, "OPENING_BALANCE" => 0, "CRDR" => "DR"];

                if ($closing_balance > 0) {
                    $opening_arr["OPENING_BALANCE"] = $closing_balance;
                    $opening_arr["CRDR"] = "DR";
                } elseif ($closing_balance < 0) {
                    $opening_arr["OPENING_BALANCE"] = abs($closing_balance);
                    $opening_arr["CRDR"] = "CR";
                }

                if ($target_ledger_id > 0 && $opening_arr["OPENING_BALANCE"] > 0) {
                    $this->create_update_opening($opening_arr);
                }
            }
        }
        return TRUE;
    }

    private function create_update_opening($arr) {
        $db = new DbCompanyLoader($this->database);
        $data = $db->select(["ID"], tableName::T_INV_VOUCHER)
                        ->where([
                            "MASTER_ID" => $arr["ID"],
                            "MODULE_TYPE" => "LEDGER OPENING",
                            "LEDGER_ID_AC" => $arr["ID"],
                            "VCH_TYPE" => "OPP. BALANCE"
                        ])->fetchRow();

        $inv_voucher = array();
        $inv_voucher["MASTER_ID"] = $arr["ID"];
        $inv_voucher["MODULE_TYPE"] = "LEDGER OPENING";
        $inv_voucher["MODULE_ID"] = $arr["ID"];
        $inv_voucher["LEDGER_ID_AC"] = $arr["ID"];
        $inv_voucher["LONGDATE"] = 0;
        $inv_voucher["VOUCHER_GROUP"] = 1;
        $inv_voucher["VCH_TYPE"] = "OPP. BALANCE";
        $inv_voucher["VCH_NO"] = $arr["ID"];
        $inv_voucher["PARTICULARS"] = "OPENING BALANCE";

        if ($arr["CRDR"] === "DR") {
            $inv_voucher["CREDIT"] = 0;
            $inv_voucher["DEBIT"] = $arr["OPENING_BALANCE"];
            $inv_voucher["BALANCE"] = $arr["OPENING_BALANCE"];
        } else {
            $inv_voucher["DEBIT"] = 0;
            $inv_voucher["CREDIT"] = $arr["OPENING_BALANCE"];
            $inv_voucher["BALANCE"] = $arr["OPENING_BALANCE"] * -1;
        }
        $inv_voucher["CRDR"] = $arr["CRDR"];
        $inv_voucher["IS_ACTIVE"] = 1;

        $db_save = new DbCompanySave($this->database);
        if ($data) {
            $inv_voucher["UPDATE_ON"] = Dates::get_current_millis();
            $inv_voucher["UPDATE_BY"] = $this->userId;
            $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($inv_voucher)->update(["ID" => $data["ID"]]);
        } else {
            $inv_voucher["CREATE_ON"] = Dates::get_current_millis();
            $inv_voucher["CREATE_BY"] = $this->userId;
            $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($inv_voucher)->insert();
        }
    }

    public function place_list() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], tableName::PLACE_LIST)->fetchAll();

        if (count($rows) > 0) {
            $response["SUCCESS"] = count($rows);
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        }
        echo json_encode($response);
    }

    public function sync_industry() {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if ($isAuth) {
            industry_settings::sync_industry_config($this->database, $this->userId);
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::INDUSTRY_CONFIG)->where(["IS_ACTIVE" => 1])->fetchAll();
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

}
