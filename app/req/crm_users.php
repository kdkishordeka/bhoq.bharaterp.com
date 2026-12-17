<?php

class crm_users extends Controller {

    private $database = NULL;
    private $userId = 1;
    private $companyId = 0;

    public function index() {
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
            $rows = $db->select([" * "], tableName::T_USERS)->where(["IS_ACTIVE" => 1])->fetchAll();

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

    public function get_app_user($contact_id) {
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
            $row = $db->select([" * "], tableName::T_USERS)->where(["CONTACT_ID" => $contact_id])->fetchRow();

            if ($row) {
                $response["SUCCESS"] = $row["ID"];
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function all() {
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
            $rows = $db->select([" * "], tableName::T_USERS)->fetchAll();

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

    public function sync_user_to_server() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $db = new DbCompanyLoader(Config::getServerDb());
            $rows = $db->select([" * "], tableName::SV_VIEW_CONTACTS_ALL)->where(["COMPANY_ID" => $auth->getId()])->fetchAll();
            $sc_count = 0;
            foreach ($rows as $row) {
                $columns = [];
                $columns["CONTACT_ID"] = $row["ID"];
                $columns["NAME"] = $row["NAME"];
                $columns["EMAIL"] = $row["EMAIL"];
                $columns["PHONE"] = $row["PHONE_NO"];
                $columns["ACCESS"] = $row["ACCESS"];

                $db1 = new DbCompanyLoader($this->database);
                $ckck = $db1->select([" ID "], tableName::T_USERS)->filter(" CONTACT_ID = ? AND IS_ACTIVE = ? ", [$row["ID"], 1])->fetchRow();

                if ($ckck) {
                    $db3 = new DbCompanySave($this->database);
                    $update = $db3->set_table(tableName::T_USERS)->set_columns($columns)->update(["ID" => $ckck["ID"]]);
                    if ($update > 0) {
                        $sc_count++;
                    }
                } else {
                    $db4 = new DbCompanySave($this->database);
                    $save = $db4->set_table(tableName::T_USERS)->set_columns($columns)->insert();
                    if ($save > 0) {
                        $sc_count++;
                    }
                }
            }
            if (count($rows) === $sc_count) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function report_config_sync($user_id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        if ($isAuth) {
            $report_array = tableName::REPORT_CONFIG_ARRAY;
            $count = 0;
            foreach ($report_array as $report) {
                $db = new DbCompanyLoader($this->database);
                $row = $db->select([" * "], tableName::T_REPORT_CONFIG)
                        ->filter("USER_ID = ? AND REPORT_ID = ?", [$user_id, $report["REPORT_ID"]])
                        ->fetchRow();
                if ($row) {
                    $count++;
                } else {
                    $array = array();
                    $array["USER_ID"] = $user_id;
                    $array["REPORT_ID"] = $report["REPORT_ID"];
                    $array["REPORT_CODE"] = $report["REPORT_CODE"];
                    $array["DATA_SETS"] = json_encode($report["DATA_SETS"]);
                    $array["CREATE_ON"] = time();
                    $db1 = new DbCompanySave($this->database);
                    $save = $db1->set_table(tableName::T_REPORT_CONFIG)->set_columns($array)->insert();
                    if ($save > 0) {
                        $count++;
                    }
                }
            }
            if (count($report_array) === $count) {
                $response["SUCCESS"] = $count;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function user_form_submit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $company_id = $auth->getId();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $db = new DbCompanyLoader($this->database);
            $isPhone = $db->select(["ID"], tableName::T_USERS)->filter("PHONE = ? AND IS_ACTIVE = ?", [$arr["PHONE_NO"], 1])->fetchRow();
            if ($isPhone) {
                $response["SUCCESS"] = -2;
                $response["MASSAGE"] = "TXN_PHONE_EXSIS";
                echo json_encode($response);
                return;
            }
            $db1 = new DbCompanyLoader($this->database);
            $isEmail = $db1->select(["ID"], tableName::T_USERS)->filter("EMAIL = ? AND IS_ACTIVE = ?", [$arr["EMAIL"], 1])->fetchRow();
            if ($isEmail) {
                $response["SUCCESS"] = -3;
                $response["MASSAGE"] = "TXN_EMAIL_EXSIS";
                echo json_encode($response);
                return;
            }
            $db2 = new DbCompanyLoader(Config::getServerDb());
            $contact = $db2->select([" * "], tableName::SV_T_CONTACTS)->filter("PHONE_NO = ? OR EMAIL = ?", [$arr["PHONE_NO"], $arr["EMAIL"]])->fetchRow();
            if ($contact) {
                $response["SUCCESS"] = -4;
                $response["MASSAGE"] = "TXN_PHONE_EMAIL_EXSIS";
                echo json_encode($response);
                return;
            }
            $contact_array = array();
            $contact_array["PARENT_ID"] = $arr["PARENT_ID"];
            $contact_array["NAME"] = $arr["NAME"];
            $contact_array["DESIGNATION"] = $arr["ACCESS"];
            $contact_array["PHONE_NO"] = $arr["PHONE_NO"];
            $contact_array["EMAIL"] = $arr["EMAIL"];
            $contact_array["PASSWORD"] = $arr["PASSWORD"];
            $contact_array["CREATE_BY"] = $arr["CREATE_BY"];
            $contact_array["CREATE_ON"] = Dates::get_current_millis();

            $db3 = new DbCompanySave(Config::getServerDb());
            $contact_id = $db3->set_table(tableName::SV_T_CONTACTS)->set_columns($contact_array)->insert();
            if ($contact_id > 0) {
                $contact_array["ID"] = $contact_id;
                $sua = array();
                $sua["CONTACT_ID"] = $contact_id;
                $sua["COMPANY_ID"] = $company_id;
                $sua["ACCESS"] = $arr["ACCESS"];
                $sua["CREATE_ON"] = Dates::get_current_millis();
                $sua["CREATE_BY"] = $arr["CREATE_BY"];
                $db4 = new DbCompanySave(Config::getServerDb());
                $sf = $db4->set_table(tableName::SV_T_SOFT_USERS)->set_columns($sua)->insert();
                if ($sf > 0) {
                    $response["SUCCESS"] = $sf;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function image_upload() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $array = array();
            $array["ID"] = $_POST["USER_ID"];
            $array["COM_ID"] = $auth->getId();
            $array["COL_NAME"] = "IMAGE";
            $array["TABLE_NAME"] = tableName::T_USERS;
            $array["IMAGE"] = $_POST['IMAGE'];

            $iu = new Image_Upload($array);
            $result = $iu->upload();

            if (intval($result["STATUS"]) > 0) {
                $db = new DbCompanySave($this->database);
                $ok = $db->set_table($array["TABLE_NAME"])->set_columns([$array["COL_NAME"] => $result["DATA"]])->update(["ID" => $array["ID"]]);
                if ($ok > 0) {
                    $response["SUCCESS"] = $result["STATUS"];
                    $response["MASSAGE"] = $result["DATA"];
                }
            } else {
                $response["SUCCESS"] = $result["STATUS"];
                $response["MASSAGE"] = $result["DATA"];
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function submit_user_detail_form() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            $contact_id = $arr["CONTACT_ID"];
            unset($arr["ID"]);
            unset($arr["CONTACT_ID"]);
            $db = new DbCompanySave($this->database);
            $update = $db->set_table(tableName::T_USERS)->set_columns($arr)->update(["ID" => $id]);
            if ($update > 0) {
                $sv_db = new DbCompanySave(Config::getServerDb());
                $sv_db->set_table(tableName::SV_T_CONTACTS)
                        ->set_columns(["NAME" => $arr["NAME"], "DESIGNATION" => $arr["DESIGNATION"]])
                        ->update(["ID" => $contact_id]);
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_UPDATED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function session_update_new_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $user = $db->select([" * "], tableName::T_USERS)->where(["ID" => $this->userId])->fetchRow();
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function search_existing_user() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $db = new DbCompanyLoader(Config::getServerDb());
            $row = $db->select([" * "], "CONTACTS")->filter("PHONE_NO = ? AND IS_ACTIVE = ?", [$arr["PHONE_NO"], 'Y'])->fetchRow();
            if ($row) {
                $db1 = new DbCompanyLoader(Config::getServerDb());
                $user = $db1->select([" * "], "SOFT_USERS")->filter("( CONTACT_ID = ? AND COMPANY_ID = ? ) AND IS_ACTIVE = ? ", [$row["ID"], $this->companyId, 'Y'])->fetchRow();
                if ($user) {
                    $response["SUCCESS"] = -3;
                    $response["MESSAGE"] = "THIS USER IS ALREADY ASSIGNED TO THIS COMPANY";
                } else {
                    $otp = $this->generateRandomOTP();
                    $wp = new WhatsAppApi("91", $this->database);
                    $resp = $wp->send_otp($arr["PHONE_NO"], $otp)->execute();

                    if (!isset($resp["statusCode"]) || intval($resp["statusCode"]) !== 200) {
                        $response["MASSAGE"] = isset($resp["message"]) ? $resp["message"] : "WHATSAPP_OTP_SEND_FAILED";
                    } else {
                        $response["SUCCESS"] = 200;
                        $response["MASSAGE"] = "OTP has been sent successfully";
                        $response["RS"] = $row;
                        $arr = array(
                            "ID" => $row["ID"],
                            "PHONE" => $arr["PHONE_NO"],
                            "OTP" => $otp
                        );
                        Session::setSession("EXISTING_OTP_STATUS", $arr);
                    }
                }
            } else {
                $response["SUCCESS"] = -2;
                $response["MESSAGE"] = "THIS PHONE NUMBER IS NOT REGISTERED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    private function generateRandomOTP() {
        // Generates a random 6-digit number
        $otp = rand(100000, 999999);
        return $otp;
    }

    public function exsting_user_submit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $data = Session::getArr("EXISTING_OTP_STATUS");
            if ($data) {
                if (intval($arr["SEARCH_PHONE_NO"]) === intval($data["PHONE"]) && intval($arr["INPUT_OTP"]) === intval($data["OTP"])) {
                    $soft_user = array();
                    $soft_user["CONTACT_ID"] = $data["ID"];
                    $soft_user["COMPANY_ID"] = $this->companyId;
                    $soft_user["ACCESS"] = $arr["USER_ACCESS"];
                    $soft_user["CREATE_ON"] = time();
                    $soft_user["CREATE_BY"] = $this->userId;
                    $db = new DbCompanySave(Config::getServerDb());
                    $save = $db->set_table("SOFT_USERS")->set_columns($soft_user)->insert();
                    if ($save > 0) {
                        $response["SUCCESS"] = $save;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                    }
                } else {
                    $response["SUCCESS"] = -2;
                    $response["MASSAGE"] = "OTP NOT VALID";
                }
            } else {
                $response["SUCCESS"] = -2;
                $response["MASSAGE"] = "OTP NOT VALID";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function reset_auth_key($uuid) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $company_id = $auth->getId();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $user = $db->select(["CONTACT_ID"], tableName::T_USERS)->where(["UUID" => $uuid])->fetchRow();

            if ($user && intval($user["CONTACT_ID"]) > 0) {
                // Fetch contact for JWT payload (matching userLogIn logic)
                $db_payload = new DbCompanyLoader(Config::getServerDb());
                $contact_payload = $db_payload->select([" ID, APP_KEY, AUTH_KEY "], tableName::SV_T_CONTACTS)->where(["ID" => $user["CONTACT_ID"]])->fetchRow();

                $new_auth_key = OpenAuth::generateSecretKey(12);
                $jwt = new JWT($new_auth_key);
                $headers = array('typ' => 'JWT', 'alg' => 'HS256');
                $payload = array(
                    "mid" => $user["CONTACT_ID"],
                    "iss" => site_link,
                    "iat" => time(),
                    'data' => $contact_payload
                );
                $new_app_key = $jwt->generateJWT($headers, $payload);

                $db_save = new DbCompanySave(Config::getServerDb());
                $update = $db_save->set_table(tableName::SV_T_CONTACTS)
                        ->set_columns(["AUTH_KEY" => $new_auth_key, "APP_KEY" => $new_app_key])
                        ->update(["ID" => $user["CONTACT_ID"]]);

                if ($update > 0) {
                    // Update Authentication table
                    $db_server = new DbCompanyLoader(Config::getServerDb());
                    $contact_row = $db_server->select(["*"], tableName::SV_T_CONTACTS)->where(["ID" => $user["CONTACT_ID"]])->fetchRow();

                    $auth_db = Config::getAuthDatabase();
                    $db_auth = new DbCompanySave($auth_db);
                    $db_auth->set_table("AUTHENTICATION")
                            ->set_columns([
                                "U_AUTH_KEY" => $new_auth_key,
                                "U_APP_KEY" => $new_app_key,
                                "CONTACT" => json_encode($contact_row),
                                "LAST_UPDATE" => time()
                            ])
                            ->update(["CONTACT_ID" => $user["CONTACT_ID"]]);

                    // Delete the user's auth JSON file to force session invalidation
                    $storage_dir = "app/storage/auth/";
                    $file_name = OpenAuth::getAuthFileName($company_id, $user["CONTACT_ID"]);
                    $file_path = $storage_dir . $file_name;
                    if (file_exists($file_path)) {
                        unlink($file_path);
                    }

                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "User login reset successfully. Their active session has been invalidated.";
                } else {
                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "Login has already been reset.";
                }
            } else {
                $response["SUCCESS"] = -2;
                $response["MASSAGE"] = "User not found in this company.";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
